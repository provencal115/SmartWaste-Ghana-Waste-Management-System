<?php
require_once __DIR__ . '/../includes/Model.php';

class UserModel extends Model
{
    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public static function findByEmail(string $email): ?array
    {
        return self::fetchOne(
            'SELECT u.*, r.name AS role_name
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE LOWER(TRIM(u.email)) = ?',
            [self::normalizeEmail($email)]
        );
    }

    /**
     * True only when the email belongs to a completed account in `users`.
     * Contact message emails (contact_messages table) never count as registered.
     */
    public static function isRegisteredEmail(string $email): bool
    {
        $normalized = self::normalizeEmail($email);
        if ($normalized === '') {
            return false;
        }

        $row = self::fetchOne(
            'SELECT u.id
             FROM users u
             LEFT JOIN residents res ON res.user_id = u.id
             WHERE LOWER(TRIM(u.email)) = ?
               AND (
                    u.is_active = 1
                    OR COALESCE(res.registration_confirmed, 0) = 1
                    OR u.role_id != (SELECT id FROM roles WHERE name = \'resident\' LIMIT 1)
               )
             LIMIT 1',
            [$normalized]
        );

        return $row !== null;
    }

    /** Resident signup started but never confirmed on the review step. */
    public static function findPendingRegistration(string $email): ?array
    {
        return self::fetchOne(
            'SELECT u.*
             FROM users u
             JOIN roles r ON r.id = u.role_id AND r.name = \'resident\'
             LEFT JOIN residents res ON res.user_id = u.id
             WHERE LOWER(TRIM(u.email)) = ?
               AND u.is_active = 0
               AND COALESCE(res.registration_confirmed, 0) = 0
             LIMIT 1',
            [self::normalizeEmail($email)]
        );
    }

    public static function deletePendingRegistration(int $userId): void
    {
        self::query('DELETE FROM users WHERE id = ? AND is_active = 0', [$userId]);
    }

    public static function findById(int $id): ?array
    {
        return self::fetchOne(
            'SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.id = ?',
            [$id]
        );
    }

    public static function create(array $data): int
    {
        self::query(
            'INSERT INTO users (role_id, email, password_hash, first_name, last_name, phone, verification_token, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 0)',
            [$data['role_id'], $data['email'], $data['password_hash'], $data['first_name'], $data['last_name'], $data['phone'] ?? null, $data['verification_token'] ?? null]
        );
        return (int) self::lastInsertId();
    }

    public static function activate(int $userId): void
    {
        self::query('UPDATE users SET is_active = 1, email_verified = 1 WHERE id = ?', [$userId]);
    }

    public static function all(?string $role = null): array
    {
        $lockFields = self::hasLockoutSupport()
            ? 'u.failed_login_attempts, u.locked_until, u.last_failed_login,'
            : '0 AS failed_login_attempts, NULL AS locked_until, NULL AS last_failed_login,';
        $sql = "SELECT u.id, u.email, u.first_name, u.last_name, u.phone, u.is_active, u.last_login,
                {$lockFields}
                u.welcome_email_status, u.welcome_email_sent_at, r.name AS role_name
                FROM users u JOIN roles r ON u.role_id = r.id";
        if ($role) {
            return self::fetchAll($sql . ' WHERE r.name = ? ORDER BY u.created_at DESC', [$role]);
        }
        return self::fetchAll($sql . ' ORDER BY u.created_at DESC');
    }

    public static function setWelcomeEmailStatus(int $userId, string $status): void
    {
        if (!in_array($status, ['pending', 'sent', 'failed'], true)) {
            return;
        }
        $sentAt = $status === 'sent' ? date('Y-m-d H:i:s') : null;
        try {
            self::query(
                'UPDATE users SET welcome_email_status = ?, welcome_email_sent_at = COALESCE(?, welcome_email_sent_at) WHERE id = ?',
                [$status, $sentAt, $userId]
            );
        } catch (Throwable) {
            // Column may not exist before migration
        }
    }

    public static function setResetToken(string $email, string $token): void
    {
        self::query('UPDATE users SET reset_token = ?, reset_token_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE email = ?', [$token, $email]);
    }

    public static function resetPassword(string $token, string $hash): bool
    {
        return self::execute('UPDATE users SET password_hash = ?, reset_token = NULL, reset_token_expires = NULL WHERE reset_token = ? AND reset_token_expires > NOW()', [$hash, $token]);
    }

    public static function updateAvatar(int $userId, string $avatarPath): bool
    {
        try {
            return self::execute('UPDATE users SET avatar_url = ? WHERE id = ?', [$avatarPath, $userId]);
        } catch (Throwable) {
            return false;
        }
    }

    public static function updateName(int $userId, string $firstName, string $lastName): bool
    {
        return self::execute(
            'UPDATE users SET first_name = ?, last_name = ? WHERE id = ?',
            [$firstName, $lastName, $userId]
        );
    }

    public static function updatePasswordHash(int $userId, string $passwordHash): bool
    {
        return self::execute(
            'UPDATE users SET password_hash = ? WHERE id = ?',
            [$passwordHash, $userId]
        );
    }

    public static function hasLockoutSupport(): bool
    {
        static $ok = null;
        if ($ok !== null) {
            return $ok;
        }
        try {
            $row = self::fetchOne("SHOW COLUMNS FROM users LIKE 'locked_until'");
            $ok = $row !== null;
        } catch (Throwable) {
            $ok = false;
        }

        return $ok;
    }

    public static function clearExpiredLock(int $userId): void
    {
        if (!self::hasLockoutSupport()) {
            return;
        }
        self::query(
            'UPDATE users SET locked_until = NULL, failed_login_attempts = 0
             WHERE id = ? AND locked_until IS NOT NULL AND locked_until <= NOW()',
            [$userId]
        );
    }

    /** @param array<string, mixed> $user */
    public static function isLocked(array $user): bool
    {
        if (!self::hasLockoutSupport()) {
            return false;
        }
        $until = $user['locked_until'] ?? null;
        if (!$until) {
            return false;
        }

        return strtotime((string) $until) > time();
    }

    /**
     * Accounts whose lockout has not expired. Uses the same locked_until check as isLocked().
     *
     * @return array<int, array<string, mixed>>
     */
    public static function currentlyLocked(): array
    {
        if (!self::hasLockoutSupport()) {
            return [];
        }

        $rows = self::fetchAll(
            'SELECT u.id, u.email, u.first_name, u.last_name, u.is_active,
                    u.failed_login_attempts, u.locked_until, u.last_failed_login,
                    r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.locked_until IS NOT NULL
             ORDER BY u.locked_until ASC'
        );

        return array_values(array_filter($rows, [self::class, 'isLocked']));
    }

    /**
     * @return array{remaining: int, locked: bool, attempts: int}
     */
    public static function registerFailedLogin(int $userId): array
    {
        if (!self::hasLockoutSupport()) {
            return ['remaining' => 0, 'locked' => false, 'attempts' => 0];
        }

        $cfg = appConfig()['login_lockout'] ?? [];
        $maxAttempts = max(1, (int) ($cfg['max_attempts'] ?? 3));
        $lockMinutes = max(1, (int) ($cfg['lockout_minutes'] ?? 15));

        self::query(
            'UPDATE users SET failed_login_attempts = failed_login_attempts + 1, last_failed_login = NOW() WHERE id = ?',
            [$userId]
        );

        $user = self::findById($userId);
        $attempts = (int) ($user['failed_login_attempts'] ?? 0);
        $locked = false;

        if ($attempts >= $maxAttempts) {
            self::query(
                'UPDATE users SET locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?',
                [$lockMinutes, $userId]
            );
            $locked = true;
            $user = self::findById($userId);
            logActivity($userId, 'account_locked', 'auth', [
                'locked_until' => $user['locked_until'] ?? null,
                'attempts'       => $attempts,
            ]);
        }

        $remaining = max(0, $maxAttempts - $attempts);

        return ['remaining' => $remaining, 'locked' => $locked, 'attempts' => $attempts];
    }

    public static function resetLoginAttempts(int $userId): void
    {
        if (!self::hasLockoutSupport()) {
            return;
        }
        self::query(
            'UPDATE users SET failed_login_attempts = 0, locked_until = NULL, last_failed_login = NULL WHERE id = ?',
            [$userId]
        );
    }

    public static function unlockAccount(int $userId, ?int $adminUserId = null): bool
    {
        if (!self::hasLockoutSupport()) {
            return false;
        }
        $ok = self::execute(
            'UPDATE users SET failed_login_attempts = 0, locked_until = NULL, last_failed_login = NULL WHERE id = ?',
            [$userId]
        );
        if ($ok) {
            logActivity($adminUserId, 'account_unlocked', 'admin', [
                'user_id' => $userId,
                'unlocked_by' => $adminUserId,
                'unlocked_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return $ok;
    }

    public static function hasRecoverySupport(): bool
    {
        static $ok = null;
        if ($ok !== null) {
            return $ok;
        }
        try {
            $row = self::fetchOne("SHOW COLUMNS FROM users LIKE 'admin_recovery_pin_hash'");
            $ok = $row !== null;
        } catch (Throwable) {
            $ok = false;
        }

        return $ok;
    }

    /** Cryptographically secure six-digit PIN. The plain value is never stored. */
    public static function generateRecoveryPin(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function saveRecoveryPin(int $userId, string $pin): bool
    {
        if (!self::hasRecoverySupport() || !preg_match('/^\d{6}$/', $pin)) {
            return false;
        }
        $user = self::findById($userId);
        if (!$user || ($user['role_name'] ?? '') !== 'administrator') {
            return false;
        }

        return self::execute(
            'UPDATE users
             SET admin_recovery_pin_hash = ?, admin_recovery_attempts = 0,
                 admin_recovery_locked_until = NULL, admin_recovery_used_at = NULL
             WHERE id = ?',
            [password_hash($pin, PASSWORD_BCRYPT), $userId]
        );
    }

    public static function hasRecoveryPin(int $userId): bool
    {
        if (!self::hasRecoverySupport()) {
            return false;
        }
        $row = self::fetchOne(
            'SELECT admin_recovery_pin_hash FROM users WHERE id = ?',
            [$userId]
        );

        return $row !== null && !empty($row['admin_recovery_pin_hash']);
    }

    public static function clearExpiredRecoveryLimit(int $userId): void
    {
        if (!self::hasRecoverySupport()) {
            return;
        }
        self::query(
            'UPDATE users SET admin_recovery_attempts = 0, admin_recovery_locked_until = NULL
             WHERE id = ? AND admin_recovery_locked_until IS NOT NULL AND admin_recovery_locked_until <= NOW()',
            [$userId]
        );
    }

    /** @param array<string, mixed> $user */
    public static function isRecoveryLimited(array $user): bool
    {
        if (!self::hasRecoverySupport()) {
            return false;
        }
        $until = $user['admin_recovery_locked_until'] ?? null;
        if (!$until) {
            return false;
        }

        return strtotime((string) $until) > time();
    }

    /**
     * Administrator accounts whose password lockout is still active.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function lockedAdministrators(): array
    {
        if (!self::hasLockoutSupport()) {
            return [];
        }
        $rows = self::fetchAll(
            "SELECT u.*, r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE r.name = 'administrator' AND u.locked_until IS NOT NULL"
        );

        return array_values(array_filter($rows, [self::class, 'isLocked']));
    }

    public static function hasLockedAdministrator(): bool
    {
        return self::lockedAdministrators() !== [];
    }

    /**
     * Verify a PIN against locked administrator accounts only.
     * A correct PIN clears the password lockout and invalidates the hash.
     *
     * @return array{status: string, user_id: int|null}
     */
    public static function recoverWithPin(string $pin): array
    {
        if (!self::hasRecoverySupport() || !preg_match('/^\d{6}$/', $pin)) {
            return ['status' => 'invalid', 'user_id' => null];
        }

        $lockedAdmins = self::lockedAdministrators();
        if ($lockedAdmins === []) {
            return ['status' => 'unavailable', 'user_id' => null];
        }

        $eligible = [];
        foreach ($lockedAdmins as $admin) {
            $id = (int) $admin['id'];
            self::clearExpiredRecoveryLimit($id);
            $fresh = self::findById($id);
            if (!$fresh || !self::isLocked($fresh)) {
                continue;
            }
            if (self::isRecoveryLimited($fresh)) {
                continue;
            }
            $eligible[] = $fresh;
        }

        if ($eligible === []) {
            return ['status' => 'limited', 'user_id' => null];
        }

        foreach ($eligible as $admin) {
            $hash = (string) ($admin['admin_recovery_pin_hash'] ?? '');
            if ($hash !== '' && password_verify($pin, $hash)) {
                self::completeAdminRecovery((int) $admin['id']);

                return ['status' => 'unlocked', 'user_id' => (int) $admin['id']];
            }
        }

        $maxAttempts = max(1, (int) (appConfig()['admin_recovery']['max_attempts'] ?? 3));
        $lockMinutes = max(1, (int) (appConfig()['admin_recovery']['lockout_minutes'] ?? 15));
        $nowLimited = true;
        foreach ($eligible as $admin) {
            $id = (int) $admin['id'];
            self::query(
                'UPDATE users SET admin_recovery_attempts = admin_recovery_attempts + 1 WHERE id = ?',
                [$id]
            );
            $fresh = self::findById($id);
            $attempts = (int) ($fresh['admin_recovery_attempts'] ?? 0);
            if ($attempts >= $maxAttempts) {
                self::query(
                    'UPDATE users SET admin_recovery_locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?',
                    [$lockMinutes, $id]
                );
            } else {
                $nowLimited = false;
            }
            logActivity($id, 'admin_recovery_failed', 'auth', [
                'user_id' => $id,
                'attempts' => $attempts,
            ]);
        }

        return ['status' => $nowLimited ? 'limited' : 'invalid', 'user_id' => null];
    }

    private static function completeAdminRecovery(int $userId): void
    {
        self::query(
            'UPDATE users
             SET failed_login_attempts = 0, locked_until = NULL, last_failed_login = NULL,
                 admin_recovery_pin_hash = NULL, admin_recovery_attempts = 0,
                 admin_recovery_locked_until = NULL, admin_recovery_used_at = NOW()
             WHERE id = ?',
            [$userId]
        );
        logActivity($userId, 'admin_recovery_completed', 'auth', [
            'user_id' => $userId,
            'unlocked_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
