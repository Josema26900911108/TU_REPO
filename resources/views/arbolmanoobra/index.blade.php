@extends('layouts.app')

@section('title', 'Árbol de Materiales y Manos de Obra')

@push('css')
<!-- Librerías CSS únicas y ordenadas -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<link rel="stylesheet" href="{{ asset('css/bootstrap-treeview.min.css') }}">

<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<link href="https://unpkg.com/gijgo@1.9.14/css/gijgo.min.css" rel="stylesheet" type="text/css" />

<style>
    /* Estilos generales y subida de archivos */
    .custom-file-input { display: none; }
    .custom-upload-btn { cursor: pointer; }

    /* Estilos mejorados para el Árbol (Treeview) */
    .treeview-container {
        max-height: 68vh;
        overflow-y: auto;
        background-color: #ffffff;
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        box-shadow: inset 0 1px 3px rgba(0,0,0,0.04);
    }

    .treeview .list-group-item {
        border: none;
        border-bottom: 1px solid #f1f3f5;
        padding: 8px 12px;
        margin-bottom: 2px;
        border-radius: 6px;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .treeview .list-group-item:hover {
        background-color: #f8f9fa;
    }

    /* Resaltado claro del nodo seleccionado */
    .treeview .node-selected {
        background-color: #0d6efd !important;
        color: #ffffff !important;
        font-weight: 600;
        box-shadow: 0 2px 5px rgba(13, 110, 253, 0.3);
    }
/* Mantener contraste de los íconos MA / MO cuando el nodo está seleccionado en azul */
.treeview .node-selected .badge-info {
    background-color: #ffffff !important;
    color: #0d6efd !important;
}
.treeview .node-selected .badge-warning {
    background-color: #ffc107 !important;
    color: #212529 !important;
}
.treeview .node-selected .badge-secondary {
    background-color: #e9ecef !important;
    color: #495057 !important;
}

    /* Estilos para Drag & Drop */
    .ui-draggable-dragging {
        z-index: 9999 !important;
        opacity: 0.85;
        background-color: #e7f1ff !important;
        border: 2px dashed #0d6efd !important;
        color: #0d6efd !important;
        padding: 6px 12px;
        border-radius: 6px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }

    .dragging-node {
        opacity: 0.5;
        cursor: move !important;
        user-select: none;
    }

    .drop-target {
        background-color: #d1e7dd !important;
        border: 2px dashed #198754 !important;
        color: #0f5132 !important;
    }

    /* Menú Contextual Moderno */
    #contextMenu {
        background-color: #ffffff;
        border: 1px solid rgba(0,0,0,0.15);
        border-radius: 8px;
        box-shadow: 0 6px 16px rgba(0,0,0,0.15);
        z-index: 1050;
        display: none;
        position: absolute;
        min-width: 180px;
        padding: 6px 0;
    }

    #contextMenu li a {
        display: block;
        padding: 8px 16px;
        color: #212529;
        text-decoration: none;
        font-size: 14px;
        transition: background 0.15s;
    }

    #contextMenu li a:hover {
        background-color: #f1f3f5;
    }

    /* Indicador de carga sobre el árbol */
    .loading-overlay {
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(255, 255, 255, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: #0d6efd;
        z-index: 100;
        border-radius: 8px;
    }
</style>
@endpush

@section('content')
<meta name="csrf-token" content="{{ csrf_token() }}">
<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-md-12">
            <div class="card shadow-sm border-0">
                <!-- Encabezado de la tarjeta -->
                <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center border-bottom">
                    <div>
                        <h4 class="mb-0 text-primary font-weight-bold">
                            <i class="fa fa-sitemap mr-2"></i>Árbol de Materiales y Mano de Obra
                        </h4>
                        <small class="text-muted">Haz clic derecho sobre cualquier nodo para gestionar o arrastra para reordenar</small>
                    </div>
                    
                    <div class="mt-2 mt-md-0">
                        <button type="button" id="createChildMasivaHijosPadres" class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-file-excel-o mr-1"></i> Carga Masiva General
                        </button>
                    </div>
                </div>

                <!-- Barra de herramientas: Buscador y controles de expansión -->
                <div class="card-body bg-light border-bottom py-2">
                    <div class="row align-items-center">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white"><i class="fa fa-search text-muted"></i></span>
                                </div>
                                <input type="text" id="input-search-tree" class="form-control" placeholder="Buscar por nombre o código de cuenta...">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" id="btn-clear-search" title="Limpiar búsqueda">
                                        <i class="fa fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 text-md-right">
                            <button type="button" id="btn-expand-all" class="btn btn-light btn-sm border mr-1">
                                <i class="fa fa-plus-square-o mr-1"></i> Expandir Todo
                            </button>
                            <button type="button" id="btn-collapse-all" class="btn btn-light btn-sm border">
                                <i class="fa fa-minus-square-o mr-1"></i> Contraer Todo
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Contenedor del Árbol -->
                <div class="card-body position-relative">
                    <div id="treeview" class="treeview treeview-container"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Menú Contextual Mejorado -->
<ul id="contextMenu" class="dropdown-menu">
    <li>
        <a href="#" id="createChildNode" class="text-success">
            <i class="fa fa-plus-circle mr-2"></i>Nuevo Hijo
        </a>
    </li>
    <li>
        <a href="#" id="editNode" class="text-primary">
            <i class="fa fa-pencil mr-2"></i>Editar Cuenta
        </a>
    </li>
    <li class="dropdown-divider my-1"></li>
    <li>
        <a href="#" id="deleteNode" class="text-danger">
            <i class="fa fa-trash mr-2"></i>Eliminar Cuenta
        </a>
    </li>
</ul>
<!-- 3. MODAL ELIMINAR CUENTA -->
<div class="modal fade" id="modalDelete" tabindex="-1" role="dialog" aria-labelledby="modalDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="modalDeleteLabel">
                    <i class="fa fa-exclamation-triangle mr-2"></i>Eliminar Cuenta
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning py-2 mb-3">
                    <small><i class="fa fa-info-circle mr-1"></i> ¿Estás seguro de eliminar este registro? Esta acción no se puede deshacer.</small>
                </div>
                <p id="cidValue_delete" class="text-muted small font-weight-bold mb-2">ID: -</p>

                <form method="post" id="treeview_form_delete">
                    @csrf
                    <input type="hidden" id="id_delete" name="id_delete">

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label for="cuenta_id_delete">Cuenta</label>
                            <input readonly type="text" name="cuenta_id_delete" id="cuenta_id_delete" class="form-control bg-light">
                        </div>
                        <div class="form-group col-md-7">
                            <label for="ts_delete">Tipo Servicio</label>
                            <input readonly type="text" name="ts_delete" id="ts_delete" class="form-control bg-light">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nombre_delete">Nombre Cuenta</label>
                        <input readonly type="text" name="nombre_delete" id="nombre_delete" class="form-control bg-light">
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="to_delete">Tipo Orden</label>
                            <input readonly type="text" name="to_delete" id="to_delete" class="form-control bg-light">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="af_delete">Fotografía</label>
                            <input readonly type="text" name="af_delete" id="af_delete" class="form-control bg-light">
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="obs_delete">Observaciones</label>
                        <textarea readonly name="obs_delete" id="obs_delete" rows="2" class="form-control bg-light"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" id="cerrardel" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger" form="treeview_form_delete">
                    <i class="fa fa-trash mr-1"></i> Confirmar Eliminación
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDITAR CUENTA -->
<div class="modal fade" id="modalEditarCuenta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fa fa-pencil-square-o mr-2"></i>Editar Cuenta
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <small id="cidValue_edit" class="text-muted font-weight-bold">ID: -</small>
                    <span id="badge_estado_actual" class="badge badge-info px-2 py-1">Estado: -</span>
                </div>

                <form method="post" id="treeview_form_edita">
                    @csrf
                    <input type="hidden" id="id_edit" name="id_edit">

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label for="cuenta_id_edit" class="font-weight-bold">Código / Cuenta</label>
                            <input type="text" name="cuenta_id_edit" id="cuenta_id_edit" class="form-control" required>
                        </div>
                        <div class="form-group col-md-7">
                            <label for="ts_edit" class="font-weight-bold">Tipo Servicio</label>
                            <select name="ts_edit" id="ts_edit" class="form-control" required>
                                <option value="MA">MATERIAL (MA)</option>
                                <option value="MO">MANO DE OBRA (MO)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nombre_edit" class="font-weight-bold">Nombre de la Cuenta</label>
                        <input type="text" name="nombre_edit" id="nombre_edit" class="form-control" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="to_edit" class="font-weight-bold">Tipo Orden</label>
                            <input type="text" name="to_edit" id="to_edit" class="form-control">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="af_edit" class="font-weight-bold">Requiere Fotografía</label>
                            <select class="form-control" name="af_edit" id="af_edit">
                                <option value="SI">SI</option>
                                <option value="NO">NO</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="obs_edit" class="font-weight-bold">Observaciones</label>
                        <textarea name="obs_edit" id="obs_edit" rows="2" class="form-control"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" form="treeview_form_edita">
                    <i class="fa fa-save mr-1"></i> Guardar Cambios
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL AGREGAR NUEVA CUENTA -->
<div class="modal fade" id="modalNuevaCuenta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fa fa-plus-circle mr-2"></i>Agregar Nueva Cuenta
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form method="post" id="treeview_form">
                    @csrf
                    <div class="form-group">
                        <label for="padre_id" class="font-weight-bold">Cuenta Padre</label>
                        <select id="padre_id" name="padre_id" class="form-control" required>
                            <option value="">Seleccione una cuenta padre</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label for="cuenta_id_new" class="font-weight-bold">SKU / Código</label>
                            <input type="text" name="cuenta_id_new" id="cuenta_id_new" class="form-control" pattern="\d{2}\.\d{2}\.\d{2}\.\d{2}" title="El formato debe ser ##.##.##.##" placeholder="00.00.00.00" required>
                        </div>
                        <div class="form-group col-md-7">
                            <label for="ts_new" class="font-weight-bold">Tipo Servicio</label>
                            <select name="ts_new" id="ts_new" class="form-control" required>
                                <option value="MA">MATERIAL (MA)</option>
                                <option value="MO">MANO DE OBRA (MO)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="nombre_new" class="font-weight-bold">Nombre Material / Mano de Obra</label>
                        <input type="text" name="nombre_new" id="nombre_new" class="form-control" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="to_new" class="font-weight-bold">Tipo Orden</label>
                            <input type="text" name="to_new" id="to_new" class="form-control">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="af_new" class="font-weight-bold">Requiere Fotografía</label>
                            <select class="form-control" name="af_new" id="af_new">
                                <option value="SI">SI</option>
                                <option value="NO">NO</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label for="obs_new" class="font-weight-bold">Observaciones</label>
                        <textarea name="obs_new" id="obs_new" rows="2" class="form-control"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success" form="treeview_form">
                    <i class="fa fa-check mr-1"></i> Guardar Cuenta
                </button>
            </div>
        </div>
    </div>
</div>


<!-- 4. MODAL CARGA MASIVA HIJOS POR PADRE -->
<div class="modal fade" id="modalMasivopadre" tabindex="-1" role="dialog" aria-labelledby="modalMasivoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="modalMasivoLabel">
                    <i class="fa fa-upload mr-2"></i>Carga Masiva Hijos por Padres
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form action="{{ route('arbolmamo.importarhijospadres') }}" method="POST" enctype="multipart/form-data" id="form-masivo-padre">
                    @csrf
                    <div class="mb-3 text-center">
                        <a href="{{ route('arbolmamo.formetahijospadres') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-download mr-1"></i> Descargar Plantilla Excel
                        </a>
                    </div>

                    <div class="border rounded p-4 text-center bg-light">
                        <label for="archivohijospadres" class="btn btn-primary custom-upload-btn mb-2">
                            <i class="fa fa-folder-open mr-1"></i> Seleccionar Archivo
                        </label>
                        <input type="file" id="archivohijospadres" name="archivohijospadres" class="custom-file-input" onchange="mostrarNombrehijoPadre(this)" required>
                        <div id="nombre-archivohijospadres" class="text-muted small font-weight-bold mt-1">
                            Ningún archivo seleccionado
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="submit" form="form-masivo-padre" class="btn btn-success">
                    <i class="fa fa-cloud-upload mr-1"></i> Procesar y Subir
                </button>
            </div>
        </div>
    </div>
</div>

@endsection
@push('js')
<!-- Librerías JS únicas y en el orden correcto -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
<script src="{{ asset('js/bootstrap-treeview.js') }}"></script>


@if (session('success'))
<script>
    document.addEventListener("DOMContentLoaded", function() {
        Swal.fire('¡Éxito!', "{{ session('success') }}", 'success');
    });
</script>
@endif

<script>
let selectedNode = null;
let draggedNodeCid = null;

function mostrarNombrehijoPadre(input) {
    const nombre = input.files.length > 0 ? input.files[0].name : "Ningún archivo seleccionado";
    document.getElementById('nombre-archivohijospadres').textContent = nombre;
}

$(document).ready(function() {
let nodesMap = {};

// 1. CARGA RÁPIDA DEL ÁRBOL (SIN CONGELAR EL NAVEGADOR)
window.fill_treeview = function(cidToSelect = null) {
    $.ajax({
        url: "{{ route('fetchabrmomat') }}",
        dataType: "json",
        beforeSend: function() {
            $('#treeview').html('<div class="text-center py-5 text-primary"><i class="fa fa-spinner fa-spin fa-2x mb-2"></i><br>Cargando árbol...</div>');
        },
        success: function(data) {
            nodesMap = {};
            function indexarNodos(lista) {
                lista.forEach(n => {
                    if (n.Cid) nodesMap[n.Cid] = n;
                    if (n.id) nodesMap[n.id] = n;
                    if (n.nodes && n.nodes.length) indexarNodos(n.nodes);
                });
            }
            indexarNodos(data);

            // Renderizar iniciando en nivel 2 para que abra al instante
            $('#treeview').treeview({
                data: data,
                selectable: true,
                highlightSelected: true,
                showBorder: false,
                levels: cidToSelect ? 199 : 2, 
                expandIcon: 'fa fa-plus',
                collapseIcon: 'fa fa-minus',
                onNodeSelected: function(event, node) {
                    selectedNode = node;
                }
            });

            // Si venimos de editar/mover/crear, volvemos al nodo exacto
            if (cidToSelect && nodesMap[cidToSelect]) {
                let targetObj = nodesMap[cidToSelect];
                let textoBuscado = (targetObj.cuenta_id + '-' + targetObj.nombre).trim();

                setTimeout(() => {
                    let $el = $('#treeview .node-treeview').filter(function() {
                        let textoNodo = $(this).clone().find('.badge').remove().end().text().trim();
                        return textoNodo === textoBuscado;
                    }).first();

                    if ($el.length) {
                        $el.trigger('click');
                        $el[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }, 150);
            }
        },
        error: function(xhr) {
            Swal.fire('Error', 'No se pudo cargar el árbol: ' + xhr.responseText, 'error');
        }
    });
};

// 2. DRAG & DROP BAJO DEMANDA (CERO RETRASO AL INICIAR)
$(document).on('mouseenter', '#treeview .node-treeview', function() {
    let $node = $(this);

    if (!$node.data('ui-draggable')) {
        $node.draggable({
            helper: 'clone',
            cursor: 'move',
            revert: 'invalid',
            start: function(event, ui) {
                $(this).addClass('dragging-node');
                $(this).trigger('click');

                if (ui && ui.helper) {
                    ui.helper.css({ 'width': $(this).width() });
                    ui.helper.data('draggedNode', {
                        cid: selectedNode ? (selectedNode.Cid || selectedNode.id) : null,
                        text: $(this).clone().find('.badge').remove().end().text().trim()
                    });
                }
            },
            stop: function() {
                $(this).removeClass('dragging-node');
            }
        });
    }

    if (!$node.data('ui-droppable')) {
        $node.droppable({
            accept: '.node-treeview',
            hoverClass: 'drop-target',
            tolerance: 'pointer',
            drop: function(event, ui) {
                let draggedData = ui.helper ? ui.helper.data('draggedNode') : null;
                let targetText = $(this).clone().find('.badge').remove().end().text().trim();

                $(this).trigger('click');
                let targetCid = selectedNode ? (selectedNode.Cid || selectedNode.id) : null;

                if (!draggedData || !draggedData.cid || !targetCid || draggedData.cid == targetCid) return;

                Swal.fire({
                    title: 'Mover cuenta',
                    html: `¿Deseas mover <strong>${draggedData.text}</strong> dentro de <strong>${targetText}</strong>?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, mover',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        moveNode(draggedData.cid, targetCid);
                    }
                });
            }
        });
    }
});


    // 2. BUSCADOR Y CONTROLES DEL ÁRBOL
let searchTimer = null;
$('#input-search-tree').off('keyup').on('keyup', function() {
    clearTimeout(searchTimer);
    let pattern = $(this).val().trim();

    searchTimer = setTimeout(() => {
        if (pattern === '') {
            $('#treeview').treeview('clearSearch');
        } else {
            $('#treeview').treeview('search', [pattern, {
                ignoreCase: true,
                exactMatch: false,
                revealResults: true
            }]);
        }
    }, 300);
});


    $('#btn-clear-search').on('click', function() {
        $('#input-search-tree').val('');
        $('#treeview').treeview('clearSearch');
    });

    $('#btn-expand-all').on('click', function() {
        $('#treeview').treeview('expandAll', { silent: true });
    });

    $('#btn-collapse-all').on('click', function() {
        $('#treeview').treeview('collapseAll', { silent: true });
    });
    // 3. MENÚ CONTEXTUAL (CLIC DERECHO SIN ERRORES)
// 3. MENÚ CONTEXTUAL (CLIC DERECHO SIN ERROR DE "node does not exist")
$(document).on('contextmenu', '#treeview .node-treeview', function(e) {
    e.preventDefault();
    e.stopPropagation();

    // Usamos clic nativo en lugar de selectNode para evitar el error en bootstrap-treeview.js:525
    $(this).trigger('click');

    if (!selectedNode) return;

    console.log('Nodo seleccionado:', selectedNode);

    // Detectar y normalizar Tipo de Servicio ('MA' o 'MO')
    let rawTs = selectedNode.ts_edit || selectedNode.tipo_servicio || selectedNode.tiposervicio || selectedNode.ts || selectedNode.tipo || '';
    rawTs = String(rawTs).toUpperCase().trim();
    let normalizedTs = (rawTs === 'MO' || rawTs.includes('MANO')) ? 'MO' : 'MA';

    // Detectar y normalizar Fotografía ('SI' o 'NO')
    let rawAf = selectedNode.af_edit || selectedNode.fotografia || selectedNode.af || selectedNode.foto || 'NO';
    let normalizedAf = (String(rawAf).toUpperCase().trim() === 'SI' || rawAf == 1) ? 'SI' : 'NO';

    const $menu = $('#contextMenu');
    $menu.data('node-cid', selectedNode.Cid || selectedNode.id);
    $menu.data('node-nombre', selectedNode.nombre || selectedNode.text);
    $menu.data('node-cuenta', selectedNode.cuenta_id || selectedNode.cuenta);
    $menu.data('node-ts', normalizedTs);
    $menu.data('node-af', normalizedAf);
    $menu.data('node-to', selectedNode.to_edit || selectedNode.tipo_orden || selectedNode.to || '');
    $menu.data('node-obs', selectedNode.obs_edit || selectedNode.observaciones || selectedNode.obs || '');

    $menu.css({
        top: e.pageY + 'px',
        left: e.pageX + 'px',
        display: 'block'
    }).show();
});



    $(document).on('click', function(e) {
        if (!$(e.target).closest('#contextMenu').length) {
            $('#contextMenu').hide();
        }
    });

    function actualizarBadgeTipoServicio(valor) {
        let $badge = $('#badge_estado_actual');
        if (valor === 'MO') {
            $badge.removeClass('badge-info badge-primary').addClass('badge-warning').text('Actual: MANO DE OBRA (MO)');
        } else {
            $badge.removeClass('badge-info badge-warning').addClass('badge-primary').text('Actual: MATERIAL (MA)');
        }
    }

    $('#ts_edit').on('change', function() {
        actualizarBadgeTipoServicio($(this).val());
    });

    // Funciones universales para abrir y cerrar modales (Bootstrap 4, 5 o sin plugin)
    function abrirModal(modalId) {
        let el = document.getElementById(modalId);
        if (!el) return;

        if (typeof $.fn.modal === 'function') {
            $('#' + modalId).modal('show');
        } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(el).show();
        } else {
            el.classList.add('show');
            el.style.display = 'block';
            document.body.classList.add('modal-open');
        }
    }

    window.cerrarModal = function(modalId) {
        let el = document.getElementById(modalId);
        if (!el) return;

        if (typeof $.fn.modal === 'function') {
            $('#' + modalId).modal('hide');
        } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            let instance = bootstrap.Modal.getInstance(el);
            if (instance) instance.hide();
        } else {
            el.classList.remove('show');
            el.style.display = 'none';
            document.body.classList.remove('modal-open');
        }
    };

    // Cerrar modales con botones Cancelar / X
    $(document).on('click', '[data-dismiss="modal"], [data-bs-dismiss="modal"]', function() {
        let modalId = $(this).closest('.modal').attr('id');
        if (modalId) cerrarModal(modalId);
    });

    // Acciones del menú contextual
// Delegación global: garantiza que el clic en Editar, Nuevo o Eliminar siempre responda
$(document).on('click', '#contextMenu a', function(e) {
    e.preventDefault();
    e.stopPropagation();

    const action = $(this).attr('id');
    const $menu = $('#contextMenu');

    const cid = $menu.data('node-cid');
    const nombre = $menu.data('node-nombre');
    const cuenta = $menu.data('node-cuenta');
    const ts = $menu.data('node-ts') || 'MA';
    const af = $menu.data('node-af') || 'NO';
    const to = $menu.data('node-to') || '';
    const obs = $menu.data('node-obs') || '';

    console.log('Clic en menú:', action, 'CID:', cid);
    $menu.hide();

    if (action === 'editNode') {
        let nodo = selectedNode || nodesMap[cid] || {};
        let codigoTs = String(nodo.ts_edit || 'MA').toUpperCase().trim();
        let codigoAf = String(nodo.af_edit || 'NO').toUpperCase().trim();

        $('#cidValue_edit').text('ID Cuenta: ' + cid);
        $('#id_edit').val(cid);
        $('#cuenta_id_edit').val(nodo.cuenta_id || cuenta);
        $('#nombre_edit').val(nodo.nombre || nombre);
        $('#to_edit').val(nodo.to_edit || '');
        $('#obs_edit').val(nodo.obs_edit || '');

        // Destruir bootstrap-select si el layout lo aplicó automáticamente para evitar texto duplicado
        if ($('#ts_edit').parent().hasClass('bootstrap-select')) {
            $('#ts_edit').selectpicker('destroy');
        }
        if ($('#af_edit').parent().hasClass('bootstrap-select')) {
            $('#af_edit').selectpicker('destroy');
        }

        // Asignar los valores reales de la base de datos
        $('#ts_edit').val(codigoTs === 'MO' ? 'MO' : 'MA');
        $('#af_edit').val(codigoAf === 'SI' ? 'SI' : 'NO');

        if (typeof actualizarBadgeTipoServicio === 'function') {
            actualizarBadgeTipoServicio(codigoTs === 'MO' ? 'MO' : 'MA');
        }

        abrirModal('modalEditarCuenta');
    }

 else if (action === 'createChildNode') {
        $('#padre_id').val(cid).trigger('change');
        abrirModal('modalNuevaCuenta');

    } else if (action === 'deleteNode') {
        $('#cidValue_delete').text('ID Cuenta: ' + cid);
        $('#id_delete').val(cid);
        $('#cuenta_id_delete').val(cuenta);
        $('#nombre_delete').val(nombre);
        $('#ts_delete').val(ts === 'MO' ? 'MANO DE OBRA (MO)' : 'MATERIAL (MA)');
        $('#af_delete').val(af);
        $('#to_delete').val(to);
        $('#obs_delete').val(obs);
        abrirModal('modalDelete');
    }

});


    $('#createChildMasivaHijosPadres').on('click', function(e) {
        e.preventDefault();
        abrirModal('modalMasivopadre');
    });

    $(document).on('click', 'button[form="treeview_form_edita"]', function(e) {
    e.preventDefault();
    $('#treeview_form_edita').trigger('submit');
});

    // 4. ENVÍO DE FORMULARIOS AJAX (CON RETORNO AL NODO)
$(document).off('submit', '#treeview_form_edita').on('submit', '#treeview_form_edita', function(e) {
    e.preventDefault();
    let editedCid = $('#id_edit').val();
    let formData = $(this).serialize();

    console.log('Enviando edición:', formData); // Para verificar en consola (F12)

    $.ajax({
        url: "{{ route('abrmanoobra.update') }}",
        type: "POST",
        data: formData,
        success: function(response) {
            console.log('Respuesta update:', response);
            cerrarModal('modalEditarCuenta');
            Swal.fire('Actualizado', 'Cuenta actualizada correctamente.', 'success');
            fill_treeview(editedCid); // Recarga y vuelve al nodo editado
        },
        error: function(xhr) {
            console.error('Error al actualizar:', xhr.responseText);
            Swal.fire('Error (' + xhr.status + ')', xhr.responseText, 'error');
        }
    });
});

$(document).on('click', 'button[form="treeview_form"]', function(e) {
    e.preventDefault();
    $('#treeview_form').trigger('submit');
});

$(document).off('submit', '#treeview_form').on('submit', '#treeview_form', function(e) {
    e.preventDefault();
    let parentCid = $('#padre_id').val();

    $.ajax({
        url: "{{ route('abrmanoobra.add') }}",
        method: "POST",
        data: $(this).serialize(),
        success: function(response) {
            cerrarModal('modalNuevaCuenta');
            $('#treeview_form')[0].reset();
            Swal.fire('Guardado', 'Nueva cuenta agregada correctamente.', 'success');
            fill_treeview(parentCid);
            fill_parent_category();
        },
        error: function(xhr) {
            console.error('Error al guardar:', xhr.responseText);
            Swal.fire('Error (' + xhr.status + ')', xhr.responseText, 'error');
        }
    });
});


    $('#treeview_form_delete').on('submit', function(e) {
        e.preventDefault();
        let parentCid = selectedNode ? selectedNode.padre_id : null;

        $.ajax({
            url: "{{ route('abrmanoobra.delete') }}",
            type: "POST",
            data: $(this).serialize(),
            success: function(response) {
                $('#modalDelete').modal('hide');
                Swal.fire('Eliminado', 'Cuenta eliminada correctamente.', 'success');
                fill_treeview(parentCid);
                fill_parent_category();
            },
            error: function(xhr) {
                Swal.fire('Error', 'Hubo un problema al eliminar: ' + xhr.responseText, 'error');
            }
        });
    });

    // 5. CARGAR SELECT DE PADRES Y GENERAR SKU AUTOMÁTICO
    function fill_parent_category() {
        $.ajax({
            url: "{{ route('arbpadres') }}",
            method: "GET",
            success: function(data) {
                let options = '<option value="">Seleccione una cuenta padre</option>';
                data.forEach(function(cuenta) {
                    options += `<option value="${cuenta.id}">${cuenta.nombre}</option>`;
                });
                $('#padre_id').html(options);
            }
        });
    }

    $(document).on('change', '#padre_id', function() {
        let padreId = $(this).val();
        if (!padreId) return;

        $.ajax({
            url: "{{ route('abrmanoobra.generarNumeroCuenta') }}",
            method: "POST",
            data: {
                padre_id: padreId,
                _token: "{{ csrf_token() }}"
            },
            success: function(response) {
                if (response.nuevoNumeroCuenta) {
                    $('#cuenta_id_new').val(response.nuevoNumeroCuenta);
                }
            }
        });
    });

    // 6. DRAG & DROP PARA REORDENAR NODOS
    // 6. DRAG & DROP COMPATIBLE CON JQUERY UI
    function enableDragAndDrop() {
        $('.node-treeview').draggable({
            helper: 'clone',
            cursor: 'move',
            revert: 'invalid',
            start: function(event, ui) {
                $(this).addClass('dragging-node');
                // Seleccionamos el nodo al empezar a arrastrarlo para obtener su objeto exacto
                $(this).trigger('click');

                if (ui && ui.helper) {
                    ui.helper.css({ 'width': $(this).width() });
                    ui.helper.data('draggedNode', {
                        cid: selectedNode ? (selectedNode.Cid || selectedNode.id) : null,
                        text: $(this).text().trim()
                    });
                }
            },
            stop: function() {
                $(this).removeClass('dragging-node');
            }
        });

        $('.node-treeview').droppable({
            accept: '.node-treeview',
            hoverClass: 'drop-target',
            tolerance: 'pointer',
            drop: function(event, ui) {
                let draggedData = ui.helper ? ui.helper.data('draggedNode') : null;
                let targetText = $(this).text().trim();

                // Seleccionamos el nodo destino para obtener su Cid
                $(this).trigger('click');
                let targetCid = selectedNode ? (selectedNode.Cid || selectedNode.id) : null;

                if (!draggedData || !draggedData.cid || !targetCid || draggedData.cid == targetCid) return;

                Swal.fire({
                    title: 'Mover cuenta',
                    html: `¿Deseas mover <strong>${draggedData.text}</strong> dentro de <strong>${targetText}</strong>?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, mover',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        moveNode(draggedData.cid, targetCid);
                    }
                });
            }
        });
    }


    function moveNode(nodeCid, newParentCid) {
        $.ajax({
            url: "{{ route('abrmanoobra.move') }}",
            method: "POST",
            data: {
                node_id: nodeCid,
                new_parent_id: newParentCid,
                _token: "{{ csrf_token() }}"
            },
            beforeSend: function() {
                $('#treeview').append('<div class="loading-overlay">Moviendo cuenta...</div>');
            },
            success: function(response) {
                if (response.success) {
                    Swal.fire('Movido', 'Cuenta reubicada correctamente.', 'success');
                    fill_treeview(nodeCid);
                } else {
                    Swal.fire('Error', response.message || 'No se pudo mover la cuenta.', 'error');
                }
            },
            error: function(xhr) {
                Swal.fire('Error', 'Problema al mover: ' + xhr.responseText, 'error');
            },
            complete: function() {
                $('.loading-overlay').remove();
            }
        });
    }

    // Inicialización al cargar la página
    fill_treeview();
    fill_parent_category();
});
</script>
@endpush
