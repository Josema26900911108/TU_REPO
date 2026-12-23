<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PresupuestoNodo extends Model
{
    use HasFactory;

    protected $table = 'presupuesto_nodos';

    protected $fillable = [
        'anio_presupuesto',
        'codigo',
        'nombre',
        'naturaleza_financiera',
        'padre_id',
        'lft',
        'rgt',
        'depth',
        'estado',
        'fkTienda',
    ];

    protected $casts = [
        'anio_presupuesto' => 'integer',
        'padre_id'         => 'integer',
        'lft'              => 'integer',
        'rgt'              => 'integer',
        'depth'            => 'integer',
        'estado'           => 'boolean',
        'fkTienda'         => 'integer',
    ];

    public function padre()
    {
        return $this->belongsTo(self::class, 'padre_id');
    }

    public function hijos()
    {
        return $this->hasMany(self::class, 'padre_id')
            ->orderBy('codigo')
            ->orderBy('id');
    }

    public function asignaciones()
    {
        return $this->hasMany(PresupuestoAsignacion::class, 'fkNodoPresupuesto');
    }

    /**
     * Obtiene las cuentas contables asociadas a este nodo hoja
     */
    public function obtenerCuentasAsociadas()
    {
        return DB::table('presupuesto_nodo_cuentas as pnc')
            ->join('cuentas_contables as cc', 'cc.id', '=', 'pnc.fkCuentaContable')
            ->where('pnc.fkNodoPresupuesto', $this->id)
            ->select('cc.id', 'cc.nombre')
            ->get();
    }

    /**
     * Verifica si el nodo es agrupador (tiene hijos) o es nodo hoja
     */
    public function esAgrupador(): bool
    {
        return ($this->rgt - $this->lft) > 1;
    }

    /**
     * Reconstruye los índices Nested Set (lft, rgt, depth) filtrando por Tienda y Año Presupuestario
     */
    public static function reconstruirArbol(int $fkTienda, int $anioPresupuesto): void
    {
        $nodos = self::where('fkTienda', $fkTienda)
            ->where('anio_presupuesto', $anioPresupuesto)
            ->orderBy('codigo')
            ->orderBy('id')
            ->get()
            ->groupBy(fn($item) => $item->padre_id ?? 0);

        $contador = 1;

        $recorrer = function ($padreId, $depth) use (&$recorrer, &$contador, $nodos) {
            foreach ($nodos->get($padreId, collect()) as $nodo) {
                $lft = $contador++;
                $recorrer($nodo->id, $depth + 1);
                $rgt = $contador++;

                DB::table('presupuesto_nodos')
                    ->where('id', $nodo->id)
                    ->update([
                        'lft'   => $lft,
                        'rgt'   => $rgt,
                        'depth' => $depth,
                    ]);
            }
        };

        $recorrer(0, 0);
    }
}
