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

        // 1. Suscripciones activas (Admin ve todas; tienda ve la suya)
        $suscripcionesQuery = DB::table('suscripciones as s')
            ->leftJoin('saas_planes_nodos as p', 'p.id', '=', 's.plan_id')
            ->leftJoin('tienda as t', 't.idTienda', '=', 's.fkTienda')
            ->select(
                's.*',
                'p.nombre as plan_actual_nombre',
                DB::raw('COALESCE(p.precio_mensual, p.precio, 0) as plan_actual_precio'),
                't.Nombre as nombre_tienda'
            )
            ->orderByDesc('s.id');

        if (!$esAdmin && $fkTienda) {
            $suscripcionesQuery->where('s.fkTienda', $fkTienda);
        }

        $suscripciones = $suscripcionesQuery->get();

        // 2. Catálogo de planes disponibles
        $planes = DB::table('saas_planes_nodos')
            ->when(\Schema::hasColumn('saas_planes_nodos', 'estado'), fn($q) => $q->where('estado', 1))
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
            $resumen = SuscripcionProrrateoService::procesarCambioPlan(
                (int) $id,
                (int) $request->nuevo_plan_id,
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
            $resumen = SuscripcionProrrateoService::procesarCambioPlan(
                (int) $id,
                (int) $request->nuevo_plan_id,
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
