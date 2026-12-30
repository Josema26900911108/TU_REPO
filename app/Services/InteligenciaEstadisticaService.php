<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InteligenciaEstadisticaService
{
    /**
     * NIVEL 2 (PyME): Clasificación ABC de Pareto (80/20), Días de Inventario (DIO) y Radar de Fugas
     */
    public function analizarNivel2Pyme(int $fkTienda, int $anio, int $mes): array
    {
        $colCosto = Schema::hasColumn('producto_venta', 'precio_compra')
            ? 'pv.precio_compra'
            : (Schema::hasColumn('productos', 'precio_compra') ? 'p.precio_compra' : '0');
        $colStock = Schema::hasColumn('productos', 'stock') ? 'p.stock' : '0';

        // 1. Análisis de Pareto ABC sobre los últimos 90 días (Utilidad Bruta por Producto)
        $hace90d = Carbon::create($anio, $mes, 1)->endOfMonth()->subDays(90)->toDateTimeString();
        $finMes  = Carbon::create($anio, $mes, 1)->endOfMonth()->toDateTimeString();

        $productos90d = DB::table('producto_venta as pv')
            ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
            ->join('productos as p', 'p.id', '=', 'pv.producto_id')
            ->where('v.fkTienda', $fkTienda)
            ->where('v.estado', 1)
            ->whereBetween('v.fecha_hora', [$hace90d, $finMes])
            ->groupBy('p.id', 'p.nombre', DB::raw($colStock))
            ->select(
                'p.id',
                'p.nombre',
                DB::raw("{$colStock} as stock_actual"),
                DB::raw('SUM(pv.cantidad) as unidades_90d'),
                DB::raw('SUM(pv.cantidad * pv.precio_venta) as ingreso_90d'),
                DB::raw("SUM(pv.cantidad * (pv.precio_venta - COALESCE({$colCosto}, 0))) as utilidad_90d")
            )
            ->orderByDesc('utilidad_90d')
            ->get();

        $utilidadTotal90d = max(1, (float) $productos90d->sum('utilidad_90d'));
        $acumuladoPct     = 0.0;
        $resumenAbc       = ['A' => 0, 'B' => 0, 'C' => 0];
        $alertasQuiebre   = collect();
        $topParetoA       = collect();

        foreach ($productos90d as $prod) {
            $aportePct     = ($prod->utilidad_90d / $utilidadTotal90d) * 100;
            $acumuladoPct += $aportePct;

            $clase = $acumuladoPct <= 80.0 ? 'A' : ($acumuladoPct <= 95.0 ? 'B' : 'C');
            $resumenAbc[$clase]++;

            $ritmoDiario = $prod->unidades_90d / 90.0;
            $diasStock   = $ritmoDiario > 0 ? round($prod->stock_actual / $ritmoDiario, 1) : 999;

            $item = (object) [
                'nombre'       => $prod->nombre,
                'clase'        => $clase,
                'stock'        => $prod->stock_actual,
                'ritmo_diario' => round($ritmoDiario, 2),
                'dias_stock'   => $diasStock,
                'utilidad'     => round($prod->utilidad_90d, 2),
                'aporte_pct'   => round($aportePct, 1),
            ];

            if ($clase === 'A' && $topParetoA->count() < 8) {
                $topParetoA->push($item);
            }
            if ($clase === 'A' && $diasStock <= 7 && $alertasQuiebre->count() < 6) {
                $alertasQuiebre->push($item);
            }
        }

        // 2. Radar de Fugas: Diferencias en Arqueos de Caja del mes
        $diferenciasCaja = 0.0;
        if (Schema::hasTable('arqueo_cajas')) {
            $colDif = Schema::hasColumn('arqueo_cajas', 'diferencia') ? 'diferencia' : null;
            if ($colDif) {
                $diferenciasCaja = (float) DB::table('arqueo_cajas')
                    ->when(Schema::hasColumn('arqueo_cajas', 'fkTienda'), fn($q) => $q->where('fkTienda', $fkTienda))
                    ->whereYear('created_at', $anio)
                    ->whereMonth('created_at', $mes)
                    ->where($colDif, '<', 0)
                    ->sum(DB::raw("ABS({$colDif})"));
            }
        }

        return [
            'resumenAbc'      => $resumenAbc,
            'topParetoA'      => $topParetoA,
            'alertasQuiebre'  => $alertasQuiebre,
            'diferenciasCaja' => round($diferenciasCaja, 2),
        ];
    }

    /**
     * NIVEL 3 (Empresa): Regresión Lineal (Forecast), Market Basket (Combos POS) y Productividad Turno
     */
    public function analizarNivel3Empresa(int $fkTienda, int $anio, int $mes): array
    {
        // 1. Pronóstico por Regresión Lineal Ordinaria (últimos 6 meses)
        $serie = [];
        for ($i = 5; $i >= 0; $i--) {
            $f = Carbon::create($anio, $mes, 1)->subMonths($i);
            $v = (float) DB::table('ventas')
                ->where('fkTienda', $fkTienda)
                ->where('estado', 1)
                ->whereYear('fecha_hora', $f->year)
                ->whereMonth('fecha_hora', $f->month)
                ->sum('total');
            $serie[] = ['x' => 6 - $i, 'mes' => $f->format('m/Y'), 'y' => $v];
        }

        $n     = count($serie);
        $sumX  = array_sum(array_column($serie, 'x'));
        $sumY  = array_sum(array_column($serie, 'y'));
        $sumXY = 0.0;
        $sumX2 = 0.0;

        foreach ($serie as $pt) {
            $sumXY += ($pt['x'] * $pt['y']);
            $sumX2 += ($pt['x'] * $pt['x']);
        }

        $denom     = ($n * $sumX2) - ($sumX * $sumX);
        $pendiente = $denom != 0 ? (($n * $sumXY) - ($sumX * $sumY)) / $denom : 0;
        $intercept = ($sumY - ($pendiente * $sumX)) / $n;

        // Proyección mes siguiente (x = 7) y desviación estándar residual
        $proyeccion = max(0, round($intercept + ($pendiente * 7), 2));
        $errCuad    = 0.0;
        foreach ($serie as $pt) {
            $est      = $intercept + ($pendiente * $pt['x']);
            $errCuad += pow($pt['y'] - $est, 2);
        }
        $sigma = $n > 2 ? sqrt($errCuad / ($n - 2)) : ($proyeccion * 0.10);

        $forecast = [
            'esperado'   => $proyeccion,
            'pesimista'  => max(0, round($proyeccion - $sigma, 2)),
            'optimista'  => round($proyeccion + $sigma, 2),
            'tendencia'  => round($pendiente, 2),
        ];

        // 2. Market Basket Analysis (Pares de productos comprados juntos en un mismo ticket)
        $combosSugeridos = DB::table('producto_venta as a')
            ->join('producto_venta as b', function ($j) {
                $j->on('a.venta_id', '=', 'b.venta_id')
                  ->whereColumn('a.producto_id', '<', 'b.producto_id');
            })
            ->join('ventas as v', 'v.id', '=', 'a.venta_id')
            ->join('productos as pa', 'pa.id', '=', 'a.producto_id')
            ->join('productos as pb', 'pb.id', '=', 'b.producto_id')
            ->where('v.fkTienda', $fkTienda)
            ->where('v.estado', 1)
            ->whereYear('v.fecha_hora', $anio)
            ->whereMonth('v.fecha_hora', $mes)
            ->groupBy('pa.nombre', 'pb.nombre')
            ->select(
                'pa.nombre as prod_a',
                'pb.nombre as prod_b',
                DB::raw('COUNT(*) as frecuencia')
            )
            ->orderByDesc('frecuencia')
            ->limit(5)
            ->get();

        // 3. Productividad por Colaborador / Cajero (Ticket Promedio y UPT)
        $productividadUsuarios = DB::table('ventas as v')
            ->join('users as u', 'u.id', '=', 'v.user_id')
            ->leftJoin('producto_venta as pv', 'pv.venta_id', '=', 'v.id')
            ->where('v.fkTienda', $fkTienda)
            ->where('v.estado', 1)
            ->whereYear('v.fecha_hora', $anio)
            ->whereMonth('v.fecha_hora', $mes)
            ->groupBy('u.id', 'u.name')
            ->select(
                'u.name as vendedor',
                DB::raw('COUNT(DISTINCT v.id) as tickets'),
                DB::raw('COALESCE(SUM(pv.cantidad), 0) as unidades'),
                DB::raw('SUM(DISTINCT v.total) as venta_total')
            )
            ->orderByDesc('venta_total')
            ->get()
            ->map(function ($row) {
                $row->ticket_prom = $row->tickets > 0 ? round($row->venta_total / $row->tickets, 2) : 0;
                $row->upt         = $row->tickets > 0 ? round($row->unidades / $row->tickets, 2) : 0;
                return $row;
            });

        return [
            'forecast'              => $forecast,
            'combosSugeridos'       => $combosSugeridos,
            'productividadUsuarios' => $productividadUsuarios,
        ];
    }

    /**
     * NIVEL 4 (Corporativo): Ciclo de Conversión de Efectivo (CCC), Prueba Ácida, ROE y Z-Score
     */
    public function analizarNivel4Corporativo(int $fkTienda, int $anio, int $mes, SaludArbolService $arbol): array
    {
        $caja      = $arbol->obtenerSaldoNodo($fkTienda, 'CAJA_BANCOS', $anio, $mes);
        $cxc       = $arbol->obtenerSaldoNodo($fkTienda, 'CUENTAS_POR_COBRAR', $anio, $mes);
        $inv       = $arbol->obtenerSaldoNodo($fkTienda, 'INVENTARIO_ACTIVO', $anio, $mes);
        $cxp       = max(1, $arbol->obtenerSaldoNodo($fkTienda, 'CUENTAS_POR_PAGAR', $anio, $mes));
        $capital   = max(1, $arbol->obtenerSaldoNodo($fkTienda, 'CAPITAL_INICIAL', $anio, $mes));
        $ingresos  = max(1, $arbol->obtenerSaldoNodo($fkTienda, 'INGRESOS', $anio, $mes));
        $costoVar  = max(1, $arbol->obtenerSaldoNodo($fkTienda, 'COSTO_VARIABLE', $anio, $mes));
        $gastoFijo = $arbol->obtenerSaldoNodo($fkTienda, 'GASTO_FIJO', $anio, $mes);
        $merma     = $arbol->obtenerSaldoNodo($fkTienda, 'MERMA_PERDIDAS', $anio, $mes);

        $utilidadNeta = $ingresos - $costoVar - $gastoFijo - $merma;

        // Días de Inventario (DIO), Días de Cobro (DSO) y Días de Pago (DPO) sobre base 30 días
        $dio = round(($inv / $costoVar) * 30, 1);
        $dso = round(($cxc / $ingresos) * 30, 1);
        $dpo = round(($cxp / $costoVar) * 30, 1);
        $ccc = round($dio + $dso - $dpo, 1);

        // Prueba Ácida = (Caja + CXC) / Pasivo Corriente
        $pruebaAcida = round(($caja + $cxc) / $cxp, 2);

        // ROE Mensualizado Anual (%)
        $roeAnual = round((($utilidadNeta * 12) / $capital) * 100, 1);

        return [
            'dio'          => $dio,
            'dso'          => $dso,
            'dpo'          => $dpo,
            'ccc'          => $ccc,
            'pruebaAcida'  => $pruebaAcida,
            'roeAnual'     => $roeAnual,
        ];
    }
}
