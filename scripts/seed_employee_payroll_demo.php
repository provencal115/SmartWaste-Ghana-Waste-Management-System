<?php
/**
 * Idempotent demonstration staff, attendance and payroll.
 * Records are fictional and marked is_demo = 1. Re-running does not duplicate
 * them and does not change an employee that is not already demo data.
 *
 *   C:\xampp\php\php.exe scripts\seed_employee_payroll_demo.php
 */
require dirname(__DIR__) . '/includes/Model.php';

function demoColumn(string $table, string $column, string $definition): void
{
    $row = Model::fetchOne(
        'SELECT COUNT(*) AS c FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
        [$table, $column]
    );
    if ((int) ($row['c'] ?? 0) === 0) {
        Model::query("ALTER TABLE {$table} ADD COLUMN {$column} {$definition}");
        echo "Added {$table}.{$column}\n";
    }
}

function demoUserId(string $email, string $role): int
{
    $row = Model::fetchOne(
        'SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? AND r.name = ?',
        [$email, $role]
    );
    return (int) ($row['id'] ?? 0);
}

function demoWeekdays(string $month): array
{
    $cursor = new DateTimeImmutable($month . '-01');
    $end = $cursor->modify('last day of this month');
    $days = [];
    for ($day = $cursor; $day <= $end; $day = $day->modify('+1 day')) {
        if ((int) $day->format('N') <= 5) {
            $days[] = $day->format('Y-m-d');
        }
    }
    return $days;
}

function demoMix(string $key): int
{
    return (int) sprintf('%u', crc32($key));
}

function demoTime(int $hour, int $minute): string
{
    $hour += intdiv($minute, 60);
    $minute %= 60;
    return sprintf('%02d:%02d:00', $hour, $minute);
}

/** @return array{basic: float, allowances: float, bonuses: float, deductions: float, gross: float, net: float, lines: array<int, array<string, mixed>>, deduction: array<string, mixed>} */
function demoPay(array $person, int $monthIndex): array
{
    $bonus = (($person['slot'] + $monthIndex) % 4 === 0) ? (float) $person['bonus'] : 0.0;
    $allowances = round((float) $person['transport'] + (float) $person['field'], 2);
    $bonuses = round($bonus, 2);
    $deductions = round((float) $person['deduction'], 2);
    $basic = round((float) $person['basic'], 2);
    $gross = round($basic + $allowances + $bonuses, 2);
    $net = round($gross - $deductions, 2);
    if ($net < 0 || abs(($basic + $allowances + $bonuses) - $gross) > 0.001 || abs(($gross - $deductions) - $net) > 0.001) {
        throw new RuntimeException('Payroll maths failed for ' . $person['code']);
    }
    $lines = [];
    if ($person['transport'] > 0) {
        $lines[] = ['allowance', 'Transport allowance', round((float) $person['transport'], 2)];
    }
    if ($person['field'] > 0) {
        $lines[] = ['allowance', 'Field allowance', round((float) $person['field'], 2)];
    }
    if ($bonuses > 0) {
        $lines[] = ['bonus', 'Performance bonus', $bonuses];
    }
    return [
        'basic' => $basic,
        'allowances' => $allowances,
        'bonuses' => $bonuses,
        'deductions' => $deductions,
        'gross' => $gross,
        'net' => $net,
        'lines' => $lines,
        'deduction' => [
            'label' => 'Demonstration deduction (not a statutory rate)',
            'amount' => $deductions,
        ],
    ];
}

demoColumn('employees', 'is_demo', 'TINYINT(1) NOT NULL DEFAULT 0');
demoColumn('payroll', 'is_demo', 'TINYINT(1) NOT NULL DEFAULT 0');

$financeId = demoUserId('finance@smartwaste.gh', 'finance_manager');
$adminId = demoUserId('admin@smartwaste.gh', 'administrator');
if ($financeId <= 0 || $adminId <= 0) {
    fwrite(STDERR, "The finance manager and administrator demo accounts are required.\n");
    exit(1);
}

$structure = [
    'Administration' => ['Human Resource Officer', 'Administrative Assistant'],
    'Waste Collection Operations' => ['Operations Manager', 'Senior Garbage Collector', 'Garbage Collector'],
    'Finance' => ['Finance Officer', 'Accountant'],
    'Inventory and Procurement' => ['Inventory Officer', 'Storekeeper'],
    'Fleet and Maintenance' => ['Driver', 'Fleet Maintenance Officer'],
    'Customer Service' => ['Customer Service Officer'],
];

