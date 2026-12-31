<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller; // Asegúrate de que esta línea esté presente

use App\Models\Materialmanoobra;
use Illuminate\Http\Request;
use App\Http\Requests\StorePersonaRequest;
use App\Http\Requests\UpdateClienteRequest;
use App\Http\Requests\StoreClienteExistenteRequest;
use App\Models\Cliente;
use App\Models\User;
use App\Models\Documento;
use App\Models\MovimientoMaterial;
use App\Models\MovimientoMateriales;
use App\Models\Persona;
use App\Models\Producto;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\Arbmanoobra;
use App\Models\Treematerialescategoria;
use App\Models\Material_relaciones;

class movimientomaterialesController extends Controller
{
    public function __construct()
    {
        // Aplicar middleware de permisos
        $this->middleware('permission:ver-movimientomateriales', ['only' => ['index']]);
        $this->middleware('permission:crear-movimientomateriales', ['only' => ['create', 'store', 'exist']]);
        $this->middleware('permission:editar-movimientomateriales', ['only' => ['edit', 'update']]);
        $this->middleware('permission:eliminar-movimientomateriales', ['only' => ['destroy']]);

    }

public function index()
{
    DB::connection()->disableQueryLog();

    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $fkTienda = session('user_fkTienda');
    $Estatus = session('user_estatus');

    // 1. Creamos la consulta base con el Join hacia expediente técnico
    $query = DB::table('movimientomateriales') // Asegúrate de que este sea el nombre real de tu tabla
        ->leftJoin('expedientetecnico', 'movimientomateriales.fkExpediente', '=', 'expedientetecnico.id')
        ->select(
            'movimientomateriales.*',
            'expedientetecnico.Orden as numero_orden' // Reemplaza 'numero_orden' por el nombre real de la columna en tu tabla expediente
        );

    // 2. Aplicamos el filtro de seguridad según el Estatus del usuario
    if ($Estatus == 'ER') {
        $MaterialManoObra = $query->get();
    } else {
        $MaterialManoObra = $query->where('movimientomateriales.fkTienda', $fkTienda)->get();
    }

    return view('materialmovorganizaciones.index', compact('MaterialManoObra'));
}

public function exportarKardexMateriales(Request $request)
{
    if (!Auth::check()) return redirect()->route('login');

    $fkTienda = session('user_fkTienda') ?? session('user_fktienda');
    
    // Captura y limpieza de filtros
    $centroFiltro = trim($request->input('centro'));
    $skuFiltro    = trim($request->input('sku'));
    $serieFiltro  = trim($request->input('serie'));

    // ============================================================================
    // CONSULTA BASE CONTABLE DE MOVIMIENTOS CON ACCESO A CATÁLOGOS Y ÓRDENES
    // ============================================================================
    $query = DB::table('movimientomateriales as mm')
        // 1. Cruce para obtener el número de orden de la tabla expedientetecnico
        ->leftJoin('expedientetecnico as et', 'et.id', '=', 'mm.fkExpediente')
        // 2. Cruce para obtener la descripción / nombre del material desde MaterialManoObra
        ->leftJoin('MaterialManoObra as mmo', function($join) use ($fkTienda) {
            $join->on('mmo.SKU', '=', 'mm.SKU')
                 ->where('mmo.fkTienda', '=', $fkTienda);
        })
        ->where('mm.fkTienda', $fkTienda)
        ->select([
            'mm.id',
            'mm.SKU',
            'mmo.Descripcion as nombre_material', // Descripcion obtenida de MaterialManoObra
            'et.orden as numero_orden',          // Campo orden obtenido de expedientetecnico
            'mm.CENTRO',
            'mm.almacen',
            'mm.TIPOMOVIMIENTO',
            'mm.ESTATUS',
            'mm.Naturaleza',
            'mm.cantidad',
            'mm.unidadmedida',
            'mm.COSTO',
            'mm.created_at',
            'mm.Creado_por',
            // Unificación inteligente de la columna serie
            DB::raw("
                CASE 
                    WHEN TRIM(mm.serie) NOT IN ('', '-', '0', 'N/A') THEN TRIM(mm.serie)
                    WHEN TRIM(mm.MAC1) NOT IN ('', '-', '0', 'N/A') THEN TRIM(mm.MAC1)
                    ELSE 'N/A'
                END as serie_unificada
            ")
        ]);

    // Aplicación estricta de filtros dinámicos
    if (!empty($centroFiltro)) {
        $query->where('mm.CENTRO', $centroFiltro);
    }
    if (!empty($skuFiltro)) {
        $query->where('mm.SKU', $skuFiltro);
    }
    if (!empty($serieFiltro)) {
        if (in_array(strtoupper($serieFiltro), ['N/A', '0', '-', ''])) {
            $query->where(function($q) {
                $q->whereNull('mm.serie')
                  ->orWhereIn('mm.serie', ['', '0', '-', 'N/A']);
            });
        } else {
            $query->where('mm.serie', $serieFiltro);
        }
    }

    $movimientos = $query->orderBy('mm.created_at', 'desc')->get();
    // ============================================================================
    // GENERACIÓN DEL EXCEL (FORMATO STREAMING CSV)
    // ============================================================================
    $fileName = 'kardex_movimientos_materiales_' . now()->format('Ymd_His') . '.csv';
    
    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8",
        "Content-Disposition" => "attachment; filename=$fileName",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    // Encabezados contables actualizados
    $columns = [
        'ID Registro', 
        'SKU / Código', 
        'Nombre del Material', 
        'Número de Orden', 
        'Número de Serie / MAC', 
        'Centro', 
        'Almacén', 
        'Tipo Movimiento', 
        'Estatus', 
        'Naturaleza', 
        'Cantidad Flujo', 
        'Unidad', 
        'Costo Unitario', 
        'Costo Total Valorizado', 
        'Fecha Transacción', 
        'Procesado Por'
    ];

    $callback = function() use ($movimientos, $columns) {
        $file = fopen('php://output', 'w');
        
        // BOM UTF-8 para evitar errores de visualización de caracteres en Excel
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados con separador regional punto y coma (Anclaje Visual para Excel)
        fputcsv($file, $columns, ';');

        foreach ($movimientos as $mov) {
            $cantidadFloat = floatval($mov->cantidad);
            $costoFloat = floatval($mov->COSTO);
            
            // Si la naturaleza indica que es un egreso o salida, lo representamos con signo negativo para el Kardex
            $flujoCantidad = ($mov->Naturaleza === 'H' || $cantidadFloat < 0) ? abs($cantidadFloat) * -1 : abs($cantidadFloat);
            $costoTotalValorizado = abs($flujoCantidad) * $costoFloat;

            fputcsv($file, [
                $mov->id,
                $mov->SKU,
                mb_convert_encoding($mov->nombre_material ?? "Material {$mov->SKU}", 'UTF-8', 'UTF-8'), // Inyección del nombre del catálogo
                $mov->numero_orden ?? 'N/A', // Inyección del número de orden de la tabla expedientetecnico
                $mov->serie_unificada,
                $mov->CENTRO,
                $mov->almacen,
                $mov->TIPOMOVIMIENTO ?? 'TRASPASO',
                $mov->ESTATUS,
                $mov->Naturaleza,
                number_format($flujoCantidad, 3, '.', ''),
                $mov->unidadmedida ?? 'PZ',
                number_format($costoFloat, 2, '.', ''),
                number_format($costoTotalValorizado, 2, '.', ''),
                $mov->created_at,
                $mov->Creado_por ?? 'Sistema'
            ], ';');
        }

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}

public function exportarKardexExcelResumen(Request $request)
{
    if (!Auth::check()) return redirect()->route('login');

    $fkTienda = session('user_fkTienda') ?? session('user_fktienda');
    $centroFiltro = trim($request->input('centro'));
    $codigoFiltro = trim($request->input('codigo_producto'));

    // ============================================================================
    // CONSULTA CON CONTABILIZACIÓN MATEMÁTICA REAL (FILTRADA POR STOCK ACTIVO)
    // ============================================================================
    $queryKardex = DB::table('movimiento_materiales as mm')
        ->join('productos as p', 'p.id', '=', 'mm.fkMateriales')
        ->where('mm.fkTienda', $fkTienda)
        ->select([
            'p.id as id',
            'p.codigo as sku',
            'p.nombre as producto',
            'mm.centro',
            // SUMA TOTAL DE ENTRADAS: Unidades activas disponibles cargadas
            DB::raw("SUM(CASE WHEN mm.cantidad > 0 THEN mm.cantidad ELSE 0 END) as total_entradas"),
            // SUMA TOTAL DE SALIDAS: Convertimos remanentes negativos a absolutos si los hubiera en el activo
            DB::raw("SUM(CASE WHEN mm.cantidad < 0 THEN ABS(mm.cantidad) ELSE 0 END) as total_salidas"),
            // STOCK TOTAL NETO REAL: Saldo físico exacto en el almacén o bucket
            DB::raw("SUM(mm.cantidad) as stock_total_neto"),
            // Fecha de la última actividad del registro
            DB::raw("MAX(mm.fecha_contabilizacion) as ultima_actividad")
        ]);

    // Aplicación estricta de filtros opcionales del formulario web
    if (!empty($centroFiltro)) {
        $queryKardex->where('mm.centro', $centroFiltro);
    }
    if (!empty($codigoFiltro)) {
        $queryKardex->where('p.codigo', $codigoFiltro);
    }

    // Agrupamos para consolidar los saldos numéricos por artículo y centro organizativo
    $reporteKardex = $queryKardex->groupBy('p.codigo', 'p.nombre', 'mm.centro',  'p.id')
        ->orderBy('mm.centro')
        ->orderBy('p.codigo')
        ->get();

    // ============================================================================
    // CONFIGURACIÓN DE DESCARGA EN FORMATO EXCEL/CSV
    // ============================================================================
    $fileName = 'resumen_kardex_inventario_' . now()->format('Ymd_His') . '.csv';
    
    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8",
        "Content-Disposition" => "attachment; filename=$fileName",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    $columns = [
        'id',
        'SKU / Código', 
        'Descripción del Producto', 
        'Centro / Almacén',
        'Total Entradas (+)', 
        'Total Salidas (-)', 
        'Stock Total Neto (Disponible)', 
        'Última Actividad'
    ];

    $callback = function() use ($reporteKardex, $columns) {
        $file = fopen('php://output', 'w');
        
        // Inyección del BOM UTF-8 para garantizar compatibilidad nativa con Excel (tildes y eñes)
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados con delimitador regional de punto y coma (;)
        fputcsv($file, $columns, ';');

        // Volcado contable limpio fila por fila
        foreach ($reporteKardex as $fila) {
            fputcsv($file, [
                $fila->id,    
                $fila->sku,
                $fila->producto,
                $fila->centro,
                number_format($fila->total_entradas, 3, '.', ''),
                number_format($fila->total_salidas, 3, '.', ''),
                number_format($fila->stock_total_neto, 3, '.', ''),
                $fila->ultima_actividad
            ], ';');
        }

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}
public function importarmamo(Request $request)
{
    // --- 0. GUARDAS DE ENTORNO ---
    $maxExecOriginal  = ini_get('max_execution_time');
    $memLimitOriginal = ini_get('memory_limit');
    ini_set('max_execution_time', '600');
    ini_set('memory_limit', '512M');

    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $fkTienda      = session('user_fkTienda') ?? session('user_fktienda');
    $nombreUsuario = session('nombreUsuario') ?? 'Sistema SAP';

    $request->validate(['archivo' => 'required|file|mimes:csv,txt']);

    // --- VALIDACIÓN DE TAMAÑO ---
    $tamañoMaximo = 50 * 1024 * 1024; // 50 MB
    if ($request->file('archivo')->getSize() > $tamañoMaximo) {
        return back()->withErrors(['archivo' => 'El archivo excede el tamaño máximo permitido (50 MB).']);
    }

    $rutaArchivo = $request->file('archivo')->getRealPath();
    if ($rutaArchivo === false || !is_readable($rutaArchivo)) {
        return back()->withErrors(['archivo' => 'No se pudo leer el archivo cargado.']);
    }

    // --- 1. ENCODING: rechazo UTF-16, conversión Windows-1252 → UTF-8, limpieza BOM ---
    $contenidoCrudo = file_get_contents($rutaArchivo);
    if ($contenidoCrudo === false || $contenidoCrudo === '') {
        return back()->withErrors(['archivo' => 'El archivo está vacío o no se pudo leer.']);
    }

    if (substr($contenidoCrudo, 0, 2) === "\xFF\xFE" || substr($contenidoCrudo, 0, 2) === "\xFE\xFF") {
        return back()->withErrors(['archivo' => 'El archivo está en UTF-16. Guárdelo como CSV UTF-8.']);
    }

    if (!mb_check_encoding($contenidoCrudo, 'UTF-8')) {
        $encoding = mb_detect_encoding($contenidoCrudo, ['Windows-1252', 'ISO-8859-1'], true);
        if ($encoding) {
            $contenidoCrudo = mb_convert_encoding($contenidoCrudo, 'UTF-8', $encoding);
            file_put_contents($rutaArchivo, $contenidoCrudo);
        }
    }

    if (substr($contenidoCrudo, 0, 3) === "\xEF\xBB\xBF") {
        $contenidoCrudo = substr($contenidoCrudo, 3);
        file_put_contents($rutaArchivo, $contenidoCrudo);
    }

    // --- 2. DETECCIÓN ROBUSTA DE SEPARADOR ---
    $separador = $this->detectarSeparadorRobusto($rutaArchivo);

    $file = fopen($rutaArchivo, 'r');
    if ($file === false) {
        return back()->withErrors(['archivo' => 'No se pudo abrir el archivo para lectura.']);
    }

    // --- 3. LECTURA DE ENCABEZADO (saltando líneas vacías iniciales) ---
    $encabezadoOriginal = false;
    while (($linea = fgetcsv($file, 0, $separador)) !== false) {
        if ($linea === [null] || (count($linea) === 1 && trim((string)$linea[0]) === '')) {
            continue;
        }
        $encabezadoOriginal = $linea;
        break;
    }
    if ($encabezadoOriginal === false) {
        fclose($file);
        return back()->withErrors(['archivo' => 'No se pudo leer el encabezado del archivo.']);
    }

    // --- 4. NORMALIZACIÓN DE ENCABEZADO (NBSP + CRLF + acentos) ---
    $limpiar = static function ($v) {
        return trim(
            str_replace(["\xC2\xA0", "\u{00A0}"], ' ', (string)$v),
            " \t\n\r\0\x0B"
        );
    };

    $encabezado = array_map(function ($item) use ($limpiar) {
        return mb_strtoupper($limpiar($item), 'UTF-8');
    }, $encabezadoOriginal);

    $columnasRequeridas = ['SKU', 'CANTIDAD', 'CENTRO_DESTINO'];
    $faltantes = array_diff($columnasRequeridas, $encabezado);
    if (!empty($faltantes)) {
        fclose($file);
        return back()->withErrors([
            'archivo' => 'Faltan columnas obligatorias en el CSV: ' . implode(', ', $faltantes)
                . '. Columnas detectadas: ' . implode(', ', $encabezado)
        ]);
    }

    $filasRechazadas          = [];
    $insertadosContador       = 0;
    $instaladosContador       = 0;
    $ahora                    = now();
    $registrosEnEsteArchivo   = [];
    $bloqueOperaciones        = [];
    $tamañoBloque             = 250;
    $fila                     = 1; // encabezado es fila 1
    $totalColumnasEncabezado  = count($encabezado);

    // =========================================================================
// PRECARGA DE SKUs VÁLIDOS POR TABLA (3 queries totales, no N+1)
// Se valida el SKU en: arbolmanoobra, treematerialescategoria, MaterialManoObra.
// arbolmaterial se OMITE a propósito (no se valida).
// =========================================================================
$skusValidosPorTabla = [
    'arbolmanoobra'           => [],
    'treematerialescategoria' => [],
    'MaterialManoObra'        => [],
];

foreach (['arbolmanoobra', 'treematerialescategoria'] as $tabla) {
    $skusValidosPorTabla[$tabla] = DB::table($tabla)
        ->where('fkTienda', $fkTienda)
        ->pluck('SKU')
        ->map(fn($s) => trim((string)$s))
        ->filter()
        ->unique()
        ->flip()
        ->all();
}

// MaterialManoObra: solo SKUs con Descripcion no vacía (requisito de negocio)
$skusValidosPorTabla['MaterialManoObra'] = DB::table('MaterialManoObra')
    ->where('fkTienda', $fkTienda)
    ->whereNotNull('Descripcion')
    ->where('Descripcion', '<>', '')
    ->pluck('SKU')
    ->map(fn($s) => trim((string)$s))
    ->filter()
    ->unique()
    ->flip()
    ->all();

    try {
        while (($linea = fgetcsv($file, 0, $separador)) !== false) {
            $fila++;

            // Fila vacía → saltar
            if ($linea === [null] || (count($linea) === 1 && trim((string)$linea[0]) === '')) {
                continue;
            }

            // --- 5. INTEGRIDAD DE COLUMNAS ---
            if (count($linea) !== $totalColumnasEncabezado) {
                $filasRechazadas[] = [
                    'fila'     => $fila,
                    'sku'      => $linea[0] ?? 'N/A',
                    'serie'    => 'N/A',
                    'cantidad' => 'N/A',
                    'motivo'   => "La fila tiene " . count($linea) . " columnas, se esperaban {$totalColumnasEncabezado}. Verifique separador/encoding."
                ];
                continue;
            }

            $data = array_combine($encabezado, $linea);
            if ($data === false) {
                $filasRechazadas[] = [
                    'fila'     => $fila,
                    'sku'      => 'N/A', 'serie' => 'N/A', 'cantidad' => 'N/A',
                    'motivo'   => "No se pudo mapear la fila con el encabezado (columnas duplicadas o vacías en el encabezado)."
                ];
                continue;
            }

            // --- 6. NORMALIZACIÓN DE CELDAS (NBSP + CRLF) ---
            $sku           = $limpiar($data['SKU'] ?? '');
            $serie         = $limpiar($data['SERIE'] ?? '');
            $cantidad      = floatval($data['CANTIDAD'] ?? $data['cantidad'] ?? 0);
            $centroOrigen  = $limpiar($data['CENTRO_ORIGEN'] ?? '');
            $centroDestino = $limpiar($data['CENTRO_DESTINO'] ?? '');

            // --- 7. VALIDACIÓN DE CANTIDAD (positiva y numérica) ---
            if ($sku === '' || !is_numeric($data['CANTIDAD'] ?? null) || $cantidad <= 0) {
                $filasRechazadas[] = [
                    'fila' => $fila, 'sku' => $sku, 'serie' => $serie ?: 'N/A', 'cantidad' => $cantidad,
                    'motivo' => "SKU vacío o cantidad inválida (debe ser numérica y mayor a cero)."
                ];
                continue;
            }

            // --- 8. CENTRO DESTINO OBLIGATORIO ---
            if ($centroDestino === '') {
                $filasRechazadas[] = [
                    'fila' => $fila, 'sku' => $sku, 'serie' => $serie ?: 'N/A', 'cantidad' => $cantidad,
                    'motivo' => "El CENTRO_DESTINO es obligatorio y viene vacío."
                ];
                continue;
            }

            // --- 9. JERARQUÍA DE CENTROS ---
            if ($centroOrigen !== '' && !$this->centroPerteneceATienda($centroOrigen, $fkTienda)) {
                $filasRechazadas[] = [
                    'fila' => $fila, 'sku' => $sku, 'serie' => $serie ?: 'N/A', 'cantidad' => $cantidad,
                    'motivo' => "El CENTRO_ORIGEN '{$centroOrigen}' no pertenece a la organización de esta tienda."
                ];
                continue;
            }
            if (!$this->centroPerteneceATienda($centroDestino, $fkTienda)) {
                $filasRechazadas[] = [
                    'fila' => $fila, 'sku' => $sku, 'serie' => $serie ?: 'N/A', 'cantidad' => $cantidad,
                    'motivo' => "El CENTRO_DESTINO '{$centroDestino}' no pertenece a la organización de esta tienda."
                ];
                continue;
            }

            // --- 10. NORMALIZACIÓN SERIE/MISCELÁNEO ---
            $valoresMiscelaneos = ['N/A', '0', '-', "'", '0.00'];
            $esMiscelaneoCSV    = empty($serie) || in_array($serie, $valoresMiscelaneos, true);
            $serieLimpia        = $esMiscelaneoCSV ? '' : $serie;

            if (!$esMiscelaneoCSV) {
                // 1. Detectar corrupción por guardado ANSI en Excel
                if (strpos($serieLimpia, '?') !== false) {
                    $filasRechazadas[] = [
                        'fila'     => $fila,
                        'sku'      => $sku,
                        'serie'    => $serieLimpia,
                        'cantidad' => $cantidad,
                        'motivo'   => "La serie contiene signos de interrogación ('?'). Guarde el archivo en Excel como 'CSV UTF-8 (delimitado por comas)'."
                    ];
                    continue;
                }

                // 2. Normalizar homóglifos cirílicos (ej. ЗААС -> 3AAC) y pasar a mayúsculas
                $mapaCirilico = [
                    'А' => 'A', 'В' => 'B', 'С' => 'C', 'Е' => 'E', 'Н' => 'H',
                    'К' => 'K', 'М' => 'M', 'О' => 'O', 'Р' => 'P', 'Т' => 'T',
                    'Х' => 'X', 'З' => '3',
                ];
                $serieLimpia = mb_strtoupper(strtr($serieLimpia, $mapaCirilico), 'UTF-8');

                // 3. Validar formato estrictamente alfanumérico (A-Z, 0-9, guiones)
                if (!preg_match('/^[A-Z0-9\-]+$/', $serieLimpia)) {
                    $filasRechazadas[] = [
                        'fila'     => $fila,
                        'sku'      => $sku,
                        'serie'    => $serieLimpia,
                        'cantidad' => $cantidad,
                        'motivo'   => "La serie contiene caracteres no permitidos. Solo se aceptan letras (A-Z) y números (0-9)."
                    ];
                    continue;
                }
            } // <--- VERIFICA QUE ESTA LLAVE ESTÉ PRESENTE

            $data['serie'] = $serieLimpia;

            // --- 11. ESCUDO ANTI-DUPLICADOS EN EL MISMO ARCHIVO ---
            if ($esMiscelaneoCSV) {
                $huellaMovimiento = "{$sku}|{$centroOrigen}|{$centroDestino}|{$cantidad}|{$serieLimpia}|{$fila}";
            } else {
                $huellaMovimiento = "{$sku}|{$centroOrigen}|{$centroDestino}|{$cantidad}|{$serieLimpia}";
            }

            if (in_array($huellaMovimiento, $registrosEnEsteArchivo, true)) {
                $filasRechazadas[] = [
                    'fila' => $fila, 'sku' => $sku, 'serie' => $serieLimpia ?: 'N/A', 'cantidad' => $cantidad,
                    'motivo' => "Registro duplicado explícito dentro del mismo archivo."
                ];
                continue;
            }


            // --- 12. CATÁLOGO MAESTRO ---
            $materialMaestro = DB::table('MaterialManoObra')
                ->where('SKU', $sku)
                ->where('fkTienda', $fkTienda)
                ->select('id', 'Descripcion')
                ->first();

            if (!$materialMaestro || trim((string)$materialMaestro->Descripcion) === '') {
                $filasRechazadas[] = [
                    'fila' => $fila, 'sku' => $sku, 'serie' => $serieLimpia ?: 'N/A', 'cantidad' => $cantidad,
                    'motivo' => "El SKU '{$sku}' no existe en el catálogo maestro (MaterialManoObra) o requiere actualización de datos para la tienda actual."
                ];
                continue;
            }

            // =========================================================================
// REGLA 0: VALIDACIÓN DE CATÁLOGO EN LAS 3 TABLAS REQUERIDAS
//   - arbolmanoobra
//   - treematerialescategoria
//   - MaterialManoObra (con Descripcion no vacía)
// (arbolmaterial se omite a propósito)
// Si falta en alguna(s), se rechaza indicando exactamente cuáles faltan.
// =========================================================================
$tablasFaltantes = [];
foreach ($skusValidosPorTabla as $tabla => $skus) {
    if (!isset($skus[$sku])) {
        $tablasFaltantes[] = $tabla;
    }
}

if (!empty($tablasFaltantes)) {
    $listaFaltantes = implode(', ', $tablasFaltantes);
    $filasRechazadas[] = [
        'fila'     => $fila,
        'sku'      => $sku,
        'serie'    => $serieLimpia ?: 'N/A',
        'cantidad' => $cantidad,
        'motivo'   => "El SKU '{$sku}' no está registrado en las siguientes tablas: {$listaFaltantes}. "
                    . "Debe insertarse en el árbol de materiales (arbolmanoobra, treematerialescategoria) "
                    . "y en MaterialManoObra antes de poder importarlo."
    ];
    continue;
}

            // --- 13. REGLAS DE EQUIPOS CON SERIE REAL ---
            if (!$esMiscelaneoCSV) {
                if ($cantidad > 1) {
                    $filasRechazadas[] = [
                        'fila' => $fila, 'sku' => $sku, 'serie' => $serieLimpia, 'cantidad' => $cantidad,
                        'motivo' => "La cantidad para un equipo con serie no puede ser mayor a 1. Favor de validar el archivo."
                    ];
                    continue;
                }

                // Regla 1: bodega destino
                $registroEnDestino = DB::table('movimientomateriales as mm')
                    ->leftJoin('expedientetecnico as et', 'et.id', '=', 'mm.fkExpediente')
                    ->where('mm.SKU', $sku)
                    ->where('mm.fkTienda', $fkTienda)
                    ->where('mm.serie', '=', $serieLimpia)
                    ->where('mm.CENTRO', '=', $centroDestino)
                    ->whereIn('mm.ESTATUS', ['INSTALADO', 'DISPONIBLE', 'INSTALADO_CERRADO'])
                    ->select('mm.ESTATUS', 'et.Orden')
                    ->first();

                if ($registroEnDestino) {
                    $estatusActual = strtoupper(trim((string)$registroEnDestino->ESTATUS));
                    $motivoRechazo = strpos($estatusActual, 'INSTALADO') !== false
                        ? "La serie ya existe en la bodega destino '{$centroDestino}' con estatus INSTALADO en la orden '" . ($registroEnDestino->Orden ?: 'No Especificada') . "'. No aplica inserción."
                        : "La serie ya existe en la bodega destino '{$centroDestino}' con estatus DISPONIBLE. No aplica inserción.";

                    $filasRechazadas[] = [
                        'fila' => $fila, 'sku' => $sku, 'serie' => $serieLimpia, 'cantidad' => $cantidad,
                        'motivo' => $motivoRechazo
                    ];
                    continue;
                }

                // Regla 2: ya instalado en el sistema
                $ordenInstalacion = DB::table('movimientomateriales as mm')
                    ->join('expedientetecnico as et', 'et.id', '=', 'mm.fkExpediente')
                    ->where('mm.SKU', $sku)
                    ->where('mm.fkTienda', $fkTienda)
                    ->where('mm.ESTATUS', 'LIKE', '%INSTALADO%')
                    ->where('mm.serie', '=', $serieLimpia)
                    ->select('et.Orden')
                    ->first();

                if ($ordenInstalacion) {
                    $filasRechazadas[] = [
                        'fila' => $fila, 'sku' => $sku, 'serie' => $serieLimpia, 'cantidad' => $cantidad,
                        'motivo' => "Ya instalado en la orden '{$ordenInstalacion->Orden}' no aplica inserción. Favor cambiar SKU a uno reciclado o validar serie."
                    ];
                    $instaladosContador++;
                    continue;
                }

                // Regla 3: custodia en bodega origen
                $registroDisponible = DB::table('movimientomateriales as mm')
                    ->where('mm.SKU', $sku)
                    ->where('mm.fkTienda', $fkTienda)
                    ->where('mm.ESTATUS', 'LIKE', '%DISPONIBLE%')
                    ->where('mm.serie', '=', $serieLimpia)
                    ->select('mm.CENTRO')
                    ->first();

                if ($registroDisponible) {
                    $bodegaActualBD = trim((string)$registroDisponible->CENTRO);

                    if ($centroOrigen === '') {
                        $filasRechazadas[] = [
                            'fila' => $fila, 'sku' => $sku, 'serie' => $serieLimpia, 'cantidad' => $cantidad,
                            'motivo' => "El centro origen viene vacío pero la serie ya está registrada en la bodega '{$bodegaActualBD}'. Realice el traslado antes de proceder."
                        ];
                        continue;
                    }
                    if ($centroOrigen !== $bodegaActualBD) {
                        $filasRechazadas[] = [
                            'fila' => $fila, 'sku' => $sku, 'serie' => $serieLimpia, 'cantidad' => $cantidad,
                            'motivo' => "Discrepancia de custodia: el archivo solicita '{$centroOrigen}', pero el sistema registra la serie en '{$bodegaActualBD}'. Realice el traslado primero."
                        ];
                        continue;
                    }
                }
            }

            // --- 14. CUADRE CONTABLE: STOCK Y UBICACIÓN FÍSICA ---
            if ($centroOrigen !== '') {
                $stockDisponible = $this->obtenerStockDisponible($sku, $centroOrigen, $fkTienda, $esMiscelaneoCSV, $serieLimpia);

                if ($esMiscelaneoCSV && $stockDisponible <= 0) {
                    $stockDisponible = DB::table('movimientomateriales')
                        ->where('SKU', $sku)
                        ->where('CENTRO', $centroOrigen)
                        ->where('fkTienda', $fkTienda)
                        ->where('Status', 'I')
                        ->sum('cantidad');
                }

                $stockDisponible = floatval($stockDisponible);

                if ($stockDisponible < $cantidad) {
                    $filasRechazadas[] = [
                        'fila' => $fila, 'sku' => $sku, 'serie' => $serie ?: 'N/A', 'cantidad' => $cantidad,
                        'motivo' => "Stock insuficiente en origen '{$centroOrigen}' (Disponible: " . number_format($stockDisponible, 2, '.', ',') . ")"
                    ];
                    continue;
                }

                if (!$esMiscelaneoCSV) {
                    $ubicacionRealSerie = DB::table('movimientomateriales')
                        ->where('SKU', $sku)
                        ->where('serie', $serieLimpia)
                        ->where('fkTienda', $fkTienda)
                        ->where('Status', 'I')
                        ->value('CENTRO');

                    if ($ubicacionRealSerie && trim((string)$ubicacionRealSerie) !== $centroOrigen) {
                        $filasRechazadas[] = [
                            'fila' => $fila, 'sku' => $sku, 'serie' => $serieLimpia, 'cantidad' => $cantidad,
                            'motivo' => "Descuadre: la serie está activa en '{$ubicacionRealSerie}'. No puede salir de '{$centroOrigen}'."
                        ];
                        continue;
                    }
                }
            }

            // --- 15. ACUMULAR BLOQUE ---
            // CRÍTICO: 'data' => $data es OBLIGATORIO para procesarBloqueTransaccional
            // (ALMACEN, LOTE, MAC1-3, COSTO, TIPO, UNIDADMEDIDA).
            $registrosEnEsteArchivo[] = $huellaMovimiento;
            $bloqueOperaciones[] = [
                'sku'           => $sku,
                'cantidad'      => $cantidad,
                'serie'         => $serieLimpia,
                'centroOrigen'  => $centroOrigen,
                'centroDestino' => $centroDestino,
                'data'          => $data,
                'fila'          => $fila,
            ];

            if (count($bloqueOperaciones) >= $tamañoBloque) {
                // CRÍTICO: pasar $fila como 5º argumento (la firma del método lo exige).
                $insertadosContador += $this->procesarBloqueTransaccional(
                    $bloqueOperaciones, $fkTienda, $nombreUsuario, $ahora, $fila
                );
                $bloqueOperaciones = [];
            }
        }

        if (!empty($bloqueOperaciones)) {
            $insertadosContador += $this->procesarBloqueTransaccional(
                $bloqueOperaciones, $fkTienda, $nombreUsuario, $ahora, $fila
            );
        }

        // --- 16. RESPUESTA ---
        if (!empty($filasRechazadas)) {
            return $this->descargarErroresCSV($filasRechazadas, $insertadosContador, $instaladosContador);
        }

        $msg = "Proceso concluido con éxito. Se cargaron {$insertadosContador} movimientos de material.";
        if ($instaladosContador > 0) {
            $msg .= " Se omitieron {$instaladosContador} equipos por estar en estado INSTALADO.";
        }
        return back()->with('success', $msg);

    } catch (\Illuminate\Database\QueryException $e) {
        return redirect()->to('movimientomateriales/lista')
            ->withInput()
            ->withErrors(['archivo' => 'Error de BD: ' . $e->getMessage()]);
    } catch (\Throwable $e) {
        return redirect()->to('movimientomateriales/lista')
            ->withInput()
            ->withErrors(['archivo' => 'Error crítico: ' . $e->getMessage()]);
    } finally {
        if (is_resource($file)) {
            fclose($file);
        }
        ini_set('max_execution_time', (string)$maxExecOriginal);
        ini_set('memory_limit', (string)$memLimitOriginal);
    }
}

// =========================================================================
// HELPERS PRIVADOS
// =========================================================================

/**
 * Detección robusta de separador: prueba , ; \t | en las primeras 3 líneas
 * y elige el que da el mismo número de columnas en todas + más columnas.
 */
private function detectarSeparadorRobusto(string $rutaArchivo): string
{
    $candidatos = [',', ';', "\t", '|'];
    $mejor = ',';
    $mejorScore = -1;

    foreach ($candidatos as $sep) {
        $fh = fopen($rutaArchivo, 'r');
        if ($fh === false) continue;

        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($fh);

        $conteos = [];
        for ($i = 0; $i < 3; $i++) {
            $l = fgetcsv($fh, 0, $sep);
            if ($l === false || $l === [null]) break;
            if (count($l) === 1 && trim((string)$l[0]) === '') continue;
            $conteos[] = count($l);
        }
        fclose($fh);

        if (count($conteos) < 2) continue;

        $uniforme = count(array_unique($conteos)) === 1;
        $score = ($uniforme ? 100 : 0) + $conteos[0];

        if ($conteos[0] > 1 && $score > $mejorScore) {
            $mejorScore = $score;
            $mejor = $sep;
        }
    }
    return $mejor;
}


/**
 * Stock disponible en un centro para un SKU/serie (o misceláneos si aplica).
 */
// ... primera definición (línea ~500)
private function obtenerStockDisponible(string $sku, string $centro, $fkTienda, bool $esMiscelaneo, string $serieLimpia): float
{
    $query = DB::table('movimientomateriales')
        ->where('SKU', $sku)
        ->where('CENTRO', $centro)
        ->where('fkTienda', $fkTienda)
        ->where('Status', 'I');

    if (!$esMiscelaneo) {
        $query->where('serie', '=', $serieLimpia);
    } else {
        $query->where(function ($q) {
            $q->whereNull('serie')
              ->orWhere('serie', '')
              ->orWhere('serie', '0')
              ->orWhere('serie', '-')
              ->orWhere('serie', "'")
              ->orWhere('serie', 'N/A')
              ->orWhereRaw('TRIM(serie) = ""');
        });
    }

    return floatval($query->sum('cantidad'));
}

/**
 * Descarga CSV de errores detectados (con BOM UTF-8 y separador ';' para Excel).
 */

// =========================================================================
// HELPERS PRIVADOS (auditables y reutilizables)
// =========================================================================

private function detectarSeparador(string $linea): string
{
    $candidatos = [',' => 0, ';' => 0, "\t" => 0, '|' => 0];
    foreach ($candidatos as $sep => $_) {
        $candidatos[$sep] = substr_count($linea, $sep);
    }
    arsort($candidatos);
    $mejor = array_key_first($candidatos);
    return $candidatos[$mejor] > 0 ? $mejor : ',';
}

private function centroPerteneceATienda(string $codigo, $fkTienda): bool
{
    return DB::table('centros_organizacion as co')
        ->join('centro as c', 'c.id', '=', 'co.fkCentro')
        ->where('c.codigo', $codigo)
        ->where(function ($q) use ($fkTienda) {
            $q->where('co.fkTiendaPrincipal', $fkTienda)
              ->orWhere('co.fkTiendaDependiente', $fkTienda);
        })
        ->exists();
}


/**
 * Descarga CSV de errores detectados (con BOM UTF-8 y separador ';' para Excel).
 *
 * El CSV incluye una línea de resumen al inicio con los contadores de insertados
 * e instalados, para que el archivo sea autocontenido y auditable.
 */
private function descargarErroresCSV(array $filasRechazadas, int $insertados, int $instalados)
{
    $fileName = 'Errores_Importacion_ETA_' . date('Y-m-d_H-i') . '.csv';

    $headers = [
        'Content-type'        => 'text/csv; charset=UTF-8',
        'Content-Disposition' => "attachment; filename={$fileName}",
        'Pragma'              => 'no-cache',
        'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
        'Expires'             => '0',
        // Se conservan por si algún cliente los lee vía AJAX/fetch:
        'X-Insertados'        => (string)$insertados,
        'X-Instalados'        => (string)$instalados,
        'X-Rechazados'        => (string)count($filasRechazadas),
    ];

    $callback = function () use ($filasRechazadas, $insertados, $instalados) {
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8 (Excel Windows/Mac)

        // --- Línea 1: RESUMEN (autocontenido para auditoría) ---
        fputcsv($out, [
            'RESUMEN',
            'Insertados: ' . $insertados,
            'Instalados omitidos: ' . $instalados,
            'Rechazados: ' . count($filasRechazadas),
            'Generado: ' . date('Y-m-d H:i:s'),
        ], ';');

        // --- Línea 2: en blanco (separador visual en Excel) ---
        fputcsv($out, [], ';');

        // --- Línea 3: encabezado de la tabla ---
        fputcsv($out, [
            'Fila CSV',
            'SKU',
            'Número de Serie',
            'Cantidad Evaluada',
            'Motivo del Rechazo / Alerta',
        ], ';');

        // --- Filas rechazadas ---
        foreach ($filasRechazadas as $err) {
            fputcsv($out, [
                $err['fila']     ?? '',
                $err['sku']      ?? '',
                $err['serie']    ?? '',
                $err['cantidad'] ?? '',
                $err['motivo']   ?? '',
            ], ';');
        }

        fclose($out);
    };

    return response()->stream($callback, 200, $headers);
}
/**
 * Función auxiliar encargada de procesar el bloque bajo una única transacción de Base de Datos.
 */
private function procesarBloqueTransaccional($bloque, $fkTienda, $nombreUsuario, $ahora, $fila)
{
    $contadorLocal = 0;

    // Cachés locales al bloque (no alteran resultado: los datos no cambian intra-bloque)
    $cacheTecnicos  = [];
    $cacheProductos = [];
    $cacheCostos    = [];

    try {
        DB::transaction(function () use (
            $bloque, $fkTienda, $nombreUsuario, $ahora,
            &$contadorLocal, &$cacheTecnicos, &$cacheProductos, &$cacheCostos
        ) {
            foreach ($bloque as $operacion) {
                $sku      = trim($operacion['sku']);
                $cantidad = floatval($operacion['cantidad']);
                $serieRaw = trim($operacion['serie'] ?? '');
                $numFila  = $operacion['fila'] ?? 1;

                // NORMALIZACIÓN (idéntica al original)
                $centroOrigenRaw = trim($operacion['centroOrigen'] ?? '');
                $centroOrigen    = !empty($centroOrigenRaw) ? strtoupper($centroOrigenRaw) : null;

                if ($centroOrigen === 'S001' || $centroOrigen === 'S0001') {
                    $centroOrigen = 'SE001';
                }

                $centroDestino = strtoupper(trim($operacion['centroDestino'] ?? ''));
                if ($centroDestino === 'S001' || $centroDestino === 'S0001') {
                    $centroDestino = 'SE001';
                }

                $data = $operacion['data'] ?? [];

                // Lista de misceláneos IDÉNTICA al original (sin '0.00')
                $esMiscelaneo = empty($serieRaw)
                    || in_array(strtoupper($serieRaw), ['N/A', '0', '-', "'", 'NULL']);
                $serie = $esMiscelaneo ? '0' : $serieRaw;

                // --- Técnicos con caché (mismo query original) ---
                if (!empty($centroOrigen)) {
                    if (!array_key_exists($centroOrigen, $cacheTecnicos)) {
                        $cacheTecnicos[$centroOrigen] = DB::table('tecnico')
                            ->whereRaw('UPPER(codigo) = ?', [$centroOrigen])
                            ->value('id');
                    }
                    $idTecnicoOrigen = $cacheTecnicos[$centroOrigen];
                } else {
                    $idTecnicoOrigen = null;
                }

                if (!empty($centroDestino)) {
                    if (!array_key_exists($centroDestino, $cacheTecnicos)) {
                        $cacheTecnicos[$centroDestino] = DB::table('tecnico')
                            ->whereRaw('UPPER(codigo) = ?', [$centroDestino])
                            ->value('id');
                    }
                    $idTecnicoDestino = $cacheTecnicos[$centroDestino];
                } else {
                    $idTecnicoDestino = null;
                }

                // docRef: formato ORIGINAL intacto (dmY:H:i:s) para no romper reportes
                $docRef = 'ETA-'
                    . ($idTecnicoOrigen ?? '0') . ";"
                    . ($idTecnicoDestino ?? '0') . ";"
                    . $ahora->format('dmY:H:i:s') . ';';

                // --- Producto con caché (mismo query + misma conversión original) ---
                if (!array_key_exists($sku, $cacheProductos)) {
                    $nombreProducto = null;
                    $productoExistente = \App\Models\Producto::where('codigo', $sku)
                        ->where('fkTienda', $fkTienda)
                        ->select('id', 'nombre')
                        ->first();

                    if ($productoExistente) {
                        $cacheProductos[$sku] = $productoExistente;
                    } else {
                        $materialExiste = \App\Models\Materialmanoobra::where('SKU', $sku)
                            ->where('fkTienda', $fkTienda)
                            ->select('Descripcion', 'id')
                            ->first();

                        if ($materialExiste) {
                            // Comportamiento original: $materialExiste->text (null) ?? Descripcion
                            $nombreProducto = $materialExiste->text ?? $materialExiste->Descripcion;
                        }

                        $cacheProductos[$sku] = \App\Models\Producto::firstOrCreate(
                            ['codigo' => $sku, 'fkTienda' => $fkTienda],
                            [
                                // Conversión de encoding MANTENIDA (deuda técnica documentada)
                                'nombre'           => mb_convert_encoding(
                                    $nombreProducto ?? "Producto $sku",
                                    'UTF-8',
                                    'ISO-8859-1'
                                ),
                                'estado'           => 1,
                                'marca_id'         => 1,
                                'presentacione_id' => 1,
                                'stock'            => 0,
                                'precio_base'      => 0,
                                'stock_minimo'     => 1,
                                'perecedero'       => 0,
                            ]
                        );
                    }
                }
                $producto = $cacheProductos[$sku];

                // --- Costo con caché (mismo `latest()` original) ---
                if (!array_key_exists($sku, $cacheCostos)) {
                    $cacheCostos[$sku] = \App\Models\Materialmanoobra::where('SKU', $sku)
                        ->where('fkTienda', $fkTienda)
                        ->select('COSTOPAGO', 'TIPO', 'unidadmedida', 'CATEGORIACOBRO')
                        ->latest() // IGUAL al original
                        ->first();
                }
                $costoUnidad = $cacheCostos[$sku];

                // Cálculo de costo IDÉNTICO al original
                $costoFinal = ($costoUnidad && $costoUnidad->CATEGORIACOBRO)
                    ? doubleval($costoUnidad->CATEGORIACOBRO)
                    : doubleval($data['COSTO'] ?? 0);

                $posicionFila = str_pad($numFila, 4, '0', STR_PAD_LEFT);

                // =====================================================================
                // 📥 1. HISTORIAL DE SALIDA Y REDUCCIÓN EN ORIGEN
                // =====================================================================
                if (!empty($centroOrigen) && $centroOrigen != $centroDestino) {

                    if ($esMiscelaneo) {
                        $stockOrigenExistente = DB::table('movimientomateriales')
                            ->where('SKU', $sku)
                            ->where('CENTRO', $centroOrigen)
                            ->where('fkTienda', $fkTienda)
                            ->where('Status', 'I')
                            ->where(function ($query) {
                                $query->whereNull('serie')
                                      ->orWhere('serie', '')
                                      ->orWhere('serie', '0')
                                      ->orWhere('serie', 'N/A');
                            })->first();

                        // BLINDAJE 1 (idéntico)
                        if (!$stockOrigenExistente || $stockOrigenExistente->cantidad < $cantidad) {
                            throw new \Exception(
                                "Fila {$numFila}: Stock insuficiente en origen {$centroOrigen} "
                                . "para SKU {$sku}. Se canceló la importación de este bloque."
                            );
                        }
                    } else {
                        $existeSerieOrigen = DB::table('movimientomateriales')
                            ->where('SKU', $sku)
                            ->where('serie', $serie)
                            ->where('CENTRO', $centroOrigen)
                            ->where('fkTienda', $fkTienda)
                            ->where('Status', 'I')
                            ->exists();

                        // BLINDAJE 2 (idéntico)
                        if (!$existeSerieOrigen) {
                            throw new \Exception(
                                "Fila {$numFila}: La serie {$serie} no está disponible "
                                . "en el origen {$centroOrigen}. Se canceló la importación de este bloque."
                            );
                        }
                    }

                    // KARDEX SALIDA (idéntico)
                    \App\Models\MovimientoMateriales::create([
                        'fkTienda'              => $fkTienda,
                        'fkMateriales'          => $producto->id,
                        'contrata'              => $idTecnicoOrigen,
                        'clase_movimiento'      => '311',
                        'cantidad'              => $cantidad * -1,
                        'referencia'            => 'SALIDA TRASLADO SERIE: ' . ($serieRaw ?: 'N/A')
                                                   . ' | AL DESTINO ' . $centroDestino,
                        'tipo_movimiento'       => 'TRASPASO_SALIDA',
                        'documento_material'    => $docRef,
                        'posicion_documento'    => $posicionFila,
                        'fecha_contabilizacion' => $ahora->format('Y-m-d'),
                        'almacen'               => $data['ALMACEN'] ?? 'ALMA',
                        'centro'                => $centroOrigen,
                        'unidad_medida_base'    => $data['UNIDADMEDIDA'] ?? 'PZ',
                        'origen_uso'            => 'traslado_entre_bodegas',
                    ]);
Log::info('DEBUG MAMO', [
    'sku'          => $sku,
    'producto_id'  => $producto->id ?? 'NULL',
    'producto_exists' => $producto->exists ?? 'NULL',
    'producto_wasRecentlyCreated' => $producto->wasRecentlyCreated ?? 'NULL',
    'fkMateriales_pasado' => $producto->id ?? 'NULL',
    'existe_en_bd' => \App\Models\Producto::find($producto->id ?? 0) ? 'SI' : 'NO',
]);
                    // ACTUALIZACIÓN 1: INVENTARIO ORIGEN (idéntico)
                    if (!$esMiscelaneo) {
                        $updOrigen = DB::table('movimientomateriales')
                            ->where('SKU', $sku)
                            ->where('serie', $serie)
                            ->where('CENTRO', $centroOrigen)
                            ->where('fkTienda', $fkTienda)
                            ->where('Status', 'I')
                            ->update([
                                'ESTATUS'    => 'TRASLADADO',
                                'Status'     => 'T',
                                'COSTO'      => $costoFinal,
                                'updated_at' => $ahora,
                            ]);

                        // Comportamiento ORIGINAL: solo aborta si === false
                        if ($updOrigen === false) {
                            throw new \Exception(
                                "Fila {$numFila}: Falló la actualización de inventario "
                                . "en origen {$centroOrigen}."
                            );
                        }
                        // Auditoría NO invasiva: si no afectó filas, se registra pero NO se aborta
                        if ($updOrigen === 0) {
                            Log::warning('Importación ETA: update origen sin filas afectadas', [
                                'fila'   => $numFila,
                                'sku'    => $sku,
                                'serie'  => $serie,
                                'centro' => $centroOrigen,
                            ]);
                        }
                    } else {
                        $nuevaCantidad = $stockOrigenExistente->cantidad - $cantidad;
                        $updOrigen = DB::table('movimientomateriales')
                            ->where('id', $stockOrigenExistente->id)
                            ->update([
                                'cantidad'   => $nuevaCantidad <= 0 ? 0 : $nuevaCantidad,
                                'ESTATUS'    => $nuevaCantidad <= 0 ? 'TRASLADADO' : $stockOrigenExistente->ESTATUS,
                                'Status'     => $nuevaCantidad <= 0 ? 'T' : 'I',
                                'updated_at' => $ahora,
                            ]);

                        if ($updOrigen === false) {
                            throw new \Exception(
                                "Fila {$numFila}: Falló la actualización de stock físico "
                                . "en origen {$centroOrigen}."
                            );
                        }
                        if ($updOrigen === 0) {
                            Log::warning('Importación ETA: update stock físico origen sin filas afectadas', [
                                'fila'   => $numFila,
                                'sku'    => $sku,
                                'centro' => $centroOrigen,
                                'id'     => $stockOrigenExistente->id,
                            ]);
                        }
                    }
                }

                // =====================================================================
                // 📤 2. HISTORIAL DE ENTRADA EN DESTINO (KARDEX) — idéntico
                // =====================================================================
                \App\Models\MovimientoMateriales::create([
                    'fkTienda'              => $fkTienda,
                    'fkMateriales'          => $producto->id,
                    'contrata'              => $idTecnicoDestino,
                    'clase_movimiento'      => !empty($centroOrigen) ? '252' : '101',
                    'cantidad'              => $cantidad,
                    'referencia'            => !empty($centroOrigen)
                        ? 'ENTRADA TRASLADO SERIE: ' . ($serieRaw ?: 'N/A') . ' | ORIGEN: ' . $centroOrigen
                        : 'INSERCION INICIAL DE STOCK SERIE: ' . ($serieRaw ?: 'N/A'),
                    'tipo_movimiento'       => !empty($centroOrigen) ? 'TRASPASO_ENTRADA' : 'INSERCION_STOCK',
                    'documento_material'    => $docRef,
                    'posicion_documento'    => $posicionFila,
                    'fecha_contabilizacion' => $ahora->format('Y-m-d'),
                    'centro'                => $centroDestino,
                    'almacen'               => $data['ALMACEN'] ?? 'ALMA',
                    'unidad_medida_base'    => $data['UNIDADMEDIDA'] ?? 'PZ',
                    'origen_uso'            => 'traslado_entre_bodegas',
                ]);

                // =====================================================================
                // ⚙️ 3. INVENTARIO ACTIVO EN DESTINO — idéntico
                // =====================================================================
                $esMiscelaneoDestino = empty($serie) || in_array(trim($serie), ['N/A', '0', '-', "'"]);

                $stockDestinoExistente = DB::table('movimientomateriales')
                    ->where('SKU', $sku)
                    ->where('CENTRO', $centroDestino)
                    ->where('fkTienda', $fkTienda)
                    ->where('Status', 'I')
                    ->when(!$esMiscelaneoDestino, function ($q) use ($serie) {
                        return $q->where('serie', $serie);
                    })
                    ->when($esMiscelaneoDestino, function ($q) {
                        return $q->where(function ($sub) {
                            $sub->whereNull('serie')
                                ->orWhere('serie', '')
                                ->orWhere('serie', '0')
                                ->orWhere('serie', 'N/A')
                                ->orWhereRaw('TRIM(serie) = ""');
                        });
                    })->first();

                if ($stockDestinoExistente && $esMiscelaneoDestino) {
                    $updDestino = DB::table('movimientomateriales')
                        ->where('id', $stockDestinoExistente->id)
                        ->update([
                            'cantidad'        => $stockDestinoExistente->cantidad + $cantidad,
                            'COSTO'           => $costoFinal,
                            'Modificado_el'   => $ahora->format('Y-m-d'),   // formato original
                            'Modificado_por'  => $nombreUsuario,
                            'updated_at'      => $ahora,
                        ]);

                    if ($updDestino === false) {
                        throw new \Exception(
                            "Fila {$numFila}: Falló la actualización de stock en destino {$centroDestino}."
                        );
                    }
                    if ($updDestino === 0) {
                        Log::warning('Importación ETA: update destino sin filas afectadas', [
                            'fila'   => $numFila,
                            'sku'    => $sku,
                            'centro' => $centroDestino,
                            'id'     => $stockDestinoExistente->id,
                        ]);
                    }
                } else {
                    $yaExisteSerieEnDestino = !$esMiscelaneoDestino
                        ? DB::table('movimientomateriales')
                            ->where('SKU', $sku)
                            ->where('serie', $serie)
                            ->where('CENTRO', $centroDestino)
                            ->where('fkTienda', $fkTienda)
                            ->where('Status', 'I')
                            ->exists()
                        : false;

                    if (!$yaExisteSerieEnDestino) {

                        $insertDestino = DB::table('movimientomateriales')->insert([
                            'serie'           => $serie,
                            'SKU'             => $sku,
                            'fkTienda'        => $fkTienda,
                            'fkTecnico'       => $idTecnicoDestino,
                            'almacen'         => $data['ALMACEN'] ?? 'ALMA',
                            'Lote'            => $data['LOTE'] ?? 'VALORADO',
                            'MAC1'            => $data['MAC1'] ?? '',
                            'MAC2'            => $data['MAC2'] ?? '',
                            'MAC3'            => $data['MAC3'] ?? '',
                            'COSTO'           => $costoFinal,
                            'TIPO'            => $costoUnidad->TIPO ?? $data['TIPO'] ?? 'DA',
                            'ESTATUS'         => 'DISPONIBLE',
                            'Status'          => 'I',
                            'Naturaleza'      => 'E',
                            'CENTRO'          => $centroDestino,
                            'cantidad'        => $cantidad,
                            'unidadmedida'    => $costoUnidad->unidadmedida ?? $data['UNIDADMEDIDA'] ?? 'PZ',
                            // Valor original: tres espacios (compatibilidad con reportes legacy)
                            'TIPOMOVIMIENTO'  => !empty($centroOrigen) ? '   ' : 'INSERCION',
                            'Modificado_el'   => $ahora->format('Y-m-d'),
                            'Modificado_por'  => $nombreUsuario,
                            'Creado_el'       => $ahora->format('Y-m-d'),
                            'Creado_por'      => $nombreUsuario,
                            'created_at'      => $ahora,
                            'updated_at'      => $ahora,
                        ]);

                        if (!$insertDestino) {
                            throw new \Exception(
                                "Fila {$numFila}: Falló la inserción en movimientomateriales "
                                . "(SKU: {$sku}, Centro: {$centroDestino})."
                            );
                        }
                    } else {
                        throw new \Exception(
                            "Fila {$numFila}: La serie {$serie} ya existe en el destino "
                            . "{$centroDestino}. Se canceló el bloque para evitar duplicados."
                        );
                    }
                }

                $contadorLocal++;
            }
        });

        return $contadorLocal;

    } catch (\Throwable $e) {
        // Log de auditoría: MISMO formato de string que el original + contexto extra como 2º arg
        Log::error(
            'Auditoría: Bloque abortado. Motivo: ' . $e->getMessage()
                . ' | Archivo: ' . $e->getFile()
                . ' | Línea: ' . $e->getLine(),
            [
                'fkTienda'    => $fkTienda,
                'bloque_size' => is_array($bloque) ? count($bloque) : null,
                'exception'   => $e,
            ]
        );

        // Se relanza como Exception genérica IGUAL que el original
        // (el controlador espera este tipo en su catch genérico).
        throw new \Exception(
            'Error de auditoría detectado. Se canceló la importación del bloque '
            . 'para evitar descuadres. Detalle: ' . $e->getMessage()
        );
    }
}


private function procesarLoteConDevolucion($batchData, $nombreUsuario)
{
    $erroresBatch = [];
    $ahora = now();

    foreach ($batchData as $item) {
        // Clonamos el item para asegurar una iteración limpia sin contaminar el lote
        $registro = $item;
        
        $numFila = $registro['num_fila'] ?? 0;
        $centroOrigen = $registro['CENTRO_ORIGEN'] ?? $registro['centro_origen'] ?? null;
        $centroDestino = $registro['CENTRO_DESTINO'] ?? $registro['centro_destino'] ?? null;
        $esSeriado = !empty($registro['serie']);
        $fechaCreadoEl = $registro['Creado_el'] ?? $ahora->format('Y-m-d');

        // Limpieza obligatoria de campos virtuales del CSV para evitar errores de columnas en MySQL
        unset($registro['num_fila']);
        unset($registro['CENTRO_ORIGEN']);
        unset($registro['CENTRO_DESTINO']);
        unset($registro['almacen_destino']);

        if (empty($centroDestino)) {
            $erroresBatch[] = [
                'fila' => $numFila, 'sku' => $registro['SKU'], 'serie' => $registro['serie'] ?? 'N/A',
                'cantidad' => $registro['cantidad'], 'motivo' => 'Rechazado: El CENTRO_DESTINO está vacío en el CSV'
            ];
            continue;
        }

        // =========================================================================
        // REQUERIMIENTO 1: RESOLVER ID DE TÉCNICO SI EL CENTRO PERTENECE A UNO
        // =========================================================================
        $idTecnicoOrigen =  !empty(DB::table('tecnico')->where('codigo', $centroOrigen)->value('id'))  ? $centroOrigen : null;
        $idTecnicoDestino = !empty(DB::table('tecnico')->where('codigo', $centroDestino)->value('id')) ? $centroDestino : null;

        // ==========================================
        // ESCENARIO A: EQUIPOS SERIADOS
        // ==========================================
        if ($esSeriado) {
            // CONTROL ANTI-DUPLICADOS ESTRICTO PARA SERIES (Busca si ya existe activo en el destino hoy)
            $duplicadoSerie = DB::table('movimientomateriales')
                ->where('SKU', $registro['SKU'])
                ->where('serie', $registro['serie'])
                ->where('CENTRO', $centroDestino)
                ->where('Status', 'A')
                ->where('Creado_el', $fechaCreadoEl)
                ->exists();

            if ($duplicadoSerie) {
                $erroresBatch[] = [
                    'fila' => $numFila, 'sku' => $registro['SKU'], 'serie' => $registro['serie'],
                    'cantidad' => $registro['cantidad'], 'motivo' => 'Omitido: El equipo seriado ya se encuentra registrado en el destino para esta fecha'
                ];
                continue;
            }

            // Buscamos el estado activo previo en la tabla técnica para proceder con el traslado
            $ultimoRegistroSeriado = DB::table('movimientomateriales')
                ->where('SKU', $registro['SKU'])
                ->where('serie', $registro['serie'])
                ->where('fkTienda', $registro['fkTienda'])
                ->where('Status', 'A')
                ->orderBy('id', 'desc')
                ->first();

            if ($ultimoRegistroSeriado && is_null($ultimoRegistroSeriado->fkTecnico)) {
                $erroresBatch[] = [
                    'fila' => $numFila, 'sku' => $registro['SKU'], 'serie' => $registro['serie'],
                    'cantidad' => $registro['cantidad'], 'motivo' => 'Rechazado: El equipo seriado ya se encuentra resguardado en Bodega'
                ];
                continue; 
            }

            if ($ultimoRegistroSeriado) {
                DB::table('movimientomateriales')
                    ->where('id', $ultimoRegistroSeriado->id)
                    ->update(['ESTATUS' => 'DEVUELTO', 'Status' => 'I', 'updated_at' => $ahora]);
            }

            // Inserción en tabla técnica
            $registroTecnico = $registro;
            $registroTecnico['CENTRO'] = $centroDestino;
            $registroTecnico['fkTecnico'] = $idTecnicoDestino;
            $registroTecnico['Status'] = 'A';
            DB::table('movimientomateriales')->insert($registroTecnico);

            // Inserción en tabla global
            $registroGlobal = $registro;
            $registroGlobal['CENTRO'] = $centroDestino;
            $registroGlobal['fkTecnico'] = $idTecnicoDestino;
            $registroGlobal['TIPOMOVIMIENTO'] = 'TRASLADO_SERIADO';
            $registroGlobal['Naturaleza'] = 'E';
            $registroGlobal['Status'] = 'A';
            DB::table('movimiento_materiales')->insert($registroGlobal);
        } 
        // ==========================================
        // ESCENARIO B: MATERIALES MISCELÁNEOS
        // ==========================================
        else {
            // Asignamos los tipos de movimiento exactos que usará el sistema
            $movimientoEntradaTipo = 'INGRESO_TRASLADO';
            $movimientoSalidaTipo = 'SALIDA_TRASLADO';

            // Si el CSV no provee Centro de Origen, se asume movimiento directo (usando el TIPOMOVIMIENTO del CSV)
            if (empty($centroOrigen)) {
                $movimientoEntradaTipo = $registro['TIPOMOVIMIENTO'] ?? 'INGRESO_DIRECTO';
            }

            // 1. VALIDACIÓN ANTI-DUPLICADOS CRÍTICA PARA MISCELÁNEOS (Evita dobles inserts)
            // Revisa si ya existe un registro idéntico de entrada en el destino el día de hoy
            $yaExisteIngreso = DB::table('movimiento_materiales')
                ->where('SKU', $registro['SKU'])
                ->where('CENTRO', $centroDestino)
                ->where('cantidad', (double)$registro['cantidad'])
                ->where('TIPOMOVIMIENTO', $movimientoEntradaTipo)
                ->where('Creado_el', $fechaCreadoEl)
                ->exists();

            if ($yaExisteIngreso) {
                $erroresBatch[] = [
                    'fila' => $numFila, 'sku' => $registro['SKU'], 'serie' => 'N/A',
                    'cantidad' => $registro['cantidad'], 'motivo' => 'Omitido: Este movimiento de material ya existe en la base de datos'
                ];
                continue; // Detiene la ejecución de esta fila y pasa a la siguiente
            }

            // --- A. EJECUTAR MOVIMIENTO DE SALIDA (Origen: G817) ---
            if (!empty($centroOrigen)) {
                $movimientoSalida = $registro;
                $movimientoSalida['CENTRO'] = $centroOrigen;
                $movimientoSalida['fkTecnico'] = $idTecnicoOrigen;
                $movimientoSalida['cantidad'] = (double)$registro['cantidad']; 
                $movimientoSalida['TIPOMOVIMIENTO'] = $movimientoSalidaTipo;
                $movimientoSalida['Naturaleza'] = 'S'; 
                $movimientoSalida['Status'] = 'A';
                
                DB::table('movimientomateriales')->insert($movimientoSalida);
                DB::table('movimiento_materiales')->insert($movimientoSalida);
            }

            // --- B. EJECUTAR MOVIMIENTO DE ENTRADA (Destino: 9901) ---
            $movimientoEntrada = $registro;
            $movimientoEntrada['CENTRO'] = $centroDestino;
            $movimientoEntrada['fkTecnico'] = $idTecnicoDestino;
            $movimientoEntrada['cantidad'] = (double)$registro['cantidad'];
            $movimientoEntrada['TIPOMOVIMIENTO'] = $movimientoEntradaTipo;
            $movimientoEntrada['Naturaleza'] = 'E'; 
            $movimientoEntrada['Status'] = 'A';
            
            DB::table('movimientomateriales')->insert($movimientoEntrada);
            DB::table('movimiento_materiales')->insert($movimientoEntrada);
        }
    }

    return $erroresBatch;
}


private function descargarReporteErrores($errores, $correctos)
{
    $fileName = 'Errores_Importacion_SAP_' . date('Y-m-d_H-i') . '.csv';
    $headers = [
        "Content-type"        => "text/csv; charset=UTF-8",
        "Content-Disposition" => "attachment; filename=$fileName",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

    $callback = function() use ($errores) {
        $file = fopen('php://output', 'w');
        
        // BOM UTF-8 para las tildes en Excel
        fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

        // Columnas explicativas del error
        fputcsv($file, ['Fila CSV Original', 'SKU', 'Serie / Tipo', 'Cantidad Enviada', 'Motivo del Rechazo (SAP Logic)']);

        foreach ($errores as $linea) {
            fputcsv($file, [
                $linea['fila'],
                $linea['sku'],
                $linea['serie'],
                $linea['cantidad'],
                $linea['motivo']
            ]);
        }

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}


public function descargarFormeta()
{
    $headers = [
        "Content-type"        => "text/csv",
        "Content-Disposition" => "attachment; filename=Formato_Movimiento_Materiales.csv",
        "Pragma"              => "no-cache",
        "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
        "Expires"             => "0"
    ];

   $columnas = [
        'SERIE', 'SKU', 'almacen', 'Lote', 'MAC1', 'MAC2', 'MAC3', 
        'ESTATUS', 'COSTO', 'CENTRO_ORIGEN', 'CENTRO_DESTINO', 
        'TIPO', 'unidadmedida', 'TIPOMOVIMIENTO', 'cantidad'
    ];

    $callback = function () use ($columnas) {
        $file = fopen('php://output', 'w');
        
        fputcsv($file, $columnas);

        fputcsv($file, [
            '142878214761', '1005749', 'Almacen Principal', 'LOTE-A1', 
            '00:1A:2B:3C:4D:5E', '', '', 'DF', '150.50', 
            'CENTRO-NORTE', 'CENTRO-SUR', 'DA', 'PZ', 'SALIDA', '1.00'
        ]);

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}


    public function reporteTransito()
{
    $fkTienda = session('user_fkTienda');

    // Buscamos movimientos 641 que no han sido "cerrados" por un 101
    $transito = DB::table('movimiento_materiales as m641')
        ->leftJoin('movimiento_materiales as m101', function($join) {
            $join->on('m101.referencia', '=', 'm641.documento_material')
                 ->where('m101.clase_movimiento', '=', '101');
        })
        ->select(
            'm641.documento_material as guia',
            'm641.fkMateriales',
            'm641.cantidad as cantidad_enviada',
            DB::raw('COALESCE(SUM(m101.cantidad), 0) as cantidad_recibida'),
            DB::raw('(m641.cantidad - COALESCE(SUM(m101.cantidad), 0)) as pendiente')
        )
        ->where('m641.clase_movimiento', '641')
        ->where('m641.fkTienda', $fkTienda)
        ->groupBy('m641.id', 'm641.documento_material', 'm641.fkMateriales', 'm641.cantidad')
        ->having('pendiente', '>', 0) // Solo lo que sigue "volando"
        ->get();

    return view('reportes.transito', compact('transito'));
}

function traslados(){
    $fkTienda = session('user_fkTienda');
    MovimientoMateriales::create([
    'fkTienda' => $fkTienda,
    'fkMateriales' => $productoId,
    'fkLotes' => $loteId,
    'clase_movimiento' => '311',
    'almacen' => 'Bodega Central',
    'almacen_destino' => 'Tienda Norte', // Obligatorio por el Observer
    'cantidad' => 10,
    'documento_material' => 'TRA-' . time(),
    'fecha_contabilizacion' => now(),
]);

}

    public function show($id)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        // Lógica para mostrar un cliente específico
        $cliente = Cliente::find($id);
        return redirect()->route('clientes.index')->with('success', 'Cliente registrado');
    }
    public function create()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $MaterialManoObra = MaterialManoObra::all();
        return view('MaterialManoObra.create', compact('MaterialManoObra'));
    }

    public function storeTraslado(Request $request)
{
    // fkTiendaActual es la que envía, fkTiendaDestino es la que recibe
    $request->validate([
        'producto_id' => 'required',
        'cantidad' => 'required|numeric|min:1',
        'fkTiendaDestino' => 'required'
    ]);

    try {
        DB::beginTransaction();

        $tiendaOrigenId = Auth::user()->fkTienda; // Tienda del usuario logueado
        $productoOrigen = Producto::where('id', $request->producto_id)
                                  ->where('fkTienda', $tiendaOrigenId)
                                  ->firstOrFail();

        if ($productoOrigen->stock < $request->cantidad) {
            return back()->withErrors(['error' => 'Stock insuficiente en origen.']);
        }

        // 1. Descontar Stock Origen
        $productoOrigen->decrement('stock', $request->cantidad);

        // 2. Aumentar o Crear Stock en Destino
        // Buscamos si el producto ya existe en la tienda destino por código
        $productoDestino = Producto::where('codigo', $productoOrigen->codigo)
                                   ->where('fkTienda', $request->fkTiendaDestino)
                                   ->first();

        if ($productoDestino) {
            $productoDestino->increment('stock', $request->cantidad);
        } else {
            // Si no existe, lo clonamos a la nueva tienda
            $productoDestino = $productoOrigen->replicate();
            $productoDestino->fkTienda = $request->fkTiendaDestino;
            $productoDestino->stock = $request->cantidad;
            $productoDestino->save();
        }

        // 3. Registrar en Movimiento_Materiales
        DB::table('movimiento_materiales')->insert([
            'fkTienda' => $tiendaOrigenId,
            'fkMateriales' => $productoOrigen->id,
            'clase_movimiento' => '311', // Código estándar para traslados
            'tipo_movimiento' => 'TRASLADO',
            'origen_uso' => 'traslado_entre_bodegas',
            'cantidad' => $request->cantidad,
            'fecha_contabilizacion' => now(),
            'created_at' => now(),
            'updated_at' => now(),
            // Agrega aquí los campos de 'centro' o 'almacen' según tus modelos de Centros
        ]);

        DB::commit();
        return redirect()->back()->with('success', 'Movimiento realizado con éxito.');

    } catch (\Exception $e) {
        DB::rollBack();
        return redirect()->back()->withErrors(['error' => 'Error: ' . $e->getMessage()]);
    }
}


    public function store(StorePersonaRequest $request)
    {
        try {
            DB::beginTransaction();
            $persona = Persona::create($request->validated());
            $persona->cliente()->create([
                'persona_id' => $persona->id
            ]);
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al registrar cliente: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al registrar el cliente.');
        }

        return redirect()->route('clientes.index')->with('success', 'Cliente registrado');
    }

    public function exist(StoreClienteExistenteRequest $request)
    {
        try {
            DB::beginTransaction();

            // Buscar la persona existente
            $persona = Persona::findOrFail($request->persona_id);

            // Verificar si ya existe en clientes
            if ($persona->cliente) {
                return redirect()->back()->with('error', 'La persona ya está registrada como cliente.');
            }

            // Registrar como cliente
            $persona->cliente()->create(['persona_id' => $persona->id]);
            DB::commit();

            return redirect()->route('clientes.index')->with('success', 'Cliente registrado exitosamente.');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al registrar cliente existente - Persona ID: ' . $request->persona_id . ' - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al registrar el cliente.');
        }
    }

    public function edit(Cliente $cliente)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $cliente->load('persona.documento');
        $documentos = Documento::all();
        return view('cliente.edit', compact('cliente', 'documentos'));
    }

    public function update(UpdateClienteRequest $request, Cliente $cliente)
    {
        try {
            DB::beginTransaction();
            Persona::where('id', $cliente->persona->id)
                ->update($request->validated());
            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error al actualizar cliente: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al actualizar el cliente.');
        }

        return redirect()->route('clientes.index')->with('success', 'Cliente editado');
    }

public function obtenerClientes()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    // Trae solo personas activas que aún no existen en la tabla 'clientes'
    // y agrupa por numero_documento para evitar mostrar duplicados
    $personas = Persona::where('estado', 1)
        ->whereNotIn('id', function ($query) {
            $query->select('persona_id')
                  ->from('clientes')
                  ->whereNotNull('persona_id');
        })
        ->select('id', 'numero_documento', 'razon_social')
        ->groupBy('numero_documento', 'id', 'razon_social')
        ->orderBy('razon_social')
        ->get()
        ->unique('numero_documento')
        ->values();

    return response()->json($personas);
}


    public function listaClientes(Request $request)
    {
          DB::connection()->disableQueryLog();

        $query = Cliente::with('persona')->orderBy('persona.nombre', 'asc');

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->whereHas('persona', function ($q) use ($search) {
                $q->where('nombre', 'like', "%$search%");
            });
        }

        $clientes = $query->paginate(10); // Paginar los resultados
        return response()->json($clientes);
    }

    public function destroy(string $id)
    {
        try {
                            if(!Auth::check()){
            return redirect()->route('login');
        }

            $persona = Persona::findOrFail($id);
            $nuevoEstado = $persona->estado == 1 ? 0 : 1;
            $mensaje = $nuevoEstado == 0 ? 'Cliente desactivado' : 'Cliente reactivado';

            $persona->update(['estado' => $nuevoEstado]);

            return redirect()->route('clientes.index')->with('success', $mensaje);
        } catch (Exception $e) {
            Log::error('Error al cambiar estado del cliente - ID: ' . $id . ' - Error: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al cambiar el estado del cliente.');
        }
    }

    
public function fetchrelacionmovimientosmat(Request $request)
{
 try {
      DB::connection()->disableQueryLog();

        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $fechain = $request->input('fechain', now()->subDays(3)->format('Y-m-d'));
        $fechafin = $request->input('fechafin', now()->addDay()->format('Y-m-d'));
        
        // Capturar el parámetro de búsqueda general
        $search = $request->input('search') ? $request->input('search') : '';

        // 1. Consulta base con el Left Join (usando 'Orden' según tu log de error)
        $query = DB::table('movimientomateriales')
            ->leftJoin('expedientetecnico', 'movimientomateriales.fkExpediente', '=', 'expedientetecnico.id')
            ->select(
                'movimientomateriales.*',
                'expedientetecnico.Orden as numero_orden', // Cambiado a 'Orden' según tu reporte de error
                'expedientetecnico.id as expediente_id'
            )
            ->where('movimientomateriales.fkTienda', $fkTienda)
            ->whereBetween('movimientomateriales.Creado_el', [$fechain, $fechafin]);

        // Filtrado específico por Técnico
        if ($request->has('id') && !empty($request->input('id'))) {
            $query->where('movimientomateriales.fkTecnico', $request->input('id'));
        }

        // Buscador general tipo OR LIKE
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('movimientomateriales.serie', 'LIKE', "%{$search}%")
                  ->orWhere('movimientomateriales.SKU', 'LIKE', "%{$search}%")
                  ->orWhere('movimientomateriales.almacen', 'LIKE', "%{$search}%")
                  ->orWhere('movimientomateriales.Lote', 'LIKE', "%{$search}%")
                  ->orWhere('movimientomateriales.MAC1', 'LIKE', "%{$search}%")
                  ->orWhere('movimientomateriales.MAC2', 'LIKE', "%{$search}%")    
                  ->orWhere('movimientomateriales.MAC3', 'LIKE', "%{$search}%")    
                  ->orWhere('movimientomateriales.ESTATUS', 'LIKE', "%{$search}%")
                  ->orWhere('movimientomateriales.CENTRO', 'LIKE', "%{$search}%")
                  ->orWhere('movimientomateriales.TIPO', 'LIKE', "%{$search}%")
                  ->orWhere('movimientomateriales.TIPOMOVIMIENTO', 'LIKE', "%{$search}%")
                  ->orWhere('movimientomateriales.Creado_por', 'LIKE', "%{$search}%")
                  ->orWhere('expedientetecnico.Orden', 'LIKE', "%{$search}%");
            });
        }

