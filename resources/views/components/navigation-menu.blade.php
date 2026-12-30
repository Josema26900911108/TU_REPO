<div id="layoutSidenav_nav">
    <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
        <div class="sb-sidenav-menu">
            <div class="nav">

                <div class="sb-sidenav-menu-heading">Inicio</div>
                <a class="nav-link" href="{{ route('panel') }}">
                    <div class="sb-nav-link-icon"><i class="fas fa-tachometer-alt"></i></div>
                    Panel
                </a>

                <!---div class="sb-sidenav-menu-heading">Interface</div>
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseLayouts" aria-expanded="false" aria-controls="collapseLayouts">
                    <div class="sb-nav-link-icon"><i class="fas fa-columns"></i></div>
                    Layouts
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse" id="collapseLayouts" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordion">
                    <nav class="sb-sidenav-menu-nested nav">
                        <a class="nav-link" href="layout-static.html">Static Navigation</a>
                        <a class="nav-link" href="layout-sidenav-light.html">Light Sidenav</a>
                    </nav>
                </div>
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapsePages" aria-expanded="false" aria-controls="collapsePages">
                    <div class="sb-nav-link-icon"><i class="fas fa-book-open"></i></div>
                    Pages
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse" id="collapsePages" aria-labelledby="headingTwo" data-bs-parent="#sidenavAccordion">
                    <nav class="sb-sidenav-menu-nested nav accordion" id="sidenavAccordionPages">
                        <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#pagesCollapseAuth" aria-expanded="false" aria-controls="pagesCollapseAuth">
                            Authentication
                            <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                        </a>
                        <div class="collapse" id="pagesCollapseAuth" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordionPages">
                            <nav class="sb-sidenav-menu-nested nav">
                                <a class="nav-link" href="login.html">Login</a>
                                <a class="nav-link" href="register.html">Register</a>
                                <a class="nav-link" href="password.html">Forgot Password</a>
                            </nav>
                        </div>
                        <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#pagesCollapseError" aria-expanded="false" aria-controls="pagesCollapseError">
                            Error
                            <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                        </a>
                        <div class="collapse" id="pagesCollapseError" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordionPages">
                            <nav class="sb-sidenav-menu-nested nav">
                                <a class="nav-link" href="401.html">401 Page</a>
                                <a class="nav-link" href="404.html">404 Page</a>
                                <a class="nav-link" href="500.html">500 Page</a>
                            </nav>
                        </div>
                    </nav>
                </div--->

                <div class="sb-sidenav-menu-heading">Modulos</div>

                <!----Compras---->
                @can('ver-compra')
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseCompras" aria-expanded="false" aria-controls="collapseLayouts">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-store"></i></div>
                    Compras
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse" id="collapseCompras" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordion">
                    <nav class="sb-sidenav-menu-nested nav">
                        @can('ver-compra')
                        <a class="nav-link" href="{{ route('compras.index') }}">Ver</a>
                        @endcan
                        @can('crear-compra')
                        <a class="nav-link" href="{{ route('compras.create') }}">Crear</a>
                        @endcan
                        @can('reporte-compra')
                        <a class="nav-link" href="{{ route('compra.comprareporte') }}"><i class="fa-solid fa-chart-pie"></i>Reporte Compras</a>
                        @endcan
                        @can('carga-masiva-compras')
                        <a class="nav-link" href="{{ route('carga.masiva.compra') }}"><i class="fas fa-file-upload"></i>Subir Masivo</a>
                        @endcan
                    </nav>
                </div>
                @endcan

                <!----Ventas---->
                @can('ver-venta')
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseVentas" aria-expanded="false" aria-controls="collapseLayouts">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-cart-shopping"></i></div>
                    Ventas
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse" id="collapseVentas" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordion">
                    <nav class="sb-sidenav-menu-nested nav">
                        @can('ver-venta')
                        <a class="nav-link" href="{{ route('ventas.index') }}">Ver</a>
                        @endcan
                        @can('crear-venta')
                        <a class="nav-link" href="{{ route('ventas.create') }}">Crear</a>
                        @endcan
                        @can('cobrar-ventadirecta')
                        <a class="nav-link" href="{{ route('arqueocaja.cobventasdir') }}">Cobrar Venta Directa</a>
                        @endcan

                        @can('reporte-venta')
                        <a class="nav-link" href="{{ route('ventas.ventasreporte') }}"><i class="fa-solid fa-chart-pie"></i>Reporte Ventas</a>
