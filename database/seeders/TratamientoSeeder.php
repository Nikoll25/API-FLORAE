<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TratamientoSeeder extends Seeder
{
    public function run(): void
    {
        $tratamientos = [
            [
                'plaga' => 'Planococcus citri',
                'nombre' => 'Control de cochinilla algodonosa',
                'descripcion' => 'Control mediante limpieza manual y aplicación de productos compatibles.',
                'duracion_dias' => 14,
                'pasos' => [
                    'Separar la planta afectada de las demás.',
                    'Inspeccionar hojas, tallos y uniones.',
                    'Retirar cuidadosamente las cochinillas visibles.',
                    'Aplicar un producto compatible según su etiqueta.',
                    'Revisar periódicamente la presencia de nuevos insectos.',
                ],
                'medicamentos' => ['Jabón potásico', 'Aceite hortícola'],
            ],
            [
                'plaga' => 'Myzus persicae',
                'nombre' => 'Control de pulgones',
                'descripcion' => 'Reducción de las colonias de pulgones mediante limpieza y control de contacto.',
                'duracion_dias' => 10,
                'pasos' => [
                    'Inspeccionar los brotes y hojas jóvenes.',
                    'Retirar los insectos con agua si la planta lo tolera.',
                    'Aplicar jabón potásico según la etiqueta.',
                    'Revisar los nuevos brotes.',
                ],
                'medicamentos' => ['Jabón potásico'],
            ],
            [
                'plaga' => 'Bemisia tabaci',
                'nombre' => 'Control de mosca blanca',
                'descripcion' => 'Manejo de insectos adultos y revisión de las hojas afectadas.',
                'duracion_dias' => 14,
                'pasos' => [
                    'Aislar la planta afectada.',
                    'Revisar el envés de las hojas.',
                    'Colocar trampas adhesivas amarillas para monitoreo.',
                    'Aplicar un producto autorizado según su etiqueta.',
                    'Comprobar la presencia de nuevos insectos.',
                ],
                'medicamentos' => ['Jabón potásico', 'Aceite de neem'],
            ],
            [
                'plaga' => 'Tetranychus urticae',
                'nombre' => 'Control de araña roja',
                'descripcion' => 'Manejo de ácaros mediante limpieza y reducción del estrés de la planta.',
                'duracion_dias' => 14,
                'pasos' => [
                    'Separar la planta afectada.',
                    'Inspeccionar el envés de las hojas.',
                    'Limpiar las hojas si la especie lo permite.',
                    'Aplicar un producto autorizado para ácaros.',
                    'Revisar la aparición de nuevas manchas.',
                ],
                'medicamentos' => ['Aceite hortícola'],
            ],
            [
                'plaga' => 'Frankliniella occidentalis',
                'nombre' => 'Control de trips',
                'descripcion' => 'Manejo mediante monitoreo y eliminación de tejidos muy afectados.',
                'duracion_dias' => 21,
                'pasos' => [
                    'Inspeccionar flores y brotes.',
                    'Separar la planta afectada.',
                    'Retirar las partes muy dañadas si es necesario.',
                    'Colocar trampas adhesivas para monitoreo.',
                    'Revisar periódicamente los nuevos brotes.',
                ],
                'medicamentos' => [],
            ],
            [
                'plaga' => 'Liriomyza trifolii',
                'nombre' => 'Control manual del minador',
                'descripcion' => 'Manejo de hojas afectadas y monitoreo de nuevas galerías.',
                'duracion_dias' => 14,
                'pasos' => [
                    'Identificar las hojas con galerías.',
                    'Retirar las hojas muy afectadas sin debilitar la planta.',
                    'Desechar los restos vegetales de forma adecuada.',
                    'Revisar la aparición de nuevas galerías.',
                ],
                'medicamentos' => [],
            ],
            [
                'plaga' => 'Deroceras reticulatum',
                'nombre' => 'Control de babosas',
                'descripcion' => 'Reducción de refugios y control de babosas presentes en el jardín.',
                'duracion_dias' => 7,
                'pasos' => [
                    'Inspeccionar la planta y sus alrededores.',
                    'Retirar manualmente las babosas visibles.',
                    'Eliminar refugios húmedos innecesarios.',
                    'Aplicar un cebo autorizado si es necesario.',
                    'Revisar la presencia de nuevos daños.',
                ],
                'medicamentos' => ['Fosfato férrico'],
            ],
            [
                'plaga' => 'Bradysia impatiens',
                'nombre' => 'Control de mosquitos del sustrato',
                'descripcion' => 'Manejo de la humedad y control biológico de las larvas.',
                'duracion_dias' => 21,
                'pasos' => [
                    'Revisar la humedad y el drenaje del sustrato.',
                    'Ajustar el riego según las necesidades de la planta.',
                    'Colocar trampas adhesivas para monitoreo.',
                    'Aplicar control biológico según la etiqueta.',
                    'Comprobar la reducción de insectos adultos.',
                ],
                'medicamentos' => ['Bacillus thuringiensis israelensis'],
            ],
        ];

        foreach ($tratamientos as $tratamiento) {
            $plagaId = DB::table('plagas')
                ->where('nombre_cientifico', $tratamiento['plaga'])
                ->value('id');

            if (!$plagaId) {
                throw new \RuntimeException(
                    "No se encontró la plaga: {$tratamiento['plaga']}"
                );
            }

            DB::table('tratamientos')->updateOrInsert(
                [
                    'nombre' => $tratamiento['nombre'],
                    'plaga_id' => $plagaId,
                ],
                [
                    'descripcion' => $tratamiento['descripcion'],
                    'duracion_dias' => $tratamiento['duracion_dias'],
                    'estado' => 'activo',
                    'paso_1' => $tratamiento['pasos'][0],
                    'paso_2' => $tratamiento['pasos'][1] ?? null,
                    'paso_3' => $tratamiento['pasos'][2] ?? null,
                    'paso_4' => $tratamiento['pasos'][3] ?? null,
                    'paso_5' => $tratamiento['pasos'][4] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            $tratamientoId = DB::table('tratamientos')
                ->where('nombre', $tratamiento['nombre'])
                ->where('plaga_id', $plagaId)
                ->value('id');

            // Asociar los medicamentos del tratamiento
            foreach ($tratamiento['medicamentos'] as $nombre) {
                $medicamentoId = DB::table('medicamentos')
                    ->where('nombre', $nombre)
                    ->value('id');

                if (!$medicamentoId) {
                    throw new \RuntimeException(
                        "No se encontró el medicamento: $nombre"
                    );
                }

                DB::table('medicamento_tratamientos')->updateOrInsert(
                    [
                        'tratamiento_id' => $tratamientoId,
                        'medicamento_id' => $medicamentoId,
                    ],
                    [
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }
    }
}
