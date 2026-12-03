<?php uiPageHeader('POS catalogue', 'Collection prices are copied from the approved pricing policies. Add another item only when it has an agreed price.'); ?>
<form method="post" action="<?= baseUrl('pos/catalog') ?>" class="glass-card saas-card saas-form p-4 mb-4">
    <?= Csrf::field() ?>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label">Name</label><input class="form-control" name="name" required maxlength="150"></div>
        <div class="col-md-4"><label class="form-label">Description</label><input class="form-control" name="description" maxlength="255"></div>
        <div class="col-md-2"><label class="form-label">Price (GH₵)</label><input class="form-control" type="number" min="0" step="0.01" name="unit_price" required></div>
        <div class="col-md-2 d-flex align-items-end"><button class="btn-saas btn-saas-primary w-100 justify-content-center">Add</button></div>
    </div>
</form>
<div class="table-responsive glass-card saas-card"><table class="table saas-table mb-0"><thead><tr><th>Item</th><th>Source</th><th>Price</th><th>Status</th></tr></thead><tbody>
<?php foreach ($items as $item): ?>
<tr>
    <td><?= e($item['name']) ?><div class="small text-secondary"><?= e($item['description'] ?: '') ?></div></td>
    <td><?= $item['pricing_policy_id'] ? 'Pricing policy ' . (int) $item['pricing_policy_id'] : 'Entered by staff' ?></td>
    <td><?= formatCurrency((float) $item['current_price']) ?></td>
    <td><?= (int) $item['is_active'] === 1 ? 'Active' : 'Inactive' ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
