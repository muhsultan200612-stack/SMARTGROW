<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = require_operator();
$isSuperadmin = is_superadmin($user);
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
        mode,
        pump_state,
        pump1_state,
        pump2_state,
        pump3_state,
        is_online,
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
| STATUS ONLINE
|--------------------------------------------------------------------------
*/

$online = false;

if (!empty($device['last_seen'])) {

    $lastSeenTimestamp = strtotime($device['last_seen']);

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
| COMMAND TERAKHIR
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        source,
        command,
        pump_no,
        duration_sec,
        status,
        created_at,
        executed_at
    FROM pump_commands
    WHERE device_id = ?
    ORDER BY id DESC
    LIMIT 1
");

$stmt->execute([$deviceId]);

$lastCommand = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;


/*
|--------------------------------------------------------------------------
| COMMAND AKTIF
|--------------------------------------------------------------------------
| Berguna saat demo untuk melihat apakah masih ada command yang
| menunggu atau sudah diambil ESP32.
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        source,
        command,
        pump_no,
        duration_sec,
        status,
        created_at
    FROM pump_commands
    WHERE device_id = ?
      AND status IN ('PENDING', 'SENT')
    ORDER BY id ASC
    LIMIT 1
");

$stmt->execute([
    $deviceId
]);

$activeCommand =
    $stmt->fetch(PDO::FETCH_ASSOC)
    ?: null;


/*
|--------------------------------------------------------------------------
| RIWAYAT COMMAND
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        source,
        command,
        pump_no,
        duration_sec,
        status,
        created_at,
        executed_at
    FROM pump_commands
    WHERE device_id = ?
    ORDER BY id DESC
    LIMIT 20
");

$stmt->execute([$deviceId]);

$commands = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| RIWAYAT POMPA
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        pump_no,
        pump_state,
        source,
        reason,
        recorded_at
    FROM pump_logs
    WHERE device_id = ?
    ORDER BY id DESC
    LIMIT 20
");

$stmt->execute([$deviceId]);

$pumpLogs = $stmt->fetchAll(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| HELPER HTML
|--------------------------------------------------------------------------
*/

function commandLabel(string $command): string
{
    return match ($command) {
        'PUMP_ON'     => 'Nyalakan Pompa',
        'PUMP_OFF'    => 'Matikan Pompa',
        'MODE_AUTO'   => 'Mode AUTO',
        'MODE_MANUAL' => 'Mode MANUAL',
        default       => $command
    };
}

function pumpLabel(?int $pumpNo): string
{
    if ($pumpNo === null) {
        return 'Semua / Mode';
    }

    return 'Pompa ' . $pumpNo;
}


function statusClass(string $status): string
{
    return match (strtoupper($status)) {
        'DONE'    => 'green',
        'SENT'    => 'blue',
        'PENDING' => 'orange',
        'EXPIRED' => 'red',
        default   => 'gray'
    };
}


function sourceLabel(?string $source): string
{
    return match (strtoupper((string)$source)) {
        'AUTO' => 'AUTO',
        'WEB' => 'WEB / MANUAL',
        default => strtoupper((string)$source) ?: '-'
    };
}


function splitPumpDateTime(?string $value): array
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

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Status Pompa — SmartGrow</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/sidebar.css">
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

    --bad:#b23b35;
    --bad-bg:#fde6e3;

    --blue:#356a9a;
    --blue-bg:#e8f2fb;

    --na:#66736c;
    --na-bg:#edf1ef;

    --shadow:0 10px 30px rgba(16,51,34,.06);
    --shadow-hover:0 14px 34px rgba(16,51,34,.10);

    --radius:18px;
    --sisi:248px;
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

.main {
    margin-left:var(--sisi);
    width:calc(100% - var(--sisi));
    min-height:100vh;
}

.topbar {
    background:rgba(255,255,255,.96);
    border-bottom:1px solid var(--line);
    padding:18px 25px;
    display:flex;
    align-items:center;
    justify-content:space-between;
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
    gap:.33rem;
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
    background:var(--bad-bg);
    color:var(--bad);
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
    background:var(--na-bg);
    color:var(--na);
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
    min-height:132px;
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
    width:78px;
    height:78px;
    right:-24px;
    top:-26px;
    border-radius:50%;
    background:rgba(63,153,96,.07);
}

.card-head {
    display:flex;
    align-items:center;
    gap:.55rem;
    color:var(--muted);
    font-size:12px;
    font-weight:700;
}

.card-icon {
    width:32px;
    height:32px;
    display:grid;
    place-items:center;
    flex:0 0 auto;
    border-radius:10px;
    color:var(--green-700);
    background:var(--green-100);
}

.card-value {
    font-size:25px;
    line-height:1.15;
    font-weight:800;
    letter-spacing:-.035em;
    margin:.65rem 0 .5rem;
    color:var(--green-950);
}

.card-value.command {
    font-size:16px;
    line-height:1.35;
    letter-spacing:-.01em;
}

/* PANELS */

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
    margin:0 0 16px;
    color:var(--muted);
    font-size:12px;
}

