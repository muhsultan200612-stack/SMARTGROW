<?php
/**
 * SmartGrow - AUTO SESUAI JADWAL.
 * Scheduler dipanggil dari GET api/poll.php oleh ESP32.
 * Jadwal hanya memicu evaluasi; jadwal tidak memaksa pompa ON.
 */

declare(strict_types=1);

require_once __DIR__ . '/prediction.php';

const SMARTGROW_SCHEDULE_GRACE_MINUTES = 10;
const SMARTGROW_SCHEDULE_COOLDOWN_SEC = 300;
const SMARTGROW_SCHEDULE_MAX_PUMP_DURATION_SEC = 60;

/** Catat hasil evaluasi jadwal satu kali per tanggal. */
function smartgrow_schedule_mark_result(
    PDO $pdo,
    int $deviceId,
    int $scheduleId,
    string $decision,
    string $reason,
    ?int $commandId = null
): void {
    $stmt = $pdo->prepare("\n        UPDATE watering_schedules\n        SET last_run_date = CURDATE(),\n            last_decision = ?,\n            last_reason = ?,\n            last_command_id = ?,\n            updated_at = NOW()\n        WHERE id = ?\n          AND device_id = ?\n          AND enabled = 1\n          AND (last_run_date IS NULL OR last_run_date < CURDATE())\n    ");
    $stmt->execute([
        substr($decision, 0, 30),
        substr($reason, 0, 255),
        $commandId,
        $scheduleId,
        $deviceId
    ]);
}

/**
 * Evaluasi jadwal yang waktunya tiba.
 * Satu jadwal dievaluasi sekali per hari dan hanya dalam jendela 10 menit.
 */
