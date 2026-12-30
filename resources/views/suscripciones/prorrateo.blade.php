@extends('layouts.app')

@section('title', 'Suscripciones y Prorrateo de Planes')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Gestión de Suscripciones y Cambio de Plan</h1>

    @include('layouts.partials.alert')

    <!-- 1. SUSCRIPCIONES ACTIVAS -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white fw-bold">
            <i class="fas fa-sync-alt me-1"></i> Suscripciones Activas
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tienda / Empresa</th>
                        <th>Plan Actual</th>
                        <th>Precio Mensual</th>
                        <th>Ciclo Actual</th>
                        <th>Descuento</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($suscripciones as $sub)
                    <tr>
                        <td>#{{ $sub->id }}</td>
                        <td class="fw-bold">{{ $sub->nombre_tienda ?? 'Tienda #' . $sub->fkTienda }}</td>
                        <td><span class="badge bg-info text-dark">{{ $sub->plan_actual_nombre }}</span></td>
                        <td>$ {{ number_format($sub->plan_actual_precio, 2) }}</td>
                        <td>{{ $sub->fecha_inicio ?? 'N/A' }} al {{ $sub->fecha_fin ?? 'N/A' }}</td>
                        <td>$ {{ number_format($sub->descuento_usd ?? 0, 2) }}</td>
                        <td>
                            @can('cambiar-plan-suscripcion')
                            <button type="button"
                                class="btn btn-sm btn-warning fw-bold btn-abrir-cambio-plan"
                                data-id="{{ $sub->id }}"
                                data-plan-actual="{{ $sub->plan_actual_nombre }}"
                                data-plan-id="{{ $sub->plan_id }}">
                                Cambiar Plan (Prorrateo)
                            </button>
                            @endcan
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. BITÁCORA DE TRAMOS POR DÍAS DE USO -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-dark text-white fw-bold">
            <i class="fas fa-calendar-day me-1"></i> Detalle de Días Consumidos por Plan (Tramos del Ciclo)
        </div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-bordered align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Suscripción</th>
                        <th>Plan</th>
                        <th>Tarifa Diaria</th>
                        <th>Desde</th>
                        <th>Hasta</th>
                        <th>Días Usados</th>
                        <th>Subtotal Tramo</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tramos as $t)
                    <tr>
                        <td>#{{ $t->suscripcion_id }}</td>
                        <td class="fw-bold">{{ $t->nombre_plan }}</td>
                        <td>$ {{ number_format($t->tarifa_diaria, 4) }}</td>
                        <td>{{ $t->fecha_desde }}</td>
                        <td>{{ $t->fecha_hasta }}</td>
                        <td class="fw-bold">{{ $t->dias_consumidos }} días</td>
                        <td class="fw-bold text-primary">$ {{ number_format($t->subtotal_tramo, 2) }}</td>
                        <td>
                            <span class="badge {{ $t->estatus === 'A' ? 'bg-success' : 'bg-secondary' }}">
                                {{ $t->estatus === 'A' ? 'Activo en curso' : 'Cerrado por cambio' }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. FACTURAS Y LIQUIDACIONES DE PRORRATEO -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-success text-white fw-bold">
            <i class="fas fa-file-invoice-dollar me-1"></i> Facturas y Ajustes por Cambio de Plan
        </div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Documento</th>
                        <th>Período</th>
                        <th>Plan Anterior</th>
                        <th>Plan Nuevo</th>
                        <th>Crédito Previo</th>
                        <th>Total a Pagar</th>
                        <th>Tipo</th>
                        <th>Estatus</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($facturas as $f)
                    <tr>
                        <td class="fw-bold">{{ $f->numero_documento }}</td>
                        <td>{{ $f->periodo_inicio }} al {{ $f->periodo_fin }}</td>
                        <td>$ {{ number_format($f->monto_plan_anterior, 2) }}</td>
                        <td>$ {{ number_format($f->monto_plan_nuevo, 2) }}</td>
                        <td class="text-success">- $ {{ number_format($f->credito_pagado_previo, 2) }}</td>
                        <td class="fw-bold text-danger">$ {{ number_format($f->total_a_pagar, 2) }}</td>
                        <td>{{ $f->tipo_cobro }}</td>
                        <td>
                            <span class="badge {{ $f->estatus === 'G' ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ $f->estatus === 'G' ? 'Pagada' : 'Pendiente' }}
                            </span>
                        </td>
                        <td>
                            @if($f->estatus === 'P')
                                @can('pagar-factura-suscripcion')
                                    <form action="{{ route('suscripciones.facturas.pagar', $f->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success">Registrar Pago</button>
                                    </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CAMBIO DE PLAN CON SIMULADOR -->
<div class="modal fade" id="modalCambioPlan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title fw-bold">Cambiar Plan con Prorrateo por Días</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="sim_suscripcion_id">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Plan Actual:</label>
                        <input type="text" id="sim_plan_actual" class="form-control" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Nuevo Plan:</label>
                        <select id="sim_nuevo_plan_id" class="form-select">
                            @foreach($planes as $pl)
                                <option value="{{ $pl->id }}">
                                    {{ $pl->nombre }} ($ {{ number_format($pl->precio_mensual ?? $pl->precio ?? 0, 2) }}/mes)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Modalidad de Facturación:</label>
                        <select id="sim_modo_cobro" class="form-select">
                            <option value="INMEDIATO">Cobro Inmediato (Descuenta mes ya pagado y cobra diferencia hoy)</option>
                            <option value="AL_CORTE">Facturar al Corte (Suma días plan viejo + días plan nuevo al final del ciclo)</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="button" id="btnCalcularProrrateo" class="btn btn-primary w-100">
                            Calcular Prorrateo
                        </button>
                    </div>
                </div>

                <div id="resultadoSimulacionProrrateo" class="mt-4 d-none">
                    <div class="alert alert-info mb-0">
                        <h6 class="fw-bold mb-2">Desglose de Facturación Prorrateada:</h6>
                        <ul class="mb-2" id="listaDesgloseProrrateo"></ul>
                        <h5 class="fw-bold text-end mb-0" id="totalPagarProrrateo"></h5>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnConfirmarCambioPlan" class="btn btn-success d-none">
                    Confirmar Cambio y Generar Factura
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(document).ready(function () {
    $('.btn-abrir-cambio-plan').on('click', function () {
        $('#sim_suscripcion_id').val($(this).data('id'));
        $('#sim_plan_actual').val($(this).data('plan-actual'));
        $('#resultadoSimulacionProrrateo').addClass('d-none');
        $('#btnConfirmarCambioPlan').addClass('d-none');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCambioPlan')).show();
    });

    $('#btnCalcularProrrateo').on('click', function () {
        let subId     = $('#sim_suscripcion_id').val();
        let nuevoPlan = $('#sim_nuevo_plan_id').val();
        let modoCobro = $('#sim_modo_cobro').val();

        $.post('/suscripciones/' + subId + '/simular-cambio', {
            _token: '{{ csrf_token() }}',
            nuevo_plan_id: nuevoPlan,
            modo_cobro: modoCobro
        })
        .done(function (res) {
            let r = res.resumen;
            let html = `
                <li><b>Plan Anterior (${r.plan_anterior}):</b> ${r.dias_plan_anterior} días × $${r.tarifa_diaria_anterior} = <b>$${r.monto_plan_anterior.toFixed(2)}</b></li>
                <li><b>Plan Nuevo (${r.plan_nuevo}):</b> ${r.dias_plan_nuevo} días × $${r.tarifa_diaria_nuevo} = <b>$${r.monto_plan_nuevo.toFixed(2)}</b></li>
                <li><b>Total Ciclo Combinado (${r.dias_totales_ciclo} días):</b> $${r.total_ciclo_combinado.toFixed(2)}</li>
                <li><b>Crédito por pago previo:</b> - $${r.credito_pagado_previo.toFixed(2)}</li>
            `;
            if (r.saldo_a_favor_proximo_ciclo > 0) {
                html += `<li class="text-success"><b>Saldo a favor para próximo ciclo:</b> $${r.saldo_a_favor_proximo_ciclo.toFixed(2)}</li>`;
            }
            $('#listaDesgloseProrrateo').html(html);
            $('#totalPagarProrrateo').text('Total a Facturar Hoy: $ ' + r.total_a_pagar.toFixed(2));
            $('#resultadoSimulacionProrrateo').removeClass('d-none');
            $('#btnConfirmarCambioPlan').removeClass('d-none');
        })
        .fail(function (xhr) {
            Swal.fire('Atención', xhr.responseJSON?.message || 'Error al simular cambio.', 'warning');
        });
    });

    $('#btnConfirmarCambioPlan').on('click', function () {
        let subId     = $('#sim_suscripcion_id').val();
        let nuevoPlan = $('#sim_nuevo_plan_id').val();
        let modoCobro = $('#sim_modo_cobro').val();

        $.post('/suscripciones/' + subId + '/ejecutar-cambio', {
            _token: '{{ csrf_token() }}',
            nuevo_plan_id: nuevoPlan,
            modo_cobro: modoCobro
        })
        .done(function (res) {
            Swal.fire('¡Actualizado!', res.message, 'success').then(() => window.location.reload());
        })
        .fail(function (xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'No se pudo procesar el cambio.', 'error');
        });
    });
});
</script>
@endpush
@extends('layouts.app')

