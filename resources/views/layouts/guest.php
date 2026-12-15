<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Welcome') . ' | ' . config('app.name')) ?></title>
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
<body class="bg-soft">
    <div class="hero-shell">
        <button class="theme-toggle theme-toggle--guest" type="button" data-theme-toggle aria-label="Switch to dark mode" title="Switch to dark mode">
            <span class="theme-toggle__symbol" aria-hidden="true" data-theme-symbol>☾</span>
            <span class="theme-toggle__label" data-theme-label>Dark mode</span>
        </button>
        <div class="container py-5">
            <div class="row align-items-center g-4">
                <div class="col-lg-6">
                    <span class="eyebrow">Kenyan Savings Groups</span>
                    <h1 class="display-5 fw-bold mt-3 mb-3">Run your chama with structure, visibility, and confidence.</h1>
                    <p class="lead text-secondary mb-4">
                        Track members, contributions, loans, expenses, merry-go-round cycles, and financial activity in one production-ready system.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-primary btn-lg" href="<?= e(url('register')) ?>">Create account</a>
                        <a class="btn btn-outline-dark btn-lg" href="<?= e(url('login')) ?>">Sign in</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="glass-panel">
                        <?php require view_path('partials/alerts.php'); ?>
                        <?= $content ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>
        window.__appAssetBase = <?= json_encode(asset('assets'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?= e(asset('assets/js/app.js')) ?>"></script>
</body>
</html>
