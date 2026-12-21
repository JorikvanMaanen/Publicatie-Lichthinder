<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body
        class="auth-page {{ request()->routeIs('login', 'register') ? 'auth-login' : '' }} {{ (request()->routeIs('register.verify', 'password.confirm') || (request()->routeIs('auth.account-created') && session('account_status') !== 'rejected')) ? 'auth-home-background' : '' }} min-h-screen antialiased"
    >
        <div class="flex min-h-svh flex-col items-center justify-center {{ request()->routeIs('login', 'register') ? 'gap-4' : 'gap-8' }} {{ request()->routeIs('login', 'register') ? 'px-6 py-4 md:py-6' : 'p-6 md:p-10' }}">
            <div class="flex w-full {{ request()->routeIs('register') ? 'max-w-md' : 'max-w-sm' }} flex-col">
                <a href="{{ route('home') }}" class="flex flex-col items-center gap-3 font-medium" wire:navigate>
                    <span class="{{ request()->routeIs('login', 'register') ? 'flex w-48 items-center justify-center' : 'flex h-16 w-16 items-center justify-center rounded-md' }}">
                        @if (request()->routeIs('login', 'register'))
                            <img
                                src="{{ asset('images/Lichtdatabank_Logo_Poweredby.png') }}"
                                alt="{{ config('app.name', 'Logo') }}"
                                class="h-auto w-48"
                            >
                        @else
                            <x-app-logo-icon class="size-16 fill-current text-black" />
                        @endif
                    </span>
                    <span class="sr-only">{{ config('app.name', 'Lichtdatabank') }}</span>
                </a>
                <div class="auth-content-panel flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
