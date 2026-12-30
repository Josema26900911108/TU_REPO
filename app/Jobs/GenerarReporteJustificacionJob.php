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

        $skuToPadre  = [];
        $padreToSkus = [];
        foreach ($arbol as $nodo) {
            $s = trim((string)$nodo->SKU);
            if ($nodo->padre_id !== null) {
                $skuToPadre[$s] = $nodo->padre_id;
                $padreToSkus[$nodo->padre_id][] = $s;
            }
        }

        // 2. Extraer series y SKUs del CSV
        $seriesCsv   = [];
        $skusBaseCsv = [];
        $infoPorSku  = [];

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

        // Expandir SKUs con sus hermanos homologados
        $todosLosSkus = array_keys($skusBaseCsv);
        foreach (array_keys($skusBaseCsv) as $sku) {
            if (isset($skuToPadre[$sku])) {
                $todosLosSkus = array_merge($todosLosSkus, $padreToSkus[$skuToPadre[$sku]] ?? []);
            }
        }
        $todosLosSkus = array_values(array_unique($todosLosSkus));

        // =====================================================================
        // HOJA 1: SERIES LOCALIZADAS EN ETA O MOVIMIENTOS (DEVUELVE LA ORDEN)
        // =====================================================================
        $this->updateProgress($progressFile, ['estado' => 'procesando', 'mensaje' => 'Buscando órdenes de series en ETA y Movimientos...']);
        
        $hojaSeries = [];
        if (!empty($seriesCsv)) {
            $listaSeries = array_keys($seriesCsv);

            $enEta = DB::table('ETA')
                ->where('fkTienda', $this->fkTienda)
                ->where(function ($q) use ($listaSeries) {
                    $q->whereIn('Serie', $listaSeries)
                      ->orWhereIn('MAC1', $listaSeries)
                      ->orWhereIn('MAC2', $listaSeries)
                      ->orWhereIn('MAC3', $listaSeries);
                })
                ->select('Orden', 'SKU', 'Serie', 'MAC1', 'MAC2', 'MAC3')
                ->get();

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
                ->select('et.Orden', 'mm.SKU', 'mm.Serie', 'mm.MAC1', 'mm.MAC2', 'mm.MAC3')
                ->get();

            $mapaOrdenesPorSerie = [];
            $ordenesEncontradas   = [];

            foreach ($enEta as $row) {
                foreach (['Serie', 'MAC1', 'MAC2', 'MAC3'] as $col) {
                    $val = $this->limpiarSerie($row->$col);
                    if (isset($seriesCsv[$val])) {
                        $ord = substr(preg_replace('/[^0-9]/', '', (string)$row->Orden), 0, 8);
                        if ($ord !== '') {
                            $mapaOrdenesPorSerie[$val]['ETA'][] = $ord;
                            $ordenesEncontradas[$ord] = true;
                        }
                    }
                }
            }

            foreach ($enMovs as $row) {
                foreach (['Serie', 'MAC1', 'MAC2', 'MAC3'] as $col) {
                    $val = $this->limpiarSerie($row->$col);
                    if (isset($seriesCsv[$val])) {
                        $ord = substr(preg_replace('/[^0-9]/', '', (string)$row->Orden), 0, 8);
                        if ($ord !== '') {
                            $mapaOrdenesPorSerie[$val]['MOVS'][] = $ord;
                            $ordenesEncontradas[$ord] = true;
                        }
                    }
                }
            }

            // Consultar MB51 (campo referencia) para esas órdenes encontradas
            $mb51PorOrdenGrupo = [];
            if (!empty($ordenesEncontradas)) {
                $mbRows = DB::table('mb51_importaciones')
                    ->where('fkTienda', $this->fkTienda)
                    ->whereIn('clase_movimiento', ['251', '221'])
                    ->whereIn(DB::raw("LEFT(REGEXP_REPLACE(TRIM(referencia), '[^0-9]', ''), 8)"), array_keys($ordenesEncontradas))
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

            foreach ($mapaOrdenesPorSerie as $serie => $origenes) {
                $info  = $seriesCsv[$serie];
                $grupo = $skuToPadre[$info['SKU']] ?? $info['SKU'];

                $ordsEta   = array_unique($origenes['ETA'] ?? []);
                $ordsMovs  = array_unique($origenes['MOVS'] ?? []);
                $todasOrds = array_unique(array_merge($ordsEta, $ordsMovs));

                foreach ($todasOrds as $ord) {
                    $cantMb51 = $mb51PorOrdenGrupo[$ord][$grupo] ?? 0;
                    $donde = [];
                    if (in_array($ord, $ordsEta))  $donde[] = 'ETA';
                    if (in_array($ord, $ordsMovs)) $donde[] = 'MOVIMIENTOS';

                    $hojaSeries[] = [
                        'Orden'             => $ord,
                        'Serie/MAC'         => $serie,
                        'SKU'               => $info['SKU'],
                        'Denominación'      => $info['Denominacion'],
                        'Encontrado En'     => implode(' + ', $donde),
                        'Cant. MB51 (Ref)'  => $cantMb51,
                        'Estatus'           => $cantMb51 > 0
                            ? 'CON DESCARGA EN MB51'
                            : 'SIN DESCARGA EN MB51 (251/221)',
                    ];
                }
            }
        }

        // =====================================================================
        // HOJA 2: CRUCE POR ORDEN (CAMPO REFERENCIA) Y ÁRBOL HOMOLOGADO
        // =====================================================================
        $this->updateProgress($progressFile, ['estado' => 'procesando', 'mensaje' => 'Cruzando órdenes (referencia) vs ETA y Movimientos...']);

        $mbPorOrden = DB::table('mb51_importaciones')
            ->where('fkTienda', $this->fkTienda)
            ->whereBetween('fe_contabilizacion', [$this->fechaInicio, $this->fechaFin])
            ->whereIn('clase_movimiento', ['251', '221'])
            ->whereIn(DB::raw('TRIM(material)'), $todosLosSkus)
            ->select(
                DB::raw("LEFT(REGEXP_REPLACE(TRIM(referencia), '[^0-9]', ''), 8) as Orden_Ref"),
                DB::raw("TRIM(material) as SKU"),
                DB::raw("ABS(SUM(cantidad)) as Cant")
            )
            ->groupBy('Orden_Ref', 'SKU')
            ->get();

        $etaPorOrden = DB::table('ETA')
            ->where('fkTienda', $this->fkTienda)
            ->whereBetween('created_at', [$this->fechaInicio, $this->fechaFin])
            ->whereIn(DB::raw('TRIM(SKU)'), $todosLosSkus)
            ->select(
                DB::raw("LEFT(REGEXP_REPLACE(TRIM(Orden), '[^0-9]', ''), 8) as Orden_Ref"),
                DB::raw("TRIM(SKU) as SKU"),
                DB::raw("SUM(Cantidad) as Cant")
            )
            ->groupBy('Orden_Ref', 'SKU')
            ->get();

        $movsPorOrden = DB::table('movimientomateriales as mm')
            ->join('expedientetecnico as et', 'et.id', '=', 'mm.fkExpediente')
            ->where('mm.fkTienda', $this->fkTienda)
            ->where('et.ESTATUS', 'C')
            ->whereBetween('et.FECHAINSTALACION', [$this->fechaInicio, $this->fechaFin])
            ->whereIn(DB::raw('TRIM(mm.SKU)'), $todosLosSkus)
            ->select(
                DB::raw("LEFT(REGEXP_REPLACE(TRIM(et.Orden), '[^0-9]', ''), 8) as Orden_Ref"),
                DB::raw("TRIM(mm.SKU) as SKU"),
                DB::raw("SUM(mm.cantidad) as Cant")
            )
            ->groupBy('Orden_Ref', 'SKU')
            ->get();

        // Consolidar cantidades por [Orden][GrupoHomologado]
        $matrizOrdenes = [];
        $gruposValidos = [];
        foreach (array_keys($skusBaseCsv) as $s) {
            $g = $skuToPadre[$s] ?? $s;
            $gruposValidos[$g] = $s;
        }

        foreach ($mbPorOrden as $r) {
            if ($r->Orden_Ref === '') continue;
            $g = $skuToPadre[$r->SKU] ?? $r->SKU;
            if (!isset($gruposValidos[$g])) continue;
            $matrizOrdenes[$r->Orden_Ref][$g]['mb51'] = ($matrizOrdenes[$r->Orden_Ref][$g]['mb51'] ?? 0) + (float)$r->Cant;
            $matrizOrdenes[$r->Orden_Ref][$g]['skus'][] = $r->SKU;
        }

        foreach ($etaPorOrden as $r) {
            if ($r->Orden_Ref === '') continue;
            $g = $skuToPadre[$r->SKU] ?? $r->SKU;
            if (!isset($gruposValidos[$g])) continue;
            $matrizOrdenes[$r->Orden_Ref][$g]['eta'] = ($matrizOrdenes[$r->Orden_Ref][$g]['eta'] ?? 0) + (float)$r->Cant;
            $matrizOrdenes[$r->Orden_Ref][$g]['skus'][] = $r->SKU;
        }

        foreach ($movsPorOrden as $r) {
            if ($r->Orden_Ref === '') continue;
            $g = $skuToPadre[$r->SKU] ?? $r->SKU;
            if (!isset($gruposValidos[$g])) continue;
            $matrizOrdenes[$r->Orden_Ref][$g]['movs'] = ($matrizOrdenes[$r->Orden_Ref][$g]['movs'] ?? 0) + (float)$r->Cant;
            $matrizOrdenes[$r->Orden_Ref][$g]['skus'][] = $r->SKU;
        }

        ksort($matrizOrdenes);
        $hojaOrdenes = [];

        foreach ($matrizOrdenes as $orden => $grupos) {
            foreach ($grupos as $g => $datos) {
                $mb   = $datos['mb51'] ?? 0;
                $eta  = $datos['eta']  ?? 0;
                $movs = $datos['movs'] ?? 0;

                // Si cuadran las cantidades homologadas (ej. 1 IPTV en MB51 y 1 IPTV hermano en ETA y Movs), se omite
                if ($mb == $eta && $mb == $movs) {
                    continue;
                }

                $skuBase = $gruposValidos[$g];
                $skusDetectados = implode(', ', array_unique($datos['skus'] ?? [$skuBase]));

                $hojaOrdenes[] = [
                    'Orden'             => $orden,
                    'SKU Base CSV'      => $skuBase,
                    'SKUs en Orden'     => $skusDetectados,
                    'Denominación'      => $infoPorSku[$skuBase]['Denominacion'] ?? '',
                    'Cant. MB51 (Ref)'  => $mb,
                    'Cant. ETA'         => $eta,
                    'Cant. Movimientos' => $movs,
                    'Dif. ETA vs MB51'  => $eta - $mb,
                    'Dif. Movs vs MB51' => $movs - $mb,
                    'Estatus'           => ($eta == 0 && $movs == 0) ? 'NO REPORTADO EN CAMPO' : 'DIFERENCIA EN CANTIDAD',
                ];
            }
        }

        // =====================================================================
        // EXPORTAR EXCEL
        // =====================================================================
        $this->updateProgress($progressFile, ['estado' => 'exportando', 'mensaje' => 'Generando Excel...']);

        Excel::store(new class($hojaSeries, $hojaOrdenes) implements WithMultipleSheets {
            public function __construct(private array $h1, private array $h2) {}
            public function sheets(): array {
                return [
                    new class($this->h1) implements FromArray, WithTitle, WithHeadings {
                        public function __construct(private array $d) {}
                        public function array(): array { return $this->d; }
                        public function headings(): array {
                            return ['Orden', 'Serie/MAC', 'SKU', 'Denominación', 'Encontrado En', 'Cant. MB51 (Ref)', 'Estatus'];
                        }
                        public function title(): string { return '1. Series y sus Ordenes'; }
                    },
                    new class($this->h2) implements FromArray, WithTitle, WithHeadings {
                        public function __construct(private array $d) {}
                        public function array(): array { return $this->d; }
                        public function headings(): array {
                            return ['Orden', 'SKU Base CSV', 'SKUs en Orden', 'Denominación', 'Cant. MB51 (Ref)', 'Cant. ETA', 'Cant. Movimientos', 'Dif. ETA vs MB51', 'Dif. Movs vs MB51', 'Estatus'];
                        }
                        public function title(): string { return '2. Diferencias por Orden'; }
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
