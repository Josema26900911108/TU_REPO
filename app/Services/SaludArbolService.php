<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SaludArbolService
{
    public const NODOS_MAESTROS = [
        ['codigo' => 'CAJA_BANCOS',        'nombre' => '1. Efectivo y Bancos (Disponibilidades)',   'naturaleza' => 'DEUDORA',   'tipo_saldo' => 'ACUMULADO', 'orden' => 1],
        ['codigo' => 'CUENTAS_POR_COBRAR', 'nombre' => '2. Cuentas por Cobrar (Cartera)',         'naturaleza' => 'DEUDORA',   'tipo_saldo' => 'ACUMULADO', 'orden' => 2],
        ['codigo' => 'INVENTARIO_ACTIVO',  'nombre' => '3. Inventarios y Materia Prima',          'naturaleza' => 'DEUDORA',   'tipo_saldo' => 'ACUMULADO', 'orden' => 3],
        ['codigo' => 'CUENTAS_POR_PAGAR',  'nombre' => '4. Cuentas por Pagar y Obligaciones',     'naturaleza' => 'ACREEDORA', 'tipo_saldo' => 'ACUMULADO', 'orden' => 4],
        ['codigo' => 'CAPITAL_INICIAL',    'nombre' => '5. Capital e Inversión de Socios',        'naturaleza' => 'ACREEDORA', 'tipo_saldo' => 'ACUMULADO', 'orden' => 5],
        ['codigo' => 'INVERSION',          'nombre' => '6. Activos Fijos y Maquinaria (Capex)',   'naturaleza' => 'DEUDORA',   'tipo_saldo' => 'ACUMULADO', 'orden' => 6],
        ['codigo' => 'INGRESOS',           'nombre' => '7. Ingresos por Ventas y Servicios',      'naturaleza' => 'ACREEDORA', 'tipo_saldo' => 'PERIODO',   'orden' => 7],
        ['codigo' => 'COSTO_VARIABLE',     'nombre' => '8. Costo de Venta y Materia Prima',       'naturaleza' => 'DEUDORA',   'tipo_saldo' => 'PERIODO',   'orden' => 8],
        ['codigo' => 'GASTO_FIJO',         'nombre' => '9. Gastos Fijos Operativos',              'naturaleza' => 'DEUDORA',   'tipo_saldo' => 'PERIODO',   'orden' => 9],
        ['codigo' => 'MERMA_PERDIDAS',     'nombre' => '10. Merma, Vencimientos y Desperdicio',   'naturaleza' => 'DEUDORA',   'tipo_saldo' => 'PERIODO',   'orden' => 10],
        ['codigo' => 'MARKETING',          'nombre' => '11. Publicidad, Marketing y Captación',   'naturaleza' => 'DEUDORA',   'tipo_saldo' => 'PERIODO',   'orden' => 11],
    ];

    /**
     * Resuelve el ID de la Tienda Matriz (donde vive el Árbol) y los IDs de todas las sedes de la organización.
     */
    public function resolverContextoOrganizacion(int $fkTienda): array
    {
        $rel = DB::table('centros_organizacion')
            ->where(function ($q) use ($fkTienda) {
                $q->where('fkTiendaPrincipal', $fkTienda)
                  ->orWhere('fkTiendaDependiente', $fkTienda);
            })
            ->whereIn('status', ['A', '1'])
            ->first();

        $matrizId = $rel ? (int) $rel->fkTiendaPrincipal : $fkTienda;

        $dependientes = DB::table('centros_organizacion')
            ->where('fkTiendaPrincipal', $matrizId)
            ->whereIn('status', ['A', '1'])
            ->pluck('fkTiendaDependiente');

        $tiendasOrgIds = collect([$matrizId])
            ->merge($dependientes)
            ->unique()
            ->values()
            ->toArray();

        return [
            'matriz_id'   => $matrizId,
            'tiendas_ids' => $tiendasOrgIds,
            'es_grupo'    => count($tiendasOrgIds) > 1,
        ];
    }

    public function asegurarArbolTienda(int $fkTienda): void
    {
        $ctx      = $this->resolverContextoOrganizacion($fkTienda);
        $matrizId = $ctx['matriz_id'];

        $existen = DB::table('salud_arbol_nodos')
            ->where('fkTienda', $matrizId)
            ->where('es_sistema', true)
            ->exists();

        if ($existen) {
            return;
        }

        $now      = now();
        $nodosIds = [];

        foreach (self::NODOS_MAESTROS as $nm) {
            $nodosIds[$nm['codigo']] = DB::table('salud_arbol_nodos')->insertGetId([
                'fkTienda'   => $matrizId,
                'parent_id'  => null,
                'codigo'     => $nm['codigo'],
                'nombre'     => $nm['nombre'],
                'naturaleza' => $nm['naturaleza'],
                'tipo_saldo' => $nm['tipo_saldo'],
                'es_sistema' => true,
                'orden'      => $nm['orden'],
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $cuentasUsadas = DB::table('DetalleFolio as df')
            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
            ->whereIn('f.fkTienda', $ctx['tiendas_ids'])
            ->distinct()
            ->pluck('df.fkCuenetaContable');

        $cuentas = DB::table('cuentas_contables')
            ->when(
                Schema::hasColumn('cuentas_contables', 'fkTienda'),
                fn($q) => $q->whereIn('fkTienda', $ctx['tiendas_ids']),
                fn($q) => $q->whereIn('id', $cuentasUsadas)
            )
            ->select('id', 'nombre')
            ->get();

        foreach ($cuentas as $cta) {
            $nom = mb_strtolower($cta->nombre);
            $codigoDestino = null;

            if (str_contains($nom, 'caja') || str_contains($nom, 'banco') || str_contains($nom, 'banrural') || str_starts_with($nom, '01.01') || str_starts_with($nom, '01.03')) {
                $codigoDestino = 'CAJA_BANCOS';
            } elseif (str_contains($nom, 'cliente') || str_contains($nom, 'por cobrar') || str_starts_with($nom, '01.02')) {
                $codigoDestino = 'CUENTAS_POR_COBRAR';
            } elseif (str_contains($nom, 'inventario') || str_contains($nom, 'mercader') || str_contains($nom, 'materia prima') || str_starts_with($nom, '01.04')) {
                $codigoDestino = 'INVENTARIO_ACTIVO';
            } elseif (str_contains($nom, 'proveedor') || str_contains($nom, 'por pagar') || str_starts_with($nom, '02.01')) {
                $codigoDestino = 'CUENTAS_POR_PAGAR';
            } elseif (str_contains($nom, 'capital') || str_starts_with($nom, '03.01')) {
                $codigoDestino = 'CAPITAL_INICIAL';
            } elseif (str_contains($nom, 'mobiliario') || str_contains($nom, 'maquinaria') || str_contains($nom, 'equipo') || str_starts_with($nom, '01.05')) {
                $codigoDestino = 'INVERSION';
            } elseif (str_contains($nom, 'venta') || str_contains($nom, 'ingreso') || str_starts_with($nom, '04.')) {
                $codigoDestino = 'INGRESOS';
            } elseif (str_contains($nom, 'costo') || str_starts_with($nom, '05.01')) {
                $codigoDestino = 'COSTO_VARIABLE';
            } elseif (str_contains($nom, 'merma') || str_contains($nom, 'vencid') || str_contains($nom, 'desperdicio') || str_contains($nom, 'faltante')) {
                $codigoDestino = 'MERMA_PERDIDAS';
            } elseif (str_contains($nom, 'publicidad') || str_contains($nom, 'marketing') || str_contains($nom, 'mercadeo')) {
                $codigoDestino = 'MARKETING';
            } elseif (str_starts_with($nom, '05.') || str_contains($nom, 'alquiler') || str_contains($nom, 'sueldo') || str_contains($nom, 'energia') || str_contains($nom, 'gasto')) {
                $codigoDestino = 'GASTO_FIJO';
            }

            if ($codigoDestino && isset($nodosIds[$codigoDestino])) {
                DB::table('salud_arbol_cuentas')->insertOrIgnore([
                    'fkTienda'         => $matrizId,
                    'fkNodoSalud'      => $nodosIds[$codigoDestino],
                    'fkCuentaContable' => $cta->id,
                    'signo'            => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        }
    }

    /**
     * Calcula el saldo contable de la tienda solicitada ($fkTienda), leyendo la estructura del Árbol de su Organización ($matrizId).
     */
    public function obtenerSaldoNodo(int $fkTienda, string $codigoNodo, ?int $anio = null, ?int $mes = null): float
    {
        $ctx      = $this->resolverContextoOrganizacion($fkTienda);
        $matrizId = $ctx['matriz_id'];

        $this->asegurarArbolTienda($matrizId);

        $nodoRaiz = DB::table('salud_arbol_nodos')
            ->where('fkTienda', $matrizId)
            ->where('codigo', $codigoNodo)
            ->whereNull('parent_id')
            ->first();

        if (!$nodoRaiz) {
            return 0.0;
        }

        $nodosIds = $this->obtenerIdsRama($matrizId, (int) $nodoRaiz->id);

        $asignaciones = DB::table('salud_arbol_cuentas')
            ->where('fkTienda', $matrizId)
            ->whereIn('fkNodoSalud', $nodosIds)
            ->get();

        if ($asignaciones->isEmpty()) {
            return 0.0;
        }

        $query = DB::table('DetalleFolio as df')
            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
            ->where('f.fkTienda', $fkTienda)
            ->where('f.EstatusContable', 'C')
            ->whereIn('df.fkCuenetaContable', $asignaciones->pluck('fkCuentaContable'));

        if ($nodoRaiz->tipo_saldo === 'PERIODO' && $anio && $mes) {
            $query->whereYear('f.FechaContabilizacion', $anio)
                  ->whereMonth('f.FechaContabilizacion', $mes);
        } elseif ($nodoRaiz->tipo_saldo === 'ACUMULADO' && $anio && $mes) {
            $fechaCorte = \Carbon\Carbon::create($anio, $mes, 1)->endOfMonth()->toDateString();
            $query->whereDate('f.FechaContabilizacion', '<=', $fechaCorte);
        }

        $movsPorCuenta = $query
            ->selectRaw("df.fkCuenetaContable as cta,
                SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE 0 END) as debe,
                SUM(CASE WHEN df.Naturaleza = 'H' THEN df.Monto ELSE 0 END) as haber")
            ->groupBy('df.fkCuenetaContable')
            ->get()
            ->keyBy('cta');

        $total = 0.0;
        foreach ($asignaciones as $asig) {
            $m = $movsPorCuenta->get($asig->fkCuentaContable);
            if (!$m) {
                continue;
            }
            $saldoCuenta = ($nodoRaiz->naturaleza === 'DEUDORA')
                ? ((float) $m->debe - (float) $m->haber)
                : ((float) $m->haber - (float) $m->debe);

            $total += ($saldoCuenta * (int) $asig->signo);
        }

        return round($total, 2);
    }

    /**
     * Cuentas con movimiento en la organización que aún no están clasificadas en el Árbol de la Matriz.
     */
    public function obtenerCuentasHuerfanas(int $fkTienda, int $anio, int $mes)
    {
        $ctx      = $this->resolverContextoOrganizacion($fkTienda);
        $matrizId = $ctx['matriz_id'];

        $this->asegurarArbolTienda($matrizId);

        $clasificadas = DB::table('salud_arbol_cuentas')
            ->where('fkTienda', $matrizId)
            ->pluck('fkCuentaContable');

        return DB::table('DetalleFolio as df')
            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
            ->join('cuentas_contables as cc', 'cc.id', '=', 'df.fkCuenetaContable')
            ->whereIn('f.fkTienda', $ctx['tiendas_ids'])
            ->when(Schema::hasColumn('cuentas_contables', 'fkTienda'), fn($q) => $q->whereIn('cc.fkTienda', $ctx['tiendas_ids']))
            ->where('f.EstatusContable', 'C')
            ->whereYear('f.FechaContabilizacion', $anio)
            ->whereMonth('f.FechaContabilizacion', $mes)
            ->whereNotIn('df.fkCuenetaContable', $clasificadas)
            ->select('cc.id', 'cc.nombre', DB::raw('COUNT(*) as movimientos'), DB::raw('SUM(df.Monto) as volumen'))
            ->groupBy('cc.id', 'cc.nombre')
            ->orderByDesc('volumen')
            ->get();
    }


    private function obtenerIdsRama(int $matrizId, int $nodoId): array
    {
        $todos = DB::table('salud_arbol_nodos')
            ->where('fkTienda', $matrizId)
            ->select('id', 'parent_id')
            ->get();

        $ids = [$nodoId];
        $pendientes = [$nodoId];

        while (!empty($pendientes)) {
            $actual = array_shift($pendientes);
            foreach ($todos as $n) {
                if ((int) $n->parent_id === $actual && !in_array((int) $n->id, $ids, true)) {
                    $ids[] = (int) $n->id;
                    $pendientes[] = (int) $n->id;
                }
            }
        }

        return $ids;
    }
}
