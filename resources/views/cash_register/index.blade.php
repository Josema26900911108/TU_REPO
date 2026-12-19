@extends('layouts.app')

@section('title','Caja Registradora')

@push('css-datatable')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<style>
    .modal-fuerza { z-index: 1060 !important; }
    .modal-backdrop { z-index: 1040 !important; }
</style>
@endpush

@push('css')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
@endpush

@push('css-datatable')

<style>
    .modal-fuerza { z-index: 1060 !important; }
    .modal-backdrop { z-index: 1040 !important; }
    
    /* Evita que simple-datatables aplaste los botones de Acciones o cambie estilos de encabezados */
    .datatable-sorter {
        background: transparent !important;
        border: none !important;
        font-weight: bold !important;
        color: inherit !important;
        padding: 0 !important;
        width: 100%;
        text-align: left;
    }
    #datatablesSimple td:last-child .btn {
        min-width: 32px;
        padding: 0.25rem 0.5rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
</style>
@endpush


@section('content')

@include('layouts.partials.alert')

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Gestión y Arqueo de Caja</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Caja</li>
    </ol>

    <!-- BARRA SUPERIOR DE ACCIONES -->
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
            <button type="button" class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#modalAperturaGeneral">
                <i class="fas fa-door-open me-1"></i> Aperturar Turno de Caja
            </button>
            @endcan
        </div>
    </div>

    @php
        $turnoActivo = $cashRegister->where('user_id', Auth::id())->where('Estatus', 'A')->first();
    @endphp

    @if($turnoActivo)

<!-- MODAL: GASTO MENOR / SALIDA DE CAJA (OG) -->
<div class="modal fade modal-fuerza" id="modalGastoMenor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="fas fa-receipt me-2"></i>Registrar Gasto / Salida de Caja (OG)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formGastoMenor" class="form-operacion-caja" data-prefijo="gasto" data-url="{{ route('cash.gasto') }}">
                @csrf
                <input type="hidden" name="idArqueoCaja" value="{{ $turnoActivo->idArqueoCaja }}">
                <div class="modal-body bg-light">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Monto del Gasto (Q.) *</label>
                            <input type="number" step="0.01" min="0.01" name="monto" id="montoOp-gasto" data-prefijo="gasto" class="form-control form-control-lg fw-bold text-danger input-monto-op" placeholder="0.00" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Motivo / Concepto del Gasto *</label>
                            <input type="text" name="descripcion" class="form-control form-control-lg" maxlength="200" placeholder="Ej. Compra de agua pura, mensajería, viáticos" required>
                        </div>
                    </div>

                    <!-- BLOQUE CONTABLE A / M / F -->
                    <div class="p-3 bg-white border rounded">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0">📑 Asiento Contable (Partida Doble)</h6>
                            <div>
                                <label class="me-2 small"><input type="radio" name="TipoFolio" value="A" checked class="radio-op-folio" data-prefijo="gasto"> Automático (A)</label>
                                <label class="me-2 small"><input type="radio" name="TipoFolio" value="M" class="radio-op-folio" data-prefijo="gasto"> Manual (M)</label>
                                <label class="small"><input type="radio" name="TipoFolio" value="F" class="radio-op-folio" data-prefijo="gasto"> Folio Libre (F)</label>
                            </div>
                        </div>

                        <div id="boxCompOp-gasto" class="mb-2">
                            <select name="comprobante_id" id="compOp-gasto" data-prefijo="gasto" class="form-select select-comp-op">
                                <option value="">-- Seleccione Comprobante Contable (Tienda) --</option>
                                @foreach(($comprobantesGasto ?? []) as $comp)
                                    <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="boxLibreOp-gasto" class="mb-2"></div>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-danger">
                                    <tr>
                                        <th>Cuenta Contable</th>
                                        <th style="width:130px;">Monto</th>
                                        <th style="width:85px;">Lado</th>
                                        <th style="width:145px;">Arqueo</th>
                                        <th style="width:40px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyOp-gasto"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger fw-bold">Registrar Salida (OG)</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: DOTAR EFECTIVO / INGRESO EXTRA A CAJA -->
