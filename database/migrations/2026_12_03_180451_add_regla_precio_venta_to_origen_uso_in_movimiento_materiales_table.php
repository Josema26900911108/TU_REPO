<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE movimiento_materiales MODIFY COLUMN origen_uso ENUM(
            'compra_nacional', 'compra_local', 'importacion', 'bonificacion_compra', 'ajuste_costo_compra',
            'devolucion_cliente', 'consignacion_recibida', 'donacion_recibida', 'reingreso_prestamo',
            'venta_directa', 'venta_credito', 'venta_domicilio', 'preventa_escritorio', 'preventa_movil',
            'cierre_venta_directa', 'cierre_venta_caja', 'cierre_venta_movil', 'anulacion_venta', 'anulacion_compra',
            'exportacion', 'devolucion_proveedor', 'consignacion_enviada',
            'obsequio_marketing', 'muestra_medica', 'bonificacion_venta', 'regla_precio_venta', 'combo_paquete', 'canje_puntos',
            'regularizacion_lote', 'conteo_fisico', 'cambio_presentacion',
            'consumo_materia_prima', 'ingreso_producto_terminado', 'ingreso_subproducto',
            'merma_proceso', 'reproceso_fallido', 'ensamblaje_kit', 'desensamblaje',
            'traslado_entre_bodegas', 'stock_en_transito', 'ajuste_inventario_positivo', 'ajuste_inventario_negativo',
            'saldo_inicial', 'cambio_sku_etiquetado', 'reacondicionado_refurbished',
            'despacho_instalacion', 'consumo_instalacion', 'devolucion_instalacion', 'material_dañado_obra',
            'herramienta_en_obra', 'retiro_instalacion_vieja', 'garantia_instalacion',
            'despacho_a_tecnico', 'retorno_de_tecnico', 'consumo_en_obra', 'garantia_otorgada',
            'uso_herramienta_interna', 'venta_en_ruta', 'liquidacion_de_ruta',
            'baja_por_vencimiento', 'baja_por_rotura_daño', 'baja_por_obsolescencia', 'perdida_por_robo',
            'bloqueado_por_calidad', 'cuarentena_sanitaria', 'autoconsumo_personal', 'gasto_administrativo',
            'mantenimiento_sede', 'donacion_entregada', 'conversion_a_activo_fijo', 'otros'
        ) NOT NULL DEFAULT 'otros'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE movimiento_materiales MODIFY COLUMN origen_uso ENUM(
            'compra_nacional', 'importacion', 'devolucion_cliente', 'consignacion_recibida', 
            'donacion_recibida', 'reingreso_prestamo', 'venta_directa', 'exportacion', 
            'devolucion_proveedor', 'consignacion_enviada', 'obsequio_marketing', 'bonificacion_venta', 
            'consumo_materia_prima', 'ingreso_producto_terminado', 
            'ingreso_subproducto', 'merma_proceso', 'reproceso_fallido', 'ensamblaje_kit', 
            'desensamblaje', 'traslado_entre_bodegas', 'stock_en_transito', 'ajuste_inventario_positivo', 
            'ajuste_inventario_negativo', 'saldo_inicial', 'cambio_sku_etiquetado', 
            'reacondicionado_refurbished', 'despacho_instalacion', 'consumo_instalacion', 
            'devolucion_instalacion', 'material_dañado_obra', 'herramienta_en_obra', 
            'retiro_instalacion_vieja', 'garantia_instalacion', 'despacho_a_tecnico', 
            'retorno_de_tecnico', 'consumo_en_obra', 'garantia_otorgada', 'uso_herramienta_interna', 
            'venta_en_ruta', 'liquidacion_de_ruta', 'baja_por_vencimiento', 'baja_por_rotura_daño', 
            'baja_por_obsolescencia', 'perdida_por_robo', 'bloqueado_por_calidad', 
            'cuarentena_sanitaria', 'autoconsumo_personal', 'gasto_administrativo', 
            'mantenimiento_sede', 'donacion_entregada', 'conversion_a_activo_fijo', 'otros'
        ) NOT NULL DEFAULT 'otros'");
    }
};
