<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('bancos')) {
            Schema::create('bancos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->string('nombre', 100); // Ej: Banrural, Banco Industrial, G&T Continental
                $table->string('numero_cuenta', 60); // Ej: 3-045-12345-6
                $table->string('tipo_cuenta', 30)->default('MONETARIA'); // MONETARIA, AHORRO
                $table->string('moneda', 10)->default('GTQ'); // GTQ, USD
                $table->unsignedBigInteger('fkCuentaContable')->nullable(); // Enlace directo al Plan de Cuentas
                $table->tinyInteger('estado')->default(1); // 1 = Activo, 0 = Inactivo
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bancos');
    }
};
