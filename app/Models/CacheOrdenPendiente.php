<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CacheOrdenPendiente extends Model
{
    use HasFactory;

    protected $table = 'cache_ordenes_pendientes';

    protected $fillable = [
        'orden_8',
        'fkExpediente',
        'fkTienda',
        'centro',
        'fkTecnico',
        'items_json',
    ];

    protected $casts = [
        'items_json' => 'array',
    ];
}
