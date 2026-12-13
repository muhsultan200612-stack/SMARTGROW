<?php
/**
 * SmartGrow - Smart Garden PTC
 * File: jadwal.php
 * Deskripsi: Halaman kelola jadwal penyiraman otomatis (khusus admin).
 * Data: api/jadwal.php (GET list, POST create/update/toggle/delete)
 */
require_once __DIR__ . '/includes/auth.php';

$user = require_admin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Penyiraman — SmartGrow</title>

    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --gelap:     #10231a;
            --gelap-2:   #17342a;
            --hijau:     #2e7d32;
            --hijau-tua: #1b5e20;
            --daun:      #66bb6a;
            --kertas:    #f4f7f3;
            --garis:     #e2e9e1;
            --ink:       #14261c;
            --mut:       #61716a;
            --ok:   #1b7a3a;  --ok-bg:   #dff3e4;
            --warn: #9a5b00;  --warn-bg: #fdeccb;
            --bad:  #b3261e;  --bad-bg:  #fbdad7;
            --na:   #5d6b73;  --na-bg:   #e8ecee;
            --sisi: 248px;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background:
                radial-gradient(circle at 85% 0%, rgba(69,168,103,.08), transparent 24rem),
                #f5f8f4;
            color: var(--ink);
        }
        :focus-visible { outline: 3px solid var(--daun); outline-offset: 2px; }

        /* Sidebar memakai assets/css/sidebar.css seperti Dashboard */

        /* ── Konten ── */
        .isi {
            margin-left: var(--sisi);
            min-height: 100vh;
        }

        .halaman {
            padding: 1.5rem 1.55rem 3rem;
            max-width: 1600px;
            margin: 0 auto;
        }

        /* Kartu informasi */
        .info-jadwal {
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #ffffff 0%, #fbfefb 100%);
            border: 1px solid #dfe8df;
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: 0 6px 20px rgba(20, 50, 32, .045);
        }

        .info-jadwal::after {
            content: '';
            position: absolute;
            width: 110px;
            height: 110px;
            right: -42px;
            top: -46px;
            border-radius: 50%;
            background: rgba(102,187,106,.10);
        }

        .info-jadwal .info-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            border-radius: 11px;
            display: grid;
            place-items: center;
            background: #e9f6ed;
            color: #287b43;
            font-size: 17px;
        }

        .info-jadwal .sub {
            color: #5f7067;
            font-size: .82rem;
            line-height: 1.7;
        }

        /* Panel utama */
        .panel {
            background: #fff;
            border: 1px solid #dfe8df;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 8px 24px rgba(20, 50, 32, .05);
        }

        .panel-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            padding-bottom: 15px;
            margin-bottom: 15px;
            border-bottom: 1px solid #edf1ed;
        }

        .panel-title-wrap {
            display: flex;
            align-items: center;
            gap: 11px;
        }

        .panel-title-icon {
            width: 38px;
            height: 38px;
            flex: 0 0 38px;
            border-radius: 11px;
            display: grid;
            place-items: center;
            background: #edf8f0;
            color: #2e7d32;
            font-size: 16px;
        }

        .panel h2 {
            font-size: 1rem;
            font-weight: 800;
            margin: 0;
            color: #173225;
        }

        .panel .sub {
            color: var(--mut);
            font-size: .78rem;
            margin-top: 2px;
        }

        #jumlahJadwal {
            display: inline-flex;
            align-items: center;
            min-height: 27px;
            padding: 4px 10px;
            border-radius: 999px;
            background: #eef6f0;
            color: #36714a;
            font-size: .72rem;
            font-weight: 700;
        }

        /* Kartu jadwal */
        .kartu-jadwal {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 14px 16px;
            border: 1px solid var(--garis);
            border-radius: 13px;
            margin-bottom: .7rem;
            flex-wrap: wrap;
            transition: .18s ease;
        }

        .kartu-jadwal:hover {
            border-color: #c9dccd;
            box-shadow: 0 7px 18px rgba(31, 82, 49, .06);
            transform: translateY(-1px);
        }

        .kartu-jadwal .jam {
            font-size: 1.35rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            min-width: 80px;
            color: #1e6d38;
        }

        .kartu-jadwal .info {
            flex: 1;
            min-width: 180px;
        }

        .kartu-jadwal .info .label {
            font-weight: 800;
            color: #1b3024;
        }

        .kartu-jadwal .info .ket {
            color: var(--mut);
            font-size: .79rem;
            margin-top: 3px;
        }

        .kartu-jadwal .aksi {
            display: flex;
            gap: .4rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            border-radius: 30px;
            padding: 4px 10px;
            font-size: .72rem;
            font-weight: 800;
            white-space: nowrap;
        }

        .pill::before {
            content: '';
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .pill.ok { background: var(--ok-bg); color: var(--ok); }
        .pill.na { background: var(--na-bg); color: var(--na); }

        /* Empty state */
        .kosong {
            min-height: 210px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-align: center;
            color: #6b7a72;
            font-size: .86rem;
            border: 1px dashed #d8e3da;
            border-radius: 13px;
            background: linear-gradient(180deg, #fbfdfb 0%, #f7faf7 100%);
            padding: 28px 20px;
        }

        .kosong::before {
            content: '\F1E5';
            font-family: "bootstrap-icons";
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: #eaf6ed;
            color: #378754;
            font-size: 21px;
            margin-bottom: 2px;
        }

        .form-check-input:checked {
            background-color: var(--hijau);
            border-color: var(--hijau);
        }

        .btn-hijau {
            background: #2d8a4e;
            border-color: #2d8a4e;
            color: #fff;
            border-radius: 9px;
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(45,138,78,.14);
        }

        .btn-hijau:hover {
            background: #237640;
            border-color: #237640;
            color: #fff;
        }

        /* Modal agar konsisten */
        .modal-content {
            border: 0;
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(17, 48, 30, .18);
        }

        .modal-header,
        .modal-footer {
            border-color: #edf1ee;
        }

        .form-control {
            border-color: #dce5de;
            border-radius: 10px;
        }

        .form-control:focus {
            border-color: #66bb6a;
            box-shadow: 0 0 0 .2rem rgba(102,187,106,.15);
        }

        @media (max-width: 1199px) {
            .halaman {
                padding: 1.25rem 1.25rem 2.5rem;
            }
        }

        @media (max-width: 991px) {
            .isi {
                margin-left: 0;
            }

            .halaman {
                padding: 1rem;
            }
        }

        @media (max-width: 600px) {
            .halaman { padding: .8rem; }
            .info-jadwal,
            .panel { padding: 15px; border-radius: 14px; }

            .panel-head {
                align-items: flex-start;
            }

            .kartu-jadwal {
                align-items: flex-start;
            }

            .kartu-jadwal .aksi {
                width: 100%;
                justify-content: flex-end;
            }
        }
    
        /* ===== MODAL JADWAL ===== */
        #modalJadwal .modal-dialog {
            max-width: 560px;
        }

        #modalJadwal .modal-content {
            overflow: hidden;
            border: 1px solid rgba(20, 62, 37, .08);
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 26px 70px rgba(14, 45, 28, .22);
        }

        #modalJadwal .modal-header {
            padding: 18px 20px;
            background: linear-gradient(180deg, #ffffff 0%, #fbfdfb 100%);
            border-bottom: 1px solid #edf1ee;
        }

        #modalJadwal .modal-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.05rem;
            font-weight: 800;
            color: #173225;
        }

        #modalJadwal .modal-title::before {
            content: '\F1E5';
            font-family: "bootstrap-icons";
            width: 34px;
            height: 34px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: #e9f6ed;
            color: #2d8a4e;
            font-size: 15px;
        }

        #modalJadwal .modal-body {
            padding: 20px;
        }

        #modalJadwal .form-label {
            margin-bottom: 7px;
            color: #294235;
            font-size: .79rem;
            font-weight: 700;
        }

        #modalJadwal .form-control,
        #modalJadwal .input-group-text {
            min-height: 42px;
            border-color: #dce6df;
        }

        #modalJadwal .form-control {
            padding: 9px 12px;
            border-radius: 10px;
            font-size: .88rem;
        }

        #modalJadwal .input-group .form-control {
            border-radius: 10px 0 0 10px;
        }

        #modalJadwal .input-group-text {
            border-radius: 0 10px 10px 0;
            background: #f6f9f6;
            color: #6a786f;
            font-size: .76rem;
        }

        #modalJadwal .form-control:focus {
            border-color: #4fa96d;
            box-shadow: 0 0 0 3px rgba(79,169,109,.13);
        }

        #modalJadwal .jadwal-field {
            margin-bottom: 18px;
        }

        #modalJadwal .jadwal-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
            margin-bottom: 18px;
        }

        #modalJadwal .hari-section {
            padding: 14px;
            border: 1px solid #e3ebe5;
            border-radius: 12px;
            background: #f9fbf9;
        }

        #modalJadwal #grupHari {
            display: grid !important;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 6px;
            width: 100%;
        }

        #modalJadwal #grupHari > div {
            min-width: 0;
        }

        #modalJadwal #grupHari .btn {
            width: 100%;
            min-width: 0;
            padding: 7px 4px;
            border-radius: 8px !important;
            font-size: .71rem;
            font-weight: 700;
        }

        #modalJadwal #grupHari .btn-check + .btn {
            border-color: #cfe0d3;
            color: #4a6555;
            background: #fff;
        }

        #modalJadwal #grupHari .btn-check:checked + .btn {
            background: #2d8a4e;
            border-color: #2d8a4e;
            color: #fff;
            box-shadow: 0 3px 8px rgba(45,138,78,.16);
        }

        #modalJadwal #errJadwal {
            margin-top: 12px;
            padding: 9px 11px;
            border: 1px solid #f2d0cd;
            border-radius: 9px;
            background: #fff1f0;
            color: #a83d36;
            font-size: .76rem;
            font-weight: 600;
        }

        #modalJadwal .modal-footer {
            padding: 14px 20px 16px;
            gap: 8px;
            background: #fbfdfb;
            border-top: 1px solid #edf1ee;
        }

        #modalJadwal .modal-footer .btn {
            min-width: 88px;
            height: 38px;
            border-radius: 9px;
            font-size: .8rem;
            font-weight: 700;
        }

        @media (max-width: 575px) {
            #modalJadwal .modal-dialog {
                margin: 12px;
            }

            #modalJadwal .jadwal-grid {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            #modalJadwal #grupHari {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

