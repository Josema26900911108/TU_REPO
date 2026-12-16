@extends('layouts.app')

@section('title','Ruta Tecnico')

@push('css-datatable')
<link rel="stylesheet" type="text/css" href="{{ asset('css/jquery.dataTables.min.css') }}">
<link rel="stylesheet" type="text/css" href="{{ asset('css/buttons.dataTables.min.css') }}">
@endpush

@push('css')
<style>
    .custom-file-input {
        display: none;
    }
    .custom-upload-btn {
        cursor: pointer;
    }
    .pagination-container .pagination {
        justify-content: center;
    }
    /* Optimización de renderizado para evitar saturar GPU/RAM en teléfonos de gama baja */
    table.dataTable tbody tr,
    #tabla_materiales_container tbody tr,
    #tabla_materialesinv_container tbody tr,
    #tabla_expediente_container tbody tr,
    #tabla_pago_container tbody tr,
    #tabla_cobro_container tbody tr {
        content-visibility: auto;
        contain-intrinsic-size: 0 42px;
    }
</style>
@endpush

@section('content')

@include('layouts.partials.alert')

<div class="container-fluid px-4">
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        @if ($Estatus = "ER")
            <li class="breadcrumb-item active">
                <select name="tecnicoid" id="tecnicoid" class="form-control selectpicker" data-live-search="true" data-size="1" title="Elija un técnico">
                    @if ($tecnicos==null)
                        <option value="">No hay técnicos disponibles</option>
                    @else
                        @foreach ($tecnicos as $item)
                            <option value="{{ $item->id }}">{{ $item->codigo . ' - ' . $item->nombre }}</option>
                            @php
                                $idtecnico = $item->id;
                            @endphp
                        @endforeach
                    @endif
                </select>
            </li>
        @else
            <li class="breadcrumb-item active">
                Bucket {{ $tecnico->nombre . ' - ' . $tecnico->codigo }}
            </li>
        @endif
    </ol>
</div>

<ul class="nav nav-tabs" id="tecnicoTabs" role="tablist">
    @can('crear-venta')
        <div class="mb-4">
            <a href="{{ route('tecnico.insertarmateriales', ['id' => $tecnico->id ?? $idtecnico]) }}">
                <button type="button" class="btn btn-primary">Añadir nuevo registro</button>
            </a>
        </div>
    @endcan

    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="datos-tab" data-bs-toggle="tab" data-bs-target="#datos" type="button" role="tab">
            Ordenes Asignadas
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="inventario-tab" data-bs-toggle="tab" data-bs-target="#inventario" type="button" role="tab">
            Inventario
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="expediente-tab" data-bs-toggle="tab" data-bs-target="#expediente" type="button" role="tab">
            Expediente
        </button>
    </li>
    @can('ver-pagocobrotecnico')
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="pago-tab" data-bs-toggle="tab" data-bs-target="#pago" type="button" role="tab">
                Pago
            </button>
        </li>
    @endcan
    @can('ver-cobrotecnico')
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="cobro-tab" data-bs-toggle="tab" data-bs-target="#cobro" type="button" role="tab">
                Cobro
            </button>
        </li>
    @endcan
</ul>

