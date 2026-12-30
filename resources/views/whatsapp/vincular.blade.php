@extends('layouts.app')

@section('title', 'Vincular WhatsApp de la Tienda')

@section('content')
<div class="container-fluid px-4">
    <div class="d-flex justify-content-between align-items-center mt-4 mb-3">
        <div>
            <h3 class="fw-bold mb-0 text-dark">
                <i class="fab fa-whatsapp text-success me-2"></i>WhatsApp de la Tienda — {{ $tienda->Nombre ?? '' }}
            </h3>
            <small class="text-muted">Conecta el número propio de esta tienda para enviar notificaciones, alertas y mensajes a clientes</small>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger py-2 small">{{ session('error') }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-dark text-white fw-bold py-2 d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-qrcode me-1"></i> Conexión de Dispositivo</span>
                    <span id="badgeEstadoWa" class="badge bg-secondary">Verificando...</span>
                </div>
                <div class="card-body text-center py-4">
                    <p class="small text-muted mb-3">
                        Instancia asignada: <strong><code>{{ $instancia }}</code></strong> | Teléfono registrado: <strong>{{ $tienda->Telefono ?: 'Sin teléfono' }}</strong>
                    </p>

                    <!-- Contenedor dinámico del QR -->
                    <div id="contenedorQr" class="my-3 d-none">
                        <div class="p-3 bg-white border rounded d-inline-block shadow-sm">
                            <img id="imgQrCode" src="" alt="Código QR WhatsApp" style="width: 240px; height: 240px;">
                        </div>
                        <p class="small text-primary fw-bold mt-2 mb-0">
                            <i class="fas fa-spinner fa-spin me-1"></i> Abre WhatsApp en tu teléfono → Dispositivos vinculados → Vincular dispositivo y escanea este QR.
                        </p>
                    </div>

                    <!-- Estado Conectado -->
                    <div id="contenedorConectado" class="my-3 d-none">
                        <div class="alert alert-success py-3 mb-3">
                            <i class="fas fa-check-circle fa-2x mb-2 d-block"></i>
                            <strong>¡WhatsApp Conectado y Operativo!</strong>
                            <p class="small mb-0">Todos los mensajes de esta tienda saldrán automáticamente desde su propio número.</p>
                        </div>
                        <form method="POST" action="{{ route('whatsapp.tienda.desconectar') }}" onsubmit="return confirm('¿Deseas desconectar el WhatsApp de esta tienda?');">
                            @csrf
                            <button type="submit" class="btn btn-outline-danger btn-sm fw-bold">
                                <i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión de WhatsApp
                            </button>
                        </form>
                    </div>

                    <!-- Botón para generar QR -->
                    <div id="contenedorBotonQr" class="mt-3">
                        <button type="button" id="btnGenerarQr" class="btn btn-success fw-bold px-4" onclick="solicitarQr()">
                            <i class="fab fa-whatsapp me-1"></i> Generar Código QR para Vincular
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-light fw-bold py-2">
                    <i class="fas fa-info-circle text-primary me-1"></i> ¿Cómo funciona el envío multi-tienda?
                </div>
                <div class="card-body small text-muted">
                    <ul class="mb-0 ps-3">
                        <li class="mb-2"><strong>Línea propia por sucursal:</strong> Cada tienda vincula su propio celular escaneando el QR aquí.</li>
                        <li class="mb-2"><strong>Alertas al dueño:</strong> Las alertas de Oxígeno en Caja, Punto de Equilibrio y reactivación de clientes usan el teléfono registrado en la tienda activa (<code>{{ $tienda->Telefono ?: 'Configurar en Tienda' }}</code>).</li>
                        <li class="mb-0"><strong>Respaldo automático:</strong> Si una tienda aún no vincula su QR, el sistema utiliza la sesión central del servidor sin interrumpir el servicio.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
let intervaloVerificacion = null;

function consultarEstadoWa() {
    fetch("{{ route('whatsapp.tienda.estado') }}")
        .then(r => r.json())
        .then(res => {
            const badge = document.getElementById('badgeEstadoWa');
            const boxConectado = document.getElementById('contenedorConectado');
            const boxQr = document.getElementById('contenedorQr');
            const boxBtn = document.getElementById('contenedorBotonQr');

            if (res.state === 'open') {
                badge.className = 'badge bg-success';
                badge.innerText = 'Conectado (En línea)';
                boxConectado.classList.remove('d-none');
                boxQr.classList.add('d-none');
                boxBtn.classList.add('d-none');
                if (intervaloVerificacion) clearInterval(intervaloVerificacion);
            } else {
                badge.className = 'badge bg-warning text-dark';
                badge.innerText = 'Desconectado';
                boxConectado.classList.add('d-none');
                boxBtn.classList.remove('d-none');
            }
        });
}

function solicitarQr() {
    const btn = document.getElementById('btnGenerarQr');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Generando QR...';

    fetch("{{ route('whatsapp.tienda.qr') }}", {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        }
    })
    .then(r => r.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fab fa-whatsapp me-1"></i> Actualizar Código QR';

        if (res.status === 'qr') {
            document.getElementById('imgQrCode').src = res.qrcode;
            document.getElementById('contenedorQr').classList.remove('d-none');
            if (!intervaloVerificacion) {
                intervaloVerificacion = setInterval(consultarEstadoWa, 4000);
            }
        } else if (res.status === 'connected') {
            consultarEstadoWa();
        } else {
            alert(res.message || 'No se pudo obtener el código QR.');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fab fa-whatsapp me-1"></i> Generar Código QR para Vincular';
        alert('Error de comunicación con el servidor.');
    });
}

document.addEventListener('DOMContentLoaded', consultarEstadoWa);
</script>
@endpush
