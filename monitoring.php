<?php
/**
 * SmartGrow - Smart Garden PTC
 * Monitoring Sensor
 */

require_once __DIR__ . '/includes/auth.php';

$user = require_login();
?>
<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Monitoring Sensor — SmartGrow</title>
<link rel="stylesheet" href="assets/css/sidebar.css">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
:root{
--bg:#f5f8f4;--surface:#fff;--soft:#f8fbf7;--line:#e4ebe5;
--g950:#10251a;--g800:#205c38;--g700:#2b7a49;--g100:#e7f5eb;--g50:#f3faf5;
--mut:#718078;--ok:#1f7a45;--okbg:#e3f5e9;--warn:#9b670f;--warnbg:#fff2d9;
--bad:#b23b35;--badbg:#fde6e3;--na:#66736c;--nabg:#edf1ef;
--shadow:0 10px 30px rgba(16,51,34,.06);--radius:18px;--sisi:248px}
*{box-sizing:border-box}
body{margin:0;font-family:'Plus Jakarta Sans',sans-serif;background:radial-gradient(circle at 88% 0%,rgba(63,153,96,.08),transparent 26rem),var(--bg);color:#14231a}
.isi{margin-left:var(--sisi);min-height:100vh}
.bar-atas{background:rgba(255,255,255,.96);border-bottom:1px solid var(--line);padding:1rem 1.5rem;min-height:78px;display:flex;align-items:center;gap:1rem;position:sticky;top:0;z-index:1020;backdrop-filter:blur(12px)}
.bar-atas h1{margin:0;font-size:1.2rem;font-weight:800;color:var(--g950);letter-spacing:-.025em}
.sapa{font-size:.78rem;color:var(--mut);margin-top:.15rem}
.btn-menu{display:none;border:1px solid var(--line);background:#fff;border-radius:10px;width:40px;height:40px}
.halaman{padding:1.4rem 1.5rem 3rem;max-width:1600px;margin:0 auto}
.panel{background:#fff;border:1px solid var(--line);border-radius:var(--radius);padding:1.15rem;box-shadow:var(--shadow)}
.panel h2{margin:0;font-size:1rem;font-weight:800;color:var(--g950)}
.sub{color:var(--mut);font-size:.76rem;margin-top:.2rem}
.pill{display:inline-flex;align-items:center;gap:.32rem;border-radius:999px;padding:.35rem .7rem;font-size:.71rem;font-weight:800;border:1px solid transparent}
.pill.ok{background:var(--okbg);color:var(--ok);border-color:#d7ebdc}
.pill.warn{background:var(--warnbg);color:var(--warn);border-color:#f0dfb9}
.pill.bad{background:var(--badbg);color:var(--bad);border-color:#f1d3cf}
.pill.na{background:var(--nabg);color:var(--na);border-color:#dfe5e2}

.monitor-summary{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:14px;margin-bottom:18px}
.summary-card{min-width:0;min-height:124px;background:#fff;border:1px solid var(--line);border-radius:16px;padding:1rem;box-shadow:var(--shadow);position:relative;overflow:hidden}
.summary-card:after{content:"";position:absolute;width:76px;height:76px;right:-26px;top:-28px;border-radius:50%;background:rgba(63,153,96,.07)}
.summary-head{display:flex;align-items:center;gap:.55rem;color:var(--mut);font-size:.73rem;font-weight:700}
.summary-icon{width:31px;height:31px;display:grid;place-items:center;border-radius:9px;color:var(--g700);background:var(--g100);flex:0 0 auto}
.summary-value{margin:.55rem 0 .2rem;font-size:clamp(1.12rem,1.65vw,1.55rem);overflow-wrap:anywhere;line-height:1.15;font-weight:800;color:var(--g950);letter-spacing:-.035em;font-variant-numeric:tabular-nums}
.summary-card.last .summary-value{font-size:clamp(.78rem,1.05vw,.95rem);line-height:1.45;letter-spacing:0;overflow-wrap:anywhere}
.summary-note{color:var(--mut);font-size:.72rem;line-height:1.45}.summary-card .summary-value{position:relative;z-index:1}.summary-card .summary-head{position:relative;z-index:1}

.sensor-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-top:1rem}
.sensor-card{background:linear-gradient(145deg,#fff,#fbfefb);border:1px solid var(--line);border-radius:16px;padding:1rem;box-shadow:0 6px 18px rgba(16,51,34,.04);position:relative;overflow:hidden}
.sensor-card:after{content:"";position:absolute;width:90px;height:90px;right:-35px;bottom:-38px;border-radius:50%;background:rgba(63,153,96,.06)}
.sensor-top{display:flex;align-items:flex-start;justify-content:space-between;gap:.75rem}
.sensor-name{font-size:.8rem;color:var(--mut);font-weight:700}
.sensor-code{font-size:.65rem;font-weight:800;color:var(--g700);background:var(--g100);border-radius:999px;padding:.24rem .45rem}
.sensor-value{font-size:1.75rem;font-weight:800;color:var(--g950);letter-spacing:-.04em;margin:.72rem 0 .55rem}
.sensor-progress{height:9px;border-radius:999px;overflow:hidden;background:#edf3ee;margin:.65rem 0 .72rem}
.sensor-progress-bar{height:100%;width:0;border-radius:999px;background:linear-gradient(90deg,#45a867,var(--g700));transition:width .35s ease}
.sensor-foot{display:flex;align-items:center;justify-content:space-between;gap:.75rem}
.sensor-range{color:var(--mut);font-size:.69rem}

.filter-panel{padding:1rem 1.1rem}
.filter-head,.history-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:.85rem}
.filter{display:flex;align-items:end;flex-wrap:wrap;gap:.6rem}
.filter label{display:block;font-size:.69rem;color:var(--mut);margin-bottom:.22rem;font-weight:700}
.filter input{border:1px solid var(--line);border-radius:9px;padding:.5rem .65rem;font-size:.8rem;background:#fff}
.preset{display:flex;gap:.35rem;flex-wrap:wrap}
.preset button,.btn-filter,.btn-reset{border:1px solid var(--line);border-radius:9px;padding:.5rem .72rem;background:#fff;font-size:.77rem;font-weight:700;cursor:pointer}
.preset button.aktif{background:var(--g700);border-color:var(--g700);color:#fff}
.btn-filter{background:var(--g700);color:#fff;border-color:var(--g700)}
.btn-filter:hover{background:var(--g800)}
.preset button:hover,.btn-reset:hover{background:var(--g50)}

.history-note{color:var(--mut);font-size:.68rem;padding:.48rem .65rem;background:var(--g50);border:1px solid #e0eee3;border-radius:9px;white-space:nowrap}
.table-responsive{overflow:auto;border:1px solid var(--line);border-radius:13px;max-height:560px}
table.riwayat{width:100%;margin:0;font-size:.76rem;font-variant-numeric:tabular-nums;min-width:940px}
table.riwayat th{position:sticky;top:0;z-index:2;color:#617067;font-weight:800;font-size:.68rem;white-space:nowrap;text-transform:uppercase;letter-spacing:.025em;background:#f4f8f4;padding:.72rem .75rem;border-bottom:1px solid var(--line)}
table.riwayat td{white-space:nowrap;vertical-align:middle;border-color:#edf2ed;padding:.68rem .75rem;background:#fff}
table.riwayat tbody tr:hover td{background:#fbfdfb}
.history-time{display:flex;align-items:center;gap:.55rem}
.history-time-icon{width:28px;height:28px;border-radius:8px;display:grid;place-items:center;color:var(--g700);background:var(--g50);flex:0 0 auto}
.history-time-main{font-weight:800;color:#26372d}
.history-time-date{color:var(--mut);font-size:.62rem}
.history-sensor{font-weight:800;color:#26372d}
.quality-badge{display:inline-flex;align-items:center;gap:.3rem;padding:.28rem .52rem;border-radius:999px;font-size:.65rem;font-weight:800}
.quality-badge.ok{background:var(--okbg);color:var(--ok)}
.quality-badge.bad{background:var(--badbg);color:var(--bad)}
.quality-badge.na{background:var(--nabg);color:var(--na)}

.paginasi{display:flex;align-items:center;justify-content:space-between;gap:1rem;margin-top:.9rem;flex-wrap:wrap}
.paginasi .info{color:var(--mut);font-size:.78rem}
.paginasi .tombol{display:flex;gap:.4rem}
.paginasi button{border:1px solid var(--line);background:#fff;border-radius:9px;padding:.46rem .72rem;font-weight:700;font-size:.75rem}
.paginasi button:disabled{opacity:.45;cursor:not-allowed}
@media(max-width:1250px){.monitor-summary{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:800px){.monitor-summary{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:991px){.isi{margin-left:0}.btn-menu{display:inline-flex;align-items:center;justify-content:center}.halaman{padding:1rem}.bar-atas{padding:.85rem 1rem}}
@media(max-width:767px){.sensor-grid{grid-template-columns:1fr}.filter-head,.history-head{flex-direction:column}.history-note{white-space:normal}}
@media(max-width:420px){.monitor-summary{gap:9px}.summary-card{padding:.8rem;min-height:112px}.summary-head{font-size:.66rem;gap:.3rem}.summary-icon{width:27px;height:27px}.summary-note{font-size:.65rem}}
</style>
</head>

<body>

<?php
$activePage = 'monitoring';
require __DIR__ . '/includes/sidebar.php';
?>

<!-- CONTENT -->

<div class="isi">

<?php
$topNavTitle = 'Monitoring Sensor';
$topNavSubtitle = 'Monitoring kelembapan tanah dan kualitas air';
$topNavStatusId = 'statusSensor';
$topNavStatusText = 'Menunggu data';
$topNavStatusClass = 'na';
require __DIR__ . '/includes/topnav.php';
?>


<main class="halaman">

<!-- RINGKASAN -->
<div class="monitor-summary">
<div class="summary-card"><div class="summary-head"><div class="summary-icon"><i class="bi bi-moisture"></i></div><span>Rata-rata Kelembapan</span></div><div class="summary-value" id="avgMoisture">–</div><div class="summary-note">Rata-rata dari 3 tanaman</div></div>
<div class="summary-card"><div class="summary-head"><div class="summary-icon"><i class="bi bi-droplet-half"></i></div><span>pH Air</span></div><div class="summary-value" id="waterPh">–</div><div class="summary-note" id="phKet">Menunggu sensor</div></div>
<div class="summary-card"><div class="summary-head"><div class="summary-icon"><i class="bi bi-check-circle"></i></div><span>Kelayakan Air</span></div><div class="summary-value" id="waterQuality">–</div><div class="summary-note">Air untuk penyiraman</div></div>
<div class="summary-card"><div class="summary-head"><div class="summary-icon"><i class="bi bi-droplet-half"></i></div><span>TDS Air</span></div><div class="summary-value" id="waterTds">–</div><div class="summary-note">ppm • estimasi</div></div>
<div class="summary-card last"><div class="summary-head"><div class="summary-icon"><i class="bi bi-clock-history"></i></div><span>Pembacaan Terakhir</span></div><div class="summary-value" id="lastReading">–</div><div class="summary-note">Waktu data sensor terbaru</div></div>
</div>
<!-- 3 SENSOR TANAH -->
<div class="panel mb-3">
<div><h2>Kelembapan Tanah</h2><div class="sub">Pembacaan terbaru sensor kelembapan pada 3 tanaman</div></div>
<div class="sensor-grid">
<?php for ($i = 1; $i <= 3; $i++): ?>
<div class="sensor-card">
<div class="sensor-top"><div class="sensor-name" id="plantName<?= $i ?>">Tanaman <?= $i ?></div><div class="sensor-code">T<?= $i ?></div></div>
<div class="sensor-value" id="moisture<?= $i ?>">–</div>
<div class="sensor-progress"><div class="sensor-progress-bar" id="progress<?= $i ?>"></div></div>
<div class="sensor-foot"><span class="pill na" id="condition<?= $i ?>">N/A</span><span class="sensor-range" id="range<?= $i ?>">Ideal: –</span></div>
</div>
<?php endfor; ?>
</div>
</div>
<!-- FILTER -->
<div class="panel filter-panel mb-3">
<div class="filter-head"><div><h2>Filter Riwayat</h2><div class="sub">Pilih periode data sensor yang ingin ditampilkan</div></div><div class="sub">Preset cepat atau rentang tanggal khusus</div></div>
<div class="filter">
<div class="preset" id="preset"><button type="button" data-p="hari">Hari ini</button><button type="button" data-p="7" class="aktif">7 hari</button><button type="button" data-p="30">30 hari</button><button type="button" data-p="semua">Semua</button></div>
<div><label for="dari">Dari</label><input type="date" id="dari"></div>
<div><label for="sampai">Sampai</label><input type="date" id="sampai"></div>
<button type="button" class="btn-filter" id="btnTerapkan"><i class="bi bi-funnel"></i> Terapkan</button>
<button type="button" class="btn-reset" id="btnReset">Reset</button>
</div>
</div>
<!-- HISTORY -->

<div class="panel" id="riwayat">

<div class="history-head">
<div><h2>Riwayat Sensor</h2><div class="sub" id="subTabel">Memuat data...</div></div>
<div class="history-note"><i class="bi bi-info-circle"></i> Header tabel tetap terlihat saat digulir</div>
</div>


<div class="table-responsive">

<table class="table riwayat">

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
    <th>Sensor</th>
</tr>

</thead>

<tbody id="tbody">

<tr>
    <td colspan="9"
        class="text-secondary text-center py-4">
        Memuat data...
    </td>
</tr>

</tbody>

</table>

</div>


<div class="paginasi">

<div class="info" id="infoHal">
    –
</div>

<div class="tombol">

<button type="button" id="btnSebelum">
    <i class="bi bi-chevron-left"></i>
    Sebelumnya
</button>

<button type="button" id="btnSelanjut">
    Selanjutnya
    <i class="bi bi-chevron-right"></i>
</button>

</div>

</div>

</div>

</main>

</div>


<script>

const $ = id =>
    document.getElementById(id);

const PER_PAGE = 25;

let state = {
    from:'',
    to:'',
    page:1,
    total:0,
    totalPages:0
};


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


function setPill(
    element,
    type,
    text
) {

    element.className =
        'pill ' + type;

    element.textContent =
        text;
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


function formatDateInput(date) {

    const year =
        date.getFullYear();

    const month =
        String(
            date.getMonth() + 1
        ).padStart(2,'0');

    const day =
        String(
            date.getDate()
        ).padStart(2,'0');

    return `${year}-${month}-${day}`;
}

function formatSensorDateTime(value) {
    if (!value) return '–';
    const m = String(value).match(/^(\d{4})-(\d{2})-(\d{2})\s+(\d{2}:\d{2}:\d{2})$/);
    return m ? `${m[3]}/${m[2]}/${m[1]} • ${m[4]}` : value;
}
function splitSensorDateTime(value) {
    if (!value) return {date:'–',time:'–'};
    const m = String(value).match(/^(\d{4})-(\d{2})-(\d{2})\s+(\d{2}:\d{2}:\d{2})$/);
    return m ? {date:`${m[3]}/${m[2]}/${m[1]}`,time:m[4]} : {date:String(value),time:'–'};
}
function qualityBadgeHtml(value) {
    const raw = String(value || 'BELUM_DIKETAHUI').toUpperCase();
    if (raw === 'COCOK') return '<span class="quality-badge ok"><i class="bi bi-check-circle-fill"></i> Cocok</span>';
    if (raw === 'TIDAK_COCOK') return '<span class="quality-badge bad"><i class="bi bi-x-circle-fill"></i> Tidak cocok</span>';
    return '<span class="quality-badge na">Belum diketahui</span>';
}


/* MOBILE */

$('btnMenu')?.addEventListener(
    'click',
    () => {
        $('sisi')?.classList.toggle('buka');
    }
);


/* STATUS TERBARU */

async function loadStatus() {

    try {

        const response =
            await fetch(
                'api/status.php',
                {
                    cache:'no-store'
                }
            );

        if (!response.ok) {
            throw new Error(
                'HTTP ' + response.status
            );
        }

        const data =
            await response.json();

        const reading =
            data.reading || null;


        if (reading) {

            $('avgMoisture').textContent =
                reading.average_moisture !== null
                    ? angka(
                        reading.average_moisture,
                        1
                    ) + '%'
                    : '–';


            $('waterPh').textContent =
                reading.water_ph !== null
                    ? angka(
                        reading.water_ph,
                        2
                    )
                    : '–';


            $('phKet').textContent = reading.water_ph !== null && reading.water_ph !== undefined
                ? 'Pembacaan pH air' : 'pH belum terbaca';

            $('waterTds').textContent = reading.water_tds !== null && reading.water_tds !== undefined
                ? angka(reading.water_tds, 2) + ' ppm' : '–';

            $('waterQuality').textContent =
                (
                    reading.water_quality
                    || 'BELUM_DIKETAHUI'
                )
                .replaceAll('_',' ');


            $('lastReading').textContent =
                formatSensorDateTime(
                    reading.recorded_at || '–'
                );


            setPill(
                $('statusSensor'),
                reading.sensor_ok
                    ? 'ok'
                    : 'bad',
                reading.sensor_ok
                    ? 'Sensor normal'
                    : 'Sensor bermasalah'
            );

        } else {

            $('avgMoisture').textContent = '–';
            $('waterPh').textContent = '–';
            $('phKet').textContent = 'Belum ada data pH';
            $('waterTds').textContent = '–';
            $('waterQuality').textContent = '–';
            $('lastReading').textContent = '–';

            setPill(
                $('statusSensor'),
                'na',
                'Belum ada data'
            );
        }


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
                continue;
            }


            $('plantName' + i)
                .textContent =
                plant.name
                || ('Tanaman ' + i);


            $('moisture' + i)
                .textContent =
                plant.moisture !== null
                    ? angka(
                        plant.moisture,
                        1
                    ) + '%'
                    : '–';

            const progress = $('progress' + i);
            if (progress) {
                const value = plant.moisture !== null
                    ? Math.max(0, Math.min(100, Number(plant.moisture)))
                    : 0;
                progress.style.width = value + '%';
            }


            $('range' + i)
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
                conditionInfo(
                    plant.condition
                );


            setPill(
                $('condition' + i),
                type,
                label
            );
        }


    } catch (error) {

        console.error(
            'Status sensor:',
            error
        );

        setPill(
            $('statusSensor'),
            'bad',
            'Gagal memuat'
        );
    }
}


/* HISTORY */

async function loadHistory() {

    const params =
        new URLSearchParams();

    params.set(
        'limit',
        PER_PAGE
    );

    params.set(
        'page',
        state.page
    );


    if (state.from) {
        params.set(
            'from',
            state.from
        );
    }


    if (state.to) {
        params.set(
            'to',
            state.to
        );
    }


    $('tbody').innerHTML =
        '<tr>'
        + '<td colspan="9" '
        + 'class="text-secondary text-center py-4">'
        + 'Memuat data...'
        + '</td>'
        + '</tr>';


    try {

        const response =
            await fetch(
                'api/history.php?'
                + params.toString(),
                {
                    cache:'no-store'
                }
            );


        if (!response.ok) {
            throw new Error(
                'HTTP ' + response.status
            );
        }


        const data =
            await response.json();


        state.total =
            Number(
                data.total || 0
            );


        state.totalPages =
            Number(
                data.total_pages || 0
            );


        renderHistory(
            Array.isArray(data.rows)
                ? data.rows
                : []
        );


        updatePagination();


    } catch (error) {

        console.error(
            'History:',
            error
        );


        $('tbody').innerHTML =
            '<tr>'
            + '<td colspan="9" '
            + 'class="text-danger text-center py-4">'
            + 'Gagal memuat riwayat sensor.'
            + '</td>'
            + '</tr>';


        $('subTabel').textContent =
            'Terjadi kesalahan saat memuat data.';
    }
}


function renderHistory(rows) {
    const body = $('tbody');
    body.replaceChildren();

    if (!rows.length) {
        const tr = document.createElement('tr');
        tr.innerHTML = '<td colspan="9" class="text-secondary text-center py-4">Belum ada riwayat sensor pada periode ini.</td>';
        body.appendChild(tr);
        $('subTabel').textContent = 'Tidak ada data sensor.';
        return;
    }

    rows.forEach(row => {
        const tr = document.createElement('tr');
        const sensorStatus = row.sensor_ok
            ? '<span class="pill ok"><i class="bi bi-check-circle-fill"></i> Normal</span>'
            : '<span class="pill bad"><i class="bi bi-exclamation-triangle-fill"></i> Bermasalah</span>';
        const dt = splitSensorDateTime(row.recorded_at);

        tr.innerHTML = `
            <td><div class="history-time"><div class="history-time-icon"><i class="bi bi-clock"></i></div><div><div class="history-time-main">${escapeHtml(dt.time)}</div><div class="history-time-date">${escapeHtml(dt.date)}</div></div></div></td>
            <td><span class="history-sensor">${row.moisture_1 !== null ? angka(row.moisture_1,1)+'%' : '–'}</span></td>
            <td><span class="history-sensor">${row.moisture_2 !== null ? angka(row.moisture_2,1)+'%' : '–'}</span></td>
            <td><span class="history-sensor">${row.moisture_3 !== null ? angka(row.moisture_3,1)+'%' : '–'}</span></td>
            <td><span class="history-sensor">${row.average_moisture !== null ? angka(row.average_moisture,1)+'%' : '–'}</span></td>
            <td><span class="history-sensor">${row.water_ph !== null ? angka(row.water_ph,2) : '–'}</span></td>
            <td><span class="history-sensor">${row.water_tds !== null && row.water_tds !== undefined ? angka(row.water_tds,2) : '–'}</span></td>
            <td>${qualityBadgeHtml(row.water_quality)}</td>
            <td>${sensorStatus}</td>
        `;
        body.appendChild(tr);
    });

    $('subTabel').textContent = state.total + ' pembacaan sensor ditemukan.';
}

function updatePagination() {

    const pages =
        state.totalPages;


    $('infoHal').textContent =
        state.total === 0
            ? '0 data'
            : 'Halaman '
                + state.page
                + ' dari '
                + pages
                + ' • '
                + state.total
                + ' data';


    $('btnSebelum').disabled =
        state.page <= 1;


    $('btnSelanjut').disabled =
        pages === 0
        || state.page >= pages;
}


/* PRESET FILTER */

function applyPreset(value) {

    const today =
        new Date();


    if (value === 'hari') {

        const date =
            formatDateInput(today);

        $('dari').value =
            date;

        $('sampai').value =
            date;


    } else if (
        value === '7'
        || value === '30'
    ) {

        const days =
            Number(value);


        const start =
            new Date(today);


        start.setDate(
            start.getDate()
            - (days - 1)
        );


        $('dari').value =
            formatDateInput(start);

        $('sampai').value =
            formatDateInput(today);


    } else {

        $('dari').value = '';
        $('sampai').value = '';
    }


    state.from =
        $('dari').value;


    state.to =
        $('sampai').value;


    state.page = 1;


    loadHistory();
}


document
    .querySelectorAll(
        '#preset button'
    )
    .forEach(
        button => {

            button.addEventListener(
                'click',
                () => {

                    document
                        .querySelectorAll(
                            '#preset button'
                        )
                        .forEach(
                            item =>
                                item.classList
                                    .remove('aktif')
                        );


                    button
                        .classList
                        .add('aktif');


                    applyPreset(
                        button.dataset.p
                    );
                }
            );
        }
    );


/* TOMBOL FILTER */

$('btnTerapkan')
    .addEventListener(
        'click',
        () => {

            state.from =
                $('dari').value;

            state.to =
                $('sampai').value;

            state.page = 1;

            loadHistory();
        }
    );


$('btnReset')
    .addEventListener(
        'click',
        () => {

            document
                .querySelectorAll(
                    '#preset button'
                )
                .forEach(
                    item =>
                        item.classList
                            .remove('aktif')
                );


            const seven =
                document.querySelector(
                    '#preset button[data-p="7"]'
                );


            if (seven) {
                seven.classList.add(
                    'aktif'
                );
            }


            applyPreset('7');
        }
    );


/* PAGINATION */

$('btnSebelum')
    .addEventListener(
        'click',
        () => {

            if (state.page > 1) {

                state.page--;

                loadHistory();
            }
        }
    );


$('btnSelanjut')
    .addEventListener(
        'click',
        () => {

            if (
                state.page
                < state.totalPages
            ) {

                state.page++;

                loadHistory();
            }
        }
    );


/* START */

loadStatus();

/* default 7 hari */
applyPreset('7');


/* refresh status setiap 10 detik */
setInterval(
    loadStatus,
    10000
);

</script>

</body>
</html>