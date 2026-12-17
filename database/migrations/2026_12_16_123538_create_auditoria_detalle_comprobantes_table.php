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
    Schema::create('auditoria_detalle_comprobantes', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('fkDetalleComprobante')->index();
        $table->unsignedBigInteger('fkComprobante')->index();
        $table->unsignedBigInteger('fkUsuario')->nullable();
        $table->string('campo_modificado', 50)->default('tipo_arqueo');
        $table->string('valor_anterior', 50)->nullable();
        $table->string('valor_nuevo', 50)->nullable();
        $table->boolean('tenia_movimientos')->default(false);
        $table->string('ip_origen', 45)->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('auditoria_detalle_comprobantes');
    }
};
