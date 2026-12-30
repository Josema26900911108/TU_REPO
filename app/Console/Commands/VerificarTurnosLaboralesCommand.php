<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\AlertaOperativaService;
use Carbon\Carbon;

class VerificarTurnosLaboralesCommand extends Command
{
    protected $signature   = 'alertas:verificar-turnos';
    protected $description = 'Verifica si cajeros o técnicos excedieron su horario laboral con cajas u órdenes abiertas';

    public function handle(): int
    {
        $hoy   = now()->toDateString();
        $ahora = now();

        // 1. Obtener asignaciones de horario de hoy que tengan turno definido
        $asignaciones = DB::table('asignacion_horarios as ah')
            ->join('horarios_turnos as ht', 'ht.id', '=', 'ah.fkHorarioTurno')
            ->join('users as u', 'u.id', '=', 'ah.user_id')
            ->where('ah.fecha', $hoy)
            ->where('ah.es_descanso', 0)
            ->select(
                'ah.user_id',
                'ah.fkTienda',
                'u.name as usuario_nombre',
                'ht.nombre as turno_nombre',
                'ht.hora_entrada',
                'ht.hora_salida',
                'ht.cruza_medianoche'
            )
            ->get();

        foreach ($asignaciones as $asig) {
            $salidaProgramada = Carbon::parse("{$hoy} {$asig->hora_salida}");
            if ((int) $asig->cruza_medianoche === 1) {
                $salidaProgramada->addDay();
            }

            // Dar 15 minutos de gracia después de la hora de salida
            if ($ahora->lt($salidaProgramada->copy()->addMinutes(15))) {
                continue;
            }

            // A) Verificar si es cajero y dejó caja abierta
            $cajaAbierta = DB::table('ArqueoCaja as a')
                ->join('cash_registers as cr', 'cr.id', '=', 'a.fkCaja')
                ->where('a.user_id', $asig->user_id)
                ->where('a.fkTienda', $asig->fkTienda)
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
