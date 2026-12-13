<?php
/**
 * SmartGrow - Smart Garden
 * Halaman 3 Tanaman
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

<title>Tanaman — SmartGrow</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet">

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    rel="stylesheet">

<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">
<link rel="stylesheet" href="assets/css/sidebar.css">
<style>

:root {
    --gelap:#10231a;
    --hijau:#2e7d32;
    --hijau-tua:#1b5e20;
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

* {
    box-sizing:border-box;
}

body {
    margin:0;
    font-family:'Plus Jakarta Sans',sans-serif;
    background:var(--kertas);
    color:var(--ink);
}

/* CONTENT */

.isi {
    margin-left:var(--sisi);
    min-height:100vh;
}

.bar-atas {
    background:white;
    border-bottom:1px solid var(--garis);
    padding:.9rem 1.5rem;
    min-height:74px;
    display:flex;
    align-items:center;
    gap:1rem;
    position:sticky;
    top:0;
    z-index:1020;
}

.bar-atas h1 {
    margin:0;
    font-size:1.15rem;
    font-weight:800;
}

.sapa {
    font-size:.78rem;
    color:var(--mut);
    margin-top:.15rem;
}

.btn-menu {
    display:none;
    border:1px solid var(--garis);
    background:white;
    border-radius:8px;
    width:38px;
    height:38px;
}

.halaman {
    padding:1.4rem 1.5rem 3rem;
}

/* PANEL */

.panel {
    background:white;
    border:1px solid var(--garis);
    border-radius:14px;
    padding:1.15rem;
}

.panel h2 {
    margin:0;
    font-size:1rem;
    font-weight:800;
}

.sub {
    color:var(--mut);
    font-size:.78rem;
    margin-top:.2rem;
}

/* SUMMARY */

.ukur {
    position: relative;
    overflow: hidden;
    background: white;
    border: 1px solid var(--garis);
    border-radius: 18px;
    padding: 1rem 1rem .95rem;
    min-height: 132px;
    height: 100%;
    box-shadow: 0 8px 24px rgba(16,35,26,.045);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        border-color .2s ease;
}

.ukur:hover {
    transform: translateY(-3px);
    border-color: #d4e3d7;
    box-shadow: 0 14px 30px rgba(16,35,26,.075);
}

.ukur::after {
    content: "";
    position: absolute;
    top: -28px;
    right: -28px;
    width: 94px;
    height: 94px;
    border-radius: 50%;
    background: rgba(46,125,50,.065);
}

.ukur::before {
    content: "";
    position: absolute;
    left: 0;
    top: 18px;
    bottom: 18px;
    width: 4px;
    border-radius: 999px;
    background: linear-gradient(180deg,#45a766,#278647);
}

.ukur-top,
.ukur-main,
.ukur-footer {
    position: relative;
    z-index: 1;
}

.ukur-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: .75rem;
}

.ukur .nama {
    display: flex;
    align-items: center;
    gap: .55rem;
    color: var(--mut);
    font-size: .77rem;
    font-weight: 700;
}

.ukur-icon {
    width: 34px;
    height: 34px;
    flex: 0 0 34px;
    display: grid;
    place-items: center;
    border-radius: 10px;
    background: #eaf6ed;
    color: #24834a;
    font-size: 1rem;
}

.ukur-chip {
    display: inline-flex;
    align-items: center;
    gap: .3rem;
    padding: .3rem .55rem;
    border-radius: 999px;
    background: #f1f6f2;
    color: #738078;
    font-size: .64rem;
    font-weight: 800;
    white-space: nowrap;
}

.ukur-chip.ok {
    background: var(--ok-bg);
    color: var(--ok);
}

.ukur-chip.info {
    background: #e8f1fb;
    color: #356a9d;
}

.ukur-main {
    margin-top: .72rem;
}

.ukur .nilai {
    margin: 0;
    color: #163326;
    font-size: 1.75rem;
    line-height: 1;
    font-weight: 800;
    letter-spacing: -.035em;
}

.ukur .nilai.time {
    font-size: 1.22rem;
    letter-spacing: -.015em;
}

.ukur-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: .5rem;
    margin-top: .7rem;
}

.ukur .ket {
    color: var(--mut);
    font-size: .7rem;
}

.ukur-date {
    color: #8a958f;
    font-size: .66rem;
    font-weight: 600;
    text-align: right;
}

@media (max-width:575px) {
    .ukur {
        min-height: 118px;
        padding: .82rem;
    }

    .ukur .nilai {
        font-size: 1.45rem;
    }

    .ukur .nilai.time {
        font-size: 1rem;
    }

    .ukur-icon {
        width: 30px;
        height: 30px;
        flex-basis: 30px;
    }
}

/* PILLS */

.pill {
    display:inline-flex;
    align-items:center;
    border-radius:999px;
    padding:.3rem .65rem;
    font-size:.75rem;
    font-weight:700;
}

.pill.ok {
    background:var(--ok-bg);
    color:var(--ok);
}

.pill.warn {
    background:var(--warn-bg);
    color:var(--warn);
}

.pill.bad {
    background:var(--bad-bg);
    color:var(--bad);
}

.pill.na {
    background:var(--na-bg);
    color:var(--na);
}

/* PLANT CARD */

