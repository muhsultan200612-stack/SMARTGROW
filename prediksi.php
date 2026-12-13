<?php
/**
 * SmartGrow - Smart Garden
 * Prediksi Penyiraman & Kontrol Pompa
 */

require_once __DIR__ . '/includes/auth.php';

$user = require_operator();
$isSuperadmin = is_superadmin($user);
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Prediksi Penyiraman — SmartGrow</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="assets/css/sidebar.css">

<style>
:root{
    --gelap:#10231a;
    --hijau:#2e7d32;
    --daun:#66bb6a;
    --kertas:#f4f7f3;
    --garis:#e2e9e1;
    --ink:#14261c;
    --mut:#61716a;
    --ok:#1b7a3a;
    --ok-bg:#dff3e4;
    --warn:#9a5b00;
    --warn-bg:#fdeccb;
    --bad:#b3261e;
    --bad-bg:#fbdad7;
    --na:#5d6b73;
    --na-bg:#e8ecee;
    --sisi:248px;
}

*{box-sizing:border-box}

body{
    margin:0;
    font-family:'Plus Jakarta Sans',sans-serif;
    background:var(--kertas);
    color:var(--ink);
}

.bar-atas{
    min-height:74px;
    background:white;
    border-bottom:1px solid var(--garis);
    padding:.9rem 1.5rem;
    display:flex;
    align-items:center;
    position:sticky;
    top:0;
    z-index:1020;
}

.bar-atas h1{
    margin:0;
    font-size:1.15rem;
    font-weight:800;
}

.sub{
    color:var(--mut);
    font-size:.78rem;
}

.halaman{
    padding:1.4rem 1.5rem 3rem;
}

.panel,.kartu{
    background:white;
    border:1px solid var(--garis);
    border-radius:14px;
}

.panel{padding:1.15rem}

.kartu{
    padding:1rem;
    height:100%;
}

.judul{
    font-weight:800;
    font-size:1rem;
}

.label{
    color:var(--mut);
    font-size:.78rem;
    font-weight:600;
}

.nilai{
    font-size:1.45rem;
    font-weight:800;
    margin:.35rem 0;
}

.pill{
    display:inline-flex;
    align-items:center;
    border-radius:999px;
    padding:.3rem .65rem;
    font-size:.75rem;
    font-weight:700;
}

.pill.ok{background:var(--ok-bg);color:var(--ok)}
.pill.warn{background:var(--warn-bg);color:var(--warn)}
.pill.bad{background:var(--bad-bg);color:var(--bad)}
.pill.na{background:var(--na-bg);color:var(--na)}

.alur{
    display:flex;
    align-items:center;
    justify-content:center;
    flex-wrap:wrap;
    gap:.65rem;
}

.alur-item{
    min-width:150px;
    padding:.85rem;
    text-align:center;
    border:1px solid var(--garis);
    border-radius:12px;
    background:#fafcfa;
}

.alur-item i{
    display:block;
    color:var(--hijau);
    font-size:1.4rem;
    margin-bottom:.35rem;
}

.alur-arrow{
    color:#8ca097;
    font-size:1.25rem;
}

.info-row{
    display:flex;
    justify-content:space-between;
    gap:1rem;
    padding:.65rem 0;
    border-bottom:1px solid var(--garis);
    font-size:.82rem;
}

.info-row:last-child{border-bottom:0}

.info-row span:first-child{
    color:var(--mut);
}

.decision{
    padding:1.2rem;
    border-radius:12px;
    background:#f7faf7;
    border:1px solid var(--garis);
}

.decision h3{
    margin:.4rem 0;
    font-size:1.3rem;
    font-weight:800;
}


.prediction-panel,
.control-panel{
    position:relative;
    overflow:hidden;
}

.prediction-panel::after,
.control-panel::after{
    content:"";
    position:absolute;
    top:-34px;
    right:-34px;
    width:112px;
    height:112px;
    border-radius:50%;
    background:rgba(46,125,50,.045);
    pointer-events:none;
}

.section-head{
    position:relative;
    z-index:1;
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:1rem;
    margin-bottom:14px;
}

.section-head-main{
    display:flex;
    align-items:flex-start;
    gap:.7rem;
}

.section-head-icon{
    width:38px;
    height:38px;
    flex:0 0 38px;
    display:grid;
    place-items:center;
    border-radius:11px;
    background:#eaf6ed;
    color:var(--hijau);
    font-size:1rem;
}

.section-head .judul{margin-bottom:3px}
.section-head .sub{margin:0}

.section-badge{
    display:inline-flex;
    align-items:center;
    gap:5px;
    padding:7px 10px;
    border-radius:999px;
    background:#f1f6f2;
    color:#6f8177;
    font-size:10px;
    font-weight:800;
    white-space:nowrap;
}

.section-badge.online{background:var(--ok-bg);color:var(--ok)}
.section-badge.offline{background:var(--bad-bg);color:var(--bad)}

