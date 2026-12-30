<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('saas_planes_nodos', function (Blueprint $table) {
            if (!Schema::hasColumn('saas_planes_nodos', 'tipo_nodo')) {
                // RAIZ = Plan Base | MODULO = Add-on funcional | PERFIL = Licencia de usuario adicional
                $table->string('tipo_nodo', 20)->default('MODULO')->after('parent_id');
            }
            if (!Schema::hasColumn('saas_planes_nodos', 'perfil_destino')) {
                // GERENCIAL | ADMINISTRATIVO | OPERATIVO | CORPORATIVO | AUDITOR
                $table->string('perfil_destino', 30)->nullable()->after('tipo_nodo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('saas_planes_nodos', function (Blueprint $table) {
            $table->dropColumn(['tipo_nodo', 'perfil_destino']);
        });
    }
};
