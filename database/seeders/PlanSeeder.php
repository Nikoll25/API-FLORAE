<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $planes = [
            [
                'nombre' => 'Gratuito',
                'descripcion' => 'Acceso al asistente de inteligencia artificial con 10 créditos mensuales gratuitos.',
                'precio' => 0,
                'creditos_mensuales' => 10,
            ],
            [
                'nombre' => 'Premium',
                'descripcion' => 'Acceso al asistente de inteligencia artificial con 100 créditos mensuales.',
                'precio' => 20000,
                'creditos_mensuales' => 100,
            ],
        ];

        foreach ($planes as $plan) {
            DB::table('plans')->updateOrInsert(
                ['nombre' => $plan['nombre']],
                array_merge($plan, [
                    'estado' => 'activo',
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
