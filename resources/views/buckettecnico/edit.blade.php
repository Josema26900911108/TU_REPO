@extends('layouts.app')

@section('title', 'Editar usuario')

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<link rel="stylesheet" href="{{ asset('css/bootstrap-treeview.min.css') }}">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">



<style>
    @media (max-width: 576px) {
    h1, .h1 {
        font-size: 1.5rem !important;
        line-height: 1.2;
    }
    .container-fluid {
        padding-left: 12px !important;
        padding-right: 12px !important;
    }
    /* Evita que el botón flotante MA/MO tape el contenido inferior */
    .btn-mamo-flotante, 
    button:has(.fa-plus) {
        margin-bottom: 12px;
    }
}

#preview { display: flex; flex-wrap: wrap; margin-top: 10px; gap: 10px; }
.photo-container { position: relative; display: inline-block; }
.photo-container img { max-width: 100px; border: 2px solid #ccc; border-radius: 5px; }
.btn-remove { position: absolute; top: 0; right: 0; background: red; color: white; border: none; border-radius: 50%; width: 25px; height: 25px; cursor: pointer; }

#tab-fotos-galeria {
    position: fixed;
    top: 50%;
    right: 0;
    transform: translateY(-50%);
    z-index: 99998;
    display: flex;
    align-items: center;
    cursor: pointer;
    transition: right 0.35s cubic-bezier(0.4, 0, 0.2, 1);
}
#tab-fotos-galeria.open { right: 380px; }
#tab-fotos-galeria .tab-handle {
    background: linear-gradient(180deg, #0d6efd, #0a58ca);
    color: #fff;
    padding: 18px 8px;
    border-radius: 8px 0 0 8px;
    writing-mode: vertical-rl;
    text-orientation: mixed;
    font-weight: bold;
    font-size: 13px;
    letter-spacing: 1px;
    box-shadow: -4px 0 12px rgba(0,0,0,0.25);
    user-select: none;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
}
#tab-fotos-galeria .tab-handle .badge {
    background: #ffc107;
    color: #000;
    border-radius: 50%;
    width: 22px;
    height: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    writing-mode: horizontal-tb;
}

#panel-fotos-galeria {
    position: fixed;
    top: 0;
    right: -380px;
    width: 380px;
    max-width: 100vw;
    height: 100vh;
    background: #fff;
    box-shadow: -8px 0 25px rgba(0,0,0,0.2);
    z-index: 99997;
    transition: right 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
#panel-fotos-galeria.open { right: 0; }
#panel-fotos-galeria .panel-header {
    background: #0d6efd;
    color: #fff;
    padding: 14px 18px;
    font-weight: bold;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
#panel-fotos-galeria .panel-body {
    flex: 1;
    overflow-y: auto;
    padding: 12px;
    background: #f5f7fa;
}


