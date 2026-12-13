<?php
/**
 * SmartGrow
 * File: api/status.php
 *
 * Endpoint read-only untuk mengambil status terbaru SmartGrow.
 * Data utama dirakit oleh includes/status.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/status.php';

header(
    'Content-Type: application/json; charset=utf-8'
);
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode(
        [
            'ok' => false,
            'error' => 'method_not_allowed'
        ],
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

try {
    $status =
        sg_status();

    /*
     * Struktur utama tetap dipertahankan agar kompatibel
     * dengan dashboard.php, monitoring.php, prediksi.php,
     * cuaca.php, dan halaman SmartGrow lainnya.
     */
    $status['ok'] = true;

    echo json_encode(
        $status,
        JSON_UNESCAPED_UNICODE
    );

} catch (Throwable $e) {
    error_log(
        'SmartGrow api/status.php: '
        . $e->getMessage()
    );

    http_response_code(500);

    echo json_encode(
        [
            'ok' => false,
            'error' => 'server',
            'message' =>
                'Status SmartGrow belum dapat diambil.'
        ],
        JSON_UNESCAPED_UNICODE
    );
}
