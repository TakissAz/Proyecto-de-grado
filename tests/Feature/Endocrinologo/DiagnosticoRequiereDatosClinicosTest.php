<?php

namespace Tests\Feature\Endocrinologo;

use App\Models\Paciente;
use App\Models\HistoriaMenstrual;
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
            'fenotipo_pmos' => 'B_hiperandrogenico_anovulatorio',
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
