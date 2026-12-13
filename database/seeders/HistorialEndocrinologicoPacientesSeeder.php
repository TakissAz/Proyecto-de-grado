<?php

namespace Database\Seeders;

use App\Models\ConsultaEndocrinologica;
use App\Models\AntecedenteEndocrinoMetabolico;
use App\Models\DiagnosticoPmos;
use App\Models\DiagnosticoResistenciaInsulina;
use App\Models\EvaluacionEcografica;
use App\Models\EvaluacionFisicaEndocrina;
use App\Models\HistoriaHiperandrogenica;
use App\Models\HistoriaMenstrual;
use App\Models\Paciente;
use App\Models\ResultadoDiferencialEndocrino;
use App\Models\ResultadoGlucosaInsulina;
use App\Models\ResultadoPerfilAndrogenico;
use App\Models\ResultadoPerfilGonadotropo;
use App\Models\ResultadoPerfilLipidico;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Controles endocrinológicos ficticios y coherentes para la demostración.
 * Cada paciente de la misma cohorte nutricional recibe seis controles en tres
 * meses, con historia menstrual, signos clínicos y evolución metabólica.
 */
class HistorialEndocrinologicoPacientesSeeder extends Seeder
{
    private const CONTROLES_POR_PACIENTE = 6;

    public function run(): void
    {
        $endocrinologo = User::query()
            ->where('email', DatosClinicosNutricionalesRealistasSeeder::EMAIL_ENDOCRINOLOGIA)
            ->first();
        $pacientes = Paciente::query()
            ->whereIn('ci', DatosClinicosNutricionalesRealistasSeeder::identificacionesPacientes())
            ->orderBy('ci')
            ->get();

        if (! $endocrinologo || $pacientes->count() !== DatosClinicosNutricionalesRealistasSeeder::TOTAL_PACIENTES) {
            throw new RuntimeException('La cohorte endocrinológica debe usar los mismos 85 pacientes de nutrición.');
        }

        DB::transaction(function () use ($pacientes, $endocrinologo): void {
            foreach ($pacientes as $indice => $paciente) {
                $this->crearControles($paciente, $indice + 1, $endocrinologo);
            }

            $this->completarContextosAntecedentes($pacientes->pluck('id_paciente')->all());
            $this->normalizarEvolucionFisica($pacientes);
            $this->normalizarEvolucionHiperandrogenismo($pacientes);
        });

        $this->command?->info('Historial endocrinológico: 85 pacientes con seis controles clínicos en tres meses.');
    }

