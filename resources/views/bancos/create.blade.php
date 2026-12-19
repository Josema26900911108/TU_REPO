@extends('layouts.app')

@section('title', 'Crear Cuenta Bancaria')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Nueva Cuenta Bancaria</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('bancos.index') }}">Bancos</a></li>
        <li class="breadcrumb-item active">Crear</li>
    </ol>

    <div class="card shadow-sm mx-auto" style="max-width: 650px;">
        <div class="card-header bg-primary text-white fw-bold">Datos de la Cuenta Bancaria</div>
        <form action="{{ route('bancos.store') }}" method="POST">
            @csrf
            <div class="card-body bg-light">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nombre del Banco *</label>
                    <input type="text" name="nombre" class="form-control" placeholder="Ej. Banrural, Banco Industrial" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Número de Cuenta *</label>
                    <input type="text" name="numero_cuenta" class="form-control" placeholder="Ej. 3-045-12345-6" required>
                </div>
                <div class="row g-2 mb-3">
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
            <div class="card-footer text-end bg-white">
                <a href="{{ route('bancos.index') }}" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary fw-bold">Guardar Cuenta</button>
            </div>
        </form>
    </div>
</div>
@endsection