<div class="tab-content mt-3" id="tecnicoTabsContent">
    <!-- PESTAÑA: ORDENES ASIGNADAS -->
    <div class="tab-pane fade show active" id="datos" role="tabpanel" aria-labelledby="datos-tab">
        <div class="card">
            <div class="card-header">
                <div>
                    <table>
                        <tr>
                            @can('crear-eta')
                                <td>
                                    <form action="{{ route('tecnico.importar') }}" method="POST" enctype="multipart/form-data">
                                        @csrf
                                        <button type="submit" class="btn btn-success">Subir</button>
                                        <label for="archivo" class="btn btn-primary custom-upload-btn">
                                            <i class="fa fa-upload"></i>
                                        </label>
                                        @if ($Estatus = "ER")
                                            <input type="hidden" name="id" id="id" value="{{ $idtecnico ?? '' }}">
                                        @else
                                            <input type="hidden" name="id" id="id" value="{{ $tecnico->id }}">
                                        @endif
                                        <input type="file" id="archivo" name="archivo" class="custom-file-input" onchange="mostrarNombre(this)">
                                        <span id="nombre-archivo" class="ml-2 text-muted">Ningún archivo seleccionado</span>
                                    </form>
                                </td>
                                <td>
                                    <a href="{{ route('tecnico.formexpediente') }}">
                                        <button type="button" class="fa fa-download">descargar formato</button>
                                    </a>
                                </td>
                            @endcan
                        </tr>
                        <tr>
                            <td>
                                <form action="{{ route('tecnico.exportar') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <label for="fechaincio">Fecha Inicio:</label>
                                    <input type="date" name="fechaincio" id="fechaincio" required value="{{ date('Y-m-d', strtotime('-7 day')) }}">

                                    <label for="fechafin">Fecha Fin:</label>
                                    <input type="date" name="fechafin" id="fechafin" required value="{{ date('Y-m-d', strtotime('+1 day')) }}">
                                </form>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <div id="tabla_materiales_container"></div>
    </div>

    <!-- PESTAÑA: INVENTARIO -->
    <div class="tab-pane fade" id="inventario" role="tabpanel" aria-labelledby="inventario-tab">
        <div class="card">
            <div class="card-header">
                @can('crear-etamaterial')
                    <table>
                        <tr>
                            <td>
                                <a href="{{ route('tecnico.forminventario') }}">
                                    <button type="button" class="fa fa-download">descargar formato</button>
                                </a>
                            </td>
                            <td>
                                <form action="{{ route('tecnico.invimportar') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <button type="submit" class="btn btn-success">Subir</button>
                                    <label for="archivoinv" class="btn btn-primary custom-upload-btn">
                                        <i class="fa fa-upload"></i>
                                    </label>
                                    @if ($Estatus = "ER")
                                        <input type="hidden" name="id" id="id" value="{{ $idtecnico ?? '' }}">
                                    @else
                                        <input type="hidden" name="id" id="id" value="{{ $tecnico->id }}">
                                    @endif
                                    <input type="file" id="archivoinv" name="archivoinv" class="custom-file-input" onchange="mostrarNombreINVENTARIO(this)">
                                    <span id="nombre-archivoinv" class="ml-2 text-muted">Ningún archivo seleccionado</span>
                                </form>
                            </td>
                        </tr>
                    </table>
                @endcan
                <div id="tabla_materialesinv_container"></div>
            </div>
        </div>
    </div>
    <!-- PESTAÑA: EXPEDIENTE -->
    <div class="tab-pane fade" id="expediente" role="tabpanel" aria-labelledby="expediente-tab">
        <div class="card">
            <div class="card-header">
                <div>
                    <table>
                        <tr>
                            <td>
                                <form action="{{ route('tecnico.exportar') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <label for="fechaincioS">Fecha Inicio:</label>
                                    <input type="date" name="fechaincio" id="fechaincioS" required value="{{ date('Y-m-d', strtotime('-1 day')) }}">

                                    <label for="fechafinS">Fecha Fin:</label>
                                    <input type="date" name="fechafin" id="fechafinS" required value="{{ date('Y-m-d', strtotime('+1 day')) }}">

                                    <button type="submit">
                                        <i class="fa fa-cloud-download"></i> Descargar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    </table>
                </div>
                <div class="mt-2">
                    <input type="text" id="globalSearchExp" class="form-control" placeholder="Buscar en expediente (Orden, cliente, dirección...)">
                </div>
            </div>
        </div>
        <div id="tabla_expediente_container"></div>
    </div>

    <!-- PESTAÑA: PAGO -->
    <div class="tab-pane fade" id="pago" role="tabpanel" aria-labelledby="pago-tab">
        <div class="card">
            <div class="card-header">
                <div>
                    <table>
                        <tr>
                            <td>
                                <form action="{{ route('verpagotecnico.exportar', 'H') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <label for="fechaincioP">Fecha S Inicio:</label>
                                    <input type="date" name="fechaincioP" id="fechaincioP" required value="{{ date('Y-m-d', strtotime('-1 day')) }}">

                                    <label for="fechafinP">Fecha S Fin:</label>
                                    <input type="date" name="fechafinP" id="fechafinP" required value="{{ date('Y-m-d', strtotime('+1 day')) }}">

                                    <button type="submit">
                                        <i class="fa fa-cloud-download"></i> Descargar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <div id="tabla_pago_container"></div>
    </div>

    <!-- PESTAÑA: COBRO -->
    <div class="tab-pane fade" id="cobro" role="tabpanel" aria-labelledby="cobro-tab">
        <div class="card">
            <div class="card-header">
                <div>
                    <table>
                        <tr>
                            <td>
                                <form action="{{ route('verpagotecnico.exportar', 'D') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <label for="fechaincioC">Fecha Inicio:</label>
                                    <input type="date" name="fechaincioC" id="fechaincioC" required value="{{ date('Y-m-d', strtotime('-1 day')) }}">

                                    <label for="fechafinC">Fecha Fin:</label>
                                    <input type="date" name="fechafinC" id="fechafinC" required value="{{ date('Y-m-d', strtotime('+1 day')) }}">

                                    <button type="submit">
                                        <i class="fa fa-cloud-download"></i> Descargar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
        <div id="tabla_cobro_container"></div>
    </div>