    private function crearControles(Paciente $paciente, int $numero, User $endocrinologo): void
    {
        $talla = round(1.52 + (($numero % 16) * 0.01), 2);
        $pesoBase = round((22.5 + (($numero * 7) % 95) / 10) * ($talla ** 2), 2);
        $sospechaPmos = $numero % 5 !== 0;
        $sospechaRi = $numero % 3 !== 0;

        foreach ($this->fechasControl($numero) as $orden => $fecha) {
            $control = $orden + 1;
            // Los datos personales se mantienen estables, pero las variables clinicas
            // cambian entre controles para que el historial muestre una evolucion real.
            $variacionCiclo = [0, -2, 1, -3, -1, -4][$orden];
            $variacionMetabolica = [0, -0.65, 0.25, -0.95, -0.35, -1.25][$orden];
            $peso = round(max(48, $pesoBase - ($control - 1) * ($numero % 4 === 0 ? 0.08 : 0.28) + (($numero % 3) - 1) * 0.04), 2);
            $imc = round($peso / ($talla ** 2), 2);
            $cintura = round(69 + max(0, $imc - 21) * 2.05 - ($control - 1) * 0.3 + (($control % 2) * 0.1), 1);
            $cadera = round($cintura + 14.2 + (($numero + $control) % 4) * 0.15, 1);
            $intervalo = $sospechaPmos
                ? max(32, 39 + ($numero % 12) + $variacionCiclo)
                : 27 + (($numero + $control) % 5);
            $duracionSangrado = 4 + (($numero + $control) % 3);
            $insulina = $sospechaRi
                ? round(max(8.5, 14.5 + ($numero % 8) * 0.7 + $variacionMetabolica), 2)
                : round(5.5 + (($numero + $control) % 6) * 0.35, 2);
            $glucosa = $sospechaRi
                ? round(94 + ($numero % 8) + ($variacionMetabolica * 0.55), 2)
                : round(82 + (($numero + $control) % 8) * 0.8, 2);
            $homa = round(($glucosa * $insulina) / 405, 2);
            $trigliceridos = $sospechaRi ? round(158 + ($numero % 30) + ($variacionMetabolica * 2.1), 1) : round(82 + (($numero + $control) % 36), 1);
            $hdl = $sospechaRi ? round(42 + ($numero % 8) - ($variacionMetabolica * 0.35), 1) : round(52 + (($numero + $control) % 10), 1);
            $ldl = $sospechaRi ? round(112 + ($numero % 22) + ($variacionMetabolica * 0.7), 1) : round(86 + (($numero + $control) % 20), 1);

            $consulta = ConsultaEndocrinologica::withTrashed()->updateOrCreate(
                ['id_paciente' => $paciente->getKey(), 'fecha_consulta' => $fecha->toDateString()],
                [
                    'id_endocrinologo' => $endocrinologo->getKey(),
                    'motivo_consulta' => $control === 1 ? 'Control endocrinológico inicial y revisión de antecedentes.' : 'Control evolutivo de síntomas, medidas y resultados metabólicos.',
                    'sospecha_pmos' => $sospechaPmos,
                    'sospecha_resistencia_insulina' => $sospechaRi,
                    'observaciones_generales' => "Control {$control} de seguimiento endocrinológico. Se comparan síntomas, medidas y laboratorio disponible.",
                    'estado' => 'cerrada',
                    'deleted_at' => null,
                ],
            );
            if ($consulta->trashed()) $consulta->restore();

            $base = ['id_consulta_endocrinologica' => $consulta->getKey(), 'id_paciente' => $paciente->getKey()];
            $laboratorio = $base + ['id_endocrinologo' => $endocrinologo->getKey(), 'fecha_resultado' => $fecha->toDateString()];

            $usaMetformina = $sospechaRi && $control >= 3 && $numero % 4 === 0;
            $usaAnticonceptivo = $sospechaPmos && $numero % 5 === 0 && $control <= 4;
            $antecedentesFamiliares = array_values(array_filter([
                ($sospechaRi || $numero % 4 === 0) ? ['parentesco' => 'Madre', 'antecedente' => 'Diabetes mellitus tipo 2', 'observacion' => 'Antecedente familiar referido y verificado en control.'] : null,
                $numero % 3 === 0 ? ['parentesco' => 'Padre', 'antecedente' => 'Hipertension arterial', 'observacion' => 'Antecedente familiar referido en entrevista clinica.'] : null,
                $numero % 6 === 0 ? ['parentesco' => 'Hermana', 'antecedente' => 'Dislipidemia', 'observacion' => 'Antecedente familiar consignado para seguimiento.'] : null,
            ]));
            $antecedentesPersonales = array_values(array_filter([
                $numero % 12 === 0 ? ['antecedente' => 'Hipertension arterial', 'fecha_diagnostico' => '2024-01-15', 'estado' => 'controlado', 'observacion' => 'Controlada con seguimiento medico.'] : null,
                $sospechaRi && $control >= 4 && $numero % 7 === 0 ? ['antecedente' => 'Resistencia a la insulina', 'fecha_diagnostico' => $fecha->toDateString(), 'estado' => 'en_estudio', 'observacion' => 'Seguimiento metabolico documentado en este control.'] : null,
            ]));
            $medicamentos = array_values(array_filter([
                $usaMetformina ? ['nombre' => 'Metformina', 'dosis' => '500 mg', 'frecuencia' => 'Cada 12 horas', 'motivo' => 'Seguimiento metabolico', 'fecha_inicio' => $fecha->copy()->subDays(10)->toDateString(), 'estado' => 'actual'] : null,
                $usaAnticonceptivo ? ['nombre' => 'Anticonceptivo oral combinado', 'dosis' => 'Segun prescripcion', 'frecuencia' => 'Diaria', 'motivo' => 'Regulacion del ciclo', 'fecha_inicio' => $fecha->copy()->subDays(30)->toDateString(), 'estado' => 'actual'] : null,
            ]));

            // Se registra tambien la verificacion negativa: un historial completo debe
            // distinguir entre "no se pregunto" y "se reviso, sin hallazgos".
            if ($antecedentesPersonales === []) {
                $antecedentesPersonales[] = [
                    'antecedente' => 'Sin antecedente endocrino-metabolico personal referido',
                    'fecha_diagnostico' => null,
                    'estado' => 'controlado',
                    'observacion' => "Verificado en el control {$control}.",
                ];
            }
            if ($antecedentesFamiliares === []) {
                $antecedentesFamiliares[] = [
                    'parentesco' => 'Familia referida',
                    'antecedente' => 'Sin antecedente metabolico familiar relevante',
                    'observacion' => "Actualizado en el control {$control}.",
                ];
            }
            if ($medicamentos === []) {
                $medicamentos[] = [
                    'nombre' => 'Sin tratamiento farmacologico actual',
                    'dosis' => null,
                    'frecuencia' => null,
                    'motivo' => "Revision de tratamiento en control {$control}",
                    'fecha_inicio' => null,
                    'estado' => 'finalizado',
                ];
            }

            AntecedenteEndocrinoMetabolico::withTrashed()->updateOrCreate($base, [
                'diabetes_familiar' => $sospechaRi || $numero % 4 === 0,
                'diabetes_personal' => false,
                'hipertension_familiar' => $numero % 3 === 0,
                'hipertension_personal' => $numero % 12 === 0,
                'dislipidemia_familiar' => $numero % 6 === 0,
                'dislipidemia_personal' => false,
                'enfermedad_tiroidea' => $numero % 14 === 0,
                'hiperprolactinemia_previa' => false,
                'uso_anticonceptivos' => $usaAnticonceptivo,
                'uso_metformina' => $usaMetformina,
                'uso_corticoides' => false,
                'otros_medicamentos' => $control % 3 === 0 ? 'Suplemento de vitamina D reportado por la paciente.' : null,
                'antecedentes_personales_detalle' => $antecedentesPersonales,
                'antecedentes_familiares_detalle' => $antecedentesFamiliares,
                'medicamentos_detalle' => $medicamentos,
                'observaciones' => "Control {$control}: antecedentes, tratamientos vigentes y cambios referidos verificados.",
                'estado' => 'activo',
                'deleted_at' => null,
            ]);

            HistoriaMenstrual::withTrashed()->updateOrCreate($base, [
                'fecha_ultima_menstruacion' => $fecha->copy()->subDays($intervalo)->toDateString(),
                'edad_menarquia' => 11 + ($numero % 4),
                'regularidad_ciclo' => $sospechaPmos && $intervalo > 35 ? 'irregular' : 'regular',
                'duracion_ciclo_dias' => $duracionSangrado,
                'intervalo_entre_ciclos_dias' => $intervalo,
                'amenorrea' => $sospechaPmos && $numero % 8 === 0,
                'oligomenorrea' => $sospechaPmos && $numero % 8 !== 0,
                'sangrado_abundante' => $numero % 9 === 0,
                'dolor_menstrual' => $numero % 3 === 0,
                'sospecha_anovulacion' => $sospechaPmos,
                'progesterona_lutea' => $sospechaPmos ? round(1.6 + ($numero % 3) * .18 + ($control - 1) * .16, 2) : round(8.2 + (($numero + $control) % 4) * .45, 2),
                'confirma_anovulacion_por_progesterona' => $sospechaPmos && $control < 6,
                'observaciones' => $sospechaPmos ? 'Seguimiento de irregularidad menstrual y patrón ovulatorio.' : 'Ciclo reportado sin cambios clínicamente relevantes.',
                'estado' => 'activo', 'deleted_at' => null,
            ]);

            HistoriaHiperandrogenica::withTrashed()->updateOrCreate($base, [
                'acne' => $sospechaPmos && $numero % 4 !== 0,
                'acne_grado' => $sospechaPmos ? ['leve', 'moderado', 'severo'][$numero % 3] : 'no_aplica',
                'hirsutismo' => $sospechaPmos,
                'hirsutismo_zona' => $sospechaPmos ? ['mentón y cuello', 'línea alba y tórax', 'rostro y muslos'][$numero % 3] : null,
                'puntaje_ferriman_gallwey' => $sospechaPmos ? max(5, 11 + ($numero % 5) - intdiv($control, 2)) : 2 + (($numero + $control) % 3),
                'alopecia_androgenica' => $sospechaPmos && $numero % 6 === 0,
                'seborrea' => $sospechaPmos && $numero % 3 === 0,
                'inicio_sintomas' => $sospechaPmos ? 'adolescencia' : 'sin_sintomas',
                'progresion_sintomas' => $sospechaPmos ? ($control >= 4 ? 'regresivo' : 'estable') : 'sin_sintomas',
                'observaciones' => $sospechaPmos ? 'Signos clínicos controlados durante el seguimiento.' : 'Sin manifestaciones clínicas de hiperandrogenismo.',
                'estado' => 'activo', 'deleted_at' => null,
            ]);

            EvaluacionFisicaEndocrina::withTrashed()->updateOrCreate($base, [
                'peso' => $peso, 'talla' => $talla, 'imc' => $imc,
                'circunferencia_cintura' => $cintura, 'circunferencia_cadera' => $cadera,
                'indice_cintura_cadera' => round($cintura / $cadera, 2),
                'presion_sistolica' => 108 + ($numero % 16) - intdiv($control - 1, 2), 'presion_diastolica' => 68 + ($numero % 10) - (($control - 1) % 3),
                'acantosis_nigricans' => $sospechaRi && $numero % 3 !== 0,
                'skin_tags' => $sospechaRi && $numero % 7 === 0,
                'galactorrea' => false, 'hirsutismo_visible' => $sospechaPmos,
                'puntaje_ferriman_gallwey' => $sospechaPmos ? max(5, 11 + ($numero % 5) - intdiv($control, 2)) : 2 + (($numero + $control) % 3),
                'acne_visible' => $sospechaPmos && $numero % 4 !== 0,
                'alopecia_visible' => $sospechaPmos && $numero % 6 === 0,
                'observaciones' => 'Medidas antropométricas y signos físicos comparados con el control previo.',
                'estado' => 'activo', 'deleted_at' => null,
            ]);

            ResultadoGlucosaInsulina::withTrashed()->updateOrCreate($laboratorio, [
                'glucosa_ayunas' => $glucosa, 'insulina_ayunas' => $insulina, 'homa_ir' => $homa,
                'hemoglobina_glicosilada' => $sospechaRi ? round(5.5 + ($numero % 3) * .1 + ($variacionMetabolica * .04), 2) : round(5.1 + (($numero + $control) % 3) * .1, 2),
                'glucosa_2h_ogtt' => $sospechaRi ? round(128 + ($numero % 18) + ($variacionMetabolica * 1.5), 1) : 102 + (($numero + $control) % 14),
                'insulina_2h_ogtt' => $sospechaRi ? round(52 + ($numero % 18) + ($variacionMetabolica * 2), 1) : 24 + (($numero + $control) % 12),
                'hiperinsulinemia' => $sospechaRi, 'resistencia_insulina_sugerida' => $sospechaRi,
                'interpretacion' => $sospechaRi ? 'Control metabólico compatible con resistencia a la insulina en seguimiento.' : 'Control glucémico sin hallazgos de resistencia a la insulina.',
                'estado' => 'registrado', 'deleted_at' => null,
            ]);

            $total = round($hdl + $ldl + $trigliceridos / 5, 1);
            ResultadoPerfilLipidico::withTrashed()->updateOrCreate($laboratorio, [
                'colesterol_total' => $total, 'hdl' => $hdl, 'ldl' => $ldl, 'vldl' => round($trigliceridos / 5, 1),
                'trigliceridos' => $trigliceridos, 'colesterol_no_hdl' => round($total - $hdl, 1),
                'dislipidemia_sugerida' => $sospechaRi && ($trigliceridos >= 150 || $hdl < 50),
                'interpretacion' => $sospechaRi ? 'Perfil lipídico en seguimiento cardiometabólico.' : 'Perfil lipídico sin alteraciones relevantes para este control.',
                'estado' => 'registrado', 'deleted_at' => null,
            ]);
            $ajusteAndrogenico = [0, -0.8, 0.25, -1.1, -0.45, -1.35][$orden];
            $testosteronaTotal = $sospechaPmos
                ? round(64 + ($numero % 15) + $ajusteAndrogenico, 2)
                : round(27 + (($numero + $control) % 12) * 0.65, 2);
            $testosteronaLibre = $sospechaPmos
                ? round(4.6 + ($numero % 6) * .22 + ($ajusteAndrogenico * .05), 2)
                : round(1.6 + (($numero + $control) % 6) * .12, 2);

            ResultadoPerfilAndrogenico::withTrashed()->updateOrCreate($laboratorio, [
                'testosterona_total' => $testosteronaTotal, 'testosterona_libre' => $testosteronaLibre,
                'shbg' => $sospechaPmos ? round(28 + ($numero % 12) - ($ajusteAndrogenico * .4), 2) : round(45 + (($numero + $control) % 10), 2),
                'indice_androgenico_libre' => $sospechaPmos ? round(7.1 + ($numero % 6) * .28 + ($ajusteAndrogenico * .08), 2) : round(2.1 + (($numero + $control) % 5) * .16, 2),
                'dhea_s' => $sospechaPmos ? round(305 + ($numero % 65) + ($ajusteAndrogenico * 4), 2) : round(188 + (($numero + $control) % 55), 2),
                'androstenediona' => $sospechaPmos ? round(2.7 + ($numero % 5) * .18 + ($ajusteAndrogenico * .05), 2) : round(1.25 + (($numero + $control) % 5) * .1, 2),
                'hiperandrogenismo_bioquimico' => $sospechaPmos,
                'interpretacion' => "Control {$control}: perfil androgenico en seguimiento con variacion respecto al control previo.",
                'estado' => 'registrado', 'deleted_at' => null,
            ]);

            $lh = $sospechaPmos ? round(9.6 + ($numero % 6) * .35 + ($control - 1) * .08, 2) : round(4.8 + (($numero + $control) % 5) * .25, 2);
            $fsh = round(4.7 + (($numero + $control) % 5) * .18, 2);
            ResultadoPerfilGonadotropo::withTrashed()->updateOrCreate($laboratorio, [
                'lh' => $lh, 'fsh' => $fsh, 'relacion_lh_fsh' => round($lh / max($fsh, .1), 2),
                'estradiol' => round(41 + (($numero + $control) % 24) * 1.2, 2),
                'progesterona' => $sospechaPmos ? round(1.9 + ($control - 1) * .16, 2) : round(7.1 + (($numero + $control) % 4) * .35, 2),
                'progesterona_dia_ciclo' => 21, 'progesterona_fase_ciclo' => 'lutea',
                'interpretacion' => "Control {$control}: perfil gonadotropo comparado con el registro anterior.",
                'estado' => 'registrado', 'deleted_at' => null,
            ]);

            ResultadoDiferencialEndocrino::withTrashed()->updateOrCreate($laboratorio, [
                'tsh' => round(1.45 + (($numero + $control) % 7) * .12, 2),
                't3_libre' => round(2.8 + (($numero + $control) % 4) * .08, 2),
                't4_libre' => round(.92 + (($numero + $control) % 4) * .05, 2),
                'prolactina' => round(9.2 + (($numero + $control) % 8) * .45, 2),
                'diecisiete_oh_progesterona' => round(.78 + (($numero + $control) % 5) * .08, 2),
                'cortisol' => round(10.1 + (($numero + $control) % 6) * .45, 2),
                'alteracion_tiroidea_descartada' => true, 'hiperprolactinemia_descartada' => true,
                'hiperplasia_suprarrenal_descartada' => true, 'cushing_descartado' => true,
                'interpretacion' => "Control {$control}: causas endocrinas diferenciales revisadas sin hallazgos nuevos.",
                'estado' => 'registrado', 'deleted_at' => null,
            ]);

            $claveEcografia = $base + ['id_endocrinologo' => $endocrinologo->getKey(), 'fecha_ecografia' => $fecha->toDateString()];
            $volumenDerecho = $sospechaPmos ? round(11.4 + ($numero % 5) * .35 - ($control - 1) * .08, 2) : round(6.6 + (($numero + $control) % 4) * .22, 2);
            $volumenIzquierdo = $sospechaPmos ? round(11.1 + ($numero % 5) * .3 - ($control - 1) * .07, 2) : round(6.4 + (($numero + $control) % 4) * .2, 2);
            EvaluacionEcografica::withTrashed()->updateOrCreate($claveEcografia, [
                'tipo_ecografia' => 'transvaginal',
                'volumen_ovario_derecho' => $volumenDerecho, 'volumen_ovario_izquierdo' => $volumenIzquierdo,
                'foliculos_ovario_derecho' => $sospechaPmos ? 21 + (($numero + $control) % 7) : 8 + (($numero + $control) % 6),
                'foliculos_ovario_izquierdo' => $sospechaPmos ? 20 + (($numero + $control + 2) % 7) : 8 + (($numero + $control + 2) % 6),
                'morfologia_compatible_pmos' => $sospechaPmos, 'distribucion_periferica' => $sospechaPmos,
                'archivo_informe' => null,
                'observaciones' => "Control {$control}: ecografia comparada con el estudio previo.",
                'estado' => 'registrada', 'deleted_at' => null,
            ]);
            $historiaMenstrual = HistoriaMenstrual::query()->where($base)->first();
            $historiaHiperandrogenica = HistoriaHiperandrogenica::query()->where($base)->first();
            $perfilAndrogenico = ResultadoPerfilAndrogenico::query()->where($laboratorio)->first();
            $perfilGonadotropo = ResultadoPerfilGonadotropo::query()->where($laboratorio)->first();
            $diferencial = ResultadoDiferencialEndocrino::query()->where($laboratorio)->first();
            $ecografia = EvaluacionEcografica::query()->where($claveEcografia)->first();
            $resultadoGlucosa = ResultadoGlucosaInsulina::query()->where($laboratorio)->first();
            $perfilLipidico = ResultadoPerfilLipidico::query()->where($laboratorio)->first();
            $evaluacionFisica = EvaluacionFisicaEndocrina::query()->where($base)->first();

            $morfologiaPmos = $sospechaPmos && ($control >= 3 || $numero % 3 === 0);
            $hiperandrogenismoBioquimico = $sospechaPmos && ($control >= 2 || $numero % 2 === 0);
            $hiperandrogenismo = $sospechaPmos;
            $criteriosPmos = ($sospechaPmos ? 1 : 0) + ($hiperandrogenismo ? 1 : 0) + ($morfologiaPmos ? 1 : 0);
            $confirmadoPmos = $sospechaPmos && $criteriosPmos >= 2 && $control >= 3;
            $fenotipo = $sospechaPmos
                ? ($morfologiaPmos ? 'A_clasico_completo' : 'B_hiperandrogenico_anovulatorio')
                : 'no_clasificado';
            $claveDiagnosticoPmos = $base + ['id_endocrinologo' => $endocrinologo->getKey(), 'fecha_diagnostico' => $fecha->toDateString()];

            DiagnosticoPmos::withTrashed()->updateOrCreate($claveDiagnosticoPmos, [
                'id_historia_menstrual' => $historiaMenstrual?->getKey(),
                'id_historia_hiperandrogenica' => $historiaHiperandrogenica?->getKey(),
                'id_perfil_androgenico' => $perfilAndrogenico?->getKey(),
                'id_perfil_gonadotropo' => $perfilGonadotropo?->getKey(),
                'id_diferencial_endocrino' => $diferencial?->getKey(), 'id_ecografia' => $ecografia?->getKey(),
                'cumple_alteracion_ovulatoria' => $sospechaPmos,
                'cumple_hiperandrogenismo_clinico' => $hiperandrogenismo,
                'cumple_hiperandrogenismo_bioquimico' => $hiperandrogenismoBioquimico,
                'cumple_hiperandrogenismo' => $hiperandrogenismo,
                'tipo_hiperandrogenismo' => $hiperandrogenismo ? ($hiperandrogenismoBioquimico ? 'mixto' : 'clinico') : 'ninguno',
                'cumple_morfologia_ovarica' => $morfologiaPmos,
                'total_criterios_rotterdam' => $criteriosPmos, 'fenotipo_pmos' => $fenotipo,
                'diagnostico_confirmado' => $confirmadoPmos,
                'diagnosticos_diferenciales_descartados' => $control >= 2,
                'severidad_clinica' => $confirmadoPmos ? (($numero % 3 === 0) ? 'moderada' : 'leve') : 'no_clasificada',
                'riesgo_metabolico' => $sospechaRi ? (($numero % 3 === 0) ? 'alto' : 'moderado') : 'bajo',
                'conclusion_medica' => $confirmadoPmos ? "Control {$control}: hallazgos compatibles con SOMP y clasificacion {$fenotipo}." : "Control {$control}: evidencia revisada; se mantiene seguimiento diagnostico.",
                'recomendaciones_medicas' => 'Continuar seguimiento clinico, metabolico y de los antecedentes documentados.',
                'generado_por_motor_experto' => true,
                'criterios_rotterdam_cumplidos' => ['alteracion_ovulatoria' => $sospechaPmos, 'hiperandrogenismo' => $hiperandrogenismo, 'morfologia_ovarica' => $morfologiaPmos],
                'hechos_utilizados' => ['historia_menstrual', 'hiperandrogenismo', 'laboratorios', 'ecografia'],
                'reglas_activadas' => ['SOMP-ROTTERDAM-001'],
                'explicacion_experta' => "Propuesta version {$control} basada en los datos disponibles de este control.",
                'recomendaciones_expertas' => ['Revisar la evolucion clinica en el siguiente control.'],
                'confianza_experta' => $confirmadoPmos ? 88 : 68,
                'version_motor_experto' => '1.0', 'evaluado_por_motor_experto_en' => $fecha->copy()->setTime(10, 0),
                'estado_validacion_experta' => $confirmadoPmos ? 'validado' : 'pendiente',
                'validado_por' => $confirmadoPmos ? $endocrinologo->getKey() : null,
                'fecha_validacion' => $confirmadoPmos ? $fecha->copy()->setTime(11, 0) : null,
                'observacion_validacion' => $confirmadoPmos ? "Version {$control} revisada por endocrinologia." : 'Pendiente de consolidar evidencia clinica.',
                'estado' => $confirmadoPmos ? 'registrado' : 'en_estudio', 'deleted_at' => null,
            ]);

            $riEnEstudio = $sospechaRi && $control >= 2;
            $riConfirmada = $sospechaRi && $control >= 3;
            $gradoRi = $riConfirmada ? (($homa >= 3.5) ? 'moderada' : 'leve') : 'no_aplica';
            $riesgoRi = $riConfirmada ? (($numero % 3 === 0) ? 'alto' : 'moderado') : ($riEnEstudio ? 'bajo' : 'no_evaluado');
            $claveDiagnosticoRi = $base + ['id_endocrinologo' => $endocrinologo->getKey(), 'fecha_diagnostico' => $fecha->toDateString()];

            DiagnosticoResistenciaInsulina::withTrashed()->updateOrCreate($claveDiagnosticoRi, [
                'id_glucosa_insulina' => $resultadoGlucosa?->getKey(), 'id_perfil_lipidico' => $perfilLipidico?->getKey(), 'id_evaluacion_fisica' => $evaluacionFisica?->getKey(),
                'homa_ir' => $homa, 'quicki' => round(1 / (log10(max($glucosa, 1)) + log10(max($insulina, 1))), 4),
                'glucosa_ayunas' => $glucosa, 'insulina_ayunas' => $insulina,
                'hemoglobina_glicosilada' => $sospechaRi ? round(5.5 + ($numero % 3) * .1 + ($variacionMetabolica * .04), 2) : round(5.1 + (($numero + $control) % 3) * .1, 2),
                'resistencia_confirmada' => $riConfirmada, 'grado_resistencia' => $gradoRi,
                'riesgo_diabetes' => $riesgoRi, 'riesgo_cardiometabolico' => $riesgoRi,
                'conclusion_medica' => $riConfirmada ? "Control {$control}: indices metabolicos compatibles con resistencia a la insulina {$gradoRi}." : "Control {$control}: indicadores metabolicos en seguimiento.",
                'recomendaciones_medicas' => 'Mantener seguimiento de glucosa, insulina, perfil lipidico y medidas antropometricas.',
                'generado_por_motor_experto' => true,
                'hechos_utilizados' => ['homa_ir', 'glucosa_ayunas', 'insulina_ayunas', 'perfil_lipidico', 'evaluacion_fisica'],
                'reglas_activadas' => ['RI-HOMA-IR-001'],
                'explicacion_experta' => "Propuesta version {$control} calculada con los resultados del control actual.",
                'recomendaciones_expertas' => ['Revisar adherencia al plan y repetir controles segun evolucion.'],
                'confianza_experta' => $riConfirmada ? 86 : 65,
                'version_motor_experto' => '1.0', 'evaluado_por_motor_experto_en' => $fecha->copy()->setTime(10, 15),
                'estado_validacion_experta' => $riConfirmada ? 'validado' : 'pendiente',
                'validado_por' => $riConfirmada ? $endocrinologo->getKey() : null,
                'fecha_validacion' => $riConfirmada ? $fecha->copy()->setTime(11, 15) : null,
                'observacion_validacion' => $riConfirmada ? "Version {$control} revisada por endocrinologia." : 'Pendiente de nueva evidencia metabolica.',
                'estado' => $riConfirmada ? 'registrado' : 'en_estudio', 'deleted_at' => null,
            ]);
        }
    }

