<?php

namespace App\Http\Controllers;

use App\Models\SugerenciaIa;
use App\Services\SugerenciaIAService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Log};
use Throwable;

class SugerenciaIaController extends Controller
{
    // Consultar las sugerencias registradas
    public function index(Request $request)
    {
        $datos = $request->validate([
            'tipo' => 'nullable|in:planta,plaga',
            'estado' => 'nullable|in:pendiente,aceptada,rechazada',
            'buscar' => 'nullable|string|max:150'
        ]);

        try {
            $consulta = SugerenciaIa::with('administrador:id,nombre');

            foreach (['tipo', 'estado'] as $campo) {
                if (!empty($datos[$campo])) {
                    $consulta->where($campo, $datos[$campo]);
                }
            }

            if (!empty($datos['buscar'])) {
                $buscar = trim($datos['buscar']);

                $consulta->where(fn ($q) =>
                    $q->where('nombre_comun', 'ilike', "%{$buscar}%")
                        ->orWhere('nombre_cientifico', 'ilike', "%{$buscar}%")
                );
            }

            $sugerencias = $consulta->latest()
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString();

            $conteos = SugerenciaIa::selectRaw('estado, COUNT(*) as cantidad')
                ->groupBy('estado')
                ->pluck('cantidad', 'estado');

            $estadisticas = [
                'total' => (int) $conteos->sum(),
                'pendientes' => (int) ($conteos['pendiente'] ?? 0),
                'aceptadas' => (int) ($conteos['aceptada'] ?? 0),
                'rechazadas' => (int) ($conteos['rechazada'] ?? 0)
            ];

            return response()->json([
                'mensaje' => 'Sugerencias consultadas correctamente.',
                'sugerencias' => $sugerencias,
                'pendientes' => $estadisticas['pendientes'],
                'estadisticas' => $estadisticas
            ]);

        } catch (Throwable $e) {
            Log::error('Error al consultar sugerencias IA', [
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar las sugerencias.'
            ], 500);
        }
    }

    // Consultar una sugerencia y sus recomendaciones
    public function show($id, SugerenciaIAService $servicio)
    {
        try {
            $sugerencia = SugerenciaIa::with('administrador:id,nombre')
                ->find($id);

            if (!$sugerencia) {
                return response()->json([
                    'mensaje' => 'La sugerencia no existe.'
                ], 404);
            }

            $adicionales = $servicio->ampliar($sugerencia);

            return response()->json([
                'mensaje' => 'Sugerencia consultada correctamente.',
                'sugerencia' => $sugerencia,
                'datos_adicionales' => $adicionales ?: (object) [],
                'aviso' => !$adicionales && $sugerencia->estado === 'pendiente'
                    ? 'No se pudieron generar los datos adicionales. Puedes completar el formulario manualmente.'
                    : null
            ]);

        } catch (Throwable $e) {
            Log::error('Error al consultar sugerencia IA', [
                'sugerencia_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'mensaje' => 'No se pudo consultar la sugerencia.'
            ], 500);
        }
    }

    // Preparar los datos sin cambiar el estado
    public function aceptar($id, SugerenciaIAService $servicio)
    {
        try {
            $sugerencia = SugerenciaIa::find($id);

            if (!$sugerencia) {
                return response()->json([
                    'mensaje' => 'La sugerencia no existe.'
                ], 404);
            }

            if ($sugerencia->estado !== 'pendiente') {
                return response()->json([
                    'mensaje' => 'Esta sugerencia ya fue revisada.'
                ], 409);
            }

            $datos = $sugerencia->only([
                'nombre_comun',
                'nombre_cientifico',
                'descripcion'
            ]);

            // Obtener las recomendaciones de Gemini
            $adicionales = $servicio->ampliar($sugerencia);

            // Evitar reemplazar datos existentes con valores vacíos
            $adicionalesValidos = array_filter(
                $adicionales,
                fn ($valor) => $valor !== null && $valor !== ''
            );

            $datos = array_merge($datos, $adicionalesValidos);

            // Verificar que la sugerencia siga pendiente
            $sugerencia->refresh();

            if ($sugerencia->estado !== 'pendiente') {
                return response()->json([
                    'mensaje' => 'Esta sugerencia ya fue revisada.'
                ], 409);
            }

            return response()->json([
                'mensaje' => 'Datos preparados para el registro.',
                'sugerencia_id' => $sugerencia->id,
                'tipo' => $sugerencia->tipo,
                'datos' => $datos,
                'datos_adicionales' => $adicionales ?: (object) [],
                'aviso' => !$adicionales
                    ? 'No se pudieron generar los datos adicionales. Puedes completar el formulario manualmente.'
                    : null
            ]);

        } catch (Throwable $e) {
            Log::error('Error al preparar sugerencia IA', [
                'sugerencia_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'mensaje' => 'No se pudo preparar la sugerencia.'
            ], 500);
        }
    }

    // Rechazar una sugerencia
    public function rechazar(Request $request, $id)
    {
        try {
            return DB::transaction(function () use ($request, $id) {
                $sugerencia = SugerenciaIa::lockForUpdate()->find($id);

                if (!$sugerencia) {
                    return response()->json([
                        'mensaje' => 'La sugerencia no existe.'
                    ], 404);
                }

                if ($sugerencia->estado !== 'pendiente') {
                    return response()->json([
                        'mensaje' => 'Esta sugerencia ya fue revisada.'
                    ], 409);
                }

                $sugerencia->update([
                    'estado' => 'rechazada',
                    'administrador_id' => $request->user()->id,
                    'fecha_revision' => now()
                ]);

                return response()->json([
                    'mensaje' => 'Sugerencia rechazada correctamente.',
                    'sugerencia' => $sugerencia->fresh()
                        ->load('administrador:id,nombre')
                ]);
            });

        } catch (Throwable $e) {
            Log::error('Error al rechazar sugerencia IA', [
                'sugerencia_id' => $id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'mensaje' => 'No se pudo rechazar la sugerencia.'
            ], 500);
        }
    }
}
