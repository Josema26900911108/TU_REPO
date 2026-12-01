@extends('layouts.app')

@section('title', 'Editar usuario')

@push('css')
<!-- Bootstrap-Select -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">

<!-- jQuery UI -->
<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<!-- Bootstrap Treeview -->
<link rel="stylesheet" href="{{ asset('css/bootstrap-treeview.min.css') }}">
<!-- SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<!-- Gijgo (si se usa) -->
<link href="https://unpkg.com/gijgo@1.9.14/css/gijgo.min.css" rel="stylesheet" type="text/css" />
<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
<!-- Enlace oficial de jsDelivr Versión 5 compatible con jQuery y Celulares -->
<script src="https://cdn.jsdelivr.net/npm/signature_pad@5.1.3/dist/signature_pad.umd.min.js" crossorigin="anonymous"></script>

<style>
#preview { display: flex; flex-wrap: wrap; margin-top: 10px; gap: 10px; }
.photo-container { position: relative; display: inline-block; }
.photo-container img { max-width: 100px; border: 2px solid #ccc; border-radius: 5px; }
.btn-remove { position: absolute; top: 0; right: 0; background: red; color: white; border: none; border-radius: 50%; width: 25px; height: 25px; cursor: pointer; }
</style>
<style>
/* ============================================================
   PESTAÑA LATERAL TIPO SEPARADOR DE LIBROS
   ============================================================ */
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

#tab-fotos-galeria.open {
    right: 380px; /* ancho del panel */
}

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

/* Panel desplegable */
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

#panel-fotos-galeria.open {
    right: 0;
}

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

.galeria-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
}

.galeria-item {
    overflow: hidden;
    max-width: 100%;
}

.galeria-item:hover {
    transform: scale(1.02);
}

.galeria-item img {
    width: 100%;
    height: 110px;
    object-fit: cover;
    display: block;
    background-color: #e9ecef; /* Color de fondo si la imagen no carga */
}

.galeria-item .galeria-caption {
    font-size: 10px;
    padding: 4px 6px;
    color: #555;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.galeria-item .btn-edit-overlay {
    position: absolute;
    top: 4px;
    right: 4px;
    background: rgba(13, 110, 253, 0.9);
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
}

/* ============================================================
   MODAL EDITOR DE OVERLAYS
   ============================================================ */
#modalEditorFoto .canvas-wrapper {
    position: relative;
    background: #000;
    max-height: 65vh;
    overflow: auto;
    text-align: center;
}

#canvasEditor {
    max-width: 100%;
    display: block;
    margin: 0 auto;
    cursor: crosshair;
}

.overlay-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding: 10px;
    background: #f0f2f5;
    border-bottom: 1px solid #ddd;
}

.overlay-toolbar button {
    flex: 1 1 45%;
}

/* Overlays activos sobre el canvas */
.overlay-text-box {
    position: absolute;
    color: #fff;
    text-shadow: 1px 1px 3px #000, -1px -1px 3px #000;
    font-weight: bold;
    font-size: 14px;
    user-select: none;
    padding: 2px 4px;
    cursor: move;
    border: 1px dashed transparent;
}

.overlay-text-box:hover {
    border-color: #ffc107;
}

.overlay-logo-box {
    position: absolute;
    cursor: move;
    max-width: 90px;
    border: 1px dashed transparent;
}

.overlay-logo-box:hover {
    border-color: #ffc107;
}

.overlay-brujula {
    position: absolute;
    cursor: move;
    width: 55px;
    height: 55px;
}
</style>
<style>

    #itemmanoobraamterial {
    width: 100%;       /* ocupa todo el ancho del contenedor */
    white-space: normal; /* permite que el texto largo se divida en varias líneas */
    font-size: 14px;   /* ajustar tamaño en móviles */
}
    .treeview {
    min-height:20px;
    padding:19px;
    margin-bottom:20px;
    background-color:#fbfbfb;
    border:1px solid #999;
    -webkit-border-radius:4px;
    -moz-border-radius:4px;
    border-radius:4px;
    -webkit-box-shadow:inset 0 1px 1px rgba(0, 0, 0, 0.05);
    -moz-box-shadow:inset 0 1px 1px rgba(0, 0, 0, 0.05);
    box-shadow:inset 0 1px 1px rgba(0, 0, 0, 0.05)
}
.treeview li {
    list-style-type:none;
    margin:0;
    padding:10px 5px 0 5px;
    position:relative
}
.treeview li::before, .treeview li::after {
    content:'';
    left:-20px;
    position:absolute;
    right:auto
}
.treeview li::before {
    border-left:1px solid #999;
    bottom:50px;
    height:100%;
    top:0;
    width:1px
}
.treeview li::after {
    border-top:1px solid #999;
    height:20px;
    top:25px;
    width:25px
}
.treeview li span:not(.glyphicon) {
    -moz-border-radius:5px;
    -webkit-border-radius:5px;
    border-radius:5px;
    display:inline-block;
    padding:4px 9px;
    text-decoration:none
}
.treeview li.parent_li>span:not(.glyphicon) {
    cursor:pointer
}
.treeview>ul>li::before, .treeview>ul>li::after {
    border:0
}
.treeview li:last-child::before {
    height:30px
}
.treeview li.parent_li>span:not(.glyphicon):hover, .treeview li.parent_li>span:not(.glyphicon):hover+ul li span:not(.glyphicon) {
    background:#eee;
    border:1px solid #999;
    padding:3px 8px;
    color:#000
}
/* Oculta los nodos del árbol que no coinciden con la búsqueda */
.treeview .node-hidden {
    display: none !important;
}

#contextMenu {
    background-color: white;
    border: 1px solid #ccc;
    z-index: 1000;
    display: none;
    position: absolute;
}

#contextMenu li {
    list-style: none;
    padding: 8px 12px;
}