    /** @param array<int, int> $pacienteIds */
    private function completarContextosAntecedentes(array $pacienteIds): void
    {
        AntecedenteEndocrinoMetabolico::query()
            ->whereIn('id_paciente', $pacienteIds)
            ->orderBy('id_antecedente')
            ->eachById(function (AntecedenteEndocrinoMetabolico $registro): void {
                $personales = $registro->antecedentes_personales_detalle ?? [];
                $familiares = $registro->antecedentes_familiares_detalle ?? [];
                $medicamentos = $registro->medicamentos_detalle ?? [];
                $actualizaciones = [];

                if ($personales === []) {
                    $actualizaciones['antecedentes_personales_detalle'] = [[
                        'antecedente' => 'Sin antecedente endocrino-metabolico personal referido',
                        'fecha_diagnostico' => null,
                        'estado' => 'controlado',
                        'observacion' => 'Contexto completado para la revision del historial.',
                    ]];
                }
                if ($familiares === []) {
                    $actualizaciones['antecedentes_familiares_detalle'] = [[
                        'parentesco' => 'Familia referida',
                        'antecedente' => 'Sin antecedente metabolico familiar relevante',
                        'observacion' => 'Contexto completado para la revision del historial.',
                    ]];
                }
                if ($medicamentos === []) {
                    $actualizaciones['medicamentos_detalle'] = [[
                        'nombre' => 'Sin tratamiento farmacologico actual',
                        'dosis' => null,
                        'frecuencia' => null,
                        'motivo' => 'Revision del historial terapeutico',
                        'fecha_inicio' => null,
                        'estado' => 'finalizado',
                    ]];
                }

                if ($actualizaciones !== []) {
                    $registro->update($actualizaciones);
                }
            }, 100, 'id_antecedente');
    }

