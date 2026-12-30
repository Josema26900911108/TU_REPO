@extends('layouts.app')

@section('title','Desgloce Pagos a Técnicos')

@push('css-datatable')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
    .datatable-sorter {
        background: transparent !important;
        border: none !important;
        font-weight: bold !important;
        color: inherit !important;
        padding: 0 !important;
        width: 100%;
        text-align: left;
    }
    #datatablesSimple td:last-child .btn {
        min-width: 32px;
        padding: 0.25rem 0.5rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
</style>
@endpush


@section('content')

@include('layouts.partials.alert')
@if(session('notificacion_extraccion'))
    <div class="alert alert-light border shadow-sm rounded-3 mb-4 p-3 animate__animated animate__fadeIn">
        <div class="d-flex align-items-center mb-2">
            <i class="fas fa-clipboard-check text-dark fs-16 me-2"></i>
            <h6 class="mb-0 fw-bold text-dark fs-14">Resultado de la Última Extracción Masiva</h6>
        </div>
        <ul class="list-group list-group-flush fs-12 ps-0 mb-0">
            <!-- Estado de Pago Técnico -->
            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-1.5 border-0">
                <span><i class="fas fa-file-invoice-dollar me-2 text-secondary"></i>Resumen Órdenes:</span>
                <span class="badge {{ Str::contains(session('notificacion_extraccion.pago'), 'OK') ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }} rounded-pill px-2.5">
                    {{ session('notificacion_extraccion.pago') }}
                </span>
            </li>
            <!-- Estado de Movimientos -->
            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-1.5 border-0">
                <span><i class="fas fa-boxes me-2 text-secondary"></i>Historial de Materiales:</span>
                <span class="badge {{ Str::contains(session('notificacion_extraccion.materiales'), 'OK') ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }} rounded-pill px-2.5">
                    {{ session('notificacion_extraccion.materiales') }}
                </span>
            </li>
            <!-- Estado de Fotografías -->
            <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-1.5 border-0">
                <span><i class="fas fa-images me-2 text-secondary"></i>Evidencias Fotográficas:</span>
                <span class="badge {{ Str::contains(session('notificacion_extraccion.fotos'), 'OK') ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' }} rounded-pill px-2.5">
                    {{ session('notificacion_extraccion.fotos') }}
                </span>
            </li>
        </ul>
    </div>
@endif

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Desgloce Pagos a Técnicos</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Desgloce Pagos a Técnicos</li>
    </ol>

@can('crear-materialmanoobra')
    <div class="card shadow-sm border rounded-3 mb-4">
        <div class="card-header bg-light py-2 px-3 border-bottom">
            <h6 class="card-title mb-0 text-primary fw-bold">
                <i class="fa fa-file-excel-o me-2"></i> Importar Formato de Pagos
            </h6>
        </div>
        
        <div class="card-body p-3">
            <form action="{{ route('pagotecnico.importar') }}" method="POST" enctype="multipart/form-data" class="row align-items-center g-3 mb-3">
                @csrf
                <div class="col-auto d-flex align-items-center gap-2">
                    <button type="submit" class="btn btn-success px-4">
                        <i class="fa fa-check me-1"></i> Subir
                    </button>
                    
                    <label for="archivo" class="btn btn-primary custom-upload-btn mb-0">
                        <i class="fa fa-upload"></i> Seleccionar Archivo
                    </label>
                    <input type="file" id="archivo" name="archivo" class="custom-file-input d-none" onchange="mostrarNombre(this)">
                </div>
                <div class="col">
                    <span id="nombre-archivo" class="text-muted small">Ningún archivo seleccionado</span>
                </div>
            </form>

            <hr class="text-muted my-2">

            <div class="row align-items-center">
                <div class="col-auto">
                    <a href="{{ route('pagotecnico.formato-pago') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fa fa-download me-1"></i> Descargar Formato de Pagos
                    </a>
                </div>
            </div>
        </div>
    </div>
@endcan

@can('modificar-materialmanoobra')
    <div class="card shadow-sm border rounded-3 mb-4">
        <div class="card-header bg-light py-2 px-3 border-bottom">
            <h6 class="card-title mb-0 text-primary fw-bold">
                <i class="fa fa-file-excel-o me-2"></i> Editar Formato de Pagos
            </h6>
        </div>
        
        <div class="card-body p-3">
            <form action="{{ route('pagotecnico.editar-masivo') }}" method="POST" enctype="multipart/form-data" class="row align-items-center g-3 mb-3">
                @csrf
                <div class="col-auto d-flex align-items-center gap-2">
                    <button type="submit" class="btn btn-success px-4">
                        <i class="fa fa-check me-1"></i> Subir
                    </button>
                    
                    <label for="archivo_edicion" class="btn btn-primary custom-upload-btn mb-0">
                        <i class="fa fa-upload"></i> Seleccionar Archivo
                    </label>
                    <input type="file" id="archivo_edicion" name="archivo" class="custom-file-input d-none" onchange="mostrarNombreEdicion(this)">
                </div>
                <div class="col">
                    <span id="nombre-archivo-edicion" class="text-muted small">Ningún archivo seleccionado</span>
                </div>
            </form>

            <hr class="text-muted my-2">

            <div class="row align-items-center">
                <div class="col-auto">
                    <a href="{{ route('pagotecnico.nuevo_formato_descarga') }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fa fa-download me-1"></i> Descargar Formato de Modificación
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
    function mostrarNombreEdicion(input) {
        var nombre = input.files[0] ? input.files[0].name : "Ningún archivo seleccionado";
        document.getElementById('nombre-archivo-edicion').innerText = nombre;
    }
    </script>