@section('title', 'Suscripciones y Prorrateo de Planes')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Gestión de Suscripciones y Cambio de Plan</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Suscripciones y Prorrateo</li>
    </ol>

    @include('layouts.partials.alert')

    <!-- 1. SUSCRIPCIONES ACTIVAS -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white fw-bold">
            <i class="fas fa-sync-alt me-1"></i> Suscripciones Activas (Módulos / Planes Contratados)
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Tienda / Empresa</th>
                        <th>Plan / Módulo Actual</th>
                        <th>Cantidad</th>
                        <th>Subtotal Mensual (USD)</th>
                        <th>Ciclo Actual</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suscripciones as $sub)
                    <tr>
                        <td>#{{ $sub->id }}</td>
                        <td class="fw-bold">{{ $sub->nombre_tienda ?? 'Tienda #' . $sub->fkTienda }}</td>
                        <td><span class="badge bg-info text-dark">{{ $sub->plan_actual_nombre }}</span></td>
                        <td>{{ $sub->cantidad ?? 1 }}</td>
                        <td class="fw-bold">$ {{ number_format($sub->plan_actual_precio, 2) }}</td>
                        <td>{{ $sub->fecha_inicio ?? 'N/A' }} al {{ $sub->fecha_fin ?? 'N/A' }}</td>
                        <td>
                            @can('cambiar-plan-suscripcion')
                            <button type="button"
                                class="btn btn-sm btn-warning fw-bold btn-abrir-cambio-plan"
                                data-id="{{ $sub->id }}"
                                data-plan-actual="{{ $sub->plan_actual_nombre }}"
                                data-cantidad="{{ $sub->cantidad ?? 1 }}">
                                Cambiar Plan (Prorrateo)
                            </button>
                            @endcan
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-3">No hay suscripciones activas registradas.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 2. BITÁCORA DE TRAMOS POR DÍAS DE USO -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-dark text-white fw-bold">
            <i class="fas fa-calendar-day me-1"></i> Detalle de Días Consumidos por Plan (Tramos del Ciclo)
        </div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-bordered align-middle">
                <thead class="table-secondary">
                    <tr>
                        <th>Suscripción</th>
                        <th>Plan / Módulo</th>
                        <th>Tarifa Diaria</th>
                        <th>Desde</th>
                        <th>Hasta</th>
                        <th>Días Usados</th>
                        <th>Subtotal Tramo</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tramos as $t)
                    <tr>
                        <td>#{{ $t->suscripcion_id }}</td>
                        <td class="fw-bold">{{ $t->nombre_plan }}</td>
                        <td>$ {{ number_format($t->tarifa_diaria, 4) }}</td>
                        <td>{{ $t->fecha_desde }}</td>
                        <td>{{ $t->fecha_hasta }}</td>
                        <td class="fw-bold">{{ $t->dias_consumidos }} días</td>
                        <td class="fw-bold text-primary">$ {{ number_format($t->subtotal_tramo, 2) }}</td>
                        <td>
                            <span class="badge {{ $t->estatus === 'A' ? 'bg-success' : 'bg-secondary' }}">
                                {{ $t->estatus === 'A' ? 'Activo en curso' : 'Cerrado por cambio' }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-3">Aún no se han registrado cambios de plan en el ciclo.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 3. FACTURAS Y LIQUIDACIONES DE PRORRATEO -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-success text-white fw-bold">
            <i class="fas fa-file-invoice-dollar me-1"></i> Facturas y Ajustes por Cambio de Plan
        </div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Documento</th>
                        <th>Período</th>
                        <th>Plan Anterior</th>
                        <th>Plan Nuevo</th>
                        <th>Crédito Previo</th>
                        <th>Total a Pagar</th>
                        <th>Tipo</th>
                        <th>Estatus</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($facturas as $f)
                    <tr>
                        <td class="fw-bold">{{ $f->numero_documento }}</td>
                        <td>{{ $f->periodo_inicio }} al {{ $f->periodo_fin }}</td>
                        <td>$ {{ number_format($f->monto_plan_anterior, 2) }}</td>
                        <td>$ {{ number_format($f->monto_plan_nuevo, 2) }}</td>
                        <td class="text-success">- $ {{ number_format($f->credito_pagado_previo, 2) }}</td>
                        <td class="fw-bold text-danger">$ {{ number_format($f->total_a_pagar, 2) }}</td>
                        <td>{{ $f->tipo_cobro }}</td>
                        <td>
                            <span class="badge {{ $f->estatus === 'G' ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ $f->estatus === 'G' ? 'Pagada' : 'Pendiente' }}
                            </span>
                        </td>
                        <td>
                            @if($f->estatus === 'P')
                                @can('pagar-factura-suscripcion')
                                <form action="{{ route('suscripciones.facturas.pagar', $f->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">Registrar Pago</button>
                                </form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-3">No hay facturas de prorrateo pendientes o emitidas.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CAMBIO DE PLAN CON SIMULADOR -->
<div class="modal fade" id="modalCambioPlan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title fw-bold">Cambiar Plan con Prorrateo por Días</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="sim_suscripcion_id">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label fw-bold">Plan Actual:</label>
                        <input type="text" id="sim_plan_actual" class="form-control" readonly>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-bold">Nuevo Plan / Módulo:</label>
                        <select id="sim_nuevo_plan_id" class="form-select">
                            @foreach($planes as $pl)
                                <option value="{{ $pl->id }}">
                                    {{ $pl->nombre }} ($ {{ number_format($pl->precio_usd ?? 0, 2) }}/mes)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-bold">Cant.:</label>
                        <input type="number" id="sim_cantidad" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Modalidad de Facturación:</label>
                        <select id="sim_modo_cobro" class="form-select">
                            <option value="INMEDIATO">Cobro Inmediato (Descuenta mes ya pagado y cobra diferencia hoy)</option>
                            <option value="AL_CORTE">Facturar al Corte (Suma días plan viejo + días plan nuevo al final del ciclo)</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="button" id="btnCalcularProrrateo" class="btn btn-primary w-100">
                            Calcular Prorrateo
                        </button>
                    </div>
                </div>

                <div id="resultadoSimulacionProrrateo" class="mt-4 d-none">
                    <div class="alert alert-info mb-0">
                        <h6 class="fw-bold mb-2">Desglose de Facturación Prorrateada:</h6>
                        <ul class="mb-2" id="listaDesgloseProrrateo"></ul>
                        <h5 class="fw-bold text-end mb-0" id="totalPagarProrrateo"></h5>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" id="btnConfirmarCambioPlan" class="btn btn-success d-none">
                    Confirmar Cambio y Generar Factura
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
$(document).ready(function () {
    $('.btn-abrir-cambio-plan').on('click', function () {
        $('#sim_suscripcion_id').val($(this).data('id'));
        $('#sim_plan_actual').val($(this).data('plan-actual'));
        $('#sim_cantidad').val($(this).data('cantidad') || 1);
        $('#resultadoSimulacionProrrateo').addClass('d-none');
        $('#btnConfirmarCambioPlan').addClass('d-none');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCambioPlan')).show();
    });

    $('#btnCalcularProrrateo').on('click', function () {
        let subId     = $('#sim_suscripcion_id').val();
        let nuevoPlan = $('#sim_nuevo_plan_id').val();
        let cantidad  = $('#sim_cantidad').val();
        let modoCobro = $('#sim_modo_cobro').val();

        $.post('/suscripciones/' + subId + '/simular-cambio', {
            _token: '{{ csrf_token() }}',
            nuevo_plan_id: nuevoPlan,
            cantidad: cantidad,
            modo_cobro: modoCobro
        })
        .done(function (res) {
            let r = res.resumen;
            let html = `
                <li><b>Plan Anterior (${r.plan_anterior}):</b> ${r.dias_plan_anterior} días × $${r.tarifa_diaria_anterior} = <b>$${r.monto_plan_anterior.toFixed(2)}</b></li>
                <li><b>Plan Nuevo (${r.plan_nuevo}):</b> ${r.dias_plan_nuevo} días × $${r.tarifa_diaria_nuevo} = <b>$${r.monto_plan_nuevo.toFixed(2)}</b></li>
                <li><b>Total Ciclo Combinado (${r.dias_totales_ciclo} días):</b> $${r.total_ciclo_combinado.toFixed(2)}</li>
                <li><b>Crédito por pago previo:</b> - $${r.credito_pagado_previo.toFixed(2)}</li>
            `;
            if (r.saldo_a_favor_proximo_ciclo > 0) {
                html += `<li class="text-success"><b>Saldo a favor para próximo ciclo:</b> $${r.saldo_a_favor_proximo_ciclo.toFixed(2)}</li>`;
            }
            $('#listaDesgloseProrrateo').html(html);
            $('#totalPagarProrrateo').text('Total a Facturar Hoy: $ ' + r.total_a_pagar.toFixed(2));
            $('#resultadoSimulacionProrrateo').removeClass('d-none');
            $('#btnConfirmarCambioPlan').removeClass('d-none');
        })
        .fail(function (xhr) {
            Swal.fire('Atención', xhr.responseJSON?.message || 'Error al simular cambio.', 'warning');
        });
    });

    $('#btnConfirmarCambioPlan').on('click', function () {
        let subId     = $('#sim_suscripcion_id').val();
        let nuevoPlan = $('#sim_nuevo_plan_id').val();
        let cantidad  = $('#sim_cantidad').val();
        let modoCobro = $('#sim_modo_cobro').val();

        $.post('/suscripciones/' + subId + '/ejecutar-cambio', {
            _token: '{{ csrf_token() }}',
            nuevo_plan_id: nuevoPlan,
            cantidad: cantidad,
            modo_cobro: modoCobro
        })
        .done(function (res) {
            Swal.fire('¡Actualizado!', res.message, 'success').then(() => window.location.reload());
        })
        .fail(function (xhr) {
            Swal.fire('Error', xhr.responseJSON?.message || 'No se pudo procesar el cambio.', 'error');
        });
    });
});
</script>
@endpush
