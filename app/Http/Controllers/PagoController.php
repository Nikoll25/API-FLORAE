<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PagoController extends Controller
{
      // Consultar los pagos realizados por el usuario
    public function index(Request $request)
    {
        try {
            $usuario = $request->user();

            $pagos = Pago::with('suscripcion.plan')
                ->whereHas('suscripcion', function ($consulta) use ($usuario) {
                    $consulta->where('usuario_id', $usuario->id);
                })
                ->orderByDesc('fecha_pago')
                ->get();

            return response()->json([
                'mensaje' => 'Pagos consultados correctamente',
                'pagos' => $pagos,
            ], 200);

        } catch (Throwable $error) {

            Log::error('Error al consultar los pagos', [
                'usuario_id' => $request->user()->id,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar los pagos.',
            ], 500);
        }
    }

    // Consultar el detalle de un pago
    public function show(Request $request, $id)
    {
        try {
            $usuario = $request->user();

            $pago = Pago::with('suscripcion.plan')
                ->whereHas('suscripcion', function ($consulta) use ($usuario) {
                    $consulta->where('usuario_id', $usuario->id);
                })
                ->find($id);

            if (!$pago) {
                return response()->json([
                    'mensaje' => 'El pago no existe o no está disponible.',
                ], 404);
            }

            return response()->json([
                'mensaje' => 'Pago consultado correctamente',
                'pago' => $pago,
            ], 200);

        } catch (Throwable $error) {

            Log::error('Error al consultar el pago', [
                'pago_id' => $id,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudo consultar el pago.',
            ], 500);
        }
    }

    // Consultar todos los pagos para el administrador
    public function adminIndex()
    {
        try {
            $pagos = Pago::with([
                'suscripcion.plan',
                'suscripcion.user:id,nombre,email',
            ])
                ->orderByDesc('fecha_pago')
                ->get();

            return response()->json([
                'mensaje' => 'Pagos consultados correctamente',
                'pagos' => $pagos,
            ], 200);

        } catch (Throwable $error) {

            Log::error('Error al consultar los pagos administrativos', [
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar los pagos.',
            ], 500);
        }
    }
}
