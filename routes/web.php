<?php

use App\Http\Controllers\AbrmanoobraController;
use App\Http\Controllers\ArbolMaterialesController;
use App\Http\Controllers\materialmanoobraController;
use App\Http\Controllers\TecnicoController;
use Illuminate\Http\Request;
use App\Http\Controllers\ArqueoCajaController;
use App\Http\Controllers\CampanaWhatsappController;
use App\Http\Middleware\VerifyCsrfToken;
use App\Http\Controllers\CajaRegistradoraController;
use App\Http\Controllers\categoriaController;
use App\Http\Controllers\clienteController;
use App\Http\Controllers\compraController;
use App\Http\Controllers\SuscripcionCambioPlanController;
use App\Http\Controllers\homeController;
use App\Http\Controllers\PlanillaHorariosController;
use App\Http\Controllers\loginController;
use App\Http\Controllers\logoutController;
use App\Http\Controllers\marcaController;
use App\Http\Controllers\presentacioneController;
use App\Http\Controllers\PlanesSaasController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\SuscripcionController;
use App\Http\Controllers\profileController;
use App\Http\Controllers\WhatsappTiendaController;
use App\Http\Controllers\proveedorController;
use App\Http\Controllers\roleController;
use App\Http\Controllers\SaludNegocioController;
use App\Http\Controllers\userController;
use App\Http\Controllers\BancoController;
use App\Http\Controllers\ventaController;
use App\Http\Controllers\RutaCicloController;
use App\Jobs\GenerarDespachoCiclicoDiario;
use App\Http\Controllers\PilotoDespachoController;
use App\Http\Controllers\Mb51ImportController;
use App\Http\Controllers\PresupuestoController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\ReporteOrdenesFirmadasController;
use App\Http\Controllers\centroController;
use App\Http\Controllers\CentrosOrganizacionController;
use App\Http\Controllers\RecetaController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\comprobantesController;
use App\Http\Controllers\CuentaContableController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\detallecomprobanteController;
use App\Http\Controllers\FolioContableController;
use App\Http\Controllers\EstadosFinancierosController;
use App\Http\Controllers\documentosapController;
use App\Http\Controllers\etadirectController;
use App\Http\Controllers\generarPDF;
use App\Http\Controllers\MetodoPagoController;
use App\Http\Controllers\movimientomaterialesController;
use App\Http\Controllers\pagotecnicoController;
use App\Http\Controllers\permisoController;
use App\Http\Controllers\tiendaController;
use App\Http\Controllers\TreematerialescategoriaController;
use App\Http\Controllers\usuariotiendaController;

use App\Http\Controllers\ReglaPrecioController;
use App\Models\Arbmanoobra;
use App\Models\ArqueoCaja;
use App\Models\CentrosOrganizacion;
use App\Models\Compra;
use App\Models\Comprobante;
use App\Models\CuentaContable;
use App\Models\Cliente;
use App\Models\Expedientefotograficotecnico;
use App\Models\expedientetecnico;
use App\Models\Lotesalarma;
use App\Models\MovimientoMaterial;
use App\Models\Persona;
use App\Models\Tecnico;
use App\Models\Tienda;
use App\Models\User;
use App\Models\CacheOrdenPendiente;
use App\Notifications\LoteVencimientoNotification;
use Barryvdh\DomPDF\Facade as PDF;
use App\Models\ReglaPrecio;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ConciliacionController;
use App\Models\Banco;
use App\Models\NotificacionSistema;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
Route::get('/',[homeController::class,'index'])->name('panel');

Route::resources([
    'categorias' => categoriaController::class,
    'presentaciones' => presentacioneController::class,
    'marcas' => marcaController::class,
    'productos' => ProductoController::class,
    'clientes' => clienteController::class,
    'proveedores' => proveedorController::class,
    'compras' => compraController::class,
    'ventas' => ventaController::class,
    'users' => userController::class,
    'roles' => roleController::class,
    'profile' => profileController::class,
    'cash' => CashRegisterController::class,
    'permiso' => permisoController::class,
    'cajaregistradora' => CajaRegistradoraController::class,
    'tienda' => tiendaController::class,
    'userstore' => usuariotiendaController::class,
    'comprobante'=>comprobantesController::class,
    
    'detallecomprobante'=>detallecomprobanteController::class,
    'arqueocaja'=>ArqueoCajaController::class,
    'movimientos'=>MovimientoMaterial::class,
    'tecnico'=>TecnicoController::class,
    'manoobramaterial'=>materialmanoobraController::class,
    'etadirect'=>etadirectController::class,
    'arbolmateriales'=>ArbolMaterialesController::class,
    'abrmanoobra'=>AbrmanoobraController::class,
    'treematerialescategoria'=>TreematerialescategoriaController::class,
    'centros' => centroController::class,
    'centroorganizacion'=>CentrosOrganizacionController::class,
    'reglas'=>ReglaPrecioController::class,
    'pagotecnico'=>PagotecnicoController::class,
    'dashboard'=>DashboardController::class,
    'rutas'=>RutaCicloController::class,
    'piloto'=>PilotoDespachoController::class,
    'legal'=>LegalController::class,
    'bancos'=>BancoController::class,
]);
// ============================================================================
// concileacion: modulo para validar que todas las manos de obras sean pagadas de forma correcta validando lo interno y lo externo a pagarse finalmente
// ============================================================================
Route::get('/conciliacion', [ConciliacionController::class, 'index'])->name('conciliacion.index');
Route::post('/conciliacion/importar', [ConciliacionController::class, 'importarCSV'])->name('conciliacion.importar');
Route::get('/conciliacion/exportar', [ConciliacionController::class, 'exportarConciliacion'])->name('conciliacion.exportar');
Route::post('/conciliacion/extraccion-masiva', [ConciliacionController::class, 'extraccionMasivaCSV'])->name('conciliacion.extraccion-masiva');
// Colócala ANTES de cualquier Route::resource('conciliacion', ...)
Route::get('/conc/descargar-formato', [ConciliacionController::class, 'descargarFormatoCSV'])
    ->name('csv.descargar_formato');

Route::middleware(['auth'])->group(function () {
    Route::get('/presupuesto', [PresupuestoController::class, 'index'])->name('presupuesto.index');
    Route::post('/presupuesto/nodo', [PresupuestoController::class, 'storeNodo'])->name('presupuesto.nodo.store');
    Route::put('/presupuesto/nodo/{id}', [PresupuestoController::class, 'updateNodo'])->name('presupuesto.nodo.update');
    Route::post('/presupuesto/nodo/{id}/mover', [PresupuestoController::class, 'moverNodo'])->name('presupuesto.nodo.mover');
    Route::post('/presupuesto/nodo/{id}/clonar-rama', [PresupuestoController::class, 'clonarRama'])->name('presupuesto.nodo.clonar_rama');
    Route::post('/presupuesto/nodo/{id}/cuentas', [PresupuestoController::class, 'asociarCuentas'])->name('presupuesto.nodo.cuentas');
    Route::post('/presupuesto/asignacion', [PresupuestoController::class, 'guardarAsignacion'])->name('presupuesto.asignacion.store');
    Route::post('/presupuesto/traslado', [PresupuestoController::class, 'trasladarPresupuesto'])->name('presupuesto.traslado');
    Route::post('/presupuesto/clonar-periodo', [PresupuestoController::class, 'clonarPeriodo'])->name('presupuesto.clonar_periodo');
    Route::get('/presupuesto/exportar', [PresupuestoController::class, 'exportarEstructura'])->name('presupuesto.exportar');
    Route::post('/presupuesto/importar', [PresupuestoController::class, 'importarEstructura'])->name('presupuesto.importar');    
    Route::get('/descarga-formato-presupuesto', [App\Http\Controllers\PresupuestoController::class, 'descargarFormatoEstructura'])->name('presupuesto.formato');

});

Route::middleware(['auth'])->group(function () {
    Route::get('/salud-negocio', [App\Http\Controllers\SaludNegocioController::class, 'index'])->name('reportes.salud_negocio');
    Route::post('/salud-negocio/notificacion/{id}/leida', [App\Http\Controllers\SaludNegocioController::class, 'marcarNotificacionLeida'])->name('notificaciones.leida');
    Route::post('/salud-negocio/whatsapp-cliente', [App\Http\Controllers\SaludNegocioController::class, 'enviarWhatsappCliente'])->name('salud.whatsapp.cliente');
    
});

    // Configuración del Árbol Financiero y Nivel de Tienda
    Route::get('/salud-negocio/arbol', [SaludNegocioController::class, 'arbolIndex'])->name('salud.arbol.index');
    Route::post('/salud-negocio/arbol/nodo', [SaludNegocioController::class, 'arbolCrearNodo'])->name('salud.arbol.nodo.store');
    Route::post('/salud-negocio/arbol/asignar-cuentas', [SaludNegocioController::class, 'arbolAsignarCuentas'])->name('salud.arbol.asignar');
    Route::delete('/salud-negocio/arbol/cuenta/{id}', [SaludNegocioController::class, 'arbolQuitarCuenta'])->name('salud.arbol.cuenta.destroy');
    Route::post('/salud-negocio/nivel-tienda', [SaludNegocioController::class, 'actualizarNivelTienda'])->name('salud.nivel.update');

    Route::get('/salud-negocio/corporativo', [SaludNegocioController::class, 'corporativoIndex'])
        ->name('salud.corporativo');       