<a class="nav-link" href="{{ route('devvent.devolucionventasreporte') }}">
    <!-- Icono SVG ajustado a tamaño de menú (18px a 20px) -->
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="margin-right: 8px; vertical-align: middle;">
        <!-- Caja de producto -->
        <path d="M21 8.5V17C21 18.1046 20.1046 19 19 19H5C3.89543 19 3 18.1046 3 17V8.5M21 8.5L12 3L3 8.5M21 8.5L12 14L3 8.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>

        <!-- Círculo de fondo para la flecha -->
        <circle cx="17" cy="15" r="5" fill="white" stroke="#EF4444" stroke-width="1.5"/>

        <!-- Flecha de retorno -->
        <path d="M18.5 14.5C18.5 14.5 17.5 13.5 16 13.5C14.5 13.5 13.5 14.5 13.5 16M13.5 16L12.5 15M13.5 16L14.5 17" stroke="#EF4444" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
    <span>Devoluciones Ventas</span>
</a>

                        @endcan


                    </nav>
                </div>
                @endcan

                                <!----Reporteria---->
                @can('ver-reporteria')
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseReporteria" aria-expanded="false" aria-controls="collapseLayouts">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-chart-simple"></i></div>
                    Reporteria
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse" id="collapseReporteria" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordion">
                    <nav class="sb-sidenav-menu-nested nav">
                        @can('ver-diario')
                        <a class="nav-link" href="{{ route('reporte.diario') }}"><i class="fas fa-book-dead"></i>Diario</a>
                        @endcan
                        @can('ver-mayor')
                        <a class="nav-link" href="{{ route('reporte.mayor') }}"><i class="fas fa-book-open"></i>Mayor</a>
                        @endcan
                        @can('ver-balance')
                        <a class="nav-link" href="{{ route('reporte.balance') }}"><i class="fas fa-book-quran"></i>Balance</a>
                        @endcan
                        @can('ver-puntodeequilibrio')
                        <a class="nav-link" href="{{ route('reporte.puntodeequilibrio') }}"><i class="fas fa-book-journal-whills"></i>Punto Equilibrio</a>
                        @endcan
                        @can('ver-kardex')
                        <a class="nav-link" href="{{ route('reporte.kardeinventario') }}"><i class="fas fa-book-journal-whills"></i>Karde Inventario</a>
                        @endcan
                        @can('ver-utilidades')
                        <a class="nav-link" href="{{ route('reporte.utilidades') }}"><i class="fas fa-book-bookmark"></i>Utilidad</a>
                        @endcan
                        @can('ver-flujoefectivo')
                        <a class="nav-link" href="{{ route('reporte.flujoefectivo') }}"><i class="fas fa-book-atlas"></i>Flujo Efectivo</a>
                        @endcan



                    </nav>
                </div>
                @endcan
                @can('ver-presupuesto')
                <a class="nav-link {{ request()->routeIs('presupuesto.index') ? 'active' : '' }}" href="{{ route('presupuesto.index') }}">
                    <div class="sb-nav-link-icon"><i class="fas fa-sitemap"></i></div>
                    Presupuesto y Equilibrio
                </a>
                @endcan

                @can('ver-salud-negocio')
                <a class="nav-link {{ request()->routeIs('reportes.salud_negocio') ? 'active' : '' }}" href="{{ route('reportes.salud_negocio') }}">
                    <div class="sb-nav-link-icon"><i class="fas fa-heartbeat text-danger"></i></div>
                    Salud y Crecimiento
                </a>
                @endcan


                @can('firmar-liquidacion')
                    @php
                        $tecnicoLogueado = \Illuminate\Support\Facades\DB::table('tecnico')
                            ->where('fkuser', auth()->id())
                            ->first();

                        $pagosPendientesFirma = $tecnicoLogueado
                            ? \Illuminate\Support\Facades\DB::table('liquidacion_tecnicos')
                                ->where('fkTecnico', $tecnicoLogueado->id)
                                ->where('estatus', 'PE')
                                ->count()
                            : 0;
                    @endphp

                    @if($tecnicoLogueado)
                        <a class="nav-link {{ request()->routeIs('pagotecnico.mios') ? 'active' : '' }}" href="{{ route('pagotecnico.mios') }}">
                            <div class="sb-nav-link-icon"><i class="fas fa-file-invoice-dollar"></i></div>
                            Mis Pagos y Firmas
                            @if($pagosPendientesFirma > 0)
                                <span class="badge bg-danger ms-2">{{ $pagosPendientesFirma }}</span>
                            @endif
                        </a>
                    @endif
                @endcan


                {{-- Contabilidad y Pólizas --}}
                @canany(['ver-foliocontable', 'crear-foliocontable', 'ver-comprobante', 'ver-balance'])
                <a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseContabilidad" aria-expanded="false" aria-controls="collapseContabilidad">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-scale-balanced"></i></div>
                    Contabilidad
                    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                </a>
                <div class="collapse" id="collapseContabilidad" aria-labelledby="headingContabilidad" data-bs-parent="#sidenavAccordion">
                    <nav class="sb-sidenav-menu-nested nav">
                        @canany(['ver-foliocontable', 'crear-foliocontable'])
                        <a class="nav-link" href="{{ route('folios.index') }}">
                            <i class="fa-solid fa-file-invoice-dollar me-2"></i>Pólizas y Pagos
                        </a>
                        @endcanany

                        @can('ver-comprobante')
                        <a class="nav-link" href="{{ route('cuentas.index') }}">
                            <i class="fa-solid fa-sitemap me-2"></i>Árbol de Cuentas
                        </a>
                        <a class="nav-link" href="{{ route('comprobante.index') }}">
                            <i class="fa-solid fa-file-contract me-2"></i>Comprobantes
                        </a>
                        @endcan

                        @can('ver-balance')
                        <a class="nav-link" href="{{ route('contabilidad.estados') }}">
                            <i class="fa-solid fa-chart-pie me-2"></i>Estados Financieros
                        </a>
                        @endcan
                    </nav>
                </div>
                @endcanany

                @canany(['ver-planilla', 'crear-planilla', 'editar-planilla', 'contabilizar-planilla'])
                    <a class="nav-link" href="{{ route('planillas.index') }}">
                        <div class="sb-nav-link-icon"><i class="fas fa-users-cog"></i></div>
                        Planilla y Horarios
                    </a>
                @endcanany

                @canany(['ver-suscripcion', 'cambiar-plan-suscripcion', 'pagar-factura-suscripcion'])
                    <a class="nav-link" href="{{ route('suscripciones.prorrateo.index') }}">
                        <div class="sb-nav-link-icon"><i class="fas fa-layer-group"></i></div>
                        Suscripciones y Planes
                    </a>
                @endcanany

                @canany(['ver-campana-whatsapp', 'crear-campana-whatsapp'])
                    <a class="nav-link" href="{{ route('whatsapp.campanas.index') }}">
                        <div class="sb-nav-link-icon"><i class="fab fa-whatsapp"></i></div>
                        Campañas WhatsApp
                    </a>
                @endcanany


                @can('ver-categoria')
                <a class="nav-link" href="{{ route('categorias.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-tag"></i></div>
                    Categorías
                </a>
                @endcan

                @can('ver-presentacione')
                <a class="nav-link" href="{{ route('presentaciones.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-box-archive"></i></div>
                    Presentaciones
                </a>
                @endcan

                @can('ver-centro')
                <a class="nav-link" href="{{ route('centros.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                    Centros de Costo
                </a>
                @endcan

                @can('ver-centroorganizacion')
                <a class="nav-link" href="{{ route('centroorganizaciones.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-sitemap"></i></div>
                    Organizacion Centros
                </a>
                @endcan

                @can('ver-marca')
                <a class="nav-link" href="{{ route('marcas.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-bullhorn"></i></div>
                    Marcas
                </a>
                @endcan

                @can('ver-producto')
                <a class="nav-link" href="{{ route('productos.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-brands fa-shopify"></i></div>
                    Productos
                </a>
                @endcan

                @can('ver-producto')
                <a class="nav-link" href="{{ route('reglas.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-tag"></i></div>
                    Reglas de Precio
                </a>
                @endcan

                @can('ver-caja')
                <a class="nav-link" href="{{ route('cash.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-cash-register">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" transform="rotate(0)"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round" stroke="#CCCCCC" stroke-width="2.496">
                        <path d="M21 18L20.1703 11.7771C20.0391 10.7932 19.9735 10.3012 19.7392 9.93082C19.5327 9.60444 19.2362 9.34481 18.8854 9.1833C18.4873 9 17.991 9 16.9983 9H7.00165C6.00904 9 5.51274 9 5.11461 9.1833C4.76381 9.34481 4.46727 9.60444 4.26081 9.93082C4.0265 10.3012 3.96091 10.7932 3.82972 11.7771L3 18M21 18H3M21 18V19.4C21 19.9601 21 20.2401 20.891 20.454C20.7951 20.6422 20.6422 20.7951 20.454 20.891C20.2401 21 19.9601 21 19.4 21H4.6C4.03995 21 3.75992 21 3.54601 20.891C3.35785 20.7951 3.20487 20.6422 3.10899 20.454C3 20.2401 3 19.9601 3 19.4V18M7.5 12V12.01M10.5 12V12.01M9 15V15.01M12 15V15.01M15 15V15.01M13.5 12V12.01M16.5 12V12.01M9 9V6M5.8 6H12.2C12.48 6 12.62 6 12.727 5.9455C12.8211 5.89757 12.8976 5.82108 12.9455 5.727C13 5.62004 13 5.48003 13 5.2V3.8C13 3.51997 13 3.37996 12.9455 3.273C12.8976 3.17892 12.8211 3.10243 12.727 3.0545C12.62 3 12.48 3 12.2 3H5.8C5.51997 3 5.37996 3 5.273 3.0545C5.17892 3.10243 5.10243 3.17892 5.0545 3.273C5 3.37996 5 3.51997 5 3.8V5.2C5 5.48003 5 5.62004 5.0545 5.727C5.10243 5.82108 5.17892 5.89757 5.273 5.9455C5.37996 6 5.51997 6 5.8 6Z" stroke="#1323a0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path> </g><g id="SVGRepo_iconCarrier"> <path d="M21 18L20.1703 11.7771C20.0391 10.7932 19.9735 10.3012 19.7392 9.93082C19.5327 9.60444 19.2362 9.34481 18.8854 9.1833C18.4873 9 17.991 9 16.9983 9H7.00165C6.00904 9 5.51274 9 5.11461 9.1833C4.76381 9.34481 4.46727 9.60444 4.26081 9.93082C4.0265 10.3012 3.96091 10.7932 3.82972 11.7771L3 18M21 18H3M21 18V19.4C21 19.9601 21 20.2401 20.891 20.454C20.7951 20.6422 20.6422 20.7951 20.454 20.891C20.2401 21 19.9601 21 19.4 21H4.6C4.03995 21 3.75992 21 3.54601 20.891C3.35785 20.7951 3.20487 20.6422 3.10899 20.454C3 20.2401 3 19.9601 3 19.4V18M7.5 12V12.01M10.5 12V12.01M9 15V15.01M12 15V15.01M15 15V15.01M13.5 12V12.01M16.5 12V12.01M9 9V6M5.8 6H12.2C12.48 6 12.62 6 12.727 5.9455C12.8211 5.89757 12.8976 5.82108 12.9455 5.727C13 5.62004 13 5.48003 13 5.2V3.8C13 3.51997 13 3.37996 12.9455 3.273C12.8976 3.17892 12.8211 3.10243 12.727 3.0545C12.62 3 12.48 3 12.2 3H5.8C5.51997 3 5.37996 3 5.273 3.0545C5.17892 3.10243 5.10243 3.17892 5.0545 3.273C5 3.37996 5 3.51997 5 3.8V5.2C5 5.48003 5 5.62004 5.0545 5.727C5.10243 5.82108 5.17892 5.89757 5.273 5.9455C5.37996 6 5.51997 6 5.8 6Z" stroke="#1323a0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        </path>
                    </g>
                </svg>
                    </i></div>
                    Caja
                </a>
                @endcan

                @can('ver-usuariotienda')
                <a class="nav-link" href="{{ route('userstore.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-shop-lock">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" transform="rotate(0)"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round" stroke="#CCCCCC" stroke-width="2.496">
                        <path d="M21 18L20.1703 11.7771C20.0391 10.7932 19.9735 10.3012 19.7392 9.93082C19.5327 9.60444 19.2362 9.34481 18.8854 9.1833C18.4873 9 17.991 9 16.9983 9H7.00165C6.00904 9 5.51274 9 5.11461 9.1833C4.76381 9.34481 4.46727 9.60444 4.26081 9.93082C4.0265 10.3012 3.96091 10.7932 3.82972 11.7771L3 18M21 18H3M21 18V19.4C21 19.9601 21 20.2401 20.891 20.454C20.7951 20.6422 20.6422 20.7951 20.454 20.891C20.2401 21 19.9601 21 19.4 21H4.6C4.03995 21 3.75992 21 3.54601 20.891C3.35785 20.7951 3.20487 20.6422 3.10899 20.454C3 20.2401 3 19.9601 3 19.4V18M7.5 12V12.01M10.5 12V12.01M9 15V15.01M12 15V15.01M15 15V15.01M13.5 12V12.01M16.5 12V12.01M9 9V6M5.8 6H12.2C12.48 6 12.62 6 12.727 5.9455C12.8211 5.89757 12.8976 5.82108 12.9455 5.727C13 5.62004 13 5.48003 13 5.2V3.8C13 3.51997 13 3.37996 12.9455 3.273C12.8976 3.17892 12.8211 3.10243 12.727 3.0545C12.62 3 12.48 3 12.2 3H5.8C5.51997 3 5.37996 3 5.273 3.0545C5.17892 3.10243 5.10243 3.17892 5.0545 3.273C5 3.37996 5 3.51997 5 3.8V5.2C5 5.48003 5 5.62004 5.0545 5.727C5.10243 5.82108 5.17892 5.89757 5.273 5.9455C5.37996 6 5.51997 6 5.8 6Z" stroke="#1323a0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path> </g><g id="SVGRepo_iconCarrier"> <path d="M21 18L20.1703 11.7771C20.0391 10.7932 19.9735 10.3012 19.7392 9.93082C19.5327 9.60444 19.2362 9.34481 18.8854 9.1833C18.4873 9 17.991 9 16.9983 9H7.00165C6.00904 9 5.51274 9 5.11461 9.1833C4.76381 9.34481 4.46727 9.60444 4.26081 9.93082C4.0265 10.3012 3.96091 10.7932 3.82972 11.7771L3 18M21 18H3M21 18V19.4C21 19.9601 21 20.2401 20.891 20.454C20.7951 20.6422 20.6422 20.7951 20.454 20.891C20.2401 21 19.9601 21 19.4 21H4.6C4.03995 21 3.75992 21 3.54601 20.891C3.35785 20.7951 3.20487 20.6422 3.10899 20.454C3 20.2401 3 19.9601 3 19.4V18M7.5 12V12.01M10.5 12V12.01M9 15V15.01M12 15V15.01M15 15V15.01M13.5 12V12.01M16.5 12V12.01M9 9V6M5.8 6H12.2C12.48 6 12.62 6 12.727 5.9455C12.8211 5.89757 12.8976 5.82108 12.9455 5.727C13 5.62004 13 5.48003 13 5.2V3.8C13 3.51997 13 3.37996 12.9455 3.273C12.8976 3.17892 12.8211 3.10243 12.727 3.0545C12.62 3 12.48 3 12.2 3H5.8C5.51997 3 5.37996 3 5.273 3.0545C5.17892 3.10243 5.10243 3.17892 5.0545 3.273C5 3.37996 5 3.51997 5 3.8V5.2C5 5.48003 5 5.62004 5.0545 5.727C5.10243 5.82108 5.17892 5.89757 5.273 5.9455C5.37996 6 5.51997 6 5.8 6Z" stroke="#1323a0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        </path>
                    </g>
                </svg>
                    </i></div>
                    Usuarios Tienda
                </a>
                @endcan

                @can('ver-tienda')
                <a class="nav-link" href="{{ route('tienda.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-store">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" transform="rotate(0)"><g id="SVGRepo_bgCarrier" stroke-width="0"></g><g id="SVGRepo_tracerCarrier" stroke-linecap="round" stroke-linejoin="round" stroke="#CCCCCC" stroke-width="2.496">
                        <path d="M21 18L20.1703 11.7771C20.0391 10.7932 19.9735 10.3012 19.7392 9.93082C19.5327 9.60444 19.2362 9.34481 18.8854 9.1833C18.4873 9 17.991 9 16.9983 9H7.00165C6.00904 9 5.51274 9 5.11461 9.1833C4.76381 9.34481 4.46727 9.60444 4.26081 9.93082C4.0265 10.3012 3.96091 10.7932 3.82972 11.7771L3 18M21 18H3M21 18V19.4C21 19.9601 21 20.2401 20.891 20.454C20.7951 20.6422 20.6422 20.7951 20.454 20.891C20.2401 21 19.9601 21 19.4 21H4.6C4.03995 21 3.75992 21 3.54601 20.891C3.35785 20.7951 3.20487 20.6422 3.10899 20.454C3 20.2401 3 19.9601 3 19.4V18M7.5 12V12.01M10.5 12V12.01M9 15V15.01M12 15V15.01M15 15V15.01M13.5 12V12.01M16.5 12V12.01M9 9V6M5.8 6H12.2C12.48 6 12.62 6 12.727 5.9455C12.8211 5.89757 12.8976 5.82108 12.9455 5.727C13 5.62004 13 5.48003 13 5.2V3.8C13 3.51997 13 3.37996 12.9455 3.273C12.8976 3.17892 12.8211 3.10243 12.727 3.0545C12.62 3 12.48 3 12.2 3H5.8C5.51997 3 5.37996 3 5.273 3.0545C5.17892 3.10243 5.10243 3.17892 5.0545 3.273C5 3.37996 5 3.51997 5 3.8V5.2C5 5.48003 5 5.62004 5.0545 5.727C5.10243 5.82108 5.17892 5.89757 5.273 5.9455C5.37996 6 5.51997 6 5.8 6Z" stroke="#1323a0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path> </g><g id="SVGRepo_iconCarrier"> <path d="M21 18L20.1703 11.7771C20.0391 10.7932 19.9735 10.3012 19.7392 9.93082C19.5327 9.60444 19.2362 9.34481 18.8854 9.1833C18.4873 9 17.991 9 16.9983 9H7.00165C6.00904 9 5.51274 9 5.11461 9.1833C4.76381 9.34481 4.46727 9.60444 4.26081 9.93082C4.0265 10.3012 3.96091 10.7932 3.82972 11.7771L3 18M21 18H3M21 18V19.4C21 19.9601 21 20.2401 20.891 20.454C20.7951 20.6422 20.6422 20.7951 20.454 20.891C20.2401 21 19.9601 21 19.4 21H4.6C4.03995 21 3.75992 21 3.54601 20.891C3.35785 20.7951 3.20487 20.6422 3.10899 20.454C3 20.2401 3 19.9601 3 19.4V18M7.5 12V12.01M10.5 12V12.01M9 15V15.01M12 15V15.01M15 15V15.01M13.5 12V12.01M16.5 12V12.01M9 9V6M5.8 6H12.2C12.48 6 12.62 6 12.727 5.9455C12.8211 5.89757 12.8976 5.82108 12.9455 5.727C13 5.62004 13 5.48003 13 5.2V3.8C13 3.51997 13 3.37996 12.9455 3.273C12.8976 3.17892 12.8211 3.10243 12.727 3.0545C12.62 3 12.48 3 12.2 3H5.8C5.51997 3 5.37996 3 5.273 3.0545C5.17892 3.10243 5.10243 3.17892 5.0545 3.273C5 3.37996 5 3.51997 5 3.8V5.2C5 5.48003 5 5.62004 5.0545 5.727C5.10243 5.82108 5.17892 5.89757 5.273 5.9455C5.37996 6 5.51997 6 5.8 6Z" stroke="#1323a0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        </path>
                    </g>
                </svg>
                    </i></div>
                    Tienda
                </a>
                @endcan

                @can('ver-cliente')
                <a class="nav-link" href="{{ route('clientes.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-users"></i></div>
                    Clientes
                </a>
                @endcan
                @can('ver-rutacliente')
                <a class="nav-link" href="{{ route('rutas.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-route"></i></div>


                    Rutas de Clientes
                </a>
                @endcan

                                @can('ver-materialmanoobra')
                <a class="nav-link" href="{{ route('manoobramaterial.lista') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-cubes"></i></div>
                    Material/Mano de Obra
                </a>
                @endcan
                {{-- 🚀 NUEVA SECCIÓN: BOTÓN DE CONCILIACIÓN MASIVA INTEGRADO --}}
                @can('ver-conciliacion') {{-- Utiliza el permiso adecuado para los administradores que auditan --}}
                <a class="nav-link" href="{{ route('conciliacion.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-scale-balanced"></i></div>
                    Conciliación de Órdenes
                </a>
                @endcan
                @can('ver-eta')
                <a class="nav-link" href="{{ route('etadirect.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-route"></i></div>
                    Eta
                </a>
                @endcan

                @can('ver-mb51')
                <a class="nav-link" href="{{ route('mb51.importar') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-clipboard-check"></i></div>
                    MB51
                </a>
                @endcan

                @can('ver-tecnico')
                <a class="nav-link" href="{{ route('pagotecnico.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-credit-card"></i></div>
                    Pagos Tecnicos
                </a>
                @endcan

                @can('ver-produccion-tecnicos')
                    <a class="nav-link" href="{{ route('tecnicos.produccion.general') }}">
                        <div class="sb-nav-link-icon"><i class="fas fa-hard-hat"></i></div>
                        Producción Técnicos
                    </a>
                @endcan


                @can('ver-documentosap')
                <a class="nav-link" href="{{ route('documentosap.lista') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-file-text"></i></div>
                    Cargar Documentos Sap
                </a>
                @endcan

                @can('ver-existenciasap')
                <a class="nav-link" href="{{ route('stocksap.index') }}">
                    <!-- CAMBIO: fa-boxes-stacked -->
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                    Cargar Existencias Sap
                </a>
                @endcan

                @can('ver-movimientomateriales')
                <a class="nav-link" href="{{ route('movimientomateriales.lista') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-dolly"></i></div>
                    Movimiento Material
                </a>
                @endcan



                @can('ver-arbrmanoobra')
                <a class="nav-link" href="{{ route('abrmanoobra.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-people-carry"></i></div>
                    Arbol Materiales y Mano de Obra (Paso 1)
                </a>
                @endcan

                @can('ver-treematerialescategoria')
                <a class="nav-link" href="{{ route('treematerialescategoria.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-project-diagram"></i></div>
                    Arbol condicion de materiales (Paso 2)
                </a>
                @endcan

                                @can('ver-arbolmaterial')
                <a class="nav-link" href="{{ route('arbolmateriales.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-sort-amount-desc"></i></div>
                    Estructura Expedientes Pago (Paso 3)
                </a>
                @endcan

