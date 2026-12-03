<?php
class PosReceiptService
{
    public static function renderHtml(array $transaction, bool $includeLogo = true): string
    {
        $company = [
            'organisation' => 'WASTE-PRO SERVICES',
            'name' => appConfig()['name'] ?? 'SmartWaste Ghana',
        ];
        $logo = $includeLogo && function_exists('siteLogo') ? siteLogo() : '';
        ob_start();
        require dirname(__DIR__) . '/views/partials/pos-receipt.php';
        return (string) ob_get_clean();
    }

    public static function streamPdf(array $transaction): void
    {
        $html = pdfSafeHtml(self::renderHtml($transaction, extension_loaded('gd')));
        $filename = $transaction['receipt_number'] . '.pdf';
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
