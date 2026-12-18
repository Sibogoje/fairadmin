<?php

if (!function_exists('access_control_known_roles')) {
    function access_control_known_roles()
    {
        return ['admin', 'Operations', 'clerk', 'Accounts', 'Reports'];
    }
}

if (!function_exists('access_control_default_deny_roles')) {
    function access_control_default_deny_roles()
    {
        return ['Reports'];
    }
}

if (!function_exists('access_control_normalize_role')) {
    function access_control_normalize_role($role)
    {
        $role = strtolower(trim((string)$role));
        $map = [
            'admin' => 'admin',
            'operations' => 'Operations',
            'clerk' => 'clerk',
            'accounts' => 'Accounts',
            'reports' => 'Reports',
        ];

        return $map[$role] ?? trim((string)$role);
    }
}

if (!function_exists('access_control_permission_definitions')) {
    function access_control_permission_definitions()
    {
        return [
            'reports_member_statement' => [
                'label' => 'Reports: Member Statement',
                'patterns' => [
                    '#/membership/profileaccount\.php$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk', 'Reports'],
            ],
            'beneficiary_core' => [
                'label' => 'Beneficiary: Core Pages',
                'patterns' => [
                    '#/membership/(new\.php|benlist\.php|dnew\.php|deceased\.php|newfile\.php)$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk'],
            ],
            // View-only lists, split out of the core groups so the Reports Viewer can see them.
            'reports_all_members' => [
                'label' => 'Reports: All Members',
                'patterns' => [
                    '#/membership/?$#',
                    '#/membership/index\.php$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk', 'Reports'],
            ],
            'fund_core' => [
                'label' => 'Fund: Core Pages',
                'patterns' => [
                    '#/(fund/fnew\.php|fund/?|fund/enew\.php|fund/employers\.php)$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk'],
            ],
            'reports_fund' => [
                'label' => 'Reports: Fund Assets & Funds Summary',
                'patterns' => [
                    '#/(fund/assets\.php|fund/fundsummary\.php)$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk', 'Reports'],
            ],
            'files_module' => [
                'label' => 'Files Module',
                'patterns' => [
                    '#/(files\.php|viewfiles\.php)$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk'],
            ],
            'reports_core' => [
                'label' => 'Reports: Core Statements',
                'patterns' => [
                    '#/(membership/profile\.php|membership/membersummary\.php|reports/beneficiaries\.php|membership/existence\.php|membership/membermove\.php)$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk', 'Reports'],
            ],
            'reports_beneficiary_info' => [
                'label' => 'Reports: Beneficiary Information',
                'patterns' => [
                    '#/reports/beneficiaryinfo\.php$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk', 'Reports'],
            ],
            'transactions_client_requests' => [
                'label' => 'Transactions: Client Requests',
                'patterns' => [
                    '#/transactions/clientr\.php$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk'],
            ],
            'transactions_ops' => [
                'label' => 'Transactions: Operations',
                'patterns' => [
                    '#/(transactions/adhoc\.php|transactions/additionalcapital\.php|transactions/terminate\.php)$#',
                ],
                'default_roles' => ['admin', 'Operations'],
            ],
            'reports_ops' => [
                'label' => 'Reports: Operations',
                'patterns' => [
                    '#/(membership/consolsummary\.php|reports/funds\.php|reports/initialfees\.php|reports/payments\.php|reports/balances\.php|reports/deceased\.php)$#',
                ],
                'default_roles' => ['admin', 'Operations', 'Reports'],
            ],
            'transactions_accounts' => [
                'label' => 'Transactions: Accounts',
                'patterns' => [
                    '#/(transactions/interest\.php|transactions/monthlyfees\.php)$#',
                ],
                'default_roles' => ['admin', 'Accounts'],
            ],
            'reports_accounts' => [
                'label' => 'Reports: Accounts',
                'patterns' => [
                    '#/(fund/fundfeesreport\.php|reports/scheduledreport\.php)$#',
                ],
                'default_roles' => ['admin', 'Accounts', 'Reports'],
            ],
            'reports_cross_role' => [
                'label' => 'Reports: Cross Role',
                'patterns' => [
                    '#/(reports/transfees\.php|reports/termination\.php|reports/capitalintroductionreport\.php|reports/adhocreport\.php)$#',
                ],
                'default_roles' => ['admin', 'Operations', 'Accounts', 'Reports'],
            ],
            'admin_only_core' => [
                'label' => 'Admin Only: Core',
                'patterns' => [
                    '#/(membership/pending\.php|transactions/scheduled\.php|transactions/othertransactions\.php)$#',
                ],
                'default_roles' => ['admin'],
            ],
            'admin_only_reports' => [
                'label' => 'Reports: Admin & Reports Viewer',
                'patterns' => [
                    '#/(reports/employers\.php|reports/otherreport\.php|reports/interestreport\.php|reports/monthlyfeesreport\.php)$#',
                ],
                'default_roles' => ['admin', 'Reports'],
            ],
            'admin_only_settings' => [
                'label' => 'Admin Only: Settings & Users',
                'patterns' => [
                    '#/(settings/banks\.php|settings/post\.php|users/transaction\.php|users/fees\.php|users/local2\.php|users/access_control_manager\.php)$#',
                ],
                'default_roles' => ['admin'],
            ],
            'admin_only_audit' => [
                'label' => 'Admin Only: Audit Trail',
                'patterns' => [
                    '#/audit_log\.php$#',
                ],
                'default_roles' => ['admin'],
            ],
            'admin_only_system_fix' => [
                'label' => 'Maintenance: System Fix',
                'patterns' => [
                    '#/system_fix\.php$#',
                    '#/system_fix_print\.php$#',
                ],
                'default_roles' => ['admin'],
            ],
            'transactions_adjustment' => [
                'label' => 'Transactions: Adjustment',
                'patterns' => [
                    '#/transactions/adjustment\.php$#',
                ],
                'default_roles' => ['admin', 'Operations', 'clerk', 'Accounts'],
            ],
        ];
    }
}

