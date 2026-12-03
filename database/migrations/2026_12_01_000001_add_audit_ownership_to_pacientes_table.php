<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            $table->foreignId('creado_por')->nullable()->after('user_id')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('actualizado_por')->nullable()->after('creado_por')
                ->constrained('users')->nullOnDelete();
            $table->string('origen_registro', 30)->default('sistema')->after('actualizado_por')->index();
        });

        // Recupera responsables cuando el historial anterior los conserva. Los que no
        // tengan actor quedan correctamente identificados como históricos, sin inventar
        // una persona responsable.
        DB::table('pacientes')->orderBy('id_paciente')->get()->each(function (object $paciente): void {
            $eventos = DB::table('activity_log')
                ->where('log_name', 'pacientes')
                ->where('subject_type', 'App\\Models\\Paciente')
                ->where('subject_id', $paciente->id_paciente)
                ->whereNotNull('causer_id')
                ->orderBy('id')
                ->get(['event', 'causer_id']);

            $creacion = $eventos->first(fn (object $evento) => in_array($evento->event, ['created', 'crear_paciente'], true))
                ?? $eventos->first();
            $actualizacion = $eventos->last();

            DB::table('pacientes')->where('id_paciente', $paciente->id_paciente)->update([
                'creado_por' => $creacion?->causer_id,
                'actualizado_por' => $actualizacion?->causer_id ?? $creacion?->causer_id,
                'origen_registro' => $creacion ? $this->origenDelUsuario((int) $creacion->causer_id) : 'historico',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('pacientes', function (Blueprint $table) {
            $table->dropForeign(['creado_por']);
            $table->dropForeign(['actualizado_por']);
            $table->dropIndex(['origen_registro']);
            $table->dropColumn(['creado_por', 'actualizado_por', 'origen_registro']);
        });
    }

    private function origenDelUsuario(int $userId): string
    {
        $rol = DB::table('user_roles')
            ->join('roles', 'roles.id_rol', '=', 'user_roles.id_rol')
            ->where('user_roles.user_id', $userId)
            ->whereNull('user_roles.deleted_at')
            ->whereIn('roles.nombre', ['nutricionista', 'endocrinologo', 'administrador', 'paciente'])
            ->value('roles.nombre');

        return $rol ?: 'sistema';
    }
};
