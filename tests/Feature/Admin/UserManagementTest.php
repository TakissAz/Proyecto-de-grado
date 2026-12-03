<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Admin\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_users_index(): void
    {
        $role = Role::create([
            'nombre' => 'administrador',
            'descripcion' => 'Administrador del sistema',
            'estado' => 'activo',
        ]);

        /** @var \App\Models\User $admin */
        $admin = User::factory()->create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'estado' => 'activo',
        ]);

        UserRole::create([
            'user_id' => $admin->id,
            'id_rol' => $role->id_rol,
            'estado' => 'activo',
        ]);

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Users/Index')
            ->has('users')
            ->has('roles'));
    }

    public function test_inactivar_modifica_unicamente_al_usuario_seleccionado(): void
    {
        $role = Role::query()->create([
            'nombre' => 'administrador',
            'descripcion' => 'Administrador del sistema',
            'estado' => 'activo',
        ]);
        $admin = User::factory()->create(['estado' => 'activo']);
        UserRole::query()->create([
            'user_id' => $admin->getKey(),
            'id_rol' => $role->getKey(),
            'estado' => 'activo',
        ]);
        $seleccionado = User::factory()->create([
            'name' => 'Usuario Seleccionado',
            'email' => 'seleccionado@example.com',
            'estado' => 'activo',
        ]);
        $otro = User::factory()->create([
            'name' => 'Usuario No Seleccionado',
            'email' => 'otro@example.com',
            'estado' => 'activo',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->patch(route('admin.users.inactivar', $seleccionado))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionMissing('success');

        $this->assertDatabaseHas('users', [
            'id' => $seleccionado->getKey(),
            'estado' => 'inactivo',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $otro->getKey(),
            'estado' => 'activo',
        ]);
        $this->assertSame('activo', $admin->fresh()->estado);
    }

    public function test_usuarios_con_la_misma_fecha_conservan_un_orden_estable_al_cambiar_estado(): void
    {
        $fechaCompartida = now()->subDay()->startOfSecond();
        $primero = User::factory()->create([
            'name' => 'Primero',
            'estado' => 'activo',
            'created_at' => $fechaCompartida,
            'updated_at' => $fechaCompartida,
        ]);
        $segundo = User::factory()->create([
            'name' => 'Segundo',
            'estado' => 'activo',
            'created_at' => $fechaCompartida,
            'updated_at' => $fechaCompartida,
        ]);

        $ordenAntes = app(UserService::class)->listar()->getCollection()->pluck('id')->all();
        $primero->update(['estado' => 'inactivo']);
        $ordenDespues = app(UserService::class)->listar()->getCollection()->pluck('id')->all();

        $this->assertSame([$segundo->getKey(), $primero->getKey()], $ordenAntes);
        $this->assertSame($ordenAntes, $ordenDespues);
    }
}
