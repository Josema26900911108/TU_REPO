<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Perfil salarial por empleado
        if (!Schema::hasTable('empleados_config_salarial')) {
            Schema::create('empleados_config_salarial', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->decimal('salario_base_mensual', 12, 2)->default(0);
                $table->decimal('bonificacion_incentivo', 10, 2)->default(250.00); // Decreto 78-89 Guatemala
                $table->tinyInteger('aplica_igss')->default(1); // 4.83% cuota laboral
                $table->string('tipo_pago', 20)->default('QUINCENAL'); // MENSUAL, QUINCENAL, SEMANAL
                $table->timestamps();
            });
        }

        // 2. Cabecera de Planilla
        if (!Schema::hasTable('planillas')) {
            Schema::create('planillas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->string('codigo_planilla', 40);
                $table->date('fecha_inicio');
                $table->date('fecha_fin');
                $table->decimal('total_devengado', 12, 2)->default(0);
                $table->decimal('total_deducciones', 12, 2)->default(0);
                $table->decimal('total_liquido', 12, 2)->default(0);
                $table->char('estatus', 1)->default('B'); // B = Borrador, C = Contabilizada/Pagada
                $table->unsignedBigInteger('fkFolio')->nullable()->index();
                $table->unsignedBigInteger('fkUsuario')->nullable();
                $table->timestamps();
            });
        }

        // 3. Detalle por Empleado
        if (!Schema::hasTable('planilla_detalles')) {
            Schema::create('planilla_detalles', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('planilla_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->decimal('dias_trabajados', 5, 2)->default(15);
                $table->decimal('salario_ordinario', 12, 2)->default(0);
                $table->decimal('monto_horas_extras', 12, 2)->default(0);
                $table->decimal('bonificacion_ley', 10, 2)->default(0);
                $table->decimal('otros_bonos', 12, 2)->default(0); // Comisiones / Productividad
                $table->decimal('descuento_igss', 12, 2)->default(0); // 4.83%
                $table->decimal('otros_descuentos', 12, 2)->default(0); // Vales / Anticipos
                $table->decimal('liquido_recibir', 12, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('planilla_detalles');
        Schema::dropIfExists('planillas');
        Schema::dropIfExists('empleados_config_salarial');
    }
};
