<x-layouts::auth :title="__('Account aanmaken')">
    <div class="flex flex-col gap-4">
        <x-auth-header
            :title="__('Account aanmaken')"
            :description="__('Vul je gegevens in. We sturen je eerst een code om je e-mailadres te bevestigen.')"
        />

        <x-auth-session-status class="text-center" :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
            @csrf
            <div class="sm:col-span-8">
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
            </div>

            <div class="sm:col-span-4">
                <flux:input
                    name="tussenvoegsel"
                    :label="__('Tussenvoegsel')"
                    :value="old('tussenvoegsel')"
                    type="text"
                    autocomplete="additional-name"
                    :placeholder="__('Tussenvoegsel')"
                />
            </div>

            <div class="sm:col-span-12">
                <flux:input
                    name="last_name"
                    :label="__('Achternaam')"
                    :value="old('last_name')"
                    type="text"
                    required
                    autocomplete="family-name"
                    :placeholder="__('Achternaam')"
                />
            </div>

            <div class="sm:col-span-12">
                <flux:input
                    name="company"
                    :label="__('Bedrijf')"
                    :value="old('company')"
                    type="text"
                    required
                    autocomplete="organization"
                    :placeholder="__('Bedrijf')"
                />
            </div>

            <div class="sm:col-span-12">
                <flux:input
                    name="phone"
                    :label="__('Telefoonnummer (optioneel)')"
                    :value="old('phone')"
                    type="tel"
                    autocomplete="tel"
                    :placeholder="__('Telefoonnummer')"
                />
            </div>

            <div class="sm:col-span-12">
                <flux:input
                    name="email"
                    :label="__('E-mailadres')"
                    :value="old('email')"
                    type="email"
                    required
                    autocomplete="email"
                    :placeholder="__('E-mailadres')"
                />
            </div>

            <div class="sm:col-span-12">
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
            </div>

            <div class="sm:col-span-12">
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
            </div>

            <div class="flex items-center justify-end sm:col-span-12">
                <flux:button type="submit" variant="primary" class="auth-primary-button w-full" data-test="register-user-button">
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
