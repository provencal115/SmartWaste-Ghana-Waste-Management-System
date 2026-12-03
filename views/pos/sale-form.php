<?php $action = $location === 'field' ? 'pos/field' : 'pos/office'; ?>
<form method="get" action="<?= e(rtrim(publicBaseUrl(), '/')) ?>/index.php" class="row g-2 mb-3">
    <input type="hidden" name="url" value="<?= e($action) ?>">
    <div class="col-md-8"><input class="form-control" name="q" value="<?= e($query) ?>" placeholder="Name, phone, email or account number"></div>
    <div class="col-md-2"><button class="btn-saas btn-saas-primary" type="submit">Search</button></div>
</form>
<?php if ($results): ?>
<div class="glass-card saas-card p-3 mb-3">
    <?php foreach ($results as $row): ?>
    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
        <div>
            <strong><?= e($row['first_name'] . ' ' . $row['last_name']) ?></strong>
            <div class="small text-secondary"><?= e(PosModel::accountNumber((int) $row['id'])) ?> · <?= e($row['phone'] ?: 'No phone') ?> · Outstanding <?= formatCurrency((float) $row['outstanding_balance']) ?></div>
        </div>
        <a class="btn-saas btn-saas-ghost btn-saas-sm" href="<?= baseUrl($action, ['resident_id' => $row['id'], 'q' => $query]) ?>">Select</a>
    </div>
    <?php endforeach; ?>
</div>
<?php elseif ($query !== ''): ?>
<?php uiEmptyState('fa-user', 'No resident found', 'Try another name or phone number. The POS does not create a new resident.', null, 'users'); ?>
<?php endif; ?>

<?php if ($resident): ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="glass-card saas-card p-4">
            <h2 class="h6"><?= e($resident['first_name'] . ' ' . $resident['last_name']) ?></h2>
            <p class="mb-1"><?= e(PosModel::accountNumber((int) $resident['id'])) ?></p>
            <p class="mb-1"><?= e($resident['phone'] ?: 'No phone') ?></p>
            <p class="mb-1">Outstanding <?= formatCurrency((float) $resident['outstanding_balance']) ?></p>
            <?php if (!empty($resident['schedule_date'])): ?><p class="small text-secondary">Latest collection <?= formatDate($resident['schedule_date']) ?></p><?php endif; ?>
            <h3 class="h6 mt-3">Recent payments</h3>
            <?php if (!$resident['payments']): ?><p class="text-secondary mb-0">No earlier payments.</p><?php endif; ?>
            <?php foreach ($resident['payments'] as $payment): ?>
            <div class="d-flex justify-content-between small py-1"><span><?= e($payment['receipt_number'] ?: 'Payment') ?></span><span><?= e($payment['status']) ?> · <?= formatCurrency((float) $payment['amount']) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-lg-8">
        <form method="post" action="<?= baseUrl($action) ?>" enctype="multipart/form-data" class="glass-card saas-card saas-form p-4" id="posSale">
            <?= Csrf::field() ?>
            <input type="hidden" name="resident_id" value="<?= (int) $resident['id'] ?>">
            <input type="hidden" name="idempotency_key" value="<?= e($formKey) ?>">
            <div class="mb-3">
                <label class="form-label">What is being paid</label>
                <select class="form-select" name="sale_type" id="saleType">
                    <option value="balance">Outstanding balance</option>
                    <option value="items">Approved service</option>
                </select>
            </div>
            <div id="balanceBox" class="mb-3">
                <label class="form-label">Amount to apply (GH₵)</label>
                <input class="form-control" type="number" min="0" step="0.01" name="balance_amount" value="<?= e(number_format((float) $resident['outstanding_balance'], 2, '.', '')) ?>">
            </div>
            <div id="itemBox" class="mb-3 d-none">
                <label class="form-label">Approved prices</label>
                <?php foreach ($catalog as $item): ?>
                <div class="row g-2 align-items-center mb-2">
                    <div class="col-7"><strong><?= e($item['name']) ?></strong><div class="small text-secondary"><?= formatCurrency((float) $item['current_price']) ?></div></div>
                    <div class="col-5"><input class="form-control" type="number" min="0" max="20" step="1" name="qty[<?= (int) $item['id'] ?>]" value="0" data-price="<?= e((string) $item['current_price']) ?>"></div>
                </div>
                <?php endforeach; ?>
                <?php if (!$catalog): ?><p class="text-secondary">No approved pricing policy is available.</p><?php endif; ?>
            </div>
            <?php if (!empty($allowDiscount)): ?>
            <div class="mb-3"><label class="form-label">Authorised discount (GH₵)</label><input class="form-control" type="number" min="0" step="0.01" name="discount" value="0"></div>
            <?php endif; ?>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Payment method</label>
                    <select class="form-select" name="payment_method" id="payMethod">
                        <?php foreach (PosModel::methods() as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Amount received (GH₵)</label><input class="form-control" type="number" min="0" step="0.01" name="amount_received" required></div>
                <div class="col-md-4 d-none" id="momoBox"><label class="form-label">Mobile Money provider</label>
                    <select class="form-select" name="momo_provider"><option value="">Select</option><?php foreach (PosModel::momoProviders() as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select>
                </div>
                <div class="col-md-4 d-none" id="bankBox"><label class="form-label">Bank name</label><input class="form-control" name="bank_name"></div>
                <div class="col-md-4" id="refBox"><label class="form-label">Reference</label><input class="form-control" name="payment_reference" maxlength="80"></div>
                <div class="col-md-4 d-none" id="phoneBox"><label class="form-label">Payer phone</label><input class="form-control" name="payer_phone"></div>
                <div class="col-md-6 d-none" id="proofBox"><label class="form-label">Transfer proof</label><input class="form-control" type="file" name="proof" accept="image/jpeg,image/png,image/webp"></div>
                <div class="col-12"><label class="form-label">Notes</label><input class="form-control" name="notes" maxlength="255"></div>
            </div>
            <p class="small text-secondary mt-3" id="posHint">The server recalculates the total. Cash change is the amount received minus the amount payable.</p>
            <button class="btn-saas btn-saas-primary mt-2">Record transaction</button>
        </form>
    </div>
</div>
<script>
document.getElementById('saleType')?.addEventListener('change', (event) => {
    const items = event.target.value === 'items';
    document.getElementById('balanceBox')?.classList.toggle('d-none', items);
    document.getElementById('itemBox')?.classList.toggle('d-none', !items);
});
document.getElementById('payMethod')?.addEventListener('change', (event) => {
    const method = event.target.value;
    document.getElementById('momoBox')?.classList.toggle('d-none', method !== 'mobile_money');
    document.getElementById('phoneBox')?.classList.toggle('d-none', method !== 'mobile_money');
    document.getElementById('bankBox')?.classList.toggle('d-none', method !== 'bank_transfer');
    document.getElementById('proofBox')?.classList.toggle('d-none', method !== 'bank_transfer');
    document.getElementById('refBox')?.classList.toggle('d-none', method === 'cash');
});
document.getElementById('payMethod')?.dispatchEvent(new Event('change'));
</script>
<?php endif; ?>
