<?php

namespace App\Http\Controllers;

use App\Models\Medicamento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MedicamentoController extends Controller
{
    // Consultar los medicamentos activos
    public function index()
    {
        $medicamentos = Medicamento::with('tratamientos')->where('estado', 'activo')->orderBy('nombre')->get();

        return response()->json([
            'mensaje' => 'Medicamentos consultados correctamente',
            'medicamentos' => $medicamentos
        ]);
    }

    // Consultar todos los medicamentos para el administrador
    public function adminIndex(Request $request)
    {
        $query = Medicamento::with('tratamientos')->withCount('aplicaciones');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('buscar')) {
            $query->where('nombre', 'ILIKE', '%' . $request->buscar . '%');
        }

        return response()->json([
            'mensaje' => 'Medicamentos consultados correctamente',
            'medicamentos' => $query->orderBy('nombre')->get()
        ]);
    }

    // Consultar un medicamento
    public function show($id)
    {
        $medicamento = Medicamento::with('tratamientos')->withCount('aplicaciones')->findOrFail($id);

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
            'tratamientos' => 'sometimes|array',
            'tratamientos.*' => 'integer|distinct|exists:tratamientos,id'
        ]);

        try {
            $medicamento = DB::transaction(function () use ($datos) {
                $tratamientos = $datos['tratamientos'] ?? [];
                unset($datos['tratamientos']);

                $datos['estado'] = 'activo';

                $medicamento = Medicamento::create($datos);
                $medicamento->tratamientos()->sync($tratamientos);

                return $medicamento->load('tratamientos');
            });

            return response()->json([
                'mensaje' => 'Medicamento creado correctamente',
                'medicamento' => $medicamento
            ], 201);
        } catch (Throwable $e) {
            Log::error('Error al crear medicamento', ['error' => $e->getMessage()]);

            return response()->json([
                'mensaje' => 'No se pudo registrar el medicamento.'
            ], 500);
        }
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
            'tratamientos' => 'sometimes|array',
            'tratamientos.*' => 'integer|distinct|exists:tratamientos,id'
        ]);

        try {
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
        } catch (Throwable $e) {
            Log::error('Error al actualizar medicamento', ['medicamento_id' => $id, 'error' => $e->getMessage()]);

            return response()->json([
                'mensaje' => 'No se pudo actualizar el medicamento.'
            ], 500);
        }
    }

    // Suspender un medicamento
    public function suspender($id)
    {
        $medicamento = Medicamento::findOrFail($id);

        try {
            $medicamento->update(['estado' => 'suspendido']);

            return response()->json([
                'mensaje' => 'Medicamento suspendido correctamente',
                'medicamento' => $medicamento
            ]);
        } catch (Throwable $e) {
            Log::error('Error al suspender medicamento', ['medicamento_id' => $id, 'error' => $e->getMessage()]);

            return response()->json([
                'mensaje' => 'No se pudo suspender el medicamento.'
            ], 500);
        }
    }

    // Activar un medicamento
    public function activar($id)
    {
        $medicamento = Medicamento::findOrFail($id);

        try {
            $medicamento->update(['estado' => 'activo']);

            return response()->json([
                'mensaje' => 'Medicamento activado correctamente',
                'medicamento' => $medicamento
            ]);
        } catch (Throwable $e) {
            Log::error('Error al activar medicamento', ['medicamento_id' => $id, 'error' => $e->getMessage()]);

            return response()->json([
                'mensaje' => 'No se pudo activar el medicamento.'
            ], 500);
        }
    }

    // Eliminar definitivamente un medicamento
    public function destroy(Request $request, $id)
    {
        if (!$request->boolean('confirmar')) {
            return response()->json([
                'mensaje' => 'Debes confirmar la eliminación definitiva del medicamento.'
            ], 409);
        }

        $medicamento = Medicamento::findOrFail($id);

        try {
            DB::transaction(function () use ($medicamento) {
                $medicamento->aplicaciones()->delete();
                $medicamento->tratamientos()->detach();
                $medicamento->delete();
            });

            return response()->json([
                'mensaje' => 'Medicamento eliminado correctamente junto con sus registros relacionados.'
            ]);
        } catch (Throwable $e) {
            Log::error('Error al eliminar medicamento', ['medicamento_id' => $id, 'error' => $e->getMessage()]);

            return response()->json([
                'mensaje' => 'No se pudo eliminar el medicamento.'
            ], 500);
        }
    }
}
