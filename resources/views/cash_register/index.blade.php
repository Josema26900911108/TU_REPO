@extends('layouts.app')

@section('title','Caja Registradora')

@push('css-datatable')
<link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" type="text/css">
<style>
    .modal-fuerza { z-index: 1060 !important; }
    .modal-backdrop { z-index: 1040 !important; }
</style>
@endpush

@push('css')

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@endpush

@section('content')

@include('layouts.partials.alert')

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Gestión y Arqueo de Caja</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Caja</li>
    </ol>

    <!-- BARRA SUPERIOR DE ACCIONES EMPRESARIALES -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            @can('crear-caja')
            <a href="{{ route('cash.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-1"></i> Nueva Caja Física
            </a>
            @endcan
        </div>
        <div>
            @can('crear-caja')
            <button type="button" class="btn btn-success fw-bold" 
                    data-toggle="modal" data-target="#modalAperturaGeneral" 
                    data-bs-toggle="modal" data-bs-target="#modalAperturaGeneral">
                <i class="fas fa-door-open me-1"></i> Aperturar Turno de Caja
            </button>

            @endcan
        </div>
    </div>
@php
    // Detectar si el usuario actual tiene un turno abierto ('A')
    $turnoActivo = $cashRegister->where('user_id', Auth::id())->where('Estatus', 'A')->first();
@endphp

