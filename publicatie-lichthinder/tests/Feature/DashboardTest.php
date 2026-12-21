<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page(): void
    {
        $response = $this->get(route('home'));
        $response->assertRedirect(route('login'));
    }

    public function test_unverified_users_can_visit_the_home(): void
    {
        $user = User::factory()->unverified()->create(['approval_status' => User::APPROVAL_APPROVED]);
        $this->actingAs($user);

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee('Welkom bij de Lichtdatabank');
        $response->assertSee('Bekijk hieronder de beschikbare publicaties en documenten over lichthinder.');
    }
}
