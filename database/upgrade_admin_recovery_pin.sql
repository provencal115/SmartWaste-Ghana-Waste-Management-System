-- Administrator six-digit recovery PIN (hash only; safe additive migration)
USE smart_waste_db;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS admin_recovery_pin_hash VARCHAR(255) NULL AFTER last_failed_login,
    ADD COLUMN IF NOT EXISTS admin_recovery_attempts INT UNSIGNED NOT NULL DEFAULT 0 AFTER admin_recovery_pin_hash,
    ADD COLUMN IF NOT EXISTS admin_recovery_locked_until DATETIME NULL AFTER admin_recovery_attempts,
    ADD COLUMN IF NOT EXISTS admin_recovery_used_at DATETIME NULL AFTER admin_recovery_locked_until;
