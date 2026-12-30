<nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark">
    <!-- Navbar Brand-->
    <a class="navbar-brand ps-3" href="{{ route('panel') }}">PV-CodeErp</a>
    <!-- Sidebar Toggle-->
    <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0" id="sidebarToggle" href="#!"><i class="fas fa-bars"></i></button>

    @php
        $notifsInventario = auth()->check() ? auth()->user()->unreadNotifications->take(6) : collect();

        $notifsNegocio = (\Illuminate\Support\Facades\Auth::check() && auth()->user()->can('ver-notificaciones-negocio') && \Illuminate\Support\Facades\Schema::hasTable('notificaciones_sistema'))
            ? \App\Models\NotificacionSistema::where('fkTienda', session('user_fkTienda'))
                ->where('leida', false)
                ->orderBy('id', 'desc')
                ->limit(6)
                ->get()
            : collect();

        $totalNotificaciones = $notifsInventario->count() + $notifsNegocio->count();
    @endphp

    <!-- Navbar Derecha (Campana Unificada + Usuario) -->
    <ul class="navbar-nav ms-auto me-0 me-md-3 my-2 my-md-0">
        <!-- Campana Unificada (Inventario + Salud Financiera) -->
        <li class="nav-item dropdown me-2">
            <a class="nav-link dropdown-toggle position-relative" href="#" id="navbarDropdownNotifs" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-bell fa-fw"></i>
                @if($totalNotificaciones > 0)
                    <span class="position-absolute top-1 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                        {{ $totalNotificaciones }}
                    </span>
                @endif
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="navbarDropdownNotifs" style="width: 330px; max-height: 420px; overflow-y: auto;">
                <li class="dropdown-header bg-light fw-bold text-dark d-flex justify-content-between align-items-center">
                    <span>Notificaciones</span>
                    <span class="badge bg-danger">{{ $totalNotificaciones }}</span>
                </li>
@auth
    @php
        $estActualNav = \Illuminate\Support\Facades\DB::table('tienda')
            ->where('idTienda', (int) session('user_fkTienda'))
            ->value('EstatusContable');
    @endphp
    @if($estActualNav === 'I')
        <div class="alert alert-warning rounded-0 mb-0 py-2 px-4 d-flex justify-content-between align-items-center small">
            <span><i class="fas fa-hourglass-half me-1"></i> <strong>Aviso de Suscripción:</strong> Tu factura mensual está pendiente de pago (plazo de 7 días antes de bloqueo).</span>
            <a href="{{ route('suscripcion.cliente') }}" class="btn btn-dark btn-sm fw-bold py-0 px-2">Subir Comprobante</a>
        </div>
    @endif
@endauth

                {{-- 1. Alertas de Inventario (Lotes por vencer y Stock Insuficiente) --}}
                @foreach($notifsInventario as $notification)
                    <li>
                        <a class="dropdown-item small text-wrap py-2 border-bottom" href="{{ url('/productos') }}">
                            <div class="d-flex align-items-center gap-1 mb-1">
                                <span class="badge bg-warning text-dark">INVENTARIO</span>
                                <strong class="text-dark">{{ $notification->data['titulo'] ?? 'Alerta de Stock' }}</strong>
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem;">{{ $notification->data['mensaje'] ?? '' }}</div>
                        </a>
                    </li>
                @endforeach

                {{-- 2. Alertas Financieras y Salud del Negocio --}}
                @foreach($notifsNegocio as $nf)
                    <li>
                        <a class="dropdown-item small text-wrap py-2 border-bottom"
                           href="{{ $nf->url_accion ?? route('reportes.salud_negocio') }}"
                           onclick="fetch('{{ route('notificaciones.leida', $nf->id) }}', {method:'POST', headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'}})">
                            <div class="d-flex align-items-center gap-1 mb-1">
                                <span class="badge bg-{{ $nf->nivel === 'danger' ? 'danger' : ($nf->nivel === 'warning' ? 'warning text-dark' : 'info text-dark') }}">
                                    FINANZAS
                                </span>
                                <strong class="text-dark">{{ $nf->titulo }}</strong>
                            </div>
                            <div class="text-muted" style="font-size: 0.78rem;">{{ Str::limit($nf->mensaje, 95) }}</div>
                        </a>
                    </li>
                @endforeach

                @if($totalNotificaciones === 0)
                    <li class="dropdown-item text-muted small text-center py-3">
                        <i class="fas fa-check-circle text-success d-block mb-1"></i>
                        Sin alertas pendientes
                    </li>
                @endif

                @can('ver-salud-negocio')
                <li>
                    <a class="dropdown-item text-center small fw-bold text-primary py-2" href="{{ route('reportes.salud_negocio') }}">
                        Ver Tablero de Salud del Negocio &rarr;
                    </a>
                </li>
                @endcan
            </ul>
        </li>

        <!-- Menú de Usuario -->
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" id="navbarDropdown" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-user fa-fw"></i></a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item" href="{{ route('profile.index') }}">Configuraciones</a></li>
                <li><a class="dropdown-item" href="#!">Registro de actividad</a></li>
                <li><hr class="dropdown-divider" /></li>
                <li><a class="dropdown-item" href="{{ route('logout') }}">Cerrar sesión</a></li>
            </ul>
        </li>
    </ul>
</nav>
