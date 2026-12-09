<?php

declare(strict_types=1);

$path = '/' . ltrim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
$base = realpath(__DIR__ . '/..');

if ($base !== false && str_starts_with($path, '/assets/')) {
    $assetsBase = realpath($base . '/public/assets');
    $assetPath = realpath($base . '/public' . $path);

    if (
        $assetsBase !== false
        && $assetPath !== false
        && str_starts_with($assetPath, $assetsBase . DIRECTORY_SEPARATOR)
        && is_file($assetPath)
    ) {
        $contentTypes = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
        ];
        $extension = strtolower((string) pathinfo($assetPath, PATHINFO_EXTENSION));

        header('Content-Type: ' . ($contentTypes[$extension] ?? 'application/octet-stream'));
        header('Content-Length: ' . (string) filesize($assetPath));
        header('Cache-Control: private, max-age=3600');

        readfile($assetPath);
        exit;
    }
}

require __DIR__ . '/../index.php';
