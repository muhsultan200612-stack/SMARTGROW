<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$user = require_login();
$pdo = db();
/*
|--------------------------------------------------------------------------
| Ambil device utama
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        device_code,
        device_name,
        last_seen
    FROM devices
    WHERE device_code = ?
    LIMIT 1
");

$stmt->execute([
    'SG-001'
]);

$device = $stmt->fetch(PDO::FETCH_ASSOC);

$deviceId = $device
    ? (int)$device['id']
    : 0;

/*
|--------------------------------------------------------------------------
| Tentukan status online ESP32
|--------------------------------------------------------------------------
*/

$isOnline = false;

if (
    $device &&
    !empty($device['last_seen'])
) {
    $lastSeenTimestamp =
        strtotime($device['last_seen']);

    if ($lastSeenTimestamp !== false) {
        $isOnline =
            (time() - $lastSeenTimestamp) <= 30;
    }
}

/*
|--------------------------------------------------------------------------
| Ambil data sensor terbaru
|--------------------------------------------------------------------------
|
| Maksimal 30 pembacaan terakhir.
| Setelah diambil DESC, data dibalik agar grafik bergerak
| dari data lama ke data terbaru.
|
*/

$rows = [];

if ($deviceId > 0) {

    $stmt = $pdo->prepare("
        SELECT
            id,
            moisture_1,
            moisture_2,
            moisture_3,
            water_ph,
            water_quality,
            recorded_at
        FROM sensor_readings
        WHERE device_id = ?
        ORDER BY id DESC
        LIMIT 30
    ");

    $stmt->execute([
        $deviceId
    ]);

    $rows =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

    $rows = array_reverse($rows);
}

/*
|--------------------------------------------------------------------------
| Siapkan data untuk Chart.js
|--------------------------------------------------------------------------
*/

$labels = [];

$moisture1 = [];
$moisture2 = [];
$moisture3 = [];

foreach ($rows as $row) {

    $timestamp =
        strtotime($row['recorded_at']);

    $labels[] =
        $timestamp !== false
            ? date('H:i:s', $timestamp)
            : $row['recorded_at'];

    $moisture1[] =
        $row['moisture_1'] !== null
            ? (float)$row['moisture_1']
            : null;

    $moisture2[] =
        $row['moisture_2'] !== null
            ? (float)$row['moisture_2']
            : null;

    $moisture3[] =
        $row['moisture_3'] !== null
            ? (float)$row['moisture_3']
            : null;
}

/*
|--------------------------------------------------------------------------
| Data terbaru
|--------------------------------------------------------------------------
*/

$latest =
    !empty($rows)
        ? $rows[count($rows) - 1]
        : null;

function moisture_value(
    ?array $latest,
    string $field
): string {

    if (
        !$latest ||
        !isset($latest[$field]) ||
        $latest[$field] === null
    ) {
        return '-';
    }

    return number_format(
        (float)$latest[$field],
        1,
        ',',
        '.'
    ) . '%';
}


function moisture_number(
    ?array $latest,
    string $field
): ?float {

    if (
        !$latest ||
        !isset($latest[$field]) ||
        $latest[$field] === null
    ) {
        return null;
    }

    return (float)$latest[$field];
}

function moisture_status(
    ?float $value
): array {

    if ($value === null) {
        return [
            'label' => 'Belum ada data',
            'class' => 'na'
        ];
    }

    if ($value < 40) {
        return [
            'label' => 'Kering',
            'class' => 'dry'
        ];
    }

    if ($value <= 70) {
        return [
            'label' => 'Ideal',
            'class' => 'ideal'
        ];
    }

    return [
        'label' => 'Terlalu lembap',
        'class' => 'wet'
    ];
}

function moisture_trend(
    array $rows,
    string $field
): array {

    $values = [];

    foreach ($rows as $row) {

        if (
            isset($row[$field]) &&
            $row[$field] !== null
        ) {
            $values[] =
                (float)$row[$field];
        }
    }

    $count = count($values);

    if ($count < 2) {
        return [
            'label' => 'Belum cukup data',
            'class' => 'stable',
            'icon' => 'bi-dash'
        ];
    }

    $latestValue =
        $values[$count - 1];

    $previousValue =
        $values[$count - 2];

    $difference =
        $latestValue - $previousValue;

    if (abs($difference) < 0.2) {
        return [
            'label' => 'Stabil',
            'class' => 'stable',
            'icon' => 'bi-arrow-left-right'
        ];
    }

    if ($difference > 0) {
        return [
            'label' =>
                'Naik '
                . number_format(
                    $difference,
                    1,
                    ',',
                    '.'
                )
                . '%',
            'class' => 'up',
            'icon' => 'bi-arrow-up-right'
        ];
    }

    return [
        'label' =>
            'Turun '
            . number_format(
                abs($difference),
                1,
                ',',
                '.'
            )
            . '%',
        'class' => 'down',
        'icon' => 'bi-arrow-down-right'
    ];
}

$summaryCards = [];

for ($i = 1; $i <= 3; $i++) {

    $field =
        'moisture_' . $i;

    $value =
        moisture_number(
            $latest,
            $field
        );

    $summaryCards[] = [
        'title' => 'Tanaman ' . $i,
        'sensor' => 'Sensor T' . $i,
        'code' => 'T' . $i,
        'display' =>
            moisture_value(
                $latest,
                $field
            ),
        'value' => $value,
        'progress' =>
            $value !== null
                ? max(
                    0,
                    min(
                        100,
                        $value
                    )
                )
                : 0,
        'status' =>
            moisture_status(
                $value
            ),
        'trend' =>
            moisture_trend(
                $rows,
                $field
            ),
        'accent' =>
            'sensor-accent-' . $i
    ];
}

?>
<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Grafik — SmartGrow</title>

<link rel="stylesheet" href="assets/css/sidebar.css">

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: #f4f8f5;
    color: #10271d;
}

