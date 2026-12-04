<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producto_venta', function (Blueprint $table) {

            $table->unsignedBigInteger('fkRegla')
                ->nullable()
                ->after('producto_id');

            $table->foreign('fkRegla')
                ->references('id')
                ->on('reglas_precios')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('producto_venta', function (Blueprint $table) {

            $table->dropForeign(['fkRegla']);
            $table->dropColumn('fkRegla');

        });
    }
};
