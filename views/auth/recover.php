<div class="row justify-content-center">
<div class="col-md-5 col-lg-4">
<div class="auth-card animate-in">
    <div class="auth-card-header">
        <div class="auth-logo"><img src="<?= e(siteLogo()) ?>" alt="SmartWaste logo" width="56" height="56"></div>
        <h4 class="fw-bold mb-1">Recover Account</h4>
        <p class="text-secondary small mb-0">Administrator accounts only. Enter the six-digit recovery PIN.</p>
    </div>
    <div class="auth-card-body saas-form">
        <?php if (!empty($limited)): ?>
        <div class="alert alert-warning">Too many incorrect recovery attempts. Recovery is temporarily unavailable. You can still sign in with your password after the 15-minute lockout ends.</div>
        <?php elseif (!empty($show_form)): ?>
        <form method="post" action="<?= baseUrl('auth/recover') ?>" autocomplete="off">
            <?= Csrf::field() ?>
            <div class="mb-4">
                <label for="recovery_pin" class="form-label fw-semibold">Six-Digit Recovery PIN</label>
                <input type="password" name="recovery_pin" id="recovery_pin" class="form-control form-control-lg text-center" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="off" required placeholder="••••••">
            </div>
            <button type="submit" class="btn-saas btn-saas-primary w-100 justify-content-center"><i class="fa-solid fa-shield-halved"></i> Submit recovery PIN</button>
        </form>
        <?php else: ?>
        <div class="alert alert-secondary mb-0">Administrator recovery is only available while the administrator account is locked.</div>
        <?php endif; ?>
        <a href="<?= baseUrl('auth/login') ?>" class="d-block text-center mt-3 small"><i class="fa-solid fa-arrow-left me-1"></i> Back to login</a>
    </div>
</div>
</div>
</div>