/* MAIN */

.topbar {
    background: white;
    border-bottom: 1px solid #dde7e0;
    padding: 19px 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.topbar h1 {
    margin: 0;
    font-size: 23px;
}

.subtitle {
    color: #7b8c83;
    margin-top: 5px;
    font-size: 13px;
}

.badge {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
}

.online {
    background: #d8f4df;
    color: #188438;
}

.offline {
    background: #ffdeda;
    color: #d34437;
}

.content {
    padding: 22px 24px 40px;
}

/* CARDS */

.sensor-grid {
    display: grid;
    grid-template-columns:
        repeat(3, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 20px;
}

.summary-card-modern {
    position: relative;
    background: #ffffff;
    border: 1px solid #dfe7e1;
    border-radius: 18px;
    padding: 18px 18px 16px;
    box-shadow:
        0 8px 22px
        rgba(20, 45, 28, 0.05);
    overflow: hidden;
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        border-color .2s ease;
}

.summary-card-modern:hover {
    transform: translateY(-4px);
    box-shadow:
        0 14px 30px
        rgba(20, 45, 28, 0.09);
    border-color: #cddbd1;
}

.summary-card-modern::after {
    content: '';
    position: absolute;
    top: -24px;
    right: -24px;
    width: 92px;
    height: 92px;
    background:
        rgba(58, 140, 88, 0.06);
    border-radius: 50%;
}

.summary-card-modern::before {
    content: '';
    position: absolute;
    left: 0;
    top: 18px;
    bottom: 18px;
    width: 4px;
    border-radius: 999px;
}

.summary-card-modern.sensor-accent-1::before {
    background:
        linear-gradient(
            180deg,
            #2e7d32,
            #49a86b
        );
}

.summary-card-modern.sensor-accent-2::before {
    background:
        linear-gradient(
            180deg,
            #1565c0,
            #4d91e8
        );
}

.summary-card-modern.sensor-accent-3::before {
    background:
        linear-gradient(
            180deg,
            #ef6c00,
            #ff9a2f
        );
}

.summary-card-top,
.summary-value-row,
.summary-progress,
.summary-info-row,
.summary-footer {
    position: relative;
    z-index: 1;
}

.summary-card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 15px;
}

.summary-title {
    color: #1d2b22;
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 4px;
}

.summary-subtitle {
    color: #7b8b80;
    font-size: 12px;
}

.summary-chip {
    min-width: 40px;
    height: 40px;
    padding: 0 11px;
    border-radius: 999px;
    background: #eaf5ed;
    color: #2f8d57;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    font-size: 12px;
    font-weight: 800;
}

.summary-value-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 14px;
}

