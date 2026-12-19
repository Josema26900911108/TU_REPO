<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banco extends Model
{
    use HasFactory;

    protected $table = 'bancos';

    protected $fillable = [
        'fkTienda',
        'nombre',
        'numero_cuenta',
        'tipo_cuenta',
        'moneda',
        'fkCuentaContable',
        'estado',
    ];

    public function cuentaContable()
    {
        return $this->belongsTo(CuentaContable::class, 'fkCuentaContable', 'id');
    }
}
