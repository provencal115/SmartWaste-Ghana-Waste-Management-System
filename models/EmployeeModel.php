<?php
require_once __DIR__ . '/../includes/Model.php';

class EmployeeModel extends Model
{
    public static function tablesReady(): bool
    {
        try {
            return self::fetchOne("SHOW TABLES LIKE 'employees'") !== null;
        } catch (Throwable) {
            return false;
        }
    }

    public static function employmentTypes(): array
    {
        return [
            'full_time' => 'Full time',
            'part_time' => 'Part time',
            'contract' => 'Contract',
            'temporary' => 'Temporary',
        ];
    }

    public static function genders(): array
    {
        return ['female' => 'Female', 'male' => 'Male', 'other' => 'Other'];
    }

    public static function departments(bool $activeOnly = false): array
    {
        $sql = 'SELECT * FROM departments';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        return self::fetchAll($sql . ' ORDER BY name');
    }

    public static function positions(bool $activeOnly = false, ?int $departmentId = null): array
    {
        $sql = 'SELECT p.*, d.name AS department_name
                FROM job_positions p
                JOIN departments d ON d.id = p.department_id
                WHERE 1 = 1';
        $params = [];
        if ($activeOnly) {
            $sql .= ' AND p.is_active = 1 AND d.is_active = 1';
        }
        if ($departmentId) {
            $sql .= ' AND p.department_id = ?';
            $params[] = $departmentId;
        }
        return self::fetchAll($sql . ' ORDER BY d.name, p.title', $params);
    }

    public static function saveDepartment(string $name): array
    {
        $name = trim($name);
        if ($name === '' || strlen($name) > 100) {
            return ['ok' => false, 'error' => 'Enter a department name.'];
        }
        $exists = self::fetchOne('SELECT id FROM departments WHERE name = ?', [$name]);
        if ($exists) {
            return ['ok' => false, 'error' => 'That department already exists.'];
        }
        self::query('INSERT INTO departments (name) VALUES (?)', [$name]);
        return ['ok' => true, 'id' => (int) self::lastInsertId()];
    }

    public static function savePosition(int $departmentId, string $title): array
    {
        $title = trim($title);
        if ($departmentId <= 0 || $title === '' || strlen($title) > 120) {
            return ['ok' => false, 'error' => 'Choose a department and enter a job title.'];
        }
        $department = self::fetchOne('SELECT id FROM departments WHERE id = ?', [$departmentId]);
        if (!$department) {
            return ['ok' => false, 'error' => 'Department not found.'];
        }
        $exists = self::fetchOne(
            'SELECT id FROM job_positions WHERE department_id = ? AND title = ?',
            [$departmentId, $title]
        );
        if ($exists) {
            return ['ok' => false, 'error' => 'That job title already exists in the department.'];
        }
        self::query('INSERT INTO job_positions (department_id, title) VALUES (?, ?)', [$departmentId, $title]);
        return ['ok' => true, 'id' => (int) self::lastInsertId()];
    }

