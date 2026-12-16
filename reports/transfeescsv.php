<?php
require_once __DIR__ . '/transfees_data.php';
transfees_require_access();

$rows = transfees_rows($conn, $_POST);

$f = fopen('php://memory', 'w');
fputcsv($f, ['MemberNo', 'Name', 'Surname', 'Transactiondate', 'Fee For', 'Payment Amount', 'Details / Comments', 'Fee Details', 'Fee Amount']);
foreach ($rows as $r) {
    fputcsv($f, [
        $r['MemberNo'], $r['Name'], $r['Surname'], $r['TransactionDate'],
        $r['LinkedDetails'] ?? '', $r['LinkedAmount'] ?? '',
        $r['Comments'], $r['FeeDetails'], $r['Amount'],
    ]);
}
fseek($f, 0);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="Transaction Fees Report ' . date('Y-m-d') . '.csv";');
fpassthru($f);
exit;
