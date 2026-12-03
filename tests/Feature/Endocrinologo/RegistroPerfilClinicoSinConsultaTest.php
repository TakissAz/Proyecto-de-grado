<?php

namespace Tests\Feature\Endocrinologo;

use App\Models\Paciente;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistroPerfilClinicoSinConsultaTest extends TestCase
{
    use RefreshDatabase;

    public function test_endocrinologo_registra_evaluacion_fisica_sin_consulta_visible_previa(): void
    {
        $rol = Role::create(['nombre' => 'endocrinologo', 'descripcion' => 'Endocrinólogo', 'estado' => 'activo']);
        $endocrinologo = User::factory()->create(['estado' => 'activo', 'email_verified_at' => now()]);
        UserRole::create(['user_id' => $endocrinologo->id, 'id_rol' => $rol->id_rol, 'estado' => 'activo']);

        $usuarioPaciente = User::factory()->create();
        $paciente = Paciente::create([
            'user_id' => $usuarioPaciente->id,
            'nombres' => 'Paciente',
            'apellido_paterno' => 'Prueba',
            'ci' => 'CI-' . uniqid(),
            'fecha_nacimiento' => '2000-01-01',
            'sexo' => 'femenino',
            'estado' => 'activo',
        ]);

        $this->actingAs($endocrinologo)
            ->post(route('endocrinologo.pacientes.evaluacion-fisica.store', $paciente), [
                'peso' => 65,
                'talla' => 1.60,
                'circunferencia_cintura' => 82,
                'circunferencia_cadera' => 96,
                'presion_sistolica' => 120,
                'presion_diastolica' => 80,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('consultas_endocrinologicas', [
            'id_paciente' => $paciente->id_paciente,
            'id_endocrinologo' => $endocrinologo->id,
            'motivo_consulta' => 'Registro clínico endocrinológico',
        ]);

        $this->assertDatabaseHas('evaluaciones_fisicas_endocrinas', [
            'id_paciente' => $paciente->id_paciente,
            'peso' => 65,
            'imc' => 25.39,
        ]);
    }
}
