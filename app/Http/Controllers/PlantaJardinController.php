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

    // Agregar una planta al jardín y generar sus cuidados
    public function store(Request $request)
    {
        $datos = $request->validate([
            'planta_id' => 'required|integer|exists:plants,id'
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

        // Crear la planta y sus actividades en una transacción
        $plantaJardin = DB::transaction(function () use ($jardin, $plant) {

            // Registrar la planta en el jardín
            $plantaJardin = PlantaJardin::create([
                'jardin_id' => $jardin->id,
                'planta_id' => $plant->id
            ]);

            // Fecha inicial de los cuidados
            $fechaActual = today()->toDateString();

            // Generar actividades para los cuidados periódicos
            foreach ($plant->cuidados as $cuidado) {

                // Los cuidados sin frecuencia no generan actividades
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

            return $plantaJardin;
        });

        // Cargar la información de la planta y sus actividades
        $plantaJardin->load([
            'plant.imagenes',
            'plant.cuidados',
            'actividades.plantCare'
        ]);

        return response()->json([
            'mensaje' => 'Planta agregada al jardín correctamente',
            'planta' => $plantaJardin
        ], 201);
    }
    // Mostrar una planta específica del jardín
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

    // Eliminar una planta del jardín
    public function destroy(Request $request, $id)
    {
        // Obtener el jardín del usuario autenticado
        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        // Buscar la planta específica dentro de ese jardín
        $planta = PlantaJardin::where('jardin_id', $jardin->id)
            ->where('id', $id)
            ->firstOrFail();

        // Eliminar la planta del jardín
        $planta->delete();

        return response()->json([
            'mensaje' => 'Planta eliminada del jardín correctamente'
        ], 200);
    }
}
