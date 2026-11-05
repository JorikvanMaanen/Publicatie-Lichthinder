@props([
    'title',
    'pdfUrl',
    'pageNames' => [],
    'restrictPdfInteraction' => false,
])

<section
    @if ($restrictPdfInteraction) data-restrict-pdf-interaction @endif
    class="flex h-full min-h-0 w-full flex-row"
>
    <h1 class="sr-only">{{ $title }}</h1>

    <aside class="h-full w-56 shrink-0 overflow-y-auto border-r border-zinc-300 bg-zinc-50 p-3 sm:w-64 lg:w-72">
        <h2 class="mb-2 text-sm font-semibold">{{ __('Inhoud') }}</h2>
        <nav
            data-pdf-pages
            data-page-label="{{ __('Pagina :page', ['page' => '__page__']) }}"
            data-page-names="{{ json_encode($pageNames, JSON_HEX_APOS | JSON_HEX_QUOT) }}"
            aria-label="{{ __('Navigatie door :title', ['title' => $title]) }}"
            class="flex flex-col gap-1"
        ></nav>
    </aside>

    <div class="relative min-h-0 w-full flex-1 overflow-hidden bg-white">
        <div
            data-pdf-viewer
            data-pdf-url="{{ $pdfUrl }}"
            data-watermark-name="{{ auth()->user()->name }}"
            class="absolute inset-0 overflow-y-auto scroll-smooth bg-white"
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