@endcan

    <!-- ========================================== -->
    <!-- COMPONENTE DE FILTROS DINÁMICOS -->
    <!-- ========================================== -->
    <div class="card mb-4 bg-light">
        <div class="card-body">
            <form method="GET" action="{{ url()->current() }}" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Orden / Expediente</label>
                    <input type="text" name="orden" class="form-control" placeholder="Ej: ORD-1234" value="{{ request('orden') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Técnico</label>
                    <select name="tecnico_id" class="form-select">
                        <option value="">-- Todos los Técnicos --</option>
                        @foreach($tecnicos as $tec)
                            <option value="{{ $tec->id }}" {{ request('tecnico_id') == $tec->id ? 'selected' : '' }}>
                                {{ $tec->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Estatus de Pago</label>
                    <select name="Status" class="form-select">
                        <option value="">-- Todos los Estatus de Pago --</option>
                        <option value="C" {{ request('Status') == 'C' ? 'selected' : '' }}>
                            Pagado / Contable (C)
                        </option>
                        <option value="S" {{ request('Status') == 'S' ? 'selected' : '' }}>
                            Pendiente (S)
                        </option>
                        <option value="B" {{ request('Status') == 'B' ? 'selected' : '' }}>
                            Pago Anulado/No pagado (B)
                        </option>
                    </select>
                </div>                
                <div class="col-md-2">
                    <label class="form-label fw-bold">Fecha Inicio</label>
                    <input type="date" name="fecha_inicio" class="form-control" value="{{ request('fecha_inicio') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Fecha Fin</label>
                    <input type="date" name="fecha_fin" class="form-control" value="{{ request('fecha_fin') }}">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Filtrar</button>
                    <a href="{{ url()->current() }}" class="btn btn-secondary"><i class="fas fa-undo"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-end gap-2 mb-4">
        <button type="button" class="btn btn-success btn-sm px-3 shadow-sm" onclick="exportarExcel()">
            <i class="fas fa-file-excel me-1.5"></i> Exportar a Excel
        </button>
        <button type="button" class="btn btn-info btn-sm px-3 text-white shadow-sm" onclick="exportarFotos()">
            <i class="fas fa-file-archive me-1.5"></i> Exportar Fotos (ZIP)
        </button>
        <button type="button" class="btn btn-dark btn-sm px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalExtraccionMasiva">
            <i class="fas fa-file-archive me-1.5"></i> Exportar Expedientes Masivos (ZIP)
        </button>
        <button type="button" class="btn btn-dark btn-sm px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalMemoriaFotografica">
            <i class="fas fa-file-archive me-1.5"></i> Memoria Fotográfica (ZIP)
        </button>
        <button type="button" class="btn btn-primary btn-sm px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalLiquidacionFirmas">
            <i class="fas fa-file-signature me-1.5"></i> Exportar Liquidaciones Firmadas (ZIP)
        </button>
    </div>

<!-- Ventana Modal para el Reporte de Firmas Digitales -->
<div class="modal fade" id="modalLiquidacionFirmas" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark fs-14">
                    <i class="fas fa-pen-fancy text-primary me-2"></i> Reporte de Liquidaciones con Firmas
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="btn-cerrar-modal"></button>
            </div>
            
            <form action="{{ route('reportes.exportarFirmas') }}" method="POST" enctype="multipart/form-data" id="form-liquidacion-firmas">
                @csrf
                <div class="modal-body p-4 fs-13">
                    <div id="alerta-informativa" class="alert alert-primary border-0 shadow-sm mb-3 fs-12" style="background-color: #e3f2fd; color: #0d47a1;">
                        <i class="fas fa-info-circle me-1"></i> Suba el archivo Excel con el listado de órdenes en la <b>primera columna (Columna A)</b>. El sistema procesará las firmas en segundo plano.
                    </div>
                    
                    <div class="mb-3" id="contenedor-input">
                        <label class="form-label fw-semibold text-dark">Seleccionar Excel de Órdenes (.xlsx, .xls, .csv)</label>
                        <input type="file" name="excel_ordenes" id="input-excel-ordenes" class="form-control form-control-sm" accept=".xlsx, .xls, .csv" required>
                    </div>

                    <div id="contenedor-progreso" class="mt-4 p-3 bg-light rounded border d-none">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="fs-12 fw-bold text-primary" id="texto-progreso">
                                <i class="fas fa-cogs fa-spin me-1"></i> Iniciando proceso...
                            </span>
                            <span class="fs-12 fw-bold text-primary" id="porcentaje-progreso">0%</span>
                        </div>
                        <div class="progress" style="height: 12px; border-radius: 10px;">
                            <div id="barra-progreso" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 0%; border-radius: 10px;"></div>
                        </div>
                        <div class="text-muted fs-11 mt-2 text-center">
                            No cierre esta ventana. La descarga comenzará automáticamente.
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer bg-light border-0 py-2">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal" id="btn-cancelar-firmas">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3" id="btn-submit-firmas">
                        <i class="fas fa-spinner fa-spin me-1 d-none" id="loader-firmas"></i> Generar Hojas Firmadas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalExtraccionMasiva" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark fs-14">
                    <i class="fas fa-boxes text-dark me-2"></i> Extracción Cruzada de Información
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('pagotecnico.extraccion-masiva') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4 fs-13">
                    <div class="alert alert-info border-0 shadow-sm mb-3 fs-12">
                        <i class="fas fa-info-circle me-1"></i> Suba un archivo Excel que contenga una columna llamada <b>"orden"</b> o <b>"Orden"</b> con el listado que desea procesar.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Seleccionar Excel de Órdenes (.csv)</label>
                        <input type="file" name="excel_ordenes" class="form-control form-control-sm" accept=".csv" required>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-2">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark btn-sm px-3">
                        <i class="fas fa-cog fa-spin me-1 d-none" id="loader-zip"></i> Procesar y Descargar ZIP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalMemoriaFotografica" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark fs-14">
                    <i class="fas fa-boxes text-dark me-2"></i> Memoria Fotográfica
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('pagotecnico.memoria-fotografica') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4 fs-13">
                    <div class="alert alert-info border-0 shadow-sm mb-3 fs-12">
                        <i class="fas fa-info-circle me-1"></i> Suba un archivo Excel que contenga una columna llamada <b>"orden"</b> o <b>"Orden"</b> con el listado que desea procesar.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Seleccionar Excel de Órdenes (.csv)</label>
                        <input type="file" name="excel_ordenes" class="form-control form-control-sm" accept=".csv" required>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-2">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark btn-sm px-3">
                        <i class="fas fa-cog fa-spin me-1 d-none" id="loader-zip"></i> Procesar y Descargar ZIP
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    <!-- ========================================== -->
    <!-- TARJETA DE BALANCE ALGEBRAICO TOTAL -->
    <!-- ========================================== -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-white" style="background: linear-gradient(135deg, #212529 0%, #343a40 100%);">
            <div class="card-body">
                <h6 class="text-white-50 text-uppercase fw-bold fs-11 mb-1">Balance General</h6>
                <h4 class="fw-bold mb-0">Q{{ number_format($totalBalance, 2) }}</h4>
                <small class="text-white-50 fs-11">Total neto filtrado</small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-white bg-success" style="background: linear-gradient(135deg, #198754 0%, #146c43 100%);">
            <div class="card-body">
                <h6 class="text-white-50 text-uppercase fw-bold fs-11 mb-1">Estatus S (Pendiente)</h6>
                <h4 class="fw-bold mb-0">Q{{ number_format($balanceS, 2) }}</h4>
                <small class="text-white-50 fs-11">Monto acumulado</small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-white bg-warning" style="background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%);">
            <div class="card-body">
                <h6 class="text-dark-50 text-uppercase fw-bold fs-11 mb-1 text-dark">Estatus C (Liquidado)</h6>
                <h4 class="fw-bold mb-0 text-dark">Q{{ number_format($balanceC, 2) }}</h4>
                <small class="text-dark-50 fs-11 text-dark">Monto acumulado</small>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-white bg-danger" style="background: linear-gradient(135deg, #dc3545 0%, #b21f2d 100%);">
            <div class="card-body">
                <h6 class="text-white-50 text-uppercase fw-bold fs-11 mb-1">Estatus B (No Pagado)</h6>
                <h4 class="fw-bold mb-0">Q{{ number_format($balanceB, 2) }}</h4>
                <small class="text-white-50 fs-11">Monto acumulado</small>
            </div>
        </div>
    </div>
</div>

    <!-- ========================================== -->
    <!-- MÓDULO DE LIQUIDACIÓN Y PAGO CONTABLE A TÉCNICOS -->
    <!-- ========================================== -->
    <div class="card shadow-sm border-0 rounded-3 mb-4">
        <div class="card-header bg-dark text-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3">
            <h6 class="mb-0 fw-bold">
                <i class="fas fa-file-invoice-dollar me-2"></i> Liquidaciones y Pagos Contables a Técnicos
            </h6>
            @can('operar-liquidacion')
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-light btn-sm" onclick="descargarFormatoLiquidacion()">
                        <i class="fas fa-download me-1"></i> Descargar Formato Liquidación
                    </button>
                    <button type="button" class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalProcesarLiquidacionExcel">
                        <i class="fas fa-upload me-1"></i> Procesar Excel de Liquidación (S &rarr; C)
                    </button>
                </div>
            @endcan
        </div>

        <div class="card-body p-3">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Técnico</th>
                            <th class="text-end">Haberes (H)</th>
                            <th class="text-end">Descuentos (D)</th>
                            <th class="text-end">Neto a Pagar</th>
                            <th class="text-center">Estatus</th>
                            <th>Folio Contable</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($liquidaciones ?? [] as $liq)
                            <tr>
                                <td class="fw-bold">{{ $liq->codigo_liquidacion }}</td>
                                <td>{{ $liq->tecnico_nombre }} <small class="text-muted">({{ $liq->tecnico_codigo }})</small></td>
                                <td class="text-end text-success">Q{{ number_format($liq->total_haberes, 2) }}</td>
                                <td class="text-end text-danger">-Q{{ number_format($liq->total_descuentos, 2) }}</td>
                                <td class="text-end fw-bold">Q{{ number_format($liq->total_neto, 2) }}</td>
                                <td class="text-center">
                                    @if($liq->estatus === 'PE')
                                        <span class="badge bg-warning text-dark">Pendiente Firma Técnico</span>
                                    @elseif($liq->estatus === 'AP')
                                        <span class="badge bg-info text-dark">Aceptado (Listo Contabilizar)</span>
                                    @elseif($liq->estatus === 'PG')
                                        <span class="badge bg-success">Pagado y Contabilizado</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $liq->estatus }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($liq->fkFolio)
                                        <span class="badge bg-dark">#{{ $liq->fkFolio }}</span>
                                    @else
                                        <span class="text-muted small">Sin contabilizar</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($liq->estatus === 'AP')
                                        @can('contabilizar-liquidacion')
                                            <button type="button" class="btn btn-primary btn-sm" onclick="abrirModalContabilizar({{ $liq->id }}, '{{ $liq->codigo_liquidacion }}', {{ $liq->total_haberes }}, {{ $liq->total_descuentos }}, {{ $liq->total_neto }})">
                                                <i class="fas fa-calculator me-1"></i> Generar Pago y Contabilizar
                                            </button>
                                        @endcan
                                    @endif
                                    <a href="{{ route('pagotecnico.pdf', $liq->id) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                                        <i class="fas fa-file-pdf me-1"></i> PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">Aún no se han generado liquidaciones desde Excel.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal 1: Subir CSV/Excel exportado para generar liquidaciones -->
    <div class="modal fade" id="modalProcesarLiquidacionExcel" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h6 class="modal-title fw-bold"><i class="fas fa-file-excel me-2"></i> Procesar Liquidación desde Excel</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formProcesarLiquidacionExcel" action="{{ route('pagotecnico.procesar.excel') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-info small mb-3">
                            El sistema leerá el archivo exportado (o plantilla), <b>ignorará registros B y C</b>, procesará únicamente los <b>S</b> (sumando <b>H</b> y restando <b>D</b>), y dejará en cero el contador pendiente del técnico para que revise y firme.
                            <div class="mt-2">
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="descargarFormatoLiquidacion()">
                                    <i class="fas fa-file-csv me-1"></i> Descargar Plantilla de Ejemplo (.CSV)
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Archivo CSV / Excel (.csv, .xlsx, .xls)</label>
                            <input type="file" name="archivo_liquidacion" class="form-control" accept=".csv,.txt,.xlsx,.xls" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-bold">Observaciones (Opcional)</label>
                            <input type="text" name="observaciones" class="form-control" placeholder="Ej: Liquidación 1ra quincena">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success btn-sm">Procesar y Enviar a Técnico</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal 2: Contabilizar Liquidación Aceptada por el Técnico (Motor A / M / F) -->
    <div class="modal fade" id="modalContabilizarPago" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white">
                    <h6 class="modal-title fw-bold"><i class="fas fa-book me-2"></i> Contabilizar Pago a Técnico</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formContabilizarPago">
                    @csrf
                    <input type="hidden" id="contabilizar_liq_id">
                    <input type="hidden" id="contabilizar_haberes_raw" value="0">
                    <input type="hidden" id="contabilizar_descuentos_raw" value="0">
                    <input type="hidden" id="contabilizar_neto_raw" value="0">

                    <div class="modal-body bg-light">
                        <div class="row g-2 mb-3">
                            <div class="col-md-4">
                                <div class="p-2 bg-white border rounded text-center">
                                    <small class="text-muted d-block">Liquidación</small>
                                    <strong id="contabilizar_liq_codigo" class="text-dark"></strong>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-2 bg-white border rounded text-center">
                                    <small class="text-muted d-block">Haberes / Descuentos</small>
                                    <span class="text-success fw-bold" id="contabilizar_liq_haberes"></span> /
                                    <span class="text-danger fw-bold" id="contabilizar_liq_descuentos"></span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-2 bg-white border rounded text-center">
                                    <small class="text-muted d-block">Neto a Pagar</small>
                                    <strong class="text-primary fs-6" id="contabilizar_liq_monto"></strong>
                                </div>
                            </div>
                        </div>

                        @if(isset($turnoActivo) && $turnoActivo)
                            <input type="hidden" name="idArqueoCaja" value="{{ $turnoActivo->idArqueoCaja }}">
                            <div class="alert alert-success py-1 px-2 small mb-3">
                                <i class="fas fa-cash-register me-1"></i> Turno de Caja Activo detectado: <strong>#{{ $turnoActivo->idArqueoCaja }}</strong> (habilitado para pagos en efectivo OG).
                            </div>
                        @else
                            <div class="alert alert-secondary py-1 px-2 small mb-3">
                                <i class="fas fa-info-circle me-1"></i> Sin turno de caja abierto (use comprobante de Transferencia Bancaria o Provisión).
                            </div>
                        @endif

                        <!-- BLOQUE CONTABLE A / M / F -->
                        <div class="p-3 bg-white border rounded">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="fw-bold text-dark mb-0">📑 Asiento Contable (Partida Doble)</h6>
                                <div>
                                    <label class="me-2 small"><input type="radio" name="TipoFolio" value="A" checked class="radio-pago-folio"> Automático (A)</label>
                                    <label class="me-2 small"><input type="radio" name="TipoFolio" value="M" class="radio-pago-folio"> Manual (M)</label>
                                    <label class="small"><input type="radio" name="TipoFolio" value="F" class="radio-pago-folio"> Folio Libre (F)</label>
                                </div>
                            </div>

                            <div id="boxCompPago" class="mb-2">
                                <select name="comprobante_id" id="contabilizar_comprobante" class="form-select">
                                    <option value="">-- Seleccione Comprobante Contable (Tienda) --</option>
                                    @foreach($comprobantes ?? [] as $comp)
                                        <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div id="boxLibrePago" class="mb-2"></div>

                            <div class="table-responsive">
                                <table class="table table-sm table-bordered mb-0">
                                    <thead class="table-primary">
                                        <tr>
                                            <th>Cuenta Contable</th>
                                            <th style="width:130px;">Monto</th>
                                            <th style="width:85px;">Lado</th>
                                            <th style="width:145px;">Arqueo</th>
                                            <th style="width:40px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyPagoContable"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-white d-flex justify-content-between align-items-center">
                        <small id="alertaFondosPago" class="text-danger fw-bold d-none">
                            <i class="fas fa-exclamation-triangle me-1"></i> Fondos insuficientes en la cuenta de salida.
                        </small>
                        <div class="ms-auto">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" id="btnSubmitContabilizarPago" class="btn btn-primary btn-sm fw-bold">Generar Póliza y Pagar</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TABLA PRINCIPAL DE REGISTROS E HISTÓRICOS (LIMPIA SIN MODALES ADENTRO) -->
    <!-- ========================================== -->
    <div class="card shadow-sm border-0 rounded-3">
        <div class="card-header bg-light fw-bold">
            <i class="fas fa-table me-1"></i>
            Tabla Desglose Pagos a Técnicos (Histórico General)
        </div>
        <div class="card-body">
            <table id="datatablesSimple" class="table table-striped fs-6">
                <thead>
                    <tr>
                        <th>ID Pago</th>
                        <th>Orden / Expediente</th>
                        <th>SKU</th>
                        <th>Descripción Item</th>
                        <th>Cantidad</th>
                        <th>Costo Pago (Q)</th>
                        <th>Estatus Pago</th>
                        <th>Naturaleza</th>                        
                        <th>Observaciones</th>
                        @can('vertienda-producto')
                        <th>Tienda</th>
                        @endcan
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($pagostecnico as $item)
                    <tr>
                        <td>{{ $item->id }}</td>
                        <td>{{ $item->Orden }}</td>
                        <td>{{ $item->SKU }}</td>
                        <td>{{ $item->Descripcion }}</td>
                        <td>{{ $item->Cantidad }}</td>
                        <td>{{ number_format($item->COSTOPAGO, 2) }}</td>
                        <td>
                            @if($item->Status === 'S')
                                <span class="badge bg-success">S (Pendiente)</span>
                            @elseif($item->Status === 'C')
                                <span class="badge bg-warning text-dark">C (Pagado)</span>
                            @elseif($item->Status === 'B')
                                <span class="badge bg-danger">B (No Pagado)</span>
                            @else
                                <span class="badge bg-secondary">{{ $item->Status }}</span>
                            @endif
                        </td>
                        <td>
                            @if(strtoupper(trim($item->Naturaleza)) === 'D')
                                <span class="text-danger fw-bold"><i class="fas fa-arrow-down"></i> D (Resta)</span>
                            @elseif(strtoupper(trim($item->Naturaleza)) === 'H')
                                <span class="text-success fw-bold"><i class="fas fa-arrow-up"></i> H (Suma)</span>
                            @else
                                {{ $item->Naturaleza }}
                            @endif
                        </td>
                        <td>{{ $item->OBS }}</td>
                        @can('vertienda-producto')
                        <td>
                            @if($item->fkTienda && $item->tienda)
                                {{ $item->tienda->Nombre }}
                            @else
                                Sin tienda asignada
                            @endif
                        </td>
                        @endcan
                        <td>
                            <div class="d-flex justify-content-around">
                                <div>
                                    <button title="Opciones" class="btn btn-datatable btn-icon btn-transparent-dark me-2" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fas fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu text-bg-light" style="font-size: small;">
                                        @can('ver-producto')
                                        <li>
                                            <a class="dropdown-item" role="button" data-bs-toggle="modal" data-bs-target="#verModal-{{ $item->id }}">Ver Detalles</a>
                                        </li>
                                        @endcan
                                    </ul>
                                </div>
                                <div><div class="vr"></div></div>
                                <div>
                                    @can('eliminar-materialmanoobra')
                                    <button title="Eliminar" data-bs-toggle="modal" data-bs-target="#confirmModal-{{ $item->id }}" class="btn btn-datatable btn-icon btn-transparent-dark">
                                        <i class="far fa-trash-can"></i>
                                    </button>
                                    @endcan
                                </div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODALES DE DETALLES FUERA DE LA TABLA -->
    @foreach ($pagostecnico as $item)
    <div class="modal fade" id="verModal-{{ $item->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5">Detalles del Registro de Pago</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><span class="fw-bolder">ID Transacción: </span>{{ $item->id }}</p>
                    <p><span class="fw-bolder">Orden / Expediente: </span>{{ $item->Orden }}</p>
                    <p><span class="fw-bolder">SKU del Item: </span>{{ $item->SKU }}</p>
                    <p><span class="fw-bolder">Descripción: </span>{{ $item->Descripcion }}</p>
                    <p><span class="fw-bolder">Cantidad Otorgada: </span>{{ $item->Cantidad }}</p>
                    <p><span class="fw-bolder">Monto Total Liquidado: </span>Q {{ number_format($item->COSTOPAGO, 2) }}</p>
                    <p><span class="fw-bolder">Estado de Nómina: </span>{{ $item->Status }}</p>
                    <p><span class="fw-bolder">Naturaleza: </span>{{ $item->Naturaleza }}</p>
                    <p><span class="fw-bolder">Liquidación Asociada: </span>{{ $item->fkLiquidacion ? '#' . $item->fkLiquidacion : 'Sin liquidar' }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    @endforeach

</div>
@endsection

@push('js')
<script src="{{ asset('js/simple-datatables.js') }}"></script>
<script src="{{ asset('js/datatables-simple-demo.js') }}"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
<script src="{{ asset('js/bootstrap-treeview.js') }}"></script>
<script>
  function mostrarNombre(input) {
    const nombre = input.files.length > 0 ? input.files[0].name : "Ningún archivo seleccionado";
    document.getElementById('nombre-archivo').textContent = nombre;
  }

  function descargarFormatoLiquidacion() {
    window.location.href = "{{ route('pagotecnico.formato.liquidacion') }}";
  }

function exportarExcel() {
    Swal.fire({
        title: '¿Deseas exportar el desglose de pagos a Excel?',
        text: "Se generará un archivo CSV/Excel con los filtros aplicados actualmente en pantalla.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, exportar',
        cancelButtonText: 'No, cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            let orden       = document.querySelector("input[name='orden']")?.value || '';
            let tecnicoId   = document.querySelector("select[name='tecnico_id']")?.value || '';
            let fechaInicio = document.querySelector("input[name='fecha_inicio']")?.value || '';
            let fechaFin    = document.querySelector("input[name='fecha_fin']")?.value || '';
            let status      = document.querySelector("select[name='Status']")?.value || '';

            let params = {};
            if (orden.trim() !== '') params.orden = orden.trim();
            if (tecnicoId.trim() !== '') params.tecnico_id = tecnicoId;
            if (fechaInicio.trim() !== '') params.fecha_inicio = fechaInicio;
            if (fechaFin.trim() !== '') params.fecha_fin = fechaFin;
            if (status.trim() !== '') params.Status = status;

            let queryParams = new URLSearchParams(params);
            let urlBase = "{{ route('pagotecnico.exportar') }}";

            Swal.fire({
                title: 'Generando archivo...',
                text: 'Tu descarga iniciará en unos momentos.',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
            });

            window.location.href = urlBase + '?' + queryParams.toString();
        }
    });
}

document.addEventListener('submit', function(e) {
    // 1. Procesar Excel de Liquidación (S -> C)
    if (e.target && e.target.id === 'formProcesarLiquidacionExcel') {
        e.preventDefault();
        let formData = new FormData(e.target);

        Swal.fire({
            title: 'Procesando archivo...',
            text: 'Validando registros en estatus S...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        fetch(e.target.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(async response => {
            let data = await response.json().catch(() => null);
            if (!response.ok) {
                let msg = (data && data.message) ? data.message : 'Error HTTP ' + response.status;
                throw new Error(msg);
            }
            return data;
        })
        .then(res => {
            if (res && res.status === 'success') {
                Swal.fire('¡Listo!', res.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Atención', (res && res.message) ? res.message : 'No se pudo procesar el archivo.', 'warning');
            }
        })
        .catch(err => {
            Swal.fire('Error al procesar', err.message, 'error');
        });
    }

    // 2. Contabilizar Pago en Folio/DetalleFolio
    if (e.target && e.target.id === 'formContabilizarPago') {
        e.preventDefault();
        let id = document.getElementById('contabilizar_liq_id').value;
        let formData = new FormData(e.target);
        let urlContabilizar = "{{ route('pagotecnico.contabilizar', ['id' => ':id']) }}".replace(':id', id);

        Swal.fire({
            title: 'Generando póliza contable...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        fetch(urlContabilizar, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(async response => {
            let data = await response.json().catch(() => null);
            if (!response.ok) {
                let msg = (data && data.message) ? data.message : 'Error HTTP ' + response.status;
                throw new Error(msg);
            }
            return data;
        })
        .then(res => {
            if (res && res.status === 'success') {
                Swal.fire('¡Contabilizado!', res.message, 'success').then(() => {
                    if (res.pdf_url) window.open(res.pdf_url, '_blank');
                    location.reload();
                });
            } else {
                Swal.fire('Error', (res && res.message) ? res.message : 'No se pudo contabilizar.', 'error');
            }
        })
        .catch(err => {
            Swal.fire('Error al contabilizar', err.message, 'error');
        });
    }
});

function exportarFotos() {
    Swal.fire({
        title: '¿Deseas exportar las fotografías?',
        text: "Se descargará un archivo comprimido (.ZIP) con las evidencias fotográficas de los expedientes filtrados actualmente.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0d6efd',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, descargar ZIP',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            let orden       = document.querySelector("input[name='orden']").value;
            let tecnicoId   = document.querySelector("select[name='tecnico_id']").value;
            let fechaInicio = document.querySelector("input[name='fecha_inicio']").value;
            let fechaFin    = document.querySelector("input[name='fecha_fin']").value;

            let queryParams = new URLSearchParams({
                orden: orden,
                tecnico_id: tecnicoId,
                fecha_inicio: fechaInicio,
                fecha_fin: fechaFin
            });

            let urlBase = "{{ route('pagostecnico.exportarfotos') }}";

            Swal.fire({
                title: 'Comprimiendo imágenes...',
                text: 'Esto puede demorar unos segundos dependiendo del volumen de fotos. No cierres la ventana.',
                icon: 'info',
                timer: 4000,
                showConfirmButton: false,
                allowOutsideClick: false
            });

            window.location.href = urlBase + '?' + queryParams.toString();
        }
    });
}
</script> 
<script>
(function() {
    'use strict';
    
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciarFormulario);
    } else {
        iniciarFormulario();
    }

    function iniciarFormulario() {
        var formFirmas = document.getElementById('form-liquidacion-firmas');
        if (!formFirmas) return;

        formFirmas.addEventListener('submit', function(e) {
            e.preventDefault();
            
            var btnSubmit = document.getElementById('btn-submit-firmas');
            var btnCancelar = document.getElementById('btn-cancelar-firmas');
            var btnCerrarModal = document.getElementById('btn-cerrar-modal');
            var loader = document.getElementById('loader-firmas');
            var inputExcel = document.getElementById('input-excel-ordenes');
            var alertaInformativa = document.getElementById('alerta-informativa');
            var contenedorInput = document.getElementById('contenedor-input');
            var contenedorProgreso = document.getElementById('contenedor-progreso');
            var barraProgreso = document.getElementById('barra-progreso');
            var textoProgreso = document.getElementById('texto-progreso');
            var porcentajeProgreso = document.getElementById('porcentaje-progreso');

            if (!inputExcel.files.length) {
                if (typeof Swal !== 'undefined') Swal.fire('Atención', 'Por favor, selecciona un archivo Excel.', 'warning');
                return;
            }

            var formData = new FormData(this);
            var token = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').getAttribute('content') : '';

            btnSubmit.disabled = true;
            btnCancelar.disabled = true;
            btnCerrarModal.style.display = 'none';
            inputExcel.disabled = true;
            loader.classList.remove('d-none');
            btnSubmit.innerHTML = 'Subiendo...';
            alertaInformativa.classList.add('d-none');
            contenedorInput.classList.add('d-none');
            contenedorProgreso.classList.remove('d-none');
            textoProgreso.innerText = 'Subiendo archivo al servidor...';

            function restaurarBoton() {
                btnSubmit.disabled = false;
                btnCancelar.disabled = false;
                btnCerrarModal.style.display = 'block';
                inputExcel.disabled = false;
                inputExcel.value = '';
                loader.classList.add('d-none');
                btnSubmit.innerHTML = 'Generar Hojas Firmadas';
                alertaInformativa.classList.remove('d-none');
                contenedorInput.classList.remove('d-none');
                contenedorProgreso.classList.add('d-none');
                setTimeout(function() {
                    barraProgreso.style.width = '0%';
                    porcentajeProgreso.innerText = '0%';
                    textoProgreso.innerText = 'Iniciando proceso...';
                }, 500);
            }

            fetch(this.action, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token }
            })
            .then(function(response) {
                if (!response.ok) {
                    return response.text().then(function(text) {
                        throw new Error('Error ' + response.status + ': ' + text);
                    });
                }
                return response.json();
            })
            .then(function(data) {
                if (!data.ok) throw new Error(data.mensaje || 'Error al procesar');
                
                btnSubmit.innerHTML = 'Procesando...';
                textoProgreso.innerText = 'Procesando firmas y PDF...';
                
                var progresoActual = 0;
                var intervaloBarra = setInterval(function() {
                    if (progresoActual < 50) progresoActual += 1;
                    else if (progresoActual < 95) progresoActual += 0.2;
                    if (progresoActual > 95) progresoActual = 95;
                    barraProgreso.style.width = progresoActual + '%';
                    porcentajeProgreso.innerText = Math.floor(progresoActual) + '%';
                }, 1000);

                var intentos = 0;
                var intervaloServer = setInterval(function() {
                    intentos++;
                    if (intentos > 100) {
                        clearInterval(intervaloServer);
                        clearInterval(intervaloBarra);
                        restaurarBoton();
                        if (typeof Swal !== 'undefined') Swal.fire('Tiempo agotado', 'El servidor tardó más de 5 minutos.', 'warning');
                        return;
                    }

                    fetch('{{ route("reportes.verificar-estado") }}')
                        .then(function(res) { return res.json(); })
                        .then(function(status) {
                        if (status.estado === 'completado') {
                            clearInterval(intervaloServer);
                            clearInterval(intervaloBarra);
                            
                            barraProgreso.style.width = '100%';
                            porcentajeProgreso.innerText = '100%';
                            textoProgreso.innerText = '¡Completado!';
                            
                            var modal = bootstrap.Modal.getInstance(document.getElementById('modalLiquidacionFirmas'));
                            if (modal) modal.hide();
                            
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({ icon: 'success', title: '¡Reporte Listo!', text: 'La descarga ha comenzado.', timer: 4000, showConfirmButton: true });
                            }
                            
                            var urlDescarga = '/reportes/descargar/' + encodeURIComponent(status.archivo);
                            restaurarBoton();
                            window.location.href = urlDescarga;
                        }
                            else if (status.estado === 'error') {
                                clearInterval(intervaloServer);
                                clearInterval(intervaloBarra);
                                restaurarBoton();
                                if (typeof Swal !== 'undefined') Swal.fire('No se pudo generar', status.mensaje, 'error');
                            }
                        })
                        .catch(function(err) { console.log("Reintentando conexión..."); });
                }, 3000);
            })
            .catch(function(error) {
                restaurarBoton();
                if (typeof Swal !== 'undefined') Swal.fire('Error al procesar', error.message, 'error');
                console.error(error);
            });
        });
    }
})();

