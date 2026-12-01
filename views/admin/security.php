<?php uiPageHeader('Account Security', 'Administrator recovery PIN for a locked account'); ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="glass-card saas-card animate-in">
            <div class="saas-card-header">
                <div class="saas-card-title"><i class="fa-solid fa-shield-halved me-2 text-warning"></i>Recovery PIN</div>
            </div>
            <div class="saas-card-body saas-form">
                <?php if (empty($recoveryReady)): ?>
                <div class="alert alert-warning mb-0">Recovery storage is not available yet. Apply the account recovery database update, then return to this page.</div>
                <?php else: ?>
                <p class="text-secondary">Generate a six-digit PIN for this administrator account. It is shown once, stored only as a secure hash, and works a single time if this account is locked. Residents, collectors, inventory managers, and finance managers cannot use it.</p>

                <?php if (!empty($pendingPin)): ?>
                <div class="alert alert-warning">
                    <strong>Save this PIN now.</strong> It will not be shown again.
                    <div class="font-monospace fs-2 fw-bold my-3 letter-spacing" style="letter-spacing:0.35rem"><?= e($pendingPin) ?></div>
                    <form method="post" action="<?= baseUrl('admin/security') ?>">
                        <?= Csrf::field() ?>
                        <input type="hidden" name="action" value="confirm_pin_saved">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="pin_saved" id="pin_saved" value="1" required>
                            <label class="form-check-label" for="pin_saved">I have saved this recovery PIN in a safe place.</label>
                        </div>
                        <button type="submit" class="btn-saas btn-saas-primary btn-saas-sm"><i class="fa-solid fa-check"></i> Confirm PIN saved</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="list-item border rounded-3 px-3 py-3 mb-4">
                    <div>
                        <span class="text-secondary small d-block">Current PIN</span>
                        <strong><?= !empty($pinConfigured) ? 'Saved' : 'Not set' ?></strong>
                        <?php if (empty($pinConfigured) && !empty($usedAt)): ?>
                        <div class="small text-secondary">Last PIN was used <?= formatDateTime($usedAt) ?> and is no longer valid.</div>
                        <?php endif; ?>
                    </div>
                    <span class="status-pill <?= !empty($pinConfigured) ? 'status-success' : 'status-warning' ?>"><span class="status-dot"></span><?= !empty($pinConfigured) ? 'Ready' : 'Needed' ?></span>
                </div>
                <form method="post" action="<?= baseUrl('admin/security') ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="generate_pin">
                    <button type="submit" class="btn-saas btn-saas-primary">
                        <i class="fa-solid fa-key"></i> <?= !empty($pinConfigured) ? 'Generate a replacement PIN' : 'Generate recovery PIN' ?>
                    </button>
                </form>
                <p class="small text-secondary mt-3 mb-0">A new PIN replaces the previous one. After a successful recovery you must generate another PIN the next time you sign in.</p>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
