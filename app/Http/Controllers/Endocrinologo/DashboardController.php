<?php

namespace App\Http\Controllers\Endocrinologo;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\ConsultaEndocrinologica;
use App\Models\DiagnosticoPmos;
use App\Models\DiagnosticoResistenciaInsulina;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Validation\Rule;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $filtros = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
            'estado_clinico' => ['nullable', Rule::in(['confirmado', 'pendiente', 'no_confirmado'])],
        ]);
        $desde = $filtros['desde'] ?? null;
        $hasta = $filtros['hasta'] ?? null;
        $estadoClinico = $filtros['estado_clinico'] ?? null;
        $endocrinologoId = $request->user()->getKey();
        $consultas = ConsultaEndocrinologica::query()
            ->where('id_endocrinologo', $endocrinologoId)
            ->when($desde, fn ($query, $fecha) => $query->whereDate('fecha_consulta', '>=', $fecha))
            ->when($hasta, fn ($query, $fecha) => $query->whereDate('fecha_consulta', '<=', $fecha));
        $pmos = DiagnosticoPmos::query()
            ->where('id_endocrinologo', $endocrinologoId)
            ->when($desde, fn ($query, $fecha) => $query->whereDate('fecha_diagnostico', '>=', $fecha))
            ->when($hasta, fn ($query, $fecha) => $query->whereDate('fecha_diagnostico', '<=', $fecha));
        $ri = DiagnosticoResistenciaInsulina::query()
            ->where('id_endocrinologo', $endocrinologoId)
            ->when($desde, fn ($query, $fecha) => $query->whereDate('fecha_diagnostico', '>=', $fecha))
            ->when($hasta, fn ($query, $fecha) => $query->whereDate('fecha_diagnostico', '<=', $fecha));

        if ($estadoClinico === 'confirmado') {
            $pmos->where('diagnostico_confirmado', true);
            $ri->where('resistencia_confirmada', true);
        } elseif ($estadoClinico === 'pendiente') {
            $pmos->where('estado_validacion_experta', 'pendiente');
            $ri->where('estado_validacion_experta', 'pendiente');
        } elseif ($estadoClinico === 'no_confirmado') {
            $pmos->where('diagnostico_confirmado', false);
            $ri->where('resistencia_confirmada', false);
        }

        $pacientesDiagnostico = (clone $pmos)->pluck('id_paciente')->merge((clone $ri)->pluck('id_paciente'));
        $pacientes = ($estadoClinico
            ? $pacientesDiagnostico
            : (clone $consultas)->pluck('id_paciente')->merge($pacientesDiagnostico))
            ->unique();

        $citas = Cita::query()->with('paciente:id_paciente,nombres,apellido_paterno,apellido_materno')
            ->where('id_profesional', $endocrinologoId)->where('tipo_profesional', 'endocrinologo')
            ->when($desde, fn ($query, $fecha) => $query->whereDate('fecha_cita', '>=', $fecha))
            ->when($hasta, fn ($query, $fecha) => $query->whereDate('fecha_cita', '<=', $fecha))
            ->when(! $desde && ! $hasta, fn ($query) => $query->whereDate('fecha_cita', '>=', today()))
            ->when($estadoClinico, fn ($query) => $query->whereIn('id_paciente', $pacientes))
            ->whereIn('estado', ['programada', 'confirmada'])
            ->orderBy('fecha_cita')->orderBy('hora_inicio')->limit(8)->get()
            ->map(fn (Cita $cita) => [
                'id_cita' => $cita->getKey(), 'id_paciente' => $cita->id_paciente,
                'paciente' => trim("{$cita->paciente?->nombres} {$cita->paciente?->apellido_paterno} {$cita->paciente?->apellido_materno}"),
                'fecha' => $cita->fecha_cita?->toDateString(), 'hora' => substr((string) $cita->hora_inicio, 0, 5),
                'motivo' => $cita->motivo, 'tipo_cita' => $cita->tipo_cita, 'modalidad' => $cita->modalidad, 'estado' => $cita->estado,
            ]);

        return Inertia::render('Endocrinologo/Dashboard', [
            'resumen' => [
                'total_pacientes' => $pacientes->count(),
                'consultas_mes' => (clone $consultas)->count(),
                'pmos_confirmados' => (clone $pmos)->where('diagnostico_confirmado', true)->count(),
                'ri_confirmados' => (clone $ri)->where('resistencia_confirmada', true)->count(),
                'validaciones_pendientes_pmos' => (clone $pmos)->where('generado_por_motor_experto', true)->where('estado_validacion_experta', 'pendiente')->count(),
                'validaciones_pendientes_ri' => (clone $ri)->where('generado_por_motor_experto', true)->where('estado_validacion_experta', 'pendiente')->count(),
                'citas_hoy' => Cita::query()->where('id_profesional', $endocrinologoId)->where('tipo_profesional', 'endocrinologo')->whereDate('fecha_cita', today())->whereIn('estado', ['programada', 'confirmada'])->count(),
            ],
            'proximasCitas' => $citas,
            'filtros' => [
                'desde' => $desde ?? '',
                'hasta' => $hasta ?? '',
                'segmento' => $estadoClinico ?? '',
            ],
        ]);
    }
}
