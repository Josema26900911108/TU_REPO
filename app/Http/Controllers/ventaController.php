<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVentaRequest;
use App\Http\Requests\UpdateVentaRequest;
use App\Models\Cliente;
use App\Models\Comprobante;
use App\Models\CuentaContable;
use App\Models\DetalleFolio;
use App\Models\Folio;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\Venta;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Exports\UniversalExport;
use App\Models\Centro;
use App\Models\Lotesalarma;
use App\Models\User;
use App\Models\MovimientoMateriales;
use App\Models\Persona;
use Maatwebsite\Excel\Facades\Excel;
use MathParser\StdMathParser;
use MathParser\Interpreting\Evaluator;
use Illuminate\Support\Facades\Log;
use App\Services\MotorPreciosService;

class ventaController extends Controller
{
    function __construct(MotorPreciosService $motorPrecios)
    {
        $this->middleware('permission:reporte-venta|cobrar-ventadirecta|ver-venta|crear-venta|mostrar-venta|eliminar-venta', ['only' => ['index']]);
        $this->middleware('permission:crear-venta', ['only' => ['create', 'store']]);
        $this->middleware('permission:mostrar-venta', ['only' => ['show']]);
        $this->middleware('permission:eliminar-venta', ['only' => ['destroy']]);

         $this->motorPrecios = $motorPrecios;
    }

    protected $motorPrecios;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        $ventas = [];
        $productos = [];

                // Si el estatus es 'ER', cargar todas las compras
                if ($Estatus == 'ER') {

                    $ventas = Venta::with(['comprobante','cliente.persona','user', 'tienda'])
                    ->whereIn('estado',[1,2,3])
                    ->latest()
                    ->get();

                    // Filtrar los productos solo por la tienda del usuario
                    $productos = Producto::with('comprobante','tienda')
                    ->whereIn('estado', [1,2,3])
                    ->latest()
                    ->get();

                } else {
                    $ventas = Venta::with(['comprobante','cliente.persona','user', 'tienda'])
                    ->where('fkTienda', $fkTienda)
                    ->where('estado',1)
                    ->latest()
                    ->get();

                                // Filtrar los productos solo por la tienda del usuario
                $productos = Producto::with('comprobante','tienda')
                ->where('fkTienda', $fkTienda)
                ->whereIn('estado', [1,2,3])
                ->latest()
                ->get();
                }

        return view('venta.index',compact('ventas'));
    }

    /**
     * Show the form for creating a new resource.
     */
public function ventasReporte(Request $request)
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }

    $fkTienda = session('user_fkTienda');

    // Filtro de productos (array)
    $productosSeleccionados = (array) $request->input('producto', []);

    // Lista de productos para el select
$productos = Producto::select('id', 'nombre')
    ->where('fkTienda', $fkTienda)
    ->whereIn('estado', [1, 2, 3])
    ->get();


    // Consulta base agrupada por fecha
    $query = Venta::select(
            DB::raw("DATE_FORMAT(fecha_hora, '%d/%m/%Y') as fecha"),
            DB::raw("SUM(total) as total")
        )
        ->where('fkTienda', $fkTienda)
        ->whereIn('estado', [2])
        ->groupBy(DB::raw("DATE_FORMAT(fecha_hora, '%d/%m/%Y')"))
        ->orderBy(DB::raw("DATE(fecha_hora)"));

    // Filtro fecha inicio
    if ($request->inicio) {
        $query->whereDate('fecha_hora', '>=', $request->inicio);
    }

    // Filtro fecha fin
    if ($request->fin) {
        $query->whereDate('fecha_hora', '<=', $request->fin);
    }

    // Filtro por producto
    if (!empty($productosSeleccionados) && !in_array(0, $productosSeleccionados)) {
        $query->whereHas('productos', function ($q) use ($productosSeleccionados) {
            $q->whereIn('producto_id', $productosSeleccionados);
        });
    }

    // Obtener ventas
    $ventas = $query->get();

    // Preparar datos para la gráfica
    $labels = $ventas->pluck('fecha');
    $values = $ventas->pluck('total');

    // Total general
    $totalgeneral = $values->sum();

        $scatterValues = collect($values)->map(function($v, $i) {
    return ['x' => $i + 1, 'y' => $v];
    });

    $bubbleData = collect($values)->map(function($v, $i) {
    return [
        'x' => $i + 1,    // posición X (puede ser índice o fecha)
        'y' => $v,        // monto
        'r' => 5 + ($v/100) // tamaño de la burbuja proporcional al valor
    ];
});

    return view('dashboard.index', compact('scatterValues','bubbleData','labels', 'values', 'productos', 'totalgeneral'));
}

public function devolucionventasReporte(Request $request)
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }

    $fkTienda = session('user_fkTienda');

    // Filtro de productos (array)
    $productosSeleccionados = (array) $request->input('producto', []);



$productos = User::select('users.id', 'users.name')
    ->join('usuario_tienda', 'usuario_tienda.fkUsuario', '=', 'users.id')
    ->where('usuario_tienda.fkTienda', $fkTienda)
    ->get();


    // Consulta base agrupada por fecha
$query = Venta::select(
        DB::raw("DATE_FORMAT(ventas.created_at, '%d/%m/%Y') as fecha"),
        DB::raw("SUM(ventas.total) as total")
    )
    // Hacemos el join con devoluciones_venta
    ->join('devoluciones_venta', 'ventas.id', '=', 'devoluciones_venta.venta_id')
    ->where('ventas.fkTienda', $fkTienda)
    ->groupBy(DB::raw("DATE_FORMAT(ventas.created_at, '%d/%m/%Y')"))
    ->orderBy(DB::raw("DATE(ventas.created_at)"));

// Filtro fecha inicio (especificando tabla ventas)
if ($request->inicio) {
    $query->whereDate('ventas.created_at', '>=', $request->inicio);
}

// Filtro fecha fin (especificando tabla ventas)
if ($request->fin) {
    $query->whereDate('ventas.created_at', '<=', $request->fin);
}


if (!empty($productosSeleccionados) && !in_array(0, $productosSeleccionados)) {
    $query->whereIn('user_id', $productosSeleccionados);
}

    // Obtener ventas
    $ventas = $query->get();

    // Preparar datos para la gráfica
    $labels = $ventas->pluck('fecha');
    $values = $ventas->pluck('total');

    // Total general
    $totalgeneral = $values->sum();

        $scatterValues = collect($values)->map(function($v, $i) {
    return ['x' => $i + 1, 'y' => $v];
    });

    $bubbleData = collect($values)->map(function($v, $i) {
    return [
        'x' => $i + 1,    // posición X (puede ser índice o fecha)
        'y' => $v,        // monto
        'r' => 5 + ($v/100) // tamaño de la burbuja proporcional al valor
    ];
});

    return view('dashboard.reportedevolucionventa', compact('scatterValues','bubbleData','labels', 'values', 'productos', 'totalgeneral'));
}
public function exportVentas()
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }
    $ventas = Venta::all();

    return Excel::download(new UniversalExport($ventas), 'ventas.xlsx');
}