.plant-card {
    position: relative;
    overflow: hidden;
    background: linear-gradient(180deg,#ffffff 0%,#fbfefc 100%);
    border: 1px solid var(--garis);
    border-radius: 18px;
    padding: 1rem;
    height: 100%;
    box-shadow: 0 8px 24px rgba(16,35,26,.045);
    transition:
        transform .2s ease,
        box-shadow .2s ease,
        border-color .2s ease;
}

.plant-card:hover {
    transform: translateY(-4px);
    border-color: #d4e4d8;
    box-shadow: 0 15px 30px rgba(16,35,26,.075);
}

.plant-card::after {
    content: "";
    position: absolute;
    top: -30px;
    right: -30px;
    width: 105px;
    height: 105px;
    border-radius: 50%;
    background: rgba(46,125,50,.055);
    pointer-events: none;
}

.plant-card.sensor-t1 {
    --sensor:#2e7d32;
    --sensor-soft:#e8f5ec;
}

.plant-card.sensor-t2 {
    --sensor:#2877b8;
    --sensor-soft:#e9f3fb;
}

.plant-card.sensor-t3 {
    --sensor:#e47b19;
    --sensor-soft:#fff2e4;
}

.plant-card::before {
    content: "";
    position: absolute;
    left: 0;
    top: 18px;
    bottom: 18px;
    width: 4px;
    border-radius: 999px;
    background: var(--sensor,#2e7d32);
}

.plant-head {
    position: relative;
    z-index: 1;
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:.8rem;
}

.plant-head-main {
    display: flex;
    align-items: flex-start;
    gap: .75rem;
    min-width: 0;
}

.plant-icon {
    width:44px;
    height:44px;
    flex: 0 0 44px;
    border-radius:12px;
    background:var(--sensor-soft,#e9f5ea);
    color:var(--sensor,#2e7d32);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:1.25rem;
}

.plant-code {
    color:var(--mut);
    font-size:.72rem;
    font-weight:700;
}

.plant-name {
    color: #183326;
    font-size:.98rem;
    font-weight:800;
    margin-top:.08rem;
    line-height: 1.25;
}

.plant-species {
    margin-top: .2rem;
    color: var(--mut);
    font-size: .72rem;
}

.plant-status-stack {
    position: relative;
    z-index: 1;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: .38rem;
}

.sensor-code-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 38px;
    height: 30px;
    padding: 0 .55rem;
    border-radius: 999px;
    background: var(--sensor-soft,#e8f5ec);
    color: var(--sensor,#2e7d32);
    font-size: .67rem;
    font-weight: 800;
}

.moisture-wrap {
    position: relative;
    z-index: 1;
    margin-top: .9rem;
}

.moisture-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: .7rem;
    margin-bottom: .65rem;
}

.moisture-copy {
    min-width: 0;
}

.moisture {
    color: #173326;
    font-size:2rem;
    line-height: 1;
    font-weight:800;
    margin:0 0 .26rem;
    letter-spacing: -.04em;
}

.moisture-label {
    color: var(--mut);
    font-size: .7rem;
}

.progress {
    height:8px;
    overflow: hidden;
    background:#edf1ed;
    border-radius:999px;
}

.plant-card .progress-bar {
    border-radius: 999px;
    background: var(--sensor,#2e7d32) !important;
}

.plant-info-grid {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: .65rem;
    margin-top: .85rem;
}

.plant-info-box {
    min-height: 58px;
    padding: .65rem .7rem;
    border-radius: 11px;
    border: 1px solid #e7ede8;
    background: #f8faf8;
}

.plant-info-box span {
    display: block;
    color: var(--mut);
    font-size: .65rem;
    margin-bottom: .25rem;
}

.plant-info-box strong {
    display: block;
    color: #203b2c;
    font-size: .78rem;
    font-weight: 800;
}

.plant-footer {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: .8rem;
    margin-top: .9rem;
    padding-top: .8rem;
    border-top: 1px dashed #e3eae5;
}

.plant-notes {
    min-width: 0;
    flex: 1;
    color: var(--mut);
    font-size: .68rem;
    line-height: 1.45;
}

.btn-edit {
    border:1px solid var(--hijau);
    background:white;
    color:var(--hijau);
    border-radius:8px;
    padding:.45rem .7rem;
    font-size:.8rem;
    font-weight:700;
}

.btn-edit:hover {
    background:var(--hijau);
    color:white;
}

@media(max-width:575px) {
    .plant-card {
        padding: .85rem;
    }

    .plant-info-grid {
        grid-template-columns: 1fr 1fr;
        gap: .5rem;
    }

    .plant-footer {
        flex-direction: column;
        align-items: stretch;
    }

    .plant-actions {
        justify-content: flex-end;
    }
}

/* MODAL */

.form-label {
    font-size:.8rem;
    font-weight:600;
}

.form-control,
.form-select {
    border-color:var(--garis);
}

.form-control:focus,
.form-select:focus {
    border-color:var(--hijau);
    box-shadow:0 0 0 .2rem rgba(46,125,50,.12);
}

@media(max-width:991px) {

    .btn-menu {
        display:inline-flex;
        align-items:center;
        justify-content:center;
    }

    .halaman {
        padding:1rem;
    }

    .bar-atas {
        padding:.8rem 1rem;
    }
}

/* =========================================================
   TOMBOL AKSI KARTU TANAMAN
========================================================= */

.plant-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
    flex-shrink: 0;
}

.plant-actions .btn-edit,
.plant-actions .btn-delete-plant {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 5px;

    width: auto;
    min-width: 74px;
    height: 38px;

    padding: 0 12px;

    border-radius: 8px;
    background: #fff;

    font-size: 14px;
    font-weight: 600;
    line-height: 1;

    white-space: nowrap;
    cursor: pointer;
}

/* Edit */

.plant-actions .btn-edit {
    color: #198754;
    border: 1px solid #198754;
}

.plant-actions .btn-edit:hover {
    color: #fff;
    background: #198754;
}

/* Hapus */

.plant-actions .btn-delete-plant {
    color: #dc3545;
    border: 1px solid #dc3545;
}

.plant-actions .btn-delete-plant:hover {
    color: #fff;
    background: #dc3545;
}

/* =========================================================
   MODAL TAMBAH TANAMAN - TAMPILAN BARU
========================================================= */

#addPlantModal .modal-dialog {
    max-width: 600px;
}

#addPlantModal .modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(16, 35, 26, .22);
}

/* HEADER HIJAU */

#addPlantModal .modal-header {
    position: relative;
    overflow: hidden;

    padding: 20px 22px;

    border-bottom: 0;

    background:
        linear-gradient(
            135deg,
            #dff7e7 0%,
            #b9efca 55%,
            #83dfa2 100%
        );
}

/* dekorasi daun */

/* Watermark logo SmartGrow di kanan header */
#addPlantModal .smartgrow-header-watermark {
    position: absolute;
    right: 72px;
    top: 50%;

    transform: translateY(-50%);

    width: 72px;
    height: 72px;

    display: flex;
    align-items: center;
    justify-content: center;

    color: #198754;
    font-size: 64px;

    opacity: .16;

    pointer-events: none;
    z-index: 1;
}

#addPlantModal .smartgrow-header-watermark i {
    line-height: 1;
}

/* judul */

#addPlantModal .modal-title {
    position: relative;
    z-index: 2;

    display: flex;
    align-items: center;
    gap: 13px;

    margin: 0;

    font-size: 1.25rem;
    font-weight: 800;
    color: #10231a;
}

/* kotak icon */

#addPlantModal .modal-title .add-plant-title-icon {
    width: 38px;
    height: 38px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    flex-shrink: 0;

    background: transparent;

    color: #198754;
    font-size: 1.75rem;
    line-height: 1;
}

#addPlantModal .modal-title .add-plant-title-icon i {
    display: block;
    line-height: 1;
}

/* teks kecil header */

#addPlantModal .add-plant-title-text {
    display: flex;
    flex-direction: column;
}

#addPlantModal .add-plant-subtitle {
    margin-top: 3px;

    font-size: .78rem;
    font-weight: 500;

    color: #527060;
}

/* tombol X */
#addPlantModal .btn-close {
    position: absolute;
    z-index: 5;

    top: 20px;
    right: 20px;

    width: 34px;
    height: 34px;

    margin: 0;
    padding: 0;

    border-radius: 50%;

    opacity: .72;
}

#addPlantModal .btn-close:hover {
    background-color: rgba(255, 255, 255, .35);
    opacity: 1;
}
/* =========================================================
   MODAL EDIT TANAMAN
========================================================= */

#editModal .modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(16, 35, 26, .22);
}

#editModal .edit-plant-header {
    position: relative;
    overflow: hidden;

    min-height: 92px;
    padding: 18px 22px;

    border-bottom: 0;

    background: linear-gradient(
        135deg,
        #dff7e7 0%,
        #b9efca 55%,
        #83dfa2 100%
    );
}

/* Judul */

#editModal .modal-title {
    position: relative;
    z-index: 2;

    display: flex;
    align-items: center;
    gap: 13px;

    margin: 0;

    color: #10231a;
    font-size: 1.25rem;
    font-weight: 800;
}

/* Kotak icon */

#editModal .edit-plant-title-icon {
    width: 48px;
    height: 48px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    flex-shrink: 0;

    border-radius: 12px;

    background: rgba(255, 255, 255, .72);

    color: #198754;
    font-size: 1.25rem;
}

/* Judul + subtitle */

#editModal .edit-plant-title-text {
    display: flex;
    flex-direction: column;
}

#editModal .edit-plant-subtitle {
    margin-top: 3px;

    color: #527060;

    font-size: .78rem;
    font-weight: 500;
}

/* Watermark */

#editModal .edit-plant-watermark {
    position: absolute;

    right: 70px;
    top: 50%;

    transform: translateY(-50%);

    display: flex;
    align-items: center;
    justify-content: center;

    width: 72px;
    height: 72px;

    color: #198754;
    font-size: 64px;

    opacity: .18;

    pointer-events: none;
    z-index: 1;
}

#editModal .edit-plant-watermark i {
    line-height: 1;
}

/* X */

#editModal .btn-close {
    position: absolute;

    top: 20px;
    right: 20px;

    width: 34px;
    height: 34px;

    margin: 0;
    padding: 0;

    border-radius: 50%;

    opacity: .72;
    z-index: 5;
}

#editModal .btn-close:hover {
    background-color: rgba(255, 255, 255, .35);
    opacity: 1;
}

