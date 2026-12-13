<?php

declare(strict_types=1);
/**
 * SmartGrow - Smart Garden
 * API polling perintah untuk ESP32.
 *
 * GET:
 * ESP32 mengambil command PENDING.
 *
 * POST:
 * ESP32 melaporkan command selesai.
 *
 * Header:
 * X-Device-Code
 * X-API-Key
 *
 * Pengaman: perintah PUMP_ON PENDING kedaluwarsa setelah 30 detik.
 * Sesuaikan bersama firmware dan scheduler sebelum deployment.
 */

require_once __DIR__ . '/../includes/device_auth.php';
require_once __DIR__ . '/../includes/scheduler.php';

$dev = authenticate_device();
$pdo = db();

// Maksimum umur perintah ON yang BELUM dikirim ke ESP32.
const PENDING_ON_MAX_AGE_SECONDS = 30;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');


function poll_out(int $code, array $data): void
{
    http_response_code($code);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}



function pump_column_from_no(int $pumpNo): string
{
    if ($pumpNo < 1 || $pumpNo > 3) {
        throw new RuntimeException(
            'pump_no_command_tidak_valid'
        );
    }

    return 'pump' . $pumpNo . '_state';
}


function refresh_aggregate_pump_state(
    PDO $pdo,
    int $deviceId
): void {
    $stmt = $pdo->prepare("
        UPDATE devices
        SET pump_state =
            CASE
                WHEN pump1_state = 'ON'
                  OR pump2_state = 'ON'
                  OR pump3_state = 'ON'
                THEN 'ON'
                ELSE 'OFF'
            END
        WHERE id = ?
    ");

    $stmt->execute([$deviceId]);
}


try {

    $deviceId = (int)$dev['id'];


    /* =================================================
       GET
       ESP32 MENGAMBIL PERINTAH
    ================================================= */

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        /*
         * Scheduler dijalankan sebelum transaksi utama polling.
         * Jika jadwal tepat waktunya, scheduler dapat menambahkan
         * PUMP_ON AUTO yang langsung bisa diambil pada poll ini.
         *
         * Kegagalan scheduler tidak boleh memutus heartbeat/poll.
         */
        try {
            proses_jadwal_penyiraman(
                $pdo,
                $deviceId
            );
        } catch (Throwable $schedulerError) {
            error_log(
                'SmartGrow scheduler poll: '
                . $schedulerError->getMessage()
            );
        }

        $pdo->beginTransaction();


        /* ---------------------------------------------
           UPDATE HEARTBEAT
        --------------------------------------------- */

        $stmt = $pdo->prepare("
            UPDATE devices
            SET
                last_seen = NOW(),
                is_online = 1
            WHERE id = ?
        ");

        $stmt->execute([
            $deviceId
        ]);


        /* ---------------------------------------------
           AMBIL DEVICE
        --------------------------------------------- */

        $stmt = $pdo->prepare("
            SELECT
                mode,
                pump_state,
                pump1_state,
                pump2_state,
                pump3_state
            FROM devices
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $deviceId
        ]);

        $device = $stmt->fetch(PDO::FETCH_ASSOC)
            ?: [
                'mode' => 'AUTO',
                'pump_state' => 'OFF'
            ];

        $deviceMode =
            strtoupper(
                (string)$device['mode']
            );


        /* ---------------------------------------------
           SYSTEM SETTINGS
        --------------------------------------------- */

        $stmt = $pdo->prepare("
            SELECT
                rain_detection_enabled,
                prediction_enabled,
                auto_irrigation_enabled,
                default_watering_duration_sec,
                auto_mode
            FROM system_settings
            WHERE device_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $deviceId
        ]);

        $settings = $stmt->fetch(PDO::FETCH_ASSOC)
            ?: [
                'rain_detection_enabled' => 1,
                'prediction_enabled' => 1,
                'auto_irrigation_enabled' => 0,
                'default_watering_duration_sec' => 10,
                'auto_mode' => 'PERIODIC'
            ];


        /* ---------------------------------------------
           PENGAMAN ANTRIAN (hanya PENDING)
           - ON lama tidak boleh dinyalakan usai reconnect
           - AUTO hanya bila mode dan setting mengizinkan
           - SENT tidak diubah otomatis: mungkin sudah dieksekusi
        --------------------------------------------- */

        $stmt = $pdo->prepare("
            UPDATE pump_commands
            SET status = 'EXPIRED', executed_at = NOW()
            WHERE device_id = ?
              AND command = 'PUMP_ON'
              AND status = 'PENDING'
              AND created_at < DATE_SUB(NOW(), INTERVAL " . PENDING_ON_MAX_AGE_SECONDS . " SECOND)
        ");
        $stmt->execute([$deviceId]);

        $autoAllowed = $deviceMode === 'AUTO'
            && (int)$settings['auto_irrigation_enabled'] === 1
            && (int)$settings['prediction_enabled'] === 1
            && (int)$settings['rain_detection_enabled'] === 1
            && strtoupper((string)$settings['auto_mode']) === 'SCHEDULE';

        if (!$autoAllowed) {
            $stmt = $pdo->prepare("
                UPDATE pump_commands
                SET status = 'EXPIRED', executed_at = NOW()
                WHERE device_id = ?
                  AND source = 'AUTO'
                  AND command = 'PUMP_ON'
                  AND status = 'PENDING'
            ");
            $stmt->execute([$deviceId]);
        }

        /* ---------------------------------------------
           AMBIL COMMAND PENDING PALING LAMA

           AUTO:
           - command AUTO boleh diambil
           - command WEB boleh diambil

           MANUAL:
           - command AUTO dilewati
           - command WEB tetap boleh diambil
        --------------------------------------------- */

        $stmt = $pdo->prepare("
            SELECT
                id,
                command,
                pump_no,
                duration_sec,
                source,
                created_at
            FROM pump_commands
            WHERE device_id = ?
              AND status = 'PENDING'
              AND (
                    source <> 'AUTO'
                    OR ? = 1
                  )
            ORDER BY
                CASE
                    WHEN command IN ('MODE_MANUAL', 'MODE_AUTO') THEN 0
                    WHEN command = 'PUMP_OFF' THEN 1
                    ELSE 2
                END ASC,
                id ASC
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([
            $deviceId,
            $autoAllowed ? 1 : 0
        ]);

        $command =
            $stmt->fetch(PDO::FETCH_ASSOC)
            ?: null;


        /* ---------------------------------------------
           TANDAI COMMAND MENJADI SENT
        --------------------------------------------- */

        if ($command !== null) {

            // OFF membatalkan ON PENDING lebih dahulu untuk pompa sama.
            if ($command['command'] === 'PUMP_OFF' && $command['pump_no'] !== null) {
                $stmtCancel = $pdo->prepare("
                    UPDATE pump_commands
                    SET status = 'EXPIRED', executed_at = NOW()
                    WHERE device_id = ?
                      AND pump_no = ?
                      AND command = 'PUMP_ON'
                      AND status = 'PENDING'
                      AND id < ?
                ");
                $stmtCancel->execute([$deviceId, (int)$command['pump_no'], (int)$command['id']]);
            }

            $stmt = $pdo->prepare("
                UPDATE pump_commands
                SET status = 'SENT'
                WHERE id = ?
                  AND device_id = ?
                  AND status = 'PENDING'
            ");

            $stmt->execute([
                $command['id'],
                $deviceId
            ]);

            $command['id'] =
                (int)$command['id'];

            $command['pump_no'] =
                $command['pump_no'] !== null
                    ? (int)$command['pump_no']
                    : null;

            $command['duration_sec'] =
                $command['duration_sec'] !== null
                    ? (int)$command['duration_sec']
                    : null;
        }


        $pdo->commit();


        poll_out(200, [

            'ok' => true,

            'device' => [

                'mode' =>
                    $device['mode'],

                'pump_state' =>
                    $device['pump_state'],

                'pump1_state' =>
                    $device['pump1_state'],

                'pump2_state' =>
                    $device['pump2_state'],

                'pump3_state' =>
                    $device['pump3_state']
            ],

            'settings' => [

                'rain_detection_enabled' =>
                    (bool)$settings[
                        'rain_detection_enabled'
                    ],

                'prediction_enabled' =>
                    (bool)$settings[
                        'prediction_enabled'
                    ],

                'auto_irrigation_enabled' =>
                    (bool)$settings[
                        'auto_irrigation_enabled'
                    ],

                'auto_mode' =>
                    (string)$settings['auto_mode'],

                'default_watering_duration_sec' =>
                    (int)$settings[
                        'default_watering_duration_sec'
                    ]
            ],

            'command' => $command,

            'duration_sec' =>
                $command !== null
                    ? $command['duration_sec']
                    : null
        ]);
    }


    /* =================================================
       POST
       ESP32 MELAPORKAN COMMAND SELESAI
    ================================================= */

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $body =
            json_decode(
                file_get_contents(
                    'php://input'
                ),
                true
            );


        if (!is_array($body)) {

            poll_out(400, [
                'ok' => false,
                'error' => 'json_tidak_valid'
            ]);
        }


        $commandId =
            (int)(
                $body['command_id']
                ?? 0
            );


        if ($commandId <= 0) {

            poll_out(400, [
                'ok' => false,
                'error' => 'command_id_wajib'
            ]);
        }


        $status =
            strtoupper(
                trim(
                    (string)(
                        $body['status']
                        ?? 'DONE'
                    )
                )
            );


        if (
            !in_array(
                $status,
                [
                    'DONE',
                    'EXPIRED'
                ],
                true
            )
        ) {

            poll_out(400, [
                'ok' => false,
                'error' => 'status_tidak_valid'
            ]);
        }


        $pdo->beginTransaction();


        /* ---------------------------------------------
           CARI COMMAND
        --------------------------------------------- */

        $stmt = $pdo->prepare("
            SELECT
                id,
                command,
                pump_no,
                duration_sec,
                source
            FROM pump_commands
            WHERE id = ?
              AND device_id = ?
              AND status IN (
                    'PENDING',
                    'SENT'
              )
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->execute([
            $commandId,
            $deviceId
        ]);


        $command =
            $stmt->fetch(
                PDO::FETCH_ASSOC
            );


        if (!$command) {

            $pdo->rollBack();

            poll_out(404, [
                'ok' => false,
                'error' =>
                    'perintah_tidak_ditemukan_atau_sudah_diproses'
            ]);
        }


        /* ---------------------------------------------
           UPDATE STATUS COMMAND
        --------------------------------------------- */

        $stmt = $pdo->prepare("
            UPDATE pump_commands
            SET
                status = ?,
                executed_at = NOW()
            WHERE id = ?
              AND device_id = ?
        ");

        $stmt->execute([
            $status,
            $commandId,
            $deviceId
        ]);


        /* ---------------------------------------------
           JIKA DONE, SINKRONKAN DEVICE
        --------------------------------------------- */

        if ($status === 'DONE') {

            switch ($command['command']) {


                /* =====================================
                   PUMP ON
                ===================================== */

                case 'PUMP_ON':

                    $pumpNo =
                        (int)($command['pump_no'] ?? 0);

                    $pumpColumn =
                        pump_column_from_no($pumpNo);

                    $isTimedAuto =
                        $command['source'] === 'AUTO'
                        && $command['duration_sec'] !== null
                        && (int)$command['duration_sec'] > 0;

                    /*
                     * AUTO timed:
                     * saat DONE diterima, ESP32 sudah mematikan
                     * target pompa, jadi state akhir OFF.
                     *
                     * WEB/MANUAL:
                     * DONE berarti target pompa sudah ON.
                     */
                    $newPumpState =
                        $isTimedAuto
                            ? 'OFF'
                            : 'ON';

                    $sql = "
                        UPDATE devices
                        SET
                            {$pumpColumn} = ?,
                            last_seen = NOW(),
                            is_online = 1
                        WHERE id = ?
                    ";

                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        $newPumpState,
                        $deviceId
                    ]);

                    refresh_aggregate_pump_state(
                        $pdo,
                        $deviceId
                    );

                    $logSource =
                        $command['source'] === 'AUTO'
                            ? 'AUTO'
                            : 'WEB';

                    $reason =
                        $isTimedAuto
                            ? 'Penyiraman otomatis Pompa '
                                . $pumpNo
                                . ' selesai sesuai durasi.'
                            : 'Pompa '
                                . $pumpNo
                                . ' dinyalakan dari website.';

                    $stmt = $pdo->prepare("
                        INSERT INTO pump_logs
                        (
                            device_id,
                            pump_no,
                            pump_state,
                            source,
                            reason,
                            recorded_at
                        )
                        VALUES
                        (
                            ?,
                            ?,
                            ?,
                            ?,
                            ?,
                            NOW()
                        )
                    ");

                    $stmt->execute([
                        $deviceId,
                        $pumpNo,
                        $newPumpState,
                        $logSource,
                        $reason
                    ]);

                    break;


                /* =====================================
                   PUMP OFF
                ===================================== */

                case 'PUMP_OFF':

                    $pumpNo =
                        (int)($command['pump_no'] ?? 0);

                    $pumpColumn =
                        pump_column_from_no($pumpNo);

                    $sql = "
                        UPDATE devices
                        SET
                            {$pumpColumn} = 'OFF',
                            last_seen = NOW(),
                            is_online = 1
                        WHERE id = ?
                    ";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([$deviceId]);

                    refresh_aggregate_pump_state(
                        $pdo,
                        $deviceId
                    );

                    $logSource =
                        $command['source'] === 'AUTO'
                            ? 'AUTO'
                            : 'WEB';

                    $reason =
                        $command['source'] === 'AUTO'
                            ? 'Pompa '
                                . $pumpNo
                                . ' dimatikan sistem AUTO.'
                            : 'Pompa '
                                . $pumpNo
                                . ' dimatikan dari website.';

                    $stmt = $pdo->prepare("
                        INSERT INTO pump_logs
                        (
                            device_id,
                            pump_no,
                            pump_state,
                            source,
                            reason,
                            recorded_at
                        )
                        VALUES
                        (
                            ?,
                            ?,
                            'OFF',
                            ?,
                            ?,
                            NOW()
                        )
                    ");

                    $stmt->execute([
                        $deviceId,
                        $pumpNo,
                        $logSource,
                        $reason
                    ]);

                    break;


                /* =====================================
                   MODE AUTO
                ===================================== */

                case 'MODE_AUTO':

                    $stmt = $pdo->prepare("
                        UPDATE devices
                        SET
                            mode = 'AUTO',
                            pump_state = 'OFF',
                            pump1_state = 'OFF',
                            pump2_state = 'OFF',
                            pump3_state = 'OFF',
                            last_seen = NOW(),
                            is_online = 1
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $deviceId
                    ]);

                    break;


                /* =====================================
                   MODE MANUAL
                ===================================== */

                case 'MODE_MANUAL':

                    $stmt = $pdo->prepare("
                        UPDATE devices
                        SET
                            mode = 'MANUAL',
                            pump_state = 'OFF',
                            pump1_state = 'OFF',
                            pump2_state = 'OFF',
                            pump3_state = 'OFF',
                            last_seen = NOW(),
                            is_online = 1
                        WHERE id = ?
                    ");

                    $stmt->execute([
                        $deviceId
                    ]);

                    break;
            }
        }


        /* ---------------------------------------------
           HEARTBEAT
        --------------------------------------------- */

        $stmt = $pdo->prepare("
            UPDATE devices
            SET
                last_seen = NOW(),
                is_online = 1
            WHERE id = ?
        ");

        $stmt->execute([
            $deviceId
        ]);


        $pdo->commit();


        poll_out(200, [
            'ok' => true,
            'command_id' => $commandId,
            'status' => $status
        ]);
    }


    /* =================================================
       METHOD LAIN TIDAK DIIZINKAN
    ================================================= */

    poll_out(405, [
        'ok' => false,
        'error' => 'method_not_allowed'
    ]);


} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }


    error_log(
        'SmartGrow poll: '
        . $e->getMessage()
    );


    poll_out(500, [
        'ok' => false,
        'error' => 'server'
    ]);
}