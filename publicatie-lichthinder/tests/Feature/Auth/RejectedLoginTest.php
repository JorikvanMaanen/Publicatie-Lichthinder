<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RejectedLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_has_the_dutch_welcome_text(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welkom bij de Lichtdatabank')
            ->assertSee('Log in om de beschikbare documenten te bekijken.')
            ->assertSee('Nog geen account?')
            ->assertDontSee('Welcome to the Lichtdatabank');
    }

    public function test_rejected_user_is_told_their_account_was_rejected_when_logging_in(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_REJECTED])->save();
        $message = __('Je account is afgekeurd. Neem contact op met een beheerder als je vragen hebt.');

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('login_rejection', $message);

        $loginPage = $this->get(route('login'));
        $loginPage
            ->assertOk()
            ->assertSee($message);

        $count = substr_count($loginPage->getContent(), $message);
        $this->assertSame(1, $count, "The rejected-login message should only be rendered once; it was rendered {$count} times.");

        $this->assertGuest();
    }

    public function test_rejected_authenticated_user_is_told_their_account_was_rejected(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_REJECTED])->save();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route('auth.account-created'))
            ->assertSessionHas('account_status', User::APPROVAL_REJECTED);

        $this->get(route('auth.account-created'))
            ->assertOk()
            ->assertSee(__('Je account is afgekeurd en je hebt geen toegang tot de applicatie.'));
    }

    public function test_approved_status_allows_login(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['approval_status' => User::APPROVAL_APPROVED])->save();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }
}
