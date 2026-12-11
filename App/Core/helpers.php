<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Csrf;
use App\Core\RequestContext;
use App\Core\Session;

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $base = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);

        return $path === '' ? $base : $base . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR . '/');
    }
}

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $environmentValue = getenv($key);

        return $_ENV[$key] ?? $_SERVER[$key] ?? ($environmentValue !== false ? $environmentValue : $default);
    }
}

if (!function_exists('config')) {
    function config(?string $key = null, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('view_path')) {
    function view_path(string $path = ''): string
    {
        return base_path('resources/views' . ($path ? '/' . ltrim($path, '/') : ''));
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $cleanPath = trim($path, '/');

        // Existing views pass paths beginning with "assets/". Keeping that
        // convention lets the app use public/ as its document root in cloud
        // hosts without requiring a broad view rewrite.
        if ($cleanPath === 'assets') {
            return url('assets');
        }

        if (str_starts_with($cleanPath, 'assets/')) {
            $cleanPath = substr($cleanPath, strlen('assets/'));
        }

        return url('assets/' . $cleanPath);
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $cleanPath = trim($path, '/');
        $basePath = app_base_path();

        if ($cleanPath === '') {
            return $basePath !== '' ? $basePath : '/';
        }

        return ($basePath !== '' ? $basePath : '') . '/' . $cleanPath;
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        $base = rtrim((string) config('app.url', resolved_app_url((string) env('APP_URL', ''))), '/');
        $cleanPath = trim($path, '/');

        return $cleanPath === '' ? $base : $base . '/' . $cleanPath;
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('method_field')) {
    function method_field(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
    }
}

if (!function_exists('generate_idempotency_key')) {
    function generate_idempotency_key(): string
    {
        return bin2hex(random_bytes(16));
    }
}

if (!function_exists('idempotency_field')) {
    function idempotency_field(string $field = 'idempotency_key'): string
    {
        $existing = trim((string) old($field, ''));
        $value = $existing !== '' ? $existing : generate_idempotency_key();

        return '<input type="hidden" name="' . e($field) . '" value="' . e($value) . '">';
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        return Session::old($key, $default);
    }
}

if (!function_exists('flash')) {
    function flash(string $key, mixed $default = null): mixed
    {
        return Session::getFlash($key, $default);
    }
}

if (!function_exists('request_id')) {
    function request_id(): string
    {
        return RequestContext::requestId();
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('is_owner_console_request')) {
    function is_owner_console_request(): bool
    {
        $expectedPort = (string) config('app.owner_console_port', 8765);
        $serverPort = trim((string) ($_SERVER['SERVER_PORT'] ?? ''));
        $host = strtolower(trim((string) parse_url('http://' . request_host(), PHP_URL_HOST)));
        $remoteAddress = strtolower(trim((string) ($_SERVER['REMOTE_ADDR'] ?? '')));
        $localHosts = ['127.0.0.1', '::1', 'localhost'];

        return $serverPort === $expectedPort
            && in_array($host, $localHosts, true)
            && ($remoteAddress === '' || in_array($remoteAddress, ['127.0.0.1', '::1'], true));
    }
}

if (!function_exists('current_member')) {
    function current_member(): ?array
    {
        return Auth::member();
    }
}

if (!function_exists('active_chama')) {
    function active_chama(): ?array
    {
        return Auth::activeChama();
    }
}

if (!function_exists('is_active_route')) {
    function is_active_route(string $path): bool
    {
        $requestPath = current_path();
        $path = trim($path, '/');

        return $requestPath === $path || str_starts_with($requestPath, $path . '/');
    }
}

if (!function_exists('current_path')) {
    function current_path(): string
    {
        return trim(strip_app_base_path(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
    }
}

if (!function_exists('format_money')) {
    function format_money(float|int|string|null $amount): string
    {
        return 'KES ' . number_format((float) $amount, 2);
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $format = 'd M Y'): string
    {
        if ($date === null || $date === '') {
            return '-';
        }

        return date($format, strtotime($date));
    }
}

if (!function_exists('negative_value_class')) {
    function negative_value_class(float|int|string|null $amount, string $class = 'text-negative'): string
    {
        return (float) $amount < 0 ? $class : '';
    }
}

if (!function_exists('material_icon')) {
    function material_icon(string $name, string $class = '', bool $decorative = true): string
    {
        $paths = [
            'dashboard' => [
                'M19 5v2h-4V5h4M9 5v6H5V5h4m10 8v6h-4v-6h4M9 17v2H5v-2h4M21 3h-8v6h8V3zM11 3H3v10h8V3zm10 8h-8v10h8V11zm-10 4H3v6h8v-6z',
            ],
            'groups' => [
                'M4 13c1.1 0 2-.9 2-2s-.9-2-2-2s-2 .9-2 2s.9 2 2 2zm1.13 1.1c-.37-.06-.74-.1-1.13-.1c-.99 0-1.93.21-2.78.58A2.01 2.01 0 0 0 0 16.43V18h4.5v-1.61c0-.83.23-1.61.63-2.29zM20 13c1.1 0 2-.9 2-2s-.9-2-2-2s-2 .9-2 2s.9 2 2 2zm4 3.43c0-.81-.48-1.53-1.22-1.85A6.95 6.95 0 0 0 20 14c-.39 0-.76.04-1.13.1c.4.68.63 1.46.63 2.29V18H24v-1.57zm-7.76-2.78c-1.17-.52-2.61-.9-4.24-.9c-1.63 0-3.07.39-4.24.9A2.988 2.988 0 0 0 6 16.39V18h12v-1.61c0-1.18-.68-2.26-1.76-2.74zM8.07 16c.09-.23.13-.39.91-.69c.97-.38 1.99-.56 3.02-.56s2.05.18 3.02.56c.77.3.81.46.91.69H8.07zM12 8c.55 0 1 .45 1 1s-.45 1-1 1s-1-.45-1-1s.45-1 1-1m0-2c-1.66 0-3 1.34-3 3s1.34 3 3 3s3-1.34 3-3s-1.34-3-3-3z',
            ],
            'settings' => [
                'M19.43 12.98c.04-.32.07-.64.07-.98c0-.34-.03-.66-.07-.98l2.11-1.65c.19-.15.24-.42.12-.64l-2-3.46a.5.5 0 0 0-.61-.22l-2.49 1c-.52-.4-1.08-.73-1.69-.98l-.38-2.65A.488.488 0 0 0 14 2h-4c-.25 0-.46.18-.49.42l-.38 2.65c-.61.25-1.17.59-1.69.98l-2.49-1a.566.566 0 0 0-.18-.03c-.17 0-.34.09-.43.25l-2 3.46c-.13.22-.07.49.12.64l2.11 1.65c-.04.32-.07.65-.07.98c0 .33.03.66.07.98l-2.11 1.65c-.19.15-.24.42-.12.64l2 3.46a.5.5 0 0 0 .61.22l2.49-1c.52.4 1.08.73 1.69.98l.38 2.65c.03.24.24.42.49.42h4c.25 0 .46-.18.49-.42l.38-2.65c.61-.25 1.17-.59 1.69-.98l2.49 1c.06.02.12.03.18.03c.17 0 .34-.09.43-.25l2-3.46c.12-.22.07-.49-.12-.64l-2.11-1.65zm-1.98-1.71c.04.31.05.52.05.73c0 .21-.02.43-.05.73l-.14 1.13l.89.7l1.08.84l-.7 1.21l-1.27-.51l-1.04-.42l-.9.68c-.43.32-.84.56-1.25.73l-1.06.43l-.16 1.13l-.2 1.35h-1.4l-.19-1.35l-.16-1.13l-1.06-.43c-.43-.18-.83-.41-1.23-.71l-.91-.7l-1.06.43l-1.27.51l-.7-1.21l1.08-.84l.89-.7l-.14-1.13c-.03-.31-.05-.54-.05-.74s.02-.43.05-.73l.14-1.13l-.89-.7l-1.08-.84l.7-1.21l1.27.51l1.04.42l.9-.68c.43-.32.84-.56 1.25-.73l1.06-.43l.16-1.13l.2-1.35h1.39l.19 1.35l.16 1.13l1.06.43c.43.18.83.41 1.23.71l.91.7l1.06-.43l1.27-.51l.7 1.21l-1.07.85l-.89.7l.14 1.13zM12 8c-2.21 0-4 1.79-4 4s1.79 4 4 4s4-1.79 4-4s-1.79-4-4-4zm0 6c-1.1 0-2-.9-2-2s.9-2 2-2s2 .9 2 2s-.9 2-2 2z',
            ],
            'payments' => [
                'M19 14V6c0-1.1-.9-2-2-2H3c-1.1 0-2 .9-2 2v8c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zm-2 0H3V6h14v8zm-7-7c-1.66 0-3 1.34-3 3s1.34 3 3 3s3-1.34 3-3s-1.34-3-3-3zm13 0v11c0 1.1-.9 2-2 2H4v-2h17V7h2z',
            ],
            'account_balance' => [
                'M6.5 10h-2v7h2v-7zm6 0h-2v7h2v-7zm8.5 9H2v2h19v-2zm-2.5-9h-2v7h2v-7zm-7-6.74L16.71 6H6.29l5.21-2.74m0-2.26L2 6v2h19V6l-9.5-5z',
            ],
            'receipt_long' => [
                'M19.5 3.5L18 2l-1.5 1.5L15 2l-1.5 1.5L12 2l-1.5 1.5L9 2L7.5 3.5L6 2v14H3v3c0 1.66 1.34 3 3 3h12c1.66 0 3-1.34 3-3V2l-1.5 1.5zM15 20H6c-.55 0-1-.45-1-1v-1h10v2zm4-1c0 .55-.45 1-1 1s-1-.45-1-1v-3H8V5h11v14z',
                'M9 7h6v2H9zm7 0h2v2h-2zm-7 3h6v2H9zm7 0h2v2h-2z',
            ],
            'analytics' => [
                'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14z',
                'M7 12h2v5H7zm8-5h2v10h-2zm-4 7h2v3h-2zm0-4h2v2h-2z',
            ],
            'balance' => [
                'M13 7.83c.85-.3 1.53-.98 1.83-1.83H18l-3 7c0 1.66 1.57 3 3.5 3s3.5-1.34 3.5-3l-3-7h2V4h-6.17c-.41-1.17-1.52-2-2.83-2s-2.42.83-2.83 2H3v2h2l-3 7c0 1.66 1.57 3 3.5 3S9 14.66 9 13L6 6h3.17c.3.85.98 1.53 1.83 1.83V19H2v2h20v-2h-9V7.83zM20.37 13h-3.74l1.87-4.36L20.37 13zm-13 0H3.63L5.5 8.64L7.37 13zM12 6c-.55 0-1-.45-1-1s.45-1 1-1s1 .45 1 1s-.45 1-1 1z',
            ],
            'verified' => [
                'M12 1L3 5v6c0 5.55 3.84 10.74 9 12c5.16-1.26 9-6.45 9-12V5l-9-4zm-1 15.5l-4-4l1.41-1.41L11 13.67l5.59-5.59L18 9.5l-7 7z',
            ],
            'backup' => [
                'M20 6h-8.17l-2-2H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm0 12H4V6h5l2 2h9v10z',
                'M13 10v3.17l1.59-1.58L16 13l-4 4l-4-4l1.41-1.41L11 13.17V10h2z',
            ],
            'smartphone' => [
                'M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z',
            ],
            'diversity_3' => [
                'M6.32 13.01c.96.02 1.85.5 2.45 1.34A3.961 3.961 0 0 0 12 16c1.29 0 2.5-.62 3.23-1.66c.6-.84 1.49-1.32 2.45-1.34c-.72-1.22-3.6-2-5.68-2c-2.07 0-4.96.78-5.68 2.01zM4 13c1.66 0 3-1.34 3-3S5.66 7 4 7s-3 1.34-3 3s1.34 3 3 3zm16 0c1.66 0 3-1.34 3-3s-1.34-3-3-3s-3 1.34-3 3s1.34 3 3 3zm-8-3c1.66 0 3-1.34 3-3s-1.34-3-3-3s-3 1.34-3 3s1.34 3 3 3z',
                'M21 14h-3.27c-.77 0-1.35.45-1.68.92c-.04.06-1.36 2.08-4.05 2.08c-1.43 0-3.03-.64-4.05-2.08c-.39-.55-1-.92-1.68-.92H3c-1.1 0-2 .9-2 2v4h7v-2.26c1.15.8 2.54 1.26 4 1.26s2.85-.46 4-1.26V20h7v-4c0-1.1-.9-2-2-2z',
            ],
            'menu' => [
                'M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z',
            ],
            'close' => [
                'M19 6.41L17.59 5L12 10.59L6.41 5L5 6.41L10.59 12L5 17.59L6.41 19L12 13.41L17.59 19L19 17.59L13.41 12L19 6.41z',
            ],
            'add_circle' => [
                'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10s10-4.48 10-10S17.52 2 12 2zm5 11h-4v4h-2v-4H7v-2h4V7h2v4h4v2z',
            ],
            'notifications' => [
                'M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2zm-2 1H8v-6c0-2.48 1.51-4.5 4-4.5s4 2.02 4 4.5v6z',
            ],
            'expand_more' => [
                'M16.59 8.59L12 13.17L7.41 8.59L6 10l6 6l6-6l-1.41-1.41z',
            ],
        ];

        $iconPaths = $paths[$name] ?? $paths['dashboard'];
        $classAttr = trim('app-icon ' . $class);
        $ariaHidden = $decorative ? 'true' : 'false';
        $svg = '<svg class="' . htmlspecialchars($classAttr, ENT_QUOTES, 'UTF-8') . '" viewBox="0 0 24 24" aria-hidden="' . $ariaHidden . '" focusable="false">';

        foreach ($iconPaths as $path) {
            $svg .= '<path d="' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '"></path>';
        }

        $svg .= '</svg>';

        return $svg;
    }
}

if (!function_exists('app_base_path')) {
    function app_base_path(): string
    {
        $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');

        if ($scriptName === '') {
            return '';
        }

        $directory = str_replace('\\', '/', dirname($scriptName));

        if ($directory === '/' || $directory === '.' || $directory === '\\') {
            return '';
        }

        return '/' . trim($directory, '/');
    }
}

if (!function_exists('strip_app_base_path')) {
    function strip_app_base_path(string $path): string
    {
        $normalizedPath = $path === '' ? '/' : str_replace('\\', '/', $path);
        $basePath = app_base_path();

        if ($basePath !== '' && ($normalizedPath === $basePath || str_starts_with($normalizedPath, $basePath . '/'))) {
            $trimmed = substr($normalizedPath, strlen($basePath));

            return $trimmed === '' ? '/' : $trimmed;
        }

        return $normalizedPath;
    }
}

if (!function_exists('request_scheme')) {
    function request_scheme(): string
    {
        $forwardedProto = trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));

        if ($forwardedProto !== '') {
            return strtolower(explode(',', $forwardedProto)[0]) === 'https' ? 'https' : 'http';
        }

        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return 'https';
        }

        $port = (string) ($_SERVER['SERVER_PORT'] ?? '');

        return $port === '443' ? 'https' : 'http';
    }
}

if (!function_exists('request_host')) {
    function request_host(): string
    {
        $forwardedHost = trim((string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''));

        if ($forwardedHost !== '') {
            return trim(explode(',', $forwardedHost)[0]);
        }

        $httpHost = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));

        if ($httpHost !== '') {
            return $httpHost;
        }

        $serverName = trim((string) ($_SERVER['SERVER_NAME'] ?? ''));
        $port = trim((string) ($_SERVER['SERVER_PORT'] ?? ''));

        if ($serverName === '') {
            return '';
        }

        $scheme = request_scheme();
        $isStandardPort = ($scheme === 'http' && $port === '80') || ($scheme === 'https' && $port === '443') || $port === '';

        return $isStandardPort ? $serverName : $serverName . ':' . $port;
    }
}

