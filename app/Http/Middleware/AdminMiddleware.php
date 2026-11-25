<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Obtener el usuario autenticado
        $user = $request->user();

        // Verificar que exista y tenga el rol administrador
        if (!$user || !$user->role ||
            strtolower($user->role->nombre) !== 'administrador') {

            return response()->json([
                'mensaje' => 'No tienes permisos para realizar esta acción.'
            ], 403);
        }

        // Verificar que la cuenta esté activa
        if ($user->estado !== 'activa') {
            return response()->json([
                'mensaje' => 'Tu cuenta está suspendida.'
            ], 403);
        }

        return $next($request);
    }
}
