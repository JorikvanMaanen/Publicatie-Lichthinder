<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use App\Mail\RegistrationVerificationCode;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Profile settings')]
class Profile extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    public string $code = '';

    public ?string $pendingEmail = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
        $this->pendingEmail = Cache::get($this->emailChangeKey())['email'] ?? null;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $this->email = Str::lower(trim($this->email));

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill(['name' => $validated['name']])->save();

        // A new email address is only saved after the code sent to that address is entered.
        if ($validated['email'] !== $user->email) {
            $pending = Cache::get($this->emailChangeKey());

            if ($pending && $pending['email'] === $validated['email'] && $pending['sent_at'] > now()->subMinute()->timestamp) {
                $this->addError('email', 'Wacht een minuut voordat je een nieuwe code aanvraagt.');

                return;
            }

            $code = (string) random_int(100000, 999999);

            Cache::put($this->emailChangeKey(), [
                'email' => $validated['email'],
                'code' => hash_hmac('sha256', $code, (string) config('app.key')),
                'attempts' => 0,
                'sent_at' => now()->timestamp,
            ], now()->addMinutes(10));

            Mail::to($validated['email'])->queue(new RegistrationVerificationCode($user->first_name ?? $user->name, $code));

            $this->pendingEmail = $validated['email'];
            $this->email = $user->email;
            $this->code = '';

            Flux::toast(variant: 'success', text: 'We hebben een code naar je nieuwe e-mailadres gestuurd.');

            return;
        }

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    /**
     * Save the new email address once the emailed code is confirmed.
     */
    public function confirmEmailChange(): void
    {
        $user = Auth::user();
        $pending = Cache::get($this->emailChangeKey());

        if (! $pending || $pending['attempts'] >= 5) {
            Cache::forget($this->emailChangeKey());
            $this->pendingEmail = null;
            $this->addError('code', 'De code is verlopen. Vraag een nieuwe code aan.');

            return;
        }

        if (! hash_equals($pending['code'], hash_hmac('sha256', trim($this->code), (string) config('app.key')))) {
            $pending['attempts']++;
            Cache::put($this->emailChangeKey(), $pending, now()->addMinutes(10));
            $this->addError('code', 'De code is onjuist.');

            return;
        }

        $this->email = $pending['email'];
        $this->validate(['email' => $this->emailRules($user->id)]);

        $user->forceFill(['email' => $pending['email']])->save();

        Cache::forget($this->emailChangeKey());
        $this->pendingEmail = null;
        $this->code = '';

        Flux::toast(variant: 'success', text: __('Profile updated.'));
    }

    private function emailChangeKey(): string
    {
        return 'email-change:'.Auth::id();
    }
}
