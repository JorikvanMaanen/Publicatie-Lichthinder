<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main :class="'app-main ' . (request()->routeIs('richtlijn', 'pdfs.show') ? '!p-0 h-[calc(100dvh-4rem)] w-full overflow-hidden lg:h-dvh' : '')">
        {{ $slot }}
    </flux:main>
</x-layouts::app.sidebar>
