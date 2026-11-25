<?php

namespace App\Http\Controllers;

use App\Models\Plaga;
use App\Models\ImagenPlaga;
use Cloudinary\Cloudinary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImagenPlagaController extends Controller
{
    // Configuración de Cloudinary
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

    // Consultar imágenes de una plaga
    public function index($plagaId)
    {
        $plaga = Plaga::findOrFail($plagaId);

        return response()->json(
            $plaga->imagenes()
                ->orderByDesc('es_principal')
                ->get()
        );
    }

    // Subir una imagen a Cloudinary
    public function store(Request $request, $plagaId)
    {
        $plaga = Plaga::findOrFail($plagaId);

        $request->validate([
            'imagen' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $file = $request->file('imagen');
        $cloudinary = $this->cloudinary();

        $resultado = $cloudinary->uploadApi()->upload(
            $file->getRealPath(),
            [
                'folder' => 'florae/plagas',
                'resource_type' => 'image',
            ]
        );

        try {
            $imagen = DB::transaction(function () use (
                $plaga,
                $file,
                $resultado
            ) {
                $tienePrincipal = $plaga->imagenes()
                    ->where('es_principal', true)
                    ->exists();

                return ImagenPlaga::create([
                    'plaga_id' => $plaga->id,
                    'nombre_archivo' => $file->getClientOriginalName(),
                    'ruta' => $resultado['secure_url'],
                    'public_id' => $resultado['public_id'],
                    'es_principal' => !$tienePrincipal,
                ]);
            });

        } catch (\Throwable $error) {
            try {
                $cloudinary->uploadApi()
                    ->destroy($resultado['public_id']);
            } catch (\Throwable $errorCloudinary) {
                Log::warning('No se pudo limpiar imagen de plaga', [
                    'error' => $errorCloudinary->getMessage(),
                ]);
            }

            throw $error;
        }

        return response()->json([
            'mensaje' => 'Imagen de plaga agregada correctamente',
            'imagen' => $imagen,
        ], 201);
    }

    // Establecer imagen principal
    public function principal($plagaId, $imagenId)
    {
        $plaga = Plaga::findOrFail($plagaId);

        $imagen = DB::transaction(function () use (
            $plaga,
            $imagenId
        ) {
            $imagen = $plaga->imagenes()
                ->findOrFail($imagenId);

            $plaga->imagenes()->update([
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

    // Eliminar una imagen
    public function destroy($plagaId, $imagenId)
    {
        $plaga = Plaga::findOrFail($plagaId);

        $imagen = $plaga->imagenes()
            ->findOrFail($imagenId);

        $publicId = $imagen->public_id;
        $eraPrincipal = $imagen->es_principal;

        DB::transaction(function () use (
            $plaga,
            $imagen,
            $eraPrincipal
        ) {
            $imagen->delete();

            if ($eraPrincipal) {
                $siguiente = $plaga->imagenes()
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
