<?php
$export = array_filter([
    'preset' => $filters['preset'] ?? '',
    'from' => $filters['from'] ?? '',
    'to' => $filters['to'] ?? '',
    'location' => $filters['location'] ?? '',
    'method' => $filters['method'] ?? '',
    'status' => $filters['status'] ?? '',
    'staff_id' => $filters['staff_id'] ?? '',
], fn ($value) => $value !== '' && $value !== 0);
uiPageHeader('POS reports', 'Confirmed sales exclude pending and reversed transactions.', '<a class="btn-saas btn-saas-ghost btn-saas-sm" href="' . baseUrl('pos/reports/csv', $export) . '">CSV</a> <a class="btn-saas btn-saas-primary btn-saas-sm" href="' . baseUrl('pos/reports/pdf', $export) . '">PDF</a>');
?>
<form method="get" action="<?= e(rtrim(publicBaseUrl(), '/')) ?>/index.php" class="row g-2 mb-4">
    <input type="hidden" name="url" value="pos/reports">
    <div class="col-md-2"><select class="form-select" name="preset"><option value="">Custom</option><?php foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month'] as $value => $label): ?><option value="<?= e($value) ?>" <?= ($filters['preset'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><input class="form-control" type="date" name="from" value="<?= e($filters['from']) ?>"></div>
    <div class="col-md-2"><input class="form-control" type="date" name="to" value="<?= e($filters['to']) ?>"></div>
    <div class="col-md-2"><select class="form-select" name="location"><option value="">All locations</option><option value="office" <?= $filters['location'] === 'office' ? 'selected' : '' ?>>Office</option><option value="field" <?= $filters['location'] === 'field' ? 'selected' : '' ?>>Field</option></select></div>
    <div class="col-md-2"><button class="btn-saas btn-saas-primary">Show</button></div>
</form>
<div class="row g-4 mb-4">
    <?php
    uiKpi('Net confirmed sales', formatCurrency((float) $report['net']), 'fa-wallet', 'success', 'After reversals', 0);
    uiKpi('Reversals', formatCurrency((float) $report['refund_total']), 'fa-rotate-left', 'warning', 'Excluded from net', 1);
    uiKpi('Pending in this filter', (int) $report['pending'], 'fa-hourglass', 'warning', 'Not confirmed', 2);
    uiKpi('Outstanding balances', formatCurrency((float) $report['outstanding']), 'fa-scale-balanced', 'info', 'All residents', 3);
    ?>
</div>
<div class="row g-4 mb-4">
    <div class="col-lg-6"><div class="glass-card saas-card p-4"><h2 class="h6">By payment method</h2><canvas id="posReportMethod" height="140"></canvas></div></div>
    <div class="col-lg-6"><div class="glass-card saas-card p-4"><h2 class="h6">Office and field</h2><canvas id="posReportLocation" height="140"></canvas></div></div>
</div>
<div class="glass-card saas-card p-4 mb-4">
    <h2 class="h6">By staff</h2>
    <?php if (!$report['by_staff']): ?><p class="text-secondary mb-0">No confirmed sales in this filter.</p><?php else: ?>
    <table class="table saas-table mb-0"><thead><tr><th>Staff</th><th>Confirmed</th></tr></thead><tbody>
    <?php foreach ($report['by_staff'] as $name => $amount): ?><tr><td><?= e($name) ?></td><td><?= formatCurrency((float) $amount) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
</div>
<div class="glass-card saas-card p-4 mb-4">
    <h2 class="h6">By service</h2>
    <table class="table saas-table mb-0"><thead><tr><th>Service</th><th>Quantity</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($report['items'] as $item): ?><tr><td><?= e($item['description']) ?></td><td><?= e((string) $item['quantity']) ?></td><td><?= formatCurrency((float) $item['total']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
</div>
<div class="glass-card saas-card p-4">
    <h2 class="h6">Reversals</h2>
    <?php if (!$report['refunds']): ?><p class="text-secondary mb-0">No reversals in this filter.</p><?php else: ?>
    <table class="table saas-table mb-0"><thead><tr><th>Receipt</th><th>Amount</th><th>Reason</th></tr></thead><tbody>
    <?php foreach ($report['refunds'] as $refund): ?><tr><td><?= e($refund['receipt_number']) ?></td><td><?= formatCurrency((float) $refund['amount']) ?></td><td><?= e($refund['reason']) ?></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    initPieChart('posReportMethod', <?= json_encode(array_map(fn ($key) => PosModel::methods()[$key] ?? $key, array_keys($report['by_method']))) ?>, <?= json_encode(array_values(array_map('floatval', $report['by_method']))) ?>);
    initPieChart('posReportLocation', ['Office', 'Field'], <?= json_encode([(float) $report['by_location']['office'], (float) $report['by_location']['field']]) ?>);
});
</script>
