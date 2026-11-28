<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlantCareSeeder extends Seeder
{
    public function run(): void
    {
        $cuidados = [
            'Cattleya trianae' => [
                ['Riego', 'Regar cuando el sustrato esté casi seco. Evitar encharcamientos.', 5],
                ['Luz', 'Luz brillante indirecta y buena ventilación.', null],
                ['Temperatura', 'Mantener entre 18 y 28 °C.', null],
                ['Fertilización', 'Aplicar fertilizante para orquídeas durante el crecimiento.', 15],
            ],
            'Dianthus caryophyllus' => [
                ['Riego', 'Mantener el sustrato ligeramente húmedo sin encharcar.', 3],
                ['Luz', 'Recibir abundante luz solar.', null],
                ['Temperatura', 'Mantener entre 10 y 24 °C.', null],
                ['Fertilización', 'Aplicar fertilizante para plantas con flores durante el crecimiento.', 30],
            ],
            'Dracaena trifasciata' => [
                ['Riego', 'Regar únicamente cuando el sustrato esté completamente seco.', 15],
                ['Luz', 'Prefiere luz indirecta, aunque tolera poca iluminación.', null],
                ['Temperatura', 'Mantener entre 15 y 30 °C.', null],
                ['Fertilización', 'Aplicar fertilizante para suculentas durante el crecimiento.', 60],
            ],
            'Narcissus pseudonarcissus' => [
                ['Riego', 'Mantener humedad moderada durante el crecimiento activo.', 4],
                ['Luz', 'Ubicar en sol directo o semisombra.', null],
                ['Temperatura', 'Prefiere temperaturas frescas entre 10 y 20 °C.', null],
                ['Fertilización', 'Aplicar fertilizante para bulbosas durante el crecimiento.', 30],
            ],
            'Ocimum basilicum' => [
                ['Riego', 'Mantener el sustrato húmedo sin acumular agua.', 2],
                ['Luz', 'Recibir al menos seis horas de luz solar.', null],
                ['Temperatura', 'Mantener entre 18 y 30 °C.', null],
                ['Fertilización', 'Aplicar fertilizante equilibrado en dosis moderadas.', 30],
            ],
            'Salvia rosmarinus' => [
                ['Riego', 'Dejar secar el sustrato entre riegos.', 7],
                ['Luz', 'Ubicar en un lugar con abundante sol directo.', null],
                ['Temperatura', 'Prefiere temperaturas entre 15 y 28 °C.', null],
                ['Fertilización', 'Fertilizar moderadamente si el suelo es pobre.', 60],
            ],
            'Aloe vera' => [
                ['Riego', 'Regar cuando el sustrato esté completamente seco.', 15],
                ['Luz', 'Proporcionar luz brillante y sol directo gradual.', null],
                ['Temperatura', 'Mantener entre 15 y 30 °C.', null],
                ['Fertilización', 'Aplicar fertilizante para suculentas en dosis bajas.', 60],
            ],
            'Lavandula angustifolia' => [
                ['Riego', 'Regar cuando el sustrato esté seco y asegurar buen drenaje.', 7],
                ['Luz', 'Recibir al menos seis horas de sol directo.', null],
                ['Temperatura', 'Prefiere temperaturas entre 12 y 28 °C.', null],
                ['Fertilización', 'Fertilizar solo si el sustrato presenta deficiencias.', null],
            ],
            'Melissa officinalis' => [
                ['Riego', 'Mantener el sustrato ligeramente húmedo.', 3],
                ['Luz', 'Ubicar en sol suave o semisombra.', null],
                ['Temperatura', 'Mantener entre 15 y 25 °C.', null],
                ['Fertilización', 'Aplicar abono orgánico moderadamente.', 30],
            ],
            'Valeriana officinalis' => [
                ['Riego', 'Mantener humedad constante sin encharcar.', 3],
                ['Luz', 'Ubicar en sol directo suave o semisombra.', null],
                ['Temperatura', 'Prefiere ambientes frescos y templados.', null],
                ['Fertilización', 'Aplicar compost durante el crecimiento.', 45],
            ],
            'Solanum betaceum' => [
                ['Riego', 'Mantener el suelo húmedo con buen drenaje.', 3],
                ['Luz', 'Proporcionar abundante luz solar.', null],
                ['Temperatura', 'Prefiere temperaturas entre 13 y 24 °C.', null],
                ['Fertilización', 'Aplicar abono equilibrado según la etapa de crecimiento.', 30],
            ],
            'Fragaria × ananassa' => [
                ['Riego', 'Mantener humedad uniforme evitando mojar las hojas.', 2],
                ['Luz', 'Recibir al menos seis horas de luz solar.', null],
                ['Temperatura', 'Mantener entre 15 y 25 °C.', null],
                ['Fertilización', 'Aplicar fertilizante adecuado durante la producción.', 30],
            ],
            'Solanum lycopersicum' => [
                ['Riego', 'Regar directamente el suelo y mantener humedad uniforme.', 2],
                ['Luz', 'Recibir entre seis y ocho horas de luz solar.', null],
                ['Temperatura', 'Mantener entre 18 y 28 °C.', null],
                ['Fertilización', 'Aplicar fertilizante según la etapa de desarrollo.', 15],
            ],
            'Lactuca sativa' => [
                ['Riego', 'Mantener el suelo húmedo sin encharcamientos.', 2],
                ['Luz', 'Proporcionar sol suave o semisombra en climas cálidos.', null],
                ['Temperatura', 'Prefiere temperaturas entre 10 y 22 °C.', null],
                ['Fertilización', 'Aplicar abono equilibrado durante el crecimiento.', 30],
            ],
        ];

        foreach ($cuidados as $nombreCientifico => $registros) {
            $plantId = DB::table('plants')
                ->where('nombre_cientifico', $nombreCientifico)
                ->value('id');

            if (!$plantId) {
                throw new \RuntimeException(
                    "No se encontró la planta: $nombreCientifico"
                );
            }

            foreach ($registros as [$tipo, $descripcion, $frecuencia]) {
                DB::table('plant_cares')->updateOrInsert(
                    [
                        'plant_id' => $plantId,
                        'tipo' => $tipo,
                    ],
                    [
                        'descripcion' => $descripcion,
                        'frecuencia_dias' => $frecuencia,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
