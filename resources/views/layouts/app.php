<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Dashboard') . ' | ' . config('app.name')) ?></title>
    <script>
        (() => {
            const storageKey = 'chama.theme';
            let theme = null;

            try {
                theme = window.localStorage.getItem(storageKey);
            } catch (error) {
                // Storage is optional; fall back to the device preference.
            }

            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
                    ? 'dark'
                    : 'light';
            }

            document.documentElement.dataset.theme = theme;
            document.documentElement.dataset.bsTheme = theme;
        })();
    </script>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('assets/images/app-logo.svg')) ?>">
    <link rel="shortcut icon" href="<?= e(asset('assets/images/app-logo.svg')) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('assets/images/app-logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="app-shell-page">
    <?php $user = current_user(); ?>
    <?php $member = current_member(); ?>
    <?php $chama = active_chama(); ?>
    <?php
        $currentPath = current_path();
        $hasFinanceTools = in_array(($member['access_role'] ?? ''), ['admin', 'treasurer'], true);
        $isMemberPortal = ($member['access_role'] ?? '') === 'member';
        $notificationCount = 0;

        if ($member !== null && $chama !== null) {
            $notificationService = new App\Services\NotificationService();
            $notificationCount = $isMemberPortal
                ? $notificationService->unreadCountForMember((int) $chama['id'], (int) $member['id'], isset($user['id']) ? (int) $user['id'] : null)
                : $notificationService->unreadCountForAdmin((int) $chama['id'], isset($user['id']) ? (int) $user['id'] : null);
        }

        $userFullName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        $userInitials = strtoupper(substr((string) ($user['first_name'] ?? 'U'), 0, 1) . substr((string) ($user['last_name'] ?? ''), 0, 1));
        $brandPath = $isMemberPortal ? 'member-portal' : 'dashboard';
        $navSections = $member === null
            ? [
                'Workspace' => [
                    ['label' => 'Dashboard', 'path' => 'dashboard', 'icon' => 'dashboard', 'exact' => true],
                    ['label' => 'Chama', 'path' => 'chama', 'icon' => 'settings'],
                    ['label' => 'Settings', 'path' => 'settings', 'icon' => 'settings'],
                ],
            ]
            : ($isMemberPortal
            ? [
                'My Portal' => [
                    ['label' => 'Dashboard', 'path' => 'member-portal', 'icon' => 'dashboard', 'exact' => true],
                    ['label' => 'My Contributions', 'path' => 'member-portal/contributions', 'icon' => 'payments'],
                    ['label' => 'My Loan', 'path' => 'member-portal/loan', 'icon' => 'account_balance'],
                    ['label' => 'My Statement', 'path' => 'member-portal/statement', 'icon' => 'receipt_long'],
                    ['label' => 'Notifications', 'path' => 'notifications', 'icon' => 'notifications'],
                    ['label' => 'Settings', 'path' => 'settings', 'icon' => 'settings'],
                ],
                'Payments' => [
                    ['label' => 'Pay with M-Pesa', 'path' => 'member-portal/pay', 'icon' => 'smartphone'],
                ],
            ]
            : [
                'Workspace' => [
                    ['label' => 'Dashboard', 'path' => 'dashboard', 'icon' => 'dashboard', 'exact' => true],
                    ['label' => 'Chama', 'path' => 'chama', 'icon' => 'settings'],
                    ['label' => 'Members', 'path' => 'members', 'icon' => 'groups'],
                    ['label' => 'Settings', 'path' => 'settings', 'icon' => 'settings'],
                ],
                'Finance' => [
                    ['label' => 'Contributions', 'path' => 'contributions', 'icon' => 'payments'],
                    ['label' => 'Loans', 'path' => 'loans', 'icon' => 'account_balance'],
                    ['label' => 'Expenses', 'path' => 'expenses', 'icon' => 'receipt_long'],
                    ['label' => 'Merry-Go-Round', 'path' => 'merry-go-round', 'icon' => 'groups'],
                    ['label' => 'Approvals', 'path' => 'approvals', 'icon' => 'verified'],
                    ['label' => 'Ledger', 'path' => 'ledger', 'icon' => 'receipt_long'],
                    ['label' => 'Integrity', 'path' => 'audit', 'icon' => 'verified'],
                    ['label' => 'Cash Book', 'path' => 'cashbook', 'icon' => 'receipt_long'],
                ],
            ]);

        if ($hasFinanceTools && !$isMemberPortal) {
            $navSections['Insights'] = [
                ['label' => 'Reports', 'path' => 'reports', 'icon' => 'analytics'],
                ['label' => 'Balance Sheet', 'path' => 'balance-sheet', 'icon' => 'balance'],
                ['label' => 'M-Pesa', 'path' => 'daraja', 'icon' => 'smartphone'],
                ['label' => 'Compliance', 'path' => 'compliance', 'icon' => 'settings'],
            ];
        }
    ?>

    <div class="app-shell">
        <aside class="app-sidebar" data-app-sidebar aria-label="Primary navigation">
            <div class="app-sidebar__panel">
                <div class="app-sidebar__brand">
                    <a class="app-sidebar__brand-link" href="<?= e(url($brandPath)) ?>">
                        <img class="app-sidebar__brand-icon" src="<?= e(asset('assets/images/app-logo.svg')) ?>" alt="Chama Manager logo">
                        <span class="app-sidebar__brand-copy">
                            <span class="app-sidebar__brand-title">Chama Manager</span>
                            <span class="app-sidebar__brand-subtitle"><?= e($chama['name'] ?? 'Finance workspace') ?></span>
                        </span>
                    </a>
                    <button class="app-sidebar__close d-lg-none" type="button" data-sidebar-close aria-label="Close sidebar">
                        <?= material_icon('close') ?>
                    </button>
                </div>

                <div class="app-sidebar__scroll">
                    <?php foreach ($navSections as $sectionLabel => $items): ?>
                        <section class="app-sidebar__section">
                            <div class="app-sidebar__section-label"><?= e($sectionLabel) ?></div>
                            <nav class="app-sidebar-nav">
                                <?php foreach ($items as $item): ?>
                                    <?php
                                        $isActive = !empty($item['exact'])
                                            ? $currentPath === trim($item['path'], '/')
                                            : is_active_route($item['path']);
                                    ?>
                                    <a
                                        class="app-sidebar-nav__link <?= $isActive ? 'is-active' : '' ?>"
                                        href="<?= e(url($item['path'])) ?>"
                                        data-sidebar-link
                                        data-tooltip="<?= e($item['label']) ?>"
                                        aria-label="<?= e($item['label']) ?>"
                                        title="<?= e($item['label']) ?>"
                                    >
                                        <?= material_icon($item['icon'], 'app-sidebar-nav__icon') ?>
                                        <span class="app-sidebar-nav__label"><?= e($item['label']) ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </nav>
                        </section>
                    <?php endforeach; ?>
                </div>
            </div>
        </aside>

        <div class="app-shell__backdrop" data-sidebar-backdrop></div>

        <div class="app-shell__main">
            <header class="app-topbar">
                <div class="app-topbar__left">
                    <button class="app-topbar__toggle" type="button" data-sidebar-toggle aria-label="Toggle navigation">
                        <?= material_icon('menu') ?>
                    </button>

                    <div class="app-topbar__titles">
                        <div class="app-topbar__eyebrow">Workspace</div>
                        <div class="app-topbar__title"><?= e($pageTitle ?? 'Dashboard') ?></div>
                    </div>

                    <?php if ($chama !== null): ?>
                        <span class="app-topbar__chip d-none d-md-inline-flex"><?= e($chama['name']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="app-topbar__right">
                    <?php if ($isMemberPortal && $chama !== null): ?>
                        <a class="btn btn-primary app-topbar__quick-action app-topbar__quick-action--mpesa" href="<?= e(url('member-portal/pay')) ?>">
                            <img class="mpesa-logo mpesa-logo--button" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
                            <span class="app-topbar__quick-label">Pay with M-Pesa</span>
                        </a>
                    <?php elseif ($hasFinanceTools && $chama !== null): ?>
                        <a class="btn btn-primary app-topbar__quick-action" href="<?= e(url('contributions')) ?>">
                            <?= material_icon('add_circle') ?>
                            <span class="app-topbar__quick-label">Record Contribution</span>
                        </a>
                    <?php endif; ?>

                    <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" title="Switch to dark mode">
                        <span class="theme-toggle__symbol" aria-hidden="true" data-theme-symbol>☾</span>
                        <span class="theme-toggle__label d-none d-xl-inline" data-theme-label>Dark mode</span>
                    </button>

                    <a class="app-topbar__icon-button" href="<?= e(url('notifications')) ?>" aria-label="Notifications">
                        <?= material_icon('notifications') ?>
                        <?php if ($notificationCount > 0): ?>
                            <span class="app-topbar__icon-dot" aria-hidden="true"></span>
                        <?php endif; ?>
                    </a>

                    <div class="dropdown">
                        <button class="app-profile-button" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="app-profile-button__avatar"><?= e($userInitials !== '' ? $userInitials : 'U') ?></span>
                            <span class="app-profile-button__copy d-none d-md-flex">
                                <span class="app-profile-button__name"><?= e($userFullName !== '' ? $userFullName : 'User') ?></span>
                                <span class="app-profile-button__meta"><?= e($user['email'] ?? '') ?></span>
                            </span>
                            <?= material_icon('expand_more', 'app-profile-button__chevron') ?>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end app-profile-menu">
                            <div class="app-profile-menu__header">
                                <div class="app-profile-menu__name"><?= e($userFullName !== '' ? $userFullName : 'User') ?></div>
                                <div class="app-profile-menu__meta"><?= e($user['email'] ?? '') ?></div>
                            </div>
                            <div class="app-profile-menu__body">
                                <div class="app-profile-menu__line">
                                    <span>Role</span>
                                    <strong><?= e(ucfirst($member['access_role'] ?? 'member')) ?></strong>
                                </div>
                                <div class="app-profile-menu__line">
                                    <span>Group role</span>
                                    <strong><?= e(ucfirst(str_replace('_', ' ', $member['group_role'] ?? 'member'))) ?></strong>
                                </div>
                                <div class="app-profile-menu__line">
                                    <span>Chama</span>
                                    <strong><?= e($chama['name'] ?? 'None') ?></strong>
                                </div>
                            </div>
                            <div class="app-profile-menu__footer">
                                <form method="post" action="<?= e(url('logout')) ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-outline-dark w-100" type="submit">Logout</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="app-content">
                <?php require view_path('partials/alerts.php'); ?>
                <div class="app-content__inner" data-live-sync-region data-live-sync-interval="<?= e((string) ($liveSyncInterval ?? 4000)) ?>">
                    <?= $content ?>
                </div>
            </main>
        </div>
    </div>

    <div class="app-modal" data-app-modal="loan-approval" hidden>
        <div class="app-modal__backdrop" data-close-modal></div>
        <div class="app-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="loanApprovalTitle">
            <div class="app-modal__header">
                <div>
                    <h2 class="h5 fw-bold mb-1" id="loanApprovalTitle">Approve and disburse loan</h2>
                    <p class="small-muted mb-0">Review the final loan details below, then enter your admin password to complete the disbursement.</p>
                </div>
                <button class="app-modal__close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="app-modal__body">
                <div class="app-modal__warning">
                    This will immediately disburse the approved loan and post it into the live loan balances and ledger.
                </div>
                <div class="app-modal__summary app-modal__summary--stacked" data-loan-approval-summary></div>
                <div class="mt-3">
                    <label class="form-label" for="loan_approval_password">Admin password</label>
                    <input class="form-control" id="loan_approval_password" type="password" autocomplete="current-password" required>
                </div>
                <div class="col-12 d-flex justify-content-end gap-2 mt-3">
                    <button class="btn btn-outline-dark" type="button" data-close-modal>Cancel</button>
                    <button class="btn btn-primary" type="button" data-confirm-loan-approval>Approve and disburse</button>
                </div>
            </div>
        </div>
    </div>

    <div class="app-modal" data-app-modal="confirm-action" hidden>
        <div class="app-modal__backdrop" data-close-modal></div>
        <div class="app-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="confirmActionTitle">
            <div class="app-modal__header">
                <div>
                    <h2 class="h5 fw-bold mb-1" id="confirmActionTitle" data-confirm-title>Confirm action</h2>
                    <p class="small-muted mb-0" data-confirm-message>Please confirm that you want to continue.</p>
                </div>
                <button class="app-modal__close" type="button" data-close-modal aria-label="Close">&times;</button>
            </div>
            <div class="app-modal__body">
                <div class="col-12 d-flex justify-content-end gap-2">
                    <button class="btn btn-outline-dark" type="button" data-confirm-cancel>Cancel</button>
                    <button class="btn btn-danger" type="button" data-confirm-submit>Continue</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.__appAssetBase = <?= json_encode(asset('assets'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?= e(asset('assets/js/app.js')) ?>"></script>
    <?php foreach (($pageScripts ?? []) as $script): ?>
        <script src="<?= e($script) ?>"></script>
    <?php endforeach; ?>
</body>
</html>
