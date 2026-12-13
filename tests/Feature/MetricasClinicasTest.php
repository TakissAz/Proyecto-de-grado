<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetricasClinicasTest extends TestCase
{
    use RefreshDatabase;

    public function test_endocrinologo_visualiza_sus_metricas_clinicas(): void
    {
        $usuario = $this->usuarioConRol('endocrinologo');

        $this->actingAs($usuario)->get(route('endocrinologo.metricas'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Endocrinologo/Metricas')
                ->has('metricas.pmos')
                ->has('metricas.ri')
                ->has('metricas.citas')
                ->has('pacientesClinicos'));
    }

    public function test_nutricionista_visualiza_sus_metricas_de_seguimiento(): void
    {
        $usuario = $this->usuarioConRol('nutricionista');

        $this->actingAs($usuario)->get(route('nutricionista.metricas'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Nutricionista/Metricas')
                ->has('metricas.planes')
                ->has('metricas.seguimiento')
                ->has('metricas.citas'));
    }

    private function usuarioConRol(string $nombre): User
    {
        $rol = Role::query()->create(['nombre' => $nombre, 'descripcion' => $nombre, 'estado' => 'activo']);
        $usuario = User::factory()->create(['email_verified_at' => now(), 'estado' => 'activo']);
        UserRole::query()->create(['user_id' => $usuario->getKey(), 'id_rol' => $rol->getKey(), 'estado' => 'activo']);

        return $usuario;
    }
}
