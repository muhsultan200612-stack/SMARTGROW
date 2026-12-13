<?php
declare(strict_types=1);
// Role publik PENGUNJUNG: tidak membuat session operator dan tidak menerima perintah.
const SG_VISITOR_ROLE = 'PENGUNJUNG';
const SG_VISITOR_ENABLED = true; // Ubah false setelah Expo bila perlu.
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' https://fonts.googleapis.com https://cdn.jsdelivr.net; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
if (!SG_VISITOR_ENABLED) { http_response_code(503); exit('Akses pengunjung sedang ditutup.'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { header('Allow: GET'); http_response_code(405); exit('Akses hanya baca.'); }
if (isset($_GET['data'])) {
    header('Content-Type: application/json; charset=utf-8');
    require_once __DIR__ . '/../includes/db.php';
    function readRows(PDO $pdo, string $sql, array $params): array {
        $q = $pdo->prepare($sql); $q->execute($params); return $q->fetchAll(PDO::FETCH_ASSOC);
    }
    function age(?string $dt): ?int {
        if (!$dt) return null;
        $t = strtotime($dt); if ($t === false) return null;
        $n = time()-$t; return $n < -10 ? null : max(0,$n);
    }
    function numericValue(mixed $v): ?float { return is_numeric($v) && is_finite((float)$v) ? (float)$v : null; }
    $pdo = null; $tx = false;
    try {
        date_default_timezone_set('Asia/Makassar');
        $pdo = db();
        // MySQL/MariaDB: menolak penulisan tabel permanen dalam transaksi ini.
        $pdo->exec('START TRANSACTION READ ONLY'); $tx = true;
        $d = readRows($pdo, 'SELECT id,mode,pump1_state,pump2_state,pump3_state,last_seen FROM devices WHERE device_code=? LIMIT 1', ['SG-001'])[0] ?? null;
        if (!$d) throw new RuntimeException('Device unavailable');
        $id = (int)$d['id'];
        $r = readRows($pdo, 'SELECT moisture_1,moisture_2,moisture_3,water_ph,water_tds,water_quality,recorded_at FROM sensor_readings WHERE device_id=? ORDER BY id DESC LIMIT 1', [$id])[0] ?? [];
        $w = readRows($pdo, 'SELECT weather_condition,is_raining,air_temperature,air_humidity,recorded_at FROM weather_readings WHERE device_id=? ORDER BY id DESC LIMIT 1', [$id])[0] ?? [];
        $p = readRows($pdo, 'SELECT p.position_no,p.plant_name,ps.moisture_min,ps.moisture_max,ip.prediction_status,ip.reason,ip.predicted_at FROM plants p LEFT JOIN plant_species ps ON ps.id=p.species_id LEFT JOIN irrigation_predictions ip ON ip.id=(SELECT i.id FROM irrigation_predictions i WHERE i.device_id=p.device_id AND i.plant_id=p.id ORDER BY i.id DESC LIMIT 1) WHERE p.device_id=? AND p.is_active=1 AND p.position_no BETWEEN 1 AND 3 ORDER BY p.position_no,p.id', [$id]);
        $h = readRows($pdo, 'SELECT moisture_1,moisture_2,moisture_3,water_ph,recorded_at FROM sensor_readings WHERE device_id=? ORDER BY id DESC LIMIT 30', [$id]);
        $completed = readRows($pdo, "SELECT pump_no,duration_sec,created_at,executed_at FROM pump_commands WHERE device_id=? AND source='AUTO' AND command='PUMP_ON' AND status='DONE' AND pump_no BETWEEN 1 AND 3 ORDER BY id DESC LIMIT 8", [$id]);
        $pdo->exec('ROLLBACK'); $tx=false;
        $sa=age($r['recorded_at']??null); $da=age($d['last_seen']??null); $wa=age($w['recorded_at']??null);
        $online=$da!==null && $da<=30; $fresh=$sa!==null && $sa<=60;
        $plants=[];
        foreach($p as $row){
            $n=(int)$row['position_no']; if(isset($plants[$n])) continue;
            $mo=numericValue($r['moisture_'.$n]??null); if($mo!==null && ($mo<0 || $mo>100)) $mo=null;
            $pa=age($row['predicted_at']??null);
            $plants[$n]=['position'=>$n,'name'=>(string)$row['plant_name'],'moisture'=>$mo,'min'=>numericValue($row['moisture_min']),'max'=>numericValue($row['moisture_max']),'prediction'=>$row['prediction_status'],'reason'=>$row['reason'],'predicted_at'=>$row['predicted_at'],'prediction_fresh'=>$pa!==null && $pa<=60 && $fresh && $online,'pump'=>$d['pump'.$n.'_state']];
        }
        $history=[]; foreach(array_reverse($h) as $x){ $history[]=['time'=>$x['recorded_at'],'ph'=>numericValue($x['water_ph']),'values'=>[numericValue($x['moisture_1']),numericValue($x['moisture_2']),numericValue($x['moisture_3'])]]; }
        echo json_encode(['ok'=>true,'role'=>SG_VISITOR_ROLE,'online'=>$online,'mode'=>$d['mode'],'sensor_fresh'=>$fresh,'sensor_time'=>$r['recorded_at']??null,'ph'=>numericValue($r['water_ph']??null),'tds'=>numericValue($r['water_tds']??null),'quality'=>$r['water_quality']??null,'weather'=>['condition'=>$w['weather_condition']??null,'temperature'=>numericValue($w['air_temperature']??null),'humidity'=>numericValue($w['air_humidity']??null),'time'=>$w['recorded_at']??null,'fresh'=>$wa!==null && $wa<=1800],'plants'=>array_values($plants),'history'=>$history,'completed_auto'=>$completed], JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
    } catch(Throwable $ex){ if($tx && $pdo){try{$pdo->exec('ROLLBACK');}catch(Throwable $ignored){}} error_log('SmartGrow visitor: '.$ex->getMessage()); http_response_code(503); echo '{"ok":false,"message":"Data belum tersedia."}'; }
    exit;
}
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#0b2418"><title>Dashboard Pengunjung — SMARTGROW</title>
<link rel="stylesheet" href="../assets/css/sidebar.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="visitor.css?v=5"><script src="visitor.js?v=4" defer></script></head>
<body><a class="skip" href="#dashboard">Lewati ke dashboard</a>
<aside class="sisi" id="sisi" aria-label="Menu pengunjung"><a class="merek" href="#dashboard"><i class="bi bi-flower2" aria-hidden="true"></i> SMARTGROW</a>
<nav class="sidebar-scroll-area" aria-label="Navigasi pengunjung">
<a class="menu aktif" href="#dashboard" aria-current="location"><i class="bi bi-speedometer2"></i>Dashboard</a>
<div class="grup">Monitoring</div>
<a class="menu" href="#air"><i class="bi bi-moisture"></i>Sensor</a>
<a class="menu" href="#grafik"><i class="bi bi-graph-up"></i>Grafik</a>
<a class="menu" href="#monitoring"><i class="bi bi-flower3"></i>Tanaman</a>
<div class="grup">Otomasi</div>
<a class="menu" href="#keputusan"><i class="bi bi-stars"></i>Prediksi Penyiraman</a>
<a class="menu" href="#pompa"><i class="bi bi-water"></i>Status Pompa</a>
<div class="grup">Sistem</div>
<a class="menu" href="#cuaca"><i class="bi bi-cloud-sun"></i>Cuaca</a>
<a class="menu" href="#riwayat"><i class="bi bi-clock-history"></i>Riwayat Penyiraman</a>
<a class="menu" href="#about"><i class="bi bi-info-circle"></i>Tentang SMARTGROW</a>
</nav><div class="sidebar-account"><div class="sidebar-login-label">Akses sebagai:</div><div class="sidebar-login-user"><span class="sidebar-login-avatar">P</span><div><div class="sidebar-login-name">Pengunjung</div><span class="sidebar-login-role"><i class="bi bi-eye"></i> Hanya melihat</span></div></div><a class="sidebar-login-logout" href="../login.php"><i class="bi bi-box-arrow-left"></i> Kembali ke Login</a></div></aside>
<button id="overlay" class="overlay" aria-label="Tutup navigasi" hidden></button>
<div class="isi"><header class="smart-topnav"><div class="smart-topnav-left"><button id="menuToggle" class="smart-menu-btn" type="button" aria-controls="sisi" aria-expanded="false" aria-label="Buka atau tutup menu"><i class="bi bi-list"></i><span class="menu-fallback">☰</span></button><div><div class="smart-topnav-title">Dashboard Pengunjung</div><div class="smart-topnav-subtitle">Monitoring tanaman dan penyiraman Kota Parepare</div></div></div><div class="smart-topnav-actions"><span id="connection" class="status-value">Menghubungkan…</span><span class="top-role"><span class="sidebar-login-avatar">P</span><span><b>Pengunjung</b><small>READ-ONLY</small></span></span></div></header>
<main class="halaman" id="dashboard">
<div class="page-intro"><div><h1>Dashboard SMARTGROW</h1><p class="sub">Selamat datang! Pantau kondisi tanaman dan penyiraman secara langsung.</p></div><div class="intro-meta"><span class="pill ok"><i class="bi bi-eye"></i> Akses Pengunjung</span><span id="updated" class="sub">Data —</span></div></div>
<div id="notice" class="notice" role="status" aria-live="polite">Memuat data dari SMARTGROW…</div>
<div class="sg-summary-grid" aria-label="Ringkasan monitoring">
<article class="ukur"><div class="nama"><i class="bi bi-moisture"></i>Rata-rata Kelembapan</div><strong id="avgMoisture">—</strong><p id="avgMoistureKet">Menunggu sensor</p></article>
<article class="ukur"><div class="nama"><i class="bi bi-droplet"></i>pH Air</div><strong id="ph">—</strong><p id="quality">—</p></article>
<article class="ukur"><div class="nama"><i class="bi bi-droplet-half"></i>TDS Air</div><strong id="tds">—</strong><p>Estimasi · belum terkalibrasi</p></article>
<article class="ukur"><div class="nama"><i class="bi bi-cloud-sun"></i>Cuaca</div><strong id="weather" class="medium">—</strong><p id="weatherExtra">—</p><p id="weatherTime">—</p></article>
<article class="ukur"><div class="nama"><i class="bi bi-water"></i>Pompa</div><strong id="pumpSummary">—</strong><p id="mode">Mode —</p></article></div>
<section id="monitoring" class="panel"><div class="sectionhead"><div><h2>Kelembapan Tanah 3 Tanaman</h2><p class="sub">Kondisi media tanam pada setiap pot</p></div><span class="pill na">Sensor T1–T3</span></div><div id="plants" class="grid three"><article class="placeholder">Memuat kondisi tanaman…</article></div></section>
<section id="air" class="panel"><div class="sectionhead"><div><h2>Monitoring Kualitas Air</h2><p class="sub">Kelayakan air menurut pengaturan sistem</p></div></div><div class="grid three"><article class="info-card"><div class="nama"><i class="bi bi-droplet"></i>pH Air</div><strong id="phDetail">—</strong><p>Batas mengikuti pengaturan sistem</p></article><article class="info-card"><div class="nama"><i class="bi bi-droplet-half"></i>TDS Estimasi</div><strong id="tdsDetail">—</strong><p>Belum terverifikasi kalibrasi</p></article><article class="info-card"><div class="nama"><i class="bi bi-shield-check"></i>Kelayakan Air</div><strong class="medium" id="qualityDetail">—</strong><p>Indikator operasional, bukan uji keamanan air</p></article></div></section>
<section id="keputusan" class="panel"><div class="sectionhead"><div><h2>Prediksi Penyiraman</h2><p class="sub">Keputusan terakhir sistem untuk setiap tanaman</p></div><span class="pill na">Hanya monitoring</span></div><div class="alur"><span>Kelembapan Tanah</span><span>Kelayakan Air</span><span>Cuaca Parepare</span><span>Prediksi</span><span>Pompa</span></div><div id="decisions" class="grid three"><article class="placeholder">Memuat keputusan sistem…</article></div><p class="sub">Prediksi bukan perintah langsung. Jadwal dan pengaman menentukan eksekusi.</p></section>
<section id="pompa" class="panel"><div class="sectionhead"><div><h2>Status Pompa</h2><p class="sub">Status ON/OFF yang dilaporkan ESP32</p></div><span class="pill na"><i class="bi bi-lock"></i> Kontrol tidak tersedia</span></div><div id="pumpCards" class="grid three"><article class="placeholder">Memuat status pompa…</article></div><p class="sub">Status berasal dari laporan perangkat, bukan sensor aliran.</p></section>
<section id="cuaca" class="panel"><div class="sectionhead"><div><h2>Cuaca Kota Parepare</h2><p class="sub" id="weatherDetailTime">Data terakhir tercatat</p></div><i class="bi bi-cloud-sun section-icon"></i></div><div class="grid three"><article class="info-card"><div class="nama">Kondisi Cuaca</div><strong id="weatherDetail" class="medium">—</strong></article><article class="info-card"><div class="nama">Suhu Udara</div><strong id="temperature">—</strong></article><article class="info-card"><div class="nama">Kelembapan Udara</div><strong id="humidity">—</strong></article></div></section>
<section id="grafik" class="graph-section" aria-labelledby="graph-title">
<div class="sectionhead graph-heading"><div><h2 id="graph-title">Grafik Kelembapan Tanah</h2><p class="sub">Perubahan kelembapan tanah pada 3 tanaman</p></div><span id="graphFresh" class="pill na">Menunggu data</span></div>
<div id="graphSummary" class="graph-sensor-grid" aria-label="Ringkasan sensor"><p class="sub">Memuat ringkasan…</p></div>
<article class="graph-card"><div class="graph-head"><div><h3>Grafik Kelembapan 3 Tanaman</h3><p class="sub" id="chartTime">Memuat pembacaan…</p></div><div class="graph-meta"><span class="pill ok"><i class="bi bi-check-circle"></i> Ideal 40–70%</span><span class="pill na"><i class="bi bi-eye"></i> Hanya baca</span></div></div>
<div id="graphMini" class="graph-mini-grid"></div>
<div class="graph-legend" aria-label="Pilih garis yang ditampilkan"><button type="button" data-series="0" aria-pressed="true" class="graph-legend-t1"><span></span>T1 · Tanaman 1</button><button type="button" data-series="1" aria-pressed="true" class="graph-legend-t2"><span></span>T2 · Tanaman 2</button><button type="button" data-series="2" aria-pressed="true" class="graph-legend-t3"><span></span>T3 · Tanaman 3</button></div>
<div class="graph-plot" id="graphPlot"><svg id="chart" role="img" aria-label="Grafik kelembapan T1 T2 T3, zona ideal 40 sampai 70 persen"></svg><div id="graphTooltip" class="graph-tooltip" hidden></div></div>
<div class="graph-inspect"><label for="graphPoint">Periksa pembacaan</label><input id="graphPoint" type="range" min="0" max="0" value="0" disabled><output id="graphPointValue" for="graphPoint">Belum ada data</output></div>
<p class="graph-footnote">Area hijau menunjukkan referensi umum 40–70% sesuai halaman Grafik asli, bukan ambang keputusan tiap tanaman. Sumbu X mengikuti urutan pembacaan (interval dapat berbeda).</p></article>
<article class="graph-card graph-table-card"><div class="graph-head"><div><h3>Data Kelembapan Terbaru</h3><p class="sub">Riwayat pembacaan yang digunakan pada grafik.</p></div><span class="pill na" id="graphCount">0 pembacaan</span></div><div class="graph-table-scroll"><table class="graph-table"><thead><tr><th>Waktu (WITA)</th><th>Tanaman 1</th><th>Tanaman 2</th><th>Tanaman 3</th><th>pH Air</th></tr></thead><tbody id="graphHistory"><tr><td colspan="5">Memuat riwayat…</td></tr></tbody></table></div></article>
</section>
<section id="riwayat" class="panel"><div class="sectionhead"><div><h2>Riwayat Penyiraman AUTO</h2><p class="sub">8 perintah terakhir yang dilaporkan selesai</p></div></div><div class="history-scroll"><table><thead><tr><th>Pompa</th><th>Durasi perintah</th><th>Status</th><th>Dilaporkan selesai (WITA)</th></tr></thead><tbody id="autoHistory"><tr><td colspan="4">Memuat riwayat…</td></tr></tbody></table></div><p class="sub">Status DONE adalah laporan perangkat, bukan pengukuran debit air.</p></section>
<section id="about" class="panel about sg-about" aria-labelledby="aboutTitle">
    <div class="sg-about-intro">
        <div class="sg-about-copy">
            <span class="sg-about-kicker"><i class="bi bi-flower2" aria-hidden="true"></i> SMART AGRICULTURE</span>
            <h2 id="aboutTitle">Tentang SMARTGROW</h2>
            <h3>Tanaman sehat, penyiraman lebih tepat.</h3>
            <p>SMARTGROW adalah sistem penyiraman tanaman berbasis Internet of Things (IoT) yang membantu memantau kondisi tanaman dan menentukan kebutuhan penyiraman secara otomatis.</p>
            <p>ESP32 membaca kelembapan tanah, pH, dan TDS. Sistem mempertimbangkan kualitas air, cuaca, serta jadwal sebelum mengirim perintah ke relay pompa. Hasil pemantauan ditampilkan melalui dashboard website.</p>
            <div class="sg-about-tech" aria-label="Teknologi utama"><span><i class="bi bi-cpu" aria-hidden="true"></i> ESP32</span><span><i class="bi bi-wifi" aria-hidden="true"></i> IoT</span><span><i class="bi bi-droplet" aria-hidden="true"></i> Sensor</span><span><i class="bi bi-window" aria-hidden="true"></i> Web Monitoring</span></div>
        </div>
        <figure class="sg-about-figure">
            <img src="../assets/images/smartgarden-hero.png" alt="Ilustrasi tanaman, sensor, dan instalasi irigasi SMARTGROW" loading="lazy">
            <figcaption><span class="sg-about-photo-mark"><i class="bi bi-flower2" aria-hidden="true"></i> SMARTGROW</span><span>Ilustrasi sistem irigasi cerdas</span></figcaption>
        </figure>
    </div>
    <div class="sg-about-process">
        <div class="sg-about-process-head"><div><h3>Cara kerja sistem</h3><p>Alur dari pembacaan sensor hingga pemantauan hasil penyiraman.</p></div><span class="sg-about-process-label">5 tahapan</span></div>
        <ol class="sg-about-steps">
            <li class="sg-about-step"><div class="sg-about-step-top"><span class="sg-about-step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v3m0 12v3M3 12h3m12 0h3M5.6 5.6l2.1 2.1m8.6 8.6 2.1 2.1M18.4 5.6l-2.1 2.1m-8.6 8.6-2.1 2.1M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8Z"/></svg></span><span class="sg-about-step-no">01</span></div><h4>SENSE</h4><span class="sg-about-step-sub">Mendeteksi</span><p>Membaca kelembapan tanah, pH, dan TDS.</p></li>
            <li class="sg-about-step"><div class="sg-about-step-top"><span class="sg-about-step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3v3m8-3v3M8 18v3m8-3v3M3 8h3m-3 8h3m12-8h3m-3 8h3M6 6h12v12H6zM9 9h6v6H9z"/></svg></span><span class="sg-about-step-no">02</span></div><h4>PROCESS</h4><span class="sg-about-step-sub">Mengolah</span><p>Menyaring dan mengolah data sensor.</p></li>
            <li class="sg-about-step"><div class="sg-about-step-top"><span class="sg-about-step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 21 12 12 21 3 12 12 3ZM9 12l2 2 4-4"/></svg></span><span class="sg-about-step-no">03</span></div><h4>DECIDE</h4><span class="sg-about-step-sub">Memutuskan</span><p>Menentukan penyiraman berdasarkan kondisi dan jadwal.</p></li>
            <li class="sg-about-step"><div class="sg-about-step-top"><span class="sg-about-step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c-3 5-7 8.5-7 12a7 7 0 0 0 14 0c0-3.5-4-7-7-12ZM8 15a4 4 0 0 0 4 4"/></svg></span><span class="sg-about-step-no">04</span></div><h4>ACT</h4><span class="sg-about-step-sub">Bertindak</span><p>Mengaktifkan atau mematikan relay pompa.</p></li>
            <li class="sg-about-step"><div class="sg-about-step-top"><span class="sg-about-step-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h18v13H3zM8 21h8m-4-4v4M6 13l4-4 3 2 5-4"/></svg></span><span class="sg-about-step-no">05</span></div><h4>MONITOR</h4><span class="sg-about-step-sub">Memantau</span><p>Menampilkan data dan status pompa pada website.</p></li>
        </ol>
    </div>
    <div class="sg-about-access"><i class="bi bi-shield-check" aria-hidden="true"></i><div><b>Akses Pengunjung · Read-only</b><p>Pengunjung dapat memantau data. Kontrol perangkat hanya tersedia untuk akun yang berwenang.</p></div></div>
</section>
<footer>SMARTGROW · Dashboard Pengunjung <span>Data diperbarui setiap 8 detik selama halaman aktif.</span></footer>
</main></div></body></html>
