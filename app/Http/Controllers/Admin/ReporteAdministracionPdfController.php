<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Paciente;
use App\Models\User;
use App\Services\Pacientes\PacienteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Activitylog\Models\Activity;

class ReporteAdministracionPdfController extends Controller
{
    private const LIMITE_FILAS = 500;

    public function usuarios(Request $request): Response
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', 'in:activo,inactivo,bloqueado'],
            'rol' => ['nullable', 'integer', 'exists:roles,id_rol'],
        ]);

        $usuarios = User::query()->with('roles:id_rol,nombre')
            ->when($filtros['buscar'] ?? null, fn ($q, $buscar) => $q->where(fn ($sub) => $sub->where('name', 'ilike', "%{$buscar}%")->orWhere('email', 'ilike', "%{$buscar}%")))
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['rol'] ?? null, fn ($q, $rol) => $q->whereHas('roles', fn ($roles) => $roles->where('roles.id_rol', $rol)))
            ->latest('created_at')->limit(self::LIMITE_FILAS)->get();

        return $this->pdf($request, [
            'titulo' => 'Reporte de usuarios',
            'descripcion' => 'Directorio de cuentas, roles asignados y estado de acceso.',
            'filtros' => $filtros,
            'resumen' => [
                ['etiqueta' => 'Cuentas incluidas', 'valor' => $usuarios->count()],
                ['etiqueta' => 'Activas', 'valor' => $usuarios->where('estado', 'activo')->count()],
                ['etiqueta' => 'Inactivas', 'valor' => $usuarios->where('estado', 'inactivo')->count()],
                ['etiqueta' => 'Bloqueadas', 'valor' => $usuarios->where('estado', 'bloqueado')->count()],
            ],
            'graficos' => [
                'Estados de cuenta' => $this->distribucion($usuarios, fn (User $u) => ucfirst($u->estado)),
                'Roles asignados' => $this->distribucion($usuarios, fn (User $u) => ucfirst($u->roles->first()?->nombre ?? 'Sin rol')),
            ],
            'columnas' => ['Usuario', 'Correo', 'Rol', 'Estado', 'Registro'],
            'filas' => $usuarios->map(fn (User $u) => [
                $u->name, $u->email, ucfirst($u->roles->first()?->nombre ?? 'Sin rol'), ucfirst($u->estado),
                $this->fechaBolivia($u->created_at),
            ])->all(),
        ]);
    }

    public function pacientes(Request $request): Response
    {
        $filtros = $request->validate(['buscar' => ['nullable', 'string', 'max:100'], 'estado' => ['nullable', 'in:activo,inactivo']]);
        $pacientes = $this->consultaPacientes($filtros)->latest('id_paciente')->limit(self::LIMITE_FILAS)->get();

        return $this->pdf($request, [
            'titulo' => 'Reporte de pacientes',
            'descripcion' => 'Relación de expedientes clínicos registrados en el sistema.',
            'filtros' => $filtros,
            'resumen' => [
                ['etiqueta' => 'Pacientes incluidos', 'valor' => $pacientes->count()],
                ['etiqueta' => 'Activos', 'valor' => $pacientes->where('estado', 'activo')->count()],
                ['etiqueta' => 'Inactivos', 'valor' => $pacientes->where('estado', 'inactivo')->count()],
                ['etiqueta' => 'Con correo', 'valor' => $pacientes->filter(fn (Paciente $p) => filled($p->user?->email))->count()],
            ],
            'graficos' => ['Estado del expediente' => $this->distribucion($pacientes, fn (Paciente $p) => ucfirst($p->estado))],
            'columnas' => ['Paciente', 'CI', 'Correo', 'Teléfono', 'Edad', 'Estado', 'Registro'],
            'filas' => $pacientes->map(fn (Paciente $p) => [
                $this->nombrePaciente($p), $p->ci, $p->user?->email ?? 'Sin correo', $p->telefono ?? '—',
                $p->fecha_nacimiento?->age ?? '—', ucfirst($p->estado), $this->fechaBolivia($p->created_at),
            ])->all(),
        ]);
    }

    public function auditoria(Request $request): Response
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'], 'estado' => ['nullable', 'in:activo,inactivo'],
            'origen_registro' => ['nullable', 'in:nutricionista,endocrinologo,administrador,paciente,sistema'],
        ]);
        $pacientes = $this->consultaPacientes($filtros)->with([
            'creadoPorUsuario.roles:id_rol,nombre', 'actualizadoPorUsuario.roles:id_rol,nombre',
        ])->latest('id_paciente')->limit(self::LIMITE_FILAS)->get();

        return $this->pdf($request, [
            'titulo' => 'Reporte de auditoría de pacientes',
            'descripcion' => 'Trazabilidad de origen, responsable inicial y última modificación de cada expediente.',
            'filtros' => $filtros,
            'resumen' => [
                ['etiqueta' => 'Expedientes auditados', 'valor' => $pacientes->count()],
                ['etiqueta' => 'Endocrinología', 'valor' => $pacientes->where('origen_registro', 'endocrinologo')->count()],
                ['etiqueta' => 'Nutrición', 'valor' => $pacientes->where('origen_registro', 'nutricionista')->count()],
                ['etiqueta' => 'Administración', 'valor' => $pacientes->where('origen_registro', 'administrador')->count()],
            ],
            'graficos' => ['Origen del expediente' => $this->distribucion($pacientes, fn (Paciente $p) => $this->origenLegible($p->origen_registro))],
            'columnas' => ['Paciente', 'Estado', 'Origen', 'Creado por', 'Última modificación por', 'Fecha de actualización'],
            'filas' => $pacientes->map(fn (Paciente $p) => [
                $this->nombrePaciente($p), ucfirst($p->estado), $this->origenLegible($p->origen_registro),
                $this->nombreResponsable($p->creadoPorUsuario), $this->nombreResponsable($p->actualizadoPorUsuario), $this->fechaBolivia($p->updated_at),
            ])->all(),
        ]);
    }

    public function actividad(Request $request): Response
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'], 'paciente' => ['nullable', 'integer', 'exists:pacientes,id_paciente'],
            'responsable' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        $actividades = $this->consultaActividad($filtros)->latest('id')->limit(self::LIMITE_FILAS)->get();

        return $this->pdf($request, [
            'titulo' => 'Reporte de actividad de pacientes',
            'descripcion' => 'Eventos generados en el módulo de pacientes y sus responsables.',
            'filtros' => $filtros,
            'resumen' => [
                ['etiqueta' => 'Eventos incluidos', 'valor' => $actividades->count()],
                ['etiqueta' => 'Personas responsables', 'valor' => $actividades->pluck('causer_id')->filter()->unique()->count()],
                ['etiqueta' => 'Pacientes afectados', 'valor' => $actividades->pluck('subject_id')->filter()->unique()->count()],
                ['etiqueta' => 'Eventos hoy', 'valor' => $actividades->filter(fn (Activity $a) => $a->created_at?->isToday())->count()],
            ],
            'graficos' => ['Eventos por tipo' => $this->distribucion($actividades, fn (Activity $a) => $this->eventoLegible($a->event))],
            'columnas' => ['Fecha (Bolivia)', 'Evento', 'Descripción', 'Responsable', 'Paciente afectado'],
            'filas' => $actividades->map(fn (Activity $a) => [
                $this->fechaBolivia($a->created_at), $this->eventoLegible($a->event), $a->description,
                $this->nombreResponsable($a->causer), $a->subject instanceof Paciente ? $this->nombrePaciente($a->subject) : 'Paciente #' . $a->subject_id,
            ])->all(),
        ]);
    }

    public function accesos(Request $request): Response
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'], 'rol' => ['nullable', 'in:administrador,endocrinologo,nutricionista,paciente'],
            'metodo' => ['nullable', 'in:credenciales,google'], 'desde' => ['nullable', 'date'], 'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
        $accesos = $this->consultaAccesos($filtros)->latest('id')->limit(self::LIMITE_FILAS)->get();

        return $this->pdf($request, [
            'titulo' => 'Reporte de logs de acceso',
            'descripcion' => 'Registro de inicios de sesión por usuario, método y dirección IP.',
            'filtros' => $filtros,
            'resumen' => [
                ['etiqueta' => 'Accesos incluidos', 'valor' => $accesos->count()],
                ['etiqueta' => 'Usuarios distintos', 'valor' => $accesos->pluck('causer_id')->filter()->unique()->count()],
                ['etiqueta' => 'Por credenciales', 'valor' => $accesos->filter(fn (Activity $a) => $a->properties?->get('metodo', 'credenciales') === 'credenciales')->count()],
            ],
            'graficos' => [
                'Método de ingreso' => $this->distribucion($accesos, fn (Activity $a) => ucfirst($a->properties?->get('metodo', 'credenciales') ?? 'credenciales')),
                'Rol de la cuenta' => $this->distribucion($accesos, fn (Activity $a) => ucfirst($a->causer?->roles->first()?->nombre ?? 'Sin rol')),
            ],
            'columnas' => ['Fecha (Bolivia)', 'Usuario', 'Rol', 'Método', 'Dirección IP', 'Entorno'],
            'filas' => $accesos->map(fn (Activity $a) => [
                $this->fechaBolivia($a->created_at), $a->causer?->name ?? 'Usuario eliminado',
                ucfirst($a->causer?->roles->first()?->nombre ?? 'Sin rol'), ucfirst($a->properties?->get('metodo', 'credenciales') ?? 'credenciales'),
                $a->properties?->get('ip') ?? 'No disponible', $this->entorno((string) $a->properties?->get('user_agent')),
            ])->all(),
        ]);
    }

    private function consultaPacientes(array $filtros)
    {
        return Paciente::query()->with('user:id,name,email')
            ->when($filtros['buscar'] ?? null, function ($query, string $buscar) {
                $query->where(fn ($sub) => $sub->where('ci', 'ilike', "%{$buscar}%")->orWhere('telefono', 'ilike', "%{$buscar}%")->orWhereHas('user', fn ($users) => $users->where('name', 'ilike', "%{$buscar}%")->orWhere('email', 'ilike', "%{$buscar}%")));
            })
            ->when($filtros['estado'] ?? null, fn ($query, $estado) => $query->where('estado', $estado))
            ->when($filtros['origen_registro'] ?? null, fn ($query, $origen) => $query->where('origen_registro', $origen));
    }

    private function consultaActividad(array $filtros)
    {
        return Activity::query()->with([
            'causer.roles:id_rol,nombre',
            'subject' => fn (MorphTo $morph) => $morph->morphWith([Paciente::class => ['user:id,name,email']]),
        ])->where('log_name', 'pacientes')->where('event', '!=', 'regularizacion_auditoria_historica')
            ->when($filtros['paciente'] ?? null, fn ($query, $id) => $query->where('subject_type', Paciente::class)->where('subject_id', $id))
            ->when($filtros['responsable'] ?? null, fn ($query, $id) => $query->where('causer_type', User::class)->where('causer_id', $id))
            ->when($filtros['buscar'] ?? null, function ($query, string $buscar) {
                $query->where(fn ($sub) => $sub->where('description', 'ilike', "%{$buscar}%")->orWhere('event', 'ilike', "%{$buscar}%")->orWhereHas('causer', fn ($users) => $users->where('name', 'ilike', "%{$buscar}%")->orWhere('email', 'ilike', "%{$buscar}%")));
            });
    }

    private function consultaAccesos(array $filtros)
    {
        return Activity::query()->with('causer.roles:id_rol,nombre')->where('log_name', 'accesos')->where('event', 'inicio_sesion')
            ->when($filtros['buscar'] ?? null, fn ($query, $buscar) => $query->where(fn ($sub) => $sub->whereHas('causer', fn ($users) => $users->where('name', 'ilike', "%{$buscar}%")->orWhere('email', 'ilike', "%{$buscar}%"))->orWhere('properties->ip', 'ilike', "%{$buscar}%")))
            ->when($filtros['rol'] ?? null, fn ($query, $rol) => $query->whereHas('causer.roles', fn ($roles) => $roles->where('roles.nombre', $rol)))
            ->when($filtros['metodo'] ?? null, fn ($query, $metodo) => $query->where('properties->metodo', $metodo))
            ->when($filtros['desde'] ?? null, fn ($query, $desde) => $query->whereDate('created_at', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($query, $hasta) => $query->whereDate('created_at', '<=', $hasta));
    }

    private function pdf(Request $request, array $reporte): Response
    {
        return Pdf::loadView('pdf.admin.reporte-administrativo', [
            'reporte' => $reporte, 'administrador' => $request->user(), 'fechaGeneracion' => now(),
        ])->setPaper('a4', count($reporte['columnas']) > 5 ? 'landscape' : 'portrait')
            ->stream(str($reporte['titulo'])->slug('-') . '.pdf');
    }

    private function distribucion(iterable $elementos, callable $etiqueta): array
    {
        $conteos = collect($elementos)->map(fn ($item) => $etiqueta($item))->countBy()->sortDesc();
        $total = $conteos->sum();

        return $conteos->map(fn ($cantidad, $nombre) => ['etiqueta' => $nombre, 'cantidad' => $cantidad, 'porcentaje' => $total ? round($cantidad * 100 / $total) : 0])->values()->all();
    }

    private function nombrePaciente(Paciente $paciente): string { return trim(collect([$paciente->nombres, $paciente->apellido_paterno, $paciente->apellido_materno])->filter()->join(' ')) ?: ($paciente->user?->name ?? 'Paciente sin nombre'); }
    private function nombreResponsable(?User $usuario): string { return $usuario ? trim($usuario->name . ($usuario->roles->isNotEmpty() ? ' · ' . ucfirst($usuario->roles->first()->nombre) : '')) : 'Administración del Sistema'; }
    private function fechaBolivia($fecha): string { return $fecha ? $fecha->copy()->timezone('America/La_Paz')->format('d/m/Y H:i') : '—'; }
    private function origenLegible(?string $origen): string { return ['nutricionista' => 'Nutrición', 'endocrinologo' => 'Endocrinología', 'administrador' => 'Administración', 'paciente' => 'Paciente', 'sistema' => 'Sistema'][$origen] ?? 'Administración'; }
    private function eventoLegible(?string $evento): string { return ['crear_paciente' => 'Paciente registrado', 'actualizar_paciente' => 'Paciente actualizado', 'cambiar_estado_paciente' => 'Estado actualizado', 'created' => 'Registro creado', 'updated' => 'Registro actualizado'][$evento] ?? str($evento ?: 'Evento')->replace('_', ' ')->headline()->toString(); }
    private function entorno(string $agente): string { return str_contains($agente, 'Mobile') || str_contains($agente, 'Android') || str_contains($agente, 'iPhone') ? 'Dispositivo móvil' : ($agente ? 'Computadora' : 'No identificado'); }
}
