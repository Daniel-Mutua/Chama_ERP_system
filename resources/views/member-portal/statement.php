<?php require view_path('member-portal/partials/monthly-due-banner.php'); ?>
<?php
$statementVerificationEndpoint = url('api/reports/document-verifications');
$statementReportEndpoint = url('api/member-portal/statement-report');
$statementDefaultFrom = (string) ($statementExportFilters['available_from'] ?? ($member['joined_at'] ?? date('Y-m-d')));
$statementDefaultTo = (string) ($statementExportFilters['available_to'] ?? date('Y-m-d'));
$statementExportName = strtoupper(trim(preg_replace('/[^A-Z0-9]+/', '_', strtoupper((string) ($member['full_name'] ?? 'MEMBER'))) ?: 'MEMBER', '_')) . '_STATEMENT';
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">My Statement</h1>
        <p class="small-muted mb-0">This combines your contributions, manual loan repayments, and any loan disbursements linked to your account.</p>
    </div>
    <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
        <button
            class="btn btn-outline-dark"
            type="button"
            data-open-member-statement-modal
            data-member-id="<?= (int) $member['id'] ?>"
            data-member-name="<?= e($member['full_name']) ?>"
            data-member-status="My portal statement"
            data-statement-endpoint="<?= e($statementReportEndpoint) ?>"
            data-verification-endpoint="<?= e($statementVerificationEndpoint) ?>"
            data-statement-default-from="<?= e($statementDefaultFrom) ?>"
            data-statement-default-to="<?= e($statementDefaultTo) ?>"
            data-export-name="<?= e($statementExportName) ?>"
        >
            Statement PDF
        </button>
        <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Statement entries</div>
            <p class="metric-value"><?= e((string) $summary['entries']) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Paid in</div>
            <p class="metric-value"><?= e(format_money($summary['paid_in'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Paid out</div>
            <p class="metric-value"><?= e(format_money($summary['paid_out'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Interest booked</div>
            <p class="metric-value"><?= e(format_money($summary['interest'])) ?></p>
        </div>
    </div>
</div>

<div class="app-modal" data-app-modal="member-statement-export" hidden>
    <div class="app-modal__backdrop" data-close-modal></div>
    <div class="app-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="memberStatementExportTitle">
        <div class="app-modal__header">
            <div>
                <h2 class="h5 fw-bold mb-1" id="memberStatementExportTitle">Download member statement</h2>
                <p class="small-muted mb-0">Choose a date range or switch to all time, then the statement will download as a verified PDF.</p>
            </div>
            <button class="app-modal__close" type="button" data-close-modal aria-label="Close">&times;</button>
        </div>
        <div class="app-modal__body">
            <div class="app-modal__summary app-modal__summary--stacked" data-member-statement-export-summary></div>
            <form class="row g-3 mt-1" data-member-statement-export-form>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" id="member_statement_all_time" type="checkbox" checked>
                        <label class="form-check-label" for="member_statement_all_time">Download all time statement</label>
                    </div>
                    <div class="small-muted mt-1">Leave this checked to include your full statement history. Uncheck it to export a selected period.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="member_statement_date_from">From</label>
                    <input class="form-control" id="member_statement_date_from" type="date">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="member_statement_date_to">To</label>
                    <input class="form-control" id="member_statement_date_to" type="date">
                </div>
                <div class="col-12 d-flex justify-content-end gap-2">
                    <button class="btn btn-outline-dark" type="button" data-close-modal>Cancel</button>
                    <button class="btn btn-primary" type="button" data-member-statement-export-submit>Download PDF</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="app-card">
    <div class="section-title">Statement details</div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Entry</th>
                    <th>Reference</th>
                    <th class="text-end">Paid in</th>
                    <th class="text-end">Paid out</th>
                    <th class="text-end">Interest</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($statementRows as $row): ?>
                    <?php
                    $allocationParts = [];

                    if ((float) ($row['due_covered_amount'] ?? 0) > 0) {
                        $allocationParts[] = 'Due ' . format_money($row['due_covered_amount']);
                    }

                    if ((float) ($row['registration_fee_applied_amount'] ?? 0) > 0) {
                        $allocationParts[] = 'Reg fee ' . format_money($row['registration_fee_applied_amount']);
                    }

                    if ((float) ($row['loan_applied_amount'] ?? 0) > 0 && ($row['entry_type'] ?? '') === 'Contribution') {
                        $allocationParts[] = 'Loan ' . format_money($row['loan_applied_amount']);
                    }

                    if ((float) ($row['savings_applied_amount'] ?? 0) > 0) {
                        $allocationParts[] = 'Savings ' . format_money($row['savings_applied_amount']);
                    }
                    ?>
                    <tr>
                        <td><?= e(format_date($row['event_date'])) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($row['entry_type']) ?></div>
                            <?php if (!empty($row['schedule_type'])): ?>
                                <div class="small-muted"><?= e(ucfirst((string) $row['schedule_type'])) ?></div>
                            <?php endif; ?>
                            <?php if ($allocationParts !== []): ?>
                                <div class="small-muted"><?= e('Allocated to ' . implode(' | ', $allocationParts)) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['reference_no'] ?: '-') ?></td>
                        <td class="text-end"><?= e($row['paid_in'] !== null ? format_money($row['paid_in']) : '-') ?></td>
                        <td class="text-end"><?= e($row['paid_out'] !== null ? format_money($row['paid_out']) : '-') ?></td>
                        <td class="text-end"><?= e($row['interest'] !== null ? format_money($row['interest']) : '-') ?></td>
                        <td><?= e($row['notes'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($statementRows)): ?>
                    <tr>
                        <td colspan="7" class="text-center small-muted py-4">No statement rows are available for your account yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
