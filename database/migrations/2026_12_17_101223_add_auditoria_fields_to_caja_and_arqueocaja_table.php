<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('caja', function (Blueprint $table) {
            if (!Schema::hasColumn('caja', 'fkFolio')) {
                $table->unsignedBigInteger('fkFolio')->nullable()->after('idCompra')->index();
            }
        });

        Schema::table('arqueocaja', function (Blueprint $table) {
            if (!Schema::hasColumn('arqueocaja', 'desglose_denominaciones')) {
                $table->longText('desglose_denominaciones')->nullable()->after('vales');
            }
            if (!Schema::hasColumn('arqueocaja', 'fkFolioDiferencia')) {
                $table->unsignedBigInteger('fkFolioDiferencia')->nullable()->after('desglose_denominaciones');
            }
        });
    }

    public function down(): void
    {
        Schema::table('caja', function (Blueprint $table) {
            if (Schema::hasColumn('caja', 'fkFolio')) {
                $table->dropColumn('fkFolio');
            }
        });

        Schema::table('arqueocaja', function (Blueprint $table) {
            $cols = array_filter(['desglose_denominaciones', 'fkFolioDiferencia'], fn($c) => Schema::hasColumn('arqueocaja', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
