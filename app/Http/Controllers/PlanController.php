<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PlanController extends Controller
{
    // Consultar los planes disponibles para el usuario
    public function index()
    {
        try {
            $planes = Plan::where('estado', 'activo')->orderBy('precio')->get();

            return response()->json([
                'mensaje' => 'Planes consultados correctamente.',
                'planes' => $planes,
            ], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar los planes', ['error' => $error->getMessage()]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar los planes.',
            ], 500);
        }
    }

    // Consultar un plan disponible
    public function show($id)
    {
        try {
            $plan = Plan::where('estado', 'activo')->find($id);

            if (!$plan) {
                return response()->json([
                    'mensaje' => 'El plan no existe o no está disponible.',
                ], 404);
            }

            return response()->json([
                'mensaje' => 'Plan consultado correctamente.',
                'plan' => $plan,
            ], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar el plan', [
                'plan_id' => $id,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo consultar el plan.',
            ], 500);
        }
    }

    // Consultar todos los planes para el administrador
    public function adminIndex()
    {
        try {
            $planes = Plan::withCount([
                'suscripciones',
                'suscripciones as suscripciones_activas_count' => function ($query) {
                    $query->where('estado', 'activa')
                        ->whereDate('fecha_inicio', '<=', now())
                        ->whereDate('fecha_vencimiento', '>', now());
                },
            ])->orderBy('precio')->get();

            return response()->json([
                'mensaje' => 'Planes consultados correctamente.',
                'planes' => $planes,
            ], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar los planes administrativos', ['error' => $error->getMessage()]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar los planes.',
            ], 500);
        }
    }

    // Actualizar la información de un plan
    public function update(Request $request, $id)
    {
        $datos = $request->validate([
            'descripcion' => 'required|string|max:2000',
            'creditos_mensuales' => 'required|integer|min:1|max:2147483647',
            'precio' => 'sometimes|required|numeric|min:0|max:99999999.99',
        ]);

        try {
            $plan = Plan::find($id);

            if (!$plan) {
                return response()->json([
                    'mensaje' => 'El plan no existe.',
                ], 404);
            }

            // El plan gratuito debe conservar su precio en cero
            if ($plan->nombre === 'Gratuito') {
                if (isset($datos['precio']) && (float) $datos['precio'] !== 0.0) {
                    return response()->json([
                        'mensaje' => 'No se puede modificar el precio del plan gratuito.',
                    ], 422);
                }

                $datos['precio'] = 0;
            } elseif ($plan->nombre === 'Premium') {
                $precio = $datos['precio'] ?? $plan->precio;

                if ((float) $precio < 0.01) {
                    return response()->json([
                        'mensaje' => 'El precio del plan Premium debe ser mayor a cero.',
                    ], 422);
                }
            } else {
                return response()->json([
                    'mensaje' => 'Este plan no se puede modificar.',
                ], 422);
            }

            $plan->update($datos);

            return response()->json([
                'mensaje' => 'Plan actualizado correctamente.',
                'plan' => $plan->fresh(),
            ], 200);
        } catch (Throwable $error) {
            Log::error('Error al actualizar el plan', [
                'plan_id' => $id,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo actualizar el plan.',
            ], 500);
        }
    }
}
