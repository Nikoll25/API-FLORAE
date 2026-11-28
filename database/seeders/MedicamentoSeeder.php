<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MedicamentoSeeder extends Seeder
{
    public function run(): void
    {
        $medicamentos = [
            [
                'nombre' => 'Jabón potásico',
                'descripcion' => 'Producto de contacto utilizado para controlar determinadas plagas de cuerpo blando.',
                'instrucciones' => 'Aplicar sobre las zonas afectadas según la etiqueta. Probar primero en una pequeña zona de la planta.',
                'dosis' => 'Según las instrucciones del fabricante.',
                'frecuencia' => 'Según la etiqueta del producto.',
            ],
            [
                'nombre' => 'Aceite de neem',
                'descripcion' => 'Producto de origen vegetal utilizado para el manejo de determinadas plagas.',
                'instrucciones' => 'Preparar y aplicar según la etiqueta. Evitar aplicaciones bajo sol intenso y sobre flores visitadas por polinizadores.',
                'dosis' => 'Según la concentración del producto.',
                'frecuencia' => 'Según la etiqueta del producto.',
            ],
            [
                'nombre' => 'Aceite hortícola',
                'descripcion' => 'Producto de contacto utilizado para controlar ciertos insectos y ácaros.',
                'instrucciones' => 'Aplicar únicamente sobre especies compatibles y evitar plantas sometidas a estrés hídrico.',
                'dosis' => 'Según las instrucciones del fabricante.',
                'frecuencia' => 'Según la etiqueta del producto.',
            ],
            [
                'nombre' => 'Bacillus thuringiensis israelensis',
                'descripcion' => 'Producto de control biológico dirigido a determinadas larvas de insectos.',
                'instrucciones' => 'Utilizar una formulación autorizada para el control de larvas de mosquitos del sustrato.',
                'dosis' => 'Según la formulación del producto.',
                'frecuencia' => 'Según la etiqueta del producto.',
            ],
            [
                'nombre' => 'Fosfato férrico',
                'descripcion' => 'Ingrediente activo utilizado en cebos para el control de babosas y caracoles.',
                'instrucciones' => 'Distribuir el producto según la etiqueta y mantener fuera del alcance de niños y mascotas.',
                'dosis' => 'Según las instrucciones del fabricante.',
                'frecuencia' => 'Según la etiqueta del producto.',
            ],
        ];

        foreach ($medicamentos as $medicamento) {
            DB::table('medicamentos')->updateOrInsert(
                ['nombre' => $medicamento['nombre']],
                array_merge($medicamento, [
                    'imagen' => null,
                    'estado' => 'activo',
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
