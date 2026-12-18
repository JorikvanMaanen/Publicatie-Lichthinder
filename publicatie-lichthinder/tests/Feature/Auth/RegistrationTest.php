<?php

namespace Tests\Feature\Auth;

use App\Mail\AccountCreated;
use App\Mail\AccountPendingApproval;
use App\Mail\RegistrationVerificationCode;
use App\Models\User;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_outgoing_mails_share_a_one_per_second_queue_limit(): void
    {
        $mail = new RegistrationVerificationCode('Sam', '123456');
        $middleware = $mail->middleware();
        $limit = app(CacheRateLimiter::class)->limiter('outbound-mail')(new \stdClass);

        $this->assertSame(1000, $mail->tries);
        $this->assertInstanceOf(RateLimited::class, $middleware[0]);
        $this->assertSame(1, $limit->maxAttempts);
        $this->assertSame(1, $limit->decaySeconds);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSeeText('Volgende stap')
            ->assertSee(asset('images/Lichtdatabank_Logo_Poweredby.png'))
            ->assertSee('class="size-56 object-contain"', false)
            ->assertSee('name="company"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('required', false);
    }

    public function test_user_is_created_only_after_email_code_is_verified(): void
    {
        Mail::fake();
        $admins = User::factory()->count(2)->create();
        $admins->each(fn (User $admin) => $admin->forceFill([
            'role' => User::ROLE_ADMIN,
            'approval_status' => User::APPROVAL_APPROVED,
        ])->save());

        $response = $this->post(route('register.store'), [
            'first_name' => 'John',
            'tussenvoegsel' => 'van',
            'last_name' => 'Doe',
            'company' => 'Licht BV',
            'phone' => '+31 6 1234 5678',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('register.verify', absolute: false));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        $this->assertDatabaseHas('registration_verifications', ['email' => 'test@example.com']);

        $code = null;
        Mail::assertQueued(RegistrationVerificationCode::class, function (RegistrationVerificationCode $mail) use (&$code): bool {
            $code = $mail->code;

            return $mail->firstName === 'John'
                && $mail->hasTo('test@example.com')
                && preg_match('/^\d{6}$/', $mail->code) === 1
                && str_contains($mail->render(), $mail->code);
        });

        $this->get(route('register.verify'))->assertOk();

        $wrongCode = $code === '999999' ? '000000' : '999999';
        $this->post(route('register.verify.submit'), ['code' => $wrongCode])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
        $this->assertDatabaseHas('registration_verifications', [
            'email' => 'test@example.com',
            'attempts' => 1,
        ]);

        $this->post(route('register.verify.submit'), ['code' => $code])
            ->assertRedirect(route('auth.account-created', absolute: false));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('John', $user->first_name);
        $this->assertSame('van', $user->tussenvoegsel);
        $this->assertSame('Doe', $user->last_name);
        $this->assertSame('Licht BV', $user->company);
        $this->assertSame('+31 6 1234 5678', $user->phone);
        $this->assertSame('John van Doe', $user->name);
        $this->assertSame(User::APPROVAL_PENDING, $user->approval_status);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseMissing('registration_verifications', ['email' => 'test@example.com']);

        Mail::assertQueued(AccountCreated::class, function (AccountCreated $mail) use ($user): bool {
            return $mail->user->is($user)
                && $mail->hasTo($user->email)
                && str_contains($mail->render(), 'Je e-mailadres is bevestigd');
        });

        $notifiedAdmins = [];
        Mail::assertQueued(AccountPendingApproval::class, function (AccountPendingApproval $mail) use (&$notifiedAdmins, $admins, $user): bool {
            foreach ($admins as $admin) {
                if ($mail->hasTo($admin->email)) {
                    $notifiedAdmins[] = $admin->email;
                }
            }

            $content = $mail->render();

            return $mail->user->is($user)
                && count($notifiedAdmins) > 0
                && str_contains($content, $user->name)
                && str_contains($content, $user->email)
                && str_contains($content, 'href="')
                && str_contains($content, 'Goedkeuren')
                && str_contains($content, 'Afkeuren');
        });

        $this->assertEqualsCanonicalizing($admins->pluck('email')->all(), $notifiedAdmins);
    }

    public function test_registration_does_not_require_a_prefix(): void
    {
        Mail::fake();

        $this->post(route('register.store'), [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'company' => 'Voorbeeld BV',
            'email' => 'jane@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('register.verify', absolute: false));

        $this->assertDatabaseMissing('users', ['email' => 'jane@example.com']);
        $this->assertDatabaseHas('registration_verifications', ['email' => 'jane@example.com']);
    }

    public function test_resubmitting_registration_updates_profile_data_before_verification(): void
    {
        Mail::fake();

        $this->post(route('register.store'), [
            'first_name' => 'Alex',
            'tussenvoegsel' => 'de',
            'last_name' => 'Oud',
            'company' => 'Oud BV',
            'email' => 'alex@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('register.verify', absolute: false));

        $code = null;
        Mail::assertQueued(RegistrationVerificationCode::class, function (RegistrationVerificationCode $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $this->post(route('register.store'), [
            'first_name' => 'Alexandra',
            'tussenvoegsel' => 'van',
            'last_name' => 'Nieuw',
            'company' => 'Nieuw BV',
            'email' => 'alex@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('register.verify', absolute: false));

        Mail::assertQueued(RegistrationVerificationCode::class, 1);

        $this->post(route('register.verify.submit'), ['code' => $code])
            ->assertRedirect(route('auth.account-created', absolute: false));

        $user = User::where('email', 'alex@example.com')->firstOrFail();
        $this->assertSame('Alexandra', $user->first_name);
        $this->assertSame('van', $user->tussenvoegsel);
        $this->assertSame('Nieuw', $user->last_name);
        $this->assertSame('Nieuw BV', $user->company);
        $this->assertSame('Alexandra van Nieuw', $user->name);
    }

    public function test_someone_else_cannot_replace_the_details_behind_a_pending_code(): void
    {
        Mail::fake();
        $details = ['first_name' => 'Anna', 'last_name' => 'Jansen', 'company' => 'Licht BV', 'email' => 'anna@example.com'];

        $this->post(route('register.store'), $details + ['password' => 'password', 'password_confirmation' => 'password']);
        $code = null;
        Mail::assertQueued(RegistrationVerificationCode::class, function (RegistrationVerificationCode $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });
        $annaSession = session()->all();

        // Another browser enters Anna's e-mail address with its own password.
        $this->flushSession();
        $this->post(route('register.store'), $details + ['password' => 'stolen-password', 'password_confirmation' => 'stolen-password']);

        $this->withSession($annaSession)
            ->post(route('register.verify.submit'), ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => 'anna@example.com']);
    }

    public function test_registration_email_uniqueness_is_case_insensitive(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'alex@example.com']);

        $this->post(route('register.store'), [
            'first_name' => 'Alex',
            'last_name' => 'Example',
            'company' => 'Voorbeeld BV',
            'email' => 'Alex@Example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('registration_verifications', ['email' => 'alex@example.com']);
        Mail::assertNothingQueued();
    }

    public function test_expired_code_cannot_create_an_account(): void
    {
        Mail::fake();

        $this->post(route('register.store'), [
            'first_name' => 'Sam',
            'last_name' => 'Example',
            'company' => 'Voorbeeld BV',
            'email' => 'sam@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('register.verify', absolute: false));

        $code = null;
        Mail::assertQueued(RegistrationVerificationCode::class, function (RegistrationVerificationCode $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $this->travel(11)->minutes();

        $this->post(route('register.verify.submit'), ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseMissing('users', ['email' => 'sam@example.com']);
        $this->assertDatabaseMissing('registration_verifications', ['email' => 'sam@example.com']);
    }

    public function test_resending_code_invalidates_the_previous_code(): void
    {
        Mail::fake();

        $registration = [
            'first_name' => 'Alex',
            'last_name' => 'Example',
            'company' => 'Voorbeeld BV',
            'email' => 'alex@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ];

        $this->post(route('register.store'), $registration)
            ->assertRedirect(route('register.verify', absolute: false));

        $this->get(route('register.verify'))
            ->assertOk()
            ->assertSee('data-resend-cooldown=', false)
            ->assertDontSee('placeholder="123456"', false);

        $this->post(route('register.store'), $registration)
            ->assertRedirect(route('register.verify', absolute: false));

        $this->post(route('register.verify.resend'))
            ->assertSessionHasNoErrors();

        $codes = [];
        Mail::assertQueued(RegistrationVerificationCode::class, function (RegistrationVerificationCode $mail) use (&$codes): bool {
            $codes[] = $mail->code;

            return true;
        });

        $this->assertCount(1, $codes);

        $this->travel(61)->seconds();

        $this->post(route('register.verify.resend'))
            ->assertSessionHasNoErrors();

        $codes = [];
        Mail::assertQueued(RegistrationVerificationCode::class, function (RegistrationVerificationCode $mail) use (&$codes): bool {
            $codes[] = $mail->code;

            return true;
        });

        $this->assertCount(2, $codes);
        $this->assertNotSame($codes[0], $codes[1]);
        $this->assertDatabaseMissing('users', ['email' => 'alex@example.com']);

        $this->post(route('register.verify.submit'), ['code' => $codes[0]])
            ->assertSessionHasErrors('code');

        $this->post(route('register.verify.submit'), ['code' => $codes[1]])
            ->assertRedirect(route('auth.account-created', absolute: false));

        $user = User::where('email', 'alex@example.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_registration_requires_a_company_name(): void
    {
        Mail::fake();

        $this->post(route('register.store'), [
            'first_name' => 'Sam',
            'last_name' => 'Example',
            'email' => 'sam@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('company');

        $this->assertDatabaseMissing('registration_verifications', ['email' => 'sam@example.com']);
        Mail::assertNothingQueued();
    }
}
