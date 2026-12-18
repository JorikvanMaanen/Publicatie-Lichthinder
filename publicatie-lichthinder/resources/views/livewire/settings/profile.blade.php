<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Profile settings') }}</flux:heading>

    <x-settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

            <flux:input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

            <div class="flex items-center gap-4">
                <flux:button variant="primary" type="submit">{{ __('Save') }}</flux:button>
            </div>
        </form>

        @if ($pendingEmail)
            <form wire:submit="confirmEmailChange" class="my-6 w-full space-y-6">
                <flux:input wire:model="code" :label="'Code verstuurd naar '.$pendingEmail" type="text" inputmode="numeric" maxlength="6" required autocomplete="one-time-code" />

                <flux:button variant="primary" type="submit">Bevestig e-mailadres</flux:button>
            </form>
        @endif
    </x-settings.layout>
</section>
