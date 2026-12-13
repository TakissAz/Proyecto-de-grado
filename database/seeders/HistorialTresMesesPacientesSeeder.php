<?php

namespace Database\Seeders;

use App\Models\ConsultaNutricional;
use App\Models\EvaluacionNutricional;
use App\Models\HabitoAlimentario;
use App\Models\ObjetivoNutricional;
use App\Models\Paciente;
use App\Models\PreferenciaAlimentaria;
use App\Models\RequerimientoNutricional;
use App\Models\RestriccionAlimentaria;
use App\Models\SeguimientoSintomaPaciente;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Historial reproducible para demostración: cada paciente cuenta con tres
 * controles mensuales y nueve check-ins. Todos los datos son ficticios,
 * clínicamente coherentes y se crean/actualizan de forma idempotente.
 */
class HistorialTresMesesPacientesSeeder extends Seeder
{
    public function run(): void
    {
        $nutricionista = User::query()
            ->where('email', DatosClinicosNutricionalesRealistasSeeder::EMAIL_NUTRICION)
            ->first();
        if (! $nutricionista) {
            throw new RuntimeException('Primero ejecuta DatosClinicosNutricionalesRealistasSeeder.');
        }

        $pacientes = Paciente::query()
            ->whereIn('ci', DatosClinicosNutricionalesRealistasSeeder::identificacionesPacientes())
            ->orderBy('ci')
            ->get();

        if ($pacientes->count() !== DatosClinicosNutricionalesRealistasSeeder::TOTAL_PACIENTES) {
            throw new RuntimeException('La cohorte clínica de 85 pacientes no está completa.');
        }

        DB::transaction(function () use ($pacientes, $nutricionista): void {
            foreach ($pacientes as $indice => $paciente) {
                $this->crearHistorial($paciente, $indice + 1, $nutricionista);
            }
        });

        $this->command?->info('Historial de demostración: 85 pacientes con tres meses de controles y seguimiento registrado.');
    }

