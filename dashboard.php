<?php
/**
 * SmartGrow - Smart Garden PTC
 * Dashboard utama - sinkron sensor segar & popup aman
 *
 * Monitoring:
 * - 3 kelembapan tanah
 * - pH air
 * - kelayakan air
 * - cuaca / hujan
 * - prediksi penyiraman
 * - status pompa
 */
require_once __DIR__ . '/includes/auth.php';
$csrf = csrf_token();
$user = require_login();

?>
<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta
    name="csrf-token"
    content="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Dashboard — SmartGrow</title>
<link rel="stylesheet" href="assets/css/sidebar.css">
<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet">

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    rel="stylesheet">

<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<style>

:root {
    --bg:#f5f8f4;
    --surface:#ffffff;
    --surface-soft:#f8fbf7;
    --line:#e5ece4;

    --green-950:#0b2418;
    --green-900:#103322;
    --green-800:#174b31;
    --green-700:#1f6a3d;
    --green-600:#2f8550;
    --green-500:#45a867;
    --green-100:#e6f5ea;
    --green-50:#f2faf4;

    --text:#14231a;
    --muted:#718078;

    --ok:#1f7a45;
    --ok-bg:#e4f4e9;

    --warn:#a66508;
    --warn-bg:#fff1d8;

    --bad:#b63d35;
    --bad-bg:#fde5e2;

    --na:#66717a;
    --na-bg:#edf1f2;

    --shadow:0 10px 30px rgba(16, 51, 34, .07);
    --shadow-hover:0 14px 34px rgba(16, 51, 34, .11);

    --radius:18px;
    --radius-sm:12px;
    --sisi:248px;
}

* {
    box-sizing:border-box;
}

html {
    scroll-behavior:smooth;
}

body {
    margin:0;
    font-family:'Plus Jakarta Sans', sans-serif;
    background:
        radial-gradient(circle at 85% 0%, rgba(69,168,103,.08), transparent 24rem),
        var(--bg);
    color:var(--text);
}

/* =====================================================
   CONTENT
===================================================== */

.isi {
    margin-left:var(--sisi);
    min-height:100vh;
}

.bar-atas {
    background:rgba(255,255,255,.94);
    backdrop-filter:blur(14px);
    border-bottom:1px solid rgba(229,236,228,.95);
    padding:1rem 1.55rem;
    min-height:82px;
    display:flex;
    align-items:center;
    gap:1rem;
    position:sticky;
    top:0;
    z-index:1020;
}

.bar-atas h1 {
    margin:0;
    font-size:1.22rem;
    font-weight:800;
    letter-spacing:-.025em;
    color:var(--green-950);
}

.sapa {
    font-size:.79rem;
    color:var(--muted);
    margin-top:.2rem;
}

.btn-menu {
    display:none;
    border:1px solid var(--line);
    background:var(--surface);
    color:var(--green-800);
    border-radius:11px;
    width:40px;
    height:40px;
    box-shadow:0 4px 14px rgba(16,51,34,.05);
}

.halaman {
    padding:1.5rem 1.55rem 3rem;
    max-width:1600px;
    margin:0 auto;
}

/* =====================================================
   CARD SYSTEM
===================================================== */

.panel,
.ukur,
.tanaman-card {
    background:rgba(255,255,255,.98);
    border:1px solid var(--line);
    box-shadow:var(--shadow);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        border-color .2s ease;
}

.panel:hover,
.ukur:hover,
.tanaman-card:hover {
    border-color:#d7e6d9;
    box-shadow:var(--shadow-hover);
}

.panel {
    border-radius:var(--radius);
    padding:1.25rem;
    height:100%;
}

.panel h2 {
    margin:0;
    font-size:1rem;
    font-weight:800;
    letter-spacing:-.015em;
    color:var(--green-950);
}

.sub {
    color:var(--muted);
    font-size:.77rem;
    margin-top:.22rem;
    line-height:1.55;
}

/* =====================================================
   SUMMARY CARDS
===================================================== */

.ukur {
    position:relative;
    overflow:hidden;
    border-radius:var(--radius);
    padding:1.08rem 1.08rem 1.02rem;
    min-height:126px;
}

.ukur::before {
    content:"";
    position:absolute;
    left:0;
    top:0;
    bottom:0;
    width:4px;
    background:linear-gradient(
        180deg,
        var(--green-500),
        var(--green-700)
    );
}

.ukur::after {
    content:"";
    position:absolute;
    width:76px;
    height:76px;
    right:-24px;
    top:-25px;
    border-radius:50%;
    background:rgba(69,168,103,.08);
}

.ukur .nama {
    color:var(--muted);
    font-size:.77rem;
    font-weight:700;
    display:flex;
    align-items:center;
    gap:.45rem;
}

.ukur .nama i {
    display:inline-grid;
    place-items:center;
    width:29px;
    height:29px;
    border-radius:9px;
    color:var(--green-700);
    background:var(--green-100);
    font-size:.95rem;
}

.ukur .nilai {
    font-size:1.75rem;
    line-height:1.15;
    font-weight:800;
    margin:.55rem 0 .2rem;
    font-variant-numeric:tabular-nums;
    letter-spacing:-.04em;
    color:var(--green-950);
}

.ukur .ket {
    color:var(--muted);
    font-size:.74rem;
}

/* =====================================================
   STATUS PILL
===================================================== */

.pill {
    display:inline-flex;
    align-items:center;
    gap:.32rem;
    border-radius:999px;
    padding:.34rem .7rem;
    font-size:.71rem;
    font-weight:800;
    white-space:nowrap;
    border:1px solid transparent;
}

.pill.ok {
    background:var(--ok-bg);
    color:var(--ok);
    border-color:#d4ecd9;
}

.pill.warn {
    background:var(--warn-bg);
    color:var(--warn);
    border-color:#f2dfb8;
}

.pill.bad {
    background:var(--bad-bg);
    color:var(--bad);
    border-color:#f4d2cf;
}

.pill.na {
    background:var(--na-bg);
    color:var(--na);
    border-color:#e0e5e7;
}

/* =====================================================
   TANAMAN
===================================================== */

.tanaman-card {
    position: relative;
    border-radius: 18px;
    padding: 1rem 1rem .95rem;
    height: 100%;
    overflow: hidden;
    background:
        linear-gradient(
            180deg,
            #ffffff 0%,
            #fbfefc 100%
        );
}

.tanaman-card::after {
    content: "";
    position: absolute;
    top: -24px;
    right: -24px;
    width: 94px;
    height: 94px;
    border-radius: 50%;
    background:
        rgba(69,168,103,.07);
}

.tanaman-card::before {
    content: "";
    position: absolute;
    left: 0;
    top: 17px;
    bottom: 17px;
    width: 4px;
    border-radius: 999px;
    background:
        linear-gradient(
            180deg,
            var(--green-500),
            var(--green-700)
        );
}

.tanaman-judul {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    gap: .7rem;
    align-items: flex-start;
    margin-bottom: .85rem;
}

.tanaman-head {
    min-width: 0;
}

.tanaman-nama {
    display: block;
    font-weight: 800;
    font-size: .94rem;
    color: var(--green-950);
    line-height: 1.25;
    margin-bottom: .18rem;
}

.tanaman-sensor {
    color: var(--muted);
    font-size: .72rem;
}

.tanaman-chip {
    min-width: 40px;
    height: 36px;
    padding: 0 .72rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: .3rem;
    border-radius: 999px;
    background: var(--green-100);
    color: var(--green-700);
    border: 1px solid #d6eadb;
    font-size: .73rem;
    font-weight: 800;
    flex: 0 0 auto;
}

.moisture-row {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .7rem;
    margin-bottom: .8rem;
}

.moisture-value {
    font-size: 2rem;
    line-height: 1;
    letter-spacing: -.04em;
    font-weight: 800;
    margin: 0;
    color: var(--green-900);
}

.progress-wrap {
    position: relative;
    z-index: 1;
}

.progress {
    height: 10px;
    background: #edf3ed;
    border-radius: 999px;
    overflow: hidden;
    box-shadow:
        inset 0 1px 2px
        rgba(22,49,31,.04);
}

.progress-bar {
    border-radius: 999px;
    background:
        linear-gradient(
            90deg,
            var(--green-500),
            var(--green-700)
        ) !important;
    transition: width .45s ease;
}

.tanaman-footer {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: .7rem;
    margin-top: .75rem;
    flex-wrap: wrap;
}

.tanaman-footer .sub {
    margin-top: 0;
    font-size: .73rem;
}

.tanaman-live {
    display: inline-flex;
    align-items: center;
    gap: .32rem;
    padding: .28rem .55rem;
    border-radius: 999px;
    background: #f3f8f4;
    color: #78897f;
    font-size: .68rem;
    font-weight: 700;
}

.tanaman-live i {
    color: var(--green-600);
}

.tanaman-card:hover {
    transform: translateY(-4px);
}

.tanaman-card:hover .tanaman-chip {
    transform: scale(1.04);
}

.tanaman-chip {
    transition:
        transform .2s ease,
        background .2s ease;
}

@media(max-width:575px) {
    .moisture-row {
        flex-direction: column;
        align-items: flex-start;
    }

    .tanaman-footer {
        flex-direction: column;
        align-items: flex-start;
    }
}

/* =====================================================
   PREDIKSI
===================================================== */

#prediksi .panel {
    background:
        linear-gradient(
            155deg,
            #ffffff 0%,
            #fbfefb 70%,
            #f0f8f2 100%
        );
}

.prediksi-besar {
    display:inline-block;
    font-size:1.12rem;
    font-weight:800;
    margin:.75rem 0 .45rem;
    padding:.38rem .65rem;
    border-radius:10px;
    background:var(--green-100);
    color:var(--green-800);
}

.info-row {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:1rem;
    padding:.62rem 0;
    border-bottom:1px solid var(--line);
    font-size:.82rem;
}

.info-row:last-child {
    border-bottom:0;
}

.info-row span:first-child {
    color:var(--muted);
}

.info-row strong {
    color:var(--green-950);
    text-align:right;
}

/* =====================================================
   CUACA
===================================================== */

#cuaca .panel {
    background:
        linear-gradient(
            145deg,
            #ffffff,
            #f5fbf6
        );
}

.cuaca-icon {
    font-size:2.55rem;
    line-height:1;
    color:var(--green-600);
    display:grid;
    place-items:center;
    width:62px;
    height:62px;
    border-radius:17px;
    background:var(--green-100);
}

/* =====================================================
   CHART
===================================================== */

#grafik .panel {
    overflow:hidden;
}

#grafik canvas {
    filter:drop-shadow(0 4px 10px rgba(31,106,61,.03));
}

/* =====================================================
   TABLE
===================================================== */

.table-wrap {
    overflow-x:auto;
    border-radius:12px;
}

table {
    font-size:.79rem;
    white-space:nowrap;
    margin-bottom:0 !important;
}

