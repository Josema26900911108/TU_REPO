<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('horarios_turnos')) {
            Schema::create('horarios_turnos', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->string('nombre', 80); // Ej: Turno Mañana, Turno Tarde, Jornada Completa
                $table->time('hora_entrada');
                $table->time('hora_salida');
                $table->integer('minutos_tolerancia')->default(10);
                $table->decimal('horas_jornada_normal', 5, 2)->default(8.00);
                $table->tinyInteger('cruza_medianoche')->default(0); // 1 si entra 22:00 y sale 06:00
                $table->tinyInteger('estado')->default(1);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('horarios_turnos');
    }
};
