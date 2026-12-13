<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Admin\MetricasGeneralesAdminService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class MetricasAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_visualiza_el_apartado_de_metricas_y_listado_vinculado(): void
    {
        $admin = $this->usuarioConRol('administrador');

        $this->actingAs($admin)
            ->get(route('admin.metricas'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Metricas')
                ->has('metricas.resumen')
                ->has('metricas.planes')
                ->has('metricas.prediccion_adherencia')
                ->has('metricas.pacientes_metricas')
                ->has('metricas.usuarios_roles')
                ->has('metricas.usuarios_metricas')
                ->has('metricas.auditoria')
                ->has('metricas.accesos')
                ->has('metricas.auditoria_origenes')
                ->has('metricas.actividad_tipos')
                ->has('metricas.accesos_roles')
                ->has('metricas.accesos_metricas')
                ->has('metricas.actividades_metricas'));
    }

    public function test_metricas_requieren_rol_administrador(): void
    {
        $this->actingAs($this->usuarioConRol('paciente'))
            ->get(route('admin.metricas'))
            ->assertForbidden();
    }

    public function test_grafica_y_listado_de_logs_cuentan_los_mismos_accesos(): void
    {
        $admin = $this->usuarioConRol('administrador');

        foreach (range(1, 3) as $indice) {
            Activity::query()->create([
                'log_name' => 'accesos',
                'event' => 'inicio_sesion',
                'description' => 'Inicio de sesión registrado.',
                'causer_type' => User::class,
                'causer_id' => $admin->getKey(),
                'properties' => collect(['numero' => $indice]),
            ]);
        }

        $metricas = app(MetricasGeneralesAdminService::class)->obtenerMetricas();

        $this->assertSame(3, $metricas['accesos']['total']);
        $this->assertSame(3, $metricas['accesos_roles']['administrador']);
        $this->assertCount(3, $metricas['accesos_metricas']);
    }

    private function usuarioConRol(string $nombre): User
    {
        $rol = Role::query()->create(['nombre' => $nombre, 'descripcion' => $nombre, 'estado' => 'activo']);
        $usuario = User::factory()->create(['email_verified_at' => now(), 'estado' => 'activo']);
        UserRole::query()->create(['user_id' => $usuario->getKey(), 'id_rol' => $rol->getKey(), 'estado' => 'activo']);

        return $usuario;
    }
}
