<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">Watermerk</flux:heading>

    <x-settings.layout :wide="true" heading="Watermerk" subheading="Bepaal hoe het watermerk op elke PDF eruitziet. Dit geldt voor alle gebruikers.">
        <form wire:submit="save" data-watermark-form class="flex w-full flex-col-reverse gap-6 sm:flex-row">
            <div class="flex flex-1 flex-col gap-5">
                @foreach ([
                    'opacity' => ['Zichtbaarheid', 'Hoe goed het watermerk te zien is.', 5, 60, '%', 'Vaag', 'Duidelijk'],
                    'size' => ['Grootte', 'De grootte van de tekst.', 50, 200, '%', 'Klein', 'Groot'],
                    'density' => ['Hoeveelheid', 'Hoe dicht de regels op elkaar staan.', 50, 200, '%', 'Weinig', 'Veel'],
                    'color' => ['Kleur', 'Helemaal links is grijs, daarna loop je door de kleuren.', 0, 360, '', 'Grijs', 'Kleur'],
                    'angle' => ['Uitlijning', 'De hoek van de tekst; 0° is recht.', -90, 90, '°', 'Omlaag', 'Omhoog'],
                ] as $field => [$label, $help, $min, $max, $unit, $minLabel, $maxLabel])
                    <div class="flex flex-col gap-1">
                        <label for="watermark-{{ $field }}" class="flex items-center justify-between text-sm font-medium">
                            <span>{{ $label }}</span>
                            <span
                                data-watermark-value="{{ $field }}"
                                @class([
                                    'rounded-md bg-zinc-100 px-2 py-0.5 text-xs tabular-nums text-zinc-700',
                                    'border-s-[14px] border-[var(--swatch,#333)]' => $field === 'color',
                                ])
                                @if ($field === 'color') style="--swatch: {{ $color > 0 ? "hsl($color 70% 35%)" : '#333' }}" @endif
                            >{{ $field === 'color' ? ($color > 0 ? 'Kleur' : 'Grijs') : $this->$field.$unit }}</span>
                        </label>
                        <p class="text-xs text-zinc-500">{{ $help }}</p>
                        <input
                            id="watermark-{{ $field }}"
                            type="range"
                            min="{{ $min }}"
                            max="{{ $max }}"
                            step="1"
                            wire:model="{{ $field }}"
                            data-watermark-setting="{{ $field }}"
                            data-unit="{{ $unit }}"
                            data-default="{{ \App\Services\WatermarkSettings::DEFAULTS[$field] }}"
                            @class([
                                'w-full accent-zinc-900',
                                'h-2 cursor-pointer appearance-none rounded-full' => $field === 'color',
                            ])
                            @if ($field === 'color')
                                style="background: linear-gradient(to right, #333 0%, #333 2%, hsl(0 70% 35%), hsl(60 70% 35%), hsl(120 70% 35%), hsl(180 70% 35%), hsl(240 70% 35%), hsl(300 70% 35%), hsl(360 70% 35%))"
                            @endif
                        >
                        <div class="flex justify-between text-xs text-zinc-500">
                            <span>{{ $minLabel }}</span>
                            <span>{{ $maxLabel }}</span>
                        </div>
                        @error($field)
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach

                <div class="flex items-center gap-3">
                    <flux:button variant="primary" type="submit">Opslaan</flux:button>
                    <flux:button type="button" data-watermark-reset>Standaard</flux:button>
                </div>
            </div>

            <div wire:ignore class="flex shrink-0 flex-col items-center gap-2 sm:sticky sm:top-4 sm:self-start">
                <p class="text-sm font-medium">Voorbeeld</p>
                <canvas
                    data-watermark-preview
                    data-watermark-name="{{ auth()->user()->name }}"
                    width="1000"
                    height="1414"
                    aria-label="Voorbeeld van het watermerk"
                    class="w-full max-w-80 rounded border border-zinc-300 bg-white shadow-md sm:w-80"
                ></canvas>
                <p class="max-w-80 text-center text-xs text-zinc-500">Zo ziet een pagina eruit. Pas na Opslaan geldt het voor alle PDF's.</p>
            </div>
        </form>
    </x-settings.layout>
</section>
