<?php

namespace App\Http\Controllers;
use App\Models\ArqueoCaja;
use App\Models\Cash_registers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Support\Facades\DB;
use App\Models\Venta;
use App\Models\Producto;
use App\Models\Cliente;
use App\Models\Tienda;
use App\Models\Comprobante;
use App\Models\CuentaContable;
use App\Models\DetalleComprobante;
use App\Models\Compra;
use App\Models\Proveedore;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;

class ArqueoCajaController extends Controller
{
    public function show($arqueoqueja)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        $arqueocaja = [];
        $caja=[];

        $id=$arqueoqueja;
                // Si el estatus es 'ER', cargar todas las compras
                if ($Estatus == 'ER') {
                    $arqueocaja = ArqueoCaja::where('fkCaja',$id)
                    ->latest()
                    ->get();

                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();


                } else {
                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();

                    $arqueocaja = ArqueoCaja::latest()
                    ->where('fkCaja',$id)
                    ->latest()
                    ->get();
                }


        return view('arqueocaja.index',compact('arqueocaja','caja'));
    }

    public function obtenerBalancesTurno($id)
{
    try {
        $arqueo = ArqueoCaja::findOrFail($id);
        
        $fechaInicio = $arqueo->created_at;
        $fechaFin    = ($arqueo->Estatus == 'C') ? $arqueo->updated_at : now();
        $fkTienda    = $arqueo->fkTienda;

        // Función interna para sumar los montos del libro diario usando las marcas de tu catálogo
        $calcularMontoContable = function($identificadorArqueo, $naturaleza) use ($fechaInicio, $fechaFin, $fkTienda) {
            return DB::table('detalle_folios')
                ->join('folios', 'detalle_folios.fkFolio', '=', 'folios.idFolio')
                ->join('detalle_comprobantes', 'detalle_folios.fkCuenetaContable', '=', 'detalle_comprobantes.fkCuentaContable')
                ->where('detalle_comprobantes.tipoarqueo', $identificadorArqueo)
                ->where('detalle_folios.Naturaleza', $naturaleza)
                ->where('detalle_folios.fkTienda', $fkTienda)
                ->whereBetween('folios.FechaContabilizacion', [$fechaInicio, $fechaFin])
                ->sum('detalle_folios.Monto') ?? 0;
        };

        if ($arqueo->Estatus == 'C') {
            $response = [
                ['MetodoPago' => 'CEI', 'Monto' => (float)$arqueo->CEI],
                ['MetodoPago' => 'CEF', 'Monto' => (float)$arqueo->CEF],
                ['MetodoPago' => 'VD',  'Monto' => (float)$arqueo->VD],
                ['MetodoPago' => 'VO',  'Monto' => (float)$arqueo->VO],
                ['MetodoPago' => 'D',   'Monto' => (float)$arqueo->D],
                ['MetodoPago' => 'CC',  'Monto' => (float)$arqueo->CC],
                ['MetodoPago' => 'OG',  'Monto' => (float)$arqueo->OG],
            ];
        } else {
            $vo = $calcularMontoContable('VO', 'D'); 
            $cc = $calcularMontoContable('CC', 'D'); 
            $d  = $calcularMontoContable('D',  'D'); 
            $og = $calcularMontoContable('CE', 'H'); 
            $vd = $calcularMontoContable('CE', 'D'); 

            $response = [
                ['MetodoPago' => 'CEI', 'Monto' => (float)$arqueo->CEI],
                ['MetodoPago' => 'VD',  'Monto' => (float)$vd],
                ['MetodoPago' => 'VO',  'Monto' => (float)$vo],
                ['MetodoPago' => 'D',   'Monto' => (float)$d],
                ['MetodoPago' => 'CC',  'Monto' => (float)$cc],
                ['MetodoPago' => 'OG',  'Monto' => (float)$og],
            ];
        }

        return response()->json($response, 200);

    } catch (\Exception $e) {
        return response()->json(['error' => 'Error en el cálculo: ' . $e->getMessage()], 500);
    }
}

