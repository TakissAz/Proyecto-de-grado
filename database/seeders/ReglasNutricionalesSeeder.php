<?php

namespace Database\Seeders;

use App\Models\ReglaNutricional;
use Illuminate\Database\Seeder;

class ReglasNutricionalesSeeder extends Seeder
{
    public function run(): void
    {
        $fuente = 'Criterio nutricional definido para el sistema.';

        $reglas = [
            [
                'codigo' => 'RN-001',
                'nombre' => 'Ajuste calórico para pérdida de peso',
                'tipo_regla' => 'ajuste_calorico',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => '=',
                'condicion_valor' => 'perdida_peso',
                'resultado' => ['ajuste_calorico' => -300],
                'prioridad' => 20,
                'descripcion' => 'Ajuste moderado para pérdida de peso.',
                'fuente' => $fuente,
            ],
            [
                'codigo' => 'RN-002',
                'nombre' => 'Ajuste calórico para mejora de resistencia a la insulina',
                'tipo_regla' => 'ajuste_calorico',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => '=',
                'condicion_valor' => 'mejora_resistencia_insulina',
                'resultado' => ['ajuste_calorico' => -200],
                'prioridad' => 30,
                'descripcion' => 'Ajuste moderado asociado a control metabólico.',
                'fuente' => $fuente,
            ],
            [
                'codigo' => 'RN-003',
                'nombre' => 'Ajuste calórico para control glucémico',
                'tipo_regla' => 'ajuste_calorico',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => '=',
                'condicion_valor' => 'control_glucemico',
                'resultado' => ['ajuste_calorico' => -200],
                'prioridad' => 30,
            ],
            [
                'codigo' => 'RN-004',
                'nombre' => 'Ajuste calórico para mejora de composición corporal',
                'tipo_regla' => 'ajuste_calorico',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => '=',
                'condicion_valor' => 'mejora_composicion_corporal',
                'resultado' => ['ajuste_calorico' => -100],
                'prioridad' => 20,
            ],
            [
                'codigo' => 'RN-005',
                'nombre' => 'Ajuste calórico para mantenimiento',
                'tipo_regla' => 'ajuste_calorico',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => '=',
                'condicion_valor' => 'mantenimiento',
                'resultado' => ['ajuste_calorico' => 0],
                'prioridad' => 20,
            ],
            [
                'codigo' => 'RN-006',
                'nombre' => 'Ajuste calórico para educación nutricional',
                'tipo_regla' => 'ajuste_calorico',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => '=',
                'condicion_valor' => 'educacion_nutricional',
                'resultado' => ['ajuste_calorico' => 0],
                'prioridad' => 10,
            ],
            [
                'codigo' => 'RN-007',
                'nombre' => 'Ajuste calórico por defecto',
                'tipo_regla' => 'ajuste_calorico',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => 'default',
                'condicion_valor' => null,
                'resultado' => ['ajuste_calorico' => 0],
                'prioridad' => 1,
            ],
            [
                'codigo' => 'RN-008',
                'nombre' => 'Distribución de macronutrientes para SOMP y RI',
                'tipo_regla' => 'distribucion_macros',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => 'in',
                'condicion_valor' => [
                    'perdida_peso',
                    'mejora_resistencia_insulina',
                    'control_glucemico',
                    'mejora_composicion_corporal',
                    'otro',
                ],
                'resultado' => [
                    'porcentaje_proteinas' => 30,
                    'porcentaje_carbohidratos' => 35,
                    'porcentaje_grasas' => 35,
                    'fibra_diaria' => 25,
                ],
                'prioridad' => 30,
                'descripcion' => 'Distribución moderada de carbohidratos y mayor proporción proteica para apoyo en SOMP/RI.',
                'fuente' => $fuente,
            ],
            [
                'codigo' => 'RN-009',
                'nombre' => 'Distribución de macronutrientes para mantenimiento',
                'tipo_regla' => 'distribucion_macros',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => 'in',
                'condicion_valor' => ['mantenimiento', 'educacion_nutricional'],
                'resultado' => [
                    'porcentaje_proteinas' => 25,
                    'porcentaje_carbohidratos' => 40,
                    'porcentaje_grasas' => 35,
                    'fibra_diaria' => 25,
                ],
                'prioridad' => 20,
            ],
            [
                'codigo' => 'RN-010',
                'nombre' => 'Distribución de macronutrientes por defecto',
                'tipo_regla' => 'distribucion_macros',
                'condicion_campo' => 'objetivo_principal',
                'condicion_operador' => 'default',
                'condicion_valor' => null,
                'resultado' => [
                    'porcentaje_proteinas' => 30,
                    'porcentaje_carbohidratos' => 35,
                    'porcentaje_grasas' => 35,
                    'fibra_diaria' => 25,
                ],
                'prioridad' => 1,
            ],
            [
                'codigo' => 'RN-011',
                'nombre' => 'Límite mínimo calórico',
                'tipo_regla' => 'limite_calorico',
                'condicion_campo' => 'calorias_objetivo',
                'condicion_operador' => '<',
                'condicion_valor' => 1200,
                'resultado' => [
                    'calorias_minimas' => 1200,
                    'observacion' => 'Se aplicó límite mínimo calórico de 1200 kcal/día.',
                ],
                'prioridad' => 100,
                'descripcion' => 'Regla de seguridad nutricional para evitar recomendaciones calóricas demasiado bajas.',
                'fuente' => $fuente,
            ],
        ];

        $fuenteOms = 'OMS, Healthy diet y guía sobre carbohidratos (consulta profesional individualizada).';
        $fuenteAda = 'ADA Standards of Care 2026: terapia nutricional individualizada.';
        $reglas = [...$reglas, ...[
            ['codigo' => 'RN-012', 'nombre' => 'Orientación para IMC elevado', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'imc', 'condicion_operador' => '>=', 'condicion_valor' => 30, 'resultado' => ['observacion' => 'IMC elevado: revisar el objetivo energético, actividad y seguimiento profesional sin sustituir la valoración individual.'], 'prioridad' => 90, 'descripcion' => 'Añade una alerta de seguimiento para obesidad según IMC registrado.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-013', 'nombre' => 'Orientación para IMC bajo', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'imc', 'condicion_operador' => '<', 'condicion_valor' => 18.5, 'resultado' => ['observacion' => 'IMC bajo: evitar restricciones energéticas no justificadas y priorizar evaluación nutricional individual.'], 'prioridad' => 95, 'descripcion' => 'Señala precaución ante propuestas hipocalóricas.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-014', 'nombre' => 'Orientación para actividad sedentaria', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'nivel_actividad', 'condicion_operador' => '=', 'condicion_valor' => 'sedentario', 'resultado' => ['observacion' => 'Actividad sedentaria: acompañar el plan alimentario con metas de movimiento acordadas con la paciente.'], 'prioridad' => 50, 'descripcion' => 'Integra el nivel de actividad registrado en la explicación del cálculo.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-015', 'nombre' => 'Orientación para actividad muy alta', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'nivel_actividad', 'condicion_operador' => '=', 'condicion_valor' => 'muy_activo', 'resultado' => ['observacion' => 'Actividad muy alta: revisar la distribución de energía y tiempos de comida alrededor de la actividad habitual.'], 'prioridad' => 50, 'descripcion' => 'Solicita revisar la oportunidad de las comidas en personas muy activas.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-016', 'nombre' => 'Orientación para resistencia a la insulina confirmada', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'resistencia_insulina_confirmada', 'condicion_operador' => '=', 'condicion_valor' => true, 'resultado' => ['observacion' => 'Resistencia a la insulina confirmada: individualizar la calidad de carbohidratos, energía total y metas metabólicas junto con nutrición.'], 'prioridad' => 85, 'descripcion' => 'Vincula el diagnóstico confirmado con una revisión nutricional individualizada.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-017', 'nombre' => 'Orientación para resistencia a la insulina severa', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'grado_resistencia', 'condicion_operador' => '=', 'condicion_valor' => 'severa', 'resultado' => ['observacion' => 'Resistencia a la insulina severa: priorizar coordinación entre endocrinología y nutrición antes de modificar el plan.'], 'prioridad' => 95, 'descripcion' => 'Hace visible la necesidad de coordinación clínica ante mayor complejidad metabólica.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-018', 'nombre' => 'Orientación para SOMP confirmado', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'diagnostico_pmos_confirmado', 'condicion_operador' => '=', 'condicion_valor' => true, 'resultado' => ['observacion' => 'SOMP confirmado: priorizar un patrón alimentario sostenible, rico en alimentos mínimamente procesados y adaptado a preferencias.'], 'prioridad' => 85, 'descripcion' => 'Incorpora SOMP confirmado al fundamento nutricional sin reemplazar la valoración profesional.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-019', 'nombre' => 'Orientación para riesgo metabólico alto por SOMP', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'riesgo_metabolico_pmos', 'condicion_operador' => 'in', 'condicion_valor' => ['alto', 'muy_alto'], 'resultado' => ['observacion' => 'Riesgo metabólico alto: reforzar seguimiento de objetivos metabólicos y la coordinación clínica interdisciplinaria.'], 'prioridad' => 90, 'descripcion' => 'Prioriza el seguimiento cuando el diagnóstico de SOMP reporta riesgo metabólico alto.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-020', 'nombre' => 'Orientación para pérdida de peso', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'perdida_peso', 'resultado' => ['observacion' => 'Objetivo de pérdida de peso: revisar el déficit energético, saciedad, adherencia y evolución en controles profesionales.'], 'prioridad' => 70, 'descripcion' => 'Explica los elementos que deben revisarse durante un objetivo de reducción de peso.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-021', 'nombre' => 'Orientación para control glucémico', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'control_glucemico', 'resultado' => ['observacion' => 'Control glucémico: priorizar calidad de carbohidratos, fibra dietaria y distribución individualizada de las comidas.'], 'prioridad' => 75, 'descripcion' => 'Añade fundamentos dietarios al objetivo metabólico registrado.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-022', 'nombre' => 'Orientación para mejora de resistencia a la insulina', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'mejora_resistencia_insulina', 'resultado' => ['observacion' => 'Mejora de resistencia a la insulina: evaluar adherencia, calidad alimentaria y horarios reales informados por la paciente.'], 'prioridad' => 75, 'descripcion' => 'Relaciona el objetivo con seguimiento de hábitos y horarios.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-023', 'nombre' => 'Orientación para composición corporal', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'mejora_composicion_corporal', 'resultado' => ['observacion' => 'Composición corporal: interpretar peso, cintura y masa muscular en conjunto y según la evolución individual.'], 'prioridad' => 65, 'descripcion' => 'Evita interpretar un único indicador de forma aislada.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-024', 'nombre' => 'Orientación para mantenimiento', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'mantenimiento', 'resultado' => ['observacion' => 'Mantenimiento: confirmar que la ingesta propuesta sea sostenible, variada y acorde al nivel de actividad registrado.'], 'prioridad' => 55, 'descripcion' => 'Fundamenta la revisión de planes de mantenimiento.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-025', 'nombre' => 'Orientación para educación nutricional', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'educacion_nutricional', 'resultado' => ['observacion' => 'Educación nutricional: priorizar metas prácticas, comprensión de porciones y seguimiento de cambios alcanzables.'], 'prioridad' => 50, 'descripcion' => 'Integra educación y adherencia en la recomendación.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-026', 'nombre' => 'Orientación para persona adulta mayor', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'edad', 'condicion_operador' => '>=', 'condicion_valor' => 60, 'resultado' => ['observacion' => 'Edad mayor: revisar apetito, tolerancia, funcionalidad y suficiencia nutricional en cada ajuste profesional.'], 'prioridad' => 80, 'descripcion' => 'Hace visible la evaluación de factores prácticos en personas mayores.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-027', 'nombre' => 'Orientación por calorías preliminares elevadas', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'calorias_objetivo', 'condicion_operador' => '>=', 'condicion_valor' => 2600, 'resultado' => ['observacion' => 'Energía preliminar elevada: confirmar actividad, medidas antropométricas y objetivo antes de validar el requerimiento.'], 'prioridad' => 60, 'descripcion' => 'Añade una verificación profesional para cálculos energéticos elevados.', 'fuente' => $fuenteOms],
        ]];

        // Seguimiento: utiliza los mismos umbrales operativos ya mostrados en el balance del plan
        // (85–115% y 100% como meta mínima de fibra). La nutricionista puede desactivar o editar
        // estas reglas desde el módulo de reglas, sin cambiar el motor.
        $reglas = [...$reglas, ...[
            ['codigo' => 'SN-001', 'nombre' => 'Carbohidratos diarios en o sobre el límite superior', 'tipo_regla' => 'seguimiento_nutricional', 'condicion_campo' => 'seguimiento_diario_carbohidratos_porcentaje', 'condicion_operador' => '>=', 'condicion_valor' => 115, 'resultado' => ['conclusion' => 'El aporte estimado de carbohidratos del día alcanza o supera el límite superior configurado para el objetivo.', 'recomendacion' => 'Revisar con nutrición la porción registrada y la composición de las comidas de ese día.'], 'prioridad' => 80, 'descripcion' => 'Evalúa el porcentaje diario frente a la meta del plan cuando las cuatro comidas tienen composición conocida.', 'fuente' => 'Parámetro operativo existente del balance del plan (límite superior 115%); validable por nutrición.'],
            ['codigo' => 'SN-002', 'nombre' => 'Carbohidratos semanales en o sobre el límite superior', 'tipo_regla' => 'seguimiento_nutricional', 'condicion_campo' => 'seguimiento_semanal_carbohidratos_porcentaje', 'condicion_operador' => '>=', 'condicion_valor' => 115, 'resultado' => ['conclusion' => 'El aporte estimado de carbohidratos del periodo alcanza o supera el límite superior configurado.', 'recomendacion' => 'Revisar la distribución semanal y contrastarla con los registros reales antes de ajustar el plan.'], 'prioridad' => 85, 'descripcion' => 'Evalúa el acumulado de días con datos completos; no infiere nutrientes de comidas reemplazadas.', 'fuente' => 'Parámetro operativo existente del balance del plan (límite superior 115%); validable por nutrición.'],
            ['codigo' => 'SN-003', 'nombre' => 'Meta semanal de fibra alcanzada', 'tipo_regla' => 'seguimiento_nutricional', 'condicion_campo' => 'seguimiento_semanal_fibra_porcentaje', 'condicion_operador' => '>=', 'condicion_valor' => 100, 'resultado' => ['conclusion' => 'La estimación del periodo alcanza la meta de fibra configurada.', 'recomendacion' => 'Mantener las fuentes de fibra bien toleradas y confirmar su adherencia en el siguiente control.'], 'prioridad' => 60, 'descripcion' => 'Reconoce el cumplimiento de la meta mínima de fibra en días con datos completos.', 'fuente' => 'Parámetro operativo existente del balance del plan (fibra: 100% cubre el mínimo recomendado); validable por nutrición.'],
        ]];

        $reglas = [
            ...$reglas,
            ...$this->reglasClinicasComplementarias($fuenteAda),
            ...$this->reglasSeguimientoPorRango(),
        ];

        foreach ($reglas as $regla) {
            $regla['descripcion'] ??= 'Regla parametrizable del sistema experto; su aplicación queda registrada en la trazabilidad del cálculo.';
            $regla['fuente'] ??= $fuente;
            $modelo = ReglaNutricional::withTrashed()->firstOrNew(['codigo' => $regla['codigo']]);
            $estadoElegido = $modelo->exists ? (bool) $modelo->estado : true;
            if ($modelo->trashed()) {
                $modelo->restore();
            }
            $modelo->fill([...$regla, 'estado' => $estadoElegido]);
            $modelo->saveQuietly();
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function reglasClinicasComplementarias(string $fuente): array
    {
        return [
            ['codigo' => 'RN-028', 'nombre' => 'Orientación para resistencia a la insulina moderada', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'grado_resistencia', 'condicion_operador' => 'in', 'condicion_valor' => ['moderada', 'severa'], 'resultado' => ['observacion' => 'Resistencia a la insulina moderada o severa: revisar calidad de carbohidratos, horarios disponibles y adherencia antes de ajustar porciones.'], 'prioridad' => 88, 'descripcion' => 'Hace visible un grado de resistencia que requiere revisión profesional.', 'fuente' => $fuente],
            ['codigo' => 'RN-029', 'nombre' => 'Orientación para riesgo de diabetes alto', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'riesgo_diabetes', 'condicion_operador' => '=', 'condicion_valor' => 'alto', 'resultado' => ['observacion' => 'Riesgo de diabetes alto: priorizar seguimiento interdisciplinario y verificar objetivos metabólicos individualizados.'], 'prioridad' => 92, 'descripcion' => 'Integra el riesgo de diabetes registrado por endocrinología al fundamento nutricional.', 'fuente' => $fuente],
            ['codigo' => 'RN-030', 'nombre' => 'Orientación para riesgo cardiometabólico alto', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'riesgo_cardiometabolico', 'condicion_operador' => '=', 'condicion_valor' => 'alto', 'resultado' => ['observacion' => 'Riesgo cardiometabólico alto: confirmar coordinación con endocrinología y evolución de indicadores antes de validar cambios del plan.'], 'prioridad' => 92, 'descripcion' => 'Incorpora la estratificación cardiometabólica ya registrada.', 'fuente' => $fuente],
            ['codigo' => 'RN-031', 'nombre' => 'Orientación para riesgo metabólico moderado por SOMP', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'riesgo_metabolico_pmos', 'condicion_operador' => '=', 'condicion_valor' => 'moderado', 'resultado' => ['observacion' => 'Riesgo metabólico moderado asociado a SOMP: reforzar seguimiento de hábitos, adherencia y datos clínicos.'], 'prioridad' => 78, 'descripcion' => 'Diferencia el seguimiento preventivo del riesgo metabólico alto.', 'fuente' => $fuente],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function reglasSeguimientoPorRango(): array
    {
        $fuente = 'Parámetro operativo existente del balance del plan: 85–115% como rango esperado y 100% como meta mínima de fibra; validable por nutrición.';
        $reglas = [];
        $nutrientes = ['calorias' => 'energía', 'proteinas' => 'proteínas', 'grasas' => 'grasas'];
        $codigo = 4;

        foreach (['diario' => 'del día', 'semanal' => 'del periodo'] as $periodo => $etiquetaPeriodo) {
            foreach ($nutrientes as $nutriente => $etiquetaNutriente) {
                $campo = "seguimiento_{$periodo}_{$nutriente}_porcentaje";
                $reglas[] = $this->reglaSeguimiento(sprintf('SN-%03d', $codigo++), ucfirst($etiquetaNutriente)." {$periodo} por debajo del rango esperado", $campo, '<=', 85, "El aporte estimado de {$etiquetaNutriente} {$etiquetaPeriodo} está por debajo del rango operativo del plan.", "Revisar registros y porciones antes de ajustar {$etiquetaNutriente} con nutrición.", 75, $fuente);
                $reglas[] = $this->reglaSeguimiento(sprintf('SN-%03d', $codigo++), ucfirst($etiquetaNutriente)." {$periodo} por encima del rango esperado", $campo, '>=', 115, "El aporte estimado de {$etiquetaNutriente} {$etiquetaPeriodo} alcanza o supera el límite superior operativo del plan.", "Revisar registros y porciones antes de ajustar {$etiquetaNutriente} con nutrición.", 80, $fuente);
            }

            $reglas[] = $this->reglaSeguimiento(sprintf('SN-%03d', $codigo++), "Carbohidratos {$periodo} por debajo del rango esperado", "seguimiento_{$periodo}_carbohidratos_porcentaje", '<=', 85, "El aporte estimado de carbohidratos {$etiquetaPeriodo} está por debajo del rango operativo del plan.", 'Revisar la distribución de alimentos fuente de carbohidratos y los registros reales antes de proponer un ajuste.', 75, $fuente);
            $reglas[] = $this->reglaSeguimiento(sprintf('SN-%03d', $codigo++), "Fibra {$periodo} por debajo de la meta", "seguimiento_{$periodo}_fibra_porcentaje", '<', 100, "La estimación de fibra {$etiquetaPeriodo} no alcanza la meta mínima configurada.", 'Revisar con nutrición las fuentes de fibra toleradas y la composición de las comidas registradas.', 70, $fuente);
        }

        $reglas[] = $this->reglaSeguimiento(sprintf('SN-%03d', $codigo), 'Meta diaria de fibra alcanzada', 'seguimiento_diario_fibra_porcentaje', '>=', 100, 'La estimación del día alcanza la meta de fibra configurada.', 'Mantener las fuentes de fibra que la paciente toleró y registrar cualquier cambio relevante.', 60, $fuente);

        return $reglas;
    }

    /** @return array<string, mixed> */
    private function reglaSeguimiento(string $codigo, string $nombre, string $campo, string $operador, float $valor, string $conclusion, string $recomendacion, int $prioridad, string $fuente): array
    {
        return [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'tipo_regla' => 'seguimiento_nutricional',
            'condicion_campo' => $campo,
            'condicion_operador' => $operador,
            'condicion_valor' => $valor,
            'resultado' => ['conclusion' => $conclusion, 'recomendacion' => $recomendacion],
            'prioridad' => $prioridad,
            'descripcion' => 'Evalúa únicamente registros con composición nutricional conocida; no interpreta reemplazos como comidas completas.',
            'fuente' => $fuente,
        ];
    }
}