if (!function_exists('access_control_rules_file')) {
    function access_control_rules_file()
    {
        return __DIR__ . '/access_rules.json';
    }
}

if (!function_exists('access_control_role_in')) {
    function access_control_role_in($role, array $allowedRoles)
    {
        $normalizedRole = access_control_normalize_role($role);
        $normalizedAllowed = array_map('access_control_normalize_role', $allowedRoles);
        return in_array($normalizedRole, $normalizedAllowed, true);
    }
}

if (!function_exists('access_control_route_path')) {
    function access_control_route_path()
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
        if (!is_string($path)) {
            return '/';
        }

        $path = preg_replace('#/+#', '/', $path);
        return strtolower($path ?: '/');
    }
}

if (!function_exists('access_control_matches')) {
    function access_control_matches($routePath, array $patterns)
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $routePath)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('access_control_normalize_route')) {
    function access_control_normalize_route($routePath)
    {
        $routePath = strtolower((string)$routePath);
        $routePath = preg_replace('#/+#', '/', $routePath);
        $routePath = preg_replace('#/fix/#', '/', $routePath, 1);
        $routePath = preg_replace('#/index\.php$#', '/', $routePath);
        return $routePath;
    }
}

if (!function_exists('access_control_load_overrides')) {
    function access_control_load_overrides()
    {
        $file = access_control_rules_file();
        if (!is_file($file)) {
            return [];
        }

        $raw = @file_get_contents($file);
        if ($raw === false) {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !isset($decoded['permissions']) || !is_array($decoded['permissions'])) {
            return [];
        }

        $knownRoles = access_control_known_roles();
        $definitions = access_control_permission_definitions();
        $sanitized = [];

        foreach ($decoded['permissions'] as $key => $roles) {
            if (!isset($definitions[$key]) || !is_array($roles)) {
                continue;
            }

            $allowed = [];
            foreach ($roles as $role) {
                $normalizedRole = access_control_normalize_role($role);
                if (in_array($normalizedRole, $knownRoles, true) && !in_array($normalizedRole, $allowed, true)) {
                    $allowed[] = $normalizedRole;
                }
            }

            $sanitized[$key] = $allowed;
        }

        return $sanitized;
    }
}

if (!function_exists('access_control_effective_role_map')) {
    function access_control_effective_role_map()
    {
        $definitions = access_control_permission_definitions();
        $overrides = access_control_load_overrides();

        $effective = [];
        foreach ($definitions as $key => $definition) {
            $effective[$key] = isset($overrides[$key])
                ? $overrides[$key]
                : $definition['default_roles'];
        }

        return $effective;
    }
}

if (!function_exists('access_control_save_overrides')) {
    function access_control_save_overrides(array $overrideMap, $updatedBy = '')
    {
        $definitions = access_control_permission_definitions();
        $knownRoles = access_control_known_roles();
        $clean = [];

        foreach ($definitions as $key => $definition) {
            $submittedRoles = $overrideMap[$key] ?? [];
            if (!is_array($submittedRoles)) {
                $submittedRoles = [];
            }

            $roles = [];
            foreach ($submittedRoles as $role) {
                $normalizedRole = access_control_normalize_role($role);
                if (in_array($normalizedRole, $knownRoles, true) && !in_array($normalizedRole, $roles, true)) {
                    $roles[] = $normalizedRole;
                }
            }

            $clean[$key] = $roles;
        }

        $payload = [
            'updated_at' => date('c'),
            'updated_by' => (string)$updatedBy,
            'permissions' => $clean,
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return [false, 'Failed to encode access rules.'];
        }

        $result = @file_put_contents(access_control_rules_file(), $json . PHP_EOL, LOCK_EX);
        if ($result === false) {
            return [false, 'Unable to write access rules file. Check file permissions for scripts/access_rules.json.'];
        }

        return [true, 'Access rules updated successfully.'];
    }
}