public function obtenerDetalleArqueoContable(Request $request)
{
    try {
        // Capturamos el ID que envía el parámetro del AJAX mediante el request
        $idCaja = $request->input('id'); 
        $arqueo = ArqueoCaja::findOrFail($idCaja);
        
        $fechaInicio = $arqueo->created_at;
        $fechaFin    = ($arqueo->Estatus == 'C') ? $arqueo->updated_at : now();
        $fkTienda    = $arqueo->fkTienda;

        // Función interna para sumar montos en la tabla contable usando marcas del catálogo
        $calcularMontoContable = function($identificadorArqueo, $naturaleza) use ($fechaInicio, $fechaFin, $fkTienda) {
            return DB::table('detalle_folios')
                ->join('folios', 'detalle_folios.fkFolio', '=', 'folios.idFolio')
                ->join('detalle_comprobantes', 'detalle_folios.fkCuenetaContable', '=', 'detalle_comprobantes.fkCuentaContable')
                ->where('detalle_comprobantes.tipoarqueo', $identificadorArqueo)
                ->where('detalle_folios.Naturaleza', $naturaleza)
                ->where('detalle_folios.fkTienda', $fkTienda)
                ->whereBetween('folios.FechaContabilizacion', [$fechaInicio, $fechaFin])
                ->sum('detalle_folios.Monto') ?? 0;
        };

        if ($arqueo->Estatus == 'C') {
            $response = [
                ['MetodoPago' => 'CEI', 'Monto' => (float)$arqueo->CEI],
                ['MetodoPago' => 'CEF', 'Monto' => (float)$arqueo->CEF],
                ['MetodoPago' => 'VD',  'Monto' => (float)$arqueo->VD],
                ['MetodoPago' => 'VO',  'Monto' => (float)$arqueo->VO],
                ['MetodoPago' => 'D',   'Monto' => (float)$arqueo->D],
                ['MetodoPago' => 'CC',  'Monto' => (float)$arqueo->CC],
                ['MetodoPago' => 'OG',  'Monto' => (float)$arqueo->OG],
            ];
        } else {
            $vo = $calcularMontoContable('VO', 'D'); 
            $cc = $calcularMontoContable('CC', 'D'); 
            $d  = $calcularMontoContable('D',  'D'); 
            $og = $calcularMontoContable('CE', 'H'); 
            $vd = $calcularMontoContable('CE', 'D'); 

            $response = [
                ['MetodoPago' => 'CEI', 'Monto' => (float)$arqueo->CEI],
                ['MetodoPago' => 'VD',  'Monto' => (float)$vd],
                ['MetodoPago' => 'VO',  'Monto' => (float)$vo],
                ['MetodoPago' => 'D',   'Monto' => (float)$d],
                ['MetodoPago' => 'CC',  'Monto' => (float)$cc],
                ['MetodoPago' => 'OG',  'Monto' => (float)$og],
            ];
        }

        return response()->json($response, 200);

    } catch (\Exception $e) {
        return response()->json(['error' => 'Error en el cálculo contable: ' . $e->getMessage()], 500);
    }
}

public function obtenerDetalleArqueoContableG(Request $request)
{
    try {
        $idArqueo = $request->input('id');
        $arqueo   = ArqueoCaja::findOrFail($idArqueo);

        $response = [
            ['MetodoPago' => 'CEI', 'Monto' => (float) ($arqueo->CEI ?? 0)],
            ['MetodoPago' => 'CEF', 'Monto' => (float) ($arqueo->CEF ?? 0)],
            ['MetodoPago' => 'VD',  'Monto' => (float) ($arqueo->VD  ?? 0)],
            ['MetodoPago' => 'VO',  'Monto' => (float) ($arqueo->VO  ?? 0)],
            ['MetodoPago' => 'D',   'Monto' => (float) ($arqueo->D   ?? 0)],
            ['MetodoPago' => 'CC',  'Monto' => (float) ($arqueo->CC  ?? 0)],
            ['MetodoPago' => 'OG',  'Monto' => (float) ($arqueo->OG  ?? 0)],
        ];

        return response()->json($response, 200);

    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Error al obtener balances del arqueo: ' . $e->getMessage()
        ], 500);
    }
}




public function updateTipoArqueo(Request $request)
{
    $request->validate([
        'id' => 'required|exists:detalle_comprobantes,id',
        'tipo_arqueo' => 'required|string|in:NO_APLICA,CE,VO,CC,D,OG,CH,VA'
    ]);

    try {
        $detalle = DetalleComprobante::findOrFail($request->id);
        $detalle->tipo_arqueo = ($request->tipo_arqueo === 'NO_APLICA') ? null : $request->tipo_arqueo;
        $detalle->save();

        return response()->json(['success' => true]);

    } catch (\Exception $e) {
        // Al retornar json y el código 500, el JavaScript leerá automáticamente '$e->getMessage()'
        return response()->json([
            'success' => false,
            'error' => $e->getMessage() // Aquí viaja el SQLSTATE[42S22] directo a la pantalla
        ], 500);
    }
}