<!--- Tecnicos ---->
@can('ver-tecnico')
<a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseTecnicos" aria-expanded="false" aria-controls="collapseTecnicos">
    <div class="sb-nav-link-icon"><i class="fa-solid fa-person-digging"></i></div>
    Técnicos
    <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
</a>
<div class="collapse" id="collapseTecnicos" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordion">
    <nav class="sb-sidenav-menu-nested nav">        
                
        @can('ver-tecnico')
        <a class="nav-link" href="{{ route('tecnico.lista') }}">
            <div class="sb-nav-link-icon"><i class="fa-solid fa-vcard"></i></div>
            Técnico/Piloto
        </a>
        @endcan

        @can('ver-bucketOrdenesGeneral')
        <!-- Cambiado para apuntar a la ruta del Bucket pasando el ID si es necesario -->
        <a class="nav-link" href="{{ route('ver-bucketOrdenesGeneral') }}">
            <div class="sb-nav-link-icon"><i class="fa-solid fa-bucket"></i></div>
            Bucket Órdenes General
        </a>                        
        @endcan

        @can('ver-despacho-piloto')
        <a class="nav-link" href="{{ route('piloto.despacho') }}">
            <div class="sb-nav-link-icon"><i class="fa-solid fa-truck-ramp-box"></i></div>
            Mi Despacho Diario
        </a>
        @endcan
    </nav>
