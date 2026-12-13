<?php

namespace App\Services\Pacientes;

use App\Models\Paciente;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

class PacienteService
{
    public const ORIGEN_NUTRICIONISTA = 'nutricionista';
    public const ORIGEN_ENDOCRINOLOGO = 'endocrinologo';
    public const ORIGEN_ADMINISTRADOR = 'administrador';

    public const FLUJO_PENDIENTE_NUTRICION = 'pendiente_nutricion';
    public const FLUJO_PENDIENTE_ENDOCRINO = 'pendiente_endocrino';
    public const FLUJO_EN_SEGUIMIENTO = 'en_seguimiento';
    public const FLUJO_COMPLETO = 'completo';
    public const FLUJO_INACTIVO = 'inactivo';

    public function listar(array $filtros = [], ?string $contexto = null): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if ($contexto === self::ORIGEN_NUTRICIONISTA) {
            $query->with(['derivacionesNutricionales' => fn ($derivaciones) => $derivaciones
                ->whereIn('estado', ['pendiente', 'vista', 'en_proceso'])
                ->latest('fecha_derivacion')
            ]);
        }

        return $query
            ->when(! empty($filtros['buscar']), function ($query) use ($filtros) {
                $buscar = trim((string) $filtros['buscar']);

                $query->where(function ($subquery) use ($buscar) {
                    $subquery
                        ->where('ci', 'ilike', '%' . $buscar . '%')
                        ->orWhere('telefono', 'ilike', '%' . $buscar . '%')
                        ->orWhereHas('user', function ($userQuery) use ($buscar) {
                            $userQuery->where('name', 'ilike', '%' . $buscar . '%')
                                ->orWhere('email', 'ilike', '%' . $buscar . '%');
                        });
                });
            })
            ->when(! empty($filtros['estado']), function ($query) use ($filtros) {
                $query->where('estado', '=', $filtros['estado'], 'and');
            })
            ->when(! empty($filtros['origen_registro']), function ($query) use ($filtros) {
                $query->where('origen_registro', '=', $filtros['origen_registro'], 'and');
            })
            ->latest('id_paciente')
            ->paginate(10)
            ->withQueryString();
    }

    public function auditoriaPacientes(array $filtros = []): LengthAwarePaginator
    {
        $pagina = $this->listar($filtros);
        $ids = $pagina->getCollection()->pluck('id_paciente');

        $actividades = Activity::query()
            ->with(['causer' => fn ($query) => $query->with('roles:id_rol,nombre')])
            ->where('log_name', 'pacientes')
            ->where('subject_type', Paciente::class)
            ->whereIn('subject_id', $ids)
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Activity $actividad) => (int) $actividad->subject_id);

        $pagina->setCollection($pagina->getCollection()->map(function (Paciente $paciente) use ($actividades) {
            $historial = $actividades->get((int) $paciente->getKey(), collect());
            $creacion = $historial->first(fn (Activity $a) => in_array($a->event, ['created', 'crear_paciente'], true));
            $actualizacion = $historial->last(fn (Activity $a) => in_array($a->event, ['updated', 'actualizar_paciente', 'cambiar_estado_paciente'], true));
            $tieneActualizacionPersistida = $paciente->updated_at?->greaterThan($paciente->created_at);

            $paciente->setAttribute('auditoria_creacion', $this->completarResumen(
                $this->resumirActividad($creacion),
                $paciente->creadoPorUsuario,
                $paciente->created_at,
                'creacion_historica',
                'Expediente incorporado antes de habilitar la auditoría detallada.'
            ));
            $paciente->setAttribute('auditoria_actualizacion', $this->completarResumen(
                $this->resumirActividad($actualizacion),
                $paciente->actualizadoPorUsuario ?? $paciente->creadoPorUsuario,
                $actualizacion?->created_at ?? $paciente->updated_at,
                $actualizacion ? null : ($tieneActualizacionPersistida ? 'actualizacion_sin_detalle' : 'creacion_inicial'),
                $actualizacion ? null : ($tieneActualizacionPersistida
                    ? 'Actualización registrada sin detalle histórico de campos.'
                    : 'Sin modificaciones posteriores: se muestra la responsabilidad inicial.')
            ));
            $paciente->setAttribute('origen_registro_auditoria', $paciente->origen_registro ?: self::ORIGEN_ADMINISTRADOR);
            return $paciente;
        }));

        return $pagina;
    }

    public function actividadPacientes(array $filtros = []): LengthAwarePaginator
    {
        $query = Activity::query()
            ->with([
                'causer.roles',
                'subject' => function (MorphTo $morphTo) {
                    $morphTo->morphWith([
                        Paciente::class => ['user.roles'],
                    ]);
                },
            ])
            ->where('log_name', '=', 'pacientes', 'and')
            ->whereIn('event', ['crear_paciente', 'actualizar_paciente', 'cambiar_estado_paciente']);

        if (! empty($filtros['paciente'])) {
            $query->where('subject_type', '=', Paciente::class, 'and')
                ->where('subject_id', '=', $filtros['paciente'], 'and');
        }

        if (! empty($filtros['responsable'])) {
            $query->where('causer_type', '=', User::class, 'and')
                ->where('causer_id', '=', $filtros['responsable'], 'and');
        }

        if (! empty($filtros['buscar'])) {
            $buscar = trim((string) $filtros['buscar']);

            $query->where(function ($subquery) use ($buscar) {
                $subquery
                    ->where('description', 'ilike', '%' . $buscar . '%')
                    ->orWhere('event', 'ilike', '%' . $buscar . '%')
                    ->orWhereHas('causer', function ($causerQuery) use ($buscar) {
                        $causerQuery->where('name', 'ilike', '%' . $buscar . '%')
                            ->orWhere('email', 'ilike', '%' . $buscar . '%');
                    })
                    ->orWhereHasMorph('subject', [Paciente::class], function ($pacienteQuery) use ($buscar) {
                        $pacienteQuery
                            ->whereRaw(
                                "LOWER(COALESCE(nombres, '') || ' ' || COALESCE(apellido_paterno, '') || ' ' || COALESCE(apellido_materno, '')) LIKE LOWER(?)",
                                ['%' . $buscar . '%']
                            )
                            ->orWhere('ci', 'ilike', '%' . $buscar . '%')
                            ->orWhereHas('user', function ($userQuery) use ($buscar) {
                                $userQuery->where('name', 'ilike', '%' . $buscar . '%')
                                    ->orWhere('email', 'ilike', '%' . $buscar . '%');
                            });
                    });
            });
        }

        return $query
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Activity $actividad) => $this->prepararActividad($actividad));
    }

    private function prepararActividad(Activity $actividad): Activity
    {
        $paciente = $actividad->subject instanceof Paciente ? $actividad->subject : null;
        $usuario = $paciente?->user;
        $nombrePaciente = $paciente
            ? trim(collect([$paciente->nombres, $paciente->apellido_paterno, $paciente->apellido_materno])->filter()->join(' '))
            : null;

        $actividad->setAttribute('persona_relacionada', $paciente ? [
            'id' => $usuario?->getKey(),
            'name' => $usuario?->name ?: ($nombrePaciente ?: 'Paciente sin nombre'),
            'email' => $usuario?->email,
            'roles' => $usuario
                ? $usuario->roles->map(fn ($rol) => ['nombre' => $rol->nombre])->values()->all()
                : [['nombre' => 'paciente']],
            'tipo' => 'paciente',
        ] : null);
        $actividad->setAttribute(
            'created_at_bolivia',
            $actividad->created_at?->copy()->timezone('America/La_Paz')->toIso8601String()
        );
        $actividad->setAttribute('evento_legible', $this->eventoLegible($actividad->event));
        $actividad->setAttribute('cambios_legibles', $this->cambiosLegibles($actividad));

        // La vista recibe solo el resumen necesario y no el expediente clínico completo.
        $actividad->unsetRelation('subject');

        return $actividad;
    }

    private function cambiosLegibles(Activity $actividad): array
    {
        $propiedades = $actividad->properties?->all() ?? [];
        $nuevos = is_array($propiedades['attributes'] ?? null) ? $propiedades['attributes'] : [];
        $anteriores = is_array($propiedades['old'] ?? null) ? $propiedades['old'] : [];
        $campos = array_values(array_unique(array_merge(array_keys($anteriores), array_keys($nuevos))));

        if (empty($campos)) {
            $campos = array_values(array_filter(array_keys($propiedades), fn (string $campo) => ! in_array($campo, ['attributes', 'old'], true)));
            $nuevos = $propiedades;
        }

        return collect($campos)
            ->reject(fn (string $campo) => in_array($campo, ['created_at', 'updated_at'], true))
            ->take(5)
            ->map(function (string $campo) use ($anteriores, $nuevos): array {
                return [
                    'campo' => $this->nombreCampoAuditoria($campo),
                    'antes' => array_key_exists($campo, $anteriores)
                        ? $this->valorAuditoriaLegible($campo, $anteriores[$campo])
                        : null,
                    'despues' => array_key_exists($campo, $nuevos)
                        ? $this->valorAuditoriaLegible($campo, $nuevos[$campo])
                        : null,
                ];
            })
            ->values()
            ->all();
    }

    private function nombreCampoAuditoria(string $campo): string
    {
        return [
            'creado_por' => 'Responsable inicial',
            'actualizado_por' => 'Responsable de la actualización',
            'origen_registro' => 'Módulo de origen',
            'estado' => 'Estado del expediente',
            'nombres' => 'Nombres',
            'apellido_paterno' => 'Apellido paterno',
            'apellido_materno' => 'Apellido materno',
            'fecha_nacimiento' => 'Fecha de nacimiento',
            'estado_civil' => 'Estado civil',
            'telefono' => 'Teléfono',
            'direccion' => 'Dirección',
            'ocupacion' => 'Ocupación',
            'observaciones' => 'Observaciones',
            'nombre_de_usuario' => 'Nombre de usuario',
            'correo_de_usuario' => 'Correo de usuario',
        ][$campo] ?? ucfirst(str_replace('_', ' ', $campo));
    }

    private function eventoLegible(?string $evento): string
    {
        return [
            'crear_paciente' => 'Expediente registrado',
            'actualizar_paciente' => 'Información actualizada',
            'cambiar_estado_paciente' => 'Estado del expediente',
        ][$evento] ?? 'Actividad registrada';
    }

    private function valorAuditoriaLegible(string $campo, mixed $valor): string
    {
        if ($valor === null || $valor === '') {
            return 'Vacío';
        }

        if (in_array($campo, ['creado_por', 'actualizado_por'], true)) {
            $usuario = User::query()->with('roles:id_rol,nombre')->find($valor);

            if (! $usuario) {
                return 'Usuario no disponible';
            }

            $rol = $usuario->roles->pluck('nombre')->map(fn (string $nombre) => ucfirst($nombre))->join(', ');

            return trim($usuario->name . ($rol ? ' · ' . $rol : ''));
        }

        if ($campo === 'origen_registro') {
            return [
                'nutricionista' => 'Nutrición',
                'endocrinologo' => 'Endocrinología',
                'administrador' => 'Administración',
                'paciente' => 'Paciente',
                'sistema' => 'Sistema',
            ][$valor] ?? (string) $valor;
        }

        if (is_bool($valor)) {
            return $valor ? 'Sí' : 'No';
        }

        if (is_array($valor)) {
            return 'Información registrada';
        }

        return (string) $valor;
    }

    private function resumirActividad(?Activity $actividad): ?array
    {
        if (! $actividad) return null;
        $actor = $actividad->causer;
        return [
            'evento' => $actividad->event,
            'descripcion' => $actividad->description,
            'fecha' => $actividad->created_at?->copy()->timezone('America/La_Paz')->format('d/m/Y H:i'),
            'usuario' => $actor ? [
                'id' => $actor->getKey(), 'name' => $actor->name, 'email' => $actor->email,
                'roles' => $actor->relationLoaded('roles') ? $actor->roles->pluck('nombre')->values()->all() : [],
            ] : null,
        ];
    }

    private function completarResumen(?array $resumen, ?User $usuario, mixed $fecha, ?string $evento, ?string $descripcion): array
    {
        $resumen ??= [];
        $resumen['evento'] ??= $evento;
        $resumen['descripcion'] ??= $descripcion;
        $resumen['fecha'] ??= $fecha instanceof Carbon ? $fecha->copy()->timezone('America/La_Paz')->format('d/m/Y H:i') : null;
        $resumen['usuario'] ??= $usuario ? [
            'id' => $usuario->getKey(),
            'name' => $usuario->name,
            'email' => $usuario->email,
            'roles' => $usuario->relationLoaded('roles') ? $usuario->roles->pluck('nombre')->values()->all() : [],
        ] : null;

        return $resumen;
    }

    private function rolOrigen(mixed $actor): ?string
    {
        if (! $actor) return null;
        foreach ([self::ORIGEN_NUTRICIONISTA, self::ORIGEN_ENDOCRINOLOGO, self::ORIGEN_ADMINISTRADOR] as $rol) {
            if ($actor->roles->contains('nombre', $rol)) return $rol;
        }
        return $actor->roles->first()?->nombre;
    }

    public function cargar(Paciente $paciente): Paciente
    {
        return $paciente->load([
            'user.roles' => function ($query) {
                $query->orderBy('nombre');
            },
        ]);
    }

    public function crear(array $data): Paciente
    {
        return DB::transaction(function () use ($data) {
            $actor = Auth::user();
            $user = $this->crearUsuarioPaciente($data);

            $paciente = Paciente::create([
                'user_id' => $user->id,
                'nombres' => $data['nombres'],
                'apellido_paterno' => $data['apellido_paterno'],
                'apellido_materno' => $data['apellido_materno'] ?? null,
                'ci' => $data['ci'],
                'fecha_nacimiento' => $data['fecha_nacimiento'],
                'sexo' => $data['sexo'] ?? 'femenino',
                'telefono' => $data['telefono'] ?? null,
                'direccion' => $data['direccion'] ?? null,
                'ocupacion' => $data['ocupacion'] ?? null,
                'estado_civil' => $data['estado_civil'] ?? null,
                'fecha_registro' => $data['fecha_registro'] ?? Carbon::now()->toDateString(),
                'estado' => $data['estado'] ?? 'activo',
                'observaciones' => $data['observaciones'] ?? null,
            ]);

            $this->registrarActividad($paciente, 'crear_paciente', 'Se registró el expediente de la paciente.', [
                'attributes' => [
                    'estado' => $paciente->estado,
                    'origen_registro' => $paciente->origen_registro,
                    'creado_por' => $actor?->id,
                ],
            ]);

            return $this->cargar($paciente);
        });
    }

    public function actualizar(Paciente $paciente, array $data): Paciente
    {
        return DB::transaction(function () use ($paciente, $data) {
            $user = $paciente->user ?? $this->crearUsuarioPaciente($data);

            $user->fill([
                'name' => $this->nombreCompletoPaciente($data),
                'email' => $data['email'],
            ]);
            $cambiosUsuario = $user->getDirty();
            $anterioresUsuario = array_intersect_key($user->getOriginal(), $cambiosUsuario);

            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }

            if ($user->isDirty()) {
                $user->save();
            }

            $this->asegurarRolPaciente($user);

            $paciente->fill([
                'user_id' => $user->id,
                'nombres' => $data['nombres'],
                'apellido_paterno' => $data['apellido_paterno'],
                'apellido_materno' => $data['apellido_materno'] ?? null,
                'ci' => $data['ci'],
                'fecha_nacimiento' => $data['fecha_nacimiento'],
                'sexo' => $data['sexo'] ?? 'femenino',
                'telefono' => $data['telefono'] ?? null,
                'direccion' => $data['direccion'] ?? null,
                'ocupacion' => $data['ocupacion'] ?? null,
                'estado_civil' => $data['estado_civil'] ?? null,
                'fecha_registro' => $data['fecha_registro'] ?? Carbon::now()->toDateString(),
                'estado' => $data['estado'] ?? $paciente->estado,
                'observaciones' => $data['observaciones'] ?? null,
            ]);
            $cambiosPaciente = $paciente->getDirty();
            $anterioresPaciente = array_intersect_key($paciente->getOriginal(), $cambiosPaciente);
            if ($paciente->isDirty()) {
                $paciente->save();
            }

            $atributos = $cambiosPaciente;
            $anteriores = $anterioresPaciente;
            if (array_key_exists('name', $cambiosUsuario)) {
                $atributos['nombre_de_usuario'] = $cambiosUsuario['name'];
                $anteriores['nombre_de_usuario'] = $anterioresUsuario['name'] ?? null;
            }
            if (array_key_exists('email', $cambiosUsuario)) {
                $atributos['correo_de_usuario'] = $cambiosUsuario['email'];
                $anteriores['correo_de_usuario'] = $anterioresUsuario['email'] ?? null;
            }
            if ($atributos !== []) {
                $this->registrarActividad($paciente, 'actualizar_paciente', 'Se actualizó la información del expediente.', [
                    'attributes' => $atributos,
                    'old' => $anteriores,
                ]);
            }

            return $this->cargar($paciente);
        });
    }

    public function cambiarEstado(Paciente $paciente, string $estado): Paciente
    {
        return DB::transaction(function () use ($paciente, $estado) {
            $estadoAnterior = $paciente->estado;
            $paciente->estado = $estado;
            if ($paciente->isDirty()) {
                $paciente->save();
            }

            if ($estadoAnterior !== $estado) {
                $this->registrarActividad($paciente, 'cambiar_estado_paciente', $estado === 'activo'
                    ? 'Se activó el expediente de la paciente.'
                    : 'Se inactivó el expediente de la paciente.', [
                    'attributes' => ['estado' => $estado],
                    'old' => ['estado' => $estadoAnterior],
                ]);
            }

            return $this->cargar($paciente);
        });
    }

    public function usuariosDisponibles(?Paciente $paciente = null): Collection
    {
        return User::query()
            ->where('estado', '=', 'activo', 'and')
            ->whereDoesntHave('roles', function ($query) {
                $query->where('roles.nombre', '=', 'paciente', 'and');
            })
            ->orderBy('name')
            ->get();
    }

    private function baseQuery()
    {
        return Paciente::query()
            ->with([
                'user.roles' => function ($query) {
                    $query->orderBy('nombre');
                },
                'creadoPorUsuario.roles:id_rol,nombre',
                'actualizadoPorUsuario.roles:id_rol,nombre',
            ]);
    }

    private function crearUsuarioPaciente(array $data): User
    {
        $user = User::create([
            'name' => $this->nombreCompletoPaciente($data),
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'estado' => 'activo',
        ]);

        // Registrada por un profesional autorizado: la cuenta queda lista para ingresar.
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->asegurarRolPaciente($user);

        return $user;
    }

    private function nombreCompletoPaciente(array $data): string
    {
        return trim(collect([
            $data['nombres'] ?? null,
            $data['apellido_paterno'] ?? null,
            $data['apellido_materno'] ?? null,
        ])->filter()->join(' '));
    }

    private function asegurarRolPaciente(User $user): void
    {
        $rolPaciente = $this->obtenerRolPaciente();

        $yaTieneRol = UserRole::query()
            ->where('user_id', '=', $user->id, 'and')
            ->where('id_rol', '=', $rolPaciente->id_rol, 'and')
            ->whereNull('deleted_at')
            ->exists();

        if ($yaTieneRol) {
            return;
        }

        UserRole::create([
            'user_id' => $user->id,
            'id_rol' => $rolPaciente->id_rol,
            'estado' => 'activo',
        ]);
    }

    private function obtenerRolPaciente(): Role
    {
        return Role::query()
            ->where('nombre', '=', 'paciente', 'and')
            ->firstOrFail();
    }

    private function registrarActividad(Paciente $paciente, string $evento, string $descripcion, array $properties = []): void
    {
        activity()
            ->useLog('pacientes')
            ->causedBy(Auth::user())
            ->performedOn($paciente)
            ->event($evento)
            ->withProperties($properties)
            ->log($descripcion);
    }
}
