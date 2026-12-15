<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Contributions</h1>
        <p class="small-muted mb-0">Record weekly or monthly savings and review each member’s contribution history.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Total savings</div>
            <p class="metric-value <?= e(negative_value_class($summary['total_savings'])) ?>"><?= e(format_money($summary['total_savings'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Total contributions</div>
            <p class="metric-value <?= e(negative_value_class($summary['total_contributions'])) ?>"><?= e(format_money($summary['total_contributions'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">This month</div>
            <p class="metric-value <?= e(negative_value_class($summary['monthly_contributions'])) ?>"><?= e(format_money($summary['monthly_contributions'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Members</div>
            <p class="metric-value"><?= e((string) $summary['members_count']) ?></p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="app-card">
            <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                <div class="section-title mb-0">Record contribution</div>
                <img class="mpesa-logo" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
            </div>
            <p class="small-muted mb-3">Allocation rule: the system clears monthly dues first, then any registration fee, then reduces unpaid loans, and keeps only the balance as savings.</p>
            <form method="post" action="<?= e(url('contributions')) ?>" class="row g-3">
                <?= csrf_field() ?>
                <?= idempotency_field() ?>
                <div class="col-md-6">
                    <label class="form-label" for="member_id">Member</label>
                    <select class="form-select" id="member_id" name="member_id" required>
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
                    <label class="form-label" for="amount">Amount</label>
                    <input class="form-control" id="amount" type="number" step="0.01" min="0" name="amount" value="<?= e(old('amount', $chama['default_contribution_amount'])) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="transaction_cost">Transaction cost</label>
                    <input class="form-control" id="transaction_cost" type="number" step="0.01" min="0" name="transaction_cost" value="<?= e(old('transaction_cost', '0')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="contribution_date">Contribution date</label>
                    <input class="form-control" id="contribution_date" type="date" name="contribution_date" value="<?= e(old('contribution_date', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="schedule_type">Schedule type</label>
                    <?php $scheduleType = old('schedule_type', $chama['contribution_schedule']); ?>
                    <select class="form-select" id="schedule_type" name="schedule_type">
                        <option value="weekly" <?= $scheduleType === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                        <option value="monthly" <?= $scheduleType === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                        <option value="adhoc" <?= $scheduleType === 'adhoc' ? 'selected' : '' ?>>Adhoc</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="period_start">Period start</label>
                    <input class="form-control" id="period_start" type="date" name="period_start" value="<?= e(old('period_start')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="period_end">Period end</label>
                    <input class="form-control" id="period_end" type="date" name="period_end" value="<?= e(old('period_end')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="payment_method">Payment method</label>
                    <?php $paymentMethod = old('payment_method', 'mpesa'); ?>
                    <select class="form-select" id="payment_method" name="payment_method">
                        <option value="mpesa" <?= $paymentMethod === 'mpesa' ? 'selected' : '' ?>>M-Pesa</option>
                        <option value="bank" <?= $paymentMethod === 'bank' ? 'selected' : '' ?>>Bank</option>
                        <option value="cash" <?= $paymentMethod === 'cash' ? 'selected' : '' ?>>Cash</option>
                        <option value="cheque" <?= $paymentMethod === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone_number">M-Pesa phone number</label>
                    <input class="form-control" id="phone_number" type="text" name="phone_number" value="<?= e(old('phone_number')) ?>" placeholder="07XXXXXXXX">
                    <div class="small-muted mt-1">Needed when sending an STK push from the member's phone.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="reference_no">Reference number</label>
                    <input class="form-control" id="reference_no" type="text" name="reference_no" value="<?= e(old('reference_no')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="3"><?= e(old('notes')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="contribution_admin_password">Your password</label>
                    <input class="form-control" id="contribution_admin_password" type="password" name="admin_password" autocomplete="current-password" required>
                    <div class="small-muted mt-1">Required before a contribution is recorded or an STK push is sent.</div>
                </div>
                <div class="col-12 d-grid gap-2 d-md-flex justify-content-md-end">
                    <button class="btn btn-primary" type="submit">Record contribution</button>
                    <button class="btn btn-outline-dark mpesa-button" type="submit" formaction="<?= e(url('contributions/mpesa/stk-push')) ?>" formmethod="post">
                        <img class="mpesa-logo mpesa-logo--button" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
                        <span>Send STK push</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="app-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                <div class="section-title mb-0">Contribution history</div>
                <form method="get" action="<?= e(url('contributions')) ?>" class="d-flex gap-2">
                    <select class="form-select" name="member_id">
                        <option value="">All members</option>
                        <?php foreach ($members as $member): ?>
                            <option value="<?= (int) $member['id'] ?>" <?= (int) $selectedMemberId === (int) $member['id'] ? 'selected' : '' ?>>
                                <?= e($member['full_name']) ?>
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
                                <th>Member</th>
                                <th>Schedule</th>
                                <th>Payment</th>
                                <th class="text-end">Due Covered</th>
                                <th class="text-end">Reg Fee</th>
                                <th class="text-end">Loan Applied</th>
                                <th class="text-end">Savings Applied</th>
                                <th class="text-end">Cost</th>
                                <th>Reference</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                    <tbody>
                        <?php foreach ($contributions as $contribution): ?>
                            <tr>
                                <td><?= e(format_date($contribution['contribution_date'])) ?></td>
                                <td><?= e($contribution['full_name']) ?></td>
                                <td><span class="badge text-bg-light"><?= e($contribution['schedule_type']) ?></span></td>
                                <td><?= e(ucfirst($contribution['payment_method'])) ?></td>
                                <td class="text-end <?= e(negative_value_class($contribution['due_covered_amount'] ?? 0)) ?>"><?= e(format_money($contribution['due_covered_amount'] ?? 0)) ?></td>
                                <td class="text-end <?= e(negative_value_class($contribution['registration_fee_applied_amount'] ?? 0)) ?>"><?= e(format_money($contribution['registration_fee_applied_amount'] ?? 0)) ?></td>
                                <td class="text-end <?= e(negative_value_class($contribution['loan_applied_amount'] ?? 0)) ?>"><?= e(format_money($contribution['loan_applied_amount'] ?? 0)) ?></td>
                                <td class="text-end <?= e(negative_value_class($contribution['savings_applied_amount'] ?? 0)) ?>"><?= e(format_money($contribution['savings_applied_amount'] ?? 0)) ?></td>
                                <td class="text-end <?= e(negative_value_class($contribution['transaction_cost'] ?? 0)) ?>"><?= e(format_money($contribution['transaction_cost'] ?? 0)) ?></td>
                                <td><?= e($contribution['reference_no'] ?: '-') ?></td>
                                <td class="text-end fw-semibold <?= e(negative_value_class($contribution['amount'])) ?>"><?= e(format_money($contribution['amount'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($contributions)): ?>
                            <tr>
                                <td colspan="11" class="text-center small-muted py-4">No contributions found for the selected filter.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
