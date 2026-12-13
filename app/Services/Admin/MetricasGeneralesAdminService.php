<?php

namespace App\Services\Admin;

use App\Models\Cita;
use App\Models\ComponenteComidaPlan;
use App\Models\DiagnosticoPmos;
use App\Models\DiagnosticoResistenciaInsulina;
use App\Models\Paciente;
use App\Models\PlanAlimentario;
use App\Models\RecomendacionNutricionalExperta;
use App\Models\RetroalimentacionPaciente;
use App\Models\SeguimientoComida;
use App\Models\SeguimientoSintomaPaciente;
use App\Models\User;
use App\Services\Prediccion\PredictorRiesgoAdherenciaService;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

class MetricasGeneralesAdminService
{
    public function __construct(private readonly PredictorRiesgoAdherenciaService $predictor) {}

    public function obtenerMetricas(array $filtros = []): array
    {
        $ahora = now();
        $hace7 = $ahora->copy()->subDays(7);
        $hace30 = $ahora->copy()->subDays(30);
        $desde = $filtros['desde'] ?? null;
        $hasta = $filtros['hasta'] ?? null;
        $estadoPaciente = $filtros['estado_paciente'] ?? null;
        $idsPorEstado = $estadoPaciente
            ? Paciente::query()->where('estado', $estadoPaciente)->pluck('id_paciente')
            : collect();
        $aplicarEstado = fn ($query) => $query->when(
            $estadoPaciente,
            fn ($consulta) => $consulta->whereIn('id_paciente', $idsPorEstado),
        );
        $aplicarPeriodo = fn ($query, string $campo) => $query
            ->when($desde, fn ($consulta, $fecha) => $consulta->whereDate($campo, '>=', $fecha))
            ->when($hasta, fn ($consulta, $fecha) => $consulta->whereDate($campo, '<=', $fecha));

        $pacientes = $aplicarPeriodo(
            Paciente::query()->when($estadoPaciente, fn ($query, $estado) => $query->where('estado', $estado)),
            'created_at',
        );
        $planes = $aplicarPeriodo($aplicarEstado(PlanAlimentario::query()), 'fecha_inicio');
        $recomendaciones = $aplicarPeriodo($aplicarEstado(RecomendacionNutricionalExperta::query()), 'created_at');
        $seguimientosConsulta = $aplicarPeriodo($aplicarEstado(SeguimientoComida::query()), 'fecha_seguimiento');
        $seguimientos = (clone $seguimientosConsulta)->get();
        $ultimosPmos = $this->ultimosPorPaciente(
            $aplicarPeriodo($aplicarEstado(DiagnosticoPmos::query()), 'fecha_diagnostico')
                ->latest('id_diagnostico_pmos')
                ->get(),
        );
        $ultimosRi = $this->ultimosPorPaciente(
            $aplicarPeriodo($aplicarEstado(DiagnosticoResistenciaInsulina::query()), 'fecha_diagnostico')
                ->latest('id_diagnostico_ri')
                ->get(),
        );
        $adherencias = $this->adherenciasPorPaciente($seguimientos);
        $pacientesConPlan = (clone $planes)->whereIn('estado_plan', ['aprobado', 'activo'])->distinct()->pluck('id_paciente');
        $conSeguimientoReciente = (clone $seguimientosConsulta)->whereDate('fecha_seguimiento', '>=', $hace7)->distinct()->pluck('id_paciente');

        $usuariosPorRol = [
            'administrador' => $this->usuariosRol('administrador'),
            'nutricionista' => $this->usuariosRol('nutricionista'),
            'endocrinologo' => $this->usuariosRol('endocrinologo'),
            'paciente' => $this->usuariosRol('paciente'),
        ];
        $auditoriaPacientes = Activity::query()
            ->where('log_name', 'pacientes')
            ->whereIn('event', ['crear_paciente', 'actualizar_paciente', 'cambiar_estado_paciente']);
        $logsAcceso = Activity::query()->where('log_name', 'accesos')->where('event', 'inicio_sesion');
        $resumen = [
            'total_usuarios' => User::query()->count(),
            'total_pacientes' => (clone $pacientes)->count(),
            'total_administradores' => $usuariosPorRol['administrador'],
            'total_nutricionistas' => $usuariosPorRol['nutricionista'],
            'total_endocrinologos' => $usuariosPorRol['endocrinologo'],
            'usuarios_pacientes' => $usuariosPorRol['paciente'],
            'pacientes_activos' => (clone $pacientes)->where('estado', 'activo')->count(),
            'pacientes_inactivos' => (clone $pacientes)->where('estado', '!=', 'activo')->count(),
        ];

        $diagnosticos = [
            'pmos_confirmado' => $ultimosPmos->where('diagnostico_confirmado', true)->count(),
            'pmos_no_confirmado' => $ultimosPmos->whereStrict('diagnostico_confirmado', false)->count(),
            'pmos_en_estudio' => $ultimosPmos->whereNull('diagnostico_confirmado')->count(),
            'pmos_fenotipos' => $this->fenotipos($ultimosPmos),
            'ri_confirmada' => $ultimosRi->where('resistencia_confirmada', true)->count(),
            'ri_no_confirmada' => $ultimosRi->whereStrict('resistencia_confirmada', false)->count(),
            'ri_no_evaluada' => $ultimosRi->whereNull('resistencia_confirmada')->count(),
            'ri_grados' => $this->conteos($ultimosRi, 'grado_resistencia', ['leve', 'moderada', 'severa', 'no_evaluada']),
        ];

        $planesMetricas = [
            'total' => (clone $planes)->count(),
            ...$this->conteosConsulta($planes, 'estado_plan', ['sugerido', 'en_revision', 'aprobado', 'activo', 'rechazado', 'finalizado']),
            'generados_por_sistema_experto' => (clone $planes)->where('generado_por_sistema_experto', true)->count(),
            'con_componentes_manuales' => (clone $planes)->whereHas('dias.comidas.componentes', fn ($q) => $q->where('tipo_componente', 'manual'))->count(),
            'con_solo_recetas' => (clone $planes)->whereHas('dias.comidas.componentes')->whereDoesntHave('dias.comidas.componentes', fn ($q) => $q->where('tipo_componente', '!=', 'receta'))->count(),
        ];

        $recomendacionesMetricas = [
            'total' => (clone $recomendaciones)->count(),
            'pendientes' => (clone $recomendaciones)->where('estado_validacion_experta', 'pendiente')->count(),
            'aprobadas' => (clone $recomendaciones)->whereIn('estado_validacion_experta', ['aprobado', 'validado'])->count(),
            'rechazadas' => (clone $recomendaciones)->where('estado_validacion_experta', 'rechazado')->count(),
            'generadas_por_motor_experto' => (clone $recomendaciones)->where('generado_por_motor_experto', true)->count(),
            'confianza_promedio' => round((float) ((clone $recomendaciones)->avg('confianza_experta') ?? 0), 2),
        ];

        $bajaAdherencia = $adherencias->filter(fn ($valor) => $valor < 60)->count();
        $sinSeguimientoReciente = $pacientesConPlan->diff($conSeguimientoReciente)->count();
        $seguimiento = [
            'seguimientos_comidas' => $seguimientos->count(),
            'seguimientos_sintomas' => $aplicarPeriodo($aplicarEstado(SeguimientoSintomaPaciente::query()), 'fecha_registro')->count(),
            'adherencia_promedio' => round((float) ($adherencias->avg() ?? 0), 1),
            'pacientes_con_seguimiento' => $adherencias->count(),
            'pacientes_baja_adherencia' => $bajaAdherencia,
            'pacientes_sin_seguimiento_reciente' => $sinSeguimientoReciente,
        ];

        $citasConsulta = $aplicarPeriodo($aplicarEstado(Cita::query()), 'fecha_cita');
        $citas = [
            'total' => (clone $citasConsulta)->count(),
            'pendientes' => (clone $citasConsulta)->whereIn('estado', ['programada', 'confirmada'])->count(),
            'realizadas' => (clone $citasConsulta)->where('estado', 'atendida')->count(),
            'canceladas' => (clone $citasConsulta)->whereIn('estado', ['cancelada', 'reprogramada', 'no_asistio'])->count(),
            'proximas' => (clone $citasConsulta)->whereDate('fecha_cita', '>', $ahora)->whereIn('estado', ['programada', 'confirmada'])->count(),
            'hoy' => (clone $citasConsulta)->whereDate('fecha_cita', $ahora)->count(),
        ];

        $actividad = [
            'pacientes_registrados_ultimos_30_dias' => (clone $pacientes)->where('created_at', '>=', $hace30)->count(),
            'planes_generados_ultimos_30_dias' => (clone $planes)->where('created_at', '>=', $hace30)->count(),
            'recomendaciones_generadas_ultimos_30_dias' => (clone $recomendaciones)->where('created_at', '>=', $hace30)->count(),
            'seguimientos_comidas_ultimos_7_dias' => (clone $seguimientosConsulta)->where('created_at', '>=', $hace7)->count(),
            'seguimientos_sintomas_ultimos_7_dias' => $aplicarPeriodo($aplicarEstado(SeguimientoSintomaPaciente::query()), 'fecha_registro')->where('created_at', '>=', $hace7)->count(),
            'retroalimentaciones_ultimos_7_dias' => $aplicarPeriodo($aplicarEstado(RetroalimentacionPaciente::query()), 'created_at')->where('created_at', '>=', $hace7)->count(),
            'citas_proximos_7_dias' => (clone $citasConsulta)->whereBetween('fecha_cita', [$ahora->toDateString(), $ahora->copy()->addDays(7)->toDateString()])->whereIn('estado', ['programada', 'confirmada'])->count(),
            'eventos_pacientes' => (clone $auditoriaPacientes)->count(),
        ];

        $auditoria = [
            'eventos' => (clone $auditoriaPacientes)->count(),
            'expedientes_con_historial' => (clone $auditoriaPacientes)->distinct('subject_id')->count('subject_id'),
            'actualizaciones' => (clone $auditoriaPacientes)->whereIn('event', ['actualizar_paciente', 'cambiar_estado_paciente'])->count(),
        ];
        $accesos = [
            'total' => (clone $logsAcceso)->count(),
            'hoy' => (clone $logsAcceso)->whereDate('created_at', $ahora)->count(),
            'ultimos_7_dias' => (clone $logsAcceso)->where('created_at', '>=', $hace7)->count(),
            'usuarios_ultimos_7_dias' => (clone $logsAcceso)->where('created_at', '>=', $hace7)->distinct('causer_id')->count('causer_id'),
        ];
        $usuariosMetricas = User::query()->with('roles:id_rol,nombre')->orderBy('name')->get()
            ->map(fn (User $usuario): array => [
                'id' => $usuario->getKey(), 'nombre' => $usuario->name, 'correo' => $usuario->email,
                'estado' => $usuario->estado, 'roles' => $usuario->roles->pluck('nombre')->values()->all(),
                'ultimo_acceso' => $usuario->ultimo_acceso?->copy()->timezone('America/La_Paz')->format('Y-m-d H:i'),
            ])->all();
        $origenesAuditoria = Paciente::query()->selectRaw("COALESCE(origen_registro, 'sin_origen') as origen, COUNT(*) as total")
            ->groupBy('origen')->pluck('total', 'origen')->all();
        $actividadPorTipo = [
            'registro' => (clone $auditoriaPacientes)->where('event', 'crear_paciente')->count(),
            'actualizacion' => (clone $auditoriaPacientes)->where('event', 'actualizar_paciente')->count(),
            'estado' => (clone $auditoriaPacientes)->where('event', 'cambiar_estado_paciente')->count(),
        ];
        $eventosAcceso = (clone $logsAcceso)->with('causer.roles:id_rol,nombre')->latest('id')->get();
        $accesosPorRol = ['administrador' => 0, 'nutricionista' => 0, 'endocrinologo' => 0, 'paciente' => 0, 'sin_rol' => 0];
        $accesosMetricas = $eventosAcceso->map(function (Activity $acceso) use (&$accesosPorRol): array {
            $rol = $acceso->causer?->roles->pluck('nombre')->first() ?? 'sin_rol';
            $rol = array_key_exists($rol, $accesosPorRol) ? $rol : 'sin_rol';
            $accesosPorRol[$rol]++;

            return [
                'id' => $acceso->getKey(),
                'usuario' => $acceso->causer?->name ?? 'Usuario no disponible',
                'correo' => $acceso->causer?->email ?? 'Sin correo registrado',
                'rol' => $rol,
                'fecha' => $acceso->created_at?->copy()->timezone('America/La_Paz')->format('Y-m-d H:i'),
            ];
        })->all();
        $actividadesMetricas = (clone $auditoriaPacientes)->with(['causer:id,name', 'subject'])->latest('id')->limit(200)->get()
            ->map(function (Activity $actividad): array {
                $paciente = $actividad->subject instanceof Paciente ? $actividad->subject : null;
                $nombre = $paciente ? trim(collect([$paciente->nombres, $paciente->apellido_paterno, $paciente->apellido_materno])->filter()->join(' ')) : 'Paciente no disponible';
                return [
                    'id' => $actividad->getKey(),
                    'tipo' => match ($actividad->event) { 'crear_paciente' => 'registro', 'actualizar_paciente' => 'actualizacion', default => 'estado' },
                    'evento' => match ($actividad->event) { 'crear_paciente' => 'Expediente registrado', 'actualizar_paciente' => 'Información actualizada', default => 'Estado del expediente' },
                    'descripcion' => $actividad->description,
                    'paciente' => $nombre ?: 'Paciente no disponible',
                    'responsable' => $actividad->causer?->name ?? 'Sin responsable registrado',
                    'fecha' => $actividad->created_at?->copy()->timezone('America/La_Paz')->format('Y-m-d H:i'),
                ];
            })->all();

        $alertas = [
            'pacientes_baja_adherencia' => $bajaAdherencia,
            'pacientes_sin_plan' => (clone $pacientes)->whereDoesntHave('planesAlimentarios', fn ($q) => $q->whereIn('estado_plan', ['aprobado', 'activo']))->count(),
            'planes_pendientes_revision' => (clone $planes)->whereIn('estado_plan', ['sugerido', 'en_revision'])->count(),
            'pacientes_sin_seguimiento_reciente' => $sinSeguimientoReciente,
            'recomendaciones_pendientes' => $recomendacionesMetricas['pendientes'],
            'citas_pendientes_proximas' => $actividad['citas_proximos_7_dias'],
        ];

        $predicciones = ['riesgo_alto' => 0, 'riesgo_medio' => 0, 'riesgo_bajo' => 0, 'sin_datos' => 0];
        $riesgoPorPaciente = collect();
        (clone $pacientes)->where('estado', 'activo')->each(function (Paciente $paciente) use (&$predicciones, $riesgoPorPaciente) {
            $prediccion = $this->predictor->predecir($paciente);
            $riesgoPorPaciente->put($paciente->getKey(), $prediccion['sin_datos'] ? 'sin_datos' : $prediccion['riesgo_baja_adherencia']);
            if ($prediccion['sin_datos']) {
                $predicciones['sin_datos']++;
            } else {
                $predicciones['riesgo_'.$prediccion['riesgo_baja_adherencia']]++;
            }
        });

        $planesPorPaciente = (clone $planes)->orderByDesc('fecha_inicio')->orderByDesc('id_plan_alimentario')->get()->unique('id_paciente')->keyBy('id_paciente');
        $pmosPorPaciente = $ultimosPmos->keyBy('id_paciente');
        $riPorPaciente = $ultimosRi->keyBy('id_paciente');
        $pacientesMetricas = (clone $pacientes)->with('user:id,name,estado')->orderBy('nombres')->orderBy('apellido_paterno')->get()
            ->map(function (Paciente $paciente) use ($planesPorPaciente, $pmosPorPaciente, $riPorPaciente, $riesgoPorPaciente, $adherencias): array {
                $plan = $planesPorPaciente->get($paciente->getKey());
                $pmos = $pmosPorPaciente->get($paciente->getKey());
                $ri = $riPorPaciente->get($paciente->getKey());
                $nombre = trim(collect([$paciente->nombres, $paciente->apellido_paterno, $paciente->apellido_materno])->filter()->join(' '));

                return [
                    'id' => $paciente->getKey(),
                    'nombre' => $nombre ?: "Paciente #{$paciente->getKey()}",
                    'ci' => $paciente->ci ?: 'Sin CI registrado',
                    'usuario' => $paciente->user?->name ?? 'Sin usuario asociado',
                    'estado_cuenta' => $paciente->user?->estado ?? 'sin_usuario',
                    'rol' => 'Paciente',
                    'estado_paciente' => $paciente->estado ?: 'sin_definir',
                    'origen_registro' => $paciente->origen_registro ?: 'sin_origen',
                    'plan' => $plan?->estado_plan ?? 'sin_plan',
                    'pmos' => $this->codigoEstado($pmos?->diagnostico_confirmado),
                    'ri' => $this->codigoEstado($ri?->resistencia_confirmada),
                    'riesgo' => $riesgoPorPaciente->get($paciente->getKey(), 'sin_datos'),
                    'adherencia' => $adherencias->get($paciente->getKey()),
                ];
            })->values()->all();

        return compact('resumen', 'diagnosticos', 'seguimiento', 'citas', 'actividad') + [
            'planes' => $planesMetricas,
            'recomendaciones_expertas' => $recomendacionesMetricas,
            'alertas' => $alertas,
            'alertas_admin' => $this->alertasAdmin($alertas),
            'prediccion_adherencia' => $predicciones,
            'actividad_reciente' => $this->actividadReciente(),
            'pacientes_metricas' => $pacientesMetricas,
            'usuarios_roles' => $usuariosPorRol,
            'usuarios_metricas' => $usuariosMetricas,
            'auditoria' => $auditoria,
            'accesos' => $accesos,
            'auditoria_origenes' => $origenesAuditoria,
            'actividad_tipos' => $actividadPorTipo,
            'accesos_roles' => $accesosPorRol,
            'accesos_metricas' => $accesosMetricas,
            'actividades_metricas' => $actividadesMetricas,
        ];
    }