</div>

<!-- Modal Única para Detalles -->
<div class="modal fade" id="modalDetalleTecnico" tabindex="-1" aria-labelledby="modalDetalleTecnicoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold text-dark fs-15" id="modalDetalleTecnicoLabel">
                    <i class="bi bi-file-earmark-text me-2 text-primary"></i>Detalle de Orden: <span id="modal-txt-orden" class="font-monospace"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-shadow="none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 fs-13">
                <div class="row g-3">
                    <div class="col-6">
                        <label class="text-muted d-block mb-1">SKU / Código</label>
                        <code id="modal-txt-sku" class="fs-12 fw-semibold px-2 py-1 bg-light rounded text-dark"></code>
                    </div>
                    <div class="col-6">
                        <label class="text-muted d-block mb-1">Estatus / Nat.</label>
                        <span id="modal-txt-status" class="badge bg-light text-dark border"></span>
                        <span id="modal-txt-naturaleza" class="badge bg-secondary"></span>
                    </div>
                    <div class="col-12 border-top pt-2">
                        <label class="text-muted d-block mb-1 fw-bold">Descripción del Servicio</label>
                        <p id="modal-txt-descripcion" class="text-dark bg-light p-2.5 rounded mb-0 text-wrap-break font-sans-serif"></p>
                    </div>
                    <div class="col-12 border-top pt-2">
                        <label class="text-muted d-block mb-1">Observaciones internas</label>
                        <p id="modal-txt-obs" class="text-secondary bg-light p-2.5 rounded mb-0 fst-italic"></p>
                    </div>
                    <div class="col-6 border-top pt-2">
                        <label class="text-muted d-block mb-1 fw-bold">Cantidad</label>
                        <span id="modal-txt-cantidad" class="fs-15 fw-bold text-dark"></span>
                    </div>
                    <div class="col-6 border-top pt-2">
                        <label class="text-muted d-block mb-1 fw-bold">Monto Económico</label>
                        <span id="modal-txt-pago" class="fs-15 fw-bold text-success"></span>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-2">
                <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cerrar Ventana</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('js')

<script src="{{ asset('js/jquery-3.6.0.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2@11.js') }}"></script>
<script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>


<!-- DataTables JS (debe ir DESPUÉS de jQuery) -->
<script type="text/javascript" src="{{ asset('js/jquery.dataTables.min.js') }}"></script>

