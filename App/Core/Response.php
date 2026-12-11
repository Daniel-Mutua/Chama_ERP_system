<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $path, int $status = 302): never
    {
        header('Location: ' . url($path), true, $status);
        exit;
    }

    public static function abort(int $status, string $message = 'An unexpected error occurred.'): never
    {
        http_response_code($status);
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Error</title><style>body{font-family:Arial,sans-serif;background:#f8fafc;padding:40px;color:#1f2937}.card{max-width:620px;margin:0 auto;background:#fff;border-radius:16px;padding:32px;box-shadow:0 18px 48px rgba(15,23,42,.08)}h1{margin-top:0}</style></head><body><div class="card"><h1>Error ' . $status . '</h1><p>' . e($message) . '</p></div></body></html>';
        exit;
    }
}
