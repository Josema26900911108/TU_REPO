<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvidenciaFotograficaArqueo extends Model
{
    use HasFactory;

    protected $table = 'evidencia_fotografica_arqueo';

    protected $fillable = [
        'fkTienda',
        'idArqueoCaja',
        'numero_documento',
        'nombre_archivo',
        'fotografia',
        'fkUsuario',
    ];
}
