<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PresupuestoAsignacion extends Model
{
    use HasFactory;

    protected $table = 'presupuesto_asignaciones';

    protected $fillable = [
        'fkNodoPresupuesto',
        'anio',
        'mes',
        'monto_aprobado',
        'monto_modificado',
        'monto_comprometido',
        'estatus',
        'fkTienda',
        'fkUsuario',
    ];

    protected $casts = [
        'fkNodoPresupuesto'  => 'integer',
        'anio'               => 'integer',
        'mes'                => 'integer',
        'monto_aprobado'     => 'decimal:2',
        'monto_modificado'   => 'decimal:2',
        'monto_comprometido' => 'decimal:2',
        'fkTienda'           => 'integer',
        'fkUsuario'          => 'integer',
    ];

    public function nodo()
    {
        return $this->belongsTo(PresupuestoNodo::class, 'fkNodoPresupuesto');
    }

    /**
     * Techo vigente (Aprobado +/- Modificaciones y Traslados)
     */
    public function getMontoVigenteAttribute(): float
    {
        return round((float) $this->monto_aprobado + (float) $this->monto_modificado, 2);
    }
}
