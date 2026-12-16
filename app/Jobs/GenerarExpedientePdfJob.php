<?php

namespace App\Jobs;

use App\Services\ExpedienteTecnologiaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class GenerarExpedientePdfJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 600;
    public $tries = 1;
    public $failOnTimeout = true;

    protected $excelPath;
    protected $tiendaId;
    protected $userId;
    protected $nombreArchivo;

    public function __construct($excelPath, $tiendaId, $userId)
    {
        $this->excelPath = $excelPath;
        $this->tiendaId = $tiendaId;
        $this->userId = $userId;
        $this->nombreArchivo = 'Expediente_' . $userId . '_' . Str::random(8) . '_' . date('Ymd_His') . '.pdf';
    }

    public function handle(ExpedienteTecnologiaService $service)
    {
        ini_set('memory_limit', '2048M');
        ini_set('max_execution_time', '0');
        DB::connection()->disableQueryLog();

        $tiempoInicioTotal = microtime(true);

        $tienda = DB::table('tienda')->where('idTienda', $this->tiendaId)->first();
        $nombreTienda = $tienda->Nombre ?? 'Tienda';
        $nombreTiendaLimpio = Str::slug($nombreTienda);

        try {
            // Avisar al navegador que el proceso inició
            Storage::disk('local')->put('mamo_progress.json', json_encode([
                'user_id' => $this->userId,
                'estado'  => 'procesando',
                'mensaje' => 'Leyendo archivo y clasificando tecnologías...'
            ]));

            $nombreBucket  = 'sistema-pv-imagenes-tienda';
            $anchoMaxFirma = 150;
            $anchoMaxLogo  = 220;

            $path = Storage::disk('local')->path($this->excelPath);

            // 1. Leer órdenes del Excel
            $spreadsheetInput = IOFactory::load($path);
            $worksheetInput   = $spreadsheetInput->getActiveSheet();
            $highestRow       = $worksheetInput->getHighestRow();
            $ordenesRaw       = [];

            for ($row = 2; $row <= $highestRow; $row++) {
                $valor = $worksheetInput->getCell('A' . $row)->getValue();
                if ($valor !== null) {
                    $valor = trim(preg_replace('/[\s\x{00a0}]+/u', ' ', (string) $valor));
                    if ($valor !== '') $ordenesRaw[] = $valor;
                }
            }
            $spreadsheetInput->disconnectWorksheets();
            unset($spreadsheetInput, $worksheetInput);

            $ordenes = array_values(array_unique($ordenesRaw));
            if (empty($ordenes)) {
                $this->marcarErrorEnSesion('El archivo Excel no contiene órdenes legibles.');
                return;
            }

            $logoBase64 = $this->prepararImagenBase64($tienda->logo ?? null, $anchoMaxLogo);
            $firmaRep   = $this->prepararImagenBase64($tienda->firma_representante ?? null, $anchoMaxLogo);

            // 2. Clasificar por Tecnología usando el motor central
            $datosTecnologias = $service->procesarPorTecnologia($ordenes, (int)$this->tiendaId);

            if (empty($datosTecnologias)) {
                $this->marcarErrorEnSesion('No se encontraron registros válidos para las órdenes enviadas.');
                return;
            }
            // 3. Extraer Expedientes activos para armar las hojas físicas y firmas
            $expedientesRaw = DB::table('expedientetecnico as ex')
                ->leftJoin('tecnico as t', 'ex.fkTecnico', '=', 't.id')
                ->leftJoin('users as u', 't.nombre', '=', 'u.name')
                ->whereNotIn('ex.ESTATUS', ['RE', 'B'])
                ->whereIn(DB::raw("SUBSTRING(REGEXP_REPLACE(ex.Orden, '[^0-9]', ''), 1, 8)"), array_map(fn($o) => substr(preg_replace('/[^0-9]/', '', $o), 0, 8), $ordenes))
                ->where('ex.fkTienda', $this->tiendaId)
                ->select([
                    'ex.id',
                    DB::raw("SUBSTRING(REGEXP_REPLACE(ex.Orden, '[^0-9]', ''), 1, 8) as Orden"),
                    'ex.virtual', 'ex.Tipo_orden', 'ex.Tipo_servicio',
                    'ex.NOMBRECLIENTE', 'ex.DIRECCION', 'ex.FECHAINSTALACION', 'ex.OBS', 'ex.firma_cliente',
                    'ex.SIGLASCENTRAL', 'ex.AREA', 't.nombre as tecnico_nombre', 't.codigo as tecnico_codigo', 'u.firma as firma_usuario'
                ])
                ->distinct()
                ->get();

            if ($expedientesRaw->isEmpty()) {
                $this->marcarErrorEnSesion('No se encontraron expedientes físicos válidos para las órdenes enviadas.');
                return;
            }

            // Seleccionar expediente líder por cada Orden (priorizando el que tiene firma_cliente)
            $expedienteLiderPorOrden = $expedientesRaw->groupBy('Orden')->map(function ($grupo) {
                return $grupo->firstWhere(fn($e) => !empty($e->firma_cliente)) ?? $grupo->first();
            });

            // 4. Armar estructura agrupada por Tecnología para la vista Blade
            $tecnologiasAgrupadas = [];

            foreach ($datosTecnologias as $nombreTecnologia => $grupo) {
                $detalleCol = collect($grupo['detalle_items']);
                $ordenesDeEstaTecnologia = $detalleCol->pluck('orden')->filter()->unique()->values()->all();

                if (empty($ordenesDeEstaTecnologia)) continue;

                // Resumen Mano de Obra (con CATEGORIACOBRO)
                $resumenMO = [];
                $totalMO = 0;
                foreach ($grupo['resumen_mo'] as $itemMO) {
                    $totalMO += $itemMO['subtotal'];
                    $resumenMO[] = [
                        'descripcion' => $itemMO['descripcion'],
                        'unidad'      => 'UNIDAD',
                        'cantidad'    => $itemMO['cantidad'],
                        'precio'      => $itemMO['costo'],
                        'total'       => $itemMO['subtotal'],
                    ];
                }
                $iva = $totalMO * 0.12;
                $totalConIva = $totalMO + $iva;

                // Materiales Globales (donde TIPO != 'MO')
                $materialesGlobales = array_values($grupo['resumen_mat']);

                // Procesar expedientes individuales de esta tecnología
                $expedientesProcesados = [];
                foreach ($ordenesDeEstaTecnologia as $ord8) {
                    $exp = $expedienteLiderPorOrden->get($ord8);
                    if (!$exp) continue;

                    $firmaBase64 = $this->obtenerFirmaBase64($exp->firma_cliente ?? null, $exp->id, $nombreBucket, $anchoMaxFirma);

                    $firmaTecnicoUserBase64 = null;
                    if (!empty($exp->firma_usuario)) {
                        $firmaLimpia = trim($exp->firma_usuario);
                        $firmaTecnicoUserBase64 = str_starts_with($firmaLimpia, 'data:image') ? $firmaLimpia : 'data:image/png;base64,' . $firmaLimpia;
                    }

                    $materialesDelExpediente = $detalleCol
                        ->where('tipo', 'Material')
                        ->where('orden', $ord8)
                        ->map(fn($m) => (object)[
                            'SKU'         => $m['sku'],
                            'Descripcion' => $m['descripcion'],
                            'cantidad'    => $m['cantidad'],
                            'serie'       => $m['serie'],
                        ])->values();

                    $expedientesProcesados[] = [
                        'id'                 => $exp->id,
                        'Orden'              => $exp->Orden,
                        'virtual'            => $exp->virtual,
                        'Tipo_orden'         => $exp->Tipo_orden,
                        'Tipo_servicio'      => $exp->Tipo_servicio,
                        'NOMBRECLIENTE'      => $exp->NOMBRECLIENTE,
                        'DIRECCION'          => $exp->DIRECCION,
                        'FECHAINSTALACION'   => $exp->FECHAINSTALACION ? Carbon::parse($exp->FECHAINSTALACION)->format('d/m/Y H:i') : 'N/A',
                        'SIGLASCENTRAL'      => $exp->SIGLASCENTRAL,
                        'AREA'               => $exp->AREA,
                        'tecnico_nombre'     => $exp->tecnico_nombre,
                        'tecnico_codigo'     => $exp->tecnico_codigo,
                        'firma_base64'       => $firmaBase64,
                        'firma_tecnico_user' => $firmaTecnicoUserBase64,
                        'materiales'         => $materialesDelExpediente,
                    ];
                }

                if (empty($expedientesProcesados)) continue;

                $tecnologiasAgrupadas[$nombreTecnologia] = [
                    'nombre'             => $nombreTecnologia,
                    'resumenManoObra'    => $resumenMO,
                    'totalManoObra'      => $totalMO,
                    'iva'                => $iva,
                    'totalConIva'        => $totalConIva,
                    'materialesGlobales' => $materialesGlobales,
                    'expedientes'        => $expedientesProcesados,
                ];
            }

            if (empty($tecnologiasAgrupadas)) {
                $this->marcarErrorEnSesion('No se generaron tecnologías con expedientes válidos.');
                return;
            }

            // 5. Generar Excel de órdenes omitidas (si faltan órdenes del archivo original)
            if (!Storage::disk('public')->exists('reportes')) {
                Storage::disk('public')->makeDirectory('reportes');
            }

            $archivoOmitidas = $this->generarExcelOmitidas($ordenes, $expedientesRaw);

            // 6. Generación de PDF por cada Tecnología (liberando memoria en cada ciclo)
            $tiempoInicioPDF = microtime(true);
            $periodoDinamico = $this->calcularPeriodo($expedientesRaw);
            $periodoNombre   = $this->calcularMesesProminentes($expedientesRaw);
            $archivosGenerados = [];

            foreach ($tecnologiasAgrupadas as $nombreTec => $tec) {
                $dataReporte = [
                    'fecha_reporte'       => Carbon::now()->format('d/m/Y'),
                    'representante'       => $tienda->representante ?? 'Distribuidor Autorizado',
                    'periodo_mes'         => $periodoDinamico,
                    'logo_tienda'         => $logoBase64,
                    'firma_representante' => $firmaRep,
                    'nombre_tienda'       => $tienda->Nombre ?? 'Distribuidor Autorizado',
                    'tecnologias'         => [$nombreTec => $tec],
                ];

                $nombreParcial = 'Liquidacion_' . $nombreTiendaLimpio . '_' . Str::slug($nombreTec) . '_' . $periodoNombre . '.pdf';
                $tIniTec = microtime(true);

                $pdf = Pdf::loadView('reportes.expediente_completo_pdf', $dataReporte)
                    ->setPaper('letter', 'portrait')
                    ->setOptions([
                        'isRemoteEnabled'      => true,
                        'isHtml5ParserEnabled' => true,
                        'chroot'               => storage_path(),
                        'enable_remote'        => true,
                    ]);

                $pdf->save(storage_path('app/public/reportes/' . $nombreParcial));

                $tTec = round(microtime(true) - $tIniTec, 2);
                Log::info("⏱️ [REPORTE] PDF {$nombreTec} ({$tTec}s) -> {$nombreParcial}");

                $archivosGenerados[] = $nombreParcial;

                unset($pdf, $dataReporte);
                gc_collect_cycles();
            }

            unset($tecnologiasAgrupadas, $datosTecnologias, $expedientesRaw);
            gc_collect_cycles();

            if (empty($archivosGenerados)) {
                throw new \RuntimeException('No se generó ningún PDF (sin expedientes válidos por tecnología).');
            }

            // 7. Empaquetar resultado final (PDF directo si es 1 sin omitidas, o ZIP si hay varios)
            if (count($archivosGenerados) === 1 && empty($archivoOmitidas)) {
                $archivoFinal = $archivosGenerados[0];
            } else {
                $zipNombre = 'Liquidaciones_' . $nombreTiendaLimpio . '_' . $periodoNombre . '.zip';
                $zipPath   = storage_path('app/public/reportes/' . $zipNombre);
                $zip = new \ZipArchive();

                if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                    throw new \RuntimeException('No se pudo crear el ZIP final.');
                }

                foreach ($archivosGenerados as $f) {
                    $zip->addFile(storage_path('app/public/reportes/' . $f), $f);
                }

                if (!empty($archivoOmitidas)) {
                    $zip->addFile(storage_path('app/public/reportes/' . $archivoOmitidas), $archivoOmitidas);
                }

                $zip->close();

                foreach ($archivosGenerados as $f) {
                    @unlink(storage_path('app/public/reportes/' . $f));
                }
                if (!empty($archivoOmitidas)) {
                    @unlink(storage_path('app/public/reportes/' . $archivoOmitidas));
                }

                $archivoFinal = $zipNombre;
            }

            $this->nombreArchivo = $archivoFinal;

            $tiempoPDF = round(microtime(true) - $tiempoInicioPDF, 2);
            $tiempoTotal = round(microtime(true) - $tiempoInicioTotal, 2);
            Log::info("✅ [REPORTE] PDFs: {$tiempoPDF}s | Total Job: {$tiempoTotal}s ({$archivoFinal})");

            DB::table('reportes_generados')->insert([
                'fkUsuario'      => $this->userId,
                'nombre_archivo' => $this->nombreArchivo,
                'estado'         => 'completado',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            // Avisar al navegador mediante mamo_progress.json que ya terminó
            Storage::disk('local')->put('mamo_progress.json', json_encode([
                'user_id' => $this->userId,
                'estado'  => 'completado',
                'mensaje' => 'Reporte generado con éxito.',
                'archivo' => $this->nombreArchivo,
            ]));

            Storage::disk('local')->delete($this->excelPath);

        } catch (\Throwable $e) {
            Log::error('Job Falló: ' . $e->getMessage() . ' en línea ' . $e->getLine());

            Storage::disk('local')->put('mamo_progress.json', json_encode([
                'user_id' => $this->userId,
                'estado'  => 'error',
                'mensaje' => 'Error: ' . $e->getMessage(),
            ]));

            throw $e;
        }
    }
    private function marcarErrorEnSesion($mensaje)
    {
        Log::warning("⚠️ [REPORTE] Job terminado sin PDF: {$mensaje}");

        Storage::disk('local')->put('mamo_progress.json', json_encode([
            'user_id' => $this->userId,
            'estado'  => 'error',
            'mensaje' => $mensaje,
        ]));

        if (Storage::disk('local')->exists($this->excelPath)) {
            Storage::disk('local')->delete($this->excelPath);
        }
    }

    private function calcularMesesProminentes(Collection $expedientes): string
    {
        $fechas = $expedientes->pluck('FECHAINSTALACION')->filter()->map(fn($f) => Carbon::parse($f));
        if ($fechas->isEmpty()) return 'SIN_FECHA';

        $total = $fechas->count();
        $mesesOrdenados = $fechas->groupBy(fn($f) => $f->format('m-Y'))->map->count()->sortDesc();

        $mesesSeleccionados = [];
        $porcentajeAcumulado = 0;

        foreach ($mesesOrdenados as $mesAnio => $cantidad) {
            $porcentaje = ($cantidad / $total) * 100;
            if ($porcentaje >= 50 && empty($mesesSeleccionados)) {
                $mesesSeleccionados = [$mesAnio];
                break;
            }
            if ($porcentaje >= 20) {
                $mesesSeleccionados[] = $mesAnio;
                $porcentajeAcumulado += $porcentaje;
            }
            if ($porcentajeAcumulado >= 80) break;
        }

        if (empty($mesesSeleccionados)) {
            $mesesSeleccionados = $mesesOrdenados->take(2)->keys()->toArray();
        }

        usort($mesesSeleccionados, fn($a, $b) => Carbon::createFromFormat('m-Y', $a)->timestamp <=> Carbon::createFromFormat('m-Y', $b)->timestamp);

        $nombresMeses = [
            '01' => 'ENERO', '02' => 'FEBRERO', '03' => 'MARZO', '04' => 'ABRIL',
            '05' => 'MAYO', '06' => 'JUNIO', '07' => 'JULIO', '08' => 'AGOSTO',
            '09' => 'SEPTIEMBRE', '10' => 'OCTUBRE', '11' => 'NOVIEMBRE', '12' => 'DICIEMBRE'
        ];

        $textosMeses = [];
        foreach ($mesesSeleccionados as $mesAnio) {
            [$mes, $anio] = explode('-', $mesAnio);
            $textosMeses[] = $nombresMeses[$mes] . '_' . $anio;
        }

        return mb_strtoupper(implode('_Y_', $textosMeses));
    }

    private function prepararImagenBase64(?string $base64Puro, $maxAncho): ?string
    {
        if (empty($base64Puro)) return null;
        return str_starts_with($base64Puro, 'data:image') ? $base64Puro : 'data:image/webp;base64,' . $base64Puro;
    }

    private function obtenerFirmaBase64(?string $urlFirma, $cacheKey, $nombreBucket, $maxAncho): ?string
    {
        if (empty($urlFirma)) return null;

        $cachePath = "firmas_cache/thumb_{$cacheKey}.jpg";
        if (Storage::disk('local')->exists($cachePath)) {
            $jpegData = Storage::disk('local')->get($cachePath);
            return 'data:image/jpeg;base64,' . base64_encode($jpegData);
        }

        try {
            $pathBucket = str_contains($urlFirma, $nombreBucket)
                ? ltrim(substr($urlFirma, strpos($urlFirma, $nombreBucket) + strlen($nombreBucket)), '/')
                : ltrim((string)parse_url($urlFirma, PHP_URL_PATH), '/');

            if ($pathBucket === '' || !Storage::disk('gcs_images')->exists($pathBucket)) {
                return null;
            }

            $binaryFirma = Storage::disk('gcs_images')->get($pathBucket);
            $imagen = @imagecreatefromstring($binaryFirma);
            unset($binaryFirma);

            if ($imagen === false) return null;

            $anchoOriginal = imagesx($imagen);
            $altoOriginal  = imagesy($imagen);
            $nuevoAncho    = min($maxAncho, $anchoOriginal);
            $nuevoAlto     = (int)floor($altoOriginal * ($nuevoAncho / $anchoOriginal));

            $imagenRedimensionada = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
            $blanco = imagecolorallocate($imagenRedimensionada, 255, 255, 255);
            imagefill($imagenRedimensionada, 0, 0, $blanco);

            imagecopyresampled($imagenRedimensionada, $imagen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $anchoOriginal, $altoOriginal);
            imagedestroy($imagen);

            ob_start();
            imagejpeg($imagenRedimensionada, null, 50);
            $jpegData = ob_get_clean();
            imagedestroy($imagenRedimensionada);

            Storage::disk('local')->makeDirectory('firmas_cache');
            Storage::disk('local')->put($cachePath, $jpegData);

            return 'data:image/jpeg;base64,' . base64_encode($jpegData);
        } catch (\Throwable $e) {
            Log::error("Error procesando firma {$cacheKey}: " . $e->getMessage());
            return null;
        }
    }
    private function generarExcelOmitidas(array $ordenesExcel, Collection $expedientesRaw): ?string
    {
        $ordenesEncontradas = $expedientesRaw->pluck('Orden')->map(fn($o) => trim((string)$o))->unique()->toArray();
        $ordenesLimp = array_map(fn($o) => substr(preg_replace('/[^0-9]/', '', (string)$o), 0, 8), $ordenesExcel);
        $ordenesFaltantes = array_values(array_unique(array_diff($ordenesLimp, $ordenesEncontradas)));

        if (empty($ordenesFaltantes)) {
            return null;
        }

        $pagosFaltantes = DB::table('pagotecnico')
            ->where('fkTienda', $this->tiendaId)
            ->whereIn(DB::raw("SUBSTRING(REGEXP_REPLACE(Orden, '[^0-9]', ''), 1, 8)"), $ordenesFaltantes)
            ->select(DB::raw("SUBSTRING(REGEXP_REPLACE(Orden, '[^0-9]', ''), 1, 8) as ord8"), 'Status')
            ->get()
            ->keyBy('ord8');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Ordenes Omitidas');

        $sheet->setCellValue('A1', 'ORDEN ENVIADA');
        $sheet->setCellValue('B1', 'OBSERVACIÓN / MOTIVO DE OMISIÓN');
        $sheet->getStyle('A1:B1')->getFont()->setBold(true);
        $sheet->getStyle('A1:B1')->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('FFC000');

        $fila = 2;
        foreach ($ordenesFaltantes as $ordenFaltante) {
            $observacion = 'No se encontró en la base de datos para esta organización; revisar en mano de obra pago técnico o si existe la orden en el bucket.';

            $pagoExistente = $pagosFaltantes->get($ordenFaltante);
            if ($pagoExistente) {
                if ($pagoExistente->Status === 'S') {
                    $observacion = 'Existe en pagos, pero tiene Estatus S (Pendiente de Pago).';
                } elseif ($pagoExistente->Status === 'B') {
                    $observacion = 'Existe en pagos, pero tiene Estatus B (Anulado).';
                } else {
                    $observacion = 'Existe en pagos, pero no tiene materiales o expediente asociado.';
                }
            }

            $sheet->setCellValue('A' . $fila, $ordenFaltante);
            $sheet->setCellValue('B' . $fila, $observacion);
            $fila++;
        }

        $sheet->getColumnDimension('A')->setWidth(25);
        $sheet->getColumnDimension('B')->setWidth(60);

        $nombreArchivo = 'Ordenes_Omitidas_' . $this->userId . '_' . date('Ymd_His') . '.xlsx';
        $rutaArchivo = storage_path('app/public/reportes/' . $nombreArchivo);

        $writer = new Xlsx($spreadsheet);
        $writer->save($rutaArchivo);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet, $writer);

        return $nombreArchivo;
    }

    private function calcularPeriodo(Collection $expedientesRaw): string
    {
        $fechas = $expedientesRaw->pluck('FECHAINSTALACION')->filter()->map(fn($f) => Carbon::parse($f));
        if ($fechas->isEmpty()) return 'PERIODO DE ÓRDENES PROCESADAS';

        $min = $fechas->min();
        $max = $fechas->max();

        if ($min->format('m-Y') === $max->format('m-Y')) {
            $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
            return "DEL {$min->day} AL {$max->day} DE " . strtoupper($meses[$min->month - 1]) . " DEL {$min->year}";
        }

        return 'DEL ' . $min->format('d/m/Y') . ' AL ' . $max->format('d/m/Y');
    }

    public function failed(\Throwable $exception)
    {
        Log::error('El Job falló de forma catastrófica: ' . $exception->getMessage());

        Storage::disk('local')->put('mamo_progress.json', json_encode([
            'user_id' => $this->userId,
            'estado'  => 'error',
            'mensaje' => 'Error grave en el servidor: ' . $exception->getMessage(),
        ]));
    }
}
