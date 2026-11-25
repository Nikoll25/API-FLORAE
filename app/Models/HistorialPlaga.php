<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistorialPlaga extends Model
{
    use HasFactory;

    protected $table = 'historial_plagas';

    protected $fillable = [
        'plaga_jardin_id',
        'fecha_deteccion',
        'fecha_erradicacion',
    ];

    protected $casts = [
        'fecha_deteccion' => 'datetime',
        'fecha_erradicacion' => 'datetime',
    ];

    public function plagaJardin()
    {
        return $this->belongsTo(PlagaJardin::class, 'plaga_jardin_id');
    }

    public function aplicacionesTratamientos()
    {
        return $this->hasMany(AplicacionTratamiento::class, 'historial_plaga_id');
    }

    public function getEstadoAttribute()
    {
        return $this->fecha_erradicacion === null
            ? 'Activa'
            : 'Erradicada';
    }
}
