<?php

namespace App\Http\Controllers;

use App\Models\AplicacionTratamiento;
use App\Models\Medicamento;
use App\Models\MedicamentoAplicacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicamentoAplicacionController extends Controller
{
     // Consultar los medicamentos de una aplicación de tratamiento
    public function index(Request $request, $aplicacionId)
    {
        $aplicacion = $this->buscarAplicacion($request, $aplicacionId);

        return response()->json([
            'mensaje' => 'Medicamentos consultados correctamente',
            'medicamentos' => $aplicacion->medicamentosAplicados()
                ->with('medicamento')
                ->get()
        ]);
    }

    // Registrar varios medicamentos en un tratamiento aplicado
    public function store(Request $request)
    {
        $datos = $request->validate([
            'aplicacion_tratamiento_id' => 'required|integer|exists:aplicacion_tratamientos,id',
            'medicamentos' => 'required|array|min:1',
            'medicamentos.*' => 'required|integer|distinct|exists:medicamentos,id'
        ]);

        $aplicacion = $this->buscarAplicacion(
            $request,
            $datos['aplicacion_tratamiento_id']
        );

        // Comprobar que todos los medicamentos estén disponibles
        $cantidadValidos = Medicamento::whereIn('id', $datos['medicamentos'])
            ->where('estado', 'activo')
            ->whereHas('tratamientos', function ($consulta) use ($aplicacion) {
                $consulta->where(
                    'tratamientos.id',
                    $aplicacion->tratamiento_id
                );
            })
            ->count();

        if ($cantidadValidos !== count($datos['medicamentos'])) {
            throw ValidationException::withMessages([
                'medicamentos' => [
                    'Uno o varios medicamentos no están activos o no pertenecen al tratamiento.'
                ]
            ]);
        }

        $registrados = DB::transaction(function () use ($aplicacion, $datos) {
            foreach ($datos['medicamentos'] as $medicamentoId) {
                MedicamentoAplicacion::firstOrCreate([
                    'aplicacion_tratamiento_id' => $aplicacion->id,
                    'medicamento_id' => $medicamentoId
                ]);
            }

            return $aplicacion->medicamentosAplicados()
                ->with('medicamento')
                ->get();
        });

        return response()->json([
            'mensaje' => 'Medicamentos registrados correctamente',
            'medicamentos' => $registrados
        ], 201);
    }

    // Eliminar un medicamento registrado por el usuario
    public function destroy(Request $request, $id)
    {
        $registro = MedicamentoAplicacion::findOrFail($id);

        $this->buscarAplicacion(
            $request,
            $registro->aplicacion_tratamiento_id
        );

        $registro->delete();

        return response()->json([
            'mensaje' => 'Medicamento retirado del tratamiento correctamente'
        ]);
    }

    // Comprobar que la aplicación pertenezca al usuario
    private function buscarAplicacion(Request $request, $id)
    {
        $aplicacion = AplicacionTratamiento::with(
            'historialPlaga.plagaJardin.plantaJardin.jardin'
        )->findOrFail($id);

        $jardin = $aplicacion->historialPlaga
            ?->plagaJardin
            ?->plantaJardin
            ?->jardin;

        if (!$jardin || $jardin->user_id !== $request->user()->id) {
            abort(403, 'No tienes permiso para acceder a esta aplicación.');
        }

        return $aplicacion;
    }
}
