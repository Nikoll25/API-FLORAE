<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SuscripcionController extends Controller
{
    // Consultar el plan actual del usuario
    public function actual(Request $request)
    {
        try {
            $usuario = $request->user();
            $this->actualizarVencidas($usuario->id);
            $suscripcion = Suscripcion::with('plan')->where('usuario_id', $usuario->id)->where('estado', 'activa')->whereDate('fecha_inicio', '<=', today())->whereDate('fecha_vencimiento', '>', today())->latest('fecha_inicio')->first();
            if ($suscripcion) {
                return response()->json(['mensaje' => 'Suscripción consultada correctamente', 'plan' => $suscripcion->plan, 'suscripcion' => $suscripcion, 'es_premium' => true], 200);
            }
            $plan = Plan::where('nombre', 'Gratuito')->where('estado', 'activo')->first();
            if (!$plan) return response()->json(['mensaje' => 'El plan gratuito no está disponible.'], 503);
            return response()->json(['mensaje' => 'Actualmente tienes el plan gratuito', 'plan' => $plan, 'suscripcion' => null, 'es_premium' => false], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar la suscripción actual', ['usuario_id' => $request->user()->id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo consultar la suscripción actual.'], 500);
        }
    }

    // Consultar el historial del usuario
    public function index(Request $request)
    {
        try {
            $usuario = $request->user();
            $this->actualizarVencidas($usuario->id);
            $suscripciones = Suscripcion::with(['plan', 'pagos'])->where('usuario_id', $usuario->id)->orderByDesc('fecha_inicio')->orderByDesc('id')->get();
            return response()->json(['mensaje' => 'Suscripciones consultadas correctamente', 'suscripciones' => $suscripciones], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar las suscripciones', ['error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudieron consultar las suscripciones.'], 500);
        }
    }

    // Consultar las suscripciones para el administrador
    public function adminIndex(Request $request)
    {
        $datos = $request->validate(['estado' => 'nullable|in:activa,vencida', 'buscar' => 'nullable|string|max:150']);
        try {
            $this->actualizarVencidas();
            $estadisticas = [
                'total' => Suscripcion::count(),
                'activas' => Suscripcion::where('estado', 'activa')->whereDate('fecha_inicio', '<=', today())->whereDate('fecha_vencimiento', '>', today())->count(),
                'vencidas' => Suscripcion::where('estado', 'vencida')->count(),
            ];
            $consulta = Suscripcion::with(['user:id,nombre,email,imagen_url', 'plan'])->withCount('pagos');
            if (!empty($datos['estado'])) {
                $consulta->where('estado', $datos['estado']);
                if ($datos['estado'] === 'activa') $consulta->whereDate('fecha_inicio', '<=', today())->whereDate('fecha_vencimiento', '>', today());
            }
            if (!empty(trim($datos['buscar'] ?? ''))) {
                $buscar = '%' . trim($datos['buscar']) . '%';
                $consulta->whereHas('user', function ($query) use ($buscar) {
                    $query->where('nombre', 'ilike', $buscar)->orWhere('email', 'ilike', $buscar);
                });
            }
            $suscripciones = $consulta->orderByDesc('fecha_inicio')->orderByDesc('id')->get();
            return response()->json(['mensaje' => 'Suscripciones consultadas correctamente.', 'suscripciones' => $suscripciones, 'estadisticas' => $estadisticas], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar las suscripciones administrativas', ['error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudieron consultar las suscripciones.'], 500);
        }
    }

    // Consultar el detalle de una suscripción
    public function adminShow($id)
    {
        try {
            $this->actualizarVencidas();
            $suscripcion = Suscripcion::with(['user:id,nombre,email,imagen_url', 'plan', 'pagos'])->withSum('consumosIa as creditos_consumidos', 'cantidad_creditos')->find($id);
            if (!$suscripcion) return response()->json(['mensaje' => 'La suscripción no existe.'], 404);
            $suscripcion->creditos_consumidos = (int) $suscripcion->creditos_consumidos;
            return response()->json(['mensaje' => 'Suscripción consultada correctamente.', 'suscripcion' => $suscripcion], 200);
        } catch (Throwable $error) {
            Log::error('Error al consultar el detalle de la suscripción', ['suscripcion_id' => $id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo consultar la suscripción.'], 500);
        }
    }

    // Contratar el plan Premium
    public function contratar(Request $request)
    {
        return $this->procesarSuscripcion($request, false);
    }

    // Renovar manualmente el plan Premium
    public function renovar(Request $request)
    {
        return $this->procesarSuscripcion($request, true);
    }

    // Registrar la suscripción y su pago simulado
    private function procesarSuscripcion(Request $request, bool $renovacion)
    {
        $datos = $request->validate(['plan_id' => 'required|integer|exists:plans,id', 'metodo_pago' => 'required|in:pse,tarjeta,nequi,daviplata']);
        try {
            return DB::transaction(function () use ($request, $datos, $renovacion) {
                $usuario = User::lockForUpdate()->findOrFail($request->user()->id);
                $this->actualizarVencidas($usuario->id);
                $plan = Plan::where('estado', 'activo')->where('nombre', 'Premium')->where('precio', '>', 0)->find($datos['plan_id']);
                if (!$plan) return response()->json(['mensaje' => 'El plan seleccionado no está disponible.'], 422);
                $suscripcionActiva = Suscripcion::where('usuario_id', $usuario->id)->where('estado', 'activa')->whereDate('fecha_vencimiento', '>', today())->exists();
                if ($suscripcionActiva) return response()->json(['mensaje' => 'Ya tienes una suscripción vigente. Podrás renovarla cuando finalice.'], 409);
                if ($renovacion) {
                    $suscripcionAnterior = Suscripcion::where('usuario_id', $usuario->id)->where('plan_id', $plan->id)->where('estado', 'vencida')->exists();
                    if (!$suscripcionAnterior) return response()->json(['mensaje' => 'No tienes una suscripción anterior para renovar.'], 409);
                }
                $fechaInicio = today();
                $fechaVencimiento = $fechaInicio->copy()->addMonthNoOverflow();
                $suscripcion = Suscripcion::create(['usuario_id' => $usuario->id, 'plan_id' => $plan->id, 'fecha_inicio' => $fechaInicio, 'fecha_vencimiento' => $fechaVencimiento, 'estado' => 'activa']);
                $pago = Pago::create(['suscripcion_id' => $suscripcion->id, 'monto' => $plan->precio, 'metodo_pago' => $datos['metodo_pago'], 'referencia_pago' => 'SIM-' . Str::uuid(), 'fecha_pago' => now()]);
                return response()->json(['mensaje' => $renovacion ? 'Suscripción renovada correctamente' : 'Suscripción contratada correctamente', 'suscripcion' => $suscripcion->load('plan'), 'pago' => $pago, 'pago_simulado' => true], 201);
            });
        } catch (Throwable $error) {
            Log::error('Error al procesar la suscripción', ['usuario_id' => $request->user()->id, 'error' => $error->getMessage()]);
            return response()->json(['mensaje' => 'No se pudo procesar la suscripción. Inténtalo nuevamente.'], 500);
        }
    }

    // Actualizar las suscripciones que finalizaron
    private function actualizarVencidas($usuarioId = null)
    {
        $consulta = Suscripcion::where('estado', 'activa')->whereDate('fecha_vencimiento', '<=', today());
        if ($usuarioId !== null) $consulta->where('usuario_id', $usuarioId);
        $consulta->update(['estado' => 'vencida']);
    }
}
