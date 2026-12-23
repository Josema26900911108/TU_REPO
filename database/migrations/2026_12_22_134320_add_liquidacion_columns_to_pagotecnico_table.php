<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pagotecnico')) {
            return;
        }

        Schema::table('pagotecnico', function (Blueprint $table) {
            if (!Schema::hasColumn('pagotecnico', 'fkLiquidacion')) {
                $table->unsignedBigInteger('fkLiquidacion')->nullable()->after('Status');
                $table->index('fkLiquidacion', 'idx_pagotec_liquidacion');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('pagotecnico')) {
            return;
        }

        Schema::table('pagotecnico', function (Blueprint $table) {
            if (Schema::hasColumn('pagotecnico', 'fkLiquidacion')) {
                $table->dropIndex('idx_pagotec_liquidacion');
                $table->dropColumn('fkLiquidacion');
            }
        });
    }
};
