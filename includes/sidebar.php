<?php

/*
|--------------------------------------------------------------------------
| SmartGrow - Sidebar
|--------------------------------------------------------------------------
| Contoh sebelum include:
|
| $activePage = 'dashboard';
| require __DIR__ . '/includes/sidebar.php';
|
*/

$activePage = $activePage ?? '';


/*
|--------------------------------------------------------------------------
| Nama brand Smart Garden
|--------------------------------------------------------------------------
| Nama diambil dari devices.device_name untuk device SG-001.
| Jika query gagal / belum tersedia, fallback ke "SmartGrow".
*/
$sidebarBrandName = 'SmartGrow';

if (function_exists('db')) {

    try {

        $sidebarBrandStmt =
            db()->prepare("
                SELECT device_name
                FROM devices
                WHERE device_code = ?
                LIMIT 1
            ");

        $sidebarBrandStmt->execute([
            'SG-001'
        ]);

        $sidebarBrandValue =
            trim(
                (string)(
                    $sidebarBrandStmt->fetchColumn()
                    ?: ''
                )
            );

        if ($sidebarBrandValue !== '') {
            $sidebarBrandName =
                $sidebarBrandValue;
        }

    } catch (Throwable $e) {
        // Tetap gunakan SmartGrow sebagai fallback.
    }
}

$sidebarSessionUser =
    $_SESSION['user']
    ?? [];

$sidebarUserName =
    $sidebarSessionUser['full_name']
    ?? $sidebarSessionUser['username']
    ?? $_SESSION['full_name']
    ?? $_SESSION['username']
    ?? 'Admin';

$sidebarUserRole =
    normalize_role(
        $sidebarSessionUser['role']
        ?? $_SESSION['role']
        ?? 'PETUGAS'
    );

$sidebarIsSuperadmin =
    $sidebarUserRole === 'SUPERADMIN';

$sidebarFooterName =
    $sidebarIsSuperadmin
        ? 'Super Administrator'
        : (
            trim((string)$sidebarUserName) !== ''
                ? (string)$sidebarUserName
                : 'Petugas'
        );

$sidebarFooterRole =
    $sidebarIsSuperadmin
        ? 'Super Admin'
        : 'Petugas';

$sidebarInitial =
    strtoupper(
        substr(
            trim((string)$sidebarFooterName),
            0,
            1
        )
    );

if ($sidebarInitial === '') {
    $sidebarInitial = 'A';
}

?>

<aside class="sisi" id="sisi">

    <!-- LOGO -->

    <a class="merek" href="dashboard.php">

        <i class="bi bi-flower2"></i>

        <?= e($sidebarBrandName) ?>

    </a>

    <div class="sidebar-scroll-area <?= $sidebarIsSuperadmin ? 'role-superadmin' : 'role-petugas' ?>">


    <!-- DASHBOARD -->

    <a
        class="menu <?= $activePage === 'dashboard' ? 'aktif' : '' ?>"
        href="dashboard.php"
    >

        <i class="bi bi-speedometer2"></i>

        Dashboard

    </a>


    <!-- MONITORING -->

    <div class="grup">
        Monitoring
    </div>


    <a
        class="menu <?= $activePage === 'monitoring' ? 'aktif' : '' ?>"
        href="monitoring.php"
    >

        <i class="bi bi-moisture"></i>

        Sensor

    </a>


    <a
        class="menu <?= $activePage === 'grafik' ? 'aktif' : '' ?>"
        href="grafik.php"
    >

        <i class="bi bi-graph-up"></i>

        Grafik

    </a>


    <a
        class="menu <?= $activePage === 'tanaman' ? 'aktif' : '' ?>"
        href="tanaman.php"
    >

        <i class="bi bi-flower3"></i>

        Tanaman

    </a>


    <!-- OTOMASI -->

    <div class="grup">
        Otomasi
    </div>


    <a
        class="menu <?= $activePage === 'prediksi' ? 'aktif' : '' ?>"
        href="prediksi.php"
    >

        <i class="bi bi-stars"></i>

        Prediksi Penyiraman

    </a>


    <a
        class="menu <?= $activePage === 'jadwal' ? 'aktif' : '' ?>"
        href="jadwal.php"
    >

        <i class="bi bi-calendar-check"></i>

        Jadwal Penyiraman

    </a>


    <a
        class="menu <?= $activePage === 'status_pompa' ? 'aktif' : '' ?>"
        href="status_pompa.php"
    >

        <i class="bi bi-water"></i>

        Status Pompa

    </a>


    <!-- SISTEM -->

    <div class="grup">
        Sistem
    </div>


    <a
        class="menu <?= $activePage === 'cuaca' ? 'aktif' : '' ?>"
        href="cuaca.php"
    >

        <i class="bi bi-cloud-sun"></i>

        Cuaca

    </a>


    <a
        class="menu <?= $activePage === 'history' ? 'aktif' : '' ?>"
        href="history.php"
    >

        <i class="bi bi-clock-history"></i>

        Riwayat Sensor

    </a>


    <?php if ($sidebarIsSuperadmin): ?>

        <!-- ADMINISTRASI -->

        <div class="grup">
            Administrasi
        </div>

        <a
            class="menu <?= $activePage === 'kelola_user' ? 'aktif' : '' ?>"
            href="kelola_user.php"
        >

            <i class="bi bi-people"></i>

            Kelola User

        </a>


        <a
            class="menu <?= $activePage === 'audit_log' ? 'aktif' : '' ?>"
            href="audit_log.php"
        >

            <i class="bi bi-journal-text"></i>

            Audit Log

        </a>

    <?php endif; ?>



    </div>

    <!-- USER / LOGIN SEBAGAI -->

    <div class="sidebar-account">

        <div class="sidebar-login-label">
            Login sebagai:
        </div>

        <div class="sidebar-login-user">

            <div class="sidebar-login-avatar">
                <?= e($sidebarInitial) ?>
            </div>

            <div class="sidebar-login-copy">

                <div class="sidebar-login-name">
                    <?= e($sidebarFooterName) ?>
                </div>

                <div class="sidebar-login-role">

                    <i class="bi bi-stars"></i>

                    <?= e($sidebarFooterRole) ?>

                </div>

            </div>

        </div>


        <a
            class="sidebar-login-logout"
            href="logout.php"
        >

            <i class="bi bi-box-arrow-left"></i>

            Keluar

        </a>

    </div>

</aside>

<style>
/* =========================================================
   SMARTGROW SIDEBAR FOOTER - REFERENSI SIDORAH
========================================================= */

#sisi,
.sisi {
    height: 100vh !important;
    min-height: 100vh !important;
    display: flex !important;
    flex-direction: column !important;
    overflow: hidden !important;
}

/* Logo tidak ikut scroll */
#sisi .merek,
.sisi .merek {
    flex: 0 0 auto;
}

/* Area menu utama dapat discroll */
.sidebar-scroll-area {
    flex: 1 1 auto;
    min-height: 0;

    overflow-y: scroll;
    overflow-x: hidden;

    padding-bottom: 14px;

    scrollbar-width: thin;
    scrollbar-color:
        rgba(215,222,218,.72)
        rgba(255,255,255,.03);
}

.sidebar-scroll-area::-webkit-scrollbar {
    width: 9px;
}

.sidebar-scroll-area::-webkit-scrollbar-track {
    background: rgba(255,255,255,.03);
}

.sidebar-scroll-area::-webkit-scrollbar-thumb {
    background: rgba(215,222,218,.72);
    border-radius: 999px;
    border: 2px solid #0b2418;
}

.sidebar-scroll-area::-webkit-scrollbar-thumb:hover {
    background: rgba(238,242,239,.92);
}

.sidebar-scroll-area .menu,
.sidebar-scroll-area .grup {
    flex-shrink: 0;
}


/*
|--------------------------------------------------------------------------
| FIX SCROLL ROLE PETUGAS
|--------------------------------------------------------------------------
| Menu PETUGAS lebih sedikit daripada SUPERADMIN sehingga secara alami
| tidak melebihi tinggi area scroll. Tambahan ruang bawah ini membuat
| area menu tetap benar-benar bisa digulir seperti SIDORAH, sementara
| footer "Login sebagai" tetap diam di bawah.
*/
.sidebar-scroll-area.role-petugas {
    padding-bottom: 110px;
}

/* SUPERADMIN cukup memakai jarak normal karena menunya memang lebih panjang. */
.sidebar-scroll-area.role-superadmin {
    padding-bottom: 14px;
}

/* Footer login tetap di bawah */
.sidebar-account {
    flex: 0 0 auto;
    padding: 10px 12px 11px;
    background: #183026;
    border-top: 1px solid rgba(255,255,255,.08);
    box-shadow: 0 -7px 18px rgba(0,0,0,.12);
}

/* "Login sebagai:" seperti SIDORAH */
.sidebar-login-label {
    margin-bottom: 7px;
    color: #72877b;
    font-size: 9px;
    font-weight: 500;
}

/* Baris user */
.sidebar-login-user {
    display: flex;
    align-items: center;
    gap: 9px;
    min-width: 0;
}

/* Avatar 28x28 seperti snippet SIDORAH */
.sidebar-login-avatar {
    width: 28px;
    height: 28px;
    flex: 0 0 28px;

    border-radius: 50%;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #2d9a55;
    color: #fff;

    font-size: 10px;
    font-weight: 700;
}

/* Nama + role */
.sidebar-login-copy {
    min-width: 0;
    flex: 1;
    overflow: hidden;
}

.sidebar-login-name {
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.15;

    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Badge role kecil seperti SIDORAH */
.sidebar-login-role {
    width: fit-content;
    max-width: 100%;

    margin-top: 3px;
    padding: 2px 6px;

    display: inline-flex;
    align-items: center;
    gap: 3px;

    border-radius: 999px;

    background: #0e1d17;
    border: 1px solid rgba(255,255,255,.12);

    color: #f0f5f2;

    font-size: 7px;
    font-weight: 800;
    line-height: 1.2;

    white-space: nowrap;
}

.sidebar-login-role i {
    color: #7bd49b;
    font-size: 7px;
}

/* Logout tetap tersedia, tetapi lebih compact */
.sidebar-login-logout {
    margin-top: 8px;
    padding: 8px 6px 0;

    border-top: 1px solid rgba(255,255,255,.055);

    display: flex;
    align-items: center;
    gap: 9px;

    color: #b7c8bf;
    text-decoration: none;

    font-size: 11px;
}

.sidebar-login-logout:hover {
    color: #fff;
}

.sidebar-login-logout i {
    color: #8fc49f;
}

/* Layar pendek tetap aman */
@media (max-height: 720px) {

    .sidebar-account {
        padding-top: 8px;
        padding-bottom: 8px;
    }

    .sidebar-login-label {
        margin-bottom: 5px;
    }

    .sidebar-login-logout {
        margin-top: 6px;
        padding-top: 6px;
    }
}
</style>
