<?php
/**
 * Employee payslip HTML and PDF. Access is checked before this is called.
 */
class PayslipService
{
    public static function renderHtml(array $payroll, bool $includeLogo = true): string
    {
        $config = appConfig();
        $company = [
            'name' => $config['name'] ?? 'SmartWaste Ghana',
            'address' => 'Accra, Greater Accra, Ghana',
        ];
        $logo = $includeLogo && function_exists('siteLogo') ? siteLogo() : '';
        $snapshot = json_decode((string) ($payroll['calculation_snapshot'] ?? ''), true) ?: [];
        $reference = $snapshot['reference_contributions'] ?? [];
        ob_start();
        require dirname(__DIR__) . '/views/partials/payslip-document.php';
        return (string) ob_get_clean();
    }

    public static function streamPdf(array $payroll): void
    {
        $filename = 'payslip-' . ($payroll['employee_code'] ?? 'employee') . '-' . ($payroll['payroll_month'] ?? 'period') . '.pdf';
        $includeLogo = extension_loaded('gd');
        $html = pdfSafeHtml(self::renderHtml($payroll, $includeLogo));
        if (!class_exists(\Dompdf\Dompdf::class)) {
            sendUtf8HtmlHeaders();
            echo $html;
            return;
        }
        $dompdf = dompdfInstance();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream($filename, ['Attachment' => true]);
    }
}
