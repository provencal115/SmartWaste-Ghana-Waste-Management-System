<?php
require_once __DIR__ . '/../includes/Controller.php';

class EmployeeController extends Controller
{
    public function index(): void
    {
        PayrollAccess::require('employees.view');
        $filters = [
            'q' => trim($_GET['q'] ?? ''),
            'department_id' => (int) ($_GET['department_id'] ?? 0),
            'status' => trim($_GET['status'] ?? ''),
        ];
        $employees = EmployeeModel::search($filters);
        $departments = EmployeeModel::departments();
        $canManage = PayrollAccess::allows(Auth::user() ?? [], 'employees.manage');
        $this->view('finance/employees', compact('employees', 'departments', 'filters', 'canManage'));
    }

    public function create(): void
    {
        PayrollAccess::require('employees.manage');
        $employee = null;
        $departments = EmployeeModel::departments(true);
        $positions = EmployeeModel::positions(true);
        $this->view('finance/employee-form', compact('employee', 'departments', 'positions'));
    }

    public function createPost(): void
    {
        $user = PayrollAccess::require('employees.manage');
        $this->validateCsrf();
        $result = EmployeeModel::create($_POST, (int) $user['id']);
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Employee could not be saved.');
            redirect('finance/employees/create');
        }
        logActivity((int) $user['id'], 'employee_created', 'payroll', ['employee_id' => $result['id']]);
        setFlash('success', 'Employee registered.');
        redirect('finance/employees/view', ['id' => $result['id']]);
    }

    public function edit(): void
    {
        PayrollAccess::require('employees.manage');
        $employee = EmployeeModel::find((int) ($_GET['id'] ?? 0));
        if (!$employee) {
            setFlash('error', 'Employee not found.');
            redirect('finance/employees');
        }
        $departments = EmployeeModel::departments(true);
        $positions = EmployeeModel::positions(true);
        $this->view('finance/employee-form', compact('employee', 'departments', 'positions'));
    }

    public function editPost(): void
    {
        $user = PayrollAccess::require('employees.manage');
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $result = EmployeeModel::update($id, $_POST, (int) $user['id']);
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Employee could not be updated.');
            redirect('finance/employees/edit', ['id' => $id]);
        }
        $details = ['employee_id' => $id];
        if (!empty($result['salary_changed'])) {
            $details['previous_salary'] = $result['previous_salary'];
            $details['basic_salary'] = round((float) ($_POST['basic_salary'] ?? 0), 2);
            logActivity((int) $user['id'], 'employee_salary_changed', 'payroll', $details);
        }
        logActivity((int) $user['id'], 'employee_updated', 'payroll', ['employee_id' => $id]);
        setFlash('success', 'Employee details updated.');
        redirect('finance/employees/view', ['id' => $id]);
    }

    public function show(): void
    {
        PayrollAccess::require('employees.view');
        $employee = EmployeeModel::find((int) ($_GET['id'] ?? 0));
        if (!$employee) {
            setFlash('error', 'Employee not found.');
            redirect('finance/employees');
        }
        $attendance = EmployeeModel::attendance(['employee_id' => (int) $employee['id']]);
        $payroll = PayrollModel::tablesReady() ? PayrollModel::list(['employee_id' => (int) $employee['id']]) : [];
        $canManage = PayrollAccess::allows(Auth::user() ?? [], 'employees.manage');
        $this->view('finance/employee-view', compact('employee', 'attendance', 'payroll', 'canManage'));
    }

    public function statusPost(): void
    {
        $user = PayrollAccess::require('employees.manage');
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $status = ($_POST['employment_status'] ?? '') === 'active' ? 'active' : 'inactive';
        if (!EmployeeModel::setStatus($id, $status, (int) $user['id'])) {
            setFlash('error', 'Employee status could not be changed.');
            redirect('finance/employees');
        }
        logActivity((int) $user['id'], 'employee_status_changed', 'payroll', ['employee_id' => $id, 'status' => $status]);
        setFlash('success', $status === 'active' ? 'Employee activated.' : 'Employee deactivated.');
        redirect('finance/employees/view', ['id' => $id]);
    }

    public function departments(): void
    {
        PayrollAccess::require('employees.manage');
        $departments = EmployeeModel::departments();
        $positions = EmployeeModel::positions();
        $this->view('finance/departments', compact('departments', 'positions'));
    }

    public function departmentsPost(): void
    {
        $user = PayrollAccess::require('employees.manage');
        $this->validateCsrf();
        $action = $_POST['action'] ?? '';
        if ($action === 'department') {
            $result = EmployeeModel::saveDepartment((string) ($_POST['name'] ?? ''));
        } elseif ($action === 'position') {
            $result = EmployeeModel::savePosition((int) ($_POST['department_id'] ?? 0), (string) ($_POST['title'] ?? ''));
        } elseif ($action === 'toggle_department') {
            EmployeeModel::setDepartmentActive((int) ($_POST['id'] ?? 0), ($_POST['is_active'] ?? '') === '1');
            $result = ['ok' => true];
        } elseif ($action === 'toggle_position') {
            EmployeeModel::setPositionActive((int) ($_POST['id'] ?? 0), ($_POST['is_active'] ?? '') === '1');
            $result = ['ok' => true];
        } else {
            $result = ['ok' => false, 'error' => 'Unknown action.'];
        }
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Could not save.');
        } else {
            logActivity((int) $user['id'], 'employee_structure_updated', 'payroll', ['action' => $action]);
            setFlash('success', 'Department records updated.');
        }
        redirect('finance/departments');
    }

    public function attendance(): void
    {
        $user = Auth::requireLogin();
        $canRecord = PayrollAccess::allows($user, 'attendance.manage');
        $canView = PayrollAccess::allows($user, 'attendance.view');
        if (!$canRecord && !$canView) {
            PayrollAccess::require('attendance.view');
        }
        $month = preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? $_GET['month'] : '';
        $year = preg_match('/^\d{4}$/', (string) ($_GET['year'] ?? '')) ? $_GET['year'] : '';
        if ($month === '' && $year === '') {
            $month = date('Y-m');
        }
        $filters = [
            'employee_id' => (int) ($_GET['employee_id'] ?? 0),
            'month' => $month,
            'year' => $year,
            'status' => trim($_GET['status'] ?? ''),
        ];
        $rows = EmployeeModel::attendance($filters);
        $summary = EmployeeModel::attendanceSummary($month, $month === '' ? $year : '', (int) $filters['employee_id']);
        $employees = EmployeeModel::search(['status' => 'active']);
        $this->view('finance/attendance', compact('rows', 'summary', 'employees', 'filters', 'canRecord'));
    }

    public function attendancePost(): void
    {
        $user = PayrollAccess::require('attendance.manage');
        $this->validateCsrf();
        $result = EmployeeModel::saveAttendance($_POST, (int) $user['id']);
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Attendance could not be saved.');
        } else {
            logActivity((int) $user['id'], 'attendance_recorded', 'payroll', [
                'employee_id' => (int) ($_POST['employee_id'] ?? 0),
                'date' => $_POST['attendance_date'] ?? '',
                'status' => $_POST['status'] ?? '',
            ]);
            setFlash('success', 'Attendance recorded. Salary was not changed.');
        }
        redirect('finance/attendance', ['month' => substr((string) ($_POST['attendance_date'] ?? date('Y-m-d')), 0, 7)]);
    }
}
