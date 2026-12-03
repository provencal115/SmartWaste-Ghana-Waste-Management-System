<?php uiPageHeader('Payroll access', 'Grant or remove payroll permissions. This does not change administrator login security.'); ?>
<form method="post" action="<?= baseUrl('admin/access-payroll') ?>" class="glass-card saas-card saas-form p-4 mb-4">
    <?= Csrf::field() ?>
    <input type="hidden" name="action" value="self_approval">
    <h2 class="h6">Approval policy</h2>
    <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="allow_self_approval" value="1" id="allow_self_approval" <?= $selfApproval ? 'checked' : '' ?>>
        <label class="form-check-label" for="allow_self_approval">Allow the same user to prepare and approve one payroll record</label>
    </div>
    <button class="btn-saas btn-saas-primary btn-saas-sm">Save policy</button>
</form>
<form method="post" action="<?= baseUrl('admin/access-payroll') ?>" class="glass-card saas-card p-4">
    <?= Csrf::field() ?>
    <div class="table-responsive"><table class="table saas-table mb-0">
        <thead><tr><th>Permission</th><th>Finance Manager</th><th>Administrator</th></tr></thead>
        <tbody>
        <?php foreach ($permissions as $permission): ?>
        <tr>
            <td><strong><?= e($permission['name']) ?></strong><br><span class="small text-secondary"><?= e($permission['description']) ?></span></td>
            <td><input type="checkbox" name="grant[finance_manager][<?= (int) $permission['id'] ?>]" value="1" <?= $permission['finance_manager'] ? 'checked' : '' ?>></td>
            <td><input type="checkbox" name="grant[administrator][<?= (int) $permission['id'] ?>]" value="1" <?= $permission['administrator'] ? 'checked' : '' ?>></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <button class="btn-saas btn-saas-primary mt-3">Save permissions</button>
</form>