<script src="{{ asset('js/dataTables.buttons.min.js') }}"></script> <!-- YA -->
<script src="{{ asset('js/buttons.html5.min.js') }}"></script> <!-- YA -->
<script src="{{ asset('js/buttons.print.min.js') }}"></script><!-- YA -->
<script src="{{ asset('js/jszip.min.js') }}"></script> <!-- YA -->
<script src="{{ asset('js/pdfmake.min.js') }}"></script> <!-- YA -->
<script src="{{ asset('js/vfs_fonts.js') }}"></script> <!-- YA -->

<script>
let dataTableInstance = null;
let currentSearchValue = '';
const ES_MOVIL_BAJA_GAMA = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);

function limpiarContenedorTabla(containerSelector, tableSelector) {
    if (typeof $.fn.DataTable !== 'undefined' && $.fn.DataTable.isDataTable(tableSelector)) {
        try {
            $(tableSelector).DataTable().clear().destroy();
        } catch (e) {}
    }
    dataTableInstance = null;
    $(containerSelector).empty();
}

function obtenerIdTecnico() {
    const select = document.getElementById("tecnicoid");
    if (select !== null && select.selectedIndex >= 0 && select.options[select.selectedIndex].value !== "") {
        return select.options[select.selectedIndex].value;
    }
    return "{{ $tecnico->id ?? ($idtecnico ?? '') }}";
}

function initDataTable(tablasss, search) {
    if (!$(tablasss).length || typeof $.fn.DataTable === 'undefined') return;

    if ($.fn.DataTable.isDataTable(tablasss)) {
        dataTableInstance = $(tablasss).DataTable();
        connectSearchInput(search);
        return;
    }

    dataTableInstance = $(tablasss).DataTable({
        paging: true,
        info: true,
        ordering: true,
        responsive: false,
        deferRender: true,
        pageLength: 10,
        searching: true,
        dom: ES_MOVIL_BAJA_GAMA ? 'frtip' : 'Bfrtip',
        buttons: ES_MOVIL_BAJA_GAMA ? [] : [
            {
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel"></i> Excel',
                title: 'Inventario Filtrado',
                exportOptions: {
                    modifier: { search: 'applied', order: 'applied', page: 'all' },
                    columns: ':visible'
                }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="fas fa-file-pdf"></i> PDF',
                title: 'Inventario Filtrado',
                exportOptions: {
                    modifier: { search: 'applied', order: 'applied', page: 'all' },
                    columns: ':visible'
                },
customize: function(doc) {
    doc.defaultStyle.fontSize = 10;
    doc.styles.tableHeader.fontSize = 11;
    doc.pageMargins = [10, 10, 10, 10];
}

            },
            {
                extend: 'print',
                text: '<i class="fas fa-print"></i> Imprimir',
                title: 'Inventario Filtrado',
                exportOptions: {
                    modifier: { search: 'applied', order: 'applied', page: 'all' },
                    columns: ':visible'
                },
                customize: function(win) {
                    $(win.document.body).find('table').addClass('display').css('font-size', '10px');
                    $(win.document.body).find('h1').css('text-align', 'center');
                }
            },
            {
                extend: 'copy',
                text: '<i class="fas fa-copy"></i> Copiar',
                title: 'Inventario Filtrado',
                exportOptions: {
                    modifier: { search: 'applied', order: 'applied' }
                }
            }
        ],
        language: {
            search: "Buscar:",
            lengthMenu: "Mostrar _MENU_ registros",
            info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
            paginate: { next: "›", previous: "‹" },
            zeroRecords: "No se encontraron resultados"
        }
    });

    connectSearchInput(search);
}

