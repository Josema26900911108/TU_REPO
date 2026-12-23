<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comprobante {{ $liquidacion->codigo_liquidacion }}</title>
    <style>
        @page { margin: 20px 25px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        table { width: 100%; border-collapse: collapse; }
        .header-box { border-bottom: 2px solid #1e3a5f; padding-bottom: 8px; margin-bottom: 12px; }
        .card-box { border: 1px solid #cbd5e1; background-color: #f8fafc; padding: 8px; border-radius: 4px; margin-bottom: 12px; }
        .tabla-detalle th { background-color: #1e3a5f; color: #ffffff; padding: 6px; text-align: left; font-size: 9px; }
        .tabla-detalle td { border-bottom: 1px solid #e2e8f0; padding: 5px 6px; font-size: 9px; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .hab { color: #15803d; font-weight: bold; }
        .desc { color: #b91c1c; font-weight: bold; }
        .total-row td { background-color: #e2e8f0; font-weight: bold; font-size: 10px; padding: 7px 6px; }
        .foto-tec { width: 70px; height: 70px; border: 1px solid #94a3b8; border-radius: 4px; }
        .firma-img { max-height: 60px; max-width: 170px; }
    </style>
</head>
<body>

    <div class="header-box">
        <table>
            <tr>
                <td style="width: 22%;">
                    @if(!empty($logoTiendaBase64))
                        <img src="{{ $logoTiendaBase64 }}" style="max-height: 65px; max-width: 130px;">
                    @endif
                </td>
                <td style="width: 48%;">
                    <div style="font-size: 13px; font-weight: bold; color: #1e3a5f;">{{ $tienda->Nombre ?? 'ORGANIZACIÓN' }}</div>
                    <div>NIT: {{ $tienda->nit ?? 'N/A' }}</div>
                    <div>{{ $tienda->Direccion ?? '' }}</div>
                    <div>{{ $tienda->municipio ?? '' }}{{ !empty($tienda->departamento) ? ', ' . $tienda->departamento : '' }} | Tel: {{ $tienda->Telefono ?? '' }}</div>
                </td>
                <td style="width: 30%; text-align: right;">
                    <div style="border: 1px solid #1e3a5f; padding: 6px; background: #f1f5f9;">
                        <div style="font-weight: bold; font-size: 10px;">COMPROBANTE DE PAGO</div>
                        <div style="color: #b91c1c; font-weight: bold; font-size: 11px;">{{ $liquidacion->codigo_liquidacion }}</div>
                        <div>Folio Contable: <strong>{{ $liquidacion->fkFolio ? '#' . $liquidacion->fkFolio : 'Pendiente' }}</strong></div>
                        <div>Estado: <strong>{{ $liquidacion->estatus === 'PG' ? 'PAGADO' : ($liquidacion->estatus === 'AP' ? 'ACEPTADO' : 'PENDIENTE FIRMA') }}</strong></div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="card-box">
        <table>
            <tr>
                @if(!empty($fotoTecnicoBase64))
                    <td style="width: 80px;">
                        <img src="{{ $fotoTecnicoBase64 }}" class="foto-tec">
                    </td>
                @endif
                <td>
                    <div><strong>Técnico:</strong> {{ $liquidacion->tecnico_nombre }} ({{ $liquidacion->tecnico_codigo }})</div>
                    <div><strong>DPI / Documento:</strong> {{ $liquidacion->tecnico_dpi ?? 'N/A' }} | <strong>Teléfono:</strong> {{ $liquidacion->tecnico_telefono ?? 'N/A' }}</div>
                    <div><strong>Especialidad:</strong> {{ $liquidacion->tecnico_especialidad ?? 'Instalaciones / Soporte' }}</div>
                    <div><strong>Fecha Emisión:</strong> {{ \Carbon\Carbon::parse($liquidacion->created_at)->format('d/m/Y H:i') }}</div>
                    <div><strong>Aceptación Digital:</strong> {{ $liquidacion->fecha_aceptacion ? \Carbon\Carbon::parse($liquidacion->fecha_aceptacion)->format('d/m/Y H:i') : 'Pendiente de aceptación' }}
                        @if(!empty($liquidacion->observaciones))
    <div><strong>Observaciones / Concepto:</strong> {{ $liquidacion->observaciones }}</div>
@endif

                        @if(!empty($liquidacion->ip_aceptacion)) (IP: {{ $liquidacion->ip_aceptacion }}) @endif
                    </div>
                </td>

            </tr>
        </table>
    </div>

    <table class="tabla-detalle" style="margin-bottom: 14px;">
        <thead>
            <tr>
                <th style="width: 14%;">Orden</th>
                <th style="width: 13%;">SKU</th>
                <th style="width: 41%;">Descripción</th>
                <th style="width: 12%;">Tipo</th>
                <th class="text-right" style="width: 8%;">Cant.</th>
                <th class="text-right" style="width: 12%;">Monto (Q)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($detalles as $item)
                <tr>
                    <td>{{ $item->Orden }}</td>
                    <td>{{ $item->SKU }}</td>
                    <td>
                        {{ $item->Descripcion }}
                        @if(!empty($item->OBS))
                            <br><span style="color:#64748b; font-size:8px;">{{ $item->OBS }}</span>
                        @endif
                    </td>
                    <td class="{{ strtoupper($item->Naturaleza) === 'H' ? 'hab' : 'desc' }}">
                        {{ strtoupper($item->Naturaleza) === 'H' ? 'ABONO (H)' : 'DESCUENTO (D)' }}
                    </td>
                    <td class="text-right">{{ number_format($item->Cantidad, 2) }}</td>
                    <td class="text-right">{{ strtoupper($item->Naturaleza) === 'D' ? '-' : '' }}{{ number_format($item->COSTOPAGO, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="text-right"><strong>Total Haberes (H):</strong></td>
                <td class="text-right">Q {{ number_format($liquidacion->total_haberes, 2) }}</td>
            </tr>
            <tr>
                <td colspan="5" class="text-right"><strong>Total Descuentos (D):</strong></td>
                <td class="text-right">- Q {{ number_format($liquidacion->total_descuentos, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="5" class="text-right">TOTAL NETO LIQUIDADO AL TÉCNICO:</td>
                <td class="text-right">Q {{ number_format($liquidacion->total_neto, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @if(isset($asientoContable) && $asientoContable->isNotEmpty())
        <table class="tabla-detalle" style="margin-bottom: 18px;">
            <thead>
                <tr>
                    <th colspan="3">Póliza Contable Generada ({{ $liquidacion->folio_cabecera }})</th>
                </tr>
                <tr>
                    <th>Cuenta Contable</th>
                    <th>Naturaleza</th>
                    <th class="text-right">Monto (Q)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($asientoContable as $asiento)
                    <tr>
                        <td>{{ $asiento->cuenta }}</td>
                        <td>{{ $asiento->Naturaleza === 'D' ? 'DEBE (D)' : 'HABER (H)' }}</td>
                        <td class="text-right">Q {{ number_format($asiento->Monto, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table style="margin-top: 35px;">
        <tr>
            <td class="text-center" style="width: 50%;">
                @if(!empty($firmaRep))
                    <img src="{{ $firmaRep }}" class="firma-img"><br>
                @else
                    <div style="height: 55px;"></div>
                @endif
                ______________________________________<br>
                <strong>{{ $tienda->representante ?? 'Administración / Empresa' }}</strong><br>
                Autorizado por Organización
            </td>
            <td class="text-center" style="width: 50%;">
                @if(!empty($firmaTecnico) && in_array($liquidacion->estatus, ['AP', 'PG'], true))
                    <img src="{{ $firmaTecnico }}" class="firma-img"><br>
                @else
                    <div style="height: 55px; color: #94a3b8; padding-top: 20px;">[Pendiente aceptación del técnico]</div>
                @endif
                ______________________________________<br>
                <strong>{{ $liquidacion->tecnico_nombre }}</strong><br>
                DPI: {{ $liquidacion->tecnico_dpi ?? 'N/A' }} | Código: {{ $liquidacion->tecnico_codigo }}
            </td>

        </tr>
    </table>

</body>
</html>
