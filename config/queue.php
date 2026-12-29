<?php

declare(strict_types=1);

return [
    'default' => (string) env('QUEUE_CONNECTION', 'database'),
    'connections' => [
        'sync' => [
            'driver' => 'sync',
        ],
        'database' => [
            'driver' => 'database',
            'connection' => null,
            'table' => 'jobs',
            'queue' => 'default',
            'worker_timeout' => 60,
            'retry_after' => 90,
            'after_commit' => true,
        ],
    ],
    'batching' => [
        'database' => 'pgsql',
        'table' => 'job_batches',
    ],
    'failed' => [
        'driver' => 'database-uuids',
        'database' => 'pgsql',
        'table' => 'failed_jobs',
    ],
];
