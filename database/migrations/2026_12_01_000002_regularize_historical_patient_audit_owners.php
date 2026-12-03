<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $administradorId = DB::table('users')
            ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
            ->join('roles', 'roles.id_rol', '=', 'user_roles.id_rol')
            ->where('roles.nombre', 'administrador')
            ->where('users.estado', 'activo')
            ->whereNull('user_roles.deleted_at')
            ->orderBy('users.id')
            ->value('users.id');

        if (! $administradorId) {
            return;
        }

        DB::table('pacientes')->where(function ($query): void {
            $query->whereNull('creado_por')->orWhereNull('actualizado_por');
        })->orderBy('id_paciente')->get(['id_paciente', 'creado_por', 'actualizado_por'])->each(function (object $paciente) use ($administradorId): void {
            DB::table('pacientes')->where('id_paciente', $paciente->id_paciente)->update([
                'creado_por' => $paciente->creado_por ?: $administradorId,
                'actualizado_por' => $paciente->actualizado_por ?: $administradorId,
            ]);

            DB::table('activity_log')->insert([
                'log_name' => 'pacientes',
                'description' => 'Expediente histórico verificado y regularizado por Administración.',
                'subject_type' => 'App\\Models\\Paciente',
                'subject_id' => $paciente->id_paciente,
                'event' => 'regularizacion_auditoria_historica',
                'causer_type' => 'App\\Models\\User',
                'causer_id' => $administradorId,
                'properties' => json_encode(['origen' => 'historico', 'motivo' => 'El autor original no estaba disponible en los registros previos.']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        DB::table('activity_log')->where('event', 'regularizacion_auditoria_historica')->delete();
    }
};
