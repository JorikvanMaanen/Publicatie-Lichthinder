<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsageAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_anonymous_usage_totals_and_select_a_period(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'role' => User::ROLE_ADMIN,
            'approval_status' => User::APPROVAL_APPROVED,
        ])->save();
        DB::table('daily_usage_statistics')->insert([
            [
                'date' => now()->subDays(7)->toDateString(),
                'usage_count' => 30,
                'login_count' => 30,
            ],
            [
                'date' => now()->subDays(6)->toDateString(),
                'usage_count' => 2,
                'login_count' => 2,
            ],
            [
                'date' => now()->toDateString(),
                'usage_count' => 5,
                'login_count' => 5,
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.usage', ['period' => 'week']))
            ->assertOk()
            ->assertSee(__('App-gebruik'))
            ->assertSee(__('Afgelopen 7 dagen'))
            ->assertDontSee(__('Deze week'))
            ->assertDontSee(__('Dit jaar'))
            ->assertDontSee(__('Afgelopen 2 jaar'))
            ->assertSee(__('Grafiek met :count geslaagde logins', [
                'count' => 7,
            ]))
            ->assertSee('font-size="16"', false)
            ->assertSee('width="56"', false)
            ->assertSee('group-hover:opacity-100', false)
            ->assertDontSee('tabindex="0"', false)
            ->assertSee('fill="#fff"', false)
            ->assertSee('stroke-linejoin="round"', false)
            ->assertDontSee(__('Aanmeldingen'))
            ->assertDontSee(__('Alleen totalen per dag worden bewaard.'))
            ->assertDontSee(__('Een bezoek telt per succesvolle paginaweergave'));
    }

    public function test_admin_can_select_a_custom_number_of_years(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'role' => User::ROLE_ADMIN,
            'approval_status' => User::APPROVAL_APPROVED,
        ])->save();
        DB::table('daily_usage_statistics')->insert([
            [
                'date' => now()->subYears(5)->toDateString(),
                'usage_count' => 3,
                'login_count' => 2,
            ],
            [
                'date' => now()->subYears(6)->toDateString(),
                'usage_count' => 30,
                'login_count' => 30,
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.usage', ['years' => 5]))
            ->assertOk()
            ->assertSee(__('Afgelopen :count jaar', ['count' => 5]))
            ->assertSee(__('Grafiek met :count geslaagde logins', [
                'count' => 2,
            ]));
    }

    public function test_month_period_covers_the_past_thirty_days(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'role' => User::ROLE_ADMIN,
            'approval_status' => User::APPROVAL_APPROVED,
        ])->save();
        DB::table('daily_usage_statistics')->insert([
            [
                'date' => now()->subDays(30)->toDateString(),
                'usage_count' => 30,
                'login_count' => 30,
            ],
            [
                'date' => now()->subDays(29)->toDateString(),
                'usage_count' => 3,
                'login_count' => 3,
            ],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.usage', ['period' => 'month']))
            ->assertOk()
            ->assertSee(__('Afgelopen 30 dagen'))
            ->assertDontSee(__('Deze maand'))
            ->assertSee(__('Grafiek met :count geslaagde logins', [
                'count' => 3,
            ]));
    }

    public function test_only_admins_can_open_usage_analytics(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();

        $this->get(route('admin.usage'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('admin.usage'))->assertForbidden();
    }

    public function test_app_sessions_increment_only_daily_aggregates(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();

        $this->actingAs($user);

        $this->get(route('home'))->assertOk();
        $this->get(route('home'))->assertOk();

        $statistics = DB::table('daily_usage_statistics')->sole();

        $this->assertSame(now()->toDateString(), $statistics->date);
        $this->assertSame(1, $statistics->usage_count);
        $this->assertSame(0, $statistics->login_count);
        $this->assertEqualsCanonicalizing(
            ['date', 'usage_count', 'login_count'],
            Schema::getColumnListing('daily_usage_statistics'),
        );
    }

    public function test_successful_login_increments_daily_login_count(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('daily_usage_statistics', [
            'date' => now()->toDateString(),
            'usage_count' => 0,
            'login_count' => 1,
        ]);
    }

    public function test_invalid_periods_are_rejected(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'role' => User::ROLE_ADMIN,
            'approval_status' => User::APPROVAL_APPROVED,
        ])->save();

        $this->actingAs($admin)
            ->get(route('admin.usage', ['period' => 'custom']))
            ->assertSessionHasErrors('period');
    }

    public function test_custom_year_ranges_must_be_between_one_and_one_hundred(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill([
            'role' => User::ROLE_ADMIN,
            'approval_status' => User::APPROVAL_APPROVED,
        ])->save();

        $this->actingAs($admin)
            ->get(route('admin.usage', ['years' => 0]))
            ->assertSessionHasErrors('years');

        $this->get(route('admin.usage', ['years' => 101]))
            ->assertSessionHasErrors('years');
    }
}
