<?php
require dirname(__DIR__) . '/includes/Model.php';

$sqlFile = dirname(__DIR__) . '/database/upgrade_payroll.sql';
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
        echo 'OK: ' . strtok(preg_replace('/\s+/', ' ', $sql), ' ') . ' ' . substr(preg_replace('/\s+/', ' ', $sql), 0, 70) . "\n";
    } catch (Throwable $e) {
        echo 'FAIL: ' . $e->getMessage() . "\n";
        echo substr(preg_replace('/\s+/', ' ', $sql), 0, 180) . "\n";
        exit(1);
    }
}

echo "Payroll migration finished.\n";
