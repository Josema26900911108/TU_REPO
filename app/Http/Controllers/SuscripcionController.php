<?php

namespace App\Http\Controllers;

use App\Services\SuscripcionWhatsappService;
use App\Services\WhatsappNotificacionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SuscripcionController extends Controller
{
    public function clienteIndex()
    {
        $fkTienda = (int) session('user_fkTienda');
        $tienda   = DB::table('tienda')->where('idTienda', $fkTienda)->first();

        $suscripcionActual = DB::table('suscripciones_pagos')
            ->where('fkTienda', $fkTienda)
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->first();

        $historial = DB::table('suscripciones_pagos')
            ->where('fkTienda', $fkTienda)
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->get();

        $diasRestantes = null;
        if ($suscripcionActual && in_array($suscripcionActual->estatus, ['PENDIENTE', 'RECHAZADO'])) {
            $diasRestantes = max(0, (int) Carbon::today()->diffInDays(Carbon::parse($suscripcionActual->fecha_limite_pago), false));
        }

        return view('suscripciones.cliente', compact('tienda', 'suscripcionActual', 'historial', 'diasRestantes'));
    }

    public function subirComprobante(Request $request)
    {
        $request->validate([
            'suscripcion_id'    => 'required|integer|exists:suscripciones_pagos,id',
            'referencia_boleta' => 'required|string|max:100',
            'comprobante'       => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $fkTienda = (int) session('user_fkTienda');
        $pago     = DB::table('suscripciones_pagos')
            ->where('id', $request->suscripcion_id)
            ->where('fkTienda', $fkTienda)
            ->first();

        abort_if(!$pago, 404);

        if (!empty($pago->comprobante_path) && Storage::disk('public')->exists($pago->comprobante_path)) {
            Storage::disk('public')->delete($pago->comprobante_path);
        }

        $ruta = $request->file('comprobante')->store("suscripciones/comprobantes/tienda_{$fkTienda}", 'public');

        DB::table('suscripciones_pagos')
            ->where('id', $pago->id)
            ->update([
                'referencia_boleta' => trim($request->referencia_boleta),
                'comprobante_path'  => $ruta,
                'estatus'           => 'EN_REVISION',
                'observacion_admin' => null,
                'updated_at'        => now(),
            ]);

        return back()->with('success', 'Comprobante enviado correctamente. El administrador validará tu pago para activar tu licencia.');
    }

    public function descargarPdfCobro($id)
    {
        $pago = DB::table('suscripciones_pagos')->where('id', $id)->first();
        abort_if(!$pago, 404);

        $tienda = DB::table('tienda')->where('idTienda', $pago->fkTienda)->first();
        abort_if(!$tienda, 404);

        if (empty($pago->pdf_cobro_path) || !Storage::disk('public')->exists($pago->pdf_cobro_path)) {
            $ruta = (new SuscripcionWhatsappService())->generarPdfCobro($tienda, $pago);
        } else {
            $ruta = $pago->pdf_cobro_path;
        }

        return Storage::disk('public')->download($ruta);
    }

    public function adminIndex(Request $request)
    {
        $mes  = (int) $request->input('mes', date('n'));
        $anio = (int) $request->input('anio', date('Y'));

        $saasConfig = DB::table('saas_configuracion')->first();

        $tiendas = DB::table('tienda as t')
            ->leftJoin('suscripciones_pagos as sp', function ($join) use ($anio, $mes) {
                $join->on('sp.fkTienda', '=', 't.idTienda')
                     ->where('sp.anio', '=', $anio)
                     ->where('sp.mes', '=', $mes);
            })
            ->where('t.idTienda', '!=', 2)
            ->select(
                't.idTienda',
                't.Nombre',
                't.Telefono',
                't.EstatusContable',
                't.licencia_valida_hasta',
                't.tarifa_mensual',
                't.tarifa_mensual_usd',
                't.costo_nube_usd',
                't.descuento_usd',
                't.es_trial',
                't.trial_hasta',
                't.trial_utilizado',
                'sp.id as suscripcion_id',
                'sp.monto_cobrado',
                'sp.fecha_limite_pago',
                'sp.estatus as estatus_pago',
                'sp.referencia_boleta',
                'sp.comprobante_path'
            )
            ->orderBy('t.Nombre')
            ->get();

        return view('suscripciones.admin', compact('tiendas', 'mes', 'anio', 'saasConfig'));
    }

    public function emitirCobro(Request $request)
    {
        $request->validate([
            'fkTienda'       => 'required|integer|exists:tienda,idTienda',
            'anio'           => 'required|integer|min:2024|max:2100',
            'mes'            => 'required|integer|min:1|max:12',
            'monto_cobrado'  => 'required|numeric|min:0',
            'costo_nube_usd' => 'nullable|numeric|min:0',
            'descuento_usd'  => 'nullable|numeric|min:0',
        ]);

        $fkTienda     = (int) $request->fkTienda;
        $anio         = (int) $request->anio;
        $mes          = (int) $request->mes;
        $montoCobrado = round((float) $request->monto_cobrado, 2);
        $costoNubeUsd = round((float) ($request->costo_nube_usd ?? 0), 2);
        $descuentoUsd = round((float) ($request->descuento_usd ?? 0), 2);

        $tienda = DB::table('tienda')->where('idTienda', $fkTienda)->first();
        abort_if(!$tienda, 404);

        $hoy         = \Carbon\Carbon::today();
        $fechaLimite = $hoy->copy()->addDays(7)->toDateString();
        $periodoIni  = \Carbon\Carbon::create($anio, $mes, 1)->startOfMonth()->toDateString();
        $periodoFin  = \Carbon\Carbon::create($anio, $mes, 1)->endOfMonth()->toDateString();

        DB::table('tienda')->where('idTienda', $fkTienda)->update([
            'EstatusContable' => 'I',
            'es_trial'        => false,
            'tarifa_mensual'  => $montoCobrado,
            'costo_nube_usd'  => $costoNubeUsd,
            'descuento_usd'   => $descuentoUsd,
            'updated_at'      => now(),
        ]);

        $datosPago = [
            'monto_cobrado'       => $montoCobrado,
            'fecha_inicio_conteo' => $hoy->toDateString(),
            'fecha_limite_pago'   => $fechaLimite,
            'periodo_inicio'      => $periodoIni,
            'periodo_fin'         => $periodoFin,
            'estatus'             => 'PENDIENTE',
            'updated_at'          => now(),
            'created_at'          => now(),
        ];

        if (\Illuminate\Support\Facades\Schema::hasColumn('suscripciones_pagos', 'descuento_usd')) {
            $datosPago['descuento_usd'] = $descuentoUsd;
        }

        DB::table('suscripciones_pagos')->updateOrInsert(
            ['fkTienda' => $fkTienda, 'anio' => $anio, 'mes' => $mes],
            $datosPago
        );

        $suscripcion = DB::table('suscripciones_pagos')
            ->where('fkTienda', $fkTienda)
            ->where('anio', $anio)
            ->where('mes', $mes)
            ->first();

        $subWa   = new \App\Services\SuscripcionWhatsappService();
        $pdfPath = $subWa->generarPdfCobro($tienda, $suscripcion);
        $enviado = $subWa->enviarAvisoCobroWhatsapp($tienda, $suscripcion, $pdfPath, 7);

        return back()->with(
            $enviado ? 'success' : 'warning',
            $enviado
                ? "Cobro emitido por Q " . number_format($montoCobrado, 2) . " para {$tienda->Nombre} (Estatus I) y orden PDF enviada por WhatsApp."
                : "Cobro registrado (Estatus I), pero no se pudo enviar el WhatsApp a {$tienda->Nombre}. Verifica su teléfono."
        );
    }

    public function validarPago(Request $request, $id)
    {
        $request->validate([
            'accion'            => 'required|in:APROBAR,RECHAZAR',
            'observacion_admin' => 'nullable|string|max:500',
        ]);

        $pago = DB::table('suscripciones_pagos')->where('id', $id)->first();
        abort_if(!$pago, 404);

        $tienda = DB::table('tienda')->where('idTienda', $pago->fkTienda)->first();
        abort_if(!$tienda, 404);

        $waBase = new WhatsappNotificacionService();
        $tel    = $waBase->formatearTelefonoGT($tienda->Telefono ?? '');

        if ($request->accion === 'APROBAR') {
            $periodoIni = Carbon::create($pago->anio, $pago->mes, 1)->startOfMonth()->toDateString();
            $periodoFin = Carbon::create($pago->anio, $pago->mes, 1)->endOfMonth()->toDateString();

            DB::table('suscripciones_pagos')
                ->where('id', $pago->id)
                ->update([
                    'estatus'           => 'APROBADO',
                    'periodo_inicio'    => $periodoIni,
                    'periodo_fin'       => $periodoFin,
                    'observacion_admin' => $request->observacion_admin,
                    'validado_por'      => Auth::id(),
                    'validado_el'       => now(),
                    'updated_at'        => now(),
                ]);

            DB::table('tienda')
                ->where('idTienda', $tienda->idTienda)
                ->update([
                    'EstatusContable'       => 'A',
                    'licencia_valida_hasta' => $periodoFin,
                    'updated_at'            => now(),
                ]);

            if (!empty($tel)) {
                $waBase->enviarMensajeTexto(
                    $tel,
                    "✅ *Pago Aprobado - {$tienda->Nombre}*\n\nTu pago de *Q " . number_format($pago->monto_cobrado, 2) . "* fue validado con éxito. Tu licencia mensual está activa del *" . date('d/m/Y', strtotime($periodoIni)) . " al " . date('d/m/Y', strtotime($periodoFin)) . "*."
                );
            }

            return back()->with('success', "Pago aprobado. {$tienda->Nombre} reactivada ('A') del 1 al último día del mes.");
        }

        DB::table('suscripciones_pagos')
            ->where('id', $pago->id)
            ->update([
                'estatus'           => 'RECHAZADO',
                'observacion_admin' => $request->observacion_admin ?: 'Comprobante inválido o ilegible. Por favor vuelve a subirlo.',
                'validado_por'      => Auth::id(),
                'validado_el'       => now(),
                'updated_at'        => now(),
            ]);

        if (!empty($tel)) {
            $waBase->enviarMensajeTexto(
                $tel,
                "⚠️ *Comprobante Rechazado - {$tienda->Nombre}*\n\nMotivo: " . ($request->observacion_admin ?: 'Comprobante inválido') . ".\nPor favor ingresa a *Mi Suscripción* y vuelve a subir una imagen o PDF válido antes de que venza tu plazo."
            );
        }

        return back()->with('warning', 'Comprobante rechazado y notificación enviada al dueño del negocio.');
    }

    public function cambiarEstatusTienda(Request $request, $idTienda)
    {
        $request->validate(['EstatusContable' => 'required|in:A,I,B,D']);
        DB::table('tienda')->where('idTienda', $idTienda)->update([
            'EstatusContable' => $request->EstatusContable,
            'updated_at'      => now(),
        ]);
        return back()->with('success', 'Estatus de la tienda actualizado.');
    }
    public function asignarTrialNegociado(Request $request, $idTienda)
    {
        $request->validate([
            'dias_trial' => 'required|integer|min:1|max:180',
        ]);

        $tienda = DB::table('tienda')->where('idTienda', $idTienda)->first();
        abort_if(!$tienda, 404);

        // Validar que el trial solo se otorgue una única vez por tienda
        if (!empty($tienda->trial_utilizado) || !empty($tienda->es_trial)) {
            return back()->with('warning', "La tienda {$tienda->Nombre} ya utilizó su período de prueba único.");
        }

        $dias     = (int) $request->dias_trial;
        $fechaFin = Carbon::today()->addDays($dias)->toDateString();

        DB::table('tienda')->where('idTienda', $idTienda)->update([
            'EstatusContable'       => 'A',
            'es_trial'              => true,
            'trial_utilizado'       => true,
            'trial_hasta'           => $fechaFin,
            'licencia_valida_hasta' => $fechaFin,
            'updated_at'            => now(),
        ]);

        $waBase = new WhatsappNotificacionService();
        $tel    = $waBase->formatearTelefonoGT($tienda->Telefono ?? '');
        if (!empty($tel)) {
            $waBase->enviarMensajeTexto(
                $tel,
                "🚀 *Período de Prueba Activado - {$tienda->Nombre}*\n\nSe ha habilitado tu licencia de prueba única por *{$dias} días* (válida hasta el *" . date('d/m/Y', strtotime($fechaFin)) . "*). Puedes personalizar tus módulos en la sección *Mi Suscripción* del sistema.",
                (int) $idTienda,
                true
            );
        }

        return back()->with('success', "Trial único de {$dias} días activado para {$tienda->Nombre} (hasta " . date('d/m/Y', strtotime($fechaFin)) . ").");
    }
public function actualizarTipoCambio(Request $request)
{
    $request->validate([
        'tipo_cambio_usd'      => 'required|numeric|min:0.01|max:50000',
        'moneda_local_codigo'  => 'nullable|string|max:10',
        'moneda_local_simbolo' => 'nullable|string|max:10',
    ]);

    $cfg = DB::table('saas_configuracion')->first();
    $datos = [
        'tipo_cambio_usd'      => round((float) $request->tipo_cambio_usd, 4),
        'moneda_local_codigo'  => strtoupper(trim($request->input('moneda_local_codigo', 'GTQ'))),
        'moneda_local_simbolo' => trim($request->input('moneda_local_simbolo', 'Q')),
        'updated_at'           => now(),
    ];

    if ($cfg) {
        DB::table('saas_configuracion')->where('id', $cfg->id)->update($datos);
    } else {
        $datos['created_at'] = now();
        DB::table('saas_configuracion')->insert($datos);
    }

    return back()->with('success', "Tipo de cambio actualizado a {$datos['moneda_local_simbolo']} " . number_format($datos['tipo_cambio_usd'], 2) . " por $1.00 USD.");
}

public function sincronizarTipoCambioBanrural()
{
    $servicio  = new \App\Services\TipoCambioBanruralService();
    $resultado = $servicio->sincronizar();

    return back()->with(
        $resultado['ok'] ? 'success' : 'warning',
        $resultado['message']
    );
}

}
