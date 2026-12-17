@extends('layouts.app')

@section('title', 'Detalle comprobante')

@push('css')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/css/bootstrap-select.min.css">
<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/math.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endpush


@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Crear Detalle Comprobante</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item"><a href="{{ route('comprobante.index') }}">Comprobantes</a></li>
        <li class="breadcrumb-item active">Crear Detalle Comprobante</li>
    </ol>
</div>

<form action="{{ route('detallecomprobante.store') }}" method="post">
    @csrf

    <div class="container-lg mt-4">
        <div class="row gy-4">
            <div class="col-xl-10 mx-auto">
                <div class="text-white bg-primary p-1 text-center">
                    Detalles de Comprobante
                </div>
                <div class="p-3 border border-3 border-primary">
                    <div class="row">
                        <input type="hidden" id="idcomprobante" value="{{ $comprobanteId }}">

                        <div class="col-12 mb-3">
                            <select name="cuentacontable_id" id="cuentacontable_id" class="form-control selectpicker" data-live-search="true" data-size="10" title="Busque una Cuenta Contable aquí">
                                @foreach ($cuentacontable as $item)
                                    <option value="{{ $item->id }}">{{ $item->formula . '-' . $item->nombre }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 mb-3">
                            <select name="Naturaleza" id="Naturaleza" class="form-control selectpicker" data-live-search="true" data-size="2" title="Elija Naturaleza de la cuenta">
                                <option value="D">Debe</option>
                                <option value="H">Haber</option>
                            </select>
                        </div>

                        <div class="col-sm-12 mb-3">
                            <label for="nombre" class="form-label">Descripción Breve (225 letras):</label>
                            <input type="text" name="nombre" id="nombre" class="form-control" maxlength="225" value="N/A">
                        </div>

                        <div class="col-sm-12 mb-3">
                            <label for="formula" class="form-label">Fórmula:</label>
                            <input type="text" name="formula" id="formula" class="form-control" placeholder="(A/1.12)*12%" pattern="^[A0-9\.\+\-\*\/\(\)%]*$"
                                   title="Solo se permite la letra A mayúscula, números y signos matemáticos (/ * + - % () .)">
                        </div>

                        <div class="col-sm-4 mb-2">
                            <label for="valorminimo" class="form-label">Valor Mínimo:</label>
                            <input type="number" name="valorminimo" id="valorminimo" class="form-control" step="0.1">
                        </div>

                        <div class="col-sm-8 mb-2">
                            <label for="tipo_arqueo" class="form-label fw-bold">Clasificación en Arqueo de Caja:</label>
                            <select name="tipo_arqueo" id="tipo_arqueo" class="form-select">
                                <option value="NO_APLICA" selected>No aplica (Cuentas de IVA, Ventas, Inventario, etc.)</option>
                                <option value="CE">CE - Cuenta de Efectivo (Suma a VD)</option>
                                <option value="VO">VO - Otros Medios (Tarjeta / Transferencia)</option>
                                <option value="CC">CC - Ventas al Crédito</option>
                                <option value="D">D - Descuentos</option>
                                <option value="OG">OG - Otros Gastos / Salidas de Caja</option>
                                <option value="CH">CH - Cheques</option>
                                <option value="VA">VA - Vales</option>
                            </select>
                        </div>

                        <div class="col-12 mb-4 mt-3 text-end">
                            <button id="btn_agregar" class="btn btn-primary" type="button">Agregar</button>
                        </div>

                        <div class="col-12">
                            <div class="table-responsive">
                                <table id="tabla_detalle" class="table table-hover align-middle">
                                    <thead class="bg-primary">
                                        <tr>
                                            <th class="text-white">#</th>
                                            <th class="text-white">Cuenta Contable</th>
                                            <th class="text-white">Naturaleza</th>
                                            <th class="text-white">Fórmula</th>
                                            <th class="text-white">Mínimo</th>
                                            <th class="text-white">Descripción</th>
                                            <th class="text-white">Clasificación Arqueo</th>
                                            <th class="text-white text-center">Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                    <tfoot>
                                        <tr>
                                            <th></th>
                                            <th colspan="4">Sumas DEBE</th>
                                            <th colspan="3"><span id="sumasDEBE">0</span></th>
                                        </tr>
                                        <tr>
                                            <th></th>
                                            <th colspan="4">Sumas HABER</th>
                                            <th colspan="3"><span id="sumasHABER">0</span></th>
                                        </tr>
                                        <tr>
                                            <th></th>
                                            <th colspan="4">Validación</th>
                                            <th colspan="3">
                                                <input type="hidden" name="total" value="0" id="inputTotal">
                                                <span id="total">0</span>
                                            </th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <div class="col-12 mt-4 text-center">
                            <button type="submit" class="btn btn-success" id="guardar">Guardar Detalles Comprobante</button>
                            <button id="cancelar" type="button" class="btn btn-danger ms-2" data-bs-toggle="modal" data-bs-target="#exampleModal">
                                Cancelar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para cancelar -->
    <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="modal-title fs-5" id="exampleModalLabel">Advertencia</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    ¿Seguro que quieres cancelar la creación de detalle comprobante?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button id="btnCancelarCompra" type="button" class="btn btn-danger" data-bs-dismiss="modal" onclick="volverlista()">Confirmar</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
@push('js')
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>

<script>
let cont = 0;
let subtotal = [];
let arrayNaturaleza = [];
let arrayvalorminimo = [];
let sumasDEBE = 0;
let sumasHABER = 0;
let total = 0;

$(document).ready(function() {
    $(document).on('change', '.select-naturaleza-tabla', function() {
    let select = $(this);
    let detalleId = select.attr('data-id');
    let valorAnterior = select.attr('data-anterior') || 'D';
    let nuevoValor = select.val();
    let textoNuevo = select.find('option:selected').text();
    let hiddenInput = select.closest('td').find('.input-hidden-naturaleza');

    // Si es fila nueva aún no guardada en BD, solo actualiza el input oculto
    if (!detalleId) {
        hiddenInput.val(nuevoValor);
        select.attr('data-anterior', nuevoValor);
        return;
    }

    Swal.fire({
        title: '¿Confirmar cambio de Naturaleza?',
        html: 'Se cambiará el lado contable a:<br><strong>' + textoNuevo + '</strong><br><small class="text-muted">Este cambio quedará auditado y aplicará para cualquier caja.</small>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0d6efd',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, actualizar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (!result.isConfirmed) {
            select.val(valorAnterior);
            return;
        }

        select.prop('disabled', true);

        $.ajax({
            url: "{{ route('detallecomprobante.update-naturaleza') }}",
            method: 'POST',
            data: {
                _token: "{{ csrf_token() }}",
                id: detalleId,
                Naturaleza: nuevoValor
            },
            success: function(response) {
                select.prop('disabled', false);
                select.attr('data-anterior', nuevoValor);
                hiddenInput.val(nuevoValor);

                Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2500,
                    timerProgressBar: true
                }).fire({
                    icon: 'success',
                    title: 'Naturaleza actualizada y auditada'
                });
            },
            error: function(xhr) {
                select.prop('disabled', false);
                select.val(valorAnterior);

                let msg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message))
                    ? (xhr.responseJSON.error || xhr.responseJSON.message)
                    : 'No se pudo actualizar la naturaleza.';

                Swal.fire({ icon: 'error', title: 'Error al actualizar', text: msg });
            }
        });
    });
});