const cuentasTiendaPago = @json($cuentasContables ?? []);

function etiquetaArqueoPago(codigo) {
    const mapa = {
        'CE': 'Efectivo Físico (CE)',
        'OG': 'Gastos / Salidas (OG)',
        'VO': 'Otros Medios (VO)',
        'CC': 'Ventas Crédito (CC)',
        'CH': 'Cheques (CH)',
        'VA': 'Vales (VA)',
        'D':  'Descuentos / Dif. (D)'
    };
    return mapa[codigo] || 'No aplica';
}

function abrirModalContabilizar(id, codigo, haberes, descuentos, neto) {
    document.getElementById('contabilizar_liq_id').value = id;
    document.getElementById('contabilizar_haberes_raw').value = parseFloat(haberes) || 0;
    document.getElementById('contabilizar_descuentos_raw').value = parseFloat(descuentos) || 0;
    document.getElementById('contabilizar_neto_raw').value = parseFloat(neto) || 0;

    document.getElementById('contabilizar_liq_codigo').innerText = codigo;
    document.getElementById('contabilizar_liq_haberes').innerText = 'Q ' + (parseFloat(haberes) || 0).toFixed(2);
    document.getElementById('contabilizar_liq_descuentos').innerText = '-Q ' + (parseFloat(descuentos) || 0).toFixed(2);
    document.getElementById('contabilizar_liq_monto').innerText = 'Q ' + (parseFloat(neto) || 0).toFixed(2);

    document.getElementById('contabilizar_comprobante').value = '';
    document.getElementById('tbodyPagoContable').innerHTML = '';
    document.getElementById('boxLibrePago').innerHTML = '';
    document.querySelector('input[name="TipoFolio"][value="A"]').checked = true;

    new bootstrap.Modal(document.getElementById('modalContabilizarPago')).show();
}

