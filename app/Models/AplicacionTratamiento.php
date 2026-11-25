<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AplicacionTratamiento extends Model
{
    use HasFactory;
    protected $table = 'aplicacion_tratamientos';

    protected $fillable = [
        'historial_plaga_id',
        'tratamiento_id',
        'fecha_inicio',
        'fecha_fin',
        'duracion_dias',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
    ];

    // Relación uno a muchos (inversa) con HistorialPlaga
    public function historialPlaga()
    {
        return $this->belongsTo('App\Models\HistorialPlaga');
    }

    // Relación uno a muchos (inversa) con Tratamiento
    public function tratamiento()
    {
        return $this->belongsTo('App\Models\Tratamiento');
    }

    // Relación uno a muchos con MedicamentoAplicacion
    public function medicamentosAplicados()
    {
        return $this->hasMany('App\Models\MedicamentoAplicacion');
    }

    // Relación uno a muchos con Notificacion
    public function notificaciones()
    {
        return $this->hasMany('App\Models\Notificacion');
    }
    public function getEstadoAttribute()
    {
        return now()->startOfDay()->gt($this->fecha_fin)
            ? 'Finalizado'
            : 'Activo';
    }
}
