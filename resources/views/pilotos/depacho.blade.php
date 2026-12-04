@extends('layouts.app')

@section('content')
<div class="container mt-3 mb-5" style="max-width: 600px;">
    <!-- Encabezado de la Ruta Diaria -->
    <div class="card shadow-sm border-0 bg-dark text-white mb-3 rounded-3">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-0 text-white-50 small text-uppercase fw-bold">Mi Hoja de Ruta</h6>
                    <h5 class="mb-0 fw-black text-warning">🚚 {{ $centroCostosPiloto ?? 'Sin Asignar' }}</h5>
                </div>
                <div class="text-end">
                    <span class="badge bg-primary px-2 py-1 fs-7">
                        {{ \Carbon\Carbon::parse($hoy)->format('d/m/Y') }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    @if(isset($message))
        <div class="alert alert-warning p-3 small mb-3 rounded-3 border-0 shadow-sm">
            <strong>Atención:</strong> {{ $message }}
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success p-2 small mb-3 rounded-2 shadow-xs border-0">
            <strong>¡Éxito!</strong> {{ session('success') }}
        </div>
    @endif

    <!-- LISTADO DE CLIENTES / VISITAS DEL DÍA -->
    <div class="space-y-3">
        @forelse($visitas as $index => $visita)
@php
    $tienePedidosActivos = isset($visita->pedidos_activos) && $visita->pedidos_activos->count() > 0;
    $estatusCrudo = strtoupper(trim($visita->estatus_entrega));

    // Si tiene pedidos activos y no tenía despacho registrado, pasa automáticamente a PENDIENTE
    $estatusUpper = ($tienePedidosActivos && $estatusCrudo === 'SIN PEDIDOS A DESPACHAR')
        ? 'PENDIENTE'
        : $estatusCrudo;

    $borderClass = match(true) {
        $estatusUpper === 'PENDIENTE' => 'border-warning',
        $estatusUpper === 'ENTREGADO' => 'border-success',
        default => 'border-secondary',
    };
@endphp



            <div class="card shadow-sm border-0 border-start border-4 {{ $borderClass }} rounded-3 overflow-hidden">
                <div class="p-3 bg-white">
                    <!-- Fila superior: Correlativo + Estatus -->
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-secondary me-1" style="font-size: 0.7rem;">📍 #{{ $index + 1 }}</span>
                            <small class="text-muted text-xs">Ruta: {{ $visita->nombre_ruta }}</small>
                        </div>
                        
                        @if($estatusUpper === 'PENDIENTE')
                            <span class="badge bg-warning text-dark px-2 py-1 rounded-pill fw-bold" style="font-size: 0.65rem;">⚡ PENDIENTE</span>
                        @elseif($estatusUpper === 'ENTREGADO')
                            <span class="badge bg-success px-2 py-1 rounded-pill fw-bold" style="font-size: 0.65rem;">✅ ENTREGADO</span>
                        @else
                            <span class="badge bg-light text-secondary border px-2 py-1 rounded-pill fw-bold" style="font-size: 0.65rem;">📦 {{ strtoupper($visita->estatus_entrega) }}</span>
                        @endif
                    </div>

                    <!-- Información del Cliente y Botón Vender -->
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <h5 class="text-dark fw-bold mb-1 fs-6">{{ $visita->cliente_nombre }}</h5>
                            <p class="text-secondary small mb-1 lh-sm">
                                <i class="fa-solid fa-map-location-dot text-primary me-1"></i> {{ $visita->cliente_direccion }}
                            </p>
                            <small class="text-muted d-block" style="font-size: 0.75rem;">
                                NIT / Documento: <strong>{{ $visita->cliente_nit }}</strong>
                            </small>
                        </div>

                        @can('vender-a-cliente')
                            <div class="bg-light p-2 rounded-3 border text-center">
                                <a title="Vender a Cliente por móvil" 
                                   href="{{ route('ventas.posmobile', ['idcliente' => $visita->id]) }}" 
                                   class="btn btn-link p-0 text-primary hover-shadow d-flex flex-column align-items-center" 
                                   style="text-decoration: none;">
                                    <svg xmlns="http://w3.org" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="5" y="2" width="14" height="20" rx="2" ry="2" stroke="currentColor" fill="none" stroke-width="1.5"/>
                                        <path d="M5 18h14" stroke="currentColor" stroke-width="1"/>
                                        <circle cx="9" cy="14" r="1" fill="currentColor" stroke="none"/>
                                        <circle cx="15" cy="14" r="1" fill="currentColor" stroke="none"/>
                                        <path d="M6 6h2.5l1.5 5h5l1.2-3.5H8.5" stroke="currentColor" stroke-width="1.5" fill="none"/>
                                        <circle cx="12" cy="20" r="0.7" fill="currentColor" stroke="none"/>
                                    </svg>
                                    <span style="font-size: 0.65rem;" class="fw-bold mt-1">Vender</span>
                                </a>
                            </div>
                        @endcan
                    </div>

                    <!-- Perfil del Cliente: Historial y Top 10 -->
                    <div class="d-flex gap-2 mb-3 mt-2">
                        <button type="button" 
                                class="btn btn-sm btn-outline-info flex-fill fw-semibold" 
                                onclick="cargarHistorial({{ $visita->id }}, '{{ addslashes($visita->cliente_nombre) }}')">
                            <i class="fas fa-history me-1"></i> Historial
                        </button>

                        <button type="button" 
                                class="btn btn-sm btn-outline-success flex-fill fw-semibold" 
                                onclick="cargarTopProductos({{ $visita->id }}, '{{ addslashes($visita->cliente_nombre) }}')">
                            <i class="fas fa-star me-1"></i> Top 10
                        </button>
                    </div>

                    <!-- PEDIDOS ACTIVOS (VENTAS NO CONTABILIZADAS POR DESPACHAR) -->
                    @if(isset($visita->pedidos_activos) && $visita->pedidos_activos->count() > 0)
                        <div class="alert alert-primary p-2 mb-3 rounded-2 border-0 shadow-xs">
                            <div class="fw-bold small mb-1 text-primary">
                                <i class="fas fa-truck-loading me-1"></i> Pedidos Activos ({{ $visita->pedidos_activos->count() }}):
                            </div>
                            <div class="d-flex flex-column gap-1">
                                @foreach($visita->pedidos_activos as $venta)
                                    <a href="{{ url('/mobileventas/posmobileCierre/' . $venta->id) }}" 
                                       class="btn btn-sm btn-primary d-flex justify-content-between align-items-center fw-bold">
                                        <span>Pedido #{{ $venta->id }}</span>
                                        <span>Q. {{ number_format($venta->total, 2) }} <i class="fas fa-arrow-right ms-1"></i></span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($visita->observaciones)
                        <div class="bg-light p-2 rounded text-muted mb-3 small border-start border-secondary" style="font-size: 0.75rem;">
                            <strong>Obs:</strong> {{ $visita->observaciones }}
                        </div>
                    @endif

                    <!-- Acción de Despacho (Solo si tiene despacho asignado hoy) -->
                    @if($visita->despacho_id)
                        @if($estatusUpper === 'PENDIENTE')
                            <button type="button" 
                                    onclick="abrirModalReporte({{ $visita->despacho_id }}, '{{ addslashes($visita->cliente_nombre) }}', '{{ $estatusUpper }}', '{{ addslashes($visita->observaciones ?? '') }}')" 
                                    class="btn btn-primary btn-sm w-100 fw-bold py-2 rounded-2 shadow-xs">
                                Reportar Visita / Entrega
                            </button>
                        @else
                            <button type="button" 
                                    onclick="abrirModalReporte({{ $visita->despacho_id }}, '{{ addslashes($visita->cliente_nombre) }}', '{{ $estatusUpper }}', '{{ addslashes($visita->observaciones ?? '') }}')" 
                                    class="btn btn-outline-secondary btn-sm py-1 w-100 border-0 text-decoration-underline" style="font-size: 0.75rem;">
                                Modificar reporte anterior
                            </button>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="card p-4 text-center border-0 bg-light rounded-3">
                <span class="fs-1 d-block mb-2">☕</span>
                <h6 class="text-dark fw-bold mb-1">¡Sin clientes para mostrar!</h6>
                <p class="text-muted small mb-0">No hay clientes disponibles en tu ruta para el día de hoy.</p>
            </div>
        @endforelse
    </div>
</div>
<!-- MODAL 1: REPORTAR ENTREGA -->
<div class="modal fade" id="modalReportePiloto" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered p-3">
        <div class="modal-content rounded-3 border-0 shadow">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h6 class="modal-title fs-6 fw-bold">Reportar Entrega</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formReportePiloto" action="" method="POST" class="m-0">
                @csrf
                <div class="modal-body text-sm p-3">
                    <p class="text-muted mb-3 small">Selecciona el resultado de la visita para el cliente: <br><strong id="modal-cliente-nombre" class="text-dark"></strong></p>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary mb-1">Estatus de la Visita</label>
                        <select name="estatus" id="modal-estatus-select" class="form-select form-select-md fw-bold" required>
                            <option value="ENTREGADO">✅ ENTREGADO / VISITADO</option>
                            <option value="RECHAZADO">❌ RECHAZADO / CERRADO</option>
                            <option value="PENDIENTE">⚡ MARCAR PENDIENTE</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold small text-secondary mb-1">Observaciones / Comentarios</label>
                        <textarea name="observaciones" id="modal-observaciones-text" class="form-control" rows="3" placeholder="Ej: Se entregó con Graciela Ixmay, local cerrado, reprogramar..."></textarea>
                    </div>
                </div>
                <div class="modal-footer p-2 bg-light border-top flex-nowrap">
                    <button type="button" class="btn btn-secondary btn-sm w-50" data-bs-dismiss="modal">Regresar</button>
                    <button type="submit" class="btn btn-success btn-sm w-50 fw-bold">Guardar Reporte</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: HISTORIAL DE COMPRAS -->
<div class="modal fade" id="modalHistorial" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable p-3">
        <div class="modal-content rounded-3 border-0 shadow">
            <div class="modal-header bg-info text-white py-2 px-3">
                <h6 class="modal-title fs-6 fw-bold"><i class="fas fa-history me-1"></i> Historial: <span id="historial-cliente-nombre"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-striped mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Pedido</th>
                                <th>Fecha</th>
                                <th>Total</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody id="cuerpoHistorial"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer p-2 bg-light">
                <button type="button" class="btn btn-secondary btn-sm w-100" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 3: TOP 10 PRODUCTOS -->
<div class="modal fade" id="modalTopProductos" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable p-3">
        <div class="modal-content rounded-3 border-0 shadow">
            <div class="modal-header bg-success text-white py-2 px-3">
                <h6 class="modal-title fs-6 fw-bold"><i class="fas fa-star me-1"></i> Top 10: <span id="top-cliente-nombre"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-2">
                <ul class="list-group list-group-flush small" id="listaTopProductos"></ul>
            </div>
            <div class="modal-footer p-2 bg-light">
                <button type="button" class="btn btn-secondary btn-sm w-100" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
<script>
    function abrirModalReporte(despachoId, clienteNombre, estatusActual = 'ENTREGADO', observaciones = '') {
        document.getElementById('modal-cliente-nombre').innerText = clienteNombre;
        document.getElementById('formReportePiloto').action = `/mi-despacho/actualizar/${despachoId}`;
        
        const select = document.getElementById('modal-estatus-select');
        select.value = (estatusActual === 'PENDIENTE') ? 'ENTREGADO' : estatusActual;
        document.getElementById('modal-observaciones-text').value = observaciones;

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalReportePiloto')).show();
    }

    function cargarHistorial(clienteId, clienteNombre) {
        document.getElementById('historial-cliente-nombre').innerText = clienteNombre;
        const tbody = document.getElementById('cuerpoHistorial');
        tbody.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-muted">Cargando historial...</td></tr>';
        
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHistorial')).show();

        fetch(`/clientes/${clienteId}/historial`)
            .then(response => {
                if (!response.ok) throw new Error('Error en la consulta');
                return response.json();
            })
            .then(data => {
                let html = '';
                if (data.length === 0) {
                    html = '<tr><td colspan="4" class="text-center py-3 text-muted">El cliente no registra compras anteriores.</td></tr>';
                } else {
                    data.forEach(pedido => {
                        html += `<tr>
                            <td class="fw-bold">#${pedido.id}</td>
                            <td>${pedido.fecha}</td>
                            <td class="fw-semibold">Q. ${parseFloat(pedido.total).toFixed(2)}</td>
                            <td><span class="badge bg-secondary">${pedido.estado}</span></td>
                        </tr>`;
                    });
                }
                tbody.innerHTML = html;
            })
            .catch(() => {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center py-3 text-danger">No se pudo cargar el historial.</td></tr>';
            });
    }

    function cargarTopProductos(clienteId, clienteNombre) {
        document.getElementById('top-cliente-nombre').innerText = clienteNombre;
        const lista = document.getElementById('listaTopProductos');
        lista.innerHTML = '<li class="list-group-item text-center py-3 text-muted">Cargando productos...</li>';

        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTopProductos')).show();

        fetch(`/clientes/${clienteId}/top-productos`)
            .then(response => {
                if (!response.ok) throw new Error('Error en la consulta');
                return response.json();
            })
            .then(data => {
                let html = '';
                if (data.length === 0) {
                    html = '<li class="list-group-item text-center py-3 text-muted">Sin datos de productos para este cliente.</li>';
                } else {
                    data.forEach((item, index) => {
                        html += `<li class="list-group-item d-flex justify-content-between align-items-center px-2">
                            <span class="me-2"><strong>#${index + 1}</strong> ${item.producto}</span>
                            <span class="badge bg-success rounded-pill text-nowrap">${item.total_cantidad} uds. (${item.veces_comprado} ped.)</span>
                        </li>`;
                    });
                }
                lista.innerHTML = html;
            })
            .catch(() => {
                lista.innerHTML = '<li class="list-group-item text-center py-3 text-danger">No se pudieron cargar los productos.</li>';
            });
    }
</script>

<style>
    .space-y-3 > * + * { margin-top: 1rem !important; }
    .fs-7 { font-size: 0.8rem; }
    .fw-black { font-weight: 900; }
</style>
@endsection
