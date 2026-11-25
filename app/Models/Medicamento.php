<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Medicamento extends Model
{
    use HasFactory;
     protected $fillable = [
        'nombre',
        'descripcion',
        'instrucciones',
        'imagen',
        'estado',
        'dosis',
        'frecuencia',
    ];

    public function tratamientos()
    {
        return $this->belongsToMany(
            Tratamiento::class,
            'medicamento_tratamientos',
            'medicamento_id',
            'tratamiento_id'
        )->withTimestamps();
    }

    public function aplicaciones()
    {
        return $this->hasMany(MedicamentoAplicacion::class);
    }
}
