<?php

namespace App\Console\Commands;

use App\Domains\Reporting\Actions\BuildSprintRollupsAction;
use App\Models\Sprint;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class BuildSprintRollups extends Command
{
    protected $signature = 'rollups:build
        {sprintId? : Sprint id to build}
        {--granularity=day : day|hour}
        {--from= : Start datetime (Y-m-d or Y-m-d H:i:s)}
        {--to= : End datetime (Y-m-d or Y-m-d H:i:s)}
        {--recent= : Build for most recent N sprints}';

    protected $description = 'Build sprint rollups from snapshots (hour/day).';

    public function handle(BuildSprintRollupsAction $builder): int
    {
        $granularity = $this->option('granularity') === 'hour' ? 'hour' : 'day';
        $from = $this->option('from') ? Carbon::parse($this->option('from')) : null;
        $to = $this->option('to') ? Carbon::parse($this->option('to')) : null;
        $recent = $this->option('recent') ? (int) $this->option('recent') : null;

        $sprints = collect();
        if ($this->argument('sprintId')) {
            $sprints = collect([Sprint::findOrFail((int) $this->argument('sprintId'))]);
        } elseif ($recent) {
            $sprints = Sprint::query()->orderByDesc('starts_at')->take($recent)->get();
        } else {
            $this->error('Provide a sprintId or --recent');
            return self::INVALID;
        }

        $total = 0;
        foreach ($sprints as $sprint) {
            $count = $builder->run($sprint, $granularity, $from, $to);
            $this->info("Built {$count} {$granularity} rollups for sprint {$sprint->id}.");
            $total += $count;
        }

        $this->info("Total rollups built: {$total}");
        return self::SUCCESS;
    }
}
