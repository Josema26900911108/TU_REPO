<?php

namespace App\Http\Controllers;

use App\Models\PresupuestoAsignacion;
use App\Models\PresupuestoMovimiento;
use App\Models\PresupuestoNodo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PresupuestoController extends Controller
{
public function __construct()
{
    $this->middleware('permission:ver-presupuesto', ['only' => ['index']]);
    $this->middleware('permission:crear-presupuesto', ['only' => ['storeNodo']]);
    $this->middleware('permission:editar-presupuesto', ['only' => ['updateNodo', 'asociarCuentas']]);
    $this->middleware('permission:mover-nodo-presupuesto', ['only' => ['moverNodo']]);
    $this->middleware('permission:asignar-presupuesto', ['only' => ['guardarAsignacion']]);
    $this->middleware('permission:clonar-rama-presupuesto', ['only' => ['clonarRama']]);
    $this->middleware('permission:clonar-presupuesto', ['only' => ['clonarPeriodo']]);
    $this->middleware('permission:trasladar-presupuesto', ['only' => ['trasladarPresupuesto']]);
    $this->middleware('permission:exportar-presupuesto', ['only' => ['exportarEstructura']]);
    $this->middleware('permission:importar-presupuesto', ['only' => ['importarEstructura']]);
}

    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $fkTienda = (int) session('user_fkTienda');
        $anio     = (int) $request->input('anio', date('Y'));
        $mes      = (int) $request->input('mes', date('n')); // 0 = Todo el año (Acumulado anual)

        // 1. Obtener todos los nodos del año y tienda ordenados jerárquicamente (Nested Set)
        $nodos = PresupuestoNodo::where('fkTienda', $fkTienda)
            ->where('anio_presupuesto', $anio)
            ->orderBy('lft')
            ->orderBy('codigo')
            ->get();

        // 2. Obtener asociaciones con cuentas_contables
        $puenteCuentas = DB::table('presupuesto_nodo_cuentas as pnc')
            ->join('cuentas_contables as cc', function ($join) use ($fkTienda) {
                $join->on('cc.id', '=', 'pnc.fkCuentaContable')
                     ->where('cc.fkTienda', '=', $fkTienda);
            })
            ->where('pnc.fkTienda', $fkTienda)
            ->select('pnc.fkNodoPresupuesto', 'cc.id as cuenta_id', 'cc.nombre as cuenta_nombre')
            ->get()
            ->groupBy('fkNodoPresupuesto');


        // 3. Obtener techos presupuestados (mensual o acumulado anual si mes == 0)
        $queryAsig = PresupuestoAsignacion::where('fkTienda', $fkTienda)
            ->where('anio', $anio);

        if ($mes > 0) {
            $queryAsig->where('mes', $mes);
        }

        $asignaciones = $queryAsig->select(
                'fkNodoPresupuesto',
                DB::raw('SUM(monto_aprobado) as aprobado'),
                DB::raw('SUM(monto_modificado) as modificado'),
                DB::raw('SUM(monto_comprometido) as comprometido')
            )
            ->groupBy('fkNodoPresupuesto')
            ->get()
            ->keyBy('fkNodoPresupuesto');

        // 4. Obtener Ejecución Real (Devengado) desde Folio y DetalleFolio contabilizados
        $queryEjecucion = DB::table('DetalleFolio as df')
            ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
            ->where('f.fkTienda', $fkTienda)
            ->whereIn('f.EstatusContable', ['C', 'A'])
            ->whereYear('f.FechaContabilizacion', $anio);

        if ($mes > 0) {
            $queryEjecucion->whereMonth('f.FechaContabilizacion', $mes);
        }



        $ejecucionPorCuenta = $queryEjecucion->select(
                'df.fkCuenetaContable as cuenta_id',
                DB::raw("SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE 0 END) as total_debe"),
                DB::raw("SUM(CASE WHEN df.Naturaleza = 'H' THEN df.Monto ELSE 0 END) as total_haber")
            )
            ->groupBy('df.fkCuenetaContable')
            ->get()
            ->keyBy('cuenta_id');

        // 5. Calcular montos directos en nodos hoja
        $datosNodos = [];
        foreach ($nodos as $nodo) {
            $asig      = $asignaciones->get($nodo->id);
            $aprobado  = floatval($asig->aprobado ?? 0);
            $modif     = floatval($asig->modificado ?? 0);
            $vigente   = round($aprobado + $modif, 2);
            $comprom   = floatval($asig->comprometido ?? 0);

            $cuentasAsoc = $puenteCuentas->get($nodo->id, collect());
            $devengado   = 0;

            foreach ($cuentasAsoc as $cta) {
                $mov = $ejecucionPorCuenta->get($cta->cuenta_id);
                if (!$mov) {
                    continue;
                }
                // Ingresos suman por Haber (H - D); Costos/Gastos/Inversión suman por Debe (D - H)
                if ($nodo->naturaleza_financiera === 'INGRESO') {
                    $devengado += (floatval($mov->total_haber) - floatval($mov->total_debe));
                } else {
                    $devengado += (floatval($mov->total_debe) - floatval($mov->total_haber));
                }
            }

            $datosNodos[$nodo->id] = [
                'nodo'         => $nodo,
                'cuentas'      => $cuentasAsoc,
                'es_padre'     => ($nodo->rgt - $nodo->lft) > 1,
                'aprobado'     => $aprobado,
                'modificado'   => $modif,
                'vigente'      => $vigente,
                'comprometido' => $comprom,
                'devengado'    => round($devengado, 2),
                'disponible'   => round($vigente - $comprom - $devengado, 2),
            ];
        }

        // 6. Roll-up (Consolidación hacia arriba: cada nodo padre suma todos sus descendientes)
        foreach ($nodos as $padre) {
            if (($padre->rgt - $padre->lft) <= 1) {
                continue;
            }
            $sumAprobado = 0;
            $sumModif    = 0;
            $sumVigente  = 0;
            $sumComprom  = 0;
            $sumDeveng   = 0;

            foreach ($nodos as $hijo) {
                if ($hijo->lft > $padre->lft && $hijo->rgt < $padre->rgt && ($hijo->rgt - $hijo->lft) === 1) {
                    $sumAprobado += $datosNodos[$hijo->id]['aprobado'];
                    $sumModif    += $datosNodos[$hijo->id]['modificado'];
                    $sumVigente  += $datosNodos[$hijo->id]['vigente'];
                    $sumComprom  += $datosNodos[$hijo->id]['comprometido'];
                    $sumDeveng   += $datosNodos[$hijo->id]['devengado'];
                }
            }

            $datosNodos[$padre->id]['aprobado']     = round($sumAprobado, 2);
            $datosNodos[$padre->id]['modificado']   = round($sumModif, 2);
            $datosNodos[$padre->id]['vigente']      = round($sumVigente, 2);
            $datosNodos[$padre->id]['comprometido'] = round($sumComprom, 2);
            $datosNodos[$padre->id]['devengado']    = round($sumDeveng, 2);
            $datosNodos[$padre->id]['disponible']   = round($sumVigente - $sumComprom - $sumDeveng, 2);
        }

        // 7. Cálculo Financiero Ejecutivo: Punto de Equilibrio, Margen de Contribución, EBITDA y Margen de Seguridad
        $resumenFinanciero = $this->calcularIndicadoresFinancieros($datosNodos);

        // Cuentas contables de la tienda para el selector de asociación en nodos
        $cuentasContables = DB::table('cuentas_contables')
            ->where('fkTienda', $fkTienda)
            ->orderBy('id')
            ->get();

        // Historial reciente de movimientos/traslados presupuestarios
        $historialMovimientos = DB::table('presupuesto_movimientos as pm')
            ->leftJoin('presupuesto_nodos as no', 'no.id', '=', 'pm.fkNodoOrigen')
            ->join('presupuesto_nodos as nd', 'nd.id', '=', 'pm.fkNodoDestino')
            ->leftJoin('users as u', 'u.id', '=', 'pm.fkUsuario')
            ->where('pm.fkTienda', $fkTienda)
            ->where('pm.anio', $anio)
            ->select(
                'pm.*',
                'no.nombre as nodo_origen_nombre',
                'nd.nombre as nodo_destino_nombre',
                'u.name as usuario_nombre'
            )
            ->orderBy('pm.id', 'desc')
            ->limit(25)
            ->get();

        return view('presupuesto.index', compact(
            'anio',
            'mes',
            'datosNodos',
            'resumenFinanciero',
            'cuentasContables',
            'historialMovimientos'
        ));
    }

    /**
     * Motor de Cálculo de Punto de Equilibrio y KPIs Directivos
     */
    private function calcularIndicadoresFinancieros(array $datosNodos): array
    {
        $ingresosPres = 0; $ingresosReal = 0;
        $cvPres       = 0; $cvReal       = 0;
        $gfPres       = 0; $gfReal       = 0;
        $invPres      = 0; $invReal      = 0;

        // Solo sumamos nodos hoja para no duplicar totales de padres
        foreach ($datosNodos as $item) {
            if ($item['es_padre']) {
                continue;
            }
            $nat = $item['nodo']->naturaleza_financiera;
            if ($nat === 'INGRESO') {
                $ingresosPres += $item['vigente'];
                $ingresosReal += $item['devengado'];
            } elseif ($nat === 'COSTO_VARIABLE') {
                $cvPres += $item['vigente'];
                $cvReal += $item['devengado'];
            } elseif ($nat === 'GASTO_FIJO') {
                $gfPres += $item['vigente'];
                $gfReal += $item['devengado'];
            } elseif ($nat === 'INVERSION') {
                $invPres += $item['vigente'];
                $invReal += $item['devengado'];
            }
        }

        // 1. Margen de Contribución (Real y Presupuestado)
        $mcReal = $ingresosReal - $cvReal;
        $mcPres = $ingresosPres - $cvPres;

        $porcMcReal = $ingresosReal > 0 ? ($mcReal / $ingresosReal) : ($ingresosPres > 0 ? ($mcPres / $ingresosPres) : 0);
        $porcMcPres = $ingresosPres > 0 ? ($mcPres / $ingresosPres) : 0;

        // 2. Punto de Equilibrio en Quetzales (PE = Gastos Fijos / % Margen Contribución)
        $peReal = $porcMcReal > 0 ? ($gfReal / $porcMcReal) : 0;
        $pePres = $porcMcPres > 0 ? ($gfPres / $porcMcPres) : 0;

        // 3. EBITDA Operativo (Ingresos - Costos Variables - Gastos Fijos)
        $ebitdaReal = $ingresosReal - $cvReal - $gfReal;
        $ebitdaPres = $ingresosPres - $cvPres - $gfPres;

        // 4. Margen de Seguridad (%) = (Ventas Reales - Punto Equilibrio) / Ventas Reales
        $margenSeguridad = $ingresosReal > 0 ? (($ingresosReal - $peReal) / $ingresosReal) * 100 : 0;

        return [
            'ingresos_pres'    => round($ingresosPres, 2),
            'ingresos_real'    => round($ingresosReal, 2),
            'cv_pres'          => round($cvPres, 2),
            'cv_real'          => round($cvReal, 2),
            'gf_pres'          => round($gfPres, 2),
            'gf_real'          => round($gfReal, 2),
            'inv_pres'         => round($invPres, 2),
            'inv_real'         => round($invReal, 2),
            'mc_real'          => round($mcReal, 2),
            'porc_mc_real'     => round($porcMcReal * 100, 2),
            'porc_mc_pres'     => round($porcMcPres * 100, 2),
            'punto_equilibrio_real' => round($peReal, 2),
            'punto_equilibrio_pres' => round($pePres, 2),
            'ebitda_real'      => round($ebitdaReal, 2),
            'ebitda_pres'      => round($ebitdaPres, 2),
            'margen_seguridad' => round($margenSeguridad, 2),
        ];
    }

    /**
     * 2. Crear Nodo Raíz o Sub-Nodo Hijo en el Árbol Presupuestario
     */
    public function storeNodo(Request $request)
    {
        $request->validate([
            'anio_presupuesto'      => 'required|integer|min:2020|max:2100',
            'codigo'                => 'nullable|string|max:50',
            'nombre'                => 'required|string|max:255',
            'naturaleza_financiera' => 'required|in:INGRESO,COSTO_VARIABLE,GASTO_FIJO,INVERSION',
            'padre_id'              => 'nullable|integer',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda = (int) session('user_fkTienda');
            $anio     = (int) $request->input('anio_presupuesto');
            $padreId  = $request->input('padre_id') ? (int) $request->input('padre_id') : null;

            // Si tiene padre, heredamos su naturaleza financiera para mantener consistencia en el árbol
            $naturaleza = $request->input('naturaleza_financiera');
            if ($padreId) {
                $padre = PresupuestoNodo::where('id', $padreId)->where('fkTienda', $fkTienda)->first();
                if (!$padre) {
                    throw new \Exception("El nodo padre seleccionado no pertenece a esta tienda.");
                }
                $naturaleza = $padre->naturaleza_financiera;
            }

            PresupuestoNodo::create([
                'anio_presupuesto'      => $anio,
                'codigo'                => trim((string) $request->input('codigo')),
                'nombre'                => trim((string) $request->input('nombre')),
                'naturaleza_financiera' => $naturaleza,
                'padre_id'              => $padreId,
                'estado'                => 1,
                'fkTienda'              => $fkTienda,
            ]);

            PresupuestoNodo::reconstruirArbol($fkTienda, $anio);

            DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Nodo presupuestario creado correctamente.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 3. Asociar / Sincronizar Cuentas Contables a un Nodo Hoja
     */
    public function asociarCuentas(Request $request, $id)
    {
        $request->validate([
            'cuentas'   => 'nullable|array',
            'cuentas.*' => 'integer',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda = (int) session('user_fkTienda');
            $nodo     = PresupuestoNodo::where('id', $id)->where('fkTienda', $fkTienda)->firstOrFail();

            if (($nodo->rgt - $nodo->lft) > 1) {
                throw new \Exception("Este nodo tiene sub-nodos hijos. Asocia las cuentas contables únicamente en los nodos finales (hojas).");
            }

            // Filtrar estrictamente solo los IDs de cuentas_contables que pertenecen a esta tienda
            $cuentasIds = DB::table('cuentas_contables')
                ->where('fkTienda', $fkTienda)
                ->whereIn('id', $request->input('cuentas', []))
                ->pluck('id')
                ->toArray();

            DB::table('presupuesto_nodo_cuentas')
                ->where('fkNodoPresupuesto', $nodo->id)
                ->where('fkTienda', $fkTienda)
                ->delete();

            $ahora = now();
            foreach ($cuentasIds as $ctaId) {
                DB::table('presupuesto_nodo_cuentas')->insert([
                    'fkNodoPresupuesto' => $nodo->id,
                    'fkCuentaContable'  => (int) $ctaId,
                    'fkTienda'          => $fkTienda,
                    'created_at'        => $ahora,
                    'updated_at'        => $ahora,
                ]);
            }

            DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Cuentas contables vinculadas correctamente al nodo.']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }


    /**
     * 4. Asignar Presupuesto Mensual o Distribuir Monto Anual (12 meses) en un Nodo Hoja
     */
    public function guardarAsignacion(Request $request)
    {
        $request->validate([
            'fkNodoPresupuesto' => 'required|integer',
            'anio'              => 'required|integer',
            'mes'               => 'required|integer|min:0|max:12', // 0 = Distribuir en los 12 meses
            'monto'             => 'required|numeric|min:0',
            'justificacion'     => 'nullable|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda  = (int) session('user_fkTienda');
            $fkUsuario = Auth::id();
            $nodoId    = (int) $request->input('fkNodoPresupuesto');
            $anio      = (int) $request->input('anio');
            $mes       = (int) $request->input('mes');
            $monto     = round(floatval($request->input('monto')), 2);

            $nodo = PresupuestoNodo::where('id', $nodoId)->where('fkTienda', $fkTienda)->firstOrFail();

            if (($nodo->rgt - $nodo->lft) > 1) {
                throw new \Exception("No se asigna presupuesto directo a nodos agrupadores; asígnalo a sus sub-nodos hijos.");
            }

            $mesesAplicar = ($mes === 0) ? range(1, 12) : [$mes];
            $montoPorMes  = ($mes === 0) ? round($monto / 12, 2) : $monto;

            foreach ($mesesAplicar as $m) {
                $asig = PresupuestoAsignacion::firstOrNew([
                    'fkNodoPresupuesto' => $nodo->id,
                    'anio'              => $anio,
                    'mes'               => $m,
                ]);

                $anterior = floatval($asig->monto_aprobado ?? 0);
                $asig->fill([
                    'monto_aprobado' => $montoPorMes,
                    'estatus'        => 'A',
                    'fkTienda'       => $fkTienda,
                    'fkUsuario'      => $fkUsuario,
                ]);
                $asig->save();

                $diferencia = round($montoPorMes - $anterior, 2);
                if (abs($diferencia) >= 0.01) {
                    PresupuestoMovimiento::create([
                        'fkTienda'        => $fkTienda,
                        'anio'            => $anio,
                        'mes'             => $m,
                        'tipo_movimiento' => $anterior == 0 ? 'ASIGNACION_INICIAL' : ($diferencia > 0 ? 'AMPLIACION' : 'REDUCCION'),
                        'fkNodoOrigen'    => null,
                        'fkNodoDestino'   => $nodo->id,
                        'monto'           => abs($diferencia),
                        'referencia'      => "Techo actualizado de Q {$anterior} a Q {$montoPorMes}",
                        'justificacion'   => $request->input('justificacion'),
                        'fkUsuario'       => $fkUsuario,
                    ]);
                }
            }

            DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Techo presupuestario guardado y auditado correctamente.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 5. Traslado Presupuestario Auditable entre Partidas del mismo Mes/Año
     */
    public function trasladarPresupuesto(Request $request)
    {
        $request->validate([
            'anio'          => 'required|integer',
            'mes'           => 'required|integer|min:1|max:12',
            'fkNodoOrigen'  => 'required|integer|different:fkNodoDestino',
            'fkNodoDestino' => 'required|integer',
            'monto'         => 'required|numeric|min:0.01',
            'justificacion' => 'required|string|max:500',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda  = (int) session('user_fkTienda');
            $fkUsuario = Auth::id();
            $anio      = (int) $request->input('anio');
            $mes       = (int) $request->input('mes');
            $origenId  = (int) $request->input('fkNodoOrigen');
            $destinoId = (int) $request->input('fkNodoDestino');
            $monto     = round(floatval($request->input('monto')), 2);

            $asigOrigen = PresupuestoAsignacion::where('fkNodoPresupuesto', $origenId)
                ->where('fkTienda', $fkTienda)
                ->where('anio', $anio)
                ->where('mes', $mes)
                ->lockForUpdate()
                ->first();

            $vigenteOrigen = $asigOrigen ? ($asigOrigen->monto_aprobado + $asigOrigen->monto_modificado - $asigOrigen->monto_comprometido) : 0;

            if ($vigenteOrigen < $monto) {
                throw new \Exception("Saldo insuficiente en la partida origen (Disponible: Q " . number_format($vigenteOrigen, 2) . ").");
            }

            // Descontar de origen
            $asigOrigen->decrement('monto_modificado', $monto);

            // Sumar a destino
            $asigDestino = PresupuestoAsignacion::firstOrCreate(
                ['fkNodoPresupuesto' => $destinoId, 'anio' => $anio, 'mes' => $mes],
                ['monto_aprobado' => 0, 'monto_modificado' => 0, 'monto_comprometido' => 0, 'estatus' => 'A', 'fkTienda' => $fkTienda, 'fkUsuario' => $fkUsuario]
            );
            $asigDestino->increment('monto_modificado', $monto);

            // Registrar bitácora auditable
            PresupuestoMovimiento::create([
                'fkTienda'        => $fkTienda,
                'anio'            => $anio,
                'mes'             => $mes,
                'tipo_movimiento' => 'TRASLADO_ENTRADA',
                'fkNodoOrigen'    => $origenId,
                'fkNodoDestino'   => $destinoId,
                'monto'           => $monto,
                'referencia'      => "Traslado presupuestario mes {$mes}/{$anio}",
                'justificacion'   => $request->input('justificacion'),
                'fkUsuario'       => $fkUsuario,
            ]);

            DB::commit();

            return response()->json(['status' => 'success', 'message' => 'Traslado presupuestario ejecutado con éxito.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 6. Clonar Estructura de Árbol y Cuentas Asociadas de un Año a Otro
     */
    public function clonarAnio(Request $request)
    {
        $request->validate([
            'anio_origen'  => 'required|integer',
            'anio_destino' => 'required|integer|different:anio_origen',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda    = (int) session('user_fkTienda');
            $anioOrigen  = (int) $request->input('anio_origen');
            $anioDestino = (int) $request->input('anio_destino');

            $existeDestino = PresupuestoNodo::where('fkTienda', $fkTienda)
                ->where('anio_presupuesto', $anioDestino)
                ->exists();

            if ($existeDestino) {
                throw new \Exception("El año {$anioDestino} ya tiene nodos presupuestarios creados en esta tienda.");
            }

            $nodosOrigen = PresupuestoNodo::where('fkTienda', $fkTienda)
                ->where('anio_presupuesto', $anioOrigen)
                ->orderBy('lft')
                ->get();

            if ($nodosOrigen->isEmpty()) {
                throw new \Exception("No hay estructura presupuestaria en el año {$anioOrigen} para clonar.");
            }

            $mapaIds = [];
            foreach ($nodosOrigen as $n) {
                $nuevo = PresupuestoNodo::create([
                    'anio_presupuesto'      => $anioDestino,
                    'codigo'                => $n->codigo,
                    'nombre'                => $n->nombre,
                    'naturaleza_financiera' => $n->naturaleza_financiera,
                    'padre_id'              => $n->padre_id ? ($mapaIds[$n->padre_id] ?? null) : null,
                    'estado'                => $n->estado,
                    'fkTienda'              => $fkTienda,
                ]);
                $mapaIds[$n->id] = $nuevo->id;

                // Clonar cuentas contables asociadas
                $cuentas = DB::table('presupuesto_nodo_cuentas')
                    ->where('fkNodoPresupuesto', $n->id)
                    ->pluck('fkCuentaContable');

                foreach ($cuentas as $ctaId) {
                    DB::table('presupuesto_nodo_cuentas')->insert([
                        'fkNodoPresupuesto' => $nuevo->id,
                        'fkCuentaContable'  => $ctaId,
                        'fkTienda'          => $fkTienda,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }
            }

            PresupuestoNodo::reconstruirArbol($fkTienda, $anioDestino);

            DB::commit();

            return response()->json(['status' => 'success', 'message' => "Árbol presupuestario clonado exitosamente al año {$anioDestino}."]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

        /**
     * 7. Editar Nombre / Código / Naturaleza de un Nodo
     */
    public function updateNodo(Request $request, $id)
    {
        $request->validate([
            'codigo'                => 'nullable|string|max:50',
            'nombre'                => 'required|string|max:255',
            'naturaleza_financiera' => 'required|in:INGRESO,COSTO_VARIABLE,GASTO_FIJO,INVERSION',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda = (int) session('user_fkTienda');
            $nodo     = PresupuestoNodo::where('id', $id)->where('fkTienda', $fkTienda)->firstOrFail();

            $nodo->update([
                'codigo'                => trim((string) $request->input('codigo')),
                'nombre'                => trim((string) $request->input('nombre')),
                'naturaleza_financiera' => $request->input('naturaleza_financiera'),
            ]);

            // Si es nodo padre, propagamos la naturaleza financiera a sus descendientes para coherencia del Punto de Equilibrio
            if (($nodo->rgt - $nodo->lft) > 1) {
                PresupuestoNodo::where('fkTienda', $fkTienda)
                    ->where('anio_presupuesto', $nodo->anio_presupuesto)
                    ->where('lft', '>', $nodo->lft)
                    ->where('rgt', '<', $nodo->rgt)
                    ->update(['naturaleza_financiera' => $nodo->naturaleza_financiera]);
            }

            PresupuestoNodo::reconstruirArbol($fkTienda, $nodo->anio_presupuesto);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Nodo actualizado correctamente.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 8. Mover un Nodo (y toda su rama) a otro Padre
     */
    public function moverNodo(Request $request, $id)
    {
        $request->validate([
            'nuevo_padre_id' => 'nullable|integer',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda     = (int) session('user_fkTienda');
            $nodo         = PresupuestoNodo::where('id', $id)->where('fkTienda', $fkTienda)->firstOrFail();
            $nuevoPadreId = $request->input('nuevo_padre_id') ? (int) $request->input('nuevo_padre_id') : null;

            if ($nuevoPadreId === $nodo->id) {
                throw new \Exception("Un nodo no puede ser padre de sí mismo.");
            }

            if ($nuevoPadreId) {
                $nuevoPadre = PresupuestoNodo::where('id', $nuevoPadreId)
                    ->where('fkTienda', $fkTienda)
                    ->where('anio_presupuesto', $nodo->anio_presupuesto)
                    ->firstOrFail();

                // Evitar ciclos: el nuevo padre no puede estar dentro del subárbol del nodo movido
                if ($nuevoPadre->lft > $nodo->lft && $nuevoPadre->rgt < $nodo->rgt) {
                    throw new \Exception("No puedes mover un nodo dentro de uno de sus propios sub-nodos hijos.");
                }

                // El nuevo padre no puede tener cuentas contables directas asignadas (debe ser agrupador)
                $tieneCuentas = DB::table('presupuesto_nodo_cuentas')
                    ->where('fkNodoPresupuesto', $nuevoPadre->id)
                    ->exists();
                if ($tieneCuentas) {
                    throw new \Exception("El nodo destino tiene cuentas contables asociadas. Desasócialas primero si deseas convertirlo en agrupador.");
                }

                // Actualizar naturaleza financiera de la rama movida al nuevo padre
                PresupuestoNodo::where('fkTienda', $fkTienda)
                    ->where('anio_presupuesto', $nodo->anio_presupuesto)
                    ->where('lft', '>=', $nodo->lft)
                    ->where('rgt', '<=', $nodo->rgt)
                    ->update(['naturaleza_financiera' => $nuevoPadre->naturaleza_financiera]);
            }

            $nodo->update(['padre_id' => $nuevoPadreId]);
            PresupuestoNodo::reconstruirArbol($fkTienda, $nodo->anio_presupuesto);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Nodo reubicado correctamente en el árbol.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 9. Clonar una Rama / Subárbol completo dentro del mismo año (para editar nombre luego)
     */
    public function clonarRama(Request $request, $id)
    {
        try {
            DB::beginTransaction();

            $fkTienda  = (int) session('user_fkTienda');
            $fkUsuario = Auth::id();
            $raizRama  = PresupuestoNodo::where('id', $id)->where('fkTienda', $fkTienda)->firstOrFail();

            $subNodos = PresupuestoNodo::where('fkTienda', $fkTienda)
                ->where('anio_presupuesto', $raizRama->anio_presupuesto)
                ->where('lft', '>=', $raizRama->lft)
                ->where('rgt', '<=', $raizRama->rgt)
                ->orderBy('lft')
                ->get();

            $mapaIds = [];
            foreach ($subNodos as $n) {
                $esRaizCopia = ($n->id === $raizRama->id);
                $nuevoPadre  = $esRaizCopia ? $raizRama->padre_id : ($mapaIds[$n->padre_id] ?? null);

                $clon = PresupuestoNodo::create([
                    'anio_presupuesto'      => $n->anio_presupuesto,
                    'codigo'                => $n->codigo ? $n->codigo . '-CP' : null,
                    'nombre'                => $esRaizCopia ? $n->nombre . ' (Copia)' : $n->nombre,
                    'naturaleza_financiera' => $n->naturaleza_financiera,
                    'padre_id'              => $nuevoPadre,
                    'estado'                => 1,
                    'fkTienda'              => $fkTienda,
                ]);
                $mapaIds[$n->id] = $clon->id;

                // Copiar cuentas contables vinculadas
                $cuentas = DB::table('presupuesto_nodo_cuentas')
                    ->where('fkNodoPresupuesto', $n->id)
                    ->pluck('fkCuentaContable');

                foreach ($cuentas as $ctaId) {
                    DB::table('presupuesto_nodo_cuentas')->insert([
                        'fkNodoPresupuesto' => $clon->id,
                        'fkCuentaContable'  => $ctaId,
                        'fkTienda'          => $fkTienda,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }

                // Copiar techos mensuales aprobados si el usuario marcó incluir montos
                if ($request->boolean('incluir_montos', true)) {
                    $asigs = PresupuestoAsignacion::where('fkNodoPresupuesto', $n->id)->get();
                    foreach ($asigs as $a) {
                        PresupuestoAsignacion::create([
                            'fkNodoPresupuesto' => $clon->id,
                            'anio'              => $a->anio,
                            'mes'               => $a->mes,
                            'monto_aprobado'    => $a->monto_aprobado,
                            'monto_modificado'  => 0,
                            'monto_comprometido'=> 0,
                            'estatus'           => 'A',
                            'fkTienda'          => $fkTienda,
                            'fkUsuario'         => $fkUsuario,
                        ]);
                    }
                }
            }

            PresupuestoNodo::reconstruirArbol($fkTienda, $raizRama->anio_presupuesto);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => 'Rama clonada. Ya puedes editar su nombre o montos.']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 10. Clonar Presupuesto Completo (Estructura + Cuentas + Montos opcionales) a otro Año/Periodo
     */
    public function clonarPeriodo(Request $request)
    {
        $request->validate([
            'anio_origen'     => 'required|integer',
            'anio_destino'    => 'required|integer|different:anio_origen',
            'incluir_montos'  => 'nullable|boolean',
            'factor_ajuste'   => 'nullable|numeric|min:0', // Ej: 1.05 para +5% inflación
        ]);

        try {
            DB::beginTransaction();

            $fkTienda      = (int) session('user_fkTienda');
            $fkUsuario     = Auth::id();
            $anioOrigen    = (int) $request->input('anio_origen');
            $anioDestino   = (int) $request->input('anio_destino');
            $incluirMontos = $request->boolean('incluir_montos', true);
            $factor        = floatval($request->input('factor_ajuste', 1)) ?: 1;

            if (PresupuestoNodo::where('fkTienda', $fkTienda)->where('anio_presupuesto', $anioDestino)->exists()) {
                throw new \Exception("El año {$anioDestino} ya tiene una estructura presupuestaria en esta tienda.");
            }

            $nodosOrigen = PresupuestoNodo::where('fkTienda', $fkTienda)
                ->where('anio_presupuesto', $anioOrigen)
                ->orderBy('lft')
                ->get();

            if ($nodosOrigen->isEmpty()) {
                throw new \Exception("No existen nodos en el año {$anioOrigen} para clonar.");
            }

            $mapaIds = [];
            foreach ($nodosOrigen as $n) {
                $nuevo = PresupuestoNodo::create([
                    'anio_presupuesto'      => $anioDestino,
                    'codigo'                => $n->codigo,
                    'nombre'                => $n->nombre,
                    'naturaleza_financiera' => $n->naturaleza_financiera,
                    'padre_id'              => $n->padre_id ? ($mapaIds[$n->padre_id] ?? null) : null,
                    'estado'                => $n->estado,
                    'fkTienda'              => $fkTienda,
                ]);
                $mapaIds[$n->id] = $nuevo->id;

                $cuentas = DB::table('presupuesto_nodo_cuentas')
                    ->where('fkNodoPresupuesto', $n->id)
                    ->pluck('fkCuentaContable');

                foreach ($cuentas as $ctaId) {
                    DB::table('presupuesto_nodo_cuentas')->insert([
                        'fkNodoPresupuesto' => $nuevo->id,
                        'fkCuentaContable'  => $ctaId,
                        'fkTienda'          => $fkTienda,
                        'created_at'        => now(),
                        'updated_at'        => now(),
                    ]);
                }

                if ($incluirMontos) {
                    $asigs = PresupuestoAsignacion::where('fkNodoPresupuesto', $n->id)->where('anio', $anioOrigen)->get();
                    foreach ($asigs as $a) {
                        $montoAjustado = round(floatval($a->monto_aprobado) * $factor, 2);
                        PresupuestoAsignacion::create([
                            'fkNodoPresupuesto'  => $nuevo->id,
                            'anio'               => $anioDestino,
                            'mes'                => $a->mes,
                            'monto_aprobado'     => $montoAjustado,
                            'monto_modificado'   => 0,
                            'monto_comprometido' => 0,
                            'estatus'            => 'A',
                            'fkTienda'           => $fkTienda,
                            'fkUsuario'          => $fkUsuario,
                        ]);
                    }
                }
            }

            PresupuestoNodo::reconstruirArbol($fkTienda, $anioDestino);

            DB::commit();
            return response()->json(['status' => 'success', 'message' => "Presupuesto {$anioOrigen} clonado al ejercicio {$anioDestino} correctamente."]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * 11. Exportar Estructura Presupuestaria + Cuentas + Presupuesto Anual en CSV
     */
    public function exportarEstructura(Request $request)
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $fkTienda = (int) session('user_fkTienda');
        $anio     = (int) $request->input('anio', date('Y'));

        $nodos = PresupuestoNodo::where('fkTienda', $fkTienda)
            ->where('anio_presupuesto', $anio)
            ->orderBy('lft')
            ->get()
            ->keyBy('id');

        $cuentasPorNodo = DB::table('presupuesto_nodo_cuentas as pnc')
            ->join('cuentas_contables as cc', 'cc.id', '=', 'pnc.fkCuentaContable')
            ->where('pnc.fkTienda', $fkTienda)
            ->select('pnc.fkNodoPresupuesto', 'cc.id', 'cc.nombre')
            ->get()
            ->groupBy('fkNodoPresupuesto');

        $montosAnuales = PresupuestoAsignacion::where('fkTienda', $fkTienda)
            ->where('anio', $anio)
            ->select('fkNodoPresupuesto', DB::raw('SUM(monto_aprobado) as total_anual'))
            ->groupBy('fkNodoPresupuesto')
            ->pluck('total_anual', 'fkNodoPresupuesto');

        $headers = [
            "Content-Type"        => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=Estructura_Presupuesto_{$anio}_Tienda{$fkTienda}.csv",
        ];

        $callback = function () use ($nodos, $cuentasPorNodo, $montosAnuales) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($file, [
                'codigo',
                'nombre',
                'naturaleza_financiera',
                'codigo_padre',
                'ids_cuentas_contables',
                'presupuesto_anual'
            ], ';');

            foreach ($nodos as $nodo) {
                $codigoPadre = $nodo->padre_id && isset($nodos[$nodo->padre_id])
                    ? $nodos[$nodo->padre_id]->codigo
                    : '';
                $idsCuentas = $cuentasPorNodo->get($nodo->id, collect())->pluck('id')->implode('|');
                $anual      = $montosAnuales[$nodo->id] ?? 0;

                fputcsv($file, [
                    $nodo->codigo,
                    $nodo->nombre,
                    $nodo->naturaleza_financiera,
                    $codigoPadre,
                    $idsCuentas,
                    number_format((float) $anual, 2, '.', '')
                ], ';');
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * 12. Importar Estructura Presupuestaria desde CSV
     */
    /**
     * 12. Importar Estructura Presupuestaria desde CSV o Excel (Idempotente: Crea o Actualiza)
     */
    /**
     * 12. Importar Estructura Presupuestaria desde CSV o Excel (Idempotente: Crea o Actualiza)
     */
    public function importarEstructura(Request $request)
    {
        $request->validate([
            'archivo_estructura' => 'required|file|mimes:csv,txt,xlsx,xls',
            'anio'               => 'required|integer',
        ]);

        try {
            DB::beginTransaction();

            $fkTienda  = (int) session('user_fkTienda');
            $fkUsuario = Auth::id();
            $anio      = (int) $request->input('anio');
            $archivo   = $request->file('archivo_estructura');
            $path      = $archivo->getRealPath();
            $ext       = strtolower($archivo->getClientOriginalExtension());

            $filasLeidas = [];

            if (in_array($ext, ['xlsx', 'xls'], true)) {
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
                $hoja        = $spreadsheet->getActiveSheet();
                $maxFila     = $hoja->getHighestRow();

                for ($r = 2; $r <= $maxFila; $r++) {
                    $filasLeidas[] = [
                        $hoja->getCell('A' . $r)->getCalculatedValue(),
                        $hoja->getCell('B' . $r)->getCalculatedValue(),
                        $hoja->getCell('C' . $r)->getCalculatedValue(),
                        $hoja->getCell('D' . $r)->getCalculatedValue(),
                        $hoja->getCell('E' . $r)->getCalculatedValue(),
                        $hoja->getCell('F' . $r)->getCalculatedValue(),
                    ];
                }
            } else {
                $contenido = file_get_contents($path);
                // 1. Limpiar BOM UTF-8 y convertir desde Windows-1252 si Excel guardó tildes en ANSI
                $contenido = preg_replace('/^\xEF\xBB\xBF/', '', $contenido);
                if (!mb_check_encoding($contenido, 'UTF-8')) {
                    $contenido = mb_convert_encoding($contenido, 'UTF-8', 'Windows-1252');
                }

                $lineas = array_values(array_filter(
                    preg_split("/\r\n|\n|\r/", $contenido),
                    fn($l) => trim((string) $l) !== ''
                ));

                if (count($lineas) < 2) {
                    throw new \Exception("El archivo CSV está vacío o no contiene filas de datos.");
                }

                // 2. Autodetección universal del separador regional (; , tab | :)
                $candidatos = [';', ',', "\t", '|', ':'];
                $muestra    = array_slice($lineas, 0, min(5, count($lineas)));
                $delim      = ';';
                $mejorScore = 0;

                foreach ($candidatos as $cand) {
                    $conteos   = array_map(fn($l) => substr_count($l, $cand), $muestra);
                    $minConteo = min($conteos);
                    if ($minConteo > $mejorScore) {
                        $mejorScore = $minConteo;
                        $delim      = $cand;
                    }
                }

                // Si la primera línea es directiva "sep=;" de Excel, la respetamos y saltamos
                $inicioDatos = 1;
                if (preg_match('/^sep=(.)$/i', trim($lineas[0]), $m)) {
                    $delim       = $m[1];
                    $inicioDatos = 2;
                }

                for ($idx = $inicioDatos; $idx < count($lineas); $idx++) {
                    $filasLeidas[] = str_getcsv($lineas[$idx], $delim);
                }
            }

            // Helper para interpretar montos en formato latino (1.250,50) o americano (1,250.50)
            $parseMontoUniversal = function ($valor): float {
                if (is_numeric($valor)) {
                    return round((float) $valor, 2);
                }
                $limpio = preg_replace('/[^\d.,-]/', '', (string) $valor);
                if ($limpio === '' || $limpio === '-') {
                    return 0.0;
                }
                $ultimaComa  = strrpos($limpio, ',');
                $ultimoPunto = strrpos($limpio, '.');

                if ($ultimaComa !== false && $ultimoPunto !== false) {
                    if ($ultimaComa > $ultimoPunto) {
                        $limpio = str_replace('.', '', $limpio);
                        $limpio = str_replace(',', '.', $limpio);
                    } else {
                        $limpio = str_replace(',', '', $limpio);
                    }
                } elseif ($ultimaComa !== false) {
                    $limpio = str_replace(',', '.', $limpio);
                }

                return round((float) $limpio, 2);
            };

            $mapaPorCodigo = PresupuestoNodo::where('fkTienda', $fkTienda)
                ->where('anio_presupuesto', $anio)
                ->pluck('id', 'codigo')
                ->toArray();

            $pendientesPadre   = [];
            $creados           = 0;
            $actualizados      = 0;
            $cuentasVinculadas = 0;
            $cuentasNoHallas   = [];

            foreach ($filasLeidas as $fila) {
                if (!is_array($fila) || count($fila) < 2) {
                    continue;
                }

                $codigo      = trim((string) preg_replace('/[\x00-\x1F\x80-\xFF]/', '', (string) ($fila[0] ?? '')));
                $nombre      = trim((string) ($fila[1] ?? ''));
                $naturaleza  = strtoupper(trim((string) ($fila[2] ?? 'GASTO_FIJO')));
                $codigoPadre = trim((string) ($fila[3] ?? ''));
                $idsCuentas  = trim((string) ($fila[4] ?? ''));
                $anual       = $parseMontoUniversal($fila[5] ?? 0);

                if (empty($nombre) || in_array(strtolower($codigo), ['codigo', 'código'], true)) {
                    continue;
                }

                if (!in_array($naturaleza, ['INGRESO', 'COSTO_VARIABLE', 'GASTO_FIJO', 'INVERSION'], true)) {
                    $naturaleza = 'GASTO_FIJO';
                }

                $padreId = (!empty($codigoPadre) && isset($mapaPorCodigo[$codigoPadre])) ? $mapaPorCodigo[$codigoPadre] : null;

                // Buscar nodo existente por código (o por nombre si no trae código) para evitar duplicados
                $nodoExistente = null;
                if (!empty($codigo)) {
                    $nodoExistente = PresupuestoNodo::where('fkTienda', $fkTienda)
                        ->where('anio_presupuesto', $anio)
                        ->where('codigo', $codigo)
                        ->first();
                } else {
                    $nodoExistente = PresupuestoNodo::where('fkTienda', $fkTienda)
                        ->where('anio_presupuesto', $anio)
                        ->where('nombre', $nombre)
                        ->first();
                }

                if ($nodoExistente) {
                    $nodoExistente->update([
                        'nombre'                => $nombre,
                        'naturaleza_financiera' => $naturaleza,
                        'padre_id'              => $padreId,
                        'estado'                => 1,
                    ]);
                    $nodo = $nodoExistente;
                    $actualizados++;
                } else {
                    $nodo = PresupuestoNodo::create([
                        'anio_presupuesto'      => $anio,
                        'codigo'                => $codigo ?: null,
                        'nombre'                => $nombre,
                        'naturaleza_financiera' => $naturaleza,
                        'padre_id'              => $padreId,
                        'estado'                => 1,
                        'fkTienda'              => $fkTienda,
                    ]);
                    $creados++;
                }

                if (!empty($codigo)) {
                    $mapaPorCodigo[$codigo] = $nodo->id;
                }
                if (!empty($codigoPadre) && !$padreId) {
                    $pendientesPadre[] = ['nodo' => $nodo, 'codigo_padre' => $codigoPadre];
                }

                // Sincronizar cuentas contables vinculadas (acepta ID numérico, código ej. 04.01.02, nombre exacto o "04.01.02 - Nombre")
                if (!empty($idsCuentas)) {
                    $idsResueltos = [];
                    // Separar únicamente por pipe (|) o punto y coma (;), sin cortar nombres con espacios o comas
                    foreach (preg_split('/[|;]+/', $idsCuentas) as $tokenCuenta) {
                        $tokenCuenta = trim((string) $tokenCuenta);
                        if ($tokenCuenta === '') {
                            continue;
                        }

                        if (ctype_digit($tokenCuenta)) {
                            $ctaId = (int) DB::table('cuentas_contables')
                                ->where('fkTienda', $fkTienda)
                                ->where('id', (int) $tokenCuenta)
                                ->value('id');
                        } else {
                            // Extrae el código si viene como "04.01.02 - Ingresos / Aportes Rosa"
                            $codigoExtraido = trim(explode(' - ', $tokenCuenta)[0]);

                            $ctaId = (int) DB::table('cuentas_contables')
                                ->where('fkTienda', $fkTienda)
                                ->where(function ($q) use ($tokenCuenta, $codigoExtraido) {
                                    $q->where('cuenta', '=', $tokenCuenta)
                                      ->orWhere('cuenta', '=', $codigoExtraido)
                                      ->orWhere('nombre', '=', $tokenCuenta)
                                      ->orWhere('nombre', 'LIKE', $tokenCuenta . '-%')
                                      ->orWhere('nombre', 'LIKE', $tokenCuenta . ' %');
                                })
                                ->value('id');
                        }

                        if ($ctaId > 0) {
                            $idsResueltos[] = $ctaId;
                            DB::table('presupuesto_nodo_cuentas')->updateOrInsert(
                                ['fkNodoPresupuesto' => $nodo->id, 'fkCuentaContable' => $ctaId],
                                ['fkTienda' => $fkTienda, 'created_at' => now(), 'updated_at' => now()]
                            );
                            $cuentasVinculadas++;
                        } else {
                            $cuentasNoHallas[] = $tokenCuenta;
                        }
                    }

                    if (!empty($idsResueltos)) {
                        DB::table('presupuesto_nodo_cuentas')
                            ->where('fkNodoPresupuesto', $nodo->id)
                            ->where('fkTienda', $fkTienda)
                            ->whereNotIn('fkCuentaContable', $idsResueltos)
                            ->delete();
                    }
                }

                // Actualizar presupuesto anual distribuido en los 12 meses si viene monto > 0
                if ($anual > 0) {
                    $mensual = round($anual / 12, 2);
                    foreach (range(1, 12) as $m) {
                        PresupuestoAsignacion::updateOrCreate(
                            ['fkNodoPresupuesto' => $nodo->id, 'anio' => $anio, 'mes' => $m],
                            ['monto_aprobado' => $mensual, 'estatus' => 'A', 'fkTienda' => $fkTienda, 'fkUsuario' => $fkUsuario]
                        );
                    }
                }
            }

            foreach ($pendientesPadre as $p) {
                if (isset($mapaPorCodigo[$p['codigo_padre']])) {
                    $p['nodo']->update(['padre_id' => $mapaPorCodigo[$p['codigo_padre']]]);
                }
            }

            PresupuestoNodo::reconstruirArbol($fkTienda, $anio);

            DB::commit();

            if (($creados + $actualizados) === 0) {
                throw new \Exception("No se encontraron filas válidas para importar.");
            }

            $mensaje = "Importación completada: {$creados} partidas creadas, {$actualizados} actualizadas y {$cuentasVinculadas} cuentas vinculadas.";
            if (!empty($cuentasNoHallas)) {
                $unicasNoHalladas = implode(', ', array_slice(array_unique($cuentasNoHallas), 0, 5));
                $mensaje .= " (Aviso: no se encontraron en el catálogo: {$unicasNoHalladas}).";
            }

            return response()->json([
                'status'  => 'success',
                'message' => $mensaje
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage() . ' (Línea ' . $e->getLine() . ')'
            ], 500);
        }
    }



    /**
     * 13. Descargar Plantilla CSV de ejemplo con la estructura presupuestaria inicial
     */
    public function descargarFormatoEstructura()
    {
        $filas = [
            ['codigo', 'nombre', 'naturaleza_financiera', 'codigo_padre', 'ids_cuentas_contables', 'presupuesto_anual'],
            ['1', 'INGRESOS OPERATIVOS', 'INGRESO', '', '', '0.00'],
            ['1.1', 'Servicios de Instalación y Soporte Técnico', 'INGRESO', '1', '', '2400000.00'],
            ['1.2', 'Venta de Equipos y Materiales', 'INGRESO', '1', '', '600000.00'],
            ['2', 'COSTOS VARIABLES DE OPERACIÓN', 'COSTO_VARIABLE', '', '', '0.00'],
            ['2.1', 'Mano de Obra Técnica por Orden (Destajo)', 'COSTO_VARIABLE', '2', '', '960000.00'],
            ['2.2', 'Materiales y Consumibles de Red (FTTH / HFC)', 'COSTO_VARIABLE', '2', '', '480000.00'],
            ['3', 'GASTOS FIJOS Y ESTRUCTURA', 'GASTO_FIJO', '', '', '0.00'],
            ['3.1', 'Planilla Administrativa y Supervisión', 'GASTO_FIJO', '3', '', '540000.00'],
            ['3.2', 'Alquileres, Energía y Telecomunicaciones', 'GASTO_FIJO', '3', '', '180000.00'],
            ['4', 'INVERSIÓN Y EQUIPAMIENTO (CAPEX)', 'INVERSION', '', '', '0.00'],
            ['4.1', 'Herramientas Especializadas y Fusionadoras', 'INVERSION', '4', '', '120000.00'],
        ];

        $temp = fopen('php://temp', 'r+');
        fprintf($temp, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8 para Excel
        foreach ($filas as $fila) {
            fputcsv($temp, $fila, ';');
        }
        rewind($temp);
        $contenidoCsv = stream_get_contents($temp);
        fclose($temp);

        return response($contenidoCsv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="Formato_Presupuesto_Estructura.csv"',
            'Cache-Control'       => 'no-store, no-cache',
        ]);
    }

}