    /**
     * Ajusta la serie completa de medidas de demostracion para evitar saltos
     * artificiales entre un registro antiguo y los controles historicos.
     */
    private function normalizarEvolucionFisica($pacientes): void
    {
        foreach ($pacientes as $indice => $paciente) {
            $referenciaNutricional = $paciente->evaluacionesNutricionales()
                ->orderByDesc('fecha_evaluacion')
                ->first();
            $registros = EvaluacionFisicaEndocrina::query()
                ->with('consultaEndocrinologica:id_consulta_endocrinologica,fecha_consulta')
                ->where('id_paciente', $paciente->getKey())
                ->get()
                ->sortBy(fn ($registro) => $registro->consultaEndocrinologica?->fecha_consulta ?? $registro->created_at)
                ->values();

            if ($registros->isEmpty()) {
                continue;
            }

            $ultimoRegistro = $registros->last();
            $talla = (float) ($referenciaNutricional?->talla ?? $ultimoRegistro->talla ?? 1.60);
            $pesoActual = (float) ($referenciaNutricional?->peso ?? $ultimoRegistro->peso ?? 60);
            $cinturaActual = (float) ($referenciaNutricional?->circunferencia_cintura ?? $ultimoRegistro->circunferencia_cintura ?? 76);
            $caderaActual = (float) ($referenciaNutricional?->circunferencia_cadera ?? $ultimoRegistro->circunferencia_cadera ?? 96);
            $total = $registros->count();
            $fechaInicial = Carbon::parse($registros->first()->consultaEndocrinologica?->fecha_consulta ?? $registros->first()->created_at);
            $fechaFinal = Carbon::parse($registros->last()->consultaEndocrinologica?->fecha_consulta ?? $registros->last()->created_at);
            $duracionDias = max(1, $fechaInicial->diffInDays($fechaFinal));
            // Objetivos de demostracion visibles a tres meses: 5 a 10 kg y 4 a 8 cm.
            $perdidaPesoObjetivo = 5 + (($indice + 1) % 6);
            $reduccionCinturaObjetivo = 4 + (($indice + 1) % 5);
            $reduccionCaderaObjetivo = 2 + (($indice + 1) % 3);

            foreach ($registros as $posicion => $registro) {
                $fechaControl = Carbon::parse($registro->consultaEndocrinologica?->fecha_consulta ?? $registro->created_at);
                $progreso = min(1, max(0, $fechaInicial->diffInDays($fechaControl) / $duracionDias));
                $peso = round(max(42, $pesoActual + ($perdidaPesoObjetivo * (1 - $progreso))), 2);
                $cintura = round(max(55, $cinturaActual + ($reduccionCinturaObjetivo * (1 - $progreso))), 1);
                $cadera = round(max(75, $caderaActual + ($reduccionCaderaObjetivo * (1 - $progreso))), 1);
                $imc = round($peso / ($talla ** 2), 2);

                $registro->update([
                    'peso' => $peso,
                    'talla' => $talla,
                    'imc' => $imc,
                    'circunferencia_cintura' => $cintura,
                    'circunferencia_cadera' => $cadera,
                    'indice_cintura_cadera' => round($cintura / max($cadera, 1), 2),
                    'presion_sistolica' => 108 + (($indice + $posicion) % 14),
                    'presion_diastolica' => 68 + (($indice + ($posicion * 2)) % 9),
                    'observaciones' => 'Control evolutivo: medidas antropometricas comparadas con el registro previo y el plan nutricional vigente.',
                ]);
            }
        }
    }

