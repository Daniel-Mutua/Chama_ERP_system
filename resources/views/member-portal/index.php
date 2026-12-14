<?php require view_path('member-portal/partials/monthly-due-banner.php'); ?>
<?php $privacySettings = $privacy['dashboard']['settings'] ?? null; ?>

<?php if (!empty($privacy['requires_consent']) && is_array($privacySettings)): ?>
    <div class="alert alert-warning border-0 mb-4">
        <div class="fw-semibold mb-1">Privacy notice update</div>
        <div class="small-muted mb-3"><?= e($privacySettings['privacy_notice']) ?></div>
        <form method="post" action="<?= e(url('member-portal/privacy-consent')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-primary btn-sm" type="submit">Accept notice <?= e($privacySettings['privacy_version']) ?></button>
        </form>
    </div>
<?php endif; ?>

<div class="member-portal-hero app-card mb-4">
    <div>
        <span class="eyebrow">Member portal</span>
        <h1 class="h3 fw-bold mt-3 mb-2"><?= e($member['full_name']) ?></h1>
        <p class="small-muted mb-0">Your savings, loan balance, member charges, and recent activity are updated from the live chama ledger.</p>
    </div>
    <div class="member-highlight-card">
        <div class="member-highlight-card__label">Current status</div>
        <div class="member-highlight-card__value"><?= e(ucfirst($member['status'])) ?></div>
        <div class="small-muted">Group role: <?= e(ucfirst($member['group_role'])) ?></div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Savings balance</div>
            <p class="metric-value <?= e(negative_value_class($snapshot['savings_balance'])) ?>"><?= e(format_money($snapshot['savings_balance'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Outstanding loan</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $snapshot['loan_outstanding_amount'])) ?>"><?= e(format_money($snapshot['loan_outstanding_amount'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Amount due now</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $snapshot['due_outstanding_amount'])) ?>"><?= e(format_money($snapshot['due_outstanding_amount'])) ?></p>
            <?php if ((float) ($snapshot['registration_fee_outstanding_amount'] ?? 0) > 0): ?>
                <div class="small-muted">Includes registration fee <?= e(format_money($snapshot['registration_fee_outstanding_amount'])) ?></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Total required</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $snapshot['total_required_amount'])) ?>"><?= e(format_money($snapshot['total_required_amount'])) ?></p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="app-card h-100">
            <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                <div class="section-title mb-0">Recent activity</div>
                <a class="btn btn-sm btn-outline-dark" href="<?= e(url('member-portal/statement')) ?>">Open full statement</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Reference</th>
                            <th class="text-end">Net effect</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTransactions as $transaction): ?>
                            <tr>
                                <td><?= e(format_date($transaction['transaction_date'], 'd M Y H:i')) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($transaction['description']) ?></div>
                                    <div class="small-muted"><?= e(str_replace('_', ' ', $transaction['source_type'])) ?></div>
                                </td>
                                <td><?= e($transaction['reference_code'] ?: '-') ?></td>
                                <td class="text-end <?= e(negative_value_class($transaction['net_amount'])) ?>"><?= e(format_money($transaction['net_amount'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentTransactions)): ?>
                            <tr>
                                <td colspan="4" class="text-center small-muted py-4">No activity recorded yet for your account.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="app-card mb-4">
            <div class="member-pay-callout">
                <div class="member-pay-callout__brand">
                    <img class="mpesa-logo" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
                </div>
                <div>
                    <div class="section-title mb-2">Pay from your phone</div>
                    <p class="small-muted mb-3">Request a secure STK prompt and the system will first clear monthly dues and registration fees, then reduce your open loan, and finally add any remainder to savings.</p>
                    <a class="btn btn-primary mpesa-button" href="<?= e(url('member-portal/pay')) ?>">
                        <img class="mpesa-logo mpesa-logo--button" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
                        <span>Open pay screen</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="app-card mb-4">
            <div class="section-title">M-Pesa requests</div>
            <?php if (!empty($recentPaymentRequests)): ?>
                <div class="member-kv-list">
                    <?php foreach ($recentPaymentRequests as $payment): ?>
                        <div class="member-kv-line">
                            <span>
                                <?= e(format_date($payment['created_at'], 'd M H:i')) ?>
                                | <?= e(str_replace('_', ' ', $payment['operation'])) ?>
                            </span>
                            <strong><?= e($payment['amount'] !== null ? format_money($payment['amount']) : ucfirst((string) $payment['status'])) ?></strong>
                        </div>
                        <div class="small-muted mb-2">
                            <?= e(ucfirst((string) $payment['status'])) ?>
                            <?php if (!empty($payment['transaction_receipt'])): ?>
                                | Receipt <?= e($payment['transaction_receipt']) ?>
                            <?php elseif (!empty($payment['checkout_request_id'])): ?>
                                | <?= e($payment['checkout_request_id']) ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small-muted mb-0">No M-Pesa requests have been recorded for your account yet.</p>
            <?php endif; ?>
        </div>

        <div class="app-card">
            <div class="section-title">Loan focus</div>
            <?php if (!empty($openLoans)): ?>
                <?php $topLoan = $openLoans[0]; ?>
                <?php $progress = (float) $topLoan['total_payable'] > 0 ? min(100, round(((float) $topLoan['total_repaid'] / (float) $topLoan['total_payable']) * 100)) : 0; ?>
                <div class="member-loan-card">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <div class="fw-semibold">Current open loan</div>
                            <div class="small-muted">Issued <?= e(format_date($topLoan['applied_at'])) ?></div>
                        </div>
                        <span class="badge text-bg-light"><?= e($topLoan['status']) ?></span>
                    </div>
                    <div class="member-progress mb-3">
                        <div class="member-progress__bar" style="width: <?= e((string) $progress) ?>%;"></div>
                    </div>
                    <div class="member-kv-list">
                        <div class="member-kv-line"><span>Required</span><strong><?= e(format_money($topLoan['total_payable'])) ?></strong></div>
                        <div class="member-kv-line"><span>Repaid</span><strong><?= e(format_money($topLoan['total_repaid'])) ?></strong></div>
                        <div class="member-kv-line"><span>Outstanding</span><strong class="<?= e(negative_value_class(-1 * (float) $topLoan['outstanding_balance'])) ?>"><?= e(format_money($topLoan['outstanding_balance'])) ?></strong></div>
                    </div>
                </div>
            <?php else: ?>
                <p class="small-muted mb-0">You do not have an open loan right now.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