#contextMenu li:hover {
    background-color: #f0f0f0;
}
.menu .accordion-heading {  position: relative; }
.menu .accordion-heading .edit {
    position: absolute;
    top: 8px;
    right: 30px;
}
.menu .treeview node-treeview { border-left: 4px solid #f38787; }
.menu .item-node { border-left: 4px solid #65c465; }
.menu .node-treeview { border-left: 4px solid #98b3fa; }
.menu .collapse.in { overflow: visible; }

/* Contenedor principal en la esquina superior derecha */
.floating-window {
    position: fixed !important;
    bottom: 5% !important;   /* Se adapta al 5% de la altura de cualquier pantalla */
    right: auto !important;    /* Se adapta al 5% del ancho de cualquier pantalla */
    top: auto !important;
    left: 5% !important;
    
    /* Tamaños máximos para que no se desborde en celulares pequeños */
    width: 300px;
    max-width: 85vw;         /* Nunca ocupará más del 85% del ancho del celular */
    height: 400px;
    max-height: 70vh;        /* Nunca ocupará más del 70% de la altura del celular */
    
    background-color: #ffffff;
    border: 1px solid #ccc;
    border-radius: 8px;
    box-shadow: 0 4px 25px rgba(0, 0, 0, 0.25);
    display: flex !important; 
    visibility: visible !important;
    opacity: 1 !important;    
    flex-direction: column;
    overflow: hidden;
    z-index: 99999 !important;
    
    /* Aceleración por hardware para evitar fallos de carga en móviles */
    transform: translate3d(0, 0, 0); 
    -webkit-transform: translate3d(0, 0, 0);
    transition: height 0.2s ease, width 0.2s ease;
}

/* Barra superior de arrastre */
.window-header {
    padding: 10px 14px;
    background-color: #007bff;
    color: white;
    cursor: move;
    display: flex !important;
        justify-content: space-between !important;
    align-items: center !important;
    user-select: none;
    width: 100% !important;
    box-sizing: border-box !important;

}


..window-title {
    font-weight: bold;
    font-family: sans-serif;
}

.window-controls {
    display: flex !important;
    gap: 6px;
    align-items: center !important;
    flex-shrink: 0 !important; /* Prohíbe terminantemente que el título los aplaste */
    margin-left: auto !important; /* Los empuja magnéticamente a la derecha */
}

.win-btn {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    border-radius: 4px;
    width: 24px;
    height: 24px;
    cursor: pointer;
    font-weight: bold;
}

.win-btn:hover {
    background: rgba(255, 255, 255, 0.4);
}

.window-content {
    padding: 15px;
    flex-grow: 1;
    overflow-y: auto;
}

/* Estado Minimizado adaptable */
.floating-window.minimized {
    height: 45px !important; 
    width: 220px;
    max-width: 60vw;
}

.floating-window.minimized .window-content {
    display: none;
}

/* --- CONFIGURACIÓN DE MAXIMIZADO ABSOLUTO E INMÓVIL --- */
.floating-window.maximized {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    
    /* 🌟 CORRECCIÓN RADICAL: Le restamos 30 píxeles al ancho de la pantalla (Viewport) 
       Esto empuja a los botones a la izquierda, obligándolos a aparecer a la vista */
    width: calc(100vw - 30px) !important;
    max-width: calc(100vw - 30px) !important;
    
    /* Mantiene la altura completa de la pantalla */
    height: 100vh !important;
    max-height: 100vh !important;
    
    border-radius: 0px !important;
    margin: 0px !important;
    padding: 0px !important;
    box-sizing: border-box !important;
    z-index: 999999999 !important; /* Máxima prioridad perimetral */
    transform: none !important;  
    -webkit-transform: none !important;
}

/* 2. Forzar que el encabezado maximizado respete un colchón a la derecha */
.floating-window.maximized .window-header {
    background-color: #1e293b !important; /* Tono oscuro profesional */
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    width: 100% !important;
    height: 48px !important;
    box-sizing: border-box !important;
    
    /* COLCHÓN DE SEGURIDAD CRÍTICO: Empuja los botones hacia el interior del cristal */
    padding-right: 25px !important; 
    padding-left: 15px !important;
}

/* 3. Asegurar que los botones nunca se encojan ni se desplacen */
.floating-window.maximized .window-controls {
    display: flex !important;
    gap: 8px !important;
    align-items: center !important;
    flex-shrink: 0 !important; /* Prohíbe que el título o el espacio los aplaste */
    margin-left: auto !important; /* Los pega magnéticamente a la derecha */
}

/* 4. Forzar visibilidad y tamaño táctil en los botones */
.floating-window.maximized .win-btn {
    background: rgba(255, 255, 255, 0.2) !important;
    color: #ffffff !important;
    border: 1px solid rgba(255, 255, 255, 0.4) !important;
    width: 28px !important;
    height: 28px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}



/* Contenedor del título e icono */
.window-title-container {
    display: flex !important;
    align-items: center !important;
    gap: 8px;
    min-width: 0 !important; /* Clave: permite que el contenedor se encoja en móviles */
    flex: 1 !important;
    font-weight: bold;
    font-family: sans-serif;
}

/* El icono siempre mantiene su tamaño */
.window-icon {
    font-size: 16px;
    flex-shrink: 0;
}

/* Estilo inicial del texto (Visible) */
.window-title-text {
    display: inline-block;
    max-width: 200px; /* Ajusta según el largo de tu texto */
    opacity: 1;
    white-space: nowrap;
    overflow: hidden;
    transition: max-width 0.4s ease, opacity 0.3s ease, margin 0.4s ease;
    text-overflow: ellipsis !important; /* Si el texto no cabe, muestra "..." en lugar de empujar */
    min-width: 0 !important;
}

/* --- ESTADO CONTRAÍDO (Cuando el usuario baja en la página) --- */

/* Oculta el texto suavemente */
.floating-window.scrolled .window-title-text {
    max-width: 0px;
    opacity: 0;
    margin: 0;
}

/* Opcional: Hace la ventana un poco más angosta en modo minimizado 
   cuando el usuario está leyendo el contenido del ERP abajo */
.floating-window.minimized.scrolled {
    width: 90px !important; /* Espacio suficiente solo para el icono y los botones */
}


</style>
<style>
/* 1. Forzar al contenedor principal a ocupar el 100% real de la pantalla móvil */
.bootstrap-select, 
.bootstrap-select .dropdown-toggle,
.select-buscador {
    width: 100% !important;
    max-width: 100% !important;
}

/* 2. Transformar el menú desplegable en una estructura de tabla limpia */
.bootstrap-select .dropdown-menu {
    max-width: 100% !important;
    width: 100% !important;
    padding: 0 !important;
    margin: 5px 0 0 0 !important;
    border: 1px solid #dee2e6 !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.15) !important;
    border-radius: 8px !important;
    overflow-x: auto !important; /* Permitir scroll horizontal si el texto es muy largo en celulares */
}

/* Encabezado simulado de tabla dentro del buscador (Opcional, si deseas rotular columnas) */
.bootstrap-select .dropdown-menu::before {
    content: "CATÁLOGO DE MATERIALES DISPONIBLES";
    display: block;
    background-color: #f8f9fa;
    color: #495057;
    font-weight: bold;
    font-size: 11px;
    text-align: center;
    padding: 8px;
    border-bottom: 2px solid #dee2e6;
    letter-spacing: 0.5px;
}


/* 3. Estilizar los elementos (filas) de la lista como renglones de tabla */
.bootstrap-select .dropdown-menu li {
    border-bottom: 1px solid #edf2f7 !important;
    margin: 0 !important;
    padding: 0 !important;
}

/* Cebra interlineado para identificar filas fácilmente en el camión o ruta */
.bootstrap-select .dropdown-menu li:nth-child(even) {
    background-color: #fcfcfc !important;
}

/* 4. Centrar y dar formato al texto dentro de cada fila */
.bootstrap-select .dropdown-menu li a {
    display: block !important;
    padding: 12px 15px !important;
    text-align: center !important; /* Centrado absoluto de los datos */
    color: #2d3748 !important;
    font-size: 13px !important;
    font-family: monospace, sans-serif !important; /* Estilo ordenado para SKUs y Series */
    white-space: normal !important; /* Permitir que el texto salte de línea si la pantalla es chica */
    word-break: break-word !important;
}

/* Efecto Hover táctil para móviles al pasar el dedo o seleccionar */
.bootstrap-select .dropdown-menu li a:hover,
.bootstrap-select .dropdown-menu li.selected a {
    background-color: #e2e8f0 !important;
    color: #1a202c !important;
    font-weight: bold !important;
}

/* 5. Ajustar el cuadro de texto del buscador interno (LiveSearch) */
.bootstrap-select .bs-searchbox {
    padding: 10px !important;
    background-color: #ffffff !important;
}

.bootstrap-select .bs-searchbox .form-control {
    border-radius: 20px !important;
    padding: 8px 15px !important;
    text-align: center !important; /* Centrar también lo que escribe el técnico */
    border: 1px solid #cbd5e0 !important;
}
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
        <div id="galeriaFotosGrid" class="galeria-grid">
            {{-- Se llena por JS --}}
        </div>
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

            <!-- Toolbar de overlays -->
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
        {{-- Aquí se inyectan los overlays --}}
    </div>
</div>

<!-- 🌟 NUEVO: Campo de observaciones -->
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

    <button type="button" class="btn btn-warning btn-sm" onclick="recuperarCacheDesdeServidor()">
    <i class="fa-solid fa-cloud-arrow-down me-1"></i> Recuperar Materiales del Servidor
</button>

        <!-- Menú Contextual -->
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
                $tipo_orden=$orden->Tipo_servicio;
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
                    <select name="itemtecnologia" id="itemtecnologia" class="form-control selectpicker" data-live-search="true" data-size="10" content="CATALOGO DE TECNOLOGIA">
                    </select>
                    @error('itemtecnologia')
                    <small class="text-danger">{{ '*'.$message }}</small>
                    @enderror
                </div>
            </div>

                <!-- Select Mano de Obra -->
                <div class="row mb-4">
                    <label for="itemmanoobra" class="col-lg-2 col-form-label">Seleccione Mano de Obra:</label>
                    <div class="col-lg-6">
                        <select name="itemmanoobra" id="itemmanoobra" class="form-control selectpicker" data-live-search="true" data-size="10">
                        </select>
                        @error('itemmanoobra')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>
                </div>

            <hr class="my-4">

            <!-- Sección de Asignación de Items (Reemplaza la tabla deformada) -->
            <div class="card mb-4">
                <div class="card-header bg-secondary text-white text-center fw-bold">
                    Asignado
                </div>
                <div class="card-body">
<div class="card-bt">
    <!-- Botón Escáner QR -->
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

    <!-- Botón Escáner de Barra -->
    <button type="button" id="btn-barra" class="btn btn-secundary">
        <svg xmlns="http://w3.org" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
        <rect x="1" y="2" width="1" height="12"/>
        <rect x="3" y="2" width="2" height="12"/>
        <rect x="6" y="2" width="1" height="12"/>
        <rect x="8" y="2" width="2" height="12"/>
        <rect x="11" y="2" width="1" height="12"/>
        <rect x="13" y="2" width="2" height="12"/>
        </svg>
    </button>

    <!-- Botón Detener Escáner -->
    <button type="button" id="btn-stop" class="btn btn-danger">
        <svg xmlns="http://w3.org" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
        <rect x="2" y="2" width="12" height="12" rx="2"/>
        <rect x="5" y="5" width="6" height="6" fill="white"/>
        </svg>
    </button>
</div>

<div id="reader" style="width:100%"></div>
<div id="readerbarra" style="width:100%"></div>



                            <!-----SKU---->
                        <div  class="row mb-3 justify-content-center">
                            <label for="SKU" class="form-label">SKU:</label>
                            <input type="text" name="SKU" id="SKU" class="form-control">
                        </div>

                    <input type="hidden" name="nodoSeleccionado" id="nodoSeleccionado">
                    
<!-- Seleccione Item Optimizado para Pantallas Móviles -->
<div class="row mb-3 justify-content-center align-items-center">
    <!-- col-12 en móviles toma el ancho completo para que no se amontone con el texto -->
    <label for="itemmanoobraamterial" class="col-12 col-lg-2 col-form-label text-center text-lg-end mb-1 mb-lg-0">
        <strong>Seleccione Item:</strong>
    </label>
    <div class="col-12 col-lg-6">
        <!-- Añadimos 'w-100' para anular la rigidez nativa del componente -->
        <select name="itemmanoobraamterial" id="itemmanoobraamterial" class="form-control select-buscador w-100" data-live-search="true" data-size="10">
            <!-- Opción inicial vacía para forzar la selección -->
            <option value="" selected disabled>-- Seleccione un ítem obligatorio --</option>
        </select>

        <!-- Mensaje de error personalizado para JavaScript -->
        <small id="error-item-js" class="text-danger d-none d-block text-center mt-1"></small>

        <!-- Mensaje de error de validación del servidor (Laravel) -->
        @error('itemmanoobraamterial')
        <small class="text-danger d-block text-center mt-1">{{ '*'.$message }}</small>
        @enderror
    </div>
</div>



                    <!-- Botón Cámara -->
                    <div class="row mb-3 justify-content-center">
                        <div class="col-lg-8">
                            <button id="btnAbrirCamaraNativa" type="button" class="btn btn-primary w-100">
                                📸 Activar Cámara Nativa
                            </button>
                            <input type="file" id="inputCamaraNativa" accept="image/jpeg, image/jpg" capture="environment" style="display: none;">
 <select name="categoriafoto" id="categoriafoto" class="form-control selectpicker mt-2" title="-- Seleccione una Categoría --" data-live-search="true" style="display:none;">
 <!-- Opción por defecto vacía que fuerza la selección --> <option value="" selected disabled>-- Seleccione una Categoría --</option> 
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
<option value="SWITCH">SWITCH</option></select>
<small id="error-categoria" class="text-danger d-none mt-1"></small>
                            <div id="preview" class="mt-2"></div>
                        </div>
                    </div>

                    <!-- Cantidad y Botón Agregar -->
                    <div class="row justify-content-center align-items-end">
                        <div class="col-sm-4 mb-2">
                            <label for="cantidad" class="form-label">Cantidad:</label>
                            <input type="number" name="cantidad" id="cantidad" class="form-control" step="1" min="1" value="1">
                            <input type="hidden" name="Tipo_Orden" id="Tipo_Orden" value="{{ $tipo_orden }}">
                        </div>
                        <div class="col-sm-4 mb-2 text-end">
                            <button type="button" id="btn_agregar" class="btn btn-primary w-100">Agregar</button>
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
                            <!-- Los detalles del comprobante se cargarán aquí -->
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
        <!-- Vista previa de la firma una vez capturada -->
        <div id="vistaPreviaFirma" class="mt-3 text-center d-none">
            <small class="text-muted d-block mb-1">Firma Cargada:</small>
            <img id="imgFirma" src="" class="img-thumbnail" style="max-height: 120px;">
        </div>
        <!-- Input Oculto para enviar la firma en Base64 a Laravel -->
        <input type="hidden" name="firma_base64" id="firma_base64">
    </div>
</div>

<!-- Modal de Bootstrap Fullscreen Real -->
<div class="modal fade" id="modalFirma" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalFirmaLabel" aria-hidden="true">
    <!-- modal-fullscreen elimina bordes; m-0 quita márgenes; w-100 y h-100 fuerzan el tamaño total -->
    <div class="modal-dialog modal-fullscreen m-0 w-100 h-100" style="max-width: 100%;">
        <!-- min-vh-100 asegura el alto total del dispositivo; border-0 y rounded-0 quitan estilos de tarjeta -->
        <div class="modal-content min-vh-100 border-0 rounded-0 d-flex flex-column">
            
            <!-- Cabecera del modal (Fija arriba) -->
            <div class="modal-header bg-dark text-white border-0 rounded-0 py-3">
                <h5 class="modal-title" id="modalFirmaLabel">
                    <i class="fas fa-signature me-2"></i> Firma del Cliente
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <!-- Cuerpo del modal (Ocupa todo el espacio central disponible) -->
            <!-- flex-grow-1 estira el contenedor; p-2 minimiza espacios internos -->
            <div class="modal-body bg-light text-center d-flex flex-column flex-grow-1 p-2">
                <p class="small text-muted mb-2">Por favor, firme dentro del recuadro blanco:</p>
                
                <!-- Contenedor del Canvas estirado al máximo con flex-grow-1 -->
                <div class="wrapper-canvas border rounded bg-white shadow-sm flex-grow-1 w-100" style="position: relative;">
                    <!-- El canvas se adapta dinámicamente al 100% de este contenedor -->
                    <canvas id="canvasFirma" style="position: absolute; left: 0; top: 0; width: 100%; height: 100%; cursor: crosshair;"></canvas>
                </div>
            </div>
            
            <!-- Pie del modal (Fijo abajo) -->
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
            <button type="button" onclick="prepareForm('S','S')" class="btn btn-success">Cerrar y Guardar</button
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

    <!-- Contenedor de Filtros y Ordenamiento -->
    <div class="window-filters" style="padding: 8px; display: flex; gap: 5px; background: #f5f5f5; border-bottom: 1px solid #ddd;">
        <!-- CAMBIO: type="search" para incluir la X nativa del navegador -->
        <input type="search" id="tree-search" class="form-control form-control-sm" placeholder="Buscar material o SKU..." style="flex: 1; padding: 4px 8px; font-size: 13px;">
<button type="button" id="btn-sort-tree" class="btn btn-sm btn-secondary" data-order="asc" title="Ordenar" style="padding: 4px 8px;">
    Sort <span id="sort-icon">↑</span>
</button>

    </div>

    <div id="window-content" class="window-content">
        <div id="treeview-seleccionar" class="treeview">
            <ul>
                <li>Nodo Raíz
                    <ul>
                        <li>Hijo 1</li>
                        <li>Hijo 2</li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</div>


<button type="button" id="btnLimpiarSincronizar" class="btn btn-warning">
    <i class="fa-solid fa-rotate"></i> Limpiar Caché y Sincronizar
</button>


@endsection

<!-- ESTILOS VISUALES DEL BOTÓN FLOTANTE -->
<style>
    .btn-flotante-camara {
        position: fixed;
        bottom: 25px;       /* Distancia desde la parte inferior */
        right: 25px;        /* Distancia desde la derecha */
        width: 65px;        /* Tamaño cómodo para pantallas móviles */
        height: 65px;
        background-color: #198754; /* Verde success de Bootstrap */
        color: white;
        border: none;
        border-radius: 50%; /* Botón circular */
        box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.3); /* Sombra de relieve */
        z-index: 9999;      /* Fuerza a que flote sobre todo el contenido */
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        cursor: pointer;
        transition: transform 0.2s ease, background-color 0.2s ease;
    }

    /* Comportamiento al presionar el botón en el celular */
    .btn-flotante-camara:hover, .btn-flotante-camara:active {
        transform: scale(1.1);
        background-color: #157347;
    }

    .btn-flotante-camara .icono-camara {
        margin-bottom: -4px;
    }
    .btn-flotante-camara .icono-disquete {
        font-size: 14px;
    }
</style>

<!-- BOTÓN FLOTANTE HTML -->
<button id="btnGuardarFotoContinuar" type="button" class="btn-flotante-camara" title="Guardar Foto y Agregar Otra">
    <span class="icono-camara">📸</span>
    <span class="icono-disquete">💾</span>
</button>

@push('js')
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Bootstrap-Select -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Bootstrap Treeview -->
<script src="{{ asset('js/bootstrap-treeview.js') }}"></script>
<!-- jQuery UI -->
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<!-- Agrega esto en tu vista Blade antes de tu script -->
<script src="https://cloudflare.com"></script>


<script>
    // ============================================================
// GALERÍA DE FOTOS EXISTENTES + EDITOR DE OVERLAYS
// ============================================================

// =========================================================================
// 1. VARIABLES GLOBALES
// =========================================================================
let FOTOS_REGISTRADAS = @json($fotosRegistradas ?? []);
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
// 4. GALERÍA LATERAL DE FOTOS
// =========================================================================
function toggleGaleriaFotos() {
    $('#tab-fotos-galeria').toggleClass('open');
    $('#panel-fotos-galeria').toggleClass('open');
}

function renderizarGaleriaFotos() {
    const $grid = $('#galeriaFotosGrid');
    $grid.empty();

    if (!FOTOS_REGISTRADAS || FOTOS_REGISTRADAS.length === 0) {
        $('#galeriaVacia').removeClass('d-none');
        $('#contadorFotosGaleria').text('0');
        return;
    }

    $('#galeriaVacia').addClass('d-none');
    $('#contadorFotosGaleria').text(FOTOS_REGISTRADAS.length);

    FOTOS_REGISTRADAS.forEach(function(foto) {
        let url = foto.fotografia || '';
        if (!url.startsWith('http')) {
            url = url.replace(/\\/g, '/');
            url = "{{ asset('storage') }}/" + url;
        }

        const nombre = (foto.fotografia || '').split('/').pop();
        const imgFallback = "{{ asset('img/no-image.png') }}";

        const $item = $(
            '<div class="galeria-item" data-id="' + foto.id + '">' +
                '<img src="' + url + '" alt="' + nombre + '" loading="lazy" onerror="this.src=\'' + imgFallback + '\'">' +
                '<button type="button" class="btn-edit-overlay" title="Editar overlays">✏️</button>' +
                '<div class="galeria-caption">' + nombre + '</div>' +
            '</div>'
        );


        $item.find('img').on('click', function () {
            Swal.fire({ imageUrl: url, imageAlt: nombre, showCloseButton: true, showConfirmButton: false, width: '90%' });
        });

        $item.find('.btn-edit-overlay').on('click', function (e) {
            e.stopPropagation();
            e.preventDefault();
            abrirEditorFoto(foto);
        });

        $grid.append($item);
    });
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
                console.log('✅ Galería lateral actualizada:', FOTOS_REGISTRADAS.length, 'fotos.');
            }
        },
        error: function(xhr) {
            console.error('❌ Error al recargar galería:', xhr.responseText);
        }
    });
}


