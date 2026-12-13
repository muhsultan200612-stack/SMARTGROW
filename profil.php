<?php
/**
 * SmartGrow - Profil Saya
 * Referensi UI: SIDORAH profil.php
 * Akses: SUPERADMIN + PETUGAS
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$user = require_operator();
$pdo  = db();

$userId = (int)($user['id'] ?? 0);

function profile_role(mixed $role): string
{
    if (function_exists('normalize_role')) {
        return normalize_role($role);
    }

    $role = strtoupper(trim((string)$role));

    return match ($role) {
        'ADMIN' => 'SUPERADMIN',
        'USER'  => 'PETUGAS',
        default => $role
    };
}

function profile_log(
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
            'profil',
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

function profile_user(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("
        SELECT
            id,
            username,
            email,
            password_hash,
            full_name,
            role,
            created_at
        FROM users
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([$id]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

$dbUser = profile_user($pdo, $userId);

if (!$dbUser) {
    http_response_code(404);
    exit('Akun tidak ditemukan.');
}

$message = '';
$messageType = '';
$activeTab = 'profil';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $action = trim((string)($_POST['action'] ?? ''));

    try {

        if ($action === 'update_profile') {

            $activeTab = 'profil';

            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));

            if ($fullName === '') {
                throw new RuntimeException(
                    'Nama lengkap wajib diisi.'
                );
            }

            if (
                strlen($username) < 3
                || strlen($username) > 50
            ) {
                throw new RuntimeException(
                    'Username harus 3 sampai 50 karakter.'
                );
            }

            $check = $pdo->prepare("
                SELECT id
                FROM users
                WHERE username = ?
                  AND id <> ?
                LIMIT 1
            ");

            $check->execute([
                $username,
                $userId
            ]);

            if ($check->fetch()) {
                throw new RuntimeException(
                    'Username sudah digunakan akun lain.'
                );
            }

            $before = [
                'full_name' => $dbUser['full_name'],
                'username' => $dbUser['username']
            ];

            $stmt = $pdo->prepare("
                UPDATE users
                SET
                    full_name = ?,
                    username = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $fullName,
                $username,
                $userId
            ]);

            if (
                isset($_SESSION['user'])
                && is_array($_SESSION['user'])
            ) {
                $_SESSION['user']['full_name'] = $fullName;
                $_SESSION['user']['username'] = $username;
            }

            $_SESSION['full_name'] = $fullName;
            $_SESSION['username'] = $username;

            profile_log(
                $userId,
                'UPDATE_PROFIL',
                'Memperbarui profil sendiri.',
                'sukses',
                [
                    'sebelum' => $before,
                    'sesudah' => [
                        'full_name' => $fullName,
                        'username' => $username
                    ]
                ]
            );

            $message =
                'Profil berhasil diperbarui.';

            $messageType = 'success';

            $dbUser =
                profile_user(
                    $pdo,
                    $userId
                ) ?? $dbUser;
        }

        elseif ($action === 'change_password') {

            $activeTab = 'password';

            $currentPassword =
                (string)(
                    $_POST['current_password']
                    ?? ''
                );

            $newPassword =
                (string)(
                    $_POST['new_password']
                    ?? ''
                );

            $confirmation =
                (string)(
                    $_POST['password_confirmation']
                    ?? ''
                );

            if (
                !password_verify(
                    $currentPassword,
                    (string)$dbUser['password_hash']
                )
            ) {
                profile_log(
                    $userId,
                    'GANTI_PASSWORD',
                    'Gagal mengganti password: password lama salah.',
                    'gagal'
                );

                throw new RuntimeException(
                    'Password lama tidak sesuai.'
                );
            }

            if (strlen($newPassword) < 8) {
                throw new RuntimeException(
                    'Password baru minimal 8 karakter.'
                );
            }

            if ($newPassword !== $confirmation) {
                throw new RuntimeException(
                    'Konfirmasi password baru tidak sama.'
                );
            }

            if (
                password_verify(
                    $newPassword,
                    (string)$dbUser['password_hash']
                )
            ) {
                throw new RuntimeException(
                    'Password baru harus berbeda dari password lama.'
                );
            }

            $stmt = $pdo->prepare("
                UPDATE users
                SET password_hash = ?
                WHERE id = ?
            ");

            $stmt->execute([
                password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                ),
                $userId
            ]);

            profile_log(
                $userId,
                'GANTI_PASSWORD',
                'Berhasil mengganti password sendiri.',
                'sukses'
            );

            $message =
                'Password berhasil diubah.';

            $messageType = 'success';

            $dbUser =
                profile_user(
                    $pdo,
                    $userId
                ) ?? $dbUser;
        }

    } catch (Throwable $e) {

        $message =
            $e->getMessage();

        $messageType =
            'danger';
    }
}

/*
 * Login terakhir diambil dari activity_logs.
 * Ambil login sebelum login saat ini bila tersedia.
 */
