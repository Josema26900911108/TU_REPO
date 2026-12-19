@extends('layouts.app')

@section('title', 'Cuentas Bancarias')

@push('css')
<script src="https://jsdelivr.net"></script>
@endpush

@section('content')
@include('layouts.partials.alert')

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Gestión de Bancos y Cuentas</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Bancos</li>
    </ol>

    <div class="mb-3 text-end">
        <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#modalCrearBanco">
            <i class="fas fa-plus me-1"></i> Nueva Cuenta Bancaria
        </button>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">
            <i class="fas fa-university me-1 text-primary"></i> Cuentas Bancarias de la Tienda
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Banco</th>
                            <th>Número de Cuenta</th>
                            <th>Tipo / Moneda</th>
                            <th>Cuenta Contable Asociada</th>
                            <th>Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($bancos as $b)
                        <tr>
                            <td>{{ $b->id }}</td>
                            <td class="fw-bold text-primary">{{ $b->nombre }}</td>
                            <td><code>{{ $b->numero_cuenta }}</code></td>
                            <td>{{ $b->tipo_cuenta }} ({{ $b->moneda }})</td>
                            <td>{{ $b->cuenta_contable_nombre ?? 'Sin asignar' }}</td>
                            <td>
                                @if($b->estado == 1)
                                    <span class="badge bg-success">Activo</span>
                                @else
                                    <span class="badge bg-secondary">Inactivo</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalEditarBanco-{{ $b->id }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="{{ route('bancos.destroy', $b->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm {{ $b->estado == 1 ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        <i class="fas {{ $b->estado == 1 ? 'fa-ban' : 'fa-check' }}"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>

                        <!-- MODAL EDITAR BANCO -->
                        <div class="modal fade" id="modalEditarBanco-{{ $b->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form action="{{ route('bancos.update', $b->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header bg-warning">
                                            <h5 class="modal-title">Editar Cuenta Bancaria</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body bg-light">
                                            <div class="mb-2">
                                                <label class="form-label fw-bold">Nombre del Banco *</label>
                                                <input type="text" name="nombre" class="form-control" value="{{ $b->nombre }}" required>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fw-bold">Número de Cuenta *</label>
                                                <input type="text" name="numero_cuenta" class="form-control" value="{{ $b->numero_cuenta }}" required>
                                            </div>
                                            <div class="row g-2 mb-2">
                                                <div class="col-6">
                                                    <label class="form-label fw-bold">Tipo de Cuenta</label>
                                                    <select name="tipo_cuenta" class="form-select">
                                                        <option value="MONETARIA" {{ $b->tipo_cuenta == 'MONETARIA' ? 'selected' : '' }}>Monetaria</option>
                                                        <option value="AHORRO" {{ $b->tipo_cuenta == 'AHORRO' ? 'selected' : '' }}>Ahorro</option>
                                                    </select>
                                                </div>
                                                <div class="col-6">
                                                    <label class="form-label fw-bold">Moneda</label>
                                                    <select name="moneda" class="form-select">
                                                        <option value="GTQ" {{ $b->moneda == 'GTQ' ? 'selected' : '' }}>GTQ (Quetzales)</option>
                                                        <option value="USD" {{ $b->moneda == 'USD' ? 'selected' : '' }}>USD (Dólares)</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fw-bold">Cuenta Contable Asociada</label>
                                                <select name="fkCuentaContable" class="form-select">
                                                    <option value="">-- Ninguna --</option>
                                                    @foreach($cuentasContables as $cc)
                                                        <option value="{{ $cc->id }}" {{ $b->fkCuentaContable == $cc->id ? 'selected' : '' }}>{{ $cc->nombre }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                            <button type="submit" class="btn btn-warning fw-bold">Actualizar</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">No hay cuentas bancarias registradas en esta tienda.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CREAR BANCO -->
<div class="modal fade" id="modalCrearBanco" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('bancos.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Registrar Cuenta Bancaria</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="mb-2">
                        <label class="form-label fw-bold">Nombre del Banco *</label>
                        <input type="text" name="nombre" class="form-control" placeholder="Ej. Banrural, Banco Industrial" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Número de Cuenta *</label>
                        <input type="text" name="numero_cuenta" class="form-control" placeholder="Ej. 3-045-12345-6" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-bold">Tipo de Cuenta</label>
                            <select name="tipo_cuenta" class="form-select">
                                <option value="MONETARIA" selected>Monetaria</option>
                                <option value="AHORRO">Ahorro</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">Moneda</label>
                            <select name="moneda" class="form-select">
                                <option value="GTQ" selected>GTQ (Quetzales)</option>
                                <option value="USD">USD (Dólares)</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Cuenta Contable Asociada (Opcional)</label>
                        <select name="fkCuentaContable" class="form-select">
                            <option value="">-- Ninguna --</option>
                            @foreach($cuentasContables as $cc)
                                <option value="{{ $cc->id }}">{{ $cc->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary fw-bold">Guardar Cuenta</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
