<?php

declare(strict_types=1);

require __DIR__ . '/finance_cli_helpers.php';

try {
    $options = finance_cli_options($argv);
    $config = (array) config('database');
    $backupDir = finance_ensure_directory((string) ($options['dir'] ?? finance_default_backup_dir()));
    $outputPath = isset($options['output'])
        ? finance_resolve_path((string) $options['output'])
        : $backupDir . DIRECTORY_SEPARATOR . (string) $config['database'] . '_backup_' . date('Ymd_His') . '.sql';

    $backup = finance_dump_database($outputPath);
    $integrity = finance_integrity_reports(isset($options['chama']) ? (int) $options['chama'] : null);
    $metadataPath = isset($options['metadata'])
        ? finance_resolve_path((string) $options['metadata'])
        : finance_metadata_path($backup['path']);
    $metadata = [
        'generated_at' => date('Y-m-d H:i:s'),
        'database' => $config['database'],
        'sql_dump_path' => $backup['path'],
        'sql_dump_sha256' => hash_file('sha256', $backup['path']),
        'sql_dump_size_bytes' => filesize($backup['path']) ?: 0,
        'mysqldump_binary' => $backup['binary'],
        'integrity' => $integrity,
    ];

    finance_write_json($metadataPath, $metadata);

    echo 'Backup created: ' . $backup['path'] . PHP_EOL;
    echo 'Metadata file: ' . $metadataPath . PHP_EOL;
    echo 'SHA-256: ' . $metadata['sql_dump_sha256'] . PHP_EOL;
    echo 'Integrity anomalies: ' . $integrity['anomaly_count'] . PHP_EOL;

    if ($integrity['anomaly_count'] > 0) {
        echo 'Warning: the SQL dump completed, but ledger verification found anomalies. Review the metadata report.' . PHP_EOL;

        if (isset($options['fail-on-integrity'])) {
            exit(1);
        }
    }
} catch (Throwable $throwable) {
    file_put_contents('php://stderr', $throwable->getMessage() . PHP_EOL);
    exit(1);
}
