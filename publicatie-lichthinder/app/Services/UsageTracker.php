<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class UsageTracker
{
    public function recordUsage(): void
    {
        DB::table('daily_usage_statistics')->upsert(
            ['date' => now()->toDateString(), 'usage_count' => 1],
            ['date'],
            ['usage_count' => DB::raw('usage_count + 1')],
        );
    }

    public function recordLogin(): void
    {
        DB::table('daily_usage_statistics')->upsert(
            ['date' => now()->toDateString(), 'login_count' => 1],
            ['date'],
            ['login_count' => DB::raw('login_count + 1')],
        );
    }
}
