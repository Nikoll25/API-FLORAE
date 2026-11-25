<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicamentoAplicacion extends Model
{
    use HasFactory;

    protected $table = 'medicamento_aplicacions';

    protected $fillable = [
        'aplicacion_tratamiento_id',
        'medicamento_id',
    ];

    // Relación uno a muchos (inversa) con AplicacionTratamiento
    public function aplicacionTratamiento(){
        return $this->belongsTo('App\Models\AplicacionTratamiento');
    }

    // Relación uno a muchos (inversa) con Medicamento
    public function medicamento(){
        return $this->belongsTo('App\Models\Medicamento');
    }
}
