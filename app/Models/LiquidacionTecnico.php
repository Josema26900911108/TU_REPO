<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LiquidacionTecnico extends Model
{
    use HasFactory;

    protected $table = 'liquidacion_tecnicos';

    protected $fillable = [
        'codigo_liquidacion',
        'fkTienda',
        'fkTecnico',
        'fkUsuarioGenera',
        'fkFolio',
        'fecha_inicio',
        'fecha_fin',
        'total_haberes',
        'total_descuentos',
        'total_neto',
        'estatus',
        'fecha_aceptacion',
        'firma_tecnico_snapshot',
        'ip_aceptacion',
        'observaciones',
    ];
}
