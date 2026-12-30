@extends('layouts.app')

@section('title', 'Planilla, Horarios y Vacaciones')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Gestión de Planilla, Horarios y Vacaciones</h1>

    @include('layouts.partials.alert')

    <ul class="nav nav-tabs mt-3" id="tabsPlanilla" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-planillas" type="button">1. Planillas</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-salarios" type="button">2. Salarios e IGSS</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-horarios" type="button">3. Horarios Dinámicos</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-asistencia" type="button">4. Horas Extras</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-vacaciones" type="button">5. Vacaciones</button></li>
    </ul>

    <div class="tab-content border border-top-0 p-4 bg-white shadow-sm">
        <!-- TAB 1: PLANILLAS -->
        <div class="tab-pane fade show active" id="tab-planillas">
            <form action="{{ route('planillas.generar') }}" method="POST" class="row g-3 align-items-end mb-4 p-3 bg-light rounded border">
                @csrf
                <div class="col-md-3">
                    <label class="form-label fw-bold">Tipo de Planilla:</label>
                    <select name="tipo_planilla" class="form-select" required>
                        <option value="ORDINARIA">Ordinaria (Quincenal / Mensual)</option>
                        <option value="BONO_14">Bono 14 (Decreto 42-92)</option>
                        <option value="AGUINALDO">Aguinaldo (Decreto 76-78)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Fecha Inicio:</label>
                    <input type="date" name="fecha_inicio" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-bold">Fecha Fin:</label>
                    <input type="date" name="fecha_fin" class="form-control" value="{{ now()->format('Y-m-15') }}" required>
                </div>
                <div class="col-md-3">
