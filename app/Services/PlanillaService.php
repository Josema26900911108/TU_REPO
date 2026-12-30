<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PlanillaService
{
    /**
     * Genera o recalcula una planilla en estado Borrador ('B') desde la tabla empleados + personas.
     * Soporta tipos: ORDINARIA, BONO_14, AGUINALDO
     */
    public static function generarPlanilla(
        int $fkTienda,
        string $fechaInicio,
        string $fechaFin,
        string $tipoPlanilla = 'ORDINARIA',
        int $userId = 0
    ): int {
        return DB::transaction(function () use ($fkTienda, $fechaInicio, $fechaFin, $tipoPlanilla, $userId) {
            $inicio = Carbon::parse($fechaInicio)->startOfDay();
            $fin    = Carbon::parse($fechaFin)->endOfDay();

            $diasPeriodo = $inicio->diffInDays($fin) + 1;
            if ($diasPeriodo >= 28 && $diasPeriodo <= 31) {
                $diasPeriodo = 30;
            } elseif ($diasPeriodo >= 14 && $diasPeriodo <= 16) {
                $diasPeriodo = 15;
            }

            // 1. Obtener empleados activos de la tienda vinculados a personas
            $empleados = DB::table('empleados as e')
                ->join('personas as p', 'p.id', '=', 'e.fkpersona')
                ->where('e.fkTienda', $fkTienda)
                ->where('e.estado', 1)
                ->select('e.*', 'p.razon_social as nombre_empleado', 'p.numero_documento')
                ->get();

            if ($empleados->isEmpty()) {
                throw new \Exception("No hay empleados activos registrados en la planilla de esta tienda.");
            }

            // 2. Crear cabecera de planilla
            $codigo = 'PLN-' . strtoupper(substr($tipoPlanilla, 0, 3)) . '-' . $inicio->format('Ymd') . '-' . rand(100, 999);

            $planillaId = DB::table('planillas')->insertGetId([
                'fkTienda'        => $fkTienda,
                'codigo_planilla' => $codigo,
                'tipo_planilla'   => $tipoPlanilla,
                'fecha_inicio'    => $inicio->toDateString(),
                'fecha_fin'       => $fin->toDateString(),
                'estatus'         => 'B',
                'fkUsuario'       => $userId,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);

            $totDevengado     = 0;
            $totIgssLaboral   = 0;
            $totCuotaPatronal = 0;
            $totProvisiones   = 0;
            $totDeducciones   = 0;
            $totLiquido       = 0;

            foreach ($empleados as $emp) {
                $salarioMensual = round((float) $emp->salario_base_mensual, 2);
                $valorDia       = round($salarioMensual / 30, 4);
                $valorHora      = round($valorDia / 8, 4);

                $diasTrabajados   = $diasPeriodo;
                $diasVacaciones   = 0;
                $salarioOrdinario = 0;
                $montoExtras      = 0;
                $montoVacaciones  = 0;
                $bonoLey          = 0;
                $otrosBonos       = 0;
                $montoAguinaldo   = 0;
                $montoBono14      = 0;
                $montoIndemniz    = 0;
                $descuentoIgss    = 0;
                $descuentoIsr     = 0;
                $otrosDescuentos  = 0;

                if ($tipoPlanilla === 'ORDINARIA') {
                    // A) Vacaciones aprobadas en el período (por empleado_id o fkuser)
                    $diasVacaciones = (float) DB::table('vacaciones_solicitudes')
                        ->where('fkTienda', $fkTienda)
                        ->where(function ($q) use ($emp) {
                            $q->where('empleado_id', $emp->id);
                            if (!empty($emp->fkuser)) {
                                $q->orWhere('user_id', $emp->fkuser);
                            }
                        })
                        ->where('estatus', 'A')
                        ->whereBetween('fecha_inicio', [$inicio->toDateString(), $fin->toDateString()])
                        ->sum('dias_habiles');

                    $diasEfectivos    = max(0, $diasPeriodo - $diasVacaciones);
                    $salarioOrdinario = round($valorDia * $diasEfectivos, 2);

                    $promedioExtrasDiario = self::obtenerPromedioExtrasDiario($fkTienda, (int) $emp->id, $fin);
                    $montoVacaciones      = round(($valorDia + $promedioExtrasDiario) * $diasVacaciones, 2);

                    // B) Horas extras aprobadas en el período
                    $asistencias = DB::table('asistencias_horas')
                        ->where('fkTienda', $fkTienda)
                        ->where(function ($q) use ($emp) {
                            $q->where('empleado_id', $emp->id);
                            if (!empty($emp->fkuser)) {
                                $q->orWhere('user_id', $emp->fkuser);
                            }
                        })
                        ->where('aprobado_horas_extra', 1)
                        ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
                        ->selectRaw('COALESCE(SUM(horas_extras_15), 0) as h15, COALESCE(SUM(horas_extras_20), 0) as h20')
                        ->first();

                    $montoExtras = round(
                        (($asistencias->h15 ?? 0) * $valorHora * 1.5) +
                        (($asistencias->h20 ?? 0) * $valorHora * 2.0),
                        2
                    );

                    // C) Bonificación Incentivo Decreto 78-89
                    $bonoMensual = (float) ($emp->bonificacion_incentivo ?? 250.00);
                    $bonoLey     = round(($bonoMensual / 30) * $diasPeriodo, 2);

                    // D) IGSS Laboral (4.83%) sobre base afecta (excluye Bono 250)
                    $baseAfectaIgss = round($salarioOrdinario + $montoExtras + $montoVacaciones + $otrosBonos, 2);
                    if ((int) $emp->aplica_igss === 1) {
                        $descuentoIgss = round($baseAfectaIgss * 0.0483, 2);
                    }

                    // E) Retención ISR proyectada
                    $descuentoIsr = self::calcularIsrAsalariado($salarioMensual, $bonoMensual, $diasPeriodo);

                } elseif ($tipoPlanilla === 'BONO_14') {
                    $montoBono14 = self::calcularPrestacionAnual($salarioMensual, $emp->fecha_ingreso, $fin->year . '-06-30');
                } elseif ($tipoPlanilla === 'AGUINALDO') {
                    $montoAguinaldo = self::calcularPrestacionAnual($salarioMensual, $emp->fecha_ingreso, $fin->year . '-11-30');
                }

                // F) Cargas Patronales (12.67%: IGSS 10.67% + IRTRA 1% + INTECAP 1%)
                $basePatronal     = ($tipoPlanilla === 'ORDINARIA')
                    ? round($salarioOrdinario + $montoExtras + $montoVacaciones + $otrosBonos, 2)
                    : 0;
                $igssPatronal     = round($basePatronal * 0.1067, 2);
                $irtraPatronal    = round($basePatronal * 0.0100, 2);
                $intecapPatronal  = round($basePatronal * 0.0100, 2);
                $cuotaPatronalTot = round($igssPatronal + $irtraPatronal + $intecapPatronal, 2);

                // G) Provisiones Mensuales
                $provAguinaldo     = round($basePatronal * (1 / 12), 2);
                $provBono14        = round($basePatronal * (1 / 12), 2);
                $provVacaciones    = round($basePatronal * (15 / 360), 2);
                $provIndemnizacion = round($basePatronal * 0.097222, 2);
                $provisionesTot    = round($provAguinaldo + $provBono14 + $provVacaciones + $provIndemnizacion, 2);

                // H) Totales del Empleado
                $totalIngresosEmp    = round($salarioOrdinario + $montoExtras + $montoVacaciones + $bonoLey + $otrosBonos + $montoAguinaldo + $montoBono14 + $montoIndemniz, 2);
                $totalDeduccionesEmp = round($descuentoIgss + $descuentoIsr + $otrosDescuentos, 2);
                $liquidoRecibir      = round($totalIngresosEmp - $totalDeduccionesEmp, 2);

                DB::table('planilla_detalles')->insert([
                    'planilla_id'             => $planillaId,
                    'empleado_id'             => $emp->id,
                    'user_id'                 => $emp->fkuser ?? 0,
                    'dias_trabajados'         => $diasTrabajados,
                    'dias_vacaciones_gozados' => $diasVacaciones,
                    'salario_ordinario'       => $salarioOrdinario,
                    'monto_horas_extras'      => $montoExtras,
                    'monto_vacaciones'        => $montoVacaciones,
                    'bonificacion_ley'        => $bonoLey,
                    'otros_bonos'             => $otrosBonos,
                    'monto_aguinaldo'         => $montoAguinaldo,
                    'monto_bono14'            => $montoBono14,
                    'monto_indemnizacion'     => $montoIndemniz,
                    'descuento_igss'          => $descuentoIgss,
                    'descuento_isr'           => $descuentoIsr,
                    'otros_descuentos'        => $otrosDescuentos,
                    'liquido_recibir'         => $liquidoRecibir,
                    'igss_patronal'           => $igssPatronal,
                    'irtra_patronal'          => $irtraPatronal,
                    'intecap_patronal'        => $intecapPatronal,
                    'provision_aguinaldo'     => $provAguinaldo,
                    'provision_bono14'        => $provBono14,
                    'provision_vacaciones'    => $provVacaciones,
                    'provision_indemnizacion' => $provIndemnizacion,
                    'created_at'              => now(),
                    'updated_at'              => now(),
                ]);

                $totDevengado     = round($totDevengado + $totalIngresosEmp, 2);
                $totIgssLaboral   = round($totIgssLaboral + $descuentoIgss, 2);
                $totCuotaPatronal = round($totCuotaPatronal + $cuotaPatronalTot, 2);
                $totProvisiones   = round($totProvisiones + $provisionesTot, 2);
                $totDeducciones   = round($totDeducciones + $totalDeduccionesEmp, 2);
                $totLiquido       = round($totLiquido + $liquidoRecibir, 2);
            }

            DB::table('planillas')->where('id', $planillaId)->update([
                'total_devengado'      => $totDevengado,
                'total_igss_laboral'   => $totIgssLaboral,
                'total_cuota_patronal' => $totCuotaPatronal,
                'total_provisiones'    => $totProvisiones,
                'total_deducciones'    => $totDeducciones,
                'total_liquido'        => $totLiquido,
                'updated_at'           => now(),
            ]);

            return $planillaId;
        });
    }

    private static function calcularPrestacionAnual(float $salarioMensual, ?string $fechaIngreso, string $fechaCorte): float
    {
        if (empty($fechaIngreso)) {
            return $salarioMensual;
        }

        $ingreso       = Carbon::parse($fechaIngreso)->startOfDay();
        $corte         = Carbon::parse($fechaCorte)->endOfDay();
        $inicioPeriodo = $corte->copy()->subYear()->addDay()->startOfDay();

        if ($ingreso->lte($inicioPeriodo)) {
            return $salarioMensual;
        }
        if ($ingreso->gt($corte)) {
            return 0.00;
        }

        $diasLaborados = $ingreso->diffInDays($corte) + 1;
        return round(($salarioMensual * min(365, $diasLaborados)) / 365, 2);
    }

    private static function obtenerPromedioExtrasDiario(int $fkTienda, int $empleadoId, Carbon $fechaCorte): float
    {
        $haceUnAnio = $fechaCorte->copy()->subYear()->toDateString();

        $totalExtrasAnio = (float) DB::table('planilla_detalles as pd')
            ->join('planillas as p', 'p.id', '=', 'pd.planilla_id')
            ->where('p.fkTienda', $fkTienda)
            ->where('p.estatus', 'C')
            ->where('pd.empleado_id', $empleadoId)
            ->where('p.fecha_fin', '>=', $haceUnAnio)
            ->sum('pd.monto_horas_extras');

        return round($totalExtrasAnio / 360, 4);
    }

    private static function calcularIsrAsalariado(float $salarioMensual, float $bonoMensual, int $diasPeriodo): float
    {
        $ingresoAnualProyectado = ($salarioMensual + $bonoMensual) * 12;
        $igssAnualProyectado    = ($salarioMensual * 0.0483) * 12;
        $rentaImponible         = $ingresoAnualProyectado - 48000 - $igssAnualProyectado;

        if ($rentaImponible <= 0) {
            return 0.00;
        }

        $isrAnual = ($rentaImponible <= 300000)
            ? ($rentaImponible * 0.05)
            : (15000 + (($rentaImponible - 300000) * 0.07));

        return round((($isrAnual / 12) / 30) * $diasPeriodo, 2);
    }

    public static function contabilizarPlanilla(
        int $planillaId,
        int $userId,
        int $fkTienda,
        int $comprobanteId,
        array $lineasContables
    ): int {
        return DB::transaction(function () use ($planillaId, $userId, $fkTienda, $comprobanteId, $lineasContables) {
            $planilla = DB::table('planillas')->where('id', $planillaId)->lockForUpdate()->first();

            if (!$planilla || $planilla->estatus === 'C') {
                throw new \Exception("La planilla no existe o ya fue contabilizada.");
            }

            $cuentasUsadas = array_column($lineasContables, 'cuenta_id');
            ArqueoCajaService::validarComprobanteContraCajaActiva(
                $userId,
                $fkTienda,
                $comprobanteId,
                'F',
                $cuentasUsadas
            );

            $folioId = DB::table('Folio')->insertGetId([
                'descripcion'          => "Pago de Planilla {$planilla->codigo_planilla} ({$planilla->fecha_inicio} al {$planilla->fecha_fin})",
                'cabecera'             => "Planilla {$planilla->tipo_planilla}",
                'EstatusContable'      => 'C',
                'TipoFolio'            => 'M',
                'FechaContabilizacion' => now(),
                'fkComprobante'        => $comprobanteId,
                'fkUsuario'            => $userId,
                'fkTienda'             => $fkTienda,
                'idOrigen'             => $planillaId,
                'TipoMovimiento'       => 'P',
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);

            foreach ($lineasContables as $linea) {
                $tipoArq = (!empty($linea['tipo_arqueo']) && $linea['tipo_arqueo'] !== 'NO_APLICA')
                    ? $linea['tipo_arqueo']
                    : null;

                DB::table('DetalleFolio')->insert([
                    'Monto'             => round((float) $linea['monto'], 2),
                    'Naturaleza'        => $linea['naturaleza'],
                    'tipo_arqueo'       => $tipoArq,
                    'fkCuenetaContable' => $linea['cuenta_id'],
                    'fkUsuario'         => $userId,
                    'fkTienda'          => $fkTienda,
                    'fkFolio'           => $folioId,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            }

            ArqueoCajaService::procesarMovimientoContable(
                $userId,
                $fkTienda,
                $comprobanteId,
                $lineasContables,
                'PLANILLA',
                0,
                0,
                "Pago Planilla {$planilla->codigo_planilla}",
                $folioId
            );

            $detalles = DB::table('planilla_detalles')
                ->where('planilla_id', $planillaId)
                ->where('dias_vacaciones_gozados', '>', 0)
                ->get();

            foreach ($detalles as $det) {
                DB::table('vacaciones_solicitudes')
                    ->where('fkTienda', $fkTienda)
                    ->where('empleado_id', $det->empleado_id)
                    ->where('estatus', 'A')
                    ->whereBetween('fecha_inicio', [$planilla->fecha_inicio, $planilla->fecha_fin])
                    ->update(['estatus' => 'G', 'updated_at' => now()]);

                DB::table('empleados')
                    ->where('id', $det->empleado_id)
                    ->decrement('dias_vacaciones_acumulados', $det->dias_vacaciones_gozados);
            }

            DB::table('planillas')->where('id', $planillaId)->update([
                'estatus'    => 'C',
                'fkFolio'    => $folioId,
                'updated_at' => now(),
            ]);

            return $folioId;
        });
    }
}
