<?php uiPageHeader($transaction['receipt_number'], PosModel::statuses()[$transaction['status']] ?? $transaction['status']); ?>
<div class="row g-4">
    <div class="col-lg-7"><div class="glass-card saas-card p-4"><?= PosReceiptService::renderHtml($transaction) ?></div></div>
    <div class="col-lg-5">
        <div class="glass-card saas-card p-4 mb-3">
            <a class="btn-saas btn-saas-primary btn-saas-sm" href="<?= baseUrl('pos/receipt', ['id' => $transaction['id']]) ?>">View receipt</a>
            <a class="btn-saas btn-saas-ghost btn-saas-sm" href="<?= baseUrl('pos/receipt/pdf', ['id' => $transaction['id']]) ?>">Download PDF</a>
            <button class="btn-saas btn-saas-ghost btn-saas-sm" type="button" onclick="window.print()">Print</button>
        </div>
        <?php if ($canVerify && $transaction['status'] === 'pending'): ?>
        <form method="post" action="<?= baseUrl('pos/verify') ?>" class="glass-card saas-card saas-form p-4 mb-3">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int) $transaction['id'] ?>">
            <h2 class="h6">Verify</h2>
            <p class="text-secondary">Approving a pending payment confirms it and updates the resident balance. Rejecting it leaves the balance unchanged.</p>
            <textarea class="form-control mb-3" name="reason" rows="2" placeholder="Reason, required when rejecting"></textarea>
            <button class="btn-saas btn-saas-primary btn-saas-sm" name="decision" value="approved">Verify as paid</button>
            <button class="btn-saas btn-saas-ghost btn-saas-sm" name="decision" value="rejected">Reject</button>
        </form>
        <?php endif; ?>
        <?php if ($canVerify && $transaction['status'] === 'completed' && empty($transaction['refund'])): ?>
        <form method="post" action="<?= baseUrl('pos/refund') ?>" class="glass-card saas-card saas-form p-4">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int) $transaction['id'] ?>">
            <h2 class="h6">Reversal</h2>
            <p class="text-secondary">This adds a reversal record. The original sale is not deleted.</p>
            <textarea class="form-control mb-3" name="reason" rows="2" required placeholder="Reason for the reversal"></textarea>
            <button class="btn-saas btn-saas-ghost">Record reversal</button>
        </form>
        <?php endif; ?>
        <?php if (!empty($transaction['refund'])): ?>
        <div class="glass-card saas-card p-4"><strong>Reversal</strong><p class="mb-0"><?= formatCurrency((float) $transaction['refund']['amount']) ?> · <?= e($transaction['refund']['reason']) ?></p></div>
        <?php endif; ?>
    </div>
</div>
