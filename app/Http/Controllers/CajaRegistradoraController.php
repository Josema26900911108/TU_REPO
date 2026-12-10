<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Models\CajaRegistradora;
use Illuminate\Support\Facades\Auth;
use App\Models\Folio;
use App\Models\DetalleFolio;
use Illuminate\Support\Facades\DB;

class CajaRegistradoraController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:ver-Caja|crear-venta|mostrar-venta|eliminar-venta', ['only' => ['index']]);
        $this->middleware('permission:crear-Caja', ['only' => ['create', 'store']]);
        $this->middleware('permission:mostrar-Caja', ['only' => ['show']]);
        $this->middleware('permission:eliminar-Caja', ['only' => ['destroy']]);
    }
    public function index()
    {
                        if(!Auth::check()){
            return redirect()->route('login');
        }

        $cajaregistradora = CajaRegistradora::latest()->get();
        return view('cajaregistradora.index', compact(var_name: 'cajaregistradora'));

    }
    public function registrarVenta($venta)
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }

    $saldoActual = CajaRegistradora::latest()->first()->saldo ?? 0;

    CajaRegistradora::create([
        'tipo_movimiento' => 'venta',
        'monto' => $venta->monto,
        'saldo' => $saldoActual + $venta->monto,
        'descripcion' => 'Venta de productos',
    ]);
}
public function registrarCompra($compra)
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }

    $saldoActual = CajaRegistradora::latest()->first()->saldo ?? 0;

    CajaRegistradora::create([
        'tipo_movimiento' => 'compra',
        'monto' => $compra->monto,
        'saldo' => $saldoActual - $compra->monto,
        'descripcion' => 'Compra de productos',
    ]);
}
public function arqueoCaja()
{
                    if(!Auth::check()){
            return redirect()->route('login');
        }
        
    $caja = CajaRegistradora::orderBy('created_at', 'desc')->get();

    $saldoActual = CajaRegistradora::latest()->first()->saldo ?? 0;

    return view('arqueo_caja', compact('caja', 'saldoActual'));
}

    /**
     * MOTOR CONTABLE: Genera Folio y DetalleFolio idéntico a VentaController@storeCC
     */
    private function crearFolioContable($comprobanteId, $montoA, $descripcion, $fkTienda, $idOrigen = 0, $tipoMovimiento = 'C')
    {
        $userId = Auth::id();

        // 1. Crear cabecera en tabla 'folio'
        $folio = Folio::create([
            'descripcion'          => $descripcion,
            'cabecera'             => 'Movimiento generado desde Módulo de Caja.',
            'EstatusContable'      => 'C',
            'TipoFolio'            => 'A',
            'FechaContabilizacion' => now(),
            'fkComprobante'        => $comprobanteId,
            'fkUsuario'            => $userId,
            'fkTienda'             => $fkTienda,
            'idOrigen'             => $idOrigen,
            'TipoMovimiento'       => $tipoMovimiento, // 'C' = Caja, 'B' = Banco
        ]);

        // 2. Obtener estructura contable desde 'detalle_comprobantes'
        $cuentasComprobante = DB::table('detalle_comprobantes')
            ->where('fkComprobante', $comprobanteId)
            ->get();

        if ($cuentasComprobante->isEmpty()) {
            throw new \Exception("El comprobante seleccionado no tiene cuentas contables configuradas en detalle_comprobantes.");
        }

        // 3. Evaluar fórmulas y guardar en 'detallefolio'
        foreach ($cuentasComprobante as $cc) {
            $formulaCuenta = $cc->formula ?? 'A';
            $exprCuenta = str_replace('A', (string) $montoA, $formulaCuenta);
            $montoCuenta = 0;

            if (preg_match('/^[0-9\.\+\-\*\/\(\)\s]+$/', $exprCuenta)) {
                $montoCuenta = round(eval("return ({$exprCuenta});"), 2);
            }

            DetalleFolio::create([
                'Monto'             => $montoCuenta,
                'Naturaleza'        => $cc->Naturaleza,
                'fkCuenetaContable' => $cc->fkCuentaContable, // Nombre exacto en tu tabla
                'fkUsuario'         => $userId,
                'fkTienda'          => $fkTienda,
                'fkFolio'           => $folio->idFolio,
                'created_at'        => now(),
                'updated_at'        => now()
            ]);
        }

        return $folio->idFolio;
    }
    public function depositarBanco(Request $request)
    {
        $request->validate([
            'idArqueoCaja'   => 'required|exists:arqueocaja,idArqueoCaja',
            'fkBanco'        => 'required|integer', // ID de la cuenta contable bancaria
            'numero_boleta'  => 'required|string',
            'monto'          => 'required|numeric|min:0.01',
            'comprobante_id' => 'required|exists:comprobantes,id'
        ]);

        try {
            DB::beginTransaction();

            $arqueo = DB::table('arqueocaja')->where('idArqueoCaja', $request->idArqueoCaja)->first();
            $monto = floatval($request->monto);

            // Registrar salida de caja hacia cuenta bancaria contable en tabla 'caja'
            DB::table('caja')->insert([
                'tipo_movimiento' => 'DEPOSITO_BANCO',
                'monto'           => -$monto,
                'saldo'           => 0,
                'descripcion'     => "Depósito Bancario Boleta #{$request->numero_boleta} (Arqueo #{$arqueo->idArqueoCaja})",
                'EstatusContable' => 'C',
                'idVenta'         => 0,
                'idCompra'        => 0,
                'idArqueoCaja'    => $arqueo->idArqueoCaja,
                'idCaja'          => $arqueo->fkCaja,
                'EstatusArqueo'   => 'D',
                'fkTienda'        => $arqueo->fkTienda,
                'fkBanco'         => $request->fkBanco,
                'fkOtro'          => 0,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            // Marcar el arqueo como 'D' (Depositado en Banco)
            DB::table('arqueocaja')->where('idArqueoCaja', $arqueo->idArqueoCaja)->update([
                'Estatus'    => 'D',
                'updated_at' => now()
            ]);

            // Generar Folio Contable (Debe: Cuenta Banco / Haber: Caja)
            $this->crearFolioContable(
                $request->comprobante_id,
                $monto,
                "Depósito Bancario Boleta #{$request->numero_boleta} - Arqueo #{$arqueo->idArqueoCaja}",
                $arqueo->fkTienda,
                $arqueo->idArqueoCaja,
                'B'
            );

            DB::commit();
            return response()->json(['success' => 'Depósito bancario contabilizado exitosamente en Folios.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al registrar depósito: ' . $e->getMessage()], 500);
        }
    }


}
