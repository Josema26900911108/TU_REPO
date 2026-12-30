<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones_sistema', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('fkTienda');
            $table->string('nivel', 20)->default('info'); // danger, warning, info, success
            $table->string('titulo', 255);
            $table->text('mensaje');
            $table->string('url_accion', 255)->nullable();
            $table->boolean('leida')->default(false);
            $table->timestamps();

            $table->index(['fkTienda', 'leida'], 'idx_notif_tienda_leida');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones_sistema');
    }
};