function proses_jadwal_penyiraman(PDO $pdo, int $deviceId): void
{
    $lockName = 'sg_schedule_' . $deviceId;
    $lockStmt = $pdo->prepare('SELECT GET_LOCK(?, 0)');
    $lockStmt->execute([$lockName]);

    if ((int)$lockStmt->fetchColumn() !== 1) {
        return;
    }

    try {
        // Strategi AUTO harus sesuai jadwal, perangkat harus AUTO,
        // dan semua fitur dasar otomatis harus diaktifkan.
        $stmt = $pdo->prepare("\n            SELECT\n                d.mode, d.pump1_state, d.pump2_state, d.pump3_state,\n                s.auto_irrigation_enabled, s.prediction_enabled,\n                s.rain_detection_enabled, s.auto_mode\n            FROM devices d\n            JOIN system_settings s ON s.device_id = d.id\n            WHERE d.id = ?\n            LIMIT 1\n        ");
        $stmt->execute([$deviceId]);
        $system = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$system
            || strtoupper((string)$system['mode']) !== 'AUTO'
            || (int)$system['auto_irrigation_enabled'] !== 1
            || (int)$system['prediction_enabled'] !== 1
            || (int)$system['rain_detection_enabled'] !== 1
            || strtoupper((string)$system['auto_mode']) !== 'SCHEDULE') {
            return;
        }

        // Ambil jadwal aktif untuk hari ini yang waktunya sudah tiba,
        // tetapi tidak lebih dari 10 menit terlambat.
        // WEEKDAY(): Senin=0 ... Minggu=6; days_mask memakai bit yang sama.
        $stmt = $pdo->prepare("\n            SELECT id, label, start_time, duration_sec, days_mask\n            FROM watering_schedules\n            WHERE device_id = ?\n              AND enabled = 1\n              AND (days_mask & (1 << WEEKDAY(CURDATE()))) <> 0\n              AND (last_run_date IS NULL OR last_run_date < CURDATE())\n              AND TIMESTAMP(CURDATE(), start_time) <= NOW()\n              AND TIMESTAMP(CURDATE(), start_time) >= DATE_SUB(NOW(), INTERVAL " . SMARTGROW_SCHEDULE_GRACE_MINUTES . " MINUTE)\n            ORDER BY start_time ASC, id ASC\n            LIMIT 1\n        ");
        $stmt->execute([$deviceId]);
        $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$schedule) {
            return;
        }

        $scheduleId = (int)$schedule['id'];
        $scheduleLabel = (string)$schedule['label'];
        $scheduleMaxDuration = max(1, (int)$schedule['duration_sec']);

        // Jangan menumpuk siklus AUTO yang belum selesai.
        $stmt = $pdo->prepare("\n            SELECT COUNT(*)\n            FROM pump_commands\n            WHERE device_id = ?\n              AND source = 'AUTO'\n              AND command = 'PUMP_ON'\n              AND status IN ('PENDING', 'SENT')\n        ");
        $stmt->execute([$deviceId]);
        if ((int)$stmt->fetchColumn() > 0) {
            return;
        }

        // Jangan mulai siklus baru saat ada pompa yang masih tercatat ON.
        if (in_array('ON', [
            strtoupper((string)$system['pump1_state']),
            strtoupper((string)$system['pump2_state']),
            strtoupper((string)$system['pump3_state'])
        ], true)) {
            return;
        }

        // Jeda minimal 5 menit setelah siklus AUTO sebelumnya selesai.
        $stmt = $pdo->prepare("\n            SELECT TIMESTAMPDIFF(SECOND, MAX(executed_at), NOW())\n            FROM pump_commands\n            WHERE device_id = ?\n              AND source = 'AUTO'\n              AND command = 'PUMP_ON'\n              AND status = 'DONE'\n              AND executed_at IS NOT NULL\n        ");
        $stmt->execute([$deviceId]);
        $lastDoneAge = $stmt->fetchColumn();
        if ($lastDoneAge !== false && $lastDoneAge !== null
            && (int)$lastDoneAge < SMARTGROW_SCHEDULE_COOLDOWN_SEC) {
            return;
        }

        // Prediksi disimpan oleh prediction.php. Bila data sensor/cuaca
        // tidak tersedia, jadwal dicatat gagal dan pompa tetap OFF.
        try {
            $predictions = smartgrow_create_predictions($pdo, $deviceId);
            $decision = smartgrow_global_pump_decision($predictions);
        } catch (Throwable $predictionError) {
            error_log('SmartGrow schedule prediction: ' . $predictionError->getMessage());
            smartgrow_schedule_mark_result(
                $pdo,
                $deviceId,
                $scheduleId,
                'GAGAL',
                'Evaluasi jadwal ' . $scheduleLabel . ' gagal: ' . $predictionError->getMessage()
            );
            return;
        }

        if (empty($decision['should_water'])) {
            smartgrow_schedule_mark_result(
                $pdo,
                $deviceId,
                $scheduleId,
                (string)($decision['decision'] ?? 'TETAP_OFF'),
                'Jadwal ' . $scheduleLabel . ': ' . (string)($decision['reason'] ?? 'Penyiraman tidak memenuhi syarat.')
            );
            return;
        }

        // Target dibentuk per sensor/pompa. Sensor invalid tidak masuk kandidat,
        // tetapi tidak menggugurkan kandidat T1/T2/T3 lain yang valid.
        // Hanya status SIRAM_SEKARANG yang boleh menjadi PUMP_ON.
        $targets = [];
        foreach ($predictions as $prediction) {
            if (($prediction['status'] ?? '') !== 'SIRAM_SEKARANG') {
                continue;
            }

            $pumpNo = (int)($prediction['pump_no'] ?? $prediction['position_no'] ?? 0);
            $soilMoisture = $prediction['soil_moisture'] ?? null;
            $soilValid = ($prediction['soil_sensor_valid'] ?? false) === true
                && is_numeric($soilMoisture)
                && is_finite((float)$soilMoisture)
                && (float)$soilMoisture >= 0.0
                && (float)$soilMoisture <= 100.0;
            $predictedDuration = (int)($prediction['duration_sec'] ?? 0);

            if (!$soilValid || $pumpNo < 1 || $pumpNo > 3 || $predictedDuration <= 0) {
                continue;
            }

            $duration = min(
                SMARTGROW_SCHEDULE_MAX_PUMP_DURATION_SEC,
                $scheduleMaxDuration,
                $predictedDuration
            );

            if ($duration > 0) {
                // Kunci array berdasarkan nomor pompa agar target fisik unik.
                if (!isset($targets[$pumpNo])) {
                    $targets[$pumpNo] = [
                        'pump_no' => $pumpNo,
                        'duration_sec' => $duration,
                        'plant_name' => (string)($prediction['plant_name'] ?? ('Tanaman T' . $pumpNo)),
                        'soil_moisture' => (float)$soilMoisture
                    ];
                } else {
                    $targets[$pumpNo]['duration_sec'] = max(
                        $targets[$pumpNo]['duration_sec'],
                        $duration
                    );
                }
            }
        }

        if (count($targets) < SG_MIN_PLANTS_TO_WATER) {
            $validSoilCount = (int)($decision['valid_soil_count'] ?? 0);
            $needWaterCount = (int)($decision['need_water_count'] ?? count($targets));
            $reason = 'Jadwal ' . $scheduleLabel . ': hanya '
                . $needWaterCount . ' target pompa unik memenuhi syarat dari '
                . $validSoilCount . ' sensor moisture valid. Minimal '
                . SG_MIN_PLANTS_TO_WATER . ' tanaman wajib membutuhkan air. Pompa tetap OFF.';

            smartgrow_schedule_mark_result(
                $pdo,
                $deviceId,
                $scheduleId,
                'TETAP_OFF',
                $reason
            );
            error_log('SmartGrow scheduler: ' . $reason);
            return;
        }

        // Transaksi final: kunci device + jadwal dan validasi ulang sebelum enqueue.
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("\n                SELECT d.mode, d.pump1_state, d.pump2_state, d.pump3_state,\n                       s.auto_irrigation_enabled, s.prediction_enabled,\n                       s.rain_detection_enabled, s.auto_mode\n                FROM devices d\n                JOIN system_settings s ON s.device_id = d.id\n                WHERE d.id = ?\n                LIMIT 1 FOR UPDATE\n            ");
            $stmt->execute([$deviceId]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$current
                || strtoupper((string)$current['mode']) !== 'AUTO'
                || (int)$current['auto_irrigation_enabled'] !== 1
                || (int)$current['prediction_enabled'] !== 1
                || (int)$current['rain_detection_enabled'] !== 1
                || strtoupper((string)$current['auto_mode']) !== 'SCHEDULE') {
                $pdo->rollBack();
                return;
            }

            $stmt = $pdo->prepare("\n                SELECT id, enabled, last_run_date, start_time, duration_sec, days_mask\n                FROM watering_schedules\n                WHERE id = ?\n                  AND device_id = ?\n                  AND enabled = 1\n                  AND (days_mask & (1 << WEEKDAY(CURDATE()))) <> 0\n                  AND (last_run_date IS NULL OR last_run_date < CURDATE())\n                  AND TIMESTAMP(CURDATE(), start_time) <= NOW()\n                  AND TIMESTAMP(CURDATE(), start_time) >= DATE_SUB(NOW(), INTERVAL " . SMARTGROW_SCHEDULE_GRACE_MINUTES . " MINUTE)\n                LIMIT 1 FOR UPDATE\n            ");
            $stmt->execute([$scheduleId, $deviceId]);
            $currentSchedule = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$currentSchedule || (int)$currentSchedule['enabled'] !== 1) {
                $pdo->rollBack();
                return;
            }

            // Jika batas durasi jadwal berubah selama evaluasi, gunakan nilai paling ketat.
            $scheduleMaxDuration = min(
                $scheduleMaxDuration,
                max(1, (int)$currentSchedule['duration_sec'])
            );

            $stmt = $pdo->prepare("\n                SELECT COUNT(*)\n                FROM pump_commands\n                WHERE device_id = ?\n                  AND source = 'AUTO'\n                  AND command = 'PUMP_ON'\n                  AND status IN ('PENDING', 'SENT')\n            ");
            $stmt->execute([$deviceId]);
            if ((int)$stmt->fetchColumn() > 0) {
                $pdo->rollBack();
                return;
            }

            if (in_array('ON', [
                strtoupper((string)$current['pump1_state']),
                strtoupper((string)$current['pump2_state']),
                strtoupper((string)$current['pump3_state'])
            ], true)) {
                $pdo->rollBack();
                return;
            }

            $stmt = $pdo->prepare("\n                SELECT COUNT(*)\n                FROM pump_commands\n                WHERE device_id = ?\n                  AND command IN ('MODE_AUTO', 'MODE_MANUAL')\n                  AND status IN ('PENDING', 'SENT')\n            ");
            $stmt->execute([$deviceId]);
            if ((int)$stmt->fetchColumn() > 0) {
                $pdo->rollBack();
                return;
            }

            $insert = $pdo->prepare("\n                INSERT INTO pump_commands\n                    (device_id, issued_by, source, command, pump_no, duration_sec, status, created_at)\n                VALUES (?, NULL, 'AUTO', 'PUMP_ON', ?, ?, 'PENDING', NOW())\n            ");

            $firstCommandId = null;
            foreach ($targets as $target) {
                $duration = min(
                    (int)$target['duration_sec'],
                    $scheduleMaxDuration,
                    SMARTGROW_SCHEDULE_MAX_PUMP_DURATION_SEC
                );
                if ($duration <= 0) {
                    continue;
                }
                $insert->execute([
                    $deviceId,
                    $target['pump_no'],
                    $duration
                ]);
                if ($firstCommandId === null) {
                    $firstCommandId = (int)$pdo->lastInsertId();
                }
            }

            if ($firstCommandId === null) {
                $pdo->rollBack();
                return;
            }

            $reason = (string)($decision['reason'] ?? 'Minimal dua tanaman membutuhkan penyiraman.');
            $stmt = $pdo->prepare("\n                UPDATE watering_schedules\n                SET last_run_date = CURDATE(),\n                    last_decision = 'SIRAM',\n                    last_reason = ?,\n                    last_command_id = ?,\n                    updated_at = NOW()\n                WHERE id = ? AND device_id = ?\n            ");
            $stmt->execute([
                substr('Jadwal ' . $scheduleLabel . ': ' . $reason, 0, 255),
                $firstCommandId,
                $scheduleId,
                $deviceId
            ]);

            $pdo->commit();
            error_log('SmartGrow scheduler: jadwal ' . $scheduleLabel
                . ' mengantrekan ' . count($targets) . ' pompa AUTO; command pertama #'
                . (string)$firstCommandId . '. ' . $reason);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    } finally {
        $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute([$lockName]);
    }
}
