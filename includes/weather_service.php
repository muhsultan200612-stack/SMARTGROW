<?php
/**
 * SmartGrow - Weather Service
 *
 * Sumber data: Open-Meteo
 * Lokasi utama: koordinat terakhir perangkat dari tabel devices.
 * Fallback awal: Kota Parepare jika lokasi perangkat belum diatur.
 */

declare(strict_types=1);

const SG_WEATHER_FALLBACK_LOCATION = 'Kota Parepare, Sulawesi Selatan';
const SG_WEATHER_FALLBACK_LATITUDE = -4.0139;
const SG_WEATHER_FALLBACK_LONGITUDE = 119.6278;
const SG_WEATHER_TIMEZONE = 'Asia/Makassar';

const SG_WEATHER_CACHE_SEC = 300;
const SG_WEATHER_FORECAST_HOURS = 3;
const SG_RAIN_PROBABILITY_THRESHOLD = 60;
const SG_WEATHER_MAX_CURRENT_AGE_SEC = 7200; // 2 jam; data kedaluwarsa tidak untuk keputusan AUTO


function sg_weather_code_label(int $code): string
{
    if ($code === 0) {
        return 'CERAH';
    }

    if (in_array($code, [1, 2, 3, 45, 48], true)) {
        return 'MENDUNG';
    }

    if (
        in_array(
            $code,
            [
                51, 53, 55,
                56, 57,
                61, 63, 65,
                66, 67,
                71, 73, 75, 77,
                80, 81, 82,
                85, 86,
                95, 96, 99
            ],
            true
        )
    ) {
        return 'HUJAN';
    }

    return 'TIDAK_DIKETAHUI';
}


function sg_weather_validate_coordinates(
    float $latitude,
    float $longitude
): void {
    if ($latitude < -90 || $latitude > 90) {
        throw new InvalidArgumentException(
            'Latitude berada di luar rentang yang valid.'
        );
    }

    if ($longitude < -180 || $longitude > 180) {
        throw new InvalidArgumentException(
            'Longitude berada di luar rentang yang valid.'
        );
    }
}


function sg_weather_cache_file(
    float $latitude,
    float $longitude
): string {
    $key = sprintf(
        '%.4f_%.4f',
        $latitude,
        $longitude
    );

    $key = preg_replace(
        '/[^0-9._-]/',
        '_',
        $key
    );

    return
        sys_get_temp_dir()
        . DIRECTORY_SEPARATOR
        . 'smartgrow_weather_'
        . $key
        . '.json';
}


function sg_weather_fetch_remote(
    float $latitude,
    float $longitude
): array {
    sg_weather_validate_coordinates(
        $latitude,
        $longitude
    );

    $query = http_build_query([
        'latitude' => $latitude,
        'longitude' => $longitude,

        'current' => implode(',', [
            'temperature_2m',
            'relative_humidity_2m',
            'precipitation',
            'weather_code'
        ]),

        'hourly' => implode(',', [
            'precipitation_probability',
            'precipitation',
            'weather_code'
        ]),

        'forecast_days' => 2, // jendela 3 jam tetap tersedia saat mendekati tengah malam
        'timezone' => SG_WEATHER_TIMEZONE
    ]);

    $url =
        'https://api.open-meteo.com/v1/forecast?'
        . $query;

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json'
        ]
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);

        throw new RuntimeException(
            'Gagal mengambil data cuaca Open-Meteo: '
            . $error
        );
    }

    $httpCode =
        (int)curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

    curl_close($ch);

    if ($httpCode !== 200) {
        throw new RuntimeException(
            'Open-Meteo HTTP '
            . $httpCode
        );
    }

    $data = json_decode(
        $response,
        true
    );

    if (
        !is_array($data)
        || !is_array($data['current'] ?? null)
        || !is_array($data['hourly'] ?? null)
    ) {
        throw new RuntimeException(
            'Response Open-Meteo tidak valid.'
        );
    }

    return $data;
}


