<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class UsageTracker
{
    public function recordUsage(): void
    {
        $date = now()->toDateString();

        DB::table('daily_usage_statistics')->insertOrIgnore([
            'date' => $date,
            'usage_count' => 0,
        ]);

        DB::table('daily_usage_statistics')
            ->where('date', $date)
            ->increment('usage_count');
    }

    public function recordLogin(): void
    {
        $date = now()->toDateString();

        DB::table('daily_usage_statistics')->insertOrIgnore([
            'date' => $date,
            'usage_count' => 0,
            'login_count' => 0,
        ]);

        DB::table('daily_usage_statistics')
            ->where('date', $date)
            ->increment('login_count');
    }
}