.galeria-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
.galeria-item { position: relative; overflow: hidden; max-width: 100%; border-radius: 6px; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,0.1); }
.galeria-item:hover { transform: scale(1.02); }
.galeria-item img { width: 100%; height: 110px; object-fit: cover; display: block; background-color: #e9ecef; }
.galeria-item .galeria-caption { font-size: 10px; padding: 4px 6px; color: #555; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.galeria-item .btn-edit-overlay { position: absolute; top: 4px; right: 4px; background: rgba(13, 110, 253, 0.9); color: #fff; border: none; border-radius: 50%; width: 26px; height: 26px; cursor: pointer; font-size: 13px; display: flex; align-items: center; justify-content: center; }
.galeria-item .btn-delete-foto {
    position: absolute;
    top: 4px;
    left: 4px;
    background: rgba(220, 53, 69, 0.92);
    color: #fff;
    border: none;
    border-radius: 50%;
    width: 26px;
    height: 26px;
    cursor: pointer;
    font-size: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 5;
}
.galeria-item .btn-delete-foto:hover {
    background: #bb2d3b;
}

#modalEditorFoto .canvas-wrapper { position: relative; background: #000; max-height: 65vh; overflow: auto; text-align: center; }
#canvasEditor { max-width: 100%; display: block; margin: 0 auto; cursor: crosshair; }
.overlay-toolbar { display: flex; flex-wrap: wrap; gap: 8px; padding: 10px; background: #f0f2f5; border-bottom: 1px solid #ddd; }
.overlay-toolbar button { flex: 1 1 45%; }
.overlay-text-box { position: absolute; color: #fff; text-shadow: 1px 1px 3px #000, -1px -1px 3px #000; font-weight: bold; font-size: 14px; user-select: none; padding: 2px 4px; cursor: move; border: 1px dashed transparent; }
.overlay-text-box:hover, .overlay-logo-box:hover { border-color: #ffc107; }
.overlay-logo-box { position: absolute; cursor: move; max-width: 90px; border: 1px dashed transparent; }
.overlay-brujula { position: absolute; cursor: move; width: 55px; height: 55px; }
#itemmanoobraamterial { width: 100%; white-space: normal; font-size: 14px; }
.treeview { 
    min-height: 20px; 
    padding: 19px; 
    margin-bottom: 20px; 
    background-color: #fbfbfb; 
    border: 1px solid #999; 
    border-radius: 4px; 
    box-shadow: inset 0 1px 1px rgba(0, 0, 0, 0.05); 
}
.treeview li { 
    list-style-type: none; 
    margin: 0; 
    padding: 10px 5px 0 5px; 
    position: relative;
    content-visibility: auto;
    contain-intrinsic-size: 0 38px;
}
.treeview li::before, 
.treeview li::after { 
    content: ''; 
    left: -20px; 
    position: absolute; 
    right: auto; 
}
.treeview li::before { 
    border-left: 1px solid #999; 
    bottom: 50px; 
    height: 100%; 
    top: 0; 
    width: 1px; 
}
.treeview li::after { 
    border-top: 1px solid #999; 
    height: 20px; 
    top: 25px; 
    width: 25px; 
}
.treeview li span:not(.glyphicon) { 
    border-radius: 5px; 
    display: inline-block; 
    padding: 4px 9px; 
    text-decoration: none; 
}
.treeview li.parent_li > span:not(.glyphicon) { 
    cursor: pointer; 
}
.treeview > ul > li::before, 
.treeview > ul > li::after { 
    border: 0; 
}
.treeview li:last-child::before { 
    height: 30px; 
}
/* Resaltado ligero sin recalcular todos los sub-nodos hijos en móviles */
.treeview li.parent_li > span:not(.glyphicon):hover { 
    background: #eee; 
    border: 1px solid #999; 
    padding: 3px 8px; 
    color: #000; 
}
.treeview .node-hidden { display: none !important; }

#contextMenu { background-color: white; border: 1px solid #ccc; z-index: 1000; display: none; position: absolute; }
#contextMenu li { list-style: none; padding: 8px 12px; }
#contextMenu li:hover { background-color: #f0f0f0; }

.floating-window { position: fixed !important; bottom: 5% !important; right: auto !important; top: auto !important; left: 5% !important; width: 300px; max-width: 85vw; height: 400px; max-height: 70vh; background-color: #ffffff; border: 1px solid #ccc; border-radius: 8px; box-shadow: 0 4px 25px rgba(0, 0, 0, 0.25); display: flex !important; visibility: visible !important; opacity: 1 !important; flex-direction: column; overflow: hidden; z-index: 99999 !important; transform: translate3d(0, 0, 0); transition: height 0.2s ease, width 0.2s ease; }
.window-header { padding: 10px 14px; background-color: #007bff; color: white; cursor: move; display: flex !important; justify-content: space-between !important; align-items: center !important; user-select: none; width: 100% !important; box-sizing: border-box !important; }
.window-controls { display: flex !important; gap: 6px; align-items: center !important; flex-shrink: 0 !important; margin-left: auto !important; }
.win-btn { background: rgba(255, 255, 255, 0.2); border: none; color: white; border-radius: 4px; width: 24px; height: 24px; cursor: pointer; font-weight: bold; }
.win-btn:hover { background: rgba(255, 255, 255, 0.4); }
.window-content { padding: 15px; flex-grow: 1; overflow-y: auto; }
.floating-window.minimized { height: 45px !important; width: 220px; max-width: 60vw; }
.floating-window.minimized .window-content, .floating-window.minimized .window-filters { display: none !important; }
.window-title-container { display: flex !important; align-items: center !important; gap: 8px; min-width: 0 !important; flex: 1 !important; font-weight: bold; font-family: sans-serif; }
.window-icon { font-size: 16px; flex-shrink: 0; }
.window-title-text { display: inline-block; max-width: 200px; opacity: 1; white-space: nowrap; overflow: hidden; transition: max-width 0.4s ease, opacity 0.3s ease, margin 0.4s ease; text-overflow: ellipsis !important; min-width: 0 !important; }
.floating-window.scrolled .window-title-text { max-width: 0px; opacity: 0; margin: 0; }
.floating-window.minimized.scrolled { width: 90px !important; }

.bootstrap-select, .bootstrap-select .dropdown-toggle, .select-buscador { width: 100% !important; max-width: 100% !important; }
.bootstrap-select .dropdown-menu { max-width: 100% !important; width: 100% !important; padding: 0 !important; margin: 5px 0 0 0 !important; border: 1px solid #dee2e6 !important; box-shadow: 0 4px 15px rgba(0,0,0,0.15) !important; border-radius: 8px !important; overflow-x: auto !important; }
.bootstrap-select .dropdown-menu::before { content: "CATÁLOGO DE MATERIALES DISPONIBLES"; display: block; background-color: #f8f9fa; color: #495057; font-weight: bold; font-size: 11px; text-align: center; padding: 8px; border-bottom: 2px solid #dee2e6; letter-spacing: 0.5px; }
.bootstrap-select .dropdown-menu li { border-bottom: 1px solid #edf2f7 !important; margin: 0 !important; padding: 0 !important; }
.bootstrap-select .dropdown-menu li:nth-child(even) { background-color: #fcfcfc !important; }
.bootstrap-select .dropdown-menu li a { display: block !important; padding: 12px 15px !important; text-align: center !important; color: #2d3748 !important; font-size: 13px !important; font-family: monospace, sans-serif !important; white-space: normal !important; word-break: break-word !important; }
.bootstrap-select .dropdown-menu li a:hover, .bootstrap-select .dropdown-menu li.selected a { background-color: #e2e8f0 !important; color: #1a202c !important; font-weight: bold !important; }
.bootstrap-select .bs-searchbox { padding: 10px !important; background-color: #ffffff !important; }
.bootstrap-select .bs-searchbox .form-control { border-radius: 20px !important; padding: 8px 15px !important; text-align: center !important; border: 1px solid #cbd5e0 !important; }

.btn-flotante-camara { position: fixed; bottom: 25px; right: 25px; width: 65px; height: 65px; background-color: #198754; color: white; border: none; border-radius: 50%; box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.3); z-index: 9999; display: flex; flex-direction: column; align-items: center; justify-content: center; font-size: 18px; cursor: pointer; transition: transform 0.2s ease, background-color 0.2s ease; }
.btn-flotante-camara:hover, .btn-flotante-camara:active { transform: scale(1.1); background-color: #157347; }
.btn-flotante-camara .icono-camara { margin-bottom: -4px; }
.btn-flotante-camara .icono-disquete { font-size: 14px; }
</style>
@endpush
@section('content')
{{-- ============================================================
     PESTAÑA FLOTANTE TIPO SEPARADOR DE LIBROS
     ============================================================ --}}
<div id="tab-fotos-galeria">
    <div class="tab-handle" onclick="toggleGaleriaFotos()">
        <span>📷 FOTOS</span>
        <span class="badge" id="contadorFotosGaleria">{{ count($fotosRegistradas ?? []) }}</span>
    </div>
</div>

<div id="panel-fotos-galeria">
    <div class="panel-header">
        <span>📸 Fotos de la Orden</span>
        <button type="button" class="btn-close btn-close-white" onclick="toggleGaleriaFotos()"></button>
    </div>
    <div class="panel-body">
        <div id="galeriaFotosGrid" class="galeria-grid"></div>
        <p id="galeriaVacia" class="text-center text-muted mt-4 d-none">
            Aún no hay fotos registradas para esta orden.
        </p>
    </div>
</div>

{{-- ============================================================
     MODAL EDITOR DE OVERLAYS
     ============================================================ --}}
<div class="modal fade" id="modalEditorFoto" data-bs-backdrop="static" tabindex="-1">
    <div class="modal-dialog modal-fullscreen-lg-down modal-xl modal-dialog-centered">
        <div class="modal-content">

            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title">✏️ Editar Fotografía (Logo · GPS · Hora · Brújula)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="overlay-toolbar">
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="agregarOverlay('logo')">
                    🏢 Logo Empresa
                </button>
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="agregarOverlay('gps')">
                    📍 Coordenadas GPS
                </button>
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="agregarOverlay('hora')">
                    🕒 Hora
                </button>
                <button type="button" class="btn btn-outline-primary btn-sm" onclick="agregarOverlay('brujula')">
                    🧭 Brújula
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm" id="btnModoDibujo" onclick="toggleModoDibujo()">
                    ✏️ Dibujar líneas: OFF
                </button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="deshacerUltimaLinea()">
                    ↩️ Deshacer trazo
                </button>
            </div>

            <div class="modal-body p-0">
                <div class="canvas-wrapper" id="canvasWrapper">
                    <img id="canvasEditor" src="" alt="Foto a editar">
                </div>
            </div>

            <div class="p-3 bg-light border-top">
                <label for="observacionesFoto" class="form-label fw-bold text-secondary mb-1">
                    <i class="fas fa-comment-dots"></i> Observaciones de la fotografía:
                </label>
                <textarea id="observacionesFoto" class="form-control" rows="2" placeholder="Ej. Se tomó foto del poste con daño..."></textarea>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" onclick="guardarOverlayFoto()">
                    💾 Guardar cambios
                </button>
            </div>

        </div>
    </div>
</div>
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">INVENTARIO DE ORDEN</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('tecnico.buckettecnico') }}">Técnicos</a></li>
        <li class="breadcrumb-item active">{{ $tecnico->nombre.' - '.$tecnico->codigo.' - '.$tecnico->especialidad }}</li>
        @php
            $id2 = $tecnico->id;
        @endphp
    </ol>

@if ($orden->Status == 'I' or $orden->Status == 'S')
    <button type="button" class="btn btn-warning btn-sm mb-2" onclick="recuperarCacheDesdeServidor()">
        <i class="fa-solid fa-cloud-arrow-down me-1"></i> Recuperar Materiales del Servidor
    </button>
@endif


    <ul id="contextMenu" class="dropdown-menu">
        <li><a href="#" id="editNode">Editar</a></li>
        <li><a href="#" id="deleteNode">Eliminar</a></li>
        <li><a href="#" id="createChildNode">Nuevo</a></li>
    </ul>

    <div class="card text-bg-light">
        <form id="formulario" action="{{ route('tecnico.operartrabajo', ['tecnico' => $tecnico, 'expediente' => $orden]) }}" method="POST" enctype="multipart/form-data">
            @method('POST')
            @csrf
            <div class="card-header">
                <p class="mb-0">Nota: Los usuarios son los que pueden ingresar al sistema</p>
            </div>

            <div class="card-body">
                <!-- Información de la orden -->
                <div class="row mb-4">
                    @foreach ([
                        'Orden' => $orden->Orden,
                        'Virtual' => $orden->virtual,
                        'Tipo Servicio' => $orden->Tipo_servicio,
                        'Tipo Orden' => $orden->Tipo_orden,
                        'Cliente' => $orden->NOMBRECLIENTE,
                        'Dirección' => $orden->DIRECCION,
                        'Autoriza' => $orden->AUTORIZA,
                        'TECNOLOGIA' => $orden->TECNOLOGIA,
                        'Área' => $orden->AREA,
                        'Fecha' => $orden->FECHAINSTALACION,
                        'Observaciones' => $orden->OBS,
                        'Siglas' => $orden->SIGLASCENTRAL
                    ] as $label => $value)
                        @php
                            $id3 = $orden->id;
                            $tipo_orden = $orden->Tipo_servicio;
                        @endphp
                        <div class="col-lg-3 col-form-label mb-2">
                            <div><strong>{{ $label }}:</strong> {{ $value }}</div>
                        </div>
                    @endforeach
                </div>

                <!-- Select Tecnología -->
                <div class="row mb-4">
                    <label for="itemtecnologia" class="col-lg-2 col-form-label">Seleccione Tecnología:</label>
                    <div class="col-lg-6">
                    <select name="itemtecnologia" id="itemtecnologia" class="form-control">
                        <option value="" disabled selected>Seleccione una opción</option>
                    </select>

                        <small id="error-itemtecnologia" class="text-danger d-none mt-1"></small>
                        @error('itemtecnologia')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>
                </div>

                <!-- Select Mano de Obra -->
                <div class="row mb-4">
                    <label for="itemmanoobra" class="col-lg-2 col-form-label">Seleccione Mano de Obra:</label>
                    <div class="col-lg-6">
                    <select name="itemmanoobra" id="itemmanoobra" class="form-control">
                        <option value="" disabled selected>Seleccione una opción</option>
                    </select>
                        @error('itemmanoobra')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>
                </div>

                <hr class="my-4">

                <!-- Sección de Asignación de Items -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white text-center fw-bold">
                        Asignado
                    </div>
                    <div class="card-body">
                        <div class="card-bt mb-2">
                            <button type="button" id="btn-qr" class="btn btn-success">
                                <svg xmlns="http://w3.org" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                    <rect x="1" y="1" width="4" height="4"/>
                                    <rect x="11" y="1" width="4" height="4"/>
                                    <rect x="1" y="11" width="4" height="4"/>
                                    <rect x="6" y="6" width="1" height="1"/>
                                    <rect x="8" y="6" width="1" height="1"/>
                                    <rect x="6" y="8" width="1" height="1"/>
                                    <rect x="8" y="8" width="1" height="1"/>
                                    <rect x="10" y="10" width="1" height="1"/>
                                    <rect x="12" y="8" width="1" height="1"/>
                                </svg>
                            </button>

                            <button type="button" id="btn-barra" class="btn btn-secondary">
                                <svg xmlns="http://w3.org" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                    <rect x="1" y="2" width="1" height="12"/>
                                    <rect x="3" y="2" width="2" height="12"/>
                                    <rect x="6" y="2" width="1" height="12"/>
                                    <rect x="8" y="2" width="2" height="12"/>
                                    <rect x="11" y="2" width="1" height="12"/>
                                    <rect x="13" y="2" width="2" height="12"/>
                                </svg>
                            </button>

                            <button type="button" id="btn-stop" class="btn btn-danger">
                                <svg xmlns="http://w3.org" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                    <rect x="2" y="2" width="12" height="12" rx="2"/>
                                    <rect x="5" y="5" width="6" height="6" fill="white"/>
                                </svg>
                            </button>
                        </div>

                        <div id="reader" style="width:100%"></div>
                        <div id="readerbarra" style="width:100%"></div>

                        <div class="row mb-3 justify-content-center">
                            <label for="SKU" class="form-label">SKU:</label>
                            <input type="text" name="SKU" id="SKU" class="form-control">
                        </div>

                        <input type="hidden" name="nodoSeleccionado" id="nodoSeleccionado">

                        <!-- Seleccione Item Optimizado para Pantallas Móviles -->
                        <div class="row mb-3 justify-content-center align-items-center">
                            <label for="itemmanoobraamterial" class="col-12 col-lg-2 col-form-label text-center text-lg-end mb-1 mb-lg-0">
                                <strong>Seleccione Item:</strong>
                            </label>
                            <div class="col-12 col-lg-6">
                                <input type="search" 
                                       id="buscador_item_material"
                                       class="form-control form-control-sm mb-1 filtro-combo-ligero" 
                                       data-target="#itemmanoobraamterial" 
                                       placeholder="🔍 Escriba para filtrar por descripción, serie o SKU...">
                                <select name="itemmanoobraamterial" id="itemmanoobraamterial" class="form-control">
                                    <option value="" selected>Seleccione un material o mano de obra</option>
                                </select>
                                <small id="error-item-js" class="text-danger d-none d-block text-center mt-1"></small>
                                @error('itemmanoobraamterial')
                                    <small class="text-danger d-block text-center mt-1">{{ '*'.$message }}</small>
                                @enderror
                            </div>
                        </div>

                        <div class="row mb-3 justify-content-center">
                            <div class="col-lg-8">
                                <label for="cantidad" class="form-label fw-bold">Cantidad:</label>
                                <input type="number" id="cantidad" name="cantidad" class="form-control mb-2" value="1" min="0.01" step="any">
                                <button type="button" id="btn_agregar" class="btn btn-success w-100">
                                    <i class="fa fa-plus"></i> Agregar
                                </button>
                            </div>
                        </div>

                        <div class="row mb-3 justify-content-center">
                            <div class="col-lg-8">
                                <label for="categoriafoto" class="form-label fw-bold d-block" style="display: block !important;">
                                    Categoría de la fotografía:
                                </label>
                                <input type="search" 
                                       id="buscador_categoria_foto"
                                       class="form-control form-control-sm mb-1 filtro-combo-ligero" 
                                       data-target="#categoriafoto" 
                                       placeholder="🔍 Escriba para filtrar categoría (ej. ONT, POSTE, MESH)...">
                                <select name="categoriafoto" id="categoriafoto" class="form-control mb-2" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
                                    <option value="" selected disabled>-- Seleccione Categoría --</option>
                                    <option value="RET_MIG_ANTES_CABLEADO_XDSL">ANTES CABLEADO XDSL RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_CABLEADO_XDSL">DESPUES CABLEADO XDSL RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_ANTES_EQUIPO_XDSL">ANTES EQUIPO XDSL RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_EQUIPO_XDSL">DESPUES EQUIPO XDSL RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_ANTES_CABLEADO_DTH">ANTES CABLEADO DTH RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_CABLEADO_DTH">DESPUES CABLEADO DTH RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_ANTES_EQUIPO_DTH">ANTES EQUIPO DTH RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_EQUIPO_DTH">DESPUES EQUIPO DTH RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_ANTES_CABLEADO_HFC">ANTES CABLEADO HFC RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_CABLEADO_HFC">DESPUES CABLEADO HFC RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_ANTES_EQUIPO_HFC">ANTES EQUIPO HFC RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_EQUIPO_HFC">DESPUES EQUIPO HFC RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_ANTES_CABLEADO_GPON">ANTES CABLEADO GPON RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_CABLEADO_GPON">DESPUES CABLEADO GPON RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_ANTES_EQUIPO_GPON">ANTES EQUIPO GPON RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_EQUIPO_GPON">DESPUES EQUIPO GPON RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_ANTES_CABLEADO_WTTx">ANTES CABLEADO WTTx RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_CABLEADO_WTTx">DESPUES CABLEADO WTTx RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_ANTES_EQUIPO_WTTx">ANTES EQUIPO WTTx RETIRO/MIGRACION</option>
                                    <option value="RET_MIG_DESPUES_EQUIPO_WTTx">DESPUES EQUIPO WTTx RETIRO/MIGRACION</option>
                                    <option value="MESH">MESH CONECTIVIDAD</option>
                                    <option value="UTP_INICIAL">UTP METRAJE INICIAL</option>
                                    <option value="UTP_FINAL">UTP METRAJE FINAL</option>
                                    <option value="DROP_INICIAL">DROP METRAJE INICIAL</option>
                                    <option value="DROP_FINAL">DROP METRAJE FINAL</option>
                                    <option value="CONECTOR_FAT">UTILIZACION DE CONECTOR POR FAT</option>
                                    <option value="CONECTOR_DAÑO_PRECONECTERIZADO">CONECTOR DAÑO PRECONECTERIZADO</option>
                                    <option value="SIN_UTP">INSTALACION DE EQUIPO SIN UTP</option>
                                    <option value="POSTE_ANTES">POSTE ANTES</option>
                                    <option value="POSTE_DESPUES">POSTE DESPUES</option>
                                    <option value="ANILLO_POSTES">ANILLO POSTES</option>
                                    <option value="CONECTIVIDAD">CONECTIVIDAD</option>
                                    <option value="SERIE">SERIE</option>
                                    <option value="PANORAMICA">PANORAMICA</option>
                                    <option value="MURO">MURO</option>
                                    <option value="TECHO">TECHO</option>
                                    <option value="ESQUINA">ESQUINA</option>
                                    <option value="ENTRE_CABLES">ENTRE CABLES</option>
                                    <option value="POSTE">POSTE</option>
                                    <option value="ANTENA_DTH">ANTENA DTH</option>
                                    <option value="MASTIL_DTH">MASTIL DTH</option>
                                    <option value="ANTENA_WTTx">ANTENA WTTx</option>
                                    <option value="MASTIL_WTTx">MASTIL WTTx</option>
                                    <option value="ANTENA">ANTENA</option>
                                    <option value="STB">STB</option>
                                    <option value="TELEFONO">TELEFONO</option>
                                    <option value="CPE">CPE</option>
                                    <option value="SMARTCARD">SMARTCARD</option>
                                    <option value="CPE_WTTX">CPE WTTX</option>
                                    <option value="OTT">OTT</option>
                                    <option value="ONT">ONT</option>
                                    <option value="SWITCH">SWITCH</option>
                                </select>

                                <button id="btnAbrirCamaraNativa" type="button" class="btn btn-primary w-100">
                                    📸 Activar Cámara Nativa
                                </button>
                                <input type="file" id="inputCamaraNativa" accept="image/jpeg, image/jpg" capture="environment" style="display: none;">
                                <small id="error-categoria" class="text-danger d-none mt-1"></small>
                                <div id="preview" class="mt-2"></div>
                            </div>
                        </div>
                    </div>
                </div>


                <!-- Tabla de Materiales Utilizados -->
                <div class="mb-4">
                    <h5 class="border-bottom pb-2 mb-3">Materiales utilizados</h5>
                    <div class="table-responsive">
                        <table class="table table-hover table-bordered w-100">
                            <thead class="table-text text-white bg-secondary">
                                <tr>
                                    <th>ID</th>
                                    <th class="text-white">Cantidad</th>
                                    <th class="text-white">Descripción</th>
                                    <th class="text-white">SKU</th>
                                    <th class="text-white">SERIE</th>
                                    <th class="text-white">ID TEC</th>
                                    <th class="text-white">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="detalle_tbody">
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Observaciones -->
                <div class="row mb-4">
                    <label for="obs" class="col-lg-2 col-form-label">Observaciones:</label>
                    <div class="col-lg-6">
                        <textarea name="obs" id="obs" class="form-control"></textarea>
                        @error('obs')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>
                </div>

                <!-- Botón para abrir el Modal de Firma -->
                <div class="row mb-4">
                    <div class="col-lg-6 offset-lg-2">
                        <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#modalFirma">
                            <i class="fas fa-pen me-2"></i> Capturar Firma del Cliente
                        </button>
                        <div id="vistaPreviaFirma" class="mt-3 text-center d-none">
                            <small class="text-muted d-block mb-1">Firma Cargada:</small>
                            <img id="imgFirma" src="" class="img-thumbnail" style="max-height: 120px;">
                        </div>
                        <input type="hidden" name="firma_base64" id="firma_base64">
                    </div>
                </div>

                <!-- Modal de Bootstrap Fullscreen Real -->
                <div class="modal fade" id="modalFirma" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalFirmaLabel" aria-hidden="true">
                    <div class="modal-dialog modal-fullscreen m-0 w-100 h-100" style="max-width: 100%;">
                        <div class="modal-content min-vh-100 border-0 rounded-0 d-flex flex-column">
                            <div class="modal-header bg-dark text-white border-0 rounded-0 py-3">
                                <h5 class="modal-title" id="modalFirmaLabel">
                                    <i class="fas fa-signature me-2"></i> Firma del Cliente
                                </h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body bg-light text-center d-flex flex-column flex-grow-1 p-2">
                                <p class="small text-muted mb-2">Por favor, firme dentro del recuadro blanco:</p>
                                <div class="wrapper-canvas border rounded bg-white shadow-sm flex-grow-1 w-100" style="position: relative;">
                                    <canvas id="canvasFirma" style="position: absolute; left: 0; top: 0; width: 100%; height: 100%; cursor: crosshair;"></canvas>
                                </div>
                            </div>
                            <div class="modal-footer d-flex justify-content-between border-0 rounded-0 bg-white py-3">
                                <button type="button" class="btn btn-secondary btn-lg" id="btnLimpiarFirma">
                                    <i class="fas fa-eraser me-1"></i> Limpiar
                                </button>
                                <div>
                                    <button type="button" class="btn btn-outline-secondary btn-lg me-2" data-bs-dismiss="modal">Cancelar</button>
                                    <button type="button" class="btn btn-success btn-lg" id="btnGuardarFirma">
                                        <i class="fas fa-check me-1"></i> Confirmar Firma
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <input type="hidden" name="estatus" id="estatus_input" value="">
            <input type="hidden" name="id_tecnico" id="id_tecnico" value="{{ $tecnico->id }}">

            @if ($orden->Status == 'I' or $orden->Status == 'S')
                <div class="card-footer text-center">
                    <button type="button" onclick="prepareForm('I','I')" class="btn btn-primary">Actualizar</button>
                </div>
            @endif

            @if ($orden->Status == 'S')
                <div class="card-footer text-center">
                    <button type="button" onclick="prepareForm('S','S')" class="btn btn-success">Cerrar y Guardar</button>
                </div>
            @endif
        </form>
    </div>

    <!-- Ventana Flotante (Inicia minimizada) -->
    <div id="floating-window" class="floating-window minimized">
        <div id="window-header" class="window-header">
            <div class="window-title-container">
                <span class="window-icon">🧱🛠️</span>
                <span id="window-title-text" class="window-title-text">MA/MO</span>
            </div>
            <div class="window-controls">
                <button id="btn-minimize" type="button" class="win-btn">+</button>
            </div>
        </div>

        <div class="window-filters" style="padding: 8px; display: flex; gap: 5px; background: #f5f5f5; border-bottom: 1px solid #ddd;">
            <input type="search" id="tree-search" class="form-control form-control-sm" placeholder="Buscar material o SKU..." style="flex: 1; padding: 4px 8px; font-size: 13px;">
            <button type="button" id="btn-sort-tree" class="btn btn-sm btn-secondary" data-order="asc" title="Ordenar" style="padding: 4px 8px;">
                Sort <span id="sort-icon">↑</span>
            </button>
        </div>

        <div id="window-content" class="window-content">
            <div id="treeview-seleccionar" class="treeview">
                <ul>
                    <li>Nodo Raíz</li>
                </ul>
            </div>
        </div>
    </div>

    <button type="button" id="btnLimpiarSincronizar" class="btn btn-warning mt-2">
        <i class="fa-solid fa-rotate"></i> Limpiar Caché y Sincronizar
    </button>
</div>
@endsection

<!-- BOTÓN FLOTANTE HTML -->
<button id="btnGuardarFotoContinuar" type="button" class="btn-flotante-camara" title="Guardar Foto y Agregar Otra">
    <span class="icono-camara">📸</span>
    <span class="icono-disquete">💾</span>
</button>

@push('js')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Bootstrap Treeview -->
<script src="{{ asset('js/bootstrap-treeview.js') }}"></script>
<!-- jQuery UI -->
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<!-- Agrega esto en tu vista Blade antes de tu script -->
<script src="https://cloudflare.com"></script>

<script src="https://cdn.jsdelivr.net/npm/signature_pad@5.1.3/dist/signature_pad.umd.min.js" crossorigin="anonymous"></script>

<script>
// =========================================================================
// 1. VARIABLES GLOBALES
// =========================================================================
let FOTOS_REGISTRADAS = {{ Illuminate\Support\Js::from($fotosRegistradas ?? []) }};
let fotoActualEditor = null;
let escuchandoBrujula = false;
let gpsActual = { lat: null, lng: null };
let horaActual = null;
let overlaysActivos = [];
window.LOGO_TIENDA = "{{ isset($Tienda) && $Tienda->logo ? 'data:image/png;base64,' . $Tienda->logo : asset('img/logo-empresa.png') }}";

let modoDibujoActivo = false;
let dibujando = false;
let trazosActivos = [];
let trazoActual = null;
let canvasDibujo = null;
let ctxDibujo = null;
let fueArrastrado = false;
const PUEDE_BORRAR_FOTO = @json(auth()->user()->can('borrar_foto'));


// =========================================================================
// 2. PUENTE TÁCTIL PARA JQUERY UI (.draggable + doble toque en móvil)
// =========================================================================
(function ($) {
    if (typeof $.ui === 'undefined' || !$.ui.mouse) return;
    if (!$.support.touch) {
        $.support.touch = 'ontouchend' in document;
    }
    if (!$.support.touch) return;

    const mouseProto = $.ui.mouse.prototype;
    const _mouseInit = mouseProto._mouseInit;
    const _mouseDestroy = mouseProto._mouseDestroy;
    let touchHandled = false;
    let ultimoToqueTap = 0;
    let ultimoElementoTap = null;

    function simulateMouseEvent(event, simulatedType) {
        if (event.originalEvent.touches.length > 1) return;
        if (event.cancelable) event.preventDefault();
        const touch = event.originalEvent.changedTouches[0];
        const simulatedEvent = document.createEvent('MouseEvents');
        simulatedEvent.initMouseEvent(
            simulatedType, true, true, window, 1,
            touch.screenX, touch.screenY, touch.clientX, touch.clientY,
            false, false, false, false, 0, null
        );
        event.target.dispatchEvent(simulatedEvent);
    }

    mouseProto._touchStart = function (event) {
        if (touchHandled || !this._mouseCapture(event.originalEvent.changedTouches[0])) return;
        touchHandled = true;
        this._touchMoved = false;
        simulateMouseEvent(event, 'mouseover');
        simulateMouseEvent(event, 'mousemove');
        simulateMouseEvent(event, 'mousedown');
    };

    mouseProto._touchMove = function (event) {
        if (!touchHandled) return;
        this._touchMoved = true;
        simulateMouseEvent(event, 'mousemove');
    };

    mouseProto._touchEnd = function (event) {
        if (!touchHandled) return;
        simulateMouseEvent(event, 'mouseup');
        simulateMouseEvent(event, 'mouseout');

        if (!this._touchMoved) {
            simulateMouseEvent(event, 'click');
            const ahora = Date.now();
            const elementoActual = this.element[0];

            if (ultimoElementoTap === elementoActual && (ahora - ultimoToqueTap) < 350) {
                ultimoToqueTap = 0;
                ultimoElementoTap = null;
                touchHandled = false;
                $(elementoActual).trigger('dblclick');
                return;
            }
            ultimoToqueTap = ahora;
            ultimoElementoTap = elementoActual;
        } else {
            ultimoToqueTap = 0;
            ultimoElementoTap = null;
        }
        touchHandled = false;
    };

    mouseProto._mouseInit = function () {
        this.element.on({
            touchstart: $.proxy(this, '_touchStart'),
            touchmove: $.proxy(this, '_touchMove'),
            touchend: $.proxy(this, '_touchEnd')
        });
        _mouseInit.call(this);
    };

    mouseProto._mouseDestroy = function () {
        this.element.off({
            touchstart: $.proxy(this, '_touchStart'),
            touchmove: $.proxy(this, '_touchMove'),
            touchend: $.proxy(this, '_touchEnd')
        });
        _mouseDestroy.call(this);
    };
})(jQuery);

// =========================================================================
// 3. CANVAS DE DIBUJO LIBRE (LÍNEAS SOBRE LA FOTO)
// =========================================================================
function inicializarCanvasDibujo(trazosGuardados) {
    const $wrapper = $('#canvasWrapper');
    if ($wrapper.length === 0) return;

    if ($wrapper.css('position') === 'static') {
        $wrapper.css('position', 'relative');
    }

    $('#canvasDibujoOverlay').remove();

    const ancho = $wrapper.width() || $wrapper.find('img').width() || 600;
    const alto = $wrapper.height() || $wrapper.find('img').height() || 400;

    canvasDibujo = document.createElement('canvas');
    canvasDibujo.id = 'canvasDibujoOverlay';
    canvasDibujo.width = ancho;
    canvasDibujo.height = alto;

    $(canvasDibujo).css({
        position: 'absolute',
        top: '0px',
        left: '0px',
        width: '100%',
        height: '100%',
        zIndex: 50,
        pointerEvents: modoDibujoActivo ? 'auto' : 'none',
        touchAction: 'none',
        cursor: 'crosshair'
    });

    $wrapper.append(canvasDibujo);
    ctxDibujo = canvasDibujo.getContext('2d');
    trazosActivos = Array.isArray(trazosGuardados) ? trazosGuardados : [];

    registrarEventosDibujo();
    redibujarTodosLosTrazos();
}
function toggleModoDibujo() {
    if (!canvasDibujo || !document.getElementById('canvasDibujoOverlay')) {
        inicializarCanvasDibujo(trazosActivos);
    }

    const rect = canvasDibujo.getBoundingClientRect();
    if (rect.width > 0 && rect.height > 0 && (canvasDibujo.width !== Math.round(rect.width))) {
        canvasDibujo.width = Math.round(rect.width);
        canvasDibujo.height = Math.round(rect.height);
        redibujarTodosLosTrazos();
    }

    modoDibujoActivo = !modoDibujoActivo;
    const $btn = $('#btnModoDibujo');

    if (modoDibujoActivo) {
        $btn.removeClass('btn-outline-danger').addClass('btn-danger').text('✏️ Dibujar líneas: ON');
        $(canvasDibujo).css('pointer-events', 'auto');
    } else {
        $btn.removeClass('btn-danger').addClass('btn-outline-danger').text('✏️ Dibujar líneas: OFF');
        $(canvasDibujo).css('pointer-events', 'none');
    }
}

function registrarEventosDibujo() {
    const obtenerPos = function(e) {
        const rect = canvasDibujo.getBoundingClientRect();
        const toque = (e.touches && e.touches.length > 0) ? e.touches[0] : e;
        return {
            x: (toque.clientX - rect.left) / rect.width,
            y: (toque.clientY - rect.top) / rect.height
        };
    };

    const iniciar = function(e) {
        if (!modoDibujoActivo) return;
        if (e.cancelable) e.preventDefault();
        e.stopPropagation();

        dibujando = true;
        const pt = obtenerPos(e);
        trazoActual = { color: '#ff3b30', grosor: 3, puntos: [pt] };
        trazosActivos.push(trazoActual);
        redibujarTodosLosTrazos();
    };

    const mover = function(e) {
        if (!dibujando || !modoDibujoActivo || !trazoActual) return;
        if (e.cancelable) e.preventDefault();
        e.stopPropagation();

        const pt = obtenerPos(e);
        trazoActual.puntos.push(pt);
        redibujarTodosLosTrazos();
    };

    const terminar = function() {
        dibujando = false;
        trazoActual = null;
    };

    canvasDibujo.addEventListener('mousedown', iniciar);
    canvasDibujo.addEventListener('mousemove', mover);
    window.addEventListener('mouseup', terminar);

    canvasDibujo.addEventListener('touchstart', iniciar, { passive: false });
    canvasDibujo.addEventListener('touchmove', mover, { passive: false });
    window.addEventListener('touchend', terminar);
}

function redibujarTodosLosTrazos() {
    if (!ctxDibujo || !canvasDibujo) return;
    ctxDibujo.clearRect(0, 0, canvasDibujo.width, canvasDibujo.height);

    for (let t = 0; t < trazosActivos.length; t++) {
        const trazo = trazosActivos[t];
        if (!trazo.puntos || trazo.puntos.length === 0) continue;

        ctxDibujo.beginPath();
        ctxDibujo.strokeStyle = trazo.color || '#ff3b30';
        ctxDibujo.lineWidth = trazo.grosor || 3;
        ctxDibujo.lineCap = 'round';
        ctxDibujo.lineJoin = 'round';

        const p0 = trazo.puntos[0];
        ctxDibujo.moveTo(p0.x * canvasDibujo.width, p0.y * canvasDibujo.height);

        for (let i = 1; i < trazo.puntos.length; i++) {
            const p = trazo.puntos[i];
            ctxDibujo.lineTo(p.x * canvasDibujo.width, p.y * canvasDibujo.height);
        }
        ctxDibujo.stroke();
    }
}

function deshacerUltimaLinea() {
    trazosActivos.pop();
    redibujarTodosLosTrazos();
}

$('#modalEditorFoto').on('shown.bs.modal', function() {
    inicializarCanvasDibujo(trazosActivos);
});

// =========================================================================
// 4. GALERÍA LATERAL DE FOTOS (BLINDADA CONTRA BUCLE INFINITO)
// =========================================================================
function toggleGaleriaFotos() {
    $('#tab-fotos-galeria').toggleClass('open');
    $('#panel-fotos-galeria').toggleClass('open');
}

const SVG_FALLBACK_GALERIA = "data:image/svg+xml,%3Csvg xmlns='http://w3.org' width='150' height='110' viewBox='0 0 150 110'%3E%3Crect fill='%23e9ecef' width='150' height='110'/%3E%3Ctext fill='%236c757d' font-family='sans-serif' font-size='12' x='50%25' y='50%25' text-anchor='middle' dy='.3em'%3ESin imagen%3C/text%3E%3C/svg%3E";

    // Delegación única para la galería (evita acumular cientos de listeners)
    $('#galeriaFotosGrid').on('click', 'img', function () {
        Swal.fire({ imageUrl: this.src, imageAlt: this.alt, showCloseButton: true, showConfirmButton: false, width: '90%' });
    });

    $('#galeriaFotosGrid').on('click', '.btn-edit-overlay', function (e) {
        e.stopPropagation();
        e.preventDefault();
        const idFoto = $(this).closest('.galeria-item').data('id');
        const fotoObj = FOTOS_REGISTRADAS.find(f => f.id == idFoto);
        if (fotoObj) abrirEditorFoto(fotoObj);
    });

    $('#galeriaFotosGrid').on('click', '.btn-delete-foto', function (e) {
    e.stopPropagation();
    e.preventDefault();
    const idFoto = $(this).closest('.galeria-item').data('id');
    confirmarEliminarFoto(idFoto);
});

function confirmarEliminarFoto(idFoto) {
    Swal.fire({
        title: '¿Eliminar fotografía?',
        text: 'Esta acción borrará permanentemente la imagen de la nube y de la orden. ¿Estás seguro?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, borrar fotografía',
        cancelButtonText: 'Cancelar',
        allowOutsideClick: false
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Eliminando...',
                text: 'Borrando fotografía del servidor y de la nube',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            let urlEliminar = "{{ route('expediente.foto.eliminar', ['id' => ':id']) }}".replace(':id', idFoto);

            $.ajax({
                url: urlEliminar,
                method: 'DELETE',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function (resp) {
                    Swal.close();
                    // Eliminar de la lista local y refrescar galería al instante
                    FOTOS_REGISTRADAS = FOTOS_REGISTRADAS.filter(f => f.id != idFoto);
                    renderizarGaleriaFotos();

                    Swal.fire({
                        icon: 'success',
                        title: 'Eliminada',
                        text: resp.message || 'La fotografía se eliminó correctamente.',
                        timer: 1600,
                        showConfirmButton: false
                    });
                },
                error: function (xhr) {
                    Swal.fire(
                        'Error',
                        xhr.responseJSON && xhr.responseJSON.message
                            ? xhr.responseJSON.message
                            : 'No se pudo eliminar la fotografía.',
                        'error'
                    );
                }
            });
        }
    });
}


function renderizarGaleriaFotos() {
    const $grid = $('#galeriaFotosGrid');

    if (!FOTOS_REGISTRADAS || FOTOS_REGISTRADAS.length === 0) {
        $grid.empty();
        $('#galeriaVacia').removeClass('d-none');
        $('#contadorFotosGaleria').text('0');
        return;
    }

    $('#galeriaVacia').addClass('d-none');
    $('#contadorFotosGaleria').text(FOTOS_REGISTRADAS.length);

    let htmlAcumulado = '';
    for (let i = 0; i < FOTOS_REGISTRADAS.length; i++) {
        const foto = FOTOS_REGISTRADAS[i];
        let url = foto.fotografia || '';
        if (url && !url.startsWith('http')) {
            url = "{{ asset('storage') }}/" + url.replace(/\\/g, '/');
        } else if (!url) {
            url = SVG_FALLBACK_GALERIA;
        }
        const nombre = (foto.fotografia || 'foto').split('/').pop();

        const btnBorrarHtml = PUEDE_BORRAR_FOTO
            ? '<button type="button" class="btn-delete-foto" title="Eliminar fotografía">🗑️</button>'
            : '';

        htmlAcumulado +=
            '<div class="galeria-item" data-id="' + foto.id + '">' +
                '<img src="' + url + '" alt="' + nombre + '" loading="lazy" onerror="this.onerror=null;this.src=\'' + SVG_FALLBACK_GALERIA + '\';">' +
                btnBorrarHtml +
                '<button type="button" class="btn-edit-overlay" title="Editar overlays">✏️</button>' +
                '<div class="galeria-caption">' + nombre + '</div>' +
            '</div>';
    }

    $grid.html(htmlAcumulado);
}


function recargarGaleriaFotos() {
    $.ajax({
        url: "{{ route('expediente.fotos.listar', ['orden' => $orden->Orden]) }}",
        method: 'GET',
        cache: false,
        success: function(nuevasFotos) {
            if (Array.isArray(nuevasFotos)) {
                FOTOS_REGISTRADAS = nuevasFotos;
                renderizarGaleriaFotos();
            }
        }
    });
}

// =========================================================================
// 5. EDITOR DE OVERLAYS Y LÍNEAS
// =========================================================================
function abrirEditorFoto(foto) {
    fotoActualEditor = foto;
    overlaysActivos = [];
    trazosActivos = [];
    modoDibujoActivo = false;
    $('#btnModoDibujo').removeClass('btn-danger').addClass('btn-outline-danger').text('✏️ Dibujar líneas: OFF');

    gpsActual = { lat: null, lng: null };
    horaActual = null;

    let meta = foto.meta_data || {};
    if (typeof meta === 'string') {
        try { meta = JSON.parse(meta); } catch(e) { meta = {}; }
    }

    $('#observacionesFoto').val(meta.observaciones || '');

    if (meta.ubicacion) {
        gpsActual = { lat: meta.ubicacion.lat, lng: meta.ubicacion.lng };
    }
    horaActual = meta.fecha_hora || null;

    if (meta.overlays && Array.isArray(meta.overlays)) {
        overlaysActivos = meta.overlays;
    }
    if (meta.lineas && Array.isArray(meta.lineas)) {
        trazosActivos = meta.lineas;
    }

    $('#canvasWrapper .overlay-text-box, #canvasWrapper .overlay-logo-box, #canvasWrapper .overlay-brujula, #canvasDibujoOverlay').remove();

    const $img = $('#canvasEditor');
    let url = foto.fotografia || '';
    if (!url.startsWith('http')) {
        url = url.replace(/\\/g, '/');
        url = "{{ asset('storage') }}/" + url;
    }
    $img.attr('src', url);

    $img.off('load').on('load', function () {
        setTimeout(function() {
            overlaysActivos.forEach(function(ov) { crearOverlayDOM(ov); });
            inicializarCanvasDibujo(trazosActivos);
        }, 80);
    });

    $('#modalEditorFoto').modal('show');
}

function agregarOverlay(tipo) {
    let nuevo = null;
    const generarUUID = function() {
        return 'ov-' + Date.now().toString(36) + '-' + Math.random().toString(36).substring(2, 7);
    };

    if (tipo === 'logo') {
        nuevo = {
            tipo: 'logo',
            src: window.LOGO_TIENDA,
            x: 10, y: 10,
            w: 80,
            uuid: generarUUID()
        };
    }
    else if (tipo === 'gps') {
        nuevo = {
            tipo: 'texto',
            contenido: '📍 Obteniendo GPS...',
            x: 10, y: 20,
            fontSize: 14,
            uuid: generarUUID()
        };

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(pos) {
                    gpsActual.lat = pos.coords.latitude;
                    gpsActual.lng = pos.coords.longitude;
                    nuevo.contenido = '📍 ' + gpsActual.lat.toFixed(6) + ', ' + gpsActual.lng.toFixed(6);
                    $('#canvasWrapper .overlay-text-box[data-uuid="' + nuevo.uuid + '"]').text(nuevo.contenido);
                },
                function() {
                    nuevo.contenido = '📍 GPS no disponible';
                    $('#canvasWrapper .overlay-text-box[data-uuid="' + nuevo.uuid + '"]').text('📍 GPS no disponible');
                },
                { enableHighAccuracy: true, timeout: 8000 }
            );
        }
    }
    else if (tipo === 'hora') {
        const ahora = new Date();
        horaActual = ahora.toLocaleString('es-GT');
        const fechaHoraStr = '🕒 ' + ahora.toLocaleDateString('es-GT') + ' ' + ahora.toLocaleTimeString('es-GT');

        nuevo = {
            tipo: 'texto',
            contenido: fechaHoraStr,
            x: 10, y: 40,
            fontSize: 14,
            uuid: generarUUID()
        };
    }
    else if (tipo === 'brujula') {
        if (typeof DeviceOrientationEvent !== 'undefined' && typeof DeviceOrientationEvent.requestPermission === 'function') {
            DeviceOrientationEvent.requestPermission()
                .then(function(permissionState) {
                    if (permissionState === 'granted') {
                        iniciarBrujula();
                    } else {
                        Swal.fire('Permiso denegado', 'No se puede mostrar la brújula sin permiso.', 'warning');
                    }
                })
                .catch(console.error);
        } else {
            iniciarBrujula();
        }

        nuevo = {
            tipo: 'brujula',
            grados: 0,
            x: 10, y: 60,
            w: 55,
            uuid: generarUUID()
        };
    }

    if (!nuevo) return;
    overlaysActivos.push(nuevo);
    crearOverlayDOM(nuevo);
}
function iniciarBrujula() {
    if (escuchandoBrujula) return;
    escuchandoBrujula = true;

    if ('ondeviceorientationabsolute' in window) {
        window.addEventListener('deviceorientationabsolute', manejarOrientacion, true);
    } else if ('ondeviceorientation' in window) {
        window.addEventListener('deviceorientation', manejarOrientacion, true);
    }
}

function manejarOrientacion(event) {
    let grados = null;
    if (event.webkitCompassHeading !== undefined) {
        grados = event.webkitCompassHeading;
    } else if (event.alpha !== null) {
        grados = 360 - event.alpha;
    }

    if (grados === null) return;

    const orientacionPantalla = (screen.orientation && screen.orientation.angle) || window.orientation || 0;
    grados = (grados + orientacionPantalla) % 360;

    overlaysActivos.forEach(function(ov) {
        if (ov.tipo === 'brujula') {
            ov.grados = Math.round(grados);
            $('#canvasWrapper .overlay-brujula[data-uuid="' + ov.uuid + '"] svg g')
                .attr('transform', 'rotate(' + ov.grados + ', 50, 50)');
        }
    });
}

function crearOverlayDOM(ov) {
    const $wrapper = $('#canvasWrapper');
    let $el;

    if (ov.tipo === 'logo') {
        $el = $('<img class="overlay-logo-box" draggable="false">');
        $el.attr('src', ov.src || window.LOGO_TIENDA)
           .attr('data-uuid', ov.uuid)
           .on('error', function() { $(this).css('background', '#ccc'); });
        $el.css({ left: ov.x + 'px', top: ov.y + 'px', width: (ov.w || 80) + 'px', zIndex: 20 });
    }
    else if (ov.tipo === 'brujula') {
        const svg =
            '<svg viewBox="0 0 100 100" width="100%" height="100%" style="filter: drop-shadow(1px 1px 2px #000);">' +
                '<circle cx="50" cy="50" r="45" fill="rgba(0,0,0,0.5)" stroke="#fff" stroke-width="3"/>' +
                '<text x="50" y="22" text-anchor="middle" fill="#ff3b30" font-size="14" font-weight="bold">N</text>' +
                '<text x="50" y="90" text-anchor="middle" fill="#fff" font-size="12">S</text>' +
                '<text x="14" y="55" text-anchor="middle" fill="#fff" font-size="12">W</text>' +
                '<text x="86" y="55" text-anchor="middle" fill="#fff" font-size="12">E</text>' +
                '<g transform="rotate(' + (ov.grados || 0) + ', 50, 50)">' +
                    '<polygon points="50,15 56,50 50,45 44,50" fill="#ff3b30"/>' +
                    '<polygon points="50,85 56,50 50,55 44,50" fill="#fff"/>' +
                '</g>' +
            '</svg>';
        $el = $('<div class="overlay-brujula">').html(svg);
        $el.attr('data-uuid', ov.uuid);
        $el.css({ left: ov.x + 'px', top: ov.y + 'px', width: (ov.w || 55) + 'px', height: (ov.w || 55) + 'px', zIndex: 20 });
    }
    else {
        $el = $('<div class="overlay-text-box">').text(ov.contenido || '');
        $el.attr('data-uuid', ov.uuid);
        $el.css({
            position: 'absolute',
            left: ov.x + 'px',
            top: ov.y + 'px',
            fontSize: (ov.fontSize || 14) + 'px',
            width: 'fit-content',
            maxWidth: '90%',
            display: 'inline-block',
            whiteSpace: 'nowrap',
            padding: '4px 8px',
            backgroundColor: 'rgba(0, 0, 0, 0.6)',
            color: '#fff',
            borderRadius: '4px',
            cursor: 'move',
            zIndex: 20
        });
    }

    $el.draggable({
        containment: '#canvasWrapper',
        start: function () { fueArrastrado = true; },
        stop: function () {
            const $this = $(this);
            const uuid = $this.attr('data-uuid');
            const ovRef = overlaysActivos.find(function(o) { return o.uuid === uuid; });
            if (ovRef) {
                ovRef.x = parseInt($this.css('left'));
                ovRef.y = parseInt($this.css('top'));
            }
            setTimeout(function() { fueArrastrado = false; }, 150);
        }
    });

    if (ov.tipo === 'texto' && (ov.contenido || '').includes('📍')) {
        $el.css('cursor', 'pointer').attr('title', 'Clic para abrir en Google Maps (doble clic para eliminar)');
        $el.on('click', function (e) {
            if (fueArrastrado) return;
            e.stopPropagation();
            const texto = $(this).text();
            const match = texto.match(/(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/);
            const lat = match ? match[1] : gpsActual.lat;
            const lng = match ? match[2] : gpsActual.lng;
            if (lat && lng) {
                window.open(`https://google.com/${lat},${lng}`, '_blank');
            }
        });
    }

    $el.on('dblclick', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const uuid = $(this).attr('data-uuid');
        overlaysActivos = overlaysActivos.filter(function(o) { return o.uuid !== uuid; });
        $(this).remove();
    });

    $wrapper.append($el);
}

function guardarOverlayFoto() {
    if (!fotoActualEditor) return;
    const observaciones = $('#observacionesFoto').val();

    Swal.fire({
        title: 'Guardando...',
        text: 'Guardando overlays, trazos y metadatos',
        allowOutsideClick: false,
        didOpen: function() { Swal.showLoading(); }
    });

    $.ajax({
        url: "{{ route('expediente.foto.actualizar_overlay') }}",
        method: 'POST',
        data: {
            _token: "{{ csrf_token() }}",
            id: fotoActualEditor.id,
            overlay: overlaysActivos,
            lineas: trazosActivos,
            observaciones: observaciones,
            latitud: gpsActual.lat || '',
            longitud: gpsActual.lng || '',
            fecha_hora: horaActual || ''
        },
        success: function (resp) {
            Swal.close();
            $('#modalEditorFoto').modal('hide');
            if (resp.data && resp.data.meta_data) {
                fotoActualEditor.meta_data = resp.data.meta_data;
            }
            recargarGaleriaFotos();
            Swal.fire({ icon: 'success', title: 'Guardado', text: 'Los cambios se guardaron correctamente.', timer: 1600, showConfirmButton: false });
        },
        error: function (xhr) {
            Swal.fire('Error', 'No se pudo guardar: ' + (xhr.responseJSON ? xhr.responseJSON.message : xhr.responseText), 'error');
        }
    });
}
// =========================================================================
// 6. GESTIÓN DE CACHÉ MULTI-ORDEN Y PERSISTENCIA EN SERVIDOR
// =========================================================================
const ordenActualCache = "{{ $orden->Orden }}";
const expedienteIdActual = "{{ $id3 ?? 0 }}";
const llaveCache = 'cache_materiales_exp_' + expedienteIdActual;
window.CLAVE_CACHE_COMBOS = 'combos_orden_exp_' + expedienteIdActual;

const estatusOrdenActual = "{{ strtoupper(trim($orden->Status ?? '')) }}";
const TRES_DIAS_MS = 3 * 24 * 60 * 60 * 1000;

// 1. Limpiador automático de órdenes con más de 3 días en localStorage (libera RAM/Storage)
window.limpiarCacheExpirada = function() {
    const ahora = Date.now();
    const clavesParaBorrar = [];

    for (let i = 0; i < localStorage.length; i++) {
        const k = localStorage.key(i);
        if (k && k.startsWith('combos_orden_')) {
            const numOrden = k.replace('combos_orden_', '');
            try {
                const data = JSON.parse(localStorage.getItem(k)) || {};
                if (!data.actualizadoEn || (ahora - data.actualizadoEn) > TRES_DIAS_MS) {
                    clavesParaBorrar.push(numOrden);
                }
            } catch (e) {
                clavesParaBorrar.push(numOrden);
            }
        }
    }

    clavesParaBorrar.forEach(num => {
        localStorage.removeItem('combos_orden_' + num);
        localStorage.removeItem('cache_materiales_' + num);
    });
};

// Ejecutar limpieza de 3 días al cargar la vista
window.limpiarCacheExpirada();

// Si la orden está cerrada ('C'), purgar cualquier rastro local de inmediato
if (estatusOrdenActual === 'C') {
    localStorage.removeItem(llaveCache);
    localStorage.removeItem(window.CLAVE_CACHE_COMBOS);
}


let allItems = JSON.parse(localStorage.getItem(llaveCache)) || [];
let cont = allItems.length > 0 ? Math.max(...allItems.map(i => i.index || 1)) + 1 : 1;

let photosForItem = [];
let stream;
let itemsEliminados = [];

window.guardarEnStorageSeguro = function(clave, valorString) {
    try {
        localStorage.setItem(clave, valorString);
    } catch (e) {
        if (e.name === 'QuotaExceededError' || e.name === 'NS_ERROR_DOM_QUOTA_REACHED') {
            window.liberarOrdenMasAntigua();
            try {
                localStorage.setItem(clave, valorString);
            } catch (e2) {
                console.warn("Memoria local llena incluso tras liberar espacio:", e2);
            }
        }
    }
};

window.liberarOrdenMasAntigua = function() {
    let ordenes = [];
    for (let i = 0; i < localStorage.length; i++) {
        let k = localStorage.key(i);
        if (k && k.startsWith('combos_orden_')) {
            let num = k.replace('combos_orden_', '');
            if (num === ordenActualCache) continue;
            try {
                let data = JSON.parse(localStorage.getItem(k)) || {};
                ordenes.push({ numero: num, fecha: data.actualizadoEn || 0 });
            } catch (e) {
                localStorage.removeItem(k);
            }
        }
    }
    ordenes.sort((a, b) => a.fecha - b.fecha);
    if (ordenes.length > 0) {
        let vieja = ordenes[0].numero;
        localStorage.removeItem('combos_orden_' + vieja);
        localStorage.removeItem('cache_materiales_' + vieja);
    }
};

let timerSincronizacion = null;
window.sincronizarCacheGlobal = function() {
    let itemsLigeros = allItems.map(item => ({
        index: item.index,
        id: item.id,
        sku: item.sku || '',
        Descripcion: item.Descripcion || '',
        cantidad: parseFloat(item.cantidad) || 0,
        serie: item.serie || 'S/N',
        fkTecnologiaarbol: item.fkTecnologiaarbol || '',
        CENTRO: item.CENTRO || 'GENERAL',
        photos: []
    }));

    window.guardarEnStorageSeguro(llaveCache, JSON.stringify(itemsLigeros));

    let datosOrden = {};
    try {
        datosOrden = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)) || {};
    } catch (e) { datosOrden = {}; }

    datosOrden.tecnologia = $('#itemtecnologia').val() || datosOrden.tecnologia || '';
    datosOrden.manoObra = $('#itemmanoobra').val() || datosOrden.manoObra || '';
    datosOrden.actualizadoEn = Date.now();
    window.guardarEnStorageSeguro(window.CLAVE_CACHE_COMBOS, JSON.stringify(datosOrden));

    clearTimeout(timerSincronizacion);
    timerSincronizacion = setTimeout(function() {
        if (!navigator.onLine) return;

        $.ajax({
            url: "{{ route('tecnico.sincronizar.cache') }}",
            method: "POST",
            data: {
                _token: "{{ csrf_token() }}",
                orden: ordenActualCache,
                fkExpediente: expedienteIdActual,
                tecnologia: datosOrden.tecnologia,
                mano_obra: datosOrden.manoObra,
                items: itemsLigeros
            }
        });
    }, 600);
};

window.guardarSeleccionActualTecnologia = function() {
    var selectTecnologia = document.getElementById('itemtecnologia');
    if (!selectTecnologia || !selectTecnologia.value) return;
    window.sincronizarCacheGlobal();
};

window.guardarSeleccionActualManoObra = function() {
    var selectManoObra = document.getElementById('itemmanoobra');
    if (!selectManoObra || !selectManoObra.value) return;
    window.sincronizarCacheGlobal();
};

$('#btnLimpiarSincronizar').click(function(e) {
    e.preventDefault();
    Swal.fire({
        title: '¿Re-sincronizar datos?',
        text: "Se limpiará la memoria local del navegador para descargar la información oficial de movimientos del servidor.",
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, sincronizar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.showLoading();
            actualizarSoloTablaMateriales('movimientos');
        }
    });
});

window.recuperarCacheDesdeServidor = function() {
    Swal.fire({
        title: '¿Recuperar avance respaldado?',
        text: 'Se restaurarán los materiales pendientes guardados en el respaldo del servidor.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0d6efd',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, recuperar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.showLoading();
            actualizarSoloTablaMateriales('cache_bd');
        }
    });
};

function actualizarSoloTablaMateriales(modo = 'movimientos') {
    $.ajax({
        url: "{{ route('inventariolistadetalles') }}",
        method: 'GET',
        data: { parametros: expedienteIdActual, modo: modo },
        success: function(response) {
            Swal.close();
            let lista = Array.isArray(response) ? response : (response.items || []);

            if (lista.length === 0 && modo === 'cache_bd') {
                Swal.fire({
                    icon: 'info',
                    title: 'Sin respaldo disponible',
                    text: 'No se encontró ningún avance guardado en la caché del servidor para esta orden.'
                });
                return;
            }

            allItems = [];
            let idsProcesados = {};

            lista.forEach(function(material, index) {
                if (idsProcesados[material.id]) return;
                idsProcesados[material.id] = true;

                material.index = index + 1;
                material.photos = [];
                material.cantidad = material.cantidad || 0;
                material.Descripcion = material.Descripcion || "";
                material.sku = material.sku || "";
                material.serie = material.serie || "";
                material.fkTecnologiaarbol = material.fkTecnologiaarbol || "";

                allItems.push(material);
            });

            window.guardarEnStorageSeguro(llaveCache, JSON.stringify(allItems));

            let datosOrden = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)) || {};
            if (response.tecnologia) datosOrden.tecnologia = response.tecnologia;
            if (response.mano_obra) datosOrden.manoObra = response.mano_obra;
            datosOrden.actualizadoEn = Date.now();
            window.guardarEnStorageSeguro(window.CLAVE_CACHE_COMBOS, JSON.stringify(datosOrden));

            window.location.reload();
        },
        error: function() {
            Swal.fire({
                icon: 'error',
                title: 'Error de sincronización',
                text: 'No se pudo descargar la información del servidor. Intente de nuevo.'
            });
        }
    });
}

function renderizarFilaHTML(material) {
    let fila = '<tr id="fila' + material.index + '" data-index="' + material.index + '">' +
        '<td><input type="hidden" name="arrayiditem[]" value="' + material.id + '">' + material.id + '</td>' +
        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arraycantidad[]" value="' + material.cantidad + '">' + material.cantidad + '</td>' +
        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arraynameProducto[]" value="' + material.Descripcion + '">' + material.Descripcion + '</td>' +
        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arraysku[]" value="' + material.sku + '">' + material.sku + '</td>' +
        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arrayserie[]" value="' + material.serie + '">' + material.serie + '</td>' +
        '<td><input type="hidden" name="arrayidTecnologia[]" value="' + material.fkTecnologiaarbol + '">' + material.fkTecnologiaarbol + '</td>' +
        '<td><button class="btn btn-danger" type="button" onClick="eliminarProducto(' + material.index + ')"><i class="fa-solid fa-trash"></i></button></td>' +
        '</tr>';

    $('#detalle_tbody').append(fila);
}
function llenaritems() {
    // Si la orden está cerrada ('C'), ignoramos localStorage y vamos directo a movimientomateriales
    if (estatusOrdenActual !== 'C') {
        const guardadoLocal = localStorage.getItem(llaveCache);
        if (guardadoLocal !== null) {
            allItems = JSON.parse(guardadoLocal) || [];
            if (allItems.length > 0) {
                $('#detalle_tbody').empty();
                $("input[name^='items[']").remove();
                allItems.forEach(material => renderizarFilaHTML(material));
                cont = Math.max(...allItems.map(i => i.index || 1)) + 1;
                return;
            }
        }
    }

    // Si no hay datos en localStorage (o Status == 'C'), consultamos al servidor
    $.ajax({
        url: "{{ route('inventariolistadetalles') }}",
        method: 'GET',
        data: { parametros: expedienteIdActual, storage_vacio: 1 },
        success: function(response) {
            const lista = Array.isArray(response) ? response : (response.items || []);
            const fuente = response.fuente || 'movimientos';

            $('#detalle_tbody').empty();
            allItems = [];
            $("input[name^='items[']").remove();

            let idsProcesados = {};
            lista.forEach(function(material, index) {
                if (idsProcesados[material.id]) return;
                idsProcesados[material.id] = true;

                material.index = index + 1;
                material.photos = [];
                material.cantidad = material.cantidad || 0;
                material.Descripcion = material.Descripcion || '';
                material.sku = material.sku || '';
                material.serie = material.serie || '';
                material.fkTecnologiaarbol = material.fkTecnologiaarbol || '';

                renderizarFilaHTML(material);
                allItems.push(material);
            });

            cont = allItems.length + 1;

            // Solo guardamos en localStorage si la orden NO está cerrada ('C') y hay ítems
            if (estatusOrdenActual !== 'C' && allItems.length > 0) {
                window.guardarEnStorageSeguro(llaveCache, JSON.stringify(allItems));
                let datosOrden = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)) || {};
                if (response.tecnologia) datosOrden.tecnologia = response.tecnologia;
                if (response.mano_obra) datosOrden.manoObra = response.mano_obra;
                datosOrden.actualizadoEn = Date.now();
                window.guardarEnStorageSeguro(window.CLAVE_CACHE_COMBOS, JSON.stringify(datosOrden));
            }

            // Mostrar Pop-up informativo al técnico cuando se cargó desde BD por falta de caché local
            if (estatusOrdenActual !== 'C' && allItems.length > 0) {
                if (fuente === 'movimientos') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Inventario cargado desde Base de Datos',
                        html: 'Se muestran los materiales registrados oficialmente en <strong>Movimiento de Materiales</strong>.<br><br>' +
                              'Si tenías cambios recientes sin guardar en el respaldo, presiona <strong>"Recuperar Materiales del Servidor"</strong>.',
                        confirmButtonText: 'Entendido'
                    });
                } else if (fuente === 'cache_bd_auto') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Borrador recuperado de la nube',
                        text: 'No había movimientos guardados aún, por lo que se restauró tu última caché respaldada en el servidor.',
                        timer: 2800,
                        showConfirmButton: false
                    });
                }
            }
        },
        error: function(xhr) {
            Swal.close();
            if (xhr.status === 419) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Sesión pausada',
                    text: 'Tu sesión se inactivó temporalmente. La página se recargará.'
                }).then(() => { location.reload(); });
            } else {
                Swal.fire('Error', 'No se pudo cargar el material: ' + xhr.responseText, 'error');
            }
        }
    });
}

