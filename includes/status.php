<?php
/**
 * SmartGrow
 * File: includes/status.php
 *
 * Ringkasan kondisi SmartGrow:
 * - status ESP32 online/offline
 * - 3 sensor kelembapan tanah (T1-T3)
 * - pH dan kualitas air
 * - cuaca / hujan
 * - prediksi penyiraman
 * - status pompa
 * - data 3 tanaman
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

const SG_DEVICE_CODE = 'SG-001';
const SG_ONLINE_TIMEOUT_SEC = 30;
const SG_SENSOR_FRESH_TIMEOUT_SEC = 30;


/* =====================================================
   HELPER
===================================================== */

function sg_num(mixed $value, int $decimal = 1): ?float
{
    if ($value === null || $value === '') {
        return null;
    }

    return round((float)$value, $decimal);
}


function sg_moisture_condition(
    ?float $value,
    ?float $min,
    ?float $max
): string {
    if (
        $value === null
        || $min === null
        || $max === null
    ) {
        return 'NA';
    }

    if ($value < $min) {
        return 'KERING';
    }

    if ($value > $max) {
        return 'TERLALU_LEMBAP';
    }

    return 'IDEAL';
}


/* =====================================================
   STATUS UTAMA SMARTGROW
===================================================== */

function sg_status(): array
{
    $pdo = db();

    /* -------------------------------------------------
       1. DEVICE
    ------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT
            id,
            device_code,
            device_name,
            mode,
            pump_state,
            is_online,
            last_seen
        FROM devices
        WHERE device_code = ?
        LIMIT 1
    ");

    $stmt->execute([
        SG_DEVICE_CODE
    ]);

    $device = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$device) {
        return [
            'online' => false,
            'last_seen' => null,
            'mode' => null,
            'device' => null,
            'reading' => null,
            'weather' => null,
            'prediction' => null,
            'predictions' => [],
            'pump' => null,
            'plants' => [],
            'auto_settings' => null
        ];
    }

    $deviceId = (int)$device['id'];

    /* -------------------------------------------------
       1B. PENGATURAN AUTO
    ------------------------------------------------- */
    $stmt = $pdo->prepare("
        SELECT
            auto_mode,
            auto_irrigation_enabled,
            prediction_enabled,
            rain_detection_enabled,
            default_watering_duration_sec
        FROM system_settings
        WHERE device_id = ?
        LIMIT 1
    ");
    $stmt->execute([$deviceId]);
    $settingsRow = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

    $autoSettings = $settingsRow ? [
        'auto_mode' => strtoupper((string)$settingsRow['auto_mode']),
        'auto_irrigation_enabled' => (bool)$settingsRow['auto_irrigation_enabled'],
        'prediction_enabled' => (bool)$settingsRow['prediction_enabled'],
        'rain_detection_enabled' => (bool)$settingsRow['rain_detection_enabled'],
        'default_watering_duration_sec' => (int)$settingsRow['default_watering_duration_sec']
    ] : null;

    /* -------------------------------------------------
       2. STATUS ONLINE / OFFLINE

       ESP32 dianggap ONLINE jika last_seen <= 30 detik.
       last_seen diperbarui oleh ingest.php dan poll.php,
       sehingga status tetap akurat walaupun ESP32 sedang
       hanya melakukan polling command.
    ------------------------------------------------- */

    $lastSeen = $device['last_seen'] ?: null;
    $online = false;

    if ($lastSeen !== null) {
        $lastSeenTimestamp = strtotime(
            (string)$lastSeen
        );

        if ($lastSeenTimestamp !== false) {
            $elapsed =
                time() - $lastSeenTimestamp;

            $online =
                $elapsed >= 0
                && $elapsed <= SG_ONLINE_TIMEOUT_SEC;
        }
    }

    // Status online dihitung dari heartbeat. Pembacaan publik tidak menulis database.
    /* -------------------------------------------------
       3. SENSOR TERBARU
    ------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT
            moisture_1,
            moisture_2,
            moisture_3,
            water_ph,
            water_tds,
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

    $sensor =
        $stmt->fetch(PDO::FETCH_ASSOC);

    $reading = null;

    if ($sensor) {
        // Usia data sensor dihitung terpisah dari heartbeat perangkat.
        $recordedAt = $sensor['recorded_at'] ?? null;
        $timestamp = $recordedAt ? strtotime((string)$recordedAt) : false;
        $ageSec = $timestamp !== false ? time() - $timestamp : null;
        $isFresh = $ageSec !== null
            && $ageSec >= 0
            && $ageSec <= SG_SENSOR_FRESH_TIMEOUT_SEC;

        $moistures = [];

        for ($i = 1; $i <= 3; $i++) {
            $moistures[$i] = sg_num(
                $sensor['moisture_' . $i],
                1
            );
        }

        $validMoistures = array_filter(
            $moistures,
            static fn($value) =>
                $value !== null
        );

        $averageMoisture = null;

        if ($validMoistures) {
            $averageMoisture = round(
                array_sum($validMoistures)
                / count($validMoistures),
                1
            );
        }

        $reading = [
            'is_fresh' => $isFresh,
            'age_sec' => $ageSec,
            'recorded_at' =>
                $sensor['recorded_at'],

            'moisture' =>
                $moistures,

            'average_moisture' =>
                $averageMoisture,

            'water_ph' => sg_num(
                $sensor['water_ph'],
                2
            ),

            'water_tds' => sg_num(
                $sensor['water_tds'],
                2
            ),

            'water_quality' =>
                $sensor['water_quality'],

            'sensor_ok' =>
                (bool)$sensor['sensor_ok']
        ];
    }

    /* -------------------------------------------------
       4. CUACA TERBARU
    ------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT
            weather_condition,
            is_raining,
            air_temperature,
            air_humidity,
            recorded_at
        FROM weather_readings
        WHERE device_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");

    $stmt->execute([
        $deviceId
    ]);

    $weatherRow =
        $stmt->fetch(PDO::FETCH_ASSOC);

    $weather = null;

    if ($weatherRow) {
        $weather = [
            'condition' =>
                $weatherRow[
                    'weather_condition'
                ],

            'is_raining' =>
                (bool)$weatherRow[
                    'is_raining'
                ],

            'temperature' => sg_num(
                $weatherRow[
                    'air_temperature'
                ],
                1
            ),

            'humidity' => sg_num(
                $weatherRow[
                    'air_humidity'
                ],
                1
            ),

            'recorded_at' =>
                $weatherRow[
                    'recorded_at'
                ]
        ];
    }

    /* -------------------------------------------------
       5. PREDIKSI TERBARU T1-T3
    ------------------------------------------------- */

    // Selalu mulai dari tanaman aktif yang SEKARANG ada di posisi T1-T3.
    // LEFT JOIN menjaga tanaman baru tetap tampil walau belum punya prediksi.
    // Subquery memilih prediksi terakhir hanya untuk ID tanaman tersebut.
    $stmt = $pdo->prepare("
        SELECT
            ip.id,
            p.id AS plant_id,
            p.plant_code,
            p.plant_name,
            p.position_no,
            ip.soil_moisture,
            ip.water_ph,
            ip.is_raining,
            ip.moisture_condition,
            ip.prediction_status,
            ip.recommended_duration_sec,
            ip.reason,
            ip.predicted_at
        FROM plants p
        LEFT JOIN irrigation_predictions ip
          ON ip.id = (
              SELECT ip2.id
              FROM irrigation_predictions ip2
              WHERE ip2.device_id = p.device_id
                AND ip2.plant_id = p.id
              ORDER BY ip2.id DESC
              LIMIT 1
          )
        WHERE p.device_id = ?
          AND p.is_active = 1
          AND p.position_no BETWEEN 1 AND 3
        ORDER BY p.position_no ASC
    ");

    $stmt->execute([$deviceId]);
    $predictionRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $predictions = [];

    foreach ($predictionRows as $row) {
        $predictions[] = [
            'id' =>
                $row['id'] !== null ? (int)$row['id'] : null,

            'plant_id' =>
                $row['plant_id'] !== null
                    ? (int)$row['plant_id']
                    : null,

            'plant_code' =>
                $row['plant_code'],

            'plant_name' =>
                $row['plant_name'],

            'position' =>
                $row['position_no'] !== null
                    ? (int)$row['position_no']
                    : null,

            'soil_moisture' => sg_num(
                $row['soil_moisture'],
                1
            ),

            'water_ph' => sg_num(
                $row['water_ph'],
                2
            ),

            'is_raining' =>
                $row['is_raining'] !== null ? (bool)$row['is_raining'] : false,

            'moisture_condition' =>
                $row['moisture_condition'],

            'status' =>
                $row['prediction_status'],

            'duration_sec' =>
                $row['recommended_duration_sec'] !== null
                    ? (int)$row['recommended_duration_sec'] : 0,

            'reason' =>
                $row['reason'] ?? 'Menunggu prediksi pertama untuk tanaman ini. Pastikan ESP32 mengirim data sensor.',

            'predicted_at' =>
                $row['predicted_at']
        ];
    }

    /* -------------------------------------------------
       6. RINGKASAN PREDIKSI UTAMA

       Prioritas:
       1. AIR_TIDAK_COCOK
       2. DITUNDA_HUJAN
       3. SIRAM_SEKARANG
       4. BELUM_PERLU
    ------------------------------------------------- */

    $prediction = null;

    $priority = [
        'BELUM_PERLU' => 1,
        'SIRAM_SEKARANG' => 2,
        'DITUNDA_HUJAN' => 3,
        'AIR_TIDAK_COCOK' => 4
    ];

    foreach ($predictions as $item) {
        if ($prediction === null) {
            $prediction = $item;
            continue;
        }

        $currentPriority =
            $priority[
                $prediction['status']
            ] ?? 0;

        $itemPriority =
            $priority[
                $item['status']
            ] ?? 0;

        if (
            $itemPriority
            > $currentPriority
        ) {
            $prediction = $item;
        }
    }

    /* -------------------------------------------------
       7. STATUS POMPA
    ------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT
            pump_state,
            source,
            reason,
            recorded_at
        FROM pump_logs
        WHERE device_id = ?
        ORDER BY id DESC
        LIMIT 1
    ");

    $stmt->execute([
        $deviceId
    ]);

    $pumpLog =
        $stmt->fetch(PDO::FETCH_ASSOC);

    if ($pumpLog) {
        $pump = [
            'state' =>
                $pumpLog['pump_state'],

            'source' =>
                $pumpLog['source'],

            'reason' =>
                $pumpLog['reason'],

            'recorded_at' =>
                $pumpLog['recorded_at']
        ];
    } else {
        $pump = [
            'state' =>
                $device['pump_state'],

            'source' => null,
            'reason' => null,
            'recorded_at' => null
        ];
    }

    /* -------------------------------------------------
       8. TIGA TANAMAN
    ------------------------------------------------- */

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.plant_code,
            p.plant_name,
            p.position_no,
            p.planted_at,
            p.is_active,
            p.notes,
            ps.species_name,
            ps.moisture_min,
            ps.moisture_max,
            ps.ph_min,
            ps.ph_max
        FROM plants p
        LEFT JOIN plant_species ps
            ON ps.id = p.species_id
        WHERE p.device_id = ?
          AND p.position_no BETWEEN 1 AND 3
        ORDER BY p.position_no ASC
    ");

    $stmt->execute([
        $deviceId
    ]);

    $plantRows =
        $stmt->fetchAll(PDO::FETCH_ASSOC);

    $plants = [];

    foreach ($plantRows as $plantRow) {
        $position =
            (int)$plantRow['position_no'];

        $moisture = null;

        if (
            $reading !== null
            && array_key_exists(
                $position,
                $reading['moisture']
            )
        ) {
            $moisture =
                $reading['moisture'][
                    $position
                ];
        }

        $min = sg_num(
            $plantRow['moisture_min'],
            1
        );

        $max = sg_num(
            $plantRow['moisture_max'],
            1
        );

        $plants[] = [
            'id' =>
                (int)$plantRow['id'],

            'code' =>
                $plantRow['plant_code'],

            'name' =>
                $plantRow['plant_name'],

            'position' =>
                $position,

            'species' =>
                $plantRow[
                    'species_name'
                ],

            'planted_at' =>
                $plantRow['planted_at'],

            'active' =>
                (bool)$plantRow[
                    'is_active'
                ],

            'moisture' =>
                $moisture,

            'moisture_min' =>
                $min,

            'moisture_max' =>
                $max,

            'condition' =>
                sg_moisture_condition(
                    $moisture,
                    $min,
                    $max
                ),

            'ph_min' => sg_num(
                $plantRow['ph_min'],
                2
            ),

            'ph_max' => sg_num(
                $plantRow['ph_max'],
                2
            )
        ];
    }

    /* -------------------------------------------------
       9. HASIL AKHIR
    ------------------------------------------------- */

    return [
        'online' =>
            $online,

        'last_seen' =>
            $lastSeen,

        'mode' =>
            $device['mode'],

        'device' => [
            'id' =>
                $deviceId,

            'code' =>
                $device['device_code'],

            'name' =>
                $device['device_name']
        ],

        'reading' =>
            $reading,

        'weather' =>
            $weather,

        'prediction' =>
            $prediction,

        'predictions' =>
            $predictions,

        'pump' =>
            $pump,

        'plants' =>
            $plants,

        'auto_settings' =>
            $autoSettings
    ];
}
