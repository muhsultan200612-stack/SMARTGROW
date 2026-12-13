<?php
require_once __DIR__ . '/../config/config.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME),
            DB_USER, DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec("SET time_zone = '+08:00'"); // samakan dengan WITA
    }
    return $pdo;
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function log_activity(
    ?int $userId,
    string $action,
    string $detail = '',
    ?string $module = null,
    string $status = 'sukses',
    mixed $data = null
): void {

    $pdo = db();

    $allowedStatus = [
        'sukses',
        'gagal',
        'peringatan'
    ];

    if (!in_array($status, $allowedStatus, true)) {
        $status = 'sukses';
    }

    $userName = null;
    $roleSnapshot = null;

    if ($userId !== null) {

        try {
            $stmtUser = $pdo->prepare("
                SELECT
                    username,
                    full_name,
                    role
                FROM users
                WHERE id = ?
                LIMIT 1
            ");

            $stmtUser->execute([$userId]);

            if ($row = $stmtUser->fetch()) {

                $userName =
                    $row['full_name']
                    ?: $row['username'];

                $rawRole =
                    strtoupper(
                        trim(
                            (string)($row['role'] ?? '')
                        )
                    );

                $roleSnapshot =
                    match ($rawRole) {
                        'ADMIN' => 'SUPERADMIN',
                        'USER'  => 'PETUGAS',
                        default => $rawRole
                    };
            }
        } catch (Throwable $e) {
            // Audit tidak boleh menggagalkan proses utama.
        }
    }

    $ipAddress =
        $_SERVER['REMOTE_ADDR']
        ?? null;

    $json = null;

    if ($data !== null) {

        $encoded =
            json_encode(
                $data,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
            );

        if (is_string($encoded)) {
            $json = $encoded;
        }
    }

    try {

        $stmt = $pdo->prepare("
            INSERT INTO activity_logs (
                user_id,
                user_name,
                role_snapshot,
                action,
                module,
                detail,
                status,
                ip_address,
                data_json
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $userId,
            $userName,
            $roleSnapshot,
            mb_substr($action, 0, 50),
            $module !== null
                ? mb_substr($module, 0, 50)
                : null,
            mb_substr($detail, 0, 255),
            $status,
            $ipAddress !== null
                ? mb_substr((string)$ipAddress, 0, 45)
                : null,
            $json
        ]);

    } catch (Throwable $e) {

        /*
         * Fallback untuk database yang belum dimigrasi.
         * Pemanggilan lama tetap bekerja.
         */
        try {
            $pdo->prepare("
                INSERT INTO activity_logs (
                    user_id,
                    action,
                    detail
                )
                VALUES (?, ?, ?)
            ")->execute([
                $userId,
                mb_substr($action, 0, 50),
                mb_substr($detail, 0, 255)
            ]);
        } catch (Throwable $ignored) {
            // Audit tidak boleh mematikan fitur utama.
        }
    }
}
