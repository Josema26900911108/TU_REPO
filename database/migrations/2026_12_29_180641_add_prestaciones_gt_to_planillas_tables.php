<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Datos laborales completos del empleado
        Schema::table('empleados_config_salarial', function (Blueprint $table) {
            if (!Schema::hasColumn('empleados_config_salarial', 'fecha_ingreso')) {
                $table->date('fecha_ingreso')->nullable()->after('user_id');
                $table->string('numero_afiliacion_igss', 30)->nullable()->after('fecha_ingreso');
                $table->string('puesto', 80)->nullable()->after('numero_afiliacion_igss');
                $table->decimal('dias_vacaciones_acumulados', 6, 2)->default(0)->after('tipo_pago');
            }
        });

        // 2. Totales patronales y provisiones en cabecera de planilla
        Schema::table('planillas', function (Blueprint $table) {
            if (!Schema::hasColumn('planillas', 'tipo_planilla')) {
                // ORDINARIA, BONO_14 (Julio), AGUINALDO (Diciembre), LIQUIDACION
                $table->string('tipo_planilla', 25)->default('ORDINARIA')->after('codigo_planilla');
                $table->decimal('total_igss_laboral', 12, 2)->default(0)->after('total_devengado');
                $table->decimal('total_cuota_patronal', 12, 2)->default(0)->after('total_igss_laboral'); // 12.67%
                $table->decimal('total_provisiones', 12, 2)->default(0)->after('total_cuota_patronal');
            }
        });

        // 3. Desglose legal completo por empleado en planilla_detalles
        Schema::table('planilla_detalles', function (Blueprint $table) {
            if (!Schema::hasColumn('planilla_detalles', 'monto_vacaciones')) {
                // Ingresos adicionales
                $table->decimal('dias_vacaciones_gozados', 5, 2)->default(0)->after('dias_trabajados');
                $table->decimal('monto_vacaciones', 12, 2)->default(0)->after('monto_horas_extras');
                $table->decimal('monto_aguinaldo', 12, 2)->default(0)->after('otros_bonos'); // 8.33% anual (Decreto 76-78)
                $table->decimal('monto_bono14', 12, 2)->default(0)->after('monto_aguinaldo'); // 8.33% anual (Decreto 42-92)
                $table->decimal('monto_indemnizacion', 12, 2)->default(0)->after('monto_bono14'); // En liquidaciones

                // Deducciones laborales
                $table->decimal('descuento_isr', 12, 2)->default(0)->after('descuento_igss'); // Retención ISR asalariados

                // Cargas Patronales (12.67% total en Guatemala)
                $table->decimal('igss_patronal', 12, 2)->default(0)->after('liquido_recibir'); // 10.67%
                $table->decimal('irtra_patronal', 12, 2)->default(0)->after('igss_patronal'); // 1.00%
                $table->decimal('intecap_patronal', 12, 2)->default(0)->after('irtra_patronal'); // 1.00%

                // Provisiones Mensuales Contables (Pasivo Laboral)
                $table->decimal('provision_aguinaldo', 12, 2)->default(0)->after('intecap_patronal'); // 8.3333%
                $table->decimal('provision_bono14', 12, 2)->default(0)->after('provision_aguinaldo'); // 8.3333%
                $table->decimal('provision_vacaciones', 12, 2)->default(0)->after('provision_bono14'); // 4.1667% (15/360)
                $table->decimal('provision_indemnizacion', 12, 2)->default(0)->after('provision_vacaciones'); // 8.3333% (o 9.72% con 1/12)
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacaciones_solicitudes');
    }
};
