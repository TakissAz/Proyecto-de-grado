<?php

namespace App\Services\Nutricion;

use App\Models\Paciente;
use App\Models\PlanAlimentario;
use App\Models\ReglaNutricional;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class EvaluacionSeguimientoNutricionalService
{
    private const NUTRIENTES = ['calorias', 'proteinas', 'carbohidratos', 'grasas', 'fibra'];

    /**
     * Estima el aporte únicamente cuando existe una porción registrada.
     * Una comida reemplazada no se equipara al plato planificado: su composición no está registrada.
     */
    public function evaluar(PlanAlimentario $plan, Paciente $paciente): array
    {
        $plan->loadMissing('dias.comidas.seguimientosComidas');
        $hoy = Carbon::today('America/La_Paz');
        $dias = $plan->dias->filter(fn ($dia) => ! $dia->fecha || $dia->fecha->lte($hoy))->values();
        $objetivoDia = $this->objetivoDiario($plan);
        $diario = $dias->map(fn ($dia) => $this->evaluarDia($dia, $paciente->getKey(), $objetivoDia))->all();

        $semanal = $this->consolidar($diario, $objetivoDia);
        $reglas = [];
        foreach ($diario as $dia) {
            if ($dia['datos_suficientes']) {
                $reglas = [...$reglas, ...$this->evaluarReglas($dia['hechos'], 'diario', $dia['fecha'])];
            }
        }
        if ($semanal['datos_suficientes']) {
            $reglas = [...$reglas, ...$this->evaluarReglas($semanal['hechos'], 'semanal')];
        }

        return [
            'metodologia' => 'Estimación basada en el aporte planificado y el porcentaje consumido registrado. Los reemplazos no se cuantifican hasta contar con su composición nutricional.',
            'diario' => $diario,
            'semanal' => collect($semanal)->except('hechos')->all(),
            'reglas_aplicadas' => collect($reglas)->unique(fn (array $regla) => $regla['codigo'].'-'.$regla['periodo'].'-'.$regla['fecha'])->values()->all(),
        ];
    }

    private function evaluarDia(object $dia, int $pacienteId, array $objetivo): array
    {
        $comidas = $dia->comidas;
        $registros = $comidas->mapWithKeys(fn ($comida) => [$comida->getKey() => $comida->seguimientosComidas->firstWhere('id_paciente', $pacienteId)]);
        $estimado = $this->vacio();
        $reemplazos = 0;
        $registradas = 0;

        foreach ($comidas as $comida) {
            $registro = $registros->get($comida->getKey());
            if (! $registro || $registro->estado_cumplimiento === 'pendiente') continue;
            $registradas++;
            if ($registro->estado_cumplimiento === 'reemplazada') {
                $reemplazos++;
                continue;
            }
            $factor = match ($registro->estado_cumplimiento) {
                'completada' => 1.0,
                'parcial' => max(0, min(100, (float) ($registro->porcentaje_consumido ?? 50))) / 100,
                default => 0.0,
            };
            foreach (self::NUTRIENTES as $nutriente) {
                $campo = $nutriente === 'fibra' ? 'fibra_total' : "{$nutriente}_totales";
                $estimado[$nutriente] += (float) ($comida->{$campo} ?? 0) * $factor;
            }
        }
        $estimado = $this->redondear($estimado);
        $porcentajes = $this->porcentajes($estimado, $objetivo);
        $datosSuficientes = $comidas->isNotEmpty() && $registradas === $comidas->count() && $reemplazos === 0;

        return [
            'fecha' => $dia->fecha?->toDateString(),
            'nombre_dia' => $dia->nombre_dia,
            'objetivo' => $objetivo,
            'consumo_estimado' => $estimado,
            'porcentajes_objetivo' => $porcentajes,
            'comidas_planificadas' => $comidas->count(),
            'comidas_registradas' => $registradas,
            'reemplazos_sin_composicion' => $reemplazos,
            'datos_suficientes' => $datosSuficientes,
            'hechos' => $this->hechos($porcentajes, 'diario'),
        ];
    }

    private function consolidar(array $dias, array $objetivoDia): array
    {
        $objetivo = $this->multiplicar($objetivoDia, count($dias));
        $estimado = $this->vacio();
        foreach ($dias as $dia) foreach (self::NUTRIENTES as $nutriente) $estimado[$nutriente] += $dia['consumo_estimado'][$nutriente];
        $estimado = $this->redondear($estimado);
        $porcentajes = $this->porcentajes($estimado, $objetivo);
        $diasSuficientes = collect($dias)->where('datos_suficientes', true)->count();
        $desviacionesCarbohidratos = collect($dias)->filter(fn (array $dia) => $dia['datos_suficientes'] && $dia['porcentajes_objetivo']['carbohidratos'] >= 115)->count();

        return [
            'objetivo' => $objetivo,
            'consumo_estimado' => $estimado,
            'porcentajes_objetivo' => $porcentajes,
            'dias_evaluados' => count($dias),
            'dias_con_datos_suficientes' => $diasSuficientes,
            'reemplazos_sin_composicion' => array_sum(array_column($dias, 'reemplazos_sin_composicion')),
            'datos_suficientes' => count($dias) > 0 && $diasSuficientes === count($dias),
            'tendencias' => ['dias_con_carbohidratos_en_o_sobre_limite_superior' => $desviacionesCarbohidratos],
            'hechos' => $this->hechos($porcentajes, 'semanal'),
        ];
    }

    private function evaluarReglas(array $hechos, string $periodo, ?string $fecha = null): array
    {
        return ReglaNutricional::query()->where('estado', true)->where('tipo_regla', 'seguimiento_nutricional')
            ->orderByDesc('prioridad')->orderBy('id_regla_nutricional')->get()
            ->filter(fn (ReglaNutricional $regla) => $regla->aplica($hechos))
            ->map(fn (ReglaNutricional $regla) => [
                'codigo' => $regla->codigo, 'nombre' => $regla->nombre, 'periodo' => $periodo, 'fecha' => $fecha,
                'prioridad' => $regla->prioridad, 'conclusion' => $regla->resultado['conclusion'] ?? $regla->resultado['observacion'] ?? null,
                'recomendacion' => $regla->resultado['recomendacion'] ?? null, 'justificacion' => $regla->descripcion,
                'origen' => $regla->fuente, 'condicion' => ['campo' => $regla->condicion_campo, 'operador' => $regla->condicion_operador, 'valor' => $regla->condicion_valor],
            ])->values()->all();
    }

    private function hechos(array $porcentajes, string $periodo): array
    {
        return collect($porcentajes)->mapWithKeys(fn ($valor, $nutriente) => ["seguimiento_{$periodo}_{$nutriente}_porcentaje" => $valor])->all();
    }

    private function objetivoDiario(PlanAlimentario $plan): array
    {
        return [
            'calorias' => (float) $plan->calorias_objetivo,
            'proteinas' => (float) $plan->proteinas_objetivo,
            'carbohidratos' => (float) $plan->carbohidratos_objetivo,
            'grasas' => (float) $plan->grasas_objetivo,
            'fibra' => (float) $plan->fibra_objetivo,
        ];
    }

    private function porcentajes(array $valores, array $objetivos): array
    {
        return collect(self::NUTRIENTES)->mapWithKeys(fn ($nutriente) => [$nutriente => $objetivos[$nutriente] > 0 ? round(($valores[$nutriente] / $objetivos[$nutriente]) * 100, 2) : null])->all();
    }
    private function vacio(): array { return array_fill_keys(self::NUTRIENTES, 0.0); }
    private function multiplicar(array $valores, int $factor): array { return collect($valores)->map(fn ($valor) => round($valor * $factor, 2))->all(); }
    private function redondear(array $valores): array { return collect($valores)->map(fn ($valor) => round($valor, 2))->all(); }
}
