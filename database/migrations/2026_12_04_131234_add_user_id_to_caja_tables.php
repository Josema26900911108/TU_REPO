<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Agrega user_id a 'arqueocaja' (para amarrar el turno abierto al cajero)
        if (Schema::hasTable('arqueocaja') && !Schema::hasColumn('arqueocaja', 'user_id')) {
            Schema::table('arqueocaja', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('fkCaja');
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }

        // 2. Agrega user_id opcional a 'cash_registers' (por si deseas asignar caja fija a un usuario)
        if (Schema::hasTable('cash_registers') && !Schema::hasColumn('cash_registers', 'user_id')) {
            Schema::table('cash_registers', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('fkTienda');
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('arqueocaja', 'user_id')) {
            Schema::table('arqueocaja', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            });
        }

        if (Schema::hasColumn('cash_registers', 'user_id')) {
            Schema::table('cash_registers', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            });
        }
    }
};
