<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap/app.php';

use App\Core\Database;
use App\Services\LedgerIntegrityService;

function finance_cli_options(array $argv): array
{
    $options = [];

    foreach (array_slice($argv, 1) as $argument) {
        if (!str_starts_with($argument, '--')) {
            continue;
        }

        $option = substr($argument, 2);

        if ($option === '') {
            continue;
        }

        [$key, $value] = array_pad(explode('=', $option, 2), 2, true);
        $options[$key] = $value;
    }

    return $options;
}

function finance_is_absolute_path(string $path): bool
{
    return preg_match('/^(?:[A-Za-z]:[\\\\\\/]|\\\\\\\\|\\/)/', $path) === 1;
}

function finance_resolve_path(string $path): string
{
    $trimmed = trim($path);

    if ($trimmed === '') {
        throw new RuntimeException('A required filesystem path was blank.');
    }

    if (finance_is_absolute_path($trimmed)) {
        return $trimmed;
    }

    $cwd = getcwd() ?: BASE_PATH;

    return rtrim($cwd, '\\/') . DIRECTORY_SEPARATOR . $trimmed;
}

function finance_default_backup_dir(): string
{
    return finance_resolve_path((string) env('BACKUP_DIR', base_path('storage/backups')));
}

function finance_ensure_directory(string $path): string
{
    $resolved = finance_resolve_path($path);

    if (is_dir($resolved)) {
        return $resolved;
    }

    if (!mkdir($resolved, 0775, true) && !is_dir($resolved)) {
        throw new RuntimeException('Unable to create directory: ' . $resolved);
    }

    return $resolved;
}

function finance_write_json(string $path, array $payload): void
{
    $resolved = finance_resolve_path($path);
    finance_ensure_directory(dirname($resolved));

    $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    if ($json === false) {
        throw new RuntimeException('Failed to encode JSON output.');
    }

    if (file_put_contents($resolved, $json . PHP_EOL) === false) {
        throw new RuntimeException('Unable to write JSON file: ' . $resolved);
    }
}

function finance_metadata_path(string $sqlPath, string $suffix = ''): string
{
    $resolved = finance_resolve_path($sqlPath);
    $extension = pathinfo($resolved, PATHINFO_EXTENSION);
    $base = $extension !== '' ? substr($resolved, 0, -1 * (strlen($extension) + 1)) : $resolved;

    return $base . $suffix . '.json';
}

function finance_mysql_environment(array $config): array
{
    $environment = [];
    $password = (string) ($config['password'] ?? '');

    if ($password !== '') {
        $environment['MYSQL_PWD'] = $password;
    }

    return $environment;
}

function finance_mysql_candidates(string $binaryName): array
{
    $xamppRoot = dirname(BASE_PATH);
    $windowsName = $binaryName . '.exe';

    return PHP_OS_FAMILY === 'Windows'
        ? [
            $xamppRoot . '\\mysql\\bin\\' . $windowsName,
            'C:\\xampp\\mysql\\bin\\' . $windowsName,
        ]
        : [
            '/usr/bin/' . $binaryName,
            '/usr/local/bin/' . $binaryName,
        ];
}

function finance_resolve_binary(string $environmentKey, string $binaryName): string
{
    $configured = trim((string) env($environmentKey, ''));
    $candidates = [];

    if ($configured !== '') {
        $candidates[] = $configured;
    }

    $candidates = array_merge($candidates, finance_mysql_candidates($binaryName));

    foreach (array_unique($candidates) as $candidate) {
        if ($candidate !== '' && is_file($candidate)) {
            return $candidate;
        }
    }

    return $binaryName;
}

function finance_run_process(array $command, ?callable $stdinWriter = null, array $environment = []): array
{
    $descriptorSpec = [
        0 => ['pipe', 'rb'],
        1 => ['pipe', 'wb'],
        2 => ['pipe', 'wb'],
    ];
    $env = array_merge($_ENV, $environment);
    $process = proc_open($command, $descriptorSpec, $pipes, null, $env, ['bypass_shell' => true]);

    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start external process.');
    }

    try {
        if ($stdinWriter !== null) {
            $stdinWriter($pipes[0]);
        }
    } finally {
        if (is_resource($pipes[0])) {
            fclose($pipes[0]);
        }
    }

    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    return [
        'command' => $command,
        'exit_code' => $exitCode,
        'stdout' => $stdout === false ? '' : $stdout,
        'stderr' => $stderr === false ? '' : $stderr,
    ];
}

