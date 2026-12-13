<?php
/**
 * SmartGrow - Smart Garden
 * File: api/history.php
 *
 * API riwayat sensor:
 * - T1, T2, T3
 * - rata-rata kelembapan
 * - pH air
 * - kualitas air
 * - status sensor
 *
 * Parameter:
 * ?limit=50
 * ?page=1
 * ?from=2026-10-01
 * ?to=2026-10-31
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');


function history_out(int $code, array $data): void
{
    http_response_code($code);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


function history_num(
    mixed $value,
    int $decimal = 1
): ?float {
    if ($value === null || $value === '') {
        return null;
    }

    return round((float)$value, $decimal);
}


function valid_date_ymd(string $value): bool
{
    if ($value === '') {
        return true;
    }

    $date = DateTime::createFromFormat(
        '!Y-m-d',
        $value
    );

    return (
        $date !== false
        && $date->format('Y-m-d') === $value
    );
}


/* =====================================================
   LOGIN WAJIB
===================================================== */

if (!current_user()) {
    history_out(401, [
        'error' => 'unauthorized'
    ]);
}


/* =====================================================
   HANYA GET
===================================================== */

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    history_out(405, [
        'error' => 'method_not_allowed'
    ]);
}


/* =====================================================
   PARAMETER
===================================================== */

$limit = max(
    1,
    min(
        200,
        (int)($_GET['limit'] ?? 50)
    )
);

$page = max(
    1,
    (int)($_GET['page'] ?? 1)
);

$offset =
    ($page - 1) * $limit;

$from = trim(
    (string)($_GET['from'] ?? '')
);

$to = trim(
    (string)($_GET['to'] ?? '')
);

if (!valid_date_ymd($from)) {
    history_out(400, [
        'error' => 'from_tidak_valid'
    ]);
}

if (!valid_date_ymd($to)) {
    history_out(400, [
        'error' => 'to_tidak_valid'
    ]);
}

if (
    $from !== ''
    && $to !== ''
    && $from > $to
) {
    history_out(400, [
        'error' => 'rentang_tanggal_tidak_valid'
    ]);
}


/* =====================================================
   DEVICE SG-001
===================================================== */

$pdo = db();

$stmt = $pdo->prepare("
    SELECT id
    FROM devices
    WHERE device_code = ?
    LIMIT 1
");

$stmt->execute([
    'SG-001'
]);

$deviceId =
    $stmt->fetchColumn();

if (!$deviceId) {
    history_out(404, [
        'error' => 'device_not_found'
    ]);
}

$deviceId = (int)$deviceId;


/* =====================================================
   FILTER
===================================================== */

$where = [
    'r.device_id = ?'
];

$params = [
    $deviceId
];

if ($from !== '') {
    $where[] =
        'r.recorded_at >= ?';

    $params[] =
        $from . ' 00:00:00';
}

if ($to !== '') {
    $where[] =
        'r.recorded_at <= ?';

    $params[] =
        $to . ' 23:59:59';
}

$whereSql =
    implode(' AND ', $where);


/* =====================================================
   DATA
===================================================== */

try {
    /* Total data */

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM sensor_readings r
        WHERE {$whereSql}
    ");

    $stmt->execute($params);

    $total =
        (int)$stmt->fetchColumn();


    /* Data halaman */

    $sql = "
        SELECT
            r.id,
            r.recorded_at,
            r.moisture_1,
            r.moisture_2,
            r.moisture_3,
            r.water_ph,
            r.water_tds,
            r.water_quality,
            r.sensor_ok
        FROM sensor_readings r
        WHERE {$whereSql}
        ORDER BY r.id DESC
        LIMIT {$limit}
        OFFSET {$offset}
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $rows = [];

    foreach (
        $stmt->fetchAll(PDO::FETCH_ASSOC)
        as $row
    ) {
        $moisture = [];

        for ($i = 1; $i <= 3; $i++) {
            $moisture[$i] =
                history_num(
                    $row['moisture_' . $i],
                    1
                );
        }

        $validMoisture = array_filter(
            $moisture,
            static fn($value) =>
                $value !== null
        );

        $average = null;

        if ($validMoisture) {
            $average = round(
                array_sum($validMoisture)
                / count($validMoisture),
                1
            );
        }

        $rows[] = [
            'id' =>
                (int)$row['id'],

            'recorded_at' =>
                $row['recorded_at'],

            'moisture' =>
                $moisture,

            'moisture_1' =>
                $moisture[1],

            'moisture_2' =>
                $moisture[2],

            'moisture_3' =>
                $moisture[3],

            'average_moisture' =>
                $average,

            'water_ph' =>
                history_num(
                    $row['water_ph'],
                    2
                ),

            'water_tds' =>
                history_num($row['water_tds'], 2),

            'water_quality' =>
                $row['water_quality'],

            'sensor_ok' =>
                (bool)$row['sensor_ok']
        ];
    }

    history_out(200, [
        'rows' =>
            $rows,

        'total' =>
            $total,

        'page' =>
            $page,

        'per_page' =>
            $limit,

        'total_pages' =>
            $total > 0
                ? (int)ceil(
                    $total / $limit
                )
                : 0
    ]);

} catch (Throwable $e) {
    error_log(
        'SmartGrow api/history.php: '
        . $e->getMessage()
    );

    history_out(500, [
        'error' => 'server'
    ]);
}
