<?php
$actions = '';
if (PayrollAccess::allows($user, 'payroll.settings')) {
    $actions .= '<a class="btn-saas btn-saas-ghost btn-saas-sm" href="' . baseUrl('finance/salary-settings') . '">Deduction settings</a> ';
}
if ($canPrepare) {
    $actions .= '<a class="btn-saas btn-saas-primary btn-saas-sm" href="' . baseUrl('finance/payroll/create') . '">New payroll</a>';
}
uiPageHeader('Payroll Processing', 'Prepare a monthly payroll, then submit it for approval before any payment is recorded.', $actions !== '' ? $actions : null);
?>
<form method="get" action="<?= baseUrl('finance/payroll') ?>" class="row g-2 mb-3">
    <div class="col-md-3"><input class="form-control" type="month" name="month" value="<?= e($filters['month']) ?>"></div>
    <div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><?php foreach (PayrollModel::statuses() as $value => $label): ?><option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button class="btn-saas btn-saas-ghost">Filter</button></div>
</form>
<?php if (!$payrolls): ?>
<?php uiEmptyState('fa-file-invoice-dollar', 'No payroll records', 'Payroll totals appear here only after a record is saved.', null, 'wallet'); ?>
<?php else: ?>
<div class="table-responsive glass-card saas-card"><table class="table saas-table mb-0"><thead><tr><th>Month</th><th>Employee</th><th>Gross</th><th>Deductions</th><th>Net</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($payrolls as $row): ?>
<tr>
    <td><?= e($row['payroll_month']) ?></td>
    <td><?= e($row['employee_code'] . ' · ' . $row['full_name']) ?></td>
    <td><?= formatCurrency((float) $row['gross_salary']) ?></td>
    <td><?= formatCurrency((float) $row['total_deductions']) ?></td>
    <td><?= formatCurrency((float) $row['net_salary']) ?></td>
    <td><?= e(PayrollModel::statuses()[$row['status']]) ?></td>
    <td><a class="btn-saas btn-saas-ghost btn-saas-sm" href="<?= baseUrl('finance/payroll/view', ['id' => $row['id']]) ?>">Open</a></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
