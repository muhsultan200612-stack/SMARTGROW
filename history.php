<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_operator();

$pdo = db();

/*
|--------------------------------------------------------------------------
| DEVICE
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

if (!$device) {
    die('Device SmartGrow belum tersedia.');
}

$deviceId = (int)$device['id'];


/*
|--------------------------------------------------------------------------
| STATUS ONLINE ESP32
|--------------------------------------------------------------------------
*/

$online = false;

if (!empty($device['last_seen'])) {
    $lastSeenTimestamp = strtotime($device['last_seen']);

    if ($lastSeenTimestamp !== false) {
        $online = (time() - $lastSeenTimestamp) <= 30;
    }
}


/*
|--------------------------------------------------------------------------
| SENSOR TERBARU
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        moisture_1,
        moisture_2,
        moisture_3,
        water_ph,
        water_tds,
        water_quality,
        sensor_ok,
        recorded_at
    FROM sensor_readings
    WHERE device_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$stmt->execute([$deviceId]);

$latest = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;


/*
|--------------------------------------------------------------------------
| RIWAYAT SENSOR
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        moisture_1,
        moisture_2,
        moisture_3,
        water_ph,
        water_tds,
        water_quality,
        sensor_ok,
        recorded_at
    FROM sensor_readings
    WHERE device_id = ?
    ORDER BY id DESC
    LIMIT 50
");

$stmt->execute([$deviceId]);

$history = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| HELPER
|--------------------------------------------------------------------------
*/

function moistureAverage(array $row): ?float
{
    $values = [];

    for ($i = 1; $i <= 3; $i++) {
        $key = 'moisture_' . $i;

        if (
            array_key_exists($key, $row) &&
            $row[$key] !== null
        ) {
            $values[] = (float)$row[$key];
        }
    }

    if (!$values) {
        return null;
    }

    return array_sum($values) / count($values);
}

function moistureText($value): string
{
    if ($value === null) {
        return '-';
    }

    return number_format(
        (float)$value,
        1,
        ',',
        '.'
    ) . '%';
}

function waterQualityLabel(string $quality): string
{
    $quality = strtoupper(trim($quality));

    return match ($quality) {
        'COCOK' => 'Cocok',
        'TIDAK_COCOK' => 'Tidak Cocok',
        'BELUM_DIKETAHUI' => 'Belum Diketahui',
        default => $quality
    };
}

function waterQualityClass(string $quality): string
{
    $quality = strtoupper(trim($quality));

    return match ($quality) {
        'COCOK' => 'green',
        'TIDAK_COCOK' => 'red',
        default => 'gray'
    };
}


function moistureState(?float $value): array
{
    if ($value === null) {
        return [
            'label' => 'N/A',
            'class' => 'na'
        ];
    }

    if ($value < 40) {
        return [
            'label' => 'Kering',
            'class' => 'dry'
        ];
    }

    if ($value > 70) {
        return [
            'label' => 'Lembap',
            'class' => 'wet'
        ];
    }

    return [
        'label' => 'Ideal',
        'class' => 'ideal'
    ];
}

