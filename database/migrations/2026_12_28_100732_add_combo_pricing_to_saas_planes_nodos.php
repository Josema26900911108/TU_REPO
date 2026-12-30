<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('saas_planes_nodos')) {
            Schema::create('saas_planes_nodos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('codigo', 40)->nullable();
                $table->string('nombre', 150);
                $table->text('descripcion')->nullable();
                $table->decimal('precio_usd', 10, 2)->default(0.00);
                $table->decimal('precio_combo_usd', 10, 2)->nullable();
                $table->unsignedTinyInteger('min_items_combo')->default(2);
                $table->boolean('es_obligatorio')->default(false);
                $table->boolean('permite_cantidad')->default(false);
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->foreign('parent_id')->references('id')->on('saas_planes_nodos')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('tienda_suscripcion_items')) {
            Schema::create('tienda_suscripcion_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda');
                $table->unsignedBigInteger('nodo_id');
                $table->unsignedInteger('cantidad')->default(1);
                $table->decimal('precio_unitario_usd', 10, 2);
                $table->decimal('subtotal_usd', 10, 2);
                $table->timestamps();

                $table->unique(['fkTienda', 'nodo_id'], 'uk_tienda_nodo_saas');
            });
        }

        Schema::table('tienda', function (Blueprint $table) {
            if (!Schema::hasColumn('tienda', 'tarifa_mensual_usd')) {
                $table->decimal('tarifa_mensual_usd', 10, 2)->default(0.00)->after('tarifa_mensual');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tienda_suscripcion_items');
        Schema::dropIfExists('saas_planes_nodos');
        Schema::table('tienda', function (Blueprint $table) {
            if (Schema::hasColumn('tienda', 'tarifa_mensual_usd')) {
                $table->dropColumn('tarifa_mensual_usd');
            }
        });
    }
};