table thead th {
    color:var(--muted);
    font-weight:700;
    font-size:.72rem;
    background:var(--surface-soft) !important;
    border-bottom-color:var(--line) !important;
    padding:.78rem .75rem !important;
}

table tbody td {
    padding:.78rem .75rem !important;
    border-color:#eef2ee !important;
    vertical-align:middle;
}

table tbody tr:hover td {
    background:#fbfdfb;
}

/* =====================================================
   EMPTY / ALERT
===================================================== */

.kosong {
    color:var(--muted);
    font-size:.83rem;
    padding:.65rem 0;
}

.peringatan {
    padding:.8rem .95rem;
    border-radius:12px;
    margin-bottom:.75rem;
    background:var(--warn-bg);
    border:1px solid #f1dfbc;
    color:#6d460a;
    font-size:.81rem;
    box-shadow:0 5px 18px rgba(166,101,8,.06);
}

/* =====================================================
   BUTTON
===================================================== */

.btn-outline-success {
    --bs-btn-color:var(--green-700);
    --bs-btn-border-color:#b8d7c0;
    --bs-btn-hover-bg:var(--green-700);
    --bs-btn-hover-border-color:var(--green-700);
    border-radius:10px;
    font-weight:700;
}

/* =====================================================
   RESPONSIVE
===================================================== */

@media(max-width:1199px) {
    .halaman {
        padding:1.25rem 1.25rem 2.5rem;
    }
}

@media(max-width:991px) {
    .isi {
        margin-left:0;
    }

    .btn-menu {
        display:inline-flex;
        align-items:center;
        justify-content:center;
    }

    .halaman {
        padding:1rem;
    }

    .bar-atas {
        padding:.82rem 1rem;
        min-height:72px;
    }
}

@media(max-width:575px) {
    .bar-atas h1 {
        font-size:1.03rem;
    }

    .sapa {
        display:none;
    }

    .halaman {
        padding:.8rem;
    }

    .panel {
        border-radius:15px;
        padding:1rem;
    }

    .ukur {
        min-height:116px;
        padding:.95rem;
    }

    .ukur .nilai {
        font-size:1.45rem;
    }

    .ukur .nama {
        font-size:.7rem;
    }

    .cuaca-icon {
        width:52px;
        height:52px;
        font-size:2rem;
    }

    #grafik .panel > div:last-child {
        height:270px !important;
    }
}


/* =====================================================
   RIWAYAT SENSOR - COMPACT DASHBOARD
===================================================== */

#riwayat {
    padding:1.15rem 1.15rem 1rem;
}

.riwayat-head {
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:1rem;
    margin-bottom:.9rem;
}

.riwayat-head-left {
    min-width:0;
}

.riwayat-head .sub {
    margin-top:.18rem;
}

.riwayat-link {
    display:inline-flex;
    align-items:center;
    gap:.4rem;
    padding:.52rem .78rem;
    border:1px solid #bfd9c5;
    border-radius:10px;
    color:var(--green-700);
    background:#fff;
    text-decoration:none;
    font-size:.76rem;
    font-weight:800;
    white-space:nowrap;
    transition:.2s ease;
}

.riwayat-link:hover {
    color:#fff;
    background:var(--green-700);
    border-color:var(--green-700);
}

.riwayat-table {
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    min-width:720px;
}

.riwayat-table thead th {
    background:#f3f8f3 !important;
    color:#5f7065;
    font-size:.69rem;
    font-weight:800;
    letter-spacing:.015em;
    text-transform:uppercase;
    padding:.7rem .72rem !important;
    border-top:1px solid var(--line) !important;
    border-bottom:1px solid var(--line) !important;
}

.riwayat-table thead th:first-child {
    border-left:1px solid var(--line) !important;
    border-top-left-radius:11px;
}

.riwayat-table thead th:last-child {
    border-right:1px solid var(--line) !important;
    border-top-right-radius:11px;
}

.riwayat-table tbody td {
    padding:.68rem .72rem !important;
    font-size:.77rem;
    border-bottom:1px solid #edf2ed !important;
    background:#fff;
}

.riwayat-table tbody tr:last-child td {
    border-bottom:0 !important;
}

.riwayat-table tbody tr:hover td {
    background:#fbfdfb;
}

.riwayat-waktu {
    display:flex;
    align-items:center;
    gap:.55rem;
    font-weight:700;
    color:#314139;
    font-variant-numeric:tabular-nums;
}

.riwayat-waktu i {
    width:28px;
    height:28px;
    display:grid;
    place-items:center;
    border-radius:8px;
    background:var(--green-50);
    color:var(--green-700);
    flex:0 0 auto;
}

.sensor-cell {
    display:flex;
    align-items:center;
    gap:.45rem;
}

.sensor-value {
    min-width:48px;
    font-weight:800;
    color:var(--green-950);
    font-variant-numeric:tabular-nums;
}

.sensor-state {
    display:inline-flex;
    align-items:center;
    gap:.28rem;
    padding:.24rem .48rem;
    border-radius:999px;
    font-size:.63rem;
    font-weight:800;
    line-height:1;
    white-space:nowrap;
}

.sensor-state::before {
    content:"";
    width:6px;
    height:6px;
    border-radius:50%;
    background:currentColor;
}

.sensor-state.ideal {
    color:var(--ok);
    background:var(--ok-bg);
}

.sensor-state.kering {
    color:var(--bad);
    background:var(--bad-bg);
}

.sensor-state.lembap {
    color:#356a9a;
    background:#e7f1fb;
}

.sensor-state.na {
    color:var(--na);
    background:var(--na-bg);
}

.ph-value {
    display:inline-flex;
    align-items:center;
    gap:.35rem;
    font-weight:800;
    color:#314139;
}

.ph-value i {
    color:#3f8d61;
}

.quality-badge {
    display:inline-flex;
    align-items:center;
    gap:.32rem;
    padding:.3rem .56rem;
    border-radius:999px;
    font-size:.66rem;
    font-weight:800;
    white-space:nowrap;
}

.quality-badge.ok {
    color:var(--ok);
    background:var(--ok-bg);
}

.quality-badge.bad {
    color:var(--bad);
    background:var(--bad-bg);
}

.quality-badge.na {
    color:var(--na);
    background:var(--na-bg);
}

.riwayat-empty {
    text-align:center;
    color:var(--muted);
    padding:1.6rem !important;
}

@media(max-width:767px) {
    #riwayat {
        padding:1rem;
    }

    .riwayat-head {
        align-items:flex-start;
    }

    .riwayat-table {
        min-width:650px;
    }
}



/* =====================================================
   CUACA ANIMASI SMARTGROW - REFINED
===================================================== */

.weather-card-modern {
    height:100%;
    background:#fff;
    border:1px solid var(--line);
    border-radius:var(--radius);
    padding:1.15rem;
    box-shadow:var(--shadow);
    overflow:hidden;
}

.weather-card-header {
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:1rem;
}

.weather-card-header h2 {
    margin:0;
    font-size:1rem;
    font-weight:800;
    color:var(--green-950);
}

.weather-card-header .sub {
    margin-top:.2rem;
}

.weather-hero {
    margin-top:1rem;
    position:relative;
    overflow:hidden;
    padding:1.1rem;
    min-height:250px;
    border-radius:18px;
    display:grid;
    grid-template-columns:185px 1fr;
    align-items:center;
    gap:1.25rem;
    transition:
        background .35s ease,
        box-shadow .35s ease;
}

.weather-hero::after {
    content:"";
    position:absolute;
    width:190px;
    height:190px;
    right:-70px;
    top:-80px;
    border-radius:50%;
    background:rgba(255,255,255,.22);
    pointer-events:none;
}

.weather-hero.sunny {
    background:
        linear-gradient(
            135deg,
            #fff7ce 0%,
            #ffefb6 48%,
            #ffe694 100%
        );
}

.weather-hero.cloudy {
    background:
        linear-gradient(
            135deg,
            #f3f7f4 0%,
            #e5efe8 48%,
            #d7e4db 100%
        );
}

.weather-hero.rainy {
    background:
        linear-gradient(
            135deg,
            #e8f2fb 0%,
            #d8e8f6 48%,
            #c6dced 100%
        );
}

.weather-hero.storm {
    background:
        linear-gradient(
            135deg,
            #dfe5ed 0%,
            #cdd7e2 50%,
            #b9c7d7 100%
        );
}

.weather-visual {
    width:185px;
    min-width:185px;
    display:flex;
    justify-content:center;
    align-items:center;
    position:relative;
}

.weather-scene {
    width:165px;
    height:165px;
    position:relative;
}

.sun,
.cloud,
.rain-drop,
.lightning {
    display:none;
}

/* =========================
   MATAHARI
========================= */

.weather-hero.sunny .sun {
    display:block;
    position:absolute;
    width:82px;
    height:82px;
    left:41px;
    top:39px;
    border-radius:50%;
    background:
        radial-gradient(
            circle at 35% 35%,
            #fffbd8,
            #ffc928 70%
        );
    box-shadow:
        0 0 28px rgba(255,196,0,.48);
    animation:
        sgSunPulse 3s ease-in-out infinite;
}

.weather-hero.sunny .sun::before {
    content:"";
    position:absolute;
    inset:-18px;
    border-radius:50%;
    border:3px dashed rgba(255,183,0,.5);
    animation:
        sgSunSpin 12s linear infinite;
}

/* =========================
   AWAN
========================= */

.weather-hero.cloudy .cloud,
.weather-hero.rainy .cloud,
.weather-hero.storm .cloud {
    display:block;
}

.cloud {
    position:absolute;
    border-radius:999px;
    background:#fff;
    box-shadow:
        0 10px 24px rgba(22,45,32,.10);
    animation:
        sgCloudFloat 4s ease-in-out infinite;
}

.cloud::before,
.cloud::after {
    content:"";
    position:absolute;
    border-radius:50%;
    background:#fff;
}

.cloud-main {
    width:100px;
    height:38px;
    left:23px;
    top:56px;
}

.cloud-main::before {
    width:43px;
    height:43px;
    left:14px;
    top:-23px;
}

.cloud-main::after {
    width:54px;
    height:54px;
    right:14px;
    top:-29px;
}

.cloud-small {
    width:72px;
    height:29px;
    left:83px;
    top:92px;
    opacity:.92;
    animation-delay:.75s;
}

.cloud-small::before {
    width:31px;
    height:31px;
    left:8px;
    top:-15px;
}

.cloud-small::after {
    width:38px;
    height:38px;
    right:8px;
    top:-18px;
}

/* =========================
   HUJAN
========================= */

.weather-hero.rainy .rain-drop,
.weather-hero.storm .rain-drop {
    display:block;
}

.rain-drop {
    position:absolute;
    width:4px;
    height:18px;
    top:115px;
    border-radius:999px;
    background:
        linear-gradient(
            to bottom,
            #8bd0ff,
            #2c82cc
        );
    opacity:0;
    animation:
        sgRainFall 1.1s linear infinite;
}

.drop1 { left:54px; animation-delay:0s; }
.drop2 { left:76px; animation-delay:.18s; }
.drop3 { left:98px; animation-delay:.36s; }
.drop4 { left:120px; animation-delay:.54s; }

