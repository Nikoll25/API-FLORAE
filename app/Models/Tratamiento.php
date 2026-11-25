<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tratamiento extends Model
{
    use HasFactory;

    protected $fillable = [
        'plaga_id',
        'nombre',
        'descripcion',
        'duracion_dias',
        'estado',
        'paso_1',
        'paso_2',
        'paso_3',
        'paso_4',
        'paso_5',
    ];

    public function plaga()
    {
        return $this->belongsTo(Plaga::class, 'plaga_id');
    }

    public function medicamentos()
    {
        return $this->belongsToMany(Medicamento::class, 'medicamento_tratamientos', 'tratamiento_id', 'medicamento_id')->withTimestamps();
    }

    public function aplicacionesTratamientos()
    {
        return $this->hasMany(AplicacionTratamiento::class, 'tratamiento_id');
    }
}