function prepareForm(estatus, MSJ) {
    document.getElementById('estatus_input').value = estatus;
    $("input[name^='items[']").remove();

    allItems.forEach((item, idx) => {
        $('<input>').attr({ type: 'hidden', name: `items[${idx}][id]`, value: item.id }).appendTo('#formulario');
        $('<input>').attr({ type: 'hidden', name: `items[${idx}][cantidad]`, value: item.cantidad }).appendTo('#formulario');

        (item.photos || []).forEach((photo, pidx) => {
            $('<input>').attr({ type: 'hidden', name: `items[${idx}][photos][${pidx}]`, value: photo.data }).appendTo('#formulario');
            let nombreLimpio = (photo.name ? photo.name.toUpperCase().trim() : 'EVIDENCIA_FOTO').replace(/[\s\u00A0]+/g, ' ');
            $('<input>').attr({ type: 'hidden', name: `items[${idx}][names][${pidx}]`, value: nombreLimpio }).appendTo('#formulario');
            $('<input>').attr({ type: 'hidden', name: `items[${idx}][fkTecnologia][${pidx}]`, value: photo.fkTecnologia ?? 0 }).appendTo('#formulario');
        });
    });

    itemsEliminados.forEach((id, idx) => {
        $('<input>').attr({ type: 'hidden', name: `arrayEliminados[${idx}]`, value: id }).appendTo('#formulario');
    });

    $('<input>').attr({ type: 'hidden', name: 'estatus', value: estatus }).appendTo('#formulario');

    let mensaje = MSJ === 'S'
        ? "¿Confirmar cierre de trabajo? Se registrará el consumo de materiales y se actualizará tu inventario físico."
        : "¿Confirmar actualización de trabajo? Se actualizará el consumo de materiales pero no se cerrará la orden, podrás seguir editando después.";
    let titulo = MSJ === 'S' ? "¿Confirmar cierre de trabajo?" : "¿Confirmar actualización de trabajo?";
    let icono = MSJ === 'S' ? 'success' : 'warning';
    let textoboton = MSJ === 'S' ? 'Sí, guardar y cerrar' : 'Sí, actualizar y seguir editando';

    Swal.fire({
        title: titulo,
        text: mensaje,
        icon: icono,
        showCancelButton: true,
        confirmButtonColor: '#198754',
        cancelButtonColor: '#dc3545',
        confirmButtonText: textoboton,
        cancelButtonText: 'Cancelar',
        allowOutsideClick: false
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({
                title: 'Procesando...',
                text: 'Actualizando inventario y guardando orden.',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            const formulario = document.getElementById('formulario');
            const formData = new FormData(formulario);

            fetch(formulario.action, {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(async response => {
                const data = await response.json();
                if (!response.ok) throw new Error(data.message || 'Error desconocido en el servidor.');
                return data;
            })
            .then(data => {
                // Limpiamos la caché local de materiales tanto al Actualizar ('I') como al Cerrar ('S'),
                // porque el servidor ya guardó los movimientos oficiales.
                localStorage.removeItem(llaveCache);
                itemsEliminados = [];

                if (MSJ === 'S') {
                    localStorage.removeItem(window.CLAVE_CACHE_COMBOS);
                }

                Swal.fire({
                    title: '¡Completado!',
                    text: data.message || 'La operación se realizó con éxito.',
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = data.redirect ? data.redirect : "{{ route('tecnico.buckettecnico') }}";
                });
            })
            .catch(error => {
                Swal.fire({
                    title: 'Error en el proceso',
                    text: error.message,
                    icon: 'error',
                    confirmButtonColor: '#dc3545'
                });
            });
        }
    });
}
function eliminarProducto(indice) {
    Swal.fire({
        title: '¿Retirar este material?',
        text: "El elemento se quitará de la lista actual de materiales utilizados.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        allowOutsideClick: false
    }).then((result) => {
        if (result.isConfirmed) {
            let itemABorrar = allItems.find(function(item) {
                return item.index == indice;
            });

            if (itemABorrar && typeof itemABorrar.id !== 'undefined' && itemABorrar.id) {
                if (typeof itemsEliminados !== 'undefined') {
                    itemsEliminados.push(itemABorrar.id);
                }
                $('#formulario').append(
                    '<input type="hidden" name="arrayEliminados[]" value="' + itemABorrar.id + '">'
                );
            }

            allItems = allItems.filter(function(item) {
                return item.index != indice;
            });

            window.sincronizarCacheGlobal();

            $('#fila' + indice).remove();
            $(`input[name^='arrayfotos[${indice}]']`).remove();

            Swal.fire({
                title: 'Eliminado',
                text: 'El material ha sido removido de la lista.',
                icon: 'success',
                timer: 1500,
                showConfirmButton: false
            });
        }
    });
}

function agregarItem(datosScanner = null) {
    let idItem, nameProducto, nameserie, CENTRO, sku;
    let cantidad = $('#cantidad').val() || 1;
    let idTecnologia = $('#itemtecnologia').val();
    let ordenActual = "{{ $orden->Orden }}";
    let tipoOrden = "{{ $orden->Tipo_servicio }}";

    if (datosScanner) {
        idItem = datosScanner.id;
        nameProducto = datosScanner.categoria_nombre;
        nameserie = datosScanner.serie || 'S/N';
        CENTRO = datosScanner.CENTRO || 'GENERAL';
        sku = (datosScanner.sku || '').toString().trim();
    } else {
        idItem = $('#itemmanoobraamterial').val();
        let optionText = $('#itemmanoobraamterial option:selected').text();
        let optionSelected = $('#itemmanoobraamterial option:selected');

        if (!idItem || optionText === '') return;

        let bloques = optionText.split('||');
        let parteProducto = bloques[0] ? bloques[0].split(': ') : [];
        let parteSerie = bloques[1] ? bloques[1].split(': ') : [];

        nameProducto = parteProducto[1] ? parteProducto[1].trim() : 'N/A';
        nameserie = parteSerie[1] ? parteSerie[1].trim() : 'S/N';
        CENTRO = optionSelected.data('centro') || 'GENERAL';
        sku = (optionSelected.data('sku') || '').toString().trim();
    }

    let serieUpper = (nameserie || '').toString().trim().toUpperCase();

    if (serieUpper !== '' && serieUpper !== 'N/A' && serieUpper !== '0' && serieUpper !== 'S/N') {
        let duplicadoEnMemoria = allItems.some(item => {
            let serieExistente = (item.serie || '').toString().trim().toUpperCase();
            return serieExistente === serieUpper;
        });

        let duplicadoEnTabla = false;
        $('#detalle_tbody input[name="arrayserie[]"]').each(function() {
            if ($(this).val().toString().trim().toUpperCase() === serieUpper) {
                duplicadoEnTabla = true;
                return false;
            }
        });

        if (duplicadoEnMemoria || duplicadoEnTabla) {
            Swal.fire({
                icon: 'error',
                title: 'Serie ya registrada',
                text: 'La serie o equipo "' + nameserie + '" ya se encuentra en la lista de utilizados.'
            });
            return;
        }
    }

    // Reemplaza: if (idItem != '' && nameProducto != undefined && cantidad != '') {
// Por:
if (idItem !== '' && idItem !== null && idItem !== undefined && nameProducto !== undefined && cantidad !== '') {

        if (parseInt(cantidad) > 0 && (cantidad % 1 == 0)) {
            Swal.fire({
                title: 'Validando material...',
                text: 'Consultando existencias en el servidor web',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

            let allItemsSinFotos = allItems.map(item => ({
                index: item.index,
                idTecnologia: item.fkTecnologiaarbol || idTecnologia,
                idItem: item.id,
                nameProducto: item.Descripcion,
                cantidad: parseFloat(item.cantidad) || 0,
                nameserie: item.serie || 'S/N',
                sku: (item.sku || '').toString().trim(),
                CENTRO: item.CENTRO || 'GENERAL'
            }));

            let cantidadNumerica = parseFloat(cantidad) || 1;
            let nuevoItemVirtual = {
                index: cont,
                id: idItem,
                Descripcion: nameProducto,
                cantidad: cantidadNumerica,
                serie: nameserie,
                sku: sku.trim(),
                fkTecnologiaarbol: idTecnologia,
                CENTRO: CENTRO,
                photos: []
            };

            let listaSimulada = [...allItemsSinFotos, nuevoItemVirtual];

            $.ajax({
                url: "{{ route('tecnico.validar.materiales') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    Orden: ordenActual,
                    Tipo_Orden: tipoOrden,
                    SKU_Nuevo: sku.trim(),
                    Serie_Nueva: nameserie.trim(),
                    Cantidad_Nueva: cantidadNumerica,
                    Items_Memoria: listaSimulada,
                    ItemVirtual: nuevoItemVirtual
                },
                success: function(response) {
                    Swal.close();

                    if (response.status === 'exceso' || response.status === 'falta') {
                        let textoAlertas = response.mensajes.join("\n\n");
                        let tituloAlerta = response.status === 'exceso' ? "⚠️ ALERTAS DE EXCESO DETECTADAS:\n\n" : "💡 SUGERENCIAS DE MATERIAL DETECTADAS:\n\n";
                        if (!confirm(tituloAlerta + textoAlertas + "\n\n¿Deseas agregar el ítem de todas formas?")) {
                            return;
                        }
                    }

                    // Nunca guardar Base64 en allItems/localStorage para evitar QuotaExceededError
                    nuevoItemVirtual.photos = [];
                    allItems.push(nuevoItemVirtual);
                    window.sincronizarCacheGlobal();

                    renderizarFilaHTML(nuevoItemVirtual);
                    cont++;

                    $('#cantidad').val(1);
                    if (document.getElementById("SKU")) {
                        document.getElementById("SKU").value = "";
                        document.getElementById("SKU").focus();
                    }

                    let $materialSelect = $('#itemmanoobraamterial');
                    $materialSelect.val('');
                    if (typeof $materialSelect.selectpicker === 'function') {
                        $materialSelect.selectpicker('destroy');
                        $materialSelect.selectpicker();
                    }
                },
                error: function(xhr) {
                    Swal.fire('Error', 'No se pudo validar el material: ' + xhr.responseText, 'error');
                }
            });
        } else {
            Swal.fire('Atención', 'Valores incorrectos en cantidad.', 'warning');
        }
    }
}

function procederAAgregarFila(idItem, nameProducto, cantidad, nameserie, sku) {
    let optionSelectedtec = $('#itemtecnologia').val();
    let item = {
        index: cont,
        id: idItem,
        Descripcion: nameProducto,
        cantidad: parseFloat(cantidad),
        serie: nameserie,
        sku: sku ? sku.trim() : '',
        fkTecnologiaarbol: optionSelectedtec,
        photos: []
    };

    allItems.push(item);
    window.sincronizarCacheGlobal();
    renderizarFilaHTML(item);
    cont++;
}
function agregarProductoScanner(sku) {
    if (!sku) return;

    let idManoObraSeleccionada = $('#itemmanoobra').val();
    let idTecnicoAsignado = {{ $tecnico->id }};

    if (!idManoObraSeleccionada) {
        Swal.fire('Atención', 'Por favor, seleccione una Mano de Obra antes de escanear.', 'warning');
        return;
    }

    Swal.fire({
        title: 'Procesando lectura...',
        text: 'Identificando Serie / SKU: ' + sku,
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    let urlBase = "{{ route('tecnico.materiales.scan_global', ['sku' => ':sku']) }}";
    let urlDestino = urlBase.replace(':sku', encodeURIComponent(sku.toString().trim()));

    $.ajax({
        url: urlDestino,
        type: 'GET',
        data: {
            id_manoobra: idManoObraSeleccionada,
            id_tecnico: idTecnicoAsignado
        },
        success: function(response) {
            Swal.close();

            if (!response || response.status === 'no_permitido' || Object.keys(response).length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Código no autorizado',
                    text: 'El código escaneado no corresponde a ninguna Serie o SKU válido para este trabajo.'
                });
                return;
            }

            if (response.status === 'sin_stock') {
                Swal.fire({
                    icon: 'error',
                    title: 'Sin existencias',
                    text: 'El SKU ' + response.sku + ' es válido, pero no cuentas con stock en tu bodega móvil.'
                });
                return;
            }
            if (response && response.status === 'otro_centro') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Equipo asignado a otro Centro / Técnico',
                    text: response.mensaje,
                    confirmButtonText: 'Entendido'
                });
                return;
            }

            let serieAValidar = '';
            if (response.tipo === 'serie' && response.data && response.data.serie) {
                serieAValidar = response.data.serie.toString().trim();
            } else if (response.tipo === 'sku' && response.data && response.data.length > 0) {
                serieAValidar = response.data[0].serie ? response.data[0].serie.toString().trim() : 'S/N';
            }

            if (serieAValidar !== '' && serieAValidar.toUpperCase() !== 'N/A' && serieAValidar !== '0' && serieAValidar.toUpperCase() !== 'S/N') {
                let serieDuplicada = allItems.some(item => (item.serie || '').toString().trim().toUpperCase() === serieAValidar.toUpperCase());
                if (serieDuplicada) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Serie Duplicada',
                        text: 'La serie o equipo "' + serieAValidar + '" ya ha sido agregado a la lista actual.'
                    });
                    return;
                }
            }

            if (response.tipo === 'serie') {
                agregarItem(response.data);
                return;
            }

            if (response.tipo === 'sku') {
                if (response.data && response.data.length > 0) {
                    let primerMaterial = response.data[0];
                    let skuLimpio = primerMaterial.sku ? primerMaterial.sku.toString().trim() : '';
                    let serieLimpia = primerMaterial.serie ? primerMaterial.serie.toString().trim() : 'S/N';

                    procederAAgregarFila(
                        primerMaterial.id,
                        primerMaterial.categoria_nombre,
                        1,
                        serieLimpia,
                        skuLimpio
                    );

                    Swal.fire({
                        icon: 'success',
                        title: 'SKU Agregado',
                        text: 'El material se ha cargado directamente a la lista de utilizados.',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    return;
                }
            }
        },
        error: function(xhr) {
            Swal.fire('Error', 'Fallo al procesar código: ' + xhr.responseText, 'error');
        }
    });
}

