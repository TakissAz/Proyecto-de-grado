<?php

namespace App\Services\Pacientes;

use App\Models\DiagnosticoPmos;
use App\Models\Paciente;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DiagnosticoPmosService
{
    /**
     * Evalúa los criterios SOMP de la paciente según datos ya registrados.
     * Retorna una sugerencia diagnóstica (no la guarda, solo la prepara).
     */
    public function evaluarCriterios(Paciente $paciente): array
    {
        $paciente->loadMissing([
            'historiaMenstrual',
            'historiaHiperandrogenica',
            'resultadosPerfilAndrogenico',
            'resultadosDiferencialesEndocrinos',
            'evaluacionesEcograficas',
            'evaluacionesFisicasEndocrinas',
            'resultadosGlucosaInsulina',
            'resultadosPerfilLipidico',
            'antecedentesEndocrinoMetabolicos',
        ]);

        $historia = $paciente->historiaMenstrual->sortByDesc('id_historia_menstrual')->first();
        $hiperandrogenismo = $paciente->historiaHiperandrogenica->sortByDesc('id_historia_hiperandrogenica')->first();
        $androgenico = $paciente->resultadosPerfilAndrogenico->sortByDesc('id_perfil_androgenico')->first();
        $diferencial = $paciente->resultadosDiferencialesEndocrinos->sortByDesc('id_diferencial_endocrino')->first();
        $ecografia = $paciente->evaluacionesEcograficas->sortByDesc('id_ecografia')->first();
        $evaluacionFisica = $paciente->evaluacionesFisicasEndocrinas->sortByDesc('id_evaluacion_fisica')->first();
        $glucosaInsulina = $paciente->resultadosGlucosaInsulina->sortByDesc('id_glucosa_insulina')->first();
        $perfilLipidico = $paciente->resultadosPerfilLipidico->sortByDesc('id_perfil_lipidico')->first();
        $antecedentes = $paciente->antecedentesEndocrinoMetabolicos->sortByDesc('id_antecedente')->first();

        // Criterio 1: Alteración ovulatoria
        $cumpleAlteracionOvulatoria = false;
        if ($historia) {
            $cumpleAlteracionOvulatoria = $historia->amenorrea
                || $historia->oligomenorrea
                || $historia->sospecha_anovulacion
                || $historia->confirma_anovulacion_por_progesterona
                || $historia->regularidad_ciclo === 'irregular'
                || $historia->regularidad_ciclo === 'ausente';
        }

        // Criterio 2: Hiperandrogenismo
        $cumpleHiperandrogenismoClinico = false;
        if ($hiperandrogenismo) {
            $cumpleHiperandrogenismoClinico = $hiperandrogenismo->hirsutismo
                || $hiperandrogenismo->alopecia_androgenica
                || ($hiperandrogenismo->acne && in_array($hiperandrogenismo->acne_grado, ['moderado', 'severo']))
                || ($hiperandrogenismo->puntaje_ferriman_gallwey !== null && $hiperandrogenismo->puntaje_ferriman_gallwey >= 8);
        }

        $cumpleHiperandrogenismoBioquimico = $androgenico?->hiperandrogenismo_bioquimico ?? false;
        $cumpleHiperandrogenismo = $cumpleHiperandrogenismoClinico || $cumpleHiperandrogenismoBioquimico;

        $tipoHiperandrogenismo = 'ninguno';
        if ($cumpleHiperandrogenismoClinico && $cumpleHiperandrogenismoBioquimico) {
            $tipoHiperandrogenismo = 'clinico_y_bioquimico';
        } elseif ($cumpleHiperandrogenismoClinico) {
            $tipoHiperandrogenismo = 'clinico';
        } elseif ($cumpleHiperandrogenismoBioquimico) {
            $tipoHiperandrogenismo = 'bioquimico';
        }

        // Criterio 3: Morfología ovárica
        $cumpleMorfologia = $ecografia?->morfologia_compatible_pmos ?? false;

        // Diferenciales descartados
        $diferencialesDescartados = $diferencial
            && $diferencial->alteracion_tiroidea_descartada
            && $diferencial->hiperprolactinemia_descartada
            && $diferencial->hiperplasia_suprarrenal_descartada
            && $diferencial->cushing_descartado;

        // Total Rotterdam
        $totalRotterdam = (int) $cumpleAlteracionOvulatoria + (int) $cumpleHiperandrogenismo + (int) $cumpleMorfologia;

        // Fenotipo sugerido
        $fenotipoSugerido = $this->determinarFenotipo($cumpleAlteracionOvulatoria, $cumpleHiperandrogenismo, $cumpleMorfologia);
        $severidadSugerida = $this->determinarSeveridad($totalRotterdam);
        [$riesgoMetabolicoSugerido, $fundamentosRiesgo] = $this->determinarRiesgoMetabolico(
            $evaluacionFisica,
            $glucosaInsulina,
            $perfilLipidico,
            $antecedentes,
        );

        // Diagnóstico sugerido
        $alertasFaltantes = [];
        if (! $historia) $alertasFaltantes[] = 'Historia menstrual no registrada';
        if (! $hiperandrogenismo) $alertasFaltantes[] = 'Hiperandrogenismo no evaluado';
        if (! $androgenico) $alertasFaltantes[] = 'Perfil androgénico no registrado';
        if (! $diferencial) $alertasFaltantes[] = 'Diferenciales endocrinos no registrados';
        if (! $ecografia) $alertasFaltantes[] = 'Ecografía no registrada';

        if (count($alertasFaltantes) > 0) {
            $diagnosticoSugerido = 'datos_insuficientes';
        } elseif ($totalRotterdam >= 2 && $diferencialesDescartados) {
            $diagnosticoSugerido = 'compatible_pmos';
        } elseif ($totalRotterdam >= 2 && ! $diferencialesDescartados) {
            $diagnosticoSugerido = 'pendiente_descartar_diferenciales';
        } else {
            $diagnosticoSugerido = 'no_compatible';
        }

        return [
            'cumple_alteracion_ovulatoria'          => $cumpleAlteracionOvulatoria,
            'cumple_hiperandrogenismo_clinico'       => $cumpleHiperandrogenismoClinico,
            'cumple_hiperandrogenismo_bioquimico'    => $cumpleHiperandrogenismoBioquimico,
            'cumple_hiperandrogenismo'               => $cumpleHiperandrogenismo,
            'tipo_hiperandrogenismo'                 => $tipoHiperandrogenismo,
            'cumple_morfologia_ovarica'              => $cumpleMorfologia,
            'diagnosticos_diferenciales_descartados' => $diferencialesDescartados,
            'total_criterios_rotterdam'              => $totalRotterdam,
            'diagnostico_sugerido'                   => $diagnosticoSugerido,
            'fenotipo_sugerido'                      => $fenotipoSugerido,
            'severidad_clinica_sugerida'             => $severidadSugerida,
            'riesgo_metabolico_sugerido'             => $riesgoMetabolicoSugerido,
            'fundamentos_riesgo_metabolico'          => $fundamentosRiesgo,
            'alertas_datos_faltantes'                => $alertasFaltantes,
            // IDs de relaciones para vincular al diagnóstico
            'id_historia_menstrual'       => $historia?->id_historia_menstrual,
            'id_historia_hiperandrogenica' => $hiperandrogenismo?->id_historia_hiperandrogenica,
            'id_perfil_androgenico'       => $androgenico?->id_perfil_androgenico,
            'id_diferencial_endocrino'    => $diferencial?->id_diferencial_endocrino,
            'id_ecografia'                => $ecografia?->id_ecografia,
        ];
    }

    /**
     * Crea el diagnóstico SOMP confirmado por el endocrinólogo.
     */
    public function crear(Paciente $paciente, array $data): DiagnosticoPmos
    {
        return DB::transaction(function () use ($paciente, $data) {
            return DiagnosticoPmos::create([
                'id_consulta_endocrinologica'           => $data['id_consulta_endocrinologica'],
                'id_paciente'                           => $paciente->id_paciente,
                'id_endocrinologo'                      => Auth::id(),
                'id_historia_menstrual'                 => $data['id_historia_menstrual'] ?? null,
                'id_historia_hiperandrogenica'          => $data['id_historia_hiperandrogenica'] ?? null,
                'id_perfil_androgenico'                 => $data['id_perfil_androgenico'] ?? null,
                'id_perfil_gonadotropo'                 => $data['id_perfil_gonadotropo'] ?? null,
                'id_diferencial_endocrino'              => $data['id_diferencial_endocrino'] ?? null,
                'id_ecografia'                          => $data['id_ecografia'] ?? null,
                'fecha_diagnostico'                     => $data['fecha_diagnostico'],
                'cumple_alteracion_ovulatoria'          => $data['cumple_alteracion_ovulatoria'] ?? false,
                'cumple_hiperandrogenismo_clinico'      => $data['cumple_hiperandrogenismo_clinico'] ?? false,
                'cumple_hiperandrogenismo_bioquimico'   => $data['cumple_hiperandrogenismo_bioquimico'] ?? false,
                'cumple_hiperandrogenismo'              => $data['cumple_hiperandrogenismo'] ?? false,
                'tipo_hiperandrogenismo'                => $data['tipo_hiperandrogenismo'] ?? 'ninguno',
                'cumple_morfologia_ovarica'             => $data['cumple_morfologia_ovarica'] ?? false,
                'total_criterios_rotterdam'             => $data['total_criterios_rotterdam'] ?? 0,
                'fenotipo_pmos'                         => $data['fenotipo_pmos'] ?? 'no_clasificado',
                'diagnostico_confirmado'                => $data['diagnostico_confirmado'] ?? false,
                'diagnosticos_diferenciales_descartados'=> $data['diagnosticos_diferenciales_descartados'] ?? false,
                'severidad_clinica'                     => $data['severidad_clinica'] ?? 'no_clasificada',
                'riesgo_metabolico'                     => $data['riesgo_metabolico'] ?? 'no_evaluado',
                'conclusion_medica'                     => $data['conclusion_medica'] ?? null,
                'recomendaciones_medicas'               => $data['recomendaciones_medicas'] ?? null,
                'estado'                                => 'registrado',
            ]);
        });
    }

    /**
     * Actualiza el diagnóstico SOMP.
     */
    public function actualizar(DiagnosticoPmos $diagnostico, array $data): DiagnosticoPmos
    {
        return DB::transaction(function () use ($diagnostico, $data) {
            $diagnostico->update([
                'fecha_diagnostico'                     => $data['fecha_diagnostico'],
                'cumple_alteracion_ovulatoria'          => $data['cumple_alteracion_ovulatoria'] ?? false,
                'cumple_hiperandrogenismo_clinico'      => $data['cumple_hiperandrogenismo_clinico'] ?? false,
                'cumple_hiperandrogenismo_bioquimico'   => $data['cumple_hiperandrogenismo_bioquimico'] ?? false,
                'cumple_hiperandrogenismo'              => $data['cumple_hiperandrogenismo'] ?? false,
                'tipo_hiperandrogenismo'                => $data['tipo_hiperandrogenismo'] ?? 'ninguno',
                'cumple_morfologia_ovarica'             => $data['cumple_morfologia_ovarica'] ?? false,
                'total_criterios_rotterdam'             => $data['total_criterios_rotterdam'] ?? 0,
                'fenotipo_pmos'                         => $data['fenotipo_pmos'] ?? 'no_clasificado',
                'diagnostico_confirmado'                => $data['diagnostico_confirmado'] ?? false,
                'diagnosticos_diferenciales_descartados'=> $data['diagnosticos_diferenciales_descartados'] ?? false,
                'severidad_clinica'                     => $data['severidad_clinica'] ?? 'no_clasificada',
                'riesgo_metabolico'                     => $data['riesgo_metabolico'] ?? 'no_evaluado',
                'conclusion_medica'                     => $data['conclusion_medica'] ?? null,
                'recomendaciones_medicas'               => $data['recomendaciones_medicas'] ?? null,
            ]);

            return $diagnostico;
        });
    }

    private function determinarFenotipo(bool $ovulacion, bool $hiperandrogenismo, bool $morfologia): ?string
    {
        if ($ovulacion && $hiperandrogenismo && $morfologia) return 'A_clasico_completo';
        if ($ovulacion && $hiperandrogenismo && !$morfologia) return 'B_hiperandrogenico_anovulatorio';
        if (!$ovulacion && $hiperandrogenismo && $morfologia) return 'C_ovulatorio';
        if ($ovulacion && !$hiperandrogenismo && $morfologia) return 'D_no_hiperandrogenico';
        return null;
    }

    private function determinarSeveridad(int $criteriosRotterdam): string
    {
        return match (true) {
            $criteriosRotterdam >= 3 => 'severa',
            $criteriosRotterdam >= 2 => 'moderada',
            $criteriosRotterdam === 1 => 'leve',
            default => 'no_clasificada',
        };
    }

    /**
     * Estratificación transparente: integra únicamente los últimos datos clínicos
     * disponibles y devuelve el fundamento para que el especialista lo revise.
     */
    private function determinarRiesgoMetabolico($fisica, $glucosa, $lipidos, $antecedentes): array
    {
        if (! $fisica && ! $glucosa && ! $lipidos && ! $antecedentes) {
            return ['no_evaluado', []];
        }

        $puntos = 0;
        $fundamentos = [];
        $numero = static fn ($valor): float => is_numeric($valor) ? (float) $valor : 0.0;

        if ($fisica) {
            if ($numero($fisica->imc) >= 30) { $puntos++; $fundamentos[] = 'IMC en rango de obesidad'; }
            elseif ($numero($fisica->imc) >= 25) { $puntos++; $fundamentos[] = 'IMC por encima del rango saludable'; }
            if ($numero($fisica->circunferencia_cintura) >= 88) { $puntos++; $fundamentos[] = 'Circunferencia de cintura elevada'; }
            if (($fisica->presion_sistolica ?? 0) >= 130 || ($fisica->presion_diastolica ?? 0) >= 85) { $puntos++; $fundamentos[] = 'Presión arterial elevada'; }
        }

        if ($glucosa) {
            if ($numero($glucosa->homa_ir) >= 2.5 || (bool) $glucosa->resistencia_insulina_sugerida) { $puntos++; $fundamentos[] = 'Indicador de resistencia a la insulina'; }
            if ($numero($glucosa->glucosa_ayunas) >= 100 || $numero($glucosa->hemoglobina_glicosilada) >= 5.7 || $numero($glucosa->glucosa_2h_ogtt) >= 140) { $puntos++; $fundamentos[] = 'Alteración glucémica'; }
            if ((bool) $glucosa->hiperinsulinemia) { $puntos++; $fundamentos[] = 'Hiperinsulinemia registrada'; }
        }

        if ($lipidos && ($numero($lipidos->trigliceridos) >= 150 || $numero($lipidos->hdl) > 0 && $numero($lipidos->hdl) < 50 || (bool) $lipidos->dislipidemia_sugerida)) {
            $puntos++; $fundamentos[] = 'Alteración del perfil lipídico';
        }

        if ($antecedentes && ($antecedentes->diabetes_personal || $antecedentes->diabetes_familiar || $antecedentes->hipertension_personal || $antecedentes->dislipidemia_personal)) {
            $puntos++; $fundamentos[] = 'Antecedente endocrino-metabólico relevante';
        }

        return [match (true) {
            $puntos >= 4 => 'alto',
            $puntos >= 2 => 'moderado',
            default => 'bajo',
        }, $fundamentos];
    }
}
