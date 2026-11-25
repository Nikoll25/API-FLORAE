<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\ImagenPlanta;
use Cloudinary\Cloudinary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImagenPlantaController extends Controller
{
     // Configurar Cloudinary
    private function cloudinary()
    {
        return new Cloudinary([
            'cloud' => [
                'cloud_name' => config('services.cloudinary.cloud_name'),
                'api_key' => config('services.cloudinary.api_key'),
                'api_secret' => config('services.cloudinary.api_secret'),
            ],
            'url' => ['secure' => true],
        ]);
    }

    // Consultar imágenes de una planta
    public function index($plantId)
    {
        $planta = Plant::findOrFail($plantId);

        return response()->json(
            $planta->imagenes()
                ->orderByDesc('es_principal')
                ->get()
        );
    }

    // Subir imagen a Cloudinary
    public function store(Request $request, $plantId)
    {
        $planta = Plant::findOrFail($plantId);

        $request->validate([
            'imagen' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $file = $request->file('imagen');
        $cloudinary = $this->cloudinary();

        $resultado = $cloudinary->uploadApi()->upload(
            $file->getRealPath(),
            [
                'folder' => 'florae/plantas',
                'resource_type' => 'image',
            ]
        );

        try {
            $imagen = DB::transaction(function () use (
                $planta,
                $file,
                $resultado
            ) {
                $tieneImagenPrincipal = $planta->imagenes()
                    ->where('es_principal', true)
                    ->exists();

                return ImagenPlanta::create([
                    'plant_id' => $planta->id,
                    'nombre_archivo' => $file->getClientOriginalName(),
                    'ruta' => $resultado['secure_url'],
                    'public_id' => $resultado['public_id'],
                    'es_principal' => !$tieneImagenPrincipal,
                ]);
            });

        } catch (\Throwable $error) {
            try {
                $cloudinary->uploadApi()
                    ->destroy($resultado['public_id']);
            } catch (\Throwable $errorCloudinary) {
                Log::warning('Error eliminando imagen nueva', [
                    'error' => $errorCloudinary->getMessage(),
                ]);
            }

            throw $error;
        }

        return response()->json([
            'mensaje' => 'Imagen agregada correctamente',
            'imagen' => $imagen,
        ], 201);
    }

    // Establecer una imagen como principal
    public function principal($plantId, $imagenId)
    {
        $planta = Plant::findOrFail($plantId);

        $imagen = DB::transaction(function () use (
            $planta,
            $imagenId
        ) {
            $imagen = $planta->imagenes()
                ->findOrFail($imagenId);

            $planta->imagenes()->update([
                'es_principal' => false,
            ]);

            $imagen->update([
                'es_principal' => true,
            ]);

            return $imagen->fresh();
        });

        return response()->json([
            'mensaje' => 'Imagen principal actualizada',
            'imagen' => $imagen,
        ]);
    }

    // Eliminar imagen
    public function destroy($plantId, $imagenId)
    {
        $planta = Plant::findOrFail($plantId);

        $imagen = $planta->imagenes()
            ->findOrFail($imagenId);

        $publicId = $imagen->public_id;
        $eraPrincipal = $imagen->es_principal;

        DB::transaction(function () use (
            $planta,
            $imagen,
            $eraPrincipal
        ) {
            $imagen->delete();

            if ($eraPrincipal) {
                $siguiente = $planta->imagenes()
                    ->orderBy('id')
                    ->first();

                if ($siguiente) {
                    $siguiente->update([
                        'es_principal' => true,
                    ]);
                }
            }
        });

        if (!empty($publicId)) {
            try {
                $this->cloudinary()
                    ->uploadApi()
                    ->destroy($publicId);

            } catch (\Throwable $error) {
                Log::warning('No se pudo eliminar imagen de Cloudinary', [
                    'public_id' => $publicId,
                    'error' => $error->getMessage(),
                ]);
            }
        }

        return response()->json([
            'mensaje' => 'Imagen eliminada correctamente',
        ]);
    }
}
