<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movimientomateriales', function (Blueprint $table) {
            $table->index(['fkTienda', 'SKU'], 'idx_mm_tienda_sku');
            $table->index(['fkTienda', 'fkExpediente'], 'idx_mm_tienda_exp');
        });

        Schema::table('pagotecnico', function (Blueprint $table) {
            $table->index(['fkTienda', 'Orden'], 'idx_pt_tienda_orden');
        });

        Schema::table('treematerialescategoria', function (Blueprint $table) {
            $table->index(['fkTienda', 'SKU'], 'idx_tmc_tienda_sku');
        });
    }

    public function down(): void
    {
        Schema::table('movimientomateriales', function (Blueprint $table) {
            $table->dropIndex('idx_mm_tienda_sku');
            $table->dropIndex('idx_mm_tienda_exp');
        });

        Schema::table('pagotecnico', function (Blueprint $table) {
            $table->dropIndex('idx_pt_tienda_orden');
        });

        Schema::table('treematerialescategoria', function (Blueprint $table) {
            $table->dropIndex('idx_tmc_tienda_sku');
        });
    }
};
