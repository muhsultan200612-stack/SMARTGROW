<?php
/**
 * SmartGrow - Smart Garden Berbasis IoT
 * File: index.php
 * Landing Page Publik
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/status.php';

/*
|--------------------------------------------------------------------------
| Nama Sistem / Brand Dinamis
|--------------------------------------------------------------------------
| Mengikuti devices.device_name untuk SG-001.
| Jika kosong / query gagal, fallback ke "SmartGrow".
*/
$systemName = 'SmartGrow';

try {
    $systemNameStmt = db()->prepare("
        SELECT device_name
        FROM devices
        WHERE device_code = ?
        LIMIT 1
    ");

    $systemNameStmt->execute(['SG-001']);

    $systemNameValue = trim(
        (string)($systemNameStmt->fetchColumn() ?: '')
    );

    if ($systemNameValue !== '') {
        $systemName = $systemNameValue;
    }
} catch (Throwable $e) {
    // Biarkan fallback "SmartGrow".
}


$user = current_user();
$st = null;

try {
    $st = sg_status();
} catch (Throwable $ex) {
    error_log('index status: ' . $ex->getMessage());
}

$rd         = $st['reading'] ?? [];
$weather    = $st['weather'] ?? [];
$prediction = $st['prediction'] ?? [];
$pump       = $st['pump'] ?? [];
$plants     = $st['plants'] ?? [];
$online     = $st['online'] ?? false;
$mode       = $st['mode'] ?? 'AUTO';

function sgVal($value, string $suffix = '', string $fallback = '–'): string
{
    if ($value === null || $value === '') {
        return $fallback;
    }

    return e((string)$value) . $suffix;
}

function sgPlantIcon(string $species): string
{
    return match (strtolower($species)) {
        'kangkung' => 'fa-leaf',
        'pakcoy'   => 'fa-seedling',
        'selada'   => 'fa-spa',
        'bayam'    => 'fa-leaf',
        default    => 'fa-seedling'
    };
}

function sgQualityClass(?string $quality): string
{
    return match ($quality) {
        'COCOK'       => 'ok',
        'TIDAK_COCOK' => 'bad',
        default       => 'na'
    };
}

function sgQualityText(?string $quality): string
{
    return match ($quality) {
        'COCOK'       => 'Air Cocok',
        'TIDAK_COCOK' => 'Air Tidak Cocok',
        default       => 'Menunggu Data'
    };
}

function sgPredictionClass(?string $status): string
{
    return match ($status) {
        'SIRAM_SEKARANG'   => 'ok',
        'BELUM_PERLU'      => 'info',
        'DITUNDA_HUJAN'    => 'warn',
        'AIR_TIDAK_COCOK'  => 'bad',
        default            => 'na'
    };
}

function sgPredictionText(?string $status): string
{
    return match ($status) {
        'SIRAM_SEKARANG'  => 'Siram Sekarang',
        'BELUM_PERLU'     => 'Belum Perlu Disiram',
        'DITUNDA_HUJAN'   => 'Ditunda Karena Hujan',
        'AIR_TIDAK_COCOK' => 'Air Tidak Cocok',
        default           => 'Menunggu Prediksi'
    };
}

$isRaining = !empty($weather['is_raining']);

$weatherText = $weather['condition']
    ?? ($isRaining ? 'Hujan' : 'Menunggu Data');

$predictionStatus = $prediction['prediction_status']
    ?? $prediction['status']
    ?? null;

$pumpState = $pump['state'] ?? 'OFF';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($systemName) ?> | Smart Garden Berbasis IoT</title>

    <meta name="description"
          content="<?= e($systemName) ?> adalah sistem Smart Garden berbasis IoT untuk monitoring kelembapan tanah, kondisi air, cuaca, prediksi penyiraman, dan kontrol pompa.">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css"
          rel="stylesheet">

    <style>
        :root {
            --green-dark: #14532d;
            --green: #15803d;
            --green-mid: #22c55e;
            --green-light: #86efac;

            --soft: #f0fdf4;
            --soft-2: #dcfce7;

            --ink: #14261b;
            --muted: #64748b;

            --danger: #dc2626;
            --warning: #d97706;
            --blue: #2563eb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
    scroll-behavior: smooth;
    scroll-padding-top: 120px;
}

#monitoring {
    scroll-margin-top: 120px;
}

        body {
            font-family: 'Inter', sans-serif;
            background: #fbfefb;
            color: var(--ink);
            overflow-x: hidden;
        }

        /* =========================
           NAVBAR
        ========================== */

        .navbar {
            background: rgba(255, 255, 255, .95);
            backdrop-filter: blur(14px);
            box-shadow: 0 8px 30px rgba(0, 0, 0, .05);
            padding: .8rem 0;
            transition: .3s ease;
        }

        .navbar-brand {
            font-size: 1.7rem;
            font-weight: 800;
            color: var(--green-dark) !important;
            letter-spacing: -.5px;
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            color: white;
            background: linear-gradient(135deg, var(--green-mid), var(--green-dark));
            margin-right: 8px;
            box-shadow: 0 8px 18px rgba(21, 128, 61, .25);
        }

        .nav-link {
            font-weight: 600;
            color: #334155 !important;
            margin: 0 .2rem;
            transition: .2s;
            font-size: .94rem;
        }

        .nav-link:hover {
            color: var(--green) !important;
            transform: translateY(-2px);
        }

        .btn-sg {
            border: none;
            border-radius: 40px;
            padding: 10px 25px;
            color: white;
            font-weight: 700;
            background: linear-gradient(95deg, var(--green-mid), var(--green-dark));
            box-shadow: 0 8px 20px rgba(21, 128, 61, .24);
            transition: .3s;
        }

        .btn-sg:hover {
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 12px 25px rgba(21, 128, 61, .3);
        }

        .btn-outline-sg {
            border: 2px solid var(--green);
            border-radius: 40px;
            padding: 8px 22px;
            color: var(--green);
            font-weight: 700;
            background: transparent;
            transition: .25s;
        }

        .btn-outline-sg:hover {
            background: var(--green);
            color: white;
            transform: translateY(-2px);
        }

        /* =========================
           HERO
        ========================== */

        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding-top: 95px;
            position: relative;
            overflow: hidden;

            background:
                radial-gradient(circle at 85% 20%, rgba(134,239,172,.38), transparent 30%),
                linear-gradient(120deg, #f7fff8 0%, #ecfdf3 50%, #dcfce7 100%);
        }

        .hero::before {
            content: "";
            position: absolute;
            width: 480px;
            height: 480px;
            border-radius: 50%;
            background: rgba(34,197,94,.08);
            left: -220px;
            bottom: -230px;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(21,128,61,.10);
            color: var(--green-dark);
            padding: 8px 18px;
            border-radius: 50px;
            font-size: .83rem;
            font-weight: 700;
            margin-bottom: 1.4rem;
        }

        .hero-title {
            font-size: clamp(2.8rem, 6vw, 4.5rem);
            line-height: 1.08;
            font-weight: 800;
            letter-spacing: -2px;
            margin-bottom: 1.4rem;

            background: linear-gradient(
                120deg,
                var(--green-dark),
                var(--green),
                var(--green-mid)
            );

            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero-description {
            max-width: 690px;
            font-size: 1.1rem;
            color: #64748b;
            line-height: 1.8;
        }

        .hero-feature {
            display: flex;
            flex-wrap: wrap;
            gap: 22px;
            margin-top: 2rem;
        }

        .hero-feature span {
            font-weight: 600;
            color: #334155;
            font-size: .92rem;
        }

        .hero-feature i {
            color: var(--green);
            margin-right: 5px;
        }

        /* HERO STATUS */

        .status-card {
            background: rgba(255,255,255,.93);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255,255,255,.8);
            border-radius: 34px;
            padding: 1.6rem;
            position: relative;
            z-index: 2;

            box-shadow:
                0 30px 70px -25px rgba(20,83,45,.35);
        }

        .status-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .status-title {
            font-weight: 800;
            font-size: 1.05rem;
        }

        .status-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .status-mini {
            background: linear-gradient(145deg, #f8fff9, #effcf2);
            border: 1px solid #dcfce7;
            border-radius: 20px;
            padding: 1rem;
        }

        .status-mini .label {
            color: #64748b;
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .7px;
        }

        .status-mini .value {
            margin-top: 5px;
            color: var(--green-dark);
            font-size: 1.3rem;
            font-weight: 800;
        }

        /* =========================
   HERO SMART GARDEN VISUAL
========================== */

.hero-visual {
    position: relative;
    width: 100%;
    min-height: 600px;

    display: flex;
    align-items: center;
    justify-content: center;

    margin-left: 15px;
    z-index: 1;
}

.hero-garden-image {
    width: 115%;
    height: 600px;

    object-fit: cover;
    object-position: center;

    border-radius: 110px 30px 110px 30px;

    border: 5px solid rgba(255, 255, 255, 0.75);

    box-shadow:
        0 25px 60px rgba(16, 100, 55, 0.18);

    display: block;
}

.hero-visual::after {
    content: "";
    position: absolute;

    width: 108%;
    height: 94%;

    right: -35px;
    top: 3%;

    background: linear-gradient(
        135deg,
        rgba(187, 247, 208, 0.65),
        rgba(134, 239, 172, 0.28)
    );

    border-radius:
        42% 58% 35% 65%
        / 38% 35% 65% 62%;

    z-index: -1;

    transform: rotate(2deg);
}

/* KARTU DATA */

.hero-data-card {
    position: absolute;
    z-index: 5;

    min-width: 190px;

    display: flex;
    align-items: center;
    gap: 13px;

    padding: 15px 18px;

    background: rgba(255,255,255,.95);
    backdrop-filter: blur(12px);

    border: 1px solid rgba(255,255,255,.9);
    border-radius: 20px;

    box-shadow:
        0 15px 35px rgba(15,42,26,.16);
}


.hero-data-icon {
    width: 42px;
    height: 42px;

    flex: 0 0 42px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 13px;

    font-size: 1.35rem;
}


.hero-data-icon.water {
    color: #0ea5e9;
    background: #e0f2fe;
}

.hero-data-icon.sun {
    color: #f59e0b;
    background: #fef3c7;
}

.hero-data-icon.pump {
    color: #64748b;
    background: #f1f5f9;
}


.hero-data-label {
    color: #64748b;
    font-size: .78rem;
    font-weight: 600;
    white-space: nowrap;
}


.hero-data-value {
    color: #087438;

    font-size: 1.45rem;
    line-height: 1.2;

    font-weight: 800;
}


.hero-weather-value {
    font-size: 1.2rem;
}


.hero-data-extra {
    margin-top: 2px;

    color: #15803d;
    font-size: .76rem;
    font-weight: 700;
}


.hero-trend {
    color: #22c55e;
    margin-left: auto;
    font-size: 1.15rem;
}


.hero-pump-dot {
    width: 9px;
    height: 9px;

    margin-left: auto;

    border-radius: 50%;

    background: #86efac;
}


/* POSISI KARTU */

.hero-card-moisture {
    top: 65px;
    left: -35px;
}

.hero-card-ph {
    top: 165px;
    left: -35px;
}

.hero-card-weather {
    top: 65px;
    right: -35px;
}

.hero-card-pump {
    top: 175px;
    right: -35px;
}


/* LABEL HIJAU BAWAH */

.hero-green-label {
    position: absolute;

    right: 25px;
    bottom: 25px;

    z-index: 5;

    display: flex;
    align-items: center;
    gap: 14px;

    padding: 15px 25px;

    color: white;

    background:
        linear-gradient(
            120deg,
            rgba(22,163,74,.95),
            rgba(6,95,70,.96)
        );

    border: 1px solid rgba(255,255,255,.35);

    border-radius: 50px;

    box-shadow:
        0 15px 30px rgba(6,95,70,.3);
}


.hero-green-label i {
    font-size: 1.8rem;
}


.hero-green-label strong,
.hero-green-label span {
    display: block;
}


.hero-green-label strong {
    font-size: 1rem;
}


.hero-green-label span {
    font-size: .9rem;
    opacity: .9;
}


/* DEKORASI CAHAYA */

.hero-visual::before {
    content: "";

    position: absolute;

    width: 115%;
    height: 110%;

    z-index: -1;

    border-radius: 50%;

    background:
        radial-gradient(
            circle,
            rgba(134,239,172,.42),
            transparent 68%
        );
}


/* RESPONSIVE */

@media (max-width: 1199px) {

    .hero-card-moisture,
    .hero-card-ph {
        left: 10px;
    }

    .hero-card-weather,
    .hero-card-pump {
        right: 10px;
    }

}


@media (max-width: 991px) {

    .hero-visual {
        min-height: 500px;
        margin-top: 35px;
        margin-left: 0;
    }

    .hero-garden-image {
        width: 100%;
        height: 500px;
        border-radius: 60px 25px 60px 25px;
    }

}


@media (max-width: 576px) {

    .hero-visual {
        min-height: 460px;
    }

    .hero-garden-image {
        height: 460px;

        border-radius:
            45px 20px 45px 20px;
    }

    .hero-data-card {
        min-width: 145px;
        padding: 10px 12px;
    }

    .hero-data-icon {
        width: 34px;
        height: 34px;

        flex-basis: 34px;

        font-size: 1rem;
    }

    .hero-data-label {
        font-size: .65rem;
    }

    .hero-data-value {
        font-size: 1.05rem;
    }

    .hero-card-moisture {
        top: 25px;
        left: 8px;
    }

    .hero-card-ph {
        top: 105px;
        left: 8px;
    }

    .hero-card-weather {
        top: 185px;
        right: 8px;
    }

    .hero-card-pump {
        top: 265px;
        right: 8px;
    }

    .hero-green-label {
        right: 12px;
        bottom: 15px;

        padding: 11px 16px;
    }

    .hero-green-label i {
        font-size: 1.3rem;
    }

    .hero-green-label strong {
        font-size: .82rem;
    }

    .hero-green-label span {
        font-size: .72rem;
    }
}
        /* =========================
           STATUS PILLS
        ========================== */

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 13px;
            border-radius: 30px;
            font-size: .74rem;
            font-weight: 800;
        }

        .pill.ok {
            background: #dcfce7;
            color: #166534;
        }

        .pill.warn {
            background: #fef3c7;
            color: #92400e;
        }

        .pill.bad {
            background: #fee2e2;
            color: #991b1b;
        }

        .pill.info {
            background: #dbeafe;
            color: #1e40af;
        }

        .pill.na {
            background: #f1f5f9;
            color: #64748b;
        }

        .dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
        }

        /* =========================
           GENERAL SECTION
        ========================== */

        section {
            position: relative;
        }

        .section-label {
            color: var(--green);
            font-weight: 800;
            letter-spacing: 2px;
            text-transform: uppercase;
            font-size: .8rem;
        }

        .section-title {
            font-size: clamp(2rem, 4vw, 3rem);
            font-weight: 800;
            letter-spacing: -1px;
        }

        .section-desc {
            max-width: 760px;
            margin-left: auto;
            margin-right: auto;
            color: var(--muted);
            line-height: 1.7;
        }

        /* =========================
           ABOUT STATS
        ========================== */

        .stats-box {
            background: linear-gradient(135deg, #0f2a1a, #14532d);
            color: white;
            border-radius: 38px;
            padding: 2rem;
            box-shadow: 0 25px 55px -25px rgba(20,83,45,.6);
        }

        .stat-number {
            color: #86efac;
            font-size: 2.3rem;
            font-weight: 800;
        }

        .stat-label {
            color: rgba(255,255,255,.68);
            font-size: .9rem;
        }

        /* =========================
           MONITORING
        ========================== */

        .monitor-card {
            background: white;
            border: 1px solid #e8f5eb;
            border-radius: 26px;
            padding: 1.4rem;
            height: 100%;
            box-shadow: 0 14px 32px -20px rgba(15,42,26,.2);
            transition: .3s;
        }

        .monitor-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 22px 40px -22px rgba(21,128,61,.3);
        }

        .monitor-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: var(--soft);
            color: var(--green);
            font-size: 1.2rem;
            margin-bottom: 1rem;
        }

        .monitor-label {
            color: #64748b;
            font-size: .8rem;
            font-weight: 700;
        }

        .monitor-value {
            color: var(--green-dark);
            font-size: 1.8rem;
            font-weight: 800;
            margin-top: 4px;
        }

        /* =========================
           PLANTS
        ========================== */

        .plant-card {
            --sensor:#2e7d32;
            --sensor-soft:#e8f5ec;

            position: relative;
            overflow: hidden;

            background:
                linear-gradient(
                    180deg,
                    #ffffff 0%,
                    #fbfefc 100%
                );

            border: 1px solid #e0ebe3;
            border-radius: 18px;

            padding: 1rem;
            height: 100%;

            transition:
                transform .3s,
                box-shadow .3s,
                border-color .3s;

            box-shadow:
                0 12px 28px -20px
                rgba(0,0,0,.22);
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
            --sensor-soft:#fff1e3;
        }

        .plant-card::before {
            content: "";
            position: absolute;
            left: 0;
            top: 18px;
            bottom: 18px;
            width: 4px;
            border-radius: 999px;
            background: var(--sensor);
        }

        .plant-card::after {
            content: "";
            position: absolute;
            top: -30px;
            right: -30px;
            width: 105px;
            height: 105px;
            border-radius: 50%;
            background: color-mix(
                in srgb,
                var(--sensor) 7%,
                transparent
            );
            pointer-events: none;
        }

        .plant-card:hover {
            transform: translateY(-6px);
            border-color: #cfe1d4;
            box-shadow:
                0 22px 38px -24px
                rgba(17,83,43,.26);
        }

        .plant-top,
        .plant-moisture-block,
        .plant-info-grid,
        .plant-note {
            position: relative;
            z-index: 1;
        }

        .plant-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: .8rem;
        }

        .plant-main {
            min-width: 0;
            display: flex;
            align-items: flex-start;
            gap: .7rem;
        }

        .plant-icon {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: var(--sensor-soft);
            color: var(--sensor);

            border-radius: 11px;
            font-size: 1.05rem;
        }

        .plant-position {
            color: #74847b;
            font-size: .69rem;
            font-weight: 700;
        }

        .plant-name {
            margin-top: .05rem;
            color: #173326;
            font-size: .98rem;
            font-weight: 800;
            line-height: 1.25;
        }

        .plant-species {
            margin-top: .18rem;
            color: #7a8980;
            font-size: .7rem;
        }

        .plant-badges {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: .35rem;
        }

        .plant-code-badge,
        .plant-active-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            font-weight: 800;
            white-space: nowrap;
        }

        .plant-code-badge {
            min-width: 38px;
            height: 30px;
            padding: 0 .55rem;
            background: var(--sensor-soft);
            color: var(--sensor);
            font-size: .65rem;
        }

        .plant-active-badge {
            padding: .32rem .62rem;
            background: #dff4e5;
            color: #228247;
            font-size: .62rem;
        }

        .plant-moisture-block {
            margin-top: .8rem;
        }

        .plant-moisture-head {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: .7rem;
            margin-bottom: .55rem;
        }

        .plant-moisture-value {
            color: #173326;
            font-size: 1.85rem;
            line-height: 1;
            font-weight: 800;
            letter-spacing: -.04em;
        }

        .plant-moisture-label {
            margin-top: .22rem;
            color: #7a8980;
            font-size: .68rem;
        }

        .plant-status {
            padding: .38rem .7rem;
            border-radius: 999px;
            font-size: .65rem;
            font-weight: 800;
            white-space: nowrap;
        }

        .plant-status.ideal {
            background: #dff4e5;
            color: #228247;
        }

        .plant-status.dry {
            background: #fde9e7;
            color: #c54d45;
        }

        .plant-status.wet {
            background: #fff0d9;
            color: #b87813;
        }

        .plant-status.na {
            background: #eef2ef;
            color: #728078;
        }

        .plant-progress {
            width: 100%;
            height: 8px;
            overflow: hidden;
            border-radius: 999px;
            background: #edf2ee;
        }

        .plant-progress-fill {
            height: 100%;
            border-radius: inherit;
            background: var(--sensor);
        }

        .plant-info-grid {
            display: grid;
            grid-template-columns: repeat(2,minmax(0,1fr));
            gap: .55rem;
            margin-top: .75rem;
        }

        .plant-info-box {
            min-height: 57px;
            padding: .62rem .68rem;

            border-radius: 11px;
            border: 1px solid #e5ece7;
            background: #f8faf8;
        }

        .plant-info-box span {
            display: block;
            color: #7d8a83;
            font-size: .62rem;
            margin-bottom: .22rem;
        }

        .plant-info-box strong {
            display: block;
            color: #1e392a;
            font-size: .76rem;
            font-weight: 800;
            line-height: 1.3;
        }

        .plant-note {
            margin-top: .75rem;
            padding-top: .65rem;
            border-top: 1px dashed #e2eae4;

            color: #77867d;
            font-size: .65rem;
            line-height: 1.45;
        }

        @media(max-width:767px) {
            .plant-card {
                padding: .9rem;
            }

            .plant-info-grid {
                grid-template-columns: 1fr 1fr;
            }

            .plant-moisture-value {
                font-size: 1.6rem;
            }
        }

        /* =========================
           FEATURES
        ========================== */

        .feature-card {
            height: 100%;
            padding: 2rem 1.7rem;
            border-radius: 30px;
            background: white;
            border: 1px solid #edf5ef;
            box-shadow: 0 18px 40px -24px rgba(0,0,0,.18);
            transition: .35s;
        }

        .feature-card:hover {
            transform: translateY(-9px);
            box-shadow: 0 30px 50px -28px rgba(21,128,61,.35);
        }

        .feature-icon {
            width: 68px;
            height: 68px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 23px;
            margin-bottom: 1.4rem;
            font-size: 1.7rem;
            color: var(--green);
            background: linear-gradient(145deg, #f0fdf4, #dcfce7);
        }

        /* =========================
           STEPS
        ========================== */

        .step-card {
            text-align: center;
            padding: 1rem;
        }

        .step-number {
            width: 58px;
            height: 58px;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            color: white;
            font-size: 1.25rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--green-mid), var(--green-dark));
            box-shadow: 0 10px 22px rgba(21,128,61,.28);
        }

        /* =========================
           EDUCATION
        ========================== */

        .education-card {
            border: none;
            overflow: hidden;
            height: 100%;
            border-radius: 28px;
            background: white;
            box-shadow: 0 18px 40px -25px rgba(0,0,0,.2);
        }

        .education-top {
            height: 160px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: var(--green);
            background: linear-gradient(135deg, #ecfdf3, #dcfce7);
        }

        /* =========================
           CONTACT
        ========================== */

        .contact-box {
            background: white;
            border: 1px solid #e6f5e9;
            border-radius: 30px;
            padding: 2rem;
            box-shadow: 0 25px 50px -28px rgba(15,42,26,.28);
        }

        .contact-item {
            display: flex;
            gap: 14px;
            align-items: center;
            margin-bottom: 1.2rem;
        }

        .contact-item i {
            width: 46px;
            height: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            background: var(--soft);
            color: var(--green);
        }

        /* =========================
           FOOTER
        ========================== */

        .footer {
            background: #0b1a11;
            border-radius: 42px 42px 0 0;
            margin-top: 3rem;
        }

        /* =========================
           RESPONSIVE
        ========================== */

        @media (max-width: 991px) {
            .hero {
                padding-top: 120px;
                padding-bottom: 60px;
            }

            .navbar-nav {
                padding-top: 1rem;
            }

            .status-card {
                margin-top: 1rem;
            }
        }

        @media (max-width: 576px) {
            .hero-title {
                letter-spacing: -1px;
            }

            .status-grid {
                grid-template-columns: 1fr 1fr;
            }

            .stats-box {
                border-radius: 28px;
            }
        }

        /* ========================================
   ABOUT / TENTANG SMARTGROW
======================================== */

#tentang {
    background:
        radial-gradient(
            circle at 10% 50%,
            rgba(187, 247, 208, .22),
            transparent 30%
        ),
        #ffffff;
}


