<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('seguimientos_comidas', function (Blueprint $table) {
            $table->json('ingredientes_no_conseguidos')->nullable()->after('consiguio_ingredientes');
        });
    }

    public function down(): void
    {
        Schema::table('seguimientos_comidas', function (Blueprint $table) {
            $table->dropColumn('ingredientes_no_conseguidos');
        });
    }
};
