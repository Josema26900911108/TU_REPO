<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class ExpedienteTecnologiaService
{
    public function procesarPorTecnologia(array $ordenes, int $tiendaId): array
    {
        DB::connection()->disableQueryLog();

        // 1. Limpiar y normalizar las Ã³rdenes a 8 dÃ­gitos
        $ordenes8 = array_values(array_unique(array_filter(array_map(function ($o) {
            $limpia = preg_replace('/[^0-9]/', '', (string)$o);
            return strlen($limpia) >= 8 ? substr($limpia, 0, 8) : trim((string)$o);
        }, $ordenes))));

        if (empty($ordenes8)) {
            return [];
        }

        // 2. FunciÃ³n para cargar un Ã¡rbol y subir hasta su nodo raÃ­z
        $construirResolutorRaiz = function (string $tabla, bool $filtrarTienda = false) use ($tiendaId) {
            $nodos = [];
            $skuToNodoId = [];

            $query = DB::table($tabla)->select('id', 'padre_id', 'nombre', 'SKU');
            if ($filtrarTienda) {
                $query->where(function ($q) use ($tiendaId) {
                    $q->where('fkTienda', $tiendaId)
                      ->orWhereNull('fkTienda')
                      ->orWhere('fkTienda', 0);
                });
            }

            foreach ($query->cursor() as $n) {
                $nodos[(int)$n->id] = [
                    'padre_id' => (int)($n->padre_id ?? 0),
                    'nombre'   => trim((string)$n->nombre),
                ];
                $sku = trim((string)$n->SKU);
                if ($sku !== '' && !isset($skuToNodoId[$sku])) {
                    $skuToNodoId[$sku] = (int)$n->id;
                }
            }

            $obtenerRaizPorId = function (int $nodoId) use ($nodos): ?string {
                if ($nodoId <= 0 || !isset($nodos[$nodoId])) {
                    return null;
                }
                $actualId = $nodoId;
                $visitados = [];
                while (isset($nodos[$actualId]) && $nodos[$actualId]['padre_id'] > 0) {
                    if (isset($visitados[$actualId])) break;
                    $visitados[$actualId] = true;
                    $padreId = $nodos[$actualId]['padre_id'];
                    if (!isset($nodos[$padreId])) break;
                    $actualId = $padreId;
                }
                $nombreRaiz = strtoupper(trim($nodos[$actualId]['nombre']));
                return $nombreRaiz !== '' ? $nombreRaiz : null;
            };

            $mapaSkuRaiz = [];
            foreach ($skuToNodoId as $sku => $idNodo) {
                $raizNombre = $obtenerRaizPorId($idNodo);
                if ($raizNombre !== null) {
                    $mapaSkuRaiz[$sku] = $raizNombre;
                }
            }

            return [$obtenerRaizPorId, $mapaSkuRaiz];
        };

        // Ãrbol A: arbolmaterial (para resolver fkTecnologiaarbol subiendo a la raÃ­z)
        [$raizArbolMaterial, $mapaSkuArbolMaterial] = $construirResolutorRaiz('arbolmaterial', false);

        // Ãrbol B: treematerialescategoria (para Prioridad 3 buscando por SKU subiendo a la raÃ­z)
        [, $mapaSkuTreeCategoria] = $construirResolutorRaiz('treematerialescategoria', true);

        // 3. Mapear expedientes activos (id => Orden8)
        $expIdToOrden8 = [];
        $expedientesIds = [];
        $cursorExp = DB::table('expedientetecnico')
            ->where('fkTienda', $tiendaId)
            ->whereNotIn('ESTATUS', ['RE', 'B'])
            ->whereIn(DB::raw("SUBSTRING(REGEXP_REPLACE(Orden, '[^0-9]', ''), 1, 8)"), $ordenes8)
            ->select('id', DB::raw("SUBSTRING(REGEXP_REPLACE(Orden, '[^0-9]', ''), 1, 8) as ord8"))
            ->cursor();

        foreach ($cursorExp as $e) {
            $expIdToOrden8[$e->id] = $e->ord8;
            $expedientesIds[] = $e->id;
        }

        // CatÃ¡logo ligero por SKU usando CATEGORIACOBRO
        $catalogoSku = [];
        $cursorMamo = DB::table('MaterialManoObra')
            ->where(function ($q) use ($tiendaId) {
                $q->where('fkTienda', $tiendaId)
                  ->orWhereNull('fkTienda');
            })
            ->orderByRaw('CASE WHEN fkTienda = ? THEN 1 ELSE 2 END ASC', [$tiendaId])
            ->select('SKU', 'Descripcion', 'CATEGORIACOBRO')
            ->cursor();

        foreach ($cursorMamo as $itemMamo) {
            $skuM = trim((string)$itemMamo->SKU);
            if ($skuM !== '' && !isset($catalogoSku[$skuM])) {
                $catalogoSku[$skuM] = [
                    'descripcion' => (string)$itemMamo->Descripcion,
                    'cobro'       => (float)($itemMamo->CATEGORIACOBRO ?? 0),
                ];
            }
        }

        $tecnologias = [];
        $asegurarTecnologia = function (string $nombreTec) use (&$tecnologias) {
            $key = $nombreTec !== '' ? strtoupper($nombreTec) : 'SIN_TECNOLOGIA';
            if (!isset($tecnologias[$key])) {
                $tecnologias[$key] = [
                    'nombre'          => $key,
                    'resumen_mo'      => [],
                    'resumen_mat'     => [],
                    'detalle_items'   => [],
                    'expedientes_ids' => [],
                ];
            }
            return $key;
        };

        $matchExactoMO = [];

        // 4. PROCESAR MATERIALES (movimientomateriales donde TIPO != 'MO')
        if (!empty($expedientesIds)) {
            $cursorMat = DB::table('movimientomateriales')
                ->where('fkTienda', $tiendaId)
                ->whereIn('fkExpediente', $expedientesIds)
                ->where(function ($q) {
                    $q->whereNull('TIPO')
                      ->orWhere(DB::raw("UPPER(TRIM(TIPO))"), '!=', 'MO');
                })
                ->select('fkExpediente', 'SKU', 'cantidad', 'COSTO', 'fkTecnologiaarbol', 'serie')
                ->cursor();

            foreach ($cursorMat as $mat) {
                $sku = trim((string)$mat->SKU);
                $ord8 = $expIdToOrden8[$mat->fkExpediente] ?? '';
                $tecId = (int)$mat->fkTecnologiaarbol;

                $tecNombre = $raizArbolMaterial($tecId)
                    ?? $mapaSkuTreeCategoria[$sku]
                    ?? $mapaSkuArbolMaterial[$sku]
                    ?? 'SIN_TECNOLOGIA';

                $tecKey = $asegurarTecnologia($tecNombre);
                $desc   = $catalogoSku[$sku]['descripcion'] ?? "Material $sku";
                $cant   = (float)$mat->cantidad;
                $costo  = $catalogoSku[$sku]['cobro'] ?? (float)$mat->COSTO;
                $sub    = $cant * $costo;

                if (!isset($tecnologias[$tecKey]['resumen_mat'][$sku])) {
                    $tecnologias[$tecKey]['resumen_mat'][$sku] = [
                        'sku'         => $sku,
                        'descripcion' => $desc,
                        'cantidad'    => 0.0,
                        'costo'       => $costo,
                        'subtotal'    => 0.0,
                    ];
                }
                $tecnologias[$tecKey]['resumen_mat'][$sku]['cantidad'] += $cant;
                $tecnologias[$tecKey]['resumen_mat'][$sku]['subtotal'] += $sub;

                $tecnologias[$tecKey]['detalle_items'][] = [
                    'tipo'        => 'Material',
                    'orden'       => $ord8,
                    'sku'         => $sku,
                    'descripcion' => $desc,
                    'serie'       => $mat->serie,
                    'cantidad'    => $cant,
                    'costo'       => $costo,
                    'subtotal'    => $sub,
                ];

                $tecnologias[$tecKey]['expedientes_ids'][$mat->fkExpediente] = true;
            }
            // Indexar todos los movimientos del expediente para la coincidencia exacta (Prioridad 1)
            $cursorMatch = DB::table('movimientomateriales')
                ->where('fkTienda', $tiendaId)
                ->whereIn('fkExpediente', $expedientesIds)
                ->whereNotNull('fkTecnologiaarbol')
                ->select('fkExpediente', 'SKU', 'fkTecnologiaarbol')
                ->cursor();

            foreach ($cursorMatch as $m) {
                $ord8 = $expIdToOrden8[$m->fkExpediente] ?? '';
                $tecId = (int)$m->fkTecnologiaarbol;
                $raizNombre = $raizArbolMaterial($tecId);
                if ($ord8 !== '' && $raizNombre !== null) {
                    $matchExactoMO[$ord8 . '|' . trim((string)$m->SKU)] = $raizNombre;
                }
            }
        }

        // 5. PROCESAR MANO DE OBRA (pagotecnico) con las 3 prioridades y CATEGORIACOBRO
        $skusSinMatch = [];
        $pagosBuffer = [];

        $cursorPagos = DB::table('pagotecnico')
            ->where('fkTienda', $tiendaId)
            ->whereIn(DB::raw("SUBSTRING(REGEXP_REPLACE(Orden, '[^0-9]', ''), 1, 8)"), $ordenes8)
            ->select('Orden', 'SKU', 'Descripcion', 'Cantidad', 'COSTOPAGO')
            ->cursor();

        foreach ($cursorPagos as $p) {
            $ord8 = substr(preg_replace('/[^0-9]/', '', (string)$p->Orden), 0, 8);
            $sku = trim((string)$p->SKU);
            $llave = $ord8 . '|' . $sku;

            if (!isset($matchExactoMO[$llave])) {
                $skusSinMatch[$sku] = true;
            }

            $costoCobro = $catalogoSku[$sku]['cobro'] ?? (float)$p->COSTOPAGO;

            $pagosBuffer[] = [
                'ord8'        => $ord8,
                'sku'         => $sku,
                'descripcion' => (string)$p->Descripcion,
                'cantidad'    => (float)$p->Cantidad,
                'costo'       => $costoCobro,
            ];
        }

        // Prioridad 2: HistÃ³rico mÃ¡s reciente por SKU en movimientomateriales
        $historicoSkuTec = [];
        if (!empty($skusSinMatch)) {
            $cursorHist = DB::table('movimientomateriales')
                ->where('fkTienda', $tiendaId)
                ->whereIn('SKU', array_keys($skusSinMatch))
                ->whereNotNull('fkTecnologiaarbol')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->select('SKU', 'fkTecnologiaarbol')
                ->cursor();

            foreach ($cursorHist as $h) {
                $skuH = trim((string)$h->SKU);
                $tecIdH = (int)$h->fkTecnologiaarbol;
                if (!isset($historicoSkuTec[$skuH])) {
                    $raizHist = $raizArbolMaterial($tecIdH);
                    if ($raizHist !== null) {
                        $historicoSkuTec[$skuH] = $raizHist;
                    }
                }
            }
        }

        $orden8ToExpId = array_flip($expIdToOrden8);

        foreach ($pagosBuffer as $pago) {
            $llave = $pago['ord8'] . '|' . $pago['sku'];

            if (isset($matchExactoMO[$llave])) {
                $tecNombre = $matchExactoMO[$llave]; // Prioridad 1: Coincidencia exacta
            } elseif (isset($historicoSkuTec[$pago['sku']])) {
                $tecNombre = $historicoSkuTec[$pago['sku']]; // Prioridad 2: HistÃ³rico reciente por SKU
            } elseif (isset($mapaSkuTreeCategoria[$pago['sku']])) {
                $tecNombre = $mapaSkuTreeCategoria[$pago['sku']]; // Prioridad 3: Nodo raÃ­z en treematerialescategoria
            } elseif (isset($mapaSkuArbolMaterial[$pago['sku']])) {
                $tecNombre = $mapaSkuArbolMaterial[$pago['sku']]; // Respaldo: Nodo raÃ­z en arbolmaterial
            } else {
                $tecNombre = 'SIN_TECNOLOGIA';
            }

            $tecKey = $asegurarTecnologia($tecNombre);
            $sub = $pago['cantidad'] * $pago['costo'];

            if (!isset($tecnologias[$tecKey]['resumen_mo'][$pago['sku']])) {
                $tecnologias[$tecKey]['resumen_mo'][$pago['sku']] = [
                    'sku'         => $pago['sku'],
                    'descripcion' => $pago['descripcion'],
                    'cantidad'    => 0.0,
                    'costo'       => $pago['costo'],
                    'subtotal'    => 0.0,
                ];
            }
            $tecnologias[$tecKey]['resumen_mo'][$pago['sku']]['cantidad'] += $pago['cantidad'];
            $tecnologias[$tecKey]['resumen_mo'][$pago['sku']]['subtotal'] += $sub;

            $tecnologias[$tecKey]['detalle_items'][] = [
                'tipo'        => 'Mano de Obra',
                'orden'       => $pago['ord8'],
                'sku'         => $pago['sku'],
                'descripcion' => $pago['descripcion'],
                'serie'       => '-',
                'cantidad'    => $pago['cantidad'],
                'costo'       => $pago['costo'],
                'subtotal'    => $sub,
            ];

            if (isset($orden8ToExpId[$pago['ord8']])) {
                $expId = $orden8ToExpId[$pago['ord8']];
                $tecnologias[$tecKey]['expedientes_ids'][$expId] = true;
            }
        }

        unset($pagosBuffer, $matchExactoMO, $historicoSkuTec, $mapaSkuTreeCategoria, $mapaSkuArbolMaterial, $catalogoSku);
        gc_collect_cycles();

        return $tecnologias;
    }

    /**
     * Obtiene datos generales de los expedientes para armar el Excel dinÃ¡mico (Pivot).
     */
    public function obtenerMetadatosPivot(array $ordenes, int $tiendaId): array
    {
        $ordenes8 = array_values(array_unique(array_filter(array_map(function ($o) {
            $limpia = preg_replace('/[^0-9]/', '', (string)$o);
            return strlen($limpia) >= 8 ? substr($limpia, 0, 8) : trim((string)$o);
        }, $ordenes))));

        if (empty($ordenes8)) {
            return ['expedientes' => [], 'unidades' => [], 'periodo' => 'No especificado'];
        }

        $expedientes = [];
        $fechaMin = null;
        $fechaMax = null;

        $cursor = DB::table('expedientetecnico as ex')
            ->leftJoin('tecnico as t', 'ex.fkTecnico', '=', 't.id')
            ->where('ex.fkTienda', $tiendaId)
            ->whereNotIn('ex.ESTATUS', ['RE', 'B'])
            ->whereIn(DB::raw("SUBSTRING(REGEXP_REPLACE(ex.Orden, '[^0-9]', ''), 1, 8)"), $ordenes8)
            ->select([
                'ex.id',
                DB::raw("SUBSTRING(REGEXP_REPLACE(ex.Orden, '[^0-9]', ''), 1, 8) as ord8"),
                'ex.virtual', 'ex.Status', 'ex.Tipo_servicio', 'ex.Tipo_orden',
                'ex.NOMBRECLIENTE', 'ex.DIRECCION', 'ex.OBS', 'ex.SIGLASCENTRAL',
                'ex.AREA', 'ex.FECHAINSTALACION', 'ex.firma_cliente',
                't.nombre as tecnico_nombre'
            ])
            ->cursor();

        foreach ($cursor as $row) {
            if (!isset($expedientes[$row->ord8]) || (!empty($row->firma_cliente) && empty($expedientes[$row->ord8]['firma_cliente']))) {
                $expedientes[$row->ord8] = [
                    'id'                => $row->id,
                    'orden'             => $row->ord8,
                    'virtual'           => $row->virtual,
                    'status'            => $row->Status,
                    'tipo_servicio'     => $row->Tipo_servicio,
                    'tipo_orden'        => $row->Tipo_orden,
                    'cliente'           => $row->NOMBRECLIENTE,
                    'direccion'         => $row->DIRECCION,
                    'obs'               => $row->OBS,
                    'siglas_central'    => $row->SIGLASCENTRAL,
                    'area'              => $row->AREA,
                    'fecha_instalacion' => $row->FECHAINSTALACION,
                    'tecnico'           => $row->tecnico_nombre,
                    'firma_cliente'     => $row->firma_cliente,
                ];
            }

            if (!empty($row->FECHAINSTALACION)) {
                $ts = strtotime($row->FECHAINSTALACION);
                if ($ts) {
                    if ($fechaMin === null || $ts < $fechaMin) $fechaMin = $ts;
                    if ($fechaMax === null || $ts > $fechaMax) $fechaMax = $ts;
                }
            }
        }

        $unidades = DB::table('MaterialManoObra')
            ->where('fkTienda', $tiendaId)
            ->whereNotNull('unidadmedida')
            ->where('unidadmedida', '!=', '')
            ->pluck('unidadmedida', 'SKU')
            ->toArray();

        $periodo = ($fechaMin && $fechaMax)
            ? 'PERIODO DEL ' . date('d/m/Y', $fechaMin) . ' AL ' . date('d/m/Y', $fechaMax)
            : 'PERIODO NO ESPECIFICADO';

        return [
            'expedientes' => $expedientes,
            'unidades'    => $unidades,
            'periodo'     => $periodo,
        ];
    }
}
