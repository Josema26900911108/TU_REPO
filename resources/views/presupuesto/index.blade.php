@extends('layouts.app')

@section('title', 'Presupuesto y Punto de Equilibrio')

@push('css')
<style>
    .tree-row { transition: background-color 0.15s ease; }
    .tree-row:hover { background-color: #f8fafc !important; }
    .tree-parent { background-color: #f1f5f9; font-weight: 600; }
    .tree-toggle { cursor: pointer; width: 22px; display: inline-block; text-align: center; color: #475569; }
    .badge-nat-INGRESO { background-color: #dcfce7; color: #166534; border: 1px solid #86efac; }
    .badge-nat-COSTO_VARIABLE { background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
    .badge-nat-GASTO_FIJO { background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
    .badge-nat-INVERSION { background-color: #e0e7ff; color: #3730a3; border: 1px solid #a5b4fc; }
    .progress-thin { height: 6px; border-radius: 4px; }
    .kpi-card { border-radius: 12px; transition: transform 0.15s ease; }
    .kpi-card:hover { transform: translateY(-2px); }
    .drag-handle { cursor: grab; color: #94a3b8; margin-right: 6px; }
    .drag-handle:active { cursor: grabbing; }
    tr.dragging-node { opacity: 0.45; background-color: #e2e8f0 !important; }
    tr.drop-target-valid { outline: 2px dashed #2563eb; background-color: #eff6ff !important; }
    tr.drop-target-invalid { outline: 2px dashed #dc2626; background-color: #fef2f2 !important; }
    #zonaSoltarRaiz { border: 2px dashed #94a3b8; background: #f8fafc; transition: all 0.15s ease; }
    #zonaSoltarRaiz.drop-target-valid { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; }

</style>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@endpush

@section('content')
<div class="container-fluid px-4">
    <!-- ENCABEZADO Y SELECTOR DE PERIODO -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-3 gap-2">
        <div>
            <h2 class="fw-bold mb-0 text-dark"><i class="fas fa-sitemap text-primary me-2"></i>Presupuesto Corporativo y Punto de Equilibrio</h2>
            <small class="text-muted">Control jerárquico vinculado en tiempo real con Contabilidad (Folio / DetalleFolio)</small>
        </div>

        <form method="GET" action="{{ route('presupuesto.index') }}" class="d-flex flex-wrap align-items-center gap-2 bg-white p-2 rounded-3 shadow-sm border">
            <div>
                <select name="anio" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                    @for($y = date('Y') - 2; $y <= date('Y') + 2; $y++)
                        <option value="{{ $y }}" {{ $anio == $y ? 'selected' : '' }}>Año {{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div>
                @php
                    $meses = [0 => 'Acumulado Anual', 1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'];
                @endphp
                <select name="mes" class="form-select form-select-sm fw-bold" onchange="this.form.submit()">
                    @foreach($meses as $num => $nombreMes)
                        <option value="{{ $num }}" {{ $mes == $num ? 'selected' : '' }}>{{ $nombreMes }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <!-- 1. TABLERO EJECUTIVO DE PUNTO DE EQUILIBRIO Y RENTABILIDAD -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm kpi-card h-100 text-white" style="background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-uppercase small fw-bold text-white-50">Punto de Equilibrio</span>
                        <i class="fas fa-balance-scale fa-lg text-white-50"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Q {{ number_format($resumenFinanciero['punto_equilibrio_real'] ?: $resumenFinanciero['punto_equilibrio_pres'], 2) }}</h3>
                    <small class="text-white-50 d-block">Meta Presupuestada: Q {{ number_format($resumenFinanciero['punto_equilibrio_pres'], 2) }}</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm kpi-card h-100 text-white" style="background: linear-gradient(135deg, #0f766e 0%, #14b8a6 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-uppercase small fw-bold text-white-50">Margen Contribución</span>
                        <i class="fas fa-percentage fa-lg text-white-50"></i>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($resumenFinanciero['porc_mc_real'], 2) }}%</h3>
                    <small class="text-white-50 d-block">Q {{ number_format($resumenFinanciero['mc_real'], 2) }} (Presup: {{ number_format($resumenFinanciero['porc_mc_pres'], 1) }}%)</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm kpi-card h-100 text-white" style="background: linear-gradient(135deg, {{ $resumenFinanciero['ebitda_real'] >= 0 ? '#15803d 0%, #22c55e 100%' : '#991b1b 0%, #ef4444 100%' }});">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-uppercase small fw-bold text-white-50">EBITDA Operativo</span>
                        <i class="fas fa-chart-line fa-lg text-white-50"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Q {{ number_format($resumenFinanciero['ebitda_real'], 2) }}</h3>
                    <small class="text-white-50 d-block">Ingresos Q {{ number_format($resumenFinanciero['ingresos_real'], 2) }} | GF Q {{ number_format($resumenFinanciero['gf_real'], 2) }}</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card border-0 shadow-sm kpi-card h-100 text-white" style="background: linear-gradient(135deg, #334155 0%, #475569 100%);">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-uppercase small fw-bold text-white-50">Margen de Seguridad</span>
                        <i class="fas fa-shield-alt fa-lg text-white-50"></i>
                    </div>
                    <h3 class="fw-bold mb-1">{{ number_format($resumenFinanciero['margen_seguridad'], 2) }}%</h3>
                    <small class="text-white-50 d-block">Colchón sobre Punto de Equilibrio</small>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. BARRA DE HERRAMIENTAS Y TABLA DEL ÁRBOL PRESUPUESTARIO -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom">
<div class="d-flex flex-wrap gap-2">
    @can('crear-presupuesto')
    <button type="button" class="btn btn-primary btn-sm fw-bold" onclick="abrirModalNodo(null, '', 'GASTO_FIJO')">
        <i class="fas fa-folder-plus me-1"></i> Nuevo Nodo Raíz
    </button>
    @endcan
    @can('trasladar-presupuesto')
    <button type="button" class="btn btn-warning btn-sm fw-bold text-dark" data-bs-toggle="modal" data-bs-target="#modalTraslado">
        <i class="fas fa-exchange-alt me-1"></i> Traslado entre Partidas
    </button>
    @endcan
    @can('clonar-presupuesto')
    <button type="button" class="btn btn-info btn-sm fw-bold text-white" data-bs-toggle="modal" data-bs-target="#modalClonarPeriodo">
        <i class="fas fa-copy me-1"></i> Clonar Presupuesto a Otro Año
    </button>
    @endcan
</div>

<div class="d-flex flex-wrap align-items-center gap-2">
    <input type="text" id="buscadorArbol" class="form-control form-control-sm" style="width: 210px;" placeholder="🔍 Filtrar partida o cuenta...">
    @can('exportar-presupuesto')
    <a href="{{ route('presupuesto.exportar', ['anio' => $anio]) }}" class="btn btn-outline-success btn-sm">
        <i class="fas fa-file-export me-1"></i> Exportar CSV
    </a>
    @endcan
@can('importar-presupuesto')
<a href="{{ route('presupuesto.formato') }}" class="btn btn-outline-primary btn-sm">
    <i class="fas fa-download me-1"></i> Formato CSV
</a>
<button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalImportarCSV">
    <i class="fas fa-file-import me-1"></i> Importar CSV
</button>
@endcan

</div>

        <div class="card-body p-0">
            <div id="zonaSoltarRaiz" class="d-none text-center py-2 mx-3 my-2 rounded small fw-bold text-secondary">
                <i class="fas fa-level-up-alt me-1"></i> Suelta aquí para convertir en Nodo Raíz (Nivel Superior)
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tablaArbolPresupuesto">
                    <thead class="table-dark small">
                        <tr>
                            <th style="min-width: 320px;">Partida / Centro de Costo</th>
                            <th>Clasificación</th>
                            <th>Cuentas Contables Vinculadas</th>
                            <th class="text-end">Aprobado</th>
                            <th class="text-end">Modif./Trasl.</th>
                            <th class="text-end">Vigente</th>
                            <th class="text-end">Ejecutado (Folio)</th>
                            <th class="text-end">Disponible</th>
                            <th style="width: 110px;">Ejecución</th>
                            <th class="text-center" style="width: 145px;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($datosNodos as $id => $item)
                            @php
                                $n = $item['nodo'];
                                $esPadre = $item['es_padre'];
                                $porc = $item['vigente'] > 0 ? round(($item['devengado'] / $item['vigente']) * 100, 1) : 0;
                                $colorBar = $porc >= 95 ? 'bg-danger' : ($porc >= 75 ? 'bg-warning' : 'bg-success');
                                $cuentasIdsJson = $item['cuentas']->pluck('cuenta_id')->values()->toJson();
                            @endphp
                            <tr class="tree-row {{ $esPadre ? 'tree-parent' : '' }}"
                                draggable="true"
                                data-id="{{ $n->id }}"
                                data-nombre="{{ $n->nombre }}"
                                data-padre="{{ $n->padre_id ?? 0 }}"
                                data-lft="{{ $n->lft }}"
                                data-rgt="{{ $n->rgt }}"
                                data-depth="{{ $n->depth }}">
                                <td style="padding-left: {{ 12 + ($n->depth * 22) }}px;">
                                    <span class="drag-handle" title="Arrastrar para reubicar"><i class="fas fa-grip-vertical"></i></span>

                                    @if($esPadre)
                                        <span class="tree-toggle" onclick="toggleRama({{ $n->lft }}, {{ $n->rgt }}, this)">
                                            <i class="fas fa-chevron-down"></i>
                                        </span>
                                        <i class="fas fa-folder-open text-warning me-1"></i>
                                    @else
                                        <span class="tree-toggle text-muted">&bull;</span>
                                        <i class="fas fa-file-invoice text-primary me-1"></i>
                                    @endif

                                    @if($n->codigo)
                                        <span class="badge bg-secondary me-1">{{ $n->codigo }}</span>
                                    @endif
                                    <span>{{ $n->nombre }}</span>
                                </td>

                                <td>
                                    <span class="badge badge-nat-{{ $n->naturaleza_financiera }} small">
                                        {{ str_replace('_', ' ', $n->naturaleza_financiera) }}
                                    </span>
                                </td>

                                <td>
                                    @if($esPadre)
                                        <span class="text-muted small fst-italic">Agrupador ({{ ($n->rgt - $n->lft - 1) / 2 }} sub-nodos)</span>
                                    @else
                                        @forelse($item['cuentas'] as $cta)
                                            <span class="badge bg-light text-dark border mb-1">{{ $cta->cuenta_nombre }}</span>
                                        @empty
                                            <span class="text-muted small">Sin cuentas asociadas</span>
                                        @endforelse
                                    @endif
                                </td>

                                <td class="text-end">Q {{ number_format($item['aprobado'], 2) }}</td>
                                <td class="text-end {{ $item['modificado'] < 0 ? 'text-danger' : ($item['modificado'] > 0 ? 'text-success' : 'text-muted') }}">
                                    Q {{ number_format($item['modificado'], 2) }}
                                </td>
                                <td class="text-end fw-bold">Q {{ number_format($item['vigente'], 2) }}</td>
                                <td class="text-end text-primary fw-bold">Q {{ number_format($item['devengado'], 2) }}</td>
                                <td class="text-end fw-bold {{ $item['disponible'] < 0 ? 'text-danger' : 'text-success' }}">
                                    Q {{ number_format($item['disponible'], 2) }}
                                </td>

                                <td>
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span>{{ $porc }}%</span>
                                    </div>
                                    <div class="progress progress-thin">
                                        <div class="progress-bar {{ $colorBar }}" style="width: {{ min(100, $porc) }}%"></div>
                                    </div>
                                </td>

                                <td class="text-center">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-dark dropdown-toggle py-0 px-2" type="button" data-bs-toggle="dropdown">
                                            Gestionar
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
    @can('crear-presupuesto')
    <li>
        <a class="dropdown-item" href="javascript:void(0)" onclick="abrirModalNodo({{ $n->id }}, '{{ addslashes($n->nombre) }}', '{{ $n->naturaleza_financiera }}')">
            <i class="fas fa-plus text-success me-2"></i>Crear Sub-Nodo Hijo
        </a>
    </li>
    @endcan
    @if(!$esPadre)
        @can('editar-presupuesto')
        <li>
            <a class="dropdown-item" href="javascript:void(0)" onclick='abrirModalCuentas({{ $n->id }}, "{{ addslashes($n->nombre) }}", {{ $cuentasIdsJson }})'>
                <i class="fas fa-link text-primary me-2"></i>Asociar Cuentas Contables
            </a>
        </li>
        @endcan
        @can('asignar-presupuesto')
        <li>
            <a class="dropdown-item" href="javascript:void(0)" onclick="abrirModalAsignar({{ $n->id }}, '{{ addslashes($n->nombre) }}', {{ $item['aprobado'] }})">
                <i class="fas fa-coins text-warning me-2"></i>Asignar Presupuesto
            </a>
        </li>
        @endcan
    @endif
    <li><hr class="dropdown-divider"></li>
    @can('editar-presupuesto')
    <li>
        <a class="dropdown-item" href="javascript:void(0)" onclick="abrirModalEditar({{ $n->id }}, '{{ addslashes($n->codigo ?? '') }}', '{{ addslashes($n->nombre) }}', '{{ $n->naturaleza_financiera }}')">
            <i class="fas fa-edit text-secondary me-2"></i>Editar Nombre / Código
        </a>
    </li>
    @endcan
    @can('mover-nodo-presupuesto')
    <li>
        <a class="dropdown-item" href="javascript:void(0)" onclick="abrirModalMover({{ $n->id }}, '{{ addslashes($n->nombre) }}', {{ $n->padre_id ?? 'null' }})">
            <i class="fas fa-arrows-alt text-info me-2"></i>Mover a Otro Padre
        </a>
    </li>
    @endcan
    @can('clonar-rama-presupuesto')
    <li>
        <a class="dropdown-item" href="javascript:void(0)" onclick="clonarRamaConfirm({{ $n->id }}, '{{ addslashes($n->nombre) }}')">
            <i class="fas fa-clone text-dark me-2"></i>Clonar esta Rama
        </a>
    </li>
    @endcan
</ul>

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="fas fa-sitemap fa-2x mb-2 d-block"></i>
                                    No hay partidas presupuestarias creadas para el año <strong>{{ $anio }}</strong>.<br>
                                    Haz clic en <strong>"Nuevo Nodo Raíz"</strong> o <strong>"Importar CSV"</strong> para comenzar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 3. BITÁCORA AUDITABLE DE MOVIMIENTOS Y TRASLADOS -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header bg-light fw-bold small">
            <i class="fas fa-history me-1 text-secondary"></i> Bitácora Auditable de Modificaciones y Traslados ({{ $anio }})
        </div>
        <div class="card-body p-2">
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0 small">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Mes</th>
                            <th>Tipo</th>
                            <th>Origen</th>
                            <th>Destino</th>
                            <th class="text-end">Monto</th>
                            <th>Justificación</th>
                            <th>Usuario</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($historialMovimientos as $mov)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($mov->created_at)->format('d/m/Y H:i') }}</td>
                                <td>{{ $meses[$mov->mes] ?? $mov->mes }}</td>
                                <td><span class="badge bg-secondary">{{ $mov->tipo_movimiento }}</span></td>
                                <td>{{ $mov->nodo_origen_nombre ?? 'Asignación Directa' }}</td>
                                <td>{{ $mov->nodo_destino_nombre }}</td>
                                <td class="text-end fw-bold">Q {{ number_format($mov->monto, 2) }}</td>
                                <td>{{ $mov->justificacion ?? $mov->referencia }}</td>
                                <td>{{ $mov->usuario_nombre }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-2">Sin movimientos presupuestarios registrados en {{ $anio }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<!-- MODAL 1: CREAR / EDITAR NODO -->
<div class="modal fade" id="modalNodo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold" id="tituloModalNodo">Nuevo Nodo Presupuestario</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formNodo">
                @csrf
                <input type="hidden" id="nodo_id_editar" value="">
                <input type="hidden" name="anio_presupuesto" value="{{ $anio }}">
                <input type="hidden" name="padre_id" id="nodo_padre_id" value="">
                <div class="modal-body">
                    <div id="boxPadreInfo" class="alert alert-info py-1 px-2 small d-none">
                        Sub-nodo dentro de: <strong id="lblNombrePadre"></strong>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Código</label>
                            <input type="text" name="codigo" id="nodo_codigo" class="form-control form-control-sm" placeholder="Ej: 2.1">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold small">Nombre de la Partida / Centro *</label>
                            <input type="text" name="nombre" id="nodo_nombre" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="mb-2" id="boxNaturalezaNodo">
                        <label class="form-label fw-bold small">Clasificación Financiera (Punto de Equilibrio) *</label>
                        <select name="naturaleza_financiera" id="nodo_naturaleza" class="form-select form-select-sm" required>
                            <option value="INGRESO">INGRESO (Ventas / Servicios)</option>
                            <option value="COSTO_VARIABLE">COSTO VARIABLE (Destajo Técnico, Materiales por Orden)</option>
                            <option value="GASTO_FIJO" selected>GASTO FIJO (Alquileres, Planilla Fija, Administración)</option>
                            <option value="INVERSION">INVERSIÓN / CAPEX (Equipo, Vehículos, Herramientas)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">Guardar Nodo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 2: ASOCIAR CUENTAS CONTABLES AL NODO HOJA -->
<div class="modal fade" id="modalCuentasNodo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold">Vincular Cuentas Contables a: <span id="lblNodoCuentas"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formCuentasNodo">
                @csrf
                <input type="hidden" id="cuentas_nodo_id">
                <div class="modal-body">
                    <input type="text" id="filtroCuentasModal" class="form-control form-control-sm mb-2" placeholder="Buscar cuenta contable...">
                    <div class="border rounded p-2" style="max-height: 290px; overflow-y: auto;" id="listaCheckboxesCuentas">
                        @foreach($cuentasContables as $cta)
                            <div class="form-check item-cuenta-check">
                                <input class="form-check-input chk-cuenta-pres" type="checkbox" name="cuentas[]" value="{{ $cta->id }}" id="cta_{{ $cta->id }}">
                                <label class="form-check-label small" for="cta_{{ $cta->id }}">{{ $cta->nombre }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">Guardar Vínculos</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 3: ASIGNAR PRESUPUESTO MENSUAL O ANUAL -->
<div class="modal fade" id="modalAsignar" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h6 class="modal-title fw-bold">Asignar Techo Presupuestario: <span id="lblNodoAsignar"></span></h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAsignar">
                @csrf
                <input type="hidden" name="fkNodoPresupuesto" id="asignar_nodo_id">
                <input type="hidden" name="anio" value="{{ $anio }}">
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Periodo a Presupuestar</label>
                        <select name="mes" id="asignar_mes" class="form-select form-select-sm">
                            <option value="0" {{ $mes == 0 ? 'selected' : '' }}>Todo el Año {{ $anio }} (Dividir monto en 12 meses)</option>
                            @foreach($meses as $num => $nombreMes)
                                @if($num > 0)
                                    <option value="{{ $num }}" {{ $mes == $num ? 'selected' : '' }}>{{ $nombreMes }} {{ $anio }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Monto Aprobado (Q.) *</label>
                        <input type="number" step="0.01" min="0" name="monto" id="asignar_monto" class="form-control form-control-sm fw-bold" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Justificación / Nota de Auditoría</label>
                        <input type="text" name="justificacion" class="form-control form-control-sm" placeholder="Ej: Presupuesto operativo aprobado">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold">Guardar Presupuesto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 4: MOVER NODO A OTRO PADRE -->
<div class="modal fade" id="modalMoverNodo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-info text-white">
                <h6 class="modal-title fw-bold">Mover Nodo: <span id="lblNodoMover"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formMoverNodo">
                @csrf
                <input type="hidden" id="mover_nodo_id">
                <div class="modal-body">
                    <label class="form-label fw-bold small">Seleccione el Nuevo Nodo Padre</label>
                    <select name="nuevo_padre_id" id="mover_nuevo_padre" class="form-select form-select-sm">
                        <option value="">-- Convertir en Nodo Raíz (Nivel Superior) --</option>
                        @foreach($datosNodos as $id => $it)
                            <option value="{{ $it['nodo']->id }}">
                                {{ str_repeat('— ', $it['nodo']->depth) }} {{ $it['nodo']->codigo ? '['.$it['nodo']->codigo.'] ' : '' }}{{ $it['nodo']->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info text-white btn-sm fw-bold">Reubicar Nodo</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 5: TRASLADO ENTRE PARTIDAS -->
<div class="modal fade" id="modalTraslado" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h6 class="modal-title fw-bold"><i class="fas fa-exchange-alt me-1"></i> Traslado Presupuestario ({{ $anio }})</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formTraslado">
                @csrf
                <input type="hidden" name="anio" value="{{ $anio }}">
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Mes del Traslado *</label>
                        <select name="mes" class="form-select form-select-sm" required>
                            @foreach($meses as $num => $nombreMes)
                                @if($num > 0)
                                    <option value="{{ $num }}" {{ ($mes ?: date('n')) == $num ? 'selected' : '' }}>{{ $nombreMes }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Partida Origen (Cede saldo) *</label>
                        <select name="fkNodoOrigen" class="form-select form-select-sm" required>
                            <option value="">-- Seleccione Origen --</option>
                            @foreach($datosNodos as $it)
                                @if(!$it['es_padre'])
                                    <option value="{{ $it['nodo']->id }}">{{ $it['nodo']->codigo ? '['.$it['nodo']->codigo.'] ' : '' }}{{ $it['nodo']->nombre }} (Disp: Q {{ number_format($it['disponible'], 2) }})</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Partida Destino (Recibe saldo) *</label>
                        <select name="fkNodoDestino" class="form-select form-select-sm" required>
                            <option value="">-- Seleccione Destino --</option>
                            @foreach($datosNodos as $it)
                                @if(!$it['es_padre'])
                                    <option value="{{ $it['nodo']->id }}">{{ $it['nodo']->codigo ? '['.$it['nodo']->codigo.'] ' : '' }}{{ $it['nodo']->nombre }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Monto a Trasladar (Q.) *</label>
                        <input type="number" step="0.01" min="0.01" name="monto" class="form-control form-control-sm fw-bold" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Justificación Obligatoria *</label>
                        <input type="text" name="justificacion" class="form-control form-control-sm" required placeholder="Motivo de la transferencia de partida">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold">Ejecutar Traslado</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 6: CLONAR PRESUPUESTO A OTRO AÑO -->
<div class="modal fade" id="modalClonarPeriodo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-info text-white">
                <h6 class="modal-title fw-bold"><i class="fas fa-copy me-1"></i> Clonar Presupuesto a Otro Ejercicio</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formClonarPeriodo">
                @csrf
                <input type="hidden" name="anio_origen" value="{{ $anio }}">
                <div class="modal-body">
                    <p class="small mb-2">Clonando estructura desde el ejercicio: <strong>{{ $anio }}</strong></p>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Año Destino *</label>
                        <input type="number" name="anio_destino" class="form-control form-control-sm fw-bold" value="{{ $anio + 1 }}" min="2020" max="2100" required>
                    </div>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="incluir_montos" value="1" id="chkClonarMontos" checked>
                        <label class="form-check-label small fw-bold" for="chkClonarMontos">Copiar también los montos aprobados mensuales</label>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold small">Factor de Ajuste / Inflación (1 = igual, 1.05 = +5%)</label>
                        <input type="number" step="0.01" min="0.1" name="factor_ajuste" class="form-control form-control-sm" value="1.00">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info text-white btn-sm fw-bold">Clonar Ejercicio</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL 7: IMPORTAR CSV -->
<div class="modal fade" id="modalImportarCSV" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title fw-bold"><i class="fas fa-file-import me-1"></i> Importar Estructura Presupuestaria ({{ $anio }})</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="formImportarCSV" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="anio" value="{{ $anio }}">
                <div class="modal-body">
                    <div class="alert alert-info small mb-2">
                        Columnas requeridas: <code>codigo;nombre;naturaleza_financiera;codigo_padre;ids_cuentas_contables;presupuesto_anual</code>
                    </div>
                    <input type="file" name="archivo_estructura" class="form-control form-control-sm" accept=".csv,.txt" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark btn-sm fw-bold">Importar Archivo</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@push('js')
<script src="https://cloudflare.com" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script>
// 1. Plegar / Desplegar Ramas del Árbol sin recargar
function toggleRama(lft, rgt, el) {
    let icon = el.querySelector('i');
    let colapsar = icon.classList.contains('fa-chevron-down');
    icon.classList.toggle('fa-chevron-down', !colapsar);
    icon.classList.toggle('fa-chevron-right', colapsar);

    document.querySelectorAll('#tablaArbolPresupuesto tbody tr[data-lft]').forEach(tr => {
        let l = parseInt(tr.dataset.lft);
        let r = parseInt(tr.dataset.rgt);
        if (l > lft && r < rgt) {
            tr.style.display = colapsar ? 'none' : '';
        }
    });
}

// 2. Filtro instantáneo del árbol en cliente
document.getElementById('buscadorArbol')?.addEventListener('input', function() {
    let q = this.value.toLowerCase().trim();
    document.querySelectorAll('#tablaArbolPresupuesto tbody tr[data-lft]').forEach(tr => {
        tr.style.display = (!q || tr.innerText.toLowerCase().includes(q)) ? '' : 'none';
    });
});

// 3. Modales Dinámicos
function abrirModalNodo(padreId, nombrePadre, naturaleza) {
    document.getElementById('nodo_id_editar').value = '';
    document.getElementById('tituloModalNodo').innerText = padreId ? 'Nuevo Sub-Nodo Hijo' : 'Nuevo Nodo Raíz';
    document.getElementById('nodo_padre_id').value = padreId || '';
    document.getElementById('nodo_codigo').value = '';
    document.getElementById('nodo_nombre').value = '';
    document.getElementById('nodo_naturaleza').value = naturaleza || 'GASTO_FIJO';

    let boxPadre = document.getElementById('boxPadreInfo');
    let boxNat = document.getElementById('boxNaturalezaNodo');
    if (padreId) {
        boxPadre.classList.remove('d-none');
        document.getElementById('lblNombrePadre').innerText = nombrePadre;
        boxNat.classList.add('d-none');
    } else {
        boxPadre.classList.add('d-none');
        boxNat.classList.remove('d-none');
    }
    new bootstrap.Modal(document.getElementById('modalNodo')).show();
}

function abrirModalEditar(id, codigo, nombre, naturaleza) {
    document.getElementById('nodo_id_editar').value = id;
    document.getElementById('tituloModalNodo').innerText = 'Editar Partida Presupuestaria';
    document.getElementById('nodo_codigo').value = codigo;
    document.getElementById('nodo_nombre').value = nombre;
    document.getElementById('nodo_naturaleza').value = naturaleza;
    document.getElementById('boxPadreInfo').classList.add('d-none');
    document.getElementById('boxNaturalezaNodo').classList.remove('d-none');
    new bootstrap.Modal(document.getElementById('modalNodo')).show();
}

function abrirModalCuentas(id, nombre, idsMarcados) {
    document.getElementById('cuentas_nodo_id').value = id;
    document.getElementById('lblNodoCuentas').innerText = nombre;
    document.querySelectorAll('.chk-cuenta-pres').forEach(chk => {
        chk.checked = idsMarcados.includes(parseInt(chk.value));
    });
    new bootstrap.Modal(document.getElementById('modalCuentasNodo')).show();
}

document.getElementById('filtroCuentasModal')?.addEventListener('input', function() {
    let q = this.value.toLowerCase().trim();
    document.querySelectorAll('.item-cuenta-check').forEach(div => {
        div.style.display = (!q || div.innerText.toLowerCase().includes(q)) ? '' : 'none';
    });
});

function abrirModalAsignar(id, nombre, montoActual) {
    document.getElementById('asignar_nodo_id').value = id;
    document.getElementById('lblNodoAsignar').innerText = nombre;
    document.getElementById('asignar_monto').value = parseFloat(montoActual || 0).toFixed(2);
    new bootstrap.Modal(document.getElementById('modalAsignar')).show();
}

function abrirModalMover(id, nombre, padreActual) {
    document.getElementById('mover_nodo_id').value = id;
    document.getElementById('lblNodoMover').innerText = nombre;
    let sel = document.getElementById('mover_nuevo_padre');
    Array.from(sel.options).forEach(opt => {
        opt.disabled = (parseInt(opt.value) === id);
    });
    sel.value = padreActual || '';
    new bootstrap.Modal(document.getElementById('modalMoverNodo')).show();
}

function clonarRamaConfirm(id, nombre) {
    Swal.fire({
        title: '¿Clonar rama "' + nombre + '"?',
        text: 'Se duplicará este nodo con todos sus sub-nodos hijos, cuentas asociadas y techos para que puedas renombrarlo.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, clonar rama',
        cancelButtonText: 'Cancelar'
    }).then(r => {
        if (r.isConfirmed) {
            enviarAjaxPresupuesto(`/presupuesto/nodo/${id}/clonar-rama`, 'POST', new FormData());
        }
    });
}

// 4. Envío unificado AJAX ligero
function enviarAjaxPresupuesto(url, method, formData) {
    formData.append('_token', '{{ csrf_token() }}');
    if (method === 'PUT') formData.append('_method', 'PUT');

    Swal.fire({ title: 'Procesando...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

    fetch(url, {
        method: 'POST',
        body: formData,
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
    })
    .then(async r => {
        let data = await r.json().catch(() => null);
        if (!r.ok) throw new Error((data && data.message) ? data.message : 'Error HTTP ' + r.status);
        return data;
    })
    .then(res => {
        Swal.fire('¡Éxito!', res.message, 'success').then(() => location.reload());
    })
    .catch(err => Swal.fire('Atención', err.message, 'error'));
}

document.getElementById('formNodo')?.addEventListener('submit', function(e) {
    e.preventDefault();
    let idEdit = document.getElementById('nodo_id_editar').value;
    let url = idEdit ? `/presupuesto/nodo/${idEdit}` : "{{ route('presupuesto.nodo.store') }}";
    enviarAjaxPresupuesto(url, idEdit ? 'PUT' : 'POST', new FormData(this));
});

document.getElementById('formCuentasNodo')?.addEventListener('submit', function(e) {
    e.preventDefault();
    let id = document.getElementById('cuentas_nodo_id').value;
    enviarAjaxPresupuesto(`/presupuesto/nodo/${id}/cuentas`, 'POST', new FormData(this));
});

document.getElementById('formAsignar')?.addEventListener('submit', function(e) {
    e.preventDefault();
    enviarAjaxPresupuesto("{{ route('presupuesto.asignacion.store') }}", 'POST', new FormData(this));
});

document.getElementById('formMoverNodo')?.addEventListener('submit', function(e) {
    e.preventDefault();
    let id = document.getElementById('mover_nodo_id').value;
    enviarAjaxPresupuesto(`/presupuesto/nodo/${id}/mover`, 'POST', new FormData(this));
});

document.getElementById('formTraslado')?.addEventListener('submit', function(e) {
    e.preventDefault();
    enviarAjaxPresupuesto("{{ route('presupuesto.traslado') }}", 'POST', new FormData(this));
});

document.getElementById('formClonarPeriodo')?.addEventListener('submit', function(e) {
    e.preventDefault();
    enviarAjaxPresupuesto("{{ route('presupuesto.clonar_periodo') }}", 'POST', new FormData(this));
});

document.getElementById('formImportarCSV')?.addEventListener('submit', function(e) {
    e.preventDefault();
    enviarAjaxPresupuesto("{{ route('presupuesto.importar') }}", 'POST', new FormData(this));
});
// =========================================================================
// DRAG & DROP NATIVO PARA MOVER NODOS EN EL ÁRBOL PRESUPUESTARIO
// =========================================================================
let nodoArrastrado = null;

document.querySelectorAll('#tablaArbolPresupuesto tbody tr[draggable="true"]').forEach(tr => {
    tr.addEventListener('dragstart', function(e) {
        // Evitar iniciar arrastre si el clic fue en un botón o dropdown
        if (e.target.closest('button, a, .dropdown-menu')) {
            e.preventDefault();
            return;
        }
        nodoArrastrado = {
            id: parseInt(this.dataset.id),
            nombre: this.dataset.nombre,
            lft: parseInt(this.dataset.lft),
            rgt: parseInt(this.dataset.rgt),
            padre: parseInt(this.dataset.padre)
        };
        this.classList.add('dragging-node');
        document.getElementById('zonaSoltarRaiz')?.classList.remove('d-none');
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', nodoArrastrado.id);
    });

    tr.addEventListener('dragend', function() {
        this.classList.remove('dragging-node');
        document.getElementById('zonaSoltarRaiz')?.classList.add('d-none');
        document.querySelectorAll('.drop-target-valid, .drop-target-invalid').forEach(el => {
            el.classList.remove('drop-target-valid', 'drop-target-invalid');
        });
        nodoArrastrado = null;
    });

    tr.addEventListener('dragover', function(e) {
        if (!nodoArrastrado) return;
        e.preventDefault();

        let targetId  = parseInt(this.dataset.id);
        let targetLft = parseInt(this.dataset.lft);
        let targetRgt = parseInt(this.dataset.rgt);

        // Validar que no se suelte sobre sí mismo ni sobre uno de sus propios hijos
        let esInvalido = (targetId === nodoArrastrado.id) ||
                         (targetLft > nodoArrastrado.lft && targetRgt < nodoArrastrado.rgt);

        this.classList.toggle('drop-target-invalid', esInvalido);
        this.classList.toggle('drop-target-valid', !esInvalido);
    });

    tr.addEventListener('dragleave', function() {
        this.classList.remove('drop-target-valid', 'drop-target-invalid');
    });

    tr.addEventListener('drop', function(e) {
        e.preventDefault();
        if (!nodoArrastrado) return;

        let targetId     = parseInt(this.dataset.id);
        let targetNombre = this.dataset.nombre;
        let targetLft    = parseInt(this.dataset.lft);
        let targetRgt    = parseInt(this.dataset.rgt);

        if (targetId === nodoArrastrado.id || (targetLft > nodoArrastrado.lft && targetRgt < nodoArrastrado.rgt)) {
            return;
        }
        if (targetId === nodoArrastrado.padre) {
            return; // Ya pertenece a este padre
        }

        confirmarMovimientoDrag(nodoArrastrado.id, nodoArrastrado.nombre, targetId, targetNombre);
    });
});

// Zona para soltar en Nivel Raíz
const zonaRaiz = document.getElementById('zonaSoltarRaiz');
if (zonaRaiz) {
    zonaRaiz.addEventListener('dragover', function(e) {
        if (!nodoArrastrado) return;
        e.preventDefault();
        this.classList.add('drop-target-valid');
    });
    zonaRaiz.addEventListener('dragleave', function() {
        this.classList.remove('drop-target-valid');
    });
    zonaRaiz.addEventListener('drop', function(e) {
        e.preventDefault();
        if (!nodoArrastrado || nodoArrastrado.padre === 0) return;
        confirmarMovimientoDrag(nodoArrastrado.id, nodoArrastrado.nombre, '', 'Nivel Raíz (Superior)');
    });
}

function confirmarMovimientoDrag(idOrigen, nombreOrigen, idNuevoPadre, nombreDestino) {
    Swal.fire({
        title: '¿Reubicar partida?',
        html: `Mover <b>${nombreOrigen}</b> dentro de <b>${nombreDestino}</b>`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, mover',
        cancelButtonText: 'Cancelar'
    }).then(r => {
        if (r.isConfirmed) {
            let fd = new FormData();
            fd.append('nuevo_padre_id', idNuevoPadre);
            enviarAjaxPresupuesto(`/presupuesto/nodo/${idOrigen}/mover`, 'POST', fd);
        }
    });
}

</script>
@endpush
