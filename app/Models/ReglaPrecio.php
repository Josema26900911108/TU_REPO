<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReglaPrecio extends Model
{
    use HasFactory;

    protected $table = 'reglas_precios';

    protected $fillable = [
        'nombre',
        'tipo_regla',
        'cantidad_minima',
        'cantidad_paso',
        'tipo_beneficio',
        'valor_beneficio',
        'producto_bonificacion_id', // <-- Agregado
        'fecha_inicio',
        'fecha_fin',
        'prioritaria',
        'requiere_confirmacion',    // <-- Agregado
        'fkTienda',                 // <-- Agregado
        'activo'
    ];

    protected $casts = [
        'fecha_inicio'          => 'datetime',
        'fecha_fin'             => 'datetime',
        'prioritaria'           => 'boolean',
        'requiere_confirmacion' => 'boolean',
        'activo'                => 'boolean',
    ];

    public function productos()
    {
        return $this->belongsToMany(Producto::class, 'producto_regla_precio');
    }

    public function productoBonificado()
    {
        return $this->belongsTo(Producto::class, 'producto_bonificacion_id');
    }

    public function aplicaciones()
    {
        return $this->hasMany(ReglaPrecioAplicacion::class, 'regla_id');
    }

    // Scope para el listado administrativo (muestra activas, incluso si su fecha es futura)
    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    // Scope para punto de venta (activas + dentro de rango de fechas)
    public function scopeVigentes($query)
    {
        return $query->where('activo', true)
            ->where(function ($q) {
                $q->whereNull('fecha_inicio')->orWhere('fecha_inicio', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('fecha_fin')->orWhere('fecha_fin', '>=', now());
            });
    }
}
