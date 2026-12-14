<?php require view_path('member-portal/partials/monthly-due-banner.php'); ?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">My Loans & Requests</h1>
        <p class="small-muted mb-0">Track pending requests, approved disbursements, repayments, and what still counts toward your live debt.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($member['full_name']) ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Active loans</div>
            <p class="metric-value"><?= e((string) $summary['active_loans']) ?></p>
            <div class="metric-footnote"><?= e((string) $summary['pending_requests']) ?> pending approval</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Total required</div>
            <p class="metric-value"><?= e(format_money($summary['total_required'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Total repaid</div>
            <p class="metric-value"><?= e(format_money($summary['total_repaid'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Outstanding</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $summary['outstanding_balance'])) ?>"><?= e(format_money($summary['outstanding_balance'])) ?></p>
        </div>
    </div>
</div>

<div class="app-card mb-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3">
        <div>
            <div class="section-title mb-1">Request a loan</div>
            <p class="small-muted mb-0">Send a loan request from your portal. The admin must approve it before it affects your balance or the chama account.</p>
        </div>
        <?php if (!empty($pendingLoans)): ?>
            <span class="badge text-bg-warning">A request is already waiting for approval</span>
        <?php endif; ?>
    </div>

    <?php if (!empty($pendingLoans)): ?>
        <div class="app-modal__warning mt-3 mb-0">
            Your latest loan request is still pending. You can track it below while the admin reviews it.
        </div>
    <?php else: ?>
        <form method="post" action="<?= e(url('member-portal/loan/request')) ?>" class="row g-3 mt-1" data-async-live-form>
            <?= csrf_field() ?>
            <?= idempotency_field() ?>
            <div class="col-md-4">
                <label class="form-label" for="member_loan_request_amount">Requested amount</label>
                <input class="form-control" id="member_loan_request_amount" type="number" step="0.01" min="0.01" name="requested_amount" value="<?= e(old('requested_amount')) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="member_loan_request_due_date">Preferred due date</label>
                <input class="form-control" id="member_loan_request_due_date" type="date" name="requested_due_date" value="<?= e(old('requested_due_date')) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Current loan rate</label>
                <div class="member-loan-card h-100 d-flex align-items-center justify-content-between">
                    <span class="small-muted">Current default rate</span>
                    <strong><?= e(number_format((float) ($chama['loan_interest_rate'] ?? 10), 2)) ?>%</strong>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label" for="member_loan_request_notes">Why do you need the loan?</label>
                <textarea class="form-control" id="member_loan_request_notes" name="request_note" rows="3" placeholder="Optional note for the admin"><?= e(old('request_note')) ?></textarea>
            </div>
            <div class="col-12 d-flex justify-content-end">
                <button class="btn btn-primary" type="submit" data-loading-label="Sending...">Send loan request</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<div class="row g-4">
    <?php foreach ($loans as $loan): ?>
        <?php
            $isMemberRequest = ($loan['source_type'] ?? 'admin_direct') === 'member_request';
            $isLiveLoan = in_array((string) ($loan['status'] ?? ''), ['approved', 'disbursed', 'closed'], true);
            $progress = (float) $loan['total_payable'] > 0 ? min(100, round(((float) $loan['total_repaid'] / (float) $loan['total_payable']) * 100)) : 0;
            $sourceBadgeClass = $isMemberRequest ? 'text-bg-primary' : 'text-bg-dark';
        ?>
        <div class="col-lg-6">
            <div class="app-card h-100">
                <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                    <div>
                        <div class="section-title mb-1"><?= e(format_date($loan['applied_at'])) ?></div>
                        <div class="small-muted"><?= e($isMemberRequest ? 'Member-requested loan record' : ($loan['notes'] ?: 'Direct admin disbursement')) ?></div>
                    </div>
                    <?php
                        $statusClass = 'text-bg-light';

                        if (($loan['status'] ?? '') === 'pending') {
                            $statusClass = 'text-bg-warning';
                        } elseif (($loan['status'] ?? '') === 'rejected') {
                            $statusClass = 'text-bg-danger';
                        } elseif (in_array((string) ($loan['status'] ?? ''), ['approved', 'disbursed', 'closed'], true)) {
                            $statusClass = 'text-bg-success';
                        }
                    ?>
                    <div class="d-flex flex-column align-items-end gap-2">
                        <span class="badge <?= e($sourceBadgeClass) ?>"><?= e($isMemberRequest ? 'Member request' : 'Admin direct') ?></span>
                        <span class="badge <?= e($statusClass) ?>"><?= e($loan['status']) ?></span>
                    </div>
                </div>
                <?php if ($isLiveLoan): ?>
                    <div class="member-progress mb-3">
                        <div class="member-progress__bar" style="width: <?= e((string) $progress) ?>%;"></div>
                    </div>
                <?php endif; ?>
                <div class="member-kv-list">
                    <?php if ($isMemberRequest): ?>
                        <div class="member-kv-line"><span>Requested amount</span><strong><?= e(format_money((float) ($loan['requested_amount'] ?? 0))) ?></strong></div>
                        <div class="member-kv-line"><span>Requested due date</span><strong><?= e(!empty($loan['requested_due_date']) ? format_date($loan['requested_due_date']) : 'Not set') ?></strong></div>
                    <?php endif; ?>
                    <div class="member-kv-line"><span><?= e($isMemberRequest ? 'Approved / disbursed amount' : 'Disbursed amount') ?></span><strong><?= e($isLiveLoan ? format_money((float) ($loan['amount_approved'] ?? $loan['principal_amount'] ?? 0)) : 'Not yet approved') ?></strong></div>
                    <div class="member-kv-line"><span>Interest rate</span><strong><?= e($isLiveLoan ? number_format((float) $loan['interest_rate'], 2) . '%' : 'Pending admin decision') ?></strong></div>
                    <div class="member-kv-line"><span>Total required</span><strong><?= e($isLiveLoan ? format_money((float) $loan['total_payable']) : 'Not yet applied') ?></strong></div>
                    <div class="member-kv-line"><span>Total repaid</span><strong><?= e($isLiveLoan ? format_money((float) $loan['total_repaid']) : format_money(0)) ?></strong></div>
                    <div class="member-kv-line"><span>Outstanding</span><strong class="<?= e($isLiveLoan ? negative_value_class(-1 * (float) $loan['outstanding_balance']) : '') ?>"><?= e($isLiveLoan ? format_money((float) $loan['outstanding_balance']) : 'Does not affect live debt') ?></strong></div>
                    <div class="member-kv-line"><span>Due date</span><strong><?= e($isLiveLoan && !empty($loan['due_date']) ? format_date($loan['due_date']) : 'Not set') ?></strong></div>
                    <?php if ($isLiveLoan): ?>
                        <div class="member-kv-line"><span>Disbursement method</span><strong><?= e(!empty($loan['payment_method']) ? ucfirst((string) $loan['payment_method']) : 'Not recorded') ?></strong></div>
                        <div class="member-kv-line"><span>Transaction code</span><strong><?= e($loan['reference_no'] ?: 'Not recorded') ?></strong></div>
                    <?php endif; ?>
                    <?php if ($isMemberRequest): ?>
                        <div class="member-kv-line"><span>Request note</span><strong><?= e($loan['request_note'] ?: 'None') ?></strong></div>
                        <div class="member-kv-line"><span>Admin decision note</span><strong><?= e($loan['decision_note'] ?: 'None yet') ?></strong></div>
                    <?php elseif (!empty($loan['notes'])): ?>
                        <div class="member-kv-line"><span>Admin note</span><strong><?= e($loan['notes']) ?></strong></div>
                    <?php endif; ?>
                </div>
                <?php if (($loan['status'] ?? '') === 'pending'): ?>
                    <div class="metric-footnote mt-3">This request is waiting for admin approval and is not yet included in your live debt balance.</div>
                <?php elseif (($loan['status'] ?? '') === 'rejected'): ?>
                    <div class="metric-footnote mt-3 text-negative">This request was rejected and did not affect your live debt balance.</div>
                    <?php if ($isMemberRequest): ?>
                        <form method="post" action="<?= e(url('member-portal/loan/' . $loan['id'])) ?>" class="mt-3 d-flex justify-content-end" data-async-live-form>
                            <?= csrf_field() ?>
                            <?= method_field('DELETE') ?>
                            <button class="btn btn-outline-danger btn-sm" type="submit" data-loading-label="Removing...">Remove rejected request</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (empty($loans)): ?>
        <div class="col-12">
            <div class="app-card">
                <p class="small-muted mb-0">No loan records are currently attached to your member account.</p>
            </div>
        </div>
    <?php endif; ?>
</div>