function recargarGaleriaFotos() {
    $.get("{{ url('/expediente/fotos-orden') }}/{{ $orden->Orden }}", function(nuevasFotos) {
        if (Array.isArray(nuevasFotos)) {
            FOTOS_REGISTRADAS = nuevasFotos;
            renderizarGaleriaFotos();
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
                    actualizarArrayOverlays();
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
    actualizarArrayOverlays();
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
        start: function () {
            fueArrastrado = true;
        },
        stop: function () {
            const $this = $(this);
            const uuid = $this.attr('data-uuid');
            const ovRef = overlaysActivos.find(function(o) { return o.uuid === uuid; });
            if (ovRef) {
                ovRef.x = parseInt($this.css('left'));
                ovRef.y = parseInt($this.css('top'));
                actualizarArrayOverlays();
            }
            setTimeout(function() { fueArrastrado = false; }, 150);
        }
    });

    // Si es un overlay de GPS, abrir Google Maps con un clic limpio (sin arrastrar)
    if (ov.tipo === 'texto' && (ov.contenido || '').includes('📍')) {
        $el.css('cursor', 'pointer').attr('title', 'Clic para abrir en Google Maps (doble clic para eliminar)');

        $el.on('click', function (e) {
            if (fueArrastrado) return;
            e.stopPropagation();

            // Extraer latitud y longitud del texto del overlay o de gpsActual
            const texto = $(this).text();
            const match = texto.match(/(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/);

            const lat = match ? match[1] : gpsActual.lat;
            const lng = match ? match[2] : gpsActual.lng;

            if (lat && lng) {
                const mapsUrl = 'https://google.com' + lat + ',' + lng;
                window.open(mapsUrl, '_blank');
            }
        });
    }

    $el.on('dblclick', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const uuid = $(this).attr('data-uuid');
        overlaysActivos = overlaysActivos.filter(function(o) { return o.uuid !== uuid; });
        $(this).remove();
        actualizarArrayOverlays();
    });

    $wrapper.append($el);
}

function actualizarArrayOverlays() {
    // Reservado para sincronizaciones futuras
}

// =========================================================================
// 6. GUARDAR METADATOS, OVERLAYS Y LÍNEAS EN LARAVEL
// =========================================================================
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

            Swal.fire({
                icon: 'success',
                title: 'Guardado',
                text: 'Los cambios se guardaron correctamente.',
timer: 1600,
showConfirmButton: false
});
},
error: function (xhr) {
Swal.fire(
'Error',
'No se pudo guardar: ' + (xhr.responseJSON ? xhr.responseJSON.message : xhr.responseText),
'error'
);
}
});
}
// =========================================================================
// 7. INICIALIZACIÓN AL CARGAR LA PÁGINA
// =========================================================================
$(document).ready(function () {
renderizarGaleriaFotos();
$(document).on('click', function (e) {
if ($('#panel-fotos-galeria').hasClass('open')) {
if (!$(e.target).closest('#panel-fotos-galeria, #tab-fotos-galeria').length) {
toggleGaleriaFotos();
}
}
});
$('#btnAbrirGaleriaFotos').off('click').on('click', function(e) {
e.preventDefault();
toggleGaleriaFotos();
});
$('#btnCerrarGaleriaFotos').off('click').on('click', function(e) {
e.preventDefault();
toggleGaleriaFotos();
});
});

    // 1. Capturamos la orden actual de forma segura desde Laravel Blade
    const ordenActualCache = "{{ $orden->Orden }}";

    // 2. La llave ahora es única por cada orden de trabajo
    const llaveCache = 'cache_materiales_' + ordenActualCache;

    // 3. Declaramos allItems leyendo la llave exclusiva de esta orden
    let allItems = JSON.parse(localStorage.getItem(llaveCache)) || [];

    // 4. Control dinámico del contador para esta orden específica
    let cont = allItems.length > 0 ? Math.max(...allItems.map(i => i.index || 1)) + 1 : 1;


    // 3. Variables de control de fotos y periféricos (Inician limpias por cada sesión)
    let photosForItem = []; // fotos del ítem actual
    let stream;
    let itemsEliminados = []; // Arreglo para registrar los IDs que el backend debe borrar

// Botón 1: Tu botón original (Fuerza lectura de movimientomateriales)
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

// Botón 2: El botón nuevo (Recupera el avance guardado en cache_ordenes_pendientes tras >3 días)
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

// Función unificada que recibe el modo ('movimientos' o 'cache_bd')
function actualizarSoloTablaMateriales(modo = 'movimientos') {
    let id = "{{ $id3 ?? 0 }}"; 
    
    $.ajax({
        url: "{{ route('inventariolistadetalles') }}", 
        method: 'GET', 
        data: { 
            parametros: id,
            modo: modo // 'movimientos' o 'cache_bd'
        }, 
        success: function(response) { 
            Swal.close();

            if (!Array.isArray(response) || response.length === 0) {
                if (modo === 'cache_bd') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Sin respaldo disponible',
                        text: 'No se encontró ningún avance guardado en la caché del servidor para esta orden.'
                    });
                    return; // No borra ni recarga si no había respaldo
                }
            }

            allItems = []; 
            let idsProcesados = {}; 
            
            response.forEach(function(material, index) { 
                if (idsProcesados[material.id]) return; 
                idsProcesados[material.id] = true; 
                
                material.index = index; 
                if (!material.photos) material.photos = []; 
                material.cantidad = material.cantidad || 0; 
                material.Descripcion = material.Descripcion || ""; 
                material.sku = material.sku || ""; 
                material.serie = material.serie || ""; 
                material.fkTecnologiaarbol = material.fkTecnologiaarbol || ""; 
                
                allItems.push(material); 
            });
            
            localStorage.setItem(llaveCache, JSON.stringify(allItems)); 

            let datosOrden = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)) || {};
            datosOrden.actualizadoEn = Date.now();
            localStorage.setItem(window.CLAVE_CACHE_COMBOS, JSON.stringify(datosOrden));

            window.location.reload();
        },
        error: function(xhr, status, error) {
            Swal.fire({
                icon: 'error',
                title: 'Error de sincronización',
                text: 'No se pudo descargar la información del servidor. Intente de nuevo.'
            });
        }
    });
}


// Iniciar cámara trasera y adaptar visualización
async function startCamera() {
    try {
        // Detener streams anteriores si existen para liberar memoria
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
        }

        // Forzamos el uso de la cámara trasera con 'environment'
        const constraints = { 
            video: { 
                facingMode: { exact: "environment" } 
            } 
        };

        try {
            stream = await navigator.mediaDevices.getUserMedia(constraints);
        } catch (err) {
            // Plan B: Si el dispositivo no tiene cámara trasera con identificador exacto (ej. algunas PCs de prueba)
            console.warn("No se detectó cámara trasera estricta, intentando modo preferente.");
            stream = await navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: "environment" } 
            });
        }

        const videoElement = document.getElementById('video');
        videoElement.srcObject = stream;

    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'Error de Hardware',
            text: 'No se pudo acceder a la cámara trasera: ' + err.message
        });
    }
}

 // Tomar foto
$('#btnCapture').click(function() {
    const canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);

    // JPEG 0.75 pesa mucho menos que PNG en memoria
    const dataUrl = canvas.toDataURL("image/jpeg", 0.75);
    const categoriafoto = $('#categoriafoto').val() || '';

    let itemname = obtenerTextoSelectpicker('#itemmanoobraamterial');
    if (!itemname || itemname.includes('Seleccione')) {
        itemname = obtenerTextoSelectpicker('#itemtecnologia') || 'EVIDENCIA';
    }
    const itemLimpio = itemname.normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/[^a-zA-Z0-9_-]/g, '_');

    const idTecnologiaUnificado = $('#itemtecnologia').val();

    photosForItem.push({
        name: "{{ $orden->Orden.'_'.$tecnico->codigo.'_' }}" + categoriafoto + "_" + itemLimpio,
        data: dataUrl,
        fkTecnologia: idTecnologiaUnificado,
        meta_data: {
            overlays: [],
            observaciones: '',
            fecha_hora: new Date().toLocaleString('es-GT')
        }
    });

    if (typeof actualizarEstadoBotonGuardar === 'function') {
        actualizarEstadoBotonGuardar();
    }
    mostrarFotos();

    $('#btnOk').show();
    $('#btnRetry').show();
});

// Mostrar fotos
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
            if (typeof actualizarEstadoBotonGuardar === 'function') {
                actualizarEstadoBotonGuardar();
            }
            mostrarFotos();
            if (photosForItem.length === 0) {
                $('#btnOk').hide();
                $('#btnRetry').hide();
            }
        };

        div.appendChild(img);
        div.appendChild(btnRemove);
        preview.appendChild(div);
    });
}


// Mostrar fotos
function mostrarFotos() {
    const preview = document.getElementById('preview');
    preview.innerHTML = '';
    photosForItem.forEach((photo, index) => {
        const div = document.createElement('div');
        div.classList.add('photo-container');

        const img = document.createElement('img');
        img.src = photo.data;
        img.alt = photo.name;

        const btnRemove = document.createElement('button');
        btnRemove.innerText = '✖';
        btnRemove.classList.add('btn-remove');
        btnRemove.onclick = () => {
            photosForItem.splice(index, 1);
            mostrarFotos();
            if (photosForItem.length === 0) {
                $('#btnOk').hide();
                $('#btnRetry').hide();
            }
        };

        div.appendChild(img);
        div.appendChild(btnRemove);
        preview.appendChild(div);
    });
}

// Volver a tomar
$('#btnRetry').click(function() {
    alert("Puedes tomar otra foto 📸");
});

// Confirmar fotos
$('#btnOk').click(function() {
    $('#video').hide();
    $('#btnCapture').hide();
    $('#btnRetry').hide();
    $(this).text("✅ Fotos Guardadas").prop('disabled', true);
});
function prepareForm(estatus, MSJ) {
    document.getElementById('estatus_input').value = estatus;

    // 1. Limpieza inicial obligatoria de inputs previos
    $("input[name^='items[']").remove();

    allItems.forEach((item, idx) => {
        $('<input>').attr({
            type: 'hidden',
            name: `items[${idx}][id]`,
            value: item.id
        }).appendTo('#formulario');

        $('<input>').attr({
            type: 'hidden',
            name: `items[${idx}][cantidad]`,
            value: item.cantidad
        }).appendTo('#formulario');

        // Fotos en Base64
        item.photos.forEach((photo, pidx) => {
            $('<input>').attr({
                type: 'hidden',
                name: `items[${idx}][photos][${pidx}]`,
                value: photo.data
            }).appendTo('#formulario');
        });

        // =================================================================
        // SANITIZACIÓN SEMÁNTICA DE NOMBRES EN MAYÚSCULAS (MÓDULO AUDITORÍA)
        // =================================================================
        item.photos.forEach((photo, pidx) => {
            let nombreLimpio = photo.name ? photo.name.toUpperCase().trim() : 'EVIDENCIA_FOTO';
            nombreLimpio = nombreLimpio.replace(/[\s\u00A0]+/g, ' ');

            $('<input>').attr({
                type: 'hidden',
                name: `items[${idx}][names][${pidx}]`,
                value: nombreLimpio
            }).appendTo('#formulario');
        });

        // =================================================================
        // INYECCIÓN DE LA LLAVE TECNOLÓGICA DE LA FOTOGRAFÍA
        // =================================================================
        item.photos.forEach((photo, pidx) => {
            let idTecnologiaFoto = photo.fkTecnologia ?? 0;

            $('<input>').attr({
                type: 'hidden',
                name: `items[${idx}][fkTecnologia][${pidx}]`,
                value: idTecnologiaFoto
            }).appendTo('#formulario');
        });
    });

    itemsEliminados.forEach((id, idx) => {
        $('<input>').attr({
            type: 'hidden',
            name: `arrayEliminados[${idx}]`,
            value: id
        }).appendTo('#formulario');
    });

    $('<input>').attr({
        type: 'hidden',
        name: 'estatus',
        value: estatus
    }).appendTo('#formulario');

    let mensaje = MSJ === 'S' ?
        "¿Confirmar cierre de trabajo? Se registrará el consumo de materiales y se actualizará tu inventario físico." :
        "¿Confirmar actualización de trabajo? Se actualizará el consumo de materiales pero no se cerrará la orden, podrás seguir editando después.";

    let titulo = MSJ === 'S' ?
        "¿Confirmar cierre de trabajo?" :
        "¿Confirmar actualización de trabajo?";        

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
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            const formulario = document.getElementById('formulario');
            const formData = new FormData(formulario);
            
            fetch(formulario.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(async response => {
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || 'Error desconocido en el servidor.');
                }
                return data;
            })
            .then(data => {

                // ====================================================================
                // ESTRATEGIA DE DESTRUCCIÓN DE CACHÉ EXCLUSIVA AL CERRAR LA ORDEN
                // ====================================================================
                if (MSJ === 'S') {
                    if (typeof llaveCache !== 'undefined') {
                        localStorage.removeItem(llaveCache);
                    }
                    if (window.CLAVE_CACHE_COMBOS) {
                        localStorage.removeItem(window.CLAVE_CACHE_COMBOS);
                    }
                    console.log("Caché local de la orden eliminada de forma exitosa por cierre.");
                } else {
                    console.log("Operación parcial: Se conserva la caché local para futuras ediciones.");
                }

                Swal.fire({
                    title: '¡Completado!',
                    text: data.message || 'La operación se realizó con éxito.',
                    icon: 'success'
                }).then(() => {
                    // =============================================================
                    // 🚨 REDIRECCIÓN DINÁMICA INTELIGENTE (SOLUClÓN AQUÍ)
                    // =============================================================
                    // Si el backend envió una ruta de redirección en el JSON, la usamos.
                    // Si no la envió, recurrimos por defecto a tu ruta estándar de Blade.
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        window.location.href = "{{ route('tecnico.buckettecnico') }}";
                    }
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
                    text: 'El código escaneado no corresponde a ninguna Serie o SKU válido para este trabajo.',
                });
                return;
            }

            if (response.status === 'sin_stock') {
                Swal.fire({
                    icon: 'error',
                    title: 'Sin existencias',
                    text: 'El SKU ' + response.sku + ' es válido, pero no cuentas con stock en tu bodega móvil.',
                });
                return;
            }

            // =================================================================
            // DETECCIÓN DE SERIES DUPLICADAS (Excluyendo N/A, 0, '', S/N)
            // =================================================================
            let serieAValidar = '';
            
            if (response.tipo === 'serie' && response.data && response.data.serie) {
                serieAValidar = response.data.serie.toString().trim();
            } else if (response.tipo === 'sku' && response.data && response.data.length > 0) {
                serieAValidar = response.data[0].serie ? response.data[0].serie.toString().trim() : 'S/N';
            }

            // Si tiene una serie que requiere control estricto (no es comodín de omisión)
            if (serieAValidar !== '' && serieAValidar.toUpperCase() !== 'N/A' && serieAValidar !== '0' && serieAValidar.toUpperCase() !== 'S/N') {
                let serieDuplicada = false;

                // Buscamos en todas las filas de la tabla si ya existe la serie
                // Nota: Asegúrate de ajustar el selector td o clase si almacenas la serie en un atributo (ej. data-serie)
                $('#detalle_tbody tr').each(function() {
                    // Supongamos que la serie está visible en una celda de la tabla o guardada en un input oculto de la fila
                    let serieExistente = $(this).find('.columna-serie').text().trim() || $(this).data('serie');
                    
                    if (serieExistente && serieExistente.trim().toUpperCase() === serieAValidar.toUpperCase()) {
                        serieDuplicada = true;
                        return false; // Rompe el bucle each de jQuery
                    }
                });

                if (serieDuplicada) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Serie Duplicada',
                        text: 'La serie o equipo "' + serieAValidar + '" ya ha sido agregado a la lista actual.',
                    });
                    return; // Detiene la ejecución por completo
                }
            }

            // =================================================================
            // CASO A: ES SERIE -> PASA DIRECTO A AÑADIR A LA TABLA Y STORAGE
            // =================================================================
            if (response.tipo === 'serie') {
                if (typeof agregarItem === 'function') {
                    agregarItem(response.data); 
                }
                return;
            }

            // =================================================================
            // CASO B: ES SKU -> SE AGREGA AUTOMÁTICAMENTE CON CANTIDAD 1 O PASA AL SELECTOR
            // =================================================================
            if (response.tipo === 'sku') {
                if (response.data && response.data.length > 0) {
                    let primerMaterial = response.data[0];
                    let skuLimpio = primerMaterial.sku ? primerMaterial.sku.toString().trim() : '';
                    let serieLimpia = primerMaterial.serie ? primerMaterial.serie.toString().trim() : 'S/N';
                    
                    let cantidadPorDefecto = 1; 

                    if (typeof procederAAgregarFila === 'function') {
                        procederAAgregarFila(
                            primerMaterial.id, 
                            primerMaterial.categoria_nombre, 
                            cantidadPorDefecto, 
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

                // ====================================================================
                // FLUJO ALTERNATIVO (Por si falla la inserción directa): Carga el Combo
                // ====================================================================
                var $select = $('#itemmanoobraamterial');
                $select.selectpicker('destroy');
                $select.empty();

                let options = '<option value="">Seleccione un material</option>';
                
                response.data.forEach(function(material) {
                    let skuLimpio = material.sku ? material.sku.toString().trim() : '';
                    let serieLimpia = material.serie ? material.serie.toString().trim() : '';

                    options += `<option value="${material.id}" 
                                 data-centro="${material.CENTRO}"
                                 data-sku="${skuLimpio}"
                                 data-stock="${material.cantidad}">DESCRIP: ${material.categoria_nombre} || SERIE: ${serieLimpia || 'S/N'} || CANTIDAD: ${material.cantidad} || SKU: ${skuLimpio}</option>`;
                });

                $select.html(options);

                if (response.data.length > 0) {
                    $select.val(response.data[0].id); 
                }

                $select.selectpicker({ 
                    liveSearch: true, 
                    size: 10 
                });
                $select.selectpicker('refresh');
            }
        },
        error: function(xhr) {
            Swal.fire('Error', 'Fallo al procesar código: ' + xhr.responseText, 'error');
        }
    });
}


