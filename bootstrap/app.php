<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Env;
use App\Core\ErrorHandler;
use App\Core\RequestContext;
use App\Core\SecurityHeaders;
use App\Core\Session;

define('BASE_PATH', __DIR__ . '/..');

require BASE_PATH . '/app/Core/helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativePath = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = BASE_PATH . '/app/' . $relativePath . '.php';

    if (is_file($file)) {
        require $file;
    }
});

Env::load(base_path('.env'));
Config::bootstrap();
date_default_timezone_set(config('app.timezone', 'Africa/Nairobi'));
ErrorHandler::register();
SecurityHeaders::apply();
Session::boot();
RequestContext::boot();