/* =========================
   PETIR
========================= */

.weather-hero.storm .lightning {
    display:block;
}

.lightning {
    position:absolute;
    width:24px;
    height:52px;
    left:86px;
    top:100px;
    background:#ffd84c;
    clip-path:
        polygon(
            40% 0,
            100% 0,
            62% 42%,
            100% 42%,
            26% 100%,
            42% 58%,
            0 58%
        );
    filter:
        drop-shadow(
            0 0 11px
            rgba(255,218,70,.8)
        );
    animation:
        sgLightning 2.2s infinite;
}

/* =========================
   INFO CUACA
========================= */

.weather-info {
    flex:1;
    min-width:0;
    position:relative;
    z-index:1;
}

.weather-title {
    font-size:2rem;
    line-height:1.05;
    font-weight:800;
    color:var(--green-950);
    letter-spacing:-.04em;
}

.weather-location {
    margin-top:.28rem;
    color:var(--muted);
    font-size:.82rem;
}

.weather-badge {
    display:inline-flex;
    align-items:center;
    gap:.38rem;
    margin-top:.78rem;
    padding:.42rem .72rem;
    border-radius:999px;
    font-size:.71rem;
    font-weight:800;
}

.weather-badge.safe {
    color:var(--ok);
    background:var(--ok-bg);
}

.weather-badge.rain {
    color:#316d9d;
    background:#e5f0fb;
}

.weather-badge.warn {
    color:var(--warn);
    background:var(--warn-bg);
}

.weather-mini-stats {
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:.65rem;
    margin-top:1rem;
}

.weather-mini-stat {
    padding:.82rem .85rem;
    border-radius:14px;
    background:rgba(255,255,255,.7);
    border:1px solid rgba(255,255,255,.88);
    backdrop-filter:blur(6px);
    min-height:74px;
}

.weather-mini-stat span {
    display:block;
    color:var(--muted);
    font-size:.63rem;
    text-transform:uppercase;
    letter-spacing:.04em;
    margin-bottom:.28rem;
}

.weather-mini-stat strong {
    font-size:1rem;
    color:var(--green-950);
}

.weather-forecast-line {
    margin-top:.85rem;
    display:flex;
    align-items:center;
    gap:.45rem;
    color:var(--green-900);
    font-size:.73rem;
    font-weight:800;
}

.weather-forecast-line::before {
    content:"";
    width:8px;
    height:8px;
    border-radius:50%;
    background:var(--green-600);
    box-shadow:0 0 0 4px rgba(63,153,96,.12);
}

@keyframes sgSunPulse {
    0%,100% { transform:scale(1); }
    50% { transform:scale(1.09); }
}

@keyframes sgSunSpin {
    from { transform:rotate(0deg); }
    to { transform:rotate(360deg); }
}

@keyframes sgCloudFloat {
    0%,100% { transform:translate(0,0); }
    50% { transform:translate(7px,-6px); }
}

@keyframes sgRainFall {
    0% { transform:translateY(0); opacity:0; }
    20% { opacity:1; }
    100% { transform:translateY(38px); opacity:0; }
}

@keyframes sgLightning {
    0%,100% { opacity:0; transform:scale(1); }
    7% { opacity:1; transform:scale(1.05); }
    11% { opacity:.15; }
    15% { opacity:1; }
    19% { opacity:0; }
}

@media(max-width:991px) {
    .weather-hero {
        grid-template-columns:155px 1fr;
        min-height:230px;
    }

    .weather-visual {
        width:155px;
        min-width:155px;
    }

    .weather-title {
        font-size:1.7rem;
    }
}

@media(max-width:767px) {
    .weather-hero {
        grid-template-columns:1fr;
        align-items:start;
    }

    .weather-visual {
        width:100%;
        min-width:0;
        justify-content:flex-start;
    }

    .weather-mini-stats {
        grid-template-columns:1fr;
    }

    .weather-title {
        font-size:1.45rem;
    }
}


/* =====================================================
   STATUS SISTEM & POMPA - MODERN COMPACT
===================================================== */

.system-card {
    height:100%;
    background:
        linear-gradient(
            145deg,
            #ffffff 0%,
            #fbfefb 100%
        );
    border:1px solid var(--line);
    border-radius:var(--radius);
    padding:1.15rem;
    box-shadow:var(--shadow);
    position:relative;
    overflow:hidden;
}

.system-card::after {
    content:"";
    position:absolute;
    width:145px;
    height:145px;
    right:-65px;
    top:-70px;
    border-radius:50%;
    background:rgba(69,168,103,.07);
    pointer-events:none;
}

.system-head {
    display:flex;
    align-items:flex-start;
    justify-content:space-between;
    gap:1rem;
    position:relative;
    z-index:1;
}

.system-title-wrap h2 {
    margin:0;
    font-size:1rem;
    font-weight:800;
    color:var(--green-950);
}

.system-title-wrap .sub {
    margin-top:.2rem;
}

.system-online-pill {
    display:inline-flex;
    align-items:center;
    gap:.36rem;
    padding:.4rem .68rem;
    border-radius:999px;
    font-size:.69rem;
    font-weight:800;
    white-space:nowrap;
    border:1px solid transparent;
}

.system-online-pill::before {
    content:"";
    width:7px;
    height:7px;
    border-radius:50%;
    background:currentColor;
    box-shadow:0 0 0 4px currentColor;
    opacity:.85;
}

.system-online-pill.ok {
    color:var(--ok);
    background:var(--ok-bg);
    border-color:#d7ebdc;
}

.system-online-pill.bad {
    color:var(--bad);
    background:var(--bad-bg);
    border-color:#f1d3cf;
}

.system-online-pill.na {
    color:var(--na);
    background:var(--na-bg);
    border-color:#dfe5e2;
}

.system-device {
    margin-top:1rem;
    padding:.8rem .9rem;
    border-radius:14px;
    background:var(--green-50);
    border:1px solid #e1eee4;
    display:flex;
    align-items:center;
    gap:.7rem;
    position:relative;
    z-index:1;
}

.system-device-icon {
    width:40px;
    height:40px;
    border-radius:12px;
    display:grid;
    place-items:center;
    background:#fff;
    color:var(--green-700);
    font-size:1.08rem;
    box-shadow:0 4px 12px rgba(16,51,34,.06);
    flex:0 0 auto;
}

.system-device-text {
    min-width:0;
}

.system-device-label {
    color:var(--muted);
    font-size:.66rem;
    text-transform:uppercase;
    letter-spacing:.035em;
    margin-bottom:.12rem;
}

.system-device-name {
    font-size:.81rem;
    font-weight:800;
    color:var(--green-950);
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}

.system-mini-grid {
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:.7rem;
    margin-top:.8rem;
    position:relative;
    z-index:1;
}

.system-mini-card {
    min-height:94px;
    padding:.82rem;
    border-radius:14px;
    border:1px solid var(--line);
    background:#fff;
    position:relative;
    overflow:hidden;
}

.system-mini-card::after {
    content:"";
    position:absolute;
    width:54px;
    height:54px;
    right:-18px;
    bottom:-20px;
    border-radius:50%;
    background:rgba(69,168,103,.07);
}

.system-mini-icon {
    width:31px;
    height:31px;
    border-radius:9px;
    display:grid;
    place-items:center;
    margin-bottom:.55rem;
    font-size:.9rem;
}

.system-mini-icon.mode {
    color:var(--green-700);
    background:var(--green-100);
}

.system-mini-icon.pump {
    color:#3375a2;
    background:#e8f2fb;
}

.system-mini-label {
    color:var(--muted);
    font-size:.64rem;
    text-transform:uppercase;
    letter-spacing:.035em;
    margin-bottom:.12rem;
}

.system-mini-value {
    font-size:1rem;
    line-height:1.2;
    font-weight:800;
    color:var(--green-950);
}

.system-mini-value.pump-off {
    color:#68746e;
}

.system-mini-value.pump-on {
    color:var(--ok);
}

.system-last-seen {
    margin-top:.8rem;
    padding:.72rem .82rem;
    display:flex;
    align-items:center;
    gap:.65rem;
    border-radius:13px;
    border:1px solid var(--line);
    background:var(--surface-soft);
    position:relative;
    z-index:1;
}

.system-last-icon {
    width:32px;
    height:32px;
    display:grid;
    place-items:center;
    flex:0 0 auto;
    border-radius:9px;
    color:var(--green-700);
    background:var(--green-100);
}

.system-last-text {
    min-width:0;
}

.system-last-label {
    color:var(--muted);
    font-size:.64rem;
    margin-bottom:.12rem;
}

.system-last-value {
    color:var(--green-950);
    font-size:.77rem;
    font-weight:800;
    font-variant-numeric:tabular-nums;
}

@media(max-width:575px) {
    .system-mini-grid {
        grid-template-columns:1fr;
    }

    .system-head {
        gap:.6rem;
    }
}


