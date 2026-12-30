<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class AlertaOperativaService
{
    public static function verificarOrdenesTecnicoPendientes(int $userId, ?int $fkTienda = null): ?array
    {
        $tecnico = DB::table('tecnico as t')
            ->leftJoin('personas as p', 'p.id', '=', 't.fkpersona')
            ->where('t.fkuser', $userId)
            ->when($fkTienda, fn($q) => $q->where('t.fkTienda', $fkTienda))
            ->select(
                't.id as tecnico_id',
                't.nombre as tecnico_nombre',
                't.codigo as tecnico_codigo',
                't.fkTienda',
                'p.telefono'
            )
            ->first();

        if (!$tecnico) {
            return null;
        }

        $ordenesPendientes = collect();

        // 1. Verificar en InstalacionTecnico (órdenes iniciadas/en proceso del técnico)
        if (Schema::hasTable('InstalacionTecnico')) {
            $qInst = DB::table('InstalacionTecnico')
                ->where('fkTienda', $tecnico->fkTienda);

            if (Schema::hasColumn('InstalacionTecnico', 'fkTecnico')) {
                $qInst->where('fkTecnico', $tecnico->tecnico_id);
            } elseif (Schema::hasColumn('InstalacionTecnico', 'tecnico_id')) {
                $qInst->where('tecnico_id', $tecnico->tecnico_id);
            }

            if (Schema::hasColumn('InstalacionTecnico', 'estatus')) {
                $qInst->whereIn('estatus', ['I', 'P', 'A', 'INICIADA', 'EN_PROCESO']);
            } elseif (Schema::hasColumn('InstalacionTecnico', 'estado')) {
                $qInst->whereIn('estado', ['I', 'P', 'A', 1]);
            }

            $colOrden = Schema::hasColumn('InstalacionTecnico', 'Orden_Trabajo')
                ? 'Orden_Trabajo'
                : (Schema::hasColumn('InstalacionTecnico', 'orden') ? 'orden' : 'id');

            $ordenesPendientes = $qInst->select('id', DB::raw("{$colOrden} as numero_orden"))->get();
        }

        // 2. Respaldo en tabla ETA si no encontró en InstalacionTecnico
        if ($ordenesPendientes->isEmpty() && Schema::hasTable('ETA') && !empty($tecnico->tecnico_codigo)) {
            $qEta = DB::table('ETA')->where('fkTienda', $tecnico->fkTienda);

            if (Schema::hasColumn('ETA', 'numero_eta')) {
                $qEta->where('numero_eta', $tecnico->tecnico_codigo);
            } elseif (Schema::hasColumn('ETA', 'tecnico_codigo')) {
                $qEta->where('tecnico_codigo', $tecnico->tecnico_codigo);
            }

            if (Schema::hasColumn('ETA', 'estatus')) {
                $qEta->whereIn('estatus', ['I', 'P', 'INICIADA', 'EN_PROCESO']);
            } elseif (Schema::hasColumn('ETA', 'estado')) {
                $qEta->whereIn('estado', ['I', 'P', 'INICIADA']);
            }

            if (Schema::hasColumn('ETA', 'Orden_Trabajo') || Schema::hasColumn('ETA', 'orden')) {
                $colEta = Schema::hasColumn('ETA', 'Orden_Trabajo') ? 'Orden_Trabajo' : 'orden';
                $ordenesPendientes = $qEta->select('id', DB::raw("{$colEta} as numero_orden"))->get();
            }
        }

        if ($ordenesPendientes->isEmpty()) {
            return null;
        }

        return [
            'tecnico' => $tecnico,
            'ordenes' => $ordenesPendientes,
            'total'   => $ordenesPendientes->count(),
        ];
    }

    public static function notificarTecnicoPorTelefono(array $datosPendientes, string $motivo = 'Cierre de sesión'): void
    {
        $tecnico  = $datosPendientes['tecnico'];
        $telefono = preg_replace('/[^0-9]/', '', (string) ($tecnico->telefono ?? ''));

        $listaIds = $datosPendientes['ordenes']
            ->map(fn($o) => '#' . ($o->numero_orden ?? $o->id))
            ->implode(', ');

        $mensaje = "Hola {$tecnico->tecnico_nombre}, alerta de sistema ({$motivo}): "
                 . "tienes {$datosPendientes['total']} orden(es) de trabajo iniciada(s) sin cerrar ({$listaIds}). "
                 . "Por favor ingresa y actualiza su estatus.";

        Log::warning('ALERTA_TECNICO_ORDENES_ABIERTAS', [
            'motivo'     => $motivo,
            'tecnico_id' => $tecnico->tecnico_id,
            'nombre'     => $tecnico->tecnico_nombre,
            'telefono'   => $telefono,
            'ordenes'    => $listaIds,
            'mensaje'    => $mensaje,
        ]);

        // Integración directa con tu servicio de WhatsApp existente si está configurado
        if (!empty($telefono) && class_exists(\App\Services\WhatsappNotificacionService::class)) {
            try {
                $telefonoDestino = (strlen($telefono) === 8) ? '502' . $telefono : $telefono;
                \App\Services\WhatsappNotificacionService::enviarMensaje(
                    (int) $tecnico->fkTienda,
                    $telefonoDestino,
                    $mensaje
                );
            } catch (\Throwable $e) {
                Log::error('Error enviando WhatsApp a técnico: ' . $e->getMessage());
            }
        }
    }
}
