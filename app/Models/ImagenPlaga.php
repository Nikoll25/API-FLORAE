<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImagenPlaga extends Model
{
    use HasFactory;

    protected $table = 'imagen_plagas';

    protected $fillable = [
        'nombre_archivo',
        'ruta',
        'public_id',
        'es_principal',
        'plaga_id',
    ];

    protected $casts = [
        'es_principal' => 'boolean',
    ];

    // Plaga a la que pertenece la imagen
    public function plaga()
    {
        return $this->belongsTo(Plaga::class, 'plaga_id');
    }
}
