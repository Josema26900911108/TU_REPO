@extends('layouts.app')

@section('title', 'Reporte de Depósitos Bancarios')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Reporte de Depósitos Bancarios</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('bancos.index') }}">Bancos</a></li>
        <li class="breadcrumb-item active">Reportes</li>
    </ol>

    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white fw-bold">
            Historial de Depósitos desde Cierres de Caja (Total: Q. {{ number_format($movimientos->sum('monto_enviado'), 2) }})
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-secondary">
                        <tr>
                            <th>Fecha</th>
                            <th>Turno / Caja</th>
                            <th>Banco</th>
                            <th>Cuenta</th>
                            <th>No. Boleta</th>
                            <th>Cajero</th>
                            <th class="text-end">Monto Depositado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movimientos as $mov)
                        <tr>
                            <td><small>{{ $mov->fecha_deposito }}</small></td>
                            <td>#{{ $mov->idArqueoCaja }} - {{ $mov->caja_nombre }}</td>
                            <td class="fw-bold text-primary">{{ $mov->banco_nombre }}</td>
                            <td><code>{{ $mov->numero_cuenta }}</code></td>
                            <td><span class="badge bg-info text-dark">{{ $mov->numero_documento_cierre }}</span></td>
                            <td>{{ $mov->cajero }}</td>
                            <td class="text-end fw-bold text-success">Q. {{ number_format($mov->monto_enviado, 2) }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">Aún no hay depósitos bancarios registrados desde cierres de caja.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
