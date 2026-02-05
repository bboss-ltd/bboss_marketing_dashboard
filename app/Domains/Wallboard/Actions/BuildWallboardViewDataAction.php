<?php

namespace App\Domains\Wallboard\Actions;

use App\Domains\Reporting\Queries\BurndownSeriesQuery;
use App\Domains\Reporting\Queries\SprintSummaryQuery;
use App\Models\Sprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class BuildWallboardViewDataAction
{
    public function __construct(
        private SprintSummaryQuery $summaryQuery,
        private BurndownSeriesQuery $burndownQuery,
    ) {}

    /**
     * @param  array<int, string>  $types
     * @return array<string, mixed>
     */
    public function run(Sprint $sprint, array $types): array
    {
        $summary = $this->summaryQuery->run($sprint);
        $granularity = config('wallboard.burndown.daily_series', true) ? 'daily' : 'snapshot';
        $series = $this->burndownQuery->run($sprint, $types, $granularity);
        $latestPoint = $series->last();

  //      dd('here', $summary, $series, $latestPoint);
//
//        try {
//            $summaryDays = (int) ($utilCfg['summary_days'] ?? 7);
//            $debugUtil = (bool) ($utilCfg['debug'] ?? false);
//
//            [$summaryStart, $summaryEnd] = $this->lastWorkingDaysRange($summaryDays);
//
//            $dayStart = now()->startOfDay();
//            $dayEnd = now();
//
//        } catch (Throwable $e) {
//            $utilisationSummary = [
//                'total_percent' => null,
//                'per_machine' => [],
//                'range' => null,
//                'per_machine_range' => null,
//            ];
//            Log::warning('FourJaw utilisation fetch failed', [
//                'sprint_id' => $sprint->id,
//                'error' => $e->getMessage(),
//            ]);
//        }

        return [
            'sprint' => $sprint,
            'summary' => $summary,
            'series' => $series->values(),
            'latestPoint' => $latestPoint,
            'refreshSeconds' => 60,
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function lastWorkingDaysRange(int $days): array
    {
        if ($days <= 0) {
            $days = 7;
        }
        $workingDays = config('wallboard.burndown.working_days', [1, 2, 3, 4, 5]);
        $workingDays = array_map('intval', is_array($workingDays) ? $workingDays : []);

        $cursor = now()->subDay()->startOfDay();
        while (! in_array($cursor->isoWeekday(), $workingDays, true)) {
            $cursor->subDay();
        }

        $endDay = $cursor->copy();
        $count = 1;

        while ($count < $days) {
            $cursor->subDay();
            if (! in_array($cursor->isoWeekday(), $workingDays, true)) {
                continue;
            }
            $count++;
        }

        $start = $cursor->copy()->startOfDay();
        $end = $endDay->copy()->endOfDay();

        return [$start, $end];
    }
}
