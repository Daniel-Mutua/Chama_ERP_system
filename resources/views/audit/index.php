<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Ledger Integrity</h1>
        <p class="small-muted mb-0">This report recomputes balances from transaction history, checks source linkage, and validates the hash chain for tamper detection.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Status</div>
            <p class="metric-value <?= $report['healthy'] ? 'text-success' : 'text-danger' ?>"><?= e($report['healthy'] ? 'Healthy' : 'Attention needed') ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Transactions checked</div>
            <p class="metric-value"><?= e((string) $report['transaction_count']) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Anomalies</div>
            <p class="metric-value <?= $report['anomaly_count'] > 0 ? 'text-danger' : 'text-success' ?>"><?= e((string) $report['anomaly_count']) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Recomputed balance</div>
            <p class="metric-value"><?= e(format_money($report['recomputed_closing_balance'])) ?></p>
            <div class="metric-footnote">Verified at <?= e(format_date($report['verified_at'])) ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="app-card">
            <div class="section-title mb-3">Anomalies</div>
            <?php if (empty($report['anomalies'])): ?>
                <div class="alert alert-success border-0 mb-0">No ledger anomalies were detected in this verification run.</div>
            <?php else: ?>
                <div class="daraja-log-list">
                    <?php foreach ($report['anomalies'] as $anomaly): ?>
                        <article class="daraja-log-card">
                            <div class="daraja-log-card__top">
                                <div class="daraja-log-card__title"><?= e(str_replace('_', ' ', (string) ($anomaly['type'] ?? 'anomaly'))) ?></div>
                                <span class="badge text-bg-danger">flagged</span>
                            </div>
                            <div class="daraja-log-card__result"><?= e((string) ($anomaly['message'] ?? 'Ledger anomaly detected.')) ?></div>
                            <?php if (!empty($anomaly['transaction_id']) || !empty($anomaly['source_id']) || !empty($anomaly['details'])): ?>
                                <div class="daraja-log-meta mt-3">
                                    <?php if (!empty($anomaly['transaction_id'])): ?>
                                        <div><strong>Transaction</strong><span>#<?= e((string) $anomaly['transaction_id']) ?></span></div>
                                    <?php endif; ?>
                                    <?php if (!empty($anomaly['source_id'])): ?>
                                        <div><strong>Source</strong><span><?= e((string) ($anomaly['source_type'] ?? 'record')) ?> #<?= e((string) $anomaly['source_id']) ?></span></div>
                                    <?php endif; ?>
                                    <?php if (!empty($anomaly['details']) && is_array($anomaly['details'])): ?>
                                        <?php foreach ($anomaly['details'] as $label => $value): ?>
                                            <div><strong><?= e(ucfirst(str_replace('_', ' ', (string) $label))) ?></strong><span><?= e(is_scalar($value) || $value === null ? (string) ($value ?? 'null') : json_encode($value)) ?></span></div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="app-card">
            <div class="section-title mb-3">Recent Audit Activity</div>
            <?php if (empty($activityLogs)): ?>
                <p class="small-muted mb-0">No audit activity has been recorded yet.</p>
            <?php else: ?>
                <div class="daraja-log-list">
                    <?php foreach ($activityLogs as $log): ?>
                        <article class="daraja-log-card">
                            <div class="daraja-log-card__top">
                                <div class="daraja-log-card__title"><?= e(str_replace('_', ' ', (string) $log['action'])) ?></div>
                                <span class="badge text-bg-light"><?= e($log['severity']) ?></span>
                            </div>
                            <div class="small-muted"><?= e(format_date($log['created_at'])) ?></div>
                            <div class="daraja-log-card__result"><?= e($log['message']) ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
