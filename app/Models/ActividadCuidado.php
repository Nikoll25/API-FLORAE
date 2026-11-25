<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActividadCuidado extends Model
{
    use HasFactory;
      protected $table = 'actividad_cuidados';

    protected $fillable = [
        'planta_jardin_id',
        'plant_care_id',
        'fecha_programada',
        'fecha_realizacion',
        'estado',
    ];

    protected $casts = [
        'fecha_programada' => 'date',
        'fecha_realizacion' => 'date',
    ];

    // Relación uno a muchos (inversa) con PlantaJardin
    public function plantaJardin(){
        return $this->belongsTo('App\Models\PlantaJardin');
    }

    // Relación uno a muchos (inversa) con PlantCare
    public function plantCare(){
        return $this->belongsTo('App\Models\PlantCare');
    }

    // Relación uno a muchos con Notificacion
    public function notificaciones(){
        return $this->hasMany('App\Models\Notificacion');
    }
}
