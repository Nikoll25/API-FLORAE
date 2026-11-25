<?php

namespace App\Http\Controllers;

use App\Models\Notificacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificacionController extends Controller
{
    // Consultar las notificaciones del usuario
    public function index(Request $request)
    {
        $user = $request->user();

        $notificaciones = $user->notificaciones()
            ->orderByDesc('fecha_envio')
            ->paginate(20);

        $sinLeer = $user->notificaciones()
            ->whereNull('fecha_lectura')
            ->count();

        return response()->json([
            'mensaje' => 'Notificaciones consultadas correctamente',
            'notificaciones' => $notificaciones,
            'sin_leer' => $sinLeer,
        ]);
    }

    // Consultar la cantidad de notificaciones sin leer
    public function sinLeer(Request $request)
    {
        $cantidad = $request->user()
            ->notificaciones()
            ->whereNull('fecha_lectura')
            ->count();

        return response()->json([
            'sin_leer' => $cantidad,
        ]);
    }

    // Marcar una notificación como leída
    public function marcarLeida(Request $request, $id)
    {
        $notificacion = $request->user()
            ->notificaciones()
            ->findOrFail($id);

        if ($notificacion->fecha_lectura === null) {
            $notificacion->update([
                'fecha_lectura' => now(),
            ]);
        }

        return response()->json([
            'mensaje' => 'Notificación marcada como leída',
            'notificacion' => $notificacion->fresh(),
        ]);
    }

    // Marcar todas las notificaciones como leídas
    public function marcarTodasLeidas(Request $request)
    {
        $request->user()
            ->notificaciones()
            ->whereNull('fecha_lectura')
            ->update([
                'fecha_lectura' => now(),
            ]);

        return response()->json([
            'mensaje' => 'Todas las notificaciones fueron marcadas como leídas',
            'sin_leer' => 0,
        ]);
    }

    // Consultar las preferencias del usuario
    public function preferencias(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'notificaciones_cuidados' =>
                (bool) $user->notificaciones_cuidados,

            'notificaciones_tratamientos' =>
                (bool) $user->notificaciones_tratamientos,
        ]);
    }

    // Actualizar las preferencias de notificaciones
    public function actualizarPreferencias(Request $request)
    {
        $datos = $request->validate([
            'notificaciones_cuidados' => 'required|boolean',
            'notificaciones_tratamientos' => 'required|boolean',
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user, $datos) {
            $user->update($datos);

            // Retirar avisos pendientes del tipo desactivado
            if (!$datos['notificaciones_cuidados']) {
                $user->notificaciones()
                    ->where('tipo', 'cuidado')
                    ->whereNull('fecha_lectura')
                    ->update([
                        'fecha_lectura' => now(),
                    ]);
            }

            if (!$datos['notificaciones_tratamientos']) {
                $user->notificaciones()
                    ->where('tipo', 'tratamiento')
                    ->whereNull('fecha_lectura')
                    ->update([
                        'fecha_lectura' => now(),
                    ]);
            }
        });

        return response()->json([
            'mensaje' => 'Preferencias actualizadas correctamente',
            'preferencias' => [
                'notificaciones_cuidados' =>
                    (bool) $user->notificaciones_cuidados,

                'notificaciones_tratamientos' =>
                    (bool) $user->notificaciones_tratamientos,
            ],
        ]);
    }
}
