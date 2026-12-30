@extends('layouts.app')

@section('title','Panel')

@push('css')

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<style>
    .dashboard-card {
        transition: transform 0.18s ease, box-shadow 0.18s ease;
    }
    .dashboard-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 .5rem 1rem rgba(0,0,0,.12) !important;
    }
    .section-divider-title {
        font-size: 0.85rem;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        font-weight: 700;
        color: #6c757d;
        border-bottom: 2px solid #e9ecef;
        padding-bottom: 6px;
        margin-top: 10px;
        margin-bottom: 18px;
    }
    <style>
    .tree-row { transition: background-color 0.15s ease; }
    .tree-row:hover { background-color: #f8fafc !important; }
    .tree-parent { background-color: #f1f5f9; font-weight: 600; }
    .tree-toggle { cursor: pointer; width: 22px; display: inline-block; text-align: center; color: #475569; }
    .badge-nat-INGRESO { background-color: #dcfce7; color: #166534; border: 1px solid #86efac; }
    .badge-nat-COSTO_VARIABLE { background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
    .badge-nat-GASTO_FIJO { background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
    .badge-nat-INVERSION { background-color: #e0e7ff; color: #3730a3; border: 1px solid #a5b4fc; }
    .progress-thin { height: 6px; border-radius: 4px; }
    .kpi-card { border-radius: 12px; transition: transform 0.15s ease; }
    .kpi-card:hover { transform: translateY(-2px); }
</style>
</style>
@endpush

@section('content')

@if (session('success'))
<script>
    document.addEventListener("DOMContentLoaded", function() {
        let message = "{{ session('success') }}";
        Swal.fire(message);
    });
</script>
@endif

@php
    $fkTiendaPanel = session('user_fkTienda');

    $totalCuentasContables   = 0;
    $totalComprobantesActivos = 0;
    $polizasMesActual         = 0;
    $turnosAbiertos           = 0;
    $saldoTesoreria           = 0;

    try {
        $totalCuentasContables = \Illuminate\Support\Facades\DB::table('cuentas_contables')
            ->where('fkTienda', $fkTiendaPanel)
            ->whereNotNull('padre_id')
            ->count();

        $totalComprobantesActivos = \Illuminate\Support\Facades\DB::table('comprobantes')
            ->where('fkTienda', $fkTiendaPanel)
            ->where('estado', 1)
            ->count();

        $polizasMesActual = \Illuminate\Support\Facades\DB::table('Folio')
            ->where('fkTienda', $fkTiendaPanel)
            ->whereMonth('FechaContabilizacion', now()->month)
            ->whereYear('FechaContabilizacion', now()->year)
            ->count();

        if (\Illuminate\Support\Facades\Schema::hasColumn('arqueocaja', 'FechaCierre')) {
            $turnosAbiertos = \Illuminate\Support\Facades\DB::table('arqueocaja')
                ->where('fkTienda', $fkTiendaPanel)
                ->whereNull('FechaCierre')
                ->count();
        }

        $saldoTesoreria = \Illuminate\Support\Facades\DB::table('DetalleFolio as df')
            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
            ->join('cuentas_contables as cc', 'cc.id', '=', 'df.fkCuenetaContable')
            ->where('f.fkTienda', $fkTiendaPanel)
            ->where(function ($q) {
                $q->where('cc.formula', 'LIKE', '01.03.%')
                  ->orWhere('cc.formula', '=', '01.01.04');
            })
            ->selectRaw("
                COALESCE(SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE 0 END), 0) -
                COALESCE(SUM(CASE WHEN df.Naturaleza = 'H' THEN df.Monto ELSE 0 END), 0) as saldo
            ")
            ->value('saldo') ?? 0;
    } catch (\Throwable $e) {
        // Mantiene el panel operativo aunque alguna tabla o columna aún no exista
    }
@endphp

<div class="container-fluid px-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-2">
        <div>
            <h1 class="mb-0 fw-bold">Panel Principal</h1>
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item active">Resumen Operativo, Técnico y Contable</li>
            </ol>
        </div>
        <div class="text-end text-muted small">
            <i class="fa-regular fa-clock me-1"></i> <span id="hora-actual"></span>
        </div>
    </div>

    <!-- ======================================================================= -->
    <!-- SECCIÓN 1: OPERACIÓN COMERCIAL, INVENTARIO Y ADMINISTRACIÓN             -->
    <!-- ======================================================================= -->
    <div class="section-divider-title">
        <i class="fa-solid fa-store me-1 text-primary"></i> Operación Comercial e Inventario
    </div>

    <div class="row">
        <!-- VENTA DIRECTA -->
        @can('cobrar-ventadirecta')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #1d976c, #2bb673); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-cash-register fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Ventas de Hoy</div>
                            @php
                                $ventadirecta = \Illuminate\Support\Facades\DB::table('ventas')
                                    ->whereDate('fecha_hora', now())
                                    ->where('estado', 2)
                                    ->where('fkTienda', $fkTiendaPanel)
                                    ->count();
                            @endphp
                            <h2 class="fw-bold mb-0">{{ $ventadirecta }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('arqueocaja.cobventasdir') }}">Nueva Venta Directa</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- CLIENTES -->
        @can('panel-cliente')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #4e73df, #224abe); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-people-group fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Clientes</div>
                            @php $clientes = \App\Models\Cliente::count(); @endphp
                            <h2 class="fw-bold mb-0">{{ $clientes }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('clientes.index') }}">Gestionar Clientes</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- COMPRAS -->
        @can('panel-compra')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #38b2ac, #319795); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-cart-arrow-down fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Compras Realizadas</div>
                            @php $compras = \App\Models\Compra::where('fkTienda', $fkTiendaPanel)->count(); @endphp
                            <h2 class="fw-bold mb-0">{{ $compras }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('compras.index') }}">Historial Compras</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- PRODUCTOS -->
        @can('panel-producto')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #667eea, #764ba2); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-boxes-stacked fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Productos en Tienda</div>
                            @php $productos = \App\Models\Producto::where('fkTienda', $fkTiendaPanel)->count(); @endphp
                            <h2 class="fw-bold mb-0">{{ $productos }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('productos.index') }}">Inventario</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- CATEGORÍAS -->
        @can('panel-categoria')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #f6ad55, #ed8936); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-tag fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Categorías</div>
                            @php $categorias = \App\Models\Categoria::count(); @endphp
                            <h2 class="fw-bold mb-0">{{ $categorias }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('categorias.index') }}">Ver Categorías</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- MARCAS -->
        @can('panel-marca')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #e53e3e, #c53030); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-bullhorn fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Marcas</div>
                            @php $marcas = \App\Models\Marca::count(); @endphp
                            <h2 class="fw-bold mb-0">{{ $marcas }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('marcas.index') }}">Gestionar Marcas</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- PRESENTACIONES -->
        @can('panel-presentacione')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #d53f8c, #b83280); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-box-archive fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Presentaciones</div>
                            @php $presentaciones = \App\Models\Presentacione::count(); @endphp
                            <h2 class="fw-bold mb-0">{{ $presentaciones }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('presentaciones.index') }}">Ver Presentaciones</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- PROVEEDORES -->
        @can('panel-proveedore')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #dd6b20, #ed8936); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-truck-field fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Proveedores</div>
                            @php $proveedores = \App\Models\Proveedore::where('fkTienda', $fkTiendaPanel)->count(); @endphp
                            <h2 class="fw-bold mb-0">{{ $proveedores }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('proveedores.index') }}">Directorio Comercial</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- USUARIOS / PERSONAL -->
        @can('panel-user')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #21d4fd, #b721ff); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-user-gear fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Personal Activo</div>
                            @php
                                $users = \App\Models\User::join('usuario_tienda', 'users.id', '=', 'usuario_tienda.fkUsuario')
                                    ->where('users.name', '!=', 'root')
                                    ->where('users.status', 1)
                                    ->where('usuario_tienda.fkTienda', $fkTiendaPanel)
                                    ->count();
                            @endphp
                            <h2 class="fw-bold mb-0">{{ $users }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('users.index') }}">Gestionar Accesos</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan
    </div>

    <!-- ======================================================================= -->
    <!-- SECCIÓN 2: CAJA, TESORERÍA Y CONTABILIDAD CORPORATIVA                   -->
    <!-- ======================================================================= -->
    <div class="section-divider-title">
        <i class="fa-solid fa-scale-balanced me-1 text-success"></i> Caja, Tesorería y Contabilidad
    </div>

    <div class="row">
        <!-- CAJAS REGISTRADAS -->
        @can('panel-caja')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #0093E9, #80D0C7); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-vault fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Cajas Registradas</div>
                            @php $cash = \App\Models\Cash_registers::where('fkTienda', $fkTiendaPanel)->count(); @endphp
                            <h2 class="fw-bold mb-0">{{ $cash }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ route('cash.index') }}">Control de Cajas</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- ARQUEOS DE CAJA / TURNOS -->
        @can('ver-arqueocaja')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #11998e, #38ef7d); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-money-bill-transfer fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Turnos Abiertos</div>
                            <h2 class="fw-bold mb-0">{{ $turnosAbiertos }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ \Illuminate\Support\Facades\Route::has('arqueocaja.index') ? route('arqueocaja.index') : route('cash.index') }}">Arqueos y Movimientos</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- BANCOS Y DISPONIBILIDAD TESORERÍA -->
        @can('panel-bancos')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #1e3c72, #2a5298); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-building-columns fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Bancos y Bóveda</div>
                            <h4 class="fw-bold mb-0">Q {{ number_format((float)$saldoTesoreria, 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ \Illuminate\Support\Facades\Route::has('bancos.index') ? route('bancos.index') : '#' }}">Cuentas Bancarias</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- PÓLIZAS CONTABLES (PAGOS BANCO, COMPRAS INSUMOS, DIARIO) -->
        @can('panel-foliocontable')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #2b5876, #4e4376); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-file-invoice-dollar fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Pólizas del Mes</div>
                            <h2 class="fw-bold mb-0">{{ $polizasMesActual }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ \Illuminate\Support\Facades\Route::has('folios.index') ? route('folios.index') : '#' }}">Pólizas, Pagos y Compras</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- ÁRBOL DE CUENTAS CONTABLES -->
        @can('ver-comprobante')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #3a7bd5, #3a6073); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-sitemap fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Catálogo Contable</div>
                            <h2 class="fw-bold mb-0">{{ $totalCuentasContables }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ \Illuminate\Support\Facades\Route::has('cuentas.index') ? route('cuentas.index') : '#' }}">Árbol de Cuentas</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>

        <!-- COMPROBANTES Y ESTRUCTURAS DE ASIENTO -->
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #4b6cb7, #182848); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-file-contract fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Comprobantes</div>
                            <h2 class="fw-bold mb-0">{{ $totalComprobantesActivos }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ \Illuminate\Support\Facades\Route::has('comprobante.index') ? route('comprobante.index') : '#' }}">Plantillas Contables</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- ESTADOS FINANCIEROS (BALANCE GENERAL Y RESULTADOS) -->
        @can('ver-estados-financieros')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #134e5e, #71b280); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-chart-pie fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Estados Financieros</div>
                            <h5 class="fw-bold mb-0 mt-1">Balance & PyG</h5>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ \Illuminate\Support\Facades\Route::has('contabilidad.estados') ? route('contabilidad.estados') : '#' }}">Ver Reportes en Vivo</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan

        <!-- LIBRO DIARIO CONTABLE -->
        @can('ver-diario')
        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #485563, #29323c); color: #fff;">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-book-open fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">Libro Diario</div>
                            <h5 class="fw-bold mb-0 mt-1">Auditoría Folios</h5>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="{{ \Illuminate\Support\Facades\Route::has('reporte.diario') ? route('reporte.diario') : '#' }}">Consultar Libro Diario</a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>
        @endcan
    </div>

    <!-- ======================================================================= -->
    <!-- SECCIÓN 3: OPERACIÓN TÉCNICA Y ÓRDENES PENDIENTES                       -->
    <!-- ======================================================================= -->
    <div class="row">
        @can('panel-ordenes-pendientes')
        @php
            $fkTiendaActual = session('user_fkTienda') ?? Auth::user()->fkTienda ?? null;
            $userIdActual   = Auth::id();
            $idTecnico      = null;

            if ($userIdActual) {
                $idTecnico = \Illuminate\Support\Facades\DB::table('tecnico')
                    ->when($fkTiendaActual, function ($q) use ($fkTiendaActual) {
                        $q->where('fkTienda', $fkTiendaActual);
                    })
                    ->where('fkuser', $userIdActual)
                    ->value('id');
            }

            $centroUsuario = null;
            if ($fkTiendaActual && !empty($idTecnico)) {
                $centroUsuario = \Illuminate\Support\Facades\DB::table('movimientomateriales')
                    ->where('fkTecnico', $idTecnico)
                    ->where('fkTienda', $fkTiendaActual)
                    ->where('ESTATUS', '<>', 'INSTALADO_CERRADO')
                    ->where('ESTATUS', '<>', 'INSTALADO')
                    ->where('Status', '<>', 'A')
                    ->whereNotNull('CENTRO')
                    ->where('CENTRO', '<>', '')
                    ->orderBy('id', 'desc')
                    ->value('CENTRO');
            }

            $queryCache = \Illuminate\Support\Facades\DB::table('cache_ordenes_pendientes as cop')
                ->leftJoin('expedientetecnico as et', 'et.id', '=', 'cop.fkExpediente')
                ->where(function ($q) {
                    $q->whereNotIn('et.ESTATUS', ['C', 'RE', 'B'])
                      ->orWhereNull('et.ESTATUS');
                })
                ->when($fkTiendaActual, function ($q) use ($fkTiendaActual) {
                    $q->where('cop.fkTienda', $fkTiendaActual);
                })
                ->when(!empty($idTecnico), function ($q) use ($idTecnico) {
                    $q->where('et.fkTecnico', $idTecnico);
                })
                ->select(
                    'cop.fkExpediente',
                    'cop.orden_8',
                    'et.Orden as orden_completa',
                    'et.NOMBRECLIENTE',
                    'et.ESTATUS as estatus_expediente',
                    'cop.centro',
                    'cop.items_json',
                    'cop.updated_at',
                    \Illuminate\Support\Facades\DB::raw("'CACHE' as origen")
                );

            if (!empty($centroUsuario)) {
                $tieneMatchCentro = (clone $queryCache)->where('cop.centro', $centroUsuario)->exists();
                if ($tieneMatchCentro) {
                    $queryCache->where('cop.centro', $centroUsuario);
                }
            }

            $listaCache = $queryCache->orderBy('cop.updated_at', 'desc')->get();
            $idsYaEnCache = $listaCache->pluck('fkExpediente')->filter()->toArray();

            $queryMovimientos = \Illuminate\Support\Facades\DB::table('expedientetecnico as et')
                ->join('movimientomateriales as mm', 'mm.fkExpediente', '=', 'et.id')
                ->leftJoin('treematerialescategoria as tmc', 'tmc.sku', '=', 'mm.SKU')
                ->whereIn('et.ESTATUS', ['S', 'I'])
                ->where('mm.ESTATUS', '<>', 'INSTALADO')
                ->where('mm.ESTATUS', '<>', 'INSTALADO_CERRADO')
                ->where('mm.Status', '<>', 'A')
                ->when($fkTiendaActual, function ($q) use ($fkTiendaActual) {
                    $q->where('et.fkTienda', $fkTiendaActual);
                })
                ->when(!empty($idTecnico), function ($q) use ($idTecnico) {
                    $q->where('et.fkTecnico', $idTecnico);
                })
                ->when(!empty($idsYaEnCache), function ($q) use ($idsYaEnCache) {
                    $q->whereNotIn('et.id', $idsYaEnCache);
                });

            if (!empty($centroUsuario)) {
                $tieneMatchMov = (clone $queryMovimientos)->where('mm.CENTRO', $centroUsuario)->exists();
                if ($tieneMatchMov) {
                    $queryMovimientos->where('mm.CENTRO', $centroUsuario);
                }
            }

            $filasMovimientos = $queryMovimientos->select(
                    'et.id as fkExpediente',
                    'et.Orden as orden_completa',
                    'et.NOMBRECLIENTE',
                    'et.ESTATUS as estatus_expediente',
                    'mm.CENTRO as centro',
                    'mm.SKU as sku',
                    'tmc.nombre as Descripcion',
                    'mm.cantidad',
                    'mm.serie',
                    'mm.updated_at'
                )
                ->orderBy('mm.updated_at', 'desc')
                ->get();

            $listaMovimientos = $filasMovimientos->groupBy('fkExpediente')->map(function ($filas) {
                $primera = $filas->first();
                preg_match('/^(\d{8})/', $primera->orden_completa ?? '', $matches);
                $orden8 = $matches[1] ?? substr(preg_replace('/\D/', '', $primera->orden_completa ?? ''), 0, 8);

                $items = $filas->map(function ($f) {
                    return [
                        'sku'         => $f->sku,
                        'Descripcion' => $f->Descripcion ?? 'Material',
                        'cantidad'    => $f->cantidad ?? 1,
                        'serie'       => $f->serie ?? 'N/A',
                    ];
                })->values()->toArray();

                return (object) [
                    'fkExpediente'       => $primera->fkExpediente,
                    'orden_8'            => $orden8,
                    'orden_completa'     => $primera->orden_completa,
                    'NOMBRECLIENTE'      => $primera->NOMBRECLIENTE,
                    'estatus_expediente' => $primera->estatus_expediente,
                    'centro'             => $primera->centro,
                    'items_json'         => json_encode($items),
                    'updated_at'         => $primera->updated_at,
                    'origen'             => 'MOVIMIENTOS',
                ];
            })->values();

            $ordenesPendientes = $listaCache->concat($listaMovimientos)->sortByDesc('updated_at')->values();
        @endphp

        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #ff6b6b, #f06595); color: #fff; cursor: pointer;" data-bs-toggle="modal" data-bs-target="#modalOrdenesPendientes">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-clipboard-list fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">
                                Órdenes Pendientes
                                @if(!empty($centroUsuario))
                                    ({{ $centroUsuario }})
                                @endif
                            </div>
                            <h2 class="fw-bold mb-0">{{ $ordenesPendientes->count() }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalOrdenesPendientes">
                        Ver Resumen
                    </a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalOrdenesPendientes" tabindex="-1" aria-labelledby="modalOrdenesPendientesLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title" id="modalOrdenesPendientesLabel">
                            <i class="fa-solid fa-clipboard-list me-2 text-warning"></i>
                            Resumen de Órdenes con Materiales Pendientes (Máx. 3 días)
                            @if(!empty($centroUsuario))
                                <span class="badge bg-info text-dark ms-2">Centro: {{ $centroUsuario }}</span>
                            @else
                                <span class="badge bg-secondary ms-2">Vista General Tienda</span>
                            @endif
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Orden (8 dígitos)</th>
                                        <th>Cliente / Expediente</th>
                                        <th>Centro</th>
                                        <th>Ítems Registrados</th>
                                        <th>Tiempo Restante</th>
                                        <th class="text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($ordenesPendientes as $pendiente)
                                        @php
                                            $items = json_decode($pendiente->items_json, true) ?? [];
                                            $expiraEn = \Carbon\Carbon::parse($pendiente->updated_at)->addDays(3);
                                            $horasRestantes = max(1, now()->diffInHours($expiraEn, false));
                                        @endphp
                                        <tr>
                                            <td class="fw-bold">
                                                {{ $pendiente->orden_8 }}
                                                <br><small class="text-muted">{{ $pendiente->orden_completa ?? '' }}</small>
                                            </td>
                                            <td>
                                                {{ $pendiente->NOMBRECLIENTE ?? 'Sin cliente' }}
                                                <br>
                                                <small class="badge bg-secondary">Exp: {{ $pendiente->fkExpediente ?? 'N/A' }}</small>
                                                @if(!empty($pendiente->estatus_expediente))
                                                    <small class="badge bg-primary">Est: {{ $pendiente->estatus_expediente }}</small>
                                                @endif
                                                @if(($pendiente->origen ?? '') === 'MOVIMIENTOS')
                                                    <small class="badge bg-success">En Movimientos</small>
                                                @else
                                                    <small class="badge bg-dark">En Caché</small>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-dark">{{ $pendiente->centro ?? 'Sin Centro' }}</span>
                                            </td>
                                            <td>
                                                <ul class="mb-0 ps-3 small">
                                                    @foreach($items as $item)
                                                        <li>
                                                            <strong>{{ $item['sku'] ?? 'S/SKU' }}</strong> - {{ $item['Descripcion'] ?? '' }} 
                                                            (Cant: {{ $item['cantidad'] ?? 0 }}
                                                            @if(!empty($item['serie']) && !in_array($item['serie'], ['N/A', 'S/N']))
                                                                | Serie: {{ $item['serie'] }}
                                                            @endif)
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning text-dark">{{ $horasRestantes }} hrs</span>
                                                <br><small class="text-muted">Act: {{ \Carbon\Carbon::parse($pendiente->updated_at)->format('d/m H:i') }}</small>
                                            </td>
                                            <td class="text-center">
                                                @if(!empty($pendiente->fkExpediente))
                                                    <a href="{{ url('/buckettecnicoconstruccion/' . $pendiente->fkExpediente) }}" class="btn btn-sm btn-primary">
                                                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Abrir Orden
                                                    </a>
                                                @else
                                                    <a href="{{ route('tecnico.buckettecnico') }}" class="btn btn-sm btn-secondary">
                                                        <i class="fa-solid fa-folder-open me-1"></i> Ir a Bucket
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                No hay órdenes pendientes de cierre en los últimos 3 días.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
        @endcan

        @can('panel_ordenes_pendientes_general')
        @php
            $fkTiendaActual = session('user_fkTienda') ?? Auth::user()->fkTienda ?? null;
            $userIdActual   = Auth::id();
            $idTecnico      = null;

            if ($userIdActual) {
                $idTecnico = \Illuminate\Support\Facades\DB::table('tecnico')
                    ->when($fkTiendaActual, function ($q) use ($fkTiendaActual) {
                        $q->where('fkTienda', $fkTiendaActual);
                    })
                    ->where('fkuser', $userIdActual)
                    ->value('id');
            }

            $centroUsuario = null;
            if ($fkTiendaActual && !empty($idTecnico)) {
                $centroUsuario = \Illuminate\Support\Facades\DB::table('movimientomateriales')
                    ->where('fkTienda', $fkTiendaActual)
                    ->where('ESTATUS', '<>', 'INSTALADO_CERRADO')
                    ->where('ESTATUS', '<>', 'INSTALADO')
                    ->where('Status', '<>', 'A')
                    ->whereNotNull('CENTRO')
                    ->where('CENTRO', '<>', '')
                    ->orderBy('id', 'desc')
                    ->value('CENTRO');
            }

            $queryCache = \Illuminate\Support\Facades\DB::table('cache_ordenes_pendientes as cop')
                ->leftJoin('expedientetecnico as et', 'et.id', '=', 'cop.fkExpediente')
                ->where(function ($q) {
                    $q->whereNotIn('et.ESTATUS', ['C', 'RE', 'B'])
                      ->orWhereNull('et.ESTATUS');
                })
                ->when($fkTiendaActual, function ($q) use ($fkTiendaActual) {
                    $q->where('cop.fkTienda', $fkTiendaActual);
                })
                ->select(
                    'cop.fkExpediente',
                    'cop.orden_8',
                    'et.Orden as orden_completa',
                    'et.NOMBRECLIENTE',
                    'et.ESTATUS as estatus_expediente',
                    'cop.centro',
                    'cop.items_json',
                    'cop.updated_at',
                    \Illuminate\Support\Facades\DB::raw("'CACHE' as origen")
                );

            if (!empty($centroUsuario)) {
                $tieneMatchCentro = (clone $queryCache)->where('cop.centro', $centroUsuario)->exists();
                if ($tieneMatchCentro) {
                    $queryCache->where('cop.centro', $centroUsuario);
                }
            }

            $listaCache = $queryCache->orderBy('cop.updated_at', 'desc')->get();
            $idsYaEnCache = $listaCache->pluck('fkExpediente')->filter()->toArray();

            $queryMovimientos = \Illuminate\Support\Facades\DB::table('expedientetecnico as et')
                ->join('movimientomateriales as mm', 'mm.fkExpediente', '=', 'et.id')
                ->leftJoin('treematerialescategoria as tmc', 'tmc.sku', '=', 'mm.SKU')
                ->whereIn('et.ESTATUS', ['S', 'I'])
                ->where('mm.ESTATUS', '<>', 'INSTALADO')
                ->where('mm.ESTATUS', '<>', 'INSTALADO_CERRADO')
                ->where('mm.Status', '<>', 'A')
                ->when($fkTiendaActual, function ($q) use ($fkTiendaActual) {
                    $q->where('et.fkTienda', $fkTiendaActual);
                })
                ->when(!empty($idsYaEnCache), function ($q) use ($idsYaEnCache) {
                    $q->whereNotIn('et.id', $idsYaEnCache);
                });

            if (!empty($centroUsuario)) {
                $tieneMatchMov = (clone $queryMovimientos)->where('mm.CENTRO', $centroUsuario)->exists();
                if ($tieneMatchMov) {
                    $queryMovimientos->where('mm.CENTRO', $centroUsuario);
                }
            }

            $filasMovimientos = $queryMovimientos->select(
                    'et.id as fkExpediente',
                    'et.Orden as orden_completa',
                    'et.NOMBRECLIENTE',
                    'et.ESTATUS as estatus_expediente',
                    'mm.CENTRO as centro',
                    'mm.SKU as sku',
                    'tmc.nombre as Descripcion',
                    'mm.cantidad',
                    'mm.serie',
                    'mm.updated_at'
                )
                ->orderBy('mm.updated_at', 'desc')
                ->get();

            $listaMovimientos = $filasMovimientos->groupBy('fkExpediente')->map(function ($filas) {
                $primera = $filas->first();
                preg_match('/^(\d{8})/', $primera->orden_completa ?? '', $matches);
                $orden8 = $matches[1] ?? substr(preg_replace('/\D/', '', $primera->orden_completa ?? ''), 0, 8);

                $items = $filas->map(function ($f) {
                    return [
                        'sku'         => $f->sku,
                        'Descripcion' => $f->Descripcion ?? 'Material',
                        'cantidad'    => $f->cantidad ?? 1,
                        'serie'       => $f->serie ?? 'N/A',
                    ];
                })->values()->toArray();

                return (object) [
                    'fkExpediente'       => $primera->fkExpediente,
                    'orden_8'            => $orden8,
                    'orden_completa'     => $primera->orden_completa,
                    'NOMBRECLIENTE'      => $primera->NOMBRECLIENTE,
                    'estatus_expediente' => $primera->estatus_expediente,
                    'centro'             => $primera->centro,
                    'items_json'         => json_encode($items),
                    'updated_at'         => $primera->updated_at,
                    'origen'             => 'MOVIMIENTOS',
                ];
            })->values();

            $ordenesPendientes = $listaCache->concat($listaMovimientos)->sortByDesc('updated_at')->values();
        @endphp

        <div class="col-xl-3 col-md-6">
            <div class="card shadow-sm border-0 mb-4 dashboard-card" style="background: linear-gradient(45deg, #ff6b6b, #f06595); color: #fff; cursor: pointer;" data-bs-toggle="modal" data-bs-target="#modalOrdenesPendientesGeneral">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-3">
                            <i class="fa-solid fa-clipboard-list fa-2x opacity-75"></i>
                        </div>
                        <div class="col-9 text-end">
                            <div class="text-white-50 small text-uppercase fw-bold">
                                Órdenes Pendientes (Gral)
                                @if(!empty($centroUsuario))
                                    ({{ $centroUsuario }})
                                @endif
                            </div>
                            <h2 class="fw-bold mb-0">{{ $ordenesPendientes->count() }}</h2>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex align-items-center justify-content-between border-0" style="background: rgba(0,0,0,0.12);">
                    <a class="small text-white stretched-link text-decoration-none" href="javascript:void(0)" data-bs-toggle="modal" data-bs-target="#modalOrdenesPendientesGeneral">
                        Ver Resumen General
                    </a>
                    <div class="small text-white"><i class="fas fa-angle-right"></i></div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalOrdenesPendientesGeneral" tabindex="-1" aria-labelledby="modalOrdenesPendientesGeneralLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title" id="modalOrdenesPendientesGeneralLabel">
                            <i class="fa-solid fa-clipboard-list me-2 text-warning"></i>
                            Resumen General de Órdenes con Materiales Pendientes (Máx. 3 días)
                            @if(!empty($centroUsuario))
                                <span class="badge bg-info text-dark ms-2">Centro: {{ $centroUsuario }}</span>
                            @else
                                <span class="badge bg-secondary ms-2">Vista General Tienda</span>
                            @endif
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Orden (8 dígitos)</th>
                                        <th>Cliente / Expediente</th>
                                        <th>Centro</th>
                                        <th>Ítems Registrados</th>
                                        <th>Tiempo Restante</th>
                                        <th class="text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($ordenesPendientes as $pendiente)
                                        @php
                                            $items = json_decode($pendiente->items_json, true) ?? [];
                                            $expiraEn = \Carbon\Carbon::parse($pendiente->updated_at)->addDays(3);
                                            $horasRestantes = max(1, now()->diffInHours($expiraEn, false));
                                        @endphp
                                        <tr>
                                            <td class="fw-bold">
                                                {{ $pendiente->orden_8 }}
                                                <br><small class="text-muted">{{ $pendiente->orden_completa ?? '' }}</small>
                                            </td>
                                            <td>
                                                {{ $pendiente->NOMBRECLIENTE ?? 'Sin cliente' }}
                                                <br>
                                                <small class="badge bg-secondary">Exp: {{ $pendiente->fkExpediente ?? 'N/A' }}</small>
                                                @if(!empty($pendiente->estatus_expediente))
                                                    <small class="badge bg-primary">Est: {{ $pendiente->estatus_expediente }}</small>
                                                @endif
                                                @if(($pendiente->origen ?? '') === 'MOVIMIENTOS')
                                                    <small class="badge bg-success">En Movimientos</small>
                                                @else
                                                    <small class="badge bg-dark">En Caché</small>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-info text-dark">{{ $pendiente->centro ?? 'Sin Centro' }}</span>
                                            </td>
                                            <td>
                                                <ul class="mb-0 ps-3 small">
                                                    @foreach($items as $item)
                                                        <li>
                                                            <strong>{{ $item['sku'] ?? 'S/SKU' }}</strong> - {{ $item['Descripcion'] ?? '' }} 
                                                            (Cant: {{ $item['cantidad'] ?? 0 }}
                                                            @if(!empty($item['serie']) && !in_array($item['serie'], ['N/A', 'S/N']))
                                                                | Serie: {{ $item['serie'] }}
                                                            @endif)
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning text-dark">{{ $horasRestantes }} hrs</span>
                                                <br><small class="text-muted">Act: {{ \Carbon\Carbon::parse($pendiente->updated_at)->format('d/m H:i') }}</small>
                                            </td>
                                            <td class="text-center">
                                                @if(!empty($pendiente->fkExpediente))
                                                    <a href="{{ url('/buckettecnicoconstruccion/' . $pendiente->fkExpediente) }}" class="btn btn-sm btn-primary">
                                                        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Abrir Orden
                                                    </a>
                                                @else
                                                    <a href="{{ route('tecnico.buckettecnico') }}" class="btn btn-sm btn-secondary">
                                                        <i class="fa-solid fa-folder-open me-1"></i> Ir a Bucket
                                                    </a>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">
                                                No hay órdenes pendientes de cierre en los últimos 3 días.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>
        @endcan
    </div>
</div>
@endsection

@push('js')
<script src="https://cloudflare.com" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap-select@1.14.0-beta3/dist/js/bootstrap-select.min.js"></script>
<script src="{{ asset('js/datatables-simple-demo.js') }}"></script>
<script>
    function actualizarHora() {
        const ahora = new Date();
        const horaFormateada = ahora.toLocaleTimeString();
        const elHora = document.getElementById('hora-actual');
        if (elHora) {
            elHora.textContent = horaFormateada;
        }
    }

    actualizarHora();
    setInterval(actualizarHora, 1000);

    window.borrarMaterialesDeOrden = function(numOrden) {
        for (let i = localStorage.length - 1; i >= 0; i--) {
            const k = localStorage.key(i);
            if (k && k.startsWith('cache_materiales_' + numOrden)) {
                localStorage.removeItem(k);
            }
        }
    };

    window.limpiarOrdenesInactivas = function() {
        const TRES_DIAS_MS = 3 * 24 * 60 * 60 * 1000;
        const ahora = Date.now();
        let eliminados = 0;

        for (let i = localStorage.length - 1; i >= 0; i--) {
            const clave = localStorage.key(i);
            if (!clave) continue;

            if (clave.startsWith('combos_orden_')) {
                try {
                    const data = JSON.parse(localStorage.getItem(clave)) || {};
                    if (!data.actualizadoEn || (ahora - data.actualizadoEn) > TRES_DIAS_MS) {
                        const numOrden = clave.replace('combos_orden_', '');
                        localStorage.removeItem(clave);
                        window.borrarMaterialesDeOrden(numOrden);
                        eliminados++;
                    }
                } catch (e) {
                    localStorage.removeItem(clave);
                    eliminados++;
                }
            }
        }

        for (let i = localStorage.length - 1; i >= 0; i--) {
            const clave = localStorage.key(i);
            if (clave && clave.startsWith('cache_materiales_')) {
                const valor = localStorage.getItem(clave);
                const match = clave.match(/^cache_materiales_(\d+)/);
                const numOrden = match ? match[1] : null;

                if (valor === '[]' || !numOrden || !localStorage.getItem('combos_orden_' + numOrden)) {
                    localStorage.removeItem(clave);
                    eliminados++;
                }
            }
        }

        console.log("Limpieza completada (límite 3 días). Registros eliminados:", eliminados);
    };

    window.limpiarOrdenesInactivas();

    window.cargarReporteCacheLocal = function() {
        const TRES_DIAS_MS = 3 * 24 * 60 * 60 * 1000;
        const ahora = Date.now();
        const resumenOrdenes = {};

        for (let i = 0; i < localStorage.length; i++) {
            const clave = localStorage.key(i);
            if (!clave || !clave.startsWith('cache_materiales_')) continue;

            const match = clave.match(/^cache_materiales_(\d{8})/);
            if (!match) continue;
            const orden8 = match[1];

            try {
                const listaMat = JSON.parse(localStorage.getItem(clave)) || [];
                if (listaMat.length === 0) continue;

                const dataCombo = JSON.parse(localStorage.getItem('combos_orden_' + orden8)) || {};
                const restanteMs = TRES_DIAS_MS - (ahora - (dataCombo.actualizadoEn || ahora));
                const horasRestantes = Math.max(1, Math.round(restanteMs / (1000 * 60 * 60)));

                if (!resumenOrdenes[orden8]) {
                    resumenOrdenes[orden8] = {
                        orden8: orden8,
                        items: [],
                        horasRestantes: horasRestantes
                    };
                }
                resumenOrdenes[orden8].items = resumenOrdenes[orden8].items.concat(listaMat);
            } catch (e) {}
        }

        const listaOrdenes8 = Object.keys(resumenOrdenes);
        const tbody = document.getElementById('body-reporte-cache');

        if (listaOrdenes8.length === 0) {
            if (document.getElementById('contador-cache')) {
                document.getElementById('contador-cache').textContent = '0 órdenes';
            }
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No hay órdenes con materiales pendientes en caché.</td></tr>';
            }
            return;
        }

        fetch("{{ route('panel.reporteCache') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ ordenes: listaOrdenes8 })
        })
        .then(res => res.json())
        .then(dbInfo => {
            const ordenesFiltradas = Object.keys(dbInfo);
            if (document.getElementById('contador-cache')) {
                document.getElementById('contador-cache').textContent = ordenesFiltradas.length + ' órdenes';
            }
            if (!tbody) return;

            if (ordenesFiltradas.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">No hay órdenes en caché asociadas a tu tienda o centro.</td></tr>';
                return;
            }

            let html = '';
            ordenesFiltradas.forEach(orden8 => {
                const local = resumenOrdenes[orden8];
                const bd = dbInfo[orden8];

                const itemsHtml = '<ul class="mb-0 ps-3 small">' + local.items.map(item => 
                    `<li><strong>${item.sku || 'S/SKU'}</strong> - ${item.Descripcion} (Cant: ${item.cantidad}${item.serie && item.serie !== 'N/A' && item.serie !== 'S/N' ? ' | Serie: ' + item.serie : ''})</li>`
                ).join('') + '</ul>';

                html += `
                    <tr id="fila-cache-${orden8}">
                        <td class="fw-bold">${orden8}<br><small class="text-muted">${bd.orden_completa || ''}</small></td>
                        <td>${bd.NOMBRECLIENTE || 'Sin nombre'}<br><small class="badge bg-secondary">Exp: ${bd.expediente_id}</small></td>
                        <td><span class="badge bg-info text-dark">${bd.centro || 'Sin Centro'}</span></td>
                        <td>${itemsHtml}</td>
                        <td><span class="badge bg-warning text-dark">${local.horasRestantes} hrs</span></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarOrdenManual('${orden8}')" title="Limpiar caché">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        })
        .catch(() => {
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger">Error al consultar las órdenes en el servidor.</td></tr>';
            }
        });
    };
</script>
@endpush
