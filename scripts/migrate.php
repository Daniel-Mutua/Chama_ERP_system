<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap/app.php';

$config = config('database');

$pdo = migrationConnection($config);

foreach (glob(base_path('database/migrations/*.sql')) ?: [] as $file) {
    echo 'Running migration: ' . basename($file) . PHP_EOL;
    runSqlStatements($pdo, (string) file_get_contents($file));
}

refreshAccountingSnapshots();

echo 'Migrations completed successfully.' . PHP_EOL;

function runSqlStatements(PDO $pdo, string $sql): void
{
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];

    foreach ($statements as $statement) {
        $statement = trim($statement);

        if ($statement === '') {
            continue;
        }

        // The connection has already selected the configured database. Legacy
        // migration files contain USE chama and an initial CREATE DATABASE,
        // which would otherwise defeat a managed database's configured name.
        if (isDatabaseBootstrapStatement($statement)) {
            continue;
        }

        try {
            $pdo->exec($statement);
        } catch (PDOException $exception) {
            if (shouldIgnoreMigrationException($exception)) {
                continue;
            }

            throw $exception;
        }
    }
}

function migrationConnection(array $config): PDO
{
    try {
        return new PDO(migrationDatabaseDsn($config), $config['username'], $config['password'], migrationPdoOptions());
    } catch (PDOException $exception) {
        if (!isUnknownDatabaseException($exception)) {
            throw $exception;
        }
    }

    // Local and first-run environments can create the configured database.
    // Managed platforms commonly provision it first, so this path is skipped
    // there and does not require CREATE DATABASE permissions.
    $server = new PDO(migrationServerDsn($config), $config['username'], $config['password'], migrationPdoOptions());
    $database = '`' . str_replace('`', '``', (string) $config['database']) . '`';
    $server->exec(
        'CREATE DATABASE IF NOT EXISTS ' . $database
        . ' CHARACTER SET ' . (string) $config['charset']
        . ' COLLATE ' . (string) config('database.collation', 'utf8mb4_unicode_ci')
    );

    return new PDO(migrationDatabaseDsn($config), $config['username'], $config['password'], migrationPdoOptions());
}

function migrationDatabaseDsn(array $config): string
{
    return sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );
}

function migrationServerDsn(array $config): string
{
    return sprintf('mysql:host=%s;port=%s;charset=%s', $config['host'], $config['port'], $config['charset']);
}

function migrationPdoOptions(): array
{
    return [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
}

function isUnknownDatabaseException(PDOException $exception): bool
{
    return (int) ($exception->errorInfo[1] ?? 0) === 1049;
}

function isDatabaseBootstrapStatement(string $statement): bool
{
    return preg_match('/^(?:CREATE\\s+DATABASE|USE\\s+)/i', ltrim($statement)) === 1;
}

function shouldIgnoreMigrationException(PDOException $exception): bool
{
    $message = $exception->getMessage();

    return str_contains($message, 'Duplicate column name')
        || str_contains($message, 'Duplicate key name')
        || str_contains($message, 'Duplicate foreign key constraint name')
        || str_contains($message, 'already exists');
}

function refreshAccountingSnapshots(): void
{
    try {
        $statement = App\Core\Database::connection()->query('SELECT id FROM chamas ORDER BY id ASC');
    } catch (Throwable $throwable) {
        return;
    }

    if ($statement === false) {
        return;
    }

    $accountingService = new App\Services\AccountingService();

    foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $chamaId) {
        $accountingService->recalculateLedger((int) $chamaId);
        $accountingService->refreshPolicyAnchors((int) $chamaId);
    }

    echo 'Ledger balances and policy anchors refreshed.' . PHP_EOL;
}
