<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('suscripcion_facturas')) {
            Schema::create('suscripcion_facturas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('suscripcion_id')->index();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->string('numero_documento', 50);
                $table->date('periodo_inicio');
                $table->date('periodo_fin');
                $table->decimal('monto_plan_anterior', 12, 2)->default(0);
                $table->decimal('monto_plan_nuevo', 12, 2)->default(0);
                $table->decimal('credito_pagado_previo', 12, 2)->default(0);
                $table->decimal('descuento_usd', 12, 2)->default(0);
                $table->decimal('total_a_pagar', 12, 2)->default(0);
                $table->string('tipo_cobro', 25)->default('PRORRATEO_CAMBIO'); // RENOVACION, PRORRATEO_CAMBIO, CIERRE_CICLO
                $table->char('estatus', 1)->default('P'); // P = Pendiente de pago, G = Pagada, A = Anulada
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('suscripcion_facturas');
    }
};
