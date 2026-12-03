<?php
require dirname(__DIR__) . '/includes/Model.php';

$sqlFile = dirname(__DIR__) . '/database/upgrade_pos.sql';
$lines = file($sqlFile, FILE_IGNORE_NEW_LINES);
$buffer = '';
$statements = [];
foreach ($lines as $line) {
    $trim = trim($line);
    if ($trim === '' || str_starts_with($trim, '--') || str_starts_with($trim, 'USE ')) {
        continue;
    }
    $buffer .= $line . "\n";
    if (str_ends_with($trim, ';')) {
        $statements[] = trim($buffer);
        $buffer = '';
    }
}

foreach ($statements as $sql) {
    try {
        Model::query($sql);
        echo 'OK: ' . substr(preg_replace('/\s+/', ' ', $sql), 0, 90) . "\n";
    } catch (Throwable $e) {
        $message = $e->getMessage();
        if (str_contains($message, 'Duplicate') || str_contains($message, 'already exists') || str_contains($message, 'check that column/key exists')) {
            echo 'SKIP: ' . $message . "\n";
            continue;
        }
        echo 'FAIL: ' . $message . "\n";
        echo substr(preg_replace('/\s+/', ' ', $sql), 0, 180) . "\n";
        exit(1);
    }
}

echo "POS migration finished.\n";