<div class="modal fade modal-fuerza" id="modalDotacionCaja" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="fas fa-hand-holding-usd me-2"></i>Dotar Efectivo a Caja (Turno #{{ $turnoActivo->idArqueoCaja }})</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formDotacionCaja" class="form-operacion-caja" data-prefijo="dotar" data-url="{{ route('cash.dotar') }}">
                @csrf
                <input type="hidden" name="idArqueoCaja" value="{{ $turnoActivo->idArqueoCaja }}">
                <div class="modal-body bg-light">
                    <div class="row g-2 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Monto a Dotar (Q.) *</label>
                            <input type="number" step="0.01" min="0.01" name="monto" id="montoOp-dotar" data-prefijo="dotar" class="form-control form-control-lg fw-bold text-primary input-monto-op" placeholder="0.00" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Origen / Descripción de la Dotación *</label>
                            <input type="text" name="descripcion" class="form-control form-control-lg" maxlength="200" placeholder="Ej. Dotación de sencillo desde bóveda" required>
                        </div>
                    </div>

                    <!-- BLOQUE CONTABLE A / M / F -->
                    <div class="p-3 bg-white border rounded">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0">📑 Asiento Contable (Partida Doble)</h6>
                            <div>
                                <label class="me-2 small"><input type="radio" name="TipoFolio" value="A" checked class="radio-op-folio" data-prefijo="dotar"> Automático (A)</label>
                                <label class="me-2 small"><input type="radio" name="TipoFolio" value="M" class="radio-op-folio" data-prefijo="dotar"> Manual (M)</label>
                                <label class="small"><input type="radio" name="TipoFolio" value="F" class="radio-op-folio" data-prefijo="dotar"> Folio Libre (F)</label>
                            </div>
                        </div>

                        <div id="boxCompOp-dotar" class="mb-2">
                            <select name="comprobante_id" id="compOp-dotar" data-prefijo="dotar" class="form-select select-comp-op">
                                <option value="">-- Seleccione Comprobante Contable (Tienda) --</option>
                                @foreach(($comprobantesDotacion ?? []) as $comp)
                                    <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="boxLibreOp-dotar" class="mb-2"></div>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-info">
                                    <tr>
                                        <th>Cuenta Contable</th>
                                        <th style="width:130px;">Monto</th>
                                        <th style="width:85px;">Lado</th>
                                        <th style="width:145px;">Arqueo</th>
                                        <th style="width:40px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyOp-dotar"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info text-white fw-bold">Registrar Dotación</button>
                </div>
            </form>
        </div>
    </div>
</div>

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
                @can('crear-venta')
                <div class="col-6 col-md-2">
                    <a href="{{ route('arqueocaja.ventas', ['ventas' => $turnoActivo->fkCaja]) }}" class="btn btn-primary w-100 py-3 shadow-sm">
                        <i class="fas fa-shopping-cart fa-lg d-block mb-1"></i>
                        <small class="fw-bold">Cobrar Venta</small>
                    </a>
                </div>
                @endcan

                @can('crear-compra')
                <div class="col-6 col-md-2">
                    <a href="{{ route('compras.index') }}" class="btn btn-warning text-dark w-100 py-3 shadow-sm">
                        <i class="fas fa-truck-loading fa-lg d-block mb-1"></i>
                        <small class="fw-bold">Pagar Compra</small>
                    </a>
                </div>
                @endcan

                <div class="col-6 col-md-2">
                    <button type="button" class="btn btn-danger w-100 py-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalGastoMenor">
                        <i class="fas fa-receipt fa-lg d-block mb-1"></i>
                        <small class="fw-bold">Gasto / Salida (OG)</small>
                    </button>
                </div>

                <div class="col-6 col-md-2">
                    <button type="button" class="btn btn-info text-white w-100 py-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalDotacionCaja">
                        <i class="fas fa-hand-holding-usd fa-lg d-block mb-1"></i>
                        <small class="fw-bold">Dotar Efectivo</small>
                    </button>
                </div>

                <div class="col-6 col-md-2">
                    <button type="button" class="btn btn-outline-primary bg-white w-100 py-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#trasladoModal-{{ $turnoActivo->idArqueoCaja }}">
                        <i class="fas fa-exchange-alt fa-lg d-block mb-1"></i>
                        <small class="fw-bold">Traslado / Bóveda</small>
                    </button>
                </div>

                <div class="col-6 col-md-2">
                    <button type="button" class="btn btn-dark w-100 py-3 shadow-sm abrirModal" data-id="{{ $turnoActivo->idArqueoCaja }}" data-bs-toggle="modal" data-bs-target="#aperturarModal-{{ $turnoActivo->idArqueoCaja }}">
                        <i class="fas fa-lock fa-lg d-block mb-1"></i>
                        <small class="fw-bold">Cerrar Turno</small>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- TARJETAS DE CAJAS FÍSICAS -->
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

    <!-- MODAL 1: APERTURA DE TURNO -->
    <div class="modal fade modal-fuerza" id="modalAperturaGeneral" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title"><i class="fas fa-cash-register me-2"></i>Aperturar Turno de Caja</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formAperturaCaja">
                    @csrf
                    <div class="modal-body bg-light">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Seleccionar Caja Física *</label>
                            <select name="fkCaja" id="selectCajaApertura" class="form-select" required>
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
                            <small class="text-muted">Monto dejado tras el último cierre y depósitos/traslados.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success fw-bold">🔓 Aperturar Turno</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- TABLA PRINCIPAL: HISTORIAL DE ARQUEOS Y TURNOS (LIMPIA SIN MODALES DENTRO) -->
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
<td style="white-space: nowrap;">
    <div class="d-flex justify-content-center align-items-center gap-1">
        @if ($estatusActual == "A")
            <button type="button" title="Cerrar Turno y Cuadrar" data-bs-toggle="modal" data-id="{{ $idArqueo }}" data-bs-target="#aperturarModal-{{ $idArqueo }}" class="btn btn-sm btn-success abrirModal">
                <i class="fas fa-cash-register"></i>
            </button>
            <button type="button" title="Trasladar Efectivo a Otra Caja" data-bs-toggle="modal" data-bs-target="#trasladoModal-{{ $idArqueo }}" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-exchange-alt"></i>
            </button>
        @else
            <button type="button" title="Ver Detalle Histórico" data-bs-toggle="modal" data-id="{{ $idArqueo }}" data-bs-target="#aperturarModal-{{ $idArqueo }}" class="btn btn-sm btn-secondary abrirModal">
                <i class="fas fa-eye"></i>
            </button>
        @endif

        @if ($estatusActual == "C")
            <button type="button" title="Depositar Cierre a Banco" data-bs-toggle="modal" data-bs-target="#bancoModal-{{ $idArqueo }}" class="btn btn-sm btn-info text-white">
                <i class="fas fa-university"></i>
            </button>
        @elseif ($estatusActual == "D")
            <button type="button" title="Liquidado en Banco" class="btn btn-sm btn-light text-success" disabled>
                <i class="fas fa-check-double"></i>
            </button>
        @endif
    </div>
</td>

                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODALES FUERA DE LA TABLA (UNA INSTANCIA POR CADA TURNO) -->
    @foreach ($cashRegister as $item)
    @php 
        $idArqueo = $item->idArqueoCaja; 
        $estatusActual = $item->Estatus;
    @endphp

    <!-- MODAL A: ARQUEO Y CIERRE DE TURNO -->
    <div class="modal fade modal-fuerza" id="aperturarModal-{{ $idArqueo }}" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">📊 Arqueo Contable - Turno #{{ $idArqueo }} ({{ $item->nombre_caja ?? '' }})</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body bg-light">
                    <!-- 1. RESUMEN DEL SISTEMA -->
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
                    </div>

                    <!-- 2. CONTEO FÍSICO, AJUSTES Y DESTINO DEL EFECTIVO -->
                    <div class="mt-3 pt-2 border-top">
                        <div class="bg-white p-3 border border-2 border-success rounded">
                            @if($estatusActual == 'A')
                                @php
                                    $esperadoInicial = (($item->CEI ?? 0) + ($item->VD ?? 0)) - ($item->OG ?? 0);
                                @endphp
                                <div class="alert alert-info py-2 d-flex justify-content-between align-items-center mb-3">
                                    <span>Efectivo Esperado en Gaveta (<code>CEI + VD - OG</code>): <strong>Q. <span id="lblEsperado-{{ $idArqueo }}">{{ number_format($esperadoInicial, 2) }}</span></strong></span>
                                    <span>Diferencia actual: <strong id="lblDiferencia-{{ $idArqueo }}">Q. 0.00</strong></span>
                                </div>

                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold text-success">💰 Efectivo Físico (CEF) *</label>
                                        <input type="number" step="0.01" id="CEFC-{{ $idArqueo }}" data-id="{{ $idArqueo }}" class="form-control form-control-lg border-success fw-bold text-center input-cef-cierre" placeholder="0.00" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold">Cheques (ChCo)</label>
                                        <input type="number" step="0.01" id="ChCo-{{ $idArqueo }}" class="form-control form-control-lg text-center" value="{{ number_format($item->ChCo ?? 0, 2, '.', '') }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold">Vales (vales)</label>
                                        <input type="number" step="0.01" id="vales-{{ $idArqueo }}" class="form-control form-control-lg text-center" value="{{ number_format($item->vales ?? 0, 2, '.', '') }}">
                                    </div>
                                </div>

                                <!-- BLOQUE CONDICIONAL 1: PÓLIZA DE AJUSTE POR SOBRANTE O FALTANTE -->
                                <div id="bloqueDiferencia-{{ $idArqueo }}" class="mt-3 p-3 border border-warning rounded bg-light d-none">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold text-danger mb-0">⚠️ Ajuste Contable por Diferencia (<span id="tipoDifTexto-{{ $idArqueo }}"></span>)</h6>
                                        <div>
                                            <label class="me-2 small"><input type="radio" name="TipoFolioDif-{{ $idArqueo }}" value="A" checked class="radio-folio-cierre" data-id="{{ $idArqueo }}" data-grupo="dif"> Automático (A)</label>
                                            <label class="me-2 small"><input type="radio" name="TipoFolioDif-{{ $idArqueo }}" value="M" class="radio-folio-cierre" data-id="{{ $idArqueo }}" data-grupo="dif"> Manual (M)</label>
                                            <label class="small"><input type="radio" name="TipoFolioDif-{{ $idArqueo }}" value="F" class="radio-folio-cierre" data-id="{{ $idArqueo }}" data-grupo="dif"> Folio Libre (F)</label>
                                        </div>
                                    </div>
                                        <div id="selectorCompDif-{{ $idArqueo }}" class="mb-2">
                                            <select id="comprobanteCierre-{{ $idArqueo }}" class="form-select select-comp-cierre" data-id="{{ $idArqueo }}" data-grupo="dif">
                                                <option value="">-- Seleccione Comprobante de Ajuste (Tienda) --</option>
                                                @foreach(($comprobantesAjuste ?? []) as $comp)
                                                    <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    <div id="contenedorLibreDif-{{ $idArqueo }}" class="mb-2"></div>
                                    <small id="msjCuadreDif-{{ $idArqueo }}" class="fw-bold d-block mb-1"></small>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white mb-0">
                                            <thead class="table-secondary">
                                                <tr>
                                                    <th>Cuenta Contable</th>
                                                    <th style="width:130px;">Monto</th>
                                                    <th style="width:90px;">Lado</th>
                                                    <th style="width:110px;">Arqueo</th>
                                                    <th style="width:45px;"></th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbodyDif-{{ $idArqueo }}"></tbody>
                                        </table>
                                    </div>
                                </div>
                                <!-- BLOQUE 2: DESTINO DEL EFECTIVO CONTADO (REMANENTE / BANCO / VALORES) -->
                                <div class="mt-3 p-3 border border-primary rounded bg-light">
                                    <h6 class="fw-bold text-primary mb-2">🏦 Destino del Efectivo Contado (CEF)</h6>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">¿Qué se hará con el efectivo?</label>
                                            <select id="destinoEfectivo-{{ $idArqueo }}" data-id="{{ $idArqueo }}" class="form-select select-destino-efectivo">
                                                <option value="REMANENTE_CAJA" selected>1. Dejar en Caja (Remanente para siguiente apertura)</option>
                                                <option value="DEPOSITO_BANCO">2. Depositar en Cuenta Bancaria</option>
                                                <option value="EMPRESA_VALORES">3. Envío por Empresa de Valores</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 d-none" id="boxMontoEnviado-{{ $idArqueo }}">
                                            <label class="form-label fw-bold">Monto a Depositar / Enviar (Q.) *</label>
                                            <input type="number" step="0.01" id="montoEnviado-{{ $idArqueo }}" data-id="{{ $idArqueo }}" class="form-control fw-bold input-monto-enviado" value="0.00">
                                            <small class="text-muted">Remanente que quedará en caja: <strong>Q. <span id="lblRemanente-{{ $idArqueo }}">0.00</span></strong></small>
                                        </div>
                                    </div>

                                    <!-- Sub-panel para Banco / Empresa de Valores + Documentos + Fotos + Folio Contable -->
                                    <div id="panelEnvioEfectivo-{{ $idArqueo }}" class="mt-3 pt-2 border-top d-none">
                                        <div class="row g-2 mb-2">
                                            <div class="col-md-6 d-none" id="boxBanco-{{ $idArqueo }}">
                                                <label class="form-label fw-bold d-flex justify-content-between">
                                                    <span>Banco Destino *</span>
                                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none btn-nuevo-banco-rapido" data-id="{{ $idArqueo }}">+ Nuevo Banco</button>
                                                </label>
                                                <select id="fkBanco-{{ $idArqueo }}" class="form-select select-banco-cierre">
                                                    <option value="">-- Seleccione Banco --</option>
                                                    @foreach(($bancos ?? []) as $b)
                                                        @if(($b->estado ?? 1) == 1)
                                                            <option value="{{ $b->id }}">{{ $b->nombre }} ({{ $b->numero_cuenta }})</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                            </div>


                                            <div class="col-md-6 d-none" id="boxEmpresaValores-{{ $idArqueo }}">
                                                <label class="form-label fw-bold">Proveedor Servicio de Valores (Personas) *</label>
                                                <select id="fkPersonaValores-{{ $idArqueo }}" class="form-select">
                                                    <option value="">-- Seleccione Empresa de Valores --</option>
                                                    @foreach(($empresasValores ?? []) as $emp)
                                                        <option value="{{ $emp->id }}">{{ !empty($emp->numero_documento) ? $emp->numero_documento.' - ' : '' }}{{ $emp->razon_social }}</option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-6">
                                                <label class="form-label fw-bold">Número de Boleta / Manifiesto / Marchamo *</label>
                                                <input type="text" id="numDocumentoCierre-{{ $idArqueo }}" class="form-control" placeholder="Ej. BOL-987654 o MAN-0012">
                                            </div>
                                        </div>

                                        <!-- Captura de Múltiples Fotografías de Evidencia -->
                                        <div class="p-2 bg-white border rounded mb-3">
                                            <label class="form-label fw-bold d-block">📸 Fotografías de Evidencia (Boleta / Manifiesto / Bolsa) *</label>
                                            <div class="d-flex gap-2 mb-2">
                                                <label class="btn btn-sm btn-outline-primary mb-0" for="inputFotosCierre-{{ $idArqueo }}">
                                                    📁 Adjuntar / Tomar Foto(s)
                                                </label>
                                                <input type="file" id="inputFotosCierre-{{ $idArqueo }}" data-id="{{ $idArqueo }}" class="d-none input-fotos-cierre" accept="image/*" capture="environment" multiple>
                                                <small class="text-muted align-self-center">Puede adjuntar varias fotografías del comprobante.</small>
                                            </div>
                                            <div id="galeriaPreviewCierre-{{ $idArqueo }}" class="d-flex flex-wrap gap-2"></div>
                                        </div>

                                        <!-- Asiento Contable del Depósito o Envío de Valores -->
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <h6 class="fw-bold text-dark mb-0">📑 Póliza Contable del Envío / Depósito</h6>
                                            <div>
                                                <label class="me-2 small"><input type="radio" name="TipoFolioDest-{{ $idArqueo }}" value="A" checked class="radio-folio-cierre" data-id="{{ $idArqueo }}" data-grupo="dest"> Automático (A)</label>
                                                <label class="me-2 small"><input type="radio" name="TipoFolioDest-{{ $idArqueo }}" value="M" class="radio-folio-cierre" data-id="{{ $idArqueo }}" data-grupo="dest"> Manual (M)</label>
                                                <label class="small"><input type="radio" name="TipoFolioDest-{{ $idArqueo }}" value="F" class="radio-folio-cierre" data-id="{{ $idArqueo }}" data-grupo="dest"> Folio Libre (F)</label>
                                            </div>
                                        </div>

                                        <div id="selectorCompDest-{{ $idArqueo }}" class="mb-2">
                                            <select id="comprobanteDestino-{{ $idArqueo }}" class="form-select select-comp-cierre" data-id="{{ $idArqueo }}" data-grupo="dest">
                                                <option value="">-- Seleccione Comprobante (Tienda) --</option>
                                                @foreach(($comprobantesDeposito ?? []) as $comp)
                                                    <option value="{{ $comp->id }}" data-destino="DEPOSITO_BANCO">{{ $comp->tipo_comprobante }}</option>
                                                @endforeach
                                                @foreach(($comprobantesValores ?? []) as $comp)
                                                    <option value="{{ $comp->id }}" data-destino="EMPRESA_VALORES">{{ $comp->tipo_comprobante }}</option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div id="contenedorLibreDest-{{ $idArqueo }}" class="mb-2"></div>
                                        <small id="msjCuadreDest-{{ $idArqueo }}" class="fw-bold d-block mb-1"></small>

                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered bg-white mb-0">
                                                <thead class="table-info">
                                                    <tr>
                                                        <th>Cuenta Contable</th>
                                                        <th style="width:130px;">Monto</th>
                                                        <th style="width:90px;">Lado</th>
                                                        <th style="width:110px;">Arqueo</th>
                                                        <th style="width:45px;"></th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tbodyDest-{{ $idArqueo }}"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            @else
                                <!-- VISTA SOLO LECTURA CUANDO EL TURNO YA ESTÁ CERRADO ('C') -->
                                <div class="row text-center mb-2">
                                    <div class="col-md-3">
                                        <small class="text-muted d-block">Efectivo Cierre (CEF)</small>
                                        <strong>Q. {{ number_format($item->CEF ?? 0, 2) }}</strong>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted d-block">Cheques (ChCo)</small>
                                        <strong>Q. {{ number_format($item->ChCo ?? 0, 2) }}</strong>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted d-block">Vales</small>
                                        <strong>Q. {{ number_format($item->vales ?? 0, 2) }}</strong>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted d-block">Destino Efectivo</small>
                                        <span class="badge bg-primary">{{ $item->destino_efectivo ?? 'REMANENTE_CAJA' }}</span>
                                        @if(($item->monto_enviado ?? 0) > 0)
                                            <small class="d-block fw-bold">Q. {{ number_format($item->monto_enviado, 2) }} | Doc: {{ $item->numero_documento_cierre ?? '' }}</small>
                                        @endif
                                        @if(!empty($item->nombre_empresa_valores))
                                            <small class="d-block text-muted">Valores: {{ $item->nombre_empresa_valores }}</small>
                                        @endif
                                    </div>
                                </div>

                                @php
                                    $fotosTurno = ($evidenciasPorArqueo ?? collect([]))[$idArqueo] ?? collect([]);
                                @endphp
                                @if($fotosTurno->isNotEmpty())
                                    <div class="border-top pt-2 mt-2">
                                        <small class="fw-bold d-block mb-2">📸 Evidencias Fotográficas Adjuntas ({{ $fotosTurno->count() }}):</small>
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach($fotosTurno as $foto)
                                                <a href="{{ $foto->fotografia }}" target="_blank" class="border rounded p-1 bg-light text-center text-decoration-none" style="width:110px;">
                                                    <img src="{{ $foto->fotografia }}" class="img-fluid rounded" style="height:75px; object-fit:cover;">
                                                    <small class="d-block text-truncate text-dark mt-1" style="font-size:10px;">{{ $foto->nombre_archivo }}</small>
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    @if($estatusActual == 'A')
                        <button type="button" class="btn btn-success fw-bold btn-guardar-cierre" data-id="{{ $idArqueo }}">🔒 Procesar Cuadre y Cerrar</button>
                    @endif
                </div>
            </div>
        </div>
    </div>

<!-- MODAL B: TRASLADO ENTRE CAJAS / SANGRÍA A BÓVEDA -->
<div class="modal fade modal-fuerza" id="trasladoModal-{{ $idArqueo }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-exchange-alt me-2"></i>Traslado desde Turno #{{ $idArqueo }}</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form class="form-operacion-caja" data-prefijo="traslado-{{ $idArqueo }}" data-url="{{ route('cash.trasladar') }}">
                @csrf
                <input type="hidden" name="idArqueoOrigen" value="{{ $idArqueo }}">
                <div class="modal-body bg-light">
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Caja Destino / Bóveda *</label>
                            <select name="fkCajaDestino" class="form-select" required>
                                <option value="">-- Seleccione caja destino --</option>
                                @foreach($cajas as $cDestino)
                                    @if($cDestino->id != $item->fkCaja)
                                        <option value="{{ $cDestino->id }}">{{ $cDestino->Nombre }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Monto a Trasladar (Q.) *</label>
                            <input type="number" step="0.01" min="0.01" name="monto" id="montoOp-traslado-{{ $idArqueo }}" data-prefijo="traslado-{{ $idArqueo }}" class="form-control fw-bold input-monto-op" placeholder="0.00" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Observación</label>
                            <input type="text" name="observacion" class="form-control" placeholder="Ej. Retiro parcial a bóveda">
                        </div>
                    </div>

                    <!-- BLOQUE CONTABLE A / M / F -->
                    <div class="p-3 bg-white border rounded">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0">📑 Asiento Contable (Partida Doble)</h6>
                            <div>
                                <label class="me-2 small"><input type="radio" name="TipoFolio" value="A" checked class="radio-op-folio" data-prefijo="traslado-{{ $idArqueo }}"> Automático (A)</label>
                                <label class="me-2 small"><input type="radio" name="TipoFolio" value="M" class="radio-op-folio" data-prefijo="traslado-{{ $idArqueo }}"> Manual (M)</label>
                                <label class="small"><input type="radio" name="TipoFolio" value="F" class="radio-op-folio" data-prefijo="traslado-{{ $idArqueo }}"> Folio Libre (F)</label>
                            </div>
                        </div>

                        <div id="boxCompOp-traslado-{{ $idArqueo }}" class="mb-2">
                            <select name="comprobante_id" id="compOp-traslado-{{ $idArqueo }}" data-prefijo="traslado-{{ $idArqueo }}" class="form-select select-comp-op">
                                <option value="">-- Seleccione Comprobante de Traslado (Tienda) --</option>
                                @foreach(($comprobantesTraslado ?? []) as $comp)
                                    <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="boxLibreOp-traslado-{{ $idArqueo }}" class="mb-2"></div>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-0">
                                <thead class="table-primary">
                                    <tr>
                                        <th>Cuenta Contable</th>
                                        <th style="width:130px;">Monto</th>
                                        <th style="width:85px;">Lado</th>
                                        <th style="width:145px;">Arqueo</th>
                                        <th style="width:40px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyOp-traslado-{{ $idArqueo }}"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
<div class="modal-footer bg-white d-flex justify-content-between align-items-center">
    <small id="alertaFondos-traslado-{{ $idArqueo }}" class="text-danger fw-bold d-none">
        <i class="fas fa-exclamation-triangle me-1"></i> Fondos insuficientes en la cuenta de salida.
    </small>
    <div class="ms-auto">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="submit" class="btn btn-primary fw-bold">Ejecutar Traslado</button>
    </div>
</div>

            </form>
        </div>
    </div>
</div>

    <!-- MODAL C: DEPÓSITO A BANCOS -->
    <div class="modal fade modal-fuerza" id="bancoModal-{{ $idArqueo }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title"><i class="fas fa-university me-2"></i>Depósito Bancario - Arqueo #{{ $idArqueo }}</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form class="form-deposito-banco" data-id="{{ $idArqueo }}">
                    @csrf
                    <input type="hidden" name="idArqueoCaja" value="{{ $idArqueo }}">
                    <div class="modal-body bg-light">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Cuenta Bancaria (fkBanco) *</label>
                            @if(($bancos ?? collect([]))->isNotEmpty())
                                <select name="fkBanco" class="form-select" required>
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
                            <select name="comprobante_id" class="form-select" required>
                                @foreach(($comprobantes ?? []) as $comp)
                                    <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-info text-white fw-bold">Contabilizar Depósito</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection
@push('js')
<script src="{{ asset('js/simple-datatables.js') }}"></script>
<script src="{{ asset('js/datatables-simple-demo.js') }}"></script>

<script>
const cuentasTiendaCierre = @json($cuentasContables ?? []);
const fotosCierreStore = {}; // { [arqueoId]: [ { base64: '...', name: '...' } ] }

function parseMonedaCierre(selector) {
    let raw = $(selector).val() || '0';
    return parseFloat(String(raw).replace(/,/g, '')) || 0;
}

$(document).ready(function() {



    // =========================================================================
    // 1. APERTURA DE TURNO DE CAJA
    // =========================================================================
    $('#selectCajaApertura').on('change', function() {
        let saldo = $(this).find(':selected').data('saldo') || '0.00';
        $('#saldoRemanenteDisplay').val(parseFloat(saldo).toFixed(2));
    });

    $('#modalAperturaGeneral').on('show.bs.modal shown.bs.modal', function() {
        let $select = $('#selectCajaApertura');
        if ($select.find('option').length === 2 && !$select.val()) {
            let primeraCajaVal = $select.find('option').eq(1).val();
            $select.val(primeraCajaVal);
        }
        $select.trigger('change');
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
    // (Bootstrap 5 abre el modal nativamente por data-bs-target sin doble instancia)
    // =========================================================================
    // Creación rápida de Banco desde el Modal de Cierre
$(document).on('click', '.btn-nuevo-banco-rapido', function() {
    let arqueoId = $(this).data('id');
    Swal.fire({
        title: 'Nuevo Banco / Cuenta',
        html: `
            <input id="swal_banco_nombre" class="swal2-input" placeholder="Nombre (Ej. Banrural)">
            <input id="swal_banco_cuenta" class="swal2-input" placeholder="No. de Cuenta">
            <select id="swal_banco_tipo" class="swal2-select">
                <option value="MONETARIA">Monetaria</option>
                <option value="AHORRO">Ahorro</option>
            </select>
        `,
        showCancelButton: true,
        confirmButtonText: 'Guardar Banco',
        cancelButtonText: 'Cancelar',
        preConfirm: () => {
            let nombre = $('#swal_banco_nombre').val().trim();
            let cuenta = $('#swal_banco_cuenta').val().trim();
            if (!nombre || !cuenta) {
                Swal.showValidationMessage('Ingrese nombre y número de cuenta');
                return false;
            }
            return { nombre: nombre, numero_cuenta: cuenta, tipo_cuenta: $('#swal_banco_tipo').val(), moneda: 'GTQ' };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            $.post("{{ route('bancos.store') }}", {
                _token: '{{ csrf_token() }}',
                ...result.value
            }, function(res) {
                if (res.success && res.banco) {
                    let texto = `${res.banco.nombre} (${res.banco.numero_cuenta})`;
                    $('.select-banco-cierre').append(`<option value="${res.banco.id}">${texto}</option>`);
                    $('#fkBanco-' + arqueoId).val(res.banco.id);
                    Swal.fire({ toast: true, position: 'top-end', timer: 2000, showConfirmButton: false, icon: 'success', title: 'Banco agregado' });
                }
            });
        }
    });
});


    $(document).on('click', '.abrirModal', function() {
        var cajaId = $(this).data('id');
        var modalSelector = '#aperturarModal-' + cajaId;

        if (!cajaId) return;

        $.ajax({
            url: "{{ route('arqueocaja.detalle-contable') }}",
            type: 'POST',
            dataType: 'json',
            data: { _token: '{{ csrf_token() }}', id: cajaId },
            success: function(data) {
                let items = Array.isArray(data) ? data : [data];

                $.each(items, function(index, item) {
                    if (!item || !item.MetodoPago) return;
                    let monto = parseFloat(item.Monto) || 0;

                    switch (item.MetodoPago) {
                        case 'CEI':   $('#CEIC-' + cajaId).val(monto.toFixed(2)); break;
                        case 'VD':    $('#VDC-'  + cajaId).val(monto.toFixed(2)); break;
                        case 'VO':    $('#VOC-'  + cajaId).val(monto.toFixed(2)); break;
                        case 'D':     $('#DC-'   + cajaId).val(monto.toFixed(2)); break;
                        case 'CC':    $('#CCC-'  + cajaId).val(monto.toFixed(2)); break;
                        case 'OG':    $('#OGC-'  + cajaId).val(monto.toFixed(2)); break;
                        case 'ChCo':  $('#ChCo-' + cajaId).val(monto.toFixed(2)); break;
                        case 'vales': $('#vales-'+ cajaId).val(monto.toFixed(2)); break;
                    }
                });

                setTimeout(function() {
                    let inputFisico = $(modalSelector).find('#CEFC-' + cajaId);
                    if (inputFisico.length && !inputFisico.prop('readonly')) {
                        inputFisico.focus().select();
                    }
                }, 300);
            }
        });
    });

    // =========================================================================
    // 3. CÁLCULO EN VIVO DE DIFERENCIA, DESTINO DEL EFECTIVO Y FOTOS BASE64
    // =========================================================================
    $(document).on('input change', '.input-cef-cierre', function() {
        let id = $(this).data('id');
        let cei = parseMonedaCierre('#CEIC-' + id);
        let vd  = parseMonedaCierre('#VDC-' + id);
        let og  = parseMonedaCierre('#OGC-' + id);
        let esperado = +((cei + vd) - og).toFixed(2);
        let contado  = parseFloat($(this).val()) || 0;
        let dif      = +(contado - esperado).toFixed(2);

        $('#lblEsperado-' + id).text(esperado.toFixed(2));
        $('#lblDiferencia-' + id)
            .text('Q. ' + dif.toFixed(2))
            .removeClass('text-success text-danger')
            .addClass(dif === 0 ? 'text-success' : 'text-danger');

        if (Math.abs(dif) >= 0.01) {
            $('#bloqueDiferencia-' + id).removeClass('d-none');
            $('#tipoDifTexto-' + id).text(dif > 0 ? 'SOBRANTE +Q. ' + dif.toFixed(2) : 'FALTANTE -Q. ' + Math.abs(dif).toFixed(2));
            if ($('#comprobanteCierre-' + id).val()) {
                $('#comprobanteCierre-' + id).trigger('change');
            }
        } else {
            $('#bloqueDiferencia-' + id).addClass('d-none');
            $('#tbodyDif-' + id).empty();
        }

        let destino = $('#destinoEfectivo-' + id).val();
        if (destino !== 'REMANENTE_CAJA') {
            $('#montoEnviado-' + id).val(contado.toFixed(2)).trigger('input');
        }
    });

    $(document).on('change', '.select-destino-efectivo', function() {
        let id = $(this).data('id');
        let destino = $(this).val();
        let contado = parseFloat($('#CEFC-' + id).val()) || 0;

        let selectDest = $('#comprobanteDestino-' + id);
        selectDest.val('');
        $('#tbodyDest-' + id).empty();
        selectDest.find('option').each(function() {
            let d = $(this).data('destino');
            if (!d || d === destino) {
                $(this).removeClass('d-none').prop('disabled', false);
            } else {
                $(this).addClass('d-none').prop('disabled', true);
            }
        });


        if (destino === 'REMANENTE_CAJA') {
            $('#boxMontoEnviado-' + id).addClass('d-none');
            $('#panelEnvioEfectivo-' + id).addClass('d-none');
        } else {
            $('#boxMontoEnviado-' + id).removeClass('d-none');
            $('#panelEnvioEfectivo-' + id).removeClass('d-none');
            $('#montoEnviado-' + id).val(contado.toFixed(2));
            $('#lblRemanente-' + id).text('0.00');

            if (destino === 'DEPOSITO_BANCO') {
                $('#boxBanco-' + id).removeClass('d-none');
                $('#boxEmpresaValores-' + id).addClass('d-none');
            } else {
                $('#boxBanco-' + id).addClass('d-none');
                $('#boxEmpresaValores-' + id).removeClass('d-none');
            }

            if ($('#comprobanteDestino-' + id).val()) {
                $('#comprobanteDestino-' + id).trigger('change');
            }
        }
    });

    $(document).on('input change', '.input-monto-enviado', function() {
        let id = $(this).data('id');
        let contado = parseFloat($('#CEFC-' + id).val()) || 0;
        let enviado = parseFloat($(this).val()) || 0;
        let remanente = Math.max(0, +(contado - enviado).toFixed(2));
        $('#lblRemanente-' + id).text(remanente.toFixed(2));

        if ($('#comprobanteDestino-' + id).val()) {
            $('#comprobanteDestino-' + id).trigger('change');
        }
    });

    // Captura de múltiples fotografías en Base64
    $(document).on('change', '.input-fotos-cierre', function(e) {
        let id = $(this).data('id');
        if (!fotosCierreStore[id]) fotosCierreStore[id] = [];

        let files = Array.from(e.target.files || []);
        files.forEach(file => {
            let reader = new FileReader();
            reader.onload = function(ev) {
                fotosCierreStore[id].push({
                    base64: ev.target.result,
                    name: file.name
                });
                renderGaleriaCierre(id);
            };
            reader.readAsDataURL(file);
        });
        $(this).val('');
    });

    function renderGaleriaCierre(id) {
        let container = $('#galeriaPreviewCierre-' + id);
        container.empty();
        (fotosCierreStore[id] || []).forEach((foto, idx) => {
            container.append(`
                <div class="position-relative border rounded p-1 bg-light text-center" style="width:105px;">
                    <img src="${foto.base64}" class="img-fluid rounded" style="height:70px; object-fit:cover;">
                    <small class="d-block text-truncate" style="font-size:10px;">${foto.name}</small>
                    <button type="button" class="btn btn-danger btn-sm py-0 px-1 position-absolute top-0 end-0 btn-quitar-foto-cierre" data-id="${id}" data-idx="${idx}">&times;</button>
                </div>
            `);
        });
    }

    $(document).on('click', '.btn-quitar-foto-cierre', function() {
        let id = $(this).data('id');
        let idx = $(this).data('idx');
        if (fotosCierreStore[id]) {
            fotosCierreStore[id].splice(idx, 1);
            renderGaleriaCierre(id);
        }
    });

    // =========================================================================
    // 4. PÓLIZAS CONTABLES EN CIERRE: MODOS A / M / F (DIFERENCIA Y DESTINO)
    // =========================================================================
    $(document).on('change', '.radio-folio-cierre', function() {
        let id    = $(this).data('id');
        let grupo = $(this).data('grupo');
        let modo  = $(this).val();

        let capGrupo = grupo === 'dif' ? 'Dif' : 'Dest';
        let selectComp = grupo === 'dif' ? '#comprobanteCierre-' + id : '#comprobanteDestino-' + id;
        let boxLibre = '#contenedorLibre' + capGrupo + '-' + id;
        let tbody = '#tbody' + capGrupo + '-' + id;

        $(boxLibre).empty();

        if (modo === 'F') {
            $(tbody).empty();
            let optionsHtml = '<option value="">-- Seleccione Cuenta Contable --</option>';
            cuentasTiendaCierre.forEach(c => {
                optionsHtml += `<option value="${c.id}">${c.nombre}</option>`;
            });

            $(boxLibre).html(`
                <div class="row g-1 align-items-end p-2 border rounded bg-white">
                    <div class="col-md-5">
                        <label class="small fw-bold">Cuenta Contable</label>
                        <select class="form-select form-select-sm libre-cuenta">${optionsHtml}</select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Lado</label>
                        <select class="form-select form-select-sm libre-lado">
                            <option value="D">Debe (D)</option>
                            <option value="H">Haber (H)</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Monto</label>
                        <input type="number" step="0.01" class="form-control form-control-sm libre-monto" value="0">
                    </div>
                    <div class="col-md-2">
                        <label class="small fw-bold">Arqueo</label>
                        <select class="form-select form-select-sm libre-arqueo">
                            <option value="NO_APLICA">No aplica</option>
                            <option value="CE">CE</option>
                            <option value="OG">OG</option>
                            <option value="VO">VO</option>
                        </select>
                    </div>
                    <div class="col-md-1 text-end">
                        <button type="button" class="btn btn-sm btn-primary btn-add-libre-cierre" data-id="${id}" data-grupo="${grupo}">+</button>
                    </div>
                </div>
            `);
        } else if ($(selectComp).val()) {
            $(selectComp).trigger('change');
        }
    });

    $(document).on('click', '.btn-add-libre-cierre', function() {
        let id = $(this).data('id');
        let grupo = $(this).data('grupo');
        let capGrupo = grupo === 'dif' ? 'Dif' : 'Dest';
        let box = $(this).closest('.row');

        let cuentaId = box.find('.libre-cuenta').val();
        let cuentaTxt = box.find('.libre-cuenta option:selected').text();
        let lado = box.find('.libre-lado').val();
        let montoVal = parseFloat(box.find('.libre-monto').val()) || 0;
        let arqueoVal = box.find('.libre-arqueo').val();

        if (!cuentaId || montoVal <= 0) {
            Swal.fire('Atención', 'Seleccione cuenta contable y monto mayor a cero.', 'warning');
            return;
        }

        $('#tbody' + capGrupo + '-' + id).append(`
            <tr>
                <td><input type="hidden" class="c-id" value="${cuentaId}">${cuentaTxt}</td>
                <td><input type="number" step="0.01" class="form-control form-control-sm c-monto" value="${montoVal.toFixed(2)}"></td>
                <td><input type="text" class="form-control form-control-sm c-lado" value="${lado}" readonly></td>
                <td><input type="text" class="form-control form-control-sm c-arqueo" value="${arqueoVal}" readonly></td>
                <td><button type="button" class="btn btn-danger btn-sm py-0" onclick="$(this).closest('tr').remove()">&times;</button></td>
            </tr>
        `);
        box.find('.libre-monto').val(0);
    });

    $(document).on('change', '.select-comp-cierre', function() {
        let id = $(this).data('id');
        let grupo = $(this).data('grupo');
        let compId = $(this).val();
        let capGrupo = grupo === 'dif' ? 'Dif' : 'Dest';
        let modo = $(`input[name="TipoFolio${capGrupo}-${id}"]:checked`).val() || 'A';

        if (!compId || modo === 'F') return;

        let cei = parseMonedaCierre('#CEIC-' + id);
        let vd  = parseMonedaCierre('#VDC-' + id);
        let og  = parseMonedaCierre('#OGC-' + id);
        let esperado = +((cei + vd) - og).toFixed(2);
        let contado  = parseFloat($('#CEFC-' + id).val()) || 0;
        let dif      = +(contado - esperado).toFixed(2);

        let montoBase = (grupo === 'dif') ? Math.abs(dif) : (parseFloat($('#montoEnviado-' + id).val()) || contado);
        let readonlyAttr = (modo === 'A') ? 'readonly' : '';

        $.get('/compras/detalles/' + compId, function(res) {
            let tbody = $('#tbody' + capGrupo + '-' + id);
            tbody.empty();

            (res.detalles || []).forEach(det => {
                let ladoFinal = det.Naturaleza;
                if (grupo === 'dif') {
                    let esSobrante = dif > 0;
                    ladoFinal = (det.tipo_arqueo === 'CE' || det.tipo_arqueo === 'OG')
                        ? (esSobrante ? 'D' : 'H')
                        : (esSobrante ? 'H' : 'D');
                }

                tbody.append(`
                    <tr>
                        <td><input type="hidden" class="c-id" value="${det.id}">${det.cuenta_contable_nombre}</td>
                        <td><input type="number" step="0.01" class="form-control form-control-sm c-monto" value="${montoBase.toFixed(2)}" ${readonlyAttr}></td>
                        <td><input type="text" class="form-control form-control-sm c-lado" value="${ladoFinal}" readonly></td>
                        <td><input type="text" class="form-control form-control-sm c-arqueo" value="${det.tipo_arqueo || 'NO_APLICA'}" readonly></td>
                        <td></td>
                    </tr>
                `);
            });
        });
    });

    // =========================================================================
    // 5. PROCESAR CIERRE DE TURNO (CON VALIDACIÓN DE PARTIDA DOBLE Y FORMDATA)
    // =========================================================================
    $(document).on('click', '.btn-guardar-cierre', function(e) {
        e.preventDefault();
        let arqueoId = $(this).data('id');
        let modalSelector = '#aperturarModal-' + arqueoId;

        let efectivoContadoRaw = $(modalSelector).find('#CEFC-' + arqueoId).val();
        if (efectivoContadoRaw === "" || isNaN(efectivoContadoRaw)) {
            Swal.fire('Atención', 'Ingrese el Efectivo Físico Contado (CEF).', 'warning');
            return;
        }

        // Validar cuadre Debe == Haber en Póliza de Diferencia
        let filasDif = $('#tbodyDif-' + arqueoId + ' tr');
        if (filasDif.length > 0) {
            let debeDif = 0, haberDif = 0;
            filasDif.each(function() {
                let m = parseFloat($(this).find('.c-monto').val()) || 0;
                let l = $(this).find('.c-lado').val();
                if (l === 'D') debeDif += m;
                if (l === 'H') haberDif += m;
            });
            if (+debeDif.toFixed(2) !== +haberDif.toFixed(2)) {
                Swal.fire('Descuadre Contable', 'En la póliza de diferencia, Debe (Q.' + debeDif.toFixed(2) + ') debe coincidir con Haber (Q.' + haberDif.toFixed(2) + ').', 'warning');
                return;
            }
        }

        // Validar cuadre Debe == Haber en Póliza de Destino
        let filasDest = $('#tbodyDest-' + arqueoId + ' tr');
        if (filasDest.length > 0) {
            let debeDest = 0, haberDest = 0;
            filasDest.each(function() {
                let m = parseFloat($(this).find('.c-monto').val()) || 0;
                let l = $(this).find('.c-lado').val();
                if (l === 'D') debeDest += m;
                if (l === 'H') haberDest += m;
            });
            if (+debeDest.toFixed(2) !== +haberDest.toFixed(2)) {
                Swal.fire('Descuadre Contable', 'En la póliza de envío/depósito, Debe (Q.' + debeDest.toFixed(2) + ') debe coincidir con Haber (Q.' + haberDest.toFixed(2) + ').', 'warning');
                return;
            }
        }

        let formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('efectivo_fisico_contenedor', parseFloat(efectivoContadoRaw));
        formData.append('cheques_cierre', parseFloat($(modalSelector).find('#ChCo-' + arqueoId).val()) || 0);
        formData.append('vales_cierre', parseFloat($(modalSelector).find('#vales-' + arqueoId).val()) || 0);
        formData.append('comprobante_id', $(modalSelector).find('#comprobanteCierre-' + arqueoId).val() || '');
        formData.append('TipoFolioDif', $(`input[name="TipoFolioDif-${arqueoId}"]:checked`).val() || 'A');

        filasDif.each(function() {
            formData.append('dif_arrayidcuenta[]', $(this).find('.c-id').val());
            formData.append('dif_arraymonto[]', $(this).find('.c-monto').val());
            formData.append('dif_arraytipomovimiento[]', $(this).find('.c-lado').val());
            formData.append('dif_arraytipo_arqueo[]', $(this).find('.c-arqueo').val());
        });

        let destino = $('#destinoEfectivo-' + arqueoId).val();
        formData.append('destino_efectivo', destino);
        formData.append('monto_enviado', parseFloat($('#montoEnviado-' + arqueoId).val()) || 0);
        formData.append('fkBanco', $('#fkBanco-' + arqueoId).val() || '');
        formData.append('fkPersonaValores', $('#fkPersonaValores-' + arqueoId).val() || '');
        formData.append('numero_documento_cierre', $('#numDocumentoCierre-' + arqueoId).val() || '');
        formData.append('comprobante_destino_id', $('#comprobanteDestino-' + arqueoId).val() || '');
        formData.append('TipoFolioDest', $(`input[name="TipoFolioDest-${arqueoId}"]:checked`).val() || 'A');

        filasDest.each(function() {
            formData.append('dest_arrayidcuenta[]', $(this).find('.c-id').val());
            formData.append('dest_arraymonto[]', $(this).find('.c-monto').val());
            formData.append('dest_arraytipomovimiento[]', $(this).find('.c-lado').val());
            formData.append('dest_arraytipo_arqueo[]', $(this).find('.c-arqueo').val());
        });

        (fotosCierreStore[arqueoId] || []).forEach(f => {
            formData.append('photos[]', f.base64);
            formData.append('names[]', f.name);
        });

        Swal.fire({ title: 'Procesando cierre y evidencias...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

        $.ajax({
            url: '/cash/cerrar-turno/' + arqueoId,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                Swal.close();
                $(modalSelector).modal('hide');
                Swal.fire('¡Turno Cerrado!', res.success, 'success').then(() => location.reload());
            },
            error: function(xhr) {
                Swal.close();
                let msg = xhr.responseJSON?.error || xhr.responseJSON?.message || 'No se pudo cerrar el turno.';
                Swal.fire('Error', msg, 'error');
            }
        });
    });

    // =========================================================================
    // 6. TRASLADOS Y DEPÓSITOS HISTÓRICOS
    // =========================================================================
// =========================================================================
// MOTOR CONTABLE UNIFICADO (A / M / F) PARA GASTO, DOTACIÓN Y TRASLADO
// =========================================================================
function etiquetaArqueoTexto(codigo) {
    const mapa = {
        'CE': 'Efectivo Físico (CE)',
        'OG': 'Gastos / Salidas (OG)',
        'VO': 'Otros Medios (VO)',
        'CC': 'Ventas Crédito (CC)',
        'CH': 'Cheques (CH)',
        'VA': 'Vales (VA)',
        'D':  'Descuentos / Dif. (D)'
    };
    return mapa[codigo] || 'No aplica';
}

$(document).on('input change', '.input-monto-op', function() {
    let prefijo = $(this).data('prefijo');
    let modo = $(`form[data-prefijo="${prefijo}"] input[name="TipoFolio"]:checked`).val() || 'A';
    if (modo !== 'F' && $('#compOp-' + prefijo).val()) {
        $('#compOp-' + prefijo).trigger('change');
    }
});

$(document).on('change', '.radio-op-folio', function() {
    let prefijo = $(this).data('prefijo');
    let modo = $(this).val();
    let boxLibre = $('#boxLibreOp-' + prefijo);
    let tbody = $('#tbodyOp-' + prefijo);

    boxLibre.empty();

    if (modo === 'F') {
        tbody.empty();
        let optionsHtml = '<option value="">-- Seleccione Cuenta Contable --</option>';
        cuentasTiendaCierre.forEach(c => {
            optionsHtml += `<option value="${c.id}">${c.nombre}</option>`;
        });

        boxLibre.html(`
            <div class="row g-1 align-items-end p-2 border rounded bg-light">
                <div class="col-md-5">
                    <label class="small fw-bold">Cuenta Contable</label>
                    <select class="form-select form-select-sm op-libre-cuenta">${optionsHtml}</select>
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold">Lado</label>
                    <select class="form-select form-select-sm op-libre-lado">
                        <option value="D">Debe (D)</option>
                        <option value="H">Haber (H)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold">Monto</label>
                    <input type="number" step="0.01" class="form-control form-control-sm op-libre-monto" value="0">
                </div>
                <div class="col-md-2">
                    <label class="small fw-bold">Arqueo</label>
                    <select class="form-select form-select-sm op-libre-arqueo">
                        <option value="NO_APLICA">No aplica</option>
                        <option value="CE">Efectivo Físico (CE)</option>
                        <option value="OG">Gastos / Salidas (OG)</option>
                        <option value="VO">Otros Medios (VO)</option>
                        <option value="CC">Ventas Crédito (CC)</option>
                        <option value="CH">Cheques (CH)</option>
                        <option value="VA">Vales (VA)</option>
                        <option value="D">Descuentos / Dif. (D)</option>
                    </select>
                </div>
                <div class="col-md-1 text-end">
                    <button type="button" class="btn btn-sm btn-primary btn-add-op-libre" data-prefijo="${prefijo}">+</button>
                </div>
            </div>
        `);
    } else if ($('#compOp-' + prefijo).val()) {
        $('#compOp-' + prefijo).trigger('change');
    }
});

$(document).on('click', '.btn-add-op-libre', function() {
    let prefijo = $(this).data('prefijo');
    let box = $(this).closest('.row');

    let cuentaId = box.find('.op-libre-cuenta').val();
    let cuentaTxt = box.find('.op-libre-cuenta option:selected').text();
    let lado = box.find('.op-libre-lado').val();
    let montoVal = parseFloat(box.find('.op-libre-monto').val()) || 0;
    let arqueoVal = box.find('.op-libre-arqueo').val();

    if (!cuentaId || montoVal <= 0) {
        Swal.fire('Atención', 'Seleccione cuenta contable y monto mayor a cero.', 'warning');
        return;
    }

    $('#tbodyOp-' + prefijo).append(`
        <tr>
            <td><input type="hidden" name="arrayidcuenta[]" value="${cuentaId}">${cuentaTxt}</td>
            <td><input type="number" step="0.01" name="arraymonto[]" class="form-control form-control-sm op-monto" value="${montoVal.toFixed(2)}"></td>
            <td><input type="text" name="arraytipomovimiento[]" class="form-control form-control-sm op-lado" value="${lado}" readonly></td>
            <td>
                <input type="hidden" name="arraytipo_arqueo[]" value="${arqueoVal}">
                <span class="badge ${arqueoVal === 'NO_APLICA' ? 'bg-secondary' : 'bg-success'}">${etiquetaArqueoTexto(arqueoVal)}</span>
            </td>
            <td><button type="button" class="btn btn-danger btn-sm py-0" onclick="$(this).closest('tr').remove()">&times;</button></td>
        </tr>
    `);
    box.find('.op-libre-monto').val(0);
});

$(document).on('change', '.select-comp-op', function() {
    let prefijo = $(this).data('prefijo');
    let compId = $(this).val();
    let modo = $(`form[data-prefijo="${prefijo}"] input[name="TipoFolio"]:checked`).val() || 'A';
    let montoBase = parseFloat($('#montoOp-' + prefijo).val()) || 0;

    if (!compId || modo === 'F') return;

    let readonlyAttr = (modo === 'A') ? 'readonly' : '';

    $.post("{{ route('detallecomprobante.obtener') }}", {
        idcomprobante: compId,
        _token: "{{ csrf_token() }}"
    }, function(res) {
        let tbody = $('#tbodyOp-' + prefijo);
        tbody.empty();

        // obtenerdetalles devuelve un arreglo directo de filas
        let lista = Array.isArray(res) ? res : (res.detalles || []);

        lista.forEach(det => {
            let arq = det.tipo_arqueo || 'NO_APLICA';
            let nombreCuenta = det.nombre || det.cuenta_contable_nombre;
            let idCuenta = det.idcuentacontable || det.id;
            let codigo = det.codigo_cuenta || '';
            let saldo = parseFloat(det.saldo_disponible || 0);
            let esActivo = codigo.startsWith('01.');

            let saldoTexto = saldo.toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

            // Texto pequeño en rojo (si <= 0) o verde (si > 0) debajo del nombre
            let colorTexto = saldo > 0 ? 'text-success' : 'text-danger';
            let htmlDisponible = esActivo
                ? `<small class="d-block ${colorTexto} fw-semibold" style="font-size: 0.75rem; margin-top: 2px;">Monto disponible: Q ${saldoTexto}</small>`
                : '';

            tbody.append(`
                <tr data-lado="${det.Naturaleza}" data-saldo="${saldo}" data-activo="${esActivo ? 1 : 0}">
                    <td>
                        <input type="hidden" name="arrayidcuenta[]" value="${idCuenta}">
                        <div>${nombreCuenta}</div>
                        ${htmlDisponible}
                    </td>
                    <td>
                        <input type="number" step="0.01" name="arraymonto[]" class="form-control form-control-sm op-monto" data-prefijo="${prefijo}" value="${montoBase.toFixed(2)}" ${readonlyAttr}>
                    </td>
                    <td>
                        <input type="text" name="arraytipomovimiento[]" class="form-control form-control-sm op-lado" value="${det.Naturaleza}" readonly>
                    </td>
                    <td>
                        <input type="hidden" name="arraytipo_arqueo[]" value="${arq}">
                        <span class="badge ${arq === 'NO_APLICA' ? 'bg-secondary' : 'bg-success'}">${etiquetaArqueoTexto(arq)}</span>
                    </td>
                    <td></td>
                </tr>
            `);
        });

        if (typeof validarFondosModal === 'function') {
            validarFondosModal(prefijo);
        }
    });
});


// Validar cada vez que se escribe en el monto principal o en las filas
$(document).on('input', '.input-monto-op, .op-monto', function() {
    let prefijo = $(this).data('prefijo');
    if (prefijo) {
        setTimeout(() => validarFondosModal(prefijo), 30);
    }
});

function validarFondosModal(prefijo) {
    let haySobregiro = false;
    let $form = $(`form[data-prefijo="${prefijo}"]`);
    let $btnSubmit = $form.find('button[type="submit"]');
    let $alerta = $(`#alertaFondos-${prefijo}`);

    $(`#tbodyOp-${prefijo} tr`).each(function() {
        let lado = ($(this).data('lado') || $(this).find('.op-lado').val() || '').toUpperCase();
        let saldo = parseFloat($(this).data('saldo') || 0);
        let esActivo = $(this).data('activo') == 1;
        let $inputMonto = $(this).find('.op-monto');
        let monto = parseFloat($inputMonto.val() || 0);

        // Si es cuenta de Activo (Caja/Banco) y sale dinero (Lado H)
        if (esActivo && lado === 'H' && monto > saldo) {
            $inputMonto.addClass('is-invalid');
            haySobregiro = true;
        } else {
            $inputMonto.removeClass('is-invalid');
        }
    });

    $btnSubmit.prop('disabled', haySobregiro);
    if ($alerta.length) {
        haySobregiro ? $alerta.removeClass('d-none') : $alerta.addClass('d-none');
    }
}

// Envío unificado con validación de partida doble (Debe == Haber == Monto)
$(document).on('submit', '.form-operacion-caja', function(e) {
    e.preventDefault();
    let form = $(this);
    let prefijo = form.data('prefijo');
    let url = form.data('url');
    let montoDoc = parseFloat($('#montoOp-' + prefijo).val()) || 0;

    let filas = $('#tbodyOp-' + prefijo + ' tr');
    if (filas.length === 0) {
        Swal.fire('Asiento Requerido', 'Debe seleccionar un comprobante o agregar las cuentas contables en modo Folio Libre (F).', 'warning');
        return;
    }

    let debe = 0, haber = 0;
    filas.each(function() {
        let m = parseFloat($(this).find('.op-monto').val()) || 0;
        let l = $(this).find('.op-lado').val();
        if (l === 'D') debe += m;
        if (l === 'H') haber += m;
    });

    if (+debe.toFixed(2) !== +haber.toFixed(2) || +debe.toFixed(2) !== +montoDoc.toFixed(2)) {
        Swal.fire('Descuadre Contable', `Debe (Q.${debe.toFixed(2)}) y Haber (Q.${haber.toFixed(2)}) deben coincidir exactamente con el monto de la operación (Q.${montoDoc.toFixed(2)}).`, 'warning');
        return;
    }

    Swal.fire({ title: 'Contabilizando operación...', allowOutsideClick: false, didOpen: () => { Swal.showLoading(); } });

    $.ajax({
        url: url,
        type: 'POST',
        data: form.serialize(),
        success: function(res) {
            Swal.close();
            form.closest('.modal').modal('hide');
            Swal.fire('¡Operación Registrada!', res.success, 'success').then(() => location.reload());
        },
        error: function(xhr) {
            Swal.close();
            Swal.fire('Error', xhr.responseJSON?.error || xhr.responseJSON?.message || 'No se pudo completar la operación.', 'error');
        }
    });
});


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
});
</script>
@endpush
