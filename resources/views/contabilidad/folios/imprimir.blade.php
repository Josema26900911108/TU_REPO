<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Póliza Contable #{{ $folio->idFolio }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #222; margin: 25px; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 15px; }
        .header h2 { margin: 0; font-size: 18px; }
        .meta { width: 100%; margin-bottom: 15px; }
        .meta td { padding: 4px; }
        table.partidas { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        table.partidas th, table.partidas td { border: 1px solid #444; padding: 6px 8px; }
        table.partidas th { background-color: #f0f0f0; text-align: left; }
        .text-right { text-align: right !important; }
        .firmas { width: 100%; margin-top: 50px; text-align: center; }
        .firmas td { width: 33%; padding-top: 35px; }
        .linea-firma { border-top: 1px solid #000; width: 80%; margin: 0 auto; padding-top: 4px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="no-print" style="margin-bottom: 15px; text-align: right;">
        <button onclick="window.print()">Imprimir Póliza</button>
    </div>

    <div class="header">
        <h2>{{ $tienda->nombre ?? 'EMPRESA' }}</h2>
        <div>COMPROBANTE DE CONTABILIDAD — PÓLIZA #{{ str_pad($folio->idFolio, 6, '0', STR_PAD_LEFT) }}</div>
    </div>

    <table class="meta">
        <tr>
            <td><strong>Fecha Contable:</strong> {{ \Carbon\Carbon::parse($folio->FechaContabilizacion)->format('d/m/Y H:i') }}</td>
            <td><strong>Tipo Operación:</strong> {{ $folio->cabecera }}</td>
        </tr>
        <tr>
            <td><strong>Documento Base:</strong> {{ $folio->tipo_comprobante ?? 'Folio Libre Manual' }}</td>
            <td><strong>Modo Registro:</strong> {{ $folio->TipoMovimiento }}</td>
        </tr>
        <tr>
            <td colspan="2"><strong>Concepto / Referencia:</strong> {{ $folio->descripcion }}</td>
        </tr>
    </table>

    <table class="partidas">
        <thead>
            <tr>
                <th style="width: 15%;">Código</th>
                <th style="width: 55%;">Cuenta Contable</th>
                <th class="text-right" style="width: 15%;">Debe (Q)</th>
                <th class="text-right" style="width: 15%;">Haber (Q)</th>
            </tr>
        </thead>
        <tbody>
            @php $totalD = 0; $totalH = 0; @endphp
            @foreach($detalles as $d)
                @php
                    if($d->Naturaleza == 'D') $totalD += $d->Monto;
                    else $totalH += $d->Monto;
                @endphp
                <tr>
                    <td>{{ $d->codigo }}</td>
                    <td>{{ $d->cuenta }}</td>
                    <td class="text-right">{{ $d->Naturaleza == 'D' ? number_format($d->Monto, 2) : '' }}</td>
                    <td class="text-right">{{ $d->Naturaleza == 'H' ? number_format($d->Monto, 2) : '' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="2" class="text-right">SUMAS IGUALES</th>
                <th class="text-right">Q {{ number_format($totalD, 2) }}</th>
                <th class="text-right">Q {{ number_format($totalH, 2) }}</th>
            </tr>
        </tfoot>
    </table>

    <table class="firmas">
        <tr>
            <td><div class="linea-firma">Elaborado por</div></td>
            <td><div class="linea-firma">Revisado / Contabilidad</div></td>
            <td><div class="linea-firma">Autorizado / Gerencia</div></td>
        </tr>
    </table>
</body>
</html>
