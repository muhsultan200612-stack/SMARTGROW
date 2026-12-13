<?php
/**
 * SmartGrow - Smart Garden
 * File: api/tanaman.php
 *
 * API pengelolaan 3 tanaman SmartGrow:
 * - GET daftar T1-T3 + jenis tanaman + sensor terbaru
 * - POST tambah jenis
 * - POST tambah tanaman
 * - POST update tanaman
 * - POST aktif/nonaktif
 * - POST hapus tanaman
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

$user = require_operator();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');


function tanaman_out(
    int $code,
    array $data
): void {
    http_response_code($code);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


function tanaman_date_valid(
    string $value
): bool {
    if ($value === '') {
        return true;
    }

    $date = DateTime::createFromFormat(
        '!Y-m-d',
        $value
    );

    return (
        $date !== false
        && $date->format('Y-m-d') === $value
    );
}


function tanaman_number_or_null(
    mixed $value,
    int $decimal = 1
): ?float {
    if ($value === null || $value === '') {
        return null;
    }

    return round(
        (float)$value,
        $decimal
    );
}


$pdo = db();


/* =====================================================
   DEVICE SG-001
===================================================== */

$stmt = $pdo->prepare("
    SELECT id
    FROM devices
    WHERE device_code = ?
    LIMIT 1
");

$stmt->execute([
    'SG-001'
]);

$deviceId =
    $stmt->fetchColumn();

if (!$deviceId) {
    tanaman_out(404, [
        'ok' => false,
        'error' => 'device_not_found'
    ]);
}

$deviceId = (int)$deviceId;


/* =====================================================
   GET
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        /* Sensor terbaru */

        $stmt = $pdo->prepare("
            SELECT
                moisture_1,
                moisture_2,
                moisture_3,
                water_ph,
                water_quality,
                sensor_ok,
                recorded_at
            FROM sensor_readings
            WHERE device_id = ?
            ORDER BY id DESC
            LIMIT 1
        ");

        $stmt->execute([
            $deviceId
        ]);

        $reading =
            $stmt->fetch(PDO::FETCH_ASSOC)
            ?: null;


        /* T1-T3 */

        $stmt = $pdo->prepare("
            SELECT
                p.id,
                p.plant_code,
                p.plant_name,
                p.position_no,
                p.is_active,
                p.planted_at,
                p.notes,
                s.id AS species_id,
                s.species_name,
                s.moisture_min,
                s.moisture_max,
                s.ph_min,
                s.ph_max,
                s.description
            FROM plants p
            LEFT JOIN plant_species s
                ON s.id = p.species_id
            WHERE p.device_id = ?
              AND p.position_no BETWEEN 1 AND 3
            ORDER BY p.position_no ASC
        ");

        $stmt->execute([
            $deviceId
        ]);

        $plants = [];

        foreach (
            $stmt->fetchAll(PDO::FETCH_ASSOC)
            as $plant
        ) {
            $position =
                (int)$plant['position_no'];

            $moisture = null;

            if ($reading) {
                $key =
                    'moisture_' . $position;

                if (
                    array_key_exists(
                        $key,
                        $reading
                    )
                    && $reading[$key] !== null
                ) {
                    $moisture =
                        tanaman_number_or_null(
                            $reading[$key],
                            1
                        );
                }
            }

            $min =
                tanaman_number_or_null(
                    $plant['moisture_min'],
                    1
                );

            $max =
                tanaman_number_or_null(
                    $plant['moisture_max'],
                    1
                );

            $condition = 'NA';

            if (
                $moisture !== null
                && $min !== null
                && $max !== null
            ) {
                if ($moisture < $min) {
                    $condition = 'KERING';
                } elseif ($moisture > $max) {
                    $condition =
                        'TERLALU_LEMBAP';
                } else {
                    $condition = 'IDEAL';
                }
            }

            $daysPlanted = null;

            if (!empty($plant['planted_at'])) {
                try {
                    $start =
                        new DateTime(
                            $plant['planted_at']
                        );

                    $today =
                        new DateTime('today');

                    $daysPlanted =
                        (int)$start
                            ->diff($today)
                            ->format('%a');

                } catch (Throwable $e) {
                    $daysPlanted = null;
                }
            }

            $plants[] = [
                'id' =>
                    (int)$plant['id'],

                'code' =>
                    $plant['plant_code'],

                'name' =>
                    $plant['plant_name'],

                'position' =>
                    $position,

                'active' =>
                    (bool)$plant['is_active'],

                'planted_at' =>
                    $plant['planted_at'],

                'days_planted' =>
                    $daysPlanted,

                'notes' =>
                    $plant['notes'],

                'species_id' =>
                    $plant['species_id'] !== null
                        ? (int)$plant['species_id']
                        : null,

                'species' =>
                    $plant['species_name'],

                'description' =>
                    $plant['description'],

                'moisture' =>
                    $moisture,

                'moisture_min' =>
                    $min,

                'moisture_max' =>
                    $max,

                'condition' =>
                    $condition,

                'ph_min' =>
                    tanaman_number_or_null(
                        $plant['ph_min'],
                        2
                    ),

                'ph_max' =>
                    tanaman_number_or_null(
                        $plant['ph_max'],
                        2
                    )
            ];
        }


        /* Jenis tanaman */

        $stmt = $pdo->query("
            SELECT
                id,
                species_name,
                moisture_min,
                moisture_max,
                ph_min,
                ph_max,
                description
            FROM plant_species
            ORDER BY species_name ASC
        ");

        $species = [];

        foreach (
            $stmt->fetchAll(PDO::FETCH_ASSOC)
            as $item
        ) {
            $species[] = [
                'id' =>
                    (int)$item['id'],

                'name' =>
                    $item['species_name'],

                'moisture_min' =>
                    tanaman_number_or_null(
                        $item['moisture_min'],
                        1
                    ),

                'moisture_max' =>
                    tanaman_number_or_null(
                        $item['moisture_max'],
                        1
                    ),

                'ph_min' =>
                    tanaman_number_or_null(
                        $item['ph_min'],
                        2
                    ),

                'ph_max' =>
                    tanaman_number_or_null(
                        $item['ph_max'],
                        2
                    ),

                'description' =>
                    $item['description']
            ];
        }

        tanaman_out(200, [
            'ok' =>
                true,

            'plants' =>
                $plants,

            'species' =>
                $species,

            'latest_reading' => [
                'water_ph' =>
                    $reading
                        ? tanaman_number_or_null(
                            $reading['water_ph'],
                            2
                        )
                        : null,

                'water_quality' =>
                    $reading
                        ? $reading['water_quality']
                        : null,

                'sensor_ok' =>
                    $reading
                        ? (bool)$reading['sensor_ok']
                        : null,

                'recorded_at' =>
                    $reading
                        ? $reading['recorded_at']
                        : null
            ]
        ]);

    } catch (Throwable $e) {
        error_log(
            'SmartGrow api/tanaman GET: '
            . $e->getMessage()
        );

        tanaman_out(500, [
            'ok' => false,
            'error' => 'server'
        ]);
    }
}


/* =====================================================
   POST
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!is_superadmin($user)) {
        tanaman_out(403, [
            'ok' => false,
            'error' => 'forbidden',
            'message' => 'PETUGAS hanya memiliki akses lihat data tanaman.'
        ]);
    }

    $body = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($body)) {
        $body = $_POST;
    }

    /* CSRF */

    if (
        !hash_equals(
            (string)($_SESSION['csrf'] ?? ''),
            (string)($body['csrf'] ?? '')
        )
    ) {
        tanaman_out(400, [
            'ok' => false,
            'error' => 'token_csrf_tidak_valid'
        ]);
    }

    $action =
        trim(
            (string)($body['_action'] ?? '')
        );

    try {
        /* =============================================
           TAMBAH JENIS TANAMAN
        ============================================= */

        if ($action === 'add_species') {
            $speciesName = trim(
                (string)($body['species_name'] ?? '')
            );

            $moistureMin =
                isset($body['moisture_min'])
                    && is_numeric($body['moisture_min'])
                    ? (float)$body['moisture_min']
                    : null;

            $moistureMax =
                isset($body['moisture_max'])
                    && is_numeric($body['moisture_max'])
                    ? (float)$body['moisture_max']
                    : null;

            $phMin =
                isset($body['ph_min'])
                    && is_numeric($body['ph_min'])
                    ? (float)$body['ph_min']
                    : null;

            $phMax =
                isset($body['ph_max'])
                    && is_numeric($body['ph_max'])
                    ? (float)$body['ph_max']
                    : null;

            $description = trim(
                (string)($body['description'] ?? '')
            );

            if ($speciesName === '') {
                tanaman_out(400, [
                    'ok' => false,
                    'error' => 'nama_jenis_wajib'
                ]);
            }

            if (
                $moistureMin === null
                || $moistureMax === null
                || $moistureMin < 0
                || $moistureMax > 100
                || $moistureMin >= $moistureMax
            ) {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'rentang_kelembapan_tidak_valid'
                ]);
            }

            if (
                $phMin === null
                || $phMax === null
                || $phMin < 0
                || $phMax > 14
                || $phMin >= $phMax
            ) {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'rentang_ph_tidak_valid'
                ]);
            }

            $stmt = $pdo->prepare("
                SELECT id
                FROM plant_species
                WHERE LOWER(species_name) =
                      LOWER(?)
                LIMIT 1
            ");

            $stmt->execute([
                $speciesName
            ]);

            if ($stmt->fetchColumn()) {
                tanaman_out(409, [
                    'ok' => false,
                    'error' =>
                        'jenis_tanaman_sudah_ada'
                ]);
            }

            $stmt = $pdo->prepare("
                INSERT INTO plant_species
                (
                    species_name,
                    moisture_min,
                    moisture_max,
                    ph_min,
                    ph_max,
                    description
                )
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $speciesName,
                $moistureMin,
                $moistureMax,
                $phMin,
                $phMax,
                $description !== ''
                    ? $description
                    : null
            ]);

            tanaman_out(201, [
                'ok' => true,
                'message' =>
                    'Jenis tanaman berhasil ditambahkan.',
                'species_id' =>
                    (int)$pdo->lastInsertId()
            ]);
        }


        /* =============================================
           TAMBAH TANAMAN
        ============================================= */

        if ($action === 'add_plant') {
            $position =
                (int)($body['position'] ?? 0);

            $speciesId =
                (int)($body['species_id'] ?? 0);

            $name = trim(
                (string)($body['name'] ?? '')
            );

            $plantedAt = trim(
                (string)($body['planted_at'] ?? '')
            );

            $notes = trim(
                (string)($body['notes'] ?? '')
            );

            $active =
                !empty($body['active'])
                    ? 1
                    : 0;

            if (
                $position < 1
                || $position > 3
            ) {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'posisi_tidak_valid'
                ]);
            }

            if ($speciesId <= 0) {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'jenis_tanaman_wajib'
                ]);
            }

            if (!tanaman_date_valid($plantedAt)) {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'tanggal_tanam_tidak_valid'
                ]);
            }

            /* Posisi belum terisi */

            $stmt = $pdo->prepare("
                SELECT id
                FROM plants
                WHERE device_id = ?
                  AND position_no = ?
                LIMIT 1
            ");

            $stmt->execute([
                $deviceId,
                $position
            ]);

            if ($stmt->fetchColumn()) {
                tanaman_out(409, [
                    'ok' => false,
                    'error' =>
                        'posisi_sudah_terisi'
                ]);
            }

            /* Species valid */

            $stmt = $pdo->prepare("
                SELECT
                    id,
                    species_name,
                    description
                FROM plant_species
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([
                $speciesId
            ]);

            $selectedSpecies =
                $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$selectedSpecies) {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'jenis_tanaman_tidak_valid'
                ]);
            }

            if ($name === '') {
                $name =
                    $selectedSpecies['species_name']
                    . ' - Pot '
                    . $position;
            }

            if (
                $notes === ''
                && !empty(
                    $selectedSpecies['description']
                )
            ) {
                $notes =
                    $selectedSpecies['description'];
            }

            $plantCode =
                'T' . $position;

            $stmt = $pdo->prepare("
                SELECT id
                FROM plants
                WHERE device_id = ?
                  AND plant_code = ?
                LIMIT 1
            ");

            $stmt->execute([
                $deviceId,
                $plantCode
            ]);

            if ($stmt->fetchColumn()) {
                tanaman_out(409, [
                    'ok' => false,
                    'error' =>
                        'kode_tanaman_sudah_digunakan'
                ]);
            }

            $stmt = $pdo->prepare("
                INSERT INTO plants
                (
                    device_id,
                    species_id,
                    plant_code,
                    plant_name,
                    position_no,
                    is_active,
                    planted_at,
                    notes
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $deviceId,
                $speciesId,
                $plantCode,
                $name,
                $position,
                $active,
                $plantedAt !== ''
                    ? $plantedAt
                    : null,
                $notes !== ''
                    ? $notes
                    : null
            ]);

            tanaman_out(201, [
                'ok' => true,
                'message' =>
                    'Tanaman berhasil ditambahkan.',
                'plant_id' =>
                    (int)$pdo->lastInsertId()
            ]);
        }


        /* =============================================
           ACTION YANG MEMBUTUHKAN ID TANAMAN
        ============================================= */

        $id =
            (int)($body['id'] ?? 0);

        if ($id <= 0) {
            tanaman_out(400, [
                'ok' => false,
                'error' => 'id_tidak_valid'
            ]);
        }

        $stmt = $pdo->prepare("
            SELECT
                id,
                plant_code,
                plant_name,
                position_no
            FROM plants
            WHERE id = ?
              AND device_id = ?
              AND position_no BETWEEN 1 AND 3
            LIMIT 1
        ");

        $stmt->execute([
            $id,
            $deviceId
        ]);

        $existingPlant =
            $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existingPlant) {
            tanaman_out(404, [
                'ok' => false,
                'error' =>
                    'tanaman_tidak_ditemukan'
            ]);
        }


        /* =============================================
           UPDATE TANAMAN
        ============================================= */

        if ($action === 'update') {
            $name = trim(
                (string)($body['name'] ?? '')
            );

            $speciesId =
                (int)($body['species_id'] ?? 0);

            $plantedAt = trim(
                (string)($body['planted_at'] ?? '')
            );

            $notes = trim(
                (string)($body['notes'] ?? '')
            );

            $active =
                !empty($body['active'])
                    ? 1
                    : 0;

            if ($name === '') {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'nama_tanaman_wajib'
                ]);
            }

            if ($speciesId <= 0) {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'jenis_tanaman_wajib'
                ]);
            }

            if (!tanaman_date_valid($plantedAt)) {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'tanggal_tanam_tidak_valid'
                ]);
            }

            $stmt = $pdo->prepare("
                SELECT id
                FROM plant_species
                WHERE id = ?
                LIMIT 1
            ");

            $stmt->execute([
                $speciesId
            ]);

            if (!$stmt->fetchColumn()) {
                tanaman_out(400, [
                    'ok' => false,
                    'error' =>
                        'jenis_tanaman_tidak_valid'
                ]);
            }

            $stmt = $pdo->prepare("
                UPDATE plants
                SET
                    plant_name = ?,
                    species_id = ?,
                    planted_at = ?,
                    notes = ?,
                    is_active = ?
                WHERE id = ?
                  AND device_id = ?
                  AND position_no BETWEEN 1 AND 3
            ");

            $stmt->execute([
                $name,
                $speciesId,
                $plantedAt !== ''
                    ? $plantedAt
                    : null,
                $notes !== ''
                    ? $notes
                    : null,
                $active,
                $id,
                $deviceId
            ]);

            tanaman_out(200, [
                'ok' => true,
                'message' =>
                    'Data tanaman berhasil diperbarui.'
            ]);
        }


        /* =============================================
           AKTIF / NONAKTIF
        ============================================= */

        if ($action === 'toggle_active') {
            $stmt = $pdo->prepare("
                UPDATE plants
                SET is_active =
                    CASE
                        WHEN is_active = 1
                        THEN 0
                        ELSE 1
                    END
                WHERE id = ?
                  AND device_id = ?
                  AND position_no BETWEEN 1 AND 3
            ");

            $stmt->execute([
                $id,
                $deviceId
            ]);

            tanaman_out(200, [
                'ok' => true,
                'message' =>
                    'Status tanaman berhasil diubah.'
            ]);
        }


        /* =============================================
           HAPUS TANAMAN
        ============================================= */

        if ($action === 'delete_plant') {
            /*
             * Sensor reading tidak dihapus karena data
             * sensor merupakan riwayat device.
             *
             * Jika database mempunyai foreign key dari
             * irrigation_predictions ke plants, hapus
             * prediksi tanaman ini terlebih dahulu agar
             * penghapusan tanaman tidak gagal.
             */
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                DELETE FROM irrigation_predictions
                WHERE device_id = ?
                  AND plant_id = ?
            ");

            $stmt->execute([
                $deviceId,
                $id
            ]);

            $stmt = $pdo->prepare("
                DELETE FROM plants
                WHERE id = ?
                  AND device_id = ?
                  AND position_no BETWEEN 1 AND 3
            ");

            $stmt->execute([
                $id,
                $deviceId
            ]);

            if ($stmt->rowCount() < 1) {
                $pdo->rollBack();

                tanaman_out(500, [
                    'ok' => false,
                    'error' =>
                        'gagal_menghapus_tanaman'
                ]);
            }

            $pdo->commit();

            tanaman_out(200, [
                'ok' => true,
                'message' =>
                    'Tanaman berhasil dihapus dan posisi sekarang kosong.',
                'position' =>
                    (int)$existingPlant['position_no'],
                'plant_code' =>
                    $existingPlant['plant_code']
            ]);
        }


        tanaman_out(400, [
            'ok' => false,
            'error' =>
                'action_tidak_dikenal'
        ]);

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            'SmartGrow api/tanaman POST: '
            . $e->getMessage()
        );

        tanaman_out(500, [
            'ok' => false,
            'error' => 'server'
        ]);
    }
}


tanaman_out(405, [
    'ok' => false,
    'error' => 'method_not_allowed'
]);
