<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@servio.rs'],
            [
                'name' => 'Servio Admin',
                'phone' => '+38160111222',
                'password' => 'password',
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'operativa@servio.rs'],
            [
                'name' => 'Servio Operativa',
                'phone' => '+38160123456',
                'password' => 'password',
                'role' => UserRole::ServiceAdmin,
                'email_verified_at' => now(),
            ],
        );
    }
}