/* =========================================================
   MODAL EDIT TANAMAN
========================================================= */

#editModal .modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 20px 60px rgba(16, 35, 26, .22);
}

/* Header */
#editModal .edit-plant-header {
    position: relative;
    overflow: hidden;

    min-height: 92px;
    padding: 18px 22px;

    border-bottom: 0;

    background: linear-gradient(
        135deg,
        #dff7e7 0%,
        #b9efca 55%,
        #83dfa2 100%
    );
}

/* Judul */
#editModal .modal-title {
    position: relative;
    z-index: 2;

    display: flex;
    align-items: center;
    gap: 12px;

    margin: 0;

    color: #10231a;
    font-size: 1.25rem;
    font-weight: 800;
}

/* Logo kiri */
#editModal .edit-plant-title-icon {
    width: 38px;
    height: 38px;

    display: inline-flex;
    align-items: center;
    justify-content: center;

    flex-shrink: 0;

    background: transparent;

    color: #198754;
    font-size: 1.75rem;
    line-height: 1;
}

#editModal .edit-plant-title-icon i {
    display: block;
    line-height: 1;
}

/* Judul dan subtitle */
#editModal .edit-plant-title-text {
    display: flex;
    flex-direction: column;
}

#editModal .edit-plant-subtitle {
    margin-top: 3px;

    color: #527060;
    font-size: .78rem;
    font-weight: 500;
}

/* Watermark kanan */
#editModal .edit-plant-watermark {
    position: absolute;

    right: 72px;
    top: 50%;

    transform: translateY(-50%);

    width: 72px;
    height: 72px;

    display: flex;
    align-items: center;
    justify-content: center;

    color: #198754;
    font-size: 64px;

    opacity: .16;

    pointer-events: none;
    z-index: 1;
}

#editModal .edit-plant-watermark i {
    display: block;
    line-height: 1;
}

/* Tombol X */
#editModal .btn-close {
    position: absolute;

    top: 20px;
    right: 20px;

    width: 34px;
    height: 34px;

    margin: 0;
    padding: 0;

    border-radius: 50%;

    opacity: .72;
    z-index: 5;
}

#editModal .btn-close:hover {
    background-color: rgba(255, 255, 255, .35);
    opacity: 1;
}
/* =========================================================
   ISI FORM EDIT TANAMAN
========================================================= */

#editModal .modal-body {
    padding: 20px 16px 16px;
}

/* Jarak setiap field */
#editModal .mb-3 {
    margin-bottom: 16px !important;
}

/* Label */
#editModal .form-label {
    margin-bottom: 7px;

    color: #263b30;
    font-size: .82rem;
    font-weight: 700;
}

/* Input dan select */
#editModal .form-control,
#editModal .form-select {
    min-height: 42px;

    border: 1px solid #dce5df;
    border-radius: 8px;

    font-size: .95rem;

    transition:
        border-color .2s ease,
        box-shadow .2s ease;
}

/* Saat input dipilih */
#editModal .form-control:focus,
#editModal .form-select:focus {
    border-color: #59b879;

    box-shadow:
        0 0 0 3px rgba(25, 135, 84, .10);
}

/* Catatan */
#editModal textarea.form-control {
    min-height: 86px;
    resize: vertical;
}

/* Checkbox */
#editModal .form-check {
    margin-top: 4px;
}

#editModal .form-check-input {
    cursor: pointer;
}

#editModal .form-check-label {
    color: #263b30;
    cursor: pointer;
}

/* Footer */
#editModal .modal-footer {
    padding: 14px 16px;

    border-top: 1px solid #edf1ee;

    background: #fff;

    gap: 8px;
}

/* Tombol batal */
#editModal .modal-footer .btn-light {
    border: 1px solid #e1e7e3;
    background: #f8faf9;
}

/* Tombol simpan */
#editModal .modal-footer .btn-success {
    min-width: 102px;

    border-color: #198754;
    background: #198754;

    font-weight: 600;
}
/* Tombol Tambah Jenis Tanaman */
#editModal #btnAddSpecies {
    display: inline-flex;
    align-items: center;
    gap: 6px;

    margin-top: 8px;
    padding: 6px 10px;

    border: 1px solid #9bd7af;
    border-radius: 7px;

    background: #f1fbf4;
    color: #198754;

    font-size: .82rem;
    font-weight: 600;

    transition: all .2s ease;
}

#editModal #btnAddSpecies:hover {
    border-color: #198754;
    background: #e2f6e8;
    color: #146c43;
}

#editModal #btnAddSpecies:active {
    transform: translateY(1px);
}


/* Refinement tombol pada plant-card modern */
.plant-footer .plant-actions .btn-edit,
.plant-footer .plant-actions .btn-delete-plant {
    min-width: 68px;
    height: 34px;
    padding: 0 10px;
    font-size: .72rem;
}

</style>

</head>

<body>

<?php
$activePage = 'tanaman';
require __DIR__ . '/includes/sidebar.php';
?>

<!-- CONTENT -->

<div class="isi">

<?php
$topNavTitle = 'Data Tanaman';
$topNavSubtitle = 'Pengaturan dan kondisi 3 tanaman Smart Garden';
$topNavStatusId = 'sensorStatus';
$topNavStatusText = 'Menunggu data';
$topNavStatusClass = 'na';
$topNavExtraActions = $isSuperadmin
    ? '<button class="btn btn-success btn-sm" id="btnAddPlant" type="button"><i class="bi bi-plus-lg"></i> Tambah Tanaman</button>'
    : '';
require __DIR__ . '/includes/topnav.php';
?>


<main class="halaman">

<!-- SUMMARY -->

<div class="row g-3 mb-3">

<div class="col-6 col-lg-3">

<div class="ukur">

    <div class="ukur-top">

        <div class="nama">
            <span class="ukur-icon">
                <i class="bi bi-flower3"></i>
            </span>
            Total Tanaman
        </div>

        <span class="ukur-chip">
            T1–T3
        </span>

    </div>

    <div class="ukur-main">
        <div class="nilai" id="totalPlants">–</div>
    </div>

    <div class="ukur-footer">
        <div class="ket">Posisi yang terisi</div>
        <div class="ukur-date" id="totalPlantNote">3 posisi tersedia</div>
    </div>

</div>

</div>


<div class="col-6 col-lg-3">

<div class="ukur">

    <div class="ukur-top">

        <div class="nama">
            <span class="ukur-icon">
                <i class="bi bi-check-circle"></i>
            </span>
            Tanaman Aktif
        </div>

        <span class="ukur-chip ok" id="activePlantBadge">
            Monitoring
        </span>

    </div>

    <div class="ukur-main">
        <div class="nilai" id="activePlants">–</div>
    </div>

    <div class="ukur-footer">
        <div class="ket">Tanaman yang dimonitor</div>
        <div class="ukur-date" id="activePlantNote">Menunggu data</div>
    </div>

</div>

</div>


<div class="col-6 col-lg-3">

<div class="ukur">

    <div class="ukur-top">

        <div class="nama">
            <span class="ukur-icon">
                <i class="bi bi-droplet-half"></i>
            </span>
            pH Air Terbaru
        </div>

        <span class="ukur-chip info">
            Air
        </span>

    </div>

    <div class="ukur-main">
        <div class="nilai" id="latestPh">–</div>
    </div>

    <div class="ukur-footer">
        <div class="ket">Kelayakan penyiraman</div>
        <div class="ukur-date" id="waterQuality">Belum ada data</div>
    </div>

</div>

</div>


<div class="col-6 col-lg-3">

<div class="ukur">

    <div class="ukur-top">

        <div class="nama">
            <span class="ukur-icon">
                <i class="bi bi-clock-history"></i>
            </span>
            Data Terakhir
        </div>

        <span class="ukur-chip">
            Live
        </span>

    </div>

    <div class="ukur-main">
        <div class="nilai time" id="lastReadingTime">–</div>
    </div>

    <div class="ukur-footer">
        <div class="ket">Pembacaan sensor</div>
        <div class="ukur-date" id="lastReadingDate">Belum ada data</div>
    </div>

