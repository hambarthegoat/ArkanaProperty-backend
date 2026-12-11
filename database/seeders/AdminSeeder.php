<?php

namespace Database\Seeders;

use App\Models\Akun;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Akun::firstOrCreate(
            ['username' => 'admin'],
            [
                'password' => 'password',
                'role' => 'admin',
                'nama' => 'Administrator',
            ]
        );

        // Read-only monitoring account for company leadership.
        Akun::firstOrCreate(
            ['username' => 'manajemen'],
            [
                'password' => 'password',
                'role' => 'management',
                'nama' => 'Pimpinan Arkana',
            ]
        );
    }
}
