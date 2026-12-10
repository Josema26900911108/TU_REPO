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
    $fkTienda = session('user_fkTienda') ?? auth()->user()->fkTienda ?? 1;
    $ultimasOrdenes = session('ultimas_ordenes_importadas', []);

    // Consulta base filtrada por tienda desde el inicio para aprovechar índices
    $query = DB::table('ordenes_trabajo as ot')
        ->select([
            DB::raw('LEFT(ot.Orden_Trabajo, 8) as Orden'),
            'ot.Id_Servicio as SKU',
            DB::raw('SUM(ot.Cantidad) as Cantidad_OT'),
            DB::raw('SUM(ot.SUBTOTAL) as Subtotal_OT'),
            DB::raw('COALESCE(pt.Cantidad_PT, 0) as Cantidad_PT'),
            DB::raw('COALESCE(pt.Subtotal_PT, 0) as Subtotal_PT'),
            DB::raw('(SUM(ot.Cantidad) - COALESCE(pt.Cantidad_PT, 0)) as Diferencia_Cantidad'),
            DB::raw('(SUM(ot.SUBTOTAL) - COALESCE(pt.Subtotal_PT, 0)) as Diferencia_Subtotal'),
            DB::raw("CASE 
                WHEN pt.Orden IS NULL THEN '❌ No existe en PagoTécnico'
                WHEN ABS(SUM(ot.SUBTOTAL) - COALESCE(pt.Subtotal_PT, 0)) < 0.01 
                     AND ABS(SUM(ot.Cantidad) - COALESCE(pt.Cantidad_PT, 0)) < 0.01 THEN '✅ Conciliado'
                ELSE '⚠️ Discrepancia'
            END as Estado_Conciliacion")
        ])
        ->where('ot.fkTienda', $fkTienda);

    // Si hay órdenes recién importadas en sesión, limitar solo a esas para respuesta instantánea
    if (!empty($ultimasOrdenes) && !$request->boolean('ver_todo')) {
        $query->whereIn(DB::raw('LEFT(ot.Orden_Trabajo, 8)'), $ultimasOrdenes);
    }
    // Subconsulta pre-agrupada de Pago Técnico filtrada por tienda
    $subPagoTecnico = DB::table('pagotecnico')
        ->select([
            DB::raw('LEFT(Orden, 8) as Orden'),
            'SKU',
            DB::raw('SUM(Cantidad) as Cantidad_PT'),
            DB::raw('SUM(Cantidad * COSTOPAGO) as Subtotal_PT')
        ])
        ->where('fkTienda', $fkTienda)
        ->groupBy(DB::raw('LEFT(Orden, 8)'), 'SKU');


    $reporte = $query
        ->leftJoinSub($subPagoTecnico, 'pt', function ($join) {
            $join->on(DB::raw('LEFT(ot.Orden_Trabajo, 8)'), '=', 'pt.Orden')
                 ->on('ot.Id_Servicio', '=', 'pt.SKU');
        })
        ->groupBy(DB::raw('LEFT(ot.Orden_Trabajo, 8)'), 'ot.Id_Servicio', 'pt.Orden', 'pt.Cantidad_PT', 'pt.Subtotal_PT')
        ->orderByRaw('ABS(SUM(ot.SUBTOTAL) - COALESCE(pt.Subtotal_PT, 0)) DESC')
        ->paginate(25);

    return view('Conciliacion.index', compact('reporte'));
}




/**
 * Procesa la carga masiva del archivo CSV y guarda las órdenes en la sesión
 */
