<?php
$isEdit = !empty($employee);
uiPageHeader($isEdit ? 'Edit employee' : 'Add employee', 'Employee records stay separate from system login accounts.');
$action = $isEdit ? baseUrl('finance/employees/edit') : baseUrl('finance/employees/create');
?>
<form method="post" action="<?= $action ?>" class="glass-card saas-card saas-form p-4">
    <?= Csrf::field() ?>
    <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $employee['id'] ?>"><?php endif; ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="full_name">Full name</label><input class="form-control" id="full_name" name="full_name" required value="<?= e($employee['full_name'] ?? '') ?>"></div>
        <div class="col-md-3"><label class="form-label" for="gender">Gender</label>
            <select class="form-select" id="gender" name="gender" required>
                <option value="">Select</option>
                <?php foreach (EmployeeModel::genders() as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= ($employee['gender'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><label class="form-label" for="phone">Phone number</label><input class="form-control" id="phone" name="phone" required value="<?= e($employee['phone'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label" for="email">Email address</label><input class="form-control" type="email" id="email" name="email" value="<?= e($employee['email'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label" for="employment_date">Employment date</label><input class="form-control" type="date" id="employment_date" name="employment_date" required value="<?= e($employee['employment_date'] ?? '') ?>"></div>
        <div class="col-12"><label class="form-label" for="address">Residential address</label><textarea class="form-control" id="address" name="address" rows="2" required><?= e($employee['address'] ?? '') ?></textarea></div>
        <div class="col-md-4"><label class="form-label" for="department_id">Department</label>
            <select class="form-select" id="department_id" name="department_id" required>
                <option value="">Select</option>
                <?php foreach ($departments as $department): ?>
                <option value="<?= (int) $department['id'] ?>" <?= (int) ($employee['department_id'] ?? 0) === (int) $department['id'] ? 'selected' : '' ?>><?= e($department['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4"><label class="form-label" for="job_position_id">Job title</label>
            <select class="form-select" id="job_position_id" name="job_position_id" required>
                <option value="">Select</option>
                <?php foreach ($positions as $position): ?>
                <option value="<?= (int) $position['id'] ?>" data-department="<?= (int) $position['department_id'] ?>" <?= (int) ($employee['job_position_id'] ?? 0) === (int) $position['id'] ? 'selected' : '' ?>><?= e($position['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4"><label class="form-label" for="employment_type">Employment type</label>
            <select class="form-select" id="employment_type" name="employment_type" required>
                <?php foreach (EmployeeModel::employmentTypes() as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= ($employee['employment_type'] ?? 'full_time') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4"><label class="form-label" for="employment_status">Employment status</label>
            <select class="form-select" id="employment_status" name="employment_status">
                <option value="active" <?= ($employee['employment_status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= ($employee['employment_status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="col-md-4"><label class="form-label" for="basic_salary">Basic salary (GH₵)</label><input class="form-control" type="number" min="0" step="0.01" id="basic_salary" name="basic_salary" required value="<?= e((string) ($employee['basic_salary'] ?? '0.00')) ?>"></div>
    </div>
    <div class="mt-4 d-flex gap-2">
        <button class="btn-saas btn-saas-primary"><?= $isEdit ? 'Save changes' : 'Register employee' ?></button>
        <a class="btn-saas btn-saas-ghost" href="<?= baseUrl('finance/employees') ?>">Cancel</a>
    </div>
</form>
<script>
document.getElementById('department_id')?.addEventListener('change', () => {
    const department = document.getElementById('department_id').value;
    document.querySelectorAll('#job_position_id option').forEach((option) => {
        if (!option.value) return;
        option.hidden = department !== '' && option.dataset.department !== department;
    });
});
</script>
