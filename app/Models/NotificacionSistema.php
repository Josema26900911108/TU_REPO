<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotificacionSistema extends Model
{
    use HasFactory;

    protected $table = 'notificaciones_sistema';

    protected $fillable = [
        'fkTienda',
        'nivel',
        'titulo',
        'mensaje',
        'url_accion',
        'leida',
    ];

    protected $casts = [
        'fkTienda' => 'integer',
        'leida'    => 'boolean',
    ];
}
