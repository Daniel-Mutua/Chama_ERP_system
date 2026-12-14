<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Approvals</h1>
        <p class="small-muted mb-0">Configure multi-official approvals and execute requests after the threshold is met.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="app-card mb-4">
    <div class="section-title">Approval policies</div>
    <div class="row g-3">
        <?php foreach ($actionLabels as $actionType => $label): ?>
            <?php $policy = $policies[$actionType] ?? []; ?>
            <div class="col-lg-4">
                <form method="post" action="<?= e(url('approvals/policies/' . $actionType)) ?>" class="member-loan-card h-100">
                    <?= csrf_field() ?>
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <div class="fw-semibold"><?= e($label) ?></div>
                            <div class="small-muted">Applies when the amount is at or above the threshold.</div>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_enabled" value="1" <?= !empty($policy['is_enabled']) ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Approvals</label>
                            <input class="form-control" type="number" min="1" max="5" name="required_approvals" value="<?= e((string) ($policy['required_approvals'] ?? 1)) ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Threshold</label>
                            <input class="form-control" type="number" step="0.01" min="0" name="threshold_amount" value="<?= e(number_format((float) ($policy['threshold_amount'] ?? 0), 2, '.', '')) ?>">
                        </div>
                        <div class="col-12 d-grid">
                            <button class="btn btn-outline-dark" type="submit">Save policy</button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="app-card">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
        <div>
            <div class="section-title mb-0">Approval requests</div>
            <div class="small-muted">Requests execute automatically after enough approvals are recorded.</div>
        </div>
        <form method="get" action="<?= e(url('approvals')) ?>" class="d-flex gap-2">
            <select class="form-select" name="status">
                <?php foreach (['pending', 'approved', 'executed', 'rejected', 'cancelled', ''] as $status): ?>
                    <option value="<?= e($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>><?= e($status !== '' ? ucfirst($status) : 'All statuses') ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-outline-dark" type="submit">Filter</button>
        </form>
    </div>

    <div class="daraja-log-list">
        <?php foreach ($requests as $approval): ?>
            <?php
                $actionLabel = $actionLabels[$approval['action_type']] ?? str_replace('_', ' ', (string) $approval['action_type']);
                $approvedCount = (int) ($approval['approved_count'] ?? 0);
                $requiredCount = (int) ($approval['required_approvals'] ?? 1);
                $statusClass = match ((string) $approval['status']) {
                    'pending' => 'text-bg-warning',
                    'rejected' => 'text-bg-danger',
                    'executed' => 'text-bg-success',
                    default => 'text-bg-light',
                };
            ?>
            <article class="daraja-log-card">
                <div class="daraja-log-card__top">
                    <div>
                        <div class="daraja-log-card__title"><?= e($actionLabel) ?></div>
                        <div class="small-muted">
                            Requested by <?= e(trim(($approval['first_name'] ?? '') . ' ' . ($approval['last_name'] ?? '')) ?: 'User') ?>
                            on <?= e(format_date($approval['created_at'], 'd M Y H:i')) ?>
                        </div>
                    </div>
                    <div class="d-flex flex-column align-items-end gap-2">
                        <span class="badge <?= e($statusClass) ?>"><?= e($approval['status']) ?></span>
                        <span class="badge text-bg-light"><?= e($approvedCount . '/' . $requiredCount) ?> approvals</span>
                    </div>
                </div>
                <div class="daraja-log-meta">
                    <div><strong>Amount</strong><span><?= e(format_money($approval['amount'])) ?></span></div>
                    <div><strong>Subject</strong><span><?= e(($approval['subject_type'] ?: '-') . (!empty($approval['subject_id']) ? ' #' . $approval['subject_id'] : '')) ?></span></div>
                    <div><strong>Required</strong><span><?= e((string) $requiredCount) ?></span></div>
                    <div><strong>Status</strong><span><?= e($approval['status']) ?></span></div>
                </div>
                <?php if (!empty($approval['actions'])): ?>
                    <div class="small-muted mb-3">
                        <?php foreach ($approval['actions'] as $action): ?>
                            <div>
                                <?= e(ucfirst($action['decision'])) ?>:
                                <?= e(trim(($action['first_name'] ?? '') . ' ' . ($action['last_name'] ?? '')) ?: $action['email']) ?>
                                <?php if (!empty($action['comment'])): ?>
                                    | <?= e($action['comment']) ?>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (($approval['status'] ?? '') === 'pending'): ?>
                    <div class="row g-3">
                        <div class="col-lg-7">
                            <form method="post" action="<?= e(url('approvals/' . $approval['id'] . '/approve')) ?>" class="row g-2">
                                <?= csrf_field() ?>
                                <div class="col-12">
                                    <label class="form-label">Approval comment</label>
                                    <input class="form-control" type="text" name="comment" placeholder="Optional">
                                </div>
                                <div class="col-12 d-grid">
                                    <button class="btn btn-primary" type="submit">Approve</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-lg-5">
                            <form method="post" action="<?= e(url('approvals/' . $approval['id'] . '/reject')) ?>" class="row g-2">
                                <?= csrf_field() ?>
                                <div class="col-12">
                                    <label class="form-label">Reject reason</label>
                                    <input class="form-control" type="text" name="reason" placeholder="Required">
                                </div>
                                <div class="col-12 d-grid">
                                    <button class="btn btn-outline-danger" type="submit">Reject</button>
                                </div>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if (empty($requests)): ?>
            <div class="text-center small-muted py-4">No approval requests found.</div>
        <?php endif; ?>
    </div>
</div>
