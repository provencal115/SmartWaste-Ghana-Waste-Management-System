<?php uiPageHeader('Departments and job titles', 'Organise employees before payroll is prepared.'); ?>
<div class="row g-4">
    <div class="col-lg-6">
        <form method="post" action="<?= baseUrl('finance/departments') ?>" class="glass-card saas-card saas-form p-4 mb-4">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="department">
            <h2 class="h6">Add department</h2>
            <div class="d-flex gap-2"><input class="form-control" name="name" required placeholder="Department name"><button class="btn-saas btn-saas-primary">Add</button></div>
        </form>
        <div class="glass-card saas-card p-4">
            <?php foreach ($departments as $department): ?>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span><?= e($department['name']) ?></span>
                <form method="post" action="<?= baseUrl('finance/departments') ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="toggle_department">
                    <input type="hidden" name="id" value="<?= (int) $department['id'] ?>">
                    <input type="hidden" name="is_active" value="<?= $department['is_active'] ? '0' : '1' ?>">
                    <button class="btn-saas btn-saas-ghost btn-saas-sm"><?= $department['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-lg-6">
        <form method="post" action="<?= baseUrl('finance/departments') ?>" class="glass-card saas-card saas-form p-4 mb-4">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="position">
            <h2 class="h6">Add job title</h2>
            <div class="row g-2">
                <div class="col-md-5"><select class="form-select" name="department_id" required><option value="">Department</option><?php foreach ($departments as $department): if (!$department['is_active']) continue; ?><option value="<?= (int) $department['id'] ?>"><?= e($department['name']) ?></option><?php endforeach; ?></select></div>
                <div class="col-md-5"><input class="form-control" name="title" required placeholder="Job title"></div>
                <div class="col-md-2"><button class="btn-saas btn-saas-primary w-100 justify-content-center">Add</button></div>
            </div>
        </form>
        <div class="glass-card saas-card p-4">
            <?php foreach ($positions as $position): ?>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <span><?= e($position['department_name']) ?> · <?= e($position['title']) ?></span>
                <form method="post" action="<?= baseUrl('finance/departments') ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="action" value="toggle_position">
                    <input type="hidden" name="id" value="<?= (int) $position['id'] ?>">
                    <input type="hidden" name="is_active" value="<?= $position['is_active'] ? '0' : '1' ?>">
                    <button class="btn-saas btn-saas-ghost btn-saas-sm"><?= $position['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
