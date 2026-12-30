@extends('layouts.app')

@section('title','Editar Caja')

@push('css')
<style>
    #descripcion {
        resize: none;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Editar Caja</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('cash.index')}}">Caja</a></li>
        <li class="breadcrumb-item active">Editar Caja</li>
    </ol>

    <div class="card text-bg-light">
        <form action="{{ route('cash.update', ['cash' => $cash->id]) }}" method="post">
            @method('PATCH')
            @csrf
            <div class="card-body">

                <div class="row g-4">

                    <div class="col-md-6">
                        <label for="Nombre" class="form-label">Nombre:</label>
                        <input type="text" name="Nombre" id="Nombre" class="form-control" value="{{old('Nombre',$cash->Nombre)}}">
                        @error('Nombre')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>

                    <!---Tienda---->
                    <div class="col-md-6">
                        <label for="Tienda" class="form-label">Tienda:</label>
                        <select data-size="4" title="Seleccione una Tienda" data-live-search="true" name="fkTienda" id="fkTienda" class="form-control selectpicker show-tick">
                            @foreach ($Tienda as $item)
                            @if ($cash->fkTienda == $item->idTienda)
                            <option selected value="{{$item->idTienda}}" {{ old('fkTienda') == $item->idTienda ? 'selected' : '' }}>{{$item->Nombre}}</option>
                            @else
                            <option value="{{$item->idTienda}}" {{ old('fkTienda') == $item->idTienda ? 'selected' : '' }}>{{$item->Nombre}}</option>
                            @endif
                            @endforeach
                        </select>
                        @error('fkTienda')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>

                    <div class="col-md-6">
                        <label for="fkCuentaContable" class="form-label">Cuenta Contable Asociada (Gaveta):</label>
                        <select data-size="5" title="Seleccione una Cuenta Contable" data-live-search="true" name="fkCuentaContable" id="fkCuentaContable" class="form-control selectpicker show-tick" required>
                            @foreach ($cuentasContables as $cuenta)
                                <option value="{{ $cuenta->id }}" {{ old('fkCuentaContable', $cash->fkCuentaContable) == $cuenta->id ? 'selected' : '' }}>
                                    {{ $cuenta->formula }} - {{ $cuenta->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('fkCuentaContable')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    
                    <div class="col-md-6">
                        <label for="estatus" class="form-label">Estatus:</label>
                        <select name="Estatus" id="estatus" class="form-control">
                            <option value="" disabled selected>Seleccione el estatus</option>
                            <option value="I" {{ old('Estatus', $cash->Estatus) == 'I' ? 'selected' : '' }}>Inicial</option>
                            <option value="A" {{ old('Estatus', $cash->Estatus) == 'A' ? 'selected' : '' }}>Nuevo</option>
                            <option value="B" {{ old('Estatus', $cash->Estatus) == 'B' ? 'selected' : '' }}>Baja</option>
                            <option value="O" {{ old('Estatus', $cash->Estatus) == 'O' ? 'selected' : '' }}>Abierto</option>
                            <option value="C" {{ old('Estatus', $cash->Estatus) == 'C' ? 'selected' : '' }}>Cerrado</option>
                        </select>
                        @error('Estatus')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>



                </div>

            </div>
            <div class="card-footer text-center">
                <button type="submit" class="btn btn-primary">Actualizar</button>
                <button type="reset" class="btn btn-secondary">Reiniciar</button>
            </div>
        </form>
    </div>


</div>
@endsection

@push('js')
@endpush
