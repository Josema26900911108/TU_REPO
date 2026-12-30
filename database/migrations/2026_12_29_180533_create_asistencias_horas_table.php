<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('asistencias_horas')) {
            Schema::create('asistencias_horas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->date('fecha')->index();
                $table->dateTime('hora_entrada_real')->nullable();
                $table->dateTime('hora_salida_real')->nullable();
                $table->decimal('horas_ordinarias', 5, 2)->default(0);
                $table->decimal('horas_extras_15', 5, 2)->default(0); // 1.5x (jornada ordinaria extra)
                $table->decimal('horas_extras_20', 5, 2)->default(0); // 2.0x (asueto o día de descanso)
                $table->integer('minutos_tardanza')->default(0);
                $table->tinyInteger('aprobado_horas_extra')->default(0); // 1 = Supervisor aprobó pago de extras
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asistencias_horas');
    }
};