$people = [
    ['SWD-001', 'Akosua Mensah', 'female', '0241000001', '14 Oleander Close, Adenta, Accra', 'Administration', 'Human Resource Officer', '2024-01-15', 'full_time', 5200, 300, 0, 200, 180, 2, 4, '', ''],
    ['SWD-002', 'Kwesi Owusu', 'male', '0241000002', '8 Palm Court, Dansoman, Accra', 'Administration', 'Administrative Assistant', '2024-06-03', 'full_time', 2600, 150, 0, 100, 80, 3, 6, '', ''],
    ['SWD-003', 'Efua Boateng', 'female', '0241000003', 'House 19, Westlands, Accra', 'Administration', 'Administrative Assistant', '2025-03-10', 'full_time', 2500, 150, 0, 100, 80, 2, 5, 'rejected', ''],
    ['SWD-004', 'Kofi Asante', 'male', '0241000004', '3 Ridge View, Cantonments, Accra', 'Waste Collection Operations', 'Operations Manager', '2023-04-01', 'full_time', 8500, 400, 0, 500, 350, 1, 3, '', 'pending'],
    ['SWD-005', 'Yaw Mensah', 'male', '0241000005', 'Block C, Room 12, Kasoa', 'Waste Collection Operations', 'Senior Garbage Collector', '2023-11-20', 'full_time', 2800, 180, 150, 120, 100, 6, 14, '', ''],
    ['SWD-006', 'Abena Darko', 'female', '0241000006', '21 Market Road, Ashaiman', 'Waste Collection Operations', 'Senior Garbage Collector', '2024-02-14', 'full_time', 2800, 180, 150, 120, 100, 5, 12, '', ''],
    ['SWD-007', 'Kwame Adjei', 'male', '0241000007', '45 Station Street, Madina, Accra', 'Waste Collection Operations', 'Garbage Collector', '2024-09-02', 'full_time', 2200, 150, 120, 80, 70, 8, 15, '', ''],
    ['SWD-008', 'Ama Serwaa', 'female', '0241000008', 'House 6, New Legon, Accra', 'Waste Collection Operations', 'Garbage Collector', '2025-01-20', 'full_time', 2200, 150, 120, 80, 70, 7, 13, '', ''],
    ['SWD-009', 'Kojo Appiah', 'male', '0241000009', '17 Beach Road, Teshie, Accra', 'Waste Collection Operations', 'Garbage Collector', '2025-05-06', 'contract', 2300, 150, 120, 80, 70, 9, 11, '', ''],
    ['SWD-010', 'Adwoa Frimpong', 'female', '0241000010', '11 Finance Loop, East Legon, Accra', 'Finance', 'Finance Officer', '2024-08-19', 'full_time', 6800, 300, 0, 250, 220, 2, 4, '', ''],
    ['SWD-011', 'Nana Yaa Osei', 'female', '0241000011', '9 Cedar Avenue, Spintex, Accra', 'Finance', 'Accountant', '2025-01-06', 'full_time', 6100, 250, 0, 200, 200, 2, 4, '', 'pending'],
    ['SWD-012', 'Kwabena Tetteh', 'male', '0241000012', '28 Lake Side, Tema Community 18', 'Finance', 'Accountant', '2024-05-22', 'full_time', 5900, 250, 0, 200, 190, 3, 5, '', ''],
    ['SWD-013', 'Esi Quaye', 'female', '0241000013', 'Warehouse Lane 4, Tema', 'Inventory and Procurement', 'Inventory Officer', '2023-08-14', 'full_time', 4500, 200, 0, 150, 140, 3, 6, '', ''],
    ['SWD-014', 'Kweku Annan', 'male', '0241000014', '16 Harbour Street, Tema', 'Inventory and Procurement', 'Storekeeper', '2024-10-01', 'contract', 2800, 150, 0, 100, 90, 4, 8, '', ''],
    ['SWD-015', 'Akua Sarpong', 'female', '0241000015', '5 Depot Road, Accra', 'Inventory and Procurement', 'Storekeeper', '2025-02-17', 'full_time', 2700, 150, 0, 100, 90, 3, 7, '', ''],
    ['SWD-016', 'Fiifi Hammond', 'male', '0241000016', '33 Motorway Extension, Accra', 'Fleet and Maintenance', 'Driver', '2023-06-12', 'full_time', 3200, 200, 80, 100, 110, 4, 10, 'approved', ''],
    ['SWD-017', 'Selorm Agbeko', 'male', '0241000017', 'House 8, Community 22, Tema', 'Fleet and Maintenance', 'Driver', '2024-03-25', 'full_time', 3100, 200, 80, 100, 100, 5, 9, '', ''],
    ['SWD-018', 'Linda Nyarko', 'female', '0241000018', '12 Workshop Close, Accra', 'Fleet and Maintenance', 'Fleet Maintenance Officer', '2024-07-08', 'full_time', 4000, 200, 0, 150, 130, 2, 5, '', ''],
    ['SWD-019', 'Maame Esi Coleman', 'female', '0241000019', '7 Reception Street, Accra Central', 'Customer Service', 'Customer Service Officer', '2025-04-14', 'full_time', 3000, 180, 0, 100, 90, 3, 6, '', ''],
    ['SWD-020', 'Joseph Addo', 'male', '0241000020', '41 High Street, Osu, Accra', 'Customer Service', 'Customer Service Officer', '2024-12-02', 'full_time', 2900, 180, 0, 100, 90, 4, 7, '', ''],
];