</div>
@endcan


                @can('buckets-tecnicos')
                <a class="nav-link" href="{{ route('tecnico.buckettecnico') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-vcard"></i></div>
                    Bucket Tecnico/Piloto
                </a>
                @endcan

                @can('ver-proveedore')
                <a class="nav-link" href="{{ route('proveedores.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-truck"></i></div>
                    Proveedores
                </a>
                @endcan

                @hasrole('administrador')
                <div class="sb-sidenav-menu-heading">OTROS</div>
                @endhasrole

                @can('ver-user')
                <a class="nav-link" href="{{ route('users.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-user"></i></div>
                    Usuarios
                </a>
                @endcan

                @can('ver-role')
                <a class="nav-link" href="{{ route('roles.index') }}">
                    <div class="sb-nav-link-icon"><i class="fa-solid fa-person-circle-plus"></i></div>
                    Roles
                </a>
                @endcan
                @can('ver-permiso')
                <a class="nav-link" href="{{ route('permiso.index') }}">
                    <div class="sb-nav-link-icon">
                        <i class="fa-solid fa-key"></i>
                    </div>
                    Permisos
                </a>
            @endcan
            @can('ver-comprobante')
            <a class="nav-link" href="{{ route('comprobante.index') }}">
                <div class="sb-nav-link-icon">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
                Comprobantes/Documentos
            </a>
        @endcan
        {{-- Enlace para el Dueño del Negocio (subir comprobantes y ver vigencia) --}}
