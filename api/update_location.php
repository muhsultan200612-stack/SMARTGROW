<?php
/**
 * SmartGrow - Update lokasi perangkat dari Geolocation browser/HP.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_operator();
$pdo = db();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');


function location_out(int $code, array $data): void
{
    http_response_code($code);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    location_out(405, [
        'ok' => false,
        'error' => 'method_not_allowed'
    ]);
}


$body = json_decode(
    file_get_contents('php://input'),
    true
);

if (!is_array($body)) {
    location_out(400, [
        'ok' => false,
        'error' => 'json_tidak_valid'
    ]);
}


$csrf = (string)($body['csrf'] ?? '');

if (
    $csrf === ''
    || !hash_equals(
        $_SESSION['csrf'] ?? '',
        $csrf
    )
) {
    location_out(400, [
        'ok' => false,
        'error' => 'token_csrf_tidak_valid'
    ]);
}


$deviceCode =
    trim(
        (string)(
            $body['device_code']
            ?? 'SG-001'
        )
    );

$latitude =
    $body['latitude']
    ?? null;

$longitude =
    $body['longitude']
    ?? null;


if (
    !is_numeric($latitude)
    || !is_numeric($longitude)
) {
    location_out(400, [
        'ok' => false,
        'error' => 'koordinat_tidak_valid'
    ]);
}


$latitude = (float)$latitude;
$longitude = (float)$longitude;


if ($latitude < -90 || $latitude > 90) {
    location_out(400, [
        'ok' => false,
        'error' => 'latitude_tidak_valid'
    ]);
}


if ($longitude < -180 || $longitude > 180) {
    location_out(400, [
        'ok' => false,
        'error' => 'longitude_tidak_valid'
    ]);
}


try {
    $stmt = $pdo->prepare("
        UPDATE devices
        SET
            latitude = ?,
            longitude = ?,
            location_updated_at = NOW()
        WHERE device_code = ?
    ");

    $stmt->execute([
        $latitude,
        $longitude,
        $deviceCode
    ]);

    if ($stmt->rowCount() < 1) {
        $check = $pdo->prepare("
            SELECT id
            FROM devices
            WHERE device_code = ?
            LIMIT 1
        ");

        $check->execute([
            $deviceCode
        ]);

        if (!$check->fetchColumn()) {
            location_out(404, [
                'ok' => false,
                'error' => 'device_tidak_ditemukan'
            ]);
        }
    }

    if (function_exists('log_activity')) {
        try {
            log_activity(
                'UPDATE_DEVICE_LOCATION',
                'Memperbarui lokasi perangkat '
                . $deviceCode
                . ' menjadi '
                . number_format($latitude, 6, '.', '')
                . ', '
                . number_format($longitude, 6, '.', '')
            );
        } catch (Throwable $logError) {
            error_log(
                'SmartGrow location audit: '
                . $logError->getMessage()
            );
        }
    }

    location_out(200, [
        'ok' => true,
        'device_code' => $deviceCode,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'message' =>
            'Lokasi perangkat berhasil diperbarui.'
    ]);

} catch (PDOException $e) {
    error_log(
        'SmartGrow update_location.php: '
        . $e->getMessage()
    );

    location_out(500, [
        'ok' => false,
        'error' => 'database',
        'message' =>
            'Kolom lokasi belum tersedia. Jalankan file SQL migrasi terlebih dahulu.'
    ]);
}
