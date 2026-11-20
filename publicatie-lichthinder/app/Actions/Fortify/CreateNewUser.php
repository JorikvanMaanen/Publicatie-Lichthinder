<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Mail\AccountCreated as AccountCreatedMail;
use App\Mail\AccountPendingApproval;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        $input = $this->validateRegistration($input);

        $name = implode(' ', array_filter([
            $input['first_name'],
            $input['tussenvoegsel'] ?? null,
            $input['last_name'],
        ], fn (?string $part): bool => $part !== null && $part !== ''));

        $user = DB::transaction(function () use ($input, $name): User {
            $user = User::create([
                'first_name' => $input['first_name'],
                'tussenvoegsel' => $input['tussenvoegsel'] ?? null,
                'last_name' => $input['last_name'],
                'company' => $input['company'],
                'phone' => $input['phone'] ?? null,
                'name' => $name,
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            return $user;
        });

        Mail::to($user->email)->queue(new AccountCreatedMail($user));

        foreach (User::query()->where('role', User::ROLE_ADMIN)->get() as $admin) {
            Mail::to($admin->email)->queue(new AccountPendingApproval($user));
        }

        return $user;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function validateRegistration(array $input): array
    {
        return Validator::make($input, [
            'first_name' => ['required', 'string', 'max:255'],
            'tussenvoegsel' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => $this->emailRules(),
            'password' => $this->passwordRules(),
            'password_confirmation' => ['required', 'string'],
        ])->validate();
    }
}
