@extends('layouts.app')

@section('title', 'Configurar Plan, Perfiles y Permisos')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fas fa-layer-group text-primary me-2"></i>Configurador de Plan, Perfiles y Permisos — {{ $tienda->Nombre ?? '' }}
            </h3>
            <small class="text-muted">Todo Plan Base incluye <strong>1 Gerencial + 1 Administrativo + 1 Operativo</strong>. Agrega módulos y usuarios extra según tu operación.</small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('saas.planes.auditoria.csv', $tienda->idTienda) }}" class="btn btn-success btn-sm fw-bold shadow-sm">
                <i class="fas fa-file-excel me-1"></i> Exportar Matriz Roles/Permisos (CSV)
            </a>
            <a href="{{ route('suscripcion.cliente') }}" class="btn btn-outline-secondary btn-sm fw-bold">
                <i class="fas fa-arrow-left me-1"></i> Volver
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('saas.planes.guardar') }}" id="formConfigurarPlan">
        @csrf
        <div class="row g-4 mb-4">
            <!-- COLUMNA IZQUIERDA (8 COL): PLANES BASE, MÓDULOS Y PERFILES -->
            <div class="col-lg-8">
                <!-- PASO 1: PLANES BASE (SELECCIÓN MÚLTIPLE) -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-sitemap text-warning me-1"></i> 1. Elige uno o varios Planes Base (Incluyen 3 Usuarios: Gerencial, Admin y Operativo)</span>
                        <span class="badge bg-info text-dark">Multi-Selección</span>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            @forelse($raices as $raiz)
                                @php $activa = in_array($raiz->id, $raicesSeleccionadasIds); @endphp
                                <div class="col-md-6">
                                    <div class="card h-100 border-2 card-raiz {{ $activa ? 'border-primary bg-primary bg-opacity-10' : 'border-light' }}"
                                         style="cursor: pointer;"
                                         onclick="toggleTarjetaRaiz({{ $raiz->id }}, event)">
                                        <div class="card-body p-3">
                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input chk-raiz"
                                                           type="checkbox"
                                                           name="raices_ids[]"
                                                           value="{{ $raiz->id }}"
                                                           id="raiz_chk_{{ $raiz->id }}"
                                                           data-nombre="{{ $raiz->nombre }}"
                                                           data-precio="{{ (float) $raiz->precio_usd }}"
                                                           data-min-combo="{{ (int) ($raiz->min_items_combo ?? 2) }}"
                                                           {{ $activa ? 'checked' : '' }}
                                                           onchange="actualizarRamasActivas()">
                                                    <label class="form-check-label fw-bold text-dark" for="raiz_chk_{{ $raiz->id }}">
                                                        {{ $raiz->nombre }}
                                                    </label>
                                                </div>
                                                <span class="badge bg-primary fs-6 text-nowrap">${{ number_format($raiz->precio_usd, 2) }}</span>
                                            </div>
                                            <p class="small text-muted mb-0 ms-4">{{ $raiz->descripcion ?: 'Plan base operativo.' }}</p>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-12">
                                    <div class="alert alert-warning small mb-0">Aún no hay planes publicados en el preciario.</div>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- PASO 2: MÓDULOS FUNCIONALES Y PERFILES DE USUARIO ADICIONALES -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white fw-bold py-2 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span><i class="fas fa-puzzle-piece text-primary me-1"></i> 2. Módulos Adicionales y Licencias por Perfil</span>
                        <div class="d-flex align-items-center gap-2">
                            <input type="text" id="filtroModulos" class="form-control form-control-sm" placeholder="Filtrar..." onkeyup="filtrarModulosVisibles()">
                            <span id="badgeEstadoCombo" class="badge bg-secondary text-nowrap">Tarifa Individual</span>
                        </div>
                    </div>
                    <div class="card-body">
                        @foreach($raices as $raiz)
                            @php
                                $hijos    = $hijosPorPadre[$raiz->id] ?? collect();
                                $modulos  = $hijos->where('tipo_nodo', '!=', 'PERFIL');
                                $perfiles = $hijos->where('tipo_nodo', 'PERFIL');
                                $activa   = in_array($raiz->id, $raicesSeleccionadasIds);
                            @endphp
                            <div class="grupo-addons mb-4 {{ $activa ? '' : 'd-none' }}" id="grupo-addons-{{ $raiz->id }}">
                                <div class="d-flex justify-content-between align-items-center bg-light px-3 py-2 rounded border mb-2">
                                    <span class="fw-bold text-primary small text-uppercase">
                                        <i class="fas fa-folder-open me-1"></i> Rama: {{ $raiz->nombre }}
                                    </span>
                                    @if($modulos->isNotEmpty())
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" onclick="marcarTodosRama({{ $raiz->id }})">
                                            <i class="fas fa-check-double me-1"></i> Marcar todos los módulos
                                        </button>
                                    @endif
                                </div>

                                <!-- SUB-BLOQUE A: MÓDULOS FUNCIONALES (CON DESCUENTO EN COMBO) -->
                                @foreach($modulos as $hijo)
                                    @php
                                        $itemGuardado = $seleccionActual->get($hijo->id);
                                        $estaMarcado  = $hijo->es_obligatorio || !is_null($itemGuardado);
                                        $precioInd    = (float) $hijo->precio_usd;
                                        $precioCombo  = !is_null($hijo->precio_combo_usd) ? (float) $hijo->precio_combo_usd : $precioInd;
                                    @endphp
                                    <div class="border rounded p-2 px-3 mb-2 fila-addon {{ $estaMarcado ? 'border-primary bg-light' : '' }}" data-raiz="{{ $raiz->id }}" data-tipo="MODULO">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            <div class="flex-grow-1">
                                                <div class="form-check">
                                                    <input class="form-check-input chk-addon"
                                                           type="checkbox"
                                                           name="addons[]"
                                                           value="{{ $hijo->id }}"
                                                           id="addon_{{ $hijo->id }}"
                                                           data-id="{{ $hijo->id }}"
                                                           data-tipo="MODULO"
                                                           data-nombre="{{ $hijo->nombre }}"
                                                           data-precio-ind="{{ $precioInd }}"
                                                           data-precio-combo="{{ $precioCombo }}"
                                                           {{ $estaMarcado ? 'checked' : '' }}
                                                           {{ $hijo->es_obligatorio ? 'disabled' : '' }}
                                                           onchange="recalcularTotalUsd()">
                                                    @if($hijo->es_obligatorio)
                                                        <input type="hidden" name="addons[]" value="{{ $hijo->id }}">
                                                    @endif
                                                    <label class="form-check-label fw-bold text-dark" for="addon_{{ $hijo->id }}">
                                                        {{ $hijo->nombre }}
                                                    </label>
                                                </div>
                                                <small class="text-muted d-block ms-4">{{ $hijo->descripcion }}</small>
                                            </div>

                                            <div class="text-end" style="min-width: 125px;">
                                                <div class="fw-bold text-primary" id="precio_item_{{ $hijo->id }}">${{ number_format($precioInd, 2) }} USD</div>
                                                @if($precioCombo < $precioInd)
                                                    <small class="text-success d-block">Combo: <strong>${{ number_format($precioCombo, 2) }}</strong></small>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach

                                <!-- SUB-BLOQUE B: LICENCIAS DE USUARIO EXTRA POR PERFIL (TARIFA FIJA POR VOLUMEN) -->
                                @if($perfiles->isNotEmpty())
                                    <div class="mt-3 mb-1 small fw-bold text-dark">
                                        <i class="fas fa-users-cog text-success me-1"></i> Usuarios Adicionales por Perfil (Opcional — ya incluye 1 de cada perfil base):
                                    </div>
                                    <div class="row g-2">
                                        @foreach($perfiles as $perf)
                                            @php
                                                $itemPerf = $seleccionActual->get($perf->id);
                                                $cantPerf = $itemPerf ? (int) $itemPerf->cantidad : 0;
                                                $pIndPerf = (float) $perf->precio_usd;
                                            @endphp
                                            <div class="col-md-6 fila-addon" data-raiz="{{ $raiz->id }}" data-tipo="PERFIL">
                                                <div class="border rounded p-2 h-100 {{ $cantPerf > 0 ? 'border-success bg-success bg-opacity-10' : 'bg-white' }}">
                                                    <div class="d-flex justify-content-between align-items-start gap-1">
                                                        <div>
                                                            <span class="badge bg-dark mb-1">{{ $perf->perfil_destino }}</span>
                                                            <div class="fw-bold small text-dark">{{ $perf->nombre }}</div>
                                                            <small class="text-muted d-block" style="font-size: 11px;">{{ $perf->descripcion }}</small>
                                                        </div>
                                                        <div style="width: 72px;" class="text-end">
                                                            <label class="small text-muted d-block mb-0" style="font-size: 10px;">Extra:</label>
                                                            <input type="number"
                                                                   name="cantidades[{{ $perf->id }}]"
                                                                   value="{{ $cantPerf }}"
                                                                   min="0"
                                                                   max="500"
                                                                   class="form-control form-control-sm text-center fw-bold input-perfil-cant"
                                                                   data-id="{{ $perf->id }}"
                                                                   data-nombre="{{ $perf->nombre }}"
                                                                   data-precio-ind="{{ $pIndPerf }}"
                                                                   onchange="recalcularTotalUsd()"
                                                                   onkeyup="recalcularTotalUsd()">
                                                        </div>
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-center mt-1 pt-1 border-top small">
                                                        <span class="text-muted">Tarifa c/u:</span>
                                                        <span class="fw-bold text-primary" id="precio_item_{{ $perf->id }}">${{ number_format($pIndPerf, 2) }} USD</span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach

                        <div id="avisoSinRama" class="alert alert-warning small d-none mb-0">
                            Selecciona al menos un Plan Base arriba para configurar sus módulos y usuarios.
                        </div>
                    </div>
                </div>
                <!-- PASO 3: AUDITORÍA VISUAL DE COBERTURA DE PERMISOS (VERDE VS ROJO) -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-dark text-white fw-bold py-2 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span><i class="fas fa-shield-alt text-warning me-1"></i> 3. Auditoría de Permisos Contratados vs. Roles Asignados</span>
                        <div class="d-flex gap-2 small">
                            <span class="badge bg-success">Asignados: {{ $auditoriaPermisos['total_asignados'] }}</span>
                            <span class="badge bg-danger">Sin Asignar: {{ $auditoriaPermisos['total_faltantes'] }}</span>
                        </div>
                    </div>
                    <div class="card-body">
                        @if($auditoriaPermisos['total_contratados'] > 0)
                            <p class="small text-muted mb-2">
                                <span class="badge bg-success">Verde</span> = Permiso cubierto (indica entre paréntesis en qué roles de tu tienda está asignado).
                                <span class="badge bg-danger">Rojo</span> = Permiso contratado en tu plan que aún no está asignado a ningún rol.
                            </p>
                            <div class="d-flex flex-wrap gap-1">
                                @foreach($auditoriaPermisos['detalle'] as $permItem)
                                    @if($permItem['asignado'])
                                        <span class="badge bg-success-subtle text-success border border-success px-2 py-1">
                                            <i class="fas fa-check-circle me-1"></i>{{ $permItem['etiqueta'] }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger text-white px-2 py-1">
                                            <i class="fas fa-exclamation-circle me-1"></i>{{ $permItem['etiqueta'] }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <div class="text-muted small">Guarda tu plan para generar automáticamente tus roles y auditar la cobertura de permisos.</div>
                        @endif
                    </div>
                </div>

                <!-- PASO 4: USUARIOS ACTIVOS ACTUALES (status = 1) Y CUPOS DISPONIBLES -->
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-bold py-2 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span><i class="fas fa-user-check text-success me-1"></i> 4. Usuarios Activos en la Organización (Solo cuentan usuarios activos)</span>
                        <div>
                            <span class="badge bg-primary">Activos: {{ $resumenUsuarios['activos'] }} / {{ $resumenUsuarios['cupo_total'] }}</span>
                            <span class="badge bg-success">Disponibles: {{ $resumenUsuarios['disponibles'] }}</span>
                        </div>
                    </div>
                    <div class="card-body pb-2">
                        <div class="d-flex flex-wrap gap-2 mb-3 small">
                            @foreach($resumenUsuarios['cupos_por_perfil'] as $perfNombre => $cantCupo)
                                @if($cantCupo > 0)
                                    <span class="badge bg-light text-dark border">
                                        {{ $perfNombre }}: <strong>{{ $cantCupo }}</strong> cupo(s)
                                    </span>
                                @endif
                            @endforeach
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Usuario Activo</th>
                                        <th>Correo</th>
                                        <th>Rol(es) Asignado(s)</th>
                                        <th>Tiendas con Acceso</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($resumenUsuarios['usuarios'] as $u)
                                        <tr>
                                            <td class="fw-bold">
                                                {{ $u->name }}
                                                @if($u->total_tiendas > 1)
                                                    <span class="badge bg-warning text-dark ms-1">SuperUsuario Corporativo</span>
                                                @endif
                                            </td>
                                            <td>{{ $u->email }}</td>
                                            <td>{{ $u->roles_asignados ?: 'Sin rol asignado' }}</td>
                                            <td><small class="text-muted">{{ $u->tiendas_acceso }}</small></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="text-center text-muted py-3">No hay usuarios activos registrados en esta tienda.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- COLUMNA DERECHA (4 COL): RESUMEN EN VIVO DE FACTURACIÓN MENSUAL (USD) -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                    <div class="card-header bg-primary text-white fw-bold py-2">
                        <i class="fas fa-receipt me-1"></i> Resumen de Facturación Mensual
                    </div>
                    <div class="card-body">
                        <ul class="list-group list-group-flush small mb-3" id="listaResumenUsd"></ul>

                        <div id="alertaAhorroCombo" class="alert alert-success py-2 px-3 small d-none">
                            <i class="fas fa-piggy-bank me-1"></i> <strong>¡Descuento Combo Activo en Módulos!</strong><br>
                            Ahorras <strong id="montoAhorroUsd">$0.00 USD</strong> al mes en tus módulos adicionales.
                        </div>

                        <div id="alertaFaltaParaCombo" class="alert alert-info py-2 px-3 small d-none">
                            <i class="fas fa-lightbulb me-1"></i> Agrega <strong id="faltanItemsCombo">1</strong> módulo(s) adicional(es) más para activar los <strong>precios rebajados en combo</strong>.
                        </div>

                        <div class="p-3 rounded bg-light border text-center mb-3">
                            <span class="small fw-bold text-muted text-uppercase d-block">Total Mensual Estimado</span>
                            <h2 class="fw-bold text-success my-1" id="totalMensualUsd">$0.00 USD</h2>
                            <small class="text-muted d-block">Incluye 3 usuarios base (1 Gerencial + 1 Admin + 1 Operativo)</small>
                        </div>

                        <button type="submit" id="btnGuardarPlan" class="btn btn-primary w-100 fw-bold py-2 shadow-sm">
                            <i class="fas fa-check-circle me-1"></i> Guardar Plan y Distribuir Roles
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('js')
<script>
function toggleTarjetaRaiz(raizId, event) {
    if (event.target.tagName === 'INPUT' || event.target.tagName === 'LABEL') return;
    const chk = document.getElementById('raiz_chk_' + raizId);
    if (chk) {
        chk.checked = !chk.checked;
        actualizarRamasActivas();
    }
}

function marcarTodosRama(raizId) {
    const grupo = document.getElementById('grupo-addons-' + raizId);
    if (!grupo) return;
    grupo.querySelectorAll('.chk-addon:not(:disabled)').forEach(chk => chk.checked = true);
    recalcularTotalUsd();
}

function filtrarModulosVisibles() {
    const q = (document.getElementById('filtroModulos').value || '').toLowerCase().trim();
    document.querySelectorAll('.fila-addon').forEach(fila => {
        fila.style.display = fila.innerText.toLowerCase().includes(q) ? '' : 'none';
    });
}

function actualizarRamasActivas() {
    const checksRaiz = Array.from(document.querySelectorAll('.chk-raiz'));
    let algunaActiva = false;

    checksRaiz.forEach(chk => {
        const card  = chk.closest('.card-raiz');
        const grupo = document.getElementById('grupo-addons-' + chk.value);

        if (chk.checked) {
            algunaActiva = true;
            card.classList.remove('border-light');
            card.classList.add('border-primary', 'bg-primary', 'bg-opacity-10');
            if (grupo) grupo.classList.remove('d-none');
        } else {
            card.classList.remove('border-primary', 'bg-primary', 'bg-opacity-10');
            card.classList.add('border-light');
            if (grupo) grupo.classList.add('d-none');
        }
    });

    document.getElementById('avisoSinRama').classList.toggle('d-none', algunaActiva);
    document.getElementById('btnGuardarPlan').disabled = !algunaActiva;

    recalcularTotalUsd();
}

function recalcularTotalUsd() {
    const raicesActivas = Array.from(document.querySelectorAll('.chk-raiz:checked'));
    const lista = document.getElementById('listaResumenUsd');
    lista.innerHTML = '';

    let totalSinDescuento = 0;
    let totalFinalUsd     = 0;
    let minComboGlobal    = 2;
    const idsRaicesActivas = [];

    raicesActivas.forEach(r => {
        const pRaiz = parseFloat(r.dataset.precio) || 0;
        minComboGlobal = Math.min(minComboGlobal, parseInt(r.dataset.minCombo) || 2);
        idsRaicesActivas.push(r.value);

        totalSinDescuento += pRaiz;
        totalFinalUsd     += pRaiz;

        lista.innerHTML += `
            <li class="list-group-item d-flex justify-content-between align-items-center px-0 bg-light">
                <span><strong class="text-primary">Plan Base:</strong> ${r.dataset.nombre}</span>
                <span class="fw-bold">$${pRaiz.toFixed(2)}</span>
            </li>
        `;
    });

    const modulosVisibles  = [];
    const perfilesVisibles = [];

    idsRaicesActivas.forEach(rId => {
        const grupo = document.getElementById('grupo-addons-' + rId);
        if (grupo) {
            grupo.querySelectorAll('.chk-addon').forEach(chk => modulosVisibles.push(chk));
            grupo.querySelectorAll('.input-perfil-cant').forEach(inp => perfilesVisibles.push(inp));
        }
    });

    const modulosMarcados = modulosVisibles.filter(chk => chk.checked);
    const aplicaCombo     = (modulosMarcados.length >= minComboGlobal) || (raicesActivas.length >= 2);

    const badgeCombo = document.getElementById('badgeEstadoCombo');
    if (aplicaCombo) {
        badgeCombo.className = 'badge bg-success text-nowrap';
        badgeCombo.innerHTML = '<i class="fas fa-check-circle me-1"></i> Precios en Combo Activados (Módulos)';
    } else {
        badgeCombo.className = 'badge bg-secondary text-nowrap';
        badgeCombo.innerText = 'Tarifa Individual';
    }

    modulosVisibles.forEach(chk => {
        const id     = chk.dataset.id;
        const nombre = chk.dataset.nombre;
        const pInd   = parseFloat(chk.dataset.precioInd) || 0;
        const pCombo = parseFloat(chk.dataset.precioCombo) || pInd;
        const fila   = chk.closest('.fila-addon');

        const tarifaActual = aplicaCombo ? pCombo : pInd;

        if (fila) {
            fila.classList.toggle('border-primary', chk.checked);
            fila.classList.toggle('bg-light', chk.checked);
        }

        const display = document.getElementById('precio_item_' + id);
        if (display) {
            if (aplicaCombo && pCombo < pInd) {
                display.innerHTML = `<del class="text-muted small me-1">$${pInd.toFixed(2)}</del> <span class="text-success">$${tarifaActual.toFixed(2)} USD</span>`;
            } else {
                display.innerHTML = `$${tarifaActual.toFixed(2)} USD`;
            }
        }

        if (chk.checked) {
            totalSinDescuento += pInd;
            totalFinalUsd     += tarifaActual;

            lista.innerHTML += `
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <span>+ ${nombre}</span>
                    <span class="fw-semibold ${aplicaCombo && pCombo < pInd ? 'text-success' : ''}">$${tarifaActual.toFixed(2)}</span>
                </li>
            `;
        }
    });

    perfilesVisibles.forEach(inp => {
        const id     = inp.dataset.id;
        const nombre = inp.dataset.nombre;
        const pInd   = parseFloat(inp.dataset.precioInd) || 0;
        const cant   = Math.max(0, parseInt(inp.value) || 0);

        const display = document.getElementById('precio_item_' + id);
        if (display) {
            display.innerHTML = `$${pInd.toFixed(2)} USD`;
        }

        if (cant > 0) {
            const sub = pInd * cant;
            totalSinDescuento += sub;
            totalFinalUsd     += sub;

            lista.innerHTML += `
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                    <span><i class="fas fa-user-plus text-success me-1"></i> ${nombre} (x${cant})</span>
                    <span class="fw-semibold text-dark">$${sub.toFixed(2)}</span>
                </li>
            `;
        }
    });

    const ahorro    = Math.max(0, totalSinDescuento - totalFinalUsd);
    const boxAhorro = document.getElementById('alertaAhorroCombo');
    const boxFalta  = document.getElementById('alertaFaltaParaCombo');

    if (ahorro > 0.009) {
        boxAhorro.classList.remove('d-none');
        document.getElementById('montoAhorroUsd').innerText = '$' + ahorro.toFixed(2) + ' USD';
        boxFalta.classList.add('d-none');
    } else {
        boxAhorro.classList.add('d-none');
        const faltan = Math.max(0, minComboGlobal - modulosMarcados.length);
        if (faltan > 0 && modulosVisibles.length >= minComboGlobal) {
            boxFalta.classList.remove('d-none');
            document.getElementById('faltanItemsCombo').innerText = faltan;
        } else {
            boxFalta.classList.add('d-none');
        }
    }

    document.getElementById('totalMensualUsd').innerText = '$' + totalFinalUsd.toFixed(2) + ' USD';
}

document.addEventListener('DOMContentLoaded', actualizarRamasActivas);
</script>
@endpush
