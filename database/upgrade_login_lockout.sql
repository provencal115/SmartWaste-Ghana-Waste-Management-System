-- Account lockout after failed login attempts (safe additive migration)
USE smart_waste_db;

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS failed_login_attempts INT UNSIGNED NOT NULL DEFAULT 0 AFTER last_login,
    ADD COLUMN IF NOT EXISTS locked_until DATETIME NULL AFTER failed_login_attempts,
    ADD COLUMN IF NOT EXISTS last_failed_login DATETIME NULL AFTER locked_until;