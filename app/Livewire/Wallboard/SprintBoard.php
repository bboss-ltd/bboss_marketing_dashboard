<?php

namespace App\Livewire\Wallboard;

use App\Domains\Wallboard\Actions\BuildWallboardViewDataAction;
use App\Domains\Wallboard\Actions\SyncWallboardAction;
use App\Models\Sprint;
use Livewire\Component;

class SprintBoard extends Component
{
    public Sprint $sprint;

    /**
     * @var array<int, string>
     */
    public array $types = [];

    /**
     * @var array<string, mixed>
     */
    public array $summary = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $series = [];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $latestPoint = null;

    public int $refreshSeconds = 60;

    public string $syncStatus = '';

    public string $lastRefreshAt = '';

    /**
     * @param  array<int, string>  $types
     */
    public function mount(Sprint $sprint, array $types = []): void
    {
        $this->sprint = $sprint;
        $this->types = $types;
        $this->loadData();
    }

    public function refreshData(): void
    {
        $this->loadData();
    }

    public function manualSync(): void
    {
        $sync = app(SyncWallboardAction::class);
        $sync->run($this->sprint);

        $this->syncStatus = 'Sync complete.';
        $this->loadData();
    }

    public function render()
    {
        return view('livewire.wallboard.sprint-board');
    }

    private function loadData(): void
    {
        $builder = app(BuildWallboardViewDataAction::class);
        $data = $builder->run($this->sprint, $this->types);

        $this->summary = $data['summary'] ?? [];
        $this->series = ($data['series'] ?? collect())->values()->all();
        $this->latestPoint = $data['latestPoint'] ?? null;
        $this->refreshSeconds = (int) ($data['refreshSeconds'] ?? 60);
        $this->lastRefreshAt = now()->toIso8601String();

        $this->dispatch('wallboard-data', data: $this->payload());
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'series' => $this->series,
            'refreshSeconds' => $this->refreshSeconds,
            'latestPoint' => $this->latestPoint,
            'sprint' => [
                'id' => $this->sprint->id,
                'starts_at' => optional($this->sprint->starts_at)?->toIso8601String(),
                'ends_at' => optional($this->sprint->ends_at)?->toIso8601String(),
                'closed_at' => optional($this->sprint->closed_at)?->toIso8601String(),
            ],
            'cfg' => config('wallboard.burndown', []),
        ];
    }
}
