<?php

namespace Database\Seeders;

use App\Models\Comprobante;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatosestaticosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */

        public static function getVistas()
    {
return [
    'DC' => 'Compras',
    'DV' => 'Ventas',
    'DB' => 'Devoluciones',
    'CV' => 'Cuentas por Cobrar',
    'DI' => 'Depósitos',
    'CC' => 'Cuentas por contables',
    'BB' => 'Bancos',
    'BD' => 'Devoluciones de Bancos',
    'CD' => 'Diario',
    'CM' => 'Mayor',
    'CB' => 'Balance',
    'CT' => 'Cuentas por Pagar',
    'DT' => 'Pagos a tecnicos',
    'KI' => 'Kardex Inventario',
    'KF' => 'Kardex Resumen',
    'PC' => 'Pedidos de Compra',
    'PV' => 'Pedidos de Venta',
    'NC' => 'Notas de Crédito',
    'ND' => 'Notas de Débito',
    'AJ' => 'Ajustes',
    'IN' => 'Inventarios',
    'TR' => 'Transferencias / Traslados',
    // 👇 NUEVAS CLAVES ESPECÍFICAS PARA CAJA
    'AC' => 'Arqueo / Ajuste de Caja (Sobrante y Faltante)',
    'EV' => 'Envío de Valores / Remesas',
    'GC' => 'Gastos Menores / Salidas de Caja (OG)',
    'DO' => 'Dotación / Ingreso a Caja',
];
    }

    public function run(): void
    {


    }
}
