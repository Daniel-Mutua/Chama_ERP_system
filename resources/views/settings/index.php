<?php
$user = $user ?? current_user();
$member = $member ?? current_member();
$chama = $chama ?? active_chama();
$roleLabel = ucfirst((string) ($member['access_role'] ?? 'member'));
$groupRoleLabel = ucfirst(str_replace('_', ' ', (string) ($member['group_role'] ?? 'member')));
$userFullName = trim((string) (($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')));
$canManageBackups = !empty($canManageBackups);
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Settings</h1>
        <p class="small-muted mb-0">Manage your account security, workspace shortcuts, and owner-only backup tools.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($roleLabel) ?></span>
</div>

<div class="row g-4">
    <div class="col-xl-5">
        <div class="app-card h-100">
            <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                <div>
                    <div class="section-title mb-1">Reset password</div>
                    <div class="small-muted">Confirm your current password before choosing a new one.</div>
                </div>
                <?= material_icon('settings') ?>
            </div>

            <form method="post" action="<?= e(url('settings/password')) ?>" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-12">
                    <label class="form-label" for="current_password">Current password</label>
                    <input class="form-control" id="current_password" type="password" name="current_password" autocomplete="current-password" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="settings_password">New password</label>
                    <input class="form-control" id="settings_password" type="password" name="password" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="settings_password_confirmation">Confirm new password</label>
                    <input class="form-control" id="settings_password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required>
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-primary" type="submit">Update password</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="app-card h-100">
                    <div class="section-title mb-3">Account profile</div>
                    <div class="settings-detail-list">
                        <div><span>Name</span><strong><?= e($userFullName !== '' ? $userFullName : 'User') ?></strong></div>
                        <div><span>Email</span><strong><?= e((string) ($user['email'] ?? '-')) ?></strong></div>
                        <div><span>Phone</span><strong><?= e((string) ($user['phone'] ?? '-')) ?></strong></div>
                        <div><span>Status</span><strong><?= e(ucfirst((string) ($user['status'] ?? 'active'))) ?></strong></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="app-card h-100">
                    <div class="section-title mb-3">Workspace access</div>
                    <div class="settings-detail-list">
                        <div><span>Chama</span><strong><?= e((string) ($chama['name'] ?? 'None selected')) ?></strong></div>
                        <div><span>Access role</span><strong><?= e($roleLabel) ?></strong></div>
                        <div><span>Group role</span><strong><?= e($groupRoleLabel) ?></strong></div>
                        <div><span>Last login</span><strong><?= e(format_date($user['last_login_at'] ?? null, 'd M Y H:i')) ?></strong></div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="app-card">
                    <div class="section-title mb-3">More settings</div>
                    <div class="settings-link-grid">
                        <?php if ($chama !== null && in_array((string) ($member['access_role'] ?? ''), ['admin', 'treasurer'], true)): ?>
                            <a class="settings-link-card" href="<?= e(url('chama')) ?>">
                                <?= material_icon('settings') ?>
                                <span>
                                    <strong>Chama setup</strong>
                                    <small>Contribution defaults, loan rates, and accounting settings.</small>
                                </span>
                            </a>
                            <a class="settings-link-card" href="<?= e(url('compliance')) ?>">
                                <?= material_icon('verified') ?>
                                <span>
                                    <strong>Compliance</strong>
                                    <small>Privacy notice and member consent wording.</small>
                                </span>
                            </a>
                        <?php endif; ?>
                        <a class="settings-link-card" href="<?= e(url('notifications')) ?>">
                            <?= material_icon('notifications') ?>
                            <span>
                                <strong>Notifications</strong>
                                <small>Review unread workspace and member alerts.</small>
                            </span>
                        </a>
                        <?php if ($canManageBackups): ?>
                            <a class="settings-link-card" href="#system-backups">
                                <?= material_icon('backup') ?>
                                <span>
                                    <strong>System backups</strong>
                                    <small>Run manual backups and schedule automatic copies.</small>
                                </span>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($canManageBackups): ?>
    <div class="settings-section-anchor mt-4" id="system-backups">
        <?php require view_path('backups/index.php'); ?>
    </div>
<?php elseif (App\Core\Auth::isSystemOwner()): ?>
    <div class="app-card mt-4">
        <div class="section-title mb-1">System backups</div>
        <p class="small-muted mb-0">Backups are available from the owner desktop console so the app can access the local htdocs and cloud-drive paths safely.</p>
    </div>
<?php endif; ?>
