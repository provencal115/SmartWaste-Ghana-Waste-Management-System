<?php uiPageHeader('New payroll', 'One record is allowed for each employee and month.'); ?>
<form method="post" action="<?= baseUrl('finance/payroll/create') ?>" class="glass-card saas-card saas-form p-4">
    <?= Csrf::field() ?>
    <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Employee</label><select class="form-select" name="employee_id" required><option value="">Select an active employee</option><?php foreach ($employees as $employee): ?><option value="<?= (int) $employee['id'] ?>"><?= e($employee['employee_code'] . ' · ' . $employee['full_name'] . ' · ' . formatCurrencyPlain((float) $employee['basic_salary'])) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Payroll month</label><input class="form-control" type="month" name="payroll_month" required value="<?= e(date('Y-m')) ?>"></div>
    </div>
    <button class="btn-saas btn-saas-primary mt-4">Create draft</button>
</form>
