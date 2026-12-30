<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_registers', function (Blueprint $table) {
            if (!Schema::hasColumn('cash_registers', 'fkCuentaContable')) {
                $table->unsignedBigInteger('fkCuentaContable')->nullable()->after('fkTienda');
                $table->foreign('fkCuentaContable')
                      ->references('id')
                      ->on('cuentas_contables')
                      ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('cash_registers', function (Blueprint $table) {
            if (Schema::hasColumn('cash_registers', 'fkCuentaContable')) {
                $table->dropForeign(['fkCuentaContable']);
                $table->dropColumn('fkCuentaContable');
            }
        });
    }
};
