<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Árbol Jerárquico Presupuestario por Año y Tienda
        Schema::create('presupuesto_nodos', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('anio_presupuesto'); // Ej: 2026, 2027
            $table->string('codigo', 50)->nullable();
            $table->string('nombre', 255);
            $table->enum('naturaleza_financiera', [
                'INGRESO',
                'COSTO_VARIABLE',
                'GASTO_FIJO',
                'INVERSION'
            ])->default('GASTO_FIJO');
            $table->unsignedBigInteger('padre_id')->nullable();
            $table->integer('lft')->default(0);
            $table->integer('rgt')->default(0);
            $table->integer('depth')->default(0);
            $table->boolean('estado')->default(true);
            $table->unsignedBigInteger('fkTienda');
            $table->timestamps();

            $table->index(['fkTienda', 'anio_presupuesto', 'padre_id'], 'idx_pres_nodo_tienda_anio_padre');
            $table->index(['fkTienda', 'anio_presupuesto', 'lft', 'rgt'], 'idx_pres_nodo_nested');
        });

        // 2. Tabla Puente: Asociación de Cuentas Contables a cualquier Nodo Hoja
        Schema::create('presupuesto_nodo_cuentas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fkNodoPresupuesto');
            $table->unsignedBigInteger('fkCuentaContable');
            $table->unsignedBigInteger('fkTienda');
            $table->timestamps();

            $table->unique(['fkNodoPresupuesto', 'fkCuentaContable'], 'uk_nodo_cuenta_contable');
            $table->index(['fkTienda', 'fkCuentaContable'], 'idx_pres_puente_cuenta');
        });

        // 3. Techos Presupuestados por Año y Mes para cada Nodo Hoja
        Schema::create('presupuesto_asignaciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fkNodoPresupuesto');
            $table->unsignedSmallInteger('anio');
            $table->unsignedTinyInteger('mes'); // 1 a 12
            $table->decimal('monto_aprobado', 14, 2)->default(0.00);
            $table->decimal('monto_modificado', 14, 2)->default(0.00);
            $table->decimal('monto_comprometido', 14, 2)->default(0.00);
            $table->char('estatus', 1)->default('A'); // A = Abierto, C = Cerrado
            $table->unsignedBigInteger('fkTienda');
            $table->unsignedBigInteger('fkUsuario');
            $table->timestamps();

            $table->unique(['fkNodoPresupuesto', 'anio', 'mes'], 'uk_nodo_anio_mes');
            $table->index(['fkTienda', 'anio', 'mes'], 'idx_pres_asig_periodo');
        });

        // 4. Bitácora Auditable de Modificaciones, Traslados y Compromisos
        Schema::create('presupuesto_movimientos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fkTienda');
            $table->unsignedSmallInteger('anio');
            $table->unsignedTinyInteger('mes');
            $table->enum('tipo_movimiento', [
                'ASIGNACION_INICIAL',
                'AMPLIACION',
                'REDUCCION',
                'TRASLADO_ENTRADA',
                'TRASLADO_SALIDA',
                'COMPROMISO',
                'LIBERACION_COMPROMISO'
            ]);
            $table->unsignedBigInteger('fkNodoOrigen')->nullable();
            $table->unsignedBigInteger('fkNodoDestino');
            $table->decimal('monto', 14, 2);
            $table->string('referencia', 255)->nullable();
            $table->text('justificacion')->nullable();
            $table->unsignedBigInteger('fkUsuario');
            $table->timestamps();

            $table->index(['fkTienda', 'anio', 'mes'], 'idx_pres_mov_periodo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presupuesto_movimientos');
        Schema::dropIfExists('presupuesto_asignaciones');
        Schema::dropIfExists('presupuesto_nodo_cuentas');
        Schema::dropIfExists('presupuesto_nodos');
    }
};