$(document).on('change', '.select-tipo-arqueo-tabla', function() {
    let select = $(this);
    let detalleId = select.attr('data-id'); // Usar .attr('data-id') en lugar de .data('id') evita caché de jQuery
    

        let valorAnterior = select.attr('data-anterior') || 'NO_APLICA';
        let nuevoValor = select.val();
        let textoNuevo = select.find('option:selected').text();
        let hiddenInput = select.closest('td').find('.input-hidden-arqueo');

        // Si es una fila nueva que aún no existe en BD, solo actualizamos el input oculto del form
        if (!detalleId) {
            hiddenInput.val(nuevoValor);
            select.attr('data-anterior', nuevoValor);
            return;
        }

        Swal.fire({
            title: '¿Confirmar cambio de estructura?',
            html: 'Se actualizará la clasificación de arqueo a:<br><strong>' + textoNuevo + '</strong><br><small class="text-muted">Este cambio aplicará para cualquier caja que utilice este documento.</small>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#0d6efd',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Sí, actualizar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) {
                select.val(valorAnterior);
                return;
            }

            select.prop('disabled', true);

            $.ajax({
                url: "{{ route('detallecomprobante.update-arqueo-detalle') }}",
                method: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    id: detalleId,
                    tipo_arqueo: nuevoValor
                },
                success: function(response) {
                    select.prop('disabled', false);
                    select.attr('data-anterior', nuevoValor);
                    hiddenInput.val(nuevoValor);

                    Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2500,
                        timerProgressBar: true
                    }).fire({
                        icon: 'success',
                        title: 'Clasificación actualizada en la plantilla'
                    });
                },
                error: function(xhr) {
                    select.prop('disabled', false);
                    select.val(valorAnterior);

                    let msg = (xhr.responseJSON && (xhr.responseJSON.error || xhr.responseJSON.message))
                        ? (xhr.responseJSON.error || xhr.responseJSON.message)
                        : 'No se pudo actualizar el tipo de arqueo.';

                    Swal.fire({
                        icon: 'error',
                        title: 'Error al actualizar',
                        text: msg
                    });
                }
            });
        });
    });

    $('#btn_agregar').click(function() {
        agregarProducto();
    });

    $('#btnCancelarCompra').click(function() {
        cancelarCompra();
    });

    disableButtons();
    MostrarCuentas();
});