function splitRecordedAt(?string $value): array
{
    if (!$value) {
        return [
            'date' => '-',
            'time' => '-'
        ];
    }

    $timestamp = strtotime($value);

    if ($timestamp === false) {
        return [
            'date' => $value,
            'time' => '-'
        ];
    }

    return [
        'date' => date('d/m/Y', $timestamp),
        'time' => date('H:i:s', $timestamp)
    ];
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
<link rel="stylesheet" href="assets/css/sidebar.css">
<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Riwayat Sensor — SmartGrow</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

:root {
    --bg:#f5f8f4;
    --surface:#ffffff;
    --surface-soft:#f8fbf7;
    --line:#e4ebe5;

    --green-950:#10251a;
    --green-900:#173a27;
    --green-800:#205c38;
    --green-700:#2b7a49;
    --green-600:#3f9960;
    --green-100:#e7f5eb;
    --green-50:#f3faf5;

    --text:#14231a;
    --muted:#718078;

    --ok:#1f7a45;
    --ok-bg:#e3f5e9;

    --warn:#9b670f;
    --warn-bg:#fff2d9;

    --danger:#b23b35;
    --danger-bg:#fde6e3;

    --blue:#356a9a;
    --blue-bg:#e8f2fb;

    --shadow:0 10px 30px rgba(16,51,34,.06);
}

* {
    box-sizing:border-box;
}

body {
    margin:0;
    font-family:'Plus Jakarta Sans', sans-serif;
    background:var(--bg);
    color:var(--text);
}

.isi {
    min-height:100vh;
}

.topbar {
    background:rgba(255,255,255,.96);
    border-bottom:1px solid var(--line);
    padding:18px 26px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:1rem;
    position:sticky;
    top:0;
    z-index:1020;
}

.topbar h1 {
    margin:0 0 4px;
    font-size:21px;
    font-weight:800;
    letter-spacing:-.02em;
    color:var(--green-950);
}

.topbar p {
    margin:0;
    color:var(--muted);
    font-size:13px;
}

.content {
    padding:22px 24px 40px;
    max-width:1600px;
    margin:0 auto;
}

/* BADGE */

.badge {
    display:inline-flex;
    align-items:center;
    gap:.32rem;
    padding:6px 10px;
    border-radius:999px;
    font-size:11px;
    font-weight:800;
    border:1px solid transparent;
}

.green {
    background:var(--ok-bg);
    color:var(--ok);
    border-color:#d7ecdd;
}

.red {
    background:var(--danger-bg);
    color:var(--danger);
    border-color:#f2d5d1;
}

.blue {
    background:var(--blue-bg);
    color:var(--blue);
    border-color:#d8e8f7;
}

.gray {
    background:#edf1ef;
    color:#66736c;
    border-color:#e2e7e3;
}

.orange {
    background:var(--warn-bg);
    color:var(--warn);
    border-color:#f1e0b9;
}

/* SUMMARY */

.cards {
    display:grid;
    grid-template-columns:repeat(4, minmax(0, 1fr));
    gap:14px;
    margin-bottom:18px;
}

.card {
    position:relative;
    overflow:hidden;
    background:var(--surface);
    border:1px solid var(--line);
    border-radius:18px;
    padding:18px;
    box-shadow:var(--shadow);
}

.card::after {
    content:"";
    position:absolute;
    width:72px;
    height:72px;
    right:-22px;
    top:-24px;
    border-radius:50%;
    background:rgba(63,153,96,.07);
}

.card-label {
    color:var(--muted);
    font-size:12px;
    font-weight:700;
    margin-bottom:10px;
}

.card-value {
    font-size:25px;
    font-weight:800;
    letter-spacing:-.035em;
    margin-bottom:8px;
    color:var(--green-950);
}

/* PANEL */

.panel {
    background:var(--surface);
    border:1px solid var(--line);
    border-radius:18px;
    padding:20px;
    margin-bottom:18px;
    box-shadow:var(--shadow);
}

.panel h2 {
    margin:0 0 5px;
    font-size:17px;
    font-weight:800;
    color:var(--green-950);
}

.panel-subtitle {
    margin:0 0 18px;
    color:var(--muted);
    font-size:12px;
}

/* SENSOR CARDS */

.sensor-grid {
    display:grid;
    grid-template-columns:repeat(3, 1fr);
    gap:12px;
}

.sensor-card {
    border:1px solid var(--line);
    border-radius:14px;
    padding:15px;
    background:linear-gradient(145deg,#fff,#f8fbf8);
}

.sensor-name {
    color:var(--muted);
    font-size:11px;
    margin-bottom:8px;
}

.sensor-value {
    font-size:22px;
    font-weight:800;
    letter-spacing:-.03em;
    color:var(--green-950);
}

/* TABLE */

.history-head {
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:1rem;
    margin-bottom:14px;
}

.history-note {
    display:flex;
    align-items:center;
    gap:.45rem;
    color:var(--muted);
    font-size:11px;
    background:var(--green-50);
    border:1px solid #e0eee3;
    padding:.5rem .7rem;
    border-radius:10px;
    white-space:nowrap;
}

.table-wrap {
    overflow:auto;
    border:1px solid var(--line);
    border-radius:14px;
    max-height:620px;
}

table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    min-width:980px;
}

thead th {
    position:sticky;
    top:0;
    z-index:2;
    background:#f4f8f4;
    color:#617067;
    font-size:11px;
    font-weight:800;
    text-transform:uppercase;
    letter-spacing:.025em;
    padding:12px 12px;
    border-bottom:1px solid var(--line);
    white-space:nowrap;
}

tbody td {
    padding:12px;
    border-bottom:1px solid #edf2ed;
    font-size:12px;
    vertical-align:middle;
    background:#fff;
}

tbody tr:last-child td {
    border-bottom:0;
}

tbody tr:hover td {
    background:#fbfdfb;
}

.time-cell {
    display:flex;
    align-items:center;
    gap:.55rem;
}

.time-icon {
    width:30px;
    height:30px;
    border-radius:9px;
    display:grid;
    place-items:center;
    background:var(--green-50);
    color:var(--green-700);
    flex:0 0 auto;
}

.time-main {
    font-weight:800;
    color:#26372d;
    font-variant-numeric:tabular-nums;
}

.time-date {
    color:var(--muted);
    font-size:10px;
    margin-top:1px;
}

.sensor-reading {
    display:flex;
    align-items:center;
    gap:.45rem;
}

.sensor-number {
    min-width:48px;
    font-weight:800;
    color:#26372d;
    font-variant-numeric:tabular-nums;
}

.state {
    display:inline-flex;
    align-items:center;
    gap:.25rem;
    padding:.25rem .48rem;
    border-radius:999px;
    font-size:10px;
    font-weight:800;
}

.state::before {
    content:"";
    width:6px;
    height:6px;
    border-radius:50%;
    background:currentColor;
}

.state.ideal {
    background:var(--ok-bg);
    color:var(--ok);
}

.state.dry {
    background:var(--danger-bg);
    color:var(--danger);
}

.state.wet {
    background:var(--blue-bg);
    color:var(--blue);
}

.state.na {
    background:#edf1ef;
    color:#68746e;
}

.average-value {
    font-weight:800;
    color:var(--green-800);
    font-variant-numeric:tabular-nums;
}

.ph-cell {
    display:inline-flex;
    align-items:center;
    gap:.35rem;
    font-weight:800;
}

.ph-cell i {
    color:var(--green-700);
}

.empty {
    text-align:center;
    color:var(--muted);
    padding:30px;
}

/* RESPONSIVE */

@media (max-width:1200px) {
    .cards {
        grid-template-columns:repeat(2, 1fr);
    }
}

@media (max-width:760px) {
    .cards,
    .sensor-grid {
        grid-template-columns:1fr;
    }

    .content {
        padding:16px 14px 32px;
    }

    .topbar {
        align-items:flex-start;
        gap:12px;
        flex-direction:column;
        padding:16px;
    }

    .history-head {
        flex-direction:column;
    }

    .history-note {
        white-space:normal;
    }

    .panel {
        padding:16px;
        border-radius:15px;
    }
}

</style>

</head>
<body>

<?php
$activePage = 'history';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="isi">

        <?php
$topNavTitle = 'Riwayat Sensor';
$topNavSubtitle = 'Riwayat kelembapan tanah dan kualitas air SmartGrow';
$topNavStatusText = $online ? 'ESP32 Online' : 'ESP32 Offline';
$topNavStatusClass = $online ? 'ok' : 'bad';
require __DIR__ . '/includes/topnav.php';
?>


        <div class="content">

            <?php if ($latest): ?>

                <?php
                    $latestAverage = moistureAverage($latest);
                ?>

                <!-- SUMMARY -->

                <section class="cards">

                    <div class="card">

                        <div class="card-label">
                            Rata-rata Kelembapan
                        </div>

                        <div class="card-value">

                            <?= $latestAverage !== null
                                ? number_format(
                                    $latestAverage,
                                    1,
                                    ',',
                                    '.'
                                ) . '%'
                                : '-' ?>

                        </div>

                        <span class="badge green">
                            3 Tanaman
                        </span>

                    </div>


                    <div class="card">

                        <div class="card-label">
                            pH Air
                        </div>

                        <div class="card-value">

                            <?= $latest['water_ph'] !== null
                                ? number_format(
                                    (float)$latest['water_ph'],
                                    2,
                                    ',',
                                    '.'
                                )
                                : '-' ?>

                        </div>

                        <span class="badge blue">
                            Sensor pH
                        </span>

                    </div>


                    <div class="card">

                        <div class="card-label">
                            Kelayakan Air
                        </div>

                        <div class="card-value" style="font-size:21px;">

                            <?= e(
                                waterQualityLabel(
                                    (string)$latest['water_quality']
                                )
                            ) ?>

                        </div>

                        <span class="badge <?= waterQualityClass(
                            (string)$latest['water_quality']
                        ) ?>">

                            <?= e((string)$latest['water_quality']) ?>

                        </span>

                    </div>


                    <div class="card">

                        <div class="card-label">
                            Status Sensor
                        </div>

                        <div class="card-value">

                            <?= (bool)$latest['sensor_ok']
                                ? 'Normal'
                                : 'Bermasalah' ?>

                        </div>

                        <span class="badge <?= (bool)$latest['sensor_ok']
                            ? 'green'
                            : 'red' ?>">

                            <?= (bool)$latest['sensor_ok']
                                ? 'Sensor OK'
                                : 'Periksa Sensor' ?>

                        </span>

                    </div>

                </section>


                <section class="panel">
                    <h2>TDS Air Terbaru</h2>
                    <p class="panel-subtitle">Pembacaan sensor TDS (ppm), belum digunakan untuk keputusan otomatis sebelum kalibrasi.</p>
                    <div class="sensor-value">
                        <?= $latest['water_tds'] !== null
                            ? number_format((float)$latest['water_tds'], 2, ',', '.') . ' ppm'
                            : 'N/A' ?>
                    </div>
                </section>

                <!-- 3 SENSOR -->

                <section class="panel">

                    <h2>Pembacaan Terbaru 3 Tanaman</h2>

                    <p class="panel-subtitle">
                        Data kelembapan tanah terbaru dari sensor T1 sampai T3.
                    </p>

                    <div class="sensor-grid">

                        <?php for ($i = 1; $i <= 3; $i++): ?>

                            <?php
                                $key = 'moisture_' . $i;
                            ?>

                            <div class="sensor-card">

                                <div class="sensor-name">
                                    Tanaman <?= $i ?> — Sensor T<?= $i ?>
                                </div>

                                <div class="sensor-value">
                                    <?= moistureText($latest[$key]) ?>
                                </div>

                            </div>

                        <?php endfor; ?>

                    </div>

                </section>

            <?php else: ?>

                <section class="panel">

                    <div class="empty">

                        Belum ada pembacaan sensor.
                        Tunggu data terbaru dari ESP32.

                    </div>

                </section>

            <?php endif; ?>


            <!-- HISTORY TABLE -->

            <section class="panel">

                <div class="history-head">

                    <div>

                        <h2>Riwayat Pembacaan Sensor</h2>

                        <p class="panel-subtitle">
                            Menampilkan maksimal 50 pembacaan sensor terbaru.
                        </p>

                    </div>

                    <div class="history-note">
                        <i class="bi bi-info-circle"></i>
                        <span>
                            Header tabel tetap terlihat saat digulir
                        </span>
                    </div>

                </div>

                <?php if ($history): ?>

                    <div class="table-wrap">

                        <table>

                            <thead>

                                <tr>
                                    <th>Waktu</th>
                                    <th>T1</th>
                                    <th>T2</th>
                                    <th>T3</th>
                                    <th>Rata-rata</th>
                                    <th>pH Air</th>
                                    <th>TDS Air (ppm)</th>
                                    <th>Kelayakan Air</th>
                                    <th>Status Sensor</th>
                                </tr>

                            </thead>

                            <tbody>

                            <?php foreach ($history as $row): ?>

                                <?php
                                    $average =
                                        moistureAverage($row);

                                    $t1State =
                                        moistureState(
                                            $row['moisture_1'] !== null
                                                ? (float)$row['moisture_1']
                                                : null
                                        );

                                    $t2State =
                                        moistureState(
                                            $row['moisture_2'] !== null
                                                ? (float)$row['moisture_2']
                                                : null
                                        );

                                    $t3State =
                                        moistureState(
                                            $row['moisture_3'] !== null
                                                ? (float)$row['moisture_3']
                                                : null
                                        );

                                    $recordedAt =
                                        splitRecordedAt(
                                            $row['recorded_at']
                                        );
                                ?>

                                <tr>

                                    <td>

                                        <div class="time-cell">

                                            <div class="time-icon">
                                                <i class="bi bi-clock"></i>
                                            </div>

                                            <div>
                                                <div class="time-main">
                                                    <?= e($recordedAt['time']) ?>
                                                </div>

                                                <div class="time-date">
                                                    <?= e($recordedAt['date']) ?>
                                                </div>
                                            </div>

                                        </div>

                                    </td>

                                    <td>
                                        <div class="sensor-reading">
                                            <span class="sensor-number">
                                                <?= moistureText($row['moisture_1']) ?>
                                            </span>

                                            <span class="state <?= e($t1State['class']) ?>">
                                                <?= e($t1State['label']) ?>
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="sensor-reading">
                                            <span class="sensor-number">
                                                <?= moistureText($row['moisture_2']) ?>
                                            </span>

                                            <span class="state <?= e($t2State['class']) ?>">
                                                <?= e($t2State['label']) ?>
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="sensor-reading">
                                            <span class="sensor-number">
                                                <?= moistureText($row['moisture_3']) ?>
                                            </span>

                                            <span class="state <?= e($t3State['class']) ?>">
                                                <?= e($t3State['label']) ?>
                                            </span>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="average-value">
                                            <?= $average !== null
                                                ? number_format(
                                                    $average,
                                                    1,
                                                    ',',
                                                    '.'
                                                ) . '%'
                                                : '-' ?>
                                        </span>
                                    </td>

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

                                    <td>
                                        <span class="ph-cell">
                                            <?= $row['water_tds'] !== null
                                                ? number_format((float)$row['water_tds'], 2, ',', '.') . ' ppm'
                                                : '-' ?>
                                        </span>
                                    </td>

                                    <td>

                                        <span class="badge <?= waterQualityClass(
                                            (string)$row['water_quality']
                                        ) ?>">

                                            <i class="bi <?= strtoupper(
                                                trim(
                                                    (string)$row['water_quality']
                                                )
                                            ) === 'COCOK'
                                                ? 'bi-check-circle-fill'
                                                : 'bi-exclamation-circle-fill' ?>"></i>

                                            <?= e(
                                                waterQualityLabel(
                                                    (string)$row['water_quality']
                                                )
                                            ) ?>

                                        </span>

                                    </td>

                                    <td>

                                        <?php if ((bool)$row['sensor_ok']): ?>

                                            <span class="badge green">
                                                <i class="bi bi-check-circle-fill"></i>
                                                Normal
                                            </span>

                                        <?php else: ?>

                                            <span class="badge red">
                                                <i class="bi bi-exclamation-triangle-fill"></i>
                                                Bermasalah
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty">
                        Belum ada riwayat pembacaan sensor.
                    </div>

                <?php endif; ?>

            </section>

        </div>

</div>

</body>

</html>