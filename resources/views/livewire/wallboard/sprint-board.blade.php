<div wire:poll.{{ $refreshSeconds }}s="refreshData">
    @include('wallboard.partials.header', ['syncStatus' => $syncStatus, 'lastRefreshAt' => $lastRefreshAt])

    @php
        $endTotals = $summary['end_totals'] ?? null;
        $hasEnd = $summary['has_end_snapshot'] ?? false;
        $latestPointData = $latestPoint ?? [];
        $rollover = $summary['rollover'] ?? ['cards_count' => 0, 'points' => 0];
    @endphp

    <div class="row">
        <div style="display:flex; flex-direction:column; gap:16px;">
            @include('wallboard.partials.burndown-card')
        </div>
    </div>
    <div class="footerRow">
        <div style="margin: auto">
            @php($revision = config('app.revision') ?: 'dev')
            @php($releasedAt = config('app.released_at'))
            <div class="badge headerMetaBadge">
                Rev: {{ \Illuminate\Support\Str::limit($revision, 12, '') }}
                @if($releasedAt)
                    <span style="margin-left:6px;">
                    Published: {{ \Illuminate\Support\Carbon::parse($releasedAt)->format('m-d H:i') }}
                </span>
                @endif
            </div>
        </div>
    </div>
</div>
