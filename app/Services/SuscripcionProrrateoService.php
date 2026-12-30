<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SuscripcionProrrateoService
{
    /**
     * Simula o ejecuta un cambio de plan prorrateado por días de uso.
     *
     * @param int    $suscripcionId
     * @param int    $nuevoPlanId
     * @param string $modoCobro  'INMEDIATO' (cobra diferencia hoy por días restantes)
     *                           o 'AL_CORTE' (acumula días plan viejo + días plan nuevo para fin de mes)
     * @param bool   $soloSimular Si es true, devuelve el cálculo sin modificar BD (para mostrar en modal)
     */
    public static function procesarCambioPlan(
        int $suscripcionId,
        int $nuevoPlanId,
        string $modoCobro = 'INMEDIATO',
        bool $soloSimular = false
    ): array {
        return DB::transaction(function () use ($suscripcionId, $nuevoPlanId, $modoCobro, $soloSimular) {
            $suscripcion = DB::table('suscripciones')->where('id', $suscripcionId)->first();
            if (!$suscripcion) {
                throw new \Exception("No se encontró la suscripción #{$suscripcionId}.");
            }

            $planViejo = DB::table('saas_planes_nodos')->where('id', $suscripcion->plan_id)->first();
            $planNuevo = DB::table('saas_planes_nodos')->where('id', $nuevoPlanId)->first();

            if (!$planViejo || !$planNuevo) {
                throw new \Exception("El plan actual o el nuevo plan seleccionado no existe.");
            }

            if ((int) $planViejo->id === (int) $planNuevo->id) {
                throw new \Exception("La suscripción ya tiene activo el plan '{$planNuevo->nombre}'.");
            }

            // Fechas del ciclo actual (ajustar nombres de columna si en tu tabla se llaman fecha_inicio / fecha_fin)
            $inicioCiclo = Carbon::parse($suscripcion->fecha_inicio ?? now()->startOfMonth())->startOfDay();
            $finCiclo    = Carbon::parse($suscripcion->fecha_fin ?? now()->endOfMonth())->startOfDay();
            $fechaCambio = now()->startOfDay();

            if ($fechaCambio->lt($inicioCiclo)) {
                $fechaCambio = $inicioCiclo->copy();
            }
            if ($fechaCambio->gt($finCiclo)) {
                throw new \Exception("El ciclo de facturación ya venció el {$finCiclo->toDateString()}. Primero renueva el ciclo.");
            }

            // Total de días del ciclo (ej. 30 o 31 días)
            $diasTotalesCiclo = max(1, $inicioCiclo->diffInDays($finCiclo) + 1);

            // Días consumidos del plan viejo (desde inicio de ciclo hasta ayer)
            $diasPlanViejo = max(0, $inicioCiclo->diffInDays($fechaCambio));

            // Días restantes que usará el plan nuevo (desde hoy hasta fin de ciclo inclusive)
            $diasPlanNuevo = max(1, $diasTotalesCiclo - $diasPlanViejo);

            // Precios y tarifas diarias (ajusta 'precio_mensual' al nombre real de tu columna en saas_planes_nodos)
            $precioViejo = round((float) ($planViejo->precio_mensual ?? $planViejo->precio ?? 0), 2);
            $precioNuevo = round((float) ($planNuevo->precio_mensual ?? $planNuevo->precio ?? 0), 2);
            $descuento   = round((float) ($suscripcion->descuento_usd ?? 0), 2);

            $tarifaDiariaViejo = round($precioViejo / $diasTotalesCiclo, 6);
            $tarifaDiariaNuevo = round($precioNuevo / $diasTotalesCiclo, 6);

            $costoConsumidoViejo = round($diasPlanViejo * $tarifaDiariaViejo, 2);
            $costoRestanteNuevo  = round($diasPlanNuevo * $tarifaDiariaNuevo, 2);
            $totalCicloMixto     = round($costoConsumidoViejo + $costoRestanteNuevo, 2);

            // Si el cliente ya había pagado el mes completo del plan viejo por adelantado:
            $creditoYaPagado = ($modoCobro === 'INMEDIATO')
                ? max(0, round($precioViejo - $descuento, 2))
                : 0.00;

            // Saldo neto: (Días plan viejo + Días plan nuevo) - Lo ya pagado por el cliente
            $saldoNeto = round($totalCicloMixto - $creditoYaPagado, 2);
            $saldoAFavorSiguienteCiclo = ($saldoNeto < 0) ? abs($saldoNeto) : 0.00;
            $totalAPagarHoy = ($saldoNeto > 0) ? $saldoNeto : 0.00;

            $resumen = [
                'suscripcion_id'              => $suscripcionId,
                'dias_totales_ciclo'          => $diasTotalesCiclo,
                'plan_anterior'               => $planViejo->nombre ?? "Plan #{$planViejo->id}",
                'dias_plan_anterior'          => $diasPlanViejo,
                'tarifa_diaria_anterior'      => round($tarifaDiariaViejo, 4),
                'monto_plan_anterior'         => $costoConsumidoViejo,
                'plan_nuevo'                  => $planNuevo->nombre ?? "Plan #{$planNuevo->id}",
                'dias_plan_nuevo'             => $diasPlanNuevo,
                'tarifa_diaria_nuevo'         => round($tarifaDiariaNuevo, 4),
                'monto_plan_nuevo'            => $costoRestanteNuevo,
                'total_ciclo_combinado'       => $totalCicloMixto,
                'credito_pagado_previo'       => $creditoYaPagado,
                'total_a_pagar'               => $totalAPagarHoy,
                'saldo_a_favor_proximo_ciclo' => $saldoAFavorSiguienteCiclo,
            ];

            if ($soloSimular) {
                return $resumen;
            }

            // 1. Cerrar tramo activo del plan anterior en suscripcion_tramos_uso
            $tramoActivo = DB::table('suscripcion_tramos_uso')
                ->where('suscripcion_id', $suscripcionId)
                ->where('estatus', 'A')
                ->first();

            if ($tramoActivo) {
                $desdeTramo = Carbon::parse($tramoActivo->fecha_desde)->startOfDay();
                $diasTramo  = max(0, $desdeTramo->diffInDays($fechaCambio));
                $montoTramo = round($diasTramo * (float) $tramoActivo->tarifa_diaria, 2);

                DB::table('suscripcion_tramos_uso')->where('id', $tramoActivo->id)->update([
                    'fecha_hasta'     => $fechaCambio->copy()->subDay()->toDateString(),
                    'dias_consumidos' => $diasTramo,
                    'subtotal_tramo'  => $montoTramo,
                    'estatus'         => 'C',
                    'updated_at'      => now(),
                ]);
            } elseif ($diasPlanViejo > 0) {
                // Registrar histórico del plan viejo si no existía tramo previo
                DB::table('suscripcion_tramos_uso')->insert([
                    'suscripcion_id'      => $suscripcionId,
                    'fkTienda'            => $suscripcion->fkTienda ?? 0,
                    'plan_id'             => $planViejo->id,
                    'nombre_plan'         => $planViejo->nombre ?? 'Plan Anterior',
                    'precio_mensual_plan' => $precioViejo,
                    'tarifa_diaria'       => $tarifaDiariaViejo,
                    'fecha_desde'         => $inicioCiclo->toDateString(),
                    'fecha_hasta'         => $fechaCambio->copy()->subDay()->toDateString(),
                    'dias_consumidos'     => $diasPlanViejo,
                    'subtotal_tramo'      => $costoConsumidoViejo,
                    'estatus'             => 'C',
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }

            // 2. Abrir nuevo tramo con el Plan Nuevo por los días restantes del ciclo
            DB::table('suscripcion_tramos_uso')->insert([
                'suscripcion_id'      => $suscripcionId,
                'fkTienda'            => $suscripcion->fkTienda ?? 0,
                'plan_id'             => $planNuevo->id,
                'nombre_plan'         => $planNuevo->nombre ?? 'Plan Nuevo',
                'precio_mensual_plan' => $precioNuevo,
                'tarifa_diaria'       => $tarifaDiariaNuevo,
                'fecha_desde'         => $fechaCambio->toDateString(),
                'fecha_hasta'         => $finCiclo->toDateString(),
                'dias_consumidos'     => $diasPlanNuevo,
                'subtotal_tramo'      => $costoRestanteNuevo,
                'estatus'             => 'A',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);

            // 3. Generar factura/nota de ajuste por el cambio de plan
            if ($totalAPagarHoy > 0 || $modoCobro === 'AL_CORTE') {
                $montoFacturar = ($modoCobro === 'INMEDIATO') ? $totalAPagarHoy : $totalCicloMixto;

                $facturaId = DB::table('suscripcion_facturas')->insertGetId([
                    'suscripcion_id'        => $suscripcionId,
                    'fkTienda'              => $suscripcion->fkTienda ?? 0,
                    'numero_documento'      => 'SUB-' . now()->format('Ymd') . '-' . rand(1000, 9999),
                    'periodo_inicio'        => $inicioCiclo->toDateString(),
                    'periodo_fin'           => $finCiclo->toDateString(),
                    'monto_plan_anterior'   => $costoConsumidoViejo,
                    'monto_plan_nuevo'      => $costoRestanteNuevo,
                    'credito_pagado_previo' => $creditoYaPagado,
                    'descuento_usd'         => 0,
                    'total_a_pagar'         => $montoFacturar,
                    'tipo_cobro'            => ($modoCobro === 'INMEDIATO') ? 'PRORRATEO_CAMBIO' : 'CIERRE_CICLO',
                    'estatus'               => 'P',
                    'created_at'            => now(),
                    'updated_at'            => now(),
                ]);

                $resumen['factura_id'] = $facturaId;
            }

            // 4. Actualizar plan activo en la tabla suscripciones
            DB::table('suscripciones')->where('id', $suscripcionId)->update([
                'plan_id'    => $planNuevo->id,
                'updated_at' => now(),
            ]);

            return $resumen;
        });
    }
}
