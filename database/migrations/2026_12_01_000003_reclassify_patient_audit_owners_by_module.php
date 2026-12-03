<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Corrige la regularización inicial: un expediente se atribuye al módulo
     * que tiene evidencia clínica real, no a un administrador de respaldo.
     */
    public function up(): void
    {
        $pacientesRegularizados = DB::table('activity_log')
            ->where('event', 'regularizacion_auditoria_historica')
            ->where('subject_type', 'App\\Models\\Paciente')
            ->pluck('subject_id')
            ->filter()
            ->unique()
            ->values();

        foreach ($pacientesRegularizados as $idPaciente) {
            $evidencias = $this->evidenciasProfesionales((int) $idPaciente);

            if ($evidencias->isEmpty()) {
                // No existe registro de una atención clínica o nutricional:
                // el expediente se conserva como administrativo, nunca histórico.
                DB::table('pacientes')->where('id_paciente', $idPaciente)->update([
                    'origen_registro' => 'administrador',
                ]);
                continue;
            }

            $creacion = $evidencias->sortBy('created_at')->first();
            $actualizacion = $evidencias->sortByDesc('updated_at')->first();

            DB::table('pacientes')->where('id_paciente', $idPaciente)->update([
                'creado_por' => $creacion['usuario_id'],
                'actualizado_por' => $actualizacion['usuario_id'],
                'origen_registro' => $creacion['rol'],
            ]);
        }

        // Este evento decía que el administrador era responsable, por eso se retira.
        DB::table('activity_log')->where('event', 'regularizacion_auditoria_historica')->delete();
    }

    /** @return Collection<int, array{usuario_id:int, rol:string, created_at:mixed, updated_at:mixed}> */
    private function evidenciasProfesionales(int $idPaciente): Collection
    {
        $evidencias = collect();

        foreach ($this->fuentesConProfesional() as [$tabla, $columnaUsuario, $rol]) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }

            DB::table($tabla)
                ->where('id_paciente', $idPaciente)
                ->whereNotNull($columnaUsuario)
                ->orderBy('created_at')
                ->get([$columnaUsuario . ' as usuario_id', 'created_at', 'updated_at'])
                ->each(function (object $registro) use ($rol, $evidencias): void {
                    if ($this->usuarioTieneRol((int) $registro->usuario_id, $rol)) {
                        $evidencias->push([
                            'usuario_id' => (int) $registro->usuario_id,
                            'rol' => $rol,
                            'created_at' => $registro->created_at,
                            'updated_at' => $registro->updated_at,
                        ]);
                    }
                });
        }

        if (Schema::hasTable('citas')) {
            DB::table('citas')->where('id_paciente', $idPaciente)->whereNotNull('id_profesional')
                ->orderBy('created_at')->get(['id_profesional', 'tipo_profesional', 'created_at', 'updated_at'])
                ->each(function (object $cita) use ($evidencias): void {
                    $rol = $this->rolDeCita((string) $cita->tipo_profesional);

                    if ($rol && $this->usuarioTieneRol((int) $cita->id_profesional, $rol)) {
                        $evidencias->push([
                            'usuario_id' => (int) $cita->id_profesional,
                            'rol' => $rol,
                            'created_at' => $cita->created_at,
                            'updated_at' => $cita->updated_at,
                        ]);
                    }
                });
        }

        return $evidencias;
    }

    /** @return array<int, array{0:string, 1:string, 2:string}> */
    private function fuentesConProfesional(): array
    {
        return [
            ['consultas_endocrinologicas', 'id_endocrinologo', 'endocrinologo'],
            ['resultados_perfil_androgenico', 'id_endocrinologo', 'endocrinologo'],
            ['resultados_perfil_gonadotropo', 'id_endocrinologo', 'endocrinologo'],
            ['resultados_diferenciales_endocrinos', 'id_endocrinologo', 'endocrinologo'],
            ['resultados_glucosa_insulina', 'id_endocrinologo', 'endocrinologo'],
            ['resultados_perfil_lipidico', 'id_endocrinologo', 'endocrinologo'],
            ['evaluaciones_ecograficas', 'id_endocrinologo', 'endocrinologo'],
            ['diagnosticos_pmos', 'id_endocrinologo', 'endocrinologo'],
            ['diagnosticos_resistencia_insulina', 'id_endocrinologo', 'endocrinologo'],
            ['consultas_nutricionales', 'id_nutricionista', 'nutricionista'],
            ['evaluaciones_nutricionales', 'id_nutricionista', 'nutricionista'],
            ['habitos_alimentarios', 'id_nutricionista', 'nutricionista'],
            ['preferencias_alimentarias', 'id_nutricionista', 'nutricionista'],
            ['restricciones_alimentarias', 'id_nutricionista', 'nutricionista'],
            ['objetivos_nutricionales', 'id_nutricionista', 'nutricionista'],
            ['requerimientos_nutricionales', 'id_nutricionista', 'nutricionista'],
            ['recomendaciones_nutricionales_expertas', 'id_nutricionista', 'nutricionista'],
            ['planes_alimentarios', 'id_nutricionista', 'nutricionista'],
            ['derivaciones_nutricionales', 'id_endocrinologo', 'endocrinologo'],
            ['derivaciones_nutricionales', 'id_nutricionista', 'nutricionista'],
        ];
    }

    private function usuarioTieneRol(int $idUsuario, string $rol): bool
    {
        return DB::table('user_roles')
            ->join('roles', 'roles.id_rol', '=', 'user_roles.id_rol')
            ->where('user_roles.user_id', $idUsuario)
            ->where('roles.nombre', $rol)
            ->exists();
    }

    private function rolDeCita(string $tipoProfesional): ?string
    {
        $tipo = mb_strtolower($tipoProfesional);

        return str_contains($tipo, 'nutric') ? 'nutricionista'
            : (str_contains($tipo, 'endocr') ? 'endocrinologo' : null);
    }

    public function down(): void
    {
        // No se revierte: volver a asignar administradores por defecto sería incorrecto.
    }
};
