<?php

namespace App\Services;


use App\Models\Plan;
use App\Models\User;
use App\Models\Suscripcion;
use App\Models\ConsumoIa;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CreditoIAService
{
    // Consultar los créditos del usuario
    public function consultar(User $usuario): array
    {
        $fechaActual = now();

        // Buscar una suscripción vigente
        $suscripcion = Suscripcion::with('plan')
            ->where('usuario_id', $usuario->id)
            ->where('estado', 'activa')
            ->whereDate('fecha_inicio', '<=', $fechaActual)
            ->whereDate('fecha_vencimiento', '>', $fechaActual)
            ->latest('fecha_inicio')
            ->first();

        // Consultar los créditos del plan Premium
        if ($suscripcion) {

            $plan = $suscripcion->plan;

            $fechaInicio = $suscripcion->fecha_inicio;
            $fechaFin = $suscripcion->fecha_vencimiento;

            $consumidos = ConsumoIa::where('usuario_id', $usuario->id)
                ->where('suscripcion_id', $suscripcion->id)
                ->sum('cantidad_creditos');

        } else {

            // Utilizar el plan gratuito
            $plan = Plan::where('nombre', 'Gratuito')
                ->where('estado', 'activo')
                ->first();

            if (!$plan) {
                throw new RuntimeException(
                    'El plan gratuito no está disponible.'
                );
            }

            $fechaInicio = $fechaActual->copy()->startOfMonth();
            $fechaFin = $fechaInicio->copy()->addMonth();

            // Consultar los consumos gratuitos del mes
            $consumidos = ConsumoIa::where('usuario_id', $usuario->id)
                ->whereNull('suscripcion_id')
                ->where('fecha_consumo', '>=', $fechaInicio)
                ->where('fecha_consumo', '<', $fechaFin)
                ->sum('cantidad_creditos');
        }

        $limite = (int) $plan->creditos_mensuales;
        $consumidos = (int) $consumidos;

        $disponibles = max(0, $limite - $consumidos);

        return [
            'plan_id' => $plan->id,
            'plan' => $plan->nombre,
            'suscripcion_id' => $suscripcion?->id,
            'es_premium' => $suscripcion !== null,
            'creditos_totales' => $limite,
            'creditos_consumidos' => $consumidos,
            'creditos_disponibles' => $disponibles,
            'fecha_inicio' => $fechaInicio->toDateString(),
            'fecha_vencimiento' => $fechaFin->toDateString(),
            'puede_consultar' => $disponibles > 0,
        ];
    }

    // Verificar si el usuario tiene créditos disponibles
    public function tieneCreditos(User $usuario): bool
    {
        $creditos = $this->consultar($usuario);

        return $creditos['puede_consultar'];
    }

    // Registrar el consumo de un crédito
    public function consumir(
        User $usuario,
        array $periodoEsperado
    ): array {
        return DB::transaction(function () use (
            $usuario,
            $periodoEsperado
        ) {
            // Evitar consumos simultáneos que superen el límite
            $usuario = User::lockForUpdate()
                ->findOrFail($usuario->id);

            $creditos = $this->consultar($usuario);

            // Verificar que el plan no haya cambiado durante la consulta
            if (
                $creditos['suscripcion_id'] !==
                    $periodoEsperado['suscripcion_id'] ||
                $creditos['fecha_inicio'] !==
                    $periodoEsperado['fecha_inicio']
            ) {
                throw new RuntimeException(
                    'Tu período de créditos ha cambiado. Inténtalo nuevamente.'
                );
            }

            if (!$creditos['puede_consultar']) {
                throw new RuntimeException(
                    'No tienes créditos disponibles.'
                );
            }

            ConsumoIa::create([
                'usuario_id' => $usuario->id,
                'suscripcion_id' => $creditos['suscripcion_id'],
                'fecha_consumo' => now(),
                'cantidad_creditos' => 1,
            ]);

            return $this->consultar($usuario);
        });
    }
}
