<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ImagenPlanta extends Model
{
    use HasFactory;
    protected $table = 'imagen_plantas';

    protected $fillable = [
        'nombre_archivo',
        'ruta',
        'public_id',
        'es_principal',
        'plant_id',
    ];

    protected $casts = [
        'es_principal' => 'boolean',
    ];

    // Relación uno a muchos (inversa) con Plant
    public function plant()
    {
        return $this->belongsTo('App\Models\Plant');
    }
}