    private function actividadReciente(): array
    {
        return Activity::query()
            ->with(['causer:id,name', 'subject'])
            ->where('event', '!=', 'regularizacion_auditoria_historica')
            ->latest('id')
            ->limit(7)
            ->get()
            ->map(function (Activity $actividad): array {
                $afectado = match (true) {
                    $actividad->subject instanceof Paciente => trim(collect([
                        $actividad->subject->nombres,
                        $actividad->subject->apellido_paterno,
                        $actividad->subject->apellido_materno,
                    ])->filter()->join(' ')),
                    $actividad->subject instanceof User => $actividad->subject->name,
                    default => null,
                };

                return [
                    'id' => $actividad->getKey(),
                    'descripcion' => $actividad->description,
                    'modulo' => $this->nombreModuloActividad($actividad->log_name),
                    'responsable' => $actividad->causer?->name ?? 'Proceso del sistema',
                    'afectado' => $afectado,
                    'fecha' => $actividad->created_at?->copy()->timezone('America/La_Paz')->format('d/m/Y H:i'),
                ];
            })
            ->all();
    }

    private function nombreModuloActividad(?string $log): string
    {
        return [
            'pacientes' => 'Pacientes',
            'usuarios' => 'Usuarios',
            'accesos' => 'Accesos',
            'respaldos_base_datos' => 'Base de datos',
            'roles' => 'Roles',
        ][$log] ?? ucfirst(str_replace('_', ' ', $log ?: 'Sistema'));
    }

