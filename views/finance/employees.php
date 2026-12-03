<?php uiPageHeader('Employee Management', 'Staff records for payroll. These records are not login accounts.', $canManage ? '<a class="btn-saas btn-saas-primary btn-saas-sm" href="' . baseUrl('finance/employees/create') . '"><i class="fa-solid fa-user-plus"></i> Add employee</a>' : null); ?>

<form method="get" action="<?= baseUrl('finance/employees') ?>" class="glass-card saas-card saas-form p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Search</label>
            <input class="form-control" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, ID, phone or email">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="department_id">Department</label>
            <select class="form-select" id="department_id" name="department_id">
                <option value="">All departments</option>
                <?php foreach ($departments as $department): ?>
                <option value="<?= (int) $department['id'] ?>" <?= (int) $filters['department_id'] === (int) $department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn-saas btn-saas-primary w-100 justify-content-center">Filter</button></div>
    </div>
</form>

<?php if ($canManage): ?>
<p class="mb-3"><a href="<?= baseUrl('finance/departments') ?>">Manage departments and job titles</a></p>
<?php endif; ?>

<?php if (!$employees): ?>
<?php uiEmptyState('fa-users', 'No employees yet', 'Register an employee when you are ready to prepare payroll.', null, 'users'); ?>
<?php else: ?>
<div class="table-responsive glass-card saas-card"><table class="table saas-table mb-0">
    <thead><tr><th>Employee ID</th><th>Name</th><th>Department</th><th>Job title</th><th>Phone</th><th>Status</th><th>Basic salary</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($employees as $employee): ?>
    <tr>
        <td><?= e($employee['employee_code']) ?></td>
        <td><?= e($employee['full_name']) ?><?php if (!empty($employee['is_demo'])): ?> <span class="badge text-bg-warning">Demo</span><?php endif; ?></td>
        <td><?= e($employee['department_name']) ?></td>
        <td><?= e($employee['job_title']) ?></td>
        <td><?= e($employee['phone']) ?></td>
        <td><?= statusBadge($employee['employment_status'] === 'active' ? 'active' : 'cancelled') ?></td>
        <td><?= formatCurrency((float) $employee['basic_salary']) ?></td>
        <td><a class="btn-saas btn-saas-ghost btn-saas-sm" href="<?= baseUrl('finance/employees/view', ['id' => $employee['id']]) ?>">View</a></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php endif; ?>
