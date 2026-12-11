<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class AppLogger
{
    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    public static function errorFromThrowable(Throwable $throwable, array $context = []): void
    {
        self::write('error', $throwable->getMessage(), $context + [
            'exception_class' => $throwable::class,
            'file' => $throwable->getFile(),
            'line' => $throwable->getLine(),
            'trace' => $throwable->getTraceAsString(),
        ]);
    }

    private static function write(string $level, string $message, array $context = []): void
    {
        $path = base_path('storage/logs/application.log');
        $directory = dirname($path);

        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $payload = [
            'request_id' => RequestContext::requestId(),
            'path' => $_SERVER['REQUEST_URI'] ?? null,
            'method' => $_SERVER['REQUEST_METHOD'] ?? null,
        ] + $context;

        $line = sprintf(
            "[%s] %s: %s | %s%s",
            date('Y-m-d H:i:s'),
            strtoupper($level),
            $message,
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            PHP_EOL
        );

        @file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
    }
}