function finance_assert_process_ok(array $result, string $message): void
{
    if ((int) ($result['exit_code'] ?? 1) === 0) {
        return;
    }

    $detail = trim((string) (($result['stderr'] ?? '') !== '' ? $result['stderr'] : ($result['stdout'] ?? '')));

    throw new RuntimeException($message . ($detail !== '' ? ' ' . $detail : ''));
}

function finance_dump_database(string $outputFile): array
{
    $config = (array) config('database');
    $binary = finance_resolve_binary('MYSQLDUMP_BIN', 'mysqldump');
    $resolvedOutput = finance_resolve_path($outputFile);
    finance_ensure_directory(dirname($resolvedOutput));

    try {
        $result = finance_run_process(
            [
                $binary,
                '--host=' . (string) $config['host'],
                '--port=' . (string) $config['port'],
                '--user=' . (string) $config['username'],
                '--default-character-set=' . (string) $config['charset'],
                '--single-transaction',
                '--quick',
                '--routines',
                '--triggers',
                '--events',
                '--databases',
                (string) $config['database'],
                '--result-file=' . $resolvedOutput,
            ],
            null,
            finance_mysql_environment($config)
        );

        finance_assert_process_ok($result, 'Database backup failed.');

        if (!is_file($resolvedOutput)) {
            throw new RuntimeException('Database backup completed without creating the expected SQL file.');
        }

        return [
            'path' => $resolvedOutput,
            'binary' => $binary,
            'result' => $result,
            'used_fallback' => false,
        ];
    } catch (RuntimeException $exception) {
        $result = finance_dump_database_via_pdo($resolvedOutput);

        return [
            'path' => $resolvedOutput,
            'binary' => 'pdo-fallback',
            'result' => $result,
            'used_fallback' => true,
            'fallback_reason' => $exception->getMessage(),
        ];
    }
}

function finance_restore_dump(string $inputFile): array
{
    $config = (array) config('database');
    $binary = finance_resolve_binary('MYSQL_BIN', 'mysql');
    $resolvedInput = finance_resolve_path($inputFile);

    if (!is_file($resolvedInput)) {
        throw new RuntimeException('The restore source file was not found: ' . $resolvedInput);
    }

    try {
        $result = finance_run_process(
            [
                $binary,
                '--host=' . (string) $config['host'],
                '--port=' . (string) $config['port'],
                '--user=' . (string) $config['username'],
                '--default-character-set=' . (string) $config['charset'],
            ],
            static function ($stdin) use ($resolvedInput): void {
                $handle = fopen($resolvedInput, 'rb');

                if (!is_resource($handle)) {
                    throw new RuntimeException('Unable to open the SQL dump for restore: ' . $resolvedInput);
                }

                try {
                    stream_copy_to_stream($handle, $stdin);
                } finally {
                    fclose($handle);
                }
            },
            finance_mysql_environment($config)
        );

        finance_assert_process_ok($result, 'Database restore failed.');

        return [
            'path' => $resolvedInput,
            'binary' => $binary,
            'result' => $result,
            'used_fallback' => false,
        ];
    } catch (RuntimeException $exception) {
        $result = finance_restore_dump_via_pdo($resolvedInput);

        return [
            'path' => $resolvedInput,
            'binary' => 'pdo-fallback',
            'result' => $result,
            'used_fallback' => true,
            'fallback_reason' => $exception->getMessage(),
        ];
    }
}

function finance_run_migrations(): array
{
    $result = finance_run_process([PHP_BINARY, base_path('scripts/migrate.php')]);
    finance_assert_process_ok($result, 'Post-restore migration refresh failed.');

    return $result;
}

function finance_chama_ids(?int $chamaId = null): array
{
    if ($chamaId !== null) {
        return [$chamaId];
    }

    $statement = Database::connection()->query('SELECT id FROM chamas ORDER BY id ASC');
    $ids = $statement === false ? [] : $statement->fetchAll(PDO::FETCH_COLUMN);

    return array_map(static fn ($value): int => (int) $value, $ids);
}

