@extends('layouts.app')

@section('title', 'Conciliación de Órdenes')

@push('css-datatable')
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">

@endpush

@push('css')
<style>
    .custom-file-input { display: none; }
    .custom-upload-btn { cursor: pointer; }
    .badge-conciliado { background-color: #d1e7dd; color: #0f5132; border: 1px solid #badbcc; }
    .badge-advertencia { background-color: #fff3cd; color: #664d03; border: 1px solid #ffecb5; }
    .badge-error { background-color: #f8d7da; color: #842029; border: 1px solid #f5c2c7; }
</style>
@endpush

@section('content')

@include('layouts.partials.alert')

<div class="container-fluid px-4">
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Conciliación de Materiales</li>
    </ol>
</div>
<ul class="nav nav-tabs" id="conciliacionTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="datos-tab" data-bs-toggle="tab" data-bs-target="#datos" type="button" role="tab">
            Mapeo y Conciliación Masiva
        </button>
    </li>
</ul>

<div class="tab-content mt-3" id="conciliacionTabsContent">
    <div class="tab-pane fade show active" id="datos" role="tabpanel" aria-labelledby="datos-tab">

        <!-- SECCIÓN 1: IMPORTACIÓN Y DESCARGA DE FORMATO -->
        <div class="card shadow-sm border-0 bg-light p-3 mb-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold text-secondary mb-2">
                            <i class="fa fa-file-csv me-1"></i> Cargar Órdenes de Trabajo (Archivo CSV)
                        </h6>
                        <form action="{{ route('conciliacion.importar') }}" method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-2 flex-wrap">
                            @csrf
                            <button type="submit" class="btn btn-success px-4">Subir y Mapear</button>

                            <label for="archivo_csv" class="btn btn-primary mb-0 custom-upload-btn">
                                <i class="fa fa-upload"></i> Seleccionar CSV
                            </label>
                            <input type="file" id="archivo_csv" name="archivo_csv" accept=".csv,.txt" class="custom-file-input" onchange="mostrarNombreCSV(this)">

                            <a href="{{ route('csv.descargar_formato') }}" class="btn btn-outline-secondary">
                                <i class="fa fa-download me-1"></i> Descargar Formato CSV
                            </a>

                            <span id="nombre-archivo-csv" class="text-muted small ms-2">Ningún archivo seleccionado</span>
                        </form>
                    </div>

                    <div>
                        <button type="button" class="btn btn-dark btn-sm px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalConciliacionMasiva">
                            <i class="fas fa-file-invoice me-1"></i> Extracción Cruzada por Archivo (.csv)
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECCIÓN 2: BUSCADOR Y TABLA -->
        <div class="card mb-4 shadow-sm border-0">
            <div class="card-body border-bottom bg-white rounded-top">
                <div class="col-12 col-md-4">
                    <label for="globalSearch" class="form-label small fw-bold text-secondary">Filtrar registros visibles:</label>
                    <input type="text" id="globalSearch" class="form-control" placeholder="Escribe orden, SKU, estado...">
                </div>
            </div>

            <div class="table-responsive p-3">
                <table id="tabla-conciliacion" class="table table-striped table-bordered align-middle fs-6" style="width:100%">
                    <thead class="table-dark">
                        <tr>
                            <th>Orden (8 Dígitos)</th>
                            <th>SKU / Servicio</th>
                            <th class="text-center">Cant. Importada</th>
                            <th class="text-center">Cant. PagoTécnico</th>
                            <th class="text-center">Dif. Cantidad</th>
                            <th class="text-end">Subtotal Importado</th>
                            <th class="text-end">Subtotal PagoTécnico</th>
                            <th class="text-end">Dif. Subtotal</th>
                            <th class="text-center">Estado Conciliación</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reporte as $fila)
                            <tr>
                                <td class="fw-bold text-dark">{{ $fila->Orden }}</td>
                                <td>{{ $fila->SKU }}</td>
                                <td class="text-center">{{ number_format($fila->Cantidad_OT, 2) }}</td>
                                <td class="text-center">{{ number_format($fila->Cantidad_PT, 2) }}</td>
                                <td class="text-center fw-bold {{ $fila->Diferencia_Cantidad != 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $fila->Diferencia_Cantidad > 0 ? '+' : '' }}{{ number_format($fila->Diferencia_Cantidad, 2) }}
                                </td>
                                <td class="text-end">Q {{ number_format($fila->Subtotal_OT, 2) }}</td>
                                <td class="text-end">Q {{ number_format($fila->Subtotal_PT, 2) }}</td>
                                <td class="text-end fw-bold {{ $fila->Diferencia_Subtotal != 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $fila->Diferencia_Subtotal < 0 ? '-' : '' }}Q {{ number_format(abs($fila->Diferencia_Subtotal), 2) }}
                                </td>
                                <td class="text-center">
                                    @if(str_contains($fila->Estado_Conciliacion, '✅'))
                                        <span class="badge badge-conciliado px-2 py-1 rounded-pill small">{{ $fila->Estado_Conciliacion }}</span>
                                    @elseif(str_contains($fila->Estado_Conciliacion, '⚠️'))
                                        <span class="badge badge-advertencia px-2 py-1 rounded-pill small">{{ $fila->Estado_Conciliacion }}</span>
                                    @else
                                        <span class="badge badge-error px-2 py-1 rounded-pill small">{{ $fila->Estado_Conciliacion }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    No se encontraron datos cruzados. Sube un archivo de órdenes de trabajo para calcular discrepancias.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-white border-top-0 pb-4">
                <div class="d-flex justify-content-center mt-3">
                    {!! $reporte->appends(request()->query())->links('pagination::bootstrap-5') !!}
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Modal de Extracción Personalizada -->
<div class="modal fade" id="modalConciliacionMasiva" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark fs-14">
                    <i class="fas fa-scale-balanced text-dark me-2"></i> Conciliación Cruzada por Órdenes
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('conciliacion.extraccion-masiva') }}" method="POST" enctype="multipart/form-data" onsubmit="activarLoaderConciliacion()">
                @csrf
                <div class="modal-body p-4 fs-13">
                    <div class="alert alert-info border-0 shadow-sm mb-3 fs-12">
                        <i class="fas fa-info-circle me-1"></i> Suba un archivo CSV que contenga una columna de órdenes. El sistema buscará sus equivalencias en <b>Pago Técnico</b> y <b>Órdenes de Trabajo</b> para calcular diferencias financieras en Quetzales.
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Seleccionar CSV de Órdenes (.csv)</label>
                        <input type="file" name="csv_ordenes" class="form-control form-control-sm" accept=".csv,.txt" required>
                    </div>
                </div>
                <div class="modal-footer bg-light border-0 py-2">
                    <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm px-3">
                        <i class="fas fa-cog fa-spin me-1 d-none" id="loader-conciliacion"></i> Procesar y Descargar CSV
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- DataTables JS nativos -->
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>



<script>
    function activarLoaderConciliacion() {
        let loader = document.getElementById('loader-conciliacion');
        if (loader) loader.classList.remove('d-none');

        setTimeout(() => {
            var modalEl = document.getElementById('modalConciliacionMasiva');
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
            if (loader) loader.classList.add('d-none');
        }, 3000);
    }

    function mostrarNombreCSV(input) {
        const nombreArchivo = input.files[0] ? input.files[0].name : 'Ningún archivo seleccionado';
        document.getElementById('nombre-archivo-csv').textContent = nombreArchivo;
    }

    document.addEventListener('DOMContentLoaded', function() {
        let filasReales = $('#tabla-conciliacion tbody tr td').length > 1;

        if (filasReales && !$.fn.DataTable.isDataTable('#tabla-conciliacion')) {
            let tabla = $('#tabla-conciliacion').DataTable({
                paging: false,
                info: false,
                ordering: true,
                order: [[8, 'asc']],
                dom: 'Brt',
                language: {
                    zeroRecords: "No se encontraron coincidencias en esta página"
                },
                buttons: [
                    {
                        extend: 'excelHtml5',
                        text: '<i class="fa fa-file-excel"></i> Exportar Vista Actual',
                        className: 'btn btn-success btn-sm mb-2 shadow-sm',
                        title: 'Reporte_Conciliacion_' + new Date().toISOString().slice(0,10)
                    },
                    {
                        extend: 'print',
                        text: '<i class="fa fa-print"></i> Imprimir Vista',
                        className: 'btn btn-secondary btn-sm mb-2'
                    }
                ]
            });

            $('#globalSearch').on('keyup', function() {
                tabla.search(this.value).draw();
            });
        }
    });
</script>
@endpush
