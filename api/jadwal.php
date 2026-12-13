<?php
/**
 * SmartGrow - API Jadwal Penyiraman AUTO
 *
 * Jadwal berfungsi sebagai waktu evaluasi.
 * Ketika jam jadwal tiba, scheduler mengecek:
 * - mode AUTO
 * - sensor T1-T3
 * - pH / kelayakan air
 * - cuaca / prediksi hujan
 *
 * Jadwal TIDAK memaksa pompa hidup jika kondisi tidak memenuhi.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_superadmin();

header(
    'Content-Type: application/json; charset=utf-8'
);

header(
    'Cache-Control: no-store'
);


function out(
    int $code,
    array $data
): void {
    http_response_code($code);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


function get_device_id(
    PDO $pdo,
    string $deviceCode = 'SG-001'
): int {
    $stmt = $pdo->prepare("
        SELECT id
        FROM devices
        WHERE device_code = ?
        LIMIT 1
    ");

    $stmt->execute([
        $deviceCode
    ]);

    $id =
        (int)($stmt->fetchColumn() ?: 0);

    if ($id <= 0) {
        out(404, [
            'ok' => false,
            'error' => 'device_tidak_ditemukan'
        ]);
    }

    return $id;
}


/**
 * Array hari:
 * 1=Senin .. 7=Minggu
 * menjadi bitmask.
 */
function hari_ke_mask(
    array $hari
): int {
    $mask = 0;

    foreach ($hari as $h) {
        $h = (int)$h;

        if (
            $h >= 1
            && $h <= 7
        ) {
            $mask |=
                (1 << ($h - 1));
        }
    }

    return $mask;
}


/**
 * HH:MM / HH:MM:SS -> HH:MM:SS
 */
function valid_jam(
    string $value
): ?string {
    if (
        !preg_match(
            '/^([01]\d|2[0-3]):([0-5]\d)(:([0-5]\d))?$/',
            $value,
            $m
        )
    ) {
        return null;
    }

    return
        $m[1]
        . ':'
        . $m[2]
        . ':'
        . ($m[4] ?? '00');
}


$pdo = db();

$activeDatabase =
    (string)(
        $pdo
            ->query("SELECT DATABASE()")
            ->fetchColumn()
        ?: ''
    );

if ($activeDatabase !== 'dbsmartgarden') {
    out(500, [
        'ok' => false,
        'error' => 'database_tidak_sesuai',
        'database' => $activeDatabase
    ]);
}

$deviceId =
    get_device_id($pdo);


