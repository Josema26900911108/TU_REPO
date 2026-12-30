@extends('layouts.app')

@section('title', 'Campañas Masivas WhatsApp')

@push('css')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .studio-toolbar {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 12px;
        }
        .canvas-wrapper-box {
            background-image: radial-gradient(#ced4da 1px, transparent 1px);
            background-size: 16px 16px;
            background-color: #f1f3f5;
            border-radius: 12px;
            padding: 16px;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow-x: auto;
        }
        /* Evita que Tailwind (app.css) desplace o recorte los canvas superpuestos de Fabric.js */
        .canvas-container {
            position: relative !important;
            margin: 0 auto !important;
            width: 500px !important;
            height: 500px !important;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            background: #ffffff;
        }
        .canvas-container canvas {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            max-width: none !important;
            width: 500px !important;
            height: 500px !important;
        }
        .wa-preview-bubble {
            background: #e7ffdb;
            border-radius: 12px 12px 0 12px;
            padding: 10px 14px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.12);
            max-width: 340px;
            font-size: 0.9rem;
            color: #111b21;
            white-space: pre-line;
        }
        .template-pill {
            cursor: pointer;
            transition: transform 0.15s ease;
        }
        .template-pill:hover {
            transform: translateY(-2px);
        }
    </style>
@endpush

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4 text-center fw-bold">
        <i class="fab fa-whatsapp text-success me-2"></i>Campañas Masivas de WhatsApp y Editor Visual
    </h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('panel') }}">Inicio</a></li>
        <li class="breadcrumb-item active">Campañas WhatsApp</li>
    </ol>

    <div class="row g-4">
        <!-- =============================================================== -->
        <!-- COLUMNA IZQUIERDA: EDITOR VISUAL DE IMAGEN                      -->
        <!-- =============================================================== -->
        <div class="col-xl-7">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span><i class="fas fa-palette me-1 text-warning"></i> Diseñador de Flyer Promocional</span>
                    <div class="btn-group btn-group-sm">
                        <button type="button" id="btnDescargarFlyer" class="btn btn-outline-info">
                            <i class="fas fa-download me-1"></i> Descargar PNG
                        </button>
                        <button type="button" id="btnLimpiarCanvas" class="btn btn-outline-light">
                            <i class="fas fa-eraser me-1"></i> Limpiar Lienzo
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Plantillas rápidas -->
                    <div class="mb-3">
                        <label class="small fw-bold text-uppercase text-muted d-block mb-1">Plantillas Rápidas:</label>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-success p-2 template-pill" data-tpl="oferta">
                                <i class="fas fa-bolt me-1"></i> Oferta Flash
                            </span>
                            <span class="badge bg-danger p-2 template-pill" data-tpl="liquidacion">
                                <i class="fas fa-fire me-1"></i> Liquidación Total
                            </span>
                            <span class="badge bg-primary p-2 template-pill" data-tpl="combo">
                                <i class="fas fa-gift me-1"></i> Combo Especial
                            </span>
                            <span class="badge bg-warning text-dark p-2 template-pill" data-tpl="nuevo">
                                <i class="fas fa-star me-1"></i> Nuevo Ingreso
                            </span>
                        </div>
                    </div>

                    <!-- Barra de herramientas del editor -->
                    <div class="studio-toolbar mb-3">
                        <div class="row g-2 align-items-center mb-2">
                            <div class="col-auto">
                                <label class="small fw-bold mb-0">Fondo:</label>
                                <input type="color" id="colorFondoCanvas" class="form-control form-control-color d-inline-block align-middle" value="#198754" title="Color de fondo">
                            </div>
                            <div class="col-auto">
                                <button type="button" id="btnDegradadoFondo" class="btn btn-sm btn-outline-dark" title="Cambiar tono de fondo">
                                    <i class="fas fa-fill-drip"></i> Tonos
                                </button>
                            </div>
                            <div class="col-auto">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-primary" id="btnAddTitulo">+ Título</button>
                                    <button type="button" class="btn btn-outline-primary" id="btnAddSubtitulo">+ Subtítulo</button>
                                    <button type="button" class="btn btn-warning fw-bold" id="btnAddPrecio">+ Precio (Q)</button>
                                </div>
                            </div>
                            <div class="col-auto">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-danger" id="btnAddBadge">+ Sello %</button>
                                    <button type="button" class="btn btn-secondary" id="btnAddCinta">+ Cinta</button>
                                </div>
                            </div>
                        </div>

                        <!-- Propiedades del objeto seleccionado -->
                        <div class="row g-2 align-items-center pt-2 border-top">
                            <div class="col-md-3">
                                <select id="selectFuenteTexto" class="form-select form-select-sm" title="Tipografía">
                                    <option value="Arial">Arial</option>
                                    <option value="Impact">Impact (Gruesa)</option>
                                    <option value="Georgia">Georgia (Elegante)</option>
                                    <option value="Verdana">Verdana</option>
                                    <option value="Courier New">Courier</option>
                                </select>
                            </div>
                            <div class="col-auto">
                                <label class="small mb-0">Color:</label>
                                <input type="color" id="colorObjetoTexto" class="form-control form-control-color form-control-sm d-inline-block align-middle" value="#ffffff" title="Color del texto o forma">
                            </div>
                            <div class="col-auto">
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary" id="btnNegrita" title="Negrita"><i class="fas fa-bold"></i></button>
                                    <button type="button" class="btn btn-outline-secondary" id="btnSombra" title="Sombra"><i class="fas fa-clone"></i></button>
                                    <button type="button" class="btn btn-outline-secondary" id="btnTraerFrente" title="Traer al frente"><i class="fas fa-arrow-up"></i></button>
                                    <button type="button" class="btn btn-outline-secondary" id="btnEnviarAtras" title="Enviar atrás"><i class="fas fa-arrow-down"></i></button>
                                    <button type="button" class="btn btn-outline-secondary" id="btnDuplicarObjeto" title="Duplicar"><i class="fas fa-copy"></i></button>
                                    <button type="button" class="btn btn-danger" id="btnEliminarObjeto" title="Eliminar (Supr)"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>
                            <div class="col-auto ms-auto">
                                <label class="btn btn-sm btn-success mb-0 fw-bold">
                                    <i class="fas fa-image me-1"></i> Subir Foto
                                    <input type="file" id="inputSubirFotoCanvas" accept="image/*" hidden>
                                </label>
                            </div>
                        </div>

                        <!-- Selector rápido de producto de la tienda -->
                        <div class="input-group input-group-sm mt-2">
                            <span class="input-group-text bg-white fw-bold">Insertar Producto:</span>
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
                            <button type="button" id="btnInsertarProductoCanvas" class="btn btn-primary">Agregar</button>
                        </div>
                    </div>

                    <!-- Lienzo Canvas -->
                    <div class="canvas-wrapper-box">
                        <canvas id="canvasFlyer" width="500" height="500"></canvas>
                    </div>
                    <small class="text-muted d-block text-center mt-2">
                        Haz <b>doble clic</b> sobre cualquier texto en el lienzo para editarlo. Arrastra o redimensiona desde las esquinas (tecla <b>Supr</b> para borrar).
                    </small>
                </div>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- COLUMNA DERECHA: MENSAJE, ENLACE Y DESTINATARIOS                -->
        <!-- =============================================================== -->
        <div class="col-xl-5">
            <div class="card shadow-sm border-0">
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
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-bold mb-0">Mensaje Promocional *</label>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-secondary btn-insert-tag" data-tag="{nombre}">+ {nombre}</button>
                                    <button type="button" class="btn btn-outline-secondary btn-insert-tag" data-tag="🔥 ">🔥</button>
                                    <button type="button" class="btn btn-outline-secondary btn-insert-tag" data-tag="✅ ">✅</button>
                                    <button type="button" class="btn btn-outline-secondary btn-insert-tag" data-tag="📲 ">📲</button>
                                </div>
                            </div>
                            <textarea id="wa_mensaje" rows="4" class="form-control" placeholder="Hola {nombre}, aprovecha nuestras promociones especiales de hoy..." required></textarea>
                            <small class="text-muted">Usa <code>{nombre}</code> para personalizar automáticamente con el nombre de cada cliente.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Enlace de Acción (Catálogo, Ubicación o Pedido Directo):</label>
                            <input type="url" id="wa_enlace" class="form-control" placeholder="https://...">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Destinatarios (Tienda Activa):</label>
                            <select id="wa_segmento" class="form-select">
                                <option value="TODOS_CLIENTES">Todos los Clientes Activos con Teléfono ({{ $totalClientesConTelefono }} contactos)</option>
                                <option value="MANUAL">Ingresar Números Manualmente</option>
                            </select>
                        </div>

                        <div class="mb-3 d-none" id="bloqueTelefonosManuales">
                            <label class="form-label">Teléfonos (uno por línea o separados por coma):</label>
                            <textarea id="wa_telefonos_manuales" rows="3" class="form-control" placeholder="59202023, 39741272"></textarea>
                        </div>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" id="chkIncluirImagenCanvas" checked>
                            <label class="form-check-label fw-bold" for="chkIncluirImagenCanvas">
                                Adjuntar imagen diseñada en el editor
                            </label>
                        </div>

                        <!-- Vista previa estilo WhatsApp -->
                        <div class="p-3 rounded mb-3" style="background-color: #efeae2;">
                            <small class="text-muted fw-bold d-block mb-2"><i class="fas fa-mobile-alt me-1"></i> Vista previa en WhatsApp:</small>
                            <div class="wa-preview-bubble ms-auto">
                                <div id="previewWaImgBadge" class="badge bg-success mb-1"><i class="fas fa-image me-1"></i> Flyer Promocional Adjunto</div>
                                <div id="previewWaTexto">Hola Juan Pérez, aprovecha nuestras promociones especiales de hoy...</div>
                                <div id="previewWaEnlace" class="text-primary text-decoration-underline mt-1 small"></div>
                            </div>
                        </div>

                        <button type="submit" id="btnIniciarCampana" class="btn btn-success btn-lg w-100 fw-bold">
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

    <!-- =============================================================== -->
    <!-- HISTORIAL DE CAMPAÑAS ENVIADAS                                  -->
    <!-- =============================================================== -->
    <div class="card mt-4 mb-5 shadow-sm border-0">
        <div class="card-header bg-secondary text-white fw-bold">Historial de Campañas Enviadas</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Campaña</th>
                        <th>Imagen</th>
                        <th>Enlace</th>
                        <th>Destinatarios</th>
                        <th>Enviados</th>
                        <th>Fallidos</th>
                        <th>Estatus / Acción</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($campanas as $c)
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
                        <td>
                            @if($c->estatus === 'F')
                                <span class="badge bg-success">Finalizada</span>
                            @else
                                <span class="badge bg-warning text-dark">En proceso</span>
                                <button type="button"
                                    class="btn btn-sm btn-primary py-0 px-2 ms-1 btn-reanudar-campana"
                                    data-id="{{ $c->id }}"
                                    data-total="{{ $c->total_destinatarios }}">
                                    <i class="fas fa-play me-1"></i> Enviar ahora
                                </button>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-3">No hay campañas registradas en esta tienda.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
