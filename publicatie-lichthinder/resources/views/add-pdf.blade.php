<x-layouts::app :title="__('PDF toevoegen')">
    <div class="mx-auto w-full max-w-2xl p-6 lg:p-8">
        <a
            href="{{ route('home') }}"
            wire:navigate
            class="mb-6 inline-flex items-center gap-2 text-sm text-zinc-600 hover:text-zinc-900 dark:text-zinc-300 dark:hover:text-white"
        >
            <span aria-hidden="true">&larr;</span>
            Terug naar Home
        </a>

        <h1 class="mb-6 text-2xl font-semibold">PDF toevoegen</h1>

        <form action="{{ route('pdfs.store') }}" method="POST" enctype="multipart/form-data" data-pdf-upload-form class="flex flex-col gap-6">
            @csrf

            <div class="flex flex-col gap-2">
                <label for="name" class="text-sm font-medium">Naam</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    maxlength="255"
                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-zinc-900 shadow-sm focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30"
                >
                @error('name')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-2">
                <label for="pdf" class="text-sm font-medium">PDF-bestand</label>
                <input
                    id="pdf"
                    name="pdf"
                    type="file"
                    accept="application/pdf,.pdf"
                    required
                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-700 shadow-sm file:mr-4 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700"
                >
                <label for="cover" class="mt-2 text-sm font-medium">voorpagina kiezen (optioneel)</label>
                <input
                    id="cover"
                    name="cover"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                    class="w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-700 shadow-sm file:mr-4 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium file:text-zinc-700"
                >
                <input id="thumbnail" name="thumbnail" type="file" accept="image/png" class="hidden">
                <p
                    data-thumbnail-status
                    data-empty-message="{{ __('De voorpagina wordt automatisch uit de eerste PDF-pagina gemaakt als je geen eigen afbeelding kiest.') }}"
                    data-loading-message="{{ __('PDF wordt gecontroleerd en voorpagina wordt gemaakt...') }}"
                    data-ready-message="{{ __('PDF is klaar. Pagina’s een naam geven kan hieronder.') }}"
                    data-cover-ready-message="{{ __('PDF is klaar. Je eigen voorpagina wordt gebruikt.') }}"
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

            <div class="flex flex-col gap-2" data-page-names-container data-initial-page-names="{{ json_encode(old('page_names', []), JSON_HEX_APOS | JSON_HEX_QUOT) }}">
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
                PDF toevoegen
            </button>
        </form>
    </div>
</x-layouts::app>