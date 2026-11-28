<?php

namespace App\Http\Controllers;

use App\Models\Jardin;
use App\Models\Plant;
use App\Models\PlantaJardin;
use App\Models\ActividadCuidado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlantaJardinController extends Controller
{
    // Mostrar todas las plantas del jardín del usuario
    public function index(Request $request)
    {
        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        $plantas = PlantaJardin::with([
            'plant.imagenes',
            'plant.cuidados'
        ])
            ->where('jardin_id', $jardin->id)
            ->get();

        return response()->json([
            'mensaje' => 'Plantas del jardín consultadas correctamente',
            'plantas' => $plantas
        ], 200);
    }

    // Agregar un ejemplar al jardín y generar sus cuidados
    public function store(Request $request)
    {
        $datos = $request->validate([
            'planta_id' => 'required|integer|exists:plants,id',
            'alias' => 'nullable|string|max:100',
        ], [
            'planta_id.required' => 'Debes seleccionar una planta.',
            'planta_id.exists' => 'La planta seleccionada no existe.',
            'alias.string' => 'El alias debe ser un texto.',
            'alias.max' => 'El alias no puede superar los 100 caracteres.',
        ]);

        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        // Verificar que la planta esté activa
        $plant = Plant::with('cuidados')
            ->where('estado', 'activa')
            ->find($datos['planta_id']);

        if (!$plant) {
            return response()->json([
                'mensaje' => 'La planta no está disponible en el catálogo'
            ], 404);
        }

        try {
            $alias = trim($datos['alias'] ?? '');

            // Crear el ejemplar y sus actividades
            $plantaJardin = DB::transaction(function () use ($jardin, $plant, $alias) {
                $plantaJardin = PlantaJardin::create([
                    'jardin_id' => $jardin->id,
                    'planta_id' => $plant->id,
                    'alias' => $alias !== '' ? $alias : null,
                ]);

                $fechaActual = today()->toDateString();

                // Generar actividades para los cuidados periódicos
                foreach ($plant->cuidados as $cuidado) {
                    if ($cuidado->frecuencia_dias === null) {
                        continue;
                    }

                    ActividadCuidado::create([
                        'planta_jardin_id' => $plantaJardin->id,
                        'plant_care_id' => $cuidado->id,
                        'fecha_programada' => $fechaActual,
                        'fecha_realizacion' => null,
                        'estado' => 'pendiente'
                    ]);
                }

                return $plantaJardin->load([
                    'plant.imagenes',
                    'plant.cuidados',
                    'actividades.plantCare'
                ]);
            });

            return response()->json([
                'mensaje' => 'Planta agregada al jardín correctamente',
                'planta' => $plantaJardin
            ], 201);

        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'mensaje' => 'No fue posible agregar la planta al jardín.'
            ], 500);
        }
    }

    // Mostrar un ejemplar específico del jardín
    public function show(Request $request, $id)
    {
        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        $planta = PlantaJardin::with([
            'plant.imagenes',
            'plant.cuidados',
            'actividades.plantCare'
        ])
            ->where('jardin_id', $jardin->id)
            ->where('id', $id)
            ->firstOrFail();

        return response()->json([
            'mensaje' => 'Planta del jardín consultada correctamente',
            'planta' => $planta
        ], 200);
    }

    // Actualizar o eliminar el alias de un ejemplar
    public function actualizarAlias(Request $request, $id)
    {
        $datos = $request->validate([
            'alias' => 'present|nullable|string|max:100',
        ], [
            'alias.present' => 'Debes enviar el campo alias.',
            'alias.string' => 'El alias debe ser un texto.',
            'alias.max' => 'El alias no puede superar los 100 caracteres.',
        ]);

        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        // Verificar que el ejemplar pertenezca al usuario
        $planta = PlantaJardin::where('jardin_id', $jardin->id)
            ->where('id', $id)
            ->firstOrFail();

        try {
            $alias = trim($datos['alias'] ?? '');

            $planta->update([
                'alias' => $alias !== '' ? $alias : null,
            ]);

            $planta->load([
                'plant.imagenes',
                'plant.cuidados'
            ]);

            return response()->json([
                'mensaje' => 'Alias actualizado correctamente',
                'planta' => $planta
            ], 200);

        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'mensaje' => 'No fue posible actualizar el alias.'
            ], 500);
        }
    }

    // Eliminar un ejemplar del jardín
    public function destroy(Request $request, $id)
    {
        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        $planta = PlantaJardin::where('jardin_id', $jardin->id)
            ->where('id', $id)
            ->firstOrFail();

        try {
            $planta->delete();

            return response()->json([
                'mensaje' => 'Planta eliminada del jardín correctamente'
            ], 200);

        } catch (\Throwable $error) {
            report($error);

            return response()->json([
                'mensaje' => 'No fue posible eliminar la planta del jardín.'
            ], 500);
        }
    }
}
