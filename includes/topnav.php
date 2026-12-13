<?php
/**
 * SmartGrow reusable top navigation.
 * Dipakai oleh Dashboard, Monitoring, Grafik, Tanaman,
 * Prediksi, Jadwal Penyiraman, Status Pompa, Cuaca, dan Riwayat Sensor.
 */

$topNavUserName =
    $user['name']
    ?? $user['full_name']
    ?? $user['username']
    ?? 'Admin';

$topNavRole =
    strtoupper(
        (string)(
            $user['role']
            ?? 'ADMIN'
        )
    );


$topNavRoleNormalized =
    match ($topNavRole) {
        'ADMIN' => 'SUPERADMIN',
        'USER'  => 'PETUGAS',
        default => $topNavRole
    };

$topNavIsSuperadmin =
    $topNavRoleNormalized === 'SUPERADMIN';

$topNavInitial =
    strtoupper(
        mb_substr(
            trim((string)$topNavUserName),
            0,
            1
        )
    );

if ($topNavInitial === '') {
    $topNavInitial = 'A';
}

$topNavStatusText =
    $topNavStatusText
    ?? null;

$topNavStatusClass =
    $topNavStatusClass
    ?? 'na';

$topNavStatusId =
    $topNavStatusId
    ?? null;

$topNavExtraActions =
    $topNavExtraActions
    ?? '';
?>

