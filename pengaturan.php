<?php
/**
 * SmartGrow - Pengaturan Sistem
 * Referensi UI: SIDORAH pengaturan.php
 * Akses: SUPERADMIN only
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$user = require_superadmin();
$pdo  = db();

function setting_log(
    ?int $userId,
    string $action,
    string $detail,
    string $status = 'sukses',
    mixed $data = null
): void {
    if (!function_exists('log_activity')) {
        return;
    }

    try {
        log_activity(
            $userId,
            $action,
            $detail,
            'pengaturan',
            $status,
            $data
        );
    } catch (Throwable $e) {
        try {
            log_activity(
                $userId,
                $action,
                $detail
            );
        } catch (Throwable $ignored) {
        }
    }
}

$userId =
    (int)($user['id'] ?? 0);

$message = '';
$messageType = '';
$activeTab =
    trim(
        (string)(
            $_GET['tab']
            ?? 'garden'
        )
    );

if (
    !in_array(
        $activeTab,
        ['garden', 'irrigation', 'system'],
        true
    )
) {
    $activeTab = 'garden';
}

/*
|--------------------------------------------------------------------------
| Device utama
|--------------------------------------------------------------------------
*/

$deviceStmt = $pdo->prepare("
    SELECT
        id,
        device_code,
        device_name,
        mode,
        pump_state,
        is_online,
        last_seen,
        created_at
    FROM devices
    WHERE device_code = ?
    LIMIT 1
");

$deviceStmt->execute(['SG-001']);

$device =
    $deviceStmt->fetch(PDO::FETCH_ASSOC);

if (!$device) {
    http_response_code(404);
    exit('Device SG-001 tidak ditemukan.');
}

$deviceId =
    (int)$device['id'];


/*
|--------------------------------------------------------------------------
| Pastikan system_settings tersedia
|--------------------------------------------------------------------------
*/

$settingStmt = $pdo->prepare("
    SELECT
        id,
        device_id,
        rain_detection_enabled,
        prediction_enabled,
        auto_irrigation_enabled,
        default_watering_duration_sec,
        updated_at
    FROM system_settings
    WHERE device_id = ?
    LIMIT 1
");

$settingStmt->execute([$deviceId]);

$settings =
    $settingStmt->fetch(PDO::FETCH_ASSOC);

if (!$settings) {

    $insert =
        $pdo->prepare("
            INSERT INTO system_settings (
                device_id,
                rain_detection_enabled,
                prediction_enabled,
                auto_irrigation_enabled,
                default_watering_duration_sec
            )
            VALUES (?, 1, 1, 1, 10)
        ");

    $insert->execute([$deviceId]);

    $settingStmt->execute([$deviceId]);

    $settings =
        $settingStmt->fetch(PDO::FETCH_ASSOC);
}


/*
|--------------------------------------------------------------------------
| Simpan pengaturan
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $action =
        trim(
            (string)(
                $_POST['action']
                ?? ''
            )
        );

    try {

        if ($action === 'save_garden') {

            $activeTab = 'garden';

            $deviceName =
                trim(
                    (string)(
                        $_POST['device_name']
                        ?? ''
                    )
                );

            if ($deviceName === '') {
                throw new RuntimeException(
                    'Nama Sistem / Smart Garden wajib diisi.'
                );
            }

            if (strlen($deviceName) > 100) {
                throw new RuntimeException(
                    'Nama Sistem / Smart Garden maksimal 100 karakter.'
                );
            }

            $before = [
                'device_name' =>
                    $device['device_name']
            ];

            $stmt =
                $pdo->prepare("
                    UPDATE devices
                    SET device_name = ?
                    WHERE id = ?
                ");

            $stmt->execute([
                $deviceName,
                $deviceId
            ]);

            setting_log(
                $userId,
                'UPDATE_PENGATURAN',
                'Memperbarui informasi Smart Garden.',
                'sukses',
                [
                    'sebelum' => $before,
                    'sesudah' => [
                        'device_name' =>
                            $deviceName
                    ]
                ]
            );

            $message =
                'Informasi Smart Garden berhasil diperbarui.';

            $messageType =
                'success';
        }

        elseif ($action === 'save_irrigation') {

            $activeTab = 'irrigation';

            $rainEnabled =
                isset(
                    $_POST['rain_detection_enabled']
                )
                    ? 1
                    : 0;

            $predictionEnabled =
                isset(
                    $_POST['prediction_enabled']
                )
                    ? 1
                    : 0;

            $autoEnabled =
                isset(
                    $_POST['auto_irrigation_enabled']
                )
                    ? 1
                    : 0;

            $duration =
                (int)(
                    $_POST['default_watering_duration_sec']
                    ?? 10
                );

            if ($duration < 1 || $duration > 3600) {
                throw new RuntimeException(
                    'Durasi penyiraman harus antara 1 sampai 3600 detik.'
                );
            }

            $before = [
                'rain_detection_enabled' =>
                    (int)$settings['rain_detection_enabled'],
                'prediction_enabled' =>
                    (int)$settings['prediction_enabled'],
                'auto_irrigation_enabled' =>
                    (int)$settings['auto_irrigation_enabled'],
                'default_watering_duration_sec' =>
                    (int)$settings['default_watering_duration_sec']
            ];

            $stmt =
                $pdo->prepare("
                    UPDATE system_settings
                    SET
                        rain_detection_enabled = ?,
                        prediction_enabled = ?,
                        auto_irrigation_enabled = ?,
                        default_watering_duration_sec = ?
                    WHERE device_id = ?
                ");

            $stmt->execute([
                $rainEnabled,
                $predictionEnabled,
                $autoEnabled,
                $duration,
                $deviceId
            ]);

            setting_log(
                $userId,
                'UPDATE_ATURAN_PENYIRAMAN',
                'Memperbarui aturan penyiraman SmartGrow.',
                'sukses',
                [
                    'sebelum' => $before,
                    'sesudah' => [
                        'rain_detection_enabled' =>
                            $rainEnabled,
                        'prediction_enabled' =>
                            $predictionEnabled,
                        'auto_irrigation_enabled' =>
                            $autoEnabled,
                        'default_watering_duration_sec' =>
                            $duration
                    ]
                ]
            );

            $message =
                'Aturan penyiraman berhasil diperbarui.';

            $messageType =
                'success';
        }

    } catch (Throwable $e) {

        $message =
            $e->getMessage();

        $messageType =
            'danger';

        setting_log(
            $userId,
            'UPDATE_PENGATURAN',
            'Gagal memperbarui pengaturan: '
            . $e->getMessage(),
            'gagal'
        );
    }


    /*
     * Refresh data setelah POST
     */

    $deviceStmt->execute(['SG-001']);

    $device =
        $deviceStmt->fetch(PDO::FETCH_ASSOC);

    $settingStmt->execute([$deviceId]);

    $settings =
        $settingStmt->fetch(PDO::FETCH_ASSOC);
}


/*
|--------------------------------------------------------------------------
| Informasi sistem
|--------------------------------------------------------------------------
*/

$totalUsers =
    (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM users
        ")
        ->fetchColumn();

$totalPlants =
    (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM plants
            WHERE is_active = 1
        ")
        ->fetchColumn();

$totalReadings =
    (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM sensor_readings
        ")
        ->fetchColumn();

$totalPredictions =
    (int)$pdo
        ->query("
            SELECT COUNT(*)
            FROM irrigation_predictions
        ")
        ->fetchColumn();

$dbSize = null;

try {

    $stmt =
        $pdo->query("
            SELECT
                ROUND(
                    SUM(
                        data_length
                        + index_length
                    )
                    / 1024
                    / 1024,
                    2
                )
            FROM information_schema.tables
            WHERE table_schema = DATABASE()
        ");

    $dbSize =
        $stmt->fetchColumn();

} catch (Throwable $e) {
}

$isOnline = false;

if (!empty($device['last_seen'])) {

    $lastSeenTimestamp =
        strtotime(
            (string)$device['last_seen']
        );

    if ($lastSeenTimestamp !== false) {
        $isOnline =
            (time() - $lastSeenTimestamp)
            <= 30;
    }
}

$activePage = 'pengaturan';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengaturan Sistem — SmartGrow</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/sidebar.css">

<style>
:root{
    --green-950:#0b2418;
    --green-800:#174b2d;
    --green-700:#237640;
    --green-600:#2d8a4e;
    --green-100:#e8f5ec;
    --surface:#fff;
    --body:#f4f7f5;
    --line:#e1e9e3;
    --text:#173326;
    --muted:#75837b;
}
*{box-sizing:border-box}
body{
    margin:0;
    background:var(--body);
    color:var(--text);
    font-family:'Plus Jakarta Sans',sans-serif;
}
.isi{
    min-height:100vh;
    margin-left:248px;
}
.settings-page{
    padding:22px 24px 36px;
}
.page-heading{
    margin-bottom:15px;
}
.page-heading h1{
    margin:0;
    font-size:24px;
    font-weight:800;
}
.breadcrumb-sg{
    margin-top:7px;
    display:flex;
    align-items:center;
    gap:7px;
    color:#859188;
    font-size:11px;
}
.breadcrumb-sg a{
    color:var(--green-600);
    text-decoration:none;
    font-weight:700;
}
.settings-tabs{
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:8px;
    margin-bottom:18px;
}
.settings-tab{
    padding:10px 12px;
    border-radius:10px;
    color:#75837b;
    text-decoration:none;
    font-size:11px;
    font-weight:800;
}
.settings-tab:hover{
    background:#f0f6f2;
    color:var(--green-700);
}
.settings-tab.active{
    background:#e8f5ec;
    color:var(--green-700);
}
.setting-card{
    max-width:760px;
    padding:22px;
    background:#fff;
    border:1px solid var(--line);
    border-radius:17px;
    box-shadow:0 8px 26px rgba(18,48,30,.055);
}
.setting-head{
    display:flex;
    align-items:center;
    gap:12px;
    margin-bottom:21px;
}
.setting-icon{
    width:42px;
    height:42px;
    flex:0 0 42px;
    border-radius:12px;
    display:grid;
    place-items:center;
    background:#e9f5ec;
    color:var(--green-700);
    font-size:18px;
}
.setting-head h2{
    margin:0;
    font-size:14px;
    font-weight:800;
}
.setting-head p{
    margin:4px 0 0;
    color:var(--muted);
    font-size:9px;
}
.form-label{
    color:#3a4e42;
    font-size:10px;
    font-weight:800;
}
.form-control{
    min-height:42px;
    border-radius:9px;
    border-color:#d7e1da;
    font-size:11px;
}
.form-control:focus{
    border-color:#66aa7c;
    box-shadow:0 0 0 .2rem rgba(45,138,78,.1);
}
.form-control[readonly]{
    background:#f0f3f1;
    color:#69786f;
}
.form-text{
    color:#89958e;
    font-size:9px;
}
.switch-row{
    min-height:60px;
    padding:11px 13px;
    border:1px solid #e3eae5;
    border-radius:12px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:14px;
}
.switch-copy strong{
    display:block;
    font-size:10px;
}
.switch-copy span{
    display:block;
    margin-top:3px;
    color:#819088;
    font-size:9px;
}
.form-check-input{
    width:2.5em!important;
    height:1.3em!important;
    cursor:pointer;
}
.form-check-input:checked{
    background-color:var(--green-600);
    border-color:var(--green-600);
}
.btn-save{
    min-height:40px;
    border:0;
    border-radius:9px;
    padding:0 15px;
    background:var(--green-600);
    color:#fff;
    font-size:10px;
    font-weight:800;
}
.btn-save:hover{
    background:var(--green-700);
}
.info-note{
    padding:11px 13px;
    border-radius:11px;
    background:#e8f6fb;
    color:#356979;
    font-size:9px;
}
.system-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:13px;
}
.system-box{
    min-height:82px;
    padding:14px;
    border-radius:12px;
    background:#f6f8f7;
}
.system-box span{
    display:block;
    color:#7d8a83;
    font-size:9px;
}
.system-box strong{
    display:block;
    margin-top:6px;
    color:#1b3326;
    font-size:12px;
    font-weight:800;
}
.status-dot{
    display:inline-flex;
    align-items:center;
    gap:5px;
}
.status-dot::before{
    content:"";
    width:7px;
    height:7px;
    border-radius:50%;
    background:#c94b44;
}
.status-dot.online::before{
    background:#2d8a4e;
}
.alert{
    border:0;
    border-radius:11px;
    font-size:10px;
}
@media(max-width:991px){
    .isi{margin-left:0}
    .settings-page{padding:16px}
}
@media(max-width:620px){
    .system-grid{grid-template-columns:1fr}
}
</style>
</head>

<body>

<?php require __DIR__ . '/includes/sidebar.php'; ?>

<main class="isi">

<?php
$topNavTitle = 'Pengaturan Sistem';
$topNavSubtitle = 'Konfigurasi Smart Garden dan aturan penyiraman';
require __DIR__ . '/includes/topnav.php';
?>

<div class="settings-page">

    <div class="page-heading">

        <h1>
            <i class="bi bi-gear-fill me-2"></i>
            Pengaturan Sistem
        </h1>

        <div class="breadcrumb-sg">
            <a href="dashboard.php">
                Dashboard
            </a>
            <i class="bi bi-chevron-right"></i>
            <span>Pengaturan</span>
        </div>

    </div>


    <?php if ($message !== ''): ?>

        <div class="alert alert-<?= e($messageType) ?>">
            <i class="bi <?= $messageType === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?> me-1"></i>
            <?= e($message) ?>
        </div>

    <?php endif; ?>


    <nav class="settings-tabs">

        <a
            class="settings-tab <?= $activeTab === 'garden' ? 'active' : '' ?>"
            href="pengaturan.php?tab=garden">

            <i class="bi bi-flower1 me-1"></i>
            Smart Garden

        </a>


        <a
            class="settings-tab <?= $activeTab === 'irrigation' ? 'active' : '' ?>"
            href="pengaturan.php?tab=irrigation">

            <i class="bi bi-droplet-half me-1"></i>
            Aturan Penyiraman

        </a>


        <a
            class="settings-tab <?= $activeTab === 'system' ? 'active' : '' ?>"
            href="pengaturan.php?tab=system">

            <i class="bi bi-cpu-fill me-1"></i>
            Info Sistem

        </a>

    </nav>


    <?php if ($activeTab === 'garden'): ?>

        <section class="setting-card">

            <div class="setting-head">

                <div class="setting-icon">
                    <i class="bi bi-flower1"></i>
                </div>

                <div>
                    <h2>Informasi Smart Garden</h2>
                    <p>Atur nama sistem yang tampil sebagai identitas utama Smart Garden.</p>
                </div>

            </div>


            <form method="post">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>">

                <input
                    type="hidden"
                    name="action"
                    value="save_garden">


                <div class="row g-3">

                    <div class="col-md-6">

                        <label class="form-label">
                            Nama Sistem / Smart Garden *
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            name="device_name"
                            maxlength="100"
                            required
                            value="<?= e($device['device_name']) ?>">

                        <div class="form-text">
                            Nama ini digunakan sebagai brand utama di sidebar.
                            Contoh: jika diubah menjadi <strong>Kebun Sultan</strong>,
                            tulisan <strong>SmartGrow</strong> di sidebar akan ikut berubah.
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Kode Device
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            readonly
                            value="<?= e($device['device_code']) ?>">

                        <div class="form-text">
                            Kode device digunakan oleh ESP32 dan tidak diubah dari halaman ini.
                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Lokasi Cuaca
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            readonly
                            value="Parepare, Sulawesi Selatan">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Mode Perangkat Saat Ini
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            readonly
                            value="<?= e($device['mode']) ?>">

                    </div>


                    <div class="col-12 mt-4">

                        <button
                            type="submit"
                            class="btn-save">

                            <i class="bi bi-save me-1"></i>
                            Simpan Informasi Smart Garden

                        </button>

                    </div>

                </div>

            </form>

        </section>


    <?php elseif ($activeTab === 'irrigation'): ?>

        <section class="setting-card">

            <div class="setting-head">

                <div class="setting-icon">
                    <i class="bi bi-droplet-fill"></i>
                </div>

                <div>
                    <h2>Aturan Penyiraman</h2>
                    <p>Pengaturan fitur otomatis yang digunakan SmartGrow.</p>
                </div>

            </div>


            <form method="post">

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>">

                <input
                    type="hidden"
                    name="action"
                    value="save_irrigation">


                <div class="row g-3">

                    <div class="col-12">

                        <div class="switch-row">

                            <div class="switch-copy">
                                <strong>Deteksi Hujan</strong>
                                <span>
                                    Pertimbangkan kondisi hujan dalam keputusan penyiraman.
                                </span>
                            </div>

                            <div class="form-check form-switch m-0">

                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="rain_detection_enabled"
                                    value="1"
                                    <?= (int)$settings['rain_detection_enabled'] === 1 ? 'checked' : '' ?>>

                            </div>

                        </div>

                    </div>


                    <div class="col-12">

                        <div class="switch-row">

                            <div class="switch-copy">
                                <strong>Prediksi Penyiraman</strong>
                                <span>
                                    Aktifkan proses keputusan penyiraman berdasarkan data sensor.
                                </span>
                            </div>

                            <div class="form-check form-switch m-0">

                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="prediction_enabled"
                                    value="1"
                                    <?= (int)$settings['prediction_enabled'] === 1 ? 'checked' : '' ?>>

                            </div>

                        </div>

                    </div>


                    <div class="col-12">

                        <div class="switch-row">

                            <div class="switch-copy">
                                <strong>Penyiraman Otomatis</strong>
                                <span>
                                    Izinkan sistem membuat command pompa otomatis saat kondisi memenuhi aturan.
                                </span>
                            </div>

                            <div class="form-check form-switch m-0">

                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    name="auto_irrigation_enabled"
                                    value="1"
                                    <?= (int)$settings['auto_irrigation_enabled'] === 1 ? 'checked' : '' ?>>

                            </div>

                        </div>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Durasi Penyiraman Default (detik)
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            name="default_watering_duration_sec"
                            min="1"
                            max="3600"
                            required
                            value="<?= (int)$settings['default_watering_duration_sec'] ?>">

                    </div>


                    <div class="col-12">

                        <div class="info-note">
                            <i class="bi bi-info-circle me-1"></i>
                            Rentang ideal kelembapan dan pH tetap mengikuti data masing-masing jenis tanaman pada tabel plant_species.
                        </div>

                    </div>


                    <div class="col-12 mt-2">

                        <button
                            type="submit"
                            class="btn-save">

                            <i class="bi bi-save me-1"></i>
                            Simpan Aturan Penyiraman

                        </button>

                    </div>

                </div>

            </form>

        </section>


    <?php else: ?>

        <section class="setting-card">

            <div class="setting-head">

                <div class="setting-icon">
                    <i class="bi bi-cpu-fill"></i>
                </div>

                <div>
                    <h2>Informasi Sistem</h2>
                    <p>Detail server, database, akun, tanaman, dan perangkat.</p>
                </div>

            </div>


            <div class="system-grid">

                <div class="system-box">
                    <span>Versi PHP</span>
                    <strong>
                        <?= e(PHP_VERSION) ?>
                    </strong>
                </div>


                <div class="system-box">
                    <span>Database</span>
                    <strong>
                        MySQL / MariaDB
                    </strong>
                </div>


                <div class="system-box">
                    <span>Ukuran Database</span>
                    <strong>
                        <?= $dbSize !== null
                            ? e(number_format((float)$dbSize, 2, ',', '.')) . ' MB'
                            : '-' ?>
                    </strong>
                </div>


                <div class="system-box">
                    <span>Total Akun Pengguna</span>
                    <strong>
                        <?= number_format($totalUsers) ?> akun
                    </strong>
                </div>


                <div class="system-box">
                    <span>Tanaman Aktif</span>
                    <strong>
                        <?= number_format($totalPlants) ?> tanaman
                    </strong>
                </div>


                <div class="system-box">
                    <span>Total Pembacaan Sensor</span>
                    <strong>
                        <?= number_format($totalReadings) ?> record
                    </strong>
                </div>


                <div class="system-box">
                    <span>Total Prediksi</span>
                    <strong>
                        <?= number_format($totalPredictions) ?> record
                    </strong>
                </div>


                <div class="system-box">
                    <span>Device</span>
                    <strong>
                        <?= e($device['device_code']) ?>
                        ·
                        <?= e($device['device_name']) ?>
                    </strong>
                </div>


                <div class="system-box">
                    <span>Status ESP32</span>
                    <strong class="status-dot <?= $isOnline ? 'online' : '' ?>">
                        <?= $isOnline ? 'Online' : 'Offline' ?>
                    </strong>
                </div>


                <div class="system-box">
                    <span>Pompa / Mode</span>
                    <strong>
                        <?= e($device['pump_state']) ?>
                        /
                        <?= e($device['mode']) ?>
                    </strong>
                </div>


                <div class="system-box">
                    <span>Server Time</span>
                    <strong>
                        <?= e(date('d/m/Y H:i:s')) ?>
                    </strong>
                </div>


                <div class="system-box">
                    <span>Aplikasi</span>
                    <strong>
                        SmartGrow v1.0
                    </strong>
                </div>

            </div>

        </section>

    <?php endif; ?>

</div>

</main>

</body>
</html>