function finance_integrity_reports(?int $chamaId = null): array
{
    $service = new LedgerIntegrityService();
    $reports = [];
    $anomalyCount = 0;

    foreach (finance_chama_ids($chamaId) as $id) {
        $report = $service->verify($id);
        $reports[] = $report;
        $anomalyCount += (int) ($report['anomaly_count'] ?? 0);
    }

    return [
        'generated_at' => date('Y-m-d H:i:s'),
        'healthy' => $anomalyCount === 0,
        'anomaly_count' => $anomalyCount,
        'reports' => $reports,
    ];
}

function finance_dump_database_via_pdo(string $outputFile): array
{
    $config = (array) config('database');
    $pdo = Database::connection();
    $resolvedOutput = finance_resolve_path($outputFile);
    $handle = fopen($resolvedOutput, 'wb');

    if (!is_resource($handle)) {
        throw new RuntimeException('Unable to open the backup file for writing: ' . $resolvedOutput);
    }

    try {
        fwrite($handle, '-- Chama backup generated at ' . date('Y-m-d H:i:s') . PHP_EOL);
        fwrite($handle, '-- Generated by PDO fallback exporter' . PHP_EOL . PHP_EOL);
        fwrite($handle, 'SET FOREIGN_KEY_CHECKS=0;' . PHP_EOL);
        fwrite(
            $handle,
            'CREATE DATABASE IF NOT EXISTS '
            . finance_quote_identifier((string) $config['database'])
            . ' CHARACTER SET '
            . (string) $config['charset']
            . ' COLLATE '
            . (string) config('database.collation', 'utf8mb4_unicode_ci')
            . ';' . PHP_EOL
        );
        fwrite($handle, 'USE ' . finance_quote_identifier((string) $config['database']) . ';' . PHP_EOL . PHP_EOL);

        $tables = finance_schema_objects('BASE TABLE');
        $views = finance_schema_objects('VIEW');

        foreach ($tables as $table) {
            $quotedTable = finance_quote_identifier($table);
            $create = $pdo->query('SHOW CREATE TABLE ' . $quotedTable);
            $row = $create === false ? false : $create->fetch();

            if ($row === false) {
                throw new RuntimeException('Unable to read the schema for table ' . $table . '.');
            }

            fwrite($handle, 'DROP TABLE IF EXISTS ' . $quotedTable . ';' . PHP_EOL);
            fwrite($handle, (string) ($row['Create Table'] ?? '') . ';' . PHP_EOL);
            finance_dump_table_rows($handle, $pdo, $table);
            fwrite($handle, PHP_EOL);
        }

        foreach ($views as $view) {
            $quotedView = finance_quote_identifier($view);
            $create = $pdo->query('SHOW CREATE VIEW ' . $quotedView);
            $row = $create === false ? false : $create->fetch();

            if ($row === false) {
                throw new RuntimeException('Unable to read the schema for view ' . $view . '.');
            }

            fwrite($handle, 'DROP VIEW IF EXISTS ' . $quotedView . ';' . PHP_EOL);
            fwrite($handle, (string) ($row['Create View'] ?? '') . ';' . PHP_EOL . PHP_EOL);
        }

        fwrite($handle, 'SET FOREIGN_KEY_CHECKS=1;' . PHP_EOL);
    } finally {
        fclose($handle);
    }

    return [
        'exit_code' => 0,
        'stdout' => 'Backup exported through PDO fallback.',
        'stderr' => '',
    ];
}

function finance_dump_table_rows($handle, PDO $pdo, string $table): void
{
    $statement = $pdo->query('SELECT * FROM ' . finance_quote_identifier($table));

    if ($statement === false) {
        throw new RuntimeException('Unable to read rows from table ' . $table . '.');
    }

    $buffer = [];
    $columns = null;
    $chunkSize = 250;

    while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
        $columns ??= array_keys($row);
        $buffer[] = '(' . implode(', ', array_map(static fn ($value): string => finance_sql_value($pdo, $value), array_values($row))) . ')';

        if (count($buffer) >= $chunkSize) {
            finance_write_insert_chunk($handle, $table, $columns, $buffer);
            $buffer = [];
        }
    }

    if ($buffer !== [] && $columns !== null) {
        finance_write_insert_chunk($handle, $table, $columns, $buffer);
    }
}

