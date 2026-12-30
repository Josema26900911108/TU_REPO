@extends('layouts.app')

@section('title', 'Árbol de Clasificación Financiera')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-3 gap-2">
        <div>
            <h3 class="fw-bold mb-0"><i class="fas fa-sitemap text-primary me-2"></i>Árbol de Clasificación Financiera</h3>
            <small class="text-muted">Asigna tus cuentas contables a los 11 nodos maestros para alimentar Salud del Negocio, Flujo Proyectado y Auditoría</small>
        </div>
        <a href="{{ route('reportes.salud_negocio') }}" class="btn btn-outline-secondary btn-sm fw-bold">
            <i class="fas fa-arrow-left me-1"></i> Volver a Salud del Negocio
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        @if(($cuentasHuerfanas ?? collect())->isNotEmpty())
    <div class="alert alert-warning border-0 shadow-sm mb-3">
        <strong class="d-block mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Cuentas con movimiento este mes pendientes de clasificar ({{ $cuentasHuerfanas->count() }}):</strong>
        <div class="d-flex flex-wrap gap-1">
            @foreach($cuentasHuerfanas as $ch)
                <span class="badge bg-dark text-white">{{ $ch->nombre }} (Q {{ number_format($ch->volumen, 2) }})</span>
            @endforeach
        </div>
    </div>
@endif


        <!-- PANEL IZQUIERDO: ASIGNAR CUENTAS Y CREAR SUB-NODOS -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-primary text-white fw-bold py-2">
                    <i class="fas fa-link me-1"></i> Vincular Cuentas Contables
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('salud.arbol.asignar') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label small fw-bold">1. Selecciona Nodo Financiero</label>
                            <select name="fkNodoSalud" class="form-select form-select-sm" required>
                                @foreach($nodos as $n)
                                    <option value="{{ $n->id }}">
                                        {{ $n->parent_id ? '↳ ' : '' }}{{ $n->nombre }} ({{ $n->naturaleza }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">2. Cuentas Contables Disponibles ({{ $cuentasDisponibles->count() }})</label>
                            <select name="cuentas[]" class="form-select form-select-sm" multiple size="8" required>
                                @foreach($cuentasDisponibles as $cta)
                                    <option value="{{ $cta->id }}">{{ $cta->nombre }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted" style="font-size: 0.72rem;">Mantén presionado Ctrl (o Cmd) para seleccionar varias cuentas.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">3. Comportamiento del Saldo</label>
                            <select name="signo" class="form-select form-select-sm">
                                <option value="1">Normal (+ Suma según naturaleza del nodo)</option>
                                <option value="-1">Contra-cuenta (- Resta, ej. Depreciación / Devoluciones)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">
                            <i class="fas fa-save me-1"></i> Guardar Asignación
                        </button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-dark text-white fw-bold py-2">
                    <i class="fas fa-folder-plus me-1"></i> Crear Sub-Nodo (Opcional)
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('salud.arbol.nodo.store') }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Nodo Raíz Padre</label>
                            <select name="parent_id" class="form-select form-select-sm" required>
                                @foreach($nodos->whereNull('parent_id') as $padre)
                                    <option value="{{ $padre->id }}">{{ $padre->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nombre del Sub-Grupo</label>
                            <input type="text" name="nombre" class="form-control form-control-sm" placeholder="Ej. Planilla y Prestaciones" required>
                        </div>
                        <button type="submit" class="btn btn-outline-dark btn-sm w-100 fw-bold">
                            <i class="fas fa-plus me-1"></i> Agregar Sub-Nodo
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- PANEL DERECHO: ESTRUCTURA DEL ÁRBOL Y CUENTAS VINCULADAS -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-bold py-2 border-bottom">
                    Mapa Contable Configurado en esta Tienda
                </div>
                <div class="card-body p-0">
                    <div class="accordion accordion-flush" id="accordionArbol">
                        @foreach($nodos as $nodo)
                            @php
                                $listaCuentas = $asignaciones->get($nodo->id, collect());
                            @endphp
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button {{ $listaCuentas->isEmpty() ? 'collapsed' : '' }} py-2" type="button" data-bs-toggle="collapse" data-bs-target="#nodo{{ $nodo->id }}">
                                        <div class="d-flex justify-content-between align-items-center w-100 pe-3">
                                            <span class="{{ $nodo->parent_id ? 'ps-4 text-primary' : 'fw-bold text-dark' }}">
                                                @if($nodo->parent_id)<i class="fas fa-level-up-alt fa-rotate-90 me-1"></i>@endif
                                                {{ $nodo->nombre }}
                                            </span>
                                            <div class="d-flex gap-1 align-items-center">
                                                <span class="badge bg-{{ $nodo->naturaleza === 'DEUDORA' ? 'info text-dark' : 'warning text-dark' }}" style="font-size:0.7rem;">
                                                    {{ $nodo->naturaleza }} ({{ $nodo->naturaleza === 'DEUDORA' ? 'Debe - Haber' : 'Haber - Debe' }})
                                                </span>
                                                <span class="badge bg-secondary" style="font-size:0.7rem;">{{ $nodo->tipo_saldo }}</span>
                                                <span class="badge bg-{{ $listaCuentas->count() > 0 ? 'success' : 'light text-muted border' }}">
                                                    {{ $listaCuentas->count() }} cuentas
                                                </span>
                                            </div>
                                        </div>
                                    </button>
                                </h2>
                                <div id="nodo{{ $nodo->id }}" class="accordion-collapse collapse {{ $listaCuentas->isNotEmpty() ? 'show' : '' }}">
                                    <div class="accordion-body py-2 bg-light">
                                        @if($listaCuentas->isEmpty())
                                            <small class="text-muted">Sin cuentas contables vinculadas en este nodo.</small>
                                        @else
                                            <ul class="list-group list-group-flush small">
                                                @foreach($listaCuentas as $asig)
                                                    <li class="list-group-item d-flex justify-content-between align-items-center py-1 px-2 bg-transparent">
                                                        <span>
                                                            <i class="fas fa-check text-success me-1"></i>
                                                            {{ $asig->cuenta_nombre }}
                                                            @if($asig->signo == -1)
                                                                <span class="badge bg-danger ms-1">Contra-cuenta (-1)</span>
                                                            @endif
                                                        </span>
                                                        <form method="POST" action="{{ route('salud.arbol.cuenta.destroy', $asig->id) }}" class="m-0">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-link text-danger p-0" title="Desvincular cuenta">
                                                                <i class="fas fa-times"></i>
                                                            </button>
                                                        </form>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
