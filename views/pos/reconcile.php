<?php uiPageHeader('Cash reconciliation', 'Expected closing cash = opening cash + confirmed cash received − cash reversals. Each submission is kept.'); ?>
<form method="post" action="<?= baseUrl('pos/reconcile') ?>" class="glass-card saas-card saas-form p-4 mb-4">
    <?= Csrf::field() ?>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Date</label><input class="form-control" type="date" name="reconciliation_date" required value="<?= e(date('Y-m-d')) ?>"></div>
        <div class="col-md-3"><label class="form-label">Location</label><select class="form-select" name="location"><option value="all">Office and field</option><option value="office">Office</option><option value="field">Field</option></select></div>
        <div class="col-md-3"><label class="form-label">Opening cash (GH₵)</label><input class="form-control" type="number" min="0" step="0.01" name="opening_cash" required value="0"></div>
        <div class="col-md-3"><label class="form-label">Cash counted (GH₵)</label><input class="form-control" type="number" min="0" step="0.01" name="actual_cash" required></div>
        <div class="col-12"><label class="form-label">Notes</label><input class="form-control" name="notes" maxlength="255"></div>
    </div>
    <button class="btn-saas btn-saas-primary mt-3">Save reconciliation</button>
</form>
<div class="glass-card saas-card p-4">
    <h2 class="h6">Saved reconciliations</h2>
    <?php if (!$records): ?><p class="text-secondary mb-0">None yet.</p><?php else: ?>
    <div class="table-responsive"><table class="table saas-table mb-0"><thead><tr><th>Date</th><th>Location</th><th>Opening</th><th>Received</th><th>Refunds</th><th>Expected</th><th>Counted</th><th>Difference</th><th>By</th></tr></thead><tbody>
    <?php foreach ($records as $row): ?>
    <tr>
        <td><?= formatDate($row['reconciliation_date']) ?></td>
        <td><?= e($row['location']) ?></td>
        <td><?= formatCurrency((float) $row['opening_cash']) ?></td>
        <td><?= formatCurrency((float) $row['cash_received']) ?></td>
        <td><?= formatCurrency((float) $row['cash_refunds']) ?></td>
        <td><?= formatCurrency((float) $row['expected_closing']) ?></td>
        <td><?= formatCurrency((float) $row['actual_cash']) ?></td>
        <td><?= formatCurrency((float) $row['cash_difference']) ?></td>
        <td><?= e($row['first_name'] . ' ' . $row['last_name']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</div>
