# Operations

## Trello polling

Poll Trello actions for a sprint board:

```
php artisan trello:poll-sprint {sprintId}
```

Reset cursor and re-poll (use when actions seem stuck):

```
php artisan trello:poll-sprint {sprintId} --reset-cursor
```

## Wallboard

The wallboard now uses Livewire polling to refresh data without full page reloads.
Burndown data uses daily-latest snapshots (cached for 30 days).

Config:
- `config/wallboard.php` -> `burndown.daily_series` and `burndown.daily_cache_days`

## Snapshot caching

Daily burndown series is cached and invalidated when a new snapshot is taken.

## Rollups

Build rollups:

```
php artisan rollups:build {sprintId} --granularity=day
php artisan rollups:build {sprintId} --granularity=hour
```

Build for recent sprints:

```
php artisan rollups:build --granularity=day --recent=4
php artisan rollups:build --granularity=hour --recent=2
```

Prune old rollups and actions:

```
php artisan rollups:prune --keep-hourly=2 --keep-actions=4
```

## Sprint board custom fields

Configured by name (handles boards that do not include all fields):
- `config/trello_sync.php` -> `sprint_board.estimate_field_names`
- `config/trello_sync.php` -> `sprint_board.custom_field_names`
