<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('suscripcion_tramos_uso')) {
            Schema::create('suscripcion_tramos_uso', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('suscripcion_id')->index();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->unsignedBigInteger('plan_id')->index();
                $table->string('nombre_plan', 100);
                $table->decimal('precio_mensual_plan', 12, 2);
                $table->decimal('tarifa_diaria', 12, 4); // precio_mensual_plan / dias_ciclo
                $table->date('fecha_desde');
                $table->date('fecha_hasta');
                $table->integer('dias_consumidos')->default(0);
                $table->decimal('subtotal_tramo', 12, 2)->default(0);
                $table->char('estatus', 1)->default('A'); // A = Activo en curso, C = Cerrado por cambio de plan, F = Facturado
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('suscripcion_tramos_uso');
    }
};
