<?php

namespace App\Http\Controllers;

use App\Models\ActividadCuidado;
use App\Models\Jardin;
use App\Models\PlantaJardin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ActividadCuidadoController extends Controller
{
    // Consultar todas las actividades del jardín
    public function index(Request $request)
    {
        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        $actividades = ActividadCuidado::with([
            'plantaJardin.plant',
            'plantCare'
        ])
            ->whereHas('plantaJardin', function ($query) use ($jardin) {
                $query->where('jardin_id', $jardin->id);
            })
            ->orderBy('fecha_programada')
            ->get();

        return response()->json([
            'mensaje' => 'Actividades consultadas correctamente',
            'actividades' => $actividades
        ], 200);
    }

    // Consultar actividades de una planta del jardín
    public function porPlanta(Request $request, $plantaJardinId)
    {
        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        $planta = PlantaJardin::where('jardin_id', $jardin->id)
            ->findOrFail($plantaJardinId);

        $actividades = ActividadCuidado::with('plantCare')
            ->where('planta_jardin_id', $planta->id)
            ->orderBy('fecha_programada')
            ->get();
        $hoy = today()->toDateString();

        $actividades->each(function ($actividad) use ($hoy) {

            if (
                $actividad->estado === 'pendiente' &&
                $actividad->fecha_programada->toDateString() < $hoy
            ) {
                $actividad->estado_visual = 'vencida';
            } else {
                $actividad->estado_visual = $actividad->estado;
            }
        });
        // Obtener la actividad pendiente más próxima
        $proximoCuidado = $actividades
            ->where('estado', 'pendiente')
            ->sortBy('fecha_programada')
            ->first();

        // Obtener el historial de cuidados completados
        $historial = $actividades
            ->where('estado', 'completada')
            ->sortByDesc('fecha_realizacion')
            ->values();

        // Obtener las actividades pendientes
        $pendientes = $actividades
            ->where('estado', 'pendiente')
            ->sortBy('fecha_programada')
            ->values();
        return response()->json([
            'mensaje' => 'Actividades de la planta consultadas correctamente',
            'planta' => $planta->load('plant'),
            'proximo_cuidado' => $proximoCuidado,
            'pendientes' => $pendientes,
            'historial' => $historial,
            'actividades' => $actividades
        ], 200);
    }


    // Consultar actividades del calendario por fecha
    public function porFecha(Request $request)
    {
        $datos = $request->validate([
            'fecha' => 'required|date_format:Y-m-d'
        ]);

        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        $fecha = $datos['fecha'];

        $actividades = ActividadCuidado::with([
            'plantaJardin.plant',
            'plantCare'
        ])
            ->whereHas('plantaJardin', function ($query) use ($jardin) {
                $query->where('jardin_id', $jardin->id);
            })
            ->where(function ($query) use ($fecha) {

                // Actividades programadas para la fecha consultada
                $query->whereDate('fecha_programada', $fecha)

                    // Actividades anteriores que siguen pendientes
                    ->orWhere(function ($subquery) use ($fecha) {
                        $subquery->where('estado', 'pendiente')
                            ->whereDate('fecha_programada', '<', $fecha);
                    });
            })
            ->orderBy('fecha_programada')
            ->get();

        return response()->json([
            'mensaje' => 'Actividades del calendario consultadas correctamente',
            'fecha' => $fecha,
            'actividades' => $actividades
        ], 200);
    }


    // Completar una actividad y generar el siguiente cuidado
    public function completar(Request $request, $id)
    {
        $jardin = Jardin::where('user_id', $request->user()->id)
            ->firstOrFail();

        $resultado = DB::transaction(function () use ($jardin, $id) {

            // Bloquear el registro durante la actualización
            $actividad = ActividadCuidado::with([
                'plantaJardin',
                'plantCare'
            ])
                ->whereHas('plantaJardin', function ($query) use ($jardin) {
                    $query->where('jardin_id', $jardin->id);
                })
                ->lockForUpdate()
                ->findOrFail($id);

            // Impedir completar nuevamente una actividad
            if ($actividad->estado === 'completada') {
                return [
                    'error' => true,
                    'mensaje' => 'Esta actividad ya fue completada'
                ];
            }

            // Registrar la fecha real de realización
            $fechaRealizacion = Carbon::today();

            $actividad->update([
                'estado' => 'completada',
                'fecha_realizacion' => $fechaRealizacion->toDateString()
            ]);

            $siguienteActividad = null;

            // Obtener la frecuencia del cuidado
            $frecuencia = $actividad->plantCare->frecuencia_dias;

            // Generar la siguiente actividad
            if ($frecuencia !== null && $frecuencia > 0) {

                $fechaSiguiente = $fechaRealizacion
                    ->copy()
                    ->addDays($frecuencia);

                $siguienteActividad = ActividadCuidado::create([
                    'planta_jardin_id' => $actividad->planta_jardin_id,
                    'plant_care_id' => $actividad->plant_care_id,
                    'fecha_programada' => $fechaSiguiente->toDateString(),
                    'fecha_realizacion' => null,
                    'estado' => 'pendiente'
                ]);
            }

            return [
                'error' => false,
                'actividad' => $actividad->fresh(),
                'siguiente_actividad' => $siguienteActividad
            ];
        });

        if ($resultado['error']) {
            return response()->json([
                'mensaje' => $resultado['mensaje']
            ], 409);
        }

        return response()->json([
            'mensaje' => 'Actividad completada correctamente',
            'actividad' => $resultado['actividad'],
            'siguiente_actividad' => $resultado['siguiente_actividad']
        ], 200);
    }
    // Eliminar una planta y sus actividades de cuidado
public function destroy(Request $request, $id)
{
    $jardin = Jardin::where('user_id', $request->user()->id)
        ->firstOrFail();

    $planta = PlantaJardin::where('jardin_id', $jardin->id)
        ->where('id', $id)
        ->firstOrFail();

    DB::transaction(function () use ($planta) {

        // Eliminar las actividades asociadas al ejemplar
        $planta->actividades()->delete();

        // Eliminar el ejemplar del jardín
        $planta->delete();

    });

    return response()->json([
        'mensaje' => 'Planta y actividades de cuidado eliminadas correctamente'
    ], 200);
}
}
