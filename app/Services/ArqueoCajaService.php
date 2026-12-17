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
            ->where('Estatus', 'A')
            ->first();

        if (!$turnoActivo) {
            return; // Si no tiene caja abierta (ej. operación bancaria/administrativa), no toca arqueo
        }

        // 2. Obtener la configuración de tipo_arqueo de las cuentas del comprobante
        $configCuentas = DB::table('detalle_comprobantes')
            ->where('fkComprobante', $fkComprobante)
            ->whereNotNull('tipo_arqueo')
            ->where('tipo_arqueo', '!=', 'NO_APLICA')
            ->get()
            ->keyBy(function ($item) {
                return $item->fkCuentaContable . '_' . $item->Naturaleza;
            });

        if ($configCuentas->isEmpty()) {
            return;
        }

        $tieneColumnaFolio = Schema::hasColumn('caja', 'fkFolio');

        foreach ($lineasAsiento as $linea) {
            $cuentaId   = (int) ($linea['cuenta_id'] ?? 0);
            $naturaleza = strtoupper(trim($linea['naturaleza'] ?? ''));
            $monto      = round(abs(floatval($linea['monto'] ?? 0)), 2);

            if ($cuentaId <= 0 || $monto <= 0 || !in_array($naturaleza, ['D', 'H'])) {
                continue;
            }

            // Buscar si esta cuenta + naturaleza tiene marca de arqueo en la plantilla
            $regla = $configCuentas->get($cuentaId . '_' . $naturaleza);

            // Respaldo: si en asiento personalizado la cuenta está marcada sin importar lado
            if (!$regla) {
                $regla = DB::table('detalle_comprobantes')
                    ->where('fkComprobante', $fkComprobante)
                    ->where('fkCuentaContable', $cuentaId)
                    ->whereNotNull('tipo_arqueo')
                    ->where('tipo_arqueo', '!=', 'NO_APLICA')
                    ->first();
            }

            if (!$regla) {
                continue;
            }

            // 3. MATRIZ UNIVERSAL: Determinar columna en arqueocaja y dirección (+/-) según Naturaleza (D vs H)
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

            // 5. Calcular saldo corrido real de la caja para el Kardex ('caja')
            $ultimoSaldo = DB::table('caja')
                ->where('idArqueoCaja', $turnoActivo->idArqueoCaja)
                ->orderByDesc('id')
                ->value('saldo');

            $saldoBase   = ($ultimoSaldo !== null) ? floatval($ultimoSaldo) : floatval($turnoActivo->CEI);
            $montoSigno  = $esEgreso ? -$monto : $monto;
            $nuevoSaldo  = round($saldoBase + $montoSigno, 2);

            // 6. Insertar movimiento auditable en 'caja'
            $registroCaja = [
                'tipo_movimiento' => strtoupper($origen) . '_' . $regla->tipo_arqueo,
                'monto'           => $montoSigno, // Positivo = Ingreso (D), Negativo = Egreso (H)
                'saldo'           => $nuevoSaldo, // Saldo acumulado real en gaveta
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
