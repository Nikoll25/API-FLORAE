<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AdminSeeder::class,
            PlantSeeder::class,
            PlantCareSeeder::class,
            PlagaSeeder::class,
            MedicamentoSeeder::class,
            TratamientoSeeder::class,
            PlanSeeder::class,
        ]);
    }
}
