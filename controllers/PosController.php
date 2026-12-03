<?php
require_once __DIR__ . '/../includes/Controller.php';

class PosController extends Controller
{
    public function dashboard(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator']);
        $filters = $this->filters();
        if ($filters['preset'] === '' && $filters['from'] === '' && $filters['to'] === '') {
            $filters['preset'] = 'today';
        }
        $stats = PosModel::dashboard($filters);
        $this->view('pos/dashboard', compact('stats', 'filters', 'user'));
    }

    public function office(): void
    {
        $this->requireRole(['finance_manager', 'administrator']);
        $this->saleScreen('office');
    }

    public function officePost(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator']);
        $this->validateCsrf();
        $this->completeSale($user, 'office', null);
    }

    public function field(): void
    {
        $user = $this->requireRole(['collector']);
        if (PosModel::setting('field_pos_enabled', '1') !== '1') {
            setFlash('error', 'Field POS is turned off.');
            redirect('collector/dashboard');
        }
        $this->saleScreen('field');
    }

    public function fieldPost(): void
    {
        $user = $this->requireRole(['collector']);
        $this->validateCsrf();
        if (PosModel::setting('field_pos_enabled', '1') !== '1') {
            setFlash('error', 'Field POS is turned off.');
            redirect('collector/dashboard');
        }
        $collector = Model::fetchOne('SELECT id FROM collectors WHERE user_id = ?', [(int) $user['id']]);
        $this->completeSale($user, 'field', $collector ? (int) $collector['id'] : null);
    }

    public function transactions(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator', 'collector']);
        $filters = $this->filters();
        $onlyStaff = $user['role_name'] === 'collector' ? (int) $user['id'] : null;
        $transactions = PosModel::list($filters, $onlyStaff);
        $staff = $user['role_name'] === 'collector' ? [] : PosModel::staffOptions();
        $this->view('pos/transactions', compact('transactions', 'filters', 'staff', 'user'));
    }

    public function show(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator', 'collector']);
        $transaction = $this->visibleTransaction($user, (int) ($_GET['id'] ?? 0));
        $canVerify = in_array($user['role_name'], ['finance_manager', 'administrator'], true);
        $this->view('pos/transaction', compact('transaction', 'canVerify', 'user'));
    }

    public function receipt(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator', 'collector']);
        $transaction = $this->visibleTransaction($user, (int) ($_GET['id'] ?? 0));
        $html = PosReceiptService::renderHtml($transaction);
        $this->view('pos/receipt', compact('transaction', 'html'));
    }

    public function receiptPdf(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator', 'collector']);
        $transaction = $this->visibleTransaction($user, (int) ($_GET['id'] ?? 0));
        PosReceiptService::streamPdf($transaction);
        exit;
    }

    public function verifyPost(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator']);
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $result = PosModel::verify($id, (int) $user['id'], (string) ($_POST['decision'] ?? ''), (string) ($_POST['reason'] ?? ''));
        setFlash($result['ok'] ? 'success' : 'error', $result['ok']
            ? (($_POST['decision'] ?? '') === 'rejected' ? 'Transaction rejected. It is not treated as paid.' : 'Transaction verified and the resident balance was updated.')
            : ($result['error'] ?? 'Verification failed.'));
        redirect('pos/transaction', ['id' => $id]);
    }

    public function refundPost(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator']);
        $this->validateCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $result = PosModel::refund($id, (int) $user['id'], (string) ($_POST['reason'] ?? ''));
        setFlash($result['ok'] ? 'success' : 'error', $result['ok']
            ? 'Reversal recorded. The original transaction was not deleted.'
            : ($result['error'] ?? 'Reversal failed.'));
        redirect('pos/transaction', ['id' => $id]);
    }

    public function reconcile(): void
    {
        $this->requireRole(['finance_manager', 'administrator']);
        $records = PosModel::reconciliations();
        $this->view('pos/reconcile', compact('records'));
    }

