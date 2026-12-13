<?php
/**
 * SmartGrow - Mesin Prediksi Penyiraman
 *
 * SmartGrow menggunakan:
 * - kelembapan tanah T1-T3
 * - kelayakan air / pH
 * - kondisi hujan saat ini di Parepare
 * - prediksi hujan 3 jam ke depan di Parepare
 *
 * Aturan:
 * 1. Sensor bermasalah      -> BELUM_PERLU
 * 2. Air tidak cocok        -> AIR_TIDAK_COCOK
 * 3. Tanah kering + hujan   -> DITUNDA_HUJAN
 * 4. Tanah kering           -> SIRAM_SEKARANG
 * 5. Selain itu             -> BELUM_PERLU
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/weather_service.php';

// Kalibrasi moisture T1-T3 sudah menggunakan referensi Dry/Wet aktual.
// Kelayakan pH/TDS tetap diperiksa terpisah melalui water_quality = COCOK.
const SG_AUTO_SENSOR_CALIBRATION_VERIFIED = true;
const SG_MAX_SENSOR_AGE_SEC = 60;
const SG_MAX_WEATHER_AGE_SEC = 1800;
const SG_MAX_PUMP_DURATION_SEC = 60;
const SG_MIN_PLANTS_TO_WATER = 2;
const SG_WATER_PH_MIN = 5.5;
const SG_WATER_PH_MAX = 7.9;
const SG_WATER_TDS_LIMIT_PPM = 450.0; // Batas eksklusif untuk air galon.

function sg_recent_record(?string $dateTime, int $maxAgeSec): bool
{
    if (!$dateTime) return false;
    $ts = strtotime($dateTime); // Sinkronkan timezone PHP dan database.
    return $ts !== false && $ts <= time() + 10 && (time() - $ts) <= $maxAgeSec;
}



function smartgrow_create_predictions(
    PDO $pdo,
    int $deviceId
): array {

    /* =================================================
       DATA SENSOR TERBARU
    ================================================= */

    $stmt = $pdo->prepare("
        SELECT
            moisture_1,
            moisture_2,
            moisture_3,
            water_ph,
            water_tds,
            water_quality,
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
        $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$reading) {
        throw new RuntimeException(
            'Belum ada data sensor.'
        );
    }


    /* =================================================
       DATA CUACA TERBARU DARI DATABASE
    ================================================= */

    $stmt = $pdo->prepare("
        SELECT
            weather_condition,
            is_raining,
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

    if (!$weatherRow) {
        throw new RuntimeException(
            'Belum ada data cuaca.'
        );
    }


    /* =================================================
       FORECAST PAREPARE
    ================================================= */

    $forecastRainExpected = false;
    $forecastRainProbability = 0;
    $forecastAvailable = false;

    try {
        $weatherLive =
            sg_weather_for_device($pdo, $deviceId);

        $forecastRainExpected =
            (bool)$weatherLive['forecast'][
                'rain_expected'
            ];

        $forecastRainProbability =
            (int)$weatherLive['forecast'][
                'rain_probability_max'
            ];
        $forecastAvailable = isset($weatherLive['forecast']['rain_expected'])
            && isset($weatherLive['forecast']['rain_probability_max']);

    } catch (Throwable $weatherError) {
        /*
         * Bila internet/Open-Meteo sedang gagal,
         * prediksi disimpan, tetapi AUTO tidak boleh menyalakan pompa
         * jika informasi prakiraan tidak tersedia.
         */
        error_log(
            'SmartGrow prediction weather: '
            . $weatherError->getMessage()
        );
    }


    /* =================================================
       SETTINGS
    ================================================= */

    $stmt = $pdo->prepare("
        SELECT
            rain_detection_enabled,
            prediction_enabled,
            auto_irrigation_enabled,
            default_watering_duration_sec
        FROM system_settings
        WHERE device_id = ?
        LIMIT 1
    ");

    $stmt->execute([
        $deviceId
    ]);

    $settings =
        $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings) {
        throw new RuntimeException(
            'Pengaturan sistem tidak ditemukan.'
        );
    }

    if (!(bool)$settings['prediction_enabled']) {
        throw new RuntimeException(
            'Fitur prediksi sedang dinonaktifkan.'
        );
    }


    /* =================================================
       TIGA TANAMAN
    ================================================= */

    $stmt = $pdo->prepare("
        SELECT
            p.id,
            p.plant_code,
            p.plant_name,
            p.position_no,
            ps.moisture_min,
            ps.moisture_max,
            ps.ph_min,
            ps.ph_max
        FROM plants p
        LEFT JOIN plant_species ps
            ON ps.id = p.species_id
        WHERE p.device_id = ?
          AND p.is_active = 1
          AND p.position_no BETWEEN 1 AND 3
        ORDER BY p.position_no ASC
    ");

    $stmt->execute([
        $deviceId
    ]);

    $plants =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );

    if (!$plants) {
        throw new RuntimeException(
            'Tidak ada tanaman aktif.'
        );
    }


    /* =================================================
       KONDISI UMUM
    ================================================= */

    $waterPh =
        $reading['water_ph'] !== null
            ? (float)$reading['water_ph']
            : null;

    $waterTds = $reading['water_tds'] !== null
        ? (float)$reading['water_tds']
        : null;

    $sensorFresh = sg_recent_record(
        (string)($reading['recorded_at'] ?? ''),
        SG_MAX_SENSOR_AGE_SEC
    );
    $weatherFresh = sg_recent_record(
        (string)($weatherRow['recorded_at'] ?? ''),
        SG_MAX_WEATHER_AGE_SEC
    );
    $weatherAvailable = $forecastAvailable && $weatherFresh
        && strtoupper((string)($weatherRow['weather_condition'] ?? 'TIDAK_DIKETAHUI')) !== 'TIDAK_DIKETAHUI';

    $waterQuality =
        strtoupper(
            trim(
                (string)$reading[
                    'water_quality'
                ]
            )
        );

    // T1, T2, dan T3 tidak dijadikan satu status global.
    // Setiap tanaman hanya bergantung pada sensor moisture sesuai position_no.
    // Sensor NULL/tidak valid menahan pompa pasangannya saja.

    $currentRain =
        (bool)$weatherRow['is_raining'];

    $rainDetectionEnabled =
        (bool)$settings[
            'rain_detection_enabled'
        ];

    $rainBlocksIrrigation =
        $rainDetectionEnabled
        && (
            $currentRain
            || $forecastRainExpected
        );

    $defaultDuration = min(
        SG_MAX_PUMP_DURATION_SEC,
        max(1, (int)$settings['default_watering_duration_sec'])
    );

    $results = [];


    /* =================================================
       PREDIKSI PER TANAMAN
    ================================================= */

    foreach ($plants as $plant) {
        $position =
            (int)$plant['position_no'];

        if (
            $position < 1
            || $position > 3
        ) {
            continue;
        }

        $moistureKey =
            'moisture_' . $position;

        $soilMoisture =
            $reading[$moistureKey] !== null
                ? (float)$reading[
                    $moistureKey
                ]
                : null;

        // Sensor null tetap menghasilkan status BELUM_PERLU (bukan dilewati).
        $validSoil = $soilMoisture !== null
            && is_finite($soilMoisture)
            && $soilMoisture >= 0 && $soilMoisture <= 100;
        if (!$validSoil) {
            $soilMoisture = null;
        }

        $moistureMin =
            $plant['moisture_min'] !== null
                ? (float)$plant[
                    'moisture_min'
                ]
                : 40.0;

        $moistureMax =
            $plant['moisture_max'] !== null
                ? (float)$plant[
                    'moisture_max'
                ]
                : 70.0;


        /* ---------------------------------------------
           KLASIFIKASI TANAH
        --------------------------------------------- */

        if ($soilMoisture === null) {
            $moistureCondition = null;
        } elseif ($soilMoisture < $moistureMin) {
            $veryDryLimit =
                $moistureMin * 0.75;

            $moistureCondition =
                $soilMoisture
                    < $veryDryLimit
                        ? 'SANGAT_KERING'
                        : 'KERING';

        } elseif (
            $soilMoisture <= $moistureMax
        ) {
            $moistureCondition =
                'CUKUP';

        } else {
            $moistureCondition =
                'LEMBAP';
        }

        $isDry =
            in_array(
                $moistureCondition,
                [
                    'SANGAT_KERING',
                    'KERING'
                ],
                true
            );


        /* ---------------------------------------------
           CEK KELAYAKAN AIR
        --------------------------------------------- */

        // Pertahankan status COCOK dari firmware sebagai syarat.
        // TDS estimasi valid diizinkan oleh kebijakan operasional pengguna.
        // Batas global berikut tetap diperiksa ulang oleh backend.
        $waterSuitable = $waterQuality === 'COCOK'
            && $waterPh !== null && is_finite($waterPh)
            && $waterPh >= SG_WATER_PH_MIN && $waterPh <= SG_WATER_PH_MAX
            && $waterTds !== null && is_finite($waterTds)
            && $waterTds >= 0 && $waterTds < SG_WATER_TDS_LIMIT_PPM
            && SG_AUTO_SENSOR_CALIBRATION_VERIFIED;

        if (
            $waterPh !== null
            && $plant['ph_min'] !== null
            && $plant['ph_max'] !== null
        ) {
            $phMin =
                (float)$plant['ph_min'];

            $phMax =
                (float)$plant['ph_max'];

            if (
                $waterPh < $phMin
                || $waterPh > $phMax
            ) {
                $waterSuitable = false;
            }
        }


        /* ---------------------------------------------
           KEPUTUSAN
        --------------------------------------------- */

        $status =
            'BELUM_PERLU';

        $duration =
            0;

        $reason =
            'Kelembapan tanah masih mencukupi.';

        if (!$sensorFresh) {
            $status = 'BELUM_PERLU';
            $reason = 'Penyiraman otomatis ditahan karena data sensor sudah kedaluwarsa.';

        } elseif (!$validSoil) {
            $status = 'BELUM_PERLU';
            $reason = 'Penyiraman pompa ' . $position . ' ditahan karena sensor moisture T' . $position . ' tidak valid. Sensor tanaman lain tetap dievaluasi secara independen.';

        } elseif (!SG_AUTO_SENSOR_CALIBRATION_VERIFIED) {
            $reason = 'AUTO ditahan: kalibrasi sensor belum diverifikasi.';
        } elseif (!$weatherAvailable) {
            $reason = 'AUTO ditahan: data cuaca/forecast tidak tersedia atau sudah lama.';
        } elseif ($isDry) {
            if (!$waterSuitable) {
                $status = 'AIR_TIDAK_COCOK';

                if ($waterQuality === 'BELUM_DIKETAHUI' || $waterPh === null || $waterTds === null) {
                    $reason = 'Tanah membutuhkan air, tetapi kualitas air pH/TDS belum lengkap atau belum diverifikasi. Pompa ditahan.';
                } else {
                    $reason = 'Tanah membutuhkan air, tetapi kualitas air tidak memenuhi rentang yang ditetapkan. Pompa ditahan.';
                }

            } elseif ($rainBlocksIrrigation) {
                $status =
                    'DITUNDA_HUJAN';

                if ($currentRain) {
                    $reason =
                        'Tanah kering, tetapi hujan sedang terdeteksi di Kota Parepare sehingga penyiraman ditunda.';

                } else {
                    $reason =
                        'Tanah kering, tetapi peluang hujan 3 jam ke depan di Kota Parepare mencapai '
                        . $forecastRainProbability
                        . '%, sehingga penyiraman ditunda.';
                }

            } else {
                $status =
                    'SIRAM_SEKARANG';

                $duration =
                    $moistureCondition
                        === 'SANGAT_KERING'
                            ? min(SG_MAX_PUMP_DURATION_SEC, $defaultDuration * 2)
                            : $defaultDuration;

                $reason =
                    'Tanah kering, air sesuai, dan tidak ada indikasi hujan signifikan di Parepare. Penyiraman dapat dilakukan.';
            }

        } else {
            if (
                $moistureCondition
                === 'LEMBAP'
            ) {
                $reason =
                    'Tanah masih lembap sehingga penyiraman belum diperlukan.';
            } else {
                $reason =
                    'Kelembapan tanah berada pada rentang yang mencukupi.';
            }
        }


        /* ---------------------------------------------
           SIMPAN PREDIKSI
        --------------------------------------------- */

        $stmtInsert =
            $pdo->prepare("
                INSERT INTO irrigation_predictions
                (
                    device_id,
                    plant_id,
                    soil_moisture,
                    water_ph,
                    is_raining,
                    moisture_condition,
                    prediction_status,
                    recommended_duration_sec,
                    reason,
                    predicted_at
                )
                VALUES
                (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
                )
            ");

        $stmtInsert->execute([
            $deviceId,
            (int)$plant['id'],
            $soilMoisture,
            $waterPh,
            $rainBlocksIrrigation ? 1 : 0,
            $moistureCondition,
            $status,
            $duration,
            $reason
        ]);

        $results[] = [
            'plant_id' =>
                (int)$plant['id'],

            // Posisi tanaman langsung dipetakan ke nomor pompa.
            // T1 -> Pompa1, T2 -> Pompa2, T3 -> Pompa3.
            'position_no' =>
                $position,

            'pump_no' =>
                $position,

            'plant_code' =>
                $plant['plant_code'],

            'plant_name' =>
                $plant['plant_name'],

            'soil_moisture' =>
                $soilMoisture,

            'soil_sensor_valid' =>
                $validSoil,

            'moisture_condition' =>
                $moistureCondition,

            'water_ph' =>
                $waterPh,

            'water_tds' => $waterTds,

            'is_raining' =>
                $rainBlocksIrrigation,

            'rain_now' =>
                $currentRain,

            'rain_forecast' =>
                $forecastRainExpected,

            'rain_probability' =>
                $forecastRainProbability,

            'status' =>
                $status,

            'duration_sec' =>
                $duration,

            'reason' =>
                $reason
        ];
    }

    return $results;
}


/**
 * Keputusan pompa global.
 *
 * Aturan halaman Jadwal: minimal 2 dari 3 tanaman harus berstatus
 * SIRAM_SEKARANG sebelum scheduler boleh mengantrekan pompa.
 */
function smartgrow_global_pump_decision(
    array $predictions
): array {
    $totalPlants = count($predictions);

    // Gunakan nomor pompa unik agar dua record tanaman yang salah konfigurasi
    // pada posisi sama tidak dihitung sebagai dua tanaman fisik berbeda.
    $validSoilPumps = [];
    $wateringTargets = [];
    $rainDelayedPumps = [];
    $waterRejectedPumps = [];

    foreach ($predictions as $prediction) {
        $pumpNo = (int)($prediction['pump_no'] ?? $prediction['position_no'] ?? 0);
        $soilMoisture = $prediction['soil_moisture'] ?? null;
        $soilValid = $pumpNo >= 1 && $pumpNo <= 3
            && is_numeric($soilMoisture)
            && is_finite((float)$soilMoisture)
            && (float)$soilMoisture >= 0.0
            && (float)$soilMoisture <= 100.0;

        if (!$soilValid) {
            continue;
        }

        $validSoilPumps[$pumpNo] = true;
        $status = (string)($prediction['status'] ?? '');

        if ($status === 'SIRAM_SEKARANG') {
            $duration = max(0, (int)($prediction['duration_sec'] ?? 0));
            if ($duration > 0) {
                $wateringTargets[$pumpNo] = max(
                    $wateringTargets[$pumpNo] ?? 0,
                    $duration
                );
            }
        } elseif ($status === 'DITUNDA_HUJAN') {
            $rainDelayedPumps[$pumpNo] = true;
        } elseif ($status === 'AIR_TIDAK_COCOK') {
            $waterRejectedPumps[$pumpNo] = true;
        }
    }

    $validSoilCount = count($validSoilPumps);
    $invalidSoilCount = max(0, $totalPlants - $validSoilCount);
    $needWater = count($wateringTargets);
    $rainDelayed = count($rainDelayedPumps);
    $waterRejected = count($waterRejectedPumps);
    $maxDuration = $wateringTargets ? max($wateringTargets) : 0;
    $minimumPlantsToWater = SG_MIN_PLANTS_TO_WATER;
    $shouldWater = $needWater >= $minimumPlantsToWater;

    if ($shouldWater) {
        $decision = 'SIRAM';
        $reason = $needWater . ' dari ' . $totalPlants
            . ' tanaman aktif membutuhkan penyiraman; '
            . $validSoilCount . ' sensor moisture valid. Target pompa lolos pemeriksaan global.';
    } elseif ($rainDelayed > 0) {
        $decision = 'TUNDA';
        $reason = 'Penyiraman ditunda karena kondisi atau prediksi hujan di Kota Parepare. '
            . $needWater . ' target kering valid; minimal '
            . $minimumPlantsToWater . ' target diperlukan.';
    } elseif ($waterRejected > 0) {
        $decision = 'JANGAN_SIRAM';
        $reason = 'Penyiraman ditahan karena kualitas air pH/TDS tidak memenuhi atau belum terverifikasi.';
    } else {
        $decision = 'TETAP_OFF';
        $reason = $needWater . ' dari ' . $validSoilCount
            . ' tanaman dengan sensor moisture valid membutuhkan air. Minimal '
            . $minimumPlantsToWater . ' tanaman harus membutuhkan air; sensor invalid tidak dihitung.';
    }

    return [
        'decision' => $decision,
        'should_water' => $shouldWater,
        'need_water_count' => $needWater,
        'valid_soil_count' => $validSoilCount,
        'invalid_soil_count' => $invalidSoilCount,
        'total_plants' => $totalPlants,
        'minimum_required' => $minimumPlantsToWater,
        'recommended_duration_sec' => $shouldWater ? $maxDuration : 0,
        'reason' => $reason
    ];
}
