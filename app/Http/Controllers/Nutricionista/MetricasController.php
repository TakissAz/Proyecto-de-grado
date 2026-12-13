<?php

namespace App\Http\Controllers\Nutricionista;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\ConsultaNutricional;
use App\Models\PlanAlimentario;
use App\Models\SeguimientoComida;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MetricasController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $filtros = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'estado_plan' => ['nullable', Rule::in(['sugerido', 'en_revision', 'aprobado', 'activo', 'finalizado', 'rechazado'])],
        ]);
        $desde = $filtros['desde'] ?? null;
        $hasta = $filtros['hasta'] ?? null;
        $estado = $filtros['estado_plan'] ?? null;
        $profesional = $request->user()->getKey();

        $planes = PlanAlimentario::query()->where('id_nutricionista', $profesional)
            ->when($desde, fn ($q, $fecha) => $q->whereDate('fecha_inicio', '>=', $fecha))
            ->when($hasta, fn ($q, $fecha) => $q->whereDate('fecha_inicio', '<=', $fecha))
            ->when($estado, fn ($q, $valor) => $q->where('estado_plan', $valor));
        $consultas = ConsultaNutricional::query()->where('id_nutricionista', $profesional)
            ->when($desde, fn ($q, $fecha) => $q->whereDate('fecha_consulta', '>=', $fecha))
            ->when($hasta, fn ($q, $fecha) => $q->whereDate('fecha_consulta', '<=', $fecha));
        $seguimientos = SeguimientoComida::query()->whereHas('planAlimentario', fn ($q) => $q->where('id_nutricionista', $profesional))
            ->when($desde, fn ($q, $fecha) => $q->whereDate('fecha_seguimiento', '>=', $fecha))
            ->when($hasta, fn ($q, $fecha) => $q->whereDate('fecha_seguimiento', '<=', $fecha))
            ->when($estado, fn ($q, $valor) => $q->whereHas('planAlimentario', fn ($plan) => $plan->where('estado_plan', $valor)));
        $registros = (clone $seguimientos)->get(['id_paciente', 'estado_cumplimiento', 'porcentaje_consumido', 'registro_tardio', 'revisado_por_nutricionista']);
        $registrados = $registros->where('estado_cumplimiento', '!=', 'pendiente');
        $puntos = $registrados->sum(fn ($item) => match ($item->estado_cumplimiento) {
            'completada' => 100, 'parcial' => $item->porcentaje_consumido ?? 50, 'reemplazada' => 50, default => 0,
        });
        $citas = Cita::query()->where('id_profesional', $profesional)->where('tipo_profesional', 'nutricionista')
            ->when($desde, fn ($q, $fecha) => $q->whereDate('fecha_cita', '>=', $fecha))
            ->when($hasta, fn ($q, $fecha) => $q->whereDate('fecha_cita', '<=', $fecha));
        $pacientes = (clone $planes)->pluck('id_paciente')->merge((clone $consultas)->pluck('id_paciente'))->unique();

        $nombrePaciente = static fn ($paciente): string => trim(collect([$paciente?->nombres, $paciente?->apellido_paterno, $paciente?->apellido_materno])->filter()->implode(' ')) ?: 'Paciente sin nombre';
        $filaPaciente = static fn ($paciente, string $detalle): array => [
            'id' => $paciente?->id_paciente,
            'nombre' => $nombrePaciente($paciente),
            'ci' => $paciente?->ci ?: 'Sin CI registrado',
            'avatar_url' => $paciente?->user?->avatar_url,
            'detalle' => $detalle,
        ];
        $planesListado = (clone $planes)->with('paciente.user')->get();
        $pacientesSeguimiento = \App\Models\Paciente::query()->with('user')
            ->whereIn('id_paciente', $registros->pluck('id_paciente')->filter()->unique())
            ->get()->keyBy('id_paciente');
        $consultasListado = (clone $consultas)->with('paciente.user')->get();
        $citasListado = (clone $citas)->with('paciente.user')->get();
        $listadoSeguimiento = static function (string $campo, $valor) use ($registros, $pacientesSeguimiento, $filaPaciente): array {
            return $registros->filter(fn ($registro) => $registro->{$campo} === $valor)
                ->groupBy('id_paciente')
                ->map(function ($items, $id) use ($pacientesSeguimiento, $filaPaciente): array {
                    $cantidad = $items->count();
                    return $filaPaciente($pacientesSeguimiento->get($id), "{$cantidad} registro(s) asociado(s)");
                })->values()->all();
        };

        return Inertia::render('Nutricionista/Metricas', [
            'metricas' => [
                'resumen' => ['pacientes' => $pacientes->count(), 'planes_activos' => (clone $planes)->whereIn('estado_plan', ['aprobado', 'activo'])->count(), 'consultas' => (clone $consultas)->count(), 'adherencia' => $registrados->count() ? round($puntos / $registrados->count()) : 0],
                'planes' => ['total' => (clone $planes)->count(), 'activos' => (clone $planes)->where('estado_plan', 'activo')->count(), 'aprobados' => (clone $planes)->where('estado_plan', 'aprobado')->count(), 'revision' => (clone $planes)->where('estado_plan', 'en_revision')->count(), 'sugeridos' => (clone $planes)->where('estado_plan', 'sugerido')->count(), 'finalizados' => (clone $planes)->where('estado_plan', 'finalizado')->count(), 'rechazados' => (clone $planes)->where('estado_plan', 'rechazado')->count()],
                'seguimiento' => ['total' => $registros->count(), 'completada' => $registros->where('estado_cumplimiento', 'completada')->count(), 'parcial' => $registros->where('estado_cumplimiento', 'parcial')->count(), 'reemplazada' => $registros->where('estado_cumplimiento', 'reemplazada')->count(), 'no_realizada' => $registros->where('estado_cumplimiento', 'no_realizada')->count(), 'pendiente' => $registros->where('estado_cumplimiento', 'pendiente')->count(), 'oportuno' => $registrados->where('registro_tardio', false)->count(), 'tardio' => $registrados->where('registro_tardio', true)->count(), 'por_revisar' => $registrados->where('revisado_por_nutricionista', false)->count()],
                'consultas' => ['total' => (clone $consultas)->count(), 'abiertas' => (clone $consultas)->where('estado_consulta', 'abierta')->count(), 'cerradas' => (clone $consultas)->where('estado_consulta', 'cerrada')->count(), 'anuladas' => (clone $consultas)->where('estado_consulta', 'anulada')->count()],
                'citas' => ['total' => (clone $citas)->count(), 'pendientes' => (clone $citas)->whereIn('estado', ['programada', 'confirmada'])->count(), 'atendidas' => (clone $citas)->where('estado', 'atendida')->count(), 'canceladas' => (clone $citas)->whereIn('estado', ['cancelada', 'reprogramada', 'no_asistio'])->count(), 'hoy' => (clone $citas)->whereDate('fecha_cita', today())->count()],
            ],
            'listados' => [
                'planes' => $planesListado->groupBy('estado_plan')->map(fn ($items) => $items->map(fn ($plan) => $filaPaciente($plan->paciente, $plan->nombre ?: 'Plan alimentario'))->values()->all()),
                'seguimiento' => collect(['completada', 'parcial', 'reemplazada', 'no_realizada', 'pendiente'])->mapWithKeys(fn ($estadoSeguimiento) => [$estadoSeguimiento => $listadoSeguimiento('estado_cumplimiento', $estadoSeguimiento)])->all(),
                'puntualidad' => [
                    'oportuno' => $listadoSeguimiento('registro_tardio', false),
                    'tardio' => $listadoSeguimiento('registro_tardio', true),
                ],
                'consultas' => $consultasListado->groupBy('estado_consulta')->map(fn ($items) => $items->map(fn ($consulta) => $filaPaciente($consulta->paciente, 'Consulta del '.$consulta->fecha_consulta?->format('d/m/Y')))->values()->all()),
                'citas' => [
                    'pendiente' => $citasListado->filter(fn ($cita) => in_array($cita->estado, ['programada', 'confirmada'], true))->map(fn ($cita) => $filaPaciente($cita->paciente, 'Cita '.$cita->estado.' · '.$cita->fecha_cita?->format('d/m/Y')))->values()->all(),
                    'atendida' => $citasListado->where('estado', 'atendida')->map(fn ($cita) => $filaPaciente($cita->paciente, 'Cita atendida · '.$cita->fecha_cita?->format('d/m/Y')))->values()->all(),
                    'cancelada' => $citasListado->filter(fn ($cita) => in_array($cita->estado, ['cancelada', 'reprogramada', 'no_asistio'], true))->map(fn ($cita) => $filaPaciente($cita->paciente, 'Cita '.$cita->estado.' · '.$cita->fecha_cita?->format('d/m/Y')))->values()->all(),
                ],
            ],
        ]);
    }
}