    private function usuariosRol(string $rol): int
    {
        return User::query()->whereHas('roles', fn ($q) => $q->where('roles.nombre', $rol))->count();
    }

    private function ultimosPorPaciente(Collection $registros): Collection
    {
        return $registros->unique('id_paciente')->values();
    }

    private function fenotipos(Collection $registros): array
    {
        $resultado = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'no_clasificado' => 0];
        foreach ($registros as $registro) {
            $valor = strtoupper((string) $registro->fenotipo_pmos);
            $clave = in_array(substr($valor, 0, 1), ['A', 'B', 'C', 'D'], true) ? substr($valor, 0, 1) : 'no_clasificado';
            $resultado[$clave]++;
        }
        return $resultado;
    }

    private function conteos(Collection $registros, string $campo, array $valores): array
    {
        return collect($valores)->mapWithKeys(fn ($v) => [$v => $registros->filter(fn ($r) => ($r->{$campo} ?: 'no_evaluada') === $v)->count()])->all();
    }

    private function conteosConsulta($consulta, string $campo, array $valores): array
    {
        return collect($valores)->mapWithKeys(fn ($v) => [$v === 'sugerido' ? 'sugeridos' : ($v === 'aprobado' ? 'aprobados' : ($v === 'activo' ? 'activos' : ($v === 'rechazado' ? 'rechazados' : ($v === 'finalizado' ? 'finalizados' : $v)))) => (clone $consulta)->where($campo, $v)->count()])->all();
    }

    private function codigoEstado(?bool $valor): string
    {
        return $valor === true ? 'confirmado' : ($valor === false ? 'no_confirmado' : 'en_estudio');
    }

    private function adherenciasPorPaciente(Collection $registros): Collection
    {
        return $registros->groupBy('id_paciente')->map(function (Collection $items) {
            $puntos = $items->sum(fn ($s) => match ($s->estado_cumplimiento) {
                'completada' => 1,
                'parcial' => $s->porcentaje_consumido !== null ? $s->porcentaje_consumido / 100 : .5,
                'reemplazada' => .5,
                default => 0,
            });
            return round($puntos / max(1, $items->count()) * 100, 1);
        });
    }

    private function alertasAdmin(array $alertas): array
    {
        $definiciones = [
            ['pacientes_baja_adherencia', 'Baja adherencia', 'Pacientes con adherencia inferior al 60%.', 'alta', 'seguimiento'],
            ['pacientes_sin_plan', 'Pacientes sin plan vigente', 'Pacientes sin un plan aprobado o activo.', 'media', 'planes'],
            ['planes_pendientes_revision', 'Planes por revisar', 'Planes sugeridos o en revisión pendientes de gestión.', 'media', 'planes'],
            ['pacientes_sin_seguimiento_reciente', 'Seguimiento pendiente', 'Pacientes con plan vigente sin seguimiento en 7 días.', 'media', 'seguimiento'],
            ['recomendaciones_pendientes', 'Recomendaciones pendientes', 'Recomendaciones expertas pendientes de validación.', 'media', 'sistema_experto'],
            ['citas_pendientes_proximas', 'Citas próximas', 'Citas programadas o confirmadas en los próximos 7 días.', 'baja', 'citas'],
        ];
        return collect($definiciones)->filter(fn ($d) => $alertas[$d[0]] > 0)->map(fn ($d) => [
            'titulo' => $d[1], 'mensaje' => $alertas[$d[0]].' '.$d[2], 'severidad' => $d[3], 'categoria' => $d[4],
        ])->values()->all();
    }
}
