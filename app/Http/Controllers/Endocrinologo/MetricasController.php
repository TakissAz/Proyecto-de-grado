<?php

namespace App\Http\Controllers\Endocrinologo;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\ConsultaEndocrinologica;
use App\Models\DiagnosticoPmos;
use App\Models\DiagnosticoResistenciaInsulina;
use App\Models\Paciente;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class MetricasController extends Controller
{
    public function __invoke(): Response
    {
        $profesional = auth()->id();

        $consultas = ConsultaEndocrinologica::query()
            ->where('id_endocrinologo', $profesional)
            ->latest('fecha_consulta')
            ->latest('id_consulta_endocrinologica')
            ->get();

        $pmos = DiagnosticoPmos::query()
            ->where('id_endocrinologo', $profesional)
            ->latest('fecha_diagnostico')
            ->latest('id_diagnostico_pmos')
            ->get()
            ->unique('id_paciente')
            ->values();

        $ri = DiagnosticoResistenciaInsulina::query()
            ->where('id_endocrinologo', $profesional)
            ->latest('fecha_diagnostico')
            ->latest('id_diagnostico_ri')
            ->get()
            ->unique('id_paciente')
            ->values();

        $idsPacientes = $consultas->pluck('id_paciente')
            ->merge($pmos->pluck('id_paciente'))
            ->merge($ri->pluck('id_paciente'))
            ->filter()
            ->unique()
            ->values();

        $pacientes = Paciente::query()
            ->whereIn('id_paciente', $idsPacientes)
            ->get()
            ->keyBy('id_paciente');

        $consultaPorPaciente = $consultas->unique('id_paciente')->keyBy('id_paciente');
        $pmosPorPaciente = $pmos->keyBy('id_paciente');
        $riPorPaciente = $ri->keyBy('id_paciente');

        $citas = Cita::query()
            ->where('id_profesional', $profesional)
            ->where('tipo_profesional', 'endocrinologo')
            ->get();

        $citasPorPaciente = $citas
            ->groupBy('id_paciente')
            ->map(fn (Collection $agenda) => $agenda
                ->map(fn (Cita $cita) => $this->codigoCita($cita->estado))
                ->unique()
                ->values()
                ->all());

        return Inertia::render('Endocrinologo/Metricas', [
            'metricas' => [
                'resumen' => [
                    'pacientes' => $idsPacientes->count(),
                    'consultas' => $consultas->count(),
                    'pmos_confirmados' => $pmos->where('diagnostico_confirmado', true)->count(),
                    'ri_confirmadas' => $ri->where('resistencia_confirmada', true)->count(),
                ],
                'consultas' => [
                    'total' => $consultas->count(),
                    'sospecha_ambas' => $consultas->where('sospecha_pmos', true)->where('sospecha_resistencia_insulina', true)->count(),
                    'sospecha_pmos' => $consultas->where('sospecha_pmos', true)->where('sospecha_resistencia_insulina', false)->count(),
                    'sospecha_ri' => $consultas->where('sospecha_pmos', false)->where('sospecha_resistencia_insulina', true)->count(),
                    'sin_sospecha' => $consultas->where('sospecha_pmos', false)->where('sospecha_resistencia_insulina', false)->count(),
                ],
                'pmos' => [
                    'confirmado' => $pmos->where('diagnostico_confirmado', true)->count(),
                    'no_confirmado' => $pmos->whereStrict('diagnostico_confirmado', false)->count(),
                    'en_estudio' => $pmos->whereNull('diagnostico_confirmado')->count(),
                    'pendiente_validacion' => $pmos->where('estado_validacion_experta', 'pendiente')->count(),
                    'fenotipos' => $this->conteos($pmos, 'fenotipo_pmos', ['A', 'B', 'C', 'D', 'no_clasificado']),
                ],
                'ri' => [
                    'confirmada' => $ri->where('resistencia_confirmada', true)->count(),
                    'no_confirmada' => $ri->whereStrict('resistencia_confirmada', false)->count(),
                    'sin_evaluar' => $ri->whereNull('resistencia_confirmada')->count(),
                    'pendiente_validacion' => $ri->where('estado_validacion_experta', 'pendiente')->count(),
                    'grados' => $this->conteos($ri, 'grado_resistencia', ['leve', 'moderada', 'severa', 'no_evaluada']),
                ],
                'citas' => [
                    'total' => $citas->count(),
                    'pendientes' => $citas->whereIn('estado', ['programada', 'confirmada'])->count(),
                    'atendidas' => $citas->where('estado', 'atendida')->count(),
                    'canceladas' => $citas->whereIn('estado', ['cancelada', 'reprogramada', 'no_asistio'])->count(),
                    'hoy' => $citas->filter(fn (Cita $cita) => optional($cita->fecha_cita)->isToday())->count(),
                ],
            ],
            'pacientesClinicos' => $idsPacientes->map(function (int $id) use ($pacientes, $consultaPorPaciente, $pmosPorPaciente, $riPorPaciente, $citasPorPaciente): array {
                $paciente = $pacientes->get($id);
                $pmosActual = $pmosPorPaciente->get($id);
                $riActual = $riPorPaciente->get($id);
                $consulta = $consultaPorPaciente->get($id);
                $nombre = trim(implode(' ', array_filter([
                    $paciente?->nombres,
                    $paciente?->apellido_paterno,
                    $paciente?->apellido_materno,
                ])));

                return [
                    'id' => $id,
                    'nombre' => $nombre ?: "Paciente #{$id}",
                    'ci' => $paciente?->ci ?: 'Sin CI registrado',
                    'estado_cuenta' => $paciente?->estado ?: 'sin_definir',
                    'rol' => 'Paciente',
                    'ultima_consulta' => $consulta?->fecha_consulta?->format('Y-m-d'),
                    'pmos' => [
                        'estado' => $this->estadoBooleano($pmosActual?->diagnostico_confirmado, 'Confirmado', 'No confirmado', 'En estudio'),
                        'fenotipo' => $this->fenotipo($pmosActual?->fenotipo_pmos),
                        'pendiente' => $pmosActual?->estado_validacion_experta === 'pendiente',
                    ],
                    'ri' => [
                        'estado' => $this->estadoBooleano($riActual?->resistencia_confirmada, 'Confirmada', 'No confirmada', 'Sin evaluar'),
                        'grado' => $this->gradoRi($riActual?->grado_resistencia),
                        'pendiente' => $riActual?->estado_validacion_experta === 'pendiente',
                    ],
                    'filtros' => [
                        'pmos_estado' => $this->codigoEstado($pmosActual?->diagnostico_confirmado),
                        'ri_estado' => $this->codigoEstado($riActual?->resistencia_confirmada),
                        'cita_estados' => $citasPorPaciente->get($id, []),
                        'motivo_clinico' => $this->codigoMotivo($consulta),
                        'fenotipo_pmos' => $this->codigoFenotipo($pmosActual?->fenotipo_pmos),
                        'grado_ri' => $this->codigoGradoRi($riActual?->grado_resistencia),
                    ],
                ];
            })->values(),
        ]);
    }

    private function conteos(Collection $registros, string $campo, array $valores): array
    {
        return collect($valores)->mapWithKeys(function (string $valor) use ($registros, $campo): array {
            $cantidad = $registros->filter(function ($registro) use ($campo, $valor): bool {
                $actual = (string) ($registro->{$campo} ?? '');

                if ($campo === 'fenotipo_pmos') {
                    return strtoupper(substr($actual, 0, 1)) === $valor
                        || ($valor === 'no_clasificado' && ! in_array(strtoupper(substr($actual, 0, 1)), ['A', 'B', 'C', 'D'], true));
                }

                return ($actual ?: 'no_evaluada') === $valor;
            })->count();

            return [$valor => $cantidad];
        })->all();
    }

    private function estadoBooleano(?bool $valor, string $si, string $no, string $sinDato): string
    {
        return $valor === true ? $si : ($valor === false ? $no : $sinDato);
    }

    private function codigoEstado(?bool $valor): string
    {
        return $valor === true ? 'confirmado' : ($valor === false ? 'no_confirmado' : 'en_estudio');
    }

    private function codigoCita(?string $estado): string
    {
        return match ($estado) {
            'programada', 'confirmada' => 'pendiente',
            'atendida' => 'atendida',
            'cancelada', 'reprogramada', 'no_asistio' => 'cancelada',
            default => 'sin_cita',
        };
    }

    private function codigoMotivo(?ConsultaEndocrinologica $consulta): string
    {
        if (! $consulta) {
            return 'sin_sospecha';
        }

        if ($consulta->sospecha_pmos && $consulta->sospecha_resistencia_insulina) {
            return 'ambas';
        }

        return $consulta->sospecha_pmos ? 'pmos' : ($consulta->sospecha_resistencia_insulina ? 'ri' : 'sin_sospecha');
    }

    private function codigoFenotipo(?string $fenotipo): string
    {
        $letra = strtoupper(substr((string) $fenotipo, 0, 1));

        return in_array($letra, ['A', 'B', 'C', 'D'], true) ? strtolower($letra) : 'no_clasificado';
    }

    private function codigoGradoRi(?string $grado): string
    {
        return in_array($grado, ['leve', 'moderada', 'severa'], true) ? $grado : 'no_evaluada';
    }

    private function fenotipo(?string $fenotipo): string
    {
        $letra = strtoupper(substr((string) $fenotipo, 0, 1));

        return in_array($letra, ['A', 'B', 'C', 'D'], true) ? "Fenotipo {$letra}" : 'Sin clasificar';
    }

    private function gradoRi(?string $grado): string
    {
        return match ($grado) {
            'leve' => 'Leve',
            'moderada' => 'Moderada',
            'severa' => 'Severa',
            default => 'No evaluada',
        };
    }
}
