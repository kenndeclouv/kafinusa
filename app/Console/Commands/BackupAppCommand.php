<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BackupService;
use App\Services\PushNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class BackupAppCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:backup
        {--type= : Tipe backup: full (seluruh app & storage) atau database (db saja)}
        {--user=CLI : Nama pembuat backup}
        {--upload : Upload hasil backup ke Google Drive jika terkonfigurasi}
        {--prune : Hapus backup lama melebihi batas retensi}
        {--retention= : Override jumlah hari retensi (default dari config/backup.php)}
        {--prune-only : Hanya jalankan penghapusan backup lama tanpa membuat backup baru}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Buat cadangan (backup) aplikasi, kirim ke Google Drive, dan bersihkan backup lama';

    /**
     * Execute the console command.
     */
    public function handle(BackupService $backupService): int
    {
        $pruneOnly = (bool) $this->option('prune-only');
        $shouldUpload = (bool) $this->option('upload');
        $shouldPrune = (bool) $this->option('prune') || $pruneOnly;

        try {
            if (! $pruneOnly) {
                $requestedType = $this->option('type') ?: config('backup.default_type', 'full');
                $type = $requestedType === 'database' ? 'database' : 'full';
                $user = (string) ($this->option('user') ?: 'Artisan CLI');

                $this->info("Memulai pembuatan backup ({$type})...");
                $result = $backupService->createBackup($type, $user);

                $this->newLine();
                $this->info('✅ Backup lokal berhasil dibuat!');
                $this->table(
                    ['Informasi', 'Detail'],
                    [
                        ['Nama File', $result['filename']],
                        ['Tipe', strtoupper($result['type'])],
                        ['Ukuran', $result['size_formatted']],
                        ['Lokasi', $result['path']],
                        ['Waktu', $result['created_at']->format('Y-m-d H:i:s')],
                    ]
                );

                if ($shouldUpload) {
                    if ($backupService->isGoogleDriveConfigured()) {
                        $this->info('Mengunggah backup ke Google Drive...');
                        $upload = $backupService->uploadToGoogleDrive($result['path'], $result['filename']);
                        $this->info("☁️ Terkirim ke Google Drive ({$upload['filename']} - {$upload['size_formatted']})");

                        if ((bool) config('backup.google_drive.delete_local_after_upload', false) && File::exists($result['path'])) {
                            $backupService->deleteBackup($result['filename']);
                            $this->line('🧹 File backup lokal dihapus karena BACKUP_DELETE_LOCAL_AFTER_UPLOAD=true.');
                        }
                    } else {
                        $this->warn('⚠️ Upload ke Google Drive dilewati (BACKUP_GDRIVE_ENABLED=false atau kredensial belum diisi).');
                    }
                }
            }

            if ($shouldPrune) {
                $retentionOption = $this->option('retention');
                $retentionDays = $retentionOption !== null ? (int) $retentionOption : null;

                $pruneResult = $backupService->pruneOldBackups($retentionDays);
                $localCount = count($pruneResult['local_deleted']);
                $remoteCount = count($pruneResult['remote_deleted']);

                $this->info("🧹 Pembersihan retensi (> {$pruneResult['retention_days']} hari, min keep {$pruneResult['min_keep']}): {$localCount} lokal & {$remoteCount} Google Drive dihapus.");

                if ($pruneResult['remote_error'] !== null) {
                    $this->warn('⚠️ Catatan cleanup Google Drive: '.$pruneResult['remote_error']);
                }
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('Backup command failed: '.$e->getMessage(), ['exception' => $e]);
            $this->error('❌ Gagal menjalankan proses backup: '.$e->getMessage());

            if ((bool) config('backup.notifications.notify_on_failure', true)) {
                $this->notifyFailure($e->getMessage());
            }

            return Command::FAILURE;
        }
    }

    /**
     * Kirim push notification OneSignal ke Super Admin apabila backup otomatis gagal.
     */
    protected function notifyFailure(string $errorMessage): void
    {
        try {
            $superAdminIds = User::role('superadmin')->pluck('id')->toArray();
            if (empty($superAdminIds)) {
                return;
            }

            PushNotification::send(
                'Auto Backup Gagal',
                'Proses backup sistem gagal: '.mb_strimwidth($errorMessage, 0, 140, '...'),
                userIds: $superAdminIds,
                additionalData: ['url' => '/backups']
            );
        } catch (\Throwable $notifyException) {
            Log::warning('Gagal mengirim notifikasi kegagalan backup: '.$notifyException->getMessage());
        }
    }
}
