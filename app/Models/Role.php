<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;
     protected $fillable = [
        'nombre',
        'descripcion',
    ];

    // Relación uno a muchos con User
     public function users(){
        return $this->hasMany('App\Models\User');
    }
}
