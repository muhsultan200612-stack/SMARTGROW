-- HANYA untuk database SALINAN Docker setelah import; bukan database XAMPP aktif.
-- Sebelum menjalankan: matikan pompa fisik dan putuskan ESP32 dari server ini.
-- Menonaktifkan AUTO dan membatalkan command lama, tanpa menghapus riwayat.
START TRANSACTION;
UPDATE pump_commands SET status='EXPIRED', executed_at=NOW()
WHERE device_id IN (SELECT id FROM devices WHERE device_code='SG-001')
  AND status IN ('PENDING','SENT');
UPDATE devices SET mode='MANUAL', pump_state='OFF', pump1_state='OFF',
    pump2_state='OFF', pump3_state='OFF', is_online=0, last_seen=NULL
WHERE device_code='SG-001';
UPDATE system_settings SET auto_irrigation_enabled=0, last_auto_eval_at=NULL
WHERE device_id IN (SELECT id FROM devices WHERE device_code='SG-001');
UPDATE watering_schedules SET enabled=0
WHERE device_id IN (SELECT id FROM devices WHERE device_code='SG-001');
COMMIT;
