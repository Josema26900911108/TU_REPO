<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tienda', function (Blueprint $table) {
            if (!Schema::hasColumn('tienda', 'whatsapp_instancia')) {
                $table->string('whatsapp_instancia', 80)->nullable()->after('Telefono');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tienda', function (Blueprint $table) {
            $table->dropColumn('whatsapp_instancia');
        });
    }
};