if (!function_exists('is_local_url_placeholder')) {
    function is_local_url_placeholder(string $url): bool
    {
        $trimmed = trim($url);

        if ($trimmed === '') {
            return true;
        }

        $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }
}

if (!function_exists('request_port_suffix')) {
    function request_port_suffix(): string
    {
        $port = trim((string) ($_SERVER['SERVER_PORT'] ?? ''));

        if ($port === '') {
            return '';
        }

        $scheme = request_scheme();
        $isStandardPort = ($scheme === 'http' && $port === '80') || ($scheme === 'https' && $port === '443');

        return $isStandardPort ? '' : ':' . $port;
    }
}

if (!function_exists('is_shareable_ip_address')) {
    function is_shareable_ip_address(string $value): bool
    {
        $ipAddress = trim($value);

        if ($ipAddress === '' || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        if (filter_var($ipAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return !str_starts_with($ipAddress, '127.')
                && !str_starts_with($ipAddress, '169.254.')
                && $ipAddress !== '0.0.0.0';
        }

        $normalized = strtolower($ipAddress);

        return !in_array($normalized, ['::', '::1'], true) && !str_starts_with($normalized, 'fe80:');
    }
}

if (!function_exists('is_private_ipv4_address')) {
    function is_private_ipv4_address(string $value): bool
    {
        if (filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }

        return str_starts_with($value, '10.')
            || str_starts_with($value, '192.168.')
            || (bool) preg_match('/^172\.(1[6-9]|2\d|3[0-1])\./', $value);
    }
}

if (!function_exists('format_url_host')) {
    function format_url_host(string $value): string
    {
        return filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            ? '[' . $value . ']'
            : $value;
    }
}

if (!function_exists('server_ip_candidates')) {
    function server_ip_candidates(): array
    {
        $candidates = [];
        $pushCandidate = static function (string $value) use (&$candidates): void {
            $normalized = trim($value);

            if ($normalized === '' || !is_shareable_ip_address($normalized) || in_array($normalized, $candidates, true)) {
                return;
            }

            $candidates[] = $normalized;
        };

        $pushCandidate((string) ($_SERVER['SERVER_ADDR'] ?? ''));

        foreach (array_filter([
            trim((string) ($_SERVER['SERVER_NAME'] ?? '')),
            trim((string) (gethostname() ?: '')),
        ]) as $hostCandidate) {
            $resolvedAddresses = @gethostbynamel($hostCandidate);

            if (is_array($resolvedAddresses)) {
                foreach ($resolvedAddresses as $resolvedAddress) {
                    $pushCandidate($resolvedAddress);
                }

                continue;
            }

            $resolvedAddress = @gethostbyname($hostCandidate);

            if (is_string($resolvedAddress) && $resolvedAddress !== $hostCandidate) {
                $pushCandidate($resolvedAddress);
            }
        }

        return $candidates;
    }
}

if (!function_exists('detected_server_ip_address')) {
    function detected_server_ip_address(): ?string
    {
        $candidates = server_ip_candidates();

        foreach ($candidates as $candidate) {
            if (is_private_ipv4_address($candidate)) {
                return $candidate;
            }
        }

        return $candidates[0] ?? null;
    }
}

if (!function_exists('request_base_url')) {
    function request_base_url(): ?string
    {
        $host = request_host();

        if ($host === '') {
            return null;
        }

        $basePath = app_base_path();

        return request_scheme() . '://' . $host . $basePath;
    }
}

if (!function_exists('resolved_shareable_base_url')) {
    function resolved_shareable_base_url(string $configuredUrl = '', string $fallbackUrl = ''): string
    {
        $configuredUrl = trim($configuredUrl);
        $fallbackUrl = trim($fallbackUrl);
        $requestUrl = request_base_url();

        if ($configuredUrl !== '' && !is_local_url_placeholder($configuredUrl)) {
            return rtrim($configuredUrl, '/');
        }

        if ($requestUrl !== null && !is_local_url_placeholder($requestUrl)) {
            return rtrim($requestUrl, '/');
        }

        $serverIpAddress = detected_server_ip_address();

        if ($serverIpAddress !== null) {
            return request_scheme() . '://' . format_url_host($serverIpAddress) . request_port_suffix() . app_base_path();
        }

        if ($requestUrl !== null) {
            return rtrim($requestUrl, '/');
        }

        if ($fallbackUrl !== '') {
            return rtrim($fallbackUrl, '/');
        }

        return rtrim($configuredUrl !== '' ? $configuredUrl : 'http://localhost', '/');
    }
}

if (!function_exists('resolved_base_url')) {
    function resolved_base_url(string $configuredUrl = '', string $fallbackUrl = ''): string
    {
        $configuredUrl = trim($configuredUrl);
        $fallbackUrl = trim($fallbackUrl);
        $requestUrl = request_base_url();

        if ($configuredUrl !== '' && !is_local_url_placeholder($configuredUrl)) {
            return rtrim($configuredUrl, '/');
        }

        if ($requestUrl !== null) {
            return rtrim($requestUrl, '/');
        }

        if ($fallbackUrl !== '') {
            return rtrim($fallbackUrl, '/');
        }

        return rtrim($configuredUrl !== '' ? $configuredUrl : 'http://localhost', '/');
    }
}

if (!function_exists('resolved_app_url')) {
    function resolved_app_url(string $configuredUrl = ''): string
    {
        return resolved_base_url($configuredUrl, 'http://localhost');
    }
}

if (!function_exists('resolved_shareable_app_url')) {
    function resolved_shareable_app_url(string $configuredUrl = ''): string
    {
        return resolved_shareable_base_url($configuredUrl, 'http://localhost');
    }
}

if (!function_exists('is_live_sync_request')) {
    function is_live_sync_request(): bool
    {
        $liveQuery = (string) ($_GET['__live'] ?? '');
        $liveHeader = strtolower(trim((string) ($_SERVER['HTTP_X_LIVE_SYNC'] ?? '')));

        return $liveQuery !== '' || in_array($liveHeader, ['1', 'true', 'yes'], true);
    }
}
