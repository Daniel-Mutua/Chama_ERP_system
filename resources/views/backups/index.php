<?php
$status = $dashboard['status'];
$history = $dashboard['history'];
$counts = $dashboard['counts'];
$paths = $dashboard['paths'];
$schedule = $schedule ?? [];
$scheduleOptions = $scheduleOptions ?? [];
$backupEmbedded = !empty($backupEmbedded);
$backupActionBasePath = trim((string) ($backupActionBasePath ?? 'backups'), '/');
$scheduleFrequency = (string) old('frequency', $schedule['frequency'] ?? 'daily');
$scheduleTask = is_array($schedule['task'] ?? null) ? $schedule['task'] : [];
$scheduleConfigured = !empty($schedule['configured']);
$scheduleEnabled = !empty($schedule['enabled']);
$scheduleBadgeClass = !$scheduleConfigured
    ? 'text-bg-secondary'
    : ($scheduleEnabled && !empty($scheduleTask['exists']) ? 'text-bg-success' : ($scheduleEnabled ? 'text-bg-warning' : 'text-bg-secondary'));
$scheduleBadgeLabel = !$scheduleConfigured
    ? 'Not set'
    : ($scheduleEnabled && !empty($scheduleTask['exists']) ? 'Automatic' : ($scheduleEnabled ? 'Needs attention' : 'Manual only'));
$state = (string) ($status['state'] ?? 'not_run');
$isBackupRunning = $state === 'running';
$stateClass = match ($state) {
    'success' => 'text-bg-success',
    'running' => 'text-bg-info',
    'failed' => 'text-bg-danger',
    default => 'text-bg-secondary',
};
$progress = max(0, min(100, (int) ($status['progress'] ?? 0)));
$formatBytes = static function (int|float|null $bytes): string {
    if ($bytes === null || $bytes <= 0) {
        return '-';
    }

    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $value = (float) $bytes;
    $unitIndex = 0;

    while ($value >= 1024 && $unitIndex < count($units) - 1) {
        $value /= 1024;
        $unitIndex++;
    }

    return number_format($value, $unitIndex === 0 ? 0 : 1) . ' ' . $units[$unitIndex];
};
$totalStorage = (int) ($counts['total_storage_bytes'] ?? 0);
$freeStorage = (int) ($counts['free_storage_bytes'] ?? 0);
$usedStorage = (int) ($counts['used_storage_bytes'] ?? 0);
$totalUsedPercent = $totalStorage > 0 ? round(($usedStorage / $totalStorage) * 100, 1) : null;
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <?php if (!$backupEmbedded): ?>
            <h1 class="h3 fw-bold mb-1">Backups</h1>
        <?php else: ?>
            <div class="section-title mb-1">System backups</div>
        <?php endif; ?>
        <p class="small-muted mb-0">Monitor the htdocs zip, database snapshot, cloud copies, and storage capacity.</p>
    </div>
    <div class="backup-page-actions">
        <form method="post" action="<?= e(url($backupActionBasePath . '/run')) ?>" data-async-live-form>
            <?= csrf_field() ?>
            <button class="btn btn-primary backup-now-button" type="submit" data-loading-label="Starting..." <?= $isBackupRunning ? 'disabled' : '' ?>>
                <?= material_icon('backup') ?>
                <span><?= $isBackupRunning ? 'Backup running' : 'Backup now' ?></span>
            </button>
        </form>
        <span class="badge <?= e($stateClass) ?> rounded-pill px-3 py-2"><?= e(ucfirst(str_replace('_', ' ', $state))) ?></span>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Backup progress</div>
            <p class="metric-value"><?= e((string) $progress) ?>%</p>
            <div class="backup-progress mt-3" aria-label="Backup progress">
                <div class="backup-progress__bar <?= $state === 'running' ? 'is-running' : '' ?>" style="width: <?= e((string) $progress) ?>%"></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Cloud accounts</div>
            <p class="metric-value"><?= e((string) ($counts['successful_destinations'] ?? 0)) ?>/<?= e((string) ($counts['destinations'] ?? 0)) ?></p>
            <div class="metric-footnote">verified destinations</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Free storage</div>
            <p class="metric-value"><?= e($formatBytes($freeStorage)) ?></p>
            <div class="metric-footnote"><?= e($formatBytes($totalStorage)) ?> total across visible accounts</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Last update</div>
            <p class="metric-value backup-metric-date"><?= e(format_date($status['updated_at'] ?? null, 'd M H:i')) ?></p>
            <div class="metric-footnote">run <?= e((string) ($status['run_id'] ?? '-')) ?></div>
        </div>
    </div>
</div>

