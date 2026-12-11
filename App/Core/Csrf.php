<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (!Session::has('_csrf_token')) {
            Session::put('_csrf_token', bin2hex(random_bytes(32)));
        }

        return (string) Session::get('_csrf_token');
    }

    public static function validate(?string $token): bool
    {
        $current = (string) Session::get('_csrf_token', '');

        return $current !== '' && $token !== null && hash_equals($current, $token);
    }
}
