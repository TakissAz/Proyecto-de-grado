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
                'nombre' => 'Distribución de macronutrientes para PMOS y RI',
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
                'descripcion' => 'Distribución moderada de carbohidratos y mayor proporción proteica para apoyo en PMOS/RI.',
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
            ['codigo' => 'RN-018', 'nombre' => 'Orientación para PMOS confirmado', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'diagnostico_pmos_confirmado', 'condicion_operador' => '=', 'condicion_valor' => true, 'resultado' => ['observacion' => 'PMOS confirmado: priorizar un patrón alimentario sostenible, rico en alimentos mínimamente procesados y adaptado a preferencias.'], 'prioridad' => 85, 'descripcion' => 'Incorpora PMOS confirmado al fundamento nutricional sin reemplazar la valoración profesional.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-019', 'nombre' => 'Orientación para riesgo metabólico alto por PMOS', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'riesgo_metabolico_pmos', 'condicion_operador' => 'in', 'condicion_valor' => ['alto', 'muy_alto'], 'resultado' => ['observacion' => 'Riesgo metabólico alto: reforzar seguimiento de objetivos metabólicos y la coordinación clínica interdisciplinaria.'], 'prioridad' => 90, 'descripcion' => 'Prioriza el seguimiento cuando el diagnóstico de PMOS reporta riesgo metabólico alto.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-020', 'nombre' => 'Orientación para pérdida de peso', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'perdida_peso', 'resultado' => ['observacion' => 'Objetivo de pérdida de peso: revisar el déficit energético, saciedad, adherencia y evolución en controles profesionales.'], 'prioridad' => 70, 'descripcion' => 'Explica los elementos que deben revisarse durante un objetivo de reducción de peso.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-021', 'nombre' => 'Orientación para control glucémico', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'control_glucemico', 'resultado' => ['observacion' => 'Control glucémico: priorizar calidad de carbohidratos, fibra dietaria y distribución individualizada de las comidas.'], 'prioridad' => 75, 'descripcion' => 'Añade fundamentos dietarios al objetivo metabólico registrado.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-022', 'nombre' => 'Orientación para mejora de resistencia a la insulina', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'mejora_resistencia_insulina', 'resultado' => ['observacion' => 'Mejora de resistencia a la insulina: evaluar adherencia, calidad alimentaria y horarios reales informados por la paciente.'], 'prioridad' => 75, 'descripcion' => 'Relaciona el objetivo con seguimiento de hábitos y horarios.', 'fuente' => $fuenteAda],
            ['codigo' => 'RN-023', 'nombre' => 'Orientación para composición corporal', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'mejora_composicion_corporal', 'resultado' => ['observacion' => 'Composición corporal: interpretar peso, cintura y masa muscular en conjunto y según la evolución individual.'], 'prioridad' => 65, 'descripcion' => 'Evita interpretar un único indicador de forma aislada.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-024', 'nombre' => 'Orientación para mantenimiento', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'mantenimiento', 'resultado' => ['observacion' => 'Mantenimiento: confirmar que la ingesta propuesta sea sostenible, variada y acorde al nivel de actividad registrado.'], 'prioridad' => 55, 'descripcion' => 'Fundamenta la revisión de planes de mantenimiento.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-025', 'nombre' => 'Orientación para educación nutricional', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'objetivo_principal', 'condicion_operador' => '=', 'condicion_valor' => 'educacion_nutricional', 'resultado' => ['observacion' => 'Educación nutricional: priorizar metas prácticas, comprensión de porciones y seguimiento de cambios alcanzables.'], 'prioridad' => 50, 'descripcion' => 'Integra educación y adherencia en la recomendación.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-026', 'nombre' => 'Orientación para persona adulta mayor', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'edad', 'condicion_operador' => '>=', 'condicion_valor' => 60, 'resultado' => ['observacion' => 'Edad mayor: revisar apetito, tolerancia, funcionalidad y suficiencia nutricional en cada ajuste profesional.'], 'prioridad' => 80, 'descripcion' => 'Hace visible la evaluación de factores prácticos en personas mayores.', 'fuente' => $fuenteOms],
            ['codigo' => 'RN-027', 'nombre' => 'Orientación por calorías preliminares elevadas', 'tipo_regla' => 'orientacion_clinica', 'condicion_campo' => 'calorias_objetivo', 'condicion_operador' => '>=', 'condicion_valor' => 2600, 'resultado' => ['observacion' => 'Energía preliminar elevada: confirmar actividad, medidas antropométricas y objetivo antes de validar el requerimiento.'], 'prioridad' => 60, 'descripcion' => 'Añade una verificación profesional para cálculos energéticos elevados.', 'fuente' => $fuenteOms],
        ]];

        foreach ($reglas as $regla) {
            ReglaNutricional::withTrashed()->updateOrCreate(
                ['codigo' => $regla['codigo']],
                [...$regla, 'estado' => true, 'deleted_at' => null],
            );
        }
    }
}