        // 2. SOLUCIÓN AL ERROR DE ORDENAMIENTO:
        // Usamos orderByRaw para procesar correctamente la función IFNULL de la base de datos
        // y evitar que interprete los paréntesis como parte del nombre de la columna.
        $query->orderByRaw('IFNULL(expedientetecnico.Orden, 0) DESC')
              ->orderBy('movimientomateriales.Creado_el', 'DESC');

        // Paginamos de forma limpia
        $movimientos = $query->paginate(15);

        // Si la petición es por AJAX
        if ($request->ajax()) {
            return view('materialmovorganizaciones.tabla.movimientostable', compact('movimientos'))->render();
        }

        return view('movimientos', compact('movimientos'));

    } catch (\Exception $e) {
        return response()->json(['error' => 'Error al filtrar movimientos: ' . $e->getMessage()], 500);
    }
}


public function exportarExcelMovimientos(Request $request)
{
    try {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda') ?? session('user_fktienda');
        
        // CORRECCIÓN: Aseguramos el rango de fechas correcto sin desfasar días de forma innecesaria
        $fechain = $request->input('fechain', now()->subDays(3)->format('Y-m-d'));
        $fechafin = $request->input('fechafin', now()->format('Y-m-d'));
        $search = trim($request->input('search', ''));

        // Construcción de la consulta base
        $query = DB::table('movimientomateriales')
            ->where('fkTienda', $fkTienda)
            ->whereBetween('Creado_el', [$fechain, $fechafin]);

        // Buscador general por texto
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('serie', 'LIKE', "%{$search}%")
                  ->orWhere('SKU', 'LIKE', "%{$search}%")
                  ->orWhere('almacen', 'LIKE', "%{$search}%")
                  ->orWhere('Lote', 'LIKE', "%{$search}%")
                  ->orWhere('ESTATUS', 'LIKE', "%{$search}%")
                  ->orWhere('CENTRO', 'LIKE', "%{$search}%")
                  ->orWhere('TIPO', 'LIKE', "%{$search}%")
                  ->orWhere('TIPOMOVIMIENTO', 'LIKE', "%{$search}%")
                  ->orWhere('Creado_por', 'LIKE', "%{$search}%");
            });
        }

        // Configuración de cabeceras HTTP para la descarga limpia del CSV
        $fileName = 'Reporte_Movimientos_Materiales_' . date('Y-m-d_H-i') . '.csv';
        $headers = [
            "Content-type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        // Generar el archivo mediante streaming usando un cursor perezoso
        $callback = function() use ($query) {
            $file = fopen('php://output', 'w');
            
            // Forzar BOM UTF-8 para compatibilidad total de acentos en Excel
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Cabeceras del CSV
            fputcsv($file, [
                'ID', 'Serie', 'SKU', 'Almacén', 'Lote', 'Cantidad', 'Unidad Medida', 
                'MAC1', 'MAC2', 'MAC3', 'Estatus', 'Costo', 'Centro', 'Tipo', 
                'Tipo Movimiento', 'Naturaleza', 'Status Registro', 'Creado Por', 'Creado El', 'Técnico ID', 'Expediente ID'
            ]);

            // SOLUCIÓN: Usamos ->cursor() en lugar de ->chunk(). Procesa millones de filas usando 0% de memoria RAM.
            foreach ($query->cursor() as $row) {
                fputcsv($file, [
                    $row->id,
                    $row->serie,
                    $row->SKU,
                    $row->almacen,
                    $row->Lote,
                    $row->cantidad,
                    $row->unidadmedida,
                    $row->MAC1,
                    $row->MAC2,
                    $row->MAC3,
                    $row->ESTATUS,
                    $row->COSTO,
                    $row->CENTRO,
                    $row->TIPO,
                    $row->TIPOMOVIMIENTO,
                    $row->Naturaleza,
                    $row->Status,
                    $row->Creado_por,
                    $row->Creado_el ? date('d-m-Y', strtotime($row->Creado_el)) : 'N/A',
                    $row->fkTecnico,
                    $row->fkExpediente
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);

    } catch (\Exception $e) {
        return redirect()->back()->withErrors(['error' => 'Error al exportar: ' . $e->getMessage()]);
    }
}


    public function AutomataValidarMamo(Request $request)
{
      DB::connection()->disableQueryLog();
      
    if(!Auth::check()) return redirect()->route('login');
    $procesados = []; $rastro = [];
    $limite = $request->input('Orden', 10);
    
    $mamoorden = Eta::whereBetween('created_at', [
            Carbon::parse($request->fechaincio)->startOfDay(),
            Carbon::parse($request->fechafin)->endOfDay()
        ])
        ->where('fkTienda', session('user_fkTienda'))->select('Orden')->groupBy('Orden')->limit($limite)->get();

    foreach($mamoorden as $ordenitem) {
        $items = DB::table('ETA')->select('TIPO_DE_SERVICIO', 'CENTRO', 'SKU', DB::raw('SUM(cantidad) as Cantidad'))
                 ->where('fkTienda', session('user_fkTienda'))
                 ->where('Orden', $ordenitem->Orden)->groupBy('SKU', 'CENTRO')->get();

        foreach ($items as $item) {
            $this->ejecutarLogicaInterna($ordenitem->Orden, $item, $procesados, $rastro);
        }
    }

    return $this->descargarCSV($this->quitarDuplicadosPorOrdenYSKU($procesados), 'validaciones_lote.csv');
}

private function ejecutarLogicaInterna($orden, $item, &$procesados, &$rastro)
{
  DB::connection()->disableQueryLog();
$centrosEspeciales = ["'MGG845", "'MGG830", "'G888", "'MGG840","'MJG845", "'MJG830", "'MJG840","'M7G845", "'M7G830", "'M7G840"];
$patronG8 = "G888";

$esEspecial = false;
// Verificamos si es especial (por lista o por patrón 'G8)
if (str_contains($item->CENTRO, $patronG8)) {
    $esEspecial = true;
}

// 1. Aseguramos que el centro se limpie o valide bien
$centroLimpio = "'".$item->TIPO_DE_SERVICIO . substr($item->CENTRO, 1, 4);
$centrosEspeciales = ["'MGG845", "'MGG830", "'MGG840","'MJG845", "'MJG830", "'MJG840","'M7G845", "'M7G830", "'M7G840"];
$patronG8 = "G8";



// Forzamos la detección de especial
$esEspecial = false;
if (str_contains($centroLimpio, $patronG8)) {
    $esEspecial = true;
}

if ($esEspecial) {
    // CONSULTA ESPECÍFICA (Prioridad 1)
    // Usamos selectRaw para añadir una columna 'prioridad'
// 1. Construye la cadena completa incluyendo la comilla que viene en el objeto
$skuConComilla = $item->TIPO_DE_SERVICIO . substr($item->CENTRO, 1, 100) . trim($item->SKU);

if($skuConComilla=="MJG8304018238"){
    $sk="'".$skuConComilla;
}

// 1. CONSULTA ESPECÍFICA (Prioridad 1)
$especifica = Material_relaciones::selectRaw("*, 1 as prioridad")
    ->where('skufinal', 'like', '%' . $skuConComilla . '%')
    ->where('fkTienda', session('user_fkTienda'))
    ->where('minimo', '>=', 1);

    $SKUPAT=trim($item->SKU);
// 2. CONSULTA GENERAL (Prioridad 2)
$general = Material_relaciones::selectRaw("*, 2 as prioridad")
    ->where('depende_SKU', $item->SKU)
    ->where('minimo', '>=', 1)
    ->where('fkTienda', session('user_fkTienda'))
    ->where(function($q) use ($centrosEspeciales, $SKUPAT   ) {
        $q->where(function($subQuery) use ($centrosEspeciales) {
            foreach ($centrosEspeciales as $index => $ce) {
                if ($index === 0) {
                    $subQuery->where('skufinal', 'like', '%' . $ce . '%');
                } else {
                    $subQuery->orWhere('skufinal', 'like', '%' . $ce . '%');
                }
            }
        });
    });


    $ignorarpatron = Material_relaciones::selectRaw("*, 3 as prioridad")
    ->where('skufinal', 'like', '%G888' . trim($item->SKU) . '%')
    ->where('fkTienda', session('user_fkTienda'))
    ->where('minimo', '>=', 1);


// 3. CONSULTA GENERAL TOTAL (Prioridad 2)
$generalTOTAL = Material_relaciones::selectRaw("*, 2 as prioridad")
    ->where('depende_SKU', $item->SKU)
    ->where('fkTienda', session('user_fkTienda'))
    ->where('minimo', '>=', 1)
    ->where(function($q) use ($patronG8, $item) {
        $q->where('skufinal', 'not like', $patronG8 . '%')
          ->where('skufinal', 'not like', $item->SKU . '%')
          ->where('skufinal', '<>', "'G888" . $item->SKU);

    });

// 4. UNIÓN Y ELIMINACIÓN DE DUPLICADOS CON PHP
$relaciones = $especifica->union($general)->union($generalTOTAL)
    ->union($ignorarpatron)
    ->orderBy('prioridad', 'ASC')
    ->orderBy('id', 'ASC')
    ->get()             // Obtenemos todos los registros de la BD ordenados
    ->unique('id');     // Elimina los duplicados conservando siempre la prioridad más alta (1 antes que 2)

// EVALUACIÓN: Si hay prioridad 1, removemos la prioridad 3 de la colección
$resultadoFinal = $relaciones->when($relaciones->contains('prioridad', 1), function ($coleccion) {
    return $coleccion->reject(function ($registro) {
        return $registro->prioridad == 3;
    });
});

} else {
    // Centros normales
    $resultadoFinal = Material_relaciones::where('depende_SKU', $item->SKU)
        ->where('minimo', '>=', 1)
        ->where('fkTienda', session('user_fkTienda'))
        ->where(function($q) use ($centrosEspeciales, $patronG8) {
            foreach ($centrosEspeciales as $ce) {
                $q->where('skufinal', 'not like', '%' . $ce . '%');
            }
            $q->where('skufinal', 'not like', '%' . $patronG8 . '%');
        })
        ->orderBy('id', 'ASC')
        ->get();
}


if ($resultadoFinal->isEmpty()) {
    return;
}


    foreach ($resultadoFinal as $relacion) {
        // 3. Conteo de precisión: Solo cuenta lo que existe en la Orden actual
        $conteo = Material_relaciones::where('depende_SKU', $relacion->SKU)
            ->whereExists(function ($q) use ($orden) {
                $q->select(DB::raw(1))
                  ->from('ETA')
                  ->whereColumn('ETA.SKU', 'material_relaciones.SKU')
                  ->where('ETA.Orden', $orden)
                  ->where('ETA.fkTienda', session('user_fkTienda'));
            })->count();

        // 4. Caso especial: Acumulado de categoría (Máximo 10000)
        if ($relacion->maximo == 10000) {
            $monto = DB::selectOne("
SELECT SUM(e.Cantidad) AS total 
FROM ETA e 
WHERE e.Orden = ? 
  AND e.fkTienda = ?
  -- Filtramos para que el SKU de ETA pertenezca al árbol de categorías correcto
  AND e.SKU IN (
      SELECT DISTINCT tm.SKU 
      FROM treematerialescategoria tm 
      INNER JOIN treematerialescategoria tmc ON tm.padre_id = tmc.id 
      WHERE tmc.SKU = (
          SELECT tmc_sub.SKU 
          FROM treematerialescategoria tm_sub 
          INNER JOIN treematerialescategoria tmc_sub ON tm_sub.padre_id = tmc_sub.id 
          WHERE tm_sub.SKU = ? AND tm_sub.fkTienda = ?
          LIMIT 1
      )
  );
 ", [$orden, session('user_fkTienda'), $item->SKU, session('user_fkTienda')]);
            
            $item->Cantidad = $monto->total ?? 0;
        }

        // 5. Obtener información jerárquica del padre (Treematerialescategoria)
        $padre = DB::table('treematerialescategoria as tm')
            ->join('treematerialescategoria as tmc', 'tm.padre_id', '=', 'tmc.id')
            ->where('tm.SKU', $relacion->SKU)
            ->where('tmc.fkTienda', session('user_fkTienda'))
            ->select('tmc.SKU', 'tmc.nombre', 'tmc.minimo', 'tmc.limite', 'tmc.tipo', 'tmc.valor')
            ->first();

        // 6. Iniciar Autómata Recursivo si encontramos la información del padre
        if ($padre) {
            $this->AutomataRecursivo(
                $relacion->SKU,      // skuActual
                $orden,               // orden
                $conteo,              // recuento
                $item->Cantidad,      // valor
                $relacion->maximo ?? 0,
                $relacion->minimo ?? 0,
                $relacion->formula ?? '',
                $procesados,
                $relacion->tipo_relacion,
                0,                    // val (inicial)
                $rastro,
                $item->SKU,           // skuOrigen
                $relacion->SKU,       // skuOrigenraiz
                0,                    // nivel
                $relacion->skufinal,
                $padre,
                $item->CENTRO,
                $relacion->nombre
            );
        }
    }
}

private function descargarCSV($validaciones, $nombreArchivo)
{
    if (ob_get_level()) ob_end_clean();
    return response()->streamDownload(function () use ($validaciones) {
        $handle = fopen('php://output', 'w');
        fputcsv($handle, ['Orden','SKU_Origen','SKU_Destino','msj','ValorEntrada','Resultado','TipoRelacion','formula','Nivel','skuOrigenraiz','CENTRO','NOMBRE_Destino']);
        foreach ($validaciones as $f) {
            fputcsv($handle, [
                $f->Orden, $f->SKU_Origen, $f->SKU_Destino, $f->msj, 
                $f->ValorEntrada, $f->Resultado, $f->TipoRelacion, $f->formula, 
                $f->Nivel, $f->skuOrigenraiz, $f->CENTRO, $f->NOMBRE_Destino
            ]);
        }
        fclose($handle);
    }, $nombreArchivo);
}

private function quitarDuplicadosPorOrdenYSKU(array $items): array
{
    $unicos = [];

    foreach ($items as $item) {
        // Creamos la clave combinando el Nombre y la Orden como solicitaste
        $clave = $item->NOMBRE_Destino . '_' . $item->Orden. '_' . $item->msj;

        // Si la clave no existe, guardamos el item actual
        if (!isset($unicos[$clave])) {
            $unicos[$clave] = $item;
        } else {
            // LÓGICA DE PRIORIDAD:
            // Si el que ya tenemos guardado NO cumple (Resultado <= 0)
            // pero el nuevo SI cumple (Resultado > 0), lo reemplazamos
            $actualCumple = $unicos[$clave]->Resultado > 0;
            $nuevoCumple = $item->Resultado > 0;

            if (!$actualCumple && $nuevoCumple) {
                $unicos[$clave] = $item;
            }
        }
    }

    return array_values($unicos);
}


public function AutomataRecursivo(
    string $skuActual,
    int $orden,
    int $recuento,
    float $valor,
    float $maximo,
    float $minimo,
    string $formula,
    array &$procesados,
    string $tipoRelacion,
    float $val,
    array &$rastro,
    string $skuOrigen,
    string $skuOrigenraiz,
    int $nivel = 0,
    string $skufinal,
    ?object &$padre,
    string $Centro,
    string $mensaj=''
) {
    try {

      DB::connection()->disableQueryLog();

    // 🛑 CASO BASE 1
    if ($valor <= 0 && $nivel==0) {
        return;
    }
    $cantidad = substr_count($skuOrigen, ".");

  $clave = $orden . '_' . $skuActual. '_' .$skuOrigen . '_' . $skufinal.'_'.$tipoRelacion;
$CANT = substr_count($clave, "01.011007881TRAMO");
      if($CANT>0){
        $a="25188580_34028679_1021133_102113334028679";
    }

if (isset($procesados[$clave])) {
    return; // 🚫 Ya fue procesado este Orden + SKU
}

if (in_array($clave, $rastro)) {
    return; // 🔁 ciclo detectado
}

$rastro[] = $clave;

    if($nivel>($recuento+1) && $tipoRelacion=='calculo' ){
        return;
    }

        $cantidad=0;
    $cantidad = substr_count($skuOrigen, ".");

     if($cantidad>=1){


    $total = DB::selectOne("
SELECT SUM(total_cantidad) AS total
FROM (
    SELECT DISTINCT e.id, e.Cantidad AS total_cantidad
    FROM ETA e
    INNER JOIN treematerialescategoria tm ON e.SKU = tm.SKU
    INNER JOIN treematerialescategoria tmc ON tm.padre_id = tmc.id
    INNER JOIN (
        SELECT DISTINCT tmc.SKU
        FROM treematerialescategoria tm
        INNER JOIN treematerialescategoria tmc ON tm.padre_id = tmc.id
        WHERE tmc.SKU = ?
    ) AS tmcp ON tmc.SKU = tmcp.SKU
    WHERE e.Orden = ? and tmc.fkTienda = ?
) AS subconsulta
", [$skuActual,$orden, session('user_fkTienda')]);
} else{
    $total = DB::selectOne("
SELECT SUM(total_cantidad) AS total
FROM (
    SELECT DISTINCT e.id, e.Cantidad AS total_cantidad
    FROM ETA e
    INNER JOIN treematerialescategoria tm ON e.SKU = tm.SKU
    WHERE e.Orden = ? 
      AND tm.SKU = ?
      AND tm.fkTienda = ?
) AS subconsulta
", [$orden, $skuOrigen, session('user_fkTienda')]);
}

    $valor = $total->total ?? 0;

    $cantidad=0;
    $cantidad = substr_count($skuActual, ".");


    if($cantidad>=1){


    $total = DB::selectOne("
SELECT SUM(total_cantidad) AS total
FROM (
    SELECT DISTINCT e.id, e.Cantidad AS total_cantidad
    FROM ETA e
    INNER JOIN treematerialescategoria tm ON e.SKU = tm.SKU
    INNER JOIN treematerialescategoria tmc ON tm.padre_id = tmc.id
    INNER JOIN (
        SELECT DISTINCT tmc.SKU
        FROM treematerialescategoria tm
        INNER JOIN treematerialescategoria tmc ON tm.padre_id = tmc.id
        WHERE tmc.SKU = ?
    ) AS tmcp ON tmc.SKU = tmcp.SKU
    WHERE e.Orden = ? and tmc.fkTienda = ?
) AS subconsulta
", [$skuActual,$orden, session('user_fkTienda')]);
} else{
    $total = DB::selectOne("
SELECT SUM(total_cantidad) AS total
FROM (
    SELECT DISTINCT e.id, e.Cantidad AS total_cantidad
    FROM ETA e
    INNER JOIN treematerialescategoria tm ON e.SKU = tm.SKU
    WHERE e.Orden = ? 
      AND tm.SKU = ?
      AND tm.fkTienda = ?
) AS subconsulta
", [$orden, $skuActual, session('user_fkTienda')]);
}



    $usado = $total->total ?? 0;

$variables = [
    'minimo' => $minimo ?? 0,
    'maximo' => $maximo ?? 0,
    'valor'  => $valor ?? 0,
    'usado'  => $usado ?? 0,
    'total'  => $nivel ?? 0,
    'valant' => $val ?? 0,
];

if($clave=="25542286_02.15_34033641_02.1534033641UNIDAD_requiere"){
    $a="25188580_34028673_34028677_102113334028679";
}

$resultado=0;
    $resultado = $this->evaluarFormulaexp($formula, $variables);

$resultadoMostrar = $resultado;
$resultado= $resultado == 20000 ? 0 : $resultado;

     if($resultado > 0|| $resultado < 0) {
        if ($tipoRelacion == 'requiere'  || $tipoRelacion == 'incompatible' ) {

                $padrerel = DB::selectOne("
            SELECT distinct e.SKU FROM ETA e
            inner join material_relaciones mr on e.SKU=mr.SKU where e.Orden=? and e.SKU=? and mr.fkTienda=? ;
    ", [$orden, $skuActual, session('user_fkTienda')]);

        if($resultado <> 0){
            $nodo = (object)[
                'Orden'         => $orden,
                'SKU_Origen'    => $skuActual,
                'SKU_Destino'   => $skuOrigen,
                'msj'           => $mensaj,
                'ValorEntrada'  => $valor,
                'Resultado'     => $resultado == 10000 ? $val : $resultado,
                'TipoRelacion'  => $resultado < 0 ? $tipoRelacion . " - Exceso" : $tipoRelacion,
                'formula'       => $formula,
                'Nivel'         => $nivel,
                'children'      => [],
                'skuOrigenraiz' => $skufinal,
                'CENTRO'        => $Centro,
                'claveunica'     => $clave,
                'NOMBRE_Destino' => $padre->nombre ?? "SKU materia analizado ".$tipoRelacion." ".$skuActual,
            ];

            $procesados[$clave] = $nodo;
        }
        elseif($padrerel){
            $nodo = (object)[
                'Orden'         => $orden,
                'SKU_Origen'    => $skuActual,
                'SKU_Destino'   => $skuOrigen,
                'msj'           => $mensaj,
                'ValorEntrada'  => $valor,
                'Resultado'     => $resultado == 10000 ? $val : $resultado,
                'TipoRelacion'  => $resultado < 0 ? $tipoRelacion . " - Exceso" : $tipoRelacion,
                'formula'       => $formula,
                'Nivel'         => $nivel,
                'children'      => [],
                'skuOrigenraiz' => $skufinal,
                'CENTRO'        => $Centro,
                'claveunica'     => $clave,
                'NOMBRE_Destino' => $padre->nombre ?? "SKU materia analizado ".$tipoRelacion." ".$skuActual,
            ];

            $procesados[$clave] = $nodo;
        }


        }


    }

        $relaciones = Material_relaciones::where('skufinal', $skufinal)
    ->orderBy('id', 'ASC')
    ->get();

    $conteo = Material_relaciones::where('skufinal', $skufinal)
    ->count();


    foreach ($relaciones as $relacion) {
$a=$orden.'_'.$relacion->SKU.'_'.$relacion->depende_SKU.'_'.$relacion->skufinal.'_'.$relacion->tipo_relacion;
            if($orden.'_'.$relacion->SKU.'_'.$relacion->depende_SKU.'_'.$relacion->skufinal.'_'.$relacion->tipo_relacion == "25658138_34028704_34028710_40144661001856_calculo"){
        $a=$orden.'_'.$relacion->SKU.'_'.$relacion->depende_SKU.'_'.$relacion->skufinal.'_'.$relacion->tipo_relacion;
    }

    if (in_array($orden.'_'.$relacion->SKU.'_'.$relacion->depende_SKU.'_'.$relacion->skufinal.'_'.$relacion->tipo_relacion, $rastro)) {
    continue; // 🔁 ciclo detectado
}



    $aSKUFILTRO=$clave;
        $tipoRelacion=$relacion->tipo_relacion;

      if($aSKUFILTRO==$orden.'_'.$relacion->SKU.'_'.$relacion->depende_SKU.'_'.$relacion->skufinal.'_'.$relacion->tipo_relacion){
        $a="25188580_34028673_34028677_102113334028679";
  $clave=$orden.'_'.$relacion->SKU.'_'.$relacion->depende_SKU.'_'.$relacion->skufinal;
  $rastro[] = $clave;
    continue; // 🚫 Evitar procesar el mismo nodo en esta ram
    }
$SKUSSS=$relacion->SKU;
    if($tipoRelacion=="calculo" ){
          $padre = DB::selectOne("
            SELECT distinct e.SKU FROM ETA e
            inner join material_relaciones mr on e.SKU=mr.depende_SKU where e.Orden=? and mr.depende_SKU=? and mr.fkTienda=?;
    ", [$orden, $relacion->SKU, session('user_fkTienda')]);

        if (!$padre) {
             $cantidad = substr_count($relacion->depende_SKU, ".");
        if($cantidad==0){
            $cantidad = substr_count($relacion->SKU, ".");
        if($cantidad==0){
             continue;
        }
        }
    }
    }



    // 1️⃣ Obtener SKU padre
    $padre = DB::selectOne("
        SELECT
            tmc.SKU,
            tmc.nombre,
            tmc.minimo,
            tmc.limite,
            tmc.tipo,
            tmc.valor
        FROM treematerialescategoria tm
        INNER JOIN treematerialescategoria tmc
            ON tm.padre_id = tmc.id
        WHERE tm.SKU = ? AND tmc.fkTienda = ?
        LIMIT 1
    ", [$relacion->SKU, session('user_fkTienda')]);

    // 🛑 CASO BASE 2
    if (!$padre) {
        continue;
    }

    if($aSKUFILTRO=="25298449_34025712_4018238_401823834028673_calculo"){
        $a="25188580_34028673_34028677_102113334028679";
    }

        // 🔁 llamada recursiva
        $this->AutomataRecursivo(
            $relacion->SKU,
            $orden,
            $conteo,
            $resultadoMostrar == 20000 ? $val : $resultadoMostrar,
            $relacion->maximo   ?? 0,
            $relacion->minimo   ?? 0,
            $relacion->formula,
            $procesados,
            $relacion->tipo_relacion,
            $resultadoMostrar == 20000 ? $val : $resultadoMostrar,
    $rastro,
    $relacion->depende_SKU,
    $skuOrigenraiz,
    $nivel + 1,
    $relacion->skufinal,
    $padre,
                     $Centro,
                     $relacion->nombre
        );
    }  } catch (Exception $e) {

            Log::error('Error al registrar cliente: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Error al registrar el cliente.');
        }

}




private function evaluarFormula
(string $formula, array $variables)
{
    try {

        $exp = new \Symfony\Component\ExpressionLanguage\ExpressionLanguage();

        // round
        $exp->register(
            'round',
            fn ($value, $precision = 0) => sprintf('round(%s, %s)', $value, $precision),
            fn ($variables, $value, $precision = 0) => round($value, $precision)
        );

        // floor (ENTERO en Excel)
        $exp->register(
            'floor',
            fn ($value) => sprintf('floor(%s)', $value),
            fn ($variables, $value) => floor($value)
        );

        // ceil
        $exp->register(
            'ceil',
            fn ($value) => sprintf('ceil(%s)', $value),
            fn ($variables, $value) => ceil($value)
        );

        // max
        $exp->register(
            'max',
            fn (...$args) => sprintf('max(%s)', implode(',', $args)),
            fn ($variables, ...$args) => max(...$args)
        );

        // min
        $exp->register(
            'min',
            fn (...$args) => sprintf('min(%s)', implode(',', $args)),
            fn ($variables, ...$args) => min(...$args)
        );

        return $exp->evaluate($formula, $variables);

    } catch (\Throwable $e) {
        Log::error('Error al evaluar fórmula: ' . $e->getMessage());
        return 0;
    }
}

    public function procesarMovimientoManual(Request $request)
{
    DB::connection()->disableQueryLog();
    if (!Auth::check()) {
        return response()->json(['status' => 'error', 'message' => 'Sesión expirada.'], 401);
    }

    $request->validate([
        'items' => 'required|array|min:1',
        'items.*.sku' => 'required|string',
        'items.*.cantidad' => 'required|numeric|min:0.01'
    ]);

    $fkTienda = session('user_fkTienda') ?? session('user_fktienda');
    $nombreUsuario = session('nombreUsuario') ?? 'Sistema SAP';
    $ahora = now();

    $items = $request->input('items');
    $filasRechazadas = [];  
    $insertadosContador = 0;
    $instaladosContador = 0;

    DB::beginTransaction();
    try {
        foreach ($items as $idx => $item) {
            $sku = trim($item['sku'] ?? '');
            $cantidad = floatval($item['cantidad'] ?? 0);
            $serieRaw = trim($item['serie'] ?? '');
            $centroOrigen = trim($item['centroOrigen'] ?? '');
            $centroDestino = trim($item['centroDestino'] ?? '');

            $esMiscelaneo = empty($serieRaw) || in_array($serieRaw, ['N/A', '0', '-', "'"]);
            $serie = $esMiscelaneo ? '' : $serieRaw;

            if (!empty($centroOrigen)) {
                $existeCentroOrigen = DB::table('centros_organizacion as co')
                    ->join('centro as c', 'c.id', '=', 'co.fkCentro')
                    ->where('c.codigo', $centroOrigen)
                    ->where(function($query) use ($fkTienda) {
                        $query->where('co.fkTiendaPrincipal', $fkTienda)
                              ->orWhere('co.fkTiendaDependiente', $fkTienda);
                    })->exists();

                if (!$existeCentroOrigen) {
                    $filasRechazadas[] = [
                        'sku' => $sku, 'serie' => $serieRaw ?: 'N/A', 'cantidad' => $cantidad,
                        'motivo' => "El CENTRO_ORIGEN '{$centroOrigen}' no pertenece a la organización de esta tienda."
                    ];
                    continue;
                }
            }

            if (!empty($centroDestino)) {
                $existeCentroDestino = DB::table('centros_organizacion as co')
                    ->join('centro as c', 'c.id', '=', 'co.fkCentro')
                    ->where('c.codigo', $centroDestino)
                    ->where(function($query) use ($fkTienda) {
                        $query->where('co.fkTiendaPrincipal', $fkTienda)
                              ->orWhere('co.fkTiendaDependiente', $fkTienda);
                    })->exists();

                if (!$existeCentroDestino) {
                    $filasRechazadas[] = [
                        'sku' => $sku, 'serie' => $serieRaw ?: 'N/A', 'cantidad' => $cantidad,
                        'motivo' => "El CENTRO_DESTINO '{$centroDestino}' no pertenece a la organización de esta tienda."
                    ];
                    continue;
                }
            }

            if (!$esMiscelaneo) {
                $registroInstalado = DB::table('movimientomateriales')
                    ->where('serie', $serie)
                    ->where('SKU', $sku)
                    ->where('fkTienda', $fkTienda)
                    ->where('ESTATUS', 'INSTALADO')
                    ->exists();

                if ($registroInstalado) {
                    $instaladosContador++;
                    $filasRechazadas[] = [
                        'sku' => $sku, 'serie' => $serieRaw, 'cantidad' => $cantidad,
                        'motivo' => "Omisión: El equipo con serie '{$serie}' se encuentra en estado INSTALADO."
                    ];
                    continue;
                }
            }
            if (!empty($centroOrigen)) {
                $inventarioOrigen = DB::table('movimientomateriales')
                    ->where('SKU', $sku)
                    ->where('CENTRO', $centroOrigen)
                    ->where('fkTienda', $fkTienda)
                    ->where('Status', 'I')
                    ->when(!$esMiscelaneo, function($q) use ($serie) {
                        return $q->where('serie', $serie);
                    })
                    ->when($esMiscelaneo, function($q) {
                        return $q->where(function($sub) {
                            $sub->whereNull('serie')
                                ->orWhere('serie', '')
                                ->orWhere('serie', '0')
                                ->orWhere('serie', '-')
                                ->orWhere('serie', "'")
                                ->orWhere('serie', 'N/A')
                                ->orWhereRaw('TRIM(serie) = ""');
                        });
                    })->first();

                if (!$inventarioOrigen) {
                    $filasRechazadas[] = [
                        'sku' => $sku, 'serie' => $serieRaw ?: 'N/A', 'cantidad' => $cantidad,
                        'motivo' => "La serie o SKU no cuenta con inventario disponible en el centro '{$centroOrigen}'."
                    ];
                    continue;
                }

                $stockDisponible = $inventarioOrigen->cantidad;
                if ($stockDisponible < $cantidad) {
                    $filasRechazadas[] = [
                        'sku' => $sku, 'serie' => $serieRaw ?: 'N/A', 'cantidad' => $cantidad,
                        'motivo' => "Stock insuficiente en origen '{$centroOrigen}' (Disponible: " . number_format($stockDisponible, 2) . ")"
                    ];
                    continue;
                }
            }

            if (!$esMiscelaneo && !empty($centroOrigen)) {
                $ubicacionRealSerie = DB::table('movimientomateriales')
                    ->where('SKU', $sku)
                    ->where('serie', $serie)
                    ->where('fkTienda', $fkTienda)
                    ->where('Status', 'I')
                    ->value('CENTRO');

                if ($ubicacionRealSerie && $ubicacionRealSerie !== $centroOrigen) {
                    $filasRechazadas[] = [
                        'sku' => $sku, 'serie' => $serieRaw, 'cantidad' => $cantidad,
                        'motivo' => "Descuadre: La serie se encuentra activa en el centro '{$ubicacionRealSerie}'. No puede salir de '{$centroOrigen}'."
                    ];
                    continue;
                }
            }

            $idTecnicoOrigen = !empty($centroOrigen) ? DB::table('tecnico')->where('codigo', $centroOrigen)->value('id') : null;
            $idTecnicoDestino = !empty($centroDestino) ? DB::table('tecnico')->where('codigo', $centroDestino)->value('id') : null;
            
            $docRef = 'ETA-' . ($idTecnicoOrigen ?? '0') . ":" . ($idTecnicoDestino ?? '0') . " " . $ahora->format('dmY:H:i:s') . ';' . $serie;

            $nombreProducto = null;
            $productoExistente = \App\Models\Producto::where('codigo', $sku)->where('fkTienda', $fkTienda)->select('nombre')->first();
            
            if ($productoExistente) {
                $nombreProducto = $productoExistente->nombre;
            } else {
                $materialExiste = \App\Models\Materialmanoobra::where('SKU', $sku)->where('fkTienda', $fkTienda)->select('Descripcion')->first();
                if ($materialExiste) {
                    $nombreProducto = $materialExiste->text ?? $materialExiste->Descripcion;
                } else {
                    $arbMaterialExiste = \App\Models\Arbmanoobra::where('SKU', $sku)->where('fkTienda', $fkTienda)->select('nombre')->first();
                    if ($arbMaterialExiste) {
                        $nombreProducto = $arbMaterialExiste->nombre;
                    } else {
                        $treeMateriales = \App\Models\Treematerialescategoria::where('SKU', $sku)->where('fkTienda', $fkTienda)->select('nombre')->first();
                        if ($treeMateriales) {
                            $nombreProducto = $treeMateriales->nombre;
                        }
                    }
                }
            }

            $producto = \App\Models\Producto::firstOrCreate(
                ['codigo' => $sku, 'fkTienda' => $fkTienda],
                [
                    'nombre' => mb_convert_encoding($nombreProducto ?? "Producto {$sku}", 'UTF-8', 'ISO-8859-1'),
                    'estado' => 1, 'marca_id' => 1, 'presentacione_id' => 1,
                    'stock' => 0, 'precio_base' => 0, 'stock_minimo' => 1, 'perecedero' => 0
                ]
            );

            $costoUnidad = \App\Models\Materialmanoobra::where('SKU', $sku)
                ->where('fkTienda', $fkTienda)
                ->select('CATEGORIACOBRO', 'COSTOPAGO', 'Descripcion', 'TIPO', 'unidadmedida')
                ->latest()->first();

            $costoFinal = $costoUnidad ? doubleval($costoUnidad->COSTOPAGO) : doubleval($item['costo'] ?? 0);

            if (!empty($centroOrigen) && $centroOrigen != $centroDestino) {
                \App\Models\MovimientoMateriales::create([
                    'fkTienda' => $fkTienda, 'fkMateriales' => $producto->id, 'contrata' => $idTecnicoOrigen,
                    'clase_movimiento' => '311', 'cantidad' => $cantidad * -1,
                    'referencia' => "SALIDA TRASLADO SERIE: " . ($serie ?: 'N/A') . " | AL DESTINO " . $centroDestino,
                    'tipo_movimiento' => 'TRASPASO_SALIDA', 'documento_material' => $docRef,
                    'posicion_documento' => '0001', 'fecha_contabilizacion' => $ahora->format('Y-m-d'),
                    'almacen' => $item['almacen'] ?? 'ALMA', 'centro' => $centroOrigen,
                    'unidad_medida_base' => $item['unidadmedida'] ?? 'PZ'
                ]);

                if (!$esMiscelaneo) {
                    DB::table('movimientomateriales')
                        ->where('SKU', $sku)->where('serie', $serie)->where('CENTRO', $centroOrigen)
                        ->where('fkTienda', $fkTienda)->where('Status', 'I')
                        ->update(['ESTATUS' => 'TRASLADADO', 'Status' => 'T', 'COSTO' => $costoFinal, 'updated_at' => $ahora]);
                } else {
                    $stockOrigenExistente = DB::table('movimientomateriales')
                        ->where('SKU', $sku)
                        ->where('CENTRO', $centroOrigen)
                        ->where('fkTienda', $fkTienda)
                        ->where('Status', 'I')
                        ->where(function($query) {
                            $query->whereNull('serie')
                                  ->orWhere('serie', '')
                                  ->orWhere('serie', '0')
                                  ->orWhere('serie', '-')
                                  ->orWhere('serie', "'")
                                  ->orWhere('serie', 'N/A')
                                  ->orWhereRaw('TRIM(serie) = ""');
                        })
                        ->first();

                    if ($stockOrigenExistente) {
                        $nuevaCantidad = $stockOrigenExistente->cantidad - $cantidad;

                        if ($nuevaCantidad <= 0) {
                            DB::table('movimientomateriales')
                                ->where('id', $stockOrigenExistente->id)
                                ->update([
                                    'cantidad' => 0,
                                    'ESTATUS' => 'TRASLADADO',
                                    'Status' => 'T',
                                    'COSTO' => $costoFinal,
                                    'updated_at' => $ahora
                                ]);
                        } else {
                            DB::table('movimientomateriales')
                                ->where('id', $stockOrigenExistente->id)
                                ->update([
                                    'cantidad' => $nuevaCantidad,
                                    'COSTO' => $costoFinal,
                                    'updated_at' => $ahora
                                ]);
                        }
                    } else {
                        $registroEmergencia = DB::table('movimientomateriales')
                            ->where('SKU', $sku)
                            ->where('CENTRO', $centroOrigen)
                            ->where('fkTienda', $fkTienda)
                            ->where('Status', 'I')
                            ->first();

                        if ($registroEmergencia) {
                            $nuevaCantidadEmergencia = $registroEmergencia->cantidad - $cantidad;
                            DB::table('movimientomateriales')
                                ->where('id', $registroEmergencia->id)
                                ->update([
                                    'cantidad' => $nuevaCantidadEmergencia <= 0 ? 0 : $nuevaCantidadEmergencia,
                                    'ESTATUS'  => $nuevaCantidadEmergencia <= 0 ? 'TRASLADADO' : $registroEmergencia->ESTATUS,
                                    'Status'   => $nuevaCantidadEmergencia <= 0 ? 'T' : 'I',
                                    'COSTO'    => $costoFinal,
                                    'updated_at' => $ahora
                                ]);
                        }
                    }
                }
            }
            \App\Models\MovimientoMateriales::create([
                'fkTienda' => $fkTienda, 'fkMateriales' => $producto->id, 'contrata' => $idTecnicoDestino,
                'clase_movimiento' => !empty($centroOrigen) ? '252' : '101', 'cantidad' => $cantidad,
                'referencia' => !empty($centroOrigen) ? "ENTRADA TRASLADO SERIE: " . ($serie ?: 'N/A') . " | ORIGEN: " . $centroOrigen : "INSERCION INICIAL DE STOCK SERIE: " . ($serie ?: 'N/A'),
                'tipo_movimiento' => !empty($centroOrigen) ? 'TRASPASO_ENTRADA' : 'INSERCION_STOCK',
                'documento_material' => $docRef, 'posicion_documento' => '0001',
                'fecha_contabilizacion' => $ahora->format('Y-m-d'), 'centro' => $centroDestino, 
                'almacen' => $item['almacen'] ?? 'ALMA', 'unidad_medida_base' => $item['unidadmedida'] ?? 'PZ'
            ]);

            $stockDestinoExistente = DB::table('movimientomateriales')
                ->where('SKU', $sku)->where('CENTRO', $centroDestino)
                ->when(!$esMiscelaneo, function($q) use ($serie) { return $q->where('serie', $serie); })
                ->when($esMiscelaneo, function($q) {
                    return $q->where(function($sub) {
                        $sub->whereNull('serie')
                            ->orWhere('serie', '')
                            ->orWhere('serie', '0')
                            ->orWhere('serie', '-')
                            ->orWhere('serie', "'")
                            ->orWhere('serie', 'N/A')
                            ->orWhereRaw('TRIM(serie) = ""');
                    });
                })
                ->where('fkTienda', $fkTienda)->where('Status', 'I')->first();

            if ($stockDestinoExistente && $esMiscelaneo) {
                DB::table('movimientomateriales')->where('id', $stockDestinoExistente->id)
                    ->update([
                        'cantidad' => $stockDestinoExistente->cantidad + $cantidad, 'COSTO' => $costoFinal,
                        'Modificado_el' => $ahora->format('Y-m-d'), 'Modificado_por' => $nombreUsuario, 'updated_at' => $ahora
                    ]);
            } else {
                DB::table('movimientomateriales')->insert([
                    'serie' => $serie, 'SKU' => $sku, 'fkTienda' => $fkTienda, 'fkTecnico' => $idTecnicoDestino,
                    'almacen' => $item['almacen'] ?? 'ALMA', 'Lote' => $item['lote'] ?? 'A000',
                    'MAC1' => $item['mac1'] ?? '', 'MAC2' => $item['mac2'] ?? '', 'MAC3' => $item['mac3'] ?? '',
                    'COSTO' => $costoFinal, 'TIPO' => $costoUnidad->TIPO ?? $item['tipo'] ?? 'DA',
                    'ESTATUS' => 'DISPONIBLE', 'Status' => 'I', 'Naturaleza' => 'E', 'CENTRO' => $centroDestino,
                    'cantidad' => $cantidad, 'unidadmedida' => $costoUnidad->unidadmedida ?? $item['unidadmedida'] ?? 'PZ',
                    'TIPOMOVIMIENTO' => !empty($centroOrigen) ? 'ENTRADA' : 'INSERCION',
                    'Modificado_el' => $ahora->format('Y-m-d'), 'Modificado_por' => $nombreUsuario,
                    'Creado_el' => $ahora->format('Y-m-d'), 'Creado_por' => $nombreUsuario, 'created_at' => $ahora, 'updated_at' => $ahora
                ]);
            }

            $insertadosContador++;
        }

        DB::commit();
        return response()->json([
            'status' => 'success', 'message' => "Proceso concluido. Se cargaron {$insertadosContador} movimientos.",
            'omitidos' => $instaladosContador, 'rechazados' => $filasRechazadas
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error en Movimiento Manual Interactivo: ' . $e->getMessage());
        return response()->json(['status' => 'error', 'message' => 'Error crítico de base de datos: ' . $e->getMessage()], 500);
    }
}

}


