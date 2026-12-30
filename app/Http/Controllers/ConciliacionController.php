<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\OrdenTrabajo;
use Illuminate\Support\Facades\DB;
use Exception;

class ConciliacionController extends Controller
{
    /**
     * Muestra la tabla comparativa con las diferencias de montos y cantidades
     */
      public function index(Request $request)
    {
        $fkTienda       = (int) (session('user_fkTienda') ?? auth()->user()->fkTienda ?? 1);
        $ultimasOrdenes = session('ultimas_ordenes_importadas', []);
        $puedeVerMontos = auth()->user()->can('ver-montos-conciliacion');
        $buscar         = trim((string) $request->input('buscar', ''));

        // Bloque A: Órdenes Importadas (ordenes_trabajo)
        $bloqueOT = DB::table('ordenes_trabajo')
            ->where('fkTienda', $fkTienda)
            ->select([
                DB::raw("LEFT(REGEXP_REPLACE(TRIM(Orden_Trabajo), '[^0-9]', ''), 8) as Orden_Llave"),
                DB::raw("TRIM(Id_Servicio) as SKU_Llave"),
                DB::raw("Cantidad as Cant_OT"),
                DB::raw("0 as Cant_PT"),
                DB::raw("SUBTOTAL as Sub_OT"),
                DB::raw("0 as Sub_PT"),
            ]);

        // Bloque B: Sistema PagoTécnico (Status S y C) + Catálogo MaterialManoObra
        $bloquePT = DB::table('pagotecnico as pt')
            ->leftJoin(
                DB::raw("(SELECT TRIM(SKU) as SKU, MAX(CATEGORIACOBRO) as CATEGORIACOBRO FROM MaterialManoObra WHERE fkTienda = {$fkTienda} GROUP BY TRIM(SKU)) as mamo"),
                DB::raw('TRIM(pt.SKU)'),
                '=',
                'mamo.SKU'
            )
            ->where('pt.fkTienda', $fkTienda)
            ->whereIn(DB::raw('TRIM(pt.Status)'), ['S', 'C'])
            ->select([
                DB::raw("LEFT(REGEXP_REPLACE(TRIM(pt.Orden), '[^0-9]', ''), 8) as Orden_Llave"),
                DB::raw("TRIM(pt.SKU) as SKU_Llave"),
                DB::raw("0 as Cant_OT"),
                DB::raw("pt.Cantidad as Cant_PT"),
                DB::raw("0 as Sub_OT"),
                DB::raw("(pt.Cantidad * IFNULL(mamo.CATEGORIACOBRO, pt.COSTOPAGO)) as Sub_PT"),
            ]);

        // Limitar al último CSV importado salvo que pida ver todo o esté buscando en toda la lista
        if (!empty($ultimasOrdenes) && !$request->boolean('ver_todo') && $buscar === '') {
            $bloqueOT->whereIn(DB::raw("LEFT(REGEXP_REPLACE(TRIM(Orden_Trabajo), '[^0-9]', ''), 8)"), $ultimasOrdenes);
            $bloquePT->whereIn(DB::raw("LEFT(REGEXP_REPLACE(TRIM(pt.Orden), '[^0-9]', ''), 8)"), $ultimasOrdenes);
        }

        $universo = $bloqueOT->unionAll($bloquePT);

        $consultaFinal = DB::query()
            ->fromSub($universo, 'u')
            ->select([
                'u.Orden_Llave as Orden',
                'u.SKU_Llave as SKU',
                DB::raw('SUM(u.Cant_OT) as Cantidad_OT'),
                DB::raw('SUM(u.Cant_PT) as Cantidad_PT'),
                DB::raw('(SUM(u.Cant_OT) - SUM(u.Cant_PT)) as Diferencia_Cantidad'),
                DB::raw('SUM(u.Sub_OT) as Subtotal_OT'),
                DB::raw('SUM(u.Sub_PT) as Subtotal_PT'),
                DB::raw('(SUM(u.Sub_OT) - SUM(u.Sub_PT)) as Diferencia_Subtotal'),
                DB::raw("CASE 
                    WHEN SUM(u.Cant_PT) = 0 THEN '❌ No existe en PagoTécnico'
                    WHEN SUM(u.Cant_OT) = 0 THEN '⚠️ No existe en Importado (OT)'
                    WHEN SUM(u.Sub_OT) = 0 AND ABS(SUM(u.Cant_OT) - SUM(u.Cant_PT)) < 0.01 THEN '✅ Conciliado'
                    WHEN ABS(SUM(u.Sub_OT) - SUM(u.Sub_PT)) < 0.01 
                         AND ABS(SUM(u.Cant_OT) - SUM(u.Cant_PT)) < 0.01 THEN '✅ Conciliado'
                    ELSE '⚠️ Discrepancia'
                END as Estado_Conciliacion")
            ])
            ->groupBy('u.Orden_Llave', 'u.SKU_Llave');

        // Búsqueda global en toda la lista (sin limitarse a la página actual)
        if ($buscar !== '') {
            $consultaFinal->where(function ($q) use ($buscar) {
                $q->where('u.Orden_Llave', 'like', "%{$buscar}%")
                  ->orWhere('u.SKU_Llave', 'like', "%{$buscar}%");
            });
        }

        $reporte = $consultaFinal
            ->orderByRaw('ABS(SUM(u.Sub_OT) - SUM(u.Sub_PT)) DESC')
            ->paginate(25);

        // Ocultar únicamente los montos importados si no tiene permiso
        if (!$puedeVerMontos) {
            $reporte->getCollection()->transform(function ($item) {
                $item->Subtotal_OT         = null;
                $item->Diferencia_Subtotal = null;
                return $item;
            });
        }

        return view('Conciliacion.index', compact('reporte', 'puedeVerMontos', 'buscar'));
    }


    public function importarCSV(Request $request)
    {
        $request->validate([
            'archivo_csv' => 'required|file|mimes:csv,txt'
        ]);

        $fkTienda = session('user_fkTienda') ?? auth()->user()->fkTienda ?? 1;

        set_time_limit(0);
        ini_set('memory_limit', '512M');

        try {
            $path        = $request->file('archivo_csv')->getRealPath();
            $file        = fopen($path, 'r');
            $delimitador = $this->detectarSeparadorCSV($file);
            $cabecera    = fgetcsv($file, 0, $delimitador);

            $loteDatos         = [];
            $ordenesProcesadas = [];
            $contador          = 0;

            while (($fila = fgetcsv($file, 0, $delimitador)) !== FALSE) {
                // Permite cargar archivos aunque solo traigan hasta Cantidad (6 columnas) sin Costo ni Subtotal
                if (count($fila) < 6 || empty(trim($fila[0] ?? ''))) {
                    continue;
                }

                $idFila        = preg_replace('/^\xEF\xBB\xBF/', '', trim($fila[0]));
                $ordenOriginal = trim($fila[1] ?? '');

                $ordenLimpia = substr(preg_replace('/[^0-9]/', '', $ordenOriginal), 0, 8);
                if (!empty($ordenLimpia)) {
                    $ordenesProcesadas[$ordenLimpia] = true;
                }

                $descripcionRaw = mb_convert_encoding(trim($fila[2] ?? ''), 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
                $descripcion    = trim(preg_replace('/\s+/', ' ', str_replace(["\r\n", "\r", "\n", "\t", ";", ","], ' ', $descripcionRaw)));

                $cantidadVal = floatval(str_replace([',', 'Q', '$', ' '], '', $fila[5] ?? '0'));
                $costoVal    = floatval(str_replace([',', 'Q', '$', ' '], '', $fila[7] ?? '0'));
                $subtotalRaw = trim($fila[8] ?? '');
                $subtotalVal = ($subtotalRaw !== '')
                    ? floatval(str_replace([',', 'Q', '$', ' '], '', $subtotalRaw))
                    : round($cantidadVal * $costoVal, 2);

                $loteDatos[] = [
                    'id'               => $idFila,
                    'Orden_Trabajo'    => $ordenOriginal,
                    'fkTienda'         => $fkTienda,
                    'Descripcion'      => $descripcion ?: null,
                    'Id_Contratista'   => trim($fila[3] ?? '') ?: null,
                    'Id_Servicio'      => trim($fila[4] ?? ''),
                    'Cantidad'         => $cantidadVal,
                    'Centro_Mano_Obra' => trim($fila[6] ?? '') ?: null,
                    'COSTO'            => $costoVal,
                    'SUBTOTAL'         => $subtotalVal,
                    'TECNO'            => trim($fila[9] ?? '') ?: null,
                    'created_at'       => now(),
                    'updated_at'       => now()
                ];

                $contador++;

                if (count($loteDatos) === 500) {
                    $this->ejecutarUpsert($loteDatos);
                    $loteDatos = [];
                }
            }

            if (count($loteDatos) > 0) {
                $this->ejecutarUpsert($loteDatos);
            }

            fclose($file);

            session(['ultimas_ordenes_importadas' => array_keys($ordenesProcesadas)]);

            return redirect()->back()->with('success', "Se cargaron y actualizaron {$contador} registros exitosamente en la tienda #{$fkTienda}.");

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error al procesar el archivo: ' . $e->getMessage());
        }
    }

    public function exportarConcili0acion(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        try {
            $tiendaId       = session('user_fkTienda', 0);
            $ordenesFiltro  = session('ultimas_ordenes_importadas', []);
            $puedeVerMontos = auth()->user()->can('ver-montos-conciliacion');

            if (empty($ordenesFiltro)) {
                return redirect()->back()->with('error', 'No hay registros recientes en la sesión para exportar. Por favor, sube un archivo CSV primero.');
            }

            $lang              = $request->server('HTTP_ACCEPT_LANGUAGE');
            $delimitadorSalida = (strpos($lang, 'es') !== false) ? ";" : ",";

            $listaOrdenesSql = implode(',', array_map(function ($item) {
                return "'" . addslashes($item) . "'";
            }, $ordenesFiltro));

            $reporte = DB::select("
                SELECT 
                    base_cruce.Orden,
                    base_cruce.SKU,
                    IFNULL(cat.Descripcion, 'Sin Descripción en Catálogo') AS Descripcion_Mamo,
                    base_cruce.Cantidad_OT,
                    base_cruce.Cantidad_PT,
                    (base_cruce.Cantidad_OT - base_cruce.Cantidad_PT) AS Diferencia_Cantidad,
                    base_cruce.Costo_OT,
                    base_cruce.Costo_PT,
                    (base_cruce.Costo_OT - base_cruce.Costo_PT) AS Diferencia_Costo,
                    base_cruce.Subtotal_OT,
                    base_cruce.Subtotal_PT,
                    (base_cruce.Subtotal_OT - base_cruce.Subtotal_PT) AS Diferencia_Subtotal,
                    CASE 
                        WHEN base_cruce.Subtotal_OT = 0 AND ABS(base_cruce.Cantidad_OT - base_cruce.Cantidad_PT) < 0.01 THEN '✅ Conciliado Perfecto'
                        WHEN ABS(base_cruce.Cantidad_OT - base_cruce.Cantidad_PT) < 0.01 
                             AND ABS(base_cruce.Subtotal_OT - base_cruce.Subtotal_PT) < 0.01 THEN '✅ Conciliado Perfecto'
                        WHEN base_cruce.Cantidad_PT = 0 THEN '⚠️ No Registrado en PagoTécnico'
                        WHEN base_cruce.Cantidad_OT = 0 THEN '⚠️ No Registrado en Mano de Obra'
                        ELSE '❌ Discrepancia en Valores'
                    END AS Estado_Conciliacion
                FROM (
                    SELECT 
                        Orden_Llave AS Orden,
                        SKU_Llave AS SKU,
                        SUM(Cant_OT) AS Cantidad_OT,
                        SUM(Cant_PT) AS Cantidad_PT,
                        MAX(Cos_OT) AS Costo_OT,
                        MAX(Cos_PT) AS Costo_PT,
                        SUM(Sub_OT) AS Subtotal_OT,
                        SUM(Sub_PT) AS Subtotal_PT
                    FROM (
                        SELECT 
                            LEFT(REGEXP_REPLACE(TRIM(Orden_Trabajo), '[^0-9]', ''), 8) AS Orden_Llave,
                            TRIM(Id_Servicio) AS SKU_Llave,
                            Cantidad AS Cant_OT, 0 AS Cant_PT,
                            COSTO AS Cos_OT, 0 AS Cos_PT,
                            SUBTOTAL AS Sub_OT, 0 AS Sub_PT
                        FROM ordenes_trabajo
                        WHERE fkTienda = {$tiendaId}

                        UNION ALL

                        SELECT 
                            LEFT(REGEXP_REPLACE(TRIM(pt.Orden), '[^0-9]', ''), 8) AS Orden_Llave,
                            TRIM(pt.SKU) AS SKU_Llave,
                            0 AS Cant_OT, pt.Cantidad AS Cant_PT,
                            0 AS Cos_OT, IFNULL(mamo.CATEGORIACOBRO, pt.COSTOPAGO) AS Cos_PT,
                            0 AS Sub_OT, (pt.Cantidad * IFNULL(mamo.CATEGORIACOBRO, pt.COSTOPAGO)) AS Sub_PT
                        FROM pagotecnico pt
                        LEFT JOIN (
                            SELECT SKU, MAX(CATEGORIACOBRO) AS CATEGORIACOBRO 
                            FROM MaterialManoObra 
                            WHERE fkTienda = {$tiendaId}
                            GROUP BY SKU
                        ) mamo ON TRIM(pt.SKU) = TRIM(mamo.SKU)
                        WHERE pt.Status IN ('S', 'C')
                          AND pt.fkTienda = {$tiendaId}
                    ) universo_plano
                    GROUP BY Orden_Llave, SKU_Llave
                ) base_cruce
                LEFT JOIN (
                    SELECT SKU, MAX(Descripcion) AS Descripcion
                    FROM MaterialManoObra
                    WHERE fkTienda = {$tiendaId}
                    GROUP BY SKU
                ) cat ON TRIM(base_cruce.SKU) = TRIM(cat.SKU)
                WHERE base_cruce.Orden IN ($listaOrdenesSql)
                ORDER BY Estado_Conciliacion DESC, base_cruce.Orden ASC
            ");

            $file = fopen('php://temp', 'r+');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

        $cabeceras = [
            'Orden (8 Dígitos)',
            'SKU / Servicio',
            'Descripción Catálogo',
            'Cant. Importada (OT)',
            'Cant. PagoTécnico (PT)',
            'Diferencia Cantidad',
        ];

        if ($puedeVerMontos) {
            $cabeceras = array_merge($cabeceras, [
                'Costo Importado (OT) (Q)',
                'Costo PagoTécnico (MAMO) (Q)',
                'Diferencia Costo (Q)',
                'Subtotal Importado (OT) (Q)',
                'Subtotal PagoTécnico (PT) (Q)',
                'Diferencia Subtotal (Q)',
            ]);
        }

        $cabeceras[] = 'Estado Conciliación';


            fputcsv($file, $cabeceras, $delimitadorSalida);

            foreach ($reporte as $row) {
        $filaCsv = [
            $row->Orden,
            $row->SKU,
            $row->Descripcion_Mamo, // o $descripcionLimpia
            number_format($row->Cantidad_OT, 2, '.', ''),
            number_format($row->Cantidad_PT, 2, '.', ''),
            number_format($row->Diferencia_Cantidad, 2, '.', ''),
        ];

        if ($puedeVerMontos) {
            $filaCsv = array_merge($filaCsv, [
                number_format($row->Costo_OT, 2, '.', ''),
                number_format($row->Costo_PT, 2, '.', ''),
                number_format($row->Diferencia_Costo, 2, '.', ''),
                number_format($row->Subtotal_OT, 2, '.', ''),
                number_format($row->Subtotal_PT, 2, '.', ''),
                number_format($row->Diferencia_Subtotal, 2, '.', ''),
            ]);
        }

        $filaCsv[] = $row->Estado_Conciliacion;


                fputcsv($file, $filaCsv, $delimitadorSalida);
            }

            rewind($file);
            $csvContent = stream_get_contents($file);
            fclose($file);

            $fileName = 'Reporte_Conciliacion_Archivo_Actual_' . date('Y-m-d_H-i') . '.csv';

            return response($csvContent, 200, [
                "Content-Type"        => "text/csv; charset=UTF-8",
                "Content-Disposition" => "attachment; filename=\"$fileName\"",
                "Pragma"              => "no-cache",
                "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
                "Expires"             => "0"
            ]);

        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al exportar el archivo actual: ' . $e->getMessage());
        }
    }

    public function extraccionMasivaCSV(Request $request)
    {
        $request->validate([
            'csv_ordenes' => 'required|file|mimes:csv,txt'
        ]);

        set_time_limit(0);
        ini_set('memory_limit', '512M');

        try {
            $tiendaId       = session('user_fkTienda') ?? auth()->user()->fkTienda ?? 1;
            $puedeVerMontos = auth()->user()->can('ver-montos-conciliacion');

            $path               = $request->file('csv_ordenes')->getRealPath();
            $fileInput          = fopen($path, 'r');
            $delimitadorEntrada = $this->detectarSeparadorCSV($fileInput);

            $ordenesFiltro = [];
            while (($fila = fgetcsv($fileInput, 0, $delimitadorEntrada)) !== FALSE) {
                if (isset($fila[0])) {
                    $ordenLimpia = substr(preg_replace('/[^0-9]/', '', trim($fila[0])), 0, 8);
                    if (!empty($ordenLimpia)) {
                        $ordenesFiltro[$ordenLimpia] = true;
                    }
                }
            }
            fclose($fileInput);

            if (empty($ordenesFiltro)) {
                return redirect()->back()->with('error', 'El archivo subido no contiene números de orden válidos.');
            }

            $listaOrdenesSql = implode(',', array_map(function ($item) {
                return "'" . addslashes($item) . "'";
            }, array_keys($ordenesFiltro)));

            $reporte = DB::select("
                SELECT 
                    base_cruce.Orden,
                    base_cruce.SKU,
                    IFNULL(cat.Descripcion, 'Sin Descripción en Catálogo') AS Descripcion_Mamo,
                    base_cruce.Cantidad_OT,
                    base_cruce.Cantidad_PT,
                    (base_cruce.Cantidad_OT - base_cruce.Cantidad_PT) AS Diferencia_Cantidad,
                    base_cruce.Costo_OT,
                    base_cruce.Costo_PT,
                    (base_cruce.Costo_OT - base_cruce.Costo_PT) AS Diferencia_Costo,
                    base_cruce.Subtotal_OT,
                    base_cruce.Subtotal_PT,
                    (base_cruce.Subtotal_OT - base_cruce.Subtotal_PT) AS Diferencia_Subtotal,
                    CASE 
                        WHEN base_cruce.Subtotal_OT = 0 AND ABS(base_cruce.Cantidad_OT - base_cruce.Cantidad_PT) < 0.01 THEN '✅ Conciliado Perfecto'
                        WHEN ABS(base_cruce.Cantidad_OT - base_cruce.Cantidad_PT) < 0.01 
                             AND ABS(base_cruce.Subtotal_OT - base_cruce.Subtotal_PT) < 0.01 THEN '✅ Conciliado Perfecto'
                        WHEN base_cruce.Cantidad_PT = 0 THEN '⚠️ No Registrado en PagoTécnico'
                        WHEN base_cruce.Cantidad_OT = 0 THEN '⚠️ No Registrado en Mano de Obra'
                        ELSE '❌ Discrepancia en Valores'
                    END AS Estado_Conciliacion
                FROM (
                    SELECT 
                        Orden_Llave AS Orden,
                        SKU_Llave AS SKU,
                        SUM(Cant_OT) AS Cantidad_OT,
                        SUM(Cant_PT) AS Cantidad_PT,
                        MAX(Cos_OT) AS Costo_OT,
                        MAX(Cos_PT) AS Costo_PT,
                        SUM(Sub_OT) AS Subtotal_OT,
                        SUM(Sub_PT) AS Subtotal_PT
                    FROM (
                        SELECT 
                            LEFT(REGEXP_REPLACE(TRIM(Orden_Trabajo), '[^0-9]', ''), 8) AS Orden_Llave,
                            TRIM(Id_Servicio) AS SKU_Llave,
                            Cantidad AS Cant_OT, 0 AS Cant_PT,
                            COSTO AS Cos_OT, 0 AS Cos_PT,
                            SUBTOTAL AS Sub_OT, 0 AS Sub_PT
                        FROM ordenes_trabajo
                        WHERE fkTienda = {$tiendaId}
                          AND LEFT(REGEXP_REPLACE(TRIM(Orden_Trabajo), '[^0-9]', ''), 8) IN ($listaOrdenesSql)

                        UNION ALL

                        SELECT 
                            LEFT(REGEXP_REPLACE(TRIM(pt.Orden), '[^0-9]', ''), 8) AS Orden_Llave,
                            TRIM(pt.SKU) AS SKU_Llave,
                            0 AS Cant_OT, pt.Cantidad AS Cant_PT,
                            0 AS Cos_OT, IFNULL(mamo.CATEGORIACOBRO, pt.COSTOPAGO) AS Cos_PT,
                            0 AS Sub_OT, (pt.Cantidad * IFNULL(mamo.CATEGORIACOBRO, pt.COSTOPAGO)) AS Sub_PT
                        FROM pagotecnico pt
                        LEFT JOIN (
                            SELECT SKU, MAX(CATEGORIACOBRO) AS CATEGORIACOBRO 
                            FROM MaterialManoObra 
                            WHERE fkTienda = {$tiendaId}
                            GROUP BY SKU
                        ) mamo ON TRIM(pt.SKU) = TRIM(mamo.SKU)
                        WHERE pt.Status IN ('S', 'C')
                          AND pt.fkTienda = {$tiendaId}
                          AND LEFT(REGEXP_REPLACE(TRIM(pt.Orden), '[^0-9]', ''), 8) IN ($listaOrdenesSql)
                    ) universo_plano
                    GROUP BY Orden_Llave, SKU_Llave
                ) base_cruce
                LEFT JOIN (
                    SELECT SKU, MAX(Descripcion) AS Descripcion
                    FROM MaterialManoObra
                    WHERE fkTienda = {$tiendaId}
                    GROUP BY SKU
                ) cat ON TRIM(base_cruce.SKU) = TRIM(cat.SKU)
                ORDER BY Estado_Conciliacion DESC, base_cruce.Orden ASC
            ");

            $fileOutput = fopen('php://temp', 'r+');
            fprintf($fileOutput, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $delimitadorSalida = ',';

         $cabeceras = [
            'Orden (8 Dígitos)',
            'SKU / Servicio',
            'Descripción Catálogo',
            'Cant. Importada (OT)',
            'Cant. PagoTécnico (PT)',
            'Diferencia Cantidad',
        ];

        if ($puedeVerMontos) {
            $cabeceras = array_merge($cabeceras, [
                'Costo Importado (OT) (Q)',
                'Costo PagoTécnico (MAMO) (Q)',
                'Diferencia Costo (Q)',
                'Subtotal Importado (OT) (Q)',
                'Subtotal PagoTécnico (PT) (Q)',
                'Diferencia Subtotal (Q)',
            ]);
        }

        $cabeceras[] = 'Estado Conciliación';


            fputcsv($fileOutput, $cabeceras, $delimitadorSalida);

            foreach ($reporte as $row) {
                $descripcionLimpia = str_replace(["\r\n", "\r", "\n", "\t", '"', ';', ','], ' ', $row->Descripcion_Mamo ?? '');
                $descripcionLimpia = trim(preg_replace('/\s+/', ' ', $descripcionLimpia));

        $filaCsv = [
            $row->Orden,
            $row->SKU,
            $row->Descripcion_Mamo, // o $descripcionLimpia
            number_format($row->Cantidad_OT, 2, '.', ''),
            number_format($row->Cantidad_PT, 2, '.', ''),
            number_format($row->Diferencia_Cantidad, 2, '.', ''),
        ];

        if ($puedeVerMontos) {
            $filaCsv = array_merge($filaCsv, [
                number_format($row->Costo_OT, 2, '.', ''),
                number_format($row->Costo_PT, 2, '.', ''),
                number_format($row->Diferencia_Costo, 2, '.', ''),
                number_format($row->Subtotal_OT, 2, '.', ''),
                number_format($row->Subtotal_PT, 2, '.', ''),
                number_format($row->Diferencia_Subtotal, 2, '.', ''),
            ]);
        }

        $filaCsv[] = $row->Estado_Conciliacion;


                fputcsv($fileOutput, $filaCsv, $delimitadorSalida);
            }

            rewind($fileOutput);
            $csvContent = stream_get_contents($fileOutput);
            fclose($fileOutput);

            $fileName = 'Extraccion_Conciliacion_Demandada_' . date('Y-m-d_H-i') . '.csv';

            return response($csvContent, 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ]);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Error en extracción masiva: ' . $e->getMessage());
        }
    }

    public function resumenGerencial(Request $request)
    {
        $fkTienda   = (int) (session('user_fkTienda') ?? auth()->user()->fkTienda ?? 1);
        $hoy        = now();
        $inicioDef  = $hoy->day <= 15 ? $hoy->copy()->startOfMonth()->toDateString() : $hoy->copy()->day(16)->toDateString();
        $finDef     = $hoy->day <= 15 ? $hoy->copy()->day(15)->toDateString() : $hoy->copy()->endOfMonth()->toDateString();

        $fechaInicio = $request->input('fecha_inicio', $inicioDef);
        $fechaFin    = $request->input('fecha_fin', $finDef);
        $tecnicoId   = $request->input('tecnico_id');
        $modoFiltro  = 'fechas';
        $ordenesCsv  = [];

        // Listado de técnicos de la tienda para el selector
        $tecnicosLista = DB::table('tecnico as t')
            ->leftJoin('personas as p', 'p.id', '=', 't.fkpersona')
            ->where('t.fkTienda', $fkTienda)
            ->select(
                't.id',
                't.codigo',
                DB::raw("COALESCE(NULLIF(p.razon_social, ''), CONCAT('Técnico #', t.id)) as nombre")
            )
            ->orderBy('nombre')
            ->get();

        // Si el usuario subió un archivo CSV con las órdenes específicas a analizar
        if ($request->isMethod('post') && $request->hasFile('csv_ordenes_resumen')) {
            $request->validate([
                'csv_ordenes_resumen' => 'required|file|mimes:csv,txt',
            ]);

            $path        = $request->file('csv_ordenes_resumen')->getRealPath();
            $file        = fopen($path, 'r');
            $delimitador = $this->detectarSeparadorCSV($file);

            while (($fila = fgetcsv($file, 0, $delimitador)) !== false) {
                if (!empty($fila[0])) {
                    $orden8 = substr(preg_replace('/[^0-9]/', '', trim($fila[0])), 0, 8);
                    if (strlen($orden8) >= 6) {
                        $ordenesCsv[$orden8] = true;
                    }
                }
            }
            fclose($file);

            if (!empty($ordenesCsv)) {
                $modoFiltro = 'csv';
            }
        }

        $listaOrdenes = array_keys($ordenesCsv);

        // 1. Subconsulta de Pago Técnico: Intención de Cobro Técnico (COSTOPAGO) vs. Esperado Empresa (CATEGORIACOBRO)
        // 1. Subconsulta de Pago Técnico: COSTOPAGO ya es el subtotal final de la línea (no se multiplica por Cantidad)
        $subPT = DB::table('pagotecnico as pt')
            ->leftJoin(
                DB::raw("(SELECT TRIM(SKU) as SKU, MAX(CATEGORIACOBRO) as CATEGORIACOBRO FROM MaterialManoObra WHERE fkTienda = {$fkTienda} GROUP BY TRIM(SKU)) as mamo"),
                DB::raw('TRIM(pt.SKU)'),
                '=',
                'mamo.SKU'
            )
            ->where('pt.fkTienda', $fkTienda)
            ->whereIn(DB::raw('TRIM(pt.Status)'), ['S', 'C'])
            ->groupBy(DB::raw("LEFT(REGEXP_REPLACE(TRIM(pt.Orden), '[^0-9]', ''), 8)"))
            ->select([
                DB::raw("LEFT(REGEXP_REPLACE(TRIM(pt.Orden), '[^0-9]', ''), 8) as Orden_8"),
                DB::raw('SUM(pt.Cantidad) as Cant_PT'),
                DB::raw('SUM(COALESCE(pt.COSTOPAGO, 0)) as Monto_Tecnico_PT'),
                DB::raw('SUM(CASE WHEN mamo.CATEGORIACOBRO IS NOT NULL THEN (pt.Cantidad * mamo.CATEGORIACOBRO) ELSE COALESCE(pt.COSTOPAGO, 0) END) as Monto_Esperado_PT'),
            ]);


        // 2. Subconsulta de Órdenes Importadas (Lo que se pagó a la empresa) agrupado por Orden (8 dígitos)
        $subOT = DB::table('ordenes_trabajo')
            ->where('fkTienda', $fkTienda)
            ->groupBy(DB::raw("LEFT(REGEXP_REPLACE(TRIM(Orden_Trabajo), '[^0-9]', ''), 8)"))
            ->select([
                DB::raw("LEFT(REGEXP_REPLACE(TRIM(Orden_Trabajo), '[^0-9]', ''), 8) as Orden_8"),
                DB::raw('SUM(Cantidad) as Cant_OT'),
                DB::raw('SUM(SUBTOTAL) as Monto_Pagado_OT'),
            ]);

        // 3. Consulta principal sobre expedientetecnico (8 dígitos de Orden + Técnico + INNER JOIN con Pago Técnico)
        $query = DB::table('expedientetecnico as et')
            ->leftJoin('tecnico as t', 't.id', '=', 'et.fkTecnico')
            ->leftJoin('personas as p', 'p.id', '=', 't.fkpersona')
            ->joinSub($subPT, 'pt', function ($join) {
                $join->on(DB::raw("LEFT(REGEXP_REPLACE(TRIM(et.Orden), '[^0-9]', ''), 8)"), '=', 'pt.Orden_8');
            })
            ->leftJoinSub($subOT, 'ot', function ($join) {
                $join->on(DB::raw("LEFT(REGEXP_REPLACE(TRIM(et.Orden), '[^0-9]', ''), 8)"), '=', 'ot.Orden_8');
            })
            ->where('et.fkTienda', $fkTienda);

        if (!empty($tecnicoId)) {
            $query->where('et.fkTecnico', (int) $tecnicoId);
        }

        if ($modoFiltro === 'csv') {
            $query->whereIn(DB::raw("LEFT(REGEXP_REPLACE(TRIM(et.Orden), '[^0-9]', ''), 8)"), $listaOrdenes);
        } else {
            $query->whereNotNull('et.FECHAINSTALACION')
                  ->whereBetween(DB::raw('DATE(et.FECHAINSTALACION)'), [$fechaInicio, $fechaFin]);
        }

        $detalleOrdenes = $query
            ->groupBy(
                DB::raw("LEFT(REGEXP_REPLACE(TRIM(et.Orden), '[^0-9]', ''), 8)"),
                'pt.Cant_PT',
                'pt.Monto_Tecnico_PT',
                'pt.Monto_Esperado_PT',
                'ot.Cant_OT',
                'ot.Monto_Pagado_OT'
            )
            ->select([
                DB::raw("LEFT(REGEXP_REPLACE(TRIM(et.Orden), '[^0-9]', ''), 8) as Orden"),
                DB::raw('MAX(et.NOMBRECLIENTE) as Cliente'),
                DB::raw("MAX(COALESCE(NULLIF(p.razon_social, ''), CONCAT('Técnico #', et.fkTecnico))) as Tecnico"),
                DB::raw('MAX(et.TECNOLOGIA) as Tecnologia'),
                DB::raw('MAX(et.FECHAINSTALACION) as Fecha_Instalacion'),
                DB::raw('COALESCE(pt.Cant_PT, 0) as Cant_PT'),
                DB::raw('COALESCE(ot.Cant_OT, 0) as Cant_OT'),
                DB::raw('COALESCE(pt.Monto_Tecnico_PT, 0) as Cobro_Tecnico'),
                DB::raw('COALESCE(pt.Monto_Esperado_PT, 0) as Esperado_Cobrar'),
                DB::raw('(COALESCE(pt.Monto_Esperado_PT, 0) - COALESCE(pt.Monto_Tecnico_PT, 0)) as Margen_Tecnico_Empresa'),
                DB::raw('COALESCE(ot.Monto_Pagado_OT, 0) as Pagado_Empresa'),
                DB::raw('(COALESCE(ot.Monto_Pagado_OT, 0) - COALESCE(pt.Monto_Esperado_PT, 0)) as Diferencia'),
            ])
            ->orderByDesc('Fecha_Instalacion')
            ->get();

        $totales = [
            'ordenes'        => $detalleOrdenes->count(),
            'cobro_tecnico'  => round($detalleOrdenes->sum('Cobro_Tecnico'), 2),
            'esperado'       => round($detalleOrdenes->sum('Esperado_Cobrar'), 2),
            'margen_empresa' => round($detalleOrdenes->sum('Margen_Tecnico_Empresa'), 2),
            'pagado'         => round($detalleOrdenes->sum('Pagado_Empresa'), 2),
            'diferencia'     => round($detalleOrdenes->sum('Diferencia'), 2),
        ];

        return view('Conciliacion.resumen', compact(
            'detalleOrdenes', 'totales', 'fechaInicio', 'fechaFin', 'tecnicoId', 'tecnicosLista', 'modoFiltro', 'listaOrdenes'
        ));
    }


private function detectarSeparadorCSV($file): string
{
    $separadores = [',', ';', "\t", '|'];
    $conteos = array_fill_keys($separadores, 0);

    $lineasLeidas = 0;
    while (($linea = fgets($file)) !== false && $lineasLeidas < 5) {
        $linea = trim($linea);
        if ($linea === '') {
            continue;
        }
        foreach ($separadores as $sep) {
            $conteos[$sep] += substr_count($linea, $sep);
        }
        $lineasLeidas++;
    }

    rewind($file);

    arsort($conteos);
    $ganador = array_key_first($conteos);

    return ($conteos[$ganador] > 0) ? $ganador : ',';
}
public function descargarFormatoCSV()
{
    return response()->streamDownload(function () {
        $file = fopen('php://output', 'w');

        // BOM UTF-8 para Excel
        fputs($file, "\xEF\xBB\xBF");

        // Cabeceras exactas
        fputcsv($file, [
            'id',
            'Orden_Trabajo',
            'Descripcion',
            'Id_Contratista',
            'Id_Servicio',
            'Cantidad',
            'Centro_Mano_Obra',
            'COSTO',
            'SUBTOTAL',
            'TECNO'
        ], ',');

        // Fila de ejemplo
        fputcsv($file, [
            '1001',
            '12345678',
            'Instalacion servicio',
            'CONT-01',
            'SKU-001',
            '1',
            'CENTRO-01',
            '150.00',
            '150.00',
            'GPON'
        ], ',');

        fclose($file);
    }, 'formato_ordenes_trabajo.csv', [
        'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
}






/**
 * Método de contingencia para evitar el error de ruta inexistente
 */
public function show($id)
{
    // Redirige automáticamente al index para que el sistema no se rompa
    return redirect()->route('conciliacion.index');
}

    /**
     * Procesa la carga masiva del archivo CSV evitando duplicidades mediante UPSERT
     */

    /**
     * Ejecuta la consulta nativa UPSERT para proteger la integridad de la llave primaria 'id'
     */
/**
 * 🚀 FUNCIÓN ACTUALIZADA: Inserta o actualiza los registros amarrados a fkTienda
 */
private function ejecutarUpsert(array $loteDatos)
{
    if (empty($loteDatos)) return;

    // Ejecutamos el Upsert masivo de Eloquent / Query Builder
    DB::table('ordenes_trabajo')->upsert(
        $loteDatos, 
        // 🎯 COLUMNAS DE IDENTIFICACIÓN: 
        // Si el ID ya existe, la base de datos sabrá que debe actualizar en lugar de duplicar
        ['id'], 
        
        // 🎯 COLUMNAS A ACTUALIZAR:
        // Si hay coincidencia de ID, estas son las columnas que refrescarán sus valores en la BD
        [
            'fkTienda',          // 🚀 Guardamos/Aseguramos la tienda correcta en la actualización
            'Orden_Trabajo', 
            'Descripcion', 
            'Id_Contratista', 
            'Id_Servicio', 
            'Cantidad', 
            'Centro_Mano_Obra', 
            'COSTO', 
            'SUBTOTAL', 
            'TECNO', 
            'updated_at'         // Solo actualizamos la fecha de modificación
        ]
    );
}

}