/* VISUAL SISTEM */

.about-visual {
    position: relative;
    min-height: 430px;

    border-radius: 35px;

    background:
        linear-gradient(
            145deg,
            #f0fdf4,
            #dcfce7
        );

    border: 1px solid #d1fae5;

    overflow: hidden;

    box-shadow:
        0 20px 50px rgba(22, 101, 52, .10);
}


/* lingkaran dekorasi */

.about-visual::before {
    content: "";

    position: absolute;
    width: 280px;
    height: 280px;

    left: 50%;
    top: 50%;

    transform: translate(-50%, -50%);

    border-radius: 50%;

    border: 1px dashed rgba(22, 163, 74, .25);
}

.about-visual::after {
    content: "";

    position: absolute;
    width: 190px;
    height: 190px;

    left: 50%;
    top: 50%;

    transform: translate(-50%, -50%);

    border-radius: 50%;

    background: rgba(134, 239, 172, .15);
}


/* ESP32 TENGAH */

.about-center-device {
    position: absolute;

    left: 50%;
    top: 50%;

    transform: translate(-50%, -50%);

    z-index: 3;

    width: 150px;
    height: 150px;

    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;

    text-align: center;

    background:
        linear-gradient(
            145deg,
            #15803d,
            #065f46
        );

    color: #fff;

    border-radius: 35px;

    box-shadow:
        0 20px 35px rgba(6, 95, 70, .28);
}

