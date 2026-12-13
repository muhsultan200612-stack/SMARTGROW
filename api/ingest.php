<?php
/**
 * SmartGrow - Smart Garden
 * API penerimaan data sensor ESP32.
 *
 * Header wajib:
 * - X-Device-Code
 * - X-API-Key 
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/device_auth.php';
require_once __DIR__ . '/../includes/prediction.php';
require_once __DIR__ . '/../includes/weather_service.php';

$dev = authenticate_device();
$pdo = db();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const AUTO_COOLDOWN_SEC = 300; // 5 menit, sama dengan scheduler


function ingest_out(int $code, array $data): void
{
    http_response_code($code);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}


function nullable_number(
    array $body,
    string $key,
    ?float $min = null,
    ?float $max = null
): ?float {
    if (
        !array_key_exists($key, $body)
        || $body[$key] === null
        || $body[$key] === ''
    ) {
        return null;
    }

    if (!is_numeric($body[$key])) {
        throw new InvalidArgumentException(
            $key . '_tidak_valid'
        );
    }

    $value = (float)$body[$key];

    if ($min !== null && $value < $min) {
        throw new InvalidArgumentException(
            $key . '_di_bawah_batas'
        );
    }

    if ($max !== null && $value > $max) {
        throw new InvalidArgumentException(
            $key . '_di_atas_batas'
        );
    }

    return $value;
}


/**
 * Pembacaan moisture diproses per sensor.
 * Nilai yang hilang/tidak numerik/di luar 0-100 menjadi NULL untuk sensor itu
 * saja, bukan menggagalkan seluruh paket ingest T1-T3.
 */
function nullable_soil_percentage(array $body, string $key): ?float
{
    if (!array_key_exists($key, $body) || $body[$key] === null || $body[$key] === '') {
        return null;
    }

    if (!is_numeric($body[$key])) {
        return null;
    }

    $value = (float)$body[$key];
    if (!is_finite($value) || $value < 0.0 || $value > 100.0) {
        return null;
    }

    return $value;
}


/**
 * Laporan status relay ESP32 adalah opsi untuk firmware lama.
 * Firmware baru wajib mengirim ketiga nilai boolean sekaligus.
 * Tidak menerima string 'ON'/'OFF' agar input tidak ambigu.
 * Ini merupakan status yang dilaporkan firmware, bukan pengukuran listrik.
 */
function relay_states_from_body(array $body): ?array
{
    $fields = ['pump1_on', 'pump2_on', 'pump3_on'];
    $present = 0;
    foreach ($fields as $field) {
        if (array_key_exists($field, $body)) $present++;
    }
    if ($present === 0) return null;
    if ($present !== 3) {
        throw new InvalidArgumentException('status_pompa_harus_lengkap');
    }
    $states = [];
    foreach ($fields as $field) {
        if (!is_bool($body[$field])) {
            throw new InvalidArgumentException($field . '_harus_boolean');
        }
        $states[] = $body[$field] ? 'ON' : 'OFF';
    }
    return $states;
}

/* =====================================================
   HANYA POST
===================================================== */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ingest_out(405, [
        'ok' => false,
        'error' => 'method_not_allowed'
    ]);
}


/* =====================================================
   BACA JSON
===================================================== */

$body = json_decode(
    file_get_contents('php://input'),
    true
);

if (!is_array($body)) {
    ingest_out(400, [
        'ok' => false,
        'error' => 'json_tidak_valid'
    ]);
}


