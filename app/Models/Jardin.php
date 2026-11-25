<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Jardin extends Model
{
    use HasFactory;

     protected $fillable = [
        'user_id',
    ];

    // Relación uno a uno (inversa) con User
    public function user(){
        return $this->belongsTo('App\Models\User');
    }

    // Relación muchos a muchos con Plant
    public function plantas(){
        return $this->belongsToMany('App\Models\Plant', 'planta_jardins','jardin_id','planta_id'
        );
    }

    // Relación uno a muchos con PlantaJardin
    public function plantasJardin(){
        return $this->hasMany('App\Models\PlantaJardin');
    }
}
