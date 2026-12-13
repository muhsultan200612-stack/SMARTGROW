# SMARTGROW — VPS Ilmu Komputer ITH

Sistem penyiraman tanaman IoT berbasis PHP, MariaDB/MySQL dan ESP32. Monitoring T1–T3, pH, TDS estimasi, cuaca Parepare, prediksi, jadwal AUTO, kontrol MANUAL dan akses Pengunjung read-only.

## Status paket
Salinan persiapan dari smartgroww(4).zip. UI, API ingest/poll/pump, prediction dan scheduler dipertahankan. Perubahan hosting: config DB via env, redirect login root, cookie secure produksi, pembacaan status publik tanpa UPDATE, pembatasan akses config/includes. Backup, dump, arsip, skrip uji dan login duplikat dikeluarkan. Firmware referensi disanitasi; versi aktif perlu dikonfirmasi. Skema database terbaru telah disertakan (12 tabel utama, tanpa data pribadi). Belum ada uji Docker atau import DB aktual.

## Development (Windows PowerShell)
1. Install Git dan Docker Desktop (Linux containers). Buka folder ini di VS Code.
2. `Copy-Item .env.example .env` lalu isi DB_PASSWORD dan DB_ROOT_PASSWORD dengan password acak berbeda. Jangan commit .env.
3. `docker compose -p smartgrow-dev -f docker-compose.dev.yml config --quiet`
4. `docker compose -p smartgrow-dev -f docker-compose.dev.yml up -d --build`
5. `docker compose -p smartgrow-dev -f docker-compose.dev.yml ps`
6. Database baru masih kosong. Untuk migrasi lokal gunakan dump lengkap `dbsmartgarden (20).sql` secara privat dari folder Downloads atau backup di luar repository. Jangan import `database/schema.sql` jika memakai dump lengkap. Pastikan ini adalah project Docker baru, bukan volume berisi data penting. Matikan pompa fisik dan jangan sambungkan ESP32 ke Docker dulu.

```powershell
# Ganti path berikut sesuai lokasi file asli di laptop.
docker compose -p smartgrow-dev -f docker-compose.dev.yml cp "C:\backup\dbsmartgarden (20).sql" db:/tmp/import.sql
docker compose -p smartgrow-dev -f docker-compose.dev.yml exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" < /tmp/import.sql'
# Hentikan jika import gagal. Bila berhasil, hapus file privat dari kontainer.
docker compose -p smartgrow-dev -f docker-compose.dev.yml exec -T db rm -f /tmp/import.sql
docker compose -p smartgrow-dev -f docker-compose.dev.yml cp database/safe-migration.sql db:/tmp/safe-migration.sql
docker compose -p smartgrow-dev -f docker-compose.dev.yml exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" < /tmp/safe-migration.sql'
docker compose -p smartgrow-dev -f docker-compose.dev.yml exec -T db rm -f /tmp/safe-migration.sql
```

7. Buka http://localhost:8081/ dan http://localhost:8081/pengunjung/. Login menggunakan akun asli pada database salinan. Uji tampilan dan akses terlebih dahulu. Status ESP32 offline adalah normal sebelum perangkat terhubung. Reset di atas hanya memengaruhi database Docker: mode MANUAL, relay tercatat OFF, AUTO dan jadwal dinonaktifkan, command lama dibatalkan. Tidak mengubah XAMPP. Jangan sambungkan ESP32 ke dua server sekaligus. Port dev terbuka untuk tes LAN; gunakan jaringan tepercaya dan firewall.

`database/schema.sql` adalah alternatif struktur kosong untuk audit/instalasi baru, bukan dump siap login. Tidak ada akun default di dalamnya. Lihat database/README.md.

## Production (teknisi VPS)
Clone repo ke server, buat .env privat, pilih APP_PORT yang disetujui teknisi, jalankan `docker compose -p smartgrow-prod config --quiet` dan `docker compose -p smartgrow-prod up -d --build`. Database tidak mengekspos port ke host, volume persisten. Reverse proxy HTTPS ke 127.0.0.1:APP_PORT; jika proxy berada di kontainer lain, teknisi harus menyesuaikan network. Usulan domain smartgrow.ilkomith.cloud (belum dialokasikan). Login produksi wajib HTTPS untuk cookie secure. Resource limit awal web 256 MB, DB 512 MB dan 0.75 CPU masing-masing; sesuaikan kuota kampus. Import database secara privat ke volume kosong; lakukan safe-migration.sql sebelum menghubungkan ESP32, gunakan akun admin dan API key baru/rotasi secara privat, jangan memindahkan kredensial ke GitHub. Backup volume/database sebelum upgrade; jangan gunakan down -v untuk menghentikan layanan.

## Pengujian sebelum deploy
- Login Superadmin/Petugas dan akses Pengunjung tanpa sesi operator; POST pengunjung ditolak.
- Endpoint kontrol menolak pengguna anonim; ingest/poll menolak tanpa API key.
- config/includes tidak dapat diakses melalui HTTP; backup dan firmware tidak ada di web root.
- Verifikasi skema DB termasuk watering_schedules dan kolom sensor terbaru; uji cuaca dan zona waktu WITA.
- Uji ESP32 dengan HTTPS tervalidasi dan API key yang sesuai. Uji MANUAL/AUTO terawasi dengan pompa berisi air.
- Setelah domain disetujui, QR mengarah ke https://smartgrow.ilkomith.cloud/pengunjung/.

## GitHub
Buat repository Private yang kosong. Pastikan .env, SQL backup dan secret perangkat tidak dilacak (`git status --short`, `git ls-files`). Commit source code dan konfigurasi contoh saja. Undang akun resmi teknisi melalui Settings > Collaborators setelah nama akunnya dikonfirmasi kampus. Jangan berbagi password akun GitHub. Form pengajuan: https://forms.gle/wJkahm4NTHfhKM3P9.
