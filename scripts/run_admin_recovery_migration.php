<?php
require dirname(__DIR__) . '/includes/Model.php';

$parts = [
    'ALTER TABLE users ADD COLUMN admin_recovery_pin_hash VARCHAR(255) NULL AFTER last_failed_login',
    'ALTER TABLE users ADD COLUMN admin_recovery_attempts INT UNSIGNED NOT NULL DEFAULT 0 AFTER admin_recovery_pin_hash',
    'ALTER TABLE users ADD COLUMN admin_recovery_locked_until DATETIME NULL AFTER admin_recovery_attempts',
    'ALTER TABLE users ADD COLUMN admin_recovery_used_at DATETIME NULL AFTER admin_recovery_locked_until',
];

foreach ($parts as $alter) {
    try {
        Model::query($alter);
        echo "OK: {$alter}\n";
    } catch (Throwable $e) {
        if (str_contains($e->getMessage(), 'Duplicate column')) {
            echo "Exists: column already present\n";
        } else {
            echo "Note: {$e->getMessage()}\n";
        }
    }
}

echo "Admin recovery migration finished.\n";
