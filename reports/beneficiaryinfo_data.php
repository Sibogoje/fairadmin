<?php
/**
 * Shared data for the Beneficiary Information report (beneficiaryinfo.php)
 * and its CSV (beneficiaryinfocsv.php) and PDF (beneficiaryinfopdf.php).
 *
 * One row per beneficiary: reference (MemberNo), names, the fund of the
 * deceased member they benefit from, the date the account was opened
 * (inception), and the guardian and next of kin with their cell numbers.
 */
require_once __DIR__ . '/../scripts/bootstrap.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../scripts/connection.php';
require_once __DIR__ . '/../scripts/access_control.php';

if (!function_exists('beneficiaryinfo_require_access')) {
    /** Same access as the report page itself. */
    function beneficiaryinfo_require_access(): void
    {
        if (empty($_SESSION['zid']) || !access_control_is_allowed($_SESSION['role'] ?? '', '/reports/beneficiaryinfo.php')) {
            access_control_forbidden();
        }
    }
}

if (!function_exists('beneficiaryinfo_statuses')) {
    function beneficiaryinfo_statuses(): array
    {
        return ['active' => 'Active only', 'terminated' => 'Terminated only', 'all' => 'All beneficiaries'];
    }
}

if (!function_exists('beneficiaryinfo_filters')) {
    /** Cleaned filters from the request: ['status' => active|terminated|all, 'fund' => '' or a fund ID]. */
    function beneficiaryinfo_filters(array $input): array
    {
        $status = (string)($input['status'] ?? 'active');
        if (!array_key_exists($status, beneficiaryinfo_statuses())) {
            $status = 'active';
        }
        $fund = trim((string)($input['fund'] ?? ''));
        return ['status' => $status, 'fund' => $fund === 'all' ? '' : $fund];
    }
}

if (!function_exists('beneficiaryinfo_funds')) {
    /** [RetirementFundID => FundName] for the fund filter. */
    function beneficiaryinfo_funds(mysqli $conn): array
    {
        $funds = [];
        $res = $conn->query("SELECT `RetirementFundID`, `FundName` FROM `tblretirementfunds` ORDER BY `FundName`");
        while ($f = $res->fetch_assoc()) {
            $funds[(string)$f['RetirementFundID']] = (string)$f['FundName'];
        }
        return $funds;
    }
}

if (!function_exists('beneficiaryinfo_rows')) {
    function beneficiaryinfo_rows(mysqli $conn, array $filters): array
    {
        // TRIM: several names and fund names were captured with stray spaces.
        $sql = "SELECT TRIM(m.MemberNo) AS MemberNo, TRIM(m.MemberSurname) AS Surname, TRIM(m.MemberFirstname) AS Name,
                       TRIM(f.FundName) AS FundName, m.DateAccountOpened AS InceptionDate,
                       TRIM(CONCAT_WS(' ', TRIM(g.GuardianFirstNames), TRIM(g.GuardianSurname))) AS Guardian,
                       TRIM(g.GuardianCell) AS GuardianCell,
                       TRIM(CONCAT_WS(' ', TRIM(k.KinFirstNames), TRIM(k.KinSurname))) AS NextOfKin,
                       TRIM(k.KinCell) AS KinCell,
                       m.`Terminated`
                FROM tblmembers m
                LEFT JOIN tbldeceased d ON d.DeceasedID = m.DeceasedID
                LEFT JOIN tblretirementfunds f ON f.RetirementFundID = d.RetirementFundID
                LEFT JOIN tblguardians g ON g.GuardianID = m.GuardianID
                LEFT JOIN tblnextofkin k ON k.NextOfKinID = m.NextOfKinID
                WHERE 1 = 1";
        $types = '';
        $params = [];
        if ($filters['status'] === 'active') {
            $sql .= " AND m.`Terminated` = '0'";
        } elseif ($filters['status'] === 'terminated') {
            $sql .= " AND m.`Terminated` = '1'";
        }
        if ($filters['fund'] !== '') {
            $sql .= ' AND d.RetirementFundID = ?';
            $types .= 's';
            $params[] = $filters['fund'];
        }
        $sql .= ' ORDER BY Surname, Name, MemberNo';

        $st = $conn->prepare($sql);
        if ($params) {
            $st->bind_param($types, ...$params);
        }
        $st->execute();
        $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
        $st->close();
        return $rows;
    }
}

if (!function_exists('beneficiaryinfo_columns')) {
    /** Column title => row key, in report order. */
    function beneficiaryinfo_columns(): array
    {
        return [
            'Ref' => 'MemberNo',
            'Surname' => 'Surname',
            'Name' => 'Name',
            'Fund Name' => 'FundName',
            'Inception Date' => 'InceptionDate',
            'Guardian' => 'Guardian',
            'Guardian Cell' => 'GuardianCell',
            'Next of Kin' => 'NextOfKin',
            'Next of Kin Cell' => 'KinCell',
        ];
    }
}

if (!function_exists('beneficiaryinfo_subtitle')) {
    /** e.g. "Active only - All funds" */
    function beneficiaryinfo_subtitle(array $filters, array $funds): string
    {
        $fund = $filters['fund'] === '' ? 'All funds' : ($funds[$filters['fund']] ?? 'Fund ' . $filters['fund']);
        return beneficiaryinfo_statuses()[$filters['status']] . ' - ' . $fund;
    }
}