function connectSearchInput(searchSelector) {
    const $searchInput = $(searchSelector);
    if ($searchInput.length && dataTableInstance) {
        $searchInput.off('keyup input').on('keyup input', function () {
            dataTableInstance.search(this.value).draw();
        });
    }
}
window.fillRelacionInv = function(page = 1) {
    const id = obtenerIdTecnico();
    limpiarContenedorTabla('#tabla_materialesinv_container', '#datatablesSimpleInv');

    $.ajax({
        url: "{{ route('fetchinvtabla') }}",
        method: 'GET',
        data: { id: id, page: page, count: ES_MOVIL_BAJA_GAMA ? 100 : 1000000 },
        success: function(data) {
            $('#tabla_materialesinv_container').html(data);
            setTimeout(function() {
                initDataTable('#datatablesSimpleInv', '#globalSearch');
            }, 150);
        },
        error: function(xhr) {
            Swal.fire('Error', 'Hubo un problema al actualizar: ' + xhr.responseText, 'error');
        }
    });
};

window.fillRelacion = window.fillRelacionInv;

window.fillRelacionAsig = function(page = 1) {
    const fechain = $('#fechaincio').val();
    const fechafin = $('#fechafin').val();
    const id = obtenerIdTecnico();
    limpiarContenedorTabla('#tabla_materiales_container', '#datatablesSimpleAsig');

    $.ajax({
        url: "{{ route('fetchtabla') }}",
        method: 'GET',
        data: { id: id, fechain: fechain, fechafin: fechafin, page: page },
        success: function(data) {
            $('#tabla_materiales_container').html(data);
            setTimeout(function() {
                initDataTable('#datatablesSimpleAsig', '#globalSearchAsig');
            }, 150);
        },
        error: function(xhr) {
            Swal.fire('Error', 'Hubo un problema al actualizar: ' + xhr.responseText, 'error');
        }
    });
};

function fillRelacionAsignada(page) {
    const fechain = $('#fechaincio').val();
    const fechafin = $('#fechafin').val();
    const textoBuscar = $('#globalSearchAsig').val() || '';
    const id = obtenerIdTecnico();
    limpiarContenedorTabla('#tabla_materiales_container', '#datatablesSimpleAsig');

    $.ajax({
        url: "{{ route('fetchtabla') }}",
        method: 'GET',
        data: { id: id, fechain: fechain, fechafin: fechafin, page: page, search: textoBuscar },
        success: function(data) {
            $('#tabla_materiales_container').html(data);
            setTimeout(function() {
                initDataTable('#datatablesSimpleAsig', '#globalSearchAsig');
                const $search = $('#globalSearchAsig');
                if ($search.length) {
                    $search.val(textoBuscar).focus();
                    const strLength = $search.val().length;
                    if ($search[0].setSelectionRange) {
                        $search[0].setSelectionRange(strLength, strLength);
                    }
                }
            }, 150);
        },
        error: function(xhr) {
            Swal.fire('Error', 'Hubo un problema al actualizar: ' + xhr.responseText, 'error');
        }
    });
}

function fillRelacionCobro(page) {
    const fechainC = $('#fechaincioC').val();
    const fechafinC = $('#fechafinC').val();
    const id = obtenerIdTecnico();
    limpiarContenedorTabla('#tabla_cobro_container', '#datatablesSimpleCobro');

    $.ajax({
        url: "{{ route('fetchtablaC') }}",
        method: 'GET',
        data: { id: id, fechainC: fechainC, fechafinC: fechafinC, page: page },
        success: function(data) {
            $('#tabla_cobro_container').html(data);
            setTimeout(function() {
                initDataTable('#datatablesSimpleCobro', '#globalSearchCobro');
            }, 150);
        },
        error: function(xhr) {
            Swal.fire('Error', 'Hubo un problema al actualizar: ' + xhr.responseText, 'error');
        }
    });
}