<style>
.smart-topnav{
    min-height:72px;
    padding:0 20px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:18px;
    background:#0b2418;
    color:#fff;
    border-bottom:1px solid rgba(255,255,255,.08);
    position:sticky;
    top:0;
    z-index:1040;
    box-shadow:0 8px 22px rgba(0,0,0,.08)
}
.smart-topnav-left,.smart-topnav-actions{
    display:flex;align-items:center;gap:14px;min-width:0
}
.smart-menu-btn,.smart-icon-btn{
    width:40px;height:40px;border:0;border-radius:10px;
    background:transparent;color:#dce6df;display:grid;
    place-items:center;font-size:20px;transition:.2s ease
}
.smart-menu-btn:hover,.smart-icon-btn:hover{
    background:rgba(255,255,255,.08);color:#fff
}
.smart-topnav-page{min-width:0}
.smart-topnav-title{
    font-size:16px;font-weight:800;white-space:nowrap;
    overflow:hidden;text-overflow:ellipsis
}
.smart-topnav-subtitle{
    margin-top:2px;color:#9fb0a7;font-size:11px;
    white-space:nowrap;overflow:hidden;text-overflow:ellipsis
}
.smart-search{
    width:min(390px,34vw);height:40px;background:#fff;
    border-radius:999px;display:flex;align-items:center;
    position:relative;box-shadow:inset 0 0 0 1px #dce4de
}
.smart-search>i{color:#819087;margin-left:14px;font-size:14px}
.smart-search input{
    flex:1;min-width:0;height:100%;border:0;outline:0;
    background:transparent;padding:0 10px;font-size:13px;color:#1a2c21
}
.smart-search input::placeholder{color:#92a098}
.smart-search button{
    width:43px;height:40px;border:0;border-radius:0 999px 999px 0;
    background:#2d8a4e;color:#fff;display:grid;place-items:center
}
.smart-search button:hover{background:#237640}
.smart-search-results{
    display:none;position:absolute;left:0;right:0;top:48px;
    background:#fff;border:1px solid #e1e8e3;border-radius:14px;
    box-shadow:0 16px 34px rgba(15,34,24,.16);
    overflow:hidden;padding:6px;z-index:1070
}
.smart-search-results.show{display:block}
.smart-search-results a{
    display:flex;align-items:center;gap:10px;padding:10px 11px;
    border-radius:9px;text-decoration:none;color:#21352a;
    font-size:12px;font-weight:700
}
.smart-search-results a:hover{background:#f1f8f3;color:#1f6a3d}
.smart-search-results i{color:#2d8a4e}
.smart-search-empty{padding:12px;color:#7b8981;font-size:12px;text-align:center}
.smart-top-status{display:flex;align-items:center;gap:8px}
.smart-top-status .pill{
    display:inline-flex;align-items:center;gap:.32rem;border-radius:999px;
    padding:.36rem .68rem;font-size:.68rem;font-weight:800;
    border:1px solid transparent;white-space:nowrap
}
.smart-top-status .pill.ok{background:#dff4e6;color:#1f7a45}
.smart-top-status .pill.bad{background:#fde5e2;color:#b23b35}
.smart-top-status .pill.warn{background:#fff1d8;color:#9b670f}
.smart-top-status .pill.na{background:#313936;color:#d1dbd5;border-color:#424c47}
.smart-icon-btn{position:relative}
.smart-notification-dot{
    position:absolute;width:7px;height:7px;border-radius:50%;
    background:#ef5350;right:7px;top:8px;
    box-shadow:0 0 0 3px #0b2418
}
.smart-user-menu{position:relative}
.smart-user-button{
    border:0;background:transparent;color:#fff;display:flex;
    align-items:center;gap:9px;border-radius:12px;padding:5px 8px;transition:.2s
}
.smart-user-button:hover{background:rgba(255,255,255,.07)}
.smart-avatar{
    width:34px;height:34px;border-radius:50%;display:grid;place-items:center;
    background:#2d8a4e;color:#fff;font-weight:800;font-size:12px
}
.smart-avatar.large{width:42px;height:42px}
.smart-user-copy{display:flex;flex-direction:column;align-items:flex-start;line-height:1.15}
.smart-user-copy strong{font-size:12px}
.smart-user-copy small{margin-top:3px;font-size:9px;color:#9fb0a7}
.smart-chevron{font-size:11px;color:#a7b5ad}
.smart-user-dropdown{
    display:none;position:absolute;right:0;top:50px;width:220px;
    background:#fff;border:1px solid #e2e9e4;border-radius:14px;
    box-shadow:0 18px 38px rgba(15,34,24,.18);padding:7px;z-index:1070
}
.smart-user-dropdown.show{display:block}
.smart-user-dropdown-head{display:flex;align-items:center;gap:10px;padding:10px 9px 12px}
.smart-user-dropdown-head div{display:flex;flex-direction:column;min-width:0}
.smart-user-dropdown-head strong{font-size:12px;color:#183326}
.smart-user-dropdown-head span{font-size:9px;color:#7e8b84;margin-top:3px}
.smart-user-role-badge{
    display:inline-flex!important;align-items:center;gap:4px;width:max-content;
    margin-top:5px!important;padding:3px 7px;border-radius:999px;
    background:#e8f5ec;color:#237640!important;font-size:8px!important;
    font-weight:800;line-height:1.2
}
.smart-user-role-badge.petugas{background:#eaf2ff;color:#3b67a3!important}
.smart-user-dropdown-label{
    padding:7px 10px 4px;color:#91a097;font-size:8px;font-weight:800;
    text-transform:uppercase;letter-spacing:.08em
}
.smart-user-dropdown a{
    display:flex;align-items:center;gap:10px;padding:10px;border-radius:9px;
    text-decoration:none;color:#31463a;font-size:12px;font-weight:700
}
.smart-user-dropdown a:hover{background:#f2f8f4;color:#1f6a3d}
.smart-user-dropdown a.danger{color:#b23b35}
.smart-user-dropdown a.danger:hover{background:#fff0ef}
.smart-user-separator{height:1px;background:#edf1ee;margin:5px 4px}

/* Hamburger desktop: sidebar disembunyikan dan konten melebar */
body.sg-sidebar-collapsed #sisi,
body.sg-sidebar-collapsed .sisi,
body.sg-sidebar-collapsed .sidebar{
    transform:translateX(-100%) !important;
}
body.sg-sidebar-collapsed .isi,
body.sg-sidebar-collapsed .main{
    margin-left:0 !important;
    width:100% !important;
}

/* pastikan transisi sidebar halus */
#sisi,.sisi,.sidebar,.isi,.main{
    transition:transform .25s ease,margin-left .25s ease,width .25s ease
}

@media(max-width:991px){
    .smart-topnav{padding:0 12px}
    .smart-search{width:min(300px,42vw)}
    .smart-topnav-subtitle{display:none}
    .smart-user-copy{display:none}
    .smart-top-status{display:none}
}
@media(max-width:650px){
    .smart-search{display:none}
    .smart-topnav-title{font-size:14px}
}
</style>

<header class="smart-topnav">

    <div class="smart-topnav-left">

        <button
            type="button"
            class="smart-menu-btn"
            id="btnMenu"
            aria-label="Buka atau tutup sidebar">
            <i class="bi bi-list"></i>
        </button>

        <div class="smart-topnav-page">
            <div class="smart-topnav-title">
                <?= htmlspecialchars(
                    $topNavTitle ?? 'SmartGrow',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

            <?php if (!empty($topNavSubtitle)): ?>
                <div class="smart-topnav-subtitle">
                    <?= htmlspecialchars(
                        $topNavSubtitle,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </div>
            <?php endif; ?>
        </div>

    </div>


    <div class="smart-topnav-actions">

        <div class="smart-search">
            <i class="bi bi-search"></i>

            <input
                type="search"
                id="smartSearchInput"
                placeholder="Cari menu, sensor, tanaman..."
                autocomplete="off">

            <button
                type="button"
                id="smartSearchButton"
                aria-label="Cari">
                <i class="bi bi-search"></i>
            </button>

            <div
                class="smart-search-results"
                id="smartSearchResults">
            </div>
        </div>


        <?php if ($topNavExtraActions !== ''): ?>
            <div class="smart-top-extra">
                <?= $topNavExtraActions ?>
            </div>
        <?php endif; ?>


        <?php if ($topNavStatusText !== null): ?>
            <div class="smart-top-status">
                <span
                    class="pill <?= htmlspecialchars(
                        (string)$topNavStatusClass,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    <?php if ($topNavStatusId): ?>
                        id="<?= htmlspecialchars(
                            (string)$topNavStatusId,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    <?php endif; ?>>
                    <?= htmlspecialchars(
                        (string)$topNavStatusText,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>
            </div>
        <?php endif; ?>


        <button
            type="button"
            class="smart-icon-btn"
            title="Notifikasi">
            <i class="bi bi-bell"></i>
            <span class="smart-notification-dot"></span>
        </button>


        <div class="smart-user-menu">

            <button
                type="button"
                class="smart-user-button"
                id="smartUserButton">

                <span class="smart-avatar">
                    <?= htmlspecialchars(
                        $topNavInitial,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

                <span class="smart-user-copy">
                    <strong>
                        <?= htmlspecialchars(
                            (string)$topNavUserName,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </strong>
                    <small>
                        <?= htmlspecialchars(
                            $topNavRoleNormalized,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </small>
                </span>

                <i class="bi bi-chevron-down smart-chevron"></i>
            </button>


            <div
                class="smart-user-dropdown"
                id="smartUserDropdown">

                <div class="smart-user-dropdown-head">

                    <span class="smart-avatar large">
                        <?= htmlspecialchars(
                            $topNavInitial,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </span>

                    <div>

                        <strong>
                            <?= htmlspecialchars(
                                (string)$topNavUserName,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </strong>

                        <span class="smart-user-role-badge <?= $topNavRoleNormalized === 'PETUGAS' ? 'petugas' : '' ?>">

                            <i class="bi <?= $topNavIsSuperadmin ? 'bi-stars' : 'bi-person-badge-fill' ?>"></i>

                            <?= htmlspecialchars(
                                $topNavRoleNormalized,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        </span>

                    </div>

                </div>


                <div class="smart-user-separator"></div>

                <div class="smart-user-dropdown-label">
                    Akun
                </div>

                <a href="profil.php">
                    <i class="bi bi-person-circle"></i>
                    Profil Saya
                </a>

                <?php if ($topNavIsSuperadmin): ?>

                    <a href="pengaturan.php">
                        <i class="bi bi-gear"></i>
                        Pengaturan
                    </a>

                    <a href="audit_log.php">
                        <i class="bi bi-journal-text"></i>
                        Audit Log
                    </a>

                <?php endif; ?>


                <div class="smart-user-separator"></div>

                <a
                    href="logout.php"
                    class="danger">

                    <i class="bi bi-box-arrow-right"></i>

                    Keluar

                </a>
            </div>

        </div>

    </div>

</header>


<script>
(() => {

    const pages = [
        ['Dashboard','dashboard beranda home','dashboard.php','bi-speedometer2'],
        ['Sensor','sensor monitoring kelembapan ph air','monitoring.php','bi-moisture'],
        ['Grafik','grafik chart kelembapan','grafik.php','bi-graph-up'],
        ['Tanaman','tanaman pot kangkung pakcoy','tanaman.php','bi-flower1'],
        ['Prediksi Penyiraman','prediksi penyiraman otomatis auto','prediksi.php','bi-stars'],
        ['Jadwal Penyiraman','jadwal penyiraman schedule waktu pompa otomatis','jadwal.php','bi-calendar-check'],
        ['Status Pompa','pompa status command auto manual','status_pompa.php','bi-water'],
        ['Cuaca','cuaca hujan suhu kelembapan parepare','cuaca.php','bi-cloud-sun'],
        ['Riwayat Sensor','riwayat history sensor data','history.php','bi-clock-history']
    ];

    const input =
        document.getElementById(
            'smartSearchInput'
        );

    const results =
        document.getElementById(
            'smartSearchResults'
        );

    const searchButton =
        document.getElementById(
            'smartSearchButton'
        );

    const userButton =
        document.getElementById(
            'smartUserButton'
        );

    const dropdown =
        document.getElementById(
            'smartUserDropdown'
        );

    const menuButton =
        document.getElementById(
            'btnMenu'
        );


    function escapeHtml(value) {
        return String(value)
            .replaceAll('&','&amp;')
            .replaceAll('<','&lt;')
            .replaceAll('>','&gt;')
            .replaceAll('"','&quot;')
            .replaceAll("'","&#039;");
    }


    function renderSearch() {

        if (!input || !results) {
            return;
        }

        const q =
            input.value
                .trim()
                .toLowerCase();

        if (!q) {
            results.classList.remove('show');
            results.innerHTML = '';
            return;
        }

        const matched =
            pages.filter(
                p =>
                    (
                        p[0]
                        + ' '
                        + p[1]
                    )
                    .toLowerCase()
                    .includes(q)
            )
            .slice(0,6);

        results.innerHTML =
            matched.length

                ? matched.map(
                    p => `
                        <a href="${escapeHtml(p[2])}">
                            <i class="bi ${escapeHtml(p[3])}"></i>
                            <span>${escapeHtml(p[0])}</span>
                        </a>
                    `
                ).join('')

                : '<div class="smart-search-empty">'
                    + 'Menu tidak ditemukan'
                    + '</div>';

        results.classList.add('show');
    }


    function toggleSidebar() {

        const sidebar =
            document.querySelector(
                '#sisi, .sisi, .sidebar'
            );

        if (!sidebar) {
            return;
        }

        if (
            window.matchMedia(
                '(max-width: 991px)'
            ).matches
        ) {

            sidebar.classList.toggle(
                'buka'
            );

            return;
        }

        document.body.classList.toggle(
            'sg-sidebar-collapsed'
        );
    }


    menuButton?.addEventListener(
        'click',
        event => {

            event.preventDefault();
            event.stopPropagation();

            toggleSidebar();
        }
    );


    input?.addEventListener(
        'input',
        renderSearch
    );


    input?.addEventListener(
        'keydown',
        event => {

            if (event.key === 'Enter') {

                event.preventDefault();

                results
                    ?.querySelector('a')
                    ?.click();
            }
        }
    );


    searchButton?.addEventListener(
        'click',
        () => {

            renderSearch();

            results
                ?.querySelector('a')
                ?.click();
        }
    );


    userButton?.addEventListener(
        'click',
        event => {

            event.stopPropagation();

            dropdown
                ?.classList
                .toggle('show');
        }
    );


    document.addEventListener(
        'click',
        event => {

            if (
                !event.target.closest(
                    '.smart-search'
                )
            ) {
                results
                    ?.classList
                    .remove('show');
            }

            if (
                !event.target.closest(
                    '.smart-user-menu'
                )
            ) {
                dropdown
                    ?.classList
                    .remove('show');
            }

            if (
                window.matchMedia(
                    '(max-width: 991px)'
                ).matches
                && !event.target.closest(
                    '#sisi, .sisi, .sidebar, .smart-menu-btn'
                )
            ) {

                document
                    .querySelector(
                        '#sisi, .sisi, .sidebar'
                    )
                    ?.classList
                    .remove('buka');
            }
        }
    );

})();
</script>