function mostrarFotos() {
    const preview = document.getElementById('preview');
    if (!preview) return;
    preview.innerHTML = '';

    photosForItem.forEach((photo, index) => {
        const div = document.createElement('div');
        div.classList.add('photo-container');

        const img = document.createElement('img');
        img.src = photo.data;
        img.alt = photo.name;

        const btnRemove = document.createElement('button');
        btnRemove.type = 'button';
        btnRemove.innerText = '✖';
        btnRemove.classList.add('btn-remove');
        btnRemove.onclick = () => {
            photosForItem.splice(index, 1);
            actualizarEstadoBotonGuardar();
            mostrarFotos();
        };

        div.appendChild(img);
        div.appendChild(btnRemove);
        preview.appendChild(div);
    });
}

function actualizarEstadoBotonGuardar() {
    const $btn = $('#btnGuardarFotoContinuar');
    const total = Array.isArray(photosForItem) ? photosForItem.length : 0;

    if (total > 0) {
        $btn.prop('disabled', false)
            .css('background-color', '#198754')
            .html('<span class="icono-camara">📸</span><span class="icono-disquete">💾</span> <span class="badge bg-light text-dark">' + total + '</span>');
    } else {
        $btn.prop('disabled', true)
            .css('background-color', '#6c757d')
            .html('<span class="icono-camara">📸</span><span class="icono-disquete">💾</span>');
    }
}

