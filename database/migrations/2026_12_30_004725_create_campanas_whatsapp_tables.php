<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('campanas_whatsapp')) {
            Schema::create('campanas_whatsapp', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('fkTienda')->index();
                $table->unsignedBigInteger('fkUsuario')->index();
                $table->string('titulo', 120);
                $table->text('mensaje');
                $table->string('url_enlace', 255)->nullable();
                $table->string('imagen_path', 255)->nullable(); // Ruta pública de la imagen creada en el editor
                $table->string('segmento', 40)->default('TODOS_CLIENTES'); // TODOS_CLIENTES, CLIENTES_FRECUENTES, MANUAL
                $table->integer('total_destinatarios')->default(0);
                $table->integer('total_enviados')->default(0);
                $table->integer('total_fallidos')->default(0);
                $table->char('estatus', 1)->default('B'); // B = Borrador, P = Procesando, F = Finalizada
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('campana_whatsapp_envios')) {
            Schema::create('campana_whatsapp_envios', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('campana_id')->index();
                $table->unsignedBigInteger('persona_id')->nullable()->index();
                $table->string('nombre_destinatario', 120)->nullable();
                $table->string('telefono', 25);
                $table->char('estatus', 1)->default('P'); // P = Pendiente, E = Enviado, F = Fallido
                $table->string('error_detalle', 255)->nullable();
                $table->timestamp('enviado_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campana_whatsapp_envios');
        Schema::dropIfExists('campanas_whatsapp');
    }
};
