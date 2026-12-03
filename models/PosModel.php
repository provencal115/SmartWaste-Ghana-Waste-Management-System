<?php
require_once __DIR__ . '/../includes/Model.php';

class PosModel extends Model
{
    public static function tablesReady(): bool
    {
        try {
            return self::fetchOne("SHOW TABLES LIKE 'pos_transactions'") !== null;
        } catch (Throwable) {
            return false;
        }
    }

    public static function syncCatalog(): void
    {
        self::query(
            'INSERT INTO pos_catalog_items (pricing_policy_id, name, description, unit_price, is_active)
             SELECT p.id,
                    CONCAT(UPPER(LEFT(p.bin_size, 1)), SUBSTRING(p.bin_size, 2), " bin · ", pl.name, " collection"),
                    CONCAT("Approved ", p.currency, " price from pricing policy ", p.id),
                    p.price,
                    p.is_active
             FROM pricing_policies p
             JOIN payment_plans pl ON pl.id = p.payment_plan_id
             WHERE NOT EXISTS (
                 SELECT 1 FROM pos_catalog_items c WHERE c.pricing_policy_id = p.id
             )'
        );
        self::query(
            'UPDATE pos_catalog_items c
             JOIN pricing_policies p ON p.id = c.pricing_policy_id
             SET c.unit_price = p.price, c.is_active = p.is_active'
        );
    }

    public static function catalog(bool $activeOnly = true): array
    {
        self::syncCatalog();
        $sql = 'SELECT c.*, COALESCE(p.price, c.unit_price) AS current_price, p.bin_size, pl.name AS plan_name
                FROM pos_catalog_items c
                LEFT JOIN pricing_policies p ON p.id = c.pricing_policy_id
                LEFT JOIN payment_plans pl ON pl.id = p.payment_plan_id';
        if ($activeOnly) {
            $sql .= ' WHERE c.is_active = 1 AND (p.id IS NULL OR p.is_active = 1)';
        }
        return self::fetchAll($sql . ' ORDER BY c.name');
    }

    /** @return array{ok: bool, error?: string} */
    public static function saveCatalogItem(string $name, string $description, float $price, int $userId): array
    {
        $name = trim($name);
        $description = trim($description);
        $price = round($price, 2);
        if ($name === '' || strlen($name) > 150) {
            return ['ok' => false, 'error' => 'Enter a catalogue name.'];
        }
        if ($price < 0) {
            return ['ok' => false, 'error' => 'Price cannot be negative.'];
        }
        self::query(
            'INSERT INTO pos_catalog_items (name, description, unit_price, is_active, created_by)
             VALUES (?, ?, ?, 1, ?)',
            [$name, $description !== '' ? $description : null, $price, $userId]
        );
        return ['ok' => true];
    }

    public static function setting(string $key, string $default = '0'): string
    {
        $row = self::fetchOne('SELECT setting_value FROM pos_settings WHERE setting_key = ?', [$key]);
        return $row['setting_value'] ?? $default;
    }

    public static function setSetting(string $key, string $value, int $userId): void
    {
        self::query(
            'INSERT INTO pos_settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)',
            [$key, $value, $userId]
        );
    }

