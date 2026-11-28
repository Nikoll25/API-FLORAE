<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlantaJardin extends Model
{
    use HasFactory;

    protected $table = 'planta_jardins';

    protected $fillable = [
        'jardin_id',
        'planta_id',
        'alias',
    ];

    // Jardín al que pertenece el ejemplar
    public function jardin()
    {
        return $this->belongsTo(Jardin::class, 'jardin_id');
    }

    // Planta del catálogo
    public function plant()
    {
        return $this->belongsTo(Plant::class, 'planta_id');
    }

    // Plagas registradas en el ejemplar
    public function plagasJardin()
    {
        return $this->hasMany(PlagaJardin::class, 'planta_jardin_id');
    }

    // Actividades de cuidado del ejemplar
    public function actividades()
    {
        return $this->hasMany(ActividadCuidado::class, 'planta_jardin_id');
    }
}
