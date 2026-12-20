<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EstadosFinancierosController extends Controller
{
    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda    = session('user_fkTienda');
        $fechaInicio = $request->input('fecha_inicio', date('Y-m-01'));
        $fechaFin    = $request->input('fecha_fin', date('Y-m-d'));

        // Obtener saldos acumulados hasta fechaFin para Balance General (01, 02, 03)
        // y del período (fechaInicio..fechaFin) para Estado de Resultados (04, 05)
        $cuentas = DB::table('cuentas_contables as cc')
            ->where('cc.fkTienda', $fkTienda)
            ->orderBy('cc.formula', 'asc')
            ->get();

        // Sumas acumuladas históricas hasta fechaFin (Balance General)
        $movsAcumulados = DB::table('DetalleFolio as df')
            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
            ->where('f.fkTienda', $fkTienda)
            ->whereDate('f.FechaContabilizacion', '<=', $fechaFin)
            ->groupBy('df.fkCuenetaContable')
            ->select(
                'df.fkCuenetaContable as idCuenta',
                DB::raw("COALESCE(SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE 0 END), 0) as debe"),
                DB::raw("COALESCE(SUM(CASE WHEN df.Naturaleza = 'H' THEN df.Monto ELSE 0 END), 0) as haber")
            )
            ->get()
            ->keyBy('idCuenta');

        // Sumas del período (Estado de Resultados)
        $movsPeriodo = DB::table('DetalleFolio as df')
            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
            ->where('f.fkTienda', $fkTienda)
            ->whereDate('f.FechaContabilizacion', '>=', $fechaInicio)
            ->whereDate('f.FechaContabilizacion', '<=', $fechaFin)
            ->groupBy('df.fkCuenetaContable')
            ->select(
                'df.fkCuenetaContable as idCuenta',
                DB::raw("COALESCE(SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE 0 END), 0) as debe"),
                DB::raw("COALESCE(SUM(CASE WHEN df.Naturaleza = 'H' THEN df.Monto ELSE 0 END), 0) as haber")
            )
            ->get()
            ->keyBy('idCuenta');

        $activos   = [];
        $pasivos   = [];
        $capital   = [];
        $ingresos  = [];
        $gastos    = [];

        $totalActivo   = 0.0;
        $totalPasivo   = 0.0;
        $totalCapital  = 0.0;
        $totalIngresos = 0.0;
        $totalGastos   = 0.0;

        foreach ($cuentas as $c) {
            if (is_null($c->padre_id)) continue; // Saltar nodos raíz

            $raiz = substr($c->formula, 0, 2);

            if (in_array($raiz, ['01', '02', '03'])) {
                $m = $movsAcumulados->get($c->id);
                $debe  = $m ? (float) $m->debe : 0.0;
                $haber = $m ? (float) $m->haber : 0.0;

                if ($raiz === '01') {
                    $saldo = round($debe - $haber, 2);
                    if (abs($saldo) > 0.001) {
                        $activos[] = ['codigo' => $c->formula, 'nombre' => $c->nombre, 'saldo' => $saldo];
                        $totalActivo = round($totalActivo + $saldo, 2);
                    }
                } elseif ($raiz === '02') {
                    $saldo = round($haber - $debe, 2);
                    if (abs($saldo) > 0.001) {
                        $pasivos[] = ['codigo' => $c->formula, 'nombre' => $c->nombre, 'saldo' => $saldo];
                        $totalPasivo = round($totalPasivo + $saldo, 2);
                    }
                } elseif ($raiz === '03') {
                    $saldo = round($haber - $debe, 2);
                    if (abs($saldo) > 0.001) {
                        $capital[] = ['codigo' => $c->formula, 'nombre' => $c->nombre, 'saldo' => $saldo];
                        $totalCapital = round($totalCapital + $saldo, 2);
                    }
                }
            } elseif (in_array($raiz, ['04', '05'])) {
                $m = $movsPeriodo->get($c->id);
                $debe  = $m ? (float) $m->debe : 0.0;
                $haber = $m ? (float) $m->haber : 0.0;

                if ($raiz === '04') {
                    $saldo = round($haber - $debe, 2);
                    if (abs($saldo) > 0.001) {
                        $ingresos[] = ['codigo' => $c->formula, 'nombre' => $c->nombre, 'saldo' => $saldo];
                        $totalIngresos = round($totalIngresos + $saldo, 2);
                    }
                } elseif ($raiz === '05') {
                    $saldo = round($debe - $haber, 2);
                    if (abs($saldo) > 0.001) {
                        $gastos[] = ['codigo' => $c->formula, 'nombre' => $c->nombre, 'saldo' => $saldo];
                        $totalGastos = round($totalGastos + $saldo, 2);
                    }
                }
            }
        }

        // Utilidad o Pérdida del Período (Ingresos - Gastos)
        $utilidadPeriodo = round($totalIngresos - $totalGastos, 2);

        // Utilidad Acumulada histórica hasta fechaFin para cuadrar exactamente el Balance General
        $ingresosHist = 0.0;
        $gastosHist   = 0.0;
        foreach ($cuentas as $c) {
            if (is_null($c->padre_id)) continue;
            $raiz = substr($c->formula, 0, 2);
            $m = $movsAcumulados->get($c->id);
            if (!$m) continue;

            if ($raiz === '04') {
                $ingresosHist += ((float) $m->haber - (float) $m->debe);
            } elseif ($raiz === '05') {
                $gastosHist += ((float) $m->debe - (float) $m->haber);
            }
        }
        $resultadoAcumuladoBalance = round($ingresosHist - $gastosHist, 2);
        $totalPasivoYCapital = round($totalPasivo + $totalCapital + $resultadoAcumuladoBalance, 2);

        return view('contabilidad.reportes.estados_financieros', compact(
            'fechaInicio',
            'fechaFin',
            'activos',
            'pasivos',
            'capital',
            'ingresos',
            'gastos',
            'totalActivo',
            'totalPasivo',
            'totalCapital',
            'totalIngresos',
            'totalGastos',
            'utilidadPeriodo',
            'resultadoAcumuladoBalance',
            'totalPasivoYCapital'
        ));
    }
}
