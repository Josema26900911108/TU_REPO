<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PresupuestoMovimiento extends Model
{
    use HasFactory;

    protected $table = 'presupuesto_movimientos';

    protected $fillable = [
        'fkTienda',
        'anio',
        'mes',
        'tipo_movimiento',
        'fkNodoOrigen',
        'fkNodoDestino',
        'monto',
        'referencia',
        'justificacion',
        'fkUsuario',
    ];

    protected $casts = [
        'fkTienda'      => 'integer',
        'anio'          => 'integer',
        'mes'           => 'integer',
        'fkNodoOrigen'  => 'integer',
        'fkNodoDestino' => 'integer',
        'monto'         => 'decimal:2',
        'fkUsuario'     => 'integer',
    ];

    public function nodoOrigen()
    {
        return $this->belongsTo(PresupuestoNodo::class, 'fkNodoOrigen');
    }

    public function nodoDestino()
    {
        return $this->belongsTo(PresupuestoNodo::class, 'fkNodoDestino');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'fkUsuario');
    }
}
