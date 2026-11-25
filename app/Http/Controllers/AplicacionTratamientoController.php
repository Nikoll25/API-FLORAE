<?php

namespace App\Http\Controllers;

use App\Models\AplicacionTratamiento;
use App\Models\PlagaJardin;
use App\Models\Tratamiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AplicacionTratamientoController extends Controller
{
    public function index(Request $request)
    {
        $aplicaciones = AplicacionTratamiento::with([
            'tratamiento',
            'historialPlaga.plagaJardin.plaga',
            'historialPlaga.plagaJardin.plantaJardin.plant',
        ])
            ->whereHas('historialPlaga.plagaJardin.plantaJardin.jardin', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->orderByDesc('fecha_inicio')
            ->get();

        return response()->json([
            'mensaje' => 'Tratamientos aplicados consultados correctamente',
            'aplicaciones' => $aplicaciones,
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'plaga_jardin_id' => 'required|integer|exists:plaga_jardins,id',
            'tratamiento_id' => 'required|integer|exists:tratamientos,id',
        ]);

        $aplicacion = DB::transaction(function () use ($request, $datos) {
            $plagaJardin = PlagaJardin::whereKey($datos['plaga_jardin_id'])
                ->whereHas('plantaJardin.jardin', function ($query) use ($request) {
                    $query->where('user_id', $request->user()->id);
                })
                ->lockForUpdate()
                ->firstOrFail();

            if ($plagaJardin->estado !== 'activa') {
                throw ValidationException::withMessages([
                    'plaga_jardin_id' => 'La plaga debe estar activa para aplicar un tratamiento.',
                ]);
            }

            $historial = $plagaJardin->historialPlagas()
                ->whereNull('fecha_erradicacion')
                ->latest('fecha_deteccion')
                ->first();

            if (!$historial) {
                throw ValidationException::withMessages([
                    'plaga_jardin_id' => 'No se encontró una aparición activa de esta plaga.',
                ]);
            }

            $tratamiento = Tratamiento::whereKey($datos['tratamiento_id'])
                ->where('estado', 'activo')
                ->where('plaga_id', $plagaJardin->plaga_id)
                ->whereHas('plaga', function ($query) {
                    $query->where('estado', 'activo');
                })
                ->first();

            if (!$tratamiento) {
                throw ValidationException::withMessages([
                    'tratamiento_id' => 'El tratamiento no está disponible para esta plaga.',
                ]);
            }
            $tratamientoActivo = AplicacionTratamiento::where('historial_plaga_id', $historial->id)
                ->where('tratamiento_id', $tratamiento->id)
                ->whereDate('fecha_fin', '>=', now()->toDateString())
                ->exists();

            if ($tratamientoActivo) {
                throw ValidationException::withMessages([
                    'tratamiento_id' => 'Ya tienes una aplicación activa de este tratamiento para esta plaga.',
                ]);
            }
            $fechaInicio = now()->startOfDay();

            $fechaFin = $fechaInicio->copy()
                ->addDays($tratamiento->duracion_dias - 1);

            return AplicacionTratamiento::create([
                'historial_plaga_id' => $historial->id,
                'tratamiento_id' => $tratamiento->id,
                'fecha_inicio' => $fechaInicio->toDateString(),
                'fecha_fin' => $fechaFin->toDateString(),
                'duracion_dias' => $tratamiento->duracion_dias,
            ]);
        });

        return response()->json([
            'mensaje' => 'Tratamiento aplicado correctamente a la planta',
            'aplicacion' => $aplicacion->load('tratamiento'),
            'estado' => $aplicacion->estado,
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $aplicacion = AplicacionTratamiento::with([
            'tratamiento',
            'historialPlaga.plagaJardin.plaga',
            'historialPlaga.plagaJardin.plantaJardin.plant',
        ])
            ->whereHas('historialPlaga.plagaJardin.plantaJardin.jardin', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->findOrFail($id);

        return response()->json([
            'mensaje' => 'Tratamiento aplicado consultado correctamente',
            'aplicacion' => $aplicacion,
            'estado' => $aplicacion->estado,
        ]);
    }
}
