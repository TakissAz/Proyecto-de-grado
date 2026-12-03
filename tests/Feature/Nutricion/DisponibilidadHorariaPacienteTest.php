<?php

namespace Tests\Feature\Nutricion;

use App\Models\Paciente;
use App\Models\RecomendacionNutricionalExperta;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Nutricion\DisponibilidadHorariaPacienteService;
use App\Services\Nutricion\GeneradorPlanSemanalService;
use App\Services\SistemaExperto\HechosNutricionalesSistemaExpertoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DisponibilidadHorariaPacienteTest extends TestCase
{
    use RefreshDatabase;

    public function test_paciente_registra_su_disponibilidad_semanal_completa(): void
    {
        [$usuario, $paciente] = $this->pacienteConCuenta();

        $this->actingAs($usuario)
            ->put(route('paciente.disponibilidad-horaria.update'), ['horarios' => $this->semana()])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('disponibilidades_horarias_comidas', 28);
        $this->assertDatabaseHas('disponibilidades_horarias_comidas', [
            'id_paciente' => $paciente->getKey(),
            'dia_semana' => 1,
            'tipo_comida' => 'desayuno',
            'hora_desde' => '06:30:00',
            'hora_hasta' => '07:30:00',
            'actualizado_por' => $usuario->getKey(),
            'actualizado_por_rol' => 'paciente',
        ]);
        $this->actingAs($usuario)
            ->get(route('paciente.mi-plan'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Paciente/MiPlan')
                ->where('disponibilidadHoraria.completo', true)
                ->has('disponibilidadHoraria.horarios', 28));
        $this->actingAs($usuario)
            ->get(route('paciente.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Paciente/Dashboard')
                ->where('disponibilidadHoraria.completo', true));
    }

    public function test_nutricionista_puede_registrar_la_disponibilidad_del_paciente(): void
    {
        $nutricionista = $this->usuarioConRol('nutricionista');
        [, $paciente] = $this->pacienteConCuenta();

        $this->actingAs($nutricionista)
            ->put(route('nutricionista.pacientes.disponibilidad-horaria.update', $paciente), [
                'horarios' => $this->semana(),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $resumen = app(DisponibilidadHorariaPacienteService::class)->obtenerResumen($paciente);
        $this->assertTrue($resumen['completo']);
        $this->assertSame('nutricionista', $resumen['actualizado_por']['rol']);
        $this->assertSame($nutricionista->name, $resumen['actualizado_por']['nombre']);
        $this->actingAs($nutricionista)
            ->get(route('nutricionista.pacientes.perfil-nutricional', $paciente))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Nutricionista/Pacientes/PerfilNutricional/Index')
                ->where('disponibilidadHoraria.completo', true)
                ->where('disponibilidadHoraria.actualizado_por.rol', 'nutricionista'));
    }

    public function test_rechaza_una_semana_incompleta_o_un_rango_invertido(): void
    {
        [$usuario] = $this->pacienteConCuenta();
        $semana = array_slice($this->semana(), 0, 27);
        $semana[0]['hora_desde'] = '09:00';
        $semana[0]['hora_hasta'] = '08:00';

        $this->actingAs($usuario)
            ->put(route('paciente.disponibilidad-horaria.update'), ['horarios' => $semana])
            ->assertSessionHasErrors(['horarios', 'horarios.0.hora_hasta']);

        $this->assertDatabaseCount('disponibilidades_horarias_comidas', 0);
    }

    public function test_generador_asigna_horas_dentro_de_la_disponibilidad_de_cada_dia(): void
    {
        [$usuario, $paciente] = $this->pacienteConCuenta();
        app(DisponibilidadHorariaPacienteService::class)->guardar($paciente, $usuario, $this->semana());
        $recomendacion = $this->recomendacion($paciente);

        $plan = app(GeneradorPlanSemanalService::class)->generarDesdeRecomendacion(
            $recomendacion,
            null,
            ['fecha_inicio' => '2026-10-12']
        );

        $lunes = $plan->dias()->with('comidas')->whereDate('fecha', '2026-10-12')->firstOrFail();
        $this->assertSame('06:30', substr((string) $lunes->comidas->firstWhere('tipo_comida', 'desayuno')->hora_sugerida, 0, 5));
        $this->assertSame('12:00', substr((string) $lunes->comidas->firstWhere('tipo_comida', 'almuerzo')->hora_sugerida, 0, 5));
        $this->assertSame('16:30', substr((string) $lunes->comidas->firstWhere('tipo_comida', 'merienda')->hora_sugerida, 0, 5));
        $this->assertSame('19:30', substr((string) $lunes->comidas->firstWhere('tipo_comida', 'cena')->hora_sugerida, 0, 5));
    }

    public function test_el_inicio_del_plan_usa_los_horarios_del_dia_real_de_inicio(): void
    {
        [$usuario, $paciente] = $this->pacienteConCuenta();
        $semana = $this->semana();
        foreach ($semana as &$horario) {
            if ($horario['dia_semana'] === 4 && $horario['tipo_comida'] === 'desayuno') {
                $horario['hora_desde'] = '09:00';
                $horario['hora_hasta'] = '10:00';
            }
        }
        unset($horario);
        app(DisponibilidadHorariaPacienteService::class)->guardar($paciente, $usuario, $semana);

        $plan = app(GeneradorPlanSemanalService::class)->generarDesdeRecomendacion(
            $this->recomendacion($paciente),
            null,
            ['fecha_inicio' => '2026-10-15'] // Jueves.
        );

        $jueves = $plan->dias()->with('comidas')->whereDate('fecha', '2026-10-15')->firstOrFail();
        $this->assertSame('09:00', substr((string) $jueves->comidas->firstWhere('tipo_comida', 'desayuno')->hora_sugerida, 0, 5));
    }

    public function test_los_horarios_completos_forman_parte_de_los_hechos_nutricionales(): void
    {
        [$usuario, $paciente] = $this->pacienteConCuenta();
        app(DisponibilidadHorariaPacienteService::class)->guardar($paciente, $usuario, $this->semana());

        $hechos = app(HechosNutricionalesSistemaExpertoService::class)->construirHechosNutricionales($paciente);

        $this->assertTrue($hechos['disponibilidad_horaria']['completa']);
        $this->assertCount(28, $hechos['disponibilidad_horaria']['horarios']);
        $this->assertSame('06:30', $hechos['disponibilidad_horaria']['horarios'][0]['hora_desde']);
    }

    public function test_al_guardar_disponibilidad_actualiza_los_horarios_del_plan_vigente(): void
    {
        [$usuario, $paciente] = $this->pacienteConCuenta();
        $plan = app(GeneradorPlanSemanalService::class)->generarDesdeRecomendacion(
            $this->recomendacion($paciente),
            null,
            ['fecha_inicio' => '2026-10-12']
        );
        $desayuno = $plan->dias()->with('comidas')->firstOrFail()->comidas->firstWhere('tipo_comida', 'desayuno');
        $this->assertSame('08:00', substr((string) $desayuno->hora_sugerida, 0, 5));

        app(DisponibilidadHorariaPacienteService::class)->guardar($paciente, $usuario, $this->semana());

        $this->assertSame('06:30', substr((string) $desayuno->fresh()->hora_sugerida, 0, 5));
    }

    public function test_al_guardar_disponibilidad_actualiza_un_plan_aprobado_y_conserva_el_finalizado(): void
    {
        [$usuario, $paciente] = $this->pacienteConCuenta();
        $planAprobado = app(GeneradorPlanSemanalService::class)->generarDesdeRecomendacion(
            $this->recomendacion($paciente),
            null,
            ['fecha_inicio' => '2026-10-12']
        );
        $planAprobado->update(['estado_plan' => 'aprobado']);

        $planFinalizado = app(GeneradorPlanSemanalService::class)->generarDesdeRecomendacion(
            $this->recomendacion($paciente),
            null,
            ['fecha_inicio' => '2026-10-19']
        );
        $planFinalizado->update(['estado_plan' => 'finalizado']);

        app(DisponibilidadHorariaPacienteService::class)->guardar($paciente, $usuario, $this->semana());

        $desayunoAprobado = $planAprobado->dias()->with('comidas')->firstOrFail()->comidas->firstWhere('tipo_comida', 'desayuno');
        $desayunoFinalizado = $planFinalizado->dias()->with('comidas')->firstOrFail()->comidas->firstWhere('tipo_comida', 'desayuno');

        $this->assertSame('06:30', substr((string) $desayunoAprobado->fresh()->hora_sugerida, 0, 5));
        $this->assertSame('08:00', substr((string) $desayunoFinalizado->fresh()->hora_sugerida, 0, 5));
    }

    public function test_sincroniza_un_plan_vigente_creado_antes_de_registrar_disponibilidad(): void
    {
        [$usuario, $paciente] = $this->pacienteConCuenta();
        $plan = app(GeneradorPlanSemanalService::class)->generarDesdeRecomendacion(
            $this->recomendacion($paciente),
            null,
            ['fecha_inicio' => '2026-10-12']
        );
        $plan->update(['estado_plan' => 'aprobado']);

        app(DisponibilidadHorariaPacienteService::class)->guardar($paciente, $usuario, $this->semana());
        $desayuno = $plan->dias()->with('comidas')->firstOrFail()->comidas->firstWhere('tipo_comida', 'desayuno');
        $desayuno->update(['hora_sugerida' => '08:00']);

        $actualizadas = app(DisponibilidadHorariaPacienteService::class)->sincronizarPlanVigente($paciente, $plan);

        $this->assertGreaterThan(0, $actualizadas);
        $this->assertSame('06:30', substr((string) $desayuno->fresh()->hora_sugerida, 0, 5));
    }

    private function semana(): array
    {
        $rangos = [
            'desayuno' => ['06:30', '07:30'],
            'almuerzo' => ['12:00', '13:00'],
            'merienda' => ['16:30', '17:30'],
            'cena' => ['19:30', '20:30'],
        ];

        $horarios = [];
        foreach (range(1, 7) as $dia) {
            foreach ($rangos as $tipo => [$desde, $hasta]) {
                $horarios[] = [
                    'dia_semana' => $dia,
                    'tipo_comida' => $tipo,
                    'hora_desde' => $desde,
                    'hora_hasta' => $hasta,
                    'observaciones' => $dia <= 5 ? 'Horario laboral' : 'Fin de semana',
                ];
            }
        }

        return $horarios;
    }

    private function pacienteConCuenta(): array
    {
        $usuario = $this->usuarioConRol('paciente');
        $paciente = Paciente::query()->create([
            'user_id' => $usuario->getKey(),
            'nombres' => 'Paciente',
            'apellido_paterno' => 'Horarios',
            'ci' => fake()->unique()->numerify('########'),
            'fecha_nacimiento' => '1993-01-01',
            'sexo' => 'femenino',
            'estado' => 'activo',
        ]);

        return [$usuario, $paciente];
    }

    private function recomendacion(Paciente $paciente): RecomendacionNutricionalExperta
    {
        return RecomendacionNutricionalExperta::query()->create([
            'id_paciente' => $paciente->getKey(),
            'enfoque_nutricional_experto' => 'balanceado',
            'prioridad_nutricional' => 'control_glucemico',
            'calorias_sugeridas' => 1600,
            'proteinas_porcentaje' => 30,
            'carbohidratos_porcentaje' => 40,
            'grasas_porcentaje' => 30,
            'fibra_sugerida' => 28,
            'restricciones' => [],
            'estado_validacion_experta' => 'aprobado',
            'estado' => 'activo',
        ]);
    }

    private function usuarioConRol(string $nombreRol): User
    {
        $rol = Role::query()->firstOrCreate(
            ['nombre' => $nombreRol],
            ['descripcion' => ucfirst($nombreRol), 'estado' => 'activo'],
        );
        $usuario = User::factory()->create(['estado' => 'activo', 'email_verified_at' => now()]);
        UserRole::query()->create(['user_id' => $usuario->getKey(), 'id_rol' => $rol->getKey(), 'estado' => 'activo']);

        return $usuario;
    }
}
