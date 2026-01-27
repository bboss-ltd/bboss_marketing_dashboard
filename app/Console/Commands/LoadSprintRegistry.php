<?php

namespace App\Console\Commands;

use App\Services\Trello\TrelloClient;
use Illuminate\Console\Command;
use RuntimeException;

class LoadSprintRegistry extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'trello:load-sprint-registry';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //$trello = app(TrelloClient::class);
        $registryBoardId = config('trello_sync.registry.board_id');
        if ($registryBoardId === '') {
            throw new RuntimeException('Missing trello_sync.registry_board_id config.');
        }

       //  dd('rb', $registryBoardId);
        $sprintCards = $trello->get("/boards/{$registryBoardId}/cards");

        dd($sprintCards);


    }
}