Route::get('/privacidad', [LegalController::class, 'privacidad'])->name('legal.privacidad');
Route::get('/terminos-y-condiciones', [LegalController::class, 'terminos'])->name('legal.terminos');

// Administrador SaaS: Gestión del Árbol de Planes y Preciario (USD)
Route::middleware(['auth', 'permission:administrar-suscripciones-saas'])->group(function () {
    Route::get('/admin/planes-preciario', [PlanesSaasController::class, 'adminPreciario'])
        ->name('saas.planes.admin');
    Route::post('/admin/planes-preciario/nodo', [PlanesSaasController::class, 'guardarNodo'])
        ->name('saas.planes.nodo.store');
    Route::delete('/admin/planes-preciario/nodo/{id}', [PlanesSaasController::class, 'eliminarNodo'])
        ->name('saas.planes.nodo.destroy');

});

// Dueño de Negocio: Configurador interactivo de su Plan y Add-ons en USD
Route::middleware(['auth', 'permission:gestionar-mi-suscripcion'])->group(function () {
    Route::get('/mi-suscripcion/configurar-plan', [PlanesSaasController::class, 'configuradorCliente'])
        ->name('saas.planes.configurador');
    Route::post('/mi-suscripcion/configurar-plan', [PlanesSaasController::class, 'guardarConfiguracionTienda'])
        ->name('saas.planes.guardar');

    Route::post('/admin/planes-preciario/importar', [PlanesSaasController::class, 'importarCsv'])
        ->name('saas.planes.importar');
    Route::get('/admin/planes-preciario/formato-csv', [PlanesSaasController::class, 'descargarFormatoCsv'])
        ->name('saas.planes.formato');

});


// ============================================================================
// RUTAS: CENTROS (CONFIGURACIÓN REPARADA)
// ============================================================================
Route::post('centrosstore', [centroController::class, 'store'])->name('centros.store_alterno');

// Devolvemos los nombres originales exactos que requiere tu sistema:
Route::get('/centros', [centroController::class, 'index'])->name('centro.index');
Route::get('/panelcentros', [centroController::class, 'index'])->name('centros.index');

Route::middleware(['auth', 'permission:ver-produccion-tecnicos'])->group(function () {
    Route::get('/produccion-tecnicos', [TecnicoController::class, 'produccionGeneral'])
        ->name('tecnicos.produccion.general');
});

Route::middleware(['auth', 'permission:ver-conciliacion-financiera'])->group(function () {
    Route::match(['get', 'post'], '/conciliacion/resumen', [ConciliacionController::class, 'resumenGerencial'])
        ->name('conciliacion.resumen');
});

// Después va el resource de conciliacion
Route::resource('conciliacion', ConciliacionController::class);

Route::middleware(['auth'])->group(function () {
    Route::get('/suscripciones/pdf/{id}', [SuscripcionController::class, 'descargarPdfCobro'])
        ->name('suscripcion.pdf');

    Route::get('/suscripciones/auditoria-permisos/csv/{fkTienda?}', [PlanesSaasController::class, 'exportarMatrizPermisosTiendaCsv'])
        ->name('saas.planes.auditoria.csv');
});

Route::middleware(['auth', 'permission:gestionar-mi-suscripcion'])->group(function () {
    Route::get('/mi-suscripcion', [SuscripcionController::class, 'clienteIndex'])->name('suscripcion.cliente');
    Route::post('/mi-suscripcion/subir', [SuscripcionController::class, 'subirComprobante'])->name('suscripcion.subir');
});

Route::middleware(['auth', 'permission:administrar-suscripciones-saas'])->group(function () {
    Route::get('/admin/suscripciones', [SuscripcionController::class, 'adminIndex'])->name('suscripcion.admin');
    Route::post('/admin/suscripciones/emitir', [SuscripcionController::class, 'emitirCobro'])->name('suscripcion.emitir');
    Route::post('/admin/suscripciones/{id}/validar', [SuscripcionController::class, 'validarPago'])->name('suscripcion.validar');
    Route::post('/admin/suscripciones/tienda/{idTienda}/estatus', [SuscripcionController::class, 'cambiarEstatusTienda'])->name('suscripcion.tienda.estatus');
    Route::post('/admin/suscripciones/tienda/{idTienda}/trial', [SuscripcionController::class, 'asignarTrialNegociado'])
    ->name('suscripcion.tienda.trial');    
});

Route::post('/admin/suscripciones/tipo-cambio', [SuscripcionController::class, 'actualizarTipoCambio'])
    ->name('suscripcion.tipocambio.update');

Route::post('/admin/suscripciones/sincronizar-banrural', [SuscripcionController::class, 'sincronizarTipoCambioBanrural'])
    ->name('suscripcion.tipocambio.banrural');


Route::middleware(['auth'])->group(function () {
    Route::get('/whatsapp/vincular', [App\Http\Controllers\WhatsappTiendaController::class, 'index'])
        ->name('whatsapp.tienda.index');
    Route::post('/whatsapp/vincular/qr', [App\Http\Controllers\WhatsappTiendaController::class, 'generarQr'])
        ->name('whatsapp.tienda.qr');
    Route::get('/whatsapp/vincular/estado', [App\Http\Controllers\WhatsappTiendaController::class, 'verificarEstado'])
        ->name('whatsapp.tienda.estado');
    Route::post('/whatsapp/vincular/desconectar', [App\Http\Controllers\WhatsappTiendaController::class, 'desconectar'])
        ->name('whatsapp.tienda.desconectar');
});

Route::post('/planillas/empleados', [PlanillaHorariosController::class, 'storeEmpleado'])
    ->name('planillas.empleados.store')
    ->middleware('permission:crear-planilla');



Route::middleware(['auth'])->group(function () {
    Route::get('/whatsapp/campanas', [CampanaWhatsappController::class, 'index'])->name('whatsapp.campanas.index');
    Route::post('/whatsapp/campanas', [CampanaWhatsappController::class, 'store'])->name('whatsapp.campanas.store');
    Route::post('/whatsapp/campanas/{id}/procesar-lote', [CampanaWhatsappController::class, 'procesarLote'])->name('whatsapp.campanas.lote');
});


// ============================================================================
// RUTAS: CENTROS ORGANIZACIÓN (REPARADO)
// ============================================================================
Route::post('/organizacioncentros', [CentrosOrganizacionController::class, 'store'])->name('centroorganizacion.store');
Route::post('/organizacioncentros-traslado', [CentrosOrganizacionController::class, 'storeTraslado'])->name('centroorganizacion.storetraslado');

Route::get('/trasladarcentro', [CentrosOrganizacionController::class, 'createTraslado'])->name('centroorganizacion.createtraslado');

// Devolvemos el nombre exacto que te acaba de solicitar el error:
Route::get('/orgcentro', [CentrosOrganizacionController::class, 'index'])->name('centroorganizacion.index');
Route::get('/panelorgcent', [CentrosOrganizacionController::class, 'index'])->name('centroorganizaciones.index');

Route::get('centroorganizacion/{centroorganizacion}/edit', [CentrosOrganizacionController::class, 'edit'])->name('centroorganizacion.edit');


