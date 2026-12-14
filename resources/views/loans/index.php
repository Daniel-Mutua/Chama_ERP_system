<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Loans</h1>
        <p class="small-muted mb-0">Track each member loan, repayment progress, amount required, and transaction costs from the fresh April 2026 starting point.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Loan records</div>
            <p class="metric-value"><?= e((string) $summary['loan_count']) ?></p>
            <div class="metric-footnote"><?= e((string) $summary['pending_requests']) ?> pending approval</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Principal remaining</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $summary['principal_outstanding'])) ?>"><?= e(format_money($summary['principal_outstanding'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Total required</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $summary['total_required'])) ?>"><?= e(format_money($summary['total_required'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Interest remaining</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $summary['interest_outstanding'])) ?>"><?= e(format_money($summary['interest_outstanding'])) ?></p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="app-card mb-4">
            <div class="section-title">Direct admin disbursement</div>
            <div class="small-muted mb-3">Use this form only when an admin is issuing a loan immediately. Member-requested loans stay in the approval queue on the right.</div>
            <form method="post" action="<?= e(url('loans')) ?>" class="row g-3" data-async-live-form>
                <?= csrf_field() ?>
                <?= idempotency_field() ?>
                <div class="col-12">
                    <label class="form-label" for="loan_member_id">Member</label>
                    <select class="form-select" id="loan_member_id" name="member_id" required>
                        <option value="">Select member</option>
                        <?php foreach ($members as $member): ?>
                            <?php if ($member['status'] !== 'active') continue; ?>
                            <option value="<?= (int) $member['id'] ?>" <?= (string) old('member_id') === (string) $member['id'] ? 'selected' : '' ?>>
                                <?= e($member['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="principal_amount">Loan amount</label>
                    <input class="form-control" id="principal_amount" type="number" step="0.01" min="0" name="principal_amount" value="<?= e(old('principal_amount')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="loan_interest_rate_input">Disbursement rate (%)</label>
                    <input class="form-control" id="loan_interest_rate_input" type="number" step="0.01" min="0" name="interest_rate" value="<?= e(old('interest_rate', $chama['loan_interest_rate'])) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="loan_transaction_cost">Transaction cost</label>
                    <input class="form-control" id="loan_transaction_cost" type="number" step="0.01" min="0" name="transaction_cost" value="<?= e(old('transaction_cost', '0')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="applied_date">Disbursement date</label>
                    <input class="form-control" id="applied_date" type="date" name="applied_date" value="<?= e(old('applied_date', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="loan_disbursement_method">Disbursement method</label>
                    <?php $loanDisbursementMethod = old('disbursement_method', 'mpesa'); ?>
                    <select class="form-select" id="loan_disbursement_method" name="disbursement_method" required>
                        <option value="mpesa" <?= $loanDisbursementMethod === 'mpesa' ? 'selected' : '' ?>>M-Pesa</option>
                        <option value="bank" <?= $loanDisbursementMethod === 'bank' ? 'selected' : '' ?>>Bank</option>
                        <option value="cash" <?= $loanDisbursementMethod === 'cash' ? 'selected' : '' ?>>Cash</option>
                        <option value="cheque" <?= $loanDisbursementMethod === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="loan_disbursement_reference_no">Transaction code / reference</label>
                    <input class="form-control" id="loan_disbursement_reference_no" type="text" name="disbursement_reference_no" value="<?= e(old('disbursement_reference_no')) ?>" placeholder="Example: QJD8K2LMN4">
                    <div class="small-muted mt-1">Use this for M-Pesa codes, bank references, or cheque numbers.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="due_date">Due date</label>
                    <input class="form-control" id="due_date" type="date" name="due_date" value="<?= e(old('due_date')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="loan_notes">Admin note</label>
                    <textarea class="form-control" id="loan_notes" name="notes" rows="3"><?= e(old('notes')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="loan_admin_password">Your password</label>
                    <input class="form-control" id="loan_admin_password" type="password" name="admin_password" autocomplete="current-password" required>
                    <div class="small-muted mt-1">Required before this loan is disbursed into the live records.</div>
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-primary" type="submit" data-loading-label="Disbursing...">Disburse loan now</button>
                </div>
            </form>
        </div>

        <div class="app-card">
            <div class="section-title">Record repayment</div>
            <form method="post" action="<?= e(url('repayments')) ?>" class="row g-3" data-async-live-form>
                <?= csrf_field() ?>
                <?= idempotency_field() ?>
                <div class="col-12">
                    <label class="form-label" for="loan_id">Loan</label>
                    <select class="form-select" id="loan_id" name="loan_id" required>
                        <option value="">Select open loan</option>
                        <?php foreach ($allLoans as $loan): ?>
                            <?php if (!in_array($loan['status'], ['approved', 'disbursed'], true)) continue; ?>
                            <option value="<?= (int) $loan['id'] ?>" <?= (string) old('loan_id') === (string) $loan['id'] ? 'selected' : '' ?>>
                                <?= e($loan['full_name'] . ' - ' . format_money($loan['outstanding_balance'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="repayment_amount">Amount</label>
                    <input class="form-control" id="repayment_amount" type="number" step="0.01" min="0" name="amount" value="<?= e(old('amount')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="repayment_transaction_cost">Transaction cost</label>
                    <input class="form-control" id="repayment_transaction_cost" type="number" step="0.01" min="0" name="transaction_cost" value="<?= e(old('transaction_cost', '0')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="payment_date">Payment date</label>
                    <input class="form-control" id="payment_date" type="date" name="payment_date" value="<?= e(old('payment_date', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="payment_method">Payment method</label>
                    <?php $repaymentMethod = old('payment_method', 'mpesa'); ?>
                    <select class="form-select" id="payment_method" name="payment_method">
                        <option value="mpesa" <?= $repaymentMethod === 'mpesa' ? 'selected' : '' ?>>M-Pesa</option>
                        <option value="bank" <?= $repaymentMethod === 'bank' ? 'selected' : '' ?>>Bank</option>
                        <option value="cash" <?= $repaymentMethod === 'cash' ? 'selected' : '' ?>>Cash</option>
                        <option value="cheque" <?= $repaymentMethod === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="repayment_reference_no">Reference number</label>
                    <input class="form-control" id="repayment_reference_no" type="text" name="reference_no" value="<?= e(old('reference_no')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="repayment_notes">Notes</label>
                    <textarea class="form-control" id="repayment_notes" name="notes" rows="3"><?= e(old('notes')) ?></textarea>
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-outline-dark" type="submit" data-loading-label="Posting repayment...">Record repayment</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if (!empty($pendingLoans)): ?>
            <div class="app-card mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                    <div>
                        <div class="section-title mb-0">Pending member requests</div>
                        <div class="small-muted">Approve to disburse the loan into the live accounting books, or reject with a reason.</div>
                    </div>
                    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e((string) count($pendingLoans)) ?> waiting</span>
                </div>

                <div class="daraja-log-list">
                    <?php foreach ($pendingLoans as $loan): ?>
                        <article class="daraja-log-card">
                            <div class="daraja-log-card__top">
                                <div>
                                    <div class="daraja-log-card__title"><?= e($loan['full_name']) ?></div>
                                    <div class="small-muted">Requested on <?= e(format_date($loan['applied_at'], 'd M Y')) ?></div>
                                </div>
                                <div class="d-flex flex-column align-items-end gap-2">
                                    <span class="badge text-bg-primary">Member request</span>
                                    <span class="badge text-bg-warning">pending</span>
                                </div>
                            </div>

                            <div class="daraja-log-meta">
                                <div><strong>Requested amount</strong><span><?= e(format_money((float) ($loan['requested_amount'] ?? 0))) ?></span></div>
                                <div><strong>Preferred due date</strong><span><?= e(!empty($loan['requested_due_date']) ? format_date($loan['requested_due_date']) : 'Not set') ?></span></div>
                                <div><strong>Live debt effect</strong><span>None until approved</span></div>
                                <div><strong>Approval rate default</strong><span><?= e(number_format((float) ($chama['loan_interest_rate'] ?? 10), 2)) ?>%</span></div>
                            </div>

                            <div class="daraja-log-card__result">
                                <?= e($loan['request_note'] ?: 'No additional request note provided.') ?>
                            </div>

                            <div class="row g-3">
                                <div class="col-lg-8">
                                    <form method="post" action="<?= e(url('loans/' . $loan['id'] . '/approve')) ?>" class="row g-3" data-async-live-form data-loan-approval-form>
                                        <?= csrf_field() ?>
                                        <?= idempotency_field() ?>
                                        <input type="hidden" name="admin_password" value="" data-loan-approval-password-target>
                                        <div class="col-md-4">
                                            <label class="form-label">Approved amount</label>
                                            <input class="form-control" type="number" step="0.01" min="0.01" name="amount_approved" value="<?= e(number_format((float) ($loan['requested_amount'] ?? 0), 2, '.', '')) ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Interest rate (%)</label>
                                            <input class="form-control" type="number" step="0.01" min="0" name="interest_rate" value="<?= e(number_format((float) ($chama['loan_interest_rate'] ?? 10), 2, '.', '')) ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Transaction cost</label>
                                            <input class="form-control" type="number" step="0.01" min="0" name="transaction_cost" value="0">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Approval date</label>
                                            <input class="form-control" type="date" name="approval_date" value="<?= e(date('Y-m-d')) ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Due date</label>
                                            <input class="form-control" type="date" name="due_date" value="<?= e((string) ($loan['requested_due_date'] ?? '')) ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Disbursement method</label>
                                            <select class="form-select" name="approval_payment_method" required>
                                                <option value="mpesa" <?= old('approval_payment_method', 'mpesa') === 'mpesa' ? 'selected' : '' ?>>M-Pesa</option>
                                                <option value="bank" <?= old('approval_payment_method') === 'bank' ? 'selected' : '' ?>>Bank</option>
                                                <option value="cash" <?= old('approval_payment_method') === 'cash' ? 'selected' : '' ?>>Cash</option>
                                                <option value="cheque" <?= old('approval_payment_method') === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Transaction code / reference</label>
                                            <input class="form-control" type="text" name="approval_reference_no" value="<?= e(old('approval_reference_no')) ?>" placeholder="Example: QJD8K2LMN4">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Decision note</label>
                                            <textarea class="form-control" name="decision_note" rows="2" placeholder="Optional admin note"></textarea>
                                        </div>
                                        <div class="col-12 d-flex justify-content-end">
                                            <button
                                                class="btn btn-primary"
                                                type="button"
                                                data-open-loan-approval-modal
                                                data-member-name="<?= e($loan['full_name']) ?>"
                                                data-requested-amount="<?= e(number_format((float) ($loan['requested_amount'] ?? 0), 2, '.', '')) ?>"
                                                data-request-note="<?= e((string) ($loan['request_note'] ?? '')) ?>"
                                            >
                                                Approve and disburse
                                            </button>
                                            <button class="d-none" type="submit" data-loan-approval-submit-proxy data-loading-label="Approving...">Approve and disburse</button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-lg-4">
                                    <form method="post" action="<?= e(url('loans/' . $loan['id'] . '/reject')) ?>" class="member-loan-card h-100 d-flex flex-column gap-3" data-async-live-form>
                                        <?= csrf_field() ?>
                                        <div>
                                            <div class="fw-semibold mb-1">Reject request</div>
                                            <div class="small-muted">Add a short reason so the member understands why this request was not approved.</div>
                                        </div>
                                        <div>
                                            <label class="form-label">Reason</label>
                                            <textarea class="form-control" name="decision_note" rows="4" placeholder="Example: Clear current balance first" required></textarea>
                                        </div>
                                        <div class="mt-auto d-grid">
                                            <button class="btn btn-outline-danger" type="submit" data-loading-label="Rejecting...">Reject request</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="app-card mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                <div>
                    <div class="section-title mb-0">Loan history</div>
                    <div class="small-muted">Outstanding balance is automatically reduced by repayments and by member contributions when a loan exists. Pending requests stay off the live balances until they are approved.</div>
                </div>
                <form method="get" action="<?= e(url('loans')) ?>" class="d-flex flex-column flex-md-row gap-2" data-auto-submit-form>
                    <select class="form-select" name="member_id">
                        <option value="">All members</option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= (int) $member['id'] ?>" <?= (int) $selectedMemberId === (int) $member['id'] ? 'selected' : '' ?>>
                                <?= e($member['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select class="form-select" name="status">
                        <option value="">All statuses</option>
                        <?php foreach (['pending', 'approved', 'disbursed', 'rejected', 'closed'] as $statusOption): ?>
                            <option value="<?= e($statusOption) ?>" <?= $selectedStatus === $statusOption ? 'selected' : '' ?>>
                                <?= e(ucfirst($statusOption)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <span class="small-muted">Filters apply automatically</span>
                        <a class="btn btn-outline-dark" href="<?= e(url('loans')) ?>">Reset</a>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Member</th>
                            <th>Source</th>
                            <th class="text-end">Requested</th>
                            <th class="text-end">Approved</th>
                            <th class="text-end">Rate</th>
                            <th class="text-end">Required</th>
                            <th class="text-end">Repaid</th>
                            <th class="text-end">Outstanding</th>
                            <th class="text-end">Cost</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loans as $loan): ?>
                            <?php
                                $isMemberRequest = ($loan['source_type'] ?? 'admin_direct') === 'member_request';
                                $isLiveLoan = in_array((string) ($loan['status'] ?? ''), ['approved', 'disbursed', 'closed'], true);
                                $sourceBadgeClass = $isMemberRequest ? 'text-bg-primary' : 'text-bg-dark';
                                $statusBadgeClass = 'text-bg-light';

                                if (($loan['status'] ?? '') === 'pending') {
                                    $statusBadgeClass = 'text-bg-warning';
                                } elseif (($loan['status'] ?? '') === 'rejected') {
                                    $statusBadgeClass = 'text-bg-danger';
                                } elseif ($isLiveLoan) {
                                    $statusBadgeClass = 'text-bg-success';
                                }
                            ?>
                            <tr>
                                <td><?= e(format_date($loan['applied_at'])) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($loan['full_name']) ?></div>
                                    <?php if ($isMemberRequest): ?>
                                        <div class="small-muted">Request note: <?= e($loan['request_note'] ?: 'None') ?></div>
                                        <div class="small-muted">Decision note: <?= e($loan['decision_note'] ?: 'None yet') ?></div>
                                        <?php if (!empty($loan['payment_method']) || !empty($loan['reference_no'])): ?>
                                            <div class="small-muted">
                                                Disbursement:
                                                <?= e(!empty($loan['payment_method']) ? ucfirst((string) $loan['payment_method']) : 'Not recorded') ?>
                                                <?php if (!empty($loan['reference_no'])): ?>
                                                    | Ref: <?= e((string) $loan['reference_no']) ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="small-muted"><?= e($loan['notes'] ?: 'Direct admin disbursement') ?></div>
                                        <?php if (!empty($loan['payment_method']) || !empty($loan['reference_no'])): ?>
                                            <div class="small-muted">
                                                Disbursement:
                                                <?= e(!empty($loan['payment_method']) ? ucfirst((string) $loan['payment_method']) : 'Not recorded') ?>
                                                <?php if (!empty($loan['reference_no'])): ?>
                                                    | Ref: <?= e((string) $loan['reference_no']) ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= e($sourceBadgeClass) ?>"><?= e($isMemberRequest ? 'Member request' : 'Admin direct') ?></span>
                                </td>
                                <td class="text-end <?= e($isMemberRequest ? negative_value_class((float) ($loan['requested_amount'] ?? 0)) : '') ?>">
                                    <?= e($isMemberRequest ? format_money((float) ($loan['requested_amount'] ?? 0)) : '—') ?>
                                </td>
                                <td class="text-end fw-semibold <?= e($isLiveLoan ? negative_value_class((float) ($loan['amount_approved'] ?? $loan['principal_amount'] ?? 0)) : '') ?>">
                                    <?= e($isLiveLoan ? format_money((float) ($loan['amount_approved'] ?? $loan['principal_amount'] ?? 0)) : '—') ?>
                                </td>
                                <td class="text-end"><?= e($isLiveLoan ? number_format((float) $loan['interest_rate'], 2) . '%' : '—') ?></td>
                                <td class="text-end <?= e($isLiveLoan ? negative_value_class((float) $loan['total_payable']) : '') ?>"><?= e($isLiveLoan ? format_money((float) $loan['total_payable']) : '—') ?></td>
                                <td class="text-end <?= e($isLiveLoan ? negative_value_class((float) $loan['total_repaid']) : '') ?>"><?= e($isLiveLoan ? format_money((float) $loan['total_repaid']) : '—') ?></td>
                                <td class="text-end <?= e($isLiveLoan ? negative_value_class(-1 * (float) $loan['outstanding_balance']) : '') ?>"><?= e($isLiveLoan ? format_money((float) $loan['outstanding_balance']) : '—') ?></td>
                                <td class="text-end <?= e($isLiveLoan ? negative_value_class((float) ($loan['transaction_cost'] ?? 0)) : '') ?>"><?= e($isLiveLoan ? format_money((float) ($loan['transaction_cost'] ?? 0)) : '—') ?></td>
                                <td><span class="badge <?= e($statusBadgeClass) ?>"><?= e($loan['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($loans)): ?>
                            <tr>
                                <td colspan="11" class="text-center small-muted py-4">No loans found for the selected filter.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="app-card">
            <div class="section-title">Loan rate history</div>
            <?php if (empty($rateHistory)): ?>
                <p class="small-muted mb-0">No rate history recorded yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Effective date</th>
                                <th>Rate</th>
                                <th>Note</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rateHistory as $rate): ?>
                                <tr>
                                    <td><?= e(format_date($rate['effective_date'])) ?></td>
                                    <td><?= e(number_format((float) $rate['rate_percent'], 2)) ?>%</td>
                                    <td><?= e($rate['notes'] ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
