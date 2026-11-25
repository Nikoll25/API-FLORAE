<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Jardin;

class JardinController extends Controller
{
     // Consultar el jardín del usuario autenticado
    public function show(Request $request)
    {
        $usuario = $request->user();

        $jardin = Jardin::with('plantasJardin.plant')
            ->where('user_id', $usuario->id)
            ->first();

        if (!$jardin) {
            return response()->json([
                'mensaje' => 'No se encontró el jardín del usuario'
            ], 404);
        }

        return response()->json([
            'mensaje' => 'Jardín consultado correctamente',
            'jardin' => $jardin
        ], 200);
    }
}
