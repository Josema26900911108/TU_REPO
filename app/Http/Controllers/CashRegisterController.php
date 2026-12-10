<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cash_registers;
use App\Models\Tienda;
use App\Models\Comprobante;
use App\Http\Requests\UpdateCashRegisterRequest;
use App\Http\Requests\StoreCashRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Exception;

class CashRegisterController extends Controller
{
    function __construct()
    {
        $this->middleware('permission:ver-caja|crear-caja|editar-caja|eliminar-caja', ['only' => ['index']]);
        $this->middleware('permission:crear-caja', ['only' => ['create', 'store', 'abrirTurno']]);
        $this->middleware('permission:editar-caja', ['only' => ['edit', 'update', 'cerrarTurno', 'trasladarCaja', 'depositarBanco']]);
        $this->middleware('permission:eliminar-caja', ['only' => ['destroy']]);
    }

    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');
        $esAdmin = (session('user_estatus') === 'ER');
        $esSupervisor = auth()->user()->can('ver-todas-cajas');

        // 1. Cajas físicas disponibles (Si tiene caja fija asignada, solo muestra esa; si no, las de su tienda)
        $cajasQuery = Cash_registers::with('tienda');
        if (!$esAdmin) {
            $cajasQuery->where('fkTienda', $fkTienda);
            if (!$esSupervisor) {
                $cajasQuery->where(function ($q) {
                    $q->whereNull('user_id')->orWhere('user_id', Auth::id());
                });
            }
        }
        $cajas = $cajasQuery->get();

        // 2. Historial de Arqueos (Turnos) con nombre del cajero
        $arqueosQuery = DB::table('arqueocaja as a')
            ->leftJoin('cash_registers as cr', 'a.fkCaja', '=', 'cr.id')
            ->leftJoin('tienda as t', 'a.fkTienda', '=', 't.idTienda')
            ->leftJoin('users as u', 'a.user_id', '=', 'u.id')
            ->select('a.*', 'cr.Nombre as nombre_caja', 't.nombre as nombre_tienda', 'u.name as nombre_cajero')
            ->orderByDesc('a.idArqueoCaja');

        if ($esAdmin) {
            // Admin global ve todo
        } elseif ($esSupervisor) {
            // Supervisor ve todos los arqueos de su tienda
            $arqueosQuery->where('a.fkTienda', $fkTienda);
        } else {
            // Cajero operativo SOLO ve sus propios arqueos
            $arqueosQuery->where('a.user_id', Auth::id());
        }

        $cashRegister = $arqueosQuery->get();

        // 3. Catálogos para modales
        $comprobantes = Comprobante::all();
        $bancos = Schema::hasTable('bancos') ? DB::table('bancos')->get() : collect([]);