function obtenerTextoSelectpicker(selector) {
    const $select = $(selector);
    const val = $select.val();
    let texto = '';
    if (val !== null && val !== '') {
        texto = $select.find(`option[value="${val}"]`).first().text().trim();
    }
    if (!texto || texto.includes('Seleccione')) {
        texto = $select.closest('.bootstrap-select').find('.filter-option-inner-inner').text().trim();
    }
    return texto;
}

function cargarImagenAsync(src) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = (err) => reject(err);
        img.src = src;
    });
}
function esTelefonoGamaBaja() {
    const esMovil = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    if (!esMovil) return false;
    const ramGB = navigator.deviceMemory || 4;
    const nucleos = navigator.hardwareConcurrency || 4;
    return (ramGB <= 4 || nucleos <= 4);
}

const MODO_AHORRO_RAM = esTelefonoGamaBaja();
window.datosCapturaActual = null;
let gradosBrujulaActual = null;
let escuchandoBrujulaCaptura = false;

function activarSensorBrujulaCaptura() {
    if (escuchandoBrujulaCaptura) return;

    const manejarRumbo = (event) => {
        let grados = null;
        if (event.webkitCompassHeading !== undefined) {
            grados = event.webkitCompassHeading;
        } else if (event.alpha !== null) {
            grados = 360 - event.alpha;
        }

        if (grados !== null) {
            const orientacion = (screen.orientation && screen.orientation.angle) || window.orientation || 0;
            gradosBrujulaActual = Math.round((grados + orientacion) % 360);
            if (window.datosCapturaActual) {
                window.datosCapturaActual.grados = gradosBrujulaActual;
            }
        }
    };

    const registrarEventos = () => {
        escuchandoBrujulaCaptura = true;
        if ('ondeviceorientationabsolute' in window) {
            window.addEventListener('deviceorientationabsolute', manejarRumbo, true);
        } else if ('ondeviceorientation' in window) {
            window.addEventListener('deviceorientation', manejarRumbo, true);
        }
    };

    if (typeof DeviceOrientationEvent !== 'undefined' && typeof DeviceOrientationEvent.requestPermission === 'function') {
        DeviceOrientationEvent.requestPermission()
            .then(state => { if (state === 'granted') registrarEventos(); })
            .catch(console.warn);
    } else {
        registrarEventos();
    }
}