/* ACTIVE COMMAND */

.active-command {
    border-color:#d8e7f5;
    background:
        linear-gradient(
            145deg,
            #ffffff,
            #f7fbff
        );
}

.active-command-grid {
    display:grid;
    grid-template-columns:1.35fr .8fr .8fr;
    gap:12px;
}

.active-command-item {
    border:1px solid var(--line);
    border-radius:14px;
    background:#fff;
    padding:14px;
}

.active-command-label {
    color:var(--muted);
    font-size:11px;
    margin-bottom:.35rem;
}

.active-command-value {
    color:var(--green-950);
    font-size:14px;
    font-weight:800;
}

/* OFFLINE NOTICE */

.offline-note {
    padding:15px 17px;
    border-radius:14px;
    background:var(--warn-bg);
    border:1px solid #f1e0b9;
    margin-bottom:18px;
    display:flex;
    align-items:flex-start;
    gap:.75rem;
}

.offline-note-icon {
    width:34px;
    height:34px;
    display:grid;
    place-items:center;
    border-radius:10px;
    color:var(--warn);
    background:#fff8ea;
    flex:0 0 auto;
}

.offline-note strong {
    display:block;
    color:#6d490c;
    font-size:13px;
    margin-bottom:.15rem;
}

.offline-note span {
    color:#7d663b;
    font-size:12px;
    line-height:1.5;
}

/* DETAILS */

.grid {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:18px;
}

.detail-row {
    display:flex;
    justify-content:space-between;
    gap:20px;
    padding:11px 0;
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

/* HISTORY */

.history-head {
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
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

.table-wrap {
    overflow:auto;
    border:1px solid var(--line);
    border-radius:14px;
    max-height:560px;
}

table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    min-width:900px;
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

.command-cell {
    display:flex;
    align-items:center;
    gap:.55rem;
}

.command-icon {
    width:30px;
    height:30px;
    display:grid;
    place-items:center;
    border-radius:9px;
    background:var(--green-50);
    color:var(--green-700);
    flex:0 0 auto;
}

.command-title {
    font-weight:800;
    color:#26372d;
}

.command-id {
    color:var(--muted);
    font-size:10px;
}

.time-cell {
    display:flex;
    align-items:center;
    gap:.55rem;
}

.time-icon {
    width:30px;
    height:30px;
    display:grid;
    place-items:center;
    border-radius:9px;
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
}

.reason-cell {
    max-width:360px;
    white-space:normal;
    line-height:1.45;
    color:#425149;
}

.empty {
    padding:28px;
    text-align:center;
    color:var(--muted);
}

/* RESPONSIVE */

@media(max-width:1100px) {
    .cards {
        grid-template-columns:repeat(2,1fr);
    }

    .grid {
        grid-template-columns:1fr;
    }

    .active-command-grid {
        grid-template-columns:1fr;
    }
}

@media(max-width:760px) {
    .main {
        margin-left:0;
        width:100%;
    }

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
    }

    .history-head {
        flex-direction:column;
    }

    .history-note {
        white-space:normal;
    }
}


/* =========================================================
   STATUS POMPA - REFINEMENT
========================================================= */

/* Kondisi Pompa */
.pump-condition-panel {
    position: relative;
    overflow: hidden;
}

.pump-condition-panel::after {
    content: "";
    position: absolute;
    top: -34px;
    right: -34px;
    width: 118px;
    height: 118px;
    border-radius: 50%;
    background: rgba(47,141,87,.05);
    pointer-events: none;
}

.pump-condition-head {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    margin-bottom: 14px;
}

.pump-condition-title {
    display: flex;
    align-items: flex-start;
    gap: .7rem;
}

.pump-condition-icon {
    width: 38px;
    height: 38px;
    flex: 0 0 38px;
    display: grid;
    place-items: center;
    border-radius: 11px;
    background: var(--green-100);
    color: var(--green-700);
    font-size: 1rem;
}

.pump-condition-head h2 {
    margin-bottom: 3px;
}

.pump-condition-head .panel-subtitle {
    margin-bottom: 0;
}

.pump-live-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 10px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.pump-live-badge.online {
    color: #237640;
    background: #e7f5eb;
}

.pump-live-badge.offline {
    color: #bd4b45;
    background: #fde9e7;
}

.pump-condition-grid {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: repeat(2, minmax(0,1fr));
    gap: 10px;
}

.pump-condition-item {
    min-height: 76px;
    padding: 12px 13px;
    border-radius: 13px;
    border: 1px solid #e4ebe6;
    background: #fbfdfb;
}

.pump-condition-item.wide {
    grid-column: 1 / -1;
}

.pump-condition-label {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--muted);
    font-size: 10px;
    margin-bottom: 7px;
}

