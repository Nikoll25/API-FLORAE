<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConsumoIa extends Model
{
    use HasFactory;

    protected $table = 'consumo_ias';

    protected $fillable = [
        'usuario_id',
        'suscripcion_id',
        'fecha_consumo',
        'cantidad_creditos',
    ];

    protected $casts = [
        'fecha_consumo' => 'datetime',
        'cantidad_creditos' => 'integer',
    ];

    // Usuario que realizó la consulta
    public function user()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    // Suscripción asociada al consumo
    public function suscripcion()
    {
        return $this->belongsTo(Suscripcion::class, 'suscripcion_id');
    }
}
