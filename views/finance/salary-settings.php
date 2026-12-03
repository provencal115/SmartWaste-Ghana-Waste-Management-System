<?php uiPageHeader('Payroll deduction settings', 'Rates stay blank until a verified percentage and effective date are saved. Older payroll keeps the figures stored on that record.'); ?>
<?php foreach ($settings as $setting): ?>
<form method="post" action="<?= baseUrl('finance/salary-settings') ?>" class="glass-card saas-card saas-form p-4 mb-4">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int) $setting['id'] ?>">
    <h2 class="h6"><?= e($setting['label']) ?></h2>
    <p class="text-secondary"><?= e($setting['description']) ?></p>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Verified rate (%)</label><input class="form-control" type="number" min="0" max="100" step="0.0001" name="rate_percent" value="<?= $setting['rate_percent'] === null ? '' : e((string) $setting['rate_percent']) ?>" placeholder="Not set"></div>
        <div class="col-md-3"><label class="form-label">Apply to</label><select class="form-select" name="calculation_base"><option value="basic" <?= $setting['calculation_base'] === 'basic' ? 'selected' : '' ?>>Basic salary</option><option value="gross" <?= $setting['calculation_base'] === 'gross' ? 'selected' : '' ?>>Gross salary</option></select></div>
        <div class="col-md-3"><label class="form-label">Effective from</label><input class="form-control" type="date" name="effective_from" value="<?= e($setting['effective_from'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label">Effective to</label><input class="form-control" type="date" name="effective_to" value="<?= e($setting['effective_to'] ?? '') ?>"></div>
        <div class="col-md-6 form-check ms-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="active<?= (int) $setting['id'] ?>" <?= $setting['is_active'] ? 'checked' : '' ?>><label class="form-check-label" for="active<?= (int) $setting['id'] ?>">Use this verified rate on new payroll</label></div>
        <div class="col-md-6 form-check"><input class="form-check-input" type="checkbox" name="deduct_from_employee" value="1" id="deduct<?= (int) $setting['id'] ?>" <?= $setting['deduct_from_employee'] ? 'checked' : '' ?>><label class="form-check-label" for="deduct<?= (int) $setting['id'] ?>">Deduct from employee net pay</label></div>
    </div>
    <button class="btn-saas btn-saas-primary mt-3">Save <?= e($setting['label']) ?></button>
</form>
<?php endforeach; ?>
