<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlagaSeeder extends Seeder
{
    public function run(): void
    {
        $plagas = [
            [
                'nombre_comun' => 'Cochinilla algodonosa',
                'nombre_cientifico' => 'Planococcus citri',
                'descripcion' => 'Insecto que se alimenta de la savia de las plantas y produce una secreción blanca de aspecto algodonoso.',
                'sintoma_1' => 'Acumulaciones blancas similares al algodón.',
                'sintoma_2' => 'Hojas amarillentas.',
                'sintoma_3' => 'Presencia de sustancias pegajosas.',
                'sintoma_4' => 'Debilitamiento de la planta.',
            ],
            [
                'nombre_comun' => 'Pulgón verde',
                'nombre_cientifico' => 'Myzus persicae',
                'descripcion' => 'Insecto pequeño que se alimenta de la savia, especialmente en brotes y hojas jóvenes.',
                'sintoma_1' => 'Hojas enrolladas o deformadas.',
                'sintoma_2' => 'Colonias de insectos pequeños.',
                'sintoma_3' => 'Secreciones pegajosas.',
                'sintoma_4' => 'Crecimiento reducido.',
            ],
            [
                'nombre_comun' => 'Mosca blanca',
                'nombre_cientifico' => 'Bemisia tabaci',
                'descripcion' => 'Insecto pequeño de alas blancas que suele encontrarse en el envés de las hojas.',
                'sintoma_1' => 'Insectos blancos debajo de las hojas.',
                'sintoma_2' => 'Amarillamiento de las hojas.',
                'sintoma_3' => 'Presencia de melaza.',
                'sintoma_4' => 'Debilitamiento general.',
            ],
            [
                'nombre_comun' => 'Araña roja',
                'nombre_cientifico' => 'Tetranychus urticae',
                'descripcion' => 'Ácaro que se alimenta de las células vegetales y prolifera en ambientes cálidos y secos.',
                'sintoma_1' => 'Pequeños puntos amarillos en las hojas.',
                'sintoma_2' => 'Telarañas finas.',
                'sintoma_3' => 'Hojas secas o decoloradas.',
                'sintoma_4' => 'Caída prematura de hojas.',
            ],
            [
                'nombre_comun' => 'Trips',
                'nombre_cientifico' => 'Frankliniella occidentalis',
                'descripcion' => 'Insecto alargado que daña las hojas, flores y brotes al alimentarse de sus tejidos.',
                'sintoma_1' => 'Manchas plateadas en las hojas.',
                'sintoma_2' => 'Pequeños puntos negros.',
                'sintoma_3' => 'Flores deformadas.',
                'sintoma_4' => 'Daños en los brotes jóvenes.',
            ],
            [
                'nombre_comun' => 'Minador de hojas',
                'nombre_cientifico' => 'Liriomyza trifolii',
                'descripcion' => 'Insecto cuyas larvas forman galerías dentro del tejido de las hojas.',
                'sintoma_1' => 'Galerías claras y serpenteantes.',
                'sintoma_2' => 'Manchas en las hojas.',
                'sintoma_3' => 'Reducción del área foliar saludable.',
                'sintoma_4' => 'Secado de hojas muy afectadas.',
            ],
            [
                'nombre_comun' => 'Babosa',
                'nombre_cientifico' => 'Deroceras reticulatum',
                'descripcion' => 'Molusco terrestre que se alimenta de hojas y brotes, principalmente en ambientes húmedos.',
                'sintoma_1' => 'Agujeros irregulares en las hojas.',
                'sintoma_2' => 'Rastros brillantes de mucosidad.',
                'sintoma_3' => 'Brotes jóvenes consumidos.',
                'sintoma_4' => 'Daños frecuentes durante la noche.',
            ],
            [
                'nombre_comun' => 'Mosquito del sustrato',
                'nombre_cientifico' => 'Bradysia impatiens',
                'descripcion' => 'Insecto asociado a sustratos húmedos cuyas larvas pueden afectar las raíces jóvenes.',
                'sintoma_1' => 'Mosquitos pequeños alrededor del sustrato.',
                'sintoma_2' => 'Presencia de larvas en el suelo.',
                'sintoma_3' => 'Crecimiento lento en plantas jóvenes.',
                'sintoma_4' => 'Debilitamiento de las raíces.',
            ],
        ];

        foreach ($plagas as $plaga) {
            DB::table('plagas')->updateOrInsert(
                ['nombre_cientifico' => $plaga['nombre_cientifico']],
                array_merge($plaga, [
                    'estado' => 'activo',
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
