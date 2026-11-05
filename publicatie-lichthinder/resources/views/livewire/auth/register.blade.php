<x-layouts::auth :title="__('Account aanmaken')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Account aanmaken')"
            :description="__('Vul je gegevens in. We sturen je eerst een code om je e-mailadres te bevestigen.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-6">
            @csrf
            <flux:input
                name="first_name"
                :label="__('Voornaam')"
                :value="old('first_name')"
                type="text"
                required
                autofocus
                autocomplete="given-name"
                :placeholder="__('Voornaam')"
            />

            <flux:input
                name="tussenvoegsel"
                :label="__('Tussenvoegsel (optioneel)')"
                :value="old('tussenvoegsel')"
                type="text"
                autocomplete="additional-name"
                :placeholder="__('Tussenvoegsel (optioneel)')"
            />

            <flux:input
                name="last_name"
                :label="__('Achternaam')"
                :value="old('last_name')"
                type="text"
                required
                autocomplete="family-name"
                :placeholder="__('Achternaam')"
            />

            <flux:input
                name="email"
                :label="__('E-mailadres')"
                :value="old('email')"
                type="email"
                required
                autocomplete="email"
                placeholder="naam@voorbeeld.nl"
            />

            <flux:input
                name="password"
                :label="__('Wachtwoord')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Wachtwoord')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <flux:input
                name="password_confirmation"
                :label="__('Bevestig wachtwoord')"
                type="password"
                required
                autocomplete="new-password"
                :placeholder="__('Bevestig wachtwoord')"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="flex items-center justify-end">
                <flux:button type="submit" variant="primary" class="w-full" data-test="register-user-button">
                    {{ __('Volgende stap') }}
                </flux:button>
            </div>
        </form>

        <div class="space-x-1 rtl:space-x-reverse text-center text-sm text-zinc-600">
            <span>{{ __('Heb je al een account?') }}</span>
            <flux:link :href="route('login')" wire:navigate>{{ __('Inloggen') }}</flux:link>
        </div>
    </div>
</x-layouts::auth>
