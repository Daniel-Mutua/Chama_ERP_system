<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Throwable;

final class BackupRunService
{
    private string $statusFolder;
    private string $statusPath;

    public function __construct(?string $statusFolder = null)
    {
        $this->statusFolder = $statusFolder ?? base_path('storage/backups/htdocs');
        $this->statusPath = $this->statusFolder . DIRECTORY_SEPARATOR . 'latest-status.json';
    }

    public function startManual(): array
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            throw new RuntimeException('Manual cloud backups are only available on Windows.');
        }

        if (!function_exists('proc_open')) {
            throw new RuntimeException('The PHP process API is disabled, so the backup cannot be started from the admin page.');
        }

        if ($this->statusLooksRunning()) {
            throw new RuntimeException('A backup is already running.');
        }

        $this->writeQueuedStatus();

        try {
            $result = $this->runStartScript();

            if (empty($result['started'])) {
                throw new RuntimeException((string) ($result['error'] ?? 'The backup could not be started.'));
            }

            return $result;
        } catch (Throwable $throwable) {
            $this->writeLaunchFailureStatus($throwable->getMessage());

            throw $throwable;
        }
    }

    private function writeQueuedStatus(): void
    {
        if (!is_dir($this->statusFolder) && !mkdir($this->statusFolder, 0755, true) && !is_dir($this->statusFolder)) {
            throw new RuntimeException('Unable to create the backup status folder.');
        }

        $now = date('Y-m-d H:i:s');
        $previous = $this->readCurrentStatus();

        $status = [
            'run_id' => date('YmdHis'),
            'state' => 'running',
            'step' => 'manual_queued',
            'progress' => 1,
            'message' => 'Manual backup requested. Starting backup process.',
            'started_at' => $now,
            'updated_at' => $now,
            'source_path' => base_path(),
            'temp_zip' => 'C:\\xampp\\backups\\Chama.zip',
            'log_path' => 'C:\\xampp\\backups\\backup_htdocs_to_drive.log',
            'rolling_zip_name' => 'Chama.zip',
            'dated_zip_name' => 'Chama-' . date('Y-m-d-His') . '.zip',
            'database_sql' => base_path('storage/backups/database/latest-cli.sql'),
            'database_metadata' => base_path('storage/backups/database/latest-cli.json'),
            'destinations' => is_array($previous['destinations'] ?? null) ? $previous['destinations'] : [],
            'error' => null,
        ];

        $json = json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        if ($json === false || file_put_contents($this->statusPath, $json . PHP_EOL) === false) {
            throw new RuntimeException('Unable to write the backup status.');
        }
    }

    private function runStartScript(): array
    {
        $scriptPath = base_path('scripts/start_backup_now.ps1');

        if (!is_file($scriptPath)) {
            throw new RuntimeException('The manual backup starter script is missing.');
        }

        $powershellPath = getenv('SystemRoot') ?: 'C:\\Windows';
        $powershellPath = rtrim($powershellPath, '\\/') . '\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';

        if (!is_file($powershellPath)) {
            $powershellPath = 'powershell.exe';
        }

        $command = [
            $powershellPath,
            '-NoProfile',
            '-ExecutionPolicy',
            'Bypass',
            '-File',
            $scriptPath,
        ];

        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptorSpec, $pipes, base_path());

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start the manual backup launcher.');
        }

        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);
        $output = trim((string) $stdout);
        $decoded = $output !== '' ? json_decode($this->stripUtf8Bom($output), true) : null;

        if (!is_array($decoded)) {
            $message = trim((string) $stderr) ?: trim($output);

            throw new RuntimeException($message !== '' ? $message : 'The manual backup launcher did not return a readable response.');
        }

        if ($exitCode !== 0 && empty($decoded['error'])) {
            $decoded['error'] = trim((string) $stderr) ?: 'The manual backup launcher failed.';
        }

        return $decoded;
    }

    private function statusLooksRunning(): bool
    {
        $status = $this->readCurrentStatus();

        if (($status['state'] ?? null) !== 'running') {
            return false;
        }

        $updatedAt = strtotime((string) ($status['updated_at'] ?? ''));

        if ($updatedAt === false) {
            return true;
        }

        return (time() - $updatedAt) < 7200;
    }

    private function writeLaunchFailureStatus(string $message): void
    {
        $status = $this->readCurrentStatus();
        $status['state'] = 'failed';
        $status['step'] = 'failed';
        $status['progress'] = 100;
        $status['message'] = 'Backup failed: ' . $message;
        $status['updated_at'] = date('Y-m-d H:i:s');
        $status['error'] = $message;

        $json = json_encode($status, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        if ($json !== false) {
            @file_put_contents($this->statusPath, $json . PHP_EOL);
        }
    }

    private function readCurrentStatus(): array
    {
        if (!is_file($this->statusPath)) {
            return [];
        }

        try {
            $decoded = json_decode($this->stripUtf8Bom((string) file_get_contents($this->statusPath)), true, flags: JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : [];
        } catch (Throwable) {
            return [];
        }
    }

    private function stripUtf8Bom(string $value): string
    {
        return str_starts_with($value, "\xEF\xBB\xBF") ? substr($value, 3) : $value;
    }
}
