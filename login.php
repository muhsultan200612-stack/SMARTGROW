<?php
/**
 * SmartGrow - Smart Garden PTC
 * File: login.php
 * Deskripsi: Halaman login (email + password) dengan session, CSRF, dan pembatas percobaan
 */

require_once __DIR__ . '/includes/auth.php';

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


if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $_SESSION['tries'] = $_SESSION['tries'] ?? 0;

    if (
        $_SESSION['tries'] >= 5 &&
        time() < ($_SESSION['lock_until'] ?? 0)
    ) {

        $error = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.';

    } elseif ($email === '' || $password === '') {

        $error = 'Email dan password wajib diisi.';

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = 'Format email tidak valid.';

    } else {

        $st = db()->prepare("
            SELECT
                id,
                username,
                email,
                password_hash,
                role
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $st->execute([$email]);

        $u = $st->fetch();

        if ($u && password_verify($password, $u['password_hash'])) {

            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id'       => (int)$u['id'],
                'username' => $u['username'],
                'email'    => $u['email'],
                'role'     => $u['role']
            ];

            $_SESSION['tries'] = 0;
            unset($_SESSION['lock_until']);

            log_activity(
                (int)$u['id'],
                'LOGIN',
                $u['email']
            );

            header('Location: dashboard.php');
            exit;
        }

        $_SESSION['tries']++;

        if ($_SESSION['tries'] >= 5) {
            $_SESSION['lock_until'] = time() + 300;
        }

        $error = 'Email atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= e($systemName) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --hijau:       #2e7d32;
            --hijau-tua:   #1b5e20;
            --hijau-muda:  #dcedc8;
            --gelap:       #10231a;
            --abu:         #6c757d;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            background: var(--gelap);
            overflow: hidden;
        }

        /* ── Panel Kiri (Branding) ── */
        .panel-kiri {
            width: 45%;
            background: linear-gradient(145deg, #0b3d1e 0%, #2e7d32 50%, #66bb6a 100%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 3rem;
            position: relative;
            overflow: hidden;
        }
        .panel-kiri::before {
            content: '';
            position: absolute;
            width: 500px; height: 500px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            top: -150px; left: -150px;
        }
        .panel-kiri::after {
            content: '';
            position: absolute;
            width: 300px; height: 300px;
            border-radius: 50%;
            background: rgba(255,255,255,0.05);
            bottom: -100px; right: -80px;
        }

        .brand-icon {
            width: 90px; height: 90px;
            background: rgba(255,255,255,0.15);
            border-radius: 28px;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.8rem;
            color: white;
            margin-bottom: 1.5rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
            position: relative; z-index: 1;
        }
        .brand-title {
            font-size: 2.8rem;
            font-weight: 800;
            color: white;
            letter-spacing: -1px;
            margin-bottom: 0.4rem;
            position: relative; z-index: 1;
        }
        .brand-sub {
            font-size: 0.9rem;
            color: rgba(255,255,255,0.8);
            text-align: center;
            max-width: 300px;
            line-height: 1.6;
            position: relative; z-index: 1;
        }

        .fitur-row {
            display: flex;
            gap: 0.75rem;
            margin-top: 2.5rem;
            position: relative; z-index: 1;
            flex-wrap: wrap;
            justify-content: center;
        }
        .fitur-item {
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.18);
            border-radius: 14px;
            padding: 0.6rem 1rem;
            color: #fff;
            font-size: 0.8rem;
            font-weight: 600;
            display: flex; align-items: center; gap: 6px;
            backdrop-filter: blur(8px);
        }

        /* ── Panel Kanan (Form) ── */
        .panel-kanan {
            flex: 1;
            background: #fff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 4rem 3.5rem;
            overflow-y: auto;
        }
        .login-header h2 {
            font-size: 2rem;
            font-weight: 800;
            color: var(--gelap);
            letter-spacing: -0.5px;
        }
        .login-header p {
            color: var(--abu);
            margin-top: 0.4rem;
            font-size: 0.95rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.875rem;
            color: #374151;
            margin-bottom: 0.4rem;
        }
        .input-group-custom {
            position: relative;
            margin-bottom: 1.2rem;
        }
        .input-group-custom .icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #adb5bd;
            font-size: 1rem;
            z-index: 2;
        }
        .input-group-custom input {
            width: 100%;
            height: 52px;
            border: 1.5px solid #e5e7eb;
            border-radius: 14px;
            padding: 0 16px 0 46px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 0.95rem;
            color: var(--gelap);
            background: #f9fafb;
            transition: all 0.2s;
            outline: none;
        }
        .input-group-custom input:focus {
            border-color: var(--hijau);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(46, 125, 50, 0.12);
        }
        .input-group-custom .toggle-pw {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #adb5bd;
            cursor: pointer;
            font-size: 1rem;
            z-index: 2;
            padding: 0;
        }
        .input-group-custom .toggle-pw:hover { color: var(--hijau); }

        .btn-login {
            width: 100%;
            height: 52px;
            background: linear-gradient(95deg, var(--hijau) 0%, var(--hijau-tua) 100%);
            border: none;
            border-radius: 14px;
            color: white;
            font-weight: 700;
            font-size: 1rem;
            font-family: 'Plus Jakarta Sans', sans-serif;
            cursor: pointer;
            transition: all 0.25s;
            letter-spacing: 0.3px;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.4);
        }
        .btn-login:active { transform: translateY(0); }
        .btn-login.loading { pointer-events: none; opacity: 0.8; }

        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 12px;
            padding: 0.85rem 1rem;
            color: #b91c1c;
            font-size: 0.875rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 1.2rem;
        }

        .divider {
            border: none;
            border-top: 1px solid #f3f4f6;
            margin: 1.5rem 0;
        }
        .foot-note {
            text-align: center;
            color: var(--abu);
            font-size: 0.8rem;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: var(--hijau-muda);
            color: var(--hijau-tua);
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 0.78rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
        }

        .link-kembali {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 1.4rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--hijau);
            text-decoration: none;
            transition: gap 0.15s;
        }
        .link-kembali:hover {
            color: var(--hijau-tua);
            gap: 9px;
        }

        /* Akses publik Expo (tanpa mengirim form login). */
        .visitor-divider {
            display: flex; align-items: center; gap: 12px;
            margin: 1.25rem 0 0.85rem;
            color: var(--abu); font-size: 0.78rem; font-weight: 600;
        }
        .visitor-divider::before, .visitor-divider::after {
            content: ''; flex: 1; height: 1px; background: #e5e7eb;
        }
        .btn-visitor {
            display: flex; align-items: center; justify-content: center;
            gap: 8px; width: 100%; min-height: 52px; padding: 12px;
            border: 1.5px solid var(--hijau); border-radius: 14px;
            background: #f5faf5; color: var(--hijau-tua);
            font-weight: 700; font-size: 0.92rem; text-decoration: none;
            transition: background 0.2s, box-shadow 0.2s;
        }
        .btn-visitor:hover { background: #e7f3e7; color: var(--hijau-tua); }
        .btn-visitor:focus-visible { outline: 3px solid var(--hijau); outline-offset: 3px; }
        .visitor-note {
            text-align: center; color: var(--abu); font-size: 0.78rem;
            line-height: 1.5; margin: 0.65rem 0 0;
        }
        /* Tetap dapat digulir pada layar pendek dan perangkat mobile. */
        body { overflow-y: auto; }
        @media (max-width: 768px), (max-height: 820px) {
            .panel-kanan { justify-content: flex-start; }
        }

        @media (max-width: 768px) {
            .panel-kiri { display: none; }
            .panel-kanan { padding: 2.5rem 1.5rem; }
        }
    </style>
</head>
<body>

    <!-- ── Panel Kiri: Branding ── -->
    <div class="panel-kiri">
        <div class="brand-icon">
            <i class="bi bi-flower2"></i>
        </div>
        <div class="brand-title"><?= e($systemName) ?></div>
        <div class="brand-sub">
            Sistem Monitoring dan Pengendalian Hidroponik — pantau larutan nutrisi, kontrol pompa, dan lihat kondisi tanaman dalam satu platform.
        </div>
        <div class="fitur-row">
            <span class="fitur-item"><i class="bi bi-droplet-half"></i> Monitoring pH &amp; TDS</span>
            <span class="fitur-item"><i class="bi bi-cpu"></i> Fuzzy Logic</span>
            <span class="fitur-item"><i class="bi bi-telegram"></i> Telegram</span>
        </div>
    </div>

    <!-- ── Panel Kanan: Form Login ── -->
    <div class="panel-kanan">
        <div style="max-width: 400px; width: 100%; margin: 0 auto;">

            <div class="login-header mb-4">
                <div class="role-badge">
                    <i class="bi bi-flower1"></i> Portal Hidroponik
                </div>
                <h2>Selamat Datang</h2>
                <p>Masuk ke dashboard <?= e($systemName) ?> dengan akun yang terdaftar.</p>
            </div>

            <?php if ($error): ?>
            <div class="alert-error">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= e($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="" id="formLogin" novalidate>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

                <!-- Email -->
                <label class="form-label" for="inputEmail">Email</label>
                <div class="input-group-custom">
                    <i class="bi bi-envelope icon"></i>
                    <input
                        type="email"
                        name="email"
                        id="inputEmail"
                        placeholder="Masukkan email"
                        value="<?= e($_POST['email'] ?? '') ?>"
                        required
                        autocomplete="email"
                    >
                </div>

                <!-- Password -->
                <label class="form-label" for="inputPassword">Password</label>
                <div class="input-group-custom">
                    <i class="bi bi-lock icon"></i>
                    <input
                        type="password"
                        name="password"
                        id="inputPassword"
                        placeholder="Masukkan password"
                        required
                        autocomplete="current-password"
                    >
                    <button type="button" class="toggle-pw" onclick="togglePassword()" id="btnToggle" aria-label="Tampilkan password">
                        <i class="bi bi-eye" id="ikonMata"></i>
                    </button>
                </div>

                <button type="submit" class="btn-login" id="btnLogin">
                    <i class="bi bi-box-arrow-in-right"></i>
                    Masuk ke Dashboard
                </button>
            </form>

            <div class="visitor-divider" aria-hidden="true">ATAU</div>
            <a href="pengunjung/" class="btn-visitor">
                <i class="bi bi-people" aria-hidden="true"></i>
                Masuk sebagai Pengunjung
            </a>
            <p class="visitor-note">Tanpa akun &middot; Live Monitoring Expo &middot; Hanya melihat data</p>


            <a href="index.php" class="link-kembali">
                <i class="bi bi-arrow-left"></i> Kembali ke Halaman Utama
            </a>

            <hr class="divider">

            <p class="foot-note"><?= e($systemName) ?> · Smart Garden PTC</p>

        </div>
    </div>

<script>
    function togglePassword() {
        const input = document.getElementById('inputPassword');
        const ikon  = document.getElementById('ikonMata');
        if (input.type === 'password') {
            input.type = 'text';
            ikon.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            ikon.className = 'bi bi-eye';
        }
    }

    document.getElementById('formLogin').addEventListener('submit', function () {
        const btn = document.getElementById('btnLogin');
        btn.classList.add('loading');
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Memverifikasi...';
    });
</script>

</body>
</html>