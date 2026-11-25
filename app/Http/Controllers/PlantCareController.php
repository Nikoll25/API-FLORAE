<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Plant;
use App\Models\PlantCare;
use Illuminate\Validation\Rule;

class PlantCareController extends Controller
{
     // Consultar los cuidados de una planta activa
    public function index($plantId)
    {
        $plant = Plant::where('estado', 'activa')
            ->findOrFail($plantId);

        $cuidados = $plant->cuidados()
            ->orderBy('id')
            ->get();

        return response()->json([
            'mensaje' => 'Cuidados consultados correctamente',
            'planta' => $plant->nombre_comun,
            'cuidados' => $cuidados
        ], 200);
    }

    // Consultar un cuidado específico
    public function show($id)
    {
        $cuidado = PlantCare::with('plant')
            ->findOrFail($id);

        // No mostrar cuidados de plantas suspendidas
        if ($cuidado->plant->estado !== 'activa') {
            return response()->json([
                'mensaje' => 'El cuidado no está disponible'
            ], 404);
        }

        return response()->json([
            'mensaje' => 'Cuidado consultado correctamente',
            'cuidado' => $cuidado
        ], 200);
    }

    // Registrar un cuidado (solo administrador)
    public function store(Request $request)
    {
        $datos = $request->validate([
            'plant_id' => [
                'required',
                'integer',
                'exists:plants,id'
            ],
            'tipo' => [
                'required',
                'string',
                'max:30',
                Rule::unique('plant_cares', 'tipo')
                    ->where('plant_id', $request->input('plant_id'))
            ],
            'descripcion' => 'required|string',
            'frecuencia_dias' => 'nullable|integer|min:1'
        ]);

        $cuidado = PlantCare::create($datos);

        return response()->json([
            'mensaje' => 'Cuidado registrado correctamente',
            'cuidado' => $cuidado
        ], 201);
    }

    // Actualizar un cuidado (solo administrador)
    public function update(Request $request, PlantCare $plantCare)
    {
        $datos = $request->validate([
            'tipo' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                Rule::unique('plant_cares', 'tipo')
                    ->where('plant_id', $plantCare->plant_id)
                    ->ignore($plantCare->id)
            ],
            'descripcion' => 'sometimes|required|string',
            'frecuencia_dias' => 'sometimes|nullable|integer|min:1'
        ]);

        $plantCare->update($datos);

        return response()->json([
            'mensaje' => 'Cuidado actualizado correctamente',
            'cuidado' => $plantCare->fresh()
        ], 200);
    }

    // Eliminar un cuidado (solo administrador)
    public function destroy(PlantCare $plantCare)
    {
        if ($plantCare->actividades()->exists()) {
            return response()->json([
                'mensaje' => 'No se puede eliminar el cuidado porque tiene actividades relacionadas'
            ], 409);
        }

        $plantCare->delete();

        return response()->json([
            'mensaje' => 'Cuidado eliminado correctamente'
        ], 200);
    }
}