.summary-value {
    color: #15261b;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -.3px;
}

.summary-status {
    font-size: 11px;
    font-weight: 700;
    padding: 6px 10px;
    border-radius: 999px;
    white-space: nowrap;
}

.summary-status.dry {
    background: #fdeaea;
    color: #d14b4b;
}

.summary-status.ideal {
    background: #e8f6ec;
    color: #248a4d;
}

.summary-status.wet {
    background: #fff3df;
    color: #c6861a;
}

.summary-status.na {
    background: #eef2ef;
    color: #708078;
}

.summary-progress {
    width: 100%;
    height: 9px;
    background: #edf3ee;
    border-radius: 999px;
    overflow: hidden;
    margin-bottom: 12px;
}

.summary-progress-fill {
    height: 100%;
    border-radius: 999px;
    transition: width .35s ease;
}

.sensor-accent-1
.summary-progress-fill {
    background:
        linear-gradient(
            90deg,
            #49a86b,
            #2e7d32
        );
}

.sensor-accent-2
.summary-progress-fill {
    background:
        linear-gradient(
            90deg,
            #4f93e8,
            #1565c0
        );
}

.sensor-accent-3
.summary-progress-fill {
    background:
        linear-gradient(
            90deg,
            #ffab40,
            #ef6c00
        );
}

.summary-info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
    color: #7e8d84;
    font-size: 11px;
}

.trend-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 9px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.trend-badge.up {
    background: #eaf5ff;
    color: #1565c0;
}

.trend-badge.down {
    background: #fff0ec;
    color: #d66a3a;
}

.trend-badge.stable {
    background: #eef2ef;
    color: #708078;
}

.summary-footer {
    padding-top: 10px;
    border-top: 1px dashed #e4ebe6;
    display: flex;
    justify-content: space-between;
    gap: 10px;
    color: #8a978e;
    font-size: 10px;
}

/* CHART */

.chart-card {
    position: relative;
    overflow: hidden;
    background: white;
    border: 1px solid #dce6df;
    border-radius: 18px;
    padding: 0;
    margin-bottom: 18px;
    box-shadow: 0 10px 26px rgba(20,45,28,.045);
}

.chart-card::after {
    content: "";
    position: absolute;
    top: -36px;
    right: -36px;
    width: 120px;
    height: 120px;
    border-radius: 50%;
    background: rgba(47,141,87,.045);
    pointer-events: none;
}

.chart-head {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 18px;
    padding: 18px 20px 14px;
    border-bottom: 1px solid #edf2ee;
}

.chart-title-wrap h2 {
    margin: 0 0 5px;
    font-size: 18px;
    font-weight: 800;
    color: #173326;
}

.chart-description {
    margin: 0;
    color: #788a80;
    font-size: 12px;
}

.chart-head-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    justify-content: flex-end;
}

.chart-meta-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 10px;
    border-radius: 999px;
    background: #f3f7f4;
    color: #6f8177;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.chart-meta-pill.ideal {
    background: #e8f6ec;
    color: #248a4d;
}

.chart-sensor-strip {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    padding: 14px 20px 4px;
}

.chart-sensor-mini {
    min-width: 0;
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 10px 12px;
    border: 1px solid #e2eae4;
    border-radius: 12px;
    background: #fbfdfb;
}

.chart-sensor-dot {
    width: 10px;
    height: 10px;
    flex: 0 0 10px;
    border-radius: 50%;
}

.chart-sensor-mini.t1 .chart-sensor-dot {
    background: #2e7d32;
}

.chart-sensor-mini.t2 .chart-sensor-dot {
    background: #1565c0;
}

.chart-sensor-mini.t3 .chart-sensor-dot {
    background: #ef6c00;
}

.chart-sensor-copy {
    min-width: 0;
    flex: 1;
}

