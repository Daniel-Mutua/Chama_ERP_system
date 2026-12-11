<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function boot(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $savePath = trim((string) config('app.session_save_path', ''));

            if ($savePath !== '') {
                if (!is_dir($savePath) && !mkdir($savePath, 0775, true) && !is_dir($savePath)) {
                    throw new \RuntimeException('Unable to create the configured session storage directory.');
                }

                if (!is_writable($savePath)) {
                    throw new \RuntimeException('The configured session storage directory is not writable.');
                }

                session_save_path($savePath);
            }

            session_name((string) config('app.session_name', 'chama_app_session'));

            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'secure' => (bool) config('app.session_secure', false) || request_scheme() === 'https',
                'path' => '/',
            ]);

            session_start();
        }

        $_SESSION['_flash'] ??= ['current' => [], 'next' => []];
        $_SESSION['_old_input'] ??= [];

        if (is_live_sync_request()) {
            return;
        }

        $_SESSION['_flash']['current'] = $_SESSION['_flash']['next'] ?? [];
        $_SESSION['_flash']['next'] = [];

        $_SESSION['_old_input'] = $_SESSION['_old_input_next'] ?? [];
        unset($_SESSION['_old_input_next']);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash']['next'][$key] = $value;
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash']['current'][$key] ?? $default;
    }

    public static function flashInput(array $input): void
    {
        $_SESSION['_old_input_next'] = $input;
    }

    public static function old(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_old_input'][$key] ?? $default;
    }
}
