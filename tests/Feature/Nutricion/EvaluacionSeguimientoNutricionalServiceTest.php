<?php

namespace Tests\Feature\Nutricion;

use App\Models\ComidaPlanAlimentario;
use App\Models\DiaPlanAlimentario;
use App\Models\Paciente;
use App\Models\PlanAlimentario;
use App\Models\ReglaNutricional;
use App\Models\SeguimientoComida;
use App\Models\User;
use App\Services\Nutricion\EvaluacionSeguimientoNutricionalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluacionSeguimientoNutricionalServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_interpreta_consumo_semanal_solo_con_registros_y_reglas_configurables(): void
    {
        $paciente = Paciente::query()->create([
            'user_id' => User::factory()->create()->getKey(), 'nombres' => 'Ana', 'apellido_paterno' => 'Prueba',
            'ci' => 'SEG-001', 'fecha_nacimiento' => '1995-01-01', 'sexo' => 'femenino', 'estado' => 'activo',
        ]);
        $plan = PlanAlimentario::query()->create([
            'id_paciente' => $paciente->getKey(), 'nombre' => 'Plan de prueba', 'estado_plan' => 'activo',
            'fecha_inicio' => today(), 'fecha_fin' => today(), 'calorias_objetivo' => 1600,
            'proteinas_objetivo' => 100, 'carbohidratos_objetivo' => 120, 'grasas_objetivo' => 50, 'fibra_objetivo' => 20, 'estado' => 'activo',
        ]);
        $dia = DiaPlanAlimentario::query()->create(['id_plan_alimentario' => $plan->getKey(), 'numero_dia' => 1, 'nombre_dia' => 'Hoy', 'fecha' => today(), 'estado' => 'activo']);
        foreach (range(1, 4) as $orden) {
            $comida = ComidaPlanAlimentario::query()->create(['id_dia_plan_alimentario' => $dia->getKey(), 'tipo_comida' => "comida_{$orden}", 'nombre_comida' => "Comida {$orden}", 'orden' => $orden, 'calorias_totales' => 400, 'proteinas_totales' => 25, 'carbohidratos_totales' => 37.5, 'grasas_totales' => 12.5, 'fibra_total' => 5, 'estado' => 'activo']);
            SeguimientoComida::query()->create(['id_paciente' => $paciente->getKey(), 'id_plan_alimentario' => $plan->getKey(), 'id_dia_plan_alimentario' => $dia->getKey(), 'id_comida_plan_alimentario' => $comida->getKey(), 'fecha_seguimiento' => today(), 'estado_cumplimiento' => 'completada']);
        }
        foreach ([
            ['codigo' => 'SN-CARB', 'condicion_campo' => 'seguimiento_semanal_carbohidratos_porcentaje', 'condicion_valor' => [115], 'resultado' => ['conclusion' => 'Carbohidratos en límite superior.']],
            ['codigo' => 'SN-FIBRA', 'condicion_campo' => 'seguimiento_semanal_fibra_porcentaje', 'condicion_valor' => [100], 'resultado' => ['conclusion' => 'Meta de fibra alcanzada.']],
        ] as $regla) ReglaNutricional::query()->create($regla + ['nombre' => $regla['codigo'], 'tipo_regla' => 'seguimiento_nutricional', 'condicion_operador' => '>=', 'prioridad' => 50, 'estado' => true]);

        $resultado = app(EvaluacionSeguimientoNutricionalService::class)->evaluar($plan, $paciente);

        $this->assertTrue($resultado['semanal']['datos_suficientes']);
        $this->assertSame(125.0, $resultado['semanal']['porcentajes_objetivo']['carbohidratos']);
        $this->assertSame(100.0, $resultado['semanal']['porcentajes_objetivo']['fibra']);
        $this->assertSame(['SN-CARB', 'SN-FIBRA'], collect($resultado['reglas_aplicadas'])->pluck('codigo')->sort()->values()->all());
    }
}