$('#btnAbrirCamaraNativa').on('click', function(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }

    const selectCategoria = $('#categoriafoto');
    const selectTecnologia = $('#itemtecnologia');

    $('#categoriafoto, #itemtecnologia').removeClass('is-invalid').css('border', '');
    $('#categoriafoto, #itemtecnologia').closest('.bootstrap-select').find('.dropdown-toggle').removeClass('is-invalid').css('border', '');
    $('#error-categoria, #error-itemtecnologia').addClass('d-none').text('');

    function alertarYDesplazarMovil(selectorInput, mensajeEspecifico, errorLabelId) {
        if ($(errorLabelId).length > 0) {
            $(errorLabelId).text(mensajeEspecifico).removeClass('d-none');
        }

        Swal.fire({
            icon: 'warning',
            title: 'Dato Requerido',
            text: mensajeEspecifico,
            confirmButtonText: 'Seleccionar ahora'
        }).then(() => {
            const $selectNativo = $(selectorInput);
            let elementoDestino = document.querySelector(selectorInput);

            if ($selectNativo.closest('.bootstrap-select').length > 0) {
                const $contenedorVisual = $selectNativo.closest('.bootstrap-select');
                $contenedorVisual.find('.dropdown-toggle').addClass('is-invalid').css('border', '1px solid #dc3545');
                elementoDestino = $contenedorVisual[0];
            } else {
                $selectNativo.addClass('is-invalid').css('border', '1px solid #dc3545');
            }

            if (elementoDestino && typeof elementoDestino.scrollIntoView === 'function') {
                elementoDestino.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'nearest' });
            }
        });
        return false;
    }

    if (!selectCategoria.val() || selectCategoria.val() === "") {
        alertarYDesplazarMovil('#categoriafoto', 'Por favor, defina la Categoría de la fotografía antes de encender la cámara.', '#error-categoria');
        return false;
    }

    if (!selectTecnologia.val() || selectTecnologia.val() === "") {
        alertarYDesplazarMovil('#itemtecnologia', 'Por favor, seleccione el tipo de Tecnología correspondiente en el listado.', '#error-itemtecnologia');
        return false;
    }

    const textoCategoria = obtenerTextoSelectpicker('#categoriafoto');
    const textoTecnologia = obtenerTextoSelectpicker('#itemtecnologia');

    window.datosCapturaActual = {
        categoriaVal: selectCategoria.val(),
        categoriaTexto: textoCategoria,
        tecnologiaVal: selectTecnologia.val(),
        tecnologiaTexto: textoTecnologia,
        lat: null,
        lng: null,
        grados: gradosBrujulaActual
    };

    activarSensorBrujulaCaptura();

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            pos => {
                window.datosCapturaActual.lat = pos.coords.latitude;
                window.datosCapturaActual.lng = pos.coords.longitude;
            },
            err => console.warn('GPS no disponible al capturar:', err),
            { enableHighAccuracy: true, timeout: 6000 }
        );
    }

    $('#inputCamaraNativa').click();
});
$('#inputCamaraNativa').off('change').on('change', async function(e) {
    const file = e.target.files[0];
    if (!file) return;

    Swal.fire({
        title: 'Optimizando fotografía...',
        text: 'Estampando logo, datos técnicos y ubicación para el ERP',
        allowOutsideClick: false,
        didOpen: function() { Swal.showLoading(); }
    });

    const MAX_WIDTH = MODO_AHORRO_RAM ? 960 : 1200;
    const CALIDAD_JPEG = MODO_AHORRO_RAM ? 0.62 : 0.72;
    let img = null;
    let urlTemporalBlob = null;

    try {
        if (MODO_AHORRO_RAM && 'createImageBitmap' in window) {
            img = await createImageBitmap(file, { resizeWidth: MAX_WIDTH, resizeQuality: 'medium' });
        } else {
            urlTemporalBlob = URL.createObjectURL(file);
            img = await cargarImagenAsync(urlTemporalBlob);
        }

        let width = img.width;
        let height = img.height;
        if (width > MAX_WIDTH) {
            height = Math.round(height * (MAX_WIDTH / width));
            width = MAX_WIDTH;
        }

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, width, height);

        if (typeof img.close === 'function') img.close();
        if (urlTemporalBlob) URL.revokeObjectURL(urlTemporalBlob);

        try {
            const imgLogo = await cargarImagenAsync(window.LOGO_TIENDA);
            const logoAncho = Math.round(width * 0.16);
            const logoAlto = Math.round((imgLogo.height / imgLogo.width) * logoAncho);
            ctx.drawImage(imgLogo, 20, 20, logoAncho, logoAlto);
        } catch (errLogo) {
            console.warn('No se pudo cargar el logo:', errLogo);
        }

        const datos = window.datosCapturaActual || {};
        const textoCategoria = datos.categoriaTexto || obtenerTextoSelectpicker('#categoriafoto');
        const textoTecnologia = datos.tecnologiaTexto || obtenerTextoSelectpicker('#itemtecnologia');
        const textoItem = obtenerTextoSelectpicker('#itemmanoobraamterial');

        const ahora = new Date();
        const fechaHora = ahora.toLocaleDateString('es-GT') + ' ' + ahora.toLocaleTimeString('es-GT');
        const gpsTexto = (datos.lat && datos.lng)
            ? 'GPS: ' + datos.lat.toFixed(6) + ', ' + datos.lng.toFixed(6)
            : 'GPS: No disponible';
        const brujulaTexto = (datos.grados !== null && datos.grados !== undefined)
            ? ' | Rumbo: ' + datos.grados + '°'
            : '';

        const lineas = [
            'CATEGORÍA: ' + textoCategoria,
            'TECNOLOGÍA: ' + textoTecnologia,
            'FECHA/HORA: ' + fechaHora,
            gpsTexto + brujulaTexto
        ];
        if (textoItem && !textoItem.includes('Seleccione')) {
            lineas.splice(2, 0, 'ÍTEM: ' + textoItem);
        }

        const fontSize = Math.max(15, Math.round(width * 0.022));
        ctx.font = 'bold ' + fontSize + 'px Arial, sans-serif';
        const lineHeight = Math.round(fontSize * 1.38);
        const padding = 14;

        let maxTextWidth = 0;
        lineas.forEach(function(l) {
            const w = ctx.measureText(l).width;
            if (w > maxTextWidth) maxTextWidth = w;
        });

        const boxWidth = Math.min(width - 40, maxTextWidth + (padding * 2));
        const boxHeight = (lineas.length * lineHeight) + (padding * 2);
        const boxX = 20;
        const boxY = height - boxHeight - 20;

        ctx.fillStyle = 'rgba(0, 0, 0, 0.65)';
        ctx.fillRect(boxX, boxY, boxWidth, boxHeight);

        ctx.fillStyle = '#FFFFFF';
        lineas.forEach(function(linea, idx) {
            const yPos = boxY + padding + ((idx + 1) * lineHeight) - Math.round(fontSize * 0.25);
            ctx.fillText(linea, boxX + padding, yPos);
        });

        const dataUrlComprimida = canvas.toDataURL('image/jpeg', CALIDAD_JPEG);

        if (MODO_AHORRO_RAM) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            canvas.width = 0;
            canvas.height = 0;
        }

        const descripcionParaNombre = (textoItem && !textoItem.includes('Seleccione')) ? textoItem : textoTecnologia;
        const descripcionLimpia = descripcionParaNombre
            .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
            .replace(/[^a-zA-Z0-9_-]/g, '_');

        const categoriafoto = $('#categoriafoto').val();
        const nombreFotoGenerado = "{{ $orden->Orden.'_'.$tecnico->codigo.'_'.$tecnico->descripcion }}_" + categoriafoto + '_' + descripcionLimpia;
        const idTecnologiaUnificado = $('#itemtecnologia').val();

        const metaDataCaptura = {
            overlays: [],
            observaciones: '',
            ubicacion: { lat: datos.lat || null, lng: datos.lng || null },
            fecha_hora: fechaHora,
            categoria: textoCategoria,
            tecnologia: textoTecnologia,
            rumbo_brujula: datos.grados ?? null
        };

        photosForItem.push({
            name: nombreFotoGenerado,
            data: dataUrlComprimida,
            fkTecnologia: idTecnologiaUnificado,
            meta_data: metaDataCaptura
        });

        actualizarEstadoBotonGuardar();
        mostrarFotos();

        Swal.close();
        document.getElementById('inputCamaraNativa').value = "";

        if (MODO_AHORRO_RAM && navigator.onLine) {
            $('#btnGuardarFotoContinuar').trigger('click');
            return;
        }

        if (!sessionStorage.getItem('advertencia_foto_mostrada')) {
            Swal.fire({
                icon: 'info',
                title: 'Fotografía guardada en caché',
                html: 'La imagen se ha optimizado y guardado en la memoria temporal del teléfono. <br><br>' +
                      '⚠️ <strong>Atención:</strong> Presiona el botón verde flotante <strong>📸💾</strong> para subir las evidencias a la nube y liberar memoria.',
                confirmButtonText: 'Entendido',
                allowOutsideClick: false
            });
            sessionStorage.setItem('advertencia_foto_mostrada', 'true');
        }
    } catch (error) {
        if (urlTemporalBlob) URL.revokeObjectURL(urlTemporalBlob);
        Swal.close();
        Swal.fire('Error', 'No se pudo procesar la fotografía: ' + error.message, 'error');
    }
});
$('#btnGuardarFotoContinuar').click(function() {
    var selectCategoria = $('#categoriafoto');

    if (!Array.isArray(photosForItem) || photosForItem.length === 0) {
        Swal.fire('Sin fotos', 'No se encontraron fotografías capturadas para guardar. Use el botón azul primero.', 'info');
        return;
    }

    var $btn = $(this);
    $btn.prop('disabled', true).css('background-color', '#6c757d').html('⏳');

    Swal.fire({
        title: 'Guardando evidencias...',
        text: 'Subiendo fotografías a Google Cloud Storage',
        allowOutsideClick: false,
        didOpen: function() { Swal.showLoading(); }
    });

    var formData = new FormData();
    formData.append('orden', "{{ $expediente->Orden ?? ($orden->Orden ?? '') }}");
    formData.append('fkTienda', "{{ $Tienda->idTienda ?? ($fkTienda ?? '') }}");
    formData.append('_token', "{{ csrf_token() }}");

    photosForItem.forEach(function(photo) {
        formData.append('photos[]', photo.data);
        formData.append('names[]', photo.name);
        formData.append('iditemsTecnologia[]', photo.fkTecnologia ?? '0');
        formData.append('meta_data[]', JSON.stringify(photo.meta_data || {}));
    });

    fetch("{{ route('expediente.guardar_foto_ajax') }}", {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(async function(response) {
        const data = await response.json();
        if (!response.ok) throw new Error(data.message || 'Error al almacenar las fotografías en el servidor.');
        return data;
    })
    .then(function(data) {
        Swal.fire({
            title: '¡Evidencias Guardadas!',
            text: data.message || 'Fotografías guardadas exitosamente en la nube.',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
        });

        photosForItem = [];
        actualizarEstadoBotonGuardar();
        mostrarFotos();

        if (data.fotos && Array.isArray(data.fotos)) {
            FOTOS_REGISTRADAS = data.fotos;
            renderizarGaleriaFotos();
            if (!$('#panel-fotos-galeria').hasClass('open')) {
                toggleGaleriaFotos();
            }
        }

        if (selectCategoria.hasClass('selectpicker')) {
            selectCategoria.val('').selectpicker('refresh');
        } else {
            selectCategoria.val('');
        }
    })
    .catch(function(error) {
        Swal.fire({
            title: 'Error de Sincronización',
            text: error.message,
            icon: 'error',
            confirmButtonColor: '#dc3545'
        });
    })
    .finally(function() {
        actualizarEstadoBotonGuardar();
    });
});

// =========================================================================
// FIRMA DEL CLIENTE (SIGNATURE PAD)
// =========================================================================
let signaturePad;
const canvasFirmaEl = document.getElementById('canvasFirma');

if (canvasFirmaEl && typeof window.SignaturePad !== 'undefined') {
    signaturePad = new window.SignaturePad(canvasFirmaEl, {
        minWidth: 1.5,
        maxWidth: 4,
        penColor: 'rgb(0, 0, 0)'
    });
}


function resizeCanvas() {
    if (!canvasFirmaEl || !signaturePad) return;
    const data = signaturePad.toData();
    canvasFirmaEl.width = canvasFirmaEl.offsetWidth;
    canvasFirmaEl.height = canvasFirmaEl.offsetHeight;
    signaturePad.clear();
    if (data.length > 0) signaturePad.fromData(data);
}

$('#modalFirma').on('shown.bs.modal', function () { resizeCanvas(); });
$(window).on('resize orientationchange', function() {
    if ($('#modalFirma').is(':visible')) resizeCanvas();
});

$('#btnLimpiarFirma').on('click', function() {
    if (signaturePad) signaturePad.clear();
});

$('#btnGuardarFirma').on('click', function() {
    if (!signaturePad || signaturePad.isEmpty()) {
        Swal.fire('Atención', 'Por favor, el cliente debe firmar antes de confirmar.', 'warning');
        return;
    }

    const dataURL = signaturePad.toDataURL('image/png');
    $(this).blur();
    $('#modalFirma').modal('hide');

    Swal.fire({
        title: 'Subiendo firma...',
        text: 'Guardando imagen de seguridad en Google Cloud Storage',
        allowOutsideClick: false,
        didOpen: () => { Swal.showLoading(); }
    });

    $.ajax({
        url: "{{ route('tecnico.guardar.firma.rapida') }}",
        type: 'POST',
        data: {
            _token: $('meta[name="csrf-token"]').attr('content'),
            id: expedienteIdActual,
            firma_base64: dataURL
        },
        success: function(response) {
            Swal.close();
            if (response.status === 'success') {
                $('#imgFirma').attr('src', response.url);
                $('#vistaPreviaFirma').removeClass('d-none');
                $('#firma_base64').val(response.url);
                Swal.fire({ title: '¡Firma Guardada!', text: 'La firma se subió correctamente.', icon: 'success', timer: 2000, showConfirmButton: false });
            } else {
                $('#modalFirma').modal('show');
                Swal.fire('Error', 'No se pudo procesar la firma: ' + response.message, 'error');
            }
        },
        error: function() {
            Swal.close();
            $('#modalFirma').modal('show');
            Swal.fire('Error de Servidor', 'Hubo un problema de conexión al subir la firma.', 'error');
        }
    });
});
// =========================================================================
// ÁRBOL DE MATERIALES Y SELECTORES DINÁMICOS
// =========================================================================
let currentTreeData = [];

function fill_treeview(id) {
    $.ajax({
        url: "{{ route('fetchabrestructura') }}",
        dataType: "json",
        data: { id: id },
        success: function (data) {
            currentTreeData = Array.isArray(data) ? data : [];
            render_treeview(currentTreeData);
        },
        error: function (xhr) {
            console.error('Error al cargar árbol:', xhr.responseText);
        }
    });
}

function render_treeview(data) {
    const $tree = $('#treeview-seleccionar');
    if ($tree.data('treeview')) {
        $tree.treeview('remove');
    }
    $tree.empty().treeview({
        data: data,
        selectable: true,
        highlightSelected: true,
        showBorder: false,
        levels: 1, // Renderiza solo nivel 1 al inicio para ahorrar nodos DOM
        expandIcon: 'fa fa-plus',
        collapseIcon: 'fa fa-minus',
        searchResultColor: '#ffffff',
        searchResultBackColor: '#28a745',
        onNodeSelected: function (event, node) {
            if (node.Cid !== undefined) {
                $('#nodoSeleccionado').val(node.Cid);
                listar_materiales_por_categoria(node.idpivote, node.tipo || '', node.Cid);
            }
        }
    });
    aplicar_filtro_ocultacion();
}


function aplicar_filtro_ocultacion() {
    let pattern = ($('#tree-search').val() || '').toLowerCase().trim();
    let $tree = $('#treeview-seleccionar');
    
    // Limpiar estilos y mostrar todos los nodos por defecto
    $tree.find('li').removeClass('custom-search-match').css({ 'background-color': '', 'color': '' }).show();

    // Si el buscador está vacío, terminamos aquí sin llamar a clearSearch()
    if (pattern === '') {
        return;
    }

    $tree.find('li').each(function () {
        let $node = $(this);
        if ($node.text().toLowerCase().includes(pattern)) {
            $node.css({ 'background-color': '#28a745', 'color': '#ffffff' }).addClass('custom-search-match');
        }
    });

    $tree.find('li').each(function () {
        let $node = $(this);
        if ($node.hasClass('custom-search-match') || $node.find('.custom-search-match').length > 0) {
            $node.show();
            $node.parents('li').show();
        } else {
            $node.hide();
        }
    });
}

$(document).on('keyup input', '#tree-search', function () {
    aplicar_filtro_ocultacion();
});

$(document).on('click', '#btn-sort-tree', function () {
    let currentOrder = $(this).attr('data-order');
    let nextOrder = (currentOrder === 'asc') ? 'desc' : 'asc';
    $(this).attr('data-order', nextOrder);
    $('#sort-icon').text(nextOrder === 'asc' ? '↑' : '↓');

    function sortNodesRecursive(nodesArray, order) {
        if (!nodesArray || nodesArray.length === 0) return;
        nodesArray.sort(function (a, b) {
            let textA = a.nombre ? a.nombre.toLowerCase() : '';
            let textB = b.nombre ? b.nombre.toLowerCase() : '';
            return order === 'asc' ? textA.localeCompare(textB) : textB.localeCompare(textA);
        });
        nodesArray.forEach(function(node) {
            if (node.nodes && node.nodes.length > 0) sortNodesRecursive(node.nodes, order);
        });
    }

    sortNodesRecursive(currentTreeData, nextOrder);
    render_treeview(currentTreeData);
});


function fill_manoobra(id) {
    $.ajax({
        url: "{{ url('manoobracategoria') }}/" + id,
        method: "GET",
        success: function (data) {
            var $select = $('#itemmanoobra');
            let optionss = '<option value="" disabled selected>Seleccione una opción</option>';
            const listaManoObra = Array.isArray(data) ? data : Object.values(data || {});

            listaManoObra.forEach(function (manoobra) {
                if (manoobra && manoobra.id) {
                    optionss += '<option value="' + manoobra.id + '">' + manoobra.nombre + '</option>';
                }
            });
            $select.html(optionss);

            let valorCacheMO = '';
            try {
                var cache = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS));
                if (cache && cache.manoObra && $select.find('option[value="' + cache.manoObra + '"]').length > 0) {
                    valorCacheMO = cache.manoObra;
                }
            } catch (e) { console.warn(e); }

            if (valorCacheMO) {
                $select.val(valorCacheMO);
            }

            

            if (valorCacheMO && !$select.data('sincronizando')) {
                $select.trigger('change');
            }
        },
        error: function (xhr) {
            Swal.fire('Error', 'Hubo un problema al cargar las opciones: ' + xhr.responseText, 'error');
        }
    });
}