</style>
</head>
<body>

<?php
$activePage = 'jadwal';
require __DIR__ . '/includes/sidebar.php';
?>

<div class="isi">
    <?php
    $topNavTitle = 'Jadwal Penyiraman';
    $topNavSubtitle = 'Atur waktu evaluasi penyiraman otomatis';
    $topNavShowDeviceStatus = true;
    $topNavExtraActions = '
        <button
            class="btn btn-hijau btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#modalJadwal"
            onclick="bukaFormBaru()">
            <i class="bi bi-plus-lg"></i> Tambah Jadwal
        </button>
    ';

    require __DIR__ . '/includes/topnav.php';
    ?>

<style>
@media (max-width: 575px) {
    body { overflow-x: hidden; }
    .isi { width: 100%; min-width: 0; }

    .smart-topnav {
        min-height: 72px !important;
        padding: 0 10px !important;
        gap: 8px !important;
    }

    .smart-topnav-left {
        gap: 7px !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
    }

    .smart-menu-btn,
    .smart-icon-btn {
        width: 38px !important;
        height: 38px !important;
        flex: 0 0 38px !important;
    }

    .smart-topnav-page {
        flex: 1 1 auto !important;
        min-width: 0 !important;
    }

    .smart-topnav-title {
        max-width: 175px !important;
        font-size: 13px !important;
        line-height: 1.2 !important;
    }

    .smart-topnav-actions {
        gap: 3px !important;
        flex: 0 0 auto !important;
    }

    .smart-search,
    .smart-user-copy {
        display: none !important;
    }

    .smart-user-button {
        padding: 3px !important;
        gap: 2px !important;
    }

    .smart-avatar {
        width: 34px !important;
        height: 34px !important;
        flex: 0 0 34px !important;
    }

    .smart-chevron { display: none !important; }

    .smart-user-dropdown {
        right: 0 !important;
        width: min(220px, calc(100vw - 24px)) !important;
    }

    .smart-top-extra .btn {
        padding: .4rem .55rem !important;
        font-size: .68rem !important;
        white-space: nowrap;
    }
}

