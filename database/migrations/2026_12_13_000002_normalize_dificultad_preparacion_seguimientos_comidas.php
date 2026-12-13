<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /** Normaliza valores heredados al catálogo usado por el formulario actual. */
    public function up(): void
    {
        DB::table('seguimientos_comidas')
            ->where('dificultad_preparacion', 'baja')
            ->update(['dificultad_preparacion' => 'facil']);

        DB::table('seguimientos_comidas')
            ->where('dificultad_preparacion', 'alta')
            ->update(['dificultad_preparacion' => 'dificil']);
    }

    public function down(): void
    {
        // No se revierte: fácil/difícil también pueden haber sido registros válidos.
    }
};