function finance_write_insert_chunk($handle, string $table, array $columns, array $rows): void
{
    fwrite(
        $handle,
        'INSERT INTO '
        . finance_quote_identifier($table)
        . ' ('
        . implode(', ', array_map(static fn (string $column): string => finance_quote_identifier($column), $columns))
        . ') VALUES' . PHP_EOL
        . implode(',' . PHP_EOL, $rows)
        . ';' . PHP_EOL
    );
}

function finance_sql_value(PDO $pdo, mixed $value): string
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

function finance_quote_identifier(string $identifier): string
{
    return '`' . str_replace('`', '``', $identifier) . '`';
}

function finance_schema_objects(string $type): array
{
    $statement = Database::connection()->prepare(
        'SELECT TABLE_NAME
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_TYPE = :table_type
         ORDER BY TABLE_NAME ASC'
    );
    $statement->execute(['table_type' => $type]);

    return array_map(
        static fn (array $row): string => (string) $row['TABLE_NAME'],
        $statement->fetchAll(PDO::FETCH_ASSOC)
    );
}

function finance_restore_dump_via_pdo(string $inputFile): array
{
    $sql = file_get_contents($inputFile);

    if ($sql === false) {
        throw new RuntimeException('Unable to read the SQL dump for restore: ' . $inputFile);
    }

    $pdo = finance_server_connection();

    foreach (finance_split_sql_statements($sql) as $statement) {
        $trimmed = trim($statement);

        if ($trimmed === '') {
            continue;
        }

        $pdo->exec($trimmed);
    }

    return [
        'exit_code' => 0,
        'stdout' => 'Restore imported through PDO fallback.',
        'stderr' => '',
    ];
}

function finance_server_connection(): PDO
{
    $config = (array) config('database');

    return new PDO(
        sprintf(
            'mysql:host=%s;port=%s;charset=%s',
            (string) $config['host'],
            (string) $config['port'],
            (string) $config['charset']
        ),
        (string) $config['username'],
        (string) $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function finance_split_sql_statements(string $sql): array
{
    $statements = [];
    $buffer = '';
    $length = strlen($sql);
    $inSingleQuote = false;
    $inDoubleQuote = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($index = 0; $index < $length; $index++) {
        $char = $sql[$index];
        $next = $index + 1 < $length ? $sql[$index + 1] : null;

        if ($inLineComment) {
            if ($char === "\n") {
                $inLineComment = false;
            }

            continue;
        }

        if ($inBlockComment) {
            if ($char === '*' && $next === '/') {
                $inBlockComment = false;
                $index++;
            }

            continue;
        }

        if (!$inSingleQuote && !$inDoubleQuote) {
            if ($char === '#' || ($char === '-' && $next === '-')) {
                $inLineComment = true;
                $index += $char === '-' ? 1 : 0;
                continue;
            }

            if ($char === '/' && $next === '*') {
                $inBlockComment = true;
                $index++;
                continue;
            }
        }

        $buffer .= $char;

        if ($char === "'" && !$inDoubleQuote) {
            $escapedByBackslash = $index > 0 && $sql[$index - 1] === '\\';
            $escapedByDoubleQuote = $next === "'";

            if (!$escapedByBackslash) {
                if ($inSingleQuote && $escapedByDoubleQuote) {
                    $buffer .= "'";
                    $index++;
                    continue;
                }

                $inSingleQuote = !$inSingleQuote;
            }
        } elseif ($char === '"' && !$inSingleQuote) {
            $escapedByBackslash = $index > 0 && $sql[$index - 1] === '\\';

            if (!$escapedByBackslash) {
                $inDoubleQuote = !$inDoubleQuote;
            }
        } elseif ($char === ';' && !$inSingleQuote && !$inDoubleQuote) {
            $statement = trim($buffer);

            if ($statement !== '') {
                $statements[] = $statement;
            }

            $buffer = '';
        }
    }

    $tail = trim($buffer);

    if ($tail !== '') {
        $statements[] = $tail;
    }

    return $statements;
}
