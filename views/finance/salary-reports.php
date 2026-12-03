<?php
$totals = $report['totals'];
$periodLabel = $report['month'] !== '' ? $report['month'] : $report['year'];
uiPageHeader('Payroll Reports', 'Totals are calculated from saved payroll records. Demonstration payments are labelled DEMO-PAY.');
?>
<form method="get" action="<?= baseUrl('finance/salary-reports') ?>" class="row g-2 mb-4">
    <div class="col-md-4">
        <select class="form-select" name="employee_id">
            <option value="">All employees</option>
            <?php foreach ($employees as $employee): ?>
            <option value="<?= (int) $employee['id'] ?>" <?= (int) $report['employee_id'] === (int) $employee['id'] ? 'selected' : '' ?>><?= e($employee['employee_code'] . ' · ' . $employee['full_name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3"><input class="form-control" type="month" name="month" value="<?= e($report['month']) ?>"></div>
    <div class="col-md-2"><input class="form-control" type="number" min="2000" max="2100" name="year" placeholder="Year" value="<?= e($report['year']) ?>"></div>
    <div class="col-md-2"><button class="btn-saas btn-saas-primary">Show</button></div>
</form>
<p class="mb-3"><a href="<?= baseUrl('finance/employees') ?>">Employee list</a></p>
<div class="row g-4 mb-4">
    <?php
    uiKpi('Payroll records', (int) $totals['records'], 'fa-file-invoice', 'primary', $periodLabel, 0);
    uiKpi('Gross salaries', formatCurrency((float) $totals['gross']), 'fa-sack-dollar', 'info', 'Excludes rejected', 1);
    uiKpi('Deductions', formatCurrency((float) $totals['deductions']), 'fa-minus', 'warning', 'Employee deductions', 2);
    uiKpi('Net salaries', formatCurrency((float) $totals['net']), 'fa-wallet', 'success', 'Excludes rejected', 3);
    ?>
</div>
<div class="row g-4 mb-4">
    <?php
    uiKpi('Paid salaries', formatCurrency((float) $totals['paid']), 'fa-circle-check', 'success', 'Payment recorded', 0);
    uiKpi('Outstanding', formatCurrency((float) $totals['outstanding']), 'fa-clock', 'warning', 'Approved, not paid', 1);
    ?>
</div>
<div class="glass-card saas-card p-4 mb-4">
    <h2 class="h6">Salary expenditure by month · <?= e($report['year']) ?></h2>
    <?php if (!$report['by_month']): ?><p class="text-secondary mb-0">No payroll for this year.</p><?php else: ?>
    <table class="table saas-table mb-0"><thead><tr><th>Month</th><th>Records</th><th>Net</th><th>Paid</th></tr></thead><tbody>
    <?php foreach ($report['by_month'] as $row): ?><tr><td><?= e($row['payroll_month']) ?></td><td><?= (int) $row['records'] ?></td><td><?= formatCurrency((float) $row['net']) ?></td><td><?= formatCurrency((float) $row['paid']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
</div>
<div class="glass-card saas-card p-4 mb-4">
    <h2 class="h6">By department</h2>
    <?php if (!$report['by_department']): ?><p class="text-secondary mb-0">No payroll for this filter.</p><?php else: ?>
    <table class="table saas-table mb-0"><thead><tr><th>Department</th><th>Records</th><th>Net</th></tr></thead><tbody>
    <?php foreach ($report['by_department'] as $row): ?><tr><td><?= e($row['department_name']) ?></td><td><?= (int) $row['records'] ?></td><td><?= formatCurrency((float) $row['net']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
</div>
<div class="glass-card saas-card p-4 mb-4">
    <h2 class="h6">Outstanding payroll</h2>
    <?php if (!$report['outstanding']): ?><p class="text-secondary mb-0">No approved payroll is waiting for payment.</p><?php else: ?>
    <table class="table saas-table mb-0"><thead><tr><th>Employee</th><th>Month</th><th>Net</th></tr></thead><tbody>
    <?php foreach ($report['outstanding'] as $row): ?><tr><td><?= e($row['full_name']) ?></td><td><?= e($row['payroll_month']) ?></td><td><?= formatCurrency((float) $row['net_salary']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
</div>
<div class="glass-card saas-card p-4 mb-4">
    <h2 class="h6">Payroll payment history</h2>
    <?php if (!$report['payments']): ?><p class="text-secondary mb-0">No confirmed salary payments match this filter.</p><?php else: ?>
    <div class="table-responsive"><table class="table saas-table mb-0"><thead><tr><th>Date</th><th>Employee</th><th>Month</th><th>Amount</th><th>Reference</th><th>Notes</th></tr></thead><tbody>
    <?php foreach ($report['payments'] as $row): ?><tr><td><?= formatDate($row['payment_date']) ?></td><td><?= e($row['employee_code'] . ' · ' . $row['full_name']) ?></td><td><?= e($row['payroll_month']) ?></td><td><?= formatCurrency((float) $row['amount']) ?></td><td><?= e($row['payment_reference']) ?></td><td><?= e($row['confirmation_notes'] ?: '-') ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</div>
<div class="glass-card saas-card p-4">
    <h2 class="h6">Records</h2>
    <table class="table saas-table mb-0"><thead><tr><th>Employee</th><th>Month</th><th>Status</th><th>Gross</th><th>Net</th><th></th></tr></thead><tbody>
    <?php foreach ($report['rows'] as $row): ?><tr><td><?= e($row['full_name']) ?></td><td><?= e($row['payroll_month']) ?></td><td><?= e(PayrollModel::statuses()[$row['status']]) ?></td><td><?= formatCurrency((float) $row['gross_salary']) ?></td><td><?= formatCurrency((float) $row['net_salary']) ?></td><td><a href="<?= baseUrl('finance/employees/view', ['id' => $row['employee_id']]) ?>">Profile</a></td></tr><?php endforeach; ?>
    </tbody></table>
</div>
