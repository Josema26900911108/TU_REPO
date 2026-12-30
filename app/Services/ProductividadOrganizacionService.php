<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductividadOrganizacionService
{
    public function analizarOrganizacion(int $fkTienda, int $anio, int $mes, ?int $filtroCentroId = null): array
    {
        $arbolService = new SaludArbolService();
        $ctx          = $arbolService->resolverContextoOrganizacion($fkTienda);
        $matrizId     = $ctx['matriz_id'];
        $tiendasIds   = $ctx['tiendas_ids'];

        $arbolService->asegurarArbolTienda($matrizId);

        // 1. Obtener todos los centros activos asociados a la organización (centros_organizacion + centro)
        $centrosQuery = DB::table('centros_organizacion as co')
            ->join('centro as c', 'c.id', '=', 'co.fkCentro')
            ->leftJoin('tienda as t', 't.idTienda', '=', 'co.fkTiendaDependiente')
            ->where('co.fkTiendaPrincipal', $matrizId)
            ->whereIn('co.status', ['A', '1'])
            ->select(
                'c.id as centro_id',
                'c.codigo',
                'c.nombre as centro_nombre',
                'co.fkTiendaDependiente as tienda_id',
                't.Nombre as tienda_nombre'
            )
            ->distinct()
            ->orderBy('c.codigo')
            ->orderBy('c.nombre');

        if ($filtroCentroId) {
            $centrosQuery->where('c.id', $filtroCentroId);
        }

        $centrosLista = $centrosQuery->get();

        // Mapear cuentas clasificadas en el Árbol de la Matriz
        $nodosMap = DB::table('salud_arbol_nodos')
            ->where('fkTienda', $matrizId)
            ->pluck('codigo', 'id');

        $cuentasArbol = DB::table('salud_arbol_cuentas')
            ->where('fkTienda', $matrizId)
            ->get()
            ->mapWithKeys(function ($item) use ($nodosMap) {
                return [$item->fkCuentaContable => [
                    'codigo' => $nodosMap[$item->fkNodoSalud] ?? 'OTRO',
                    'signo'  => (int) $item->signo,
                ]];
            });

        $tieneFkCentroFolio   = Schema::hasColumn('Folio', 'fkCentro');
        $tieneFkCentroDetalle = Schema::hasColumn('DetalleFolio', 'fkCentro');
        $tieneFkCentroVentas  = Schema::hasColumn('ventas', 'fkCentro');

        $resultadosCentros = collect();

        foreach ($centrosLista as $c) {
            $cId = (int) $c->centro_id;
            $tId = (int) ($c->tienda_id ?: $matrizId);

            // Clasificación automática del tipo de centro (Técnico, Bodega o Tienda)
            $codUpper = mb_strtoupper((string) $c->codigo);
            $nomLower = mb_strtolower((string) $c->centro_nombre);

            if (str_contains($nomLower, 'bodega') || str_contains($nomLower, 'almacen')) {
                $tipoCentro = 'Bodega';
            } elseif (str_starts_with($codUpper, 'D') && preg_match('/\d{4,}/', $codUpper)) {
                $tipoCentro = 'Técnico';
            } else {
                $tipoCentro = 'Tienda / Unidad';
            }

            // Movimientos contables del centro en el periodo
            $ingresos = 0.0;
            $costo    = 0.0;
            $gasto    = 0.0;
            $merma    = 0.0;
            $partidas = 0;

            if ($tieneFkCentroFolio || $tieneFkCentroDetalle) {
                $qMovs = DB::table('DetalleFolio as df')
                    ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
                    ->whereIn('f.fkTienda', $tiendasIds)
                    ->where('f.EstatusContable', 'C')
                    ->whereYear('f.FechaContabilizacion', $anio)
                    ->whereMonth('f.FechaContabilizacion', $mes);

                if ($tieneFkCentroDetalle) {
                    $qMovs->where('df.fkCentro', $cId);
                } else {
                    $qMovs->where('f.fkCentro', $cId);
                }

                $movs = $qMovs->select('df.fkCuenetaContable', 'df.Naturaleza', 'df.Monto', 'f.idFolio')->get();
                $partidas = $movs->pluck('idFolio')->unique()->count();

                foreach ($movs as $m) {
                    $clasif = $cuentasArbol->get($m->fkCuenetaContable);
                    if (!$clasif) {
                        continue;
                    }
                    $valDeudor   = ($m->Naturaleza === 'D' ? (float) $m->Monto : -(float) $m->Monto) * $clasif['signo'];
                    $valAcreedor = ($m->Naturaleza === 'H' ? (float) $m->Monto : -(float) $m->Monto) * $clasif['signo'];

                    match ($clasif['codigo']) {
                        'INGRESOS'       => $ingresos += $valAcreedor,
                        'COSTO_VARIABLE' => $costo    += $valDeudor,
                        'GASTO_FIJO'     => $gasto    += $valDeudor,
                        'MERMA_PERDIDAS' => $merma    += $valDeudor,
                        default          => null,
                    };
                }
            }

            // Complementar con Ventas POS si ventas tiene fkCentro
            $ticketsPos = 0;
            $ventasPos  = 0.0;
            if ($tieneFkCentroVentas) {
                $stPos = DB::table('ventas')
                    ->whereIn('fkTienda', $tiendasIds)
                    ->where('fkCentro', $cId)
                    ->where('estado', 1)
                    ->whereYear('fecha_hora', $anio)
                    ->whereMonth('fecha_hora', $mes)
                    ->selectRaw('COUNT(*) as tickets, COALESCE(SUM(total), 0) as total')
                    ->first();
                $ticketsPos = (int) ($stPos->tickets ?? 0);
                $ventasPos  = (float) ($stPos->total ?? 0);
            }

            $ingresoTotal = round(max($ingresos, $ventasPos), 2);
            $egresoTotal  = round($costo + $gasto + $merma, 2);
            $margenNeto   = round($ingresoTotal - $egresoTotal, 2);
            $eficienciaPct = $ingresoTotal > 0 ? round(($margenNeto / $ingresoTotal) * 100, 1) : 0.0;

            $resultadosCentros->push((object) [
                'centro_id'      => $cId,
                'codigo'         => $c->codigo,
                'nombre'         => $c->centro_nombre,
                'tipo'           => $tipoCentro,
                'tienda_nombre'  => $c->tienda_nombre ?? 'Matriz',
                'operaciones'    => max($partidas, $ticketsPos),
                'ingresos'       => $ingresoTotal,
                'costo_directo'  => round($costo, 2),
                'gasto_fijo'     => round($gasto, 2),
                'merma'          => round($merma, 2),
                'margen_neto'    => $margenNeto,
                'eficiencia_pct' => $eficienciaPct,
                'z_score'        => 0.0,
            ]);
        }

        // Cálculo estadístico de Z-Score por margen neto entre los centros activos
        $count = $resultadosCentros->count();
        if ($count > 1) {
            $media = $resultadosCentros->avg('margen_neto');
            $var   = $resultadosCentros->sum(fn($r) => pow($r->margen_neto - $media, 2)) / $count;
            $std   = sqrt($var);

            if ($std > 0) {
                $resultadosCentros = $resultadosCentros->map(function ($r) use ($media, $std) {
                    $r->z_score = round(($r->margen_neto - $media) / $std, 2);
                    return $r;
                });
            }
        }

        // Lista completa para el filtro desplegable
        $todosCentros = DB::table('centros_organizacion as co')
            ->join('centro as c', 'c.id', '=', 'co.fkCentro')
            ->where('co.fkTiendaPrincipal', $matrizId)
            ->whereIn('co.status', ['A', '1'])
            ->select('c.id', 'c.codigo', 'c.nombre')
            ->distinct()
            ->orderBy('c.nombre')
            ->get();

        return [
            'centros'       => $resultadosCentros->sortByDesc('margen_neto')->values(),
            'todosCentros'  => $todosCentros,
            'totales'       => [
                'ingresos' => round($resultadosCentros->sum('ingresos'), 2),
                'costos'   => round($resultadosCentros->sum('costo_directo') + $resultadosCentros->sum('gasto_fijo'), 2),
                'merma'    => round($resultadosCentros->sum('merma'), 2),
                'margen'   => round($resultadosCentros->sum('margen_neto'), 2),
            ],
        ];
    }
}
