<?php

declare(strict_types=1);

/**
 * SmartGrow - API kontrol mode dan 3 pompa dari website.
 *
 * Command:
 * - MODE_AUTO
 * - MODE_MANUAL
 * - PUMP_ON  + pump_no 1..3
 * - PUMP_OFF + pump_no 1..3
 */

require_once __DIR__ . '/../includes/auth.php';

$user = require_operator();
$pdo  = db();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');


function pump_out(int $code, array $data): void
{
    http_response_code($code);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    pump_out(405, [
        'ok' => false,
        'error' => 'method_not_allowed'
    ]);
}


$body = json_decode(
    file_get_contents('php://input'),
    true
);

if (!is_array($body)) {
    $body = $_POST;
}


$csrf = (string)($body['csrf'] ?? '');

if (
    $csrf === ''
    || !hash_equals(
        (string)($_SESSION['csrf'] ?? ''),
        $csrf
    )
) {
    pump_out(400, [
        'ok' => false,
        'error' => 'token_csrf_tidak_valid'
    ]);
}


$command = strtoupper(
    trim(
        (string)($body['command'] ?? '')
    )
);

$allowedCommands = [
    'MODE_AUTO',
    'MODE_MANUAL',
    'PUMP_ON',
    'PUMP_OFF'
];

if (!in_array($command, $allowedCommands, true)) {
    pump_out(400, [
        'ok' => false,
        'error' => 'command_tidak_valid'
    ]);
}


$isPumpCommand =
    in_array(
        $command,
        ['PUMP_ON', 'PUMP_OFF'],
        true
    );

$pumpNo = null;

if ($isPumpCommand) {
    $pumpNo =
        (int)($body['pump_no'] ?? 0);

    if ($pumpNo < 1 || $pumpNo > 3) {
        pump_out(400, [
            'ok' => false,
            'error' => 'pump_no_harus_1_sampai_3'
        ]);
    }
}


