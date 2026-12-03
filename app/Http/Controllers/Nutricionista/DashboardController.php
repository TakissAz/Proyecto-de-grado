<?php

namespace App\Http\Controllers\Nutricionista;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\ConsultaNutricional;
use App\Models\PlanAlimentario;
use App\Models\SeguimientoComida;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\DerivacionNutricional;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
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
        $estadoPlan = $filtros['estado_plan'] ?? null;
        $nutricionistaId = $request->user()->getKey();
        $planes = PlanAlimentario::query()
            ->where('id_nutricionista', $nutricionistaId)
            ->when($desde, fn ($query, $fecha) => $query->whereDate('fecha_inicio', '>=', $fecha))
            ->when($hasta, fn ($query, $fecha) => $query->whereDate('fecha_inicio', '<=', $fecha))
            ->when($estadoPlan, fn ($query, $estado) => $query->where('estado_plan', $estado));
        $consultas = ConsultaNutricional::query()
            ->where('id_nutricionista', $nutricionistaId)
            ->when($desde, fn ($query, $fecha) => $query->whereDate('fecha_consulta', '>=', $fecha))
            ->when($hasta, fn ($query, $fecha) => $query->whereDate('fecha_consulta', '<=', $fecha));
        $pacientes = (clone $planes)->pluck('id_paciente')->merge((clone $consultas)->pluck('id_paciente'))->unique();
        $seguimientos = SeguimientoComida::query()
            ->whereHas('planAlimentario', fn ($query) => $query->where('id_nutricionista', $nutricionistaId))
            ->where('estado_cumplimiento', '!=', 'pendiente')
            ->when($desde, fn ($query, $fecha) => $query->whereDate('fecha_seguimiento', '>=', $fecha))
            ->when($hasta, fn ($query, $fecha) => $query->whereDate('fecha_seguimiento', '<=', $fecha))
            ->when($estadoPlan, fn ($query, $estado) => $query->whereHas(
                'planAlimentario',
                fn ($plan) => $plan->where('estado_plan', $estado),
            ));
        $totalSeguimientos = (clone $seguimientos)->count();
        $puntos = (clone $seguimientos)->get(['estado_cumplimiento', 'porcentaje_consumido'])->sum(fn ($item) => match ($item->estado_cumplimiento) {
            'completada' => 100,
            'parcial' => $item->porcentaje_consumido ?? 50,
            'reemplazada' => 50,
            default => 0,
        });

        $citas = Cita::query()->with('paciente:id_paciente,nombres,apellido_paterno,apellido_materno')
            ->where('id_profesional', $nutricionistaId)->where('tipo_profesional', 'nutricionista')
            ->when($desde, fn ($query, $fecha) => $query->whereDate('fecha_cita', '>=', $fecha))
            ->when($hasta, fn ($query, $fecha) => $query->whereDate('fecha_cita', '<=', $fecha))
            ->when(! $desde && ! $hasta, fn ($query) => $query->whereDate('fecha_cita', '>=', today()))
            ->whereIn('estado', ['programada', 'confirmada'])
            ->orderBy('fecha_cita')->orderBy('hora_inicio')->limit(8)->get()
            ->map(fn (Cita $cita) => [
                'id_cita' => $cita->getKey(), 'id_paciente' => $cita->id_paciente,
                'paciente' => trim("{$cita->paciente?->nombres} {$cita->paciente?->apellido_paterno} {$cita->paciente?->apellido_materno}"),
                'fecha' => $cita->fecha_cita?->toDateString(), 'hora' => substr((string) $cita->hora_inicio, 0, 5),
                'tipo_cita' => $cita->tipo_cita, 'modalidad' => $cita->modalidad, 'estado' => $cita->estado,
            ]);

        $pendientesRevision = SeguimientoComida::query()->whereHas('planAlimentario', fn ($query) => $query->where('id_nutricionista', $nutricionistaId))
            ->where('revisado_por_nutricionista', false)->where('estado_cumplimiento', '!=', 'pendiente')
            ->when($desde, fn ($query, $fecha) => $query->whereDate('fecha_seguimiento', '>=', $fecha))
            ->when($hasta, fn ($query, $fecha) => $query->whereDate('fecha_seguimiento', '<=', $fecha))
            ->count();

        return Inertia::render('Nutricionista/Dashboard', [
            'derivaciones' => Schema::hasTable('derivaciones_nutricionales') ? [
                'pendientes' => DerivacionNutricional::where('id_nutricionista', $nutricionistaId)->whereIn('estado', ['pendiente','vista'])->count(),
                'en_proceso' => DerivacionNutricional::where('id_nutricionista', $nutricionistaId)->where('estado', 'en_proceso')->count(),
            ] : ['pendientes'=>0,'en_proceso'=>0],
            'resumen' => [
                'total_pacientes' => $pacientes->count(),
                'planes_activos' => (clone $planes)->whereIn('estado_plan', ['aprobado', 'activo'])->count(),
                'consultas_mes' => (clone $consultas)->count(),
                'adherencia_promedio' => $totalSeguimientos ? round($puntos / $totalSeguimientos) : 0,
                'planes_por_aprobar' => (clone $planes)->where('estado_plan', 'sugerido')->count(),
                'seguimientos_por_revisar' => $pendientesRevision,
                'citas_hoy' => Cita::query()->where('id_profesional', $nutricionistaId)->where('tipo_profesional', 'nutricionista')->whereDate('fecha_cita', today())->whereIn('estado', ['programada', 'confirmada'])->count(),
            ],
            'proximasCitas' => $citas,
            'filtros' => [
                'desde' => $desde ?? '',
                'hasta' => $hasta ?? '',
                'segmento' => $estadoPlan ?? '',
            ],
        ]);
    }
}
