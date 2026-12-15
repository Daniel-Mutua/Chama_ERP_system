<?php
$selectedMemberName = 'All members';

foreach ($members as $memberOption) {
    if ((int) ($filters['member_id'] ?? 0) === (int) ($memberOption['id'] ?? 0)) {
        $selectedMemberName = (string) ($memberOption['full_name'] ?? 'All members');
        break;
    }
}

$selectedSourceTypeLabel = $filters['source_type'] !== ''
    ? ucfirst(str_replace('_', ' ', (string) $filters['source_type']))
    : 'All types';
$selectedPaymentMethodLabel = $filters['payment_method'] !== ''
    ? strtoupper((string) $filters['payment_method'])
    : 'All methods';
$cashbookExportName = 'CASHBOOK_' . strtoupper(str_replace('-', '_', (string) $filters['date_from'])) . '_TO_' . strtoupper(str_replace('-', '_', (string) $filters['date_to']));
$cashbookPdfPayload = [
    'report_type' => 'cashbook',
    'orientation' => 'landscape',
    'title' => 'Cash Book',
    'subtitle' => 'Receipts and payments cash book laid out with opening and running balance control.',
    'chama_name' => (string) ($chama['name'] ?? 'Chama'),
    'generated_on' => date('Y-m-d'),
    'period_from' => (string) ($filters['date_from'] ?? ''),
    'period_to' => (string) ($filters['date_to'] ?? ''),
    'filters' => [
        'member' => $selectedMemberName,
        'type' => $selectedSourceTypeLabel,
        'payment_method' => $selectedPaymentMethodLabel,
    ],
    'summary' => [
        'opening_balance' => (float) ($summary['opening_balance'] ?? 0),
        'total_receipts' => (float) ($summary['total_receipts'] ?? 0),
        'total_payments' => (float) ($summary['total_payments'] ?? 0),
        'total_transaction_cost' => (float) ($summary['total_transaction_cost'] ?? 0),
        'closing_balance' => (float) ($summary['closing_balance'] ?? 0),
        'transaction_count' => (int) ($summary['transaction_count'] ?? 0),
    ],
    'rows' => array_map(static function (array $row): array {
        $memberName = trim((string) ($row['member_name'] ?? ''));
        $paymentMethod = strtoupper(trim((string) ($row['payment_method'] ?? '')));
        $detailParts = array_filter([$memberName, $paymentMethod], static fn (string $value): bool => $value !== '');

        return [
            'date' => (string) ($row['event_date'] ?? ''),
            'particulars' => (string) ($row['particulars'] ?? ''),
            'detail' => implode(' | ', $detailParts),
            'reference' => (string) ($row['reference'] ?? ''),
            'receipt' => $row['receipt'] !== null ? (float) $row['receipt'] : null,
            'payment' => $row['payment'] !== null ? (float) $row['payment'] : null,
            'transaction_cost' => $row['transaction_cost'] !== null ? (float) $row['transaction_cost'] : null,
            'running_balance' => (float) ($row['running_balance'] ?? 0),
            'source_label' => (string) ($row['source_label'] ?? ''),
        ];
    }, $rows),
];
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Cash Book</h1>
        <p class="small-muted mb-0">Single-column cashbook showing receipts, payments, transaction costs, and running cash balance.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button
            class="btn btn-outline-dark"
            type="button"
            data-accounting-pdf-export
            data-export-payload-id="cashbook-pdf-data"
            data-export-name="<?= e($cashbookExportName) ?>"
            data-verification-endpoint="<?= e(url('api/reports/document-verifications')) ?>"
        >
            Download PDF
        </button>
        <a class="btn btn-outline-dark" href="<?= e(url('reports/cashbook.csv?' . http_build_query([
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
            'member_id' => $filters['member_id'] ?? '',
            'source_type' => $filters['source_type'],
            'payment_method' => $filters['payment_method'],
        ]))) ?>">Download CSV</a>
        <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
    </div>
</div>

