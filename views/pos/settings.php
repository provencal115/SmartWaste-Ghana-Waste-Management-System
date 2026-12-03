<?php uiPageHeader('POS settings', 'These controls do not change administrator login security.'); ?>
<form method="post" action="<?= baseUrl('pos/settings') ?>" class="glass-card saas-card saas-form p-4">
    <?= Csrf::field() ?>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="allow_discount" value="1" id="allow_discount" <?= $allowDiscount ? 'checked' : '' ?>>
        <label class="form-check-label" for="allow_discount">Allow the Finance Manager to enter a discount on an office service sale</label>
    </div>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="field_pos_enabled" value="1" id="field_pos_enabled" <?= $fieldEnabled ? 'checked' : '' ?>>
        <label class="form-check-label" for="field_pos_enabled">Allow collectors to use Field POS</label>
    </div>
    <button class="btn-saas btn-saas-primary">Save</button>
</form>
