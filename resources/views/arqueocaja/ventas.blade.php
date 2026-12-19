@extends('layouts.app')

@section('title','Venta Directa')

@push('css')
<script src="https://cloudflare.com"></script>
<script src="{{ asset('js/math.js') }}"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>

@if(session('pdf'))
<script>
    window.open("{{ session('pdf') }}", "_blank");
</script>
@endif

<style>
    .small-text {
        font-size: 0.875rem;
    }
    #detalle_tbody .form-control {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Venta Directa</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('ventas.index')}}">Ventas</a></li>
        <li class="breadcrumb-item active">Venta Directa</li>
    </ol>
</div>

<div class="container">
    <div class="card-bt mb-2">
        <button type="button" onclick="iniciarScanner('qr')" class="btn btn-success" title="Escanear QR">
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
        <button type="button" onclick="iniciarScanner('barra')" class="btn btn-secondary" title="Escanear Código de Barras">
            <svg xmlns="http://w3.org" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                <rect x="1" y="2" width="1" height="12"/>
                <rect x="3" y="2" width="2" height="12"/>
                <rect x="6" y="2" width="1" height="12"/>
                <rect x="8" y="2" width="2" height="12"/>
                <rect x="11" y="2" width="1" height="12"/>
                <rect x="13" y="2" width="2" height="12"/>
            </svg>
        </button>
        <button type="button" onclick="StopScanner()" class="btn btn-danger" title="Detener Escáner">
            <svg xmlns="http://w3.org" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                <rect x="2" y="2" width="12" height="12" rx="2"/>
                <rect x="5" y="5" width="6" height="6" fill="white"/>
            </svg>
        </button>
    </div>
    <div id="reader" style="width:100%"></div>
    <div id="readerbarra" style="width:100%"></div>

    <form id="formVenta" action="{{ route('ventas.storeCC') }}" method="post">
        @csrf
        <div class="container-lg mt-4">
            <div class="row gy-4">

                <!-- COLUMNA IZQUIERDA: DETALLES DE LA VENTA -->
                <div class="col-xl-8">
                    <div class="text-white bg-primary p-1 text-center">
                        Detalles de la venta
                    </div>
                    <div class="p-3 border border-3 border-primary">
                        <div class="row gy-4">
                        <input type="hidden" name="form_token" value="{{ \Illuminate\Support\Str::uuid() }}">

                            <!-- SKU -->
                            <div class="col-sm-4">
                                <label for="SKU" class="form-label">SKU:</label>
                                <input type="text" name="SKU" id="SKU" class="form-control" placeholder="Escanear o cantidad + Enter">
                            </div>

                            <!-- Producto -->
                            <div class="col-12">
                                <select name="producto_id" id="producto_id" class="form-control selectpicker" data-live-search="true" data-size="10">
                                    <option value="" disabled selected>Selecciona un producto</option>
                                    @foreach($productos as $producto)
                                        <option value="{{ $producto->id }}"
                                                data-stock="{{ $producto->stock }}"
                                                data-img="{{ $producto->img_path ?? 'sin-imagen.png' }}"
                                                data-precio="{{ $producto->precio_venta }}"
                                                data-lote="{{ ($producto->perecedero ?? 0) == 1 ? ($producto->numero_lote ?? 'N/A') : 'N/A' }}"
                                                data-vence="{{ ($producto->perecedero ?? 0) == 1 ? ($producto->fecha_vencimiento ?? 'N/A') : 'N/A' }}"
                                                data-cantidadlote="{{ ($producto->perecedero ?? 0) == 1 ? ($producto->cantidad_lote ?? 'N/A') : 'N/A' }}"
                                                data-detalle="{{ $producto->descripcion }}"
                                                data-reglas='@json($producto->reglas_json ?? $producto->reglasPrecios ?? [])'>
                                            {{ $producto->nombre }} - {{ $producto->stock }}
                                        </option>
                                    @endforeach
                                </select>

                                <div class="mt-2">
                                    <small class="text-primary font-weight-bold" id="info_lote_guia"></small>
                                </div>

                                <div class="mt-2">
                                    <button type="button" class="btn btn-primary btn-sm" id="btnVerProducto">Ver</button>
                                    <button type="button" class="btn btn-primary btn-sm" id="btnBuscarProducto">Buscar</button>
                                </div>
                            </div>

                            <!-- Stock -->
                            <div class="d-flex justify-content-end">
                                <div class="col-12 col-sm-6">
                                    <div class="row">
                                        <label for="stock" class="col-form-label col-4">Stock:</label>
                                        <div class="col-8">
                                            <input disabled id="stock" type="text" class="form-control">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Precio de venta -->
                            <div class="col-sm-4">
                                <label for="precio_venta" class="form-label">Precio de venta:</label>
                                <input disabled type="number" name="precio_venta" id="precio_venta" class="form-control" step="0.1">
                            </div>

                            <!-- Cantidad -->
                            <div class="col-sm-4">
                                <label for="cantidad" class="form-label">Cantidad:</label>
                                <input type="number" name="cantidad" id="cantidad" class="form-control">
                            </div>

                            <!-- Descuento -->
                            <div class="col-sm-4">
                                <label for="descuento" class="form-label">Descuento:</label>
                                <input type="number" name="descuento" id="descuento" class="form-control">
                            </div>

                            <!-- idventa (0 = Venta Directa Nueva en un solo paso) -->
                            <input type="hidden" name="idventa" id="idventa" value="{{ $idventa ?? 0 }}">

                            <!-- Botón para agregar -->
                            <div class="col-12 text-end">
                                <button id="btn_agregar" class="btn btn-primary" type="button">Agregar</button>
                            </div>

                            <!-- Tabla detalle -->
                            <div class="col-12">
                                <div class="table-responsive">
                                    <table id="tabla_detalle" class="table table-hover">
                                        <thead class="bg-primary">
                                            <tr>
                                                <th class="text-white">#</th>
                                                <th class="text-white">Producto</th>
                                                <th class="text-white">Cantidad</th>
                                                <th class="text-white">Precio venta</th>
                                                <th class="text-white">IVA</th>
                                                <th class="text-white">Descuento</th>
                                                <th class="text-white">Subtotal</th>
                                                <th></th>
                                            </tr>
                                        </thead>
                                        <tbody id="tabla_detalle_tbody">
                                            <tr>
                                                <th></th><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                                            </tr>
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th colspan="2">Cantidad Artículos</th>
                                                <th colspan="2"><span id="sumas">0</span></th>
                                                <th colspan="2">Total</th>
                                                <th colspan="2">
                                                    <input type="hidden" name="total" value="0" id="inputTotal">
                                                    <span id="total">0</span>
                                                </th>
                                            </tr>
                                        </tfoot>
                                    </table>

                                    <!-- Encabezado Contable (Comprobante) -->
                                    <div class="text-white bg-secondary p-2 d-flex justify-content-between align-items-center mt-3">
                                        <div class="text-center w-100 m-0">
                                            FOLIO CONTABLE (Comprobante)
                                        </div>
                                        <button type="button" id="btn-toggle-tabla" class="btn btn-sm btn-light font-weight-bold" style="min-width: 30px;">+</button>
                                    </div>

                                    <!-- Contenedor colapsable de partidas contables -->
                                    <div id="wrapper-tabla-contable" class="d-none mt-2">
                                        <div id="contenedor-dinamico"></div>
                                        <label id="msj" for="detalle_tbody" class="form-label fw-bold"></label>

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
                            </div>

                            <!-- Botón para cancelar venta -->
                            <div class="col-12">
                                <button id="cancelar" type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#exampleModal">
                                    Cancelar venta
                                </button>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- COLUMNA DERECHA: DATOS GENERALES Y CIERRE CONTABLE -->
                <div class="col-xl-4">
                    <div class="text-white bg-success p-1 text-center">
                        Datos generales
                    </div>
                    <div class="p-3 border border-3 border-success">
                        <div class="row gy-4">

                            <!-- Cliente -->
                            <div class="col-12">
                                <label for="cliente_id" class="form-label">Cliente:</label>
                                <select name="cliente_id" id="cliente_id" class="form-control selectpicker show-tick" data-live-search="true" title="Selecciona" data-size="10">
                                    @foreach ($clientes as $item)
                                        <option value="{{ $item->id }}" {{ (isset($selectedItemId) && $item->id == $selectedItemId) ? 'selected' : '' }}>
                                            {{ ($item->persona->numero_documento ?? '') . ' - ' . ($item->persona->razon_social ?? 'Sin Razón Social') }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('cliente_id')
                                    <small class="text-danger">{{ '*'.$message }}</small>
                                @enderror
                            </div>

                            <!-- Tipo de comprobante -->
                            <div class="col-12">
                                <label for="comprobante_id" class="form-label">Comprobante:</label>
                                <select name="comprobante_id" id="comprobante_id" class="form-control selectpicker" title="Selecciona" data-size="10">
                                    @foreach ($comprobantes as $item)
                                        <option value="{{ $item->id }}"
                                            @selected((isset($selectedItemIdcomp) && $selectedItemIdcomp) ? ($item->id == $selectedItemIdcomp) : ($item->defauldoc == 1))>
                                            {{ $item->tipo_comprobante }} {{ $item->defauldoc == 1 ? '(Por defecto)' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('comprobante_id')
                                    <small class="text-danger">{{ '*'.$message }}</small>
                                @enderror
                            </div>

                            <!-- Tipo de Folio -->
                            <div class="col-12">
                                <div class="form-group" id="grupoTipoFolio">
                                    <label class="form-label d-block fw-bold">Tipo de Folio:</label>
                                    <label class="radio-inline me-2">
                                        <input type="radio" id="TipoFolioA" name="TipoFolio" value="A" checked> Automático
                                    </label>
                                    <label class="radio-inline me-2">
                                        <input type="radio" id="TipoFolioM" name="TipoFolio" value="M"> Manual
                                    </label>
                                    <label class="radio-inline">
                                        <input type="radio" id="TipoFolioF" name="TipoFolio" value="F"> Folio Manual
                                    </label>
                                    @error('TipoFolio')
                                        <small class="text-danger d-block">{{ '*'.$message }}</small>
                                    @enderror
                                </div>
                            </div>

                            <!-- Monto Folio -->
                            <div class="col-sm-6">
                                <label for="MontoFolio" class="form-label">Monto Folio:</label>
                                <input readonly type="number" step="0.01" name="MontoFolio" id="MontoFolio" class="form-control border-success" value="0">
                                @error('MontoFolio')
                                    <small class="text-danger">{{ '*'.$message }}</small>
                                @enderror
                            </div>

                            <!-- Número de comprobante interno -->
                            <div class="col-12">
                                <label for="numero_comprobante" class="form-label">Número de comprobante Interno:</label>
                                <input type="text" readonly name="numero_comprobante" id="numero_comprobante" class="form-control" value="{{ $comprobantenumero ?? '0' }}">
                                @error('numero_comprobante')
                                    <small class="text-danger">{{ '*'.$message }}</small>
                                @enderror
                            </div>

                            <!-- Número de factura -->
                            <div class="col-12">
                                <label for="numero_factura" class="form-label">Número de comprobante:</label>
                                <input type="text" readonly name="numero_factura" id="numero_factura" class="form-control">
                                @error('numero_factura')
                                    <small class="text-danger">{{ '*'.$message }}</small>
                                @enderror
                            </div>

                            <!-- Impuesto -->
                            <div class="col-sm-6">
                                <label for="impuesto" class="form-label">Impuesto(IVA):</label>
                                <input readonly type="text" name="impuesto" id="impuesto" class="form-control border-success">
                                @error('impuesto')
                                    <small class="text-danger">{{ '*'.$message }}</small>
                                @enderror
                            </div>

                            <!-- Fecha -->
                            <div class="col-sm-6">
                                <label for="fecha" class="form-label">Fecha:</label>
                                <input readonly type="date" name="fecha" id="fecha" class="form-control border-success" value="{{ date('Y-m-d') }}">
                                <input type="hidden" name="fecha_hora" value="{{ \Carbon\Carbon::now()->toDateTimeString() }}">
                            </div>

                            <!-- User y Botón de Cierre -->
                            <input type="hidden" name="user_id" value="{{ auth()->user()->id }}">

                            @can('cobrar-ventadirecta')
                            <div class="col-12 text-center">
                                <button type="submit" class="btn btn-success" id="guardar">Realizar y Contabilizar Venta</button>
                            </div>
                            @endcan

                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal cancelar venta -->
        <div class="modal fade" id="exampleModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Advertencia</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        ¿Seguro que quieres cancelar la venta?
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        <button id="btnCancelarVenta" type="button" class="btn btn-danger" data-bs-dismiss="modal">Confirmar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal buscar producto -->
        <div class="modal fade" id="modalBuscarProducto" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Búsqueda de Producto por categoría</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body text-center">
                        <input type="text" name="searchproducto" id="searchproducto" class="form-control mb-3" placeholder="Escriba nombre o código...">
                        <div id="searchProductoR"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal ver producto -->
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
</div>

<!-- Modal Registro Rápido de Cliente -->
<div class="modal fade" id="modalNuevoCliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Registrar Nuevo Cliente</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="nuevo_documento_id" class="form-label">Tipo Documento:</label>
                        <select id="nuevo_documento_id" class="form-select">
                            <option value="1" selected>NIT</option>
                            <option value="2">DPI / CUI</option>
                            <option value="3">Pasaporte</option>
                        </select>
                    </div>
                    <div class="col-md-7">
                        <label for="nuevo_numero_documento" class="form-label">Número NIT / CUI: *</label>
                        <input type="text" id="nuevo_numero_documento" class="form-control" maxlength="20" required>
                    </div>
                    <div class="col-12">
                        <label for="nuevo_razon_social" class="form-label">Nombre / Razón Social: *</label>
                        <input type="text" id="nuevo_razon_social" class="form-control" maxlength="80" placeholder="Ej. Juan Pérez" required>
                    </div>
                    <div class="col-md-7">
                        <label for="nuevo_direccion" class="form-label">Dirección:</label>
                        <input type="text" id="nuevo_direccion" class="form-control" maxlength="80" value="Ciudad">
                    </div>
                    <div class="col-md-5">
                        <label for="nuevo_telefono" class="form-label">Teléfono:</label>
                        <input type="text" id="nuevo_telefono" class="form-control" maxlength="20">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnGuardarNuevoCliente" class="btn btn-success">Guardar y Seleccionar</button>
            </div>
        </div>
    </div>
</div>
@endsection
@push('js')
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script>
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
    let reglasGuardadas = [];
    let resultadoiva = 0;
    let cantidadarticulos = 0;
    let formula = '';
    let totalMASIVA = 0;
    let DescuentoManual = [];

    let formulaEvaluadaiva = '';
    let promocionesAceptadas = {};
    let cantidadManualTemporal = 0;
    let lastInputTime = Date.now();
    let guardandoVenta = false;
    let cargandoPreventa = false;
    let bonificacionesElegidas = [];
    let contextoBonificacionActual = null;
    let scanner = null;
    let escaneando = false;
    let timerNitCliente = null;

    const impuesto = 12;

    window.addEventListener('pageshow', function(event) {
    if (event.persisted) {
        window.location.reload();
    }
});


    // =========================================================================
    // 1. AUTOCOMPLETAR DATOS DE PERSONA POR NIT EN MODAL DE CLIENTE
    // =========================================================================
    function consultarPersonaParaCliente(nitRaw) {
        let nit = (nitRaw || '').trim();
        if (nit === '' || nit.toUpperCase() === 'CF' || nit.length < 3) return;

        $.ajax({
            url: "{{ route('personas.buscarNit') }}",
            method: 'GET',
            data: { numero_documento: nit },
            success: function(res) {
                if (res.found && res.persona) {
                    $('#nuevo_documento_id').val(res.persona.documento_id || 1);
                    $('#nuevo_razon_social').val(res.persona.razon_social || '');
                    $('#nuevo_direccion').val(res.persona.direccion || 'Ciudad');
                    $('#nuevo_telefono').val(res.persona.telefono || '');

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500,
                        icon: 'info',
                        title: 'Persona encontrada. Presione Guardar para vincular como cliente.'
                    });
                }
            }
        });
    }

    $(document).on('input blur', '#nuevo_numero_documento', function() {
        let val = $(this).val();
        clearTimeout(timerNitCliente);
        timerNitCliente = setTimeout(function() {
            consultarPersonaParaCliente(val);
        }, 300);
    });

    $(document).on('shown.bs.modal', '#modalNuevoCliente', function() {
        let nitPrecargado = $('#nuevo_numero_documento').val();
        if (nitPrecargado && nitPrecargado.trim() !== '') {
            consultarPersonaParaCliente(nitPrecargado);
        }
    });

    function productoKey(id) {
        return String(id).trim();
    }

    function crearInputOculto(nombreCampo, valor) {
        let inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = nombreCampo;
        inp.value = valor;
        return inp;
    }

    // =========================================================================
    // 2. MOTOR DE REGLAS DE PRECIOS Y BONIFICACIONES
    // =========================================================================
    function evaluarReglasPrecio(reglasColeccion, cantidadLlevada, precioOriginal) {
        let resultado = {
            precioOriginal: parseFloat(precioOriginal),
            cantNum: parseInt(cantidadLlevada, 10),
            precioFinalBase: parseFloat(precioOriginal),
            descuentosEfectivoAcumulados: 0,
            unidadesRegaloAcumuladas: 0,
            propuestasPorFamilia: {}
        };

        if (!reglasColeccion || reglasColeccion === 'N/A' || reglasColeccion.length === 0) {
            return resultado;
        }

        let reglas = (typeof reglasColeccion === 'string') ? JSON.parse(reglasColeccion) : reglasColeccion;
        let cantNum = resultado.cantNum;
        let ahoraMilli = new Date().getTime();

        let reglasVigentes = reglas.filter(r => {
            if (!r.fecha_inicio && !r.fecha_fin) return true;
            let inicioMilli = r.fecha_inicio ? new Date(r.fecha_inicio).getTime() : 0;
            let finMilli = r.fecha_fin ? new Date(r.fecha_fin).getTime() : 9999999999999;
            return ahoraMilli >= inicioMilli && ahoraMilli <= finMilli;
        });

        if (reglasVigentes.length === 0) return resultado;

        let familiasAgrupadas = {};
        $.each(reglasVigentes, function(index, regla) {
            let t = regla.tipo_regla;
            if (!familiasAgrupadas[t]) familiasAgrupadas[t] = [];
            familiasAgrupadas[t].push(regla);
        });

        $.each(familiasAgrupadas, function(tipoFamilia, listadoReglas) {
            listadoReglas.sort((a, b) => parseInt(b.cantidad_minima, 10) - parseInt(a.cantidad_minima, 10));

            let reglaDominante = null;
            for (let r of listadoReglas) {
                let umbral = (tipoFamilia === 'bonificacion')
                    ? (parseInt(r.cantidad_paso, 10) || parseInt(r.cantidad_minima, 10) || 1)
                    : (parseInt(r.cantidad_minima, 10) || 0);

                if (cantNum >= umbral) {
                    reglaDominante = r;
                    break;
                }
            }

            if (reglaDominante) {
                let min = parseInt(reglaDominante.cantidad_minima, 10) || 0;
                let beneficio = parseFloat(reglaDominante.valor_beneficio) || 0;
                let precioBase = parseFloat(precioOriginal);

                let propuesta = {
                    reglaId: reglaDominante.id,
                    nombre: reglaDominante.nombre,
                    tipo_regla: tipoFamilia,
                    tipo_beneficio: reglaDominante.tipo_beneficio,
                    producto_bonificacion_id: reglaDominante.producto_bonificacion_id || null,
                    producto_bonificado: reglaDominante.producto_bonificado || null,
                    requiereConfirmacion: parseInt(reglaDominante.requiere_confirmacion, 10) || 0,
                    precioCalculado: precioBase,
                    descuentoEfectivoCalculado: 0,
                    regalosCalculados: 0,
                    modoBonificacion: null,
                    mensaje: ""
                };

                if (tipoFamilia === 'escala_cantidad' || tipoFamilia === 'combo_mixto') {
                    if (reglaDominante.tipo_beneficio === 'precio_fijo' || reglaDominante.tipo_beneficio === 'precio_fijo_rebajado') {
                        propuesta.precioCalculado = (beneficio > precioBase) ? round(beneficio / min) : beneficio;
                    } else if (reglaDominante.tipo_beneficio === 'porcentaje') {
                        propuesta.precioCalculado = precioBase - (precioBase * (beneficio / 100));
                    }
                    propuesta.mensaje = 'Modificar precio unitario a Q.' + propuesta.precioCalculado.toFixed(2);
                } else if (tipoFamilia === 'descuento_fijo') {
                    if (reglaDominante.tipo_beneficio === 'precio_fijo' || reglaDominante.tipo_beneficio === 'precio_fijo_rebajado') {
                        propuesta.precioCalculado = round(beneficio / min);
                        propuesta.mensaje = 'Precio Cerrado de paquete: Ajustar precio a Q.' + propuesta.precioCalculado.toFixed(2);
                    } else {
                        propuesta.descuentoEfectivoCalculado = (reglaDominante.tipo_beneficio === 'porcentaje')
                            ? round((precioBase * cantNum) * (beneficio / 100))
                            : beneficio;
                        propuesta.mensaje = 'Oferta Directa: Restar -Q.' + propuesta.descuentoEfectivoCalculado.toFixed(2) + ' al subtotal';
                    }
                } else if (tipoFamilia === 'bonificacion') {
                    let paso = parseInt(reglaDominante.cantidad_paso, 10);
                    let regaloPorBloque = (beneficio >= 1) ? Math.floor(beneficio) : 1;

                    if (cantNum >= min) {
                        if (!isNaN(paso) && paso > 0) {
                            let bloques = Math.floor(cantNum / paso);
                            propuesta.regalosCalculados = bloques * regaloPorBloque;
                        } else {
                            propuesta.regalosCalculados = regaloPorBloque;
                        }
                    }

                    if (propuesta.regalosCalculados > 0) {
                        if (reglaDominante.tipo_beneficio === 'eleccion_libre') {
                            propuesta.modoBonificacion = 'eleccion_libre';
                            propuesta.mensaje = 'Obsequio Libre Elección: ' + propuesta.regalosCalculados + ' unidad(es) GRATIS a elegir';
                        } else if (reglaDominante.producto_bonificacion_id) {
                            propuesta.modoBonificacion = 'producto_fijo';
                            let nombreRegalo = (reglaDominante.producto_bonificado && reglaDominante.producto_bonificado.nombre)
                                ? reglaDominante.producto_bonificado.nombre
                                : 'Producto #' + reglaDominante.producto_bonificacion_id;
                            propuesta.mensaje = 'Obsequio Cruzado: ' + propuesta.regalosCalculados + ' x ' + nombreRegalo + ' GRATIS';
                        } else {
                            propuesta.modoBonificacion = 'mismo_producto';
                            propuesta.mensaje = 'Bonificación: ' + propuesta.regalosCalculados + ' unidad(es) GRATIS incluidas';
                        }
                    }
                }

                resultado.propuestasPorFamilia[tipoFamilia] = propuesta;
            }
        });

        return resultado;
    }

    function actualizarContabilidadSegunModo() {
        let radioActivo = document.querySelector('input[name="TipoFolio"]:checked');
        let modo = radioActivo ? radioActivo.value : 'A';

        if (modo === 'A') {
            sumarArreglos(formulas, monto);
        } else if (modo === 'M') {
            sumarArreglosInput(formulas, monto);
        } else if (modo === 'F') {
            $('#MontoFolio').val(total.toFixed(2));
            construirsumarCC(idcuenta);
            validarCuadreContable();
        }
    }

    function recalcularYRedibujarVenta() {
        var tableBody = $('#tabla_detalle_tbody');
        tableBody.empty();

        sumas = 0;
        total = 0;
        cantidadarticulos = 0;
        cont = 0;

        let radioActivo = document.querySelector('input[name="TipoFolio"]:checked');
        let modoActual = radioActivo ? radioActivo.value : 'A';
        let pausarPorConfirmacion = false;
        let cuposLibreEleccionActivos = {};

        $.each(producto, function(index, idProd) {
            if (!idProd || idProd === "" || pausarPorConfirmacion) return;

            let idProdStr = String(idProd).trim();
            let cantAcumulada = parseInt(Cantidad[index], 10);
            let precioBase = parseFloat(precioventa[index]);
            // Toma el descuento manual puro (si no existe el arreglo, cae a Descuento[index] solo cuando no hubo promos previas)
            let descManual = (typeof DescuentoManual !== 'undefined' && DescuentoManual[index] !== undefined)
                ? (parseFloat(DescuentoManual[index]) || 0)
                : (parseFloat(Descuento[index]) || 0);
            let nameProd = nombre[index];

            let optionItem = $("#producto_id option").filter(function() {
                let optVal = $(this).val() ? $(this).val().toString().trim() : "";
                return optVal === idProdStr || optVal.startsWith(idProdStr + "-");
            });
            let reglasColeccion = optionItem.data('reglas') || [];
            let analisis = evaluarReglasPrecio(reglasColeccion, cantAcumulada, precioBase);

            let precioUnitarioCascada = precioBase;
            let descuentosEfectivoCascada = 0;
            let unidadesRegaloMismoProducto = 0;
            let tagsPromosAplicadas = [];
            let botonesLibre = [];
            let reglaIdAplicada = reglasGuardadas[index] ? [reglasGuardadas[index]] : [];

            function inyectarBeneficioAFase(prop) {
                if (prop.reglaId && !reglaIdAplicada.includes(prop.reglaId)) {
                    reglaIdAplicada.push(prop.reglaId);
                }
                if (prop.precioCalculado < precioUnitarioCascada) {
                    precioUnitarioCascada = prop.precioCalculado;
                }
                descuentosEfectivoCascada += prop.descuentoEfectivoCalculado;

                if (prop.tipo_regla === 'bonificacion' && prop.regalosCalculados > 0) {
                    if (prop.modoBonificacion === 'mismo_producto') {
                        unidadesRegaloMismoProducto = prop.regalosCalculados;
                    } else if (prop.modoBonificacion === 'eleccion_libre') {
                        let claveCupo = idProdStr + "_" + prop.reglaId;
                        cuposLibreEleccionActivos[claveCupo] = prop.regalosCalculados;

                        let elegidasActuales = bonificacionesElegidas
                            .filter(b => b.claveCupo === claveCupo)
                            .reduce((acc, item) => acc + item.cantidad, 0);

                        let disponibles = Math.max(0, prop.regalosCalculados - elegidasActuales);
                        botonesLibre.push({
                            claveCupo: claveCupo,
                            origenId: idProdStr,
                            origenNombre: nameProd,
                            maxUnidades: prop.regalosCalculados,
                            disponibles: disponibles
                        });
                    }
                }
                tagsPromosAplicadas.push(prop.nombre);
            }

            $.each(analisis.propuestasPorFamilia, function(nombreFamilia, datosPropuesta) {
                if (pausarPorConfirmacion) return false;
                let tokenDecision = idProdStr + "_" + nombreFamilia + "_" + cantAcumulada;

                if (datosPropuesta.requiereConfirmacion === 1) {
                    if (promocionesAceptadas[tokenDecision] === undefined) {
                        if (cargandoPreventa) {
                            if (reglasGuardadas[index] && String(reglasGuardadas[index]).split(',').includes(String(datosPropuesta.reglaId))) {
                                promocionesAceptadas[tokenDecision] = true;
                                inyectarBeneficioAFase(datosPropuesta);
                            } else {
                                promocionesAceptadas[tokenDecision] = false;
                            }
                            return;
                        }

                        pausarPorConfirmacion = true;
                        Swal.fire({
                            title: 'Confirmar Promoción',
                            html: 'Se detectó un beneficio para <b>' + nameProd + '</b>:<br><b>' + datosPropuesta.mensaje + '</b> (' + datosPropuesta.nombre + ').<br>¿Desea aplicarlo a la venta?',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#198754',
                            cancelButtonColor: '#dc3545',
                            confirmButtonText: 'Sí, aplicar',
                            cancelButtonText: 'No, precio regular',
                            allowOutsideClick: false
                        }).then((result) => {
                            promocionesAceptadas[tokenDecision] = !!result.isConfirmed;
                            recalcularYRedibujarVenta();
                        });
                        return false;
                    }
                    if (promocionesAceptadas[tokenDecision] === true) {
                        inyectarBeneficioAFase(datosPropuesta);
                    }
                } else {
                    inyectarBeneficioAFase(datosPropuesta);
                }
            });

            if (pausarPorConfirmacion) return false;

            let costoTotalOrdinarioLista = precioBase * cantAcumulada;
            let unidadesACobrarNetas = Math.max(0, cantAcumulada - unidadesRegaloMismoProducto);

            // SUMA AMBOS: Descuento automático de promoción + Descuento manual ingresado en el input
            let descuentoExtra = descuentosEfectivoCascada + descManual;
            let subtotalCalculadoRenglon = Math.max(0, round(unidadesACobrarNetas * precioUnitarioCascada) - descuentoExtra);
            let descuentoTotalAhorrado = Math.max(0, round(costoTotalOrdinarioLista - subtotalCalculadoRenglon));

            subtotal[index] = subtotalCalculadoRenglon;
            Descuento[index] = descuentoTotalAhorrado;
            subiva[index] = (modoActual === 'F') ? 0 : CalcularFormula(formula, subtotalCalculadoRenglon);

            sumas += cantAcumulada;
            total += subtotalCalculadoRenglon;
            cantidadarticulos += cantAcumulada;

            let tr = document.createElement('tr');
            tr.id = 'fila' + cont;

            let th = document.createElement('th');
            th.textContent = (cont + 1);
            tr.appendChild(th);

            let tdProd = document.createElement('td');
            let origenMismoProd = (unidadesRegaloMismoProducto > 0) ? idProdStr : '';
            tdProd.appendChild(crearInputOculto('arrayidproducto[]', idProdStr));
            tdProd.appendChild(crearInputOculto('arrayproducto_origen[]', origenMismoProd));
            tdProd.appendChild(crearInputOculto('arrayregla[]', reglaIdAplicada.length > 0 ? reglaIdAplicada.join(',') : ''));
            tdProd.appendChild(document.createTextNode(nameProd + ' '));

            if (tagsPromosAplicadas.length > 0) {
                let sm = document.createElement('small');
                sm.className = 'text-success d-block fw-bold';
                sm.textContent = '✓ Promo: ' + tagsPromosAplicadas.join(' + ');
                tdProd.appendChild(sm);
            }
            if (descManual > 0) {
                let smDesc = document.createElement('small');
                smDesc.className = 'text-primary d-block';
                smDesc.textContent = '• Descuento manual: -Q.' + descManual.toFixed(2);
                tdProd.appendChild(smDesc);
            }
            if (unidadesRegaloMismoProducto > 0) {
                let bg = document.createElement('small');
                bg.className = 'badge bg-info text-dark';
                bg.textContent = 'Incluye ' + unidadesRegaloMismoProducto + ' gratis';
                tdProd.appendChild(bg);
            }
            botonesLibre.forEach(function(bInfo) {
                let divBtn = document.createElement('div');
                divBtn.className = 'mt-1';
                let btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-sm btn-success';
                btn.textContent = '🎁 Elegir Gratis (' + bInfo.disponibles + ' disp. de ' + bInfo.maxUnidades + ')';
                btn.onclick = function() {
                    abrirModalBonificacion(bInfo.claveCupo, bInfo.origenId, bInfo.origenNombre, bInfo.maxUnidades);
                };
                divBtn.appendChild(btn);
                tdProd.appendChild(divBtn);
            });
            tr.appendChild(tdProd);

            let tdCant = document.createElement('td');
            tdCant.appendChild(crearInputOculto('arraycantidad[]', cantAcumulada));
            tdCant.appendChild(document.createTextNode(cantAcumulada));
            tr.appendChild(tdCant);

            let tdPrecio = document.createElement('td');
            tdPrecio.appendChild(crearInputOculto('arrayprecioventa[]', precioUnitarioCascada));
            tdPrecio.appendChild(document.createTextNode(precioUnitarioCascada.toFixed(2)));
            tr.appendChild(tdPrecio);

            let tdIva = document.createElement('td');
            tdIva.appendChild(crearInputOculto('arraysubiva[]', subiva[index]));
            tdIva.appendChild(document.createTextNode(subiva[index].toFixed(2)));
            tr.appendChild(tdIva);

            let tdDesc = document.createElement('td');
            tdDesc.appendChild(crearInputOculto('arraydescuento[]', descuentoTotalAhorrado));
            tdDesc.appendChild(document.createTextNode(descuentoTotalAhorrado.toFixed(2)));
            tr.appendChild(tdDesc);

            let tdSub = document.createElement('td');
            tdSub.textContent = subtotalCalculadoRenglon.toFixed(2);
            tr.appendChild(tdSub);

            let tdDel = document.createElement('td');
            let btnDel = document.createElement('button');
            btnDel.type = 'button';
            btnDel.className = 'btn btn-danger btn-sm';
            btnDel.innerHTML = '<i class="fa-solid fa-trash"></i>';
            btnDel.onclick = function() { eliminarProducto(index); };
            tdDel.appendChild(btnDel);
            tr.appendChild(tdDel);

            tableBody.append(tr);
            cont++;
        });

        if (pausarPorConfirmacion) return;

        bonificacionesElegidas = bonificacionesElegidas.filter(b => cuposLibreEleccionActivos[b.claveCupo] !== undefined);
        Object.keys(cuposLibreEleccionActivos).forEach(clave => {
            let maxPermitido = cuposLibreEleccionActivos[clave];
            let acumulado = 0;
            bonificacionesElegidas = bonificacionesElegidas.filter(b => {
                if (b.claveCupo !== clave) return true;
                if (acumulado >= maxPermitido) return false;
                if (acumulado + b.cantidad > maxPermitido) b.cantidad = maxPermitido - acumulado;
                acumulado += b.cantidad;
                return b.cantidad > 0;
            });
        });

        $.each(bonificacionesElegidas, function(idxBonif, itemLibre) {
            let descuentoLibre = round(itemLibre.precioLista * itemLibre.cantidad);
            sumas += itemLibre.cantidad;
            cantidadarticulos += itemLibre.cantidad;

            let trLibre = document.createElement('tr');
            trLibre.className = 'table-success';

            let thL = document.createElement('th');
            thL.textContent = (cont + 1);
            trLibre.appendChild(thL);

            let tdProdL = document.createElement('td');
            tdProdL.appendChild(crearInputOculto('arrayidproducto[]', itemLibre.productoId));
            tdProdL.appendChild(crearInputOculto('arrayproducto_origen[]', itemLibre.origenId || ''));
            tdProdL.appendChild(crearInputOculto('arrayregla[]', itemLibre.reglaId));
            tdProdL.appendChild(document.createTextNode(itemLibre.nombre + ' '));
            let badgeL = document.createElement('span');
            badgeL.className = 'badge bg-success';
            badgeL.textContent = '🎁 REGALO LIBRE ELECCIÓN';
            tdProdL.appendChild(badgeL);
            trLibre.appendChild(tdProdL);

            let tdCantL = document.createElement('td');
            tdCantL.appendChild(crearInputOculto('arraycantidad[]', itemLibre.cantidad));
            tdCantL.appendChild(document.createTextNode(itemLibre.cantidad));
            trLibre.appendChild(tdCantL);

            let tdPrecioL = document.createElement('td');
            tdPrecioL.appendChild(crearInputOculto('arrayprecioventa[]', itemLibre.precioLista));
            tdPrecioL.appendChild(document.createTextNode(itemLibre.precioLista.toFixed(2)));
            trLibre.appendChild(tdPrecioL);

            let tdIvaL = document.createElement('td');
            tdIvaL.appendChild(crearInputOculto('arraysubiva[]', 0));
            tdIvaL.appendChild(document.createTextNode('0.00'));
            trLibre.appendChild(tdIvaL);

            let tdDescL = document.createElement('td');
            tdDescL.appendChild(crearInputOculto('arraydescuento[]', descuentoLibre));
            tdDescL.appendChild(document.createTextNode(descuentoLibre.toFixed(2)));
            trLibre.appendChild(tdDescL);

            let tdSubL = document.createElement('td');
            tdSubL.textContent = '0.00';
            trLibre.appendChild(tdSubL);

            let tdDelL = document.createElement('td');
            let btnDelL = document.createElement('button');
            btnDelL.type = 'button';
            btnDelL.className = 'btn btn-outline-danger btn-sm';
            btnDelL.innerHTML = '<i class="fa-solid fa-xmark"></i>';
            btnDelL.onclick = function() { quitarBonificacionLibre(idxBonif); };
            tdDelL.appendChild(btnDelL);
            trLibre.appendChild(tdDelL);

            tableBody.append(trLibre);
            cont++;
        });

        total = round(total);

        if (modoActual === 'F') {
            let impManual = parseFloat($('#impuesto').val()) || 0;
            if (impManual > total) {
                impManual = total;
                $('#impuesto').val(total.toFixed(2));
            }
            IVA = impManual;
            $('#sumas').html(sumas);
            $('#total').html(total.toFixed(2));
            $('#inputTotal').val(total);
            $('#MontoFolio').val(total.toFixed(2));
            validarCuadreContable();
        } else {
            IVA = CalcularFormula(formula, total);
            $('#sumas').html(sumas);
            $('#total').html(total.toFixed(2));
            $('#impuesto').val(IVA);
            $('#inputTotal').val(total);
            $('#MontoFolio').val(total.toFixed(2));
            actualizarContabilidadSegunModo();
        }

        disableButtons();
    }

    window.abrirModalBonificacion = function(claveCupo, origenId, origenNombre, maxUnidades) {
        let yaElegidas = bonificacionesElegidas
            .filter(b => b.claveCupo === claveCupo)
            .reduce((acc, item) => acc + item.cantidad, 0);

        let disponibles = maxUnidades - yaElegidas;
        if (disponibles <= 0) {
            showModal('Ya has asignado todas las unidades gratis disponibles para esta promoción.', 'info');
            return;
        }

        contextoBonificacionActual = {
            claveCupo: claveCupo,
            origenId: origenId,
            origenNombre: origenNombre,
            maxUnidades: maxUnidades,
            disponibles: disponibles,
            reglaId: parseInt(claveCupo.split('_')[1], 10)
        };

        let contenidoModal = [
            '<div class="alert alert-info py-2 mb-2 text-start" id="infoCupoBonificacion">',
            'Por la compra de <b>' + origenNombre + '</b>, puedes elegir hasta <b>' + disponibles + ' unidad(es)</b> sin costo (Q0.00).</div>',
            '<input type="text" id="buscadorBonificacion" class="form-control mb-2" placeholder="Buscar producto por nombre o código...">',
            '<div class="table-responsive" style="max-height: 300px; overflow-y: auto;">',
            '<table class="table table-sm table-hover align-middle text-start">',
            '<thead class="table-light"><tr><th>Producto</th><th class="text-center">Stock</th><th class="text-end">Precio Lista</th><th class="text-center">Acción</th></tr></thead>',
            '<tbody id="tbodyProductosBonificacion"></tbody></table></div>'
        ].join('');

        Swal.fire({
            title: '🎁 Seleccionar Producto Gratis (Q0.00)',
            width: '750px',
            html: contenidoModal,
            showConfirmButton: false,
            showCloseButton: true,
            didOpen: () => {
                window.renderizarListaProductosBonificacion('');
                const inputBuscador = document.getElementById('buscadorBonificacion');
                if (inputBuscador) {
                    inputBuscador.focus();
                    inputBuscador.addEventListener('input', function() {
                        window.renderizarListaProductosBonificacion(this.value);
                    });
                }
            }
        });
    };

    window.renderizarListaProductosBonificacion = function(filtro) {
        let tbody = $('#tbodyProductosBonificacion');
        tbody.empty();
        let texto = (filtro || '').toLowerCase().trim();
        let encontrados = 0;

        $('#producto_id option').each(function() {
            let val = $(this).val();
            if (!val) return;

            let idProd = String(val).split('-')[0].trim();
            let nombreProd = $(this).text().split(' - ')[0].trim();
            let stock = parseInt($(this).data('stock'), 10) || 0;
            let precio = parseFloat($(this).data('precio')) || 0;

            if (stock <= 0) return;
            if (texto !== '' && !nombreProd.toLowerCase().includes(texto) && !idProd.includes(texto)) return;

            let cantEnCarrito = 0;
            let idxCarrito = producto.indexOf(idProd);
            if (idxCarrito !== -1) cantEnCarrito += parseInt(Cantidad[idxCarrito], 10) || 0;

            let cantEnRegalos = bonificacionesElegidas
                .filter(b => b.productoId === idProd)
                .reduce((acc, item) => acc + item.cantidad, 0);

            let stockRealDisponible = stock - cantEnCarrito - cantEnRegalos;
            if (stockRealDisponible <= 0) return;

            encontrados++;
            let tr = document.createElement('tr');

            let tdNom = document.createElement('td');
            tdNom.textContent = nombreProd;
            tr.appendChild(tdNom);

            let tdStock = document.createElement('td');
            tdStock.className = 'text-center';
            let sp = document.createElement('span');
            sp.className = 'badge bg-secondary';
            sp.textContent = stockRealDisponible;
            tdStock.appendChild(sp);
            tr.appendChild(tdStock);

            let tdPrecio = document.createElement('td');
            tdPrecio.className = 'text-end';
            tdPrecio.textContent = 'Q.' + precio.toFixed(2);
            tr.appendChild(tdPrecio);

            let tdAcc = document.createElement('td');
            tdAcc.className = 'text-center';
            let btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-success';
            btn.textContent = '+ Elegir 1';
            btn.onclick = function() {
                seleccionarProductoBonificacion(idProd, nombreProd, precio, stockRealDisponible);
            };
            tdAcc.appendChild(btn);
            tr.appendChild(tdAcc);

            tbody.append(tr);
        });

        if (encontrados === 0) {
            let trVacio = document.createElement('tr');
            let tdVacio = document.createElement('td');
            tdVacio.colSpan = 4;
            tdVacio.className = 'text-center text-muted';
            tdVacio.textContent = 'No hay productos con stock disponible';
            trVacio.appendChild(tdVacio);
            tbody.append(trVacio);
        }
    };

    window.seleccionarProductoBonificacion = function(productoId, nombreProd, precioLista, stockRealDisponible) {
        if (!contextoBonificacionActual) return;
        if (stockRealDisponible <= 0) {
            showModal('Sin stock disponible para regalar este producto.');
            return;
        }

        let existente = bonificacionesElegidas.find(
            b => b.claveCupo === contextoBonificacionActual.claveCupo && b.productoId === productoId
        );

        if (existente) {
            existente.cantidad += 1;
        } else {
            bonificacionesElegidas.push({
                claveCupo: contextoBonificacionActual.claveCupo,
                origenId: contextoBonificacionActual.origenId,
                productoId: productoId,
                nombre: nombreProd,
                precioLista: precioLista,
                cantidad: 1,
                reglaId: contextoBonificacionActual.reglaId
            });
        }

        contextoBonificacionActual.disponibles--;
        if (contextoBonificacionActual.disponibles <= 0) {
            Swal.close();
        } else {
            $('#infoCupoBonificacion').html(
                'Por la compra de <b>' + contextoBonificacionActual.origenNombre + '</b>, te quedan <b>' + contextoBonificacionActual.disponibles + '</b> unidad(es) por elegir.'
            );
            window.renderizarListaProductosBonificacion($('#buscadorBonificacion').val());
        }

        recalcularYRedibujarVenta();
    };

    window.quitarBonificacionLibre = function(idxBonif) {
        bonificacionesElegidas.splice(idxBonif, 1);
        recalcularYRedibujarVenta();
    };
    // =========================================================================
    // 3. CARGA INICIAL Y GESTIÓN DE PRODUCTOS
    // =========================================================================

    function CalcularFormula(formulalocal, montoA) {
        if (!formulalocal || formulalocal === "" || formulalocal === "0") return 0;
        try {
            let expr = String(formulalocal)
                .replace(/(\d+(\.\d+)?)%/g, '($1/100)')
                .replace(/A/g, `(${montoA})`);
            let res = math.evaluate(expr);
            if (typeof res === 'object' && res.hasOwnProperty('value')) {
                res = res.value;
            }
            return (res !== undefined && res !== null && !isNaN(res)) ? parseFloat(Number(res).toFixed(2)) : 0;
        } catch (error) {
            return 0;
        }
    }

    function mostrarValores() {
        let select = document.getElementById('producto_id');
        let option = select.selectedOptions[0];
        if (!option) return;

        document.getElementById('stock').value = option.getAttribute('data-stock');
        document.getElementById('precio_venta').value = option.getAttribute('data-precio');

        let lote = option.getAttribute('data-lote');
        let vence = option.getAttribute('data-vence');
        let cantidadlote = option.getAttribute('data-cantidadlote');

        if (lote && lote !== 'N/A') {
            $('#info_lote_guia').html('<i class="fas fa-box"></i> SUGERENCIA: Tomar del <b>Lote: ' + lote + '</b> (Vence: ' + vence + ') - Cantidad en lote: ' + cantidadlote);
        } else {
            $('#info_lote_guia').text("");
        }
    }

    function ProductoSelect(idProducto) {
        $('#producto_id').selectpicker('val', idProducto.toString());
        $('#producto_id').trigger('change');
    }

        // Asegúrate de tener esta variable declarada junto a let Descuento = []; al inicio del script:
    // let DescuentoManual = [];

    function agregarProductoAutomatico() {
        var ventacabecera = @json($ventacabecera ?? []);
        if (!ventacabecera || ventacabecera.length === 0) return;

        cargandoPreventa = true;

        ventacabecera.forEach(function(item) {
            idventacabecera = item.idventa;
            let idProducto = productoKey(item.producto_id);
            let cant = parseInt(item.cantidad, 10);
            let desc = parseFloat(item.descuento) || 0;
            let precioVenta = parseFloat(item.precio_venta);
            if (item.formula) formula = item.formula;

            producto.push(idProducto);
            Cantidad.push(cant);
            precioventa.push(precioVenta);
            Descuento.push(desc);
            // Si no venía asociada a una regla promocional, el descuento guardado es manual
            DescuentoManual.push(!item.fkRegla ? desc : 0);
            reglasGuardadas.push(item.fkRegla || '');
            nombre.push(item.nameProducto);
            subtotal.push(0);
            subiva.push(0);
        });

        recalcularYRedibujarVenta();
        cargandoPreventa = false;
    }

    function agregarProducto(e) {
        if (e) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }

        let rawValue = document.getElementById('producto_id').value;
        if (!rawValue || rawValue === "") {
            showModal('Seleccione un producto primero');
            return false;
        }

        let radioActivo = document.querySelector('input[name="TipoFolio"]:checked');
        let modoActual = radioActivo ? radioActivo.value : 'A';
        let comprobante = document.getElementById('comprobante_id').value;

        if (comprobante === "" && modoActual !== 'F') {
            alert("Por favor, seleccione un comprobante.");
            return false;
        }

        let idProducto = productoKey(rawValue.split('-')[0]);
        let optionActiva = $('#producto_id').find('option:selected');
        let nameProducto = optionActiva.text().split(' - ')[0].trim();

        let cantNum = parseInt($('#cantidad').val(), 10);
        let precioBase = parseFloat($('#precio_venta').val());
        let descManual = parseFloat($('#descuento').val()) || 0;
        let stockNum = parseInt($('#stock').val(), 10);

        if (isNaN(cantNum) || cantNum <= 0) {
            showModal('Ingrese una cantidad válida mayor a 0');
            return false;
        }
        if (descManual < 0) {
            showModal('El descuento no puede ser negativo');
            return false;
        }

        let indexExiste = producto.indexOf(idProducto);
        if (indexExiste !== -1) {
            let nuevaCantidadTotal = parseInt(Cantidad[indexExiste], 10) + cantNum;
            if (nuevaCantidadTotal > stockNum) {
                showModal('La cantidad acumulada supera el stock disponible');
                return false;
            }
            Cantidad[indexExiste]        = nuevaCantidadTotal;
            DescuentoManual[indexExiste] = (parseFloat(DescuentoManual[indexExiste]) || 0) + descManual;
            Descuento[indexExiste]       = DescuentoManual[indexExiste];
        } else {
            if (cantNum > stockNum) {
                showModal('La cantidad supera el stock disponible');
                return false;
            }
            producto.push(idProducto);
            nombre.push(nameProducto);
            Cantidad.push(cantNum);
            precioventa.push(precioBase);
            DescuentoManual.push(descManual);
            Descuento.push(descManual);
            reglasGuardadas.push('');
            subtotal.push(0);
            subiva.push(0);
        }

        recalcularYRedibujarVenta();
        limpiarCampos();
    }

    function agregarProductoScanner(sku, cantidadAñadir = 1) {
        if (!sku) return;
        $.ajax({
            url: '/compras/detallesSCAN/' + sku,
            type: 'GET',
            success: function(response) {
                let detalle = Array.isArray(response) ? response[0] : response;
                if (!detalle || !detalle.producto_id) {
                    Swal.fire({ icon: 'warning', title: 'Producto no disponible', text: 'Código: ' + sku });
                    return;
                }

                let idProducto = productoKey(detalle.producto_id);
                let nameProducto = detalle.producto_nombre ? String(detalle.producto_nombre).split(' - ')[0].trim() : "Producto";
                let precioVentaBase = parseFloat(detalle.precio_venta) || 0;
                let stockMax = parseInt(detalle.existencia, 10) || 0;

                let indexExiste = producto.indexOf(idProducto);
                if (indexExiste !== -1) {
                    let cantidadTotalFinal = parseInt(Cantidad[indexExiste], 10) + cantidadAñadir;
                    if (cantidadTotalFinal > stockMax) {
                        Swal.fire('Error', 'No hay suficiente stock disponible.', 'error');
                        return;
                    }
                    Cantidad[indexExiste] = cantidadTotalFinal;
                } else {
                    if (cantidadAñadir > stockMax) {
                        Swal.fire('Error', 'Supera el stock disponible.', 'error');
                        return;
                    }
                    producto.push(idProducto);
                    nombre.push(nameProducto);
                    Cantidad.push(cantidadAñadir);
                    precioventa.push(precioVentaBase);
                    DescuentoManual.push(0);
                    Descuento.push(0);
                    reglasGuardadas.push('');
                    subtotal.push(0);
                    subiva.push(0);
                }

                recalcularYRedibujarVenta();
                limpiarCampos();
            }
        });
    }

    function eliminarProducto(indice) {
        producto.splice(indice, 1);
        nombre.splice(indice, 1);
        Cantidad.splice(indice, 1);
        precioventa.splice(indice, 1);
        DescuentoManual.splice(indice, 1);
        Descuento.splice(indice, 1);
        reglasGuardadas.splice(indice, 1);
        subtotal.splice(indice, 1);
        subiva.splice(indice, 1);

        recalcularYRedibujarVenta();
    }

    function cancelarVenta() {
        $('#tabla_detalle_tbody').html('<tr><th></th><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>');
        $('#detalle_tbody').empty();
        promocionesAceptadas = {};
        bonificacionesElegidas = [];
        producto = [];
        nombre = [];
        Cantidad = [];
        precioventa = [];
        DescuentoManual = [];
        Descuento = [];
        reglasGuardadas = [];
        subtotal = [];
        subiva = [];
        idcuenta = [];
        cuenta = [];
        monto = [];
        tipo = [];
        tipoArqueoArr = [];
        cont = 0;
        contcc = 0;
        sumas = 0;
        IVA = 0;
        total = 0;

        $('#sumas').html(0);
        $('#total').html('0.00');
        $('#impuesto').val(impuesto + '%');
        $('#inputTotal').val(0);
        $('#MontoFolio').val('0.00');
        limpiarCampos();
        disableButtons();
    }

    function disableButtons() {
        if (total == 0) {
            $('#guardar').hide();
            $('#cancelar').hide();
        } else {
            $('#guardar').show();
            $('#cancelar').show();
        }
    }

    function limpiarCampos() {
        $('#producto_id').selectpicker('val', '');
        $('#cantidad').val('');
        $('#precio_venta').val('');
        $('#descuento').val('');
        $('#stock').val('');
        $('#info_lote_guia').text('');
    }

    function showModal(message, icon = 'error') {
        Swal.fire({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, icon: icon, title: message });
    }

    function round(num, decimales = 2) {
        var signo = (num >= 0 ? 1 : -1);
        num = num * signo;
        if (decimales === 0) return signo * Math.round(num);
        num = num.toString().split('e');
        num = Math.round(+(num[0] + 'e' + (num[1] ? (+num[1] + decimales) : decimales)));
        num = num.toString().split('e');
        return signo * (num[0] + 'e' + (num[1] ? (+num[1] - decimales) : -decimales));
    }

    window.iniciarScanner = function(tipo = "barra") {
        if (typeof Html5Qrcode === 'undefined') {
            Swal.fire('Error', 'La librería html5-qrcode no se cargó correctamente.', 'error');
            return;
        }
        if (escaneando) return;
        scanner = new Html5Qrcode("reader");
        escaneando = true;
        scanner.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: tipo === "barra" ? { width: 250, height: 150 } : 250 },
            (codigo) => {
                window.StopScanner();
                agregarProductoScanner(codigo, 1);
            },
            () => {}
        ).catch(() => { escaneando = false; scanner = null; });
    };

    window.StopScanner = function() {
        if (!scanner || !escaneando) return;
        scanner.stop().then(() => { escaneando = false; scanner = null; }).catch(() => {});
    };

    // =========================================================================
    // 4. CONTABILIDAD DE FOLIO (MODOS A / M / F) Y TIPO ARQUEO
    // =========================================================================
    function agregarCuentaC() {
        let idDocumento = document.getElementById('cuentacontable_id').value;
        let select = document.getElementById('cuentacontable_id');
        let NombreDocumento = select && select.selectedIndex >= 0 ? select.options[select.selectedIndex].text : '';
        let Naturaleza = document.getElementById('Naturaleza').value;
        let TipoArqueo = document.getElementById('tipo_arqueo') ? document.getElementById('tipo_arqueo').value : 'NO_APLICA';
        let Monto = parseFloat($('#valorminimo').val()) || 0;

        if (idDocumento === "") {
            alert("Por favor, seleccione una Cuenta Contable.");
            return false;
        }
        if (Naturaleza === "") {
            alert("Por favor, elija la Naturaleza (Debe/Haber).");
            return false;
        }
        if (Monto <= 0) {
            alert("Por favor, el valor debe de ser mayor a cero.");
            return false;
        }

        let idx = idcuenta.length;
        idcuenta[idx]      = idDocumento;
        cuenta[idx]        = NombreDocumento.trim();
        monto[idx]         = Monto;
        tipo[idx]          = Naturaleza;
        tipoArqueoArr[idx] = TipoArqueo;
        contcc = idcuenta.length;

        validarCuadreContable();
        construirsumarCC(idcuenta);

        $('#valorminimo').val(0);
        $('#cuentacontable_id').selectpicker('val', '');
        $('#Naturaleza').selectpicker('val', '');
        if ($('#tipo_arqueo').length) $('#tipo_arqueo').val('NO_APLICA');
    }

    function validarCuadreContable() {
        let debeacum = 0;
        let haberacum = 0;

        for (let i = 0; i < idcuenta.length; i++) {
            if (tipo[i] === "D") debeacum += Number(monto[i] || 0);
            if (tipo[i] === "H") haberacum += Number(monto[i] || 0);
        }

        debeacum = round(debeacum);
        haberacum = round(haberacum);

        let msjEl = document.getElementById("msj");
        if (!msjEl) return false;

        if (haberacum !== debeacum) {
            msjEl.textContent = "⚠️ Los montos Debe y Haber sumados deben de coincidir.";
            msjEl.style.color = "red";
            return false;
        } else if (haberacum !== round(total)) {
            msjEl.textContent = "⚠️ Los montos Debe y Haber deben coincidir con el Total del documento (Q. " + total.toFixed(2) + ").";
            msjEl.style.color = "red";
            return false;
        } else {
            msjEl.textContent = "✅ Folio cuadrado correctamente.";
            msjEl.style.color = "green";
            return true;
        }
    }
    window.addEventListener('pageshow', function(event) {
    if (event.persisted) {
        window.location.reload();
    }
});


    function construirsumarCC(arr1) {
        var tableBody = $('#detalle_tbody');
        tableBody.empty();

        $.each(arr1, function(index) {
            let arqueoVal   = tipoArqueoArr[index] || 'NO_APLICA';
            let arqueoTexto = (arqueoVal === 'NO_APLICA') ? 'No aplica' : arqueoVal;
            let badgeClase  = (arqueoVal === 'NO_APLICA') ? 'bg-secondary' : 'bg-success';

            let tr = document.createElement('tr');
            tr.id = 'filaCC' + index;
            tr.innerHTML = [
                '<td></td>',
                '<td><input name="arrayidcuenta[]" type="hidden" value="' + idcuenta[index] + '"></td>',
                '<td>' + cuenta[index] + '</td>',
                '<td class="small-text">N/A</td>',
                '<td><input name="arraymonto[]" type="number" step="0.01" class="form-control input-monto-cc" data-index="' + index + '" value="' + monto[index] + '"></td>',
                '<td><input name="arraytipomovimiento[]" type="text" class="form-control" value="' + tipo[index] + '" readonly></td>',
                '<td><input name="arraytipo_arqueo[]" type="hidden" value="' + arqueoVal + '"><span class="badge ' + badgeClase + '">' + arqueoTexto + '</span></td>',
                '<td><button class="btn btn-danger btn-sm" type="button" onClick="eliminarCC(' + index + ')"><i class="fa-solid fa-trash"></i></button></td>'
            ].join('');
            tableBody.append(tr);
        });
    }



    function eliminarCC(indice) {
        idcuenta.splice(indice, 1);
        cuenta.splice(indice, 1);
        monto.splice(indice, 1);
        tipo.splice(indice, 1);
        tipoArqueoArr.splice(indice, 1);
        contcc = idcuenta.length;
        construirsumarCC(idcuenta);
        validarCuadreContable();
    }

    function sumarArreglos(arr1, arr2) {
        let radioActivo = document.querySelector('input[name="TipoFolio"]:checked');
        if (radioActivo && radioActivo.value === 'F') {
            construirsumarCC(idcuenta);
            validarCuadreContable();
            return;
        }

        let resultados = [];
        var tableBody = $('#detalle_tbody');
        tableBody.empty();

        for (let i = 0; i < arr1.length; i++) {
            if (!arr1[i]) continue;
            let resultado = CalcularFormula(arr1[i], total);
            arr2[i] = resultado;
            resultados.push(resultado);
        }

        $.each(arr1, function(index) {
            if (!arr1[index]) return;
            let arqueoVal   = tipoArqueoArr[index] || 'NO_APLICA';
            let arqueoTexto = (arqueoVal === 'NO_APLICA') ? 'No aplica' : arqueoVal;
            let badgeClase  = (arqueoVal === 'NO_APLICA') ? 'bg-secondary' : 'bg-success';

            let tr = document.createElement('tr');
            tr.innerHTML = [
                '<td></td>',
                '<td><input name="arrayidcuenta[]" type="hidden" value="' + idcuenta[index] + '"></td>',
                '<td>' + cuenta[index] + '</td>',
                '<td class="small-text">' + formulas[index] + '</td>',
                '<td><input name="arraymonto[]" class="form-control" value="' + resultados[index] + '" readonly></td>',
                '<td><input name="arraytipomovimiento[]" type="text" class="form-control" value="' + tipo[index] + '" readonly></td>',
                '<td><input name="arraytipo_arqueo[]" type="hidden" value="' + arqueoVal + '"><span class="badge ' + badgeClase + '">' + arqueoTexto + '</span></td>',
                '<td></td>'
            ].join('');
            tableBody.append(tr);
            monto[index] = resultados[index];
        });

        $('#impuesto').val(IVA);
        return resultados;
    }

    function sumarArreglosInput(arr1, arr2) {
        let radioActivo = document.querySelector('input[name="TipoFolio"]:checked');
        if (radioActivo && radioActivo.value === 'F') {
            construirsumarCC(idcuenta);
            validarCuadreContable();
            return;
        }

        let resultados = [];
        var tableBody = $('#detalle_tbody');
        tableBody.empty();

        for (let i = 0; i < arr1.length; i++) {
            if (!arr1[i]) continue;
            let resultado = CalcularFormula(arr1[i], total);
            arr2[i] = resultado;
            resultados.push(resultado);
        }

        $.each(arr1, function(index) {
            if (!arr1[index]) return;
            let arqueoVal   = tipoArqueoArr[index] || 'NO_APLICA';
            let arqueoTexto = (arqueoVal === 'NO_APLICA') ? 'No aplica' : arqueoVal;
            let badgeClase  = (arqueoVal === 'NO_APLICA') ? 'bg-secondary' : 'bg-success';

            let tr = document.createElement('tr');
            tr.innerHTML = [
                '<td></td>',
                '<td><input name="arrayidcuenta[]" type="hidden" value="' + idcuenta[index] + '"></td>',
                '<td>' + cuenta[index] + '</td>',
                '<td class="small-text">' + (formulas[index] || 'N/A') + '</td>',
                '<td><input name="arraymonto[]" type="number" step="0.01" class="form-control input-monto-cc" data-index="' + index + '" value="' + resultados[index] + '"></td>',
                '<td><input name="arraytipomovimiento[]" type="text" class="form-control" value="' + tipo[index] + '" readonly></td>',
                '<td><input name="arraytipo_arqueo[]" type="hidden" value="' + arqueoVal + '"><span class="badge ' + badgeClase + '">' + arqueoTexto + '</span></td>',
                '<td><button class="btn btn-danger btn-sm" type="button" onClick="eliminarCC(' + index + ')"><i class="fa-solid fa-trash"></i></button></td>'
            ].join('');
            tableBody.append(tr);
            monto[index] = resultados[index];
        });

        $('#impuesto').val(IVA);
        validarCuadreContable();
        return resultados;
    }

    function crearNuevoDiv() {
        const nuevoDiv = document.createElement('div');
        nuevoDiv.className = 'row g-2 mb-3 p-3 border rounded bg-light';

        let opcionesCuentas = '';
        @foreach ($cuentasContables as $item)
            opcionesCuentas += '<option value="{{ $item->id }}">{{ $item->formula }} - {{ $item->nombre }}</option>';
        @endforeach

        nuevoDiv.innerHTML = [
            '<div class="col-12">',
                '<select id="cuentacontable_id" name="cuentacontable_id" class="form-control selectpicker" data-live-search="true" data-size="5" title="Busque una Cuenta Contable aquí">',
                    opcionesCuentas,
                '</select>',
            '</div>',
            '<div class="col-md-4">',
                '<label class="form-label">Naturaleza:</label>',
                '<select id="Naturaleza" name="Naturaleza" class="form-control selectpicker" data-size="2" title="Elija Naturaleza">',
                    '<option value="D">Debe</option>',
                    '<option value="H">Haber</option>',
                '</select>',
            '</div>',
            '<div class="col-md-3">',
                '<label class="form-label">Monto:</label>',
                '<input type="number" id="valorminimo" name="valorminimo" class="form-control" step="0.01" placeholder="0.00">',
            '</div>',
            '<div class="col-md-5">',
                '<label class="form-label fw-bold">Tipo Arqueo (Caja):</label>',
                '<select id="tipo_arqueo" name="tipo_arqueo" class="form-select">',
                    '<option value="NO_APLICA" selected>No aplica (Ingresos, IVA)</option>',
                    '<option value="CE">CE - Efectivo Físico (Caja)</option>',
                    '<option value="VO">VO - Otros Medios (POS / Bancos)</option>',
                    '<option value="CC">CC - Ventas al Crédito (Clientes)</option>',
                    '<option value="CH">CH - Cheques</option>',
                    '<option value="VA">VA - Vales / Retenciones</option>',
                    '<option value="OG">OG - Otros Gastos / Salidas</option>',
                    '<option value="D">D - Descuentos / Diferencias</option>',
                '</select>',
            '</div>',
            '<div class="col-12 text-end mt-2">',
                '<button id="btn_agregarCC" onclick="agregarCuentaC()" class="btn btn-primary btn-sm" type="button">Agregar Cuenta</button>',
            '</div>'
        ].join('');

        return nuevoDiv;
    }

    // =========================================================================
    // 5. DOCUMENT READY, EVENTOS DE FOLIO Y CLIENTES
    // =========================================================================
    $(document).ready(function() {

                $('#formVenta').on('submit', function(e) {
            e.preventDefault();

            if (guardandoVenta) {
                return false;
            }

            // 1. Validar campos obligatorios de cabecera antes de enviar
            let clienteId = $('#cliente_id').val();
            if (!clienteId || clienteId === '') {
                Swal.fire('Campo requerido', 'Por favor, seleccione un Cliente antes de contabilizar.', 'warning');
                return false;
            }

            let radioActivo = document.querySelector('input[name="TipoFolio"]:checked');
            let modoEnvio = radioActivo ? radioActivo.value : 'A';
            let comprobanteId = $('#comprobante_id').val();

            if ((!comprobanteId || comprobanteId === '') && modoEnvio !== 'F') {
                Swal.fire('Campo requerido', 'Por favor, seleccione un Comprobante.', 'warning');
                return false;
            }

            if (producto.length === 0) {
                Swal.fire('Venta vacía', 'Debe agregar al menos un producto a la venta.', 'warning');
                return false;
            }

            // 2. Validar cuadre contable en modos Manual (M) y Folio Manual (F)
            if (modoEnvio === 'M' || modoEnvio === 'F') {
                if (idcuenta.length === 0) {
                    Swal.fire('Folio incompleto', 'Debe agregar al menos una cuenta contable al folio.', 'warning');
                    return false;
                }
                if (!validarCuadreContable()) {
                    Swal.fire('Folio descuadrado', 'Los montos Debe y Haber deben coincidir entre sí y con el Total de la venta (Q. ' + total.toFixed(2) + ').', 'error');
                    return false;
                }
            }

            if ($('#numero_comprobante').val().trim() === '') {
                $('#numero_comprobante').val('0');
            }

            // 3. Envío por AJAX para NO perder el avance si el servidor devuelve algún error
            guardandoVenta = true;
            let $btnGuardar = $('#guardar');
            $btnGuardar.prop('disabled', true);

            let formData = new FormData(this);

            $.ajax({
                url: $(this).attr('action'),
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                beforeSend: function() {
                    Swal.fire({
                        title: 'Procesando venta...',
                        text: 'Por favor espere',
                        allowOutsideClick: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                },
                success: function(res) {
                    guardandoVenta = false;
                    Swal.fire('¡Éxito!', res.message || res.success || 'Venta contabilizada con éxito.', 'success')
                        .then(() => {
                            window.location.href = res.redirect_to || "{{ route('ventas.index') }}";
                        });
                },
                error: function(xhr) {
                    guardandoVenta = false;
                    $btnGuardar.prop('disabled', false);

                    let mensaje = 'Ocurrió un error al procesar la venta.';
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        let errores = xhr.responseJSON.errors;
                        mensaje = '<ul class="text-start mb-0">';
                        $.each(errores, function(key, value) {
                            mensaje += '<li>' + value[0] + '</li>';
                        });
                        mensaje += '</ul>';
                    } else if (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message)) {
                        mensaje = xhr.responseJSON.error || xhr.responseJSON.message;
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Revise los datos',
                        html: mensaje
                    });
                }
            });
        });


        $('#producto_id, #cliente_id, #comprobante_id').selectpicker();
        $('#impuesto').val(impuesto + '%');
        disableButtons();

        // Toggle panel contable
        $('#btn-toggle-tabla').on('click', function() {
            let wrapper = $('#wrapper-tabla-contable');
            if (wrapper.hasClass('d-none')) {
                wrapper.removeClass('d-none');
                $(this).text('−');
            } else {
                wrapper.addClass('d-none');
                $(this).text('+');
            }
        });

        // Actualizar arreglo monto[] cuando se edita manualmente en modo M o F
        $(document).on('input', '.input-monto-cc', function() {
            let idx = $(this).data('index');
            if (idx !== undefined) {
                monto[idx] = parseFloat($(this).val()) || 0;
                validarCuadreContable();
            }
        });

        // Impuesto manual en modo F (nunca mayor al total)
        $('#impuesto').on('input change keyup', function() {
            let radioActivo = document.querySelector('input[name="TipoFolio"]:checked');
            if (radioActivo && radioActivo.value === 'F') {
                let val = parseFloat($(this).val());
                if (isNaN(val) || val < 0) {
                    IVA = 0;
                    if ($(this).val() !== '' && val < 0) $(this).val(0);
                } else if (val > total) {
                    IVA = total;
                    $(this).val(total.toFixed(2));
                    showModal('El impuesto no puede ser mayor al total (Q. ' + total.toFixed(2) + ')', 'warning');
                } else {
                    IVA = val;
                }
                validarCuadreContable();
            }
        });

        // Cambio en TipoFolio (A, M, F)
        $('input[name="TipoFolio"]').on('change', function() {
            let tipoFolioSeleccionado = $(this).val();
            $('#detalle_tbody').empty();
            $('#contenedor-dinamico').empty();
            $('#msj').text('');

            let comprobanteId = $('#comprobante_id').val();

            if (tipoFolioSeleccionado === "A") {
                $('#impuesto, #MontoFolio, #numero_factura').prop('readonly', true);
                $('#impuesto').attr('type', 'text');
                if (!comprobanteId) return;
                $.ajax({
                    url: '/compras/detalles/' + comprobanteId,
                    type: 'GET',
                    success: function(response) {
                        var detalles = response.detalles;
                        formulas = []; monto = []; cuenta = []; idcuenta = []; tipo = []; tipoArqueoArr = []; formula = '';
                        $.each(detalles, function(index, detalle) {
                            formulas[index]      = detalle.formula;
                            monto[index]         = detalle.valorminimo;
                            cuenta[index]        = detalle.cuenta_contable_nombre;
                            idcuenta[index]      = detalle.id;
                            tipo[index]          = detalle.Naturaleza;
                            tipoArqueoArr[index] = detalle.tipo_arqueo || 'NO_APLICA';
                            formula              = detalle.formuladoc;
                        });
                        recalcularYRedibujarVenta();
                    }
                });
            } else if (tipoFolioSeleccionado === "M") {
                $('#impuesto').prop('readonly', true).attr('type', 'text');
                $('#MontoFolio, #numero_factura').prop('readonly', false);
                $('#wrapper-tabla-contable').removeClass('d-none');
                $('#btn-toggle-tabla').text('−');

                if (!comprobanteId) return;
                $.ajax({
                    url: '/compras/detalles/' + comprobanteId,
                    type: 'GET',
                    success: function(response) {
                        var detalles = response.detalles;
                        formulas = []; monto = []; cuenta = []; idcuenta = []; tipo = []; tipoArqueoArr = []; formula = '';
                        $.each(detalles, function(index, detalle) {
                            formulas[index]      = detalle.formula;
                            monto[index]         = detalle.valorminimo;
                            cuenta[index]        = detalle.cuenta_contable_nombre;
                            idcuenta[index]      = detalle.id;
                            tipo[index]          = detalle.Naturaleza;
                            tipoArqueoArr[index] = detalle.tipo_arqueo || 'NO_APLICA';
                            formula              = detalle.formuladoc;
                        });
                        recalcularYRedibujarVenta();
                    }
                });
            } else if (tipoFolioSeleccionado === "F") {
                $('#MontoFolio, #numero_factura').prop('readonly', false);
                $('#impuesto').prop('readonly', false).attr('type', 'number').attr('step', '0.01').val('0');
                $('#wrapper-tabla-contable').removeClass('d-none');
                $('#btn-toggle-tabla').text('−');

                IVA = 0;
                formula = '';
                $('#MontoFolio').val(total.toFixed(2));

                formulas = []; monto = []; cuenta = []; idcuenta = []; tipo = []; tipoArqueoArr = []; contcc = 0;
                const nuevoDiv = crearNuevoDiv();
                contenedor.appendChild(nuevoDiv);
                $(nuevoDiv).find('.selectpicker').selectpicker('refresh');
            }
        });

        // Cambio en Comprobante
        $('#comprobante_id').on('change', function() {
            let radioActivo = document.querySelector('input[name="TipoFolio"]:checked');
            let tipoFolioSeleccionado = radioActivo ? radioActivo.value : 'A';
            if (tipoFolioSeleccionado === "F") return;

            var comprobanteId = $(this).val();
            if (comprobanteId) {
                $.ajax({
                    url: '/compras/detalles/' + comprobanteId,
                    type: 'GET',
                    success: function(response) {
                        var detalles = response.detalles;
                        formulas = []; monto = []; cuenta = []; idcuenta = []; tipo = []; tipoArqueoArr = []; formula = '';
                        $.each(detalles, function(index, detalle) {
                            formulas[index]      = detalle.formula;
                            monto[index]         = detalle.valorminimo;
                            cuenta[index]        = detalle.cuenta_contable_nombre;
                            idcuenta[index]      = detalle.id;
                            tipo[index]          = detalle.Naturaleza;
                            tipoArqueoArr[index] = detalle.tipo_arqueo || 'NO_APLICA';
                            formula              = detalle.formuladoc;
                        });
                        recalcularYRedibujarVenta();
                    }
                });
            }
        });


        $('#producto_id').on('change', mostrarValores);
        $('#btn_agregar').off('click').on('click', agregarProducto);
        $('#btnCancelarVenta').on('click', cancelarVenta);

        // Modal Ver Producto
        $('#btnVerProducto').on('click', function() {
            let selected = document.getElementById("producto_id").selectedOptions[0];
            if (!selected || !selected.value) {
                alert("Seleccione un producto primero");
                return;
            }
            let imagen = selected.dataset.img || 'sin-imagen.png';
            document.getElementById("imgProducto").src = "/storage/productos/" + imagen;
            document.getElementById("detalleProducto").textContent = selected.dataset.detalle || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById("modalProducto")).show();
        });

        // Modal Buscar Producto
        $('#btnBuscarProducto').on('click', function() {
            bootstrap.Modal.getOrCreateInstance(document.getElementById("modalBuscarProducto")).show();
        });

        $('#searchproducto').on('input', function() {
            let search = $(this).val();
            if (search.length < 2) { $('#searchProductoR').html(''); return; }
            $.ajax({
                url: "{{ route('producto.buscarPorCategoria') }}",
                method: 'GET',
                data: { search: search },
                success: function(response) {
                    let tabla = document.createElement('table');
                    tabla.className = 'table table-hover';
                    let html = '<thead class="bg-primary"><tr><th class="text-white">Código</th><th class="text-white">Nombre</th><th class="text-white">Stock</th><th class="text-white">Acción</th></tr></thead><tbody>';
                    if (response.length > 0) {
                        response.forEach(function(p) {
                            html += '<tr><td>' + p.codigo + '</td><td>' + p.nombre + '</td><td>' + p.stock + '</td>' +
                                '<td><button type="button" class="btn btn-sm btn-primary seleccionar-producto" data-id="' + p.id + '">Seleccionar</button></td></tr>';
                        });
                    } else {
                        html += '<tr><td colspan="4" class="text-center">No se encontraron resultados</td></tr>';
                    }
                    html += '</tbody>';
                    tabla.innerHTML = html;
                    $('#searchProductoR').empty().append(tabla);
                }
            });
        });

        $(document).on('click', '.seleccionar-producto', function() {
            ProductoSelect($(this).data('id'));
            let modal = bootstrap.Modal.getInstance(document.getElementById("modalBuscarProducto"));
            if (modal) modal.hide();
        });

        // Escáner físico en campo SKU
        document.getElementById("SKU").addEventListener("keydown", function(e) {
            const now = Date.now();
            const delta = now - lastInputTime;
            lastInputTime = now;

            if (e.key === "Enter") {
                e.preventDefault();
                let sku = this.value.trim();
                if (sku === "") { this.focus(); return; }

                if (delta < 80 || sku.length > 3 || isNaN(sku)) {
                    let cantProcesar = cantidadManualTemporal > 0 ? cantidadManualTemporal : 1;
                    agregarProductoScanner(sku, cantProcesar);
                    cantidadManualTemporal = 0;
                    $("#cantidad").val(1);
                    $("#SKU").val("");
                } else {
                    let num = parseFloat(sku);
                    if (!isNaN(num) && num > 0) {
                        cantidadManualTemporal = parseFloat((cantidadManualTemporal + num).toFixed(2));
                        $("#cantidad").val(cantidadManualTemporal);
                    } else {
                        Swal.fire('Atención', 'Digite una cantidad numérica válida.', 'info');
                    }
                    $("#SKU").val("");
                }
                this.focus();
            }
        });

        // Carga inicial de comprobante y productos si hay pre-venta ($ventacabecera)
        var comprobanteInicial = $('#comprobante_id').val();
        if (comprobanteInicial) {
            $.ajax({
                url: '/compras/detalles/' + comprobanteInicial,
                type: 'GET',
                success: function(response) {
                    var detalles = response.detalles;
                    formulas = []; monto = []; cuenta = []; idcuenta = []; tipo = []; tipoArqueoArr = []; formula = '';
                    $.each(detalles, function(index, detalle) {
                        formulas[index]      = detalle.formula;
                        monto[index]         = detalle.valorminimo;
                        cuenta[index]        = detalle.cuenta_contable_nombre;
                        idcuenta[index]      = detalle.id;
                        tipo[index]          = detalle.Naturaleza;
                        tipoArqueoArr[index] = detalle.tipo_arqueo || 'NO_APLICA';
                        formula              = detalle.formuladoc;
                    });
                    agregarProductoAutomatico();
                }
            });
        } else {
            agregarProductoAutomatico();
        }
    });

    // =========================================================================
    // 6. BÚSQUEDA Y REGISTRO RÁPIDO DE CLIENTES (SIN DUPLICADOS)
    // =========================================================================
    let peticionClienteActiva = null;

    function esBuscadorCliente(inputEl) {
        if (!inputEl || !inputEl.closest('.bs-searchbox')) return false;
        let wrapper = inputEl.closest('.bootstrap-select');
        if (wrapper && wrapper.querySelector('select#cliente_id')) return true;

        let ariaControls = inputEl.getAttribute('aria-controls');
        if (ariaControls) {
            let btnCliente = document.querySelector('button[data-id="cliente_id"]');
            if (btnCliente && btnCliente.getAttribute('aria-owns') === ariaControls) {
                return true;
            }
        }
        return false;
    }

    function reconstruirComboCliente(listaClientes, valorSeleccionado = null) {
        let $select = $('#cliente_id');
        let mapaClientes = new Map();

        $select.find('option').each(function() {
            let v = $(this).val();
            if (v && v !== '') {
                mapaClientes.set(String(v), $(this).text().trim());
            }
        });

        if (listaClientes && listaClientes.length > 0) {
            listaClientes.forEach(function(cliente) {
                let idStr = String(cliente.id);
                let doc = (cliente.persona && cliente.persona.numero_documento) ? cliente.persona.numero_documento : '';
                let nombre = (cliente.persona && cliente.persona.razon_social) ? cliente.persona.razon_social : 'Sin Razón Social';
                mapaClientes.set(idStr, doc + ' - ' + nombre);
            });
        }

        $select.selectpicker('destroy');
        $select.empty();

        mapaClientes.forEach(function(texto, idStr) {
            $select.append('<option value="' + idStr + '">' + texto + '</option>');
        });

        $select.selectpicker();

        if (valorSeleccionado !== null) {
            $select.selectpicker('val', String(valorSeleccionado));
        }
    }

    document.addEventListener('keydown', function(event) {
        if (event.key !== 'Enter' && event.keyCode !== 13) return;
        if (!esBuscadorCliente(event.target)) return;

        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        let searchTerm = event.target.value.trim();
        if (searchTerm === '') return;

        if (peticionClienteActiva) peticionClienteActiva.abort();

        peticionClienteActiva = $.ajax({
            url: "{{ route('client.obtener') }}",
            method: 'GET',
            data: { search: searchTerm },
            success: function(response) {
                if (response && response.length === 1) {
                    let c = response[0];
                    reconstruirComboCliente([c], c.id);
                } else if (response && response.length > 1) {
                    reconstruirComboCliente(response);
                    $('#cliente_id').selectpicker('toggle');
                } else {
                    let btnCliente = document.querySelector('button[data-id="cliente_id"]');
                    if (btnCliente && btnCliente.classList.contains('show')) {
                        btnCliente.click();
                    }

                    let pareceNit = /^[0-9kK\-]+$/.test(searchTerm);
                    $('#nuevo_numero_documento').val(pareceNit ? searchTerm : '');
                    $('#nuevo_razon_social').val(pareceNit ? '' : searchTerm);
                    $('#nuevo_direccion').val('Ciudad');
                    $('#nuevo_telefono').val('');

                    let modalEl = document.getElementById('modalNuevoCliente');
                    if (modalEl) {
                        let modalCliente = bootstrap.Modal.getOrCreateInstance(modalEl);
                        modalCliente.show();
                        setTimeout(() => {
                            if (pareceNit) $('#nuevo_razon_social').trigger('focus');
                            else $('#nuevo_numero_documento').trigger('focus');
                        }, 350);
                    }
                }
            }
        });
    }, true);

    $(document).on('click', '#btnGuardarNuevoCliente', function() {
        let numDoc = $('#nuevo_numero_documento').val().trim();
        let razonSocial = $('#nuevo_razon_social').val().trim();

        if (!numDoc || !razonSocial) {
            Swal.fire('Campos requeridos', 'Ingrese el NIT/CUI y el Nombre o Razón Social.', 'warning');
            return;
        }

        let $btn = $(this);
        $btn.prop('disabled', true).text('Guardando...');

        $.ajax({
            url: "{{ route('clientes.storeRapido') }}",
            method: 'POST',
            data: {
                _token: "{{ csrf_token() }}",
                documento_id: $('#nuevo_documento_id').val(),
                numero_documento: numDoc,
                razon_social: razonSocial,
                direccion: $('#nuevo_direccion').val().trim() || 'Ciudad',
                telefono: $('#nuevo_telefono').val().trim()
            },
            success: function(res) {
                $btn.prop('disabled', false).text('Guardar y Seleccionar');

                if (res.success && res.cliente) {
                    reconstruirComboCliente([{
                        id: res.cliente.id,
                        persona: {
                            numero_documento: res.cliente.numero_documento,
                            razon_social: res.cliente.razon_social
                        }
                    }], res.cliente.id);

                    let modalEl = document.getElementById('modalNuevoCliente');
                    let modalInst = bootstrap.Modal.getInstance(modalEl);
                    if (modalInst) modalInst.hide();

                    showModal('Cliente registrado y seleccionado', 'success');
                }
            },
            error: function(xhr) {
                $btn.prop('disabled', false).text('Guardar y Seleccionar');
                let msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Error al registrar cliente.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });
</script>
@endpush