public function create()
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }
    
    $fkTienda = session('user_fkTienda');
    $Estatus = session('user_estatus');

    // Consulta avanzada de productos con stock contable y lotes
    $productos = Producto::select(
            'productos.nombre',
            'productos.img_path',
            'productos.descripcion',
            'productos.id',
            'vsc.stock_contable as stock', // Cálculo de la vista de stock
            'cpr.precio_venta',
            'productos.perecedero',
            'l.fecha_vencimiento',
            'l.numero_lote',
            'l.cantidad as cantidad_lote'
        )
        // JOIN a la vista de stock contable parametrizada por tienda
        ->join('vista_stock_contable as vsc', function ($join) use ($fkTienda) {
            $join->on('vsc.producto_id', '=', 'productos.id')
                 ->where('vsc.fkTienda', '=', $fkTienda);
        })
        // Subconsulta correlacionada para traer el precio de venta más reciente
        ->join('compra_producto as cpr', function ($join) use ($fkTienda) {
            $join->on('cpr.id', '=', DB::raw("(SELECT id FROM compra_producto 
                WHERE producto_id = productos.id 
                AND fkTienda = $fkTienda 
                ORDER BY created_at DESC, id DESC LIMIT 1)"));
        })
        // Subconsulta correlacionada para el lote disponible más próximo a expirar
        ->leftJoin('lotesalarma as l', function ($join) use ($fkTienda) {
            $join->on('l.id', '=', DB::raw("(SELECT id FROM lotesalarma 
                WHERE producto_id = productos.id 
                AND cantidad > 0 
                AND fkTienda = $fkTienda 
                ORDER BY fecha_vencimiento ASC, id ASC LIMIT 1)"));
        })
        ->with(['reglasPrecios', 'modificadores'])
        ->where('productos.fkTienda', $fkTienda)
        ->where('productos.estado', 1)
        ->where('vsc.stock_contable', '>', 0) // Excluir productos agotados
        ->get();

    // 🔥 MAPEO DE REGLAS: Estructuramos la colección para que el frontend la reciba limpia
    foreach ($productos as $producto) {
        $producto->reglas_json = $producto->reglasPrecios->map(function($regla) {
            return [
                'id'                       => $regla->id,
                'nombre'                   => $regla->nombre,
                'tipo_regla'               => $regla->tipo_regla,
                'cantidad_minima'          => $regla->cantidad_minima,
                'cantidad_paso'            => $regla->cantidad_paso,
                'tipo_beneficio'           => $regla->tipo_beneficio,
                'valor_beneficio'          => $regla->valor_beneficio,
                'producto_bonificacion_id' => $regla->producto_bonificacion_id, // 👈 Necesario para bonificación cruzada
                'producto_bonificado'      => $regla->productoBonificado ? ['id' => $regla->productoBonificado->id, 'nombre' => $regla->productoBonificado->nombre] : null, // 👈 Nombre del regalo
                'fecha_inicio'             => $regla->fecha_inicio,
                'fecha_fin'                => $regla->fecha_fin,
                'prioritaria'              => $regla->prioritaria,
                'requiere_confirmacion'    => $regla->requiere_confirmacion
            ];
        })->toArray();
    }


    // Carga de clientes activos
    $clientes = Cliente::whereHas('persona', function ($query) {
        $query->where('estado', 1);
    })->get();

    // Carga de comprobantes parametrizados para Venta Directa (DV)
$ctxCaja      = \App\Services\ArqueoCajaService::obtenerTurnoActivoYComprobantes(Auth::id(), $fkTienda, 'DV');
$comprobantes = $ctxCaja['comprobantes'];
$turnoActivo  = $ctxCaja['turnoActivo'];


        $cuentasContables = CuentaContable::where('fkTienda', $fkTienda)->get();

    return view('venta.create', compact('productos', 'clientes', 'comprobantes', 'cuentasContables', 'turnoActivo'));

}


public function posmobile($cliente_id)
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }
    
    $clienteIdFinal = (int) $cliente_id;
    $fkTienda = session('user_fkTienda');

    $productos = Producto::select(
            'productos.nombre',
            'productos.img_path',
            'productos.descripcion',
            'productos.id',
            'vsc.stock_contable as stock', // <-- Usa el stock contable real igual que en escritorio
            'cpr.precio_venta',
            'productos.perecedero',
            'l.fecha_vencimiento',
            'l.numero_lote',
            'l.cantidad as cantidad_lote',
            'productos.codigo'
        )
        // JOIN a la vista de stock contable parametrizada por tienda
        ->join('vista_stock_contable as vsc', function ($join) use ($fkTienda) {
            $join->on('vsc.producto_id', '=', 'productos.id')
                 ->where('vsc.fkTienda', '=', $fkTienda);
        })
        ->join('compra_producto as cpr', function ($join) use ($fkTienda) {
            $join->on('cpr.id', '=', DB::raw("(SELECT id FROM compra_producto 
                WHERE producto_id = productos.id 
                AND fkTienda = $fkTienda 
                ORDER BY created_at DESC, id DESC LIMIT 1)"));
        })
        ->leftJoin('lotesalarma as l', function ($join) use ($fkTienda) {
            $join->on('l.id', '=', DB::raw("(SELECT id FROM lotesalarma 
                WHERE producto_id = productos.id 
                AND cantidad > 0 
                AND fkTienda = $fkTienda 
                ORDER BY fecha_vencimiento ASC, id ASC LIMIT 1)"));
        })
        ->with(['reglasPrecios'])
        ->where('productos.fkTienda', $fkTienda)
        ->where('productos.estado', 1)
        ->where('vsc.stock_contable', '>', 0) // <-- Excluye productos comprometidos en preventas
        ->get();

    foreach ($productos as $producto) {
        $producto->reglas_json = $producto->reglasPrecios->map(function($regla) {
            return [
                'id'                       => $regla->id,
                'nombre'                   => $regla->nombre,
                'tipo_regla'               => $regla->tipo_regla,
                'cantidad_minima'          => $regla->cantidad_minima,
                'cantidad_paso'            => $regla->cantidad_paso,
                'tipo_beneficio'           => $regla->tipo_beneficio,
                'valor_beneficio'          => $regla->valor_beneficio,
                'producto_bonificacion_id' => $regla->producto_bonificacion_id,
                'producto_bonificado'      => $regla->productoBonificado ? ['id' => $regla->productoBonificado->id, 'nombre' => $regla->productoBonificado->nombre] : null,
                'fecha_inicio'             => $regla->fecha_inicio,
                'fecha_fin'                => $regla->fecha_fin,
                'prioritaria'              => $regla->prioritaria,
                'requiere_confirmacion'    => $regla->requiere_confirmacion
            ];
        })->toArray();
    }

    return view('venta.posmobil', [
        'productos'  => $productos,
        'cliente_id' => $clienteIdFinal
    ]);
}


public function posmobileCierre($cliente_id)
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $fkTienda = session('user_fkTienda');
    $idventa = (int) $cliente_id;

    // 1. Subquery de productos que ya vienen en la preventa actual
    $subquery = DB::table('producto_venta')
        ->select('producto_id', DB::raw('MAX(created_at) as max_fecha'))
        ->where('fkTienda', $fkTienda)
        ->where('venta_id', $idventa)
        ->groupBy('producto_id')
        ->get();

    // 2. Productos no vendidos (usando vista_stock_contable real)
    $productos = Producto::join('vista_stock_contable as vsc', function ($join) use ($fkTienda) {
            $join->on('vsc.producto_id', '=', 'productos.id')
                 ->where('vsc.fkTienda', '=', $fkTienda);
        })
        ->join('compra_producto as cpr', function ($join) use ($fkTienda) {
            $join->on('cpr.id', '=', DB::raw("(SELECT id FROM compra_producto 
                WHERE producto_id = productos.id 
                AND fkTienda = $fkTienda 
                ORDER BY created_at DESC, id DESC LIMIT 1)"));
        })
        ->with(['reglasPrecios'])
        ->select(
            'productos.id',
            'productos.nombre',
            'vsc.stock_contable as stock', // <-- Stock real descontando otras preventas
            'productos.codigo',
            'productos.descripcion',
            'cpr.precio_venta'
        )
        ->where('productos.fkTienda', $fkTienda)
        ->where('productos.estado', 1)
        ->where('vsc.stock_contable', '>', 0) // <-- Excluir agotados o comprometidos
        ->whereNotIn('productos.id', $subquery->pluck('producto_id'))
        ->get();

    $formatearReglas = function ($reglasColeccion) {
        return $reglasColeccion->map(function ($regla) {
            return [
                'id'                       => $regla->id,
                'nombre'                   => $regla->nombre,
                'tipo_regla'               => $regla->tipo_regla,
                'cantidad_minima'          => $regla->cantidad_minima,
                'cantidad_paso'            => $regla->cantidad_paso,
                'tipo_beneficio'           => $regla->tipo_beneficio,
                'valor_beneficio'          => $regla->valor_beneficio,
                'producto_bonificacion_id' => $regla->producto_bonificacion_id,
                'producto_bonificado'      => $regla->productoBonificado
                    ? ['id' => $regla->productoBonificado->id, 'nombre' => $regla->productoBonificado->nombre]
                    : null,
                'fecha_inicio'             => $regla->fecha_inicio,
                'fecha_fin'                => $regla->fecha_fin,
                'prioritaria'              => $regla->prioritaria,
                'requiere_confirmacion'    => $regla->requiere_confirmacion,
            ];
        })->toArray();
    };

    foreach ($productos as $producto) {
        $producto->reglas_json = $formatearReglas($producto->reglasPrecios);
    }

    // 3. Cabecera + Detalle de la preventa (sumando al stock_contable lo reservado en ESTA preventa)
    $ventacabecera = DB::table('ventas as v')
        ->join('producto_venta as pv', 'pv.venta_id', '=', 'v.id')
        ->join('clientes as cl', 'cl.id', '=', 'v.cliente_id')
        ->join('personas as pr', 'pr.id', '=', 'cl.persona_id')
        ->join('tienda as t', 't.idTienda', '=', 'v.fkTienda')
        ->join('users as u', 'u.id', '=', 'v.user_id')
        ->join('productos as pro', 'pro.id', '=', 'pv.producto_id')
        ->leftJoin('vista_stock_contable as vsc', function ($join) use ($fkTienda) {
            $join->on('vsc.producto_id', '=', 'pro.id')
                 ->where('vsc.fkTienda', '=', $fkTienda);
        })
        ->select(
            'v.id as idventa',
            'pv.fkRegla',
            'pv.producto_origen_id',
            'pro.nombre',
            'pro.descripcion',
            'pro.codigo',
            'pv.precio_venta',
            DB::raw('((pv.precio_venta * pv.cantidad) - pv.descuento) as subtotal'),
            DB::raw('(IFNULL(vsc.stock_contable, 0) + pv.cantidad) as stock'), // <-- Disponible real para esta preventa
            'pv.producto_id as id',
            'pv.cantidad',
            'pv.descuento',
            'v.cliente_id',
            'v.comprobante_id',
            't.idTienda',
            'v.fecha_hora',
            'v.numero_comprobante',
            'v.total',
            'pr.razon_social',
            'pr.numero_documento',
            't.Nombre',
            'u.name',
            'v.estado',
            'pr.tipo_persona'
        )
        ->where('v.fkTienda', $fkTienda)
        ->where('v.id', $idventa)
        ->where('v.estado', 1)
        ->get();

    if ($ventacabecera->isEmpty()) {
        return redirect()->route('ventas.index')->with('error', 'La preventa no existe o ya fue facturada.');
    }

    $productosCabeceraMap = Producto::with('reglasPrecios')
        ->whereIn('id', $ventacabecera->pluck('id')->unique())
        ->get()
        ->keyBy('id');

    foreach ($ventacabecera as $itemCabecera) {
        $prodModel = $productosCabeceraMap->get($itemCabecera->id);
        $itemCabecera->reglas_json = $prodModel ? $formatearReglas($prodModel->reglasPrecios) : [];
    }

    // 4. Comprobantes de Venta Directa (DV)
$ctxCaja      = \App\Services\ArqueoCajaService::obtenerTurnoActivoYComprobantes(Auth::id(), $fkTienda, 'DV');
$comprobantes = $ctxCaja['comprobantes'];
$turnoActivo  = $ctxCaja['turnoActivo'];


    $cliente_id = $ventacabecera->first()->cliente_id;

    return view('venta.posmobilCC', compact(
        'productos',
        'ventacabecera',
        'idventa',
        'cliente_id',
        'comprobantes','ctxCaja','turnoActivo'
    ));
}

public function storemobile(Request $request)
{
    $lockKey = 'submit_mobile_venta_' . auth()->id();
    if (!Cache::add($lockKey, true, 10)) {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => 'La preventa ya se está procesando. Por favor espera.'], 429);
        }
        return redirect()->back()->with('error', 'La preventa ya se está procesando. Por favor espera.');
    }

    try {
        DB::beginTransaction();

        $fkTienda   = session('user_fkTienda') ?? Auth::user()->fkTienda;
        $cliente_id = $request->cliente_id;
        $user_id    = $request->user_id ?? Auth::id();

        $arrayProducto_id     = $request->get('arrayidproducto', []);
        $arrayProducto_origen = $request->get('arrayproducto_origen', []);
        $arrayCantidad        = $request->get('arraycantidad', []);
        $arrayPrecioVenta     = $request->get('arrayprecioventa', []);
        $arrayDescuento       = $request->get('arraydescuento', []);
        $arrayRegla           = $request->get('arrayregla', []);
        $arrayTotalGeneral    = $request->get('TotalGeneral', 0);

        // 1. Crear cabecera de preventa (estado = 1, sin folio contable aún)
        $venta = Venta::create([
            'fecha_hora'         => now(),
            'total'              => floatval($arrayTotalGeneral),
            'estado'             => 1,
            'cliente_id'         => $cliente_id,
            'numero_comprobante' => 'N/A',
            'impuesto'           => 0,
            'user_id'            => $user_id,
            'fkTienda'           => $fkTienda,
            'TipoFolio'          => 'A',
            'fkFolio'            => 0,
            'fkUserCreate'       => $user_id,
            'fkfactura'          => '',
        ]);

        // Pre-cargar reglas para respaldo de producto_origen_id
        $reglasIds = collect($arrayRegla)->filter()->flatMap(fn($r) => explode(',', $r))->unique()->values();
        $reglasMap = DB::table('reglas_precios')->whereIn('id', $reglasIds)->get()->keyBy('id');

        // 2. Insertar detalle y ejecutar descontarLotesConTrazabilidad()
        foreach ($arrayProducto_id as $cont => $productoId) {
            $cantidad = isset($arrayCantidad[$cont]) ? intval($arrayCantidad[$cont]) : 0;
            if ($cantidad <= 0) continue;

            $precioVenta     = isset($arrayPrecioVenta[$cont]) ? floatval($arrayPrecioVenta[$cont]) : 0;
            $descuento       = isset($arrayDescuento[$cont]) ? floatval($arrayDescuento[$cont]) : 0;
            $reglaRaw        = $arrayRegla[$cont] ?? null;
            $subtotalRenglon = ($cantidad * $precioVenta) - $descuento;
            $productoOrigenId = !empty($arrayProducto_origen[$cont]) ? $arrayProducto_origen[$cont] : null;

            if ($productoOrigenId === null && !empty($reglaRaw)) {
                foreach (explode(',', $reglaRaw) as $rId) {
                    $regla = $reglasMap->get($rId);
                    if (!$regla || $regla->tipo_regla !== 'bonificacion') continue;

                    if (empty($regla->producto_bonificacion_id) && $regla->tipo_beneficio !== 'eleccion_libre') {
                        $productoOrigenId = $productoId;
                    } elseif ($subtotalRenglon <= 0) {
                        $productoOrigenId = $regla->producto_id ?? collect($arrayProducto_id)
                            ->first(function ($idCand, $idxCand) use ($arrayRegla, $rId, $arrayCantidad, $arrayPrecioVenta, $arrayDescuento) {
                                $subCand = (intval($arrayCantidad[$idxCand]) * floatval($arrayPrecioVenta[$idxCand])) - floatval($arrayDescuento[$idxCand] ?? 0);
                                return $subCand > 0 && in_array($rId, explode(',', $arrayRegla[$idxCand] ?? ''));
                            });
                    }
                }
            }

            DB::table('producto_venta')->insert([
                'venta_id'           => $venta->id,
                'producto_id'        => $productoId,
                'producto_origen_id' => $productoOrigenId,
                'cantidad'           => $cantidad,
                'precio_venta'       => $precioVenta,
                'descuento'          => $descuento,
                'fkTienda'           => $fkTienda,
                'fkRegla'            => !empty($reglaRaw) ? $reglaRaw : null,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);

            // Descuento de stock, lotes FIFO y movimiento_materiales (clase 601)
            $origenMov = $this->resolverOrigenMovimiento('preventa_movil', $reglaRaw, $productoOrigenId, $subtotalRenglon, $reglasMap);
            $this->descontarLotesConTrazabilidad($venta->id, $productoId, $cantidad, $fkTienda, $origenMov);

        }

        DB::commit();
        Cache::forget($lockKey);

$urlDestino = route('piloto.despacho');

if ($request->expectsJson() || $request->ajax()) {
    return response()->json([
        'success'     => true,
        'message'     => "Operación realizada correctamente.",
        'redirect_to' => $urlDestino,
    ]);
}

return redirect($urlDestino)->with('success', 'Operación realizada correctamente.');




    } catch (\Exception $e) {
        DB::rollBack();
        Cache::forget($lockKey);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'Error al registrar preventa: ' . $e->getMessage(),
            ], 422);
        }

        return back()->with('error', 'Error al registrar preventa: ' . $e->getMessage())->withErrors($e->getMessage());
    }
}