</div>

</div>

</div>


<!-- INFO -->

<div class="panel mb-3">

<h2>Media Tanam</h2>

<div class="sub">
    Tiga tanaman menggunakan media tanah.
    Setiap posisi dipantau oleh sensor kelembapan tanah.
    pH yang ditampilkan merupakan pH air yang digunakan
    untuk penyiraman.
</div>

</div>


<!-- PLANTS -->

<div class="row g-3" id="plantContainer">

<div class="col-12">

<div class="panel text-center text-secondary py-5">
    Memuat data tanaman...
</div>

</div>

</div>

</main>

</div>


<!-- MODAL EDIT -->

<div
    class="modal fade"
    id="editModal"
    tabindex="-1">

<div class="modal-dialog modal-dialog-centered">

<div class="modal-content">

<div class="modal-header edit-plant-header">

    <!-- Watermark kanan -->
    <div class="edit-plant-watermark">
        <i class="bi bi-flower1"></i>
    </div>

    <h5 class="modal-title">

        <span class="edit-plant-title-icon">
            <i class="bi bi-flower1"></i>
        </span>

        <span class="edit-plant-title-text">

            <span>
                Edit Tanaman
            </span>

            <span class="edit-plant-subtitle">
                Perbarui informasi tanaman Smart Garden
            </span>

        </span>

    </h5>

    <button
        type="button"
        class="btn-close"
        data-bs-dismiss="modal"
        aria-label="Tutup">
    </button>

</div>


<div class="modal-body">

<input
    type="hidden"
    id="editId">


<div class="mb-3">

<label
    for="editName"
    class="form-label">

    Nama Tanaman

</label>

<input
    type="text"
    class="form-control"
    id="editName"
    maxlength="100">

</div>


<div class="mb-3">

<label
    for="editSpecies"
    class="form-label">

    Jenis Tanaman

</label>

<select
    class="form-select"
    id="editSpecies">

</select>
<button
    type="button"
    class="btn btn-sm btn-outline-success mt-2"
    id="btnAddSpecies">
    <i class="bi bi-plus-circle me-1"></i>
    Tambah Jenis Tanaman
</button>
</div>


<div class="mb-3">

<label
    for="editPlantedAt"
    class="form-label">

    Tanggal Tanam

</label>

<input
    type="date"
    class="form-control"
    id="editPlantedAt">

</div>


<div class="mb-3">

<label
    for="editNotes"
    class="form-label">

    Catatan

</label>

<textarea
    class="form-control"
    id="editNotes"
    rows="3"
    maxlength="255">
</textarea>

</div>


<div class="form-check">

<input
    class="form-check-input"
    type="checkbox"
    id="editActive">

<label
    class="form-check-label"
    for="editActive">

    Tanaman aktif dan dimonitor

</label>

</div>


<div
    class="alert alert-danger mt-3 d-none"
    id="editError">
</div>

</div>


<div class="modal-footer">

<button
    type="button"
    class="btn btn-light"
    data-bs-dismiss="modal">

    Batal

</button>

<button
    type="button"
    class="btn btn-success"
    id="btnSave">

    <i class="bi bi-check-lg"></i>
    Simpan

</button>

</div>

</div>

</div>

</div>

<!-- MODAL TAMBAH TANAMAN -->
<div
    class="modal fade"
    id="addPlantModal"
    tabindex="-1"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

    <!-- Watermark Logo SmartGrow -->
    <div class="smartgrow-header-watermark">
        <i class="bi bi-flower1"></i>
    </div>

    <h5 class="modal-title">

        <span class="add-plant-title-icon">
            <i class="bi bi-flower1"></i>
        </span>

        <span class="add-plant-title-text">

            <span>
                Tambah Tanaman
            </span>

            <span class="add-plant-subtitle">
                Tambahkan tanaman baru ke dalam Smart Garden
            </span>

        </span>

    </h5>

    <button
        type="button"
        class="btn-close"
        data-bs-dismiss="modal"
        aria-label="Tutup">
    </button>

</div>

            <div class="modal-body">

                <div
                    class="alert alert-danger d-none"
                    id="addPlantError">
                </div>

                <!-- POSISI -->
                <div class="mb-3">

                    <label
                        for="addPlantPosition"
                        class="form-label">
                        Posisi Tanaman
                    </label>

                    <select
                        class="form-select"
                        id="addPlantPosition">

                        <option value="">
                            Pilih posisi kosong
                        </option>

                    </select>

                    <div class="form-text">
                        Hanya posisi T1 sampai T3 yang belum digunakan.
                    </div>

                </div>

                <!-- JENIS TANAMAN -->
                <div class="mb-3">

                    <label
                        for="addPlantSpecies"
                        class="form-label">
                        Jenis Tanaman
                    </label>

                    <select
                        class="form-select"
                        id="addPlantSpecies">

                        <option value="">
                            Pilih jenis tanaman
                        </option>

                    </select>

                </div>

                <!-- NAMA TANAMAN -->
                <div class="mb-3">

                    <label
                        for="addPlantName"
                        class="form-label">
                        Nama Tanaman
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="addPlantName"
                        maxlength="100"
                        placeholder="Contoh: Bayam - Pot 4">

                </div>

                <!-- TANGGAL TANAM -->
                <div class="mb-3">

                    <label
                        for="addPlantPlantedAt"
                        class="form-label">
                        Tanggal Tanam
                    </label>

                    <input
                        type="date"
                        class="form-control"
                        id="addPlantPlantedAt">

                </div>

                <!-- CATATAN -->
                <div class="mb-3">

                    <label
                        for="addPlantNotes"
                        class="form-label">
                        Catatan
                    </label>

                    <textarea
                        class="form-control"
                        id="addPlantNotes"
                        rows="3"
                        maxlength="255"
                        placeholder="Catatan tambahan (opsional)">
                    </textarea>

                </div>

                <div class="form-check">

                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="addPlantActive"
                        checked>

                    <label
                        class="form-check-label"
                        for="addPlantActive">
                        Tanaman aktif dan dimonitor
                    </label>

                </div>

            </div>

            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-light"
                    data-bs-dismiss="modal">
                    Batal
                </button>

                <button
                    type="button"
                    class="btn btn-success"
                    id="btnSavePlant">

                    <i class="bi bi-check-lg"></i>
                    Simpan Tanaman

                </button>

            </div>

        </div>

    </div>

</div>


<!-- MODAL TAMBAH JENIS TANAMAN -->

