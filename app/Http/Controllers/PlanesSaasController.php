<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlanesSaasController extends Controller
{
    /**
     * Administrador SaaS: Gestión del Árbol de Nodos Raíz, Módulos y Perfiles en USD
     */
    public function adminPreciario()
    {
        $nodos = DB::table('saas_planes_nodos')
            ->orderByRaw('COALESCE(parent_id, id) ASC')
            ->orderByRaw('parent_id IS NOT NULL ASC')
            ->orderBy('tipo_nodo')
            ->orderBy('nombre')
            ->get();

        $raices        = $nodos->whereNull('parent_id');
        $hijosPorPadre = $nodos->whereNotNull('parent_id')->groupBy('parent_id');

        return view('suscripciones.preciario_admin', compact('nodos', 'raices', 'hijosPorPadre'));
    }

    /**
     * Guarda un Nodo Raíz, Módulo Funcional o Perfil de Usuario manualmente
     */
    public function guardarNodo(Request $request)
    {
        $request->validate([
            'parent_id'          => 'nullable|integer|exists:saas_planes_nodos,id',
            'tipo_nodo'          => 'nullable|in:RAIZ,MODULO,PERFIL',
            'perfil_destino'     => 'nullable|string|max:30',
            'codigo'             => 'nullable|string|max:40',
            'nombre'             => 'required|string|max:150',
            'descripcion'        => 'nullable|string|max:1000',
            'permisos_asociados' => 'nullable|string|max:3000',
            'precio_usd'         => 'required|numeric|min:0',
            'precio_combo_usd'   => 'nullable|numeric|min:0',
            'min_items_combo'    => 'nullable|integer|min:1|max:20',
            'es_obligatorio'     => 'nullable|boolean',
            'permite_cantidad'   => 'nullable|boolean',
        ]);

        $parentId    = $request->parent_id ?: null;
        $tipoNodo    = $parentId ? ($request->tipo_nodo ?: 'MODULO') : 'RAIZ';
        $precioInd   = round((float) $request->precio_usd, 2);
        $precioCombo = ($tipoNodo !== 'PERFIL' && $request->filled('precio_combo_usd'))
            ? round((float) $request->precio_combo_usd, 2)
            : $precioInd;

        DB::table('saas_planes_nodos')->insert([
            'parent_id'          => $parentId,
            'tipo_nodo'          => $tipoNodo,
            'perfil_destino'     => $request->perfil_destino ?: null,
            'codigo'             => trim((string) $request->codigo) ?: null,
            'nombre'             => trim($request->nombre),
            'descripcion'        => trim((string) $request->descripcion) ?: null,
            'permisos_asociados' => trim((string) $request->permisos_asociados) ?: null,
            'precio_usd'         => $precioInd,
            'precio_combo_usd'   => $precioCombo,
            'min_items_combo'    => max(1, (int) $request->input('min_items_combo', 2)),
            'es_obligatorio'     => $request->boolean('es_obligatorio'),
            'permite_cantidad'   => $tipoNodo === 'PERFIL' ? true : $request->boolean('permite_cantidad'),
            'activo'             => true,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        return back()->with('success', 'Nodo de servicio agregado correctamente al preciario.');
    }

    /**
     * Elimina un nodo raíz (y en cascada sus hijos) o un ítem individual
     */
    public function eliminarNodo($id)
    {
        DB::table('saas_planes_nodos')->where('id', $id)->delete();
        return back()->with('success', 'Nodo eliminado del preciario.');
    }

    /**
     * Descarga el archivo CSV plantilla con los encabezados exactos (12 columnas)
     */
    public function descargarFormatoCsv()
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Formato_Preciario_SaaS_Perfiles_GT.csv"',
        ];

        $filas = [
            ['codigo', 'codigo_padre', 'tipo_nodo', 'perfil_destino', 'nombre', 'descripcion', 'permisos_asociados', 'precio_usd', 'precio_combo_usd', 'min_items_combo', 'es_obligatorio', 'permite_cantidad'],
            ['PLAN-GEN', '', 'RAIZ', '', 'ERP General Todo-en-Uno (Base)', 'Incluye 1 Gerencial + 1 Admin + 1 Operativo - POS - catalogo - clientes - compras - caja basica - usuarios y roles.', 'panel-categoria,ver-categoria,crear-categoria,editar-categoria,eliminar-categoria,panel-marca,ver-marca,crear-marca,editar-marca,eliminar-marca,panel-presentacione,ver-presentacione,crear-presentacione,editar-presentacione,eliminar-presentacione,panel-producto,ver-producto,crear-producto,editar-producto,eliminar-producto,vertienda-producto,crear-productomasivo,panel-cliente,ver-cliente,crear-cliente,editar-cliente,eliminar-cliente,ver-rutacliente,panel-proveedore,ver-proveedore,crear-proveedore,editar-proveedore,eliminar-proveedore,panel-compra,ver-compra,crear-compra,mostrar-compra,eliminar-compra,carga-masiva-compras,ver-venta,crear-venta,mostrar-venta,eliminar-venta,pre-venta,cobrar-ventadirecta,vender-a-cliente,crear-ventamobile,ver-ventamobile,ingresar-caja,panel-caja,aperturar-caja,ver-caja,editar-caja,eliminar-caja,crear-caja,caja-cobrar-venta,caja-anular-venta,caja-ver-venta,ver-comprobante,crear-comprobante,editar-comprobante,eliminar-comprobante,descargar-formato-comprobante,importar-comprobante,ver-kardex,reporte-venta,reporte-compra,ver-reporteria,ver-perfil,editar-perfil,panel-user,ver-user,crear-user,editar-user,eliminar-user,ver-role,crear-role,editar-role,eliminar-role,ver-permiso,crear-permiso,editar-permiso,eliminar-permiso,ver-tienda,crear-tienda,editar-tienda,eliminar-tienda,ver-usuariotienda,crear-usuariotienda,editar-usuariotienda,eliminar-usuariotienda,gestionar-mi-suscripcion', '45.00', '', '2', '0', '0'],
            ['GEN-BANCO', 'PLAN-GEN', 'MODULO', '', 'Bancos Tesoreria y Cajas Multi-Turno', 'Gestion de cuentas bancarias - cajas banco - cajas de otros turnos y supervision de todas las cajas.', 'panel-bancos,ver-bancos,crear-bancos,editar-bancos,eliminar-bancos,panel-caja-otro,panel-caja-banco,panel-caja-comprar,panel-caja-venta,ver-todas-cajas', '8.00', '5.00', '2', '0', '0'],
            ['GEN-CONTA', 'PLAN-GEN', 'MODULO', '', 'Contabilidad Folios y Estados Financieros', 'Folios contables - libro diario - mayor - balance - utilidades - flujo efectivo - punto equilibrio y salud nivel 2-4.', 'panel-foliocontable,ver-foliocontable,crear-foliocontable,revertir-foliocontable,anular-foliocontable,ver-diario,ver-mayor,ver-balance,ver-puntodeequilibrio,ver-utilidades,ver-flujoefectivo,ver-salud-negocio,ver-notificaciones-negocio,configurar-arbol-salud,ver-salud-nivel-2,ver-salud-nivel-3,ver-salud-nivel-4,gestionar-nivel-tienda', '12.00', '8.00', '2', '0', '0'],
            ['GEN-PRES', 'PLAN-GEN', 'MODULO', '', 'Presupuesto Corporativo y Centros de Costo', 'Gestion de centros - organizacion multi-centro - clonacion - traslado e importacion de presupuestos.', 'ver-centro,crear-centro,editar-centro,eliminar-centro,ver-centroorganizacion,crear-centroorganizacion,editar-centroorganizacion,eliminar-centroorganizacion,trasladar-centro,ver-presupuesto,crear-presupuesto,editar-presupuesto,mover-nodo-presupuesto,asignar-presupuesto,clonar-rama-presupuesto,clonar-presupuesto,trasladar-presupuesto,exportar-presupuesto,importar-presupuesto', '10.00', '6.50', '2', '0', '0'],
            ['GEN-TEC', 'PLAN-GEN', 'MODULO', '', 'Operaciones Tecnicas Cuadrillas y Contratas', 'Gestion de tecnicos - buckets de ordenes - despacho piloto - rutas - contratas y produccion.', 'ver-tecnico,crear-tecnico,editar-tecnico,eliminar-tecnico,bucket-tecnico,buckets-tecnicos,ver-bucketOrdenesGeneral,ver-despacho-piloto,ruta-tecnico,ordenruta-tecnico,panel-ordenes-pendientes,panel_ordenes_pendientes_general,eliminar-orden,borrar_foto,ver-produccion-tecnicos,ver-mi-produccion-tecnico,ver-contrata,crear-contrata,editar-contrata,eliminar-contrata', '12.00', '8.00', '2', '0', '0'],
            ['GEN-MAT', 'PLAN-GEN', 'MODULO', '', 'Materiales Mano de Obra y Arbol Expedientes', 'Catalogo material y mano de obra - movimientos - Arbol Paso 1 - Mano Obra Paso 2 y Expedientes Paso 3.', 'ver-materialmanoobra,crear-materialmanoobra,editar-materialmanoobra,eliminar-materialmanoobra,modificar-materialmanoobra,ver-opciones-material,ver-movimientomateriales,crear-movimientomateriales,editar-movimientomateriales,eliminar-movimientomateriales,ver-arbolmaterial,crear-arbolmaterial,editar-arbolmaterial,eliminar-arbolmaterial,ver-arbrmanoobra,crear-arbrmanoobra,editar-arbrmanoobra,eliminar-arbrmanoobra,ver-treematerialescategoria,crear-treematerialescategoria,editar-treematerialescategoria,eliminar-treematerialescategoria', '12.00', '8.00', '2', '0', '0'],
            ['GEN-SAP', 'PLAN-GEN', 'MODULO', '', 'Integracion SAP Existencias MB51 y ETA', 'Carga de documentos SAP - existencias SAP - movimientos MB51 y control de ETA materiales.', 'ver-documentosap,crear-documentosap,editar-documentosap,eliminar-documentosap,ver-existenciasap,ver-mb51,crear-mb51,ver-eta,crear-eta,editar-eta,eliminar-eta,crear-etamaterial', '14.00', '9.50', '2', '0', '0'],
            ['GEN-CONC', 'PLAN-GEN', 'MODULO', '', 'Conciliacion de Ordenes y Liquidaciones', 'Cruce masivo de ordenes - pago tecnico - cobro tecnico - operar - autorizar - firmar y contabilizar liquidaciones.', 'ver-conciliacion,editar-conciliacion,importar-conciliacion,EXPORTAR-conciliacion,ver-conciliacion-financiera,ver-montos-conciliacion,ver-pagotecnico,crear-pagotecnico,editar-pagotecnico,eliminar-pagotecnico,ver-cobrotecnico,ver-pagocobrotecnico,ver-liquidacion,operar-liquidacion,autorizar-liquidacion,firmar-liquidacion,contabilizar-liquidacion,anular-liquidacion', '15.00', '10.00', '2', '0', '0'],
            ['GEN-WA', 'PLAN-GEN', 'MODULO', '', 'WhatsApp Multi-Sesion y Alertas Salud', 'Sesion QR dedicada por tienda - envio de alertas financieras y notificaciones WhatsApp.', 'enviar-whatsapp-salud,gestionar-mi-suscripcion', '8.00', '5.00', '2', '0', '0'],
            ['GEN-USR-OP', 'PLAN-GEN', 'PERFIL', 'OPERATIVO', 'Usuario Operativo Comercial Base', 'Licencia para cajero - vendedor de mostrador o recepcion (ventas POS - preventa y caja de turno).', 'ver-producto,ver-cliente,crear-cliente,ver-rutacliente,ver-venta,crear-venta,mostrar-venta,pre-venta,cobrar-ventadirecta,vender-a-cliente,crear-ventamobile,ver-ventamobile,ingresar-caja,panel-caja,aperturar-caja,ver-caja,crear-caja,caja-cobrar-venta,caja-ver-venta', '4.50', '4.50', '2', '0', '1'],
            ['GEN-USR-TEC', 'PLAN-GEN', 'PERFIL', 'OPERATIVO', 'Tecnico / Piloto de Campo (Alto Volumen)', 'Licencia operativa de campo con carga de fotos - rutas - bucket diario - materiales y produccion.', 'ver-tecnico,bucket-tecnico,ver-despacho-piloto,ruta-tecnico,ordenruta-tecnico,panel-ordenes-pendientes,ver-mi-produccion-tecnico,ver-movimientomateriales,crear-movimientomateriales,borrar_foto', '7.50', '7.50', '2', '0', '1'],
            ['GEN-USR-ADM', 'PLAN-GEN', 'PERFIL', 'ADMINISTRATIVO', 'Usuario Administrativo / Liquidador Extra', 'Licencia administrativa para compras - kardex - bancos - folios - contabilidad - SAP - conciliacion y liquidaciones.', 'panel-compra,ver-compra,crear-compra,mostrar-compra,carga-masiva-compras,panel-proveedore,ver-proveedore,crear-proveedore,ver-kardex,panel-bancos,ver-bancos,crear-bancos,panel-foliocontable,ver-foliocontable,crear-foliocontable,ver-diario,ver-mayor,ver-balance,ver-puntodeequilibrio,ver-utilidades,ver-flujoefectivo,ver-documentosap,crear-documentosap,ver-existenciasap,ver-mb51,crear-mb51,ver-eta,crear-eta,ver-conciliacion,importar-conciliacion,EXPORTAR-conciliacion,ver-pagotecnico,crear-pagotecnico,ver-liquidacion,operar-liquidacion', '9.50', '9.50', '2', '0', '1'],
            ['GEN-USR-GER', 'PLAN-GEN', 'PERFIL', 'GERENCIAL', 'Usuario Gerencial / Director Extra', 'Licencia gerencial con autorizacion de liquidaciones - presupuestos - arboles - salud nivel 2-4 y usuarios.', 'ver-todas-cajas,ver-salud-negocio,configurar-arbol-salud,ver-salud-nivel-2,ver-salud-nivel-3,ver-salud-nivel-4,gestionar-nivel-tienda,ver-presupuesto,crear-presupuesto,editar-presupuesto,clonar-presupuesto,trasladar-presupuesto,ver-arbolmaterial,ver-arbrmanoobra,ver-treematerialescategoria,ver-conciliacion-financiera,ver-montos-conciliacion,ver-pagocobrotecnico,autorizar-liquidacion,firmar-liquidacion,contabilizar-liquidacion,anular-liquidacion,ver-produccion-tecnicos,panel-user,ver-user,crear-user,editar-user,ver-role,crear-role,editar-role', '14.00', '14.00', '2', '0', '1'],
            ['GEN-USR-SUP', 'PLAN-GEN', 'PERFIL', 'CORPORATIVO', 'SuperUsuario Corporativo Multi-Tienda', 'Acceso transversal a todas las tiendas y centros de la corporacion sin duplicar licencia.', 'ver-tienda,editar-tienda,ver-usuariotienda,crear-usuariotienda,editar-usuariotienda,ver-centro,crear-centro,editar-centro,ver-centroorganizacion,crear-centroorganizacion,editar-centroorganizacion,trasladar-centro,ver-todas-cajas,ver-salud-negocio,ver-salud-nivel-2,ver-salud-nivel-3,ver-salud-nivel-4,ver-balance,ver-utilidades,ver-flujoefectivo,ver-presupuesto,panel-user,ver-user,crear-user,editar-user,ver-role,crear-role,editar-role', '18.00', '18.00', '2', '0', '1'],
            ['GEN-USR-AUD', 'PLAN-GEN', 'PERFIL', 'AUDITOR', 'Auditor Externo / Solo Lectura', 'Consulta de ventas - compras - kardex - bancos - folios - estados financieros - conciliacion y liquidaciones.', 'ver-venta,mostrar-venta,ver-compra,mostrar-compra,ver-kardex,ver-bancos,ver-todas-cajas,ver-foliocontable,ver-diario,ver-mayor,ver-balance,ver-puntodeequilibrio,ver-utilidades,ver-flujoefectivo,ver-conciliacion,ver-conciliacion-financiera,ver-liquidacion,ver-presupuesto,ver-salud-negocio,ver-salud-nivel-2,ver-salud-nivel-3,ver-salud-nivel-4', '6.00', '6.00', '2', '0', '1'],
        ];

        $callback = function () use ($filas) {
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            foreach ($filas as $fila) {
                fputcsv($output, $fila, ';');
            }
            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Importador Universal: soporta Excel (.xlsx/.xls), CSV (; o ,) y TXT tabulado (UTF-8 / Windows-1252 / UTF-16)
     */
    public function importarCsv(Request $request)
    {
        $request->validate([
            'archivo_preciario' => 'required|file|mimes:csv,txt,xlsx,xls',
        ]);

        $archivo     = $request->file('archivo_preciario');
        $extension   = strtolower($archivo->getClientOriginalExtension());
        $filasCrudas = [];

        if (in_array($extension, ['xlsx', 'xls'], true) && class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($archivo->getRealPath());
            $filasCrudas = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
        } else {
            $contenidoRaw = file_get_contents($archivo->getRealPath());

            if (str_starts_with($contenidoRaw, "\xFF\xFE") || str_starts_with($contenidoRaw, "\xFE\xFF")) {
                $contenidoRaw = mb_convert_encoding($contenidoRaw, 'UTF-8', 'UTF-16');
            } elseif (!mb_check_encoding($contenidoRaw, 'UTF-8')) {
                $contenidoRaw = mb_convert_encoding($contenidoRaw, 'UTF-8', 'Windows-1252');
            }
            $contenidoRaw = preg_replace('/^\xEF\xBB\xBF/', '', $contenidoRaw);

            $tmpHandle = fopen('php://temp', 'r+');
            fwrite($tmpHandle, $contenidoRaw);
            rewind($tmpHandle);

            $primeraLinea = fgets($tmpHandle) ?: '';
            $tabs         = substr_count($primeraLinea, chr(9));
            $puntoComas   = substr_count($primeraLinea, ';');
            $pipes        = substr_count($primeraLinea, '|');

            if ($tabs >= 5) {
                $delimitador = chr(9);
            } elseif ($puntoComas >= 5) {
                $delimitador = ';';
            } elseif ($pipes >= 5) {
                $delimitador = '|';
            } else {
                $delimitador = ',';
            }
            rewind($tmpHandle);

            while (($row = fgetcsv($tmpHandle, 0, $delimitador)) !== false) {
                $filasCrudas[] = $row;
            }
            fclose($tmpHandle);
        }

        if (count($filasCrudas) < 2) {
            return back()->with('warning', 'El archivo no contiene filas de datos válidas.');
        }

        $encabezadosRaw = array_shift($filasCrudas);
        $encabezados    = array_map(fn ($h) => strtolower(trim((string) $h)), $encabezadosRaw);
        $esFormato12    = count($encabezados) >= 11 || in_array('tipo_nodo', $encabezados, true);

        $mapaCodigos = DB::table('saas_planes_nodos')->whereNotNull('codigo')->pluck('id', 'codigo')->toArray();
        $mapaNombres = DB::table('saas_planes_nodos')->pluck('id', 'nombre')->toArray();
        $procesados  = 0;

        $limpiarMonto = function ($val) {
            $clean = preg_replace('/[^0-9.,]/', '', (string) $val);
            if ($clean === '') {
                return null;
            }
            if (str_contains($clean, ',') && str_contains($clean, '.')) {
                if (strrpos($clean, ',') > strrpos($clean, '.')) {
                    $clean = str_replace(['.', ','], ['', '.'], $clean);
                } else {
                    $clean = str_replace(',', '', $clean);
                }
            } elseif (str_contains($clean, ',')) {
                $clean = str_replace(',', '.', $clean);
            }
            return round((float) $clean, 2);
        };

        foreach ($filasCrudas as $fila) {
            if (!is_array($fila) || count($fila) < 4) {
                continue;
            }

            if ($esFormato12) {
                $codigo        = trim((string) ($fila[0] ?? ''));
                $codigoPadre   = trim((string) ($fila[1] ?? ''));
                $tipoNodo      = strtoupper(trim((string) ($fila[2] ?? ($codigoPadre === '' ? 'RAIZ' : 'MODULO'))));
                $perfilDestino = strtoupper(trim((string) ($fila[3] ?? ''))) ?: null;
                $nombre        = trim((string) ($fila[4] ?? ''));
                $descripcion   = trim((string) ($fila[5] ?? ''));
                $permisos      = trim((string) ($fila[6] ?? ''));
                $precioUsd     = $limpiarMonto($fila[7] ?? '0') ?? 0.00;
                $precioCombo   = $limpiarMonto($fila[8] ?? '') ?? $precioUsd;
                $minCombo      = isset($fila[9]) && trim((string) $fila[9]) !== '' ? max(1, (int) $fila[9]) : 2;
                $obligatorio   = !empty($fila[10]) && in_array(strtolower(trim((string) $fila[10])), ['1', 'si', 'sí', 'true'], true);
                $permiteCant   = !empty($fila[11]) && in_array(strtolower(trim((string) $fila[11])), ['1', 'si', 'sí', 'true'], true);
            } else {
                $codigo        = trim((string) ($fila[0] ?? ''));
                $codigoPadre   = trim((string) ($fila[1] ?? ''));
                $tipoNodo      = $codigoPadre === '' ? 'RAIZ' : 'MODULO';
                $perfilDestino = null;
                $nombre        = trim((string) ($fila[2] ?? ''));
                $descripcion   = trim((string) ($fila[3] ?? ''));
                $permisos      = '';
                $precioUsd     = $limpiarMonto($fila[4] ?? '0') ?? 0.00;
                $precioCombo   = $limpiarMonto($fila[5] ?? '') ?? $precioUsd;
                $minCombo      = isset($fila[6]) && trim((string) $fila[6]) !== '' ? max(1, (int) $fila[6]) : 2;
                $obligatorio   = !empty($fila[7]) && in_array(strtolower(trim((string) $fila[7])), ['1', 'si', 'sí', 'true'], true);
                $permiteCant   = !empty($fila[8]) && in_array(strtolower(trim((string) $fila[8])), ['1', 'si', 'sí', 'true'], true);
            }

            if ($nombre === '') {
                continue;
            }

            if ($codigo === '') {
                $codigo = 'NODO-' . strtoupper(substr(md5($nombre . $codigoPadre), 0, 6));
            }

            if ($tipoNodo === 'PERFIL') {
                $permiteCant = true;
            }

            $parentId = null;
            if ($codigoPadre !== '') {
                $parentId = $mapaCodigos[$codigoPadre]
                    ?? ($mapaNombres[$codigoPadre]
                    ?? DB::table('saas_planes_nodos')->where('codigo', $codigoPadre)->orWhere('nombre', $codigoPadre)->value('id'));
                if (!$parentId) {
                    continue;
                }
            }

            DB::table('saas_planes_nodos')->updateOrInsert(
                ['codigo' => $codigo],
                [
                    'parent_id'          => $parentId,
                    'tipo_nodo'          => in_array($tipoNodo, ['RAIZ', 'MODULO', 'PERFIL']) ? $tipoNodo : 'MODULO',
                    'perfil_destino'     => $perfilDestino,
                    'nombre'             => $nombre,
                    'descripcion'        => $descripcion ?: null,
                    'permisos_asociados' => $permisos ?: null,
                    'precio_usd'         => $precioUsd,
                    'precio_combo_usd'   => $precioCombo,
                    'min_items_combo'    => $minCombo,
                    'es_obligatorio'     => $obligatorio,
                    'permite_cantidad'   => $permiteCant,
                    'activo'             => true,
                    'updated_at'         => now(),
                    'created_at'         => now(),
                ]
            );

            $idActual = DB::table('saas_planes_nodos')->where('codigo', $codigo)->value('id');
            $mapaCodigos[$codigo] = $idActual;
            $mapaNombres[$nombre] = $idActual;
            $procesados++;
        }

        if ($procesados === 0) {
            return back()->with('warning', 'No se importaron filas. Columnas leídas: ' . count($encabezados) . '. Verifica que el archivo tenga datos debajo de los encabezados.');
        }

        return back()->with('success', "Preciario importado con éxito: {$procesados} nodos/perfiles actualizados.");
    }

    /**
     * Cliente / Dueño de Tienda: Configurador interactivo Multi-Raíz + Módulos + Perfiles + Auditoría Verde/Rojo
     */
    public function configuradorCliente(Request $request)
    {
        $fkTienda = (int) ($request->input('tienda_id') ?: session('user_fkTienda'));
        $tienda   = DB::table('tienda')->where('idTienda', $fkTienda)->first();

        $nodos = DB::table('saas_planes_nodos')
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $raices        = $nodos->whereNull('parent_id')->values();
        $hijosPorPadre = $nodos->whereNotNull('parent_id')->groupBy('parent_id');

        $seleccionActual = DB::table('tienda_suscripcion_items')
            ->where('fkTienda', $fkTienda)
            ->get()
            ->keyBy('nodo_id');

        $raicesSeleccionadasIds = $raices
            ->filter(fn ($r) => $seleccionActual->has($r->id))
            ->pluck('id')
            ->toArray();

        if (empty($raicesSeleccionadasIds) && $raices->isNotEmpty()) {
            $raicesSeleccionadasIds = [$raices->first()->id];
        }

        $resumenUsuarios   = $this->obtenerResumenUsuariosYCupos($fkTienda);
        $auditoriaPermisos = $this->auditarCoberturaPermisosTienda($fkTienda);

        return view('suscripciones.configurador_plan', compact(
            'tienda',
            'raices',
            'hijosPorPadre',
            'seleccionActual',
            'raicesSeleccionadasIds',
            'resumenUsuarios',
            'auditoriaPermisos'
        ));
    }

    /**
     * Guarda el paquete contratado:
     * - Aplica descuento de combo SOLO a los Módulos Funcionales (MODULO).
     * - Mantiene intacta la tarifa real por volumen de los Usuarios Adicionales (PERFIL).
     * - Crea/sincroniza los roles de la tienda (fkTienda) y distribuye sus permisos.
     */
    public function guardarConfiguracionTienda(Request $request)
    {
        $request->validate([
            'raices_ids'   => 'required|array|min:1',
            'raices_ids.*' => 'integer|exists:saas_planes_nodos,id',
            'addons'       => 'nullable|array',
            'cantidades'   => 'nullable|array',
        ]);

        $fkTienda   = (int) session('user_fkTienda');
        $raicesIds  = array_unique(array_map('intval', $request->input('raices_ids', [])));
        $addonsIds  = array_unique(array_map('intval', $request->input('addons', [])));
        $cantidades = $request->input('cantidades', []);

        $nodosCatalogo = DB::table('saas_planes_nodos')
            ->where('activo', true)
            ->get()
            ->keyBy('id');

        $itemsGuardar        = [];
        $totalUsd            = 0.00;
        $minComboGlobal      = 2;
        $permisosContratados = [];
        $perfilesActivos     = ['GERENCIAL' => true, 'ADMINISTRATIVO' => true, 'OPERATIVO' => true];

        $extraerPermisos = function (?string $cadena) use (&$permisosContratados) {
            if (empty($cadena)) {
                return;
            }
            foreach (explode(',', $cadena) as $p) {
                $pClean = trim($p);
                if ($pClean !== '') {
                    $permisosContratados[$pClean] = true;
                }
            }
        };

        // 1. Nodos Raíz seleccionados
        foreach ($raicesIds as $rId) {
            $raiz = $nodosCatalogo->get($rId);
            if (!$raiz || !is_null($raiz->parent_id)) {
                continue;
            }
            $minComboGlobal = min($minComboGlobal, (int) ($raiz->min_items_combo ?? 2));
            $extraerPermisos($raiz->permisos_asociados ?? '');

            $itemsGuardar[] = [
                'fkTienda'            => $fkTienda,
                'nodo_id'             => $raiz->id,
                'cantidad'            => 1,
                'precio_unitario_usd' => $raiz->precio_usd,
                'subtotal_usd'        => $raiz->precio_usd,
                'created_at'          => now(),
                'updated_at'          => now(),
            ];
            $totalUsd += (float) $raiz->precio_usd;
        }

        // 2. Módulos y Perfiles adicionales seleccionados
        $hijosValidos = $nodosCatalogo->filter(fn ($n) => in_array((int) $n->parent_id, $raicesIds, true));
        $hijosSeleccionados = $hijosValidos->filter(function ($h) use ($addonsIds, $cantidades) {
            if ($h->es_obligatorio || in_array($h->id, $addonsIds, true)) {
                return true;
            }
            if (($h->tipo_nodo ?? '') === 'PERFIL' && (int) ($cantidades[$h->id] ?? 0) > 0) {
                return true;
            }
            return false;
        });

        $modulosContados = $hijosSeleccionados->where('tipo_nodo', '!=', 'PERFIL')->count();
        $aplicaCombo     = ($modulosContados >= $minComboGlobal) || (count($raicesIds) >= 2);

        foreach ($hijosSeleccionados as $hijo) {
            $esPerfil = (($hijo->tipo_nodo ?? '') === 'PERFIL');
            $cant     = ($hijo->permite_cantidad || $esPerfil)
                ? max(1, (int) ($cantidades[$hijo->id] ?? 1))
                : 1;

            // El descuento de combo solo aplica a módulos funcionales (MODULO), nunca a licencias de usuario (PERFIL)
            $tarifaAplicada = (!$esPerfil && $aplicaCombo && !is_null($hijo->precio_combo_usd))
                ? (float) $hijo->precio_combo_usd
                : (float) $hijo->precio_usd;

            $sub = round($cant * $tarifaAplicada, 2);
            $extraerPermisos($hijo->permisos_asociados ?? '');

            if ($esPerfil && !empty($hijo->perfil_destino)) {
                $perfilesActivos[strtoupper($hijo->perfil_destino)] = true;
            }

            $itemsGuardar[] = [
                'fkTienda'            => $fkTienda,
                'nodo_id'             => $hijo->id,
                'cantidad'            => $cant,
                'precio_unitario_usd' => $tarifaAplicada,
                'subtotal_usd'        => $sub,
                'created_at'          => now(),
                'updated_at'          => now(),
            ];
            $totalUsd += $sub;
        }

        $totalUsd = round($totalUsd, 2);

        DB::transaction(function () use ($fkTienda, $itemsGuardar, $totalUsd) {
            DB::table('tienda_suscripcion_items')->where('fkTienda', $fkTienda)->delete();
            if (!empty($itemsGuardar)) {
                DB::table('tienda_suscripcion_items')->insert($itemsGuardar);
            }

            DB::table('tienda')->where('idTienda', $fkTienda)->update([
                'tarifa_mensual_usd' => $totalUsd,
                'updated_at'         => now(),
            ]);
        });

        $this->sincronizarRolesPermisosTienda($fkTienda, array_keys($permisosContratados), $perfilesActivos);

        return redirect()->route('saas.planes.configurador')
            ->with('success', 'Plan guardado ($' . number_format($totalUsd, 2) . ' USD/mes) y roles/permisos distribuidos automáticamente en tu tienda.');
    }

    /**
     * Crea o actualiza los roles base del plan dentro de la tienda (fkTienda) y distribuye sus permisos
     */
    /**
     * Crea o actualiza los roles base del plan dentro de la tienda (fkTienda) con etiqueta de tienda
     * (palabra única o iniciales + ID de tienda) y distribuye sus permisos sin duplicados.
     */
    public function sincronizarRolesPermisosTienda(int $fkTienda, array $permisosContratados, array $perfilesActivos): void
    {
        if (empty($permisosContratados)) {
            return;
        }

        $permisoIds = [];
        foreach ($permisosContratados as $nombrePermiso) {
            $perm = DB::table('permissions')
                ->where('name', $nombrePermiso)
                ->where('guard_name', 'web')
                ->first();

            if (!$perm) {
                $idPerm = DB::table('permissions')->insertGetId([
                    'name'       => $nombrePermiso,
                    'guard_name' => 'web',
                    'fkTienda'   => $fkTienda,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $idPerm = $perm->id;
            }
            $permisoIds[$nombrePermiso] = $idPerm;
        }

     $clasificados = [
         'GERENCIAL'      => $permisosContratados,
         'ADMINISTRATIVO' => [],
         'OPERATIVO'      => [],
         'TECNICO'        => [],
         'CORPORATIVO'    => $permisosContratados,
         'AUDITOR'        => [],
     ];

        $kwAdmin = [
            'compra', 'proveedore', 'inventario', 'kardex', 'cuenta', 'asiento',
            'salud', 'arbol', 'arbrmanoobra', 'estados-financieros', 'conciliacion',
            'pagotecnico', 'cobrotecnico', 'liquidacion', 'presupuesto', 'foliocontable',
            'arqueo', 'movimiento', 'fel', 'sap', 'mb51', 'eta', 'material',
            'treemateriales', 'produccion-tecnicos', 'contrata', 'centro',
            'banco', 'diario', 'mayor', 'balance', 'puntodeequilibrio', 'utilidades', 'flujoefectivo',
        ];

        $kwOper = [
            'venta', 'cliente', 'producto', 'caja', 'fel', 'orden', 'tecnico',
            'bucket', 'despacho', 'ruta', 'mi-produccion', 'movimientomateriales',
            'borrar_foto', 'comprobante', 'categoria', 'marca', 'presentacione',
            'restaurante', 'comanda', 'delivery', 'taller', 'vehiculo',
            'hotel', 'rack', 'checkin', 'housekeeping', 'reserva',
            'spa', 'cita', 'whatsapp',
        ];

             $kwTecnico = [
         'tecnico', 'bucket', 'despacho', 'ruta', 'mi-produccion',
         'movimientomateriales', 'borrar_foto', 'orden', 'eta',
     ];

        foreach ($permisosContratados as $p) {
            $esAdminSistema = str_contains($p, 'user') || str_contains($p, 'role') || str_contains($p, 'tienda') || str_contains($p, 'suscripcion') || str_contains($p, 'permiso');

            if (str_starts_with($p, 'ver-') || str_starts_with($p, 'mostrar-') || str_starts_with($p, 'exportar-') || str_starts_with($p, 'EXPORTAR-')) {
                $clasificados['AUDITOR'][] = $p;
            }

            if (!$esAdminSistema) {
                foreach ($kwOper as $kw) {
                    if (str_contains($p, $kw)) {
                        $clasificados['OPERATIVO'][] = $p;
                        break;
                    }
                }
            }

                     if (!$esAdminSistema) {
                        foreach ($kwTecnico as $kw) {
                            if (str_contains($p, $kw)) {
                                $clasificados['TECNICO'][] = $p;
                                break;
                            }
                        }
                    }


            foreach ($kwAdmin as $kw) {
                if (str_contains($p, $kw)) {
                    $clasificados['ADMINISTRATIVO'][] = $p;
                    break;
                }
            }
        }

        // Generar etiqueta corta de la tienda: 1 palabra completa o iniciales + ID de tienda (ej. ROOT-2 o FG-3)
        $nombreTienda = trim((string) (DB::table('tienda')->where('idTienda', $fkTienda)->value('Nombre') ?? 'TIENDA'));
        $palabras     = preg_split('/\s+/u', preg_replace('/[^\p{L}\p{N}\s]/u', '', $nombreTienda), -1, PREG_SPLIT_NO_EMPTY);

        if (count($palabras) === 1) {
            $etiquetaTienda = mb_strtoupper($palabras[0]) . '-' . $fkTienda;
        } elseif (count($palabras) > 1) {
            $iniciales = '';
            foreach ($palabras as $pal) {
                $iniciales .= mb_strtoupper(mb_substr($pal, 0, 1));
            }
            $etiquetaTienda = $iniciales . '-' . $fkTienda;
        } else {
            $etiquetaTienda = 'T-' . $fkTienda;
        }

     $nombresRol = [
         'GERENCIAL'      => "Perfil Gerencial ({$etiquetaTienda})",
         'ADMINISTRATIVO' => "Perfil Administrativo ({$etiquetaTienda})",
         'OPERATIVO'      => "Perfil Operativo ({$etiquetaTienda})",
         'TECNICO'        => "Perfil Técnico ({$etiquetaTienda})",
         'CORPORATIVO'    => "SuperUsuario Corporativo ({$etiquetaTienda})",
         'AUDITOR'        => "Perfil Auditor Solo Lectura ({$etiquetaTienda})",
     ];


        foreach ($nombresRol as $clavePerfil => $nombreRol) {
            if (empty($perfilesActivos[$clavePerfil])) {
                continue;
            }

            $permsPerfil = array_unique($clasificados[$clavePerfil] ?? []);
            if (empty($permsPerfil)) {
                continue;
            }

            $rol = DB::table('roles')
                ->where('name', $nombreRol)
                ->where('fkTienda', $fkTienda)
                ->first();

            if (!$rol) {
                $roleId = DB::table('roles')->insertGetId([
                    'name'       => $nombreRol,
                    'guard_name' => 'web',
                    'fkTienda'   => $fkTienda,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $roleId = $rol->id;
            }

            DB::table('role_has_permissions')
                ->where('role_id', $roleId)
                ->where('fkTienda', $fkTienda)
                ->delete();

            $inserts       = [];
            $permIdsUnicos = [];
            foreach ($permsPerfil as $pName) {
                if (isset($permisoIds[$pName])) {
                    $pId = (int) $permisoIds[$pName];
                    if (!isset($permIdsUnicos[$pId])) {
                        $permIdsUnicos[$pId] = true;
                        $inserts[] = [
                            'permission_id' => $pId,
                            'role_id'       => $roleId,
                            'fkTienda'      => $fkTienda,
                        ];
                    }
                }
            }

            if (!empty($inserts)) {
                DB::table('role_has_permissions')->insertOrIgnore($inserts);
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Calcula usuarios activos (users.status = 1 y usuario_tienda.Estatus = 'A') vs cupos contratados
     */
    public function obtenerResumenUsuariosYCupos(int $fkTienda): array
    {
        $usuariosCorpIds = DB::table('usuario_tienda')
            ->where('fkTienda', $fkTienda)
            ->where('Estatus', 'A')
            ->pluck('fkUsuario');

        $tiendasCorpIds = DB::table('usuario_tienda')
            ->whereIn('fkUsuario', $usuariosCorpIds)
            ->where('Estatus', 'A')
            ->distinct()
            ->pluck('fkTienda')
            ->toArray();

        if (!in_array($fkTienda, $tiendasCorpIds, true)) {
            $tiendasCorpIds[] = $fkTienda;
        }

        $usuariosActivos = DB::table('users as u')
            ->join('usuario_tienda as ut', 'ut.fkUsuario', '=', 'u.id')
            ->join('tienda as t', 't.idTienda', '=', 'ut.fkTienda')
            ->leftJoin('model_has_roles as mhr', function ($j) {
                $j->on('mhr.model_id', '=', 'u.id')
                  ->where('mhr.model_type', '=', 'App\\Models\\User');
            })
            ->leftJoin('roles as r', function ($j) {
                $j->on('r.id', '=', 'mhr.role_id')
                  ->on('r.fkTienda', '=', 'ut.fkTienda');
            })
            ->whereIn('ut.fkTienda', $tiendasCorpIds)
            ->where('ut.Estatus', 'A')
            ->where('u.status', 1)
            ->select(
                'u.id',
                'u.name',
                'u.email',
                DB::raw('COUNT(DISTINCT ut.fkTienda) as total_tiendas'),
                DB::raw('GROUP_CONCAT(DISTINCT t.Nombre SEPARATOR " | ") as tiendas_acceso'),
                DB::raw('GROUP_CONCAT(DISTINCT r.name SEPARATOR ", ") as roles_asignados')
            )
            ->groupBy('u.id', 'u.name', 'u.email')
            ->orderByDesc('total_tiendas')
            ->orderBy('u.name')
            ->get();

        $items = DB::table('tienda_suscripcion_items as tsi')
            ->join('saas_planes_nodos as n', 'n.id', '=', 'tsi.nodo_id')
            ->where('tsi.fkTienda', $fkTienda)
            ->select('n.tipo_nodo', 'n.perfil_destino', 'tsi.cantidad')
            ->get();

        $cupos = [
            'GERENCIAL'      => 1,
            'ADMINISTRATIVO' => 1,
            'OPERATIVO'      => 1,
            'CORPORATIVO'    => 0,
            'AUDITOR'        => 0,
            'TECNICO' => 0,
        ];

        foreach ($items as $it) {
            if ($it->tipo_nodo === 'PERFIL' && !empty($it->perfil_destino)) {
                $key = strtoupper($it->perfil_destino);
                $cupos[$key] = ($cupos[$key] ?? 0) + (int) $it->cantidad;
            }
        }

        $totalContratados = array_sum($cupos);
        $totalActivos     = $usuariosActivos->count();

        return [
            'usuarios'           => $usuariosActivos,
            'activos'            => $totalActivos,
            'cupos_por_perfil'   => $cupos,
            'cupo_total'         => $totalContratados,
            'disponibles'        => max(0, $totalContratados - $totalActivos),
            'tiendas_vinculadas' => count($tiendasCorpIds),
        ];
    }

    /**
     * Auditoría de Cobertura de Permisos (Verde = Asignado + Roles entre paréntesis | Rojo = Sin asignar)
     */
    public function auditarCoberturaPermisosTienda(int $fkTienda): array
    {
        $nodosContratados = DB::table('tienda_suscripcion_items as tsi')
            ->join('saas_planes_nodos as n', 'n.id', '=', 'tsi.nodo_id')
            ->where('tsi.fkTienda', $fkTienda)
            ->pluck('n.permisos_asociados');

        $permisosContratados = [];
        foreach ($nodosContratados as $cadena) {
            if (empty($cadena)) {
                continue;
            }
            foreach (explode(',', $cadena) as $p) {
                $pClean = trim($p);
                if ($pClean !== '') {
                    $permisosContratados[$pClean] = true;
                }
            }
        }
        $listaPermisos = array_keys($permisosContratados);
        sort($listaPermisos);

        $rolesTienda = DB::table('roles')
            ->where('fkTienda', $fkTienda)
            ->orderBy('name')
            ->get();

        $asignaciones = DB::table('role_has_permissions as rhp')
            ->join('roles as r', 'r.id', '=', 'rhp.role_id')
            ->join('permissions as p', 'p.id', '=', 'rhp.permission_id')
            ->where('r.fkTienda', $fkTienda)
            ->select('p.name as permiso', 'r.name as rol', 'r.id as role_id')
            ->get();

        $rolesPorPermiso = [];
        foreach ($asignaciones as $a) {
            $rolesPorPermiso[$a->permiso][] = $a->rol;
        }

        $detalle        = [];
        $totalAsignados = 0;
        $totalFaltantes = 0;

        foreach ($listaPermisos as $permiso) {
            $rolesQueLoTienen = array_unique($rolesPorPermiso[$permiso] ?? []);
            $estaAsignado     = !empty($rolesQueLoTienen);

            if ($estaAsignado) {
                $totalAsignados++;
            } else {
                $totalFaltantes++;
            }

            $detalle[] = [
                'permiso'  => $permiso,
                'asignado' => $estaAsignado,
                'roles'    => $rolesQueLoTienen,
                'etiqueta' => $estaAsignado
                    ? $permiso . ' (' . implode(', ', $rolesQueLoTienen) . ')'
                    : $permiso . ' (Sin asignar a ningún rol)',
            ];
        }

        return [
            'roles_tienda'      => $rolesTienda,
            'detalle'           => $detalle,
            'total_contratados' => count($listaPermisos),
            'total_asignados'   => $totalAsignados,
            'total_faltantes'   => $totalFaltantes,
        ];
    }

    /**
     * Exporta a Excel (CSV) la matriz de Permisos Contratados vs. Roles creados en la tienda
     */
    public function exportarMatrizPermisosTiendaCsv(Request $request, $fkTienda = null)
    {
        $tiendaId  = (int) ($fkTienda ?: session('user_fkTienda'));
        $tienda    = DB::table('tienda')->where('idTienda', $tiendaId)->first();
        $auditoria = $this->auditarCoberturaPermisosTienda($tiendaId);
        $roles     = $auditoria['roles_tienda'];

        $nombreArchivo = 'Matriz_Roles_Permisos_' . preg_replace('/[^A-Za-z0-9]/', '_', $tienda->Nombre ?? 'Tienda') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
        ];

        $callback = function () use ($auditoria, $roles) {
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $encabezados = ['Permiso Contratado', 'Estado Cobertura', 'Roles donde esta asignado'];
            foreach ($roles as $r) {
                $encabezados[] = 'Rol: ' . $r->name;
            }
            fputcsv($output, $encabezados, ';');

            foreach ($auditoria['detalle'] as $item) {
                $fila = [
                    $item['permiso'],
                    $item['asignado'] ? 'ASIGNADO' : 'PENDIENTE / SIN ASIGNAR',
                    $item['asignado'] ? implode(', ', $item['roles']) : 'Ninguno',
                ];
                foreach ($roles as $r) {
                    $fila[] = in_array($r->name, $item['roles'], true) ? 'SI' : 'NO';
                }
                fputcsv($output, $fila, ';');
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }
}
