<?php

namespace App\Http\Controllers;

use App\Services\SuscripcionProrrateoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuscripcionCambioPlanController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:ver-suscripcion|cambiar-plan-suscripcion|pagar-factura-suscripcion', ['only' => ['index']]);
        $this->middleware('permission:cambiar-plan-suscripcion', ['only' => ['simularCambio', 'ejecutarCambio']]);
        $this->middleware('permission:pagar-factura-suscripcion', ['only' => ['marcarFacturaPagada']]);
    }

    public function index()
    {
        $fkTienda = session('user_fkTienda');
        $esAdmin  = (session('user_estatus') === 'ER');

        // 1. Suscripciones activas desde tienda_suscripcion_items
        $suscripcionesQuery = DB::table('tienda_suscripcion_items as tsi')
            ->leftJoin('saas_planes_nodos as p', 'p.id', '=', 'tsi.nodo_id')
            ->leftJoin('tienda as t', 't.idTienda', '=', 'tsi.fkTienda')
            ->select(
                'tsi.id',
                'tsi.fkTienda',
                'tsi.nodo_id as plan_id',
                'tsi.cantidad',
                'tsi.precio_unitario_usd',
                'tsi.subtotal_usd as plan_actual_precio',
                'tsi.created_at as fecha_inicio',
                'p.nombre as plan_actual_nombre',
                't.Nombre as nombre_tienda'
            )
            ->orderByDesc('tsi.id');

        if (!$esAdmin && $fkTienda) {
            $suscripcionesQuery->where('tsi.fkTienda', $fkTienda);
        }

        $suscripciones = $suscripcionesQuery->get()->map(function ($item) {
            $item->fecha_fin     = now()->endOfMonth()->toDateString();
            $item->descuento_usd = 0;
            return $item;
        });

        // 2. Catálogo de planes/nodos disponibles (columna real: activo = 1)
        $planes = DB::table('saas_planes_nodos')
            ->where('activo', 1)
            ->orderBy('nombre')
            ->get();

        // 3. Historial de tramos consumidos por días
        $tramosQuery = DB::table('suscripcion_tramos_uso')->orderByDesc('id');
        if (!$esAdmin && $fkTienda) {
            $tramosQuery->where('fkTienda', $fkTienda);
        }
        $tramos = $tramosQuery->limit(50)->get();

        // 4. Facturas y ajustes por prorrateo
        $facturasQuery = DB::table('suscripcion_facturas')->orderByDesc('id');
        if (!$esAdmin && $fkTienda) {
            $facturasQuery->where('fkTienda', $fkTienda);
        }
        $facturas = $facturasQuery->limit(50)->get();

        return view('suscripciones.prorrateo', compact(
            'suscripciones',
            'planes',
            'tramos',
            'facturas'
        ));
    }

    public function simularCambio(Request $request, $id)
    {
        $request->validate([
            'nuevo_plan_id' => 'required|integer',
            'modo_cobro'    => 'required|in:INMEDIATO,AL_CORTE',
        ]);

        try {
            $item     = DB::table('tienda_suscripcion_items')->where('id', $id)->firstOrFail();
            $cantidad = (int) $request->input('cantidad', $item->cantidad ?? 1);

            $resumen = SuscripcionProrrateoService::procesarCambioPlan(
                (int) $item->id,
                (int) $item->fkTienda,
                (int) $request->nuevo_plan_id,
                $cantidad,
                $request->modo_cobro,
                true // Solo simular
            );

            return response()->json([
                'success' => true,
                'resumen' => $resumen,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function ejecutarCambio(Request $request, $id)
    {
        $request->validate([
            'nuevo_plan_id' => 'required|integer',
            'modo_cobro'    => 'required|in:INMEDIATO,AL_CORTE',
        ]);

        try {
            $item     = DB::table('tienda_suscripcion_items')->where('id', $id)->firstOrFail();
            $cantidad = (int) $request->input('cantidad', $item->cantidad ?? 1);

            $resumen = SuscripcionProrrateoService::procesarCambioPlan(
                (int) $item->id,
                (int) $item->fkTienda,
                (int) $request->nuevo_plan_id,
                $cantidad,
                $request->modo_cobro,
                false // Ejecutar cambio real
            );

            return response()->json([
                'success' => true,
                'message' => "Plan actualizado a '{$resumen['plan_nuevo']}' con prorrateo aplicado.",
                'resumen' => $resumen,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function marcarFacturaPagada($id)
    {
        DB::table('suscripcion_facturas')->where('id', $id)->update([
            'estatus'    => 'G',
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Factura de suscripción marcada como pagada.');
    }
}
