@extends('layouts.app')

@section('title','Realizar venta')

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cloudflare.com"></script>
<script src="{{ asset('js/math.js') }}"></script>
<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Realizar Ventasss</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('ventas.index')}}">Ventas</a></li>
        <li class="breadcrumb-item active">Realizar Venta</li>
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

<form id="formVenta" action="{{ route('ventas.store') }}" method="post">
    @csrf
    <div class="container-lg mt-4">
        <div class="row gy-4">

            <!------Venta producto---->
            <div class="col-xl-8">
                <div class="text-white bg-primary p-1 text-center">
                    Detalles de la venta
                </div>
                <div class="p-3 border border-3 border-primary">
                    <div class="row gy-4">

                        <!-----SKU---->
                        <div class="col-sm-4">
                            <label for="SKU" class="form-label">SKU:</label>
                            <input type="text" name="SKU" id="SKU" class="form-control">
                        </div>

                        <!-----Producto---->
                        <div class="col-12">
                            <select name="producto_id" id="producto_id" class="form-control selectpicker" data-live-search="true" data-size="10">
                                <option value="" disabled selected>Selecciona un producto</option>
                                @foreach($productos as $producto)
                                    <option value="{{ $producto->id }}"
                                            data-stock="{{ $producto->stock }}"
                                            data-img="{{ $producto->img_path ?? 'sin-imagen.png' }}"
                                            data-precio="{{ $producto->precio_venta }}"
                                            data-lote="{{ $producto->perecedero == 1 ? ($producto->numero_lote ?? 'N/A') : 'N/A' }}"
                                            data-vence="{{ $producto->perecedero == 1 ? ($producto->fecha_vencimiento ?? 'N/A') : 'N/A' }}"
                                            data-cantidadlote="{{ $producto->perecedero == 1 ? ($producto->cantidad_lote ?? 'N/A') : 'N/A' }}"
                                            data-detalle="{{ $producto->descripcion }}"
                                            data-reglas='@json($producto->reglas_json)'>
                                        {{ $producto->nombre }} - {{ $producto->stock }}
                                    </option>
                                @endforeach
                            </select>

                            <div class="mt-2">
                                <small class="text-primary font-weight-bold" id="info_lote_guia"></small>
                            </div>

                            <button type="button" class="btn btn-primary mt-1" id="btnVerProducto">Ver</button>
                            <button type="button" class="btn btn-primary mt-1" id="btnBuscarProducto">Buscar</button>
                        </div>

                        <!-----Stock--->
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

                        <!-----Precio de venta---->
                        <div class="col-sm-4">
                            <label for="precio_venta" class="form-label">Precio de venta:</label>
                            <input disabled type="number" name="precio_venta" id="precio_venta" class="form-control" step="0.01">
                        </div>

                        <!-----Cantidad---->
                        <div class="col-sm-4">
                            <label for="cantidad" class="form-label">Cantidad:</label>
                            <input type="number" name="cantidad" id="cantidad" class="form-control">
                        </div>

                        <!----Descuento---->
                        <div class="col-sm-4">
                            <label for="descuento" class="form-label">Descuento:</label>
                            <input type="number" name="descuento" id="descuento" class="form-control">
                        </div>

                        <!-----botón para agregar--->
                        <div class="col-12 text-end">
                            <button id="btn_agregar" class="btn btn-primary" type="button">Agregar</button>
                        </div>

                        <!-----Tabla para el detalle de la venta--->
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

                                <!-- Contenedor dinámico para creación manual de partidas de Folio -->
                                <div id="contenedor-dinamico"></div>

                                <!-- Encabezado de control para Maximizar / Minimizar -->
                                <div class="bg-secondary text-white p-2 d-flex justify-content-between align-items-center border-bottom mb-2 mt-3">
                                    <span class="font-weight-bold small">FOLIO CONTABLE (Comprobante)</span>
                                    <button type="button" id="btn-toggle-detalle" class="btn btn-sm btn-light font-weight-bold" style="min-width: 30px; padding: 2px 8px;">+</button>
                                </div>

                                <label id="msj" for="detalle_tbody" class="form-label fw-bold mt-1"></label>

                                <!-- Contenedor colapsable de la tabla contable -->
                                <div id="wrapper-tabla-detalle" class="d-none">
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
                                        <tbody id="detalle_tbody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!--Boton para cancelar venta--->
                        <div class="col-12">
                            <button id="cancelar" type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#exampleModal">
                                Cancelar venta
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-----Datos Generales de la Venta---->
            <div class="col-xl-4">
                <div class="text-white bg-success p-1 text-center">
                    Datos generales
                </div>
                <div class="p-3 border border-3 border-success">
                    <div class="row gy-3">
                        <!--Cliente-->
                        <div class="col-12">
                            <label for="cliente_id" class="form-label">Cliente:</label>
                            <select name="cliente_id" id="cliente_id" class="form-control selectpicker show-tick" data-live-search="true" title="Selecciona" data-size="10">
                                @foreach ($clientes as $item)
                                    <option value="{{$item->id}}">{{$item->persona->numero_documento.'-'.$item->persona->razon_social}}</option>
                                @endforeach
                            </select>
                            @error('cliente_id')
                            <small class="text-danger">{{ '*'.$message }}</small>
                            @enderror
                        </div>

                        <!--Tipo de comprobante-->
                        <div class="col-12">
                            <label for="comprobante_id" class="form-label">Comprobante:</label>
                            <select name="comprobante_id" id="comprobante_id" class="form-control selectpicker" title="Selecciona" data-size="10">
                                @foreach ($comprobantes as $item)
                                    <option value="{{ $item->id }}" @selected($item->defauldoc == 1)>
                                        {{ $item->tipo_comprobante }} {{ $item->defauldoc == 1 ? '(Por defecto)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('comprobante_id')
                                <small class="text-danger">{{ '*'.$message }}</small>
                            @enderror
                        </div>

                        <!--Tipo de Folio-->
                        <div class="col-12">
                            <label class="form-label fw-bold">Tipo de Folio:</label>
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
                        </div>

                        <!--Monto Folio-->
                        <div class="col-sm-6">
                            <label for="MontoFolio" class="form-label">Monto Folio:</label>
                            <input readonly type="number" step="0.01" name="MontoFolio" id="MontoFolio" class="form-control border-success" value="{{ old('MontoFolio', '0') }}">
                        </div>

                        <!--Numero de comprobante-->
                        <div class="col-12">
                            <label for="numero_comprobante" class="form-label">Número de comprobante / Folio:</label>
                            <input readonly type="text" name="numero_comprobante" id="numero_comprobante" class="form-control" value="{{ old('numero_comprobante', '0') }}">
                            @error('numero_comprobante')
                            <small class="text-danger">{{ '*'.$message }}</small>
                            @enderror
                        </div>

                        <!--Numero de factura-->
                        <div class="col-12">
                            <label for="numero_factura" class="form-label">Número de Factura:</label>
                            <input readonly type="text" name="numero_factura" id="numero_factura" class="form-control">
                            @error('numero_factura')
                            <small class="text-danger">{{ '*'.$message }}</small>
                            @enderror
                        </div>

                        <!--Impuesto---->
                        <div class="col-sm-6">
                            <label for="impuesto" class="form-label">Impuesto (IVA):</label>
                            <input readonly type="text" name="impuesto" id="impuesto" class="form-control border-success">
                            @error('impuesto')
                            <small class="text-danger">{{ '*'.$message }}</small>
                            @enderror
                        </div>

                        <!--Fecha--->
                        <div class="col-sm-6">
                            <label for="fecha" class="form-label">Fecha:</label>
                            <input readonly type="date" name="fecha" id="fecha" class="form-control border-success" value="{{ date('Y-m-d') }}">
                            @php
                                $fecha_hora = \Carbon\Carbon::now()->toDateTimeString();
                            @endphp
                            <input type="hidden" name="fecha_hora" value="{{$fecha_hora}}">
                        </div>

                        <!----User--->
                        <input type="hidden" name="user_id" value="{{ auth()->user()->id }}">

                        @can('cobrar-ventadirecta')
                        <div class="col-12 text-center mt-3">
                            <button type="submit" class="btn btn-success" id="guardar">Realizar venta</button>
                        </div>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal para cancelar la venta -->
    <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">Advertencia</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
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

    <!-- Modal búsqueda de producto -->
    <div class="modal fade" id="modalBuscarProducto" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Búsqueda de Producto por categoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <input type="text" name="searchproducto" id="searchproducto" class="form-control mb-3" placeholder="Escriba nombre o categoría...">
                    <div name="searchProductoR" id="searchProductoR"></div>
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
    let promocionesAceptadas = {};
    let cantidadManualTemporal = 0;
    let lastInputTime = Date.now();
    let guardandoVenta = false;
    let bonificacionesElegidas = [];
    let contextoBonificacionActual = null;
    let scanner = null;
    let escaneando = false;
    let timerNitCliente = null;

    const impuesto = 12;

    // =========================================================================
    // 2. AUTOCOMPLETAR DATOS DE PERSONA POR NIT EN MODAL DE CLIENTE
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

    // =========================================================================
    // 3. MOTOR DE REGLAS DE PRECIOS Y PROMOCIONES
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
            let tipo = regla.tipo_regla;
            if (!familiasAgrupadas[tipo]) {
                familiasAgrupadas[tipo] = [];
            }
            familiasAgrupadas[tipo].push(regla);
        });

        $.each(familiasAgrupadas, function(tipoFamilia, listadoReglas) {
            listadoReglas.sort((a, b) => parseInt(b.cantidad_minima, 10) - parseInt(a.cantidad_minima, 10));

            let reglaDominante = null;
            for (let r of listadoReglas) {
                let umbral = (parseInt(r.cantidad_minima, 10) || parseInt(r.cantidad_paso, 10) || 1);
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
                    propuesta.mensaje = `Modificar precio unitario a Q.${propuesta.precioCalculado.toFixed(2)}`;
                } else if (tipoFamilia === 'descuento_fijo') {
                    if (reglaDominante.tipo_beneficio === 'precio_fijo' || reglaDominante.tipo_beneficio === 'precio_fijo_rebajado') {
                        propuesta.precioCalculado = round(beneficio / min);
                        propuesta.mensaje = `Precio Cerrado de paquete: Ajustar precio a Q.${propuesta.precioCalculado.toFixed(2)}`;
                    } else {
                        propuesta.descuentoEfectivoCalculado = (reglaDominante.tipo_beneficio === 'porcentaje')
                            ? round((precioBase * cantNum) * (beneficio / 100))
                            : beneficio;
                        propuesta.mensaje = `Oferta Directa: Restar -Q.${propuesta.descuentoEfectivoCalculado.toFixed(2)} al subtotal`;
                    }
                } else if (tipoFamilia === 'bonificacion') {
                    let paso = parseInt(reglaDominante.cantidad_paso, 10);
                    let factorRegalo = (beneficio > 0) ? parseInt(beneficio, 10) : 1;

                    if (cantNum >= min) {
                        if (!isNaN(paso) && paso > 0) {
                            let bloques = Math.floor(cantNum / paso);
                            propuesta.regalosCalculados = bloques * factorRegalo;
                        } else {
                            propuesta.regalosCalculados = factorRegalo;
                        }
                    }

                    if (propuesta.regalosCalculados > 0) {
                        if (reglaDominante.tipo_beneficio === 'eleccion_libre') {
                            propuesta.modoBonificacion = 'eleccion_libre';
                            propuesta.mensaje = `Bonificación Libre Elección: ${propuesta.regalosCalculados} unidad(es) GRATIS a elegir`;
                        } else if (reglaDominante.producto_bonificacion_id) {
                            propuesta.modoBonificacion = 'producto_fijo';
                            let nombreRegalo = (reglaDominante.producto_bonificado && reglaDominante.producto_bonificado.nombre)
                                ? reglaDominante.producto_bonificado.nombre
                                : 'Producto Bonificado #' + reglaDominante.producto_bonificacion_id;
                            propuesta.mensaje = `Bonificación Cruzada: ${propuesta.regalosCalculados} x ${nombreRegalo} GRATIS`;
                        } else {
                            propuesta.modoBonificacion = 'mismo_producto';
                            propuesta.mensaje = `Bonificación Mismo Producto: ${propuesta.regalosCalculados} unidad(es) GRATIS`;
                        }
                    }
                }

                resultado.propuestasPorFamilia[tipoFamilia] = propuesta;
            }
        });

        return resultado;
    }

    // =========================================================================
    // 4. DOCUMENT READY E INICIALIZACIÓN DE EVENTOS
    $(document).ready(function() {
    // =========================================================================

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

        $('#producto_id').selectpicker();

        setTimeout(function() {
            $('#comprobante_id').trigger('change');
        }, 100);

        document.getElementById("btnVerProducto").addEventListener("click", function() {
            let select = document.getElementById("producto_id");
            let selected = select.selectedOptions[0];
            if (!selected || !selected.value) {
                alert("Seleccione un producto primero");
                return;
            }
            let imagen = selected.dataset.img || 'sin-imagen.png';
            let detalle = selected.dataset.detalle;
            document.getElementById("imgProducto").src = "/storage/productos/" + imagen;
            document.getElementById("detalleProducto").textContent = detalle;
            bootstrap.Modal.getOrCreateInstance(document.getElementById("modalProducto")).show();
        });

        document.getElementById("btnBuscarProducto").addEventListener("click", function() {
            bootstrap.Modal.getOrCreateInstance(document.getElementById("modalBuscarProducto")).show();
        });

        $('#searchproducto').on('input', function () {
            let search = $(this).val();
            if (search.length < 2) {
                $('#searchProductoR').html('');
                return;
            }

            $.ajax({
                url: "{{ route('producto.buscarPorCategoria') }}",
                method: 'GET',
                data: { search: search },
                success: function(response) {
                    let html = `<table class="table table-hover"><thead class="bg-primary"><tr><th class="text-white">Código</th><th class="text-white">Nombre</th><th class="text-white">Stock</th><th class="text-white">Descripción</th><th class="text-white">Acción</th></tr></thead><tbody>`;
                    if (response.length > 0) {
                        response.forEach(function (producto) {
                            html += `<tr><td>${producto.codigo}</td><td>${producto.nombre}</td><td>${producto.stock}</td><td>${escapeHtml(producto.descripcion)}</td><td><button type="button" class="btn btn-sm btn-primary seleccionar-producto" data-id="${producto.id}">Seleccionar</button></td></tr>`;
                        });
                    } else {
                        html += `<tr><td colspan="5" class="text-center">No se encontraron resultados</td></tr>`;
                    }
                    html += `</tbody></table>`;
                    $('#searchProductoR').html(html);
                }
            });
        });

        $(document).on('click', '.seleccionar-producto', function () {
            let idProducto = $(this).data('id');
            ProductoSelect(idProducto);
            let modal = bootstrap.Modal.getInstance(document.getElementById("modalBuscarProducto"));
            if (modal) modal.hide();
        });

        $('#btn_agregar').off('click').on('click', function(e) {
            agregarProducto(e);
        });

        $('#btnCancelarVenta').click(function() {
            cancelarVenta();
        });

        $('#producto_id').change(mostrarValores);

        // Toggle mostrar/ocultar tabla contable
        const btnToggle = document.getElementById("btn-toggle-detalle");
        const wrapperTabla = document.getElementById("wrapper-tabla-detalle");
        if (btnToggle && wrapperTabla) {
            btnToggle.addEventListener("click", function () {
                if (wrapperTabla.classList.contains("d-none")) {
                    wrapperTabla.classList.remove("d-none");
                    btnToggle.textContent = "−";
                } else {
                    wrapperTabla.classList.add("d-none");
                    btnToggle.textContent = "+";
                }
            });
        }

        // Cargar detalles contables del comprobante (respeta modos A, M y F)
        $('#comprobante_id').on('change', function() {
            let modoActual = $('input[name="TipoFolio"]:checked').val() || 'A';
            if (modoActual === 'F') return;

            var comprobanteId = $(this).val();
            if (comprobanteId) {
                $.ajax({
                    url: '/compras/detalles/' + comprobanteId,
                    type: 'GET',
                    success: function(response) {
                        var detalles = response.detalles;
                        $('#detalle_tbody').empty();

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

                        recalcularYRedibujarVenta();
                    },
                    error: function(xhr, status, error) {
                        console.error("Error al cargar los detalles:", error);
                    }
                });
            }
        });

        // Impuesto manual en modo F (nunca mayor al total)
        $('#impuesto').on('input change keyup', function() {
            if ($('input[name="TipoFolio"]:checked').val() === 'F') {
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
                validarBalanceFolioLibre();
            }
        });

        // Sincronizar cambios manuales en montos contables (Modos M y F)
        $(document).on('input change', 'input[name="arraymonto[]"]', function() {
            let idx = $(this).closest('tr').index();
            if (idx >= 0 && idx < monto.length) {
                monto[idx] = parseFloat($(this).val()) || 0;
                validarBalanceFolioLibre();
            }
        });

        disableButtons();
        $('#impuesto').val(impuesto + '%');
    });

    function escapeHtml(text) {
        return $('<div>').text(text).html();
    }
    // =========================================================================
    // 5. MOSTRAR VALORES, GUARDADO AJAX Y CÁLCULOS BASE
    // =========================================================================
    function mostrarValores() {
        let select = document.getElementById('producto_id');
        let option = select.selectedOptions[0];
        if (!option) return;

        let stock = option.getAttribute('data-stock');
        let precio = option.getAttribute('data-precio');

        document.getElementById('stock').value = stock;
        document.getElementById('precio_venta').value = precio;

        let lote = option.getAttribute('data-lote');
        let vence = option.getAttribute('data-vence');
        let cantidadlote = option.getAttribute('data-cantidadlote');

        if (lote && lote !== 'N/A') {
            $('#info_lote_guia').html(`<i class="fas fa-box"></i> SUGERENCIA: Tomar del <b>Lote: ${lote}</b> (Vence: ${vence}) - Cantidad en lote: ${cantidadlote}`);
        } else {
            $('#info_lote_guia').text("");
        }
    }

    function CalcularFormula(formulalocal, montoA) {
        if (!formulalocal || formulalocal === "" || formulalocal === "0") {
            return 0;
        }
        try {
            let expr = String(formulalocal)
                .replace(/(\d+(\.\d+)?)%/g, '($1/100)')
                .replace(/A/g, `(${montoA})`);
            let res = math.evaluate(expr);
            if (typeof res === 'object' && res.hasOwnProperty('value')) {
                res = res.value;
            }
            let numFinal = parseFloat(res);
            if (!isNaN(numFinal)) {
                return parseFloat(numFinal.toFixed(2));
            }
            return 0;
        } catch (error) {
            console.error("Error al evaluar la expresión matemática:", error);
            return 0;
        }
    }

    $('#guardar').on('click', function(e) {
        e.preventDefault();

        if (guardandoVenta) {
            return;
        }

        let modoEnvio = $('input[name="TipoFolio"]:checked').val() || 'A';

        // Validar cuadre del Folio en modos Manual (M) y Folio Manual (F)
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
                Swal.fire('Total no coincide', 'El cuadre del folio (Q. ' + sumaHaber.toFixed(2) + ') debe coincidir con el total de la venta (Q. ' + total.toFixed(2) + ').', 'warning');
                return false;
            }
        }

        if ($('#numero_comprobante').val().trim() === '') {
            $('#numero_comprobante').val('0');
        }

        guardandoVenta = true;
        $(this).prop('disabled', true);

        let formElement = document.getElementById('formVenta');
        let formData = new FormData(formElement);

        $.ajax({
            url: "{{ route('ventas.store') }}",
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
                guardandoVenta = false;
                Swal.fire('¡Éxito!', res.success || 'Venta registrada con éxito.', 'success')
                    .then(() => location.href = "{{ route('ventas.index') }}");
            },
            error: function(xhr) {
                guardandoVenta = false;
                $('#guardar').prop('disabled', false);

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

                Swal.fire({
                    icon: 'error',
                    title: 'Error de Validación',
                    html: mensaje
                });
            }
        });
    });

    // =========================================================================
    // 6. CARRITO DE VENTA, PROMOCIONES Y BONIFICACIONES
    // =========================================================================
    function productoKey(id) {
        return String(id).trim();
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

        let dataProducto = rawValue.split('-');
        let idProducto = String(parseInt(dataProducto[0], 10)).trim();

        let optionActiva = $('#producto_id').find('option:selected');
        let nameProducto = optionActiva.text().split(' - ')[0].trim();

        let cantidadInput = $('#cantidad').val();
        let precioVentaInput = $('#precio_venta').val();
        let stockInput = $('#stock').val();
        let modoActual = $('input[name="TipoFolio"]:checked').val() || 'A';
        var comprobante = document.getElementById('comprobante_id').value;

        if (comprobante === "" && modoActual !== 'F') {
            alert("Por favor, seleccione un comprobante.");
            return false;
        }

        let cantNum = parseInt(cantidadInput, 10);
        let precioBase = parseFloat(precioVentaInput);
        let stockNum = parseInt(stockInput, 10);

        if (isNaN(cantNum) || cantNum <= 0) {
            showModal('Ingrese una cantidad válida mayor a 0');
            return false;
        }

        let indexExiste = producto.indexOf(idProducto);

        if (indexExiste !== -1) {
            let nuevaCantidadTotal = parseInt(Cantidad[indexExiste], 10) + cantNum;
            if (nuevaCantidadTotal > stockNum) {
                showModal('La cantidad acumulada supera el stock disponible');
                return false;
            }
            Cantidad[indexExiste] = nuevaCantidadTotal;
        } else {
            if (cantNum > stockNum) {
                showModal('La cantidad supera el stock disponible');
                return false;
            }
            producto.push(idProducto);
            nombre.push(nameProducto);
            Cantidad.push(cantNum);
            precioventa.push(precioBase);
            Descuento.push(0);
            subtotal.push(0);
            subiva.push(0);
        }

        recalcularYRedibujarVenta();
        limpiarCampos();
    }

    function agregarProductoScanner(sku, cantidadAñadir = 1) {
        var codigoSku = sku;
        if (!codigoSku) return;

        $.ajax({
            url: '/compras/detallesSCAN/' + codigoSku,
            type: 'GET',
            success: function(response) {
                if (!response || response.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'El producto no se encuentra disponible',
                        text: 'Código: ' + codigoSku,
                    });
                    return;
                }

                var detalle = Array.isArray(response) ? response[0] : response;
                let idProducto = String(detalle.producto_id).trim();
                let nameProducto = detalle.producto_nombre ? String(detalle.producto_nombre) : "Producto Sin Nombre";
                let existenciaBase = detalle.existencia || 0;
                let precioVentaBase = parseFloat(detalle.precio_venta) || 0;
                let stockMax = parseInt(existenciaBase, 10);

                let indexExiste = producto.indexOf(idProducto);

                if (indexExiste !== -1) {
                    let cantidadTotalFinal = parseInt(Cantidad[indexExiste], 10) + cantidadAñadir;
                    if (cantidadTotalFinal > stockMax) {
                        Swal.fire('Error', 'No hay suficiente stock disponible para acumular esa cantidad.', 'error');
                        return false;
                    }
                    Cantidad[indexExiste] = cantidadTotalFinal;
                    subtotal[indexExiste] = cantidadTotalFinal * precioVentaBase;
                } else {
                    if (cantidadAñadir > stockMax) {
                        Swal.fire('Error', 'La cantidad solicitada supera el stock disponible.', 'error');
                        return false;
                    }
                    producto.push(productoKey(idProducto));
                    nombre.push(nameProducto.split(' - ')[0].trim());
                    Cantidad.push(cantidadAñadir);
                    precioventa.push(precioVentaBase);
                    Descuento.push(0);
                    subtotal.push(cantidadAñadir * precioVentaBase);
                    subiva.push(0);
                }

                recalcularYRedibujarVenta();
                limpiarCampos();
            },
            error: function(xhr, status, error) {
                console.error("Error en AJAX:", error);
            }
        });
    }

    function recalcularYRedibujarVenta() {
        var tableBody = $('#tabla_detalle_tbody');
        tableBody.empty();

        sumas = 0;
        total = 0;
        cantidadarticulos = 0;
        cont = 0;

        let modoActual = $('input[name="TipoFolio"]:checked').val() || 'A';
        let pausarPorConfirmacion = false;
        let bonificacionesFijasPendientes = [];
        let cuposLibreEleccionActivos = {};

        $.each(producto, function(index, idProd) {
            if (!idProd || idProd === "" || pausarPorConfirmacion) return;

            let idProdStr = String(idProd).trim();
            let cantAcumulada = parseInt(Cantidad[index], 10);
            let precioBase = parseFloat(precioventa[index]);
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
            let botonLibreEleccionHtml = '';
            let reglaIdAplicada = [];

            function inyectarBeneficioAFase(prop) {
                if (prop.reglaId) {
                    reglaIdAplicada.push(prop.reglaId);
                }
                if (prop.precioCalculado < precioUnitarioCascada) {
                    precioUnitarioCascada = prop.precioCalculado;
                }
                descuentosEfectivoCascada += prop.descuentoEfectivoCalculado;

                if (prop.tipo_regla === 'bonificacion' && prop.regalosCalculados > 0) {
                    if (prop.modoBonificacion === 'mismo_producto') {
                        unidadesRegaloMismoProducto = prop.regalosCalculados;
                    } else if (prop.modoBonificacion === 'producto_fijo') {
                        bonificacionesFijasPendientes.push({
                            origenId: idProdStr,
                            reglaId: prop.reglaId,
                            reglaNombre: prop.nombre,
                            productoBonifId: String(prop.producto_bonificacion_id),
                            cantidadRegalo: prop.regalosCalculados
                        });
                    } else if (prop.modoBonificacion === 'eleccion_libre') {
                        let claveCupo = idProdStr + "_" + prop.reglaId;
                        cuposLibreEleccionActivos[claveCupo] = prop.regalosCalculados;

                        let elegidasActuales = bonificacionesElegidas
                            .filter(b => b.claveCupo === claveCupo)
                            .reduce((acc, item) => acc + item.cantidad, 0);

                        let disponibles = prop.regalosCalculados - elegidasActuales;
                        if (disponibles < 0) disponibles = 0;

                        botonLibreEleccionHtml += `
                            <div class="mt-1">
                                <button type="button" class="btn btn-sm btn-success" 
                                    onclick="abrirModalBonificacion('${claveCupo}', '${idProdStr}', '${nameProd.replace(/'/g, "\\'")}', ${prop.regalosCalculados})">
                                    🎁 Elegir Gratis (${disponibles} disp. de ${prop.regalosCalculados})
                                </button>
                            </div>`;
                    }
                }
                tagsPromosAplicadas.push(prop.nombre);
            }

            $.each(analisis.propuestasPorFamilia, function(nombreFamilia, datosPropuesta) {
                if (pausarPorConfirmacion) return false;

                let tokenDecision = idProdStr + "_" + nombreFamilia + "_" + cantAcumulada;

                if (datosPropuesta.requiereConfirmacion === 1) {
                    if (promocionesAceptadas[tokenDecision] === undefined) {
                        pausarPorConfirmacion = true;

                        Swal.fire({
                            title: 'Confirmar Promoción',
                            html: `Se detectó un beneficio para <b>${nameProd}</b>:<br><b>${datosPropuesta.mensaje}</b> (${datosPropuesta.nombre}).<br>¿Desea aplicarlo a la venta?`,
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
            let unidadesACobrarNetas = cantAcumulada - unidadesRegaloMismoProducto;
            if (unidadesACobrarNetas < 0) unidadesACobrarNetas = 0;

            let subtotalCalculadoRenglon = round(unidadesACobrarNetas * precioUnitarioCascada) - descuentosEfectivoCascada;
            if (subtotalCalculadoRenglon < 0) subtotalCalculadoRenglon = 0;

            let descuentoTotalAhorrado = round(costoTotalOrdinarioLista - subtotalCalculadoRenglon);

            subtotal[index] = subtotalCalculadoRenglon;
            Descuento[index] = descuentoTotalAhorrado;
            subiva[index] = (modoActual === 'F') ? 0 : CalcularFormula(formula, subtotalCalculadoRenglon);

            sumas += cantAcumulada;
            total += subtotalCalculadoRenglon;
            cantidadarticulos += cantAcumulada;

            let nombreVisualCelda = nameProd;
            if (tagsPromosAplicadas.length > 0) {
                nombreVisualCelda += ` <small class="text-success d-block fw-bold">✓ Promo: ${tagsPromosAplicadas.join(' + ')}</small>`;
            }
            if (unidadesRegaloMismoProducto > 0) {
                nombreVisualCelda += ` <small class="badge bg-info text-dark">Incluye ${unidadesRegaloMismoProducto} gratis</small>`;
            }
            nombreVisualCelda += botonLibreEleccionHtml;

            let fila = '<tr id="fila' + cont + '">' +
                '<th>' + (cont + 1) + '</th>' +
                '<td><input type="hidden" name="arrayidproducto[]" value="' + idProdStr + '">' +
                    '<input type="hidden" name="arrayregla[]" value="' + (reglaIdAplicada.length > 0 ? reglaIdAplicada.join(',') : '') + '">' + nombreVisualCelda + '</td>' +
                '<td><input type="hidden" name="arraycantidad[]" value="' + cantAcumulada + '">' + cantAcumulada + '</td>' +
                '<td><input type="hidden" name="arrayprecioventa[]" value="' + precioUnitarioCascada + '">' + precioUnitarioCascada.toFixed(2) + '</td>' +
                '<td><input type="hidden" name="arraysubiva[]" value="' + subiva[index] + '">' + subiva[index].toFixed(2) + '</td>' +
                '<td><input type="hidden" name="arraydescuento[]" value="' + descuentoTotalAhorrado + '">' + descuentoTotalAhorrado.toFixed(2) + '</td>' +
                '<td>' + subtotalCalculadoRenglon.toFixed(2) + '</td>' +
                '<td><button class="btn btn-danger btn-sm" type="button" onClick="eliminarProducto(' + index + ')"><i class="fa-solid fa-trash"></i></button></td>' +
                '</tr>';

            tableBody.append(fila);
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
                if (acumulado + b.cantidad > maxPermitido) {
                    b.cantidad = maxPermitido - acumulado;
                }
                acumulado += b.cantidad;
                return b.cantidad > 0;
            });
        });

        $.each(bonificacionesElegidas, function(idxBonif, itemLibre) {
            let descuentoLibre = round(itemLibre.precioLista * itemLibre.cantidad);
            sumas += itemLibre.cantidad;
            cantidadarticulos += itemLibre.cantidad;

            let filaLibre = '<tr class="table-success">' +
                '<th>' + (cont + 1) + '</th>' +
                '<td><input type="hidden" name="arrayidproducto[]" value="' + itemLibre.productoId + '">' +
                '<input type="hidden" name="arrayregla[]" value="' + itemLibre.reglaId + '">' + itemLibre.nombre +
                ' <span class="badge bg-success">🎁 REGALO LIBRE ELECCIÓN</span></td>' +
                '<td><input type="hidden" name="arraycantidad[]" value="' + itemLibre.cantidad + '">' + itemLibre.cantidad + '</td>' +
                '<td><input type="hidden" name="arrayprecioventa[]" value="' + itemLibre.precioLista + '">' + itemLibre.precioLista.toFixed(2) + '</td>' +
                '<td><input type="hidden" name="arraysubiva[]" value="0">0.00</td>' +
                '<td><input type="hidden" name="arraydescuento[]" value="' + descuentoLibre + '">' + descuentoLibre.toFixed(2) + '</td>' +
                '<td>0.00</td>' +
                '<td><button class="btn btn-outline-danger btn-sm" type="button" onClick="quitarBonificacionLibre(' + idxBonif + ')"><i class="fa-solid fa-xmark"></i></button></td>' +
                '</tr>';

            tableBody.append(filaLibre);
            cont++;
        });

        if (modoActual === 'F') {
            let impManual = parseFloat($('#impuesto').val()) || 0;
            if (impManual > total) {
                impManual = total;
                $('#impuesto').val(total.toFixed(2));
            }
            IVA = impManual;
            $('#MontoFolio').val(total.toFixed(2));
        } else {
            IVA = CalcularFormula(formula, total);
            $('#impuesto').val(IVA);
            if (modoActual === 'M') {
                $('#MontoFolio').val(total.toFixed(2));
            }
        }

        $('#sumas').html(sumas);
        $('#total').html(total.toFixed(2));
        $('#inputTotal').val(total);

        sumarArreglos(formulas, monto);
        disableButtons();
    }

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
                `Por la compra de <b>${contextoBonificacionActual.origenNombre}</b>, te quedan <b>${contextoBonificacionActual.disponibles}</b> unidad(es) por elegir.`
            );
            window.renderizarListaProductosBonificacion($('#buscadorBonificacion').val());
        }

        recalcularYRedibujarVenta();
    };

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

        Swal.fire({
            title: '🎁 Seleccionar Producto Gratis (Q0.00)',
            width: '750px',
            html: `
                <div class="alert alert-info py-2 mb-2 text-start" id="infoCupoBonificacion">
                    Por la compra de <b>${origenNombre}</b>, puedes elegir hasta <b>${disponibles} unidad(es)</b> sin costo (Q0.00).
                </div>
                <input type="text" id="buscadorBonificacion" class="form-control mb-2" placeholder="Buscar producto por nombre o código...">
                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle text-start">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th class="text-center">Stock</th>
                                <th class="text-end">Precio Lista</th>
                                <th class="text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyProductosBonificacion"></tbody>
                    </table>
                </div>
            `,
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
            if (texto !== '' && !nombreProd.toLowerCase().includes(texto) && !idProd.includes(texto)) {
                return;
            }

            let cantEnCarrito = 0;
            let idxCarrito = producto.indexOf(idProd);
            if (idxCarrito !== -1) {
                cantEnCarrito += parseInt(Cantidad[idxCarrito], 10) || 0;
            }
            let cantEnRegalos = bonificacionesElegidas
                .filter(b => b.productoId === idProd)
                .reduce((acc, item) => acc + item.cantidad, 0);

            let stockRealDisponible = stock - cantEnCarrito - cantEnRegalos;
            if (stockRealDisponible <= 0) return;

            encontrados++;
            tbody.append(`
                <tr>
                    <td>${nombreProd}</td>
                    <td class="text-center"><span class="badge bg-secondary">${stockRealDisponible}</span></td>
                    <td class="text-end">Q.${precio.toFixed(2)}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-success" 
                            onclick="seleccionarProductoBonificacion('${idProd}', '${nombreProd.replace(/'/g, "\\'")}', ${precio}, ${stockRealDisponible})">
                            + Elegir 1
                        </button>
                    </td>
                </tr>
            `);
        });

        if (encontrados === 0) {
            tbody.append('<tr><td colspan="4" class="text-center text-muted">No hay productos con stock disponible</td></tr>');
        }
    };

    window.quitarBonificacionLibre = function(idxBonif) {
        bonificacionesElegidas.splice(idxBonif, 1);
        recalcularYRedibujarVenta();
    };

    function ProductoSelect(idProducto) {
        $('#producto_id').selectpicker('val', idProducto.toString());
        $('#producto_id').trigger('change');
    }

    function eliminarProducto(indice) {
        producto.splice(indice, 1);
        nombre.splice(indice, 1);
        Cantidad.splice(indice, 1);
        precioventa.splice(indice, 1);
        Descuento.splice(indice, 1);
        subtotal.splice(indice, 1);
        subiva.splice(indice, 1);

        recalcularYRedibujarVenta();
    }

    function cancelarVenta() {
        $('#tabla_detalle_tbody').empty();
        $('#detalle_tbody').empty();
        promocionesAceptadas = {};
        bonificacionesElegidas = [];

        let fila = '<tr><th></th><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
        $('#tabla_detalle_tbody').append(fila);

        cont = 0; subtotal = []; sumas = 0; IVA = 0; total = 0;
        producto = []; nombre = []; Cantidad = []; precioventa = []; Descuento = [];
        idcuenta = []; cuenta = []; monto = []; tipo = []; tipoArqueoArr = [];

        $('#sumas').html(0);
        $('#total').html(0);
        $('#impuesto').val(impuesto + '%');
        $('#MontoFolio').val('0');
        $('#inputTotal').val(0);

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
    }

    function showModal(message, icon = 'error') {
        Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        }).fire({ icon: icon, title: message });
    }

    function round(num, decimales = 2) {
        var signo = (num >= 0 ? 1 : -1);
        num = Math.abs(num);
        let factor = Math.pow(10, decimales);
        return signo * (Math.round(num * factor) / factor);
    }

    // =========================================================================
    // 7. GESTIÓN DE FOLIO CONTABLE (MODOS A / M / F)
    // =========================================================================
    function sumarArreglos(arr1, arr2) {
        let modoActual = $('input[name="TipoFolio"]:checked').val() || 'A';
        if (modoActual === 'F') {
            validarBalanceFolioLibre();
            return;
        }

        let resultados = [];
        var tableBody = $('#detalle_tbody');
        tableBody.empty();
        let esManual = (modoActual === 'M');

        for (let i = 0; i < arr1.length; i++) {
            let res = arr1[i] ? CalcularFormula(arr1[i], total) : (parseFloat(monto[i]) || 0);
            arr2[i] = res;
            resultados.push(res);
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
                '</td>' +
                '<td>' + (cuenta[index] || 'Cuenta Contable') + '</td>' +
                '<td class="small-text">' + (formulas[index] || 'N/A') + '</td>' +
                '<td><input name="arraymonto[]" type="number" step="0.01" class="form-control form-control-sm" value="' + resultados[index] + '" ' + (esManual ? '' : 'readonly') + '></td>' +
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

        if (esManual) {
            $('#MontoFolio').val(total.toFixed(2));
            validarBalanceFolioLibre();
        }
        return resultados;
    }

    $(document).on('change', 'input[name="TipoFolio"]', function() {
        let modo = $(this).val();
        $('#detalle_tbody').empty();
        $('#contenedor-dinamico').empty();
        formulas = []; monto = []; cuenta = []; idcuenta = []; tipo = []; tipoArqueoArr = [];

        if (modo === 'A') {
            $('#impuesto, #MontoFolio, #numero_comprobante').prop('readonly', true);
            $('#impuesto').attr('type', 'text');
            if ($('#comprobante_id').val()) $('#comprobante_id').trigger('change');
        } else if (modo === 'M') {
            $('#impuesto').prop('readonly', true).attr('type', 'text');
            $('#MontoFolio, #numero_comprobante').prop('readonly', false);
            $('#wrapper-tabla-detalle').removeClass('d-none');
            $('#btn-toggle-detalle').text('−');
            if ($('#comprobante_id').val()) $('#comprobante_id').trigger('change');
        } else if (modo === 'F') {
            $('#MontoFolio, #numero_comprobante').prop('readonly', false);
            $('#impuesto').prop('readonly', false).attr('type', 'number').attr('step', '0.01').val('0');
            $('#wrapper-tabla-detalle').removeClass('d-none');
            $('#btn-toggle-detalle').text('−');

            IVA = 0;
            formula = '';
            if (total > 0) $('#MontoFolio').val(total.toFixed(2));

            const nuevoDiv = crearNuevoDiv();
            contenedor.appendChild(nuevoDiv);
            $(nuevoDiv).find('.selectpicker').selectpicker('destroy').selectpicker({
                noneResultsText: 'No se encontró: {0}'
            }).selectpicker('val', '');
        }
    });

    function crearNuevoDiv() {
        const nuevoDiv = document.createElement('div');
        nuevoDiv.className = 'card p-3 mb-3 bg-light boundary-cc-block';
        let fila = $('<div class="row"></div>');

        let selectCuenta = $('<select name="cuentacontable_id" class="form-control selectpicker" data-live-search="true" data-size="5" title="Busque una Cuenta Contable aquí"></select>');
        const cuentasDisponibles = @json($cuentasContables ?? []);
        cuentasDisponibles.forEach(item => {
            selectCuenta.append($('<option></option>').val(item.id).text((item.formula ? item.formula + ' - ' : '') + (item.nombre || '')));
        });

        fila.append($('<div class="col-12 mb-2"></div>').append(selectCuenta));
        fila.append('<div class="col-12 mb-2"><select name="Naturaleza" class="form-control selectpicker" title="Elija Naturaleza"><option value="D">Debe</option><option value="H">Haber</option></select></div>');
        fila.append('<div class="col-md-4 mb-2"><label class="form-label">Valor Mínimo:</label><input type="number" name="valorminimo" class="form-control" step="0.01" value="0"></div>');
        fila.append(
            '<div class="col-md-8 mb-2"><label class="form-label fw-bold">Tipo Arqueo (Repercusión en Caja):</label>' +
            '<select name="tipo_arqueo" class="form-select">' +
                '<option value="NO_APLICA" selected>No aplica (Ingresos, IVA, Inventario)</option>' +
                '<option value="CE">CE - Efectivo Físico (Caja General / Chica)</option>' +
                '<option value="VO">VO - Otros Medios (POS / Bancos)</option>' +
                '<option value="CC">CC - Ventas al Crédito (Clientes)</option>' +
                '<option value="CH">CH - Cheques</option>' +
                '<option value="VA">VA - Vales / Retenciones</option>' +
                '<option value="OG">OG - Otros Gastos / Salidas</option>' +
                '<option value="D">D - Descuentos / Diferencias</option>' +
            '</select></div>'
        );
        fila.append('<div class="col-12 text-end"><button onclick="ejecutarAdicionDinamicaCC(this)" class="btn btn-primary" type="button">Agregar</button></div>');

        $(nuevoDiv).append(fila);
        return nuevoDiv;
    }

    function ejecutarAdicionDinamicaCC(boton) {
        let $bloque = $(boton).closest('.boundary-cc-block');
        let idDoc   = $bloque.find('select[name="cuentacontable_id"]').val();
        let nomDoc  = $bloque.find('select[name="cuentacontable_id"] option:selected').text().trim();
        let nat     = $bloque.find('select[name="Naturaleza"]').val();
        let arqueo  = $bloque.find('select[name="tipo_arqueo"]').val() || 'NO_APLICA';
        let valM    = parseFloat($bloque.find('input[name="valorminimo"]').val()) || 0;

        if (!idDoc || !nat || valM <= 0) {
            alert("Seleccione Cuenta, Naturaleza y un Monto mayor a cero.");
            return false;
        }

        let i = idcuenta.length;
        idcuenta[i] = idDoc; cuenta[i] = nomDoc; monto[i] = valM; tipo[i] = nat; tipoArqueoArr[i] = arqueo;

        construirsumarCC(idcuenta);
        validarBalanceFolioLibre();

        $bloque.find('input[name="valorminimo"]').val(0);
        $bloque.find('select[name="cuentacontable_id"], select[name="Naturaleza"]').selectpicker('val', '');
        $bloque.find('select[name="tipo_arqueo"]').val('NO_APLICA');
    }

    function construirsumarCC(arr) {
        var tableBody = $('#detalle_tbody');
        tableBody.empty();
        $.each(arr, function(index) {
            let arqueoVal   = tipoArqueoArr[index] || 'NO_APLICA';
            let arqueoTexto = (arqueoVal === 'NO_APLICA') ? 'No aplica' : arqueoVal;
            let badgeClase  = (arqueoVal === 'NO_APLICA') ? 'bg-secondary' : 'bg-success';

            tableBody.append(
                '<tr id="filaCC' + index + '">' +
                    '<td></td>' +
                    '<td><input name="idcuenta[]" type="hidden" value="' + idcuenta[index] + '"><input name="arrayidcuenta[]" type="hidden" value="' + idcuenta[index] + '"></td>' +
                    '<td>' + cuenta[index] + '</td>' +
                    '<td class="small-text">N/A</td>' +
                    '<td><input name="arraymonto[]" type="number" step="0.01" class="form-control form-control-sm" value="' + monto[index] + '"></td>' +
                    '<td><input name="arraytipomovimiento[]" type="text" class="form-control form-control-sm" value="' + tipo[index] + '" readonly></td>' +
                    '<td><input name="arraytipo_arqueo[]" type="hidden" value="' + arqueoVal + '"><span class="badge ' + badgeClase + '">' + arqueoTexto + '</span></td>' +
                    '<td><button class="btn btn-danger btn-sm" type="button" onClick="eliminarCC(' + index + ')"><i class="fa-solid fa-trash"></i></button></td>' +
                '</tr>'
            );
        });
    }

    function eliminarCC(indice) {
        idcuenta.splice(indice, 1); cuenta.splice(indice, 1); monto.splice(indice, 1); tipo.splice(indice, 1); tipoArqueoArr.splice(indice, 1);
        construirsumarCC(idcuenta);
        validarBalanceFolioLibre();
    }

    function validarBalanceFolioLibre() {
        let debe = 0, haber = 0;
        for (let i = 0; i < idcuenta.length; i++) {
            if (tipo[i] === "D") debe += Number(monto[i]);
            if (tipo[i] === "H") haber += Number(monto[i]);
        }
        let msg = document.getElementById("msj");
        if (!msg) return;

        if (round(haber) !== round(debe)) {
            msg.textContent = "⚠️ Los montos Debe y Haber sumados deben de coincidir.";
            msg.style.color = "red";
        } else if (round(haber) !== round(total)) {
            msg.textContent = "⚠️ Los montos Debe y Haber sumados deben de coincidir con el Total de la venta (Q. " + total.toFixed(2) + ").";
            msg.style.color = "red";
        } else {
            msg.textContent = "✅ Folio cuadrado correctamente.";
            msg.style.color = "green";
        }
    }

    // =========================================================================
    // 8. ESCÁNER FÍSICO, CÁMARA Y REGISTRO RÁPIDO DE CLIENTES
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

            if (isScanner || sku.length > 3 || isNaN(sku)) {
                let cantidadAProcesar = cantidadManualTemporal > 0 ? cantidadManualTemporal : 1;
                agregarProductoScanner(sku, cantidadAProcesar);
                cantidadManualTemporal = 0;
                $("#cantidad").val(1);
                $("#descuento").val(0);
                $("#SKU").val("");
                this.focus();
            } else {
                let numeroIngresado = parseFloat(sku);
                if (!isNaN(numeroIngresado) && numeroIngresado > 0) {
                    let sumaTemporal = cantidadManualTemporal + numeroIngresado;
                    cantidadManualTemporal = parseFloat(sumaTemporal.toFixed(2));
                    $("#cantidad").val(cantidadManualTemporal);
                } else {
                    Swal.fire('Atención', 'Para ingresar una cantidad manual, digite un número válido.', 'info');
                }
                $("#SKU").val("");
                this.focus();
            }
        }
    });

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
                StopScanner();
                agregarProductoScanner(codigo.trim(), 1);
            },
            () => {}
        ).catch(() => {
            escaneando = false;
            scanner = null;
        });
    }

    function StopScanner() {
        if (!scanner || !escaneando) return;
        scanner.stop()
        .then(() => {
            escaneando = false;
            scanner = null;
        })
        .catch(err => console.error("Error al detener:", err));
    }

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
