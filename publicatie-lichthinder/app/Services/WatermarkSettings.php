<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * The watermark settings for every PDF viewer, kept in a small JSON file on the private disk.
 */
class WatermarkSettings
{
    /** Color 0 is grey; 1-360 is a hue. Angle is in degrees, rising to the right. */
    public const DEFAULTS = ['opacity' => 24, 'size' => 100, 'density' => 100, 'color' => 0, 'angle' => 30];

    private const PATH = 'watermark-settings.json';

    /**
     * @return array{opacity: int, size: int, density: int, color: int, angle: int}
     */
    public static function get(): array
    {
        $stored = json_decode((string) Storage::disk('local')->get(self::PATH), true);
        $settings = self::DEFAULTS;

        foreach (array_keys(self::DEFAULTS) as $key) {
            if (is_array($stored) && is_int($stored[$key] ?? null)) {
                $settings[$key] = $stored[$key];
            }
        }

        return $settings;
    }

    /**
     * @param  array{opacity: int, size: int, density: int, color: int, angle: int}  $settings
     */
    public static function save(array $settings): void
    {
        Storage::disk('local')->put(self::PATH, json_encode($settings, JSON_THROW_ON_ERROR));
    }
}
