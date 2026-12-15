<?php $viewer = current_member(); ?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Dashboard</h1>
        <p class="small-muted mb-0">
            <?php if ($chama !== null): ?>
                Financial overview for <?= e($chama['name']) ?>.
            <?php else: ?>
                Create your first chama to start managing savings, members, and contributions.
            <?php endif; ?>
        </p>
    </div>
    <?php if ($chama !== null): ?>
        <div class="d-flex flex-wrap gap-2">
            <?php if (in_array(($viewer['access_role'] ?? ''), ['admin', 'treasurer'], true)): ?>
                <a class="btn btn-outline-dark" href="<?= e(url('reports')) ?>">Reports</a>
                <a class="btn btn-outline-dark" href="<?= e(url('balance-sheet')) ?>">Balance sheet</a>
            <?php endif; ?>
            <a class="btn btn-primary" href="<?= e(url('contributions')) ?>">Record contribution</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($chama === null): ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="app-card">
                <div class="section-title">Create your first chama</div>
                <form method="post" action="<?= e(url('chama')) ?>" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-6">
                        <label class="form-label" for="name">Chama name</label>
                        <input class="form-control" id="name" type="text" name="name" value="<?= e(old('name')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="registration_number">Registration number</label>
                        <input class="form-control" id="registration_number" type="text" name="registration_number" value="<?= e(old('registration_number')) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contribution_schedule">Contribution schedule</label>
                        <select class="form-select" id="contribution_schedule" name="contribution_schedule">
                            <option value="monthly">Monthly</option>
                            <option value="weekly">Weekly</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="default_contribution_amount">Default contribution amount</label>
                        <input class="form-control" id="default_contribution_amount" type="number" step="0.01" min="0" name="default_contribution_amount" value="<?= e(old('default_contribution_amount', '5000')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="loan_interest_rate">Loan interest rate (%)</label>
                        <input class="form-control" id="loan_interest_rate" type="number" step="0.01" min="0" name="loan_interest_rate" value="<?= e(old('loan_interest_rate', '10')) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="start_date">Start date</label>
                        <input class="form-control" id="start_date" type="date" name="start_date" value="<?= e(old('start_date', date('Y-m-d'))) ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="description">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= e(old('description')) ?></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" id="merry_go_round_enabled" type="checkbox" name="merry_go_round_enabled" value="1" checked>
                            <label class="form-check-label" for="merry_go_round_enabled">Enable merry-go-round tracking</label>
                        </div>
                    </div>
                    <div class="col-12 d-grid d-md-flex justify-content-md-end">
                        <button class="btn btn-primary" type="submit">Create chama</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="app-card h-100">
                <div class="section-title">What happens next?</div>
                <ul class="small-muted mb-0 ps-3">
                    <li>You become the chairperson with admin access for the new chama.</li>
                    <li>You can invite members and assign treasurer or secretary roles.</li>
                    <li>You can begin recording weekly or monthly contributions immediately.</li>
                </ul>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-label">Total savings</div>
                <p class="metric-value <?= e(negative_value_class($summary['total_savings'])) ?>"><?= e(format_money($summary['total_savings'])) ?></p>
                <div class="metric-footnote">Live running balance after every ledger transaction.</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-label">Monthly due per member</div>
                <p class="metric-value"><?= e(format_money($chama['default_contribution_amount'])) ?></p>
                <div class="metric-footnote">The next due month opens automatically on the 1st.</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-label">Active loans</div>
                <p class="metric-value"><?= e((string) $summary['active_loans']) ?></p>
                <div class="metric-footnote">Open balances are tracked member by member.</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="metric-card">
                <div class="metric-label">Total transaction cost</div>
                <p class="metric-value <?= e(negative_value_class($summary['total_transaction_cost'])) ?>"><?= e(format_money($summary['total_transaction_cost'])) ?></p>
                <div class="metric-footnote">Cumulative fees posted from contributions, payouts, and transfers.</div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-7">
            <div class="app-card chart-card">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-3">
                    <div>
                        <div class="section-title mb-1">Account balance trend</div>
                        <div class="small-muted">Tracks how the chama cash balance moves after each recorded ledger date.</div>
                    </div>
                    <span class="badge badge-soft rounded-pill">Last 8 balance points</span>
                </div>
                <div class="chart-card__canvas-wrap">
                    <div
                        data-app-chart
                        data-chart-kind="balance-trend"
                        data-chart-payload="<?= e(json_encode($summary['charts']['balance_trend'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                        role="img"
                        aria-label="Account balance trend chart"
                    ></div>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="app-card chart-card">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-3">
                    <div>
                        <div class="section-title mb-1">Monthly contributions</div>
                        <div class="small-muted">Shows paid-in contribution totals by month based on the live contributions book.</div>
                    </div>
                    <span class="badge badge-soft rounded-pill">Up to 6 months</span>
                </div>
                <div class="chart-card__canvas-wrap chart-card__canvas-wrap--compact">
                    <div
                        data-app-chart
                        data-chart-kind="monthly-contributions"
                        data-chart-payload="<?= e(json_encode($summary['charts']['monthly_contributions'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                        role="img"
                        aria-label="Monthly contributions chart"
                    ></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="app-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="section-title mb-0">Recent transactions</div>
                    <span class="badge badge-soft rounded-pill"><?= e($chama['contribution_schedule']) ?> schedule</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Description</th>
                                <th>Type</th>
                                <th>Member</th>
                                <th>Reference</th>
                                <th class="text-end">Gross</th>
                                <th class="text-end">Cost</th>
                                <th class="text-end">Balance After</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($summary['recent_transactions'] as $transaction): ?>
                                <tr>
                                    <td><?= e(format_date($transaction['transaction_date'], 'd M Y')) ?></td>
                                    <td><?= e($transaction['description']) ?></td>
                                    <td><span class="badge text-bg-light"><?= e(str_replace('_', ' ', $transaction['source_type'])) ?></span></td>
                                    <td><?= e($transaction['full_name'] ?? 'Chama') ?></td>
                                    <td><?= e($transaction['reference_code'] ?: '-') ?></td>
                                    <td class="text-end <?= $transaction['entry_type'] === 'credit' ? 'text-success' : 'text-danger' ?>">
                                        <?= e(($transaction['entry_type'] === 'credit' ? '+' : '-') . number_format((float) $transaction['amount'], 2)) ?>
                                    </td>
                                    <td class="text-end"><?= e(format_money($transaction['transaction_cost'])) ?></td>
                                    <td class="text-end fw-semibold <?= e(negative_value_class($transaction['balance_after'])) ?>"><?= e(format_money($transaction['balance_after'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="app-card mb-4">
                <div class="section-title">Chama profile</div>
                <div class="small-muted mb-2">Registration: <?= e($chama['registration_number'] ?: 'Not set') ?></div>
                <div class="small-muted mb-2">Monthly due per member: <?= e(format_money($chama['default_contribution_amount'])) ?></div>
                <div class="small-muted mb-2">Loan interest rate: <?= e(number_format((float) $chama['loan_interest_rate'], 2)) ?>%</div>
                <div class="small-muted mb-2">Accounting opens from: <?= e(format_date($summary['opening_balance']['opening_balance_date'])) ?></div>
                <div class="small-muted mb-2">Opening balance: <span class="<?= e(negative_value_class($summary['opening_balance']['opening_balance'])) ?>"><?= e(format_money($summary['opening_balance']['opening_balance'])) ?></span></div>
                <div class="small-muted mb-0">Outstanding loan balance: <span class="<?= e(negative_value_class(-1 * (float) $summary['outstanding_loan_balance'])) ?>"><?= e(format_money($summary['outstanding_loan_balance'])) ?></span></div>
            </div>
            <div class="app-card">
                <div class="section-title">Your chamas</div>
                <?php if (empty($chamas)): ?>
                    <p class="small-muted mb-0">No chama memberships yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($chamas as $userChama): ?>
                            <div class="list-group-item px-0">
                                <div class="fw-semibold"><?= e($userChama['name']) ?></div>
                                <div class="small-muted"><?= e(ucfirst($userChama['access_role'])) ?> / <?= e(ucfirst($userChama['group_role'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