.chart-sensor-name {
    color: #738078;
    font-size: 9px;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.chart-sensor-value {
    margin-top: 2px;
    color: #173326;
    font-size: 13px;
    font-weight: 800;
}

.chart-sensor-status {
    font-size: 9px;
    font-weight: 800;
    padding: 4px 7px;
    border-radius: 999px;
    white-space: nowrap;
}

.chart-sensor-status.ideal {
    background: #e8f6ec;
    color: #248a4d;
}

.chart-sensor-status.dry {
    background: #fdeaea;
    color: #cc4a45;
}

.chart-sensor-status.wet {
    background: #fff2de;
    color: #b97a14;
}

.chart-sensor-status.na {
    background: #eef2ef;
    color: #728078;
}

.chart-container {
    position: relative;
    height: 360px;
    margin: 8px 10px 12px;
    padding: 6px 6px 0;
}

.chart-footnote {
    padding: 0 20px 16px;
    color: #8a978f;
    font-size: 9px;
    text-align: right;
}

@media (max-width: 760px) {
    .chart-head {
        flex-direction: column;
        gap: 10px;
    }

    .chart-head-meta {
        justify-content: flex-start;
    }

    .chart-sensor-strip {
        grid-template-columns: 1fr;
    }

    .chart-container {
        height: 320px;
    }
}

/* TABLE */

.table-card {
    background: #ffffff;
    border: 1px solid #dce6df;
    border-radius: 16px;
    padding: 0;
    overflow: hidden;
    box-shadow: 0 8px 22px rgba(20, 45, 28, 0.045);
}

.table-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 14px;
    padding: 18px 20px 14px;
    border-bottom: 1px solid #edf1ee;
}

.table-card h2 {
    margin: 0 0 5px;
    font-size: 18px;
    font-weight: 800;
}

.table-card-head .chart-description {
    margin: 0;
}

.table-info {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 10px;
    border-radius: 999px;
    background: #f2f7f3;
    color: #6f8177;
    font-size: 10px;
    white-space: nowrap;
}

.table-scroll {
    max-height: 430px;
    overflow: auto;
}

.table-scroll::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

.table-scroll::-webkit-scrollbar-thumb {
    background: #cfdad2;
    border-radius: 999px;
}

.moisture-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin: 0;
    min-width: 820px;
}

.moisture-table thead {
    position: sticky;
    top: 0;
    z-index: 2;
}

.moisture-table th {
    padding: 12px 14px;
    text-align: left;
    background: #f6f9f7;
    color: #53685c;
    border-bottom: 1px solid #dde7e0;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .03em;
}

.moisture-table td {
    padding: 12px 14px;
    border-bottom: 1px solid #edf2ee;
    color: #253b2f;
    font-size: 11px;
    vertical-align: middle;
}

.moisture-table tbody tr {
    transition: background .18s ease;
}

.moisture-table tbody tr:hover {
    background: #f8fbf9;
}

.moisture-table tbody tr:last-child td {
    border-bottom: 0;
}

.time-cell {
    min-width: 145px;
}

.time-main {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #213a2c;
    font-size: 11px;
    font-weight: 800;
}

.time-icon {
    width: 26px;
    height: 26px;
    border-radius: 8px;
    display: grid;
    place-items: center;
    background: #eef7f0;
    color: #2f8d57;
    flex: 0 0 26px;
}

.time-date {
    margin-top: 3px;
    padding-left: 33px;
    color: #8a978f;
    font-size: 9px;
}

.sensor-table-value {
    display: flex;
    align-items: center;
    gap: 7px;
    white-space: nowrap;
}

.sensor-number {
    font-weight: 800;
    color: #1d3829;
}

.sensor-state {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 7px;
    border-radius: 999px;
    font-size: 8px;
    font-weight: 800;
}

.sensor-state.ideal {
    background: #e8f6ec;
    color: #248a4d;
}

.sensor-state.dry {
    background: #fdeaea;
    color: #cc4a45;
}

.sensor-state.wet {
    background: #fff2de;
    color: #b97a14;
}

.sensor-state.na {
    background: #eef2ef;
    color: #728078;
}

.ph-cell {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 800;
    white-space: nowrap;
}

.ph-cell i {
    color: #2f8d57;
}

