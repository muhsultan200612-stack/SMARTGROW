<?php
// Halaman diagnostik. Hanya pengguna yang login dapat membukanya.
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/db.php';
$pdo = db();
$stmt = $pdo->prepare('SELECT sr.id, sr.device_id, sr.recorded_at, sr.raw_t1, sr.raw_t2, sr.raw_t3, sr.moisture_1, sr.moisture_2, sr.moisture_3, sr.sensor_ok FROM sensor_readings sr JOIN devices d ON d.id = sr.device_id WHERE d.device_code = ? ORDER BY sr.id DESC LIMIT 1');
$stmt->execute(['SG-001']);
$d = $stmt->fetch();
$age = $d ? (time() - strtotime((string)$d['recorded_at'])) : null;
$fresh = $age !== null && $age >= -10 && $age <= 60;
function fmtRaw($v): string { return $v === null ? 'N/A' : (string)(int)$v; }
function fmtPercent($v): string { return $v === null ? 'N/A' : number_format((float)$v, 1, ',', '.') . '%'; }
function esc($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta http-equiv="refresh" content="5"><title>RAW Moisture - SmartGrow</title>
<style>body{font-family:system-ui,Arial,sans-serif;background:#f4f8f3;color:#173a27;margin:0;padding:24px}main{max-width:980px;margin:auto}h1{font-size:26px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px}.card{background:white;border:1px solid #d8e8da;border-radius:14px;padding:20px}.raw{font-size:39px;font-weight:800}.muted{color:#68786e;font-size:13px}.warn{color:#a53e2d;font-weight:650}.ok{color:#176d40;font-weight:650}a{color:#126333}table{border-collapse:collapse}td{padding:4px 10px 4px 0}</style>
</head><body><main>
<p><a href="dashboard.php">← Kembali ke Dashboard</a></p>
<h1>Monitoring RAW Moisture 🌱</h1>
<p>Menampilkan pembacaan ADC T1, T2, T3 tanpa mengharuskan kalibrasi. Halaman diperbarui setiap 5 detik.</p>
<?php if (!$d): ?><p class="warn">Belum ada pembacaan sensor dalam database.</p>
<?php else: ?>
<p class="<?= $fresh ? 'ok' : 'warn' ?>"><?= $fresh ? 'Data terbaru diterima' : 'Data lama / ESP32 belum mengirim data baru' ?> · ID <?= (int)$d['id'] ?> · <?= esc($d['recorded_at']) ?> WITA</p>
<div class="grid">
<?php foreach ([1=>'Kangkung',2=>'Cabai',3=>'Sawi hijau'] as $n=>$plant):
$raw=$d['raw_t'.$n]; $pct=$d['moisture_'.$n];
$edge=$raw!==null && ((int)$raw<=20 || (int)$raw>=4075);
?>
<section class="card"><h2>T<?= $n ?> · <?= esc($plant) ?></h2>
<div class="raw"><?= fmtRaw($raw) ?></div><p class="muted">Nilai RAW ADC (0–4095)</p>
<p class="<?= $edge ? 'warn' : 'muted' ?>"><?= $raw===null?'RAW belum dikirim oleh firmware':($edge?'RAW di batas ADC, periksa sinyal/wiring':'Sinyal ADC terbaca') ?></p>
<p>Persentase firmware: <b><?= fmtPercent($pct) ?></b></p><p class="muted">Persentase belum terkalibrasi. Jangan gunakan untuk penyiraman otomatis.</p></section>
<?php endforeach; ?></div>
<p class="muted">Status sensor global firmware: <?= (int)$d['sensor_ok']===1?'OK':'Belum diverifikasi / bermasalah' ?>. Ketika RAW mentok, pemeriksaan VCC, GND, dan AO masih diperlukan. Jangan masukkan lebih dari 3,3V ke GPIO ESP32.</p>
<?php endif; ?>
</main></body></html>
