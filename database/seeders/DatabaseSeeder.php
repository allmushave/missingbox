<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with the two mockup users.
     */
    public function run(): void
    {
        $mockUsers = [
            ['name' => 'User 1', 'email' => 'user1@hotmail.com'],
            ['name' => 'User 2', 'email' => 'user2@hotmail.com'],
        ];

        foreach ($mockUsers as $data) {
            $user = User::query()->where('email', $data['email'])->first();
            if (! $user) {
                User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => '1234567',
                    'email_verified_at' => now(),
                ]);
            }
        }
    }
}
