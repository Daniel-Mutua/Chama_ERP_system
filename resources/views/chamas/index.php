<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Chama Management</h1>
        <p class="small-muted mb-0">Create a chama, update the current group profile, and keep financial settings consistent.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="app-card">
            <div class="section-title"><?= $chama !== null ? 'Update active chama' : 'Create a chama' ?></div>
            <form method="post" action="<?= e($chama !== null ? url('chama/' . $chama['id']) : url('chama')) ?>" class="row g-3">
                <?= csrf_field() ?>
                <?php if ($chama !== null): ?>
                    <?= method_field('PUT') ?>
                <?php endif; ?>
                <div class="col-md-6">
                    <label class="form-label" for="name">Chama name</label>
                    <input class="form-control" id="name" type="text" name="name" value="<?= e(old('name', $chama['name'] ?? '')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="registration_number">Registration number</label>
                    <input class="form-control" id="registration_number" type="text" name="registration_number" value="<?= e(old('registration_number', $chama['registration_number'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="contribution_schedule">Contribution schedule</label>
                    <select class="form-select" id="contribution_schedule" name="contribution_schedule">
                        <?php $schedule = old('contribution_schedule', $chama['contribution_schedule'] ?? 'monthly'); ?>
                        <option value="monthly" <?= $schedule === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                        <option value="weekly" <?= $schedule === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="default_contribution_amount">Default contribution amount</label>
                    <input class="form-control" id="default_contribution_amount" type="number" step="0.01" min="0" name="default_contribution_amount" value="<?= e(old('default_contribution_amount', $chama['default_contribution_amount'] ?? '5000')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="loan_interest_rate">Loan interest rate (%)</label>
                    <input class="form-control" id="loan_interest_rate" type="number" step="0.01" min="0" name="loan_interest_rate" value="<?= e(old('loan_interest_rate', $chama['loan_interest_rate'] ?? '10')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="loan_interest_rate_effective_date">Rate effective date</label>
                    <input class="form-control" id="loan_interest_rate_effective_date" type="date" name="loan_interest_rate_effective_date" value="<?= e(old('loan_interest_rate_effective_date', date('Y-m-d'))) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="loan_interest_rate_note">Rate change note</label>
                    <input class="form-control" id="loan_interest_rate_note" type="text" name="loan_interest_rate_note" value="<?= e(old('loan_interest_rate_note')) ?>" placeholder="Optional note about the rate change">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="start_date">Start date</label>
                    <input class="form-control" id="start_date" type="date" name="start_date" value="<?= e(old('start_date', $chama['start_date'] ?? date('Y-m-d'))) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?= e(old('description', $chama['description'] ?? '')) ?></textarea>
                </div>
                <div class="col-12">
                    <?php $merryGoRoundEnabled = old('merry_go_round_enabled', (string) ($chama['merry_go_round_enabled'] ?? '1')); ?>
                    <div class="form-check">
                        <input class="form-check-input" id="merry_go_round_enabled" type="checkbox" name="merry_go_round_enabled" value="1" <?= $merryGoRoundEnabled === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="merry_go_round_enabled">Enable merry-go-round tracking</label>
                    </div>
                </div>
                <div class="col-12 d-grid d-md-flex justify-content-md-end">
                    <button class="btn btn-primary" type="submit"><?= $chama !== null ? 'Save changes' : 'Create chama' ?></button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <?php if ($chama !== null): ?>
            <div class="app-card mb-4">
                <div class="section-title">Accounting Start</div>
                <form method="post" action="<?= e(url('chama/' . $chama['id'] . '/accounting-settings')) ?>" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-6">
                        <label class="form-label" for="opening_balance_date">Opening balance date</label>
                        <input class="form-control" id="opening_balance_date" type="date" name="opening_balance_date" value="<?= e(old('opening_balance_date', $accounting['opening_balance_date'] ?? '2026-04-01')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="opening_balance">Opening account balance</label>
                        <input class="form-control" id="opening_balance" type="number" step="0.01" name="opening_balance" value="<?= e(old('opening_balance', $accounting['opening_balance'] ?? '0.00')) ?>" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="opening_notes">Opening notes</label>
                        <textarea class="form-control" id="opening_notes" name="opening_notes" rows="3"><?= e(old('opening_notes', $accounting['opening_notes'] ?? '')) ?></textarea>
                    </div>
                    <div class="col-12 d-grid d-md-flex justify-content-md-end">
                        <button class="btn btn-outline-dark" type="submit">Save accounting start</button>
                    </div>
                </form>
            </div>
            <div class="app-card mb-4">
                <div class="section-title">Loan Rate History</div>
                <?php if (empty($rateHistory)): ?>
                    <p class="small-muted mb-0">No rate history recorded yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Effective</th>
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
        <?php endif; ?>
        <div class="app-card">
            <div class="section-title">Your memberships</div>
            <?php if (empty($chamas)): ?>
                <p class="small-muted mb-0">Once you create or join a chama, it will appear here.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Access</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($chamas as $item): ?>
                                <tr>
                                    <td><?= e($item['name']) ?></td>
                                    <td><?= e(ucfirst($item['access_role'])) ?></td>
                                    <td><span class="badge text-bg-light"><?= e($item['membership_status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