function agregarProductoScannerCam(sku) {
    if (typeof agregarProductoScanner === 'function') {
        agregarProductoScanner(sku);
    }
}
function eliminarProducto(indice) {
    // Lanzamos la alerta de confirmación antes de alterar cualquier dato o el DOM
    Swal.fire({
        title: '¿Retirar este material?',
        text: "El elemento se quitará de la lista actual de materiales utilizados.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545', // Rojo Bootstrap danger
        cancelButtonColor: '#6c757d',  // Gris Bootstrap secondary
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        allowOutsideClick: false
    }).then((result) => {
        // Si el usuario confirma, procedemos con la eliminación
        if (result.isConfirmed) {
            
            // 2. Buscar el objeto del ítem en memoria antes de limpiar el arreglo
            let itemABorrar = allItems.find(function(item) {
                return item.index == indice;
            });

            // 3. VALIDACIÓN DE SEGURIDAD: Comprobar que el objeto exista y tenga un ID de BD válido
            if (itemABorrar && typeof itemABorrar.id !== 'undefined' && itemABorrar.id) {
                // Asegúrate de que el array 'itemsEliminados' esté declarado globalmente arriba en tu archivo
                if (typeof itemsEliminados !== 'undefined') {
                    itemsEliminados.push(itemABorrar.id);
                }
                
                // Agregamos el input oculto al formulario
                $('#formulario').append(
                    '<input type="hidden" name="arrayEliminados[]" value="' + itemABorrar.id + '">'
                );
            }

            // 4. Eliminar el elemento del arreglo global en memoria
            allItems = allItems.filter(function(item) {
                return item.index != indice;
            });

            // ====================================================================
            // LA CLAVE: Actualizar el localStorage con la lista de items restante
            // ====================================================================
            localStorage.setItem(llaveCache, JSON.stringify(allItems));
            window.sincronizarCacheGlobal();


            // 5. Eliminar la fila visual y sus fotos
            $('#fila' + indice).remove();
            $(`input[name^='arrayfotos[${indice}]']`).remove();

            // Notificación de éxito que se cierra sola en 1.5 segundos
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

function llenaritems() {
    let id = "{{ $id3 ?? 0 }}";

    // ====================================================================
    // LA CLAVE: Forzar la lectura de la caché exclusiva de esta orden antes de evaluar
    // ====================================================================
    allItems = JSON.parse(localStorage.getItem(llaveCache)) || [];

    let esStorageVacio = allItems.length === 0 ? 1 : 0;

    // 1. SI YA EXISTE CACHÉ LOCAL: Restaurar datos del técnico de inmediato sin hacer AJAX
    if (allItems.length > 0) {
        $('#detalle_tbody').empty();
        $("input[name^='items[']").remove();
        
        allItems.forEach(function(material) {
            renderizarFilaHTML(material);
        });
        console.log("Datos de la orden " + ordenActualCache + " restaurados exitosamente desde localStorage.");
        return; // Detiene la función aquí para no sobreescribir con el AJAX
    }

    // 2. SI NO HAY CACHÉ: Realizar consulta AJAX inicial para traer los ítems base
    $.ajax({
        url: "{{ route('inventariolistadetalles') }}",
        method: 'GET',
        data: { parametros: id,
            storage_vacio: esStorageVacio },
        success: function(response) {
            $('#detalle_tbody').empty();
            allItems = [];
            $("input[name^='items[']").remove();

            let idsProcesados = {};

            response.forEach(function(material, index) {
                if (idsProcesados[material.id]) return;
                if ($('#detalle_tbody').find(`input[value='${material.id}']`).length > 0) return;

                idsProcesados[material.id] = true;
                
                // Formatear propiedades del ítem base
                material.index = index;
                if (!material.photos) material.photos = [];
                
                // Asegurar compatibilidad de propiedades
                material.cantidad = material.cantidad || 0;
                material.Descripcion = material.Descripcion || '';
                material.sku = material.sku || '';
                material.serie = material.serie || '';
                material.fkTecnologiaarbol = material.fkTecnologiaarbol || '';

                // Insertar en la vista y en el arreglo de persistencia
                renderizarFilaHTML(material);
                allItems.push(material);
            });

            // Guardar la carga inicial en el almacenamiento local del dispositivo usando la llave dinámica
            localStorage.setItem(llaveCache, JSON.stringify(allItems));
        },
        error: function(xhr) {
            Swal.close();
            if (xhr.status === 419) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Sesión pausada',
                    text: 'Tu sesión se inactivó temporalmente por seguridad. La página se recargará para actualizar tus credenciales, no perderás tus materiales guardados.',
                }).then(() => {
                    location.reload(); // Al recargar, tu función llenaritems() debe leer el LocalStorage y restaurar todo
                });
            } else {
                Swal.fire('Error', 'No se pudo validar el material: ' + xhr.responseText, 'error');
            }
        }
    });
}
// Función auxiliar para renderizar el HTML dinámico de tus filas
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


llenaritems();
let signaturePad;

$(document).ready(function() {

    window.limpiarOrdenesInactivas();

    window.limpiarOrdenesInactivas = function() {
    const CINCO_DIAS_MS = 5 * 24 * 60 * 60 * 1000;
    const ahora = Date.now();

    // 1. Revisar todas las órdenes (combos)
    for (let i = localStorage.length - 1; i >= 0; i--) {
        const clave = localStorage.key(i);
        if (!clave) continue;

        if (clave.startsWith('combos_orden_')) {
            try {
                const data = JSON.parse(localStorage.getItem(clave)) || {};
                
                // Si es un registro viejo sin fecha, le asignamos hoy para darle 5 días de gracia
                if (!data.actualizadoEn) {
                    data.actualizadoEn = ahora;
                    localStorage.setItem(clave, JSON.stringify(data));
                } else if ((ahora - data.actualizadoEn) > CINCO_DIAS_MS) {
                    // Ya pasaron los 5 días: borrar combos y materiales de esta orden
                    const numOrden = clave.replace('combos_orden_', '');
                    localStorage.removeItem(clave);
                    window.borrarMaterialesDeOrden(numOrden);
                }
            } catch (e) {
                localStorage.removeItem(clave);
            }
        }
    }

    // 2. Limpiar materiales viejos que no tienen ningún 'combos_orden_' asociado
    for (let i = localStorage.length - 1; i >= 0; i--) {
        const clave = localStorage.key(i);
        if (clave && clave.startsWith('cache_materiales_')) {
            const match = clave.match(/^cache_materiales_(\d+)/);
            const numOrden = match ? match[1] : null;
            if (!numOrden || !localStorage.getItem('combos_orden_' + numOrden)) {
                localStorage.removeItem(clave);
            }
        }
    }
};

window.borrarMaterialesDeOrden = function(numOrden) {
    for (let i = localStorage.length - 1; i >= 0; i--) {
        const k = localStorage.key(i);
        if (k && k.startsWith('cache_materiales_' + numOrden)) {
            localStorage.removeItem(k);
        }
    }
};


    $('.selectpicker').selectpicker();

        $('#categoriafoto').on('shown.bs.select', function () {
        var $dropdown = $(this).parent().find('.dropdown-menu');
        var $searchbox = $dropdown.find('.bs-searchbox');
        
        // Mueve la caja de búsqueda al final del contenedor
        $dropdown.append($searchbox);
    });

// Función para actualizar el estado visual del botón verde según haya fotos listas
function actualizarEstadoBotonGuardar() {
    const $btn = $('#btnGuardarFotoContinuar');
    const total = (typeof photosForItem !== 'undefined') ? photosForItem.length : 0;

    if (total > 0) {
        $btn.prop('disabled', false)
            .css('background-color', '#198754')
            .html('<span class="icono-camara">📸</span><span class="icono-disquete">💾</span> <span class="badge bg-light text-dark">' + total + '</span>');
    } else {
        $btn.prop('disabled', true)
            .css('background-color', '#6c757d');
    }
}


$('#btnGuardarFotoContinuar').click(function() {
    var selectItem = $('#itemmanoobraamterial');
    var selectCategoria = $('#categoriafoto');

    // 1. VALIDACIÓN DE ARREGLO DE FOTOS
    if (typeof photosForItem === 'undefined' || photosForItem.length === 0) {
        alert("No se encontraron fotografías capturadas para guardar en este momento. Use el botón azul primero.");
        return;
    }

    // Bloquear botón flotante
    var $btn = $(this);
    $btn.prop('disabled', true).css('background-color', '#6c757d').html('⏳');

    Swal.fire({
        title: 'Guardando evidencias...',
        text: 'Subiendo fotografías a Google Cloud Storage',
        allowOutsideClick: false,
        didOpen: function() { Swal.showLoading(); }
    });

    // 2. CONSTRUCCIÓN DE FORM-DATA (Incluyendo meta_data[])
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

    // 3. ENVÍO ASÍNCRONO AL CONTROLADOR
    fetch("{{ route('expediente.guardar_foto_ajax') }}", {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(async function(response) {
        const data = await response.json();
        if (!response.ok) {
            throw new Error(data.message || 'Error al almacenar las fotografías en el servidor.');
        }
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

        // 4. LIMPIAR ARRAY LOCAL
        photosForItem = [];
        actualizarEstadoBotonGuardar();

        // 5. ACTUALIZAR GALERÍA LATERAL DIRECTAMENTE CON data.fotos
        if (data.fotos && Array.isArray(data.fotos)) {
            FOTOS_REGISTRADAS = data.fotos;
            renderizarGaleriaFotos();

            if (!$('#panel-fotos-galeria').hasClass('open')) {
                toggleGaleriaFotos();
            }
        }

        // Limpiar vista previa
        const indiceActual = $('#modal-o-contenedor-actual').data('index') || 0;
        if (typeof mostrarFotos === 'function') {
            mostrarFotos(indiceActual);
        } else {
            $('#preview').html('');
        }

        // Resetear selector de categorías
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
        $btn.prop('disabled', false).css('background-color', '#198754')
            .html('<span class="icono-camara">📸</span><span class="icono-disquete">💾</span>');
    });
});


    // Escucha el evento de doble clic (dblclick) en cualquier celda con la clase .copiar-celda
    $(document).on('dblclick', '.copiar-celda', function() {
        // Obtiene el texto visible de la celda (excluyendo el valor del input hidden)
        let textoACopiar = $(this).text().trim();

        if (textoACopiar) {
            // Copia el contenido de forma segura al portapapeles usando la API nativa del navegador
            navigator.clipboard.writeText(textoACopiar).then(function() {
                // Pequeño efecto visual temporal para avisar al usuario que se copió
                let celda = $(this);
                let colorOriginal = celda.css('background-color');
                
                // Parpadeo verde de éxito
                celda.css('background-color', '#d4edda'); 
                setTimeout(function() {
                    celda.css('background-color', colorOriginal);
                }, 400);

                console.log('Copiado con éxito: ' + textoACopiar);
            }.bind(this)).catch(function(err) {
                console.error('Error al intentar copiar el texto: ', err);
            });
        }
    });
});

const canvas = document.getElementById('canvasFirma');

// 1. Buscar la clase en el objeto global del navegador
const ClassFirma = window.SignaturePad || SignaturePad;

if (canvas && typeof ClassFirma !== 'undefined') {
    // Inicialización base
    signaturePad = new ClassFirma(canvas, {
        minWidth: 1.5,
        maxWidth: 4,
        penColor: 'rgb(0, 0, 0)'
    });
    console.log("SignaturePad V5 inicializado con éxito.");
} else {
    console.error("No se encontró el elemento canvas o la librería SignaturePad.");
}

// 2. Función optimizada para ajustar el lienzo sin desfasar el trazo
function resizeCanvas() {
    if (!canvas || !signaturePad) return;

    // Guardamos la firma actual temporalmente en memoria para no perderla al redimensionar
    const data = signaturePad.toData();

    // CLAVE: Para evitar desfases en móviles, ajustamos la resolución interna directamente 
    // al tamaño del contenedor CSS en lugar de multiplicar por devicePixelRatio.
    canvas.width = canvas.offsetWidth;
    canvas.height = canvas.offsetHeight;

    // Limpiamos y recalculamos los límites internos de SignaturePad
    signaturePad.clear(); 

    // Restauramos la firma previa adaptada al nuevo tamaño
    if (data.length > 0) {
        signaturePad.fromData(data);
    }
}

// 3. Ajustar el lienzo cuando el modal se abra por completo
$('#modalFirma').on('shown.bs.modal', function () {
    resizeCanvas();
});

// 4. RESPONSIVO: Ajustar si el usuario gira la pantalla (móvil/tablet) o cambia el tamaño de ventana
$(window).on('resize orientationchange', function() {
    // Solo redimensionamos si el modal está visible en pantalla
    if ($('#modalFirma').is(':visible')) {
        resizeCanvas();
    }
});

    // Botón para limpiar el trazo
    $('#btnLimpiarFirma').on('click', function() {
        signaturePad.clear();
    });

    // Botón para confirmar y subir la firma por AJAX independiente
    $('#btnGuardarFirma').on('click', function() {
        if (signaturePad.isEmpty()) {
            Swal.fire('Atención', 'Por favor, el cliente debe firmar antes de confirmar.', 'warning');
            return;
        }

        // Extraer la imagen en formato Base64 antes de alterar el DOM
        const dataURL = signaturePad.toDataURL('image/png');
        const expedienteId = "{{ $orden->id }}"; 

        // ====================================================================
        // SOLUCIÓN AL ARIA-HIDDEN: Cierre inmediato y remoción de foco activo
        // ====================================================================
        $(this).blur(); // Quita el foco del botón actual
        $('#modalFirma').modal('hide'); // Oculta el modal de inmediato para liberar la pantalla

        // Mostrar pantalla de carga fija en la página principal
        Swal.fire({
            title: 'Subiendo firma...',
            text: 'Guardando imagen de seguridad en Google Cloud Storage',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        // Petición AJAX independiente (No altera el estatus de la orden)
        $.ajax({
            url: "{{ route('tecnico.guardar.firma.rapida') }}",
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                id: expedienteId,
                firma_base64: dataURL
            },
            success: function(response) {
                Swal.close(); 

                if (response.status === 'success') {
                    // Actualizar la miniatura de la vista previa en la página
                    $('#imgFirma').attr('src', response.url);
                    $('#vistaPreviaFirma').removeClass('d-none');
                    $('#firma_base64').val(response.url);

                    Swal.fire({
                        title: '¡Firma Guardada!',
                        text: 'La firma se subió correctamente a Google Cloud.',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    // Si el controlador reporta un fallo interno, reabrimos el modal para que no pierda el trazo
                    $('#modalFirma').modal('show');
                    Swal.fire('Error', 'No se pudo procesar la firma: ' + response.message, 'error');
                }
            },
            error: function(xhr) {
                Swal.close();
                // Si la red falla por completo, reabrimos el modal de firma de seguridad
                $('#modalFirma').modal('show');
                Swal.fire('Error de Servidor', 'Hubo un problema de conexión al subir la firma.', 'error');
            }
        });
    });

function agregarItem(datosScanner = null) {
    let idItem, nameProducto, nameserie, CENTRO, sku;
    let cantidad = $('#cantidad').val() || 1;
    let idTecnologia = $('#itemtecnologia').val();
    let ordenActual = "{{ $orden->Orden }}"; 
    let tipoOrden = "{{ $orden->Tipo_servicio }}";  

    // =================================================================
    // MÓDULO DE DISCRIMINACIÓN: ¿Viene del Escáner o del Clic Manual?
    // =================================================================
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

        if (idItem == '' || optionText == '') return;

        let bloques = optionText.split('||');
        let parteProducto = bloques[0] ? bloques[0].split(': ') : [];
        let parteSerie    = bloques[1] ? bloques[1].split(': ') : [];

        nameProducto = parteProducto[1] ? parteProducto[1].trim() : 'N/A';
        nameserie    = parteSerie[1]    ? parteSerie[1].trim()    : 'S/N';
        
        CENTRO       = optionSelected.data('centro') || 'GENERAL';
        sku          = (optionSelected.data('sku') || '').toString().trim();
    }

    // =================================================================
    // VALIDACIÓN ESTRICTA DE SERIES DUPLICADAS (Excluye N/A, 0, '', S/N)
    // =================================================================
    let serieUpper = (nameserie || '').toString().trim().toUpperCase();

    if (serieUpper !== '' && serieUpper !== 'N/A' && serieUpper !== '0' && serieUpper !== 'S/N') {
        // 1. Validar contra el arreglo de memoria (allItems) que maneja tu LocalStorage
        let duplicadoEnMemoria = allItems.some(item => {
            let serieExistente = (item.serie || '').toString().trim().toUpperCase();
            return serieExistente === serieUpper;
        });

        // 2. Validar contra el DOM por si acaso (inputs físicos de la tabla)
        let duplicadoEnTabla = false;
        $('#detalle_tbody input[name="arrayserie[]"]').each(function() {
            if ($(this).val().toString().trim().toUpperCase() === serieUpper) {
                duplicadoEnTabla = true;
                return false; // Romper .each()
            }
        });

        if (duplicadoEnMemoria || duplicadoEnTabla) {
            Swal.fire({
                icon: 'error',
                title: 'Serie ya registrada',
                text: 'La serie o equipo "' + nameserie + '" ya se encuentra en la lista de utilizados.',
            });
            return; // Bloqueo absoluto: Detiene la función por completo
        }
    }

    // =================================================================
    // PROCESAMIENTO UNIFICADO DE VALIDACIÓN E INSERCIÓN
    // =================================================================
    if (idItem != '' && nameProducto != undefined && cantidad != '') {
        if (parseInt(cantidad) > 0 && (cantidad % 1 == 0)) {

            Swal.fire({
                title: 'Validando material...',
                text: 'Consultando existencias en el servidor web',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });

   let allItemsSinFotos = allItems.map(item => {
                return {
                    index: item.index,
                    idTecnologia: item.fkTecnologiaarbol || idTecnologia,
                    idItem: item.id,
                    nameProducto: item.Descripcion,
                    cantidad: parseFloat(item.cantidad) || 0,
                    nameserie: item.serie || 'S/N',
                    sku: (item.sku || '').toString().trim(),
                    CENTRO: item.CENTRO || 'GENERAL'
                };
            });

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

                    

                    nuevoItemVirtual.photos = [...photosForItem];
                    allItems.push(nuevoItemVirtual);

                    window.sincronizarCacheGlobal();


                    // PERSISTENCIA
                    localStorage.setItem(llaveCache, JSON.stringify(allItems));

                    // Insertar fila física en la tabla
                    let fila = '<tr id="fila' + cont + '" data-index="' + cont + '">' +
                        '<td><input type="hidden" name="arrayiditem[]" value="' + nuevoItemVirtual.id + '">' + nuevoItemVirtual.id + '</td>' +
                        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arraycantidad[]" value="' + nuevoItemVirtual.cantidad + '">' + nuevoItemVirtual.cantidad + '</td>' +
                        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arraynameProducto[]" value="' + nuevoItemVirtual.Descripcion + '">' + nuevoItemVirtual.Descripcion + '</td>' +
                        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arraysku[]" value="' + nuevoItemVirtual.sku + '">' + nuevoItemVirtual.sku + '</td>' +
                        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arrayserie[]" value="' + nuevoItemVirtual.serie + '">' + nuevoItemVirtual.serie + '</td>' +
                        '<td><input type="hidden" name="arrayidTecnologia[]" value="' + nuevoItemVirtual.fkTecnologiaarbol + '">' + nuevoItemVirtual.fkTecnologiaarbol + '</td>' +
                        '<td><button class="btn btn-danger" type="button" onClick="eliminarProducto(' + cont + ')"><i class="fa-solid fa-trash"></i></button></td>' +
                        '</tr>';

                    $('#detalle_tbody').append(fila);

                    // Preparar pantalla para el siguiente escaneo ultra rápido
                    photosForItem = [];
                    if (typeof actualizarEstadoBotonGuardar === 'function') {
                        actualizarEstadoBotonGuardar();
                    }

                    $('#preview').html('');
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
            showModal('Valores incorrectos');
        }
    }
}

// Mantener la sesión viva cada 15 minutos (900,000 milisegundos)
setInterval(function() {
    $.ajax({
        url: "{{ route('login') }}", // O cualquier ruta ligera de tu app
        type: 'HEAD', // HEAD no descarga datos, solo toca el servidor
        success: function() {
            console.log('Sesión web sincronizada correctamente.');
        }
    });
}, 900000); 



function validarRelacionMateriales() {
    // Extraemos solo SKU y Cantidad de tu array allItems (el que mostraste en la imagen)
    if (!Array.isArray(allItems) || allItems.length === 0) return;

    // Aseguramos que cada cantidad sea un número válido (nunca null o vacío)
    let materialesParaValidar = allItems.map(item => {
        return {
            sku: item.sku || '',
            cantidad: parseFloat(item.cantidad) || 0
        };
    });
    
    $.ajax({
        url: "{{ route('tecnico.validar.materiales') }}", // Nueva ruta para lógica pura de materiales
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            materiales: materialesParaValidar,
            fkTienda: "{{ session('user_fkTienda') }}"
        },
        success: function(response) {
            let lista = $('#lista-errores-automata');
            let contenedor = $('#contenedor-alertas-automata');
            lista.empty();
            let errorEncontrado = false;

            // La respuesta recorre las relaciones (requiere, cálculo, incompatible)
            if (response.validaciones) {
                response.validaciones.forEach(function(v) {
                    if (v.Resultado > 0 || v.TipoRelacion.includes('Exceso')) {
                        errorEncontrado = true;
                        lista.append(`
                            <li class="text-danger">
                                <strong>Error en ${v.SKU_Destino}:</strong> ${v.msj} 
                                <br><small>Cálculo: ${v.Resultado} (Basado en formula: ${v.formula})</small>
                            </li>
                        `);
                    }
                });
            }

            if (errorEncontrado) {
                contenedor.fadeIn();
                $('#btn-finalizar').prop('disabled', true); // Bloquea si hay error técnico
            } else {
                contenedor.fadeOut();
                $('#btn-finalizar').prop('disabled', false);
            }
        }
    });
}


// Función aislada para realizar la inserción visual y limpieza de interfaz
function procederAAgregarFila(idItem, nameProducto, cantidad, nameserie, sku) {
    let optionSelectedtec = $('#itemtecnologia').val();

    // Homologación de propiedades idéntica a llenaritems() y agregarItem()
    let item = {
        index: cont,
        id: idItem,                         // Mapeado a 'id'
        Descripcion: nameProducto,          // Mapeado a 'Descripcion'
        cantidad: parseFloat(cantidad),
        serie: nameserie,                   // Mapeado a 'serie'
        sku: sku ? sku.trim() : '',
        fkTecnologiaarbol: optionSelectedtec, // Mapeado a 'fkTecnologiaarbol'
        photos: [...photosForItem]
    };
    
    // 1. Sincroniza el listado global en memoria viva
    allItems.push(item); 

    // ====================================================================
    // LA CLAVE: Guardar el nuevo estado de la tabla de forma inmediata
    // ====================================================================
    localStorage.setItem(llaveCache, JSON.stringify(allItems));
    window.sincronizarCacheGlobal();


    // 2. Construcción de tu fila HTML interactiva y con soporte de copiado
    let fila = '<tr id="fila' + cont + '" data-index="' + cont + '">' +
        '<td><input type="hidden" name="arrayiditem[]" value="' + item.id + '">' + item.id + '</td>' +
        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arraycantidad[]" value="' + item.cantidad + '">' + item.cantidad + '</td>' +
        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arraynameProducto[]" value="' + item.Descripcion + '">' + item.Descripcion + '</td>' +
        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arraysku[]" value="' + item.sku + '">' + item.sku + '</td>' +
        '<td class="copiar-celda" style="cursor: pointer;" title="Doble clic para copiar"><input type="hidden" name="arrayserie[]" value="' + item.serie + '">' + item.serie + '</td>' +
        '<td><input type="hidden" name="arrayidTecnologia[]" value="' + item.fkTecnologiaarbol + '">' + item.fkTecnologiaarbol + '</td>' +
        '<td><button class="btn btn-danger" type="button" onClick="eliminarProducto(' + cont + ')"><i class="fa-solid fa-trash"></i></button></td>' +
        '</tr>';

    $('#detalle_tbody').append(fila);

    // Limpiar fotos y cámara para siguiente ítem (Tu código original)
    photosForItem = [];
    actualizarEstadoBotonGuardar();
    $('#preview').html('');
    $('#video').show();
    $('#btnCapture').show();
    $('#btnOk').hide().text('✅ OK').prop('disabled', false);
    $('#btnRetry').hide();

    cont++;
}

window.sincronizarCacheGlobal = function() {
    // 1. Guardar en localStorage con protección
    try {
        localStorage.setItem(llaveCache, JSON.stringify(allItems));
    } catch (e) {
        console.warn("Memoria local llena:", e);
    }

    // 2. Renovar los 3 días en localStorage
    if (window.CLAVE_CACHE_COMBOS) {
        let datosOrden = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)) || {};
        datosOrden.actualizadoEn = Date.now();
        localStorage.setItem(window.CLAVE_CACHE_COMBOS, JSON.stringify(datosOrden));
    }

    // 3. Preparar copia ligera SIN fotos Base64
    let itemsLigeros = allItems.map(item => ({
        id: item.id,
        sku: item.sku || '',
        Descripcion: item.Descripcion || '',
        cantidad: parseFloat(item.cantidad) || 0,
        serie: item.serie || 'S/N',
        fkTecnologiaarbol: item.fkTecnologiaarbol || ''
    }));

    // 4. Sincronizar con cache_ordenes_pendientes en Laravel
    $.ajax({
        url: "{{ route('tecnico.sincronizar.cache') }}",
        method: "POST",
        data: {
            _token: "{{ csrf_token() }}",
            orden: "{{ $orden->Orden }}",
            fkExpediente: "{{ $id3 ?? 0 }}",
            items: itemsLigeros
        }
    });
};


$(document).ready(function () {

    const $selectItem = $('#itemmanoobraamterial');
    const $inputCantidad = $('#cantidad');
    const $btnAgregar = $('#btn_agregar');

    // 1. Captura el cambio con el evento nativo de bootstrap-select
    $selectItem.on('changed.bs.select', function () {
        if ($(this).val() !== "") {
            setTimeout(function () {
                $inputCantidad.focus().select();
            }, 1000);
        }
    });

    // En caso de que no use selectpicker sino un select normal, dejamos este respaldo
    $selectItem.on('change', function () {
        if ($(this).val() !== "") {
            setTimeout(function () {
                $inputCantidad.focus().select();
            }, 1000);
        }
    });

    // 2. Al presionar Enter en Cantidad, activar el botón Agregar
    $inputCantidad.on('keydown', function (event) {
        if (event.key === "Enter") {
            event.preventDefault(); // Evita el comportamiento por defecto
            $btnAgregar.click();     // Dispara la función del botón agregar
        }
    });

            $('#btn_agregar').off('click').on('click', function() {
                    agregarItem();
                });

window.CLAVE_CACHE_COMBOS = "combos_orden_{{ $orden->Orden }}";

// Guardar de forma aislada la Tecnología
window.guardarSeleccionActualTecnologia = function() {
    try {
        var selectTecnologia = document.getElementById('itemtecnologia');
        if (!selectTecnologia || !selectTecnologia.value) return;

        // Leer lo que ya existía previamente en el navegador
        var datosExistentes = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)) || {};
        
        // Modificar ÚNICAMENTE tecnología, respetando la mano de obra vieja si existía
        datosExistentes.tecnologia = selectTecnologia.value;
        datosExistentes.actualizadoEn = Date.now();

        localStorage.setItem(window.CLAVE_CACHE_COMBOS, JSON.stringify(datosExistentes));
    } catch (error) {
        console.error("Error guardando tecnología:", error);
    }
};

window.refrescarActividadOrden = function() {
    try {
        if (!window.CLAVE_CACHE_COMBOS) return;
        var datos = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)) || {};
        datos.actualizadoEn = Date.now();
        localStorage.setItem(window.CLAVE_CACHE_COMBOS, JSON.stringify(datos));
    } catch (e) {
        console.error("Error actualizando timestamp de la orden:", e);
    }
};

