# Deployment, Backup & Keamanan

## 1. Cron Job Laravel Scheduler (Wajib di Production)

Agar jadwal auto-backup dan tugas terjadwal lainnya berjalan otomatis, pasang 1 cron job di server (cPanel / aaPanel / VPS) untuk menjalankan `schedule:run` setiap menit:

```bash
* * * * * cd /home/kafinusa/public_html && php artisan schedule:run >> /dev/null 2>&1
```

---

## 2. Auto Backup & Sinkronisasi Google Drive

Konfigurasi di `.env`:
```env
BACKUP_TYPE=full
BACKUP_SCHEDULE_ENABLED=true
BACKUP_SCHEDULE_TIME=00:00
BACKUP_RETENTION_DAYS=14
BACKUP_MIN_KEEP=3

BACKUP_GDRIVE_ENABLED=true
BACKUP_GDRIVE_CLEANUP=true
BACKUP_DELETE_LOCAL_AFTER_UPLOAD=false
BACKUP_NOTIFY_ON_FAILURE=true

GOOGLE_DRIVE_CLIENT_ID=...
GOOGLE_DRIVE_CLIENT_SECRET=...
GOOGLE_DRIVE_REFRESH_TOKEN=1//0...
GOOGLE_DRIVE_FOLDER=kafinusa-backups
```

- **Retensi Otomatis:** File backup lokal dan Google Drive yang lebih dari 14 hari akan dihapus otomatis, dengan pengaman selalu menyisakan minimal 3 file terbaru (`BACKUP_MIN_KEEP=3`).
- **Panduan Setup Token Google Drive:** Lihat langkah lengkapnya di [README.md](../README.md).

---

## 3. Keamanan & Proteksi Search Engine

Karena ini merupakan aplikasi internal perusahaan:
- **`public/robots.txt`:** Diatur `Disallow: /` untuk melarang seluruh bot mesin pencari melakukan crawling.
- **`resources/views/partials/head.blade.php`:** Dilengkapi `<meta name="robots" content="noindex, nofollow" />` agar halaman aplikasi tidak terindex di Google.
- **Halaman Error Kustom (`resources/views/errors/`):** Tersedia halaman error seragam untuk kode `401`, `403`, `404`, `419` (sesi kedaluwarsa), `429` (rate limit), `500`, dan `503` (mode pemeliharaan / `php artisan down`).