.about-device-icon {
    width: 55px;
    height: 55px;

    display: flex;
    align-items: center;
    justify-content: center;

    margin-bottom: 8px;

    background: rgba(255,255,255,.14);

    border-radius: 17px;

    font-size: 1.7rem;
}

.about-center-device strong {
    font-size: 1.05rem;
}

.about-center-device span {
    margin-top: 3px;

    font-size: .7rem;

    opacity: .8;
}


/* SENSOR / NODE */

.about-node {
    position: absolute;
    z-index: 4;

    width: 205px;

    display: flex;
    align-items: center;
    gap: 11px;

    padding: 13px;

    background: rgba(255,255,255,.94);

    border: 1px solid rgba(22,163,74,.12);

    border-radius: 18px;

    box-shadow:
        0 12px 25px rgba(15, 80, 45, .10);
}

.about-node-icon {
    width: 42px;
    height: 42px;

    flex: 0 0 42px;

    display: flex;
    align-items: center;
    justify-content: center;

    color: #16a34a;

    background: #dcfce7;

    border-radius: 13px;

    font-size: 1.1rem;
}

.about-node strong,
.about-node span {
    display: block;
}

.about-node strong {
    color: #14532d;

    font-size: .78rem;
    line-height: 1.25;
}

.about-node span {
    margin-top: 3px;

    color: #64748b;

    font-size: .63rem;
    line-height: 1.3;
}


