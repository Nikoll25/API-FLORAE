<?php

namespace App\Http\Controllers;

use App\Models\Plant;
use App\Models\Plaga;
use App\Models\User;
use App\Models\Suscripcion;
use App\Models\SugerenciaIa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'meses' => 'nullable|integer|in:3,6,12',
        ]);

        try {
            $hoy = now()->toDateString();
            $meses = (int) $request->input('meses', 6);

            // Contar los registros actuales
            $plantas = Plant::count();
            $usuarios = User::whereHas('role', fn ($query) => $query->where('nombre', 'usuario'))->count();
            $plagas = Plaga::count();

            // Contar las suscripciones vigentes
            $suscripciones = Suscripcion::where('estado', 'activa')
                ->whereDate('fecha_inicio', '<=', $hoy)
                ->whereDate('fecha_vencimiento', '>', $hoy)
                ->count();

            // Contar las sugerencias pendientes
            $sugerencias = SugerenciaIa::where('estado', 'pendiente')->count();

            // Obtener los datos históricos
            $crecimiento = $this->obtenerCrecimiento($meses);

            return response()->json([
                'mensaje' => 'Estadísticas consultadas correctamente.',
                'estadisticas' => [
                    'plantas' => $plantas,
                    'usuarios' => $usuarios,
                    'plagas' => $plagas,
                    'suscripciones_activas' => $suscripciones,
                    'sugerencias_pendientes' => $sugerencias,
                ],
                'crecimiento' => $crecimiento,
            ], 200);

        } catch (Throwable $e) {
            Log::error('Error al consultar las estadísticas del dashboard', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'mensaje' => 'No se pudieron consultar las estadísticas del dashboard.',
            ], 500);
        }
    }

    private function obtenerCrecimiento(int $meses): array
    {
        $comunidad = [];
        $catalogo = [];
        $mesActual = now()->startOfMonth();

        for ($i = $meses - 1; $i >= 0; $i--) {
            $inicio = $mesActual->copy()->subMonths($i);
            $fin = $inicio->copy()->endOfMonth();

            if ($fin->isFuture()) {
                $fin = now();
            }

            $mes = ucfirst($inicio->locale('es')->translatedFormat('M'));
            $periodo = $inicio->format('Y-m');

            // Usuarios registrados hasta ese mes
            $usuarios = User::whereHas('role', fn ($query) => $query->where('nombre', 'usuario'))
                ->where('fecha_registro', '<=', $fin)
                ->count();

            // Usuarios que han contratado Premium hasta ese mes
            $premium = Suscripcion::whereHas('plan', fn ($query) => $query->where('nombre', 'Premium'))
                ->whereDate('fecha_inicio', '<=', $fin->toDateString())
                ->distinct()
                ->count('usuario_id');

            // Plantas agregadas durante el mes
            $plantas = Plant::whereBetween('created_at', [$inicio, $fin])->count();

            // Plagas agregadas durante el mes
            $plagas = Plaga::whereBetween('created_at', [$inicio, $fin])->count();

            $comunidad[] = [
                'mes' => $mes,
                'periodo' => $periodo,
                'usuarios' => $usuarios,
                'premium' => $premium,
            ];

            $catalogo[] = [
                'mes' => $mes,
                'periodo' => $periodo,
                'plantas' => $plantas,
                'plagas' => $plagas,
            ];
        }

        return [
            'meses' => $meses,
            'comunidad' => $comunidad,
            'catalogo' => $catalogo,
        ];
    }
}
