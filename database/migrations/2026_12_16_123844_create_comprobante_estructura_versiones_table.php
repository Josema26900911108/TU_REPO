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
    Schema::create('comprobante_estructura_versiones', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('fkComprobante')->index();
        $table->unsignedInteger('numero_version'); // 1, 2, 3...
        $table->unsignedBigInteger('fkUsuario')->nullable();
        $table->string('motivo_cambio', 255)->nullable();
        $table->json('snapshot_estructura'); // Foto exacta (JSON) de cómo estaban todas las líneas en ese momento
        $table->timestamp('vigente_desde');  // Día, hora y segundo exacto en que inició
        $table->timestamp('vigente_hasta')->nullable(); // Día, hora y segundo exacto en que terminó (NULL = vigente hoy)
        $table->string('ip_origen', 45)->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('comprobante_estructura_versiones');
    }
};
