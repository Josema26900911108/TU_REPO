@extends('layouts.app')

@section('title', 'Preciario SaaS (Árbol y Combos)')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
        <div>
            <h3 class="fw-bold mb-0"><i class="fas fa-sitemap text-primary me-2"></i>Preciario SaaS (USD)</h3>
            <small class="text-muted">Gestiona nodos raíz (planes base) y precios individuales vs. combo por módulo</small>
        </div>
        <a href="{{ route('suscripcion.admin') }}" class="btn btn-outline-secondary btn-sm fw-bold">
            <i class="fas fa-arrow-left me-1"></i> Volver a Cobros
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4 mb-4">
        <!-- COLUMNA IZQUIERDA (4 COLUMNAS): IMPORTACIÓN CSV + CREACIÓN MANUAL -->
        <div class="col-lg-4">
            <!-- Tarjeta 1: Carga Masiva CSV -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-success text-white fw-bold py-2 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-file-csv me-1"></i> Carga Masiva por CSV</span>
                    <a href="{{ route('saas.planes.formato') }}" class="btn btn-light btn-sm py-0 px-2 fw-bold text-success">
                        <i class="fas fa-download me-1"></i> Descargar Formato
                    </a>
                </div>
                <div class="card-body py-2 px-3">
                    <form method="POST" action="{{ route('saas.planes.importar') }}" enctype="multipart/form-data" class="d-flex gap-2 my-1">
                        @csrf
                        <input type="file" name="archivo_preciario" accept=".csv,.txt" class="form-control form-control-sm" required>
                        <button type="submit" class="btn btn-success btn-sm fw-bold text-nowrap">
                            Importar
                        </button>
                    </form>
                </div>
            </div>


            <!-- Tarjeta 2: Creación Individual -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white fw-bold py-2">Nuevo Nodo / Servicio</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('saas.planes.nodo.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Rama Padre (Vacío = Nodo Raíz)</label>
                            <select name="parent_id" id="selectPadre" class="form-select form-select-sm" onchange="toggleCamposTipoNodo()">
                                <option value="">-- Nodo Raíz (Plan Base / Tecnología) --</option>
                                @foreach($raices as $r)
                                    <option value="{{ $r->id }}">{{ $r->nombre }} (${{ number_format($r->precio_usd, 2) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-4">
                                <label class="form-label small fw-bold">Código</label>
                                <input type="text" name="codigo" class="form-control form-control-sm" placeholder="MOD-01">
                            </div>
                            <div class="col-8">
                                <label class="form-label small fw-bold">Nombre *</label>
                                <input type="text" name="nombre" class="form-control form-control-sm" required>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-bold">Descripción de lo contratado</label>
                            <textarea name="descripcion" rows="2" class="form-control form-control-sm" placeholder="Detalle de alcance o características..."></textarea>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small fw-bold">Precio Individual (USD) *</label>
                                <input type="number" step="0.01" name="precio_usd" class="form-control form-control-sm fw-bold" required>
                            </div>
                            <div class="col-6" id="boxPrecioCombo">
                                <label class="form-label small fw-bold text-success">Precio en Combo (USD)</label>
                                <input type="number" step="0.01" name="precio_combo_usd" class="form-control form-control-sm fw-bold border-success" placeholder="Opcional">
                            </div>
                        </div>

                        <div class="mb-2" id="boxMinCombo">
                            <label class="form-label small fw-bold text-info">Mínimo de ítems para activar combo</label>
                            <input type="number" min="1" max="20" name="min_items_combo" value="2" class="form-control form-control-sm">
                        </div>

                        <div id="boxOpcionesHijo" class="d-none">
                            <div class="form-check form-switch mb-1 small">
                                <input class="form-check-input" type="checkbox" name="es_obligatorio" value="1" id="chkOblig">
                                <label class="form-check-label" for="chkOblig">Incluido obligatoriamente</label>
                            </div>
                            <div class="form-check form-switch mb-3 small">
                                <input class="form-check-input" type="checkbox" name="permite_cantidad" value="1" id="chkCant">
                                <label class="form-check-label" for="chkCant">Permite cantidad (usuarios/sucursales)</label>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold mt-2">Guardar en Preciario</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ÁRBOL DERECHO (8 COLUMNAS): NODOS RAÍZ E ÍTEMS HIJOS -->
        <div class="col-lg-8">
            @forelse($raices as $raiz)
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-2">
                        <div>
                            <span class="badge bg-light text-dark me-1">{{ $raiz->codigo ?: 'RAÍZ' }}</span>
                            <strong>{{ $raiz->nombre }}</strong>
                            <span class="ms-2 badge bg-warning text-dark">Base: ${{ number_format($raiz->precio_usd, 2) }} USD/mes</span>
                            <span class="ms-1 badge bg-info text-dark">Combo desde {{ $raiz->min_items_combo ?? 2 }} ítems</span>
                        </div>
                        <form method="POST" action="{{ route('saas.planes.nodo.destroy', $raiz->id) }}" onsubmit="return confirm('¿Eliminar esta rama y sus servicios?');">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger py-0 px-2"><i class="fas fa-trash"></i></button>
                        </form>
                    </div>
                    <div class="card-body py-2">
                        <p class="small text-muted mb-2">{{ $raiz->descripcion ?: 'Sin descripción.' }}</p>
                        <ul class="list-group list-group-flush small">
                            @foreach(($hijosPorPadre[$raiz->id] ?? []) as $hijo)
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    <div>
                                        <i class="fas fa-level-up-alt fa-rotate-90 text-muted me-2"></i>
                                        <strong>{{ $hijo->nombre }}</strong>
                                        @if($hijo->es_obligatorio) <span class="badge bg-secondary">Obligatorio</span> @endif
                                        @if($hijo->permite_cantidad) <span class="badge bg-info text-dark">x Cant.</span> @endif
                                        <div class="text-muted ms-4">{{ $hijo->descripcion }}</div>
                                    </div>
                                    <div class="d-flex align-items-center gap-3 text-end">
                                        <div>
                                            <span class="d-block text-muted">Individual: <strong>${{ number_format($hijo->precio_usd, 2) }}</strong></span>
                                            @if(!is_null($hijo->precio_combo_usd) && $hijo->precio_combo_usd < $hijo->precio_usd)
                                                <span class="d-block text-success fw-bold">Combo: ${{ number_format($hijo->precio_combo_usd, 2) }} USD</span>
                                            @endif
                                        </div>
                                        <form method="POST" action="{{ route('saas.planes.nodo.destroy', $hijo->id) }}">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-outline-danger btn-sm py-0 px-1"><i class="fas fa-times"></i></button>
                                        </form>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @empty
                <div class="alert alert-light border text-center small">Aún no has creado nodos raíz en el preciario.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
function toggleCamposTipoNodo() {
    const esRaiz = document.getElementById('selectPadre').value === '';
    document.getElementById('boxMinCombo').classList.toggle('d-none', !esRaiz);
    document.getElementById('boxOpcionesHijo').classList.toggle('d-none', esRaiz);
}
document.addEventListener('DOMContentLoaded', toggleCamposTipoNodo);
</script>
@endpush
