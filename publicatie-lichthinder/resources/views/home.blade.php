<x-layouts::app :title="__('Home')">
    <div
        class="-m-6 flex min-h-screen flex-1 flex-col gap-4 bg-cover bg-center bg-no-repeat lg:-m-8"
        style="background-image: url('{{ asset('images/Lichtdatabank_achtergrond_wit.jpg') }}')"
    >
        <div class="grid auto-rows-min gap-4 p-6 md:grid-cols-3 lg:p-8">
            <x-auth-session-status class="md:col-span-3" :status="session('status')" />

            <a href="{{ route('richtlijn') }}" wire:navigate class="block">
                <img
                    src="{{ asset('images/Lichthinder webpagina.png') }}"
                    alt="{{ __('Open de richtlijn') }}"
                    class="h-auto max-w-full rounded-xl"
                >
                <p class="mt-2 text-center">Lichthinder richtlijn</p>
            </a>

            @foreach ($pdfDocuments as $pdfDocument)
                <div class="relative">
                    <a href="{{ route('pdfs.show', $pdfDocument) }}" wire:navigate class="block">
                        <div class="relative aspect-[472/668] max-w-full overflow-hidden rounded-xl border border-zinc-200 bg-white/90 text-center shadow-sm transition hover:border-accent hover:shadow-md">
                            @if ($pdfDocument->thumbnail_path)
                                <img
                                    src="{{ route('pdfs.thumbnail', $pdfDocument) }}"
                                    alt="{{ __('Voorpagina van :name', ['name' => $pdfDocument->name]) }}"
                                    class="size-full object-contain"
                                >
                            @else
                                <div class="flex size-full items-center justify-center overflow-hidden bg-white">
                                    <svg data-pdf-cover-placeholder aria-hidden="true" class="size-16 text-zinc-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5A3.375 3.375 0 0 0 10.125 2.25H8.25m0 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V14.25M8.25 2.25v4.875c0 .621.504 1.125 1.125 1.125h4.875" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 15h7.5m-7.5 3h7.5" />
                                    </svg>
                                    <canvas
                                        data-pdf-cover="{{ route('pdfs.file', $pdfDocument) }}"
                                        role="img"
                                        aria-label="{{ __('Voorpagina van :name', ['name' => $pdfDocument->name]) }}"
                                        class="hidden max-h-full max-w-full"
                                    ></canvas>
                                </div>
                            @endif
                        </div>
                        <p class="mt-2 text-center">{{ $pdfDocument->name }}</p>
                    </a>
                    @can('manage-users')
                        <a
                            href="{{ route('pdfs.edit', $pdfDocument) }}"
                            wire:navigate
                            class="absolute right-2 top-2 z-10 rounded-lg bg-zinc-300/95 px-4 py-2.5 text-base font-medium text-zinc-800 shadow hover:bg-zinc-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            Bewerken
                        </a>
                    @endcan
                </div>
            @endforeach

            @can('manage-users')
                <a href="{{ route('add-pdf') }}" wire:navigate class="block">
                    <div class="flex aspect-[472/668] max-w-full flex-col items-center justify-center gap-4 rounded-xl border-2 border-dashed border-zinc-300 bg-white/70 p-6 text-center text-zinc-600 transition hover:border-accent hover:bg-white/90 hover:text-zinc-900">
                        <span aria-hidden="true" class="text-7xl font-light leading-none">+</span>
                        <span class="text-lg font-medium">PDF toevoegen</span>
                    </div>
                </a>
            @endcan
        </div>
    </div>
</x-layouts::app>
