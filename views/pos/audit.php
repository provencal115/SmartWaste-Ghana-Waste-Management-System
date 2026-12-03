<?php uiPageHeader('POS audit', 'Sale, verification, rejection, reversal and reconciliation events.'); ?>
<?php if (!$logs): ?>
<?php uiEmptyState('fa-clipboard-list', 'No POS events', 'Audit entries appear when a sale is recorded.', null, 'clipboard'); ?>
<?php else: ?>
<div class="table-responsive glass-card saas-card"><table class="table saas-table mb-0"><thead><tr><th>When</th><th>Action</th><th>Receipt</th><th>User</th><th>Details</th></tr></thead><tbody>
<?php foreach ($logs as $log): ?>
<tr>
    <td><?= formatDateTime($log['created_at']) ?></td>
    <td><?= e($log['action']) ?></td>
    <td><?= e($log['receipt_number'] ?: '-') ?></td>
    <td><?= e(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?: '-') ?></td>
    <td class="small"><?= e($log['details'] ?: '') ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
