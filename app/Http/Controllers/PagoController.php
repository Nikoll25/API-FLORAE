<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use Throwable;

class PagoController extends Controller
{
    // Consultar los pagos realizados por el usuario
    public function index(Request $request)
    {
        try {
            $usuario = $request->user();
            $pagos = Pago::with('suscripcion.plan')->whereHas('suscripcion', function ($consulta) use ($usuario) {
                $consulta->where('usuario_id', $usuario->id);
            })->orderByDesc('fecha_pago')->get();
            return response()->json(['mensaje' => 'Pagos consultados correctamente', 'pagos' => $pagos], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar los pagos', ['usuario_id' => $request->user()->id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudieron consultar los pagos.'], 500);
        }
    }

    // Consultar el detalle de un pago del usuario
    public function show(Request $request, $id)
    {
        try {
            $usuario = $request->user();
            $pago = Pago::with('suscripcion.plan')->whereHas('suscripcion', function ($consulta) use ($usuario) {
                $consulta->where('usuario_id', $usuario->id);
            })->find($id);
            if (!$pago) return response()->json(['mensaje' => 'El pago no existe o no está disponible.'], 404);
            return response()->json(['mensaje' => 'Pago consultado correctamente', 'pago' => $pago], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar el pago', ['pago_id' => $id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo consultar el pago.'], 500);
        }
    }

    // Consultar todos los pagos para el administrador
    public function adminIndex(Request $request)
    {
        $datos = $request->validate([
            'buscar' => 'nullable|string|max:150',
            'metodo_pago' => 'nullable|in:pse,tarjeta,nequi,daviplata',
            'fecha_desde' => 'nullable|date_format:Y-m-d',
            'fecha_hasta' => 'nullable|date_format:Y-m-d' . ($request->filled('fecha_desde') ? '|after_or_equal:fecha_desde' : ''),
        ]);
        try {
            $inicioMes = now()->startOfMonth();
            $estadisticas = [
                'total_pagos' => Pago::count(),
                'ingresos_totales' => Pago::sum('monto'),
                'ingresos_mes' => Pago::where('fecha_pago', '>=', $inicioMes)->where('fecha_pago', '<', $inicioMes->copy()->addMonth())->sum('monto'),
            ];
            $consulta = Pago::with(['suscripcion.plan', 'suscripcion.user:id,nombre,email,imagen_url']);
            if (!empty($datos['metodo_pago'])) $consulta->where('metodo_pago', $datos['metodo_pago']);
            if (!empty($datos['fecha_desde'])) $consulta->where('fecha_pago', '>=', Carbon::parse($datos['fecha_desde'])->startOfDay());
            if (!empty($datos['fecha_hasta'])) $consulta->where('fecha_pago', '<', Carbon::parse($datos['fecha_hasta'])->addDay()->startOfDay());
            $termino = trim($datos['buscar'] ?? '');
            if ($termino !== '') {
                $buscar = '%' . $termino . '%';
                $consulta->where(function ($query) use ($buscar) {
                    $query->where('referencia_pago', 'ilike', $buscar)->orWhereHas('suscripcion.user', function ($usuario) use ($buscar) {
                        $usuario->where('nombre', 'ilike', $buscar)->orWhere('email', 'ilike', $buscar);
                    });
                });
            }
            $pagos = $consulta->orderByDesc('fecha_pago')->orderByDesc('id')->get();
            return response()->json(['mensaje' => 'Pagos consultados correctamente.', 'pagos' => $pagos, 'estadisticas' => $estadisticas], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar los pagos administrativos', ['error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudieron consultar los pagos.'], 500);
        }
    }

    // Consultar el detalle de cualquier pago como administrador
    public function adminShow($id)
    {
        try {
            $pago = Pago::with(['suscripcion.plan', 'suscripcion.user:id,nombre,email,imagen_url'])->find($id);
            if (!$pago) return response()->json(['mensaje' => 'El pago no existe.'], 404);
            return response()->json(['mensaje' => 'Pago consultado correctamente.', 'pago' => $pago], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar el detalle administrativo del pago', ['pago_id' => $id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo consultar el pago.'], 500);
        }
    }
}