public function procesarCierreDinamico(Request $request, $idArqueoApertura)
{
    $request->validate([
        'efectivo_fisico_contenedor' => 'required|numeric|min:0'
    ]);

    try {
        DB::beginTransaction();

        $arqueoApertura = ArqueoCaja::findOrFail($idArqueoApertura);
        $fechaInicio = $arqueoApertura->created_at;
        $fechaFin = now();
        $fkTienda = $arqueoApertura->fkTienda;

        // Efectivo físico real contado por el cajero en la pantalla
        $cefRealContado = $request->input('efectivo_fisico_contenedor');

        // =========================================================================
        // 🚀 EXTRACCIÓN DINÁMICA UTILIZANDO TU COLUMNA 'tipoarqueo'
        // =========================================================================
        
        // Función auxiliar interna para sumar montos según el indicador del catálogo
        $obtenerMontoContable = function($identificadorArqueo, $naturaleza) use ($fechaInicio, $fechaFin, $fkTienda) {
            return DB::table('detalle_folios')
                ->join('folios', 'detalle_folios.fkFolio', '=', 'folios.idFolio')
                // Cruzamos con tu tabla de configuración del comprobante para leer el 'tipoarqueo'
                ->join('detalle_comprobantes', 'detalle_folios.fkCuenetaContable', '=', 'detalle_comprobantes.fkCuentaContable')
                ->where('detalle_comprobantes.tipoarqueo', $identificadorArqueo)
                ->where('detalle_folios.Naturaleza', $naturaleza)
                ->where('detalle_folios.fkTienda', $fkTienda)
                ->whereBetween('folios.FechaContabilizacion', [$fechaInicio, $fechaFin])
                ->sum('detalle_folios.Monto') ?? 0;
        };

        // Extraer totales de los asientos contables usando las marcas dinámicas del catálogo
        $vo   = $obtenerMontoContable('VO', 'D'); // Otros medios en el Debe
        $cc   = $obtenerMontoContable('CC', 'D'); // Créditos en el Debe
        $d    = $obtenerMontoContable('D',  'D'); // Descuentos en el Debe
        
        // Dinero en efectivo que SALIÓ de la caja (Haber 'H' en la cuenta de Efectivo 'CE')
        $og   = $obtenerMontoContable('CE', 'H'); 
        
        $chCo = $obtenerMontoContable('CH', 'D'); // Cheques en el Debe
        $vales= $obtenerMontoContable('VA', 'D'); // Vales en el Debe

        // =========================================================================
        // 3. APLICACIÓN DE TU FÓRMULA MATEMÁTICA OPERATIVA
        // VD = CEF + CEI + VO - OG - D - CC
        // =========================================================================
        $vdCalculada = $cefRealContado + $arqueoApertura->CEI + $vo - $og - $d - $cc;

        // 4. GENERAR EL REGISTRO DE ARQUEO FINAL DE TURNO
        ArqueoCaja::create([
            'CEI'       => $arqueoApertura->CEI,
            'CEF'       => $cefRealContado,
            'VD'        => $vdCalculada,
            'VO'        => $vo,
            'D'         => $d,
            'CC'        => $cc,
            'OG'        => $og,
            'ChCo'      => $chCo,
            'vales'     => $vales,
            'fkTienda'  => $fkTienda,
            'fkCaja'    => $arqueoApertura->fkCaja,
            'Estatus'   => 'C' // Estado Cerrado
        ]);

        // Cambiar estado del registro de apertura a Inactivo / Procesado
        $arqueoApertura->update(['Estatus' => 'I']);

        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Arqueo operativo dinámico guardado con éxito.',
            'totales' => [
                'VentaDiaria' => $vdCalculada,
                'Efectivo' => $cefRealContado,
                'OtrosMedios' => $vo
            ]
        ], 200);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['error' => 'Fallo en cuadre dinámico: ' . $e->getMessage()], 500);
    }
}