<div class="app-card mb-4">
    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-start gap-3 mb-3">
        <div>
            <div class="section-title mb-1">Automatic backup schedule</div>
            <div class="small-muted">Windows uses fixed Task Scheduler triggers, and only the selected frequency is allowed to run the full htdocs and database backup.</div>
        </div>
        <span class="badge <?= e($scheduleBadgeClass) ?> rounded-pill px-3 py-2"><?= e($scheduleBadgeLabel) ?></span>
    </div>

    <form method="post" action="<?= e(url($backupActionBasePath . '/schedule')) ?>" class="backup-schedule-form">
        <?= csrf_field() ?>
        <div class="backup-schedule-options" role="radiogroup" aria-label="Automatic backup frequency">
            <?php foreach ($scheduleOptions as $optionValue => $option): ?>
                <?php $inputId = 'backup_schedule_' . preg_replace('/[^a-z0-9_]/', '_', (string) $optionValue); ?>
                <input
                    class="backup-schedule-input"
                    type="radio"
                    name="frequency"
                    id="<?= e($inputId) ?>"
                    value="<?= e((string) $optionValue) ?>"
                    <?= $scheduleFrequency === (string) $optionValue ? 'checked' : '' ?>
                >
                <label class="backup-schedule-option" for="<?= e($inputId) ?>">
                    <strong><?= e((string) ($option['label'] ?? $optionValue)) ?></strong>
                    <span><?= e((string) ($option['description'] ?? '')) ?></span>
                </label>
            <?php endforeach; ?>
        </div>

        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mt-3">
            <div class="backup-run-meta">
                <span>Configured <?= e(format_date($schedule['configured_at'] ?? null, 'd M Y H:i')) ?></span>
                <span>Task <?= e((string) ($scheduleTask['task_name'] ?? $schedule['task_name'] ?? 'Chama Htdocs Cloud Backup')) ?></span>
            </div>
            <button class="btn btn-primary backup-schedule-submit" type="submit">
                <?= material_icon('backup') ?>
                <span>Save schedule</span>
            </button>
        </div>
    </form>

    <div class="daraja-log-meta daraja-log-meta--tight mt-3 mb-0">
        <div><strong>Current setting</strong><span><?= e((string) ($schedule['label'] ?? '-')) ?></span></div>
        <div><strong>Task status</strong><span><?= e((string) ($scheduleTask['status'] ?? '-')) ?></span></div>
        <div><strong>Next run</strong><span><?= e((string) ($scheduleTask['next_run_time'] ?? '-')) ?></span></div>
        <div><strong>Last run</strong><span><?= e((string) ($scheduleTask['last_run_time'] ?? '-')) ?></span></div>
    </div>

    <?php if (!empty($scheduleTask['error']) && empty($scheduleTask['exists']) && $scheduleEnabled): ?>
        <div class="alert alert-warning mt-3 mb-0"><?= e((string) $scheduleTask['error']) ?></div>
    <?php endif; ?>
</div>

<div class="app-card mb-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mb-3">
        <div>
            <div class="section-title mb-1">Current run</div>
            <div class="small-muted"><?= e((string) ($status['message'] ?? 'No backup message recorded.')) ?></div>
        </div>
        <div class="backup-run-meta">
            <span>Started <?= e(format_date($status['started_at'] ?? null, 'd M Y H:i')) ?></span>
            <span>Updated <?= e(format_date($status['updated_at'] ?? null, 'd M Y H:i')) ?></span>
        </div>
    </div>

    <div class="backup-progress backup-progress--large mb-3" aria-label="Current backup progress">
        <div class="backup-progress__bar <?= $state === 'running' ? 'is-running' : '' ?>" style="width: <?= e((string) $progress) ?>%"></div>
    </div>

    <div class="daraja-log-meta daraja-log-meta--tight mb-0">
        <div><strong>Source</strong><span><?= e((string) ($status['source_path'] ?? '-')) ?></span></div>
        <div><strong>Local zip</strong><span><?= e((string) ($status['temp_zip'] ?? '-')) ?></span></div>
        <div><strong>Database SQL</strong><span><?= e((string) ($status['database_sql'] ?? '-')) ?></span></div>
        <div><strong>Dated copy</strong><span><?= e((string) ($status['dated_zip_name'] ?? '-')) ?></span></div>
    </div>

    <?php if (!empty($status['error'])): ?>
        <div class="alert alert-danger mt-3 mb-0"><?= e((string) $status['error']) ?></div>
    <?php endif; ?>
</div>

