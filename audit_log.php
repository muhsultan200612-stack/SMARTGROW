<?php
/**
 * SmartGrow - Audit Log Aktivitas
 * Akses: SUPERADMIN only
 * Referensi tampilan: SIDORAH Audit Log
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$user = require_superadmin();
$pdo  = db();

$activePage = 'audit_log';

$q       = trim((string)($_GET['q'] ?? ''));
$userId  = (int)($_GET['user'] ?? 0);
$module  = trim((string)($_GET['module'] ?? ''));
$status  = trim((string)($_GET['status'] ?? ''));
$from    = trim((string)($_GET['from'] ?? ''));
$to      = trim((string)($_GET['to'] ?? ''));
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset  = ($page - 1) * $perPage;

$where = [];
$params = [];

if ($q !== '') {
    $where[] = "(
        al.user_name LIKE ?
        OR al.action LIKE ?
        OR al.detail LIKE ?
        OR al.module LIKE ?
    )";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($userId > 0) {
    $where[] = "al.user_id = ?";
    $params[] = $userId;
}

if ($module !== '') {
    $where[] = "al.module = ?";
    $params[] = $module;
}

if (in_array($status, ['sukses','gagal','peringatan'], true)) {
    $where[] = "al.status = ?";
    $params[] = $status;
}

if ($from !== '') {
    $where[] = "DATE(al.created_at) >= ?";
    $params[] = $from;
}

if ($to !== '') {
    $where[] = "DATE(al.created_at) <= ?";
    $params[] = $to;
}

$whereSql = $where
    ? 'WHERE ' . implode(' AND ', $where)
    : '';

$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM activity_logs al
    {$whereSql}
");
$countStmt->execute($params);
$totalLogs = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalLogs / $perPage));

$listStmt = $pdo->prepare("
    SELECT
        al.id,
        al.user_id,
        al.user_name,
        al.role_snapshot,
        al.action,
        al.module,
        al.detail,
        al.status,
        al.ip_address,
        al.data_json,
        al.created_at,
        u.username,
        u.email,
        u.full_name,
        u.role AS user_role_current
    FROM activity_logs al
    LEFT JOIN users u
        ON u.id = al.user_id
    {$whereSql}
    ORDER BY al.created_at DESC, al.id DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$listStmt->execute($params);
$logs = $listStmt->fetchAll();

$today = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'sukses') AS sukses,
        SUM(status = 'gagal') AS gagal,
        SUM(status = 'peringatan') AS peringatan
    FROM activity_logs
    WHERE DATE(created_at) = CURDATE()
")->fetch() ?: [];

$users = $pdo->query("
    SELECT DISTINCT
        al.user_id,
        COALESCE(al.user_name, u.full_name, u.username, 'Sistem') AS name
    FROM activity_logs al
    LEFT JOIN users u
        ON u.id = al.user_id
    WHERE al.user_id IS NOT NULL
    ORDER BY name
")->fetchAll();

$modules = $pdo->query("
    SELECT DISTINCT module
    FROM activity_logs
    WHERE module IS NOT NULL
      AND module <> ''
    ORDER BY module
")->fetchAll(PDO::FETCH_COLUMN);

function audit_query(array $replace = []): string
{
    $query = $_GET;

    foreach ($replace as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }

    return http_build_query($query);
}

function audit_role(mixed $role): string
{
    $role = strtoupper(trim((string)$role));

    return match ($role) {
        'ADMIN' => 'SUPERADMIN',
        'USER'  => 'PETUGAS',
        ''      => 'SISTEM',
        default => $role
    };
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Audit Log — SmartGrow</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/sidebar.css">

<style>
:root{
    --green-950:#0b2418;
    --green-700:#237640;
    --green-600:#2d8a4e;
    --green-100:#e4f4e8;
    --line:#e1e9e3;
    --body:#f4f7f5;
    --text:#173326;
    --muted:#738078;
}
*{box-sizing:border-box}
body{
    margin:0;
    background:var(--body);
    color:var(--text);
    font-family:'Plus Jakarta Sans',sans-serif;
}
.isi{min-height:100vh;margin-left:248px}
.content{padding:22px 24px 34px}
.page-head{margin-bottom:18px}
.page-head h1{margin:0;font-size:24px;font-weight:800}
.breadcrumb-sg{display:flex;gap:7px;align-items:center;margin-top:6px;font-size:11px;color:#87948d}
.breadcrumb-sg a{color:var(--green-600);font-weight:700;text-decoration:none}
.stats{
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:14px;
    margin-bottom:18px;
}
.stat{
    min-height:105px;background:#fff;border:1px solid var(--line);
    border-radius:14px;display:flex;align-items:center;justify-content:center;
    flex-direction:column;box-shadow:0 6px 20px rgba(20,55,35,.05)
}
.stat strong{font-size:25px;line-height:1;font-weight:800}
.stat span{margin-top:7px;font-size:10px;color:var(--muted)}
.stat.success strong{color:#24814a}
.stat.fail strong{color:#c74c45}
.stat.warn strong{color:#aa7213}
.panel{
    background:#fff;border:1px solid var(--line);border-radius:15px;
    box-shadow:0 7px 24px rgba(19,49,31,.05)
}
.filter-panel{padding:15px;margin-bottom:18px}
.filter-grid{
    display:grid;
    grid-template-columns:minmax(220px,1.4fr) minmax(150px,.8fr) minmax(150px,.8fr) 135px 155px 155px;
    gap:8px;align-items:center
}
.form-control,.form-select{
    min-height:39px;border-radius:9px;border-color:#d7e1da;font-size:10px
}
.filter-actions{display:flex;align-items:center;gap:8px;margin-top:9px}
.btn-filter{
    min-height:37px;padding:0 14px;border:0;border-radius:9px;background:var(--green-600);
    color:#fff;font-size:10px;font-weight:800
}
.btn-reset{
    min-height:37px;padding:0 13px;border:1px solid #ccd7d0;border-radius:9px;
    background:#fff;color:#5f6e66;text-decoration:none;display:inline-flex;align-items:center;
    font-size:10px;font-weight:700
}
.count{margin-left:auto;color:#7b8880;font-size:10px}
.table-wrap{overflow:auto;max-height:570px}
.audit-table{width:100%;border-collapse:collapse;min-width:1120px}
.audit-table thead{position:sticky;top:0;z-index:2}
.audit-table th{
    background:#123324;color:#fff;padding:11px 12px;font-size:9px;font-weight:800;
    white-space:nowrap
}
.audit-table td{
    padding:11px 12px;border-bottom:1px solid #edf1ee;font-size:10px;vertical-align:middle
}
.row-fail{background:#fff6f5}
.row-warn{background:#fffaf0}
.user-main{font-weight:800;color:#263c30}
.user-sub{margin-top:2px;color:#87938c;font-size:8px}
.role-badge,.status-badge,.action-badge,.module-badge{
    display:inline-flex;align-items:center;border-radius:999px;font-size:8px;font-weight:800;white-space:nowrap
}
.role-badge{padding:3px 7px;background:#e7f4eb;color:#237640}
.role-badge.petugas{background:#eaf2ff;color:#3867a5}
.role-badge.system{background:#eef1ef;color:#647168}
.status-badge{padding:3px 7px}
.status-badge.sukses{background:#dff3e5;color:#1f7a44}
.status-badge.gagal{background:#fde5e2;color:#b84039}
.status-badge.peringatan{background:#fff0d5;color:#9d6911}
.action-badge{padding:3px 7px;background:#172a20;color:#fff;border-radius:6px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace}
.module-badge{padding:3px 7px;background:#f0f4f1;color:#4b5f53;border:1px solid #e0e7e2;border-radius:6px}
.detail{max-width:330px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.btn-data{
    width:29px;height:29px;border-radius:8px;border:1px solid #cfd9d2;background:#fff;color:#597066;
    display:grid;place-items:center
}
.pagination-sg{display:flex;justify-content:flex-end;gap:5px;padding:13px}
.pagination-sg a,.pagination-sg span{
    min-width:30px;height:30px;padding:0 8px;border:1px solid #d7e0da;border-radius:8px;
    display:grid;place-items:center;text-decoration:none;color:#53665a;font-size:9px
}
.pagination-sg .active{background:var(--green-600);border-color:var(--green-600);color:#fff}
pre.json-view{background:#f6f8f7;border-radius:10px;padding:12px;font-size:10px;max-height:330px;overflow:auto;white-space:pre-wrap}
@media(max-width:991px){.isi{margin-left:0}.content{padding:16px}.stats{grid-template-columns:1fr 1fr}.filter-grid{grid-template-columns:1fr 1fr}}
@media(max-width:620px){.stats,.filter-grid{grid-template-columns:1fr}}
</style>
</head>

<body>

<?php require __DIR__ . '/includes/sidebar.php'; ?>

<main class="isi">

<?php
$topNavTitle = 'Audit Log Aktivitas';
$topNavSubtitle = 'Rekam jejak aktivitas pengguna dan sistem SmartGrow';
require __DIR__ . '/includes/topnav.php';
?>

<div class="content">

    <div class="page-head">
        <h1>
            <i class="bi bi-journal-text me-2"></i>
            Audit Log Aktivitas
        </h1>

        <div class="breadcrumb-sg">
            <a href="dashboard.php">Dashboard</a>
            <i class="bi bi-chevron-right"></i>
            <span>Audit Log</span>
        </div>
    </div>


    <section class="stats">

        <div class="stat">
            <strong><?= number_format((int)($today['total'] ?? 0)) ?></strong>
            <span>Aktivitas Hari Ini</span>
        </div>

        <div class="stat success">
            <strong><?= number_format((int)($today['sukses'] ?? 0)) ?></strong>
            <span>Sukses</span>
        </div>

        <div class="stat fail">
            <strong><?= number_format((int)($today['gagal'] ?? 0)) ?></strong>
            <span>Gagal</span>
        </div>

        <div class="stat warn">
            <strong><?= number_format((int)($today['peringatan'] ?? 0)) ?></strong>
            <span>Peringatan</span>
        </div>

    </section>


    <section class="panel filter-panel">

        <form method="get">

            <div class="filter-grid">

                <input
                    class="form-control"
                    type="search"
                    name="q"
                    value="<?= e($q) ?>"
                    placeholder="Cari nama, aksi, detail...">

                <select class="form-select" name="user">
                    <option value="0">Semua User</option>

                    <?php foreach ($users as $row): ?>
                        <option
                            value="<?= (int)$row['user_id'] ?>"
                            <?= $userId === (int)$row['user_id'] ? 'selected' : '' ?>>
                            <?= e($row['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select class="form-select" name="module">
                    <option value="">Semua Modul</option>

                    <?php foreach ($modules as $item): ?>
                        <option
                            value="<?= e($item) ?>"
                            <?= $module === $item ? 'selected' : '' ?>>
                            <?= e(ucwords(str_replace('_', ' ', $item))) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select class="form-select" name="status">
                    <option value="">Status</option>
                    <option value="sukses" <?= $status === 'sukses' ? 'selected' : '' ?>>Sukses</option>
                    <option value="gagal" <?= $status === 'gagal' ? 'selected' : '' ?>>Gagal</option>
                    <option value="peringatan" <?= $status === 'peringatan' ? 'selected' : '' ?>>Peringatan</option>
                </select>

                <input
                    class="form-control"
                    type="date"
                    name="from"
                    value="<?= e($from) ?>">

                <input
                    class="form-control"
                    type="date"
                    name="to"
                    value="<?= e($to) ?>">

            </div>

            <div class="filter-actions">

                <button class="btn-filter" type="submit">
                    <i class="bi bi-funnel me-1"></i>
                    Filter
                </button>

                <a class="btn-reset" href="audit_log.php">
                    Reset
                </a>

                <span class="count">
                    <i class="bi bi-list-ul me-1"></i>
                    <?= number_format($totalLogs) ?> entri log ditemukan
                </span>

            </div>

        </form>

    </section>


    <section class="panel">

        <div class="table-wrap">

            <table class="audit-table">

                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Role</th>
                        <th>Aksi</th>
                        <th>Modul</th>
                        <th>Detail</th>
                        <th>IP Address</th>
                        <th>Status</th>
                        <th>Data</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$logs): ?>

                    <tr>
                        <td colspan="9" class="text-center py-5 text-secondary">
                            <i class="bi bi-journal-x fs-3 d-block mb-2"></i>
                            Tidak ada log ditemukan.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($logs as $log): ?>

                        <?php
                        $rowClass =
                            $log['status'] === 'gagal'
                                ? 'row-fail'
                                : (
                                    $log['status'] === 'peringatan'
                                        ? 'row-warn'
                                        : ''
                                );

                        $displayName =
                            $log['user_name']
                            ?: $log['full_name']
                            ?: $log['username']
                            ?: 'Sistem';

                        $role =
                            audit_role(
                                $log['role_snapshot']
                                ?: $log['user_role_current']
                            );

                        $roleClass =
                            $role === 'PETUGAS'
                                ? 'petugas'
                                : (
                                    $role === 'SISTEM'
                                        ? 'system'
                                        : ''
                                );
                        ?>

                        <tr class="<?= $rowClass ?>">

                            <td>
                                <?= e(
                                    date(
                                        'd/m/Y H:i:s',
                                        strtotime((string)$log['created_at'])
                                    )
                                ) ?>
                            </td>

                            <td>
                                <div class="user-main">
                                    <?= e($displayName) ?>
                                </div>

                                <div class="user-sub">
                                    <?= e($log['email'] ?? '-') ?>
                                </div>
                            </td>

                            <td>
                                <span class="role-badge <?= $roleClass ?>">
                                    <?= e($role) ?>
                                </span>
                            </td>

                            <td>
                                <span class="action-badge">
                                    <?= e($log['action']) ?>
                                </span>
                            </td>

                            <td>
                                <?php if (!empty($log['module'])): ?>
                                    <span class="module-badge">
                                        <?= e($log['module']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div
                                    class="detail"
                                    title="<?= e($log['detail'] ?? '') ?>">
                                    <?= e($log['detail'] ?: '—') ?>
                                </div>
                            </td>

                            <td>
                                <?= e($log['ip_address'] ?: '—') ?>
                            </td>

                            <td>
                                <span class="status-badge <?= e($log['status']) ?>">
                                    <?= e(ucfirst($log['status'])) ?>
                                </span>
                            </td>

                            <td class="text-center">

                                <?php if (!empty($log['data_json'])): ?>

                                    <button
                                        type="button"
                                        class="btn-data"
                                        data-bs-toggle="modal"
                                        data-bs-target="#dataModal"
                                        data-json="<?= e($log['data_json']) ?>"
                                        title="Lihat data">
                                        <i class="bi bi-eye"></i>
                                    </button>

                                <?php else: ?>

                                    <span class="text-secondary">—</span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>


        <?php if ($totalPages > 1): ?>

            <div class="pagination-sg">

                <?php if ($page > 1): ?>
                    <a href="?<?= e(audit_query(['page' => $page - 1])) ?>">
                        <i class="bi bi-chevron-left"></i>
                    </a>
                <?php endif; ?>

                <?php
                $startPage = max(1, $page - 2);
                $endPage   = min($totalPages, $page + 2);
                ?>

                <?php for ($p = $startPage; $p <= $endPage; $p++): ?>

                    <?php if ($p === $page): ?>
                        <span class="active"><?= $p ?></span>
                    <?php else: ?>
                        <a href="?<?= e(audit_query(['page' => $p])) ?>">
                            <?= $p ?>
                        </a>
                    <?php endif; ?>

                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?<?= e(audit_query(['page' => $page + 1])) ?>">
                        <i class="bi bi-chevron-right"></i>
                    </a>
                <?php endif; ?>

            </div>

        <?php endif; ?>

    </section>

</div>

</main>


<div class="modal fade" id="dataModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-lg modal-dialog-centered">

        <div class="modal-content">

            <div class="modal-header">
                <h2 class="modal-title fs-6 fw-bold">
                    Data Aktivitas
                </h2>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="modal">
                </button>
            </div>

            <div class="modal-body">
                <pre class="json-view" id="jsonView"></pre>
            </div>

        </div>

    </div>

</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document
    .getElementById('dataModal')
    ?.addEventListener(
        'show.bs.modal',
        event => {

            const raw =
                event.relatedTarget
                    ?.dataset
                    ?.json
                || '';

            let output = raw;

            try {
                output =
                    JSON.stringify(
                        JSON.parse(raw),
                        null,
                        2
                    );
            } catch (error) {}

            document.getElementById(
                'jsonView'
            ).textContent = output;
        }
    );
</script>

</body>
</html>
