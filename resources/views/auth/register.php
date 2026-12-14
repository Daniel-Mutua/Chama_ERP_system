<div class="mb-4">
    <span class="badge rounded-pill text-bg-light">New account</span>
    <h2 class="h3 fw-bold mt-3 mb-2">Create your chama account</h2>
    <p class="text-secondary mb-0">Register as the first admin, then create your group and start tracking savings.</p>
</div>

<form method="post" action="<?= e(url('register')) ?>" class="row g-3">
    <?= csrf_field() ?>
    <div class="col-md-6">
        <label class="form-label" for="first_name">First name</label>
        <input class="form-control" id="first_name" type="text" name="first_name" value="<?= e(old('first_name')) ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="last_name">Last name</label>
        <input class="form-control" id="last_name" type="text" name="last_name" value="<?= e(old('last_name')) ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="email">Email address</label>
        <input class="form-control" id="email" type="email" name="email" value="<?= e(old('email')) ?>" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="phone">Phone number</label>
        <input class="form-control" id="phone" type="text" name="phone" value="<?= e(old('phone')) ?>" placeholder="07XXXXXXXX">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" id="password" type="password" name="password" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="password_confirmation">Confirm password</label>
        <input class="form-control" id="password_confirmation" type="password" name="password_confirmation" required>
    </div>
    <div class="col-12 d-grid">
        <button class="btn btn-primary btn-lg" type="submit">Register</button>
    </div>
    <div class="col-12 text-center small-muted">
        Already registered? <a href="<?= e(url('login')) ?>">Sign in</a>
    </div>
</form>
