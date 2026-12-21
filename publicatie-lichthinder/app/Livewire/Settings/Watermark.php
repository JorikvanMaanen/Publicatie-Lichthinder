<?php

namespace App\Livewire\Settings;

use App\Services\WatermarkSettings;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Watermerk')]
class Watermark extends Component
{
    public int $opacity = 24;

    public int $size = 100;

    public int $density = 100;

    public int $color = 0;

    public int $angle = 30;

    public function mount(): void
    {
        $this->fill(WatermarkSettings::get());
    }

    public function save(): void
    {
        $validated = $this->validate([
            'opacity' => ['required', 'integer', 'min:5', 'max:60'],
            'size' => ['required', 'integer', 'min:50', 'max:200'],
            'density' => ['required', 'integer', 'min:50', 'max:200'],
            'color' => ['required', 'integer', 'min:0', 'max:360'],
            'angle' => ['required', 'integer', 'min:-90', 'max:90'],
        ]);

        WatermarkSettings::save($validated);

        Flux::toast(variant: 'success', text: 'Watermerk opgeslagen.');
    }
}