public function compras($idCaja)
{
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    $fkTienda = session('user_fkTienda');
    $Estatus = session('user_estatus');

    // 1. Caja física y turno abierto actual ('A')
    $caja = Cash_registers::where('id', $idCaja)->get();
    $arqueocaja = ArqueoCaja::where('fkCaja', $idCaja)
        ->where('Estatus', 'A')
        ->latest()
        ->get();

    // 2. Inicializar colecciones
    $compras = [];
    $productos = [];

    // 3. Cargar Compras y Productos según el rol (ER vs Tienda)
    if ($Estatus == 'ER') {
        $compras = Compra::with(['comprobante', 'proveedore.persona', 'tienda'])
            ->whereHas('comprobante', function ($query) {
                $query->where('ClaveVista', 'DC');
            })
            ->whereIn('estado', [1, 2, 3])
            ->whereNotNull('proveedore_id')
            ->latest()
            ->get();

        $productos = Producto::with(['comprobante', 'proveedore.persona', 'tienda'])
            ->whereIn('estado', [1, 2, 3])
            ->latest()
            ->get();
    } else {
        $compras = Compra::with(['comprobante', 'proveedore.persona', 'tienda'])
            ->where('fkTienda', $fkTienda)
            ->whereHas('comprobante', function ($query) {
                $query->where('ClaveVista', 'DC');
            })
            ->whereIn('estado', [1, 2, 3])
            ->whereNotNull('proveedore_id')
            ->latest()
            ->get();

        $productos = Producto::with(['comprobante', 'proveedore.persona', 'tienda'])
            ->where('fkTienda', $fkTienda)
            ->whereIn('estado', [1, 2, 3])
            ->latest()
            ->get();
    }

    // 4. Catálogos adicionales del formulario
    $comprobantes = \App\Models\Comprobante::where('ClaveVista', 'DC')->get();
    $proveedores = \App\Models\Proveedore::with('persona')->get();

    // 5. Variables requeridas por la plantilla reutilizada (ventas/compras en caja)
    $idventa = 0;
    $selectedItemId = null;
    $selectedItemIdcomp = null;
    $comprobantenumero = '';
    $clientes = \App\Models\Cliente::with('persona')->get();
    $cuentasContables = \Illuminate\Support\Facades\DB::table('cuentas_contables')->get();
    $ventacabecera = [];

    return view('arqueocaja.compras', compact(
        'arqueocaja',
        'caja',
        'compras',
        'productos',
        'comprobantes',
        'proveedores',
        'idventa',
        'selectedItemId',
        'selectedItemIdcomp',
        'comprobantenumero',
        'clientes',
        'cuentasContables',
        'ventacabecera'
    ));


}

    public function panel($arqueoqueja)
    {
        if(!Auth::check()){
            return redirect()->route('login');
        }
        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        $arqueocaja = [];
        $caja=[];

        $id=$arqueoqueja;
                // Si el estatus es 'ER', cargar todas las compras
                if ($Estatus == 'ER') {
                    $arqueocaja = ArqueoCaja::where('fkCaja',$id)
                    ->latest()
                    ->first();

                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first();


                } else {
                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first();

                    $arqueocaja = ArqueoCaja::latest()
                    ->where('fkCaja',$id)
                    ->latest()
                    ->first();
                }


        return view('arqueocaja.panel',compact('arqueocaja','caja'));
    }
    public function pagos($arqueoqueja)
    {

                    if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        $arqueocaja = [];
        $caja=[];

        $id=$arqueoqueja;
                // Si el estatus es 'ER', cargar todas las compras
                if ($Estatus == 'ER') {
                    $arqueocaja = ArqueoCaja::where('fkCaja',$id)
                    ->latest()
                    ->get();

                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();


                } else {
                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();

                    $arqueocaja = ArqueoCaja::latest()
                    ->where('fkCaja',$id)
                    ->latest()
                    ->get();
                }


        return view('arqueocaja.index',compact('arqueocaja','caja'));
    }
    public function ingresos($arqueoqueja)
    {

                    if(!Auth::check()){
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        $arqueocaja = [];
        $caja=[];

        $id=$arqueoqueja;
                // Si el estatus es 'ER', cargar todas las compras
                if ($Estatus == 'ER') {
                    $arqueocaja = ArqueoCaja::where('fkCaja',$id)
                    ->latest()
                    ->get();

                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();


                } else {
                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();

                    $arqueocaja = ArqueoCaja::latest()
                    ->where('fkCaja',$id)
                    ->latest()
                    ->get();
                }


        return view('arqueocaja.index',compact('arqueocaja','caja'));
    }
    public function retiros($arqueoqueja)
    {

                    if(!Auth::check()){
            return redirect()->route('login');
        }


        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        $arqueocaja = [];
        $caja=[];

        $id=$arqueoqueja;
                // Si el estatus es 'ER', cargar todas las compras
                if ($Estatus == 'ER') {
                    $arqueocaja = ArqueoCaja::where('fkCaja',$id)
                    ->latest()
                    ->get();

                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();


                } else {
                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();

                    $arqueocaja = ArqueoCaja::latest()
                    ->where('fkCaja',$id)
                    ->latest()
                    ->get();
                }


        return view('arqueocaja.index',compact('arqueocaja','caja'));
    }
    public function bancos($arqueoqueja)
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }


        $fkTienda = session('user_fkTienda');
        $Estatus = session('user_estatus');

        $arqueocaja = [];
        $caja=[];

        $id=$arqueoqueja;
                // Si el estatus es 'ER', cargar todas las compras
                if ($Estatus == 'ER') {
                    $arqueocaja = ArqueoCaja::where('fkCaja',$id)
                    ->latest()
                    ->get();

                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();


                } else {
                    $caja=Cash_registers::latest()
                    ->where('id',$id)
                    ->first()
                    ->get();

                    $arqueocaja = ArqueoCaja::latest()
                    ->where('fkCaja',$id)
                    ->latest()
                    ->get();
                }


        return view('arqueocaja.index',compact('arqueocaja','caja'));
    }
    public function valsession(){
        if(!Auth::check()){
            return redirect()->route('login');

        }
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
            ->select('productos.nombre', 'productos.img_path', 'descripcion', 'productos.id', 'productos.stock', 'cpr.precio_venta')
            ->where('productos.fkTienda',$fkTienda)
            ->where('productos.estado', 1)
            ->where('productos.stock', '>', 0)
            ->get();

        $clientes = Cliente::whereHas('persona', function ($query) {
            $query->where('estado', 1);
        })->get();

        $comprobantes = Comprobante::with('tienda')
        ->where('fkTienda', $fkTienda)
        ->where('ClaveVista','DV')
        ->get();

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
        return view('arqueocaja.ventas', compact('productos', 'clientes', 'comprobantes','ventacabecera','selectedItemId','selectedItemIdcomp','comprobantenumero','cuentasContables', 'idventa'));

    } else{
        return redirect()->route('login');
    }
    }

    public function cobrarventasdir()
{
    // 1. Verificación de Autenticación
    if (!Auth::check()) {
        return redirect()->route('login');
    }

    try {
        $fkTienda = session('user_fkTienda');

        // 2. PRODUCTOS: Usando la Vista Contable para Stock Real + Último Precio + Lote FIFO
        $productos = Producto::select(
                'productos.nombre',
                'productos.img_path',
                'productos.descripcion',
                'productos.id',
                'vsc.stock_contable as stock', // Stock real (Compras - Ventas)
                'cpr.precio_venta',
                'productos.perecedero',
                'l.fecha_vencimiento',
                'l.numero_lote',
                'l.cantidad as cantidad_lote'
            )
            // Join a la Vista de Stock Contable
            ->join('vista_stock_contable as vsc', function ($join) use ($fkTienda) {
                $join->on('vsc.producto_id', '=', 'productos.id')
                     ->where('vsc.fkTienda', '=', $fkTienda);
            })
            // Join para obtener el precio de venta de la última compra
            ->join('compra_producto as cpr', function ($join) use ($fkTienda) {
                $join->on('cpr.id', '=', DB::raw("(SELECT id FROM compra_producto 
                    WHERE producto_id = productos.id 
                    AND fkTienda = $fkTienda 
                    ORDER BY created_at DESC, id DESC LIMIT 1)"));
            })
            // Join para obtener el lote más próximo a vencer (FIFO)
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
            ->where('vsc.stock_contable', '>', 0)
            ->get();

        // 3. CLIENTES ACTIVOS
        $clientes = Cliente::whereHas('persona', function ($query) {
            $query->where('estado', 1);
        })->get();

        // 4. COMPROBANTES: Venta Directa (DV)
        $comprobantes = Comprobante::where('fkTienda', $fkTienda)
            ->where('ClaveVista', 'DV')
            ->get();

        // 5. CUENTAS CONTABLES PARA EL MODAL DE COBRO
        $cuentasContables = CuentaContable::where('fkTienda', $fkTienda)->get();

        // 6. INICIALIZACIÓN DE VARIABLES (Evita el error de "Model Not Found 0")
        // Al cargar la vista por primera vez, no hay venta, por eso usamos valores vacíos.
        $ventacabecera = collect(); 
        $idventa = 0; // Se envía 0 a la vista para indicar que es una venta NUEVA
        $selectedItemId = null;
        $selectedItemIdcomp = null;
        $comprobantenumero = '';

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

    

        // Si tuvieras una venta pendiente podrías cargarla aquí, pero para venta directa nueva:
        return view('arqueocaja.ventas', compact(
            'productos',
            'clientes',
            'comprobantes',
            'ventacabecera',
            'selectedItemId',
            'selectedItemIdcomp',
            'comprobantenumero',
            'cuentasContables',
            'idventa'
        ));

    } catch (\Exception $e) {
        return redirect()->back()->with('error', 'Error técnico: ' . $e->getMessage());
    }
}



    public function generarRecibo($arqueocaja)
{

                if(!Auth::check()){
            return redirect()->route('login');
        }

    //$pdf = Pdf::loadView('pdf.ticket')->setPaper([0, 0, 226.77, 600], 'portrait'); // térmica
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
        ->select('id','cabecera','detalle','pie','consulta','fkDesignDocument')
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

    $altura = ($desingDocument->alto_pt ?? 205) + ($numFilas* 15);
    $ancho = $desingDocument->ancho_pt ?? 226.77;
    $orientacion = $desingDocument->orientation ?? 'portrait';

    $cons = $this->procesarConsulta($consulta, $tokens);
    $tokenss = $this->ejecutarconsulta($cons);

    $htmlFinal = $this->procesarPlantilla($cabecera, $detalle, $pie, $tokenss['columnas'], $tokenss['filas']);
    $pdf = Pdf::loadHTML($htmlFinal)->setPaper([0, 0, $ancho, $altura], 'portrait');

    return $pdf->stream('PDF.ticket'); // o ->download('recibo.pdf');
    //phpinfo();
}
/**
 * Renderiza una plantilla reemplazando variables {{var}}
 * y generando el detalle repetitivo.
 */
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

function procesarConsulta($consulta, $tokens)
{
    $consultaprocesada = $consulta;

    foreach ($tokens as $token => $valor) {
        $pattern = '/@{{\s*' . preg_quote($token, '/') . '\s*}}/';
        $consultaprocesada = preg_replace($pattern, $valor, $consultaprocesada);
    }

    return $consultaprocesada;
}



    public function obtenerDatos()
    {
        $cuentasContables = CuentaContable::all(); // Obtén los datos de la base de datos
        return response()->json($cuentasContables); // Devuelve los datos en formato JSON
    }
    public function ventas($ventas)
    {
    /*dd([
        'usuario' => auth()->user()->name,
        'tiene_permiso' => auth()->user()->can('caja-anular-venta'),
    ]);
*/
  //  dd(request()->method());
        $id=$ventas;
                // Si el estatus es 'ER', cargar todas las compras

                $fkTienda = session('user_fkTienda');
                $Estatus = session('user_estatus');

                $ventas = [];
                $productos = [];

                        // Si el estatus es 'ER', cargar todas las compras
                        if ($Estatus == 'ER') {

if ($Estatus == 'ER') {
    $ventas = DB::table('ventas as v')
        ->join('producto_venta as pv', 'pv.venta_id', '=', 'v.id')
        ->join('clientes as cl', 'cl.id', '=', 'v.cliente_id')
        ->join('personas as pr', 'pr.id', '=', 'cl.persona_id')
        ->join('tienda as t', 't.idTienda', '=', 'v.fkTienda')
        ->join('comprobantes as cm', 'cm.id', '=', 'v.comprobante_id')
        ->join('users as u', 'u.id', '=', 'v.user_id')
        ->select('v.id', 'v.fecha_hora', 'v.numero_comprobante', 'v.total', 'pr.razon_social', 'pr.numero_documento', 't.Nombre', 'u.name', 'v.estado','cm.tipo_comprobante','pr.tipo_persona')
        ->whereIn('v.estado', [1, 2, 3,4])
        ->distinct()
        ->orderByDesc('v.id')
        ->get();
}


                        } else {
                            $ventas=DB::table('ventas as v')
                            ->join('producto_venta as pv', 'pv.venta_id', '=', 'v.id')
                            ->join('clientes as cl', 'cl.id', '=', 'v.cliente_id')
                            ->join('personas as pr', 'pr.id', '=', 'cl.persona_id')
                            ->join('tienda as t', 't.idTienda', '=', 'v.fkTienda')
                            ->join('comprobantes as cm', 'cm.id', '=', 'v.comprobante_id')
                            ->join('users as u', 'u.id', '=', 'v.user_id')
                            ->select('v.id', 'v.fecha_hora', 'v.numero_comprobante', 'v.total', 'pr.razon_social', 'pr.numero_documento', 't.Nombre', 'u.name', 'v.estado','cm.tipo_comprobante','pr.tipo_persona')
                            ->whereIn('v.estado',[1,2,3,4])
                            ->where('t.idTienda', $fkTienda)
                            ->distinct()
                            ->orderByDesc('v.id')
                            ->get();

                                        // Filtrar los productos solo por la tienda del usuario
                        $productos = Producto::with('comprobante','tienda')
                        ->where('fkTienda', $fkTienda)
                        ->whereIn('estado', [1,2,3,4])
                        ->distinct()
                        ->latest()
                        ->get();
                        }

                return view('arqueocaja.listaventas',compact('ventas'));

            }



             public function destroy(Request $request, $id)
    {

                    if(!Auth::check()){
            return redirect()->route('login');
        }

   //dd(request()->method());

   $idventa=$request->input('idventa');
   $idcaja=$request->input('idcaja');

        Venta::where('id',$idventa)
        ->update([
            'estado' => 0
        ]);

        return redirect()->back()->with('success', 'Venta anulada correctamente');

    }

    public function store(Request $request, $id)
    {
        try{
            DB::beginTransaction();
            $fkTienda = session('user_fkTienda');

            //Llenar tabla compras
  $arqueo = ArqueoCaja::create([
    'CEF' => $request->input("CEF-{$id}"),
    'VD' => $request->input("VD-{$id}"),
    'VO' => $request->input("VO-{$id}"),
    'D' => $request->input("D-{$id}"),
    'CC' => $request->input("CC-{$id}"),
    'OG' => $request->input("OG-{$id}"),
    'CEI' => $request->input("CEI-{$id}"),
    'ChCo' => 0,
    'vales' => 0,
    'created_at' => now(),
    'updated_at' => now(),
    'fkTienda' => $fkTienda,
    'fkCaja' => $id,
    'Estatus' => 'O'
]);

            $caja = Cash_registers::findOrFail($id);

            // Actualiza el registro
            $caja->update([
                'initial_amount' => $request->input("CEI-{$id}"),
                'opened_at' => now(),
                'updated_at'=>now(),
                'Estatus'=>'O'
            ]);

            DB::commit();
        }catch(Exception $e){
            DB::rollBack();
            dd($e->getMessage());
        }
        return redirect()->route('cash.index')->with('success','compra exitosa');

    }
    public function CierreCaja(Request $request, $id){
        $msj="";
        try{
    $actualizararqueo=ArqueoCaja::findOrFail($id)
    ->where('Estatus','O')->first();

    if (!$actualizararqueo) {
        return back()->withErrors('Record not found');
    }

    // Actualiza el registro
// Update the record
$actualizararqueo->update([
    'CEF' => $request->input("CEFC"),
    'VD'  => $request->input("VDC"),
    'VO'  => $request->input("VOC"),
    'D'   => $request->input("DC"),
    'CC'  => $request->input("CCC"),
    'OG'  => $request->input("OGC"),
    'CEI' => $request->input("CEIC"),
    'ChCo' => 0,
    'vales' => 0,
    'opened_at' => now(),
    'updated_at' => now(),
    'Estatus' => 'C'
]);



    $caja = Cash_registers::findOrFail($id);

    // Actualiza el registro
    $caja->update([
        'CEF' => $request->CEFC,
        'closed_at' => now(),
        'updated_at'=>now(),
        'Estatus'=>'C'
    ]);

    DB::commit();
    $msj="Se cierra de forma exitosa";
    }catch(Exception $e){
        DB::rollBack();
        dd($e->getMessage());
        $msj="Se ha detectado un error: "+$e;
    }
    return redirect()->route('cash.index')->with('success',$msj);
    }
}
