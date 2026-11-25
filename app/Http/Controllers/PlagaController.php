<?php

namespace App\Http\Controllers;

use App\Models\Plaga;
use App\Models\SugerenciaIa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;
use Cloudinary\Cloudinary;

class PlagaController extends Controller
{
    // Listar todas las plagas del catálogo
    public function index(Request $request)
    {
        $consulta = Plaga::with('imagenes')
            ->withCount([
                'plagasJardin',
                'tratamientos'
            ]);

        // Filtrar por estado
        if ($request->filled('estado')) {
            $request->validate([
                'estado' => [
                    Rule::in(['activo', 'suspendido'])
                ]
            ]);

            $consulta->where(
                'estado',
                $request->estado
            );
        }

        // Buscar por nombre común o científico
        if ($request->filled('buscar')) {
            $busqueda = $request->buscar;

            $consulta->where(function ($query) use ($busqueda) {
                $query->where(
                    'nombre_comun',
                    'ilike',
                    '%' . $busqueda . '%'
                )->orWhere(
                    'nombre_cientifico',
                    'ilike',
                    '%' . $busqueda . '%'
                );
            });
        }

        $plagas = $consulta
            ->orderBy('nombre_comun')
            ->get();

        return response()->json([
            'mensaje' => 'Plagas consultadas correctamente',
            'plagas' => $plagas
        ], 200);
    }

    // Consultar las plagas disponibles
    public function publicIndex()
    {
        $plagas = Plaga::with('imagenes')
            ->where('estado', 'activo')
            ->orderBy('nombre_comun')
            ->get();

        return response()->json([
            'mensaje' => 'Plagas consultadas correctamente',
            'plagas' => $plagas
        ]);
    }

    // Consultar una plaga
    public function publicShow($id)
    {
        $plaga = Plaga::with([
            'imagenes',
            'tratamientos' => function ($query) {
                $query->where('estado', 'activo');
            }
        ])
            ->where('estado', 'activo')
            ->findOrFail($id);

        return response()->json([
            'mensaje' => 'Plaga consultada correctamente',
            'plaga' => $plaga
        ]);
    }

