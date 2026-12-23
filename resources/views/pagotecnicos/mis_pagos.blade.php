@extends('layouts.app')

@section('title', 'Mis Pagos y Liquidaciones')

@push('css')
<link href="{{ asset('css/bootstrap-select.min.css') }}" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script src="{{ asset('js/sweetalert2@11.js') }}"></script>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Mis Pagos y Liquidaciones</h1>

    <div class="row justify-content-center my-4">
        <div class="col-md-5">
            <div class="card border-0 shadow-sm text-white" style="background: linear-gradient(135deg, #198754 0%, #146c43 100%);">
                <div class="card-body text-center">
                    <h6 class="text-white-50 text-uppercase fw-bold mb-1">Acumulado Pendiente de Liquidar (Estatus S)</h6>
                    <h2 class="fw-bold mb-0">Q {{ number_format($contadorPendiente ?? 0, 2) }}</h2>
                    <small class="text-white-50">Se reinicia a Q 0.00 al emitirse cada corte de liquidación</small>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-dark text-white fw-bold">
            <i class="fas fa-file-signature me-2"></i> Historial de Liquidaciones Emitidas ({{ $tecnico->nombre }})
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th>
                            <th>Fecha Emisión</th>
                            <th class="text-end">Haberes (H)</th>
                            <th class="text-end">Descuentos (D)</th>
                            <th class="text-end">Total a Cobrar</th>
                            <th class="text-center">Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($liquidaciones as $liq)
                            <tr>
                                <td class="fw-bold">{{ $liq->codigo_liquidacion }}</td>
                                <td>{{ \Carbon\Carbon::parse($liq->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="text-end text-success">Q {{ number_format($liq->total_haberes, 2) }}</td>
                                <td class="text-end text-danger">-Q {{ number_format($liq->total_descuentos, 2) }}</td>
                                <td class="text-end fw-bold fs-6">Q {{ number_format($liq->total_neto, 2) }}</td>
                                <td class="text-center">
                                    @if($liq->estatus === 'PE')
                                        <span class="badge bg-warning text-dark">Pendiente de tu Aceptación</span>
                                    @elseif($liq->estatus === 'AP')
                                        <span class="badge bg-info text-dark">Aceptado - En Proceso Contable</span>
                                    @elseif($liq->estatus === 'PG')
                                        <span class="badge bg-success">Pagado ({{ $liq->folio_cabecera }})</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    @if($liq->estatus === 'PE')
                                        <button type="button" class="btn btn-success btn-sm fw-bold" onclick="aceptarLiquidacion({{ $liq->id }}, '{{ $liq->codigo_liquidacion }}', {{ $liq->total_neto }})">
                                            <i class="fas fa-signature me-1"></i> Aceptar y Firmar Pago
                                        </button>
                                    @endif
                                    <a href="{{ route('pagotecnico.pdf', $liq->id) }}" target="_blank" class="btn btn-outline-danger btn-sm">
                                        <i class="fas fa-file-pdf me-1"></i> Ver Detalle PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">No tienes liquidaciones registradas aún.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js" integrity="sha384-HwwvtgBNo3bZJJLYd8oVXjrBZt8cqVSpeBNS5n7C8IVInixGAoxmnlMuBnhbgrkm" crossorigin="anonymous"></script>
    <script src="{{ asset('js/scripts.js') }}"></script>
<script>
function aceptarLiquidacion(id, codigo, monto) {
    Swal.fire({
        title: '¿Aceptar liquidación ' + codigo + '?',
        html: `Al confirmar, se estampará tu <b>firma digitalizada</b> aceptando el monto neto de <b>Q ${parseFloat(monto).toFixed(2)}</b>.`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        confirmButtonText: 'Sí, aceptar y firmar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(`/mis-pagos-tecnico/aceptar/${id}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(r => r.json())
            .then(res => {
                if (res.status === 'success') {
                    Swal.fire('¡Firmado!', res.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Atención', res.message, 'warning');
                }
            })
            .catch(() => Swal.fire('Error', 'No se pudo procesar la firma.', 'error'));
        }
    });
}
</script>
@endpush
