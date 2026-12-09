<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap/app.php';

$config = config('database');

$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $config['host'], $config['port'], $config['database'], $config['charset']),
    $config['username'],
    $config['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

foreach (glob(base_path('database/seeders/*.sql')) ?: [] as $file) {
    echo 'Running seeder: ' . basename($file) . PHP_EOL;
    runSqlStatements($pdo, (string) file_get_contents($file));
}

refreshAccountingSnapshots();

echo 'Seed data loaded successfully.' . PHP_EOL;

function runSqlStatements(PDO $pdo, string $sql): void
{
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];

    foreach ($statements as $statement) {
        $statement = trim($statement);

        if ($statement === '') {
            continue;
        }

        // Seed data should target the database selected by configuration, not
        // the legacy hard-coded USE chama statement in the SQL file.
        if (preg_match('/^USE\\s+/i', $statement) === 1) {
            continue;
        }

        $pdo->exec($statement);
    }
}

function refreshAccountingSnapshots(): void
{
    $statement = App\Core\Database::connection()->query('SELECT id FROM chamas ORDER BY id ASC');

    if ($statement === false) {
        return;
    }

    $accountingService = new App\Services\AccountingService();

    foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $chamaId) {
        $accountingService->recalculateLedger((int) $chamaId);
        $accountingService->refreshPolicyAnchors((int) $chamaId);
    }

    echo 'Ledger balances and policy anchors refreshed after seeding.' . PHP_EOL;
}
