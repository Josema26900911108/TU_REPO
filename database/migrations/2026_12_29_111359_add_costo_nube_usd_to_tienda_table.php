<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tienda', function (Blueprint $table) {
            if (!Schema::hasColumn('tienda', 'costo_nube_usd')) {
                $table->decimal('costo_nube_usd', 10, 2)->default(0.00)->after('tarifa_mensual_usd');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tienda', function (Blueprint $table) {
            $table->dropColumn('costo_nube_usd');
        });
    }
};