private function resolverOrigenMovimiento($origenDefault, $reglaRaw, $productoOrigenId, $subtotalRenglon, $reglasMap = null)
{
    // 1. Si es regalo/bonificación sin costo (cruzada o libre elección)
    if ($productoOrigenId !== null && $subtotalRenglon <= 0) {
        return 'bonificacion_venta';
    }

    // 2. Si aplicó una regla de precio (combo, escala, descuento fijo o bonificación en mismo producto)
    if (!empty($reglaRaw)) {
        if ($reglasMap) {
            foreach (explode(',', $reglaRaw) as $rId) {
                $regla = $reglasMap->get($rId);
                if ($regla && $regla->tipo_regla === 'combo_mixto') {
                    return 'combo_paquete';
                }
            }
        }
        return 'regla_precio_venta';
    }

    // 3. Flujo normal del canal (preventa_escritorio, cierre_venta_directa, etc.)
    return $origenDefault;
}

public function CCstoremobile(Request $request)
{
    $lockKey = 'cierre_mobile_venta_' . auth()->id();
    if (!Cache::add($lockKey, true, 10)) {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => 'El cierre ya se está procesando. Por favor espera.'], 429);
        }
        return redirect()->back()->with('error', 'El cierre ya se está procesando. Por favor espera.');
    }

    try {
        if (!Auth::check()) return redirect()->route('login');

        DB::beginTransaction();

        $fkTienda     = session('user_fkTienda');
        $user_id      = auth()->id();
        $idventa      = (int) $request->idventa;
        $tipofolio    = 'A';
        $totalGeneral = round(floatval($request->input('TotalGeneral', 0)), 2);

        $venta = Venta::where('id', $idventa)
            ->where('fkTienda', $fkTienda)
            ->lockForUpdate()
            ->firstOrFail();

            if ($venta->estado != 1) {
                throw new \Exception("La venta #{$venta->id} ya fue cerrada y contabilizada anteriormente.");
            }
        // 1. Generar número de comprobante e impuesto
        $comprobante_id = $request->comprobante_id;
        $comprobantenomenclatura = Comprobante::findOrFail($comprobante_id);
        $ultimoNumero = Venta::where('fkTienda', $fkTienda)->lockForUpdate()->count();
        $numero_comprobante = ($ultimoNumero + 1) . $tipofolio . $comprobantenomenclatura->ClaveVista . $comprobantenomenclatura->id;

        $impuestoCalculado = 0;
        if (!empty($comprobantenomenclatura->formuladoc) && $comprobantenomenclatura->formuladoc !== '0') {
            $impuestoCalculado = $this->evaluarFormula($comprobantenomenclatura->formuladoc, $totalGeneral);
        }

        $venta->update([
            'cliente_id'         => $request->cliente_id,
            'comprobante_id'     => $comprobante_id,
            'numero_comprobante' => $numero_comprobante,
            'impuesto'           => $impuestoCalculado,
            'total'              => $totalGeneral,
            'TipoFolio'          => $tipofolio,
            'fkUserCC'           => $user_id,
        ]);

        // 2. Generar Folio y DetalleFolio Contable (prioriza arrays del form o evalúa plantilla)
        $folio = Folio::create([
            'descripcion'          => "Venta n.{$venta->id}, comprobante: {$venta->numero_comprobante}",
            'cabecera'             => 'Venta cerrada desde móvil.',
            'EstatusContable'      => 'C',
            'TipoFolio'            => $tipofolio,
            'FechaContabilizacion' => now(),
            'fkComprobante'        => $venta->comprobante_id,
            'fkUsuario'            => $user_id,
            'fkTienda'             => $fkTienda,
            'idOrigen'             => $venta->id,
            'TipoMovimiento'       => 'V'
        ]);

        $arrayidcuenta       = $request->get('arrayidcuenta', []);
        $arraymonto          = $request->get('arraymonto', []);
        $arraytipomovimiento = $request->get('arraytipomovimiento', []);
        $arraytipo_arqueo    = $request->get('arraytipo_arqueo', []);
        $lineasContables     = [];

        if (!empty($arrayidcuenta) && is_array($arrayidcuenta)) {
            foreach ($arrayidcuenta as $idx => $cuentaId) {
                $montoLinea      = floatval($arraymonto[$idx] ?? 0);
                $naturalezaLinea = $arraytipomovimiento[$idx] ?? 'D';
                $tipoArqueoRaw   = $arraytipo_arqueo[$idx] ?? null;
                $tipoArqueoLinea = (!empty($tipoArqueoRaw) && $tipoArqueoRaw !== 'NO_APLICA') ? $tipoArqueoRaw : null;

                DetalleFolio::create([
                    'Monto'             => $montoLinea,
                    'Naturaleza'        => $naturalezaLinea,
                    'tipo_arqueo'       => $tipoArqueoLinea,
                    'fkCuenetaContable' => $cuentaId,
                    'fkUsuario'         => $user_id,
                    'fkTienda'          => $fkTienda,
                    'fkFolio'           => $folio->idFolio,
                    'created_at'        => now(),
                    'updated_at'        => now()
                ]);

                $lineasContables[] = [
                    'cuenta_id'   => $cuentaId,
                    'naturaleza'  => $naturalezaLinea,
                    'monto'       => $montoLinea,
                    'tipo_arqueo' => $tipoArqueoLinea,
                ];
            }
        } else {
            $cuentasComprobante = DB::table('detalle_comprobantes')
                ->where('fkComprobante', $comprobante_id)
                ->get();

            foreach ($cuentasComprobante as $cc) {
                $montoCuenta     = $this->evaluarFormula($cc->formula ?? 'A', $totalGeneral);
                $tipoArqueoLinea = (!empty($cc->tipo_arqueo) && $cc->tipo_arqueo !== 'NO_APLICA') ? $cc->tipo_arqueo : null;

                DetalleFolio::create([
                    'Monto'             => $montoCuenta,
                    'Naturaleza'        => $cc->Naturaleza,
                    'tipo_arqueo'       => $tipoArqueoLinea,
                    'fkCuenetaContable' => $cc->fkCuentaContable,
                    'fkUsuario'         => $user_id,
                    'fkTienda'          => $fkTienda,
                    'fkFolio'           => $folio->idFolio,
                    'created_at'        => now(),
                    'updated_at'        => now()
                ]);

                $lineasContables[] = [
                    'cuenta_id'   => $cc->fkCuentaContable,
                    'naturaleza'  => $cc->Naturaleza,
                    'monto'       => $montoCuenta,
                    'tipo_arqueo' => $tipoArqueoLinea,
                ];
            }
        }

        // 3. Preparar arreglos, reglas y mapa de origen_uso por producto
        $arrayProducto_id     = $request->get('arrayidproducto', []);
        $arrayProducto_origen = $request->get('arrayproducto_origen', []);
        $arrayCantidad        = $request->get('arraycantidad', []);
        $arrayPrecioVenta     = $request->get('arrayPrecioVenta', []);
        $arrayDescuento       = $request->get('arrayDescuento', []);
        $arrayRegla           = $request->get('arrayregla', []);

        $reglasIds = collect($arrayRegla)->filter()->flatMap(fn($r) => explode(',', $r))->unique()->values();
        $reglasMap = DB::table('reglas_precios')->whereIn('id', $reglasIds)->get()->keyBy('id');

        $cantidadesOriginalesMap = DB::table('producto_venta')
            ->where('venta_id', $venta->id)
            ->select('producto_id', DB::raw('SUM(cantidad) as total_cant'))
            ->groupBy('producto_id')
            ->pluck('total_cant', 'producto_id')
            ->toArray();

        $cantidadesNuevasMap  = [];
        $origenPorProductoMap = [];
        $lineasLimpias        = [];

        foreach ($arrayProducto_id as $cont => $productoId) {
            $cantidadNueva = intval($arrayCantidad[$cont] ?? 0);
            if ($cantidadNueva <= 0) continue;

            $precioVenta      = floatval($arrayPrecioVenta[$cont] ?? 0);
            $descuento        = floatval($arrayDescuento[$cont] ?? 0);
            $reglaRaw         = $arrayRegla[$cont] ?? null;
            $subtotalRenglon  = ($cantidadNueva * $precioVenta) - $descuento;
            $productoOrigenId = !empty($arrayProducto_origen[$cont]) ? $arrayProducto_origen[$cont] : null;

            if ($productoOrigenId === null && !empty($reglaRaw)) {
                foreach (explode(',', $reglaRaw) as $rId) {
                    $regla = $reglasMap->get($rId);
                    if (!$regla || $regla->tipo_regla !== 'bonificacion') continue;

                    if (empty($regla->producto_bonificacion_id) && $regla->tipo_beneficio !== 'eleccion_libre') {
                        $productoOrigenId = $productoId;
                    } elseif ($subtotalRenglon <= 0) {
                        $productoOrigenId = $regla->producto_id ?? collect($arrayProducto_id)
                            ->first(function ($idCand, $idxCand) use ($arrayRegla, $rId, $arrayCantidad, $arrayPrecioVenta, $arrayDescuento) {
                                $subCand = (intval($arrayCantidad[$idxCand]) * floatval($arrayPrecioVenta[$idxCand])) - floatval($arrayDescuento[$idxCand] ?? 0);
                                return $subCand > 0 && in_array($rId, explode(',', $arrayRegla[$idxCand] ?? ''));
                            });
                    }
                }
            }

            $cantidadesNuevasMap[$productoId] = ($cantidadesNuevasMap[$productoId] ?? 0) + $cantidadNueva;

            $origenMov = $this->resolverOrigenMovimiento('cierre_venta_movil', $reglaRaw, $productoOrigenId, $subtotalRenglon, $reglasMap);
            if (!isset($origenPorProductoMap[$productoId]) || $origenMov === 'bonificacion_venta') {
                $origenPorProductoMap[$productoId] = $origenMov;
            }

            $lineasLimpias[] = [
                'venta_id'           => $venta->id,
                'producto_id'        => $productoId,
                'producto_origen_id' => $productoOrigenId,
                'cantidad'           => $cantidadNueva,
                'precio_venta'       => $precioVenta,
                'descuento'          => $descuento,
                'fkTienda'           => $fkTienda,
                'fkRegla'            => !empty($reglaRaw) ? $reglaRaw : null,
                'created_at'         => now(),
                'updated_at'         => now(),
            ];
        }

        // 4. Conciliación neta de inventario (Devoluciones 653 vs Nuevos/Incrementos 601)
        $todosLosProductosIds = array_unique(array_merge(array_keys($cantidadesOriginalesMap), array_keys($cantidadesNuevasMap)));

        foreach ($todosLosProductosIds as $prodId) {
            $cantOrig = intval($cantidadesOriginalesMap[$prodId] ?? 0);
            $cantNuev = intval($cantidadesNuevasMap[$prodId] ?? 0);

            if ($cantNuev < $cantOrig) {
                $cantidadDevuelta = $cantOrig - $cantNuev;

                $this->devolverLotesTrazabilidad($venta->id, $prodId, $cantidadDevuelta, $fkTienda);

                DB::table('devoluciones_venta')->insert([
                    'venta_id'          => $venta->id,
                    'producto_id'       => $prodId,
                    'cantidad_devuelta' => $cantidadDevuelta,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            } elseif ($cantNuev > $cantOrig) {
                $origenFinal = $origenPorProductoMap[$prodId] ?? 'cierre_venta_movil';
                $this->descontarLotesConTrazabilidad($venta->id, $prodId, $cantNuev - $cantOrig, $fkTienda, $origenFinal);
            }
        }

        // 5. Reconstruir detalle limpio en producto_venta
        DB::table('producto_venta')->where('venta_id', $venta->id)->delete();
        if (!empty($lineasLimpias)) {
            DB::table('producto_venta')->insert($lineasLimpias);
        }

        // 6. Finalizar venta y vincular folio contable
        $venta->update([
            'estado'  => 2,
            'fkFolio' => $folio->idFolio
        ]);

        // 7. Impacto unificado en Arqueo de Caja (Móvil -> Caja del usuario activo)
        \App\Services\ArqueoCajaService::procesarMovimientoContable(
            $user_id,
            $fkTienda,
            $comprobante_id,
            $lineasContables,
            'VENTA',
            $venta->id,
            0,
            "Venta Móvil #{$venta->id} - {$venta->numero_comprobante}",
            $folio->idFolio
        );

        DB::commit();
        Cache::forget($lockKey);

        $urlDestino = route('ventas.show', $venta->id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'     => true,
                'message'     => "Venta #{$venta->id} cerrada y contabilizada correctamente.",
                'redirect_to' => $urlDestino,
            ]);
        }

        return redirect($urlDestino)->with('success', "Venta #{$venta->id} cerrada y contabilizada correctamente.");

    } catch (\Exception $e) {
        DB::rollBack();
        Cache::forget($lockKey);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return redirect()->back()->with('error', $e->getMessage());
    }
}

