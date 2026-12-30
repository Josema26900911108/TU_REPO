@extends('layouts.app')

@section('title', 'Salud y Crecimiento del Negocio')

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    .kpi-help-badge {
        cursor: help;
        font-size: 0.75rem;
        width: 20px;
        height: 20px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        background-color: #e9ecef;
        color: #495057;
        transition: all 0.2s;
    }
    .kpi-help-badge:hover {
        background-color: #0d6efd;
        color: #fff;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">
    <!-- ENCABEZADO + CONTROLES -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-3 gap-2">
        <div>
            <h2 class="fw-bold mb-0 text-dark"><i class="fas fa-heartbeat text-danger me-2"></i>Salud y Crecimiento del Negocio</h2>
            <small class="text-muted">Diagnóstico financiero por niveles de madurez empresarial (pasa el cursor sobre <span class="badge bg-secondary rounded-circle">?</span> para ver cómo interpretarlo)</small>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @php
                $resumenTexto =
                    "📊 *Resumen Salud Negocio - " . ($tienda->Nombre ?? 'Mi Negocio') . "*\n" .
                    "• Oxígeno en Caja: *{$runwayMeses} meses ({$runwayDias} días)* (Q " . number_format($saldoLiquido, 2) . ")\n" .
                    "• Ventas del Mes: *Q " . number_format($ventasTotMes, 2) . "* (Ticket Prom: Q " . number_format($ticketProm, 2) . ")\n" .
                    "• Punto de Equilibrio: *Q " . number_format($puntoEquilibrio, 2) . "* (Faltan Q " . number_format($faltanteEq, 2) . ")\n" .
                    "• Ganancia Operativa: *Q " . number_format($ebitdaMes, 2) . "*\n" .
                    "• Recuperación Inversión: *{$porcRecuperado}%*";
            @endphp

            @can('enviar-whatsapp-salud')
                @if(!empty($tienda->Telefono))
                    <button type="button" class="btn btn-success btn-sm fw-bold shadow-sm"
                            onclick='enviarWhatsappDirecto("{{ $tienda->Telefono }}", @json($resumenTexto))'>
                        <i class="fab fa-whatsapp me-1"></i> Enviar Resumen ({{ $tienda->Telefono }})
                    </button>
                @else
                    <a href="https://wa.me{{ urlencode($resumenTexto) }}" target="_blank" class="btn btn-success btn-sm fw-bold shadow-sm">
                        <i class="fab fa-whatsapp me-1"></i> Compartir WhatsApp
                    </a>
                @endif
            @endcan

            @can('configurar-arbol-salud')
                <a href="{{ route('salud.arbol.index') }}" class="btn btn-outline-primary btn-sm fw-bold">
                    <i class="fas fa-sitemap me-1"></i> Árbol Cuentas
                </a>
            @endcan

            @can('gestionar-nivel-tienda')
                <form method="POST" action="{{ route('salud.nivel.update') }}" class="d-inline">
                    @csrf
                    <select name="nivel_inteligencia" class="form-select form-select-sm fw-bold border-primary" onchange="this.form.submit()">
                        <option value="1" {{ ($nivelTienda ?? 1) == 1 ? 'selected' : '' }}>Nivel 1: Emprendedor</option>
                        <option value="2" {{ ($nivelTienda ?? 1) == 2 ? 'selected' : '' }}>Nivel 2: PyME</option>
                        <option value="3" {{ ($nivelTienda ?? 1) == 3 ? 'selected' : '' }}>Nivel 3: Empresa</option>
                        <option value="4" {{ ($nivelTienda ?? 1) == 4 ? 'selected' : '' }}>Nivel 4: Corporativo</option>
                    </select>
                </form>
            @endcan

            <form method="GET" action="{{ route('reportes.salud_negocio') }}" class="d-flex gap-1 bg-white p-1 rounded border">
                <select name="mes" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                    @foreach([1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'] as $m => $nom)
                        <option value="{{ $m }}" {{ $mes == $m ? 'selected' : '' }}>{{ $nom }}</option>
                    @endforeach
                </select>
                <select name="anio" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                    @for($y = date('Y') - 1; $y <= date('Y') + 1; $y++)
                        <option value="{{ $y }}" {{ $anio == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </form>
        </div>
    </div>

    <!-- ALERTAS Y CUENTAS HUÉRFANAS -->
    @if(!empty($alertasSistema))
        <div class="mb-3">
            @foreach($alertasSistema as $alerta)
                <div class="alert alert-{{ $alerta['nivel'] }} border-0 shadow-sm d-flex align-items-start gap-3 mb-2 py-2 px-3">
                    <i class="fas {{ $alerta['icono'] }} fa-lg mt-1"></i>
                    <div>
                        <strong class="d-block">{{ $alerta['titulo'] }}</strong>
                        <span class="small">{{ $alerta['mensaje'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if(($cuentasHuerfanas ?? collect())->isNotEmpty())
        <div class="alert alert-warning py-2 px-3 small d-flex justify-content-between align-items-center mb-3 shadow-sm">
            <span><i class="fas fa-exclamation-circle me-1"></i> Hay <strong>{{ $cuentasHuerfanas->count() }} cuentas contables</strong> con movimiento este mes sin clasificar en el Árbol Financiero.</span>
            @can('configurar-arbol-salud')
                <a href="{{ route('salud.arbol.index') }}" class="btn btn-warning btn-sm fw-bold">Clasificar ahora</a>
            @endcan
        </div>
    @endif

    <!-- NAVEGACIÓN POR NIVELES -->
    <ul class="nav nav-tabs fw-bold mb-3" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabNivel1">Nivel 1: Emprendedor</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabNivel2">
                {!! (($nivelTienda ?? 1) >= 2 && auth()->user()->can('ver-salud-nivel-2')) ? 'Nivel 2: PyME' : '<i class="fas fa-lock text-muted me-1"></i> Nivel 2: PyME' !!}
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabNivel3">
                {!! (($nivelTienda ?? 1) >= 3 && auth()->user()->can('ver-salud-nivel-3')) ? 'Nivel 3: Empresa' : '<i class="fas fa-lock text-muted me-1"></i> Nivel 3: Empresa' !!}
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabNivel4">
                {!! (($nivelTienda ?? 1) >= 4 && auth()->user()->can('ver-salud-nivel-4')) ? 'Nivel 4: Corporativo' : '<i class="fas fa-lock text-muted me-1"></i> Nivel 4: Corporativo' !!}
            </button>
            
        </li>
    </ul>

    <div class="tab-content" id="saludTabsContent">
        <!-- ==================== NIVEL 1: EMPRENDEDOR ==================== -->
        <div class="tab-pane fade show active" id="tabNivel1" role="tabpanel">
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="card border-0 shadow-sm h-100 border-start border-4 border-{{ ($runwayMeses ?? 0) >= 3 ? 'success' : (($runwayMeses ?? 0) >= 1.5 ? 'warning' : 'danger') }}">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark">
                                    Oxígeno en Caja (Runway)
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Cuántos meses o días sobrevive el negocio pagando gastos fijos con el dinero actual en caja y bancos si hoy no entrara ninguna venta nueva.">?</span>
                                </span>
                                <span class="badge bg-{{ ($runwayMeses ?? 0) >= 3 ? 'success' : (($runwayMeses ?? 0) >= 1.5 ? 'warning text-dark' : 'danger') }}">
                                    {{ ($runwayMeses ?? 0) >= 3 ? 'Saludable' : (($runwayMeses ?? 0) >= 1.5 ? 'Precaución' : 'Crítico') }}
                                </span>
                            </div>
                            <h2 class="fw-bold my-2 text-dark">{{ $runwayMeses ?? 0 }} meses <small class="fs-6 text-muted">({{ $runwayDias ?? 0 }} días)</small></h2>
                            <p class="small text-muted mb-0">Caja/Bancos: <strong>Q {{ number_format($saldoLiquido ?? 0, 2) }}</strong> | Gasto Fijo: <strong>Q {{ number_format($gastoFijoBase ?? 0, 2) }}/mes</strong>.</p>
                        </div>
                    </div>
                </div>

                                <!-- 2. PUNTO DE EQUILIBRIO (TARJETA PROPIA) -->
                <div class="col-md-3">
                    @php
                        $pctEq = ($puntoEquilibrio ?? 0) > 0 ? min(100, round((($ventasTotMes ?? 0) / $puntoEquilibrio) * 100, 1)) : 100;
                    @endphp
                    <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark small">
                                    Punto de Equilibrio
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Monto mínimo de ventas que necesitas en el mes para cubrir todos tus gastos fijos y costos variables sin ganar ni perder dinero.">?</span>
                                </span>
                                <span class="badge bg-{{ ($faltanteEq ?? 0) > 0 ? 'warning text-dark' : 'success' }}">{{ $pctEq }}%</span>
                            </div>
                            <h3 class="fw-bold my-2 text-dark">Q {{ number_format($puntoEquilibrio ?? 0, 2) }}</h3>
                            <div class="progress mb-2" style="height: 6px;">
                                <div class="progress-bar bg-{{ ($faltanteEq ?? 0) > 0 ? 'warning' : 'success' }}" style="width: {{ $pctEq }}%"></div>
                            </div>
                            <p class="small text-muted mb-0">
                                @if(($faltanteEq ?? 0) > 0)
                                    Faltan <strong>Q {{ number_format($faltanteEq, 2) }}</strong> para salir tablas.
                                @else
                                    <span class="text-success fw-bold">¡Superado!</span> Ya estás en ganancia.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark">
                                    Ticket Promedio y Equilibrio
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Gasto promedio por cliente y cuántas ventas de ese tamaño faltan en el mes para cubrir todos tus gastos fijos sin perder dinero.">?</span>
                                </span>
                                <span class="badge bg-primary">{{ $ticketsMes ?? 0 }} ventas</span>
                            </div>
                            <h2 class="fw-bold my-2 text-primary">Q {{ number_format($ticketProm ?? 0, 2) }}</h2>
                            <p class="small text-muted mb-0">
                                @if(($faltanteEq ?? 0) > 0)
                                    Faltan <strong>Q {{ number_format($faltanteEq, 2) }}</strong> (<strong>{{ $ticketsFalt ?? 0 }} tickets</strong>) para equilibrio (Q {{ number_format($puntoEquilibrio ?? 0, 2) }}).
                                @else
                                    <span class="text-success fw-bold">¡Punto de equilibrio superado!</span> Cada venta extra deja ganancia neta.
                                @endif
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark">
                                    Recuperación de Inversión
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Calcula en cuántos meses recuperarás el capital invertido según la ganancia libre que deja cada mes.">?</span>
                                </span>
                                <span class="badge bg-info text-dark">{{ $porcRecuperado ?? 0 }}% recuperado</span>
                            </div>
                            <h2 class="fw-bold my-2 text-dark">{{ !empty($mesesPayback) ? $mesesPayback . ' meses' : 'En arranque' }}</h2>
                            <div class="progress mb-2" style="height: 8px;">
                                <div class="progress-bar bg-info" style="width: {{ $porcRecuperado ?? 0 }}%"></div>
                            </div>
                            <p class="small text-muted mb-0">Inversión: <strong>Q {{ number_format($inversionTotal ?? 0, 2) }}</strong> | Ganancia libre mes: <strong>Q {{ number_format($ebitdaMes ?? 0, 2) }}</strong>.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Semáforo Cada Q 100 -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-dark">
                            <i class="fas fa-traffic-light text-warning me-2"></i>Semáforo: ¿A dónde va cada Q 100 vendidos?
                            <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Divide tus ventas en porcentaje para mostrarte cuánto se va a costo, merma, gastos fijos y cuánto queda libre para ti.">?</span>
                        </span>
                        <span class="badge bg-{{ ($semaforoQ100['utilidad_pct'] ?? 0) > 0 ? 'success' : 'danger' }}">
                            {{ ($semaforoQ100['utilidad_pct'] ?? 0) > 0 ? 'Ganancia Libre: ' . $semaforoQ100['utilidad_pct'] . '%' : 'Sin margen libre (Déficit operativo)' }}
                        </span>
                    </div>
                <div class="progress" style="height: 24px;">
                    <div class="progress-bar bg-warning text-dark fw-bold" style="width: {{ $semaforoQ100['w_costo'] ?? 0 }}%">Costo {{ $semaforoQ100['costo_pct'] ?? 0 }}%</div>
                    <div class="progress-bar bg-danger fw-bold" style="width: {{ $semaforoQ100['w_merma'] ?? 0 }}%">Merma {{ $semaforoQ100['merma_pct'] ?? 0 }}%</div>
                    <div class="progress-bar bg-secondary fw-bold" style="width: {{ $semaforoQ100['w_gasto'] ?? 0 }}%">Fijos {{ $semaforoQ100['gasto_pct'] ?? 0 }}%</div>
                    <div class="progress-bar bg-info text-dark fw-bold" style="width: {{ $semaforoQ100['w_mkt'] ?? 0 }}%">Mkt {{ $semaforoQ100['mkt_pct'] ?? 0 }}%</div>
                    <div class="progress-bar bg-success fw-bold" style="width: {{ $semaforoQ100['w_utilidad'] ?? 0 }}%">Libre {{ $semaforoQ100['utilidad_pct'] ?? 0 }}%</div>
                    @if(!empty($semaforoQ100['frase_interpretacion']))
                        <div class="mt-2 pt-2 border-top d-flex align-items-center gap-2 small">
                            <i class="fas fa-lightbulb text-warning"></i>
                            <span class="fw-semibold text-dark">{{ $semaforoQ100['frase_interpretacion'] }}</span>
                        </div>
                    @endif

                </div>

                </div>
            </div>
        </div>
        <!-- ==================== NIVEL 2: PYME (PARETO ABC, INVENTARIO ATRAPADO, MERMA Y RETENCIÓN) ==================== -->
        <div class="tab-pane fade" id="tabNivel2" role="tabpanel">
            @if(($nivelTienda ?? 1) >= 2 && auth()->user()->can('ver-salud-nivel-2'))
                @php
                    $abc      = $statsNivel2['resumenAbc'] ?? ['A' => 0, 'B' => 0, 'C' => 0];
                    $topA     = $statsNivel2['topParetoA'] ?? collect();
                    $difCaja  = $statsNivel2['diferenciasCaja'] ?? 0;
                @endphp

                <!-- Tarjetas Estadísticas Nivel 2 -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
                            <div class="card-body">
                                <span class="small fw-bold text-muted">
                                    EFECTIVO ATRAPADO (>60D)
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Dinero congelado en mercadería con más de 60 días sin venderse.">?</span>
                                </span>
                                <h3 class="fw-bold text-danger my-1">Q {{ number_format($efectivoAtrapado ?? 0, 2) }}</h3>
                                <small class="text-muted">Capital detenido en bodega.</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                            <div class="card-body">
                                <span class="small fw-bold text-muted">
                                    PARETO ABC (90 DÍAS)
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Regla 80/20: los productos Clase A son el grupo clave que genera el 80% de tu utilidad bruta.">?</span>
                                </span>
                                <h4 class="fw-bold text-primary my-1">A: {{ $abc['A'] }} | B: {{ $abc['B'] }} | C: {{ $abc['C'] }}</h4>
                                <small class="text-muted"><strong>{{ $abc['A'] }} productos</strong> generan el 80% de ganancia.</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                            <div class="card-body">
                                <span class="small fw-bold text-muted">
                                    MERMA Y VENCIMIENTOS
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Suma pérdidas por lotes vencidos/próximos a vencer y merma registrada en contabilidad.">?</span>
                                </span>
                                <h3 class="fw-bold text-warning my-1">Q {{ number_format(($mermaVencimientos ?? 0) + ($mermaContable ?? 0), 2) }}</h3>
                                <small class="text-muted">Vencimientos + merma contable.</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="card border-0 shadow-sm h-100 border-start border-4 border-dark">
                            <div class="card-body">
                                <span class="small fw-bold text-muted">
                                    FALTANTES ARQUEO CAJA
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Diferencias negativas acumuladas en cierres de caja del mes.">?</span>
                                </span>
                                <h3 class="fw-bold text-dark my-1">Q {{ number_format($difCaja, 2) }}</h3>
                                <small class="text-muted">Diferencias negativas en cierres.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tablas Pareto Clase A vs Efectivo Atrapado -->
                <div class="row g-3 mb-4">
                    <div class="col-lg-7">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-primary text-white fw-bold py-2 d-flex justify-content-between">
                                <span><i class="fas fa-star me-1"></i> Top Productos Clase A (80% de tu Ganancia)</span>
                                <span class="badge bg-light text-primary">Ritmo Diario (μ) y Días Stock</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Producto</th>
                                            <th class="text-end">Utilidad 90d</th>
                                            <th class="text-center">Aporte</th>
                                            <th class="text-end">Venta/Día</th>
                                            <th class="text-end">Días Stock</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($topA as $item)
                                            <tr>
                                                <td class="fw-bold">{{ $item->nombre }}</td>
                                                <td class="text-end text-success fw-bold">Q {{ number_format($item->utilidad, 2) }}</td>
                                                <td class="text-center"><span class="badge bg-primary">{{ $item->aporte_pct }}%</span></td>
                                                <td class="text-end">{{ $item->ritmo_diario }} u/d</td>
                                                <td class="text-end">
                                                    <span class="badge bg-{{ $item->dias_stock <= 7 ? 'danger' : ($item->dias_stock <= 15 ? 'warning text-dark' : 'success') }}">
                                                        {{ $item->dias_stock >= 900 ? 'Sin mov.' : $item->dias_stock . ' días' }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-center text-muted py-3">Sin historial de 90 días suficiente.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-danger text-white fw-bold py-2">
                                <i class="fas fa-exclamation-triangle me-1"></i> Efectivo Atrapado (>60 Días sin Venta)
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Producto</th>
                                            <th class="text-end">Stock</th>
                                            <th class="text-end">Capital</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse(($productosDormidos ?? []) as $pd)
                                            <tr>
                                                <td>{{ $pd->nombre }}</td>
                                                <td class="text-end">{{ $pd->stock }}</td>
                                                <td class="text-end fw-bold text-danger">Q {{ number_format($pd->capital_atrapado, 2) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="text-center text-muted py-3">¡Excelente! Sin inventario dormido.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Retención de Clientes (MRR, Churn, CAC) + WhatsApp Reactivación -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><span class="text-muted small fw-bold">INGRESO RECURRENTE (MRR) <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Ventas generadas por clientes habituales que ya compraban el mes pasado.">?</span></span><h3 class="fw-bold text-success my-1">Q {{ number_format($mrrEstimado ?? 0, 2) }}</h3><small class="text-muted">Clientes fieles que repitieron compra.</small></div></div></div>
                    <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><span class="text-muted small fw-bold">TASA DE ABANDONO (CHURN) <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Porcentaje de clientes del mes pasado que aún no regresan este mes.">?</span></span><h3 class="fw-bold {{ ($churnRate ?? 0) > 25 ? 'text-danger' : 'text-dark' }} my-1">{{ $churnRate ?? 0 }}%</h3><small class="text-muted">Clientes pendientes de retorno.</small></div></div></div>
                    <div class="col-md-4"><div class="card border-0 shadow-sm h-100"><div class="card-body"><span class="text-muted small fw-bold">COSTO ADQUISICIÓN CLIENTE (CAC) <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Costo promedio de publicidad o comisiones por cada cliente nuevo captado.">?</span></span><h3 class="fw-bold text-dark my-1">Q {{ number_format($cac ?? 0, 2) }}</h3><small class="text-muted">{{ $clientesNuevosMes ?? 0 }} clientes nuevos este mes.</small></div></div></div>
                </div>

                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center py-2 px-3">
                        <h6 class="mb-0 fw-bold"><i class="fab fa-whatsapp text-success me-2"></i>Clientes Habituales por Reactivar</h6>
                        <span class="badge bg-warning text-dark">Compraron el mes pasado y aún no vuelven</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead class="table-light"><tr><th>Cliente</th><th>Teléfono</th><th class="text-end">Acción</th></tr></thead>
                            <tbody>
                                @forelse(($clientesEnRiesgo ?? []) as $cli)
                                    @php $msgCliente = "Hola {$cli->nombre}, te saludamos de " . ($tienda->Nombre ?? 'nuestra tienda') . ". Estamos a tus órdenes para cualquier pedido o servicio que necesites hoy."; @endphp
                                    <tr>
                                        <td class="fw-bold">{{ $cli->nombre }}</td>
                                        <td>{{ $cli->telefono ?: 'Sin teléfono' }}</td>
                                        <td class="text-end">
                                            @can('enviar-whatsapp-salud')
                                                @if(!empty($cli->whatsapp_num))
                                                    <button type="button" class="btn btn-success btn-sm" onclick='enviarWhatsappDirecto("{{ $cli->whatsapp_num }}", @json($msgCliente))'><i class="fab fa-whatsapp me-1"></i> Enviar Automático</button>
                                                    <a href="https://wa.me{{ $cli->whatsapp_num }}?text={{ urlencode($msgCliente) }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="fas fa-external-link-alt"></i></a>
                                                @else
                                                    <span class="text-muted">Sin teléfono válido</span>
                                                @endif
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">¡Excelente! No tienes clientes habituales pendientes de retorno.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="alert alert-light border text-center py-4">
                    <i class="fas fa-lock fa-2x text-muted mb-2"></i>
                    <h6>Nivel 2 (PyME) Bloqueado</h6>
                    <p class="small text-muted mb-0">Actualiza el nivel de la tienda o solicita el permiso <code>ver-salud-nivel-2</code>.</p>
                </div>
            @endif
        </div>
        <!-- ==================== NIVEL 3: EMPRESA (PRONÓSTICOS, MARKET BASKET Y PRODUCTIVIDAD) ==================== -->
        <div class="tab-pane fade" id="tabNivel3" role="tabpanel">
            @if(($nivelTienda ?? 1) >= 3 && auth()->user()->can('ver-salud-nivel-3'))
                @php
                    $fc = $statsNivel3['forecast'] ?? ['esperado' => 0, 'pesimista' => 0, 'optimista' => 0, 'tendencia' => 0];
                    $combos = $statsNivel3['combosSugeridos'] ?? collect();
                    $prodUsers = $statsNivel3['productividadUsuarios'] ?? collect();
                @endphp

                <!-- Pronóstico Estadístico (Regresión Lineal) + Flujo 30 Días -->
                <div class="row g-3 mb-4">
                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
                                <span>
                                    <i class="fas fa-chart-line text-info me-1"></i> Pronóstico de Ventas Próximo Mes
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Usa regresión lineal sobre los últimos 6 meses de ventas reales para proyectar el cierre del siguiente mes con margen estadístico (±1σ).">?</span>
                                </span>
                                <span class="badge bg-{{ $fc['tendencia'] >= 0 ? 'success' : 'danger' }}">
                                    Tendencia: {{ $fc['tendencia'] >= 0 ? '+' : '' }}Q {{ number_format($fc['tendencia'], 2) }}/mes
                                </span>
                            </div>
                            <div class="card-body">
                                <div class="row text-center g-2">
                                    <div class="col-4">
                                        <div class="p-2 rounded bg-light border">
                                            <small class="text-muted d-block">Escenario Pesimista (-1σ)</small>
                                            <strong class="text-danger">Q {{ number_format($fc['pesimista'], 2) }}</strong>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 rounded bg-primary text-white">
                                            <small class="d-block opacity-75">Proyección Esperada</small>
                                            <strong class="fs-6">Q {{ number_format($fc['esperado'], 2) }}</strong>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="p-2 rounded bg-light border">
                                            <small class="text-muted d-block">Escenario Optimista (+1σ)</small>
                                            <strong class="text-success">Q {{ number_format($fc['optimista'], 2) }}</strong>
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2">Calculado por mínimos cuadrados ordinarios sobre los últimos 6 meses de ventas reales.</small>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-primary text-white fw-bold py-2">
                                <i class="fas fa-water me-1"></i> Flujo de Caja Proyectado a 30 Días
                                <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Suma tu efectivo actual más cuentas por cobrar y resta tus deudas a proveedores y gastos fijos del mes para anticipar liquidez.">?</span>
                            </div>
                            <ul class="list-group list-group-flush small">
                                <li class="list-group-item d-flex justify-content-between"><span>(+) Efectivo Hoy</span><strong class="text-success">Q {{ number_format($flujoProyectado['caja_hoy'] ?? 0, 2) }}</strong></li>
                                <li class="list-group-item d-flex justify-content-between"><span>(+) Cuentas por Cobrar</span><strong class="text-primary">Q {{ number_format($flujoProyectado['por_cobrar'] ?? 0, 2) }}</strong></li>
                                <li class="list-group-item d-flex justify-content-between"><span>(-) Cuentas por Pagar + Gasto Fijo</span><strong class="text-danger">- Q {{ number_format(($flujoProyectado['por_pagar'] ?? 0) + ($flujoProyectado['gasto_fijo_mes'] ?? 0), 2) }}</strong></li>
                                <li class="list-group-item d-flex justify-content-between bg-light fw-bold"><span>Liquidez Neta 30 Días</span><span class="{{ ($flujoProyectado['saldo_neto_30d'] ?? 0) >= 0 ? 'text-success' : 'text-danger' }}">Q {{ number_format($flujoProyectado['saldo_neto_30d'] ?? 0, 2) }}</span></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Market Basket (Combos POS) + Productividad por Colaborador + Horas Pico -->
                <div class="row g-3 mb-4">
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-success text-white fw-bold py-2">
                                <i class="fas fa-shopping-basket me-1"></i> Combos POS (Market Basket)
                                <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Detecta qué pares de productos o servicios se compran juntos en un mismo ticket para crear paquetes promocionales.">?</span>
                            </div>
                            <table class="table table-sm mb-0 small"><thead class="table-light"><tr><th>Productos comprados juntos</th><th class="text-end">Veces</th></tr></thead><tbody>
                                @forelse($combos as $cb)
                                    <tr><td><strong>{{ $cb->prod_a }}</strong> + {{ $cb->prod_b }}</td><td class="text-end"><span class="badge bg-success">{{ $cb->frecuencia }}</span></td></tr>
                                @empty
                                    <tr><td colspan="2" class="text-center text-muted py-3">Sin asociaciones suficientes este mes.</td></tr>
                                @endforelse
                            </tbody></table>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-info text-dark fw-bold py-2">
                                <i class="fas fa-user-tie me-1"></i> Productividad por Vendedor
                                <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Mide las Unidades por Ticket (UPT) y el Ticket Promedio logrado por cada cajero o vendedor en el mes.">?</span>
                            </div>
                            <table class="table table-sm mb-0 small"><thead class="table-light"><tr><th>Colaborador</th><th class="text-center">UPT</th><th class="text-end">Ticket Prom</th></tr></thead><tbody>
                                @forelse($prodUsers as $pu)
                                    <tr><td class="fw-bold">{{ $pu->vendedor }}</td><td class="text-center">{{ $pu->upt }} u.</td><td class="text-end fw-bold">Q {{ number_format($pu->ticket_prom, 2) }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">Sin ventas registradas.</td></tr>
                                @endforelse
                            </tbody></table>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-header bg-dark text-white fw-bold py-2">
                                <i class="fas fa-clock text-warning me-1"></i> Ranking de Horas Pico
                                <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Identifica las horas del día con mayor facturación para optimizar turnos de personal y reposición en caja.">?</span>
                            </div>
                            <table class="table table-sm mb-0 small"><thead class="table-light"><tr><th>Franja</th><th class="text-center">Tickets</th><th class="text-end">Venta</th></tr></thead><tbody>
                                @forelse(($horasPico ?? []) as $hp)
                                    <tr><td class="fw-bold">{{ str_pad($hp->hora, 2, '0', STR_PAD_LEFT) }}:00</td><td class="text-center">{{ $hp->tickets }}</td><td class="text-end fw-bold text-success">Q {{ number_format($hp->total, 2) }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-muted py-3">Sin ventas registradas.</td></tr>
                                @endforelse
                            </tbody></table>
                        </div>
                    </div>
                </div>
            @else
                <div class="alert alert-light border text-center py-4">
                    <i class="fas fa-lock fa-2x text-muted mb-2"></i>
                    <h6>Nivel 3 (Empresa) Bloqueado</h6>
                    <p class="small text-muted mb-0">Actualiza el nivel de la tienda o solicita el permiso <code>ver-salud-nivel-3</code>.</p>
                </div>
            @endif
        </div>

        <!-- ==================== NIVEL 4: CORPORATIVO (RATIOS, CCC, HOLDING Y SIMULADOR) ==================== -->
        <div class="tab-pane fade" id="tabNivel4" role="tabpanel">
            
            

            @if(($nivelTienda ?? 1) >= 4 && auth()->user()->can('ver-salud-nivel-4'))
            <a href="{{ route('salud.corporativo') }}" class="btn btn-info btn-sm fw-bold">Abrir Centro de Productividad por Centros (Técnicos / Bodegas / Tiendas)</a>
                @php
                    $c4 = $statsNivel4 ?? ['dio' => 0, 'dso' => 0, 'dpo' => 0, 'ccc' => 0, 'pruebaAcida' => 0, 'roeAnual' => 0];
                @endphp

                <!-- Ratios Financieros Corporativos -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                            <div class="card-body">
                                <span class="small fw-bold text-muted">
                                    CICLO CONVERSIÓN EFECTIVO (CCC)
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Días que tarda cada quetzal invertido en inventario en volver a entrar como efectivo cobrado en banco (DIO + Días Cobro - Días Pago). Mientras menor sea, más rápido gira el capital.">?</span>
                                </span>
                                <h3 class="fw-bold text-primary my-1">{{ $c4['ccc'] }} días</h3>
                                <small class="text-muted">DIO ({{ $c4['dio'] }}d) + Cobro ({{ $c4['dso'] }}d) - Pago ({{ $c4['dpo'] }}d).</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100 border-start border-4 border-{{ $c4['pruebaAcida'] >= 1 ? 'success' : 'warning' }}">
                            <div class="card-body">
                                <span class="small fw-bold text-muted">
                                    PRUEBA ÁCIDA (LIQUIDEZ INMEDIATA)
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Mide cuántas veces puedes pagar tus deudas a corto plazo usando solo efectivo y cuentas por cobrar, sin depender de vender inventario. Un valor ≥ 1.0x es sano.">?</span>
                                </span>
                                <h3 class="fw-bold text-dark my-1">{{ $c4['pruebaAcida'] }}x</h3>
                                <small class="text-muted">Capacidad de cubrir pasivos sin vender inventario (Ideal ≥ 1.0x).</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm h-100 border-start border-4 border-info">
                            <div class="card-body">
                                <span class="small fw-bold text-muted">
                                    RETORNO SOBRE PATRIMONIO (ROE ANUAL)
                                    <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Rentabilidad anualizada que genera el negocio sobre el capital aportado por los socios.">?</span>
                                </span>
                                <h3 class="fw-bold text-info my-1">{{ $c4['roeAnual'] }}%</h3>
                                <small class="text-muted">Rentabilidad anualizada sobre el capital invertido.</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Simulador Ejecutivo Multivariable ("War Gaming Gerencial") -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-primary text-white fw-bold py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span>
                            <i class="fas fa-sliders-h me-1"></i> Simulador Ejecutivo de Escenarios ("¿Qué pasa si...?")
                            <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Combina 6 palancas reales (precios, volumen, proveedores, merma, gastos fijos y liquidación de inventario) para evaluar el impacto financiero antes de tomar decisiones.">?</span>
                        </span>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-light btn-sm fw-bold py-0 px-2" onclick="aplicarPresetSimulador(0, 0, 0, 0, 0, 0)">
                                <i class="fas fa-undo me-1"></i>Real Hoy
                            </button>
                            <button type="button" class="btn btn-success btn-sm fw-bold py-0 px-2" onclick="aplicarPresetSimulador(5, 50, -10, -80, -15, 50)">
                                <i class="fas fa-life-ring me-1"></i>Plan Rescate
                            </button>
                            <button type="button" class="btn btn-info btn-sm fw-bold py-0 px-2 text-dark" onclick="aplicarPresetSimulador(0, 150, -5, 0, 10, 0)">
                                <i class="fas fa-rocket me-1"></i>Expansión
                            </button>
                            <button type="button" class="btn btn-warning btn-sm fw-bold py-0 px-2 text-dark" onclick="aplicarPresetSimulador(0, -15, 15, 20, 10, 0)">
                                <i class="fas fa-bolt me-1"></i>Crisis / Inflación
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <!-- Columna 1: Palancas Comerciales -->
                            <div class="col-lg-4">
                                <h6 class="text-uppercase small fw-bold text-primary border-bottom pb-1 mb-2">1. Palancas Comerciales</h6>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between small fw-bold">
                                        <span>Ajuste de Precios:</span>
                                        <span id="lblSimPrecio" class="text-primary">0%</span>
                                    </div>
                                    <input type="range" class="form-range" id="simPrecio" min="-30" max="50" value="0" oninput="recalcularSimulador()">
                                    <small class="text-muted d-block" style="font-size:0.7rem;">Sube o baja margen directo sin alterar costos.</small>
                                </div>

                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small fw-bold">
                                        <span>Volumen de Ventas / Clientes:</span>
                                        <span id="lblSimVolumen" class="text-primary">0%</span>
                                    </div>
                                    <input type="range" class="form-range" id="simVolumen" min="-50" max="300" step="5" value="0" oninput="recalcularSimulador()">
                                    <small class="text-muted d-block" style="font-size:0.7rem;">Escala ventas y costo variable proporcionalmente.</small>
                                </div>
                            </div>

                            <!-- Columna 2: Palancas de Costos y Liquidez -->
                            <div class="col-lg-4">
                                <h6 class="text-uppercase small fw-bold text-danger border-bottom pb-1 mb-2">2. Costos, Merma y Caja</h6>
                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small fw-bold">
                                        <span>Costo Proveedores / Insumos:</span>
                                        <span id="lblSimCosto" class="text-danger">0%</span>
                                    </div>
                                    <input type="range" class="form-range" id="simCosto" min="-30" max="30" value="0" oninput="recalcularSimulador()">
                                </div>

                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small fw-bold">
                                        <span>Reducción / Aumento Merma:</span>
                                        <span id="lblSimMerma" class="text-danger">0%</span>
                                    </div>
                                    <input type="range" class="form-range" id="simMerma" min="-100" max="50" step="5" value="0" oninput="recalcularSimulador()">
                                </div>

                                <div class="mb-2">
                                    <div class="d-flex justify-content-between small fw-bold">
                                        <span>Variación Gastos Fijos:</span>
                                        <span id="lblSimGasto" class="text-danger">0%</span>
                                    </div>
                                    <input type="range" class="form-range" id="simGasto" min="-40" max="40" value="0" oninput="recalcularSimulador()">
                                </div>

                                <div class="mb-0">
                                    <div class="d-flex justify-content-between small fw-bold">
                                        <span>Liquidar Efectivo Atrapado:</span>
                                        <span id="lblSimLiqInv" class="text-success">0%</span>
                                    </div>
                                    <input type="range" class="form-range" id="simLiqInv" min="0" max="100" step="5" value="0" oninput="recalcularSimulador()">
                                </div>
                            </div>

                            <!-- Columna 3: Tablero de Resultados Simulados -->
                            <div class="col-lg-4">
                                <div class="p-3 rounded bg-light border h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <span class="badge bg-dark mb-2">RESULTADO PROYECTADO DEL ESCENARIO</span>
                                        <div class="mb-2">
                                            <small class="text-muted d-block">Nuevo EBITDA (Utilidad Operativa Mes)</small>
                                            <h3 id="resSimEbitda" class="fw-bold mb-0">Q {{ number_format($ebitdaMes ?? 0, 2) }}</h3>
                                            <small id="resSimDelta" class="text-muted">Sin cambios respecto a hoy</small>
                                        </div>

                                        <hr class="my-2">

                                        <div class="row g-2 small">
                                            <div class="col-6">
                                                <span class="text-muted d-block">Nuevas Ventas Mes:</span>
                                                <strong id="resSimVentas">Q {{ number_format($ventasTotMes ?? 0, 2) }}</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block">Nuevo Equilibrio:</span>
                                                <strong id="resSimEq">Q {{ number_format($puntoEquilibrio ?? 0, 2) }}</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block">Nueva Caja Líquida:</span>
                                                <strong id="resSimCaja" class="text-primary">Q {{ number_format($saldoLiquido ?? 0, 2) }}</strong>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-muted d-block">Nuevo Oxígeno Caja:</span>
                                                <strong id="resSimRunway">{{ $runwayMeses ?? 0 }} meses ({{ $runwayDias ?? 0 }}d)</strong>
                                            </div>
                                        </div>
                                    </div>

                                    <div id="resSimVeredicto" class="alert alert-secondary py-1 px-2 mt-2 mb-0 small fw-bold text-center">
                                        Mueve los controles o elige un escenario rápido arriba.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


                <!-- Simulador Interactivo "¿Qué pasa si...?" -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-primary text-white fw-bold py-2">
                        <i class="fas fa-sliders-h me-1"></i> Simulador Ejecutivo de Sensibilidad ("¿Qué pasa si...?")
                        <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Mueve los controles para simular en tiempo real cómo impactaría en tu utilidad y oxígeno en caja un ajuste de precios o reducción de gastos.">?</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Ajuste en Precios / Ventas: <span id="lblSimVentas" class="text-primary">0%</span></label>
                                <input type="range" class="form-range" id="simVentas" min="-20" max="30" value="0" oninput="recalcularSimulador()">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Variación Gasto Fijo: <span id="lblSimGasto" class="text-danger">0%</span></label>
                                <input type="range" class="form-range" id="simGasto" min="-20" max="30" value="0" oninput="recalcularSimulador()">
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="p-3 rounded bg-light border">
                                    <small class="text-muted d-block">Nuevo EBITDA Simulado del Mes</small>
                                    <h3 id="resSimEbitda" class="fw-bold mb-1">Q {{ number_format($ebitdaMes ?? 0, 2) }}</h3>
                                    <small class="text-muted">Nuevo Oxígeno Caja: <strong id="resSimRunway">{{ $runwayMeses ?? 0 }} meses</strong></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="alert alert-light border text-center py-4">
                    <i class="fas fa-lock fa-2x text-muted mb-2"></i>
                    <h6>Nivel 4 (Corporativo) Bloqueado</h6>
                    <p class="small text-muted mb-0">Actualiza el nivel de la tienda o solicita el permiso <code>ver-salud-nivel-4</code>.</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cloudflare.com" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script src="{{ asset('js/datatables-simple-demo.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).map(el => new bootstrap.Tooltip(el));
});

function enviarWhatsappDirecto(telefono, mensaje) {
    Swal.fire({
        title: '¿Enviar mensaje por WhatsApp?',
        text: 'Se enviará automáticamente al número: ' + telefono,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        confirmButtonText: 'Sí, enviar ahora',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({ title: 'Enviando WhatsApp...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
            fetch("{{ route('salud.whatsapp.cliente') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ telefono: telefono, mensaje: mensaje })
            })
            .then(r => r.json())
            .then(res => Swal.fire(res.status === 'success' ? '¡Enviado!' : 'Aviso', res.message, res.status === 'success' ? 'success' : 'warning'))
            .catch(() => Swal.fire('Error', 'No se pudo conectar con el servidor de WhatsApp.', 'error'));
        }
    });
}

function recalcularSimulador() {
    const baseVentas = {{ floatval($ventasTotMes ?? 0) }};
    const baseGasto  = {{ floatval($gastoFijoBase ?? 0) }};
    const baseCaja   = {{ floatval($saldoLiquido ?? 0) }};
    const baseEbitda = {{ floatval($ebitdaMes ?? 0) }};

    const pctV = parseFloat(document.getElementById('simVentas').value || 0);
    const pctG = parseFloat(document.getElementById('simGasto').value || 0);

    document.getElementById('lblSimVentas').innerText = (pctV >= 0 ? '+' : '') + pctV + '%';
    document.getElementById('lblSimGasto').innerText  = (pctG >= 0 ? '+' : '') + pctG + '%';

    const deltaVentas = baseVentas * (pctV / 100);
    const deltaGasto  = baseGasto * (pctG / 100);
    const nuevoEbitda = baseEbitda + deltaVentas - deltaGasto;
    const nuevoGasto  = Math.max(1, baseGasto + deltaGasto);
    const nuevoRunway = (baseCaja / nuevoGasto).toFixed(2);

    const elEbitda = document.getElementById('resSimEbitda');
    elEbitda.innerText = 'Q ' + nuevoEbitda.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    elEbitda.className = 'fw-bold mb-1 ' + (nuevoEbitda >= 0 ? 'text-success' : 'text-danger');
    document.getElementById('resSimRunway').innerText = nuevoRunway + ' meses';
}
function aplicarPresetSimulador(precio, volumen, costo, merma, gasto, liqInv) {
    document.getElementById('simPrecio').value  = precio;
    document.getElementById('simVolumen').value = volumen;
    document.getElementById('simCosto').value   = costo;
    document.getElementById('simMerma').value   = merma;
    document.getElementById('simGasto').value   = gasto;
    document.getElementById('simLiqInv').value  = liqInv;
    recalcularSimulador();
}

function recalcularSimulador() {
    const baseVentas   = {{ floatval($ventasTotMes ?? 0) }};
    const baseCostoVar = {{ floatval($cvReal ?? 0) }};
    const baseMerma    = {{ floatval($mermaContable ?? 0) }};
    const baseGasto    = {{ floatval($gastoFijoBase ?? 0) }};
    const baseCaja     = {{ floatval($saldoLiquido ?? 0) }};
    const baseEbitda   = {{ floatval($ebitdaMes ?? 0) }};
    const baseInvAtrap = {{ floatval($efectivoAtrapado ?? 0) }};

    const pctPrecio  = parseFloat(document.getElementById('simPrecio').value || 0);
    const pctVolumen = parseFloat(document.getElementById('simVolumen').value || 0);
    const pctCosto   = parseFloat(document.getElementById('simCosto').value || 0);
    const pctMerma   = parseFloat(document.getElementById('simMerma').value || 0);
    const pctGasto   = parseFloat(document.getElementById('simGasto').value || 0);
    const pctLiqInv  = parseFloat(document.getElementById('simLiqInv').value || 0);

    const fmtPct = (v) => (v > 0 ? '+' : '') + v + '%';
    document.getElementById('lblSimPrecio').innerText  = fmtPct(pctPrecio);
    document.getElementById('lblSimVolumen').innerText = fmtPct(pctVolumen);
    document.getElementById('lblSimCosto').innerText   = fmtPct(pctCosto);
    document.getElementById('lblSimMerma').innerText   = fmtPct(pctMerma);
    document.getElementById('lblSimGasto').innerText   = fmtPct(pctGasto);
    document.getElementById('lblSimLiqInv').innerText  = fmtPct(pctLiqInv);

    // 1. Nuevas ventas (afectadas por volumen Y ajuste de precio)
    const nuevasVentas = baseVentas * (1 + pctVolumen / 100) * (1 + pctPrecio / 100);

    // 2. Nuevos costos variables (escalan con volumen y variación de proveedor)
    const nuevoCostoVar = baseCostoVar * (1 + pctVolumen / 100) * (1 + pctCosto / 100);

    // 3. Nueva merma y nuevo gasto fijo
    const nuevaMerma = Math.max(0, baseMerma * (1 + pctMerma / 100));
    const nuevoGasto = Math.max(1, baseGasto * (1 + pctGasto / 100));

    // 4. Nuevo EBITDA
    const nuevoEbitda = nuevasVentas - nuevoCostoVar - nuevaMerma - nuevoGasto;
    const deltaEbitda = nuevoEbitda - baseEbitda;

    // 5. Nuevo Punto de Equilibrio según el nuevo margen de contribución
    const nuevoMcPct = nuevasVentas > 0 && nuevasVentas > nuevoCostoVar
        ? (nuevasVentas - nuevoCostoVar) / nuevasVentas
        : 0.2671;
    const nuevoEquilibrio = nuevoGasto / Math.max(0.05, nuevoMcPct);

    // 6. Nueva Caja Líquida (sumando inventario dormido liquidado + mejora en flujo del mes)
    const cajaLiberadaInv = baseInvAtrap * (pctLiqInv / 100);
    const nuevaCaja = baseCaja + cajaLiberadaInv + Math.max(0, deltaEbitda);
    const nuevoRunwayMeses = (nuevaCaja / nuevoGasto).toFixed(2);
    const nuevoRunwayDias  = Math.round((nuevaCaja / nuevoGasto) * 30);

    const fmtQ = (n) => 'Q ' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const elEbitda = document.getElementById('resSimEbitda');
    elEbitda.innerText = fmtQ(nuevoEbitda);
    elEbitda.className = 'fw-bold mb-0 ' + (nuevoEbitda >= 0 ? 'text-success' : 'text-danger');

    const elDelta = document.getElementById('resSimDelta');
    elDelta.innerText = (deltaEbitda >= 0 ? 'Mejora: +' : 'Impacto: ') + fmtQ(deltaEbitda) + ' vs. hoy';
    elDelta.className = 'small fw-bold ' + (deltaEbitda >= 0 ? 'text-success' : 'text-danger');

    document.getElementById('resSimVentas').innerText = fmtQ(nuevasVentas);
    document.getElementById('resSimEq').innerText     = fmtQ(nuevoEquilibrio);
    document.getElementById('resSimCaja').innerText   = fmtQ(nuevaCaja);
    document.getElementById('resSimRunway').innerText = nuevoRunwayMeses + ' meses (' + nuevoRunwayDias + 'd)';

    const elVeredicto = document.getElementById('resSimVeredicto');
    if (nuevoEbitda > 0 && nuevasVentas >= nuevoEquilibrio) {
        elVeredicto.className = 'alert alert-success py-1 px-2 mt-2 mb-0 small fw-bold text-center';
        elVeredicto.innerText = '¡Escenario Rentable! Superas el equilibrio y generas utilidad libre.';
    } else if (deltaEbitda > 0) {
        elVeredicto.className = 'alert alert-warning py-1 px-2 mt-2 mb-0 small fw-bold text-center';
        elVeredicto.innerText = 'Vas en buena dirección, pero aún falta volumen o recorte para salir tablas.';
    } else {
        elVeredicto.className = 'alert alert-danger py-1 px-2 mt-2 mb-0 small fw-bold text-center';
        elVeredicto.innerText = 'Alerta: Este escenario aumenta la pérdida o reduce tu liquidez.';
    }
}

</script>
@endpush