        return view('cash_register.index', compact('cajas', 'cashRegister', 'comprobantes', 'bancos'));
    }

    /**
     * 1. APERTURA DE TURNO (Enlaza a cash_registers, arqueocaja, caja y Folio)
     */
    public function abrirTurno(Request $request)
    {
            $request->validate([
                'fkCaja' => 'required|exists:cash_registers,id',
            ]);


        try {
            DB::beginTransaction();

            $caja = Cash_registers::findOrFail($request->fkCaja);
            $userId = Auth::id();

            // Validaciones de usuario y caja ocupada...
            if (DB::table('arqueocaja')->where('user_id', $userId)->where('Estatus', 'A')->exists()) {
                return response()->json(['error' => 'Ya tienes un turno abierto en otra caja.'], 422);
            }
            if (DB::table('arqueocaja')->where('fkCaja', $caja->id)->where('Estatus', 'A')->exists()) {
                return response()->json(['error' => "La caja '{$caja->Nombre}' ya tiene un turno abierto."], 422);
            }

            // TOMAR AUTOMÁTICAMENTE EL SALDO QUE QUEDÓ EN LA CAJA TRAS EL CIERRE/DEPÓSITOS ANTERIORES
            $saldoContableActual = floatval($caja->closing_amount ?? 0);

            // A) Crear turno en arqueocaja heredando el saldo contable real
            $idArqueo = DB::table('arqueocaja')->insertGetId([
                'CEI'        => $saldoContableActual,
                'CEF'        => 0, 'VD' => 0, 'VO' => 0, 'D' => 0,
                'CC'         => 0, 'OG' => 0, 'ChCo' => 0, 'vales' => 0,
                'fkTienda'   => $caja->fkTienda,
                'fkCaja'     => $caja->id,
                'user_id'    => $userId,
                'Estatus'    => 'A',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // B) Actualizar estado de cash_registers
            $caja->update([
                'initial_amount' => $saldoContableActual,
                'opened_at'      => now(),
                'Estatus'        => 'A'
            ]);

            // C) Registro operativo en tabla auxiliar 'caja' (EstatusContable = 'N' porque NO genera partida nueva)
            DB::table('caja')->insert([
                'tipo_movimiento' => 'APERTURA_TURNO',
                'monto'           => $saldoContableActual,
                'saldo'           => $saldoContableActual,
                'descripcion'     => "Apertura Turno #{$idArqueo} en {$caja->Nombre} con saldo remanente Q.{$saldoContableActual}",
                'EstatusContable' => 'N', // No genera nuevo folio contable (ya existe en contabilidad)
                'idVenta'         => 0,
                'idCompra'        => 0,
                'idArqueoCaja'    => $idArqueo,
                'idCaja'          => $caja->id,
                'EstatusArqueo'   => 'A',
                'fkTienda'        => $caja->fkTienda,
                'fkBanco'         => 0,
                'fkOtro'          => 0,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            DB::commit();
            return response()->json([
                'success' => "Turno aperturado con el saldo contable en caja de Q. " . number_format($saldoContableActual, 2)
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al abrir caja: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 2. CIERRE DE TURNO (Calcula cuadre, incluye ChCo/Vales, actualiza caja y genera Folio de ajuste)
     */
    public function cerrarTurno(Request $request, $id)
    {
        $request->validate([
            'efectivo_fisico_contenedor' => 'required|numeric|min:0',
            'cheques_cierre' => 'nullable|numeric|min:0',
            'vales_cierre' => 'nullable|numeric|min:0',
            'comprobante_id' => 'nullable|exists:comprobantes,id'
        ]);

        try {
            DB::beginTransaction();

            $arqueo = DB::table('arqueocaja')->where('idArqueoCaja', $id)->first();
            if (!$arqueo || $arqueo->Estatus !== 'A') {
                return response()->json(['error' => 'El turno no existe o ya fue cerrado.'], 422);
            }

            $cef = floatval($request->efectivo_fisico_contenedor);
            $chco = floatval($request->cheques_cierre ?? 0);
            $vales = floatval($request->vales_cierre ?? 0);

            // Cuadre: (Inicial + Ventas Efectivo - Gastos) vs (Efectivo + Cheques + Vales contados)
            $esperadoEnGaveta = ($arqueo->CEI + $arqueo->VD) - $arqueo->OG;
            $totalFisicoContado = $cef + $chco + $vales;
            $diferencia = round($totalFisicoContado - $esperadoEnGaveta, 2);

            // A) Cerrar arqueocaja
            DB::table('arqueocaja')->where('idArqueoCaja', $id)->update([
                'CEF' => $cef,
                'ChCo' => $chco,
                'vales' => $vales,
                'D' => $diferencia,
                'Estatus' => 'C', // Cerrado
                'updated_at' => now()
            ]);

            // B) Actualizar cash_registers
            DB::table('cash_registers')->where('id', $arqueo->fkCaja)->update([
                'closing_amount' => $totalFisicoContado,
                'closed_at' => now()
            ]);

            // C) Registrar movimiento de cierre en tabla 'caja'
            DB::table('caja')->insert([
                'tipo_movimiento' => 'CIERRE_CAJA',
                'monto' => $totalFisicoContado,
                'saldo' => $totalFisicoContado,
                'descripcion' => "Cierre Arqueo #{$id} | Diferencia: Q.{$diferencia}",
                'EstatusContable' => 'C',
                'idArqueoCaja' => $id,
                'idCaja' => $arqueo->fkCaja,
                'EstatusArqueo' => 'C',
                'fkTienda' => $arqueo->fkTienda,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // D) Si hay sobrante o faltante y se eligió comprobante, contabilizar la diferencia en Folios
            if ($diferencia != 0 && $request->filled('comprobante_id')) {
                $concepto = $diferencia > 0 ? 'Sobrante de Caja' : 'Faltante de Caja';
                $this->crearFolioContable(
                    $request->comprobante_id,
                    abs($diferencia),
                    "{$concepto} en Cierre Arqueo #{$id}",
                    $arqueo->fkTienda
                );
            }

            DB::commit();
            return response()->json([
                'success' => "Turno cerrado. Diferencia registrada: Q. " . number_format($diferencia, 2)
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al cerrar caja: ' . $e->getMessage()], 500);
        }
    }

        /**
     * 3. TRASLADO ENTRE CAJAS (Ej. De Caja Registradora a Caja General / Bóveda)
     */
    public function trasladarCaja(Request $request)
    {
        $request->validate([
            'idArqueoOrigen' => 'required|exists:arqueocaja,idArqueoCaja',
            'fkCajaDestino' => 'required|exists:cash_registers,id',
            'monto' => 'required|numeric|min:0.01',
            'comprobante_id' => 'required|exists:comprobantes,id',
            'observacion' => 'nullable|string'
        ]);

        try {
            DB::beginTransaction();

            $arqueoOrigen = DB::table('arqueocaja')->where('idArqueoCaja', $request->idArqueoOrigen)->first();
            $cajaDestino = Cash_registers::findOrFail($request->fkCajaDestino);
            $monto = floatval($request->monto);

            // Salida en tabla 'caja' (Caja Origen)
            DB::table('caja')->insert([
                'tipo_movimiento' => 'TRASLADO_SALIDA',
                'monto' => -$monto,
                'saldo' => 0,
                'descripcion' => "Traslado hacia {$cajaDestino->Nombre}. " . ($request->observacion ?? ''),
                'EstatusContable' => 'C',
                'idArqueoCaja' => $arqueoOrigen->idArqueoCaja,
                'idCaja' => $arqueoOrigen->fkCaja,
                'fkOtro' => $cajaDestino->id,
                'fkTienda' => $arqueoOrigen->fkTienda,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Entrada en tabla 'caja' (Caja Destino)
            DB::table('caja')->insert([
                'tipo_movimiento' => 'TRASLADO_ENTRADA',
                'monto' => $monto,
                'saldo' => $monto,
                'descripcion' => "Recepción desde Arqueo #{$arqueoOrigen->idArqueoCaja}. " . ($request->observacion ?? ''),
                'EstatusContable' => 'C',
                'idCaja' => $cajaDestino->id,
                'fkOtro' => $arqueoOrigen->fkCaja,
                'fkTienda' => $cajaDestino->fkTienda,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Sumar a Otros Gastos/Salidas (OG) del arqueo origen si aún está abierto
            if ($arqueoOrigen->Estatus === 'A') {
                DB::table('arqueocaja')->where('idArqueoCaja', $arqueoOrigen->idArqueoCaja)
                    ->increment('OG', $monto);
            }

            // Generar Folio Contable (Debe: Caja Destino / Haber: Caja Origen)
            $this->crearFolioContable(
                $request->comprobante_id,
                $monto,
                "Traslado de efectivo hacia {$cajaDestino->Nombre} (Ref. Arqueo #{$arqueoOrigen->idArqueoCaja})",
                $arqueoOrigen->fkTienda
            );

            DB::commit();
            return response()->json(['success' => 'Traslado entre cajas registrado y contabilizado.']);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error en traslado: ' . $e->getMessage()], 500);
        }
    }

    /**
     * 4. MOVIMIENTO A BANCOS (Depósito del cierre hacia fkBanco)
     */
    public function depositarBanco(Request $request)
    {
        $request->validate([
            'idArqueoCaja' => 'required|exists:arqueocaja,idArqueoCaja',
            'fkBanco' => 'required|integer',
            'numero_boleta' => 'required|string',
            'monto' => 'required|numeric|min:0.01',
            'comprobante_id' => 'required|exists:comprobantes,id'
        ]);

        try {
            DB::beginTransaction();

            $arqueo = DB::table('arqueocaja')->where('idArqueoCaja', $request->idArqueoCaja)->first();
            $monto = floatval($request->monto);

            // Registrar salida de caja hacia banco en tabla 'caja' usando 'fkBanco'
            DB::table('caja')->insert([
                'tipo_movimiento' => 'DEPOSITO_BANCO',
                'monto' => -$monto,
                'saldo' => 0,
                'descripcion' => "Depósito Bancario Boleta #{$request->numero_boleta} (Arqueo #{$arqueo->idArqueoCaja})",
                'EstatusContable' => 'C',
                'idArqueoCaja' => $arqueo->idArqueoCaja,
                'idCaja' => $arqueo->fkCaja,
                'fkBanco' => $request->fkBanco,
                'fkTienda' => $arqueo->fkTienda,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Marcar el arqueo como 'D' (Depositado en Banco)
            DB::table('arqueocaja')->where('idArqueoCaja', $arqueo->idArqueoCaja)->update([
                'Estatus' => 'D',
                'updated_at' => now()
            ]);

            // Generar Folio Contable (Debe: Bancos / Haber: Caja)
            $this->crearFolioContable(
                $request->comprobante_id,
                $monto,
                "Depósito Bancario Boleta #{$request->numero_boleta} - Arqueo #{$arqueo->idArqueoCaja}",
                $arqueo->fkTienda
            );

            DB::commit();
            return response()->json(['success' => 'Depósito bancario contabilizado exitosamente.']);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Error al registrar depósito: ' . $e->getMessage()], 500);
        }
    }

        /**
     * MOTOR CONTABLE: Crea cabecera y detalles en tus tablas de Folios según las fórmulas del Comprobante
     */
    private function crearFolioContable($comprobanteId, $montoA, $descripcion, $fkTienda)
    {
        $comprobante = Comprobante::with('detalles')->findOrFail($comprobanteId);

        // 1. Insertar cabecera en tabla 'folios'
        $folioId = DB::table('folios')->insertGetId([
            'comprobante_id' => $comprobante->id,
            'fecha' => now()->toDateString(),
            'descripcion' => $descripcion,
            'total' => $montoA,
            'fkTienda' => $fkTienda,
            'user_id' => Auth::id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Evaluar fórmulas de cada cuenta configurada en el comprobante
        foreach ($comprobante->detalles as $det) {
            // Reemplaza la variable 'A' de la fórmula por el monto del movimiento
            $formulaEval = str_replace('A', $montoA, $det->formula);
            
            // Validación de seguridad para evitar inyección en eval()
            if (!preg_match('/^[0-9\+\-\*\/\(\)\.\s]+$/', $formulaEval)) {
                throw new Exception("Fórmula contable inválida en el comprobante: {$det->formula}");
            }

            $valor = round(eval("return ({$formulaEval});"), 2);

            DB::table('detalle_folios')->insert([
                'folio_id' => $folioId,
                'cuenta_contable_id' => $det->cuenta_contable_id,
                'monto' => $valor,
                'Naturaleza' => $det->Naturaleza, // 'D' (Debe) o 'H' (Haber)
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $folioId;
    }

    /**
     * MÉTODOS CRUD DEL CATÁLOGO DE CAJAS FÍSICAS (cash_registers)
     */
    public function create()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $tiendas = Tienda::all();
        return view('cash_register.create', compact('tiendas'));
    }

    public function store(StoreCashRequest $request)
    {
        try {
            if (!Auth::check()) {
                return redirect()->route('login');
            }

            DB::beginTransaction();

            Cash_registers::create(array_merge(
                $request->validated(),
                [
                    'fkTienda' => $request->fkTienda,
                    'initial_amount' => 0,
                    'closing_amount' => 0,
                    'Estatus' => 'A'
                ]
            ));

            DB::commit();
            return redirect()->route('cash.index')->with('success', 'Caja registrada correctamente.');
        } catch (Exception $e) {
            DB::rollBack();
            return redirect()->route('cash.create')->with('error', 'Hubo un error al registrar la Caja.');
        }
    }

    public function edit(Cash_registers $cash)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $Tienda = Tienda::all();
        return view('cash_register.edit', compact('cash', 'Tienda'));
    }

    public function update(UpdateCashRegisterRequest $request, Cash_registers $cash)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        Cash_registers::where('id', $cash->id)->update($request->validated());

        return redirect()->route('cash.index')->with('success', 'Caja editada correctamente.');
    }

    public function destroy(string $id)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        Cash_registers::where('id', $id)->delete();

        return redirect()->route('cash.index')->with('success', 'Caja eliminada correctamente.');
    }
}
