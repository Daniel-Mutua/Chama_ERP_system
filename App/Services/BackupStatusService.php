<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

final class BackupStatusService
{
    private string $statusFolder;
    private string $statusPath;
    private string $historyPath;

    public function __construct(?string $statusFolder = null)
    {
        $this->statusFolder = $statusFolder ?? base_path('storage/backups/htdocs');
        $this->statusPath = $this->statusFolder . DIRECTORY_SEPARATOR . 'latest-status.json';
        $this->historyPath = $this->statusFolder . DIRECTORY_SEPARATOR . 'history.jsonl';
    }

    public function dashboard(): array
    {
        $status = $this->normalizeStatus($this->readJson($this->statusPath) ?? $this->emptyStatus());
        $status = $this->attachCurrentStorage($status);
        $history = $this->readHistory(12);
        $logPath = (string) ($status['log_path'] ?? 'C:\\xampp\\backups\\backup_htdocs_to_drive.log');
        $storageTotals = $this->storageTotals($status['destinations']);

        return [
            'status' => $status,
            'history' => $history,
            'log_tail' => $this->tailFile($logPath, 30),
            'paths' => [
                'status' => $this->statusPath,
                'history' => $this->historyPath,
                'log' => $logPath,
            ],
            'counts' => [
                'destinations' => count($status['destinations']),
                'successful_destinations' => count(array_filter(
                    $status['destinations'],
                    static fn (array $destination): bool => ($destination['status'] ?? '') === 'ok'
                )),
                'history' => count($history),
                'total_storage_bytes' => $storageTotals['total_bytes'],
                'free_storage_bytes' => $storageTotals['free_bytes'],
                'used_storage_bytes' => $storageTotals['used_bytes'],
                'storage_account_count' => $storageTotals['account_count'],
            ],
        ];
    }

    public function latestSuccessfulRunAt(): ?string
    {
        $latestStatus = $this->normalizeStatus($this->readJson($this->statusPath) ?? $this->emptyStatus());

        if (($latestStatus['state'] ?? null) === 'success') {
            $updatedAt = trim((string) ($latestStatus['updated_at'] ?? ''));

            if ($updatedAt !== '') {
                return $updatedAt;
            }
        }

        $history = $this->readHistory(48);

        foreach (array_reverse($history) as $run) {
            if ((string) ($run['state'] ?? '') !== 'success') {
                continue;
            }

            $finishedAt = trim((string) ($run['finished_at'] ?? $run['updated_at'] ?? ''));

            if ($finishedAt !== '') {
                return $finishedAt;
            }
        }

        return null;
    }

    private function emptyStatus(): array
    {
        return [
            'run_id' => null,
            'state' => 'not_run',
            'step' => 'waiting',
            'progress' => 0,
            'message' => 'No htdocs cloud backup has been recorded yet.',
            'started_at' => null,
            'updated_at' => null,
            'source_path' => base_path(),
            'temp_zip' => 'C:\\xampp\\backups\\Chama.zip',
            'log_path' => 'C:\\xampp\\backups\\backup_htdocs_to_drive.log',
            'rolling_zip_name' => 'Chama.zip',
            'dated_zip_name' => null,
            'database_sql' => base_path('storage/backups/database/latest-cli.sql'),
            'database_metadata' => base_path('storage/backups/database/latest-cli.json'),
            'destinations' => [],
            'error' => null,
        ];
    }

    private function normalizeStatus(array $status): array
    {
        $allowedStates = ['not_run', 'running', 'success', 'failed'];
        $state = (string) ($status['state'] ?? 'not_run');
        $status['state'] = in_array($state, $allowedStates, true) ? $state : 'not_run';
        $status['progress'] = max(0, min(100, (int) ($status['progress'] ?? 0)));
        $status['destinations'] = array_values(array_map(
            function (array $destination): array {
                $identity = $this->destinationIdentity($destination);

                return [
                    'backup_folder' => (string) ($destination['backup_folder'] ?? ''),
                    'provider' => $this->filledString($destination['provider'] ?? null) ?? $identity['provider'],
                    'account_email' => $this->filledString($destination['account_email'] ?? null) ?? $identity['account_email'],
                    'account_label' => $this->filledString($destination['account_label'] ?? null) ?? $identity['account_label'],
                    'rolling_zip' => (string) ($destination['rolling_zip'] ?? ''),
                    'dated_zip' => isset($destination['dated_zip']) ? (string) $destination['dated_zip'] : null,
                    'zip_size_bytes' => isset($destination['zip_size_bytes']) ? (int) $destination['zip_size_bytes'] : null,
                    'sha256' => isset($destination['sha256']) ? (string) $destination['sha256'] : null,
                    'storage' => $this->normalizeStorage(is_array($destination['storage'] ?? null) ? $destination['storage'] : []),
                    'status' => (string) ($destination['status'] ?? 'unknown'),
                    'error' => isset($destination['error']) ? (string) $destination['error'] : null,
                ];
            },
            is_array($status['destinations'] ?? null) ? $status['destinations'] : []
        ));

        return $status;
    }

