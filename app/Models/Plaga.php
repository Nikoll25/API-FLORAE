<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plaga extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre_comun',
        'nombre_cientifico',
        'descripcion',
        'sintoma_1',
        'sintoma_2',
        'sintoma_3',
        'sintoma_4',
        'estado',
    ];

    // Imágenes de la plaga ordenadas por la principal
    public function imagenes()
    {
        return $this->hasMany(ImagenPlaga::class, 'plaga_id')
            ->orderByDesc('es_principal')
            ->orderBy('id');
    }

    // Tratamientos asociados
    public function tratamientos()
    {
        return $this->hasMany(Tratamiento::class, 'plaga_id');
    }

    // Plagas registradas en los jardines
    public function plagasJardin()
    {
        return $this->hasMany(PlagaJardin::class, 'plaga_id');
    }
}
