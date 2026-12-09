<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin Madrasah',
                'email' => 'admin@madrasah.diniyah',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
            ]
        );
    }
}
