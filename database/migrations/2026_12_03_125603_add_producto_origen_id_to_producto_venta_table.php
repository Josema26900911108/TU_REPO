<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('producto_venta', function (Blueprint $table) {
            $table->unsignedBigInteger('producto_origen_id')
                  ->nullable()
                  ->after('producto_id')
                  ->comment('ID del producto que activó la bonificación');

            // Opcional: si deseas llave foránea con productos
            $table->foreign('producto_origen_id')
                  ->references('id')
                  ->on('productos')
                  ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('producto_venta', function (Blueprint $table) {
            $table->dropForeign(['producto_origen_id']);
            $table->dropColumn('producto_origen_id');
        });
    }
};
