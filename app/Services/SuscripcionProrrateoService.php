<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SuscripcionProrrateoService
{
    /**
     * Calcula y ejecuta el prorrateo por días de uso al cambiar de plan/nodo en tienda_suscripcion_items.
     */
    public static function procesarCambioPlan(
        int $itemSuscripcionId,
        int $fkTienda,
        int $nuevoNodoId,
        int $nuevaCantidad = 1,
        string $modoCobro = 'INMEDIATO',
        bool $soloSimular = false
    ): array {
        return DB::transaction(function () use ($itemSuscripcionId, $fkTienda, $nuevoNodoId, $nuevaCantidad, $modoCobro, $soloSimular) {
            $tienda = DB::table('tienda')->where('idTienda', $fkTienda)->first();
            if (!$tienda) {
                throw new \Exception("No se encontró la tienda #{$fkTienda}.");
            }

            $itemActual = ($itemSuscripcionId > 0)
                ? DB::table('tienda_suscripcion_items')
                    ->where('id', $itemSuscripcionId)
                    ->where('fkTienda', $fkTienda)
                    ->first()
                : null;

            $planViejo = $itemActual
                ? DB::table('saas_planes_nodos')->where('id', $itemActual->nodo_id)->first()
                : null;

            $planNuevo = DB::table('saas_planes_nodos')->where('id', $nuevoNodoId)->first();
            if (!$planNuevo) {
                throw new \Exception("El nuevo plan seleccionado no existe.");
            }

            if ($itemActual && (int) $itemActual->nodo_id === (int) $nuevoNodoId && (int) $itemActual->cantidad === max(1, $nuevaCantidad)) {
                throw new \Exception("La suscripción ya tiene activo ese mismo plan y cantidad.");
            }

            // Obtener fechas del ciclo actual desde el último pago o el mes calendario en curso
            $ultimoPago = Schema::hasTable('suscripciones_pagos')
                ? DB::table('suscripciones_pagos')
                    ->where('fkTienda', $fkTienda)
                    ->orderByDesc('id')
                    ->first()
                : null;

            $inicioCiclo = ($ultimoPago && !empty($ultimoPago->fecha_inicio))
                ? Carbon::parse($ultimoPago->fecha_inicio)->startOfDay()
                : now()->startOfMonth()->startOfDay();

            $finCiclo = ($ultimoPago && !empty($ultimoPago->fecha_fin))
                ? Carbon::parse($ultimoPago->fecha_fin)->startOfDay()
                : now()->endOfMonth()->startOfDay();

            $fechaCambio = now()->startOfDay();
            if ($fechaCambio->lt($inicioCiclo)) {
                $fechaCambio = $inicioCiclo->copy();
            }
            if ($fechaCambio->gt($finCiclo)) {
                $inicioCiclo = now()->startOfMonth()->startOfDay();
                $finCiclo    = now()->endOfMonth()->startOfDay();
            }

            $diasTotalesCiclo = max(1, $inicioCiclo->diffInDays($finCiclo) + 1);
            $diasPlanViejo    = $itemActual ? max(0, $inicioCiclo->diffInDays($fechaCambio)) : 0;
            $diasPlanNuevo    = max(1, $diasTotalesCiclo - $diasPlanViejo);

            // Cálculo usando la columna real 'precio_usd' de saas_planes_nodos
            $precioViejo = $itemActual ? round((float) $itemActual->subtotal_usd, 2) : 0.00;
            $unitNuevo   = round((float) ($planNuevo->precio_usd ?? 0), 2);
            $precioNuevo = round($unitNuevo * max(1, $nuevaCantidad), 2);

            $tarifaDiariaViejo = round($precioViejo / $diasTotalesCiclo, 6);
            $tarifaDiariaNuevo = round($precioNuevo / $diasTotalesCiclo, 6);

            $costoConsumidoViejo = round($diasPlanViejo * $tarifaDiariaViejo, 2);
            $costoRestanteNuevo  = round($diasPlanNuevo * $tarifaDiariaNuevo, 2);
            $totalCicloMixto     = round($costoConsumidoViejo + $costoRestanteNuevo, 2);

            // Crédito por lo que el cliente ya pagó del plan anterior en este ciclo
            $creditoYaPagado = ($modoCobro === 'INMEDIATO' && $itemActual) ? $precioViejo : 0.00;

            $saldoNeto                 = round($totalCicloMixto - $creditoYaPagado, 2);
            $saldoAFavorSiguienteCiclo = ($saldoNeto < 0) ? abs($saldoNeto) : 0.00;
            $totalAPagarHoy            = ($saldoNeto > 0) ? $saldoNeto : 0.00;

            $nombrePlanViejo = $planViejo->nombre ?? ($itemActual ? "Plan #{$itemActual->nodo_id}" : 'Sin plan previo');
            $nombrePlanNuevo = $planNuevo->nombre ?? "Plan #{$planNuevo->id}";

            $resumen = [
                'fkTienda'                    => $fkTienda,
                'item_id'                     => $itemSuscripcionId,
                'dias_totales_ciclo'          => $diasTotalesCiclo,
                'plan_anterior'               => $nombrePlanViejo,
                'dias_plan_anterior'          => $diasPlanViejo,
                'tarifa_diaria_anterior'      => round($tarifaDiariaViejo, 4),
                'monto_plan_anterior'         => $costoConsumidoViejo,
                'plan_nuevo'                  => $nombrePlanNuevo,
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
            if ($itemActual) {
                $tramoActivo = DB::table('suscripcion_tramos_uso')
                    ->where('suscripcion_id', $itemActual->id)
                    ->where('fkTienda', $fkTienda)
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
                    DB::table('suscripcion_tramos_uso')->insert([
                        'suscripcion_id'      => $itemActual->id,
                        'fkTienda'            => $fkTienda,
                        'plan_id'             => $itemActual->nodo_id,
                        'nombre_plan'         => $nombrePlanViejo,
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

                // Actualizar ítem en tienda_suscripcion_items
                DB::table('tienda_suscripcion_items')->where('id', $itemActual->id)->update([
                    'nodo_id'             => $nuevoNodoId,
                    'cantidad'            => max(1, $nuevaCantidad),
                    'precio_unitario_usd' => $unitNuevo,
                    'subtotal_usd'        => $precioNuevo,
                    'updated_at'          => now(),
                ]);
                $idItemFinal = $itemActual->id;
            } else {
                $idItemFinal = DB::table('tienda_suscripcion_items')->insertGetId([
                    'fkTienda'            => $fkTienda,
                    'nodo_id'             => $nuevoNodoId,
                    'cantidad'            => max(1, $nuevaCantidad),
                    'precio_unitario_usd' => $unitNuevo,
                    'subtotal_usd'        => $precioNuevo,
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }

            // 2. Abrir nuevo tramo en suscripcion_tramos_uso por los días restantes
            DB::table('suscripcion_tramos_uso')->insert([
                'suscripcion_id'      => $idItemFinal,
                'fkTienda'            => $fkTienda,
                'plan_id'             => $nuevoNodoId,
                'nombre_plan'         => $nombrePlanNuevo,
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

            // 3. Generar factura/ajuste de prorrateo en suscripcion_facturas
            if ($totalAPagarHoy > 0 || $modoCobro === 'AL_CORTE') {
                $montoFacturar = ($modoCobro === 'INMEDIATO') ? $totalAPagarHoy : $totalCicloMixto;

                $facturaId = DB::table('suscripcion_facturas')->insertGetId([
                    'suscripcion_id'        => $idItemFinal,
                    'fkTienda'              => $fkTienda,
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
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);

                $resumen['factura_id'] = $facturaId;
            }

            return $resumen;
        });
    }
}
