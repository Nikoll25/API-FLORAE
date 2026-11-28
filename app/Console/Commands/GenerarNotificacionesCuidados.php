<?php

namespace App\Console\Commands;

use App\Models\ActividadCuidado;
use App\Models\Notificacion;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class GenerarNotificacionesCuidados extends Command
{
    protected $signature = 'florae:generar-notificaciones';

    protected $description = 'Genera recordatorios de cuidados pendientes';

    public function handle()
    {
        $hoy = Carbon::today()->toDateString();
        $generadas = 0;

        try {
            ActividadCuidado::with([
                'plantaJardin.jardin.user',
                'plantaJardin.plant',
                'plantCare',
            ])
                ->where('estado', 'pendiente')
                ->whereDate('fecha_programada', '<=', $hoy)
                ->chunkById(100, function ($actividades) use ($hoy, &$generadas) {

                    foreach ($actividades as $actividad) {
                        $plantaJardin = $actividad->plantaJardin;
                        $usuario = $plantaJardin?->jardin?->user;

                        if (!$usuario) {
                            continue;
                        }

                        // Respetar las preferencias del usuario
                        if (!$usuario->notificaciones_cuidados) {
                            continue;
                        }

                        // Evitar notificaciones repetidas
                        $existe = Notificacion::where('usuario_id', $usuario->id)
                            ->where('actividad_cuidado_id', $actividad->id)
                            ->where('tipo', 'cuidado')
                            ->exists();

                        if ($existe) {
                            continue;
                        }

                        // Usar el alias o el nombre de la especie
                        $alias = trim((string) $plantaJardin->alias);

                        $nombrePlanta = $alias !== ''
                            ? $alias
                            : ($plantaJardin->plant?->nombre_comun
                                ?: $plantaJardin->plant?->nombre_cientifico
                                ?: 'tu planta');

                        $tipoCuidado =
                            $actividad->plantCare?->tipo ?? 'cuidado';

                        $vencida = $actividad->fecha_programada
                            ->toDateString() < $hoy;

                        $titulo = $vencida
                            ? 'Tienes un cuidado vencido'
                            : 'Tienes un cuidado para hoy';

                        $mensaje = $vencida
                            ? "Tienes pendiente {$tipoCuidado} de {$nombrePlanta}. La fecha programada ya pasó."
                            : "Hoy debes realizar {$tipoCuidado} de {$nombrePlanta}.";

                        Notificacion::create([
                            'usuario_id' => $usuario->id,
                            'actividad_cuidado_id' => $actividad->id,
                            'aplicacion_tratamiento_id' => null,
                            'tipo' => 'cuidado',
                            'titulo' => $titulo,
                            'mensaje' => $mensaje,
                            'fecha_envio' => now(),
                            'fecha_lectura' => null,
                        ]);

                        $generadas++;
                    }
                });

            $this->info("Notificaciones generadas: {$generadas}");

            return self::SUCCESS;

        } catch (\Throwable $error) {
            report($error);

            $this->error('No se pudieron generar todas las notificaciones.');
            $this->info("Notificaciones generadas antes del error: {$generadas}");

            return self::FAILURE;
        }
    }
}