/* POSISI NODE */

.node-soil {
    left: 25px;
    top: 35px;
}

.node-water {
    right: 25px;
    top: 35px;
}

.node-weather {
    left: 25px;
    bottom: 35px;
}

.node-pump {
    right: 25px;
    bottom: 35px;
}


/* TEKS SEBELAH KANAN */

.about-content {
    padding: 15px 10px;
}

.about-small-title {
    display: inline-block;

    margin-bottom: 12px;

    color: #16a34a;

    font-size: .75rem;
    font-weight: 800;

    letter-spacing: 1.6px;
}

.about-content h3 {
    max-width: 520px;

    margin-bottom: 20px;

    color: #0f3d24;

    font-size: clamp(2rem, 3vw, 2.8rem);
    font-weight: 800;

    line-height: 1.12;
}

.about-content p {
    max-width: 560px;

    color: #64748b;

    font-size: .96rem;
    line-height: 1.8;
}


/* CHECKLIST */

.about-features {
    display: grid;
    grid-template-columns: 1fr 1fr;

    gap: 12px 18px;

    margin-top: 25px;
}

.about-features > div {
    display: flex;
    align-items: center;
    gap: 9px;

    color: #334155;

    font-size: .87rem;
    font-weight: 600;
}

.about-features i {
    color: #16a34a;

    font-size: 1rem;
}


/* RESPONSIVE */

@media (max-width: 991px) {

    .about-visual {
        min-height: 450px;
    }

    .about-content {
        padding-top: 10px;
    }

}


