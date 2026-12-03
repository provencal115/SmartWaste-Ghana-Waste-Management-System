<?php
$status = PayrollModel::statuses()[$payroll['status']] ?? $payroll['status'];
$preparedBy = trim(($payroll['preparer_first'] ?? '') . ' ' . ($payroll['preparer_last'] ?? ''));
uiPageHeader('Payroll ' . $payroll['payroll_month'], $payroll['employee_code'] . ' · ' . $payroll['full_name']);
?>
<?php if (!empty($payroll['is_demo'])): ?>
<div class="alert alert-warning">DEMONSTRATION DATA. Payment references that begin with DEMO-PAY are sample records, not real salary payments.</div>
<?php endif; ?>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="glass-card saas-card p-4">
            <?= PayslipService::renderHtml($payroll) ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="glass-card saas-card p-4 mb-4">
            <p><strong>Status:</strong> <?= e($status) ?></p>
            <p><strong>Prepared by:</strong> <?= e($preparedBy !== '' ? $preparedBy : 'Not submitted') ?></p>
            <?php if ($payroll['submitted_at']): ?><p><strong>Submitted:</strong> <?= formatDateTime($payroll['submitted_at']) ?></p><?php endif; ?>
            <?php if ($payroll['rejection_reason']): ?><p class="text-danger"><strong>Rejection reason:</strong> <?= e($payroll['rejection_reason']) ?></p><?php endif; ?>
            <?php if ($canPrepare && in_array($payroll['status'], ['draft', 'rejected'], true)): ?>
            <a class="btn-saas btn-saas-ghost btn-saas-sm" href="<?= baseUrl('finance/payroll/edit', ['id' => $payroll['id']]) ?>">Edit amounts</a>
            <form method="post" action="<?= baseUrl('finance/payroll/submit') ?>" class="d-inline"><?= Csrf::field() ?><input type="hidden" name="id" value="<?= (int) $payroll['id'] ?>"><button class="btn-saas btn-saas-primary btn-saas-sm">Submit for approval</button></form>
            <?php endif; ?>
        </div>
        <?php if ($canApprove && $payroll['status'] === 'pending_approval'): ?>
        <form method="post" action="<?= baseUrl('finance/payroll/approve') ?>" class="glass-card saas-card saas-form p-4 mb-4">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int) $payroll['id'] ?>">
            <h2 class="h6">Review</h2>
            <?php if ((int) $payroll['prepared_by'] === (int) ($user['id'] ?? 0) && empty($selfApproval)): ?>
            <p class="text-secondary">You prepared this payroll, so you cannot approve it.</p>
            <?php endif; ?>
            <label class="form-label">Rejection reason</label>
            <textarea class="form-control mb-3" name="reason" rows="2" placeholder="Required only when rejecting"></textarea>
            <button class="btn-saas btn-saas-primary btn-saas-sm" name="decision" value="approved">Approve</button>
            <button class="btn-saas btn-saas-ghost btn-saas-sm" name="decision" value="rejected">Reject</button>
        </form>
        <?php endif; ?>
        <?php if ($canPay && $payroll['status'] === 'approved'): ?>
        <form method="post" action="<?= baseUrl('finance/payroll/pay') ?>" class="glass-card saas-card saas-form p-4 mb-4">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int) $payroll['id'] ?>">
            <h2 class="h6">Record confirmed payment</h2>
            <p class="text-secondary">This stays unpaid until the amount, date and reference are saved.</p>
            <label class="form-label">Amount (GH₵)</label><input class="form-control mb-2" type="number" step="0.01" name="amount" required value="<?= e((string) $payroll['net_salary']) ?>">
            <label class="form-label">Payment date</label><input class="form-control mb-2" type="date" name="payment_date" required value="<?= e(date('Y-m-d')) ?>">
            <label class="form-label">Payment reference</label><input class="form-control mb-2" name="payment_reference" required maxlength="80">
            <label class="form-label">Confirmation notes</label><textarea class="form-control mb-3" name="confirmation_notes" rows="2"></textarea>
            <button class="btn-saas btn-saas-primary">Mark as paid</button>
        </form>
        <?php endif; ?>
        <div class="glass-card saas-card p-4">
            <h2 class="h6">Approval history</h2>
            <?php if (!$payroll['approvals']): ?><p class="text-secondary mb-0">No review actions yet.</p><?php endif; ?>
            <?php foreach ($payroll['approvals'] as $event): ?>
            <p class="mb-2"><strong><?= e(ucfirst($event['action'])) ?></strong> · <?= e(trim(($event['first_name'] ?? '') . ' ' . ($event['last_name'] ?? '')) ?: 'User') ?><br><span class="small text-secondary"><?= formatDateTime($event['created_at']) ?><?= $event['reason'] ? ' · ' . e($event['reason']) : '' ?></span></p>
            <?php endforeach; ?>
            <a class="btn-saas btn-saas-ghost btn-saas-sm" href="<?= baseUrl('finance/payslip', ['id' => $payroll['id']]) ?>">View payslip</a>
        </div>
    </div>
</div>