.empty {
    padding: 35px;
    text-align: center;
    color: #7b8b82;
}

@media (
    max-width: 1100px
) {

    .sensor-grid {
        grid-template-columns:
            repeat(2, 1fr);
    }
}

@media (
    max-width: 760px
) {

    .sensor-grid {
        grid-template-columns:
            1fr;
    }

    .content {
        padding:
            16px
            14px
            32px;
    }

    .topbar {
        align-items:
            flex-start;
        gap: 12px;
        flex-direction:
            column;
    }

    
}

</style>

</head>

<body>

<?php
$activePage = 'grafik';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="isi">

<?php
$topNavTitle = 'Grafik Kelembapan Tanah';
$topNavSubtitle = 'Perubahan kelembapan tanah pada 3 tanaman';
require __DIR__ . '/includes/topnav.php';
?>

<div class="content">

<!-- SENSOR TERBARU -->

<div class="sensor-grid">

<?php foreach ($summaryCards as $card): ?>

    <div
        class="summary-card-modern <?= e($card['accent']) ?>"
    >

        <div class="summary-card-top">

            <div>

                <div class="summary-title">
                    <?= e($card['title']) ?>
                </div>

                <div class="summary-subtitle">
                    <?= e($card['sensor']) ?>
                </div>

            </div>

            <div class="summary-chip">

                <i class="bi bi-moisture"></i>

                <?= e($card['code']) ?>

            </div>

        </div>


        <div class="summary-value-row">

            <div class="summary-value">
                <?= e($card['display']) ?>
            </div>

            <div
                class="summary-status <?= e($card['status']['class']) ?>"
            >
                <?= e($card['status']['label']) ?>
            </div>

        </div>


        <div class="summary-progress">

            <div
                class="summary-progress-fill"
                style="width: <?= number_format(
                    (float)$card['progress'],
                    2,
                    '.',
                    ''
                ) ?>%;"
            ></div>

        </div>


        <div class="summary-info-row">

            <span>
                Ideal: 40–70%
            </span>

            <span
                class="trend-badge <?= e($card['trend']['class']) ?>"
            >

                <i
                    class="bi <?= e($card['trend']['icon']) ?>"
                ></i>

                <?= e($card['trend']['label']) ?>

            </span>

        </div>


        <div class="summary-footer">

            <span>
                Live sensor
            </span>

            <span>
                <?php
                if (
                    $latest &&
                    !empty($latest['recorded_at'])
                ) {
                    $latestTime =
                        strtotime(
                            $latest['recorded_at']
                        );

                    echo $latestTime !== false
                        ? e(
                            date(
                                'd/m/Y H:i',
                                $latestTime
                            )
                        )
                        : e(
                            $latest['recorded_at']
                        );
                } else {
                    echo 'Belum ada waktu';
                }
                ?>
            </span>

        </div>

    </div>

<?php endforeach; ?>

</div>

<?php
$chartLatestTime = 'Belum ada data';

if (
    $latest
    && !empty($latest['recorded_at'])
) {
    $chartTs =
        strtotime(
            (string)$latest['recorded_at']
        );

    if ($chartTs !== false) {
        $chartLatestTime =
            date('H:i:s', $chartTs);
    }
}
?>

<!-- GRAFIK -->

<div class="chart-card">

    <div class="chart-head">

        <div class="chart-title-wrap">

            <h2>
                Grafik Kelembapan 3 Tanaman
            </h2>

            <p class="chart-description">
                30 pembacaan terbaru · diperbarui
                <?= e($chartLatestTime) ?>
            </p>

        </div>


        <div class="chart-head-meta">

            <span class="chart-meta-pill ideal">
                <i class="bi bi-check-circle"></i>
                Ideal 40–70%
            </span>

            <span class="chart-meta-pill">
                <i class="bi bi-activity"></i>
                Live sensor
            </span>

        </div>

    </div>


    <?php if (!empty($summaryCards)): ?>

        <div class="chart-sensor-strip">

            <?php foreach ($summaryCards as $index => $card): ?>

                <div class="chart-sensor-mini t<?= $index + 1 ?>">

                    <span class="chart-sensor-dot"></span>

                    <div class="chart-sensor-copy">

                        <div class="chart-sensor-name">
                            <?= e($card['code']) ?>
                            ·
                            <?= e($card['title']) ?>
                        </div>

                        <div class="chart-sensor-value">
                            <?= e($card['display']) ?>
                        </div>

                    </div>

                    <span class="chart-sensor-status <?= e($card['status']['class']) ?>">
                        <?= e($card['status']['label']) ?>
                    </span>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>


    <?php if (empty($rows)): ?>

        <div class="empty">
            Belum ada data sensor.
        </div>

    <?php else: ?>

        <div class="chart-container">

            <canvas
                id="moistureChart"
            ></canvas>

        </div>

        <div class="chart-footnote">
            Area hijau menunjukkan rentang kelembapan ideal 40–70%.
        </div>

    <?php endif; ?>