@media (max-width: 390px) {
    .smart-topnav-title {
        max-width: 130px !important;
        font-size: 12px !important;
    }

    .smart-icon-btn {
        width: 35px !important;
        height: 35px !important;
        flex-basis: 35px !important;
    }

    .smart-avatar {
        width: 32px !important;
        height: 32px !important;
        flex-basis: 32px !important;
    }
}
</style>

    <main class="halaman">

        <div class="info-jadwal mb-3">
            <div class="d-flex align-items-start gap-3 position-relative" style="z-index:1">
                <div class="info-icon">
                    <i class="bi bi-info-circle"></i>
                </div>
                <div class="sub">
                    Jadwal hanya bekerja saat sistem berada pada <strong>MODE AUTO</strong>.
                    Ketika jam jadwal tiba, SmartGrow mengevaluasi sensor T1–T3, pH air,
                    serta kondisi/prediksi hujan. Pompa hanya menyala jika minimal 2 dari 3 tanaman
                    membutuhkan air dan tidak ada kondisi yang menahan penyiraman.
                    Durasi pada jadwal menjadi <strong>batas maksimum</strong>; durasi aktual mengikuti hasil prediksi dan dibatasi firmware maksimal 60 detik per aktivasi pompa.
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-title-wrap">
                    <div class="panel-title-icon">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div>
                        <h2>Daftar Jadwal</h2>
                        <div class="sub">Kelola waktu penyiraman otomatis SmartGrow</div>
                    </div>
                </div>

                <div id="jumlahJadwal">Memuat…</div>
            </div>

            <div id="daftarJadwal">
                <div class="kosong">Memuat data jadwal…</div>
            </div>
        </div>

    </main>
