<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ArqueoCajaService
{
    /**
     * Procesa el impacto en ArqueoCaja y Caja desde cualquier asiento contable contabilizado.
     * Cubre Ventas, Compras, Gastos, Inmuebles, Retenciones, Préstamos y Asientos Personalizados.
     *
     * @param int    $userId          ID real del usuario (auth()->id())
     * @param int    $fkTienda        ID de la tienda
     * @param int    $fkComprobante   ID del comprobante utilizado
     * @param array  $lineasAsiento   Arreglo de ['cuenta_id' => int, 'naturaleza' => 'D'|'H', 'monto' => float]
     * @param string $origen          'VENTA', 'COMPRA', 'GASTO', 'INMUEBLE', 'ASIENTO', etc.
     * @param int    $idVenta         ID de venta (0 si no aplica)
     * @param int    $idCompra        ID de compra (0 si no aplica)
     * @param string $referencia      Descripción / número de documento
     * @param int|null $fkFolio       ID del folio contable generado (opcional para auditoría)
     */
public static function procesarMovimientoContable(
    int $userId,
    int $fkTienda,
    int $fkComprobante,
    array $lineasAsiento,
    string $origen,
    int $idVenta = 0,
    int $idCompra = 0,
    string $referencia = '',
    ?int $fkFolio = null
): void {
    // 1. Verificar si el usuario tiene turno activo ('A') en esta tienda
    $turnoActivo = DB::table('ArqueoCaja')
        ->where('user_id', $userId)
        ->where('fkTienda', $fkTienda)
        ->whereRaw("TRIM(UPPER(Estatus)) = 'A'")
        ->orderByDesc('idArqueoCaja')
        ->first();

    if (!$turnoActivo) {
        return;
    }

    // 2. Blindaje de idempotencia: evitar procesar dos veces el mismo folio, venta o compra en caja
    $tieneColumnaFolio = Schema::hasColumn('caja', 'fkFolio');

    if ($tieneColumnaFolio && !empty($fkFolio)) {
        $yaExisteFolio = DB::table('caja')
            ->where('fkFolio', $fkFolio)
            ->where('EstatusArqueo', 'A')
            ->exists();
        if ($yaExisteFolio) {
            return;
        }
    } elseif ($idVenta > 0 && strtoupper($origen) === 'VENTA') {
        $yaExisteVenta = DB::table('caja')
            ->where('idVenta', $idVenta)
            ->where('EstatusArqueo', 'A')
            ->exists();
        if ($yaExisteVenta) {
            return;
        }
    } elseif ($idCompra > 0 && strtoupper($origen) === 'COMPRA') {
        $yaExisteCompra = DB::table('caja')
            ->where('idCompra', $idCompra)
            ->where('EstatusArqueo', 'A')
            ->exists();
        if ($yaExisteCompra) {
            return;
        }
    }

    // 3. Obtener configuración base de tipo_arqueo del comprobante (solo respaldo para modo Automático 'A')
    $configCuentas = DB::table('detalle_comprobantes')
        ->where('fkComprobante', $fkComprobante)
        ->whereNotNull('tipo_arqueo')
        ->where('tipo_arqueo', '!=', 'NO_APLICA')
        ->get()
        ->keyBy(function ($item) {
            return $item->fkCuentaContable . '_' . strtoupper(trim($item->Naturaleza));
        });

    $procesadas = [];

    foreach ($lineasAsiento as $indexLinea => $linea) {
        $cuentaId   = (int) ($linea['cuenta_id'] ?? 0);
        $naturaleza = strtoupper(trim((string) ($linea['naturaleza'] ?? '')));
        $monto      = round(abs(floatval($linea['monto'] ?? 0)), 2);

        if ($cuentaId <= 0 || $monto <= 0 || !in_array($naturaleza, ['D', 'H'])) {
            continue;
        }

        // PRIORIDAD ABSOLUTA: Tipo de arqueo explícito enviado desde el Folio (Manual 'M' o Folio Libre 'F')
        $tipoArqueoExplicito = strtoupper(trim((string) ($linea['tipo_arqueo'] ?? '')));

        if ($tipoArqueoExplicito === 'NO_APLICA') {
            continue;
        }

        $tipoArqueoFinal = null;

        if ($tipoArqueoExplicito !== '') {
            $tipoArqueoFinal = $tipoArqueoExplicito;
        } else {
            // Respaldo únicamente cuando no viene tipo_arqueo explícito en la línea
            $llave = $cuentaId . '_' . $naturaleza;
            $regla = $configCuentas->get($llave);

            if (!$regla) {
                $regla = DB::table('detalle_comprobantes')
                    ->where('fkComprobante', $fkComprobante)
                    ->where('fkCuentaContable', $cuentaId)
                    ->whereNotNull('tipo_arqueo')
                    ->where('tipo_arqueo', '!=', 'NO_APLICA')
                    ->first();
            }

            if (!$regla) {
                $regla = DB::table('detalle_comprobantes as dc')
                    ->join('comprobantes as c', 'c.id', '=', 'dc.fkComprobante')
                    ->where('c.fkTienda', $fkTienda)
                    ->where('dc.fkCuentaContable', $cuentaId)
                    ->whereNotNull('dc.tipo_arqueo')
                    ->where('dc.tipo_arqueo', '!=', 'NO_APLICA')
                    ->select('dc.*')
                    ->first();
            }

            if ($regla) {
                $tipoArqueoFinal = strtoupper(trim((string) $regla->tipo_arqueo));
            }
        }

        if (!$tipoArqueoFinal || $tipoArqueoFinal === 'NO_APLICA') {
            continue;
        }

        // Evitar duplicados exactos dentro de la misma llamada
        $llaveProcesada = $cuentaId . '_' . $naturaleza . '_' . $tipoArqueoFinal . '_' . $indexLinea;
        if (isset($procesadas[$llaveProcesada])) {
            continue;
        }
        $procesadas[$llaveProcesada] = true;

        // 4. Matriz universal: (tipo_arqueo + Naturaleza D/H)
        [$columnaArqueo, $operacion, $esEgreso] = self::resolverImpacto(
            $tipoArqueoFinal,
            $naturaleza
        );

        if (!$columnaArqueo) {
            continue;
        }

        // 5. Actualizar acumulador en 'ArqueoCaja'
        if ($operacion === 'INCREMENT') {
            DB::table('ArqueoCaja')
                ->where('idArqueoCaja', $turnoActivo->idArqueoCaja)
                ->increment($columnaArqueo, $monto);
        } elseif ($operacion === 'DECREMENT') {
            DB::table('ArqueoCaja')
                ->where('idArqueoCaja', $turnoActivo->idArqueoCaja)
                ->decrement($columnaArqueo, $monto);
        }

        // 6. Calcular saldo corrido con bloqueo de fila (solo efectivo físico altera el saldo en gaveta)
        $ultimoSaldo = DB::table('caja')
            ->where('idArqueoCaja', $turnoActivo->idArqueoCaja)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('saldo');

        $saldoBase        = ($ultimoSaldo !== null) ? floatval($ultimoSaldo) : floatval($turnoActivo->CEI);
        $montoSigno       = $esEgreso ? -$monto : $monto;
        $esEfectivoFisico = in_array($tipoArqueoFinal, ['CE', 'OG']);
        $nuevoSaldo       = $esEfectivoFisico ? round($saldoBase + $montoSigno, 2) : $saldoBase;

        // 7. Insertar movimiento auditable en 'caja'
        $registroCaja = [
            'tipo_movimiento' => strtoupper($origen) . '_' . $tipoArqueoFinal,
            'monto'           => $montoSigno,
            'saldo'           => $nuevoSaldo,
            'descripcion'     => "{$referencia} [{$naturaleza} - {$tipoArqueoFinal}]",
            'EstatusContable' => 'C',
            'idVenta'         => $idVenta,
            'idCompra'        => $idCompra,
            'idArqueoCaja'    => $turnoActivo->idArqueoCaja,
            'idCaja'          => $turnoActivo->fkCaja,
            'EstatusArqueo'   => 'A',
            'fkTienda'        => $fkTienda,
            'fkBanco'         => 0,
            'fkOtro'          => 0,
            'created_at'      => now(),
            'updated_at'      => now(),
        ];

        if ($tieneColumnaFolio && $fkFolio) {
            $registroCaja['fkFolio'] = $fkFolio;
        }

        DB::table('caja')->insert($registroCaja);
    }
}

    /**
     * Revierte el impacto en ArqueoCaja y Caja al anular una Venta o Compra.
     *
     * @param int $idVenta  ID de la venta anulada (0 si es compra)
     * @param int $idCompra ID de la compra anulada (0 si es venta)
     */
   public static function revertirMovimiento(int $idVenta = 0, int $idCompra = 0): void
    {
        if ($idVenta <= 0 && $idCompra <= 0) {
            return;
        }

        // 1. Escudo de Inmutabilidad: verificar si el documento pertenece a un turno ya cerrado ('C')
        $queryCerrado = DB::table('caja')->where('EstatusArqueo', 'C');
        if ($idVenta > 0) {
            $queryCerrado->where('idVenta', $idVenta);
        } else {
            $queryCerrado->where('idCompra', $idCompra);
        }

        if ($queryCerrado->exists()) {
            throw new \Exception(
                "No se puede anular directamente este documento porque pertenece a un turno de caja ya cerrado. Debe emitir una Nota de Crédito o Reintegro en el turno actual."
            );
        }

        // 2. Si pertenece a un turno abierto ('A'), procede con la reversión exacta
        $query = DB::table('caja')->where('EstatusArqueo', 'A');
        if ($idVenta > 0) {
            $query->where('idVenta', $idVenta);
        } else {
            $query->where('idCompra', $idCompra);
        }

        $movimientos = $query->get();

        foreach ($movimientos as $mov) {
            $montoReal = floatval($mov->monto); // Positivo si fue ingreso, Negativo si fue egreso
            $montoAbs  = round(abs($montoReal), 2);

            if ($montoAbs <= 0) {
                continue;
            }

            // Extraer el sufijo del tipo_movimiento (ej: VENTA_CE -> CE, COMPRA_OG -> OG)
            $partes     = explode('_', $mov->tipo_movimiento);
            $tipoArqueo = end($partes);

            $columnaReversa = null;
            if (in_array($tipoArqueo, ['CE', 'OG'])) {
                // Si montoReal > 0 fue ingreso (sumó a VD); si montoReal < 0 fue salida (sumó a OG)
                $columnaReversa = ($montoReal >= 0) ? 'VD' : 'OG';
            } else {
                $mapaOtros = [
                    'VO' => 'VO',
                    'CC' => 'CC',
                    'D'  => 'D',
                    'CH' => 'ChCo',
                    'VA' => 'vales',
                ];
                $columnaReversa = $mapaOtros[$tipoArqueo] ?? null;
            }

            // Solo descontamos del turno si ese turno aún está abierto ('A')
            if ($columnaReversa) {
                $turnoAbierto = DB::table('ArqueoCaja')
                    ->where('idArqueoCaja', $mov->idArqueoCaja)
                    ->whereRaw("TRIM(UPPER(Estatus)) = 'A'")
                    ->exists();

                if ($turnoAbierto) {
                    if (in_array($tipoArqueo, ['CE', 'OG'])) {
                        DB::table('ArqueoCaja')
                            ->where('idArqueoCaja', $mov->idArqueoCaja)
                            ->decrement($columnaReversa, $montoAbs);
                    } else {
                        // Para VO/CC/D/CH/VA: si había sumado (>0) resta; si había restado (<0) suma
                        if ($montoReal >= 0) {
                            DB::table('ArqueoCaja')->where('idArqueoCaja', $mov->idArqueoCaja)->decrement($columnaReversa, $montoAbs);
                        } else {
                            DB::table('ArqueoCaja')->where('idArqueoCaja', $mov->idArqueoCaja)->increment($columnaReversa, $montoAbs);
                        }
                    }
                }
            }

            // Marcar el movimiento en 'caja' como Anulado ('X') para auditoría
            DB::table('caja')
                ->where('id', $mov->id)
                ->update([
                    'EstatusArqueo' => 'X',
                    'descripcion'   => $mov->descripcion . ' [ANULADO]',
                    'updated_at'    => now(),
                ]);
        }
    }

        /**
     * Lee un Folio contable ya guardado (Asiento Personalizado, Inmueble, Préstamo, Gasto, etc.)
     * y registra automáticamente en ArqueoCaja y Caja cualquier cuenta que afecte efectivo/valores.
     *
     * @param int    $folioId     ID del Folio recién creado en la tabla Folio
     * @param string $origen      Ej: 'ASIENTO', 'INMUEBLE', 'GASTO', 'PRESTAMO', 'TRASLADO'
     * @param string $descripcion Texto descriptivo para el Kardex de caja
     */
    public static function procesarDesdeFolio(
        int $folioId,
        string $origen = 'ASIENTO',
        string $descripcion = ''
    ): void {
        $folio = DB::table('Folio')->where('idFolio', $folioId)->first();
        if (!$folio) {
            return;
        }

        $detalles = DB::table('DetalleFolio')
            ->where('fkFolio', $folioId)
            ->get();

        if ($detalles->isEmpty()) {
            return;
        }

        $lineasAsiento = [];
        foreach ($detalles as $det) {
            $lineasAsiento[] = [
                'cuenta_id'  => $det->fkCuenetaContable,
                'naturaleza' => $det->Naturaleza,
                'monto'      => $det->Monto,
            ];
        }

        $textoRef = !empty($descripcion)
            ? $descripcion
            : ($folio->descripcion ?: "Póliza Contable #{$folioId}");

        self::procesarMovimientoContable(
            (int) ($folio->fkUsuario ?? auth()->id()),
            (int) $folio->fkTienda,
            (int) ($folio->fkComprobante ?? 0),
            $lineasAsiento,
            strtoupper($origen),
            ($folio->TipoMovimiento === 'V') ? (int) ($folio->idOrigen ?? 0) : 0,
            ($folio->TipoMovimiento === 'C') ? (int) ($folio->idOrigen ?? 0) : 0,
            $textoRef,
            $folioId
        );
    }

    /**
     * Tabla de verdad universal: (tipo_arqueo + Naturaleza D/H) -> [columna, operacion, esEgreso]
     */
    private static function resolverImpacto(string $tipoArqueo, string $naturaleza): array
    {
        switch ($tipoArqueo) {
            case 'CE': // Efectivo físico
                return ($naturaleza === 'D')
                    ? ['VD', 'INCREMENT', false] // Entra efectivo (Ventas, cobros, aportes, anticipos)
                    : ['OG', 'INCREMENT', true];  // Sale efectivo (Compras, inmuebles, devoluciones, retiros)

            case 'OG': // Salidas / Gastos en efectivo
                return ($naturaleza === 'H')
                    ? ['OG', 'INCREMENT', true]   // Sale efectivo de caja -> suma a OG (resta en cierre)
                    : ['OG', 'DECREMENT', false]; // Reintegro a caja -> disminuye OG (devuelve saldo)

            case 'VO': // Otros medios (POS, Transferencias)
                return ($naturaleza === 'D')
                    ? ['VO', 'INCREMENT', false]
                    : ['VO', 'DECREMENT', true];

            case 'CC': // Ventas al Crédito
                return ($naturaleza === 'D')
                    ? ['CC', 'INCREMENT', false]
                    : ['CC', 'DECREMENT', true];

            case 'D': // Descuentos
                return ($naturaleza === 'D')
                    ? ['D', 'INCREMENT', false]
                    : ['D', 'DECREMENT', true];

            case 'CH': // Cheques en custodia
                return ($naturaleza === 'D')
                    ? ['ChCo', 'INCREMENT', false]
                    : ['ChCo', 'DECREMENT', true];

            case 'VA': // Vales / Retenciones documentales
                return ($naturaleza === 'D')
                    ? ['vales', 'INCREMENT', false]
                    : ['vales', 'DECREMENT', true];

            default:
                return [null, null, false];
        }
    }
    /**
 * Obtiene el turno abierto del usuario en la tienda y filtra los comprobantes compatibles.
 * - Si hay caja abierta: exige que los comprobantes (con requiere_caja = 1) incluyan
 *   la cuenta contable asignada a esa caja en detalle_comprobantes.
 * - Permite comprobantes con requiere_caja = 0 (crédito puro / transferencia directa).
 * - Si NO hay caja abierta: excluye comprobantes exclusivos de caja (requiere_caja = 1)
 *   o devuelve los generales según configuración.
 */
public static function obtenerTurnoActivoYComprobantes(int $userId, int $fkTienda, string $claveVista): array
{
    // 1. Todas las cuentas contables asignadas a cajas físicas en esta tienda
    $cuentasDeTodasLasCajas = DB::table('cash_registers')
        ->where('fkTienda', $fkTienda)
        ->whereNotNull('fkCuentaContable')
        ->pluck('fkCuentaContable')
        ->map(fn($id) => (int) $id)
        ->unique()
        ->values()
        ->toArray();

    // 2. Turno abierto del usuario actual
    $turnoActivo = DB::table('ArqueoCaja as a')
        ->join('cash_registers as cr', 'cr.id', '=', 'a.fkCaja')
        ->leftJoin('cuentas_contables as cc', 'cc.id', '=', DB::raw('COALESCE(a.fkCuentaContable, cr.fkCuentaContable)'))
        ->where('a.user_id', $userId)
        ->where('a.fkTienda', $fkTienda)
        ->whereRaw("TRIM(UPPER(a.Estatus)) = 'A'")
        ->select(
            'a.*',
            'cr.Nombre as nombre_caja',
            DB::raw('COALESCE(a.fkCuentaContable, cr.fkCuentaContable) as cuenta_caja_id'),
            'cc.formula as cuenta_caja_codigo',
            'cc.nombre as cuenta_caja_nombre'
        )
        ->first();

    $query = \App\Models\Comprobante::with('tienda')
        ->where('fkTienda', $fkTienda)
        ->where('ClaveVista', $claveVista)
        ->where('estado', 1);

    if ($turnoActivo && !empty($turnoActivo->cuenta_caja_id)) {
        // USUARIO CON CAJA ABIERTA:
        // Mostrar documentos que toquen SU caja OR documentos que NO toquen ninguna caja (Banco, Crédito, etc.)
        $miCuentaCajaId = (int) $turnoActivo->cuenta_caja_id;

        $query->where(function ($q) use ($miCuentaCajaId, $cuentasDeTodasLasCajas) {
            // A) Toca la cuenta contable de MI caja abierta
            $q->whereExists(function ($sub) use ($miCuentaCajaId) {
                $sub->select(DB::raw(1))
                    ->from('detalle_comprobantes as dc')
                    ->whereColumn('dc.fkComprobante', 'comprobantes.id')
                    ->where('dc.fkCuentaContable', $miCuentaCajaId);
            });

            // B) NO toca ninguna cuenta de caja (ej. Banco, Crédito, etc.)
            if (!empty($cuentasDeTodasLasCajas)) {
                $q->orWhereNotExists(function ($sub) use ($cuentasDeTodasLasCajas) {
                    $sub->select(DB::raw(1))
                        ->from('detalle_comprobantes as dc')
                        ->whereColumn('dc.fkComprobante', 'comprobantes.id')
                        ->whereIn('dc.fkCuentaContable', $cuentasDeTodasLasCajas);
                });
            }
        });
    } else {
        // USUARIO SIN CAJA ABIERTA:
        // Mostrar solo documentos que NO toquen ninguna cuenta de caja (Banco, Crédito, etc.)
        if (!empty($cuentasDeTodasLasCajas)) {
            $query->whereNotExists(function ($sub) use ($cuentasDeTodasLasCajas) {
                $sub->select(DB::raw(1))
                    ->from('detalle_comprobantes as dc')
                    ->whereColumn('dc.fkComprobante', 'comprobantes.id')
                    ->whereIn('dc.fkCuentaContable', $cuentasDeTodasLasCajas);
            });
        }
    }

    return [
        'turnoActivo'  => $turnoActivo,
        'comprobantes' => $query->get(),
    ];
}


/**
 * Valida en backend que el documento/folio enviado corresponda a la cuenta de la caja activa.
 */
public static function validarComprobanteContraCajaActiva(
    int $userId,
    int $fkTienda,
    ?int $comprobanteId,
    string $tipoFolio = 'A',
    array $arrayIdCuenta = []
): void {
    $cuentasDeTodasLasCajas = DB::table('cash_registers')
        ->where('fkTienda', $fkTienda)
        ->whereNotNull('fkCuentaContable')
        ->pluck('fkCuentaContable')
        ->map(fn($id) => (int) $id)
        ->unique()
        ->values()
        ->toArray();

    if (empty($cuentasDeTodasLasCajas)) {
        return;
    }

    $turnoActivo = DB::table('ArqueoCaja as a')
        ->join('cash_registers as cr', 'cr.id', '=', 'a.fkCaja')
        ->leftJoin('cuentas_contables as cc', 'cc.id', '=', DB::raw('COALESCE(a.fkCuentaContable, cr.fkCuentaContable)'))
        ->where('a.user_id', $userId)
        ->where('a.fkTienda', $fkTienda)
        ->whereRaw("TRIM(UPPER(a.Estatus)) = 'A'")
        ->select(
            'cr.Nombre as nombre_caja',
            DB::raw('COALESCE(a.fkCuentaContable, cr.fkCuentaContable) as cuenta_caja_id'),
            'cc.formula as cuenta_caja_codigo',
            'cc.nombre as cuenta_caja_nombre'
        )
        ->first();

    $cuentasDelAsiento = ($tipoFolio === 'F')
        ? array_map('intval', $arrayIdCuenta)
        : ($comprobanteId
            ? DB::table('detalle_comprobantes')
                ->where('fkComprobante', $comprobanteId)
                ->pluck('fkCuentaContable')
                ->map(fn($id) => (int) $id)
                ->toArray()
            : []);

    // Cuentas de caja presentes en el documento/asiento enviado
    $cajasTocadasPorAsiento = array_intersect($cuentasDelAsiento, $cuentasDeTodasLasCajas);

    // Si el documento NO toca ninguna cuenta de caja (ej. Banco o Crédito), siempre es válido
    if (empty($cajasTocadasPorAsiento)) {
        return;
    }

    // Si toca una cuenta de caja pero el usuario NO tiene turno abierto -> bloquear
    if (!$turnoActivo || empty($turnoActivo->cuenta_caja_id)) {
        throw new \Exception(
            "Este documento afecta una cuenta de Caja Registradora, pero no tienes ningún turno de caja abierto."
        );
    }

    // Si toca una cuenta de caja que NO corresponde a la caja abierta del usuario -> bloquear
    $miCuentaCajaId = (int) $turnoActivo->cuenta_caja_id;
    foreach ($cajasTocadasPorAsiento as $cuentaTocada) {
        if ((int) $cuentaTocada !== $miCuentaCajaId) {
            throw new \Exception(
                "Bloqueo de seguridad: El documento afecta la cuenta de OTRA caja y tú tienes abierta {$turnoActivo->nombre_caja} ({$turnoActivo->cuenta_caja_codigo} - {$turnoActivo->cuenta_caja_nombre})."
            );
        }
    }
}


}
