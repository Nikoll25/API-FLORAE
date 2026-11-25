<?php

namespace App\Http\Controllers;

use App\Models\Plaga;
use App\Models\PlagaJardin;
use App\Models\PlantaJardin;
use App\Models\HistorialPlaga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlagaJardinController extends Controller
{
 public function index(Request $request)
    {
        $plagas = PlagaJardin::with([
            'plaga.imagenes',
            'plantaJardin.plant',
            'historialPlagas' => function ($query) {
                $query->latest('fecha_deteccion');
            }
        ])
        ->whereHas('plantaJardin.jardin', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })
        ->get();

        return response()->json([
            'mensaje' => 'Plagas del jardín consultadas correctamente',
            'plagas' => $plagas
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'planta_jardin_id' => 'required|integer|exists:planta_jardins,id',
            'plaga_id' => 'required|integer|exists:plagas,id',
        ]);

        $plantaJardin = PlantaJardin::where('id', $datos['planta_jardin_id'])
            ->whereHas('jardin', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->firstOrFail();

        $plaga = Plaga::where('id', $datos['plaga_id'])
            ->where('estado', 'activo')
            ->firstOrFail();

        $resultado = DB::transaction(function () use ($plantaJardin, $plaga) {

            $plagaJardin = PlagaJardin::where('planta_jardin_id', $plantaJardin->id)
                ->where('plaga_id', $plaga->id)
                ->lockForUpdate()
                ->first();

            if ($plagaJardin && $plagaJardin->estado === 'activa') {
                return [
                    'error' => 'Esta plaga ya se encuentra activa en la planta.'
                ];
            }

            if (!$plagaJardin) {
                $plagaJardin = PlagaJardin::create([
                    'planta_jardin_id' => $plantaJardin->id,
                    'plaga_id' => $plaga->id,
                    'estado' => 'activa',
                ]);
            } else {
                $plagaJardin->update([
                    'estado' => 'activa'
                ]);
            }

            $historial = HistorialPlaga::create([
                'plaga_jardin_id' => $plagaJardin->id,
                'fecha_deteccion' => now(),
            ]);

            return [
                'plaga_jardin' => $plagaJardin,
                'historial' => $historial
            ];
        });

        if (isset($resultado['error'])) {
            return response()->json([
                'mensaje' => $resultado['error']
            ], 409);
        }

        return response()->json([
            'mensaje' => 'Plaga registrada correctamente en el jardín',
            'plaga_jardin' => $resultado['plaga_jardin']->load('plaga'),
            'historial' => $resultado['historial']
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $plagaJardin = PlagaJardin::with([
            'plaga.imagenes',
            'plantaJardin.plant',
            'historialPlagas' => function ($query) {
                $query->with('aplicacionesTratamientos.tratamiento')
                    ->latest('fecha_deteccion');
            }
        ])
        ->whereHas('plantaJardin.jardin', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })
        ->findOrFail($id);

        return response()->json([
            'mensaje' => 'Plaga del jardín consultada correctamente',
            'plaga_jardin' => $plagaJardin
        ]);
    }

    public function erradicar(Request $request, $id)
    {
        $plagaJardin = PlagaJardin::whereHas('plantaJardin.jardin', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })->findOrFail($id);

        $resultado = DB::transaction(function () use ($plagaJardin) {

            $plagaJardin = PlagaJardin::whereKey($plagaJardin->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($plagaJardin->estado === 'erradicada') {
                return [
                    'error' => 'Esta plaga ya se encuentra erradicada.'
                ];
            }

            $historial = $plagaJardin->historialPlagas()
                ->whereNull('fecha_erradicacion')
                ->latest('fecha_deteccion')
                ->first();

            if (!$historial) {
                return [
                    'error' => 'No se encontró un historial activo para esta plaga.'
                ];
            }

            $historial->update([
                'fecha_erradicacion' => now()
            ]);

            $plagaJardin->update([
                'estado' => 'erradicada'
            ]);

            return [
                'plaga_jardin' => $plagaJardin,
                'historial' => $historial
            ];
        });

        if (isset($resultado['error'])) {
            return response()->json([
                'mensaje' => $resultado['error']
            ], 409);
        }

        return response()->json([
            'mensaje' => 'Plaga erradicada correctamente',
            'plaga_jardin' => $resultado['plaga_jardin'],
            'historial' => $resultado['historial']
        ]);
    }

    public function reactivar(Request $request, $id)
    {
        $plagaJardin = PlagaJardin::whereHas('plantaJardin.jardin', function ($query) use ($request) {
            $query->where('user_id', $request->user()->id);
        })->findOrFail($id);

        $resultado = DB::transaction(function () use ($plagaJardin) {

            $plagaJardin = PlagaJardin::whereKey($plagaJardin->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($plagaJardin->estado === 'activa') {
                return [
                    'error' => 'Esta plaga ya se encuentra activa.'
                ];
            }

            $plagaJardin->update([
                'estado' => 'activa'
            ]);

            $historial = HistorialPlaga::create([
                'plaga_jardin_id' => $plagaJardin->id,
                'fecha_deteccion' => now(),
            ]);

            return [
                'plaga_jardin' => $plagaJardin,
                'historial' => $historial
            ];
        });

        if (isset($resultado['error'])) {
            return response()->json([
                'mensaje' => $resultado['error']
            ], 409);
        }

        return response()->json([
            'mensaje' => 'Plaga reactivada correctamente',
            'plaga_jardin' => $resultado['plaga_jardin'],
            'historial' => $resultado['historial']
        ]);
    }
    }
