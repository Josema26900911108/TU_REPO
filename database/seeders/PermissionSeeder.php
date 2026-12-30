<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permisos = [

            //categorías
            'panel-categoria',
            'ver-categoria',
            'crear-categoria',
            'editar-categoria',
            'eliminar-categoria',

                        // Planilla y Horarios
            'ver-planilla',
            'crear-planilla',
            'editar-planilla',
            'contabilizar-planilla',

            // Suscripciones y Prorrateo
            'ver-suscripcion',
            'cambiar-plan-suscripcion',
            'pagar-factura-suscripcion',

            // 1. Liquidación y Pago a Técnicos
            'ver-liquidacion',
            'operar-liquidacion',
            'autorizar-liquidacion',
            'firmar-liquidacion',
            'contabilizar-liquidacion',
            'anular-liquidacion',

            // 2. Presupuesto Corporativo y Punto de Equilibrio
            'ver-presupuesto',
            'crear-presupuesto',
            'editar-presupuesto',
            'mover-nodo-presupuesto',
            'asignar-presupuesto',
            'clonar-rama-presupuesto',
            'clonar-presupuesto',
            'trasladar-presupuesto',
            'exportar-presupuesto',
            'importar-presupuesto',

            // 3. Salud del Negocio, Notificaciones y WhatsApp
            'ver-salud-negocio',
            'enviar-whatsapp-salud',
            'ver-notificaciones-negocio',
            'crear-campana-whatsapp',
            'ver-campana-whatsapp',

            // Presupuesto y Control Financiero
            'ver-presupuesto',
            'crear-presupuesto',
            'editar-presupuesto',
            'mover-nodo-presupuesto',
            'asignar-presupuesto',
            'clonar-rama-presupuesto',
            'clonar-presupuesto',
            'trasladar-presupuesto',
            'exportar-presupuesto',
            'importar-presupuesto',

            // 6. Suscripciones y Facturación SaaS
            'gestionar-mi-suscripcion',      // Dueño de negocio (ver estado y subir comprobante)
            'administrar-suscripciones-saas', // Administrador del sistema (enviar cobros y aprobar/rechazar)


            // 4. Producción y Supervisión Técnica
            'ver-produccion-tecnicos',
            'ver-mi-produccion-tecnico',

            // 5. Conciliación y Costos
            'ver-montos-conciliacion',
            'ver-conciliacion-financiera',

            //foliocontable
            'panel-foliocontable',
            'ver-foliocontable',
            'crear-foliocontable',
            'revertir-foliocontable',
            'anular-foliocontable',

            //Cliente
            'ver-cliente',
            'panel-cliente',
            'crear-cliente',
            'editar-cliente',
            'eliminar-cliente',

            //Bancos
            'panel-bancos',
            'ver-bancos',   
            'crear-bancos',
            'editar-bancos',
            'eliminar-bancos',

            //rutas_clientes
            'ver-rutacliente',
            'ver-despacho-piloto',

                        // 3. Salud del Negocio, Árbol Financiero, Niveles y WhatsApp
            'ver-salud-negocio',
            'enviar-whatsapp-salud',
            'ver-notificaciones-negocio',
            'configurar-arbol-salud',
            'ver-salud-nivel-2',
            'ver-salud-nivel-3',
            'ver-salud-nivel-4',
            'gestionar-nivel-tienda',


            //Compra
            'ver-compra',
            'panel-compra',
            'crear-compra',
            'mostrar-compra',
            'eliminar-compra',
            'carga-masiva-compras',

            //Marca
            'panel-marca',
            'ver-marca',
            'crear-marca',
            'editar-marca',
            'eliminar-marca',

            //Presentacione
            'panel-presentacione',
            'ver-presentacione',
            'crear-presentacione',
            'editar-presentacione',
            'eliminar-presentacione',

            //Producto
            'panel-producto',
            'ver-producto',
            'crear-producto',
            'editar-producto',
            'eliminar-producto',
            'vertienda-producto',
            'crear-productomasivo',

            //Proveedore
            'panel-proveedore',
            'ver-proveedore',
            'crear-proveedore',
            'editar-proveedore',
            'eliminar-proveedore',

            'crear-mb51',
            'ver-mb51',

            //Venta
            'ver-venta',
            'crear-venta',
            'mostrar-venta',
            'eliminar-venta',
            'pre-venta',
            'cobrar-ventadirecta',
            'vender-a-cliente',

            //venta mobil
            'crear-ventamobile',
            'ver-ventamobile',

            //Reporte
            'reporte-venta',
            'reporte-compra',
            'ver-reporteria',
            'ver-diario',
            'ver-mayor',
            'ver-balance',
            'ver-puntodeequilibrio',
            'ver-utilidades',
            'ver-flujoefectivo',
            'ver-kardex',

            //Roles
            'ver-role',
            'crear-role',
            'editar-role',
            'eliminar-role',

            //Comprobante
            'ver-comprobante',
            'crear-comprobante',
            'editar-comprobante',
            'eliminar-comprobante',
            'descargar-formato-comprobante',
            'importar-comprobante',

            //User
            'panel-user',
            'ver-user',
            'crear-user',
            'editar-user',
            'eliminar-user',

            //Perfil
            'ver-perfil',
            'editar-perfil',
            //Caja
            'ingresar-caja',
            'panel-caja',
            'panel-caja-otro',
            'panel-caja-banco',
            'panel-caja-comprar',
            'panel-caja-venta',
            'aperturar-caja',
            'ver-caja',
            'editar-caja',
            'eliminar-caja',
            'crear-caja',
            'caja-cobrar-venta',
            'caja-anular-venta',
            'caja-ver-venta',
            'ver-todas-cajas',
            //Permisos
            'ver-permiso',
            'crear-permiso',
            'editar-permiso',
            'eliminar-permiso',
            //Tienda
            'ver-tienda',
            'crear-tienda',
            'editar-tienda',
            'eliminar-tienda',

            //Centro
            'ver-centro',
            'crear-centro',
            'editar-centro',
            'eliminar-centro',
            'ver-centro',

            //Organizacion centros
            'ver-centroorganizacion',
            'crear-centroorganizacion',
            'editar-centroorganizacion',
            'eliminar-centroorganizacion',
            'ver-centroorganizacion',
            'trasladar-centro',
            //Usuario por Tienda
            'ver-usuariotienda',
            'editar-usuariotienda',
            'crear-usuariotienda',
            'eliminar-usuariotienda',

            //APP TECNICA mano de obra
            'ver-materialmanoobra',
            'editar-materialmanoobra',
            'crear-materialmanoobra',
            'eliminar-materialmanoobra',
            'eliminar-orden',

            //APP CONCILIACION
            'ver-conciliacion',
            'editar-conciliacion',
            'EXPORTAR-conciliacion',
            'importar-conciliacion',
            
            //APP ETA
            'ver-eta',
            'editar-eta',
            'crear-eta',
            'crear-etamaterial',
            'crear-etamaterial',
            'eliminar-eta',
            //documentos sap
            'ver-documentosap',
            'editar-documentosap',
            'crear-documentosap',
            'eliminar-documentosap',

            //existencias sap
            'ver-existenciasap',
            'vertienda-producto',
            //movimientos materiales
            'ver-movimientomateriales',
            'editar-movimientomateriales',
            'crear-movimientomateriales',
            'eliminar-movimientomateriales',
            'ver-opciones-material',

            //tecnico
            'ver-tecnico',
            'editar-tecnico',
            'buckets-tecnicos',
            'ruta-tecnico',
            'ordenruta-tecnico',
            'bucket-tecnico',
            'crear-tecnico',
            'eliminar-tecnico',
            'ver-bucketOrdenesGeneral',
            'panel-ordenes-pendientes',
            'panel_ordenes_pendientes_general',
            'borrar_foto',

            //contrata
            'ver-contrata',
            'editar-contrata',
            'crear-contrata',
            'eliminar-contrata',

            //arbolmaterial
            'ver-arbolmaterial',
            'editar-arbolmaterial',
            'crear-arbolmaterial',
            'eliminar-arbolmaterial',

            //arbrmanoobra
            'ver-arbrmanoobra',
            'editar-arbrmanoobra',
            'crear-arbrmanoobra',
            'eliminar-arbrmanoobra',

            //treematerialescategoria
            'ver-treematerialescategoria',
            'editar-treematerialescategoria',
            'crear-treematerialescategoria',
            'eliminar-treematerialescategoria',

            //pagotecnico
            'ver-pagotecnico',
            'editar-pagotecnico',
            'crear-pagotecnico',
            'eliminar-pagotecnico',
            'ver-cobrotecnico',
            'ver-pagocobrotecnico',
            'modificar-materialmanoobra',



        ];

            foreach ($permisos as $perm) {

            Permission::updateOrCreate(
                ['name' => $perm],
                ['guard_name' => 'web'] // asegúrate que coincida con tu guard
            );
        }

        $this->command->info('Permisos actualizados correctamente.');

    }

}