public function store(StoreVentaRequest $request)
{
    // 1. PREVENCIÓN DE DOBLE CLIC (Bloqueo por 10 segundos)
    $lockKey = 'submit_venta_' . auth()->id();
    if (!Cache::add($lockKey, true, 10)) {
        return redirect()->back()->with('error', 'La venta ya se está procesando. Por favor, espera.');
    }

    try {
        DB::beginTransaction();

        $fkTienda = session('user_fkTienda');
        $centro = session('centro'); // Asegúrate de que esto exista en sesión

        // Validar que el centro no sea nulo antes de empezar
        if (!$centro) {
            throw new Exception("El centro no está definido en la sesión.");
        }
        

        // Generar número de comprobante con bloqueo de tabla
        $comprobante_id = $request->comprobante_id;
        $tipofolio = $request->TipoFolio;
        $comprobantenomenclatura = Comprobante::findOrFail($comprobante_id);

        $ultimoNumero = Venta::where('fkTienda', $fkTienda)
            ->lockForUpdate()
            ->count('numero_comprobante');

        $numero_comprobante = ($ultimoNumero ? $ultimoNumero + 1 : 1);
        $numero_comprobante = $numero_comprobante . $tipofolio . $comprobantenomenclatura->ClaveVista . $comprobantenomenclatura->id;

        // Crear Venta
        $venta = Venta::create([
            'fecha_hora' => $request->fecha_hora,
            'impuesto' => $request->impuesto,
            'numero_comprobante' => $numero_comprobante,
            'total' => $request->total,
            'estado' => 1,
            'comprobante_id' => $comprobante_id,
            'cliente_id' => $request->cliente_id,
            'user_id' => $request->user_id,
            'fkTienda' => $fkTienda,
            'TipoFolio' => $tipofolio,
            'fkFolio' => 0,
            'fkfactura' => '',
        ]);

        // Recuperar arrays de productos
        $arrayProducto_id = $request->get('arrayidproducto');
        $arrayCantidad = $request->get('arraycantidad');
        $arrayPrecioVenta = $request->get('arrayprecioventa');
        $arrayDescuento = $request->get('arraydescuento');
        $arrayRegla = $request->get('arrayregla');

        Log::info([
    'productos' => $arrayProducto_id,
    'reglas' => $arrayRegla
]);

$reglasIds = collect($arrayRegla)
    ->filter()
    ->flatMap(fn($r) => explode(',', $r))
    ->unique()
    ->values();

// Ajusta 'reglas_precios' al nombre real de tu tabla de reglas
$reglasMap = DB::table('reglas_precios')
    ->whereIn('id', $reglasIds)
    ->get()
    ->keyBy('id');

        // Procesar cada producto
        foreach ($arrayProducto_id as $cont => $productoId) {
            $cantidad = $arrayCantidad[$cont];
            $reglaId = $arrayRegla[$cont];
            $reglaRaw = $arrayRegla[$cont] ?? null;
            $subtotalRenglon = ($arrayCantidad[$cont] * $arrayPrecioVenta[$cont]) - ($arrayDescuento[$cont] ?? 0);
            $productoOrigenId = null;

            if (!empty($reglaRaw)) {
                foreach (explode(',', $reglaRaw) as $rId) {
                    $regla = $reglasMap->get($rId);
                    if (!$regla) continue;

                    if ($regla->tipo_regla === 'bonificacion') {
                        // Caso A: Bonificación del mismo producto
                        if (empty($regla->producto_bonificacion_id) && $regla->tipo_beneficio !== 'eleccion_libre') {
                            $productoOrigenId = $productoId;
                        }
                        // Caso B: Bonificación cruzada o libre elección (línea con subtotal 0)
                        elseif ($subtotalRenglon <= 0) {
                            $productoOrigenId = $regla->producto_id ?? collect($arrayProducto_id)
                                ->first(function ($idCand, $idxCand) use ($arrayRegla, $rId, $arrayCantidad, $arrayPrecioVenta, $arrayDescuento) {
                                    $subCand = ($arrayCantidad[$idxCand] * $arrayPrecioVenta[$idxCand]) - ($arrayDescuento[$idxCand] ?? 0);
                                    $reglasCand = explode(',', $arrayRegla[$idxCand] ?? '');
                                    return $subCand > 0 && in_array($rId, $reglasCand);
                                });
                        }
                    }
                }
            }            


            // Registro en tabla pivote
                $venta->productos()->attach($productoId, [
                    'cantidad'           => $arrayCantidad[$cont],
                    'precio_venta'       => $arrayPrecioVenta[$cont],
                    'descuento'          => $arrayDescuento[$cont] ?? 0,
                    'fkTienda'           => $fkTienda,
                    'fkRegla'            => !empty($reglaRaw) ? $reglaRaw : null,
                    'producto_origen_id' => $productoOrigenId, // 👈 Campo nuevo
                ]);


            // Lógica de inventario (Stock General y Lotes)
            $origenMov = $this->resolverOrigenMovimiento('preventa_escritorio', $reglaRaw, $productoOrigenId, $subtotalRenglon, $reglasMap);
            $this->descontarLotesConTrazabilidad($venta->id, $productoId, $cantidad, $fkTienda, $origenMov);

        }


        DB::commit();
        Cache::forget($lockKey); // Liberar bloqueo
        return redirect()->route('ventas.index')->with('success', 'Venta exitosa');

    } catch (Exception $e) {
        DB::rollBack();
        Cache::forget($lockKey); // Liberar bloqueo ante error
        return response()->json([
            'error' => 'Error técnico: ' . $e->getMessage()
        ], 500);
    }
}

private function descontarLotesConTrazabilidad($ventaId, $productoId, $cantidadAMover, $fkTienda, $origenUso = 'venta_directa')
{
    $venta = Venta::findOrFail($ventaId);
    $producto = Producto::findOrFail($productoId);
    
    $cantidadOriginal = (int)$cantidadAMover;
    $stockPrevio = (int)$producto->stock;

    // --- Descuento atómico directo en la base de datos ---
    DB::table('productos')->where('id', $productoId)->decrement('stock', $cantidadOriginal);

    // Obtener datos del centro de la tienda activa
    $centro = Centro::join('tienda', 'centro.id', '=', 'tienda.fkCentro')
        ->where('tienda.idTienda', session('user_fkTienda'))
        ->select('centro.*', 'tienda.nombre as nombre_tienda')
        ->first();

    $codigoCentro = session('centro') ?? ($centro->codigo ?? null);
    $codigoAlmacen = session('centro') ?? ($centro->codigo ?? centroController::obtenerAlmacenPrincipal($fkTienda));

    // =========================================================================
    // CASO A: NO PERECEDERO (perecedero puede venir como string '0', 0 o false)
    // =========================================================================
    if ($producto->perecedero == 0 || $producto->perecedero == '0') {
        // Blindaje inverso (Perecedero -> No Perecedero):
        // Si quedaron lotes abiertos de cuando era perecedero en esta tienda, cerrar su saldo en 0
        $lotesResiduales = DB::table('lotesalarma')
            ->where('producto_id', $productoId)
            ->where('fkTienda', $fkTienda)
            ->where('cantidad', '>', 0)
            ->get();

        foreach ($lotesResiduales as $loteRes) {
            DB::table('lotesalarma')->where('id', $loteRes->id)->update([
                'cantidad'   => 0,
                'notificado' => 1,
                'updated_at' => now()
            ]);

            MovimientoMateriales::create([
                'fkTienda'              => $fkTienda,
                'fkMateriales'          => $productoId,
                'fkLotes'               => $loteRes->id,
                'clase_movimiento'      => '562',
                'tipo_movimiento'       => 'CIERRE_LOTE_NO_PERECEDERO',
                'cantidad'              => $loteRes->cantidad * -1,
                'documento_material'    => $venta->numero_comprobante,
                'referencia'            => "Cierre automático lote residual -> Lote: ||{$loteRes->id}||",
                'fecha_contabilizacion' => now(),
                'centro'                => $codigoCentro,
                'almacen'               => $codigoAlmacen,
                'origen_uso'            => 'regularizacion_lote',
                'unidad_medida_base'    => 'PZA',
                'posicion_documento'    => 0
            ]);
        }

        // Movimiento de venta sin lote (601) con el origen_uso clasificado
        MovimientoMateriales::create([
            'fkTienda'              => $fkTienda,
            'fkMateriales'          => $productoId,
            'fkLotes'               => null,
            'clase_movimiento'      => '601',
            'tipo_movimiento'       => 'VENTA',
            'cantidad'              => $cantidadOriginal * -1, 
            'documento_material'    => $venta->numero_comprobante,
            'referencia'            => "Vent ID: ||{$ventaId}||(No perecedero)||",
            'fecha_contabilizacion' => now(),
            'centro'                => $codigoCentro,
            'almacen'               => $codigoAlmacen,
            'origen_uso'            => $origenUso,
            'unidad_medida_base'    => 'PZA',
            'posicion_documento'    => 1
        ]);
        return; 
    }

    // =========================================================================
    // CASO B: PERECEDERO (Lotes FIFO)
    // =========================================================================
    // Blindaje directo (No Perecedero -> Perecedero y compras mixtas):
    $cantidadEnLotes = (int) DB::table('lotesalarma')
        ->where('producto_id', $productoId)
        ->where('fkTienda', $fkTienda)
        ->where('cantidad', '>', 0)
        ->sum('cantidad');

    $diferenciaSinLote = $stockPrevio - $cantidadEnLotes;

    if ($diferenciaSinLote > 0) {
        $nuevoLoteRegId = DB::table('lotesalarma')->insertGetId([
            'producto_id'       => $productoId,
            'numero_lote'       => 'L-' . date('Ymd') . '.REG.' . $productoId,
            'cantidad'          => $diferenciaSinLote,
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'fkTienda'          => $fkTienda,
            'notificado'        => 0,
            'created_at'        => now(),
            'updated_at'        => now()
        ]);

        MovimientoMateriales::create([
            'fkTienda'              => $fkTienda,
            'fkMateriales'          => $productoId,
            'fkLotes'               => $nuevoLoteRegId,
            'clase_movimiento'      => '561',
            'tipo_movimiento'       => 'REGULARIZACION_LOTE',
            'cantidad'              => $diferenciaSinLote,
            'documento_material'    => $venta->numero_comprobante,
            'referencia'            => "Regularización existencia previa sin lote -> Lote: ||{$nuevoLoteRegId}||",
            'fecha_contabilizacion' => now(),
            'centro'                => $codigoCentro,
            'almacen'               => $codigoAlmacen,
            'origen_uso'            => 'regularizacion_lote',
            'unidad_medida_base'    => 'PZA',
            'posicion_documento'    => 0
        ]);

        Log::info([
            'evento'            => 'Regularización automática de lote por cambio a perecedero',
            'producto_id'       => $productoId,
            'lote_generado_id'  => $nuevoLoteRegId,
            'cantidad_sin_lote' => $diferenciaSinLote
        ]);
    }

    // Consultar lotes FIFO ordenados por vencimiento más próximo
    $lotes = DB::table('lotesalarma')
        ->where('producto_id', $productoId)
        ->where('fkTienda', $fkTienda)
        ->where('cantidad', '>', 0)
        ->orderBy('fecha_vencimiento', 'asc')
        ->get();

    $posicion = 1;
    $restante = $cantidadOriginal;
    $cantidadTomada = 0;

    foreach ($lotes as $lote) {
        if ($restante <= 0) break;

        $cantidadTomada = min($lote->cantidad, $restante);

        DB::table('lotesalarma')->where('id', $lote->id)->decrement('cantidad', $cantidadTomada);

        DB::table('lote_ventas')->insert([
            'venta_id'    => $ventaId,
            'lote_id'     => $lote->id,
            'cantidad'    => $cantidadTomada,
            'producto_id' => $productoId,
            'status'      => 'C',
            'created_at'  => now(),
            'updated_at'  => now()
        ]);

        MovimientoMateriales::create([
            'fkTienda'              => $fkTienda,
            'fkMateriales'          => $productoId,
            'fkLotes'               => $lote->id,
            'clase_movimiento'      => '601',
            'tipo_movimiento'       => 'VENTA',
            'cantidad'              => $cantidadTomada * -1,
            'documento_material'    => $venta->numero_comprobante,
            'referencia'            => "Vent ID: ||{$ventaId}|| : (Lote: ||{$lote->id}||)",
            'fecha_contabilizacion' => now(),
            'centro'                => $codigoCentro,
            'almacen'               => $codigoAlmacen,
            'origen_uso'            => $origenUso,
            'unidad_medida_base'    => 'PZA',
            'posicion_documento'    => $posicion
        ]);

        $restante -= $cantidadTomada;
        $posicion++;
    }

    if ($restante > 0) {
        throw new \Exception("Stock insuficiente en lotes para: {$producto->nombre}. Faltan: {$restante}");
    }
}


