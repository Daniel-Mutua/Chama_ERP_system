<?php

declare(strict_types=1);

require __DIR__ . '/finance_cli_helpers.php';

try {
    $options = finance_cli_options($argv);
    $input = isset($options['file']) ? finance_resolve_path((string) $options['file']) : null;

    if ($input === null || $input === '') {
        throw new RuntimeException('Provide the SQL dump to restore using --file=C:\\path\\backup.sql');
    }

    $config = (array) config('database');
    $backupDir = finance_ensure_directory((string) ($options['dir'] ?? finance_default_backup_dir()));
    $timestamp = date('Ymd_His');
    $restoreReportPath = isset($options['report'])
        ? finance_resolve_path((string) $options['report'])
        : finance_metadata_path(
            $backupDir . DIRECTORY_SEPARATOR . (string) $config['database'] . '_restore_' . $timestamp . '.sql',
            '_report'
        );
    $preRestoreBackup = null;

    if (!isset($options['skip-pre-backup'])) {
        $preRestoreBackupPath = $backupDir . DIRECTORY_SEPARATOR . (string) $config['database'] . '_pre_restore_' . $timestamp . '.sql';
        $preRestoreBackup = finance_dump_database($preRestoreBackupPath);
        echo 'Pre-restore snapshot created: ' . $preRestoreBackup['path'] . PHP_EOL;
    }

    $restore = finance_restore_dump($input);
    echo 'Restore imported from: ' . $restore['path'] . PHP_EOL;

    $migration = null;

    if (!isset($options['skip-migrate'])) {
        $migration = finance_run_migrations();
        echo 'Post-restore migrations and ledger refresh completed.' . PHP_EOL;
    }

    $integrity = finance_integrity_reports(isset($options['chama']) ? (int) $options['chama'] : null);
    $report = [
        'restored_at' => date('Y-m-d H:i:s'),
        'database' => $config['database'],
        'source_dump_path' => $restore['path'],
        'source_dump_sha256' => hash_file('sha256', $restore['path']),
        'pre_restore_backup_path' => $preRestoreBackup['path'] ?? null,
        'mysql_binary' => $restore['binary'],
        'migration_output' => $migration['stdout'] ?? null,
        'integrity' => $integrity,
    ];

    finance_write_json($restoreReportPath, $report);

    echo 'Restore report: ' . $restoreReportPath . PHP_EOL;
    echo 'Integrity anomalies after restore: ' . $integrity['anomaly_count'] . PHP_EOL;

    if ($integrity['anomaly_count'] > 0) {
        echo 'Warning: restore finished, but ledger verification found anomalies. Review the restore report immediately.' . PHP_EOL;
        exit(1);
    }
} catch (Throwable $throwable) {
    file_put_contents('php://stderr', $throwable->getMessage() . PHP_EOL);
    exit(1);
}
