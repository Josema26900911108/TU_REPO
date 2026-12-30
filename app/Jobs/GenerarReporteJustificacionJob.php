<?php

namespace App\Jobs;

use App\Services\Mb51CsvParser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithHeadings;

class GenerarReporteJustificacionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 900;
    public int $tries   = 1;

    public function __construct(
        public string $jobId,
        public string $csvPath,
        public int    $fkTienda,
        public string $fechaInicio,
        public string $fechaFin
    ) {}

    public function handle(): void
    {
        set_time_limit(0);
        ini_set('memory_limit', '2048M');

        $progressFile = storage_path("app/reportes_justificacion/progress_{$this->jobId}.json");
        $resultFile   = "reportes_justificacion/reporte_{$this->jobId}.xlsx";
        @mkdir(storage_path('app/reportes_justificacion'), 0777, true);

        $this->updateProgress($progressFile, ['estado' => 'procesando', 'mensaje' => 'Leyendo archivo y árbol de homologación...']);

        $parser = new Mb51CsvParser();
        $parsed = $parser->parse(storage_path('app/' . $this->csvPath));
        $filas  = $parsed['filas'];

        if (count($filas) === 0) {
            $this->updateProgress($progressFile, ['estado' => 'error', 'mensaje' => 'El archivo está vacío.']);
            return;
        }

        // 1. Cargar árbol de homologación (treematerialescategoria)
        $arbol = DB::table('treematerialescategoria')
            ->where('fkTienda', $this->fkTienda)
            ->select('SKU', 'padre_id')
            ->get();

        $skuToPadre = [];
        $padreToSkus = [];
        foreach ($arbol as $nodo) {
            $s = trim((string)$nodo->SKU);
            if ($nodo->padre_id !== null) {
                $skuToPadre[$s] = $nodo->padre_id;
                $padreToSkus[$nodo->padre_id][] = $s;
            }
        }

        // 2. Preparar listas de series y SKUs (incluyendo hermanos) del CSV
        $seriesCsv = [];
        $skusBaseCsv = [];
        $infoPorSku = [];

        foreach ($filas as $f) {
            $sku = trim((string)($f['Material'] ?? ''));
            if ($sku === '') continue;

            $skusBaseCsv[$sku] = true;
            if (!isset($infoPorSku[$sku])) {
                $infoPorSku[$sku] = [
                    'Denominacion' => $f['Denominación'] ?? '',
                    'Centro'       => $f['Centro'] ?? 'G817',
                ];
            }

            $serieLimpia = $this->limpiarSerie($f['Número de serie'] ?? '');
            if ($serieLimpia !== '0') {
                $seriesCsv[$serieLimpia] = [
                    'SKU'          => $sku,
                    'Denominacion' => $f['Denominación'] ?? '',
                    'Centro'       => $f['Centro'] ?? 'G817',
                    'Serie'        => $serieLimpia,
                ];
            }
        }

        // Expandir SKUs con sus hermanos del árbol
        $todosLosSkus = array_keys($skusBaseCsv);
        foreach (array_keys($skusBaseCsv) as $sku) {
            if (isset($skuToPadre[$sku])) {
                $hermanos = $padreToSkus[$skuToPadre[$sku]] ?? [];
                $todosLosSkus = array_merge($todosLosSkus, $hermanos);
            }
        }
        $todosLosSkus = array_values(array_unique($todosLosSkus));

        // =====================================================================
        // PASO 1: BUSCAR SERIES EXACTAS EN ETA Y MOVIMIENTOS
        // =====================================================================
        $this->updateProgress($progressFile, ['estado' => 'procesando', 'mensaje' => 'Rastreando series en ETA y Movimientos...']);
        
        $hojaSeries = [];
        $seriesEncontradas = [];

        if (!empty($seriesCsv)) {
            $listaSeries = array_keys($seriesCsv);

            // Buscar en ETA (sin límite estricto de fecha o dentro del rango según prefieras; aquí busca en todo el historial reciente)
            $enEta = DB::table('ETA')
                ->where('fkTienda', $this->fkTienda)
                ->where(function ($q) use ($listaSeries) {
                    $q->whereIn('Serie', $listaSeries)
                      ->orWhereIn('MAC1', $listaSeries)
                      ->orWhereIn('MAC2', $listaSeries)
                      ->orWhereIn('MAC3', $listaSeries);
                })
                ->select('Orden', 'SKU', 'Serie', 'MAC1', 'MAC2', 'MAC3', 'Status', 'created_at')
                ->get();

            // Buscar en Movimientos (Expedientes cerrados)
            $enMovs = DB::table('movimientomateriales as mm')
                ->join('expedientetecnico as et', 'et.id', '=', 'mm.fkExpediente')
                ->where('mm.fkTienda', $this->fkTienda)
                ->where('et.ESTATUS', 'C')
                ->where(function ($q) use ($listaSeries) {
                    $q->whereIn('mm.Serie', $listaSeries)
                      ->orWhereIn('mm.MAC1', $listaSeries)
                      ->orWhereIn('mm.MAC2', $listaSeries)
                      ->orWhereIn('mm.MAC3', $listaSeries);
                })
                ->select('et.Orden', 'mm.SKU', 'mm.Serie', 'mm.MAC1', 'mm.MAC2', 'mm.MAC3', 'et.FECHAINSTALACION')
                ->get();

            // Mapear coincidencias por serie
            $mapaOrdenesPorSerie = [];
            foreach ($enEta as $row) {
                foreach (['Serie', 'MAC1', 'MAC2', 'MAC3'] as $col) {
                    $val = $this->limpiarSerie($row->$col);
                    if (isset($seriesCsv[$val])) {
                        $orden8 = substr(preg_replace('/[^0-9]/', '', (string)$row->Orden), 0, 8);
                        $mapaOrdenesPorSerie[$val]['ETA'][] = $orden8;
                    }
                }
            }
            foreach ($enMovs as $row) {
                foreach (['Serie', 'MAC1', 'MAC2', 'MAC3'] as $col) {
                    $val = $this->limpiarSerie($row->$col);
                    if (isset($seriesCsv[$val])) {
                        $orden8 = substr(preg_replace('/[^0-9]/', '', (string)$row->Orden), 0, 8);
                        $mapaOrdenesPorSerie[$val]['MOVS'][] = $orden8;
                    }
                }
            }

            // Consultar MB51 para las órdenes donde aparecieron las series
            $ordenesEncontradas = [];
            foreach ($mapaOrdenesPorSerie as $origenes) {
                foreach ($origenes as $ords) {
                    $ordenesEncontradas = array_merge($ordenesEncontradas, $ords);
                }
            }
            $ordenesEncontradas = array_values(array_unique(array_filter($ordenesEncontradas)));

            $mb51PorOrdenGrupo = [];
            if (!empty($ordenesEncontradas)) {
                $mbRows = DB::table('mb51_importaciones')
                    ->where('fkTienda', $this->fkTienda)
                    ->whereIn('clase_movimiento', ['251', '221'])
                    ->whereIn(DB::raw("LEFT(REGEXP_REPLACE(TRIM(referencia), '[^0-9]', ''), 8)"), $ordenesEncontradas)
                    ->select(
                        DB::raw("LEFT(REGEXP_REPLACE(TRIM(referencia), '[^0-9]', ''), 8) as Orden_Ref"),
                        DB::raw("TRIM(material) as SKU"),
                        DB::raw("ABS(SUM(cantidad)) as Cant")
                    )
                    ->groupBy('Orden_Ref', 'SKU')
                    ->get();

                foreach ($mbRows as $r) {
                    $grupo = $skuToPadre[$r->SKU] ?? $r->SKU;
                    $mb51PorOrdenGrupo[$r->Orden_Ref][$grupo] = ($mb51PorOrdenGrupo[$r->Orden_Ref][$grupo] ?? 0) + (float)$r->Cant;
                }
            }

            // Construir Hoja 1 (Series localizadas en ETA o Movimientos)
            foreach ($mapaOrdenesPorSerie as $serie => $origenes) {
                $seriesEncontradas[$serie] = true;
                $info = $seriesCsv[$serie];
                $grupo = $skuToPadre[$info['SKU']] ?? $info['SKU'];

                $ordsEta  = array_unique($origenes['ETA'] ?? []);
                $ordsMovs = array_unique($origenes['MOVS'] ?? []);
                $todasOrds = array_unique(array_merge($ordsEta, $ordsMovs));

                foreach ($todasOrds as $ord) {
                    $cantMb51 = $mb51PorOrdenGrupo[$ord][$grupo] ?? 0;
                    $donde = [];
                    if (in_array($ord, $ordsEta))  $donde[] = 'ETA';
                    if (in_array($ord, $ordsMovs)) $donde[] = 'MOVIMIENTOS';

                    $hojaSeries[] = [
                        'Serie/MAC'        => $serie,
                        'SKU'              => $info['SKU'],
                        'Denominación'     => $info['Denominacion'],
                        'Orden Localizada' => $ord,
                        'Encontrado En'    => implode(' + ', $donde),
                        'Cant. MB51 Orden' => $cantMb51,
                        'Observación'      => $cantMb51 > 0 
                            ? 'Serie en campo y descargada en MB51' 
                            : 'Serie en campo SIN descarga en MB51 (251/221)',
                    ];
                }
            }
        }

        // =====================================================================
        // PASO 2: CONTEO POR FAMILIA/ÁRBOL PARA DIFERENCIAS GLOBALES
        // =====================================================================
        $this->updateProgress($progressFile, ['estado' => 'procesando', 'mensaje' => 'Evaluando balances por árbol de homologación...']);

        // Sumar MB51 por SKU en el rango de fechas
        $mbGlobal = DB::table('mb51_importaciones')
            ->where('fkTienda', $this->fkTienda)
            ->whereBetween('fe_contabilizacion', [$this->fechaInicio, $this->fechaFin])
            ->whereIn('clase_movimiento', ['251', '221'])
            ->whereIn(DB::raw('TRIM(material)'), $todosLosSkus)
            ->select(DB::raw('TRIM(material) as SKU'), DB::raw('ABS(SUM(cantidad)) as Cant'))
            ->groupBy('SKU')
            ->pluck('Cant', 'SKU');

        // Sumar ETA por SKU en el rango de fechas
        $etaGlobal = DB::table('ETA')
            ->where('fkTienda', $this->fkTienda)
            ->whereBetween('created_at', [$this->fechaInicio, $this->fechaFin])
            ->whereIn(DB::raw('TRIM(SKU)'), $todosLosSkus)
            ->select(DB::raw('TRIM(SKU) as SKU'), DB::raw('SUM(Cantidad) as Cant'))
            ->groupBy('SKU')
            ->pluck('Cant', 'SKU');

        // Sumar Movimientos por SKU en el rango de fechas
        $movsGlobal = DB::table('movimientomateriales as mm')
            ->join('expedientetecnico as et', 'et.id', '=', 'mm.fkExpediente')
            ->where('mm.fkTienda', $this->fkTienda)
            ->where('et.ESTATUS', 'C')
            ->whereBetween('et.FECHAINSTALACION', [$this->fechaInicio, $this->fechaFin])
            ->whereIn(DB::raw('TRIM(mm.SKU)'), $todosLosSkus)
            ->select(DB::raw('TRIM(mm.SKU) as SKU'), DB::raw('SUM(mm.cantidad) as Cant'))
            ->groupBy('SKU')
            ->pluck('Cant', 'SKU');

        // Agrupar por familia (padre_id) o SKU individual si no tiene padre
        $gruposEvaluados = [];
        foreach (array_keys($skusBaseCsv) as $sku) {
            $grupoId = $skuToPadre[$sku] ?? ('IND_' . $sku);
            if (isset($gruposEvaluados[$grupoId])) continue;
            $gruposEvaluados[$grupoId] = true;

            $familiaSkus = isset($skuToPadre[$sku]) ? $padreToSkus[$skuToPadre[$sku]] : [$sku];

            $totMb51 = 0; $totEta = 0; $totMovs = 0;
            foreach ($familiaSkus as $fSku) {
                $totMb51 += (float)($mbGlobal[$fSku] ?? 0);
                $totEta  += (float)($etaGlobal[$fSku] ?? 0);
                $totMovs += (float)($movsGlobal[$fSku] ?? 0);
            }

            // SI LOS TOTALES HOMOLOGADOS COINCIDEN (MB51 == ETA == MOVS), NO SE DEVUELVE LA FILA
            if ($totMb51 == $totEta && $totMb51 == $totMovs) {
                continue;
            }

            $hojaDiferencias[] = [
                'Grupo / SKU Base'   => $sku,
                'SKUs Homologados'   => implode(', ', $familiaSkus),
                'Denominación'       => $infoPorSku[$sku]['Denominacion'] ?? '',
                'Cant. MB51 (SAP)'   => $totMb51,
                'Cant. ETA'          => $totEta,
                'Cant. Movimientos'  => $totMovs,
                'Dif. ETA vs MB51'   => $totEta - $totMb51,
                'Dif. Movs vs MB51'  => $totMovs - $totMb51,
                'Estatus'            => ($totEta < $totMb51 || $totMovs < $totMb51) ? 'FALTANTE EN CAMPO' : 'EXCESO / SIN DESCARGA SAP',
            ];
        }

        // =====================================================================
        // EXPORTAR EXCEL
        // =====================================================================
        $this->updateProgress($progressFile, ['estado' => 'exportando', 'mensaje' => 'Generando Excel...']);

        Excel::store(new class($hojaSeries, $hojaDiferencias ?? []) implements WithMultipleSheets {
            public function __construct(private array $h1, private array $h2) {}
            public function sheets(): array {
                return [
                    new class($this->h1) implements FromArray, WithTitle, WithHeadings {
                        public function __construct(private array $d) {}
                        public function array(): array { return $this->d; }
                        public function headings(): array {
                            return ['Serie/MAC', 'SKU', 'Denominación', 'Orden Localizada', 'Encontrado En', 'Cant. MB51 Orden', 'Observación'];
                        }
                        public function title(): string { return '1. Series Localizadas'; }
                    },
                    new class($this->h2) implements FromArray, WithTitle, WithHeadings {
                        public function __construct(private array $d) {}
                        public function array(): array { return $this->d; }
                        public function headings(): array {
                            return ['Grupo / SKU Base', 'SKUs Homologados', 'Denominación', 'Cant. MB51 (SAP)', 'Cant. ETA', 'Cant. Movimientos', 'Dif. ETA vs MB51', 'Dif. Movs vs MB51', 'Estatus'];
                        }
                        public function title(): string { return '2. Diferencias Homologadas'; }
                    }
                ];
            }
        }, $resultFile, 'local');

        $this->updateProgress($progressFile, [
            'estado'  => 'completado',
            'mensaje' => 'Reporte generado exitosamente.',
            'archivo' => $resultFile,
        ]);

        DB::disconnect('mysql');
        @unlink(storage_path('app/' . $this->csvPath));
    }

    private function limpiarSerie(?string $serie): string
    {
        if (empty($serie)) return '0';
        $s = strtoupper(trim($serie));
        if (preg_match('/^\d+(\.\d+)?E\+\d+$/i', $s)) {
            $s = number_format((float) str_replace(',', '.', $s), 0, '', '');
        }
        $s = preg_replace('/OFF.*$/', '', $s);
        $s = preg_replace('/HNN.*$/', '', $s);
        $s = preg_replace('/[^A-Z0-9]/', '', $s);
        return in_array($s, ['', '0', 'NA', 'SN', 'SINSERIE']) ? '0' : $s;
    }

    private function updateProgress(string $file, array $data): void
    {
        file_put_contents($file, json_encode($data));
    }
}
