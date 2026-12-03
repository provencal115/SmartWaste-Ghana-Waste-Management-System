<?php
require_once __DIR__ . '/../includes/Model.php';

class PayrollModel extends Model
{
    public static function tablesReady(): bool
    {
        try {
            return self::fetchOne("SHOW TABLES LIKE 'payroll'") !== null;
        } catch (Throwable) {
            return false;
        }
    }

    public static function statuses(): array
    {
        return [
            'draft' => 'Draft',
            'pending_approval' => 'Pending Approval',
            'approved' => 'Approved',
            'paid' => 'Paid',
            'rejected' => 'Rejected',
        ];
    }

    public static function dashboardStats(?string $month = null): array
    {
        $empty = [
            'total_employees' => 0,
            'active_employees' => 0,
            'pending_payroll' => 0,
            'monthly_net' => 0.0,
            'paid_net' => 0.0,
            'outstanding_net' => 0.0,
            'paid_records' => 0,
            'unpaid_records' => 0,
            'unpaid_net' => 0.0,
            'months' => [],
            'attendance' => ['month' => '', 'present' => 0, 'absent' => 0, 'late' => 0, 'recorded' => 0],
            'month' => $month ?: date('Y-m'),
        ];
        if (!self::tablesReady() || !EmployeeModel::tablesReady()) {
            return $empty;
        }
        $month = $month && preg_match('/^\d{4}-\d{2}$/', $month) ? $month : date('Y-m');
        $employees = self::fetchOne(
            'SELECT COUNT(*) AS total, SUM(employment_status = "active") AS active_count FROM employees'
        );
        $pending = self::fetchOne(
            "SELECT COUNT(*) AS total FROM payroll WHERE status = 'pending_approval'"
        );
        $money = self::fetchOne(
            "SELECT
                COALESCE(SUM(CASE WHEN status IN ('draft','pending_approval','approved','paid') THEN net_salary ELSE 0 END), 0) AS monthly_net,
                COALESCE(SUM(CASE WHEN status = 'paid' THEN net_salary ELSE 0 END), 0) AS paid_net,
                COALESCE(SUM(CASE WHEN status = 'approved' THEN net_salary ELSE 0 END), 0) AS outstanding_net
             FROM payroll WHERE payroll_month = ?",
            [$month]
        );
        $lifetime = self::fetchOne(
            "SELECT
                SUM(status = 'paid') AS paid_records,
                SUM(status IN ('draft','pending_approval','approved')) AS unpaid_records,
                COALESCE(SUM(CASE WHEN status IN ('draft','pending_approval','approved') THEN net_salary ELSE 0 END), 0) AS unpaid_net
             FROM payroll"
        );
        return [
            'total_employees' => (int) ($employees['total'] ?? 0),
            'active_employees' => (int) ($employees['active_count'] ?? 0),
            'pending_payroll' => (int) ($pending['total'] ?? 0),
            'monthly_net' => (float) ($money['monthly_net'] ?? 0),
            'paid_net' => (float) ($money['paid_net'] ?? 0),
            'outstanding_net' => (float) ($money['outstanding_net'] ?? 0),
            'paid_records' => (int) ($lifetime['paid_records'] ?? 0),
            'unpaid_records' => (int) ($lifetime['unpaid_records'] ?? 0),
            'unpaid_net' => (float) ($lifetime['unpaid_net'] ?? 0),
            'months' => self::monthTotals(),
            'attendance' => EmployeeModel::attendanceHeadline(),
            'month' => $month,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function monthTotals(): array
    {
        if (!self::tablesReady()) {
            return [];
        }
        return self::fetchAll(
            "SELECT payroll_month,
                    COUNT(*) AS records,
                    SUM(status = 'paid') AS paid_records,
                    SUM(status = 'draft') AS draft_records,
                    SUM(status = 'pending_approval') AS pending_records,
                    SUM(status = 'approved') AS approved_records,
                    SUM(status = 'rejected') AS rejected_records,
                    COALESCE(SUM(CASE WHEN status <> 'rejected' THEN net_salary ELSE 0 END), 0) AS net_salary,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN net_salary ELSE 0 END), 0) AS paid_net,
                    COALESCE(SUM(CASE WHEN status IN ('draft','pending_approval','approved') THEN net_salary ELSE 0 END), 0) AS unpaid_net
             FROM payroll
             GROUP BY payroll_month
             ORDER BY payroll_month"
        );
    }

