@extends('layouts.app')

@section('title', 'Resumen Gerencial de Conciliación')

@section('content')
<div class="container-fluid px-4">
    <!-- ENCABEZADO -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-balance-scale text-primary me-2"></i>Resumen Gerencial: Esperado vs. Pagado
            </h3>
            <small class="text-muted">
                Cruce de <strong>Expediente Técnico</strong> (8 dígitos) contra <strong>Pago Técnico</strong> (Intención y Esperado) e <strong>Importado</strong> (Pagado a la empresa)
            </small>
        </div>

        <div class="d-flex gap-2">
            <button type="button" class="btn btn-success btn-sm fw-bold shadow-sm" onclick="exportarResumenCSV()">
                <i class="fas fa-file-excel me-1"></i> Exportar Resumen CSV
            </button>
            <a href="{{ route('conciliacion.index') }}" class="btn btn-outline-secondary btn-sm fw-bold">
                <i class="fas fa-arrow-left me-1"></i> Volver a Conciliación
            </a>
        </div>
    </div>

    <!-- BARRA DUAL DE FILTROS: POR TÉCNICO + RANGO DE FECHAS O POR ARCHIVO CSV -->
    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <form method="GET" action="{{ route('conciliacion.resumen') }}" class="d-flex flex-wrap align-items-end gap-2">
                        <div class="flex-grow-1">
                            <label class="form-label small fw-bold text-secondary mb-1">Técnico:</label>
                            <select name="tecnico_id" class="form-select form-select-sm fw-bold">
                                <option value="">Todos los Técnicos</option>
                                @foreach(($tecnicosLista ?? []) as $tec)
                                    <option value="{{ $tec->id }}" {{ ($tecnicoId ?? '') == $tec->id ? 'selected' : '' }}>
                                        {{ $tec->codigo ? $tec->codigo . ' - ' : '' }}{{ $tec->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label small fw-bold text-secondary mb-1">Desde (Instalación):</label>
                            <input type="date" name="fecha_inicio" value="{{ $fechaInicio }}" class="form-control form-control-sm fw-bold" required>
                        </div>
                        <div>
                            <label class="form-label small fw-bold text-secondary mb-1">Hasta:</label>
                            <input type="date" name="fecha_fin" value="{{ $fechaFin }}" class="form-control form-control-sm fw-bold" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm fw-bold">
                            <i class="fas fa-filter me-1"></i> Consultar
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <form method="POST" action="{{ route('conciliacion.resumen') }}" enctype="multipart/form-data" class="d-flex flex-wrap align-items-end gap-2">
                        @csrf
                        <div class="flex-grow-1">
                            <label class="form-label small fw-bold text-secondary mb-1">O filtrar por CSV de Órdenes (8 dígitos):</label>
                            <input type="file" name="csv_ordenes_resumen" accept=".csv,.txt" class="form-control form-control-sm" required>
                        </div>
                        <button type="submit" class="btn btn-dark btn-sm fw-bold">
                            <i class="fas fa-file-csv me-1"></i> Analizar CSV
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ETIQUETA DEL MODO ACTIVO -->
    <div class="mb-3">
        @if($modoFiltro === 'csv')
            <span class="badge bg-dark px-3 py-2">
                <i class="fas fa-filter me-1"></i> Mostrando cruce de {{ count($listaOrdenes) }} órdenes cargadas desde archivo CSV
            </span>
        @else
            <span class="badge bg-primary px-3 py-2">
                <i class="fas fa-calendar me-1"></i> Instalaciones del {{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }} ({{ $totales['ordenes'] }} órdenes)
            </span>
        @endif
    </div>

    <!-- 5 TARJETAS COMPARATIVAS -->
    <div class="row g-3 mb-4">
        <div class="col-xl col-md-4">
            <div class="card border-0 shadow-sm border-start border-4 border-secondary h-100">
                <div class="card-body">
                    <span class="small fw-bold text-muted text-uppercase">1. Intención Técnico</span>
                    <h4 class="fw-bold text-dark my-1">Q {{ number_format($totales['cobro_tecnico'] ?? 0, 2) }}</h4>
                    <small class="text-muted">Tarifa técnico (COSTOPAGO).</small>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4">
            <div class="card border-0 shadow-sm border-start border-4 border-primary h-100">
                <div class="card-body">
                    <span class="small fw-bold text-muted text-uppercase">2. Esperado Cobrar</span>
                    <h4 class="fw-bold text-primary my-1">Q {{ number_format($totales['esperado'] ?? 0, 2) }}</h4>
                    <small class="text-muted">Tarifa catálogo (MAMO).</small>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-4">
            @php $margenEmp = $totales['margen_empresa'] ?? 0; @endphp
            <div class="card border-0 shadow-sm border-start border-4 border-info h-100">
                <div class="card-body">
                    <span class="small fw-bold text-muted text-uppercase">3. Dif. Cobrar - Técnico</span>
                    <h4 class="fw-bold {{ $margenEmp >= 0 ? 'text-info' : 'text-danger' }} my-1">
                        {{ $margenEmp >= 0 ? '+' : '-' }}Q {{ number_format(abs($margenEmp), 2) }}
                    </h4>
                    <small class="text-muted">Margen bruto empresa.</small>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-6">
            <div class="card border-0 shadow-sm border-start border-4 border-success h-100">
                <div class="card-body">
                    <span class="small fw-bold text-muted text-uppercase">4. Pagado Empresa (CSV)</span>
                    <h4 class="fw-bold text-success my-1">Q {{ number_format($totales['pagado'] ?? 0, 2) }}</h4>
                    <small class="text-muted">Liquidado en archivo importado.</small>
                </div>
            </div>
        </div>

        <div class="col-xl col-md-6">
            @php $dif = $totales['diferencia'] ?? 0; @endphp
            <div class="card border-0 shadow-sm border-start border-4 border-{{ abs($dif) < 0.01 ? 'success' : ($dif > 0 ? 'info' : 'danger') }} h-100">
                <div class="card-body">
                    <span class="small fw-bold text-muted text-uppercase">5. Dif. Pagado - Esperado</span>
                    <h4 class="fw-bold {{ abs($dif) < 0.01 ? 'text-success' : ($dif > 0 ? 'text-info' : 'text-danger') }} my-1">
                        {{ $dif > 0 ? '+' : ($dif < 0 ? '-' : '') }}Q {{ number_format(abs($dif), 2) }}
                    </h4>
                    <small class="text-muted">
                        {{ abs($dif) < 0.01 ? '¡Cuadre exacto!' : ($dif < 0 ? 'Pendiente / Diferencia en contra.' : 'Excedente a favor.') }}
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- TABLA DETALLADA POR ORDEN (12 COLUMNAS) -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center py-2 px-3 gap-2">
            <span class="fw-bold"><i class="fas fa-list-ol me-1"></i> Detalle por Orden (8 Dígitos)</span>
            <input type="text" id="buscadorResumen" class="form-control form-control-sm w-auto" placeholder="Filtrar orden, cliente o técnico...">
        </div>
        <div class="table-responsive">
            <table id="tablaResumenGerencial" class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Orden (8 Dígitos)</th>
                        <th>Cliente</th>
                        <th>Técnico</th>
                        <th>Tecnología</th>
                        <th>Fecha Inst.</th>
                        <th class="text-center">Cant. PT</th>
                        <th class="text-center">Cant. Imp.</th>
                        <th class="text-end">Intención Técnico</th>
                        <th class="text-end">Esperado Cobrar</th>
                        <th class="text-end">Dif. (Cobrar - Técnico)</th>
                        <th class="text-end">Pagado Empresa</th>
                        <th class="text-end">Dif. (Pagado - Esperado)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($detalleOrdenes as $row)
                        @php $mTec = $row->Margen_Tecnico_Empresa ?? 0; @endphp
                        <tr>
                            <td class="fw-bold text-primary">{{ $row->Orden }}</td>
                            <td>{{ $row->Cliente ?: '—' }}</td>
                            <td class="fw-semibold">{{ $row->Tecnico ?: '—' }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $row->Tecnologia ?: 'N/A' }}</span></td>
                            <td>{{ $row->Fecha_Instalacion ? \Carbon\Carbon::parse($row->Fecha_Instalacion)->format('d/m/Y') : '—' }}</td>
                            <td class="text-center">{{ number_format($row->Cant_PT, 2) }}</td>
                            <td class="text-center">{{ number_format($row->Cant_OT, 2) }}</td>
                            <td class="text-end text-secondary fw-semibold">Q {{ number_format($row->Cobro_Tecnico ?? 0, 2) }}</td>
                            <td class="text-end fw-bold text-primary">Q {{ number_format($row->Esperado_Cobrar, 2) }}</td>
                            <td class="text-end fw-bold {{ $mTec >= 0 ? 'text-info' : 'text-danger' }}">
                                {{ $mTec >= 0 ? '+' : '-' }}Q {{ number_format(abs($mTec), 2) }}
                            </td>
                            <td class="text-end fw-bold text-success">Q {{ number_format($row->Pagado_Empresa, 2) }}</td>
                            <td class="text-end fw-bold {{ abs($row->Diferencia) < 0.01 ? 'text-success' : ($row->Diferencia > 0 ? 'text-info' : 'text-danger') }}">
                                {{ $row->Diferencia > 0 ? '+' : ($row->Diferencia < 0 ? '-' : '') }}Q {{ number_format(abs($row->Diferencia), 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-4">
                                No se encontraron órdenes con Pago Técnico registrado para el filtro seleccionado.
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
    function exportarResumenCSV() {
        const tabla = document.getElementById('tablaResumenGerencial');
        const filas = Array.from(tabla.querySelectorAll('tr')).filter(tr => tr.style.display !== 'none');
        const lineas = filas.map(tr => {
            const celdas = Array.from(tr.querySelectorAll('th, td'));
            return celdas.map(td => '"' + td.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"').join(';');
        });

        const bom = '\uFEFF';
        const blob = new Blob([bom + lineas.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
        const enlace = document.createElement('a');
        enlace.href = URL.createObjectURL(blob);
        enlace.download = 'Resumen_Gerencial_Conciliacion_' + new Date().toISOString().slice(0, 10) + '.csv';
        enlace.click();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const buscador = document.getElementById('buscadorResumen');
        const filas = document.querySelectorAll('#tablaResumenGerencial tbody tr');

        if (buscador) {
            buscador.addEventListener('keyup', function () {
                const texto = this.value.toLowerCase().trim();
                filas.forEach(fila => {
                    if (fila.children.length <= 1) return;
                    fila.style.display = fila.innerText.toLowerCase().includes(texto) ? '' : 'none';
                });
            });
        }
    });
</script>
@endpush
