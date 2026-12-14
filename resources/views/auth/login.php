<div class="mb-4">
    <span class="badge rounded-pill text-bg-light">Secure login</span>
    <h2 class="h3 fw-bold mt-3 mb-2">Welcome back</h2>
    <p class="text-secondary mb-0">Sign in with your email address or registered phone number to access the admin or member portal.</p>
</div>

<form method="post" action="<?= e(url('login')) ?>" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-12">
        <label class="form-label" for="login">Email or phone number</label>
        <input class="form-control form-control-lg" id="login" type="text" name="login" value="<?= e(old('login')) ?>" placeholder="email@example.com or 07XXXXXXXX" required>
    </div>
    <div class="col-12">
        <label class="form-label" for="password">Password</label>
        <input class="form-control form-control-lg" id="password" type="password" name="password" required>
    </div>
    <div class="col-12 text-end">
        <a class="small fw-semibold" href="<?= e(url('forgot-password')) ?>">Forgot password?</a>
    </div>
    <div class="col-12 d-grid">
        <button class="btn btn-primary btn-lg" type="submit">Login</button>
    </div>
    <div class="col-12 text-center small-muted">
        No account yet? <a href="<?= e(url('register')) ?>">Create one</a>
    </div>
</form>
