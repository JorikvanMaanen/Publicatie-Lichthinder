<div class="flex items-start max-md:flex-col">
    <div class="me-10 w-full pb-4 md:w-[220px] md:self-stretch md:border-e-2 md:border-zinc-400 md:pe-6">
        <flux:navlist aria-label="{{ __('Settings') }}">
            <flux:navlist.item :href="route('profile.edit')" wire:navigate>{{ __('Profile') }}</flux:navlist.item>
            <flux:navlist.item :href="route('security.edit')" wire:navigate>{{ __('Security') }}</flux:navlist.item>
            @can('manage-users')
                <flux:navlist.item :href="route('watermark.edit')" wire:navigate>Watermerk</flux:navlist.item>
            @endcan
        </flux:navlist>
    </div>

    <flux:separator class="md:hidden" />

    <div class="flex-1 self-stretch max-md:pt-6">
        <flux:heading>{{ $heading ?? '' }}</flux:heading>
        <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>

        <div @class(["nsvv-panel mt-5 w-full rounded-xl p-6", ($wide ?? false) ? "max-w-3xl" : "max-w-lg"])>
            {{ $slot }}
        </div>
    </div>
</div>
