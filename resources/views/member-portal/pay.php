<?php $portalUser = current_user(); ?>
<?php require view_path('member-portal/partials/monthly-due-banner.php'); ?>

<div class="member-pay-hero app-card mb-4">
    <div>
        <span class="eyebrow">M-Pesa self-service</span>
        <h1 class="h3 fw-bold mt-3 mb-2">Request a phone prompt</h1>
        <p class="small-muted mb-0">Use the button below that matches what you are paying. The system will first clear monthly dues and registration fees, then reduce your open loan, and only then add any balance to savings.</p>
    </div>
    <div class="member-pay-hero__brand">
        <img class="mpesa-logo mpesa-logo--hero" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
        <div class="small-muted">Registered phone: <?= e($member['phone'] ?: 'Not set') ?></div>
    </div>
</div>

<div class="app-card mt-4">
    <div class="section-title">Recent M-Pesa requests</div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Created</th>
                    <th>Status</th>
                    <th>Reference</th>
                    <th>Result</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentPaymentRequests as $payment): ?>
                    <tr>
                        <td><?= e(format_date($payment['created_at'], 'd M Y H:i')) ?></td>
                        <td><span class="badge text-bg-light"><?= e($payment['status']) ?></span></td>
                        <td><?= e($payment['transaction_receipt'] ?: ($payment['checkout_request_id'] ?: $payment['local_reference'])) ?></td>
                        <td><?= e($payment['result_desc'] ?: '-') ?></td>
                        <td class="text-end"><?= e($payment['amount'] !== null ? format_money($payment['amount']) : '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($recentPaymentRequests)): ?>
                    <tr>
                        <td colspan="5" class="text-center small-muted py-4">No M-Pesa requests recorded yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (!$daraja['enabled'] || !empty($daraja['missing'])): ?>
    <div class="alert alert-warning border-0 mb-4">
        M-Pesa is not fully configured on the server yet. Ask the admin to complete the Daraja settings before requesting a payment prompt.
    </div>
<?php endif; ?>

<?php if (($daraja['sandbox_phone_lock'] ?? false) === true): ?>
    <div class="alert alert-info border-0 mb-4">
        Sandbox safety lock is active. Only approved Daraja test phone numbers can receive prompts while the system is in sandbox mode.
    </div>
<?php endif; ?>

<?php if (empty($member['phone'])): ?>
    <div class="alert alert-warning border-0 mb-4">
        Your member profile does not have a Safaricom phone number yet. Ask the admin to update your phone number before using M-Pesa self-service.
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Amount due</div>
            <p class="metric-value"><?= e(format_money($snapshot['due_outstanding_amount'])) ?></p>
            <?php if ((float) ($snapshot['registration_fee_outstanding_amount'] ?? 0) > 0): ?>
                <div class="small-muted">Includes registration fee <?= e(format_money($snapshot['registration_fee_outstanding_amount'])) ?></div>
            <?php endif; ?>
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
            <div class="metric-label">Savings balance</div>
            <p class="metric-value"><?= e(format_money($snapshot['savings_balance'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Total required</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $snapshot['total_required_amount'])) ?>"><?= e(format_money($snapshot['total_required_amount'])) ?></p>
        </div>
    </div>
</div>

<div class="member-pay-grid">
    <div class="app-card member-pay-card">
        <div class="member-pay-card__header">
            <div>
                <div class="section-title mb-1">Monthly contribution</div>
                <p class="small-muted mb-0">Use this for the normal monthly payment. If any member charge is overdue, it will be cleared first before anything is added to savings.</p>
            </div>
            <img class="mpesa-logo" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
        </div>
        <form method="post" action="<?= e(url('member-portal/pay/stk')) ?>" class="row g-3">
            <?= csrf_field() ?>
            <?= idempotency_field() ?>
            <input type="hidden" name="schedule_type" value="monthly">
            <input type="hidden" name="notes" value="Member portal monthly contribution">
            <div class="col-12">
                <label class="form-label">Phone number</label>
                <input class="form-control" type="text" name="phone_number" value="<?= e(old('phone_number', $member['phone'] ?: ($portalUser['phone'] ?? ''))) ?>" placeholder="07XXXXXXXX" <?= empty($member['phone']) ? 'disabled' : '' ?>>
            </div>
            <div class="col-12">
                <label class="form-label">Amount</label>
                <input class="form-control" type="number" step="1" min="1" name="amount" value="<?= e((string) $payDefaults['monthly_amount']) ?>" <?= empty($member['phone']) ? 'disabled' : '' ?>>
            </div>
            <div class="col-12 d-grid">
                <button class="btn btn-primary mpesa-button" type="submit" <?= empty($member['phone']) ? 'disabled' : '' ?>>
                    <img class="mpesa-logo mpesa-logo--button" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
                    <span>Send monthly prompt</span>
                </button>
            </div>
        </form>
    </div>

    <div class="app-card member-pay-card">
        <div class="member-pay-card__header">
            <div>
                <div class="section-title mb-1">Reduce my loan</div>
                <p class="small-muted mb-0">This is useful when you want to pay more than the monthly amount and reduce your outstanding loan faster.</p>
            </div>
            <img class="mpesa-logo" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
        </div>
        <form method="post" action="<?= e(url('member-portal/pay/stk')) ?>" class="row g-3">
            <?= csrf_field() ?>
            <?= idempotency_field() ?>
            <input type="hidden" name="schedule_type" value="adhoc">
            <input type="hidden" name="notes" value="Member portal loan reduction payment">
            <div class="col-12">
                <label class="form-label">Phone number</label>
                <input class="form-control" type="text" name="phone_number" value="<?= e(old('phone_number', $member['phone'] ?: ($portalUser['phone'] ?? ''))) ?>" placeholder="07XXXXXXXX" <?= empty($member['phone']) ? 'disabled' : '' ?>>
            </div>
            <div class="col-12">
                <label class="form-label">Amount</label>
                <input class="form-control" type="number" step="1" min="1" name="amount" value="<?= e((string) $payDefaults['loan_amount']) ?>" <?= empty($member['phone']) ? 'disabled' : '' ?>>
            </div>
            <div class="col-12 d-grid">
                <button class="btn btn-primary mpesa-button" type="submit" <?= empty($member['phone']) ? 'disabled' : '' ?>>
                    <img class="mpesa-logo mpesa-logo--button" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
                    <span>Send loan prompt</span>
                </button>
            </div>
        </form>
    </div>

    <div class="app-card member-pay-card">
        <div class="member-pay-card__header">
            <div>
                <div class="section-title mb-1">Custom amount</div>
                <p class="small-muted mb-0">Choose any amount you want to pay. The accounting engine will automatically allocate it correctly.</p>
            </div>
            <img class="mpesa-logo" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
        </div>
        <form method="post" action="<?= e(url('member-portal/pay/stk')) ?>" class="row g-3">
            <?= csrf_field() ?>
            <?= idempotency_field() ?>
            <input type="hidden" name="schedule_type" value="adhoc">
            <div class="col-12">
                <label class="form-label">Phone number</label>
                <input class="form-control" type="text" name="phone_number" value="<?= e(old('phone_number', $member['phone'] ?: ($portalUser['phone'] ?? ''))) ?>" placeholder="07XXXXXXXX" <?= empty($member['phone']) ? 'disabled' : '' ?>>
            </div>
            <div class="col-12">
                <label class="form-label">Amount</label>
                <input class="form-control" type="number" step="1" min="1" name="amount" value="<?= e((string) $payDefaults['custom_amount']) ?>" <?= empty($member['phone']) ? 'disabled' : '' ?>>
            </div>
            <div class="col-12">
                <label class="form-label">Payment note</label>
                <input class="form-control" type="text" name="notes" value="<?= e(old('notes', 'Member portal custom payment')) ?>" placeholder="Optional note" <?= empty($member['phone']) ? 'disabled' : '' ?>>
            </div>
            <div class="col-12 d-grid">
                <button class="btn btn-primary mpesa-button" type="submit" <?= empty($member['phone']) ? 'disabled' : '' ?>>
                    <img class="mpesa-logo mpesa-logo--button" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
                    <span>Send custom prompt</span>
                </button>
            </div>
        </form>
    </div>
</div>
