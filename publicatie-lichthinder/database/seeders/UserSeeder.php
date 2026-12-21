<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed test users for local development.
     */
    public function run(): void
    {
        $users = [
            ['name' => 'Beheerder', 'email' => 'beheerder@example.test', 'role' => User::ROLE_ADMIN],
            ['name' => 'Sophie de Vries', 'email' => 'sophie@example.test', 'role' => User::ROLE_USER],
            ['name' => 'Daan Jansen', 'email' => 'daan@example.test', 'role' => User::ROLE_USER],
            ['name' => 'Emma Bakker', 'email' => 'emma@example.test', 'role' => User::ROLE_USER],
            ['name' => 'Lucas Visser', 'email' => 'lucas@example.test', 'role' => User::ROLE_USER],
            ['name' => 'Noor Smit', 'email' => 'noor@example.test', 'role' => User::ROLE_USER],
        ];

        foreach ($users as $userData) {
            $user = User::query()->updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => '12345678',
                ],
            );

            $user->forceFill([
                'role' => $userData['role'],
                'approval_status' => User::APPROVAL_APPROVED,
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
