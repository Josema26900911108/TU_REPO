@extends('layouts.app')

@section('title', 'Estados Financieros')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0"><i class="fas fa-chart-line text-primary me-2"></i>Estados Financieros</h3>
            <small class="text-muted">Estado de Resultados y Balance General generados en tiempo real</small>
        </div>
        <button onclick="window.print()" class="btn btn-outline-dark btn-sm">
            <i class="fas fa-print me-1"></i> Imprimir Reporte
        </button>
    </div>

    <!-- Filtro de Fechas -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body bg-light py-3">
            <form method="GET" action="{{ route('contabilidad.estados') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Inicio Período (Resultados)</label>
                    <input type="date" name="fecha_inicio" value="{{ $fechaInicio }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Fecha de Corte (Balance y Resultados)</label>
                    <input type="date" name="fecha_fin" value="{{ $fechaFin }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="fas fa-sync-alt me-1"></i>Actualizar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4">
        <!-- 1. ESTADO DE RESULTADOS -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-dark text-white fw-bold">
                    ESTADO DE RESULTADOS ({{ \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }})
                </div>
                <div class="card-body">
                    <h6 class="fw-bold text-success border-bottom pb-1">INGRESOS DE OPERACIÓN (04)</h6>
                    <table class="table table-sm table-borderless mb-3">
                        @forelse($ingresos as $ing)
                            <tr>
                                <td class="small text-muted" style="width: 22%;">{{ $ing['codigo'] }}</td>
                                <td class="small">{{ $ing['nombre'] }}</td>
                                <td class="small text-end fw-semibold">Q {{ number_format($ing['saldo'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="small text-muted">Sin movimientos de ingresos en el período.</td></tr>
                        @endforelse
                        <tr class="border-top fw-bold">
                            <td colspan="2">Total Ingresos</td>
                            <td class="text-end text-success">Q {{ number_format($totalIngresos, 2) }}</td>
                        </tr>
                    </table>

                    <h6 class="fw-bold text-danger border-bottom pb-1">COSTOS Y GASTOS (05)</h6>
                    <table class="table table-sm table-borderless mb-3">
                        @forelse($gastos as $gas)
                            <tr>
                                <td class="small text-muted" style="width: 22%;">{{ $gas['codigo'] }}</td>
                                <td class="small">{{ $gas['nombre'] }}</td>
                                <td class="small text-end fw-semibold">Q {{ number_format($gas['saldo'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="small text-muted">Sin movimientos de gastos en el período.</td></tr>
                        @endforelse
                        <tr class="border-top fw-bold">
                            <td colspan="2">Total Costos y Gastos</td>
                            <td class="text-end text-danger">Q {{ number_format($totalGastos, 2) }}</td>
                        </tr>
                    </table>

                    <div class="p-3 rounded {{ $utilidadPeriodo >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} d-flex justify-content-between align-items-center fw-bold">
                        <span>{{ $utilidadPeriodo >= 0 ? 'UTILIDAD NETA DEL PERÍODO' : 'PÉRDIDA NETA DEL PERÍODO' }}</span>
                        <span class="fs-5">Q {{ number_format($utilidadPeriodo, 2) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. BALANCE GENERAL -->
        <div class="col-lg-6">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-header bg-primary text-white fw-bold d-flex justify-content-between">
                    <span>BALANCE GENERAL (Al {{ \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') }})</span>
                    @if(abs($totalActivo - $totalPasivoYCapital) < 0.01)
                        <span class="badge bg-light text-primary">Cuadrado ✓</span>
                    @else
                        <span class="badge bg-warning text-dark">Dif: Q {{ number_format($totalActivo - $totalPasivoYCapital, 2) }}</span>
                    @endif
                </div>
                <div class="card-body">
                    <h6 class="fw-bold text-primary border-bottom pb-1">ACTIVO (01)</h6>
                    <table class="table table-sm table-borderless mb-3">
                        @forelse($activos as $act)
                            <tr>
                                <td class="small text-muted" style="width: 22%;">{{ $act['codigo'] }}</td>
                                <td class="small">{{ $act['nombre'] }}</td>
                                <td class="small text-end fw-semibold">Q {{ number_format($act['saldo'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="small text-muted">Sin saldos de activo.</td></tr>
                        @endforelse
                        <tr class="border-top fw-bold bg-light">
                            <td colspan="2">TOTAL ACTIVO</td>
                            <td class="text-end text-primary">Q {{ number_format($totalActivo, 2) }}</td>
                        </tr>
                    </table>

                    <h6 class="fw-bold text-dark border-bottom pb-1">PASIVO (02)</h6>
                    <table class="table table-sm table-borderless mb-3">
                        @forelse($pasivos as $pas)
                            <tr>
                                <td class="small text-muted" style="width: 22%;">{{ $pas['codigo'] }}</td>
                                <td class="small">{{ $pas['nombre'] }}</td>
                                <td class="small text-end fw-semibold">Q {{ number_format($pas['saldo'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="small text-muted">Sin saldos de pasivo.</td></tr>
                        @endforelse
                        <tr class="border-top fw-bold">
                            <td colspan="2">Total Pasivo</td>
                            <td class="text-end">Q {{ number_format($totalPasivo, 2) }}</td>
                        </tr>
                    </table>

                    <h6 class="fw-bold text-dark border-bottom pb-1">CAPITAL Y RESULTADOS (03)</h6>
                    <table class="table table-sm table-borderless mb-3">
                        @foreach($capital as $cap)
                            <tr>
                                <td class="small text-muted" style="width: 22%;">{{ $cap['codigo'] }}</td>
                                <td class="small">{{ $cap['nombre'] }}</td>
                                <td class="small text-end fw-semibold">Q {{ number_format($cap['saldo'], 2) }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="small text-muted">03.02</td>
                            <td class="small fst-italic">Resultado Acumulado del Ejercicio</td>
                            <td class="small text-end fw-semibold">Q {{ number_format($resultadoAcumuladoBalance, 2) }}</td>
                        </tr>
                        <tr class="border-top fw-bold bg-light">
                            <td colspan="2">TOTAL PASIVO + CAPITAL</td>
                            <td class="text-end text-primary">Q {{ number_format($totalPasivoYCapital, 2) }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