public function obtener(Request $request)
{
    $search = trim($request->input('search', ''));

    $query = Cliente::with('persona')
        ->whereHas('persona', function ($q) use ($search) {
            $q->where('estado', 1);
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('razon_social', 'LIKE', "%{$search}%")
                        ->orWhere('numero_documento', 'LIKE', "%{$search}%");
                });
            }
        });

    $clientes = $search === '' ? $query->limit(50)->get() : $query->limit(25)->get();

    return response()->json($clientes);
}

public function storeRapido(Request $request)
{
    $request->validate([
        'documento_id'     => 'required|integer',
        'numero_documento' => 'required|string|max:20',
        'razon_social'     => 'required|string|max:80',
        'direccion'        => 'nullable|string|max:80',
        'telefono'         => 'nullable|string|max:20',
    ]);

    return DB::transaction(function () use ($request) {
        $persona = Persona::where('numero_documento', $request->numero_documento)->first();

        if (!$persona) {
            $persona = Persona::create([
                'razon_social'     => $request->razon_social,
                'direccion'        => $request->direccion ?: 'Ciudad',
                'tipo_persona'     => 'natural',
                'estado'           => 1,
                'documento_id'     => $request->documento_id,
                'numero_documento' => $request->numero_documento,
                'telefono'         => $request->telefono,
            ]);
        }

        $cliente = Cliente::firstOrCreate(
            ['persona_id' => $persona->id],
            ['fkTienda'   => session('user_fkTienda')]
        );

        return response()->json([
            'success' => true,
            'cliente' => [
                'id'               => $cliente->id,
                'numero_documento' => $persona->numero_documento,
                'razon_social'     => $persona->razon_social,
            ]
        ]);
    });
}



    private function descontarDeLotes($ventaId, $productoId, $cantidad, $fkTienda) {
    $lotes = DB::table('lotesalarma')
        ->where('producto_id', $productoId)
        ->where('fkTienda', $fkTienda)
        ->where('cantidad', '>', 0)
        ->orderBy('fecha_vencimiento', 'asc')
        ->get();

    foreach ($lotes as $lote) {
        if ($cantidad <= 0) break;
        $cantidadTomada = min($lote->cantidad, $cantidad);

        // 1. Descontar del lote
        DB::table('lotesalarma')->where('id', $lote->id)->decrement('cantidad', $cantidadTomada);

        // 2. REGISTRAR DE QUÉ LOTE SALIÓ (Trazabilidad)
        DB::table('lote_ventas')->insert([
            'venta_id' => $ventaId,
            'lote_id' => $lote->id,
            'cantidad' => $cantidadTomada,
            'created_at' => now()
        ]);

        $cantidad -= $cantidadTomada;
    }
}

    private function evaluarFormula($formula, $A)
{
    try {

        // 🔥 1. convertir porcentajes (12% → 0.12)
        $formula = preg_replace_callback('/(\d+(\.\d+)?)%/', function ($match) {
            return $match[1] / 100;
        }, $formula);

        // 🔥 2. reemplazar variable A
        $formula = str_replace('A', $A, $formula);

        // 🔥 3. parsear expresión
        $parser = new StdMathParser();
        $AST = $parser->parse($formula);

        // 🔥 4. evaluar
        $evaluator = new Evaluator();
        $resultado = $AST->accept($evaluator);

        return round($resultado, 2);

    } catch (\Exception $e) {

        return 0;
    }
}
// Función para descontar usando FEFO y registrar trazabilidad
private function descontarLotesTrazabilidad($ventaId, $productoId, $cantidad, $fkTienda) {
    $lotes = DB::table('lotesalarma')
        ->where('producto_id', $productoId)
        ->where('fkTienda', $fkTienda)
        ->where('cantidad', '>', 0)
        ->orderBy('fecha_vencimiento', 'asc')
        ->get();

    foreach ($lotes as $lote) {
        if ($cantidad <= 0) break;
        $tomar = min($lote->cantidad, $cantidad);
        // Registrar trazabilidad exacta
        DB::table('lote_ventas')->insert([
            'venta_id' => $ventaId,
            'lote_id' => $lote->id,
            'producto_id' => $productoId,
            'cantidad' => $tomar,
            'created_at' => now(),
            'status' => 'C' // I = Inactivo (descontado), A = Activo (devuelto)
        ]);

        $cantidad -= $tomar;
    }
}


// Función para devolver stock a los lotes originales exactos
private function devolverLotesTrazabilidad($ventaId, $productoId, $cantidadDevuelta, $fkTienda)
{
    $venta = Venta::findOrFail($ventaId);
    $producto = Producto::findOrFail($productoId);
    $cantidadRestante = (int) $cantidadDevuelta;
    if ($cantidadRestante <= 0) return;

    $centro = Centro::join('tienda', 'centro.id', '=', 'tienda.fkCentro')
        ->where('tienda.idTienda', session('user_fkTienda'))
        ->select('centro.*', 'tienda.nombre as nombre_tienda')
        ->first();

    $codigoCentro  = session('centro') ?? ($centro->codigo ?? null);
    $codigoAlmacen = session('centro') ?? ($centro->codigo ?? centroController::obtenerAlmacenPrincipal($fkTienda));
    $docMaterial   = $venta->numero_comprobante ?: "DEV-{$ventaId}";

    // CASO A: NO PERECEDERO
    if ($producto->perecedero == 0 || $producto->perecedero == '0') {
        MovimientoMateriales::create([
            'fkTienda'              => $fkTienda,
            'fkMateriales'          => $productoId,
            'fkLotes'               => null,
            'clase_movimiento'      => '653',
            'tipo_movimiento'       => 'DEVOLUCION',
            'cantidad'              => $cantidadRestante,
            'documento_material'    => $docMaterial,
            'referencia'            => "||Dev Vent#||{$ventaId}||(No perecedero)||",
            'fecha_contabilizacion' => now(),
            'centro'                => $codigoCentro,
            'almacen'               => $codigoAlmacen,
            'origen_uso'            => 'devolucion_cliente',
            'unidad_medida_base'    => 'PZA',
            'posicion_documento'    => 1,
            'created_at'            => now(),
            'updated_at'            => now()
        ]);
        return;
    }

    // CASO B: PERECEDERO (LIFO sobre lote_ventas)
    $registros = DB::table('lote_ventas')
        ->where('venta_id', $ventaId)
        ->where('producto_id', $productoId)
        ->where('cantidad', '>', 0)
        ->orderBy('id', 'desc')
        ->get();

    $posicion = 1;
    foreach ($registros as $reg) {
        if ($cantidadRestante <= 0) break;
        $regresar = min($reg->cantidad, $cantidadRestante);

        DB::table('lotesalarma')->where('id', $reg->lote_id)->increment('cantidad', $regresar);

        MovimientoMateriales::create([
            'fkTienda'              => $fkTienda,
            'fkMateriales'          => $productoId,
            'fkLotes'               => $reg->lote_id,
            'clase_movimiento'      => '653',
            'tipo_movimiento'       => 'DEVOLUCION',
            'cantidad'              => $regresar,
            'documento_material'    => $docMaterial,
            'referencia'            => "||Dev Vent#||{$ventaId}||",
            'fecha_contabilizacion' => now(),
            'centro'                => $codigoCentro,
            'almacen'               => $codigoAlmacen,
            'origen_uso'            => 'devolucion_cliente',
            'unidad_medida_base'    => 'PZA',
            'posicion_documento'    => $posicion,
            'created_at'            => now(),
            'updated_at'            => now()
        ]);

        DB::table('lote_ventas')->where('id', $reg->id)->update([
            'status'     => ($regresar == $reg->cantidad) ? 'D' : 'P',
            'cantidad'   => $reg->cantidad - $regresar,
            'updated_at' => now()
        ]);

        $cantidadRestante -= $regresar;
        $posicion++;
    }
}