//recetas
Route::resource('recetas', RecetaController::class);
Route::get('menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('menu/{id}', [MenuController::class, 'show'])->name('menu.show');



Route::get('/arqueocaja/show/{arqueocaja}', [ArqueoCajaController::class, 'show'])->name('arqueocaja.show');
Route::get('/arqueocaja/panel/{arqueocaja}', [ArqueoCajaController::class, 'panel'])->name('arqueocaja.panel');
Route::get('/obtener-datos', [ArqueoCajaController::class, 'obtenerDatos']);
Route::get('/arqueocaja/compras/{arqueocaja}', [ArqueoCajaController::class, 'compras'])->name('arqueocaja.compras');
Route::get('/arqueocaja/ventas/{ventas}', [ArqueoCajaController::class, 'ventas'])->name('arqueocaja.ventas');

Route::get('/arqueocaja/cobrarventas/{ventas}', [ArqueoCajaController::class, 'cobrarventas'])->name('arqueocaja.cobrarventas');
Route::get('/arqueoc/cobventasdirecta/', [ArqueoCajaController::class, 'cobrarventasdir'])->name('arqueocaja.cobventasdir');
// web.php
Route::get('/caja/balances-turno/{id}', [ArqueoCajaController::class, 'obtenerBalancesTurno'])->name('caja.balancesTurno');
Route::post('/clientes/store-rapido', [ClienteController::class, 'storeRapido'])->name('clientes.storeRapido');



Route::middleware(['auth'])->group(function () {
        Route::get('/inventario/buscar-materiales-flexibles', [TecnicoController::class, 'buscarMaterialesFlexibles'])
        ->name('inventario.buscar.materiales');
    // Rutas estándar para el CRUD de Reglas de Precios
    Route::resource('reglas', ReglaPrecioController::class);

    Route::post('/reglas/guardar', [ReglaPrecioController::class, 'store']);

    // 1. Primero las fijas o estáticas


// Cambia tu ruta actual para que quede exactamente así:
Route::get('/reglas', [ReglaPrecioController::class, 'index'])
    ->middleware('auth')
    ->name('reglas.index'); // <-- Esto define el nombre que Laravel busca



    // Ruta adicional para ver o actualizar productos vinculados a una regla (Opcional/Útil)
    Route::get('reglas/{regla}/productos', [ReglaPrecioController::class, 'getProductos'])
         ->name('reglas.productos');

             Route::post('/ventas/cotizar', [VentaController::class, 'cotizarCarrito']);
    
    // Ruta de la opción A: guarda de manera definitiva la transacción
    Route::post('/ventas/guardar', [VentaController::class, 'store']);
         
});

Route::get('/rutas-ciclos', [RutaCicloController::class, 'index'])->name('rutas.index');
Route::post('/rutas-ciclos/mover-cliente', [RutaCicloController::class, 'moverCliente'])->name('rutas.moverCliente');
Route::post('/rutas-ciclos/mover-dia', [RutaCicloController::class, 'moverDiaCompleto'])->name('rutas.moverDia');
Route::post('/rutas-ciclos/asignar-manual', [RutaCicloController::class, 'asignarCliente'])->name('rutas.asignarManual');
Route::post('/rutas-ciclos/store', [RutaCicloController::class, 'storeRuta'])->name('rutas-ciclos.storeRuta');
Route::post('/rutas-ciclos/eliminar-cliente', [RutaCicloController::class, 'eliminarCliente'])->name('rutas-ciclos.eliminarCliente');
Route::post('/rutas-ciclos/actualizar-centro-costos', [RutaCicloController::class, 'actualizarCentroCostos'])->name('rutas.actualizarCentroCostos');
Route::put('/rutas-ciclos/{id}', [RutaCicloController::class, 'updateRuta'])->name('rutas-ciclos.updateRuta');
Route::delete('/rutas-ciclos/{id}', [RutaCicloController::class, 'destroyRuta'])->name('rutas-ciclos.destroyRuta');
Route::patch('/rutas-ciclos/{id}/toggle-estatus', [RutaCicloController::class, 'toggleEstatusRuta'])
    ->name('rutas-ciclos.toggleEstatus');


Route::get('/probar-job-logistica', function () {
    // El método dispatchSync() obliga al Job a ejecutarse de forma inmediata en esta misma pestaña
    GenerarDespachoCiclicoDiario::dispatchSync();
    
    return "¡Job ejecutado con éxito! Revisa tu tabla despachos_diarios_pilotos en phpMyAdmin.";
});


Route::get('/mi-despacho', [PilotoDespachoController::class, 'miHojaDeRuta'])->name('piloto.despacho');
Route::post('/mi-despacho/actualizar/{id}', [PilotoDespachoController::class, 'actualizarEstatusEntrega'])->name('piloto.actualizar');
Route::get('/clientes/{id}/historial', [PilotoDespachoController::class, 'historialCompras'])->name('piloto.historial');
Route::get('/clientes/{id}/top-productos', [PilotoDespachoController::class, 'topProductos'])->name('piloto.top-productos');
Route::get('/mi-hoja-de-ruta', [PilotoDespachoController::class, 'miHojaDeRuta'])->name('piloto.hoja_ruta');
Route::get('/clientes/{clienteId}/historial', [PilotoDespachoController::class, 'historialCompras']);
Route::get('/clientes/{clienteId}/top-productos', [PilotoDespachoController::class, 'topProductos']);
Route::post('/mi-despacho/actualizar/{id}', [PilotoDespachoController::class, 'actualizarEstatusEntrega']);



Route::get('/login',[loginController::class,'index'])->name('login');
Route::post('/login',[loginController::class,'login']);
Route::get('/logout',[logoutController::class,'logout'])->name('logout');
Route::get('/cash/open', [CashRegisterController::class, 'showOpenForm'])->name('cash.open');
Route::post('/cash/open', [CashRegisterController::class, 'open'])->name('cash.open.submit');
Route::get('/cajaregistradora', [CajaRegistradoraController::class, 'index'])->name('cajaregistradora.index');
Route::post('/cajaregistradora/open', [CajaRegistradoraController::class, 'open'])->name('cajaregistradora.open.submit');
Route::resource('cash', CashRegisterController::class);
Route::post('/arqueocaja/store/{arqueocaja}', [ArqueoCajaController::class, 'store'])->name('arqueocaja.store');
Route::post('/detallecomprobante/update-arqueo', [ArqueoCajaController::class, 'obtenerDetalleArqueoContable'])
     ->name('detallecomprobante.update-arqueo');

     Route::post('/detallecomprobante/update-naturaleza', [detallecomprobanteController::class, 'updateNaturaleza'])
    ->name('detallecomprobante.update-naturaleza');


// Antes probablemente la tenías apuntando a obtenerDetalleArqueoContable:
Route::post('/updetallecomprobante/update-arqueo', [DetalleComprobanteController::class, 'updateArqueo'])
    ->name('detallecomprobante.update-arqueo-detalle');

Route::post('/arqueocaja/detalle-contable', [ArqueoCajaController::class, 'obtenerDetalleArqueoContableG'])
    ->name('arqueocaja.detalle-contable');


Route::post('/cash/abrir-turno', [CashRegisterController::class, 'abrirTurno'])->name('cash.abrir');
Route::post('/cash/cerrar-turno/{id}', [CashRegisterController::class, 'cerrarTurno'])->name('cash.cerrar');
Route::post('/cash/trasladar', [CashRegisterController::class, 'trasladarCaja'])->name('cash.trasladar');
Route::post('/cash/depositar-banco', [CashRegisterController::class, 'depositarBanco'])->name('cash.banco');
Route::post('/cash/gasto-menor', [CashRegisterController::class, 'registrarGastoMenor'])->name('cash.gasto');
Route::post('/cash/dotar-efectivo', [CashRegisterController::class, 'dotarEfectivo'])->name('cash.dotar');
Route::post('/cash/trasladar', [CashRegisterController::class, 'trasladarEfectivo'])->name('cash.trasladar');

Route::resource('bancos', BancoController::class)->except(['create', 'show', 'edit']);
Route::get('/bancos/reportes', [BancoController::class, 'reportes'])->name('bancos.reportes');
Route::resource('bancos', BancoController::class)->except(['show', 'edit']);



Route::post('/venta/storeCC', [ventaController::class, 'storeCC'])->name('ventas.storeCC');
Route::get('/ventas/cobrarventas/{ventas}', [ventaController::class, 'cobrarventas'])->name('ventas.cobrarventas');

Route::get('/ventas/posmobile/{idcliente}', [ventaController::class, 'posmobile'])->name('ventas.posmobile');
Route::get('/vent/buscarmobile', [ventaController::class, 'buscar'])
    ->name('vent.buscarmobile');
Route::post('/mobilevent/storemobile', [ventaController::class, 'storemobile'])->name('ventas.storemobile');
Route::post('/CCventmobile', [ventaController::class, 'CCstoremobile'])->name('CCvent.CCstoremobile');

Route::get('/ventas/{venta}', [ventaController::class, 'show'])->name('ventas.show');

Route::get('/mobileventas/posmobileCierre/{idcliente}', [ventaController::class, 'posmobileCierre'])->name('vent.posmobileCierre');

Route::get('export/ventas', [ventaController::class, 'exportVentas']);


//Route::get('/reporte/ventas-diarias', [ventaController::class, 'generarReporteVentasDiarias'])
  //  ->name('reporte.ventas.diarias');

Route::post('/reporte/ventas-diarias', [ventaController::class, 'generarReporteVentasDiarias'])
    ->name('reporte.ventas.diarias');


//Route::get('ventas/reporte', [ventaController::class, 'ventasReporte'])->name('ventas.ventasreporte');
//Reportes
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

Route::post('/dashboard/export-excel', [DashboardController::class, 'exportExcel'])
    ->name('dashboard.export.excel');

Route::get('/devdashboard/devexport-excel', [DashboardController::class, 'DevexportExcel'])
    ->name('Devexport.excel');

Route::get('/venta/ventasreporte', [ventaController::class, 'ventasReporte'])
    ->name('ventas.ventasreporte');

Route::get('/devolucionventa/devolucionreporte', [ventaController::class, 'devolucionventasReporte'])
    ->name('devvent.devolucionventasreporte');

    Route::get('/compra/comprasreporte', [compraController::class, 'comprasReporte'])
    ->name('compra.comprareporte');

    Route::get('/cargamasiva/productos', [compraController::class, 'descargarFormatoCargaMasiva'])->name('compras.descargar-formato');
    Route::post('/Carga/Masiva/Productos',[compraController::class, 'storeMasivoExcel'])->name('compras.storeMasivoExcel');

Route::get('/dashboardcompra/exportcompra-excel', [DashboardController::class, 'exportcompraExcel'])
    ->name('dashboardcompra.export.excel');
Route::get('/proveedores/obtener', [proveedorController::class, 'obtener'])->name('proveedores.obtener');
Route::post('/proveedores/store-rapido', [proveedorController::class, 'storeRapido'])->name('proveedores.storeRapido');
Route::get('/personas/buscar-nit', [clienteController::class, 'buscarPersonaPorNit'])->name('personas.buscarNit');


//Reporteria
        Route::get('/reporte/diario', [generarPDF::class, 'diarioindex'])
    ->name('reporte.diario');
            Route::get('/reporte/mayor', [generarPDF::class, 'mayorindex'])
    ->name('reporte.mayor');
            Route::get('/reporte/balance', [generarPDF::class, 'balanceindex'])
    ->name('reporte.balance');
                Route::get('/reporte/puntoequilibrio', [generarPDF::class, 'puntodeequilibrioindex'])
    ->name('reporte.puntodeequilibrio');
                Route::get('/reporte/utilidades', [generarPDF::class, 'utilidadesindex'])
    ->name('reporte.utilidades');
                Route::get('/reporte/flujoefectivo', [generarPDF::class, 'flujoefectivoindex'])
    ->name('reporte.flujoefectivo');



    //carga masiva
    Route::get('/cargamasiva/compra', [compraController::class, 'cargamasiva'])
    ->name('carga.masiva.compra');
    // Procesar ZIP
Route::post('productos/importar', [compraController::class, 'storeMasivo'])
    ->name('productos.importar.procesar');

    Route::get('/buscarProducto', [ProductoController::class, 'buscarProducto'])
    ->name('producto.buscarPorCategoria');
    
    Route::get('/producto/{id}', [ProductoController::class, 'shows']);    
    Route::get('/ajax-interno/generar-codigo-barras-unico', [ProductoController::class, 'obtenerCodigoUnicoAjax']);
    Route::post('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');

Route::middleware(['auth'])->group(function () {    
    // === URL ÚNICA INMUNE A CONFLICTOS DE RESOURCE ===
    Route::post('/registrar-producto-express', [ProductoController::class, 'storeExpress'])->name('productos.storeExpress');
    // Mantén tu recurso normal aquí abajo
    Route::resource('productos', ProductoController::class);
});


// Descargar plantilla Excel
Route::get('productos/importar/plantilla', [compraController::class, 'descargarPlantilla'])
    ->name('productos.importar.plantilla');

    //Diario
    Route::get('/reporte/diario-excel', [generarPDF::class, 'exportdiarioExcel'])
    ->name('diario.export.excel');

    Route::get('/reporte/diariochart', [generarPDF::class, 'diarioindex'])
    ->name('diario.reporte');

    Route::get('/reporte/diario-pdf', [generarPDF::class, 'generarDiario'])
    ->name('diario.export.pdf');
//Mayor
        Route::get('/reporte/mayor-excel', [generarPDF::class, 'exportmayorExcel'])
    ->name('mayor.export.excel');

    Route::get('/reporte/mayor-pdf', [generarPDF::class, 'generarMayor'])
    ->name('mayor.export.pdf');
    Route::get('/reporte/mayorchart', [generarPDF::class, 'mayorindex'])
    ->name('mayor.reporte');

    //Balance
                Route::get('/reporte/balance-excel', [generarPDF::class, 'exportbalanceExcel'])
    ->name('balance.export.excel');

    Route::get('/reporte/balance-pdf', [generarPDF::class, 'generarBalance'])
    ->name('balance.export.pdf');
    Route::get('/reporte/balancechart', [generarPDF::class, 'balanceindex'])
    ->name('balance.reporte');

    //Kardex Inventario
            Route::get('/reporte/kardexinventario', [generarPDF::class, 'KardexInvenarioindex'])
    ->name('reporte.kardeinventario');

    Route::get('export/Kardexinventario', [generarPDF::class, 'exportKardexExcel'])
    ->name('export.reporte.kardeinventario');

        Route::get('/reporte/kardexinventario-pdf', [generarPDF::class, 'generarKardex'])
    ->name('kardexinv.export.pdf');

            Route::get('/reporte/kardexresumenpdf', [generarPDF::class, 'generarKardexResumen'])
    ->name('kardexresumen.export.pdf');


Route::get('/php-gd-check', function () {
    return extension_loaded('gd') ? 'GD cargado' : 'GD no está cargado';
});



Route::get('/php-version-check', function () {
    return [
        'version' => PHP_VERSION,
        'ini_file' => php_ini_loaded_file(),
        'gd' => extension_loaded('gd') ? 'GD cargado' : 'GD no está cargado',
    ];
});

Route::get('/limpiar-todo', function() {
    \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    return "Caché del servidor borrada exitosamente";
});



Route::post('/arqueocaja/CierreCaja/{arqueocaja}', [ArqueoCajaController::class, 'CierreCaja'])->name('arqueocaja.cierre');
Route::delete('/cash/{cash}', [CashRegisterController::class, 'destroy'])->name('cash.destroy');
// routes/web.php
// web.php

Route::delete('arqueocaja/{arqueocaja}', [ArqueoCajaController::class, 'destroy'])->name('arqueocaja.destroy');

Route::post('arqueocaja/venta/{arqueocaja}', [ArqueoCajaController::class, 'generarRecibo'])
->name('arqueocaja.vistapreviapdfventa');

Route::post('arqueocaja/compra/{arqueocaja}', [compraController::class, 'generarRecibo'])
->name('arqueocaja.vistapreviapdfcompra');




Route::get('/compras/detalles/{idComprobante}', [compraController::class, 'mostrarDetalles']);

Route::get('/compras/detallesSCAN/{SKU}', [compraController::class, 'mostrarDetallesScanner']);

Route::get('/comprar/SCANdetalles/{SKU}', [compraController::class, 'mostrarDetallesCompraScanner']);
Route::post('/compras/store', [compraController::class, 'store'])->middleware('web')->name('compras.store');

Route::get('/metodopago/detalle/{id}', [MetodoPagoController::class, 'detalle']);
Route::post('/metodopago/detalle/{id}', [MetodoPagoController::class, 'detalle']);

Route::get('/comprobantes/{id}/detalles', [ComprobantesController::class, 'getDetalles']);
Route::delete('destroy/{comprobante}', [comprobantesController::class, 'destroy'])->name('comprobante.destroy');
Route::get('/comprobante/descargar-formato', [comprobantesController::class, 'descargarFormatoComprobantes'])->name('comprobante.formato');
Route::post('/comprobante/importar-masivo', [comprobantesController::class, 'importarMasivoComprobantes'])->name('comprobante.importar');
// Ponlas ANTES de Route::resources([...]) o usa el prefijo /comprobantes-masivo/
Route::get('/comprobantes-masivo/descargar-formato', [comprobantesController::class, 'descargarFormatoComprobantes'])->name('comprobante.formato');
Route::post('/comprobantes-masivo/importar', [comprobantesController::class, 'importarMasivoComprobantes'])->name('comprobante.importar');


Route::get('/create/{comprobante}', [detallecomprobanteController::class, 'create'])->name('detallecomprobante.create');
Route::get('/edit/{comprobante}', [detallecomprobanteController::class, 'edit'])->name('detallecomprobante.edit');
Route::post('/detallecomprobante/detalles/',[detallecomprobanteController::class,'obtenerdetalles'])->name('detallecomprobante.obtener');

Route::get('/contabilidad/polizas', [FolioContableController::class, 'index'])->name('folios.index');
Route::post('/contabilidad/polizas/store', [FolioContableController::class, 'store'])->name('folios.store');
Route::get('/contabilidad/polizas/{idFolio}', [FolioContableController::class, 'show'])->name('folios.show');
Route::get('/contabilidad/polizas/{idFolio}/imprimir', [FolioContableController::class, 'imprimir'])->name('folios.imprimir');
Route::post('/contabilidad/polizas/{idFolio}/anular', [FolioContableController::class, 'anular'])->name('folios.anular');
Route::get('/contabilidad/estados-financieros', [EstadosFinancierosController::class, 'index'])->name('contabilidad.estados');



Route::post('/cuentas/agregar', [CuentaContableController::class, 'agregar']);
Route::get('/cuentas/obtener/{id}', [CuentaContableController::class, 'obtener']);
Route::put('/cuentas/editar/{id}', [CuentaContableController::class, 'editar']);
    
Route::post('/cuentas/agregar', [CuentaContableController::class, 'store']);
Route::get('/cuentas/fetch', [CuentaContableController::class, 'fetch'])->name('cuentas.fetch');
Route::get('/crear-cuentas-raiz', [CuentaContableController::class, 'createRootCuentasIfNotExist']);
Route::get('/verificar-raiz-tienda/{tiendaId}', [CuentaContableController::class, 'checkRootForTienda']);
Route::get('/fetch', [CuentaContableController::class, 'fetch'])->name('fetch');

// 1. RUTAS FIJAS PRIMERO (si van abajo, Laravel cree que "padres" o "fetch2" es un {id})
Route::get('/cuentas/fetch2', [CuentaContableController::class, 'fetch2'])->name('fetch2');
Route::get('/cuentas/padres', [CuentaContableController::class, 'fillParentCategory'])->name('padres');
Route::get('/cuentas/descargar-formato', [CuentaContableController::class, 'descargarFormatoCuentas'])->name('cuentas.formato');
Route::get('/cuentas/plantilla-csv', [CuentaContableController::class, 'descargarPlantillaCuentas'])->name('cuentas.plantilla');

Route::post('/cuentas/generar-numero', [CuentaContableController::class, 'generarNumeroCuenta'])->name('cuentas.generarNumeroCuenta');
Route::post('/cuentas/add', [CuentaContableController::class, 'add'])->name('cuentas.add');
Route::post('/cuentas/update', [CuentaContableController::class, 'update'])->name('update');
Route::post('/cuentas/delete', [CuentaContableController::class, 'delete'])->name('cuentas.delete');
Route::post('/cuentas/move', [CuentaContableController::class, 'moveNode'])->name('cuentas.move');
Route::post('/cuentas/importar-masivo', [CuentaContableController::class, 'importarMasivoCuentas'])->name('cuentas.importar');

// 2. RUTAS CON PARÁMETROS O RESOURCE AL FINAL
Route::get('/cuentas', [CuentaContableController::class, 'index'])->name('cuentas.index');
// Si tenías Route::resource('cuentas', ...) o Route::get('/cuentas/{id}', ...), déjalos aquí al final.





Route::get('/etadirect', [etadirectController::class, 'index'])->name('etadirect.index');
Route::post('/etadirect/reporte-discrepancias', [etadirectController::class, 'reporteDiscrepancias'])->name('etadirect.reporteDiscrepancias');

Route::get('/etadirect-formatoEta',[etadirectController::class,'descargarFormeta'])->name('etadirect.formeta');
Route::post('/etadirect-JoboCommand',[etadirectController::class,'JoboCommand'])->name('etadirect.JoboCommand');
//Route::post('/etadirect-AutomataValidarMamo',[etadirectController::class,'AutomataValidarMamo'])->name('etadirect.AutomataValidarMamo');
//Route::post('/etadirect-AutomataValidarMamoOrden',[etadirectController::class,'AutomataValidarMamoOrden'])->name('etadirect.AutomataValidarMamoOrden');

// 📅 1. Ruta para el Formulario A (Lotes Semanales de 500)
Route::any('/etadirect-AutomataValidarMamo', [etadirectController::class, 'AutomataValidarMamo'])
     ->name('etadirect.AutomataValidarMamo');

// 📦 2. Ruta para el Formulario B (Validación Express de una sola Orden)
Route::any('/etadirect-AutomataValidarMamoOrden', [etadirectController::class, 'AutomataValidarMamoOrden'])
     ->name('etadirect.AutomataValidarMamoOrden');

     // 📦 3. Ruta para el Formulario B (Validación Express de una sola Orden)
Route::any('/etadirect-ExcelAutomataValidarMamoOrden', [etadirectController::class, 'AutomataValidarMamoOrdenExcel'])
     ->name('etadirect.AutomataValidarMamoOrdenExcel');

    

Route::get('/reportes/descargar/{archivo}', function ($archivo) {
    $path = storage_path('app/public/reportes/' . $archivo);
    if (file_exists($path)) {
        return response()->download($path); // Quitamos el deleteFileAfterSend para que no se borre y puedas probar
    }
    abort(404);
})->name('reportes.descargar');
     
Route::post('/etadirect/importar',[etadirectController::class,'importarMAMO'])->name('etadirect.importar');
Route::post('/exportar-etadirect', [etadirectController::class, 'exportar'])->name('etadirect.exportar');

Route::get('/mamo/progreso', [etadiRECTController::class, 'consultarProgresoMamo'])->name('mamo.progreso');


//MB51 SAP

Route::middleware('auth')->group(function () {
    Route::get('/mb51/importar',  [Mb51ImportController::class, 'form'])->name('mb51.form');
    Route::post('/mb51/importar', [Mb51ImportController::class, 'importar'])->name('mb51.importar');
    Route::get('/mb51/formato',   [Mb51ImportController::class, 'descargarFormato'])->name('mb51.formato'); 
    Route::get('/mb51/tabla',     [Mb51ImportController::class, 'tabla'])->name('mb51.tabla');
    Route::get('/mb51/pendientes/formato', [Mb51ImportController::class, 'descargarPendientes'])->name('mb51.descargarPendientes');
    Route::post('/mb51/pendientes/reporte', [Mb51ImportController::class, 'generarReporteJustificacion'])->name('mb51.reporteJustificacion');
    Route::get('/mb51/reporte/progreso/{jobId}',[Mb51ImportController::class, 'progresoReporte'])->name('mb51.reporteProgreso');
    
    // AGREGA ESTA LÍNEA:
    Route::get('/mb51/reporte/descargar/{jobId}',[Mb51ImportController::class, 'descargarReporte'])->name('mb51.reporteDescargar');
});

Route::get('/abrmateriales', [ArbolMaterialesController::class, 'fetch2'])->name('fetchabrmateriales');
Route::get('/abrmatpadres', [ArbolMaterialesController::class, 'fillParentCategory'])->name('abrpadres');
Route::get('/abrmatcategoria', [ArbolMaterialesController::class, 'fillEstructura'])->name('abrcategoria');
Route::post('/abrmat/add', [ArbolMaterialesController::class, 'add'])->name('arbolmateriales.add');
Route::post('/abrmatupdate', [ArbolMaterialesController::class, 'update'])->name('arbolmateriales.update');
Route::post('/abrmateriales/generarabrmat', [ArbolMaterialesController::class, 'generarNumeroCuenta'])->name('arbolmateriales.generarNumeroCuenta');
Route::post('/abrmateriales/delete', [ArbolMaterialesController::class, 'delete'])->name('arbolmateriales.delete');

Route::get('/arbmanoobra', [AbrmanoobraController::class, 'fetch2'])->name('fetchabrmomat');
Route::get('/arbmatmopadres', [AbrmanoobraController::class, 'fillParentCategory'])->name('arbpadres');
Route::post('/arbmanoobramatmo/add', [AbrmanoobraController::class, 'add'])->name('abrmanoobra.add');
Route::post('/arbmanoobramatmoupdate', [AbrmanoobraController::class, 'update'])->name('abrmanoobra.update');
Route::post('/arbamtmo/generarabrmatmo', [AbrmanoobraController::class, 'generarNumeroCuenta'])->name('abrmanoobra.generarNumeroCuenta');
Route::post('/arbmatmo/delete', [AbrmanoobraController::class, 'delete'])->name('abrmanoobra.delete');
Route::post('/abr/importarpadreshijos',[AbrmanoobraController::class,'importarmasivohijospadresMAMO'])->name('arbolmamo.importarhijospadres');
Route::get('/abr-formatoHijoPadres',[AbrmanoobraController::class,'descargarFormHijosPadresMAMO'])->name('arbolmamo.formetahijospadres');
Route::post('/abrmover/move', [AbrmanoobraController::class, 'moveNode'])->name('abrmanoobra.move');

Route::get('/tree', [TreematerialescategoriaController::class, 'fetch2'])->name('fetchtree');
Route::post('/treerelacion', [TreematerialescategoriaController::class, 'fetchrelacion'])->name('treerelacion');

Route::get('/exportar-eta-excel', [etadirectController::class, 'exportarExcel'])
    ->name('exportar.eta.excel');



Route::get('/treepadres', [TreematerialescategoriaController::class, 'fillParentCategory'])->name('treepadres');
Route::get('/treecategoria', [TreematerialescategoriaController::class, 'fillEstructura'])->name('treecategoria');
Route::POST('/treecategoriaELIMINAR', [TreematerialescategoriaController::class, 'eliminarvalidacion'])->name('treecategoriaeliminar');
Route::post('/tree/add', [TreematerialescategoriaController::class, 'add'])->name('treematerialescategoria.add');
Route::post('/treeupdate', [TreematerialescategoriaController::class, 'update'])->name('treematerialescategoria.update');
Route::post('/tree/generartree', [TreematerialescategoriaController::class, 'generarNumeroCuenta'])->name('treematerialescategoria.generarNumeroCuenta');
Route::post('/tree/delete', [TreematerialescategoriaController::class, 'delete'])->name('treematerialescategoria.delete');
Route::post('/tree/importar',[TreematerialescategoriaController::class,'importarMAMO'])->name('treematerialescategoria.importar');
Route::post('/tree/importarhijos',[TreematerialescategoriaController::class,'importarmasivohijos'])->name('treematerialescategoria.importarhijos');
Route::post('/tree/importarpadreshijos',[TreematerialescategoriaController::class,'importarmasivohijospadres'])->name('treematerialescategoria.importarhijospadres');

Route::post('/tree/importargeneral',[TreematerialescategoriaController::class,'importarmasivorelaciones'])->name('treematerialescategoria.importargeneralrealciones');
Route::post('/treematerialescategoria/move', [TreematerialescategoriaController::class, 'moveNode'])->name('treematerialescategoria.move');

Route::get('/tree-formatoEta',[TreematerialescategoriaController::class,'descargarFormeta'])->name('treematerialescategoria.formeta');
Route::get('/tree-formatoHijo',[TreematerialescategoriaController::class,'descargarFormHijos'])->name('treematerialescategoria.formetahijos');
Route::get('/tree-formatoHijoPadres',[TreematerialescategoriaController::class,'descargarFormHijosPadres'])->name('treematerialescategoria.formetahijospadres');

Route::get('/tree-formatoRelaciones',[TreematerialescategoriaController::class,'descargarFormMasivoRelaciones'])->name('treematerialescategoria.formetarelaciones');

route::get('/materialmanoobra/lista',[materialmanoobraController::class,'index'])->name('manoobramaterial.lista');
Route::get('/materialmanoobra/descargarformato',[materialmanoobraController::class,'descargarFormato'])->name('manoobramaterial.formato');
Route::post('/materialmanoobra/importar',[materialmanoobraController::class,'importarMAMO'])->name('manoobramaterial.importar');
// Rutas para la gestión masiva de Mano de Obra y Materiales (MAMO)
Route::get('/mano-obra-material/descargar-formato', [materialmanoobraController::class, 'descargarFormatoEditar'])
    ->name('manoobramaterial.formato.edit');

Route::post('/mano-obra-material/importar', [materialmanoobraController::class, 'importarMAMOEditar'])
    ->name('manoobramaterial.importar.editar');


//Route::get('/pagotecnico/lista', [PagotecnicoController::class, 'index'])->name('pagotecnico.lista');
Route::post('/pagotecnico/importar', [pagotecnicoController::class, 'importarPagosTecnico'])->name('pagotecnico.importar');

Route::get('/pagos-tecnico/exportar-fotos', [PagotecnicoController::class, 'exportarFotosZip'])->name('pagostecnico.exportarfotos');


Route::get('/pagotecnico.formato-pago', [PagotecnicoController::class, 'descargarFormatoPago'])->name('pagotecnico.formato-pago');

// Ruta nueva e independiente para descargar el formato de modificación
Route::get('/descarga-directa-formato-modificar', [PagotecnicoController::class, 'descargarFormatoModificacionPago'])
    ->name('pagotecnico.nuevo_formato_descarga');

    Route::post('/pagotecnico/EditarMasivo', [PagotecnicoController::class, 'modificarPagosTecnicoMasivo'])->name('pagotecnico.editar-masivo');

Route::get('/pagotecnico.Exportar', [PagotecnicoController::class, 'exportarExcel'])->name('pagotecnico.exportar');

// ============================================================================
// RUTAS DE LIQUIDACIÓN Y PAGO A TÉCNICOS (DEBEN IR ANTES DE Route::resources)
// ============================================================================
Route::middleware(['auth'])->group(function () {
    Route::get('/descarga-formato-liquidacion-tecnico', [pagotecnicoController::class, 'descargarFormatoLiquidacion'])->name('pagotecnico.formato.liquidacion');
    Route::post('/procesar-liquidacion-tecnico-excel', [pagotecnicoController::class, 'procesarExcelLiquidacion'])->name('pagotecnico.procesar.excel');
    Route::post('/contabilizar-liquidacion-tecnico/{id}', [pagotecnicoController::class, 'contabilizarYGenerarPago'])->name('pagotecnico.contabilizar');
    Route::get('/comprobante-liquidacion-tecnico-pdf/{id}', [pagotecnicoController::class, 'imprimirPdfPago'])->name('pagotecnico.pdf');
    Route::get('/mis-pagos-tecnico', [pagotecnicoController::class, 'misPagosTecnico'])->name('pagotecnico.mios');
    Route::post('/mis-pagos-tecnico/aceptar/{id}', [pagotecnicoController::class, 'aceptarPagoTecnico'])->name('pagotecnico.aceptar');
});



Route::middleware(['auth'])->group(function () {
    // Panel principal de Planilla, Horarios y Vacaciones
    Route::get('/planillas', [PlanillaHorariosController::class, 'index'])->name('planillas.index');

    // Catálogo de Turnos y Asignación Dinámica de Horarios
    Route::post('/planillas/turnos', [PlanillaHorariosController::class, 'storeTurno'])->name('planillas.turnos.store');
    Route::post('/planillas/asignar-horario', [PlanillaHorariosController::class, 'asignarHorario'])->name('planillas.horarios.asignar');
    Route::post('/planillas/asistencia', [PlanillaHorariosController::class, 'registrarAsistencia'])->name('planillas.asistencia.store');

    // Configuración Salarial y Vacaciones
    Route::post('/planillas/config-salarial', [PlanillaHorariosController::class, 'guardarConfigSalarial'])->name('planillas.config.store');
    Route::post('/planillas/vacaciones', [PlanillaHorariosController::class, 'solicitarVacaciones'])->name('planillas.vacaciones.store');
    Route::post('/planillas/vacaciones/{id}/aprobar', [PlanillaHorariosController::class, 'aprobarVacaciones'])->name('planillas.vacaciones.aprobar');

    // Generación, Edición de Bonos/Descuentos y Contabilización de Planilla
    Route::post('/planillas/generar', [PlanillaHorariosController::class, 'generar'])->name('planillas.generar');
    Route::get('/planillas/{id}', [PlanillaHorariosController::class, 'show'])->name('planillas.show');
    Route::post('/planillas/detalle/{id}/actualizar', [PlanillaHorariosController::class, 'actualizarDetalle'])->name('planillas.detalle.update');
    Route::post('/planillas/{id}/contabilizar', [PlanillaHorariosController::class, 'contabilizar'])->name('planillas.contabilizar');
});



Route::middleware(['auth'])->group(function () {
    // Vista de gestión de suscripción, tramos de uso y facturas de prorrateo
    Route::get('/suscripciones/prorrateo', [SuscripcionCambioPlanController::class, 'index'])
        ->name('suscripciones.prorrateo.index');

    // Simulación AJAX previa al cambio de plan (devuelve desglose por días)
    Route::post('/suscripciones/{id}/simular-cambio', [SuscripcionCambioPlanController::class, 'simularCambio'])
        ->name('suscripciones.simularCambio');

    // Ejecutar el cambio de plan y generar factura/nota de ajuste
    Route::post('/suscripciones/{id}/ejecutar-cambio', [SuscripcionCambioPlanController::class, 'ejecutarCambio'])
        ->name('suscripciones.ejecutarCambio');

    // Marcar factura de prorrateo como pagada
    Route::post('/suscripciones/facturas/{id}/pagar', [SuscripcionCambioPlanController::class, 'marcarFacturaPagada'])
        ->name('suscripciones.facturas.pagar');
});


Route::post('/extraccion-masiva', [TecnicoController::class, 'extraccionMasiva'])
    ->name('pagotecnico.extraccion-masiva');
Route::get('/tecnicos', [TecnicoController::class, 'index'])->name('tecnico.index');
Route::post('/tecnico/bajaorden/{etadirect}', [TecnicoController::class, 'bajaorden'])->name('tecnico.bajaorden'); 
Route::get('/tecn/materiales/{id}', [TecnicoController::class, 'InsertarMaterialesTecnico'])->name('tecnico.insertarmateriales');


Route::post('/memoria-fotografica', [TecnicoController::class, 'generarMemoriaFotografica'])
    ->name('pagotecnico.memoria-fotografica');    

    Route::delete('/expediente/foto/{id}/eliminar', [TecnicoController::class, 'eliminarFoto'])
    ->name('expediente.foto.eliminar')
    ->middleware('can:borrar_foto');


Route::get('/documentosap/lista',[documentosapController::class,'index'])->name('documentosap.lista');

Route::get('/movimientomateriales/lista',[movimientomaterialesController::class,'index'])->name('movimientomateriales.lista');
Route::post('/movimientomateriales/importar',[movimientomaterialesController::class,'importarMAMO'])->name('movimientomateriales.importar');
Route::get('/movimientomateriales-formatoEta',[movimientomaterialesController::class,'descargarFormeta'])->name('movimientomateriales.formeta');
Route::post('/movimientomateriales-AutomataValidarMamo',[movimientomaterialesController::class,'AutomataValidarMamo'])->name('movimientomateriales.AutomataValidarMamo');
Route::post('/movimientomateriales-AutomataValidarMamoOrden',[movimientomaterialesController::class,'AutomataValidarMamoOrden'])->name('movimientomateriales.AutomataValidarMamoOrden');
Route::get('/exportar-movimientomateriales-excel', [movimientomaterialesController::class, 'exportarExcelMovimientos'])
    ->name('exportar.movimientomateriales.excel');
Route::get('/movimientomaterialesTtabla', [movimientomaterialesController::class, 'fetchrelacionmovimientosmat'])->name('fetchrelacionmovimientomateriales');
// Reportes de Kardex de Inventario
Route::get('/reportes/kardex-excel', [movimientomaterialesController::class, 'exportarKardexExcelResumen'])->name('kardexmov.excel');

// Ruta para descargar el Kardex de movimiento de materiales
Route::get('/reportes/kardex-materiales', [movimientomaterialesController::class, 'exportarKardexMateriales'])->name('kardex.materiales');



use App\Http\Controllers\MaterialSapController;

// Ruta para procesar la subida del archivo CSV
Route::post('/material-sap/importar', [MaterialSapController::class, 'importarExistenciaSap'])->name('material.importarmamo');

// Ruta para descargar el layout/formato vacío
Route::get('/material-sap/descargar-formato', [MaterialSapController::class, 'descargarFormatoExistenciaSap'])->name('material.formatomamo');
Route::post('/stocksap/importar',[MaterialSapController::class,'importaExistenciaSaprMAMO'])->name('stocksap.importar');
Route::get('/stocksap/exportarformato',[MaterialSapController::class,'descargarFormatoExistenciaSap'])->name('stocksap.exportarformato');
Route::get('/stocksap/lista',[MaterialSapController::class,'index'])->name('stocksap.index');

Route::get('/documento-sap', [DocumentoSapController::class, 'index'])->name('documentosap.index');
Route::post('/documento-sap/importar', [DocumentoSapController::class, 'importar'])->name('documentosap.importar');
Route::get('/documento-sap/descargar-formato', [DocumentoSapController::class, 'descargarFormato'])->name('documentosap.formato');

Route::get('/tecnico', [TecnicoController::class, 'index'])->name('tecnico.lista');
Route::get('/GeneralBuckettecnico', [TecnicoController::class, 'BucketOrdenes'])->name('ver-bucketOrdenesGeneral');
Route::get('/BucketTabla', [TecnicoController::class, 'RelacionBucketOrdenes'])->name('fetchrelacionBucketOrdenes');
Route::get('/expr-bucketordenes-excel', [TecnicoController::class, 'exportarExcel'])
    ->name('bucketordenes.exportarExcel');

Route::post('/tecnico/crear',[TecnicoController::class,'store'])->name('tecnico.store');
Route::post('/Editecni/editar',[TecnicoController::class,'exist'])->name('tecnico.exist');
Route::post('/tecnico/exist',[TecnicoController::class,'exist'])->name('tecnico.storexist');
Route::get('/tecnico/{user}/edit',[TecnicoController::class,'edit'])->name('tecnico.edit');
Route::get('buckettecnicoconstruccion/{tecbucket}', [TecnicoController::class,'inventariotecnicoorden'])
    ->name('tecnico.inventario');
Route::post('/expediente/foto/actualizar-overlay', [TecnicoController::class, 'actualizarOverlayFoto'])
    ->name('expediente.foto.actualizar_overlay')
    ->middleware('auth');

    Route::get('/inventario/fotos/{ordenId}', function ($ordenId) {
    $orden = Expedientetecnico::findOrFail($ordenId);
    
    // Retornamos las fotos filtradas por el campo 'Orden'
    return Expedientefotograficotecnico::where('Orden', $orden->Orden)->get();
})->name('inventariofotos.orden')->middleware('auth');

Route::get('/expediente/fotos-orden/{orden}', function ($orden) {
    $fotos = \App\Models\Expedientefotograficotecnico::where('Orden', $orden)
        ->orderBy('created_at', 'desc')
        ->get();

    return response()->json($fotos);
})->name('expediente.fotos.listar');


Route::get('/expediente/foto-base64/{id}', [TecnicoController::class, 'obtenerFotoBase64'])
    ->name('expediente.foto.base64');


// Cambia Route::get por Route::delete
Route::delete('/eliminartecnico/{id}', [TecnicoController::class, 'destroy'])->name('tecnico.destroy');

// Ruta para procesar el archivo Excel y descargar el ZIP con las firmas
Route::post('/reportes/exportar-firmas', [ReporteOrdenesFirmadasController::class, 'generarExpedientePdf'])->name('reportes.exportarFirmas');
Route::get('/reportes/verificar-estado', [ReporteOrdenesFirmadasController::class, 'verificarEstadoReporte'])->name('reportes.verificar-estado');

Route::get('/expedientetecnico/descargar-formato-csv', [TecnicoController::class, 'descargarMasivaFormeta'])
    ->name('expedientetecnico.MasivodescargarFormeta');    

Route::post('/expedientetecnico/MASIVOimportar', [TecnicoController::class, 'importarExpedientes'])
    ->name('expedientetecnico.importar');
    
Route::get('/reportes/descargar/{archivo}', [ReporteOrdenesFirmadasController::class, 'descargar'])
    ->where('archivo', '.*')
    ->name('reportes.descargar');


Route::get('/verbtecnico/{usbucket}/ver-bucket',[TecnicoController::class,'bucket'])->name('tecnico.bucket');
Route::get('/buckettecnicos',[TecnicoController::class,'bucketlista'])->name('tecnico.buckettecnico');
Route::post('tecnico/{tecnico}/operartrabajo/{expediente}', [TecnicoController::class, 'operarTrabajo'])
    ->name('tecnico.operartrabajo');
Route::put('/expedientetecnico/cambiar-estatus', [TecnicoController::class, 'cambiarEstatus'])
    ->name('manoobramaterial.cambiarEstatus');

Route::get('/pctecnico/{user}/pago-cobro',[TecnicoController::class,'pagocobro'])->name('tecnico.pagocobro');
Route::get('/vptecnico/{user}/ver-produccion',[TecnicoController::class,'produccion'])->name('tecnico.produccion');
Route::get('/crear/tecnico',[TecnicoController::class,'create'])->name('tecnico.create');
Route::get('/tecnico-formatoExpediente',[TecnicoController::class,'descargarFormeta'])->name('tecnico.formexpediente');
Route::get('/tecnico-formatoinventario',[TecnicoController::class,'descargarinventario'])->name('tecnico.forminventario');
Route::post('/tecnicoim/importar',[TecnicoController::class,'importarMAMO'])->name('tecnico.importar');
Route::post('/tecnicoinv/importar',[TecnicoController::class,'importarInvTecnico'])->name('tecnico.invimportar');
Route::post('/exportar-tecnicoordenes', [TecnicoController::class, 'exportar'])->name('tecnico.exportar');
Route::post('/exportar-pagotecnico/{naturaleza}', [TecnicoController::class, 'exportarPagoTecnico'])
    ->name('verpagotecnico.exportar');

Route::get('/tecnicoTtabla', [TecnicoController::class, 'fetchrelacionTecnico'])->name('fetchtablaT');


Route::get('/etaTtabla', [etadirectController::class, 'fetchrelacionEta'])->name('fetchrelacionEta');


Route::get('/tecnicotabla', [TecnicoController::class, 'fetchrelacion'])->name('fetchtabla');
Route::get('/tecnicotablaS', [TecnicoController::class, 'fetchrelacionS'])->name('fetchtablaS');
Route::get('/tecnicotablaP', [TecnicoController::class, 'fetchrelacionP'])->name('fetchtablaP');
Route::get('/tecnicotablaC', [TecnicoController::class, 'fetchrelacionC'])->name('fetchtablaC');
Route::get('/tecnicoinvtabla', [TecnicoController::class, 'fetchrelacioninv'])->name('fetchinvtabla');
Route::get('/tecnologiacategoria', [TecnicoController::class, 'fillEstructura'])->name('tecnologiaarb');
Route::get('/manoobracategoria/{id}', [TecnicoController::class, 'fillEstructuraMO'])->name('manoobrarb');
Route::get('/obtener-items-sap', [TecnicoController::class, 'obtenerItemsSap']);
Route::get('/obtener-centros-locales', [TecnicoController::class, 'obtenerCentrosLocales']);

Route::get('/obtener-productos-inventario', [TecnicoController::class, 'obtenerProductosInventario']);

Route::get('/obtener-existencias-sap', [TecnicoController::class, 'obtenerExistenciasSap']);

Route::get('/inventariolista', [TecnicoController::class, 'InventarioLista'])->name('inventariolista');
Route::get('/tecnico/materiales/scan-global/{sku}', [TecnicoController::class, 'scanMaterialGlobal'])->name('tecnico.materiales.scan_global');
Route::post('/tecnico/guardar-firma-rapida', [TecnicoController::class, 'guardarFirmaRapida'])->name('tecnico.guardar.firma.rapida');
Route::post('/expediente/guardar-foto-flotante', [TecnicoController::class, 'guardarFotografiaAjax'])
     ->name('expediente.guardar_foto_ajax');



Route::get('/inventariolistadetalle', [TecnicoController::class, 'obtenerdetalless'])->name('inventariolistadetalles');

    Route::post('/tecnico/validar-materiales', [etadirectController::class, 'AutomataValidarMamoOrdenTecnico'])
        ->name('tecnico.validar.materiales');


Route::get('/abrinventariotecnico', [TecnicoController::class, 'fetch2'])->name('fetchabrestructura');

// routes/web.php
Route::get('/tienda/facturas/{tienda}/edit', [tiendaController::class, 'editfactura'])
    ->name('tienda.editfactura');

    Route::post('/subir-imaen', [tiendaController::class, 'editfacturaplantilla'])
    ->name('subir.imagen');

Route::get('/mostrarconsulta/{plantilla}/plantilla', [tiendaController::class, 'ejecutarConsultaConMetadata'])->name('plantilla.consulta');
Route::post('/plantilla/consulta', [tiendaController::class, 'ejecutarConsultaConMetadata'])->name('plantilla.consulta');
Route::post('/plantilla/PDF', [tiendaController::class, 'PDF'])->name('plantilla.PDF');

//Route::get('/clientes/lista', [clienteController::class, 'lista'])->name('lista');
//Route::get('/clientes/lista', [compraController::class, 'lista'])->middleware('web')->name('clientes.lista');

Route::post('/clientes', [clienteController::class, 'store'])
    ->name('clientes.store')

    ->middleware('permission:crear-cliente');  // Mantener la restricción de permisos

Route::post('/clientes/existente', [clienteController::class, 'exist'])
    ->name('clientes.storexist')

    ->middleware('permission:crear-cliente');  // Mantener la restricción de permisos

    // Cambia esto:
Route::get('clientes/lista', [clienteController::class, 'listaClientes'])
    ->name('clientes.lista_manual') // <--- CAMBIA EL NOMBRE AQUÍ
    ->withoutMiddleware(['auth']);


//Route::get('/clientes/obtener', [clienteController::class, 'obtenerClientes'])
  //  ->name('clientes.obtener')
//    ->withoutMiddleware(['auth']);

    Route::get('clientes/obtener', [clienteController::class, 'obtenerClientes'])
    ->name('clientes.obtener')
    ->withoutMiddleware(['auth', VerifyCsrfToken::class]);

    Route::middleware(['auth'])->group(function () {
        Route::get('/panel', [homeController::class, 'index'])->name('panel.index');
    });
Route::post('/panel/reporte-cache', function (Request $request) {
    $ordenes = $request->input('ordenes', []);
    $fkTienda = session('user_fkTienda');
    $userId = Auth::id(); // O session('user_id') según como manejes la sesión

    if (empty($ordenes)) {
        return response()->json([]);
    }

    // 1. Obtener el centro asociado al usuario actual en la tienda
    // (Busca el último centro registrado para este técnico en movimientomateriales; 
    // si lo guardas en la tabla 'users', cámbialo por: Auth::user()->centro)
    $centroUsuario = DB::table('movimientomateriales')
        ->where('fkTecnico', $userId)
        ->where('fkTienda', $fkTienda)
        ->whereNotNull('CENTRO')
        ->where('CENTRO', '<>', '')
        ->orderBy('id', 'desc')
        ->value('CENTRO');

    // 2. Consultar los expedientes que coinciden con los primeros 8 dígitos de cache_materiales_
    $resultados = DB::table('expedientetecnico as et')
        ->leftJoin('movimientomateriales as mm', 'mm.fkExpediente', '=', 'et.id')
        ->where('et.fkTienda', $fkTienda)
        ->where(function ($query) use ($ordenes) {
            foreach ($ordenes as $num8) {
                $query->orWhere('et.Orden', 'LIKE', $num8 . '%');
            }
        })
        ->select(
            DB::raw('LEFT(et.Orden, 8) as orden_8'),
            'et.id as expediente_id',
            'et.Orden as orden_completa',
            'et.NOMBRECLIENTE',
            DB::raw('MAX(mm.CENTRO) as centro')
        )
        ->groupBy('et.id', 'et.Orden', 'et.NOMBRECLIENTE')
        ->get();

    // 3. Evaluar si el centro del usuario hace match con alguno de los centros reportados
    if (!empty($centroUsuario)) {
        $coincidenciasCentro = $resultados->filter(function ($item) use ($centroUsuario) {
            return trim((string)$item->centro) === trim((string)$centroUsuario);
        });

        // Si hace match, devolver SOLO las órdenes asociadas a ese centro
        if ($coincidenciasCentro->isNotEmpty()) {
            $resultados = $coincidenciasCentro;
        }
    }

    // Devolver indexado por los 8 dígitos de la orden
    return response()->json($resultados->keyBy('orden_8'));
})->name('panel.reporteCache');

Route::post('/tecnico/sincronizar-cache-pendiente', function (Request $request) {
    if (!Auth::check()) {
        return response()->json(['ok' => false, 'message' => 'Sesión expirada'], 401);
    }

    $ordenCompleta = trim((string) $request->input('orden'));
    $fkExpediente  = (int) $request->input('fkExpediente');
    $items         = $request->input('items', []);
    $fkTienda      = session('user_fkTienda');

    if (empty($fkExpediente)) {
        return response()->json(['ok' => false, 'message' => 'Expediente inválido'], 400);
    }

    // Extraemos los 8 dígitos solo como metadato identificador de familia de orden
    preg_match('/^(\d{8})/', $ordenCompleta, $matches);
    $orden8 = $matches[1] ?? substr(preg_replace('/\D/', '', $ordenCompleta), 0, 8);

    if (empty($items)) {
        return response()->json(['ok' => true, 'accion' => 'sin_cambios']);
    }

    $centro = DB::table('movimientomateriales')
        ->where('fkExpediente', $fkExpediente)
        ->whereNotNull('CENTRO')
        ->where('CENTRO', '<>', '')
        ->orderBy('id', 'desc')
        ->value('CENTRO');

    // Identificación estricta por fkExpediente (sin colisión entre orden y complemento)
    CacheOrdenPendiente::updateOrCreate(
        [
            'fkExpediente' => $fkExpediente,
            'fkTienda'     => $fkTienda,
        ],
        [
            'orden_8'    => $orden8, // Se guarda para identificar que pertenece a la misma orden base
            'centro'     => $centro,
            'fkTecnico'  => Auth::id(),
            'items_json' => is_array($items) ? $items : [],
        ]
    );

    return response()->json(['ok' => true, 'accion' => 'sincronizado']);
})->name('tecnico.sincronizar.cache');


    Route::post('/plantilla/obtenerplantillas',[tiendaController::class,'obtenerplantillas'])->name('plantilla.plantillas');
    Route::post('/obtener/plantilla', [tiendaController::class, 'obtenerplantillaselect'])->name('plantilla.selectplantilla');
    Route::post('/obtener/TiendaPlantilla', [tiendaController::class, 'obtenerplantillaselectTienda'])->name('plantilla.selectplantillaTienda');

    /*Route::get('/test-clientes', function() {
        $clientes = Cliente::with('persona')->get();

        return response()->json($clientes);
    })->name('client.obtener');*/

    Route::get('/test-clientes', function(Request $request) {
        // Obtener el término de búsqueda desde la URL
        $searchTerm = $request->get('search', '');

        // Filtrar los clientes según el término de búsqueda
        $clientes = Cliente::with('persona')

            ->whereHas('persona', function ($query) use ($searchTerm) {
                $query->where('estado', '<>', 0)
                ->where(function ($q) use ($searchTerm) {
                    $q->where('razon_social', 'like', "%{$searchTerm}%")
                      ->orWhere('numero_documento', 'like', "%{$searchTerm}%");
                });

            })
            ->get();

        // Retornar los resultados como JSON
        return response()->json($clientes);
    })->name('client.obtener');


    Route::get('/test-clientesfill', function(Request $request) {
        // Obtener el término de búsqueda desde la URL
        $searchTerm = $request->get('search', '');
        // Filtrar los clientes según el término de búsqueda
        $persona = Persona::with('cliente')
        ->whereDoesntHave('cliente', function ($query) {
            $query->where('estado', '<>', 0);
        })
        ->get();
        // Retornar los resultados como JSON
        return response()->json($persona);
    })->name('client.obtenerfill');

        Route::get('/test-tecnicofill', function(Request $request) {
        // Obtener el término de búsqueda desde la URL
        $searchTerm = $request->get('search', '');
        // Filtrar los clientes según el término de búsqueda
        $persona = Persona::with('tecnico')
        ->whereDoesntHave('tecnico', function ($query) {
            $query->where('estado', '<>', 0);
        })
        ->get();
        // Retornar los resultados como JSON
        return response()->json($persona);
    })->name('tecnico.obtenerfill');

Route::resource('userstore', usuariotiendaController::class);
// Grupo de rutas para la gestión y actualización de firmas locales (Base64)
Route::prefix('firmas')->name('firmas.')->group(function () {
    
    // Ruta para actualizar la firma del usuario (Tabla: users)
    Route::post('/usuario', [UserController::class, 'guardarFirmaUsuario'])
        ->name('usuario');
        
    // Ruta para actualizar la firma del representante (Tabla: tienda)
    Route::post('/tienda', [TiendaController::class, 'guardarFirmaTienda'])
        ->name('tienda');
});



Route::post('/tiendas', [userController::class, 'getTiendasByEmail'])->middleware('web');

Route::get('/test-notification', function () {
    $user = User::where('name', 'root')->first();
    $lote = Lotesalarma::first(); // Asegúrate de que exista al menos uno

    if ($user && $lote) {
        $user->notify(new LoteVencimientoNotification($lote));
        return "Notificación enviada a la base de datos.";
    }
    return "No se encontró usuario o lote.";
});


Route::get('/401', function () {
    return view('pages.401');
});
Route::get('/404', function () {
    return view('pages.404');
});
Route::get('/500', function () {
    return view('pages.500');
});