</div>

<!-- ── Modal Tambah/Edit ── -->
<div class="modal fade" id="modalJadwal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="formJadwal" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="judulModal">Tambah Jadwal</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="fId" value="">

          <div class="jadwal-field">
            <label class="form-label" for="fLabel">Nama jadwal</label>
            <input
                type="text"
                class="form-control"
                id="fLabel"
                placeholder="Contoh: Siram Pagi"
                maxlength="50"
                required>
          </div>

          <div class="jadwal-grid">
            <div>
              <label class="form-label" for="fJam">Jam mulai</label>
              <input type="time" class="form-control" id="fJam" required>
            </div>

            <div>
              <label class="form-label" for="fDurasi">Durasi maksimum</label>
              <div class="input-group">
                <input
                    type="number"
                    class="form-control"
                    id="fDurasi"
                    min="1"
                    max="25"
                    value="5"
                    required>
                <span class="input-group-text">menit</span>
              </div>
            </div>
          </div>

          <div class="hari-section">
            <label class="form-label d-block mb-2">Hari aktif</label>
            <div role="group" id="grupHari">
              <!-- diisi JS -->
            </div>
          </div>

          <div id="errJadwal" style="display:none"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-hijau">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const CSRF = <?= json_encode(csrf_token()) ?>;
const NAMA_HARI = ['Sen','Sel','Rab','Kam','Jum','Sab','Min']; // index 0=bit0=Senin

