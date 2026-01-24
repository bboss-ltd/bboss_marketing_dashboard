<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::create([
            'name' => 'Test User',
            'email' => config('auth.admin_user.email', 'test@example.com'),
            'email_verified_at' => now(),
            'password' => Hash::make(config('auth.admin_user.password', 'password')),
        ]);
    }
}
