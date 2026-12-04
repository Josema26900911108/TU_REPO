@extends('layouts.app')

@section('title', 'POS Móvil')

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
body { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; }
.header { background: #2fa4c7; color: white; padding: 15px; text-align: center; font-size: 20px; font-weight: bold; }
.container { padding: 10px; }
.card { background: #fff; border-radius: 15px; padding: 15px; margin-bottom: 15px; border: 2px solid #f2a100; position: relative; transition: all 0.25s ease-in-out; }
.card-seleccionada { background-color: #e8f5e9 !important; border: 2px solid #2e7d32 !important; box-shadow: 0 4px 12px rgba(46, 125, 50, 0.15); }
.card-bt { background: #c1d4ff; border-radius: 15px; padding: 15px; margin-bottom: 15px; border: 2px solid #240ef0; position: relative; display: flex; justify-content: center; align-items: center; text-align: center; gap: 10px; }
.title { font-weight: bold; font-size: 1.05rem; color: #212529; padding-right: 125px; }
.price { color: #333; margin-top: 5px; font-size: 0.9rem; }
.controls { position: absolute; right: 15px; top: 42%; transform: translateY(-50%); display: flex; align-items: center; background: #f8f9fa; border-radius: 30px; padding: 3px; border: 1px solid #dee2e6; }
.btn-circle { width: 35px; height: 35px; border-radius: 50%; border: none; background: #f2a100; color: white; font-size: 18px; font-weight: bold; cursor: pointer; display: flex; justify-content: center; align-items: center; }
.qty { font-weight: bold; width: 45px; text-align: center; border: none; background: transparent; font-size: 1rem; }
.qty::-webkit-outer-spin-button, .qty::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
.fab-enviar { position: fixed; bottom: 90px; right: 20px; background: #28a745; width: 60px; height: 60px; border-radius: 50%; color: white; font-size: 26px; border: none; cursor: pointer; box-shadow: 0px 4px 10px rgba(0,0,0,0.3); z-index: 9999; display: flex; justify-content: center; align-items: center; }
.fab-search { position: fixed; bottom: 20px; right: 20px; background: #2fa4c7; width: 60px; height: 60px; border-radius: 50%; color: white; font-size: 26px; border: none; cursor: pointer; box-shadow: 0px 4px 10px rgba(0,0,0,0.3); z-index: 9999; display: flex; justify-content: center; align-items: center; }
h6 { color: #6c757d; font-size: 13px; margin: 4px 0; }
</style>
@endpush
@section('content')

@include('layouts.partials.alert')

<div class="header">
    Preventa Móvil - Farmacias Grey's
</div>

<div class="container">
    <div class="card-bt">
        <button type="button" onclick="iniciarScanner('qr')" class="btn btn-success btn-sm fw-bold">QR</button>
        <button type="button" onclick="iniciarScanner('barra')" class="btn btn-light btn-sm fw-bold border">Barra</button>
        <button type="button" onclick="StopScanner()" class="btn btn-danger btn-sm">Detener</button>
    </div>
    
    <div id="reader" class="mb-2" style="width:100%"></div>
    <div id="info_lote_guia_global"></div>

    <form id="formVenta" action="{{ route('ventas.storemobile') }}" method="POST">
        @csrf
        <input type="hidden" name="cliente_id" id="cliente_id" value="{{ $cliente_id }}">
        <input type="hidden" name="user_id" value="{{ auth()->user()->id }}">

        <div id="contenedor-productos-pos">
            @foreach ($productos as $item)
            <div class="card"
                 data-precio="{{ $item->precio_venta }}"
                 data-id="{{ $item->id }}"
                 data-codigo="{{ $item->codigo }}"
                 data-nombre="{{ $item->nombre }}"
                 data-stock="{{ $item->stock }}"
                 data-lote="{{ $item->numero_lote ?? 'N/A' }}"
                 data-vence="{{ $item->fecha_vencimiento ?? '' }}"
                 data-cantidadlote="{{ $item->cantidad_lote ?? 0 }}"
                 data-reglas="{{ json_encode($item->reglas_json) }}"
                 id="producto-{{ $item->id }}">

                <div class="title">{{ $item->nombre." - ".$item->codigo }}</div>
                
                <input type="hidden" name="arrayidproducto[]" value="{{ $item->id }}">
                <input type="hidden" name="arrayprecioventa[]" class="input-precio-venta-final" value="{{ $item->precio_venta }}">
                <input type="hidden" name="arraysubiva[]" class="input-subiva-fila" value="0">
                <input type="hidden" name="arraydescuento[]" class="input-descuento-fila" value="0">

                <div class="price">
                    Precio: Q<span class="precio">{{ number_format($item->precio_venta, 2) }}</span>
                    <span class="precio-promo-visual ms-1"></span>
                </div>

                <div class="small text-muted">{{ $item->descripcion }}</div>
                <h6>Existencia: {{ $item->stock }}</h6>

                @if(($item->numero_lote ?? 'N/A') !== 'N/A')
                    <div class="text-muted my-1" style="font-size: 0.7rem; background-color: #f8f9fa; padding: 4px; border-radius: 6px;">
                        Sugerencia Lote: <b>{{ $item->numero_lote }}</b> (Vence: {{ $item->fecha_vencimiento }})
                    </div>
                @endif

                <div class="contenedor-promo-tag-fila my-1"></div>

                <div class="bloque-descuento-fila d-none mt-1 px-2 py-1 rounded bg-success bg-opacity-10 border border-success border-opacity-25 text-success fw-bold" style="font-size: 0.78rem;">
                    Descuento aplicado: -Q.<span class="lbl-descuento-fila">0.00</span>
                </div>

                <div class="controls">
                    <button type="button" class="btn-circle btn-minus">-</button>
                    <input type="number" class="qty" name="arraycantidad[]" value="0" min="0">
                    <button type="button" class="btn-circle btn-plus">+</button>
                </div>

                <div class="price border-top pt-2 mt-2 d-flex justify-content-between align-items-center text-secondary small">
                    <span class="text-muted">Lista: Q.<span class="subtotal-lista">0.00</span></span>
                    <span>Subtotal: <strong class="text-dark fs-6">Q.<span class="subtotal">0.00</span></strong></span>
                    <input class="subtotalinput" type="hidden" name="Subtotal[]" value="0">
                </div>
            </div>
            @endforeach
        </div>

        <div class="card bg-dark text-white p-3 mt-3 mb-5 border-0 rounded-3">
            <div class="d-flex justify-content-between mb-1 small text-white-50">
                <span>Subtotal Precio Lista:</span>
                <span>Q<span id="lbl_subtotal_lista">0.00</span></span>
            </div>
            <div class="d-flex justify-content-between mb-1 small text-success fw-bold">
                <span>Total Descuentos / Promos:</span>
                <span>-Q<span id="lbl_descuento_movil">0.00</span></span>
            </div>
            <div class="d-flex justify-content-between align-items-center fs-5 border-top border-secondary pt-2">
                <span class="fw-bold text-warning">Total a Cobrar:</span>
                <span style="font-weight: 900;">Q<span id="totalGeneral">0.00</span></span>
            </div>
            <input type="hidden" class="TotalGeneral" name="TotalGeneral" value="0">
        </div>

        <button type="button" class="fab-enviar" id="guardar" title="Guardar Preventa">💾</button>
    </form>
</div>

<button type="button" class="fab-search" data-bs-toggle="modal" data-bs-target="#modalBuscar" title="Buscar Producto">🔍</button>

<div class="modal fade" id="modalBuscar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-sm p-2">
        <div class="modal-content rounded-3 border-0 shadow">
            <div class="modal-header bg-primary text-white py-2 px-3">
                <h5 class="modal-title fs-6 fw-bold">Buscar producto</h5>
            </div>
            <div class="modal-body p-3">
                <input type="text" id="buscarInput" class="form-control form-control-sm mb-2" placeholder="Buscar...">
                <div id="resultados" class="list-group rounded-2 gap-1"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalElegirBonificacion" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-sm p-2">
        <div class="modal-content rounded-3 border-success shadow">
            <div class="modal-header bg-success text-white py-2 px-3">
                <h6 class="modal-title fs-6 fw-bold">🎁 Elegir Obsequio (<span id="lbl-cupo-bonif">1</span> disp.)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-2">
                <input type="text" id="buscarBonifInput" class="form-control form-control-sm mb-2" placeholder="Filtrar producto de regalo...">
                <div id="listaProductosBonif" class="list-group gap-1 small"></div>
            </div>
        </div>
    </div>
</div>

@endsection
@push('js')
<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
<script>
    let promocionesAceptadas = {};
    let scanner = null;
    let escaneando = false;
    let temporizadorReordenamiento = null;
    let bonificacionesFijasActivas = {};
    let bonificacionesLibresElegidas = [];
    let reglaActivaParaElegir = null;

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

    // Delegación global de botones +, - y escritura manual en .qty
    document.addEventListener("click", function(e) {
        let btnPlus = e.target.closest(".btn-plus");
        let btnMinus = e.target.closest(".btn-minus");
        if (!btnPlus && !btnMinus) return;

        e.preventDefault();
        let card = e.target.closest(".card[data-precio]");
        if (!card) return;

        let qtyInput = card.querySelector(".qty");
        let stockMaximo = parseInt(card.getAttribute("data-stock"), 10) || 0;
        let currentVal = parseInt(qtyInput.value || 0, 10);

        if (btnPlus) {
            if (currentVal >= stockMaximo) {
                showToastAlarma("Inventario insuficiente. Solo quedan " + stockMaximo + " unidades.");
                qtyInput.value = stockMaximo;
                return;
            }
            qtyInput.value = currentVal + 1;
        } else if (btnMinus) {
            qtyInput.value = (currentVal - 1) < 0 ? 0 : (currentVal - 1);
        }

        ejecutarCalculoYReordenarCard(card);
    });

    document.addEventListener("input", function(e) {
        if (!e.target.classList.contains("qty")) return;
        let card = e.target.closest(".card[data-precio]");
        if (!card) return;

        let stockMaximo = parseInt(card.getAttribute("data-stock"), 10) || 0;
        let currentVal = parseInt(e.target.value || 0, 10);

        if (currentVal > stockMaximo) {
            showToastAlarma("Se ajustó al stock máximo de " + stockMaximo + " unidades.");
            e.target.value = stockMaximo;
        } else if (currentVal < 0) {
            e.target.value = 0;
        }

        ejecutarCalculoYReordenarCard(card);
    });

    function calcularTotalGeneralMobile() {
        let totalAcumulado = 0;
        let descuentoAcumulado = 0;
        let listaAcumulada = 0;

        // 1. Sumar tarjetas de productos seleccionados (mayoreo, descuento fijo, bonificación mismo producto)
        document.querySelectorAll("#contenedor-productos-pos .card").forEach(card => {
            let cant = parseInt(card.querySelector(".qty")?.value || 0, 10);
            if (cant <= 0) return;

            totalAcumulado += parseFloat(card.querySelector(".subtotal")?.innerText) || 0;
            listaAcumulada += parseFloat(card.querySelector(".subtotal-lista")?.innerText) || 0;
            descuentoAcumulado += parseFloat(card.querySelector(".input-descuento-fila")?.value) || 0;
        });

        // 2. Sumar obsequios cruzados y de libre elección (Costo Lista = X, Descuento = X, Cobro = 0)
        document.querySelectorAll(".bloque-obsequio-movil .input-descuento-obsequio").forEach(inpDesc => {
            let valorObsequio = parseFloat(inpDesc.value) || 0;
            listaAcumulada += valorObsequio;
            descuentoAcumulado += valorObsequio;
        });

        document.getElementById("lbl_subtotal_lista").innerText = listaAcumulada.toFixed(2);
        document.getElementById("lbl_descuento_movil").innerText = descuentoAcumulado.toFixed(2);
        document.getElementById("totalGeneral").innerText = totalAcumulado.toFixed(2);
        document.querySelector(".TotalGeneral").value = totalAcumulado.toFixed(2);
    }


    let timeout = null;
    document.getElementById("buscarInput").addEventListener("keyup", function() {
        clearTimeout(timeout);
        let texto = this.value.trim();
        timeout = setTimeout(() => {
            if (texto.length < 2) { document.getElementById("resultados").innerHTML = ""; return; }
            fetch(`{{ route('vent.buscarmobile') }}?texto=${encodeURIComponent(texto)}`)
                .then(res => res.json())
                .then(data => {
                    let html = "";
                    data.forEach(p => {
                        html += '<button type="button" onclick="agregarProducto(' + p.id + ')" class="list-group-item list-group-item-action text-start p-2 border-light-subtle"><div class="fw-bold text-dark text-xs">' + p.nombre + '</div><small class="text-primary font-monospace fw-bold">Q' + parseFloat(p.precio_venta).toFixed(2) + '</small></button>';
                    });
                    document.getElementById("resultados").innerHTML = html || '<div class="text-center text-muted small py-2">Sin coincidencias</div>';
                });
        }, 300);
    });

    function agregarProducto(idProducto) {
        let card = document.getElementById('producto-' + idProducto)
            || document.querySelector('[data-id="' + idProducto + '"]')
            || document.querySelector('[data-codigo="' + idProducto + '"]');

        if (!card) {
            showToastAlarma('El producto no se encuentra en el stock móvil.');
            return;
        }

        let stockMaximo = parseInt(card.getAttribute('data-stock'), 10) || 0;
        let qtyInput = card.querySelector(".qty");
        let currentVal = parseInt(qtyInput.value || 0, 10);

        if (currentVal >= stockMaximo) {
            showToastAlarma('Ya alcanzaste el stock máximo de ' + stockMaximo + ' unidades.');
            qtyInput.value = stockMaximo;
            return;
        }

        qtyInput.value = currentVal + 1;
        ejecutarCalculoYReordenarCard(card);
        card.scrollIntoView({ behavior: "smooth", block: "center" });

        let modalEl = document.getElementById('modalBuscar');
        if (modalEl) {
            let modalInstance = bootstrap.Modal.getInstance(modalEl);
            if (modalInstance) modalInstance.hide();
        }
        StopScanner();
    }

    function iniciarScanner(tipo = "barra") {
        if (escaneando) return;
        if (typeof Html5Qrcode === 'undefined') {
            showToastAlarma('La librería del escáner no está lista.');
            return;
        }
        scanner = new Html5Qrcode("reader");
        escaneando = true;
        scanner.start(
            { facingMode: "environment" },
            { fps: 12, qrbox: tipo === "barra" ? { width: 260, height: 130 } : 240 },
            (codigo) => {
                StopScanner();
                agregarProducto(codigo);
            },
            () => {}
        ).catch(() => { escaneando = false; });
    }

    function StopScanner() {
        if (!scanner || !escaneando) return;
        scanner.stop().then(() => {
            escaneando = false;
            scanner = null;
            document.getElementById('reader').innerHTML = '';
        });
    }

    function showToastAlarma(mensaje) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon: 'warning', title: mensaje, showConfirmButton: false, timer: 2500 });
        } else {
            alert(mensaje);
        }
    }

    let guardandoMovil = false;

    document.getElementById("guardar").addEventListener("click", function (event) {
        event.preventDefault();
        if (guardandoMovil) return;

        let totalArticulos = 0;
        document.querySelectorAll(".qty").forEach(input => {
            if (parseInt(input.value, 10) > 0) totalArticulos++;
        });
        let totalObsequios = document.querySelectorAll(".bloque-obsequio-movil input[name='arrayidproducto[]']").length;

        if (totalArticulos === 0 && totalObsequios === 0) {
            showToastAlarma('El carrito está vacío. Añade al menos un producto.');
            return;
        }

        Swal.fire({
            title: '¿Confirmar Preventa?',
            text: 'Se registrará el pedido para su cierre en caja.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            confirmButtonText: 'Sí, registrar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            const btnGuardar = document.getElementById("guardar");
            const form = document.getElementById("formVenta");
            const formData = new FormData(form);

            guardandoMovil = true;
            btnGuardar.disabled = true;
            btnGuardar.innerHTML = '⏳';

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(async response => {
                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'Ocurrió un error al guardar la preventa.');
                }
                return data;
            })
            .then(data => {
                Swal.fire({
                    icon: 'success',
                    title: '¡Preventa registrada!',
                    text: data.message || 'Pedido guardado correctamente.',
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = data.redirect_to || "{{ route('piloto.despacho') }}";
                });
            })
            .catch(error => {
                // Mantiene intacto el carrito, cantidades y obsequios sin recargar la página
                guardandoMovil = false;
                btnGuardar.disabled = false;
                btnGuardar.innerHTML = '💾';

                Swal.fire({
                    icon: 'error',
                    title: 'No se pudo registrar',
                    text: error.message
                });
            });
        });
    });


    function evaluarReglasPrecioMovil(reglasColeccion, cantidadLlevada, precioOriginal) {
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
    function ejecutarCalculoYReordenarCard(card) {
        let precioBase = parseFloat(card.getAttribute('data-precio'));
        let qtyInput = card.querySelector('.qty');
        let cantAcumulada = parseInt(qtyInput.value, 10) || 0;
        let idProd = String(card.getAttribute('data-id')).trim();
        let nombreProd = card.getAttribute('data-nombre') || '';
        let reglasColeccionRaw = card.getAttribute('data-reglas') || '[]';

        Object.keys(bonificacionesFijasActivas).forEach(k => {
            if (k.startsWith(idProd + "_")) delete bonificacionesFijasActivas[k];
        });

        let analisis = evaluarReglasPrecioMovil(reglasColeccionRaw, cantAcumulada, precioBase);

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
                    pausarPorConfirmacion = true;
                    Swal.fire({
                        title: 'Confirmar Promoción',
                        html: 'Beneficio detectado (<b>' + nombreFamilia + '</b>):<br><span class="text-success fw-bold">' + prop.mensaje + '</span><br>Regla: <b>' + prop.nombre + '</b>.<br>¿Aplicar a la preventa?',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#198754',
                        cancelButtonColor: '#dc3545',
                        confirmButtonText: 'Sí, aplicar',
                        cancelButtonText: 'No, precio regular',
                        allowOutsideClick: false
                    }).then((result) => {
                        promocionesAceptadas[tokenDecision] = !!result.isConfirmed;
                        ejecutarCalculoYReordenarCard(card);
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
                    bonificacionesFijasActivas[reglaKey] = {
                        reglaKey: reglaKey,
                        reglaId: p.reglaId,
                        origenId: idProd,
                        origenNombre: nombreProd,
                        productoId: String(p.producto_bonificacion_id),
                        cantidad: p.regalosCalculados,
                        nombreRegla: p.nombre
                    };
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

        let subtotalCalculadoRenglon = round(unidadesACobrarNetas * precioUnitarioCascada) - descuentosEfectivoCascada;
        if (subtotalCalculadoRenglon < 0) subtotalCalculadoRenglon = 0;

        let descuentoTotalAhorrado = round(costoTotalOrdinarioLista - subtotalCalculadoRenglon);

        card.querySelector('.subtotal').innerText = subtotalCalculadoRenglon.toFixed(2);
        card.querySelector('.subtotal-lista').innerText = costoTotalOrdinarioLista.toFixed(2);
        card.querySelector('.subtotalinput').value = subtotalCalculadoRenglon.toFixed(2);
        card.querySelector('.input-precio-venta-final').value = precioUnitarioCascada;
        card.querySelector('.input-descuento-fila').value = descuentoTotalAhorrado;

        let inpRegla = card.querySelector('.input-regla-fila');
        if (!inpRegla) {
            inpRegla = crearInputOcultoMovil('arrayregla[]', 'input-regla-fila', '');
            card.appendChild(inpRegla);
        }
        inpRegla.value = reglasIdsAplicadas.join(',');

        let inpOrigen = card.querySelector('.input-origen-fila');
        if (!inpOrigen) {
            inpOrigen = crearInputOcultoMovil('arrayproducto_origen[]', 'input-origen-fila', '');
            card.appendChild(inpOrigen);
        }
        inpOrigen.value = (unidadesRegaloMismoProducto > 0) ? idProd : '';

        let spanPrecio = card.querySelector('.precio');
        let spanPrecioPromo = card.querySelector('.precio-promo-visual');
        if (precioUnitarioCascada < precioBase && cantAcumulada > 0) {
            spanPrecio.innerHTML = '<del class="text-muted">' + precioBase.toFixed(2) + '</del>';
            spanPrecioPromo.innerHTML = '<span class="text-success fw-bold">Q' + precioUnitarioCascada.toFixed(2) + '</span>';
        } else {
            spanPrecio.innerText = precioBase.toFixed(2);
            spanPrecioPromo.innerHTML = '';
        }

        let contenedorPromoTag = card.querySelector('.contenedor-promo-tag-fila');
        if (contenedorPromoTag) {
            contenedorPromoTag.innerHTML = '';
            if (tagsPromosAplicadas.length > 0 && cantAcumulada > 0) {
                let badge = document.createElement('span');
                badge.className = 'badge bg-success text-wrap text-start';
                badge.style.fontSize = '0.7rem';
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

        let bloqueDescuento = card.querySelector('.bloque-descuento-fila');
        let lblDescuento = card.querySelector('.lbl-descuento-fila');
        if (descuentoTotalAhorrado > 0 && cantAcumulada > 0) {
            lblDescuento.innerText = descuentoTotalAhorrado.toFixed(2);
            bloqueDescuento.classList.remove('d-none');
        } else {
            bloqueDescuento.classList.add('d-none');
        }

        if (cantAcumulada > 0) {
            card.classList.add('card-seleccionada');
        } else {
            card.classList.remove('card-seleccionada');
        }

        sincronizarBonificacionesCruzadas();
        calcularTotalGeneralMobile();

        clearTimeout(temporizadorReordenamiento);
        temporizadorReordenamiento = setTimeout(() => {
            const contenedorTablero = document.getElementById('contenedor-productos-pos');
            if (!contenedorTablero) return;

            if (cantAcumulada > 0) {
                if (contenedorTablero.firstChild !== card) {
                    contenedorTablero.prepend(card);
                    sincronizarBonificacionesCruzadas(); // 👈 Mantiene el obsequio pegado debajo tras subir
                    card.scrollIntoView({ behavior: "smooth", block: "center" });
                }
            }
             else {
                contenedorTablero.appendChild(card);
            }
        }, 1000);
    }
    function sincronizarBonificacionesCruzadas() {
        const form = document.getElementById('formVenta');
        if (!form) return;

        // Limpiar bloques previos de obsequios
        document.querySelectorAll('.bloque-obsequio-movil').forEach(el => el.remove());

        let listaUnificada = [];

        // 1. Bonificaciones cruzadas fijas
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

        // 2. Bonificaciones de libre elección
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

        // Agrupar obsequios por producto origen para insertarlos justo debajo de su tarjeta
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
            let descTotal = round(item.precioLista * item.cantidad);
            let listaTotal = round(item.precioLista * item.cantidad);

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
            sub.textContent = 'Promo: ' + item.nombreRegla + ' | Lista: Q' + listaTotal.toFixed(2) + ' | Desc.: -Q' + descTotal.toFixed(2) + ' | Cobro: Q0.00';
            infoDiv.appendChild(sub);

            infoDiv.appendChild(crearInputOcultoMovil('arrayidproducto[]', '', item.productoId));
            infoDiv.appendChild(crearInputOcultoMovil('arrayproducto_origen[]', '', item.origenId || ''));
            infoDiv.appendChild(crearInputOcultoMovil('arrayregla[]', '', item.reglaId || ''));
            infoDiv.appendChild(crearInputOcultoMovil('arraycantidad[]', '', item.cantidad));
            infoDiv.appendChild(crearInputOcultoMovil('arrayprecioventa[]', 'input-precio-obsequio', item.precioLista));
            infoDiv.appendChild(crearInputOcultoMovil('arraysubiva[]', '', 0));
            infoDiv.appendChild(crearInputOcultoMovil('arraydescuento[]', 'input-descuento-obsequio', descTotal));
            infoDiv.appendChild(crearInputOcultoMovil('Subtotal[]', '', 0));

                alerta.appendChild(infoDiv);

                if (item.esLibre) {
                    let btnQuitar = document.createElement('button');
                    btnQuitar.type = 'button';
                    btnQuitar.className = 'btn btn-sm btn-outline-danger py-0 px-2';
                    btnQuitar.textContent = '✕';
                    btnQuitar.onclick = function() { quitarBonificacionLibreMovil(item.idxLibre); };
                    alerta.appendChild(btnQuitar);
                }

                contenedorGrupo.appendChild(alerta);
            });

            // Insertar justo debajo de la tarjeta del producto que activó la promoción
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


    function quitarBonificacionLibreMovil(idx) {
        let item = bonificacionesLibresElegidas[idx];
        bonificacionesLibresElegidas.splice(idx, 1);
        if (item && item.origenId) {
            let cardOrigen = document.getElementById('producto-' + item.origenId);
            if (cardOrigen) ejecutarCalculoYReordenarCard(cardOrigen);
        } else {
            sincronizarBonificacionesCruzadas();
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

        document.querySelectorAll('#contenedor-productos-pos .card').forEach(card => {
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
            ejecutarCalculoYReordenarCard(cardOrigen);
        } else {
            sincronizarBonificacionesCruzadas();
        }

        bootstrap.Modal.getInstance(document.getElementById('modalElegirBonificacion'))?.hide();
    }
</script>
@endpush