    public static function setDepartmentActive(int $id, bool $active): void
    {
        self::query('UPDATE departments SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    }

    public static function setPositionActive(int $id, bool $active): void
    {
        self::query('UPDATE job_positions SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $id]);
    }

    public static function search(array $filters = []): array
    {
        $sql = 'SELECT e.*, d.name AS department_name, p.title AS job_title
                FROM employees e
                JOIN departments d ON d.id = e.department_id
                JOIN job_positions p ON p.id = e.job_position_id
                WHERE 1 = 1';
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $sql .= ' AND (e.full_name LIKE ? OR e.employee_code LIKE ? OR e.phone LIKE ? OR e.email LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (!empty($filters['department_id'])) {
            $sql .= ' AND e.department_id = ?';
            $params[] = (int) $filters['department_id'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['active', 'inactive'], true)) {
            $sql .= ' AND e.employment_status = ?';
            $params[] = $filters['status'];
        }
        return self::fetchAll($sql . ' ORDER BY e.full_name', $params);
    }

    public static function find(int $id): ?array
    {
        return self::fetchOne(
            'SELECT e.*, d.name AS department_name, p.title AS job_title
             FROM employees e
             JOIN departments d ON d.id = e.department_id
             JOIN job_positions p ON p.id = e.job_position_id
             WHERE e.id = ?',
            [$id]
        );
    }

    /** @return array{ok: bool, id?: int, error?: string} */
    public static function create(array $input, int $userId): array
    {
        $errors = self::validate($input, null);
        if ($errors) {
            return ['ok' => false, 'error' => implode(' ', $errors)];
        }
        try {
            $id = self::transaction(function () use ($input, $userId) {
                self::query(
                    'INSERT INTO employees
                     (employee_code, full_name, gender, phone, email, address, department_id, job_position_id,
                      employment_date, employment_type, employment_status, basic_salary, created_by, updated_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        'TMP-' . bin2hex(random_bytes(4)),
                        $input['full_name'],
                        $input['gender'],
                        $input['phone'],
                        $input['email'],
                        $input['address'],
                        $input['department_id'],
                        $input['job_position_id'],
                        $input['employment_date'],
                        $input['employment_type'],
                        $input['employment_status'],
                        $input['basic_salary'],
                        $userId,
                        $userId,
                    ]
                );
                $id = (int) self::lastInsertId();
                $code = 'EMP-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
                self::query('UPDATE employees SET employee_code = ? WHERE id = ?', [$code, $id]);
                return $id;
            });
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => self::duplicateMessage($e)];
        }
        return ['ok' => true, 'id' => $id];
    }

    /** @return array{ok: bool, error?: string, salary_changed?: bool} */
    public static function update(int $id, array $input, int $userId): array
    {
        $current = self::find($id);
        if (!$current) {
            return ['ok' => false, 'error' => 'Employee not found.'];
        }
        $errors = self::validate($input, $id);
        if ($errors) {
            return ['ok' => false, 'error' => implode(' ', $errors)];
        }
        try {
            self::query(
                'UPDATE employees
                 SET full_name = ?, gender = ?, phone = ?, email = ?, address = ?, department_id = ?,
                     job_position_id = ?, employment_date = ?, employment_type = ?, employment_status = ?,
                     basic_salary = ?, updated_by = ?
                 WHERE id = ?',
                [
                    $input['full_name'],
                    $input['gender'],
                    $input['phone'],
                    $input['email'],
                    $input['address'],
                    $input['department_id'],
                    $input['job_position_id'],
                    $input['employment_date'],
                    $input['employment_type'],
                    $input['employment_status'],
                    $input['basic_salary'],
                    $userId,
                    $id,
                ]
            );
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => self::duplicateMessage($e)];
        }
        return [
            'ok' => true,
            'salary_changed' => abs((float) $current['basic_salary'] - (float) $input['basic_salary']) > 0.001,
            'previous_salary' => (float) $current['basic_salary'],
        ];
    }

    public static function setStatus(int $id, string $status, int $userId): bool
    {
        if (!in_array($status, ['active', 'inactive'], true)) {
            return false;
        }
        return self::execute(
            'UPDATE employees SET employment_status = ?, updated_by = ? WHERE id = ?',
            [$status, $userId, $id]
        );
    }

