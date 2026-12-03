<?php uiPageHeader($employee['full_name'], $employee['employee_code'] . ' · ' . $employee['department_name'], $canManage ? '<a class="btn-saas btn-saas-primary btn-saas-sm" href="' . baseUrl('finance/employees/edit', ['id' => $employee['id']]) . '">Edit</a>' : null); ?>
<?php if (!empty($employee['is_demo'])): ?>
<div class="alert alert-warning">DEMONSTRATION DATA. This profile and its payroll history are sample records, not a real employee or real salary payments.</div>
<?php endif; ?>
<?php
$attendanceCounts = ['present' => 0, 'absent' => 0, 'late' => 0];
foreach ($attendance as $row) {
    if (isset($attendanceCounts[$row['status']])) {
        $attendanceCounts[$row['status']]++;
    }
}
?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="glass-card saas-card p-4">
            <dl class="row mb-0">
                <dt class="col-5">Gender</dt><dd class="col-7"><?= e(EmployeeModel::genders()[$employee['gender']] ?? $employee['gender']) ?></dd>
                <dt class="col-5">Phone</dt><dd class="col-7"><?= e($employee['phone']) ?></dd>
                <dt class="col-5">Email</dt><dd class="col-7"><?= e($employee['email'] ?: '-') ?></dd>
                <dt class="col-5">Address</dt><dd class="col-7"><?= e($employee['address']) ?></dd>
                <dt class="col-5">Job title</dt><dd class="col-7"><?= e($employee['job_title']) ?></dd>
                <dt class="col-5">Employment date</dt><dd class="col-7"><?= formatDate($employee['employment_date']) ?></dd>
                <dt class="col-5">Employment type</dt><dd class="col-7"><?= e(EmployeeModel::employmentTypes()[$employee['employment_type']] ?? $employee['employment_type']) ?></dd>
                <dt class="col-5">Status</dt><dd class="col-7"><?= e(ucfirst($employee['employment_status'])) ?></dd>
                <dt class="col-5">Basic salary</dt><dd class="col-7"><?= formatCurrency((float) $employee['basic_salary']) ?></dd>
            </dl>
            <?php if ($canManage): ?>
            <form method="post" action="<?= baseUrl('finance/employees/status') ?>" class="mt-3">
                <?= Csrf::field() ?>
                <input type="hidden" name="id" value="<?= (int) $employee['id'] ?>">
                <input type="hidden" name="employment_status" value="<?= $employee['employment_status'] === 'active' ? 'inactive' : 'active' ?>">
                <button class="btn-saas btn-saas-ghost btn-saas-sm"><?= $employee['employment_status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="glass-card saas-card p-4 mb-4">
            <h2 class="h6">Attendance history</h2>
            <p class="small text-secondary">Present <?= (int) $attendanceCounts['present'] ?> · Absent <?= (int) $attendanceCounts['absent'] ?> · Late <?= (int) $attendanceCounts['late'] ?></p>
            <?php if (!$attendance): ?><p class="text-secondary mb-0">No attendance recorded.</p><?php else: ?>
            <ul class="list-unstyled mb-2"><?php foreach (array_slice($attendance, 0, 12) as $row): ?>
                <li class="d-flex justify-content-between py-1"><span><?= formatDate($row['attendance_date']) ?></span><span><?= e(ucfirst($row['status'])) ?></span></li>
            <?php endforeach; ?></ul>
            <a href="<?= baseUrl('finance/attendance', ['employee_id' => $employee['id'], 'year' => substr((string) $attendance[0]['attendance_date'], 0, 4)]) ?>">Open the full attendance report</a>
            <?php endif; ?>
        </div>
        <div class="glass-card saas-card p-4">
            <h2 class="h6">Payroll history</h2>
            <?php if (!$payroll): ?><p class="text-secondary mb-0">No payroll records.</p><?php else: ?>
            <ul class="list-unstyled mb-0"><?php foreach ($payroll as $row): ?>
                <li class="d-flex justify-content-between align-items-center gap-2 py-1"><a href="<?= baseUrl('finance/payroll/view', ['id' => $row['id']]) ?>"><?= e($row['payroll_month']) ?></a><span class="text-end"><?= e(PayrollModel::statuses()[$row['status']] ?? $row['status']) ?> · <?= formatCurrency((float) $row['net_salary']) ?><?php if ($row['status'] !== 'rejected'): ?> · <a href="<?= baseUrl('finance/payslip', ['id' => $row['id']]) ?>">Payslip</a><?php if (in_array($row['status'], ['paid', 'approved'], true)): ?> · <a href="<?= baseUrl('finance/payslip/pdf', ['id' => $row['id']]) ?>">PDF</a><?php endif; ?><?php endif; ?></span></li>
            <?php endforeach; ?></ul>
            <?php endif; ?>
        </div>
    </div>
</div>
