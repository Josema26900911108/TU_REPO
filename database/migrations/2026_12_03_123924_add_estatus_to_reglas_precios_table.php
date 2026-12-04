<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reglas_precios', function (Blueprint $table) {
            // 1 = Activa, 0 = Eliminada/Inactiva
            $table->boolean('estatus')->default(true)->after('requiere_confirmacion');
        });
    }

    public function down(): void
    {
        Schema::table('reglas_precios', function (Blueprint $table) {
            $table->dropColumn('estatus');
        });
    }
};