$historyMonths = ['2026-08', '2026-09', '2026-10', '2026-11'];
$paymentDates = ['2026-08' => '2026-08-28', '2026-09' => '2026-09-28', '2026-10' => '2026-10-28', '2026-11' => '2026-11-27'];
$weekdays = [];
foreach ($historyMonths as $month) {
    $weekdays[$month] = demoWeekdays($month);
}

$createdEmployees = 0;
$existingEmployees = 0;
$skippedReal = 0;
$attendanceInserted = 0;
$payrollInserted = 0;

Model::transaction(function () use (
    $structure, $people, $financeId, $adminId, $historyMonths, $paymentDates, $weekdays,
    &$createdEmployees, &$existingEmployees, &$skippedReal, &$attendanceInserted, &$payrollInserted
) {
    $departmentIds = [];
    foreach ($structure as $department => $titles) {
        $row = Model::fetchOne('SELECT id FROM departments WHERE name = ?', [$department]);
        if (!$row) {
            Model::query('INSERT INTO departments (name) VALUES (?)', [$department]);
            $departmentId = (int) Model::lastInsertId();
        } else {
            $departmentId = (int) $row['id'];
        }
        $departmentIds[$department] = $departmentId;
        foreach ($titles as $title) {
            $position = Model::fetchOne(
                'SELECT id FROM job_positions WHERE department_id = ? AND title = ?',
                [$departmentId, $title]
            );
            if (!$position) {
                Model::query(
                    'INSERT INTO job_positions (department_id, title) VALUES (?, ?)',
                    [$departmentId, $title]
                );
            }
        }
    }

    $positionIds = [];
    foreach (Model::fetchAll('SELECT id, department_id, title FROM job_positions') as $position) {
        $positionIds[$position['department_id'] . '|' . $position['title']] = (int) $position['id'];
    }

    foreach ($people as $index => $item) {
        [$code, $name, $gender, $phone, $address, $department, $title, $employed, $type, $basic, $transport, $field, $bonus, $deduction, $absentRate, $lateRate, $november, $december] = $item;
        $person = [
            'code' => $code,
            'slot' => $index + 1,
            'basic' => $basic,
            'transport' => $transport,
            'field' => $field,
            'bonus' => $bonus,
            'deduction' => $deduction,
            'absent_rate' => $absentRate,
            'late_rate' => $lateRate,
            'november' => $november,
            'december' => $december,
        ];
        $email = strtolower($code) . '@demo.smartwaste.gh';
        $departmentId = $departmentIds[$department];
        $positionId = $positionIds[$departmentId . '|' . $title] ?? 0;
        if ($positionId <= 0) {
            throw new RuntimeException('Missing position ' . $title);
        }

        $existing = Model::fetchOne(
            'SELECT id, is_demo FROM employees WHERE email = ? OR employee_code = ? OR phone = ?',
            [$email, $code, $phone]
        );
        if ($existing && (int) $existing['is_demo'] !== 1) {
            $skippedReal++;
            echo "Skipped {$code}; a non-demo record already uses that identity.\n";
            continue;
        }
        if ($existing) {
            $employeeId = (int) $existing['id'];
            $existingEmployees++;
        } else {
            Model::query(
                'INSERT INTO employees
                 (employee_code, full_name, gender, phone, email, address, department_id, job_position_id,
                  employment_date, employment_type, employment_status, basic_salary, is_demo, created_by, updated_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "active", ?, 1, ?, ?)',
                [$code, $name, $gender, $phone, $email, $address, $departmentId, $positionId, $employed, $type, $basic, $financeId, $financeId]
            );
            $employeeId = (int) Model::lastInsertId();
            $createdEmployees++;
        }

        $haveDays = [];
        foreach (Model::fetchAll('SELECT attendance_date FROM employee_attendance WHERE employee_id = ?', [$employeeId]) as $day) {
            $haveDays[$day['attendance_date']] = true;
        }
        $attendanceRows = [];
        foreach ($weekdays as $days) {
            foreach ($days as $date) {
                if (isset($haveDays[$date])) {
                    continue;
                }
                $roll = demoMix($email . '|' . $date) % 100;
                if ($roll < $person['absent_rate']) {
                    $status = 'absent';
                    $in = null;
                    $out = null;
                    $note = 'DEMONSTRATION DATA · absent';
                } elseif ($roll < $person['absent_rate'] + $person['late_rate']) {
                    $status = 'late';
                    $in = demoTime(8, 20 + (demoMix($email . '|in|' . $date) % 40));
                    $out = demoTime(17, demoMix($email . '|out|' . $date) % 20);
                    $note = 'DEMONSTRATION DATA · late arrival';
                } else {
                    $status = 'present';
                    $in = demoTime(7, 30 + (demoMix($email . '|in|' . $date) % 25));
                    $out = demoTime(16, 30 + (demoMix($email . '|out|' . $date) % 35));
                    $note = 'DEMONSTRATION DATA';
                }
                $attendanceRows[] = [$employeeId, $date, $status, $in, $out, $note, $financeId];
            }
        }
        foreach (array_chunk($attendanceRows, 80) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '(?,?,?,?,?,?,?)'));
            $params = [];
            foreach ($chunk as $row) {
                foreach ($row as $value) {
                    $params[] = $value;
                }
            }
            Model::query(
                'INSERT INTO employee_attendance
                 (employee_id, attendance_date, status, clock_in, clock_out, notes, recorded_by)
                 VALUES ' . $marks,
                $params
            );
            $attendanceInserted += count($chunk);
        }

        $months = array_merge($historyMonths, ['2026-12']);
        foreach ($months as $monthIndex => $month) {
            $found = Model::fetchOne(
                'SELECT id FROM payroll WHERE employee_id = ? AND payroll_month = ?',
                [$employeeId, $month]
            );
            if ($found) {
                continue;
            }
            $pay = demoPay($person, $monthIndex);
            $status = 'paid';
            $submitted = $month . '-25 15:10:00';
            $reason = null;
            if ($month === '2026-11' && $person['november'] === 'rejected') {
                $status = 'rejected';
                $reason = 'DEMONSTRATION DATA: sample rejection so this status can be reviewed. No wages were paid.';
            } elseif ($month === '2026-11' && $person['november'] === 'approved') {
                $status = 'approved';
            } elseif ($month === '2026-12' && $person['december'] === 'pending') {
                $status = 'pending_approval';
            } elseif ($month === '2026-12') {
                $status = 'draft';
                $submitted = null;
            }
            $snapshot = json_encode([
                'basic_salary' => $pay['basic'],
                'allowances' => $pay['allowances'],
                'bonuses' => $pay['bonuses'],
                'gross_salary' => $pay['gross'],
                'deductions' => $pay['deductions'],
                'net_salary' => $pay['net'],
                'formula' => 'Gross = Basic + Allowances + Bonuses; Net = Gross - employee deductions',
                'demonstration' => true,
                'note' => 'Sample amounts entered for a demonstration. Not a statutory PAYE or SSNIT calculation.',
            ]);
            Model::query(
                'INSERT INTO payroll
                 (employee_id, payroll_month, basic_salary, total_allowances, total_bonuses, total_deductions,
                  gross_salary, net_salary, status, prepared_by, submitted_at, calculation_snapshot, rejection_reason, is_demo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
                [$employeeId, $month, $pay['basic'], $pay['allowances'], $pay['bonuses'], $pay['deductions'], $pay['gross'], $pay['net'], $status, $financeId, $submitted, $snapshot, $reason]
            );
            $payrollId = (int) Model::lastInsertId();
            foreach ($pay['lines'] as $line) {
                Model::query(
                    'INSERT INTO payroll_allowances (payroll_id, item_type, label, amount) VALUES (?, ?, ?, ?)',
                    [$payrollId, $line[0], $line[1], $line[2]]
                );
            }
            Model::query(
                'INSERT INTO payroll_deductions
                 (payroll_id, label, amount, source, setting_key, rate_percent, calculation_base, effective_from)
                 VALUES (?, ?, ?, "manual", NULL, NULL, NULL, NULL)',
                [$payrollId, $pay['deduction']['label'], $pay['deduction']['amount']]
            );
            if ($status !== 'draft') {
                Model::query(
                    'INSERT INTO payroll_approvals (payroll_id, action, actor_id, created_at) VALUES (?, "submitted", ?, ?)',
                    [$payrollId, $financeId, $submitted]
                );
            }
            if ($status === 'paid' || $status === 'approved') {
                Model::query(
                    'INSERT INTO payroll_approvals (payroll_id, action, actor_id, created_at) VALUES (?, "approved", ?, ?)',
                    [$payrollId, $adminId, $month . '-26 09:40:00']
                );
            }
            if ($status === 'rejected') {
                Model::query(
                    'INSERT INTO payroll_approvals (payroll_id, action, actor_id, reason, created_at) VALUES (?, "rejected", ?, ?, ?)',
                    [$payrollId, $adminId, $reason, $month . '-26 09:40:00']
                );
            }
            if ($status === 'paid') {
                Model::query(
                    'INSERT INTO payroll_payment_records
                     (payroll_id, amount, payment_date, payment_reference, confirmation_notes, recorded_by)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $payrollId,
                        $pay['net'],
                        $paymentDates[$month],
                        'DEMO-PAY-' . $month . '-' . $code,
                        'DEMONSTRATION DATA. This is not a real salary payment.',
                        $financeId,
                    ]
                );
            }
            $payrollInserted++;
        }
        echo "{$code} {$name}\n";
    }
});

