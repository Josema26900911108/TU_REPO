<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Nivel de inteligencia empresarial en la tabla tienda (1=Emprendedor, 2=PyME, 3=Empresa, 4=Corporativo)
        if (Schema::hasTable('tienda') && !Schema::hasColumn('tienda', 'nivel_inteligencia')) {
            Schema::table('tienda', function (Blueprint $table) {
                $table->unsignedTinyInteger('nivel_inteligencia')
                    ->default(1)
                    ->comment('1: Emprendedor, 2: PyME, 3: Empresa, 4: Corporativo');
            });

            // Activar Nivel 4 en tiendas existentes de prueba para demostración completa
            DB::table('tienda')->update(['nivel_inteligencia' => 4]);
        }

        // 2. Nodos del Árbol Financiero (10 nodos maestros por tienda + sub-nodos opcionales del contador)
        if (!Schema::hasTable('salud_arbol_nodos')) {
            Schema::create('salud_arbol_nodos', function (Blueprint $table) {
                $table->id();
                $table->integer('fkTienda')->index();
                $table->unsignedBigInteger('parent_id')->nullable()->index();
                $table->string('codigo', 40)->index();
                $table->string('nombre', 120);
                $table->enum('naturaleza', ['DEUDORA', 'ACREEDORA']);
                $table->enum('tipo_saldo', ['ACUMULADO', 'PERIODO'])->default('PERIODO');
                $table->boolean('es_sistema')->default(true);
                $table->unsignedSmallInteger('orden')->default(1);
                $table->timestamps();

                $table->foreign('parent_id')
                    ->references('id')
                    ->on('salud_arbol_nodos')
                    ->onDelete('cascade');
            });
        }

        // 3. Tabla puente blindada (evita doble conteo y permite signo invertido en contra-cuentas)
        if (!Schema::hasTable('salud_arbol_cuentas')) {
            Schema::create('salud_arbol_cuentas', function (Blueprint $table) {
                $table->id();
                $table->integer('fkTienda')->index();
                $table->unsignedBigInteger('fkNodoSalud')->index();
                $table->integer('fkCuentaContable')->index();
                $table->tinyInteger('signo')->default(1)->comment('1: Suma normal, -1: Contra-cuenta resta');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                // Candado: una misma cuenta contable no puede clasificarse dos veces en la misma tienda
                $table->unique(['fkTienda', 'fkCuentaContable'], 'uk_salud_tienda_cuenta');

                $table->foreign('fkNodoSalud')
                    ->references('id')
                    ->on('salud_arbol_nodos')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('salud_arbol_cuentas');
        Schema::dropIfExists('salud_arbol_nodos');

        if (Schema::hasTable('tienda') && Schema::hasColumn('tienda', 'nivel_inteligencia')) {
            Schema::table('tienda', function (Blueprint $table) {
                $table->dropColumn('nivel_inteligencia');
            });
        }
    }
};
