<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tabla = Schema::hasTable('DetalleFolio') ? 'DetalleFolio' : 'detalle_folios';

        Schema::table($tabla, function (Blueprint $table) use ($tabla) {
            if (!Schema::hasColumn($tabla, 'tipo_arqueo')) {
                $table->string('tipo_arqueo', 20)->nullable()->default(null)->after('Naturaleza');
            }
        });
    }

    public function down(): void
    {
        $tabla = Schema::hasTable('DetalleFolio') ? 'DetalleFolio' : 'detalle_folios';

        Schema::table($tabla, function (Blueprint $table) use ($tabla) {
            if (Schema::hasColumn($tabla, 'tipo_arqueo')) {
                $table->dropColumn('tipo_arqueo');
            }
        });
    }
};