const $ = id => document.getElementById(id);

/* ── Render checkbox hari ── */
function gambarGrupHari(maskAktif = 0) {
    const grup = $('grupHari');
    grup.replaceChildren();
    NAMA_HARI.forEach((nama, i) => {
        const bit = 1 << i;
        const id = 'hari' + i;
        const wrap = document.createElement('div');
        const input = document.createElement('input');
        input.type = 'checkbox'; input.className = 'btn-check'; input.id = id; input.autocomplete = 'off';
        input.dataset.bit = bit;
        if (maskAktif & bit) input.checked = true;
        const label = document.createElement('label');
        label.className = 'btn btn-outline-success btn-sm'; label.htmlFor = id; label.textContent = nama;
        wrap.append(input, label);
        grup.appendChild(wrap);
    });
}

function ambilMaskDipilih() {
    let mask = 0;
    document.querySelectorAll('#grupHari input:checked').forEach(el => mask |= parseInt(el.dataset.bit, 10));
    return mask;
}

function maskKeArrayHari(mask) {
    const arr = [];
    for (let i = 0; i < 7; i++) if (mask & (1 << i)) arr.push(i + 1); // 1=Senin..7=Minggu
    return arr;
}

function teksHari(mask) {
    if (mask === 127) return 'Setiap hari';
    const aktif = [];
    NAMA_HARI.forEach((n, i) => { if (mask & (1 << i)) aktif.push(n); });
    return aktif.join(', ') || '–';
}

/* ── Modal ── */
function bukaFormBaru() {
    $('judulModal').textContent = 'Tambah Jadwal';
    $('fId').value = ''; $('fLabel').value = ''; $('fJam').value = '06:00'; $('fDurasi').value = 5;
    gambarGrupHari(127);
    $('errJadwal').style.display = 'none';
}

function bukaFormEdit(j) {
    $('judulModal').textContent = 'Ubah Jadwal';
    $('fId').value = j.id;
    $('fLabel').value = j.label;
    $('fJam').value = j.start_time.slice(0, 5);
    $('fDurasi').value = Math.round(j.duration_sec / 60);
    gambarGrupHari(parseInt(j.days_mask, 10));
    $('errJadwal').style.display = 'none';
    new bootstrap.Modal($('modalJadwal')).show();
}

$('formJadwal').addEventListener('submit', async (e) => {
    e.preventDefault();

    const err = $('errJadwal');
    const labelValue = $('fLabel').value.trim();
    const jamValue = $('fJam').value;
    const durasiValue = parseInt($('fDurasi').value, 10);
    const maskHari = ambilMaskDipilih();

    err.style.display = 'none';
    err.textContent = '';

    if (!labelValue) {
        err.textContent = 'Nama jadwal wajib diisi.';
        err.style.display = 'block';
        $('fLabel').focus();
        return;
    }

    if (!jamValue) {
        err.textContent = 'Jam mulai wajib dipilih.';
        err.style.display = 'block';
        $('fJam').focus();
        return;
    }

    if (!Number.isInteger(durasiValue) || durasiValue < 1 || durasiValue > 25) {
        err.textContent = 'Durasi maksimum harus antara 1 sampai 25 menit.';
        err.style.display = 'block';
        $('fDurasi').focus();
        return;
    }

    if (!maskHari) {
        err.textContent = 'Pilih minimal satu hari aktif.';
        err.style.display = 'block';
        return;
    }

    const id = $('fId').value;
    const payload = {
        _action: id ? 'update' : 'create',
        csrf: CSRF,
        id: id || undefined,
        label: labelValue,
        start_time: jamValue,
        duration_min: durasiValue,
        days: maskKeArrayHari(maskHari),
    };
    const res = await fetch('api/jadwal.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data.ok) {
        $('errJadwal').textContent = data.error || 'Gagal menyimpan.';
        $('errJadwal').style.display = 'block';
        return;
    }
    bootstrap.Modal.getInstance($('modalJadwal'))?.hide();
    muatJadwal();
});

