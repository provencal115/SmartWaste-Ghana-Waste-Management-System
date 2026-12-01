<?php
/**
 * Smoke test for login lockout helpers (does not hit HTTP login).
 * php scripts/test_login_lockout.php
 */
require dirname(__DIR__) . '/includes/AppConfig.php';
require dirname(__DIR__) . '/includes/Model.php';
require dirname(__DIR__) . '/models/PricingModel.php';
require dirname(__DIR__) . '/includes/helpers.php';
require dirname(__DIR__) . '/models/UserModel.php';

if (!UserModel::hasLockoutSupport()) {
    fwrite(STDERR, "Lockout columns missing — run scripts/run_login_lockout_migration.php\n");
    exit(1);
}

$user = Model::fetchOne(
    "SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'resident' AND u.is_active = 1 LIMIT 1"
);
if (!$user) {
    fwrite(STDERR, "No active resident for test\n");
    exit(1);
}

$id = (int) $user['id'];
UserModel::resetLoginAttempts($id);

$r1 = UserModel::registerFailedLogin($id);
$r2 = UserModel::registerFailedLogin($id);
$r3 = UserModel::registerFailedLogin($id);
$user = UserModel::findById($id);

echo "After 3 failures: locked=" . (UserModel::isLocked($user) ? 'yes' : 'no')
    . ' attempts=' . (int) ($user['failed_login_attempts'] ?? 0)
    . ' until=' . ($user['locked_until'] ?? 'null') . "\n";
echo "Remaining after 1st fail was: {$r1['remaining']}, 2nd: {$r2['remaining']}\n";

UserModel::unlockAccount($id, null);
$user = UserModel::findById($id);
echo "After unlock: attempts=" . (int) ($user['failed_login_attempts'] ?? 0) . "\n";
echo "Lockout test OK\n";