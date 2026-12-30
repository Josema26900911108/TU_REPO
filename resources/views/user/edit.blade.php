@extends('layouts.app')

@section('title','Editar usuario')

@push('css')

@endpush

@section('content')

@include('layouts.partials.alert')

<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Editar Usuario</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('users.index')}}">Usuarios</a></li>
        <li class="breadcrumb-item active">Editar Usuario</li>
    </ol>

    <div class="card text-bg-light">
        <form action="{{ route('users.update',['user' => $user]) }}" method="post" enctype="multipart/form-data">
            @method('PATCH')
            @csrf
            <div class="card-header">
                <p class="mb-0">Nota: Los usuarios son los que pueden ingresar al sistema</p>
            </div>
            <div class="card-body">
                <!---Nombre---->
                <div class="row mb-4">
                    <label for="name" class="col-lg-2 col-form-label">Nombres:</label>
                    <div class="col-lg-4">
                        <input type="text" name="name" id="name" class="form-control" value="{{ old('name', $user->name) }}">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text">
                            Escriba un solo nombre
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('name')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Email---->
                <div class="row mb-4">
                    <label for="email" class="col-lg-2 col-form-label">Email:</label>
                    <div class="col-lg-4">
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $user->email) }}">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text">
                            Dirección de correo electrónico
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('email')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Teléfono WhatsApp---->
                <div class="row mb-4">
                    <label for="telefono" class="col-lg-2 col-form-label">Teléfono (WhatsApp):</label>
                    <div class="col-lg-4">
                        <input type="text" name="telefono" id="telefono" class="form-control" placeholder="Ej. 59202023" value="{{ old('telefono', $user->telefono ?? '') }}">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text">
                            Número de WhatsApp (los usuarios con rol Gerencial reciben alertas de suscripción y salud del negocio).
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('telefono')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Password---->
                <div class="row mb-4">
                    <label for="password" class="col-lg-2 col-form-label">Contraseña:</label>
                    <div class="col-lg-4">
                        <input type="password" name="password" id="password" class="form-control">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text">
                            Escriba una contraseña segura solo si desea cambiarla.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('password')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Confirm_Password---->
                <div class="row mb-4">
                    <label for="password_confirm" class="col-lg-2 col-form-label">Confirmar:</label>
                    <div class="col-lg-4">
                        <input type="password" name="password_confirm" id="password_confirm" class="form-control">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text">
                            Vuelva a escribir su contraseña.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('password_confirm')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---IMG LOGO---->
                <div class="row mb-4">
                    <label for="image" class="col-lg-2 col-form-label">Imagen:</label>
                    <div class="col-lg-4">
                        <input type="file" name="image" id="image" accept="image/*" class="form-control">
                        @error('image')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text">
                            Elija una fotografía para el perfil de usuario.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @if(!empty($user->logo))
                            <img src="{{ $user->logo }}" alt="Avatar" class="rounded-circle border" style="width: 45px; height: 45px; object-fit: cover;">
                        @endif
                    </div>
                </div>

                <!---Roles---->
                <div class="row mb-4">
                    <label for="role" class="col-lg-2 col-form-label">Seleccionar rol:</label>
                    <div class="col-lg-4">
                        @php
                            $rolActual = old('role', $user->roles->pluck('name')->first());
                        @endphp
                        <select name="role" id="role" class="form-select">
                            @foreach ($roles as $item)
                                <option value="{{ $item->name }}" {{ $rolActual == $item->name ? 'selected' : '' }}>
                                    {{ $item->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text">
                            Escoja un rol para el usuario.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('role')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

            </div>
            <div class="card-footer text-center">
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')

@endpush
