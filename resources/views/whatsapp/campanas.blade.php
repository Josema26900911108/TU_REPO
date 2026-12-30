@extends('layouts.app')

@section('title', 'Campañas Masivas WhatsApp')

@push('css')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endpush


@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center">Campañas Masivas de WhatsApp y Editor Visual</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Campañas WhatsApp</li>
    </ol>

    <div class="row g-4">
        <!-- COLUMNA IZQUIERDA: EDITOR VISUAL DE IMAGEN -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-palette me-1"></i> Diseñador de Flyer Promocional</span>
                    <button type="button" id="btnLimpiarCanvas" class="btn btn-sm btn-outline-light">Limpiar Lienzo</button>
                </div>
                <div class="card-body">
                    <!-- Barra de herramientas del editor -->
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <input type="color" id="colorFondoCanvas" class="form-control form-control-color" value="#198754" title="Color de fondo">
                        <button type="button" class="btn btn-sm btn-primary" id="btnAddTitulo">+ Título Oferta</button>
                        <button type="button" class="btn btn-sm btn-warning fw-bold" id="btnAddPrecio">+ Etiqueta Precio (Q)</button>
                        <button type="button" class="btn btn-sm btn-info text-white" id="btnAddBadge">+ Sello Descuento</button>
                        <label class="btn btn-sm btn-secondary mb-0">
                            <i class="fas fa-image"></i> Subir Foto
                            <input type="file" id="inputSubirFotoCanvas" accept="image/*" hidden>
                        </label>
                        <button type="button" class="btn btn-sm btn-danger" id="btnEliminarObjeto"><i class="fas fa-trash"></i></button>
                    </div>

                    <!-- Selector rápido de producto de la tienda -->
                    <div class="input-group input-group-sm mb-3">
                        <span class="input-group-text">Insertar Producto:</span>
                        <select id="selectProductoCanvas" class="form-select">
                            <option value="">Seleccione un producto con imagen...</option>
                            @foreach($productos as $prod)
                                @if(!empty($prod->img_path))
                                    <option value="{{ asset('storage/productos/' . $prod->img_path) }}" data-nombre="{{ $prod->nombre }}">
                                        {{ $prod->nombre }}
                                    </option>
                                @endif
                            @endforeach
                        </select>
                        <button type="button" id="btnInsertarProductoCanvas" class="btn btn-outline-primary">Agregar</button>
                    </div>

                    <!-- Lienzo Canvas -->
                    <div class="text-center bg-light p-2 border rounded overflow-auto">
                        <canvas id="canvasFlyer" width="500" height="500" class="border shadow-sm mx-auto"></canvas>
                    </div>
                    <small class="text-muted d-block mt-1">Haz doble clic sobre cualquier texto en el lienzo para editarlo. Arrastra o redimensiona desde las esquinas.</small>
                </div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: MENSAJE, ENLACE Y DESTINATARIOS -->
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white fw-bold">
                    <i class="fab fa-whatsapp me-1"></i> Configurar Mensaje y Envío Masivo
                </div>
                <div class="card-body">
                    <form id="formCampanaWa">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nombre de la Campaña *</label>
                            <input type="text" id="wa_titulo" class="form-control" placeholder="Ej. Ofertas de Fin de Semana" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Mensaje Promocional *</label>
                            <textarea id="wa_mensaje" rows="5" class="form-control" placeholder="Hola {nombre}, aprovecha nuestras promociones especiales de hoy..." required></textarea>
                            <small class="text-muted">Usa <code>{nombre}</code> para personalizar automáticamente con el nombre de cada cliente.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Enlace de Acción (Catálogo, Ubicación o Pedido Directo):</label>
                            <input type="url" id="wa_enlace" class="form-control" placeholder="https://...">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Destinatarios:</label>
                            <select id="wa_segmento" class="form-select">
                                <option value="TODOS_CLIENTES">Todos los Clientes Activos con Teléfono ({{ $totalClientesConTelefono }} contactos)</option>
                                <option value="MANUAL">Ingresar Números Manualmente</option>
                            </select>
                        </div>

                        <div class="mb-3 d-none" id="bloqueTelefonosManuales">
                            <label class="form-label">Teléfonos (uno por línea o separados por coma):</label>
                            <textarea id="wa_telefonos_manuales" rows="3" class="form-control" placeholder="59202023, 39741272"></textarea>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="chkIncluirImagenCanvas" checked>
                            <label class="form-check-label fw-bold" for="chkIncluirImagenCanvas">
                                Adjuntar imagen diseñada en el editor
                            </label>
                        </div>

                        <button type="submit" id="btnIniciarCampana" class="btn btn-success w-100 fw-bold">
                            <i class="fas fa-paper-plane me-1"></i> Crear y Enviar Campaña Masiva
                        </button>
                    </form>

                    <!-- Barra de progreso de envío -->
                    <div id="progresoCampanaBox" class="mt-4 d-none">
                        <h6 class="fw-bold text-primary" id="progresoTexto">Enviando mensajes...</h6>
                        <div class="progress" style="height: 22px;">
                            <div id="progresoBarra" class="progress-bar progress-bar-striped progress-bar-animated bg-success" style="width: 0%">0%</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- HISTORIAL DE CAMPAÑAS -->
    <div class="card mt-4 shadow-sm">
        <div class="card-header bg-secondary text-white fw-bold">Historial de Campañas Enviadas</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Campaña</th>
                        <th>Imagen</th>
                        <th>Enlace</th>
                        <th>Destinatarios</th>
                        <th>Enviados</th>
                        <th>Fallidos</th>
                        <th>Estatus</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($campanas as $c)
                    <tr>
                        <td>{{ $c->created_at }}</td>
                        <td class="fw-bold">{{ $c->titulo }}</td>
                        <td>
                            @if($c->imagen_path)
                                <a href="{{ asset('storage/' . $c->imagen_path) }}" target="_blank" class="btn btn-sm btn-outline-primary">Ver Flyer</a>
                            @else
                                Solo texto
                            @endif
                        </td>
                        <td>{{ $c->url_enlace ?? '—' }}</td>
                        <td>{{ $c->total_destinatarios }}</td>
                        <td class="text-success fw-bold">{{ $c->total_enviados }}</td>
                        <td class="text-danger">{{ $c->total_fallidos }}</td>
                        <td>{{ $c->estatus === 'F' ? 'Finalizada' : 'En proceso' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
@push('js')
<script>
$(function () {
    const canvas = new fabric.Canvas('canvasFlyer', { backgroundColor: '#198754' });

    // Textos iniciales de plantilla
    canvas.add(new fabric.IText('¡GRAN OFERTA!', {
        left: 110, top: 40, fontFamily: 'Arial', fontWeight: 'bold', fontSize: 38, fill: '#ffffff'
    }));
    canvas.add(new fabric.IText('Descuentos especiales por tiempo limitado', {
        left: 75, top: 430, fontFamily: 'Arial', fontSize: 20, fill: '#fff3cd'
    }));

    // Cambio de color de fondo (Sintaxis v7)
    $('#colorFondoCanvas').on('input', function () {
        canvas.backgroundColor = this.value;
        canvas.requestRenderAll();
    });

    $('#btnLimpiarCanvas').on('click', function () {
        canvas.clear();
        canvas.backgroundColor = $('#colorFondoCanvas').val();
        canvas.requestRenderAll();
    });

    $('#btnAddTitulo').on('click', function () {
        canvas.add(new fabric.IText('TEXTO AQUÍ', {
            left: 140, top: 120, fontFamily: 'Arial', fontWeight: 'bold', fontSize: 32, fill: '#ffffff'
        }));
    });

    $('#btnAddPrecio').on('click', function () {
        canvas.add(new fabric.IText('Q. 99.00', {
            left: 165, top: 340, fontFamily: 'Arial', fontWeight: 'bold', fontSize: 44, fill: '#ffc107', backgroundColor: '#212529'
        }));
    });

    $('#btnAddBadge').on('click', function () {
        const circle = new fabric.Circle({ radius: 48, fill: '#dc3545', originX: 'center', originY: 'center' });
        const text   = new fabric.IText('-20%\nOFF', { fontSize: 22, fontWeight: 'bold', fill: '#ffffff', textAlign: 'center', originX: 'center', originY: 'center' });
        const group  = new fabric.Group([circle, text], { left: 370, top: 80 });
        canvas.add(group);
    });

    // Subir foto local (Sintaxis v7 con Promesas)
    $('#inputSubirFotoCanvas').on('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = async function (f) {
            const img = await fabric.FabricImage.fromURL(f.target.result);
            img.scaleToWidth(240);
            img.set({ left: 130, top: 140 });
            canvas.add(img);
            canvas.requestRenderAll();
        };
        reader.readAsDataURL(file);
    });

    // Insertar producto desde URL (Sintaxis v7 con Promesas)
    $('#btnInsertarProductoCanvas').on('click', async function () {
        const sel = $('#selectProductoCanvas').find('option:selected');
        const url = sel.val();
        if (!url) return;
        const img = await fabric.FabricImage.fromURL(url, { crossOrigin: 'anonymous' });
        img.scaleToWidth(220);
        img.set({ left: 140, top: 130 });
        canvas.add(img);
        canvas.requestRenderAll();
    });

    $('#btnEliminarObjeto').on('click', function () {
        const obj = canvas.getActiveObject();
        if (obj) canvas.remove(obj);
    });

    $('#wa_segmento').on('change', function () {
        $('#bloqueTelefonosManuales').toggleClass('d-none', $(this).val() !== 'MANUAL');
    });

    // Envío de campaña y procesamiento por lotes
    $('#formCampanaWa').on('submit', function (e) {
        e.preventDefault();
        const incluirImg = $('#chkIncluirImagenCanvas').is(':checked');
        const imgBase64  = incluirImg ? canvas.toDataURL({ format: 'png', quality: 0.9 }) : '';

        $('#btnIniciarCampana').prop('disabled', true);

        $.post("{{ route('whatsapp.campanas.store') }}", {
            _token: '{{ csrf_token() }}',
            titulo: $('#wa_titulo').val(),
            mensaje: $('#wa_mensaje').val(),
            url_enlace: $('#wa_enlace').val(),
            segmento: $('#wa_segmento').val(),
            telefonos_manuales: $('#wa_telefonos_manuales').val(),
            imagen_base64: imgBase64
        })
        .done(function (res) {
            $('#progresoCampanaBox').removeClass('d-none');
            procesarSiguienteLote(res.campana_id, res.total);
        })
        .fail(function (xhr) {
            $('#btnIniciarCampana').prop('disabled', false);
            Swal.fire('Error', xhr.responseJSON?.message || 'No se pudo crear la campaña.', 'error');
        });
    });

    function procesarSiguienteLote(campanaId, total) {
        $.post('/whatsapp/campanas/' + campanaId + '/procesar-lote', { _token: '{{ csrf_token() }}' })
        .done(function (res) {
            const enviados = total - res.restantes;
            const pct = Math.round((enviados / total) * 100);
            $('#progresoBarra').css('width', pct + '%').text(pct + '%');
            $('#progresoTexto').text(`Enviando: ${enviados} de ${total} mensajes...`);

            if (res.finalizado) {
                Swal.fire('¡Campaña Finalizada!', `Se procesaron ${total} destinatarios.`, 'success')
                    .then(() => window.location.reload());
            } else {
                procesarSiguienteLote(campanaId, total);
            }
        });
    }
});
</script>
@endpush
