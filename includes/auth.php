<?php
/**
 * SmartGrow
 * File: includes/auth.php
 *
 * Sistem autentikasi + role:
 * - SUPERADMIN : akses penuh
 * - PETUGAS    : akses operasional
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';


/* =====================================================
   SESSION
===================================================== */

if (session_status() === PHP_SESSION_NONE) {

    $isHttps = APP_ENV === 'production' || (
        !empty($_SERVER['HTTPS'])
        && strtolower(
            (string)$_SERVER['HTTPS']
        ) !== 'off');

    ini_set(
        'session.use_strict_mode',
        '1'
    );

    ini_set(
        'session.use_only_cookies',
        '1'
    );

    session_set_cookie_params([
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
        'path'     => '/'
    ]);

    session_start();
}


/* =====================================================
   USER YANG SEDANG LOGIN
===================================================== */

function current_user(): ?array
{
    $user =
        $_SESSION['user']
        ?? null;

    return is_array($user)
        ? $user
        : null;
}


/* =====================================================
   NORMALISASI ROLE
===================================================== */

function normalize_role(
    mixed $role
): string {

    $role =
        strtoupper(
            trim(
                (string)$role
            )
        );

    /*
     * Kompatibilitas sementara jika session lama
     * masih menyimpan ADMIN / USER.
     */
    return match ($role) {
        'ADMIN' => 'SUPERADMIN',
        'USER'  => 'PETUGAS',
        default => $role
    };
}


/* =====================================================
   WAJIB LOGIN
===================================================== */

function require_login(): array
{
    $user =
        current_user();

    if (!$user) {

        header(
            'Location: /login.php'
        );

        exit;
    }

    /*
     * Selalu kembalikan role yang sudah dinormalisasi.
     */
    $user['role'] =
        normalize_role(
            $user['role']
            ?? ''
        );

    return $user;
}


/* =====================================================
   HELPER ROLE
===================================================== */

function user_has_role(
    array $user,
    string|array $roles
): bool {

    $allowedRoles =
        is_array($roles)
            ? $roles
            : [$roles];

    $allowedRoles =
        array_map(
            static fn ($role) =>
                normalize_role($role),
            $allowedRoles
        );

    $userRole =
        normalize_role(
            $user['role']
            ?? ''
        );

    return in_array(
        $userRole,
        $allowedRoles,
        true
    );
}


function is_superadmin(
    ?array $user = null
): bool {

    $user =
        $user
        ?? current_user();

    return is_array($user)
        && user_has_role(
            $user,
            'SUPERADMIN'
        );
}


function is_petugas(
    ?array $user = null
): bool {

    $user =
        $user
        ?? current_user();

    return is_array($user)
        && user_has_role(
            $user,
            'PETUGAS'
        );
}


/* =====================================================
   WAJIB ROLE TERTENTU
===================================================== */

function require_role(
    string|array $roles
): array {

    $user =
        require_login();

    if (
        !user_has_role(
            $user,
            $roles
        )
    ) {

        http_response_code(403);

        exit(
            'Akses ditolak. '
            . 'Anda tidak memiliki izin '
            . 'untuk membuka halaman ini.'
        );
    }

    return $user;
}


/* =====================================================
   WAJIB SUPERADMIN
===================================================== */

function require_superadmin(): array
{
    return require_role(
        'SUPERADMIN'
    );
}


/*
 * Alias lama.
 * File SmartGrow lama yang masih memanggil
 * require_admin() tetap bekerja, tetapi sekarang
 * artinya SUPERADMIN.
 */
function require_admin(): array
{
    return require_superadmin();
}


/* =====================================================
   AKSES OPERASIONAL
===================================================== */

function require_operator(): array
{
    return require_role([
        'SUPERADMIN',
        'PETUGAS'
    ]);
}


/* =====================================================
   CSRF TOKEN
===================================================== */

function csrf_token(): string
{
    $token =
        $_SESSION['csrf']
        ?? '';

    if (
        !is_string($token)
        || strlen($token) < 32
    ) {

        $token =
            bin2hex(
                random_bytes(32)
            );

        $_SESSION['csrf'] =
            $token;
    }

    return $token;
}


/* =====================================================
   VALIDASI CSRF
===================================================== */

function csrf_valid(
    mixed $token
): bool {

    $sessionToken =
        $_SESSION['csrf']
        ?? '';

    if (
        !is_string($sessionToken)
        || $sessionToken === ''
        || !is_string($token)
        || $token === ''
    ) {
        return false;
    }

    return hash_equals(
        $sessionToken,
        $token
    );
}


/* =====================================================
   CEK CSRF FORM POST
===================================================== */

function csrf_check(): void
{
    $token =
        $_POST['csrf']
        ?? '';

    if (!csrf_valid($token)) {

        http_response_code(400);

        exit(
            'Token CSRF tidak valid.'
        );
    }
}
