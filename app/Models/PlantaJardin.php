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
    ];

    public function jardin()
    {
        return $this->belongsTo(Jardin::class, 'jardin_id');
    }

    public function plant()
    {
        return $this->belongsTo(Plant::class, 'planta_id');
    }

    public function plagasJardin()
    {
        return $this->hasMany(PlagaJardin::class, 'planta_jardin_id');
    }

    public function actividades()
    {
        return $this->hasMany(ActividadCuidado::class, 'planta_jardin_id');
    }
}
