<?php

namespace Tests\Feature\Endocrinologo;

use App\Models\DiagnosticoPmos;
use App\Models\DiagnosticoResistenciaInsulina;
use App\Models\EvaluacionFisicaEndocrina;
use App\Models\HistoriaMenstrual;
use App\Models\Paciente;
use App\Models\ResultadoGlucosaInsulina;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Pacientes\PerfilClinicoService;
use App\Support\Endocrinologia\ContextoConsultaEndocrinologica;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CambiosPendientesDiagnosticoTest extends TestCase
{
    use RefreshDatabase;

    public function test_indica_la_fuente_que_cambio_despues_del_diagnostico_pmos(): void
    {
        $rol = Role::create(['nombre' => 'endocrinologo', 'descripcion' => 'Endocrinólogo', 'estado' => 'activo']);
        $endocrinologo = User::factory()->create(['estado' => 'activo']);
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

        $this->actingAs($endocrinologo);
        $consulta = app(ContextoConsultaEndocrinologica::class)->resolver($paciente, null);
        $historia = HistoriaMenstrual::create([
            'id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica,
            'id_paciente' => $paciente->id_paciente,
            'regularidad_ciclo' => 'regular',
        ]);
        DiagnosticoPmos::create([
            'id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica,
            'id_paciente' => $paciente->id_paciente,
            'id_endocrinologo' => $endocrinologo->id,
            'id_historia_menstrual' => $historia->id_historia_menstrual,
            'fecha_diagnostico' => now('America/La_Paz')->toDateString(),
        ]);
        $evaluacionFisica = EvaluacionFisicaEndocrina::create([
            'id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica,
            'id_paciente' => $paciente->id_paciente,
            'peso' => 65,
            'talla' => 1.60,
            'imc' => 25.39,
        ]);
        DiagnosticoResistenciaInsulina::create([
            'id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica,
            'id_paciente' => $paciente->id_paciente,
            'id_endocrinologo' => $endocrinologo->id,
            'id_evaluacion_fisica' => $evaluacionFisica->id_evaluacion_fisica,
            'fecha_diagnostico' => now('America/La_Paz')->toDateString(),
        ]);

        $historia->amenorrea = true;
        $historia->updated_at = now()->addMinute();
        $historia->save();
        $evaluacionFisica->peso = 70;
        $evaluacionFisica->updated_at = now()->addMinute();
        $evaluacionFisica->save();

        $perfil = app(PerfilClinicoService::class)->obtener($paciente->fresh());

        $this->assertSame(['Historia menstrual'], $perfil['evaluacion_pmos']['cambios_pendientes']);
        $this->assertSame(['Evaluación física'], $perfil['evaluacion_ri']['cambios_pendientes']);
        $this->assertDatabaseCount('diagnosticos_pmos', 1);
        $this->assertDatabaseCount('diagnosticos_resistencia_insulina', 1);
    }

    public function test_detecta_el_cambio_de_homa_ir_para_generar_una_nueva_version(): void
    {
        $rol = Role::create(['nombre' => 'endocrinologo', 'descripcion' => 'Endocrinólogo', 'estado' => 'activo']);
        $endocrinologo = User::factory()->create(['estado' => 'activo']);
        UserRole::create(['user_id' => $endocrinologo->id, 'id_rol' => $rol->id_rol, 'estado' => 'activo']);
        $paciente = Paciente::create([
            'user_id' => User::factory()->create()->id,
            'nombres' => 'Paciente', 'apellido_paterno' => 'Homa', 'ci' => 'CI-'.uniqid(),
            'fecha_nacimiento' => '2000-01-01', 'sexo' => 'femenino', 'estado' => 'activo',
        ]);

        $this->actingAs($endocrinologo);
        $consulta = app(ContextoConsultaEndocrinologica::class)->resolver($paciente, null);
        $glucosa = ResultadoGlucosaInsulina::create([
            'id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica,
            'id_paciente' => $paciente->id_paciente,
            'id_endocrinologo' => $endocrinologo->id,
            'fecha_resultado' => now('America/La_Paz')->toDateString(),
            'glucosa_ayunas' => 88, 'insulina_ayunas' => 6, 'homa_ir' => 1.30,
        ]);
        DiagnosticoResistenciaInsulina::create([
            'id_consulta_endocrinologica' => $consulta->id_consulta_endocrinologica,
            'id_paciente' => $paciente->id_paciente,
            'id_endocrinologo' => $endocrinologo->id,
            'id_glucosa_insulina' => $glucosa->id_glucosa_insulina,
            'fecha_diagnostico' => now('America/La_Paz')->toDateString(),
            'homa_ir' => 1.30, 'glucosa_ayunas' => 88, 'insulina_ayunas' => 6,
            'resistencia_confirmada' => false,
        ]);

        $glucosa->update(['homa_ir' => 4.20]);

        $perfil = app(PerfilClinicoService::class)->obtener($paciente->fresh());

        $this->assertContains('Glucosa e insulina', $perfil['evaluacion_ri']['cambios_pendientes']);
        $this->assertSame(4.2, (float) $perfil['evaluacion_ri']['homa_ir']);
        $this->assertDatabaseCount('diagnosticos_resistencia_insulina', 1);
    }
}
