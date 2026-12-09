<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap/app.php';

use App\Services\DarajaClient;

try {
    $credential = (new DarajaClient())->resolveSecurityCredential();
    echo $credential . PHP_EOL;
} catch (Throwable $throwable) {
    fwrite(STDERR, $throwable->getMessage() . PHP_EOL);
    exit(1);
}
