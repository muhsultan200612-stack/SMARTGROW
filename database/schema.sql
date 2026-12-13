-- SMARTGROW: struktur saja dari ekspor 13 Desember 2026.
-- Untuk database kosong. Jangan jalankan bersama dump lengkap.
-- Tidak berisi akun, API key, koordinat, log, atau data sensor.
SET NAMES utf8mb4;

CREATE TABLE `activity_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `role_snapshot` varchar(30) DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `module` varchar(50) DEFAULT NULL,
  `detail` varchar(255) DEFAULT NULL,
  `status` enum('sukses','gagal','peringatan') NOT NULL DEFAULT 'sukses',
  `ip_address` varchar(45) DEFAULT NULL,
  `data_json` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `devices` (
  `id` int(10) UNSIGNED NOT NULL,
  `device_code` varchar(50) NOT NULL,
  `device_name` varchar(100) NOT NULL,
  `api_key_hash` varchar(255) NOT NULL,
  `mode` enum('AUTO','MANUAL') NOT NULL DEFAULT 'AUTO',
  `pump_state` enum('ON','OFF') NOT NULL DEFAULT 'OFF',
  `pump1_state` enum('ON','OFF') NOT NULL DEFAULT 'OFF',
  `pump2_state` enum('ON','OFF') NOT NULL DEFAULT 'OFF',
  `pump3_state` enum('ON','OFF') NOT NULL DEFAULT 'OFF',
  `is_online` tinyint(1) NOT NULL DEFAULT 0,
  `last_seen` datetime DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `location_updated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `irrigation_predictions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `plant_id` int(10) UNSIGNED DEFAULT NULL,
  `soil_moisture` decimal(5,2) DEFAULT NULL,
  `water_ph` decimal(4,2) DEFAULT NULL,
  `is_raining` tinyint(1) NOT NULL DEFAULT 0,
  `moisture_condition` enum('SANGAT_KERING','KERING','CUKUP','LEMBAP') DEFAULT NULL,
  `prediction_status` enum('SIRAM_SEKARANG','BELUM_PERLU','DITUNDA_HUJAN','AIR_TIDAK_COCOK') NOT NULL,
  `recommended_duration_sec` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `reason` varchar(255) DEFAULT NULL,
  `predicted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `plants` (
  `id` int(10) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `species_id` int(10) UNSIGNED DEFAULT NULL,
  `plant_code` varchar(20) NOT NULL,
  `plant_name` varchar(100) NOT NULL,
  `position_no` tinyint(3) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `planted_at` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `plant_species` (
  `id` int(10) UNSIGNED NOT NULL,
  `species_name` varchar(100) NOT NULL,
  `moisture_min` decimal(5,2) NOT NULL,
  `moisture_max` decimal(5,2) NOT NULL,
  `ph_min` decimal(4,2) DEFAULT NULL,
  `ph_max` decimal(4,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pump_commands` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `issued_by` int(10) UNSIGNED DEFAULT NULL,
  `source` enum('WEB','AUTO') NOT NULL,
  `command` enum('PUMP_ON','PUMP_OFF','MODE_AUTO','MODE_MANUAL') NOT NULL,
  `pump_no` tinyint(3) UNSIGNED DEFAULT NULL,
  `duration_sec` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('PENDING','SENT','DONE','EXPIRED') NOT NULL DEFAULT 'PENDING',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `executed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `pump_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `pump_no` tinyint(3) UNSIGNED DEFAULT NULL,
  `pump_state` enum('ON','OFF') NOT NULL,
  `source` enum('AUTO','WEB','SYSTEM') NOT NULL DEFAULT 'SYSTEM',
  `reason` varchar(255) DEFAULT NULL,
  `recorded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `sensor_readings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `moisture_1` decimal(5,2) DEFAULT NULL,
  `moisture_2` decimal(5,2) DEFAULT NULL,
  `moisture_3` decimal(5,2) DEFAULT NULL,
  `raw_t1` smallint(5) UNSIGNED DEFAULT NULL,
  `raw_t2` smallint(5) UNSIGNED DEFAULT NULL,
  `raw_t3` smallint(5) UNSIGNED DEFAULT NULL,
  `moisture_4` decimal(5,2) DEFAULT NULL,
  `moisture_5` decimal(5,2) DEFAULT NULL,
  `moisture_6` decimal(5,2) DEFAULT NULL,
  `water_ph` decimal(4,2) DEFAULT NULL,
  `water_tds` decimal(10,2) DEFAULT NULL,
  `water_quality` enum('COCOK','TIDAK_COCOK','BELUM_DIKETAHUI') NOT NULL DEFAULT 'BELUM_DIKETAHUI',
  `sensor_ok` tinyint(1) NOT NULL DEFAULT 1,
  `recorded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `system_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `rain_detection_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `prediction_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `auto_irrigation_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `default_watering_duration_sec` int(10) UNSIGNED NOT NULL DEFAULT 10,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_auto_eval_at` datetime DEFAULT NULL,
  `auto_mode` enum('SCHEDULE','PERIODIC') NOT NULL DEFAULT 'PERIODIC'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `role` enum('SUPERADMIN','PETUGAS') NOT NULL DEFAULT 'PETUGAS',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `watering_schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `label` varchar(50) NOT NULL,
  `start_time` time NOT NULL,
  `duration_sec` int(10) UNSIGNED NOT NULL DEFAULT 60,
  `days_mask` tinyint(3) UNSIGNED NOT NULL DEFAULT 127,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `last_run_date` date DEFAULT NULL,
  `last_off_date` date DEFAULT NULL,
  `last_decision` varchar(30) DEFAULT NULL,
  `last_reason` varchar(255) DEFAULT NULL,
  `last_command_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `weather_readings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `device_id` int(10) UNSIGNED NOT NULL,
  `weather_condition` enum('CERAH','MENDUNG','HUJAN','TIDAK_DIKETAHUI') NOT NULL DEFAULT 'TIDAK_DIKETAHUI',
  `is_raining` tinyint(1) NOT NULL DEFAULT 0,
  `air_temperature` decimal(5,2) DEFAULT NULL,
  `air_humidity` decimal(5,2) DEFAULT NULL,
  `recorded_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity_user` (`user_id`),
  ADD KEY `idx_activity_time` (`created_at`),
  ADD KEY `idx_activity_logs_created_at` (`created_at`),
  ADD KEY `idx_activity_logs_action` (`action`),
  ADD KEY `idx_activity_logs_module` (`module`),
  ADD KEY `idx_activity_logs_status` (`status`),
  ADD KEY `idx_activity_logs_user_id` (`user_id`);

ALTER TABLE `devices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `device_code` (`device_code`);

ALTER TABLE `irrigation_predictions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_prediction_time` (`device_id`,`predicted_at`),
  ADD KEY `fk_prediction_plant` (`plant_id`);

ALTER TABLE `plants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `plant_code` (`plant_code`),
  ADD KEY `fk_plants_device` (`device_id`),
  ADD KEY `fk_plants_species` (`species_id`);

ALTER TABLE `plant_species`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `pump_commands`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_command_device_status` (`device_id`,`status`),
  ADD KEY `fk_command_user` (`issued_by`),
  ADD KEY `idx_pump_command_target` (`device_id`,`pump_no`,`status`);

ALTER TABLE `pump_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pump_device_time` (`device_id`,`recorded_at`);

ALTER TABLE `sensor_readings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sensor_device_time` (`device_id`,`recorded_at`);

ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `device_id` (`device_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `watering_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_watering_schedule_device` (`device_id`),
  ADD KEY `idx_watering_schedule_active` (`device_id`,`enabled`,`start_time`);

ALTER TABLE `weather_readings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_weather_device_time` (`device_id`,`recorded_at`);

ALTER TABLE `activity_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `devices`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `irrigation_predictions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `plants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `plant_species`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `pump_commands`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `pump_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `sensor_readings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `system_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `watering_schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `weather_readings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `activity_logs`
  ADD CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `irrigation_predictions`
  ADD CONSTRAINT `fk_prediction_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_prediction_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`id`) ON DELETE SET NULL;

ALTER TABLE `plants`
  ADD CONSTRAINT `fk_plants_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_plants_species` FOREIGN KEY (`species_id`) REFERENCES `plant_species` (`id`) ON DELETE SET NULL;

ALTER TABLE `pump_commands`
  ADD CONSTRAINT `fk_command_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_command_user` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `pump_logs`
  ADD CONSTRAINT `fk_pump_log_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE;

ALTER TABLE `sensor_readings`
  ADD CONSTRAINT `fk_sensor_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE;

ALTER TABLE `system_settings`
  ADD CONSTRAINT `fk_settings_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE;

ALTER TABLE `watering_schedules`
  ADD CONSTRAINT `fk_watering_schedule_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `weather_readings`
  ADD CONSTRAINT `fk_weather_device` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE;
