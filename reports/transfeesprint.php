<?php
// Transaction Fees report as a PDF file, built on the server (see report_pdf.php)
// and sent as a download.
require_once __DIR__ . '/transfees_data.php';
transfees_require_access();
require_once __DIR__ . '/report_pdf.php';

$rows = transfees_rows($conn, $_POST);
$d1 = (string)($_POST['date1'] ?? '');
$d2 = (string)($_POST['date2'] ?? '');

$pdf = report_pdf_create('TRANSACTION FEES', 'Period: ' . $d1 . ' - ' . $d2, [
    ['Member No', 24, 'L'],
    ['Name', 40, 'L'],
    ['Surname', 32, 'L'],
    ['Fees Date', 22, 'L'],
    ['Fee For', 52, 'L'],
    ['Details / Comments', 83, 'L'],
    ['Amount', 24, 'R'],
]);

$total = 0.0;
foreach ($rows as $r) {
    $total += (float)$r['Amount'];
    $pdf->row([
        $r['MemberNo'],
        $r['Name'],
        $r['Surname'],
        $r['TransactionDate'],
        transfees_linked_label($r),
        $r['Comments'],
        number_format((float)$r['Amount'], 2),
    ]);
}

if (!$rows) {
    $pdf->note('No transaction fees found for the selected members and period.', 'I', 'L');
} else {
    $pdf->note(count($rows) . ' fees     Total Transaction Fees: E ' . number_format($total, 2));
}

$pdf->Output('D', 'Transaction Fees Report ' . ($d1 ?: date('Y-m-d')) . ' to ' . ($d2 ?: date('Y-m-d')) . '.pdf');
