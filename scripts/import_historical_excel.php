<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap/app.php';

use App\Models\Chama;
use App\Services\HistoricalLedgerImportService;

$options = getopt('', ['file:', 'chama::', 'year::', 'user::', 'apply']);

$file = $options['file'] ?? null;

if ($file === null || trim((string) $file) === '') {
    fwrite(STDERR, "Usage: C:\\xampp\\php\\php.exe C:\\xampp\\htdocs\\scripts\\import_historical_excel.php --file=\"C:\\path\\ledger.xlsx\" --chama=2 [--year=2024] [--user=4] [--apply]\n");
    exit(1);
}

$chamaId = isset($options['chama']) ? (int) $options['chama'] : 0;

if ($chamaId <= 0) {
    fwrite(STDERR, "The --chama option is required so historical imports go into the correct group.\n");
    exit(1);
}

$year = isset($options['year']) ? (int) $options['year'] : 2024;
$apply = array_key_exists('apply', $options);
$chama = (new Chama())->find($chamaId);

if ($chama === null) {
    fwrite(STDERR, 'Chama not found for id ' . $chamaId . PHP_EOL);
    exit(1);
}

$createdByUserId = isset($options['user']) ? (int) $options['user'] : (int) $chama['created_by'];
$service = new HistoricalLedgerImportService();
$result = $service->import((string) $file, $chamaId, $createdByUserId, $year, !$apply);

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
