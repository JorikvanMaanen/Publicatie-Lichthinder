<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ActivitySeeder extends Seeder
{
    /**
     * Seed daily aggregates displayed on the app-usage page.
     */
    public function run(): void
    {
        $startDate = CarbonImmutable::today()->subDays(364);
        $statistics = [];

        for ($day = 0; $day < 365; $day++) {
            $date = $startDate->addDays($day);
            $loginCount = 3 + (($day * 7) % 12) + ($date->isWeekend() ? 0 : 4);

            $statistics[] = [
                'date' => $date->toDateString(),
                'login_count' => $loginCount,
                'usage_count' => ($loginCount * 2) + ($day % 5),
            ];
        }

        foreach (array_chunk($statistics, 100) as $chunk) {
            DB::table('daily_usage_statistics')->upsert(
                $chunk,
                ['date'],
                ['login_count', 'usage_count'],
            );
        }
    }
}
