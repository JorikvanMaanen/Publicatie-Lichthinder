@props([
    'title',
    'pdfUrl',
    'restrictPdfInteraction' => false,
    'searchable' => false,
    'tabs' => [],
])

<section
    @if ($restrictPdfInteraction) data-restrict-pdf-interaction @endif
    class="flex h-full min-h-0 w-full flex-row"
>
    <h1 class="sr-only">{{ $title }}</h1>

    <aside class="{{ $searchable ? 'hidden sm:block' : '' }} nsvv-panel-soft h-full w-56 shrink-0 overflow-y-auto border-r border-zinc-300 p-3 sm:w-64 lg:w-72">
        <h2 class="mb-2 text-sm font-semibold">{{ __('Inhoud') }}</h2>
        <div role="group" aria-label="{{ __('Inhoud tonen') }}" class="mb-3 grid grid-cols-2 rounded-lg bg-zinc-100 p-1">
            <button type="button" data-pdf-nav-mode="chapters" aria-pressed="true" class="rounded-md px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-200 aria-pressed:bg-white aria-pressed:text-zinc-900 aria-pressed:shadow-sm">{{ __('Hoofdstukken') }}</button>
            <button type="button" data-pdf-nav-mode="thumbnails" aria-pressed="false" class="rounded-md px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-200 aria-pressed:bg-white aria-pressed:text-zinc-900 aria-pressed:shadow-sm">{{ __("Pagina's") }}</button>
        </div>
        <nav
            data-pdf-pages
            data-page-label="{{ __('Pagina :page', ['page' => '__page__']) }}"
            data-pdf-tabs="{{ json_encode($tabs) }}"
            aria-label="{{ __('Navigatie door :title', ['title' => $title]) }}"
            class="flex flex-col gap-1"
        ></nav>
        <div data-pdf-thumbnails hidden class="grid grid-cols-2 gap-3"></div>
    </aside>

    <div class="nsvv-panel relative min-h-0 w-full flex-1 overflow-hidden">
        @if ($searchable)
            <div class="nsvv-panel-soft absolute inset-x-0 top-0 z-20 flex items-center gap-2 border-b border-zinc-300 p-3">
                <label for="pdf-search" class="sr-only">{{ __('Zoek in dit document') }}</label>
                <input
                    id="pdf-search"
                    data-pdf-search
                    type="search"
                    placeholder="{{ __('Zoek in dit document') }}"
                    aria-label="{{ __('Zoek in dit document') }}"
                    class="min-w-0 flex-1 rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-900 shadow-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30"
                >
                <p data-pdf-search-status aria-live="polite" class="min-w-20 text-center text-sm text-zinc-600"></p>
                <button
                    type="button"
                    data-pdf-search-previous
                    aria-label="{{ __('Vorige zoekresultaat') }}"
                    class="rounded-md border border-zinc-300 px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-50"
                    disabled
                >{{ __('Vorige') }}</button>
                <button
                    type="button"
                    data-pdf-search-next
                    aria-label="{{ __('Volgende zoekresultaat') }}"
                    class="rounded-md border border-zinc-300 px-3 py-2 text-sm text-zinc-700 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-50"
                    disabled
                >{{ __('Volgende') }}</button>
            </div>
        @endif
        <div
            data-pdf-zoom
            hidden
            role="group"
            aria-label="{{ __('Zoom') }}"
            class="absolute bottom-4 right-6 z-30 flex items-center gap-1 rounded-lg border border-zinc-300 bg-white p-1 shadow-md"
        >
            <button type="button" data-pdf-zoom-step="-1" aria-label="{{ __('Uitzoomen') }}" class="flex size-9 items-center justify-center rounded-md text-lg font-semibold text-zinc-700 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-40">&minus;</button>
            <span data-pdf-zoom-value aria-live="polite" class="w-12 text-center text-sm tabular-nums text-zinc-700">100%</span>
            <button type="button" data-pdf-zoom-step="1" aria-label="{{ __('Inzoomen') }}" class="flex size-9 items-center justify-center rounded-md text-lg font-semibold text-zinc-700 hover:bg-zinc-100 disabled:cursor-not-allowed disabled:opacity-40">+</button>
        </div>
        <div
            data-pdf-viewer
            data-pdf-url="{{ $pdfUrl }}"
            data-watermark-name="{{ auth()->user()->name }}"
            data-watermark-settings="{{ json_encode(\App\Services\WatermarkSettings::get()) }}"
            class="nsvv-panel-soft absolute inset-x-0 bottom-0 {{ $searchable ? 'top-16' : 'top-0' }} overflow-y-auto scroll-smooth"
            aria-label="{{ $title }}"
        >
            @unless ($restrictPdfInteraction)
                <iframe
                    src="{{ $pdfUrl }}#toolbar=0&amp;navpanes=0"
                    title="{{ $title }}"
                    data-pdf-fallback
                    class="absolute inset-0 z-0 size-full border-0 bg-white"
                ></iframe>
            @endunless
            <p data-pdf-error role="alert" class="hidden p-6 text-center text-red-700">
                {{ __('De PDF kon niet worden geladen.') }}
            </p>
        </div>
    </div>
</section>