    // Registrar una plaga manualmente o desde una sugerencia de IA
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre_comun' => [
                'required',
                'string',
                'max:100'
            ],
            'nombre_cientifico' => [
                'required',
                'string',
                'max:150'
            ],
            'descripcion' => [
                'required',
                'string'
            ],
            'sintoma_1' => [
                'required',
                'string',
                'max:255'
            ],
            'sintoma_2' => [
                'nullable',
                'string',
                'max:255'
            ],
            'sintoma_3' => [
                'nullable',
                'string',
                'max:255'
            ],
            'sintoma_4' => [
                'nullable',
                'string',
                'max:255'
            ],
            'sugerencia_ia_id' => [
                'nullable',
                'integer',
                'exists:sugerencia_ias,id'
            ]
        ]);

        try {
            return DB::transaction(function () use ($datos, $request) {

                // Obtener el id de la sugerencia si fue enviado
                $sugerenciaId = $datos['sugerencia_ia_id'] ?? null;

                // Evitar guardar este campo en la tabla plagas
                unset($datos['sugerencia_ia_id']);

                $sugerencia = null;

                // Verificar la sugerencia antes de registrar la plaga
                if ($sugerenciaId !== null) {

                    $sugerencia = SugerenciaIa::lockForUpdate()
                        ->find($sugerenciaId);

                    if (!$sugerencia) {
                        return response()->json([
                            'mensaje' => 'La sugerencia no existe.'
                        ], 404);
                    }

                    if ($sugerencia->tipo !== 'plaga') {
                        return response()->json([
                            'mensaje' => 'La sugerencia no corresponde a una plaga.'
                        ], 422);
                    }

                    if ($sugerencia->estado !== 'pendiente') {
                        return response()->json([
                            'mensaje' => 'La sugerencia ya fue revisada.'
                        ], 409);
                    }
                }

                // Una plaga nueva comienza activa
                $datos['estado'] = 'activo';

                $plaga = Plaga::create($datos);

                // Aceptar la sugerencia después de registrar la plaga
                if ($sugerencia) {
                    $sugerencia->update([
                        'estado' => 'aceptada',
                        'administrador_id' => $request->user()->id,
                        'fecha_revision' => now(),
                    ]);
                }

                return response()->json([
                    'mensaje' => 'Plaga registrada correctamente',
                    'plaga' => $plaga
                ], 201);
            });

        } catch (Throwable $e) {

            Log::error('Error al registrar una plaga', [
                'sugerencia_ia_id' => $request->input('sugerencia_ia_id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'mensaje' => 'No se pudo registrar la plaga. Inténtalo nuevamente.'
            ], 500);
        }
    }

    // Mostrar una plaga específica
    public function show($id)
    {
        $plaga = Plaga::with([
            'imagenes',
            'tratamientos'
        ])
            ->withCount('plagasJardin')
            ->findOrFail($id);

        return response()->json([
            'mensaje' => 'Plaga consultada correctamente',
            'plaga' => $plaga
        ], 200);
    }

    // Actualizar los datos de una plaga
    public function update(Request $request, $id)
    {
        $plaga = Plaga::findOrFail($id);

        $datos = $request->validate([
            'nombre_comun' => [
                'sometimes',
                'required',
                'string',
                'max:100'
            ],
            'nombre_cientifico' => [
                'sometimes',
                'required',
                'string',
                'max:150'
            ],
            'descripcion' => [
                'sometimes',
                'required',
                'string'
            ],
            'sintoma_1' => [
                'sometimes',
                'required',
                'string',
                'max:255'
            ],
            'sintoma_2' => [
                'sometimes',
                'nullable',
                'string',
                'max:255'
            ],
            'sintoma_3' => [
                'sometimes',
                'nullable',
                'string',
                'max:255'
            ],
            'sintoma_4' => [
                'sometimes',
                'nullable',
                'string',
                'max:255'
            ]
        ]);

        $plaga->update($datos);

        return response()->json([
            'mensaje' => 'Plaga actualizada correctamente',
            'plaga' => $plaga->fresh()
        ], 200);
    }

    // Suspender una plaga del catálogo
    public function suspender($id)
    {
        $plaga = Plaga::findOrFail($id);

        if ($plaga->estado === 'suspendido') {
            return response()->json([
                'mensaje' => 'La plaga ya está suspendida',
                'plaga' => $plaga
            ], 200);
        }

        $plaga->update([
            'estado' => 'suspendido'
        ]);

        return response()->json([
            'mensaje' => 'Plaga suspendida correctamente',
            'plaga' => $plaga
        ], 200);
    }

    // Reactivar una plaga del catálogo
    public function reactivar($id)
    {
        $plaga = Plaga::findOrFail($id);

        if ($plaga->estado === 'activo') {
            return response()->json([
                'mensaje' => 'La plaga ya está activa',
                'plaga' => $plaga
            ], 200);
        }

        $plaga->update([
            'estado' => 'activo'
        ]);

        return response()->json([
            'mensaje' => 'Plaga reactivada correctamente',
            'plaga' => $plaga
        ], 200);
    }

   // Eliminar definitivamente una plaga
public function destroy(Request $request, $id)
{
    if (!$request->boolean('confirmar')) {
        return response()->json([
            'mensaje' => 'Debes confirmar la eliminación definitiva de la plaga.'
        ], 409);
    }

    try {
        $imagenes = DB::transaction(function () use ($id) {
            $plaga = Plaga::lockForUpdate()->findOrFail($id);
            $imagenes = $plaga->imagenes()->pluck('public_id');

            // Eliminar los registros de los jardines y sus historiales
            $plaga->plagasJardin()->delete();

            // Eliminar las aplicaciones de los tratamientos asociados
            DB::table('aplicacion_tratamientos')
                ->whereIn('tratamiento_id', $plaga->tratamientos()->select('id'))
                ->delete();

            // Eliminar tratamientos, imágenes y plaga
            $plaga->tratamientos()->delete();
            $plaga->imagenes()->delete();
            $plaga->delete();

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
                Log::warning('Error al eliminar imagen de plaga', [
                    'public_id' => $publicId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json([
            'mensaje' => 'Plaga eliminada correctamente junto con sus registros relacionados.'
        ]);
    } catch (Throwable $e) {
        Log::error('Error al eliminar la plaga', [
            'plaga_id' => $id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'mensaje' => 'No se pudo eliminar la plaga. Inténtalo nuevamente.'
        ], 500);
    }
}
}