function sg_weather_raw(
    float $latitude,
    float $longitude
): array {
    $cacheFile =
        sg_weather_cache_file(
            $latitude,
            $longitude
        );

    if (is_file($cacheFile)) {
        $age =
            time()
            - (int)filemtime(
                $cacheFile
            );

        if (
            $age >= 0
            && $age <= SG_WEATHER_CACHE_SEC
        ) {
            $cached =
                json_decode(
                    (string)file_get_contents(
                        $cacheFile
                    ),
                    true
                );

            if (is_array($cached)) {
                return $cached;
            }
        }
    }

    $data =
        sg_weather_fetch_remote(
            $latitude,
            $longitude
        );

    @file_put_contents(
        $cacheFile,
        json_encode(
            $data,
            JSON_UNESCAPED_UNICODE
        ),
        LOCK_EX
    );

    return $data;
}


function sg_weather_by_coordinates(
    float $latitude,
    float $longitude,
    string $location = 'Lokasi Perangkat',
    string $locationSource = 'DEVICE_LOCATION',
    ?string $locationUpdatedAt = null
): array {
    sg_weather_validate_coordinates(
        $latitude,
        $longitude
    );

    $data =
        sg_weather_raw(
            $latitude,
            $longitude
        );

    $current =
        $data['current'] ?? [];

    // AUTO harus gagal secara aman saat waktu/kondisi cuaca tidak valid.
    $currentTimeText = $current['time'] ?? null;
    if (!is_string($currentTimeText) || $currentTimeText === '') {
        throw new RuntimeException('Waktu data cuaca tidak tersedia.');
    }
    $tz = new DateTimeZone(SG_WEATHER_TIMEZONE);
    try {
        $currentTime = new DateTimeImmutable($currentTimeText, $tz);
    } catch (Throwable $e) {
        throw new RuntimeException('Waktu data cuaca tidak valid.', 0, $e);
    }
    $now = new DateTimeImmutable('now', $tz);
    $currentAge = $now->getTimestamp() - $currentTime->getTimestamp();
    if ($currentAge > SG_WEATHER_MAX_CURRENT_AGE_SEC || $currentAge < -900) {
        throw new RuntimeException('Data kondisi cuaca sudah kedaluwarsa atau waktunya tidak valid.');
    }
    if (!is_numeric($current['precipitation'] ?? null)
        || !is_numeric($current['weather_code'] ?? null)
    ) {
        throw new RuntimeException('Data hujan saat ini tidak lengkap.');
    }

    $temperature =
        isset($current['temperature_2m'])
            ? (float)$current['temperature_2m']
            : null;

    $humidity =
        isset(
            $current['relative_humidity_2m']
        )
            ? (float)$current[
                'relative_humidity_2m'
            ]
            : null;

    $precipitation =
        isset($current['precipitation'])
            ? (float)$current['precipitation']
            : 0.0;

    $weatherCode =
        isset($current['weather_code'])
            ? (int)$current['weather_code']
            : -1;

    $condition =
        sg_weather_code_label(
            $weatherCode
        );

    $isRaining =
        $precipitation > 0
        || $condition === 'HUJAN';

    $hourly =
        $data['hourly'] ?? [];

    $times =
        $hourly['time'] ?? [];

    $probabilities =
        $hourly[
            'precipitation_probability'
        ] ?? [];

    $precipitations =
        $hourly['precipitation'] ?? [];

    $until =
        $now->modify(
            '+'
            . SG_WEATHER_FORECAST_HOURS
            . ' hours'
        );

    $maxRainProbability = 0;
    $rainExpected = false;
    $forecastRows = [];

    foreach ($times as $index => $timeText) {
        try {
            $time =
                new DateTimeImmutable(
                    (string)$timeText,
                    new DateTimeZone(
                        SG_WEATHER_TIMEZONE
                    )
                );
        } catch (Throwable $e) {
            continue;
        }

        if ($time < $now) {
            continue;
        }

        if ($time > $until) {
            break;
        }

        // Nilai yang hilang tidak boleh dianggap peluang hujan 0%.
        if (!is_numeric($probabilities[$index] ?? null)
            || !is_numeric($precipitations[$index] ?? null)
        ) {
            throw new RuntimeException('Data prakiraan hujan 3 jam tidak lengkap.');
        }
        $probability = (int)$probabilities[$index];
        $forecastPrecipitation = (float)$precipitations[$index];
        if ($probability < 0 || $probability > 100 || $forecastPrecipitation < 0) {
            throw new RuntimeException('Nilai prakiraan hujan tidak valid.');
        }

        $maxRainProbability =
            max(
                $maxRainProbability,
                $probability
            );

        if (
            $probability
                >= SG_RAIN_PROBABILITY_THRESHOLD
            || $forecastPrecipitation > 0
        ) {
            $rainExpected = true;
        }

        $forecastRows[] = [
            'time' =>
                $time->format(
                    'Y-m-d H:i:s'
                ),

            'rain_probability' =>
                $probability,

            'precipitation' =>
                $forecastPrecipitation
        ];
    }

    // Jam prakiraan yang tidak tersedia bukan berarti tidak akan hujan.
    if (count($forecastRows) < SG_WEATHER_FORECAST_HOURS - 1) {
        throw new RuntimeException('Prakiraan hujan 3 jam ke depan tidak tersedia secara memadai.');
    }

    return [
        'location' => $location,

        'latitude' => $latitude,
        'longitude' => $longitude,

        'location_source' =>
            $locationSource,

        'location_updated_at' =>
            $locationUpdatedAt,

        'current' => [
            'condition' =>
                $condition,

            'temperature' =>
                $temperature,

            'humidity' =>
                $humidity,

            'precipitation' =>
                $precipitation,

            'weather_code' =>
                $weatherCode,

            'is_raining' =>
                $isRaining,

            'time' =>
                $current['time']
                ?? null
        ],

        'forecast' => [
            'hours' =>
                SG_WEATHER_FORECAST_HOURS,

            'rain_probability_max' =>
                $maxRainProbability,

            'rain_expected' =>
                $rainExpected,

            'threshold_percent' =>
                SG_RAIN_PROBABILITY_THRESHOLD,

            'rows' =>
                $forecastRows
        ],

        'source' =>
            'Open-Meteo',

        'data_valid' => true,
        'current_age_sec' => $currentAge
    ];
}


