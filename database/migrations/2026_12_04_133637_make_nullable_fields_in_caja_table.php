<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    \Illuminate\Support\Facades\DB::statement('ALTER TABLE caja MODIFY idVenta INT(11) NULL DEFAULT 0');
    \Illuminate\Support\Facades\DB::statement('ALTER TABLE caja MODIFY idCompra INT(11) NULL DEFAULT 0');
    \Illuminate\Support\Facades\DB::statement('ALTER TABLE caja MODIFY idArqueoCaja INT(11) NULL DEFAULT 0');
    \Illuminate\Support\Facades\DB::statement('ALTER TABLE caja MODIFY idCaja INT(11) NULL DEFAULT 0');
    \Illuminate\Support\Facades\DB::statement('ALTER TABLE caja MODIFY EstatusArqueo CHAR(1) NULL');
    \Illuminate\Support\Facades\DB::statement('ALTER TABLE caja MODIFY fkBanco BIGINT(20) UNSIGNED NULL DEFAULT 0');
    \Illuminate\Support\Facades\DB::statement('ALTER TABLE caja MODIFY fkOtro BIGINT(20) UNSIGNED NULL DEFAULT 0');
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('caja', function (Blueprint $table) {
            //
        });
    }
};
