<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tipe Backup Default (untuk Scheduler / CLI)
    |--------------------------------------------------------------------------
    | Pilihan: "full" (database + storage/app/public dalam .zip) atau "database" (.sql saja).
    */
    'default_type' => env('BACKUP_TYPE', 'full'),

    /*
    |--------------------------------------------------------------------------
    | Jadwal Auto Backup Harian
    |--------------------------------------------------------------------------
    */
    'schedule' => [
        'enabled' => (bool) env('BACKUP_SCHEDULE_ENABLED', true),
        'time' => env('BACKUP_SCHEDULE_TIME', 'Tiap 6 Jam'),
        'timezone' => env('BACKUP_TIMEZONE', env('APP_TIMEZONE', 'Asia/Jakarta')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kebijakan Retensi (Auto Hapus Backup Lama)
    |--------------------------------------------------------------------------
    | Backup yang lebih tua dari `days` hari akan dihapus otomatis,
    | namun sistem selalu menyisakan minimal `min_keep` file terbaru sebagai pengaman.
    */
    'retention' => [
        'days' => (int) env('BACKUP_RETENTION_DAYS', 14),
        'min_keep' => (int) env('BACKUP_MIN_KEEP', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sinkronisasi Google Drive
    |--------------------------------------------------------------------------
    */
    'google_drive' => [
        'enabled' => (bool) env('BACKUP_GDRIVE_ENABLED', false),
        'disk' => 'google',
        'folder' => env('GOOGLE_DRIVE_FOLDER', 'ERP-Backups'),
        'cleanup_remote' => (bool) env('BACKUP_GDRIVE_CLEANUP', true),
        'delete_local_after_upload' => (bool) env('BACKUP_DELETE_LOCAL_AFTER_UPLOAD', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifikasi Kegagalan Backup
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        'notify_on_failure' => (bool) env('BACKUP_NOTIFY_ON_FAILURE', true),
    ],

];
