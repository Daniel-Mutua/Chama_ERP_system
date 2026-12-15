<?php
$currentMember = current_member();
$selectedMemberName = 'All members';

foreach ($members as $memberOption) {
    if ((int) $selectedMemberId === (int) ($memberOption['id'] ?? 0)) {
        $selectedMemberName = (string) ($memberOption['full_name'] ?? 'All members');
        break;
    }
}

$selectedSourceTypeLabel = $selectedSourceType !== ''
    ? ucfirst(str_replace('_', ' ', $selectedSourceType))
    : 'All transaction types';
$ledgerTransactionsForExport = array_reverse($transactions);
$ledgerTotalDebits = 0.0;
$ledgerTotalCredits = 0.0;
$ledgerTotalTransactionCost = 0.0;

$ledgerExportRows = array_map(static function (array $transaction) use (&$ledgerTotalDebits, &$ledgerTotalCredits, &$ledgerTotalTransactionCost): array {
    $amount = (float) ($transaction['amount'] ?? 0);
    $transactionCost = (float) ($transaction['transaction_cost'] ?? 0);
    $isDebit = ($transaction['entry_type'] ?? '') === 'debit';

    if ($isDebit) {
        $ledgerTotalDebits += $amount;
    } else {
        $ledgerTotalCredits += $amount;
    }

    $ledgerTotalTransactionCost += $transactionCost;

    return [
        'date' => (string) ($transaction['transaction_date'] ?? ''),
        'particulars' => (string) ($transaction['description'] ?? ''),
        'member' => (string) ($transaction['full_name'] ?? 'Chama'),
        'reference' => (string) ($transaction['reference_code'] ?? ''),
        'debit' => $isDebit ? $amount : null,
        'credit' => $isDebit ? null : $amount,
        'transaction_cost' => $transactionCost,
        'balance_after' => (float) ($transaction['balance_after'] ?? 0),
        'type_label' => ucfirst(str_replace('_', ' ', (string) ($transaction['source_type'] ?? ''))),
    ];
}, $ledgerTransactionsForExport);

$ledgerOpeningBalance = $ledgerTransactionsForExport !== []
    ? (float) ($ledgerTransactionsForExport[0]['opening_balance'] ?? 0)
    : 0.0;
$ledgerClosingBalance = $ledgerTransactionsForExport !== []
    ? (float) ($ledgerTransactionsForExport[count($ledgerTransactionsForExport) - 1]['balance_after'] ?? 0)
    : $ledgerOpeningBalance;
$ledgerExportName = 'LEDGER_AS_AT_' . strtoupper(date('d_M_Y'));
$ledgerPdfPayload = [
    'report_type' => 'ledger',
    'orientation' => 'landscape',
    'title' => 'General Ledger',
    'subtitle' => 'Chronological ledger arranged with debit, credit, cost, and running balance columns.',
    'chama_name' => (string) ($chama['name'] ?? 'Chama'),
    'generated_on' => date('Y-m-d'),
    'filters' => [
        'member' => $selectedMemberName,
        'type' => $selectedSourceTypeLabel,
    ],
    'summary' => [
        'transaction_count' => count($ledgerExportRows),
        'opening_balance' => $ledgerOpeningBalance,
        'total_debits' => round($ledgerTotalDebits, 2),
        'total_credits' => round($ledgerTotalCredits, 2),
        'total_transaction_cost' => round($ledgerTotalTransactionCost, 2),
        'closing_balance' => $ledgerClosingBalance,
    ],
    'rows' => $ledgerExportRows,
];
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Ledger</h1>
        <p class="small-muted mb-0">Every transaction updates the running account balance, cumulative transaction cost, and tamper-evident ledger chain here.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (in_array(($currentMember['access_role'] ?? ''), ['admin', 'treasurer'], true)): ?>
            <a class="btn btn-outline-dark" href="<?= e(url('reports')) ?>">Open reports</a>
        <?php endif; ?>
        <button
            class="btn btn-outline-dark"
            type="button"
            data-accounting-pdf-export
            data-export-payload-id="ledger-pdf-data"
            data-export-name="<?= e($ledgerExportName) ?>"
            data-verification-endpoint="<?= e(url('api/reports/document-verifications')) ?>"
        >
            Download PDF
        </button>
        <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
    </div>
</div>

<div class="app-card">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div class="section-title mb-0">Transaction ledger</div>
        <form method="get" action="<?= e(url('ledger')) ?>" class="d-flex flex-column flex-md-row gap-2">
            <select class="form-select" name="member_id">
                <option value="">All members</option>
                <?php foreach ($members as $member): ?>
                    <option value="<?= (int) $member['id'] ?>" <?= (int) $selectedMemberId === (int) $member['id'] ? 'selected' : '' ?>>
                        <?= e($member['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select class="form-select" name="source_type">
                <option value="">All transaction types</option>
                <?php foreach (['contribution', 'loan_disbursement', 'loan_repayment', 'expense', 'merry_go_round_payout', 'adjustment', 'reversal'] as $type): ?>
                    <option value="<?= e($type) ?>" <?= $selectedSourceType === $type ? 'selected' : '' ?>>
                        <?= e(ucfirst(str_replace('_', ' ', $type))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-dark" type="submit">Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Member</th>
                    <th>Type</th>
                    <th>Reference</th>
                    <th class="text-end">Gross</th>
                    <th class="text-end">Cost</th>
                    <th class="text-end">Net Effect</th>
                    <th class="text-end">Balance After</th>
                    <th class="text-end">Cumulative Cost</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><?= e(format_date($transaction['transaction_date'], 'd M Y')) ?></td>
                        <td><?= e($transaction['description']) ?></td>
                        <td><?= e($transaction['full_name'] ?? 'Chama') ?></td>
                        <td><span class="badge text-bg-light"><?= e(str_replace('_', ' ', $transaction['source_type'])) ?></span></td>
                        <td><?= e($transaction['reference_code'] ?: '-') ?></td>
                        <td class="text-end"><?= e(($transaction['entry_type'] === 'credit' ? '+' : '-') . number_format((float) $transaction['amount'], 2)) ?></td>
                        <td class="text-end"><?= e(format_money($transaction['transaction_cost'])) ?></td>
                        <td class="text-end <?= (float) $transaction['net_amount'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= e(number_format((float) $transaction['net_amount'], 2)) ?></td>
                        <td class="text-end fw-semibold <?= e(negative_value_class($transaction['balance_after'])) ?>"><?= e(format_money($transaction['balance_after'])) ?></td>
                        <td class="text-end"><?= e(format_money($transaction['cumulative_transaction_cost'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="10" class="text-center small-muted py-4">No transactions found for the selected filter.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script id="ledger-pdf-data" type="application/json"><?= json_encode($ledgerPdfPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
