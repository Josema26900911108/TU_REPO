<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\AlertaOperativaService;
use App\Services\WhatsappNotificacionService;
use Carbon\Carbon;

class VerificarTurnosLaboralesCommand extends Command
{
    protected $signature   = 'alertas:verificar-turnos';
    protected $description = 'Verifica si cajeros o técnicos excedieron su horario laboral con cajas u órdenes abiertas';

    public function handle(): int
    {
        $hoy   = now()->toDateString();
        $ahora = now();

        // 1. Obtener asignaciones de horario de hoy (enlazando empleados -> personas y users)
        $asignaciones = DB::table('asignacion_horarios as ah')
            ->join('horarios_turnos as ht', 'ht.id', '=', 'ah.fkHorarioTurno')
            ->leftJoin('empleados as e', 'e.id', '=', 'ah.empleado_id')
            ->leftJoin('personas as p', 'p.id', '=', 'e.fkpersona')
            ->leftJoin('users as u', 'u.id', '=', DB::raw('COALESCE(NULLIF(ah.user_id, 0), e.fkuser)'))
            ->where('ah.fecha', $hoy)
            ->where('ah.es_descanso', 0)
            ->select(
                DB::raw('COALESCE(NULLIF(ah.user_id, 0), e.fkuser) as user_id'),
                'ah.fkTienda',
                DB::raw('COALESCE(p.razon_social, u.name, "Empleado") as usuario_nombre'),
                'ht.nombre as turno_nombre',
                'ht.hora_entrada',
                'ht.hora_salida',
                'ht.cruza_medianoche'
            )
            ->get();

        $waService = class_exists(WhatsappNotificacionService::class)
            ? new WhatsappNotificacionService()
            : null;

        foreach ($asignaciones as $asig) {
            if (empty($asig->user_id)) {
                continue;
            }

            $salidaProgramada = Carbon::parse("{$hoy} {$asig->hora_salida}");
            if ((int) $asig->cruza_medianoche === 1) {
                $salidaProgramada->addDay();
            }

            // Dar 15 minutos de gracia después de la hora de salida
            if ($ahora->lt($salidaProgramada->copy()->addMinutes(15))) {
                continue;
            }

            // A) Verificar si es cajero y dejó caja abierta en esta tienda
            $cajaAbierta = DB::table('ArqueoCaja as a')
                ->join('cash_registers as cr', 'cr.id', '=', 'a.fkCaja')
                ->where('a.user_id', $asig->user_id)
                ->where('a.fkTienda', $asig->fkTienda)
                ->where('cr.fkTienda', $asig->fkTienda)
                ->whereRaw("TRIM(UPPER(a.Estatus)) = 'A'")
                ->select('a.idArqueoCaja', 'cr.Nombre as nombre_caja')
                ->first();

            if ($cajaAbierta) {
                Log::warning('ALARMA_HORARIO_CAJA_ABIERTA', [
                    'usuario'      => $asig->usuario_nombre,
                    'turno'        => $asig->turno_nombre,
                    'hora_salida'  => $salidaProgramada->toDateTimeString(),
                    'idArqueoCaja' => $cajaAbierta->idArqueoCaja,
                    'caja'         => $cajaAbierta->nombre_caja,
                ]);

                if ($waService) {
                    $waService->notificarTienda(
                        (int) $asig->fkTienda,
                        'CAJA_TURNO_EXCEDIDO_' . $cajaAbierta->idArqueoCaja,
                        'alta',
                        'Caja Abierta Fuera de Horario',
                        "El usuario {$asig->usuario_nombre} finalizó su turno ({$asig->turno_nombre} - {$asig->hora_salida}) y dejó abierta la {$cajaAbierta->nombre_caja} (Turno #{$cajaAbierta->idArqueoCaja}).",
                        route('cash.index')
                    );
                }
            }

            // B) Verificar si es técnico y dejó órdenes iniciadas sin cerrar
            $pendientesTecnico = AlertaOperativaService::verificarOrdenesTecnicoPendientes(
                (int) $asig->user_id,
                (int) $asig->fkTienda
            );

            if ($pendientesTecnico) {
                AlertaOperativaService::notificarTecnicoPorTelefono(
                    $pendientesTecnico,
                    "Horario laboral finalizado ({$asig->hora_salida})"
                );
            }
        }

        $this->info('Verificación de turnos laborales completada.');
        return Command::SUCCESS;
    }
}
