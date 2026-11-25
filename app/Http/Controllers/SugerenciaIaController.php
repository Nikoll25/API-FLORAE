<?php

namespace App\Http\Controllers;

use App\Models\SugerenciaIa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SugerenciaIaController extends Controller
{
    // Consultar las sugerencias
    public function index(Request $request)
    {
        $datos = $request->validate([
            'tipo' => 'nullable|in:planta,plaga',
            'estado' => 'nullable|in:pendiente,aceptada,rechazada',
            'buscar' => 'nullable|string|max:150',
        ]);

        try {
            $consulta = SugerenciaIa::with(
                'administrador:id,nombre'
            );

            // Filtrar por tipo
            if (!empty($datos['tipo'])) {
                $consulta->where('tipo', $datos['tipo']);
            }

            // Filtrar por estado
            if (!empty($datos['estado'])) {
                $consulta->where('estado', $datos['estado']);
            }

            // Buscar por nombre común o científico
            if (!empty($datos['buscar'])) {
                $buscar = trim($datos['buscar']);

                $consulta->where(function ($q) use ($buscar) {
                    $q->where(
                        'nombre_comun',
                        'ilike',
                        "%{$buscar}%"
                    )->orWhere(
                        'nombre_cientifico',
                        'ilike',
                        "%{$buscar}%"
                    );
                });
            }

            $sugerencias = $consulta
                ->latest()
                ->paginate(15);
            return response()->json([
                'mensaje' => 'Sugerencias consultadas correctamente',
                'sugerencias' => $sugerencias,
                'pendientes' => SugerenciaIa::where(
                    'estado',
                    'pendiente'
                )->count(),
            ], 200);
        } catch (Throwable $e) {
            Log::error('Error al consultar sugerencias IA', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar las sugerencias.',
            ], 500);
        }
    }

    // Consultar una sugerencia
    public function show($id)
    {
        try {
            $sugerencia = SugerenciaIa::with(
                'administrador:id,nombre'
            )->find($id);

            if (!$sugerencia) {
                return response()->json([
                    'mensaje' => 'La sugerencia no existe.',
                ], 404);
            }

            return response()->json([
                'mensaje' => 'Sugerencia consultada correctamente',
                'sugerencia' => $sugerencia,
            ], 200);
        } catch (Throwable $e) {
            Log::error('Error al consultar sugerencia IA', [
                'sugerencia_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo consultar la sugerencia.',
            ], 500);
        }
    }

    // Preparar los datos para aceptar la sugerencia
    public function aceptar($id)
    {
        try {
            $sugerencia = SugerenciaIa::find($id);

            if (!$sugerencia) {
                return response()->json([
                    'mensaje' => 'La sugerencia no existe.',
                ], 404);
            }

            if ($sugerencia->estado !== 'pendiente') {
                return response()->json([
                    'mensaje' => 'Esta sugerencia ya fue revisada.',
                ], 409);
            }

            // Preparamos los datos del formulario
            return response()->json([
                'mensaje' => 'Datos preparados para el registro',
                'sugerencia_id' => $sugerencia->id,
                'tipo' => $sugerencia->tipo,
                'datos' => [
                    'nombre_comun' => $sugerencia->nombre_comun,
                    'nombre_cientifico' => $sugerencia->nombre_cientifico,
                    'descripcion' => $sugerencia->descripcion,
                ],
            ], 200);
        } catch (Throwable $e) {
            Log::error('Error al preparar sugerencia IA', [
                'sugerencia_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo preparar la sugerencia.',
            ], 500);
        }
    }

    // Rechazar una sugerencia
    public function rechazar(Request $request, $id)
    {
        try {
            return DB::transaction(function () use ($request, $id) {

                $sugerencia = SugerenciaIa::lockForUpdate()
                    ->find($id);

                if (!$sugerencia) {
                    return response()->json([
                        'mensaje' => 'La sugerencia no existe.',
                    ], 404);
                }

                if ($sugerencia->estado !== 'pendiente') {
                    return response()->json([
                        'mensaje' => 'Esta sugerencia ya fue revisada.',
                    ], 409);
                }

                // Registramos la revisión
                $sugerencia->update([
                    'estado' => 'rechazada',
                    'administrador_id' => $request->user()->id,
                    'fecha_revision' => now(),
                ]);

                return response()->json([
                    'mensaje' => 'Sugerencia rechazada correctamente',
                    'sugerencia' => $sugerencia->fresh(),
                ], 200);
            });
        } catch (Throwable $e) {
            Log::error('Error al rechazar sugerencia IA', [
                'sugerencia_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo rechazar la sugerencia.',
            ], 500);
        }
    }
}
