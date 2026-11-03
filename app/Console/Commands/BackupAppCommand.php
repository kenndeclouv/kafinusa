<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\BackupService;

class BackupAppCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:backup {--type=full : Tipe backup: full (seluruh app & storage) atau database (db saja)} {--user=CLI : Nama pembuat backup}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Buat cadangan (backup) seluruh aplikasi dan database sistem Kafinusa';

    /**
     * Execute the console command.
     */
    public function handle(BackupService $backupService): int
    {
        $type = $this->option('type') === 'database' ? 'database' : 'full';
        $user = $this->option('user') ?? 'Artisan CLI';

        $this->info("Memulai pembuatan backup ({$type})...");

        try {
            $result = $backupService->createBackup($type, $user);

            $this->newLine();
            $this->info("✅ Backup berhasil dibuat!");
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

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("❌ Gagal membuat backup: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

