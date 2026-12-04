<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Exception;

class PilotoDespachoController extends Controller
{
    public function miHojaDeRuta(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $userId = Auth::id();
        $fkTiendaUsuario = session('user_fkTienda');
        $hoyCarbon = Carbon::today();
        $hoy = $hoyCarbon->format('Y-m-d');

        $tecnico = DB::table('tecnico')
            ->where('fkuser', $userId)
            ->where('fkTienda', $fkTiendaUsuario)
            ->first();

        if (!$tecnico) {
            return view('pilotos.depacho', [
                'visitas' => [],
                'hoy' => $hoy,
                'centroCostosPiloto' => null,
                'message' => 'Tu usuario no cuenta con un perfil de Técnico/Conductor asignado a esta sucursal.'
            ]);
        }

        $centroCostosPiloto = $tecnico->codigo;

        $rutasTecnico = DB::table('rutas')
            ->where('fkTienda', $fkTiendaUsuario)
            ->where('centro_costos', $centroCostosPiloto)
            ->where('estatus', 1)
            ->get();

        $rutasYDiaHoy = [];
        $diaSemanaHoy = $hoyCarbon->dayOfWeekIso;

        foreach ($rutasTecnico as $ruta) {
            if ($ruta->tipo_ciclo === 'semanal') {
                $diaActivo = $diaSemanaHoy;
            } elseif ($ruta->tipo_ciclo === 'fin_de_semana') {
                if (!in_array($diaSemanaHoy, [6, 7])) continue;
                $diaActivo = ($diaSemanaHoy === 6) ? 1 : 2;
            } else {
                $fechaInicio = $ruta->fecha_inicio ? Carbon::parse($ruta->fecha_inicio)->startOfDay() : $hoyCarbon;
                $duracion = max(1, (int) ($ruta->duracion_dias ?? 30));

                if ($hoyCarbon->lt($fechaInicio)) {
                    continue;
                }

                $diasTranscurridos = $fechaInicio->diffInDays($hoyCarbon);
                $diaActivo = ($diasTranscurridos % $duracion) + 1;
            }

            $rutasYDiaHoy[] = [
                'ruta_id' => $ruta->id,
                'dia_semana' => $diaActivo
            ];
        }

        if (empty($rutasYDiaHoy)) {
            return view('pilotos.depacho', [
                'visitas' => collect([]),
                'hoy' => $hoy,
                'centroCostosPiloto' => $centroCostosPiloto,
                'tecnico' => $tecnico
            ]);
        }

        $visitas = DB::table('ruta_dia_cliente as rc')
            ->join('rutas as r', 'rc.ruta_id', '=', 'r.id')
            ->join('clientes', 'rc.cliente_id', '=', 'clientes.id')
            ->join('personas', 'clientes.persona_id', '=', 'personas.id')
            ->where(function ($q) use ($rutasYDiaHoy) {
                foreach ($rutasYDiaHoy as $par) {
                    $q->orWhere(function ($sub) use ($par) {
                        $sub->where('rc.ruta_id', $par['ruta_id'])
                            ->where('rc.dia_semana', $par['dia_semana']);
                    });
                }
            })
            ->leftJoin('despachos_diarios_pilotos as ddp', function ($join) use ($hoy, $centroCostosPiloto, $fkTiendaUsuario) {
                $join->on('clientes.id', '=', 'ddp.cliente_id')
                    ->where('ddp.fecha_despacho', $hoy)
                    ->where('ddp.centro_costos', $centroCostosPiloto)
                    ->where('ddp.fkTienda', $fkTiendaUsuario);
            })
            ->select(
                'clientes.id as id',
                'ddp.id as despacho_id',
                'ddp.fecha_despacho',
                'ddp.fkTienda',
                'ddp.centro_costos',
                'rc.ruta_id',
                DB::raw('COALESCE(ddp.orden_visita, rc.orden) as orden_visita'),
                'ddp.observaciones',
                'personas.razon_social as cliente_nombre',
                'personas.direccion as cliente_direccion',
                'personas.numero_documento as cliente_nit',
                DB::raw("CASE 
                    WHEN ddp.estatus_entrega IS NULL OR ddp.estatus_entrega = 'rechazado' THEN 'sin pedidos a despachar' 
                    ELSE ddp.estatus_entrega 
                END as estatus_entrega"),
                DB::raw("COALESCE(r.nombre, 'sin pedidos a despachar') as nombre_ruta")
            )
            ->orderByRaw('ISNULL(COALESCE(ddp.orden_visita, rc.orden)), COALESCE(ddp.orden_visita, rc.orden) asc')
            ->get();

        // Capturar ventas no contabilizadas (pedidos activos por despachar)
// 4. CAPTURAR VENTAS NO CONTABILIZADAS (Pedidos activos por despachar)
$clienteIds = $visitas->pluck('id')->unique()->toArray();

$ventasActivas = DB::table('ventas')
    ->whereIn('cliente_id', $clienteIds)
    ->where('fkTienda', $fkTiendaUsuario)
    ->where(function ($q) {
        $q->whereNull('numero_comprobante')
          ->orWhere('numero_comprobante', '')
          ->orWhere('numero_comprobante', '0')
          ->orWhere('numero_comprobante', 'N/A'); // <-- Detecta el 'N/A' de tu captura
    })
    ->where('estado', '!=', 0)
    ->select('id', 'cliente_id', 'total', 'fecha_hora')
    ->orderBy('id', 'desc')
    ->get()
    ->groupBy('cliente_id');

foreach ($visitas as $visita) {
    $visita->pedidos_activos = $ventasActivas->get($visita->id, collect([]));
}


        return view('pilotos.depacho', compact('visitas', 'hoy', 'centroCostosPiloto', 'tecnico'));
    }

    public function historialCompras($clienteId)
    {
        try {
            $fkTiendaUsuario = session('user_fkTienda');

            $historial = DB::table('ventas')
                ->select(
                    'id',
                    DB::raw("DATE_FORMAT(fecha_hora, '%d/%m/%Y %H:%i') as fecha"),
                    'total',
                    DB::raw("CASE 
                        WHEN numero_comprobante IS NULL OR numero_comprobante = '' OR numero_comprobante = '0' THEN 'NO CONTABILIZADO'
                        ELSE CONCAT('COMP. ', numero_comprobante)
                    END as estado")
                )
                ->where('cliente_id', $clienteId)
                ->where('fkTienda', $fkTiendaUsuario)
                ->where('estado', '!=', 0)
                ->orderBy('fecha_hora', 'desc')
                ->get();

            return response()->json($historial);
        } catch (Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function topProductos($clienteId)
    {
        try {
            $fkTiendaUsuario = session('user_fkTienda');

            $topProductos = DB::table('producto_venta as pv')
                ->join('ventas as v', 'pv.venta_id', '=', 'v.id')
                ->join('productos as p', 'pv.producto_id', '=', 'p.id')
                ->select(
                    'p.nombre as producto',
                    DB::raw('SUM(pv.cantidad) as total_cantidad'),
                    DB::raw('COUNT(DISTINCT v.id) as veces_comprado')
                )
                ->where('v.cliente_id', $clienteId)
                ->where('v.fkTienda', $fkTiendaUsuario)
                ->where('pv.fkTienda', $fkTiendaUsuario)
                ->where('v.estado', '!=', 0)
                ->groupBy('p.id', 'p.nombre')
                ->orderByDesc('total_cantidad')
                ->limit(10)
                ->get();

            return response()->json($topProductos);
        } catch (Exception $e) {
            return response()->json([
                'error' => true,
                'mensaje' => $e->getMessage()
            ], 500);
        }
    }

    public function actualizarEstatusEntrega(Request $request, $id)
    {
        $request->validate([
            'estatus' => 'required|in:ENTREGADO,RECHAZADO,PENDIENTE',
            'observaciones' => 'nullable|string|max:500'
        ]);

        DB::table('despachos_diarios_pilotos')
            ->where('id', $id)
            ->update([
                'estatus_entrega' => $request->estatus,
                'observaciones' => $request->observaciones,
                'updated_at' => now()
            ]);

        return redirect()->back()->with('success', 'Estatus de la entrega actualizado correctamente.');
    }
}