window.guardarEnStorageSeguro = function(clave, valorString) {
    try {
        localStorage.setItem(clave, valorString);
    } catch (e) {
        // Si el error es por falta de espacio (QuotaExceededError)
        if (e.name === 'QuotaExceededError' || e.name === 'NS_ERROR_DOM_QUOTA_REACHED') {
            console.warn("Memoria llena. Eliminando órdenes antiguas para liberar espacio...");
            window.liberarEspacioEmergencia();
            
            // Reintentar guardar una vez liberado el espacio
            try {
                localStorage.setItem(clave, valorString);
            } catch (e2) {
                console.error("El registro actual es demasiado pesado para localStorage:", e2);
            }
        }
    }
};

window.liberarEspacioEmergencia = function() {
    var ordenes = [];
    // Buscar todas las órdenes y ordenarlas de la más vieja a la más reciente
    for (var i = 0; i < localStorage.length; i++) {
        var k = localStorage.key(i);
        if (k && k.startsWith('combos_orden_')) {
            var data = JSON.parse(localStorage.getItem(k)) || {};
            ordenes.push({
                numero: k.replace('combos_orden_', ''),
                fecha: data.actualizadoEn || 0
            });
        }
    }
    
    // Ordenar ascendente (las más viejas primero)
    ordenes.sort(function(a, b) { return a.fecha - b.fecha; });

    // Borrar la mitad más antigua de las órdenes almacenadas
    var cantidadABorrar = Math.ceil(ordenes.length / 2);
    for (var j = 0; j < cantidadABorrar; j++) {
        var num = ordenes[j].numero;
        for (var idx = localStorage.length - 1; idx >= 0; idx--) {
            var key = localStorage.key(idx);
            if (key && (key === 'combos_orden_' + num || key.startsWith('cache_materiales_' + num))) {
                localStorage.removeItem(key);
            }
        }
    }
};


