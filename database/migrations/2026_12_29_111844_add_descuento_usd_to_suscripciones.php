<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tienda', function (Blueprint $table) {
            if (!Schema::hasColumn('tienda', 'descuento_usd')) {
                $table->decimal('descuento_usd', 10, 2)->default(0.00)->after('costo_nube_usd');
            }
        });

        Schema::table('suscripciones_pagos', function (Blueprint $table) {
            if (!Schema::hasColumn('suscripciones_pagos', 'descuento_usd')) {
                $table->decimal('descuento_usd', 10, 2)->default(0.00)->after('monto_cobrado');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tienda', function (Blueprint $table) {
            $table->dropColumn('descuento_usd');
        });
        Schema::table('suscripciones_pagos', function (Blueprint $table) {
            $table->dropColumn('descuento_usd');
        });
    }
};
