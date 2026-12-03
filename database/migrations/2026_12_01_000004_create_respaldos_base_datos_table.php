<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respaldos_base_datos', function (Blueprint $table) {
            $table->id('id_respaldo');
            $table->string('archivo')->nullable();
            $table->string('ruta')->nullable();
            $table->string('tipo', 20); // automatico | manual
            $table->string('estado', 20); // exitoso | error
            $table->unsignedBigInteger('tamano_bytes')->nullable();
            $table->text('detalle_error')->nullable();
            $table->foreignId('generado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ejecutado_en');
            $table->timestamps();
            $table->index(['tipo', 'estado', 'ejecutado_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respaldos_base_datos');
    }
};
