<?php

namespace App\Services\Nutricion;

use App\Models\Paciente;
use App\Models\RecomendacionNutricionalExperta;
use App\Models\RequerimientoNutricional;
use App\Services\SistemaExperto\HechosNutricionalesSistemaExpertoService;

class EstadoActualizacionRecomendacionNutricionalService
{
    private const SECCIONES = [
        'paciente' => 'datos personales relevantes',
        'diagnostico_pmos' => 'diagnóstico de SOMP',
        'diagnostico_resistencia_insulina' => 'diagnóstico de resistencia a la insulina',
        'evaluacion_nutricional' => 'evaluación nutricional',
        'habitos_alimentarios' => 'hábitos alimentarios',
        'preferencias_alimentarias' => 'preferencias alimentarias',
        'restricciones_alimentarias' => 'restricciones alimentarias',
        'objetivo_nutricional' => 'objetivo nutricional',
        'requerimiento_nutricional' => 'requerimiento nutricional',
        'disponibilidad_horaria' => 'disponibilidad horaria para las comidas',
    ];

    public function __construct(
        private readonly HechosNutricionalesSistemaExpertoService $hechosService,
    ) {}

    /** @return array{requiere_actualizacion: bool, motivos: list<string>} */
    public function evaluar(
        Paciente $paciente,
        ?RecomendacionNutricionalExperta $recomendacion,
        ?RequerimientoNutricional $requerimientoActual,
    ): array {
        if (! $recomendacion) {
            return ['requiere_actualizacion' => false, 'motivos' => []];
        }

        $motivos = [];
        if ($requerimientoActual && (int) $recomendacion->id_requerimiento_nutricional !== (int) $requerimientoActual->getKey()) {
            $motivos[] = 'Se calculó un requerimiento nutricional más reciente.';
        }

        $anteriores = $recomendacion->hechos_utilizados ?? [];
        if (! is_array($anteriores) || $anteriores === []) {
            $motivos[] = 'La orientación no conserva la trazabilidad necesaria para validar sus datos de entrada.';

            return ['requiere_actualizacion' => true, 'motivos' => $motivos];
        }

        $tieneTrazabilidadEstructurada = collect(array_keys(self::SECCIONES))
            ->contains(fn (string $seccion): bool => array_key_exists($seccion, $anteriores));
        if (! $tieneTrazabilidadEstructurada) {
            return [
                'requiere_actualizacion' => true,
                'motivos' => ['Esta orientación fue generada con una trazabilidad anterior. Genera una nueva versión para vincularla con los datos actuales.'],
            ];
        }

        $actuales = $this->hechosService->construirHechosNutricionales($paciente);
        foreach (self::SECCIONES as $seccion => $etiqueta) {
            $anterior = $this->seccionAnterior($anteriores, $seccion, $actuales[$seccion] ?? []);
            if ($anterior === null) {
                $motivos[] = "La orientación no conserva la trazabilidad de {$etiqueta}.";
                continue;
            }

            $actual = $actuales[$seccion] ?? [];
            if (! $this->sonIguales($anterior, $actual)) {
                $motivos[] = "Se actualizaron los datos de {$etiqueta}.";
            }
        }

        return [
            'requiere_actualizacion' => $motivos !== [],
            'motivos' => array_values(array_unique($motivos)),
        ];
    }

    private function seccionAnterior(array $hechos, string $seccion, mixed $referenciaActual): mixed
    {
        if (array_key_exists($seccion, $hechos)) {
            return $hechos[$seccion];
        }

        // Compatibilidad con recomendaciones antiguas que guardaron los hechos planos.
        if (! is_array($referenciaActual)) {
            return null;
        }

        $plano = [];
        foreach (array_keys($referenciaActual) as $campo) {
            if (array_key_exists($campo, $hechos)) {
                $plano[$campo] = $hechos[$campo];
            }
        }

        return $plano === [] ? null : $plano;
    }

    private function sonIguales(mixed $anterior, mixed $actual): bool
    {
        return $this->normalizar($anterior) === $this->normalizar($actual);
    }

    private function normalizar(mixed $valor): mixed
    {
        if (! is_array($valor)) {
            return is_numeric($valor) ? (float) $valor : $valor;
        }

        $normalizado = array_map(fn (mixed $item) => $this->normalizar($item), $valor);
        if (array_is_list($normalizado)) {
            usort($normalizado, fn (mixed $a, mixed $b) => json_encode($a) <=> json_encode($b));
        } else {
            ksort($normalizado);
        }

        return $normalizado;
    }
}
