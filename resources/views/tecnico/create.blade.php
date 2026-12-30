@extends('layouts.app')

@section('title', 'Crear Tecnico')

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/math.js') }}"></script>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Crear Tecnico</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('tecnico.lista') }}">Tecnico</a></li>
        <li class="breadcrumb-item active">Crear Tecnico</li>
    </ol>

    <!-- Formulario para nuevo cliente -->
    <div class="card" id="form-nuevo-cliente">
        <form id="formNuevoCliente" action="{{ route('tecnico.store') }}" method="post" enctype="multipart/form-data">
            @csrf
            <div class="card-body text-bg-light">
                <div class="row g-3">
                    <div class="col-md-6" id="tipo_persona_div">
                        <label for="tipo_persona" class="form-label">Tipo de Tecnico:</label>
                        <select class="form-select" name="tipo_persona" id="tipo_persona" required>
                            <option value="" selected disabled>Seleccione una opción</option>
                            <option value="natural" {{ old('tipo_persona') == 'natural' ? 'selected' : '' }}>Persona natural</option>
                            <option value="juridica" {{ old('tipo_persona') == 'juridica' ? 'selected' : '' }}>Persona jurídica</option>
                            <option value="existe" {{ old('tipo_persona') == 'existe' ? 'selected' : '' }}>Persona ya existe</option>
                        </select>
                        @error('tipo_persona')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6" id="box-razon-social">
                        <label id="label-natural" for="razon_social" class="form-label">Nombres y apellidos:</label>
                        <label id="label-juridica" for="razon_social" class="form-label" style="display: none;">Nombre tecnico:</label>
                        <input type="text" name="razon_social" id="razon_social" class="form-control" value="{{ old('razon_social') }}" required>
                        @error('razon_social')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6" id="direccion-div">
                        <label for="direccion" class="form-label">Dirección:</label>
                        <input type="text" name="direccion" id="direccion" class="form-control" value="{{ old('direccion') }}" required>
                        @error('direccion')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6" id="telefono-div">
                        <label for="telefono" class="form-label">Teléfono:</label>
                        <input type="text" name="telefono" id="telefono" class="form-control" value="{{ old('telefono') }}" required>
                        @error('telefono')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6" id="documento_id_div">
                        <label for="documento_id" class="form-label">Tipo de documento:</label>
                        <select class="form-select" name="documento_id" id="documento_id" required>
                            <option value="" selected disabled>Seleccione una opción</option>
                            @foreach ($documentos as $item)
                            <option value="{{ $item->id }}" {{ old('documento_id') == $item->id ? 'selected' : '' }}>{{ $item->tipo_documento }}</option>
                            @endforeach
                        </select>
                        @error('documento_id')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6" id="numero_documento_div">
                        <label for="numero_documento" class="form-label">Número de documento:</label>
                        <input type="text" name="numero_documento" id="numero_documento" class="form-control" value="{{ old('numero_documento') }}" required>
                        @error('numero_documento')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>
                    <div class="col-md-6" id="numero_documento_div">
                        <label for="numero_eta" class="form-label">Codigo Tecnico Eta:</label>
                        <input type="text" name="numero_eta" id="numero_eta" class="form-control" value="{{ old('numero_eta') }}" required>
                        @error('numero_eta')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6" id="numero_documento_div">
                        <label for="especialidad" class="form-label">Especialidad Tecnico:</label>
                        <input type="text" name="especialidad" id="especialidad" class="form-control" value="{{ old('especialidad') }}" required>
                        @error('especialidad')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                                                                        <!---IMG LOGO---->
                <div class="col-md-6">
                    <label for="password_confirm" class="col-lg-2 col-form-label">Imagen:</label>
                    <div class="col-lg-4">
                        <input type="file" name="image" id="image" accept="image/*" class="form-control" value="{{old('image')}}">
                        @error('image')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text">
                            Elija una fotografia para el perfil de usuario.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('password_confirm')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Email---->
                <div class="col-md-6">
                    <label for="email" class="col-lg-2 col-form-label">Email:</label>
                    <div class="col-lg-4">
                        <input autocomplete="off" type="email" name="email" id="email" class="form-control" value="{{old('email')}}" aria-labelledby="emailHelpBlock">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="emailHelpBlock">
                            Dirección de correo eléctronico
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('email')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Password---->
                <div class="col-md-6">
                    <label for="password" class="col-lg-2 col-form-label">Contraseña:</label>
                    <div class="col-lg-4">
                        <input type="password" name="password" id="password" class="form-control" aria-labelledby="passwordHelpBlock">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="passwordHelpBlock">
                            Escriba una constraseña segura. Debe incluir números.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('password')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Confirm_Password---->
                <div class="col-md-6">
                    <label for="password_confirm" class="col-lg-2 col-form-label">Confirmar:</label>
                    <div class="col-lg-4">
                        <input type="password" name="password_confirm" id="password_confirm" class="form-control" aria-labelledby="passwordConfirmHelpBlock">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="passwordConfirmHelpBlock">
                            Vuelva a escribir su contraseña.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('password_confirm')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>


                <!---Tiendas---->
                <div class="col-md-6">
                    <label for="tienda" class="col-lg-2 col-form-label">Tienda:</label>
                    <div class="col-lg-4">
                        <select name="tienda" id="tienda" class="form-select" aria-labelledby="rolHelpBlock">
                            <option value="" selected disabled>Seleccione:</option>
                            @foreach ($tecnico as $item)
                            <option value="{{$item->idTienda}}" @selected(old('tienda')==$item->Nombre)>{{$item->Nombre}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-6">
                        <div class="form-text" id="rolHelpBlock">
                            Escoja la tienda del Tecnico.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('tienda')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                                <!---Roles---->
                <div class="col-md-6">
                    <label for="role" class="col-lg-2 col-form-label">Rol:</label>
                    <div class="col-lg-4">
                        <select name="role" id="role" class="form-select" aria-labelledby="rolHelpBlock">
                            <option value="" selected disabled>Seleccione:</option>
                            @foreach ($rol as $item)
                            <option value="{{$item->name}}" @selected(old('role')==$item->name)>{{$item->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="rolHelpBlock">
                            Elija un rol.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('role')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                                                <!---Roles---->
                <div class="col-md-6">
                    <label for="role" class="col-lg-2 col-form-label">Usuario:</label>
                    <div class="col-lg-4">
                        <select name="user" id="user" class="form-select" aria-labelledby="rolHelpBlock">
                            <option value="" selected disabled>Seleccione:</option>
                            @foreach ($users as $item)
                            <option value="{{$item->name}}" @selected(old('user')==$item->name)>{{$item->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="rolHelpBlock">
                            Elija un Usuario.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('role')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>


                    <div class="col-md-6">
                        <label for="Estatus" class="form-label">Estatus:</label>
                        <select name="Estatus" id="Estatus" class="form-control">
                            <option value="" disabled selected>Seleccione el Estatus</option>
                            <option value="EI">Inactivo</option>
                            <option value="EA">Activo</option>
                            <option value="EB">Baja</option>
                            <option value="ER">Usuario Root</option>
                        </select>
                        @error('Estatus')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>
                    <div class="col-md-6">
    <div class="form-check form-switch mt-4">
        <input class="form-check-input" type="checkbox" id="chkIngresarPlanilla" name="en_planilla" value="1"
            {{ old('en_planilla', $tecnico->en_planilla ?? 0) == 1 ? 'checked' : '' }}>
        <label class="form-check-label fw-bold" for="chkIngresarPlanilla">
            ¿Ingresar Técnico a Planilla de Pagos?
        </label>
    </div>
</div>

<div id="bloqueDatosPlanillaTecnico" class="row g-3 mt-1 p-3 bg-light border rounded {{ old('en_planilla', $tecnico->en_planilla ?? 0) == 1 ? '' : 'd-none' }}">
    <div class="col-md-3">
        <label class="form-label">Fecha Ingreso:</label>
        <input type="date" name="fecha_ingreso" class="form-control" value="{{ old('fecha_ingreso', date('Y-m-d')) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">Salario Base Mensual (Q):</label>
        <input type="number" step="0.01" name="salario_base_mensual" class="form-control" value="{{ old('salario_base_mensual', 3500.00) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">Bonificación Ley (Q):</label>
        <input type="number" step="0.01" name="bonificacion_incentivo" class="form-control" value="{{ old('bonificacion_incentivo', 250.00) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label">No. Afiliación IGSS:</label>
        <input type="text" name="numero_afiliacion_igss" class="form-control" placeholder="Opcional">
    </div>
</div>

<script>
document.getElementById('chkIngresarPlanilla')?.addEventListener('change', function () {
    document.getElementById('bloqueDatosPlanillaTecnico').classList.toggle('d-none', !this.checked);
});
</script>


                </div>
            </div>
            <div class="card-footer text-center" id="btnguardarnuevo">
                <button type="submit" id="btnGuardar" class="btn btn-primary">Guardar Técnico</button>

            </div>
        </form>
    </div>

    <!-- Formulario para cliente existente -->
    <div class="card mt-4" id="form-cliente-existente" style="display: none;">
        <form id="formClienteExistente" action="{{ route('tecnico.storexist') }}" method="post" enctype="multipart/form-data">
            @csrf
            <div class="card-body text-bg-light">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="persona_id" class="form-label">Tecnico:</label>
                        <select name="persona_id" id="persona_id" class="form-control selectpicker show-tick" data-live-search="true" required>
                            <option value="" disabled selected>Selecciona un Tecnico</option>
                        </select>
                        @error('persona_id')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                                                                        <!---IMG LOGO---->
                <div class="col-md-6">
                    <label for="password_confirm" class="col-lg-2 col-form-label">Imagen:</label>
                    <div class="col-lg-4">
                        <input type="file" name="image" id="image" accept="image/*" class="form-control" value="{{old('image')}}">
                        @error('image')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text">
                            Elija una fotografia para el perfil de usuario.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('password_confirm')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Email---->
                <div class="col-md-6">
                    <label for="email" class="col-lg-2 col-form-label">Email:</label>
                    <div class="col-lg-4">
                        <input autocomplete="off" type="email" name="email" id="email" class="form-control" value="{{old('email')}}" aria-labelledby="emailHelpBlock">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="emailHelpBlock">
                            Dirección de correo eléctronico
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('email')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Password---->
                <div class="col-md-6">
                    <label for="password" class="col-lg-2 col-form-label">Contraseña:</label>
                    <div class="col-lg-4">
                        <input type="password" name="password" id="password" class="form-control" aria-labelledby="passwordHelpBlock">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="passwordHelpBlock">
                            Escriba una constraseña segura. Debe incluir números.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('password')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Confirm_Password---->
                <div class="col-md-6">
                    <label for="password_confirm" class="col-lg-2 col-form-label">Confirmar:</label>
                    <div class="col-lg-4">
                        <input type="password" name="password_confirm" id="password_confirm" class="form-control" aria-labelledby="passwordConfirmHelpBlock">
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="passwordConfirmHelpBlock">
                            Vuelva a escribir su contraseña.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('password_confirm')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                <!---Tiendas---->
                <div class="col-md-6">
                    <label for="tienda" class="col-lg-2 col-form-label">Tienda:</label>
                    <div class="col-lg-4">
                        <select name="tienda" id="tienda" class="form-select" aria-labelledby="rolHelpBlock">
                            <option value="" selected disabled>Seleccione:</option>
                            @foreach ($tecnico as $item)
                            <option value="{{$item->idTienda}}" @selected(old('tienda')==$item->Nombre)>{{$item->Nombre}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="rolHelpBlock">
                            Escoja la tienda del Tecnico.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('tienda')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                                    <div class="col-md-6" id="numero_documento_div">
                        <label for="numero_eta" class="form-label">Codigo Tecnico Eta:</label>
                        <input type="text" name="numero_eta" id="numero_eta" class="form-control" value="{{ old('numero_eta') }}" required>
                        @error('numero_eta')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                    <div class="col-md-6" id="numero_documento_div">
                        <label for="especialidad" class="form-label">Especialidad Tecnico:</label>
                        <input type="text" name="especialidad" id="especialidad" class="form-control" value="{{ old('especialidad') }}" required>
                        @error('especialidad')
                        <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>

                                <!---Roles---->
                <div class="col-md-6">
                    <label for="role" class="col-lg-2 col-form-label">Rol:</label>
                    <div class="col-lg-4">
                        <select name="role" id="role" class="form-select" aria-labelledby="rolHelpBlock">
                            <option value="" selected disabled>Seleccione:</option>
                            @foreach ($rol as $item)
                            <option value="{{$item->name}}" @selected(old('role')==$item->name)>{{$item->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-4">
                        <div class="form-text" id="rolHelpBlock">
                            Elija un rol.
                        </div>
                    </div>
                    <div class="col-lg-2">
                        @error('role')
                        <small class="text-danger">{{'*'.$message}}</small>
                        @enderror
                    </div>
                </div>

                                    <div class="col-md-6">
                        <label for="Estatus" class="form-label">Estatus:</label>
                        <select name="Estatus" id="Estatus" class="form-control">
                            <option value="" disabled selected>Seleccione el Estatus</option>
                            <option value="EI">Inactivo</option>
                            <option value="EA">Activo</option>
                            <option value="EB">Baja</option>
                            <option value="ER">Usuario Root</option>
                        </select>
                        @error('Estatus')
                            <small class="text-danger">{{ '*'.$message }}</small>
                        @enderror
                    </div>
                </div>
            </div>
            <div class="card-footer text-center">
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Si hay errores de validación de Laravel
        @if ($errors->any())
            Swal.fire({
                icon: 'error',
                title: 'Error de validación',
                html: '<ul>@foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach</ul>',
                confirmButtonText: 'Corregir'
            });
        @endif

        // Si hay un mensaje de error personalizado desde el catch del controlador
        @if (session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Operación fallida',
                text: "{{ session('error') }}",
                confirmButtonText: 'Entendido'
            });
        @endif

        // Si todo salió bien
        @if (session('success'))
            Swal.fire({
                icon: 'success',
                title: '¡Éxito!',
                text: "{{ session('success') }}",
                timer: 3000,
                showConfirmButton: false
            });
        @endif
    });

   
</script>

<script>
    $(document).ready(function() {

    // Asegúrate de que el ID del <form> sea exactamente "formNuevoCliente"
$('#formNuevoCliente').on('submit', function(e) {
    e.preventDefault(); // <--- ESTO ES LO QUE EVITA LA PÁGINA BLANCA

    let formData = new FormData(this);

$.ajax({
    url: $(this).attr('action'),
    method: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function(response) {
        // 'response' es el JSON que viste en pantalla
        Swal.fire({
            icon: 'success',
            title: '¡Éxito!',
            text: response.success, // Muestra "Técnico procesado exitosamente"
            showConfirmButton: false,
            timer: 1500
        }).then(() => {
            // ESTA ES LA PARTE QUE HACE LA REDIRECCIÓN
            window.location.href = response.redirect; 
        });
    },
    error: function(xhr) {
        let mensaje = xhr.responseJSON ? xhr.responseJSON.error : "Error desconocido";
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: mensaje
        });
    }
});
});


        // Función para cargar clientes existentes
        function actualizarClientes() {
            $.ajax({
                url: "{{ route('tecnico.obtenerfill') }}",
                method: 'GET',
                success: function(response) {
                    var $select = $('#persona_id');
                    $select.html('').selectpicker('destroy');
                    response.forEach(function(cliente) {
                        $select.append('<option value="' + cliente.id + '">' + cliente.numero_documento + ' - ' + cliente.razon_social + '</option>');
                    });
                    $select.selectpicker();
                },
                error: function(xhr, status, error) {
                    console.error(error);
                }
            });
        }

        // Manejar el cambio en el tipo de persona
        $('#tipo_persona').on('change', function() {
            let selectValue = $(this).val();

            if (selectValue === 'natural' || selectValue === 'juridica') {
                $('#form-nuevo-cliente').show();
                $('#form-cliente-existente').hide();
                $('#label-natural').toggle(selectValue === 'natural');
                $('#label-juridica').toggle(selectValue === 'juridica');
            } else if (selectValue === 'existe') {
                $('#form-nuevo-cliente').hide();
                $('#form-cliente-existente').show();
                actualizarClientes();
            }
        });

    });
</script>
@endpush
