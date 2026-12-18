<?php
require_once __DIR__ . '/beneficiaryinfo_data.php';
beneficiaryinfo_require_access();

$filters = beneficiaryinfo_filters($_GET);
$rows = beneficiaryinfo_rows($conn, $filters);
$columns = beneficiaryinfo_columns();

$f = fopen('php://memory', 'w');
fputcsv($f, array_keys($columns));
foreach ($rows as $r) {
    $line = [];
    foreach ($columns as $key) {
        $line[] = (string)($r[$key] ?? '');
    }
    fputcsv($f, $line);
}
fseek($f, 0);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="Beneficiary Information ' . date('Y-m-d') . '.csv";');
fpassthru($f);
exit;
