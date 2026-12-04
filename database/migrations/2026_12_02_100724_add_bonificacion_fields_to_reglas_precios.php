<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up(): void
{
    Schema::table('reglas_precios', function (Blueprint $table) {
        $table->unsignedBigInteger('producto_bonificacion_id')->nullable()->after('valor_beneficio');
        $table->foreign('producto_bonificacion_id')->references('id')->on('productos')->nullOnDelete();
    });
}

public function down(): void
{
    Schema::table('reglas_precios', function (Blueprint $table) {
        $table->dropForeign(['producto_bonificacion_id']);
        $table->dropColumn('producto_bonificacion_id');
    });
}

};
