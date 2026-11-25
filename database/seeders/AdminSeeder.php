<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
          $role = Role::where('nombre', 'administrador')
            ->firstOrFail();

        $email = env('FLORAE_ADMIN_EMAIL');
        $password = env('FLORAE_ADMIN_PASSWORD');

        if (!$email || !$password) {
            throw new \RuntimeException(
                'Configura FLORAE_ADMIN_EMAIL y FLORAE_ADMIN_PASSWORD en el archivo .env'
            );
        }

        User::firstOrCreate(
            ['email' => $email],
            [
                'nombre' => 'Administrador Florae',
                'password' => Hash::make($password),
                'role_id' => $role->id,
                'estado' => 'activa',
            ]
        );

    }
}
