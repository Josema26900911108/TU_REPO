@extends('layouts.app')

@section('content')
@php
    $diasNombre = [];
    $tipoRutaActiva = $rutaActual ? $rutaActual->tipo_ciclo : 'semanal';
    
    $totalDiasCiclo = match ($tipoRutaActiva) {
        'semanal'       => 7,
        'fin_de_semana' => 2,
        default         => max(1, (int) ($rutaActual?->duracion_dias ?: 30)),
    };
    $totalDias = $totalDiasCiclo;

    if ($rutaActual) {
        $clientesPorDia = array_fill(1, $totalDiasCiclo, []);

        foreach ($rutaActual->clientes as $cliente) {
            $diaAsignado = (int) $cliente->pivot->dia_semana;
            if ($rutaActual->tipo_ciclo === 'fin_de_semana') {
                if ($diaAsignado == 6) $diaAsignado = 1;
                if ($diaAsignado == 7) $diaAsignado = 2;
            }
            if ($diaAsignado >= 1 && $diaAsignado <= $totalDiasCiclo) {
                $clientesPorDia[$diaAsignado][] = $cliente;
            }
        }

        foreach ($clientesPorDia as $dia => $clientes) {
            usort($clientesPorDia[$dia], function($a, $b) {
                return $a->pivot->orden <=> $b->pivot->orden;
            });
        }
    }

    $hoy = \Carbon\Carbon::today();

    $nombresSemana = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    $opcionesFechasInicio = [];
    for ($offset = -30; $offset <= 30; $offset++) {
        $f = $hoy->copy()->addDays($offset);
        $valor = $f->format('Y-m-d');
        $diaTxt = $nombresSemana[$f->dayOfWeekIso];
        
        $etiquetaExtra = match ($offset) {
            -1 => ' — Ayer',
            0  => ' — Hoy',
            1  => ' — Mañana',
            default => '',
        };

        $opcionesFechasInicio[$valor] = "{$diaTxt} {$f->format('d/m/Y')}{$etiquetaExtra}";
    }


    if ($tipoRutaActiva === 'semanal') {
        $inicioSemanaActual = $hoy->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        for ($i = 1; $i <= 7; $i++) {
            $fechaDia = $inicioSemanaActual->copy()->addDays($i - 1);
            $diasNombre[$i] = "{$nombresSemana[$i]} ({$fechaDia->format('d/m')})";
        }
    } elseif ($tipoRutaActiva === 'fin_de_semana') {
        $sabadoActual = $hoy->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->addDays(5);
        $domingoActual = $sabadoActual->copy()->addDay();
        $diasNombre = [
            1 => "Sábado ({$sabadoActual->format('d/m')})",
            2 => "Domingo ({$domingoActual->format('d/m')})",
        ];
    } else {
        $fechaAncla = ($rutaActual && !empty($rutaActual->fecha_inicio))
            ? \Carbon\Carbon::parse($rutaActual->fecha_inicio)->startOfDay()
            : $hoy->copy();

        $diasTranscurridos = $fechaAncla->diffInDays($hoy, false);

        if ($diasTranscurridos < 0) {
            // Fecha futura (ej. 03/12): el Día 1 arranca exactamente en esa fecha
            $inicioVueltaActual = $fechaAncla->copy();
        } else {
            // Fecha pasada o hoy: calcula en qué día de la vuelta actual estamos
            $diaEnCicloActual = $diasTranscurridos % $totalDias;
            $inicioVueltaActual = $hoy->copy()->subDays($diaEnCicloActual);
        }

        for ($i = 1; $i <= $totalDias; $i++) {
            $fechaIterada = $inicioVueltaActual->copy()->addDays($i - 1);
            $nombreDiaSemana = $nombresSemana[$fechaIterada->dayOfWeekIso];
            $diasNombre[$i] = "Día {$i} - {$nombreDiaSemana} ({$fechaIterada->format('d/m')})";
        }
    }

    $diasPorRuta = [];
    foreach ($rutas as $r) {
        $tipoR = $r->tipo_ciclo ?? 'semanal';
        $durR = match ($tipoR) {
            'semanal'       => 7,
            'fin_de_semana' => 2,
            default         => max(1, (int) ($r->duracion_dias ?: 30)),
        };

        // Determinar la fecha ancla del Día 1 de la vuelta actual
        if ($tipoR === 'semanal') {
            $iniVueltaR = $hoy->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        } elseif ($tipoR === 'fin_de_semana') {
            $iniVueltaR = $hoy->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->addDays(5);
        } else {
            $anclaR = !empty($r->fecha_inicio) ? \Carbon\Carbon::parse($r->fecha_inicio)->startOfDay() : $hoy->copy();
            $diffR = $anclaR->diffInDays($hoy, false);
            $iniVueltaR = ($diffR < 0) ? $anclaR->copy() : $hoy->copy()->subDays($diffR % $durR);
        }

        $listaDiasR = [];

        // 1. Agregar 30 días ANTES del inicio del ciclo actual (-30 hasta -1)
        for ($offset = -30; $offset < 0; $offset++) {
            $fIter = $iniVueltaR->copy()->addDays($offset);
            $nomSem = $nombresSemana[$fIter->dayOfWeekIso];
            // Mapeo cíclico exacto al día correspondiente dentro de la duración de la ruta (1..$durR)
            $diaCiclico = ((($offset % $durR) + $durR) % $durR) + 1;

            $listaDiasR[] = [
                'num' => $diaCiclico,
                'nom' => "Día {$diaCiclico} - {$nomSem} ({$fIter->format('d/m/Y')}) [Anterior]"
            ];
        }

        // 2. Agregar los días del ciclo ACTUAL (1 hasta $durR)
        for ($d = 1; $d <= $durR; $d++) {
            $fIter = $iniVueltaR->copy()->addDays($d - 1);
            $nomSem = $nombresSemana[$fIter->dayOfWeekIso];
            $etiqueta = ($tipoR === 'semanal')
                ? "{$nomSem} ({$fIter->format('d/m/Y')})"
                : "Día {$d} - {$nomSem} ({$fIter->format('d/m/Y')})";

            $listaDiasR[] = [
                'num' => $d,
                'nom' => $etiqueta
            ];
        }

        $diasPorRuta[$r->id] = $listaDiasR;
    }