document.addEventListener('change', function(e) {
    // Cambio de modo A / M / F
    if (e.target && e.target.classList.contains('radio-pago-folio')) {
        let modo = e.target.value;
        let boxLibre = document.getElementById('boxLibrePago');
        let tbody = document.getElementById('tbodyPagoContable');
        let selectComp = document.getElementById('contabilizar_comprobante');
        boxLibre.innerHTML = '';

        if (modo === 'F') {
            tbody.innerHTML = '';
            let opts = '<option value="">-- Seleccione Cuenta Contable --</option>';
            cuentasTiendaPago.forEach(c => {
                opts += `<option value="${c.id}">${c.nombre}</option>`;
            });

            boxLibre.innerHTML = `
                <div class="row g-1 align-items-end p-2 border rounded bg-light">
                    <div class="col-md-5">
                        <label class="small fw-bold">Cuenta Contable</label>
                        <select class="form-select form-select-sm pago-libre-cuenta">${opts}</select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Lado</label>
                        <select class="form-select form-select-sm pago-libre-lado">
                            <option value="D">Debe (D)</option>
                            <option value="H">Haber (H)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Monto</label>
                        <input type="number" step="0.01" class="form-control form-control-sm pago-libre-monto" value="0">
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Arqueo</label>
                        <select class="form-select form-select-sm pago-libre-arqueo">
                            <option value="NO_APLICA">No aplica</option>
                            <option value="OG">Gastos / Salidas (OG)</option>
                            <option value="CE">Efectivo Físico (CE)</option>
                        </select>
                    </div>
                    <div class="col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-primary" onclick="agregarLineaLibrePago()">+</button>
                    </div>
                </div>
            `;
        } else if (selectComp.value) {
            selectComp.dispatchEvent(new Event('change'));
        }
    }

    // Selección de comprobante en modos A y M
    if (e.target && e.target.id === 'contabilizar_comprobante') {
        let compId = e.target.value;
        let modo = document.querySelector('input[name="TipoFolio"]:checked')?.value || 'A';
        if (!compId || modo === 'F') return;

        let haberes = parseFloat(document.getElementById('contabilizar_haberes_raw').value) || 0;
        let descuentos = parseFloat(document.getElementById('contabilizar_descuentos_raw').value) || 0;
        let neto = parseFloat(document.getElementById('contabilizar_neto_raw').value) || 0;
        let readonlyAttr = (modo === 'A') ? 'readonly' : '';

        fetch("{{ route('detallecomprobante.obtener') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            },
            body: new URLSearchParams({ idcomprobante: compId })
        })
        .then(r => r.json())
        .then(res => {
            let tbody = document.getElementById('tbodyPagoContable');
            tbody.innerHTML = '';
            let lista = Array.isArray(res) ? res : (res.detalles || []);

            lista.forEach(det => {
                let formula = (det.formula || 'A').toUpperCase();
                let montoLinea = neto;

                if (formula === 'DESC') {
                    if (descuentos <= 0) return;
                    montoLinea = descuentos;
                } else if (formula === 'HAB') {
                    montoLinea = haberes;
                }

                let arq = det.tipo_arqueo || 'NO_APLICA';
                let nombreCuenta = det.nombre || det.cuenta_contable_nombre;
                let idCuenta = det.idcuentacontable || det.id;
                let codigo = det.codigo_cuenta || '';
                let saldo = parseFloat(det.saldo_disponible || 0);
                let esActivo = codigo.startsWith('01.');
                let colorTexto = saldo > 0 ? 'text-success' : 'text-danger';
                let htmlDisp = esActivo
                    ? `<small class="d-block ${colorTexto} fw-semibold" style="font-size:0.75rem;">Disponible: Q ${saldo.toFixed(2)}</small>`
                    : '';

                tbody.insertAdjacentHTML('beforeend', `
                    <tr data-lado="${det.Naturaleza}" data-saldo="${saldo}" data-activo="${esActivo ? 1 : 0}">
                        <td>
                            <input type="hidden" name="arrayidcuenta[]" value="${idCuenta}">
                            <div>${nombreCuenta}</div>
                            ${htmlDisp}
                        </td>
                        <td><input type="number" step="0.01" name="arraymonto[]" class="form-control form-control-sm pago-monto-linea" value="${montoLinea.toFixed(2)}" ${readonlyAttr}></td>
                        <td><input type="text" name="arraytipomovimiento[]" class="form-control form-control-sm pago-lado-linea" value="${det.Naturaleza}" readonly></td>
                        <td>
                            <input type="hidden" name="arraytipo_arqueo[]" value="${arq}">
                            <span class="badge ${arq === 'NO_APLICA' ? 'bg-secondary' : 'bg-success'}">${etiquetaArqueoPago(arq)}</span>
                        </td>
                        <td></td>
                    </tr>
                `);
            });
            validarFondosPagoTecnico();
        });
    }
});

