<div class="mx-auto w-full max-w-6xl p-4 sm:p-6">
    <div class="mb-6">
        <flux:heading size="xl">{{ __('Gebruikersbeheer') }}</flux:heading>
        <flux:subheading>{{ __('Bekijk gebruikers en wijzig hun rol.') }}</flux:subheading>
    </div>

    <div class="space-y-3 xl:hidden">
        @foreach ($users as $user)
            <button
                type="button"
                wire:key="mobile-user-{{ $user->id }}"
                wire:click="openUserEditor({{ $user->id }})"
                aria-label="{{ __('Gebruiker bewerken: :name', ['name' => $user->name]) }}"
                class="nsvv-panel flex w-full items-center justify-between gap-4 rounded-xl p-4 text-left transition hover:bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
            >
                <span class="flex min-w-0 flex-col items-start gap-2">
                    <span class="max-w-full truncate text-base font-semibold text-zinc-900">{{ $user->name }}</span>
                    <span class="flex flex-wrap gap-2">
                        @if ($user->role === 'admin')
                            <span class="rounded-full bg-violet-500/10 px-2.5 py-1 text-xs font-medium text-violet-800 ring-1 ring-inset ring-violet-600/20">{{ __('Beheerder') }}</span>
                        @else
                            <span class="rounded-full bg-sky-500/10 px-2.5 py-1 text-xs font-medium text-sky-800 ring-1 ring-inset ring-sky-600/20">{{ __('Gebruiker') }}</span>
                        @endif

                        @if ($user->approval_status === 'approved')
                            <span class="rounded-full bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-800 ring-1 ring-inset ring-emerald-600/20">{{ __('Goedgekeurd') }}</span>
                        @elseif ($user->approval_status === 'pending')
                            <span class="rounded-full bg-amber-500/10 px-2.5 py-1 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20">{{ __('In afwachting') }}</span>
                        @else
                            <span class="rounded-full bg-rose-500/10 px-2.5 py-1 text-xs font-medium text-rose-800 ring-1 ring-inset ring-rose-600/20">{{ __('Afgekeurd') }}</span>
                        @endif
                    </span>
                </span>

                <svg aria-hidden="true" class="size-5 shrink-0 text-zinc-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L10.94 10 7.23 6.29a.75.75 0 1 1 1.06-1.06l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.08-.02Z" clip-rule="evenodd" />
                </svg>
            </button>
        @endforeach
    </div>

    <div class="nsvv-panel hidden overflow-hidden rounded-xl xl:block">
        <div>
            <table class="users-table w-full text-left text-sm">
                <thead class="nsvv-panel-soft text-zinc-600">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-medium">{{ __('Naam') }}</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-medium">{{ __('E-mailadres') }}</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-medium">{{ __('Rol') }}</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3 font-medium">{{ __('Goedkeuring') }}</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-zinc-200">
                    @foreach ($users as $user)
                        <tr
                            wire:key="user-{{ $user->id }}"
                            class="transition-colors hover:bg-zinc-50/70"
                        >
                            <td data-label="{{ __('Naam') }}" class="user-name-cell px-4 py-2 font-medium text-zinc-900 sm:whitespace-nowrap">
                                <span class="block text-base font-semibold">{{ $user->name }}</span>
                                <span class="user-email-mobile mt-1 block text-sm font-normal text-zinc-600 sm:hidden">{{ $user->email }}</span>
                            </td>

                            <td data-label="{{ __('E-mailadres') }}" class="user-email-cell px-4 py-2 text-zinc-600 sm:whitespace-nowrap">
                                {{ $user->email }}
                            </td>

                            <td data-label="{{ __('Rol') }}" class="px-4 py-2">
                                <span class="inline-flex" @if (auth()->id() === $user->id) tabindex="0" title="{{ __('Je kunt je eigen rol niet aanpassen.') }}" @endif>
                                    <select
                                        wire:model="roles.{{ $user->id }}"
                                        wire:change="requestRoleChange({{ $user->id }}, $event.target.value)"
                                        aria-label="{{ __('Rol voor :name', ['name' => $user->name]) }}"
                                        @disabled(auth()->id() === $user->id)
                                        class="w-full rounded-lg border-zinc-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:w-36"
                                    >
                                        <option value="user">{{ __('Gebruiker') }}</option>
                                        <option value="admin">{{ __('Beheerder') }}</option>
                                    </select>
                                </span>

                                @error("roles.{$user->id}")
                                    <p class="mt-1 text-sm text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </td>

                            <td data-label="{{ __('Goedkeuring') }}" class="px-4 py-2">
                                <span class="inline-flex" @if (auth()->id() === $user->id) tabindex="0" title="{{ __('Je kunt je eigen goedkeuringsstatus niet aanpassen.') }}" @endif>
                                    <select
                                        wire:model="approvals.{{ $user->id }}"
                                        wire:change="requestApprovalChange({{ $user->id }}, $event.target.value)"
                                        aria-label="{{ __('Goedkeuringsstatus voor :name', ['name' => $user->name]) }}"
                                        @disabled(auth()->id() === $user->id)
                                        class="w-full rounded-lg border-zinc-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:w-40"
                                    >
                                        <option value="approved">{{ __('Goedgekeurd') }}</option>
                                        <option value="pending">{{ __('In afwachting') }}</option>
                                        <option value="rejected">{{ __('Afgekeurd') }}</option>
                                    </select>
                                </span>

                                @error("approval.{$user->id}")
                                    <p class="mt-1 text-sm text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <flux:modal
        name="edit-user"
        class="mx-auto w-[calc(100vw-2rem)] max-w-lg space-y-5 xl:hidden"
        wire:close="closeUserEditor"
    >
        @if ($editingUser)
            <div class="space-y-1">
                <flux:heading size="lg">{{ $editingUser->name }}</flux:heading>
                <p class="break-all text-sm text-zinc-600">{{ $editingUser->email }}</p>
            </div>

            @if (auth()->id() === $editingUser->id)
                <flux:text class="text-red-600">{{ __('Je kunt je eigen rol en goedkeuringsstatus niet aanpassen.') }}</flux:text>
            @endif

            <div class="space-y-4">
                <div class="space-y-2">
                    <label for="mobile-user-role" class="text-sm font-medium">{{ __('Rol') }}</label>
                    <span class="block w-full" @if (auth()->id() === $editingUser->id) tabindex="0" title="{{ __('Je kunt je eigen rol niet aanpassen.') }}" @endif>
                        <select
                            id="mobile-user-role"
                            wire:model="roles.{{ $editingUser->id }}"
                            wire:change="requestRoleChange({{ $editingUser->id }}, $event.target.value)"
                            aria-label="{{ __('Rol voor :name', ['name' => $editingUser->name]) }}"
                            @disabled(auth()->id() === $editingUser->id)
                            class="nsvv-control w-full rounded-lg border px-3 py-2 text-sm shadow-sm"
                        >
                            <option value="user">{{ __('Gebruiker') }}</option>
                            <option value="admin">{{ __('Beheerder') }}</option>
                        </select>
                    </span>
                    @error("roles.{$editingUser->id}")
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-2">
                    <label for="mobile-user-approval" class="text-sm font-medium">{{ __('Goedkeuring') }}</label>
                    <span class="block w-full" @if (auth()->id() === $editingUser->id) tabindex="0" title="{{ __('Je kunt je eigen goedkeuringsstatus niet aanpassen.') }}" @endif>
                        <select
                            id="mobile-user-approval"
                            wire:model="approvals.{{ $editingUser->id }}"
                            wire:change="requestApprovalChange({{ $editingUser->id }}, $event.target.value)"
                            aria-label="{{ __('Goedkeuringsstatus voor :name', ['name' => $editingUser->name]) }}"
                            @disabled(auth()->id() === $editingUser->id)
                            class="nsvv-control w-full rounded-lg border px-3 py-2 text-sm shadow-sm"
                        >
                            <option value="approved">{{ __('Goedgekeurd') }}</option>
                            <option value="pending">{{ __('In afwachting') }}</option>
                            <option value="rejected">{{ __('Afgekeurd') }}</option>
                        </select>
                    </span>
                    @error("approval.{$editingUser->id}")
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @error("approvals.{$editingUser->id}")
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Sluiten') }}</flux:button>
                </flux:modal.close>
            </div>
        @endif
    </flux:modal>

    <flux:modal
        name="confirm-approval-change"
        class="mx-auto w-[calc(100vw-2rem)] max-w-[calc(100vw-2rem)] space-y-6 sm:max-w-sm"
        wire:close="cancelApprovalChange"
    >
        <div class="space-y-2">
            <flux:heading size="lg">
                {{ __('Goedkeuring wijzigen') }}
            </flux:heading>

            @if ($pendingApprovalUser && $pendingApproval)
                <flux:text>
                    {{ __('Je staat op het punt de goedkeuringsstatus van :name te wijzigen naar :status.', [
                        'name' => $pendingApprovalUser->name,
                        'status' => match ($pendingApproval) {
                            'approved' => __('Goedgekeurd'),
                            'rejected' => __('Afgekeurd'),
                            default => __('In afwachting'),
                        },
                    ]) }}
                </flux:text>

                <flux:text>
                    {{ match ($pendingApproval) {
                        'approved' => __('Deze gebruiker krijgt toegang tot de applicatie.'),
                        'rejected' => __('Deze gebruiker wordt afgekeurd en krijgt geen toegang tot de applicatie.'),
                        default => __('Deze gebruiker blijft wachten op goedkeuring en heeft geen toegang tot de applicatie.'),
                    } }}
                </flux:text>
            @endif

            @if ($pendingApprovalUserId)
                @error("approval.{$pendingApprovalUserId}")
                    <p class="text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            @endif
        </div>

        <div class="flex justify-end gap-2">
            <flux:modal.close>
                <flux:button variant="ghost" wire:click="cancelApprovalChange">
                    {{ __('Annuleren') }}
                </flux:button>
            </flux:modal.close>

            <flux:button variant="primary" wire:click="confirmApprovalChange">
                {{ __('Goedkeuring wijzigen') }}
            </flux:button>
        </div>
    </flux:modal>

    <flux:modal
        name="confirm-role-change"
        class="mx-auto w-[calc(100vw-2rem)] max-w-[calc(100vw-2rem)] space-y-6 sm:max-w-sm"
        wire:close="cancelRoleChange"
    >
        <div class="space-y-2">
            <flux:heading size="lg">
                {{ __('Rolwijziging bevestigen') }}
            </flux:heading>

            @if ($pendingRoleUser && $pendingRole)
                <flux:text>
                    {{ __('Je staat op het punt de rol van :name te wijzigen naar :role.', [
                        'name' => $pendingRoleUser->name,
                        'role' => $pendingRole === 'admin' ? __('Beheerder') : __('Gebruiker'),
                    ]) }}
                </flux:text>

                <flux:text>
                    {{ $pendingRole === 'admin'
                        ? __('Een beheerdersrol geeft toegang tot gebruikersbeheer en gevoelige instellingen.')
                        : __('Deze wijziging trekt de beheerdersrechten van deze gebruiker in.') }}
                </flux:text>
            @endif

            @if ($pendingRoleUserId)
                @error("roles.{$pendingRoleUserId}")
                    <p class="text-sm text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            @endif
        </div>

        <div class="flex justify-end gap-2">
            <flux:modal.close>
                <flux:button variant="ghost" wire:click="cancelRoleChange">
                    {{ __('Annuleren') }}
                </flux:button>
            </flux:modal.close>

            <flux:button variant="primary" wire:click="confirmRoleChange">
                {{ __('Rol wijzigen') }}
            </flux:button>
        </div>
    </flux:modal>

    <div class="mt-5">
        {{ $users->links() }}
    </div>
</div>