@endphp

<div class="container-fluid mt-4">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show p-2 small mb-3" role="alert">
            <strong>¡Éxito!</strong> {{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger p-2 small mb-3">
            <strong>Error al guardar:</strong>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-2 flex-wrap gap-2">
            <h5 class="mb-0 fw-bold">Planificador de Rutas Cíclicas</h5>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <form action="{{ route('rutas.index') }}" method="GET" id="form-ruta" class="d-flex align-items-center gap-2 m-0">
                    <label class="mb-0 text-white fw-bold text-nowrap small">Ruta Activa:</label>
                    <select name="ruta_id" onchange="document.getElementById('form-ruta').submit()" class="form-select form-select-sm bg-white text-dark py-0" style="min-width: 180px; height: 30px;">
                    @foreach($rutas as $r)
                        <option value="{{ $r->id }}" {{ $rutaActual && $rutaActual->id == $r->id ? 'selected' : '' }}>
                            {{ $r->nombre }} ({{ ucfirst($r->tipo_ciclo) }}) {{ isset($r->estatus) && !$r->estatus ? '— [INHABILITADA]' : '' }}
                        </option>
                    @endforeach

                    </select>
                </form>

                @if($rutaActual)
                    <div class="d-flex align-items-center gap-2">
                        <label class="mb-0 text-white fw-bold text-nowrap small">Centro Costos:</label>
                        <select id="cambio-rapido-cc" 
                                onchange="cambiarCentroCostosRuta(this, {{ $rutaActual->id }})" 
                                class="form-select form-select-sm bg-dark text-white border-secondary py-0" 
                                style="min-width: 200px; height: 30px; cursor: pointer;">
                            <option value="" {{ is_null($rutaActual->centro_costos) ? 'selected' : '' }}>-- Sin Asignar --</option>
                            @foreach($centrosCostos as $centro)
                                <option value="{{ $centro->codigo }}" {{ $rutaActual->centro_costos === $centro->codigo ? 'selected' : '' }}>
                                    [{{ $centro->codigo }}] {{ $centro->nombre }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="row g-2 mb-3 align-items-center">
                <div class="col-md-7">
                    <input type="text" id="buscador-clientes-rutas" class="form-control form-control-sm" placeholder="Buscar clientes asignados o disponibles por nombre o razón social...">
                </div>
                <div class="col-md-5 d-flex gap-2">
                    <button class="btn btn-success btn-sm flex-fill fw-bold text-nowrap" type="button" data-bs-toggle="collapse" data-bs-target="#collapseCrearRuta" aria-expanded="false" aria-controls="collapseCrearRuta">
                        + Nueva Ruta Cíclica
                    </button>

                    @if($rutaActual)
                        <button type="button" 
                                class="btn btn-warning btn-sm fw-bold text-nowrap" 
                                data-bs-toggle="modal" 
                                data-bs-target="#modalEditarRuta">
                            Editar
                        </button>

                        @php $estaActiva = ($rutaActual->estatus ?? 1) == 1; @endphp

                        <form action="{{ route('rutas-ciclos.toggleEstatus', $rutaActual->id) }}" 
                            method="POST" 
                            class="m-0"
                            onsubmit="return confirm('{{ $estaActiva ? '¿Deseas INHABILITAR esta ruta? Se conservarán sus clientes, pero los pilotos no la verán.' : '¿Deseas HABILITAR nuevamente esta ruta?' }}');">
                            @csrf
                            @method('PATCH')
                            <button type="submit" 
                                    class="btn btn-{{ $estaActiva ? 'outline-danger' : 'outline-success' }} btn-sm fw-bold text-nowrap">
                                {{ $estaActiva ? 'Inhabilitar' : 'Habilitar' }}
                            </button>
                        </form>
                    @endif

                </div>
            </div>

            <div class="collapse mb-4" id="collapseCrearRuta">
                <div class="card card-body bg-light border-success-subtle p-3 shadow-xs">
                    <form action="{{ route('rutas-ciclos.storeRuta') }}" method="POST" class="m-0">
                        @csrf
                        <div class="row align-items-end g-2">
                            <div class="col-md-3">
                                <label class="form-label text-xs fw-bold text-secondary mb-1">Nombre de la Ruta</label>
                                <input type="text" name="nombre" class="form-control form-control-sm" placeholder="Ej: Distribución Norte" required>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label text-xs fw-bold text-secondary mb-1">Tipo</label>
                                <select name="tipo_ciclo" id="select-tipo-ciclo" class="form-select form-select-sm" onchange="ajustarDiasCiclo(this.value)" required>
                                    <option value="semanal">Semanal (7 días)</option>
                                    <option value="fin_de_semana">Fin de Semana (2 días)</option>
                                    <option value="quincenal">Quincenal (15 días)</option>
                                    <option value="mensual">Mensual (30 días)</option>
                                    <option value="personalizado">Personalizado (N días)</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label text-xs fw-bold text-secondary mb-1">Total Días</label>
                                <input type="number" name="duracion_dias" id="input-duracion-dias" class="form-control form-control-sm" value="7" min="1" max="365" readonly required>
                            </div>
<div class="col-md-2">
    <label class="form-label text-xs fw-bold text-secondary mb-1">Fecha Inicio (Día 1)</label>
    <select name="fecha_inicio" class="form-select form-select-sm" required>
        @foreach($opcionesFechasInicio as $valorFecha => $textoFecha)
            <option value="{{ $valorFecha }}" {{ $valorFecha === date('Y-m-d') ? 'selected' : '' }}>
                {{ $textoFecha }}
            </option>
        @endforeach
    </select>
</div>

                            <div class="col-md-2">
                                <label class="form-label text-xs fw-bold text-secondary mb-1">Centro de Costos</label>
                                <select name="fkCentro" class="form-select form-select-sm" required>
                                    <option value="">-- Seleccionar --</option>
                                    @foreach($centrosCostos as $centro)
                                        <option value="{{ $centro->codigo }}">[{{ $centro->codigo }}] {{ $centro->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-1">
                                <button type="submit" class="btn btn-success btn-sm w-100 fw-bold" style="height: 31px;">Guardar</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            @if($rutaActual)
            <div class="row g-3">
                <div class="col-md-9">
                    <div class="d-flex gap-2 overflow-auto pb-2" style="width: 100%; white-space: nowrap;">
                        @foreach($diasNombre as $numeroDia => $nombreDia)
                            <div class="flex-shrink-0" style="width: calc(14.2% - 6px); min-width: 165px;">
                                <div class="card border-secondary-subtle bg-light-subtle d-flex flex-column" style="min-height: 500px;">
                                    <div class="card-header bg-white py-1 px-2 d-flex justify-content-between align-items-center border-bottom">
                                        <span class="fw-bold text-secondary small text-truncate" style="font-size: 0.78rem;" title="{{ $nombreDia }}">{{ $nombreDia }}</span>
                                        <button type="button" onclick="abrirModalMoverDia({{ $numeroDia }}, '{{ addslashes($nombreDia) }}')" class="btn btn-outline-primary btn-xs py-0 px-1 border-0" style="font-size: 0.65rem;">
                                            Bloque
                                        </button>
                                    </div>

                                    <div id="dia-{{ $numeroDia }}" data-dia="{{ $numeroDia }}" class="sortable-list card-body p-2 d-flex flex-column gap-2 flex-grow-1" style="background-color: #fcfcfc; min-height: 450px; overflow-y: auto;">
                                        @foreach(($clientesPorDia[$numeroDia] ?? []) as $cliente)
                                            <div data-cliente-id="{{ $cliente->id }}" 
                                                 oncontextmenu="activarModoClonacionManual(event, this)"
                                                 class="card-cliente card shadow-sm p-2 border bg-white position-relative" 
                                                 style="cursor: grab; white-space: normal;">
                                                
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="badge bg-secondary" style="font-size: 0.6rem;">ID: {{ $cliente->id }}</span>
                                                    <div class="d-flex align-items-center gap-1">
                                                        <span style="cursor: pointer; color: #6c757d; display: inline-flex; align-items: center;" title="Clic derecho para clonar">
                                                            <svg xmlns="http://w3.org" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                                            </svg>
                                                        </span>

                                                        <button type="button" 
                                                                onclick="quitarClienteDeDia(event, this, {{ $cliente->id }}, {{ $numeroDia }})" 
                                                                class="btn p-0 border-0 text-danger" 
                                                                style="font-size: 0.85rem; line-height: 1; cursor: pointer;" 
                                                                title="Quitar de este día">
                                                            &times;
                                                        </button>
                                                    </div>
                                                </div>

                                                <p class="mb-0 text-dark fw-bold small text-search">
                                                    {{ $cliente->persona ? $cliente->persona->razon_social : 'Persona: ' . $cliente->persona_id }}
                                                </p>
                                                @if($cliente->persona)
                                                    <small class="text-muted d-block mt-1 lh-sm" style="font-size: 0.7rem;">{{ $cliente->persona->direccion }}</small>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="col-md-3 border-start">
                    <div class="card border-warning-subtle shadow-xs h-100 d-flex flex-column" style="min-height: 500px;">
                        <div class="card-header bg-dark text-white py-1 px-3">
                            <h6 class="mb-0 small fw-bold py-1">Bolsa de Disponibles</h6>
                        </div>
                        <div id="bolsa-clientes" data-dia="0" class="sortable-list card-body p-2 d-flex flex-column gap-2 flex-grow-1 overflow-auto" style="max-height: 480px; background-color: #f8f9fa;">
                            @foreach($todosLosClientes as $cliente)
                                <div data-cliente-id="{{ $cliente->id }}" class="card-cliente card shadow-sm p-2 border bg-white border-warning-subtle" style="cursor: grab; white-space: normal;">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="badge bg-warning text-dark" style="font-size: 0.6rem;">Disponible</span>
                                    </div>
                                    <p class="mb-0 text-dark fw-bold small text-search">
                                        {{ $cliente->persona ? $cliente->persona->razon_social : 'Persona: ' . $cliente->persona_id }}
                                    </p>
                                    @if($cliente->persona)
                                        <small class="text-muted d-block mt-1 lh-sm" style="font-size: 0.7rem;">{{ $cliente->persona->direccion }}</small>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            @else
                <div class="alert alert-info text-center my-4 p-3 fs-6">
                    No existen rutas de ciclos registradas en el sistema. Abre el panel superior para dar de alta tu primera ruta.
                </div>
            @endif
        </div>
    </div>
</div>
<div class="modal fade" id="modalMoverDia" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h5 class="modal-title fs-6">Mover Día Completo</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formMoverDia" action="{{ route('rutas.moverDia') }}" method="POST" class="m-0">
                @csrf
                <input type="hidden" name="ruta_origen_id" value="{{ $rutaActual?->id }}">
                <input type="hidden" name="dia_origen" id="modal-dia-origen">

                <div class="modal-body text-sm">
                    <p class="text-muted small">Vas a reubicar masivamente a todos los clientes asignados al día <strong id="modal-nombre-dia" class="text-primary"></strong> hacia otro bloque cíclico.</p>
                    
<div class="mb-2">
    <label class="form-label fw-bold small mb-1">Ruta Destino</label>
    <select name="ruta_destino_id" id="modal-ruta-destino" onchange="actualizarDiasDestinoModal(this.value)" class="form-select form-select-sm">
        @foreach($rutas as $r)
            <option value="{{ $r->id }}" {{ $rutaActual && $rutaActual->id == $r->id ? 'selected' : '' }}>{{ $r->nombre }}</option>
        @endforeach
    </select>
</div>

<div class="mb-2">
    <label class="form-label fw-bold small mb-1">Día Destino</label>
    <select name="dia_destino" id="modal-dia-destino" class="form-select form-select-sm" required>
        @foreach(($diasPorRuta[$rutaActual?->id] ?? []) as $itemDia)
            <option value="{{ $itemDia['num'] }}" {{ !str_contains($itemDia['nom'], '[Anterior]') && $itemDia['num'] == 1 ? 'selected' : '' }}>
                {{ $itemDia['nom'] }}
            </option>
        @endforeach
    </select>
</div>


                </div>

                <div class="modal-footer py-1">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Confirmar Traspaso</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($rutaActual)
<div class="modal fade" id="modalEditarRuta" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-3 border-0 shadow">
            <div class="modal-header bg-dark text-white py-2 px-3">
                <h6 class="modal-title fs-6 fw-bold">Editar Ruta Cíclica</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('rutas-ciclos.updateRuta', $rutaActual->id) }}" method="POST" class="m-0">
                @csrf
                @method('PUT')
                <div class="modal-body p-3 small">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-secondary mb-1">Nombre de la Ruta</label>
                        <input type="text" name="nombre" class="form-control form-control-sm" value="{{ $rutaActual->nombre }}" required>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold text-secondary mb-1">Tipo de Ciclo</label>
                            <select name="tipo_ciclo" id="edit-tipo-ciclo" class="form-select form-select-sm" onchange="ajustarDiasEdit(this.value)" required>
                                <option value="semanal" {{ $rutaActual->tipo_ciclo === 'semanal' ? 'selected' : '' }}>Semanal (7 días)</option>
                                <option value="fin_de_semana" {{ $rutaActual->tipo_ciclo === 'fin_de_semana' ? 'selected' : '' }}>Fin de Semana (2 días)</option>
                                <option value="quincenal" {{ $rutaActual->tipo_ciclo === 'quincenal' ? 'selected' : '' }}>Quincenal (15 días)</option>
                                <option value="mensual" {{ $rutaActual->tipo_ciclo === 'mensual' ? 'selected' : '' }}>Mensual (30 días)</option>
                                <option value="personalizado" {{ $rutaActual->tipo_ciclo === 'personalizado' ? 'selected' : '' }}>Personalizado (N días)</option>
                            </select>
                        </div>

                        <div class="col-6">
                            <label class="form-label fw-bold text-secondary mb-1">Duración (Días)</label>
                            <input type="number" name="duracion_dias" id="edit-duracion-dias" class="form-control form-control-sm" value="{{ $rutaActual->duracion_dias ?? 7 }}" min="1" max="365" required>
                        </div>
                    </div>

<div class="mb-2">
    <label class="form-label fw-bold text-secondary mb-1">Fecha Inicio (Día 1 del ciclo)</label>
    @php
        $fechaSeleccionada = $rutaActual->fecha_inicio 
            ? \Carbon\Carbon::parse($rutaActual->fecha_inicio)->format('Y-m-d') 
            : date('Y-m-d');
    @endphp
    <select name="fecha_inicio" class="form-select form-select-sm" required>
        @if(!array_key_exists($fechaSeleccionada, $opcionesFechasInicio))
            <option value="{{ $fechaSeleccionada }}" selected>
                {{ \Carbon\Carbon::parse($fechaSeleccionada)->format('d/m/Y') }} (Actual)
            </option>
        @endif
        @foreach($opcionesFechasInicio as $valorFecha => $textoFecha)
            <option value="{{ $valorFecha }}" {{ $valorFecha === $fechaSeleccionada ? 'selected' : '' }}>
                {{ $textoFecha }}
            </option>
        @endforeach
    </select>
</div>

                </div>
                <div class="modal-footer p-2 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<script src="{{ asset('js/sortable.min.js') }}"></script>
<script>
    const totalDiasCicloActual = {{ (int) $totalDiasCiclo }};
    const rutaActualId = {{ $rutaActual ? (int) $rutaActual->id : 'null' }};

    function ajustarDiasCiclo(tipo) {
        const inputDias = document.getElementById('input-duracion-dias');
        if (!inputDias) return;

        if (tipo === 'semanal') {
            inputDias.value = 7;
            inputDias.readOnly = true;
        } else if (tipo === 'fin_de_semana') {
            inputDias.value = 2;
            inputDias.readOnly = true;
        } else if (tipo === 'quincenal') {
            inputDias.value = 15;
            inputDias.readOnly = false;
        } else if (tipo === 'mensual') {
            inputDias.value = 30;
            inputDias.readOnly = false;
        } else {
            inputDias.readOnly = false;
            inputDias.focus();
        }
    }

    function ajustarDiasEdit(tipo) {
        const inputDias = document.getElementById('edit-duracion-dias');
        if (!inputDias) return;
        if (tipo === 'semanal') inputDias.value = 7;
        else if (tipo === 'fin_de_semana') inputDias.value = 2;
        else if (tipo === 'quincenal') inputDias.value = 15;
        else if (tipo === 'mensual') inputDias.value = 30;
    }

    document.addEventListener("DOMContentLoaded", function () {
        const inputBuscador = document.getElementById('buscador-clientes-rutas');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        if (inputBuscador) {
            inputBuscador.addEventListener('keyup', function () {
                const termino = this.value.toLowerCase().trim();
                document.querySelectorAll('.card-cliente').forEach(function (tarjeta) {
                    tarjeta.style.setProperty("display", tarjeta.textContent.toLowerCase().indexOf(termino) > -1 ? "block" : "none", "important");
                });
            });
        }

        document.querySelectorAll('.sortable-list').forEach(el => {
            const esBolsa = el.getAttribute('id') === 'bolsa-clientes';
            
            new Sortable(el, {
                groupName: 'compartido-clientes',
                permitirLlegada: !esBolsa,
                chosenClass: 'bg-primary-subtle'
            });

            el.addEventListener('sortable-end', function (evt) {
                const datos = evt.detail;
                const tarjetaHtml = datos.item;
                const clienteId = tarjetaHtml.getAttribute('data-cliente-id');
                const diaDestino = parseInt(datos.diaDestino);
                const diaOrigen = parseInt(datos.diaOrigen);

                if (!diaDestino || diaDestino === 0) return;

                if (datos.to.querySelectorAll(`[data-cliente-id="${clienteId}"]`).length > 1) {
                    tarjetaHtml.remove();
                    alert('Este cliente ya está agendado para este día.');
                    return;
                }

                if (diaOrigen === 0) {
                    const badge = tarjetaHtml.querySelector('.badge');
                    if (badge) {
                        badge.className = "badge bg-secondary";
                        badge.innerText = "ID: " + clienteId;
                    }

                    tarjetaHtml.setAttribute('oncontextmenu', 'activarModoClonacionManual(event, this)');

                    if (!tarjetaHtml.querySelector('.btn-eliminar-dinamico')) {
                        const contenedorBadge = tarjetaHtml.querySelector('.d-flex');
                        if (contenedorBadge) {
                            const wrapperBotones = document.createElement('div');
                            wrapperBotones.className = "d-flex align-items-center gap-1";
                            wrapperBotones.innerHTML = `
                                <span style="cursor: pointer; color: #6c757d; display: inline-flex; align-items: center;" title="Clic derecho para clonar">
                                    <svg xmlns="http://w3.org" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                        <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                    </svg>
                                </span>
                                <button type="button" 
                                        onclick="quitarClienteDeDia(event, this, ${clienteId}, ${diaDestino})" 
                                        class="btn p-0 border-0 text-danger btn-eliminar-dinamico" 
                                        style="font-size: 0.85rem; line-height: 1; cursor: pointer;" 
                                        title="Quitar de este día">
                                    &times;
                                </button>
                            `;

                            contenedorBadge.appendChild(wrapperBotones);
                        }
                    }
                } else {
                    const botonEliminar = tarjetaHtml.querySelector('.btn-eliminar-dinamico') || tarjetaHtml.querySelector('button[onclick*="quitarClienteDeDia"]');
                    if (botonEliminar) {
                        botonEliminar.setAttribute('onclick', `quitarClienteDeDia(event, this, ${clienteId}, ${diaDestino})`);
                    }
                }

                let nuevoOrden = [];
                datos.to.querySelectorAll('[data-cliente-id]').forEach((card, index) => {
                    nuevoOrden.push({
                        cliente_id: parseInt(card.getAttribute('data-cliente-id')),
                        orden: index + 1
                    });
                });

                const urlEndpoint = (diaOrigen === 0) ? "{{ route('rutas.asignarManual') }}" : "{{ route('rutas.moverCliente') }}";
                const payload = {
                    cliente_id: parseInt(clienteId),
                    ruta_id: rutaActualId,
                    ruta_origen_id: rutaActualId,
                    dia_origen: diaOrigen,
                    ruta_destino_id: rutaActualId,
                    dia_destino: diaDestino,
                    nuevo_orden: nuevoOrden.findIndex(x => x.cliente_id == clienteId) + 1,
                    secuencia_completa: nuevoOrden
                };

                fetch(urlEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(payload)
                })
                .then(response => response.json())
                .then(data => console.log('Sincronizado:', data.message))
                .catch(error => console.error('Error al persistir en DB:', error));
            });
        });
    });

    function activarModoClonacionManual(event, elemento) {
        event.preventDefault();
        const clienteId = elemento.getAttribute('data-cliente-id');
        const nombreCliente = elemento.querySelector('.text-search').textContent.trim();
        
        const seleccionDia = prompt(`¿A qué día deseas CLONAR a:\n"${nombreCliente}"?\n\nEscribe el número del día (1 al ${totalDiasCicloActual}):`);
        if (!seleccionDia) return;
        
        const diaDestino = parseInt(seleccionDia);
        if (isNaN(diaDestino) || diaDestino < 1 || diaDestino > totalDiasCicloActual) {
            alert(`Número de día no válido. Debe estar entre 1 y ${totalDiasCicloActual}.`);
            return;
        }

        const columnaDestino = document.getElementById(`dia-${diaDestino}`);
        if (!columnaDestino) return;

        if (columnaDestino.querySelector(`[data-cliente-id="${clienteId}"]`)) {
            alert('Este cliente ya está agendado para ese día.');
            return;
        }

        const clon = elemento.cloneNode(true);
        const botonX = clon.querySelector('button') || clon.querySelector('.btn-eliminar-dinamico');
        if (botonX) {
            botonX.setAttribute('onclick', `quitarClienteDeDia(event, this, ${clienteId}, ${diaDestino})`);
        }
        columnaDestino.appendChild(clon);

        fetch("{{ route('rutas.asignarManual') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                cliente_id: parseInt(clienteId),
                ruta_id: rutaActualId,
                dia_destino: diaDestino,
                nuevo_orden: columnaDestino.children.length
            })
        })
        .then(response => response.json())
        .then(data => console.log('Clonación guardada.'))
        .catch(error => console.error('Error al clonar:', error));
    }

    function quitarClienteDeDia(event, boton, clienteId, diaSemana) {
        event.stopPropagation();
        if (!confirm('¿Deseas remover a este cliente de este día específico?')) return;

        const tarjetaHtml = boton.closest('.card-cliente');

        fetch("{{ route('rutas-ciclos.eliminarCliente') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                cliente_id: parseInt(clienteId),
                ruta_id: rutaActualId,
                dia_semana: parseInt(diaSemana)
            })
        })
        .then(response => response.json())
        .then(data => {
            tarjetaHtml.style.transition = "all 0.25s ease";
            tarjetaHtml.style.opacity = "0";
            tarjetaHtml.style.transform = "scale(0.8)";
            setTimeout(() => tarjetaHtml.remove(), 250);
        });
    }

    window.abrirModalMoverDia = function(diaNum, diaNom) {
        document.getElementById('modal-nombre-dia').innerText = diaNom;
        document.getElementById('modal-dia-origen').value = diaNum;
        const modalElement = document.getElementById('modalMoverDia');
        if (modalElement) {
            bootstrap.Modal.getOrCreateInstance(modalElement).show();
        }
    };

    function cambiarCentroCostosRuta(selectElement, rutaId) {
        const codigoCC = selectElement.value;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        selectElement.style.opacity = "0.5";

        fetch("{{ route('rutas.actualizarCentroCostos') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                ruta_id: Number(rutaId),
                centro_costos_codigo: codigoCC ? String(codigoCC).trim() : null
            })
        })
        .then(response => response.json())
        .then(data => {
            selectElement.style.opacity = "1";
            selectElement.classList.add('border-success');
            setTimeout(() => selectElement.classList.remove('border-success'), 1000);
        })
        .catch(error => {
            selectElement.style.opacity = "1";
            console.error('Error al actualizar el centro de costos:', error);
            alert('Error de conexión al guardar el centro de costos.');
        });
    }

    const mapaDiasPorRuta = @json($diasPorRuta);

function actualizarDiasDestinoModal(rutaDestinoId) {
    const selectDia = document.getElementById('modal-dia-destino');
    if (!selectDia) return;

    const dias = mapaDiasPorRuta[rutaDestinoId] || [];
    selectDia.innerHTML = '';

    dias.forEach(item => {
        const option = document.createElement('option');
        option.value = item.num;
        option.textContent = item.nom;
        selectDia.appendChild(option);
    });
}

window.abrirModalMoverDia = function(diaNum, diaNom) {
    document.getElementById('modal-nombre-dia').innerText = diaNom;
    document.getElementById('modal-dia-origen').value = diaNum;
    
    const selectRuta = document.getElementById('modal-ruta-destino');
    if (selectRuta) {
        actualizarDiasDestinoModal(selectRuta.value);
    }

    const modalElement = document.getElementById('modalMoverDia');
    if (modalElement) {
        bootstrap.Modal.getOrCreateInstance(modalElement).show();
    }
};

</script>

<style>
    .card-cliente { cursor: grab !important; user-select: none; }
    .card-cliente:active { cursor: grabbing !important; }
    .sortable-chosen { border: 2px dashed #0d6efd !important; opacity: 0.6; }
</style>

@endsection
