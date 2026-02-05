<?php

namespace App\Domains\Reporting\Queries;

use App\Models\Sprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class BurndownSeriesQuery
{
    /**
     * @return Collection<int, array{taken_at:string, scope_points:int, done_points:int, remaining_points:int, last_snapshot_at?:string, last_snapshot_type?:string}>
     */
    public function run(
        Sprint $sprint,
        array $types = ['ad_hoc', 'end'],
        string $granularity = 'snapshot' // snapshot|daily
    ): Collection {
        if ($granularity === 'daily') {
            return $this->runDailyLatest($sprint, $types);
        }

        return $this->runBySnapshot($sprint, $types);
    }

    /**
     * @return Collection<int, array{taken_at:string, scope_points:int, done_points:int, remaining_points:int}>
     */
    private function runBySnapshot(Sprint $sprint, array $types): Collection
    {
        $query = DB::table('sprint_snapshots as ss')
            ->join('sprint_snapshot_cards as ssc', 'ssc.sprint_snapshot_id', '=', 'ss.id')
            ->where('ss.sprint_id', $sprint->id)
            ->whereIn('ss.type', $types)
            ->groupBy('ss.id', 'ss.taken_at')
            ->orderBy('ss.taken_at')
            ->select('ss.taken_at')
            ->selectRaw('COALESCE(SUM(COALESCE(ssc.estimate_points,0)),0) as scope_points')
            ->selectRaw('COALESCE(SUM(CASE WHEN ssc.is_done = 1 THEN COALESCE(ssc.estimate_points,0) ELSE 0 END),0) as done_points');

        $rows = $query->get();

        return collect($rows)->map(function ($r) {
            $scope = (int) $r->scope_points;
            $done = (int) $r->done_points;
            $remaining = max(0, $scope - $done);

            return [
                'taken_at' => Carbon::parse($r->taken_at)->toIso8601String(),
                'scope_points' => $scope,
                'done_points' => $done,
                'remaining_points' => $remaining,
            ];
        });
    }

    /**
     * Returns the latest snapshot per day for a sprint.
     *
     * @return Collection<int, array{taken_at:string, scope_points:int, done_points:int, remaining_points:int, last_snapshot_at:string, last_snapshot_type:string}>
     */
    private function runDailyLatest(Sprint $sprint, array $types): Collection
    {
        $cacheDays = (int) config('wallboard.burndown.daily_cache_days', 30);
        $cacheKey = self::dailyCacheKey($sprint->id, $types);

        if ($cacheDays > 0) {
            $cached = Cache::get($cacheKey);
            if ($cached instanceof Collection) {
                return $cached;
            }
            if (is_array($cached)) {
                return collect($cached);
            }
        }

        $latestPerDay = DB::table('sprint_snapshots')
            ->selectRaw('DATE(taken_at) as day, MAX(taken_at) as max_taken_at')
            ->where('sprint_id', $sprint->id)
            ->whereIn('type', $types)
            ->groupBy(DB::raw('DATE(taken_at)'));

        $rows = DB::table('sprint_snapshots as ss')
            ->joinSub($latestPerDay, 'd', function ($join) {
                $join->on(DB::raw('DATE(ss.taken_at)'), '=', 'd.day')
                    ->on('ss.taken_at', '=', 'd.max_taken_at');
            })
            ->join('sprint_snapshot_cards as ssc', 'ssc.sprint_snapshot_id', '=', 'ss.id')
            ->where('ss.sprint_id', $sprint->id)
            ->whereIn('ss.type', $types)
            ->groupBy('d.day', 'ss.taken_at', 'ss.type')
            ->orderBy('d.day')
            ->select('d.day', 'ss.taken_at', 'ss.type')
            ->selectRaw('COALESCE(SUM(COALESCE(ssc.estimate_points,0)),0) as scope_points')
            ->selectRaw('COALESCE(SUM(CASE WHEN ssc.is_done = 1 THEN COALESCE(ssc.estimate_points,0) ELSE 0 END),0) as done_points')
            ->get();

        $series = collect($rows)->map(function ($r) {
            $scope = (int) $r->scope_points;
            $done = (int) $r->done_points;
            $remaining = max(0, $scope - $done);
            $takenAt = Carbon::parse($r->day)->toIso8601String();
            $lastSnap = Carbon::parse($r->taken_at)->toIso8601String();

            return [
                'taken_at' => $takenAt,
                'scope_points' => $scope,
                'done_points' => $done,
                'remaining_points' => $remaining,
                'last_snapshot_at' => $lastSnap,
                'last_snapshot_type' => $r->type ?? null,
            ];
        });

        if ($cacheDays > 0) {
            Cache::put($cacheKey, $series, now()->addDays($cacheDays));
        }

        return $series;
    }

    public static function dailyCacheKey(int $sprintId, array $types): string
    {
        $types = array_values(array_filter(array_map('strval', $types)));
        sort($types);
        $hash = md5(implode('|', $types));

        return "wallboard:burndown:daily:sprint:{$sprintId}:types:{$hash}";
    }
}
