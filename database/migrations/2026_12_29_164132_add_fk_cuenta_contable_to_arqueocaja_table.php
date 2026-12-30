<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tabla = Schema::hasTable('ArqueoCaja') ? 'ArqueoCaja' : 'arqueocaja';

        Schema::table($tabla, function (Blueprint $table) use ($tabla) {
            if (!Schema::hasColumn($tabla, 'fkCuentaContable')) {
                $table->unsignedBigInteger('fkCuentaContable')->nullable()->after('fkCaja');
            }
        });
    }

    public function down(): void
    {
        $tabla = Schema::hasTable('ArqueoCaja') ? 'ArqueoCaja' : 'arqueocaja';

        Schema::table($tabla, function (Blueprint $table) use ($tabla) {
            if (Schema::hasColumn($tabla, 'fkCuentaContable')) {
                $table->dropColumn('fkCuentaContable');
            }
        });
    }
};