@if($turnoActivo)
<!-- PANEL DE OPERACIONES DEL TURNO ACTIVO -->
<div class="card border-success shadow-sm mb-4">
    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
        <span>
            <i class="fas fa-bolt me-2"></i>
            <strong>Operaciones de Caja Activa:</strong> {{ $turnoActivo->nombre_caja ?? 'Caja #' . $turnoActivo->fkCaja }} (Turno #{{ $turnoActivo->idArqueoCaja }})
        </span>
        <span class="badge bg-light text-success fs-6">
            Saldo Inicial: Q. {{ number_format($turnoActivo->CEI, 2) }}
        </span>
    </div>
    <div class="card-body bg-light">
        <div class="row g-2 text-center">
            
<!-- 1. COBRAR VENTA (Pasa el fkCaja de cash_registers) -->
@can('crear-venta')
<div class="col-6 col-md-2">
    <a href="{{ route('arqueocaja.ventas', ['ventas' => $turnoActivo->fkCaja]) }}" class="btn btn-primary w-100 py-3 shadow-sm">
        <i class="fas fa-shopping-cart fa-lg d-block mb-1"></i>
        <small class="fw-bold">Cobrar Venta</small>
    </a>
</div>
@endcan

<!-- 2. PAGAR COMPRA (Envía directo a /compras) -->
@can('crear-compra')
<div class="col-6 col-md-2">
    <a href="{{ route('compras.index') }}" class="btn btn-warning text-dark w-100 py-3 shadow-sm">
        <i class="fas fa-truck-loading fa-lg d-block mb-1"></i>
        <small class="fw-bold">Pagar Compra</small>
    </a>
</div>
@endcan



            <!-- 3. GASTO MENOR / SALIDA (OG) -->
            <div class="col-6 col-md-2">
                <button type="button" class="btn btn-danger w-100 py-3 shadow-sm" 
                        data-toggle="modal" data-target="#modalGastoMenor" 
                        data-bs-toggle="modal" data-bs-target="#modalGastoMenor">
                    <i class="fas fa-receipt fa-lg d-block mb-1"></i>
                    <small class="fw-bold">Gasto / Salida (OG)</small>
                </button>
            </div>

            <!-- 4. DOTACIÓN / INGRESO EXTRA -->
            <div class="col-6 col-md-2">
                <button type="button" class="btn btn-info text-white w-100 py-3 shadow-sm" 
                        data-toggle="modal" data-target="#modalDotacionCaja" 
                        data-bs-toggle="modal" data-bs-target="#modalDotacionCaja">
                    <i class="fas fa-hand-holding-usd fa-lg d-block mb-1"></i>
                    <small class="fw-bold">Dotar Efectivo</small>
                </button>
            </div>

            <!-- 5. TRASLADO / SANGRÍA A BÓVEDA -->
            <div class="col-6 col-md-2">
                <button type="button" class="btn btn-outline-primary bg-white w-100 py-3 shadow-sm" 
                        data-toggle="modal" data-target="#trasladoModal-{{ $turnoActivo->idArqueoCaja }}" 
                        data-bs-toggle="modal" data-bs-target="#trasladoModal-{{ $turnoActivo->idArqueoCaja }}">
                    <i class="fas fa-exchange-alt fa-lg d-block mb-1"></i>
                    <small class="fw-bold">Traslado / Bóveda</small>
                </button>
            </div>

            <!-- 6. CERRAR CAJA -->
            <div class="col-6 col-md-2">
                <button type="button" class="btn btn-dark w-100 py-3 shadow-sm abrirModal" 
                        data-id="{{ $turnoActivo->idArqueoCaja }}" 
                        data-toggle="modal" data-target="#aperturarModal-{{ $turnoActivo->idArqueoCaja }}" 
                        data-bs-toggle="modal" data-bs-target="#aperturarModal-{{ $turnoActivo->idArqueoCaja }}">
                    <i class="fas fa-lock fa-lg d-block mb-1"></i>
                    <small class="fw-bold">Cerrar Turno</small>
                </button>
            </div>

        </div>
    </div>
</div>
@endif

    <!-- TARJETAS DE CAJAS FÍSICAS (PARA EDITAR O VER ESTADO) -->
    <div class="row mb-4">
        @foreach($cajas as $caja)
        <div class="col-md-4 mb-2">
            <div class="card border-start border-4 border-primary shadow-sm h-100">
                <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0 fw-bold text-primary">{{ $caja->Nombre }}</h6>
                        <small class="text-muted">
                            <i class="fas fa-store me-1"></i>{{ $caja->tienda->Nombre ?? 'General' }}
                        </small>
                    </div>
                    <div>
                        @can('editar-caja')
                        <a href="{{ route('cash.edit', $caja->id) }}" class="btn btn-sm btn-outline-secondary" title="Modificar Caja">
                            <i class="fas fa-edit"></i>
                        </a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <!-- MODAL 1: APERTURA DE TURNO (ENLAZA CAJA FÍSICA + FOLIO CONTABLE) -->
    <div class="modal fade modal-fuerza" id="modalAperturaGeneral" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-cash-register me-2"></i>Aperturar Turno de Caja</h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
<form id="formAperturaCaja">
    @csrf
    <div class="modal-body bg-light">
        <div class="mb-3">
            <label class="form-label fw-bold">Seleccionar Caja Física *</label>
            <select name="fkCaja" id="selectCajaApertura" class="form-control" required>
                <option value="" data-saldo="0.00">-- Seleccione una caja --</option>
                @foreach($cajas as $caja)
                    <option value="{{ $caja->id }}" data-saldo="{{ number_format($caja->closing_amount ?? 0, 2, '.', '') }}">
                        {{ $caja->Nombre }} ({{ $caja->tienda->Nombre ?? '' }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mb-2">
            <label class="form-label fw-bold text-primary">Saldo Contable Remanente en Caja (CEI - Q.):</label>
            <input type="text" id="saldoRemanenteDisplay" class="form-control form-control-lg text-center fw-bold bg-white text-primary" value="0.00" readonly>
            <small class="text-muted">Monto dejado tras el último cierre y depósitos/traslados. No duplica asientos contables.</small>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-success fw-bold">🔓 Aperturar Turno</button>
    </div>
</form>

            </div>
        </div>
    </div>
    <!-- TABLA PRINCIPAL: HISTORIAL DE ARQUEOS Y TURNOS -->
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">
            <i class="fas fa-table me-1 text-primary"></i> Historial de Turnos y Arqueos
        </div>
        <div class="card-body">
            <table id="datatablesSimple" class="table table-striped table-hover fs-6">
                <thead>
                    <tr>
                        <th># Turno</th>
                        <th>Caja / Tienda</th>
                        <th>Estado</th>
                        <th>Saldo Inicial (CEI)</th>
                        <th>Ventas Efectivo (VD)</th>
                        <th>Otros Medios (VO)</th>
                        <th>Gastos/Salidas (OG)</th>
                        <th>Efectivo Cierre (CEF)</th>
                        <th>Diferencia (D)</th>
                        <th>Fecha Apertura</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cashRegister as $item)
                    @php 
                        $idArqueo = $item->idArqueoCaja; 
                        $estatusActual = $item->Estatus;
                        $valD = $item->D ?? 0;
                    @endphp
                    <tr>
                        <td><strong>#{{ $idArqueo }}</strong></td>
                        <td>
                            <span class="fw-bold text-primary">{{ $item->nombre_caja ?? 'Caja #' . $item->fkCaja }}</span><br>
                            <small class="text-muted">{{ $item->nombre_tienda ?? 'General' }}</small>
                        </td>
                        <td>
                            @if($estatusActual == 'A')
                                <span class="badge bg-success">Abierto</span>
                            @elseif($estatusActual == 'C')
                                <span class="badge bg-warning text-dark">Cerrado</span>
                            @elseif($estatusActual == 'D')
                                <span class="badge bg-info text-dark">Depositado</span>
                            @else
                                <span class="badge bg-secondary">{{ $estatusActual }}</span>
                            @endif
                        </td>
                        <td>Q. {{ number_format($item->CEI ?? 0, 2) }}</td>
                        <td>Q. {{ number_format($item->VD ?? 0, 2) }}</td>
                        <td>Q. {{ number_format($item->VO ?? 0, 2) }}</td>
                        <td>Q. {{ number_format($item->OG ?? 0, 2) }}</td>
                        <td><strong>Q. {{ number_format($item->CEF ?? 0, 2) }}</strong></td>
                        <td>
                            <span class="badge {{ $valD == 0 ? 'bg-secondary' : ($valD > 0 ? 'bg-success' : 'bg-danger') }}">
                                Q. {{ number_format($valD, 2) }}
                            </span>
                        </td>
                        <td><small>{{ $item->created_at }}</small></td>
                        <td>
                            <div class="d-flex justify-content-around align-items-center gap-1">
                                <!-- BOTÓN 1: VER ARQUEO / CERRAR CAJA -->
                                @if ($estatusActual == "A")
                                    <button title="Cerrar Turno y Cuadrar" data-toggle="modal" data-id="{{ $idArqueo }}" data-target="#aperturarModal-{{ $idArqueo }}" class="btn btn-sm btn-success abrirModal">
                                        <i class="fas fa-cash-register"></i>
                                    </button>
                                    <!-- BOTÓN 2: TRASLADO ENTRE CAJAS / BÓVEDA -->
                                    <button title="Trasladar Efectivo a Otra Caja" data-toggle="modal" data-target="#trasladoModal-{{ $idArqueo }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-exchange-alt"></i>
                                    </button>
                                @else
                                    <button title="Ver Detalle Histórico" data-toggle="modal" data-id="{{ $idArqueo }}" data-target="#aperturarModal-{{ $idArqueo }}" class="btn btn-sm btn-outline-secondary abrirModal">
                                        <i class="fas fa-search"></i>
                                    </button>
                                @endif

                                <!-- BOTÓN 3: DEPÓSITO A BANCO (Solo cuando el turno ya está cerrado 'C') -->
                                @if ($estatusActual == "C")
                                    <button title="Depositar Cierre a Banco" data-toggle="modal" data-target="#bancoModal-{{ $idArqueo }}" class="btn btn-sm btn-info text-white">
                                        <i class="fas fa-university"></i>
                                    </button>
                                @elseif ($estatusActual == "D")
                                    <button title="Liquidado en Banco" class="btn btn-sm btn-light text-success" disabled>
                                        <i class="fas fa-check-double"></i>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    <!-- MODAL A: ARQUEO Y CIERRE DE TURNO -->
                    <div class="modal fade modal-fuerza" id="aperturarModal-{{ $idArqueo }}" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title">📊 Arqueo Contable - Turno #{{ $idArqueo }} ({{ $item->nombre_caja ?? '' }})</h5>
                                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                </div>
                                <div class="modal-body bg-light">
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Saldo Inicial (CEI):</label>
                                            <input type="text" id="CEIC-{{ $idArqueo }}" class="form-control bg-white fw-bold" readonly value="{{ number_format($item->CEI ?? 0, 2) }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Ventas Efectivo (VD):</label>
                                            <input type="text" id="VDC-{{ $idArqueo }}" class="form-control bg-white" readonly value="{{ number_format($item->VD ?? 0, 2) }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Otros Medios (VO):</label>
                                            <input type="text" id="VOC-{{ $idArqueo }}" class="form-control bg-white" readonly value="{{ number_format($item->VO ?? 0, 2) }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Descuentos / Dif. (D):</label>
                                            <input type="text" id="DC-{{ $idArqueo }}" class="form-control bg-white" readonly value="{{ number_format($item->D ?? 0, 2) }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Ventas Crédito (CC):</label>
                                            <input type="text" id="CCC-{{ $idArqueo }}" class="form-control bg-white" readonly value="{{ number_format($item->CC ?? 0, 2) }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label fw-bold">Gastos / Salidas (OG):</label>
                                            <input type="text" id="OGC-{{ $idArqueo }}" class="form-control bg-white" readonly value="{{ number_format($item->OG ?? 0, 2) }}">
                                        </div>

                                        <div class="col-12 mt-3 pt-2 border-top">
                                            <div class="bg-white p-3 border border-2 border-success rounded">
                                                @if($estatusActual == 'A')
                                                    <div class="row g-2">
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold text-success">💰 Efectivo Físico (CEF) *</label>
                                                            <input type="number" step="0.01" id="CEFC-{{ $idArqueo }}" class="form-control form-control-lg border-success fw-bold text-center" placeholder="0.00" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">Cheques (ChCo)</label>
                                                            <input type="number" step="0.01" id="ChCo-{{ $idArqueo }}" class="form-control form-control-lg text-center" value="0.00">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label fw-bold">Vales (vales)</label>
                                                            <input type="number" step="0.01" id="vales-{{ $idArqueo }}" class="form-control form-control-lg text-center" value="0.00">
                                                        </div>
                                                        <div class="col-12 mt-2">
                                                            <label class="form-label fw-bold">Comprobante Contable (Si existe sobrante o faltante):</label>
                                                            <select id="comprobanteCierre-{{ $idArqueo }}" class="form-control">
                                                                <option value="">-- Sin ajuste contable --</option>
                                                                @foreach($comprobantes as $comp)
                                                                    <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                    </div>
                                                @else
                                                    <div class="row text-center">
                                                        <div class="col-md-4">
                                                            <small class="text-muted d-block">Efectivo Cierre (CEF)</small>
                                                            <strong>Q. {{ number_format($item->CEF ?? 0, 2) }}</strong>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <small class="text-muted d-block">Cheques (ChCo)</small>
                                                            <strong>Q. {{ number_format($item->ChCo ?? 0, 2) }}</strong>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <small class="text-muted d-block">Vales</small>
                                                            <strong>Q. {{ number_format($item->vales ?? 0, 2) }}</strong>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer bg-white">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                                    @if($estatusActual == 'A')
                                        <button type="button" class="btn btn-success fw-bold btn-guardar-cierre" data-id="{{ $idArqueo }}">🔒 Procesar Cuadre y Cerrar</button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- MODAL B: TRASLADO ENTRE CAJAS / SANGRÍA A BÓVEDA -->
                    <div class="modal fade modal-fuerza" id="trasladoModal-{{ $idArqueo }}" tabindex="-1" role="dialog" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title"><i class="fas fa-exchange-alt me-2"></i>Traslado desde Turno #{{ $idArqueo }}</h5>
                                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                </div>
                                <form class="form-traslado-caja" data-id="{{ $idArqueo }}">
                                    @csrf
                                    <input type="hidden" name="idArqueoOrigen" value="{{ $idArqueo }}">
                                    <div class="modal-body bg-light">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Caja Destino / Bóveda *</label>
                                            <select name="fkCajaDestino" class="form-control" required>
                                                <option value="">-- Seleccione caja destino --</option>
                                                @foreach($cajas as $cDestino)
                                                    @if($cDestino->id != $item->fkCaja)
                                                        <option value="{{ $cDestino->id }}">{{ $cDestino->Nombre }}</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Monto a Trasladar (Q.) *</label>
                                            <input type="number" step="0.01" name="monto" class="form-control form-control-lg" placeholder="0.00" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Comprobante Contable *</label>
                                            <select name="comprobante_id" class="form-control" required>
                                                @foreach($comprobantes as $comp)
                                                    <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label fw-bold">Observación</label>
                                            <input type="text" name="observacion" class="form-control" placeholder="Ej. Retiro parcial a bóveda">
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-primary fw-bold">Ejecutar Traslado</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- MODAL C: DEPÓSITO A BANCOS -->
                    <div class="modal fade modal-fuerza" id="bancoModal-{{ $idArqueo }}" tabindex="-1" role="dialog" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <div class="modal-header bg-info text-white">
                                    <h5 class="modal-title"><i class="fas fa-university me-2"></i>Depósito Bancario - Arqueo #{{ $idArqueo }}</h5>
                                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                                </div>
                                <form class="form-deposito-banco" data-id="{{ $idArqueo }}">
                                    @csrf
                                    <input type="hidden" name="idArqueoCaja" value="{{ $idArqueo }}">
                                    <div class="modal-body bg-light">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Cuenta Bancaria (fkBanco) *</label>
                                            @if($bancos->isNotEmpty())
                                                <select name="fkBanco" class="form-control" required>
                                                    <option value="">-- Seleccione cuenta bancaria --</option>
                                                    @foreach($bancos as $banco)
                                                        <option value="{{ $banco->id ?? $banco->idBanco }}">{{ $banco->nombre ?? $banco->Nombre }}</option>
                                                    @endforeach
                                                </select>
                                            @else
                                                <input type="number" name="fkBanco" class="form-control" placeholder="ID de Cuenta Bancaria" required>
                                            @endif
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Número de Boleta / Referencia *</label>
                                            <input type="text" name="numero_boleta" class="form-control" placeholder="Ej. BOL-984512" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Monto a Depositar (Q.) *</label>
                                            <input type="number" step="0.01" name="monto" class="form-control form-control-lg fw-bold" value="{{ $item->CEF ?? 0 }}" required>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label fw-bold">Comprobante Contable *</label>
                                            <select name="comprobante_id" class="form-control" required>
                                                @foreach($comprobantes as $comp)
                                                    <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-info text-white fw-bold">Contabilizar Depósito</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" type="text/javascript"></script>
<script src="{{ asset('js/datatables-simple-demo.js') }}"></script>

<script>
$(document).ready(function() {

    // =========================================================================
    // 1. APERTURA DE TURNO DE CAJA
    // =========================================================================

    $('#selectCajaApertura').on('change', function() {
    let saldo = $(this).find(':selected').data('saldo') || '0.00';
        $('#saldoRemanenteDisplay').val(saldo);
    });


    $('#formAperturaCaja').on('submit', function(e) {
        e.preventDefault();
        let formData = $(this).serialize();

        Swal.fire({
            title: 'Aperturando caja...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        $.ajax({
            url: "{{ route('cash.abrir') }}",
            type: 'POST',
            data: formData,
            success: function(res) {
                Swal.close();
                $('#modalAperturaGeneral').modal('hide');
                Swal.fire('¡Éxito!', res.success, 'success').then(() => location.reload());
            },
            error: function(xhr) {
                Swal.close();
                let msg = xhr.responseJSON?.error || 'Error al aperturar la caja.';
                Swal.fire('Atención', msg, 'error');
            }
        });
    });

    // =========================================================================
    // 2. SINCRONIZACIÓN DE BALANCES AL ABRIR MODAL DE ARQUEO / CIERRE
    // =========================================================================
    $(document).on('click', '.abrirModal', function(e) {
        e.preventDefault();
        var cajaId = $(this).data('id');
        var modalSelector = '#aperturarModal-' + cajaId;

        if (!cajaId) return;

        Swal.fire({
            title: 'Sincronizando balances...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        $.ajax({
            url: "{{ route('detallecomprobante.update-arqueo') }}",
            type: 'POST',
            dataType: 'json',
            data: { _token: '{{ csrf_token() }}', id: cajaId },
            success: function(data) {
                Swal.close();
                let items = Array.isArray(data) ? data : [data];

                $.each(items, function(index, item) {
                    if (!item || !item.MetodoPago) return;
                    let monto = parseFloat(item.Monto || 0).toFixed(2);

                    switch (item.MetodoPago) {
                        case 'VD': $(modalSelector).find('#VDC-' + cajaId).val(monto); break;
                        case 'VO': $(modalSelector).find('#VOC-' + cajaId).val(monto); break;
                        case 'D':  $(modalSelector).find('#DC-' + cajaId).val(monto); break;
                        case 'CC': $(modalSelector).find('#CCC-' + cajaId).val(monto); break;
                        case 'OG': $(modalSelector).find('#OGC-' + cajaId).val(monto); break;
                        case 'CEI': $(modalSelector).find('#CEIC-' + cajaId).val(monto); break;
                    }
                });

                setTimeout(function() {
                    let inputFisico = $(modalSelector).find('#CEFC-' + cajaId);
                    if (inputFisico.length && !inputFisico.prop('readonly')) {
                        inputFisico.focus().select();
                    }
                }, 300);
            },
            error: function() {
                Swal.close();
            }
        });
    });

    // =========================================================================
    // 3. PROCESAR CIERRE DE TURNO (EFECTIVO + CHEQUES + VALES + CONTABILIDAD)
    // =========================================================================
    $(document).on('click', '.btn-guardar-cierre', function(e) {
        e.preventDefault();
        var arqueoId = $(this).data('id');
        var modalSelector = '#aperturarModal-' + arqueoId;

        var efectivoContado = $(modalSelector).find('#CEFC-' + arqueoId).val();
        var chequesContados = $(modalSelector).find('#ChCo-' + arqueoId).val() || 0;
        var valesContados   = $(modalSelector).find('#vales-' + arqueoId).val() || 0;
        var comprobanteId   = $(modalSelector).find('#comprobanteCierre-' + arqueoId).val();

        if (!efectivoContado || efectivoContado === "" || isNaN(efectivoContado)) {
            Swal.fire('Atención', 'Ingrese una cantidad válida de efectivo contado (CEF).', 'warning');
            return;
        }

        Swal.fire({
            title: '¿Cerrar turno de caja?',
            text: "Se congelarán los saldos y se registrará el cuadre contable.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#198754',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Sí, Cerrar Caja',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({ title: 'Procesando cuadre...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

                $.ajax({
                    url: '/cash/cerrar-turno/' + arqueoId,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        efectivo_fisico_contenedor: efectivoContado,
                        cheques_cierre: chequesContados,
                        vales_cierre: valesContados,
                        comprobante_id: comprobanteId
                    },
                    success: function(res) {
                        Swal.close();
                        $(modalSelector).modal('hide');
                        Swal.fire('¡Turno Cerrado!', res.success, 'success').then(() => location.reload());
                    },
                    error: function(xhr) {
                        Swal.close();
                        let msg = xhr.responseJSON?.error || 'No se pudo cerrar el turno.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    });

    // =========================================================================
    // 4. TRASLADO ENTRE CAJAS / ENVÍO A BÓVEDA
    // =========================================================================
    $(document).on('submit', '.form-traslado-caja', function(e) {
        e.preventDefault();
        let form = $(this);
        let id = form.data('id');

        Swal.fire({ title: 'Registrando traslado...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

        $.ajax({
            url: "{{ route('cash.trasladar') }}",
            type: 'POST',
            data: form.serialize(),
            success: function(res) {
                Swal.close();
                $('#trasladoModal-' + id).modal('hide');
                Swal.fire('¡Traslado Exitoso!', res.success, 'success').then(() => location.reload());
            },
            error: function(xhr) {
                Swal.close();
                Swal.fire('Error', xhr.responseJSON?.error || 'No se pudo realizar el traslado.', 'error');
            }
        });
    });

    // =========================================================================
    // 5. DEPÓSITO A BANCOS
    // =========================================================================
    $(document).on('submit', '.form-deposito-banco', function(e) {
        e.preventDefault();
        let form = $(this);
        let id = form.data('id');

        Swal.fire({ title: 'Contabilizando depósito...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

        $.ajax({
            url: "{{ route('cash.banco') }}",
            type: 'POST',
            data: form.serialize(),
            success: function(res) {
                Swal.close();
                $('#bancoModal-' + id).modal('hide');
                Swal.fire('¡Depósito Registrado!', res.success, 'success').then(() => location.reload());
            },
            error: function(xhr) {
                Swal.close();
                Swal.fire('Error', xhr.responseJSON?.error || 'No se pudo registrar el depósito.', 'error');
            }
        });
    });

    // Limpieza segura de backdrops Bootstrap 4
    $(document).on('click', '[data-dismiss="modal"]', function() {
        $('.modal').modal('hide');
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open').css('overflow', 'auto');
    });
});
</script>
@endpush
