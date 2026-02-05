<?php

namespace App\Console\Commands;

use App\Models\BoardSyncCursor;
use App\Models\Sprint;
use App\Models\SprintRollup;
use App\Models\TrelloAction;
use Illuminate\Console\Command;

class PruneRollupsAndActions extends Command
{
    protected $signature = 'rollups:prune
        {--keep-hourly=2 : Keep hourly rollups for last N sprints}
        {--keep-actions=4 : Keep Trello actions for last N sprints}';

    protected $description = 'Prune old hourly rollups and Trello actions based on sprint retention.';

    public function handle(): int
    {
        $keepHourly = (int) $this->option('keep-hourly');
        $keepActions = (int) $this->option('keep-actions');

        $recentHourlySprints = Sprint::query()->orderByDesc('starts_at')->take($keepHourly)->pluck('id');
        $recentActionSprints = Sprint::query()->orderByDesc('starts_at')->take($keepActions)->pluck('trello_board_id');

        $rollupDeleted = SprintRollup::query()
            ->where('granularity', 'hour')
            ->whereNotIn('sprint_id', $recentHourlySprints)
            ->delete();

        $actionDeleted = TrelloAction::query()
            ->whereNotIn('trello_board_id', $recentActionSprints)
            ->delete();

        $cursorDeleted = BoardSyncCursor::query()
            ->whereNotIn('trello_board_id', $recentActionSprints)
            ->delete();

        $this->info("Pruned hourly rollups: {$rollupDeleted}");
        $this->info("Pruned Trello actions: {$actionDeleted}");
        $this->info("Pruned board cursors: {$cursorDeleted}");

        return self::SUCCESS;
    }
}
