<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;
use Throwable;

final class BackupScheduleService
{
    private const TASK_NAME_PREFIX = 'Chama Htdocs Cloud Backup';
    private const FALLBACK_NEXT_RUN_FORMAT = 'Y-m-d H:i:s';

    private string $schedulePath;
    private BackupStatusService $statusService;

    public function __construct(?string $schedulePath = null)
    {
        $this->schedulePath = $schedulePath ?? base_path('storage/backups/htdocs/schedule.json');
        $this->statusService = new BackupStatusService();
    }

    public function options(): array
    {
        return [
            'hourly' => [
                'label' => 'Every hour',
                'description' => 'Runs exactly at the top of every hour.',
            ],
            'six_hours' => [
                'label' => 'Every 6 hours',
                'description' => 'Runs exactly at 00:00, 06:00, 12:00, and 18:00.',
            ],
            'daily' => [
                'label' => 'Daily',
                'description' => 'Runs exactly every day at 2:00 AM.',
            ],
            'weekly' => [
                'label' => 'Weekly',
                'description' => 'Runs exactly every Sunday at 2:00 AM.',
            ],
            'disabled' => [
                'label' => 'Manual only',
                'description' => 'No automatic run; use Backup now when needed.',
            ],
        ];
    }

    public function current(): array
    {
        $schedule = $this->normalizeSchedule($this->readSchedule() ?? []);
        $task = $this->queryTaskStatus((string) $schedule['frequency']);
        $lastSuccessfulRunAt = $this->statusService->latestSuccessfulRunAt();
        $task['windows_last_run_time'] = $task['last_run_time'] ?? null;
        $task['windows_next_run_time'] = $task['next_run_time'] ?? null;
        $task['last_run_time'] = $lastSuccessfulRunAt ?? $task['last_run_time'];
        $task['next_run_time'] = $this->resolveNextRunTime(
            (string) $schedule['frequency'],
            $task['windows_next_run_time'] ?? null
        );
        $schedule['task'] = $task;

        return $schedule;
    }

    public function save(string $frequency): array
    {
        $frequency = trim($frequency);
        $options = $this->options();

        if (!array_key_exists($frequency, $options)) {
            throw new RuntimeException('Choose a valid backup frequency.');
        }

        $task = $this->queryTaskStatus($frequency);

        $schedule = [
            'frequency' => $frequency,
            'label' => $options[$frequency]['label'],
            'description' => $options[$frequency]['description'],
            'enabled' => $frequency !== 'disabled',
            'configured' => true,
            'configured_at' => date('Y-m-d H:i:s'),
            'task_name' => $task['task_name'] ?? self::TASK_NAME_PREFIX,
            'last_result' => [
                'message' => 'Backup frequency saved. The matching strict Windows task will apply this setting.',
                'task' => $task,
            ],
        ];

        $this->writeSchedule($schedule);

        return $this->current();
    }

    private function normalizeSchedule(array $schedule): array
    {
        $options = $this->options();
        $frequency = (string) ($schedule['frequency'] ?? 'daily');

        if (!array_key_exists($frequency, $options)) {
            $frequency = 'daily';
        }

        return [
            'frequency' => $frequency,
            'label' => (string) ($schedule['label'] ?? $options[$frequency]['label']),
            'description' => (string) ($schedule['description'] ?? $options[$frequency]['description']),
            'enabled' => (bool) ($schedule['enabled'] ?? false),
            'configured' => (bool) ($schedule['configured'] ?? false),
            'configured_at' => isset($schedule['configured_at']) ? (string) $schedule['configured_at'] : null,
            'task_name' => (string) ($schedule['task_name'] ?? $this->taskNameForFrequency($frequency)),
            'last_result' => is_array($schedule['last_result'] ?? null) ? $schedule['last_result'] : [],
        ];
    }

    private function queryTaskStatus(string $frequency): array
    {
        try {
            $result = $this->runSchedulerScript(['-StatusOnly', '-Frequency', $frequency]);

            return [
                'exists' => (bool) ($result['exists'] ?? false),
                'task_name' => (string) ($result['task_name'] ?? $this->taskNameForFrequency($frequency)),
                'status' => (string) ($result['status'] ?? 'unknown'),
                'next_run_time' => $this->normalizeTaskTime($result['next_run_time'] ?? null),
                'last_run_time' => $this->normalizeTaskTime($result['last_run_time'] ?? null),
                'last_result' => isset($result['last_result']) ? (string) $result['last_result'] : null,
                'task_to_run' => isset($result['task_to_run']) ? (string) $result['task_to_run'] : null,
                'error' => isset($result['raw']) && $result['raw'] !== null ? (string) $result['raw'] : null,
            ];
        } catch (Throwable $throwable) {
            return [
                'exists' => false,
                'task_name' => $this->taskNameForFrequency($frequency),
                'status' => 'unknown',
                'next_run_time' => null,
                'last_run_time' => null,
                'last_result' => null,
                'task_to_run' => null,
                'error' => $throwable->getMessage(),
            ];
        }
    }

