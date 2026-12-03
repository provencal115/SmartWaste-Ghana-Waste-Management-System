<?php uiPageHeader('Finance Dashboard', 'Revenue and payment analytics'); ?>

<?php uiQuickActions([
    ['icon' => 'fa-money-bill-wave', 'label' => 'Payments', 'route' => 'finance/payments'],
    ['icon' => 'fa-hand-holding-dollar', 'label' => 'Cash Verification', 'route' => 'finance/cash-payments'],
    ['icon' => 'fa-tags', 'label' => 'Pricing', 'route' => 'finance/pricing'],
    ['icon' => 'fa-file-export', 'label' => 'Reports', 'route' => 'finance/reports'],
    ['icon' => 'fa-id-badge', 'label' => 'Employee Management', 'route' => 'finance/employees'],
    ['icon' => 'fa-calendar-check', 'label' => 'Attendance Management', 'route' => 'finance/attendance'],
    ['icon' => 'fa-file-invoice-dollar', 'label' => 'Payroll Processing', 'route' => 'finance/payroll'],
    ['icon' => 'fa-receipt', 'label' => 'Payslips', 'route' => 'finance/payslips'],
    ['icon' => 'fa-chart-pie', 'label' => 'Payroll Reports', 'route' => 'finance/salary-reports'],
]); ?>

<?php $hr = $payrollStats ?? []; ?>
<div class="row g-4 mb-4">
    <?php
    uiKpi('Total Employees', (int) ($hr['total_employees'] ?? 0), 'fa-users', 'primary', 'All staff records', 0);
    uiKpi('Active Employees', (int) ($hr['active_employees'] ?? 0), 'fa-user-check', 'success', 'Available for payroll', 1);
    uiKpi('Pending Payroll', (int) ($hr['pending_payroll'] ?? 0), 'fa-hourglass-half', 'warning', 'Awaiting approval', 2);
    uiKpi('Total Monthly Payroll', formatCurrency((float) ($hr['monthly_net'] ?? 0)), 'fa-coins', 'info', ($hr['month'] ?? date('Y-m')) . ' net', 3);
    ?>
</div>
<div class="row g-4 mb-4">
    <?php
    uiKpi('Paid Salaries', formatCurrency((float) ($hr['paid_net'] ?? 0)), 'fa-circle-check', 'success', 'Confirmed this month', 0);
    uiKpi('Outstanding Salary Payments', formatCurrency((float) ($hr['outstanding_net'] ?? 0)), 'fa-clock', 'warning', 'Approved, not paid', 1);
    uiKpi('Paid salary records', (int) ($hr['paid_records'] ?? 0), 'fa-receipt', 'success', 'Payment confirmed', 2);
    uiKpi('Unpaid salary records', (int) ($hr['unpaid_records'] ?? 0), 'fa-hourglass', 'warning', formatCurrency((float) ($hr['unpaid_net'] ?? 0)) . ' still open', 3);
    ?>
</div>