function sg_weather_for_device(
    PDO $pdo,
    int $deviceId
): array {
    $latitude = null;
    $longitude = null;
    $updatedAt = null;

    try {
        $stmt = $pdo->prepare("
            SELECT
                latitude,
                longitude,
                location_updated_at
            FROM devices
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $deviceId
        ]);

        $location =
            $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            $location
            && is_numeric(
                $location['latitude']
                ?? null
            )
            && is_numeric(
                $location['longitude']
                ?? null
            )
        ) {
            $latitude =
                (float)$location['latitude'];

            $longitude =
                (float)$location['longitude'];

            $updatedAt =
                !empty(
                    $location[
                        'location_updated_at'
                    ]
                )
                    ? (string)$location[
                        'location_updated_at'
                    ]
                    : null;
        }
    } catch (PDOException $e) {
        /*
         * Kompatibilitas sebelum migrasi database dijalankan.
         * Sistem masih dapat menggunakan fallback Parepare.
         */
        error_log(
            'SmartGrow weather device location: '
            . $e->getMessage()
        );
    }

    if (
        $latitude === null
        || $longitude === null
    ) {
        return sg_weather_by_coordinates(
            SG_WEATHER_FALLBACK_LATITUDE,
            SG_WEATHER_FALLBACK_LONGITUDE,
            SG_WEATHER_FALLBACK_LOCATION,
            'FALLBACK_PAREPARE',
            null
        );
    }

    $locationName =
        'Lokasi Perangkat ('
        . number_format(
            $latitude,
            5,
            '.',
            ''
        )
        . ', '
        . number_format(
            $longitude,
            5,
            '.',
            ''
        )
        . ')';

    return sg_weather_by_coordinates(
        $latitude,
        $longitude,
        $locationName,
        'BROWSER_GEOLOCATION',
        $updatedAt
    );
}


/**
 * Wrapper lama agar file lain yang belum diperbarui
 * tetap kompatibel sementara.
 */
function sg_weather_parepare(): array
{
    return sg_weather_by_coordinates(
        SG_WEATHER_FALLBACK_LATITUDE,
        SG_WEATHER_FALLBACK_LONGITUDE,
        SG_WEATHER_FALLBACK_LOCATION,
        'FALLBACK_PAREPARE',
        null
    );
}