@can('gestionar-mi-suscripcion')
    <a class="nav-link {{ request()->routeIs('suscripcion.cliente') ? 'active' : '' }}" href="{{ route('suscripcion.cliente') }}">
        <div class="sb-nav-link-icon"><i class="fas fa-credit-card text-warning"></i></div>
        Mi Suscripción
    </a>
@endcan

{{-- Enlace para el Administrador SaaS (emitir cobros mensuales y validar boletas) --}}
@can('administrar-suscripciones-saas')
    <a class="nav-link {{ request()->routeIs('suscripcion.admin') ? 'active' : '' }}" href="{{ route('suscripcion.admin') }}">
        <div class="sb-nav-link-icon"><i class="fas fa-server text-info"></i></div>
        Suscripciones SaaS
    </a>
@endcan

        @can('ver-comprobante')
        <a class="nav-link" href="{{ route('cuentas.index') }}">
            <div class="sb-nav-link-icon">
                <i class="fa-solid fa-gears"></i>
            </div>
            Cuentas Contables
        </a>
    @endcan
<style>
.contenedor-centro {
  display: flex;
  justify-content: center;  /* Centra horizontalmente */
  align-items: center;      /* Centra verticalmente */
}

.img-redonda {
  width: 80px;
  height: 80px;
  object-fit: cover;
  object-position: center; /* Puedes ajustar el valor vertical */
  border-radius: 50%;
  border: 2px solid #ccc;
  display: block;
  margin: 0 auto;
}