</div>

<!-- RIWAYAT -->

<div class="table-card">

    <div class="table-card-head">

        <div>
            <h2>
                Data Kelembapan Terbaru
            </h2>

            <p class="chart-description">
                Riwayat pembacaan yang digunakan pada grafik.
            </p>
        </div>

        <div class="table-info">
            <i class="bi bi-info-circle"></i>
            30 pembacaan terbaru
        </div>

    </div>

<?php if (empty($rows)): ?>

    <div class="empty">
        Belum ada riwayat pembacaan.
    </div>

<?php else: ?>

    <div class="table-scroll">

        <table class="moisture-table">

            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Tanaman 1</th>
                    <th>Tanaman 2</th>
                    <th>Tanaman 3</th>
                    <th>pH Air</th>
                </tr>
            </thead>

            <tbody>

            <?php
            $displayRows =
                array_reverse($rows);
            ?>

            <?php foreach ($displayRows as $row): ?>

                <tr>

                    <td class="time-cell">
                        <?php
                        $rowTime =
                            strtotime(
                                (string)$row['recorded_at']
                            );
                        ?>

                        <div class="time-main">

                            <span class="time-icon">
                                <i class="bi bi-clock"></i>
                            </span>

                            <span>
                                <?= $rowTime !== false
                                    ? e(date('H:i:s', $rowTime))
                                    : '-' ?>
                            </span>

                        </div>

                        <div class="time-date">
                            <?= $rowTime !== false
                                ? e(date('d/m/Y', $rowTime))
                                : e($row['recorded_at']) ?>
                        </div>
                    </td>


                    <?php for ($i = 1; $i <= 3; $i++): ?>

                        <?php
                        $field =
                            'moisture_' . $i;

                        $value =
                            $row[$field] !== null
                                ? (float)$row[$field]
                                : null;

                        $state =
                            moisture_status(
                                $value
                            );
                        ?>

                        <td>

                            <div class="sensor-table-value">

                                <span class="sensor-number">
                                    <?= $value !== null
                                        ? number_format(
                                            $value,
                                            1,
                                            ',',
                                            '.'
                                        ) . '%'
                                        : '-' ?>
                                </span>

                                <span
                                    class="sensor-state <?= e($state['class']) ?>"
                                >
                                    <?php if ($state['class'] === 'ideal'): ?>
                                        <i class="bi bi-check-circle-fill"></i>
                                    <?php elseif ($state['class'] === 'dry'): ?>
                                        <i class="bi bi-exclamation-circle-fill"></i>
                                    <?php elseif ($state['class'] === 'wet'): ?>
                                        <i class="bi bi-droplet-fill"></i>
                                    <?php else: ?>
                                        <i class="bi bi-dash-circle"></i>
                                    <?php endif; ?>

                                    <?= e($state['label']) ?>
                                </span>

                            </div>

                        </td>

                    <?php endfor; ?>


                    <td>
                        <span class="ph-cell">
                            <i class="bi bi-droplet-half"></i>

                            <?= $row['water_ph'] !== null
                                ? number_format(
                                    (float)$row['water_ph'],
                                    2,
                                    ',',
                                    '.'
                                )
                                : '-' ?>
                        </span>
                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

<?php endif; ?>

</div>

</div>

<?php if (!empty($rows)): ?>

<script>

