<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class InitialUsersSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'pmo@pmbok.local'],
            [
                'name' => 'Líder de la PMO',
                'password' => 'PmoAdmin123!',
                'role' => UserRole::Superadmin->value,
                'is_active' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'gerente@pmbok.local'],
            [
                'name' => 'Gerente de Proyecto',
                'password' => 'Gerente123!',
                'role' => UserRole::Administrador->value,
                'is_active' => true,
            ],
        );
    }
}
