<?php uiPageHeader('POS transactions', $user['role_name'] === 'collector' ? 'Your field transactions. Completed sales cannot be edited.' : 'Review office and field sales.'); ?>
<form method="get" action="<?= e(rtrim(publicBaseUrl(), '/')) ?>/index.php" class="row g-2 mb-3">
    <input type="hidden" name="url" value="pos/transactions">
    <div class="col-md-2"><select class="form-select" name="preset"><option value="">Custom</option><?php foreach (['today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'This week', 'month' => 'This month'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $filters['preset'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><input class="form-control" type="date" name="from" value="<?= e($filters['from']) ?>"></div>
    <div class="col-md-2"><input class="form-control" type="date" name="to" value="<?= e($filters['to']) ?>"></div>
    <div class="col-md-2"><select class="form-select" name="location"><option value="">Office and field</option><option value="office" <?= $filters['location'] === 'office' ? 'selected' : '' ?>>Office</option><option value="field" <?= $filters['location'] === 'field' ? 'selected' : '' ?>>Field</option></select></div>
    <div class="col-md-2"><select class="form-select" name="method"><option value="">All methods</option><?php foreach (PosModel::methods() as $value => $label): ?><option value="<?= e($value) ?>" <?= $filters['method'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><select class="form-select" name="status"><option value="">All statuses</option><?php foreach (PosModel::statuses() as $value => $label): ?><option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <?php if ($staff): ?><div class="col-md-3"><select class="form-select" name="staff_id"><option value="">All staff</option><?php foreach ($staff as $member): ?><option value="<?= (int) $member['id'] ?>" <?= (int) $filters['staff_id'] === (int) $member['id'] ? 'selected' : '' ?>><?= e($member['first_name'] . ' ' . $member['last_name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
    <div class="col-md-2"><button class="btn-saas btn-saas-primary">Filter</button></div>
</form>
<?php if (!$transactions): ?>
<?php uiEmptyState('fa-receipt', 'No transactions', 'Recorded POS sales will appear here.', null, 'wallet'); ?>
<?php else: ?>
<div class="table-responsive glass-card saas-card"><table class="table saas-table mb-0"><thead><tr><th>Receipt</th><th>Customer</th><th>Staff</th><th>Location</th><th>Method</th><th>Applied</th><th>Date</th><th>Status</th></tr></thead><tbody>
<?php foreach ($transactions as $row): ?>
<tr>
    <td><a href="<?= baseUrl('pos/transaction', ['id' => $row['id']]) ?>"><?= e($row['receipt_number']) ?></a></td>
    <td><?= e($row['resident_first'] . ' ' . $row['resident_last']) ?></td>
    <td><?= e($row['staff_first'] . ' ' . $row['staff_last']) ?></td>
    <td><?= e(ucfirst($row['location'])) ?></td>
    <td><?= e(PosModel::methods()[$row['payment_method']] ?? $row['payment_method']) ?></td>
    <td><?= formatCurrency((float) $row['amount_applied']) ?></td>
    <td><?= formatDateTime($row['created_at']) ?></td>
    <td><?= e(PosModel::statuses()[$row['status']] ?? $row['status']) ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
