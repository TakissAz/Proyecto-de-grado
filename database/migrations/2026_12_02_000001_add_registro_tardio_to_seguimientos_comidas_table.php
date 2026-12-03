<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('seguimientos_comidas', function (Blueprint $table) {
            $table->boolean('registro_tardio')->default(false)->after('fecha_seguimiento');
        });
    }

    public function down(): void
    {
        Schema::table('seguimientos_comidas', function (Blueprint $table) {
            $table->dropColumn('registro_tardio');
        });
    }
};
