<?php

namespace App\Services;

use App\Models\Plant;
use App\Models\Plaga;
use App\Models\SugerenciaIa;
use App\Models\Notificacion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class SugerenciaIAService
{
    public function registrar(array $datos): ?SugerenciaIa
    {
        $tipo = Str::lower(trim((string) ($datos['tipo'] ?? '')));
        $nombreComun = trim((string) ($datos['nombre_comun'] ?? ''));
        $nombreCientifico = trim((string) ($datos['nombre_cientifico'] ?? ''));
        $descripcion = trim((string) ($datos['descripcion'] ?? ''));

        // Validamos los datos de la sugerencia
        if (!in_array($tipo, ['planta', 'plaga'], true)) {
            throw new InvalidArgumentException('Tipo de sugerencia no válido.');
        }

        if ($nombreComun === '' && $nombreCientifico === '') {
            throw new InvalidArgumentException('La sugerencia necesita un nombre.');
        }

        if (
            mb_strlen($nombreComun) > 100 ||
            mb_strlen($nombreCientifico) > 150 ||
            ($nombreComun === '' && mb_strlen($nombreCientifico) > 100)
        ) {
            throw new InvalidArgumentException('El nombre supera la longitud permitida.');
        }

        try {
            return DB::transaction(function () use (
                $tipo,
                $nombreComun,
                $nombreCientifico,
                $descripcion
            ) {
                $modelo = $tipo === 'planta' ? Plant::class : Plaga::class;

                $nombres = array_values(array_unique(array_filter([
                    $nombreComun,
                    $nombreCientifico,
                ], fn ($nombre) => $nombre !== '')));

                $coincidencia = function ($consulta) use ($nombres) {
                    foreach ($nombres as $nombre) {
                        $normalizado = Str::lower(trim($nombre));

                        $consulta->orWhereRaw(
                            'LOWER(TRIM(nombre_comun)) = ?',
                            [$normalizado]
                        )->orWhereRaw(
                            'LOWER(TRIM(nombre_cientifico)) = ?',
                            [$normalizado]
                        );
                    }
                };

                // Comprobamos si existe en el catálogo
                if ($modelo::where($coincidencia)->exists()) {
                    return null;
                }

                // Evitamos sugerencias repetidas
                if (SugerenciaIa::where('tipo', $tipo)
                    ->where($coincidencia)
                    ->exists()) {
                    return null;
                }

                // Registramos la sugerencia
                $sugerencia = SugerenciaIa::create([
                    'tipo' => $tipo,
                    'nombre_comun' => $nombreComun !== ''
                        ? $nombreComun
                        : $nombreCientifico,
                    'nombre_cientifico' => $nombreCientifico ?: null,
                    'descripcion' => $descripcion ?: null,
                    'estado' => 'pendiente',
                ]);

                // Notificamos a los administradores
                $this->notificarAdministradores($sugerencia);

                return $sugerencia;
            });

        } catch (Throwable $e) {
            Log::error('Error al registrar sugerencia IA', [
                'tipo' => $tipo,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    // Notificamos a los administradores activos
    private function notificarAdministradores(
        SugerenciaIa $sugerencia
    ): void {
        $administradores = User::whereHas('role', function ($consulta) {
            $consulta->whereRaw(
                'LOWER(nombre) = ?',
                ['administrador']
            );
        })
            ->where('estado', 'activa')
            ->get(['id']);

        $nombre = $sugerencia->nombre_cientifico
            ?: $sugerencia->nombre_comun;

        $titulo = $sugerencia->tipo === 'planta'
            ? 'Nueva sugerencia de planta'
            : 'Nueva sugerencia de plaga';

        foreach ($administradores as $administrador) {
            Notificacion::create([
                'usuario_id' => $administrador->id,
                'actividad_cuidado_id' => null,
                'aplicacion_tratamiento_id' => null,
                'sugerencia_ia_id' => $sugerencia->id,
                'tipo' => 'sugerencia_ia',
                'titulo' => $titulo,
                'mensaje' => "El asistente de Florae identificó una {$sugerencia->tipo} que no está registrada en el catálogo: {$nombre}.",
                'fecha_envio' => now(),
                'fecha_lectura' => null,
            ]);
        }

        Log::info('Sugerencia IA registrada correctamente', [
            'sugerencia_id' => $sugerencia->id,
            'administradores_notificados' => $administradores->count(),
        ]);
    }
}
