@extends('layouts.app')

@section('title', 'Pólizas Contables y Movimientos Bancarios')

@push('css')
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-4bw+/aepP/YC94hEpVNVgiZdgIC5+VKNBQNGCHeKRQN+PtmoHDEXuppvnDJzQIu9" crossorigin="anonymous">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    .card-saldo-banco {
        border-left: 4px solid #0d6efd;
        transition: transform 0.15s ease;
    }
    .card-saldo-banco:hover {
        transform: translateY(-2px);
    }
    .badge-poliza {
        font-size: 0.75rem;
        letter-spacing: 0.3px;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Encabezado -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-0 fw-bold text-dark">
                <i class="fas fa-book text-primary me-2"></i>Pólizas Contables, Bancos y Compras
            </h3>
            <small class="text-muted">Registro auditado de egresos bancarios, compras de insumos, liquidaciones POS, planillas y partidas de diario</small>
        </div>
        <div class="mt-2 mt-md-0">
@can('crear-foliocontable')
    <button type="button" class="btn btn-primary fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalNuevaPoliza">
        <i class="fas fa-plus-circle me-1"></i> Nueva Póliza Contable
    </button>
@endcan

        </div>
    </div>

    <!-- Tarjetas de Saldos Bancarios y Bóveda -->
    <div class="row g-3 mb-4">
        @forelse($saldosTesorería as $banco)
            @php $saldo = (float) $banco->saldo; @endphp
            <div class="col-xl-3 col-md-4 col-sm-6">
                <div class="card shadow-sm border-0 card-saldo-banco h-100" style="border-left-color: {{ $saldo > 0 ? '#198754' : '#dc3545' }} !important;">
                    <div class="card-body py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small fw-bold">{{ $banco->formula }}</span>
                            <span class="badge {{ $saldo > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                {{ $saldo > 0 ? 'Con Fondos' : 'Sin Saldo' }}
                            </span>
                        </div>
                        <div class="fw-semibold text-dark text-truncate mt-1" title="{{ $banco->nombre }}">
                            {{ $banco->nombre }}
                        </div>
                        <h5 class="mb-0 mt-2 fw-bold {{ $saldo > 0 ? 'text-success' : 'text-danger' }}">
                            Q {{ number_format($saldo, 2) }}
                        </h5>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-warning mb-0 small">
                    No se encontraron cuentas de banco o bóveda (`01.03.%` / `01.01.04`) configuradas en el árbol contable.
                </div>
            </div>
        @endforelse
    </div>

    <!-- Filtros de Búsqueda -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body bg-light py-3">
            <form method="GET" action="{{ route('folios.index') }}" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Desde</label>
                    <input type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Hasta</label>
                    <input type="date" name="fecha_fin" value="{{ request('fecha_fin') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Tipo de Operación</label>
                    <select name="categoria" class="form-select form-select-sm">
                        <option value="">-- Todas las operaciones --</option>
                        <option value="COMPRA_INSUMOS" {{ request('categoria') == 'COMPRA_INSUMOS' ? 'selected' : '' }}>Compra Insumos / Mercadería</option>
                        <option value="PAGO_BANCO" {{ request('categoria') == 'PAGO_BANCO' ? 'selected' : '' }}>Pago / Egreso Bancario</option>
                        <option value="INGRESO_BANCO" {{ request('categoria') == 'INGRESO_BANCO' ? 'selected' : '' }}>Ingreso / Liquidación POS</option>
                        <option value="NOMINA_IMPUESTOS" {{ request('categoria') == 'NOMINA_IMPUESTOS' ? 'selected' : '' }}>Nómina e Impuestos</option>
                        <option value="DIARIO" {{ request('categoria') == 'DIARIO' ? 'selected' : '' }}>Póliza de Diario / Ajuste</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Buscar Folio / Referencia</label>
                    <input type="text" name="buscar" value="{{ request('buscar') }}" class="form-control form-control-sm" placeholder="Ej. #15, Factura, Cheque...">
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm w-100"><i class="fas fa-search me-1"></i>Filtrar</button>
                    <a href="{{ route('folios.index') }}" class="btn btn-outline-secondary btn-sm" title="Limpiar"><i class="fas fa-undo"></i></a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabla Histórica de Pólizas -->
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Folio</th>
                            <th>Fecha Contable</th>
                            <th>Categoría / Origen</th>
                            <th>Comprobante</th>
                            <th>Descripción y Referencia</th>
                            <th class="text-end">Debe (Q)</th>
                            <th class="text-end">Haber (Q)</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($folios as $f)
                            <tr>
                                <td class="ps-3 fw-bold text-primary">#{{ $f->idFolio }}</td>
                                <td class="small">{{ \Carbon\Carbon::parse($f->FechaContabilizacion)->format('d/m/Y H:i') }}</td>
                                <td>
                                    <span class="badge bg-secondary-subtle text-dark border badge-poliza">
                                        {{ $f->cabecera }}
                                    </span>
                                    @if($f->idOrigen > 0)
                                        <span class="badge bg-info-subtle text-info border badge-poliza">Turno #{{ $f->idOrigen }}</span>
                                    @endif
                                </td>
                                <td class="small">{{ $f->tipo_comprobante ?? 'Folio Libre (Manual)' }}</td>
                                <td class="small">{{ $f->descripcion }}</td>
                                <td class="text-end fw-semibold">Q {{ number_format($f->total_debe, 2) }}</td>
                                <td class="text-end fw-semibold">Q {{ number_format($f->total_haber, 2) }}</td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-ver-poliza" data-id="{{ $f->idFolio }}" title="Ver Partidas">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="{{ route('folios.imprimir', $f->idFolio) }}" target="_blank" class="btn btn-sm btn-outline-dark" title="Imprimir Voucher">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    @if(!str_contains($f->descripcion, '[ANULADA') && $f->cabecera !== 'REVERSION' && (int)$f->idOrigen === 0)
                                        @canany(['revertir-foliocontable', 'anular-foliocontable'])
                                            @if(!str_contains($f->descripcion, '[ANULADA') && $f->cabecera !== 'REVERSION' && (int)$f->idOrigen === 0)
                                                <button type="button" class="btn btn-sm btn-outline-danger btn-anular-poliza" data-id="{{ $f->idFolio }}" title="Revertir Póliza">
                                                    <i class="fas fa-ban"></i>
                                                </button>
                                            @endif
                                        @endcanany
                                    @endif

                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">No hay pólizas contables registradas con los filtros actuales.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($folios->hasPages())
            <div class="card-footer bg-white">
                {{ $folios->links() }}
            </div>
        @endif
    </div>
</div>

<!-- MODAL: NUEVA PÓLIZA CONTABLE -->
<div class="modal fade" id="modalNuevaPoliza" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">
                    <i class="fas fa-file-invoice-dollar me-2"></i>Registrar Póliza Contable / Operación Bancaria
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <form id="formNuevaPoliza">
                @csrf
                <div class="modal-body bg-light">
                    <!-- Cabecera del Documento -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold small">Fecha Contable *</label>
                            <input type="date" name="fecha_contable" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Tipo de Operación *</label>
                            <select name="categoria_operacion" id="categoria_operacion" class="form-select" required>
                                <option value="COMPRA_INSUMOS">Compra de Insumos / Mercadería</option>
                                <option value="PAGO_BANCO">Pago a Proveedor / Egreso Bancario</option>
                                <option value="INGRESO_BANCO">Ingreso Bancario / Liquidación POS</option>
                                <option value="NOMINA_IMPUESTOS">Nómina, IGSS e Impuestos</option>
                                <option value="DIARIO">Póliza de Diario / Ajuste</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold small">Documento Referencia (Factura FEL / Cheque / Transferencia)</label>
                            <input type="text" name="referencia" class="form-control" placeholder="Ej. Factura FEL A-4521 / Cheque #104">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-bold small">Monto Total Documento (Q.) *</label>
                            <input type="number" step="0.01" min="0.01" id="montoTotalPoliza" class="form-control fw-bold text-primary" placeholder="0.00">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold small">Concepto / Glosa Contable *</label>
                            <input type="text" name="descripcion" class="form-control" placeholder="Ej. Compra de papelería e insumos de limpieza pagado con transferencia" required>
                        </div>
                    </div>

                    <!-- Estructura de Partida Doble -->
                    <div class="p-3 bg-white border rounded shadow-sm">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold text-dark mb-0">📑 Distribución de Partida Doble</h6>
                            <div>
                                <label class="me-3 small fw-semibold"><input type="radio" name="TipoFolio" value="A" checked class="radio-modo-poliza"> Automático (A)</label>
                                <label class="me-3 small fw-semibold"><input type="radio" name="TipoFolio" value="M" class="radio-modo-poliza"> Manual (M)</label>
                                <label class="small fw-semibold"><input type="radio" name="TipoFolio" value="F" class="radio-modo-poliza"> Folio Libre (F)</label>
                            </div>
                        </div>

                        <div id="boxPlantillaPoliza" class="mb-3">
                            <select name="comprobante_id" id="selectComprobantePoliza" class="form-select">
                                <option value="">-- Seleccione Plantilla de Comprobante Contable --</option>
                                @foreach($comprobantes as $comp)
                                    <option value="{{ $comp->id }}">{{ $comp->tipo_comprobante }} {{ $comp->ClaveVista ? "[{$comp->ClaveVista}]" : '' }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="boxAgregarLineaLibre" class="mb-2 d-none">
                            <button type="button" id="btnAgregarLineaPoliza" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-plus me-1"></i> Agregar Cuenta Contable
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle mb-0" id="tablaPartidasPoliza">
                                <thead class="table-primary">
                                    <tr>
                                        <th>Cuenta Contable</th>
                                        <th style="width: 150px;">Monto (Q)</th>
                                        <th style="width: 110px;">Lado</th>
                                        <th style="width: 50px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyPartidasPoliza"></tbody>
                                <tfoot class="table-light fw-bold">
                                    <tr>
                                        <td class="text-end">Totales Partida Doble:</td>
                                        <td colspan="3">
                                            <span class="me-3 text-primary">Debe: Q <span id="spanTotalDebe">0.00</span></span>
                                            <span class="me-3 text-dark">Haber: Q <span id="spanTotalHaber">0.00</span></span>
                                            <span id="badgeCuadrePoliza" class="badge bg-secondary">Sin movimientos</span>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white d-flex justify-content-between">
                    <small id="mensajeErrorPoliza" class="text-danger fw-bold"></small>
                    <div>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" id="btnGuardarPoliza" class="btn btn-success fw-bold" disabled>
                            <i class="fas fa-check-circle me-1"></i> Contabilizar Póliza
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL: VER DETALLE DE PÓLIZA -->
<div class="modal fade" id="modalVerPoliza" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title" id="tituloModalVerPoliza">Detalle de Póliza</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="cuerpoModalVerPoliza"></div>
            <div class="modal-footer">
                <a href="#" id="btnImprimirDesdeModal" target="_blank" class="btn btn-primary"><i class="fas fa-print me-1"></i> Imprimir Voucher</a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script>
const CATALOGO_CUENTAS = @json($cuentas);

$(document).ready(function() {

    // 1. Cambiar entre Automático (A), Manual (M) y Folio Libre (F)
    $(document).on('change', '.radio-modo-poliza', function() {
        let modo = $(this).val();
        $('#tbodyPartidasPoliza').empty();

        if (modo === 'F') {
            $('#boxPlantillaPoliza').addClass('d-none');
            $('#selectComprobantePoliza').val('');
            $('#boxAgregarLineaLibre').removeClass('d-none');
            agregarFilaFolioLibre('D');
            agregarFilaFolioLibre('H');
        } else {
            $('#boxPlantillaPoliza').removeClass('d-none');
            $('#boxAgregarLineaLibre').addClass('d-none');
            if ($('#selectComprobantePoliza').val()) {
                $('#selectComprobantePoliza').trigger('change');
            }
        }
        recalcularTotalesPoliza();
    });

    // 2. Cargar estructura al seleccionar Comprobante Contable
    $('#selectComprobantePoliza').on('change', function() {
        let compId = $(this).val();
        let modo = $('.radio-modo-poliza:checked').val() || 'A';
        if (!compId || modo === 'F') return;

        $.post("{{ route('detallecomprobante.obtener') }}", {
            idcomprobante: compId,
            _token: "{{ csrf_token() }}"
        }, function(res) {
            let lista = Array.isArray(res) ? res : (res.detalles || []);
            let tbody = $('#tbodyPartidasPoliza');
            tbody.empty();

            let readonlyAttr = (modo === 'A') ? 'readonly' : '';

            lista.forEach(det => {
                let saldo = parseFloat(det.saldo_disponible || 0);
                let codigo = det.codigo_cuenta || '';
                let esActivoLiquido = codigo.startsWith('01.01.') || codigo.startsWith('01.03.');
                let saldoFmt = saldo.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

                let htmlDisp = esActivoLiquido
                    ? `<small class="d-block ${saldo > 0 ? 'text-success' : 'text-danger'} fw-semibold" style="font-size: 0.75rem;">Monto disponible: Q ${saldoFmt}</small>`
                    : '';

                tbody.append(`
                    <tr data-formula="${det.formula || 'A'}" data-saldo="${saldo}" data-liquido="${esActivoLiquido ? 1 : 0}">
                        <td>
                            <input type="hidden" name="arrayidcuenta[]" value="${det.idcuentacontable}">
                            <div class="fw-semibold">${codigo} - ${det.nombre}</div>
                            ${htmlDisp}
                        </td>
                        <td>
                            <input type="number" step="0.01" name="arraymonto[]" class="form-control form-control-sm text-end input-partida-monto" value="0.00" ${readonlyAttr} required>
                        </td>
                        <td>
                            <input type="text" name="arraytipomovimiento[]" class="form-control form-control-sm text-center fw-bold input-partida-lado" value="${det.Naturaleza}" readonly>
                        </td>
                        <td></td>
                    </tr>
                `);
            });

            aplicarFormulasAutomáticas();
        });
    });

    // 3. Evaluar fórmulas (ej. A, A/1.12, (A/1.12)*12%) cuando cambia el monto total
    $('#montoTotalPoliza').on('input', function() {
        aplicarFormulasAutomáticas();
    });

    function aplicarFormulasAutomáticas() {
        let modo = $('.radio-modo-poliza:checked').val() || 'A';
        let montoBase = parseFloat($('#montoTotalPoliza').val() || 0);

        if (modo === 'A') {
            $('#tbodyPartidasPoliza tr').each(function() {
                let formula = ($(this).data('formula') || 'A').toString().trim();
                let resultado = montoBase;

                if (formula !== 'A' && montoBase > 0) {
                    try {
                        let expr = formula.replace(/A/g, montoBase).replace(/(\d+(\.\d+)?)%/g, '($1/100)');
                        resultado = Function('"use strict";return (' + expr + ')')();
                    } catch (e) {
                        resultado = montoBase;
                    }
                }
                $(this).find('.input-partida-monto').val(resultado.toFixed(2));
            });
        }
        recalcularTotalesPoliza();
    }

    // 4. Agregar fila manual en modo Folio Libre (F)
    $('#btnAgregarLineaPoliza').on('click', function() {
        agregarFilaFolioLibre('D');
    });

    function agregarFilaFolioLibre(ladoDefault = 'D') {
        let options = '<option value="">-- Seleccione cuenta contable --</option>';
        CATALOGO_CUENTAS.forEach(c => {
            let saldo = parseFloat(c.saldo || 0);
            let esLiquido = c.formula.startsWith('01.01.') || c.formula.startsWith('01.03.');
            let infoSaldo = esLiquido ? ` [Disp: Q ${saldo.toFixed(2)}]` : '';
            options += `<option value="${c.id}" data-saldo="${saldo}" data-liquido="${esLiquido ? 1 : 0}">${c.formula} - ${c.nombre}${infoSaldo}</option>`;
        });

        $('#tbodyPartidasPoliza').append(`
            <tr data-saldo="0" data-liquido="0">
                <td>
                    <select name="arrayidcuenta[]" class="form-select form-select-sm select-cuenta-libre" required>
                        ${options}
                    </select>
                    <small class="d-block fw-semibold info-saldo-libre" style="font-size: 0.75rem;"></small>
                </td>
                <td>
                    <input type="number" step="0.01" min="0.01" name="arraymonto[]" class="form-control form-control-sm text-end input-partida-monto" value="0.00" required>
                </td>
                <td>
                    <select name="arraytipomovimiento[]" class="form-select form-select-sm fw-bold input-partida-lado">
                        <option value="D" ${ladoDefault === 'D' ? 'selected' : ''}>D (Debe)</option>
                        <option value="H" ${ladoDefault === 'H' ? 'selected' : ''}>H (Haber)</option>
                    </select>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger btn-quitar-fila"><i class="fas fa-times"></i></button>
                </td>
            </tr>
        `);
    }

    $(document).on('change', '.select-cuenta-libre', function() {
        let $opt = $(this).find('option:selected');
        let $tr = $(this).closest('tr');
        let saldo = parseFloat($opt.data('saldo') || 0);
        let esLiquido = $opt.data('liquido') == 1;

        $tr.data('saldo', saldo);
        $tr.data('liquido', esLiquido ? 1 : 0);

        let $info = $tr.find('.info-saldo-libre');
        if (esLiquido) {
            let fmt = saldo.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            $info.removeClass('text-success text-danger')
                 .addClass(saldo > 0 ? 'text-success' : 'text-danger')
                 .text(`Monto disponible: Q ${fmt}`);
        } else {
            $info.text('');
        }
        recalcularTotalesPoliza();
    });

    $(document).on('click', '.btn-quitar-fila', function() {
        $(this).closest('tr').remove();
        recalcularTotalesPoliza();
    });

    $(document).on('input change', '.input-partida-monto, .input-partida-lado', function() {
        recalcularTotalesPoliza();
    });

    // 5. Validación en tiempo real de Partida Doble y Sobregiros Bancarios
    function recalcularTotalesPoliza() {
        let debe = 0;
        let haber = 0;
        let haySobregiro = false;
        let salidasAcumuladas = {};
        let infoCuentas = {};

        $('#tbodyPartidasPoliza tr').each(function() {
            let $tr = $(this);
            let lado = ($tr.find('.input-partida-lado').val() || '').toUpperCase();
            let $inputMonto = $tr.find('.input-partida-monto');
            let monto = parseFloat($inputMonto.val() || 0);
            let idCuenta = $tr.find('[name="arrayidcuenta[]"]').val();
            let saldo = parseFloat($tr.data('saldo') || 0);
            let esLiquido = $tr.data('liquido') == 1;

            $inputMonto.removeClass('is-invalid');

            if (lado === 'D') {
                debe += monto;
            } else if (lado === 'H') {
                haber += monto;
                if (idCuenta && esLiquido) {
                    salidasAcumuladas[idCuenta] = (salidasAcumuladas[idCuenta] || 0) + monto;
                    infoCuentas[idCuenta] = { saldo: saldo, tr: $tr };
                }
            }
        });

        // Verificar sobregiros acumulados
        Object.keys(salidasAcumuladas).forEach(id => {
            if (salidasAcumuladas[id] > infoCuentas[id].saldo + 0.001) {
                haySobregiro = true;
                infoCuentas[id].tr.find('.input-partida-monto').addClass('is-invalid');
            }
        });

        debe = Math.round(debe * 100) / 100;
        haber = Math.round(haber * 100) / 100;
        let diferencia = Math.round((debe - haber) * 100) / 100;

        $('#spanTotalDebe').text(debe.toFixed(2));
        $('#spanTotalHaber').text(haber.toFixed(2));

        let $badge = $('#badgeCuadrePoliza');
        let $msgError = $('#mensajeErrorPoliza');
        let $btnGuardar = $('#btnGuardarPoliza');

        if (debe <= 0 && haber <= 0) {
            $badge.className = 'badge bg-secondary';
            $badge.text('Ingrese montos');
            $msgError.text('');
            $btnGuardar.prop('disabled', true);
            return;
        }

        if (haySobregiro) {
            $badge.className = 'badge bg-danger';
            $badge.text('Fondos Insuficientes');
            $msgError.text('Una o más cuentas bancarias/efectivo superan su monto disponible.');
            $btnGuardar.prop('disabled', true);
        } else if (Math.abs(diferencia) > 0.009) {
            $badge.className = 'badge bg-warning text-dark';
            $badge.text(`Descuadre: Q ${diferencia.toFixed(2)}`);
            $msgError.text('La suma del Debe y el Haber debe ser exactamente igual.');
            $btnGuardar.prop('disabled', true);
        } else {
            $badge.className = 'badge bg-success';
            $badge.text('Partida Cuadrada ✓');
            $msgError.text('');
            $btnGuardar.prop('disabled', false);
        }
    }

    // 6. Envío AJAX del formulario
    $('#formNuevaPoliza').on('submit', function(e) {
        e.preventDefault();
        let $btn = $('#btnGuardarPoliza');
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Contabilizando...');

        $.ajax({
            url: "{{ route('folios.store') }}",
            method: "POST",
            data: $(this).serialize(),
            success: function(res) {
                Swal.fire('¡Contabilizado!', res.message, 'success').then(() => {
                    location.reload();
                });
            },
            error: function(xhr) {
                let msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Error al procesar la póliza.';
                Swal.fire('Error de Validación', msg, 'error');
                $btn.prop('disabled', false).html('<i class="fas fa-check-circle me-1"></i> Contabilizar Póliza');
            }
        });
    });

    $(document).on('click', '.btn-anular-poliza', function() {
    let idFolio = $(this).data('id');

    Swal.fire({
        title: `¿Revertir Póliza #${idFolio}?`,
        text: 'Se generará una contrapartida contable exacta (Debe <-> Haber) sin borrar el registro histórico.',
        input: 'text',
        inputPlaceholder: 'Escribe el motivo de la anulación...',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        confirmButtonText: 'Sí, generar reversión',
        cancelButtonText: 'Cancelar',
        inputValidator: (value) => {
            if (!value || value.trim().length < 5) {
                return 'Debes ingresar un motivo válido (mínimo 5 caracteres).';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            $.post(`/contabilidad/polizas/${idFolio}/anular`, {
                _token: "{{ csrf_token() }}",
                motivo_anulacion: result.value
            }, function(res) {
                Swal.fire('Póliza Revertida', res.message, 'success').then(() => location.reload());
            }).fail(function(xhr) {
                let msg = xhr.responseJSON ? xhr.responseJSON.message : 'No se pudo revertir la póliza.';
                Swal.fire('Error', msg, 'error');
            });
        }
    });
});


    // 7. Visor rápido de Póliza Contable
    $(document).on('click', '.btn-ver-poliza', function() {
        let id = $(this).data('id');
        $.get(`/contabilidad/polizas/${id}`, function(res) {
            let f = res.folio;
            $('#tituloModalVerPoliza').text(`Póliza Contable #${f.idFolio} — ${f.cabecera}`);
            $('#btnImprimirDesdeModal').attr('href', `/contabilidad/polizas/${f.idFolio}/imprimir`);

            let rows = '';
            let sumD = 0, sumH = 0;
            res.detalles.forEach(d => {
                let m = parseFloat(d.Monto);
                if (d.Naturaleza === 'D') sumD += m; else sumH += m;
                rows += `
                    <tr>
                        <td>${d.codigo}</td>
                        <td>${d.cuenta}</td>
                        <td class="text-end">${d.Naturaleza === 'D' ? 'Q ' + m.toFixed(2) : ''}</td>
                        <td class="text-end">${d.Naturaleza === 'H' ? 'Q ' + m.toFixed(2) : ''}</td>
                    </tr>`;
            });

            $('#cuerpoModalVerPoliza').html(`
                <div class="mb-3 small">
                    <strong>Fecha:</strong> ${f.FechaContabilizacion} | <strong>Comprobante:</strong> ${f.tipo_comprobante || 'Folio Libre'}<br>
                    <strong>Descripción:</strong> ${f.descripcion}
                </div>
                <table class="table table-bordered table-sm mb-0">
                    <thead class="table-light">
                        <tr><th>Código</th><th>Cuenta Contable</th><th class="text-end">Debe</th><th class="text-end">Haber</th></tr>
                    </thead>
                    <tbody>${rows}</tbody>
                    <tfoot class="fw-bold table-light">
                        <tr><td colspan="2" class="text-end">TOTALES</td><td class="text-end">Q ${sumD.toFixed(2)}</td><td class="text-end">Q ${sumH.toFixed(2)}</td></tr>
                    </tfoot>
                </table>
            `);

            new bootstrap.Modal(document.getElementById('modalVerPoliza')).show();
        });
    });
});
</script>
@endpush
