<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    Schema::table('rutas', function (Blueprint $table) {
        // Guarda 7, 15, 30 o el número exacto de días que el usuario elija
        $table->unsignedInteger('duracion_dias')->default(7)->after('tipo_ciclo');
        // Fecha ancla desde la cual empieza a correr el Día 1 del ciclo
        $table->date('fecha_inicio')->nullable()->after('duracion_dias');
    });
}

public function down(): void
{
    Schema::table('rutas', function (Blueprint $table) {
        $table->dropColumn(['duracion_dias', 'fecha_inicio']);
    });
}

};
