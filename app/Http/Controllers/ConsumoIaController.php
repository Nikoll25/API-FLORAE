<?php

namespace App\Http\Controllers;

use App\Services\CreditoIAService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class ConsumoIaController extends Controller
{
    // Consultar los créditos del usuario
    public function index(
        Request $request,
        CreditoIAService $creditoService
    ) {
        try {
            $usuario = $request->user();

            $creditos = $creditoService->consultar($usuario);

            return response()->json([
                'mensaje' => 'Créditos consultados correctamente',
                'creditos' => $creditos,
            ], 200);

        } catch (Throwable $error) {

            Log::error('Error al consultar los créditos de IA', [
                'usuario_id' => $request->user()->id,
                'error' => $error->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar los créditos.',
            ], 500);
        }
    }
}