$lastLogin = null;

try {

    $stmt = $pdo->prepare("
        SELECT created_at
        FROM activity_logs
        WHERE user_id = ?
          AND action = 'LOGIN'
        ORDER BY created_at DESC, id DESC
        LIMIT 1
    ");

    $stmt->execute([$userId]);

    $lastLogin =
        $stmt->fetchColumn()
        ?: null;

} catch (Throwable $e) {
}

$displayName =
    trim(
        (string)(
            $dbUser['full_name']
            ?: $dbUser['username']
        )
    );

$initial =
    strtoupper(
        substr(
            $displayName !== ''
                ? $displayName
                : 'U',
            0,
            1
        )
    );

$role =
    profile_role(
        $dbUser['role']
        ?? ''
    );

$activePage = 'profil';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Profil Saya — SmartGrow</title>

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
    --line:#e0e8e2;
    --text:#173326;
    --muted:#76837c;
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
.profile-page{
    padding:22px 24px 36px;
}
.page-heading{
    margin-bottom:18px;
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
    font-size:11px;
    color:#849087;
}
.breadcrumb-sg a{
    color:var(--green-600);
    text-decoration:none;
    font-weight:700;
}
.profile-grid{
    display:grid;
    grid-template-columns:minmax(280px,370px) minmax(0,1fr);
    gap:22px;
    align-items:start;
}
.card-sg{
    background:#fff;
    border:1px solid var(--line);
    border-radius:17px;
    box-shadow:0 8px 26px rgba(18,48,30,.055);
}
.identity-card{
    padding:24px;
    text-align:center;
}
.avatar-xl{
    width:82px;
    height:82px;
    margin:0 auto 14px;
    border-radius:50%;
    display:grid;
    place-items:center;
    background:linear-gradient(145deg,#35a45b,#237640);
    color:#fff;
    font-size:27px;
    font-weight:800;
    box-shadow:0 0 0 7px rgba(45,138,78,.08);
}
.identity-card h2{
    margin:0;
    font-size:17px;
    font-weight:800;
}
.identity-email{
    margin-top:5px;
    color:#849088;
    font-size:10px;
}
.role-badge{
    display:inline-flex;
    align-items:center;
    gap:5px;
    margin-top:10px;
    padding:5px 10px;
    border-radius:999px;
    background:#e8f5ec;
    color:#237640;
    font-size:8px;
    font-weight:800;
}
.role-badge.petugas{
    background:#eaf2ff;
    color:#3b67a3;
}
.identity-divider{
    height:1px;
    background:#e8eeea;
    margin:16px 0 8px;
}
.info-row-sg{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    padding:11px 0;
    border-bottom:1px solid #eef2ef;
    font-size:10px;
}
.info-row-sg:last-child{
    border-bottom:0;
}
.info-row-sg span:first-child{
    color:#7b8981;
}
.info-row-sg strong{
    text-align:right;
    color:#273e31;
}
.status-active{
    padding:4px 8px;
    border-radius:999px;
    background:#dff3e5;
    color:#1f7a44;
    font-size:8px;
    font-weight:800;
}
.profile-tabs{
    display:flex;
    gap:8px;
    margin-bottom:15px;
}
.profile-tab{
    border:0;
    background:transparent;
    color:#75837b;
    padding:10px 13px;
    border-radius:10px;
    font-size:11px;
    font-weight:800;
    display:inline-flex;
    align-items:center;
    gap:6px;
}
.profile-tab.active{
    background:#eaf6ed;
    color:var(--green-700);
}
.form-card{
    padding:21px;
}
.form-title{
    display:flex;
    align-items:center;
    gap:9px;
    margin-bottom:19px;
}
.form-title-icon{
    width:35px;
    height:35px;
    display:grid;
    place-items:center;
    border-radius:10px;
    background:#e9f5ec;
    color:var(--green-700);
}
.form-title h2{
    margin:0;
    font-size:14px;
    font-weight:800;
}
.form-title p{
    margin:3px 0 0;
    color:var(--muted);
    font-size:9px;
}
.form-label{
    color:#3c5044;
    font-size:10px;
    font-weight:800;
}
.form-control{
    min-height:42px;
    border-radius:10px;
    border-color:#d7e1da;
    font-size:11px;
}
.form-control:focus{
    border-color:#67aa7d;
    box-shadow:0 0 0 .2rem rgba(45,138,78,.1);
}
.form-control[readonly]{
    background:#f0f3f1;
    color:#6f7d75;
}
.form-text{
    font-size:9px;
    color:#8b9790;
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
.alert{
    border:0;
    border-radius:11px;
    font-size:10px;
}
.tab-panel{
    display:none;
}
.tab-panel.active{
    display:block;
}
@media(max-width:991px){
    .isi{margin-left:0}
    .profile-grid{grid-template-columns:1fr}
    .profile-page{padding:16px}
}
</style>
</head>

<body>

<?php require __DIR__ . '/includes/sidebar.php'; ?>

<main class="isi">

<?php
$topNavTitle = 'Profil Saya';
$topNavSubtitle = 'Kelola informasi akun dan keamanan password';
require __DIR__ . '/includes/topnav.php';
?>

<div class="profile-page">

    <div class="page-heading">

        <h1>
            <i class="bi bi-person-circle me-2"></i>
            Profil Saya
        </h1>

        <div class="breadcrumb-sg">
            <a href="dashboard.php">
                Dashboard
            </a>
            <i class="bi bi-chevron-right"></i>
            <span>Profil Saya</span>
        </div>

    </div>


    <?php if ($message !== ''): ?>

        <div class="alert alert-<?= e($messageType) ?>">
            <i class="bi <?= $messageType === 'success' ? 'bi-check-circle-fill' : 'bi-exclamation-circle-fill' ?> me-1"></i>
            <?= e($message) ?>
        </div>

    <?php endif; ?>


    <div class="profile-grid">

        <section class="card-sg identity-card">

            <div class="avatar-xl">
                <?= e($initial) ?>
            </div>

            <h2>
                <?= e($displayName) ?>
            </h2>

            <div class="identity-email">
                <?= e($dbUser['email'] ?: '-') ?>
            </div>

            <span class="role-badge <?= $role === 'PETUGAS' ? 'petugas' : '' ?>">
                <i class="bi <?= $role === 'SUPERADMIN' ? 'bi-stars' : 'bi-person-badge-fill' ?>"></i>
                <?= e($role) ?>
            </span>

            <div class="identity-divider"></div>

            <div class="text-start">

                <div class="info-row-sg">
                    <span>Username</span>
                    <strong>
                        @<?= e($dbUser['username']) ?>
                    </strong>
                </div>

                <div class="info-row-sg">
                    <span>Status Akun</span>
                    <span class="status-active">
                        Aktif
                    </span>
                </div>

                <div class="info-row-sg">
                    <span>Bergabung</span>
                    <strong>
                        <?= e(
                            date(
                                'd M Y',
                                strtotime(
                                    (string)$dbUser['created_at']
                                )
                            )
                        ) ?>
                    </strong>
                </div>

                <div class="info-row-sg">
                    <span>Login Terakhir</span>
                    <strong>
                        <?= $lastLogin
                            ? e(
                                date(
                                    'd/m/Y H:i',
                                    strtotime(
                                        (string)$lastLogin
                                    )
                                )
                            )
                            : 'Belum tercatat' ?>
                    </strong>
                </div>

            </div>

        </section>


        <section>

            <div class="profile-tabs">

                <button
                    type="button"
                    class="profile-tab <?= $activeTab === 'profil' ? 'active' : '' ?>"
                    data-tab="profil">

                    <i class="bi bi-person-fill"></i>
                    Edit Profil

                </button>

                <button
                    type="button"
                    class="profile-tab <?= $activeTab === 'password' ? 'active' : '' ?>"
                    data-tab="password">

                    <i class="bi bi-lock-fill"></i>
                    Ganti Password

                </button>

            </div>


            <div
                class="tab-panel <?= $activeTab === 'profil' ? 'active' : '' ?>"
                id="tab-profil">

                <div class="card-sg form-card">

                    <div class="form-title">

                        <div class="form-title-icon">
                            <i class="bi bi-pencil-fill"></i>
                        </div>

                        <div>
                            <h2>Edit Data Profil</h2>
                            <p>Perbarui nama dan username akun Anda.</p>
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
                            value="update_profile">

                        <div class="row g-3">

                            <div class="col-md-6">

                                <label class="form-label">
                                    Nama Lengkap *
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    name="full_name"
                                    maxlength="100"
                                    required
                                    value="<?= e($dbUser['full_name'] ?? '') ?>">

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Email
                                </label>

                                <input
                                    type="email"
                                    class="form-control"
                                    readonly
                                    value="<?= e($dbUser['email'] ?? '') ?>">

                                <div class="form-text">
                                    Email tidak dapat diubah dari halaman profil.
                                </div>

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Username *
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    name="username"
                                    minlength="3"
                                    maxlength="50"
                                    required
                                    value="<?= e($dbUser['username']) ?>">

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Role
                                </label>

                                <input
                                    type="text"
                                    class="form-control"
                                    readonly
                                    value="<?= e($role) ?>">

                                <div class="form-text">
                                    Role tidak dapat diubah sendiri.
                                </div>

                            </div>


                            <div class="col-12 mt-4">

                                <button
                                    type="submit"
                                    class="btn-save">

                                    <i class="bi bi-check2-square me-1"></i>
                                    Simpan Perubahan

                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>


            <div
                class="tab-panel <?= $activeTab === 'password' ? 'active' : '' ?>"
                id="tab-password">

                <div class="card-sg form-card">

                    <div class="form-title">

                        <div class="form-title-icon">
                            <i class="bi bi-shield-lock-fill"></i>
                        </div>

                        <div>
                            <h2>Ganti Password</h2>
                            <p>Gunakan password yang kuat dan berbeda dari sebelumnya.</p>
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
                            value="change_password">


                        <div class="row g-3">

                            <div class="col-12">

                                <label class="form-label">
                                    Password Lama *
                                </label>

                                <input
                                    type="password"
                                    class="form-control"
                                    name="current_password"
                                    required
                                    autocomplete="current-password">

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Password Baru *
                                </label>

                                <input
                                    type="password"
                                    class="form-control"
                                    name="new_password"
                                    minlength="8"
                                    required
                                    autocomplete="new-password">

                            </div>


                            <div class="col-md-6">

                                <label class="form-label">
                                    Konfirmasi Password Baru *
                                </label>

                                <input
                                    type="password"
                                    class="form-control"
                                    name="password_confirmation"
                                    minlength="8"
                                    required
                                    autocomplete="new-password">

                            </div>


                            <div class="col-12">

                                <div class="alert alert-info mb-0">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Password baru minimal 8 karakter.
                                </div>

                            </div>


                            <div class="col-12">

                                <button
                                    type="submit"
                                    class="btn-save">

                                    <i class="bi bi-key-fill me-1"></i>
                                    Ganti Password

                                </button>

                            </div>

                        </div>

                    </form>

                </div>

            </div>

        </section>

    </div>

</div>

</main>

<script>
document
    .querySelectorAll('.profile-tab')
    .forEach(button => {

        button.addEventListener(
            'click',
            () => {

                const target =
                    button.dataset.tab;

                document
                    .querySelectorAll('.profile-tab')
                    .forEach(item =>
                        item.classList.remove('active')
                    );

                document
                    .querySelectorAll('.tab-panel')
                    .forEach(item =>
                        item.classList.remove('active')
                    );

                button.classList.add('active');

                document
                    .getElementById(
                        'tab-' + target
                    )
                    ?.classList
                    .add('active');
            }
        );
    });
</script>

</body>
</html>
