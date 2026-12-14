<?php
$balanceSheetExportName = 'BALANCE_SHEET_AS_AT_' . strtoupper(date('d_M_Y'));
$balanceSheetPdfPayload = [
    'report_type' => 'balance_sheet',
    'orientation' => 'portrait',
    'title' => 'Balance Sheet',
    'subtitle' => 'Statement of financial position arranged in balance sheet order.',
    'chama_name' => (string) ($chama['name'] ?? 'Chama'),
    'generated_on' => date('Y-m-d'),
    'as_at' => date('Y-m-d'),
    'cutover_date' => (string) ($balanceSheet['policy_cutover_date'] ?? ''),
    'status' => $balanceSheet['is_balanced'] ? 'Balanced' : 'Not balanced',
    'assets' => array_map(static fn (array $line): array => [
        'label' => (string) ($line['label'] ?? ''),
        'amount' => (float) ($line['amount'] ?? 0),
    ], $balanceSheet['assets'] ?? []),
    'liabilities' => array_map(static fn (array $line): array => [
        'label' => (string) ($line['label'] ?? ''),
        'amount' => (float) ($line['amount'] ?? 0),
    ], $balanceSheet['liabilities'] ?? []),
    'equity' => array_map(static fn (array $line): array => [
        'label' => (string) ($line['label'] ?? ''),
        'amount' => (float) ($line['amount'] ?? 0),
    ], $balanceSheet['equity'] ?? []),
    'memorandum' => array_map(static fn (array $line): array => [
        'label' => (string) ($line['label'] ?? ''),
        'amount' => (float) ($line['amount'] ?? 0),
    ], $balanceSheet['memorandum'] ?? []),
    'totals' => [
        'assets' => (float) ($balanceSheet['total_assets'] ?? 0),
        'liabilities' => (float) ($balanceSheet['total_liabilities'] ?? 0),
        'equity' => (float) ($balanceSheet['total_equity'] ?? 0),
        'liabilities_and_equity' => (float) ($balanceSheet['total_liabilities_and_equity'] ?? 0),
        'difference' => (float) ($balanceSheet['difference'] ?? 0),
    ],
];
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Balance Sheet</h1>
        <p class="small-muted mb-0">A live balance sheet view of cash, loan principal receivables, member savings obligations, and equity movement.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <button
            class="btn btn-outline-dark"
            type="button"
            data-accounting-pdf-export
            data-export-payload-id="balance-sheet-pdf-data"
            data-export-name="<?= e($balanceSheetExportName) ?>"
            data-verification-endpoint="<?= e(url('api/reports/document-verifications')) ?>"
        >
            Download PDF
        </button>
        <span class="badge text-bg-light rounded-pill px-3 py-2">Cutover <?= e(format_date((string) ($balanceSheet['policy_cutover_date'] ?? ''), 'd M Y')) ?></span>
        <span class="badge <?= $balanceSheet['is_balanced'] ? 'badge-soft' : 'text-bg-danger' ?> rounded-pill px-3 py-2">
            <?= $balanceSheet['is_balanced'] ? 'Balanced' : 'Not balanced' ?>
        </span>
        <span class="badge text-bg-light rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Total assets</div>
            <p class="metric-value <?= e(negative_value_class($balanceSheet['total_assets'])) ?>"><?= e(format_money($balanceSheet['total_assets'])) ?></p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Liabilities + equity</div>
            <p class="metric-value <?= e(negative_value_class($balanceSheet['total_liabilities_and_equity'])) ?>"><?= e(format_money($balanceSheet['total_liabilities_and_equity'])) ?></p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="metric-card">
            <div class="metric-label">Difference</div>
            <p class="metric-value <?= e(abs((float) $balanceSheet['difference']) <= 0.009 ? '' : 'text-negative') ?>"><?= e(format_money($balanceSheet['difference'])) ?></p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="app-card balance-sheet-panel">
            <div class="section-title">Assets</div>
            <?php foreach ($balanceSheet['assets'] as $line): ?>
                <div class="balance-sheet-line">
                    <span><?= e($line['label']) ?></span>
                    <strong class="<?= e(negative_value_class($line['amount'])) ?>"><?= e(format_money($line['amount'])) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="balance-sheet-total">
                <span>Total assets</span>
                <strong class="<?= e(negative_value_class($balanceSheet['total_assets'])) ?>"><?= e(format_money($balanceSheet['total_assets'])) ?></strong>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="app-card balance-sheet-panel">
            <div class="section-title">Liabilities</div>
            <?php foreach ($balanceSheet['liabilities'] as $line): ?>
                <div class="balance-sheet-line">
                    <span><?= e($line['label']) ?></span>
                    <strong class="<?= e(negative_value_class($line['amount'])) ?>"><?= e(format_money($line['amount'])) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="balance-sheet-total">
                <span>Total liabilities</span>
                <strong class="<?= e(negative_value_class($balanceSheet['total_liabilities'])) ?>"><?= e(format_money($balanceSheet['total_liabilities'])) ?></strong>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="app-card balance-sheet-panel">
            <div class="section-title">Equity</div>
            <?php foreach ($balanceSheet['equity'] as $line): ?>
                <div class="balance-sheet-line">
                    <span><?= e($line['label']) ?></span>
                    <strong class="<?= e(negative_value_class($line['amount'])) ?>"><?= e(format_money($line['amount'])) ?></strong>
                </div>
            <?php endforeach; ?>
            <div class="balance-sheet-total">
                <span>Total equity</span>
                <strong class="<?= e(negative_value_class($balanceSheet['total_equity'])) ?>"><?= e(format_money($balanceSheet['total_equity'])) ?></strong>
            </div>
        </div>
    </div>
</div>

<div class="app-card mt-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div>
            <div class="section-title mb-1">Balance status</div>
            <div class="small-muted">The balance sheet compares independently derived assets with liabilities and equity on a cash-realized basis.</div>
        </div>
        <div class="small-muted <?= $balanceSheet['is_balanced'] ? '' : 'text-negative fw-semibold' ?>">
            <?= $balanceSheet['is_balanced'] ? 'The books are balanced.' : 'The books are not balanced. Check the red difference and recent transactions.' ?>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Memorandum item</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($balanceSheet['memorandum'] as $line): ?>
                    <tr>
                        <td><?= e($line['label']) ?></td>
                        <td class="text-end <?= e(negative_value_class(-1 * (float) $line['amount'])) ?>"><?= e(format_money($line['amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script id="balance-sheet-pdf-data" type="application/json"><?= json_encode($balanceSheetPdfPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
