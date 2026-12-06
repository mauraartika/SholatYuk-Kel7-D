<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MockupContactSeeder extends Seeder
{
    public function run(): void
    {
        $mockupUsers = [
            [
                'name' => 'Azka Hilmy',
                'email' => 'azka.hilmy@example.com',
                'no_hp' => '081234567801',
                'gender' => 'L',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Bryan Domani',
                'email' => 'bryan.domani@example.com',
                'no_hp' => '081234567802',
                'gender' => 'L',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Ghazi Al Farel',
                'email' => 'ghazi.farel@example.com',
                'no_hp' => '081234567803',
                'gender' => 'L',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Nadia Safira',
                'email' => 'nadia.safira@example.com',
                'no_hp' => '081234567804',
                'gender' => 'P',
                'password' => Hash::make('password123'),
            ],
            [
                'name' => 'Aisyah Putri',
                'email' => 'aisyah.putri@example.com',
                'no_hp' => '081234567805',
                'gender' => 'P',
                'password' => Hash::make('password123'),
            ],
        ];

        foreach ($mockupUsers as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                $data
            );
        }
    }
}
