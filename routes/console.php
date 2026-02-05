<?php

use App\Domains\Sprints\Actions\DetectAndCloseSprintAction;
use App\Domains\Sprints\Actions\ReconcileSprintBoardStateAction;
use App\Domains\Sprints\Actions\TakeSprintSnapshotAction;
use App\Domains\TrelloSync\Actions\PollBoardActionsAction;
use App\Models\Sprint;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    Sprint::query()
        ->whereNull('closed_at')
        ->each(function ($sprint) {
            app(PollBoardActionsAction::class)->run($sprint);
            app(DetectAndCloseSprintAction::class)->run($sprint);
            app(ReconcileSprintBoardStateAction::class)->run($sprint);
        });
})->everyFiveMinutes();

Schedule::call(function () {
    if (! config('trello_sync.take_ad_hoc_snapshots')) {
        return;
    }

    Sprint::query()
        ->whereNull('closed_at')
        ->each(function ($sprint) {
            app(TakeSprintSnapshotAction::class)->run($sprint, 'ad_hoc', 'scheduled');
        });
})->hourly();

Schedule::command('rollups:build --granularity=hour --recent=2')
    ->hourlyAt(10);

Schedule::command('rollups:build --granularity=day --recent=4')
    ->dailyAt('02:10');

Schedule::command('rollups:prune --keep-hourly=2 --keep-actions=4')
    ->dailyAt('03:10');
