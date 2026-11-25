<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SugerenciaIa extends Model
{
 use HasFactory;

    protected $table = 'sugerencia_ias';

    protected $fillable = [
        'tipo',
        'nombre_comun',
        'nombre_cientifico',
        'descripcion',
        'estado',
        'administrador_id',
        'fecha_revision',
    ];

    protected $casts = [
        'fecha_revision' => 'datetime',
    ];

    // Administrador que revisó la sugerencia
    public function administrador()
    {
        return $this->belongsTo(
            User::class,
            'administrador_id'
        );
    }

    // Notificaciones generadas por la sugerencia
    public function notificaciones()
    {
        return $this->hasMany(
            Notificacion::class,
            'sugerencia_ia_id'
        );
    }
}
