<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Suscripcion extends Model
{
    use HasFactory;

    protected $table = 'suscripcions';

    protected $fillable = [
        'usuario_id',
        'plan_id',
        'fecha_inicio',
        'fecha_vencimiento',
        'estado',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_vencimiento' => 'date',
    ];

    // Usuario al que pertenece la suscripción
    public function user()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    // Plan asociado a la suscripción
    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    // Pagos asociados a la suscripción
    public function pagos()
    {
        return $this->hasMany(Pago::class, 'suscripcion_id');
    }

    // Consumos de IA asociados a la suscripción
    public function consumosIa()
    {
        return $this->hasMany(ConsumoIa::class, 'suscripcion_id');
    }
}
