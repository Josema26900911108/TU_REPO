<?php

namespace App\Console\Commands;

use App\Services\WhatsappNotificacionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerificarSaludNegociosCommand extends Command
{
    protected $signature   = 'negocio:verificar-salud';
    protected $description = 'Evalúa diariamente el oxígeno en caja, punto de equilibrio y lotes vencidos de cada tienda';

    public function handle(): int
    {
        $tiendas = DB::table('tienda')->whereIn('EstatusContable', ['A', 'I'])->get();
        $waService = new WhatsappNotificacionService();
        $anio      = (int) date('Y');
        $mes       = (int) date('n');

        foreach ($tiendas as $tienda) {
            $fkTienda = (int) $tienda->idTienda;

            // 1. Efectivo real en Caja y Bancos
            $saldoLiquido = (float) DB::table('DetalleFolio as df')
                ->join('Folio as f', 'f.idFolio', '=', 'df.fkFolio')
                ->join('cuentas_contables as cc', 'cc.id', '=', 'df.fkCuenetaContable')
                ->where('f.fkTienda', $fkTienda)
                ->where('f.EstatusContable', 'C')
                ->where(function ($q) {
                    $q->where('cc.nombre', 'LIKE', '01.01.%')
                      ->orWhere('cc.nombre', 'LIKE', '01.03.%')
                      ->orWhere('cc.nombre', 'LIKE', '%Banco%')
                      ->orWhere('cc.nombre', 'LIKE', '%Banrural%')
                      ->orWhere('cc.nombre', 'LIKE', '%Caja%');
                })
                ->selectRaw("SUM(CASE WHEN df.Naturaleza = 'D' THEN df.Monto ELSE -df.Monto END) as saldo")
                ->value('saldo');

            // 2. Gasto Fijo mensual presupuestado
            $gastoFijoMes = (float) DB::table('presupuesto_asignaciones as pa')
                ->join('presupuesto_nodos as pn', 'pn.id', '=', 'pa.fkNodoPresupuesto')
                ->where('pa.fkTienda', $fkTienda)
                ->where('pa.anio', $anio)
                ->where('pa.mes', $mes)
                ->where('pn.naturaleza_financiera', 'GASTO_FIJO')
                ->sum(DB::raw('pa.monto_aprobado + pa.monto_modificado'));

            // 3. Ventas acumuladas del mes
            $ventasMes = (float) DB::table('ventas')
                ->where('fkTienda', $fkTienda)
                ->where('estado', 1)
                ->whereYear('fecha_hora', $anio)
                ->whereMonth('fecha_hora', $mes)
                ->sum('total');

            // 4. Alerta de Lotes Vencidos o Próximos a Vencer (<= 15 días) en lotesalarma
            $lotesAlerta = DB::table('lotesalarma as l')
                ->join('productos as p', 'p.id', '=', 'l.producto_id')
                ->where('l.fkTienda', $fkTienda)
                ->where('l.cantidad', '>', 0)
                ->whereNotNull('l.fecha_vencimiento')
                ->whereDate('l.fecha_vencimiento', '<=', now()->addDays(15)->toDateString())
                ->select('l.id', 'l.numero_lote', 'l.fecha_vencimiento', 'l.cantidad', 'p.nombre as producto')
                ->get();

            foreach ($lotesAlerta as $lote) {
                $dias = (int) now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($lote->fecha_vencimiento)->startOfDay(), false);
                $esVencido = $dias <= 0;
                $estadoTxt = $esVencido
                    ? "VENCIDO (hace " . abs($dias) . " días)"
                    : "Vence en {$dias} días ({$lote->fecha_vencimiento})";

                $waService->notificarTienda(
                    $fkTienda,
                    "lote_venc_{$lote->id}",
                    $esVencido ? 'danger' : 'warning',
                    $esVencido ? "Producto Vencido: {$lote->producto}" : "Lote Próximo a Vencer: {$lote->producto}",
                    "Lote #{$lote->numero_lote} — {$estadoTxt}. Stock actual: {$lote->cantidad} unidades.",
                    '/productos'
                );

                DB::table('lotesalarma')
                    ->where('id', $lote->id)
                    ->update(['notificado' => 1, 'updated_at' => now()]);
            }

            $runwayMeses     = $gastoFijoMes > 0 ? round($saldoLiquido / $gastoFijoMes, 2) : 0;
            $runwayDias      = (int) round($runwayMeses * 30);
            $puntoEquilibrio = $gastoFijoMes > 0 ? round($gastoFijoMes / 0.40, 2) : 0;
            $faltanteEq      = max(0, round($puntoEquilibrio - $ventasMes, 2));

            // Alerta 1: Oxígeno en caja crítico (< 1.5 meses)
            if ($gastoFijoMes > 0 && $runwayMeses < 1.5) {
                $waService->notificarTienda(
                    $fkTienda,
                    'cron_runway_critico',
                    'danger',
                    "Oxígeno en Caja Crítico ({$runwayDias} días)",
                    "Efectivo actual: Q " . number_format($saldoLiquido, 2) . ". Cubre {$runwayMeses} meses de gastos fijos (Q " . number_format($gastoFijoMes, 2) . "/mes).",
                    '/salud-negocio'
                );
            }

            // Alerta 2: Resumen matutino de avance hacia Punto de Equilibrio
            if ($puntoEquilibrio > 0) {
                $estadoEq = $faltanteEq > 0
                    ? "Faltan Q " . number_format($faltanteEq, 2) . " para alcanzar el Punto de Equilibrio (Q " . number_format($puntoEquilibrio, 2) . ")."
                    : "¡Meta superada! Ya cubriste el Punto de Equilibrio del mes.";

                $waService->notificarTienda(
                    $fkTienda,
                    'cron_resumen_matutino',
                    $faltanteEq > 0 ? 'warning' : 'success',
                    "Reporte Matutino de Salud Financiera",
                    "• Caja/Bancos: Q " . number_format($saldoLiquido, 2) . " ({$runwayDias} días oxígeno)\n• Ventas del mes: Q " . number_format($ventasMes, 2) . "\n• {$estadoEq}",
                    '/salud-negocio'
                );
            }
        }

        $this->info('Verificación diaria de salud financiera completada para ' . $tiendas->count() . ' tiendas.');
        return self::SUCCESS;
    }
}