/* ── Daftar jadwal ── */
async function toggleJadwal(id) {
    await fetch('api/jadwal.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ _action: 'toggle', csrf: CSRF, id })
    });
    muatJadwal();
}
async function hapusJadwal(id, label) {
    if (!confirm('Hapus jadwal "' + label + '"?')) return;
    await fetch('api/jadwal.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ _action: 'delete', csrf: CSRF, id })
    });
    muatJadwal();
}

function kartuJadwal(j) {
    const div = document.createElement('div');
    div.className = 'kartu-jadwal';

    const jam = document.createElement('div'); jam.className = 'jam'; jam.textContent = j.start_time.slice(0, 5);

    const info = document.createElement('div'); info.className = 'info';
    const label = document.createElement('div'); label.className = 'label'; label.textContent = j.label;
    const ket = document.createElement('div'); ket.className = 'ket';
    ket.textContent =
        'Maks. '
        + Math.round(j.duration_sec / 60)
        + ' menit · '
        + teksHari(parseInt(j.days_mask, 10))
        + (j.last_decision
            ? ' · Terakhir: ' + j.last_decision
            : '');
    ket.title = j.last_reason || 'Belum ada evaluasi jadwal.';
    info.append(label, ket);

    const pill = document.createElement('span');
    pill.className = 'pill ' + (Number(j.enabled) ? 'ok' : 'na');
    pill.innerHTML = '<span>' + (Number(j.enabled) ? 'Aktif' : 'Nonaktif') + '</span>';

    const aksi = document.createElement('div'); aksi.className = 'aksi';
    const btnToggle = document.createElement('button');
    btnToggle.className = 'btn btn-sm btn-outline-secondary';
    btnToggle.innerHTML = Number(j.enabled) ? '<i class="bi bi-pause-fill"></i>' : '<i class="bi bi-play-fill"></i>';
    btnToggle.title = Number(j.enabled) ? 'Nonaktifkan' : 'Aktifkan';
    btnToggle.onclick = () => toggleJadwal(j.id);

    const btnEdit = document.createElement('button');
    btnEdit.className = 'btn btn-sm btn-outline-secondary';
    btnEdit.innerHTML = '<i class="bi bi-pencil"></i>';
    btnEdit.onclick = () => bukaFormEdit(j);

    const btnHapus = document.createElement('button');
    btnHapus.className = 'btn btn-sm btn-outline-danger';
    btnHapus.innerHTML = '<i class="bi bi-trash"></i>';
    btnHapus.onclick = () => hapusJadwal(j.id, j.label);

    aksi.append(pill, btnToggle, btnEdit, btnHapus);
    div.append(jam, info, aksi);
    return div;
}

async function muatJadwal() {
    const res = await fetch('api/jadwal.php', { cache: 'no-store' });
    if (res.status === 401 || res.status === 403) { location.href = 'login.php'; return; }
    const data = await res.json();
    const daftar = $('daftarJadwal');
    daftar.replaceChildren();
    const list = data.jadwal || [];
    $('jumlahJadwal').textContent = list.length + ' jadwal tersimpan';
    if (!list.length) {
        const k = document.createElement('div'); k.className = 'kosong';
        k.textContent = 'Belum ada jadwal. Klik "Tambah Jadwal" untuk membuat yang pertama.';
        daftar.appendChild(k);
        return;
    }
    list.forEach(j => daftar.appendChild(kartuJadwal(j)));
}
muatJadwal();

/* Sidebar desktop/mobile sekarang dikendalikan oleh includes/topnav.php */
</script>
</body>
</html>