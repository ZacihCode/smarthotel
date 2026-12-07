<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Admin
        User::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('123456'),
                'role' => 'ADMIN',
            ]
        );

        // Tamu
        User::firstOrCreate(
            ['email' => 'dhias@gmail.com'],
            [
                'name' => 'Dhias',
                'password' => Hash::make('123456'),
                'role' => 'TAMU',
            ]
        );
    }
}
