<?php

namespace Tests\Feature\Endocrinologo;

use App\Models\Paciente;
use App\Models\HistoriaMenstrual;
use App\Models\EvaluacionFisicaEndocrina;
use App\Models\ResultadoGlucosaInsulina;
use App\Models\ResultadoPerfilLipidico;
use App\Models\AntecedenteEndocrinoMetabolico;
use App\Models\HistoriaHiperandrogenica;
use App\Models\ResultadoPerfilAndrogenico;
use App\Models\ResultadoDiferencialEndocrino;
use App\Models\EvaluacionEcografica;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiagnosticoRequiereDatosClinicosTest extends TestCase
{
    use RefreshDatabase;

    public function test_no_permite_crear_diagnosticos_sin_datos_clinicos_fuente(): void
    {
        $rol = Role::create(['nombre' => 'endocrinologo', 'descripcion' => 'Endocrinólogo', 'estado' => 'activo']);
        $endocrinologo = User::factory()->create(['estado' => 'activo', 'email_verified_at' => now()]);
        UserRole::create(['user_id' => $endocrinologo->id, 'id_rol' => $rol->id_rol, 'estado' => 'activo']);
        $paciente = Paciente::create([
            'user_id' => User::factory()->create()->id,
            'nombres' => 'Paciente',
            'apellido_paterno' => 'Sin datos',
            'ci' => 'CI-' . uniqid(),
            'fecha_nacimiento' => '2000-01-01',
            'sexo' => 'femenino',
            'estado' => 'activo',
        ]);

        $this->actingAs($endocrinologo)
            ->post(route('endocrinologo.pacientes.diagnostico-pmos.store', $paciente))
            ->assertRedirect()
            ->assertSessionHasErrors('diagnostico');

        $this->actingAs($endocrinologo)
            ->post(route('endocrinologo.pacientes.diagnostico-ri.store', $paciente))
            ->assertRedirect()
            ->assertSessionHasErrors('diagnostico');

        $this->assertDatabaseCount('diagnosticos_pmos', 0);
        $this->assertDatabaseCount('diagnosticos_resistencia_insulina', 0);
    }

    public function test_registra_diagnostico_pmos_con_los_valores_precargados_del_formulario(): void
    {
        [$endocrinologo, $paciente] = $this->crearEndocrinologoYPaciente();
        $this->actingAs($endocrinologo);

        $consulta = app(\App\Support\Endocrinologia\ContextoConsultaEndocrinologica::class)
            ->resolver($paciente, null);
        $historia = HistoriaMenstrual::create([
            'id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica,
            'id_paciente' => $paciente->id_paciente,
            'regularidad_ciclo' => 'irregular',
        ]);

        $this->post(route('endocrinologo.pacientes.diagnostico-pmos.store', $paciente), [
            'fecha_diagnostico' => now('America/La_Paz')->toDateString(),
            'cumple_alteracion_ovulatoria' => true,
            'cumple_hiperandrogenismo_clinico' => false,
            'cumple_hiperandrogenismo_bioquimico' => false,
            'cumple_hiperandrogenismo' => false,
            'tipo_hiperandrogenismo' => 'ninguno',
            'cumple_morfologia_ovarica' => false,
            'total_criterios_rotterdam' => 1,
            'fenotipo_pmos' => 'B',
            'diagnostico_confirmado' => false,
            'diagnosticos_diferenciales_descartados' => false,
            'severidad_clinica' => 'no_clasificada',
            'riesgo_metabolico' => 'no_evaluado',
            'conclusion_medica' => 'Propuesta del sistema.',
            'recomendaciones_medicas' => 'Revisar evolución clínica.',
            'id_historia_menstrual' => $historia->id_historia_menstrual,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('diagnosticos_pmos', [
            'id_paciente' => $paciente->id_paciente,
            'id_historia_menstrual' => $historia->id_historia_menstrual,
            'fenotipo_pmos' => 'no_clasificado',
            'severidad_clinica' => 'leve',
        ]);
    }

    public function test_sistema_experto_propone_y_guarda_riesgo_metabolico_con_datos_registrados(): void
    {
        [$endocrinologo, $paciente] = $this->crearEndocrinologoYPaciente();
        $this->actingAs($endocrinologo);
        $consulta = app(\App\Support\Endocrinologia\ContextoConsultaEndocrinologica::class)->resolver($paciente, null);
        HistoriaMenstrual::create(['id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica, 'id_paciente' => $paciente->id_paciente, 'regularidad_ciclo' => 'irregular']);
        EvaluacionFisicaEndocrina::create(['id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica, 'id_paciente' => $paciente->id_paciente, 'imc' => 33, 'circunferencia_cintura' => 93, 'estado' => 'registrado']);
        ResultadoGlucosaInsulina::create(['id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica, 'id_paciente' => $paciente->id_paciente, 'id_endocrinologo' => $endocrinologo->id, 'fecha_resultado' => now()->toDateString(), 'glucosa_ayunas' => 108, 'homa_ir' => 3.1, 'estado' => 'registrado']);
        ResultadoPerfilLipidico::create(['id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica, 'id_paciente' => $paciente->id_paciente, 'id_endocrinologo' => $endocrinologo->id, 'fecha_resultado' => now()->toDateString(), 'trigliceridos' => 185, 'hdl' => 42, 'estado' => 'registrado']);
        AntecedenteEndocrinoMetabolico::create(['id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica, 'id_paciente' => $paciente->id_paciente, 'diabetes_familiar' => true, 'estado' => 'registrado']);

        $this->post(route('endocrinologo.pacientes.diagnostico-pmos.store', $paciente), ['fecha_diagnostico' => now('America/La_Paz')->toDateString()])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('diagnosticos_pmos', [
            'id_paciente' => $paciente->id_paciente,
            'severidad_clinica' => 'leve',
            'riesgo_metabolico' => 'alto',
        ]);
    }

    public function test_sistema_experto_confirma_pmos_cuando_cumple_rotterdam_y_descartes(): void
    {
        [$endocrinologo, $paciente] = $this->crearEndocrinologoYPaciente();
        $this->actingAs($endocrinologo);
        $consulta = app(\App\Support\Endocrinologia\ContextoConsultaEndocrinologica::class)->resolver($paciente, null);
        $base = ['id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica, 'id_paciente' => $paciente->id_paciente];

        HistoriaMenstrual::create($base + ['regularidad_ciclo' => 'irregular']);
        HistoriaHiperandrogenica::create($base + ['hirsutismo' => true, 'estado' => 'registrado']);
        ResultadoPerfilAndrogenico::create($base + ['id_endocrinologo' => $endocrinologo->id, 'fecha_resultado' => now()->toDateString(), 'hiperandrogenismo_bioquimico' => false, 'estado' => 'registrado']);
        ResultadoDiferencialEndocrino::create($base + ['id_endocrinologo' => $endocrinologo->id, 'fecha_resultado' => now()->toDateString(), 'alteracion_tiroidea_descartada' => true, 'hiperprolactinemia_descartada' => true, 'hiperplasia_suprarrenal_descartada' => true, 'cushing_descartado' => true, 'estado' => 'registrado']);
        EvaluacionEcografica::create($base + ['id_endocrinologo' => $endocrinologo->id, 'fecha_ecografia' => now()->toDateString(), 'morfologia_compatible_pmos' => false, 'estado' => 'registrado']);

        $this->post(route('endocrinologo.pacientes.diagnostico-pmos.store', $paciente), ['fecha_diagnostico' => now('America/La_Paz')->toDateString()])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('diagnosticos_pmos', [
            'id_paciente' => $paciente->id_paciente,
            'total_criterios_rotterdam' => 2,
            'fenotipo_pmos' => 'B_hiperandrogenico_anovulatorio',
            'diagnosticos_diferenciales_descartados' => true,
            'diagnostico_confirmado' => true,
            'estado' => 'registrado',
        ]);
    }

    public function test_endocrinologo_puede_confirmar_profesionalmente_pmos_con_fenotipo_b_y_descartes_pendientes(): void
    {
        [$endocrinologo, $paciente] = $this->crearEndocrinologoYPaciente();
        $this->actingAs($endocrinologo);
        $consulta = app(\App\Support\Endocrinologia\ContextoConsultaEndocrinologica::class)->resolver($paciente, null);
        $base = ['id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica, 'id_paciente' => $paciente->id_paciente];

        HistoriaMenstrual::create($base + ['regularidad_ciclo' => 'irregular']);
        HistoriaHiperandrogenica::create($base + ['hirsutismo' => true, 'estado' => 'registrado']);
        ResultadoPerfilAndrogenico::create($base + ['id_endocrinologo' => $endocrinologo->id, 'fecha_resultado' => now()->toDateString(), 'hiperandrogenismo_bioquimico' => false, 'estado' => 'registrado']);
        EvaluacionEcografica::create($base + ['id_endocrinologo' => $endocrinologo->id, 'fecha_ecografia' => now()->toDateString(), 'morfologia_compatible_pmos' => false, 'estado' => 'registrado']);

        $this->post(route('endocrinologo.pacientes.diagnostico-pmos.store', $paciente), [
            'fecha_diagnostico' => now('America/La_Paz')->toDateString(),
            'diagnostico_confirmado' => true,
            'conclusion_medica' => 'Confirmación profesional con descarte diferencial aún pendiente.',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('diagnosticos_pmos', [
            'id_paciente' => $paciente->id_paciente,
            'total_criterios_rotterdam' => 2,
            'fenotipo_pmos' => 'B_hiperandrogenico_anovulatorio',
            'diagnosticos_diferenciales_descartados' => false,
            'diagnostico_confirmado' => true,
        ]);
    }

    private function crearEndocrinologoYPaciente(): array
    {
        $rol = Role::create(['nombre' => 'endocrinologo', 'descripcion' => 'Endocrinólogo', 'estado' => 'activo']);
        $endocrinologo = User::factory()->create(['estado' => 'activo', 'email_verified_at' => now()]);
        UserRole::create(['user_id' => $endocrinologo->id, 'id_rol' => $rol->id_rol, 'estado' => 'activo']);
        $paciente = Paciente::create([
            'user_id' => User::factory()->create()->id,
            'nombres' => 'Paciente',
            'apellido_paterno' => 'Prueba',
            'ci' => 'CI-' . uniqid(),
            'fecha_nacimiento' => '2000-01-01',
            'sexo' => 'femenino',
            'estado' => 'activo',
        ]);

        return [$endocrinologo, $paciente];
    }
}
