<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_users_and_app_usage_statistics(): void
    {
        $this->seed();

        $users = User::query()->get();

        $this->assertCount(6, $users);

        foreach ($users as $user) {
            $this->assertTrue(Hash::check('12345678', $user->password));
            $this->assertSame(User::APPROVAL_APPROVED, $user->approval_status);
        }

        $this->assertSame(
            User::ROLE_ADMIN,
            $users->firstWhere('email', 'beheerder@example.test')->role,
        );
        $this->assertSame(365, DB::table('daily_usage_statistics')->count());
        $this->assertDatabaseHas('daily_usage_statistics', [
            'date' => now()->toDateString(),
        ]);
    }
}
