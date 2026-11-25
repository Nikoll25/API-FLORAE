<?php

namespace App\Http\Controllers;
use App\Models\Plant;
use App\Models\SugerenciaIa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Cloudinary\Cloudinary;

class PlantController extends Controller
{
 // Mostrar las plantas disponibles
    public function index()
    {
        $plants = Plant::with(['imagenes', 'cuidados'])
            ->where('estado', 'activa')
            ->get();

        return response()->json($plants);
    }

    // Mostrar todas las plantas para el administrador
    public function adminIndex()
    {
        $plants = Plant::with(['imagenes', 'cuidados'])->get();

        return response()->json($plants);
    }

    // Registrar una planta manualmente o desde una sugerencia de IA
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre_comun' => 'required|string|max:100',
            'nombre_cientifico' => 'required|string|max:150',
            'descripcion' => 'required|string',
            'origen' => 'required|string|max:255',
            'tipo' => 'required|string|max:100',
            'clima' => 'required|string|max:100',
            'size' => 'required|string|max:100',
            'sugerencia_ia_id' => 'nullable|integer|exists:sugerencia_ias,id',
        ]);

        try {
            return DB::transaction(function () use ($datos, $request) {

                // Obtener el id de la sugerencia si fue enviado
                $sugerenciaId = $datos['sugerencia_ia_id'] ?? null;

                // Evitar guardar este campo en la tabla plants
                unset($datos['sugerencia_ia_id']);

                $sugerencia = null;

                // Verificar la sugerencia antes de registrar la planta
                if ($sugerenciaId !== null) {

                    $sugerencia = SugerenciaIa::lockForUpdate()
                        ->find($sugerenciaId);

                    if (!$sugerencia) {
                        return response()->json([
                            'mensaje' => 'La sugerencia no existe.'
                        ], 404);
                    }

                    if ($sugerencia->tipo !== 'planta') {
                        return response()->json([
                            'mensaje' => 'La sugerencia no corresponde a una planta.'
                        ], 422);
                    }

                    if ($sugerencia->estado !== 'pendiente') {
                        return response()->json([
                            'mensaje' => 'La sugerencia ya fue revisada.'
                        ], 409);
                    }
                }

                // Una planta nueva comienza activa
                $datos['estado'] = 'activa';

                $plant = Plant::create($datos);

                // Aceptar la sugerencia después de registrar la planta
                if ($sugerencia) {
                    $sugerencia->update([
                        'estado' => 'aceptada',
                        'administrador_id' => $request->user()->id,
                        'fecha_revision' => now(),
                    ]);
                }

                return response()->json($plant, 201);
            });

        } catch (Throwable $e) {

            Log::error('Error al registrar una planta', [
                'sugerencia_ia_id' => $request->input('sugerencia_ia_id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'mensaje' => 'No se pudo registrar la planta. Inténtalo nuevamente.'
            ], 500);
        }
    }

    // Mostrar el detalle de una planta
    public function show($id)
    {
        $plant = Plant::with(['imagenes', 'cuidados'])
            ->where('estado', 'activa')
            ->findOrFail($id);

        return response()->json($plant);
    }

    // Mostrar una planta para edición administrativa
    public function adminShow($id)
    {
        $plant = Plant::with(['imagenes', 'cuidados'])
            ->findOrFail($id);

        return response()->json($plant);
    }

    // Actualizar una planta
    public function update(Request $request, Plant $plant)
    {
        $datos = $request->validate([
            'nombre_comun' => 'sometimes|required|string|max:100',
            'nombre_cientifico' => 'sometimes|required|string|max:150',
            'descripcion' => 'sometimes|required|string',
            'origen' => 'sometimes|required|string|max:255',
            'tipo' => 'sometimes|required|string|max:100',
            'clima' => 'sometimes|required|string|max:100',
            'size' => 'sometimes|required|string|max:100',
        ]);

        $plant->update($datos);

        return response()->json($plant);
    }

    // Suspender una planta
    public function suspend(Plant $plant)
    {
        $plant->update([
            'estado' => 'suspendida'
        ]);

        return response()->json([
            'mensaje' => 'Planta suspendida correctamente',
            'planta' => $plant
        ]);
    }

    // Reactivar una planta
    public function activate(Plant $plant)
    {
        $plant->update([
            'estado' => 'activa'
        ]);

        return response()->json([
            'mensaje' => 'Planta activada correctamente',
            'planta' => $plant
        ]);
    }

// Eliminar definitivamente una planta y sus registros relacionados
public function destroy(Request $request, Plant $plant)
{
    if (!$request->boolean('confirmar')) {
        return response()->json([
            'mensaje' => 'Debes confirmar la eliminación definitiva de la planta.'
        ], 409);
    }

    try {
        $imagenes = DB::transaction(function () use ($plant) {
            $plant = Plant::lockForUpdate()->findOrFail($plant->id);
            $imagenes = $plant->imagenes()->pluck('public_id');

            // Eliminar las plantas de los jardines y sus registros dependientes
            $plant->plantasJardin()->delete();

            // Eliminar los cuidados y las imágenes
            $plant->cuidados()->delete();
            $plant->imagenes()->delete();
            $plant->delete();

            return $imagenes;
        });

        // Eliminar las imágenes de Cloudinary
        foreach ($imagenes as $publicId) {
            try {
                $cloudinary = new Cloudinary([
                    'cloud' => [
                        'cloud_name' => config('services.cloudinary.cloud_name'),
                        'api_key' => config('services.cloudinary.api_key'),
                        'api_secret' => config('services.cloudinary.api_secret'),
                    ],
                ]);

                $cloudinary->uploadApi()->destroy($publicId);
            } catch (Throwable $e) {
                Log::warning('Error al eliminar imagen de Cloudinary', [
                    'public_id' => $publicId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'mensaje' => 'Planta eliminada correctamente junto con sus registros relacionados.'
        ]);
    } catch (Throwable $e) {
        Log::error('Error al eliminar la planta', [
            'plant_id' => $plant->id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'mensaje' => 'No se pudo eliminar la planta. Inténtalo nuevamente.'
        ], 500);
    }
}
    }
