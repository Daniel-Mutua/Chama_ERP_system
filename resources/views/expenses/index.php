<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Expenses</h1>
        <p class="small-muted mb-0">Post operating costs into the ledger, with multi-approval when policy requires it.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="metric-card">
            <div class="metric-label">Posted expenses</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $summary['posted_amount'])) ?>"><?= e(format_money($summary['posted_amount'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="metric-card">
            <div class="metric-label">Pending approval</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $summary['pending_amount'])) ?>"><?= e(format_money($summary['pending_amount'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="metric-card">
            <div class="metric-label">Expense records</div>
            <p class="metric-value"><?= e((string) $summary['expense_count']) ?></p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="app-card">
            <div class="section-title">Record expense</div>
            <form method="post" action="<?= e(url('expenses')) ?>" class="row g-3">
                <?= csrf_field() ?>
                <?= idempotency_field() ?>
                <div class="col-12">
                    <label class="form-label" for="expense_date">Expense date</label>
                    <input class="form-control" id="expense_date" type="date" name="expense_date" value="<?= e(old('expense_date', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="category">Category</label>
                    <input class="form-control" id="category" type="text" name="category" value="<?= e(old('category')) ?>" placeholder="Bank charges, meeting, transport" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="amount">Amount</label>
                    <input class="form-control" id="amount" type="number" step="0.01" min="0" name="amount" value="<?= e(old('amount')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="transaction_cost">Transaction cost</label>
                    <input class="form-control" id="transaction_cost" type="number" step="0.01" min="0" name="transaction_cost" value="<?= e(old('transaction_cost', '0')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="payment_method">Payment method</label>
                    <?php $paymentMethod = old('payment_method', 'mpesa'); ?>
                    <select class="form-select" id="payment_method" name="payment_method" required>
                        <option value="mpesa" <?= $paymentMethod === 'mpesa' ? 'selected' : '' ?>>M-Pesa</option>
                        <option value="bank" <?= $paymentMethod === 'bank' ? 'selected' : '' ?>>Bank</option>
                        <option value="cash" <?= $paymentMethod === 'cash' ? 'selected' : '' ?>>Cash</option>
                        <option value="cheque" <?= $paymentMethod === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="reference_no">Reference</label>
                    <input class="form-control" id="reference_no" type="text" name="reference_no" value="<?= e(old('reference_no')) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3" required><?= e(old('description')) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="expense_admin_password">Your password</label>
                    <input class="form-control" id="expense_admin_password" type="password" name="admin_password" autocomplete="current-password" required>
                    <div class="small-muted mt-1">Required before this expense is posted or submitted for approval.</div>
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-primary" type="submit">Post or submit expense</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="app-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                <div>
                    <div class="section-title mb-0">Expense history</div>
                    <div class="small-muted">Pending rows are waiting for the approval workflow and are not in the ledger yet.</div>
                </div>
                <form method="get" action="<?= e(url('expenses')) ?>" class="d-flex gap-2">
                    <select class="form-select" name="status">
                        <option value="">All statuses</option>
                        <?php foreach (['pending', 'posted', 'rejected'] as $status): ?>
                            <option value="<?= e($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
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
                            <th>Category</th>
                            <th>Payment</th>
                            <th>Reference</th>
                            <th>Status</th>
                            <th class="text-end">Cost</th>
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenses as $expense): ?>
                            <?php
                                $statusClass = match ((string) $expense['approval_status']) {
                                    'pending' => 'text-bg-warning',
                                    'rejected' => 'text-bg-danger',
                                    default => 'text-bg-success',
                                };
                            ?>
                            <tr>
                                <td><?= e(format_date($expense['expense_date'])) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($expense['category']) ?></div>
                                    <div class="small-muted"><?= e($expense['description']) ?></div>
                                </td>
                                <td><?= e(ucfirst($expense['payment_method'])) ?></td>
                                <td><?= e($expense['reference_no'] ?: '-') ?></td>
                                <td><span class="badge <?= e($statusClass) ?>"><?= e($expense['approval_status']) ?></span></td>
                                <td class="text-end <?= e(negative_value_class(-1 * (float) ($expense['transaction_cost'] ?? 0))) ?>"><?= e(format_money($expense['transaction_cost'] ?? 0)) ?></td>
                                <td class="text-end fw-semibold <?= e(negative_value_class(-1 * (float) $expense['amount'])) ?>"><?= e(format_money($expense['amount'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($expenses)): ?>
                            <tr>
                                <td colspan="7" class="text-center small-muted py-4">No expenses found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