// Guardar de forma aislada la Mano de Obra
window.guardarSeleccionActualManoObra = function() {
    try {
        var selectManoObra = document.getElementById('itemmanoobra');
        
        // CRÍTICO: Si el combo está vacío porque apenas se está cargando el AJAX, 
        // NO guardamos nada para no borrar la memoria previa del técnico
        if (!selectManoObra || !selectManoObra.value) return;

        var datosExistentes = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)) || {};
        
        // Modificar ÚNICAMENTE mano de obra, respetando la tecnología actual
        datosExistentes.manoObra = selectManoObra.value;
        datosExistentes.actualizadoEn = Date.now();

        localStorage.setItem(window.CLAVE_CACHE_COMBOS, JSON.stringify(datosExistentes));
    } catch (error) {
        console.error("Error guardando mano de obra:", error);
    }
};


// Variable global para almacenar los datos del árbol temporalmente
let currentTreeData = [];

function fill_treeview(id) {
    $.ajax({
        url: "{{ route('fetchabrestructura') }}",
        dataType: "json",
        data: { id: id },
        success: function (data) {
            currentTreeData = data;
            render_treeview(currentTreeData);
        },
        error: function (xhr) {
            console.error('Error al cargar árbol:', xhr.responseText);
        }
    });
}

// Función encargada exclusivamente de inicializar y dibujar el componente árbol
function render_treeview(data) {
    $('#treeview-seleccionar').treeview('remove');
    $('#treeview-seleccionar').treeview({
        data: data,
        selectable: true,
        highlightSelected: true,
        showBorder: false,
        levels: 3,
        expandIcon: 'fa fa-plus',
        collapseIcon: 'fa fa-minus',
        searchResultColor: '#ffffff',
        searchResultBackColor: '#28a745', 

        onNodeSelected: function (event, node) {
            console.log('Nodo seleccionado:', node);
            if (node.Cid !== undefined) {
                $('#nodoSeleccionado').val(node.Cid);
                listar_materiales_por_categoria(node.idpivote);
            }
        }
    });

    // Al renderizar (o re-renderizar por ordenar), si hay texto, aplicamos el filtro inmediatamente
    aplicar_filtro_ocultacion();
}

// ==========================================
// FUNCIÓN CENTRAL DE FILTRADO Y OCULTACIÓN
// ==========================================
function aplicar_filtro_ocultacion() {
    let pattern = $('#tree-search').val().toLowerCase().trim();
    let $tree = $('#treeview-seleccionar');

    // Limpiamos estilos previos y aseguramos que todo sea visible antes de filtrar
    $tree.find('li').css({ 'background-color': '', 'color': '' }).show();

    if (pattern === '') {
        $tree.treeview('clearSearch');
        return;
    }

    // 1. Resaltamos las coincidencias con tu color verde de diseño
    $tree.find('li').each(function () {
        let $node = $(this);
        let text = $node.text().toLowerCase();

        if (text.includes(pattern)) {
            $node.css({ 'background-color': '#28a745', 'color': '#ffffff' });
            $node.addClass('custom-search-match'); 
        } else {
            $node.removeClass('custom-search-match');
        }
    });

    // 2. Ocultamos los nodos innecesarios respetando las ramas padres
    $tree.find('li').each(function () {
        let $node = $(this);
        let esResultado = $node.hasClass('custom-search-match');
        let tieneHijoResultado = $node.find('.custom-search-match').length > 0;

        if (esResultado || tieneHijoResultado) {
            $node.show();
            $node.parents('li').show(); 
        } else {
            $node.hide();
        }
    });
}

// ==========================================
// EVENTOS DEL BUSCADOR (Escritura y botón X)
// ==========================================
$(document).on('keyup input', '#tree-search', function () {
    aplicar_filtro_ocultacion();
});

// ==========================================
// EVENTO: Botón para ordenar Asc / Desc por NOMBRE (Universal)
// ==========================================
$(document).on('click', '#btn-sort-tree', function () {
    let currentOrder = $(this).attr('data-order');
    let nextOrder = (currentOrder === 'asc') ? 'desc' : 'asc';
    
    // Cambiamos el estado del botón y las flechas de texto nativas
    $(this).attr('data-order', nextOrder);
    if(nextOrder === 'asc') {
        $('#sort-icon').text('↑'); // Flecha Ascendente
    } else {
        $('#sort-icon').text('↓'); // Flecha Descendente
    }

    // Función recursiva para ordenar el array de datos por la propiedad .nombre
    function sortNodesRecursive(nodesArray, order) {
        if (!nodesArray || nodesArray.length === 0) return;
        
        nodesArray.sort(function (a, b) {
            let textA = a.nombre ? a.nombre.toLowerCase() : '';
            let textB = b.nombre ? b.nombre.toLowerCase() : '';
            
            if (order === 'asc') {
                return textA.localeCompare(textB);
            } else {
                return textB.localeCompare(textA);
            }
        });

        nodesArray.forEach(function(node) {
            if (node.nodes && node.nodes.length > 0) {
                sortNodesRecursive(node.nodes, order);
            }
        });
    }

    // Ordenamos los datos y volvemos a generar el árbol
    sortNodesRecursive(currentTreeData, nextOrder);
    render_treeview(currentTreeData); 
});



function fill_manoobra(id) {
    $.ajax({
        url: "{{ url('manoobracategoria') }}/" + id, //
        method: "GET", //
        success: function (data) {
            // USAMOS EL ID COINCIDENTE DE TU PÁGINA 41 (O ajústalo al de tu Blade)
            var $select = $('#itemmanoobra'); //
            
            // 1. DESTRUCCIÓN SEGURA: Limpiamos la capa visual defectuosa de Bootstrap
            if ($select.data('selectpicker')) {
                $select.selectpicker('destroy'); //
            }
            
            // 2. VACIADO DEL DOM NATIVO: Evita que las filas se acumulen y se dupliquen
            $select.empty(); //
            
            // 3. ARMADO DE CONTENIDO: Insertamos solo la opción por defecto inicial
            let optionss = '<option value="" disabled>Seleccione una opción</option>'; //
            
            // Recorremos la respuesta limpia del servidor
            data.forEach(function (manoobra) { //
                optionss += '<option value="' + manoobra.id + '">' + manoobra.nombre + '</option>'; //
            });
            
            // Inyectamos las nuevas opciones limpias al elemento nativo
            $select.html(optionss); //

            // 4. VERIFICACIÓN DE CACHÉ: Evaluamos si hay registros guardados localmente antes de pintar
            try {
                var cache = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)); //
                if (cache && cache.manoObra) {
                    var existeOp = $select.find('option[value="' + cache.manoObra + '"]').length > 0; //
                    if (existeOp) {
                        $select.val(cache.manoObra); // Restaura el valor sin duplicar
                    }
                }
            } catch (e) {
                console.warn(e); //
            }

            // 5. RENDERIZADO FINAL ATÓMICO: Inicializamos el selectpicker limpio en un solo paso
            $select.selectpicker({
                liveSearch: true,
                size: 10
            });

            // Evitamos disparar alertas o borrados accidentales si estamos sincronizando
            if ($select.val() && !$select.data('sincronizando')) {
                $select.trigger('change'); //
            }
        },
        error: function (xhr) { //
            Swal.fire('Error', 'Hubo un problema al cargar las opciones: ' + xhr.responseText, 'error'); //
        }
    });
}



// Destruimos cualquier inicialización automática previa del HTML para evitar el doble texto
$('#itemtecnologia, #itemmanoobra').each(function() {
    if ($(this).data('selectpicker')) {
        $(this).selectpicker('destroy');
    }
});

// Inicializamos manualmente controlando los parámetros desde JavaScript
$('#itemtecnologia, #itemmanoobra').selectpicker({
    liveSearch: true,
    size: 10
});

fill_estructura(); //

    // Evento para llenar mano de obra según tecnología
// Vinculación segura de eventos change
$("#itemtecnologia").off('change').on('change', function () {
    const valor = $(this).val();
    if (valor) {
        fill_manoobra(valor);
        window.guardarSeleccionActualTecnologia(); 
    }
});

$("#itemmanoobra").off('change').on('change', function () {
    const valor = $(this).val();
    if (valor) {
        fill_treeview(valor);
        window.guardarSeleccionActualManoObra(); 
        $(this).selectpicker('render');
    }
});

// ENTRADA ULTRA RÁPIDA: Sincronización instantánea al cargar la página
(function() {
    try {
        var cache = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS)); //
        var $selectTec = $('#itemtecnologia'); //
        
        if (cache && cache.tecnologia && $selectTec.length) {
            // Destruimos cualquier residuo previo del plugin para evitar duplicidad de texto
            if ($selectTec.data('selectpicker')) {
                $selectTec.selectpicker('destroy');
            }
            
            // Inyectamos el valor en el elemento nativo
            $selectTec.val(cache.tecnologia);
            
            // Inicializamos de cero el componente gráfico de forma limpia
            $selectTec.selectpicker({
                liveSearch: true,
                size: 10
            });
            
            // Disparamos el cambio para que cargue el combo de mano de obra secuencialmente
            $selectTec.trigger('change'); //
        }
    } catch (error) {
        console.warn("Error en arranque ultra rápido:", error); //
    }
})(); // Asegúrate de cerrar el bloque correctamente con () en lugar de ()0:


 function listar_materiales_por_categoria(idNodo) {
    console.log('Listar materiales para categoría con Cid:', idNodo);
    
    let id2 = {{ $tecnico->id }};
    // 🌟 CAPTURAMOS EL ID DE LA TECNOLOGÍA SELECCIONADA EN LA PANTALLA
    let idTecnologia = $('#itemtecnologia').val(); 
    
    $.ajax({
        url: "{{ route('inventariolista')}}",
        // 🌟 ENVIAMOS EL ID DE LA TECNOLOGÍA AL BACKEND EN LA VARIABLE 'id_tecnologia'
        data: { 
            id1: idNodo, 
            id2: id2,
            id_tecnologia: idTecnologia 
        },
        method: 'GET',
        success: function(materiales) {
            console.log('Materiales cargados:', materiales);
            
            let materialesArray = Object.values(materiales);
            
            // 1. Destruimos cualquier residuo del plugin
            $('#itemmanoobraamterial').selectpicker('destroy');
            
            // 2. Limpieza radical del contenedor nativo y reseteo del valor seleccionado
            $('#itemmanoobraamterial').empty().val('');

            // 3. Insertamos el marcador inicial por defecto
            let optionss = '<option value="" selected>Seleccione un material</option>';
            
            // 4. Set de control con llave compuesta (SKU + Serie) para evitar duplicados reales
            let registroFiltroUnico = new Set();

            materialesArray.forEach(function(material) {
                let skuLimpio = material.sku ? material.sku.toString().trim() : '';
                let serieLimpia = material.serie ? material.serie.toString().trim() : '';

                // CREACIÓN DE LA HUELLA ÚNICA COMPUESTA
                let huellaUnica = `${skuLimpio}-${serieLimpia}`;

                if (registroFiltroUnico.has(huellaUnica)) {
                    return; 
                }
                registroFiltroUnico.add(huellaUnica);

                optionss += `<option value="${material.id}" 
                             data-centro="${material.CENTRO}"
                             data-sku="${skuLimpio}"
                             data-stock="${material.cantidad}"
                             data-img="${material.img_path || ''}"
                             data-precio="${material.precio_venta || 0}"
                             data-detalle="${material.descripcion || ''}">DESCRIP: ${material.categoria_nombre} || SERIE: ${serieLimpia || 'S/N'} || CANTIDAD: ${material.cantidad} || SKU: ${skuLimpio}</option>`;
            });

            // 5. Inyectamos la estructura HTML limpia de opciones únicas
            $('#itemmanoobraamterial').html(optionss);

            // 6. Volvemos a inicializar manualmente la interfaz gráfica de búsqueda desde cero
            $('#itemmanoobraamterial').selectpicker({
                liveSearch: true,
                size: 10
            });
            
            // 7. Renderizado final 
            $('#itemmanoobraamterial').selectpicker('render');
        },
        error: function(xhr) {
            Swal.fire('Error', 'No se pudieron cargar los materiales: ' + xhr.responseText, 'error');
        }
    });
}

    function fill_estructura() {
    $.ajax({
        url: "{{ route('tecnologiaarb') }}",
        method: "GET",
        success: function(data) {
            // Destruye selectpicker antes de cambiar contenido para evitar duplicados
            $('#itemtecnologia').selectpicker('destroy');

            let options = `<option value="" disabled selected>Seleccione una opción</option>`;
            data.forEach(function(cuenta) {
                options += `<option value="${cuenta.id}">${cuenta.nombre}</option>`;
            });

            $('#itemtecnologia').html(options);

            // Reinicia selectpicker para que reconozca las nuevas opciones
            $('#itemtecnologia').selectpicker();
        },
        error: function(xhr) {
            Swal.fire('Error', 'Hubo un problema al cargar las opciones: ' + xhr.responseText, 'error');
        }
    });
}
});

