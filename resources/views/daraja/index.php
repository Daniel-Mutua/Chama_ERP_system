<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-3 mb-2">
            <img class="mpesa-logo" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
            <h1 class="h3 fw-bold mb-0">Daraja M-Pesa Integration</h1>
        </div>
        <p class="small-muted mb-0">Manage Daraja callbacks, STK collections, C2B setup, balance queries, and payout operations from one place.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a class="btn btn-outline-dark btn-sm" href="<?= e(url('daraja/logs')) ?>">Open logs</a>
        <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($daraja['environment']) ?> environment</span>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="app-card h-100">
            <div class="section-title">Configuration status</div>
            <div class="small-muted mb-3">Fill these values manually on the server in <code>.env</code>.</div>
            <div class="mb-3">
                <span class="badge <?= $daraja['enabled'] ? 'text-bg-success' : 'text-bg-secondary' ?>">
                    <?= $daraja['enabled'] ? 'Daraja enabled' : 'Daraja disabled' ?>
                </span>
            </div>
            <?php if (!empty($daraja['missing'])): ?>
                <div class="alert alert-warning border-0 mb-3">
                    Missing configuration: <?= e(implode(', ', $daraja['missing'])) ?>
                </div>
            <?php endif; ?>
            <?php if (($daraja['sandbox_phone_lock'] ?? false) === true): ?>
                <div class="alert alert-warning border-0 mb-3">
                    Sandbox phone lock is active.
                    <?php if (!empty($daraja['sandbox_allowed_phones'])): ?>
                        Allowed test MSISDNs: <?= e(implode(', ', $daraja['sandbox_allowed_phones'])) ?>
                    <?php else: ?>
                        No sandbox MSISDNs are currently allowed. Add test numbers to <code>DARAJA_SANDBOX_ALLOWED_PHONES</code> before sending STK, C2B simulation, or B2C requests.
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="alert alert-info border-0 mb-3">
                STK Push requires a Daraja app with an active M-Pesa Express product and real values for your <?= e(strtolower($daraja['collection_label'])) ?> and passkey. If Safaricom shows <code>N/A</code> for either one, that app cannot send STK pushes yet.
            </div>
            <div class="small-muted mb-2">Collection mode: <?= e(ucfirst($daraja['collection_mode'])) ?></div>
            <div class="small-muted mb-2"><?= e($daraja['collection_label']) ?>: <?= e($daraja['shortcode'] !== '' ? $daraja['shortcode'] : 'Not set') ?></div>
            <div class="small-muted mb-3">STK transaction type: <?= e($daraja['stk_transaction_type']) ?></div>
            <div class="section-title">Callback URLs</div>
            <div class="small-muted mb-2"><strong>STK:</strong> <?= e($daraja['callback_urls']['stk']) ?></div>
            <div class="small-muted mb-2"><strong>C2B confirmation:</strong> <?= e($daraja['callback_urls']['c2b_confirmation']) ?></div>
            <div class="small-muted mb-2"><strong>C2B validation:</strong> <?= e($daraja['callback_urls']['c2b_validation']) ?></div>
            <div class="small-muted mb-2"><strong>B2C result:</strong> <?= e($daraja['callback_urls']['b2c_result']) ?></div>
            <div class="small-muted mb-2"><strong>B2C timeout:</strong> <?= e($daraja['callback_urls']['b2c_timeout']) ?></div>
            <div class="small-muted mb-2"><strong>Tx status result:</strong> <?= e($daraja['callback_urls']['transaction_status_result']) ?></div>
            <div class="small-muted mb-2"><strong>Tx status timeout:</strong> <?= e($daraja['callback_urls']['transaction_status_timeout']) ?></div>
            <div class="small-muted mb-2"><strong>Reversal result:</strong> <?= e($daraja['callback_urls']['reversal_result']) ?></div>
            <div class="small-muted mb-2"><strong>Reversal timeout:</strong> <?= e($daraja['callback_urls']['reversal_timeout']) ?></div>
            <div class="small-muted"><strong>Balance result:</strong> <?= e($daraja['callback_urls']['account_balance_result']) ?></div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="app-card">
            <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                <div class="section-title mb-0">Operations</div>
                <img class="mpesa-logo" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
            </div>
            <div class="row g-4">
                <div class="col-md-6">
                    <form method="post" action="<?= e(url('daraja/c2b/register-urls')) ?>" class="h-100 border rounded-4 p-3 mpesa-panel">
                        <?= csrf_field() ?>
                        <div class="fw-semibold mb-2">Register C2B URLs</div>
                        <p class="small-muted mb-3">Submit the active confirmation and validation URLs to Daraja.</p>
                        <button class="btn btn-primary btn-sm" type="submit">Register URLs</button>
                    </form>
                </div>
                <div class="col-md-6">
                    <form method="post" action="<?= e(url('daraja/account-balance')) ?>" class="h-100 border rounded-4 p-3 mpesa-panel">
                        <?= csrf_field() ?>
                        <div class="fw-semibold mb-2">Account balance query</div>
                        <p class="small-muted mb-3">Ask Daraja for the current balance on the configured <?= e(strtolower($daraja['collection_label'])) ?>.</p>
                        <button class="btn btn-outline-dark btn-sm" type="submit">Query balance</button>
                    </form>
                </div>
                <div class="col-md-6">
                    <form method="post" action="<?= e(url('daraja/c2b/simulate')) ?>" class="border rounded-4 p-3 mpesa-panel">
                        <?= csrf_field() ?>
                        <div class="fw-semibold mb-3">Simulate C2B</div>
                        <?php if (($daraja['collection_mode'] ?? 'paybill') === 'till'): ?>
                            <div class="alert alert-info border-0 py-2 px-3 small-muted">
                                Till collections mainly use STK Push with <code>CustomerBuyGoodsOnline</code>. C2B simulation is mostly useful for PayBill-style testing.
                            </div>
                        <?php endif; ?>
                        <div class="mb-2">
                            <label class="form-label">Member</label>
                            <select class="form-select" name="member_id">
                                <option value="">Use custom BillRefNumber</option>
                                <?php foreach ($members as $member): ?>
                                    <option value="<?= (int) $member['id'] ?>"><?= e($member['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Amount</label>
                            <input class="form-control" type="number" step="1" min="1" name="amount" value="<?= e(old('amount', '100')) ?>">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Phone number</label>
                            <input class="form-control" type="text" name="phone_number" value="<?= e(old('phone_number')) ?>" placeholder="07XXXXXXXX">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">BillRefNumber</label>
                            <input class="form-control" type="text" name="bill_ref_number" value="<?= e(old('bill_ref_number')) ?>" placeholder="Optional if member selected">
                        </div>
                        <button class="btn btn-primary btn-sm mpesa-button" type="submit">
                            <img class="mpesa-logo mpesa-logo--button" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
                            <span>Simulate C2B</span>
                        </button>
                    </form>
                </div>
                <div class="col-md-6">
                    <form method="post" action="<?= e(url('daraja/b2c')) ?>" class="border rounded-4 p-3 mpesa-panel">
                        <?= csrf_field() ?>
                        <div class="fw-semibold mb-3">B2C payout</div>
                        <?php if (($daraja['collection_mode'] ?? 'paybill') === 'till'): ?>
                            <div class="small-muted mb-3">This sends money out separately from the Till collection flow. It does not affect how member STK collections go into the Till.</div>
                        <?php endif; ?>
                        <div class="mb-2">
                            <label class="form-label">Amount</label>
                            <input class="form-control" type="number" step="1" min="1" name="amount" value="<?= e(old('amount', '100')) ?>">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Recipient phone</label>
                            <input class="form-control" type="text" name="phone_number" value="<?= e(old('phone_number')) ?>" placeholder="07XXXXXXXX">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Remarks</label>
                            <input class="form-control" type="text" name="remarks" value="<?= e(old('remarks')) ?>" placeholder="Loan disbursement or payout">
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Occasion</label>
                            <input class="form-control" type="text" name="occasion" value="<?= e(old('occasion')) ?>" placeholder="Optional">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Command ID</label>
                            <input class="form-control" type="text" name="command_id" value="<?= e(old('command_id', 'BusinessPayment')) ?>">
                        </div>
                        <button class="btn btn-outline-dark btn-sm mpesa-button" type="submit">
                            <img class="mpesa-logo mpesa-logo--button" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
                            <span>Send B2C request</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($unmatchedTransactions)): ?>
    <div class="app-card mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <div>
                <div class="section-title mb-0">M-Pesa reconciliation queue</div>
                <div class="small-muted">Successful C2B payments that could not be matched automatically.</div>
            </div>
            <span class="badge text-bg-warning"><?= e((string) count($unmatchedTransactions)) ?> unmatched</span>
        </div>
        <div class="daraja-log-list">
            <?php foreach ($unmatchedTransactions as $transaction): ?>
                <article class="daraja-log-card">
                    <div class="daraja-log-card__top">
                        <div>
                            <div class="daraja-log-card__title"><?= e($transaction['transaction_receipt'] ?: $transaction['local_reference']) ?></div>
                            <div class="small-muted">
                                <?= e(format_date($transaction['completed_at'] ?: $transaction['created_at'], 'd M Y H:i')) ?>
                                | <?= e($transaction['phone_number'] ?: 'Phone not supplied') ?>
                                | Ref: <?= e($transaction['account_reference'] ?: '-') ?>
                            </div>
                        </div>
                        <span class="badge text-bg-warning">unmatched</span>
                    </div>
                    <div class="daraja-log-meta">
                        <div><strong>Amount</strong><span><?= e($transaction['amount'] !== null ? format_money($transaction['amount']) : '-') ?></span></div>
                        <div><strong>Result</strong><span><?= e($transaction['result_desc'] ?: '-') ?></span></div>
                        <div><strong>Note</strong><span><?= e($transaction['reconciliation_note'] ?: '-') ?></span></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-lg-8">
                            <form method="post" action="<?= e(url('daraja/reconciliation/' . $transaction['id'] . '/match')) ?>" class="row g-3">
                                <?= csrf_field() ?>
                                <div class="col-md-6">
                                    <label class="form-label">Member</label>
                                    <select class="form-select" name="member_id" required>
                                        <option value="">Select member</option>
                                        <?php foreach ($members as $member): ?>
                                            <?php if ($member['status'] !== 'active') continue; ?>
                                            <option value="<?= (int) $member['id'] ?>"><?= e($member['full_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Contribution date</label>
                                    <input class="form-control" type="date" name="contribution_date" value="<?= e(date('Y-m-d')) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Schedule</label>
                                    <select class="form-select" name="schedule_type">
                                        <option value="adhoc">Adhoc</option>
                                        <option value="monthly">Monthly</option>
                                        <option value="weekly">Weekly</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Period start</label>
                                    <input class="form-control" type="date" name="period_start">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Period end</label>
                                    <input class="form-control" type="date" name="period_end">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Contribution note</label>
                                    <input class="form-control" type="text" name="notes" value="Reconciled M-Pesa payment">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Reconciliation note</label>
                                    <input class="form-control" type="text" name="reconciliation_note" value="Matched manually">
                                </div>
                                <div class="col-12 d-flex justify-content-end">
                                    <button class="btn btn-primary" type="submit">Match and post</button>
                                </div>
                            </form>
                        </div>
                        <div class="col-lg-4">
                            <form method="post" action="<?= e(url('daraja/reconciliation/' . $transaction['id'] . '/ignore')) ?>" class="member-loan-card h-100 d-flex flex-column gap-3">
                                <?= csrf_field() ?>
                                <div>
                                    <div class="fw-semibold mb-1">Ignore from queue</div>
                                    <div class="small-muted">Use only after confirming this payment should not become a contribution.</div>
                                </div>
                                <textarea class="form-control" name="reconciliation_note" rows="4" placeholder="Reason" required></textarea>
                                <div class="mt-auto d-grid">
                                    <button class="btn btn-outline-danger" type="submit">Ignore</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="app-card">
    <div class="section-title">Recent Daraja transactions</div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Created</th>
                    <th>Operation</th>
                    <th>Member</th>
                    <th>Reference</th>
                    <th>Status</th>
                    <th>Result</th>
                    <th class="text-end">Amount</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <tr>
                        <td><?= e(format_date($transaction['created_at'], 'd M Y H:i')) ?></td>
                        <td><?= e(str_replace('_', ' ', $transaction['operation'])) ?></td>
                        <td><?= e($transaction['full_name'] ?? '-') ?></td>
                        <td><?= e($transaction['transaction_receipt'] ?: ($transaction['checkout_request_id'] ?: $transaction['local_reference'])) ?></td>
                        <td><span class="badge text-bg-light"><?= e($transaction['status']) ?></span></td>
                        <td><?= e($transaction['result_desc'] ?: '-') ?></td>
                        <td class="text-end"><?= e($transaction['amount'] !== null ? format_money($transaction['amount']) : '-') ?></td>
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-2">
                                <?php if (!empty($transaction['checkout_request_id'])): ?>
                                    <form method="post" action="<?= e(url('daraja/transactions/' . $transaction['id'] . '/stk-status')) ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-dark" type="submit">STK status</button>
                                    </form>
                                <?php endif; ?>
                                <?php if (!empty($transaction['transaction_receipt'])): ?>
                                    <form method="post" action="<?= e(url('daraja/transactions/' . $transaction['id'] . '/status-query')) ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-dark" type="submit">Tx status</button>
                                    </form>
                                    <form method="post" action="<?= e(url('daraja/transactions/' . $transaction['id'] . '/reversal')) ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Reverse</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="8" class="text-center small-muted py-4">No Daraja transactions recorded yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
