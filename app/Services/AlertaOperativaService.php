<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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

        // 1. Inspeccionar dinámicamente InstalacionTecnico
        if (Schema::hasTable('InstalacionTecnico')) {
            $cols = Schema::getColumnListing('InstalacionTecnico');
            $qInst = DB::table('InstalacionTecnico');

            if (in_array('fkTienda', $cols)) {
                $qInst->where('fkTienda', $tecnico->fkTienda);
            }

            // Buscar columna que vincula al técnico
            foreach (['fkTecnico', 'fktecnico', 'tecnico_id', 'idTecnico'] as $colTec) {
                if (in_array($colTec, $cols)) {
                    $qInst->where($colTec, $tecnico->tecnico_id);
                    break;
                }
            }

            // Buscar columna de estatus/estado abierto o iniciado
            foreach (['estatus', 'Estatus', 'estado', 'Estado'] as $colEst) {
                if (in_array($colEst, $cols)) {
                    $qInst->whereIn($colEst, ['I', 'P', 'A', 'INICIADA', 'EN_PROCESO', 1]);
                    break;
                }
            }

            $colOrden = collect(['Orden_Trabajo', 'orden_trabajo', 'Orden', 'orden', 'numero_orden', 'id'])
                ->first(fn($c) => in_array($c, $cols)) ?? 'id';

            $ordenesPendientes = $qInst->select('id', DB::raw("{$colOrden} as numero_orden"))->get();
        }

        // 2. Respaldo en tabla ETA si no se encontraron en InstalacionTecnico
        if ($ordenesPendientes->isEmpty() && Schema::hasTable('ETA') && !empty($tecnico->tecnico_codigo)) {
            $colsEta = Schema::getColumnListing('ETA');
            $qEta = DB::table('ETA');

            if (in_array('fkTienda', $colsEta)) {
                $qEta->where('fkTienda', $tecnico->fkTienda);
            }

            foreach (['numero_eta', 'codigo_tecnico', 'tecnico_codigo', 'TECNO'] as $colCod) {
                if (in_array($colCod, $colsEta)) {
                    $qEta->where($colCod, $tecnico->tecnico_codigo);
                    break;
                }
            }

            foreach (['estatus', 'Estatus', 'estado', 'Estado'] as $colEst) {
                if (in_array($colEst, $colsEta)) {
                    $qEta->whereIn($colEst, ['I', 'P', 'A', 'INICIADA', 'EN_PROCESO']);
                    break;
                }
            }

            $colOrdenEta = collect(['Orden_Trabajo', 'orden_trabajo', 'Orden', 'orden', 'id'])
                ->first(fn($c) => in_array($c, $colsEta)) ?? 'id';

            $ordenesPendientes = $qEta->select('id', DB::raw("{$colOrdenEta} as numero_orden"))->get();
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
                 . "tienes {$datosPendientes['total']} orden(es) iniciada(s) sin cerrar ({$listaIds}). "
                 . "Por favor ingresa y actualiza su estatus.";

        Log::warning('ALERTA_TECNICO_ORDENES_ABIERTAS', [
            'motivo'     => $motivo,
            'tecnico_id' => $tecnico->tecnico_id,
            'nombre'     => $tecnico->tecnico_nombre,
            'telefono'   => $telefono,
            'ordenes'    => $listaIds,
            'mensaje'    => $mensaje,
        ]);

        if (!empty($telefono) && class_exists(\App\Services\WhatsappNotificacionService::class)) {
            try {
                // Código de área 502 (Guatemala) si tiene 8 dígitos
                $telefonoDestino = (strlen($telefono) === 8) ? '502' . $telefono : $telefono;

                if (method_exists(\App\Services\WhatsappNotificacionService::class, 'enviarMensaje')) {
                    \App\Services\WhatsappNotificacionService::enviarMensaje(
                        (int) $tecnico->fkTienda,
                        $telefonoDestino,
                        $mensaje
                    );
                }
            } catch (\Throwable $e) {
                Log::error('Error enviando WhatsApp a técnico: ' . $e->getMessage());
            }
        }
    }
}
