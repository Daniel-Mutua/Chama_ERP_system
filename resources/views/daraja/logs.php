<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-3 mb-2">
            <img class="mpesa-logo" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
            <h1 class="h3 fw-bold mb-0">Daraja Logs</h1>
        </div>
        <p class="small-muted mb-0">Inspect STK push results, callback events, raw payloads, and failure reasons without opening the database directly.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-dark" href="<?= e(url('daraja')) ?>">Back to Daraja</a>
        <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($daraja['environment']) ?> environment</span>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Successful</div>
            <p class="metric-value text-success"><?= e((string) ($statusCounts['success'] ?? 0)) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Pending / processing</div>
            <p class="metric-value"><?= e((string) (($statusCounts['pending'] ?? 0) + ($statusCounts['processing'] ?? 0))) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Failed</div>
            <p class="metric-value text-negative"><?= e((string) ($statusCounts['failed'] ?? 0)) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Callback events</div>
            <p class="metric-value"><?= e((string) $callbackCount) ?></p>
        </div>
    </div>
</div>

<div class="app-card mb-4">
    <div class="section-title">Filter logs</div>
    <form method="get" action="<?= e(url('daraja/logs')) ?>" class="row g-3">
        <div class="col-md-3">
            <label class="form-label" for="status">Transaction status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <?php foreach (['success', 'pending', 'processing', 'failed', 'draft'] as $status): ?>
                    <option value="<?= e($status) ?>" <?= ($filters['status'] ?? '') === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="operation">Operation</label>
            <select class="form-select" id="operation" name="operation">
                <option value="">All operations</option>
                <?php foreach ($operationOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($filters['operation'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="event_type">Callback event</label>
            <select class="form-select" id="event_type" name="event_type">
                <option value="">All callback events</option>
                <?php foreach ($eventTypeOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($filters['event_type'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="processed">Callback processed</label>
            <select class="form-select" id="processed" name="processed">
                <option value="">All</option>
                <option value="1" <?= ($filters['processed'] ?? '') === '1' ? 'selected' : '' ?>>Processed</option>
                <option value="0" <?= ($filters['processed'] ?? '') === '0' ? 'selected' : '' ?>>Unprocessed</option>
            </select>
        </div>
        <div class="col-md-9">
            <label class="form-label" for="search">Search</label>
            <input class="form-control" id="search" type="text" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="Receipt, checkout id, local reference, member name, phone, or failure text">
        </div>
        <div class="col-md-3 d-flex align-items-end gap-2">
            <button class="btn btn-primary flex-fill" type="submit">Apply filters</button>
            <a class="btn btn-outline-dark" href="<?= e(url('daraja/logs')) ?>">Reset</a>
        </div>
    </form>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="app-card">
            <div class="section-title">Transaction logs</div>
            <?php if ($transactions === []): ?>
                <p class="small-muted mb-0">No Daraja transactions matched the selected filters.</p>
            <?php else: ?>
                <div class="daraja-log-list">
                    <?php foreach ($transactions as $transaction): ?>
                        <?php
                            $requestPayload = $transaction['request_payload'] !== null ? json_encode($transaction['request_payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
                            $contextPayload = $transaction['context_payload'] !== null ? json_encode($transaction['context_payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
                            $responsePayload = $transaction['response_payload'] !== null ? json_encode($transaction['response_payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
                            $callbackPayload = $transaction['callback_payload'] !== null ? json_encode($transaction['callback_payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
                        ?>
                        <article class="daraja-log-card">
                            <div class="daraja-log-card__top">
                                <div>
                                    <div class="daraja-log-card__title"><?= e(str_replace('_', ' ', $transaction['operation'])) ?></div>
                                    <div class="small-muted"><?= e(format_date($transaction['created_at'], 'd M Y H:i:s')) ?></div>
                                </div>
                                <span class="badge <?= ($transaction['status'] ?? '') === 'failed' ? 'text-bg-danger' : (($transaction['status'] ?? '') === 'success' ? 'text-bg-success' : 'text-bg-light') ?>">
                                    <?= e((string) ($transaction['status'] ?? 'unknown')) ?>
                                </span>
                            </div>
                            <div class="daraja-log-meta">
                                <div><strong>Member</strong><span><?= e($transaction['full_name'] ?? '-') ?></span></div>
                                <div><strong>Amount</strong><span><?= e($transaction['amount'] !== null ? format_money($transaction['amount']) : '-') ?></span></div>
                                <div><strong>Receipt</strong><span><?= e($transaction['transaction_receipt'] ?: '-') ?></span></div>
                                <div><strong>Checkout ID</strong><span><?= e($transaction['checkout_request_id'] ?: '-') ?></span></div>
                                <div><strong>Reference</strong><span><?= e($transaction['local_reference'] ?: '-') ?></span></div>
                                <div><strong>Phone</strong><span><?= e($transaction['phone_number'] ?: '-') ?></span></div>
                            </div>
                            <div class="daraja-log-card__result <?= ($transaction['status'] ?? '') === 'failed' ? 'text-negative' : '' ?>">
                                <?= e($transaction['result_desc'] ?: 'No response description recorded.') ?>
                            </div>
                            <div class="daraja-log-accordion">
                                <?php if ($requestPayload !== null): ?>
                                    <details class="daraja-log-details">
                                        <summary>Request payload</summary>
                                        <pre class="daraja-log-payload"><?= e($requestPayload) ?></pre>
                                    </details>
                                <?php endif; ?>
                                <?php if ($contextPayload !== null): ?>
                                    <details class="daraja-log-details">
                                        <summary>Context payload</summary>
                                        <pre class="daraja-log-payload"><?= e($contextPayload) ?></pre>
                                    </details>
                                <?php endif; ?>
                                <?php if ($responsePayload !== null): ?>
                                    <details class="daraja-log-details">
                                        <summary>Response payload</summary>
                                        <pre class="daraja-log-payload"><?= e($responsePayload) ?></pre>
                                    </details>
                                <?php endif; ?>
                                <?php if ($callbackPayload !== null): ?>
                                    <details class="daraja-log-details">
                                        <summary>Callback payload</summary>
                                        <pre class="daraja-log-payload"><?= e($callbackPayload) ?></pre>
                                    </details>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="app-card">
            <div class="section-title">Callback logs</div>
            <?php if ($callbacks === []): ?>
                <p class="small-muted mb-0">No callback events matched the selected filters.</p>
            <?php else: ?>
                <div class="daraja-log-list daraja-log-list--callbacks">
                    <?php foreach ($callbacks as $callback): ?>
                        <?php $payload = $callback['payload'] !== null ? json_encode($callback['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null; ?>
                        <article class="daraja-log-card daraja-log-card--callback">
                            <div class="daraja-log-card__top">
                                <div>
                                    <div class="daraja-log-card__title"><?= e(str_replace('_', ' ', (string) $callback['event_type'])) ?></div>
                                    <div class="small-muted"><?= e(format_date($callback['created_at'], 'd M Y H:i:s')) ?></div>
                                </div>
                                <span class="badge <?= !empty($callback['processed']) ? 'text-bg-success' : 'text-bg-warning' ?>">
                                    <?= !empty($callback['processed']) ? 'processed' : 'unprocessed' ?>
                                </span>
                            </div>
                            <div class="daraja-log-meta daraja-log-meta--tight">
                                <div><strong>Operation</strong><span><?= e($callback['operation'] ?: '-') ?></span></div>
                                <div><strong>Member</strong><span><?= e($callback['full_name'] ?: '-') ?></span></div>
                                <div><strong>Receipt</strong><span><?= e($callback['transaction_receipt'] ?: '-') ?></span></div>
                                <div><strong>Checkout ID</strong><span><?= e($callback['checkout_request_id'] ?: '-') ?></span></div>
                                <div><strong>Reference</strong><span><?= e($callback['local_reference'] ?: '-') ?></span></div>
                                <div><strong>Tx status</strong><span><?= e($callback['transaction_status'] ?: '-') ?></span></div>
                            </div>
                            <?php if ($payload !== null): ?>
                                <details class="daraja-log-details">
                                    <summary>Callback payload</summary>
                                    <pre class="daraja-log-payload"><?= e($payload) ?></pre>
                                </details>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
