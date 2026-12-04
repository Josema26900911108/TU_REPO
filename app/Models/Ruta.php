<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ruta extends Model
{

protected $fillable = [
    'fkTienda',
    'nombre',
    'tipo_ciclo',
    'duracion_dias',
    'fecha_inicio',
    'centro_costos',
    'estatus',
];
    // Obtener todos los clientes asignados a esta ruta
    public function clientes()
    {
        return $this->belongsToMany(Cliente::class, 'ruta_dia_cliente')
                    ->withPivot('dia_semana', 'orden')
                    ->withTimestamps();
    }
}