@push('js')
<script>
let editorIniciado = false;

function iniciarEditorFlyer() {
    if (editorIniciado) return;
    editorIniciado = true;

    const canvas = new fabric.Canvas('canvasFlyer', {
        backgroundColor: '#198754',
        preserveObjectStacking: true
    });

    function refrescarLienzo() {
        canvas.calcOffset();
        canvas.renderAll();
    }

    function aplicarPlantilla(tipo, conservarImagenes = false) {
        // Guardar referencias de imágenes existentes si el usuario eligió conservarlas
        const imagenesPrevias = conservarImagenes
            ? canvas.getObjects().filter(obj => obj.type === 'image')
            : [];

        canvas.clear();

        if (tipo === 'oferta') {
            canvas.backgroundColor = '#198754';
            canvas.add(new fabric.Rect({
                left: 20, top: 20, width: 460, height: 460,
                fill: 'transparent', stroke: '#fde047', strokeWidth: 3, rx: 14, ry: 14, selectable: false
            }));
            canvas.add(new fabric.IText('¡GRAN OFERTA!', {
                left: 110, top: 40, fontFamily: 'Arial', fontWeight: 'bold', fontSize: 38, fill: '#fde047'
            }));
            canvas.add(new fabric.IText('Descuentos especiales por tiempo limitado', {
                left: 75, top: 430, fontFamily: 'Arial', fontSize: 20, fill: '#fff3cd'
            }));
            canvas.add(new fabric.IText('Q. 99.00', {
                left: 165, top: 355, fontFamily: 'Arial', fontWeight: 'bold', fontSize: 44, fill: '#14532d', backgroundColor: '#fde047'
            }));
        } else if (tipo === 'liquidacion') {
            canvas.backgroundColor = '#b91c1c';
            const circle = new fabric.Circle({ radius: 52, fill: '#facc15', originX: 'center', originY: 'center' });
            const txt    = new fabric.IText('HASTA\n-50%', { fontSize: 22, fontWeight: 'bold', fill: '#7f1d1d', textAlign: 'center', originX: 'center', originY: 'center' });
            canvas.add(new fabric.Group([circle, txt], { left: 360, top: 35 }));
            canvas.add(new fabric.IText('GRAN\nLIQUIDACIÓN', {
                left: 45, top: 45, fontFamily: 'Arial', fontWeight: 'bold', fontSize: 44, fill: '#ffffff', lineHeight: 1.05
            }));
            canvas.add(new fabric.IText('¡Últimas unidades disponibles!', {
                left: 105, top: 425, fontFamily: 'Arial', fontWeight: 'bold', fontSize: 20, fill: '#fef08a'
            }));
        } else if (tipo === 'combo') {
            canvas.backgroundColor = '#1d4ed8';
            canvas.add(new fabric.Rect({ left: 0, top: 0, width: 500, height: 85, fill: '#f59e0b', selectable: false }));
            canvas.add(new fabric.IText('COMBO DEL DÍA', {
                left: 115, top: 20, fontFamily: 'Arial', fontWeight: 'bold', fontSize: 40, fill: '#1e3a8a'
            }));
            canvas.add(new fabric.IText('Lleva más por menos en nuestra tienda', {
                left: 90, top: 430, fontFamily: 'Arial', fontSize: 19, fill: '#ffffff'
            }));
        } else if (tipo === 'nuevo') {
            canvas.backgroundColor = '#1f2937';
            canvas.add(new fabric.IText('NUEVO INGRESO', {
                left: 105, top: 40, fontFamily: 'Georgia', fontWeight: 'bold', fontSize: 34, fill: '#fbbf24'
            }));
            canvas.add(new fabric.IText('Ya disponible en sucursal', {
                left: 135, top: 430, fontFamily: 'Arial', fontSize: 19, fill: '#e5e7eb'
            }));
        }

        // Reinsertar las fotos conservadas encima del fondo nuevo
        imagenesPrevias.forEach(img => canvas.add(img));

        refrescarLienzo();
    }

    // Cargar plantilla inicial
    aplicarPlantilla('oferta');

    // Plantillas rápidas con confirmación y opción de conservar fotos
    $('.template-pill').on('click', function () {
        const tipoPlantilla = $(this).data('tpl');
        const tieneImagenes = canvas.getObjects().some(obj => obj.type === 'image');

        if (tieneImagenes) {
            Swal.fire({
                icon: 'question',
                title: '¿Cambiar de plantilla?',
                text: 'Ya tienes imágenes en tu flyer. ¿Cómo deseas aplicar la nueva plantilla?',
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonColor: '#198754',
                denyButtonColor: '#0d6efd',
                confirmButtonText: 'Mantener mis fotos',
                denyButtonText: 'Reemplazar todo',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    aplicarPlantilla(tipoPlantilla, true);
                } else if (result.isDenied) {
                    aplicarPlantilla(tipoPlantilla, false);
                }
            });
        } else if (canvas.getObjects().length > 4) {
            Swal.fire({
                icon: 'warning',
                title: '¿Cambiar de plantilla?',
                text: 'Se reemplazarán los textos actuales por la nueva plantilla.',
                showCancelButton: true,
                confirmButtonText: 'Sí, cambiar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    aplicarPlantilla(tipoPlantilla, false);
                }
            });
        } else {
            aplicarPlantilla(tipoPlantilla, false);
        }
    });

    // Cambio de color de fondo sólido
    $('#colorFondoCanvas').on('input', function () {
        canvas.backgroundColor = this.value;
        refrescarLienzo();
    });

    // Alternar tonos de fondo
    const tonosDegradado = ['#14532d', '#7f1d1d', '#1e3a8a', '#4c1d95', '#111827'];
    let idxTono = 0;
    $('#btnDegradadoFondo').on('click', function () {
        idxTono = (idxTono + 1) % tonosDegradado.length;
        canvas.backgroundColor = tonosDegradado[idxTono];
        $('#colorFondoCanvas').val(tonosDegradado[idxTono]);
        refrescarLienzo();
    });

    // Limpiar canvas con confirmación
    $('#btnLimpiarCanvas').on('click', function () {
        if (canvas.getObjects().length === 0) return;

        Swal.fire({
            icon: 'warning',
            title: '¿Limpiar todo el lienzo?',
            text: 'Se borrarán todos los textos, formas e imágenes actuales.',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Sí, limpiar todo',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                canvas.clear();
                canvas.backgroundColor = $('#colorFondoCanvas').val();
                refrescarLienzo();
            }
        });
    });

    // Agregar título
    $('#btnAddTitulo').on('click', function () {
        const t = new fabric.IText('TEXTO AQUÍ', {
            left: 140, top: 120, fontFamily: $('#selectFuenteTexto').val(), fontWeight: 'bold', fontSize: 34, fill: $('#colorObjetoTexto').val()
        });
        canvas.add(t);
        canvas.setActiveObject(t);
        refrescarLienzo();
    });

    // Agregar subtítulo
    $('#btnAddSubtitulo').on('click', function () {
        const t = new fabric.IText('Descripción corta aquí', {
            left: 130, top: 185, fontFamily: $('#selectFuenteTexto').val(), fontSize: 22, fill: $('#colorObjetoTexto').val()
        });
        canvas.add(t);
        canvas.setActiveObject(t);
        refrescarLienzo();
    });

    // Agregar precio
    $('#btnAddPrecio').on('click', function () {
        const t = new fabric.IText('Q. 99.00', {
            left: 165, top: 340, fontFamily: 'Arial', fontWeight: 'bold', fontSize: 44, fill: '#ffc107', backgroundColor: '#212529'
        });
        canvas.add(t);
        canvas.setActiveObject(t);
        refrescarLienzo();
    });

    // Agregar etiqueta/badge
    $('#btnAddBadge').on('click', function () {
        const circle = new fabric.Circle({ radius: 48, fill: '#dc2626', originX: 'center', originY: 'center' });
        const text   = new fabric.IText('-20%\nOFF', { fontSize: 22, fontWeight: 'bold', fill: '#ffffff', textAlign: 'center', originX: 'center', originY: 'center' });
        const group  = new fabric.Group([circle, text], { left: 370, top: 80 });
        canvas.add(group);
        canvas.setActiveObject(group);
        refrescarLienzo();
    });

    // Agregar cinta decorativa
    $('#btnAddCinta').on('click', function () {
        const rect = new fabric.Rect({ left: 0, top: 410, width: 500, height: 55, fill: '#facc15' });
        canvas.add(rect);
        canvas.setActiveObject(rect);
        refrescarLienzo();
    });

    // Tipografía, color, negrita, sombra y capas
    $('#selectFuenteTexto').on('change', function () {
        const obj = canvas.getActiveObject();
        if (obj) { obj.set('fontFamily', this.value); refrescarLienzo(); }
    });

    $('#colorObjetoTexto').on('input', function () {
        const obj = canvas.getActiveObject();
        if (obj) { obj.set('fill', this.value); refrescarLienzo(); }
    });

    $('#btnNegrita').on('click', function () {
        const obj = canvas.getActiveObject();
        if (obj && obj.fontWeight !== undefined) {
            obj.set('fontWeight', obj.fontWeight === 'bold' ? 'normal' : 'bold');
            refrescarLienzo();
        }
    });

    $('#btnSombra').on('click', function () {
        const obj = canvas.getActiveObject();
        if (!obj) return;
        obj.set('shadow', obj.shadow ? null : new fabric.Shadow({ color: 'rgba(0,0,0,0.65)', blur: 8, offsetX: 4, offsetY: 4 }));
        refrescarLienzo();
    });

    $('#btnTraerFrente').on('click', function () {
        const obj = canvas.getActiveObject();
        if (obj) { canvas.bringObjectToFront(obj); refrescarLienzo(); }
    });

    $('#btnEnviarAtras').on('click', function () {
        const obj = canvas.getActiveObject();
        if (obj) { canvas.sendObjectToBack(obj); refrescarLienzo(); }
    });

    $('#btnDuplicarObjeto').on('click', async function () {
        const obj = canvas.getActiveObject();
        if (!obj) return;
        const cloned = await obj.clone();
        cloned.set({ left: obj.left + 20, top: obj.top + 20 });
        canvas.add(cloned);
        canvas.setActiveObject(cloned);
        refrescarLienzo();
    });

    $('#btnEliminarObjeto').on('click', function () {
        const obj = canvas.getActiveObject();
        if (obj) {
            canvas.remove(obj);
            refrescarLienzo();
        }
    });

    document.addEventListener('keydown', function (e) {
        if ((e.key === 'Delete' || e.key === 'Backspace') && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
            const obj = canvas.getActiveObject();
            if (obj && !obj.isEditing) {
                canvas.remove(obj);
                refrescarLienzo();
            }
        }
    });

    // Descargar flyer PNG
    $('#btnDescargarFlyer').on('click', function () {
        const link = document.createElement('a');
        link.download = 'flyer-promocional.png';
        link.href = canvas.toDataURL({ format: 'png', quality: 1 });
        link.click();
    });

    // Subir foto local
    $('#inputSubirFotoCanvas').on('change', function (e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = async function (f) {
            const img = await fabric.FabricImage.fromURL(f.target.result);
            img.scaleToWidth(240);
            img.set({ left: 130, top: 140 });
            canvas.add(img);
            canvas.setActiveObject(img);
            refrescarLienzo();
        };
        reader.readAsDataURL(file);
    });

    // Insertar producto desde selector
    $('#btnInsertarProductoCanvas').on('click', async function () {
        const sel = $('#selectProductoCanvas').find('option:selected');
        const url = sel.val();
        if (!url) return;
        const img = await fabric.FabricImage.fromURL(url, { crossOrigin: 'anonymous' });
        img.scaleToWidth(220);
        img.set({ left: 140, top: 130 });
        canvas.add(img);
        canvas.setActiveObject(img);
        refrescarLienzo();
    });

    // Vista previa en tiempo real del mensaje WhatsApp
    function actualizarPreviewWa() {
        const rawTxt = $('#wa_mensaje').val() || 'Hola {nombre}, aprovecha nuestras promociones especiales de hoy...';
        $('#previewWaTexto').text(rawTxt.replace('{nombre}', 'Juan Pérez'));
        const link = $('#wa_enlace').val();
        $('#previewWaEnlace').text(link ? '🔗 ' + link : '');
        $('#previewWaImgBadge').toggleClass('d-none', !$('#chkIncluirImagenCanvas').is(':checked'));
    }

    $('#wa_mensaje, #wa_enlace').on('input', actualizarPreviewWa);
    $('#chkIncluirImagenCanvas').on('change', actualizarPreviewWa);

    $('.btn-insert-tag').on('click', function () {
        const tag = $(this).data('tag');
        const ta  = $('#wa_mensaje');
        ta.val(ta.val() + tag).trigger('input').focus();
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

    $(document).on('click', '.btn-reanudar-campana', function () {
        const id    = $(this).data('id');
        const total = $(this).data('total');
        $('#progresoCampanaBox').removeClass('d-none');
        $('#progresoTexto').text('Reanudando envío de campaña #' + id + '...');
        procesarSiguienteLote(id, total);
    });

    function procesarSiguienteLote(campanaId, total) {
        $.post('/whatsapp/campanas/' + campanaId + '/procesar-lote', { _token: '{{ csrf_token() }}' })
        .done(function (res) {
            const enviados = total - res.restantes;
            const pct = Math.round((enviados / total) * 100);
            $('#progresoBarra').css('width', pct + '%').text(pct + '%');
            $('#progresoTexto').text(`Procesando: ${enviados} de ${total} mensajes...`);

            if (res.finalizado) {
                $('#btnIniciarCampana').prop('disabled', false);
                Swal.fire('¡Campaña Finalizada!', `Se procesaron ${total} destinatarios.`, 'success')
                    .then(() => window.location.reload());
            } else {
                procesarSiguienteLote(campanaId, total);
            }
        })
        .fail(function (xhr) {
            $('#btnIniciarCampana').prop('disabled', false);
            Swal.fire('Error en el envío', xhr.responseJSON?.message || 'El servidor tardó en responder. Recarga para ver el avance.', 'error');
        });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    if (window.fabric) {
        iniciarEditorFlyer();
    } else {
        window.addEventListener('fabric:ready', iniciarEditorFlyer);
    }
});
</script>
@endpush