const labels =
    <?= json_encode(
        $labels,
        JSON_UNESCAPED_UNICODE
    ) ?>;

const ctx =
    document
        .getElementById(
            'moistureChart'
        )
        .getContext('2d');


const idealZonePlugin = {

    id: 'idealZone',

    beforeDatasetsDraw(chart) {

        const {
            ctx,
            chartArea,
            scales
        } = chart;

        if (
            !chartArea
            || !scales.y
        ) {
            return;
        }

        const top =
            scales.y
                .getPixelForValue(70);

        const bottom =
            scales.y
                .getPixelForValue(40);

        ctx.save();

        ctx.fillStyle =
            'rgba(46, 125, 50, 0.07)';

        ctx.fillRect(
            chartArea.left,
            top,
            chartArea.right - chartArea.left,
            bottom - top
        );

        ctx.strokeStyle =
            'rgba(46, 125, 50, 0.20)';

        ctx.setLineDash([5, 5]);

        ctx.beginPath();
        ctx.moveTo(
            chartArea.left,
            top
        );
        ctx.lineTo(
            chartArea.right,
            top
        );
        ctx.stroke();

        ctx.beginPath();
        ctx.moveTo(
            chartArea.left,
            bottom
        );
        ctx.lineTo(
            chartArea.right,
            bottom
        );
        ctx.stroke();

        ctx.restore();
    }
};


new Chart(
    ctx,
    {
        type: 'line',

        data: {

            labels: labels,

            datasets: [

                {
                    label: 'T1 · Tanaman 1',
                    data:
                        <?= json_encode(
                            $moisture1
                        ) ?>,
                    borderColor: '#2e7d32',
                    backgroundColor: '#2e7d32',
                    tension: 0.3,
                    spanGaps: false
                },

                {
                    label: 'T2 · Tanaman 2',
                    data:
                        <?= json_encode(
                            $moisture2
                        ) ?>,
                    borderColor: '#1565c0',
                    backgroundColor: '#1565c0',
                    tension: 0.3,
                    spanGaps: false
                },

                {
                    label: 'T3 · Tanaman 3',
                    data:
                        <?= json_encode(
                            $moisture3
                        ) ?>,
                    borderColor: '#ef6c00',
                    backgroundColor: '#ef6c00',
                    tension: 0.3,
                    spanGaps: false
                }

            ]
        },

        plugins: [
            idealZonePlugin
        ],

        options: {

            responsive: true,

            maintainAspectRatio: false,

            interaction: {
                mode: 'index',
                intersect: false
            },

            plugins: {

                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 8,
                        boxHeight: 8,
                        padding: 16,
                        font: {
                            size: 10,
                            weight: '600'
                        }
                    }
                },

                tooltip: {
                    callbacks: {
                        title: function(items) {
                            return (
                                'Waktu ' +
                                items[0].label
                            );
                        },

                        label: function(context) {
                            return (
                                context.dataset.label +
                                ': ' +
                                context.parsed.y +
                                '%'
                            );
                        }
                    }
                }
            },

            scales: {

                y: {

                    min: 0,
                    max: 100,

                    grid: {
                        color: 'rgba(23,51,38,.08)'
                    },

                    ticks: {
                        stepSize: 10,
                        font: {
                            size: 9
                        }
                    },

                    title: {
                        display: true,
                        text: 'Kelembapan Tanah (%)',
                        font: {
                            size: 10,
                            weight: '600'
                        }
                    }
                },

                x: {

                    grid: {
                        color: 'rgba(23,51,38,.055)'
                    },

                    ticks: {
                        autoSkip: true,
                        maxTicksLimit: 10,
                        maxRotation: 35,
                        minRotation: 0,
                        font: {
                            size: 9
                        }
                    },

                    title: {
                        display: true,
                        text: 'Waktu Pembacaan',
                        font: {
                            size: 10,
                            weight: '600'
                        }
                    }
                }
            },

            elements: {

                point: {
                    radius: 2.5,
                    hoverRadius: 5,
                    borderWidth: 0
                },

                line: {
                    borderWidth: 2.2
                }
            }
        }
    }
);

</script>

<?php endif; ?>

</body>
</html>