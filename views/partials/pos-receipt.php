<?php
$statusLabel = PosModel::receiptStatusLabel($transaction);
$pending = $transaction['status'] !== 'completed';
$staff = trim(($transaction['staff_first'] ?? '') . ' ' . ($transaction['staff_last'] ?? ''));
$customer = trim(($transaction['resident_first'] ?? '') . ' ' . ($transaction['resident_last'] ?? ''));
?>
<div style="font-family: DejaVu Sans, sans-serif; color:#1f2933; max-width:720px; margin:0 auto;">
    <?php if ($pending): ?>
    <p style="background:#fff7ed; color:#9a3412; padding:8px 10px; font-weight:700;">This receipt does not confirm a completed payment. Status: <?= e($statusLabel) ?>.</p>
    <?php endif; ?>
    <table style="width:100%; border-bottom:3px solid #0f766e; margin-bottom:16px;">
        <tr>
            <td style="width:72px;"><?php if (!empty($logo)): ?><img src="<?= e($logo) ?>" alt="" style="width:56px;height:56px;"><?php endif; ?></td>
            <td>
                <div style="font-size:18px; font-weight:700;"><?= e($company['organisation']) ?></div>
                <div style="font-size:13px;"><?= e($company['name']) ?></div>
            </td>
            <td style="text-align:right;">
                <div style="font-size:18px; font-weight:700;">Receipt</div>
                <div><?= e($transaction['receipt_number']) ?></div>
            </td>
        </tr>
    </table>
    <table style="width:100%; font-size:13px; margin-bottom:12px;">
        <tr>
            <td><strong>Date</strong><br><?= e(formatDateTime($transaction['created_at'])) ?></td>
            <td><strong>Customer</strong><br><?= e($customer) ?></td>
            <td><strong>Account</strong><br><?= e($transaction['account_number']) ?></td>
        </tr>
        <tr>
            <td><strong>Processed by</strong><br><?= e($staff) ?></td>
            <td><strong>Location</strong><br><?= e(ucfirst($transaction['location'])) ?></td>
            <td><strong>Status</strong><br><?= e($statusLabel) ?></td>
        </tr>
    </table>
    <table style="width:100%; border-collapse:collapse; font-size:13px;">
        <thead><tr style="background:#f0fdfa;"><th align="left" style="padding:8px;">Item</th><th align="right">Qty</th><th align="right">Price</th><th align="right">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($transaction['items'] as $item): ?>
        <tr>
            <td style="padding:8px; border-bottom:1px solid #e4e7eb;"><?= e($item['description']) ?></td>
            <td align="right" style="border-bottom:1px solid #e4e7eb;"><?= e(rtrim(rtrim(number_format((float) $item['quantity'], 2, '.', ''), '0'), '.')) ?></td>
            <td align="right" style="border-bottom:1px solid #e4e7eb;"><?= formatCurrencyHtml((float) $item['unit_price']) ?></td>
            <td align="right" style="border-bottom:1px solid #e4e7eb;"><?= formatCurrencyHtml((float) $item['line_total']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p style="font-size:13px;">
        Subtotal <?= formatCurrencyHtml((float) $transaction['subtotal']) ?><br>
        Discount <?= formatCurrencyHtml((float) $transaction['discount']) ?><br>
        <strong>Total <?= formatCurrencyHtml((float) $transaction['total_amount']) ?></strong><br>
        Amount received <?= formatCurrencyHtml((float) $transaction['amount_received']) ?><br>
        Change <?= formatCurrencyHtml((float) $transaction['change_due']) ?><br>
        Balance still due on this sale <?= formatCurrencyHtml((float) $transaction['balance_due']) ?>
    </p>
    <p style="font-size:13px;">
        <strong>Payment method:</strong> <?= e(PosModel::methods()[$transaction['payment_method']] ?? $transaction['payment_method']) ?>
        <?php if (!empty($transaction['momo_provider'])): ?><br>Provider: <?= e(PosModel::momoProviders()[$transaction['momo_provider']] ?? $transaction['momo_provider']) ?><?php endif; ?>
        <?php if (!empty($transaction['bank_name'])): ?><br>Bank: <?= e($transaction['bank_name']) ?><?php endif; ?>
        <?php if (!empty($transaction['payment_reference'])): ?><br>Reference: <?= e($transaction['payment_reference']) ?><?php endif; ?>
        <?php if (!empty($transaction['payer_phone'])): ?><br>Payer phone: <?= e($transaction['payer_phone']) ?><?php endif; ?>
    </p>
    <?php if ($transaction['status'] !== 'completed'): ?>
    <p style="font-size:12px; color:#9a3412;">Mobile Money, card and bank transfers stay unverified until a Finance Manager confirms the reference. No provider API has confirmed this payment.</p>
    <?php endif; ?>
</div>
