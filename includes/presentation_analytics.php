<?php
/**
 * Defence presentation analytics — last N calendar months from live DB records.
 *
 * @return array<int, string> e.g. ['2025-09' => 'Sep', ...]
 */
function presentationMonthAxis(int $months = 4): array
{
    $axis = [];
    $anchor = strtotime(date('Y-m-01'));
    for ($i = $months - 1; $i >= 0; $i--) {
        $ts = strtotime("-{$i} months", $anchor);
        $key = date('Y-m', $ts);
        $axis[$key] = date('M', $ts);
    }

    return $axis;
}

/** @return array{labels: list<string>, data: list<int>} */
function presentationResidentRegistrations(int $months = 4): array
{
    $axis = presentationMonthAxis($months);
    $from = array_key_first($axis) . '-01';

    $rows = Model::fetchAll(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c
         FROM residents
         WHERE registration_confirmed = 1 AND created_at >= ?
         GROUP BY ym",
        [$from]
    );
    $map = [];
    foreach ($rows as $r) {
        $map[$r['ym']] = (int) $r['c'];
    }

    return presentationSeriesFromMap($axis, $map);
}

/** @return array{labels: list<string>, completed: list<int>, pending: list<int>} */
function presentationCollectionActivity(int $months = 4): array
{
    $axis = presentationMonthAxis($months);
    $from = array_key_first($axis) . '-01';

    $rows = Model::fetchAll(
        "SELECT DATE_FORMAT(preferred_date, '%Y-%m') AS ym,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN status IN ('scheduled','in_progress','rescheduled') THEN 1 ELSE 0 END) AS pending
         FROM collection_schedules
         WHERE preferred_date >= ?
         GROUP BY ym",
        [$from]
    );
    $completed = [];
    $pending = [];
    foreach ($rows as $r) {
        $completed[$r['ym']] = (int) $r['completed'];
        $pending[$r['ym']] = (int) $r['pending'];
    }

    $labels = array_values($axis);
    $cData = [];
    $pData = [];
    foreach (array_keys($axis) as $ym) {
        $cData[] = $completed[$ym] ?? 0;
        $pData[] = $pending[$ym] ?? 0;
    }

    return ['labels' => $labels, 'completed' => $cData, 'pending' => $pData];
}

/** @return array{labels: list<string>, data: list<float>} */
function presentationMonthlyRevenue(int $months = 4): array
{
    $axis = presentationMonthAxis($months);
    $from = array_key_first($axis) . '-01';

    $rows = Model::fetchAll(
        "SELECT DATE_FORMAT(COALESCE(paid_at, created_at), '%Y-%m') AS ym, COALESCE(SUM(amount), 0) AS total
         FROM payments
         WHERE status = 'completed' AND COALESCE(paid_at, created_at) >= ?
         GROUP BY ym",
        [$from]
    );
    $map = [];
    foreach ($rows as $r) {
        $map[$r['ym']] = (float) $r['total'];
    }

    $series = presentationSeriesFromMap($axis, $map);
    $series['data'] = array_map('floatval', $series['data']);

    return $series;
}

/** @return array{labels: list<string>, data: list<int>} */
function presentationBinAllocations(int $months = 4): array
{
    $axis = presentationMonthAxis($months);
    $from = array_key_first($axis) . '-01';

    $rows = Model::fetchAll(
        "SELECT DATE_FORMAT(assigned_at, '%Y-%m') AS ym, COUNT(*) AS c
         FROM bin_assignments
         WHERE is_active = 1 AND assigned_at >= ?
         GROUP BY ym",
        [$from]
    );
    $map = [];
    foreach ($rows as $r) {
        $map[$r['ym']] = (int) $r['c'];
    }

    return presentationSeriesFromMap($axis, $map);
}

/** @return array{labels: list<string>, data: list<int>} */
function presentationInventoryMovements(int $months = 4): array
{
    $axis = presentationMonthAxis($months);
    $from = array_key_first($axis) . '-01';

    $rows = Model::fetchAll(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c
         FROM inventory_movements
         WHERE created_at >= ?
         GROUP BY ym",
        [$from]
    );
    $map = [];
    foreach ($rows as $r) {
        $map[$r['ym']] = (int) $r['c'];
    }

    return presentationSeriesFromMap($axis, $map);
}

/** @return array<string, mixed> */
function presentationDashboardBundle(int $months = 4): array
{
    return [
        'months' => $months,
        'resident_registrations' => presentationResidentRegistrations($months),
        'collection_activity'    => presentationCollectionActivity($months),
        'revenue'                => presentationMonthlyRevenue($months),
        'bin_allocations'        => presentationBinAllocations($months),
        'inventory_movements'    => presentationInventoryMovements($months),
    ];
}

/** @param array<string, string> $axis */
/** @param array<string, int|float> $map */
/** @return array{labels: list<string>, data: list<int>} */
function presentationSeriesFromMap(array $axis, array $map): array
{
    $labels = array_values($axis);
    $data = [];
    foreach (array_keys($axis) as $ym) {
        $data[] = (int) round((float) ($map[$ym] ?? 0));
    }

    return ['labels' => $labels, 'data' => $data];
}

/** @return array<string, int|float> */
function executiveDashboardTotals(): array
{
    $ops = operationalStats();

    $collectors = (int) (Model::fetchOne(
        'SELECT COUNT(*) AS c FROM collectors c JOIN users u ON u.id = c.user_id WHERE u.is_active = 1'
    )['c'] ?? 0);

    $dustbinTotal = (int) (Model::fetchOne('SELECT COUNT(*) AS c FROM dustbins')['c'] ?? 0);
    $byStatus = Model::fetchAll('SELECT status, COUNT(*) AS c FROM dustbins GROUP BY status');
    $statusMap = ['available' => 0, 'assigned' => 0, 'damaged' => 0, 'maintenance' => 0];
    foreach ($byStatus as $row) {
        $statusMap[$row['status']] = (int) $row['c'];
    }

    $paymentsTotal = (int) (Model::fetchOne('SELECT COUNT(*) AS c FROM payments')['c'] ?? 0);
    $schedulesTotal = (int) (Model::fetchOne('SELECT COUNT(*) AS c FROM collection_schedules')['c'] ?? 0);

    return array_merge($ops, [
        'collectors'           => $collectors,
        'dustbins_total'       => $dustbinTotal,
        'dustbins_available'   => $statusMap['available'],
        'dustbins_assigned'    => $statusMap['assigned'],
        'dustbins_damaged'     => $statusMap['damaged'],
        'dustbins_maintenance' => $statusMap['maintenance'],
        'payments_total'       => $paymentsTotal,
        'schedules_total'      => $schedulesTotal,
    ]);
}