public function storeCC(UpdateVentaRequest $request)
{
    $lockKey = 'update_venta_' . auth()->id();
    if (!Cache::add($lockKey, true, 10)) {
        return redirect()->back()->with('error', 'La venta ya se está procesando. Por favor, espera.');
    }

    try {
        if (!Auth::check()) return redirect()->route('login');

        // Bloquear reenvío de formularios ya procesados (botón Atrás del navegador)
$formToken = $request->input('form_token');
if ($formToken && !Cache::add('form_venta_token_' . $formToken, true, 3600)) {
    return redirect()->route('ventas.index')->with('error', 'Esta venta ya fue contabilizada anteriormente.');
}


        DB::beginTransaction();

        $fkTienda  = session('user_fkTienda');
        $idventa   = $request->idventa;
        $user_id   = auth()->id();
        $tipofolio = $request->input('TipoFolio', 'A');

        // Definir canal base: Venta Directa (idventa == 0) vs Cierre de Preventa en Caja (idventa > 0)
        $esVentaDirecta = ($idventa == null || $idventa == 0);
        $canalBase = $esVentaDirecta ? 'cierre_venta_directa' : 'cierre_venta_caja';

        // Respaldo de comprobante si viene vacío en Folio Manual (F)
        $comprobante_id = $request->comprobante_id;
        if (empty($comprobante_id)) {
            $compDefault = Comprobante::where('fkTienda', $fkTienda)
                ->where('ClaveVista', 'DV')
                ->orderByDesc('defauldoc')
                ->first();
            $comprobante_id = $compDefault?->id;
        }

        $arrayidcuenta       = $request->get('arrayidcuenta', []);
        $arraymonto          = $request->get('arraymonto', []);
        $arraytipomovimiento = $request->get('arraytipomovimiento', []);
        $arraytipo_arqueo    = $request->get('arraytipo_arqueo', []);

        // Exigir partidas manuales en Folio Manual (F) para nunca usar la plantilla del comprobante
        if ($tipofolio === 'F' && empty($arrayidcuenta)) {
            throw new \Exception("En Folio Manual (F) debe agregar al menos una partida contable manualmente.");
        }

        // Validar cuadre contable en modos Manual (M) y Folio Manual (F)
        if (in_array($tipofolio, ['M', 'F']) && !empty($arrayidcuenta)) {
            $sumaDebe = 0;
            $sumaHaber = 0;
            foreach ($arrayidcuenta as $idx => $cta) {
                $m = floatval($arraymonto[$idx] ?? 0);
                if (($arraytipomovimiento[$idx] ?? '') === 'D') $sumaDebe += $m;
                if (($arraytipomovimiento[$idx] ?? '') === 'H') $sumaHaber += $m;
            }
            if (round($sumaDebe, 2) !== round($sumaHaber, 2)) {
                throw new \Exception("El folio contable está descuadrado: Debe (Q. {$sumaDebe}) vs Haber (Q. {$sumaHaber}).");
            }
        }

             // ✅ VALIDAR AQUÍ (ANTES DE INSERTAR VENTA O FOLIO)
        \App\Services\ArqueoCajaService::validarComprobanteContraCajaActiva(
            (int) $user_id,
            (int) $fkTienda,
            $comprobante_id ? (int) $comprobante_id : null,
            $tipofolio,
            $arrayidcuenta
        );
        

        // 1. RECUPERAR O CREAR VENTA
        if ($esVentaDirecta) {
            $comprobantenomenclatura = Comprobante::findOrFail($comprobante_id);
            $numero_comprobante = $request->numero_comprobante;

            if (empty($numero_comprobante) || $numero_comprobante == '0') {
                $ultimoNumero = Venta::where('fkTienda', $fkTienda)->lockForUpdate()->count();
                $numero_comprobante = ($ultimoNumero + 1) . $tipofolio . $comprobantenomenclatura->ClaveVista . $comprobantenomenclatura->id;
            }
   
            $venta = Venta::create([
                'fecha_hora'         => $request->fecha_hora,
                'impuesto'           => $request->impuesto,
                'numero_comprobante' => $numero_comprobante,
                'total'              => $request->total,
                'estado'             => 1,
                'comprobante_id'     => $comprobante_id,
                'cliente_id'         => $request->cliente_id,
                'user_id'            => $user_id,
                'fkTienda'           => $fkTienda,
                'TipoFolio'          => $tipofolio,
                'fkfactura'          => '',
                'fkFolio'            => 0,
                'fkUserCC'           => $user_id,
                'created_at'         => now(),
                'fkUserCreate'       => $user_id,
            ]);
        } else {
            $venta = Venta::findOrFail($idventa);
            $datosUpdate = [
                'impuesto'       => $request->impuesto,
                'total'          => $request->total,
                'comprobante_id' => $comprobante_id,
                'cliente_id'     => $request->cliente_id,
                'TipoFolio'      => $tipofolio,
                'fkUserCC'       => $user_id,
            ];
            if (!empty($request->numero_comprobante) && $request->numero_comprobante != '0') {
                $datosUpdate['numero_comprobante'] = $request->numero_comprobante;
            }
            $venta->update($datosUpdate);
        }

        // 2. GENERAR FOLIO Y DETALLE CONTABLE (Estructura libre en F o plantilla en A/M)
        $folio = Folio::create([
            'descripcion'          => "Venta n.{$venta->id}, comprobante: {$venta->numero_comprobante}",
            'cabecera'             => 'Venta cerrada por caja.',
            'EstatusContable'      => 'C',
            'TipoFolio'            => $tipofolio,
            'FechaContabilizacion' => now(),
            'fkComprobante'        => $venta->comprobante_id,
            'fkUsuario'            => $user_id,
            'fkTienda'             => $fkTienda,
            'idOrigen'             => $venta->id,
            'TipoMovimiento'       => 'V'
        ]);

        $lineasContables = [];

        if (!empty($arrayidcuenta)) {
            foreach ($arrayidcuenta as $cont => $cuentaId) {
                $montoLinea      = floatval($arraymonto[$cont] ?? 0);
                $naturalezaLinea = $arraytipomovimiento[$cont] ?? 'D';
                $tipoArqueoRaw   = $arraytipo_arqueo[$cont] ?? null;
                $tipoArqueoLinea = (!empty($tipoArqueoRaw) && $tipoArqueoRaw !== 'NO_APLICA') ? $tipoArqueoRaw : null;

                DetalleFolio::create([
                    'Monto'             => $montoLinea,
                    'Naturaleza'        => $naturalezaLinea,
                    'tipo_arqueo'       => $tipoArqueoLinea,
                    'fkCuenetaContable' => $cuentaId,
                    'fkUsuario'         => $user_id,
                    'fkTienda'          => $fkTienda,
                    'fkFolio'           => $folio->idFolio,
                    'created_at'        => now(),
                    'updated_at'        => now()
                ]);

                $lineasContables[] = [
                    'cuenta_id'   => $cuentaId,
                    'naturaleza'  => $naturalezaLinea,
                    'monto'       => $montoLinea,
                    'tipo_arqueo' => $tipoArqueoLinea,
                ];
            }
        }

        // 3. PREPARAR ARREGLOS, REGLAS Y MAPA DE ORIGEN_USO POR PRODUCTO (INTACTO)
        $arrayProducto_id     = $request->get('arrayidproducto', []);
        $arrayProducto_origen = $request->get('arrayproducto_origen', []);
        $arrayCantidad        = $request->get('arraycantidad', []);
        $arrayPrecioVenta     = $request->get('arrayprecioventa', []);
        $arrayDescuento       = $request->get('arraydescuento', []);
        $arrayRegla           = $request->get('arrayregla', []);

        $reglasIds = collect($arrayRegla)->filter()->flatMap(fn($r) => explode(',', $r))->unique()->values();
        $reglasMap = DB::table('reglas_precios')->whereIn('id', $reglasIds)->get()->keyBy('id');

        $cantidadesOriginalesMap = DB::table('producto_venta')
            ->where('venta_id', $venta->id)
            ->select('producto_id', DB::raw('SUM(cantidad) as total_cant'))
            ->groupBy('producto_id')
            ->pluck('total_cant', 'producto_id')
            ->toArray();

        $cantidadesNuevasMap  = [];
        $origenPorProductoMap = [];
        $lineasLimpias        = [];

        foreach ($arrayProducto_id as $cont => $productoId) {
            $cantidadNueva = intval($arrayCantidad[$cont] ?? 0);
            if ($cantidadNueva <= 0) continue;

            $precioVenta      = floatval($arrayPrecioVenta[$cont] ?? 0);
            $descuento        = floatval($arrayDescuento[$cont] ?? 0);
            $reglaRaw         = $arrayRegla[$cont] ?? null;
            $subtotalRenglon  = ($cantidadNueva * $precioVenta) - $descuento;
            $productoOrigenId = !empty($arrayProducto_origen[$cont]) ? $arrayProducto_origen[$cont] : null;

            if ($productoOrigenId === null && !empty($reglaRaw)) {
                foreach (explode(',', $reglaRaw) as $rId) {
                    $regla = $reglasMap->get($rId);
                    if (!$regla || $regla->tipo_regla !== 'bonificacion') continue;

                    if (empty($regla->producto_bonificacion_id) && $regla->tipo_beneficio !== 'eleccion_libre') {
                        $productoOrigenId = $productoId;
                    } elseif ($subtotalRenglon <= 0) {
                        $productoOrigenId = $regla->producto_id ?? collect($arrayProducto_id)
                            ->first(function ($idCand, $idxCand) use ($arrayRegla, $rId, $arrayCantidad, $arrayPrecioVenta, $arrayDescuento) {
                                $subCand = (intval($arrayCantidad[$idxCand]) * floatval($arrayPrecioVenta[$idxCand])) - floatval($arrayDescuento[$idxCand] ?? 0);
                                return $subCand > 0 && in_array($rId, explode(',', $arrayRegla[$idxCand] ?? ''));
                            });
                    }
                }
            }

            $cantidadesNuevasMap[$productoId] = ($cantidadesNuevasMap[$productoId] ?? 0) + $cantidadNueva;

            $origenMov = $this->resolverOrigenMovimiento($canalBase, $reglaRaw, $productoOrigenId, $subtotalRenglon, $reglasMap);
            if (!isset($origenPorProductoMap[$productoId]) || $origenMov === 'bonificacion_venta') {
                $origenPorProductoMap[$productoId] = $origenMov;
            }

            $lineasLimpias[] = [
                'venta_id'           => $venta->id,
                'producto_id'        => $productoId,
                'producto_origen_id' => $productoOrigenId,
                'cantidad'           => $cantidadNueva,
                'precio_venta'       => $precioVenta,
                'descuento'          => $descuento,
                'fkTienda'           => $fkTienda,
                'fkRegla'            => !empty($reglaRaw) ? $reglaRaw : null,
                'created_at'         => now(),
                'updated_at'         => now(),
            ];
        }

        // 4. CONCILIACIÓN NETA DE INVENTARIO (INTACTO)
        $todosLosProductosIds = array_unique(array_merge(array_keys($cantidadesOriginalesMap), array_keys($cantidadesNuevasMap)));

        foreach ($todosLosProductosIds as $prodId) {
            $cantOrig = intval($cantidadesOriginalesMap[$prodId] ?? 0);
            $cantNuev = intval($cantidadesNuevasMap[$prodId] ?? 0);

            if ($cantNuev < $cantOrig) {
                $cantidadDevuelta = $cantOrig - $cantNuev;

                $this->devolverLotesTrazabilidad($venta->id, $prodId, $cantidadDevuelta, $fkTienda);

                DB::table('devoluciones_venta')->insert([
                    'venta_id'          => $venta->id,
                    'producto_id'       => $prodId,
                    'cantidad_devuelta' => $cantidadDevuelta,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            } elseif ($cantNuev > $cantOrig) {
                $origenFinal = $origenPorProductoMap[$prodId] ?? $canalBase;
                $this->descontarLotesConTrazabilidad($venta->id, $prodId, $cantNuev - $cantOrig, $fkTienda, $origenFinal);
            }
        }

        // 5. RECONSTRUIR DETALLE LIMPIO EN PRODUCTO_VENTA (INTACTO)
        DB::table('producto_venta')->where('venta_id', $venta->id)->delete();
        if (!empty($lineasLimpias)) {
            DB::table('producto_venta')->insert($lineasLimpias);
        }

        // 6. FINALIZAR VENTA
        $venta->update(['estado' => 2, 'fkFolio' => $folio->idFolio]);

        // 7. IMPACTO UNIFICADO EN ARQUEO DE CAJA (NO USA PLANTILLA SI ES FOLIO MANUAL 'F')
        if (!empty($lineasContables)) {
            if ($tipofolio !== 'F') {
                $mapaArqueoPlantilla = DB::table('detalle_comprobantes')
                    ->where('fkComprobante', $venta->comprobante_id)
                    ->pluck('tipo_arqueo', 'fkCuentaContable')
                    ->toArray();

                foreach ($lineasContables as &$linea) {
                    if (empty($linea['tipo_arqueo'])) {
                        $arqueoPlantilla = $mapaArqueoPlantilla[$linea['cuenta_id']] ?? null;
                        if (!empty($arqueoPlantilla) && $arqueoPlantilla !== 'NO_APLICA') {
                            $linea['tipo_arqueo'] = $arqueoPlantilla;
                        }
                    }
                }
                unset($linea);
            }
        } elseif ($tipofolio !== 'F') {
            $cuentasPlantilla = DB::table('detalle_comprobantes')
                ->where('fkComprobante', $venta->comprobante_id)
                ->get();

            foreach ($cuentasPlantilla as $cp) {
                $lineasContables[] = [
                    'cuenta_id'   => $cp->fkCuentaContable,
                    'naturaleza'  => $cp->Naturaleza,
                    'monto'       => $this->evaluarFormula($cp->formula ?? 'A', floatval($venta->total)),
                    'tipo_arqueo' => (!empty($cp->tipo_arqueo) && $cp->tipo_arqueo !== 'NO_APLICA') ? $cp->tipo_arqueo : null,
                ];
            }
        }

        \App\Services\ArqueoCajaService::procesarMovimientoContable(
            $user_id,
            $fkTienda,
            $venta->comprobante_id,
            $lineasContables,
            'VENTA',
            $venta->id,
            0,
            "Venta #{$venta->id} - {$venta->numero_comprobante}",
            $folio->idFolio
        );

        

        DB::commit();
        Cache::forget($lockKey);

        $urlDestino = route('ventas.show', $venta->id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'     => true,
                'message'     => 'Cierre de caja exitoso',
                'redirect_to' => $urlDestino,
            ]);
        }

        return redirect($urlDestino)->with('success', 'Cierre de caja exitoso');

    } catch (\Exception $e) {
        DB::rollBack();
        Cache::forget($lockKey);
        return response()->json(['error' => $e->getMessage()], 500);
    }
}


