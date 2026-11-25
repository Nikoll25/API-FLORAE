<?php

namespace App\Console\Commands;

use App\Models\Suscripcion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class VencerSuscripciones extends Command
{
    protected $signature = 'suscripciones:vencer';

    protected $description = 'Actualiza el estado de las suscripciones vencidas';

    public function handle(): int
    {
        try {

            // Buscar y actualizar las suscripciones vencidas
            $cantidad = Suscripcion::where('estado', 'activa')
                ->whereDate('fecha_vencimiento', '<=', now())
                ->update([
                    'estado' => 'vencida',
                ]);

            $this->info("Suscripciones vencidas actualizadas: {$cantidad}");

            return self::SUCCESS;

        } catch (Throwable $e) {

            // Registrar el error
            Log::error('Error al actualizar las suscripciones vencidas', [
                'error' => $e->getMessage(),
            ]);

            $this->error('No se pudieron actualizar las suscripciones.');

            return self::FAILURE;
        }
    }
}