    private function destinationIdentity(array $destination): array
    {
        $path = strtoupper(str_replace('/', '\\', (string) ($destination['backup_folder'] ?? $destination['rolling_zip'] ?? '')));
        $root = substr($path, 0, 2);

        $googleAccounts = [
            'G:' => 'jimmysystems8@gmail.com',
            'H:' => 'jamesmugukariuki@gmail.com',
            'I:' => 'jameskariuki274008@gmail.com',
            'J:' => 'evoter01@gmail.com',
        ];

        if (isset($googleAccounts[$root])) {
            return [
                'provider' => 'Google Drive',
                'account_email' => $googleAccounts[$root],
                'account_label' => $googleAccounts[$root],
            ];
        }

        if ($path === 'C:\\USERS\\JAMES\\ONEDRIVE' || str_starts_with($path, 'C:\\USERS\\JAMES\\ONEDRIVE\\')) {
            return [
                'provider' => 'OneDrive Personal',
                'account_email' => 'jamesmugu274009@outlook.com',
                'account_label' => 'OneDrive Personal',
            ];
        }

        return [
            'provider' => 'Cloud Drive',
            'account_email' => null,
            'account_label' => $root !== '' ? $root : null,
        ];
    }

    private function filledString(mixed $value): ?string
    {
        $string = trim((string) ($value ?? ''));

        return $string !== '' ? $string : null;
    }

    private function normalizeStorage(array $storage): array
    {
        return [
            'available' => (bool) ($storage['available'] ?? false),
            'drive' => isset($storage['drive']) ? (string) $storage['drive'] : null,
            'total_bytes' => isset($storage['total_bytes']) ? (int) $storage['total_bytes'] : null,
            'used_bytes' => isset($storage['used_bytes']) ? (int) $storage['used_bytes'] : null,
            'free_bytes' => isset($storage['free_bytes']) ? (int) $storage['free_bytes'] : null,
            'used_percent' => isset($storage['used_percent']) ? (float) $storage['used_percent'] : null,
            'error' => isset($storage['error']) ? (string) $storage['error'] : null,
        ];
    }

    private function attachCurrentStorage(array $status): array
    {
        foreach ($status['destinations'] as $index => $destination) {
            $path = (string) ($destination['backup_folder'] ?: $destination['rolling_zip']);
            $currentStorage = $this->currentStorageForPath($path);
            $recordedTotal = (int) ($destination['storage']['total_bytes'] ?? 0);

            if (!empty($currentStorage['available']) || empty($destination['storage']['available']) || $recordedTotal <= 0) {
                $status['destinations'][$index]['storage'] = $currentStorage;
            }
        }

        return $status;
    }

    private function currentStorageForPath(string $path): array
    {
        if ($path === '' || preg_match('/^([A-Za-z]:)[\\\\\\/]/', $path, $matches) !== 1) {
            return $this->normalizeStorage([
                'available' => false,
                'error' => 'Storage path is not a mounted Windows drive.',
            ]);
        }

        $root = strtoupper($matches[1]) . DIRECTORY_SEPARATOR;
        $totalBytes = @disk_total_space($root);
        $freeBytes = @disk_free_space($root);

        if ($totalBytes === false || $freeBytes === false || (float) $totalBytes <= 0) {
            return $this->normalizeStorage([
                'available' => false,
                'drive' => $root,
                'error' => 'Storage is not visible to the web server process right now.',
            ]);
        }

        $total = (int) $totalBytes;
        $free = (int) $freeBytes;
        $used = max(0, $total - $free);

        return $this->normalizeStorage([
            'available' => true,
            'drive' => $root,
            'total_bytes' => $total,
            'used_bytes' => $used,
            'free_bytes' => $free,
            'used_percent' => round(($used / $total) * 100, 1),
            'error' => null,
        ]);
    }

    private function storageTotals(array $destinations): array
    {
        $totals = [
            'total_bytes' => 0,
            'free_bytes' => 0,
            'used_bytes' => 0,
            'account_count' => 0,
        ];

        foreach ($destinations as $destination) {
            $storage = $destination['storage'] ?? [];

            if (empty($storage['available']) || (int) ($storage['total_bytes'] ?? 0) <= 0) {
                continue;
            }

            $totals['account_count']++;
            $totals['total_bytes'] += (int) ($storage['total_bytes'] ?? 0);
            $totals['free_bytes'] += (int) ($storage['free_bytes'] ?? 0);
            $totals['used_bytes'] += (int) ($storage['used_bytes'] ?? 0);
        }

        return $totals;
    }

    private function readJson(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }

        try {
            $contents = $this->stripUtf8Bom((string) file_get_contents($path));
            $decoded = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function readHistory(int $limit): array
    {
        if (!is_file($this->historyPath)) {
            return [];
        }

        $lines = file($this->historyPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return [];
        }

        $history = [];

        foreach (array_reverse(array_slice($lines, -$limit)) as $line) {
            try {
                $decoded = json_decode($this->stripUtf8Bom((string) $line), true, flags: JSON_THROW_ON_ERROR);

                if (is_array($decoded)) {
                    $history[] = $decoded;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $history;
    }

    private function tailFile(string $path, int $limit): array
    {
        if ($path === '' || !is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lines === false) {
            return [];
        }

        return array_slice($lines, -$limit);
    }

    private function stripUtf8Bom(string $value): string
    {
        return str_starts_with($value, "\xEF\xBB\xBF") ? substr($value, 3) : $value;
    }
}