public function buscar(Request $request)
{
    $nombre = $request->texto;
$fkTienda = session('user_fkTienda');

                $subquery = DB::table('compra_producto')
            ->select('producto_id', DB::raw('MAX(created_at) as max_created_at'))
            ->where('fkTienda',$fkTienda)
            ->groupBy('producto_id');

        $productos = Producto::join('compra_producto as cpr', function ($join) use ($subquery) {
            $join->on('cpr.producto_id', '=', 'productos.id')
                ->whereIn('cpr.created_at', function ($query) use ($subquery) {
                    $query->select('max_created_at')
                        ->fromSub($subquery, 'subquery')
                        ->whereRaw('subquery.producto_id = cpr.producto_id');
                });
        })
            ->select('productos.nombre', 'productos.id', 'productos.stock', 'cpr.precio_venta')
            ->where('productos.fkTienda',$fkTienda)
            ->where('productos.estado', 1)
            ->where('nombre', 'like', '%'.$nombre.'%')
            ->where('productos.stock', '>', 0)
            ->get();

            return $productos;
}

       public function cobrarventas($idventa)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        if(Auth::check()){
        $id=$idventa;
        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        $cuentasContables = CuentaContable::where('fkTienda', $fkTienda)->get();

        $subquery = DB::table('compra_producto')
            ->select('producto_id', DB::raw('MAX(created_at) as max_created_at'))
            ->where('fkTienda',$fkTienda)
            ->groupBy('producto_id');

        $productos = Producto::join('compra_producto as cpr', function ($join) use ($subquery) {
            $join->on('cpr.producto_id', '=', 'productos.id')
                ->whereIn('cpr.created_at', function ($query) use ($subquery) {
                    $query->select('max_created_at')
                        ->fromSub($subquery, 'subquery')
                        ->whereRaw('subquery.producto_id = cpr.producto_id');
                });
        })
            ->select('productos.nombre', 'productos.id', 'productos.stock', 'cpr.precio_venta')
            ->where('productos.fkTienda',$fkTienda)
            ->where('productos.estado', 1)
            ->where('productos.stock', '>', 0)
            ->get();

        $clientes = Cliente::whereHas('persona', function ($query) {
            $query->where('estado', 1);
        })->get();

$ctxCaja      = \App\Services\ArqueoCajaService::obtenerTurnoActivoYComprobantes(Auth::id(), $fkTienda, 'DV');
$comprobantes = $ctxCaja['comprobantes'];
$turnoActivo  = $ctxCaja['turnoActivo'];

        $ventacabecera = DB::table('ventas as v')
        ->join('producto_venta as pv', 'pv.venta_id', '=', 'v.id')
        ->join('clientes as cl', 'cl.id', '=', 'v.cliente_id')
        ->join('personas as pr', 'pr.id', '=', 'cl.persona_id')
        ->join('tienda as t', 't.idTienda', '=', 'v.fkTienda')
        ->join('comprobantes as cm', 'cm.id', '=', 'v.comprobante_id')
        ->join('users as u', 'u.id', '=', 'v.user_id')
        ->join('productos as pro', 'pro.id', '=', 'pv.producto_id')
        ->select('v.id as idventa','pro.nombre as nameProducto','pv.precio_venta','pro.stock','pv.producto_id','pv.cantidad','pv.descuento','cm.formula', 'v.cliente_id', 'v.comprobante_id','t.idTienda', 'v.id', 'v.fecha_hora', 'v.numero_comprobante', 'v.total', 'pr.razon_social', 'pr.numero_documento', 't.Nombre', 'u.name', 'v.estado',
        'cm.tipo_comprobante', 'pr.tipo_persona')
        ->where('v.fkTienda',$fkTienda)
        ->where('v.id',$idventa)
        ->where('v.estado',1)
        ->distinct()
        ->get();



        $selectedItemId=$ventacabecera->first()->cliente_id ?? null;
        $selectedItemIdcomp=$ventacabecera->first()->comprobante_id ?? null;
        $comprobantenumero=$ventacabecera->first()->numero_comprobante ?? null;
        $idventa=$ventacabecera->first()->idventa ?? null;
        $ctxCaja      = \App\Services\ArqueoCajaService::obtenerTurnoActivoYComprobantes(Auth::id(), $fkTienda, 'DV');
        $comprobantes = $ctxCaja['comprobantes'];
        $turnoActivo  = $ctxCaja['turnoActivo'];

        return view('arqueocaja.ventasdirecta', compact('productos', 'clientes', 'comprobantes', 'ventacabecera', 'selectedItemId', 'selectedItemIdcomp', 'comprobantenumero', 'cuentasContables', 'idventa', 'turnoActivo'));


    } else{
        return redirect()->route('login');
    }
    }



public function generarRecibo($arqueocaja)
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }

    $fkTienda = session('user_fkTienda');
    $Tienda = Tienda::where('idTienda', $fkTienda)->first();

    $ventas = DB::table('ventas as v')
        ->join('producto_venta as pv', 'pv.venta_id', '=', 'v.id')
        ->join('clientes as cl', 'cl.id', '=', 'v.cliente_id')
        ->join('personas as pr', 'pr.id', '=', 'cl.persona_id')
        ->join('tienda as t', 't.idTienda', '=', 'v.fkTienda')
        ->join('comprobantes as cm', 'cm.id', '=', 'v.comprobante_id')
        ->join('plantillahtml as ph', 'ph.id', '=', 'cm.fkPlantillaHtml')
        ->join('users as u', 'u.id', '=', 'v.user_id')
        ->join('productos as pd','pd.id','=','producto_id')
        ->select(
            'ph.id as idPlantilla',
            't.logo', 'v.id', 'v.fecha_hora', 'v.numero_comprobante', 'v.total',
            'pr.razon_social', 'pr.numero_documento', 't.Nombre', 'u.name', 'v.estado',
            'cm.tipo_comprobante','pr.tipo_persona','pv.producto_id','pv.cantidad',
            'pd.nombre as nombreproducto','pv.precio_venta as precioventa'
        )
        ->where('v.id', $arqueocaja)
        ->where('t.idTienda', $fkTienda)
        ->orderByDesc('v.id')
        ->get();

    $plantilla = DB::table('plantillahtml')
        ->select('cabecera','detalle','pie','consulta','fkDesignDocument')
        ->where('fkTienda', $fkTienda)
        ->where('id', $ventas->first()->idPlantilla)
        ->orderBy('id','DESC')
        ->first();

    $desingDocument = DB::table('documentdesigns')
        ->where('id', $plantilla->fkDesignDocument)
        ->orderBy('id','DESC')
        ->first();

    $cabecera = $plantilla->cabecera;
    $detalle = $plantilla->detalle;
    $pie = $plantilla->pie;
    $consulta = $plantilla->consulta;

    $tokens = ['idventa' => $ventas->first()->id, 'idtienda' => $fkTienda];
    $numFilas = $ventas->count();

    // Si height_mm o width_mm es null, dar valor por defecto

    $altura = ($desingDocument->alto_pt ?? 205) + ($numFilas * 15);
    $ancho = $desingDocument->ancho_pt ?? 226.77;
    $orientacion = $desingDocument->orientation ?? 'portrait';

    $cons = $this->procesarConsulta($consulta, $tokens);
    $tokenss = $this->ejecutarconsulta($cons);

    $htmlFinal = $this->procesarPlantilla($cabecera, $detalle, $pie, $tokenss['columnas'], $tokenss['filas']);

    $pdf = Pdf::loadHTML($htmlFinal)->setPaper([0, 0, $ancho, $altura], $orientacion);

    // Crear carpeta si no existe
    $rutaCarpeta = storage_path('app/public/recibos');
    if (!file_exists($rutaCarpeta)) {
        mkdir($rutaCarpeta, 0777, true);
    }

    // Guardar PDF
    $rutaArchivo = $rutaCarpeta.'/recibo_'.$arqueocaja.'.pdf';
    $pdf->save($rutaArchivo);

    // Finalmente, abrir en el navegador
    return $rutaArchivo;
}

function procesarConsulta($consulta, $tokens)
{
    $consultaprocesada = $consulta;

    foreach ($tokens as $token => $valor) {
        $pattern = '/@{{\s*' . preg_quote($token, '/') . '\s*}}/';
        $consultaprocesada = preg_replace($pattern, $valor, $consultaprocesada);
    }

    return $consultaprocesada;
}

public function generarReporteVentasDiarias(Request $request)
{
    if(!Auth::check()){
        return redirect()->route('login');
    }

    try {
        $fkTienda = session('user_fkTienda');
        
        // Tu función se mantiene igual, procesando por POST:
        $fechaInicio = $request->input('fecha_inicio', date('Y-m-d'));
        $fechaFin = $request->input('fecha_fin', date('Y-m-d'));


        // 1. Obtener la plantilla activa por defecto para la vista "DV" en esta tienda
        $plantillaDefault = DB::table('comprobantes as c')
            ->join('plantillahtml as ph', 'ph.id', '=', 'c.fkPlantillaHtml')
            ->select('ph.id', 'ph.cabecera', 'ph.detalle', 'ph.pie', 'ph.consulta', 'ph.fkDesignDocument')
            ->where('c.fkTienda', $fkTienda)
            ->where('c.ClaveVista', 'DV')
            ->where('c.defauldoc', 1)
            ->where('c.estado', 1) // Asegurar que el comprobante esté activo
            ->first();

        if (!$plantillaDefault) {
            return redirect()->back()->with('error', 'No se encontró un formato de comprobante predeterminado (defauldoc = 1) asignado a la vista "DV" para esta tienda.');
        }

        // 2. Obtener los parámetros físicos de impresión de la tabla documentdesigns
        $designDocument = DB::table('documentdesigns')
            ->where('id', $plantillaDefault->fkDesignDocument)
            ->first();

        // Valores de contingencia si no se encuentra el diseño físico
        $anchoPdf = $designDocument->ancho_pt ?? 226.77; 
        $alturaPdf = $designDocument->alto_pt ?? 842;   
        $orientacionPdf = ($designDocument && $designDocument->orientacion_vertical == 1) ? 'portrait' : 'landscape';

        // 3. Obtener todas las ventas completadas dentro del rango de fechas
        $ventasDelDia = DB::table('ventas')
            ->where('fkTienda', $fkTienda)
            ->whereBetween(DB::raw('DATE(fecha_hora)'), [$fechaInicio, $fechaFin])
            ->where('estado', 2) // Ventas completadas
            ->pluck('id'); 

        if ($ventasDelDia->isEmpty()) {
            return redirect()->back()->with('error', "No se encontraron ventas registradas desde el {$fechaInicio} hasta el {$fechaFin}.");
        }

        $htmlAcumulado = "";

        // 4. Iterar sobre cada venta aplicando la plantilla "DV" predeterminada
        foreach ($ventasDelDia as $index => $ventaId) {
            
            // Inyectamos el ID de la venta actual y la tienda en los tokens de la consulta de la plantilla
            $tokens = ['idventa' => $ventaId, 'idtienda' => $fkTienda];
            $cons = $this->procesarConsulta($plantillaDefault->consulta, $tokens);
            $tokenss = $this->ejecutarconsulta($cons);

            // Validar la estructura de los datos devueltos para evitar errores en el renderizado
            if (!isset($tokenss['filas']) || !is_array($tokenss['filas'])) {
                $tokenss['filas'] = [];
                $tokenss['columnas'] = [];
            }

            // Generar el HTML de esta factura individual usando la estructura base unificada
            $htmlFactura = $this->procesarPlantilla(
                $plantillaDefault->cabecera, 
                $plantillaDefault->detalle, 
                $plantillaDefault->pie, 
                $tokenss['columnas'], 
                $tokenss['filas']
            );

            // Inyectar el salto de página/corte si NO es el último documento del lote
            if ($index < count($ventasDelDia) - 1) {
                $htmlFactura = '<div style="page-break-after: always;">' . $htmlFactura . '</div>';
            }

            $htmlAcumulado .= $htmlFactura;
        }

        $htmlContenedorGlobal = '<html><head><style>body { margin: 0; padding: 0; }</style></head><body>' . $htmlAcumulado . '</body></html>';

        $options = [
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true
        ];

        // 5. Construir y guardar el PDF final
        $pdf = Pdf::loadHTML($htmlContenedorGlobal)
            ->setOptions($options)
            ->setPaper([0, 0, $anchoPdf, $alturaPdf], $orientacionPdf);

        $rutaCarpeta = storage_path('app/public/reportes_diarios');
        if (!file_exists($rutaCarpeta)) {
            mkdir($rutaCarpeta, 0777, true);
        }

        $nombreArchivo = 'lote_ventas_DV_' . $fechaInicio . '_al_' . $fechaFin . '.pdf';
        $rutaArchivo = $rutaCarpeta . '/' . $nombreArchivo;
        $pdf->save($rutaArchivo);

        $urlPublicaPdf = asset('storage/reportes_diarios/' . $nombreArchivo);

        return redirect()->back()->with('pdf_url', $urlPublicaPdf);

    } catch (\Exception $e) {
        return redirect()->back()->with('error', 'Error crítico al procesar el lote DV: ' . $e->getMessage());
    }
}


function procesarPlantilla($cab, $htmlDetalle, $pi, $variablesGlobales, $detalle)
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }

    foreach ($variablesGlobales as $token => $valor) {

        $pattern = '/\{\{\s*' . preg_quote($valor, '/') . '\s*\}\}/';

        if($valor=="logo"){
            $compressed = $detalle[0][$valor];
            $compressed = trim($compressed);
            $compressed = str_replace(['"', "'"], '', $compressed);
            $compressed = preg_replace('/\s+/', '', $compressed);

       //     dd($compressed);
            $cab = preg_replace($pattern, $compressed, $cab);
        }
        else{
        $cab = preg_replace($pattern, $detalle[0][$valor], $cab);
        }
        $pi = preg_replace($pattern, $detalle[0][$valor], $pi);
    }
   $htmlFilas = "";

