<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('liquidacion_tecnicos')) {
            return;
        }

        Schema::create('liquidacion_tecnicos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo_liquidacion', 50)->unique();
            $table->unsignedBigInteger('fkTienda');
            $table->unsignedBigInteger('fkTecnico');
            $table->unsignedBigInteger('fkUsuarioGenera');
            $table->unsignedBigInteger('fkFolio')->nullable();
            $table->date('fecha_inicio')->nullable();
            $table->date('fecha_fin')->nullable();
            $table->decimal('total_haberes', 12, 2)->default(0);
            $table->decimal('total_descuentos', 12, 2)->default(0);
            $table->decimal('total_neto', 12, 2)->default(0);
            $table->char('estatus', 2)->default('PE'); // PE=Pendiente Técnico, AP=Aceptado/Firmado, PG=Pagado/Contabilizado
            $table->timestamp('fecha_aceptacion')->nullable();
            $table->longText('firma_tecnico_snapshot')->nullable();
            $table->string('ip_aceptacion', 45)->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->index(['fkTienda', 'fkTecnico', 'estatus'], 'idx_liq_tienda_tec_est');
            $table->index('fkFolio', 'idx_liq_folio');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liquidacion_tecnicos');
    }
};
