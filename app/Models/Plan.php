<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasFactory;

    protected $table = 'plans';

    protected $fillable = [
        'nombre',
        'descripcion',
        'precio',
        'creditos_mensuales',
        'estado',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'creditos_mensuales' => 'integer',
    ];

    // Suscripciones asociadas al plan
    public function suscripciones()
    {
        return $this->hasMany(Suscripcion::class, 'plan_id');
    }
}
