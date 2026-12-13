<?php
/**
 * SmartGrow
 * File: includes/device_auth.php
 *
 * Autentikasi ESP32 melalui:
 * - X-Device-Code
 * - X-API-Key
 *
 * API key disimpan di database dalam bentuk SHA-256.
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';


/* =====================================================
   JSON RESPONSE
===================================================== */

function json_out(
    int $code,
    array $data
): void {
    http_response_code($code);

    header(
        'Content-Type: application/json; charset=utf-8'
    );

    header(
        'Cache-Control: no-store'
    );

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


/* =====================================================
   AUTENTIKASI DEVICE
===================================================== */

function authenticate_device(): array
{
    $code =
        trim(
            (string)(
                $_SERVER[
                    'HTTP_X_DEVICE_CODE'
                ]
                ?? ''
            )
        );

    /*
     * API key tidak di-trim agar pengecekan selalu
     * sama persis dengan key yang dikirim ESP32.
     */
    $key =
        (string)(
            $_SERVER[
                'HTTP_X_API_KEY'
            ]
            ?? ''
        );


    if (
        $code === ''
        || $key === ''
    ) {
        json_out(401, [
            'ok' => false,
            'error' =>
                'Kredensial perangkat kosong'
        ]);
    }


    $stmt = db()->prepare("
        SELECT
            id,
            device_code,
            device_name,
            api_key_hash,
            mode,
            pump_state,
            is_online,
            last_seen
        FROM devices
        WHERE device_code = ?
        LIMIT 1
    ");

    $stmt->execute([
        $code
    ]);

    $device =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    if (!$device) {
        json_out(401, [
            'ok' => false,
            'error' =>
                'Kredensial perangkat salah'
        ]);
    }


    $storedHash =
        strtolower(
            trim(
                (string)(
                    $device[
                        'api_key_hash'
                    ]
                    ?? ''
                )
            )
        );


    /*
     * Hash valid SHA-256 harus 64 karakter hexadecimal.
     * UNSET atau hash rusak langsung ditolak.
     */
    if (
        strlen($storedHash) !== 64
        || !ctype_xdigit($storedHash)
    ) {
        json_out(401, [
            'ok' => false,
            'error' =>
                'Kredensial perangkat salah'
        ]);
    }


    $incomingHash =
        hash(
            'sha256',
            $key
        );


    if (
        !hash_equals(
            $storedHash,
            $incomingHash
        )
    ) {
        json_out(401, [
            'ok' => false,
            'error' =>
                'Kredensial perangkat salah'
        ]);
    }


    /*
     * Jangan kembalikan hash API key ke file pemanggil.
     */
    unset(
        $device['api_key_hash']
    );

    return $device;
}
