@extends('layouts.app')

@section('title', 'Mi Suscripción y Pagos')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-credit-card text-primary me-2"></i>Mi Suscripción Mensual — {{ $tienda->Nombre ?? '' }}
            </h3>
            <small class="text-muted">Gestiona tu plan contratado en USD, el pago de tu licencia mensual y tus comprobantes de depósito</small>
        </div>

        @can('gestionar-mi-suscripcion')
            <a href="{{ route('saas.planes.configurador') }}" class="btn btn-primary btn-sm fw-bold shadow-sm">
                <i class="fas fa-sliders-h me-1"></i> Personalizar Mi Plan (USD)
            </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger py-2 small fw-bold">
            <i class="fas fa-lock me-1"></i> {{ session('error') }}
        </div>
    @endif

    <!-- BANNER DE ESTADO ACTUAL DE LA TIENDA -->
    @php
        $estTienda = $tienda->EstatusContable ?? 'A';
        $itemsPlan = \Illuminate\Support\Facades\DB::table('tienda_suscripcion_items as tsi')
            ->join('saas_planes_nodos as n', 'n.id', '=', 'tsi.nodo_id')
            ->where('tsi.fkTienda', (int) ($tienda->idTienda ?? 0))
            ->select('n.nombre', 'n.parent_id', 'tsi.cantidad', 'tsi.precio_unitario_usd', 'tsi.subtotal_usd')
            ->orderByRaw('n.parent_id IS NOT NULL ASC')
            ->get();
    @endphp

    @if($estTienda === 'B')
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <h5 class="fw-bold mb-1"><i class="fas fa-ban me-2"></i>Sistema Bloqueado por Falta de Pago (Estatus B)</h5>
            <p class="mb-0 small">Han transcurrido los 7 días de plazo sin pago aprobado. Sube tu comprobante de depósito en el formulario de abajo para que el administrador reactive tu cuenta del 1 al último día del mes.</p>
        </div>
    @elseif($estTienda === 'I' && $suscripcionActual)
        <div class="alert alert-warning border-0 shadow-sm mb-4">
            <h5 class="fw-bold mb-1"><i class="fas fa-hourglass-half me-2"></i>Periodo de Pago Activo — Te quedan {{ $diasRestantes ?? 0 }} día(s)</h5>
            <p class="mb-0 small">
                Fecha límite de pago: <strong>{{ \Carbon\Carbon::parse($suscripcionActual->fecha_limite_pago)->format('d/m/Y') }}</strong>. 
                Si al finalizar ese día no se ha validado tu comprobante, el sistema pasará automáticamente a estado <strong>Bloqueado (B)</strong>.
            </p>
        </div>
    @elseif(!empty($tienda->es_trial) && !empty($tienda->trial_hasta))
        @php
            $diasTrialRest = max(0, (int) \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($tienda->trial_hasta), false));
        @endphp
        <div class="alert alert-info border-0 shadow-sm mb-4">
            <h5 class="fw-bold mb-1"><i class="fas fa-gift me-2"></i>Período de Prueba Activo — Te quedan {{ $diasTrialRest }} día(s)</h5>
            <p class="mb-0 small">
                Tu licencia de evaluación gratuita vence el <strong>{{ \Carbon\Carbon::parse($tienda->trial_hasta)->format('d/m/Y') }}</strong>. 
                Aprovecha para configurar tus módulos en <strong>Personalizar Mi Plan (USD)</strong> antes de emitir tu primera factura mensual.
            </p>
        </div>
    @elseif($estTienda === 'A')
        <div class="alert alert-success border-0 shadow-sm mb-4">
            <h5 class="fw-bold mb-1"><i class="fas fa-check-circle me-2"></i>Suscripción Activa (Estatus A)</h5>
            <p class="mb-0 small">
                Tu licencia mensual se encuentra vigente
                @if(!empty($tienda->licencia_valida_hasta))
                    hasta el <strong>{{ \Carbon\Carbon::parse($tienda->licencia_valida_hasta)->format('d/m/Y') }}</strong>.
                @else
                    y operando con normalidad.
                @endif
            </p>
        </div>
    @endif

    <!-- RESUMEN DEL PLAN CONTRATADO EN USD -->
    @if($itemsPlan->isNotEmpty())
        <div class="card border-0 shadow-sm mb-4 border-start border-4 border-primary">
            <div class="card-body py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small">
                    <span class="fw-bold text-dark d-block mb-1"><i class="fas fa-cubes text-primary me-1"></i> Servicios Activos en Mi Plan:</span>
                    @foreach($itemsPlan as $ip)
                        <span class="badge {{ is_null($ip->parent_id) ? 'bg-primary' : 'bg-light text-dark border' }} me-1 mb-1">
                            {{ $ip->nombre }} {{ $ip->cantidad > 1 ? '(x' . $ip->cantidad . ')' : '' }} — ${{ number_format($ip->subtotal_usd, 2) }} USD
                        </span>
                    @endforeach
                </div>
                <div class="text-end">
                    <span class="small text-muted d-block">Tarifa Mensual Configurada:</span>
                    <span class="fs-5 fw-bold text-success">${{ number_format($tienda->tarifa_mensual_usd ?? 0, 2) }} USD / mes</span>
                </div>
            </div>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- TARJETA IZQUIERDA: COBRO DEL MES Y CARGA DE BOLETA -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-dark text-white fw-bold py-2">
                    <i class="fas fa-file-invoice-dollar text-warning me-1"></i> Cobro del Periodo Actual
                </div>
                <div class="card-body">
                    @if($suscripcionActual)
                        <div class="p-3 rounded bg-light border mb-3">
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Período Facturado:</span>
                                <strong>01/{{ str_pad($suscripcionActual->mes, 2, '0', STR_PAD_LEFT) }}/{{ $suscripcionActual->anio }} al {{ \Carbon\Carbon::parse($suscripcionActual->periodo_fin)->format('d/m/Y') }}</strong>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mb-1">
                                <span>Fecha Límite de Pago:</span>
                                <strong class="text-danger">{{ \Carbon\Carbon::parse($suscripcionActual->fecha_limite_pago)->format('d/m/Y') }}</strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                                <span class="fw-bold">Monto a Pagar:</span>
                                <h3 class="fw-bold text-primary mb-0">Q {{ number_format($suscripcionActual->monto_cobrado, 2) }}</h3>
                            </div>
                        </div>

                        <div class="mb-3">
                            <a href="{{ route('suscripcion.pdf', $suscripcionActual->id) }}" class="btn btn-outline-danger btn-sm w-100 fw-bold">
                                <i class="fas fa-file-pdf me-1"></i> Descargar Orden de Cobro (PDF)
                            </a>
                        </div>

                        @if($suscripcionActual->estatus === 'RECHAZADO' && !empty($suscripcionActual->observacion_admin))
                            <div class="alert alert-danger py-2 px-3 small">
                                <strong>Motivo de rechazo anterior:</strong> {{ $suscripcionActual->observacion_admin }}
                            </div>
                        @endif

                        @if($suscripcionActual->estatus === 'APROBADO')
                            <div class="alert alert-success text-center py-3 mb-0 small fw-bold">
                                <i class="fas fa-check-double fa-lg d-block mb-1"></i>
                                Pago aprobado el {{ \Carbon\Carbon::parse($suscripcionActual->validado_el)->format('d/m/Y H:i') }}.
                            </div>
                        @else
                            <form method="POST" action="{{ route('suscripcion.subir') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="suscripcion_id" value="{{ $suscripcionActual->id }}">

                                <div class="mb-2">
                                    <label class="form-label small fw-bold">No. de Boleta / Referencia de Transferencia *</label>
                                    <input type="text" name="referencia_boleta" value="{{ $suscripcionActual->referencia_boleta }}" class="form-control form-control-sm" placeholder="Ej. 98451230" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label small fw-bold">Comprobante (Imagen JPG/PNG o PDF, máx. 5MB) *</label>
                                    <input type="file" name="comprobante" accept=".jpg,.jpeg,.png,.webp,.pdf" class="form-control form-control-sm" required>
                                </div>

                                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">
                                    <i class="fas fa-upload me-1"></i>
                                    {{ $suscripcionActual->estatus === 'EN_REVISION' ? 'Reemplazar Comprobante en Revisión' : 'Enviar Comprobante de Pago' }}
                                </button>
                            </form>
                        @endif
                    @else
                        <div class="text-center text-muted py-4 small">
                            No tienes cobros pendientes registrados para este mes.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- TARJETA DERECHA: HISTORIAL DE PAGOS -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-bold py-2 border-bottom">
                    <i class="fas fa-history text-secondary me-1"></i> Historial de Suscripciones y Comprobantes
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Período</th>
                                <th class="text-end">Monto</th>
                                <th>Límite Pago</th>
                                <th>Referencia</th>
                                <th class="text-center">Estatus</th>
                                <th class="text-end">Comprobante</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($historial as $h)
                                <tr>
                                    <td class="fw-bold">{{ str_pad($h->mes, 2, '0', STR_PAD_LEFT) }}/{{ $h->anio }}</td>
                                    <td class="text-end fw-bold">Q {{ number_format($h->monto_cobrado, 2) }}</td>
                                    <td>{{ \Carbon\Carbon::parse($h->fecha_limite_pago)->format('d/m/Y') }}</td>
                                    <td>{{ $h->referencia_boleta ?: '—' }}</td>
                                    <td class="text-center">
                                        @php
                                            $badge = match($h->estatus) {
                                                'APROBADO'    => 'bg-success',
                                                'EN_REVISION' => 'bg-info text-dark',
                                                'RECHAZADO'   => 'bg-danger',
                                                default       => 'bg-warning text-dark',
                                            };
                                        @endphp
                                        <span class="badge {{ $badge }}">{{ $h->estatus }}</span>
                                    </td>
                                    <td class="text-end">
                                        @if(!empty($h->comprobante_path))
                                            <a href="{{ asset('storage/' . $h->comprobante_path) }}" target="_blank" class="btn btn-outline-primary btn-sm py-0 px-2">
                                                <i class="fas fa-eye"></i> Ver
                                            </a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">Sin historial registrado.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
