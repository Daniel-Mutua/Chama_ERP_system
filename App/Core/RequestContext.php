<?php

declare(strict_types=1);

namespace App\Core;

final class RequestContext
{
    private static ?string $requestId = null;

    public static function boot(): void
    {
        if (self::$requestId !== null) {
            return;
        }

        $header = trim((string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? ''));
        self::$requestId = $header !== '' ? $header : bin2hex(random_bytes(12));
    }

    public static function requestId(): string
    {
        self::boot();

        return (string) self::$requestId;
    }

    public static function ipAddress(): ?string
    {
        $forwarded = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));

        if ($forwarded !== '') {
            return trim(explode(',', $forwarded)[0]);
        }

        $remote = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

        return $remote !== '' ? $remote : null;
    }
}
