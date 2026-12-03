<?php

namespace Tests\Feature\Nutricion;

use App\Models\ReglaNutricional;
use App\Services\Nutricion\MotorReglasNutricionalesService;
use Database\Seeders\ReglasNutricionalesSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MotorReglasNutricionalesServiceTest extends TestCase
{
    use DatabaseTransactions;

    private MotorReglasNutricionalesService $motor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReglasNutricionalesSeeder::class);
        $this->motor = app(MotorReglasNutricionalesService::class);
    }

    public function test_regla_de_mayor_prioridad_prevalece_sobre_general(): void
    {
        ReglaNutricional::create([
            'codigo' => 'TEST-PRIORIDAD',
            'nombre' => 'Ajuste prioritario de prueba',
            'tipo_regla' => 'ajuste_calorico',
            'condicion_campo' => 'objetivo_principal',
            'condicion_operador' => '=',
            'condicion_valor' => 'perdida_peso',
            'resultado' => ['ajuste_calorico' => -450],
            'prioridad' => 90,
            'estado' => true,
        ]);

        $resultado = $this->motor->evaluar([
            'objetivo_principal' => 'perdida_peso',
        ]);

        $this->assertSame(-450, $resultado['ajuste_calorico']);
        $this->assertContains(
            'TEST-PRIORIDAD',
            collect($resultado['reglas_aplicadas'])->pluck('codigo')->all(),
        );
        $this->assertNotContains(
            'RN-001',
            collect($resultado['reglas_aplicadas'])->pluck('codigo')->all(),
        );
    }

    public function test_regla_inactiva_no_se_aplica(): void
    {
        ReglaNutricional::create([
            'codigo' => 'TEST-INACTIVA',
            'nombre' => 'Ajuste inactivo de prueba',
            'tipo_regla' => 'ajuste_calorico',
            'condicion_campo' => 'objetivo_principal',
            'condicion_operador' => '=',
            'condicion_valor' => 'perdida_peso',
            'resultado' => ['ajuste_calorico' => -999],
            'prioridad' => 100,
            'estado' => false,
        ]);

        $resultado = $this->motor->evaluar([
            'objetivo_principal' => 'perdida_peso',
        ]);

        $this->assertSame(-300, $resultado['ajuste_calorico']);
        $this->assertNotContains(
            'TEST-INACTIVA',
            collect($resultado['reglas_aplicadas'])->pluck('codigo')->all(),
        );
    }

    public function test_default_solo_aplica_si_no_hay_regla_especifica(): void
    {
        $resultado = $this->motor->evaluar([
            'objetivo_principal' => null,
        ]);
        $codigos = collect($resultado['reglas_aplicadas'])->pluck('codigo')->all();

        $this->assertSame(0, $resultado['ajuste_calorico']);
        $this->assertContains('RN-007', $codigos);
        $this->assertContains('RN-010', $codigos);
    }

    public function test_acumula_orientaciones_contextuales_relevantes(): void
    {
        $resultado = $this->motor->evaluar([
            'imc' => 33.2,
            'nivel_actividad' => 'sedentario',
            'resistencia_insulina_confirmada' => true,
            'grado_resistencia' => 'severa',
            'diagnostico_pmos_confirmado' => true,
            'riesgo_metabolico_pmos' => 'alto',
            'objetivo_principal' => 'control_glucemico',
            'calorias_objetivo' => 2700,
        ]);

        $codigos = collect($resultado['reglas_aplicadas'])->pluck('codigo')->all();
        foreach (['RN-012', 'RN-014', 'RN-016', 'RN-017', 'RN-018', 'RN-019', 'RN-021', 'RN-027'] as $codigo) {
            $this->assertContains($codigo, $codigos);
        }
        $this->assertGreaterThanOrEqual(8, count($resultado['observaciones']));
    }
}
