<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/weather_service.php';

$user = require_operator();
$csrf = csrf_token();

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
        last_seen,
        latitude,
        longitude,
        location_updated_at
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
    $lastSeenTimestamp =
        strtotime(
            (string)$device['last_seen']
        );

    if ($lastSeenTimestamp !== false) {
        $elapsed =
            time() - $lastSeenTimestamp;

        $online =
            $elapsed >= 0
            && $elapsed <= 30;
    }
}


/*
|--------------------------------------------------------------------------
| CUACA LIVE BERDASARKAN LOKASI PERANGKAT
|--------------------------------------------------------------------------
| Koordinat diperbarui dari Geolocation HP/browser.
| Jika belum pernah diperbarui, service memakai fallback Parepare.
*/

$weatherLive = null;
$weatherError = null;

try {
    $weatherLive =
        sg_weather_for_device($pdo, $deviceId);

} catch (Throwable $e) {
    $weatherError =
        'Data cuaca lokasi perangkat belum dapat diambil.';

    error_log(
        'SmartGrow cuaca.php: '
        . $e->getMessage()
    );
}


/*
|--------------------------------------------------------------------------
| RIWAYAT CUACA
|--------------------------------------------------------------------------
| Riwayat tetap dibaca dari weather_readings agar histori
| SmartGrow tetap tersimpan berdasarkan proses ingest ESP32.
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        weather_condition,
        is_raining,
        air_temperature,
        air_humidity,
        recorded_at
    FROM weather_readings
    WHERE device_id = ?
    ORDER BY id DESC
    LIMIT 30
");

$stmt->execute([
    $deviceId
]);

$history =
    $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| HELPER
|--------------------------------------------------------------------------
*/

function weatherLabel(string $condition): string
{
    $condition =
        strtoupper(
            trim($condition)
        );

    return match ($condition) {
        'CERAH' => 'Cerah',
        'MENDUNG' => 'Mendung',
        'HUJAN' => 'Hujan',
        'TIDAK_DIKETAHUI' => 'Tidak Diketahui',
        default => $condition
    };
}

function weatherIcon(string $condition): string
{
    $condition =
        strtoupper(
            trim($condition)
        );

    return match ($condition) {
        'CERAH' => '☀',
        'MENDUNG' => '☁',
        'HUJAN' => '☂',
        default => '?'
    };
}

function weatherClass(string $condition): string
{
    $condition =
        strtoupper(
            trim($condition)
        );

    return match ($condition) {
        'CERAH' => 'green',
        'MENDUNG' => 'orange',
        'HUJAN' => 'blue',
        default => 'gray'
    };
}


function weatherVisualType(
    string $condition,
    bool $isRaining = false
): string {
    $condition =
        strtoupper(
            trim($condition)
        );

    if (
        str_contains($condition, 'PETIR')
        || str_contains($condition, 'BADAI')
        || str_contains($condition, 'THUNDER')
    ) {
        return 'storm';
    }

    if (
        $isRaining
        || str_contains($condition, 'HUJAN')
    ) {
        return 'rainy';
    }

    if (
        str_contains($condition, 'CERAH')
    ) {
        return 'sunny';
    }

    return 'cloudy';
}

function splitWeatherDateTime(?string $value): array
{
    if (!$value) {
        return [
            'date' => '-',
            'time' => '-'
        ];
    }

    $timestamp =
        strtotime($value);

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

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Cuaca — SmartGrow</title>
    <link rel="stylesheet" href="assets/css/sidebar.css">
<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet"
>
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
    font-family:'Plus Jakarta Sans',sans-serif;
    background:
        radial-gradient(
            circle at 88% 0%,
            rgba(63,153,96,.08),
            transparent 26rem
        ),
        var(--bg);
    color:var(--text);
}

.topbar {
    background:rgba(255,255,255,.96);
    border-bottom:1px solid var(--line);
    padding:18px 25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:1rem;
    position:sticky;
    top:0;
    z-index:1020;
    backdrop-filter:blur(12px);
}

