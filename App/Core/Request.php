<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private array $routeParams = [];
    private array $jsonPayload = [];
    private string $rawBody = '';

    public function __construct()
    {
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        $rawBody = file_get_contents('php://input');
        $this->rawBody = is_string($rawBody) ? $rawBody : '';

        if (str_contains($contentType, 'application/json') && $this->rawBody !== '') {
            $decoded = json_decode($this->rawBody, true);

            if (is_array($decoded)) {
                $this->jsonPayload = $decoded;
            }
        }
    }

    public function method(): string
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper((string) $_POST['_method']);
        }

        return $method;
    }

    public function path(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $path = strip_app_base_path($path);

        return $path === '' ? '/' : (rtrim($path, '/') ?: '/');
    }

    public function all(): array
    {
        $payload = array_merge($_GET, $_POST, $this->jsonPayload);
        unset($payload['_token'], $payload['_method']);

        return $payload;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $data = $this->all();

        return $data[$key] ?? $default;
    }

    public function header(string $key, mixed $default = null): mixed
    {
        $normalized = strtoupper(str_replace('-', '_', $key));
        $serverKey = 'HTTP_' . $normalized;

        if ($normalized === 'CONTENT_TYPE' || $normalized === 'CONTENT_LENGTH') {
            $serverKey = $normalized;
        }

        return $_SERVER[$serverKey] ?? $default;
    }

    public function only(array $keys): array
    {
        $payload = [];

        foreach ($keys as $key) {
            $payload[$key] = $this->input($key);
        }

        return $payload;
    }

    public function setRouteParams(array $routeParams): void
    {
        $this->routeParams = $routeParams;
    }

    public function route(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    public function expectsJson(): bool
    {
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');

        return str_starts_with($this->path(), '/api') || str_contains($accept, 'application/json');
    }

    public function idempotencyKey(): ?string
    {
        $payloadValue = trim((string) ($this->input('idempotency_key') ?? ''));

        if ($payloadValue !== '') {
            return $payloadValue;
        }

        $headerValue = trim((string) ($this->header('Idempotency-Key') ?? ''));

        return $headerValue !== '' ? $headerValue : null;
    }

    public function rawBody(): string
    {
        return $this->rawBody;
    }
}