<?php $payrollMonths = $hr['months'] ?? []; $attendanceHeadline = $hr['attendance'] ?? []; ?>
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="glass-card saas-card h-100">
            <div class="saas-card-header"><div class="saas-card-title"><i class="fa-solid fa-chart-column me-2"></i>Monthly payroll</div></div>
            <div class="saas-card-body">
                <canvas id="payrollMonthChart" height="120"></canvas>
                <div class="table-responsive mt-3">
                    <table class="table saas-table mb-0">
                        <thead><tr><th>Month</th><th>Net payroll</th><th>Paid</th><th>Still open</th></tr></thead>
                        <tbody>
                        <?php foreach ($payrollMonths as $monthRow): ?>
                        <tr>
                            <td><?= e(date('F Y', strtotime($monthRow['payroll_month'] . '-01'))) ?></td>
                            <td><?= formatCurrency((float) $monthRow['net_salary']) ?></td>
                            <td><?= (int) $monthRow['paid_records'] ?> · <?= formatCurrency((float) $monthRow['paid_net']) ?></td>
                            <td><?= (int) $monthRow['draft_records'] + (int) $monthRow['pending_records'] + (int) $monthRow['approved_records'] ?> · <?= formatCurrency((float) $monthRow['unpaid_net']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$payrollMonths): ?><tr><td colspan="4" class="text-secondary">No payroll has been saved yet.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="glass-card saas-card h-100 p-4">
            <h2 class="h6">Attendance summary</h2>
            <?php if (empty($attendanceHeadline['month'])): ?>
            <p class="text-secondary mb-0">No attendance has been recorded.</p>
            <?php else: ?>
            <p class="text-secondary"><?= e(date('F Y', strtotime($attendanceHeadline['month'] . '-01'))) ?>, from saved attendance rows.</p>
            <p class="mb-1"><strong><?= (int) $attendanceHeadline['present'] ?></strong> present</p>
            <p class="mb-1"><strong><?= (int) $attendanceHeadline['late'] ?></strong> late</p>
            <p class="mb-3"><strong><?= (int) $attendanceHeadline['absent'] ?></strong> absent</p>
            <a class="btn-saas btn-saas-ghost btn-saas-sm" href="<?= baseUrl('finance/attendance', ['month' => $attendanceHeadline['month']]) ?>">Open attendance</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <?php
    uiKpi('Total Revenue', formatCurrency($stats['total_revenue'] ?? 0), 'fa-sack-dollar', 'purple', 'All completed payments', 0);
    uiKpi('Daily Revenue', formatCurrency($stats['daily']), 'fa-calendar-day', 'success', 'Today', 1);
    uiKpi('Weekly Revenue', formatCurrency($stats['weekly']), 'fa-calendar-week', 'primary', 'Last 7 days', 2);
    uiKpi('Monthly Revenue', formatCurrency($stats['monthly']), 'fa-calendar', 'info', 'Last 30 days', 3);
    ?>
</div>

<div class="row g-4 mb-4">
    <?php
    $paymentTotal = array_sum(array_map(fn ($r) => (int) ($r['count'] ?? 0), $paymentSummary ?? []));
    uiKpi('Payment Records', $paymentTotal, 'fa-receipt', 'secondary', 'All statuses', 0);
    uiKpi('Outstanding Balances', formatCurrency($stats['outstanding'] ?? 0), 'fa-scale-balanced', 'warning', 'Residents ledger', 1);
    ?>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="glass-card saas-card animate-in h-100">
            <div class="saas-card-header"><div class="saas-card-title"><i class="fa-solid fa-chart-area me-2"></i>Monthly Revenue (4 months)</div></div>
            <div class="saas-card-body"><canvas id="financePresChart" height="120"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="glass-card saas-card animate-in h-100">
            <div class="saas-card-header"><div class="saas-card-title"><i class="fa-solid fa-layer-group me-2"></i>Payment Status Summary</div></div>
            <div class="saas-card-body">
                <?php if (empty($paymentSummary)): uiEmptyState('fa-wallet', 'No payments', 'Payment data will appear here.', null, 'wallet'); ?>
                <?php else: foreach ($paymentSummary as $ps): ?>
                <div class="list-item">
                    <div><strong class="text-capitalize small"><?= e($ps['status']) ?></strong><span class="text-secondary small ms-2"><?= (int) $ps['count'] ?> records</span></div>
                    <span class="fw-bold small"><?= formatCurrency((float) $ps['total']) ?></span>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($recentPayments)): ?>
