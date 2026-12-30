<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="Sistema de ventas de abarrotes" />
        <meta name="author" content="SakCode" />
        <title>PV-CodeErp - @yield('title')</title>

        @stack('css-datatable')
        <link href="{{ asset('css/styles.css') }}" rel="stylesheet" />
        <script src="{{ asset('js/all.js') }}"></script>
        @stack('css')
        <script src="{{ asset('js/jquery.min.js') }}"></script>
        <script>
            if (typeof Swal === 'undefined') {
                document.write('<script src="https://jsdelivr.net"><\/script>');
            }
        </script>
    </head>


<body class="sb-nav-fixed">

    <x-navigation-header />

    <div id="layoutSidenav">

        <x-navigation-menu />

        <div id="layoutSidenav_content">

            @auth
                @php
                    $fkTiendaActiva = session('user_fkTienda');
                    $turnoPendienteBanner = null;

                    if ($fkTiendaActiva) {
                        $turnoPendienteBanner = \Illuminate\Support\Facades\DB::table('ArqueoCaja as a')
                            ->join('cash_registers as cr', 'cr.id', '=', 'a.fkCaja')
                            ->where('a.user_id', auth()->id())
                            ->where('a.fkTienda', $fkTiendaActiva)
                            ->where('cr.fkTienda', $fkTiendaActiva)
                            ->whereRaw("TRIM(UPPER(a.Estatus)) = 'A'")
                            ->select('a.idArqueoCaja', 'a.created_at', 'cr.Nombre as nombre_caja')
                            ->first();
                    }

                    $horasAbierta = $turnoPendienteBanner
                        ? \Carbon\Carbon::parse($turnoPendienteBanner->created_at)->diffInHours(now())
                        : 0;
                @endphp

                @if($turnoPendienteBanner && $horasAbierta >= 8)
                    <div class="alert alert-danger d-flex justify-content-between align-items-center rounded-0 mb-0 py-2 px-4 shadow-sm">
                        <div>
                            <i class="fas fa-bell me-2"></i>
                            <strong>¡Turno de Caja Excedido!</strong> Tu caja <b>{{ $turnoPendienteBanner->nombre_caja }}</b> (Turno #{{ $turnoPendienteBanner->idArqueoCaja }}) lleva abierta <b>{{ $horasAbierta }} horas</b> (desde {{ \Carbon\Carbon::parse($turnoPendienteBanner->created_at)->format('d/m/Y H:i') }}).
                        </div>
                        <a href="{{ route('cash.index') }}" class="btn btn-sm btn-light fw-bold">
                            Cerrar Caja Ahora
                        </a>
                    </div>
                @endif
            @endauth


            <main>
                @yield('content')
            </main>

            <x-footer />

        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js" integrity="sha384-HwwvtgBNo3bZJJLYd8oVXjrBZt8cqVSpeBNS5n7C8IVInixGAoxmnlMuBnhbgrkm" crossorigin="anonymous"></script>
    <script src="{{ asset('js/scripts.js') }}"></script>

    @if(session('alerta_caja_abierta'))
        @php $alertaCaja = session('alerta_caja_abierta'); @endphp
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'warning',
                    title: '⚠️ ¡Tienes una Caja Abierta!',
                    html: 'La <b>{{ $alertaCaja["nombre_caja"] }}</b> (Turno #{{ $alertaCaja["idArqueoCaja"] }}) sigue abierta desde el <b>{{ $alertaCaja["fecha"] }}</b>.<br><br>Por seguridad contable debes realizar el arqueo antes de cerrar sesión.',
                    showCancelButton: true,
                    confirmButtonColor: '#198754',
                    cancelButtonColor: '#dc3545',
                    confirmButtonText: 'Ir a Cerrar Caja',
                    cancelButtonText: 'Salir dejando caja abierta',
                    allowOutsideClick: false
                }).then((result) => {
                    if (!result.isConfirmed) {
                        window.location.href = "{{ route('logout', ['forzar_logout' => 1]) }}";
                    }
                });
            });
        </script>
    @endif

    @if(session('alerta_tecnico_ordenes'))
        @php $alertaTec = session('alerta_tecnico_ordenes'); @endphp
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'warning',
                    title: '⚠️ Órdenes de Trabajo Iniciadas',
                    html: 'Hola <b>{{ $alertaTec["tecnico"] }}</b>, tienes <b>{{ $alertaTec["total"] }}</b> orden(es) iniciada(s) sin cerrar: <b>{{ $alertaTec["ordenes"] }}</b>.<br><br>Se envió una notificación al teléfono <b>{{ $alertaTec["telefono"] }}</b>.',
                    showCancelButton: true,
                    confirmButtonColor: '#0d6efd',
                    cancelButtonColor: '#dc3545',
                    confirmButtonText: 'Volver a mis Órdenes',
                    cancelButtonText: 'Salir de todas formas',
                    allowOutsideClick: false
                }).then((result) => {
                    if (!result.isConfirmed) {
                        window.location.href = "{{ route('logout', ['forzar_logout' => 1]) }}";
                    }
                });
            });
        </script>
    @endif

    @stack('js')

</body>

</html>
