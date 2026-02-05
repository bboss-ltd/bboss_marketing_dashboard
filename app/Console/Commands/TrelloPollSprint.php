<?php

namespace App\Console\Commands;

use App\Domains\TrelloSync\Actions\PollBoardActionsAction;
use App\Models\BoardSyncCursor;
use App\Models\Sprint;
use Illuminate\Console\Command;

class TrelloPollSprint extends Command
{
    protected $signature = 'trello:poll-sprint {sprintId} {--reset-cursor : Reset the Trello action cursor before polling}';
    protected $description = 'Poll Trello board actions for a sprint and store them locally';

    public function handle(PollBoardActionsAction $action): int
    {
        $sprint = Sprint::findOrFail((int) $this->argument('sprintId'));

        if ($this->option('reset-cursor')) {
            BoardSyncCursor::where('trello_board_id', $sprint->trello_board_id)
                ->update(['last_action_occurred_at' => null, 'last_action_id' => null]);
            $this->info('Reset Trello action cursor.');
        }

        $action->run($sprint);
        $this->info('Polled board actions.');
        return self::SUCCESS;
    }
}
