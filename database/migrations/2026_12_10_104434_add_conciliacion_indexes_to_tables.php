<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ordenes_trabajo') && !Schema::hasIndex('ordenes_trabajo', 'idx_ot_tienda_orden_sku')) {
            DB::statement('CREATE INDEX idx_ot_tienda_orden_sku ON ordenes_trabajo (fkTienda, Orden_Trabajo(8), Id_Servicio)');
        }

        if (Schema::hasTable('pagotecnico') && !Schema::hasIndex('pagotecnico', 'idx_pt_tienda_orden_sku')) {
            DB::statement('CREATE INDEX idx_pt_tienda_orden_sku ON pagotecnico (fkTienda, Orden(8), SKU)');
        }

    }

    public function down(): void
    {
        if (Schema::hasTable('ordenes_trabajo') && Schema::hasIndex('ordenes_trabajo', 'idx_ot_tienda_orden_sku')) {
            DB::statement('DROP INDEX idx_ot_tienda_orden_sku ON ordenes_trabajo');
        }

        if (Schema::hasTable('pagotecnico') && !Schema::hasIndex('pagotecnico', 'idx_pt_tienda_orden_sku')) {
            DB::statement('CREATE INDEX idx_pt_tienda_orden_sku ON pagotecnico (fkTienda, Orden(8), SKU)');
        }

    }
};
