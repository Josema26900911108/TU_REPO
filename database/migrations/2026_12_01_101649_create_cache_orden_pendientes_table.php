<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cache_ordenes_pendientes', function (Blueprint $table) {
            $table->id();
            $table->string('orden_8', 8);
            $table->unsignedBigInteger('fkExpediente')->nullable();
            $table->unsignedBigInteger('fkTienda');
            $table->string('centro')->nullable();
            $table->unsignedBigInteger('fkTecnico')->nullable();
            $table->longText('items_json');
            $table->timestamps();

            // Evita duplicados por orden y tienda
            $table->unique(['orden_8', 'fkTienda'], 'uk_orden_tienda');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_ordenes_pendientes');
    }
};
