@extends('layouts.app')

@section('title','Realizar compra')

@push('css')
<script src="https://cloudflare.com"></script>
<script src="{{ asset('js/math.js') }}"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Crear Compra</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('compras.index')}}">Compras</a></li>
        <li class="breadcrumb-item active">Crear Compra</li>
    </ol>
</div>

<div class="container">
    <div class="card-bt mb-2">
        <button onclick="iniciarScanner('qr')" class="btn btn-success" type="button" title="Escanear QR">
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
        <button onclick="iniciarScanner('barra')" class="btn btn-secondary" type="button" title="Escanear Código de Barras">
            <svg xmlns="http://w3.org" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                <rect x="1" y="2" width="1" height="12"/>
                <rect x="3" y="2" width="2" height="12"/>
                <rect x="6" y="2" width="1" height="12"/>
                <rect x="8" y="2" width="2" height="12"/>
                <rect x="11" y="2" width="1" height="12"/>
                <rect x="13" y="2" width="2" height="12"/>
            </svg>
        </button>
        <button onclick="StopScanner()" class="btn btn-danger" type="button" title="Detener Escáner">
            <svg xmlns="http://w3.org" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                <rect x="2" y="2" width="12" height="12" rx="2"/>
                <rect x="5" y="5" width="6" height="6" fill="white"/>
            </svg>
        </button>
    </div>
    <div id="reader" style="width:100%"></div>
    <div id="readerbarra" style="width:100%"></div>

