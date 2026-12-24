<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Admin
        User::create([
            'name' => 'Admin Parkir',
            'email' => 'admin@parkir.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'status' => true,
        ]);

        // Petugas 1
        User::create([
            'name' => 'Petugas 1',
            'email' => 'petugas1@parkir.com',
            'password' => Hash::make('password'),
            'role' => 'petugas',
            'status' => true,
        ]);

        // Petugas 2
        User::create([
            'name' => 'Petugas 2',
            'email' => 'petugas2@parkir.com',
            'password' => Hash::make('password'),
            'role' => 'petugas',
            'status' => true,
        ]);
    }
}