    public static function deductionSettings(): array
    {
        return self::fetchAll(
            "SELECT * FROM payroll_settings WHERE category = 'deduction' ORDER BY label"
        );
    }

    public static function allowSelfApproval(): bool
    {
        $row = self::fetchOne(
            "SELECT is_active FROM payroll_settings WHERE setting_key = 'allow_self_approval'"
        );
        return $row !== null && (int) $row['is_active'] === 1;
    }

    public static function setSelfApproval(bool $allowed, int $userId): void
    {
        self::query(
            "UPDATE payroll_settings SET is_active = ?, updated_by = ? WHERE setting_key = 'allow_self_approval'",
            [$allowed ? 1 : 0, $userId]
        );
    }

    /** @return array{ok: bool, error?: string} */
    public static function saveDeductionSetting(int $id, array $input, int $userId): array
    {
        $row = self::fetchOne("SELECT * FROM payroll_settings WHERE id = ? AND category = 'deduction'", [$id]);
        if (!$row) {
            return ['ok' => false, 'error' => 'Deduction setting not found.'];
        }
        $active = !empty($input['is_active']);
        $rateRaw = trim((string) ($input['rate_percent'] ?? ''));
        $rate = $rateRaw === '' ? null : round((float) $rateRaw, 4);
        $base = (string) ($input['calculation_base'] ?? $row['calculation_base']);
        $from = trim((string) ($input['effective_from'] ?? ''));
        $to = trim((string) ($input['effective_to'] ?? ''));
        $deduct = !empty($input['deduct_from_employee']);
        if (!in_array($base, ['basic', 'gross'], true)) {
            return ['ok' => false, 'error' => 'Choose whether the rate applies to basic salary or gross salary.'];
        }
        if ($active && ($rate === null || $rate < 0 || $rate > 100)) {
            return ['ok' => false, 'error' => 'An active rate needs a verified percentage from 0 to 100. Leave it inactive to keep manual entry.'];
        }
        if ($active && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            return ['ok' => false, 'error' => 'Enter the date the verified rate takes effect.'];
        }
        if ($to !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            return ['ok' => false, 'error' => 'Enter a valid end date or leave it blank.'];
        }
        if ($from !== '' && $to !== '' && $to < $from) {
            return ['ok' => false, 'error' => 'The end date must be on or after the effective date.'];
        }
        self::query(
            'UPDATE payroll_settings
             SET rate_percent = ?, calculation_base = ?, deduct_from_employee = ?, effective_from = ?,
                 effective_to = ?, is_active = ?, updated_by = ?
             WHERE id = ?',
            [
                $rate,
                $base,
                $deduct ? 1 : 0,
                $from !== '' ? $from : null,
                $to !== '' ? $to : null,
                $active ? 1 : 0,
                $userId,
                $id,
            ]
        );
        return ['ok' => true];
    }

