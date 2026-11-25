<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlagaJardin extends Model
{
    use HasFactory;

    protected $table = 'plaga_jardins';

    protected $fillable = [
        'planta_jardin_id',
        'plaga_id',
        'estado',
    ];

    public function plantaJardin()
    {
        return $this->belongsTo(PlantaJardin::class, 'planta_jardin_id');
    }

    public function plaga()
    {
        return $this->belongsTo(Plaga::class, 'plaga_id');
    }

    public function historialPlagas()
    {
        return $this->hasMany(HistorialPlaga::class, 'plaga_jardin_id');
    }
}
