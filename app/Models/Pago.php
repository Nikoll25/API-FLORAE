<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    use HasFactory;
     protected $table = 'pagos';

    protected $fillable = [
        'suscripcion_id',
        'monto',
        'metodo_pago',
        'referencia_pago',
        'fecha_pago',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'fecha_pago' => 'datetime',
    ];

    // Relación uno a muchos (inversa) con Suscripcion
    public function suscripcion(){
        return $this->belongsTo('App\Models\Suscripcion');
    }
}