    private function crearHistorial(Paciente $paciente, int $numero, User $nutricionista): void
    {
        $talla = round(1.52 + (($numero % 16) * 0.01), 2);
        $pesoInicial = round((21.8 + (($numero * 7) % 100) / 10) * ($talla ** 2), 2);
        $edad = $paciente->fecha_nacimiento ? Carbon::parse($paciente->fecha_nacimiento)->age : 28;
        $preferencias = [
            ['pollo, quinua, palta y tomate', 'brócoli', 'horno y plancha'],
            ['avena, yogur sin lactosa, papaya y chía', 'hígado', 'vapor y plancha'],
            ['pescado, camote, verduras y arroz integral', 'berenjena', 'horno y salteado'],
            ['huevo, lentejas, espinaca y manzana', 'atún', 'guisado y plancha'],
            ['carne magra, papa, ensalada y papaya', 'coliflor', 'horno y vapor'],
        ];
        [$preferidos, $noPreferidos, $preparaciones] = $preferencias[$numero % count($preferencias)];

        foreach ([3, 2, 1] as $periodo) {
            $fecha = Carbon::today('America/La_Paz')->startOfMonth()->subMonthsNoOverflow($periodo)->addDays(4 + ($numero % 12));
            $peso = round(max(48, $pesoInicial - (($numero % 4 === 0 ? 1.4 : 0.7) * (4 - $periodo))), 2);
            $imc = round($peso / ($talla ** 2), 2);
            $cintura = round(68 + max(0, $imc - 21) * 2.1 - ((4 - $periodo) * 0.5), 1);
            $cadera = round($cintura + 14.5, 1);
            $actividad = ['sedentario', 'ligero', 'moderado'][$numero % 3];
            $objetivoPrincipal = $imc >= 25 ? 'perdida_peso' : 'mantenimiento';

            $consulta = ConsultaNutricional::withTrashed()->updateOrCreate(
                ['id_paciente' => $paciente->getKey(), 'fecha_consulta' => $fecha->toDateString()],
                [
                    'id_nutricionista' => $nutricionista->getKey(),
                    'motivo_consulta' => $periodo === 3 ? 'Valoración nutricional inicial y definición de metas.' : 'Control nutricional y ajuste de hábitos.',
                    'estado_consulta' => 'cerrada',
                    'observaciones_generales' => $periodo === 3
                        ? 'Se registraron hábitos, preferencias y metas realistas para iniciar el acompañamiento.'
                        : 'Control comparativo con revisión de medidas, adherencia y barreras reportadas.',
                    'estado' => true,
                    'deleted_at' => null,
                ],
            );
            if ($consulta->trashed()) $consulta->restore();

            $evaluacion = EvaluacionNutricional::withTrashed()->updateOrCreate(
                ['id_paciente' => $paciente->getKey(), 'fecha_evaluacion' => $fecha->toDateString()],
                [
                    'id_nutricionista' => $nutricionista->getKey(), 'id_consulta_nutricional' => $consulta->getKey(),
                    'peso' => $peso, 'talla' => $talla, 'imc' => $imc,
                    'circunferencia_cintura' => $cintura, 'circunferencia_cadera' => $cadera,
                    'indice_cintura_cadera' => round($cintura / $cadera, 2),
                    'porcentaje_grasa' => round(24 + max(0, $imc - 21) * .75, 1),
                    'masa_muscular' => round($peso * .34, 1), 'nivel_actividad' => $actividad,
                    'observaciones' => $periodo === 3
                        ? 'Medición inicial tomada en consulta presencial.'
                        : 'Control antropométrico comparado con la medición anterior.',
                    'estado' => true, 'deleted_at' => null,
                ],
            );
            if ($evaluacion->trashed()) $evaluacion->restore();

            HabitoAlimentario::withTrashed()->updateOrCreate(
                ['id_paciente' => $paciente->getKey(), 'id_consulta_nutricional' => $consulta->getKey()],
                [
                    'id_nutricionista' => $nutricionista->getKey(), 'comidas_por_dia' => 4,
                    'horarios_regulares' => $periodo < 3 || $numero % 3 !== 0,
                    'consume_desayuno' => $numero % 5 !== 0, 'consumo_agua_litros' => 1.5 + (($numero + $periodo) % 5) * .2,
                    'consumo_azucar' => $numero % 4 === 0 ? 'frecuente' : 'ocasional',
                    'consumo_ultraprocesados' => $periodo === 3 && $numero % 5 === 0 ? 'frecuente' : 'ocasional',
                    'consumo_frituras' => 'ocasional', 'consumo_bebidas_azucaradas' => $numero % 6 === 0 ? 'frecuente' : 'ocasional',
                    'frecuencia_frutas_verduras' => $periodo === 3 ? '3_a_4_veces_semana' : 'diario',
                    'cena_tardia' => $numero % 4 === 0, 'ansiedad_por_comida' => $numero % 5 === 0,
                    'hambre_nocturna' => $numero % 7 === 0,
                    'observaciones' => 'Hábitos alimentarios actualizados durante el control mensual.',
                    'estado' => true, 'deleted_at' => null,
                ],
            );

            PreferenciaAlimentaria::withTrashed()->updateOrCreate(
                ['id_paciente' => $paciente->getKey(), 'id_consulta_nutricional' => $consulta->getKey()],
                [
                    'id_nutricionista' => $nutricionista->getKey(), 'alimentos_preferidos' => $preferidos,
                    'alimentos_no_preferidos' => $noPreferidos, 'comidas_preferidas' => 'Preparaciones caseras con verduras y proteína.',
                    'comidas_frecuentes' => 'Desayuno ligero, almuerzo casero y cena temprana.',
                    'preparaciones_preferidas' => $preparaciones, 'sabores_preferidos' => $numero % 2 === 0 ? 'salado' : 'dulce suave',
                    'observaciones' => 'Preferencias revisadas con la paciente; se mantienen opciones accesibles.',
                    'estado' => true, 'deleted_at' => null,
                ],
            );

            RestriccionAlimentaria::withTrashed()->updateOrCreate(
                ['id_paciente' => $paciente->getKey(), 'id_consulta_nutricional' => $consulta->getKey()],
                [
                    'id_nutricionista' => $nutricionista->getKey(),
                    'alergias' => $numero % 11 === 0 ? 'maní' : null,
                    'intolerancias' => $numero % 7 === 0 ? 'lactosa' : null,
                    'alimentos_restringidos' => null,
                    'alimentos_no_tolerados' => $numero % 7 === 0 ? 'leche entera' : null,
                    'alimentos_rechazados' => $noPreferidos,
                    'observaciones' => 'Información declarada por la paciente y revisada en consulta.',
                    'estado' => true, 'deleted_at' => null,
                ],
            );

            $objetivo = ObjetivoNutricional::withTrashed()->updateOrCreate(
                ['id_paciente' => $paciente->getKey(), 'id_consulta_nutricional' => $consulta->getKey()],
                [
                    'id_nutricionista' => $nutricionista->getKey(), 'objetivo_principal' => $objetivoPrincipal,
                    'objetivo_secundario' => 'Mejorar regularidad de comidas, hidratación y bienestar digestivo.',
                    'meta_peso' => round($imc >= 25 ? $peso * .93 : $peso, 2),
                    'meta_cintura' => round(max(68, $cintura - 3), 1), 'plazo_semanas' => 12,
                    'enfoque_nutricional' => $numero % 3 === 0 ? 'bajo_indice_glucemico' : 'alimentacion_equilibrada',
                    'prioridad' => $imc >= 30 ? 'alta' : 'media',
                    'observaciones' => 'Meta revisada junto con la paciente según su evolución mensual.',
                    'estado' => true, 'deleted_at' => null,
                ],
            );

            $factor = match ($actividad) { 'sedentario' => 1.20, 'ligero' => 1.375, default => 1.55 };
            $tmb = round(10 * $peso + 6.25 * ($talla * 100) - 5 * $edad - 161, 2);
            $get = round($tmb * $factor, 2);
            $calorias = round(max(1300, $get - ($imc >= 25 ? 250 : 0)), 2);
            RequerimientoNutricional::withTrashed()->updateOrCreate(
                ['id_paciente' => $paciente->getKey(), 'fecha_calculo' => $fecha->toDateString()],
                [
                    'id_nutricionista' => $nutricionista->getKey(), 'id_consulta_nutricional' => $consulta->getKey(),
                    'id_evaluacion_nutricional' => $evaluacion->getKey(), 'id_objetivo_nutricional' => $objetivo->getKey(),
                    'peso_referencia' => $peso, 'talla_referencia' => $talla, 'edad_referencia' => $edad,
                    'nivel_actividad' => $actividad, 'factor_actividad' => $factor, 'tmb' => $tmb, 'get' => $get,
                    'ajuste_calorico' => $imc >= 25 ? -250 : 0, 'calorias_objetivo' => $calorias,
                    'proteinas_diarias' => round($calorias * .30 / 4, 2),
                    'carbohidratos_diarios' => round($calorias * .35 / 4, 2),
                    'grasas_diarias' => round($calorias * .35 / 9, 2), 'fibra_diaria' => 28,
                    'porcentaje_proteinas' => 30, 'porcentaje_carbohidratos' => 35, 'porcentaje_grasas' => 35,
                    'metodo_calculo' => 'mifflin_st_jeor',
                    'observaciones' => 'Cálculo actualizado con las medidas y actividad registradas en el control mensual.',
                    'reglas_aplicadas' => ['RN-001', 'RN-005'], 'estado' => true, 'deleted_at' => null,
                ],
            );

            foreach ([2, 12, 22] as $dia) {
                $fechaSintoma = $fecha->copy()->addDays($dia)->min(Carbon::today('America/La_Paz'));
                SeguimientoSintomaPaciente::withTrashed()->updateOrCreate(
                    ['id_paciente' => $paciente->getKey(), 'fecha_registro' => $fechaSintoma->toDateString()],
                    [
                        'nivel_energia' => ['media', 'alta', 'media'][($numero + $dia) % 3],
                        'hambre_durante_dia' => ['baja', 'moderada', 'alta'][($numero + $dia) % 3],
                        'ansiedad_por_comida' => $numero % 5 === 0 ? 'moderada' : 'leve',
                        'antojos_dulces' => $numero % 4 === 0 ? 'moderado' : 'leve',
                        'hambre_nocturna' => $numero % 7 === 0, 'hinchazon_abdominal' => $numero % 6 === 0 ? 'moderada' : 'leve',
                        'fatiga_post_comida' => 'leve', 'mareos_o_debilidad' => false, 'acne' => $numero % 3 === 0 ? 'leve' : 'ninguno',
                        'dolor_menstrual' => $numero % 4 === 0 ? 'leve' : 'ninguno', 'irregularidad_menstrual' => $numero % 5 !== 0,
                        'cambios_estado_animo' => 'leve', 'calidad_sueno' => $numero % 4 === 0 ? 'regular' : 'buena',
                        'horas_sueno' => 7 + (($numero + $dia) % 3) * .5, 'actividad_fisica' => $actividad === 'sedentario' ? 'caminata' : 'entrenamiento ligero',
                        'minutos_actividad' => 25 + (($numero + $dia) % 4) * 10, 'consumo_agua_litros' => 1.6 + (($numero + $dia) % 4) * .2,
                        'observaciones' => 'Check-in de bienestar completado por la paciente.', 'registrado_por' => $paciente->user_id,
                        'deleted_at' => null,
                    ],
                );
            }
        }
    }
}
