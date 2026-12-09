<?php

declare(strict_types=1);

require __DIR__ . '/finance_cli_helpers.php';

try {
    $options = finance_cli_options($argv);
    $report = finance_integrity_reports(isset($options['chama']) ? (int) $options['chama'] : null);

    if (isset($options['output'])) {
        finance_write_json((string) $options['output'], $report);
    }

    $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    if ($json === false) {
        throw new RuntimeException('Failed to encode the integrity report.');
    }

    echo $json . PHP_EOL;

    if ((int) $report['anomaly_count'] > 0) {
        exit(1);
    }
} catch (Throwable $throwable) {
    file_put_contents('php://stderr', $throwable->getMessage() . PHP_EOL);
    exit(1);
}
