<?php

namespace Tests\Feature\Admin;

use App\Models\Paciente;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Auth\AccessLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ReportesAdministrativosPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrador_genera_los_cinco_reportes_con_sus_filtros(): void
    {
        $admin = $this->usuario('administrador', 'Administrador Reportes');
        $nutricionista = $this->usuario('nutricionista', 'Nutricionista Reportes');
        $paciente = Paciente::query()->create([
            'user_id' => User::factory()->create(['email' => 'paciente.reporte@example.test'])->getKey(),
            'nombres' => 'Paciente', 'apellido_paterno' => 'Reporte', 'ci' => '99887766',
            'fecha_nacimiento' => '2000-01-01', 'sexo' => 'femenino', 'estado' => 'activo',
            'creado_por' => $nutricionista->getKey(), 'actualizado_por' => $nutricionista->getKey(), 'origen_registro' => 'nutricionista',
        ]);

        app(AccessLogService::class)->registrarIngreso($nutricionista, Request::create('/login', 'POST', server: ['REMOTE_ADDR' => '127.0.0.1']));

        foreach ([
            route('admin.reportes.usuarios.pdf', ['rol' => Role::where('nombre', 'nutricionista')->value('id_rol')]),
            route('admin.reportes.pacientes.pdf', ['buscar' => 'Paciente']),
            route('admin.reportes.auditoria-pacientes.pdf', ['origen_registro' => 'nutricionista']),
            route('admin.reportes.actividad-pacientes.pdf', ['paciente' => $paciente->getKey()]),
            route('admin.reportes.logs-acceso.pdf', ['metodo' => 'credenciales']),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        }
    }

    private function usuario(string $rol, string $nombre): User
    {
        $rolModelo = Role::firstOrCreate(['nombre' => $rol], ['descripcion' => $rol, 'estado' => 'activo']);
        $usuario = User::factory()->create(['name' => $nombre, 'estado' => 'activo', 'email_verified_at' => now()]);
        UserRole::create(['user_id' => $usuario->getKey(), 'id_rol' => $rolModelo->getKey(), 'estado' => 'activo']);

        return $usuario;
    }
}
