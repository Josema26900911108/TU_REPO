<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tienda', function (Blueprint $table) {
            if (!Schema::hasColumn('tienda', 'es_trial')) {
                $table->boolean('es_trial')->default(false)->after('EstatusContable');
            }
            if (!Schema::hasColumn('tienda', 'trial_hasta')) {
                $table->date('trial_hasta')->nullable()->after('es_trial');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tienda', function (Blueprint $table) {
            $table->dropColumn(['es_trial', 'trial_hasta']);
        });
    }
};
