@extends('layouts.app')

@section('title', 'Producción General de Técnicos')

@section('content')
<div class="container-fluid px-4">
    <!-- ENCABEZADO Y FILTROS -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-hard-hat text-primary me-2"></i>Producción y Rendimiento de Técnicos
            </h3>
            <small class="text-muted">Control operativo de órdenes ejecutadas, mano de obra y materiales por técnico y centro</small>
        </div>

        <form method="GET" action="{{ route('tecnicos.produccion.general') }}" class="d-flex flex-wrap gap-2 bg-white p-2 rounded border shadow-sm">
<select name="estatus" class="form-select form-select-sm fw-bold">
    <option value="">Todas las Órdenes</option>
    <option value="cerradas" {{ ($estatusFiltro ?? '') === 'cerradas' ? 'selected' : '' }}>Solo Finalizadas / Liquidadas</option>
    <option value="pendientes" {{ ($estatusFiltro ?? '') === 'pendientes' ? 'selected' : '' }}>Solo Pendientes / En Proceso</option>
</select>


            <select name="tecnico_id" class="form-select form-select-sm fw-bold">
                <option value="">Todos los Técnicos</option>
                @foreach($tecnicosLista as $tec)
                    <option value="{{ $tec->tecnico_id }}" {{ $tecnicoId == $tec->tecnico_id ? 'selected' : '' }}>{{ $tec->nombre }}</option>
                @endforeach
            </select>


            <input type="date" name="fecha_inicio" value="{{ $fechaInicio }}" class="form-control form-control-sm">
            <input type="date" name="fecha_fin" value="{{ $fechaFin }}" class="form-control form-control-sm">

            <button type="submit" class="btn btn-primary btn-sm fw-bold">
                <i class="fas fa-filter me-1"></i> Filtrar
            </button>
        </form>
    </div>

    <!-- TARJETAS KPI -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
                <div class="card-body">
                    <span class="small fw-bold text-muted">ÓRDENES TRABAJADAS</span>
                    <h2 class="fw-bold text-primary my-1">{{ number_format($totales['ordenes']) }}</h2>
                    <small class="text-muted">Expedientes atendidos en el periodo.</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
                <div class="card-body">
                    <span class="small fw-bold text-muted">ÓRDENES FINALIZADAS</span>
                    <h2 class="fw-bold text-success my-1">{{ number_format($totales['cerradas']) }}</h2>
                    <small class="text-muted">
                        Tasa cierre: {{ $totales['ordenes'] > 0 ? round(($totales['cerradas'] / $totales['ordenes']) * 100, 1) : 0 }}%
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
                <div class="card-body">
                    <span class="small fw-bold text-muted">TÉCNICOS ACTIVOS</span>
                    <h2 class="fw-bold text-dark my-1">{{ $totales['tecnicos'] }}</h2>
                    <small class="text-muted">Promedio: {{ $totales['tecnicos'] > 0 ? round($totales['ordenes'] / $totales['tecnicos'], 1) : 0 }} órdenes/técnico.</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm border-start border-4 border-warning h-100">
                <div class="card-body">
                    <span class="small fw-bold text-muted">PRODUCCIÓN MANO DE OBRA</span>
                    <h2 class="fw-bold text-dark my-1">Q {{ number_format($totales['mano_obra'], 2) }}</h2>
                    <small class="text-muted">Valor acumulado en trabajos reportados.</small>
                </div>
            </div>
        </div>
    </div>

    <!-- RANKING DE PRODUCCIÓN POR TÉCNICO -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
            <span><i class="fas fa-trophy text-warning me-2"></i>Ranking de Producción por Técnico</span>
            <span class="badge bg-primary">{{ $produccionTecnicos->count() }} técnicos con actividad</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Técnico</th>
                        <th>Centro</th>
                        <th class="text-center">Órdenes</th>
                        <th class="text-center">Cerradas</th>
                        <th class="text-center">Efectividad</th>
                        <th class="text-center">Ítems / Orden</th>
                        <th class="text-end">Mano de Obra</th>
                        <th class="text-end">Detalle</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($produccionTecnicos as $tec)
                        <tr>
                            <td class="fw-bold text-dark">{{ $tec->tecnico_nombre }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $tec->centro_asignado ?: 'Sin centro' }}</span></td>
                            <td class="text-center fw-bold">{{ $tec->total_ordenes }}</td>
                            <td class="text-center text-success fw-bold">{{ $tec->ordenes_cerradas }}</td>
                            <td class="text-center" style="width: 140px;">
                                <div class="d-flex align-items-center gap-1">
                                    <div class="progress flex-grow-1" style="height: 6px;">
                                        <div class="progress-bar bg-{{ $tec->eficiencia_cierre >= 80 ? 'success' : 'warning' }}" style="width: {{ $tec->eficiencia_cierre }}%"></div>
                                    </div>
                                    <span class="fw-bold">{{ $tec->eficiencia_cierre }}%</span>
                                </div>
                            </td>
                            <td class="text-center">{{ $tec->promedio_items }}</td>
                            <td class="text-end fw-bold text-primary">Q {{ number_format($tec->monto_mano_obra, 2) }}</td>
                            <td class="text-end">
                                <a href="{{ route('tecnico.produccion', $tec->user_id) }}" class="btn btn-outline-primary btn-sm" title="Ver producción individual">
                                    <i class="fas fa-eye me-1"></i> Ver Órdenes
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No hay registros de producción en el rango de fechas seleccionado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- BITÁCORA DE ÓRDENES RECIENTES -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold py-2 border-bottom">
            <i class="fas fa-clipboard-list text-secondary me-1"></i> Últimas Órdenes Operadas en el Periodo
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Orden</th>
                        <th>Cliente</th>
                        <th>Técnico</th>
                        <th>Centro</th>
                        <th class="text-center">Materiales/M.O.</th>
                        <th class="text-center">Estatus</th>
                        <th class="text-end">Última Actividad</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ultimasOrdenes as $ord)
                        <tr>
                            <td class="fw-bold text-primary">{{ $ord->Orden }}</td>
                            <td>{{ $ord->NOMBRECLIENTE }}</td>
                            <td>{{ $ord->tecnico }}</td>
                            <td>{{ $ord->centro ?: '—' }}</td>
                            <td class="text-center"><span class="badge bg-secondary">{{ $ord->materiales_usados }}</span></td>
                            <td class="text-center"><span class="badge bg-info text-dark">{{ $ord->estatus }}</span></td>
                            <td class="text-end text-muted">{{ \Carbon\Carbon::parse($ord->ultima_actividad)->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">Sin órdenes recientes en este periodo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
