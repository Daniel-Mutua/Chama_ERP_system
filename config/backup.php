<?php

declare(strict_types=1);

return [
    'enabled' => filter_var(env('DATABASE_BACKUPS_ENABLED', 'true'), FILTER_VALIDATE_BOOL),
    'path' => base_path(env('DATABASE_BACKUP_PATH', 'storage/backups/database')),
    'keep' => max(1, (int) env('DATABASE_BACKUP_KEEP', '20')),
    'latest_sql' => 'latest.sql',
    'latest_json' => 'latest.json',
];
