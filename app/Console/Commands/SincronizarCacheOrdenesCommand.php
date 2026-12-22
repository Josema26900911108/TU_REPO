<?php

namespace App\Console\Commands;

use App\Models\CacheOrdenPendiente;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SincronizarCacheOrdenesCommand extends Command
{
    protected $signature = 'cache-ordenes:sincronizar 
                            {--expediente= : ID específico de expedientetecnico a reconstruir} 
                            {--limpiar-cerradas : Elimina de la caché las órdenes con Status C o A}';

    protected $description = 'Sincroniza o limpia cache_ordenes_pendientes guiándose por fkExpediente';

    public function handle(): int
    {
        if ($this->option('limpiar-cerradas')) {
            $borrados = DB::table('cache_ordenes_pendientes as cop')
                ->join('expedientetecnico as et', 'et.id', '=', 'cop.fkExpediente')
                ->whereIn('et.Status', ['C', 'A'])
                ->delete();

            $this->info("Registros de órdenes cerradas eliminados de caché: {$borrados}");
        }

        $query = DB::table('expedientetecnico')
            ->whereIn('Status', ['I', 'S']);

        if ($expId = $this->option('expediente')) {
            $query->where('id', (int) $expId);
        }

        $expedientes = $query->get();
        $actualizados = 0;

        foreach ($expedientes as $exp) {
            $materiales = DB::table('movimientomateriales as mm')
                ->join('treematerialescategoria as tmc', 'tmc.sku', '=', 'mm.SKU')
                ->where('mm.fkExpediente', $exp->id)
                ->select([
                    'mm.serie',
                    'tmc.nombre as Descripcion',
                    'tmc.sku as sku',
                    'mm.id as id',
                    DB::raw("COALESCE(NULLIF(mm.fkTecnologiaarbol, ''), 0) AS fkTecnologiaarbol"),
                    DB::raw("IFNULL(mm.cantidad, 1) as cantidad"),
                ])
                ->get();

            if ($materiales->isEmpty()) {
                continue;
            }

            preg_match('/^(\d{8})/', (string) $exp->Orden, $matches);
            $orden8 = $matches[1] ?? substr(preg_replace('/\D/', '', (string) $exp->Orden), 0, 8);

            $centro = DB::table('movimientomateriales')
                ->where('fkExpediente', $exp->id)
                ->whereNotNull('CENTRO')
                ->where('CENTRO', '<>', '')
                ->orderBy('id', 'desc')
                ->value('CENTRO');

            CacheOrdenPendiente::updateOrCreate(
                [
                    'fkExpediente' => $exp->id,
                    'fkTienda'     => $exp->fkTienda,
                ],
                [
                    'orden_8'    => $orden8,
                    'centro'     => $centro,
                    'fkTecnico'  => $exp->fkTecnico,
                    'items_json' => $materiales->toArray(),
                ]
            );

            $actualizados++;
        }

        $this->info("Sincronización completada por fkExpediente. Expedientes actualizados: {$actualizados}");
        return self::SUCCESS;
    }
}