function agregarProducto() {
    let idcomprobante = $('#idcomprobante').val();
    let idcuentacontable = $('#cuentacontable_id option:selected').val();
    let txtcuentacontable = $('#cuentacontable_id option:selected').text();

    let Naturaleza = $('#Naturaleza option:selected').val();
    let txtNaturaleza = $('#Naturaleza option:selected').text();
    let nombre = $('#nombre').val();
    let formulas = $('#formula').val();
    let valorminimo = $('#valorminimo').val();
    let tipoArqueo = $('#tipo_arqueo').val() || 'NO_APLICA';

    if (!idcuentacontable || !Naturaleza || !nombre || !formulas || valorminimo === '') {
        showModal('Le faltan campos por llenar');
        return;
    }

    let resultado = 0;
    try {
        let formulaEvaluada = formulas.replace(/A/g, valorminimo);
        resultado = parseFloat(math.evaluate(formulaEvaluada).toFixed(2));
    } catch (e) {
        showModal('La fórmula matemática tiene un error de sintaxis');
        return;
    }

    if (isNaN(resultado) || resultado <= 0) {
        showModal('Los valores deben ser mayores a cero, su sentido lo define DEBE o HABER');
        return;
    }

    if (Naturaleza === 'D') {
        sumasDEBE = round(sumasDEBE + resultado);
    } else {
        sumasHABER = round(sumasHABER + resultado);
    }

    subtotal[cont] = round(sumasDEBE - sumasHABER);
    arrayNaturaleza[cont] = Naturaleza;
    arrayvalorminimo[cont] = resultado;
    total = round(sumasDEBE - sumasHABER);

    // Mantiene el input oculto de idcomprobante dentro de la primera celda para no desfasar las 8 columnas
    let fila = '<tr id="fila' + cont + '">' +
        '<th>' +
            '<input type="hidden" name="arrayidcomprobante[]" value="' + idcomprobante + '">' +
            (cont + 1) +
        '</th>' +
        '<td><input type="hidden" name="arraycuentacontable_id[]" value="' + idcuentacontable + '">' + txtcuentacontable + '</td>' +
        '<td><input type="hidden" name="arrayNaturaleza[]" value="' + Naturaleza + '">' + txtNaturaleza + '</td>' +
        '<td><input type="hidden" name="arrayformula[]" value="' + formulas + '">' + formulas + '</td>' +
        '<td><input type="hidden" name="arrayvalorminimo[]" value="' + resultado + '">' + resultado + '</td>' +
        '<td><input type="hidden" name="arraynombre[]" value="' + nombre + '">' + nombre + '</td>' +
        '<td>' +
            '<input type="hidden" class="input-hidden-arqueo" name="arraytipo_arqueo[]" value="' + tipoArqueo + '">' +
            generarSelectArqueoHtml('', tipoArqueo) +
        '</td>' +
        '<td class="text-center"><button class="btn btn-danger btn-sm" type="button" onClick="eliminarProducto(' + cont + ')"><i class="fa-solid fa-trash"></i></button></td>' +
        '</tr>';

    $('#tabla_detalle tbody').append(fila);
    limpiarCampos();
    cont++;
    disableButtons();

    $('#sumasDEBE').html(sumasDEBE);
    $('#sumasHABER').html(sumasHABER);
    $('#total').html(total);
    $('#inputTotal').val(total);
}
function MostrarCuentas() {
    let idcomprobantes = $('#idcomprobante').val();

    $.ajax({
        url: "{{ route('detallecomprobante.obtener') }}",
        method: 'POST',
        data: {
            idcomprobante: idcomprobantes,
            _token: "{{ csrf_token() }}"
        },
        success: function(response) {
            let html = '';

response.forEach(function(row) {
    let idDetalle = row.id_detalle || '';
    let idcuentacontable = row.idcuentacontable;
    let txtcuentacontable = row.nombre_cuenta || row.nombre;
    let descripcion = row.descripcion_detalle || 'N/A';
    let Naturaleza = row.Naturaleza;
    let formulas = row.formula;
    let resultado = parseFloat(row.resultado || 0);
    let tipoArqueo = row.tipo_arqueo || 'NO_APLICA';

                let txtNaturaleza = (Naturaleza === 'H') ? 'HABER' : 'DEBE';

                if (Naturaleza === 'D') {
                    sumasDEBE = round(sumasDEBE + resultado);
                } else {
                    sumasHABER = round(sumasHABER + resultado);
                }

                arrayNaturaleza[cont] = Naturaleza;
                arrayvalorminimo[cont] = resultado;

                let indiceFila = cont;
                cont++;

                html += '<tr id="fila' + indiceFila + '">' +
                    '<th>' +
                        '<input type="hidden" name="arrayidcomprobante[]" value="' + idcomprobantes + '">' +
                        cont +
                    '</th>' +
                    '<td><input type="hidden" name="arraycuentacontable_id[]" value="' + idcuentacontable + '">' + txtcuentacontable + '</td>' +
                    '<td>' +
                        '<input type="hidden" class="input-hidden-naturaleza" name="arrayNaturaleza[]" value="' + Naturaleza + '">' +
                        generarSelectNaturalezaHtml(idDetalle, Naturaleza) +
                    '</td>' +
                    '<td><input type="hidden" name="arrayformula[]" value="' + formulas + '">' + formulas + '</td>' +
                    '<td><input type="hidden" name="arrayvalorminimo[]" value="' + resultado + '">' + resultado + '</td>' +
                    '<td><input type="hidden" name="arraynombre[]" value="' + descripcion + '">' + descripcion + '</td>' +
                    '<td>' +
                        '<input type="hidden" class="input-hidden-arqueo" name="arraytipo_arqueo[]" value="' + tipoArqueo + '">' +
                        generarSelectArqueoHtml(idDetalle, tipoArqueo) +
                    '</td>' +
                    '<td class="text-center"><button class="btn btn-danger btn-sm" type="button" onClick="eliminarProducto(' + indiceFila + ')"><i class="fa-solid fa-trash"></i></button></td>' +
                    '</tr>';
            });

            total = round(sumasDEBE - sumasHABER);
            $('#sumasDEBE').html(sumasDEBE);
            $('#sumasHABER').html(sumasHABER);
            $('#total').html(total);
            $('#inputTotal').val(total);

            $('#tabla_detalle tbody').html(html);
            disableButtons();
        },
        error: function(xhr, status, error) {
            console.error("Error en AJAX:", error);
            console.log("Respuesta del servidor:", xhr.responseText);
        }
    });
}