    /**
     * Construye una secuencia clinica legible: los signos pueden mejorar,
     * mantenerse o aparecer de forma leve sin convertir cada control en una copia.
     */
    private function normalizarEvolucionHiperandrogenismo($pacientes): void
    {
        foreach ($pacientes as $indice => $paciente) {
            $numero = $indice + 1;
            $perfilClinico = $numero % 5 !== 0;
            $registros = HistoriaHiperandrogenica::query()
                ->with('consultaEndocrinologica:id_consulta_endocrinologica,fecha_consulta')
                ->where('id_paciente', $paciente->getKey())
                ->get()
                ->sortBy(fn ($registro) => $registro->consultaEndocrinologica?->fecha_consulta ?? $registro->created_at)
                ->values();
            $total = $registros->count();

            foreach ($registros as $posicion => $registro) {
                if ($perfilClinico) {
                    $puntaje = max(6, 12 + ($numero % 4) - intdiv($posicion + 1, 2));
                    $acne = $posicion % 4 !== 2;
                    $acneGrado = $acne ? ($puntaje >= 11 ? 'moderado' : 'leve') : 'no_aplica';
                    $progresion = $posicion < 2 ? 'progresivo' : ($posicion >= $total - 2 ? 'regresivo' : 'estable');
                    $observacion = "Control ".($posicion + 1).": se comparan acne, hirsutismo y puntaje Ferriman-Gallwey; evolucion {$progresion}.";
                    $datos = [
                        'acne' => $acne,
                        'acne_grado' => $acneGrado,
                        'hirsutismo' => true,
                        'hirsutismo_zona' => ['Menton y cuello', 'Linea alba', 'Rostro y muslos'][($numero + $posicion) % 3],
                        'puntaje_ferriman_gallwey' => $puntaje,
                        'alopecia_androgenica' => $numero % 6 === 0 && $posicion < $total - 1,
                        'seborrea' => $posicion % 3 !== 1,
                        'inicio_sintomas' => 'adolescencia',
                        'progresion_sintomas' => $progresion,
                        'observaciones' => $observacion,
                    ];
                } else {
                    $acneLeveTemporal = $numero % 3 === 0 && $posicion === 1;
                    $seborreaTemporal = $numero % 4 === 0 && $posicion === 3;
                    $datos = [
                        'acne' => $acneLeveTemporal,
                        'acne_grado' => $acneLeveTemporal ? 'leve' : 'no_aplica',
                        'hirsutismo' => false,
                        'hirsutismo_zona' => null,
                        'puntaje_ferriman_gallwey' => 2 + (($numero + $posicion) % 3),
                        'alopecia_androgenica' => false,
                        'seborrea' => $seborreaTemporal,
                        'inicio_sintomas' => 'sin_sintomas',
                        'progresion_sintomas' => ($acneLeveTemporal || $seborreaTemporal) ? 'estable' : 'sin_sintomas',
                        'observaciones' => $acneLeveTemporal || $seborreaTemporal
                            ? "Control ".($posicion + 1).": se registro un signo leve transitorio y se indico observacion."
                            : "Control ".($posicion + 1).": sin signos clinicos relevantes; evaluacion comparativa completada.",
                    ];
                }

                $registro->update($datos);
            }
        }
    }

    /** @return array<int, Carbon> */
    private function fechasControl(int $numero): array
    {
        $hoy = Carbon::today('America/La_Paz');
        $fechas = [];
        foreach ([3, 2, 1] as $mesesAtras) {
            $inicioMes = $hoy->copy()->startOfMonth()->subMonthsNoOverflow($mesesAtras);
            $fechas[] = $inicioMes->copy()->addDays(2 + ($numero % 5));
            $fechas[] = $inicioMes->copy()->addDays(8 + ($numero % 4));
        }

        return $fechas;
    }
}
