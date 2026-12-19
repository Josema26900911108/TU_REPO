<?php

namespace App\Http\Controllers;

use App\Models\Banco;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BancoController extends Controller
{
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');

        $bancos = DB::table('bancos as b')
            ->leftJoin('cuentas_contables as cc', 'b.fkCuentaContable', '=', 'cc.id')
            ->where('b.fkTienda', $fkTienda)
            ->select(
                'b.*',
                'cc.nombre as cuenta_contable_nombre'
            )
            ->orderBy('b.nombre')
            ->get();

        $cuentasQuery = DB::table('cuentas_contables');
        if (Schema::hasColumn('cuentas_contables', 'fkTienda')) {
            $cuentasQuery->where('fkTienda', $fkTienda);
        }
        $cuentasContables = $cuentasQuery->orderBy('nombre')->get();

        return view('bancos.index', compact('bancos', 'cuentasContables'));
    }

        public function create()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');

        $cuentasQuery = DB::table('cuentas_contables');
        if (Schema::hasColumn('cuentas_contables', 'fkTienda')) {
            $cuentasQuery->where('fkTienda', $fkTienda);
        }
        $cuentasContables = $cuentasQuery->orderBy('nombre')->get();

        return view('bancos.create', compact('cuentasContables'));
    }

    public function reportes(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = session('user_fkTienda');

        // Movimientos bancarios provenientes de cierres de caja y depósitos
        $movimientos = DB::table('ArqueoCaja as a')
            ->join('bancos as b', 'a.fkBanco', '=', 'b.id')
            ->leftJoin('users as u', 'a.user_id', '=', 'u.id')
            ->leftJoin('cash_registers as cr', 'a.fkCaja', '=', 'cr.id')
            ->where('a.fkTienda', $fkTienda)
            ->where('a.destino_efectivo', 'DEPOSITO_BANCO')
            ->where('a.monto_enviado', '>', 0)
            ->select(
                'a.idArqueoCaja',
                'a.monto_enviado',
                'a.numero_documento_cierre',
                'a.updated_at as fecha_deposito',
                'b.nombre as banco_nombre',
                'b.numero_cuenta',
                'u.name as cajero',
                'cr.Nombre as caja_nombre'
            )
            ->orderByDesc('a.updated_at')
            ->get();

        $bancos = DB::table('bancos')->where('fkTienda', $fkTienda)->get();

        return view('bancos.reportes', compact('movimientos', 'bancos'));
    }


    public function store(Request $request)
    {
        $request->validate([
            'nombre'           => 'required|string|max:100',
            'numero_cuenta'    => 'required|string|max:60',
            'tipo_cuenta'      => 'required|string|in:MONETARIA,AHORRO',
            'moneda'           => 'required|string|in:GTQ,USD',
            'fkCuentaContable' => 'nullable|integer',
        ]);

        $fkTienda = session('user_fkTienda');

        $banco = Banco::create([
            'fkTienda'         => $fkTienda,
            'nombre'           => trim($request->nombre),
            'numero_cuenta'    => trim($request->numero_cuenta),
            'tipo_cuenta'      => $request->tipo_cuenta,
            'moneda'           => $request->moneda,
            'fkCuentaContable' => $request->fkCuentaContable ?: null,
            'estado'           => 1,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Cuenta bancaria registrada correctamente.',
                'banco'   => $banco
            ], 200);
        }

        return redirect()->route('bancos.index')->with('success', 'Cuenta bancaria registrada correctamente.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nombre'           => 'required|string|max:100',
            'numero_cuenta'    => 'required|string|max:60',
            'tipo_cuenta'      => 'required|string|in:MONETARIA,AHORRO',
            'moneda'           => 'required|string|in:GTQ,USD',
            'fkCuentaContable' => 'nullable|integer',
        ]);

        $fkTienda = session('user_fkTienda');
        $banco = Banco::where('id', $id)->where('fkTienda', $fkTienda)->firstOrFail();

        $banco->update([
            'nombre'           => trim($request->nombre),
            'numero_cuenta'    => trim($request->numero_cuenta),
            'tipo_cuenta'      => $request->tipo_cuenta,
            'moneda'           => $request->moneda,
            'fkCuentaContable' => $request->fkCuentaContable ?: null,
        ]);

        return redirect()->route('bancos.index')->with('success', 'Cuenta bancaria actualizada.');
    }

    public function destroy($id)
    {
        $fkTienda = session('user_fkTienda');
        $banco = Banco::where('id', $id)->where('fkTienda', $fkTienda)->firstOrFail();

        $banco->update([
            'estado' => $banco->estado == 1 ? 0 : 1
        ]);

        $msg = $banco->estado == 1 ? 'Banco activado.' : 'Banco desactivado.';
        return redirect()->route('bancos.index')->with('success', $msg);
    }
}
