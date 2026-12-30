<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('asignacion_horarios')) {
            Schema::create('asignacion_horarios', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->date('fecha')->index();
                $table->unsignedBigInteger('fkHorarioTurno')->nullable()->index();
                $table->tinyInteger('es_descanso')->default(0); // 1 = Día libre / asueto
                $table->string('observacion', 150)->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'fkTienda', 'fecha'], 'uniq_user_tienda_fecha');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('asignacion_horarios');
    }
};
