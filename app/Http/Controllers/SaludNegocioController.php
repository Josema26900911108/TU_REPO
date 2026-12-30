<?php

namespace App\Http\Controllers;

use App\Models\NotificacionSistema;
use App\Services\SaludArbolService;
use App\Services\WhatsappNotificacionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\InteligenciaEstadisticaService;

class SaludNegocioController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:ver-salud-negocio', ['only' => ['index']]);
        $this->middleware('permission:enviar-whatsapp-salud', ['only' => ['enviarWhatsappCliente']]);
        $this->middleware('permission:ver-notificaciones-negocio', ['only' => ['marcarNotificacionLeida']]);
        $this->middleware('permission:configurar-arbol-salud', ['only' => ['arbolIndex', 'arbolCrearNodo', 'arbolAsignarCuentas', 'arbolQuitarCuenta']]);
        $this->middleware('permission:gestionar-nivel-tienda', ['only' => ['actualizarNivelTienda']]);
        $this->middleware('permission:ver-salud-nivel-4', ['only' => ['corporativoIndex']]);
    }

    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda   = (int) session('user_fkTienda');
        $anio       = (int) $request->input('anio', date('Y'));
        $mes        = (int) $request->input('mes', date('n'));
        $fechaBase  = Carbon::create($anio, $mes, 1);
        $mesAnt     = $fechaBase->copy()->subMonth();

        $tienda      = DB::table('tienda')->where('idTienda', $fkTienda)->first();
        $nivelTienda = (int) ($tienda->nivel_inteligencia ?? 1);

        $arbolService     = new SaludArbolService();
        $cuentasHuerfanas = $arbolService->obtenerCuentasHuerfanas($fkTienda, $anio, $mes);

        // =====================================================================
        // NIVEL 1: SUPERVIVENCIA, CAJA Y SEMÁFORO "CADA Q 100" (Desde Árbol)
        // =====================================================================
        $saldoLiquido   = $arbolService->obtenerSaldoNodo($fkTienda, 'CAJA_BANCOS', $anio, $mes);
        $ingresosReal   = $arbolService->obtenerSaldoNodo($fkTienda, 'INGRESOS', $anio, $mes);
        $cvReal         = $arbolService->obtenerSaldoNodo($fkTienda, 'COSTO_VARIABLE', $anio, $mes);
        $gfReal         = $arbolService->obtenerSaldoNodo($fkTienda, 'GASTO_FIJO', $anio, $mes);
        $mermaContable  = $arbolService->obtenerSaldoNodo($fkTienda, 'MERMA_PERDIDAS', $anio, $mes);
        $gastoMarketing = $arbolService->obtenerSaldoNodo($fkTienda, 'MARKETING', $anio, $mes);
        $capexAcum      = $arbolService->obtenerSaldoNodo($fkTienda, 'INVERSION', $anio, $mes);
        $capitalAcum    = $arbolService->obtenerSaldoNodo($fkTienda, 'CAPITAL_INICIAL', $anio, $mes);

        // Presupuesto del mes (Gasto Fijo, Ingreso y Costo Variable como referencia de margen)
        $gfPresupuestado = 0.0;
        $ingPresup       = 0.0;
        $cvPresup        = 0.0;

        if (Schema::hasTable('presupuesto_asignaciones') && Schema::hasTable('presupuesto_nodos')) {
            $presupMes = DB::table('presupuesto_asignaciones as pa')
                ->join('presupuesto_nodos as pn', 'pn.id', '=', 'pa.fkNodoPresupuesto')
                ->where('pa.fkTienda', $fkTienda)
                ->where('pa.anio', $anio)
                ->where('pa.mes', $mes)
                ->selectRaw("pn.naturaleza_financiera, SUM(pa.monto_aprobado + pa.monto_modificado) as total")
                ->groupBy('pn.naturaleza_financiera')
                ->pluck('total', 'naturaleza_financiera');

            $gfPresupuestado = (float) ($presupMes['GASTO_FIJO'] ?? 0);
            $ingPresup       = (float) ($presupMes['INGRESO'] ?? 0);
            $cvPresup        = (float) ($presupMes['COSTO_VARIABLE'] ?? 0);
        }

        $gastoFijoBase = max($gfReal, $gfPresupuestado);
        $ebitdaMes     = round($ingresosReal - $cvReal - $gfReal - $mermaContable, 2);

        // Oxígeno en Caja (Runway)
        $runwayMeses = $gastoFijoBase > 0 ? round($saldoLiquido / $gastoFijoBase, 2) : 0;
        $runwayDias  = (int) round($runwayMeses * 30);

        // Ventas POS y Punto de Equilibrio
        $statsVentasMes = DB::table('ventas')
            ->where('fkTienda', $fkTienda)
            ->where('estado', 1)
            ->whereYear('fecha_hora', $anio)
            ->whereMonth('fecha_hora', $mes)
            ->selectRaw('COUNT(*) as tickets, COALESCE(SUM(total), 0) as total_ventas')
            ->first();

        $ticketsMes   = (int) ($statsVentasMes->tickets ?? 0);
        $ventasTotMes = (float) ($statsVentasMes->total_ventas ?? 0);
        $baseIngresos = max($ingresosReal, $ventasTotMes);

        // Si ya hay ingresos contables mayores al costo variable, usar margen real; si no, heredar margen presupuestado
        if ($ingresosReal > 0 && $ingresosReal > $cvReal) {
            $porcMc = ($ingresosReal - $cvReal) / $ingresosReal;
        } elseif ($ingPresup > 0 && $ingPresup > $cvPresup) {
            $porcMc = ($ingPresup - $cvPresup) / $ingPresup;
        } else {
            $porcMc = 0.40;
        }

        $puntoEquilibrio = $porcMc > 0 ? round($gastoFijoBase / $porcMc, 2) : 0;
        $ticketProm      = $ticketsMes > 0 ? round($ventasTotMes / $ticketsMes, 2) : 0;
        $faltanteEq      = max(0, round($puntoEquilibrio - $ventasTotMes, 2));
        $ticketsFalt     = ($ticketProm > 0 && $faltanteEq > 0) ? (int) ceil($faltanteEq / $ticketProm) : 0;

        // Payback & ROI
        $inversionTotal    = max($capexAcum, $capitalAcum);
        $utilidadAcumulada = max(0, $ebitdaMes);
        $porcRecuperado    = $inversionTotal > 0 ? min(100, round(($utilidadAcumulada / $inversionTotal) * 100, 1)) : 0;
        $mesesPayback      = ($ebitdaMes > 0 && $inversionTotal > 0) ? round($inversionTotal / $ebitdaMes, 1) : null;

        // Semáforo "Cada Q 100" (porcentajes reales + anchos visuales normalizados al 100%)
        $semaforoQ100 = [
            'costo_pct' => $baseIngresos > 0 ? round(($cvReal / $baseIngresos) * 100, 1) : 0,
            'merma_pct' => $baseIngresos > 0 ? round(($mermaContable / $baseIngresos) * 100, 1) : 0,
            'gasto_pct' => $baseIngresos > 0 ? round(($gastoFijoBase / $baseIngresos) * 100, 1) : 0,
            'mkt_pct'   => $baseIngresos > 0 ? round(($gastoMarketing / $baseIngresos) * 100, 1) : 0,
        ];
        $sumaEgresosPct = $semaforoQ100['costo_pct'] + $semaforoQ100['merma_pct'] + $semaforoQ100['gasto_pct'] + $semaforoQ100['mkt_pct'];
        $semaforoQ100['utilidad_pct'] = ($baseIngresos > 0) ? round(100 - $sumaEgresosPct, 1) : 0;

        $divisorVisual = max(100, $sumaEgresosPct);
        $semaforoQ100['w_costo']    = round(($semaforoQ100['costo_pct'] / $divisorVisual) * 100, 1);
        $semaforoQ100['w_merma']    = round(($semaforoQ100['merma_pct'] / $divisorVisual) * 100, 1);
        $semaforoQ100['w_gasto']    = round(($semaforoQ100['gasto_pct'] / $divisorVisual) * 100, 1);
        $semaforoQ100['w_mkt']      = round(($semaforoQ100['mkt_pct'] / $divisorVisual) * 100, 1);
        $semaforoQ100['w_utilidad'] = $semaforoQ100['utilidad_pct'] > 0 ? $semaforoQ100['utilidad_pct'] : 0;

                $totalEgresosMes = $cvReal + $mermaContable + $gastoFijoBase + $gastoMarketing;

        if ($baseIngresos <= 0) {
            $semaforoQ100['frase_interpretacion'] = 'Aún no registras ventas este mes, pero ya llevas Q ' . number_format($totalEgresosMes, 2) . ' en costos y gastos fijos acumulados.';
            $semaforoQ100['clase_alerta'] = 'secondary';
        } elseif ($semaforoQ100['utilidad_pct'] < 0) {
            $gastoPorQuetzal = round($totalEgresosMes / $baseIngresos, 2);
            $perdidaPor100   = round(($totalEgresosMes - $baseIngresos) / ($baseIngresos / 100), 2);
            $semaforoQ100['frase_interpretacion'] = "Alerta de margen: estás gastando Q " . number_format($gastoPorQuetzal, 2) . " por cada Q 1.00 que vendes (pierdes Q " . number_format($perdidaPor100, 2) . " por cada Q 100 vendidos). Necesitas acelerar ventas o frenar gastos.";
            $semaforoQ100['clase_alerta'] = 'danger';
        } elseif ($semaforoQ100['utilidad_pct'] < 15) {
            $semaforoQ100['frase_interpretacion'] = "Margen ajustado: de cada Q 100.00 que vendes, te quedan Q " . number_format($semaforoQ100['utilidad_pct'], 2) . " libres después de cubrir costos y gastos fijos.";
            $semaforoQ100['clase_alerta'] = 'warning text-dark';
        } else {
            $semaforoQ100['frase_interpretacion'] = "¡Operación saludable! De cada Q 100.00 que vendes, Q " . number_format($semaforoQ100['utilidad_pct'], 2) . " son ganancia libre para tu negocio.";
            $semaforoQ100['clase_alerta'] = 'success';
        }


        // =====================================================================
        // NIVEL 2: EFECTIVO ATRAPADO, MATRIZ BCG, MERMA Y RETENCIÓN
        // =====================================================================
        $efectivoAtrapado   = 0.0;
        $productosDormidos  = collect();
        $matrizBcg          = ['estrellas' => collect(), 'huesos' => collect()];
        $mermaVencimientos  = 0.0;
        $lotesVencidosLista = collect();

        if ($nivelTienda >= 2) {
            $colPrecioCompra = Schema::hasColumn('productos', 'precio_compra') ? 'p.precio_compra' : '0';
            $colStock        = Schema::hasColumn('productos', 'stock') ? 'p.stock' : '0';

            $hace60Dias = Carbon::now()->subDays(60)->toDateTimeString();
            $vendidosRecientesIds = DB::table('producto_venta as pv')
                ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
                ->where('v.fkTienda', $fkTienda)
                ->where('v.estado', 1)
                ->where('v.fecha_hora', '>=', $hace60Dias)
                ->distinct()
                ->pluck('pv.producto_id');

            $productosDormidos = DB::table('productos as p')
                ->when(Schema::hasColumn('productos', 'fkTienda'), fn($q) => $q->where('p.fkTienda', $fkTienda))
                ->whereRaw("{$colStock} > 0")
                ->whereNotIn('p.id', $vendidosRecientesIds)
                ->select(
                    'p.id',
                    'p.nombre',
                    DB::raw("{$colStock} as stock"),
                    DB::raw("{$colPrecioCompra} as costo"),
                    DB::raw("({$colStock} * {$colPrecioCompra}) as capital_atrapado")
                )
                ->orderByDesc('capital_atrapado')
                ->limit(10)
                ->get();

            $efectivoAtrapado = (float) $productosDormidos->sum('capital_atrapado');

            $matrizBcg['estrellas'] = DB::table('producto_venta as pv')
                ->join('ventas as v', 'v.id', '=', 'pv.venta_id')
                ->join('productos as p', 'p.id', '=', 'pv.producto_id')
                ->where('v.fkTienda', $fkTienda)
                ->where('v.estado', 1)
                ->whereYear('v.fecha_hora', $anio)
                ->whereMonth('v.fecha_hora', $mes)
                ->groupBy('p.id', 'p.nombre')
                ->select(
                    'p.nombre',
                    DB::raw('SUM(pv.cantidad) as unidades'),
                    DB::raw('SUM(pv.cantidad * pv.precio_venta) as ingreso')
                )
                ->orderByDesc('ingreso')
                ->limit(5)
                ->get();

            if (Schema::hasTable('lotesalarma')) {
                $lotesVencidosLista = DB::table('lotesalarma as l')
                    ->join('productos as p', 'p.id', '=', 'l.producto_id')
                    ->where('l.fkTienda', $fkTienda)
                    ->where('l.cantidad', '>', 0)
                    ->whereNotNull('l.fecha_vencimiento')
                    ->whereDate('l.fecha_vencimiento', '<=', now()->addDays(15)->toDateString())
                    ->select(
                        'l.numero_lote',
                        'l.fecha_vencimiento',
                        'l.cantidad',
                        'p.nombre as producto',
                        DB::raw("(l.cantidad * {$colPrecioCompra}) as perdida_estimada")
                    )
                    ->get();

                $mermaVencimientos = (float) $lotesVencidosLista->sum('perdida_estimada');
            }
        }

        // Retención (Churn, MRR, CAC)
        $clientesMesAnt = DB::table('ventas')
            ->where('fkTienda', $fkTienda)->where('estado', 1)
            ->whereYear('fecha_hora', $mesAnt->year)->whereMonth('fecha_hora', $mesAnt->month)
            ->whereNotNull('cliente_id')->distinct()->pluck('cliente_id');

        $clientesMesAct = DB::table('ventas')
            ->where('fkTienda', $fkTienda)->where('estado', 1)
            ->whereYear('fecha_hora', $anio)->whereMonth('fecha_hora', $mes)
            ->whereNotNull('cliente_id')->distinct()->pluck('cliente_id');

        $perdidosIds    = $clientesMesAnt->diff($clientesMesAct);
        $churnRate      = $clientesMesAnt->count() > 0 ? round(($perdidosIds->count() / $clientesMesAnt->count()) * 100, 1) : 0;
        $recurrentesIds = $clientesMesAnt->intersect($clientesMesAct);

        $mrrEstimado = $recurrentesIds->isNotEmpty()
            ? (float) DB::table('ventas')->where('fkTienda', $fkTienda)->where('estado', 1)
                ->whereYear('fecha_hora', $anio)->whereMonth('fecha_hora', $mes)
                ->whereIn('cliente_id', $recurrentesIds)->sum('total')
            : 0.0;

        $waService = new WhatsappNotificacionService();
        $clientesEnRiesgo = DB::table('clientes as c')
            ->join('personas as p', 'p.id', '=', 'c.persona_id')
            ->whereIn('c.id', $perdidosIds->take(10))
            ->select('c.id', 'p.razon_social as nombre', 'p.telefono')
            ->get()
            ->map(function ($cli) use ($waService) {
                $cli->whatsapp_num = $waService->formatearTelefonoGT($cli->telefono);
                return $cli;
            });

        $clientesNuevosMes = DB::table('clientes')
            ->whereYear('created_at', $anio)->whereMonth('created_at', $mes)->count();
        $cac = $clientesNuevosMes > 0 ? round($gastoMarketing / $clientesNuevosMes, 2) : 0;

        // =====================================================================
        // NIVEL 3: FLUJO PROYECTADO 30 DÍAS Y HORAS PICO
        // =====================================================================
        $flujoProyectado = [];
        $horasPico       = collect();

        if ($nivelTienda >= 3) {
            $cxcTotal        = $arbolService->obtenerSaldoNodo($fkTienda, 'CUENTAS_POR_COBRAR', $anio, $mes);
            $cxpTotal        = $arbolService->obtenerSaldoNodo($fkTienda, 'CUENTAS_POR_PAGAR', $anio, $mes);
            $liquidezNeta30d = round($saldoLiquido + $cxcTotal - $cxpTotal - $gastoFijoBase, 2);

            $flujoProyectado = [
                'caja_hoy'       => $saldoLiquido,
                'por_cobrar'     => $cxcTotal,
                'por_pagar'      => $cxpTotal,
                'gasto_fijo_mes' => $gastoFijoBase,
                'saldo_neto_30d' => $liquidezNeta30d,
            ];

            $horasPico = DB::table('ventas')
                ->where('fkTienda', $fkTienda)
                ->where('estado', 1)
                ->whereYear('fecha_hora', $anio)
                ->whereMonth('fecha_hora', $mes)
                ->selectRaw('HOUR(fecha_hora) as hora, COUNT(*) as tickets, SUM(total) as total')
                ->groupBy('hora')
                ->orderByDesc('total')
                ->limit(6)
                ->get();
        }

        // =====================================================================
        // NIVEL 4: CONSOLIDADO MULTI-SUCURSAL POR ORGANIZACIÓN Y CENTRO
        // =====================================================================
        $rankingSucursales = collect();
        $resumenHolding    = ['caja' => 0.0, 'ingresos' => 0.0, 'ebitda' => 0.0];

        if ($nivelTienda >= 4) {
            $ctxOrg         = $arbolService->resolverContextoOrganizacion($fkTienda);
            $tiendaMatrizId = $ctxOrg['matriz_id'];
            $idsOrg         = $ctxOrg['tiendas_ids'];

            $tiendasOrg = DB::table('tienda as t')
                ->leftJoin('centro as c', 'c.id', '=', 't.fkCentro')
                ->whereIn('t.idTienda', $idsOrg)
                ->where('t.EstatusContable', 'A')
                ->select(
                    't.idTienda',
                    't.Nombre',
                    't.nivel_inteligencia',
                    'c.codigo as centro_codigo',
                    'c.nombre as centro_nombre'
                )
                ->orderByRaw('CASE WHEN t.idTienda = ? THEN 0 ELSE 1 END', [$tiendaMatrizId])
                ->orderBy('c.nombre')
                ->orderBy('t.Nombre')
                ->get();

            foreach ($tiendasOrg as $t) {
                $tId   = (int) $t->idTienda;
                $ingT  = $arbolService->obtenerSaldoNodo($tId, 'INGRESOS', $anio, $mes);
                $cvT   = $arbolService->obtenerSaldoNodo($tId, 'COSTO_VARIABLE', $anio, $mes);
                $gfT   = $arbolService->obtenerSaldoNodo($tId, 'GASTO_FIJO', $anio, $mes);
                $merT  = $arbolService->obtenerSaldoNodo($tId, 'MERMA_PERDIDAS', $anio, $mes);
                $cajT  = $arbolService->obtenerSaldoNodo($tId, 'CAJA_BANCOS', $anio, $mes);
                $ebitT = round($ingT - $cvT - $gfT - $merT, 2);

                $etiquetaCentro = $t->centro_nombre
                    ? trim(($t->centro_codigo ? $t->centro_codigo . ' - ' : '') . $t->centro_nombre)
                    : 'Sin Centro Asignado';

                $rankingSucursales->push((object) [
                    'idTienda' => $tId,
                    'nombre'   => $t->Nombre,
                    'centro'   => $etiquetaCentro,
                    'esMatriz' => ($tId === $tiendaMatrizId),
                    'nivel'    => $t->nivel_inteligencia ?? 1,
                    'caja'     => $cajT,
                    'ingresos' => $ingT,
                    'ebitda'   => $ebitT,
                ]);

                $resumenHolding['caja']     += $cajT;
                $resumenHolding['ingresos'] += $ingT;
                $resumenHolding['ebitda']   += $ebitT;
            }
        }

        // Alertas del sistema
        $alertasSistema = [];
        if ($runwayMeses < 1.5) {
            $titulo  = "Oxígeno en Caja Crítico ({$runwayDias} días)";
            $mensaje = "Efectivo disponible: Q " . number_format($saldoLiquido, 2) . ". Cubre menos de 1.5 meses de gastos fijos (Q " . number_format($gastoFijoBase, 2) . "/mes).";
            $alertasSistema[] = ['nivel' => 'danger', 'icono' => 'fa-exclamation-triangle', 'titulo' => $titulo, 'mensaje' => $mensaje];
            $waService->notificarTienda($fkTienda, 'runway_critico', 'danger', $titulo, $mensaje, '/salud-negocio');
        }
        if ($faltanteEq > 0) {
            $titulo  = "Meta Pendiente Equilibrio: Q " . number_format($faltanteEq, 2);
            $mensaje = $ticketsFalt > 0
                ? "Faltan aprox. {$ticketsFalt} ventas de tu ticket promedio (Q " . number_format($ticketProm, 2) . ") para cubrir gastos fijos."
                : "Faltan Q " . number_format($faltanteEq, 2) . " en ventas para alcanzar el punto de equilibrio del mes.";
            $alertasSistema[] = ['nivel' => 'warning', 'icono' => 'fa-bullseye', 'titulo' => $titulo, 'mensaje' => $mensaje];
            $waService->notificarTienda($fkTienda, 'meta_equilibrio', 'warning', $titulo, $mensaje, '/salud-negocio');
        }

        // Análisis Estadístico Avanzado por Nivel
        $estadisticaService = new InteligenciaEstadisticaService();
        $statsNivel2 = ($nivelTienda >= 2) ? $estadisticaService->analizarNivel2Pyme($fkTienda, $anio, $mes) : [];
        $statsNivel3 = ($nivelTienda >= 3) ? $estadisticaService->analizarNivel3Empresa($fkTienda, $anio, $mes) : [];
        $statsNivel4 = ($nivelTienda >= 4) ? $estadisticaService->analizarNivel4Corporativo($fkTienda, $anio, $mes, $arbolService) : [];

        return view('reportes.salud_negocio', compact(
            'anio', 'mes', 'tienda', 'nivelTienda', 'cuentasHuerfanas',
            'saldoLiquido', 'gastoFijoBase', 'runwayMeses', 'runwayDias',
            'puntoEquilibrio', 'ventasTotMes', 'ticketsMes', 'ticketProm', 'faltanteEq', 'ticketsFalt',
            'inversionTotal', 'utilidadAcumulada', 'porcRecuperado', 'mesesPayback', 'ebitdaMes',
            'semaforoQ100', 'mermaContable',
            'efectivoAtrapado', 'productosDormidos', 'matrizBcg', 'mermaVencimientos', 'lotesVencidosLista',
            'churnRate', 'mrrEstimado', 'clientesEnRiesgo', 'clientesNuevosMes', 'cac',
            'flujoProyectado', 'horasPico', 'rankingSucursales', 'resumenHolding',
            'alertasSistema', 'statsNivel2', 'statsNivel3', 'statsNivel4'
        ));
    }

    // =========================================================================
    // CONFIGURACIÓN DEL ÁRBOL FINANCIERO MAESTRO (PARA CONTADORES)
    // =========================================================================
    public function arbolIndex()
    {
        $fkTienda     = (int) session('user_fkTienda');
        $arbolService = new SaludArbolService();
        $ctx          = $arbolService->resolverContextoOrganizacion($fkTienda);
        $matrizId     = $ctx['matriz_id'];

        $arbolService->asegurarArbolTienda($matrizId);

        $nodos = DB::table('salud_arbol_nodos')
            ->where('fkTienda', $matrizId)
            ->orderBy('orden')
            ->orderBy('id')
            ->get();

        $asignaciones = DB::table('salud_arbol_cuentas as sac')
            ->join('cuentas_contables as cc', 'cc.id', '=', 'sac.fkCuentaContable')
            ->where('sac.fkTienda', $matrizId)
            ->select('sac.id', 'sac.fkNodoSalud', 'sac.fkCuentaContable', 'sac.signo', 'cc.nombre as cuenta_nombre')
            ->orderBy('cc.nombre')
            ->get()
            ->groupBy('fkNodoSalud');

        $cuentasAsignadasIds = DB::table('salud_arbol_cuentas')
            ->where('fkTienda', $matrizId)
            ->pluck('fkCuentaContable');

        $cuentasUsadasOrg = DB::table('DetalleFolio as df')
            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
            ->whereIn('f.fkTienda', $ctx['tiendas_ids'])
            ->distinct()
            ->pluck('df.fkCuenetaContable');

        $cuentasDisponibles = DB::table('cuentas_contables')
            ->when(
                Schema::hasColumn('cuentas_contables', 'fkTienda'),
                fn($q) => $q->whereIn('fkTienda', $ctx['tiendas_ids']),
                fn($q) => $q->whereIn('id', $cuentasUsadasOrg)
            )
            ->whereNotIn('id', $cuentasAsignadasIds)
            ->orderBy('nombre')
            ->get();

        $cuentasHuerfanas = $arbolService->obtenerCuentasHuerfanas($fkTienda, (int) date('Y'), (int) date('n'));

        return view('reportes.salud_arbol', compact('nodos', 'asignaciones', 'cuentasDisponibles', 'cuentasHuerfanas', 'ctx'));
    }

    public function arbolCrearNodo(Request $request)
    {
        $request->validate([
            'parent_id' => 'required|integer|exists:salud_arbol_nodos,id',
            'nombre'    => 'required|string|max:120',
        ]);

        $ctx      = (new SaludArbolService())->resolverContextoOrganizacion((int) session('user_fkTienda'));
        $matrizId = $ctx['matriz_id'];
        $padre    = DB::table('salud_arbol_nodos')->where('id', $request->parent_id)->where('fkTienda', $matrizId)->firstOrFail();

        DB::table('salud_arbol_nodos')->insert([
            'fkTienda'   => $matrizId,
            'parent_id'  => $padre->id,
            'codigo'     => $padre->codigo . '_SUB',
            'nombre'     => $request->nombre,
            'naturaleza' => $padre->naturaleza,
            'tipo_saldo' => $padre->tipo_saldo,
            'es_sistema' => false,
            'orden'      => $padre->orden,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Sub-nodo creado en el árbol de la organización.');
    }

    public function arbolAsignarCuentas(Request $request)
    {
        $request->validate([
            'fkNodoSalud' => 'required|integer|exists:salud_arbol_nodos,id',
            'cuentas'     => 'required|array|min:1',
            'signo'       => 'nullable|in:1,-1',
        ]);

        $ctx      = (new SaludArbolService())->resolverContextoOrganizacion((int) session('user_fkTienda'));
        $matrizId = $ctx['matriz_id'];
        $signo    = (int) ($request->input('signo', 1));
        $now      = now();

        foreach ($request->cuentas as $ctaId) {
            DB::table('salud_arbol_cuentas')->updateOrInsert(
                ['fkTienda' => $matrizId, 'fkCuentaContable' => (int) $ctaId],
                [
                    'fkNodoSalud' => (int) $request->fkNodoSalud,
                    'signo'       => $signo,
                    'created_by'  => Auth::id(),
                    'updated_at'  => $now,
                    'created_at'  => $now,
                ]
            );
        }

        return back()->with('success', 'Cuentas vinculadas al Árbol de la Organización.');
    }

    public function arbolQuitarCuenta($id)
    {
        $ctx = (new SaludArbolService())->resolverContextoOrganizacion((int) session('user_fkTienda'));
        DB::table('salud_arbol_cuentas')->where('id', $id)->where('fkTienda', $ctx['matriz_id'])->delete();
        return back()->with('success', 'Cuenta desvinculada del árbol.');
    }


    public function actualizarNivelTienda(Request $request)
    {
        $request->validate([
            'nivel_inteligencia' => 'required|integer|between:1,4',
        ]);

        $fkTienda = (int) session('user_fkTienda');
        DB::table('tienda')->where('idTienda', $fkTienda)->update([
            'nivel_inteligencia' => (int) $request->nivel_inteligencia,
        ]);

        return back()->with('success', 'Nivel de Inteligencia Empresarial actualizado a Nivel ' . $request->nivel_inteligencia);
    }

    public function marcarNotificacionLeida($id)
    {
        $fkTienda = (int) session('user_fkTienda');
        NotificacionSistema::where('id', $id)->where('fkTienda', $fkTienda)->update(['leida' => true]);
        return response()->json(['status' => 'success']);
    }

    public function enviarWhatsappCliente(Request $request)
    {
        $request->validate([
            'telefono' => 'required|string',
            'mensaje'  => 'required|string',
        ]);

        $fkTienda  = (int) session('user_fkTienda');
        $waService = new \App\Services\WhatsappNotificacionService();

        // Envía usando la sesión propia de la tienda (o la sesión raíz si la tienda aún no escanea su QR)
        $enviado = $waService->enviarMensajeTexto(
            $request->telefono,
            $request->mensaje,
            $fkTienda,
            false
        );

        return response()->json([
            'status'  => $enviado ? 'ok' : 'error',
            'message' => $enviado
                ? 'Mensaje enviado correctamente por WhatsApp.'
                : 'No se pudo enviar el mensaje. Verifica que la instancia de WhatsApp de la tienda esté conectada.',
        ]);
    }


    public function show(){

    }
        public function corporativoIndex(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda       = (int) session('user_fkTienda');
        $anio           = (int) $request->input('anio', date('Y'));
        $mes            = (int) $request->input('mes', date('n'));
        $filtroCentroId = $request->filled('centro_id') ? (int) $request->input('centro_id') : null;

        $tienda = DB::table('tienda')->where('idTienda', $fkTienda)->first();
        $service = new \App\Services\ProductividadOrganizacionService();
        $data    = $service->analizarOrganizacion($fkTienda, $anio, $mes, $filtroCentroId);

        return view('reportes.salud_corporativo', [
            'tienda'         => $tienda,
            'anio'           => $anio,
            'mes'            => $mes,
            'filtroCentroId' => $filtroCentroId,
            'centros'        => $data['centros'],
            'todosCentros'   => $data['todosCentros'],
            'totales'        => $data['totales'],
        ]);
    }

}
