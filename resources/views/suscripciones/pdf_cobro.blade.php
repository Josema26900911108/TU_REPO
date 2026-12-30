<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Orden de Cobro SaaS #{{ $suscripcion->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 25px; }
        .header { border-bottom: 2px solid #0d6efd; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; color: #0d6efd; margin: 0; }
        .subtitle { font-size: 11px; color: #64748b; margin-top: 3px; }
        .box { background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 5px; padding: 10px; margin-bottom: 14px; }
        table.detalle { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.detalle th { background: #0f172a; color: #ffffff; padding: 7px 8px; text-align: left; font-size: 10px; }
        table.detalle td { border-bottom: 1px solid #e2e8f0; padding: 6px 8px; font-size: 10.5px; }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .totales { width: 55%; margin-left: auto; border-collapse: collapse; }
        .totales td { padding: 5px 8px; border-bottom: 1px solid #e2e8f0; }
        .total-final { background: #eff6ff; font-size: 13px; font-weight: bold; color: #0d6efd; border-top: 2px solid #0d6efd; }
        .aviso { margin-top: 18px; padding: 10px; background: #fffbeb; border-left: 4px solid #f59e0b; font-size: 10.5px; }
    </style>
</head>
<body>
    @php
        $itemsContratados = \Illuminate\Support\Facades\DB::table('tienda_suscripcion_items as tsi')
            ->join('saas_planes_nodos as n', 'n.id', '=', 'tsi.nodo_id')
            ->where('tsi.fkTienda', (int) $tienda->idTienda)
            ->select('n.nombre', 'n.tipo_nodo', 'tsi.cantidad', 'tsi.precio_unitario_usd', 'tsi.subtotal_usd')
            ->orderByRaw('n.parent_id IS NOT NULL ASC')
            ->get();

        $saasConfig   = \Illuminate\Support\Facades\DB::table('saas_configuracion')->first();
        $tcAplicado   = (float) ($saasConfig->tipo_cambio_usd ?? 7.78);
        $simboloLocal = $saasConfig->moneda_local_simbolo ?? 'Q';
        $codigoLocal  = $saasConfig->moneda_local_codigo ?? 'GTQ';

        $subtotalPlanUsd = (float) $itemsContratados->sum('subtotal_usd');
        if ($subtotalPlanUsd <= 0) {
            $subtotalPlanUsd = (float) ($tienda->tarifa_mensual_usd ?? 0);
        }
        $costoNubeUsd = (float) ($tienda->costo_nube_usd ?? 0);
        $descuentoUsd = (float) ($suscripcion->descuento_usd ?? $tienda->descuento_usd ?? 0);
        $totalNetoUsd = max(0, $subtotalPlanUsd + $costoNubeUsd - $descuentoUsd);
    @endphp

    <div class="header">
        <p class="title">ORDEN DE COBRO — SUSCRIPCIÓN MENSUAL SAAS</p>
        <p class="subtitle">Documento #{{ str_pad($suscripcion->id, 6, '0', STR_PAD_LEFT) }} | Emitido el {{ \Carbon\Carbon::parse($suscripcion->fecha_inicio_conteo)->format('d/m/Y') }}</p>
    </div>

    <div class="box">
        <table style="width: 100%;">
            <tr>
                <td style="width: 55%;">
                    <strong>Cliente / Empresa:</strong> {{ $tienda->Nombre }}<br>
                    <strong>Teléfono / WhatsApp:</strong> {{ $tienda->Telefono ?: 'N/D' }}
                </td>
                <td style="width: 45%; text-align: right;">
                    <strong>Período Facturado:</strong> 01/{{ str_pad($suscripcion->mes, 2, '0', STR_PAD_LEFT) }}/{{ $suscripcion->anio }} al {{ \Carbon\Carbon::parse($suscripcion->periodo_fin)->format('d/m/Y') }}<br>
                    <strong style="color: #dc2626;">Fecha Límite de Pago:</strong> {{ \Carbon\Carbon::parse($suscripcion->fecha_limite_pago)->format('d/m/Y') }}
                </td>
            </tr>
        </table>
    </div>

    <table class="detalle">
        <thead>
            <tr>
                <th>Servicio / Módulo Contratado</th>
                <th class="text-center">Tipo</th>
                <th class="text-center">Cant.</th>
                <th class="text-end">Tarifa Unit. (USD)</th>
                <th class="text-end">Subtotal (USD)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($itemsContratados as $it)
                <tr>
                    <td>{{ $it->nombre }}</td>
                    <td class="text-center">{{ $it->tipo_nodo }}</td>
                    <td class="text-center">{{ $it->cantidad }}</td>
                    <td class="text-end">${{ number_format($it->precio_unitario_usd, 2) }}</td>
                    <td class="text-end"><strong>${{ number_format($it->subtotal_usd, 2) }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="4">Licencia Mensual de Uso de Plataforma ERP SaaS</td>
                    <td class="text-end"><strong>${{ number_format($subtotalPlanUsd, 2) }}</strong></td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totales">
        <tr>
            <td>Subtotal Plan y Módulos (USD):</td>
            <td class="text-end"><strong>${{ number_format($subtotalPlanUsd, 2) }} USD</strong></td>
        </tr>
        @if($costoNubeUsd > 0)
            <tr>
                <td>Infraestructura y Servidor Nube (USD):</td>
                <td class="text-end">+ ${{ number_format($costoNubeUsd, 2) }} USD</td>
            </tr>
        @endif
        @if($descuentoUsd > 0)
            <tr style="color: #dc2626;">
                <td>Descuento Comercial Otorgado (USD):</td>
                <td class="text-end">- ${{ number_format($descuentoUsd, 2) }} USD</td>
            </tr>
        @endif
        <tr>
            <td><strong>Total Neto en Dólares (USD):</strong></td>
            <td class="text-end"><strong>${{ number_format($totalNetoUsd, 2) }} USD</strong></td>
        </tr>
        <tr>
            <td>Tipo de Cambio Aplicado:</td>
            <td class="text-end">{{ $simboloLocal }} {{ number_format($tcAplicado, 2) }} {{ $codigoLocal }} / $1.00 USD</td>
        </tr>
        <tr class="total-final">
            <td>TOTAL A PAGAR EN MONEDA LOCAL:</td>
            <td class="text-end">{{ $simboloLocal }} {{ number_format($suscripcion->monto_cobrado, 2) }} {{ $codigoLocal }}</td>
        </tr>
    </table>

    <div class="aviso">
        <strong>Instrucciones de Pago:</strong> Realiza tu depósito o transferencia por <strong>{{ $simboloLocal }} {{ number_format($suscripcion->monto_cobrado, 2) }}</strong> antes del <strong>{{ \Carbon\Carbon::parse($suscripcion->fecha_limite_pago)->format('d/m/Y') }}</strong> y sube tu boleta en la sección <em>Mi Suscripción</em> dentro del sistema para mantener tu servicio activo sin interrupciones.
    </div>
</body>
</html>
