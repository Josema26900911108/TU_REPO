<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tienda', function (Blueprint $table) {
            if (!Schema::hasColumn('tienda', 'tarifa_mensual')) {
                $table->decimal('tarifa_mensual', 10, 2)->default(0.00)->after('nivel_inteligencia');
            }
            if (!Schema::hasColumn('tienda', 'licencia_valida_hasta')) {
                $table->date('licencia_valida_hasta')->nullable()->after('tarifa_mensual');
            }
        });

        Schema::create('suscripciones_pagos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fkTienda');
            $table->unsignedSmallInteger('anio');
            $table->unsignedTinyInteger('mes');
            $table->decimal('monto_cobrado', 10, 2);
            $table->date('fecha_inicio_conteo'); // Día en que el Admin envía monto (Estatus = I)
            $table->date('fecha_limite_pago');   // +7 días desde inicio de conteo
            $table->date('periodo_inicio');      // Día 1 del mes
            $table->date('periodo_fin');         // Último día del mes
            $table->string('pdf_cobro_path')->nullable();
            $table->string('referencia_boleta', 100)->nullable();
            $table->string('comprobante_path')->nullable();
            $table->enum('estatus', ['PENDIENTE', 'EN_REVISION', 'APROBADO', 'RECHAZADO'])->default('PENDIENTE');
            $table->text('observacion_admin')->nullable();
            $table->unsignedBigInteger('validado_por')->nullable();
            $table->timestamp('validado_el')->nullable();
            $table->timestamps();

            $table->unique(['fkTienda', 'anio', 'mes'], 'uk_suscripcion_tienda_periodo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suscripciones_pagos');
        Schema::table('tienda', function (Blueprint $table) {
            $table->dropColumn(['tarifa_mensual', 'licencia_valida_hasta']);
        });
    }
};
