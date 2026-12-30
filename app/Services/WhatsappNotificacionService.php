<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WhatsappNotificacionService
{
    public function formatearTelefonoGT(?string $telefono): string
    {
        $soloDigitos = preg_replace('/[^0-9]/', '', (string) $telefono);
        if (empty($soloDigitos)) {
            return '';
        }

        if (strlen($soloDigitos) === 8) {
            return '502' . $soloDigitos;
        }

        if (strlen($soloDigitos) === 11 && str_starts_with($soloDigitos, '502')) {
            return $soloDigitos;
        }

        return $soloDigitos;
    }

    /**
     * Envía un mensaje de texto saliendo desde el WhatsApp de la tienda (o desde la raíz SaaS si $usarRaizSaaS = true)
     */
    public function resolverContextoWhatsapp(?int $fkTienda = null, bool $usarRaizSaaS = false): array
    {
        $hostRaiz  = 'https://pv-codeerp.' . 'duckdns.org';
        $apiKey    = (string) (config('services.whatsapp.apikey') ?: env('WHATSAPP_GATEWAY_APIKEY', 'CodeERP_WA_2026_SecretKey'));
        $adminRaiz = $this->formatearTelefonoGT(env('WHATSAPP_ADMIN_PHONE', '50259202023'));

        $instancia = 'default';
        $telTienda = $adminRaiz;
        $tiendaId  = $fkTienda ?? (int) session('user_fkTienda');

        if ($tiendaId > 0) {
            $tienda = DB::table('tienda')
                ->where('idTienda', $tiendaId)
                ->select('Telefono', 'whatsapp_instancia')
                ->first();

            if ($tienda) {
                $telDb = $this->formatearTelefonoGT($tienda->Telefono ?? '');
                if (!empty($telDb)) {
                    $telTienda = $telDb;
                }

                if (!$usarRaizSaaS && !empty($tienda->whatsapp_instancia)) {
                    $instancia = trim($tienda->whatsapp_instancia);
                }
            }
        }

        return [
            'evolution_endpoint' => "{$hostRaiz}/evolution-v2/message/sendText/{$instancia}",
            'waha_endpoint'      => "{$hostRaiz}/evolution/api/sendText",
            'apikey'             => $apiKey,
            'instancia'          => $instancia,
            'tel_tienda'         => $telTienda,
            'tel_raiz'           => $adminRaiz,
        ];
    }

    public function enviarMensajeTexto(string $numeroDestino, string $mensaje, ?int $fkTienda = null, bool $usarRaizSaaS = false): bool
    {
        if (!filter_var(env('WHATSAPP_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        $ctx     = $this->resolverContextoWhatsapp($fkTienda, $usarRaizSaaS);
        $destino = $this->formatearTelefonoGT($numeroDestino ?: $ctx['tel_tienda']);

        if (empty($destino)) {
            return false;
        }

        try {
            if (!$usarRaizSaaS && $ctx['instancia'] !== 'default') {
                $respEvo = Http::withoutVerifying()
                    ->withHeaders([
                        'apikey'       => $ctx['apikey'],
                        'Content-Type' => 'application/json',
                    ])
                    ->timeout(12)
                    ->post($ctx['evolution_endpoint'], [
                        'number' => $destino,
                        'text'   => $mensaje,
                    ]);

                if ($respEvo->successful()) {
                    return true;
                }
            }

            $respWaha = Http::withoutVerifying()
                ->withHeaders([
                    'X-Api-Key'    => $ctx['apikey'],
                    'Content-Type' => 'application/json',
                ])
                ->timeout(15)
                ->post($ctx['waha_endpoint'], [
                    'session' => 'default',
                    'chatId'  => "{$destino}@c.us",
                    'text'    => $mensaje,
                ]);

            return $respWaha->successful();
        } catch (\Throwable $e) {
            Log::error("Error WhatsApp [{$ctx['instancia']} -> {$destino}]: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Devuelve los teléfonos formateados (502XXXXXXXX) ÚNICAMENTE de los usuarios con perfil Gerencial
     * activos en la tienda. Si ninguno tiene teléfono cargado, usa tienda.Telefono como respaldo.
     */
    public function obtenerTelefonosGerencialesTienda(int $fkTienda): array
    {
        $telefonosFormateados = [];

        if (Schema::hasColumn('users', 'telefono')) {
            $telefonosRaw = DB::table('users as u')
                ->join('usuario_tienda as ut', 'ut.fkUsuario', '=', 'u.id')
                ->join('model_has_roles as mhr', function ($j) {
                    $j->on('mhr.model_id', '=', 'u.id')
                      ->where('mhr.model_type', '=', 'App\\Models\\User');
                })
                ->join('roles as r', function ($j) use ($fkTienda) {
                    $j->on('r.id', '=', 'mhr.role_id')
                      ->where('r.fkTienda', '=', $fkTienda);
                })
                ->where('ut.fkTienda', $fkTienda)
                ->where('ut.Estatus', 'A')
                ->where('u.status', 1)
                ->where(function ($q) {
                    $q->where('r.name', 'LIKE', 'Perfil Gerencial%')
                      ->orWhere('r.name', 'LIKE', 'SuperUsuario Corporativo%')
                      ->orWhere('r.name', 'LIKE', 'administrador%');
                })
                ->whereNotNull('u.telefono')
                ->where('u.telefono', '!=', '')
                ->pluck('u.telefono')
                ->toArray();

            foreach ($telefonosRaw as $tel) {
                $limpio = $this->formatearTelefonoGT($tel);
                if (!empty($limpio)) {
                    $telefonosFormateados[$limpio] = true;
                }
            }
        }

        // Respaldo: si ningún usuario gerencial tiene teléfono aún, usar el teléfono principal de la tienda
        if (empty($telefonosFormateados)) {
            $telTienda    = DB::table('tienda')->where('idTienda', $fkTienda)->value('Telefono');
            $limpioTienda = $this->formatearTelefonoGT((string) $telTienda);
            if (!empty($limpioTienda)) {
                $telefonosFormateados[$limpioTienda] = true;
            }
        }

        return array_keys($telefonosFormateados);
    }

    /**
     * Registra notificación interna y envía alerta WhatsApp EXCLUSIVAMENTE a los usuarios Gerenciales
     */
    public function notificarTienda(int $fkTienda, string $tipo, string $nivel, string $titulo, string $mensaje, ?string $url = null): void
    {
        if (Schema::hasTable('notificaciones_sistema')) {
            $cols    = Schema::getColumnListing('notificaciones_sistema');
            $colTipo = in_array('tipo_alerta', $cols) ? 'tipo_alerta' : (in_array('tipo', $cols) ? 'tipo' : null);

            if ($colTipo) {
                $existeHoy = DB::table('notificaciones_sistema')
                    ->where('fkTienda', $fkTienda)
                    ->where($colTipo, $tipo)
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();

                if ($existeHoy) {
                    return;
                }

                $registro = [
                    'fkTienda'   => $fkTienda,
                    $colTipo     => $tipo,
                    'titulo'     => $titulo,
                    'mensaje'    => $mensaje,
                    'leida'      => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (in_array('nivel', $cols)) {
                    $registro['nivel'] = $nivel;
                }
                if (in_array('url', $cols)) {
                    $registro['url'] = $url;
                }

                DB::table('notificaciones_sistema')->insert($registro);
            }
        }

        $destinatariosGerenciales = $this->obtenerTelefonosGerencialesTienda($fkTienda);
        $textoWa = "*{$titulo}*\n\n{$mensaje}";

        foreach ($destinatariosGerenciales as $telGerente) {
            $this->enviarMensajeTexto($telGerente, $textoWa, $fkTienda, false);
        }
    }

        /**
     * Envía una imagen (URL pública o Base64) con pie de foto y enlace por WhatsApp.
     */
    public function enviarImagenConTexto(string $numeroDestino, string $rutaOUrlImagen, string $caption, ?int $fkTienda = null): bool
    {
        if (!filter_var(env('WHATSAPP_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        $ctx     = $this->resolverContextoWhatsapp($fkTienda, false);
        $destino = $this->formatearTelefonoGT($numeroDestino);

        if (empty($destino) || empty($rutaOUrlImagen)) {
            return false;
        }

        // Convertir archivo local a Base64 puro para que Evolution/WAHA lo envíe sin depender de URL pública
        $mediaBase64 = $rutaOUrlImagen;
        $rutaFisica  = storage_path('app/public/' . ltrim($rutaOUrlImagen, '/'));
        if (file_exists($rutaFisica)) {
            $mediaBase64 = base64_encode(file_get_contents($rutaFisica));
        }

        $hostRaiz         = 'https://pv-codeerp.' . 'duckdns.org';
        $evoMediaEndpoint = "{$hostRaiz}/evolution-v2/message/sendMedia/{$ctx['instancia']}";
        $wahaImgEndpoint  = "{$hostRaiz}/evolution/api/sendImage";

        try {
            if ($ctx['instancia'] !== 'default') {
                $respEvo = Http::withoutVerifying()
                    ->withHeaders([
                        'apikey'       => $ctx['apikey'],
                        'Content-Type' => 'application/json',
                    ])
                    ->timeout(12)
                    ->post($evoMediaEndpoint, [
                        'number'    => $destino,
                        'mediatype' => 'image',
                        'mimetype'  => 'image/png',
                        'fileName'  => 'promocion.png',
                        'caption'   => $caption,
                        'media'     => $mediaBase64,
                    ]);

                if ($respEvo->successful()) {
                    return true;
                }
            }

            $respWaha = Http::withoutVerifying()
                ->withHeaders([
                    'X-Api-Key'    => $ctx['apikey'],
                    'Content-Type' => 'application/json',
                ])
                ->timeout(12)
                ->post($wahaImgEndpoint, [
                    'session' => 'default',
                    'chatId'  => "{$destino}@c.us",
                    'caption' => $caption,
                    'file'    => [
                        'data'     => $mediaBase64,
                        'mimetype' => 'image/png',
                        'filename' => 'promocion.png',
                    ],
                ]);

            return $respWaha->successful();
        } catch (\Throwable $e) {
            Log::error("Error WhatsApp Media [{$ctx['instancia']} -> {$destino}]: " . $e->getMessage());
            return false;
        }
    }


}
