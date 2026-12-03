<?php uiPageHeader('Edit payroll', $payroll['full_name'] . ' · ' . $payroll['payroll_month']); ?>
<form method="post" action="<?= baseUrl('finance/payroll/edit') ?>" class="glass-card saas-card saas-form p-4" id="payrollForm">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= (int) $payroll['id'] ?>">
    <p>Basic salary for this period: <strong><?= formatCurrency((float) $payroll['basic_salary']) ?></strong></p>
    <p class="text-secondary">Gross salary = basic salary + allowances + bonuses. Net salary = gross salary − employee deductions. Absence is not deducted unless you enter it here.</p>
    <h2 class="h6">Allowances and bonuses</h2>
    <div id="earnings">
        <?php
        $earnings = $payroll['allowances'] ?: [['item_type' => 'allowance', 'label' => '', 'amount' => '']];
        foreach ($earnings as $item): ?>
        <div class="row g-2 mb-2 earn-row">
            <div class="col-md-3"><select class="form-select" name="earn_type[]"><option value="allowance" <?= ($item['item_type'] ?? '') === 'allowance' ? 'selected' : '' ?>>Allowance</option><option value="bonus" <?= ($item['item_type'] ?? '') === 'bonus' ? 'selected' : '' ?>>Bonus</option></select></div>
            <div class="col-md-5"><input class="form-control" name="earn_label[]" placeholder="Description" value="<?= e($item['label'] ?? '') ?>"></div>
            <div class="col-md-3"><input class="form-control" type="number" min="0" step="0.01" name="earn_amount[]" placeholder="Amount" value="<?= e((string) ($item['amount'] ?? '')) ?>"></div>
        </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="btn-saas btn-saas-ghost btn-saas-sm mb-4" id="addEarning">Add line</button>
    <h2 class="h6">Configured statutory rates for <?= e($payroll['payroll_month']) ?></h2>
    <?php if (!$rules): ?>
    <p class="text-secondary">No verified PAYE or SSNIT rate is active for this month. Enter those deductions manually and they will be labelled as manually entered.</p>
    <?php else: ?>
    <?php foreach ($rules as $rule): ?>
    <div class="form-check mb-2">
        <input class="form-check-input" type="checkbox" name="rule_ids[]" value="<?= (int) $rule['id'] ?>" id="rule<?= (int) $rule['id'] ?>">
        <label class="form-check-label" for="rule<?= (int) $rule['id'] ?>"><?= e($rule['label']) ?> · <?= e(rtrim(rtrim(number_format((float) $rule['rate_percent'], 2, '.', ''), '0'), '.')) ?>% of <?= e($rule['calculation_base']) ?> from <?= e($rule['effective_from']) ?><?= (int) $rule['deduct_from_employee'] === 1 ? '' : ' (not deducted from net pay)' ?></label>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    <h2 class="h6 mt-3">Manual deductions</h2>
    <div id="deductions">
        <?php
        $manuals = array_values(array_filter($payroll['deductions'], fn ($row) => $row['source'] === 'manual'));
        if (!$manuals) $manuals = [['label' => '', 'amount' => '']];
        foreach ($manuals as $item): ?>
        <div class="row g-2 mb-2">
            <div class="col-md-6"><input class="form-control" name="deduct_label[]" placeholder="Deduction name" value="<?= e($item['label'] ?? '') ?>"></div>
            <div class="col-md-4"><input class="form-control" type="number" min="0" step="0.01" name="deduct_amount[]" placeholder="Amount" value="<?= e((string) ($item['amount'] ?? '')) ?>"></div>
        </div>
        <?php endforeach; ?>
    </div>
    <button type="button" class="btn-saas btn-saas-ghost btn-saas-sm" id="addDeduction">Add manual deduction</button>
    <div class="mt-4"><button class="btn-saas btn-saas-primary">Save calculation</button></div>
</form>
<script>
document.getElementById('addEarning')?.addEventListener('click', () => {
    const row = document.querySelector('.earn-row');
    if (row) document.getElementById('earnings').appendChild(row.cloneNode(true));
});
document.getElementById('addDeduction')?.addEventListener('click', () => {
    const holder = document.getElementById('deductions');
    const row = holder.querySelector('.row');
    if (row) holder.appendChild(row.cloneNode(true));
});
</script>
