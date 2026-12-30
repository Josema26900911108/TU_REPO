<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('saas_configuracion')) {
            Schema::create('saas_configuracion', function (Blueprint $table) {
                $table->id();
                $table->string('moneda_local_codigo', 10)->default('GTQ');
                $table->string('moneda_local_simbolo', 10)->default('Q');
                $table->decimal('tipo_cambio_usd', 10, 4)->default(7.7500);
                $table->timestamps();
            });

            DB::table('saas_configuracion')->insert([
                'moneda_local_codigo'  => 'GTQ',
                'moneda_local_simbolo' => 'Q',
                'tipo_cambio_usd'      => 7.7500,
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_configuracion');
    }
};
