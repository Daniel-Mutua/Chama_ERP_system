<div class="mb-4">
    <span class="badge rounded-pill text-bg-light">Account recovery</span>
    <h2 class="h3 fw-bold mt-3 mb-2">Reset your password</h2>
    <p class="text-secondary mb-0">Use your email address or login phone number together with the one-time reset token issued by an admin.</p>
</div>

<form method="post" action="<?= e(url('forgot-password')) ?>" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-12">
        <label class="form-label" for="login">Email or phone number</label>
        <input class="form-control form-control-lg" id="login" type="text" name="login" value="<?= e(old('login')) ?>" placeholder="email@example.com or 07XXXXXXXX" required>
    </div>
    <div class="col-12">
        <label class="form-label" for="reset_token">Admin-issued reset token</label>
        <input class="form-control form-control-lg" id="reset_token" type="text" name="reset_token" value="<?= e(old('reset_token')) ?>" placeholder="ABC123.DEF456..." required>
    </div>
    <div class="col-12">
        <label class="form-label" for="password">New password</label>
        <input class="form-control form-control-lg" id="password" type="password" name="password" required>
    </div>
    <div class="col-12">
        <label class="form-label" for="password_confirmation">Confirm new password</label>
        <input class="form-control form-control-lg" id="password_confirmation" type="password" name="password_confirmation" required>
    </div>
    <div class="col-12 d-grid">
        <button class="btn btn-primary btn-lg" type="submit">Reset password</button>
    </div>
    <div class="col-12 text-center small-muted">
        Remembered it? <a href="<?= e(url('login')) ?>">Back to login</a>
    </div>
</form>
