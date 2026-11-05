<x-layouts::app :title="__('Goedkeuring bevestigen')">
    <div class="mx-auto w-full max-w-2xl p-4 sm:p-6">
        <div class="rounded-xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8">
            <flux:heading size="xl">
                {{ $status === \App\Models\User::APPROVAL_APPROVED ? __('Account goedkeuren') : __('Account afkeuren') }}
            </flux:heading>
            <flux:subheading class="mt-2">
                {{ __('Controleer de accountgegevens en bevestig je beslissing.') }}
            </flux:subheading>

            <dl class="mt-6 divide-y divide-zinc-200 rounded-lg border border-zinc-200">
                <div class="flex flex-col gap-1 p-4 sm:flex-row sm:justify-between">
                    <dt class="font-medium text-zinc-600">{{ __('Naam') }}</dt>
                    <dd class="text-zinc-900">{{ $user->name }}</dd>
                </div>
                <div class="flex flex-col gap-1 p-4 sm:flex-row sm:justify-between">
                    <dt class="font-medium text-zinc-600">{{ __('E-mailadres') }}</dt>
                    <dd class="text-zinc-900">{{ $user->email }}</dd>
                </div>
                <div class="flex flex-col gap-1 p-4 sm:flex-row sm:justify-between">
                    <dt class="font-medium text-zinc-600">{{ __('Aangemaakt op') }}</dt>
                    <dd class="text-zinc-900">{{ $user->created_at?->format('d-m-Y H:i') }}</dd>
                </div>
            </dl>

            <form method="POST" action="{{ request()->fullUrl() }}" class="mt-6 flex flex-wrap justify-end gap-3">
                @csrf
                <flux:button :href="route('admin.users')" variant="ghost">
                    {{ __('Annuleren') }}
                </flux:button>
                <flux:button type="submit" variant="primary">
                    {{ $status === \App\Models\User::APPROVAL_APPROVED ? __('Goedkeuren') : __('Afkeuren') }}
                </flux:button>
            </form>
        </div>
    </div>
</x-layouts::app>