function listar_materiales_por_categoria(idNodo, tipoNodo = '', cidNodo = '') {
    let id2 = {{ $tecnico->id }};
    let idTecnologia = $('#itemtecnologia').val();

    $.ajax({
        url: "{{ route('inventariolista') }}",
        data: { 
            id1: idNodo, 
            id2: id2, 
            id_tecnologia: idTecnologia,
            tipo: tipoNodo,
            cid: cidNodo
        },
        method: 'GET',
        success: function(materiales) {
            let materialesArray = Array.isArray(materiales) ? materiales : Object.values(materiales || {});
            let $selectMat = $('#itemmanoobraamterial');

            let optionss = '<option value="" selected>Seleccione un material o mano de obra</option>';
            let registroFiltroUnico = new Set();

            materialesArray.forEach(function(material) {
                if (!material || material.id === undefined || material.id === null) return;

                let skuLimpio = material.sku ? material.sku.toString().trim() : '';
                let serieLimpia = material.serie ? material.serie.toString().trim() : '';
                let huellaUnica = `${skuLimpio}-${serieLimpia}`;

                if (registroFiltroUnico.has(huellaUnica)) return;
                registroFiltroUnico.add(huellaUnica);

                let nombreMostrar = material.categoria_nombre || material.nombre || '';
                let stockMostrar = material.cantidad ?? 1;

                optionss += `<option value="${material.id}"
                             data-centro="${material.CENTRO || 'GENERAL'}"
                             data-sku="${skuLimpio}"
                             data-stock="${stockMostrar}">DESCRIP: ${nombreMostrar} || SERIE: ${serieLimpia || 'S/N'} || CANTIDAD: ${stockMostrar} || SKU: ${skuLimpio}</option>`;
            });

            $selectMat.html(optionss).val('');
        },
        error: function(xhr) {
            Swal.fire('Error', 'No se pudieron cargar los ítems: ' + xhr.responseText, 'error');
        }
    });
    $selectMat.html(optionss).val('');
$('.filtro-combo-ligero[data-target="#itemmanoobraamterial"]').val('');


}