function fillRelacionP(page) {
    const fechainP = $('#fechaincioP').val();
    const fechafinP = $('#fechafinP').val();
    const id = obtenerIdTecnico();
    limpiarContenedorTabla('#tabla_pago_container', '#datatablesSimplePago');

    $.ajax({
        url: "{{ route('fetchtablaP') }}",
        method: 'GET',
        data: { id: id, fechainP: fechainP, fechafinP: fechafinP, page: page },
        success: function(data) {
            $('#tabla_pago_container').html(data);
            setTimeout(function() {
                initDataTable('#datatablesSimplePago', '#globalSearchPago');
            }, 150);
        },
        error: function(xhr) {
            Swal.fire('Error', 'Hubo un problema al actualizar: ' + xhr.responseText, 'error');
        }
    });
}

function fillRelacionS() {
    const fechainS = $('#fechaincioS').val();
    const fechafinS = $('#fechafinS').val();
    const id = obtenerIdTecnico();
    limpiarContenedorTabla('#tabla_expediente_container', '#datatablesSimpleExp');

    $.ajax({
        url: "{{ route('fetchtablaS') }}",
        method: 'GET',
        data: { id: id, fechainS: fechainS, fechafinS: fechafinS },
        success: function(data) {
            $('#tabla_expediente_container').html(data);
            setTimeout(function() {
                initDataTable('#datatablesSimpleExp', '#globalSearchExp');
            }, 150);
        },
        error: function(xhr) {
            Swal.fire('Error', 'Hubo un problema al actualizar: ' + xhr.responseText, 'error');
        }
    });
}
function exportFilteredToCSV() {
    if (!dataTableInstance) {
        alert('La tabla no está inicializada');
        return;
    }

    const filteredData = dataTableInstance.rows({ search: 'applied' }).data();
    const columns = dataTableInstance.columns().header().toArray();
    let csvContent = "data:text/csv;charset=utf-8,";
    const headers = columns.map(col => `"${$(col).text().trim()}"`).join(",");
    csvContent += headers + "\r\n";

    filteredData.each(function(value, index) {
        const rowData = [];
        dataTableInstance.columns().every(function() {
            if (this.visible()) {
                const cellData = dataTableInstance.cell(index, this.index()).data();
                const escapedData = typeof cellData === 'string'
                    ? `"${cellData.replace(/"/g, '""')}"`
                    : cellData;
                rowData.push(escapedData);
            }
        });
        csvContent += rowData.join(",") + "\r\n";
    });

    const encodedUri = encodeURI(csvContent);
    const link = document.createElement("a");
    link.setAttribute("href", encodedUri);
    link.setAttribute("download", `inventario_filtrado_${new Date().toISOString().slice(0,10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

$(document).ready(function() {
    $('#exportFilteredBtn').click(function() {
        if (!dataTableInstance) {
            Swal.fire('Error', 'La tabla no está inicializada', 'error');
            return;
        }
        const filteredCount = dataTableInstance.rows({ search: 'applied' }).count();
        const totalCount = dataTableInstance.rows().count();
        if (filteredCount === 0) {
            Swal.fire('Info', 'No hay datos filtrados para exportar', 'info');
            return;
        }
        Swal.fire({
            title: 'Exportar datos filtrados',
            text: `¿Exportar ${filteredCount} de ${totalCount} registros?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Exportar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) exportFilteredData('all');
        });
    });

    $('#exportCurrentPageBtn').click(function() {
        if (!dataTableInstance) return;
        exportFilteredData('current');
    });

    function exportFilteredData(type) {
        let dataRows, filename;
        if (type === 'all') {
            dataRows = dataTableInstance.rows({ search: 'applied' });
            filename = `inventario_filtrado_completo_${new Date().toISOString().slice(0,10)}`;
        } else {
            dataRows = dataTableInstance.rows({ page: 'current', search: 'applied' });
            const pageInfo = dataTableInstance.page.info();
            filename = `inventario_pagina_${pageInfo.page + 1}_${new Date().toISOString().slice(0,10)}`;
        }

        const csvData = [];
        const headers = [];
        dataTableInstance.columns().every(function() {
            if (this.visible()) headers.push($(this.header()).text().trim());
        });
        csvData.push(headers);

        dataRows.every(function() {
            const row = this;
            const rowData = [];
            dataTableInstance.columns().every(function() {
                if (this.visible()) {
                    const cellData = dataTableInstance.cell(row.index(), this.index()).data();
                    rowData.push(formatCellData(cellData));
                }
            });
            csvData.push(rowData);
        });

        const csvContent = csvData.map(row =>
            row.map(cell => `"${String(cell).replace(/"/g, '""')}"`).join(',')
        ).join('\n');

        downloadCSV(csvContent, filename + '.csv');
    }

    function formatCellData(data) {
        if (data === null || data === undefined) return '';
        if (typeof data === 'object') {
            return $(data).text().trim() || String(data);
        }
        return String(data).trim();
    }

    function downloadCSV(content, filename) {
        const blob = new Blob(["\uFEFF" + content], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        if (navigator.msSaveBlob) {
            navigator.msSaveBlob(blob, filename);
        } else {
            const url = URL.createObjectURL(blob);
            link.href = url;
            link.download = filename;
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        }
        Swal.fire('Éxito', 'Archivo exportado correctamente', 'success');
    }
    $(document).on('click', '[data-bs-toggle="dropdown"]', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const dropdown = bootstrap.Dropdown.getInstance(this) || new bootstrap.Dropdown(this);
        dropdown.toggle();
    });

    // Búsquedas delegadas (sin MutationObserver global)
    $(document).on('keyup', '#globalSearch', function() {
        currentSearchValue = $(this).val();
        if ($.fn.DataTable.isDataTable('#datatablesSimpleInv')) {
            $('#datatablesSimpleInv').DataTable().search(currentSearchValue).draw();
        }
    });

    $(document).on('keyup', '#globalSearchExp', function() {
        currentSearchValue = $(this).val();
        if ($.fn.DataTable.isDataTable('#datatablesSimpleExp')) {
            $('#datatablesSimpleExp').DataTable().search(currentSearchValue).draw();
        }
    });

    let searchTimeout = null;
    $(document).on('keyup input', '#globalSearchAsig', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            fillRelacionAsignada(1);
        }, 700);
    });

    const tabActions = {
        'datos': function() { fillRelacionAsig(1); },
        'inventario': function() { fillRelacionInv(1); },
        'expediente': function() { fillRelacionS(); },
        'pago': function() { fillRelacionP(1); },
        'cobro': function() { fillRelacionCobro(1); }
    };

    // Limpiar pestañas inactivas al cambiar de tab para mantener el DOM liviano en móvil
    $('#tecnicoTabs button[data-bs-toggle="tab"]').on('shown.bs.tab', function() {
        const tabId = $(this).attr('id').replace('-tab', '');

        if (tabId !== 'datos') limpiarContenedorTabla('#tabla_materiales_container', '#datatablesSimpleAsig');
        if (tabId !== 'inventario') limpiarContenedorTabla('#tabla_materialesinv_container', '#datatablesSimpleInv');
        if (tabId !== 'expediente') limpiarContenedorTabla('#tabla_expediente_container', '#datatablesSimpleExp');
        if (tabId !== 'pago') limpiarContenedorTabla('#tabla_pago_container', '#datatablesSimplePago');
        if (tabId !== 'cobro') limpiarContenedorTabla('#tabla_cobro_container', '#datatablesSimpleCobro');

        if (tabActions[tabId]) {
            tabActions[tabId]();
        }
    });

    // Cargar ÚNICAMENTE la pestaña activa al iniciar
    const activeTabEl = $('#tecnicoTabs .nav-link.active');
    const activeTabId = activeTabEl.length ? activeTabEl.attr('id').replace('-tab', '') : 'datos';
    if (tabActions[activeTabId]) {
        tabActions[activeTabId]();
    }

    // Validación de rangos de fechas
    function validarRango(inicioSel, finSel, accion) {
        const fechain = $(inicioSel).val();
        const fechafin = $(finSel).val();
        if (!fechain) {
            Swal.fire('Error:', 'Favor seleccionar una fecha válida', 'error');
            return;
        }
        if (fechain > fechafin) {
            Swal.fire('Error:', 'Favor de seleccionar fechafinal mayor o igual a fecha inicial', 'error');
            return;
        }
        accion();
    }

    $('#fechaincio, #fechafin').change(function() { validarRango('#fechaincio', '#fechafin', () => fillRelacionAsignada(1)); });
    $('#fechaincioS, #fechafinS').change(function() { validarRango('#fechaincioS', '#fechafinS', () => fillRelacionS()); });
    $('#fechaincioP, #fechafinP').change(function() { validarRango('#fechaincioP', '#fechafinP', () => fillRelacionP(1)); });
    $('#fechaincioC, #fechafinC').change(function() { validarRango('#fechaincioC', '#fechafinC', () => fillRelacionCobro(1)); });

    $('#tecnicoid').change(function() {
        const currentTab = $('#tecnicoTabs .nav-link.active').attr('id').replace('-tab', '');
        if (tabActions[currentTab]) {
            tabActions[currentTab]();
        }
    });
});