if (!function_exists('access_control_is_allowed')) {
    function access_control_is_allowed($role, $routePath)
    {
        $routePath = access_control_normalize_route($routePath);

        if (preg_match('#/dash\.php$#', $routePath)) {
            return !access_control_role_in($role, access_control_default_deny_roles());
        }

        $definitions = access_control_permission_definitions();
        $effectiveRoles = access_control_effective_role_map();

        foreach ($definitions as $key => $definition) {
            if (access_control_matches($routePath, $definition['patterns'])) {
                $allowedRoles = $effectiveRoles[$key] ?? $definition['default_roles'];
                return access_control_role_in($role, $allowedRoles);
            }
        }

        return !access_control_role_in($role, access_control_default_deny_roles());
    }
}

if (!function_exists('access_control_matching_permission_key')) {
    function access_control_matching_permission_key($routePath)
    {
        $routePath = access_control_normalize_route($routePath);
        $definitions = access_control_permission_definitions();

        foreach ($definitions as $key => $definition) {
            if (access_control_matches($routePath, $definition['patterns'])) {
                return $key;
            }
        }

        return null;
    }
}

if (!function_exists('access_control_can_show_menu_item')) {
    function access_control_can_show_menu_item($role, $routePath)
    {
        $routePath = access_control_normalize_route($routePath);

        if (preg_match('#/dash\.php$#', $routePath)) {
            return !access_control_role_in($role, access_control_default_deny_roles());
        }

        $permissionKey = access_control_matching_permission_key($routePath);
        if ($permissionKey === null) {
            return false;
        }

        $definitions = access_control_permission_definitions();
        $effectiveRoles = access_control_effective_role_map();
        $allowedRoles = $effectiveRoles[$permissionKey] ?? ($definitions[$permissionKey]['default_roles'] ?? []);

        return access_control_role_in($role, $allowedRoles);
    }
}

if (!function_exists('access_control_require_endpoint')) {
    /**
     * Guard for action endpoints called by AJAX/forms from another page
     * (e.g. Transactions/adhocprocess.php called from Transactions/adhoc.php).
     *
     * The caller must call session_start() first. Access is granted when the
     * user is logged in and allowed on at least one of the pages that call this
     * endpoint, so it follows the same rules as the Access Control Manager.
     *
     * The session lock is released once the idle check in scripts/connection.php
     * has run (or straight away if the connection is already loaded).
     * On failure, responds in the JSON shape the calling pages already alert on.
     */
    function access_control_require_endpoint(array $parentRoutes)
    {
        $loggedIn = isset($_SESSION['zid']) && !empty($_SESSION['user']);
        $role = $_SESSION['role'] ?? '';

        $allowed = false;
        if ($loggedIn) {
            foreach ($parentRoutes as $route) {
                if (access_control_is_allowed($role, $route)) {
                    $allowed = true;
                    break;
                }
            }
        }

        if ($allowed) {
            // Keep the session open until scripts/connection.php has run the idle
            // check (session_guard.php), which then releases the lock. If the
            // connection is already loaded, release it now.
            $GLOBALS['session_guard_release_lock'] = true;
            if (isset($GLOBALS['conn']) && session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $message = $loggedIn
            ? 'You do not have permission to perform this action.'
            : 'Your session has expired. Please log in again.';

        error_log(sprintf(
            'Endpoint access denied: route=%s user=%s role=%s ip=%s',
            access_control_route_path(),
            $loggedIn ? (string)$_SESSION['user'] : '(not logged in)',
            (string)$role,
            $_SERVER['REMOTE_ADDR'] ?? ''
        ));

        // No JSON content-type: callers JSON.parse() the raw text themselves.
        echo json_encode([
            'statusCode' => 201,
            'datas' => $message,
            'error' => $message,
            'rerror' => $message,
            'retrieveerror' => $message,
        ]);
        exit;
    }
}

if (!function_exists('access_control_forbidden')) {
    function access_control_forbidden()
    {
        http_response_code(403);
        $home = access_control_is_allowed($_SESSION['role'] ?? '', '/dash.php')
            ? app_url('dash.php')
            : app_url('membership/profileaccount.php');
        echo '<!doctype html><html><head><meta charset="utf-8"><title>Access denied</title></head><body style="font-family:Arial,sans-serif;padding:24px;"><h2>Access denied</h2><p>You do not have permission to access this page.</p><p><a href="' . htmlspecialchars($home) . '">Return to your home page</a></p></body></html>';
        exit;
    }
}
