<?php

namespace App\Http\Controllers;

use App\Models\Tratamiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Throwable;

class TratamientoController extends Controller
{
    // Listar todos los tratamientos
    public function index(Request $request)
    {
        $query = Tratamiento::with(['plaga', 'medicamentos']);

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('plaga_id')) {
            $query->where('plaga_id', $request->plaga_id);
        }

        if ($request->filled('buscar')) {
            $query->where(
                'nombre',
                'ILIKE',
                '%' . $request->buscar . '%'
            );
        }

        return response()->json([
            'mensaje' => 'Tratamientos consultados correctamente',
            'tratamientos' => $query->orderBy('id')->get(),
        ]);
    }

    // Consultar los tratamientos disponibles
    public function publicIndex()
    {
        $tratamientos = Tratamiento::with(['plaga', 'medicamentos'])
            ->where('estado', 'activo')
            ->whereHas('plaga', function ($query) {
                $query->where('estado', 'activo');
            })
            ->orderBy('nombre')
            ->get();

        return response()->json([
            'mensaje' => 'Tratamientos consultados correctamente',
            'tratamientos' => $tratamientos,
        ]);
    }

    // Consultar un tratamiento disponible
    public function publicShow($id)
    {
        $tratamiento = Tratamiento::with(['plaga', 'medicamentos'])
            ->where('estado', 'activo')
            ->whereHas('plaga', function ($query) {
                $query->where('estado', 'activo');
            })
            ->findOrFail($id);

        return response()->json([
            'mensaje' => 'Tratamiento consultado correctamente',
            'tratamiento' => $tratamiento,
        ]);
    }

    // Crear tratamiento
    public function store(Request $request)
    {
        $datos = $request->validate([
            'plaga_id' => [
                'required',
                'integer',
                Rule::exists('plagas', 'id')
                    ->where('estado', 'activo'),
            ],
            'nombre' => 'required|string|max:100',
            'descripcion' => 'required|string',
            'duracion_dias' => 'required|integer|min:1',
            'paso_1' => 'required|string|max:255',
            'paso_2' => 'nullable|string|max:255',
            'paso_3' => 'nullable|string|max:255',
            'paso_4' => 'nullable|string|max:255',
            'paso_5' => 'nullable|string|max:255',
            'medicamentos' => 'sometimes|array',
            'medicamentos.*' => [
                'integer',
                'distinct',
                Rule::exists('medicamentos', 'id'),
            ],
        ]);

        $medicamentos = $datos['medicamentos'] ?? [];
        unset($datos['medicamentos']);

        $datos['estado'] = 'activo';

        $tratamiento = DB::transaction(function () use ($datos, $medicamentos) {
            $tratamiento = Tratamiento::create($datos);

            $tratamiento->medicamentos()->sync($medicamentos);

            return $tratamiento;
        });

        return response()->json([
            'mensaje' => 'Tratamiento creado correctamente',
            'tratamiento' => $tratamiento->load(['plaga', 'medicamentos']),
        ], 201);
    }

    // Consultar un tratamiento
    public function show($id)
    {
        $tratamiento = Tratamiento::with(['plaga', 'medicamentos'])
            ->withCount('aplicacionesTratamientos')
            ->findOrFail($id);

        return response()->json([
            'mensaje' => 'Tratamiento consultado correctamente',
            'tratamiento' => $tratamiento,
        ]);
    }

    // Actualizar tratamiento
    public function update(Request $request, $id)
    {
        $tratamiento = Tratamiento::findOrFail($id);

        $datos = $request->validate([
            'plaga_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('plagas', 'id'),
            ],
            'nombre' => 'sometimes|required|string|max:100',
            'descripcion' => 'sometimes|required|string',
            'duracion_dias' => 'sometimes|required|integer|min:1',
            'paso_1' => 'sometimes|required|string|max:255',
            'paso_2' => 'sometimes|nullable|string|max:255',
            'paso_3' => 'sometimes|nullable|string|max:255',
            'paso_4' => 'sometimes|nullable|string|max:255',
            'paso_5' => 'sometimes|nullable|string|max:255',
            'medicamentos' => 'sometimes|array',
            'medicamentos.*' => [
                'integer',
                'distinct',
                Rule::exists('medicamentos', 'id'),
            ],
        ]);

        $actualizarMedicamentos = array_key_exists('medicamentos', $datos);
        $medicamentos = $datos['medicamentos'] ?? [];

        unset($datos['medicamentos']);

        DB::transaction(function () use (
            $tratamiento,
            $datos,
            $medicamentos,
            $actualizarMedicamentos
        ) {
            $tratamiento->update($datos);

            if ($actualizarMedicamentos) {
                $tratamiento->medicamentos()->sync($medicamentos);
            }
        });

        return response()->json([
            'mensaje' => 'Tratamiento actualizado correctamente',
            'tratamiento' => $tratamiento->load(['plaga', 'medicamentos']),
        ]);
    }

    // Suspender tratamiento
    public function suspender($id)
    {
        $tratamiento = Tratamiento::findOrFail($id);

        if ($tratamiento->estado === 'suspendido') {
            return response()->json([
                'mensaje' => 'El tratamiento ya está suspendido',
            ], 409);
        }

        $tratamiento->update([
            'estado' => 'suspendido',
        ]);

        return response()->json([
            'mensaje' => 'Tratamiento suspendido correctamente',
            'tratamiento' => $tratamiento,
        ]);
    }

    // Reactivar tratamiento
    public function reactivar($id)
    {
        $tratamiento = Tratamiento::findOrFail($id);

        if ($tratamiento->estado === 'activo') {
            return response()->json([
                'mensaje' => 'El tratamiento ya está activo',
            ], 409);
        }

        $tratamiento->update([
            'estado' => 'activo',
        ]);

        return response()->json([
            'mensaje' => 'Tratamiento reactivado correctamente',
            'tratamiento' => $tratamiento,
        ]);
    }

    // Eliminar definitivamente un tratamiento
    public function destroy(Request $request, $id)
    {
        if (!$request->boolean('confirmar')) {
            return response()->json(['mensaje' => 'Debes confirmar la eliminación definitiva del tratamiento.'], 409);
        }

        $tratamiento = Tratamiento::findOrFail($id);

        try {
            DB::transaction(function () use ($tratamiento) {
                $tratamiento->aplicacionesTratamientos()->delete();
                $tratamiento->medicamentos()->detach();
                $tratamiento->delete();
            });

            return response()->json(['mensaje' => 'Tratamiento eliminado correctamente junto con sus registros relacionados.']);
        } catch (Throwable $e) {
            Log::error('Error al eliminar tratamiento', ['tratamiento_id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo eliminar el tratamiento. Inténtalo nuevamente.'], 500);
        }
    }
}