.pump-condition-label i {
    color: var(--green-700);
}

.pump-condition-value {
    color: var(--green-950);
    font-size: 13px;
    font-weight: 800;
    line-height: 1.35;
}

.pump-condition-value.big {
    font-size: 17px;
}

.pump-condition-meta {
    margin-top: 3px;
    color: #8a968f;
    font-size: 9px;
}

/* History header lebih visual */
.history-section-icon {
    width: 36px;
    height: 36px;
    flex: 0 0 36px;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: var(--green-100);
    color: var(--green-700);
}

.history-title-wrap {
    display: flex;
    align-items: flex-start;
    gap: .7rem;
}

.history-title-wrap .panel-subtitle {
    margin-bottom: 0;
}

.history-note {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Empty state modern */
.empty-state {
    min-height: 160px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 28px 20px;
    color: var(--muted);
}

.empty-state-icon {
    width: 48px;
    height: 48px;
    margin-bottom: 10px;
    border-radius: 14px;
    display: grid;
    place-items: center;
    background: var(--green-50);
    color: var(--green-700);
    font-size: 1.2rem;
}

.empty-state strong {
    display: block;
    color: #30483a;
    font-size: 13px;
    margin-bottom: 4px;
}

.empty-state span {
    max-width: 420px;
    font-size: 11px;
    line-height: 1.55;
}

/* Tabel history lebih compact */
.table-wrap {
    box-shadow: inset 0 1px 0 rgba(255,255,255,.8);
}

thead th {
    padding: 11px 12px;
}

tbody td {
    padding: 11px 12px;
}

@media (max-width:760px) {
    .pump-condition-head {
        flex-direction: column;
    }

    .pump-condition-grid {
        grid-template-columns: 1fr;
    }

    .pump-condition-item.wide {
        grid-column: auto;
    }
}


/* 3 PUMP MANUAL CONTROL */

.pump-control-panel {
    margin-bottom:18px;
}

.pump-control-head {
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:16px;
    margin-bottom:16px;
}

.pump-control-grid {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:14px;
}

.pump-control-card {
    border:1px solid #e2ebe5;
    border-radius:16px;
    padding:16px;
    background:linear-gradient(180deg,#fff,#f9fcfa);
}

.pump-control-top {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    margin-bottom:14px;
}

.pump-control-name {
    font-size:14px;
    font-weight:800;
    color:var(--green-950);
}

.pump-control-sub {
    margin-top:3px;
    font-size:11px;
    color:var(--muted);
}

.pump-actions {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:8px;
}

.pump-action-btn {
    border:0;
    border-radius:10px;
    padding:9px 10px;
    font-size:11px;
    font-weight:800;
    cursor:pointer;
    transition:.2s;
}

.pump-action-btn.on {
    background:#def2e4;
    color:#207844;
}

.pump-action-btn.off {
    background:#f0f2f1;
    color:#5f6c65;
}

.pump-action-btn:disabled {
    opacity:.45;
    cursor:not-allowed;
}

.pump-control-message {
    margin-top:12px;
    min-height:18px;
    font-size:11px;
    color:var(--muted);
}

@media(max-width:900px) {
    .pump-control-grid {
        grid-template-columns:1fr;
    }
}

</style>

</head>

<body>

<?php
$activePage = 'status_pompa';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="layout">

    <!-- MAIN -->

    <main class="main">

        <?php
$topNavTitle = 'Status Pompa';
$topNavSubtitle = 'Monitoring pompa, mode sistem, dan antrean command SmartGrow';
$topNavStatusText = $online ? 'ESP32 Online' : 'ESP32 Offline';
$topNavStatusClass = $online ? 'ok' : 'bad';
require __DIR__ . '/includes/topnav.php';
?>


        <div class="content">

            <!-- SUMMARY -->

            <section class="cards">

                <div class="card">

                    <div class="card-head">
                        <div class="card-icon">
                            <i class="bi bi-droplet-fill"></i>
                        </div>
                        <span>Status Pompa</span>
                    </div>

                    <div class="card-value">
                        <?= e($device['pump_state']) ?>
                    </div>

                    <?php if ($online): ?>

                        <span class="badge <?= $device['pump_state'] === 'ON' ? 'green' : 'gray' ?>">
                            <i class="bi <?= $device['pump_state'] === 'ON' ? 'bi-play-circle-fill' : 'bi-stop-circle-fill' ?>"></i>
                            <?= $device['pump_state'] === 'ON'
                                ? 'Pompa Menyala'
                                : 'Pompa Mati' ?>
                        </span>

                    <?php else: ?>

                        <span class="badge gray">
                            <i class="bi bi-clock-history"></i>
                            Status terakhir sebelum offline
                        </span>

                    <?php endif; ?>

                </div>


                <div class="card">

                    <div class="card-head">
                        <div class="card-icon">
                            <i class="bi bi-gear-wide-connected"></i>
                        </div>
                        <span>Mode Sistem</span>
                    </div>

                    <div class="card-value">
                        <?= e($device['mode']) ?>
                    </div>

                    <span class="badge blue">
                        <i class="bi <?= $device['mode'] === 'AUTO' ? 'bi-stars' : 'bi-hand-index-thumb' ?>"></i>
                        <?= $device['mode'] === 'AUTO'
                            ? 'Penyiraman Otomatis'
                            : 'Kontrol Manual' ?>
                    </span>

                </div>


                <div class="card">

                    <div class="card-head">
                        <div class="card-icon">
                            <i class="bi bi-cpu"></i>
                        </div>
                        <span>Status ESP32</span>
                    </div>

                    <div class="card-value">
                        <?= $online ? 'Online' : 'Offline' ?>
                    </div>

                    <span class="badge <?= $online ? 'green' : 'red' ?>">
                        <i class="bi <?= $online ? 'bi-wifi' : 'bi-wifi-off' ?>"></i>
                        <?= $online ? 'Terhubung' : 'Tidak Terhubung' ?>
                    </span>

                </div>


                <div class="card">

                    <div class="card-head">
                        <div class="card-icon">
                            <i class="bi bi-terminal"></i>
                        </div>
                        <span>Command Terakhir</span>
                    </div>

                    <div class="card-value command">

                        <?php if ($lastCommand): ?>

                            <?= e(
                                commandLabel(
                                    $lastCommand['command']
                                )
                            ) ?>

                        <?php else: ?>

                            -

                        <?php endif; ?>

                    </div>

                    <?php if ($lastCommand): ?>

                        <span class="badge <?= statusClass($lastCommand['status']) ?>">
                            <?= e($lastCommand['status']) ?>
                        </span>

                    <?php else: ?>

                        <span class="badge gray">
                            Belum Ada
                        </span>

                    <?php endif; ?>

                </div>

            </section>


            <?php if ($activeCommand): ?>

                <section class="panel active-command">

                    <div class="history-head">

                        <div>
                            <h2>Command Sedang Aktif</h2>
                            <p class="panel-subtitle">
                                Perintah ini masih menunggu atau sedang diproses oleh ESP32.
                            </p>
                        </div>

                        <span class="badge <?= statusClass($activeCommand['status']) ?>">
                            <?= e($activeCommand['status']) ?>
                        </span>

                    </div>

                    <div class="active-command-grid">

                        <div class="active-command-item">
                            <div class="active-command-label">Command</div>
                            <div class="active-command-value">
                                #<?= (int)$activeCommand['id'] ?>
                                —
                                <?= e(
                                    commandLabel(
                                        $activeCommand['command']
                                    )
                                ) ?>
                            </div>
                        </div>

                        <div class="active-command-item">
                            <div class="active-command-label">Sumber</div>
                            <div class="active-command-value">
                                <?= e(
                                    sourceLabel(
                                        $activeCommand['source']
                                    )
                                ) ?>
                            </div>
                        </div>

                        <div class="active-command-item">
                            <div class="active-command-label">Dibuat</div>
                            <div class="active-command-value">
                                <?php $activeTime = splitPumpDateTime($activeCommand['created_at']); ?>
                                <?= e($activeTime['time']) ?>
                                <span style="color:var(--muted);font-size:11px;font-weight:600">
                                    • <?= e($activeTime['date']) ?>
                                </span>
                            </div>
                        </div>

                    </div>

                </section>

            <?php endif; ?>


            <?php if (!$online): ?>

                <div class="offline-note">

                    <div class="offline-note-icon">
                        <i class="bi bi-wifi-off"></i>
                    </div>

                    <div>
                        <strong>ESP32 sedang offline</strong>
                        <span>
                            Status pompa dan mode yang tampil merupakan kondisi terakhir yang tersimpan.
                            Setelah ESP32 kembali terhubung, data akan diperbarui oleh poll/ingest.
                        </span>
                    </div>

                </div>

            <?php endif; ?>


            <!-- KONTROL 3 POMPA -->

            <section class="panel pump-control-panel">

                <div class="pump-control-head">

                    <div>
                        <h2>Kontrol Manual 3 Pompa</h2>
                        <p class="panel-subtitle">
                            T1 → Pompa 1, T2 → Pompa 2, T3 → Pompa 3.
                            Kontrol ON/OFF hanya aktif pada MODE MANUAL.
                        </p>
                    </div>

                    <span class="badge <?= $device['mode'] === 'MANUAL' ? 'blue' : 'gray' ?>">
                        <?= e($device['mode']) ?>
                    </span>

                </div>


                <div class="pump-control-grid">

                    <?php for ($pumpNo = 1; $pumpNo <= 3; $pumpNo++): ?>

                        <?php
                            $stateKey =
                                'pump' . $pumpNo . '_state';

                            $state =
                                strtoupper(
                                    (string)(
                                        $device[$stateKey]
                                        ?? 'OFF'
                                    )
                                );
                        ?>

                        <div class="pump-control-card">

                            <div class="pump-control-top">

                                <div>
                                    <div class="pump-control-name">
                                        Pompa <?= $pumpNo ?>
                                    </div>
                                    <div class="pump-control-sub">
                                        T<?= $pumpNo ?> · Relay <?= $pumpNo ?>
                                    </div>
                                </div>

                                <span
                                    class="badge <?= $state === 'ON' ? 'green' : 'gray' ?>"
                                    id="pumpState<?= $pumpNo ?>"
                                >
                                    <?= e($state) ?>
                                </span>

                            </div>


                            <div class="pump-actions">

                                <button
                                    type="button"
                                    class="pump-action-btn on"
                                    data-pump="<?= $pumpNo ?>"
                                    data-command="PUMP_ON"
                                    <?= (!$online || $device['mode'] !== 'MANUAL') ? 'disabled' : '' ?>
                                >
                                    <i class="bi bi-play-fill"></i>
                                    ON
                                </button>

                                <button
                                    type="button"
                                    class="pump-action-btn off"
                                    data-pump="<?= $pumpNo ?>"
                                    data-command="PUMP_OFF"
                                    <?= (!$online || $device['mode'] !== 'MANUAL') ? 'disabled' : '' ?>
                                >
                                    <i class="bi bi-stop-fill"></i>
                                    OFF
                                </button>

                            </div>

                        </div>

                    <?php endfor; ?>

                </div>


                <div
                    id="pumpControlMessage"
                    class="pump-control-message"
                >
                    <?php if (!$online): ?>
                        ESP32 offline. Kontrol pompa dinonaktifkan.
                    <?php elseif ($device['mode'] !== 'MANUAL'): ?>
                        Ubah sistem ke MODE MANUAL untuk kontrol pompa satu per satu.
                    <?php else: ?>
                        Safety ESP32 tetap membatasi pompa manual maksimal 60 detik.
                    <?php endif; ?>
                </div>

            </section>


            <!-- DETAIL -->

            <section class="grid">

                <?php
                    $lastSeenView =
                        splitPumpDateTime(
                            !empty($device['last_seen'])
                                ? $device['last_seen']
                                : null
                        );
                ?>

                <div class="panel pump-condition-panel">

                    <div class="pump-condition-head">

                        <div class="pump-condition-title">

                            <div class="pump-condition-icon">
                                <i class="bi bi-water"></i>
                            </div>

                            <div>
                                <h2>Kondisi Pompa</h2>

                                <p class="panel-subtitle">
                                    Ringkasan kondisi perangkat dan pompa saat ini.
                                </p>
                            </div>

                        </div>


                        <span class="pump-live-badge <?= $online ? 'online' : 'offline' ?>">

                            <i class="bi <?= $online ? 'bi-wifi' : 'bi-wifi-off' ?>"></i>

                            <?= $online ? 'ESP32 Online' : 'ESP32 Offline' ?>

                        </span>

                    </div>


                    <div class="pump-condition-grid">

                        <div class="pump-condition-item">

                            <div class="pump-condition-label">
                                <i class="bi bi-cpu"></i>
                                Device
                            </div>

                            <div class="pump-condition-value">
                                <?= e($device['device_name']) ?>
                            </div>

                            <div class="pump-condition-meta">
                                <?= e($device['device_code']) ?>
                            </div>

                        </div>


                        <div class="pump-condition-item">

                            <div class="pump-condition-label">
                                <i class="bi bi-sliders"></i>
                                Mode Sistem
                            </div>

                            <div class="pump-condition-value big">
                                <?= e($device['mode']) ?>
                            </div>

                            <div class="pump-condition-meta">
                                Mode operasi perangkat
                            </div>

                        </div>


                        <div class="pump-condition-item">

                            <div class="pump-condition-label">
                                <i class="bi bi-droplet-fill"></i>
                                Status Pompa
                            </div>

                            <div class="pump-condition-value big">
                                <?= e($device['pump_state']) ?>
                            </div>

                            <div class="pump-condition-meta">
                                Kondisi terakhir tersimpan
                            </div>

                        </div>


                        <div class="pump-condition-item">

                            <div class="pump-condition-label">
                                <i class="bi bi-clock-history"></i>
                                Terakhir Terhubung
                            </div>

                            <div class="pump-condition-value">
                                <?= e($lastSeenView['time']) ?>
                            </div>

                            <div class="pump-condition-meta">
                                <?= e($lastSeenView['date']) ?>
                            </div>

                        </div>

                    </div>

                </div>


                <div class="panel">

                    <h2>Command Terakhir</h2>

                    <p class="panel-subtitle">
                        Perintah terakhir yang dikirim ke ESP32.
                    </p>

                    <?php if ($lastCommand): ?>

                        <div class="detail-row">

                            <span class="label">
                                Perintah
                            </span>

                            <span class="value">
                                <?= e(
                                    commandLabel(
                                        $lastCommand['command']
                                    )
                                ) ?>
                            </span>

                        </div>

                        <div class="detail-row">

                            <span class="label">
                                Sumber
                            </span>

                            <span class="value">
                                <?= e(sourceLabel($lastCommand['source'])) ?>
                            </span>

                        </div>

                        <div class="detail-row">

                            <span class="label">
                                Durasi
                            </span>

                            <span class="value">
                                <?= $lastCommand['duration_sec'] !== null
                                    ? (int)$lastCommand['duration_sec'] . ' detik'
                                    : '-' ?>
                            </span>

                        </div>

                        <div class="detail-row">

                            <span class="label">
                                Status
                            </span>

                            <span class="value">

                                <span class="badge <?= statusClass($lastCommand['status']) ?>">

                                    <?= e($lastCommand['status']) ?>

                                </span>

                            </span>

                        </div>

                        <div class="detail-row">

                            <span class="label">
                                Dibuat
                            </span>

                            <span class="value">
                                <?= e($lastCommand['created_at']) ?>
                            </span>

                        </div>

                        <div class="detail-row">

                            <span class="label">
                                Selesai
                            </span>

                            <span class="value">
                                <?= !empty($lastCommand['executed_at'])
                                    ? e($lastCommand['executed_at'])
                                    : '-' ?>
                            </span>

                        </div>

                    <?php else: ?>

                        <div class="empty">
                            Belum ada command pompa.
                        </div>

                    <?php endif; ?>

                </div>

            </section>


            <!-- COMMAND HISTORY -->

            <section class="panel">

                <div class="history-head">

                    <div class="history-title-wrap">

                        <div class="history-section-icon">
                            <i class="bi bi-terminal"></i>
                        </div>

                        <div>
                            <h2>Riwayat Command Pompa</h2>

                            <p class="panel-subtitle">
                                Perintah yang dikirim oleh website maupun sistem AUTO.
                            </p>
                        </div>

                    </div>


                    <div class="history-note">
                        <i class="bi bi-clock-history"></i>
                        20 command terbaru
                    </div>

                </div>

                <?php if ($commands): ?>

                    <div class="table-wrap">

                        <table>

                            <thead>
                            <tr>
                                <th>Perintah</th>
                                <th>Target</th>
                                <th>Sumber</th>
                                <th>Durasi</th>
                                <th>Status</th>
                                <th>Dibuat</th>
                                <th>Selesai</th>
                            </tr>
                            </thead>

                            <tbody>

                            <?php foreach ($commands as $row): ?>

                                <?php
                                    $created = splitPumpDateTime($row['created_at']);
                                    $executed = splitPumpDateTime(
                                        !empty($row['executed_at'])
                                            ? $row['executed_at']
                                            : null
                                    );
                                ?>

                                <tr>

                                    <td>
                                        <div class="command-cell">
                                            <div class="command-icon">
                                                <i class="bi bi-terminal"></i>
                                            </div>
                                            <div>
                                                <div class="command-title">
                                                    <?= e(
                                                        commandLabel(
                                                            $row['command']
                                                        )
                                                    ) ?>
                                                </div>
                                                <div class="command-id">
                                                    #<?= (int)$row['id'] ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <?= e(
                                            pumpLabel(
                                                $row['pump_no'] !== null
                                                    ? (int)$row['pump_no']
                                                    : null
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= e(sourceLabel($row['source'])) ?>
                                    </td>

                                    <td>
                                        <?= $row['duration_sec'] !== null
                                            ? (int)$row['duration_sec'] . ' detik'
                                            : '-' ?>
                                    </td>

                                    <td>
                                        <span class="badge <?= statusClass($row['status']) ?>">
                                            <?= e($row['status']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="time-cell">
                                            <div class="time-icon">
                                                <i class="bi bi-clock"></i>
                                            </div>
                                            <div>
                                                <div class="time-main">
                                                    <?= e($created['time']) ?>
                                                </div>
                                                <div class="time-date">
                                                    <?= e($created['date']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <?php if (!empty($row['executed_at'])): ?>
                                            <div class="time-cell">
                                                <div class="time-icon">
                                                    <i class="bi bi-check2-circle"></i>
                                                </div>
                                                <div>
                                                    <div class="time-main">
                                                        <?= e($executed['time']) ?>
                                                    </div>
                                                    <div class="time-date">
                                                        <?= e($executed['date']) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty-state">

                        <div class="empty-state-icon">
                            <i class="bi bi-terminal"></i>
                        </div>

                        <strong>Belum ada riwayat command</strong>

                        <span>
                            Command dari website maupun sistem AUTO akan muncul di bagian ini setelah dikirim ke ESP32.
                        </span>

                    </div>

                <?php endif; ?>

            </section>


            <!-- PUMP LOG -->

            <section class="panel">

                <div class="history-head">

                    <div class="history-title-wrap">

                        <div class="history-section-icon">
                            <i class="bi bi-droplet-half"></i>
                        </div>

                        <div>
                            <h2>Riwayat Aktivitas Pompa</h2>

                            <p class="panel-subtitle">
                                Catatan perubahan kondisi pompa yang tersimpan pada sistem.
                            </p>
                        </div>

                    </div>


                    <div class="history-note">
                        <i class="bi bi-activity"></i>
                        20 aktivitas terbaru
                    </div>

                </div>

                <?php if ($pumpLogs): ?>

                    <div class="table-wrap">

                        <table>

                            <thead>
                            <tr>
                                <th>Pompa</th>
                                <th>State</th>
                                <th>Sumber</th>
                                <th>Alasan</th>
                                <th>Waktu</th>
                            </tr>
                            </thead>

                            <tbody>

                            <?php foreach ($pumpLogs as $log): ?>

                                <?php
                                    $logTime =
                                        splitPumpDateTime(
                                            $log['recorded_at']
                                        );
                                ?>

                                <tr>

                                    <td>
                                        <?= e(
                                            pumpLabel(
                                                $log['pump_no'] !== null
                                                    ? (int)$log['pump_no']
                                                    : null
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="badge <?= $log['pump_state'] === 'ON' ? 'green' : 'gray' ?>">
                                            <i class="bi <?= $log['pump_state'] === 'ON'
                                                ? 'bi-play-circle-fill'
                                                : 'bi-stop-circle-fill' ?>"></i>
                                            <?= e($log['pump_state']) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= e(sourceLabel($log['source'])) ?>
                                    </td>

                                    <td>
                                        <div class="reason-cell">
                                            <?= e($log['reason']) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="time-cell">
                                            <div class="time-icon">
                                                <i class="bi bi-clock-history"></i>
                                            </div>
                                            <div>
                                                <div class="time-main">
                                                    <?= e($logTime['time']) ?>
                                                </div>
                                                <div class="time-date">
                                                    <?= e($logTime['date']) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="empty-state">

                        <div class="empty-state-icon">
                            <i class="bi bi-droplet-half"></i>
                        </div>

                        <strong>Belum ada aktivitas pompa</strong>

                        <span>
                            Perubahan status pompa ON atau OFF akan tercatat di sini setelah sistem menerima aktivitas.
                        </span>

                    </div>

                <?php endif; ?>

            </section>

        </div>

    </main>

</div>


<script>
const PUMP_CSRF =
    <?= json_encode($csrf, JSON_UNESCAPED_UNICODE) ?>;

const pumpControlMessage =
    document.getElementById('pumpControlMessage');

async function sendPumpCommand(
    pumpNo,
    command,
    button
) {
    const oldHtml = button.innerHTML;

    button.disabled = true;
    button.innerHTML =
        '<i class="bi bi-arrow-repeat"></i> Proses';

    try {
        const response = await fetch(
            'api/pump.php',
            {
                method: 'POST',
                headers: {
                    'Content-Type':
                        'application/json'
                },
                body: JSON.stringify({
                    csrf: PUMP_CSRF,
                    command,
                    pump_no: pumpNo
                })
            }
        );

        const data = await response.json();

        if (!response.ok || !data.ok) {
            throw new Error(
                data.message
                || data.error
                || 'Perintah gagal.'
            );
        }

        if (pumpControlMessage) {
            pumpControlMessage.textContent =
                data.message
                || 'Perintah dikirim ke ESP32.';
        }

        setTimeout(
            () => window.location.reload(),
            1200
        );

    } catch (error) {
        button.disabled = false;
        button.innerHTML = oldHtml;

        if (pumpControlMessage) {
            pumpControlMessage.textContent =
                error.message
                || 'Perintah gagal dikirim.';
        }
    }
}


document
    .querySelectorAll(
        '.pump-action-btn[data-pump]'
    )
    .forEach(button => {
        button.addEventListener(
            'click',
            () => {
                sendPumpCommand(
                    Number(button.dataset.pump),
                    button.dataset.command,
                    button
                );
            }
        );
    });
</script>

</body>

</html>