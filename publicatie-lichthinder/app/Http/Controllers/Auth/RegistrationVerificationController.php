<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Fortify\CreateNewUser;
use App\Mail\RegistrationVerificationCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegistrationVerificationController
{
    private const RESEND_COOLDOWN_SECONDS = 60;

    private const CODE_LIFETIME_MINUTES = 10;

    private const MAX_CODE_ATTEMPTS = 5;

    public function create(): View
    {
        return view('livewire.auth.register');
    }

    public function sendCode(Request $request, CreateNewUser $createNewUser): RedirectResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower($email)]);
        }

        $data = $createNewUser->validateRegistration($request->all());

        // Only the browser session that submitted these details can complete them, so somebody else who
        // enters the same e-mail address cannot replace the details (and password) behind the code.
        $sessionToken = Str::random(40);
        $request->session()->put('registration_verification_token', $sessionToken);
        $registrationData = Crypt::encryptString(json_encode(
            $data + ['session_token' => hash('sha256', $sessionToken)],
            JSON_THROW_ON_ERROR,
        ));

        $existing = DB::table('registration_verifications')
            ->where('email', $data['email'])
            ->first();

        if ($existing && now()->lessThan($existing->expires_at)) {
            DB::table('registration_verifications')
                ->where('email', $data['email'])
                ->update([
                    'registration_data' => $registrationData,
                    'updated_at' => now(),
                ]);

            $request->session()->put('registration_verification_email', $data['email']);

            return redirect()->route('register.verify')
                ->with('status', __('Er is al een code naar dit e-mailadres gestuurd. Je kunt deze gebruiken of een nieuwe code aanvragen.'));
        }

        $code = $this->newCode();

        DB::table('registration_verifications')->updateOrInsert(
            ['email' => $data['email']],
            [
                'code_hash' => $this->codeHash($code),
                'registration_data' => $registrationData,
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES),
                'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        );

        $request->session()->put('registration_verification_email', $data['email']);
        Mail::to($data['email'])->queue(new RegistrationVerificationCode($data['first_name'], $code));

        return redirect()->route('register.verify')
            ->with('status', __('We hebben een verificatiecode naar je e-mailadres gestuurd.'));
    }

    public function show(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('registration_verification_email');

        if (! is_string($email)) {
            return redirect()->route('register');
        }

        $verification = DB::table('registration_verifications')
            ->where('email', $email)
            ->first();

        if (! $verification || now()->greaterThanOrEqualTo($verification->expires_at)) {
            $request->session()->forget('registration_verification_email');

            return redirect()->route('register')->withErrors([
                'email' => __('Je verificatiecode is verlopen. Vul je gegevens opnieuw in om een nieuwe code aan te vragen.'),
            ]);
        }

        $resendAvailableAt = Carbon::parse($verification->resend_available_at);
        $resendCooldownSeconds = max(0, $resendAvailableAt->getTimestamp() - now()->getTimestamp());

        return view('livewire.auth.verify-registration', compact('resendCooldownSeconds'));
    }

    public function verify(Request $request, CreateNewUser $createNewUser): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $email = $request->session()->get('registration_verification_email');
        $sessionToken = (string) $request->session()->get('registration_verification_token');

        if (! is_string($email)) {
            return redirect()->route('register');
        }

        $user = DB::transaction(function () use ($email, $sessionToken, $validated, $createNewUser): ?User {
            $verification = DB::table('registration_verifications')
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if (! $verification || now()->greaterThanOrEqualTo($verification->expires_at)) {
                if ($verification) {
                    DB::table('registration_verifications')->where('email', $email)->delete();
                }

                return null;
            }

            if ($verification->attempts >= self::MAX_CODE_ATTEMPTS) {
                DB::table('registration_verifications')->where('email', $email)->delete();

                return null;
            }

            if (! hash_equals($verification->code_hash, $this->codeHash($validated['code']))) {
                DB::table('registration_verifications')
                    ->where('email', $email)
                    ->increment('attempts');

                return null;
            }

            $data = json_decode(Crypt::decryptString($verification->registration_data), true, flags: JSON_THROW_ON_ERROR);

            if (! hash_equals((string) ($data['session_token'] ?? ''), hash('sha256', $sessionToken))) {
                return null;
            }

            $user = $createNewUser->create($data);
            $user->forceFill(['email_verified_at' => now()])->save();

            DB::table('registration_verifications')->where('email', $email)->delete();

            return $user;
        });

        if (! $user) {
            throw ValidationException::withMessages([
                'code' => __('De verificatiecode is ongeldig of verlopen. Vraag een nieuwe code aan.'),
            ]);
        }

        $request->session()->forget(['registration_verification_email', 'registration_verification_token']);

        return redirect()->route('auth.account-created');
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get('registration_verification_email');

        if (! is_string($email)) {
            return redirect()->route('register');
        }

        $verification = DB::table('registration_verifications')
            ->where('email', $email)
            ->first();

        if (! $verification || now()->greaterThanOrEqualTo($verification->expires_at)) {
            DB::table('registration_verifications')->where('email', $email)->delete();
            $request->session()->forget('registration_verification_email');

            return redirect()->route('register')->withErrors([
                'email' => __('Je verificatiecode is verlopen. Vul je gegevens opnieuw in om een nieuwe code aan te vragen.'),
            ]);
        }

        $resendAvailableAt = Carbon::parse($verification->resend_available_at);
        $resendCooldownSeconds = $resendAvailableAt->getTimestamp() - now()->getTimestamp();

        if ($resendCooldownSeconds > 0) {
            return back();
        }

        $data = json_decode(Crypt::decryptString($verification->registration_data), true, flags: JSON_THROW_ON_ERROR);
        $code = $this->newCode($verification->code_hash);

        DB::table('registration_verifications')->where('email', $email)->update([
            'code_hash' => $this->codeHash($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::CODE_LIFETIME_MINUTES),
            'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS),
            'updated_at' => now(),
        ]);

        Mail::to($email)->queue(new RegistrationVerificationCode($data['first_name'], $code));

        return back()->with('status', __('We hebben een nieuwe verificatiecode naar je e-mailadres gestuurd.'));
    }

    private function codeHash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }

    private function newCode(?string $previousHash = null): string
    {
        do {
            $code = (string) random_int(100000, 999999);
        } while ($previousHash !== null && hash_equals($previousHash, $this->codeHash($code)));

        return $code;
    }
}
