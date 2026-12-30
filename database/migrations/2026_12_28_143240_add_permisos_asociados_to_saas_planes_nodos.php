<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('saas_planes_nodos', function (Blueprint $table) {
            if (!Schema::hasColumn('saas_planes_nodos', 'permisos_asociados')) {
                $table->text('permisos_asociados')->nullable()->after('descripcion');
            }
        });
    }

    public function down(): void
    {
        Schema::table('saas_planes_nodos', function (Blueprint $table) {
            $table->dropColumn('permisos_asociados');
        });
    }
};