    public static function searchResidents(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }
        $like = '%' . $query . '%';
        $id = 0;
        if (ctype_digit($query)) {
            $id = (int) $query;
        } elseif (preg_match('/^RES-0*(\d+)$/i', $query, $match)) {
            $id = (int) $match[1];
        }
        return self::fetchAll(
            'SELECT r.id, r.outstanding_balance, r.service_fee, r.selected_bin_size, u.first_name, u.last_name, u.phone, u.email
             FROM residents r
             JOIN users u ON u.id = r.user_id
             WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR CONCAT(u.first_name, " ", u.last_name) LIKE ?
                OR u.phone LIKE ? OR u.email LIKE ? OR r.id = ?
             ORDER BY u.first_name, u.last_name
             LIMIT 20',
            [$like, $like, $like, $like, $like, $id]
        );
    }

    public static function residentProfile(int $id): ?array
    {
        $resident = self::fetchOne(
            'SELECT r.*, u.first_name, u.last_name, u.phone, u.email
             FROM residents r JOIN users u ON u.id = r.user_id WHERE r.id = ?',
            [$id]
        );
        if (!$resident) {
            return null;
        }
        $resident['payments'] = self::fetchAll(
            'SELECT id, receipt_number, amount, payment_method, status, created_at
             FROM payments WHERE resident_id = ? ORDER BY id DESC LIMIT 8',
            [$id]
        );
        $schedule = self::fetchOne(
            'SELECT id, preferred_date FROM collection_schedules WHERE resident_id = ? ORDER BY id DESC LIMIT 1',
            [$id]
        );
        $resident['schedule_id'] = (int) ($schedule['id'] ?? 0);
        $resident['schedule_date'] = $schedule['preferred_date'] ?? null;
        return $resident;
    }

    public static function accountNumber(int $residentId): string
    {
        return 'RES-' . str_pad((string) $residentId, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @param array<string, mixed> $input
     * @return array{ok: bool, error?: string, id?: int, duplicate?: bool}
     */
    public static function checkout(array $input): array
    {
        $key = trim((string) ($input['idempotency_key'] ?? ''));
        if (!preg_match('/^[a-f0-9]{32}$/', $key)) {
            return ['ok' => false, 'error' => 'The sale form expired. Open it again and resubmit.'];
        }
        $existing = self::fetchOne('SELECT id FROM pos_transactions WHERE idempotency_key = ?', [$key]);
        if ($existing) {
            return ['ok' => true, 'id' => (int) $existing['id'], 'duplicate' => true];
        }

        $resident = self::residentProfile((int) ($input['resident_id'] ?? 0));
        if (!$resident) {
            return ['ok' => false, 'error' => 'Select a resident. A new account is not created from the POS.'];
        }
        $location = ($input['location'] ?? '') === 'field' ? 'field' : 'office';
        $saleType = ($input['sale_type'] ?? '') === 'items' ? 'items' : 'balance';
        $method = (string) ($input['payment_method'] ?? '');
        if (!isset(self::methods()[$method])) {
            return ['ok' => false, 'error' => 'Select a payment method.'];
        }
        $received = round((float) ($input['amount_received'] ?? 0), 2);
        if ($received <= 0) {
            return ['ok' => false, 'error' => 'Enter the amount received.'];
        }

        $lines = [];
        $subtotal = 0.0;
        if ($saleType === 'items') {
            $built = self::buildLines($input['items'] ?? []);
            if (!$built['ok']) {
                return $built;
            }
            $lines = $built['lines'];
            $subtotal = $built['subtotal'];
        } else {
            $outstanding = round((float) $resident['outstanding_balance'], 2);
            $requested = round((float) ($input['balance_amount'] ?? 0), 2);
            if ($outstanding <= 0) {
                return ['ok' => false, 'error' => 'This resident has no outstanding balance. Sell an approved service instead.'];
            }
            if ($requested <= 0 || $requested - $outstanding > 0.001) {
                return ['ok' => false, 'error' => 'Enter a balance payment up to the outstanding amount of ' . formatCurrencyPlain($outstanding) . '.'];
            }
            $subtotal = $requested;
            $lines[] = [
                'catalog_item_id' => null,
                'description' => 'Payment toward outstanding balance',
                'quantity' => 1,
                'unit_price' => $requested,
                'line_total' => $requested,
            ];
        }

        $discount = 0.0;
        if ($saleType === 'items' && !empty($input['allow_discount'])) {
            $discount = round((float) ($input['discount'] ?? 0), 2);
            if ($discount < 0 || $discount - $subtotal > 0.001) {
                return ['ok' => false, 'error' => 'Discount cannot exceed the subtotal.'];
            }
        }
        $total = round($subtotal - $discount, 2);
        if ($total <= 0) {
            return ['ok' => false, 'error' => 'The amount payable must be greater than zero.'];
        }

        $reference = trim((string) ($input['payment_reference'] ?? ''));
        $provider = (string) ($input['momo_provider'] ?? '');
        $phone = preg_replace('/\s+/', '', trim((string) ($input['payer_phone'] ?? ''))) ?? '';
        $bank = trim((string) ($input['bank_name'] ?? ''));
        if ($method === 'mobile_money') {
            if (!isset(self::momoProviders()[$provider])) {
                return ['ok' => false, 'error' => 'Select MTN Mobile Money, Telecel Cash, or AT Money.'];
            }
            if ($reference === '') {
                return ['ok' => false, 'error' => 'Enter the Mobile Money transaction reference. This is recorded for manual verification.'];
            }
            if ($phone !== '' && !preg_match('/^\+?[0-9]{10,15}$/', $phone)) {
                return ['ok' => false, 'error' => 'Enter a valid payer phone number or leave it blank.'];
            }
        }
        if ($method === 'card' && $reference === '') {
            return ['ok' => false, 'error' => 'Enter the card payment reference. Card numbers are not stored.'];
        }
        if ($method === 'bank_transfer') {
            if ($bank === '' || $reference === '') {
                return ['ok' => false, 'error' => 'Enter the bank name and transfer reference.'];
            }
        }
        if (strlen($reference) > 80 || strlen($bank) > 80) {
            return ['ok' => false, 'error' => 'The reference is too long.'];
        }

        if ($method === 'cash' && $received + 0.001 < $total && $location === 'field') {
            return ['ok' => false, 'error' => 'Field cash must cover the amount payable. Partial field cash is not accepted.'];
        }
        if ($method !== 'cash' && abs($received - $total) > 0.001) {
            return ['ok' => false, 'error' => 'For this payment method, the amount received must equal the amount payable.'];
        }

        $applied = round(min($received, $total), 2);
        $change = $method === 'cash' ? round(max(0, $received - $total), 2) : 0.0;
        $balanceDue = round(max(0, $total - $applied), 2);
        $immediate = $location === 'office' && $method === 'cash';
        $status = $immediate ? 'completed' : 'pending';
        $verification = $immediate ? 'approved' : 'pending';
        $paymentStatus = $immediate ? 'completed' : 'pending';
        $paymentMethod = self::paymentColumn($method);
        $staffId = (int) $input['staff_user_id'];
        $collectorId = (int) ($input['collector_id'] ?? 0) ?: null;
        $scheduleId = (int) ($resident['schedule_id'] ?? 0) ?: null;
        $terminal = self::fetchOne('SELECT id FROM pos_terminals WHERE location = ? AND is_active = 1 ORDER BY id LIMIT 1', [$location]);
        $notes = trim((string) ($input['notes'] ?? ''));
        if (strlen($notes) > 255) {
            return ['ok' => false, 'error' => 'Notes are too long.'];
        }

        try {
            $saved = self::transaction(function () use (
                $key, $resident, $location, $saleType, $lines, $subtotal, $discount, $total, $received,
                $applied, $change, $balanceDue, $method, $provider, $reference, $phone, $bank, $status,
                $verification, $paymentStatus, $paymentMethod, $staffId, $collectorId, $scheduleId, $terminal, $notes, $immediate
            ) {
                $again = self::fetchOne('SELECT id FROM pos_transactions WHERE idempotency_key = ? FOR UPDATE', [$key]);
                if ($again) {
                    return ['id' => (int) $again['id'], 'duplicate' => true];
                }
                $receipt = self::nextReceipt();
                $paymentNotes = trim('POS ' . $receipt . ($notes !== '' ? ' · ' . $notes : ''));
                PaymentModel::create([
                    'resident_id' => (int) $resident['id'],
                    'amount' => $applied,
                    'amount_due' => $total,
                    'amount_received' => $received,
                    'payment_method' => $paymentMethod,
                    'payment_plan_id' => null,
                    'status' => $paymentStatus,
                    'verification_status' => $verification === 'approved' ? 'approved' : 'pending',
                    'transaction_ref' => $reference !== '' ? $reference : $receipt,
                    'receipt_number' => $receipt,
                    'invoice_number' => null,
                    'paid_at' => $immediate ? date('Y-m-d H:i:s') : null,
                    'due_date' => null,
                    'collector_id' => $collectorId,
                    'schedule_id' => $scheduleId,
                    'notes' => $paymentNotes,
                ]);
                $paymentId = (int) self::lastInsertId();
                if ($immediate) {
                    self::query(
                        'UPDATE payments SET verified_by = ?, verified_at = NOW() WHERE id = ?',
                        [$staffId, $paymentId]
                    );
                    self::applyBalance((int) $resident['id'], $saleType, $total, $applied);
                }
                self::query(
                    'INSERT INTO pos_transactions
                     (receipt_number, payment_id, resident_id, staff_user_id, collector_id, terminal_id, location, sale_type,
                      subtotal, discount, total_amount, amount_received, amount_applied, change_due, balance_due,
                      payment_method, momo_provider, payment_reference, payer_phone, bank_name, status, verification_status,
                      schedule_id, idempotency_key, notes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $receipt, $paymentId, (int) $resident['id'], $staffId, $collectorId,
                        $terminal['id'] ?? null, $location, $saleType, $subtotal, $discount, $total, $received,
                        $applied, $change, $balanceDue, $method,
                        $method === 'mobile_money' ? $provider : null,
                        $reference !== '' ? $reference : null,
                        $phone !== '' ? $phone : null,
                        $bank !== '' ? $bank : null,
                        $status, $verification, $scheduleId, $key,
                        $notes !== '' ? $notes : null,
                    ]
                );
                $transactionId = (int) self::lastInsertId();
                foreach ($lines as $line) {
                    self::query(
                        'INSERT INTO pos_transaction_items
                         (transaction_id, catalog_item_id, description, quantity, unit_price, line_total)
                         VALUES (?, ?, ?, ?, ?, ?)',
                        [$transactionId, $line['catalog_item_id'], $line['description'], $line['quantity'], $line['unit_price'], $line['line_total']]
                    );
                }
                self::audit($transactionId, $staffId, $immediate ? 'pos_completed' : 'pos_submitted', [
                    'receipt' => $receipt,
                    'status' => $status,
                    'total' => $total,
                    'applied' => $applied,
                ]);
                return ['id' => $transactionId, 'duplicate' => false];
            });
        } catch (Throwable $e) {
            if (str_contains($e->getMessage(), 'uq_pos_idempotency')) {
                $row = self::fetchOne('SELECT id FROM pos_transactions WHERE idempotency_key = ?', [$key]);
                if ($row) {
                    return ['ok' => true, 'id' => (int) $row['id'], 'duplicate' => true];
                }
            }
            return ['ok' => false, 'error' => PHP_SAPI === 'cli' ? $e->getMessage() : 'The transaction could not be saved.'];
        }
        return ['ok' => true, 'id' => (int) $saved['id'], 'duplicate' => !empty($saved['duplicate'])];
    }

    public static function attachProof(int $transactionId, string $path): void
    {
        $row = self::fetchOne('SELECT payment_id FROM pos_transactions WHERE id = ?', [$transactionId]);
        self::query('UPDATE pos_transactions SET proof_path = ? WHERE id = ?', [$path, $transactionId]);
        if ($row && !empty($row['payment_id'])) {
            self::query('UPDATE payments SET evidence_url = ? WHERE id = ?', [$path, (int) $row['payment_id']]);
        }
    }

    /** @return array{ok: bool, error?: string} */
    public static function verify(int $transactionId, int $userId, string $decision, string $reason): array
    {
        $decision = $decision === 'rejected' ? 'rejected' : 'approved';
        $reason = trim($reason);
        if ($decision === 'rejected' && strlen($reason) < 3) {
            return ['ok' => false, 'error' => 'Enter a reason for rejecting the transaction.'];
        }
        try {
            return self::transaction(function () use ($transactionId, $userId, $decision, $reason) {
                $row = self::fetchOne('SELECT * FROM pos_transactions WHERE id = ? FOR UPDATE', [$transactionId]);
                if (!$row || $row['status'] !== 'pending') {
                    return ['ok' => false, 'error' => 'Only a pending transaction can be verified.'];
                }
                if ($decision === 'approved') {
                    self::query(
                        "UPDATE pos_transactions SET status = 'completed', verification_status = 'approved' WHERE id = ?",
                        [$transactionId]
                    );
                    self::query(
                        "UPDATE payments SET status = 'completed', verification_status = 'approved', verified_by = ?, verified_at = NOW(), paid_at = NOW(), verification_notes = ?
                         WHERE id = ?",
                        [$userId, $reason !== '' ? $reason : null, (int) $row['payment_id']]
                    );
                    self::applyBalance((int) $row['resident_id'], (string) $row['sale_type'], (float) $row['total_amount'], (float) $row['amount_applied']);
                    self::audit($transactionId, $userId, 'pos_verified', ['receipt' => $row['receipt_number']]);
                } else {
                    self::query(
                        "UPDATE pos_transactions SET status = 'failed', verification_status = 'rejected', notes = ? WHERE id = ?",
                        [$reason, $transactionId]
                    );
                    self::query(
                        "UPDATE payments SET status = 'failed', verification_status = 'rejected', verified_by = ?, verified_at = NOW(), verification_notes = ?
                         WHERE id = ?",
                        [$userId, $reason, (int) $row['payment_id']]
                    );
                    self::audit($transactionId, $userId, 'pos_rejected', ['reason' => $reason]);
                }
                return ['ok' => true];
            });
        } catch (Throwable) {
            return ['ok' => false, 'error' => PHP_SAPI === 'cli' ? $e->getMessage() : 'Verification could not be saved.'];
        }
    }

    /** @return array{ok: bool, error?: string} */
    public static function refund(int $transactionId, int $userId, string $reason): array
    {
        $reason = trim($reason);
        if (strlen($reason) < 3) {
            return ['ok' => false, 'error' => 'Enter the reason for the refund or reversal.'];
        }
        try {
            return self::transaction(function () use ($transactionId, $userId, $reason) {
                $row = self::fetchOne('SELECT * FROM pos_transactions WHERE id = ? FOR UPDATE', [$transactionId]);
                if (!$row || $row['status'] !== 'completed') {
                    return ['ok' => false, 'error' => 'Only a completed transaction can be reversed.'];
                }
                $already = self::fetchOne('SELECT id FROM pos_refunds WHERE transaction_id = ?', [$transactionId]);
                if ($already) {
                    return ['ok' => false, 'error' => 'This transaction already has a reversal record.'];
                }
                $amount = round((float) $row['amount_applied'], 2);
                self::query(
                    'INSERT INTO pos_refunds (transaction_id, payment_id, amount, reason, created_by) VALUES (?, ?, ?, ?, ?)',
                    [$transactionId, (int) $row['payment_id'], $amount, $reason, $userId]
                );
                self::query("UPDATE pos_transactions SET status = 'refunded' WHERE id = ?", [$transactionId]);
                self::query("UPDATE payments SET status = 'refunded' WHERE id = ?", [(int) $row['payment_id']]);
                self::reverseBalance((int) $row['resident_id'], (string) $row['sale_type'], (float) $row['total_amount'], $amount);
                self::audit($transactionId, $userId, 'pos_refunded', ['amount' => $amount, 'reason' => $reason]);
                return ['ok' => true];
            });
        } catch (Throwable) {
            return ['ok' => false, 'error' => PHP_SAPI === 'cli' ? $e->getMessage() : 'The reversal could not be saved.'];
        }
    }

    public static function find(int $id): ?array
    {
        $row = self::fetchOne(
            'SELECT t.*, u.first_name AS staff_first, u.last_name AS staff_last,
                    ru.first_name AS resident_first, ru.last_name AS resident_last, ru.phone AS resident_phone,
                    r.outstanding_balance
             FROM pos_transactions t
             JOIN users u ON u.id = t.staff_user_id
             JOIN residents r ON r.id = t.resident_id
             JOIN users ru ON ru.id = r.user_id
             WHERE t.id = ?',
            [$id]
        );
        if (!$row) {
            return null;
        }
        $row['items'] = self::fetchAll('SELECT * FROM pos_transaction_items WHERE transaction_id = ? ORDER BY id', [$id]);
        $row['refund'] = self::fetchOne('SELECT * FROM pos_refunds WHERE transaction_id = ?', [$id]);
        $row['account_number'] = self::accountNumber((int) $row['resident_id']);
        return $row;
    }

    public static function list(array $filters, ?int $onlyStaffId = null): array
    {
        $sql = 'SELECT t.*, u.first_name AS staff_first, u.last_name AS staff_last,
                       ru.first_name AS resident_first, ru.last_name AS resident_last
                FROM pos_transactions t
                JOIN users u ON u.id = t.staff_user_id
                JOIN residents r ON r.id = t.resident_id
                JOIN users ru ON ru.id = r.user_id
                WHERE 1 = 1';
        $params = [];
        if ($onlyStaffId) {
            $sql .= ' AND t.staff_user_id = ?';
            $params[] = $onlyStaffId;
        }
        if (!empty($filters['location']) && in_array($filters['location'], ['office', 'field'], true)) {
            $sql .= ' AND t.location = ?';
            $params[] = $filters['location'];
        }
        if (!empty($filters['method']) && isset(self::methods()[$filters['method']])) {
            $sql .= ' AND t.payment_method = ?';
            $params[] = $filters['method'];
        }
        if (!empty($filters['status']) && isset(self::statuses()[$filters['status']])) {
            $sql .= ' AND t.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['staff_id'])) {
            $sql .= ' AND t.staff_user_id = ?';
            $params[] = (int) $filters['staff_id'];
        }
        [$from, $to] = self::range($filters);
        if ($from) {
            $sql .= ' AND DATE(t.created_at) >= ?';
            $params[] = $from;
        }
        if ($to) {
            $sql .= ' AND DATE(t.created_at) <= ?';
            $params[] = $to;
        }
        return self::fetchAll($sql . ' ORDER BY t.id DESC LIMIT 300', $params);
    }

    public static function dashboard(array $filters = []): array
    {
        [$from, $to] = self::range($filters === [] ? ['preset' => 'today'] : $filters);
        $where = ' WHERE 1 = 1';
        $params = [];
        if ($from) {
            $where .= ' AND DATE(created_at) >= ?';
            $params[] = $from;
        }
        if ($to) {
            $where .= ' AND DATE(created_at) <= ?';
            $params[] = $to;
        }
        $confirmed = "status = 'completed'";
        $sum = self::fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN {$confirmed} THEN amount_applied ELSE 0 END), 0) AS sales,
                COALESCE(SUM(CASE WHEN {$confirmed} AND payment_method = 'cash' THEN amount_applied ELSE 0 END), 0) AS cash_total,
                COALESCE(SUM(CASE WHEN {$confirmed} AND payment_method = 'mobile_money' THEN amount_applied ELSE 0 END), 0) AS momo_total,
                COALESCE(SUM(CASE WHEN {$confirmed} AND payment_method = 'card' THEN amount_applied ELSE 0 END), 0) AS card_total,
                COALESCE(SUM(CASE WHEN {$confirmed} AND payment_method = 'bank_transfer' THEN amount_applied ELSE 0 END), 0) AS bank_total,
                COUNT(*) AS transactions,
                SUM(status = 'pending') AS pending_count,
                COALESCE(SUM(CASE WHEN {$confirmed} AND location = 'office' THEN amount_applied ELSE 0 END), 0) AS office_total,
                COALESCE(SUM(CASE WHEN {$confirmed} AND location = 'field' THEN amount_applied ELSE 0 END), 0) AS field_total
             FROM pos_transactions {$where}",
            $params
        );
        $days = self::fetchAll(
            "SELECT DATE(created_at) AS day, COALESCE(SUM(CASE WHEN status = 'completed' THEN amount_applied ELSE 0 END), 0) AS total
             FROM pos_transactions
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)
             ORDER BY day"
        );
        $outstanding = self::fetchOne('SELECT COALESCE(SUM(outstanding_balance), 0) AS total FROM residents');
        return [
            'from' => $from,
            'to' => $to,
            'sales' => (float) ($sum['sales'] ?? 0),
            'cash_total' => (float) ($sum['cash_total'] ?? 0),
            'momo_total' => (float) ($sum['momo_total'] ?? 0),
            'card_total' => (float) ($sum['card_total'] ?? 0),
            'bank_total' => (float) ($sum['bank_total'] ?? 0),
            'transactions' => (int) ($sum['transactions'] ?? 0),
            'pending_count' => (int) ($sum['pending_count'] ?? 0),
            'office_total' => (float) ($sum['office_total'] ?? 0),
            'field_total' => (float) ($sum['field_total'] ?? 0),
            'outstanding' => (float) ($outstanding['total'] ?? 0),
            'days' => $days,
            'recent' => self::list($filters === [] ? ['preset' => 'today'] : $filters),
        ];
    }

    public static function report(array $filters): array
    {
        $rows = self::list($filters);
        $confirmed = array_values(array_filter($rows, fn ($row) => $row['status'] === 'completed'));
        $refunds = self::refunds($filters);
        $byMethod = [];
        $byStaff = [];
        $byLocation = ['office' => 0.0, 'field' => 0.0];
        $net = 0.0;
        foreach ($confirmed as $row) {
            $amount = (float) $row['amount_applied'];
            $net += $amount;
            $byMethod[$row['payment_method']] = ($byMethod[$row['payment_method']] ?? 0) + $amount;
            $staff = trim($row['staff_first'] . ' ' . $row['staff_last']);
            $byStaff[$staff] = ($byStaff[$staff] ?? 0) + $amount;
            $byLocation[$row['location']] += $amount;
        }
        $refundTotal = 0.0;
        foreach ($refunds as $refund) {
            $refundTotal += (float) $refund['amount'];
        }
        [$from, $to] = self::range($filters);
        $itemSql = 'SELECT i.description, SUM(i.quantity) AS quantity, SUM(i.line_total) AS total
             FROM pos_transaction_items i
             JOIN pos_transactions t ON t.id = i.transaction_id
             WHERE t.status = "completed"';
        $itemParams = [];
        if ($from) {
            $itemSql .= ' AND DATE(t.created_at) >= ?';
            $itemParams[] = $from;
        }
        if ($to) {
            $itemSql .= ' AND DATE(t.created_at) <= ?';
            $itemParams[] = $to;
        }
        $items = self::fetchAll($itemSql . ' GROUP BY i.description ORDER BY total DESC', $itemParams);
        return [
            'rows' => $rows,
            'net' => round($net, 2),
            'gross_completed' => round($net, 2),
            'refund_total' => round($refundTotal, 2),
            'pending' => count(array_filter($rows, fn ($row) => $row['status'] === 'pending')),
            'by_method' => $byMethod,
            'by_staff' => $byStaff,
            'by_location' => $byLocation,
            'items' => $items,
            'refunds' => $refunds,
            'outstanding' => (float) (self::fetchOne('SELECT COALESCE(SUM(outstanding_balance), 0) AS t FROM residents')['t'] ?? 0),
        ];
    }

    public static function refunds(array $filters): array
    {
        [$from, $to] = self::range($filters);
        $sql = 'SELECT f.*, t.receipt_number, t.location, u.first_name, u.last_name
                FROM pos_refunds f
                JOIN pos_transactions t ON t.id = f.transaction_id
                JOIN users u ON u.id = f.created_by
                WHERE 1 = 1';
        $params = [];
        if ($from) {
            $sql .= ' AND DATE(f.created_at) >= ?';
            $params[] = $from;
        }
        if ($to) {
            $sql .= ' AND DATE(f.created_at) <= ?';
            $params[] = $to;
        }
        return self::fetchAll($sql . ' ORDER BY f.id DESC', $params);
    }

    /** @return array{ok: bool, error?: string, expected?: float, difference?: float} */
    public static function reconcile(string $date, string $location, float $opening, float $actual, string $notes, int $userId): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ['ok' => false, 'error' => 'Enter the reconciliation date.'];
        }
        if (!in_array($location, ['office', 'field', 'all'], true)) {
            $location = 'all';
        }
        $opening = round($opening, 2);
        $actual = round($actual, 2);
        if ($opening < 0 || $actual < 0) {
            return ['ok' => false, 'error' => 'Cash amounts cannot be negative.'];
        }
        $params = [$date];
        $locationSql = '';
        if ($location !== 'all') {
            $locationSql = ' AND location = ?';
            $params[] = $location;
        }
        $received = (float) (self::fetchOne(
            "SELECT COALESCE(SUM(amount_applied), 0) AS total FROM pos_transactions
             WHERE status = 'completed' AND payment_method = 'cash' AND DATE(created_at) = ? {$locationSql}",
            $params
        )['total'] ?? 0);
        $refundParams = [$date];
        $refundLocation = '';
        if ($location !== 'all') {
            $refundLocation = ' AND t.location = ?';
            $refundParams[] = $location;
        }
        $refunds = (float) (self::fetchOne(
            "SELECT COALESCE(SUM(f.amount), 0) AS total
             FROM pos_refunds f
             JOIN pos_transactions t ON t.id = f.transaction_id
             WHERE t.payment_method = 'cash' AND DATE(f.created_at) = ? {$refundLocation}",
            $refundParams
        )['total'] ?? 0);
        $expected = round($opening + $received - $refunds, 2);
        $difference = round($actual - $expected, 2);
        self::query(
            'INSERT INTO pos_reconciliations
             (reconciliation_date, location, opening_cash, cash_received, cash_refunds, expected_closing, actual_cash, cash_difference, prepared_by, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$date, $location, $opening, $received, $refunds, $expected, $actual, $difference, $userId, trim($notes) !== '' ? trim($notes) : null]
        );
        self::audit(null, $userId, 'pos_reconciled', [
            'date' => $date,
            'expected' => $expected,
            'actual' => $actual,
            'difference' => $difference,
        ]);
        return ['ok' => true, 'expected' => $expected, 'difference' => $difference];
    }

    public static function reconciliations(): array
    {
        return self::fetchAll(
            'SELECT c.*, u.first_name, u.last_name
             FROM pos_reconciliations c JOIN users u ON u.id = c.prepared_by
             ORDER BY c.id DESC LIMIT 100'
        );
    }

    public static function auditLog(int $limit = 100): array
    {
        $limit = max(1, min(200, $limit));
        return self::fetchAll(
            'SELECT a.*, u.first_name, u.last_name, t.receipt_number
             FROM pos_audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             LEFT JOIN pos_transactions t ON t.id = a.transaction_id
             ORDER BY a.id DESC LIMIT ' . $limit
        );
    }

    public static function staffOptions(): array
    {
        return self::fetchAll(
            "SELECT u.id, u.first_name, u.last_name
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE r.name IN ('finance_manager', 'administrator', 'collector') AND u.is_active = 1
             ORDER BY u.first_name"
        );
    }

    public static function methods(): array
    {
        return [
            'cash' => 'Cash',
            'mobile_money' => 'Mobile Money',
            'card' => 'Card',
            'bank_transfer' => 'Bank transfer',
        ];
    }

    public static function momoProviders(): array
    {
        return ['mtn' => 'MTN Mobile Money', 'telecel' => 'Telecel Cash', 'at' => 'AT Money'];
    }

    public static function statuses(): array
    {
        return [
            'pending' => 'Pending verification',
            'completed' => 'Paid',
            'failed' => 'Rejected',
            'refunded' => 'Refunded',
        ];
    }

    public static function receiptStatusLabel(array $transaction): string
    {
        if ($transaction['status'] === 'completed') {
            return 'PAID';
        }
        if ($transaction['status'] === 'refunded') {
            return 'REFUNDED';
        }
        if ($transaction['status'] === 'failed') {
            return 'REJECTED';
        }
        return 'PENDING VERIFICATION';
    }

    /** @param array<int, mixed> $items @return array{ok: bool, error?: string, lines?: array, subtotal?: float} */
    private static function buildLines(array $items): array
    {
        $lines = [];
        $subtotal = 0.0;
        foreach ($items as $item) {
            $id = (int) ($item['id'] ?? 0);
            $qty = round((float) ($item['qty'] ?? 0), 2);
            if ($id <= 0 || $qty <= 0) {
                continue;
            }
            if ($qty > 20) {
                return ['ok' => false, 'error' => 'Quantity cannot be more than 20.'];
            }
            $catalog = self::fetchOne(
                'SELECT c.*, p.price, p.is_active AS policy_active
                 FROM pos_catalog_items c
                 LEFT JOIN pricing_policies p ON p.id = c.pricing_policy_id
                 WHERE c.id = ? AND c.is_active = 1',
                [$id]
            );
            if (!$catalog || ($catalog['pricing_policy_id'] && (int) $catalog['policy_active'] !== 1)) {
                return ['ok' => false, 'error' => 'One of the selected services is no longer approved.'];
            }
            $price = round((float) ($catalog['pricing_policy_id'] ? $catalog['price'] : $catalog['unit_price']), 2);
            $lineTotal = round($price * $qty, 2);
            $subtotal += $lineTotal;
            $lines[] = [
                'catalog_item_id' => $id,
                'description' => $catalog['name'],
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => $lineTotal,
            ];
        }
        if (!$lines) {
            return ['ok' => false, 'error' => 'Select at least one approved service.'];
        }
        return ['ok' => true, 'lines' => $lines, 'subtotal' => round($subtotal, 2)];
    }

    private static function nextReceipt(): string
    {
        $year = date('Y');
        $row = self::fetchOne(
            "SELECT receipt_number FROM pos_transactions WHERE receipt_number LIKE ? ORDER BY id DESC LIMIT 1 FOR UPDATE",
            ['SW-POS-' . $year . '-%']
        );
        $next = 1;
        if ($row && preg_match('/(\d+)$/', $row['receipt_number'], $match)) {
            $next = (int) $match[1] + 1;
        }
        return 'SW-POS-' . $year . '-' . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    private static function paymentColumn(string $method): string
    {
        return match ($method) {
            'card' => 'bank_card',
            'bank_transfer' => 'bank_transfer',
            'mobile_money' => 'mobile_money',
            default => 'cash',
        };
    }

    private static function applyBalance(int $residentId, string $saleType, float $total, float $applied): void
    {
        if ($saleType === 'items') {
            $delta = round($total - $applied, 2);
            self::query('UPDATE residents SET outstanding_balance = GREATEST(0, outstanding_balance + ?) WHERE id = ?', [$delta, $residentId]);
            return;
        }
        self::query('UPDATE residents SET outstanding_balance = GREATEST(0, outstanding_balance - ?) WHERE id = ?', [$applied, $residentId]);
    }

    private static function reverseBalance(int $residentId, string $saleType, float $total, float $applied): void
    {
        if ($saleType === 'items') {
            $delta = round($total - $applied, 2);
            self::query('UPDATE residents SET outstanding_balance = GREATEST(0, outstanding_balance - ?) WHERE id = ?', [$delta, $residentId]);
            return;
        }
        self::query('UPDATE residents SET outstanding_balance = outstanding_balance + ? WHERE id = ?', [$applied, $residentId]);
    }

    private static function audit(?int $transactionId, int $userId, string $action, array $details): void
    {
        self::query(
            'INSERT INTO pos_audit_logs (transaction_id, user_id, action, details) VALUES (?, ?, ?, ?)',
            [$transactionId, $userId, $action, json_encode($details)]
        );
        if (function_exists('logActivity')) {
            logActivity($userId, $action, 'pos', $details);
        }
    }

    /** @return array{0: ?string, 1: ?string} */
    private static function range(array $filters): array
    {
        $preset = (string) ($filters['preset'] ?? '');
        $today = date('Y-m-d');
        if ($preset === 'today') {
            return [$today, $today];
        }
        if ($preset === 'yesterday') {
            $day = date('Y-m-d', strtotime('-1 day'));
            return [$day, $day];
        }
        if ($preset === 'week') {
            return [date('Y-m-d', strtotime('monday this week')), $today];
        }
        if ($preset === 'month') {
            return [date('Y-m-01'), $today];
        }
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filters['from'] ?? '')) ? $filters['from'] : null;
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($filters['to'] ?? '')) ? $filters['to'] : null;
        return [$from, $to];
    }
}
