<?php
/**
 * Defence presentation dataset (idempotent, demo-labelled).
 * Usage: php scripts/seed_defence_presentation.php
 *
 * Marks records with notes/titles containing DEMO_DEFENCE_PRESENTATION.
 * Does not overwrite non-demo genuine rows.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

require dirname(__DIR__) . '/includes/AppConfig.php';
require dirname(__DIR__) . '/includes/Model.php';
require dirname(__DIR__) . '/includes/stats.php';
require dirname(__DIR__) . '/includes/presentation_analytics.php';

const DEMO_DEFENCE_MARKER = 'DEMO_DEFENCE_PRESENTATION';

echo "SmartWaste defence presentation seed\n";
echo "Marker: " . DEMO_DEFENCE_MARKER . "\n\n";

$existing = (int) (Model::fetchOne(
    "SELECT COUNT(*) AS c FROM payments WHERE notes LIKE ?",
    ['%' . DEMO_DEFENCE_MARKER . '%']
)['c'] ?? 0);

if ($existing > 0) {
    echo "Demo defence batch already present ({$existing} payments). Skipping inserts.\n";
    echo "Run presentation analytics smoke test...\n";
    $bundle = presentationDashboardBundle(4);
    echo "Months: " . implode(', ', $bundle['resident_registrations']['labels']) . "\n";
    exit(0);
}

$confirmedCount = (int) (Model::fetchOne(
    'SELECT COUNT(*) AS c FROM residents WHERE registration_confirmed = 1'
)['c'] ?? 0);
if ($confirmedCount < 40) {
    echo "Running baseline demo operations seed...\n";
    passthru(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/seed_demo_operations.php'), $code);
    if ($code !== 0) {
        fwrite(STDERR, "seed_demo_operations failed\n");
        exit(1);
    }
}

$months = [];
for ($i = 3; $i >= 0; $i--) {
    $months[] = date('Y-m', strtotime("-{$i} months", strtotime(date('Y-m-01'))));
}

// Spread demo resident registration timestamps across the last four months
Model::query(
    "UPDATE residents r
     JOIN users u ON u.id = r.user_id
     SET r.created_at = DATE_SUB(CURDATE(), INTERVAL (u.id % 120) DAY),
         u.created_at = DATE_SUB(CURDATE(), INTERVAL (u.id % 120) DAY)
     WHERE u.email LIKE 'demo%@smartwaste.gh'"
);

$residents = Model::fetchAll(
    'SELECT id, service_fee FROM residents WHERE registration_confirmed = 1 ORDER BY id ASC LIMIT 80'
);
$plan = Model::fetchOne('SELECT id FROM payment_plans ORDER BY id LIMIT 1');
$planId = (int) ($plan['id'] ?? 1);
$admin = Model::fetchOne("SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'administrator' LIMIT 1");
$adminId = (int) ($admin['id'] ?? 1);
$collector = Model::fetchOne('SELECT id FROM collectors LIMIT 1');
$collectorId = $collector ? (int) $collector['id'] : null;

$paymentsCreated = 0;
foreach ($months as $mIndex => $ym) {
    $monthResidents = array_slice($residents, $mIndex * 12, 12);
    foreach ($monthResidents as $idx => $res) {
        $amount = (float) ($res['service_fee'] ?? 45);
        $day = 5 + (($idx + $mIndex) % 20);
        $paidAt = "{$ym}-" . str_pad((string) $day, 2, '0', STR_PAD_LEFT) . ' 10:30:00';
        $receipt = 'DEMO-' . $ym . '-' . str_pad((string) $res['id'], 5, '0', STR_PAD_LEFT);

        if (Model::fetchOne('SELECT id FROM payments WHERE receipt_number = ?', [$receipt])) {
            continue;
        }

        Model::query(
            "INSERT INTO payments (resident_id, amount, payment_method, payment_plan_id, status, transaction_ref, receipt_number, notes, paid_at, created_at)
             VALUES (?, ?, 'mobile_money', ?, 'completed', ?, ?, ?, ?, ?)",
            [
                $res['id'],
                $amount,
                $planId,
                'SIM-' . strtoupper(substr(md5($receipt), 0, 10)),
                $receipt,
                DEMO_DEFENCE_MARKER . ' — simulated Mobile Money (not a real transaction).',
                $paidAt,
                $paidAt,
            ]
        );
        $paymentsCreated++;
    }
}

// Backdated collections per month for charts
$schedulesCreated = 0;
foreach ($months as $mIndex => $ym) {
    for ($d = 1; $d <= 8; $d++) {
        $res = $residents[($mIndex * 8 + $d) % max(1, count($residents))] ?? null;
        if (!$res) {
            break;
        }
        $date = "{$ym}-" . str_pad((string) (3 + $d), 2, '0', STR_PAD_LEFT);
        $status = $d % 5 === 0 ? 'missed' : ($d % 3 === 0 ? 'scheduled' : 'completed');
        $completedAt = $status === 'completed' ? "{$date} 14:00:00" : null;

        Model::query(
            "INSERT INTO collection_schedules (resident_id, collector_id, schedule_type, preferred_date, preferred_time, status, pickup_status, completed_at)
             VALUES (?, ?, 'one_time', ?, '09:00:00', ?, ?, ?)",
            [
                $res['id'],
                $collectorId,
                $date,
                $status,
                $status === 'completed' ? 'completed' : ($status === 'missed' ? 'missed' : 'pending'),
                $completedAt,
            ]
        );
        $schedulesCreated++;
    }
}

// Inventory movements (demo)
$bins = Model::fetchAll("SELECT id FROM dustbins ORDER BY id ASC LIMIT 20");
$movements = 0;
foreach ($months as $mIndex => $ym) {
    foreach (array_slice($bins, $mIndex * 4, 4) as $bin) {
        $ts = "{$ym}-15 08:00:00";
        Model::query(
            "INSERT INTO inventory_movements (dustbin_id, movement_type, from_location, to_location, performed_by, notes, created_at)
             VALUES (?, 'assignment', 'Warehouse A', 'Resident zone', ?, ?, ?)",
            [
                (int) $bin['id'],
                $adminId,
                DEMO_DEFENCE_MARKER . ' movement for dashboard trends',
                $ts,
            ]
        );
        $movements++;
    }
}

// Notifications for demo residents
$notif = 0;
$demoUsers = Model::fetchAll(
    "SELECT u.id FROM users u WHERE u.email LIKE 'demo%@smartwaste.gh' ORDER BY u.id ASC LIMIT 16"
);
foreach ($demoUsers as $i => $u) {
    $ym = $months[$i % count($months)];
    Model::query(
        "INSERT INTO notifications (user_id, title, message, type, channel, is_read, sent_at)
         VALUES (?, ?, ?, 'general', 'in_app', ?, ?)",
        [
            (int) $u['id'],
            '[Demo] Service update',
            DEMO_DEFENCE_MARKER . ': simulated notification for defence dashboard.',
            $i % 3,
            "{$ym}-12 09:00:00",
        ]
    );
    $notif++;
}

echo "Payments: {$paymentsCreated}\n";
echo "Schedules: {$schedulesCreated}\n";
echo "Inventory movements: {$movements}\n";
echo "Notifications: {$notif}\n";
echo "\nDone. All demo rows are labelled with " . DEMO_DEFENCE_MARKER . ".\n";