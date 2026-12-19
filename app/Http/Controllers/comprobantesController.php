<?php

namespace App\Http\Controllers;
use Exception;
use App\Models\Comprobante;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\DetalleComprobante;
use App\Models\DocumentDesings;
use App\Models\plantillahtml;
use Database\Seeders\DatosestaticosSeeder;
use Illuminate\Support\Facades\Auth;


class comprobantesController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:ver-comprobante|crear-comprobante|mostrar-comprobante|eliminar-comprobante', ['only' => ['index']]);
        $this->middleware('permission:crear-comprobante', ['only' => ['create', 'store']]);
        $this->middleware('permission:mostrar-comprobante', ['only' => ['show']]);
        $this->middleware('permission:eliminar-comprobante', ['only' => ['destroy']]);
        $this->middleware('permission:descargar-formato-comprobante', ['only' => ['descargarFormatoComprobantes']]);
        $this->middleware('permission:importar-comprobante', ['only' => ['importarMasivoComprobantes']]);
    }


public function index()
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }

    $fkTienda = session('user_fkTienda');
    $Estatus = session('user_estatus');

    // -------------------------
    // COMPROBANTES
    // -------------------------
    $comprobanteQuery = DB::table('comprobantes')
        ->join('tienda', 'comprobantes.fkTienda', '=', 'tienda.idTienda')
        ->select('comprobantes.*', 'tienda.nombre as tienda_nombre')
        ->where('comprobantes.estado', 1);

    if ($Estatus != 'ER') {
        $comprobanteQuery->where('comprobantes.fkTienda', $fkTienda);
    }

    $comprobante = $comprobanteQuery
        ->orderBy('comprobantes.created_at', 'desc')
        ->paginate(10);


    // -------------------------
    // DETALLES DE COMPROBANTES
    // -------------------------
    $detallecomprobanteQuery = DB::table('detalle_comprobantes AS dc')
        ->select(
            'dc.*',
            'c.tipo_comprobante AS comprobante_nombre',
            'cc.nombre AS cuenta_contable_nombre',
            'cc.formula AS cuenta_contable_numero',
            'c.defauldoc AS comprobante_defauldoc',
            DB::raw("(select sum(valorminimo) from detalle_comprobantes as ddc where ddc.fkComprobante=dc.fkComprobante and ddc.Naturaleza='D') AS Debe"),
            DB::raw("(select sum(valorminimo) from detalle_comprobantes as ddc where ddc.fkComprobante=dc.fkComprobante  and ddc.Naturaleza='H') AS Haber")
        )
        ->join('comprobantes AS c', 'dc.fkComprobante', '=', 'c.id')
        ->join('cuentas_contables AS cc', 'dc.fkCuentaContable', '=', 'cc.id')
        ->where('c.estado', 1);

    if ($Estatus != 'ER') {
        $detallecomprobanteQuery->where('c.fkTienda', $fkTienda);
    }

    $detallecomprobante = $detallecomprobanteQuery
        ->orderBy('dc.created_at', 'DESC')
        ->get();

    return view('comprobante.index', compact('comprobante', 'detallecomprobante'));
}

    /**
     * Descarga el formato CSV precargado con los asientos contables estándar (DO, TR, GC, DV, DC, AC, DI, EV).
     */
    public function descargarFormatoComprobantes()
    {
        $headers = [
            "Content-Type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=Formato_Comprobantes_Asientos.csv",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columnas = [
            'tipo_comprobante',
            'formula_cabecera',
            'clave_vista',
            'es_default',
            'cuenta_contable',
            'naturaleza',
            'formula_linea',
            'valor_minimo',
            'descripcion_linea',
            'tipo_arqueo'
        ];

        $ejemplos = [
            // 1. Dotación de Efectivo (DO)
            ['Dotación de Efectivo a Caja', 'A', 'DO', '1', '01.01.03', 'D', 'A', '100', 'Dotación de efectivo en gaveta', 'CE'],
            ['Dotación de Efectivo a Caja', 'A', 'DO', '1', '01.01.04', 'H', 'A', '100', 'Salida de efectivo desde bóveda', 'NO_APLICA'],

            // 2. Traslado a Bóveda (TR)
            ['Traslado de Efectivo a Bóveda', 'A', 'TR', '1', '01.01.04', 'D', 'A', '100', 'Resguardo de efectivo en bóveda', 'NO_APLICA'],
            ['Traslado de Efectivo a Bóveda', 'A', 'TR', '1', '01.01.03', 'H', 'A', '100', 'Retiro de efectivo de gaveta', 'OG'],

            // 3. Gasto / Salida de Caja (GC)
            ['Gasto Menor de Caja', 'A', 'GC', '1', '05.02.01', 'D', 'A', '100', 'Registro de gasto operativo', 'NO_APLICA'],
            ['Gasto Menor de Caja', 'A', 'GC', '1', '01.01.03', 'H', 'A', '100', 'Pago en efectivo desde caja', 'OG'],

            // 4. Venta Contado Efectivo con IVA (DV)
            ['Factura Venta Contado Efectivo', 'A', 'DV', '1', '01.01.03', 'D', 'A', '112', 'Ingreso venta en efectivo', 'CE'],
            ['Factura Venta Contado Efectivo', 'A', 'DV', '1', '04.01.01', 'H', 'A/1.12', '100', 'Ingreso neto por venta', 'NO_APLICA'],
            ['Factura Venta Contado Efectivo', 'A', 'DV', '1', '02.02.01', 'H', '(A/1.12)*12%', '12', 'IVA Débito Fiscal por pagar', 'NO_APLICA'],

            // 5. Compra Contado con IVA (DC)
            ['Compra Mercadería Contado', 'A', 'DC', '1', '01.02.01', 'D', 'A/1.12', '100', 'Ingreso de mercadería al inventario', 'NO_APLICA'],
            ['Compra Mercadería Contado', 'A', 'DC', '1', '01.04.01', 'D', '(A/1.12)*12%', '12', 'IVA Crédito Fiscal', 'NO_APLICA'],
            ['Compra Mercadería Contado', 'A', 'DC', '1', '01.01.03', 'H', 'A', '112', 'Pago de compra en efectivo', 'OG'],

            // 6. Depósito Bancario de Cierre (DI)
            ['Depósito Bancario Cierre', 'A', 'DI', '1', '01.03.01', 'D', 'A', '100', 'Depósito en cuenta bancaria', 'NO_APLICA'],
            ['Depósito Bancario Cierre', 'A', 'DI', '1', '01.01.03', 'H', 'A', '100', 'Salida de efectivo por depósito', 'NO_APLICA'],

            // 7. Entrega a Empresa de Valores (EV)
            ['Traslado Empresa de Valores', 'A', 'EV', '1', '01.01.06', 'D', 'A', '100', 'Efectivo en tránsito con empresa de valores', 'NO_APLICA'],
            ['Traslado Empresa de Valores', 'A', 'EV', '1', '01.01.03', 'H', 'A', '100', 'Entrega de efectivo a transporte de valores', 'NO_APLICA'],
        ];

        $callback = function () use ($columnas, $ejemplos) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, $columnas);

            foreach ($ejemplos as $fila) {
                fputcsv($file, $fila);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Importa masivamente comprobantes y su estructura de partidas contables desde CSV.
     */
    /**
     * Importa masivamente comprobantes y su estructura de partidas contables desde CSV.
     */
    public function importarMasivoComprobantes(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $request->validate([
            'archivo_comprobantes' => 'required|file|mimes:csv,txt',
        ]);

        $fkTienda = session('user_fkTienda');
        $rutaArchivo = $request->file('archivo_comprobantes')->getRealPath();
        $contenido = file_get_contents($rutaArchivo);

        // 1. Limpiar codificación y BOM (UTF-8, UTF-16LE de Excel, Windows-1252)
        if (str_starts_with($contenido, "\xFF\xFE")) {
            $contenido = mb_convert_encoding(substr($contenido, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($contenido, "\xFE\xFF")) {
            $contenido = mb_convert_encoding(substr($contenido, 2), 'UTF-8', 'UTF-16BE');
        } else {
            $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);
            if (!mb_check_encoding($contenido, 'UTF-8')) {
                $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252, ISO-8859-1');
            }
        }

        // Guardar en stream temporal limpio para usar fgetcsv nativo
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $contenido);
        rewind($stream);

        $primeraLinea = fgets($stream);
        rewind($stream);

        if (!$primeraLinea) {
            fclose($stream);
            return back()->with('error', 'El archivo CSV está vacío.');
        }

        // 2. Detectar delimitador probando cuál divide mejor el encabezado
        $delimitadores = [',', ';', "\t"];
        $delimitador = ',';
        $maxColumnas = 0;

        foreach ($delimitadores as $delim) {
            $prueba = str_getcsv($primeraLinea, $delim);
            if (count($prueba) > $maxColumnas) {
                $maxColumnas = count($prueba);
                $delimitador = $delim;
            }
        }

        // 3. Leer encabezados
        $encabezadosRaw = fgetcsv($stream, 0, $delimitador);
        if (!$encabezadosRaw) {
            fclose($stream);
            return back()->with('error', 'No se pudieron leer los encabezados del archivo.');
        }

        $encabezados = array_map(function ($c) {
            $c = preg_replace('/[\x00-\x1F\x7F\xA0]/u', '', (string) $c);
            return strtolower(trim($c));
        }, $encabezadosRaw);

        // 4. Agrupar filas por tipo_comprobante
        $grupos = [];
        while (($cols = fgetcsv($stream, 0, $delimitador)) !== false) {
            // Saltar filas completamente vacías
            if (empty(array_filter($cols, fn($v) => trim((string) $v) !== ''))) {
                continue;
            }

            // Respaldo si alguna línea individual viene con otro delimitador
            if (count($cols) < 6 && count($cols) === 1) {
                foreach ($delimitadores as $altDelim) {
                    $altCols = str_getcsv($cols[0], $altDelim);
                    if (count($altCols) >= 6) {
                        $cols = $altCols;
                        break;
                    }
                }
            }

            if (count($cols) < 6) {
                continue;
            }

            $fila = [];
            foreach ($encabezados as $idx => $nombreCol) {
                $fila[$nombreCol] = trim((string) ($cols[$idx] ?? ''));
            }

            $tipoComp = $fila['tipo_comprobante'] ?? trim((string) ($cols[0] ?? ''));
            if ($tipoComp === '' || strtolower($tipoComp) === 'tipo_comprobante') {
                continue;
            }

            if (!isset($grupos[$tipoComp])) {
                $grupos[$tipoComp] = [
                    'tipo_comprobante' => $tipoComp,
                    'formula'          => ($fila['formula_cabecera'] ?? trim((string) ($cols[1] ?? ''))) ?: 'A',
                    'clave_vista'      => strtoupper($fila['clave_vista'] ?? trim((string) ($cols[2] ?? ''))),
                    'es_default'       => ((int) ($fila['es_default'] ?? trim((string) ($cols[3] ?? 0)))) === 1 ? 1 : 0,
                    'detalles'         => [],
                ];
            }

            $grupos[$tipoComp]['detalles'][] = [
                'cuenta_codigo' => str_replace("'", "", $fila['cuenta_contable'] ?? trim((string) ($cols[4] ?? ''))),
                'naturaleza'    => strtoupper($fila['naturaleza'] ?? trim((string) ($cols[5] ?? ''))),
                'formula'       => ($fila['formula_linea'] ?? trim((string) ($cols[6] ?? ''))) ?: 'A',
                'valorminimo'   => (float) ($fila['valor_minimo'] ?? trim((string) ($cols[7] ?? 0))),
                'descripcion'   => ($fila['descripcion_linea'] ?? trim((string) ($cols[8] ?? ''))) ?: 'N/A',
                'tipo_arqueo'   => strtoupper(($fila['tipo_arqueo'] ?? trim((string) ($cols[9] ?? ''))) ?: 'NO_APLICA'),
            ];
        }
        fclose($stream);

        if (empty($grupos)) {
            return back()->with('error', 'No se encontraron comprobantes válidos en el archivo. Asegúrate de guardarlo como CSV (delimitado por comas).');
        }

        $tiposArqueoPermitidos = ['NO_APLICA', 'CE', 'VO', 'CC', 'D', 'OG', 'CH', 'VA'];

        DB::beginTransaction();
        try {
            $totalComprobantes = 0;

            foreach ($grupos as $grupo) {
                $sumaDebe = 0;
                $sumaHaber = 0;

                // Ajustar estrictamente a las longitudes de columnas de `comprobantes`
                $nombreComprobante = mb_substr(trim($grupo['tipo_comprobante']), 0, 50);
                $claveVista        = mb_substr(strtoupper(trim($grupo['clave_vista'])), 0, 2);

                // 5. Validar partida doble y tipos antes de insertar
                foreach ($grupo['detalles'] as $det) {
                    if (!in_array($det['naturaleza'], ['D', 'H'])) {
                        throw new Exception("Naturaleza inválida '{$det['naturaleza']}' en '{$nombreComprobante}'. Use D o H.");
                    }
                    if (!in_array($det['tipo_arqueo'], $tiposArqueoPermitidos)) {
                        throw new Exception("Tipo de arqueo inválido '{$det['tipo_arqueo']}' en '{$nombreComprobante}'.");
                    }

                    if ($det['naturaleza'] === 'D') {
                        $sumaDebe = round($sumaDebe + $det['valorminimo'], 2);
                    } else {
                        $sumaHaber = round($sumaHaber + $det['valorminimo'], 2);
                    }
                }

                if (abs($sumaDebe - $sumaHaber) > 0.001) {
                    throw new Exception("El comprobante '{$nombreComprobante}' no cuadra en partida doble (Debe: {$sumaDebe} vs Haber: {$sumaHaber}).");
                }

                // 6. Desmarcar default anterior si este documento viene como default (1)
                if ($grupo['es_default'] === 1 && $claveVista !== '') {
                    DB::table('comprobantes')
                        ->where('ClaveVista', $claveVista)
                        ->where('fkTienda', $fkTienda)
                        ->update(['defauldoc' => '0']);
                }

                // 7. Buscar o crear cabecera en `comprobantes`
                $comprobanteExistente = DB::table('comprobantes')
                    ->where('tipo_comprobante', $nombreComprobante)
                    ->where('fkTienda', $fkTienda)
                    ->first();

                if ($comprobanteExistente) {
                    $comprobanteId = $comprobanteExistente->id;
                    DB::table('comprobantes')
                        ->where('id', $comprobanteId)
                        ->update([
                            'formula'    => mb_substr($grupo['formula'], 0, 255),
                            'ClaveVista' => $claveVista ?: null,
                            'defauldoc'  => (string) $grupo['es_default'],
                            'estado'     => 1,
                            'updated_at' => now(),
                        ]);

                    DB::table('detalle_comprobantes')->where('fkComprobante', $comprobanteId)->delete();
                } else {
                    $comprobanteId = DB::table('comprobantes')->insertGetId([
                        'tipo_comprobante' => $nombreComprobante,
                        'formula'          => mb_substr($grupo['formula'], 0, 255),
                        'estado'           => 1,
                        'ClaveVista'       => $claveVista ?: null,
                        'defauldoc'        => (string) $grupo['es_default'],
                        'fkPlantillaHtml'  => null,
                        'fkTienda'         => $fkTienda,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }

                // 8. Insertar líneas en `detalle_comprobantes` respetando varchar(5) en tipo_arqueo
                foreach ($grupo['detalles'] as $det) {
                    $cuenta = DB::table('cuentas_contables')
                        ->where('fkTienda', $fkTienda)
                        ->where('formula', $det['cuenta_codigo'])
                        ->first();

                    if (!$cuenta) {
                        throw new Exception("La cuenta contable '{$det['cuenta_codigo']}' usada en '{$nombreComprobante}' no existe en el árbol de cuentas.");
                    }

                    // Como tipo_arqueo es varchar(5), NO_APLICA se guarda como NULL
                    $valorTipoArqueo = ($det['tipo_arqueo'] === 'NO_APLICA' || $det['tipo_arqueo'] === '')
                        ? null
                        : mb_substr($det['tipo_arqueo'], 0, 5);

                    DB::table('detalle_comprobantes')->insert([
                        'nombre'           => mb_substr($det['descripcion'], 0, 255),
                        'formula'          => mb_substr($det['formula'], 0, 255),
                        'Naturaleza'       => $det['naturaleza'],
                        'valorminimo'      => round((float) $det['valorminimo'], 2),
                        'fkComprobante'    => $comprobanteId,
                        'fkCuentaContable' => $cuenta->id,
                        'tipo_arqueo'      => $valorTipoArqueo,
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }

                // 9. Registrar versión de auditoría si existe la tabla
                if (\Illuminate\Support\Facades\Schema::hasTable('comprobante_estructura_versiones')) {
                    $ultimaVersion = DB::table('comprobante_estructura_versiones')
                        ->where('fkComprobante', $comprobanteId)
                        ->max('numero_version') ?? 0;

                    DB::table('comprobante_estructura_versiones')
                        ->where('fkComprobante', $comprobanteId)
                        ->whereNull('vigente_hasta')
                        ->update(['vigente_hasta' => now(), 'updated_at' => now()]);

                    $snapshot = DB::table('detalle_comprobantes')->where('fkComprobante', $comprobanteId)->get();

                    DB::table('comprobante_estructura_versiones')->insert([
                        'fkComprobante'       => $comprobanteId,
                        'numero_version'      => $ultimaVersion + 1,
                        'fkUsuario'           => Auth::id(),
                        'motivo_cambio'       => 'Importación masiva CSV de estructura contable',
                        'snapshot_estructura' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                        'vigente_desde'       => now(),
                        'vigente_hasta'       => null,
                        'ip_origen'           => $request->ip(),
                        'created_at'          => now(),
                        'updated_at'          => now(),
                    ]);
                }

                $totalComprobantes++;
            }

            DB::commit();
            return redirect()->route('comprobante.index')
                ->with('success', "Se importaron/actualizaron {$totalComprobantes} comprobantes con sus asientos contables correctamente.");
        } catch (Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al importar comprobantes: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        // Inicializar la consulta de comprobantes
        $comprobanteQuery = Comprobante::with('tienda')->where('estado', 1);

        if ($Estatus != 'ER') {
            // Filtrar comprobantes solo por la tienda del usuario
            $comprobanteQuery->where('fkTienda', $fkTienda);
        }

        // Obtener los comprobantes más recientes
        $comprobante = $comprobanteQuery->latest()->get();

        $clavevista = DatosestaticosSeeder::getVistas();

        $designs = plantillahtml::where('fkTienda',$fkTienda)->get();

        // Pasar los datos a la vista
        return view('comprobante.create', compact('comprobante','clavevista','designs'));
    }


    /**
     * Store a newly created resource in storage.
     */
public function store(Request $request)
{
    if(!Auth::check()){
        return redirect()->route('login');
    }

    $request->validate([
        'tipo_comprobante' => [
            'required',
            Rule::unique('comprobantes', 'tipo_comprobante')
                ->where(fn($query) =>
                    $query->where('fkTienda', session('user_fkTienda'))
                )
        ],
        'formula' => 'required',
        'clavevista' => 'required',
        'compdefault' => 'nullable|boolean' // Se agrega validación para el check
    ]);

    try {
        $fkTienda = session('user_fkTienda');
        // Aseguramos un valor booleano (1 o 0) para la base de datos
        $isDefault = $request->has('compdefault') ? 1 : 0; 

        DB::beginTransaction();

        // Si el nuevo comprobante será el por defecto, desactivamos los anteriores de la misma vista y tienda
        if ($isDefault == 1) {
            Comprobante::where('ClaveVista', $request->clavevista)
                ->where('fkTienda', $fkTienda)
                ->update(['defauldoc' => 0]);
        }

        // Crear el nuevo comprobante
        Comprobante::create([
            'tipo_comprobante' => $request->tipo_comprobante,
            'formula'=> $request->formula,
            'estado'=> 1,
            'ClaveVista'=>$request->clavevista,
            'defauldoc'=>$isDefault,
            'fkPlantillaHtml' => $request->disdoc,
            'fkTienda' => $fkTienda
        ]);

        DB::commit();
    } catch (Exception $e) {
        DB::rollBack();
        // Es recomendable retornar un mensaje de error si la transacción falla
        return redirect()->back()->with('error', 'Error al registrar el comprobante: ' . $e->getMessage());
    }

    return redirect()->route('comprobante.index')->with('success', 'Comprobante registrado con éxito');
}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
function edit(Comprobante $comprobante)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');
        $id = $comprobante->id;

        if ($Estatus == 'ER') {
            // Encontrar el comprobante con el estado 1 y cargar la tienda
            $comprobante = Comprobante::with('tienda')
                ->where('estado', 1)
                ->where('id',$id)
                ->latest()
                ->first(); // Usamos first() para obtener solo un comprobante
        } else {
            // Filtrar los comprobantes solo por la tienda del usuario
            $comprobante = Comprobante::with('tienda')
                ->where('fkTienda', $fkTienda)
                ->where('estado', 1)
                ->where('id',$id)
                ->latest()
                ->first(); // De nuevo, obtener un solo comprobante
        }
        $clavevista = DatosestaticosSeeder::getVistas();
            $designs = plantillahtml::where('fkTienda',$fkTienda)->get();
        // Retornamos la vista con el comprobante encontrado
        return view('comprobante.edit', compact('designs','comprobante','clavevista'));
    }


    /**
     * Update the specified resource in storage.
     */
public function update(Request $request, Comprobante $comprobante)
{
    if(!Auth::check()){
        return redirect()->route('login');
    }

    $request->validate([
        'tipo_comprobante' => [
            'required',
            'max:50',
            Rule::unique('comprobantes')->where(function ($query) {
                return $query->where('fkTienda', session('user_fkTienda'));
            })->ignore($comprobante->id), 
        ],
        'formula' => [
            'required',
            'max:250'
        ],
        'clavevista' => 'required',
        'compdefault' => 'nullable|boolean' 
    ]);

    try {
        $fkTienda = session('user_fkTienda');
        $isDefault = $request->has('compdefault') ? 1 : 0; 

        DB::beginTransaction();

        if ($isDefault == 1) {
            Comprobante::where('ClaveVista', $request->clavevista)
                ->where('fkTienda', $fkTienda)
                ->where('id', '!=', $comprobante->id) 
                ->update(['defauldoc' => 0]);
        }

        // SOLUCIÓN: Asignación directa de propiedades para ignorar restricciones de $fillable
        $comprobante->tipo_comprobante = $request->tipo_comprobante;
        $comprobante->formula          = $request->formula;
        $comprobante->ClaveVista       = $request->clavevista;
        $comprobante->defauldoc        = $isDefault;
        $comprobante->fkPlantillaHtml  = $request->disdoc; // Forzamos el nuevo diseño aquí

        $comprobante->save();
        DB::commit();
    } catch (Exception $e) {
        DB::rollBack();
        return redirect()->back()->with('error', 'Error al actualizar el comprobante: ' . $e->getMessage());
    }

    return redirect()->route('comprobante.index')->with('success', 'Comprobante editado con éxito');
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        DetalleComprobante::where('fkComprobante', $id)->delete();
        Comprobante::where('id', $id)->delete();



        return redirect()->route('comprobante.index')->with('success', 'rol eliminado');
    }
    public function storeDetalleComprobante(Request $request)
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }
        
    // Validación de los datos que vienen del formulario
    $request->validate([
        'nombre' => 'required|string|max:255',
        'formula' => 'required|string|max:255',
        'valorminimo' => 'required|numeric|min:0',
        'fkComprobante' => 'required|exists:comprobantes,id',
        'fkCuentaContable' => 'nullable|exists:cuentas_contables,id',
    ]);

    // Inserción de los datos en la tabla detalle_comprobantes
    DB::table('detalle_comprobantes')->insert([
        'nombre' => $request->input('nombre'),
        'formula' => $request->input('formula'),
        'valorminimo' => $request->input('valorminimo'),
        'fkComprobante' => $request->input('fkComprobante'),
        'fkCuentaContable' => $request->input('fkCuentaContable'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Retorna una respuesta
    return response()->json(['success' => 'Detalle de comprobante agregado exitosamente']);
}

}
