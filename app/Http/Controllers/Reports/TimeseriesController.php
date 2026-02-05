<?php

namespace App\Http\Controllers\Reports;

use App\Domains\Reporting\Actions\BuildSprintRollupsAction;
use App\Http\Controllers\Controller;
use App\Models\Sprint;
use App\Models\SprintRollup;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class TimeseriesController extends Controller
{
    public function index(Request $request, BuildSprintRollupsAction $builder)
    {
        $sprints = Sprint::query()->orderByDesc('starts_at')->get();

        $sprintId = (int) $request->query('sprint_id', 0);
        $metricsInput = $request->query('metric', ['remaining_points']);
        $metrics = is_array($metricsInput) ? $metricsInput : [$metricsInput];
        $allowedMetrics = [
            'scope_points',
            'done_points',
            'remaining_points',
            'cards_added',
            'cards_removed',
            'estimate_delta',
        ];
        $metrics = array_values(array_intersect($metrics, $allowedMetrics));
        if (empty($metrics)) {
            $metrics = ['remaining_points'];
        }
        $granularity = $request->query('granularity', 'day') === 'hour' ? 'hour' : 'day';
        $from = $request->query('from');
        $to = $request->query('to');
        $refresh = $request->boolean('refresh');

        $data = collect();
        $meta = [
            'metrics' => $metrics,
            'granularity' => $granularity,
            'from' => $from,
            'to' => $to,
        ];

        if ($sprintId > 0) {
            $sprint = Sprint::find($sprintId);
            if ($sprint) {
                $fromCarbon = $from ? Carbon::parse($from) : null;
                $toCarbon = $to ? Carbon::parse($to) : null;

                $cacheKey = $this->cacheKey($sprintId, $metrics, $granularity, $from, $to);
                $ttlDays = 7;

                if ($refresh) {
                    Cache::forget($cacheKey);
                    $builder->run($sprint, $granularity, $fromCarbon, $toCarbon);
                }

                $data = Cache::remember($cacheKey, now()->addDays($ttlDays), function () use ($sprintId, $metrics, $granularity, $fromCarbon, $toCarbon) {
                    $query = SprintRollup::query()
                        ->where('sprint_id', $sprintId)
                        ->where('granularity', $granularity)
                        ->orderBy('bucket_at');

                    if ($fromCarbon) {
                        $query->where('bucket_at', '>=', $fromCarbon);
                    }
                    if ($toCarbon) {
                        $query->where('bucket_at', '<=', $toCarbon);
                    }

                    return $query->get(array_merge(['bucket_at'], $metrics));
                });
            }
        }

        return view('reports.timeseries', [
            'sprints' => $sprints,
            'data' => $data,
            'meta' => $meta,
        ]);
    }

    private function cacheKey(int $sprintId, array $metrics, string $granularity, ?string $from, ?string $to): string
    {
        sort($metrics);
        $raw = implode('|', [
            $sprintId,
            implode(',', $metrics),
            $granularity,
            $from ?: '',
            $to ?: '',
        ]);

        return 'report:timeseries:'.md5($raw);
    }
}
