# Sistem ERP & Manajemen Gudang

Aplikasi manajemen order, distribusi pasar, produksi, mutasi stok gudang harian (Banking-Grade ACID), laporan sirkulasi, serta backup & arsip tutup buku.

## Tech Stack
- **Backend:** PHP 8.3+ / Laravel 13
- **Frontend:** Livewire 4 + Flux UI v2 + Alpine.js + Tailwind CSS
- **Database:** MySQL / MariaDB (SQLite untuk automated testing)

---

## Setup Instalasi Awal

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install && npm run build
```

---

## Auto Backup Harian (00:00 WIB) -> Google Drive -> Auto Hapus (> 14 Hari)

Sistem sudah dilengkapi scheduler otomatis di `routes/console.php` yang berjalan **setiap hari pukul 00:00 WIB**:
1. Membuat backup aplikasi (`full` = Database SQL + `storage/app/public`, atau `database` = `.sql` saja).
2. Mengirim salinan file backup ke Google Drive (jika diaktifkan).
3. Menghapus otomatis file backup lokal dan Google Drive yang berumur lebih dari **14 hari**, dengan pengaman selalu menyisakan minimal **3 file terbaru** (`BACKUP_MIN_KEEP=3`) agar arsip tidak pernah kosong apabila terjadi kegagalan beruntun.
4. Mengirim push notification OneSignal ke `superadmin` apabila proses backup otomatis gagal.

### 1. Konfigurasi `.env`

Tambahkan / sesuaikan baris berikut di file `.env` server Anda:

```env
# Pengaturan Auto Backup
BACKUP_TYPE=full
BACKUP_SCHEDULE_ENABLED=true
BACKUP_SCHEDULE_TIME=00:00
BACKUP_RETENTION_DAYS=14
BACKUP_MIN_KEEP=3

# Aktifkan Sinkronisasi Google Drive
BACKUP_GDRIVE_ENABLED=true
BACKUP_GDRIVE_CLEANUP=true
BACKUP_DELETE_LOCAL_AFTER_UPLOAD=false
BACKUP_NOTIFY_ON_FAILURE=true

# Kredensial Google Drive (OAuth 2.0 - disarankan untuk akun Gmail pribadi)
GOOGLE_DRIVE_CLIENT_ID=isi-client-id-anda.apps.googleusercontent.com
GOOGLE_DRIVE_CLIENT_SECRET=isi-client-secret-anda
GOOGLE_DRIVE_REFRESH_TOKEN=isi-refresh-token-anda
GOOGLE_DRIVE_FOLDER=ERP-Backups
```

> **Catatan:**
> - Jika `BACKUP_DELETE_LOCAL_AFTER_UPLOAD=false` (default), backup tetap disimpan di `storage/app/backups` selama 14 hari agar Admin bisa langsung unduh atau restore cepat dari menu **Backup & Tutup Buku**, sekaligus aman tersimpan di Google Drive.
> - Jika Anda menggunakan **Google Workspace / Shared Drive** dengan Service Account, isi `GOOGLE_DRIVE_SERVICE_ACCOUNT_JSON=/path/ke/service-account.json` (atau isi JSON string-nya) dan opsional `GOOGLE_DRIVE_SHARED_FOLDER_ID` / `GOOGLE_DRIVE_TEAM_DRIVE_ID`. *(Akun Gmail pribadi gratis tidak disarankan memakai Service Account karena sering terkena error kuota 0 GB).*

---

### 2. Cara Mendapatkan Token Google Drive (`Client ID`, `Client Secret`, `Refresh Token`)

1. Buka [Google Cloud Console](https://console.cloud.google.com/) dan buat Project baru (misal: `ERP-Backup`).
2. Masuk ke **APIs & Services -> Library**, cari **Google Drive API**, lalu klik **Enable**.
3. Masuk ke **Google Auth Platform** (menu **Branding** & **Audience**):
   - Di **Branding**: isi *App name*, *User support email*, *Developer contact email*, lalu isi **Application home page** & **Application privacy policy link** dengan URL aplikasi (misal `https://kafinusa.my.id`) dan tambahkan domain tersebut di **Authorized domains**, lalu **Save**. *(Logo aplikasi opsional, boleh dikosongkan).*
   - Di **Audience**: pilih **External**, lalu pada bagian *Publishing status* klik **Publish App** (ubah dari *Testing* ke *In production*). Jika dibiarkan *Testing*, `refresh_token` akan otomatis kedaluwarsa setiap 7 hari!
4. Masuk ke **Clients -> Create Client -> OAuth client ID**:
   - Application type: **Web application**.
   - Pada **Authorized redirect URIs**, tambahkan:
     ```
     https://developers.google.com/oauthplayground
     ```
   - Klik **Create**, lalu salin **`Client ID`** dan **`Client Secret`**.
5. Buka [OAuth 2.0 Playground](https://developers.google.com/oauthplayground/):
   - Klik ikon gerigi (**Settings**) di kanan atas -> centang **Use your own OAuth credentials**.
   - Masukkan **`OAuth Client ID`** dan **`OAuth Client secret`** dari langkah 4.
   - Di panel kiri (**Step 1**), cari **Drive API v3** dan pilih scope:
     `https://www.googleapis.com/auth/drive` (atau `https://www.googleapis.com/auth/drive.file`).
   - Klik **Authorize APIs**, login dengan akun Google Drive tujuan backup. *(Jika muncul peringatan "Google hasn't verified this app", klik **Advanced** -> **Go to ... (unsafe)** -> **Allow**).*
   - Di **Step 2**, klik **Exchange authorization code for tokens**.
   - Salin nilai **`Refresh token`** -> tempel ke `GOOGLE_DRIVE_REFRESH_TOKEN` di `.env`.

---

### 3. Mengaktifkan Cron Job Server (Wajib agar Jam 00:00 Jalan Otomatis)

Di server Linux / VPS / aaPanel / cPanel, tambahkan 1 cron job agar Laravel Scheduler berjalan setiap menit:

```cron
* * * * * cd /path/ke/project && php artisan schedule:run >> /dev/null 2>&1
```

Untuk memverifikasi jadwal sudah terdaftar di Laravel:

```bash
php artisan schedule:list
```

---

### 4. Perintah Artisan & Uji Coba Manual

```bash
# Jalankan backup + upload Google Drive + hapus backup > 14 hari sekarang juga
php artisan app:backup --upload --prune

# Backup database saja (.sql) dan upload ke Google Drive
php artisan app:backup --type=database --upload

# Hanya bersihkan backup lama (> 14 hari) tanpa membuat backup baru
php artisan app:backup --prune-only
```

---

## Testing & Quality Check

```bash
# Jalankan test suite lengkap (Pint + PHPStan Level 7 + Pest/PHPUnit)
composer test

# Build asset frontend
npm run build
```