<div class="row g-4 mb-4">
    <div class="col-12">
        <?php uiGlassCardOpen('Recent Payment Transactions', '<a href="' . baseUrl('finance/payments') . '" class="btn-saas btn-saas-ghost btn-saas-sm">View all</a>', 'fa-clock-rotate-left'); ?>
        <?php foreach ($recentPayments as $pay): ?>
        <div class="list-item">
            <div>
                <strong class="small"><?= e($pay['resident_name'] ?? 'Resident') ?></strong><br>
                <small class="text-secondary font-monospace"><?= e($pay['receipt_number'] ?? '') ?></small>
            </div>
            <div class="text-end"><?= statusBadge($pay['status']) ?><br><strong class="small"><?= formatCurrency((float) $pay['amount']) ?></strong></div>
        </div>
        <?php endforeach; ?>
        <?php uiGlassCardClose(); ?>
    </div>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="glass-card saas-card animate-in revenue-chart-wrap">
            <div class="saas-card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="saas-card-title"><i class="fa-solid fa-chart-line me-2"></i>Revenue Trends</div>
                <div class="btn-group btn-group-sm revenue-period-toggle" role="group" aria-label="Revenue period">
                    <button type="button" class="btn btn-saas-outline active" data-revenue-period="7">7 Days</button>
                    <button type="button" class="btn btn-saas-outline" data-revenue-period="30">30 Days</button>
                    <button type="button" class="btn btn-saas-outline" data-revenue-period="180">6 Months</button>
                    <button type="button" class="btn btn-saas-outline" data-revenue-period="365">1 Year</button>
                </div>
            </div>
            <div class="saas-card-body"><canvas id="revenueTrendChart" height="100"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="glass-card saas-card animate-in h-100">
            <div class="saas-card-header"><div class="saas-card-title"><i class="fa-solid fa-chart-bar me-2"></i>Revenue by Method</div></div>
            <div class="saas-card-body"><canvas id="methodChart"></canvas></div>
        </div>
    </div>
</div>

<?php
$chart7 = $stats['trend_7d'] ?? [];
$chart30 = $stats['trend_30d'] ?? [];
$chart6mo = $stats['trend_6mo'] ?? [];
$chart1y = $stats['monthly_trend'] ?? PaymentModel::revenueTrendMonthly(12);
?>
<?php $fp = $presentation ?? presentationDashboardBundle(4); ?>
<script>document.addEventListener('DOMContentLoaded',()=>{
    initBarChart('financePresChart', <?= json_encode($fp['revenue']['labels'] ?? []) ?>, <?= json_encode($fp['revenue']['data'] ?? []) ?>);
    initRevenueTrendChart('revenueTrendChart', {
        '7': {
            labels: <?= json_encode(array_map(fn ($r) => date('M j', strtotime($r['date'])), $chart7)) ?>,
            data: <?= json_encode(array_map(fn ($r) => (float) $r['revenue'], $chart7)) ?>
        },
        '30': {
            labels: <?= json_encode(array_map(fn ($r) => date('M j', strtotime($r['date'])), $chart30)) ?>,
            data: <?= json_encode(array_map(fn ($r) => (float) $r['revenue'], $chart30)) ?>
        },
        '180': {
            labels: <?= json_encode(array_column($chart6mo, 'label')) ?>,
            data: <?= json_encode(array_map(fn ($r) => (float) $r['revenue'], $chart6mo)) ?>
        },
        '365': {
            labels: <?= json_encode(array_column($chart1y, 'label')) ?>,
            data: <?= json_encode(array_map(fn ($r) => (float) $r['revenue'], $chart1y)) ?>
        }
    }, '30');
    initBarChart('methodChart', <?= json_encode(array_map(fn ($m) => ucwords(str_replace('_', ' ', $m['payment_method'])), $stats['by_method'] ?? [])) ?>, <?= json_encode(array_map(fn ($m) => (float) $m['total'], $stats['by_method'] ?? [])) ?>);
    initBarChart('payrollMonthChart', <?= json_encode(array_map(fn ($row) => date('M Y', strtotime($row['payroll_month'] . '-01')), $payrollMonths)) ?>, <?= json_encode(array_map(fn ($row) => round((float) $row['net_salary'], 2), $payrollMonths)) ?>);
});</script>
