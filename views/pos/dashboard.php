<?php uiPageHeader('POS Dashboard', 'Confirmed sales only. Pending Mobile Money, card and bank transfers are not included in the totals.'); ?>
<form method="get" action="<?= e(rtrim(publicBaseUrl(), '/')) ?>/index.php" class="row g-2 mb-4">
    <input type="hidden" name="url" value="pos/dashboard">
    <div class="col-md-3"><select class="form-select" name="preset"><option value="today" <?= $filters['preset'] === '' || $filters['preset'] === 'today' ? 'selected' : '' ?>>Today</option><option value="yesterday" <?= $filters['preset'] === 'yesterday' ? 'selected' : '' ?>>Yesterday</option><option value="week" <?= $filters['preset'] === 'week' ? 'selected' : '' ?>>This week</option><option value="month" <?= $filters['preset'] === 'month' ? 'selected' : '' ?>>This month</option></select></div>
    <div class="col-md-2"><input class="form-control" type="date" name="from" value="<?= e($filters['from']) ?>"></div>
    <div class="col-md-2"><input class="form-control" type="date" name="to" value="<?= e($filters['to']) ?>"></div>
    <div class="col-md-2"><button class="btn-saas btn-saas-primary">Apply</button></div>
</form>
<div class="row g-4 mb-4">
    <?php
    uiKpi("Today's total sales", formatCurrency((float) $stats['sales']), 'fa-cash-register', 'primary', 'Confirmed in the selected dates', 0);
    uiKpi('Cash', formatCurrency((float) $stats['cash_total']), 'fa-money-bill', 'success', 'Confirmed cash', 1);
    uiKpi('Mobile Money', formatCurrency((float) $stats['momo_total']), 'fa-mobile-screen', 'info', 'Verified only', 2);
    uiKpi('Card', formatCurrency((float) $stats['card_total']), 'fa-credit-card', 'warning', 'Verified only', 3);
    ?>
</div>
<div class="row g-4 mb-4">
    <?php
    uiKpi('Bank transfers', formatCurrency((float) $stats['bank_total']), 'fa-building-columns', 'info', 'Verified only', 0);
    uiKpi('Transactions', (int) $stats['transactions'], 'fa-receipt', 'primary', 'All statuses in range', 1);
    uiKpi('Pending verification', (int) $stats['pending_count'], 'fa-hourglass', 'warning', 'Not in confirmed sales', 2);
    uiKpi('Outstanding customer payments', formatCurrency((float) $stats['outstanding']), 'fa-scale-balanced', 'warning', 'Resident ledger', 3);
    ?>
</div>
<div class="row g-4 mb-4">
    <div class="col-lg-8"><div class="glass-card saas-card p-4"><h2 class="h6">Confirmed sales by day</h2><canvas id="posDayChart" height="110"></canvas></div></div>
    <div class="col-lg-4"><div class="glass-card saas-card p-4"><h2 class="h6">Payment methods</h2><canvas id="posMethodChart" height="180"></canvas><p class="mt-3 mb-1">Office <?= formatCurrency((float) $stats['office_total']) ?></p><p class="mb-0">Field <?= formatCurrency((float) $stats['field_total']) ?></p></div></div>
</div>
<div class="glass-card saas-card p-4">
    <h2 class="h6">Recent transactions</h2>
    <?php if (!$stats['recent']): ?><p class="text-secondary mb-0">No POS transactions in this range.</p><?php else: ?>
    <div class="table-responsive"><table class="table saas-table mb-0"><thead><tr><th>Receipt</th><th>Customer</th><th>Location</th><th>Method</th><th>Applied</th><th>Status</th></tr></thead><tbody>
    <?php foreach (array_slice($stats['recent'], 0, 12) as $row): ?>
    <tr>
        <td><a href="<?= baseUrl('pos/transaction', ['id' => $row['id']]) ?>"><?= e($row['receipt_number']) ?></a></td>
        <td><?= e($row['resident_first'] . ' ' . $row['resident_last']) ?></td>
        <td><?= e(ucfirst($row['location'])) ?></td>
        <td><?= e(PosModel::methods()[$row['payment_method']] ?? $row['payment_method']) ?></td>
        <td><?= formatCurrency((float) $row['amount_applied']) ?></td>
        <td><?= e(PosModel::statuses()[$row['status']] ?? $row['status']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    initBarChart('posDayChart', <?= json_encode(array_map(fn ($row) => date('D j', strtotime($row['day'])), $stats['days'])) ?>, <?= json_encode(array_map(fn ($row) => round((float) $row['total'], 2), $stats['days'])) ?>);
    initPieChart('posMethodChart', ['Cash', 'Mobile Money', 'Card', 'Bank'], <?= json_encode([(float) $stats['cash_total'], (float) $stats['momo_total'], (float) $stats['card_total'], (float) $stats['bank_total']]) ?>);
});
</script>
