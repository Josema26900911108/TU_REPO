@extends('layouts.app')

@section('title', 'Administración de Suscripciones SaaS')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-server text-primary me-2"></i>Control de Suscripciones y Cobros SaaS
            </h3>
            <small class="text-muted">Emite montos mensuales ((Plan USD + Nube USD − Descuento) × T.C.), otorga trial único y valida comprobantes</small>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            @php
                $tcActual     = (float) ($saasConfig->tipo_cambio_usd ?? 7.78);
                $simboloLocal = $saasConfig->moneda_local_simbolo ?? 'Q';
            @endphp

            <form method="POST" action="{{ route('suscripcion.tipocambio.update') }}" class="d-flex align-items-center gap-1 bg-white p-1 rounded border shadow-sm">
                @csrf
                <span class="small fw-bold text-success text-nowrap px-1">T.C. $1 = {{ $simboloLocal }}</span>
                <input type="number" step="0.01" name="tipo_cambio_usd" id="tipoCambioGlobal" value="{{ number_format($tcActual, 2, '.', '') }}" class="form-control form-control-sm fw-bold text-center" style="width: 82px;" required>
                <button type="submit" class="btn btn-success btn-sm fw-bold" title="Guardar Tipo de Cambio">
                    <i class="fas fa-save"></i>
                </button>
            </form>

            <form method="POST" action="{{ route('suscripcion.tipocambio.banrural') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-success btn-sm fw-bold shadow-sm" title="Sincronizar tasa bancaria">
                    <i class="fas fa-sync-alt me-1"></i> Banguat
                </button>
            </form>

            @can('administrar-suscripciones-saas')
                <a href="{{ route('saas.planes.admin') }}" class="btn btn-outline-primary btn-sm fw-bold shadow-sm">
                    <i class="fas fa-sitemap me-1"></i> Preciario y Planes (USD)
                </a>
            @endcan

            <form method="GET" action="{{ route('suscripcion.admin') }}" class="d-flex gap-1 bg-white p-1 rounded border shadow-sm">
                <select name="mes" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                    @foreach([1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'] as $m => $nom)
                        <option value="{{ $m }}" {{ $mes == $m ? 'selected' : '' }}>{{ $nom }}</option>
                    @endforeach
                </select>
                <select name="anio" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                    @for($y = date('Y') - 1; $y <= date('Y') + 1; $y++)
                        <option value="{{ $y }}" {{ $anio == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show py-2 small">
            <i class="fas fa-exclamation-triangle me-1"></i> {{ session('warning') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-dark">
                    <tr>
                        <th style="min-width: 190px;">Tienda / Empresa</th>
                        <th style="min-width: 110px;">WhatsApp</th>
                        <th class="text-center" style="min-width: 165px;">Estatus y Trial</th>
                        <th style="min-width: 440px;">Emitir Cobro ({{ str_pad($mes, 2, '0', STR_PAD_LEFT) }}/{{ $anio }}) — Plan + Nube − Desc.</th>
                        <th class="text-center" style="min-width: 115px;">Estado Pago</th>
                        <th class="text-center" style="min-width: 115px;">Boleta / PDF</th>
                        <th class="text-end" style="min-width: 185px;">Validación</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tiendas as $t)
                        @php
                            $estBadge = match($t->EstatusContable) {
                                'A' => ['bg-success', 'A - Activo'],
                                'I' => ['bg-warning text-dark', 'I - Inicia Conteo (7d)'],
                                'B' => ['bg-danger', 'B - Bloqueado'],
                                'D' => ['bg-secondary', 'D - Desactivado'],
                                default => ['bg-light text-dark', $t->EstatusContable],
                            };
                            $usdPlan       = (float) ($t->tarifa_mensual_usd ?? 0);
                            $usdNube       = (float) ($t->costo_nube_usd ?? 0);
                            $usdDesc       = (float) ($t->descuento_usd ?? 0);
                            $totalUsdFila  = max(0, $usdPlan + $usdNube - $usdDesc);
                            $montoSugerido = $t->monto_cobrado
                                ?? ($totalUsdFila > 0 ? round($totalUsdFila * $tcActual, 2) : ($t->tarifa_mensual ?? 0));
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">{{ $t->Nombre }}</div>
                                <small class="text-muted d-block">Vigencia: {{ $t->licencia_valida_hasta ? \Carbon\Carbon::parse($t->licencia_valida_hasta)->format('d/m/Y') : 'Sin fecha' }}</small>
                                @if($usdPlan > 0)
                                    <span class="badge bg-info text-dark mt-1">Plan: ${{ number_format($usdPlan, 2) }} USD/mes</span>
                                @endif
                            </td>
                            <td>{{ $t->Telefono ?: 'Sin teléfono' }}</td>
                            <td class="text-center">
                                <span class="badge {{ $estBadge[0] }} mb-1">{{ $estBadge[1] }}</span>

                                @if(!empty($t->es_trial))
                                    <div class="small fw-bold text-primary">
                                        <i class="fas fa-gift me-1"></i>Trial hasta {{ \Carbon\Carbon::parse($t->trial_hasta)->format('d/m/Y') }}
                                    </div>
                                @elseif(!empty($t->trial_utilizado))
                                    <div class="small text-muted">
                                        <i class="fas fa-lock me-1"></i>Trial utilizado
                                    </div>
                                @else
                                    <form method="POST" action="{{ route('suscripcion.tienda.trial', $t->idTienda) }}" class="d-flex justify-content-center gap-1 align-items-center mt-1">
                                        @csrf
                                        <input type="number" name="dias_trial" value="15" min="1" max="180" class="form-control form-control-sm text-center px-1" style="width: 55px;" title="Días de prueba">
                                        <button type="submit" class="btn btn-outline-info btn-sm py-0 px-2 fw-bold">Dar Trial</button>
                                    </form>
                                @endif
                            </td>

                            <!-- Emitir cobro mensual con ancho amplio -->
                            <td>
                                <form method="POST" action="{{ route('suscripcion.emitir') }}" class="d-flex flex-wrap gap-2 align-items-center">
                                    @csrf
                                    <input type="hidden" name="fkTienda" value="{{ $t->idTienda }}">
                                    <input type="hidden" name="anio" value="{{ $anio }}">
                                    <input type="hidden" name="mes" value="{{ $mes }}">

                                    <div class="input-group input-group-sm" style="width: 135px;" title="Costo adicional de nube en USD">
                                        <span class="input-group-text bg-light text-muted px-2">Nube $</span>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               name="costo_nube_usd"
                                               value="{{ number_format($usdNube, 2, '.', '') }}"
                                               data-plan-usd="{{ $usdPlan }}"
                                               class="form-control fw-bold text-end px-2 input-nube-usd"
                                               onchange="recalcularFilaCobro(this)"
                                               onkeyup="recalcularFilaCobro(this)">
                                    </div>

                                    <div class="input-group input-group-sm" style="width: 135px;" title="Descuento comercial en USD">
                                        <span class="input-group-text bg-light text-danger px-2">Desc $</span>
                                        <input type="number"
                                               step="0.01"
                                               min="0"
                                               name="descuento_usd"
                                               value="{{ number_format($usdDesc, 2, '.', '') }}"
                                               class="form-control fw-bold text-end text-danger px-2 input-desc-usd"
                                               onchange="recalcularFilaCobro(this)"
                                               onkeyup="recalcularFilaCobro(this)">
                                    </div>

                                    <div class="input-group input-group-sm" style="width: 145px;" title="Total a cobrar en moneda local">
                                        <span class="input-group-text fw-bold px-2">{{ $simboloLocal }}</span>
                                        <input type="number"
                                               step="0.01"
                                               name="monto_cobrado"
                                               value="{{ number_format((float)$montoSugerido, 2, '.', '') }}"
                                               class="form-control fw-bold text-end text-primary px-2 input-monto-gtq"
                                               required>
                                    </div>

                                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                                        <i class="fab fa-whatsapp me-1"></i> Cobrar
                                    </button>
                                </form>

                                <small class="text-muted d-block mt-1">
                                    Plan: <strong>${{ number_format($usdPlan, 2) }}</strong>
                                    + Nube: <strong class="lbl-nube-usd">${{ number_format($usdNube, 2) }}</strong>
                                    − Desc: <strong class="text-danger lbl-desc-usd">${{ number_format($usdDesc, 2) }}</strong>
                                    = <strong class="text-success lbl-total-usd">${{ number_format($totalUsdFila, 2) }} USD</strong>
                                    (T.C. {{ $simboloLocal }} {{ number_format($tcActual, 2) }})
                                </small>

                                @if($t->fecha_limite_pago)
                                    <small class="text-danger d-block">Límite: {{ \Carbon\Carbon::parse($t->fecha_limite_pago)->format('d/m/Y') }}</small>
                                @endif
                            </td>

                            <td class="text-center">
                                @if($t->estatus_pago)
                                    @php
                                        $pBadge = match($t->estatus_pago) {
                                            'APROBADO'    => 'bg-success',
                                            'EN_REVISION' => 'bg-info text-dark',
                                            'RECHAZADO'   => 'bg-danger',
                                            default       => 'bg-warning text-dark',
                                        };
                                    @endphp
                                    <span class="badge {{ $pBadge }}">{{ $t->estatus_pago }}</span>
                                    @if($t->referencia_boleta)
                                        <small class="d-block text-muted">Ref: {{ $t->referencia_boleta }}</small>
                                    @endif
                                @else
                                    <span class="text-muted">Sin cobro</span>
                                @endif
                            </td>

                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    @if($t->suscripcion_id)
                                        <a href="{{ route('suscripcion.pdf', $t->suscripcion_id) }}" class="btn btn-outline-danger btn-sm py-0 px-2" title="PDF Orden Cobro">
                                            <i class="fas fa-file-pdf"></i>
                                        </a>
                                    @endif
                                    @if($t->comprobante_path)
                                        <a href="{{ asset('storage/' . $t->comprobante_path) }}" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2" title="Ver Comprobante Subido">
                                            <i class="fas fa-receipt"></i> Boleta
                                        </a>
                                    @endif
                                </div>
                            </td>

                            <td class="text-end">
                                @if($t->suscripcion_id && in_array($t->estatus_pago, ['EN_REVISION', 'PENDIENTE', 'RECHAZADO']))
                                    <form method="POST" action="{{ route('suscripcion.validar', $t->suscripcion_id) }}" class="d-inline-flex gap-1 align-items-center">
                                        @csrf
                                        <input type="text" name="observacion_admin" class="form-control form-control-sm" style="width: 110px;" placeholder="Nota...">
                                        <button type="submit" name="accion" value="APROBAR" class="btn btn-success btn-sm fw-bold">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="submit" name="accion" value="RECHAZAR" class="btn btn-danger btn-sm fw-bold">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                @elseif($t->estatus_pago === 'APROBADO')
                                    <span class="text-success fw-bold"><i class="fas fa-check-circle"></i> Validado</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
function recalcularFilaCobro(elemento) {
    const form      = elemento.closest('form');
    const td        = elemento.closest('td');
    const tc        = parseFloat(document.getElementById('tipoCambioGlobal')?.value) || 7.78;
    const inputNube = form.querySelector('.input-nube-usd');
    const inputDesc = form.querySelector('.input-desc-usd');
    const planUsd   = parseFloat(inputNube?.dataset.planUsd) || 0;
    const nubeUsd   = Math.max(0, parseFloat(inputNube?.value) || 0);
    const descUsd   = Math.max(0, parseFloat(inputDesc?.value) || 0);
    const totalUsd  = Math.max(0, planUsd + nubeUsd - descUsd);
    const inputGtq  = form.querySelector('.input-monto-gtq');

    if (inputGtq) {
        inputGtq.value = (totalUsd * tc).toFixed(2);
    }
    if (td) {
        const lblNube  = td.querySelector('.lbl-nube-usd');
        const lblDesc  = td.querySelector('.lbl-desc-usd');
        const lblTotal = td.querySelector('.lbl-total-usd');
        if (lblNube)  lblNube.innerText  = '$' + nubeUsd.toFixed(2);
        if (lblDesc)  lblDesc.innerText  = '$' + descUsd.toFixed(2);
        if (lblTotal) lblTotal.innerText = '$' + totalUsd.toFixed(2) + ' USD';
    }
}
</script>
@endpush
