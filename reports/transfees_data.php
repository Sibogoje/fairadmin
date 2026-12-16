<?php
/**
 * Shared data for the Transaction Fees report (transfees.php): the on-screen
 * table (transhistory.php), the CSV (transfeescsv.php) and the PDF
 * (transfeesprint.php).
 *
 * Each fee row (TransactionTypeID 5) is posted straight after the payment it
 * is charged on, so the member's previous ledger row is that payment. Its
 * Details (e.g. "Ad Hoc Payment") and amount are shown, with the comments
 * that say what the money was for (e.g. "School Fees").
 */
require_once __DIR__ . '/../scripts/bootstrap.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../scripts/connection.php';
require_once __DIR__ . '/../scripts/access_control.php';

if (!function_exists('transfees_require_access')) {
    /** Same access as the report page itself. */
    function transfees_require_access(): void
    {
        if (empty($_SESSION['zid']) || !access_control_is_allowed($_SESSION['role'] ?? '', '/reports/transfees.php')) {
            access_control_forbidden();
        }
    }
}

if (!function_exists('transfees_rows')) {
    /**
     * Fee rows for the posted filters: date1, date2 (Y-m-d) and single[]
     * (member numbers, or "all"). Returns [] when the filters are incomplete.
     */
    function transfees_rows(mysqli $conn, array $post): array
    {
        $d1 = (string)($post['date1'] ?? '');
        $d2 = (string)($post['date2'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d1) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d2)) {
            return [];
        }
        $members = array_values(array_filter(array_map('strval', (array)($post['single'] ?? [])), 'strlen'));
        if (!$members) {
            return [];
        }

        $sql = "SELECT m.MemberNo, m.MemberFirstname AS Name, m.MemberSurname AS Surname,
                       f.TransactionDate, f.Details AS FeeDetails, f.Amount,
                       COALESCE(NULLIF(TRIM(f.Comments), ''), p.Comments, '') AS Comments,
                       p.Details AS LinkedDetails, p.Amount AS LinkedAmount
                FROM tblmemberaccounts f
                JOIN tblmembers m ON m.MemberID = f.memberID
                LEFT JOIN tblmemberaccounts p
                       ON p.accountsID = (SELECT MAX(x.accountsID) FROM tblmemberaccounts x
                                          WHERE x.memberID = f.memberID AND x.accountsID < f.accountsID)
                      AND p.TransactionTypeID IN (3, 4, 9)
                WHERE f.TransactionTypeID = 5
                  AND DATE(f.TransactionDate) BETWEEN ? AND ?";
        $types = 'ss';
        $params = [$d1, $d2];
        if (!in_array('all', $members, true)) {
            $sql .= ' AND m.MemberNo IN (' . implode(',', array_fill(0, count($members), '?')) . ')';
            $types .= str_repeat('s', count($members));
            $params = array_merge($params, $members);
        }
        $sql .= ' ORDER BY f.TransactionDate DESC, f.accountsID DESC';

        $st = $conn->prepare($sql);
        $st->bind_param($types, ...$params);
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        return $rows;
    }
}

if (!function_exists('transfees_linked_label')) {
    /** e.g. "Ad Hoc Payment (1,300.00)", or "" when the payment could not be found. */
    function transfees_linked_label(array $row): string
    {
        if ($row['LinkedDetails'] === null) {
            return '';
        }
        return trim((string)$row['LinkedDetails']) . ' (' . number_format((float)$row['LinkedAmount'], 2) . ')';
    }
}
