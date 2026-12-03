<?php uiPageHeader('Payslips', 'Open a payslip only for payroll you are allowed to view.'); ?>
<?php if (!$payrolls): ?>
<?php uiEmptyState('fa-receipt', 'No payslips', 'Payslips are created from saved payroll records.', null, 'wallet'); ?>
<?php else: ?>
<div class="table-responsive glass-card saas-card"><table class="table saas-table mb-0"><thead><tr><th>Month</th><th>Employee</th><th>Net salary</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($payrolls as $row): ?>
<tr>
    <td><?= e($row['payroll_month']) ?></td>
    <td><?= e($row['employee_code'] . ' · ' . $row['full_name']) ?></td>
    <td><?= formatCurrency((float) $row['net_salary']) ?></td>
    <td><?= e(PayrollModel::statuses()[$row['status']]) ?></td>
    <td>
        <a class="btn-saas btn-saas-ghost btn-saas-sm" href="<?= baseUrl('finance/payslip', ['id' => $row['id']]) ?>">View</a>
        <a class="btn-saas btn-saas-ghost btn-saas-sm" href="<?= baseUrl('finance/payslip/pdf', ['id' => $row['id']]) ?>">PDF</a>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
