<x-layouts::app :title="__('App-gebruik')">
    <main class="mx-auto w-full max-w-6xl p-4 sm:p-6">
        <div class="mb-6">
            <flux:heading size="xl">{{ __('App-gebruik') }}</flux:heading>
            <flux:subheading>{{ __('Bekijk het aantal geslaagde logins per dag. Iedere login telt mee.') }}</flux:subheading>
        </div>

        <section class="mb-6 rounded-xl border border-zinc-200 bg-zinc-50 p-4 sm:p-5" aria-labelledby="usage-period-heading">
            <div class="mb-3">
                <h2 id="usage-period-heading" class="text-sm font-semibold text-zinc-900">{{ __('Toon gegevens voor') }}</h2>
                <p class="mt-1 text-sm text-zinc-500">{{ __('Kies een periode of stel zelf het aantal jaren in.') }}</p>
            </div>

            <nav aria-label="{{ __('Kies een periode') }}" class="flex flex-wrap gap-2">
                @foreach ([
                    'all' => __('Alles'),
                    'week' => __('Deze week'),
                    'month' => __('Deze maand'),
                ] as $option => $label)
                    <a
                        href="{{ route('admin.usage', ['period' => $option]) }}"
                        @if ($period === $option) aria-current="page" @endif
                        class="rounded-lg border px-3 py-2 text-sm font-medium transition {{ $period === $option ? 'border-blue-700 bg-blue-700 text-white' : 'border-zinc-300 bg-white text-zinc-700 hover:border-zinc-400 hover:bg-zinc-100' }}"
                    >{{ $label }}</a>
                @endforeach
                <a
                    href="{{ route('admin.usage', ['years' => $years]) }}"
                    @if ($period === 'custom') aria-current="page" @endif
                    class="rounded-lg border px-3 py-2 text-sm font-medium transition {{ $period === 'custom' ? 'border-blue-700 bg-blue-700 text-white' : 'border-zinc-300 bg-white text-zinc-700 hover:border-zinc-400 hover:bg-zinc-100' }}"
                >{{ __('Aangepast') }}</a>
            </nav>

            @if ($period === 'custom')
                <form method="GET" action="{{ route('admin.usage') }}" class="mt-4 flex flex-wrap items-center gap-2">
                    <label for="years" class="text-sm font-medium text-zinc-700">{{ __('Afgelopen') }}</label>
                    <input
                        id="years"
                        name="years"
                        type="number"
                        min="1"
                        max="100"
                        step="1"
                        value="{{ $years }}"
                        required
                        class="w-20 rounded-lg border-zinc-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                    <span class="text-sm text-zinc-700">{{ __('jaar') }}</span>
                    <button
                        type="submit"
                        class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white transition hover:bg-blue-700"
                    >{{ __('Toon') }}</button>
                </form>
            @endif
        </section>

        <section aria-label="{{ __('Totalen voor :period', ['period' => $periodLabel]) }}">
            <article class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-zinc-600">{{ __('Geslaagde logins') }}</p>
                <p class="mt-2 text-3xl font-semibold tracking-tight text-zinc-900">{{ number_format($totalLogins) }}</p>
            </article>
        </section>

        <section class="mt-6 rounded-xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6">
            <div class="mb-5">
                <h2 class="text-lg font-semibold text-zinc-900">{{ __('Logins per periode') }}</h2>
                <p class="text-sm text-zinc-500">{{ $periodLabel }}</p>
            </div>

            <div class="overflow-x-auto">
                <svg
                    class="min-w-[700px] w-full"
                    viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}"
                    role="img"
                    aria-label="{{ __('Grafiek met :count geslaagde logins', ['count' => $totalLogins]) }}"
                >
                    @for ($tick = 0; $tick <= 4; $tick++)
                        @php
                            $y = $plotBottom - $tick * $plotHeight / 4;
                            $value = (int) round($maxValue * $tick / 4);
                        @endphp
                        <line x1="{{ $plotLeft }}" y1="{{ $y }}" x2="{{ $plotRight }}" y2="{{ $y }}" stroke="#e4e4e7" />
                        <text x="{{ $plotLeft - 12 }}" y="{{ $y + 4 }}" text-anchor="end" fill="#71717a" font-size="12">{{ $value }}</text>
                    @endfor

                    @if (count($points) > 0)
                        <polyline points="{{ $usageLine }}" fill="none" stroke="#16a34a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />

                        @foreach ($points as $point)
                            @php
                                $tooltipY = max(8, $point['login_y'] - 50);
                            @endphp
                            <g class="group">
                                <circle
                                    cx="{{ $point['x'] }}"
                                    cy="{{ $point['login_y'] }}"
                                    r="6"
                                    fill="#16a34a"
                                />
                                <g class="pointer-events-none opacity-0 transition-opacity group-hover:opacity-100">
                                    <rect
                                        x="{{ $point['x'] - 28 }}"
                                        y="{{ $tooltipY }}"
                                        width="56"
                                        height="40"
                                        rx="7"
                                        fill="#fff"
                                        stroke="#d4d4d8"
                                    />
                                    <path
                                        d="M {{ $point['x'] - 7 }} {{ $tooltipY + 39 }} L {{ $point['x'] }} {{ $tooltipY + 47 }} L {{ $point['x'] + 7 }} {{ $tooltipY + 39 }} Z"
                                        fill="#fff"
                                        stroke="#d4d4d8"
                                        stroke-linejoin="round"
                                    />
                                    <line
                                        x1="{{ $point['x'] - 6 }}"
                                        y1="{{ $tooltipY + 40 }}"
                                        x2="{{ $point['x'] + 6 }}"
                                        y2="{{ $tooltipY + 40 }}"
                                        stroke="#fff"
                                        stroke-width="3"
                                    />
                                    <text
                                        x="{{ $point['x'] }}"
                                        y="{{ $tooltipY + 26 }}"
                                        text-anchor="middle"
                                        fill="#18181b"
                                        font-size="16"
                                        font-weight="600"
                                        style="user-select: none"
                                    >{{ number_format($point['logins']) }}</text>
                                </g>
                            </g>
                        @endforeach

                        @foreach ($labelIndexes as $index)
                            <text
                                x="{{ $points[$index]['x'] }}"
                                y="{{ $plotBottom + 24 }}"
                                text-anchor="middle"
                                fill="#71717a"
                                font-size="12"
                            >{{ $points[$index]['label'] }}</text>
                        @endforeach
                    @endif
                </svg>
            </div>

        </section>

    </main>
</x-layouts::app>
