<?php

namespace Tests\Feature\Admin;

use App\Models\Paciente;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Services\Pacientes\PacienteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AuditoriaResponsablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_listado_muestra_quien_creo_y_quien_actualizo_al_paciente(): void
    {
        Role::firstOrCreate(['nombre'=>'paciente'],['descripcion'=>'Paciente','estado'=>'activo']);
        $admin=$this->usuario('administrador','Admin Auditor'); $endocrino=$this->usuario('endocrinologo','Dra. Creadora');
        $this->actingAs($endocrino); $paciente=app(PacienteService::class)->crear($this->datosPaciente());
        $this->actingAs($admin); app(PacienteService::class)->actualizar($paciente,$this->datosPaciente(['telefono'=>'70000001']));

        $this->get(route('admin.auditoria.pacientes'))->assertOk()->assertInertia(fn(Assert $page)=>$page
            ->where('pacientes.data.0.creado_por_user.name','Dra. Creadora')
            ->where('pacientes.data.0.actualizado_por_user.name','Admin Auditor')
            ->where('pacientes.data.0.origen_registro','endocrinologo'));
    }

    public function test_actividad_expone_responsable_roles_y_cambios(): void
    {
        Role::firstOrCreate(['nombre'=>'paciente'],['descripcion'=>'Paciente','estado'=>'activo']); $admin=$this->usuario('administrador','Admin Auditor');
        $this->actingAs($admin); $p=app(PacienteService::class)->crear($this->datosPaciente()); app(PacienteService::class)->actualizar($p,$this->datosPaciente(['telefono'=>'71111111']));
        $this->get(route('admin.auditoria.actividad',['paciente'=>$p->getKey()]))->assertOk()->assertInertia(fn(Assert $page)=>$page
            ->where('pacienteSeleccionada.id_paciente',$p->getKey())
            ->where('pacienteSeleccionada.nombre_completo','Ana Prueba Auditoría')
            ->where('actividades.data.0.causer.name','Admin Auditor')
            ->where('actividades.data.0.evento_legible','Información actualizada')
            ->where('actividades.data.0.cambios_legibles.0.campo','Teléfono')
            ->where('actividades.data.0.cambios_legibles.0.antes','70000000')
            ->where('actividades.data.0.cambios_legibles.0.despues','71111111'));
    }

    public function test_historial_filtra_eventos_del_expediente_seleccionado(): void
    {
        Role::firstOrCreate(['nombre'=>'paciente'],['descripcion'=>'Paciente','estado'=>'activo']);$admin=$this->usuario('administrador','Admin Auditor');$this->actingAs($admin);
        $primero=app(PacienteService::class)->crear($this->datosPaciente());
        $segundo=app(PacienteService::class)->crear($this->datosPaciente(['ci'=>'AUD-002','email'=>'otra@example.test']));
        $this->get(route('admin.auditoria.actividad',['paciente'=>$primero->getKey()]))->assertInertia(fn(Assert $page)=>$page
            ->where('pacienteSeleccionada.id_paciente',$primero->getKey())
            ->where('actividades.data',fn($eventos)=>collect($eventos)->every(fn($e)=>(int)$e['subject_id']===$primero->getKey())));
        $this->assertNotSame($primero->getKey(),$segundo->getKey());
    }

    public function test_actividad_filtra_por_la_persona_responsable(): void
    {
        Role::firstOrCreate(['nombre'=>'paciente'],['descripcion'=>'Paciente','estado'=>'activo']);
        $admin=$this->usuario('administrador','Admin Auditor');
        $endocrino=$this->usuario('endocrinologo','Dra. Creadora');
        $this->actingAs($endocrino);
        $paciente=app(PacienteService::class)->crear($this->datosPaciente());
        $this->actingAs($admin);
        app(PacienteService::class)->actualizar($paciente,$this->datosPaciente(['telefono'=>'72222222']));

        $this->get(route('admin.auditoria.actividad',['responsable'=>$endocrino->getKey()]))
            ->assertOk()
            ->assertInertia(fn(Assert $page)=>$page
                ->where('filtros.responsable',(string)$endocrino->getKey())
                ->has('responsables',2)
                ->where('actividades.data',fn($eventos)=>collect($eventos)->isNotEmpty()
                    && collect($eventos)->every(fn($evento)=>(int)$evento['causer']['id']===$endocrino->getKey())));
    }

    public function test_actividad_historica_muestra_persona_relacionada_y_fecha_boliviana(): void
    {
        Role::firstOrCreate(['nombre'=>'paciente'],['descripcion'=>'Paciente','estado'=>'activo']);
        $admin=$this->usuario('administrador','Admin Auditor');
        $this->actingAs($admin);
        $paciente=app(PacienteService::class)->crear($this->datosPaciente());

        Activity::query()->create([
            'log_name'=>'pacientes',
            'description'=>'Se registró el expediente de la paciente.',
            'event'=>'crear_paciente',
            'subject_type'=>Paciente::class,
            'subject_id'=>$paciente->getKey(),
            'causer_type'=>null,
            'causer_id'=>null,
            'properties'=>collect(['attributes' => ['estado' => 'activo']]),
        ]);

        $this->get(route('admin.auditoria.actividad',['buscar'=>'Ana Prueba']))
            ->assertOk()
            ->assertInertia(fn(Assert $page)=>$page
                ->where('actividades.data.0.causer',null)
                ->where('actividades.data.0.persona_relacionada.name','Ana Prueba Auditoría')
                ->where('actividades.data.0.persona_relacionada.roles.0.nombre','paciente')
                ->where('actividades.data.0.evento_legible','Expediente registrado')
                ->where('actividades.data.0.created_at_bolivia',fn($fecha)=>is_string($fecha)&&str_ends_with($fecha,'-04:00')));
    }

    public function test_listado_conserva_responsables_persistidos_aunque_no_exista_evento_detallado(): void
    {
        Role::firstOrCreate(['nombre'=>'paciente'],['descripcion'=>'Paciente','estado'=>'activo']);
        $admin = $this->usuario('administrador', 'Admin Responsable');
        $cuentaPaciente = User::factory()->create(['email' => 'historial@example.test']);

        $this->actingAs($admin);
        $paciente = Paciente::query()->create([
            'user_id' => $cuentaPaciente->getKey(), 'nombres' => 'Elena', 'apellido_paterno' => 'Histórica',
            'ci' => '99887766', 'fecha_nacimiento' => '2000-01-01', 'sexo' => 'femenino', 'estado' => 'activo',
        ]);
        Activity::query()->where('subject_type', Paciente::class)->where('subject_id', $paciente->getKey())->delete();

        $paciente->update(['telefono' => '70000000']);
        Activity::query()->where('subject_type', Paciente::class)->where('subject_id', $paciente->getKey())->delete();

        $this->get(route('admin.auditoria.pacientes'))->assertOk()->assertInertia(fn(Assert $page) => $page
            ->where('pacientes.data.0.creado_por_user.name', 'Admin Responsable')
            ->where('pacientes.data.0.actualizado_por_user.name', 'Admin Responsable')
            ->where('pacientes.data.0.origen_registro', 'administrador'));
    }

    private function usuario(string $rol,string $nombre):User{$r=Role::firstOrCreate(['nombre'=>$rol],['descripcion'=>$rol,'estado'=>'activo']);$u=User::factory()->create(['name'=>$nombre,'estado'=>'activo','email_verified_at'=>now()]);UserRole::create(['user_id'=>$u->getKey(),'id_rol'=>$r->getKey(),'estado'=>'activo']);return $u;}
    private function datosPaciente(array $extra=[]):array{return array_merge(['nombres'=>'Ana','apellido_paterno'=>'Prueba','apellido_materno'=>'Auditoría','ci'=>'AUD-001','fecha_nacimiento'=>'2000-01-01','sexo'=>'femenino','telefono'=>'70000000','email'=>'ana.auditoria@example.test','password'=>'Password123!','estado'=>'activo'],$extra);}
}