<!-- MODAL TAMBAH JENIS TANAMAN -->
<div
    class="modal fade"
    id="addSpeciesModal"
    tabindex="-1"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h5 class="modal-title">
                    Tambah Jenis Tanaman
                </h5>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>

            <div class="modal-body">

                <!-- Katalog tanaman polybag: pilih tanpa mengetik batas kelembapan -->
                <div class="mb-3">
                    <label for="smartgrowCatalogChoice" class="form-label">Pilih tanaman dari katalog polybag</label>
                    <select id="smartgrowCatalogChoice" class="form-select">
                        <option value="">-- Pilih jenis tanaman --</option>
                    </select>
                    <div class="form-text">Nama serta rentang kelembapan terisi otomatis. Nilai ini hanya konfigurasi awal SmartGrow dan perlu kalibrasi sensor.</div>
                </div>

                <!-- Nama jenis -->
                <div class="mb-3">

                    <label
                        for="addSpeciesName"
                        class="form-label">
                        Nama Jenis Tanaman
                    </label>

                    <input
                        type="text"
                        class="form-control"
                        id="addSpeciesName"
                        placeholder="Terisi setelah memilih tanaman"
                        readonly>

                </div>


                <!-- Kelembapan -->
                <div class="row">

                    <div class="col-6 mb-3">

                        <label
                            for="addMoistureMin"
                            class="form-label">
                            Kelembapan Min (%)
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="addMoistureMin"
                            readonly
                            min="0"
                            max="100"
                            step="1"
                            value="40">

                    </div>

                    <div class="col-6 mb-3">

                        <label
                            for="addMoistureMax"
                            class="form-label">
                            Kelembapan Max (%)
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="addMoistureMax"
                            readonly
                            min="0"
                            max="100"
                            step="1"
                            value="70">

                    </div>

                </div>


                <div class="form-text mb-3">Rentang kelembapan awal diisi otomatis. pH di bawah masih nilai awal yang dapat disesuaikan setelah pengujian.</div>
                <!-- pH -->
                <div class="row">

                    <div class="col-6 mb-3">

                        <label
                            for="addPhMin"
                            class="form-label">
                            pH Air Min
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="addPhMin"
                            min="0"
                            max="14"
                            step="0.1"
                            value="5.5">

                    </div>

                    <div class="col-6 mb-3">

                        <label
                            for="addPhMax"
                            class="form-label">
                            pH Air Max
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="addPhMax"
                            min="0"
                            max="14"
                            step="0.1"
                            value="7.0">

                    </div>

                </div>


                <!-- Deskripsi -->
                <div class="mb-3">

                    <label
                        for="addSpeciesDescription"
                        class="form-label">
                        Deskripsi
                    </label>

                    <textarea
                        class="form-control"
                        id="addSpeciesDescription"
                        rows="3"
                        placeholder="Contoh: Bayam ditanam pada media tanah, kompos, dan sekam bakar."></textarea>

                </div>

                <div
                    class="alert alert-danger d-none mb-0"
                    id="addSpeciesError">
                </div>

            </div>


            <div class="modal-footer">

                <button
                    type="button"
                    class="btn btn-light"
                    data-bs-dismiss="modal">
                    Batal
                </button>

                <button
                    type="button"
                    class="btn btn-success"
                    id="btnSaveSpecies">

                    <i class="bi bi-check-lg"></i>
                    Simpan Jenis Tanaman

                </button>

            </div>

        </div>

    </div>

</div>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>


<script>

const $ = id =>
    document.getElementById(id);

const CSRF =
    <?= json_encode($csrf) ?>;

const IS_SUPERADMIN =
    <?= $isSuperadmin ? 'true' : 'false' ?>;

let plants = [];
let species = [];


/* HELPERS */

function angka(value, decimal = 1) {

    if (
        value === null ||
        value === undefined ||
        value === '' ||
        isNaN(value)
    ) {
        return '–';
    }

    return Number(value)
        .toLocaleString(
            'id-ID',
            {
                minimumFractionDigits:decimal,
                maximumFractionDigits:decimal
            }
        );
}


function escapeHtml(value) {

    return String(value ?? '')
        .replaceAll('&','&amp;')
        .replaceAll('<','&lt;')
        .replaceAll('>','&gt;')
        .replaceAll('"','&quot;')
        .replaceAll("'",'&#039;');
}


function conditionInfo(condition) {

    switch (condition) {

        case 'IDEAL':
            return ['ok','Ideal'];

        case 'KERING':
            return ['bad','Kering'];

        case 'TERLALU_LEMBAP':
            return ['warn','Terlalu lembap'];

        default:
            return ['na','N/A'];
    }
}


/* MOBILE */

$('btnMenu').addEventListener(
    'click',
    () => {

        $('sisi')
            .classList
            .toggle('buka');
    }
);


/* LOAD */