$demoEmployees = (int) Model::fetchOne('SELECT COUNT(*) AS c FROM employees WHERE is_demo = 1')['c'];
$historical = (int) Model::fetchOne(
    "SELECT COUNT(*) AS c FROM payroll pr JOIN employees e ON e.id = pr.employee_id
     WHERE e.is_demo = 1 AND pr.payroll_month IN ('2026-08','2026-09','2026-10','2026-11')"
)['c'];
$decemberPaid = (int) Model::fetchOne(
    "SELECT COUNT(*) AS c FROM payroll pr JOIN employees e ON e.id = pr.employee_id
     WHERE e.is_demo = 1 AND pr.payroll_month = '2026-12' AND pr.status = 'paid'"
)['c'];
$badMath = (int) Model::fetchOne(
    "SELECT COUNT(*) AS c FROM payroll
     WHERE is_demo = 1 AND (
        ABS(gross_salary - (basic_salary + total_allowances + total_bonuses)) > 0.001
        OR ABS(net_salary - (gross_salary - total_deductions)) > 0.001
     )"
)['c'];
$paidWithoutProof = (int) Model::fetchOne(
    "SELECT COUNT(*) AS c FROM payroll pr
     LEFT JOIN payroll_payment_records pay ON pay.payroll_id = pr.id
     WHERE pr.is_demo = 1 AND pr.status = 'paid' AND (pay.id IS NULL OR pay.confirmation_notes NOT LIKE 'DEMONSTRATION DATA%')"
)['c'];
$absentVariety = (int) Model::fetchOne(
    "SELECT COUNT(DISTINCT absent_days) AS c FROM (
        SELECT SUM(status = 'absent') AS absent_days
        FROM employee_attendance a JOIN employees e ON e.id = a.employee_id
        WHERE e.is_demo = 1 GROUP BY a.employee_id
     ) counts"
)['c'];

echo "\nEmployees created this run: {$createdEmployees}\n";
echo "Demo employees already present: {$existingEmployees}\n";
echo "Non-demo records skipped: {$skippedReal}\n";
echo "Attendance rows inserted this run: {$attendanceInserted}\n";
echo "Payroll rows inserted this run: {$payrollInserted}\n";
echo "Demo employees in database: {$demoEmployees}\n";
echo "August-November payroll rows: {$historical}\n";
echo "December rows marked paid: {$decemberPaid}\n";
echo "Rows with incorrect gross or net: {$badMath}\n";
echo "Paid rows without a demonstration payment: {$paidWithoutProof}\n";
echo "Distinct absence totals: {$absentVariety}\n";

if ($demoEmployees < 20 || $historical !== 80 || $decemberPaid !== 0 || $badMath !== 0 || $paidWithoutProof !== 0 || $absentVariety < 2) {
    fwrite(STDERR, "Demonstration data did not meet the expected totals.\n");
    exit(1);
}

echo "Demonstration seed is complete and safe to run again.\n";
