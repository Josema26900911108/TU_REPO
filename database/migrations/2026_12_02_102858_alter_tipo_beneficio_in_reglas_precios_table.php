<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Convierte tipo_beneficio a VARCHAR(50) para aceptar 'eleccion_libre' y futuros tipos
        DB::statement("ALTER TABLE reglas_precios MODIFY COLUMN tipo_beneficio VARCHAR(50) NOT NULL");

        // Asegura que producto_bonificacion_id exista (por si aún no se había agregado)
        if (!Schema::hasColumn('reglas_precios', 'producto_bonificacion_id')) {
            Schema::table('reglas_precios', function (Blueprint $table) {
                $table->unsignedBigInteger('producto_bonificacion_id')->nullable()->after('valor_beneficio');
                $table->foreign('producto_bonificacion_id')
                      ->references('id')
                      ->on('productos')
                      ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('reglas_precios', 'producto_bonificacion_id')) {
            Schema::table('reglas_precios', function (Blueprint $table) {
                $table->dropForeign(['producto_bonificacion_id']);
                $table->dropColumn('producto_bonificacion_id');
            });
        }

        DB::statement("ALTER TABLE reglas_precios MODIFY COLUMN tipo_beneficio ENUM('precio_fijo', 'porcentaje', 'unidad_gratis') NOT NULL");
    }
};