</style>

            </div>
        </div>
        <div class="sb-sidenav-footer">
            <div class="small" style="aling:right;">Bienvenido: {{ auth()->user()->name }}</div><br>
<div class="contenedor-centro">
    @if(auth()->user()->logo)
        @php
            

// Tomamos los primeros 30 caracteres para asegurar que quepa el prefijo completo si existe
$inicio = substr(auth()->user()->logo, 0, 30);

// 1. CASO A: Si ya viene con el prefijo completo del navegador de origen
if (str_starts_with($inicio, 'data:image/')) {
    $mime = ''; // No agregamos nada porque la cadena ya lo incluye todo
} 
// 2. CASO B: Si es Base64 puro (identificamos por su firma mágica)
elseif (str_starts_with($inicio, 'UklGR')) {
    $mime = 'data:image/webp;base64,';
} elseif (str_starts_with($inicio, '/9j/')) {
    $mime = 'data:image/jpeg;base64,';
} elseif (str_starts_with($inicio, 'iVBORw')) {
    $mime = 'data:image/png;base64,';
} elseif (str_starts_with($inicio, 'R0lG')) {
    $mime = 'data:image/gif;base64,';
} 
// 3. RESPALDO: Por si acaso es un Base64 puro pero de otro formato
else {
    $mime = 'data:image/webp;base64,'; 
}

        @endphp
        {{ str_starts_with($inicio, 'image/') }}
        <!-- Renderizado final unificado -->
        <img class="img-redonda" src="data:{{ $mime.auth()->user()->logo }}" alt="Logo">
    @else
        <div style="background: #ccc; width:100%; height:100%; display:flex; align-items:center; justify-content:center;">Sin Logo</div>
    @endif
