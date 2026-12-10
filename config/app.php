<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'Chama Management'),
    'env' => env('APP_ENV', 'local'),
    'debug' => filter_var(
        env('APP_DEBUG', env('APP_ENV', 'local') === 'production' ? 'false' : 'true'),
        FILTER_VALIDATE_BOOL
    ),
    'url' => resolved_app_url((string) env('APP_URL', '')),
    'session_name' => env('SESSION_NAME', 'chama_app_session'),
    'session_secure' => filter_var(
        env('SESSION_SECURE', env('APP_ENV', 'local') === 'production' ? 'true' : 'false'),
        FILTER_VALIDATE_BOOL
    ),
    'session_save_path' => env('SESSION_SAVE_PATH', ''),
    'csp_enabled' => filter_var(
        env('CSP_ENABLED', env('APP_ENV', 'local') === 'production' ? 'true' : 'false'),
        FILTER_VALIDATE_BOOL
    ),
    'owner_console_port' => (int) env('OWNER_CONSOLE_PORT', 8765),
    'timezone' => 'Africa/Nairobi',
];
