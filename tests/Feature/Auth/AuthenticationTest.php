<?php

namespace Tests\Feature\Auth;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_login_discards_an_intended_route_from_another_role(): void
    {
        $user = $this->userWithRole('administrador');

        $response = $this
            ->withSession(['url.intended' => route('nutricionista.pacientes.index')])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertFalse(session()->has('url.intended'));
    }

    public function test_login_preserves_an_intended_route_allowed_for_the_role(): void
    {
        $user = $this->userWithRole('nutricionista');

        $response = $this
            ->withSession(['url.intended' => route('nutricionista.pacientes.index')])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/nutricionista/pacientes');
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    private function userWithRole(string $roleName): User
    {
        $role = Role::query()->create([
            'nombre' => $roleName,
            'descripcion' => ucfirst($roleName),
            'estado' => 'activo',
        ]);
        $user = User::factory()->create(['estado' => 'activo']);
        UserRole::query()->create([
            'user_id' => $user->getKey(),
            'id_rol' => $role->getKey(),
            'estado' => 'activo',
        ]);

        return $user;
    }
}