// Detector automático de teléfono de gama baja
function esTelefonoGamaBaja() {
    const esMovil = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    if (!esMovil) return false;
    const ramGB = navigator.deviceMemory || 4;
    const nucleos = navigator.hardwareConcurrency || 4;
    return (ramGB <= 4 || nucleos <= 4);
}

const MODO_AHORRO_RAM = esTelefonoGamaBaja();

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
        // 1. Cargar foto (si es gama baja, reduce directo desde disco sin llenar la RAM)
        if (MODO_AHORRO_RAM && 'createImageBitmap' in window) {
            img = await createImageBitmap(file, {
                resizeWidth: MAX_WIDTH,
                resizeQuality: 'medium'
            });
        } else {
            urlTemporalBlob = URL.createObjectURL(file);
            img = await cargarImagenAsync(urlTemporalBlob);
        }

        // 2. Calcular dimensiones proporcionales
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

        // Dibujar foto base
        ctx.drawImage(img, 0, 0, width, height);

        // Liberar bitmap/blob original cuanto antes
        if (typeof img.close === 'function') img.close();
        if (urlTemporalBlob) URL.revokeObjectURL(urlTemporalBlob);

        // 3. Dibujar Logo de la Tienda (esquina superior izquierda)
        const logoSrc = "{{ isset($Tienda) && $Tienda->logo ? 'data:image/png;base64,' . $Tienda->logo : asset('img/logo-empresa.png') }}";
        try {
            const imgLogo = await cargarImagenAsync(logoSrc);
            const logoAncho = Math.round(width * 0.16);
            const logoAlto = Math.round((imgLogo.height / imgLogo.width) * logoAncho);
            ctx.drawImage(imgLogo, 20, 20, logoAncho, logoAlto);
        } catch (errLogo) {
            console.warn('No se pudo cargar el logo:', errLogo);
        }

        // 4. Obtener textos reales sin placeholders ("-- Seleccione...")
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

        // 5. Dibujar caja de texto semitransparente (abajo a la izquierda)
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

        // 6. Exportar imagen comprimida (DESPUÉS de haber dibujado logo y textos)
        const dataUrlComprimida = canvas.toDataURL('image/jpeg', CALIDAD_JPEG);

        // Si es gama baja, destruir el canvas de inmediato para liberar memoria GPU
        if (MODO_AHORRO_RAM) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            canvas.width = 0;
            canvas.height = 0;
        }

        // 7. Armar nombre limpio para el ERP
        const descripcionParaNombre = (textoItem && !textoItem.includes('Seleccione')) ? textoItem : textoTecnologia;
        const descripcionLimpia = descripcionParaNombre
            .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
            .replace(/[^a-zA-Z0-9_-]/g, '_');

        const categoriafoto = $('#categoriafoto').val();
        const nombreFotoGenerado = "{{ $orden->Orden.'_'.$tecnico->codigo.'_'.$tecnico->descripcion }}_" + categoriafoto + '_' + descripcionLimpia;
        const idTecnologiaUnificado = $('#itemtecnologia').val();

        // 8. Construir meta_data
        const metaDataCaptura = {
            overlays: [],
            observaciones: '',
            ubicacion: {
                lat: datos.lat || null,
                lng: datos.lng || null
            },
            fecha_hora: fechaHora,
            categoria: textoCategoria,
            tecnologia: textoTecnologia,
            rumbo_brujula: datos.grados ?? null
        };

        // 9. Guardar en el arreglo global del ERP (photosForItem)
        photosForItem.push({
            name: nombreFotoGenerado,
            data: dataUrlComprimida,
            fkTecnologia: idTecnologiaUnificado,
            meta_data: metaDataCaptura
        });

        if (typeof actualizarEstadoBotonGuardar === 'function') {
            actualizarEstadoBotonGuardar();
        }
        mostrarFotos();

        Swal.close();
        document.getElementById('inputCamaraNativa').value = "";

        // 10. Si es teléfono de gama baja y hay internet, guardar de inmediato para no saturar RAM
        if (MODO_AHORRO_RAM && navigator.onLine) {
            $('#btnGuardarFotoContinuar').trigger('click');
            return;
        }

        // 11. Alerta de sesión (solo si no se auto-subió)
        if (!sessionStorage.getItem('advertencia_foto_mostrada')) {
            Swal.fire({
                icon: 'info',
                title: 'Fotografía guardada en caché',
                html: 'La imagen se ha optimizado y guardado en la memoria temporal del teléfono. <br><br>' +
                      '⚠️ <strong>Atención:</strong> Para evitar que el dispositivo borre las fotos por inactividad o sature su espacio interno, ' +
                      'recuerda presionar el botón <strong>"Actualizar / Sincronizar"</strong> lo antes posible para subir las evidencias al servidor web.',
                confirmButtonText: 'Entendido',
                allowOutsideClick: false
            });
            sessionStorage.setItem('advertencia_foto_mostrada', 'true');
        }

    } catch (error) {
        if (urlTemporalBlob) URL.revokeObjectURL(urlTemporalBlob);
        Swal.close();
        console.error('Error procesando captura:', error);
        Swal.fire('Error', 'No se pudo procesar la fotografía: ' + error.message, 'error');
    }
});


// Asegurar que datosCapturaActual siempre tenga valores (aunque no hayan pasado por #btnAbrirCamaraNativa)
const datosSeguros = window.datosCapturaActual || {
    categoriaVal: $('#categoriafoto').val() || '',
    categoriaTexto: obtenerTextoSelectpicker('#categoriafoto') || '',
    tecnologiaVal: $('#itemtecnologia').val() || '',
    tecnologiaTexto: obtenerTextoSelectpicker('#itemtecnologia') || ''
};

const formData = new FormData();
formData.append('_token', "{{ csrf_token() }}");
formData.append('Orden', "{{ $orden->Orden }}");
formData.append('fkTienda', "{{ $Tienda->idTienda ?? '' }}");
formData.append('fkTecnologia', datosSeguros.tecnologiaVal);
formData.append('tecnologia_texto', datosSeguros.tecnologiaTexto);
formData.append('categoria_texto', datosSeguros.categoriaTexto);

// Verificar si existe el Blob procesado o tomar el archivo directo del input
const archivoFinal = window.fotoProcesadaBlob || $('#inputCamaraNativa')[0].files[0];
const nombreFinal = window.fotoProcesadaNombre || (archivoFinal ? archivoFinal.name : 'foto.jpg');

if (archivoFinal) {
    formData.append('fotografia', archivoFinal, nombreFinal);
}



// Función auxiliar para cargar imágenes de forma asíncrona
function cargarImagen(src) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = src;
    });
}

window.datosCapturaActual = null;
window.fotoProcesadaBlob = null;
let gradosBrujulaActual = null;
let escuchandoBrujulaCaptura = false;

// =========================================================================
// FUNCIÓN AUXILIAR: LEER TEXTO REAL DE BOOTSTRAP-SELECT SIN PLACEHOLDERS
// =========================================================================
function obtenerTextoSelectpicker(selector) {
    const $select = $(selector);
    const val = $select.val();

    // 1. Buscar la opción cuyo value coincida exactamente con el seleccionado
    let texto = '';
    if (val !== null && val !== '') {
        texto = $select.find(`option[value="${val}"]`).first().text().trim();
    }

    // 2. Respaldo: leerlo directamente del botón visual de bootstrap-select
    if (!texto || texto.includes('Seleccione')) {
        texto = $select.closest('.bootstrap-select')
            .find('.filter-option-inner-inner')
            .text()
            .trim();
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

// =========================================================================
// 📸 CONTROLADOR DE CÁMARA MÓVIL BLINDADO Y CORREGIDO (100% INVICTO)
// =========================================================================
$('#btnAbrirCamaraNativa').on('click', function(e) {
    if (e) { e.preventDefault(); e.stopPropagation(); }

    const selectCategoria = $('#categoriafoto');
    const selectTecnologia = $('#itemtecnologia');

    // Limpieza quirúrgica de errores previos
    $('#categoriafoto, #itemtecnologia').removeClass('is-invalid').css('border', '');
    $('#categoriafoto, #itemtecnologia').closest('.bootstrap-select').find('.dropdown-toggle').removeClass('is-invalid').css('border', '');
    $('#error-categoria, #error-itemtecnologia').addClass('d-none').text('');

    // Función interna para alertar y centrar el campo vacío en el móvil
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
                elementoDestino.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center',
                    inline: 'nearest'
                });
            }

            setTimeout(() => {
                if ($selectNativo.closest('.bootstrap-select').length > 0) {
                    $selectNativo.closest('.bootstrap-select').find('.dropdown-toggle').focus();
                } else {
                    $selectNativo.focus();
                }
            }, 450);
        });

        return false;
    }

    // PASO 1: Validar Categoría
    if (!selectCategoria.val() || selectCategoria.val() === "") {
        alertarYDesplazarMovil('#categoriafoto', 'Por favor, defina la Categoría de la fotografía antes de encender la cámara.', '#error-categoria');
        return false;
    }

    // PASO 2: Validar Tecnología
    if (!selectTecnologia.val() || selectTecnologia.val() === "") {
        alertarYDesplazarMovil('#itemtecnologia', 'Por favor, seleccione el tipo de Tecnología correspondiente en el listado.', '#error-itemtecnologia');
        return false;
    }

    // Extraer textos limpios reales (sin placeholders)
    const textoCategoria = obtenerTextoSelectpicker('#categoriafoto');
    const textoTecnologia = obtenerTextoSelectpicker('#itemtecnologia');

    // Guardar en memoria global antes de abrir la cámara
    window.datosCapturaActual = {
        categoriaVal: selectCategoria.val(),
        categoriaTexto: textoCategoria,
        tecnologiaVal: selectTecnologia.val(),
        tecnologiaTexto: textoTecnologia,
        lat: null,
        lng: null,
        grados: gradosBrujulaActual
    };

    // Activar GPS y Brújula mientras el usuario toma la foto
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

    console.log("📸 [Cámara] Validación correcta. Datos preparados:", window.datosCapturaActual);
    $('#inputCamaraNativa').click();
});


// =========================================================================
// 🔄 LIMPIADORES EN CALIENTE AL SELECCIONAR CON EL DEDO (CHANGE BLINDADOS)
// =========================================================================
$('#categoriafoto').change(function() {
    if ($(this).val() !== "") {
        $('#error-categoria').addClass('d-none').text('');
        $(this).closest('.bootstrap-select').find('.dropdown-toggle').removeClass('is-invalid').css('border', '');
        $(this).removeClass('is-invalid').css('border', '');
    }
});

$('#itemtecnologia').change(function() {
    if ($(this).val() !== "") {
        $('#error-itemtecnologia').addClass('d-none').text('');
        $(this).closest('.bootstrap-select').find('.dropdown-toggle').removeClass('is-invalid').css('border', '');
        $(this).removeClass('is-invalid').css('border', '');
    }
});

// Limpieza de estilos al cambiar el select
$('#itemmanoobraamterial').change(function() {
    if ($(this).val() !== "") {
        $('#error-item-js').addClass('d-none').text('');
        $(this).closest('.col-12').find('.dropdown-toggle, .form-control').removeClass('is-invalid').css('border', '');
    }
});





</script>
<script type="module">



const win = document.getElementById('floating-window');
const header = document.getElementById('window-header');
const btnMinimize = document.getElementById('btn-minimize');


btnMinimize.addEventListener('click', (e) => {
    e.stopPropagation();
    
    win.classList.remove('maximized');
    win.classList.toggle('minimized');
    
    // CORRECCIÓN: Cambiar SOLO el texto interno sin alterar la estructura del botón
    if (win.classList.contains('minimized')) {
        resetToFixedPosition();
        btnMinimize.innerHTML = '+';
    } else {
        btnMinimize.innerHTML = '−';
    }
    
});

// --- 2. Lógica de Arrastre Fluido (Drag and Drop) ---
let isDragging = false;
let offsetX, offsetY;

header.addEventListener('mousedown', (e) => {
    // No permitir arrastre si está maximizado
    if (win.classList.contains('maximized')) return;

    isDragging = true;
    
    // Calcular la distancia entre el cursor y el borde de la ventana
    offsetX = e.clientX - win.getBoundingClientRect().left;
    offsetY = e.clientY - win.getBoundingClientRect().top;
    
    header.style.cursor = 'grabbing';
});

document.addEventListener('mousemove', (e) => {
    if (!isDragging) return;

    // Calculamos la nueva posición en la pantalla
    let newX = e.clientX - offsetX;
    let newY = e.clientY - offsetY;

    // Quitamos temporalmente 'right' para que responda a 'left' al arrastrar
    win.style.right = 'auto';
    win.style.left = `${newX}px`;
    win.style.top = `${newY}px`;
});

document.addEventListener('mouseup', () => {
    isDragging = false;
    header.style.cursor = 'move';
});

// --- 3. Detección de Doble Toque en Móviles (y Doble Clic en PC) ---

// Seleccionamos el contenedor del árbol
const treeview = document.getElementById('treeview-seleccionar');

// Variables para controlar el tiempo entre toques en móvil
let lastTouchTime = 0;