    public function reconcilePost(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator']);
        $this->validateCsrf();
        $result = PosModel::reconcile(
            (string) ($_POST['reconciliation_date'] ?? ''),
            (string) ($_POST['location'] ?? 'all'),
            (float) ($_POST['opening_cash'] ?? 0),
            (float) ($_POST['actual_cash'] ?? 0),
            (string) ($_POST['notes'] ?? ''),
            (int) $user['id']
        );
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Reconciliation could not be saved.');
        } else {
            setFlash('success', 'Reconciliation saved. Expected closing cash is ' . formatCurrencyPlain((float) $result['expected']) . '. Difference ' . formatCurrencyPlain((float) $result['difference']) . '.');
        }
        redirect('pos/reconcile');
    }

    public function reports(): void
    {
        $this->requireRole(['finance_manager', 'administrator']);
        $filters = $this->filters();
        $report = PosModel::report($filters);
        $this->view('pos/reports', compact('report', 'filters'));
    }

    public function reportsCsv(): void
    {
        $this->requireRole(['finance_manager', 'administrator']);
        $report = PosModel::report($this->filters());
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="pos-report.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Receipt', 'Date', 'Customer', 'Staff', 'Location', 'Method', 'Applied', 'Status']);
        foreach ($report['rows'] as $row) {
            fputcsv($out, [
                $row['receipt_number'],
                $row['created_at'],
                trim($row['resident_first'] . ' ' . $row['resident_last']),
                trim($row['staff_first'] . ' ' . $row['staff_last']),
                $row['location'],
                $row['payment_method'],
                $row['amount_applied'],
                $row['status'],
            ]);
        }
        fclose($out);
        exit;
    }

    public function reportsPdf(): void
    {
        $this->requireRole(['finance_manager', 'administrator']);
        $report = PosModel::report($this->filters());
        $html = '<h1>WASTE-PRO SERVICES</h1><h2>POS sales report</h2><p>Confirmed net after reversals: ' . formatCurrencyHtml((float) $report['net']) . '</p><table width="100%" cellspacing="0" cellpadding="6"><tr><th align="left">Receipt</th><th align="left">Status</th><th align="right">Applied</th></tr>';
        foreach ($report['rows'] as $row) {
            if ($row['status'] !== 'completed' && $row['status'] !== 'refunded') {
                continue;
            }
            $html .= '<tr><td>' . e($row['receipt_number']) . '</td><td>' . e($row['status']) . '</td><td align="right">' . formatCurrencyHtml((float) $row['amount_applied']) . '</td></tr>';
        }
        $html .= '</table>';
        if (!class_exists(\Dompdf\Dompdf::class)) {
            sendUtf8HtmlHeaders();
            echo $html;
            return;
        }
        $dompdf = dompdfInstance();
        $dompdf->loadHtml(pdfSafeHtml($html), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('pos-report.pdf', ['Attachment' => true]);
        exit;
    }

    public function catalog(): void
    {
        $this->requireRole(['finance_manager', 'administrator']);
        $items = PosModel::catalog(false);
        $this->view('pos/catalog', compact('items'));
    }

    public function catalogPost(): void
    {
        $user = $this->requireRole(['finance_manager', 'administrator']);
        $this->validateCsrf();
        $result = PosModel::saveCatalogItem((string) ($_POST['name'] ?? ''), (string) ($_POST['description'] ?? ''), (float) ($_POST['unit_price'] ?? 0), (int) $user['id']);
        setFlash($result['ok'] ? 'success' : 'error', $result['ok'] ? 'Catalogue item saved.' : ($result['error'] ?? 'Could not save the item.'));
        redirect('pos/catalog');
    }

    public function settings(): void
    {
        $this->requireRole(['administrator']);
        $allowDiscount = PosModel::setting('allow_discount', '1') === '1';
        $fieldEnabled = PosModel::setting('field_pos_enabled', '1') === '1';
        $this->view('pos/settings', compact('allowDiscount', 'fieldEnabled'));
    }

    public function settingsPost(): void
    {
        $user = $this->requireRole(['administrator']);
        $this->validateCsrf();
        PosModel::setSetting('allow_discount', !empty($_POST['allow_discount']) ? '1' : '0', (int) $user['id']);
        PosModel::setSetting('field_pos_enabled', !empty($_POST['field_pos_enabled']) ? '1' : '0', (int) $user['id']);
        logActivity((int) $user['id'], 'pos_settings_updated', 'pos');
        setFlash('success', 'POS settings saved.');
        redirect('pos/settings');
    }

    public function audit(): void
    {
        $this->requireRole(['finance_manager', 'administrator']);
        $logs = PosModel::auditLog();
        $this->view('pos/audit', compact('logs'));
    }

    private function saleScreen(string $location): void
    {
        $query = trim($_GET['q'] ?? '');
        $residentId = (int) ($_GET['resident_id'] ?? 0);
        $results = $query !== '' ? PosModel::searchResidents($query) : [];
        $resident = $residentId > 0 ? PosModel::residentProfile($residentId) : null;
        $catalog = PosModel::catalog(true);
        $allowDiscount = $location === 'office' && PosModel::setting('allow_discount', '1') === '1';
        $formKey = bin2hex(random_bytes(16));
        $this->view($location === 'field' ? 'pos/field' : 'pos/office', compact('query', 'results', 'resident', 'catalog', 'allowDiscount', 'formKey', 'location'));
    }

    private function completeSale(array $user, string $location, ?int $collectorId): void
    {
        $items = [];
        foreach ($_POST['qty'] ?? [] as $id => $qty) {
            $items[] = ['id' => (int) $id, 'qty' => (float) $qty];
        }
        $result = PosModel::checkout([
            'resident_id' => (int) ($_POST['resident_id'] ?? 0),
            'location' => $location,
            'staff_user_id' => (int) $user['id'],
            'collector_id' => $collectorId,
            'sale_type' => (string) ($_POST['sale_type'] ?? 'balance'),
            'items' => $items,
            'balance_amount' => (float) ($_POST['balance_amount'] ?? 0),
            'discount' => (float) ($_POST['discount'] ?? 0),
            'allow_discount' => $location === 'office' && PosModel::setting('allow_discount', '1') === '1',
            'payment_method' => (string) ($_POST['payment_method'] ?? ''),
            'amount_received' => (float) ($_POST['amount_received'] ?? 0),
            'momo_provider' => (string) ($_POST['momo_provider'] ?? ''),
            'payment_reference' => (string) ($_POST['payment_reference'] ?? ''),
            'payer_phone' => (string) ($_POST['payer_phone'] ?? ''),
            'bank_name' => (string) ($_POST['bank_name'] ?? ''),
            'idempotency_key' => (string) ($_POST['idempotency_key'] ?? ''),
            'notes' => (string) ($_POST['notes'] ?? ''),
        ]);
        if (!$result['ok']) {
            setFlash('error', $result['error'] ?? 'Sale could not be saved.');
            redirect($location === 'field' ? 'pos/field' : 'pos/office', ['resident_id' => (int) ($_POST['resident_id'] ?? 0)]);
        }
        $id = (int) $result['id'];
        if (!empty($_FILES['proof']['tmp_name'])) {
            $payment = PosModel::find($id);
            $upload = savePaymentEvidenceUpload((int) ($payment['payment_id'] ?? $id), $_FILES['proof']);
            if ($upload['ok']) {
                PosModel::attachProof($id, $upload['path']);
            }
        }
        setFlash('success', !empty($result['duplicate'])
            ? 'This sale was already recorded. The original receipt is shown.'
            : 'Transaction recorded. Open the receipt to confirm its payment status.');
        redirect('pos/receipt', ['id' => $id]);
    }

    private function visibleTransaction(array $user, int $id): array
    {
        $transaction = PosModel::find($id);
        if (!$transaction || ($user['role_name'] === 'collector' && (int) $transaction['staff_user_id'] !== (int) $user['id'])) {
            setFlash('error', 'Transaction not found.');
            redirect($user['role_name'] === 'collector' ? 'pos/transactions' : 'pos/dashboard');
        }
        return $transaction;
    }

    private function filters(): array
    {
        return [
            'preset' => (string) ($_GET['preset'] ?? ''),
            'from' => (string) ($_GET['from'] ?? ''),
            'to' => (string) ($_GET['to'] ?? ''),
            'location' => (string) ($_GET['location'] ?? ''),
            'method' => (string) ($_GET['method'] ?? ''),
            'status' => (string) ($_GET['status'] ?? ''),
            'staff_id' => (int) ($_GET['staff_id'] ?? 0),
        ];
    }
}
