<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Campos de destino del efectivo y trazabilidad en 'ArqueoCaja'
        Schema::table('ArqueoCaja', function (Blueprint $table) {
            if (!Schema::hasColumn('ArqueoCaja', 'destino_efectivo')) {
                $table->string('destino_efectivo', 30)->nullable()->default('REMANENTE_CAJA')->after('vales');
            }
            if (!Schema::hasColumn('ArqueoCaja', 'monto_enviado')) {
                $table->decimal('monto_enviado', 12, 2)->default(0.00)->after('destino_efectivo');
            }
            if (!Schema::hasColumn('ArqueoCaja', 'fkBanco')) {
                $table->unsignedBigInteger('fkBanco')->nullable()->after('monto_enviado');
            }
            if (!Schema::hasColumn('ArqueoCaja', 'fkPersonaValores')) {
                $table->unsignedBigInteger('fkPersonaValores')->nullable()->after('fkBanco');
            }
            if (!Schema::hasColumn('ArqueoCaja', 'numero_documento_cierre')) {
                $table->string('numero_documento_cierre', 80)->nullable()->after('fkPersonaValores');
            }
            if (!Schema::hasColumn('ArqueoCaja', 'fkFolioDiferencia')) {
                $table->unsignedBigInteger('fkFolioDiferencia')->nullable()->after('numero_documento_cierre');
            }
            if (!Schema::hasColumn('ArqueoCaja', 'fkFolioDestino')) {
                $table->unsignedBigInteger('fkFolioDestino')->nullable()->after('fkFolioDiferencia');
            }
        });

        // 2. Nueva tabla dedicada para múltiples fotografías de evidencia en Google Cloud Storage
        if (!Schema::hasTable('evidencia_fotografica_arqueo')) {
            Schema::create('evidencia_fotografica_arqueo', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->unsignedBigInteger('idArqueoCaja')->index();
                $table->string('numero_documento', 80)->nullable();
                $table->string('nombre_archivo', 150)->nullable();
                $table->text('fotografia'); // URL completa devuelta por Storage::disk('gcs_images')->url(...)
                $table->unsignedBigInteger('fkUsuario')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('evidencia_fotografica_arqueo');

        Schema::table('ArqueoCaja', function (Blueprint $table) {
            $cols = array_filter([
                'destino_efectivo',
                'monto_enviado',
                'fkBanco',
                'fkPersonaValores',
                'numero_documento_cierre',
                'fkFolioDiferencia',
                'fkFolioDestino'
            ], fn($c) => Schema::hasColumn('ArqueoCaja', $c));

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
