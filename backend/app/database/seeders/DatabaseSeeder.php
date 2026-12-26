<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@chenla.edu.kh'],
            [
                'user_name'     => 'CLU Admin',
                'password_hash' => Hash::make('admin123'),
                'user_role'     => 'admin',
                'max_credit'    => 18,
            ]
        );
    }
}