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
    $turnoActivo = DB::table('arqueocaja')
        ->where('user_id', $userId)
        ->where('fkTienda', $fkTienda)
        ->whereRaw("TRIM(UPPER(Estatus)) = 'A'")
        ->orderByDesc('idArqueoCaja')
        ->first();

    if (!$turnoActivo) {
        return;
    }

    // 2. Obtener configuración de tipo_arqueo del comprobante
    $configCuentas = DB::table('detalle_comprobantes')
        ->where('fkComprobante', $fkComprobante)
        ->whereNotNull('tipo_arqueo')
        ->where('tipo_arqueo', '!=', 'NO_APLICA')
        ->get()
        ->keyBy(function ($item) {
            return $item->fkCuentaContable . '_' . strtoupper(trim($item->Naturaleza));
        });

    $tieneColumnaFolio = Schema::hasColumn('caja', 'fkFolio');
    $procesadas = [];

    foreach ($lineasAsiento as $linea) {
        $cuentaId   = (int) ($linea['cuenta_id'] ?? 0);
        $naturaleza = strtoupper(trim($linea['naturaleza'] ?? ''));
        $monto      = round(abs(floatval($linea['monto'] ?? 0)), 2);

        if ($cuentaId <= 0 || $monto <= 0 || !in_array($naturaleza, ['D', 'H'])) {
            continue;
        }

        $llave = $cuentaId . '_' . $naturaleza;
        if (isset($procesadas[$llave])) {
            continue;
        }

        // Buscar regla exacta (Cuenta + Naturaleza)
        $regla = $configCuentas->get($llave);

        // Respaldo 1: misma cuenta en el comprobante sin importar lado
        if (!$regla) {
            $regla = DB::table('detalle_comprobantes')
                ->where('fkComprobante', $fkComprobante)
                ->where('fkCuentaContable', $cuentaId)
                ->whereNotNull('tipo_arqueo')
                ->where('tipo_arqueo', '!=', 'NO_APLICA')
                ->first();
        }

        // Respaldo 2: asiento libre ('F') -> busca la clasificación histórica de esa cuenta en la tienda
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

        if (!$regla) {
            continue;
        }

        $procesadas[$llave] = true;

        // 3. Matriz universal: (tipo_arqueo + Naturaleza D/H)
        [$columnaArqueo, $operacion, $esEgreso] = self::resolverImpacto(
            $regla->tipo_arqueo,
            $naturaleza
        );

        if (!$columnaArqueo) {
            continue;
        }

        // 4. Actualizar acumulador en 'arqueocaja'
        if ($operacion === 'INCREMENT') {
            DB::table('arqueocaja')
                ->where('idArqueoCaja', $turnoActivo->idArqueoCaja)
                ->increment($columnaArqueo, $monto);
        } elseif ($operacion === 'DECREMENT') {
            DB::table('arqueocaja')
                ->where('idArqueoCaja', $turnoActivo->idArqueoCaja)
                ->decrement($columnaArqueo, $monto);
        }

        // 5. Calcular saldo corrido (solo efectivo físico altera el saldo en gaveta)
        $ultimoSaldo = DB::table('caja')
            ->where('idArqueoCaja', $turnoActivo->idArqueoCaja)
            ->orderByDesc('id')
            ->value('saldo');

        $saldoBase        = ($ultimoSaldo !== null) ? floatval($ultimoSaldo) : floatval($turnoActivo->CEI);
        $montoSigno       = $esEgreso ? -$monto : $monto;
        $esEfectivoFisico = in_array($regla->tipo_arqueo, ['CE', 'OG']);
        $nuevoSaldo       = $esEfectivoFisico ? round($saldoBase + $montoSigno, 2) : $saldoBase;

        // 6. Insertar movimiento auditable en 'caja'
        $registroCaja = [
            'tipo_movimiento' => strtoupper($origen) . '_' . $regla->tipo_arqueo,
            'monto'           => $montoSigno,
            'saldo'           => $nuevoSaldo,
            'descripcion'     => "{$referencia} [{$naturaleza} - {$regla->tipo_arqueo}]",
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
                $turnoAbierto = DB::table('arqueocaja')
                    ->where('idArqueoCaja', $mov->idArqueoCaja)
                    ->whereRaw("TRIM(UPPER(Estatus)) = 'A'")
                    ->exists();

                if ($turnoAbierto) {
                    if (in_array($tipoArqueo, ['CE', 'OG'])) {
                        DB::table('arqueocaja')
                            ->where('idArqueoCaja', $mov->idArqueoCaja)
                            ->decrement($columnaReversa, $montoAbs);
                    } else {
                        // Para VO/CC/D/CH/VA: si había sumado (>0) resta; si había restado (<0) suma
                        if ($montoReal >= 0) {
                            DB::table('arqueocaja')->where('idArqueoCaja', $mov->idArqueoCaja)->decrement($columnaReversa, $montoAbs);
                        } else {
                            DB::table('arqueocaja')->where('idArqueoCaja', $mov->idArqueoCaja)->increment($columnaReversa, $montoAbs);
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
}
