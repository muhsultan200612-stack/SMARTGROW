<?php
/**
 * SmartGrow - API Cuaca Berdasarkan Lokasi Perangkat
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/weather_service.php';

require_login();

$pdo = db();

$stmt = $pdo->prepare("\n    SELECT id\n    FROM devices\n    WHERE device_code = ?\n    LIMIT 1\n");
$stmt->execute(['SG-001']);
$deviceId = (int)($stmt->fetchColumn() ?: 0);

if ($deviceId <= 0) {
    http_response_code(404);
    echo json_encode([
        'ok' => false,
        'error' => 'device_not_found'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

header(
    'Content-Type: application/json; charset=utf-8'
);
header('Cache-Control: no-store');

try {
    echo json_encode(
        [
            'ok' => true,
            'weather' =>
                sg_weather_for_device($pdo, $deviceId)
        ],
        JSON_UNESCAPED_UNICODE
    );

} catch (Throwable $e) {
    error_log(
        'SmartGrow api/weather.php: '
        . $e->getMessage()
    );

    http_response_code(503);

    echo json_encode(
        [
            'ok' => false,
            'error' =>
                'weather_unavailable',

            'message' =>
                'Data cuaca lokasi perangkat belum dapat diambil.'
        ],
        JSON_UNESCAPED_UNICODE
    );
}
