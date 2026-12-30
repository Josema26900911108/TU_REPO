@extends('layouts.app')

@section('title', 'Productividad por Organización y Centros')

@push('css')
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
    <!-- ENCABEZADO Y FILTROS -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-network-wired text-primary me-2"></i>Productividad por Organización y Centros
            </h3>
            <small class="text-muted">
                Desempeño financiero y técnico consolidado de <strong>{{ $tienda->Nombre ?? 'la Organización' }}</strong> (Técnicos, Bodegas y Tiendas)
            </small>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('reportes.salud_negocio') }}" class="btn btn-outline-secondary btn-sm fw-bold">
                <i class="fas fa-arrow-left me-1"></i> Volver a Salud del Negocio
            </a>

            <form method="GET" action="{{ route('salud.corporativo') }}" class="d-flex flex-wrap gap-1 bg-white p-1 rounded border">
                <select name="centro_id" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                    <option value="">Todos los Centros ({{ ($todosCentros ?? collect())->count() }})</option>
                    @foreach(($todosCentros ?? []) as $c)
                        <option value="{{ $c->id }}" {{ ($filtroCentroId ?? '') == $c->id ? 'selected' : '' }}>
                            {{ $c->codigo ? $c->codigo . ' - ' : '' }}{{ $c->nombre }}
                        </option>
                    @endforeach
                </select>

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

    <!-- TARJETAS CONSOLIDADAS DE LA ORGANIZACIÓN -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-primary">
                <div class="card-body">
                    <span class="small fw-bold text-muted">
                        INGRESOS GENERADOS
                        <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Suma total facturada y contabilizada entre todos los centros seleccionados de la organización en el periodo.">?</span>
                    </span>
                    <h3 class="fw-bold text-primary my-1">Q {{ number_format($totales['ingresos'] ?? 0, 2) }}</h3>
                    <small class="text-muted">Facturación acumulada de centros.</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-warning">
                <div class="card-body">
                    <span class="small fw-bold text-muted">
                        COSTOS Y GASTOS OPERATIVOS
                        <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Incluye mano de obra técnica, materiales, costo variable y gastos fijos asignados a cada centro.">?</span>
                    </span>
                    <h3 class="fw-bold text-dark my-1">Q {{ number_format($totales['costos'] ?? 0, 2) }}</h3>
                    <small class="text-muted">Mano de obra, insumos y operación.</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-danger">
                <div class="card-body">
                    <span class="small fw-bold text-muted">
                        MERMA Y DESPERDICIO
                        <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Pérdidas por materiales dañados, vencimientos o diferencias detectadas por centro.">?</span>
                    </span>
                    <h3 class="fw-bold text-danger my-1">Q {{ number_format($totales['merma'] ?? 0, 2) }}</h3>
                    <small class="text-muted">Impacto directo en margen neto.</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            @php $margenGlobal = $totales['margen'] ?? 0; @endphp
            <div class="card border-0 shadow-sm h-100 border-start border-4 border-{{ $margenGlobal >= 0 ? 'success' : 'danger' }}">
                <div class="card-body">
                    <span class="small fw-bold text-muted">
                        CONTRIBUCIÓN NETA TOTAL
                        <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Ganancia operativa real (Ingresos menos Costos, Gastos y Merma) generada por los centros de la organización.">?</span>
                    </span>
                    <h3 class="fw-bold {{ $margenGlobal >= 0 ? 'text-success' : 'text-danger' }} my-1">
                        Q {{ number_format($margenGlobal, 2) }}
                    </h3>
                    <small class="text-muted">Resultado consolidado del periodo.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- TABLA DETALLADA DE PRODUCTIVIDAD POR CENTRO (TÉCNICO / BODEGA / TIENDA) -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center py-2 px-3 gap-2">
            <h6 class="mb-0 fw-bold">
                <i class="fas fa-chart-bar text-info me-2"></i>Ranking de Rendimiento por Centro Operativo y Técnico
                <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Compara cada Técnico, Bodega o Sucursal. El índice Z-Score mide cuántas desviaciones estándar está cada centro por encima (+) o por debajo (-) del promedio del grupo.">?</span>
            </h6>
            <span class="badge bg-info text-dark">{{ ($centros ?? collect())->count() }} centros evaluados</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Código</th>
                        <th>Centro (Técnico / Bodega / Unidad)</th>
                        <th class="text-center">Tipo</th>
                        <th class="text-center">Operaciones</th>
                        <th class="text-end">Ingresos</th>
                        <th class="text-end">Costo Directo / M.O.</th>
                        <th class="text-end">Gasto + Merma</th>
                        <th class="text-end">Contribución Neta</th>
                        <th class="text-center">Eficiencia</th>
                        <th class="text-center">
                            Benchmarking (Z-Score)
                            <span class="kpi-help-badge ms-1" data-bs-toggle="tooltip" title="Z > +0.5: Rendimiento sobresaliente frente al promedio. Z < -0.5: Centro con baja rentabilidad o sobrecosto respecto al grupo.">?</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse(($centros ?? []) as $c)
                        @php
                            $badgeTipo = match($c->tipo) {
                                'Técnico' => 'bg-primary',
                                'Bodega'  => 'bg-warning text-dark',
                                default   => 'bg-secondary',
                            };
                        @endphp
                        <tr>
                            <td class="fw-bold text-muted">{{ $c->codigo ?: '—' }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $c->nombre }}</div>
                                <small class="text-muted">{{ $c->tienda_nombre }}</small>
                            </td>
                            <td class="text-center"><span class="badge {{ $badgeTipo }}">{{ $c->tipo }}</span></td>
                            <td class="text-center"><span class="badge bg-light text-dark border">{{ $c->operaciones }}</span></td>
                            <td class="text-end fw-bold">Q {{ number_format($c->ingresos, 2) }}</td>
                            <td class="text-end text-muted">Q {{ number_format($c->costo_directo, 2) }}</td>
                            <td class="text-end text-danger">Q {{ number_format($c->gasto_fijo + $c->merma, 2) }}</td>
                            <td class="text-end fw-bold {{ $c->margen_neto >= 0 ? 'text-success' : 'text-danger' }}">
                                Q {{ number_format($c->margen_neto, 2) }}
                            </td>
                            <td class="text-center">
                                <span class="badge bg-{{ $c->eficiencia_pct >= 25 ? 'success' : ($c->eficiencia_pct > 0 ? 'info text-dark' : 'danger') }}">
                                    {{ $c->eficiencia_pct }}%
                                </span>
                            </td>
                            <td class="text-center">
                                @if($c->z_score >= 0.5)
                                    <span class="badge bg-success"><i class="fas fa-arrow-up me-1"></i>+{{ $c->z_score }}σ (Top)</span>
                                @elseif($c->z_score <= -0.5)
                                    <span class="badge bg-danger"><i class="fas fa-arrow-down me-1"></i>{{ $c->z_score }}σ (Alerta)</span>
                                @else
                                    <span class="badge bg-light text-dark border">{{ $c->z_score }}σ (Normal)</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                No se encontraron centros activos con movimientos en este periodo.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).map(el => new bootstrap.Tooltip(el));
});
</script>
@endpush
