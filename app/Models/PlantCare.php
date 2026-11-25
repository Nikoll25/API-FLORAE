<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlantCare extends Model
{
    use HasFactory;
     protected $fillable = [
        'plant_id',
        'tipo',
        'descripcion',
        'frecuencia_dias',
    ];

    // Relación uno a muchos (inversa) con Plant
    public function plant(){
        return $this->belongsTo('App\Models\Plant');
    }

    // Relación uno a muchos con ActividadCuidado
    public function actividades(){
        return $this->hasMany('App\Models\ActividadCuidado');
    }
}
