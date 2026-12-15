<?php
$isValid = $verification !== null && (int) ($verification['is_active'] ?? 0) === 1;
$payload = is_array($verification['payload'] ?? null) ? $verification['payload'] : [];
$reportTypeLabel = $verification !== null
    ? ucfirst(str_replace('_', ' ', (string) ($verification['report_type'] ?? 'document')))
    : 'Unknown document';
$moneySummaryKeys = [
    'opening_balance',
    'total_receipts',
    'total_payments',
    'total_transaction_cost',
    'closing_balance',
    'total_debits',
    'total_credits',
    'paid_in',
    'paid_out',
    'interest',
    'savings_balance',
    'due_outstanding_amount',
    'loan_outstanding_amount',
    'net_member_position',
];
?>

<div class="app-card border-0 shadow-sm">
    <div class="d-flex flex-column gap-3">
        <div>
            <span class="eyebrow"><?= $isValid ? 'Document Valid' : 'Verification Failed' ?></span>
            <h2 class="h3 fw-bold mt-2 mb-2">
                <?= $isValid ? 'This document is registered and valid.' : 'We could not validate this document.' ?>
            </h2>
            <p class="text-secondary mb-0">
                <?= $isValid
                    ? 'Use the details below to confirm the document code, report type, and reporting scope.'
                    : 'The verification code was not found or is no longer active. Confirm the QR code or 10-letter document code and try again.' ?>
            </p>
        </div>

        <div class="alert <?= $isValid ? 'alert-success' : 'alert-danger' ?> border-0 mb-0">
            <strong>Status:</strong> <?= $isValid ? 'Verified' : 'Invalid or unknown code' ?>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-label">Verification code</div>
                    <p class="metric-value mb-0"><?= e((string) ($verification['verification_code'] ?? 'Not available')) ?></p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="metric-card h-100">
                    <div class="metric-label">Document type</div>
                    <p class="metric-value mb-0"><?= e($isValid ? $reportTypeLabel : 'Unknown') ?></p>
                </div>
            </div>
        </div>

        <?php if ($isValid): ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="app-card h-100">
                        <div class="section-title mb-2">Issued document</div>
                        <div class="small-muted mb-2"><?= e((string) ($verification['document_title'] ?? 'Accounting report')) ?></div>
                        <div><strong>Chama:</strong> <?= e((string) ($verification['chama_name'] ?? 'Not recorded')) ?></div>
                        <div><strong>Issued on:</strong> <?= e(format_date((string) ($verification['created_at'] ?? ''), 'd M Y H:i')) ?></div>
                        <?php if (!empty($verification['scope_label'])): ?>
                            <div><strong>Scope:</strong> <?= e((string) $verification['scope_label']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="app-card h-100">
                        <div class="section-title mb-2">Recorded timeline</div>
                        <div><strong>As at:</strong> <?= e(format_date((string) ($verification['as_at_date'] ?? ''), 'd M Y')) ?></div>
                        <div><strong>Period from:</strong> <?= e(format_date((string) ($verification['period_from'] ?? ''), 'd M Y')) ?></div>
                        <div><strong>Period to:</strong> <?= e(format_date((string) ($verification['period_to'] ?? ''), 'd M Y')) ?></div>
                        <?php if (!empty($payload['status'])): ?>
                            <div><strong>Report status:</strong> <?= e((string) $payload['status']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <?php if (!empty($payload['summary']) && is_array($payload['summary'])): ?>
                <div class="app-card">
                    <div class="section-title mb-3">Recorded summary</div>
                    <div class="row g-3">
                        <?php foreach ($payload['summary'] as $label => $value): ?>
                            <div class="col-md-4">
                                <div class="metric-card h-100">
                                    <div class="metric-label"><?= e(ucfirst(str_replace('_', ' ', (string) $label))) ?></div>
                                    <p class="metric-value mb-0">
                                        <?php if (is_numeric($value) && in_array((string) $label, $moneySummaryKeys, true)): ?>
                                            <?= e(format_money((float) $value)) ?>
                                        <?php elseif (is_numeric($value)): ?>
                                            <?= e(number_format((float) $value, 0)) ?>
                                        <?php else: ?>
                                            <?= e((string) $value) ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