public function importarCSV(Request $request)
{
    $request->validate([
        'archivo_csv' => 'required|file|mimes:csv,txt'
    ]);

    $fkTienda = session('user_fkTienda') ?? auth()->user()->fkTienda ?? 1;

    set_time_limit(0);
    ini_set('memory_limit', '512M');

    try {
        $path = $request->file('archivo_csv')->getRealPath();
        $file = fopen($path, 'r');

        // 1. Detectar automáticamente el separador (, ; \t |)
        $delimitador = $this->detectarSeparadorCSV($file);

        // Omitir la cabecera
        $cabecera = fgetcsv($file, 0, $delimitador);

        $loteDatos = [];
        $ordenesProcesadas = [];
        $contador = 0;

        while (($fila = fgetcsv($file, 0, $delimitador)) !== FALSE) {
            if (count($fila) < 5 || empty(trim($fila[0] ?? ''))) {
                continue;
            }

            $idFila = preg_replace('/^\xEF\xBB\xBF/', '', trim($fila[0]));
            $ordenOriginal = trim($fila[1] ?? '');

            $ordenLimpia = substr(preg_replace('/[^0-9]/', '', $ordenOriginal), 0, 8);
            if (!empty($ordenLimpia)) {
                $ordenesProcesadas[$ordenLimpia] = true;
            }

            // Limpiar codificación UTF-8 y eliminar saltos de línea/tabulaciones que rompen Excel
            $descripcionRaw = mb_convert_encoding(trim($fila[2] ?? ''), 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
            $descripcion = trim(preg_replace('/\s+/', ' ', str_replace(["\r\n", "\r", "\n", "\t", ";", ","], ' ', $descripcionRaw)));

            $loteDatos[] = [
                'id'               => $idFila,
                'Orden_Trabajo'    => $ordenOriginal,
                'fkTienda'         => $fkTienda,
                'Descripcion'      => $descripcion ?: null,
                'Id_Contratista'   => trim($fila[3] ?? '') ?: null,
                'Id_Servicio'      => trim($fila[4] ?? ''),
                'Cantidad'         => floatval(str_replace([',', 'Q', '$', ' '], '', $fila[5] ?? '0')),
                'Centro_Mano_Obra' => trim($fila[6] ?? '') ?: null,
                'COSTO'            => floatval(str_replace([',', 'Q', '$', ' '], '', $fila[7] ?? '0')),
                'SUBTOTAL'         => floatval(str_replace([',', 'Q', '$', ' '], '', $fila[8] ?? '0')),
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
 * Exporta EXCLUSIVAMENTE las órdenes que se subieron en la última sesión de importación
 */
public function exportarConcili0acion(Request $request)
{
    set_time_limit(0);
    ini_set('memory_limit', '512M');

    try {
        // 🚀 RECUPERAR DE SESIÓN: Obtenemos la tienda activa y el filtro de órdenes
        $tiendaId = session('user_fkTienda', 0);
        $ordenesFiltro = session('ultimas_ordenes_importadas', []);

        if (empty($ordenesFiltro)) {
            return redirect()->back()->with('error', 'No hay registros recientes en la sesión para exportar. Por favor, sube un archivo CSV primero.');
        }

        // 🔍 DETECTOR DINÁMICO DE DELIMITADOR DE SALIDA (Para evitar celdas amontonadas en Windows)
        // Si el navegador del usuario está en español, Excel en Windows requiere ";" por defecto
        $lang = $request->server('HTTP_ACCEPT_LANGUAGE');
        $delimitadorSalida = (strpos($lang, 'es') !== false) ? ";" : ",";

        // Convertimos el array de órdenes a un formato seguro para la consulta SQL
        $listaOrdenesSql = implode(',', array_map(function($item) {
            return "'" . addslashes($item) . "'";
        }, $ordenesFiltro));

        // Ejecutamos la consulta inyectando el filtro de tienda en el cruce de raíz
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
                    /* --- BLOQUE A: ARCHIVO IMPORTADO (EXTERNO) --- */
                    SELECT 
                        LEFT(REGEXP_REPLACE(TRIM(Orden_Trabajo), '[^0-9]', ''), 8) AS Orden_Llave,
                        TRIM(Id_Servicio) AS SKU_Llave,
                        Cantidad AS Cant_OT, 0 AS Cant_PT,
                        COSTO AS Cos_OT, 0 AS Cos_PT,
                        SUBTOTAL AS Sub_OT, 0 AS Sub_PT
                    FROM ordenes_trabajo
                    WHERE fkTienda = {$tiendaId}

                    UNION ALL

                    /* --- BLOQUE B: SISTEMA PROPIO (FILTRADO S y C) --- */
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

        // Inicializar el puntero temporal de archivo en memoria RAM
        $file = fopen('php://temp', 'r+');

        // Inyectar el BOM UTF-8 para mantener acentos y emojis legibles en Windows
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

        // 1. Cabeceras utilizando el delimitador dinámico detectado
        fputcsv($file, [
            'Orden (8 Dígitos)', 'SKU / Servicio', 'Descripción Catálogo',
            'Cant. Importada (OT)', 'Cant. PagoTécnico (PT)', 'Diferencia Cantidad',
            'Costo Importado (OT) (Q)', 'Costo PagoTécnico (MAMO) (Q)', 'Diferencia Costo (Q)',
            'Subtotal Importado (OT) (Q)', 'Subtotal PagoTécnico (PT) (Q)', 'Diferencia Subtotal (Q)', 
            'Estado Conciliación'
        ], $delimitadorSalida);

        // 2. Inyección de las filas en el ciclo foreach aplicando el delimitador dinámico
        foreach ($reporte as $row) {
            fputcsv($file, [
                $row->Orden,
                $row->SKU,
                $row->Descripcion_Mamo,
                number_format($row->Cantidad_OT, 2, '.', ''),
                number_format($row->Cantidad_PT, 2, '.', ''),
                number_format($row->Diferencia_Cantidad, 2, '.', ''),
                number_format($row->Costo_OT, 2, '.', ''),
                number_format($row->Costo_PT, 2, '.', ''),
                number_format($row->Diferencia_Costo, 2, '.', ''),
                number_format($row->Subtotal_OT, 2, '.', ''),
                number_format($row->Subtotal_PT, 2, '.', ''),
                number_format($row->Diferencia_Subtotal, 2, '.', ''),
                $row->Estado_Conciliacion
            ], $delimitadorSalida);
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
        $tiendaId = session('user_fkTienda') ?? auth()->user()->fkTienda ?? 1;

        $path = $request->file('csv_ordenes')->getRealPath();
        $fileInput = fopen($path, 'r');

        // Detectar separador de entrada usando tu método auxiliar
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
                    /* BLOQUE A: ARCHIVO IMPORTADO */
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

                    /* BLOQUE B: PAGO TÉCNICO */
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
        fprintf($fileOutput, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8

        $delimitadorSalida = ',';

        fputcsv($fileOutput, [
            'Orden',
            'SKU / Servicio',
            'Descripción Catálogo',
            'Cant. Importada (OT)',
            'Cant. PagoTécnico (PT)',
            'Diferencia Cantidad',
            'Costo Importado (OT) (Q)',
            'Costo PagoTécnico (MAMO) (Q)',
            'Diferencia Costo (Q)',
            'Subtotal Importado (OT) (Q)',
            'Subtotal PagoTécnico (PT) (Q)',
            'Diferencia Subtotal (Q)',
            'Estado Conciliacion'
        ], $delimitadorSalida);

        foreach ($reporte as $row) {
            // Eliminar saltos de línea, tabulaciones, comillas y comas que parten las filas en Excel
            $descripcionLimpia = str_replace(["\r\n", "\r", "\n", "\t", '"', ';', ','], ' ', $row->Descripcion_Mamo ?? '');
            $descripcionLimpia = trim(preg_replace('/\s+/', ' ', $descripcionLimpia));

            fputcsv($fileOutput, [
                $row->Orden,
                $row->SKU,
                $descripcionLimpia,
                number_format($row->Cantidad_OT, 2, '.', ''),
                number_format($row->Cantidad_PT, 2, '.', ''),
                number_format($row->Diferencia_Cantidad, 2, '.', ''),
                number_format($row->Costo_OT, 2, '.', ''),
                number_format($row->Costo_PT, 2, '.', ''),
                number_format($row->Diferencia_Costo, 2, '.', ''),
                number_format($row->Subtotal_OT, 2, '.', ''),
                number_format($row->Subtotal_PT, 2, '.', ''),
                number_format($row->Diferencia_Subtotal, 2, '.', ''),
                $row->Estado_Conciliacion
            ], $delimitadorSalida);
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
