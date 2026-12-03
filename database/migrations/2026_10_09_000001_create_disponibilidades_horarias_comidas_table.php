<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disponibilidades_horarias_comidas', function (Blueprint $table) {
            $table->bigIncrements('id_disponibilidad_horaria_comida');
            $table->foreignId('id_paciente')
                ->constrained('pacientes', 'id_paciente')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana');
            $table->string('tipo_comida', 30);
            $table->time('hora_desde');
            $table->time('hora_hasta');
            $table->string('observaciones', 255)->nullable();
            $table->foreignId('actualizado_por')->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('actualizado_por_rol', 30);
            $table->boolean('estado')->default(true);
            $table->timestamps();

            $table->unique(
                ['id_paciente', 'dia_semana', 'tipo_comida'],
                'disp_horaria_paciente_dia_tipo_unique'
            );
            $table->index(['id_paciente', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disponibilidades_horarias_comidas');
    }
};