try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT
            id,
            device_code,
            device_name,
            mode,
            pump_state,
            pump1_state,
            pump2_state,
            pump3_state
        FROM devices
        WHERE device_code = ?
        LIMIT 1
        FOR UPDATE
    ");

    $stmt->execute(['SG-001']);

    $device =
        $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$device) {
        $pdo->rollBack();

        pump_out(404, [
            'ok' => false,
            'error' => 'device_not_found'
        ]);
    }

    $deviceId = (int)$device['id'];
    $mode = strtoupper((string)$device['mode']);
    $pumpState = strtoupper((string)$device['pump_state']);

    $pumpStates = [
        1 => strtoupper((string)$device['pump1_state']),
        2 => strtoupper((string)$device['pump2_state']),
        3 => strtoupper((string)$device['pump3_state'])
    ];

    // Pada proyek ini, pilihan AUTO selalu menggunakan strategi SESUAI JADWAL.
    // Pengaturan strategi disimpan saat tombol AUTO dikirim, termasuk ketika
    // perangkat sebenarnya sudah berada pada mode AUTO.
    if ($command === 'MODE_AUTO') {
        $stmt = $pdo->prepare("
            UPDATE pump_commands
            SET status = 'EXPIRED', executed_at = NOW()
            WHERE device_id = ?
              AND source = 'AUTO'
              AND command = 'PUMP_ON'
              AND status = 'PENDING'
        ");
        $stmt->execute([$deviceId]);

        $stmt = $pdo->prepare("
            UPDATE system_settings
            SET auto_mode = 'SCHEDULE', last_auto_eval_at = NULL
            WHERE device_id = ?
        ");
        $stmt->execute([$deviceId]);
    }


    if ($isPumpCommand && $mode !== 'MANUAL') {
        $pdo->rollBack();

        pump_out(409, [
            'ok' => false,
            'error' =>
                'pompa_manual_hanya_dalam_mode_manual',
            'mode' => $mode
        ]);
    }


    if ($command === 'MODE_AUTO' && $mode === 'AUTO') {
        $pdo->commit();

        pump_out(200, [
            'ok' => true,
            'queued' => false,
            'message' => 'Mode sudah AUTO. Strategi penyiraman disetel ke Sesuai Jadwal.',
            'mode' => $mode,
            'auto_mode' => 'SCHEDULE',
            'pump_state' => $pumpState
        ]);
    }


    if ($command === 'MODE_MANUAL' && $mode === 'MANUAL') {
        $pdo->rollBack();

        pump_out(200, [
            'ok' => true,
            'queued' => false,
            'message' => 'Mode sudah MANUAL.',
            'mode' => $mode,
            'pump_state' => $pumpState
        ]);
    }


    if (
        $command === 'PUMP_ON'
        && $pumpStates[$pumpNo] === 'ON'
    ) {
        $pdo->rollBack();

        pump_out(200, [
            'ok' => true,
            'queued' => false,
            'message' =>
                'Pompa ' . $pumpNo . ' sudah ON.',
            'pump_no' => $pumpNo,
            'pump_state' => 'ON',
            'mode' => $mode
        ]);
    }


    // PUMP_OFF wajib tetap dikirim ke ESP32 walaupun database sudah OFF.
    // Status DB bisa berbeda dari relay fisik, misalnya setelah reboot,
    // timeout lokal, atau reset jaringan. Perintah OFF bersifat idempotent.
    // Deduplication PENDING/SENT dilakukan di bawah agar antrean tidak membesar.


    if ($command === 'MODE_AUTO') {
        $stmt = $pdo->prepare("
            UPDATE pump_commands
            SET
                status = 'EXPIRED',
                executed_at = NOW()
            WHERE device_id = ?
              AND source = 'WEB'
              AND command IN ('PUMP_ON', 'PUMP_OFF')
              AND status IN ('PENDING', 'SENT')
        ");

        $stmt->execute([$deviceId]);
    }


    if ($command === 'MODE_MANUAL') {
        $stmt = $pdo->prepare("
            UPDATE pump_commands
            SET
                status = 'EXPIRED',
                executed_at = NOW()
            WHERE device_id = ?
              AND source = 'AUTO'
              AND status = 'PENDING'
        ");

        $stmt->execute([$deviceId]);
    }


    $stmt = $pdo->prepare("
        SELECT id
        FROM pump_commands
        WHERE device_id = ?
          AND source = 'WEB'
          AND command = ?
          AND (
                (? IS NULL AND pump_no IS NULL)
                OR pump_no = ?
              )
          AND status IN ('PENDING', 'SENT')
        ORDER BY id DESC
        LIMIT 1
    ");

    $stmt->execute([
        $deviceId,
        $command,
        $pumpNo,
        $pumpNo
    ]);

    $existingCommandId =
        $stmt->fetchColumn();

    if ($existingCommandId) {
        $pdo->rollBack();

        pump_out(200, [
            'ok' => true,
            'queued' => false,
            'command_id' =>
                (int)$existingCommandId,
            'message' =>
                'Perintah masih menunggu ESP32.',
            'pump_no' => $pumpNo,
            'mode' => $mode
        ]);
    }


    $stmt = $pdo->prepare("
        INSERT INTO pump_commands
        (
            device_id,
            issued_by,
            source,
            command,
            pump_no,
            duration_sec,
            status,
            created_at
        )
        VALUES
        (
            ?,
            ?,
            'WEB',
            ?,
            ?,
            NULL,
            'PENDING',
            NOW()
        )
    ");

    $stmt->execute([
        $deviceId,
        (int)$user['id'],
        $command,
        $pumpNo
    ]);

    $commandId =
        (int)$pdo->lastInsertId();

    $pdo->commit();

    pump_out(200, [
        'ok' => true,
        'queued' => true,
        'command_id' => $commandId,
        'command' => $command,
        'pump_no' => $pumpNo,
        'message' =>
            $isPumpCommand
                ? 'Perintah Pompa '
                    . $pumpNo
                    . ' berhasil dimasukkan ke antrean ESP32.'
                : 'Perintah mode berhasil dimasukkan ke antrean ESP32.',
        'mode' => $mode,
        'auto_mode' => $command === 'MODE_AUTO' ? 'SCHEDULE' : null,
        'pump_state' => $pumpState
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'SmartGrow pump API: '
        . $e->getMessage()
    );

    pump_out(500, [
        'ok' => false,
        'error' => 'server'
    ]);
}
