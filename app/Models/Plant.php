<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plant extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre_comun',
        'nombre_cientifico',
        'descripcion',
        'origen',
        'tipo',
        'clima',
        'size',
        'estado',
    ];

    // Relación uno a muchos con ImagenPlanta
    public function imagenes()
    {
        return $this->hasMany('App\Models\ImagenPlanta')
            ->orderByDesc('es_principal')
            ->orderBy('id');
    }

    // Relación uno a muchos con PlantCare
    public function cuidados()
    {
        return $this->hasMany('App\Models\PlantCare');
    }

    // Relación muchos a muchos con Jardin
    public function jardines()
    {
        return $this->belongsToMany(
            'App\Models\Jardin',
            'planta_jardins',
            'planta_id',
            'jardin_id'
        );
    }

    public function plantasJardin()
    {
        return $this->hasMany(PlantaJardin::class, 'planta_id');
    }
}
