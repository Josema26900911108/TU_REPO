@extends('layouts.app')

@section('title', 'Detalle de Planilla')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Planilla {{ $planilla->codigo_planilla }} ({{ $planilla->tipo_planilla }})</h1>

    @include('layouts.partials.alert')

    <div class="card mb-4">
        <div class="card-header bg-primary text-white d-flex justify-content-between">
            <span>Período: {{ $planilla->fecha_inicio }} al {{ $planilla->fecha_fin }}</span>
            <span>Estatus: {{ $planilla->estatus === 'C' ? 'CONTABILIZADA (Folio #' . $planilla->fkFolio . ')' : 'BORRADOR' }}</span>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Empleado</th>
                        <th>Días</th>
                        <th>Ordinario</th>
                        <th>H. Extras</th>
                        <th>Vacaciones</th>
                        <th>Bono Ley</th>
                        <th>Otros Bonos</th>
                        <th>IGSS (4.83%)</th>
                        <th>ISR</th>
                        <th>Otros Desc.</th>
                        <th>Líquido</th>
                        <th>Patronal (12.67%)</th>
                        @if($planilla->estatus !== 'C')<th>Ajustar</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($detalles as $d)
                    <tr>
                        <td class="fw-bold">{{ $d->empleado }}</td>
                        <td>{{ $d->dias_trabajados }}</td>
                        <td>Q. {{ number_format($d->salario_ordinario, 2) }}</td>
                        <td>Q. {{ number_format($d->monto_horas_extras, 2) }}</td>
                        <td>Q. {{ number_format($d->monto_vacaciones, 2) }}</td>
                        <td>Q. {{ number_format($d->bonificacion_ley, 2) }}</td>
                        @if($planilla->estatus !== 'C')
                        <form action="{{ route('planillas.detalle.update', $d->id) }}" method="POST">
                            @csrf
                            <td><input type="number" step="0.01" name="otros_bonos" class="form-control form-control-sm" value="{{ $d->otros_bonos }}"></td>
                            <td class="text-danger">Q. {{ number_format($d->descuento_igss, 2) }}</td>
                            <td>Q. {{ number_format($d->descuento_isr, 2) }}</td>
                            <td><input type="number" step="0.01" name="otros_descuentos" class="form-control form-control-sm" value="{{ $d->otros_descuentos }}"></td>
                            <td class="fw-bold text-success">Q. {{ number_format($d->liquido_recibir, 2) }}</td>
                            <td>Q. {{ number_format($d->igss_patronal + $d->irtra_patronal + $d->intecap_patronal, 2) }}</td>
                            <td>@can('editar-planilla')
                                <button type="submit" class="btn btn-sm btn-warning">Recalcular</button>
                                @endcan
                            </td>
                        </form>
                        @else
                            <td>Q. {{ number_format($d->otros_bonos, 2) }}</td>
                            <td class="text-danger">Q. {{ number_format($d->descuento_igss, 2) }}</td>
                            <td>Q. {{ number_format($d->descuento_isr, 2) }}</td>
                            <td>Q. {{ number_format($d->otros_descuentos, 2) }}</td>
                            <td class="fw-bold text-success">Q. {{ number_format($d->liquido_recibir, 2) }}</td>
                            <td>Q. {{ number_format($d->igss_patronal + $d->irtra_patronal + $d->intecap_patronal, 2) }}</td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if($planilla->estatus !== 'C')
     @can('contabilizar-planilla')
    <div class="card border-success">
        <div class="card-header bg-success text-white">Contabilizar Pago de Planilla (Asiento Contable)</div>
        <form action="{{ route('planillas.contabilizar', $planilla->id) }}" method="POST" class="card-body">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Comprobante Contable:</label>
                    <select name="comprobante_id" class="form-select" required>
                        @foreach($comprobantes as $c)<option value="{{ $c->id }}">{{ $c->tipo_comprobante }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <button type="button" id="btnAgregarLineaPlanilla" class="btn btn-outline-primary">+ Agregar Partida</button>
                </div>
            </div>

            <table class="table table-bordered" id="tablaAsientoPlanilla">
                <thead><tr><th>Cuenta Contable</th><th>Naturaleza</th><th>Monto (Q)</th><th>Tipo Arqueo</th><th></th></tr></thead>
                <tbody></tbody>
            </table>

            <button type="submit" class="btn btn-success">Contabilizar y Cerrar Planilla</button>
        </form>
    </div>
      @endcan
    @endif
</div>
@endsection

@push('js')
<script>
document.getElementById('btnAgregarLineaPlanilla')?.addEventListener('click', function () {
    const tbody = document.querySelector('#tablaAsientoPlanilla tbody');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>
            <select name="arrayidcuenta[]" class="form-select" required>
                @foreach($cuentasContables as $cta)
                    <option value="{{ $cta->id }}">{{ $cta->formula }} - {{ $cta->nombre }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <select name="arraytipomovimiento[]" class="form-select">
                <option value="D">Debe (D)</option>
                <option value="H">Haber (H)</option>
            </select>
        </td>
        <td><input type="number" step="0.01" name="arraymonto[]" class="form-control" required></td>
        <td>
            <select name="arraytipo_arqueo[]" class="form-select">
                <option value="NO_APLICA">No aplica (Bancos / Gastos)</option>
                <option value="OG">OG - Pago desde Caja Activa</option>
            </select>
        </td>
        <td><button type="button" class="btn btn-sm btn-danger" onclick="this.closest('tr').remove()">X</button></td>
    `;
    tbody.appendChild(tr);
});
</script>
@endpush
