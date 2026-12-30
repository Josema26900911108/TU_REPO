<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campana_whatsapp_envios') && !Schema::hasColumn('campana_whatsapp_envios', 'fkTienda')) {
            Schema::table('campana_whatsapp_envios', function (Blueprint $table) {
                $table->unsignedBigInteger('fkTienda')->index()->after('campana_id');
            });
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permisos = ['ver-campana-whatsapp', 'crear-campana-whatsapp'];
        foreach ($permisos as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }

        $rolAdmin = Role::whereIn('name', ['administrador', 'Administrador', 'admin', 'Admin'])->first();
        if ($rolAdmin) {
            $rolAdmin->givePermissionTo($permisos);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('campana_whatsapp_envios') && Schema::hasColumn('campana_whatsapp_envios', 'fkTienda')) {
            Schema::table('campana_whatsapp_envios', function (Blueprint $table) {
                $table->dropColumn('fkTienda');
            });
        }
    }
};