.topbar h1 {
    margin:0 0 4px;
    font-size:22px;
    font-weight:800;
    letter-spacing:-.025em;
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
    gap:.35rem;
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

.orange {
    background:var(--warn-bg);
    color:var(--warn);
    border-color:#f1e0b9;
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

/* SUMMARY */

.cards {
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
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


/* LOCATION DEVICE */

.location-panel {
    display:grid;
    grid-template-columns:1fr auto;
    gap:18px;
    align-items:center;
    background:linear-gradient(135deg,#ffffff,#f3faf5);
}

.location-title {
    display:flex;
    align-items:center;
    gap:.7rem;
    font-size:15px;
    font-weight:800;
    color:var(--green-950);
}

.location-icon {
    width:38px;
    height:38px;
    border-radius:12px;
    display:grid;
    place-items:center;
    background:var(--green-100);
    color:var(--green-700);
    flex:0 0 auto;
}

.location-meta {
    display:flex;
    flex-wrap:wrap;
    gap:.5rem 1.1rem;
    margin-top:.7rem;
    color:var(--muted);
    font-size:11px;
}

.location-actions {
    display:flex;
    align-items:center;
    gap:.7rem;
    flex-wrap:wrap;
    justify-content:flex-end;
}

.location-update-btn {
    border:0;
    border-radius:12px;
    padding:.75rem 1rem;
    background:var(--green-800);
    color:#fff;
    font-size:12px;
    font-weight:800;
    display:inline-flex;
    align-items:center;
    gap:.45rem;
    cursor:pointer;
    transition:.2s;
}

.location-update-btn:hover {
    background:var(--green-900);
    transform:translateY(-1px);
}

.location-update-btn:disabled {
    opacity:.65;
    cursor:not-allowed;
    transform:none;
}

.location-message {
    margin-top:.55rem;
    font-size:11px;
    color:var(--muted);
}

.location-message.ok {
    color:var(--ok);
}

.location-message.bad {
    color:var(--danger);
}

@media(max-width:760px) {
    .location-panel {
        grid-template-columns:1fr;
    }

    .location-actions {
        justify-content:flex-start;
    }
}


/* =====================================================
   LIVE WEATHER ANIMATION
===================================================== */

.weather-live-panel {
    padding:0;
    overflow:hidden;
}

.weather-live-head {
    padding:20px 20px 0;
}

.weather-live {
    margin:16px;
    padding:20px;
    min-height:280px;
    border-radius:20px;
    display:grid;
    grid-template-columns:210px 1fr;
    align-items:center;
    gap:1.4rem;
    position:relative;
    overflow:hidden;
}

.weather-live::after {
    content:"";
    position:absolute;
    width:230px;
    height:230px;
    right:-85px;
    top:-100px;
    border-radius:50%;
    background:rgba(255,255,255,.22);
    pointer-events:none;
}

.weather-live.sunny {
    background:linear-gradient(135deg,#fff8d4,#ffe999);
}

.weather-live.cloudy {
    background:linear-gradient(135deg,#f2f6f3,#d9e6dd);
}

.weather-live.rainy {
    background:linear-gradient(135deg,#e6f1fb,#c7ddef);
}

.weather-live.storm {
    background:linear-gradient(135deg,#dce4ed,#b9c7d8);
}

.weather-art {
    width:190px;
    height:170px;
    position:relative;
    display:flex;
    align-items:center;
    justify-content:center;
}

.weather-scene {
    width:170px;
    height:160px;
    position:relative;
}

.sun,
.cloud,
.rain-drop,
.lightning {
    display:none;
}

/* sun */

.weather-live.sunny .sun {
    display:block;
    position:absolute;
    width:84px;
    height:84px;
    left:42px;
    top:36px;
    border-radius:50%;
    background:radial-gradient(circle at 35% 35%,#fffbd8,#ffc928 70%);
    box-shadow:0 0 30px rgba(255,196,0,.48);
    animation:sunPulse 3s ease-in-out infinite;
}

.weather-live.sunny .sun::before {
    content:"";
    position:absolute;
    inset:-18px;
    border-radius:50%;
    border:3px dashed rgba(255,183,0,.5);
    animation:sunSpin 12s linear infinite;
}

/* clouds */

.weather-live.cloudy .cloud,
.weather-live.rainy .cloud,
.weather-live.storm .cloud {
    display:block;
}

.cloud {
    position:absolute;
    background:#fff;
    border-radius:999px;
    box-shadow:0 10px 24px rgba(20,45,32,.10);
    animation:cloudFloat 4s ease-in-out infinite;
}

.cloud::before,
.cloud::after {
    content:"";
    position:absolute;
    background:#fff;
    border-radius:50%;
}

.cloud-main {
    width:105px;
    height:40px;
    left:22px;
    top:57px;
}

.cloud-main::before {
    width:46px;
    height:46px;
    left:14px;
    top:-24px;
}

.cloud-main::after {
    width:58px;
    height:58px;
    right:14px;
    top:-31px;
}

.cloud-small {
    width:74px;
    height:30px;
    left:90px;
    top:98px;
    opacity:.92;
    animation-delay:.75s;
}

.cloud-small::before {
    width:33px;
    height:33px;
    left:8px;
    top:-16px;
}

.cloud-small::after {
    width:40px;
    height:40px;
    right:8px;
    top:-19px;
}

/* rain */

.weather-live.rainy .rain-drop,
.weather-live.storm .rain-drop {
    display:block;
}

.rain-drop {
    position:absolute;
    width:4px;
    height:18px;
    top:119px;
    border-radius:999px;
    background:linear-gradient(to bottom,#89d0ff,#2d82cc);
    opacity:0;
    animation:rainFall 1.1s linear infinite;
}

.drop1 { left:55px; animation-delay:0s; }
.drop2 { left:78px; animation-delay:.18s; }
.drop3 { left:101px; animation-delay:.36s; }
.drop4 { left:124px; animation-delay:.54s; }

/* lightning */

.weather-live.storm .lightning {
    display:block;
}

.lightning {
    position:absolute;
    width:25px;
    height:54px;
    left:89px;
    top:102px;
    background:#ffd84c;
    clip-path:polygon(40% 0,100% 0,62% 42%,100% 42%,26% 100%,42% 58%,0 58%);
    filter:drop-shadow(0 0 11px rgba(255,218,70,.82));
    animation:lightningFlash 2.2s infinite;
}

.weather-live-info {
    position:relative;
    z-index:1;
}

.weather-live-title {
    font-size:2.25rem;
    line-height:1.05;
    font-weight:800;
    letter-spacing:-.045em;
    color:var(--green-950);
}

.weather-live-location {
    margin-top:.3rem;
    color:var(--muted);
    font-size:.84rem;
}

.weather-live-badge {
    display:inline-flex;
    align-items:center;
    gap:.38rem;
    margin-top:.8rem;
    padding:.43rem .75rem;
    border-radius:999px;
    font-size:.72rem;
    font-weight:800;
}

.weather-live-badge.safe {
    background:var(--ok-bg);
    color:var(--ok);
}

.weather-live-badge.rain {
    background:var(--blue-bg);
    color:var(--blue);
}

.weather-live-badge.warn {
    background:var(--warn-bg);
    color:var(--warn);
}

.weather-live-stats {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:.7rem;
    margin-top:1rem;
}

.weather-stat {
    padding:.85rem .9rem;
    min-height:76px;
    border-radius:14px;
    background:rgba(255,255,255,.72);
    border:1px solid rgba(255,255,255,.9);
    backdrop-filter:blur(6px);
}

.weather-stat span {
    display:block;
    color:var(--muted);
    font-size:.64rem;
    text-transform:uppercase;
    letter-spacing:.04em;
    margin-bottom:.28rem;
}

.weather-stat strong {
    color:var(--green-950);
    font-size:1rem;
}

.weather-live-forecast {
    margin-top:.85rem;
    font-size:.75rem;
    font-weight:800;
    color:var(--green-900);
}

/* FORECAST */

.forecast-grid {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,280px));
    gap:14px;
    margin-bottom:18px;
}

.forecast-card {
    background:var(--surface-soft);
    border:1px solid var(--line);
    border-radius:15px;
    padding:16px;
}

.forecast-card .label {
    color:var(--muted);
    font-size:12px;
}

.forecast-card .value {
    margin:.55rem 0;
    font-size:27px;
    font-weight:800;
    letter-spacing:-.04em;
    color:var(--green-950);
}

/* INFO */

.info {
    margin-bottom:18px;
    padding:16px 18px;
    border-radius:14px;
    background:#eef7ef;
    border:1px solid #d8e9dc;
    line-height:1.55;
    font-size:13px;
}

.info.rain {
    background:#e9f3ff;
    border-color:#d3e5fa;
}

/* DETAIL */

.weather-main {
    display:grid;
    grid-template-columns:1.05fr .95fr;
    gap:18px;
    margin-bottom:18px;
}

.weather-summary-copy {
    color:var(--muted);
    line-height:1.65;
    font-size:13px;
    margin-top:.75rem;
}

.detail-row {
    display:flex;
    justify-content:space-between;
    gap:20px;
    padding:13px 0;
    border-bottom:1px solid #edf1ee;
    font-size:13px;
}

.detail-row:last-child {
    border-bottom:none;
}

.detail-row .label {
    color:var(--muted);
}

.detail-row .value {
    font-weight:800;
    text-align:right;
    color:var(--green-950);
}

/* TABLES */

.table-wrap {
    overflow:auto;
    border:1px solid var(--line);
    border-radius:14px;
}

table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    min-width:720px;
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
    padding:12px;
    border-bottom:1px solid var(--line);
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

.weather-history-condition {
    display:flex;
    align-items:center;
    gap:.5rem;
}

.weather-history-icon {
    width:30px;
    height:30px;
    border-radius:9px;
    display:grid;
    place-items:center;
    background:var(--green-50);
    flex:0 0 auto;
    font-size:16px;
}

.weather-number {
    font-weight:800;
    color:#26372d;
    font-variant-numeric:tabular-nums;
}

.history-head {
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:1rem;
    margin-bottom:14px;
}

.history-note {
    color:var(--muted);
    font-size:11px;
    padding:.5rem .7rem;
    border-radius:10px;
    background:var(--green-50);
    border:1px solid #e0eee3;
    white-space:nowrap;
}

.history-table-wrap {
    max-height:620px;
}

.empty {
    text-align:center;
    color:var(--muted);
    padding:30px;
}

/* ANIMATIONS */

@keyframes sunPulse {
    0%,100% { transform:scale(1); }
    50% { transform:scale(1.09); }
}

@keyframes sunSpin {
    from { transform:rotate(0deg); }
    to { transform:rotate(360deg); }
}

@keyframes cloudFloat {
    0%,100% { transform:translate(0,0); }
    50% { transform:translate(7px,-6px); }
}

@keyframes rainFall {
    0% { transform:translateY(0); opacity:0; }
    20% { opacity:1; }
    100% { transform:translateY(38px); opacity:0; }
}

@keyframes lightningFlash {
    0%,100% { opacity:0; transform:scale(1); }
    7% { opacity:1; transform:scale(1.05); }
    11% { opacity:.15; }
    15% { opacity:1; }
    19% { opacity:0; }
}

/* RESPONSIVE */

@media(max-width:1100px) {
    .cards {
        grid-template-columns:repeat(2,1fr);
    }

    .weather-main {
        grid-template-columns:1fr;
    }
}

@media(max-width:800px) {
    .weather-live {
        grid-template-columns:1fr;
    }

    .weather-art {
        justify-content:flex-start;
    }

    .weather-live-stats {
        grid-template-columns:1fr;
    }

    .forecast-grid {
        grid-template-columns:1fr;
    }
}

@media(max-width:760px) {
    .cards {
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

    .panel {
        padding:16px;
    }

    .weather-live-title {
        font-size:1.7rem;
    }

    .history-head {
        flex-direction:column;
    }

    .history-note {
        white-space:normal;
    }
}


/* =====================================================
   COMPACT RINGKASAN & DETAIL CUACA
===================================================== */

.weather-main {
    align-items:start;
    gap:14px;
}

.weather-main .panel {
    margin-bottom:0;
    padding:16px;
    border-radius:16px;
}

.weather-main .panel h2 {
    font-size:15px;
    margin-bottom:3px;
}

.weather-main .panel-subtitle {
    margin-bottom:10px;
    font-size:11px;
}

.weather-summary-copy {
    margin-top:.35rem;
    font-size:12px;
    line-height:1.55;
}

.weather-main .panel:last-child {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    column-gap:18px;
    align-content:start;
}

.weather-main .panel:last-child > h2,
.weather-main .panel:last-child > .panel-subtitle {
    grid-column:1 / -1;
}

.weather-main .detail-row {
    padding:8px 0;
    font-size:12px;
    gap:10px;
}

.weather-main .detail-row .value {
    max-width:58%;
    line-height:1.35;
}

.info {
    padding:12px 15px;
    margin-bottom:14px;
    font-size:12px;
}

@media(max-width:900px) {

    .weather-main .panel:last-child {
        grid-template-columns:1fr;
    }

    .weather-main .detail-row .value {
        max-width:62%;
    }
}

</style>

</head>

<body>

<?php
$activePage = 'cuaca';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="isi">

        <?php
$topNavTitle = 'Cuaca';
$topNavSubtitle = 'Cuaca live mengikuti koordinat terakhir perangkat SmartGrow';
$topNavStatusText = $online ? 'ESP32 Online' : 'ESP32 Offline';
$topNavStatusClass = $online ? 'ok' : 'bad';
require __DIR__ . '/includes/topnav.php';
?>


        <div class="content">

            <section class="panel location-panel">

                <div>

                    <div class="location-title">

                        <span class="location-icon">
                            <i class="bi bi-geo-alt-fill"></i>
                        </span>

                        <span>Lokasi Perangkat SmartGrow</span>

                    </div>

                    <div class="location-meta">

                        <span>
                            Latitude:
                            <strong id="deviceLatitude">
                                <?= $device['latitude'] !== null
                                    ? e(number_format((float)$device['latitude'], 6, '.', ''))
                                    : '-' ?>
                            </strong>
                        </span>

                        <span>
                            Longitude:
                            <strong id="deviceLongitude">
                                <?= $device['longitude'] !== null
                                    ? e(number_format((float)$device['longitude'], 6, '.', ''))
                                    : '-' ?>
                            </strong>
                        </span>

                        <span>
                            Diperbarui:
                            <strong id="deviceLocationUpdated">
                                <?= !empty($device['location_updated_at'])
                                    ? e((string)$device['location_updated_at'])
                                    : 'Belum pernah' ?>
                            </strong>
                        </span>

                    </div>

                    <div
                        id="locationMessage"
                        class="location-message"
                    >
                        Buka halaman ini dari HP di dekat alat, lalu tekan tombol untuk memperbarui koordinat.
                    </div>

                </div>


                <div class="location-actions">

                    <span class="badge <?= (
                        $weatherLive
                        && ($weatherLive['location_source'] ?? '') === 'BROWSER_GEOLOCATION'
                    ) ? 'green' : 'orange' ?>">

                        <i class="bi bi-crosshair"></i>

                        <?= (
                            $weatherLive
                            && ($weatherLive['location_source'] ?? '') === 'BROWSER_GEOLOCATION'
                        )
                            ? 'Lokasi perangkat aktif'
                            : 'Fallback Parepare' ?>

                    </span>

                    <button
                        type="button"
                        class="location-update-btn"
                        id="updateLocationBtn"
                    >
                        <i class="bi bi-geo-alt"></i>
                        Perbarui Lokasi Alat
                    </button>

                </div>

            </section>


            <?php if ($weatherLive): ?>

                <?php
                    $currentCondition =
                        (string)$weatherLive[
                            'current'
                        ][
                            'condition'
                        ];

                    $currentIsRaining =
                        (bool)$weatherLive[
                            'current'
                        ][
                            'is_raining'
                        ];

                    $rainExpected =
                        (bool)$weatherLive[
                            'forecast'
                        ][
                            'rain_expected'
                        ];

                    $rainProbability =
                        (int)$weatherLive[
                            'forecast'
                        ][
                            'rain_probability_max'
                        ];

                    $visualType =
                        weatherVisualType(
                            $currentCondition,
                            $currentIsRaining
                        );
                ?>


                <!-- LIVE WEATHER ANIMATION -->

                <section class="panel weather-live-panel">

                    <div class="weather-live-head">

                        <h2>Kondisi Cuaca Saat Ini</h2>

                        <p class="panel-subtitle">
                            Data live Open-Meteo berdasarkan koordinat terakhir perangkat.
                        </p>

                    </div>


                    <div class="weather-live <?= e($visualType) ?>">

                        <div class="weather-art">

                            <div class="weather-scene">

                                <div class="sun"></div>

                                <div class="cloud cloud-main"></div>
                                <div class="cloud cloud-small"></div>

                                <div class="rain-drop drop1"></div>
                                <div class="rain-drop drop2"></div>
                                <div class="rain-drop drop3"></div>
                                <div class="rain-drop drop4"></div>

                                <div class="lightning"></div>

                            </div>

                        </div>


                        <div class="weather-live-info">

                            <div class="weather-live-title">
                                <?= e(
                                    weatherLabel(
                                        $currentCondition
                                    )
                                ) ?>
                            </div>

                            <div class="weather-live-location">
                                <?= e($weatherLive['location']) ?>
                            </div>


                            <div class="weather-live-badge <?= $currentIsRaining
                                ? 'rain'
                                : (
                                    $rainExpected
                                        ? 'warn'
                                        : 'safe'
                                ) ?>">

                                <i class="bi <?= $currentIsRaining
                                    ? 'bi-cloud-rain-fill'
                                    : (
                                        $rainExpected
                                            ? 'bi-exclamation-circle-fill'
                                            : 'bi-check-circle-fill'
                                    ) ?>"></i>

                                <?= $currentIsRaining
                                    ? 'Sedang hujan'
                                    : (
                                        $rainExpected
                                            ? 'Hujan diperkirakan'
                                            : 'Tidak hujan'
                                    ) ?>

                            </div>


                            <div class="weather-live-stats">

                                <div class="weather-stat">

                                    <span>Suhu</span>

                                    <strong>
                                        <?= $weatherLive['current']['temperature'] !== null
                                            ? number_format(
                                                (float)$weatherLive['current']['temperature'],
                                                1,
                                                ',',
                                                '.'
                                            ) . ' °C'
                                            : '-' ?>
                                    </strong>

                                </div>


                                <div class="weather-stat">

                                    <span>Kelembapan</span>

                                    <strong>
                                        <?= $weatherLive['current']['humidity'] !== null
                                            ? number_format(
                                                (float)$weatherLive['current']['humidity'],
                                                1,
                                                ',',
                                                '.'
                                            ) . '%'
                                            : '-' ?>
                                    </strong>

                                </div>


                                <div class="weather-stat">

                                    <span>Status</span>

                                    <strong>
                                        <?= $currentIsRaining
                                            ? 'Hujan'
                                            : (
                                                $rainExpected
                                                    ? 'Waspada'
                                                    : 'Aman'
                                            ) ?>
                                    </strong>

                                </div>

                            </div>


                            <div class="weather-live-forecast">

                                Peluang hujan 3 jam ke depan:
                                <?= $rainProbability ?>%

                            </div>

                        </div>

                    </div>

                </section>


                <!-- SUMMARY -->

                <section class="cards">

                    <div class="card">

                        <div class="card-label">
                            Kondisi Cuaca
                        </div>

                        <div class="card-value">
                            <?= e(
                                weatherLabel(
                                    $currentCondition
                                )
                            ) ?>
                        </div>

                        <span class="badge <?= weatherClass($currentCondition) ?>">
                            <?= e(
                                weatherLabel(
                                    $currentCondition
                                )
                            ) ?>
                        </span>

                    </div>


                    <div class="card">

                        <div class="card-label">
                            Deteksi Hujan
                        </div>

                        <div class="card-value">
                            <?= $currentIsRaining
                                ? 'Hujan'
                                : 'Tidak' ?>
                        </div>

                        <span class="badge <?= $currentIsRaining ? 'blue' : 'green' ?>">
                            <?= $currentIsRaining
                                ? 'Hujan Terdeteksi'
                                : 'Tidak Hujan' ?>
                        </span>

                    </div>


                    <div class="card">

                        <div class="card-label">
                            Suhu Udara
                        </div>

                        <div class="card-value">
                            <?= $weatherLive['current']['temperature'] !== null
                                ? number_format(
                                    (float)$weatherLive['current']['temperature'],
                                    1,
                                    ',',
                                    '.'
                                ) . '°C'
                                : '-' ?>
                        </div>

                        <span class="badge gray">
                            Temperatur
                        </span>

                    </div>


                    <div class="card">

                        <div class="card-label">
                            Kelembapan Udara
                        </div>

                        <div class="card-value">
                            <?= $weatherLive['current']['humidity'] !== null
                                ? number_format(
                                    (float)$weatherLive['current']['humidity'],
                                    1,
                                    ',',
                                    '.'
                                ) . '%'
                                : '-' ?>
                        </div>

                        <span class="badge gray">
                            Humidity
                        </span>

                    </div>

                </section>


                <!-- FORECAST -->

                <section class="panel">

                    <h2>Prediksi Hujan 3 Jam Ke Depan</h2>

                    <p class="panel-subtitle">
                        Lokasi:
                        <?= e($weatherLive['location']) ?>
                        • Sumber:
                        <?= e($weatherLive['source']) ?>
                    </p>


                    <div class="forecast-grid">

                        <div class="forecast-card">

                            <div class="label">
                                Peluang Hujan Maksimum
                            </div>

                            <div class="value">
                                <?= $rainProbability ?>%
                            </div>

                            <span class="badge <?= $rainExpected ? 'blue' : 'green' ?>">
                                <?= $rainExpected
                                    ? 'Hujan Diperkirakan'
                                    : 'Tidak Ada Indikasi Hujan' ?>
                            </span>

                        </div>


                        <div class="forecast-card">

                            <div class="label">
                                Ambang SmartGrow
                            </div>

                            <div class="value">
                                <?= (int)$weatherLive[
                                    'forecast'
                                ][
                                    'threshold_percent'
                                ] ?>%
                            </div>

                            <span class="badge gray">
                                Batas penundaan AUTO
                            </span>

                        </div>

                    </div>


                    <?php if (
                        !empty(
                            $weatherLive[
                                'forecast'
                            ][
                                'rows'
                            ]
                        )
                    ): ?>

                        <div class="table-wrap">

                            <table>

                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Peluang Hujan</th>
                                        <th>Presipitasi</th>
                                    </tr>
                                </thead>

                                <tbody>

                                <?php foreach (
                                    $weatherLive[
                                        'forecast'
                                    ][
                                        'rows'
                                    ]
                                    as $forecastRow
                                ): ?>

                                    <?php
                                        $forecastTime =
                                            splitWeatherDateTime(
                                                (string)$forecastRow[
                                                    'time'
                                                ]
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
                                                        <?= e(
                                                            $forecastTime[
                                                                'time'
                                                            ]
                                                        ) ?>
                                                    </div>

                                                    <div class="time-date">
                                                        <?= e(
                                                            $forecastTime[
                                                                'date'
                                                            ]
                                                        ) ?>
                                                    </div>
                                                </div>

                                            </div>

                                        </td>

                                        <td>
                                            <span class="weather-number">
                                                <?= (int)$forecastRow[
                                                    'rain_probability'
                                                ] ?>%
                                            </span>
                                        </td>

                                        <td>
                                            <span class="weather-number">
                                                <?= number_format(
                                                    (float)$forecastRow[
                                                        'precipitation'
                                                    ],
                                                    1,
                                                    ',',
                                                    '.'
                                                ) ?> mm
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </section>


                <!-- INFO -->

                <div class="info <?= (
                    $currentIsRaining
                    || $rainExpected
                ) ? 'rain' : '' ?>">

                    <?php if ($currentIsRaining): ?>

                        <strong>
                            Hujan sedang terdeteksi di lokasi perangkat.
                        </strong>
                        SmartGrow akan mempertimbangkan kondisi ini
                        untuk menunda penyiraman otomatis.

                    <?php elseif ($rainExpected): ?>

                        <strong>
                            Hujan diperkirakan dalam 3 jam ke depan.
                        </strong>
                        Peluang hujan maksimum
                        <?= $rainProbability ?>%.
                        SmartGrow dapat menunda penyiraman otomatis.

                    <?php else: ?>

                        <strong>
                            Tidak ada indikasi hujan signifikan.
                        </strong>
                        Keputusan penyiraman dapat dilanjutkan
                        berdasarkan kelembapan tanah dan kelayakan air.

                    <?php endif; ?>

                </div>


                <!-- DETAIL -->

                <section class="weather-main">

                    <div class="panel">

                        <h2>Ringkasan Cuaca</h2>

                        <p class="panel-subtitle">
                            Kondisi lingkungan yang digunakan SmartGrow.
                        </p>

                        <div class="weather-summary-copy">

                            Saat ini kondisi cuaca di lokasi perangkat adalah
                            <strong>
                                <?= e(
                                    weatherLabel(
                                        $currentCondition
                                    )
                                ) ?>
                            </strong>.

                            <?php if ($currentIsRaining): ?>

                                Hujan sedang terdeteksi sehingga penyiraman
                                otomatis dapat ditunda.

                            <?php elseif ($rainExpected): ?>

                                Sistem mendeteksi potensi hujan dalam
                                3 jam ke depan.

                            <?php else: ?>

                                Tidak ada indikasi hujan signifikan
                                dalam periode prediksi.

                            <?php endif; ?>

                        </div>

                    </div>


                    <div class="panel">

                        <h2>Detail Pembacaan</h2>

                        <p class="panel-subtitle">
                            Informasi cuaca dan prediksi hujan terbaru.
                        </p>

                        <div class="detail-row">
                            <span class="label">Kondisi</span>
                            <span class="value">
                                <?= e(
                                    weatherLabel(
                                        $currentCondition
                                    )
                                ) ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="label">Status Hujan</span>
                            <span class="value">
                                <?= $currentIsRaining
                                    ? 'Terdeteksi'
                                    : 'Tidak Terdeteksi' ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="label">Suhu</span>
                            <span class="value">
                                <?= $weatherLive['current']['temperature'] !== null
                                    ? number_format(
                                        (float)$weatherLive['current']['temperature'],
                                        1,
                                        ',',
                                        '.'
                                    ) . ' °C'
                                    : '-' ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="label">Kelembapan Udara</span>
                            <span class="value">
                                <?= $weatherLive['current']['humidity'] !== null
                                    ? number_format(
                                        (float)$weatherLive['current']['humidity'],
                                        1,
                                        ',',
                                        '.'
                                    ) . ' %'
                                    : '-' ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="label">Peluang Hujan 3 Jam</span>
                            <span class="value">
                                <?= $rainProbability ?>%
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="label">Prediksi Hujan</span>
                            <span class="value">
                                <?= $rainExpected
                                    ? 'Diperkirakan'
                                    : 'Tidak Diperkirakan' ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="label">Waktu Pembacaan</span>
                            <span class="value">
                                <?= e(
                                    $weatherLive[
                                        'current'
                                    ][
                                        'time'
                                    ]
                                    ?? '-'
                                ) ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="label">Koordinat</span>
                            <span class="value">
                                <?= e(
                                    number_format(
                                        (float)$weatherLive['latitude'],
                                        6,
                                        '.',
                                        ''
                                    )
                                    . ', '
                                    . number_format(
                                        (float)$weatherLive['longitude'],
                                        6,
                                        '.',
                                        ''
                                    )
                                ) ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="label">Sumber Lokasi</span>
                            <span class="value">
                                <?= (($weatherLive['location_source'] ?? '') === 'BROWSER_GEOLOCATION')
                                    ? 'Geolocation HP / Browser'
                                    : 'Fallback Parepare' ?>
                            </span>
                        </div>

                        <div class="detail-row">
                            <span class="label">Lokasi</span>
                            <span class="value">
                                <?= e(
                                    $weatherLive[
                                        'location'
                                    ]
                                ) ?>
                            </span>
                        </div>

                    </div>

                </section>

            <?php else: ?>

                <div class="panel">

                    <div class="empty">

                        <?= e(
                            $weatherError
                            ?? 'Data cuaca live lokasi perangkat belum tersedia.'
                        ) ?>

                    </div>

                </div>

            <?php endif; ?>

            <!-- HISTORY -->

            <section class="panel table-panel">

                <div class="history-head">

                    <div>

                        <h2>Riwayat Cuaca</h2>

                        <p class="panel-subtitle">
                            30 data cuaca terakhir yang tersimpan saat
                            SmartGrow menerima data ESP32.
                        </p>

                    </div>

                    <div class="history-note">
                        <i class="bi bi-info-circle"></i>
                        Header tabel tetap terlihat saat digulir
                    </div>

                </div>


                <?php if ($history): ?>

                    <div class="table-wrap history-table-wrap">

                        <table>

                            <thead>

                                <tr>
                                    <th>Waktu</th>
                                    <th>Kondisi</th>
                                    <th>Status Hujan</th>
                                    <th>Suhu</th>
                                    <th>Kelembapan</th>
                                </tr>

                            </thead>

                            <tbody>

                            <?php foreach ($history as $row): ?>

                                <?php
                                    $historyTime =
                                        splitWeatherDateTime(
                                            $row[
                                                'recorded_at'
                                            ]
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
                                                    <?= e(
                                                        $historyTime[
                                                            'time'
                                                        ]
                                                    ) ?>
                                                </div>

                                                <div class="time-date">
                                                    <?= e(
                                                        $historyTime[
                                                            'date'
                                                        ]
                                                    ) ?>
                                                </div>

                                            </div>

                                        </div>

                                    </td>


                                    <td>

                                        <div class="weather-history-condition">

                                            <div class="weather-history-icon">
                                                <?= weatherIcon(
                                                    $row[
                                                        'weather_condition'
                                                    ]
                                                ) ?>
                                            </div>

                                            <span class="badge <?= weatherClass(
                                                $row[
                                                    'weather_condition'
                                                ]
                                            ) ?>">

                                                <?= e(
                                                    weatherLabel(
                                                        $row[
                                                            'weather_condition'
                                                        ]
                                                    )
                                                ) ?>

                                            </span>

                                        </div>

                                    </td>


                                    <td>

                                        <?php if (
                                            (bool)$row[
                                                'is_raining'
                                            ]
                                        ): ?>

                                            <span class="badge blue">
                                                <i class="bi bi-cloud-rain-fill"></i>
                                                Hujan
                                            </span>

                                        <?php else: ?>

                                            <span class="badge green">
                                                <i class="bi bi-check-circle-fill"></i>
                                                Tidak Hujan
                                            </span>

                                        <?php endif; ?>

                                    </td>


                                    <td>

                                        <span class="weather-number">

                                            <?= $row[
                                                'air_temperature'
                                            ] !== null

                                                ? number_format(
                                                    (float)$row[
                                                        'air_temperature'
                                                    ],
                                                    1,
                                                    ',',
                                                    '.'
                                                ) . ' °C'

                                                : '-' ?>

                                        </span>

                                    </td>


                                    <td>

                                        <span class="weather-number">

                                            <?= $row[
                                                'air_humidity'
                                            ] !== null

                                                ? number_format(
                                                    (float)$row[
                                                        'air_humidity'
                                                    ],
                                                    1,
                                                    ',',
                                                    '.'
                                                ) . '%'

                                                : '-' ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty">
                        Belum ada riwayat cuaca tersimpan.
                        Data live lokasi perangkat tetap tersedia di bagian atas.
                    </div>

                <?php endif; ?>

            </section>

        </div>

</div>


<script>
const LOCATION_CSRF =
    <?= json_encode($csrf, JSON_UNESCAPED_UNICODE) ?>;

const locationButton =
    document.getElementById('updateLocationBtn');

const locationMessage =
    document.getElementById('locationMessage');


function setLocationMessage(message, type = '') {
    if (!locationMessage) {
        return;
    }

    locationMessage.textContent = message;
    locationMessage.className =
        'location-message'
        + (type ? ' ' + type : '');
}


async function saveDeviceLocation(
    latitude,
    longitude
) {
    const response = await fetch(
        'api/update_location.php',
        {
            method: 'POST',
            headers: {
                'Content-Type':
                    'application/json'
            },
            body: JSON.stringify({
                csrf: LOCATION_CSRF,
                device_code: 'SG-001',
                latitude,
                longitude
            })
        }
    );

    const data = await response.json();

    if (!response.ok || !data.ok) {
        throw new Error(
            data.message
            || data.error
            || 'Lokasi gagal disimpan.'
        );
    }

    return data;
}


if (locationButton) {
    locationButton.addEventListener(
        'click',
        () => {
            if (!navigator.geolocation) {
                setLocationMessage(
                    'Browser ini tidak mendukung Geolocation.',
                    'bad'
                );

                return;
            }

            locationButton.disabled = true;
            locationButton.innerHTML =
                '<i class="bi bi-arrow-repeat"></i> Membaca lokasi...';

            setLocationMessage(
                'Meminta lokasi perangkat. Izinkan akses lokasi pada browser.'
            );

            navigator.geolocation.getCurrentPosition(
                async position => {
                    try {
                        const latitude =
                            position.coords.latitude;

                        const longitude =
                            position.coords.longitude;

                        setLocationMessage(
                            'Koordinat ditemukan. Menyimpan lokasi...'
                        );

                        await saveDeviceLocation(
                            latitude,
                            longitude
                        );

                        setLocationMessage(
                            'Lokasi alat berhasil diperbarui. Memuat cuaca lokasi baru...',
                            'ok'
                        );

                        setTimeout(
                            () => window.location.reload(),
                            800
                        );

                    } catch (error) {
                        locationButton.disabled = false;
                        locationButton.innerHTML =
                            '<i class="bi bi-geo-alt"></i> Perbarui Lokasi Alat';

                        setLocationMessage(
                            error.message
                            || 'Lokasi gagal diperbarui.',
                            'bad'
                        );
                    }
                },

                error => {
                    locationButton.disabled = false;
                    locationButton.innerHTML =
                        '<i class="bi bi-geo-alt"></i> Perbarui Lokasi Alat';

                    let message =
                        'Lokasi tidak dapat dibaca.';

                    if (error.code === 1) {
                        message =
                            'Izin lokasi ditolak. Aktifkan izin lokasi browser.';
                    } else if (error.code === 2) {
                        message =
                            'Posisi belum tersedia. Aktifkan GPS/lokasi di HP.';
                    } else if (error.code === 3) {
                        message =
                            'Pembacaan lokasi terlalu lama. Coba lagi.';
                    }

                    if (!window.isSecureContext) {
                        message +=
                            ' Geolocation HP umumnya memerlukan HTTPS.';
                    }

                    setLocationMessage(
                        message,
                        'bad'
                    );
                },

                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 0
                }
            );
        }
    );
}
</script>

</body>

</html>