@media (max-width: 576px) {

    .about-visual {
        min-height: 540px;
    }

    .about-center-device {
        width: 125px;
        height: 125px;
    }

    .about-node {
        width: calc(100% - 40px);
    }

    .node-soil {
        left: 20px;
        top: 20px;
    }

    .node-water {
        right: 20px;
        top: 105px;
    }

    .node-weather {
        left: 20px;
        bottom: 105px;
    }

    .node-pump {
        right: 20px;
        bottom: 20px;
    }

    .about-features {
        grid-template-columns: 1fr;
    }

}
    
        /* =========================
           MONITORING - SIDORAH INSPIRED
        ========================== */
        #monitoring { scroll-margin-top: 84px; }
        .monitoring-section { background:#fff; }
        .monitoring-heading { text-align:center; margin-bottom:3rem; }
        .monitoring-heading .section-label { color:#15803d; }
        .monitoring-heading .section-title { color:#17221b; font-size:clamp(2.25rem,4vw,3.15rem); }
        .monitoring-heading .section-desc { max-width:650px; margin:0 auto; color:#6b7280; }
        .monitor-live-badge { display:inline-flex; align-items:center; gap:8px; margin-top:16px; padding:7px 14px; border-radius:999px; background:#ecfdf3; color:#166534; font-size:.75rem; font-weight:700; }
        .monitor-live-dot { width:8px; height:8px; border-radius:50%; background:#22c55e; box-shadow:0 0 0 4px rgba(34,197,94,.12); }
        .monitor-grid-title { display:flex; justify-content:space-between; align-items:end; gap:16px; margin-bottom:18px; }
        .monitor-grid-title h3 { margin:0; color:#1f2937; font-size:1.05rem; font-weight:800; }
        .monitor-grid-title span { color:#94a3b8; font-size:.75rem; }
        .soil-card { height:100%; min-height:180px; padding:1.35rem 1.15rem; text-align:center; border:1px solid #dce8df; border-radius:20px; background:#f8faf9; transition:.25s ease; }
        .soil-card:hover { transform:translateY(-4px); box-shadow:0 16px 32px -24px rgba(21,128,61,.35); }
        .soil-position { display:block; color:#15803d; font-size:1.65rem; line-height:1; font-weight:800; }
        .soil-value { margin-top:13px; color:#14532d; font-size:2rem; line-height:1; font-weight:800; }
        .soil-label { margin-top:7px; color:#718078; font-size:.72rem; font-weight:600; }
        .soil-progress { height:10px; margin-top:20px; overflow:hidden; border-radius:999px; background:#e5ebe7; }
        .soil-progress span { display:block; height:100%; border-radius:inherit; background:#86efac; transition:width .35s ease; }
        .soil-caption { margin-top:8px; color:#9aa5a0; font-size:.66rem; }
        .monitor-secondary { margin-top:16px; }
        .system-card { height:100%; min-height:165px; padding:1.3rem; text-align:center; border:1px solid #e0e6e2; border-radius:20px; background:#f8faf9; transition:.25s ease; }
        .system-card:hover { transform:translateY(-4px); box-shadow:0 16px 32px -25px rgba(15,42,26,.28); }
        .system-card-icon { width:42px; height:42px; display:flex; align-items:center; justify-content:center; margin:0 auto 10px; border-radius:14px; background:#e8f8ed; color:#15803d; font-size:1rem; }
        .monitor-label { color:#64748b; font-size:.76rem; font-weight:700; }
        .monitor-value { margin-top:5px; color:#14532d; font-size:1.75rem; font-weight:800; }
        .monitor-value-text { font-size:1.1rem; line-height:1.3; }
        .system-status-wrap { min-height:38px; display:flex; align-items:center; justify-content:center; margin-top:7px; }
        .system-caption { margin-top:7px; color:#94a3b8; font-size:.67rem; }
        .prediction-monitor { display:flex; align-items:center; justify-content:center; gap:18px; margin-top:20px; padding:1rem 1.25rem; border-top:1px solid #edf1ee; color:#64748b; font-size:.78rem; }
        .prediction-monitor-main { display:flex; align-items:center; gap:9px; }
        .prediction-monitor-main strong { color:#334155; }
        .prediction-monitor-time { display:flex; align-items:center; gap:7px; }
        @media (max-width:767px) { .monitoring-heading{margin-bottom:2rem}.monitor-grid-title{align-items:flex-start;flex-direction:column}.soil-card{min-height:160px}.prediction-monitor{flex-direction:column;gap:10px}.monitoring-section .container{padding-left:18px;padding-right:18px} }
</style>
</head>

<body>

<!-- =========================
     NAVBAR
========================== -->
<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">

        <a class="navbar-brand d-flex align-items-center" href="#home">
            <span class="brand-icon">
                <i class="fas fa-seedling"></i>
            </span>
            <?= e($systemName) ?>
        </a>

        <button class="navbar-toggler border-0"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav"
                aria-label="Menu">

            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">

                <li class="nav-item">
                    <a class="nav-link" href="#home">Beranda</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#tentang">Tentang</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#monitoring">Monitoring</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#tanaman">Tanaman</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#fitur">Fitur</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#alur">Cara Kerja</a>
                </li>

                <li class="nav-item ms-lg-2 mt-2 mt-lg-0">

                    <?php if ($user): ?>

                        <a href="dashboard.php" class="btn btn-sg">
                            <i class="fas fa-gauge-high me-1"></i>
                            Dashboard
                        </a>

                    <?php else: ?>

                        <a href="login.php" class="btn btn-sg">
                            <i class="fas fa-user me-1"></i>
                            Login
                        </a>

                    <?php endif; ?>

                </li>

            </ul>
        </div>
    </div>
</nav>


<!-- =========================
     HERO
========================== -->
<section class="hero" id="home">

    <div class="container position-relative" style="z-index:2">

        <div class="row align-items-center g-5">

            <div class="col-lg-7" data-aos="fade-up">

                <div class="hero-badge">
                    <i class="fas fa-microchip"></i>
                    SMART GARDEN BERBASIS IoT
                </div>

                <h1 class="hero-title">
                    Smart Garden Cerdas
                    <br>
                    untuk Tanaman yang
                    <span style="color:#15803d">Lebih Terawat</span>
                </h1>

                <p class="hero-description">
                    <?= e($systemName) ?> membantu memantau kelembapan tanah,
                    kondisi air dan cuaca untuk menentukan waktu
                    penyiraman tanaman secara lebih tepat melalui
                    teknologi IoT.
                </p>

                <div class="d-flex flex-wrap gap-3 mt-4">

                    <a href="#monitoring"
                       class="btn btn-sg px-4 py-3">

                        <i class="fas fa-chart-line me-2"></i>
                        Lihat Monitoring
                    </a>

                    <a href="#fitur"
                       class="btn btn-outline-sg px-4 py-3">

                        <i class="fas fa-leaf me-2"></i>
                        Pelajari Sistem
                    </a>

                </div>

                <div class="hero-feature">

                    <span>
                        <i class="fas fa-microchip"></i>
                        ESP32 + Sensor
                    </span>

                    <span>
                        <i class="fas fa-cloud-rain"></i>
                        Deteksi Cuaca
                    </span>

                    <span>
                        <i class="fas fa-droplet"></i>
                        Smart Irrigation
                    </span>

                </div>

            </div>
           <!-- HERO IMAGE -->
<div class="col-lg-5" data-aos="fade-left">

    <div class="hero-visual">

    <img
        src="assets/images/smartgarden-hero.png"
        alt="<?= e($systemName) ?> Smart Garden"
        class="hero-garden-image"
    >

</div>

</div>
        </div>
    </div>
</section>


<!-- =========================
     TENTANG
========================== -->
<section id="tentang" class="py-5">

    <div class="container py-5">

        <!-- HEADER -->
        <div class="text-center mb-5" data-aos="fade-up">

            <span class="section-label">
                <i class="fas fa-circle-info me-1"></i>
                Tentang <?= e($systemName) ?>
            </span>

            <h2 class="section-title mt-2">
                Smart Garden yang Terhubung
            </h2>

            <p class="section-desc mt-3">
                <?= e($systemName) ?> menghubungkan tanaman, sensor dan teknologi IoT
                untuk membantu proses monitoring serta penyiraman tanaman
                menjadi lebih terukur.
            </p>

        </div>


        <!-- ABOUT CONTENT -->
        <div class="row align-items-center g-5 mb-5">

            <!-- VISUAL -->
            <div class="col-lg-6" data-aos="fade-right">

                <div class="about-visual">

                    <div class="about-center-device">
                        <div class="about-device-icon">
                            <i class="fas fa-microchip"></i>
                        </div>

                        <strong>ESP32</strong>
                        <span><?= e($systemName) ?> Controller</span>
                    </div>


                    <div class="about-node node-soil">
                        <div class="about-node-icon">
                            <i class="fas fa-droplet"></i>
                        </div>

                        <div>
                            <strong>Kelembapan Tanah</strong>
                            <span>Monitoring kondisi media tanam</span>
                        </div>
                    </div>


                    <div class="about-node node-water">
                        <div class="about-node-icon">
                            <i class="fas fa-flask"></i>
                        </div>

                        <div>
                            <strong>Kondisi Air</strong>
                            <span>Monitoring pH air penyiraman</span>
                        </div>
                    </div>


                    <div class="about-node node-weather">
                        <div class="about-node-icon">
                            <i class="fas fa-cloud-sun"></i>
                        </div>

                        <div>
                            <strong>Deteksi Cuaca</strong>
                            <span>Mendeteksi kondisi lingkungan</span>
                        </div>
                    </div>


                    <div class="about-node node-pump">
                        <div class="about-node-icon">
                            <i class="fas fa-faucet-drip"></i>
                        </div>

                        <div>
                            <strong>Smart Irrigation</strong>
                            <span>Kontrol penyiraman tanaman</span>
                        </div>
                    </div>

                </div>

            </div>


            <!-- DESCRIPTION -->
            <div class="col-lg-6" data-aos="fade-left">

                <div class="about-content">

                    <span class="about-small-title">
                        SISTEM SMART GARDEN
                    </span>

                    <h3>
                        Tanaman Terpantau,
                        Penyiraman Lebih Tepat
                    </h3>

                    <p>
                        <?= e($systemName) ?> adalah sistem monitoring dan penyiraman
                        tanaman berbasis IoT. Sensor membaca kondisi tanah,
                        air dan lingkungan kemudian ESP32 mengirimkan data
                        ke server.
                    </p>

                    <p>
                        Data tersebut digunakan untuk membantu menentukan
                        apakah tanaman perlu disiram atau penyiraman harus
                        ditunda sesuai kondisi yang terdeteksi.
                    </p>


                    <div class="about-features">

                        <div>
                            <i class="fas fa-circle-check"></i>
                            Monitoring kelembapan tanah
                        </div>

                        <div>
                            <i class="fas fa-circle-check"></i>
                            Monitoring pH air
                        </div>

                        <div>
                            <i class="fas fa-circle-check"></i>
                            Deteksi kondisi cuaca
                        </div>

                        <div>
                            <i class="fas fa-circle-check"></i>
                            Penyiraman berbasis kondisi tanaman
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- STATISTIK -->
        <div class="stats-box" data-aos="zoom-in">

            <div class="row text-center g-4">

                <div class="col-6 col-md-3">
                    <div class="stat-number">6</div>
                    <div class="stat-label">
                        Posisi Tanaman
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="stat-number">6</div>
                    <div class="stat-label">
                        Sensor Kelembapan
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="stat-number">1</div>
                    <div class="stat-label">
                        ESP32
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label">
                        Monitoring Sistem
                    </div>
                </div>

            </div>

        </div>

    </div>

</section>

<!-- =========================
     MONITORING
========================== -->
<section id="monitoring" class="py-5 monitoring-section">
    <div class="container py-5">
        <div class="monitoring-heading" data-aos="fade-up">
            <span class="section-label"><i class="fas fa-droplet me-1"></i> MONITORING TANAMAN</span>
            <h2 class="section-title mt-2 mb-2">Kondisi Smart Garden Real-Time</h2>
            <p class="section-desc">Data sensor dan kondisi sistem diperbarui secara otomatis dari <?= e($systemName) ?>.</p>
            <div class="monitor-live-badge"><span class="monitor-live-dot"></span> Monitoring Sensor</div>
        </div>

        <div class="monitor-grid-title" data-aos="fade-up">
            <h3>Kelembapan Tanah</h3>
            <span><i class="fas fa-seedling me-1"></i> 6 posisi tanaman · T1—T6</span>
        </div>

        <div class="row g-3">
            <?php for ($i = 1; $i <= 6; $i++): ?>
                <?php $moistureValue = $rd['moisture'][$i] ?? null; ?>
                <div class="col-6 col-md-4 col-lg-2" data-aos="fade-up" data-aos-delay="<?= ($i - 1) * 50 ?>">
                    <div class="soil-card">
                        <span class="soil-position">T<?= $i ?></span>
                        <div class="soil-value" id="moisture-<?= $i ?>"><?= sgVal($moistureValue, '%') ?></div>
                        <div class="soil-label">Kelembapan</div>
                        <div class="soil-progress" aria-hidden="true">
                            <span style="width:<?= is_numeric($moistureValue) ? max(0, min(100, (float)$moistureValue)) : 0 ?>%"></span>
                        </div>
                        <div class="soil-caption">Media tanam posisi <?= $i ?></div>
                    </div>
                </div>
            <?php endfor; ?>
        </div>

        <div class="row g-3 monitor-secondary">
            <div class="col-md-6 col-xl-3" data-aos="fade-up">
                <div class="system-card">
                    <div class="system-card-icon"><i class="fas fa-flask"></i></div>
                    <div class="monitor-label">pH Air</div>
                    <div class="monitor-value" id="water-ph"><?= sgVal($rd['water_ph'] ?? null) ?></div>
                    <div class="system-caption">Kondisi keasaman air</div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3" data-aos="fade-up" data-aos-delay="60">
                <div class="system-card">
                    <div class="system-card-icon"><i class="fas fa-glass-water-droplet"></i></div>
                    <div class="monitor-label">Kelayakan Air</div>
                    <div class="system-status-wrap">
                        <span id="water-quality" class="pill <?= sgQualityClass($rd['water_quality'] ?? null) ?>"><span class="dot"></span><span id="water-quality-text"><?= sgQualityText($rd['water_quality'] ?? null) ?></span></span>
                    </div>
                    <div class="system-caption">Kelayakan untuk penyiraman</div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3" data-aos="fade-up" data-aos-delay="120">
                <div class="system-card">
                    <div class="system-card-icon"><i class="fas fa-cloud-sun-rain"></i></div>
                    <div class="monitor-label">Cuaca</div>
                    <div class="monitor-value monitor-value-text" id="weather-condition"><?= e($weatherText) ?></div>
                    <div class="system-caption" id="rain-status"><?= $isRaining ? 'Hujan terdeteksi' : 'Tidak ada hujan' ?></div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3" data-aos="fade-up" data-aos-delay="180">
                <div class="system-card">
                    <div class="system-card-icon"><i class="fas fa-faucet-drip"></i></div>
                    <div class="monitor-label">Status Pompa</div>
                    <div class="system-status-wrap">
                        <span id="pump-pill" class="pill <?= $pumpState === 'ON' ? 'ok' : 'na' ?>"><span class="dot"></span><span id="pump-text"><?= e($pumpState) ?></span></span>
                    </div>
                    <div class="system-caption">Mode: <strong id="system-mode"><?= e($mode) ?></strong></div>
                </div>
            </div>
        </div>

        <div class="prediction-monitor" data-aos="fade-up">
            <div class="prediction-monitor-main">
                <i class="fas fa-wand-magic-sparkles" style="color:#16a34a"></i>
                <strong>Prediksi Penyiraman:</strong>
                <span id="prediction-pill" class="pill <?= sgPredictionClass($predictionStatus) ?>"><span class="dot"></span><span id="prediction-text"><?= sgPredictionText($predictionStatus) ?></span></span>
            </div>
            <span class="text-muted d-none d-md-inline">•</span>
            <div class="prediction-monitor-time"><i class="fas fa-rotate"></i> Update terakhir: <strong id="monitor-time"><?= e($rd['recorded_at'] ?? '–') ?></strong></div>
        </div>
    </div>
</section>


<!-- =========================
     TANAMAN
========================== -->
<section id="tanaman" class="py-5 bg-white">

    <div class="container py-5">

        <div class="text-center mb-5"
             data-aos="fade-up">

            <span class="section-label">
                <i class="fas fa-seedling me-1"></i>
                Tanaman
            </span>

            <h2 class="section-title mt-2">
                Tanaman <?= e($systemName) ?>
            </h2>

            <p class="section-desc mt-3">
                Setiap tanaman ditempatkan pada media tanah
                dan dipantau melalui sensor kelembapan.
            </p>

        </div>


        <div class="row g-4">

            <?php if (!$plants): ?>

                <div class="col-12 text-center py-5 text-muted">

                    <i class="fas fa-seedling fa-3x mb-3"
                       style="color:var(--green-light)"></i>

                    <p class="mb-0">
                        Data tanaman belum tersedia.
                    </p>

                </div>

            <?php else: ?>

                <?php foreach ($plants as $index => $plant): ?>

                    <?php
                        $code = $plant['code']
                            ?? $plant['plant_code']
                            ?? ('T' . ($index + 1));

                        $species = $plant['species']
                            ?? $plant['species_name']
                            ?? 'Tanaman';

                        $name = $plant['name']
                            ?? $plant['plant_name']
                            ?? $species;

                        $position = $plant['position']
                            ?? $plant['position_no']
                            ?? ($index + 1);

                        $moisture = $plant['moisture']
                            ?? ($rd['moisture'][$position] ?? null);
                    ?>

                    <div class="col-md-6 col-lg-4"
                         data-aos="fade-up"
                         data-aos-delay="<?= ($index % 3) * 80 ?>">

                        <?php
                            $moistureValue =
                                is_numeric($moisture)
                                    ? (float)$moisture
                                    : null;

                            if ($moistureValue === null) {
                                $moistureClass = 'na';
                                $moistureLabel = 'Belum ada data';
                                $moistureWidth = 0;
                            } elseif ($moistureValue < 40) {
                                $moistureClass = 'dry';
                                $moistureLabel = 'Kering';
                                $moistureWidth = max(0,min(100,$moistureValue));
                            } elseif ($moistureValue <= 70) {
                                $moistureClass = 'ideal';
                                $moistureLabel = 'Ideal';
                                $moistureWidth = max(0,min(100,$moistureValue));
                            } else {
                                $moistureClass = 'wet';
                                $moistureLabel = 'Terlalu lembap';
                                $moistureWidth = max(0,min(100,$moistureValue));
                            }

                            $moistureMin =
                                $plant['moisture_min']
                                ?? $plant['ideal_moisture_min']
                                ?? 40;

                            $moistureMax =
                                $plant['moisture_max']
                                ?? $plant['ideal_moisture_max']
                                ?? 70;

                            $phMin =
                                $plant['ph_min']
                                ?? $plant['ideal_ph_min']
                                ?? 5.5;

                            $phMax =
                                $plant['ph_max']
                                ?? $plant['ideal_ph_max']
                                ?? 7.0;

                            $plantedAt =
                                $plant['planted_at']
                                ?? $plant['planting_date']
                                ?? null;

                            $plantedDisplay =
                                'Belum diatur';

                            $ageDisplay =
                                '–';

                            if (!empty($plantedAt)) {

                                $plantTs =
                                    strtotime(
                                        (string)$plantedAt
                                    );

                                if ($plantTs !== false) {

                                    $plantedDisplay =
                                        date(
                                            'd M Y',
                                            $plantTs
                                        );

                                    $ageDays =
                                        max(
                                            0,
                                            (int)floor(
                                                (
                                                    strtotime(
                                                        date('Y-m-d')
                                                    )
                                                    -
                                                    strtotime(
                                                        date(
                                                            'Y-m-d',
                                                            $plantTs
                                                        )
                                                    )
                                                )
                                                /
                                                86400
                                            )
                                        );

                                    $ageDisplay =
                                        $ageDays . ' hari';
                                }
                            }

                            $notes =
                                trim(
                                    (string)(
                                        $plant['notes']
                                        ?? ''
                                    )
                                );

                            $sensorClass =
                                'sensor-t'
                                . (int)$position;
                        ?>

                        <div class="plant-card <?= e($sensorClass) ?>">

                            <div class="plant-top">

                                <div class="plant-main">

                                    <div class="plant-icon">
                                        <i class="fas <?= sgPlantIcon($species) ?>"></i>
                                    </div>

                                    <div>

                                        <div class="plant-position">
                                            Posisi <?= e((string)$position) ?>
                                        </div>

                                        <div class="plant-name">
                                            <?= e($name) ?>
                                        </div>

                                        <div class="plant-species">
                                            <?= e($species) ?>
                                        </div>

                                    </div>

                                </div>


                                <div class="plant-badges">

                                    <span class="plant-code-badge">
                                        <?= e($code) ?>
                                    </span>

                                    <span class="plant-active-badge">
                                        Aktif
                                    </span>

                                </div>

                            </div>


                            <div class="plant-moisture-block">

                                <div class="plant-moisture-head">

                                    <div>

                                        <div class="plant-moisture-value">
                                            <?= $moistureValue !== null
                                                ? e(
                                                    number_format(
                                                        $moistureValue,
                                                        1,
                                                        ',',
                                                        '.'
                                                    )
                                                ) . '%'
                                                : '–%' ?>
                                        </div>

                                        <div class="plant-moisture-label">
                                            Kelembapan tanah
                                        </div>

                                    </div>

                                    <span class="plant-status <?= e($moistureClass) ?>">
                                        <?= e($moistureLabel) ?>
                                    </span>

                                </div>


                                <div class="plant-progress">

                                    <div
                                        class="plant-progress-fill"
                                        style="width:<?= e((string)$moistureWidth) ?>%">
                                    </div>

                                </div>

                            </div>


                            <div class="plant-info-grid">

                                <div class="plant-info-box">

                                    <span>Kelembapan Ideal</span>

                                    <strong>
                                        <?= e(number_format((float)$moistureMin,0,',','.')) ?>
                                        –
                                        <?= e(number_format((float)$moistureMax,0,',','.')) ?>%
                                    </strong>

                                </div>


                                <div class="plant-info-box">

                                    <span>Rentang pH</span>

                                    <strong>
                                        <?= e(number_format((float)$phMin,1,',','.')) ?>
                                        –
                                        <?= e(number_format((float)$phMax,1,',','.')) ?>
                                    </strong>

                                </div>


                                <div class="plant-info-box">

                                    <span>Tanggal Tanam</span>

                                    <strong>
                                        <?= e($plantedDisplay) ?>
                                    </strong>

                                </div>


                                <div class="plant-info-box">

                                    <span>Umur Tanaman</span>

                                    <strong>
                                        <?= e($ageDisplay) ?>
                                    </strong>

                                </div>

                            </div>


                            <?php if ($notes !== ''): ?>

                                <div class="plant-note">
                                    <?= e($notes) ?>
                                </div>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>
</section>


<!-- =========================
     FITUR
========================== -->
<section id="fitur"
         class="py-5"
         style="background:#f8fcf9">

    <div class="container py-5">

        <div class="text-center mb-5"
             data-aos="fade-up">

            <span class="section-label">
                <i class="fas fa-star me-1"></i>
                Fitur
            </span>

            <h2 class="section-title mt-2">
                Fitur Utama <?= e($systemName) ?>
            </h2>

            <p class="section-desc mt-3">
                Sistem dirancang untuk membantu proses monitoring
                dan penyiraman tanaman dalam satu platform.
            </p>

        </div>


        <div class="row g-4">

            <div class="col-md-6 col-lg-4"
                 data-aos="fade-up">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-droplet"></i>
                    </div>

                    <h5 class="fw-bold">
                        Monitoring Kelembapan
                    </h5>

                    <p class="text-secondary mb-0">
                        Sensor membaca kelembapan tanah pada setiap
                        posisi tanaman sebagai dasar kebutuhan
                        penyiraman.
                    </p>

                </div>
            </div>


            <div class="col-md-6 col-lg-4"
                 data-aos="fade-up"
                 data-aos-delay="80">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-flask"></i>
                    </div>

                    <h5 class="fw-bold">
                        Kondisi Air
                    </h5>

                    <p class="text-secondary mb-0">
                        Sistem membaca pH air dan menilai apakah
                        air sesuai untuk digunakan dalam proses
                        penyiraman tanaman.
                    </p>

                </div>
            </div>


            <div class="col-md-6 col-lg-4"
                 data-aos="fade-up"
                 data-aos-delay="160">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-cloud-rain"></i>
                    </div>

                    <h5 class="fw-bold">
                        Deteksi Cuaca
                    </h5>

                    <p class="text-secondary mb-0">
                        Kondisi cuaca dan hujan dipertimbangkan
                        agar penyiraman tidak dilakukan ketika
                        sedang turun hujan.
                    </p>

                </div>
            </div>


            <div class="col-md-6 col-lg-4"
                 data-aos="fade-up">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-wand-magic-sparkles"></i>
                    </div>

                    <h5 class="fw-bold">
                        Prediksi Penyiraman
                    </h5>

                    <p class="text-secondary mb-0">
                        Data tanah, air dan cuaca digunakan untuk
                        menentukan apakah tanaman perlu disiram,
                        belum perlu, atau harus ditunda.
                    </p>

                </div>
            </div>


            <div class="col-md-6 col-lg-4"
                 data-aos="fade-up"
                 data-aos-delay="80">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-faucet-drip"></i>
                    </div>

                    <h5 class="fw-bold">
                        Kontrol Pompa
                    </h5>

                    <p class="text-secondary mb-0">
                        Pompa dapat bekerja melalui mode AUTO
                        berdasarkan keputusan sistem atau dikontrol
                        secara MANUAL melalui website.
                    </p>

                </div>
            </div>


            <div class="col-md-6 col-lg-4"
                 data-aos="fade-up"
                 data-aos-delay="160">

                <div class="feature-card">

                    <div class="feature-icon">
                        <i class="fas fa-chart-column"></i>
                    </div>

                    <h5 class="fw-bold">
                        Riwayat & Grafik
                    </h5>

                    <p class="text-secondary mb-0">
                        Data sensor, aktivitas penyiraman dan
                        perubahan kondisi dapat dipantau melalui
                        dashboard <?= e($systemName) ?>.
                    </p>

                </div>
            </div>

        </div>

    </div>
</section>


<!-- =========================
     CARA KERJA
========================== -->
<section id="alur" class="py-5 bg-white">

    <div class="container py-5">

        <div class="text-center mb-5"
             data-aos="fade-up">

            <span class="section-label">
                <i class="fas fa-diagram-project me-1"></i>
                Cara Kerja
            </span>

            <h2 class="section-title mt-2">
                Dari Sensor hingga Penyiraman
            </h2>

        </div>


        <div class="row g-3">

            <div class="col-6 col-lg"
                 data-aos="fade-up">

                <div class="step-card">

                    <div class="step-number">1</div>

                    <div class="fw-bold">
                        Sensor
                    </div>

                    <div class="small text-muted mt-1">
                        Membaca tanah, air dan cuaca
                    </div>

                </div>
            </div>


            <div class="col-6 col-lg"
                 data-aos="fade-up"
                 data-aos-delay="80">

                <div class="step-card">

                    <div class="step-number">2</div>

                    <div class="fw-bold">
                        ESP32
                    </div>

                    <div class="small text-muted mt-1">
                        Mengumpulkan data sensor
                    </div>

                </div>
            </div>


            <div class="col-6 col-lg"
                 data-aos="fade-up"
                 data-aos-delay="160">

                <div class="step-card">

                    <div class="step-number">3</div>

                    <div class="fw-bold">
                        Server
                    </div>

                    <div class="small text-muted mt-1">
                        Menyimpan data ke database
                    </div>

                </div>
            </div>


            <div class="col-6 col-lg"
                 data-aos="fade-up"
                 data-aos-delay="240">

                <div class="step-card">

                    <div class="step-number">4</div>

                    <div class="fw-bold">
                        Prediksi
                    </div>

                    <div class="small text-muted mt-1">
                        Menentukan kebutuhan penyiraman
                    </div>

                </div>
            </div>


            <div class="col-6 col-lg"
                 data-aos="fade-up"
                 data-aos-delay="320">

                <div class="step-card">

                    <div class="step-number">5</div>

                    <div class="fw-bold">
                        Pompa
                    </div>

                    <div class="small text-muted mt-1">
                        Menjalankan penyiraman
                    </div>

                </div>
            </div>


            <div class="col-6 col-lg"
                 data-aos="fade-up"
                 data-aos-delay="400">

                <div class="step-card">

                    <div class="step-number">6</div>

                    <div class="fw-bold">
                        Website
                    </div>

                    <div class="small text-muted mt-1">
                        Menampilkan kondisi sistem
                    </div>

                </div>
            </div>

        </div>

    </div>
</section>


<!-- =========================
     EDUKASI
========================== -->
<section class="py-5"
         style="background:var(--soft)"
         id="edukasi">

    <div class="container py-5">

        <div class="text-center mb-5"
             data-aos="fade-up">

            <span class="section-label">
                <i class="fas fa-graduation-cap me-1"></i>
                Edukasi
            </span>

            <h2 class="section-title mt-2">
                Mengenal Smart Garden
            </h2>

        </div>


        <div class="row g-4">

            <div class="col-md-4"
                 data-aos="fade-right">

                <div class="education-card">

                    <div class="education-top">
                        <i class="fas fa-droplet"></i>
                    </div>

                    <div class="card-body p-4">

                        <span class="badge rounded-pill mb-2"
                              style="background:var(--green)">
                            Tanah
                        </span>

                        <h5 class="fw-bold">
                            Mengapa Kelembapan Penting?
                        </h5>

                        <p class="text-secondary mb-0">
                            Kelembapan tanah membantu mengetahui
                            ketersediaan air pada media tanam sehingga
                            penyiraman dapat dilakukan sesuai kebutuhan.
                        </p>

                    </div>

                </div>
            </div>


            <div class="col-md-4"
                 data-aos="fade-up">

                <div class="education-card">

                    <div class="education-top">
                        <i class="fas fa-flask"></i>
                    </div>

                    <div class="card-body p-4">

                        <span class="badge rounded-pill mb-2"
                              style="background:var(--green)">
                            Air
                        </span>

                        <h5 class="fw-bold">
                            Memantau pH Air
                        </h5>

                        <p class="text-secondary mb-0">
                            Pengukuran pH membantu sistem mengetahui
                            kondisi air sebelum digunakan untuk
                            melakukan penyiraman tanaman.
                        </p>

                    </div>

                </div>
            </div>


            <div class="col-md-4"
                 data-aos="fade-left">

                <div class="education-card">

                    <div class="education-top">
                        <i class="fas fa-cloud-sun-rain"></i>
                    </div>

                    <div class="card-body p-4">

                        <span class="badge rounded-pill mb-2"
                              style="background:var(--green)">
                            Cuaca
                        </span>

                        <h5 class="fw-bold">
                            Penyiraman Lebih Efisien
                        </h5>

                        <p class="text-secondary mb-0">
                            Informasi hujan membantu sistem menunda
                            penyiraman ketika tanaman memperoleh air
                            dari kondisi lingkungan.
                        </p>

                    </div>

                </div>
            </div>

        </div>

    </div>
</section>


<!-- =========================
     KONTAK
========================== -->
<section id="kontak" class="py-5 bg-white">

    <div class="container py-5">

        <div class="row g-5 align-items-center">

            <div class="col-lg-6"
                 data-aos="fade-right">

                <span class="section-label">
                    <i class="fas fa-seedling me-1"></i>
                    <?= e($systemName) ?>
                </span>

                <h2 class="section-title mt-2 mb-4">
                    Smart Garden dalam Satu Platform
                </h2>

                <p class="text-secondary mb-4"
                   style="line-height:1.8">

                    <?= e($systemName) ?> mengintegrasikan sensor, ESP32,
                    database dan website untuk membantu monitoring
                    serta pengelolaan penyiraman tanaman.

                </p>


                <div class="contact-item">

                    <i class="fas fa-microchip"></i>

                    <div>
                        <strong>Internet of Things</strong>
                        <div class="small text-muted">
                            ESP32 sebagai pusat perangkat
                        </div>
                    </div>

                </div>


                <div class="contact-item">

                    <i class="fas fa-database"></i>

                    <div>
                        <strong>Data Monitoring</strong>
                        <div class="small text-muted">
                            Data tersimpan pada database <?= e($systemName) ?>
                        </div>
                    </div>

                </div>


                <div class="contact-item">

                    <i class="fas fa-globe"></i>

                    <div>
                        <strong>Website <?= e($systemName) ?></strong>
                        <div class="small text-muted">
                            Monitoring dan kontrol dalam satu dashboard
                        </div>
                    </div>

                </div>

            </div>


            <div class="col-lg-6"
                 data-aos="fade-left">

                <div class="contact-box text-center">

                    <div style="
                        width:80px;
                        height:80px;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        margin:0 auto 1.3rem;
                        border-radius:26px;
                        background:var(--soft);
                        color:var(--green);
                        font-size:2rem;
                    ">

                        <i class="fas fa-seedling"></i>

                    </div>

                    <h4 class="fw-bold">
                        Masuk ke <?= e($systemName) ?>
                    </h4>

                    <p class="text-muted mb-4">
                        Akses dashboard untuk melihat monitoring
                        lengkap, grafik, prediksi dan kontrol pompa.
                    </p>


                    <?php if ($user): ?>

                        <a href="dashboard.php"
                           class="btn btn-sg px-5 py-3">

                            <i class="fas fa-gauge-high me-2"></i>
                            Buka Dashboard

                        </a>

                    <?php else: ?>

                        <a href="login.php"
                           class="btn btn-sg px-5 py-3">

                            <i class="fas fa-right-to-bracket me-2"></i>
                            Login <?= e($systemName) ?>

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>
</section>


<!-- =========================
     FOOTER
========================== -->
<footer class="footer pt-5 pb-4">

    <div class="container">

        <div class="row align-items-center text-center text-md-start">

            <div class="col-md-6">

                <h4 class="fw-bold text-white">

                    <i class="fas fa-seedling me-2"
                       style="color:#86efac"></i>

                    <?= e($systemName) ?>

                </h4>

                <p class="text-white-50 mb-0">
                    Sistem Monitoring dan Penyiraman
                    Smart Garden Berbasis IoT
                </p>

            </div>


            <div class="col-md-6 text-md-end mt-3 mt-md-0">

                <p class="mb-0 text-white-50">
                    © <?= date('Y') ?> <?= e($systemName) ?> · Smart Garden
                </p>

            </div>

        </div>

    </div>
</footer>


<!-- =========================
     JAVASCRIPT
========================== -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

<script>

AOS.init({
    duration: 850,
    once: true,
    offset: 40
});


/* =========================
   NAVBAR SHADOW
========================= */

window.addEventListener('scroll', function () {

    const navbar = document.querySelector('.navbar');

    if (!navbar) return;

    navbar.style.boxShadow =
        window.scrollY > 30
        ? '0 15px 35px rgba(0,0,0,.08)'
        : '0 8px 30px rgba(0,0,0,.05)';
});


/* =========================
   HELPER
========================= */

const byId = id => document.getElementById(id);

function setText(id, value, suffix = '') {

    const el = byId(id);

    if (!el) return;

    if (
        value === null ||
        value === undefined ||
        value === ''
    ) {
        el.textContent = '–';
        return;
    }

    el.textContent = value + suffix;
}


function setPill(id, className) {

    const el = byId(id);

    if (!el) return;

    el.className = 'pill ' + className;
}


function qualityInfo(value) {

    if (value === 'COCOK') {
        return ['ok', 'Air Cocok'];
    }

    if (value === 'TIDAK_COCOK') {
        return ['bad', 'Air Tidak Cocok'];
    }

    return ['na', 'Menunggu Data'];
}


function predictionInfo(value) {

    const map = {

        SIRAM_SEKARANG:
            ['ok', 'Siram Sekarang'],

        BELUM_PERLU:
            ['info', 'Belum Perlu Disiram'],

        DITUNDA_HUJAN:
            ['warn', 'Ditunda Karena Hujan'],

        AIR_TIDAK_COCOK:
            ['bad', 'Air Tidak Cocok']

    };

    return map[value] || ['na', 'Menunggu Prediksi'];
}


/* =========================
   RENDER STATUS
========================= */

function renderStatus(data) {

    const reading =
        data.reading || {};

    const weather =
        data.weather || {};

    const pump =
        data.pump || {};

    const prediction =
        data.prediction || {};


    /* ESP32 */

    setPill(
        'esp-pill',
        data.online ? 'ok' : 'bad'
    );

    setText(
        'esp-text',
        data.online
            ? 'ESP32 ONLINE'
            : 'ESP32 OFFLINE'
    );


    /* Moisture 1 - 6 */

    for (let i = 1; i <= 6; i++) {

        const value =
            reading['moisture_' + i];

        setText(
            'moisture-' + i,
            value,
            '%'
        );

        if (i === 1) {
            setText(
                'hero-moisture',
                value,
                '%'
            );
        }
    }


    /* Water */

    setText(
        'water-ph',
        reading.water_ph
    );

    setText(
        'hero-ph',
        reading.water_ph
    );


    const quality =
        qualityInfo(
            reading.water_quality
        );

    setPill(
        'water-quality',
        quality[0]
    );

    setText(
        'water-quality-text',
        quality[1]
    );


    /* Weather */

    const raining =
        Number(weather.is_raining || 0) === 1;

    const weatherText =
        weather.weather_condition ||
        (raining
            ? 'Hujan'
            : 'Menunggu Data');

    setText(
        'weather-condition',
        weatherText
    );

    setText(
        'hero-weather',
        weatherText
    );

    setText(
        'rain-status',
        raining
            ? 'Hujan terdeteksi'
            : 'Tidak ada hujan'
    );


    /* Pump */

    const pumpState =
        pump.state || 'OFF';

    setPill(
        'pump-pill',
        pumpState === 'ON'
            ? 'ok'
            : 'na'
    );

    setText(
        'pump-text',
        pumpState
    );

    setText(
        'hero-pump',
        pumpState
    );

    setText(
        'system-mode',
        data.mode || 'AUTO'
    );


    /* Prediction */

    const predictionStatus =
        prediction.prediction_status ||
        prediction.status ||
        null;

    const pred =
        predictionInfo(
            predictionStatus
        );

    setPill(
        'prediction-pill',
        pred[0]
    );

    setText(
        'prediction-text',
        pred[1]
    );


    /* Time */

    setText(
        'hero-time',
        reading.recorded_at
    );

    setText(
        'monitor-time',
        reading.recorded_at
    );
}


/* =========================
   AUTO REFRESH
========================= */

async function refreshSmartGrow() {

    try {

        const response =
            await fetch(
                'api/status.php',
                {
                    cache: 'no-store'
                }
            );

        if (!response.ok) {
            return;
        }

        const data =
            await response.json();

        renderStatus(data);

    } catch (error) {

        /*
         * Tidak perlu menampilkan error
         * ke pengunjung landing page.
         * Sistem akan mencoba lagi.
         */

    }
}


/* Refresh setiap 15 detik */

setInterval(
    refreshSmartGrow,
    15000
);

</script>

</body>
</html>