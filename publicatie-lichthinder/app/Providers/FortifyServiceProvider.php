<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\RegisterResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RegisterResponseContract::class, RegisterResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::authenticateUsing(function (Request $request) {
            $email = $request->input('email');
            $password = $request->input('password');

            if (! \is_string($email) || ! \is_string($password)) {
                return null;
            }

            $user = User::where('email', $email)->first();

            // Also check a password without an account, so the response time does not reveal which accounts exist.
            if (! Hash::check($password, $user->password ?? '$2y$12$'.str_repeat('a', 53)) || ! $user) {
                return null;
            }

            if ($user->approval_status !== User::APPROVAL_APPROVED) {
                app(LoginRateLimiter::class)->increment($request);
                $rejected = $user->approval_status === User::APPROVAL_REJECTED;
                $message = $rejected
                    ? __('Je account is afgekeurd. Neem contact op met een beheerder als je vragen hebt.')
                    : __('Je account wacht nog op goedkeuring.');

                if ($rejected) {
                    $request->session()->flash('login_rejection', $message);

                    throw ValidationException::withMessages([])
                        ->redirectTo(route('login'));
                }

                throw ValidationException::withMessages([
                    'email' => [$message],
                ])->redirectTo(route('auth.account-created'));
            }

            return $user;
        });
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('livewire.auth.login'));
        Fortify::confirmPasswordView(fn () => view('livewire.auth.confirm-password'));
        Fortify::registerView(fn () => view('livewire.auth.register'));
        Fortify::resetPasswordView(fn () => view('livewire.auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('livewire.auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('registration-send', function (Request $request) {
            return Limit::perMinute(3)->by('registration-send|'.$request->ip());
        });

        RateLimiter::for('registration-verify', function (Request $request) {
            return Limit::perMinute(10)->by('registration-verify|'.$request->ip());
        });

        RateLimiter::for('registration-resend', function (Request $request) {
            return Limit::perMinute(1)->by('registration-resend|'.$request->ip());
        });
    }
}
