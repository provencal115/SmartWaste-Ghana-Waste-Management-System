<?php
/**
 * Payroll permissions stored in the existing permissions tables.
 * Finance managers cannot grant these to themselves.
 */
class PayrollAccess
{
    /** @return array<string, array<int, string>> */
    public static function defaults(): array
    {
        return [
            'employees.manage' => ['finance_manager'],
            'employees.view' => ['finance_manager', 'administrator'],
            'attendance.manage' => ['finance_manager'],
            'attendance.view' => ['finance_manager', 'administrator'],
            'payroll.prepare' => ['finance_manager'],
            'payroll.approve' => ['administrator'],
            'payroll.pay' => ['finance_manager'],
            'payroll.view' => ['finance_manager', 'administrator'],
            'payroll.settings' => ['finance_manager'],
        ];
    }

    public static function allows(array $user, string $permission): bool
    {
        $role = (string) ($user['role_name'] ?? '');
        if ($role === '') {
            return false;
        }
        try {
            $defined = Model::fetchOne('SELECT id FROM permissions WHERE name = ?', [$permission]);
            if ($defined) {
                $row = Model::fetchOne(
                    'SELECT 1 AS ok
                     FROM role_permissions rp
                     JOIN roles r ON r.id = rp.role_id
                     JOIN permissions p ON p.id = rp.permission_id
                     WHERE r.name = ? AND p.name = ?
                     LIMIT 1',
                    [$role, $permission]
                );
                return $row !== null;
            }
        } catch (Throwable) {
            // Permissions tables are unavailable; use the built-in role map.
        }

        return in_array($role, self::defaults()[$permission] ?? [], true);
    }

    public static function require(string $permission): array
    {
        $user = Auth::requireLogin();
        if (!self::allows($user, $permission)) {
            setFlash('error', 'Access denied. You do not have permission for that action.');
            $routes = appConfig()['dashboard_routes'] ?? [];
            redirect($routes[$user['role_name']] ?? 'home');
        }
        return $user;
    }
}
