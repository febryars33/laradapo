<?php

declare(strict_types=1);

return [
    'host' => env('DAPODIK_HOST', 'http://localhost:5774'),

    'token' => env('DAPODIK_TOKEN', ''),

    'npsn' => env('DAPODIK_NPSN', ''),

    'timeout' => (int) env('DAPODIK_TIMEOUT', 30),

    'prefix' => env('DAPODIK_TABLE_PREFIX', 'dapodik_'),

    'queue' => env('DAPODIK_QUEUE', 'default'),

    'chunk' => (int) env('DAPODIK_CHUNK', 250),
];
