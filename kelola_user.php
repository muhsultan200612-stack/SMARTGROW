<?php
/**
 * SmartGrow - Kelola Akun Pengguna
 * Referensi visual: halaman Kelola Akun SIDORAH
 * Tetap memakai identitas warna dan struktur SmartGrow.
 *
 * Hak akses:
 * - Hanya SUPERADMIN
 * - SUPERADMIN dapat membuat akun PETUGAS
 * - Edit akun PETUGAS
 * - Reset password PETUGAS
 * - Hapus akun PETUGAS
 * - Akun SUPERADMIN dilindungi dari penghapusan
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$user = require_superadmin();
$pdo  = db();

function h(mixed $value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function role_normalized_local(mixed $role): string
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


$success = '';
$error   = '';

/* =====================================================
   AKSI POST
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $action = trim((string)($_POST['action'] ?? ''));

    try {

        /* -----------------------------
           TAMBAH PETUGAS
        ----------------------------- */
        if ($action === 'create_petugas') {

            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $email    = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            $confirm  = (string)($_POST['password_confirmation'] ?? '');

            if ($fullName === '' || $username === '' || $email === '' || $password === '') {
                throw new RuntimeException(
                    'Nama lengkap, username, email, dan password wajib diisi.'
                );
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Format email tidak valid.');
            }

            if (strlen($username) < 3 || strlen($username) > 50) {
                throw new RuntimeException(
                    'Username harus 3 sampai 50 karakter.'
                );
            }

            if (strlen($password) < 8) {
                throw new RuntimeException(
                    'Password minimal 8 karakter.'
                );
            }

            if ($password !== $confirm) {
                throw new RuntimeException(
                    'Konfirmasi password tidak sama.'
                );
            }

            $check = $pdo->prepare("
                SELECT id
                FROM users
                WHERE username = ?
                   OR email = ?
                LIMIT 1
            ");

            $check->execute([
                $username,
                $email
            ]);

            if ($check->fetch()) {
                throw new RuntimeException(
                    'Username atau email sudah digunakan.'
                );
            }

            $stmt = $pdo->prepare("
                INSERT INTO users (
                    username,
                    email,
                    password_hash,
                    full_name,
                    role
                )
                VALUES (?, ?, ?, ?, 'PETUGAS')
            ");

            $stmt->execute([
                $username,
                $email,
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                $fullName
            ]);

            $success = 'Akun PETUGAS berhasil dibuat.';
        }


        /* -----------------------------
           EDIT PETUGAS
        ----------------------------- */
        elseif ($action === 'update_petugas') {

            $targetId = (int)($_POST['user_id'] ?? 0);
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $email    = strtolower(trim((string)($_POST['email'] ?? '')));

            if ($targetId <= 0) {
                throw new RuntimeException('User tidak valid.');
            }

            $targetStmt = $pdo->prepare("
                SELECT id, role
                FROM users
                WHERE id = ?
                LIMIT 1
            ");

            $targetStmt->execute([$targetId]);
            $target = $targetStmt->fetch(PDO::FETCH_ASSOC);

            if (!$target) {
                throw new RuntimeException('Akun tidak ditemukan.');
            }

            if (role_normalized_local($target['role']) !== 'PETUGAS') {
                throw new RuntimeException(
                    'Akun SUPERADMIN tidak dapat diubah dari form PETUGAS.'
                );
            }

            if ($fullName === '' || $username === '' || $email === '') {
                throw new RuntimeException(
                    'Nama lengkap, username, dan email wajib diisi.'
                );
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Format email tidak valid.');
            }

            $duplicate = $pdo->prepare("
                SELECT id
                FROM users
                WHERE (username = ? OR email = ?)
                  AND id <> ?
                LIMIT 1
            ");

            $duplicate->execute([
                $username,
                $email,
                $targetId
            ]);

            if ($duplicate->fetch()) {
                throw new RuntimeException(
                    'Username atau email sudah digunakan akun lain.'
                );
            }

            $stmt = $pdo->prepare("
                UPDATE users
                SET
                    full_name = ?,
                    username = ?,
                    email = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $fullName,
                $username,
                $email,
                $targetId
            ]);

            $success = 'Data akun PETUGAS berhasil diperbarui.';
        }


        /* -----------------------------
           RESET PASSWORD PETUGAS
        ----------------------------- */
        elseif ($action === 'reset_password') {

            $targetId = (int)($_POST['user_id'] ?? 0);
            $password = (string)($_POST['new_password'] ?? '');
            $confirm  = (string)($_POST['new_password_confirmation'] ?? '');

            if (strlen($password) < 8) {
                throw new RuntimeException(
                    'Password baru minimal 8 karakter.'
                );
            }

            if ($password !== $confirm) {
                throw new RuntimeException(
                    'Konfirmasi password baru tidak sama.'
                );
            }

            $targetStmt = $pdo->prepare("
                SELECT id, username, role
                FROM users
                WHERE id = ?
                LIMIT 1
            ");

            $targetStmt->execute([$targetId]);
            $target = $targetStmt->fetch(PDO::FETCH_ASSOC);

            if (!$target) {
                throw new RuntimeException('Akun tidak ditemukan.');
            }

            if (role_normalized_local($target['role']) !== 'PETUGAS') {
                throw new RuntimeException(
                    'Reset password pada halaman ini hanya untuk akun PETUGAS.'
                );
            }

            $stmt = $pdo->prepare("
                UPDATE users
                SET password_hash = ?
                WHERE id = ?
            ");

            $stmt->execute([
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                $targetId
            ]);

            $success = 'Password PETUGAS berhasil direset.';
        }


        /* -----------------------------
           HAPUS PETUGAS
        ----------------------------- */
        elseif ($action === 'delete_petugas') {

            $targetId = (int)($_POST['user_id'] ?? 0);

            if ($targetId <= 0) {
                throw new RuntimeException('User tidak valid.');
            }

            if ($targetId === (int)($user['id'] ?? 0)) {
                throw new RuntimeException(
                    'Akun yang sedang digunakan tidak dapat dihapus.'
                );
            }

            $targetStmt = $pdo->prepare("
                SELECT id, username, role
                FROM users
                WHERE id = ?
                LIMIT 1
            ");

            $targetStmt->execute([$targetId]);
            $target = $targetStmt->fetch(PDO::FETCH_ASSOC);

            if (!$target) {
                throw new RuntimeException('Akun tidak ditemukan.');
            }

            if (role_normalized_local($target['role']) !== 'PETUGAS') {
                throw new RuntimeException(
                    'Akun SUPERADMIN dilindungi dan tidak dapat dihapus.'
                );
            }

            $pdo->beginTransaction();

            /*
             * Pertahankan histori command.
             * Jika foreign key mengizinkan SET NULL, kosongkan issued_by.
             */
            try {
                $detach = $pdo->prepare("
                    UPDATE pump_commands
                    SET issued_by = NULL
                    WHERE issued_by = ?
                ");
                $detach->execute([$targetId]);
            } catch (Throwable $e) {
                // Abaikan bila struktur DB berbeda.
            }

            try {
                $detachLogs = $pdo->prepare("
                    UPDATE activity_logs
                    SET user_id = NULL
                    WHERE user_id = ?
                ");
                $detachLogs->execute([$targetId]);
            } catch (Throwable $e) {
                // Abaikan bila struktur DB berbeda.
            }

            $stmt = $pdo->prepare("
                DELETE FROM users
                WHERE id = ?
            ");

            $stmt->execute([$targetId]);

            $pdo->commit();

            $success = 'Akun PETUGAS berhasil dihapus.';
        }

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}


/* =====================================================
   FILTER
===================================================== */

$q =
    trim(
        (string)(
            $_GET['q']
            ?? ''
        )
    );

$roleFilter =
    strtoupper(
        trim(
            (string)(
                $_GET['role']
                ?? ''
            )
        )
    );

$where  = [];
$params = [];

if ($q !== '') {
    $where[] = "
        (
            u.full_name LIKE ?
            OR u.username LIKE ?
            OR u.email LIKE ?
        )
    ";

    $like = '%' . $q . '%';

    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($roleFilter === 'SUPERADMIN') {
    $where[] = "u.role IN ('SUPERADMIN','ADMIN')";
} elseif ($roleFilter === 'PETUGAS') {
    $where[] = "u.role IN ('PETUGAS','USER')";
}

$whereSql =
    $where
        ? 'WHERE ' . implode(' AND ', $where)
        : '';


/* =====================================================
   STATISTIK
===================================================== */

$stats = $pdo->query("
    SELECT
        COUNT(*) AS total_user,
        SUM(
            CASE
                WHEN role IN ('SUPERADMIN','ADMIN')
                THEN 1
                ELSE 0
            END
        ) AS total_superadmin,
        SUM(
            CASE
                WHEN role IN ('PETUGAS','USER')
                THEN 1
                ELSE 0
            END
        ) AS total_petugas
    FROM users
")->fetch(PDO::FETCH_ASSOC) ?: [];


/* =====================================================
   LIST USER + LAST LOGIN DARI ACTIVITY LOG
===================================================== */

$sql = "
    SELECT
        u.id,
        u.username,
        u.email,
        u.full_name,
        u.role,
        u.created_at,
        (
            SELECT MAX(al.created_at)
            FROM activity_logs al
            WHERE al.user_id = u.id
              AND al.action = 'LOGIN'
        ) AS last_login
    FROM users u
    {$whereSql}
    ORDER BY
        CASE
            WHEN u.role IN ('SUPERADMIN','ADMIN') THEN 0
            ELSE 1
        END,
        u.id ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$users =
    $stmt->fetchAll(PDO::FETCH_ASSOC);

$activePage = 'kelola_user';
?>
<!doctype html>
<html lang="id">

<head>

<meta charset="utf-8">
<meta
    name="viewport"
    content="width=device-width, initial-scale=1">

<title>Kelola Akun Pengguna — SmartGrow</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    rel="stylesheet">

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
    rel="stylesheet">

<link
    href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
    rel="stylesheet">

<link
    rel="stylesheet"
    href="assets/css/sidebar.css">

<style>
:root {
    --green-950: #0b2418;
    --green-800: #174b2d;
    --green-700: #237640;
    --green-600: #2d8a4e;
    --green-100: #e5f4e9;
    --green-050: #f4faf6;

    --blue-100: #e8f1ff;
    --blue-700: #2d65a8;

    --red-100: #fde8e6;
    --red-600: #c94a43;

    --amber-100: #fff1d7;
    --amber-700: #9a6715;

    --surface: #ffffff;
    --body: #f4f7f5;
    --line: #e1e9e3;
    --text: #173326;
    --muted: #728078;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--body);
    color: var(--text);
    font-family: 'Plus Jakarta Sans', sans-serif;
}

.isi {
    min-height: 100vh;
    margin-left: 248px;
}

.page-content {
    padding: 22px 24px 34px;
}

.page-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 18px;
    margin-bottom: 18px;
}

.page-heading h1 {
    margin: 0;
    font-size: 24px;
    line-height: 1.2;
    font-weight: 800;
    color: #173326;
}

.breadcrumb-sg {
    margin-top: 7px;
    display: flex;
    align-items: center;
    gap: 7px;
    color: #88958e;
    font-size: 11px;
}

.breadcrumb-sg a {
    color: var(--green-600);
    text-decoration: none;
    font-weight: 700;
}

.btn-add-user {
    min-height: 40px;
    padding: 0 15px;
    border: 0;
    border-radius: 10px;
    background: var(--green-600);
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    font-size: 11px;
    font-weight: 800;
    box-shadow: 0 7px 18px rgba(45,138,78,.16);
}

.btn-add-user:hover {
    background: var(--green-700);
    color: #fff;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 18px;
}

.stat-card {
    min-height: 118px;
    padding: 17px 18px;
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 14px;
    box-shadow: 0 6px 20px rgba(19,49,31,.05);
    display: flex;
    align-items: center;
    gap: 14px;
}

.stat-icon {
    width: 44px;
    height: 44px;
    flex: 0 0 44px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-size: 18px;
}

.stat-icon.total {
    background: #eef2ef;
    color: #2c4135;
}

.stat-icon.superadmin {
    background: var(--green-100);
    color: var(--green-700);
}

.stat-icon.petugas {
    background: var(--blue-100);
    color: var(--blue-700);
}

.stat-copy strong {
    display: block;
    font-size: 25px;
    line-height: 1;
    font-weight: 800;
    color: #152f22;
}

.stat-copy span {
    display: block;
    margin-top: 6px;
    color: var(--muted);
    font-size: 11px;
    font-weight: 600;
}

.panel {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 15px;
    box-shadow: 0 7px 24px rgba(19,49,31,.05);
}

.filter-panel {
    padding: 15px;
    margin-bottom: 18px;
}

.filter-form {
    display: grid;
    grid-template-columns: minmax(260px, 1fr) 230px auto auto minmax(130px, auto);
    gap: 9px;
    align-items: center;
}

.search-wrap {
    min-height: 40px;
    display: flex;
    align-items: center;
    border: 1px solid #d8e2db;
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
}

.search-wrap i {
    width: 41px;
    height: 38px;
    display: grid;
    place-items: center;
    color: #718078;
    background: #f4f7f5;
    border-right: 1px solid #e1e8e3;
}

.search-wrap input {
    flex: 1;
    min-width: 0;
    height: 38px;
    padding: 0 12px;
    border: 0;
    outline: 0;
    color: #233b2d;
    font-size: 11px;
}

.form-select-sg {
    min-height: 40px;
    border: 1px solid #d8e2db;
    border-radius: 10px;
    padding: 0 35px 0 12px;
    color: #31473a;
    font-size: 11px;
    background-color: #fff;
}

.btn-filter,
.btn-reset {
    min-height: 40px;
    border-radius: 9px;
    padding: 0 14px;
    font-size: 11px;
    font-weight: 800;
}

.btn-filter {
    border: 0;
    background: var(--green-600);
    color: #fff;
}

.btn-filter:hover {
    background: var(--green-700);
}

.btn-reset {
    border: 1px solid #ccd7d0;
    background: #fff;
    color: #5f6f66;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.result-count {
    justify-self: end;
    color: #7c8982;
    font-size: 10px;
    white-space: nowrap;
}

.table-panel {
    overflow: hidden;
}

.table-wrap {
    overflow-x: auto;
}

.user-table {
    width: 100%;
    border-collapse: collapse;
    margin: 0;
}

.user-table th {
    padding: 12px 14px;
    background: #f7faf8;
    border-bottom: 1px solid var(--line);
    color: #53665b;
    font-size: 10px;
    font-weight: 800;
    text-align: left;
    white-space: nowrap;
}

.user-table td {
    padding: 13px 14px;
    border-bottom: 1px solid #edf2ee;
    color: #283d31;
    font-size: 11px;
    vertical-align: middle;
}

.user-table tr:last-child td {
    border-bottom: 0;
}

.user-profile {
    display: flex;
    align-items: center;
    gap: 10px;
    min-width: 190px;
}

.user-avatar {
    width: 36px;
    height: 36px;
    flex: 0 0 36px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: linear-gradient(145deg, #35a45b, #258345);
    color: #fff;
    font-weight: 800;
    font-size: 11px;
}

.user-avatar.superadmin {
    background: #173326;
}

.user-profile-copy strong {
    display: block;
    color: #183326;
    font-size: 11px;
    font-weight: 800;
}

.user-profile-copy span {
    display: block;
    margin-top: 3px;
    color: #859189;
    font-size: 9px;
}

.role-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 8px;
    border-radius: 999px;
    font-size: 8px;
    font-weight: 800;
    white-space: nowrap;
}

.role-badge.superadmin {
    background: var(--green-100);
    color: var(--green-700);
}

.role-badge.petugas {
    background: var(--blue-100);
    color: var(--blue-700);
}

.me-badge {
    margin-left: 5px;
    padding: 2px 5px;
    border-radius: 5px;
    background: #eef1ef;
    color: #66746c;
    font-size: 7px;
    font-weight: 800;
}

.date-main {
    color: #405248;
    font-weight: 700;
}

.date-sub {
    margin-top: 2px;
    color: #89968f;
    font-size: 9px;
}

.actions {
    display: flex;
    align-items: center;
    gap: 5px;
    white-space: nowrap;
}

.action-btn {
    width: 31px;
    height: 31px;
    border-radius: 8px;
    border: 1px solid;
    background: #fff;
    display: inline-grid;
    place-items: center;
    font-size: 11px;
    transition: .18s ease;
}

.action-btn.edit {
    color: #2879bd;
    border-color: #bad7ee;
}

.action-btn.password {
    color: #a26c0c;
    border-color: #efd79e;
}

.action-btn.delete {
    color: #c44740;
    border-color: #efc0bc;
}

.action-btn:hover {
    transform: translateY(-1px);
}

.action-protected {
    color: #89958e;
    font-size: 9px;
    font-weight: 700;
}

.empty-state {
    padding: 42px 20px;
    text-align: center;
    color: #849189;
}

.empty-state i {
    display: block;
    margin-bottom: 10px;
    font-size: 27px;
}

.alert {
    border: 0;
    border-radius: 11px;
    font-size: 11px;
}

.modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 25px 60px rgba(8,31,18,.24);
}

.modal-header {
    padding: 15px 18px;
    background: var(--green-600);
    color: #fff;
    border: 0;
}

.modal-title {
    font-size: 14px;
    font-weight: 800;
}

.modal-header .btn-close {
    filter: brightness(0) invert(1);
    opacity: .7;
}

.modal-body {
    padding: 18px;
}

.modal-footer {
    padding: 12px 18px 16px;
    border-top: 1px solid #edf1ee;
}

.modal-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 13px 15px;
}

.modal-grid .full {
    grid-column: 1 / -1;
}

.form-label {
    color: #384b40;
    font-size: 10px;
    font-weight: 800;
}

.form-control,
.form-select {
    min-height: 40px;
    border-radius: 9px;
    border-color: #d6e0d9;
    font-size: 11px;
}

.form-control:focus,
.form-select:focus {
    border-color: #61a77a;
    box-shadow: 0 0 0 .2rem rgba(45,138,78,.10);
}

.role-readonly {
    min-height: 40px;
    padding: 0 11px;
    border: 1px solid #d6e0d9;
    border-radius: 9px;
    background: #f4faf6;
    display: flex;
    align-items: center;
    gap: 7px;
    color: var(--green-700);
    font-size: 10px;
    font-weight: 800;
}

.btn-modal-cancel,
.btn-modal-save {
    min-height: 38px;
    border-radius: 9px;
    padding: 0 14px;
    font-size: 10px;
    font-weight: 800;
}

.btn-modal-cancel {
    border: 1px solid #cfd8d2;
    background: #fff;
    color: #64736a;
}

.btn-modal-save {
    border: 0;
    background: var(--green-600);
    color: #fff;
}

.btn-modal-save:hover {
    background: var(--green-700);
}

@media (max-width: 1100px) {
    .filter-form {
        grid-template-columns: 1fr 200px auto auto;
    }

    .result-count {
        grid-column: 1 / -1;
        justify-self: start;
    }
}

@media (max-width: 991px) {
    .isi {
        margin-left: 0;
    }

    .stats-grid {
        grid-template-columns: 1fr;
    }

    .page-content {
        padding: 16px;
    }
}

@media (max-width: 700px) {
    .page-heading {
        flex-direction: column;
    }

    .filter-form,
    .modal-grid {
        grid-template-columns: 1fr;
    }

    .modal-grid .full {
        grid-column: auto;
    }

    .btn-add-user {
        width: 100%;
    }
}
</style>

</head>

<body>

<?php require __DIR__ . '/includes/sidebar.php'; ?>

<main class="isi">

<?php
$topNavTitle =
    'Kelola Akun Pengguna';

$topNavSubtitle =
    'Manajemen akun Superadmin dan Petugas SmartGrow';

require __DIR__ . '/includes/topnav.php';
?>

<div class="page-content">

    <div class="page-heading">

        <div>
            <h1>
                <i class="bi bi-people-fill me-2"></i>
                Kelola Akun Pengguna
            </h1>

            <div class="breadcrumb-sg">
                <a href="dashboard.php">
                    Dashboard
                </a>
                <i class="bi bi-chevron-right"></i>
                <span>Kelola Akun</span>
            </div>
        </div>

        <button
            type="button"
            class="btn-add-user"
            data-bs-toggle="modal"
            data-bs-target="#modalTambahAkun">
            <i class="bi bi-person-plus-fill"></i>
            Tambah Akun
        </button>

    </div>


    <?php if ($success !== ''): ?>

        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill me-1"></i>
            <?= h($success) ?>
        </div>

    <?php endif; ?>


    <?php if ($error !== ''): ?>

        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>
            <?= h($error) ?>
        </div>

    <?php endif; ?>


    <!-- STATISTIK -->

    <section class="stats-grid">

        <div class="stat-card">

            <div class="stat-icon total">
                <i class="bi bi-people-fill"></i>
            </div>

            <div class="stat-copy">
                <strong>
                    <?= (int)($stats['total_user'] ?? 0) ?>
                </strong>
                <span>Total User</span>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon superadmin">
                <i class="bi bi-shield-lock-fill"></i>
            </div>

            <div class="stat-copy">
                <strong>
                    <?= (int)($stats['total_superadmin'] ?? 0) ?>
                </strong>
                <span>Superadmin</span>
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-icon petugas">
                <i class="bi bi-person-badge-fill"></i>
            </div>

            <div class="stat-copy">
                <strong>
                    <?= (int)($stats['total_petugas'] ?? 0) ?>
                </strong>
                <span>Petugas</span>
            </div>

        </div>

    </section>


    <!-- FILTER -->

    <section class="panel filter-panel">

        <form
            class="filter-form"
            method="get">

            <div class="search-wrap">
                <i class="bi bi-search"></i>
                <input
                    type="search"
                    name="q"
                    value="<?= h($q) ?>"
                    placeholder="Cari nama, username, atau email...">
            </div>


            <select
                class="form-select-sg"
                name="role">

                <option value="">
                    Semua Role
                </option>

                <option
                    value="SUPERADMIN"
                    <?= $roleFilter === 'SUPERADMIN' ? 'selected' : '' ?>>
                    Superadmin
                </option>

                <option
                    value="PETUGAS"
                    <?= $roleFilter === 'PETUGAS' ? 'selected' : '' ?>>
                    Petugas
                </option>

            </select>


            <button
                type="submit"
                class="btn-filter">
                Filter
            </button>


            <a
                class="btn-reset"
                href="kelola_user.php">
                Reset
            </a>


            <div class="result-count">
                <i class="bi bi-people me-1"></i>
                <?= count($users) ?> akun ditemukan
            </div>

        </form>

    </section>


    <!-- TABLE -->

    <section class="panel table-panel">

        <?php if (!$users): ?>

            <div class="empty-state">
                <i class="bi bi-person-x"></i>
                Tidak ada akun yang sesuai filter.
            </div>

        <?php else: ?>

            <div class="table-wrap">

                <table class="user-table">

                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Terakhir Login</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($users as $row): ?>

                        <?php
                        $role =
                            role_normalized_local(
                                $row['role']
                                ?? ''
                            );

                        $isSuperadmin =
                            $role === 'SUPERADMIN';

                        $name =
                            trim(
                                (string)(
                                    $row['full_name']
                                    ?: $row['username']
                                )
                            );

                        $initial =
                            strtoupper(
                                substr(
                                    $name !== ''
                                        ? $name
                                        : 'U',
                                    0,
                                    1
                                )
                            );

                        $isMe =
                            (int)($row['id'] ?? 0)
                            === (int)($user['id'] ?? 0);
                        ?>

                        <tr>

                            <td>

                                <div class="user-profile">

                                    <div class="user-avatar <?= $isSuperadmin ? 'superadmin' : '' ?>">
                                        <?= h($initial) ?>
                                    </div>

                                    <div class="user-profile-copy">

                                        <strong>
                                            <?= h($name) ?>

                                            <?php if ($isMe): ?>
                                                <span class="me-badge">
                                                    Anda
                                                </span>
                                            <?php endif; ?>
                                        </strong>

                                        <span>
                                            <?= h($row['email'] ?? '-') ?>
                                        </span>

                                    </div>

                                </div>

                            </td>


                            <td>
                                @<?= h($row['username'] ?? '-') ?>
                            </td>


                            <td>

                                <span class="role-badge <?= $isSuperadmin ? 'superadmin' : 'petugas' ?>">

                                    <i class="bi <?= $isSuperadmin ? 'bi-shield-lock-fill' : 'bi-person-badge-fill' ?>"></i>

                                    <?= h($role) ?>

                                </span>

                            </td>


                            <td>

                                <?php if (!empty($row['last_login'])): ?>

                                    <div class="date-main">
                                        <?= h(
                                            date(
                                                'd/m/Y H:i',
                                                strtotime(
                                                    (string)$row['last_login']
                                                )
                                            )
                                        ) ?>
                                    </div>

                                <?php else: ?>

                                    <span class="text-secondary">
                                        Belum pernah
                                    </span>

                                <?php endif; ?>

                            </td>


                            <td>

                                <div class="date-main">
                                    <?= h(
                                        date(
                                            'd/m/Y',
                                            strtotime(
                                                (string)$row['created_at']
                                            )
                                        )
                                    ) ?>
                                </div>

                                <div class="date-sub">
                                    <?= h(
                                        date(
                                            'H:i',
                                            strtotime(
                                                (string)$row['created_at']
                                            )
                                        )
                                    ) ?>
                                </div>

                            </td>


                            <td>

                                <?php if ($isSuperadmin): ?>

                                    <span class="action-protected">
                                        <i class="bi bi-shield-lock me-1"></i>
                                        Dilindungi
                                    </span>

                                <?php else: ?>

                                    <div class="actions">

                                        <button
                                            type="button"
                                            class="action-btn edit"
                                            title="Edit akun"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditAkun"
                                            data-id="<?= (int)$row['id'] ?>"
                                            data-name="<?= h($row['full_name'] ?? '') ?>"
                                            data-username="<?= h($row['username'] ?? '') ?>"
                                            data-email="<?= h($row['email'] ?? '') ?>">
                                            <i class="bi bi-pencil-fill"></i>
                                        </button>


                                        <button
                                            type="button"
                                            class="action-btn password"
                                            title="Reset password"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalResetPassword"
                                            data-id="<?= (int)$row['id'] ?>"
                                            data-user="<?= h($row['username'] ?? '') ?>">
                                            <i class="bi bi-key-fill"></i>
                                        </button>


                                        <button
                                            type="button"
                                            class="action-btn delete"
                                            title="Hapus akun"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalHapusAkun"
                                            data-id="<?= (int)$row['id'] ?>"
                                            data-user="<?= h($row['username'] ?? '') ?>">
                                            <i class="bi bi-trash3-fill"></i>
                                        </button>

                                    </div>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</div>

</main>


<!-- ==================================================
     MODAL TAMBAH AKUN
================================================== -->

<div
    class="modal fade"
    id="modalTambahAkun"
    tabindex="-1"
    aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h2 class="modal-title">
                    <i class="bi bi-person-plus-fill me-1"></i>
                    Tambah Akun Baru
                </h2>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>


            <form method="post">

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= h(csrf_token()) ?>">

                    <input
                        type="hidden"
                        name="action"
                        value="create_petugas">


                    <div class="modal-grid">

                        <div>
                            <label class="form-label">
                                Nama Lengkap *
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="full_name"
                                maxlength="100"
                                required
                                placeholder="Nama lengkap">
                        </div>


                        <div>
                            <label class="form-label">
                                Email *
                            </label>

                            <input
                                type="email"
                                class="form-control"
                                name="email"
                                maxlength="150"
                                required
                                placeholder="petugas@smartgrow.id">
                        </div>


                        <div>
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
                                placeholder="petugas01">
                        </div>


                        <div>
                            <label class="form-label">
                                Role
                            </label>

                            <div class="role-readonly">
                                <i class="bi bi-person-badge-fill"></i>
                                PETUGAS
                            </div>
                        </div>


                        <div>
                            <label class="form-label">
                                Password *
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                name="password"
                                minlength="8"
                                required
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter">
                        </div>


                        <div>
                            <label class="form-label">
                                Konfirmasi Password *
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                name="password_confirmation"
                                minlength="8"
                                required
                                autocomplete="new-password"
                                placeholder="Ulangi password">
                        </div>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn-modal-cancel"
                        data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="btn-modal-save">
                        <i class="bi bi-check2-square me-1"></i>
                        Simpan Akun
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- ==================================================
     MODAL EDIT AKUN
================================================== -->

<div
    class="modal fade"
    id="modalEditAkun"
    tabindex="-1"
    aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h2 class="modal-title">
                    <i class="bi bi-pencil-square me-1"></i>
                    Edit Akun Petugas
                </h2>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>


            <form method="post">

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= h(csrf_token()) ?>">

                    <input
                        type="hidden"
                        name="action"
                        value="update_petugas">

                    <input
                        type="hidden"
                        name="user_id"
                        id="editUserId">


                    <div class="modal-grid">

                        <div>
                            <label class="form-label">
                                Nama Lengkap *
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="full_name"
                                id="editFullName"
                                required>
                        </div>


                        <div>
                            <label class="form-label">
                                Email *
                            </label>

                            <input
                                type="email"
                                class="form-control"
                                name="email"
                                id="editEmail"
                                required>
                        </div>


                        <div>
                            <label class="form-label">
                                Username *
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                name="username"
                                id="editUsername"
                                required>
                        </div>


                        <div>
                            <label class="form-label">
                                Role
                            </label>

                            <div class="role-readonly">
                                <i class="bi bi-person-badge-fill"></i>
                                PETUGAS
                            </div>
                        </div>

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn-modal-cancel"
                        data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="btn-modal-save">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- ==================================================
     MODAL RESET PASSWORD
================================================== -->

<div
    class="modal fade"
    id="modalResetPassword"
    tabindex="-1"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h2 class="modal-title">
                    <i class="bi bi-key-fill me-1"></i>
                    Reset Password
                </h2>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>


            <form method="post">

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= h(csrf_token()) ?>">

                    <input
                        type="hidden"
                        name="action"
                        value="reset_password">

                    <input
                        type="hidden"
                        name="user_id"
                        id="resetUserId">


                    <p
                        class="small text-secondary"
                        id="resetUserText">
                    </p>


                    <div class="mb-3">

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


                    <div>

                        <label class="form-label">
                            Konfirmasi Password Baru *
                        </label>

                        <input
                            type="password"
                            class="form-control"
                            name="new_password_confirmation"
                            minlength="8"
                            required
                            autocomplete="new-password">

                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn-modal-cancel"
                        data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="btn-modal-save">
                        Reset Password
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<!-- ==================================================
     MODAL HAPUS AKUN
================================================== -->

<div
    class="modal fade"
    id="modalHapusAkun"
    tabindex="-1"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">

                <h2 class="modal-title">
                    <i class="bi bi-trash3-fill me-1"></i>
                    Hapus Akun Petugas
                </h2>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>

            </div>


            <form method="post">

                <div class="modal-body">

                    <input
                        type="hidden"
                        name="csrf"
                        value="<?= h(csrf_token()) ?>">

                    <input
                        type="hidden"
                        name="action"
                        value="delete_petugas">

                    <input
                        type="hidden"
                        name="user_id"
                        id="deleteUserId">


                    <div
                        class="alert alert-warning mb-0"
                        id="deleteUserText">
                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn-modal-cancel"
                        data-bs-dismiss="modal">
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="btn btn-danger btn-sm fw-bold">
                        Hapus Akun
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js">
</script>

<script>
(() => {

    const editModal =
        document.getElementById(
            'modalEditAkun'
        );

    editModal?.addEventListener(
        'show.bs.modal',
        event => {

            const button =
                event.relatedTarget;

            document.getElementById(
                'editUserId'
            ).value =
                button.dataset.id || '';

            document.getElementById(
                'editFullName'
            ).value =
                button.dataset.name || '';

            document.getElementById(
                'editUsername'
            ).value =
                button.dataset.username || '';

            document.getElementById(
                'editEmail'
            ).value =
                button.dataset.email || '';
        }
    );


    const resetModal =
        document.getElementById(
            'modalResetPassword'
        );

    resetModal?.addEventListener(
        'show.bs.modal',
        event => {

            const button =
                event.relatedTarget;

            const username =
                button.dataset.user || '';

            document.getElementById(
                'resetUserId'
            ).value =
                button.dataset.id || '';

            document.getElementById(
                'resetUserText'
            ).textContent =
                'Buat password baru untuk akun @'
                + username
                + '.';
        }
    );


    const deleteModal =
        document.getElementById(
            'modalHapusAkun'
        );

    deleteModal?.addEventListener(
        'show.bs.modal',
        event => {

            const button =
                event.relatedTarget;

            const username =
                button.dataset.user || '';

            document.getElementById(
                'deleteUserId'
            ).value =
                button.dataset.id || '';

            document.getElementById(
                'deleteUserText'
            ).textContent =
                'Akun @'
                + username
                + ' akan dihapus. Tindakan ini tidak dapat dibatalkan.';
        }
    );

})();
</script>

</body>
</html>