    private function taskNameForFrequency(string $frequency): string
    {
        return match ($frequency) {
            'hourly' => self::TASK_NAME_PREFIX . ' - Hourly',
            'six_hours' => self::TASK_NAME_PREFIX . ' - Every 6 Hours',
            'daily' => self::TASK_NAME_PREFIX . ' - Daily',
            'weekly' => self::TASK_NAME_PREFIX . ' - Weekly',
            default => self::TASK_NAME_PREFIX,
        };
    }

    private function runSchedulerScript(array $arguments): array
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            throw new RuntimeException('Automatic backup scheduling is only available on Windows.');
        }

        if (!function_exists('proc_open')) {
            throw new RuntimeException('The PHP process API is disabled, so the scheduled task cannot be updated.');
        }

        $scriptPath = base_path('scripts/configure_backup_schedule.ps1');

        if (!is_file($scriptPath)) {
            throw new RuntimeException('The backup scheduler script is missing.');
        }

        $powershellPath = getenv('SystemRoot') ?: 'C:\\Windows';
        $powershellPath = rtrim($powershellPath, '\\/') . '\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';

        if (!is_file($powershellPath)) {
            $powershellPath = 'powershell.exe';
        }

        $command = array_merge([
            $powershellPath,
            '-NoProfile',
            '-ExecutionPolicy',
            'Bypass',
            '-File',
            $scriptPath,
        ], $arguments);

        $descriptorSpec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($command, $descriptorSpec, $pipes, base_path());

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start the backup scheduler process.');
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

            throw new RuntimeException($message !== '' ? $message : 'The scheduler command did not return a readable response.');
        }

        if ($exitCode !== 0 && empty($decoded['error'])) {
            $decoded['error'] = trim((string) $stderr) ?: 'The scheduler command failed.';
        }

        return $decoded;
    }

    private function normalizeTaskTime(mixed $value): ?string
    {
        $time = trim((string) ($value ?? ''));

        if ($time === '' || strtoupper($time) === 'N/A' || str_starts_with($time, '11/30/1999')) {
            return null;
        }

        return $time;
    }

    private function resolveNextRunTime(string $frequency, mixed $windowsNextRunTime = null): ?string
    {
        $normalizedWindowTime = $this->normalizeTaskTime($windowsNextRunTime);

        if ($normalizedWindowTime !== null) {
            return $normalizedWindowTime;
        }

        $now = new \DateTimeImmutable('now');

        return match ($frequency) {
            'hourly' => $this->nextHourlyBoundary($now),
            'six_hours' => $this->nextSixHourBoundary($now),
            'daily' => $this->nextDailyBoundary($now),
            'weekly' => $this->nextWeeklyBoundary($now),
            default => null,
        };
    }

    private function nextHourlyBoundary(\DateTimeImmutable $now): string
    {
        $slot = $now->setTime((int) $now->format('H'), 0, 0);

        if ($now >= $slot) {
            $slot = $slot->modify('+1 hour');
        }

        return $this->formatDateTime($slot);
    }

    private function nextSixHourBoundary(\DateTimeImmutable $now): string
    {
        $hour = (int) $now->format('G');
        $slotHour = intdiv($hour, 6) * 6;
        $slot = $now->setTime($slotHour, 0, 0);

        if ($now >= $slot) {
            $slot = $slot->modify('+6 hours');
        }

        return $this->formatDateTime($slot);
    }

    private function nextDailyBoundary(\DateTimeImmutable $now): string
    {
        $slot = $now->setTime(2, 0, 0);

        if ($now >= $slot) {
            $slot = $slot->modify('+1 day');
        }

        return $this->formatDateTime($slot);
    }

    private function nextWeeklyBoundary(\DateTimeImmutable $now): string
    {
        $daysSinceSunday = (int) $now->format('w');
        $slot = $now->modify('-' . $daysSinceSunday . ' days')->setTime(2, 0, 0);

        if ($now >= $slot) {
            $slot = $slot->modify('+7 days');
        }

        return $this->formatDateTime($slot);
    }

    private function formatDateTime(\DateTimeImmutable $dateTime): string
    {
        return $dateTime->format(self::FALLBACK_NEXT_RUN_FORMAT);
    }

    private function readSchedule(): ?array
    {
        if (!is_file($this->schedulePath)) {
            return null;
        }

        try {
            $decoded = json_decode($this->stripUtf8Bom((string) file_get_contents($this->schedulePath)), true, flags: JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function writeSchedule(array $schedule): void
    {
        $folder = dirname($this->schedulePath);

        if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
            throw new RuntimeException('Unable to create the backup schedule folder.');
        }

        $json = json_encode($schedule, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        if ($json === false || file_put_contents($this->schedulePath, $json . PHP_EOL) === false) {
            throw new RuntimeException('Unable to save the backup schedule.');
        }
    }

    private function stripUtf8Bom(string $value): string
    {
        return str_starts_with($value, "\xEF\xBB\xBF") ? substr($value, 3) : $value;
    }
}
