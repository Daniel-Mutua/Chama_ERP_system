<?php
$settings = $dashboard['settings'];
$stats = $dashboard['consent_stats'];
$checklist = $dashboard['checklist'];
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Compliance</h1>
        <p class="small-muted mb-0">Track privacy notices, member consent, ODPC readiness, retention, and breach response contacts.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Privacy version</div>
            <p class="metric-value"><?= e($settings['privacy_version']) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">ODPC status</div>
            <p class="metric-value"><?= e(str_replace('_', ' ', $settings['odpc_registration_status'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Current consents</div>
            <p class="metric-value"><?= e((string) $stats['current_consents']) ?>/<?= e((string) $stats['total_members']) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Retention</div>
            <p class="metric-value"><?= e((string) $settings['data_retention_months']) ?> mo</p>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="app-card">
            <div class="section-title">Readiness checklist</div>
            <div class="daraja-log-list">
                <?php foreach ($checklist as $item): ?>
                    <article class="member-loan-card">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div>
                                <div class="fw-semibold"><?= e($item['label']) ?></div>
                                <div class="small-muted"><?= e($item['detail']) ?></div>
                            </div>
                            <span class="badge <?= !empty($item['complete']) ? 'text-bg-success' : 'text-bg-warning' ?>">
                                <?= !empty($item['complete']) ? 'done' : 'open' ?>
                            </span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="app-card">
            <div class="section-title">Privacy and trust settings</div>
            <form method="post" action="<?= e(url('compliance')) ?>" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-md-6">
                    <label class="form-label" for="privacy_version">Privacy notice version</label>
                    <input class="form-control" id="privacy_version" type="text" name="privacy_version" value="<?= e(old('privacy_version', $settings['privacy_version'])) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="odpc_registration_status">ODPC registration status</label>
                    <?php $odpcStatus = old('odpc_registration_status', $settings['odpc_registration_status']); ?>
                    <select class="form-select" id="odpc_registration_status" name="odpc_registration_status" required>
                        <option value="not_started" <?= $odpcStatus === 'not_started' ? 'selected' : '' ?>>Not started</option>
                        <option value="in_progress" <?= $odpcStatus === 'in_progress' ? 'selected' : '' ?>>In progress</option>
                        <option value="registered" <?= $odpcStatus === 'registered' ? 'selected' : '' ?>>Registered</option>
                        <option value="exempt" <?= $odpcStatus === 'exempt' ? 'selected' : '' ?>>Exempt</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="odpc_registration_number">ODPC registration number</label>
                    <input class="form-control" id="odpc_registration_number" type="text" name="odpc_registration_number" value="<?= e(old('odpc_registration_number', $settings['odpc_registration_number'] ?? '')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="data_retention_months">Data retention months</label>
                    <input class="form-control" id="data_retention_months" type="number" min="1" name="data_retention_months" value="<?= e(old('data_retention_months', $settings['data_retention_months'])) ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label" for="privacy_notice">Privacy notice</label>
                    <textarea class="form-control" id="privacy_notice" name="privacy_notice" rows="5" required><?= e(old('privacy_notice', $settings['privacy_notice'])) ?></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="breach_contact_name">Breach contact name</label>
                    <input class="form-control" id="breach_contact_name" type="text" name="breach_contact_name" value="<?= e(old('breach_contact_name', $settings['breach_contact_name'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="breach_contact_email">Breach contact email</label>
                    <input class="form-control" id="breach_contact_email" type="email" name="breach_contact_email" value="<?= e(old('breach_contact_email', $settings['breach_contact_email'] ?? '')) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="breach_contact_phone">Breach contact phone</label>
                    <input class="form-control" id="breach_contact_phone" type="text" name="breach_contact_phone" value="<?= e(old('breach_contact_phone', $settings['breach_contact_phone'] ?? '')) ?>">
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" id="member_consent_required" type="checkbox" name="member_consent_required" value="1" <?= !empty($settings['member_consent_required']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="member_consent_required">Require members to accept the current privacy notice</label>
                    </div>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button class="btn btn-primary" type="submit">Save compliance settings</button>
                </div>
            </form>
        </div>
    </div>
</div>
