<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

http_response_code(410);

echo json_encode([
    'ok' => false,
    'error' => 'endpoint_deprecated',
    'message' => 'Endpoint ini sudah tidak digunakan. Gunakan api/ingest.php.'
], JSON_UNESCAPED_UNICODE);

exit;
