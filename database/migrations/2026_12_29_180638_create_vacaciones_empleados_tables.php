<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vacaciones_solicitudes')) {
            Schema::create('vacaciones_solicitudes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->date('fecha_inicio');
                $table->date('fecha_fin');
                $table->decimal('dias_habiles', 5, 2); // Ej. 15.00 días por año cumplido
                $table->decimal('monto_pagado', 12, 2)->default(0); // Promedio ordinario + extra último año
                $table->char('estatus', 1)->default('P'); // P = Pendiente, A = Aprobada, G = Gozada/Pagada, R = Rechazada
                $table->unsignedBigInteger('aprobado_por')->nullable();
                $table->string('observacion', 200)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('vacaciones_solicitudes');
    }
};
