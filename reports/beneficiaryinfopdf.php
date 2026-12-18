<?php
// Beneficiary Information report as a PDF file, built on the server
// (see report_pdf.php) and sent as a download.
require_once __DIR__ . '/beneficiaryinfo_data.php';
beneficiaryinfo_require_access();
require_once __DIR__ . '/report_pdf.php';

$filters = beneficiaryinfo_filters($_GET);
$funds = beneficiaryinfo_funds($conn);
$rows = beneficiaryinfo_rows($conn, $filters);

$widths = [20, 30, 36, 45, 22, 40, 24, 36, 24]; // 277 mm
$pdfColumns = [];
foreach (array_keys(beneficiaryinfo_columns()) as $i => $title) {
    $pdfColumns[] = [$title, $widths[$i], 'L'];
}
$pdf = report_pdf_create('BENEFICIARY INFORMATION', beneficiaryinfo_subtitle($filters, $funds), $pdfColumns, 8);

foreach ($rows as $r) {
    $cells = [];
    foreach (beneficiaryinfo_columns() as $key) {
        $cells[] = (string)($r[$key] ?? '');
    }
    $pdf->row($cells);
}

if (!$rows) {
    $pdf->note('No beneficiaries match the selected filters.', 'I', 'L');
} else {
    $pdf->note(count($rows) . ' beneficiaries');
}

$pdf->Output('D', 'Beneficiary Information ' . date('Y-m-d') . '.pdf');