.prediction-grid{
    position:relative;
    z-index:1;
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:.75rem;
}

.prediction-card{
    position:relative;
    overflow:hidden;
    border:1px solid var(--garis);
    border-radius:14px;
    padding:.9rem;
    background:linear-gradient(180deg,#fff 0%,#fbfdfb 100%);
    min-height:260px;
    transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease;
}

.prediction-card:hover{
    transform:translateY(-3px);
    border-color:#d3e3d7;
    box-shadow:0 12px 25px rgba(16,35,26,.06);
}

.prediction-card::after{
    content:"";
    position:absolute;
    top:-24px;
    right:-24px;
    width:80px;
    height:80px;
    border-radius:50%;
    background:rgba(46,125,50,.055);
}

.prediction-card-top{
    position:relative;
    z-index:1;
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:.6rem;
    margin-bottom:.72rem;
}

.prediction-title-wrap{display:flex;align-items:flex-start;gap:.55rem;min-width:0}
.prediction-sensor-badge{
    width:34px;height:34px;flex:0 0 34px;border-radius:10px;
    display:grid;place-items:center;background:#eaf6ed;color:var(--hijau);
    font-size:.68rem;font-weight:800
}
.prediction-name{font-size:.86rem;font-weight:800;line-height:1.25}
.prediction-code{color:var(--mut);font-size:.66rem;margin-top:.16rem}
.prediction-moisture-wrap{position:relative;z-index:1;margin:.65rem 0 .72rem}
.prediction-label{color:var(--mut);font-size:.66rem}
.prediction-moisture{font-size:1.7rem;font-weight:800;line-height:1;margin:.25rem 0 .55rem}
.prediction-progress{height:7px;border-radius:999px;background:#edf2ee;overflow:hidden}
.prediction-progress span{display:block;height:100%;border-radius:999px;background:linear-gradient(90deg,#54ad70,#2e7d32)}

.prediction-detail{
    position:relative;
    z-index:1;
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:.5rem;
    margin-top:.7rem;
}

.prediction-detail div{
    background:white;
    border:1px solid var(--garis);
    border-radius:9px;
    padding:.55rem;
}
.prediction-detail span{display:block;color:var(--mut);font-size:.62rem;margin-bottom:.18rem}
.prediction-detail strong{font-size:.7rem;line-height:1.3}
.prediction-reason{
    position:relative;z-index:1;
    color:var(--mut);font-size:.67rem;line-height:1.45;
    margin-top:.7rem;padding-top:.65rem;border-top:1px dashed #e4eae5
}

.prediction-empty{
    grid-column:1/-1;
    min-height:180px;
    border:1px dashed var(--garis);
    border-radius:12px;
    padding:2rem 1rem;
    text-align:center;
    color:var(--mut);
}

.prediction-placeholder{
    min-height:210px;
    border:1px dashed #dfe7e1;
    border-radius:14px;
    padding:.9rem;
    background:#fbfdfb;
}
.prediction-placeholder .placeholder-top{display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem}
.prediction-placeholder .placeholder-name{font-size:.82rem;font-weight:800;color:#31483a}
.placeholder-line{height:9px;border-radius:999px;background:#edf2ee;margin:.55rem 0}
.placeholder-line.short{width:58%}
.placeholder-line.medium{width:76%}
.placeholder-note{margin-top:1rem;font-size:.66rem;color:#8a978f;line-height:1.45}

.control-status-grid{
    position:relative;z-index:1;
    display:grid;grid-template-columns:repeat(3,1fr);gap:.6rem;margin-bottom:1rem
}
.control-status-card{
    padding:.75rem;border:1px solid var(--garis);border-radius:11px;background:#fbfdfb
}
.control-status-card span{display:block;color:var(--mut);font-size:.62rem;margin-bottom:.3rem}
.control-status-card strong{display:block;font-size:.85rem;color:#193426}
.control-status-card i{color:var(--hijau);margin-right:.25rem}

.control-block{
    position:relative;z-index:1;
    margin-top:.85rem;padding-top:.85rem;border-top:1px solid #edf1ee
}
.control-block-title{display:flex;align-items:center;gap:.45rem;color:#395044;font-size:.72rem;font-weight:800;margin-bottom:.55rem}
.control-block-title i{color:var(--hijau)}

.mode-segment{display:grid;grid-template-columns:1fr 1fr;gap:.55rem}
.pump-actions{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:.65rem
}

.pump-control-card{
    border:1px solid var(--garis);
    border-radius:12px;
    padding:.75rem;
    background:#fbfdfb;
}

.pump-control-head{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:.5rem;
    margin-bottom:.6rem;
}

.pump-control-name{
    font-size:.76rem;
    font-weight:800;
    color:var(--hijau-gelap);
}

.pump-control-target{
    margin-top:.12rem;
    font-size:.62rem;
    color:#7a8980;
}

.pump-control-badge{
    padding:.28rem .5rem;
    border-radius:999px;
    background:#e8f4eb;
    color:#247643;
    font-size:.6rem;
    font-weight:800;
    white-space:nowrap;
}

.pump-control-buttons{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:.4rem;
}

.pump-control-buttons .btn-control{
    padding:.58rem .45rem;
    font-size:.66rem;
}

.btn-control{
    border:0;border-radius:10px;padding:.72rem .9rem;font-weight:800;font-size:.78rem;
    transition:transform .18s ease,filter .18s ease,opacity .18s ease
}
.btn-control:not(:disabled):hover{transform:translateY(-1px);filter:brightness(.98)}
.btn-auto{background:#dff1e3;color:#216f3d}
.btn-manual{background:#eef2ef;color:#506159}
.btn-on{background:#dff3e4;color:#1b7a3a}
.btn-off{background:#f8dfdd;color:#b3261e}
.btn-control:disabled{opacity:.45;cursor:not-allowed}

.control-help{
    margin-top:.6rem;padding:.65rem .72rem;border-radius:9px;background:#f5f8f6;color:#708078;
    font-size:.67rem;line-height:1.45
}
.control-help i{color:var(--hijau)}

.alert-command{font-size:.75rem;border-radius:10px;padding:.75rem;margin-top:.85rem;display:none}
.alert-command.show{display:block}
.alert-command.success{background:var(--ok-bg);color:var(--ok)}
.alert-command.error{background:var(--bad-bg);color:var(--bad)}
.alert-command.wait{background:var(--warn-bg);color:var(--warn)}

@media(max-width:1199px){.prediction-grid{grid-template-columns:1fr}.control-status-grid{grid-template-columns:1fr}}
@media(max-width:767px){
    .section-head{flex-direction:column}
    .mode-segment,.pump-actions{grid-template-columns:1fr}
    .prediction-grid{grid-template-columns:1fr}
}

.btn-menu{
    display:none;
    border:1px solid var(--garis);
    background:white;
    border-radius:8px;
    width:38px;
    height:38px;
    margin-right:.8rem;
}

@media(max-width:991px){
    .btn-menu{
        display:inline-flex;
        align-items:center;
        justify-content:center;
    }
    .halaman{padding:1rem}
}

/* Strategi AUTO Berkala - sesuai tampilan SmartGrow */
.auto-strategy-box{margin-top:.85rem;padding:.85rem;border:1px solid var(--garis);border-radius:12px;background:#f8fbf8}
.auto-strategy-header{display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-bottom:.7rem;font-size:.75rem;font-weight:800;color:#395044}
.auto-strategy-tabs{display:grid;grid-template-columns:1fr 1fr;gap:.5rem;padding:.3rem;background:#edf3ee;border-radius:12px}
.auto-strategy-tab{border:0;border-radius:9px;padding:.65rem .5rem;font-size:.73rem;font-weight:800;background:transparent;color:#7c8980}
.auto-strategy-tab.active{background:#fff;color:#246c3b;box-shadow:0 1px 5px rgba(16,35,26,.1)}
.auto-strategy-tab:disabled{opacity:.6;cursor:not-allowed}
.auto-strategy-help{margin-top:.7rem;font-size:.68rem;line-height:1.55;color:#687c70}
.auto-strategy-status{margin-top:.55rem;font-size:.68rem;font-weight:700;color:#3f654d}

</style>
</head>

<body>

<?php
$activePage = 'prediksi';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="isi">

<?php
$topNavTitle = 'Prediksi Penyiraman';
$topNavSubtitle = 'Keputusan penyiraman berdasarkan tanah, air, dan cuaca Kota Parepare';
$topNavStatusId = 'deviceBadge';
$topNavStatusText = 'ESP32 offline';
$topNavStatusClass = 'na';
require __DIR__ . '/includes/topnav.php';
?>

<main class="halaman">

<!-- ALUR SISTEM -->

<div class="panel mb-3">

<div class="judul mb-3">Alur Keputusan Sistem</div>

<div class="alur">

    <div class="alur-item">
        <i class="bi bi-moisture"></i>
        <strong>Kelembapan Tanah</strong>
    </div>

    <i class="bi bi-arrow-right alur-arrow"></i>

    <div class="alur-item">
        <i class="bi bi-droplet-half"></i>
        <strong>Kelayakan Air</strong>
    </div>

    <i class="bi bi-arrow-right alur-arrow"></i>

    <div class="alur-item">
        <i class="bi bi-cloud-rain"></i>
        <strong>Cuaca Parepare</strong>
    </div>

    <i class="bi bi-arrow-right alur-arrow"></i>

    <div class="alur-item">
        <i class="bi bi-stars"></i>
        <strong>Prediksi</strong>
    </div>

    <i class="bi bi-arrow-right alur-arrow"></i>

    <div class="alur-item">
        <i class="bi bi-water"></i>
        <strong>Pompa</strong>
    </div>

</div>

</div>


<!-- KONDISI -->

<div class="row g-3 mb-3">

<div class="col-md-6 col-xl-3">
<div class="kartu">
    <div class="label">Rata-rata Kelembapan</div>
    <div class="nilai" id="moisture">–</div>
    <span class="pill na" id="moistureStatus">Belum ada data</span>
</div>
</div>

<div class="col-md-6 col-xl-3">
<div class="kartu">
    <div class="label">pH Air</div>
    <div class="nilai" id="waterPh">–</div>
    <span class="pill na" id="waterQuality">Belum ada data</span>
</div>
</div>

<div class="col-md-6 col-xl-3" id="cuaca">
<div class="kartu">
    <div class="label">Cuaca Kota Parepare</div>
    <div class="nilai" id="weather">–</div>
    <span class="pill na" id="rainStatus">Belum ada data</span>

    <div class="sub mt-2">
        Peluang hujan 3 jam:
        <strong id="rainProbability">–</strong>
    </div>

    <div class="sub mt-1">
        Suhu:
        <strong id="weatherTemperature">–</strong>
        • Kelembapan:
        <strong id="weatherHumidity">–</strong>
    </div>
</div>
</div>

<div class="col-md-6 col-xl-3">
<div class="kartu">
    <div class="label">Mode Sistem</div>
    <div class="nilai" id="mode">AUTO</div>
    <span class="pill na" id="pumpState">Pompa OFF</span>
</div>
</div>

</div>


<div class="row g-3">

<!-- PREDICTION -->

<div class="col-lg-7">

<div class="panel h-100 prediction-panel">

    <div class="section-head">

        <div class="section-head-main">

            <div class="section-head-icon">
                <i class="bi bi-stars"></i>
            </div>

            <div>
                <div class="judul">Hasil Prediksi 3 Tanaman</div>
                <div class="sub">
                    Keputusan penyiraman terbaru untuk setiap tanaman.
                </div>
            </div>

        </div>

        <span class="section-badge" id="predictionCountBadge">
            <i class="bi bi-flower3"></i>
            3 tanaman
        </span>

    </div>

    <div
        class="prediction-grid"
        id="predictionGrid"
    >
        <div class="prediction-placeholder">
            <div class="placeholder-top">
                <span class="prediction-sensor-badge">T1</span>
                <span class="pill na">Menunggu</span>
            </div>
            <div class="placeholder-name">Tanaman 1</div>
            <div class="placeholder-line medium"></div>
            <div class="placeholder-line short"></div>
            <div class="placeholder-note">Belum ada hasil prediksi.</div>
        </div>

        <div class="prediction-placeholder">
            <div class="placeholder-top">
                <span class="prediction-sensor-badge">T2</span>
                <span class="pill na">Menunggu</span>
            </div>
            <div class="placeholder-name">Tanaman 2</div>
            <div class="placeholder-line medium"></div>
            <div class="placeholder-line short"></div>
            <div class="placeholder-note">Belum ada hasil prediksi.</div>
        </div>

        <div class="prediction-placeholder">
            <div class="placeholder-top">
                <span class="prediction-sensor-badge">T3</span>
                <span class="pill na">Menunggu</span>
            </div>
            <div class="placeholder-name">Tanaman 3</div>
            <div class="placeholder-line medium"></div>
            <div class="placeholder-line short"></div>
            <div class="placeholder-note">Belum ada hasil prediksi.</div>
        </div>
    </div>

</div>

</div>


<!-- CONTROL -->

<div class="col-lg-5" id="kontrol">

<div class="panel h-100 control-panel">

    <div class="section-head">

        <div class="section-head-main">

            <div class="section-head-icon">
                <i class="bi bi-water"></i>
            </div>

            <div>
                <div class="judul">Kontrol Pompa</div>
                <div class="sub">
                    Atur mode sistem dan kontrol pompa manual.
                </div>
            </div>

        </div>

        <span class="section-badge offline" id="controlDeviceBadge">
            <i class="bi bi-wifi-off"></i>
            ESP32 Offline
        </span>

    </div>


    <div class="control-status-grid">

        <div class="control-status-card">
            <span>Status ESP32</span>
            <strong id="deviceStatus">
                <i class="bi bi-router"></i>
                Offline
            </strong>
        </div>

        <div class="control-status-card">
            <span>Mode Sistem</span>
            <strong id="controlMode">
                <i class="bi bi-sliders"></i>
                AUTO
            </strong>
        </div>

        <div class="control-status-card">
            <span>Status Pompa</span>
            <strong id="controlPump">
                <i class="bi bi-droplet-fill"></i>
                OFF
            </strong>
        </div>

    </div>


    <div class="control-block">

        <div class="control-block-title">
            <i class="bi bi-toggles"></i>
            Pilih Mode Sistem
        </div>

        <div class="mode-segment">

            <button
                class="btn-control btn-auto"
                id="btnAuto"
                <?= !$isSuperadmin ? 'disabled' : '' ?>
                onclick="<?= $isSuperadmin ? "sendCommand('MODE_AUTO')" : "return false" ?>">
                <i class="bi bi-stars me-1"></i>
                AUTO
            </button>

            <button
                class="btn-control btn-manual"
                id="btnManual"
                <?= !$isSuperadmin ? 'disabled' : '' ?>
                onclick="<?= $isSuperadmin ? "sendCommand('MODE_MANUAL')" : "return false" ?>">
                <i class="bi bi-hand-index-thumb me-1"></i>
                MANUAL
            </button>

        </div>

        <!-- Strategi AUTO proyek ini menggunakan jadwal aktif di halaman Jadwal Penyiraman. -->
        <div class="auto-strategy-box" aria-label="Strategi penyiraman otomatis">
            <div class="auto-strategy-header">
                <span><i class="bi bi-clock-history me-1"></i> Cara Kerja Mode AUTO</span>
                <span class="pill na">Strategi jadwal</span>
            </div>
            <div class="auto-strategy-tabs" role="group" aria-label="Strategi AUTO">
                <button type="button" class="auto-strategy-tab active" aria-pressed="true"
                        id="btnAutoSchedule" disabled>
                    <i class="bi bi-calendar-check me-1"></i> Sesuai Jadwal
                </button>
                <button type="button" class="auto-strategy-tab" aria-pressed="false"
                        id="btnAutoPeriodic" disabled>
                    <i class="bi bi-arrow-repeat me-1"></i> Berkala
                </button>
            </div>
            <div class="auto-strategy-help">
                <strong>AUTO Sesuai Jadwal:</strong> ketika jadwal aktif tiba, sistem mengevaluasi
                moisture T1–T3, pH, TDS, serta cuaca. Pompa hanya dapat dijalankan jika minimal
                2 dari 3 tanaman membutuhkan air dan seluruh pengaman terpenuhi. Durasi jadwal
                adalah batas maksimum; firmware membatasi satu aktivasi pompa maksimal 60 detik.
            </div>
            <div class="auto-strategy-status" id="autoStrategyStatus" role="status">
                Mode belum terbaca dari ESP32.
            </div>
        </div>

        <?php if (!$isSuperadmin): ?>
        <div class="control-help">
            <i class="bi bi-shield-lock me-1"></i>
            Perubahan mode AUTO/MANUAL hanya dapat dilakukan oleh Superadmin.
        </div>
        <?php endif; ?>

    </div>


    <div class="control-block">

        <div class="control-block-title">
            <i class="bi bi-power"></i>
            Kontrol Manual Pompa
        </div>

        <div class="pump-actions">

            <?php for ($pumpNo = 1; $pumpNo <= 3; $pumpNo++): ?>

                <div class="pump-control-card">

                    <div class="pump-control-head">

                        <div>
                            <div class="pump-control-name">
                                Pompa <?= $pumpNo ?>
                            </div>

                            <div class="pump-control-target">
                                T<?= $pumpNo ?>
                                · Relay <?= $pumpNo ?>
                            </div>
                        </div>

                        <span class="pump-control-badge">
                            P<?= $pumpNo ?>
                        </span>

                    </div>

                    <div class="pump-control-buttons">

                        <button
                            type="button"
                            class="btn-control btn-on pump-manual-btn"
                            data-pump="<?= $pumpNo ?>"
                            data-command="PUMP_ON"
                            onclick="sendCommand('PUMP_ON', <?= $pumpNo ?>)">
                            <i class="bi bi-power me-1"></i>
                            ON
                        </button>

                        <button
                            type="button"
                            class="btn-control btn-off pump-manual-btn"
                            data-pump="<?= $pumpNo ?>"
                            data-command="PUMP_OFF"
                            onclick="sendCommand('PUMP_OFF', <?= $pumpNo ?>)">
                            <i class="bi bi-power me-1"></i>
                            OFF
                        </button>

                    </div>

                </div>

            <?php endfor; ?>

        </div>

        <div class="control-help">
            <i class="bi bi-info-circle me-1"></i>
            Mode MANUAL:
            T1 → Pompa 1,
            T2 → Pompa 2,
            T3 → Pompa 3.
            Safety ESP32 tetap maksimal 60 detik per pompa.
        </div>

    </div>


    <div class="alert-command" id="commandMessage"></div>

</div>

</div>

</div>
</div>

</main>
</div>


<script>
const CSRF = <?= json_encode($csrf) ?>;
const IS_SUPERADMIN = <?= $isSuperadmin ? 'true' : 'false' ?>;

let currentMode = 'AUTO';
let deviceOnline = false;


function el(id) {
    return document.getElementById(id);
}
function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function numberValue(value, decimals = 1) {

    if (
        value === null ||
        value === undefined ||
        value === '' ||
        isNaN(value)
    ) {
        return '–';
    }

    return Number(value).toLocaleString(
        'id-ID',
        {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        }
    );
}


function setPill(element, type, text) {

    element.className = 'pill ' + type;
    element.textContent = text;
}


function pretty(value) {

    if (!value) return '–';

    return String(value)
        .replaceAll('_', ' ')
        .toLowerCase()
        .replace(/\b\w/g, c => c.toUpperCase());
}


function predictionStyle(status) {

    switch (status) {

        case 'SIRAM_SEKARANG':
            return ['ok', 'Siram Sekarang'];

        case 'BELUM_PERLU':
            return ['na', 'Belum Perlu'];

        case 'DITUNDA_HUJAN':
            return ['warn', 'Ditunda Karena Hujan'];

        case 'AIR_TIDAK_COCOK':
            return ['bad', 'Air Tidak Cocok'];

        default:
            return ['na', 'Belum ada prediksi'];
    }
}


async function loadWeather() {

    try {

        const response =
            await fetch(
                'api/weather.php',
                {
                    cache: 'no-store',
                    credentials: 'same-origin'
                }
            );

        if (!response.ok) {
            throw new Error(
                'HTTP ' + response.status
            );
        }

        const data =
            await response.json();

        if (
            !data.ok
            || !data.weather
        ) {
            throw new Error(
                data.message
                || 'Data cuaca tidak tersedia'
            );
        }

        const weather =
            data.weather;

        const current =
            weather.current || {};

        const forecast =
            weather.forecast || {};

        el('weather').textContent =
            pretty(
                current.condition
            );

        const rainNow =
            Boolean(
                current.is_raining
            );

        const rainExpected =
            Boolean(
                forecast.rain_expected
            );

        if (rainNow) {

            setPill(
                el('rainStatus'),
                'warn',
                'Sedang hujan'
            );

        } else if (rainExpected) {

            setPill(
                el('rainStatus'),
                'warn',
                'Hujan diperkirakan'
            );

        } else {

            setPill(
                el('rainStatus'),
                'ok',
                'Tidak ada indikasi hujan'
            );
        }

        el('rainProbability')
            .textContent =
            forecast.rain_probability_max !== null
            && forecast.rain_probability_max !== undefined
                ? Number(
                    forecast.rain_probability_max
                ) + '%'
                : '–';

        el('weatherTemperature')
            .textContent =
            current.temperature !== null
            && current.temperature !== undefined
                ? numberValue(
                    current.temperature,
                    1
                ) + ' °C'
                : '–';

        el('weatherHumidity')
            .textContent =
            current.humidity !== null
            && current.humidity !== undefined
                ? numberValue(
                    current.humidity,
                    1
                ) + '%'
                : '–';

    } catch (error) {

        console.error(
            'Weather:',
            error
        );
    }
}


async function loadStatus() {

    try {

        const response = await fetch(
            'api/status.php',
            {
                cache: 'no-store',
                credentials: 'same-origin'
            }
        );

        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }

        const data = await response.json();

        renderStatus(data);

    } catch (error) {

        console.error(error);

        setPill(
            el('deviceBadge'),
            'bad',
            'Gagal membaca status'
        );
    }
}


function renderStatus(data) {

    deviceOnline = Boolean(data.online);
    currentMode = data.mode || 'AUTO';

    setPill(
        el('deviceBadge'),
        deviceOnline ? 'ok' : 'bad',
        deviceOnline ? 'ESP32 online' : 'ESP32 offline'
    );

    el('deviceStatus').textContent =
        deviceOnline ? 'Online' : 'Offline';


    const controlDeviceBadge =
        el('controlDeviceBadge');

    if (controlDeviceBadge) {
        controlDeviceBadge.className =
            'section-badge ' +
            (deviceOnline ? 'online' : 'offline');

        controlDeviceBadge.innerHTML =
            '<i class="bi ' +
            (deviceOnline ? 'bi-wifi' : 'bi-wifi-off') +
            '"></i> ESP32 ' +
            (deviceOnline ? 'Online' : 'Offline');
    }

    el('mode').textContent = currentMode;
    el('controlMode').textContent = currentMode;

    const autoSettings = data.auto_settings || {};
    const autoMode = String(autoSettings.auto_mode || 'SCHEDULE').toUpperCase();
    const scheduleButton = el('btnAutoSchedule');
    const periodicButton = el('btnAutoPeriodic');

    if (scheduleButton && periodicButton) {
        const scheduleSelected = autoMode === 'SCHEDULE';
        scheduleButton.classList.toggle('active', scheduleSelected);
        periodicButton.classList.toggle('active', !scheduleSelected);
        scheduleButton.setAttribute('aria-pressed', scheduleSelected ? 'true' : 'false');
        periodicButton.setAttribute('aria-pressed', scheduleSelected ? 'false' : 'true');
    }

    const autoStrategyStatus = el('autoStrategyStatus');
    if (autoStrategyStatus) {
        if (!deviceOnline) {
            autoStrategyStatus.textContent = 'ESP32 offline — jadwal belum dapat dieksekusi oleh perangkat.';
        } else if (currentMode !== 'AUTO') {
            autoStrategyStatus.textContent = 'Mode MANUAL aktif. Jadwal tidak akan menyalakan pompa.';
        } else if (autoMode !== 'SCHEDULE') {
            autoStrategyStatus.textContent = 'Strategi belum sesuai jadwal. Tekan AUTO untuk memilih strategi Sesuai Jadwal.';
        } else if (!autoSettings.auto_irrigation_enabled || !autoSettings.prediction_enabled) {
            autoStrategyStatus.textContent = 'AUTO Sesuai Jadwal dipilih, tetapi penyiraman otomatis atau prediksi sedang dinonaktifkan.';
        } else {
            autoStrategyStatus.textContent = 'AUTO Sesuai Jadwal aktif. Eksekusi menunggu waktu jadwal dan hasil pemeriksaan sensor, kualitas air, serta cuaca.';
        }
    }



    const pump =
        data.pump?.state || 'OFF';

    el('controlPump').textContent = pump;

    setPill(
        el('pumpState'),
        pump === 'ON' ? 'ok' : 'na',
        'Pompa ' + pump
    );


    /* SENSOR */

    const reading = data.reading;

    if (reading) {

        el('moisture').textContent =
            reading.average_moisture !== null
                ? numberValue(reading.average_moisture,1) + '%'
                : '–';

        el('waterPh').textContent =
            reading.water_ph !== null
                ? numberValue(reading.water_ph,2)
                : '–';

        const q = reading.water_quality;

        if (q === 'COCOK') {

            setPill(
                el('waterQuality'),
                'ok',
                'Air cocok'
            );

        } else if (q === 'TIDAK_COCOK') {

            setPill(
                el('waterQuality'),
                'bad',
                'Air tidak cocok'
            );

        } else {

            setPill(
                el('waterQuality'),
                'na',
                'Belum diketahui'
            );
        }

        if (reading.average_moisture === null) {

            setPill(
                el('moistureStatus'),
                'na',
                'Belum ada data'
            );

        } else if (reading.average_moisture < 40) {

            setPill(
                el('moistureStatus'),
                'bad',
                'Kering'
            );

        } else if (reading.average_moisture > 70) {

            setPill(
                el('moistureStatus'),
                'warn',
                'Terlalu lembap'
            );

        } else {

            setPill(
                el('moistureStatus'),
                'ok',
                'Ideal'
            );
        }

    } else {

        el('moisture').textContent = '–';
        el('waterPh').textContent = '–';

        setPill(
            el('moistureStatus'),
            'na',
            'Belum ada data'
        );

        setPill(
            el('waterQuality'),
            'na',
            'Belum ada data'
        );
    }


    /*
     * Cuaca Parepare dimuat terpisah lewat
     * api/weather.php agar tetap tampil walaupun
     * ESP32 sedang offline atau weather_readings kosong.
     */


       /* ================================================
       PREDIKSI 3 TANAMAN
    ================================================= */

    const predictions =
        Array.isArray(data.predictions)
            ? data.predictions.slice(0, 3)
            : [];

    const grid =
        el('predictionGrid');


    if (predictions.length === 0) {

        grid.innerHTML =
            [1, 2, 3]
                .map(index => `
                    <div class="prediction-placeholder">

                        <div class="placeholder-top">
                            <span class="prediction-sensor-badge">T${index}</span>
                            <span class="pill na">Menunggu</span>
                        </div>

                        <div class="placeholder-name">
                            Tanaman ${index}
                        </div>

                        <div class="placeholder-line medium"></div>
                        <div class="placeholder-line short"></div>

                        <div class="placeholder-note">
                            Belum ada hasil prediksi. Data akan tampil setelah pembacaan sensor diproses.
                        </div>

                    </div>
                `)
                .join('');

    } else {

        grid.innerHTML =
            predictions.map(prediction => {

                const [type, label] =
                    predictionStyle(
                        prediction.status
                    );

                const moisture =
                    prediction.soil_moisture !== null
                        ? numberValue(
                            prediction.soil_moisture,
                            1
                        ) + '%'
                        : '–';

                const ph =
                    prediction.water_ph !== null
                        ? numberValue(
                            prediction.water_ph,
                            2
                        )
                        : '–';

                const rain =
                    prediction.is_raining
                        ? 'Hujan / Ditunda'
                        : 'Tidak menghalangi';

                const duration =
                    prediction.duration_sec > 0
                        ? prediction.duration_sec
                            + ' detik'
                        : '0 detik';

                const plantName =
                    prediction.plant_name
                    || 'Tanaman';

                const plantCode =
                    prediction.plant_code
                    || '-';

                const soil =
                    pretty(
                        prediction.moisture_condition
                    );

                const reason =
                    prediction.reason
                    || 'Tidak ada keterangan.';

                const moistureNumber =
                    prediction.soil_moisture !== null
                        ? Math.max(
                            0,
                            Math.min(
                                100,
                                Number(prediction.soil_moisture)
                            )
                        )
                        : 0;

                const sensorCode =
                    /^T[123]$/i.test(plantCode)
                        ? plantCode.toUpperCase()
                        : 'T' + (predictions.indexOf(prediction) + 1);

                return `
                    <div class="prediction-card">

                        <div class="prediction-card-top">

                            <div class="prediction-title-wrap">

                                <span class="prediction-sensor-badge">
                                    ${escapeHtml(sensorCode)}
                                </span>

                                <div>
                                    <div class="prediction-name">
                                        ${escapeHtml(plantName)}
                                    </div>

                                    <div class="prediction-code">
                                        ${escapeHtml(plantCode)}
                                    </div>
                                </div>

                            </div>

                            <span class="pill ${type}">
                                ${escapeHtml(label)}
                            </span>

                        </div>


                        <div class="prediction-moisture-wrap">

                            <div class="prediction-label">
                                Kelembapan tanah
                            </div>

                            <div class="prediction-moisture">
                                ${escapeHtml(moisture)}
                            </div>

                            <div class="prediction-progress">
                                <span style="width:${moistureNumber}%"></span>
                            </div>

                        </div>


                        <div class="prediction-detail">

                            <div>
                                <span>Kondisi Tanah</span>
                                <strong>${escapeHtml(soil)}</strong>
                            </div>

                            <div>
                                <span>pH Air</span>
                                <strong>${escapeHtml(ph)}</strong>
                            </div>

                            <div>
                                <span>Cuaca</span>
                                <strong>${escapeHtml(rain)}</strong>
                            </div>

                            <div>
                                <span>Durasi</span>
                                <strong>${escapeHtml(duration)}</strong>
                            </div>

                        </div>


                        <div class="prediction-reason">
                            <strong>Alasan:</strong>
                            ${escapeHtml(reason)}
                        </div>

                    </div>
                `;

            }).join('');
    }


    updateButtons();

}


function updateButtons() {

    const manual =
        currentMode === 'MANUAL';

    /*
     * Saat ESP32 offline semua kontrol dinonaktifkan
     * agar website tidak mengirim command yang tidak
     * dapat langsung diproses perangkat.
     */
    const pumpButtons =
        document.querySelectorAll(
            '.pump-manual-btn'
        );

    if (!deviceOnline) {

        pumpButtons.forEach(button => {
            button.disabled = true;
        });

        el('btnAuto').disabled = true;
        el('btnManual').disabled = true;

        return;
    }

    pumpButtons.forEach(button => {
        button.disabled = !manual;
    });

    if (IS_SUPERADMIN) {

        el('btnAuto').disabled =
            currentMode === 'AUTO';

        el('btnManual').disabled =
            currentMode === 'MANUAL';

    } else {

        el('btnAuto').disabled = true;
        el('btnManual').disabled = true;
    }
}


async function sendCommand(command, pumpNo = null) {

    const message = el('commandMessage');

    if (
        !IS_SUPERADMIN
        && (
            command === 'MODE_AUTO'
            || command === 'MODE_MANUAL'
        )
    ) {
        message.className =
            'alert-command show bad';

        message.textContent =
            'Hanya Superadmin yang dapat mengubah mode AUTO/MANUAL.';

        return;
    }

    message.className =
        'alert-command show wait';

    message.textContent =
        'Mengirim perintah...';

    [
        'btnAuto',
        'btnManual'
    ].forEach(id => {
        el(id).disabled = true;
    });

    document
        .querySelectorAll(
            '.pump-manual-btn'
        )
        .forEach(button => {
            button.disabled = true;
        });


    try {

        const response = await fetch(
    'api/pump.php',
    {
        method: 'POST',

        headers: {
            'Content-Type': 'application/json'
        },

        credentials: 'same-origin',

        body: JSON.stringify({
            csrf: CSRF,
            command: command,
            pump_no:
                (
                    command === 'PUMP_ON'
                    || command === 'PUMP_OFF'
                )
                    ? pumpNo
                    : null
        })
    }
);

        const data =
            await response.json();


        if (!response.ok || !data.ok) {

            throw new Error(
                data.error ||
                'Perintah gagal'
            );
        }


        message.className =
            'alert-command show success';


        if (data.queued) {

            message.textContent =
                'Perintah '
                + command
                + (
                    pumpNo
                        ? ' Pompa ' + pumpNo
                        : ''
                )
                + ' masuk antrean. Menunggu ESP32 mengonfirmasi.';

        } else {

            message.textContent =
                data.message ||
                'Tidak ada perubahan.';
        }


        await loadStatus();


    } catch (error) {

        message.className =
            'alert-command show error';

        message.textContent =
            'Gagal: '
            + error.message;

        updateButtons();
    }
}


loadStatus();

loadWeather();

setInterval(
    loadStatus,
    5000
);

setInterval(
    loadWeather,
    60000
);
</script>

</body>
</html>