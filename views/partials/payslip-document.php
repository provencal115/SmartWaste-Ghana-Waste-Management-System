<?php
$monthLabel = $payroll['payroll_month'] ?? '';
if (preg_match('/^\d{4}-\d{2}$/', $monthLabel)) {
    $monthLabel = date('F Y', strtotime($monthLabel . '-01'));
}
$payment = $payroll['payment'] ?? null;
$statusLabel = PayrollModel::statuses()[$payroll['status']] ?? $payroll['status'];
?>
<div style="font-family: DejaVu Sans, sans-serif; color:#1f2933; max-width:800px; margin:0 auto;">
    <?php if (!empty($payroll['is_demo'])): ?>
    <p style="background:#fff7ed; color:#9a3412; padding:8px 10px; font-size:12px; font-weight:700;">DEMONSTRATION DATA. This payslip is a sample for training. It is not a real salary payment.</p>
    <?php endif; ?>
    <table style="width:100%; border-bottom:3px solid #0f766e; margin-bottom:16px;">
        <tr>
            <td style="width:72px; vertical-align:middle;">
                <?php if (!empty($logo)): ?><img src="<?= e($logo) ?>" alt="" style="width:56px; height:56px;"><?php endif; ?>
            </td>
            <td style="vertical-align:middle;">
                <div style="font-size:20px; font-weight:700;"><?= e($company['name']) ?></div>
                <div style="font-size:12px; color:#52606d;"><?= e($company['address']) ?></div>
            </td>
            <td style="text-align:right; vertical-align:middle;">
                <div style="font-size:18px; font-weight:700;">Payslip</div>
                <div style="font-size:12px;"><?= e($monthLabel) ?></div>
            </td>
        </tr>
    </table>
    <table style="width:100%; margin-bottom:16px; font-size:13px;">
        <tr>
            <td><strong>Employee</strong><br><?= e($payroll['full_name']) ?></td>
            <td><strong>Employee ID</strong><br><?= e($payroll['employee_code']) ?></td>
            <td><strong>Department</strong><br><?= e($payroll['department_name']) ?></td>
            <td><strong>Job title</strong><br><?= e($payroll['job_title']) ?></td>
        </tr>
    </table>
    <table style="width:100%; border-collapse:collapse; font-size:13px;">
        <thead>
            <tr style="background:#f0fdfa;">
                <th style="text-align:left; padding:8px; border-bottom:1px solid #d9e2ec;">Description</th>
                <th style="text-align:right; padding:8px; border-bottom:1px solid #d9e2ec;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="padding:8px; border-bottom:1px solid #e4e7eb;">Basic salary</td>
                <td style="padding:8px; border-bottom:1px solid #e4e7eb; text-align:right;"><?= formatCurrencyHtml((float) $payroll['basic_salary']) ?></td>
            </tr>
            <?php foreach ($payroll['allowances'] as $item): ?>
            <tr>
                <td style="padding:8px; border-bottom:1px solid #e4e7eb;"><?= e(ucfirst($item['item_type'])) ?>: <?= e($item['label']) ?></td>
                <td style="padding:8px; border-bottom:1px solid #e4e7eb; text-align:right;"><?= formatCurrencyHtml((float) $item['amount']) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td style="padding:8px;"><strong>Gross salary</strong></td>
                <td style="padding:8px; text-align:right;"><strong><?= formatCurrencyHtml((float) $payroll['gross_salary']) ?></strong></td>
            </tr>
            <?php foreach ($payroll['deductions'] as $item): ?>
            <tr>
                <td style="padding:8px; border-bottom:1px solid #e4e7eb;">
                    <?= e($item['label']) ?>
                    <?php if (($item['source'] ?? '') === 'manual'): ?>
                        <span style="color:#9a3412;">(Manually entered)</span>
                    <?php else: ?>
                        <span style="color:#52606d;">(<?= e(rtrim(rtrim(number_format((float) $item['rate_percent'], 2, '.', ''), '0'), '.')) ?>% of <?= e($item['calculation_base']) ?>)</span>
                    <?php endif; ?>
                </td>
                <td style="padding:8px; border-bottom:1px solid #e4e7eb; text-align:right;">- <?= formatCurrencyHtml((float) $item['amount']) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td style="padding:10px; font-size:16px;"><strong>Net salary</strong></td>
                <td style="padding:10px; text-align:right; font-size:16px;"><strong><?= formatCurrencyHtml((float) $payroll['net_salary']) ?></strong></td>
            </tr>
        </tbody>
    </table>
    <?php if ($reference): ?>
    <p style="font-size:12px; color:#52606d;">Employer contributions recorded for this period and not deducted from net pay:</p>
    <ul style="font-size:12px; color:#52606d;">
        <?php foreach ($reference as $item): ?>
        <li><?= e($item['label'] ?? 'Contribution') ?>: <?= formatCurrencyHtml((float) ($item['amount'] ?? 0)) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <p style="font-size:13px;"><strong>Payment status:</strong> <?= e($statusLabel) ?>
        <?php if ($payment): ?><br><strong>Payment date:</strong> <?= e(formatDate($payment['payment_date'])) ?><br><strong>Reference:</strong> <?= e($payment['payment_reference']) ?><?php endif; ?>
    </p>
    <p style="font-size:11px; color:#7b8794;">Gross salary = basic salary + allowances + bonuses. Net salary = gross salary - employee deductions. Historical figures stay as calculated for this month.</p>
</div>