if (
    $_SERVER['REQUEST_METHOD']
    === 'GET'
) {
    try {
        $stmt = $pdo->prepare("
            SELECT
                id,
                label,
                start_time,
                duration_sec,
                days_mask,
                enabled,
                last_run_date,
                last_decision,
                last_reason,
                last_command_id,
                updated_at
            FROM watering_schedules
            WHERE device_id = ?
            ORDER BY start_time ASC
        ");

        $stmt->execute([
            $deviceId
        ]);

        $jadwal =
            $stmt->fetchAll(
                PDO::FETCH_ASSOC
            );

        out(200, [
            'ok' => true,
            'database' => $activeDatabase,
            'device_id' => $deviceId,
            'jumlah' => count($jadwal),
            'jadwal' => $jadwal
        ]);

    } catch (PDOException $e) {
        error_log(
            'SmartGrow API jadwal GET: '
            . $e->getMessage()
        );

        out(500, [
            'ok' => false,
            'error' => 'gagal_membaca_jadwal',
            'database' => $activeDatabase,
            'detail' => $e->getMessage()
        ]);
    }
}


if (
    $_SERVER['REQUEST_METHOD']
    === 'POST'
) {
    $body =
        json_decode(
            file_get_contents(
                'php://input'
            ),
            true
        );

    if (!is_array($body)) {
        $body = $_POST;
    }


    if (
        !hash_equals(
            $_SESSION['csrf'] ?? '',
            (string)(
                $body['csrf']
                ?? ''
            )
        )
    ) {
        out(400, [
            'ok' => false,
            'error' =>
                'token_csrf_tidak_valid'
        ]);
    }


    $action =
        (string)(
            $body['_action']
            ?? ''
        );


    if (
        $action === 'create'
        || $action === 'update'
    ) {
        $label =
            trim(
                (string)(
                    $body['label']
                    ?? ''
                )
            );

        $time =
            valid_jam(
                trim(
                    (string)(
                        $body[
                            'start_time'
                        ]
                        ?? ''
                    )
                )
            );

        /*
         * UI lama mengirim duration_min.
         * Sekarang durasi ini menjadi BATAS MAKSIMUM
         * untuk satu penyiraman terjadwal.
         */
        $durationMinutes =
            (int)(
                $body[
                    'duration_min'
                ]
                ?? 0
            );

        $days =
            is_array(
                $body['days']
                ?? null
            )
                ? $body['days']
                : [];


        if (
            $label === ''
            || mb_strlen($label) > 50
        ) {
            out(400, [
                'ok' => false,
                'error' =>
                    'label_wajib_maks_50_karakter'
            ]);
        }

        if ($time === null) {
            out(400, [
                'ok' => false,
                'error' =>
                    'jam_mulai_tidak_valid'
            ]);
        }

        if (
            $durationMinutes < 1
            || $durationMinutes > 25
        ) {
            out(400, [
                'ok' => false,
                'error' =>
                    'durasi_maksimum_harus_1_sampai_25_menit'
            ]);
        }

        $mask =
            hari_ke_mask($days);

        if ($mask === 0) {
            out(400, [
                'ok' => false,
                'error' =>
                    'pilih_minimal_satu_hari'
            ]);
        }

        $durationSeconds =
            $durationMinutes * 60;


        if ($action === 'create') {
            $stmt = $pdo->prepare("
                INSERT INTO watering_schedules
                (
                    device_id,
                    label,
                    start_time,
                    duration_sec,
                    days_mask,
                    enabled
                )
                VALUES
                (
                    ?, ?, ?, ?, ?, 1
                )
            ");

            $stmt->execute([
                $deviceId,
                $label,
                $time,
                $durationSeconds,
                $mask
            ]);

            $newId =
                (int)$pdo->lastInsertId();

            $stmtCheck =
                $pdo->prepare("
                    SELECT COUNT(*)
                    FROM watering_schedules
                    WHERE id = ?
                      AND device_id = ?
                ");

            $stmtCheck->execute([
                $newId,
                $deviceId
            ]);

            $tersimpan =
                (int)$stmtCheck->fetchColumn() === 1;

            if (!$tersimpan) {
                out(500, [
                    'ok' => false,
                    'error' => 'jadwal_gagal_terverifikasi',
                    'database' => $activeDatabase,
                    'device_id' => $deviceId,
                    'id' => $newId
                ]);
            }

            out(200, [
                'ok' => true,
                'database' => $activeDatabase,
                'device_id' => $deviceId,
                'id' => $newId,
                'tersimpan' => true
            ]);
        }


        $id =
            (int)(
                $body['id']
                ?? 0
            );

        if ($id <= 0) {
            out(400, [
                'ok' => false,
                'error' => 'id_wajib'
            ]);
        }


        $stmt = $pdo->prepare("
            UPDATE watering_schedules
            SET
                label = ?,
                start_time = ?,
                duration_sec = ?,
                days_mask = ?,
                last_run_date = NULL,
                last_decision = NULL,
                last_reason = NULL,
                last_command_id = NULL,
                updated_at = NOW()
            WHERE id = ?
              AND device_id = ?
        ");

        $stmt->execute([
            $label,
            $time,
            $durationSeconds,
            $mask,
            $id,
            $deviceId
        ]);

        out(200, [
            'ok' => true,
            'database' => $activeDatabase,
            'device_id' => $deviceId,
            'affected' => $stmt->rowCount()
        ]);
    }


    if ($action === 'toggle') {
        $id =
            (int)(
                $body['id']
                ?? 0
            );

        if ($id <= 0) {
            out(400, [
                'ok' => false,
                'error' => 'id_wajib'
            ]);
        }

        $stmt = $pdo->prepare("
            UPDATE watering_schedules
            SET
                enabled =
                    1 - enabled,
                updated_at = NOW()
            WHERE id = ?
              AND device_id = ?
        ");

        $stmt->execute([
            $id,
            $deviceId
        ]);

        out(200, [
            'ok' => true,
            'database' => $activeDatabase,
            'device_id' => $deviceId,
            'affected' => $stmt->rowCount()
        ]);
    }


    if ($action === 'delete') {
        $id =
            (int)(
                $body['id']
                ?? 0
            );

        if ($id <= 0) {
            out(400, [
                'ok' => false,
                'error' => 'id_wajib'
            ]);
        }

        $stmt = $pdo->prepare("
            DELETE FROM watering_schedules
            WHERE id = ?
              AND device_id = ?
        ");

        $stmt->execute([
            $id,
            $deviceId
        ]);

        out(200, [
            'ok' => true,
            'database' => $activeDatabase,
            'device_id' => $deviceId,
            'affected' => $stmt->rowCount()
        ]);
    }


    out(400, [
        'ok' => false,
        'error' =>
            'action_tidak_dikenal'
    ]);
}


out(405, [
    'ok' => false,
    'error' =>
        'method_not_allowed'
]);
