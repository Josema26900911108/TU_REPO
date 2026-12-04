<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void
{
    Schema::table('rutas', function (Blueprint $table) {
        $table->boolean('estatus')->default(1)->after('centro_costos');
    });
}

public function down(): void
{
    Schema::table('rutas', function (Blueprint $table) {
        $table->dropColumn('estatus');
    });
}

};
