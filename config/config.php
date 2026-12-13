<?php
/**
 * SmartGrow
 * File: config/config.php
 *
 * Konfigurasi utama aplikasi.
 */

declare(strict_types=1);


/* =====================================================
   DATABASE
===================================================== */

// Docker: kredensial disuntikkan melalui environment, bukan source code.
foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $key) {
    $value = getenv($key);
    if ($value === false || $value === '') {
        throw new RuntimeException('Konfigurasi database belum lengkap: ' . $key);
    }
    define($key, $value);
}
define('APP_ENV', getenv('APP_ENV') ?: 'production');

/* =====================================================
   APPLICATION
===================================================== */

define(
    'APP_NAME',
    'SmartGrow'
);


/* =====================================================
   DEVICE / CONTROL
===================================================== */

/*
 * Jika mode MANUAL dibiarkan terlalu lama,
 * sistem dapat mengembalikannya ke AUTO.
 */
define(
    'MANUAL_TIMEOUT_MIN',
    30
);

/*
 * Command PENDING yang lebih tua dari nilai ini
 * dapat dianggap kedaluwarsa.
 */
define(
    'COMMAND_EXPIRE_SEC',
    120
);

/*
 * Disamakan dengan includes/status.php:
 * ESP32 dianggap offline setelah lebih dari 30 detik
 * tidak melakukan heartbeat / komunikasi.
 */
define(
    'OFFLINE_AFTER_SEC',
    30
);


/* =====================================================
   TIMEZONE
===================================================== */

date_default_timezone_set(
    'Asia/Makassar'
);