foreach ($detalle as $fila) {
    $row = $htmlDetalle;

    foreach ($variablesGlobales as $key => $value) {

        // Coincidir SOLO tokens como {{idventa}} (sin $)
        $pattern = '/{{\s*' . preg_quote($value, '/') . '\s*}}/';

        if (isset($fila[$value])) {
            $row = preg_replace($pattern, $fila[$value], $row);
        }
    }

    $htmlFilas .= $row;
}

    $htmlFinal = $cab . $htmlFilas . $pi;

    return $htmlFinal;
}

public function ejecutarconsulta($consulta)
    {
   $filas = DB::select($consulta);

    if (count($filas) == 0) {
        return [
            "columnas" => [],
            "filas" => []
        ];
    }

    // convierte los objetos stdClass en arrays
    $filasArray = array_map(function ($row) {
        return (array) $row;
    }, $filas);

    // columnas = keys del primer registro
    $columnas = array_keys($filasArray[0]);

    return [
        "columnas" => $columnas,
        "filas"    => $filasArray
    ];
    }


    /**
     * Display the specified resource.
     */
    public function show(Venta $venta)
    {
        return view('venta.show',compact('venta'));
    }

public function descontarStock($producto_id, $cantidadAVender) {
    // Buscamos los lotes de ese producto ordenados por el que vence más pronto
    $lotes = Lotesalarma::where('producto_id', $producto_id)
                ->where('cantidad', '>', 0)
                ->orderBy('fecha_vencimiento', 'asc')
                ->get();

    foreach ($lotes as $lote) {
        if ($cantidadAVender <= 0) break;

        if ($lote->cantidad >= $cantidadAVender) {
            $lote->decrement('cantidad', $cantidadAVender);
            $cantidadAVender = 0;
        } else {
            $cantidadAVender -= $lote->cantidad;
            $lote->update(['cantidad' => 0]);
        }
    }
}


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
public function destroy(string $id)
{
    if(!Auth::check()){
        return redirect()->route('login');
    }

    try{

        DB::beginTransaction();

        $venta = Venta::with('productos')->findOrFail($id);

        //Recorrer productos de la venta
        foreach($venta->productos as $producto){

            $cantidad = $producto->pivot->cantidad;

            DB::table('productos')
                ->where('id', $producto->id)
                ->update([
                    'stock' => DB::raw("stock + $cantidad")
                ]);

                        // Al devolver un producto de una venta específica:
$registrosLote = DB::table('lote_ventas')
    ->where('venta_id', $id)
    ->where('producto_id', $producto->id) // O buscar por producto
    ->get();

foreach ($registrosLote as $reg) {
    // Regresar la cantidad exacta a su lote de origen
    DB::table('lotesalarma')->where('id', $reg->lote_id)->increment('cantidad', $reg->cantidad);

    // Opcional: Eliminar o marcar como devuelto en lote_ventas
        DB::table('lote_ventas')->where('id', $reg->id)->update(['status' => 'A']);
}

        }

        \App\Services\ArqueoCajaService::revertirMovimiento((int) $id, 0);

        //Cambiar estado de la venta
        $venta->update([
            'estado' => 0,
            'fkUserAnular' => Auth::id(),
        ]);

        DB::commit();

        return redirect()->route('ventas.index')->with('success','Venta eliminada');

    }catch(Exception $e){

        DB::rollBack();
        return back()->withErrors($e->getMessage());

    }
}

 public function storeReglas(Request $request)
    {
        // Validación básica del carrito entrante
        $request->validate([
            'productos' => 'required|array',
            'productos.*.id' => 'required|integer|exists:productos,id',
            'productos.*.cantidad' => 'required|numeric|min:1',
            // En caso de que la opción B requiera autorización, el front puede enviar qué combos confirmar
            'combos_confirmados' => 'nullable|array' 
        ]);

        $fkTienda = auth()->user()->fkTienda; // ID de tienda del usuario logueado
        $productosOriginales = $request->input('productos');
        $combosConfirmadosFront = $request->input('combos_confirmados', []);

        DB::beginTransaction();

        try {
            // 1. FASE DE COMBOS: Evaluamos promociones grupales primero
            $analisisCombos = $this->motorPrecios->evaluarCombosMixtos($productosOriginales, $fkTienda);
            
            $combosAGuardar = [];
            $productosParaMayoreo = $analisisCombos['carrito_sobrante'];

            // Filtro por si la tienda exige confirmación de combos y el usuario rechazó alguno
            foreach ($analisisCombos['combos_aplicados'] as $combo) {
                // Si viene vacío asumimos que aplica directo, si no, validamos que esté en los confirmados
                if (empty($combosConfirmadosFront) || in_array($combo['regla_id'], $combosConfirmadosFront)) {
                    $combosAGuardar[] = $combo;
                } else {
                    // Si el usuario rechazó el combo, devolvemos sus piezas al flujo normal de venta individual
                    $requisitos = DB::table('menu_promocion_items')->where('regla_precio_id', $combo['regla_id'])->get();
                    foreach ($requisitos as $req) {
                        $cantidadADevolver = $req->cantidad_requerida * $combo['cantidad_armada'];
                        $productosParaMayoreo[] = ['id' => $req->producto_id, 'cantidad' => $cantidadADevolver];
                    }
                }
            }

            $granTotalFactura = 0;
            $lineasDetalleVenta = [];

            // 2. FASE INDIVIDUAL: Procesar el inventario restante para precios unitarios, mayoreo o 3x2
            foreach ($productosParaMayoreo as $item) {
                $calculoItem = $this->motorPrecios->procesarLineaCarrito($item['id'], $item['cantidad'], $fkTienda);
                
                $granTotalFactura += $calculoItem['subtotal'];
                $lineasDetalleVenta[] = [
                    'producto_id'     => $calculoItem['producto_id'],
                    'tipo'            => 'producto_individual',
                    'cantidad'        => $calculoItem['cantidad'],
                    'precio_unitario' => $calculoItem['precio_final_und'],
                    'subtotal'        => $calculoItem['subtotal'],
                    'regla_aplicada'  => $calculoItem['regla_aplicada']
                ];
            }

            // Sumar los subtotales de los combos que sí fueron aceptados/aplicados
            foreach ($combosAGuardar as $combo) {
                $granTotalFactura += $combo['subtotal'];
                $lineasDetalleVenta[] = [
                    'producto_id'     => null, // Al ser combo mixto agrupa varios productos
                    'tipo'            => 'combo_mixto',
                    'cantidad'        => $combo['cantidad_armada'],
                    'precio_unitario' => $combo['precio_combo'],
                    'subtotal'        => $combo['subtotal'],
                    'regla_aplicada'  => $combo['nombre_promo']
                ];
            }

            // 3. REGISTRO EN BASE DE DATOS Y AJUSTE DE STOCK
            // Insertar cabecera de la venta (Ejemplo referencial de tu tabla de ventas)
            $ventaId = DB::table('ventas')->insertGetId([
                'total'      => $granTotalFactura,
                'fkTienda'   => $fkTienda,
                'user_id'    => auth()->id(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // Insertar detalles de la venta y rebajar inventario físico
            foreach ($lineasDetalleVenta as $detalle) {
                DB::table('venta_detalles')->insert([
                    'venta_id'        => $ventaId,
                    'producto_id'     => $detalle['producto_id'],
                    'cantidad'        => $detalle['cantidad'],
                    'precio_unitario' => $detalle['precio_unitario'],
                    'subtotal'        => $detalle['subtotal'],
                    'comentario'      => $detalle['regla_aplicada'],
                    'created_at'      => now(),
                    'updated_at'      => now()
                ]);

                // Descontar inventario físico real
                if ($detalle['tipo'] === 'producto_individual') {
                    // Evaluamos si el producto individual posee receta de restaurante
                    $ingredientes = DB::table('recetas')->where('producto_padre_id', $detalle['producto_id'])->get();

                    if ($ingredientes->isNotEmpty()) {
                        foreach ($ingredientes as $ing) {
                            $descuentoMateria = $ing->cantidad * $detalle['cantidad'];
                            DB::table('productos')->where('id', $ing->ingrediente_id)->decrement('stock', $descuentoMateria);
                        }
                    } else {
                        // Venta comercial regular (Descuento de stock directo)
                        DB::table('productos')->where('id', $detalle['producto_id'])->decrement('stock', $detalle['cantidad']);
                    }
                } elseif ($detalle['tipo'] === 'combo_mixto') {
                    // Si es combo mixto, debemos rastrear qué ítems lo componen para bajar su respectiva materia prima
                    $comboRegla = DB::table('menu_promocion_items')
                        ->where('producto_id', '!=', null) 
                        ->get(); // Idealmente filtrar por el id de regla correspondiente
                    
                    // Nota: Aquí se itera para descontar stock de los elementos del combo de forma análoga.
                }
            }

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Venta e inventarios procesados correctamente.', 'venta_id' => $ventaId]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Error al guardar la venta: ' . $e->getMessage()], 500);
        }
    }

        /**
     * OPCIÓN B: Cotización en tiempo real para el Frontend con banderas de confirmación.
     */
    public function cotizarCarrito(Request $request)
    {
        $fkTienda = auth()->user()->fkTienda;
        $itemsCarrito = $request->input('productos', []);

        if (empty($itemsCarrito)) {
            return response()->json(['subtotal_previo' => 0, 'items' => []]);
        }

        // 1. LEER CONFIGURACIÓN DE LA TIENDA
        // Consultamos la tabla 'tienda' para saber si la aplicación es automática o requiere consentimiento
        $configTienda = DB::table('tienda')->where('idTienda', $fkTienda)->first();
        
        // Supongamos que tienes una columna booleana llamada 'confirmar_promociones' en tu tabla tienda
        // Si no la tienes, puedes simularla o definirla por defecto: 
        $requiereConfirmacion = isset($configTienda->confirmar_promociones) ? (bool)$configTienda->confirmar_promociones : true;

        // 2. CORRER EL MOTOR DE PRECIOS
        // Fase Combos Mixtos
        $analisisCombos = $this->motorPrecios->evaluarCombosMixtos($itemsCarrito, $fkTienda);
        
        $listaFinalItems = [];
        $totalSimulado = 0;
        $ahorroAcumulado = 0;

        // Adjuntar los resultados de los combos detectados
        foreach ($analisisCombos['combos_aplicados'] as $combo) {
            $totalSimulado += $combo['subtotal'];
            $listaFinalItems[] = [
                'id'              => null,
                'nombre'          => $combo['nombre_promo'],
                'tipo'            => 'combo_mixto',
                'cantidad'        => $combo['cantidad_armada'],
                'precio_unitario' => $combo['precio_combo'],
                'subtotal'        => $combo['subtotal'],
                'regla_id'        => $combo['regla_id'],
                'regla_aplicada'  => $combo['nombre_promo'],
                // Avisamos al frontend si debe pedir confirmación al cajero antes de pintar el descuento
                'requiere_confirmar_cajero' => $requiereConfirmacion 
            ];
        }

        // Fase Individual (Mayoreo, Escala de volumen, ofertas directas)
        foreach ($analisisCombos['carrito_sobrante'] as $itemSuelto) {
            $calculo = $this->motorPrecios->procesarLineaCarrito($itemSuelto['id'], $itemSuelto['cantidad'], $fkTienda);
            
            $totalSimulado += $calculo['subtotal'];
            $ahorroAcumulado += $calculo['descuento_total'];

            $listaFinalItems[] = [
                'id'              => $calculo['producto_id'],
                'nombre'          => $calculo['nombre_producto'],
                'tipo'            => 'individual',
                'cantidad'        => $calculo['cantidad'],
                'precio_unitario' => $calculo['precio_final_und'],
                'subtotal'        => $calculo['subtotal'],
                'regla_id'        => null,
                'regla_aplicada'  => $calculo['regla_aplicada'],
                // El mayoreo por lo general aplica directo en negocios mixtos, pero usamos la misma bandera general
                'requiere_confirmar_cajero' => $calculo['regla_aplicada'] ? $requiereConfirmacion : false
            ];
        }

        return response()->json([
            'gran_total_cotizado' => $totalSimulado,
            'ahorro_estimado'     => $ahorroAcumulado,
            'requiere_alerta_pos' => $requiereConfirmacion && ($ahorroAcumulado > 0 || !empty($analisisCombos['combos_aplicados'])),
            'items'               => $listaFinalItems
        ]);
    }

}
