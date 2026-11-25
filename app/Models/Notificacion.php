<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model
{
    use HasFactory;

    protected $table = 'notificacions';

    protected $fillable = [
        'usuario_id',
        'actividad_cuidado_id',
        'aplicacion_tratamiento_id',
        'sugerencia_ia_id',
        'tipo',
        'titulo',
        'mensaje',
        'fecha_envio',
        'fecha_lectura',
    ];

    protected $casts = [
        'fecha_envio' => 'datetime',
        'fecha_lectura' => 'datetime',
    ];

    // Usuario que recibe la notificación
    public function user()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    // Actividad relacionada con la notificación
    public function actividadCuidado()
    {
        return $this->belongsTo(
            ActividadCuidado::class,
            'actividad_cuidado_id'
        );
    }

    // Tratamiento relacionado con la notificación
    public function aplicacionTratamiento()
    {
        return $this->belongsTo(
            AplicacionTratamiento::class,
            'aplicacion_tratamiento_id'
        );
    }

    // Sugerencia relacionada con la notificación
    public function sugerenciaIa()
    {
        return $this->belongsTo(
            SugerenciaIa::class,
            'sugerencia_ia_id'
        );
    }
}
