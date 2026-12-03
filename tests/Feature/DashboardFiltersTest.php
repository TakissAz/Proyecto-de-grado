<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_dashboard_conserva_sus_filtros_en_la_respuesta(): void
    {
        $casos = [
            ['administrador', 'admin.dashboard', 'estado_paciente', 'activo', 'Admin/Dashboard'],
            ['nutricionista', 'nutricionista.dashboard', 'estado_plan', 'activo', 'Nutricionista/Dashboard'],
            ['endocrinologo', 'endocrinologo.dashboard', 'estado_clinico', 'confirmado', 'Endocrinologo/Dashboard'],
        ];

        foreach ($casos as [$rol, $ruta, $clave, $segmento, $componente]) {
            $usuario = $this->usuario($rol);

            $this->actingAs($usuario)
                ->get(route($ruta, [
                    'desde' => '2026-10-01',
                    'hasta' => '2026-10-09',
                    $clave => $segmento,
                ]))
                ->assertOk()
                ->assertInertia(fn (Assert $pagina) => $pagina
                    ->component($componente)
                    ->where('filtros.desde', '2026-10-01')
                    ->where('filtros.hasta', '2026-10-09')
                    ->where('filtros.segmento', $segmento));
        }
    }

    public function test_rechaza_un_rango_de_fechas_invertido(): void
    {
        $this->actingAs($this->usuario('nutricionista'))
            ->get(route('nutricionista.dashboard', [
                'desde' => '2026-10-09',
                'hasta' => '2026-10-01',
            ]))
            ->assertSessionHasErrors('hasta');
    }

    private function usuario(string $rol): User
    {
        $modeloRol = Role::query()->firstOrCreate(
            ['nombre' => $rol],
            ['descripcion' => $rol, 'estado' => 'activo'],
        );
        $usuario = User::factory()->create(['estado' => 'activo', 'email_verified_at' => now()]);
        UserRole::query()->create([
            'user_id' => $usuario->getKey(),
            'id_rol' => $modeloRol->getKey(),
            'estado' => 'activo',
        ]);

        return $usuario;
    }
}