try {
    $deviceId = (int)$dev['id'];
    $relayStates = relay_states_from_body($body);

    /* =================================================
       SENSOR T1-T3
    ================================================= */

    // T1, T2, dan T3 divalidasi sendiri-sendiri.
    // Sensor yang gagal dikirim sebagai NULL; pembacaan sensor lain tetap disimpan.
    $moisture1 = nullable_soil_percentage($body, 'moisture_1');
    $moisture2 = nullable_soil_percentage($body, 'moisture_2');
    $moisture3 = nullable_soil_percentage($body, 'moisture_3');

    $soilSensorStatus = [
        'T1' => $moisture1 !== null,
        'T2' => $moisture2 !== null,
        'T3' => $moisture3 !== null
    ];
    $validSoilSensorCount = count(array_filter($soilSensorStatus));

    // Diagnostik RAW 3 sensor. Tidak dianggap persentase kelembapan.
    $rawT1 = nullable_number($body, 'raw_t1', 0, 4095);
    $rawT2 = nullable_number($body, 'raw_t2', 0, 4095);
    $rawT3 = nullable_number($body, 'raw_t3', 0, 4095);

    /* =================================================
       pH AIR
    ================================================= */

    $waterPh = nullable_number(
        $body,
        'water_ph',
        0,
        14
    );

    /* =================================================
       TDS AIR (ppm) - sudah ada di tabel sensor_readings
       null boleh untuk sensor belum terbaca
    ================================================= */

    $waterTds = nullable_number(
        $body,
        'water_tds',
        0,
        100000
    );

    /* =================================================
       KUALITAS AIR
    ================================================= */

    $waterQuality = strtoupper(
        trim(
            (string)(
                $body['water_quality']
                ?? 'BELUM_DIKETAHUI'
            )
        )
    );

    $allowedWaterQuality = [
        'COCOK',
        'TIDAK_COCOK',
        'BELUM_DIKETAHUI'
    ];

    if (
        !in_array(
            $waterQuality,
            $allowedWaterQuality,
            true
        )
    ) {
        throw new InvalidArgumentException(
            'water_quality_tidak_valid'
        );
    }

    /* =================================================
       STATUS SENSOR
    ================================================= */

    $sensorOk = filter_var(
        $body['sensor_ok'] ?? false,
        FILTER_VALIDATE_BOOLEAN,
        FILTER_NULL_ON_FAILURE
    );

    if ($sensorOk === null) {
        $sensorOk = false;
    }

    /* =================================================
       CUACA BERDASARKAN LOKASI PERANGKAT

       ESP32 tidak menentukan koordinat cuaca.
       Lokasi terakhir perangkat diperbarui dari
       browser/HP pada halaman Cuaca.
    ================================================= */

    $weatherData = null;

    try {
        $weatherData =
            sg_weather_for_device($pdo, $deviceId);

    } catch (Throwable $weatherError) {
        error_log(
            'SmartGrow weather ingest: '
            . $weatherError->getMessage()
        );
    }

    if ($weatherData !== null) {
        $weatherCondition =
            $weatherData['current'][
                'condition'
            ];

        $isRaining =
            (bool)$weatherData['current'][
                'is_raining'
            ];

        $airTemperature =
            $weatherData['current'][
                'temperature'
            ];

        $airHumidity =
            $weatherData['current'][
                'humidity'
            ];

    } else {
        /* Fail-safe: jangan menyamarkan data cuaca lama menjadi data baru.
         * Cuaca tidak diketahui dan prediksi AUTO harus menahan pompa.
         */
        $weatherCondition = 'TIDAK_DIKETAHUI';
        $isRaining = false;  // Bukan klaim bahwa cuaca tidak hujan.
        $airTemperature = null;
        $airHumidity = null;
    }


    /* =================================================
       SIMPAN DATA
    ================================================= */

    $pdo->beginTransaction();

    /* Sensor readings */

    $stmt = $pdo->prepare("
        INSERT INTO sensor_readings
        (
            device_id,
            moisture_1,
            moisture_2,
            moisture_3,
            raw_t1,
            raw_t2,
            raw_t3,
            water_ph,
            water_tds,
            water_quality,
            sensor_ok,
            recorded_at
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");

    $stmt->execute([
        $deviceId,
        $moisture1,
        $moisture2,
        $moisture3,
        $rawT1,
        $rawT2,
        $rawT3,
        $waterPh,
        $waterTds,
        $waterQuality,
        $sensorOk ? 1 : 0
    ]);

    $sensorReadingId =
        (int)$pdo->lastInsertId();

    /* Weather readings */

    $stmt = $pdo->prepare("
        INSERT INTO weather_readings
        (
            device_id,
            weather_condition,
            is_raining,
            air_temperature,
            air_humidity,
            recorded_at
        )
        VALUES (?, ?, ?, ?, ?, NOW())
    ");

    $stmt->execute([
        $deviceId,
        $weatherCondition,
        $isRaining ? 1 : 0,
        $airTemperature,
        $airHumidity
    ]);

    $weatherReadingId =
        (int)$pdo->lastInsertId();

    /* Heartbeat device */

    $stmt = $pdo->prepare("
        UPDATE devices
        SET
            last_seen = NOW(),
            is_online = 1
        WHERE id = ?
    ");

    $stmt->execute([
        $deviceId
    ]);

    // Status relay yang dilaporkan firmware disimpan satu transaksi dengan sensor.
    // Bila firmware lama belum mengirim, status perangkat tidak ditimpa.
    if ($relayStates !== null) {
        $stateStmt = $pdo->prepare("
            UPDATE devices
            SET pump1_state = ?, pump2_state = ?, pump3_state = ?,
                pump_state = CASE WHEN ? = 'ON' OR ? = 'ON' OR ? = 'ON'
                    THEN 'ON' ELSE 'OFF' END
            WHERE id = ?
        ");
        $stateStmt->execute([
            $relayStates[0], $relayStates[1], $relayStates[2],
            $relayStates[0], $relayStates[1], $relayStates[2], $deviceId
        ]);
    }

    // Data sensor dan status cuaca tetap tersimpan meskipun prediksi gagal.
    $pdo->commit();

    /* =================================================
       PREDIKSI T1-T3
    ================================================= */

    $predictions = [];
    $pumpDecision = [
        'decision' => 'TETAP_OFF',
        'should_water' => false,
        'need_water_count' => 0,
        'total_plants' => 0,
        'minimum_required' => SG_MIN_PLANTS_TO_WATER,
        'valid_soil_count' => $validSoilSensorCount,
        'invalid_soil_count' => 3 - $validSoilSensorCount,
        'recommended_duration_sec' => 0,
        'reason' => 'Prediksi belum tersedia atau gagal dievaluasi.'
    ];
    $predictionError = null;
    $pumpTargets = [];

    try {
        if ($weatherData === null) {
            throw new RuntimeException('Cuaca Open-Meteo tidak tersedia; prediksi AUTO ditahan.');
        }
        $predictions = smartgrow_create_predictions($pdo, $deviceId);
        $pumpDecision = smartgrow_global_pump_decision($predictions);

        foreach ($predictions as $prediction) {
            if (($prediction['status'] ?? '') !== 'SIRAM_SEKARANG') {
                continue;
            }
            $pumpNo = (int)($prediction['pump_no'] ?? 0);
            if ($pumpNo < 1 || $pumpNo > 3) {
                continue;
            }
            $pumpTargets[] = [
                'pump_no' => $pumpNo,
                'plant_code' => (string)($prediction['plant_code'] ?? ''),
                'duration_sec' => min(60, max(0, (int)($prediction['duration_sec'] ?? 0)))
            ];
        }
    } catch (Throwable $predictionException) {
        $predictionError = 'prediction_unavailable';
        error_log('SmartGrow ingest prediction: ' . $predictionException->getMessage());
    }


    /* =================================================
       STATUS DEVICE & PENGATURAN AUTO
    ================================================= */

    $stmt = $pdo->prepare("
        SELECT mode
        FROM devices
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $deviceId
    ]);

    $deviceMode = strtoupper(
        (string)$stmt->fetchColumn()
    );

    $stmt = $pdo->prepare("
        SELECT auto_irrigation_enabled
        FROM system_settings
        WHERE device_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $deviceId
    ]);

    $autoIrrigationEnabled =
        (bool)$stmt->fetchColumn();

    /* =================================================
       COOLDOWN AUTO 1 MENIT

       Setelah PUMP_ON AUTO selesai (DONE), sistem
       menunggu 60 detik sebelum boleh membuat
       PUMP_ON AUTO berikutnya.
    ================================================= */

    $cooldownRemainingSec = 0;

    $stmt = $pdo->prepare("
        SELECT
            GREATEST(
                0,
                ? - TIMESTAMPDIFF(
                    SECOND,
                    executed_at,
                    NOW()
                )
            ) AS remaining_sec
        FROM pump_commands
        WHERE device_id = ?
          AND source = 'AUTO'
          AND command = 'PUMP_ON'
          AND status = 'DONE'
          AND executed_at IS NOT NULL
        ORDER BY executed_at DESC
        LIMIT 1
    ");

    $stmt->execute([
        AUTO_COOLDOWN_SEC,
        $deviceId
    ]);

    $remaining = $stmt->fetchColumn();

    if ($remaining !== false) {
        $cooldownRemainingSec =
            max(0, (int)$remaining);
    }

    $cooldownActive =
        $cooldownRemainingSec > 0;

    /* =================================================
       AUTO PUMP DIKENDALIKAN OLEH SCHEDULER SESUAI JADWAL

       ingest.php tetap menyimpan sensor, cuaca, dan hasil prediksi.
       PUMP_ON AUTO hanya dibuat oleh scheduler.php ketika jadwal
       aktif tiba, device berada pada mode AUTO, dan seluruh syarat
       sensor, kualitas air, cuaca, serta batas minimum tanaman terpenuhi.
    ================================================= */

    $autoCommandQueued = false;
    $autoCommandId = null;

    ingest_out(200, [
        'ok' => true,

        'sensor_reading_id' =>
            $sensorReadingId,

        'water_tds_saved' => $waterTds,
        'soil_sensor_status' => $soilSensorStatus,
        'valid_soil_sensor_count' => $validSoilSensorCount,
        'pump_states_synced' => $relayStates !== null,

        'weather_reading_id' =>
            $weatherReadingId,

        'weather_source' => [
            'location' =>
                $weatherData !== null
                    ? $weatherData['location']
                    : null,

            'latitude' =>
                $weatherData !== null
                    ? $weatherData['latitude']
                    : null,

            'longitude' =>
                $weatherData !== null
                    ? $weatherData['longitude']
                    : null,

            'location_source' =>
                $weatherData !== null
                    ? $weatherData['location_source']
                    : null,

            'source' =>
                $weatherData !== null ? 'Open-Meteo' : null,

            'forecast_rain_probability_max' =>
                $weatherData !== null
                    ? $weatherData['forecast'][
                        'rain_probability_max'
                    ]
                    : null,

            'forecast_rain_expected' =>
                $weatherData !== null
                    ? $weatherData['forecast'][
                        'rain_expected'
                    ]
                    : null
        ],

        'predictions_created' =>
            count($predictions),

        'prediction_error' => $predictionError,

        'pump_decision' => [
            'decision' =>
                $pumpDecision['decision'],

            'should_water' =>
                $pumpDecision['should_water'],

            'need_water_count' =>
                $pumpDecision['need_water_count'],

            'valid_soil_count' =>
                $pumpDecision['valid_soil_count'] ?? $validSoilSensorCount,

            'invalid_soil_count' =>
                $pumpDecision['invalid_soil_count'] ?? (3 - $validSoilSensorCount),

            'total_plants' =>
                $pumpDecision['total_plants'],

            'minimum_required' =>
                $pumpDecision['minimum_required'],

            'recommended_duration_sec' =>
                $pumpDecision[
                    'recommended_duration_sec'
                ],

            'reason' =>
                $pumpDecision['reason'],

            'pump_targets' =>
                $pumpTargets
        ],

        'auto_cooldown' => [
            'active' =>
                $cooldownActive,

            'remaining_sec' =>
                $cooldownRemainingSec,

            'duration_sec' =>
                AUTO_COOLDOWN_SEC
        ],

        'auto_command' => [
            'queued' =>
                $autoCommandQueued,

            'command_id' =>
                $autoCommandId,

            'controlled_by_schedule' =>
                true,
            'controlled_by_periodic_scheduler' => false
        ],

        'message' =>
            ($predictionError === null
                ? 'Data sensor dan hasil prediksi diproses. Eksekusi AUTO menunggu jadwal aktif.'
                : 'Data sensor tersimpan, tetapi prediksi belum berhasil diproses. AUTO harus tetap ditahan.')
    ]);

} catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    ingest_out(400, [
        'ok' => false,
        'error' => $e->getMessage()
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        'SmartGrow ingest: ' .
        $e->getMessage()
    );

    ingest_out(500, [
        'ok' => false,
        'error' => 'server'
    ]);
}
