<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\Support\Facades\Log;
use Throwable;

class PlanController extends Controller
{
    // Consultar los planes disponibles para el usuario
    public function index()
    {
        try {
            $planes = Plan::where('estado', 'activo')
                ->orderBy('precio')
                ->get();

            return response()->json([
                'mensaje' => 'Planes consultados correctamente',
                'planes' => $planes,
            ], 200);

        } catch (Throwable $error) {

            Log::error('Error al consultar los planes', [
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar los planes.',
            ], 500);
        }
    }

    // Consultar la información de un plan disponible
    public function show($id)
    {
        try {
            $plan = Plan::where('estado', 'activo')
                ->find($id);

            if (!$plan) {
                return response()->json([
                    'mensaje' => 'El plan no existe o no está disponible.',
                ], 404);
            }

            return response()->json([
                'mensaje' => 'Plan consultado correctamente',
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
            $planes = Plan::withCount('suscripciones')
                ->orderBy('precio')
                ->get();

            return response()->json([
                'mensaje' => 'Planes consultados correctamente',
                'planes' => $planes,
            ], 200);

        } catch (Throwable $error) {

            Log::error('Error al consultar los planes administrativos', [
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar los planes.',
            ], 500);
        }
    }
}
