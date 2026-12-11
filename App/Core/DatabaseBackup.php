<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

final class DatabaseBackup
{
    private const INSERT_BATCH_SIZE = 100;

    private static bool $shutdownRegistered = false;
    private static bool $exportQueued = false;
    private static bool $pendingTransactionalMutation = false;
    private static int $transactionLevel = 0;
    private static bool $exportInProgress = false;

    public static function markMutation(): void
    {
        if (!self::enabled()) {
            return;
        }

        self::boot();

        if (self::$transactionLevel > 0) {
            self::$pendingTransactionalMutation = true;

            return;
        }

        self::$exportQueued = true;
    }

    public static function beginTransaction(): void
    {
        if (!self::enabled()) {
            return;
        }

        self::boot();
        self::$transactionLevel++;
    }

    public static function commitTransaction(): void
    {
        if (!self::enabled()) {
            return;
        }

        if (self::$transactionLevel > 0) {
            self::$transactionLevel--;
        }

        if (self::$transactionLevel === 0 && self::$pendingTransactionalMutation) {
            self::$pendingTransactionalMutation = false;
            self::$exportQueued = true;
        }
    }

    public static function rollbackTransaction(): void
    {
        if (!self::enabled()) {
            return;
        }

        if (self::$transactionLevel > 0) {
            self::$transactionLevel--;
        }

        if (self::$transactionLevel === 0) {
            self::$pendingTransactionalMutation = false;
        }
    }

    public static function flushIfNeeded(): void
    {
        if (!self::enabled() || !self::$exportQueued || self::$exportInProgress) {
            return;
        }

        self::$exportQueued = false;
        self::$exportInProgress = true;

        try {
            self::export(self::createConnection());
        } catch (Throwable $throwable) {
            self::logFailure($throwable);
        } finally {
            self::$exportInProgress = false;
        }
    }

    private static function boot(): void
    {
        if (self::$shutdownRegistered) {
            return;
        }

        self::$shutdownRegistered = true;

        register_shutdown_function(static function (): void {
            self::flushIfNeeded();
        });
    }

    private static function enabled(): bool
    {
        return (bool) config('backup.enabled', true);
    }