<div class="app-card mb-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
        <div>
            <div class="section-title mb-1">Cloud backup storage</div>
            <div class="small-muted">
                <?= e((string) ($counts['storage_account_count'] ?? 0)) ?> account<?= (int) ($counts['storage_account_count'] ?? 0) === 1 ? '' : 's' ?> visible to the backup monitor.
            </div>
        </div>
        <div class="backup-storage-total">
            <span><?= e($formatBytes($usedStorage)) ?> used</span>
            <strong><?= e($totalUsedPercent === null ? '-' : $totalUsedPercent . '%') ?></strong>
        </div>
    </div>

    <div class="backup-storage-grid">
        <?php foreach ($status['destinations'] as $destination): ?>
            <?php
                $storage = $destination['storage'] ?? [];
                $available = !empty($storage['available']);
                $usedPercent = $available ? (float) ($storage['used_percent'] ?? 0) : 0.0;
                $barClass = $usedPercent >= 90 ? 'is-danger' : ($usedPercent >= 75 ? 'is-warning' : '');
                $accountEmail = (string) ($destination['account_email'] ?? '');
                $provider = (string) ($destination['provider'] ?? 'Cloud Drive');
            ?>
            <section class="backup-storage-item">
                <div class="backup-storage-item__top">
                    <div>
                        <div class="backup-storage-item__title-row">
                            <div class="backup-storage-item__title"><?= e((string) ($storage['drive'] ?? substr((string) $destination['backup_folder'], 0, 2))) ?></div>
                            <span class="backup-storage-item__provider"><?= e($provider) ?></span>
                        </div>
                        <?php if ($accountEmail !== ''): ?>
                            <div class="backup-storage-item__account"><?= e($accountEmail) ?></div>
                        <?php endif; ?>
                        <div class="small-muted"><?= e((string) $destination['backup_folder']) ?></div>
                    </div>
                    <span class="badge <?= $available ? 'text-bg-success' : 'text-bg-warning' ?>">
                        <?= $available ? 'visible' : 'not visible' ?>
                    </span>
                </div>

                <div class="backup-storage-meter">
                    <div class="backup-storage-meter__bar <?= e($barClass) ?>" style="width: <?= e((string) max(0, min(100, $usedPercent))) ?>%"></div>
                </div>

                <div class="backup-storage-item__stats">
                    <div><strong>Total</strong><span><?= e($formatBytes($storage['total_bytes'] ?? null)) ?></span></div>
                    <div><strong>Used</strong><span><?= e($formatBytes($storage['used_bytes'] ?? null)) ?></span></div>
                    <div><strong>Remaining</strong><span><?= e($formatBytes($storage['free_bytes'] ?? null)) ?></span></div>
                    <div><strong>Usage</strong><span><?= e($available ? $usedPercent . '%' : '-') ?></span></div>
                </div>

                <?php if (!$available && !empty($storage['error'])): ?>
                    <div class="backup-storage-item__note"><?= e((string) $storage['error']) ?></div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>

        <?php if (empty($status['destinations'])): ?>
            <div class="text-center small-muted py-4">No cloud destinations have been recorded yet.</div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="app-card h-100">
            <div class="section-title">Cloud copies</div>
            <div class="backup-copy-list">
                <?php foreach ($status['destinations'] as $destination): ?>
                    <article class="backup-copy-row">
                        <div>
                            <div class="fw-semibold"><?= e((string) ($destination['account_email'] ?? $destination['backup_folder'])) ?></div>
                            <div class="small-muted"><?= e((string) ($destination['provider'] ?? 'Cloud Drive')) ?> - <?= e((string) $destination['backup_folder']) ?></div>
                            <div class="small-muted"><?= e((string) ($destination['rolling_zip'] ?? '-')) ?></div>
                            <?php if (!empty($destination['dated_zip'])): ?>
                                <div class="small-muted"><?= e((string) $destination['dated_zip']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="backup-copy-row__meta">
                            <span class="badge <?= ($destination['status'] ?? '') === 'ok' ? 'text-bg-success' : 'text-bg-danger' ?>">
                                <?= e((string) ($destination['status'] ?? 'unknown')) ?>
                            </span>
                            <span><?= e($formatBytes($destination['zip_size_bytes'] ?? null)) ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
                <?php if (empty($status['destinations'])): ?>
                    <div class="text-center small-muted py-4">No copied files have been recorded yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="app-card h-100">
            <div class="section-title">Recent runs</div>
            <div class="backup-history-list">
                <?php foreach ($history as $run): ?>
                    <?php $runState = (string) ($run['state'] ?? 'unknown'); ?>
                    <article class="backup-history-row">
                        <div>
                            <div class="fw-semibold"><?= e(format_date($run['finished_at'] ?? null, 'd M Y H:i')) ?></div>
                            <div class="small-muted"><?= e((string) ($run['dated_zip_name'] ?? $run['rolling_zip_name'] ?? '-')) ?></div>
                        </div>
                        <span class="badge <?= $runState === 'success' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= e($runState) ?></span>
                    </article>
                <?php endforeach; ?>
                <?php if (empty($history)): ?>
                    <div class="text-center small-muted py-4">No backup history has been recorded yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="app-card mt-4">
    <div class="d-flex flex-column flex-md-row justify-content-between gap-2 mb-3">
        <div>
            <div class="section-title mb-1">Latest log</div>
            <div class="small-muted"><?= e((string) ($paths['log'] ?? '-')) ?></div>
        </div>
    </div>
    <pre class="backup-log mb-0"><?php foreach ($dashboard['log_tail'] as $line): ?><?= e((string) $line) . "\n" ?><?php endforeach; ?></pre>
</div>
