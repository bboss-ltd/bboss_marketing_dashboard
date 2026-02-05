<?php

return [
    'ip_allowlist' => array_values(array_filter(array_map('trim', explode(',', env('WALLBOARD_IP_ALLOWLIST', ''))))),
    'basic_auth_enabled' => env('WALLBOARD_BASIC_AUTH_ENABLED', false),
    'basic_auth_user' => env('WALLBOARD_BASIC_AUTH_USER', 'wallboard'),
    'basic_auth_pass' => env('WALLBOARD_BASIC_AUTH_PASS', ''),
    'management' => [
        'ip_allowlist_enabled' => env('WALLBOARD_MANAGEMENT_IP_ALLOWLIST_ENABLED', false),
        'ip_allowlist' => array_values(array_filter(array_map('trim', explode(',', env('WALLBOARD_MANAGEMENT_IP_ALLOWLIST', ''))))),
    ],

    'burndown' => [
        // Working days in ISO format: 1=Mon ... 7=Sun
        // Mon–Fri (weekends plateau)
        'working_days' => [1, 2, 3, 4, 5],

        // Whether to build a DAILY series (recommended). If false, plots snapshot points only.
        'daily_series' => true,

        // Cache daily rollups for N days (0 disables caching).
        'daily_cache_days' => 30,

        // Snapshot types used for cached daily rollups.
        'cache_types' => ['ad_hoc', 'end'],

        // Gridlines
        'grid' => [
            'enabled' => true,
            'y_ticks' => 5,          // horizontal grid count
            'x_week_lines' => true,  // vertical weekly markers
        ],

        // Tooltip on hover
        'tooltip' => [
            'enabled' => true,
        ],
    ],

    'display' => [
        'mode' => 'percent',
        'percent_basis' => 'current_scope',
        'show_raw_numbers' => false,
        'percent_decimals' => 0,
    ],

    'pagination' => [
        'options' => [5, 10, 25, 50, 100],
        'default' => 25
    ]

];
