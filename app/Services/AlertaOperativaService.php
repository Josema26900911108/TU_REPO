<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class AlertaOperativaService
{
    /**
     * Busca órdenes iniciadas (sin cerrar) asignadas al usuario si es técnico,
     * junto con su teléfono en la tabla personas.
     */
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

        // Ajusta 'fkTecnico' y los estados de "iniciada" según tu tabla ordenes_trabajo (ej. 'I', 'P', 'En proceso')
        $ordenesIniciadas = DB::table('ordenes_trabajo')
            ->where('fkTecnico', $tecnico->tecnico_id)
            ->where('fkTienda', $tecnico->fkTienda)
            ->whereIn('estatus', ['I', 'P', 'INICIADA', 'EN_PROCESO'])
            ->select('id', 'numero_orden', 'estatus', 'updated_at')
            ->get();

        if ($ordenesIniciadas->isEmpty()) {
            return null;
        }

        return [
            'tecnico' => $tecnico,
            'ordenes' => $ordenesIniciadas,
            'total'   => $ordenesIniciadas->count(),
        ];
    }

    /**
     * Envía el mensaje de alerta al teléfono del técnico (registrado en personas.telefono)
     */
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

        // Registro en bitácora / cola de mensajes
        Log::warning('ALERTA_TECNICO_ORDENES_ABIERTAS', [
            'motivo'     => $motivo,
            'tecnico_id' => $tecnico->tecnico_id,
            'nombre'     => $tecnico->tecnico_nombre,
            'telefono'   => $telefono,
            'ordenes'    => $listaIds,
            'mensaje'    => $mensaje,
        ]);

        // Si tienes un proveedor de WhatsApp/SMS configurado en .env (ej. UltraMsg, Twilio, Meta API), se dispara aquí:
        if (!empty($telefono) && config('services.whatsapp.url')) {
            // Prefijo 502 Guatemala si el número tiene 8 dígitos
            $telefonoDestino = (strlen($telefono) === 8) ? '502' . $telefono : $telefono;

            Http::post(config('services.whatsapp.url'), [
                'token' => config('services.whatsapp.token'),
                'to'    => $telefonoDestino,
                'body'  => $mensaje,
            ]);
        }
    }
}
