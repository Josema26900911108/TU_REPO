<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TipoCambioBanruralService
{
    /**
     * Consulta la tasa de Venta de Banca Virtual / App de Banrural y actualiza saas_configuracion.
     */
    public function sincronizar(): array
    {
        $tasaDetectada = $this->consultarWebBanrural();
        $fuente        = 'Banrural Banca Virtual / App';

        // Respaldo oficial Banguat si Banrural bloquea scraping por Cloudflare
        if (!$tasaDetectada) {
            $refBanguat = $this->consultarWebServiceBanguat();
            if ($refBanguat) {
                $tasaDetectada = round($refBanguat + 0.12, 2);
                $fuente        = 'Referencia Banguat + Margen Bancario';
            }
        }

        if (!$tasaDetectada || $tasaDetectada <= 0) {
            return [
                'ok'      => false,
                'message' => 'No se pudo obtener el tipo de cambio automáticamente. Ingrésalo manualmente.',
            ];
        }

        $cfg = DB::table('saas_configuracion')->first();
        $datos = [
            'tipo_cambio_usd'      => $tasaDetectada,
            'moneda_local_codigo'  => 'GTQ',
            'moneda_local_simbolo' => 'Q',
            'updated_at'           => now(),
        ];

        if ($cfg) {
            DB::table('saas_configuracion')->where('id', $cfg->id)->update($datos);
        } else {
            $datos['created_at'] = now();
            DB::table('saas_configuracion')->insert($datos);
        }

        return [
            'ok'      => true,
            'tasa'    => $tasaDetectada,
            'fuente'  => $fuente,
            'message' => "Tipo de cambio actualizado a Q " . number_format($tasaDetectada, 2) . " ({$fuente}).",
        ];
    }

    private function consultarWebBanrural(): ?float
    {
        try {
            $resp = Http::withoutVerifying()
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36',
                    'Accept'     => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                ])
                ->timeout(10)
                ->get('https://banrural.com.gt');

            if (!$resp->successful()) {
                return null;
            }

            $html = strip_tags($resp->body());

            if (preg_match('/Banca\s+Virtual.{0,250}?(7\.\d{2}).{0,100}?(7\.\d{2})/is', $html, $m)) {
                return max((float) $m[1], (float) $m[2]);
            }
        } catch (\Throwable $e) {
            Log::warning('Banrural web no accesible directamente: ' . $e->getMessage());
        }

        return null;
    }

    private function consultarWebServiceBanguat(): ?float
    {
        try {
            $w3Base    = 'http://www.' . 'w3.org/';
            $soapEnv   = 'http://schemas.' . 'xmlsoap.org/soap/envelope/';
            $nsBanguat = 'http://www.' . 'banguat.gob.gt/variables/ws/';
            $endpoint  = 'https://www.' . 'banguat.gob.gt/variables/ws/TipoCambio.asmx';

            $xml = '<?xml version="1.0" encoding="utf-8"?>'
                 . '<soap:Envelope xmlns:xsi="' . $w3Base . '2001/XMLSchema-instance" '
                 . 'xmlns:xsd="' . $w3Base . '2001/XMLSchema" '
                 . 'xmlns:soap="' . $soapEnv . '">'
                 . '<soap:Body>'
                 . '<TipoCambioDia xmlns="' . $nsBanguat . '" />'
                 . '</soap:Body>'
                 . '</soap:Envelope>';

            $resp = Http::withoutVerifying()
                ->withHeaders([
                    'Content-Type' => 'text/xml; charset=utf-8',
                    'SOAPAction'   => '"' . $nsBanguat . 'TipoCambioDia"',
                ])
                ->timeout(12)
                ->withBody($xml, 'text/xml; charset=utf-8')
                ->post($endpoint);

            if ($resp->successful() && preg_match('/<referencia>([0-9.]+)<\/referencia>/i', $resp->body(), $m)) {
                return round((float) $m[1], 2);
            }
        } catch (\Throwable $e) {
            Log::warning('Error consultando Banguat WS: ' . $e->getMessage());
        }

        return null;
    }


}
