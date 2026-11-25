<?php

namespace App\Http\Controllers;

use App\Models\Medicamento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MedicamentoController extends Controller
{
     // Consultar los medicamentos activos
    public function index()
    {
        $medicamentos = Medicamento::with('tratamientos')
            ->where('estado', 'activo')
            ->get();

        return response()->json([
            'mensaje' => 'Medicamentos consultados correctamente',
            'medicamentos' => $medicamentos
        ]);
    }

    // Consultar un medicamento
    public function show($id)
    {
        $medicamento = Medicamento::with('tratamientos')
            ->findOrFail($id);

        return response()->json([
            'mensaje' => 'Medicamento consultado correctamente',
            'medicamento' => $medicamento
        ]);
    }

    // Crear un medicamento
    public function store(Request $request)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'descripcion' => 'required|string',
            'instrucciones' => 'required|string',
            'imagen' => 'nullable|string|max:255',
            'dosis' => 'required|string|max:100',
            'frecuencia' => 'required|string|max:100',
            'tratamientos' => 'required|array|min:1',
            'tratamientos.*' => 'integer|distinct|exists:tratamientos,id'
        ]);

        $medicamento = DB::transaction(function () use ($datos) {
            $tratamientos = $datos['tratamientos'];

            unset($datos['tratamientos']);

            $medicamento = Medicamento::create($datos);

            $medicamento->tratamientos()->sync($tratamientos);

            return $medicamento->load('tratamientos');
        });

        return response()->json([
            'mensaje' => 'Medicamento creado correctamente',
            'medicamento' => $medicamento
        ], 201);
    }

    // Actualizar un medicamento
    public function update(Request $request, $id)
    {
        $medicamento = Medicamento::findOrFail($id);

        $datos = $request->validate([
            'nombre' => 'sometimes|required|string|max:100',
            'descripcion' => 'sometimes|required|string',
            'instrucciones' => 'sometimes|required|string',
            'imagen' => 'sometimes|nullable|string|max:255',
            'dosis' => 'sometimes|required|string|max:100',
            'frecuencia' => 'sometimes|required|string|max:100',
            'tratamientos' => 'sometimes|required|array|min:1',
            'tratamientos.*' => 'integer|distinct|exists:tratamientos,id'
        ]);

        DB::transaction(function () use ($medicamento, $datos) {
            $tratamientos = $datos['tratamientos'] ?? null;

            unset($datos['tratamientos']);

            $medicamento->update($datos);

            if ($tratamientos !== null) {
                $medicamento->tratamientos()->sync($tratamientos);
            }
        });

        return response()->json([
            'mensaje' => 'Medicamento actualizado correctamente',
            'medicamento' => $medicamento->load('tratamientos')
        ]);
    }

    // Eliminar un medicamento
    public function destroy($id)
    {
        $medicamento = Medicamento::findOrFail($id);

        if ($medicamento->aplicaciones()->exists()) {
            return response()->json([
                'mensaje' => 'No se puede eliminar porque tiene aplicaciones registradas. Puedes suspenderlo.'
            ], 409);
        }

        $medicamento->delete();

        return response()->json([
            'mensaje' => 'Medicamento eliminado correctamente'
        ]);
    }

    // Suspender un medicamento
    public function suspender($id)
    {
        $medicamento = Medicamento::findOrFail($id);

        $medicamento->update([
            'estado' => 'suspendido'
        ]);

        return response()->json([
            'mensaje' => 'Medicamento suspendido correctamente',
            'medicamento' => $medicamento
        ]);
    }

    // Activar un medicamento
    public function activar($id)
    {
        $medicamento = Medicamento::findOrFail($id);

        $medicamento->update([
            'estado' => 'activo'
        ]);

        return response()->json([
            'mensaje' => 'Medicamento activado correctamente',
            'medicamento' => $medicamento
        ]);
    }
}
