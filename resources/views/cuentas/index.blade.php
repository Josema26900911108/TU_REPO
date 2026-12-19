@extends('layouts.app')

@section('title', 'Árbol de Cuentas Contables')

@push('css')

<link rel="stylesheet" href="{{ asset('css/bootstrap-treeview.min.css') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">


<style>
    .custom-file-input { display: none; }
    .custom-upload-btn { cursor: pointer; }

    .treeview-container {
        width: 100%;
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

    .treeview .node-selected {
        background-color: #0d6efd !important;
        color: #ffffff !important;
        font-weight: 600;
        box-shadow: 0 2px 5px rgba(13, 110, 253, 0.3);
    }

    .treeview .node-selected .badge-dark {
        background-color: #ffffff !important;
        color: #0d6efd !important;
    }

    /* Drag & Drop */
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

    /* Menú Contextual */
    #contextMenu {
        background-color: #ffffff;
        border: 1px solid rgba(0,0,0,0.15);
        border-radius: 8px;
        box-shadow: 0 6px 16px rgba(0,0,0,0.15);
        z-index: 1050;
        display: none;
        position: absolute;
        min-width: 190px;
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
                
                <!-- 1. ENCABEZADO -->
                <div class="card-header bg-white py-3 border-bottom">
                    <div class="d-flex flex-wrap justify-content-between align-items-center">
                        <div class="mb-2 mb-md-0">
                            <h4 class="mb-0 text-primary font-weight-bold">
                                <i class="fa fa-sitemap mr-2"></i>Árbol de Cuentas Contables
                            </h4>
                            <small class="text-muted">Clic derecho sobre cualquier cuenta para gestionar o arrastra subcuentas para reubicarlas</small>
                        </div>
                        
                        <div class="d-flex flex-wrap align-items-center">
                            <button type="button" id="btn-nueva-raiz" class="btn btn-success btn-sm mr-1 mb-1">
                                <i class="fa fa-plus-circle mr-1"></i> Nueva Cuenta Raíz
                            </button>
                            <a href="{{ route('cuentas.formato') }}" class="btn btn-outline-secondary btn-sm mr-1 mb-1">
                                <i class="fa fa-download mr-1"></i> Descargar Formato CSV
                            </a>
                            <button type="button" id="btn-carga-masiva" class="btn btn-outline-primary btn-sm mr-1 mb-1">
                                <i class="fa fa-file-excel-o mr-1"></i> Carga Masiva CSV
                            </button>
                            <button type="button" id="btn-naturaleza" class="btn btn-outline-info btn-sm mb-1">
                                <i class="fa fa-info-circle mr-1"></i> Naturaleza Contable
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 2. BARRA DE BÚSQUEDA Y CONTROLES -->
                <div class="card-body bg-light border-bottom py-2">
                    <div class="row align-items-center">
                        <div class="col-md-6 mb-2 mb-md-0">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-white"><i class="fa fa-search text-muted"></i></span>
                                </div>
                                <input type="text" id="input-search-tree" class="form-control" placeholder="Buscar por nombre o código (ej. 01.01.03 o Caja)...">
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

                <!-- 3. CONTENEDOR DEL ÁRBOL -->
                <div class="card-body position-relative">
                    <div id="treeview" class="treeview treeview-container"></div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Menú Contextual -->
<ul id="contextMenu" class="dropdown-menu">
    <li>
        <a href="#" id="createChildNode" class="text-success">
            <i class="fa fa-plus-circle mr-2"></i>Nueva Subcuenta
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

<!-- MODAL AGREGAR NUEVA CUENTA (RAÍZ O HIJA) -->
<div class="modal fade" id="modalNuevaCuenta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="modalNuevaCuentaTitle">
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
                        <label for="padre_id" class="font-weight-bold">Cuenta Padre <small class="text-muted">(Dejar vacío para crear Cuenta Raíz)</small></label>
                        <select id="padre_id" name="padre_id" class="form-control">
                            <option value="">-- Ninguna (Cuenta Raíz) --</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label for="cuenta_id_new" class="font-weight-bold">Código / Fórmula</label>
                            <input type="text" name="cuenta_id_new" id="cuenta_id_new" class="form-control" pattern="^\d{2}(\.\d{2})*$" title="Formato válido: 01, 01.01, 01.01.01" placeholder="01 o 01.01.01" required>
                        </div>
                        <div class="form-group col-md-7">
                            <label for="nombre_new" class="font-weight-bold">Nombre de la Cuenta</label>
                            <input type="text" name="nombre_new" id="nombre_new" class="form-control" placeholder="Ej. ACTIVO o Caja General" required>
                        </div>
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

<!-- MODAL EDITAR CUENTA -->
<div class="modal fade" id="modalEditarCuenta" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fa fa-pencil-square-o mr-2"></i>Editar Cuenta Contable
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <small id="cidValue_edit" class="text-muted font-weight-bold d-block mb-3 pb-2 border-bottom">ID: -</small>

                <form method="post" id="treeview_form_edita">
                    @csrf
                    <input type="hidden" id="id_edit" name="id_edit">

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label for="cuenta_id_edit" class="font-weight-bold">Código / Fórmula</label>
                            <input type="text" name="cuenta_id_edit" id="cuenta_id_edit" class="form-control" pattern="^\d{2}(\.\d{2})*$" required>
                        </div>
                        <div class="form-group col-md-7">
                            <label for="nombre_edit" class="font-weight-bold">Nombre de la Cuenta</label>
                            <input type="text" name="nombre_edit" id="nombre_edit" class="form-control" required>
                        </div>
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

<!-- MODAL CARGA MASIVA CSV -->
<div class="modal fade" id="modalMasivoCuentas" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fa fa-upload mr-2"></i>Carga Masiva de Cuentas Contables
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small mb-3">
                    <strong>Instrucciones:</strong> Puedes subir cuentas raíz (sin <code>cuenta_padre</code>) y sus subcuentas en el mismo archivo, o agregar subcuentas a padres que ya existen. El sistema ordena y crea primero los padres automáticamente.
                </div>

                <form action="{{ route('cuentas.importar') }}" method="POST" enctype="multipart/form-data" id="form-masivo-cuentas">
                    @csrf
                    <div class="mb-3 text-center">
                        <a href="{{ route('cuentas.formato') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-download mr-1"></i> Descargar Formato CSV
                        </a>
                    </div>

                    <div class="border rounded p-4 text-center bg-light">
                        <label for="archivo_cuentas" class="btn btn-primary custom-upload-btn mb-2">
                            <i class="fa fa-folder-open mr-1"></i> Seleccionar Archivo CSV
                        </label>
                        <input type="file" id="archivo_cuentas" name="archivo_cuentas" accept=".csv,.txt" class="custom-file-input" onchange="mostrarNombreArchivo(this)" required>
                        <div id="nombre-archivo-cuentas" class="text-muted small font-weight-bold mt-1">
                            Ningún archivo seleccionado
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                <button type="submit" form="form-masivo-cuentas" class="btn btn-success">
                    <i class="fa fa-cloud-upload mr-1"></i> Procesar e Importar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL NATURALEZA CONTABLE -->
<div class="modal fade" id="confirmModalDetalles" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Naturaleza Contable según Cuenta Raíz</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <table class="table table-bordered table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Código</th>
                            <th>Tipo de Cuenta</th>
                            <th>Aumenta con</th>
                            <th>Disminuye con</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td><strong>01</strong></td><td>Activo</td><td>Debe (D)</td><td>Haber (H)</td></tr>
                        <tr><td><strong>02</strong></td><td>Pasivo</td><td>Haber (H)</td><td>Debe (D)</td></tr>
                        <tr><td><strong>03</strong></td><td>Capital</td><td>Haber (H)</td><td>Debe (D)</td></tr>
                        <tr><td><strong>04</strong></td><td>Ingresos</td><td>Haber (H)</td><td>Debe (D)</td></tr>
                        <tr><td><strong>05</strong></td><td>Gastos / Costos</td><td>Debe (D)</td><td>Haber (H)</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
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

@if (session('error'))
<script>
    document.addEventListener("DOMContentLoaded", function() {
        Swal.fire('Error', "{{ session('error') }}", 'error');
    });
</script>
@endif

<script>
let selectedNode = null;
let nodesMap = {};

function mostrarNombreArchivo(input) {
    const nombre = input.files.length > 0 ? input.files[0].name : "Ningún archivo seleccionado";
    document.getElementById('nombre-archivo-cuentas').textContent = nombre;
}

$(document).ready(function() {

    function abrirModal(modalId) {
        let el = document.getElementById(modalId);
        if (!el) return;
        if (typeof $.fn.modal === 'function') {
            $('#' + modalId).modal('show');
        } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(el).show();
        }
    }

    function cerrarModal(modalId) {
        let el = document.getElementById(modalId);
        if (!el) return;
        if (typeof $.fn.modal === 'function') {
            $('#' + modalId).modal('hide');
        } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            let instance = bootstrap.Modal.getInstance(el);
            if (instance) instance.hide();
        }
    }

    $(document).on('click', '[data-dismiss="modal"], [data-bs-dismiss="modal"]', function() {
        let modalId = $(this).closest('.modal').attr('id');
        if (modalId) cerrarModal(modalId);
    });

    // 1. CARGAR ÁRBOL CONTABLE
    window.fill_treeview = function(cidToSelect = null) {
        $.ajax({
            url: "{{ route('fetch2') }}",
            dataType: "json",
            beforeSend: function() {
                $('#treeview').html('<div class="text-center py-5 text-primary"><i class="fa fa-spinner fa-spin fa-2x mb-2"></i><br>Cargando catálogo contable...</div>');
            },
            success: function(data) {
                nodesMap = {};
                function indexarNodos(lista) {
                    lista.forEach(n => {
                        if (n.Cid) nodesMap[n.Cid] = n;
                        if (n.nodes && n.nodes.length) indexarNodos(n.nodes);
                    });
                }
                indexarNodos(data);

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

    // 2. DRAG & DROP (BLOQUEANDO NODOS RAÍZ)
    $(document).on('mouseenter', '#treeview .node-treeview', function() {
        let $node = $(this);

        if (!$node.data('ui-draggable')) {
            $node.draggable({
                helper: 'clone',
                cursor: 'move',
                revert: 'invalid',
                start: function(event, ui) {
                    $(this).trigger('click');

                    if (selectedNode && (selectedNode.es_raiz || selectedNode.padre_id === null)) {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'warning',
                            title: 'Los nodos raíz no pueden moverse dentro de otra cuenta.',
                            showConfirmButton: false,
                            timer: 2500
                        });
                        return false;
                    }

                    $(this).addClass('dragging-node');
                    if (ui && ui.helper) {
                        ui.helper.css({ 'width': $(this).width() });
                        ui.helper.data('draggedNode', {
                            cid: selectedNode ? selectedNode.Cid : null,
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
                    let targetCid = selectedNode ? selectedNode.Cid : null;

                    if (!draggedData || !draggedData.cid || !targetCid || draggedData.cid == targetCid) return;

                    Swal.fire({
                        title: 'Reubicar cuenta contable',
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

    function moveNode(nodeCid, newParentCid) {
        $.ajax({
            url: "{{ route('cuentas.move') }}",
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
                    Swal.fire('Movido', response.message, 'success');
                    fill_treeview(nodeCid);
                } else {
                    Swal.fire('Aviso', response.message, 'warning');
                }
            },
            error: function(xhr) {
                let msg = xhr.responseJSON ? xhr.responseJSON.message : xhr.responseText;
                Swal.fire('Error', msg, 'error');
            },
            complete: function() {
                $('.loading-overlay').remove();
            }
        });
    }

    // 3. BUSCADOR Y BOTONES DE EXPANSIÓN
    let searchTimer = null;
    $('#input-search-tree').on('keyup', function() {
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
        }, 250);
    });

    $('#btn-clear-search').on('click', function() {
        $('#input-search-tree').val('');
        $('#treeview').treeview('clearSearch');
    });

    $('#btn-expand-all').on('click', () => $('#treeview').treeview('expandAll', { silent: true }));
    $('#btn-collapse-all').on('click', () => $('#treeview').treeview('collapseAll', { silent: true }));

    // 4. BOTONES SUPERIORES
    $('#btn-nueva-raiz').on('click', function() {
        $('#modalNuevaCuentaTitle').html('<i class="fa fa-plus-circle mr-2"></i>Crear Nueva Cuenta Raíz');
        $('#padre_id').val('').trigger('change');
        abrirModal('modalNuevaCuenta');
    });

    $('#btn-carga-masiva').on('click', () => abrirModal('modalMasivoCuentas'));
    $('#btn-naturaleza').on('click', () => abrirModal('confirmModalDetalles'));

    // 5. MENÚ CONTEXTUAL
    $(document).on('contextmenu', '#treeview .node-treeview', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).trigger('click');
        if (!selectedNode) return;

        const $menu = $('#contextMenu');
        $menu.data('node-cid', selectedNode.Cid);
        $menu.data('node-nombre', selectedNode.nombre);
        $menu.data('node-cuenta', selectedNode.cuenta_id);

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

    $(document).on('click', '#contextMenu a', function(e) {
        e.preventDefault();
        const action = $(this).attr('id');
        const $menu = $('#contextMenu');
        const cid = $menu.data('node-cid');
        const nombre = $menu.data('node-nombre');
        const cuenta = $menu.data('node-cuenta');

        $menu.hide();

        if (action === 'createChildNode') {
            $('#modalNuevaCuentaTitle').html('<i class="fa fa-plus-circle mr-2"></i>Agregar Subcuenta');
            $('#padre_id').val(cid).trigger('change');
            abrirModal('modalNuevaCuenta');

        } else if (action === 'editNode') {
            $('#cidValue_edit').text('ID Cuenta: ' + cid);
            $('#id_edit').val(cid);
            $('#cuenta_id_edit').val(cuenta);
            $('#nombre_edit').val(nombre);
            abrirModal('modalEditarCuenta');

        } else if (action === 'deleteNode') {
            Swal.fire({
                title: '¿Eliminar cuenta?',
                html: `Vas a eliminar <strong>${cuenta} - ${nombre}</strong>.<br><small class="text-muted">Solo se permite si no tiene subcuentas hijas.</small>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    eliminarNodo(cid);
                }
            });
        }
    });

    function eliminarNodo(cid) {
        let parentCid = selectedNode ? selectedNode.padre_id : null;
        $.ajax({
            url: "{{ route('cuentas.delete') }}",
            method: "POST",
            data: { cid: cid, _token: "{{ csrf_token() }}" },
            success: function(response) {
                if (response.success) {
                    Swal.fire('Eliminado', response.message, 'success');
                    fill_treeview(parentCid);
                    fill_parent_category();
                } else {
                    Swal.fire('No permitido', response.message, 'warning');
                }
            },
            error: function(xhr) {
                let msg = xhr.responseJSON ? xhr.responseJSON.message : xhr.responseText;
                Swal.fire('Error', msg, 'error');
            }
        });
    }

    // 6. FORMULARIOS AJAX (CREAR Y EDITAR)
    function fill_parent_category() {
        $.ajax({
            url: "{{ route('padres') }}",
            method: "GET",
            success: function(data) {
                let options = '<option value="">-- Ninguna (Crear como Cuenta Raíz) --</option>';
                data.forEach(function(cuenta) {
                    options += `<option value="${cuenta.id}">${cuenta.nombre}</option>`;
                });
                $('#padre_id').html(options);
            }
        });
    }

    $(document).on('change', '#padre_id', function() {
        let padreId = $(this).val();
        $.ajax({
            url: "{{ route('cuentas.generarNumeroCuenta') }}",
            method: "POST",
            data: { padre_id: padreId, _token: "{{ csrf_token() }}" },
            success: function(response) {
                if (response.nuevoNumeroCuenta) {
                    $('#cuenta_id_new').val(response.nuevoNumeroCuenta);
                }
            }
        });
    });

    $('#treeview_form').on('submit', function(e) {
        e.preventDefault();
        let parentCid = $('#padre_id').val();
        $.ajax({
            url: "{{ route('cuentas.add') }}",
            method: "POST",
            data: $(this).serialize(),
            success: function(response) {
                cerrarModal('modalNuevaCuenta');
                $('#treeview_form')[0].reset();
                Swal.fire('Guardado', response.success, 'success');
                fill_treeview(parentCid || null);
                fill_parent_category();
            },
            error: function(xhr) {
                let msg = xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON.error : xhr.responseText;
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    $('#treeview_form_edita').on('submit', function(e) {
        e.preventDefault();
        let editedCid = $('#id_edit').val();
        $.ajax({
            url: "{{ route('update') }}",
            method: "POST",
            data: $(this).serialize(),
            success: function(response) {
                cerrarModal('modalEditarCuenta');
                Swal.fire('Actualizado', response.message, 'success');
                fill_treeview(editedCid);
                fill_parent_category();
            },
            error: function(xhr) {
                Swal.fire('Error', xhr.responseText, 'error');
            }
        });
    });

    // Inicializar
    fill_treeview();
    fill_parent_category();
});
</script>
@endpush
