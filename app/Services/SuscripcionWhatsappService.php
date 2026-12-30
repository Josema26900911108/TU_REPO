<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SuscripcionWhatsappService
{
    protected WhatsappNotificacionService $wa;

    public function __construct()
    {
        $this->wa = new WhatsappNotificacionService();
    }

    public function generarPdfCobro(object $tienda, object $suscripcion): string
    {
        $pdf = Pdf::loadView('suscripciones.pdf_orden_cobro', [
            'tienda'      => $tienda,
            'suscripcion' => $suscripcion,
        ]);

        $rutaRelativa = "suscripciones/ordenes/Orden_Cobro_{$tienda->idTienda}_{$suscripcion->anio}_{$suscripcion->mes}.pdf";
        Storage::disk('public')->put($rutaRelativa, $pdf->output());

        DB::table('suscripciones_pagos')
            ->where('id', $suscripcion->id)
            ->update(['pdf_cobro_path' => $rutaRelativa, 'updated_at' => now()]);

        return Storage::disk('public')->path($rutaRelativa);
    }

    /**
     * Envía aviso de cobro y PDF únicamente a los usuarios Gerenciales de la tienda
     */
    public function enviarAvisoCobroWhatsapp(object $tienda, object $suscripcion, string $pdfAbsolutePath, int $diasRestantes = 7): bool
    {
        $destinatarios = $this->wa->obtenerTelefonosGerencialesTienda((int) $tienda->idTienda);
        if (empty($destinatarios)) {
            return false;
        }

        $mesNombre   = $this->nombreMes((int) $suscripcion->mes);
        $monto       = number_format((float) $suscripcion->monto_cobrado, 2);
        $fechaLimite = Carbon::parse($suscripcion->fecha_limite_pago)->format('d/m/Y');

        $mensaje = "📄 *ORDEN DE COBRO - SUSCRIPCIÓN MENSUAL*\n\n"
                 . "Estimado Gerente de *{$tienda->Nombre}*,\n"
                 . "Se ha emitido su cobro correspondiente a *{$mesNombre} {$suscripcion->anio}*.\n\n"
                 . "💰 *Monto a pagar:* Q {$monto}\n"
                 . "📅 *Fecha límite:* {$fechaLimite} (Quedan *{$diasRestantes} días*)\n\n"
                 . "Por favor realiza tu depósito y sube el comprobante en la sección *Mi Suscripción* del sistema para evitar la suspensión automática del servicio.";

        $algunoEnviado = false;

        foreach ($destinatarios as $telefonoDestino) {
            $envioTexto = $this->wa->enviarMensajeTexto($telefonoDestino, $mensaje, (int) $tienda->idTienda, true);
            $envioPdf   = $this->enviarDocumentoPdf($telefonoDestino, $pdfAbsolutePath, "Orden_Cobro_{$mesNombre}_{$suscripcion->anio}.pdf", (int) $tienda->idTienda);

            if ($envioTexto || $envioPdf) {
                $algunoEnviado = true;
            }
        }

        return $algunoEnviado;
    }

    /**
     * Recordatorio diario únicamente a los usuarios Gerenciales mientras EstatusContable === 'I'
     */
    public function enviarRecordatorioDiario(object $tienda, object $suscripcion, int $diasRestantes): bool
    {
        $destinatarios = $this->wa->obtenerTelefonosGerencialesTienda((int) $tienda->idTienda);
        if (empty($destinatarios)) {
            return false;
        }

        $monto       = number_format((float) $suscripcion->monto_cobrado, 2);
        $fechaLimite = Carbon::parse($suscripcion->fecha_limite_pago)->format('d/m/Y');

        $mensaje = "⏳ *RECORDATORIO DE SUSCRIPCIÓN - {$tienda->Nombre}*\n\n"
                 . "Estimado Gerente, le recordamos que tiene pendiente el pago de su suscripción mensual por *Q {$monto}*.\n"
                 . "⚠️ *Te quedan {$diasRestantes} día(s)* (Vence el *{$fechaLimite}*).\n\n"
                 . "Si al finalizar el plazo no se ha registrado su comprobante, el sistema pasará automáticamente a estado *Bloqueado (B)*.";

        $algunoEnviado = false;
        foreach ($destinatarios as $telefonoDestino) {
            if ($this->wa->enviarMensajeTexto($telefonoDestino, $mensaje, (int) $tienda->idTienda, true)) {
                $algunoEnviado = true;
            }
        }

        return $algunoEnviado;
    }

    protected function enviarDocumentoPdf(string $telefonoDestino, string $pdfAbsolutePath, string $fileName, int $fkTienda): bool
    {
        if (!file_exists($pdfAbsolutePath) || !filter_var(env('WHATSAPP_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
            return false;
        }

        $ctx    = $this->wa->resolverContextoWhatsapp($fkTienda, true);
        $base64 = base64_encode(file_get_contents($pdfAbsolutePath));
        $host   = 'https://pv-codeerp.' . 'duckdns.org';

        try {
            $resp = Http::withoutVerifying()
                ->withHeaders([
                    'X-Api-Key'    => $ctx['apikey'],
                    'Content-Type' => 'application/json',
                ])
                ->timeout(20)
                ->post("{$host}/evolution/api/sendFile", [
                    'session' => 'default',
                    'chatId'  => "{$telefonoDestino}@c.us",
                    'file'    => [
                        'mimetype' => 'application/pdf',
                        'filename' => $fileName,
                        'data'     => $base64,
                    ],
                ]);

            return $resp->successful();
        } catch (\Throwable $e) {
            Log::warning("No se pudo adjuntar PDF de suscripción a {$telefonoDestino}: " . $e->getMessage());
            return false;
        }
    }

    private function nombreMes(int $mes): string
    {
        return [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ][$mes] ?? 'Mes';
    }
}
