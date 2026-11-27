<x-layouts::app :title="$pdfDocument ? 'PDF bewerken' : 'PDF toevoegen'">
    <div class="nsvv-panel mx-auto w-full max-w-2xl rounded-xl p-6 lg:p-8">
        <a
            href="{{ route('home') }}"
            wire:navigate
            class="mb-6 inline-flex items-center gap-2 text-sm text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white"
        >
            <span aria-hidden="true">&larr;</span>
            Terug naar Home
        </a>

        <h1 class="mb-6 text-2xl font-semibold">{{ $pdfDocument ? 'PDF bewerken' : 'PDF toevoegen' }}</h1>
        <x-auth-session-status class="mb-4" :status="session('status')" />
        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ $pdfDocument ? route('pdfs.update', $pdfDocument) : route('pdfs.store') }}"
            method="POST"
            enctype="multipart/form-data"
            data-pdf-upload-form
            class="flex flex-col gap-6"
        >
            @csrf
            @if ($pdfDocument)
                @method('PUT')
            @endif

            <div class="flex flex-col gap-2">
                <label for="name" class="text-sm font-medium">Naam</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name', $pdfDocument?->name) }}"
                    required
                    maxlength="255"
                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30"
                >
                @error('name')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="pdf" class="text-sm font-medium">
                    {{ $pdfDocument ? 'PDF-bestand vervangen (optioneel)' : 'PDF-bestand' }}
                </label>
                <input
                    id="pdf"
                    name="pdf"
                    type="file"
                    accept="application/pdf,.pdf"
                    @required(! $pdfDocument)
                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-700 shadow-sm file:mr-4 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700"
                >
                @if ($pdfDocument)
                    <p class="text-sm text-zinc-600">Laat dit veld leeg om het huidige PDF-bestand te behouden.</p>
                @endif
                <label for="cover" class="mt-2 text-sm font-medium">voorpagina kiezen (optioneel)</label>
                <div class="flex items-center gap-2">
                    <input
                        id="cover"
                        name="cover"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="min-w-0 flex-1 rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-700 shadow-sm file:mr-4 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700"
                    >
                    @if ($pdfDocument?->thumbnail_path)
                        <button
                            type="submit"
                            form="remove-thumbnail-form"
                            class="shrink-0 rounded-lg border border-zinc-300 bg-zinc-100 px-3 py-2 text-sm font-medium text-zinc-800 hover:bg-zinc-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent"
                        >
                            Voorpagina verwijderen
                        </button>
                    @endif
                </div>
                @if ($pdfDocument?->thumbnail_path)
                    <p class="text-sm text-zinc-600">Huidige voorpagina:</p>
                    <img
                        src="{{ route('pdfs.thumbnail', $pdfDocument) }}"
                        alt="Huidige voorpagina van {{ $pdfDocument->name }}"
                        class="max-h-48 w-fit rounded border border-zinc-200 object-contain"
                    >
                @endif
                <input id="thumbnail" name="thumbnail" type="file" accept="image/png" class="hidden">
                <p
                    data-thumbnail-status
                    data-empty-message="{{ __('De voorpagina wordt automatisch uit de eerste PDF-pagina gemaakt als je geen eigen afbeelding kiest.') }}"
                    data-loading-message="{{ __('PDF wordt gecontroleerd en voorpagina wordt gemaakt...') }}"
                    data-ready-message="{{ __('PDF is klaar. Pagina’s een naam geven kan hieronder.') }}"
                    data-cover-ready-message="{{ __('PDF is klaar. Je eigen voorpagina wordt gebruikt.') }}"
                    data-cover-resize-error-message="{{ __('De voorpagina kon niet automatisch worden verkleind. Kies een kleinere afbeelding.') }}"
                    data-existing-ready-message="{{ __('Bestaande PDF geladen. Je kunt de paginanamen aanpassen.') }}"
                    data-preview-error-message="{{ __('PDF is geselecteerd, maar automatisch pagina’s uitlezen is niet gelukt. Je kunt de PDF nog steeds uploaden; kies eventueel zelf een voorpagina.') }}"
                    aria-live="polite"
                    class="text-sm text-zinc-600"
                >
                    {{ __('De voorpagina wordt automatisch uit de eerste PDF-pagina gemaakt als je geen eigen afbeelding kiest.') }}
                </p>
                @error('pdf')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('cover')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('thumbnail')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div
                class="flex flex-col gap-2"
                data-page-names-container
                data-initial-page-names="{{ json_encode(old('page_names', $pdfDocument?->page_names ?? []), JSON_HEX_APOS | JSON_HEX_QUOT) }}"
                data-existing-pdf-url="{{ $pdfDocument ? route('pdfs.file', $pdfDocument) : '' }}"
            >
                <h2 class="text-sm font-medium">Namen van de pagina’s (optioneel)</h2>
                <p class="text-sm text-zinc-600">Kies eerst een PDF om per pagina een naam in te vullen. Laat een veld leeg om het standaardnummer te gebruiken.</p>
                <div data-page-names class="flex flex-col gap-3"></div>
                @error('page_names')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('page_names.*')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button
                type="submit"
                class="w-fit rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-900"
            >
                {{ $pdfDocument ? 'Wijzigingen opslaan' : 'PDF toevoegen' }}
            </button>
        </form>

        @if ($pdfDocument)
            @if ($pdfDocument->thumbnail_path)
                <form
                    id="remove-thumbnail-form"
                    method="POST"
                    action="{{ route('pdfs.thumbnail.destroy', $pdfDocument) }}"
                    onsubmit="return confirm('Weet je zeker dat je de voorpagina wilt verwijderen?')"
                    class="hidden"
                >
                    @csrf
                    @method('DELETE')
                </form>
            @endif

            <div class="mt-8 flex flex-col gap-3 border-t border-zinc-200 pt-6">
                <form
                    method="POST"
                    action="{{ route('pdfs.destroy', $pdfDocument) }}"
                    onsubmit="return confirm('Weet je zeker dat je dit volledige PDF-document wilt verwijderen? Dit kan niet ongedaan worden gemaakt.')"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="rounded-lg border border-red-300 bg-red-50 px-4 py-2 text-sm font-medium text-red-800 hover:bg-red-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-700"
                    >
                        Document verwijderen
                    </button>
                </form>
            </div>
        @endif
    </div>
</x-layouts::app>