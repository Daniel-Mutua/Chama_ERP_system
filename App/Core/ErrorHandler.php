<?php

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $throwable): void {
            self::report($throwable);

            if (PHP_SAPI === 'cli') {
                $stderr = defined('STDERR') ? \STDERR : fopen('php://stderr', 'wb');
                fwrite($stderr, 'Unhandled exception [' . RequestContext::requestId() . ']: ' . $throwable->getMessage() . PHP_EOL);
                exit(1);
            }

            if (self::expectsJson()) {
                Response::json([
                    'message' => 'An unexpected server error occurred. Please try again.',
                    'request_id' => RequestContext::requestId(),
                ], 500);
            }

            Response::abort(500, 'An unexpected server error occurred. Reference: ' . RequestContext::requestId());
        });

        register_shutdown_function(static function (): void {
            $error = error_get_last();

            if ($error === null || !in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE], true)) {
                return;
            }

            AppLogger::error('Fatal shutdown error: ' . ($error['message'] ?? 'Unknown fatal error'), [
                'file' => $error['file'] ?? null,
                'line' => $error['line'] ?? null,
            ]);
        });
    }

    public static function report(Throwable $throwable, array $context = []): void
    {
        AppLogger::errorFromThrowable($throwable, $context + [
            'user_id' => Auth::id(),
            'chama_id' => Auth::activeChamaId(),
            'ip_address' => RequestContext::ipAddress(),
        ]);
    }

    private static function expectsJson(): bool
    {
        $accept = strtolower(trim((string) ($_SERVER['HTTP_ACCEPT'] ?? '')));
        $path = trim(strip_app_base_path(parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'), '/');

        return str_starts_with($path, 'api') || str_contains($accept, 'application/json');
    }
}