function agregarLineaLibrePago() {
    let box = document.getElementById('boxLibrePago');
    let sel = box.querySelector('.pago-libre-cuenta');
    let cuentaId = sel.value;
    let cuentaTxt = sel.options[sel.selectedIndex]?.text || '';
    let lado = box.querySelector('.pago-libre-lado').value;
    let montoVal = parseFloat(box.querySelector('.pago-libre-monto').value) || 0;
    let arqueoVal = box.querySelector('.pago-libre-arqueo').value;

    if (!cuentaId || montoVal <= 0) {
        Swal.fire('Atención', 'Seleccione cuenta contable y monto mayor a cero.', 'warning');
        return;
    }

    document.getElementById('tbodyPagoContable').insertAdjacentHTML('beforeend', `
        <tr data-lado="${lado}" data-saldo="0" data-activo="0">
            <td><input type="hidden" name="arrayidcuenta[]" value="${cuentaId}">${cuentaTxt}</td>
            <td><input type="number" step="0.01" name="arraymonto[]" class="form-control form-control-sm pago-monto-linea" value="${montoVal.toFixed(2)}"></td>
            <td><input type="text" name="arraytipomovimiento[]" class="form-control form-control-sm pago-lado-linea" value="${lado}" readonly></td>
            <td>
                <input type="hidden" name="arraytipo_arqueo[]" value="${arqueoVal}">
                <span class="badge ${arqueoVal === 'NO_APLICA' ? 'bg-secondary' : 'bg-success'}">${etiquetaArqueoPago(arqueoVal)}</span>
            </td>
            <td><button type="button" class="btn btn-danger btn-sm py-0" onclick="this.closest('tr').remove(); validarFondosPagoTecnico();">&times;</button></td>
        </tr>
    `);
    box.querySelector('.pago-libre-monto').value = 0;
    validarFondosPagoTecnico();
}

document.addEventListener('input', function(e) {
    if (e.target && e.target.classList.contains('pago-monto-linea')) {
        validarFondosPagoTecnico();
    }
});

function validarFondosPagoTecnico() {
    let haySobregiro = false;
    document.querySelectorAll('#tbodyPagoContable tr').forEach(tr => {
        let lado = (tr.dataset.lado || '').toUpperCase();
        let saldo = parseFloat(tr.dataset.saldo || 0);
        let esActivo = tr.dataset.activo === '1';
        let input = tr.querySelector('.pago-monto-linea');
        let monto = parseFloat(input?.value || 0);

        if (esActivo && lado === 'H' && monto > saldo) {
            input.classList.add('is-invalid');
            haySobregiro = true;
        } else if (input) {
            input.classList.remove('is-invalid');
        }
    });

    let btn = document.getElementById('btnSubmitContabilizarPago');
    let alerta = document.getElementById('alertaFondosPago');
    if (btn) btn.disabled = haySobregiro;
    if (alerta) haySobregiro ? alerta.classList.remove('d-none') : alerta.classList.add('d-none');
}
</script>
@endpush
