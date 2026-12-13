# Database SMARTGROW
Sumber skema: dbsmartgarden (20).sql, export 13 Desember 2026 (MariaDB 10.11.19). 12 tabel utama; 4 tabel backup_demo tidak disertakan pada schema.sql. Seluruh CREATE TABLE, indeks, AUTO_INCREMENT dan foreign key tabel utama dipertahankan; angka penghitung AUTO_INCREMENT lama dihapus. Tidak ada INSERT atau data akun di schema.sql.

- `schema.sql`: struktur kosong untuk audit atau instalasi baru (perlu provisioning akun, perangkat, tanaman dan pengaturan secara terpisah).
- `safe-migration.sql`: reset aman hanya untuk salinan database yang baru dimigrasikan; tidak dijalankan otomatis.
- Untuk mempertahankan akun, tanaman dan data historis aktual gunakan dump lengkap milik pemilik secara privat, bukan schema.sql. Jangan import keduanya ke database yang sama. Simpan dump di luar repo dan web root. Jangan commit dump, termasuk tabel backup.
- Sebelum produksi, teknisi/pemilik perlu mengganti password akun dan merotasi API key perangkat secara privat. Jangan menggunakan akun demo atau membagikan rahasia di repository. Jangan sambungkan ESP32 sebelum reset aman selesai. Aktifkan AUTO dan jadwal kembali hanya setelah pengujian fisik terawasi.
