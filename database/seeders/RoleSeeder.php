<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
 public function run(): void
    {
        Role::firstOrCreate(
            ['nombre' => 'usuario'],
            ['descripcion' => 'Usuario registrado de Florae']
        );

        Role::firstOrCreate(
            ['nombre' => 'administrador'],
            ['descripcion' => 'Administrador de Florae']
        );
    }
}