@can('crear-planilla')
<form action="{{ route('planillas.empleados.store') }}" method="POST" class="row g-2 mb-4 p-3 bg-light border rounded">
    @csrf
    <h6 class="fw-bold text-primary mb-2"><i class="fas fa-user-plus me-1"></i> Registrar Nuevo Empleado (Asociado a Persona)</h6>
    <div class="col-md-2">
        <label class="small">Tipo Doc.</label>
        <select name="documento_id" class="form-select form-select-sm">
            <option value="2" selected>DPI / CUI</option>
            <option value="1">NIT</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="small">No. DPI / NIT *</label>
        <input type="text" name="numero_documento" class="form-control form-control-sm" required>
    </div>
    <div class="col-md-4">
        <label class="small">Nombre Completo *</label>
        <input type="text" name="razon_social" class="form-control form-control-sm" required>
    </div>
    <div class="col-md-2">
        <label class="small">Teléfono</label>
        <input type="text" name="telefono" class="form-control form-control-sm">
    </div>
    <div class="col-md-2">
        <label class="small">Usuario Sistema (Opc.)</label>
        <select name="fkuser" class="form-select form-select-sm">
            <option value="">Sin usuario</option>
            @foreach($usuariosTienda ?? [] as $usr)
                <option value="{{ $usr->id }}">{{ $usr->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="small">Puesto *</label>
        <input type="text" name="puesto" class="form-control form-control-sm" placeholder="Ej. Cajero / Bodeguero" required>
    </div>
    <div class="col-md-2">
        <label class="small">Fecha Ingreso *</label>
        <input type="date" name="fecha_ingreso" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
    </div>
    <div class="col-md-2">
        <label class="small">Salario Base (Q) *</label>
        <input type="number" step="0.01" name="salario_base_mensual" class="form-control form-control-sm" value="3500" required>
    </div>
    <div class="col-md-2">
        <label class="small">Bono Ley (Q) *</label>
        <input type="number" step="0.01" name="bonificacion_incentivo" class="form-control form-control-sm" value="250" required>
    </div>
    <div class="col-md-2">
        <label class="small">Pago</label>
        <select name="tipo_pago" class="form-select form-select-sm">
            <option value="QUINCENAL" selected>Quincenal</option>
            <option value="MENSUAL">Mensual</option>
            <option value="SEMANAL">Semanal</option>
        </select>
    </div>
    <div class="col-md-1 d-flex align-items-end">
        <button type="submit" class="btn btn-sm btn-primary w-100">Crear</button>
    </div>
</form>
<div class="table-responsive">
    <table class="table table-bordered align-middle">
        <thead class="table-secondary">
            <tr>
                <th>Código / Origen</th>
                <th>Empleado (Persona)</th>
                <th>Puesto / No. IGSS</th>
                <th>Fecha Ingreso</th>
                <th>Salario Base (Q)</th>
                <th>Bono Ley (Q)</th>
                <th>Vac. Disp.</th>
                <th>IGSS</th>
                <th>Actualizar</th>
            </tr>
        </thead>
        <tbody>
            @foreach($empleados as $emp)
            <tr>
                <form action="{{ route('planillas.config.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="empleado_id" value="{{ $emp->id }}">
                    <input type="hidden" name="tipo_pago" value="{{ $emp->tipo_pago ?? 'QUINCENAL' }}">
                    <td>
                        <span class="fw-bold">{{ $emp->codigo_empleado }}</span>
                        @if($emp->fktecnico)
                            <span class="badge bg-info text-dark d-block">Técnico</span>
                        @endif
                    </td>
                    <td>
                        <div class="fw-bold">{{ $emp->name }}</div>
                        <small class="text-muted">Doc: {{ $emp->numero_documento }}</small>
                    </td>
                    <td>
                        <input type="text" name="puesto" class="form-control form-control-sm mb-1" value="{{ $emp->puesto }}">
                        <input type="text" name="numero_afiliacion_igss" class="form-control form-control-sm" placeholder="No. IGSS" value="{{ $emp->numero_afiliacion_igss }}">
                    </td>
                    <td><input type="date" name="fecha_ingreso" class="form-control form-control-sm" value="{{ $emp->fecha_ingreso }}"></td>
                    <td><input type="number" step="0.01" name="salario_base_mensual" class="form-control form-control-sm" value="{{ $emp->salario_base_mensual }}" required></td>
                    <td><input type="number" step="0.01" name="bonificacion_incentivo" class="form-control form-control-sm" value="{{ $emp->bonificacion_incentivo }}" required></td>
                    <td><input type="number" step="0.5" name="dias_vacaciones_acumulados" class="form-control form-control-sm" value="{{ $emp->dias_vacaciones_acumulados }}"></td>
                    <td class="text-center"><input type="checkbox" name="aplica_igss" value="1" {{ $emp->aplica_igss == 1 ? 'checked' : '' }}></td>
                    <td>
                        @can('crear-planilla')
                            <button type="submit" class="btn btn-sm btn-success">Guardar</button>
                        @endcan
                    </td>
                </form>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

@endcan

                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Código</th>
                            <th>Tipo</th>
                            <th>Período</th>
                            <th class="text-end">Devengado</th>
                            <th class="text-end">IGSS Lab. (4.83%)</th>
                            <th class="text-end">Patronal (12.67%)</th>
                            <th class="text-end">Líquido a Pagar</th>
                            <th>Estatus</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($planillas as $p)
                        <tr>
                            <td class="fw-bold">{{ $p->codigo_planilla }}</td>
                            <td>{{ $p->tipo_planilla }}</td>
                            <td>{{ $p->fecha_inicio }} al {{ $p->fecha_fin }}</td>
                            <td class="text-end">Q. {{ number_format($p->total_devengado, 2) }}</td>
                            <td class="text-end text-danger">Q. {{ number_format($p->total_igss_laboral, 2) }}</td>
                            <td class="text-end text-info">Q. {{ number_format($p->total_cuota_patronal, 2) }}</td>
                            <td class="text-end fw-bold text-success">Q. {{ number_format($p->total_liquido, 2) }}</td>
                            <td>
                                <span class="badge {{ $p->estatus === 'C' ? 'bg-success' : 'bg-warning text-dark' }}">
                                    {{ $p->estatus === 'C' ? 'Contabilizada' : 'Borrador' }}
                                </span>
                            </td>
                            <td><a href="{{ route('planillas.show', $p->id) }}" class="btn btn-sm btn-primary">Ver / Contabilizar</a></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: SALARIOS E IGSS -->
        <div class="tab-pane fade" id="tab-salarios">
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead class="table-secondary">
                        <tr>
                            <th>Empleado</th>
                            <th>Puesto / Afiliación IGSS</th>
                            <th>Fecha Ingreso</th>
                            <th>Salario Base (Q)</th>
                            <th>Bono Ley (Q)</th>
                            <th>Días Vac. Disp.</th>
                            <th>IGSS</th>
                            <th>Guardar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($empleados as $emp)
                        <tr>
                            <form action="{{ route('planillas.config.store') }}" method="POST">
                                @csrf
                                <input type="hidden" name="user_id" value="{{ $emp->user_id }}">
                                <input type="hidden" name="tipo_pago" value="{{ $emp->tipo_pago ?? 'QUINCENAL' }}">
                                <td class="fw-bold">{{ $emp->name }}</td>
                                <td>
                                    <input type="text" name="puesto" class="form-control form-control-sm mb-1" placeholder="Puesto" value="{{ $emp->puesto }}">
                                    <input type="text" name="numero_afiliacion_igss" class="form-control form-control-sm" placeholder="No. IGSS" value="{{ $emp->numero_afiliacion_igss }}">
                                </td>
                                <td><input type="date" name="fecha_ingreso" class="form-control form-control-sm" value="{{ $emp->fecha_ingreso }}"></td>
                                <td><input type="number" step="0.01" name="salario_base_mensual" class="form-control form-control-sm" value="{{ $emp->salario_base_mensual ?? 3500 }}" required></td>
                                <td><input type="number" step="0.01" name="bonificacion_incentivo" class="form-control form-control-sm" value="{{ $emp->bonificacion_incentivo ?? 250 }}" required></td>
                                <td><input type="number" step="0.5" name="dias_vacaciones_acumulados" class="form-control form-control-sm" value="{{ $emp->dias_vacaciones_acumulados ?? 15 }}"></td>
                                <td class="text-center"><input type="checkbox" name="aplica_igss" value="1" {{ ($emp->aplica_igss ?? 1) == 1 ? 'checked' : '' }}></td>
                                <td><button type="submit" class="btn btn-sm btn-success">Guardar</button></td>
                            </form>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 3: HORARIOS DINÁMICOS -->
        <div class="tab-pane fade" id="tab-horarios">
            <div class="row g-4">
                <div class="col-md-5">
                    <div class="card">
                        <div class="card-header bg-dark text-white">Crear Turno Base</div>
                        <form action="{{ route('planillas.turnos.store') }}" method="POST" class="card-body row g-2">
                            @csrf
                            <div class="col-12"><input type="text" name="nombre" class="form-control" placeholder="Ej. Turno Mañana" required></div>
                            <div class="col-6"><label class="small">Entrada</label><input type="time" name="hora_entrada" class="form-control" required></div>
                            <div class="col-6"><label class="small">Salida</label><input type="time" name="hora_salida" class="form-control" required></div>
                            <div class="col-6"><label class="small">Horas Normales</label><input type="number" step="0.5" name="horas_jornada_normal" class="form-control" value="8" required></div>
                            <div class="col-6"><label class="small">Tolerancia (min)</label><input type="number" name="minutos_tolerancia" class="form-control" value="10"></div>
                            <div class="col-12"><button type="submit" class="btn btn-dark w-100 mt-2">Guardar Turno</button></div>
                        </form>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="card">
                        <div class="card-header bg-primary text-white">Asignar Horario Dinámico por Rango</div>
                        <form action="{{ route('planillas.horarios.asignar') }}" method="POST" class="card-body row g-2">
                            @csrf
                            <div class="col-md-6">
                                <label class="small">Empleado</label>
                                <select name="user_id" class="form-select" required>
                                    @foreach($empleados as $emp)<option value="{{ $emp->user_id }}">{{ $emp->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="small">Turno</label>
                                <select name="fkHorarioTurno" class="form-select">
                                    @foreach($turnos as $t)<option value="{{ $t->id }}">{{ $t->nombre }} ({{ $t->hora_entrada }} - {{ $t->hora_salida }})</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-4"><label class="small">Desde</label><input type="date" name="fecha_desde" class="form-control" required></div>
                            <div class="col-md-4"><label class="small">Hasta</label><input type="date" name="fecha_hasta" class="form-control" required></div>
                            <div class="col-md-4 d-flex align-items-end">
                                <div class="form-check"><input class="form-check-input" type="checkbox" name="es_descanso" value="1" id="chkDesc"><label class="form-check-label" for="chkDesc">Día Libre / Descanso</label></div>
                            </div>
                            <div class="col-12"><button type="submit" class="btn btn-primary w-100 mt-2">Asignar Horario</button></div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 4: HORAS EXTRAS Y ASISTENCIA -->
        <div class="tab-pane fade" id="tab-asistencia">
            <form action="{{ route('planillas.asistencia.store') }}" method="POST" class="row g-3 p-3 bg-light border rounded">
                @csrf
                <div class="col-md-3">
                    <label class="form-label">Empleado</label>
                    <select name="user_id" class="form-select" required>
                        @foreach($empleados as $emp)<option value="{{ $emp->user_id }}">{{ $emp->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Fecha</label><input type="date" name="fecha" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                <div class="col-md-2"><label class="form-label">Entrada Real</label><input type="time" name="hora_entrada_real" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label">Salida Real</label><input type="time" name="hora_salida_real" class="form-control" required></div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="aprobado_horas_extra" value="1" checked id="chkAprExt"><label class="form-check-label" for="chkAprExt">Aprobar Extras</label></div>
                    <button type="submit" class="btn btn-success">Registrar</button>
                </div>
            </form>
        </div>

        <!-- TAB 5: VACACIONES -->
        <div class="tab-pane fade" id="tab-vacaciones">
            <form action="{{ route('planillas.vacaciones.store') }}" method="POST" class="row g-3 mb-4 p-3 bg-light border rounded">
                @csrf
                <div class="col-md-3">
                    <label class="form-label">Empleado</label>
                    <select name="user_id" class="form-select" required>
                        @foreach($empleados as $emp)<option value="{{ $emp->user_id }}">{{ $emp->name }} ({{ $emp->dias_vacaciones_acumulados ?? 0 }}d)</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label">Inicio</label><input type="date" name="fecha_inicio" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label">Fin</label><input type="date" name="fecha_fin" class="form-control" required></div>
                <div class="col-md-2"><label class="form-label">Días Hábiles</label><input type="number" step="0.5" name="dias_habiles" class="form-control" value="15" required></div>
                <div class="col-md-3 d-flex align-items-end"><button type="submit" class="btn btn-primary w-100">Solicitar Vacaciones</button></div>
            </form>

            <table class="table table-bordered">
                <thead><tr><th>Empleado</th><th>Del</th><th>Al</th><th>Días</th><th>Estatus</th><th>Acción</th></tr></thead>
                <tbody>
                    @foreach($vacaciones as $v)
                    <tr>
                        <td>{{ $v->empleado }}</td>
                        <td>{{ $v->fecha_inicio }}</td>
                        <td>{{ $v->fecha_fin }}</td>
                        <td>{{ $v->dias_habiles }}</td>
                        <td>{{ $v->estatus }}</td>
                        <td>
                            @if($v->estatus === 'P')
                                <form action="{{ route('planillas.vacaciones.aprobar', $v->id) }}" method="POST">@csrf<button class="btn btn-sm btn-success">Aprobar</button></form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