function generarSelectNaturalezaHtml(idDetalle, valorActual) {
    let actual = (valorActual || 'D').toUpperCase();
    return '<select class="form-select form-select-sm select-naturaleza-tabla" ' +
           'data-id="' + (idDetalle || '') + '" ' +
           'data-anterior="' + actual + '">' +
           '<option value="D" ' + (actual === 'D' ? 'selected' : '') + '>Debe (D)</option>' +
           '<option value="H" ' + (actual === 'H' ? 'selected' : '') + '>Haber (H)</option>' +
           '</select>';
}

function generarSelectArqueoHtml(idDetalle, valorActual) {
    const opciones = [
        { val: 'NO_APLICA', text: 'No aplica' },
        { val: 'CE', text: 'CE - Cuenta de Efectivo' },
        { val: 'VO', text: 'VO - Otros Medios' },
        { val: 'CC', text: 'CC - Ventas a Crédito' },
        { val: 'D',  text: 'D - Descuentos' },
        { val: 'OG', text: 'OG - Otros Gastos / Salidas' },
        { val: 'CH', text: 'CH - Cheques' },
        { val: 'VA', text: 'VA - Vales' }
    ];

    let actual = valorActual || 'NO_APLICA';
    let html = '<select class="form-select form-select-sm select-tipo-arqueo-tabla" ' +
               'data-id="' + (idDetalle || '') + '" ' +
               'data-anterior="' + actual + '">';

    opciones.forEach(function(op) {
        let selected = (op.val === actual) ? 'selected' : '';
        html += '<option value="' + op.val + '" ' + selected + '>' + op.text + '</option>';
    });

    html += '</select>';
    return html;
}