function fill_estructura() {
    $.ajax({
        url: "{{ route('tecnologiaarb') }}",
        method: "GET",
        success: function(data) {
            let $selectTec = $('#itemtecnologia');
            let options = '<option value="" disabled selected>Seleccione una opción</option>';
            data.forEach(function(cuenta) {
                options += `<option value="${cuenta.id}">${cuenta.nombre}</option>`;
            });
            $selectTec.html(options);

            let valorCache = '';
            try {
                var cache = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS));
                if (cache && cache.tecnologia && $selectTec.find('option[value="' + cache.tecnologia + '"]').length > 0) {
                    valorCache = cache.tecnologia;
                }
            } catch (e) { console.warn(e); }

            if (valorCache) {
                $selectTec.val(valorCache);
            }

            

            if (valorCache) {
                $selectTec.trigger('change');
            }
        },
        error: function(xhr) {
            Swal.fire('Error', 'Hubo un problema al cargar las opciones: ' + xhr.responseText, 'error');
        }
    });
}


// =========================================================================
// INICIALIZACIÓN PRINCIPAL AL CARGAR EL DOCUMENTO
// =========================================================================
$(document).ready(function () {
    // Buscador ligero para combos sin duplicar nodos DOM
$(document).on('input', '.filtro-combo-ligero', function () {
    const texto = $(this).val().toLowerCase().trim();
    const selectorDestino = $(this).data('target');
    const $select = $(selectorDestino);

    $select.find('option').each(function () {
        const $opt = $(this);
        // Mantener siempre visible la opción por defecto ("Seleccione...")
        if ($opt.val() === '') {
            $opt.show();
            return;
        }
        const coincide = $opt.text().toLowerCase().includes(texto);
        $opt.toggle(coincide);
    });

    // Si hay coincidencias y la opción actual quedó oculta, selecciona la primera visible
    const $visibles = $select.find('option:visible').not('[value=""]');
    if (texto !== '' && $visibles.length === 1) {
        $select.val($visibles.first().val());
    }
});

// Limpiar el filtro cuando el usuario elige una opción
$('#itemmanoobraamterial, #categoriafoto').on('change', function () {
    const idSelect = '#' + $(this).attr('id');
    const $inputFiltro = $('.filtro-combo-ligero[data-target="' + idSelect + '"]');
    if ($inputFiltro.val() !== '') {
        $inputFiltro.val('');
        $(this).find('option').show();
    }
});


    renderizarGaleriaFotos();
    llenaritems();
    actualizarEstadoBotonGuardar();

    $(document).on('click', function (e) {
        if ($('#panel-fotos-galeria').hasClass('open')) {
            if (!$(e.target).closest('#panel-fotos-galeria, #tab-fotos-galeria').length) {
                toggleGaleriaFotos();
            }
        }
    });



    $('#categoriafoto').on('shown.bs.select', function () {
        var $dropdown = $(this).parent().find('.dropdown-menu');
        var $searchbox = $dropdown.find('.bs-searchbox');
        $dropdown.append($searchbox);
    });

    $(document).on('dblclick', '.copiar-celda', function() {
        let textoACopiar = $(this).text().trim();
        if (textoACopiar) {
            navigator.clipboard.writeText(textoACopiar).then(function() {
                let celda = $(this);
                let colorOriginal = celda.css('background-color');
                celda.css('background-color', '#d4edda');
                setTimeout(function() { celda.css('background-color', colorOriginal); }, 400);
            }.bind(this)).catch(function(err) {
                console.error('Error al copiar:', err);
            });
        }
    });

    const $selectItem = $('#itemmanoobraamterial');
    const $inputCantidad = $('#cantidad');
    const $btnAgregar = $('#btn_agregar');

    $('#btn_agregar').off('click').on('click', function (e) {
        e.preventDefault();
        agregarItem();
    });


    $selectItem.on('changed.bs.select change', function () {
        if ($(this).val() !== "") {
            setTimeout(function () { $inputCantidad.focus().select(); }, 300);
        }
    });

    $inputCantidad.on('keydown', function (event) {
        if (event.key === "Enter") {
            event.preventDefault();
            $btnAgregar.click();
        }
    });

    $btnAgregar.off('click').on('click', function() {
        agregarItem();
    });

    $('#categoriafoto').change(function() {
        if ($(this).val() !== "") {
            $('#error-categoria').addClass('d-none').text('');
            $(this).closest('.bootstrap-select').find('.dropdown-toggle').removeClass('is-invalid').css('border', '');
            $(this).removeClass('is-invalid').css('border', '');
        }
    });

    $('#itemtecnologia').off('change').on('change', function () {
        const valor = $(this).val();
        if (valor) {
            $('#error-itemtecnologia').addClass('d-none').text('');
            $(this).closest('.bootstrap-select').find('.dropdown-toggle').removeClass('is-invalid').css('border', '');
            $(this).removeClass('is-invalid').css('border', '');
            fill_manoobra(valor);
            window.guardarSeleccionActualTecnologia();
        }
    });

$('#itemmanoobra').off('change').on('change', function () {
    const valor = $(this).val();
    if (valor) {
        fill_treeview(valor);
        window.guardarSeleccionActualManoObra();
    }
});



    $('#itemmanoobraamterial').change(function() {
        if ($(this).val() !== "") {
            $('#error-item-js').addClass('d-none').text('');
            $(this).closest('.col-12').find('.dropdown-toggle, .form-control').removeClass('is-invalid').css('border', '');
        }
    });

    fill_estructura();
});

// Mantener sesión viva cada 15 minutos
setInterval(function() {
    $.ajax({ url: "{{ route('login') }}", type: 'HEAD' });
}, 900000);

// =========================================================================
// VENTANA FLOTANTE Y ESCÁNER QR / BARRAS
// =========================================================================
const win = document.getElementById('floating-window');
const header = document.getElementById('window-header');
const btnMinimize = document.getElementById('btn-minimize');

if (btnMinimize && win) {
    btnMinimize.addEventListener('click', (e) => {
        e.stopPropagation();
        win.classList.remove('maximized');
        win.classList.toggle('minimized');
        btnMinimize.innerHTML = win.classList.contains('minimized') ? '+' : '−';
    });
}

let isDragging = false;
let offsetX, offsetY;

function startDrag(clientX, clientY) {
    if (!win || win.classList.contains('maximized')) return;
    isDragging = true;
    offsetX = clientX - win.getBoundingClientRect().left;
    offsetY = clientY - win.getBoundingClientRect().top;
    header.style.cursor = 'grabbing';
}

function moveDrag(clientX, clientY, event) {
    if (!isDragging || !win) return;
    if (event.cancelable) event.preventDefault();

    let newX = clientX - offsetX;
    let newY = clientY - offsetY;

    if (newX < 0) newX = 0;
    if (newY < 0) newY = 0;
    if (newX > window.innerWidth - win.offsetWidth) newX = window.innerWidth - win.offsetWidth;
    if (newY > window.innerHeight - win.offsetHeight) newY = window.innerHeight - win.offsetHeight;

    let porcentajeLeft = (newX / window.innerWidth) * 100;
    let porcentajeTop = (newY / window.innerHeight) * 100;

    win.style.setProperty('right', 'auto', 'important');
    win.style.setProperty('bottom', 'auto', 'important');
    win.style.setProperty('left', `${porcentajeLeft}vw`, 'important');
    win.style.setProperty('top', `${porcentajeTop}vh`, 'important');
}

function endDrag() {
    isDragging = false;
    if (header) header.style.cursor = 'move';
}

if (header) {
    header.addEventListener('mousedown', (e) => startDrag(e.clientX, e.clientY));
    document.addEventListener('mousemove', (e) => moveDrag(e.clientX, e.clientY, e));
    document.addEventListener('mouseup', endDrag);

    header.addEventListener('touchstart', (e) => startDrag(e.touches[0].clientX, e.touches[0].clientY), { passive: false });
    document.addEventListener('touchmove', (e) => moveDrag(e.touches[0].clientX, e.touches[0].clientY, e), { passive: false });
    document.addEventListener('touchend', endDrag);
}

const treeviewEl = document.getElementById('treeview-seleccionar');
let lastTouchTime = 0;

function ejecutarSeleccionNodo(nodo) {
    if (!win || !btnMinimize) return;
    win.classList.remove('maximized');
    win.classList.add('minimized');
    btnMinimize.textContent = '+';
    nodo.style.backgroundColor = '#d4edda';
    setTimeout(() => { nodo.style.backgroundColor = ''; }, 500);
}

if (treeviewEl) {
    treeviewEl.addEventListener('touchend', (e) => {
        const targetNode = e.target.closest('li');
        if (!targetNode) return;
        const currentTime = Date.now();
        if ((currentTime - lastTouchTime) < 300 && (currentTime - lastTouchTime) > 0) {
            e.preventDefault();
            ejecutarSeleccionNodo(targetNode);
        }
        lastTouchTime = currentTime;
    });

    treeviewEl.addEventListener('dblclick', (e) => {
        const targetNode = e.target.closest('li');
        if (targetNode) ejecutarSeleccionNodo(targetNode);
    });
}

let ultimoScrollTop = 0;
window.addEventListener('scroll', () => {
    if (!win) return;
    const despliegueScroll = window.pageYOffset || document.documentElement.scrollTop;
    if (despliegueScroll < 0) return;
    if (despliegueScroll > ultimoScrollTop && despliegueScroll > 30) {
        win.classList.add('scrolled');
    } else {
        win.classList.remove('scrolled');
    }
    ultimoScrollTop = despliegueScroll <= 0 ? 0 : despliegueScroll;
}, { passive: true });

let scanner = null;
let escaneando = false;
let scriptQRCargado = false;
let lastInputTime = 0;


function cargarLibreriaQR() {
    return new Promise((resolve, reject) => {
        if (scriptQRCargado || typeof Html5Qrcode !== 'undefined') {
            scriptQRCargado = true;
            resolve();
            return;
        }
        Swal.fire({
            title: 'Iniciando escáner...',
            text: 'Preparando cámara',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        const script = document.createElement('script');
        script.src = "{{ asset('js/html5-qrcode.min.js') }}";
        script.onload = () => {
            scriptQRCargado = true;
            Swal.close();
            resolve();
        };
        script.onerror = () => {
            Swal.close();
            reject(new Error('No se pudo cargar el módulo de escaneo.'));
        };
        document.body.appendChild(script);
    });
}

const skuInput = document.getElementById("SKU");
if (skuInput) {
    skuInput.addEventListener("keydown", function (e) {
        const now = Date.now();
        const delta = now - lastInputTime;
        lastInputTime = now;

        if (e.key === "Enter") {
            e.preventDefault();
            let sku = this.value.trim();
            if (sku === "") { this.focus(); return; }

            const isScanner = delta < 80;
            const cantidades = $("#cantidad").val();

            if (isScanner) {
                if (cantidades == 1 || cantidades === "") $("#cantidad").val(1);
                $("#SKU").val("");
                $("#SKU").focus();
                agregarProductoScanner(sku);
            } else {
                $("#cantidad").val(sku);
                $("#SKU").val("");
                $("#SKU").focus();
            }
        }
    });
}

function cargarScriptQR() {
    return new Promise((resolve, reject) => {
        if (scriptQRCargado || typeof Html5Qrcode !== 'undefined') {
            scriptQRCargado = true;
            resolve();
            return;
        }
        Swal.fire({
            title: 'Preparando cámara...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });
        const script = document.createElement('script');
        script.src = "{{ asset('js/html5-qrcode.min.js') }}";
        script.onload = () => {
            scriptQRCargado = true;
            Swal.close();
            resolve();
        };
        script.onerror = () => {
            Swal.close();
            reject(new Error('No se pudo cargar el lector de códigos.'));
        };
        document.body.appendChild(script);
    });
}

window.iniciarScanner = async function(tipo = "barra") {
    if (escaneando) return;

    try {
        await cargarScriptQR();
    } catch (err) {
        Swal.fire('Error', err.message, 'error');
        return;
    }

    let elementoLector = tipo === "barra" ? "readerbarra" : "reader";
    scanner = new Html5Qrcode(elementoLector);
    escaneando = true;

    scanner.start(
        { facingMode: "environment" },
        {
            fps: 5,
            qrbox: tipo === "barra" ? { width: 250, height: 150 } : 250,
            videoConstraints: {
                facingMode: "environment",
                width: { ideal: 640 },
                height: { ideal: 480 }
            }
        },
        (codigo) => {
            window.StopScanner();
            agregarProductoScanner(codigo);
            Swal.fire({ icon: 'warning', title: 'Se ha seleccionado un producto', text: 'Código: ' + codigo });
        },
        () => {}
    ).catch(err => {
        escaneando = false;
        scanner = null;
        console.error("Error al iniciar cámara:", err);
    });
};

window.StopScanner = function() {
    if (!scanner) return;
    const instancia = scanner;
    scanner = null;
    escaneando = false;

    instancia.stop()
        .then(() => instancia.clear())
        .catch(() => {
            try { instancia.clear(); } catch (e) {}
        });
};

document.getElementById('btn-qr')?.addEventListener('click', (e) => { e.preventDefault(); window.iniciarScanner('qr'); });
document.getElementById('btn-barra')?.addEventListener('click', (e) => { e.preventDefault(); window.iniciarScanner('barra'); });
document.getElementById('btn-stop')?.addEventListener('click', (e) => { e.preventDefault(); window.StopScanner(); });
$(".card-bt button").off('click').on('click', function(e) { e.preventDefault(); });

document.addEventListener('visibilitychange', () => {
    if (document.hidden && escaneando) {
        window.StopScanner();
    }
});
</script>
@endpush
