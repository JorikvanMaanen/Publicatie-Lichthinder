<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsageAnalyticsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'period' => ['sometimes', Rule::in(['week', 'month', 'year', 'two_years', 'all'])],
            'years' => ['sometimes', 'required', 'integer', 'min:1', 'max:100'],
        ]);

        $years = $validated['years'] ?? null;
        $period = $years === null ? ($validated['period'] ?? 'week') : 'custom';
        $today = CarbonImmutable::today();
        $firstRecordedDate = DB::table('daily_usage_statistics')->min('date');

        [$start, $end, $groupByMonth] = match ($period) {
            'week' => [$today->startOfWeek(), $today->endOfWeek(), false],
            'month' => [$today->startOfMonth(), $today, false],
            'year' => [$today->startOfYear(), $today, true],
            'two_years' => [$today->subYears(2)->startOfMonth(), $today, true],
            'custom' => [$today->subYears((int) $years)->startOfMonth(), $today, true],
            'all' => [
                $firstRecordedDate
                    ? CarbonImmutable::parse($firstRecordedDate)->startOfMonth()
                    : $today->startOfMonth(),
                $today,
                true,
            ],
        };

        $dailyStatistics = DB::table('daily_usage_statistics')
            ->whereBetween('date', [$start->toDateString(), $today->toDateString()])
            ->get(['date', 'login_count']);

        $buckets = [];
        $cursor = $groupByMonth ? $start->startOfMonth() : $start;
        $lastBucket = $groupByMonth ? $today->startOfMonth() : $end;

        while ($cursor <= $lastBucket) {
            $key = $groupByMonth ? $cursor->format('Y-m') : $cursor->toDateString();
            $buckets[$key] = [
                'label' => $groupByMonth ? $cursor->format('m/Y') : $cursor->format('d/m'),
                'logins' => 0,
            ];
            $cursor = $groupByMonth ? $cursor->addMonth() : $cursor->addDay();
        }

        foreach ($dailyStatistics as $row) {
            $date = CarbonImmutable::parse($row->date);
            $key = $groupByMonth ? $date->format('Y-m') : $date->toDateString();

            if (isset($buckets[$key])) {
                $buckets[$key]['logins'] += (int) $row->login_count;
            }
        }

        $totalLogins = array_sum(array_column($buckets, 'logins'));
        $maxRecordedValue = max(0, ...array_column($buckets, 'logins'));
        $maxValue = max(4, (int) (ceil($maxRecordedValue / 4) * 4));

        $chartWidth = 900;
        $chartHeight = 360;
        $plotLeft = 64;
        $plotRight = 884;
        $plotTop = 60;
        $plotBottom = 300;
        $plotWidth = $plotRight - $plotLeft;
        $plotHeight = $plotBottom - $plotTop;
        $bucketCount = count($buckets);
        $points = [];

        foreach (array_values($buckets) as $index => $bucket) {
            $x = $bucketCount === 1
                ? $plotLeft + $plotWidth / 2
                : $plotLeft + $index * $plotWidth / ($bucketCount - 1);
            $points[] = [
                'x' => $x,
                'login_y' => $plotBottom - $bucket['logins'] / $maxValue * $plotHeight,
                ...$bucket,
            ];
        }

        $labelIndexes = $bucketCount <= 7
            ? range(0, max(0, $bucketCount - 1))
            : array_unique(array_map(
                fn (int $index): int => (int) round($index * ($bucketCount - 1) / 5),
                range(0, 5),
            ));

        return view('admin.usage', [
            'period' => $period,
            'periodLabel' => $period === 'custom'
                ? __('Afgelopen :count jaar', ['count' => $years])
                : match ($period) {
                    'week' => __('Deze week'),
                    'month' => __('Deze maand'),
                    'year' => __('Dit jaar'),
                    'two_years' => __('Afgelopen 2 jaar'),
                    'all' => __('Alles'),
                },
            'years' => $years ?? 5,
            'points' => $points,
            'labelIndexes' => $labelIndexes,
            'maxValue' => $maxValue,
            'totalLogins' => $totalLogins,
            'chartWidth' => $chartWidth,
            'chartHeight' => $chartHeight,
            'plotLeft' => $plotLeft,
            'plotRight' => $plotRight,
            'plotTop' => $plotTop,
            'plotBottom' => $plotBottom,
            'plotHeight' => $plotHeight,
            'usageLine' => collect($points)->map(fn (array $point): string => $point['x'].','.$point['login_y'])->implode(' '),
        ]);
    }
}