async function loadPlants() {

    try {

        const response =
            await fetch(
                'api/tanaman.php',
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


        if (!data.ok) {

            throw new Error(
                data.error
                || 'API error'
            );
        }


        plants =
            Array.isArray(data.plants)
                ? data.plants.filter(plant => {

                    const position =
                        Number(
                            plant.position_no
                            ?? plant.position
                            ?? plant.positionNo
                            ?? 0
                        );

                    return (
                        position >= 1
                        && position <= 3
                    );
                })
                : [];


        species =
            Array.isArray(data.species)
                ? data.species
                : [];


        renderSummary(
            data.latest_reading
            || {}
        );


        renderPlants();


    } catch (error) {

        console.error(
            'Tanaman:',
            error
        );


        $('plantContainer')
            .innerHTML =
            '<div class="col-12">'
            + '<div class="panel text-center text-danger py-5">'
            + 'Gagal memuat data tanaman.'
            + '</div>'
            + '</div>';
    }
}


/* SUMMARY */

function renderSummary(reading) {

    $('totalPlants').textContent =
        plants.length;


    $('activePlants').textContent =
        plants.filter(
            plant =>
                plant.active
        ).length;


    const addButton =
        $('btnAddPlant');

    if (addButton) {
        const penuh =
            plants.length >= 3;

        addButton.disabled = penuh;

        addButton.title =
            penuh
                ? 'Semua posisi T1-T3 sudah terisi.'
                : 'Tambah tanaman';
    }


    $('latestPh').textContent =
        reading.water_ph !== null
        && reading.water_ph !== undefined
            ? angka(
                reading.water_ph,
                2
            )
            : '–';


    $('waterQuality').textContent =
        reading.water_quality
            ? reading.water_quality
                .replaceAll('_',' ')
            : 'Belum ada data';


    const recordedAt =
        reading.recorded_at
        || null;

    if (recordedAt) {

        const parsedDate =
            new Date(
                recordedAt
                    .replace(' ', 'T')
            );

        if (
            !Number.isNaN(
                parsedDate.getTime()
            )
        ) {

            $('lastReadingTime').textContent =
                parsedDate
                    .toLocaleTimeString(
                        'id-ID',
                        {
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit'
                        }
                    );

            $('lastReadingDate').textContent =
                parsedDate
                    .toLocaleDateString(
                        'id-ID',
                        {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        }
                    );

        } else {

            $('lastReadingTime').textContent =
                recordedAt;

            $('lastReadingDate').textContent =
                'Pembacaan terbaru';
        }

    } else {

        $('lastReadingTime').textContent =
            '–';

        $('lastReadingDate').textContent =
            'Belum ada data';
    }


    const activeCount =
        plants.filter(
            plant => plant.active
        ).length;

    $('totalPlantNote').textContent =
        plants.length + ' dari 3 posisi terisi';

    $('activePlantNote').textContent =
        activeCount === plants.length
        && plants.length > 0
            ? 'Semua aktif'
            : activeCount + ' sedang aktif';

    $('activePlantBadge').textContent =
        activeCount > 0
            ? 'Aktif'
            : 'Tidak aktif';


    if (
        reading.sensor_ok === true
    ) {

        $('sensorStatus').className =
            'pill ok';

        $('sensorStatus').textContent =
            'Sensor normal';

    } else if (
        reading.sensor_ok === false
    ) {

        $('sensorStatus').className =
            'pill bad';

        $('sensorStatus').textContent =
            'Sensor bermasalah';

    } else {

        $('sensorStatus').className =
            'pill na';

        $('sensorStatus').textContent =
            'Belum ada data';
    }
}


/* RENDER PLANTS */

function renderPlants() {

    const container =
        $('plantContainer');


    container.replaceChildren();


    if (!plants.length) {

        container.innerHTML =
            '<div class="col-12">'
            + '<div class="panel text-center text-secondary py-5">'
            + 'Belum ada tanaman.'
            + '</div>'
            + '</div>';

        return;
    }


    plants.forEach(
        plant => {

            const [
                type,
                conditionLabel
            ] =
                conditionInfo(
                    plant.condition
                );


            const moisture =
                plant.moisture;


            const progress =
                moisture !== null
                    ? Math.max(
                        0,
                        Math.min(
                            100,
                            Number(moisture)
                        )
                    )
                    : 0;


            const planted =
                plant.planted_at
                || 'Belum diatur';


            const age =
                plant.days_planted !== null
                    ? plant.days_planted
                        + ' hari'
                    : '–';


            const active =
                plant.active
                    ? '<span class="pill ok">Aktif</span>'
                    : '<span class="pill na">Nonaktif</span>';


            const col =
                document.createElement(
                    'div'
                );


            col.className =
                'col-md-6 col-xl-4';


            const sensorClass =
                'sensor-t'
                + plant.position;


            const plantedDisplay =
                plant.planted_at
                ? new Date(
                    plant.planted_at
                    + 'T00:00:00'
                )
                    .toLocaleDateString(
                        'id-ID',
                        {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        }
                    )
                : 'Belum diatur';


            col.innerHTML = `

<div class="plant-card ${sensorClass}">

    <div class="plant-head">

        <div class="plant-head-main">

            <div class="plant-icon">
                <i class="bi bi-flower3"></i>
            </div>

            <div>

                <div class="plant-code">
                    Posisi ${plant.position}
                </div>

                <div class="plant-name">
                    ${escapeHtml(plant.name)}
                </div>

                <div class="plant-species">
                    ${escapeHtml(
                        plant.species
                        || 'Jenis belum ditentukan'
                    )}
                </div>

            </div>

        </div>


        <div class="plant-status-stack">

            <span class="sensor-code-badge">
                ${escapeHtml(plant.code)}
            </span>

            ${active}

        </div>

    </div>


    <div class="moisture-wrap">

        <div class="moisture-head">

            <div class="moisture-copy">

                <div class="moisture">
                    ${
                        moisture !== null
                            ? angka(moisture,1) + '%'
                            : '–'
                    }
                </div>

                <div class="moisture-label">
                    Kelembapan tanah
                </div>

            </div>


            <span class="pill ${type}">
                ${conditionLabel}
            </span>

        </div>


        <div class="progress">

            <div
                class="progress-bar"
                style="width:${progress}%">
            </div>

        </div>

    </div>


    <div class="plant-info-grid">

        <div class="plant-info-box">

            <span>
                Kelembapan Ideal
            </span>

            <strong>
                ${angka(plant.moisture_min,0)}
                –
                ${angka(plant.moisture_max,0)}%
            </strong>

        </div>


        <div class="plant-info-box">

            <span>
                Rentang pH
            </span>

            <strong>
                ${angka(plant.ph_min,1)}
                –
                ${angka(plant.ph_max,1)}
            </strong>

        </div>


        <div class="plant-info-box">

            <span>
                Tanggal Tanam
            </span>

            <strong>
                ${escapeHtml(plantedDisplay)}
            </strong>

        </div>


        <div class="plant-info-box">

            <span>
                Umur Tanaman
            </span>

            <strong>
                ${escapeHtml(age)}
            </strong>

        </div>

    </div>


    <div class="plant-footer">

        <div class="plant-notes">

            ${escapeHtml(
                plant.notes
                || 'Tidak ada catatan'
            )}

        </div>


        ${IS_SUPERADMIN ? `

        <div class="plant-actions">

            <button
                type="button"
                class="btn-edit"
                data-id="${plant.id}">

                <i class="bi bi-pencil"></i>
                Edit

            </button>


            <button
                type="button"
                class="btn-delete-plant"
                data-id="${plant.id}"
                data-name="${plant.name}"
                data-position="${plant.position}">

                <i class="bi bi-trash"></i>
                Hapus

            </button>

        </div>

        ` : ''}

    </div>

</div>
            `;


            container.appendChild(
                col
            );
        }
    );


    document
    .querySelectorAll(
        '.btn-edit'
    )
    .forEach(
        button => {

            button.addEventListener(
                'click',
                () => {

                    openEdit(
                        Number(
                            button.dataset.id
                        )
                    );
                }
            );
        }
    );


/* =========================================================
   HAPUS / KOSONGKAN TANAMAN
========================================================= */

document
    .querySelectorAll(
        '.btn-delete-plant'
    )
    .forEach(
        button => {

            button.addEventListener(
                'click',
                async () => {

                    const id =
                        Number(
                            button.dataset.id
                        );

                    const name =
                        button.dataset.name
                        || 'Tanaman';

                    const position =
                        Number(
                            button.dataset.position
                        );


                    /* Konfirmasi sebelum hapus */

                    const confirmed =
                        confirm(
                            `Yakin ingin menghapus "${name}" dari T${position}?\n\n`
                            + `Posisi T${position} akan menjadi kosong dan dapat digunakan untuk tanaman baru.`
                        );


                    if (!confirmed) {
                        return;
                    }


                    const originalHTML =
                        button.innerHTML;


                    button.disabled = true;

                    button.innerHTML =
                        '<span class="spinner-border spinner-border-sm"></span>';


                    try {

                        const response =
                            await fetch(
                                'api/tanaman.php',
                                {
                                    method: 'POST',
                                    credentials: 'same-origin',

                                    headers: {
                                        'Content-Type':
                                            'application/json'
                                    },

                                    body: JSON.stringify({
                                        csrf: CSRF,
                                        _action: 'delete_plant',
                                        id: id
                                    })
                                }
                            );


                        const data =
                            await response.json();


                        if (
                            !response.ok ||
                            !data.ok
                        ) {

                            throw new Error(
                                data.error
                                || 'Gagal menghapus tanaman.'
                            );
                        }


                        /*
                         * Ambil ulang data.
                         * Kartu yang dihapus akan hilang
                         * dan posisi menjadi kosong.
                         */

                        await loadPlants();


                    } catch (error) {

                        console.error(
                            'Hapus tanaman:',
                            error
                        );


                        alert(
                            'Gagal menghapus tanaman: '
                            + error.message
                        );


                        button.disabled = false;

                        button.innerHTML =
                            originalHTML;
                    }
                }
            );
        }
    );
}


/* EDIT */

function openEdit(id) {

    const plant =
        plants.find(
            item =>
                Number(item.id)
                === Number(id)
        );


    if (!plant) {
        return;
    }


    $('editId').value =
        plant.id;


    $('editName').value =
        plant.name || '';


    $('editPlantedAt').value =
        plant.planted_at || '';


    $('editNotes').value =
        plant.notes || '';


    $('editActive').checked =
        Boolean(
            plant.active
        );


    $('editError')
        .classList
        .add('d-none');


    const select =
        $('editSpecies');


    select.replaceChildren();


    species.forEach(
        item => {

            const option =
                document.createElement(
                    'option'
                );


            option.value =
                item.id;


            option.textContent =
                item.name;


            if (
                Number(item.id)
                === Number(
                    plant.species_id
                )
            ) {

                option.selected =
                    true;
            }


            select.appendChild(
                option
            );
        }
    );


    const modal =
        bootstrap.Modal
            .getOrCreateInstance(
                $('editModal')
            );


    modal.show();
}


/* SAVE */

$('btnSave').addEventListener(
    'click',
    async () => {

        const button =
            $('btnSave');


        const errorBox =
            $('editError');


        errorBox
            .classList
            .add('d-none');


        button.disabled =
            true;


        button.innerHTML =
            '<span class="spinner-border spinner-border-sm"></span> Menyimpan...';


        try {

            const payload = {

                csrf:CSRF,

                _action:'update',

                id:Number(
                    $('editId').value
                ),

                name:
                    $('editName')
                        .value
                        .trim(),

                species_id:Number(
                    $('editSpecies').value
                ),

                planted_at:
                    $('editPlantedAt').value,

                notes:
                    $('editNotes')
                        .value
                        .trim(),

                active:
                    $('editActive').checked
                        ? 1
                        : 0
            };


            const response =
                await fetch(
                    'api/tanaman.php',
                    {
                        method:'POST',
                        credentials:'same-origin',

                        headers:{
                            'Content-Type':
                                'application/json'
                        },

                        body:
                            JSON.stringify(
                                payload
                            )
                    }
                );


            const data =
                await response.json();


            if (
                !response.ok
                || !data.ok
            ) {

                throw new Error(
                    data.error
                    || 'Gagal menyimpan'
                );
            }


            bootstrap.Modal
                .getInstance(
                    $('editModal')
                )
                .hide();


            await loadPlants();


        } catch (error) {

            console.error(
                error
            );


            errorBox.textContent =
                'Gagal menyimpan: '
                + error.message;


            errorBox
                .classList
                .remove('d-none');


        } finally {

            button.disabled =
                false;


            button.innerHTML =
                '<i class="bi bi-check-lg"></i> Simpan';
        }
    }
);
/* =========================================================
   TAMBAH TANAMAN - BUKA MODAL
========================================================= */

const btnAddPlant =
    $('btnAddPlant');

if (IS_SUPERADMIN && btnAddPlant) {

btnAddPlant.addEventListener('click', () => {

    if (plants.length >= 3) {
        alert(
            'Semua posisi T1 sampai T3 sudah terisi.'
        );
        return;
    }

    // Bersihkan pesan error
    $('addPlantError').classList.add('d-none');
    $('addPlantError').textContent = '';

    // Cari posisi T1 - T3 yang masih kosong
    const positionSelect = $('addPlantPosition');

    positionSelect.replaceChildren();

    const defaultPosition = document.createElement('option');
    defaultPosition.value = '';
    defaultPosition.textContent = 'Pilih posisi kosong';
    positionSelect.appendChild(defaultPosition);

    for (let position = 1; position <= 3; position++) {

    const plantTerisi = plants.find(plant => {

        const posisiTanaman = Number(
            plant.position_no ??
            plant.position ??
            plant.positionNo ??
            0
        );

        return posisiTanaman === position;
    });


    const option = document.createElement('option');

    option.value = position;


    // Jika posisi sudah mempunyai tanaman
    if (plantTerisi) {

        const namaTanaman =
            plantTerisi.plant_name ??
            plantTerisi.name ??
            'Tanaman';

        option.textContent =
            `T${position} - Posisi ${position} (Terisi: ${namaTanaman})`;

        option.disabled = true;

    } else {

        option.textContent =
            `T${position} - Posisi ${position} (Kosong)`;

    }


    positionSelect.appendChild(option);
}


    // Isi daftar jenis tanaman
    const speciesSelect = $('addPlantSpecies');

    speciesSelect.replaceChildren();

    const defaultSpecies = document.createElement('option');
    defaultSpecies.value = '';
    defaultSpecies.textContent = 'Pilih jenis tanaman';
    speciesSelect.appendChild(defaultSpecies);

    species.forEach(item => {

        const option = document.createElement('option');

        option.value = item.id;
        option.textContent = item.name;

        speciesSelect.appendChild(option);
    });


    // Kosongkan form
    $('addPlantName').value = '';
    $('addPlantPlantedAt').value = '';
    $('addPlantNotes').value = '';
    $('addPlantActive').checked = true;


    // Buka modal
    const modal = bootstrap.Modal.getOrCreateInstance(
        $('addPlantModal')
    );

    modal.show();

});

}

/* =========================================================
   OTOMATIS ISI FORM TAMBAH TANAMAN
========================================================= */

function updateAddPlantForm() {

    const position =
        Number($('addPlantPosition').value);

    const speciesId =
        Number($('addPlantSpecies').value);

    const selectedSpecies =
        species.find(
            item =>
                Number(item.id) === speciesId
        );


    /* Nama otomatis */

    if (
        position >= 1 &&
        position <= 3 &&
        selectedSpecies
    ) {

        $('addPlantName').value =
            selectedSpecies.name
            + ' - Pot '
            + position;

    } else {

        $('addPlantName').value = '';
    }


    /* Catatan otomatis */

    if (selectedSpecies) {

        $('addPlantNotes').value =
            selectedSpecies.description ?? '';

    } else {

        $('addPlantNotes').value = '';
    }
}


$('addPlantPosition').addEventListener(
    'change',
    updateAddPlantForm
);


$('addPlantSpecies').addEventListener(
    'change',
    updateAddPlantForm
);

/* =========================================================
   SIMPAN TANAMAN BARU
========================================================= */

$('btnSavePlant').addEventListener(
    'click',
    async () => {

        const button =
            $('btnSavePlant');

        const errorBox =
            $('addPlantError');

        errorBox.classList.add('d-none');
        errorBox.textContent = '';


        /* Ambil data form */

        const position =
            Number(
                $('addPlantPosition').value
            );

        const speciesId =
            Number(
                $('addPlantSpecies').value
            );

        const name =
            $('addPlantName')
                .value
                .trim();

        const plantedAt =
            $('addPlantPlantedAt').value;

        const notes =
            $('addPlantNotes')
                .value
                .trim();

        const active =
            $('addPlantActive').checked
                ? 1
                : 0;


        /* Validasi */

        if (
            position < 1 ||
            position > 3
        ) {

            errorBox.textContent =
                'Silakan pilih posisi tanaman yang kosong.';

            errorBox.classList.remove('d-none');

            return;
        }


        if (speciesId <= 0) {

            errorBox.textContent =
                'Silakan pilih jenis tanaman.';

            errorBox.classList.remove('d-none');

            return;
        }


        if (name === '') {

            errorBox.textContent =
                'Nama tanaman wajib diisi.';

            errorBox.classList.remove('d-none');

            return;
        }


        button.disabled = true;

        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-1"></span>'
            + 'Menyimpan...';


        try {

            const response =
                await fetch(
                    'api/tanaman.php',
                    {
                        method:'POST',
                        credentials:'same-origin',

                        headers:{
                            'Content-Type':
                                'application/json'
                        },

                        body:JSON.stringify({

                            csrf:CSRF,

                            _action:'add_plant',

                            position:position,

                            species_id:speciesId,

                            name:name,

                            planted_at:plantedAt,

                            notes:notes,

                            active:active
                        })
                    }
                );


            const data =
                await response.json();


            if (
                !response.ok ||
                !data.ok
            ) {

                if (
                    data.error ===
                    'posisi_sudah_terisi'
                ) {

                    throw new Error(
                        'Posisi tersebut sudah memiliki tanaman.'
                    );
                }


                if (
                    data.error ===
                    'kode_tanaman_sudah_digunakan'
                ) {

                    throw new Error(
                        'Kode tanaman untuk posisi tersebut sudah digunakan.'
                    );
                }


                if (
                    data.error ===
                    'jenis_tanaman_tidak_valid'
                ) {

                    throw new Error(
                        'Jenis tanaman tidak valid.'
                    );
                }


                throw new Error(
                    data.error ||
                    'Gagal menambahkan tanaman.'
                );
            }


            /* Tutup modal */

            bootstrap.Modal
                .getInstance(
                    $('addPlantModal')
                )
                .hide();


            /* Refresh data */

            await loadPlants();


        } catch (error) {

            console.error(
                'Tambah tanaman:',
                error
            );


            errorBox.textContent =
                error.message;


            errorBox.classList.remove(
                'd-none'
            );


        } finally {

            button.disabled = false;

            button.innerHTML =
                '<i class="bi bi-check-lg"></i> '
                + 'Simpan Tanaman';
        }
    }
);

/* KATALOG TANAMAN POLYBAG - rentang awal (perlu kalibrasi) */
const sgCatalogPolybag = [
  {
    "name": "Kangkung",
    "min": 50,
    "max": 75,
    "note": "Cukup lembap"
  },
  {
    "name": "Bayam",
    "min": 50,
    "max": 70,
    "note": "Lembap merata"
  },
  {
    "name": "Pakcoy",
    "min": 55,
    "max": 75,
    "note": "Lembap merata"
  },
  {
    "name": "Sawi hijau",
    "min": 50,
    "max": 75,
    "note": "Cukup lembap"
  },
  {
    "name": "Selada",
    "min": 55,
    "max": 75,
    "note": "Lembap merata"
  },
  {
    "name": "Cabai",
    "min": 40,
    "max": 65,
    "note": "Lembap, tidak becek"
  },
  {
    "name": "Tomat",
    "min": 45,
    "max": 70,
    "note": "Lembap stabil"
  },
  {
    "name": "Terong",
    "min": 45,
    "max": 70,
    "note": "Cukup lembap"
  },
  {
    "name": "Seledri",
    "min": 55,
    "max": 75,
    "note": "Lembap merata"
  },
  {
    "name": "Daun bawang",
    "min": 45,
    "max": 70,
    "note": "Cukup lembap"
  },
  {
    "name": "Mentimun",
    "min": 50,
    "max": 75,
    "note": "Lembap stabil"
  },
  {
    "name": "Kacang panjang",
    "min": 40,
    "max": 65,
    "note": "Lembap, drainase baik"
  },
  {
    "name": "Kemangi",
    "min": 40,
    "max": 65,
    "note": "Lembap ringan"
  },
  {
    "name": "Lobak",
    "min": 45,
    "max": 70,
    "note": "Cukup lembap"
  },
  {
    "name": "Wortel",
    "min": 45,
    "max": 70,
    "note": "Lembap stabil"
  }
];

const sgCatalogSelect = $('smartgrowCatalogChoice');
sgCatalogPolybag.forEach((item, index) => {
    const option = document.createElement('option');
    option.value = String(index);
    option.textContent = `${item.name} (${item.min}–${item.max}%)`;
    sgCatalogSelect.appendChild(option);
});

sgCatalogSelect.addEventListener('change', () => {
    const idx = sgCatalogSelect.value;
    const item = idx === '' ? null : sgCatalogPolybag[Number(idx)];
    $('addSpeciesName').value = item ? item.name : '';
    $('addMoistureMin').value = item ? item.min : '';
    $('addMoistureMax').value = item ? item.max : '';
    $('addSpeciesDescription').value = item
        ? `Media polybag: ${item.note}. Rentang kelembapan merupakan konfigurasi awal SmartGrow; perlu uji dan kalibrasi sensor.`
        : '';
});

/* TAMBAH JENIS TANAMAN - BUKA MODAL */

$('btnAddSpecies').addEventListener(
    'click',
    () => {

        // Tutup modal Edit Tanaman
        const editModal =
            bootstrap.Modal.getInstance(
                $('editModal')
            );

        if (editModal) {
            editModal.hide();
        }

        // Bersihkan pesan error
        $('addSpeciesError')
            .classList
            .add('d-none');

        // Bersihkan pilihan dan isi form dari katalog.
        $('smartgrowCatalogChoice').value = '';
        $('addSpeciesName').value = '';
        $('addSpeciesDescription').value = '';

        // Nilai awal
        $('addMoistureMin').value = 40;
        $('addMoistureMax').value = 70;
        $('addPhMin').value = 5.5;
        $('addPhMax').value = 7.0;

        // Tunggu modal Edit selesai ditutup
        setTimeout(
            () => {

                const addModal =
                    bootstrap.Modal
                        .getOrCreateInstance(
                            $('addSpeciesModal')
                        );

                addModal.show();

                setTimeout(
                    () => {
                        $('smartgrowCatalogChoice').focus();
                    },
                    200
                );

            },
            250
        );
    }
);

/* SIMPAN JENIS TANAMAN */

$('btnSaveSpecies').addEventListener(
    'click',
    async () => {

        const button = $('btnSaveSpecies');
        const errorBox = $('addSpeciesError');

        errorBox.classList.add('d-none');
        errorBox.textContent = '';

        const chosenIdx = $('smartgrowCatalogChoice').value;
        if (chosenIdx === '') {
            errorBox.textContent = 'Silakan pilih tanaman dari katalog terlebih dahulu.';
            errorBox.classList.remove('d-none');
            $('smartgrowCatalogChoice').focus();
            return;
        }
        const chosenCatalog = sgCatalogPolybag[Number(chosenIdx)];
        const speciesName = chosenCatalog.name;

        const moistureMin = chosenCatalog.min;

        const moistureMax = chosenCatalog.max;

        const phMin =
            Number($('addPhMin').value);

        const phMax =
            Number($('addPhMax').value);

        const description =
            $('addSpeciesDescription').value.trim();


        /* Validasi form */

        if (speciesName === '') {

            errorBox.textContent =
                'Nama jenis tanaman wajib diisi.';

            errorBox.classList.remove('d-none');

            $('addSpeciesName').focus();

            return;
        }


        if (
            moistureMin < 0 ||
            moistureMax > 100 ||
            moistureMin >= moistureMax
        ) {

            errorBox.textContent =
                'Rentang kelembapan tidak valid.';

            errorBox.classList.remove('d-none');

            return;
        }


        if (
            phMin < 0 ||
            phMax > 14 ||
            phMin >= phMax
        ) {

            errorBox.textContent =
                'Rentang pH air tidak valid.';

            errorBox.classList.remove('d-none');

            return;
        }


        button.disabled = true;

        button.innerHTML =
            '<span class="spinner-border spinner-border-sm me-1"></span>'
            + 'Menyimpan...';


        try {

            const response =
                await fetch(
                    'api/tanaman.php',
                    {
                        method:'POST',
                        credentials:'same-origin',

                        headers:{
                            'Content-Type':'application/json'
                        },

                        body:JSON.stringify({

                            csrf:CSRF,

                            _action:'add_species',

                            species_name:speciesName,

                            moisture_min:moistureMin,

                            moisture_max:moistureMax,

                            ph_min:phMin,

                            ph_max:phMax,

                            description:description
                        })
                    }
                );


            const data =
                await response.json();


            if (
                !response.ok ||
                !data.ok
            ) {

                if (
                    data.error ===
                    'jenis_tanaman_sudah_ada'
                ) {

                    throw new Error(
                        'Jenis tanaman tersebut sudah terdaftar.'
                    );
                }


                throw new Error(
                    data.error ||
                    'Gagal menambahkan jenis tanaman.'
                );
            }


            /* Tutup modal tambah species */

            bootstrap.Modal
                .getInstance(
                    $('addSpeciesModal')
                )
                .hide();


            /* Ambil ulang data dari database */

            await loadPlants();


        } catch (error) {

            console.error(
                'Tambah species:',
                error
            );


            errorBox.textContent =
                error.message;


            errorBox
                .classList
                .remove('d-none');


        } finally {

            button.disabled = false;

            button.innerHTML =
                '<i class="bi bi-check-lg"></i> '
                + 'Simpan Jenis Tanaman';
        }
    }
);

/* START */

loadPlants();

/* =========================================================
   OTOMATIS UBAH NAMA TANAMAN SAAT JENIS DIGANTI
========================================================= */

$('editSpecies').addEventListener('change', function () {

    const selectedOption =
        this.options[this.selectedIndex];

    if (!selectedOption) return;

    const speciesId =
        Number(this.value);

    const speciesName =
        selectedOption.textContent.trim();

    const plantId =
        Number($('editId').value);

    const plant =
        plants.find(
            item => Number(item.id) === plantId
        );

    if (!plant) return;

    const positionNo =
        plant.position_no ??
        plant.position ??
        plant.positionNo ??
        '';

    // Nama tanaman otomatis
    $('editName').value =
        speciesName + ' - Pot ' + positionNo;

    // Cari data jenis tanaman yang dipilih
    const selectedSpecies =
        species.find(
            item => Number(item.id) === speciesId
        );

    // Catatan otomatis mengikuti deskripsi jenis
    if (selectedSpecies) {
        $('editNotes').value =
            selectedSpecies.description ?? '';
    }
});

</script>

</body>
</html>