<form id="formCompra" action="{{ route('compras.store') }}" method="post">
    @csrf

    <div class="container-lg mt-4">
        <div class="row gy-4">
            <!------Compra producto---->
            <div class="col-xl-8">
                <div class="text-white bg-primary p-1 text-center">
                    Detalles de la compra
                </div>
                <div class="p-3 border border-3 border-primary">
                    <div class="row gy-4">

                        <!-----SKU---->
                        <div class="col-sm-4">
                            <label for="SKU" class="form-label">SKU / Escáner:</label>
                            <input type="text" name="SKU" id="SKU" class="form-control" placeholder="Escanee o escriba SKU...">
                        </div>

                        <input type="hidden" name="form_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                        <div class="col-12">
                            <div class="d-flex gap-2">
                                <div class="flex-grow-1">
                                    <select id="producto_id" name="producto_id" class="form-control selectpicker" data-live-search="true" data-size="10" title="Busque un producto aquí">
                                        @foreach ($productos as $item)
                                            @php
                                                $esPerecederoReal = (int) $item->perecedero;
                                            @endphp
                                            <option value="{{ $item->id }}" 
                                                    data-img="{{ $item->img_path ?? '' }}" 
                                                    data-detalle="{{ $item->descripcion ?? '' }}" 
                                                    data-perecedero="{{ $esPerecederoReal == 1 ? 1 : 0 }}">
                                                {{ $item->nombre }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="button" class="btn btn-primary" id="btnVerProducto">
                                    Ver
                                </button>
                            </div>
                        </div>

                        <!-- Fecha de vencimiento condicional -->
                        <div class="col-md-4 d-none" id="contenedor_fecha">
                            <label for="fecha_vencimiento" class="form-label">Fecha de Vencimiento:</label>
                            <input type="date" name="fecha_vencimiento" id="fecha_vencimiento" class="form-control">
                            <small class="text-danger">Producto perecedero: requiere fecha.</small>
                        </div>

                        <!-----Cantidad---->
                        <div class="col-sm-4 mb-2">
                            <label for="cantidad" class="form-label">Cantidad:</label>
                            <input type="number" name="cantidad" id="cantidad" class="form-control">
                        </div>

                        <!-----Precio de compra---->
                        <div class="col-sm-4 mb-2">
                            <label for="precio_compra" class="form-label">Precio de compra:</label>
                            <input type="number" name="precio_compra" id="precio_compra" class="form-control" step="0.01">
                        </div>

                        <!-----Precio de venta---->
                        <div class="col-sm-4 mb-2">
                            <label for="precio_venta" class="form-label">Precio de venta:</label>
                            <input type="number" name="precio_venta" id="precio_venta" class="form-control" step="0.01">
                        </div>

                        <!-----botón para agregar--->
                        <div class="col-12 mb-4 mt-2 text-end">
                            <button id="btn_agregar" class="btn btn-primary" type="button">Agregar</button>
                        </div>

                        <!-----Tabla para el detalle de la compra--->
                        <div class="col-12">
                            <div class="table-responsive">
                                <table id="tabla_detalle" class="table table-hover">
                                    <thead class="bg-primary">
                                        <tr>
                                            <th class="text-white">#</th>
                                            <th class="text-white">Producto</th>
                                            <th class="text-white">Cantidad</th>
                                            <th class="text-white">Precio compra</th>
                                            <th class="text-white">Lote</th>
                                            <th class="text-white">IVA compra</th>
                                            <th class="text-white">Precio venta</th>
                                            <th class="text-white">Subtotal</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tabla_detalle_tbody">
                                        <tr>
                                            <th></th><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="2">Cantidad Artículos</th>
                                            <th colspan="2"><span id="sumas">0</span></th>
                                            <th colspan="2">Total</th>
                                            <th colspan="3">
                                                <input type="hidden" name="total" value="0" id="inputTotal">
                                                <span id="total">0</span>
                                            </th>
                                        </tr>
                                    </tfoot>
                                </table>

                                <!-- Contenedor dinámico para creación manual de partidas de Folio -->
                                <div id="contenedor-dinamico"></div>

                                <div class="text-white bg-secondary p-1 text-center mt-3">
                                    FOLIO CONTABLE (Comprobante)
                                </div>
                                <label id="msj" for="detalle_tbody" class="form-label fw-bold mt-1"></label>
                                <table class="table table-hover align-middle">
                                    <thead class="bg-info">
                                        <tr>
                                            <th></th>
                                            <th></th>
                                            <th class="text-white">Nombre</th>
                                            <th class="text-white">Fórmula</th>
                                            <th class="text-white">Valor Mínimo</th>
                                            <th class="text-white">Naturaleza</th>
                                            <th class="text-white">Tipo Arqueo</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody id="detalle_tbody">
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!--Boton para cancelar compra-->
                        <div class="col-12 mt-2">
                            <button id="cancelar" type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#exampleModal">
                                Cancelar compra
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-----Datos Generales de la Compra---->
            <div class="col-xl-4">
                <div class="text-white bg-success p-1 text-center">
                    Datos generales
                </div>
                <div class="p-3 border border-3 border-success">
                    <div class="row">
                        <!--Proveedor-->
                        <div class="col-12 mb-2">
                            <label for="proveedore_id" class="form-label">Proveedor:</label>
                            <select name="proveedore_id" id="proveedore_id" class="form-control selectpicker show-tick" data-live-search="true" title="Selecciona" data-size="5">
                                @foreach ($proveedores as $item)
                                <option value="{{$item->id}}" {{ old("proveedore_id") == $item->id ? "selected" : ''}}>{{$item->persona->razon_social}}</option>
                                @endforeach
                            </select>
                            @error('proveedore_id')
                            <small class="text-danger">{{ '*'.$message }}</small>
                            @enderror
                        </div>

                        <!--Tipo de comprobante-->
                        <div class="col-12 mb-2">
                            <label for="comprobante_id" class="form-label">Comprobante:</label>
                            <select name="comprobante_id" id="comprobante_id" class="form-control selectpicker" title="Selecciona">
                                @foreach ($comprobantes as $item)
                                    <option value="{{ $item->id }}" 
                                        @selected(old('comprobante_id', $comprobantes->where('defauldoc', 1)->first()?->id) == $item->id)>
                                        {{ $item->tipo_comprobante }} {{ $item->defauldoc == 1 ? '(Por defecto)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('comprobante_id')
                                <small class="text-danger">{{ '*'.$message }}</small>
                            @enderror
                        </div>

                        <div class="col-12">
                            <div class="form-group mb-2">
                                <label for="TipoFolio" class="form-label fw-bold">Tipo de Folio:</label>
                                <div>
                                    <label class="radio-inline me-2">
                                        <input type="radio" name="TipoFolio" value="A" {{ old('TipoFolio', 'A') == 'A' ? 'checked' : '' }}> Automático
                                    </label>
                                    <label class="radio-inline me-2">
                                        <input type="radio" name="TipoFolio" value="M" {{ old('TipoFolio') == 'M' ? 'checked' : '' }}> Manual
                                    </label>
                                    <label class="radio-inline">
                                        <input type="radio" name="TipoFolio" value="F" {{ old('TipoFolio') == 'F' ? 'checked' : '' }}> Folio Manual
                                    </label>
                                </div>
                                @error('TipoFolio')
                                <small class="text-danger">{{ '*'.$message }}</small>
                                @enderror
                            </div>

                            <input type="hidden" name="items_tabla" id="items_tabla">

                            <!--MontoFolio---->
                            <div class="col-sm-6">
                                <label for="MontoFolio" class="form-label">Monto Folio:</label>
                                <input readonly type="number" step="0.01" name="MontoFolio" id="MontoFolio" class="form-control border-success" value="{{ old('MontoFolio', '0') }}">
                                @error('MontoFolio')
                                <small class="text-danger">{{ '*'.$message }}</small>
                                @enderror
                            </div>
                        </div>

                        <!--Numero de comprobante-->
                        <div class="col-12 mt-2">
                            <label for="numero_comprobante" class="form-label">Número de comprobante / Folio:</label>
                            <input readonly type="text" name="numero_comprobante" id="numero_comprobante" class="form-control" value="{{ old('numero_comprobante', '0') }}" required>
                            @error('numero_comprobante')
                            <small class="text-danger">{{ '*'.$message }}</small>
                            @enderror
                        </div>

                        <!--Impuesto---->
                        <div class="col-sm-6 mb-2 mt-2">
                            <label for="impuesto" class="form-label">Impuesto:</label>
                            <input readonly type="text" name="impuesto" id="impuesto" class="form-control border-success" value="{{ old('impuesto') }}">
                            @error('impuesto')
                            <small class="text-danger">{{ '*'.$message }}</small>
                            @enderror
                        </div>

                        <!--Fecha--->
                        <div class="col-sm-6 mb-2 mt-2">
                            <label for="fecha" class="form-label">Fecha:</label>
                            <input readonly type="date" name="fecha" id="fecha" class="form-control border-success" value="{{ date('Y-m-d') }}">
                            @php
                                $fecha_hora = \Carbon\Carbon::now()->toDateTimeString();
                            @endphp
                            <input type="hidden" name="fecha_hora" value="{{$fecha_hora}}">
                        </div>

                        <!--Botones--->
                        <div class="col-12 mt-4 text-center">
                            <button type="submit" class="btn btn-success" id="guardar">Realizar compra</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal para cancelar la compra -->
    <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">Advertencia</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    ¿Seguro que quieres cancelar la compra?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button id="btnCancelarCompra" type="button" class="btn btn-danger" data-bs-dismiss="modal">Confirmar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal detalle producto -->
    <div class="modal fade" id="modalProducto" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalle del Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="imgProducto" src="" class="img-fluid mb-3" style="max-height:350px;">
                    <p id="detalleProducto"></p>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Modal de Registro Express de Producto -->
<div class="modal" id="modalProductoNuevo" window-target="modal" tabindex="-1" role="dialog" aria-labelledby="modalProductoLabel" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="modalProductoLabel">📦 Registrar Producto Nuevo</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formProductoExpress" enctype="multipart/form-data">
                <div class="modal-body bg-light">
                    <div class="row g-3">
                        <div class="row align-items-end mb-3">
                            <div class="col-8 col-md-9">
                                <label for="modal_codigo" class="form-label font-weight-bold mb-1">Código / SKU:</label>
                                <input type="text" name="modal_codigo" id="modal_codigo" class="form-control border-primary font-weight-bold" readonly>
                            </div>
                            <div class="col-4 col-md-3 pl-0">
                                <button type="button" id="btn-generar-codigo" class="btn btn-secondary w-100">Generar</button>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="modal_nombre" class="form-label font-weight-bold">Nombre del Producto *</label>
                            <input type="text" name="nombre" id="modal_nombre" class="form-control" required>
                        </div>

                        <div class="col-md-2 mb-3">
                            <div class="form-check form-switch mt-4 pt-2">
                                <input type="hidden" name="perecedero" value="0">
                                <input class="form-check-input" type="checkbox" name="perecedero" id="perecedero" value="1">
                                <label class="form-check-label font-weight-bold" for="perecedero">¿Perecedero?</label>
                            </div>
                        </div>

                        <div class="col-12 mb-3">
                            <label for="modal_descripcion" class="form-label font-weight-bold">Descripción:</label>
                            <textarea name="descripcion" id="modal_descripcion" rows="2" class="form-control"></textarea>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="modal_marca_id" class="form-label font-weight-bold">Marca:</label>
                            <select data-size="4" title="Seleccione o escriba..." data-live-search="true" name="modal_marca_id" id="modal_marca_id" class="form-control select-modal-express show-tick">
                                @foreach ($marcas as $item)
                                    <option value="{{$item->id}}">{{$item->caracteristica->nombre ?? 'Marca '.$item->id}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="modal_presentacione_id" class="form-label font-weight-bold">Presentación:</label>
                            <select data-size="4" title="Seleccione o escriba..." data-live-search="true" name="modal_presentacione_id" id="modal_presentacione_id" class="form-control select-modal-express show-tick">
                                @foreach ($presentaciones as $item)
                                    <option value="{{$item->id}}">{{$item->caracteristica->nombre ?? 'Presentación '.$item->id}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="modal_categorias" class="form-label font-weight-bold">Categorías:</label>
                            <select data-size="4" title="Seleccione o escriba..." data-live-search="true" name="modal_categorias[]" id="modal_categorias" class="form-control select-modal-express show-tick" multiple>
                                @foreach ($categorias as $item)
                                    <option value="{{$item->id}}">{{$item->caracteristica->nombre ?? 'Categoría '.$item->id}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 mt-2">
                            <label class="form-label font-weight-bold">Fotografía del Producto:</label>
                            <div class="row align-items-center bg-white p-3 border rounded mx-0">
                                <div class="col-md-6 px-1">
                                    <div class="d-flex flex-column gap-2">
                                        <label class="btn btn-outline-primary w-100 mb-2 py-2" for="modal_img_path">📁 Elegir Imagen de Galería</label>
                                        <input type="file" name="img_path" id="modal_img_path" class="d-none" accept="image/*">
                                        <button type="button" class="btn btn-outline-success w-100 py-2" id="btn-activar-camara">📷 Usar Cámara Web</button>
                                    </div>
                                    <div id="contenedor-camara-web" class="d-none mt-3">
                                        <video id="video-camara" autoplay playsinline class="w-100 border rounded bg-dark" style="max-height: 180px;"></video>
                                        <button type="button" class="btn btn-sm btn-success w-100 mt-2" id="btn-capturar-foto">📸 Capturar Fotografía</button>
                                    </div>
                                </div>
                                <div class="col-md-6 text-center border-start">
                                    <div class="border rounded p-2 bg-light d-flex align-items-center justify-content-center mx-auto" style="height: 160px; max-width: 220px;">
                                        <img id="vista-previa-img" src="" class="img-fluid d-none" style="max-height: 140px;" alt="Preview">
                                        <span id="texto-sin-foto" class="text-muted small">Sin imagen seleccionada</span>
                                    </div>
                                    <canvas id="canvas-foto" class="d-none"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Guardar e Inyectar a Compra</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Registro Rápido de Proveedor -->
<div class="modal fade" id="modalNuevoProveedor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Registrar Nuevo Proveedor</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="prov_documento_id" class="form-label">Tipo Documento:</label>
                        <select id="prov_documento_id" class="form-select">
                            <option value="1" selected>NIT</option>
                            <option value="2">DPI / CUI</option>
                            <option value="3">Pasaporte</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label for="prov_numero_documento" class="form-label">Número NIT / CUI: *</label>
                        <input type="text" id="prov_numero_documento" class="form-control" maxlength="20" required>
                    </div>
                    <div class="col-12">
                        <label for="prov_razon_social" class="form-label">Nombre / Razón Social: *</label>
                        <input type="text" id="prov_razon_social" class="form-control" maxlength="80" placeholder="Ej. Distribuidora Central" required>
                    </div>
                    <div class="col-md-7">
                        <label for="prov_direccion" class="form-label">Dirección:</label>
                        <input type="text" id="prov_direccion" class="form-control" maxlength="80" value="Ciudad">
                    </div>
                    <div class="col-md-5">
                        <label for="prov_telefono" class="form-label">Teléfono:</label>
                        <input type="text" id="prov_telefono" class="form-control" maxlength="20">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnGuardarNuevoProveedor" class="btn btn-primary">Guardar y Seleccionar</button>
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script>
    // =========================================================================
    // 1. VARIABLES Y CONSTANTES GLOBALES
    // =========================================================================
    const contenedor = document.getElementById('contenedor-dinamico');
    let cont = 0;
    let idventacabecera = 0;
    let contcc = 0;
    let MontoFol = [];
    let subtotal = [];
    let subiva = [];
    let sumas = 0;
    let sumadocdb = 0;
    let IVA = 0;
    let total = 0;
    let formulas = [];
    let monto = [];
    let tipo = [];
    let tipoArqueoArr = [];
    let cuenta = [];
    let idcuenta = [];
    let producto = [];
    let Cantidad = [];
    let Descuento = [];
    let preciocompra = [];
    let precioventa = [];
    let nombre = [];
    let resultadoiva = 0;
    let cantidadarticulos = 0;
    let formula = '';
    let totalMASIVA = 0;
    let formulaEvaluadaiva = '';
    const impuesto = 12;

    // Variables de Control Express y Multimedia
    let skuTimeout = null;
    let nuevaMarca = null;
    let nuevaPresentacion = null;
    let nuevasCategorias = [];
    let streamCamara = null;
    let estaProcesandoScan = false;
    let scanner = null;
    let escaneando = false;
    let lastInputTime = 0;
    let timerNitProveedor = null;

    window.addEventListener('pageshow', function(event) {
    if (event.persisted) {
        window.location.reload();
    }
});

    // =========================================================================
    // 2. AUTOCOMPLETAR DATOS DE PERSONA POR NIT EN MODAL DE PROVEEDOR
    // =========================================================================
    function consultarPersonaParaProveedor(nitRaw) {
        let nit = (nitRaw || '').trim();
        if (nit === '' || nit.toUpperCase() === 'CF' || nit.length < 3) return;

        $.ajax({
            url: "{{ route('personas.buscarNit') }}",
            method: 'GET',
            data: { numero_documento: nit },
            success: function(res) {
                if (res.found && res.persona) {
                    $('#prov_documento_id').val(res.persona.documento_id || 1);
                    $('#prov_razon_social').val(res.persona.razon_social || '');
                    $('#prov_direccion').val(res.persona.direccion || 'Ciudad');
                    $('#prov_telefono').val(res.persona.telefono || '');

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500,
                        icon: 'info',
                        title: 'Persona encontrada en el sistema.'
                    });
                }
            }
        });
    }

    $(document).on('input blur', '#prov_numero_documento', function() {
        let val = $(this).val();
        clearTimeout(timerNitProveedor);
        timerNitProveedor = setTimeout(function() {
            consultarPersonaParaProveedor(val);
        }, 300);
    });

    $(document).on('shown.bs.modal', '#modalNuevoProveedor', function() {
        let nitPrecargado = $('#prov_numero_documento').val();
        if (nitPrecargado && nitPrecargado.trim() !== '') {
            consultarPersonaParaProveedor(nitPrecargado);
        }
    });

    // =========================================================================
    // 3. DETECCIÓN DE PISTOLA DE CÓDIGO DE BARRAS EN #SKU
    // =========================================================================
    document.getElementById("SKU").addEventListener("keydown", function (e) {
        const now = Date.now();
        const delta = now - lastInputTime;
        lastInputTime = now;

        if (e.key === "Enter") {
            e.preventDefault();
            let sku = this.value.trim();
            if (sku === "") {
                this.focus();
                return;
            }

            const isScanner = delta < 80;
            const cantidades = $("#cantidad").val();

            if (isScanner) {
                if (cantidades === "1" || cantidades === "") {
                    $("#cantidad").val(1);
                }
                $("#descuento").val(0);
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

    // =========================================================================
    // 4. ESCÁNER Y BÚSQUEDA ASÍNCRONA EN CATÁLOGO
    // =========================================================================
    function agregarProductoScanner(sku) {
        if (estaProcesandoScan) return;

        var comprobante = document.getElementById('comprobante_id').value;
        let checkedRadio = document.querySelector('input[name="TipoFolio"]:checked');
        let modoActual = checkedRadio ? checkedRadio.value : 'A';

        if (comprobante === "" && modoActual !== 'F') {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Seleccione un comprobante primero.' });
            return false;
        }

        let skuAAsignar = sku || $('#SKU').val().trim();
        if (skuAAsignar === '') return;

        estaProcesandoScan = true;
        $('#modal_codigo').val(skuAAsignar);

        let idEncontrado = null;
        let codigoSinCeros = skuAAsignar.replace(/^0+/, '');

        $('#producto_id option').each(function() {
            let valorOption = $(this).val();
            let textoOption = $(this).text().trim().toLowerCase();

            if (valorOption == skuAAsignar ||
                textoOption.includes(skuAAsignar.toLowerCase()) ||
                (codigoSinCeros !== "" && textoOption.includes(codigoSinCeros.toLowerCase()))) {
                idEncontrado = valorOption;
                return false;
            }
        });

        if (idEncontrado) {
            procesarSeleccionProducto(idEncontrado, null);
            return;
        }

        $.ajax({
            url: '/comprar/SCANdetalles/' + skuAAsignar,
            type: 'GET',
            success: function(response) {
                let itemData = null;
                if (Array.isArray(response) && response.length > 0) {
                    itemData = response[0];
                } else if (response && typeof response === 'object') {
                    itemData = response.producto || response.data || response;
                    if (Array.isArray(itemData) && itemData.length > 0) {
                        itemData = itemData[0];
                    }
                }

                if (itemData) {
                    idEncontrado = itemData.id || itemData.producto_id || (itemData.producto && itemData.producto.id);
                }

                if (idEncontrado && itemData) {
                    procesarSeleccionProducto(idEncontrado, itemData);
                } else {
                    abrirModalExpressProductoNuevo(skuAAsignar);
                }
            },
            error: function() {
                abrirModalExpressProductoNuevo(skuAAsignar);
            },
            complete: function() {
                estaProcesandoScan = false;
            }
        });
    }

    function procesarSeleccionProducto(id, itemData) {
        let idString = String(id).trim();
        let opcionExistente = $('#producto_id option[value="' + idString + '"]');
        let esPerecederoReal = 0;
        let nombreProdClean = "";

        $('#producto_id').off('change');

        if (opcionExistente.length > 0) {
            let rawPerecedero = opcionExistente.attr('data-perecedero') || 0;
            esPerecederoReal = parseInt(rawPerecedero) === 1 ? 1 : 0;
            nombreProdClean = opcionExistente.text().trim();
        } else if (itemData) {
            let rawPerecedero = itemData.perecedero !== undefined ? itemData.perecedero : 0;
            esPerecederoReal = (rawPerecedero == 1 || rawPerecedero === true || rawPerecedero === '1') ? 1 : 0;
            nombreProdClean = (itemData.producto_nombre || itemData.nombre || 'Producto').trim();
        }

        if (nombreProdClean) {
            nombreProdClean = nombreProdClean.replace(/(.+?)\1+/g, '$1').trim();
        }

        if (opcionExistente.length > 0) {
            opcionExistente.text(nombreProdClean);
        } else {
            let nuevaOpt = $('<option></option>')
                .val(idString)
                .text(nombreProdClean)
                .attr('data-perecedero', esPerecederoReal);
            $('#producto_id').append(nuevaOpt);
        }

        $('#producto_id').selectpicker('destroy');
        $('#producto_id').val(idString);
        $('#producto_id').selectpicker({
            liveSearch: true,
            size: 10,
            title: "Busque un producto aquí"
        });

        if (esPerecederoReal === 1) {
            $('#contenedor_fecha').removeClass('d-none').show();
            if ($('#fecha_vencimiento').length) {
                $('#fecha_vencimiento').prop('disabled', false).prop('required', true);
            }
        } else {
            $('#contenedor_fecha').addClass('d-none').hide();
            if ($('#fecha_vencimiento').length) {
                $('#fecha_vencimiento').val('').prop('disabled', true).prop('required', false);
            }
        }

        $('#modalProductoNuevo').modal('hide');
        $('#SKU').val('');
        $('.bootstrap-select .bs-searchbox input').val('').trigger('input');

        setTimeout(function() {
            if (typeof window.funcionChangeProductoOriginal === "function") {
                $('#producto_id').on('change', window.funcionChangeProductoOriginal);
            }
            $('#producto_id').trigger('change');
        }, 120);

        setTimeout(function() {
            if (esPerecederoReal === 1) {
                if ($('#fecha_vencimiento').length) {
                    $('#fecha_vencimiento').focus().select();
                }
            } else {
                let $cantidadInput = $('#cantidad');
                if ($cantidadInput.length) {
                    $cantidadInput.focus().select();
                }
            }
            estaProcesandoScan = false;
        }, 280);
    }

    function abrirModalExpressProductoNuevo(skuAAsignar) {
        $('#modal_codigo').val(skuAAsignar);
        $('#SKU').val('');
        $('#modalProductoNuevo').modal('show');
        if (typeof purgarDuplicadosVisuales === "function") purgarDuplicadosVisuales();

        setTimeout(function() {
            $('#modalProductoNuevo').css({ 'display': 'block', 'opacity': '1', 'z-index': '1060' });
            $('.modal-backdrop').css('z-index', '1040');
            $('#modal_nombre').focus();
        }, 150);
    }

    function detenerHardwareCamara() {
        if (streamCamara) {
            streamCamara.getTracks().forEach(track => track.stop());
            streamCamara = null;
        }
        $('#contenedor-camara-web').addClass('d-none');
    }

    function iniciarScanner(tipo = "barra") {
        if (escaneando) return;
        scanner = new Html5Qrcode("reader");
        escaneando = true;

        scanner.start(
            { facingMode: "environment" },
            {
                fps: 10,
                qrbox: tipo === "barra" ? { width: 250, height: 150 } : 250
            },
            (codigo) => {
                let codigoLimpio = codigo.trim();
                if (scanner) {
                    scanner.stop()
                    .then(() => {
                        escaneando = false;
                        scanner = null;
                        agregarProductoScanner(codigoLimpio);
                    })
                    .catch(() => {
                        escaneando = false;
                        agregarProductoScanner(codigoLimpio);
                    });
                }
            },
            () => {}
        );
    }

    function StopScanner() {
        if (!scanner || !escaneando) return;
        return scanner.stop()
        .then(() => {
            escaneando = false;
            scanner = null;
        })
        .catch(err => console.error("Error al detener:", err));
    }

    function purgarDuplicadosVisuales() {
        $('.select-modal-express, .combo-modal, .selectpicker').each(function() {
            let textosRegistrados = {};
            $(this).find('option').each(function() {
                let textoLimpio = $(this).text().trim().toLowerCase();
                let valorActual = $(this).val();
                if (textoLimpio !== "" && valorActual !== "") {
                    if (textosRegistrados[textoLimpio]) {
                        $(this).remove();
                    } else {
                        textosRegistrados[textoLimpio] = true;
                    }
                }
            });
        });
    }
    // =========================================================================
    // 5. INICIALIZACIÓN GENERAL (DOCUMENT READY)
    // =========================================================================
    $(document).ready(function() {

        $('#btn_agregar').click(function(e) {
            agregarProducto(e);
        });

        $('#btn_agregarCC').click(function() {
            agregarCuentaC();
        });

        $('#btnCancelarCompra').click(function() {
            cancelarCompra();
        });

        disableButtons();

        // Actualizar fórmula de impuesto si se edita manualmente en Folio Libre (F)
        // En modo Folio Manual (F), el usuario escribe el monto numérico del impuesto y nunca puede superar al total
        $('#impuesto').on('input change keyup', function() {
            let modoActual = $('input[name="TipoFolio"]:checked').val();
            if (modoActual === 'F') {
                let valorIngresado = parseFloat($(this).val());

                if (isNaN(valorIngresado) || valorIngresado < 0) {
                    IVA = 0;
                    if ($(this).val() !== '' && valorIngresado < 0) {
                        $(this).val(0);
                    }
                } else if (valorIngresado > total) {
                    IVA = total;
                    $(this).val(total.toFixed(2));
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500,
                        icon: 'warning',
                        title: 'El impuesto no puede ser mayor al total (Q. ' + total.toFixed(2) + ')'
                    });
                } else {
                    IVA = valorIngresado;
                }

                $('#IVA').html(IVA.toFixed(2));
                $('#inputTotal').val((total - IVA).toFixed(2));
                validarBalanceFolioLibre();
            }
        });


        // Sincronizar cambios manuales en montos contables (Modos M y F)
        $(document).on('input change', 'input[name="arraymonto[]"]', function() {
            let fila = $(this).closest('tr');
            let index = fila.index();
            let nuevoValor = parseFloat($(this).val()) || 0;

            if (index >= 0 && index < monto.length) {
                monto[index] = nuevoValor;
                validarBalanceFolioLibre();
            }
        });

        // Cargar detalles contables del comprobante (incluyendo ID real y Tipo Arqueo)
        $('#comprobante_id').on('change', function() {
            let checkedRadio = document.querySelector('input[name="TipoFolio"]:checked');
            let modoActual = checkedRadio ? checkedRadio.value : 'A';
            if (modoActual === 'F') return;

            var comprobanteId = $(this).val();
            if (comprobanteId) {
                $.ajax({
                    url: '/compras/detalles/' + comprobanteId,
                    type: 'GET',
                    success: function(response) {
                        var detalles = response.detalles;
                        var tableBody = $('#detalle_tbody');
                        tableBody.empty();

                        formulas      = [];
                        monto         = [];
                        cuenta        = [];
                        idcuenta      = [];
                        tipo          = [];
                        tipoArqueoArr = [];
                        formula       = '';

                        $.each(detalles, function(index, detalle) {
                            formulas[index]      = detalle.formula;
                            monto[index]         = detalle.valorminimo;
                            cuenta[index]        = detalle.cuenta_contable_nombre;
                            idcuenta[index]      = detalle.id;
                            tipo[index]          = detalle.Naturaleza;
                            tipoArqueoArr[index] = detalle.tipo_arqueo || 'NO_APLICA';
                            formula              = detalle.formuladoc;
                        });

                        if (formula && formula !== "") {
                            $('#impuesto').val(formula);
                        }

                        if (formulas.length > 0) {
                            if (modoActual === 'M') {
                                sumarArreglosInput(formulas, monto);
                            } else {
                                sumarArreglos(formulas, monto);
                            }
                        }

                        if (typeof llenarTablaventas === 'function') {
                            llenarTablaventas();
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("Error crítico al cargar los detalles del comprobante:", error);
                    }
                });
            }
        });

        // Envío AJAX del formulario de Compra + Validación de Folio
        $('#guardar').on('click', function(e) {
            e.preventDefault();

            let modoEnvio = $('input[name="TipoFolio"]:checked').val();

            // Validación de creación de Folio en modos Manual (M) y Folio Manual (F)
            if (modoEnvio === 'F' || modoEnvio === 'M') {
                if (idcuenta.length === 0) {
                    Swal.fire('Folio incompleto', 'Debe agregar al menos una cuenta contable al folio.', 'warning');
                    return false;
                }
                let sumaDebe = 0;
                let sumaHaber = 0;
                for (let i = 0; i < idcuenta.length; i++) {
                    if (tipo[i] === 'D') sumaDebe += Number(monto[i]);
                    if (tipo[i] === 'H') sumaHaber += Number(monto[i]);
                }
                if (round(sumaDebe) !== round(sumaHaber)) {
                    Swal.fire('Folio descuadrado', 'La suma del Debe (Q. ' + sumaDebe.toFixed(2) + ') y el Haber (Q. ' + sumaHaber.toFixed(2) + ') no coinciden.', 'error');
                    return false;
                }
                if (round(sumaHaber) !== round(total)) {
                    Swal.fire('Total no coincide', 'El cuadre del folio (Q. ' + sumaHaber.toFixed(2) + ') debe coincidir con el total del documento (Q. ' + total.toFixed(2) + ').', 'warning');
                    return false;
                }
            }

            // Si en modo Folio Manual dejaron vacío el número de comprobante, enviamos 0 para autogenerarlo en el controlador
            if ($('#numero_comprobante').val().trim() === '') {
                $('#numero_comprobante').val('0');
            }

            let formElement = document.getElementById('formCompra');
            let formData = new FormData(formElement);

            $.ajax({
                url: "{{ route('compras.store') }}",
                method: "POST",
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function() {
                    Swal.fire({
                        title: 'Guardando...',
                        text: 'Por favor espere',
                        allowOutsideClick: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                },
                success: function(res) {
                    Swal.fire('¡Éxito!', res.success || 'Compra y folio registrados con éxito.', 'success')
                        .then(() => location.href = "{{ route('compras.index') }}");
                },
                error: function(xhr) {
                    let mensaje = "Error al guardar";
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        let errores = xhr.responseJSON.errors;
                        mensaje = "Faltan campos obligatorios:<br><ul>";
                        $.each(errores, function(key, value) {
                            mensaje += "<li>" + value[0] + "</li>";
                        });
                        mensaje += "</ul>";
                    } else if (xhr.responseJSON && xhr.responseJSON.error) {
                        mensaje = xhr.responseJSON.error;
                    }
                    Swal.fire({ icon: 'error', title: 'Error de Validación', html: mensaje });
                }
            });
        });

        // Guardián anti-duplicados en dropdown de productos
        $(document).on('refreshed.bs.select loaded.bs.select render.bs.select', '#producto_id', function () {
            let dropdownMenu = $(this).closest('.bootstrap-select').find('ul.dropdown-menu.inner');
            if (dropdownMenu.length > 0) {
                let textosVistosVisuales = {};
                dropdownMenu.find('li').each(function() {
                    let elementoTexto = $(this).find('.text');
                    let textoCompleto = elementoTexto.text().trim();
                    if (textoCompleto !== "") {
                        let mitadLargo = textoCompleto.length / 2;
                        let primeraMitad = textoCompleto.substring(0, mitadLargo);
                        let segundaMitad = textoCompleto.substring(mitadLargo);
                        if (primeraMitad === segundaMitad) {
                            elementoTexto.text(primeraMitad);
                            textoCompleto = primeraMitad;
                        }
                        let textoLimpioMinusc = textoCompleto.toLowerCase();
                        if (textosVistosVisuales[textoLimpioMinusc]) {
                            $(this).remove();
                        } else {
                            textosVistosVisuales[textoLimpioMinusc] = true;
                        }
                    }
                });
            }
        });

        // Inicializar selectpickers principales
        $('#proveedore_id, #comprobante_id, #producto_id').selectpicker('destroy');

        $('#producto_id').selectpicker({
            liveSearch: true,
            size: 10,
            noneResultsText: 'No se encontró ningún producto con: {0}',
            liveSearchPlaceholder: 'Escriba para buscar el artículo...',
            selectOnTab: false
        });

        $('#proveedore_id, #comprobante_id').selectpicker({
            liveSearch: true,
            size: 10,
            noneResultsText: 'No se encontraron coincidencias: {0}'
        });

        $('.combo-modal, .select-modal-express').selectpicker({
            noneResultsText: 'No se encontró, presione enter para registrar: {0}'
        });

        $('#modal_marca_id, #modal_presentacione_id').selectpicker({
            noneResultsText: 'No se encontró, presione enter para registrar: {0}',
            multiple: false
        });

        $('#modal_categorias').selectpicker({
            noneResultsText: 'No se encontró, presione enter para registrar: {0}'
        });

        // Disparo inicial controlado del comprobante preseleccionado (una sola vez)
        setTimeout(function() {
            let selectComprobante = $('#comprobante_id');
            if (selectComprobante.val() && selectComprobante.val() !== "") {
                selectComprobante.trigger('change');
            }
        }, 200);

        // Eventos del Modal Express de Producto Nuevo
        $('#modalProductoNuevo').on('show.bs.modal', function () {
            let skuRespaldado = $('#modal_codigo').val();
            nuevaMarca = null; nuevaPresentacion = null; nuevasCategorias = [];
            $('.select-modal-express, .combo-modal, #modal_marca_id, #modal_presentacione_id, #modal_categorias').selectpicker('val', '');
            if ($('#formProductoExpress').length > 0) $('#formProductoExpress')[0].reset();
            $('#modal_codigo').val(skuRespaldado);
            $('.select-modal-express option, .combo-modal option, #modal_marca_id option, #modal_presentacione_id option, #modal_categorias option').each(function() {
                if (isNaN($(this).val()) && $(this).val() !== "") $(this).remove();
            });
            $('.select-modal-express, .combo-modal, #modal_marca_id, #modal_presentacione_id, #modal_categorias').selectpicker('val', '');
            detenerHardwareCamara();
            $('#vista-previa-img').addClass('d-none').attr('src', '');
            $('#texto-sin-foto').removeClass('d-none');
        });

        $('#modalProductoNuevo').on('hidden.bs.modal', function () {
            if ($('#formProductoExpress').length > 0) $('#formProductoExpress')[0].reset();
            $('#vista-previa-img').attr('src', '').addClass('d-none');
            $('#texto-sin-foto').removeClass('d-none');
            $('.select-modal-express, .combo-modal, #modal_marca_id, #modal_presentacione_id, #modal_categorias').each(function() {
                $(this).selectpicker('deselectAll');
                $(this).find('option').each(function() {
                    let valor = $(this).val();
                    if (isNaN(valor) && valor !== "") $(this).remove();
                    else $(this).prop('selected', false).removeAttr('selected');
                });
            });
            $(this).find('.bs-searchbox input').val('');
            $('.select-modal-express, .combo-modal, #modal_marca_id, #modal_presentacione_id, #modal_categorias').selectpicker('refresh');
        });

        $(document).on('click', '#modalProductoNuevo [data-dismiss="modal"]', function() {
            $('#modalProductoNuevo').modal('hide');
            $('#modalProductoNuevo').css({ 'display': 'none', 'opacity': '0' });
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open').css('overflow', 'auto');
            purgarDuplicadosVisuales();
        });

        // Visibilidad de fecha de vencimiento al cambiar producto manualmente
        $('#producto_id').on('change', function() {
            let idProducto = $(this).val();
            if (!idProducto || idProducto === "") return;

            let $opcionSeleccionada = $(this).find('option[value="' + idProducto + '"]');
            if ($opcionSeleccionada.length === 0) $opcionSeleccionada = $(this).find('option:selected');

            let rawPerecedero = $opcionSeleccionada.attr('data-perecedero') || $opcionSeleccionada.data('perecedero') || 0;
            let esPerecedero = (rawPerecedero == 1 || rawPerecedero === true || rawPerecedero === '1') ? 1 : 0;

            if (esPerecedero === 1) {
                $('#contenedor_fecha').removeClass('d-none').show();
                if ($('#fecha_vencimiento').length) {
                    $('#fecha_vencimiento').prop('disabled', false).prop('required', true);
                    setTimeout(() => $('#fecha_vencimiento').focus(), 100);
                }
            } else {
                $('#contenedor_fecha').addClass('d-none').hide();
                if ($('#fecha_vencimiento').length) {
                    $('#fecha_vencimiento').val('').prop('disabled', true).prop('required', false);
                }
            }
        });

        // Creación en caliente con Enter dentro del modal express (Marca / Presentación / Categorías)
        $(document).on('keydown', '#modalProductoNuevo .bootstrap-select .bs-searchbox input', function(e) {
            let textoBusqueda = $(this).val().trim();
            let selectpickerContenedor = $(this).closest('.bootstrap-select');
            let selectOriginal = selectpickerContenedor.find('select');
            let selectId = selectOriginal.attr('id');

            if (e.keyCode === 13 || e.which === 13) {
                if (textoBusqueda !== "") {
                    e.preventDefault();
                    let existeOpcion = false;
                    selectOriginal.find('option').each(function() {
                        if ($(this).text().trim().toLowerCase() === textoBusqueda.toLowerCase()) {
                            existeOpcion = true;
                            textoBusqueda = $(this).val();
                        }
                    });
                    if (!existeOpcion) {
                        selectOriginal.append(`<option value="${textoBusqueda}">${textoBusqueda}</option>`);
                    }
                    if (selectId === 'modal_marca_id' || selectId === 'modal_presentacione_id') {
                        selectOriginal.val(textoBusqueda);
                    } else {
                        let valoresActuales = selectOriginal.val() || [];
                        if (!valoresActuales.includes(textoBusqueda)) valoresActuales.push(textoBusqueda);
                        selectOriginal.val(valoresActuales);
                    }
                    selectOriginal.selectpicker('refresh').trigger('change').selectpicker('toggle');
                }
                return false;
            }
        });

        // Guardar producto express por AJAX
        $(document).on('submit', '#formProductoExpress', function(e) {
            e.preventDefault();
            let botonGuardar = $(this).find('button[type="submit"]');
            botonGuardar.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando...');

            var formData = new FormData(this);
            formData.append('_token', '{{ csrf_token() }}');

            let valorMarca = $('#modal_marca_id').val();
            if (valorMarca) {
                if (isNaN(valorMarca)) formData.append('nueva_marca_texto', valorMarca.trim());
                else formData.append('modal_marca_id', valorMarca);
            }

            let valorPresentacion = $('#modal_presentacione_id').val();
            if (valorPresentacion) {
                if (isNaN(valorPresentacion)) formData.append('nueva_presentacion_texto', valorPresentacion.trim());
                else formData.append('modal_presentacione_id', valorPresentacion);
            }

            let valoresCategorias = $('#modal_categorias').val() || [];
            valoresCategorias.forEach(function(cat) {
                if (isNaN(cat)) formData.append('nuevas_categorias_texto[]', cat.trim());
                else formData.append('categorias[]', cat);
            });

            let srcPrevia = $('#vista-previa-img').attr('src');
            if (srcPrevia && srcPrevia.startsWith('data:image')) {
                formData.append('imagen_base64', srcPrevia);
            }

            $.ajax({
                url: "{{ route('productos.storeExpress') }}",
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    $('#modalProductoNuevo').modal('hide');
                    botonGuardar.prop('disabled', false).text('Guardar e Inyectar a Compra');
                    Swal.fire('¡Éxito!', 'Producto registrado correctamente.', 'success');

                    let esPerecedero = (response.producto.perecedero == 1 || response.producto.perecedero === true) ? 1 : 0;
                    let $nuevaOpcion = $('<option></option>')
                        .val(response.producto.id)
                        .text(response.producto.nombre.trim())
                        .attr('data-perecedero', esPerecedero)
                        .data('perecedero', esPerecedero);

                    $('#producto_id').append($nuevaOpcion).val(response.producto.id).selectpicker('refresh').trigger('change');
                    setTimeout(() => $('#cantidad').focus().select(), 300);
                },
                error: function(xhr) {
                    botonGuardar.prop('disabled', false).text('Guardar e Inyectar a Compra');
                    let errorMsg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : "No se pudo completar el registro express.";
                    Swal.fire('Error', errorMsg, 'error');
                }
            });
        });

        // Multimedia / Webcam del modal express
        $('#modal_img_path').on('change', function(e) {
            detenerHardwareCamara();
            let archivo = e.target.files[0];
            if (archivo) {
                let lector = new FileReader();
                lector.onload = function(event) {
                    $('#texto-sin-foto').addClass('d-none');
                    $('#vista-previa-img').attr('src', event.target.result).removeClass('d-none');
                };
                lector.readAsDataURL(archivo);
            }
        });

        $('#btn-activar-camara').on('click', function() {
            if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
                .then(function(stream) {
                    streamCamara = stream;
                    document.getElementById('video-camara').srcObject = stream;
                    $('#contenedor-camara-web').removeClass('d-none');
                })
                .catch(() => alert("No se pudo iniciar la cámara web. Elija una foto manualmente."));
            }
        });

        $('#btn-capturar-foto').on('click', function() {
            let video = document.getElementById('video-camara');
            let canvas = document.getElementById('canvas-foto');
            if (video.videoWidth > 0) {
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                $('#texto-sin-foto').addClass('d-none');
                $('#vista-previa-img').attr('src', canvas.toDataURL('image/jpeg', 0.9)).removeClass('d-none');
                detenerHardwareCamara();
            }
        });

    }); // Cierre de $(document).ready

    // =========================================================================
    // 6. LÓGICA MATEMÁTICA, TABLA CONTABLE Y TIPOS DE FOLIO (A / M / F)
    // =========================================================================
    function disableButtons() {
        if (total == 0) {
            $('#guardar').hide();
            $('#cancelar').hide();
        } else {
            $('#guardar').show();
            $('#cancelar').show();
        }
    }

    function CalcularFormula(formulalocal, montoA) {
        try {
            if (!formulalocal) return 0;
            let expr = String(formulalocal)
                .replace(/(\d+(\.\d+)?)%/g, '($1/100)')
                .replace(/A/g, `(${montoA})`);
            let res = math.evaluate(expr);
            if (typeof res === 'object' && res.hasOwnProperty('value')) {
                res = res.value;
            }
            let numFinal = parseFloat(res) || 0;
            return parseFloat(numFinal.toFixed(2));
        } catch (error) {
            console.error("Error al calcular fórmula: " + formulalocal, error);
            return 0;
        }
    }

    function sumarArreglos(arr1, arr2) {
        let resultados = [];
        var tableBody = $('#detalle_tbody');
        tableBody.empty();

        for (let i = 0; i < arr1.length; i++) {
            if (arr1[i] && arr1[i] !== "") {
                arr2[i] = CalcularFormula(arr1[i], total);
            } else {
                arr2[i] = parseFloat(monto[i]) || 0;
            }
            resultados.push(arr2[i]);
        }

        $.each(arr1, function(index) {
            let idReal      = idcuenta[index] || (index + 1);
            let arqueoVal   = tipoArqueoArr[index] || 'NO_APLICA';
            let arqueoTexto = (arqueoVal === 'NO_APLICA') ? 'No aplica' : arqueoVal;
            let badgeClase  = (arqueoVal === 'NO_APLICA') ? 'bg-secondary' : 'bg-success';

            var row = '<tr id="filaCC' + index + '">' +
                '<td></td>' +
                '<td>' +
                    '<input name="idcuenta[]" type="hidden" value="' + idReal + '">' +
                    '<input name="arrayidcuenta[]" type="hidden" value="' + idReal + '">' +
                    '<input name="cuentacontable_id[]" type="hidden" value="' + idReal + '">' +
                    '<input name="fkCuenetaContable[]" type="hidden" value="' + idReal + '">' +
                '</td>' +
                '<td>' + (cuenta[index] || 'Cuenta Contable') + '</td>' +
                '<td class="small-text">' + (formulas[index] || 'N/A') + '</td>' +
                '<td><input name="arraymonto[]" type="number" step="0.01" class="form-control form-control-sm" value="' + resultados[index] + '" readonly></td>' +
                '<td><input name="arraytipomovimiento[]" type="text" class="form-control form-control-sm" value="' + tipo[index] + '" readonly></td>' +
                '<td>' +
                    '<input name="arraytipo_arqueo[]" type="hidden" value="' + arqueoVal + '">' +
                    '<span class="badge ' + badgeClase + '">' + arqueoTexto + '</span>' +
                '</td>' +
                '<td><button class="btn btn-danger btn-sm" type="button" onClick="eliminarCC(' + index + ')"><i class="fa-solid fa-trash"></i></button></td>' +
                '</tr>';

            tableBody.append(row);
            monto[index] = resultados[index];
        });

        return resultados;
    }

    function sumarArreglosInput(arr1, arr2) {
        let resultados = [];
        var tableBody = $('#detalle_tbody');
        tableBody.empty();

        for (let i = 0; i < arr1.length; i++) {
            if (arr1[i] && arr1[i] !== "") {
                arr2[i] = CalcularFormula(arr1[i], total);
            } else {
                arr2[i] = parseFloat(monto[i]) || 0;
            }
            resultados.push(arr2[i]);
        }

        $.each(arr1, function(index) {
            let idReal      = idcuenta[index] || (index + 1);
            let arqueoVal   = tipoArqueoArr[index] || 'NO_APLICA';
            let arqueoTexto = (arqueoVal === 'NO_APLICA') ? 'No aplica' : arqueoVal;
            let badgeClase  = (arqueoVal === 'NO_APLICA') ? 'bg-secondary' : 'bg-success';

            var row = '<tr id="filaCC' + index + '">' +
                '<td></td>' +
                '<td>' +
                    '<input name="idcuenta[]" type="hidden" value="' + idReal + '">' +
                    '<input name="arrayidcuenta[]" type="hidden" value="' + idReal + '">' +
                    '<input name="cuentacontable_id[]" type="hidden" value="' + idReal + '">' +
                    '<input name="fkCuenetaContable[]" type="hidden" value="' + idReal + '">' +
                '</td>' +
                '<td>' + (cuenta[index] || 'Cuenta Contable') + '</td>' +
                '<td class="small-text">' + (formulas[index] || 'N/A') + '</td>' +
                '<td><input name="arraymonto[]" type="number" step="0.01" class="form-control form-control-sm" value="' + resultados[index] + '"></td>' +
                '<td><input name="arraytipomovimiento[]" type="text" class="form-control form-control-sm" value="' + tipo[index] + '" readonly></td>' +
                '<td>' +
                    '<input name="arraytipo_arqueo[]" type="hidden" value="' + arqueoVal + '">' +
                    '<span class="badge ' + badgeClase + '">' + arqueoTexto + '</span>' +
                '</td>' +
                '<td><button class="btn btn-danger btn-sm" type="button" onClick="eliminarCC(' + index + ')"><i class="fa-solid fa-trash"></i></button></td>' +
                '</tr>';

            tableBody.append(row);
            monto[index] = resultados[index];
        });

        validarBalanceFolioLibre();
        return resultados;
    }

    // Cambio entre Automático (A), Manual (M) y Folio Manual (F)
    $(document).on('change', 'input[name="TipoFolio"]', function() {
        let tipoFolioSeleccionado = $(this).val();

        $('#detalle_tbody').empty();
        $('#contenedor-dinamico').empty();

        formulas      = [];
        monto         = [];
        cuenta        = [];
        idcuenta      = [];
        tipo          = [];
        tipoArqueoArr = [];
        contcc        = 0;

        var comprobanteId = document.getElementById('comprobante_id').value;

        if (tipoFolioSeleccionado === "A") {
            $('#impuesto, #MontoFolio, #numero_comprobante').prop('readonly', true);
            if (comprobanteId) {
                $('#comprobante_id').trigger('change');
            }
        } else if (tipoFolioSeleccionado === "M") {
            $('#impuesto').prop('readonly', true);
            $('#MontoFolio, #numero_comprobante').prop('readonly', false);
            if (total > 0) $('#MontoFolio').val(total.toFixed(2));
            if (comprobanteId) {
                $('#comprobante_id').trigger('change');
            }
        } else if (tipoFolioSeleccionado === "F") {
            $('#MontoFolio, #numero_comprobante').prop('readonly', false);
            $('#impuesto').prop('readonly', false).attr('type', 'number').attr('step', '0.01').val('0');
            
            IVA = 0;
            formula = '';
            $('#IVA').html('0');
            $('#inputTotal').val(total.toFixed(2));
            if (total > 0) $('#MontoFolio').val(total.toFixed(2));

            let msgContenedor = document.getElementById("msj");
            if (msgContenedor) msgContenedor.textContent = "";

            if (contenedor) {
                const nuevoDiv = crearNuevoDiv();
                contenedor.appendChild(nuevoDiv);

                $(nuevoDiv).find('.selectpicker').selectpicker('destroy').selectpicker({
                    noneResultsText: 'No se encontró, presione enter para registrar: {0}'
                }).selectpicker('val', '');
            }
        }

    });

    function crearNuevoDiv() {
        const nuevoDiv = document.createElement('div');
        nuevoDiv.className = 'card p-3 mb-3 bg-light boundary-cc-block';

        let filaContenedora = $('<div class="row"></div>');

        let bloqueCuenta = $('<div class="col-12 mb-2"></div>');
        let selectCuenta = $('<select name="cuentacontable_id" class="form-control selectpicker clase_dinamica_cuenta" data-live-search="true" data-size="5" title="Busque una Cuenta Contable aquí"></select>');

        const cuentasDisponibles = @json($cuentasContables);
        cuentasDisponibles.forEach(function(item) {
            let opt = $('<option></option>')
                .val(item.id)
                .text((item.formula ? item.formula + ' - ' : '') + (item.nombre || ''));
            selectCuenta.append(opt);
        });
        bloqueCuenta.append(selectCuenta);

        let bloqueNaturaleza = $('<div class="col-12 mb-2"></div>');
        let selectNaturaleza = $('<select name="Naturaleza" class="form-control selectpicker clase_dinamica_naturaleza" title="Elija Naturaleza de la cuenta"><option value="D">Debe</option><option value="H">Haber</option></select>');
        bloqueNaturaleza.append(selectNaturaleza);

        let bloqueMonto = $('<div class="col-md-4 mb-2"><label class="form-label">Valor Mínimo:</label><input type="number" name="valorminimo" class="form-control clase_dinamica_monto" step="0.01" value="0"></div>');

        let bloqueTipoArqueo = $(
            '<div class="col-md-8 mb-2">' +
                '<label class="form-label fw-bold">Tipo Arqueo (Repercusión en Caja):</label>' +
                '<select name="tipo_arqueo" class="form-select clase_dinamica_arqueo">' +
                    '<option value="NO_APLICA" selected>No aplica (Inventario, IVA, Gastos)</option>' +
                    '<option value="CE">CE - Efectivo Físico (Caja General / Chica)</option>' +
                    '<option value="OG">OG - Otros Gastos / Salidas de Caja</option>' +
                    '<option value="VO">VO - Otros Medios (POS / Bancos)</option>' +
                    '<option value="CC">CC - Ventas al Crédito (Clientes)</option>' +
                    '<option value="CH">CH - Cheques</option>' +
                    '<option value="VA">VA - Vales / Retenciones</option>' +
                    '<option value="D">D - Descuentos / Diferencias</option>' +
                '</select>' +
            '</div>'
        );

        let bloqueBoton = $('<div class="col-12 text-end"><button onclick="ejecutarAdicionDinamicaCC(this)" class="btn btn-primary" type="button">Agregar</button></div>');

        filaContenedora
            .append(bloqueCuenta)
            .append(bloqueNaturaleza)
            .append(bloqueMonto)
            .append(bloqueTipoArqueo)
            .append(bloqueBoton);

        $(nuevoDiv).append(filaContenedora);
        return nuevoDiv;
    }

    // =========================================================================
    // 7. GESTIÓN DE PRODUCTOS SELECCIONADOS (AGREGAR / ELIMINAR)
    // =========================================================================
    function agregarProducto(e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        let selectNativo = document.getElementById('producto_id');
        let idProducto = selectNativo ? selectNativo.value : '';
        if (!idProducto || idProducto === "" || idProducto === "undefined") {
            idProducto = $('#producto_id').find('option:selected').val() || '';
        }

        let optionSeleccionada = $('#producto_id option[value="' + idProducto + '"]').length > 0
            ? $('#producto_id option[value="' + idProducto + '"]')
            : $('#producto_id').find('option:selected');

        let nameProducto = optionSeleccionada.text() ? optionSeleccionada.text().trim() : '';

        let cantNum   = parseInt($('#cantidad').val(), 10);
        let compraNum = parseFloat($('#precio_compra').val());
        let ventaNum  = parseFloat($('#precio_venta').val());

        let rawPerecedero = optionSeleccionada.attr('data-perecedero') || optionSeleccionada.data('perecedero') || 0;
        let esPerecedero  = (rawPerecedero == 1 || rawPerecedero === true || rawPerecedero === '1') ? 1 : 0;
        let fechaVencimiento = $('#fecha_vencimiento').val() || '';

        let modoActual = $('input[name="TipoFolio"]:checked').val() || 'A';
        var comprobante = document.getElementById('comprobante_id').value;

        if (comprobante === "" && modoActual !== 'F') {
            alert("Por favor, seleccione un comprobante primero.");
            return false;
        }
        if (!formula && modoActual === 'F') {
            formula = $('#impuesto').val() || 'A*0';
        }
        if (!formula) {
            alert("Error: No se ha cargado la fórmula contable del comprobante.");
            return false;
        }

        if (!idProducto || idProducto === "undefined") {
            alert("Por favor, seleccione un producto válido del catálogo.");
            return false;
        }
        if (isNaN(cantNum) || isNaN(compraNum) || isNaN(ventaNum) || cantNum <= 0 || compraNum <= 0 || ventaNum <= 0) {
            alert("Valores incorrectos. La cantidad debe ser un número entero y los precios mayores a cero.");
            return false;
        }
        if (ventaNum <= compraNum) {
            alert("El precio de venta debe ser mayor al precio de compra.");
            return false;
        }
        if (esPerecedero === 1 && (!fechaVencimiento || fechaVencimiento === "")) {
            alert("Este producto es perecedero. Por favor, asigne una fecha de vencimiento válida.");
            return false;
        }

        try {
            let indexActual = producto.length;

            subtotal[indexActual] = parseFloat((cantNum * compraNum).toFixed(2));
            sumas = parseFloat((sumas + subtotal[indexActual]).toFixed(2));
            totalMASIVA = sumas;
            total = totalMASIVA;

            IVA = CalcularFormula(formula, total);
            subiva[indexActual] = CalcularFormula(formula, subtotal[indexActual]);

            producto[indexActual]     = idProducto;
            Cantidad[indexActual]     = cantNum;
            preciocompra[indexActual] = compraNum;
            precioventa[indexActual]  = ventaNum;
            nombre[indexActual]       = nameProducto !== "" ? nameProducto : "Producto ID " + idProducto;

            if (!window.arrayFechasGlobal) window.arrayFechasGlobal = [];
            window.arrayFechasGlobal[indexActual] = (esPerecedero === 1) ? fechaVencimiento : 'N/A';

            cantidadarticulos += cantNum;

            llenarTablaventas();
            limpiarCampos();
            disableButtons();

            $('#sumas').html(cantidadarticulos);
            $('#IVA').html(IVA);
            $('#total').html(total);
            if (modoActual !== 'F') {
                $('#impuesto').val(IVA);
            } else {
                $('#MontoFolio').val(total.toFixed(2));
            }
            if (modoActual === 'M') {
                $('#MontoFolio').val(total.toFixed(2));
            }
            $('#inputTotal').val(total - IVA);

            if (modoActual === 'M') {
                sumarArreglosInput(formulas, monto);
            } else if (modoActual === 'A') {
                sumarArreglos(formulas, monto);
            } else {
                validarBalanceFolioLibre();
            }

            return false;
        } catch (error) {
            console.error("Error crítico en el cálculo matemático interno:", error);
            return false;
        }
    }

    function eliminarProducto(indice) {
        sumas -= round(subtotal[indice]);
        total = round(sumas);
        IVA = CalcularFormula(formula, total);
        cantidadarticulos -= parseInt(Cantidad[indice], 10);

        $('#sumas').html(cantidadarticulos);
        $('#IVA').html(IVA);
        $('#total').html(total);
        $('#inputTotal').val(total - IVA);

        let modoActual = $('input[name="TipoFolio"]:checked').val() || 'A';
        if (modoActual !== 'F') {
            $('#impuesto').val(IVA);
        } else {
            $('#MontoFolio').val(total.toFixed(2));
        }
        if (modoActual === 'M') {
            $('#MontoFolio').val(total.toFixed(2));
        }

                if (modoActual === 'F') {
            let impActual = parseFloat($('#impuesto').val()) || 0;
            if (impActual > total) {
                impActual = total;
                $('#impuesto').val(total.toFixed(2));
            }
            IVA = impActual;
            $('#MontoFolio').val(total.toFixed(2));
        } else {
            IVA = CalcularFormula(formula, total);
            $('#impuesto').val(IVA);
        }


        $('#fila' + indice).remove();

        producto.splice(indice, 1);
        nombre.splice(indice, 1);
        Cantidad.splice(indice, 1);
        preciocompra.splice(indice, 1);
        subiva.splice(indice, 1);
        precioventa.splice(indice, 1);
        subtotal.splice(indice, 1);
        if (window.arrayFechasGlobal) window.arrayFechasGlobal.splice(indice, 1);

        if (modoActual === 'M') sumarArreglosInput(formulas, monto);
        else if (modoActual === 'A') sumarArreglos(formulas, monto);
        else validarBalanceFolioLibre();

        disableButtons();
    }

    function llenarTablaventas() {
        var tableBodyDetalle = $('#tabla_detalle_tbody');
        tableBodyDetalle.empty();

        $.each(producto, function(index) {
            let precioVentaActual = subtotal[index] || 0;
            let resultadoIva = CalcularFormula(formula, precioVentaActual);
            subiva[index] = resultadoIva;

            var fila = '<tr id="fila' + index + '">' +
                '<th>' + (index + 1) + '</th>' +
                '<td><input type="hidden" name="arrayidproducto[]" value="' + producto[index] + '">' + nombre[index] + '</td>' +
                '<td><input type="hidden" name="arraycantidad[]" value="' + Cantidad[index] + '">' + Cantidad[index] + '</td>' +
                '<td><input type="hidden" name="arraypreciocompra[]" value="' + (preciocompra[index] || 0) + '">' + (preciocompra[index] || 0) + '</td>' +
                '<td><input type="hidden" name="arrayfecha_vencimiento[]" value="' + (window.arrayFechasGlobal ? window.arrayFechasGlobal[index] : 'N/A') + '">' + (window.arrayFechasGlobal ? window.arrayFechasGlobal[index] : 'N/A') + '</td>' +
                '<td><input type="hidden" name="arraysubiva[]" value="' + subiva[index] + '">' + subiva[index] + '</td>' +
                '<td><input type="hidden" name="arrayprecioventa[]" value="' + (precioventa[index] || 0) + '">' + (precioventa[index] || 0) + '</td>' +
                '<td>' + subtotal[index] + '</td>' +
                '<td><button class="btn btn-danger btn-sm" type="button" onClick="eliminarProducto(' + index + ')"><i class="fa-solid fa-trash"></i></button></td>' +
                '</tr>';

            tableBodyDetalle.append(fila);
        });
    }

    function cancelarCompra() {
        $('#tabla_detalle tbody').empty();
        $('#detalle_tbody').empty();
        cont = 0; subtotal = []; subiva = []; sumas = 0; IVA = 0; total = 0; totalMASIVA = 0; cantidadarticulos = 0;
        producto = []; nombre = []; Cantidad = []; preciocompra = []; precioventa = [];
        idcuenta = []; cuenta = []; monto = []; tipo = []; tipoArqueoArr = [];
        $('#sumas').html('0');
        $('#total').html('0');
        $('#impuesto').val('0');
        $('#MontoFolio').val('0');
        $('#inputTotal').val(0);
        limpiarCampos();
        disableButtons();
    }

    function limpiarCampos() {
        $('#producto_id').val('').selectpicker('deselectAll');
        $('#producto_id').selectpicker('render');
        $('#cantidad').val('');
        $('#precio_compra').val('');
        $('#precio_venta').val('');
        $('#fecha_vencimiento').val('');
    }

    function round(num, decimales = 2) {
        var signo = (num >= 0 ? 1 : -1);
        num = Math.abs(num);
        let factor = Math.pow(10, decimales);
        return signo * (Math.round(num * factor) / factor);
    }

    // =========================================================================
    // 8. GESTIÓN DE CUENTAS MANUALES EN FOLIO LIBRE (F)
    // =========================================================================
    function ejecutarAdicionDinamicaCC(boton) {
        let $bloquePadre = $(boton).closest('.boundary-cc-block');
        if ($bloquePadre.length === 0) return false;

        let selectCuentaNat = $bloquePadre.find('select[name="cuentacontable_id"]');
        let idDocumento = selectCuentaNat.val() || selectCuentaNat.find('option:selected').val() || '';

        let selectNaturalezaNat = $bloquePadre.find('select[name="Naturaleza"]');
        let Naturaleza = selectNaturalezaNat.val() || selectNaturalezaNat.find('option:selected').val() || '';

        let selectArqueoNat = $bloquePadre.find('select[name="tipo_arqueo"]');
        let TipoArqueo = selectArqueoNat.val() || 'NO_APLICA';

        let inputMontoNat = $bloquePadre.find('input[name="valorminimo"]');
        let Monto = parseFloat(inputMontoNat.val()) || 0;

        let NombreDocumento = selectCuentaNat.find('option:selected').text() || '';

        if (!idDocumento || idDocumento === "undefined" || !Naturaleza || Naturaleza === "undefined" || Monto <= 0) {
            alert("Por favor, complete todos los campos de la cuenta contable de forma válida (Seleccione Cuenta, Naturaleza y asigne un Monto mayor a cero).");
            return false;
        }

        let indexCC = idcuenta.length;
        idcuenta[indexCC]      = idDocumento;
        cuenta[indexCC]        = NombreDocumento.trim();
        monto[indexCC]         = Monto;
        tipo[indexCC]          = Naturaleza;
        tipoArqueoArr[indexCC] = TipoArqueo;

        validarBalanceFolioLibre();
        construirsumarCC(idcuenta);

        inputMontoNat.val(0);
        selectCuentaNat.selectpicker('val', '');
        selectNaturalezaNat.selectpicker('val', '');
        selectArqueoNat.val('NO_APLICA');
    }

    function validarBalanceFolioLibre() {
        let debeacum = 0;
        let haberacumb = 0;
        for (let i = 0; i < idcuenta.length; i++) {
            if (tipo[i] === "D") debeacum += Number(monto[i]);
            if (tipo[i] === "H") haberacumb += Number(monto[i]);
        }

        let msgContenedor = document.getElementById("msj");
        if (!msgContenedor) return;

        if (round(haberacumb) !== round(debeacum)) {
            msgContenedor.textContent = "⚠️ Los montos Debe y Haber sumados deben de coincidir.";
            msgContenedor.style.color = "red";
        } else if (round(haberacumb) !== round(total)) {
            msgContenedor.textContent = "⚠️ Los montos Debe y Haber sumados deben de coincidir con el Total del documento (Q. " + total.toFixed(2) + ").";
            msgContenedor.style.color = "red";
        } else {
            msgContenedor.textContent = "✅ Folio cuadrado correctamente.";
            msgContenedor.style.color = "green";
        }
    }

    function eliminarCC(indice) {
        $('#filaCC' + indice).remove();
        idcuenta.splice(indice, 1);
        cuenta.splice(indice, 1);
        monto.splice(indice, 1);
        tipo.splice(indice, 1);
        tipoArqueoArr.splice(indice, 1);
        construirsumarCC(idcuenta);
        validarBalanceFolioLibre();
    }

    function construirsumarCC(arr1) {
        var tableBody = $('#detalle_tbody');
        tableBody.empty();

        $.each(arr1, function(index) {
            let arqueoVal   = tipoArqueoArr[index] || 'NO_APLICA';
            let arqueoTexto = (arqueoVal === 'NO_APLICA') ? 'No aplica' : arqueoVal;
            let badgeClase  = (arqueoVal === 'NO_APLICA') ? 'bg-secondary' : 'bg-success';

            var row = '<tr id="filaCC' + index + '">' +
                '<td></td>' +
                '<td>' +
                    '<input name="idcuenta[]" type="hidden" value="' + idcuenta[index] + '">' +
                    '<input name="arrayidcuenta[]" type="hidden" value="' + idcuenta[index] + '">' +
                    '<input name="cuentacontable_id[]" type="hidden" value="' + idcuenta[index] + '">' +
                '</td>' +
                '<td>' + cuenta[index] + '</td>' +
                '<td class="small-text">N/A</td>' +
                '<td><input name="arraymonto[]" type="number" step="0.01" class="form-control form-control-sm" value="' + monto[index] + '"></td>' +
                '<td><input name="arraytipomovimiento[]" type="text" class="form-control form-control-sm" value="' + tipo[index] + '" readonly></td>' +
                '<td>' +
                    '<input name="arraytipo_arqueo[]" type="hidden" value="' + arqueoVal + '">' +
                    '<span class="badge ' + badgeClase + '">' + arqueoTexto + '</span>' +
                '</td>' +
                '<td><button class="btn btn-danger btn-sm" type="button" onClick="eliminarCC(' + index + ')"><i class="fa-solid fa-trash"></i></button></td>' +
                '</tr>';

            tableBody.append(row);
        });
    }

    // =========================================================================
    // 9. GENERACIÓN DE CÓDIGO EAN-13 Y CREACIÓN RÁPIDA DE PROVEEDORES
    // =========================================================================
    $('#btn-generar-codigo').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();

        $.ajax({
            url: '/ajax-interno/generar-codigo-barras-unico',
            type: 'GET',
            success: function(response) {
                var datos = (typeof response === 'object') ? response : JSON.parse(response.trim());
                if (datos && datos.codigo) {
                    $('#modal_codigo').val(datos.codigo);
                }
            },
            error: function(xhr) {
                console.error("Error al generar el código:", xhr.responseText);
            }
        });
    });

    let peticionProveedorActiva = null;

    function esBuscadorProveedor(inputEl) {
        if (!inputEl || !inputEl.closest('.bs-searchbox')) return false;
        let wrapper = inputEl.closest('.bootstrap-select');
        if (wrapper && wrapper.querySelector('select#proveedore_id')) return true;

        let ariaControls = inputEl.getAttribute('aria-controls');
        if (ariaControls) {
            let btnProv = document.querySelector('button[data-id="proveedore_id"]');
            if (btnProv && btnProv.getAttribute('aria-owns') === ariaControls) {
                return true;
            }
        }
        return false;
    }

    function reconstruirComboProveedor(listaProveedores, valorSeleccionado = null) {
        let $select = $('#proveedore_id');
        let mapaProveedores = new Map();

        $select.find('option').each(function() {
            let v = $(this).val();
            if (v && v !== '') {
                mapaProveedores.set(String(v), $(this).text().trim());
            }
        });

        if (listaProveedores && listaProveedores.length > 0) {
            listaProveedores.forEach(function(prov) {
                let idStr = String(prov.id);
                let doc = (prov.persona && prov.persona.numero_documento) ? prov.persona.numero_documento : '';
                let nombre = (prov.persona && prov.persona.razon_social) ? prov.persona.razon_social : 'Sin Razón Social';
                let texto = doc ? (doc + ' - ' + nombre) : nombre;
                mapaProveedores.set(idStr, texto);
            });
        }

        $select.selectpicker('destroy');
        $select.empty();

        mapaProveedores.forEach(function(texto, idStr) {
            $select.append('<option value="' + idStr + '">' + texto + '</option>');
        });

        $select.selectpicker();

        if (valorSeleccionado !== null) {
            $select.selectpicker('val', String(valorSeleccionado));
        }
    }

    document.addEventListener('keydown', function(event) {
        if (event.key !== 'Enter' && event.keyCode !== 13) return;
        if (!esBuscadorProveedor(event.target)) return;

        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        let searchTerm = event.target.value.trim();
        if (searchTerm === '') return;

        if (peticionProveedorActiva) peticionProveedorActiva.abort();

        peticionProveedorActiva = $.ajax({
            url: "{{ route('proveedores.obtener') }}",
            method: 'GET',
            data: { search: searchTerm },
            success: function(response) {
                if (response && response.length === 1) {
                    let p = response[0];
                    reconstruirComboProveedor([p], p.id);
                } else if (response && response.length > 1) {
                    reconstruirComboProveedor(response);
                    $('#proveedore_id').selectpicker('toggle');
                } else {
                    let btnProv = document.querySelector('button[data-id="proveedore_id"]');
                    if (btnProv && btnProv.classList.contains('show')) {
                        btnProv.click();
                    }

                    let pareceNit = /^[0-9kK\-]+$/.test(searchTerm);
                    $('#prov_numero_documento').val(pareceNit ? searchTerm : '');
                    $('#prov_razon_social').val(pareceNit ? '' : searchTerm);
                    $('#prov_direccion').val('Ciudad');
                    $('#prov_telefono').val('');

                    let modalEl = document.getElementById('modalNuevoProveedor');
                    if (modalEl) {
                        let modalProv = bootstrap.Modal.getOrCreateInstance(modalEl);
                        modalProv.show();
                        setTimeout(() => {
                            if (pareceNit) $('#prov_razon_social').trigger('focus');
                            else $('#prov_numero_documento').trigger('focus');
                        }, 350);
                    }
                }
            }
        });
    }, true);

    $(document).on('click', '#btnGuardarNuevoProveedor', function() {
        let numDoc = $('#prov_numero_documento').val().trim();
        let razonSocial = $('#prov_razon_social').val().trim();

        if (!numDoc || !razonSocial) {
            Swal.fire('Campos requeridos', 'Ingrese el NIT/CUI y el Nombre o Razón Social.', 'warning');
            return;
        }

        let $btn = $(this);
        $btn.prop('disabled', true).text('Guardando...');

        $.ajax({
            url: "{{ route('proveedores.storeRapido') }}",
            method: 'POST',
            data: {
                _token: "{{ csrf_token() }}",
                documento_id: $('#prov_documento_id').val(),
                numero_documento: numDoc,
                razon_social: razonSocial,
                direccion: $('#prov_direccion').val().trim() || 'Ciudad',
                telefono: $('#prov_telefono').val().trim()
            },
            success: function(res) {
                $btn.prop('disabled', false).text('Guardar y Seleccionar');

                if (res.success && res.proveedor) {
                    reconstruirComboProveedor([{
                        id: res.proveedor.id,
                        persona: {
                            numero_documento: res.proveedor.numero_documento,
                            razon_social: res.proveedor.razon_social
                        }
                    }], res.proveedor.id);

                    let modalEl = document.getElementById('modalNuevoProveedor');
                    let modalInst = bootstrap.Modal.getInstance(modalEl);
                    if (modalInst) modalInst.hide();

                    Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, icon: 'success', title: 'Proveedor registrado' });
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false).text('Guardar y Seleccionar');
                let msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al registrar proveedor.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });
</script>
@endpush