// Paginación AJAX delegada
$(document).on('click', '#tabla_materiales_container a[href*="page="]', function(e) {
    e.preventDefault();
    const page = new URL($(this).attr('href'), window.location.origin).searchParams.get('page') || 1;
    fillRelacionAsignada(page);
});

$(document).on('click', '#tabla_materialesinv_container a[href*="page="]', function(e) {
    e.preventDefault();
    const page = new URL($(this).attr('href'), window.location.origin).searchParams.get('page') || 1;
    fillRelacionInv(page);
});

$(document).on('click', '#tabla_pago_container a[href*="page="]', function(e) {
    e.preventDefault();
    const page = new URL($(this).attr('href'), window.location.origin).searchParams.get('page') || 1;
    fillRelacionP(page);
});

$(document).on('click', '#tabla_cobro_container a[href*="page="]', function(e) {
    e.preventDefault();
    const page = new URL($(this).attr('href'), window.location.origin).searchParams.get('page') || 1;
    fillRelacionCobro(page);
});

// Modal Detalle Técnico (delegación única)
$(document).on('click', '.btn-ver-detalle', function() {
    const button = this;
    document.getElementById('modal-txt-orden').textContent = button.getAttribute('data-orden');
    document.getElementById('modal-txt-sku').textContent = button.getAttribute('data-sku');
    document.getElementById('modal-txt-descripcion').textContent = button.getAttribute('data-descripcion');
    document.getElementById('modal-txt-obs').textContent = button.getAttribute('data-obs');
    document.getElementById('modal-txt-cantidad').textContent = button.getAttribute('data-cantidad');
    document.getElementById('modal-txt-pago').textContent = button.getAttribute('data-pago');
    document.getElementById('modal-txt-status').textContent = 'Estatus: ' + button.getAttribute('data-status');
    const naturaleza = button.getAttribute('data-naturaleza');
    document.getElementById('modal-txt-naturaleza').textContent = 'Nat: ' + naturaleza;

    const pagoElement = document.getElementById('modal-txt-pago');
    pagoElement.className = (naturaleza === 'D') ? "fs-15 fw-bold text-danger" : "fs-15 fw-bold text-success";
});

// Funciones auxiliares de carga de archivos
function mostrarNombre(input) {
    const nombre = input.files.length > 0 ? input.files[0].name : "Ningún archivo seleccionado";
    document.getElementById('nombre-archivo').textContent = nombre;
}

function mostrarNombreINVENTARIO(input) {
    const nombre = input.files.length > 0 ? input.files[0].name : "Ningún archivo seleccionado";
    document.getElementById('nombre-archivoinv').textContent = nombre;
}
</script>
@endpush
