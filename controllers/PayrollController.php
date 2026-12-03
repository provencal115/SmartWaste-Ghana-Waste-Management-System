<?php
require_once __DIR__ . '/../includes/Controller.php';

class PayrollController extends Controller
{
    public function index(): void
    {
        PayrollAccess::require('payroll.view');
        $filters = [
            'status' => trim($_GET['status'] ?? ''),
            'month' => trim($_GET['month'] ?? ''),
        ];
        $payrolls = PayrollModel::list($filters);
        $user = Auth::user();
        $canPrepare = PayrollAccess::allows($user, 'payroll.prepare');
        $canApprove = PayrollAccess::allows($user, 'payroll.approve');
        $this->view('finance/payroll', compact('payrolls', 'filters', 'canPrepare', 'canApprove'));
    }

    public function create(): void
    {
        PayrollAccess::require('payroll.prepare');
        $employees = EmployeeModel::search(['status' => 'active']);
        $this->view('finance/payroll-create', compact('employees'));
    }

    public function createPost(): void
    {
        $user = PayrollAccess::require('payroll.prepare');
        $this->validateCsrf();
        $result = PayrollModel::createDraft((int) ($_POST['employee_id'] ?? 0), (string) ($_POST['payroll_month'] ?? ''), (int) $user['id']);
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Payroll could not be created.');
            redirect('finance/payroll/create');
        }
        logActivity((int) $user['id'], 'payroll_created', 'payroll', ['payroll_id' => $result['id']]);
        setFlash('success', 'Draft payroll created. Add allowances and deductions before submitting it.');
        redirect('finance/payroll/edit', ['id' => $result['id']]);
    }

    public function edit(): void
    {
        PayrollAccess::require('payroll.prepare');
        $payroll = $this->editablePayroll((int) ($_GET['id'] ?? 0));
        $rules = PayrollModel::applicableRules($payroll['payroll_month']);
        $this->view('finance/payroll-form', compact('payroll', 'rules'));
    }

    public function editPost(): void
    {
        $user = PayrollAccess::require('payroll.prepare');
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $earnings = $this->pairedRows($_POST['earn_label'] ?? [], $_POST['earn_amount'] ?? [], $_POST['earn_type'] ?? []);
        $manual = $this->pairedRows($_POST['deduct_label'] ?? [], $_POST['deduct_amount'] ?? []);
        $ruleIds = array_map('intval', $_POST['rule_ids'] ?? []);
        $result = PayrollModel::saveComponents($id, $earnings, $manual, $ruleIds, (int) $user['id']);
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Payroll could not be saved.');
            redirect('finance/payroll/edit', ['id' => $id]);
        }
        logActivity((int) $user['id'], 'payroll_saved', 'payroll', ['payroll_id' => $id]);
        setFlash('success', 'Payroll amounts saved.');
        redirect('finance/payroll/view', ['id' => $id]);
    }

    public function show(): void
    {
        $user = PayrollAccess::require('payroll.view');
        $payroll = PayrollModel::find((int) ($_GET['id'] ?? 0));
        if (!$payroll) {
            setFlash('error', 'Payroll record not found.');
            redirect('finance/payroll');
        }
        $canPrepare = PayrollAccess::allows($user, 'payroll.prepare');
        $canApprove = PayrollAccess::allows($user, 'payroll.approve');
        $canPay = PayrollAccess::allows($user, 'payroll.pay');
        $selfApproval = PayrollModel::allowSelfApproval();
        $this->view('finance/payroll-view', compact('payroll', 'canPrepare', 'canApprove', 'canPay', 'selfApproval'));
    }

    public function submitPost(): void
    {
        $user = PayrollAccess::require('payroll.prepare');
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $result = PayrollModel::submit($id, (int) $user['id']);
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Payroll could not be submitted.');
        } else {
            logActivity((int) $user['id'], 'payroll_submitted', 'payroll', ['payroll_id' => $id]);
            setFlash('success', 'Payroll submitted for approval. It is not paid yet.');
        }
        redirect('finance/payroll/view', ['id' => $id]);
    }

    public function decidePost(): void
    {
        $user = PayrollAccess::require('payroll.approve');
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $action = ($_POST['decision'] ?? '') === 'approved' ? 'approved' : 'rejected';
        $result = PayrollModel::decide($id, (int) $user['id'], $action, (string) ($_POST['reason'] ?? ''));
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'The payroll decision could not be saved.');
        } else {
            logActivity((int) $user['id'], $action === 'approved' ? 'payroll_approved' : 'payroll_rejected', 'payroll', [
                'payroll_id' => $id,
                'reason' => trim((string) ($_POST['reason'] ?? '')),
            ]);
            setFlash('success', $action === 'approved' ? 'Payroll approved. It can now be paid after confirmation.' : 'Payroll rejected.');
        }
        redirect('finance/payroll/view', ['id' => $id]);
    }

    public function payPost(): void
    {
        $user = PayrollAccess::require('payroll.pay');
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $result = PayrollModel::recordPayment(
            $id,
            (int) $user['id'],
            (string) ($_POST['payment_date'] ?? ''),
            (string) ($_POST['payment_reference'] ?? ''),
            (string) ($_POST['confirmation_notes'] ?? ''),
            (float) ($_POST['amount'] ?? 0)
        );
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Payment could not be recorded.');
        } else {
            logActivity((int) $user['id'], 'payroll_paid', 'payroll', [
                'payroll_id' => $id,
                'reference' => trim((string) ($_POST['payment_reference'] ?? '')),
            ]);
            setFlash('success', 'Salary payment recorded and the payroll is marked paid.');
        }
        redirect('finance/payroll/view', ['id' => $id]);
    }

    public function payslips(): void
    {
        PayrollAccess::require('payroll.view');
        $payrolls = PayrollModel::list(['month' => trim($_GET['month'] ?? '')]);
        $this->view('finance/payslips', compact('payrolls'));
    }

    public function payslip(): void
    {
        PayrollAccess::require('payroll.view');
        $payroll = $this->payslipRecord((int) ($_GET['id'] ?? 0));
        $html = PayslipService::renderHtml($payroll);
        $this->view('finance/payslip', compact('payroll', 'html'));
    }

    public function payslipPdf(): void
    {
        PayrollAccess::require('payroll.view');
        $payroll = $this->payslipRecord((int) ($_GET['id'] ?? 0));
        PayslipService::streamPdf($payroll);
        exit;
    }

    public function reports(): void
    {
        PayrollAccess::require('payroll.view');
        $filters = [
            'month' => preg_match('/^\d{4}-\d{2}$/', (string) ($_GET['month'] ?? '')) ? $_GET['month'] : '',
            'year' => preg_match('/^\d{4}$/', (string) ($_GET['year'] ?? '')) ? $_GET['year'] : '',
            'employee_id' => (int) ($_GET['employee_id'] ?? 0),
        ];
        if ($filters['month'] === '' && $filters['year'] === '' && !isset($_GET['month']) && !isset($_GET['year'])) {
            $filters['year'] = date('Y');
        }
        $report = PayrollModel::report($filters);
        $employees = EmployeeModel::search([]);
        $this->view('finance/salary-reports', compact('report', 'employees'));
    }

    public function settings(): void
    {
        PayrollAccess::require('payroll.settings');
        $settings = PayrollModel::deductionSettings();
        $this->view('finance/salary-settings', compact('settings'));
    }

    public function settingsPost(): void
    {
        $user = PayrollAccess::require('payroll.settings');
        $this->validateCsrf();
        $result = PayrollModel::saveDeductionSetting((int) ($_POST['id'] ?? 0), $_POST, (int) $user['id']);
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Setting could not be saved.');
        } else {
            logActivity((int) $user['id'], 'payroll_rate_updated', 'payroll', [
                'setting_id' => (int) ($_POST['id'] ?? 0),
                'rate_percent' => $_POST['rate_percent'] ?? null,
                'effective_from' => $_POST['effective_from'] ?? null,
            ]);
            setFlash('success', 'Deduction configuration saved. Existing payroll records are unchanged.');
        }
        redirect('finance/salary-settings');
    }

    public function approvals(): void
    {
        PayrollAccess::require('payroll.approve');
        $payrolls = PayrollModel::list(['status' => 'pending_approval']);
        $this->view('admin/payroll-approvals', compact('payrolls'));
    }

    public function access(): void
    {
        $this->requireRole(['administrator']);
        $permissions = PayrollModel::permissionsMatrix();
        $selfApproval = PayrollModel::allowSelfApproval();
        $this->view('admin/payroll-access', compact('permissions', 'selfApproval'));
    }

    public function accessPost(): void
    {
        $user = $this->requireRole(['administrator']);
        $this->validateCsrf();
        if (($_POST['action'] ?? '') === 'self_approval') {
            PayrollModel::setSelfApproval(!empty($_POST['allow_self_approval']), (int) $user['id']);
            logActivity((int) $user['id'], 'payroll_self_approval_updated', 'payroll', [
                'allowed' => !empty($_POST['allow_self_approval']),
            ]);
            setFlash('success', 'Payroll approval policy updated.');
            redirect('admin/access-payroll');
        }
        PayrollModel::savePermissionGrants($_POST['grant'] ?? [], (int) $user['id']);
        setFlash('success', 'Payroll access permissions updated.');
        redirect('admin/access-payroll');
    }

    private function editablePayroll(int $id): array
    {
        $payroll = PayrollModel::find($id);
        if (!$payroll || !in_array($payroll['status'], ['draft', 'rejected'], true)) {
            setFlash('error', 'That payroll record cannot be edited.');
            redirect('finance/payroll');
        }
        return $payroll;
    }

    private function payslipRecord(int $id): array
    {
        $payroll = PayrollModel::find($id);
        if (!$payroll) {
            setFlash('error', 'Payslip not found.');
            redirect('finance/payslips');
        }
        return $payroll;
    }

    /** @param array<int, string> $labels @param array<int, string> $amounts @return array<int, array<string, mixed>> */
    private function pairedRows(array $labels, array $amounts, array $types = []): array
    {
        $rows = [];
        foreach ($labels as $index => $label) {
            $rows[] = [
                'label' => $label,
                'amount' => $amounts[$index] ?? 0,
                'type' => $types[$index] ?? 'allowance',
            ];
        }
        return $rows;
    }
}