// A. LÓGICA PARA MÓVILES (Eventos Touch)
treeview.addEventListener('touchend', (e) => {
    // Buscamos el elemento específico del árbol que fue tocado (usualmente un <li> o un <span>)
    const targetNode = e.target.closest('li'); 
    
    if (!targetNode) return; // Si no tocó un nodo, ignorar

    const currentTime = new Date().getTime();
    const tapLength = currentTime - lastTouchTime;
    
    // Si el tiempo entre el toque anterior y el actual es menor a 300ms, es un doble toque
    if (tapLength < 300 && tapLength > 0) {
        e.preventDefault(); // Previene comportamientos raros del navegador móvil
        
        ejecutarSeleccionNodo(targetNode);
    }
    
    lastTouchTime = currentTime;
});

// B. LÓGICA PARA COMPUTADORA (Evento Click nativo por seguridad)
treeview.addEventListener('dblclick', (e) => {
    const targetNode = e.target.closest('li');
    if (targetNode) {
        ejecutarSeleccionNodo(targetNode);
    }
});

// C. FUNCIÓN DE ACCIÓN (Procesa la selección y minimiza)
function ejecutarSeleccionNodo(nodo) {
    // 1. Obtener el texto o ID del nodo seleccionado
    // Nota: Ajusta 'textContent' o usa 'nodo.dataset.id' según cómo esté estructurado tu árbol
    const nodoTexto = nodo.firstChild.textContent.trim(); 
    
    // Aquí puedes hacer lo que necesites con el nodo (ej. guardarlo en un input oculto)
    console.log("Nodo seleccionado con éxito:", nodoTexto);
    
    // 2. Minimizar la ventana flotante automáticamente
    win.classList.remove('maximized');
    win.classList.add('minimized');
    
    // 3. Actualizar el botón de minimizar al icono de expandir (+)
    btnMinimize.textContent = '+';
    
    // Opcional: Feedback visual rápido para que el usuario note que se seleccionó
    nodo.style.backgroundColor = '#d4edda'; // Fondo verde claro temporal
    setTimeout(() => { nodo.style.backgroundColor = ''; }, 500);
}
// --- 2. Lógica de Arrastre Fluido (Compatible con PC y Móvil) ---



// --- FUNCIONES INTERNAS DE MOVIMIENTO ---
function startDrag(clientX, clientY) {
    if (win.classList.contains('maximized')) return; // No arrastrar si está maximizado
    isDragging = true;
    
    // Calcular la distancia entre el dedo/cursor y el borde de la ventana
    offsetX = clientX - win.getBoundingClientRect().left;
    offsetY = clientY - win.getBoundingClientRect().top;
    
    header.style.cursor = 'grabbing';
}

// --- MODIFICA ÚNICAMENTE ESTA FUNCIÓN EN TU SCRIPT ACTUAL ---
function moveDrag(clientX, clientY, event) {
    if (!isDragging) return;
    
    // Evita que la pantalla completa del celular se desplace mientras arrastras la ventana
    if (event.cancelable) event.preventDefault();

    // 1. Calculamos las coordenadas brutas en píxeles del mouse/dedo
    let newX = clientX - offsetX;
    let newY = clientY - offsetY;

    // 2. CONTROL DE FRONTERAS EN VIVO: Evita que el técnico saque la ventana fuera de los límites de la pantalla
    if (newX < 0) newX = 0;
    if (newY < 0) newY = 0;
    if (newX > window.innerWidth - win.offsetWidth) newX = window.innerWidth - win.offsetWidth;
    if (newY > window.innerHeight - win.offsetHeight) newY = window.innerHeight - win.offsetHeight;

    // 3. CONVERSIÓN CRÍTICA A COORDENADAS DE PANTALLA VISIBLE (Viewport Units)
    // Transformamos los píxeles a porcentajes exactos de la pantalla del celular (vw y vh)
    // Esto independiza por completo a la ventana flotante del tamaño total de la página larga
    let porcentajeLeft = (newX / window.innerWidth) * 100;
    let porcentajeTop = (newY / window.innerHeight) * 100;

    // 4. Aplicamos las reglas usando setProperty con !important para ganarle a cualquier contenedor de tu ERP
    win.style.setProperty('right', 'auto', 'important');
    win.style.setProperty('bottom', 'auto', 'important');
    
    // Al usar 'vw' y 'vh' fijos, la ventana se queda congelada en la vista de la pantalla
    win.style.setProperty('left', `${porcentajeLeft}vw`, 'important');
    win.style.setProperty('top', `${porcentajeTop}vh`, 'important');
}

function endDrag() {
    isDragging = false;
    header.style.cursor = 'move';
}

// --- EVENTOS PARA MOUSE (COMPUTADORA) ---
header.addEventListener('mousedown', (e) => {
    startDrag(e.clientX, e.clientY);
});

document.addEventListener('mousemove', (e) => {
    moveDrag(e.clientX, e.clientY, e);
});

document.addEventListener('mouseup', endDrag);


// --- EVENTOS TÁCTILES (MÓVIL) ---
header.addEventListener('touchstart', (e) => {
    // Usamos e.touches[0] para leer el primer dedo que toca la pantalla
    startDrag(e.touches[0].clientX, e.touches[0].clientY);
}, { passive: false }); // passive: false permite usar preventDefault()

document.addEventListener('touchmove', (e) => {
    moveDrag(e.touches[0].clientX, e.touches[0].clientY, e);
}, { passive: false });

document.addEventListener('touchend', endDrag);

// --- Corrección de Carga Fría para Estructuras ERP/Dashboards ---
function renderizarVentanaFlotante() {
    const winFlotante = document.getElementById('floating-window');
    if (!winFlotante) return;

    winFlotante.style.display = 'none';
    const m = document.documentElement.clientHeight; 

    requestAnimationFrame(() => {
        winFlotante.style.display = 'flex';
        
        // Si el usuario no la ha movido, aseguramos el anclaje inicial abajo a la izquierda
        if (winFlotante.style.left === '' || winFlotante.style.left === 'auto') {
            winFlotante.style.setProperty('bottom', '5%', 'important');
            winFlotante.style.setProperty('left', '5%', 'important');
            winFlotante.style.setProperty('top', 'auto', 'important');
            winFlotante.style.setProperty('right', 'auto', 'important');
        }
    });
}

// Disparadores automáticos al cargar la página
document.addEventListener('DOMContentLoaded', renderizarVentanaFlotante);
window.addEventListener('load', renderizarVentanaFlotante);

// Disparador de seguridad para cuando el menú superior termine de renderizarse
setTimeout(renderizarVentanaFlotante, 150); 

// --- 4. Control Dinámico del Título con el Scroll de la Página ---

let ultimoScrollTop = 0;

window.addEventListener('scroll', () => {
    // Detectamos la posición de scroll actual de forma compatible
    const despliegueScroll = window.pageYOffset || document.documentElement.scrollTop;
    
    // Evitamos lecturas negativas en dispositivos móviles (efecto rebote de iOS/Android)
    if (despliegueScroll < 0) return; 

    if (despliegueScroll > ultimoScrollTop) {
        // A. SI EL USUARIO BAJA: Añadimos la clase para encoger el título y liberar espacio visual
        if (despliegueScroll > 30) {
            win.classList.add('scrolled');
        }
    } else {
        // B. SI EL USUARIO SUBE (En cualquier parte de la página larga):
        // Removemos la clase DE INMEDIATO para que el botón retome su posición y tamaño real
        win.classList.remove('scrolled');
    }
    
    // Actualizamos la variable de memoria para la siguiente lectura del dedo
    ultimoScrollTop = despliegueScroll <= 0 ? 0 : despliegueScroll;
}, { passive: true }); // passive: true optimiza el rendimiento del scroll en celulares


    // Variables para detectar si es lector de barras
let scanner = null;
let escaneando = false;
let lastInputTime = 0;

document.getElementById("SKU").addEventListener("keydown", function (e) {

    // Registrar tiempo entre teclas
    const now = Date.now();
    const delta = now - lastInputTime;
    lastInputTime = now;

    // Si presiona ENTER
    if (e.key === "Enter") {
        e.preventDefault();

        let sku = this.value.trim();

        // Si no hay nada, solo limpiar y enfocar
        if (sku === "") {
            this.focus();
            return;
        }

        // Detectar si fue lector de código de barras:
        // Si la escritura fue demasiado rápida (<80ms por tecla)
        const isScanner = delta < 80;
        const cantidades = $("#cantidad").val();


        if (isScanner) {
            // Caso lector de código de barras
            if(cantidades===1 || cantidades===""){
                $("#cantidad").val(1);
            }
            $("#SKU").val("");     // limpiar
            $("#SKU").focus();     // regresar el foco
            agregarProductoScanner(sku);
        } else {
            // Caso ingreso manual con teclado
            $("#cantidad").val(sku);  // copiar número del SKU a cantidad
            $("#SKU").val("");        // limpiar
            $("#SKU").focus();        // regresar el foco
        }
    }
});


    function round(num, decimales = 2) {
        var signo = (num >= 0 ? 1 : -1);
        num = num * signo;
        if (decimales === 0) //con 0 decimales
            return signo * Math.round(num);
        // round(x * 10 ^ decimales)
        num = num.toString().split('e');
        num = Math.round(+(num[0] + 'e' + (num[1] ? (+num[1] + decimales) : decimales)));
        // x * 10 ^ (-decimales)
        num = num.toString().split('e');
        return signo * (num[0] + 'e' + (num[1] ? (+num[1] - decimales) : -decimales));
    }



window.iniciarScanner = function(tipo = "barra") {
    if (escaneando) return;

    let elementoLector = tipo === "barra" ? "readerbarra" : "reader";
    scanner = new Html5Qrcode(elementoLector);
    escaneando = true;

    scanner.start(
        { facingMode: "environment" },
        {
            fps: 10,
            qrbox: tipo === "barra" ? { width: 250, height: 150 } : 250
        },
        (codigo) => {
            console.log("Código ver:", codigo);
            window.StopScanner();
            
            if (typeof agregarProductoScanner === 'function') {
                agregarProductoScanner(codigo);
            }

            Swal.fire({
                icon: 'warning',
                title: 'Se ha seleccionado un producto',
                text: 'Código: ' + codigo,
            });
        },
        (error) => { /* Ignorar errores de enfoque */ }
    );
};

window.StopScanner = function() {
    if (!scanner || !escaneando) return;

    scanner.stop()
    .then(() => {
        console.log("Scanner detenido");
        escaneando = false;
        scanner = null;
    })
    .catch(err => {
        console.error("Error al detener:", err);
    });
};

// Delegación de eventos e interactividad segura
document.addEventListener("DOMContentLoaded", function() {
    var btnQr = document.getElementById('btn-qr');
    var btnBarra = document.getElementById('btn-barra');
    var btnStop = document.getElementById('btn-stop');

    if (btnQr) {
        btnQr.addEventListener('click', function(e) {
            e.preventDefault();
            window.iniciarScanner('qr');
        });
    }

    if (btnBarra) {
        btnBarra.addEventListener('click', function(e) {
            e.preventDefault();
            window.iniciarScanner('barra');
        });
    }

    if (btnStop) {
        btnStop.addEventListener('click', function(e) {
            e.preventDefault();
            window.StopScanner();
        });
    }
});


// Polling asíncrono para contrarrestar retrasos de renderizado por Debugbar
(function() {
    var intentos = 0;
    var maxIntentos = 100; // Límite de 5 segundos de espera activa

    var verificadorInicial = setInterval(function() {
        intentos++;
        var $selectTecnologia = $('#itemtecnologia');
        
        // Verificar si el select existe y ya posee opciones renderizadas más allá de la vacía
        if ($selectTecnologia.length && $selectTecnologia.find('option').length > 1) {
            clearInterval(verificadorInicial); // Detener el bucle inmediatamente
            
            try {
                var cacheGuardada = localStorage.getItem(window.CLAVE_CACHE_COMBOS);
                if (!cacheGuardada) return;

                var datos = JSON.parse(cacheGuardada);
                if (datos.tecnologia) {
                    // Forzar asignación mediante método nativo selectpicker
                    $selectTecnologia.selectpicker('val', datos.tecnologia);
                    $selectTecnologia.trigger('change');
                }
            } catch (error) {
                console.warn("Fallo el arranque asíncrono:", error);
            }
        }

        // Evitar bucle infinito si el elemento no se encuentra en la vista
        if (intentos >= maxIntentos) {
            clearInterval(verificadorInicial);
        }
    }, 50); // Comprobación ultra rápida cada 50 milisegundos
})();

window.addEventListener('load', function() {
    setTimeout(function() {
        try {
            var cache = JSON.parse(localStorage.getItem(window.CLAVE_CACHE_COMBOS));
            var $selectTec = $('#itemtecnologia');
            
            if (cache && cache.tecnologia && $selectTec.length) {
                // Forzar el primer combo usando el método oficial de la librería
                $selectTec.selectpicker('val', cache.tecnologia);
                $selectTec.trigger('change'); 
            }
        } catch (error) {
            console.warn("Error en arranque inicial:", error);
        }
    }, 200); 
});
// Evitar que los botones de control del escáner gatillen el envío del formulario
$(".card-bt button").off('click').on('click', function(e) {
    e.preventDefault();
});




window.limpiarOrdenesInactivas = function() {
    const TRES_DIAS_MS = 3 * 24 * 60 * 60 * 1000; // 259,200,000 ms (3 días)
    const ahora = Date.now();
    let eliminados = 0;

    // 1. Revisar todas las órdenes (combos)
    for (let i = localStorage.length - 1; i >= 0; i--) {
        const clave = localStorage.key(i);
        if (!clave) continue;

        if (clave.startsWith('combos_orden_')) {
            try {
                const data = JSON.parse(localStorage.getItem(clave)) || {};
                
                // Si no tiene fecha o ya pasaron 3 días sin movimiento -> BORRAR
                if (!data.actualizadoEn || (ahora - data.actualizadoEn) > TRES_DIAS_MS) {
                    const numOrden = clave.replace('combos_orden_', '');
                    localStorage.removeItem(clave);
                    window.borrarMaterialesDeOrden(numOrden);
                    eliminados++;
                }
            } catch (e) {
                localStorage.removeItem(clave);
                eliminados++;
            }
        }
    }

    // 2. Limpiar materiales viejos sin orden asociada o vacíos
    for (let i = localStorage.length - 1; i >= 0; i--) {
        const clave = localStorage.key(i);
        if (clave && clave.startsWith('cache_materiales_')) {
            const valor = localStorage.getItem(clave);
            const match = clave.match(/^cache_materiales_(\d+)/);
            const numOrden = match ? match : null;

            if (valor === '[]' || !numOrden || !localStorage.getItem('combos_orden_' + numOrden)) {
                localStorage.removeItem(clave);
                eliminados++;
            }
        }
    }

    console.log("Limpieza completada (límite 3 días). Registros eliminados:", eliminados);
};
</script>

@endpush