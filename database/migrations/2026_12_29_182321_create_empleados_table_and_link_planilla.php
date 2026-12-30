<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabla maestra de Empleados (vinculada a personas, opcionalmente a users y tecnico)
        if (!Schema::hasTable('empleados')) {
            Schema::create('empleados', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->unsignedBigInteger('fkpersona')->index(); // Relación con tabla personas
                $table->unsignedBigInteger('fkuser')->nullable()->index(); // Opcional: usuario de sistema
                $table->unsignedBigInteger('fktecnico')->nullable()->index(); // Opcional: si es técnico
                $table->string('codigo_empleado', 30)->nullable();
                $table->string('puesto', 80)->nullable();
                $table->date('fecha_ingreso')->nullable();
                $table->string('numero_afiliacion_igss', 30)->nullable();
                $table->decimal('salario_base_mensual', 12, 2)->default(0);
                $table->decimal('bonificacion_incentivo', 10, 2)->default(250.00);
                $table->tinyInteger('aplica_igss')->default(1);
                $table->string('tipo_pago', 20)->default('QUINCENAL'); // MENSUAL, QUINCENAL, SEMANAL
                $table->decimal('dias_vacaciones_acumulados', 6, 2)->default(15.00);
                $table->tinyInteger('estado')->default(1); // 1 = Activo, 0 = Baja
                $table->timestamps();
            });
        }

        // 2. Bandera en tabla tecnico para indicar si ingresa a planilla
        if (Schema::hasTable('tecnico') && !Schema::hasColumn('tecnico', 'en_planilla')) {
            Schema::table('tecnico', function (Blueprint $table) {
                $table->tinyInteger('en_planilla')->default(0)->after('fkpersona');
            });
        }

        // 3. Vincular empleado_id en horarios, asistencias, vacaciones y planilla_detalles
        $tablasVincular = ['asignacion_horarios', 'asistencias_horas', 'vacaciones_solicitudes', 'planilla_detalles'];
        foreach ($tablasVincular as $tabla) {
            if (Schema::hasTable($tabla) && !Schema::hasColumn($tabla, 'empleado_id')) {
                Schema::table($tabla, function (Blueprint $table) {
                    $table->unsignedBigInteger('empleado_id')->nullable()->index()->after('id');
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('empleados');
    }
};