</div>


    
</div>




    </nav>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Obtener la URL actual SIN el hash
    const currentUrl = window.location.href.split('#')[0];
    const currentPath = window.location.pathname;

    // Seleccionar todos los enlaces del sidebar
    const navLinks = document.querySelectorAll('#layoutSidenav_nav .nav-link');

    navLinks.forEach(link => {
        const linkUrl = link.href;

        // Ignorar enlaces que son solo para collapse (#)
        if (linkUrl.includes('#')) return;

        // Comparar URLs (sin hash)
        const cleanLinkUrl = linkUrl.split('#')[0];

        if (cleanLinkUrl === currentUrl ||
            currentPath === new URL(linkUrl).pathname) {

            // Marcar como activo
            link.classList.add('active');

            // Si está dentro de un acordeón, expandirlo
            const parentCollapse = link.closest('.collapse');
            if (parentCollapse) {
                parentCollapse.classList.add('show');

                // También marcar el enlace padre como activo
                const parentLink = parentCollapse.previousElementSibling;
                if (parentLink && parentLink.classList.contains('nav-link')) {
                    parentLink.classList.add('active');
                    parentLink.setAttribute('aria-expanded', 'true');
                }
            }
        }
    });

    
    const collapseLinks = document.querySelectorAll('#layoutSidenav_nav .nav-link[href="#"]');
    collapseLinks.forEach(link => {
        if (link.classList.contains('active')) {
            link.setAttribute('aria-expanded', 'true');
            const targetId = link.getAttribute('data-bs-target');
            if (targetId) {
                const targetCollapse = document.querySelector(targetId);
                if (targetCollapse) {
                    targetCollapse.classList.add('show');
                }
            }
        }
    });
});
</script>

<style>
/* Agrega estilos para el nav-link activo */
#layoutSidenav_nav .nav-link.active {
    background-color: rgba(255, 255, 255, 0.1);
    color: #fff !important;
    border-left: 4px solid #0d6efd;
}

/* Para enlaces dentro de acordeones */
#layoutSidenav_nav .nav .nav-link.active {
    background-color: rgba(255, 255, 255, 0.05);
    color: #adb5bd !important;
}

/* Para el enlace padre del acordeón */
#layoutSidenav_nav .nav-link.active:not(.nav .nav-link) {
    font-weight: 600;
}
</style>
