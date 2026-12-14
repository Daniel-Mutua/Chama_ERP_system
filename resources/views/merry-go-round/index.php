<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Merry-Go-Round</h1>
        <p class="small-muted mb-0">Manage rotation order, scheduled payout dates, and ledger-safe payout posting.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Slots</div>
            <p class="metric-value"><?= e((string) $summary['slot_count']) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Paid out</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $summary['paid_amount'])) ?>"><?= e(format_money($summary['paid_amount'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Pending payouts</div>
            <p class="metric-value <?= e(negative_value_class(-1 * (float) $summary['pending_amount'])) ?>"><?= e(format_money($summary['pending_amount'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Skipped amount</div>
            <p class="metric-value"><?= e(format_money($summary['skipped_amount'])) ?></p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="app-card mb-4">
            <div class="section-title">Add payout slot</div>
            <form method="post" action="<?= e(url('merry-go-round')) ?>" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-12">
                    <label class="form-label" for="cycle_name">Cycle name</label>
                    <input class="form-control" id="cycle_name" type="text" name="cycle_name" value="<?= e(old('cycle_name', $selectedCycleName ?: 'Cycle ' . date('Y'))) ?>" required>
                </div>
                <div class="col-12">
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
                    <label class="form-label" for="payout_order">Order</label>
                    <input class="form-control" id="payout_order" type="number" min="1" name="payout_order" value="<?= e(old('payout_order')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="payout_amount">Amount</label>
                    <input class="form-control" id="payout_amount" type="number" step="0.01" min="0" name="payout_amount" value="<?= e(old('payout_amount', $chama['default_contribution_amount'] ?? '')) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="scheduled_payout_date">Scheduled date</label>
                    <input class="form-control" id="scheduled_payout_date" type="date" name="scheduled_payout_date" value="<?= e(old('scheduled_payout_date', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="notes">Notes</label>
                    <textarea class="form-control" id="notes" name="notes" rows="2"><?= e(old('notes')) ?></textarea>
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-primary" type="submit">Add slot</button>
                </div>
            </form>
        </div>

        <div class="app-card">
            <div class="section-title">Cycles</div>
            <div class="d-grid gap-2">
                <a class="btn btn-outline-dark text-start" href="<?= e(url('merry-go-round')) ?>">All cycles</a>
                <?php foreach ($cycles as $cycle): ?>
                    <a class="btn btn-outline-dark text-start" href="<?= e(url('merry-go-round?cycle_name=' . urlencode((string) $cycle['cycle_name']))) ?>">
                        <?= e($cycle['cycle_name']) ?>
                    </a>
                <?php endforeach; ?>
                <?php if (empty($cycles)): ?>
                    <p class="small-muted mb-0">No cycles have been created yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="app-card">
            <div class="section-title">Payout schedule</div>
            <div class="daraja-log-list">
                <?php foreach ($slots as $slot): ?>
                    <?php
                        $statusClass = match ((string) $slot['status']) {
                            'paid' => 'text-bg-success',
                            'skipped' => 'text-bg-danger',
                            default => 'text-bg-warning',
                        };
                    ?>
                    <article class="daraja-log-card">
                        <div class="daraja-log-card__top">
                            <div>
                                <div class="daraja-log-card__title"><?= e($slot['full_name']) ?></div>
                                <div class="small-muted"><?= e($slot['cycle_name']) ?> | Order <?= e((string) $slot['payout_order']) ?> | Scheduled <?= e(format_date($slot['scheduled_payout_date'])) ?></div>
                            </div>
                            <span class="badge <?= e($statusClass) ?>"><?= e($slot['status']) ?></span>
                        </div>
                        <div class="daraja-log-meta">
                            <div><strong>Payout amount</strong><span><?= e(format_money($slot['payout_amount'])) ?></span></div>
                            <div><strong>Actual date</strong><span><?= e(!empty($slot['actual_payout_date']) ? format_date($slot['actual_payout_date']) : 'Not paid') ?></span></div>
                            <div><strong>Method</strong><span><?= e(!empty($slot['payment_method']) ? ucfirst((string) $slot['payment_method']) : '-') ?></span></div>
                            <div><strong>Reference</strong><span><?= e($slot['reference_no'] ?: '-') ?></span></div>
                        </div>
                        <?php if (($slot['status'] ?? '') === 'pending'): ?>
                            <div class="row g-3 mt-1">
                                <div class="col-lg-8">
                                    <form method="post" action="<?= e(url('merry-go-round/' . $slot['id'] . '/pay')) ?>" class="row g-3">
                                        <?= csrf_field() ?>
                                        <?= idempotency_field() ?>
                                        <div class="col-md-6">
                                            <label class="form-label">Payout date</label>
                                            <input class="form-control" type="date" name="actual_payout_date" value="<?= e(date('Y-m-d')) ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Method</label>
                                            <select class="form-select" name="payment_method" required>
                                                <option value="mpesa">M-Pesa</option>
                                                <option value="bank">Bank</option>
                                                <option value="cash">Cash</option>
                                                <option value="cheque">Cheque</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Reference</label>
                                            <input class="form-control" type="text" name="reference_no" placeholder="Optional">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Transaction cost</label>
                                            <input class="form-control" type="number" step="0.01" min="0" name="transaction_cost" value="0">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Payout note</label>
                                            <textarea class="form-control" name="notes" rows="2"></textarea>
                                        </div>
                                        <div class="col-12 d-flex justify-content-end">
                                            <button class="btn btn-primary" type="submit">Pay slot</button>
                                        </div>
                                    </form>
                                </div>
                                <div class="col-lg-4">
                                    <form method="post" action="<?= e(url('merry-go-round/' . $slot['id'] . '/skip')) ?>" class="member-loan-card h-100 d-flex flex-column gap-3">
                                        <?= csrf_field() ?>
                                        <div>
                                            <div class="fw-semibold mb-1">Skip slot</div>
                                            <div class="small-muted">Use only when the rotation resolution says this payout should be skipped.</div>
                                        </div>
                                        <textarea class="form-control" name="notes" rows="3" placeholder="Reason"></textarea>
                                        <div class="mt-auto d-grid">
                                            <button class="btn btn-outline-danger" type="submit">Skip</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
                <?php if (empty($slots)): ?>
                    <div class="text-center small-muted py-4">No merry-go-round slots found.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
