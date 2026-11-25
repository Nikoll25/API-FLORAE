<?php

namespace App\Http\Controllers;

use App\Models\HistorialPlaga;
use Illuminate\Http\Request;

class HistorialPlagaController extends Controller
{
     public function index(Request $request)
    {
        $historiales = HistorialPlaga::with([
            'plagaJardin.plaga.imagenes',
            'plagaJardin.plantaJardin.plant',
            'aplicacionesTratamientos.tratamiento',
        ])
            ->whereHas('plagaJardin.plantaJardin.jardin', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->orderByDesc('fecha_deteccion')
            ->get();

        return response()->json([
            'mensaje' => 'Historial de plagas consultado correctamente',
            'historiales' => $historiales,
        ]);
    }

    public function porPlaga(Request $request, $plagaJardinId)
    {
        $historiales = HistorialPlaga::with([
            'plagaJardin.plaga.imagenes',
            'aplicacionesTratamientos.tratamiento',
        ])
            ->where('plaga_jardin_id', $plagaJardinId)
            ->whereHas('plagaJardin.plantaJardin.jardin', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->orderByDesc('fecha_deteccion')
            ->get();

        return response()->json([
            'mensaje' => 'Historial de la plaga consultado correctamente',
            'historiales' => $historiales,
        ]);
    }

    public function show(Request $request, $id)
    {
        $historial = HistorialPlaga::with([
            'plagaJardin.plaga.imagenes',
            'plagaJardin.plantaJardin.plant',
            'aplicacionesTratamientos.tratamiento',
        ])
            ->whereHas('plagaJardin.plantaJardin.jardin', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->findOrFail($id);

        return response()->json([
            'mensaje' => 'Detalle del historial consultado correctamente',
            'historial' => $historial,
        ]);
    }
}
