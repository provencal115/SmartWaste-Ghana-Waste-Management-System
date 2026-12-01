<?php
require dirname(__DIR__) . '/includes/Model.php';

$sqlFile = dirname(__DIR__) . '/database/upgrade_login_lockout.sql';
$lines = file($sqlFile, FILE_IGNORE_NEW_LINES);
$statements = [];
$buffer = '';
foreach ($lines as $line) {
    $trim = trim($line);
    if ($trim === '' || str_starts_with($trim, '--') || str_starts_with($trim, 'USE ')) {
        continue;
    }
    $buffer .= $line . "\n";
    if (str_ends_with(trim($line), ';')) {
        $statements[] = trim($buffer);
        $buffer = '';
    }
}

foreach ($statements as $sql) {
  // MariaDB may not support IF NOT EXISTS on ADD COLUMN — try and fallback
    if (!str_contains($sql, 'IF NOT EXISTS')) {
        try {
            Model::query($sql, []);
            echo "OK: " . substr($sql, 0, 60) . "...\n";
        } catch (Throwable $e) {
            echo "Skip/fail: {$e->getMessage()}\n";
        }
        continue;
    }

    $parts = [
        "ALTER TABLE users ADD COLUMN failed_login_attempts INT UNSIGNED NOT NULL DEFAULT 0 AFTER last_login",
        'ALTER TABLE users ADD COLUMN locked_until DATETIME NULL AFTER failed_login_attempts',
        'ALTER TABLE users ADD COLUMN last_failed_login DATETIME NULL AFTER locked_until',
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
}

echo "Lockout migration finished.\n";