    private static function createConnection(): PDO
    {
        $config = config('database');
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    private static function export(PDO $pdo): void
    {
        $backupDirectory = self::ensureBackupDirectory();
        $lockPath = $backupDirectory . DIRECTORY_SEPARATOR . '.backup.lock';
        $lockHandle = fopen($lockPath, 'c+');

        if ($lockHandle === false) {
            throw new RuntimeException('Unable to open the database backup lock file.');
        }

        $latestSqlPath = $backupDirectory . DIRECTORY_SEPARATOR . (string) config('backup.latest_sql', 'latest.sql');
        $latestJsonPath = $backupDirectory . DIRECTORY_SEPARATOR . (string) config('backup.latest_json', 'latest.json');
        $tempSqlPath = $latestSqlPath . '.tmp';
        $tempJsonPath = $latestJsonPath . '.tmp';

        try {
            if (!flock($lockHandle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock the database backup directory.');
            }

            $timestamp = self::backupTimestamp();
            $versionedSqlPath = $backupDirectory . DIRECTORY_SEPARATOR . 'backup-' . $timestamp . '.sql';
            $versionedJsonPath = $backupDirectory . DIRECTORY_SEPARATOR . 'backup-' . $timestamp . '.json';

            self::writeSqlDump($pdo, $tempSqlPath, $timestamp);
            self::writeJsonDump($pdo, $tempJsonPath, $timestamp);

            self::promoteBackupFile($tempSqlPath, $latestSqlPath);
            self::promoteBackupFile($tempJsonPath, $latestJsonPath);

            if (!copy($latestSqlPath, $versionedSqlPath)) {
                throw new RuntimeException('Unable to archive the versioned SQL backup.');
            }

            if (!copy($latestJsonPath, $versionedJsonPath)) {
                throw new RuntimeException('Unable to archive the versioned JSON backup.');
            }

            self::cleanupOldBackups($backupDirectory, 'sql');
            self::cleanupOldBackups($backupDirectory, 'json');
        } finally {
            if (is_file($tempSqlPath)) {
                @unlink($tempSqlPath);
            }

            if (is_file($tempJsonPath)) {
                @unlink($tempJsonPath);
            }

            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    private static function ensureBackupDirectory(): string
    {
        $directory = rtrim((string) config('backup.path', base_path('storage/backups/database')), DIRECTORY_SEPARATOR . '/\\');

        if ($directory === '') {
            throw new RuntimeException('The database backup directory is not configured.');
        }

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the database backup directory.');
        }

        self::ensureDirectoryProtection($directory);

        return $directory;
    }

    private static function ensureDirectoryProtection(string $directory): void
    {
        $htaccessPath = $directory . DIRECTORY_SEPARATOR . '.htaccess';

        if (is_file($htaccessPath)) {
            return;
        }

        $contents = "Options -Indexes\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n";

        @file_put_contents($htaccessPath, $contents, LOCK_EX);
    }

    private static function writeSqlDump(PDO $pdo, string $path, string $timestamp): void
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Unable to create the SQL backup file.');
        }

        try {
            self::writeChunk($handle, '-- Automatic database backup' . PHP_EOL);
            self::writeChunk($handle, '-- Generated at: ' . $timestamp . PHP_EOL);
            self::writeChunk($handle, '-- Database: ' . (string) config('database.database', '') . PHP_EOL . PHP_EOL);
            self::writeChunk($handle, 'SET NAMES utf8mb4;' . PHP_EOL);
            self::writeChunk($handle, 'SET FOREIGN_KEY_CHECKS = 0;' . PHP_EOL . PHP_EOL);
            self::writeChunk(
                $handle,
                'CREATE DATABASE IF NOT EXISTS '
                . self::quoteIdentifier((string) config('database.database', ''))
                . ' CHARACTER SET '
                . (string) config('database.charset', 'utf8mb4')
                . ' COLLATE '
                . (string) config('database.collation', 'utf8mb4_unicode_ci')
                . ';' . PHP_EOL
            );
            self::writeChunk($handle, 'USE ' . self::quoteIdentifier((string) config('database.database', '')) . ';' . PHP_EOL . PHP_EOL);

            foreach (self::listRelations($pdo) as $relation) {
                $name = $relation['name'];
                $kind = $relation['type'];
                $createStatement = self::createStatementFor($pdo, $relation);

                if ($kind === 'VIEW') {
                    self::writeChunk($handle, 'DROP VIEW IF EXISTS ' . self::quoteIdentifier($name) . ';' . PHP_EOL);
                    self::writeChunk($handle, $createStatement . ';' . PHP_EOL . PHP_EOL);

                    continue;
                }

                self::writeChunk($handle, 'DROP TABLE IF EXISTS ' . self::quoteIdentifier($name) . ';' . PHP_EOL);
                self::writeChunk($handle, $createStatement . ';' . PHP_EOL . PHP_EOL);
                self::writeTableRowsAsSql($pdo, $handle, $name);
            }

            self::writeChunk($handle, 'SET FOREIGN_KEY_CHECKS = 1;' . PHP_EOL);
        } finally {
            fclose($handle);
        }
    }

    private static function writeJsonDump(PDO $pdo, string $path, string $timestamp): void
    {
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            throw new RuntimeException('Unable to create the JSON backup file.');
        }

        try {
            self::writeChunk($handle, '{' . PHP_EOL);
            self::writeChunk($handle, '  "generated_at": ' . self::encodeJson($timestamp) . ',' . PHP_EOL);
            self::writeChunk($handle, '  "app": ' . self::encodeJson((string) config('app.name', '')) . ',' . PHP_EOL);
            self::writeChunk($handle, '  "database": {' . PHP_EOL);
            self::writeChunk($handle, '    "driver": ' . self::encodeJson((string) config('database.driver', 'mysql')) . ',' . PHP_EOL);
            self::writeChunk($handle, '    "name": ' . self::encodeJson((string) config('database.database', '')) . ',' . PHP_EOL);
            self::writeChunk($handle, '    "host": ' . self::encodeJson((string) config('database.host', '')) . ',' . PHP_EOL);
            self::writeChunk($handle, '    "port": ' . self::encodeJson((string) config('database.port', '3306')) . PHP_EOL);
            self::writeChunk($handle, '  },' . PHP_EOL);
            self::writeChunk($handle, '  "tables": {' );

            $firstRelation = true;

            foreach (self::listRelations($pdo) as $relation) {
                $name = $relation['name'];

                if (!$firstRelation) {
                    self::writeChunk($handle, ',');
                }

                $firstRelation = false;

                self::writeChunk($handle, PHP_EOL . '    ' . self::encodeJson($name) . ': {' . PHP_EOL);
                self::writeChunk($handle, '      "type": ' . self::encodeJson(strtolower($relation['type'])) . ',' . PHP_EOL);
                self::writeChunk($handle, '      "create_statement": ' . self::encodeJson(self::createStatementFor($pdo, $relation)) . ',' . PHP_EOL);
                self::writeChunk($handle, '      "rows": [');
                self::writeRowsAsJson($pdo, $handle, $name);
                self::writeChunk($handle, PHP_EOL . '      ]' . PHP_EOL . '    }');
            }

            self::writeChunk($handle, PHP_EOL . '  }' . PHP_EOL . '}' . PHP_EOL);
        } finally {
            fclose($handle);
        }
    }

    private static function listRelations(PDO $pdo): array
    {
        $statement = $pdo->query("SHOW FULL TABLES WHERE Table_type IN ('BASE TABLE', 'VIEW')");

        if ($statement === false) {
            throw new RuntimeException('Unable to list database tables for backup.');
        }

        $relations = [];

        while (($row = $statement->fetch(PDO::FETCH_NUM)) !== false) {
            $relations[] = [
                'name' => (string) ($row[0] ?? ''),
                'type' => strtoupper((string) ($row[1] ?? 'BASE TABLE')),
            ];
        }

        usort($relations, static fn (array $left, array $right): int => strcmp($left['name'], $right['name']));

        return $relations;
    }