<div class="app-card mb-4">
    <form method="get" action="<?= e(url('cashbook')) ?>" class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label" for="cashbook_date_from">From</label>
            <input class="form-control" id="cashbook_date_from" type="date" name="date_from" value="<?= e($filters['date_from']) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label" for="cashbook_date_to">To</label>
            <input class="form-control" id="cashbook_date_to" type="date" name="date_to" value="<?= e($filters['date_to']) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="cashbook_member_id">Member</label>
            <select class="form-select" id="cashbook_member_id" name="member_id">
                <option value="">All members</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?= (int) $member['id'] ?>" <?= (int) ($filters['member_id'] ?? 0) === (int) $member['id'] ? 'selected' : '' ?>>
                        <?= e($member['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="cashbook_source_type">Type</label>
            <select class="form-select" id="cashbook_source_type" name="source_type">
                <option value="">All types</option>
                <?php foreach ($sourceTypeOptions as $type): ?>
                    <option value="<?= e($type) ?>" <?= $filters['source_type'] === $type ? 'selected' : '' ?>>
                        <?= e(ucfirst(str_replace('_', ' ', $type))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="cashbook_payment_method">Method</label>
            <select class="form-select" id="cashbook_payment_method" name="payment_method">
                <option value="">All methods</option>
                <?php foreach ($paymentMethodOptions as $method): ?>
                    <option value="<?= e($method) ?>" <?= $filters['payment_method'] === $method ? 'selected' : '' ?>>
                        <?= e(strtoupper($method)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button class="btn btn-outline-dark" type="submit">Apply</button>
        </div>
        <div class="col-md-12 d-flex justify-content-end">
            <a class="btn btn-link px-0" href="<?= e(url('cashbook')) ?>">Reset filters</a>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4 col-lg-2">
        <div class="metric-card">
            <div class="metric-label">Opening</div>
            <p class="metric-value <?= e(negative_value_class($summary['opening_balance'])) ?>"><?= e(format_money($summary['opening_balance'])) ?></p>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="metric-card">
            <div class="metric-label">Receipts</div>
            <p class="metric-value text-success"><?= e(format_money($summary['total_receipts'])) ?></p>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="metric-card">
            <div class="metric-label">Payments</div>
            <p class="metric-value text-danger"><?= e(format_money($summary['total_payments'])) ?></p>
        </div>
    </div>
    <div class="col-md-4 col-lg-3">
        <div class="metric-card">
            <div class="metric-label">Transaction Cost</div>
            <p class="metric-value"><?= e(format_money($summary['total_transaction_cost'])) ?></p>
        </div>
    </div>
    <div class="col-md-4 col-lg-3">
        <div class="metric-card">
            <div class="metric-label">Closing Balance</div>
            <p class="metric-value <?= e(negative_value_class($summary['closing_balance'])) ?>"><?= e(format_money($summary['closing_balance'])) ?></p>
        </div>
    </div>
</div>

<div class="app-card">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div class="section-title mb-0">Cashbook entries</div>
        <div class="small-muted"><?= e((string) $summary['transaction_count']) ?> transaction(s) in selected period.</div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Particulars</th>
                    <th>Reference</th>
                    <th class="text-end">Receipt</th>
                    <th class="text-end">Payment</th>
                    <th class="text-end">Transaction Cost</th>
                    <th class="text-end">Running Balance</th>
                    <th>Source</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e(format_date((string) $row['event_date'], 'd M Y')) ?></td>
                        <td>
                            <div><?= e((string) $row['particulars']) ?></div>
                            <?php
                                $memberName = trim((string) ($row['member_name'] ?? ''));
                                $paymentMethod = strtoupper(trim((string) ($row['payment_method'] ?? '')));
                                $metaParts = array_filter([$memberName, $paymentMethod], static fn (string $value): bool => $value !== '');
                            ?>
                            <?php if ($metaParts !== []): ?>
                                <div class="small-muted"><?= e(implode(' | ', $metaParts)) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['reference'] ?? '-') ?></td>
                        <td class="text-end text-success"><?= $row['receipt'] !== null ? e(number_format((float) $row['receipt'], 2)) : '-' ?></td>
                        <td class="text-end text-danger"><?= $row['payment'] !== null ? e(number_format((float) $row['payment'], 2)) : '-' ?></td>
                        <td class="text-end"><?= $row['transaction_cost'] !== null ? e(number_format((float) $row['transaction_cost'], 2)) : '-' ?></td>
                        <td class="text-end fw-semibold <?= e(negative_value_class($row['running_balance'])) ?>"><?= e(format_money((float) $row['running_balance'])) ?></td>
                        <td><span class="badge text-bg-light"><?= e((string) $row['source_label']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script id="cashbook-pdf-data" type="application/json"><?= json_encode($cashbookPdfPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
