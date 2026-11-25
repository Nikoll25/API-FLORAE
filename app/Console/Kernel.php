<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    // Programar las tareas automáticas de Florae
    protected function schedule(Schedule $schedule): void
    {
        // Revisar los cuidados pendientes cada cinco minutos
        $schedule->command('florae:generar-notificaciones')
            ->everyFiveMinutes()
            ->withoutOverlapping();
        // Actualizar las suscripciones vencidas
        $schedule->command('suscripciones:vencer')
            ->dailyAt('00:00')
            ->withoutOverlapping();
    }


    // Registrar los comandos de Laravel
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