/* =====================================================
   DASHBOARD RAPI - KARTU RINGKASAN 5 KOLOM
   Menyatukan TDS dengan kartu yang lain, tanpa
   mengubah ID/JavaScript maupun endpoint API.
===================================================== */
.sg-summary-grid {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 14px;
    align-items: stretch;
}
.sg-summary-card {
    min-width: 0;
    min-height: 146px;
    height: 100%;
    display: flex;
    flex-direction: column;
    padding: 1rem 1rem .95rem;
    border-radius: 17px;
}
.sg-summary-card .nama {
    display: flex;
    align-items: center;
    gap: .48rem;
    line-height: 1.4;
    min-height: 32px;
    position: relative;
    z-index: 1;
}
.sg-summary-card .nama span {
    min-width: 0;
    overflow-wrap: anywhere;
}
.sg-summary-card .nama i { flex: 0 0 29px; }
.sg-summary-card .nilai {
    position: relative;
    z-index: 1;
    font-size: clamp(1.28rem, 1.65vw, 1.74rem);
    line-height: 1.2;
    margin: .85rem 0 .36rem;
    overflow-wrap: anywhere;
}
.sg-summary-card .ket {
    position: relative;
    z-index: 1;
    margin-top: auto;
    font-size: .69rem;
    line-height: 1.5;
    overflow-wrap: anywhere;
}
@media (max-width: 1399px) {
    .sg-summary-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
@media (max-width: 767px) {
    .sg-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .sg-summary-card { min-height: 125px; padding: .83rem .78rem; }
    .sg-summary-card .nilai { font-size: 1.4rem; margin: .55rem 0 .3rem; }
    .sg-summary-card .nama { font-size: .7rem; }
    .sg-summary-card .ket { font-size: .64rem; }
    .sg-summary-card:last-child { grid-column: 1 / -1; }
}
@media (max-width: 380px) {
    .sg-summary-card .nama { font-size: .64rem; }
    .sg-summary-card .nilai { font-size: 1.23rem; }
}

</style>


<!-- SMARTGROW: Notifikasi kelembapan berlebih (hanya dashboard) -->
<style>
/* Popup SmartGrow: visual only; tidak mengubah aturan notifikasi atau relay. */
.sg-alert-overlay{position:fixed;inset:0;z-index:10040;display:none;align-items:center;justify-content:center;padding:20px;background:rgba(6,32,25,.59);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
.sg-alert-overlay.is-open{display:flex}
.sg-alert-panel{position:relative;background:#fff;color:#142b25;border:1px solid #e3eae5;border-radius:22px;max-width:490px;width:100%;overflow:hidden;box-shadow:0 24px 85px rgba(0,20,14,.25);animation:sg-alert-appear .22s ease-out}
@keyframes sg-alert-appear{from{opacity:0;transform:translateY(14px) scale(.985)}to{opacity:1;transform:translateY(0) scale(1)}}
.sg-alert-top{height:7px;background:linear-gradient(90deg,#e5a12c,#f6c86d,#f0a52d)}
.sg-alert-inner{padding:26px 28px 25px}
.sg-alert-heading{display:flex;align-items:center;gap:14px;margin-bottom:17px}
.sg-alert-symbol{flex:0 0 50px;width:50px;height:50px;display:flex;align-items:center;justify-content:center;border-radius:15px;background:#fff2d9;color:#9b5b00;font-size:25px}
.sg-alert-kicker{margin:0 0 3px!important;color:#a46a12;font-size:.71rem;font-weight:800;letter-spacing:.095em;text-transform:uppercase}
.sg-alert-panel h2{margin:0;font-size:1.24rem;font-weight:800;line-height:1.25;letter-spacing:-.025em}
.sg-alert-intro{margin:0 0 16px!important;color:#52665e;line-height:1.55;font-size:.91rem}
.sg-alert-list{list-style:none;margin:0 0 16px;padding:0;display:flex;flex-direction:column;gap:10px;max-height:250px;overflow:auto}
.sg-alert-list li{margin:0;padding:15px 16px;border:1px solid #f4d79d;border-radius:14px;background:#fffaf0}
.sg-alert-plant{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}
.sg-alert-plant-name{font-weight:800;color:#1a3a2a;font-size:.98rem;line-height:1.35}
.sg-alert-tag{flex:0 0 auto;background:#ffedcc;color:#9b5810;border-radius:100px;padding:5px 9px;font-size:.69rem;font-weight:800}
.sg-alert-metrics{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.sg-alert-metric-label{display:block;color:#6c7970;font-size:.72rem;margin-bottom:3px}
.sg-alert-metric-value{display:block;font-size:1.4rem;font-weight:850;color:#bd6907;font-variant-numeric:tabular-nums;line-height:1.15}
.sg-alert-metric-limit{color:#345348}
.sg-alert-note{display:flex;align-items:flex-start;gap:9px;background:#f4f8f5;border:1px solid #e5eee8;border-radius:12px;padding:11px 12px;color:#61756b;font-size:.78rem;line-height:1.5;margin:0 0 20px}
.sg-alert-note-icon{color:#397553;font-size:1rem;line-height:1.2}
.sg-alert-actions{display:flex;justify-content:flex-end;gap:10px}
.sg-alert-actions button{cursor:pointer;border-radius:11px;border:1px solid #146c3c;background:#146c3c;color:#fff;padding:11px 22px;font-size:.87rem;font-weight:750;min-height:43px;box-shadow:0 4px 10px rgba(20,108,60,.13)}
.sg-alert-actions button:hover{background:#0f592f}
.sg-alert-actions button:focus-visible{outline:3px solid #e9bc60;outline-offset:3px}
@media(max-width:540px){.sg-alert-overlay{padding:15px}.sg-alert-inner{padding:21px 18px 20px}.sg-alert-panel h2{font-size:1.1rem}.sg-alert-symbol{width:43px;height:43px;flex-basis:43px}.sg-alert-metric-value{font-size:1.22rem}}
@media(prefers-reduced-motion:reduce){.sg-alert-panel{animation:none}}
</style>
</head>


<body>
<!-- SMARTGROW: Popup peringatan tanaman terlalu lembap -->
<div id="sgWetAlertOverlay" class="sg-alert-overlay" role="dialog" aria-modal="true" aria-labelledby="sgWetAlertTitle" aria-describedby="sgWetAlertIntro" aria-hidden="true">
  <div class="sg-alert-panel">
    <div class="sg-alert-top" aria-hidden="true"></div>
    <div class="sg-alert-inner">
      <div class="sg-alert-heading">
        <div class="sg-alert-symbol" aria-hidden="true">⚠</div>
        <div>
          <p class="sg-alert-kicker">Peringatan Sensor</p>
          <h2 id="sgWetAlertTitle">Kelembapan tanah berlebih</h2>
        </div>
      </div>
      <p class="sg-alert-intro" id="sgWetAlertIntro">Kelembapan tanaman berikut melewati batas ideal. Periksa kondisi media tanam.</p>
      <ul id="sgWetAlertList" class="sg-alert-list" aria-live="polite"></ul>
      <p class="sg-alert-note"><span class="sg-alert-note-icon" aria-hidden="true">ⓘ</span><span>Notifikasi ini hanya peringatan. Pompa tidak dinyalakan atau dimatikan secara otomatis oleh popup.</span></p>
      <div class="sg-alert-actions"><button id="sgWetAlertClose" class="sg-primary" type="button">Saya Mengerti</button></div>
    </div>
  </div>
</div>

<?php
$activePage = 'dashboard';
require __DIR__ . '/includes/sidebar.php';
?>
<!-- =====================================================
     CONTENT
===================================================== -->

<div class="isi">


<?php
$topNavTitle = 'Dashboard Smart Garden';
$topNavSubtitle = 'Monitoring tanaman,Prediksi cuaca, dan penyiraman.';
$topNavShowDeviceStatus = true;

require __DIR__ . '/includes/topnav.php';
?>

<style>
/* =====================================================
   DASHBOARD MOBILE REFINEMENT
   Khusus layar HP; desktop/tablet tetap seperti semula.
===================================================== */
@media (max-width: 575px) {

    body {
        overflow-x: hidden;
    }

    .isi {
        width: 100%;
        min-width: 0;
    }

    /* ---------- TOP NAV ---------- */
    .smart-topnav {
        min-height: 72px !important;
        padding: 0 10px !important;
        gap: 8px !important;
    }

    .smart-topnav-left {
        gap: 7px !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
    }

    .smart-menu-btn,
    .smart-icon-btn {
        width: 38px !important;
        height: 38px !important;
        flex: 0 0 38px !important;
    }

    .smart-topnav-page {
        flex: 1 1 auto !important;
        min-width: 0 !important;
    }

    .smart-topnav-title {
        max-width: 175px !important;
        font-size: 13px !important;
        line-height: 1.2 !important;
    }

    .smart-topnav-actions {
        gap: 3px !important;
        flex: 0 0 auto !important;
    }

    .smart-top-status,
    .smart-search,
    .smart-user-copy {
        display: none !important;
    }

    .smart-user-button {
        padding: 3px !important;
        gap: 2px !important;
    }

    .smart-avatar {
        width: 34px !important;
        height: 34px !important;
        flex: 0 0 34px !important;
    }

    .smart-chevron {
        display: none !important;
    }

    .smart-user-dropdown {
        right: 0 !important;
        width: min(220px, calc(100vw - 24px)) !important;
    }

    /* ---------- CONTENT ---------- */
    .halaman {
        padding: .75rem !important;
    }

    .summary-mobile-row {
        --bs-gutter-x: .65rem;
        --bs-gutter-y: .65rem;
        margin-bottom: .75rem !important;
    }

    .summary-mobile-row > [class*="col-"] {
        padding-left: calc(var(--bs-gutter-x) * .5);
        padding-right: calc(var(--bs-gutter-x) * .5);
    }

    /* Empat ringkasan tetap 2 x 2, tetapi lebih compact */
    .ukur {
        min-height: 112px !important;
        padding: .8rem .78rem .72rem !important;
        border-radius: 15px !important;
    }

    .ukur::after {
        width: 68px !important;
        height: 68px !important;
        right: -23px !important;
        top: -23px !important;
    }

    .ukur .nama {
        gap: .35rem !important;
        font-size: .64rem !important;
        line-height: 1.3 !important;
    }

    .ukur .nama i {
        width: 27px !important;
        height: 27px !important;
        font-size: .82rem !important;
        border-radius: 8px !important;
    }

    .ukur .nilai {
        margin: .46rem 0 .17rem !important;
        font-size: 1.36rem !important;
        line-height: 1.05 !important;
    }

    .ukur .ket {
        font-size: .66rem !important;
        line-height: 1.35 !important;
    }

    /* ---------- PANEL 3 TANAMAN ---------- */
    .plant-panel-mobile {
        padding: .9rem !important;
        border-radius: 16px !important;
    }

    .plant-panel-mobile > .d-flex:first-child {
        align-items: flex-start !important;
        gap: .55rem !important;
        margin-bottom: .8rem !important;
    }

    .plant-panel-mobile h2 {
        max-width: 210px;
        font-size: .92rem !important;
        line-height: 1.25 !important;
    }

    .plant-panel-mobile .sub {
        font-size: .68rem !important;
        line-height: 1.4 !important;
    }

    #sensorPill {
        padding: .3rem .55rem !important;
        font-size: .62rem !important;
        flex: 0 0 auto !important;
    }

    #plantCards {
        --bs-gutter-y: .65rem;
    }

    #plantCards > .col-12 {
        width: 100% !important;
    }

    .tanaman-card {
        padding: .78rem .82rem .72rem !important;
        border-radius: 15px !important;
        min-height: 0 !important;
    }

    .tanaman-card::before {
        top: 14px !important;
        bottom: 14px !important;
        width: 3px !important;
    }

    .tanaman-card::after {
        width: 76px !important;
        height: 76px !important;
        top: -23px !important;
        right: -23px !important;
    }

    .tanaman-judul {
        margin-bottom: .55rem !important;
        align-items: center !important;
    }

    .tanaman-nama {
        font-size: .84rem !important;
    }

    .tanaman-sensor {
        font-size: .64rem !important;
    }

    .tanaman-chip {
        min-width: 38px !important;
        height: 32px !important;
        padding: 0 .55rem !important;
        font-size: .66rem !important;
    }

    .moisture-row {
        flex-direction: row !important;
        align-items: center !important;
        margin-bottom: .6rem !important;
    }

    .moisture-value {
        font-size: 1.65rem !important;
    }

    .tanaman-card .pill {
        padding: .27rem .55rem !important;
        font-size: .62rem !important;
    }

    .progress {
        height: 8px !important;
    }

    .tanaman-footer {
        flex-direction: row !important;
        align-items: center !important;
        justify-content: space-between !important;
        margin-top: .58rem !important;
    }

    .tanaman-footer .sub {
        font-size: .65rem !important;
    }

    .tanaman-live {
        padding: .22rem .45rem !important;
        font-size: .61rem !important;
    }

    /* Panel lain jangan terlalu lebar/tinggi di HP */
    .panel {
        border-radius: 15px !important;
    }

    /* Chart lebih masuk akal di layar kecil */
    #grafik .panel > div:last-child {
        height: 245px !important;
    }

    /* Cuaca dibuat lebih compact */
    .weather-card-modern {
        padding: .9rem !important;
        border-radius: 15px !important;
    }

    .weather-hero {
        min-height: 0 !important;
    }

    .weather-visual {
        display: none !important;
    }

    .weather-mini-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: .55rem !important;
    }

    .weather-title {
        font-size: 1.35rem !important;
    }

    /* Status sistem lebih compact */
    .system-card {
        padding: .9rem !important;
        border-radius: 15px !important;
    }

    /* Riwayat tetap horizontal-scroll, tidak merusak viewport */
    .riwayat-scroll {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }
}

@media (max-width: 390px) {

    .smart-topnav-title {
        max-width: 145px !important;
        font-size: 12px !important;
    }

    .smart-icon-btn {
        width: 35px !important;
        height: 35px !important;
        flex-basis: 35px !important;
    }

    .smart-avatar {
        width: 32px !important;
        height: 32px !important;
        flex-basis: 32px !important;
    }

    .halaman {
        padding: .62rem !important;
    }

    .ukur {
        min-height: 106px !important;
        padding: .72rem !important;
    }

    .ukur .nilai {
        font-size: 1.25rem !important;
    }
}
</style>


<main class="halaman">


<!-- =====================================================
     PERINGATAN
===================================================== -->

<div id="peringatan"></div>


<!-- =====================================================
     RINGKASAN UTAMA - 5 SENSOR / INFORMASI SEJAJAR
===================================================== -->
<div class="sg-summary-grid mb-3" aria-label="Ringkasan monitoring SmartGrow">

    <div class="ukur sg-summary-card">
        <div class="nama"><i class="bi bi-moisture"></i><span>Rata-rata Kelembapan</span></div>
        <div class="nilai" id="avgMoisture">–</div>
        <div class="ket" id="avgMoistureKet">Menunggu sensor</div>
    </div>

    <div class="ukur sg-summary-card">
        <div class="nama"><i class="bi bi-droplet"></i><span>pH Air</span></div>
        <div class="nilai" id="waterPh">–</div>
        <div class="ket" id="waterQuality">Menunggu sensor</div>
    </div>

    <div class="ukur sg-summary-card">
        <div class="nama"><i class="bi bi-droplet-half"></i><span>TDS Air</span></div>
        <div class="nilai" id="waterTds">–</div>
        <div class="ket">Pembacaan ppm • perlu kalibrasi</div>
    </div>

    <div class="ukur sg-summary-card">
        <div class="nama"><i class="bi bi-cloud-sun"></i><span>Cuaca</span></div>
        <div class="nilai" id="weatherCondition">–</div>
        <div class="ket" id="rainStatus">Menunggu data</div>
    </div>

    <div class="ukur sg-summary-card">
        <div class="nama"><i class="bi bi-water"></i><span>Pompa</span></div>
        <div class="nilai" id="pumpState">OFF</div>
        <div class="ket" id="pumpMode">Mode AUTO</div>
    </div>

</div>


<!-- =====================================================
     3 TANAMAN
===================================================== -->

<div class="panel mb-3 plant-panel-mobile">

<div
    class="d-flex
           justify-content-between
           align-items-center
           mb-3">

<div>

<h2>
    Kelembapan Tanah 3 Tanaman
</h2>

<div class="sub">
    Kondisi media tanam pada setiap pot
    · <a href="monitor_raw.php" style="color:#217847;font-weight:700;text-decoration:underline">Lihat RAW T1–T3 (tanpa kalibrasi)</a>
</div>

</div>

<span
    class="pill na"
    id="sensorPill">

    Menunggu sensor

</span>

</div>


<div
    class="row g-3"
    id="plantCards">

<?php for ($i = 1; $i <= 3; $i++): ?>

<div class="col-12 col-md-4">

<div class="tanaman-card">

<div class="tanaman-judul">

<div class="tanaman-head">

<span
    class="tanaman-nama"
    id="plantName<?= $i ?>">

    Tanaman <?= $i ?>

</span>

<div class="tanaman-sensor">
    Sensor T<?= $i ?>
</div>

</div>

<span class="tanaman-chip">

    <i class="bi bi-moisture"></i>

    T<?= $i ?>

</span>

</div>


<div class="moisture-row">

<div
    class="moisture-value"
    id="plantMoisture<?= $i ?>">

    –%

</div>

<span
    class="pill na"
    id="plantStatus<?= $i ?>">

    N/A

</span>

</div>


<div class="progress-wrap">

<div class="progress">

<div
    class="progress-bar bg-success"
    id="plantProgress<?= $i ?>"
    style="width:0%">

</div>

</div>

</div>


<div class="tanaman-footer">

<div
    class="sub"
    id="plantRange<?= $i ?>">

    Ideal: –

</div>

<div class="tanaman-live" id="plantLive<?= $i ?>">

    <i class="bi bi-broadcast"></i>

    Menunggu sensor

</div>

</div>

</div>

</div>

<?php endfor; ?>

</div>

</div>


<!-- =====================================================
     GRAFIK + PREDIKSI
===================================================== -->

<div class="row g-3 mb-3">


<!-- GRAFIK -->

<div
    class="col-xl-8"
    id="grafik">

<div class="panel">

<div class="mb-3">

<h2>
    Grafik Kelembapan Tanah
</h2>

<div class="sub">
    Riwayat rata-rata kelembapan 3 tanaman
</div>

</div>


<div style="height:320px">

<canvas id="moistureChart"></canvas>

</div>

</div>

</div>


<!-- PREDIKSI -->

<div
    class="col-xl-4"
    id="prediksi">

<div class="panel">

<h2>
    Prediksi Penyiraman
</h2>

<div class="sub">
    Keputusan berdasarkan tanah, kualitas air, dan cuaca Parepare
</div>


<div
    class="prediksi-besar"
    id="predictionStatus">

    Menunggu data

</div>


<div class="info-row">

<span>
Kondisi tanah
</span>

<strong id="predictionMoisture">
–
</strong>

</div>


<div class="info-row">

<span>
Hujan
</span>

<strong id="predictionRain">
–
</strong>

</div>


<div class="info-row">

<span>
pH air
</span>

<strong id="predictionPh">
–
</strong>

</div>


<div class="info-row">

<span>
Durasi rekomendasi
</span>

<strong id="predictionDuration">
–
</strong>

</div>


<div class="mt-3">

<div class="sub mb-1">
Alasan
</div>

<div
    class="small"
    id="predictionReason">

    Belum ada hasil prediksi.

</div>

</div>

</div>

</div>


</div>


<!-- =====================================================
     CUACA + SISTEM
===================================================== -->

<div class="row g-3 mb-3">


<!-- CUACA -->

<div class="col-lg-6" id="cuaca">

    <div class="weather-card-modern">

        <div class="weather-card-header">

            <div>
                <h2>Kondisi Cuaca</h2>

                <div class="sub">
                    Cuaca live Kota Parepare untuk keputusan penyiraman
                </div>
            </div>

        </div>


        <div
            class="weather-hero cloudy"
            id="weatherHero">

            <div class="weather-visual">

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


            <div class="weather-info">

                <div
                    class="weather-title"
                    id="weatherSceneTitle">
                    Memuat...
                </div>

                <div class="weather-location">
                    Kota Parepare, Sulawesi Selatan
                </div>

                <div
                    class="weather-badge safe"
                    id="weatherBadge">

                    <i
                        class="bi bi-check-circle-fill"
                        id="weatherBadgeIcon">
                    </i>

                    <span id="weatherRain">
                        Memuat cuaca...
                    </span>

                </div>


                <div class="weather-mini-stats">

                    <div class="weather-mini-stat">
                        <span>Suhu</span>
                        <strong id="airTemperature">–</strong>
                    </div>

                    <div class="weather-mini-stat">
                        <span>Kelembapan</span>
                        <strong id="airHumidity">–</strong>
                    </div>

                    <div class="weather-mini-stat">
                        <span>Status</span>
                        <strong id="weatherSceneStatus">–</strong>
                    </div>

                </div>


                <div
                    class="weather-forecast-line"
                    id="weatherDetail">
                    Peluang hujan 3 jam: –
                </div>

            </div>

        </div>

    </div>

</div>


<!-- SISTEM -->

<div
    class="col-lg-6"
    id="pompa">

    <div class="system-card">

        <div class="system-head">

            <div class="system-title-wrap">

                <h2>
                    Status Sistem & Pompa
                </h2>

                <div class="sub">
                    Kondisi ESP32 dan sistem penyiraman
                </div>

            </div>


            <span
                class="system-online-pill na"
                id="deviceStatus">

                Menunggu

            </span>

        </div>


        <div class="system-device">

            <div class="system-device-icon">
                <i class="bi bi-cpu"></i>
            </div>

            <div class="system-device-text">

                <div class="system-device-label">
                    Perangkat
                </div>

                <div
                    class="system-device-name"
                    id="deviceName">

                    Smart Garden Utama (SG-001)

                </div>

            </div>

        </div>


        <div class="system-mini-grid">

            <div class="system-mini-card">

                <div class="system-mini-icon mode">
                    <i class="bi bi-gear-wide-connected"></i>
                </div>

                <div class="system-mini-label">
                    Mode Sistem
                </div>

                <div
                    class="system-mini-value"
                    id="systemMode">

                    AUTO

                </div>

            </div>


            <div class="system-mini-card">

                <div class="system-mini-icon pump">
                    <i class="bi bi-droplet-fill"></i>
                </div>

                <div class="system-mini-label">
                    Status Pompa
                </div>

                <div
                    class="system-mini-value pump-off"
                    id="pumpPill">

                    OFF

                </div>

            </div>

        </div>


        <div class="system-last-seen">

            <div class="system-last-icon">
                <i class="bi bi-clock-history"></i>
            </div>

            <div class="system-last-text">

                <div class="system-last-label">
                    Terakhir terhubung
                </div>

                <div
                    class="system-last-value"
                    id="lastSeen">

                    –

                </div>

            </div>

        </div>

    </div>

</div>


</div>


<!-- =====================================================
     RIWAYAT
===================================================== -->

<div
    class="panel"
    id="riwayat">

    <div class="riwayat-head">

        <div class="riwayat-head-left">

            <h2>
                Riwayat Sensor
            </h2>

            <div class="sub">
                5 pembacaan terbaru • detail lengkap tersedia di halaman riwayat
            </div>

        </div>

        <a
            href="history.php"
            class="riwayat-link">

            <span>Lihat semua</span>
            <i class="bi bi-arrow-right"></i>

        </a>

    </div>


    <div class="table-wrap">

        <table class="riwayat-table">

            <thead>

            <tr>
                <th>Waktu</th>
                <th>T1</th>
                <th>T2</th>
                <th>T3</th>
                <th>pH Air</th>
                <th>TDS Air (ppm)</th>
                <th>Kelayakan Air</th>
            </tr>

            </thead>


            <tbody id="historyBody">

            <tr>

                <td
                    colspan="7"
                    class="riwayat-empty">

                    Memuat data...

                </td>

            </tr>

            </tbody>

        </table>

    </div>

</div>


</main>

</div>


<script>

/* =====================================================
   HELPER
===================================================== */

const $ = id =>
    document.getElementById(id);


function angka(value, decimal = 1) {

    if (
        value === null ||
        value === undefined ||
        value === ''
    ) {
        return '–';
    }

    return Number(value)
        .toFixed(decimal);
}


function escapeHtml(value) {

    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}


function setPill(
    element,
    type,
    text
) {

    if (!element) {
        return;
    }

    /*
     * deviceStatus memakai desain badge khusus.
     * Pill lain tetap memakai class lama.
     */
    if (element.id === 'deviceStatus') {

        element.className =
            'system-online-pill ' + type;

    } else {

        element.className =
            'pill ' + type;
    }

    element.textContent =
        text;
}

function refreshSystemCardVisuals() {

    const modeElement =
        $('systemMode');

    const pumpElement =
        $('pumpPill');


    if (modeElement) {

        const mode =
            String(
                modeElement.textContent || ''
            )
            .trim()
            .toUpperCase();

        modeElement.textContent =
            mode || '–';
    }


    if (pumpElement) {

        const state =
            String(
                pumpElement.textContent || ''
            )
            .trim()
            .toUpperCase();

        pumpElement.className =
            'system-mini-value '
            + (
                state === 'ON'
                    ? 'pump-on'
                    : 'pump-off'
            );

        pumpElement.textContent =
            state || '–';
    }
}


function formatLastSeen(value) {

    if (!value || value === '–') {
        return '–';
    }

    /*
     * Format database:
     * YYYY-MM-DD HH:MM:SS
     */
    const match =
        String(value).match(
            /^(\d{4})-(\d{2})-(\d{2})\s+(\d{2}:\d{2}:\d{2})$/
        );

    if (!match) {
        return value;
    }

    return (
        match[3]
        + '/'
        + match[2]
        + '/'
        + match[1]
        + ' • '
        + match[4]
    );
}



/* =====================================================
   SIDEBAR MOBILE
===================================================== */

// Navigasi sudah ditangani oleh sidebar.php / topnav.php.
// Elemen btnMenu dan sisi tidak selalu ada di halaman ini.
// Pasang handler cadangan hanya ketika kedua elemen tersedia.
const sgMenuButton = $('btnMenu');
const sgSidebar = $('sisi');
if (sgMenuButton && sgSidebar) {
    sgMenuButton.addEventListener('click', () => {
        sgSidebar.classList.toggle('buka');
    });
    document.addEventListener('click', event => {
        if (window.innerWidth <= 991 &&
            sgSidebar.classList.contains('buka') &&
            !sgSidebar.contains(event.target) &&
            !sgMenuButton.contains(event.target)) {
            sgSidebar.classList.remove('buka');
        }
    });
}


/* =====================================================
   GRAFIK
===================================================== */

const chartContext =
    $('moistureChart')
        .getContext('2d');


const moistureChart =
    new Chart(
        chartContext,
        {

            type:'line',

            data:{

                labels:[],

                datasets:[
                    {
                        label:
                            'Rata-rata kelembapan (%)',

                        data:[],

                        borderWidth:3,

                        borderColor:'#2f8550',

                        backgroundColor:'rgba(47,133,80,.08)',

                        tension:.35,

                        pointRadius:2,

                        pointHoverRadius:5,

                        fill:true
                    }
                ]
            },

            options:{

                responsive:true,

                maintainAspectRatio:false,

                scales:{

                    y:{
                        beginAtZero:true,
                        max:100,

                        title:{
                            display:true,
                            text:'Kelembapan (%)'
                        }
                    },

                    x:{
                        ticks:{
                            maxTicksLimit:8
                        }
                    }
                },

                plugins:{

                    legend:{
                        display:true,
                        labels:{
                            usePointStyle:true,
                            boxWidth:8,
                            boxHeight:8,
                            padding:18
                        }
                    }
                }
            }
        }
    );


/* =====================================================
   KONDISI TANAMAN
===================================================== */

function plantConditionClass(condition) {

    switch (condition) {

        case 'IDEAL':
            return [
                'ok',
                'Ideal'
            ];

        case 'KERING':
            return [
                'bad',
                'Kering'
            ];

        case 'TERLALU_LEMBAP':
            return [
                'warn',
                'Terlalu lembap'
            ];

        default:
            return [
                'na',
                'N/A'
            ];
    }
}


/* =====================================================
   ISI STATUS
===================================================== */

function isiStatus(data) {

    // Backend menghitung kesegaran dengan waktu database, bukan jam browser.
    // Hanya data yang sudah ditandai fresh yang boleh diklaim live.
    const readingFresh = Boolean(data.online && data.reading?.is_fresh === true);
    const reading = readingFresh ? data.reading : null;

    const weather =
        data.weather || null;

    const prediction =
        data.prediction || null;

    const pump =
        data.pump || null;


    /* -----------------------------------------------
       ESP32
    ----------------------------------------------- */

    if (data.online) {

        setPill(
            $('espPill'),
            'ok',
            'ESP32 online'
        );

        setPill(
            $('deviceStatus'),
            'ok',
            'Online'
        );

    } else {

        setPill(
            $('espPill'),
            'bad',
            'ESP32 offline'
        );

        setPill(
            $('deviceStatus'),
            'bad',
            'Offline'
        );
    }


    // waktuMuat hanya ada pada sebagian versi layout.
    if ($('waktuMuat')) {
        $('waktuMuat').textContent =
            'Diperbarui ' + new Date().toLocaleTimeString('id-ID');
    }


    $('lastSeen').textContent =
        formatLastSeen(
            data.last_seen || '–'
        );


    $('systemMode').textContent =
        data.mode || '–';


    if (data.device) {

        $('deviceName').textContent =
            data.device.name
            + ' ('
            + data.device.code
            + ')';
    }


    /* -----------------------------------------------
       SENSOR UTAMA
    ----------------------------------------------- */

    if (reading) {

        $('avgMoisture').textContent =
            reading.average_moisture !== null
                ? angka(
                    reading.average_moisture,
                    1
                ) + '%'
                : '–';


        $('avgMoistureKet').textContent =
            reading.average_moisture !== null
                ? 'Rata-rata 3 sensor valid'
                : 'Menunggu T1, T2, dan T3 valid';


        $('waterPh').textContent =
            reading.water_ph !== null
                ? angka(
                    reading.water_ph,
                    2
                )
                : '–';


        $('waterTds').textContent =
            reading.water_tds !== null && reading.water_tds !== undefined
                ? angka(reading.water_tds, 2) + ' ppm'
                : '–';

        const quality =
            reading.water_quality
            || 'BELUM_DIKETAHUI';


        $('waterQuality').textContent =
            quality
                .replaceAll('_', ' ');


        setPill(
            $('sensorPill'),
            reading.sensor_ok
                ? 'ok'
                : 'bad',
            reading.sensor_ok
                ? 'Sensor normal'
                : 'Sensor bermasalah'
        );

    } else {

        $('avgMoisture').textContent =
            '–';

        $('waterPh').textContent =
            '–';

        $('waterTds').textContent = '–';

        $('avgMoistureKet').textContent =
            data.online ? 'Data sensor tidak terbaru' : 'ESP32 offline';

        $('waterQuality').textContent =
            'Data sensor tidak terbaru';

        setPill(
            $('sensorPill'),
            'na',
            'Data tidak terbaru'
        );
    }


    /* -----------------------------------------------
       3 TANAMAN
    ----------------------------------------------- */

    const plants =
        Array.isArray(data.plants)
            ? data.plants
            : [];


    for (
        let i = 1;
        i <= 3;
        i++
    ) {

        const plant =
            plants.find(
                p =>
                    Number(p.position)
                    === i
            );


        if (!plant) {

            $('plantName' + i)
                .textContent =
                'Tanaman ' + i;
            $('plantLive' + i).textContent = 'Belum ada tanaman';

            $('plantMoisture' + i)
                .textContent =
                '–%';

            $('plantProgress' + i)
                .style.width =
                '0%';

            $('plantRange' + i)
                .textContent =
                'Ideal: –';

            setPill(
                $('plantStatus' + i),
                'na',
                'N/A'
            );

            continue;
        }


        $('plantName' + i)
            .textContent =
            plant.name
            || ('Tanaman ' + i);


        // Jangan menampilkan nilai pembacaan lama walau objek plant masih ada.
        const moisture = readingFresh && plant.active !== false
            ? plant.moisture : null;
        const liveEl = $('plantLive' + i);
        liveEl.textContent = plant.active === false
            ? 'Tanaman nonaktif'
            : readingFresh
                ? 'Data sensor terbaru'
                : 'Data tidak terbaru';


        $('plantMoisture' + i)
            .textContent =
            moisture !== null
                ? angka(
                    moisture,
                    1
                ) + '%'
                : '–%';


        const width =
            moisture !== null
                ? Math.max(
                    0,
                    Math.min(
                        100,
                        Number(moisture)
                    )
                )
                : 0;


        $('plantProgress' + i)
            .style
            .width =
            width + '%';


        $('plantRange' + i)
            .textContent =
            'Ideal: '
            + angka(
                plant.moisture_min,
                0
            )
            + '–'
            + angka(
                plant.moisture_max,
                0
            )
            + '%';


        const [
            type,
            label
        ] =
            plantConditionClass(
                moisture === null ? 'NA' : plant.condition
            );


        setPill(
            $('plantStatus' + i),
            type,
            label
        );
    }


    /* -----------------------------------------------
       CUACA
    ----------------------------------------------- */

    if (weather) {

        const condition =
            weather.condition
            || 'TIDAK_DIKETAHUI';


        $('weatherCondition')
            .textContent =
            condition
                .replaceAll('_', ' ');


        $('weatherDetail')
            .textContent =
            condition
                .replaceAll('_', ' ');


        const rainText =
            weather.is_raining
                ? 'Sedang hujan'
                : 'Tidak hujan';


        $('rainStatus')
            .textContent =
            rainText;


        $('weatherRain')
            .textContent =
            rainText;


        $('airTemperature')
            .textContent =
            weather.temperature !== null
                ? angka(
                    weather.temperature,
                    1
                ) + ' °C'
                : '–';


        $('airHumidity')
            .textContent =
            weather.humidity !== null
                ? angka(
                    weather.humidity,
                    1
                ) + '%'
                : '–';


        const icon = $('weatherIcon');


        // Template cuaca sekarang menggunakan weatherHero, tanpa weatherIcon.
        if (icon) {
            if (icon && weather.is_raining) {
                icon.className = 'bi bi-cloud-rain cuaca-icon';
            } else if (condition === 'CERAH') {
                icon.className = 'bi bi-sun cuaca-icon';
            } else {
                icon.className = 'bi bi-cloud-sun cuaca-icon';
            }
        }

    } else {

        /*
         * Cuaca Parepare dimuat terpisah lewat
         * api/weather.php. Jadi ketika ESP32 offline
         * atau weather_readings masih kosong, nilai
         * cuaca live di dashboard tidak ikut dihapus.
         */
    }


    /* -----------------------------------------------
       POMPA
    ----------------------------------------------- */

    // Saat offline, state terakhir di DB bukan bukti kondisi relay sekarang.
    const pumpState = data.online && pump && pump.state
        ? pump.state
        : 'N/A';


    $('pumpState')
        .textContent =
        pumpState;


    $('pumpMode')
        .textContent =
        'Mode '
        + (
            data.mode
            || '–'
        );


    // pumpPill adalah teks status, bukan badge .pill.
    // Pertahankan kelas system-mini-value agar CSS dan refresh visual cocok.
    $('pumpPill').textContent = pumpState;
    refreshSystemCardVisuals();


    /* -----------------------------------------------
       PREDIKSI
    ----------------------------------------------- */

    if (prediction && readingFresh) {

        const status =
            prediction.status
            || 'BELUM_PERLU';


        $('predictionStatus')
            .textContent =
            status
                .replaceAll('_', ' ');


        $('predictionMoisture')
            .textContent =
            prediction.moisture_condition
                ? prediction.moisture_condition
                    .replaceAll('_', ' ')
                : '–';


        $('predictionRain')
            .textContent =
            prediction.is_raining
                ? 'Ya'
                : 'Tidak';


        $('predictionPh')
            .textContent =
            prediction.water_ph !== null
                ? angka(
                    prediction.water_ph,
                    2
                )
                : '–';


        $('predictionDuration')
            .textContent =
            prediction.duration_sec
                + ' detik';


        $('predictionReason')
            .textContent =
            prediction.reason
            || 'Tidak ada keterangan.';

    } else {

        $('predictionStatus')
            .textContent =
            readingFresh ? 'Belum ada prediksi' : 'Data tidak terbaru';

        $('predictionMoisture')
            .textContent =
            '–';

        $('predictionRain')
            .textContent =
            '–';

        $('predictionPh')
            .textContent =
            '–';

        $('predictionDuration')
            .textContent =
            '–';

        $('predictionReason')
            .textContent =
            readingFresh
                ? 'Sistem belum menerima data untuk melakukan prediksi.'
                : 'Hasil prediksi lama tidak ditampilkan sebagai keputusan live. Periksa ESP32 dan pembacaan sensor.';
    }


    /* -----------------------------------------------
       PERINGATAN SEDERHANA
    ----------------------------------------------- */

    const warning =
        $('peringatan');


    warning.replaceChildren();


    if (!data.online) {

        const item =
            document.createElement('div');

        item.className =
            'peringatan';

        item.innerHTML =
            '<i class="bi bi-exclamation-triangle me-2"></i>'
            + 'ESP32 sedang offline atau belum mengirim data.';

        warning.appendChild(item);
    }


    if (
        weather &&
        weather.is_raining
    ) {

        const item =
            document.createElement('div');

        item.className =
            'peringatan';

        item.innerHTML =
            '<i class="bi bi-cloud-rain me-2"></i>'
            + 'Hujan terdeteksi. Penyiraman otomatis dapat ditunda.';

        warning.appendChild(item);
    }


    refreshSystemCardVisuals();
}


/* =====================================================
   HISTORY
===================================================== */

function isiHistory(data) {

    /*
     * Dashboard hanya menampilkan lima pembacaan terbaru.
     * Halaman history.php tetap menjadi tempat melihat data lengkap.
     */
    const rows =
        Array.isArray(data.rows)
            ? data.rows.slice(0, 5)
            : [];


    const body =
        $('historyBody');


    body.replaceChildren();


    if (!rows.length) {

        const tr =
            document.createElement('tr');

        tr.innerHTML =
            '<td colspan="7" class="riwayat-empty">'
            + 'Belum ada riwayat sensor.'
            + '</td>';

        body.appendChild(tr);


        moistureChart.data.labels =
            [];

        moistureChart
            .data
            .datasets[0]
            .data =
            [];

        moistureChart.update();

        return;
    }


    function moistureState(value) {
        // Riwayat mencatat sensor saat itu. Jangan menerapkan batas
        // tanaman yang sekarang ke sensor dari tanaman yang sudah diganti.
        if (value === null || value === undefined || value === '' ||
            !Number.isFinite(Number(value))) {
            return { cls: 'na', text: 'N/A' };
        }
        return { cls: 'ideal', text: 'Tercatat' };
    }

    function sensorHtml(value) {

        if (
            value === null
            || value === undefined
            || value === ''
        ) {
            return `
                <div class="sensor-cell">
                    <span class="sensor-value">–</span>
                    <span class="sensor-state na">N/A</span>
                </div>
            `;
        }

        const state =
            moistureState(value);

        return `
            <div class="sensor-cell">
                <span class="sensor-value">
                    ${angka(value, 1)}%
                </span>
                <span class="sensor-state ${state.cls}">
                    ${state.text}
                </span>
            </div>
        `;
    }


    function shortTime(value) {

        if (!value) {
            return '–';
        }

        const parts =
            String(value).split(' ');

        return parts.length > 1
            ? parts[1]
            : String(value);
    }


    rows.forEach(
        row => {

            const tr =
                document.createElement('tr');


            const qualityRaw =
                String(
                    row.water_quality
                    || 'BELUM_DIKETAHUI'
                )
                .toUpperCase();


            let qualityClass = 'na';
            let qualityText = 'Belum diketahui';
            let qualityIcon = 'bi-question-circle';

            if (qualityRaw === 'COCOK') {
                qualityClass = 'ok';
                qualityText = 'Cocok';
                qualityIcon = 'bi-check-circle-fill';
            } else if (
                qualityRaw === 'TIDAK_COCOK'
            ) {
                qualityClass = 'bad';
                qualityText = 'Tidak cocok';
                qualityIcon = 'bi-x-circle-fill';
            }


            tr.innerHTML = `

                <td
                    title="${escapeHtml(row.recorded_at || '')}">

                    <div class="riwayat-waktu">
                        <i class="bi bi-clock"></i>
                        <span>
                            ${escapeHtml(shortTime(row.recorded_at))}
                        </span>
                    </div>

                </td>

                <td>
                    ${sensorHtml(row.moisture_1)}
                </td>

                <td>
                    ${sensorHtml(row.moisture_2)}
                </td>

                <td>
                    ${sensorHtml(row.moisture_3)}
                </td>

                <td>
                    <span class="ph-value">
                        <i class="bi bi-droplet-half"></i>
                        ${angka(row.water_ph, 2)}
                    </span>
                </td>

                <td>
                    ${row.water_tds !== null && row.water_tds !== undefined ? angka(row.water_tds, 2) : '–'}
                </td>

                <td>
                    <span class="quality-badge ${qualityClass}">
                        <i class="bi ${qualityIcon}"></i>
                        ${qualityText}
                    </span>
                </td>
            `;


            body.appendChild(tr);
        }
    );


    /*
     * Grafik tetap memakai data yang diterima API.
     * Karena endpoint dashboard diminta lima data,
     * grafik ikut menampilkan lima titik terbaru.
     */
    const chronological =
        [...rows].reverse();


    moistureChart.data.labels =
        chronological.map(
            row => {

                if (!row.recorded_at) {
                    return '';
                }

                const parts =
                    row.recorded_at
                        .split(' ');

                return parts[1]
                    || row.recorded_at;
            }
        );


    moistureChart
        .data
        .datasets[0]
        .data =
        chronological.map(row => {
            const values = [row.moisture_1, row.moisture_2, row.moisture_3];
            if (!values.every(v => v !== null && v !== undefined &&
                v !== '' && Number.isFinite(Number(v)))) return null;
            return values.reduce((sum, value) => sum + Number(value), 0) / 3;
        });


    moistureChart.update();
}


/* =====================================================
   CUACA LIVE KOTA PAREPARE
===================================================== */

function isiCuacaLive(weatherData) {

    if (!weatherData) {
        return;
    }

    const current =
        weatherData.current || {};

    const forecast =
        weatherData.forecast || {};


    const condition =
        String(
            current.condition
            || 'TIDAK_DIKETAHUI'
        )
        .toUpperCase();


    const prettyCondition =
        condition.replaceAll(
            '_',
            ' '
        );


    const rainNow =
        Boolean(
            current.is_raining
        );


    const rainExpected =
        Boolean(
            forecast.rain_expected
        );


    const probability =
        forecast.rain_probability_max
            !== undefined
        && forecast.rain_probability_max
            !== null

            ? Number(
                forecast
                    .rain_probability_max
            )

            : null;


    /*
     * Tentukan tipe animasi.
     */

    let weatherType =
        'cloudy';


    if (
        condition.includes('PETIR')
        || condition.includes('BADAI')
        || condition.includes('THUNDER')
    ) {

        weatherType =
            'storm';

    } else if (
        condition.includes('HUJAN')
        || rainNow
    ) {

        weatherType =
            'rainy';

    } else if (
        condition.includes('CERAH')
    ) {

        weatherType =
            'sunny';
    }


    const hero =
        $('weatherHero');


    hero.classList.remove(
        'sunny',
        'cloudy',
        'rainy',
        'storm'
    );


    hero.classList.add(
        weatherType
    );


    /*
     * Kondisi cuaca juga tetap mengisi
     * kartu ringkasan cuaca di bagian atas.
     */

    $('weatherCondition')
        .textContent =
        prettyCondition;


    $('weatherSceneTitle')
        .textContent =
        prettyCondition;


    let rainText =
        'Tidak hujan';


    let statusText =
        'Aman';


    let badgeClass =
        'safe';


    let badgeIcon =
        'bi-check-circle-fill';


    if (rainNow) {

        rainText =
            'Sedang hujan';

        statusText =
            'Hujan';

        badgeClass =
            'rain';

        badgeIcon =
            'bi-cloud-rain-fill';

    } else if (rainExpected) {

        rainText =
            'Hujan diperkirakan';

        statusText =
            'Waspada';

        badgeClass =
            'warn';

        badgeIcon =
            'bi-exclamation-circle-fill';
    }


    /*
     * Ringkasan atas.
     */

    $('rainStatus')
        .textContent =
        rainText;


    /*
     * Card cuaca animasi.
     */

    $('weatherRain')
        .textContent =
        rainText;


    $('weatherSceneStatus')
        .textContent =
        statusText;


    const badge =
        $('weatherBadge');


    badge.classList.remove(
        'safe',
        'rain',
        'warn'
    );


    badge.classList.add(
        badgeClass
    );


    $('weatherBadgeIcon')
        .className =
        'bi ' + badgeIcon;


    $('airTemperature')
        .textContent =
        current.temperature
            !== null
        && current.temperature
            !== undefined

            ? angka(
                current.temperature,
                1
            ) + ' °C'

            : '–';


    $('airHumidity')
        .textContent =
        current.humidity
            !== null
        && current.humidity
            !== undefined

            ? angka(
                current.humidity,
                1
            ) + '%'

            : '–';


    $('weatherDetail')
        .textContent =
        probability !== null

            ? 'Peluang hujan 3 jam: '
                + probability
                + '%'

            : 'Peluang hujan 3 jam: –';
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
                'HTTP '
                + response.status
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


        isiCuacaLive(
            data.weather
        );


    } catch (error) {

        console.error(
            'Weather:',
            error
        );

        /*
         * Jangan kosongkan tampilan bila request gagal.
         * Nilai cuaca terakhir tetap dipertahankan.
         */
    }
}


/* =====================================================
   LOAD STATUS
===================================================== */


/* =====================================================
   NOTIFIKASI SC: TANAH TERLALU LEMBAP
   Data: api/status.php -> plants[].moisture, moisture_max.
   Tanpa endpoint baru, tanpa perubahan database/relay.
===================================================== */
const sgWetAlertState = {
    activeKeys: new Set(),
    dismissedKeys: new Set(),
    soundEnabled: false,
    audioContext: null,
    pendingAlarm: false
};

function sgWetAlertTone() {
    if (!sgWetAlertState.soundEnabled) return;
    try {
        const Context = window.AudioContext || window.webkitAudioContext;
        if (!Context) return;
        const ctx = sgWetAlertState.audioContext || new Context();
        sgWetAlertState.audioContext = ctx;
        if (ctx.state === 'suspended') ctx.resume();
        [0, 0.3, 0.6].forEach((offset) => {
            const oscillator = ctx.createOscillator();
            const gain = ctx.createGain();
            const start = ctx.currentTime + offset;
            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(850, start);
            gain.gain.setValueAtTime(0.0001, start);
            gain.gain.exponentialRampToValueAtTime(0.12, start + 0.025);
            gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.19);
            oscillator.connect(gain);
            gain.connect(ctx.destination);
            oscillator.start(start);
            oscillator.stop(start + 0.2);
        });
    } catch (e) { console.warn('Suara peringatan tidak tersedia', e); }
}

function sgWetAlertClose() {
    const overlay = document.getElementById('sgWetAlertOverlay');
    overlay.classList.remove('is-open');
    overlay.setAttribute('aria-hidden', 'true');
    // Jangan mengulang popup setiap polling selama kejadian belum pulih.
    sgWetAlertState.activeKeys.forEach(key => sgWetAlertState.dismissedKeys.add(key));
    sgWetAlertState.pendingAlarm = false;
}

document.getElementById('sgWetAlertClose').addEventListener('click', sgWetAlertClose);
// Usahakan Web Audio aktif otomatis, tanpa tombol khusus.
// Chrome dapat menahan audio sampai pengguna berinteraksi dengan halaman.
// Setelah klik/tap/keyboard apa pun, audio diaktifkan dan peringatan yang
// masih aktif akan berbunyi. Pembatasan autoplay tidak dapat dilewati kode JS.
function sgTryUnlockAudio() {
    try {
        const Context = window.AudioContext || window.webkitAudioContext;
        if (!Context) return;
        const ctx = sgWetAlertState.audioContext || new Context();
        sgWetAlertState.audioContext = ctx;
        if (ctx.state !== 'running') {
            const resumed = ctx.resume();
            if (resumed && typeof resumed.then === 'function') {
                resumed.then(() => {
                    if (ctx.state === 'running') sgAudioReady();
                }).catch(() => {});
            }
        } else {
            sgAudioReady();
        }
    } catch (e) {
        console.warn('Audio SmartGrow tidak dapat dijalankan:', e);
    }
}

function sgAudioReady() {
    sgWetAlertState.soundEnabled = true;
    if (sgWetAlertState.pendingAlarm &&
        document.getElementById('sgWetAlertOverlay').classList.contains('is-open')) {
        sgWetAlertState.pendingAlarm = false;
        sgWetAlertTone();
    }
}

// Inisialisasi tanpa klik tombol. Jika browser sudah mengizinkan autoplay,
// alarm langsung dapat berbunyi ketika peringatan muncul.
sgTryUnlockAudio();
window.addEventListener('pointerdown', sgTryUnlockAudio, { passive: true });
window.addEventListener('keydown', sgTryUnlockAudio);

// Buat kartu peringatan tanpa innerHTML agar nama tanaman tetap aman.
function sgRenderWetAlert(plantRows) {
    const list = document.getElementById('sgWetAlertList');
    list.replaceChildren();
    plantRows.forEach(plant => {
        const li = document.createElement('li');
        const top = document.createElement('div');
        top.className = 'sg-alert-plant';
        const name = document.createElement('span');
        name.className = 'sg-alert-plant-name';
        name.textContent = plant.name;
        const tag = document.createElement('span');
        tag.className = 'sg-alert-tag';
        tag.textContent = plant.label + ' · Terlalu lembap';
        top.append(name, tag);
        const metrics = document.createElement('div');
        metrics.className = 'sg-alert-metrics';
        const current = document.createElement('div');
        const currentLabel = document.createElement('span');
        currentLabel.className = 'sg-alert-metric-label';
        currentLabel.textContent = 'Kelembapan saat ini';
        const currentValue = document.createElement('strong');
        currentValue.className = 'sg-alert-metric-value';
        currentValue.textContent = plant.moisture.toFixed(1) + '%';
        current.append(currentLabel, currentValue);
        const limit = document.createElement('div');
        const limitLabel = document.createElement('span');
        limitLabel.className = 'sg-alert-metric-label';
        limitLabel.textContent = 'Batas maksimum';
        const limitValue = document.createElement('strong');
        limitValue.className = 'sg-alert-metric-value sg-alert-metric-limit';
        limitValue.textContent = plant.max.toFixed(1) + '%';
        limit.append(limitLabel, limitValue);
        metrics.append(current, limit);
        li.append(top, metrics);
        list.appendChild(li);
    });
}

function sgCheckWetAlerts(data) {
    const overlay = document.getElementById('sgWetAlertOverlay');
    const clearOldAlert = () => {
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
        sgWetAlertState.activeKeys.clear();
        sgWetAlertState.dismissedKeys.clear();
        sgWetAlertState.pendingAlarm = false;
    };
    if (!data || !data.online || !data.reading || !Array.isArray(data.plants)) {
        clearOldAlert();
        return;
    }
    // API status yang sudah direvisi menghitung usia sensor di MySQL.
    // Jangan parse DATETIME lokal lewat Date.parse: zona waktu bisa keliru.
    // Fail-closed jika backend belum mengirim is_fresh.
    if (data.reading.is_fresh !== true) {
        clearOldAlert();
        return;
    }

    const wetPlants = [];
    const newKeys = new Set();
    for (const plant of data.plants) {
        if (!plant || plant.active === false) continue;
        const position = Number(plant.position);
        const moisture = plant.moisture === null || plant.moisture === undefined ? NaN : Number(plant.moisture);
        const max = plant.moisture_max === null || plant.moisture_max === undefined ? NaN : Number(plant.moisture_max);
        if (!Number.isInteger(position) || position < 1 || position > 3 ||
            !Number.isFinite(moisture) || moisture < 0 || moisture > 100 ||
            !Number.isFinite(max) || max < 0 || max > 100 || moisture <= max) continue;
        const label = 'T' + position;
        // Gunakan ID tanaman agar penggantian T3 tidak membawa dismissal lama.
        const key = label + ':' + String(plant.id ?? plant.name ?? '');
        newKeys.add(key);
        wetPlants.push({key, label, name: String(plant.name || label), moisture, max});
    }
    for (const key of sgWetAlertState.activeKeys) {
        if (!newKeys.has(key)) sgWetAlertState.dismissedKeys.delete(key);
    }
    sgWetAlertState.activeKeys = newKeys;
    // Jika pembacaan terkini sudah normal, tutup popup lama dan siapkan
    // peringatan baru bila kelembapan kembali melampaui batas.
    if (!wetPlants.length) { clearOldAlert(); return; }
    const toNotify = wetPlants.filter(plant => !sgWetAlertState.dismissedKeys.has(plant.key));
    if (!toNotify.length) {
        overlay.classList.remove('is-open');
        overlay.setAttribute('aria-hidden', 'true');
        sgWetAlertState.pendingAlarm = false;
        return;
    }
    if (overlay.classList.contains('is-open')) {
        // Perbarui isi popup yang terbuka saat nilai sensor berubah,
        // tanpa membunyikan alarm berulang setiap polling.
        sgRenderWetAlert(toNotify);
        return;
    }
    sgRenderWetAlert(toNotify);
    overlay.classList.add('is-open');
    overlay.setAttribute('aria-hidden', 'false');
    if (sgWetAlertState.soundEnabled) {
        sgWetAlertTone();
    } else {
        sgWetAlertState.pendingAlarm = true;
        sgTryUnlockAudio();
    }
}

let statusRequestRunning = false;

async function loadStatus() {
    if (statusRequestRunning) return;
    statusRequestRunning = true;

    try {

        const response =
            await fetch(
                'api/status.php',
                {
                    cache:'no-store',
                    credentials:'same-origin'
                }
            );


        if (!response.ok) {

            throw new Error(
                'HTTP '
                + response.status
            );
        }


        const data =
            await response.json();

        if (data.ok === false) {
            throw new Error(data.error || 'Status API gagal');
        }

        isiStatus(data);
        sgCheckWetAlerts(data);


    } catch (error) {

        console.error(
            'Status:',
            error
        );


        setPill(
            $('espPill'),
            'bad',
            'Gagal memuat'
        );
    } finally {
        statusRequestRunning = false;
    }
}


/* =====================================================
   LOAD HISTORY
===================================================== */

async function loadHistory() {

    try {

        const response =
            await fetch(
                'api/history.php?limit=5',
                {
                    cache:'no-store',
                    credentials:'same-origin'
                }
            );


        if (!response.ok) {

            throw new Error(
                'HTTP '
                + response.status
            );
        }


        const data =
            await response.json();


        isiHistory(data);


    } catch (error) {

        console.error(
            'History:',
            error
        );


        $('historyBody')
            .innerHTML =
            '<tr>'
            + '<td colspan="7" '
            + 'class="riwayat-empty text-danger">'
            + 'Gagal memuat riwayat.'
            + '</td>'
            + '</tr>';
    }
}


/* =====================================================
   START
===================================================== */

loadStatus();

loadHistory();

loadWeather();


/* status sensor dan pompa diperbarui otomatis setiap 5 detik */

setInterval(
    loadStatus,
    5000
);


/*
 * Cuaca Parepare diperbarui tiap 60 detik.
 * weather_service.php sendiri menggunakan cache 5 menit.
 */

setInterval(
    loadWeather,
    60000
);


/* history diperbarui setiap 30 detik */

setInterval(
    loadHistory,
    30000
);

</script>


</body>
</html>