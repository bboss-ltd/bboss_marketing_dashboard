<?php

namespace App\Domains\Reporting\Actions;

use App\Models\Sprint;
use App\Models\SprintRollup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class BuildSprintRollupsAction
{
    /**
     * @param  array<int, string>  $types
     */
    public function run(
        Sprint $sprint,
        string $granularity = 'day',
        ?Carbon $from = null,
        ?Carbon $to = null,
        array $types = ['ad_hoc', 'end']
    ): int {
        $granularity = $granularity === 'hour' ? 'hour' : 'day';

        $bucketExpr = $this->bucketExpression($granularity);
        $bucketSelect = $this->bucketSelect($granularity);

        $latestPerBucket = DB::table('sprint_snapshots')
            ->selectRaw("{$bucketExpr} as bucket_at, MAX(taken_at) as max_taken_at")
            ->where('sprint_id', $sprint->id)
            ->whereIn('type', $types)
            ->groupBy(DB::raw($bucketExpr));

        if ($from) {
            $latestPerBucket->where('taken_at', '>=', $from);
        }
        if ($to) {
            $latestPerBucket->where('taken_at', '<=', $to);
        }

        $snapshots = DB::table('sprint_snapshots as ss')
            ->joinSub($latestPerBucket, 'b', function ($join) use ($bucketExpr) {
                $join->on(DB::raw($bucketExpr), '=', 'b.bucket_at')
                    ->on('ss.taken_at', '=', 'b.max_taken_at');
            })
            ->where('ss.sprint_id', $sprint->id)
            ->whereIn('ss.type', $types)
            ->orderBy('ss.taken_at')
            ->select('ss.id', 'ss.taken_at')
            ->selectRaw($bucketSelect)
            ->get();

        $count = 0;
        $prevCards = null;

        foreach ($snapshots as $row) {
            $snapshotId = (int) $row->id;
            $bucketAt = Carbon::parse($row->bucket_at);

            $agg = DB::table('sprint_snapshot_cards')
                ->where('sprint_snapshot_id', $snapshotId)
                ->selectRaw('
                    COALESCE(SUM(COALESCE(estimate_points,0)),0) as scope_points,
                    COALESCE(SUM(CASE WHEN is_done = 1 THEN COALESCE(estimate_points,0) ELSE 0 END),0) as done_points
                ')
                ->first();

            $scope = (int) ($agg->scope_points ?? 0);
            $done = (int) ($agg->done_points ?? 0);
            $remaining = max(0, $scope - $done);

            $cards = $this->snapshotCardMap($snapshotId);
            $added = 0;
            $removed = 0;
            $estimateDelta = 0;

            if (is_array($prevCards)) {
                $currentIds = array_keys($cards);
                $prevIds = array_keys($prevCards);

                $added = count(array_diff($currentIds, $prevIds));
                $removed = count(array_diff($prevIds, $currentIds));

                foreach (array_intersect($currentIds, $prevIds) as $cardId) {
                    $estimateDelta += abs((int) $cards[$cardId] - (int) $prevCards[$cardId]);
                }
            }

            SprintRollup::updateOrCreate(
                [
                    'sprint_id' => $sprint->id,
                    'granularity' => $granularity,
                    'bucket_at' => $bucketAt,
                ],
                [
                    'scope_points' => $scope,
                    'done_points' => $done,
                    'remaining_points' => $remaining,
                    'cards_added' => $added,
                    'cards_removed' => $removed,
                    'estimate_delta' => $estimateDelta,
                ]
            );

            $prevCards = $cards;
            $count++;
        }

        return $count;
    }

    private function snapshotCardMap(int $snapshotId): array
    {
        $rows = DB::table('sprint_snapshot_cards')
            ->where('sprint_snapshot_id', $snapshotId)
            ->select('card_id', 'estimate_points')
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->card_id] = (int) ($r->estimate_points ?? 0);
        }

        return $out;
    }

    private function bucketExpression(string $granularity): string
    {
        $driver = DB::getDriverName();

        if ($granularity === 'hour') {
            return match ($driver) {
                'sqlite' => "strftime('%Y-%m-%d %H:00:00', taken_at)",
                default => "DATE_FORMAT(taken_at, '%Y-%m-%d %H:00:00')",
            };
        }

        return match ($driver) {
            'sqlite' => "DATE(taken_at)",
            default => "DATE(taken_at)",
        };
    }

    private function bucketSelect(string $granularity): string
    {
        $driver = DB::getDriverName();

        if ($granularity === 'hour') {
            return match ($driver) {
                'sqlite' => "strftime('%Y-%m-%d %H:00:00', ss.taken_at) as bucket_at",
                default => "DATE_FORMAT(ss.taken_at, '%Y-%m-%d %H:00:00') as bucket_at",
            };
        }

        return match ($driver) {
            'sqlite' => "DATE(ss.taken_at) as bucket_at",
            default => "DATE(ss.taken_at) as bucket_at",
        };
    }
}
