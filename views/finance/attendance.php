<?php uiPageHeader('Attendance Management', 'Attendance is recorded for review. It does not change salary by itself.'); ?>
<?php if ($canRecord): ?>
<form method="post" action="<?= baseUrl('finance/attendance') ?>" class="glass-card saas-card saas-form p-4 mb-4">
    <?= Csrf::field() ?>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Employee</label><select class="form-select" name="employee_id" required><option value="">Select</option><?php foreach ($employees as $employee): ?><option value="<?= (int) $employee['id'] ?>"><?= e($employee['employee_code'] . ' · ' . $employee['full_name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label">Date</label><input class="form-control" type="date" name="attendance_date" required value="<?= e(date('Y-m-d')) ?>"></div>
        <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status" required><option value="present">Present</option><option value="absent">Absent</option><option value="late">Late</option></select></div>
        <div class="col-md-2"><label class="form-label">Clock in</label><input class="form-control" type="time" name="clock_in"></div>
        <div class="col-md-2"><label class="form-label">Clock out</label><input class="form-control" type="time" name="clock_out"></div>
        <div class="col-md-10"><label class="form-label">Notes</label><input class="form-control" name="notes" maxlength="255"></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn-saas btn-saas-primary w-100 justify-content-center">Save</button></div>
    </div>
</form>
<?php endif; ?>

<form method="get" action="<?= baseUrl('finance/attendance') ?>" class="row g-2 mb-3">
    <div class="col-md-3"><select class="form-select" name="employee_id"><option value="">All employees</option><?php foreach ($employees as $employee): ?><option value="<?= (int) $employee['id'] ?>" <?= (int) $filters['employee_id'] === (int) $employee['id'] ? 'selected' : '' ?>><?= e($employee['employee_code'] . ' · ' . $employee['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><input class="form-control" type="month" name="month" value="<?= e($filters['month']) ?>"></div>
    <div class="col-md-2"><input class="form-control" type="number" name="year" min="2000" max="2100" placeholder="Year" value="<?= e($filters['year'] ?? '') ?>"></div>
    <div class="col-md-2"><select class="form-select" name="status"><option value="">All statuses</option><?php foreach (['present','absent','late'] as $status): ?><option value="<?= $status ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><button class="btn-saas btn-saas-ghost">View</button></div>
</form>

<div class="glass-card saas-card p-4 mb-4">
    <h2 class="h6">Attendance report · <?= e($filters['month'] !== '' ? $filters['month'] : ($filters['year'] ?? '')) ?></h2>
    <div class="table-responsive"><table class="table saas-table mb-0"><thead><tr><th>Employee</th><th>Department</th><th>Present</th><th>Absent</th><th>Late</th></tr></thead><tbody>
    <?php foreach ($summary as $row): ?><tr><td><?= e($row['employee_code'] . ' · ' . $row['full_name']) ?></td><td><?= e($row['department_name']) ?></td><td><?= (int) $row['present_days'] ?></td><td><?= (int) $row['absent_days'] ?></td><td><?= (int) $row['late_days'] ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div>

<div class="glass-card saas-card p-4">
    <h2 class="h6">Attendance history</h2>
    <?php if (!$rows): ?><p class="text-secondary mb-0">No attendance in this filter.</p><?php else: ?>
    <div class="table-responsive"><table class="table saas-table mb-0"><thead><tr><th>Date</th><th>Employee</th><th>Status</th><th>Clock in</th><th>Clock out</th><th>Notes</th></tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr><td><?= formatDate($row['attendance_date']) ?></td><td><?= e($row['full_name']) ?></td><td><?= e(ucfirst($row['status'])) ?></td><td><?= e($row['clock_in'] ? substr($row['clock_in'], 0, 5) : '-') ?></td><td><?= e($row['clock_out'] ? substr($row['clock_out'], 0, 5) : '-') ?></td><td><?= e($row['notes'] ?: '-') ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</div>
