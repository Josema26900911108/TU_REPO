<?php

namespace App\Http\Controllers;

use App\Services\WhatsappNotificacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class CampanaWhatsappController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:ver-campana-whatsapp|crear-campana-whatsapp', ['only' => ['index']]);
        $this->middleware('permission:crear-campana-whatsapp', ['only' => ['store', 'procesarLote']]);
    }

    public function index()
    {
        $fkTienda = (int) session('user_fkTienda');

        // 1. Historial de campañas EXCLUSIVO de esta tienda
        $campanas = DB::table('campanas_whatsapp')
            ->where('fkTienda', $fkTienda)
            ->orderByDesc('id')
            ->get();

        // 2. Conteo de clientes activos con teléfono EXCLUSIVO de esta tienda
        $clientesQuery = DB::table('clientes as c')
            ->join('personas as p', 'p.id', '=', 'c.persona_id')
            ->where('p.estado', 1)
            ->whereNotNull('p.telefono')
            ->where('p.telefono', '!=', '');

        if (Schema::hasColumn('clientes', 'fkTienda')) {
            $clientesQuery->where('c.fkTienda', $fkTienda);
        }

        $totalClientesConTelefono = $clientesQuery->count();

        // 3. Productos con imagen EXCLUSIVOS de esta tienda para el editor visual
        $productos = DB::table('productos')
            ->where('fkTienda', $fkTienda)
            ->where('estado', 1)
            ->select('id', 'nombre', 'img_path')
            ->orderBy('nombre')
            ->get();

        return view('whatsapp.campanas', compact('campanas', 'totalClientesConTelefono', 'productos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'titulo'             => 'required|string|max:120',
            'mensaje'            => 'required|string|max:2000',
            'url_enlace'         => 'nullable|url|max:255',
            'imagen_base64'      => 'nullable|string',
            'segmento'           => 'required|in:TODOS_CLIENTES,MANUAL',
            'telefonos_manuales' => 'nullable|string',
        ]);

        $fkTienda = (int) session('user_fkTienda');
        if ($fkTienda <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'No hay una tienda activa en la sesión.'
            ], 422);
        }

        $imagenPath = null;

        // 1. Guardar imagen en carpeta separada por tienda: campanas/tienda_{id}/...
        if (!empty($request->imagen_base64) && preg_match('/^data:image\/(\w+);base64,/', $request->imagen_base64, $type)) {
            $ext      = strtolower($type[1]);
            $data     = base64_decode(substr($request->imagen_base64, strpos($request->imagen_base64, ',') + 1));
            $fileName = "campanas/tienda_{$fkTienda}/promo_" . uniqid() . ".{$ext}";

            Storage::disk('public')->put($fileName, $data);
            $imagenPath = $fileName;
        }

        // 2. Obtener destinatarios EXCLUSIVOS de la tienda activa
        $destinatarios = [];
        if ($request->segmento === 'TODOS_CLIENTES') {
            $clientesQuery = DB::table('clientes as c')
                ->join('personas as p', 'p.id', '=', 'c.persona_id')
                ->where('p.estado', 1)
                ->whereNotNull('p.telefono')
                ->where('p.telefono', '!=', '')
                ->select('p.id as persona_id', 'p.razon_social', 'p.telefono');

            if (Schema::hasColumn('clientes', 'fkTienda')) {
                $clientesQuery->where('c.fkTienda', $fkTienda);
            }

            foreach ($clientesQuery->get() as $cli) {
                $digitos = preg_replace('/[^0-9]/', '', (string) $cli->telefono);
                if (strlen($digitos) >= 8) {
                    $destinatarios[$digitos] = [
                        'persona_id' => $cli->persona_id,
                        'nombre'     => $cli->razon_social,
                        'telefono'   => $digitos,
                    ];
                }
            }
        } else {
            $lineas = preg_split('/[\r\n,;]+/', (string) $request->telefonos_manuales);
            foreach ($lineas as $tel) {
                $digitos = preg_replace('/[^0-9]/', '', trim($tel));
                if (strlen($digitos) >= 8) {
                    $destinatarios[$digitos] = [
                        'persona_id' => null,
                        'nombre'     => 'Cliente',
                        'telefono'   => $digitos,
                    ];
                }
            }
        }

        if (empty($destinatarios)) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontraron teléfonos válidos en esta tienda para enviar la campaña.'
            ], 422);
        }

        $campanaId = DB::table('campanas_whatsapp')->insertGetId([
            'fkTienda'            => $fkTienda,
            'fkUsuario'           => Auth::id(),
            'titulo'              => $request->titulo,
            'mensaje'             => $request->mensaje,
            'url_enlace'          => $request->url_enlace,
            'imagen_path'         => $imagenPath,
            'segmento'            => $request->segmento,
            'total_destinatarios' => count($destinatarios),
            'estatus'             => 'P',
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);

        foreach ($destinatarios as $dest) {
            DB::table('campana_whatsapp_envios')->insert([
                'campana_id'          => $campanaId,
                'fkTienda'            => $fkTienda,
                'persona_id'          => $dest['persona_id'],
                'nombre_destinatario' => $dest['nombre'],
                'telefono'            => $dest['telefono'],
                'estatus'             => 'P',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        return response()->json([
            'success'    => true,
            'campana_id' => $campanaId,
            'total'      => count($destinatarios),
        ]);
    }

    /**
     * Procesa lotes de 2 envíos pendientes verificando estrictamente que pertenezca a $fkTienda
     */
     public function procesarLote($id)
    {
        try {
            $fkTienda = (int) session('user_fkTienda');

            $campana = DB::table('campanas_whatsapp')
                ->where('id', $id)
                ->where('fkTienda', $fkTienda)
                ->first();

            if (!$campana) {
                return response()->json([
                    'success' => false,
                    'message' => "Campaña #{$id} no encontrada para la tienda #{$fkTienda}."
                ], 404);
            }

            $pendientes = DB::table('campana_whatsapp_envios')
                ->where('campana_id', $id)
                ->where('fkTienda', $fkTienda)
                ->where('estatus', 'P')
                ->limit(2)
                ->get();

            if ($pendientes->isEmpty()) {
                DB::table('campanas_whatsapp')
                    ->where('id', $id)
                    ->where('fkTienda', $fkTienda)
                    ->update(['estatus' => 'F', 'updated_at' => now()]);

                return response()->json(['finalizado' => true, 'restantes' => 0]);
            }

            $wa = new WhatsappNotificacionService();

            foreach ($pendientes as $envio) {
                $textoPersonalizado = str_replace('{nombre}', $envio->nombre_destinatario ?? 'Cliente', $campana->mensaje);
                if (!empty($campana->url_enlace)) {
                    $textoPersonalizado .= "\n\n🔗 " . $campana->url_enlace;
                }

                if (!empty($campana->imagen_path) && method_exists($wa, 'enviarImagenConTexto')) {
                    $ok = $wa->enviarImagenConTexto($envio->telefono, $campana->imagen_path, $textoPersonalizado, $fkTienda);
                } else {
                    $ok = $wa->enviarMensajeTexto($envio->telefono, $textoPersonalizado, $fkTienda, false);
                }

                DB::table('campana_whatsapp_envios')
                    ->where('id', $envio->id)
                    ->where('fkTienda', $fkTienda)
                    ->update([
                        'estatus'    => $ok ? 'E' : 'F',
                        'enviado_at' => $ok ? now() : null,
                        'updated_at' => now(),
                    ]);

                if ($ok) {
                    DB::table('campanas_whatsapp')->where('id', $id)->where('fkTienda', $fkTienda)->increment('total_enviados');
                } else {
                    DB::table('campanas_whatsapp')->where('id', $id)->where('fkTienda', $fkTienda)->increment('total_fallidos');
                }

                usleep(500000);
            }

            $restantes = DB::table('campana_whatsapp_envios')
                ->where('campana_id', $id)
                ->where('fkTienda', $fkTienda)
                ->where('estatus', 'P')
                ->count();

            if ($restantes === 0) {
                DB::table('campanas_whatsapp')
                    ->where('id', $id)
                    ->where('fkTienda', $fkTienda)
                    ->update(['estatus' => 'F', 'updated_at' => now()]);
            }

            return response()->json([
                'finalizado' => $restantes === 0,
                'restantes'  => $restantes,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() . ' (Línea: ' . $e->getLine() . ')'
            ], 500);
        }
    }

}