    /** @return array<int, array<string, mixed>> */
    public static function applicableRules(string $month): array
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return [];
        }
        $periodStart = $month . '-01';
        return self::fetchAll(
            "SELECT * FROM payroll_settings
             WHERE category = 'deduction' AND is_active = 1 AND rate_percent IS NOT NULL
               AND effective_from IS NOT NULL AND effective_from <= ?
               AND (effective_to IS NULL OR effective_to >= ?)
             ORDER BY label",
            [$periodStart, $periodStart]
        );
    }

    public static function list(array $filters = []): array
    {
        $sql = 'SELECT pr.*, e.full_name, e.employee_code, d.name AS department_name, p.title AS job_title
                FROM payroll pr
                JOIN employees e ON e.id = pr.employee_id
                JOIN departments d ON d.id = e.department_id
                JOIN job_positions p ON p.id = e.job_position_id
                WHERE 1 = 1';
        $params = [];
        if (!empty($filters['status']) && isset(self::statuses()[$filters['status']])) {
            $sql .= ' AND pr.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['month']) && preg_match('/^\d{4}-\d{2}$/', (string) $filters['month'])) {
            $sql .= ' AND pr.payroll_month = ?';
            $params[] = $filters['month'];
        } elseif (!empty($filters['year']) && preg_match('/^\d{4}$/', (string) $filters['year'])) {
            $sql .= ' AND pr.payroll_month LIKE ?';
            $params[] = $filters['year'] . '-%';
        }
        if (!empty($filters['employee_id'])) {
            $sql .= ' AND pr.employee_id = ?';
            $params[] = (int) $filters['employee_id'];
        }
        return self::fetchAll($sql . ' ORDER BY pr.payroll_month DESC, e.full_name', $params);
    }

    public static function find(int $id): ?array
    {
        $payroll = self::fetchOne(
            'SELECT pr.*, e.full_name, e.employee_code, e.phone, e.email, e.address,
                    d.name AS department_name, p.title AS job_title,
                    prep.first_name AS preparer_first, prep.last_name AS preparer_last
             FROM payroll pr
             JOIN employees e ON e.id = pr.employee_id
             JOIN departments d ON d.id = e.department_id
             JOIN job_positions p ON p.id = e.job_position_id
             LEFT JOIN users prep ON prep.id = pr.prepared_by
             WHERE pr.id = ?',
            [$id]
        );
        if (!$payroll) {
            return null;
        }
        $payroll['allowances'] = self::fetchAll(
            'SELECT * FROM payroll_allowances WHERE payroll_id = ? ORDER BY id',
            [$id]
        );
        $payroll['deductions'] = self::fetchAll(
            'SELECT * FROM payroll_deductions WHERE payroll_id = ? ORDER BY id',
            [$id]
        );
        $payroll['approvals'] = self::fetchAll(
            'SELECT a.*, u.first_name, u.last_name
             FROM payroll_approvals a
             LEFT JOIN users u ON u.id = a.actor_id
             WHERE a.payroll_id = ? ORDER BY a.id',
            [$id]
        );
        $payroll['payment'] = self::fetchOne(
            'SELECT pay.*, u.first_name, u.last_name
             FROM payroll_payment_records pay
             LEFT JOIN users u ON u.id = pay.recorded_by
             WHERE pay.payroll_id = ?',
            [$id]
        );
        return $payroll;
    }

    /** @return array{ok: bool, id?: int, error?: string} */
    public static function createDraft(int $employeeId, string $month, int $userId): array
    {
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return ['ok' => false, 'error' => 'Select a valid payroll month.'];
        }
        $employee = EmployeeModel::find($employeeId);
        if (!$employee) {
            return ['ok' => false, 'error' => 'Employee not found.'];
        }
        if ($employee['employment_status'] !== 'active') {
            return ['ok' => false, 'error' => 'Payroll can only be started for an active employee.'];
        }
        $existing = self::fetchOne(
            'SELECT id FROM payroll WHERE employee_id = ? AND payroll_month = ?',
            [$employeeId, $month]
        );
        if ($existing) {
            return ['ok' => false, 'error' => 'A payroll record already exists for this employee and month.'];
        }
        try {
            $id = self::transaction(function () use ($employee, $month, $userId) {
                $basic = round((float) $employee['basic_salary'], 2);
                self::query(
                    'INSERT INTO payroll
                     (employee_id, payroll_month, basic_salary, gross_salary, net_salary, status, prepared_by, calculation_snapshot)
                     VALUES (?, ?, ?, ?, ?, "draft", ?, ?)',
                    [$employee['id'], $month, $basic, $basic, $basic, $userId, json_encode(['basic_salary' => $basic])]
                );
                return (int) self::lastInsertId();
            });
        } catch (Throwable $e) {
            if (str_contains($e->getMessage(), 'uq_payroll_period')) {
                return ['ok' => false, 'error' => 'A payroll record already exists for this employee and month.'];
            }
            return ['ok' => false, 'error' => 'Payroll could not be created.'];
        }
        return ['ok' => true, 'id' => $id];
    }

    /**
     * @param array<int, array{label: string, amount: float, type: string}> $earnings
     * @param array<int, array{label: string, amount: float}> $manualDeductions
     * @param array<int, int> $ruleIds
     * @return array{ok: bool, error?: string}
     */
    public static function saveComponents(int $payrollId, array $earnings, array $manualDeductions, array $ruleIds, int $userId): array
    {
        $payroll = self::find($payrollId);
        if (!$payroll) {
            return ['ok' => false, 'error' => 'Payroll record not found.'];
        }
        if (!in_array($payroll['status'], ['draft', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'Only a draft or rejected payroll can be edited.'];
        }
        $basic = round((float) $payroll['basic_salary'], 2);
        $allowances = 0.0;
        $bonuses = 0.0;
        $cleanEarnings = [];
        foreach ($earnings as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $amount = round((float) ($row['amount'] ?? 0), 2);
            $type = ($row['type'] ?? '') === 'bonus' ? 'bonus' : 'allowance';
            if ($label === '' && $amount == 0.0) {
                continue;
            }
            if ($label === '' || $amount <= 0) {
                return ['ok' => false, 'error' => 'Each allowance or bonus needs a name and an amount greater than zero.'];
            }
            $cleanEarnings[] = ['label' => $label, 'amount' => $amount, 'type' => $type];
            if ($type === 'bonus') {
                $bonuses += $amount;
            } else {
                $allowances += $amount;
            }
        }
        $gross = round($basic + $allowances + $bonuses, 2);
        $rules = [];
        foreach (self::applicableRules($payroll['payroll_month']) as $rule) {
            $rules[(int) $rule['id']] = $rule;
        }
        $deductionRows = [];
        $deductionTotal = 0.0;
        $referenceRows = [];
        foreach ($ruleIds as $ruleId) {
            $rule = $rules[(int) $ruleId] ?? null;
            if (!$rule) {
                return ['ok' => false, 'error' => 'A selected deduction rate is not active for this payroll month.'];
            }
            $baseAmount = ($rule['calculation_base'] ?? 'basic') === 'gross' ? $gross : $basic;
            $amount = round($baseAmount * ((float) $rule['rate_percent'] / 100), 2);
            $line = [
                'label' => $rule['label'],
                'amount' => $amount,
                'source' => 'configured_rate',
                'setting_key' => $rule['setting_key'],
                'rate_percent' => (float) $rule['rate_percent'],
                'calculation_base' => $rule['calculation_base'],
                'effective_from' => $rule['effective_from'],
                'deduct' => (int) $rule['deduct_from_employee'] === 1,
            ];
            if ($line['deduct']) {
                $deductionRows[] = $line;
                $deductionTotal += $amount;
            } else {
                $referenceRows[] = $line;
            }
        }
        foreach ($manualDeductions as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $amount = round((float) ($row['amount'] ?? 0), 2);
            if ($label === '' && $amount == 0.0) {
                continue;
            }
            if ($label === '' || $amount <= 0) {
                return ['ok' => false, 'error' => 'Each manual deduction needs a name and an amount greater than zero.'];
            }
            $deductionRows[] = [
                'label' => $label,
                'amount' => $amount,
                'source' => 'manual',
                'setting_key' => null,
                'rate_percent' => null,
                'calculation_base' => null,
                'effective_from' => null,
                'deduct' => true,
            ];
            $deductionTotal += $amount;
        }
        $deductionTotal = round($deductionTotal, 2);
        $net = round($gross - $deductionTotal, 2);
        if ($net < 0) {
            return ['ok' => false, 'error' => 'Deductions cannot be greater than the gross salary.'];
        }
        $snapshot = [
            'basic_salary' => $basic,
            'allowances' => $allowances,
            'bonuses' => $bonuses,
            'gross_salary' => $gross,
            'deductions' => $deductionTotal,
            'net_salary' => $net,
            'reference_contributions' => $referenceRows,
            'calculated_at' => date('Y-m-d H:i:s'),
            'formula' => 'Gross = Basic + Allowances + Bonuses; Net = Gross - employee deductions',
        ];
        self::transaction(function () use ($payrollId, $allowances, $bonuses, $deductionTotal, $gross, $net, $snapshot, $cleanEarnings, $deductionRows, $userId) {
            self::query(
                'UPDATE payroll
                 SET total_allowances = ?, total_bonuses = ?, total_deductions = ?, gross_salary = ?,
                     net_salary = ?, calculation_snapshot = ?, prepared_by = COALESCE(prepared_by, ?),
                     rejection_reason = NULL
                 WHERE id = ? AND status IN ("draft", "rejected")',
                [$allowances, $bonuses, $deductionTotal, $gross, $net, json_encode($snapshot), $userId, $payrollId]
            );
            self::query('DELETE FROM payroll_allowances WHERE payroll_id = ?', [$payrollId]);
            self::query('DELETE FROM payroll_deductions WHERE payroll_id = ?', [$payrollId]);
            foreach ($cleanEarnings as $row) {
                self::query(
                    'INSERT INTO payroll_allowances (payroll_id, item_type, label, amount) VALUES (?, ?, ?, ?)',
                    [$payrollId, $row['type'], $row['label'], $row['amount']]
                );
            }
            foreach ($deductionRows as $row) {
                self::query(
                    'INSERT INTO payroll_deductions
                     (payroll_id, label, amount, source, setting_key, rate_percent, calculation_base, effective_from)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $payrollId,
                        $row['label'],
                        $row['amount'],
                        $row['source'],
                        $row['setting_key'],
                        $row['rate_percent'],
                        $row['calculation_base'],
                        $row['effective_from'],
                    ]
                );
            }
        });
        return ['ok' => true];
    }

    /** @return array{ok: bool, error?: string} */
    public static function submit(int $payrollId, int $userId): array
    {
        return self::transaction(function () use ($payrollId, $userId) {
            $payroll = self::fetchOne('SELECT * FROM payroll WHERE id = ? FOR UPDATE', [$payrollId]);
            if (!$payroll || !in_array($payroll['status'], ['draft', 'rejected'], true)) {
                return ['ok' => false, 'error' => 'Only a draft or rejected payroll can be submitted.'];
            }
            if ((float) $payroll['net_salary'] < 0) {
                return ['ok' => false, 'error' => 'Net salary cannot be negative.'];
            }
            self::query(
                'UPDATE payroll
                 SET status = "pending_approval", prepared_by = ?, submitted_at = NOW(), rejection_reason = NULL
                 WHERE id = ?',
                [$userId, $payrollId]
            );
            self::query(
                'INSERT INTO payroll_approvals (payroll_id, action, actor_id) VALUES (?, "submitted", ?)',
                [$payrollId, $userId]
            );
            return ['ok' => true];
        });
    }

    /** @return array{ok: bool, error?: string} */
    public static function decide(int $payrollId, int $userId, string $action, ?string $reason): array
    {
        if (!in_array($action, ['approved', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'Choose approve or reject.'];
        }
        $reason = trim((string) $reason);
        if ($action === 'rejected' && strlen($reason) < 3) {
            return ['ok' => false, 'error' => 'Enter a reason for the rejection.'];
        }
        return self::transaction(function () use ($payrollId, $userId, $action, $reason) {
            $payroll = self::fetchOne('SELECT * FROM payroll WHERE id = ? FOR UPDATE', [$payrollId]);
            if (!$payroll || $payroll['status'] !== 'pending_approval') {
                return ['ok' => false, 'error' => 'Only payroll waiting for approval can be reviewed.'];
            }
            if ((int) $payroll['prepared_by'] === $userId && !self::allowSelfApproval()) {
                return ['ok' => false, 'error' => 'You cannot approve or reject payroll that you prepared.'];
            }
            self::query(
                'UPDATE payroll SET status = ?, rejection_reason = ? WHERE id = ?',
                [$action, $action === 'rejected' ? $reason : null, $payrollId]
            );
            self::query(
                'INSERT INTO payroll_approvals (payroll_id, action, actor_id, reason) VALUES (?, ?, ?, ?)',
                [$payrollId, $action, $userId, $action === 'rejected' ? $reason : null]
            );
            return ['ok' => true];
        });
    }

    /** @return array{ok: bool, error?: string} */
    public static function recordPayment(int $payrollId, int $userId, string $date, string $reference, ?string $notes, float $amount): array
    {
        $reference = trim($reference);
        $notes = trim((string) $notes);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ['ok' => false, 'error' => 'Enter the payment date.'];
        }
        if ($reference === '' || strlen($reference) > 80) {
            return ['ok' => false, 'error' => 'Enter the payment reference.'];
        }
        return self::transaction(function () use ($payrollId, $userId, $date, $reference, $notes, $amount) {
            $payroll = self::fetchOne('SELECT * FROM payroll WHERE id = ? FOR UPDATE', [$payrollId]);
            if (!$payroll || $payroll['status'] !== 'approved') {
                return ['ok' => false, 'error' => 'Only approved payroll can be marked as paid.'];
            }
            $existing = self::fetchOne('SELECT id FROM payroll_payment_records WHERE payroll_id = ?', [$payrollId]);
            if ($existing) {
                return ['ok' => false, 'error' => 'A payment has already been recorded for this payroll.'];
            }
            $net = round((float) $payroll['net_salary'], 2);
            if (abs(round($amount, 2) - $net) > 0.001) {
                return ['ok' => false, 'error' => 'The confirmed amount must match the net salary of ' . formatCurrencyPlain($net) . '.'];
            }
            self::query(
                'INSERT INTO payroll_payment_records
                 (payroll_id, amount, payment_date, payment_reference, confirmation_notes, recorded_by)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$payrollId, $net, $date, $reference, $notes !== '' ? $notes : null, $userId]
            );
            self::query('UPDATE payroll SET status = "paid" WHERE id = ?', [$payrollId]);
            return ['ok' => true];
        });
    }

    /** @param string|array<string, mixed> $input */
    public static function report(string|array $input): array
    {
        $filters = is_array($input) ? $input : ['month' => $input];
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($filters['month'] ?? '')) ? (string) $filters['month'] : '';
        $year = preg_match('/^\d{4}$/', (string) ($filters['year'] ?? '')) ? (string) $filters['year'] : '';
        $employeeId = (int) ($filters['employee_id'] ?? 0);
        if ($month === '' && $year === '') {
            $month = date('Y-m');
        }
        if ($year === '' && $month !== '') {
            $year = substr($month, 0, 4);
        }
        $scope = ['month' => $month, 'year' => $month === '' ? $year : '', 'employee_id' => $employeeId];
        [$where, $params] = self::periodSql($scope, 'pr');
        $totals = self::fetchOne(
            "SELECT COUNT(*) AS records,
                    COALESCE(SUM(gross_salary), 0) AS gross,
                    COALESCE(SUM(total_deductions), 0) AS deductions,
                    COALESCE(SUM(net_salary), 0) AS net,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN net_salary ELSE 0 END), 0) AS paid,
                    COALESCE(SUM(CASE WHEN status = 'approved' THEN net_salary ELSE 0 END), 0) AS outstanding
             FROM payroll pr
             WHERE pr.status <> 'rejected' {$where}",
            $params
        );
        $byStatus = self::fetchAll(
            "SELECT status, COUNT(*) AS records, COALESCE(SUM(net_salary), 0) AS net
             FROM payroll pr WHERE 1 = 1 {$where} GROUP BY status",
            $params
        );
        $byDepartment = self::fetchAll(
            "SELECT d.name AS department_name, COUNT(pr.id) AS records, COALESCE(SUM(pr.net_salary), 0) AS net
             FROM payroll pr
             JOIN employees e ON e.id = pr.employee_id
             JOIN departments d ON d.id = e.department_id
             WHERE pr.status <> 'rejected' {$where}
             GROUP BY d.name
             ORDER BY d.name",
            $params
        );
        [$yearWhere, $yearParams] = self::periodSql(['year' => $year, 'employee_id' => $employeeId], 'pr');
        $byMonth = self::fetchAll(
            "SELECT payroll_month,
                    COUNT(*) AS records,
                    COALESCE(SUM(CASE WHEN status <> 'rejected' THEN net_salary ELSE 0 END), 0) AS net,
                    COALESCE(SUM(CASE WHEN status = 'paid' THEN net_salary ELSE 0 END), 0) AS paid
             FROM payroll pr
             WHERE 1 = 1 {$yearWhere}
             GROUP BY payroll_month
             ORDER BY payroll_month",
            $yearParams
        );
        return [
            'month' => $month,
            'year' => $year,
            'employee_id' => $employeeId,
            'totals' => $totals,
            'by_status' => $byStatus,
            'by_department' => $byDepartment,
            'by_month' => $byMonth,
            'rows' => self::list($scope),
            'payments' => self::payments($scope),
            'outstanding' => self::list($scope + ['status' => 'approved']),
        ];
    }

    /** @param array<string, mixed> $filters @return array{0: string, 1: array<int, mixed>} */
    private static function periodSql(array $filters, string $alias): array
    {
        $sql = '';
        $params = [];
        if (!empty($filters['month']) && preg_match('/^\d{4}-\d{2}$/', (string) $filters['month'])) {
            $sql .= " AND {$alias}.payroll_month = ?";
            $params[] = $filters['month'];
        } elseif (!empty($filters['year']) && preg_match('/^\d{4}$/', (string) $filters['year'])) {
            $sql .= " AND {$alias}.payroll_month LIKE ?";
            $params[] = $filters['year'] . '-%';
        }
        if (!empty($filters['employee_id'])) {
            $sql .= " AND {$alias}.employee_id = ?";
            $params[] = (int) $filters['employee_id'];
        }
        return [$sql, $params];
    }

    /** @param array<string, mixed> $filters @return array<int, array<string, mixed>> */
    public static function payments(array $filters): array
    {
        [$where, $params] = self::periodSql($filters, 'pr');
        return self::fetchAll(
            "SELECT pay.*, pr.payroll_month, pr.net_salary, pr.status AS payroll_status,
                    e.full_name, e.employee_code
             FROM payroll_payment_records pay
             JOIN payroll pr ON pr.id = pay.payroll_id
             JOIN employees e ON e.id = pr.employee_id
             WHERE 1 = 1 {$where}
             ORDER BY pay.payment_date DESC, e.full_name",
            $params
        );
    }

    public static function permissionsMatrix(): array
    {
        return self::fetchAll(
            "SELECT p.id, p.name, p.description,
                    MAX(CASE WHEN r.name = 'finance_manager' THEN 1 ELSE 0 END) AS finance_manager,
                    MAX(CASE WHEN r.name = 'administrator' THEN 1 ELSE 0 END) AS administrator
             FROM permissions p
             LEFT JOIN role_permissions rp ON rp.permission_id = p.id
             LEFT JOIN roles r ON r.id = rp.role_id AND r.name IN ('finance_manager', 'administrator')
             WHERE p.module = 'payroll'
             GROUP BY p.id, p.name, p.description
             ORDER BY p.name"
        );
    }

    public static function savePermissionGrants(array $grants, int $userId): void
    {
        $roles = self::fetchAll(
            "SELECT id, name FROM roles WHERE name IN ('finance_manager', 'administrator')"
        );
        $roleIds = [];
        foreach ($roles as $role) {
            $roleIds[$role['name']] = (int) $role['id'];
        }
        $permissions = self::fetchAll("SELECT id FROM permissions WHERE module = 'payroll'");
        self::transaction(function () use ($grants, $roleIds, $permissions) {
            foreach ($permissions as $permission) {
                $permissionId = (int) $permission['id'];
                foreach (['finance_manager', 'administrator'] as $roleName) {
                    $roleId = $roleIds[$roleName] ?? 0;
                    if ($roleId <= 0) {
                        continue;
                    }
                    self::query(
                        'DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?',
                        [$roleId, $permissionId]
                    );
                    if (!empty($grants[$roleName][$permissionId]) || !empty($grants[$roleName][(string) $permissionId])) {
                        self::query(
                            'INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)',
                            [$roleId, $permissionId]
                        );
                    }
                }
            }
        });
        logActivity($userId, 'payroll_permissions_updated', 'payroll');
    }
}