    public static function attendance(array $filters = []): array
    {
        $sql = 'SELECT a.*, e.full_name, e.employee_code, d.name AS department_name
                FROM employee_attendance a
                JOIN employees e ON e.id = a.employee_id
                JOIN departments d ON d.id = e.department_id
                WHERE 1 = 1';
        $params = [];
        if (!empty($filters['employee_id'])) {
            $sql .= ' AND a.employee_id = ?';
            $params[] = (int) $filters['employee_id'];
        }
        if (!empty($filters['month']) && preg_match('/^\d{4}-\d{2}$/', (string) $filters['month'])) {
            $sql .= ' AND DATE_FORMAT(a.attendance_date, "%Y-%m") = ?';
            $params[] = $filters['month'];
        } elseif (!empty($filters['year']) && preg_match('/^\d{4}$/', (string) $filters['year'])) {
            $sql .= ' AND YEAR(a.attendance_date) = ?';
            $params[] = $filters['year'];
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['present', 'absent', 'late'], true)) {
            $sql .= ' AND a.status = ?';
            $params[] = $filters['status'];
        }
        return self::fetchAll($sql . ' ORDER BY a.attendance_date DESC, e.full_name', $params);
    }

    public static function attendanceSummary(string $month, string $year = '', int $employeeId = 0): array
    {
        $params = [];
        $join = '';
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $join = ' AND DATE_FORMAT(a.attendance_date, "%Y-%m") = ?';
            $params[] = $month;
        } elseif (preg_match('/^\d{4}$/', $year)) {
            $join = ' AND YEAR(a.attendance_date) = ?';
            $params[] = $year;
        } else {
            $month = date('Y-m');
            $join = ' AND DATE_FORMAT(a.attendance_date, "%Y-%m") = ?';
            $params[] = $month;
        }
        $employeeSql = '';
        if ($employeeId > 0) {
            $employeeSql = ' AND e.id = ?';
            $params[] = $employeeId;
        }
        return self::fetchAll(
            'SELECT e.id, e.employee_code, e.full_name, d.name AS department_name,
                    SUM(a.status = "present") AS present_days,
                    SUM(a.status = "absent") AS absent_days,
                    SUM(a.status = "late") AS late_days,
                    COUNT(a.id) AS recorded_days
             FROM employees e
             JOIN departments d ON d.id = e.department_id
             LEFT JOIN employee_attendance a
               ON a.employee_id = e.id' . $join . '
             WHERE 1 = 1' . $employeeSql . '
             GROUP BY e.id, e.employee_code, e.full_name, d.name
             ORDER BY e.full_name',
            $params
        );
    }

    /** @return array{month: string, present: int, absent: int, late: int, recorded: int} */
    public static function attendanceHeadline(): array
    {
        $empty = ['month' => '', 'present' => 0, 'absent' => 0, 'late' => 0, 'recorded' => 0];
        if (!self::tablesReady()) {
            return $empty;
        }
        $latest = self::fetchOne('SELECT DATE_FORMAT(MAX(attendance_date), "%Y-%m") AS month FROM employee_attendance');
        $month = (string) ($latest['month'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            return $empty;
        }
        $row = self::fetchOne(
            'SELECT
                SUM(status = "present") AS present_days,
                SUM(status = "absent") AS absent_days,
                SUM(status = "late") AS late_days,
                COUNT(*) AS recorded_days
             FROM employee_attendance
             WHERE DATE_FORMAT(attendance_date, "%Y-%m") = ?',
            [$month]
        );
        return [
            'month' => $month,
            'present' => (int) ($row['present_days'] ?? 0),
            'absent' => (int) ($row['absent_days'] ?? 0),
            'late' => (int) ($row['late_days'] ?? 0),
            'recorded' => (int) ($row['recorded_days'] ?? 0),
        ];
    }

    /** @return array{ok: bool, error?: string} */
    public static function saveAttendance(array $input, int $userId): array
    {
        $employeeId = (int) ($input['employee_id'] ?? 0);
        $date = (string) ($input['attendance_date'] ?? '');
        $status = (string) ($input['status'] ?? '');
        $clockIn = self::timeOrNull($input['clock_in'] ?? null);
        $clockOut = self::timeOrNull($input['clock_out'] ?? null);
        $notes = trim((string) ($input['notes'] ?? ''));
        if ($notes === '') {
            $notes = null;
        }
        if (!self::find($employeeId)) {
            return ['ok' => false, 'error' => 'Employee not found.'];
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return ['ok' => false, 'error' => 'Enter a valid attendance date.'];
        }
        if (!in_array($status, ['present', 'absent', 'late'], true)) {
            return ['ok' => false, 'error' => 'Choose present, absent, or late.'];
        }
        if ($clockIn && $clockOut && $clockOut <= $clockIn) {
            return ['ok' => false, 'error' => 'Clock-out must be later than clock-in.'];
        }
        if ($notes !== null && strlen($notes) > 255) {
            return ['ok' => false, 'error' => 'Notes are too long.'];
        }
        self::query(
            'INSERT INTO employee_attendance
             (employee_id, attendance_date, status, clock_in, clock_out, notes, recorded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                status = VALUES(status), clock_in = VALUES(clock_in), clock_out = VALUES(clock_out),
                notes = VALUES(notes), recorded_by = VALUES(recorded_by)',
            [$employeeId, $date, $status, $clockIn, $clockOut, $notes, $userId]
        );
        return ['ok' => true];
    }

    /** @return array<int, string> */
    public static function validate(array &$input, ?int $ignoreId): array
    {
        $errors = [];
        $input['full_name'] = trim((string) ($input['full_name'] ?? ''));
        $input['gender'] = (string) ($input['gender'] ?? '');
        $input['phone'] = preg_replace('/\s+/', '', trim((string) ($input['phone'] ?? ''))) ?? '';
        $email = trim((string) ($input['email'] ?? ''));
        $input['email'] = $email === '' ? null : strtolower($email);
        $input['address'] = trim((string) ($input['address'] ?? ''));
        $input['department_id'] = (int) ($input['department_id'] ?? 0);
        $input['job_position_id'] = (int) ($input['job_position_id'] ?? 0);
        $input['employment_date'] = (string) ($input['employment_date'] ?? '');
        $input['employment_type'] = (string) ($input['employment_type'] ?? '');
        $input['employment_status'] = (string) ($input['employment_status'] ?? 'active');
        $input['basic_salary'] = round((float) ($input['basic_salary'] ?? -1), 2);

        if ($input['full_name'] === '' || strlen($input['full_name']) > 150) {
            $errors[] = 'Enter the employee full name.';
        }
        if (!isset(self::genders()[$input['gender']])) {
            $errors[] = 'Select a gender.';
        }
        if (!preg_match('/^\+?[0-9]{10,15}$/', $input['phone'])) {
            $errors[] = 'Enter a valid phone number.';
        }
        if ($input['email'] !== null && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address or leave it blank.';
        }
        if ($input['address'] === '') {
            $errors[] = 'Enter the residential address.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['employment_date'])) {
            $errors[] = 'Enter a valid employment date.';
        }
        if (!isset(self::employmentTypes()[$input['employment_type']])) {
            $errors[] = 'Select an employment type.';
        }
        if (!in_array($input['employment_status'], ['active', 'inactive'], true)) {
            $errors[] = 'Select an employment status.';
        }
        if ($input['basic_salary'] < 0) {
            $errors[] = 'Basic salary cannot be negative.';
        }
        $position = self::fetchOne(
            'SELECT id FROM job_positions WHERE id = ? AND department_id = ?',
            [$input['job_position_id'], $input['department_id']]
        );
        if (!$position) {
            $errors[] = 'Select a job title that belongs to the chosen department.';
        }
        if ($input['email'] !== null) {
            $dup = self::fetchOne(
                'SELECT id FROM employees WHERE email = ? AND id <> ?',
                [$input['email'], $ignoreId ?? 0]
            );
            if ($dup) {
                $errors[] = 'An employee with this email already exists.';
            }
        }
        $dupPhone = self::fetchOne(
            'SELECT id FROM employees WHERE phone = ? AND id <> ?',
            [$input['phone'], $ignoreId ?? 0]
        );
        if ($dupPhone) {
            $errors[] = 'An employee with this phone number already exists.';
        }
        return $errors;
    }

    private static function timeOrNull(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value)) {
            return null;
        }
        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    private static function duplicateMessage(Throwable $e): string
    {
        $message = $e->getMessage();
        if (str_contains($message, 'uq_employees_email')) {
            return 'An employee with this email already exists.';
        }
        if (str_contains($message, 'uq_employees_phone')) {
            return 'An employee with this phone number already exists.';
        }
        return 'The employee record could not be saved.';
    }
}
