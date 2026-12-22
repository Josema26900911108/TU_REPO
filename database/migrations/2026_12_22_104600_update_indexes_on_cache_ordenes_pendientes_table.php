<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cache_ordenes_pendientes')) {
            return;
        }

        // 1. Limpiar posibles duplicados previos conservando el registro más reciente por expediente
        DB::statement("
            DELETE c1 FROM cache_ordenes_pendientes c1
            INNER JOIN cache_ordenes_pendientes c2
            WHERE c1.id < c2.id
              AND c1.fkExpediente = c2.fkExpediente
              AND c1.fkTienda = c2.fkTienda
        ");

        $indices = collect(DB::select("SHOW INDEX FROM cache_ordenes_pendientes"))
            ->pluck('Key_name')
            ->unique()
            ->toArray();

        Schema::table('cache_ordenes_pendientes', function (Blueprint $table) use ($indices) {
            if (in_array('uk_orden_tienda', $indices)) {
                $table->dropUnique('uk_orden_tienda');
            }
            if (!in_array('idx_exp_tienda', $indices)) {
                $table->unique(['fkExpediente', 'fkTienda'], 'idx_exp_tienda');
            }
            if (!in_array('idx_orden8', $indices)) {
                $table->index('orden_8', 'idx_orden8');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('cache_ordenes_pendientes')) {
            return;
        }

        $indices = collect(DB::select("SHOW INDEX FROM cache_ordenes_pendientes"))
            ->pluck('Key_name')
            ->unique()
            ->toArray();

        Schema::table('cache_ordenes_pendientes', function (Blueprint $table) use ($indices) {
            if (in_array('idx_exp_tienda', $indices)) {
                $table->dropUnique('idx_exp_tienda');
            }
            if (in_array('idx_orden8', $indices)) {
                $table->dropIndex('idx_orden8');
            }
        });
    }
};
