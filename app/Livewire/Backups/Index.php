<?php

namespace App\Livewire\Backups;

use App\Models\MonthlyBackup;
use App\Services\BackupService;
use Flux\Flux;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $activeTab = 'monthly'; // 'monthly' or 'system'

    // System Backup State
    public string $backupType = 'full'; // 'full' or 'database'

    public bool $uploadToGoogleDrive = true;

    public bool $isProcessing = false;

    // Restore State
    public ?string $selectedRestoreFile = null;

    public string $restorePassword = '';

    // Upload & Restore State
    public $uploadedBackup;

    public string $uploadRestorePassword = '';

    // Delete Backup State
    public ?string $selectedDeleteFile = null;

    // Monthly Lock State (Legacy/Arsip)
    public $monthToLock;

    public function mount()
    {
        abort_unless(auth()->user() && auth()->user()->can('backups:read'), 403, 'Unauthorized.');
        $this->monthToLock = now()->format('Y-m');
    }

    public function switchTab(string $tab): void
    {
        $this->activeTab = in_array($tab, ['system', 'monthly']) ? $tab : 'monthly';
    }

    /**
     * Dapatkan daftar backup sistem (seluruh app & db).
     */
    #[Computed]
    public function systemBackups()
    {
        return app(BackupService::class)->listBackups();
    }

    #[Computed]
    public function googleDriveConfigured(): bool
    {
        return app(BackupService::class)->isGoogleDriveConfigured();
    }

    /**
     * Ringkasan konfigurasi jadwal auto-backup & retensi untuk UI.
     *
     * @return array{enabled: bool, time: string, timezone: string, retention_days: int, folder: string}
     */
    #[Computed]
    public function backupScheduleSummary(): array
    {
        return [
            'enabled' => (bool) config('backup.schedule.enabled', true),
            'time' => (string) config('backup.schedule.time', 'Tiap 6 Jam'),
            'timezone' => (string) config('backup.schedule.timezone', config('app.timezone', 'Asia/Jakarta')),
            'retention_days' => (int) config('backup.retention.days', 14),
            'folder' => (string) config('backup.google_drive.folder', 'ERP-Backups'),
        ];
    }

    /**
     * Buat backup baru secara instan.
     */
    public function createSystemBackup(): void
    {
        abort_unless(auth()->user()->can('backups:create'), 403);

        $this->isProcessing = true;

        try {
            $service = app(BackupService::class);
            $result = $service->createBackup($this->backupType, auth()->user()->name);

            $driveStatusText = '';
            if ($this->uploadToGoogleDrive && $service->isGoogleDriveConfigured()) {
                try {
                    $service->uploadToGoogleDrive($result['path'], $result['filename']);
                    $driveStatusText = ' & diunggah ke Google Drive';
                } catch (\Throwable $driveException) {
                    Log::error('Manual upload to Google Drive failed: '.$driveException->getMessage(), ['exception' => $driveException]);
                    Flux::toast(
                        heading: 'Backup Lokal Tersimpan, Upload Drive Gagal',
                        text: $driveException->getMessage(),
                        variant: 'warning'
                    );
                    $this->modal('create-system-backup-modal')->close();

                    return;
                }
            }

            $this->modal('create-system-backup-modal')->close();

            Flux::toast(
                heading: 'Backup Berhasil Dibuat',
                text: "File {$result['filename']} ({$result['size_formatted']}) siap diunduh{$driveStatusText}.",
                variant: 'success'
            );
        } catch (\Throwable $e) {
            Log::error('Backup creation failed: '.$e->getMessage(), ['exception' => $e]);
            Flux::toast(heading: 'Gagal Membuat Backup', text: $e->getMessage(), variant: 'danger');
        } finally {
            $this->isProcessing = false;
        }
    }

    /**
     * Upload file backup lokal yang sudah ada ke Google Drive secara manual.
     */
    public function uploadBackupToDrive(string $filename): void
    {
        abort_unless(auth()->user()->can('backups:create'), 403);

        $service = app(BackupService::class);

        if (! $service->isGoogleDriveConfigured()) {
            Flux::toast(
                heading: 'Google Drive Belum Aktif',
                text: 'Aktifkan BACKUP_GDRIVE_ENABLED dan isi token Google Drive di file .env terlebih dahulu.',
                variant: 'warning'
            );

            return;
        }

        try {
            $safeFilename = basename($filename);
            $localPath = $service->getBackupDirectory().'/'.$safeFilename;
            $upload = $service->uploadToGoogleDrive($localPath, $safeFilename);

            Flux::toast(
                heading: 'Terkirim ke Google Drive',
                text: "File {$upload['filename']} ({$upload['size_formatted']}) berhasil diunggah ke folder Google Drive.",
                variant: 'success'
            );
        } catch (\Throwable $e) {
            Log::error('Upload to Google Drive failed: '.$e->getMessage(), ['exception' => $e]);
            Flux::toast(heading: 'Gagal Upload ke Google Drive', text: $e->getMessage(), variant: 'danger');
        }
    }

    /**
     * Buka modal konfirmasi restore dari file yang sudah ada di server.
     */
    public function openRestoreModal(string $filename): void
    {
        abort_unless(auth()->user()->hasRole('superadmin'), 403, 'Hanya Super Admin yang diizinkan melakukan restore.');

        $this->selectedRestoreFile = $filename;
        $this->restorePassword = '';
        $this->resetErrorBag();
        $this->modal('confirm-restore-modal')->show();
    }

    /**
     * Eksekusi proses restore backup yang tersimpan di server.
     */
    public function executeRestore(): void
    {
        abort_unless(auth()->user()->hasRole('superadmin'), 403, 'Hanya Super Admin yang diizinkan melakukan restore.');

        $this->validate([
            'restorePassword' => 'required',
        ], [
            'restorePassword.required' => 'Password akun Super Admin wajib diisi.',
        ]);

        if (! Hash::check($this->restorePassword, auth()->user()->password)) {
            $this->addError('restorePassword', 'Password akun yang Anda masukkan salah.');

            return;
        }

        $service = app(BackupService::class);
        $safeFilename = basename($this->selectedRestoreFile);
        $filePath = $service->getBackupDirectory().'/'.$safeFilename;

        if (! File::exists($filePath)) {
            $this->addError('restorePassword', 'File backup tidak ditemukan di server.');

            return;
        }

        $this->isProcessing = true;

        try {
            $result = $service->restoreBackup($filePath, auth()->user()->name);

            $this->modal('confirm-restore-modal')->close();
            $this->selectedRestoreFile = null;
            $this->restorePassword = '';

            Flux::toast(
                heading: 'Restorasi Berhasil',
                text: $result['message'],
                variant: 'success'
            );
        } catch (\Throwable $e) {
            Log::error('Restore failed: '.$e->getMessage(), ['exception' => $e]);
            Flux::toast(heading: 'Gagal Memulihkan Backup', text: $e->getMessage(), variant: 'danger');
        } finally {
            $this->isProcessing = false;
        }
    }

    /**
     * Buka modal upload & restore file dari komputer lokal.
     */
    public function openUploadModal(): void
    {
        abort_unless(auth()->user()->hasRole('superadmin'), 403, 'Hanya Super Admin yang diizinkan melakukan upload & restore.');

        $this->uploadedBackup = null;
        $this->uploadRestorePassword = '';
        $this->resetErrorBag();
        $this->modal('upload-restore-modal')->show();
    }

    /**
     * Eksekusi upload file backup & restore langsung.
     */
    public function executeUploadRestore(): void
    {
        abort_unless(auth()->user()->hasRole('superadmin'), 403, 'Hanya Super Admin yang diizinkan melakukan upload & restore.');

        $this->validate([
            'uploadedBackup' => 'required|file|max:512000', // Max 500MB
            'uploadRestorePassword' => 'required',
        ], [
            'uploadedBackup.required' => 'File backup (.zip atau .sql) wajib dipilih.',
            'uploadedBackup.max' => 'Ukuran file backup maksimal 500MB.',
            'uploadRestorePassword.required' => 'Password akun Super Admin wajib diisi.',
        ]);

        if (! Hash::check($this->uploadRestorePassword, auth()->user()->password)) {
            $this->addError('uploadRestorePassword', 'Password akun yang Anda masukkan salah.');

            return;
        }

        $extension = strtolower($this->uploadedBackup->getClientOriginalExtension());
        if (! in_array($extension, ['zip', 'sql'])) {
            $this->addError('uploadedBackup', 'Format file harus berupa file .zip atau .sql.');

            return;
        }

        $this->isProcessing = true;

        try {
            $service = app(BackupService::class);
            $tempPath = $this->uploadedBackup->getRealPath();

            $result = $service->restoreBackup($tempPath, auth()->user()->name);

            $this->modal('upload-restore-modal')->close();
            $this->uploadedBackup = null;
            $this->uploadRestorePassword = '';

            Flux::toast(
                heading: 'Restorasi Berhasil Dipulihkan',
                text: $result['message'],
                variant: 'success'
            );
        } catch (\Throwable $e) {
            Log::error('Upload restore failed: '.$e->getMessage(), ['exception' => $e]);
            Flux::toast(heading: 'Gagal Memulihkan Backup', text: $e->getMessage(), variant: 'danger');
        } finally {
            $this->isProcessing = false;
        }
    }

    /**
     * Buka modal konfirmasi hapus file backup.
     */
    public function openDeleteModal(string $filename): void
    {
        abort_unless(auth()->user()->can('backups:delete'), 403);

        $this->selectedDeleteFile = $filename;
        $this->modal('confirm-delete-backup-modal')->show();
    }

    /**
     * Eksekusi hapus file backup dari storage.
     */
    public function executeDeleteBackup(): void
    {
        abort_unless(auth()->user()->can('backups:delete'), 403);

        if (! $this->selectedDeleteFile) {
            return;
        }

        $service = app(BackupService::class);
        $deleted = $service->deleteBackup($this->selectedDeleteFile);

        $this->modal('confirm-delete-backup-modal')->close();

        if ($deleted) {
            Flux::toast(heading: 'Sukses', text: "File backup {$this->selectedDeleteFile} berhasil dihapus.", variant: 'success');
        } else {
            Flux::toast(heading: 'Error', text: 'Gagal menghapus file backup.', variant: 'danger');
        }

        $this->selectedDeleteFile = null;
    }

    // ========================================================
    // LOGIKA TUTUP BUKU BULANAN (LEGACY/MONTHLY ARCHIVE)
    // ========================================================

    public function lockMonth()
    {
        abort_unless(auth()->user()->can('backups:create'), 403);

        $this->validate([
            'monthToLock' => 'required|date_format:Y-m',
        ]);

        if (MonthlyBackup::where('month', $this->monthToLock)->exists()) {
            Flux::toast(heading: 'Error', text: 'Bulan ini sudah ditutup sebelumnya.', variant: 'danger');

            return;
        }

        MonthlyBackup::create([
            'month' => $this->monthToLock,
            'locked_at' => now(),
        ]);

        Cache::forget("is_locked_{$this->monthToLock}");
        Cache::forget('all_locked_months');

        $this->monthToLock = now()->format('Y-m');
        Flux::toast(heading: 'Success', text: 'Tutup buku berhasil dilakukan.', variant: 'success');
        $this->modal('create-backup-modal')->close();
    }

    public function deleteBackup($id)
    {
        abort_unless(auth()->user()->can('backups:delete'), 403);

        $backup = MonthlyBackup::findOrFail($id);

        Cache::forget("is_locked_{$backup->month}");
        Cache::forget('all_locked_months');

        $backup->delete();

        Flux::toast(heading: 'Success', text: 'Status tutup buku berhasil dibatalkan.', variant: 'success');
    }

    #[Computed]
    public function backups()
    {
        return MonthlyBackup::orderBy('month', 'desc')->paginate(10);
    }

    public function render()
    {
        return view('livewire.backups.index');
    }
}
