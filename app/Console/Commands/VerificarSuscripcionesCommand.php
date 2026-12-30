<?php

namespace App\Console\Commands;

use App\Services\SuscripcionWhatsappService;
use App\Services\WhatsappNotificacionService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerificarSuscripcionesCommand extends Command
{
    protected $signature   = 'suscripciones:verificar-diario';
    protected $description = 'Envía recordatorios diarios de suscripción (Estatus I) y bloquea tiendas vencidas (Estatus B) al pasar los 7 días.';

    public function handle(): int
    {
        $hoy    = Carbon::today();
        $subWa  = new SuscripcionWhatsappService();
        $waBase = new WhatsappNotificacionService();

        // 1. Revisar tiendas en Período de Prueba (Trial) que ya vencieron hoy
        $trialsVencidos = DB::table('tienda')
            ->where('EstatusContable', 'A')
            ->where('es_trial', true)
            ->whereNotNull('trial_hasta')
            ->whereDate('trial_hasta', '<', $hoy->toDateString())
            ->get();

        $tc = (float) (DB::table('saas_configuracion')->value('tipo_cambio_usd') ?? 7.78);

        foreach ($trialsVencidos as $tienda) {
            $anio = (int) $hoy->format('Y');
            $mes  = (int) $hoy->format('n');

            $netoUsd = max(
                0,
                (float) ($tienda->tarifa_mensual_usd ?? 0)
                + (float) ($tienda->costo_nube_usd ?? 0)
                - (float) ($tienda->descuento_usd ?? 0)
            );

            $montoGtq = $netoUsd > 0
                ? round($netoUsd * $tc, 2)
                : round((float) ($tienda->tarifa_mensual ?? 150.00), 2);

            $fechaLimite = $hoy->copy()->addDays(7)->toDateString();
            $periodoIni  = $hoy->copy()->startOfMonth()->toDateString();
            $periodoFin  = $hoy->copy()->endOfMonth()->toDateString();

            DB::table('tienda')->where('idTienda', $tienda->idTienda)->update([
                'EstatusContable' => 'I',
                'es_trial'        => false,
                'tarifa_mensual'  => $montoGtq,
                'updated_at'      => now(),
            ]);

            DB::table('suscripciones_pagos')->updateOrInsert(
                ['fkTienda' => $tienda->idTienda, 'anio' => $anio, 'mes' => $mes],
                [
                    'monto_cobrado'       => $montoGtq,
                    'fecha_inicio_conteo' => $hoy->toDateString(),
                    'fecha_limite_pago'   => $fechaLimite,
                    'periodo_inicio'      => $periodoIni,
                    'periodo_fin'         => $periodoFin,
                    'estatus'             => 'PENDIENTE',
                    'updated_at'          => now(),
                    'created_at'          => now(),
                ]
            );

            $suscripcion = DB::table('suscripciones_pagos')
                ->where('fkTienda', $tienda->idTienda)
                ->where('anio', $anio)
                ->where('mes', $mes)
                ->first();

            if ($suscripcion) {
                $pdfPath = $subWa->generarPdfCobro($tienda, $suscripcion);
                $subWa->enviarAvisoCobroWhatsapp($tienda, $suscripcion, $pdfPath, 7);
            }
        }

        // 2. Buscar tiendas en estado 'I' (Inicia conteo de 7 días)
        $tiendasEnConteo = DB::table('tienda')
            ->where('EstatusContable', 'I')
            ->get();

        foreach ($tiendasEnConteo as $tienda) {
            $suscripcion = DB::table('suscripciones_pagos')
                ->where('fkTienda', $tienda->idTienda)
                ->whereIn('estatus', ['PENDIENTE', 'RECHAZADO'])
                ->orderByDesc('id')
                ->first();

            if (!$suscripcion) {
                continue;
            }

            $limite = Carbon::parse($suscripcion->fecha_limite_pago)->startOfDay();

            if ($hoy->gt($limite)) {
                DB::table('tienda')
                    ->where('idTienda', $tienda->idTienda)
                    ->update(['EstatusContable' => 'B', 'updated_at' => now()]);

                foreach ($waBase->obtenerTelefonosGerencialesTienda((int) $tienda->idTienda) as $telGerente) {
                    $waBase->enviarMensajeTexto(
                        $telGerente,
                        "🔒 *Sistema Bloqueado por Falta de Pago - {$tienda->Nombre}*\n\nEstimado Gerente, han transcurrido los 7 días de plazo para el pago de su suscripción (Q " . number_format($suscripcion->monto_cobrado, 2) . "). Ingrese al sistema y suba su comprobante de depósito para reactivar su cuenta.",
                        (int) $tienda->idTienda,
                        true
                    );
                }
            } else {
                $diasRestantes = max(1, (int) $hoy->diffInDays($limite));
                $subWa->enviarRecordatorioDiario($tienda, $suscripcion, $diasRestantes);
            }
        }

        $this->info('Verificación diaria de suscripciones completada.');
        return self::SUCCESS;
    }
}
