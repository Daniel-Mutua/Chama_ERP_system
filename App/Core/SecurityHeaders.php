<?php

declare(strict_types=1);

namespace App\Core;

final class SecurityHeaders
{
    public static function apply(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('X-Frame-Options: SAMEORIGIN');
        header('Permissions-Policy: camera=(), geolocation=(), microphone=(), payment=()');

        if (config('app.csp_enabled', false)) {
            header(
                "Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; "
                . "frame-ancestors 'self'; object-src 'none'; img-src 'self' data: blob:; "
                . "font-src 'self' https://fonts.gstatic.com; "
                . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; "
                . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; connect-src 'self'; "
                . "frame-src 'self'; manifest-src 'self'"
            );
        }

        if (request_scheme() === 'https') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}