    private static function createStatementFor(PDO $pdo, array $relation): string
    {
        $command = strtoupper($relation['type']) === 'VIEW' ? 'VIEW' : 'TABLE';
        $statement = $pdo->query('SHOW CREATE ' . $command . ' ' . self::quoteIdentifier($relation['name']));

        if ($statement === false) {
            throw new RuntimeException('Unable to read the create statement for ' . $relation['name'] . '.');
        }

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException('The create statement for ' . $relation['name'] . ' was not found.');
        }

        foreach ($row as $key => $value) {
            if (is_string($key) && str_starts_with($key, 'Create ') && is_string($value) && trim($value) !== '') {
                if ($command === 'VIEW') {
                    $value = preg_replace('/\s+DEFINER=`[^`]+`@`[^`]+`/i', '', $value) ?? $value;
                }

                return $value;
            }
        }

        throw new RuntimeException('The create statement for ' . $relation['name'] . ' is empty.');
    }

    private static function writeTableRowsAsSql(PDO $pdo, $handle, string $tableName): void
    {
        $statement = $pdo->query('SELECT * FROM ' . self::quoteIdentifier($tableName));

        if ($statement === false) {
            throw new RuntimeException('Unable to read rows from ' . $tableName . ' for SQL backup.');
        }

        $columns = [];
        $batch = [];

        while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
            if ($columns === []) {
                $columns = array_keys($row);
            }

            $batch[] = '(' . implode(', ', array_map(
                static fn (mixed $value): string => self::sqlValue($pdo, $value),
                array_values($row)
            )) . ')';

            if (count($batch) >= self::INSERT_BATCH_SIZE) {
                self::writeInsertBatch($handle, $tableName, $columns, $batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            self::writeInsertBatch($handle, $tableName, $columns, $batch);
        }
    }

    private static function writeInsertBatch($handle, string $tableName, array $columns, array $batch): void
    {
        $quotedColumns = array_map(
            static fn (string $column): string => self::quoteIdentifier($column),
            $columns
        );

        self::writeChunk(
            $handle,
            'INSERT INTO ' . self::quoteIdentifier($tableName) . ' (' . implode(', ', $quotedColumns) . ') VALUES' . PHP_EOL
            . implode(',' . PHP_EOL, $batch)
            . ';' . PHP_EOL . PHP_EOL
        );
    }

    private static function writeRowsAsJson(PDO $pdo, $handle, string $tableName): void
    {
        $statement = $pdo->query('SELECT * FROM ' . self::quoteIdentifier($tableName));

        if ($statement === false) {
            throw new RuntimeException('Unable to read rows from ' . $tableName . ' for JSON backup.');
        }

        $firstRow = true;

        while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
            self::writeChunk(
                $handle,
                ($firstRow ? PHP_EOL : ',' . PHP_EOL) . '        ' . self::encodeJson($row)
            );

            $firstRow = false;
        }

        if (!$firstRow) {
            self::writeChunk($handle, PHP_EOL . '      ');
        }
    }

    private static function sqlValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }

    private static function encodeJson(mixed $value): string
    {
        return json_encode(
            $value,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_INVALID_UTF8_SUBSTITUTE
            | JSON_PRESERVE_ZERO_FRACTION
            | JSON_THROW_ON_ERROR
        );
    }

    private static function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private static function writeChunk($handle, string $content): void
    {
        if (fwrite($handle, $content) === false) {
            throw new RuntimeException('Unable to write the database backup file.');
        }
    }

    private static function promoteBackupFile(string $temporaryPath, string $destinationPath): void
    {
        if (!copy($temporaryPath, $destinationPath)) {
            throw new RuntimeException('Unable to copy the backup file into place at ' . $destinationPath . '.');
        }

        if (!unlink($temporaryPath)) {
            throw new RuntimeException('Unable to clean up the temporary backup file at ' . $temporaryPath . '.');
        }
    }

    private static function cleanupOldBackups(string $backupDirectory, string $extension): void
    {
        $keep = max(1, (int) config('backup.keep', 20));
        $pattern = $backupDirectory . DIRECTORY_SEPARATOR . 'backup-*.' . $extension;
        $files = glob($pattern) ?: [];

        rsort($files, SORT_NATURAL);

        foreach (array_slice($files, $keep) as $file) {
            @unlink($file);
        }
    }

    private static function backupTimestamp(): string
    {
        $now = DateTimeImmutable::createFromFormat('U.u', sprintf('%.6F', microtime(true)));

        if (!$now instanceof DateTimeImmutable) {
            $now = new DateTimeImmutable('now');
        }

        return $now->format('Y-m-d_His_u');
    }

    private static function logFailure(Throwable $throwable): void
    {
        $logDirectory = base_path('storage/logs');

        if (!is_dir($logDirectory)) {
            @mkdir($logDirectory, 0775, true);
        }

        $message = '[' . date('Y-m-d H:i:s') . '] ' . $throwable->getMessage() . PHP_EOL;
        @file_put_contents($logDirectory . DIRECTORY_SEPARATOR . 'database-backup.log', $message, FILE_APPEND | LOCK_EX);
    }
}
