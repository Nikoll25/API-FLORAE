<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlantSeeder extends Seeder
{
    public function run(): void
    {
        $plantas = [
            [
                'nombre_comun' => 'Cattleya',
                'nombre_cientifico' => 'Cattleya trianae',
                'descripcion' => 'Orquídea de flores grandes y vistosas, reconocida por sus tonalidades rosadas y violetas.',
                'origen' => 'Colombia',
                'tipo' => 'Decorativa',
                'clima' => 'Tropical',
                'size' => '30 a 60 cm',
            ],
            [
                'nombre_comun' => 'Clavel',
                'nombre_cientifico' => 'Dianthus caryophyllus',
                'descripcion' => 'Planta ornamental de flores aromáticas con pétalos de bordes irregulares.',
                'origen' => 'Región mediterránea',
                'tipo' => 'Decorativa',
                'clima' => 'Templado',
                'size' => '30 a 80 cm',
            ],
            [
                'nombre_comun' => 'Lengua de suegra',
                'nombre_cientifico' => 'Dracaena trifasciata',
                'descripcion' => 'Planta resistente de hojas alargadas, rígidas y verdes, ideal para interiores.',
                'origen' => 'África occidental',
                'tipo' => 'Decorativa',
                'clima' => 'Tropical',
                'size' => '30 a 120 cm',
            ],
            [
                'nombre_comun' => 'Narciso',
                'nombre_cientifico' => 'Narcissus pseudonarcissus',
                'descripcion' => 'Planta bulbosa de flores amarillas con una corona central en forma de trompeta.',
                'origen' => 'Europa occidental',
                'tipo' => 'Decorativa',
                'clima' => 'Templado',
                'size' => '20 a 50 cm',
            ],
            [
                'nombre_comun' => 'Albahaca',
                'nombre_cientifico' => 'Ocimum basilicum',
                'descripcion' => 'Hierba aromática de hojas verdes utilizada principalmente en la cocina.',
                'origen' => 'Asia tropical',
                'tipo' => 'Culinaria',
                'clima' => 'Cálido',
                'size' => '30 a 60 cm',
            ],
            [
                'nombre_comun' => 'Romero',
                'nombre_cientifico' => 'Salvia rosmarinus',
                'descripcion' => 'Arbusto aromático de hojas estrechas utilizado como condimento.',
                'origen' => 'Región mediterránea',
                'tipo' => 'Culinaria',
                'clima' => 'Templado',
                'size' => '50 a 150 cm',
            ],
            [
                'nombre_comun' => 'Sábila',
                'nombre_cientifico' => 'Aloe vera',
                'descripcion' => 'Planta suculenta de hojas carnosas que almacenan agua y contienen un gel transparente.',
                'origen' => 'Península arábiga',
                'tipo' => 'Medicinal',
                'clima' => 'Cálido',
                'size' => '30 a 90 cm',
            ],
            [
                'nombre_comun' => 'Lavanda',
                'nombre_cientifico' => 'Lavandula angustifolia',
                'descripcion' => 'Planta aromática de flores violetas y fragancia característica.',
                'origen' => 'Región mediterránea',
                'tipo' => 'Medicinal',
                'clima' => 'Templado',
                'size' => '30 a 80 cm',
            ],
            [
                'nombre_comun' => 'Toronjil',
                'nombre_cientifico' => 'Melissa officinalis',
                'descripcion' => 'Hierba aromática de hojas verdes con un aroma similar al limón.',
                'origen' => 'Región mediterránea',
                'tipo' => 'Medicinal',
                'clima' => 'Templado',
                'size' => '30 a 80 cm',
            ],
            [
                'nombre_comun' => 'Valeriana',
                'nombre_cientifico' => 'Valeriana officinalis',
                'descripcion' => 'Planta herbácea perenne de flores pequeñas blancas o rosadas.',
                'origen' => 'Europa y Asia',
                'tipo' => 'Medicinal',
                'clima' => 'Templado',
                'size' => '60 a 150 cm',
            ],
            [
                'nombre_comun' => 'Tomate de árbol',
                'nombre_cientifico' => 'Solanum betaceum',
                'descripcion' => 'Arbusto frutal que produce frutos ovalados de color rojo, naranja o amarillo.',
                'origen' => 'Región andina',
                'tipo' => 'Frutal',
                'clima' => 'Templado',
                'size' => '2 a 5 m',
            ],
            [
                'nombre_comun' => 'Fresa',
                'nombre_cientifico' => 'Fragaria × ananassa',
                'descripcion' => 'Planta herbácea de crecimiento bajo que produce frutos rojos y aromáticos.',
                'origen' => 'Híbrido desarrollado en Europa',
                'tipo' => 'Frutal',
                'clima' => 'Templado',
                'size' => '15 a 30 cm',
            ],
            [
                'nombre_comun' => 'Tomate',
                'nombre_cientifico' => 'Solanum lycopersicum',
                'descripcion' => 'Planta cultivada por sus frutos comestibles, utilizados en numerosas preparaciones.',
                'origen' => 'América',
                'tipo' => 'Hortaliza',
                'clima' => 'Cálido',
                'size' => '60 a 200 cm',
            ],
            [
                'nombre_comun' => 'Lechuga',
                'nombre_cientifico' => 'Lactuca sativa',
                'descripcion' => 'Hortaliza de hojas verdes cultivada principalmente para el consumo fresco.',
                'origen' => 'Región mediterránea y Asia occidental',
                'tipo' => 'Hortaliza',
                'clima' => 'Templado',
                'size' => '15 a 40 cm',
            ],
        ];

        foreach ($plantas as $planta) {
            DB::table('plants')->updateOrInsert(
                ['nombre_cientifico' => $planta['nombre_cientifico']],
                array_merge($planta, [
                    'estado' => 'activa',
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
