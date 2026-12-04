@extends('layouts.app')

@section('title','Cierre Venta Móvil')

@push('css')
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/math.js') }}"></script>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">

<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>

<style>
    body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; }
    .header { background: #2fa4c7; color: white; padding: 15px; text-align: center; font-size: 20px; font-weight: bold; }
    .container { padding: 10px; }
.card-pedido { background: #c3ffda; border-radius: 15px; padding: 15px; margin-bottom: 15px; border: 2px solid #01763d; position: relative; transition: all 0.25s ease; }
.card-pedido-devuelto { background: #ffe5e5 !important; border: 2px solid #dc3545 !important; opacity: 0.85; position: relative; }
.card-prod { background: #e9ecef; border-radius: 15px; padding: 15px; margin-bottom: 15px; border: 2px solid #6c757d; position: relative; transition: all 0.25s ease; }
.card-prod-activo { background: #c3ffda !important; border: 2px solid #01763d !important; border-radius: 15px; padding: 15px; margin-bottom: 15px; position: relative; }

    .card-bt { background: #c1d4ff; border-radius: 15px; padding: 15px; margin-bottom: 15px; border: 2px solid #240ef0; display: flex; justify-content: center; align-items: center; gap: 10px; }
    .title { font-weight: bold; padding-right: 120px; }
    .price { color: #333; margin-top: 5px; font-size: 0.9rem; }
    .controls { position: absolute; right: 12px; top: 15px; display: flex; align-items: center; background: #fff; border-radius: 25px; padding: 2px; border: 1px solid #ccc; }
    .btn-circle { width: 34px; height: 34px; border-radius: 50%; border: none; background: #f2a100; color: white; font-size: 18px; font-weight: bold; cursor: pointer; }
    .qty { font-weight: bold; width: 45px; text-align: center; border: none; background: transparent; }
    .fab-enviar { position: fixed; bottom: 90px; right: 20px; background: #28a745; width: 60px; height: 60px; border-radius: 50%; color: white; font-size: 26px; border: none; cursor: pointer; box-shadow: 0 4px 10px rgba(0,0,0,0.3); z-index: 9999; }
    .fab-search { position: fixed; bottom: 20px; right: 20px; background: #2fa4c7; width: 60px; height: 60px; border-radius: 50%; color: white; font-size: 26px; border: none; cursor: pointer; box-shadow: 0 4px 10px rgba(0,0,0,0.3); z-index: 9999; }
    h6 { color: #555; font-size: 13px; margin: 4px 0; }
</style>
@endpush

@section('content')
@include('layouts.partials.alert')

<div class="header">
    Confirmación y Cierre de Venta #{{ $idventa }}
</div>

<div class="container">
    <div class="card-bt">
        <button type="button" onclick="iniciarScanner('qr')" class="btn btn-success btn-sm fw-bold">QR</button>
        <button type="button" onclick="iniciarScanner('barra')" class="btn btn-light btn-sm fw-bold border">Barra</button>
        <button type="button" onclick="StopScanner()" class="btn btn-danger btn-sm">Detener</button>
    </div>
    <div id="reader" style="width:100%"></div>

    <form id="CCformVenta" action="{{ route('CCvent.CCstoremobile') }}" method="POST">
        @csrf
        <input type="hidden" name="idventa" id="idventa" value="{{ $idventa }}">
        <input type="hidden" name="cliente_id" id="cliente_id" value="{{ $cliente_id }}">
        <input type="hidden" name="user_id" value="{{ auth()->user()->id }}">
        <input type="hidden" name="comprobante_id" id="inputDocumento">

        <h5 class="fw-bold text-success mt-2">Productos pedidos para confirmación</h5>
        <div id="contenedor-pedidos">
            @foreach ($ventacabecera as $item)
                @php
                    $esObsequioPrevio = !empty($item->producto_origen_id) && $item->subtotal <= 0;
                    // Stock máximo disponible = existencia actual en bodega + lo que ya tenía reservado este pedido
                    $stockMaxConfirmacion = (int)$item->stock + (int)$item->cantidad;
                @endphp
                <div class="card-pedido item-venta-card"
                     data-tipo="pedido"
                     data-precio="{{ $item->precio_venta }}"
                     data-id="{{ $item->id }}"
                     data-codigo="{{ $item->codigo }}"
                     data-nombre="{{ $item->nombre }}"
                     data-stock="{{ $stockMaxConfirmacion }}"
                     data-cantidad-pedida="{{ $item->cantidad }}"
                     data-descuento-inicial="{{ $item->descuento }}"
                     data-regla-inicial="{{ $item->fkRegla ?? '' }}"
                     data-origen-inicial="{{ $item->producto_origen_id ?? '' }}"
                     data-reglas='@json($item->reglas_json ?? [])'
                     id="producto-{{ $item->id }}">

                    <div class="title">{{ $item->nombre . " - " . $item->codigo }}</div>
                    @if($esObsequioPrevio)
                        <span class="badge bg-success mb-1">🎁 Obsequio asignado en preventa</span>
                    @endif

                    <div class="price">
                        Precio: Q<span class="precio">{{ number_format($item->precio_venta, 2) }}</span>
                        <span class="precio-promo-visual ms-1"></span>
                    </div>

                    <input type="hidden" name="arrayPrecioVenta[]" class="input-precio-venta-final" value="{{ $item->precio_venta }}">
                    <input type="hidden" name="arrayidproducto[]" value="{{ $item->id }}">
                    <input type="hidden" name="arrayregla[]" class="input-regla-fila" value="{{ $item->fkRegla ?? '' }}">
                    <input type="hidden" name="arrayproducto_origen[]" class="input-origen-fila" value="{{ $item->producto_origen_id ?? '' }}">

                    <div class="small text-muted">{{ $item->descripcion }}</div>
                    <h6>Existencia bodega: {{ $item->stock }} | Pedido original: <b>{{ $item->cantidad }}</b></h6>

                    <!-- Indicador dinámico de devolución / diferencia -->
                    <div class="info-devolucion-fila small fw-bold text-danger mt-1 d-none"></div>
                    <div class="contenedor-promo-tag-fila my-1"></div>

                    <div class="controls">
                        <button type="button" class="btn-circle btn-minus">-</button>
                        <input type="number" class="qty" name="arraycantidad[]" value="{{ $item->cantidad }}" min="0" max="{{ $stockMaxConfirmacion }}">
                        <button type="button" class="btn-circle btn-plus">+</button>
                    </div>

                    <div class="price mt-2">
                        Descuento Q.
                        <input type="number" step="0.01" class="descuento form-control form-control-sm d-inline-block w-auto" name="arrayDescuento[]" value="{{ $item->descuento }}" min="0">
                    </div>

                    <div class="price border-top pt-1 mt-1 d-flex justify-content-between">
                        <span class="text-muted small">Lista: Q.<span class="subtotal-lista">{{ number_format($item->precio_venta * $item->cantidad, 2) }}</span></span>
                        <span>Subtotal: <strong>Q.<span class="subtotal">{{ number_format($item->subtotal, 2) }}</span></strong></span>
                        <input class="subtotalinput" type="hidden" name="Subtotal[]" value="{{ $item->subtotal }}">
                    </div>
                </div>
            @endforeach
        </div>
        <h5 class="fw-bold text-secondary mt-4">Productos no vendidos</h5>
        <div id="contenedor-productos-pos">
            @foreach ($productos as $item)
                <div class="card-prod item-venta-card"
                     data-tipo="nuevo"
                     data-precio="{{ $item->precio_venta }}"
                     data-id="{{ $item->id }}"
                     data-codigo="{{ $item->codigo }}"
                     data-nombre="{{ $item->nombre }}"
                     data-stock="{{ $item->stock }}"
                     data-cantidad-pedida="0"
                     data-descuento-inicial="0"
                     data-regla-inicial=""
                     data-origen-inicial=""
                     data-reglas='@json($item->reglas_json ?? [])'
                     id="producto-{{ $item->id }}">

                    <div class="title">{{ $item->nombre . " - " . $item->codigo }}</div>
                    <div class="price">
                        Precio: Q<span class="precio">{{ number_format($item->precio_venta, 2) }}</span>
                        <span class="precio-promo-visual ms-1"></span>
                    </div>

                    <input type="hidden" name="arrayPrecioVenta[]" class="input-precio-venta-final" value="{{ $item->precio_venta }}">
                    <input type="hidden" name="arrayidproducto[]" value="{{ $item->id }}">
                    <input type="hidden" name="arrayregla[]" class="input-regla-fila" value="">
                    <input type="hidden" name="arrayproducto_origen[]" class="input-origen-fila" value="">

                    <div class="small text-muted">{{ $item->descripcion }}</div>
                    <h6>Existencia: {{ $item->stock }}</h6>

                    <div class="contenedor-promo-tag-fila my-1"></div>

                    <div class="controls">
                        <button type="button" class="btn-circle btn-minus">-</button>
                        <input type="number" class="qty" name="arraycantidad[]" value="0" min="0" max="{{ $item->stock }}">
                        <button type="button" class="btn-circle btn-plus">+</button>
                    </div>

                    <div class="price mt-2">
                        Descuento Q.
                        <input type="number" step="0.01" class="descuento form-control form-control-sm d-inline-block w-auto" name="arrayDescuento[]" value="0" min="0">
                    </div>

                    <div class="price border-top pt-1 mt-1 d-flex justify-content-between">
                        <span class="text-muted small">Lista: Q.<span class="subtotal-lista">0.00</span></span>
                        <span>Subtotal: <strong>Q.<span class="subtotal">0.00</span></strong></span>
                        <input class="subtotalinput" type="hidden" name="Subtotal[]" value="0">
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Resumen Total con Cálculo de Devoluciones -->
        <div class="card bg-dark text-white p-3 mt-3 mb-5 border-0 rounded-3">
            <div class="d-flex justify-content-between mb-1 small text-white-50">
                <span>Pedido Original:</span>
                <span>Q<span id="lbl_total_pedido_original">0.00</span></span>
            </div>
            <div class="d-flex justify-content-between mb-1 small text-danger fw-bold">
                <span>Total Devuelto (Diferencia):</span>
                <span>-Q<span id="lbl_total_devuelto">0.00</span> (<span id="lbl_unidades_devueltas">0</span> u.)</span>
            </div>
            <div class="d-flex justify-content-between mb-1 small text-success fw-bold">
                <span>Descuentos / Promos Aplicadas:</span>
                <span>-Q<span id="lbl_descuento_movil">0.00</span></span>
            </div>
            <div class="d-flex justify-content-between align-items-center fs-5 border-top border-secondary pt-2">
                <span class="fw-bold text-warning">Total a Cobrar:</span>
                <span style="font-weight: 900;">Q<span id="totalGeneral">0.00</span></span>
            </div>
            <input type="hidden" class="TotalGeneral" name="TotalGeneral" value="0">
            <input type="hidden" name="TotalDevuelto" id="inputTotalDevuelto" value="0">
        </div>

        <button type="button" class="fab-enviar" data-bs-toggle="modal" data-bs-target="#modalDocumento" title="Cerrar y Facturar">💾</button>

        <!-- Modal Seleccionar Comprobante -->
        <div class="modal fade" id="modalDocumento" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title">Seleccionar documento de cierre</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label fw-bold">Tipo de documento:</label>
                        <select id="documento_id" class="form-select">
                            <option value="">Seleccione...</option>
                            @foreach($comprobantes as $c)
                                <option value="{{ $c->id }}" @selected($c->defauldoc == 1)>
                                    {{ $c->nombre ?? $c->tipo_comprobante }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" id="btnConfirmarCierre" class="btn btn-success" onclick="confirmarGuardar(this)">Confirmar y Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Botón Buscar -->
<button type="button" class="fab-search" data-bs-toggle="modal" data-bs-target="#modalBuscar" title="Buscar Producto">🔍</button>

<!-- Modal Buscar Producto -->
<div class="modal fade" id="modalBuscar" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable modal-sm">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white py-2">
                <h5 class="modal-title fs-6">Buscar producto</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="buscarInput" class="form-control form-control-sm mb-2" placeholder="Buscar...">
                <div id="resultados" class="list-group gap-1"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Elegir Bonificación Libre -->
<div class="modal fade" id="modalElegirBonificacion" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable modal-sm">
        <div class="modal-content border-success">
            <div class="modal-header bg-success text-white py-2">
                <h6 class="modal-title fs-6">🎁 Elegir Obsequio (<span id="lbl-cupo-bonif">1</span> disp.)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="buscarBonifInput" class="form-control form-control-sm mb-2" placeholder="Filtrar producto de regalo...">
                <div id="listaProductosBonif" class="list-group gap-1 small"></div>
            </div>
        </div>
    </div>
</div>
@endsection
@push('js')
<script>
    let promocionesAceptadas = {};
    let scanner = null;
    let escaneando = false;
    let cargandoInicialCierre = true;
    let guardandoCierre = false;
    let bonificacionesFijasActivas = {};
    let bonificacionesLibresElegidas = [];
    let reglaActivaParaElegir = null;
    let temporizadorReordenamientoCierre = null;
    function round(num, decimales = 2) {
        var signo = (num >= 0 ? 1 : -1);
        num = num * signo;
        if (decimales === 0) return signo * Math.round(num);
        num = num.toString().split('e');
        num = Math.round(+(num[0] + 'e' + (num[1] ? (+num[1] + decimales) : decimales)));
        num = num.toString().split('e');
        return signo * (num[0] + 'e' + (num[1] ? (+num[1] - decimales) : -decimales));
    }

    function crearInputOcultoMovil(nombreCampo, claseCss, valor) {
        let inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = nombreCampo;
        inp.className = claseCss;
        inp.value = valor;
        return inp;
    }

    // Envío AJAX sin recarga si ocurre un error en el cierre
    function confirmarGuardar(btnElement) {
        if (guardandoCierre) return;

        let form = document.getElementById("CCformVenta");
        let documento = document.getElementById("documento_id").value;

        if (!documento) {
            Swal.fire('Atención', 'Seleccione un tipo de documento para facturar.', 'warning');
            return;
        }

        document.getElementById("inputDocumento").value = documento;

        let btn = btnElement || document.getElementById("btnConfirmarCierre");
        guardandoCierre = true;
        btn.disabled = true;
        btn.innerText = "Guardando...";

        let formData = new FormData(form);

        fetch("{{ route('CCvent.CCstoremobile') }}", {
            method: "POST",
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                "Accept": "application/json"
            },
            body: formData
        })
        .then(async response => {
            const contentType = response.headers.get("content-type") || "";
            if (contentType.includes("application/json")) {
                const data = await response.json();
                if (!response.ok || data.success === false) {
                    throw new Error(data.message || data.error || "Error al procesar el cierre de venta.");
                }
                return data;
            } else {
                // Si el controlador respondió con redirect normal (status 200 tras seguir redirect)
                if (response.redirected) {
                    window.location.href = response.url;
                    return null;
                }
                throw new Error("Respuesta inesperada del servidor al guardar el cierre.");
            }
        })
        .then(data => {
            if (!data) return;
            Swal.fire({
                icon: 'success',
                title: '¡Venta Cerrada!',
                text: data.message || 'El documento fue contabilizado correctamente.',
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                // En la vista Blade:
            window.location.href = data.redirect_to || "{{ route('piloto.despacho') }}";

            });
        })
        .catch(error => {
            // Mantiene intactas las cantidades confirmadas, devueltas y obsequios sin recargar
            guardandoCierre = false;
            btn.disabled = false;
            btn.innerText = "Confirmar y Cerrar";

            let modalEl = document.getElementById('modalDocumento');
            let modalInst = bootstrap.Modal.getInstance(modalEl);
            if (modalInst) modalInst.hide();

            Swal.fire({
                icon: 'error',
                title: 'Error al Cerrar Venta',
                text: error.message
            });
        });
    }

    // Delegación global de botones +, - y escritura manual en .qty / .descuento
    document.addEventListener("click", function(e) {
        let btnPlus = e.target.closest(".btn-plus");
        let btnMinus = e.target.closest(".btn-minus");
        if (!btnPlus && !btnMinus) return;

        e.preventDefault();
        let card = e.target.closest(".item-venta-card");
        if (!card) return;

        let qtyInput = card.querySelector(".qty");
        let stockMaximo = parseInt(card.getAttribute("data-stock"), 10) || 0;
        let currentVal = parseInt(qtyInput.value || 0, 10);

        if (btnPlus) {
            if (currentVal >= stockMaximo) {
                showToastAlarma("Stock insuficiente. Máximo disponible: " + stockMaximo + " u.");
                qtyInput.value = stockMaximo;
                return;
            }
            qtyInput.value = currentVal + 1;
        } else if (btnMinus) {
            qtyInput.value = (currentVal - 1) < 0 ? 0 : (currentVal - 1);
        }

        ejecutarCalculoCierreCard(card, false);
    });

    document.addEventListener("input", function(e) {
        if (e.target.classList.contains("qty")) {
            let card = e.target.closest(".item-venta-card");
            if (!card) return;

            let stockMaximo = parseInt(card.getAttribute("data-stock"), 10) || 0;
            let currentVal = parseInt(e.target.value || 0, 10);

            if (currentVal > stockMaximo) {
                showToastAlarma("Se ajustó al stock máximo de " + stockMaximo + " u.");
                e.target.value = stockMaximo;
            } else if (currentVal < 0) {
                e.target.value = 0;
            }
            ejecutarCalculoCierreCard(card, false);
        } else if (e.target.classList.contains("descuento")) {
            let card = e.target.closest(".item-venta-card");
            if (card) ejecutarCalculoCierreCard(card, true);
        }
    });

    function showToastAlarma(mensaje) {
        Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: mensaje, showConfirmButton: false, timer: 2500 });
    }

    function agregarProducto(idProducto) {
        let card = document.getElementById('producto-' + idProducto)
            || document.querySelector('[data-id="' + idProducto + '"]')
            || document.querySelector('[data-codigo="' + idProducto + '"]');

        if (!card) {
            showToastAlarma("El producto no se encuentra en la lista.");
            return;
        }

        card.scrollIntoView({ behavior: "smooth", block: "center" });
        card.style.border = "3px solid #00c853";
        setTimeout(() => { card.style.border = ""; }, 1500);

        let qtyInput = card.querySelector(".qty");
        let stockMax = parseInt(card.getAttribute("data-stock"), 10) || 0;
        let actual = parseInt(qtyInput.value || 0, 10);

        if (actual >= stockMax) {
            showToastAlarma("Ya alcanzaste el stock máximo de " + stockMax + " u.");
            return;
        }

        qtyInput.value = actual + 1;
        ejecutarCalculoCierreCard(card, false);

        let modalEl = document.getElementById('modalBuscar');
        let modalInst = bootstrap.Modal.getInstance(modalEl);
        if (modalInst) modalInst.hide();
    }

    let timeoutBuscador = null;
    document.getElementById("buscarInput")?.addEventListener("keyup", function() {
        clearTimeout(timeoutBuscador);
        let texto = this.value.trim();
        timeoutBuscador = setTimeout(() => {
            if (texto.length < 2) { document.getElementById("resultados").innerHTML = ""; return; }
            fetch("{{ route('vent.buscarmobile') }}?texto=" + encodeURIComponent(texto))
                .then(res => res.json())
                .then(data => {
                    let html = "";
                    data.forEach(p => {
                        html += '<button type="button" onclick="agregarProducto(' + p.id + ')" class="list-group-item list-group-item-action text-start p-2">' +
                            '<div class="fw-bold text-dark small">' + p.nombre + '</div>' +
                            '<small class="text-primary fw-bold">Q ' + parseFloat(p.precio_venta).toFixed(2) + '</small></button>';
                    });
                    document.getElementById("resultados").innerHTML = html || '<div class="text-center text-muted small py-2">Sin resultados</div>';
                });
        }, 300);
    });

    function iniciarScanner(tipo = "barra") {
        if (escaneando) return;
        scanner = new Html5Qrcode("reader");
        escaneando = true;
        scanner.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: tipo === "barra" ? { width: 250, height: 150 } : 250 },
            (codigo) => {
                StopScanner();
                agregarProducto(codigo);
            },
            () => {}
        ).catch(() => { escaneando = false; scanner = null; });
    }

    function StopScanner() {
        if (!scanner || !escaneando) return;
        scanner.stop().then(() => {
            escaneando = false;
            scanner = null;
            document.getElementById('reader').innerHTML = '';
        }).catch(() => {});
    }
    function evaluarReglasPrecioCierre(reglasColeccion, cantidadLlevada, precioOriginal) {
        let resultado = {
            precioOriginal: parseFloat(precioOriginal),
            cantNum: parseInt(cantidadLlevada, 10),
            propuestasPorFamilia: {}
        };

        if (!reglasColeccion || reglasColeccion === '[]' || reglasColeccion.length === 0 || resultado.cantNum <= 0) {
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
        reglasVigentes.forEach(regla => {
            let tipo = regla.tipo_regla;
            if (!familiasAgrupadas[tipo]) familiasAgrupadas[tipo] = [];
            familiasAgrupadas[tipo].push(regla);
        });

        Object.keys(familiasAgrupadas).forEach(tipoFamilia => {
            let listadoReglas = familiasAgrupadas[tipoFamilia];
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
                        propuesta.precioCalculado = round(precioBase - (precioBase * (beneficio / 100)));
                    }
                    propuesta.mensaje = 'Precio preferencial: Q' + propuesta.precioCalculado.toFixed(2) + ' c/u';
                } else if (tipoFamilia === 'descuento_fijo') {
                    if (reglaDominante.tipo_beneficio === 'precio_fijo' || reglaDominante.tipo_beneficio === 'precio_fijo_rebajado') {
                        propuesta.precioCalculado = round(beneficio / min);
                        propuesta.mensaje = 'Precio cerrado de paquete: Q' + propuesta.precioCalculado.toFixed(2) + ' c/u';
                    } else {
                        propuesta.descuentoEfectivoCalculado = (reglaDominante.tipo_beneficio === 'porcentaje')
                            ? round((precioBase * cantNum) * (beneficio / 100))
                            : beneficio;
                        propuesta.mensaje = 'Oferta directa: -Q' + propuesta.descuentoEfectivoCalculado.toFixed(2) + ' al subtotal';
                    }
                } else if (tipoFamilia === 'bonificacion') {
                    let paso = parseInt(reglaDominante.cantidad_paso, 10) || min || 1;
                    let bloques = Math.floor(cantNum / paso);
                    let regaloPorBloque = (beneficio >= 1) ? Math.floor(beneficio) : 1;

                    if (bloques > 0) {
                        propuesta.regalosCalculados = bloques * regaloPorBloque;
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

    function ejecutarCalculoCierreCard(card, edicionManualDescuento = false) {
        let precioBase = parseFloat(card.getAttribute('data-precio'));
        let qtyInput = card.querySelector('.qty');
        let descuentoInput = card.querySelector('.descuento');
        let cantAcumulada = parseInt(qtyInput.value, 10) || 0;
        let cantPedidaOriginal = parseInt(card.getAttribute('data-cantidad-pedida'), 10) || 0;
        let tipoCard = card.getAttribute('data-tipo');
        let idProd = String(card.getAttribute('data-id')).trim();
        let nombreProd = card.getAttribute('data-nombre') || '';
        let reglaInicial = card.getAttribute('data-regla-inicial') || '';
        let origenInicial = card.getAttribute('data-origen-inicial') || '';
        let reglasColeccionRaw = card.getAttribute('data-reglas') || '[]';

        if (origenInicial !== '' && origenInicial !== idProd) {
            let descRegalo = round(precioBase * cantAcumulada);
            descuentoInput.value = descRegalo.toFixed(2);
            card.querySelector('.subtotal-lista').innerText = descRegalo.toFixed(2);
            card.querySelector('.subtotal').innerText = '0.00';
            card.querySelector('.subtotalinput').value = '0.00';
            calcularTotalGeneralCierre();
            return;
        }

        Object.keys(bonificacionesFijasActivas).forEach(k => {
            if (k.startsWith(idProd + "_")) delete bonificacionesFijasActivas[k];
        });

        let analisis = evaluarReglasPrecioCierre(reglasColeccionRaw, cantAcumulada, precioBase);

        let precioUnitarioCascada = precioBase;
        let descuentosEfectivoCascada = 0;
        let unidadesRegaloMismoProducto = 0;
        let tagsPromosAplicadas = [];
        let botonesLibreLista = [];
        let reglasIdsAplicadas = [];
        let cuposVigentesEsteProducto = {};
        let pausarPorConfirmacion = false;

        Object.keys(analisis.propuestasPorFamilia).forEach(nombreFamilia => {
            if (pausarPorConfirmacion) return;

            let prop = analisis.propuestasPorFamilia[nombreFamilia];
            let tokenDecision = idProd + "_" + nombreFamilia + "_" + cantAcumulada;

            if (prop.requiereConfirmacion === 1) {
                if (promocionesAceptadas[tokenDecision] === undefined) {
                    if (cargandoInicialCierre) {
                        let estabaEnPreventa = reglaInicial.split(',').includes(String(prop.reglaId));
                        promocionesAceptadas[tokenDecision] = estabaEnPreventa;
                        if (estabaEnPreventa) inyectarFase(prop);
                        return;
                    }

                    pausarPorConfirmacion = true;
                    Swal.fire({
                        title: 'Confirmar Promoción',
                        html: 'Beneficio detectado (<b>' + nombreFamilia + '</b>):<br><span class="text-success fw-bold">' + prop.mensaje + '</span><br>Regla: <b>' + prop.nombre + '</b>.<br>¿Aplicar al cierre?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#198754',
                        cancelButtonColor: '#dc3545',
                        confirmButtonText: 'Sí, aplicar',
                        cancelButtonText: 'No, precio regular',
                        allowOutsideClick: false
                    }).then((result) => {
                        promocionesAceptadas[tokenDecision] = !!result.isConfirmed;
                        ejecutarCalculoCierreCard(card, false);
                    });
                    return;
                }
                if (promocionesAceptadas[tokenDecision] === true) inyectarFase(prop);
            } else {
                inyectarFase(prop);
            }
        });

        function inyectarFase(p) {
            if (p.reglaId && !reglasIdsAplicadas.includes(p.reglaId)) {
                reglasIdsAplicadas.push(p.reglaId);
            }
            if (p.precioCalculado < precioUnitarioCascada) precioUnitarioCascada = p.precioCalculado;
            descuentosEfectivoCascada += p.descuentoEfectivoCalculado;

            if (p.tipo_regla === 'bonificacion' && p.regalosCalculados > 0) {
                let reglaKey = idProd + "_" + p.reglaId;

                if (p.modoBonificacion === 'mismo_producto') {
                    unidadesRegaloMismoProducto = p.regalosCalculados;
                } else if (p.modoBonificacion === 'producto_fijo' && p.producto_bonificacion_id) {
                    if (!cargandoInicialCierre) {
                        bonificacionesFijasActivas[reglaKey] = {
                            reglaKey: reglaKey,
                            reglaId: p.reglaId,
                            origenId: idProd,
                            origenNombre: nombreProd,
                            productoId: String(p.producto_bonificacion_id),
                            cantidad: p.regalosCalculados,
                            nombreRegla: p.nombre
                        };
                    }
                } else if (p.modoBonificacion === 'eleccion_libre') {
                    cuposVigentesEsteProducto[reglaKey] = p.regalosCalculados;

                    let yaElegidas = bonificacionesLibresElegidas
                        .filter(i => i.reglaKey === reglaKey)
                        .reduce((acc, i) => acc + i.cantidad, 0);

                    let disponibles = Math.max(0, p.regalosCalculados - yaElegidas);
                    botonesLibreLista.push({
                        reglaKey: reglaKey,
                        maxUnidades: p.regalosCalculados,
                        disponibles: disponibles,
                        nombreRegla: p.nombre,
                        origenId: idProd
                    });
                }
            }
            tagsPromosAplicadas.push(p.nombre);
        }

        if (pausarPorConfirmacion) return;
        bonificacionesLibresElegidas = bonificacionesLibresElegidas.filter(item => {
            if (!item.reglaKey.startsWith(idProd + "_")) return true;
            return cuposVigentesEsteProducto[item.reglaKey] !== undefined;
        });

        let costoTotalOrdinarioLista = round(precioBase * cantAcumulada);
        let unidadesACobrarNetas = Math.max(0, cantAcumulada - unidadesRegaloMismoProducto);

        let subtotalSinExtra = round(unidadesACobrarNetas * precioUnitarioCascada);
        let descuentoCalculadoPromo = Math.max(0, round(costoTotalOrdinarioLista - subtotalSinExtra + descuentosEfectivoCascada));

        // Si el cajero editó manualmente el campo descuento, respetar su valor; si no, aplicar el de la regla
        let descuentoFinal = edicionManualDescuento ? (parseFloat(descuentoInput.value) || 0) : descuentoCalculadoPromo;
        if (!edicionManualDescuento) {
            descuentoInput.value = descuentoFinal.toFixed(2);
        }

        let subtotalCalculadoRenglon = Math.max(0, round(costoTotalOrdinarioLista - descuentoFinal));

        card.querySelector('.subtotal-lista').innerText = costoTotalOrdinarioLista.toFixed(2);
        card.querySelector('.subtotal').innerText = subtotalCalculadoRenglon.toFixed(2);
        card.querySelector('.subtotalinput').value = subtotalCalculadoRenglon.toFixed(2);
        card.querySelector('.input-precio-venta-final').value = precioUnitarioCascada;
        card.querySelector('.input-regla-fila').value = reglasIdsAplicadas.join(',');
        card.querySelector('.input-origen-fila').value = (unidadesRegaloMismoProducto > 0) ? idProd : '';

        // Actualizar precio visual si aplica escala/descuento unitario
        let spanPrecio = card.querySelector('.precio');
        let spanPrecioPromo = card.querySelector('.precio-promo-visual');
        if (precioUnitarioCascada < precioBase && cantAcumulada > 0) {
            spanPrecio.innerHTML = '<del class="text-muted">' + precioBase.toFixed(2) + '</del>';
            spanPrecioPromo.innerHTML = '<span class="text-success fw-bold">Q' + precioUnitarioCascada.toFixed(2) + '</span>';
        } else {
            spanPrecio.innerText = precioBase.toFixed(2);
            spanPrecioPromo.innerHTML = '';
        }

        // Mostrar aviso de unidades devueltas si es un producto del pedido original y bajó su cantidad
        let infoDev = card.querySelector('.info-devolucion-fila');
        if (infoDev && tipoCard === 'pedido') {
            let unidadesDevueltas = cantPedidaOriginal - cantAcumulada;
            if (unidadesDevueltas > 0) {
                let montoDevuelto = round(unidadesDevueltas * precioBase);
                infoDev.textContent = '↩️ Devolución: ' + unidadesDevueltas + ' u. (-Q' + montoDevuelto.toFixed(2) + ')';
                infoDev.classList.remove('d-none');
            } else {
                infoDev.classList.add('d-none');
            }
        }

        // Etiquetas de promociones y botones de obsequio libre
        let contenedorPromoTag = card.querySelector('.contenedor-promo-tag-fila');
        if (contenedorPromoTag) {
            contenedorPromoTag.innerHTML = '';
            if (tagsPromosAplicadas.length > 0 && cantAcumulada > 0) {
                let badge = document.createElement('span');
                badge.className = 'badge bg-success text-wrap text-start';
                badge.style.fontSize = '0.72rem';
                let detalleBonif = unidadesRegaloMismoProducto > 0
                    ? ' | Pagas: ' + unidadesACobrarNetas + ' + Gratis: ' + unidadesRegaloMismoProducto
                    : '';
                badge.textContent = '✓ ' + tagsPromosAplicadas.join(' + ') + detalleBonif;
                contenedorPromoTag.appendChild(badge);

                botonesLibreLista.forEach(b => {
                    let divB = document.createElement('div');
                    divB.className = 'mt-1';
                    let btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn btn-sm btn-success w-100 fw-bold';
                    btn.textContent = '🎁 Elegir Obsequio (' + b.disponibles + ' disp. de ' + b.maxUnidades + ')';
                    btn.onclick = function() {
                        abrirSelectorBonificacionLibre(b.reglaKey, b.maxUnidades, b.nombreRegla, b.origenId);
                    };
                    divB.appendChild(btn);
                    contenedorPromoTag.appendChild(divB);
                });
            }
        }

        // Cambio de color visual inmediato según estado (verde activo / rojo devuelto / gris inactivo)
        if (tipoCard === 'nuevo') {
            if (cantAcumulada > 0) {
                card.classList.remove('card-prod');
                card.classList.add('card-prod-activo');
            } else {
                card.classList.remove('card-prod-activo');
                card.classList.add('card-prod');
            }
        } else if (tipoCard === 'pedido') {
            if (cantAcumulada === 0) {
                card.classList.add('card-pedido-devuelto');
            } else {
                card.classList.remove('card-pedido-devuelto');
            }
        }

        sincronizarBonificacionesCierre();
        calcularTotalGeneralCierre();

        // Reordenamiento automático tras 900 ms
        if (!cargandoInicialCierre) {
            clearTimeout(temporizadorReordenamientoCierre);
            temporizadorReordenamientoCierre = setTimeout(() => {
                if (tipoCard === 'nuevo') {
                    const contenedorNuevos = document.getElementById('contenedor-productos-pos');
                    if (!contenedorNuevos) return;

                    if (cantAcumulada > 0) {
                        if (contenedorNuevos.firstElementChild !== card) {
                            contenedorNuevos.prepend(card);
                            sincronizarBonificacionesCierre();
                            card.scrollIntoView({ behavior: "smooth", block: "center" });
                        }
                    } else {
                        contenedorNuevos.appendChild(card);
                        sincronizarBonificacionesCierre();
                    }
                } else if (tipoCard === 'pedido') {
                    const contenedorPedidos = document.getElementById('contenedor-pedidos');
                    if (!contenedorPedidos) return;

                    if (cantAcumulada === 0) {
                        contenedorPedidos.appendChild(card);
                        sincronizarBonificacionesCierre();
                    } else if (contenedorPedidos.firstElementChild !== card) {
                        contenedorPedidos.prepend(card);
                        sincronizarBonificacionesCierre();
                    }
                }
            }, 900);
        }
    }


    function calcularTotalGeneralCierre() {
        let totalCobrar = 0;
        let totalDescuentos = 0;
        let totalPedidoOriginal = 0;
        let totalMontoDevuelto = 0;
        let totalUnidadesDevueltas = 0;

        document.querySelectorAll(".item-venta-card").forEach(card => {
            let precioBase = parseFloat(card.getAttribute('data-precio')) || 0;
            let cantActual = parseInt(card.querySelector('.qty')?.value || 0, 10);
            let cantPedida = parseInt(card.getAttribute('data-cantidad-pedida') || 0, 10);
            let descInicial = parseFloat(card.getAttribute('data-descuento-inicial') || 0);
            let tipo = card.getAttribute('data-tipo');

            if (tipo === 'pedido') {
                let subtotalOriginalLinea = Math.max(0, round((precioBase * cantPedida) - descInicial));
                totalPedidoOriginal += subtotalOriginalLinea;

                if (cantActual < cantPedida) {
                    let unidDev = cantPedida - cantActual;
                    totalUnidadesDevueltas += unidDev;
                    totalMontoDevuelto += round(unidDev * precioBase);
                }
            }

            if (cantActual > 0) {
                totalCobrar += parseFloat(card.querySelector('.subtotal')?.innerText) || 0;
                totalDescuentos += parseFloat(card.querySelector('.descuento')?.value) || 0;
            }
        });

        document.querySelectorAll(".bloque-obsequio-movil .input-descuento-obsequio").forEach(inp => {
            totalDescuentos += parseFloat(inp.value) || 0;
        });

        document.getElementById("lbl_total_pedido_original").innerText = totalPedidoOriginal.toFixed(2);
        document.getElementById("lbl_total_devuelto").innerText = totalMontoDevuelto.toFixed(2);
        document.getElementById("lbl_unidades_devueltas").innerText = totalUnidadesDevueltas;
        document.getElementById("lbl_descuento_movil").innerText = totalDescuentos.toFixed(2);
        document.getElementById("totalGeneral").innerText = totalCobrar.toFixed(2);

        document.querySelector(".TotalGeneral").value = totalCobrar.toFixed(2);
        document.getElementById("inputTotalDevuelto").value = totalMontoDevuelto.toFixed(2);
    }

    function sincronizarBonificacionesCierre() {
        const form = document.getElementById('CCformVenta');
        if (!form) return;

        document.querySelectorAll('.bloque-obsequio-movil').forEach(el => el.remove());

        let listaUnificada = [];

        Object.values(bonificacionesFijasActivas).forEach(fijo => {
            let cardRegalo = document.getElementById('producto-' + fijo.productoId);
            let nombreProdRegalo = cardRegalo ? cardRegalo.getAttribute('data-nombre') : 'Producto #' + fijo.productoId;
            let precioLista = cardRegalo ? parseFloat(cardRegalo.getAttribute('data-precio')) || 0 : 0;
            listaUnificada.push({
                reglaKey: fijo.reglaKey,
                reglaId: fijo.reglaId,
                origenId: fijo.origenId,
                productoId: fijo.productoId,
                nombre: nombreProdRegalo,
                nombreRegla: fijo.nombreRegla,
                precioLista: precioLista,
                cantidad: fijo.cantidad,
                esLibre: false
            });
        });

        bonificacionesLibresElegidas.forEach((libre, idx) => {
            listaUnificada.push({
                reglaKey: libre.reglaKey,
                reglaId: libre.reglaId,
                origenId: libre.origenId,
                productoId: libre.productoId,
                nombre: libre.nombre,
                nombreRegla: libre.nombreRegla,
                precioLista: libre.precioLista,
                cantidad: libre.cantidad,
                idxLibre: idx,
                esLibre: true
            });
        });

        if (listaUnificada.length === 0) return;

        let gruposPorOrigen = {};
        listaUnificada.forEach(item => {
            let keyOrigen = item.origenId || 'sin_origen';
            if (!gruposPorOrigen[keyOrigen]) gruposPorOrigen[keyOrigen] = [];
            gruposPorOrigen[keyOrigen].push(item);
        });

        Object.keys(gruposPorOrigen).forEach(origenId => {
            let contenedorGrupo = document.createElement('div');
            contenedorGrupo.className = 'bloque-obsequio-movil mb-3 ms-3 border-start border-4 border-success ps-2';

            gruposPorOrigen[origenId].forEach(item => {
                let valorLista = round(item.precioLista * item.cantidad);

                let alerta = document.createElement('div');
                alerta.className = 'alert alert-success py-2 px-3 mb-2 d-flex justify-content-between align-items-center shadow-sm';

                let infoDiv = document.createElement('div');
                infoDiv.className = 'small w-100';

                let titulo = document.createElement('strong');
                titulo.textContent = '🎁 OBSEQUIO (' + item.cantidad + ' u.): ';
                infoDiv.appendChild(titulo);
                infoDiv.appendChild(document.createTextNode(item.nombre));
                infoDiv.appendChild(document.createElement('br'));

                let sub = document.createElement('div');
                sub.className = 'text-dark mt-1';
                sub.style.fontSize = '0.75rem';
                sub.textContent = 'Promo: ' + item.nombreRegla + ' | Lista: Q' + valorLista.toFixed(2) + ' | Desc.: -Q' + valorLista.toFixed(2) + ' | Cobro: Q0.00';
                infoDiv.appendChild(sub);

                infoDiv.appendChild(crearInputOcultoMovil('arrayidproducto[]', '', item.productoId));
                infoDiv.appendChild(crearInputOcultoMovil('arrayproducto_origen[]', '', item.origenId || ''));
                infoDiv.appendChild(crearInputOcultoMovil('arrayregla[]', '', item.reglaId || ''));
                infoDiv.appendChild(crearInputOcultoMovil('arraycantidad[]', '', item.cantidad));
                infoDiv.appendChild(crearInputOcultoMovil('arrayPrecioVenta[]', '', item.precioLista));
                infoDiv.appendChild(crearInputOcultoMovil('arrayDescuento[]', 'input-descuento-obsequio', valorLista));
                infoDiv.appendChild(crearInputOcultoMovil('Subtotal[]', '', 0));

                alerta.appendChild(infoDiv);

                if (item.esLibre) {
                    let btnQuitar = document.createElement('button');
                    btnQuitar.type = 'button';
                    btnQuitar.className = 'btn btn-sm btn-outline-danger py-0 px-2';
                    btnQuitar.textContent = '✕';
                    btnQuitar.onclick = function() { quitarBonificacionLibreCierre(item.idxLibre); };
                    alerta.appendChild(btnQuitar);
                }

                contenedorGrupo.appendChild(alerta);
            });

            let cardOrigen = document.getElementById('producto-' + origenId);
            if (cardOrigen) {
                cardOrigen.insertAdjacentElement('afterend', contenedorGrupo);
            } else {
                const totalCard = form.querySelector('.card.bg-dark');
                if (totalCard) form.insertBefore(contenedorGrupo, totalCard);
                else form.appendChild(contenedorGrupo);
            }
        });
    }
    function quitarBonificacionLibreCierre(idx) {
        let item = bonificacionesLibresElegidas[idx];
        bonificacionesLibresElegidas.splice(idx, 1);
        if (item && item.origenId) {
            let cardOrigen = document.getElementById('producto-' + item.origenId);
            if (cardOrigen) ejecutarCalculoCierreCard(cardOrigen, false);
        } else {
            sincronizarBonificacionesCierre();
            calcularTotalGeneralCierre();
        }
    }

    function abrirSelectorBonificacionLibre(reglaKey, maxUnidades, nombreRegla, origenId) {
        reglaActivaParaElegir = { reglaKey, maxUnidades, nombreRegla, origenId };
        let yaElegidas = bonificacionesLibresElegidas
            .filter(i => i.reglaKey === reglaKey)
            .reduce((acc, i) => acc + i.cantidad, 0);
        document.getElementById('lbl-cupo-bonif').innerText = Math.max(0, maxUnidades - yaElegidas);
        renderizarListaProductosBonif('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalElegirBonificacion')).show();
    }

    function renderizarListaProductosBonif(filtro) {
        const contenedor = document.getElementById('listaProductosBonif');
        contenedor.innerHTML = '';
        const term = filtro.toLowerCase().trim();

        document.querySelectorAll('.item-venta-card').forEach(card => {
            const id = String(card.getAttribute('data-id')).trim();
            const nombre = card.getAttribute('data-nombre');
            const stock = parseInt(card.getAttribute('data-stock'), 10) || 0;
            const cantVendida = parseInt(card.querySelector('.qty').value, 10) || 0;
            const cantRegalada = bonificacionesLibresElegidas
                .filter(i => String(i.productoId) === id)
                .reduce((acc, i) => acc + i.cantidad, 0);
            const disponible = stock - cantVendida - cantRegalada;

            if (disponible <= 0) return;
            if (term && !nombre.toLowerCase().includes(term)) return;

            let btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center p-2';
            btn.onclick = function() { asignarProductoBonificacionLibre(id); };

            let spNom = document.createElement('span');
            spNom.className = 'fw-bold text-dark';
            spNom.textContent = nombre;
            btn.appendChild(spNom);

            let spDisp = document.createElement('span');
            spDisp.className = 'badge bg-secondary';
            spDisp.textContent = 'Disp: ' + disponible;
            btn.appendChild(spDisp);

            contenedor.appendChild(btn);
        });
    }

    document.getElementById('buscarBonifInput')?.addEventListener('input', function() {
        renderizarListaProductosBonif(this.value);
    });

    function asignarProductoBonificacionLibre(productoId) {
        if (!reglaActivaParaElegir) return;
        const { reglaKey, maxUnidades, nombreRegla, origenId } = reglaActivaParaElegir;
        const reglaId = parseInt(reglaKey.split('_')[1], 10) || '';

        const card = document.getElementById('producto-' + productoId);
        if (!card) return;

        const yaElegidas = bonificacionesLibresElegidas
            .filter(item => item.reglaKey === reglaKey)
            .reduce((acc, item) => acc + item.cantidad, 0);

        if (yaElegidas >= maxUnidades) {
            showToastAlarma('Ya completaste el máximo de ' + maxUnidades + ' obsequio(s) para esta promoción.');
            return;
        }

        const existente = bonificacionesLibresElegidas.find(i => i.reglaKey === reglaKey && String(i.productoId) === String(productoId));
        if (existente) {
            existente.cantidad += 1;
        } else {
            bonificacionesLibresElegidas.push({
                reglaKey,
                reglaId,
                origenId,
                nombreRegla,
                productoId: String(productoId),
                nombre: card.getAttribute('data-nombre'),
                precioLista: parseFloat(card.getAttribute('data-precio')) || 0,
                cantidad: 1
            });
        }

        let cardOrigen = document.getElementById('producto-' + origenId);
        if (cardOrigen) {
            ejecutarCalculoCierreCard(cardOrigen, false);
        } else {
            sincronizarBonificacionesCierre();
            calcularTotalGeneralCierre();
        }

        bootstrap.Modal.getInstance(document.getElementById('modalElegirBonificacion'))?.hide();
    }

    // Inicialización al cargar: calcula totales iniciales sin disparar popups de confirmación
    document.addEventListener("DOMContentLoaded", function() {
        document.querySelectorAll('.card-pedido').forEach(card => {
            ejecutarCalculoCierreCard(card, true);
        });
        calcularTotalGeneralCierre();
        cargandoInicialCierre = false;
    });
</script>
@endpush