function eliminarProducto(indice) {
    let naturaleza = arrayNaturaleza[indice];
    let monto = parseFloat(arrayvalorminimo[indice] || 0);

    if (naturaleza === 'D') {
        sumasDEBE = round(sumasDEBE - monto);
    } else {
        sumasHABER = round(sumasHABER - monto);
    }

    total = round(sumasDEBE - sumasHABER);

    $('#sumasDEBE').html(sumasDEBE);
    $('#sumasHABER').html(sumasHABER);
    $('#total').html(total);
    $('#inputTotal').val(total);

    $('#fila' + indice).remove();
    disableButtons();
}

function cancelarCompra() {
    $('#tabla_detalle tbody').empty();
    cont = 0;
    subtotal = [];
    arrayNaturaleza = [];
    arrayvalorminimo = [];
    sumasDEBE = 0;
    sumasHABER = 0;
    total = 0;

    $('#sumasDEBE').html('0');
    $('#sumasHABER').html('0');
    $('#total').html('0');
    $('#inputTotal').val(0);

    limpiarCampos();
    disableButtons();
}

function volverlista() {
    window.location.href = "{{ url('/comprobante') }}";
}

function disableButtons() {
    if (total !== 0 || cont === 0) {
        $('#guardar').prop('disabled', cont === 0);
    } else {
        $('#guardar').prop('disabled', false);
    }
}

function limpiarCampos() {
    $('#cuentacontable_id').selectpicker('val', '');
    $('#Naturaleza').selectpicker('val', '');
    $('#nombre').val('N/A');
    $('#formula').val('');
    $('#valorminimo').val('');
    $('#tipo_arqueo').val('NO_APLICA');
}

function round(num, decimales = 2) {
    var signo = (num >= 0 ? 1 : -1);
    num = num * signo;
    if (decimales === 0) return signo * Math.round(num);
    num = num.toString().split('e');
    num = Math.round(+(num[0] + 'e' + (num[1] ? (+num[1] + decimales) : decimales)));
    num = num.toString().split('e');
    return signo * (num[0] + 'e' + (num[1] ? (+num[1] - decimales) : -decimales));
}

function showModal(message, icon = 'error') {
    Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer);
            toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
    }).fire({
        icon: icon,
        title: message
    });
}
</script>
@endpush
