<?php

namespace Tests\Feature\Settings;

use App\Livewire\Settings\Profile;
use App\Mail\RegistrationVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $this->actingAs($user = User::factory()->create(['approval_status' => User::APPROVAL_APPROVED]));

        $this->get('/settings/profile')
            ->assertOk()
            ->assertDontSee('Account verwijderen');
    }

    public function test_profile_information_can_be_updated(): void
    {
        Mail::fake();

        $user = User::factory()->create(['approval_status' => User::APPROVAL_APPROVED]);

        $this->actingAs($user);

        $response = Livewire::test(Profile::class)
            ->set('name', 'Test User')
            ->set('email', 'Test@Example.com')
            ->call('updateProfileInformation');

        $response->assertHasNoErrors();

        $user->refresh();

        $this->assertEquals('Test User', $user->name);
        $this->assertNotEquals('test@example.com', $user->email);

        $code = null;
        Mail::assertQueued(RegistrationVerificationCode::class, function (RegistrationVerificationCode $mail) use (&$code): bool {
            $code = $mail->code;

            return $mail->hasTo('test@example.com');
        });

        $response->set('code', '000000')->call('confirmEmailChange')->assertHasErrors('code');
        $this->assertNotEquals('test@example.com', $user->refresh()->email);

        $response->set('code', $code)->call('confirmEmailChange')->assertHasNoErrors();
        $this->assertEquals('test@example.com', $user->refresh()->email);
    }
}
