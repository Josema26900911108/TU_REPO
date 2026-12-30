<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class WhatsappTiendaController extends Controller
{
    private function getGatewayConfig(): array
    {
        $gatewayUrl = rtrim((string) (config('services.whatsapp.url') ?: env('WHATSAPP_GATEWAY_URL', '')), '/');
        $apiKey     = (string) (config('services.whatsapp.apikey') ?: env('WHATSAPP_GATEWAY_APIKEY', 'CodeERP_WA_2026_SecretKey'));

        $baseUrl = preg_replace('#/(api|message)/.*$#i', '', $gatewayUrl);
        if (empty($baseUrl) || !str_contains($baseUrl, 'evolution-v2')) {
            $baseUrl = 'https://pv-codeerp.' . 'duckdns.org/evolution-v2';
        }

        return [
            'base'    => $baseUrl,
            'apikey'  => $apiKey,
            'es_waha' => false,
        ];
    }

    private function resolverTiendaId(Request $request): int
    {
        return (int) ($request->input('tienda_id') ?: session('user_fkTienda'));
    }

    public function index(Request $request)
    {
        $fkTienda  = $this->resolverTiendaId($request);
        $tienda    = DB::table('tienda')->where('idTienda', $fkTienda)->first();
        $instancia = ($tienda && !empty($tienda->whatsapp_instancia))
            ? $tienda->whatsapp_instancia
            : "tienda_{$fkTienda}";

        return view('whatsapp.vincular', compact('tienda', 'instancia'));
    }

    public function generarQr(Request $request)
    {
        $fkTienda  = $this->resolverTiendaId($request);
        $tienda    = DB::table('tienda')->where('idTienda', $fkTienda)->first();
        $instancia = ($tienda && !empty($tienda->whatsapp_instancia))
            ? $tienda->whatsapp_instancia
            : "tienda_{$fkTienda}";

        $cfg     = $this->getGatewayConfig();
        $headers = ['apikey' => $cfg['apikey'], 'Content-Type' => 'application/json'];

        try {
            // 1. Crear instancia en Evolution API v2
            $respCreate = Http::withoutVerifying()
                ->withHeaders($headers)
                ->timeout(15)
                ->post("{$cfg['base']}/instance/create", [
                    'instanceName' => $instancia,
                    'qrcode'       => true,
                    'integration'  => 'WHATSAPP-BAILEYS',
                ]);

            $dataCreate = $respCreate->json() ?? [];
            $base64     = $dataCreate['qrcode']['base64'] ?? ($dataCreate['base64'] ?? null);

            // 2. Si no vino en create, esperar 2s y consultar /instance/connect
            if (!$base64) {
                sleep(2);
                $respConnect = Http::withoutVerifying()
                    ->withHeaders($headers)
                    ->timeout(15)
                    ->get("{$cfg['base']}/instance/connect/{$instancia}");

                $dataConnect = $respConnect->json() ?? [];
                $base64      = $dataConnect['base64'] ?? ($dataConnect['qrcode']['base64'] ?? null);

                // Segundo reintento rápido si Baileys aún estaba generando el PNG
                if (!$base64 && ($dataConnect['count'] ?? 0) === 0) {
                    sleep(2);
                    $respConnect = Http::withoutVerifying()
                        ->withHeaders($headers)
                        ->timeout(15)
                        ->get("{$cfg['base']}/instance/connect/{$instancia}");

                    $dataConnect = $respConnect->json() ?? [];
                    $base64      = $dataConnect['base64'] ?? ($dataConnect['qrcode']['base64'] ?? null);
                }

                $state = $dataConnect['instance']['state'] ?? ($dataConnect['state'] ?? '');
                if ($state === 'open') {
                    DB::table('tienda')->where('idTienda', $fkTienda)->update(['whatsapp_instancia' => $instancia, 'updated_at' => now()]);
                    return response()->json(['status' => 'connected', 'instancia' => $instancia]);
                }

                if (!$base64) {
                    $detalleError = $dataConnect['message'] ?? ($dataCreate['message'] ?? ('HTTP ' . $respConnect->status()));
                    if (is_array($detalleError)) {
                        $detalleError = json_encode($detalleError);
                    }
                    return response()->json([
                        'status'  => 'error',
                        'message' => "Evolution API respondió: {$detalleError}",
                    ]);
                }
            }

            DB::table('tienda')
                ->where('idTienda', $fkTienda)
                ->update(['whatsapp_instancia' => $instancia, 'updated_at' => now()]);

            if (!str_starts_with($base64, 'data:image')) {
                $base64 = 'data:image/png;base64,' . $base64;
            }

            return response()->json([
                'status'    => 'qr',
                'instancia' => $instancia,
                'qrcode'    => $base64,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => 'Error de conexión: ' . $e->getMessage()], 500);
        }
    }

    public function verificarEstado(Request $request)
    {
        $fkTienda  = $this->resolverTiendaId($request);
        $tienda    = DB::table('tienda')->where('idTienda', $fkTienda)->first();
        $instancia = ($tienda && !empty($tienda->whatsapp_instancia))
            ? $tienda->whatsapp_instancia
            : "tienda_{$fkTienda}";

        $cfg = $this->getGatewayConfig();

        try {
            $resp = Http::withoutVerifying()
                ->withHeaders(['apikey' => $cfg['apikey']])
                ->timeout(10)
                ->get("{$cfg['base']}/instance/connectionState/{$instancia}");

            $data  = $resp->json() ?? [];
            $state = $data['instance']['state'] ?? ($data['state'] ?? 'close');

            return response()->json([
                'status'    => 'ok',
                'state'     => $state,
                'instancia' => $instancia,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'state' => 'close']);
        }
    }

    public function desconectar(Request $request)
    {
        $fkTienda  = $this->resolverTiendaId($request);
        $tienda    = DB::table('tienda')->where('idTienda', $fkTienda)->first();
        $instancia = ($tienda && !empty($tienda->whatsapp_instancia))
            ? $tienda->whatsapp_instancia
            : "tienda_{$fkTienda}";

        $cfg = $this->getGatewayConfig();

        try {
            Http::withoutVerifying()
                ->withHeaders(['apikey' => $cfg['apikey']])
                ->timeout(10)
                ->delete("{$cfg['base']}/instance/logout/{$instancia}");

            return back()->with('success', 'Sesión de WhatsApp cerrada correctamente.');
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo cerrar la sesión: ' . $e->getMessage());
        }
    }
}
