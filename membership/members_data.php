<?php
// JSON rows for the All Beneficiaries page (membership/index.php). The page
// loads this after it has drawn, and the table only renders the rows on screen.
require_once __DIR__ . '/../scripts/bootstrap.php';
session_start();
require_once __DIR__ . '/../scripts/connection.php';
require_once __DIR__ . '/../scripts/access_control.php';

if (empty($_SESSION['zid']) || !access_control_is_allowed($_SESSION['role'] ?? '', '/membership/')) {
    http_response_code(403);
    echo json_encode(['error' => 'You do not have permission to view this list.', 'data' => []]);
    exit;
}
session_write_close(); // do not hold the session lock while the list is sent

$result = $conn->query("SELECT `MemberID`, `MemberNo`, `MemberSurname`, `MemberFirstname`, `Gender`, `DateOfBirth`,
                               `DateAccountOpened`, `Dname`, `ApprovedBenefit`, `NewBalance`, `Terminated`,
                               `DeceasedID`, `NextOfKinID`, `GuardianID`
                        FROM `mbr_list`");

// Compact rows (arrays, not objects) keep the download small.
$data = [];
while ($r = $result->fetch_assoc()) {
    $data[] = [
        $r['MemberID'],
        $r['MemberNo'],
        trim($r['MemberSurname'] . ' ' . $r['MemberFirstname']),
        $r['Gender'],
        $r['DateOfBirth'],
        $r['DateAccountOpened'],
        $r['Dname'],
        $r['ApprovedBenefit'],
        $r['NewBalance'],
        $r['Terminated'],
        $r['DeceasedID'],
        $r['NextOfKinID'],
        $r['GuardianID'],
    ];
}

if (!headers_sent() && !ini_get('zlib.output_compression') && extension_loaded('zlib')) {
    ob_start('ob_gzhandler');
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['data' => $data]);
