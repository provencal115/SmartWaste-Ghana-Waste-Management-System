<?php uiPageHeader('Payslip', $payroll['employee_code'] . ' · ' . $payroll['payroll_month'], '<a class="btn-saas btn-saas-primary btn-saas-sm" href="' . baseUrl('finance/payslip/pdf', ['id' => $payroll['id']]) . '">Download PDF</a>'); ?>
<div class="glass-card saas-card p-4"><?= $html ?></div>
