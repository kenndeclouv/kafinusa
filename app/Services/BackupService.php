<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use ZipArchive;
use Symfony\Component\Process\Process;

class BackupService
{
    /**
     * Dapatkan path direktori penyimpanan backup.
     */
    public function getBackupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
            // Buat .gitignore agar file backup tidak ter-commit ke git
            File::put($dir . '/.gitignore', "*\n!.gitignore\n");
        }
        return $dir;
    }

    /**
     * Dapatkan path binary mysqldump.
     */
    protected function getMysqldumpBinary(): string
    {
        if (env('MYSQLDUMP_PATH') && @file_exists(env('MYSQLDUMP_PATH'))) {
            return env('MYSQLDUMP_PATH');
        }

        $candidates = [
            'C:\\kythia\\bin\\mysql\\8.4.0\\bin\\mysqldump.exe',
            'C:\\laragon\\bin\\mysql\\current\\bin\\mysqldump.exe',
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
            'mysqldump',
        ];

        foreach ($candidates as $path) {
            if (@file_exists($path)) {
                return $path;
            }
        }

        return 'mysqldump';
    }

    /**
     * Dapatkan path binary mysql client.
     */
    protected function getMysqlBinary(): string
    {
        if (env('MYSQL_PATH') && @file_exists(env('MYSQL_PATH'))) {
            return env('MYSQL_PATH');
        }

        $candidates = [
            'C:\\kythia\\bin\\mysql\\8.4.0\\bin\\mysql.exe',
            'C:\\laragon\\bin\\mysql\\current\\bin\\mysql.exe',
            'C:\\xampp\\mysql\\bin\\mysql.exe',
            '/usr/bin/mysql',
            '/usr/local/bin/mysql',
            'mysql',
        ];

        foreach ($candidates as $path) {
            if (@file_exists($path)) {
                return $path;
            }
        }

        return 'mysql';
    }

    /**
     * Buat backup database ke file SQL.
     * Menggunakan mysqldump jika tersedia, fallback ke pure PHP PDO.
     */
    public function dumpDatabase(string $outputPath): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver !== 'mysql') {
            $this->dumpDatabaseViaPhp($outputPath);
            return;
        }

        $host = config('database.connections.mysql.host', '127.0.0.1');
        $port = config('database.connections.mysql.port', '3306');
        $username = config('database.connections.mysql.username', 'root');
        $password = config('database.connections.mysql.password', '');
        $database = config('database.connections.mysql.database', 'erd');

        $dumpBinary = $this->getMysqldumpBinary();

        $cmd = [
            $dumpBinary,
            '--host=' . $host,
            '--port=' . $port,
            '--user=' . $username,
            '--default-character-set=utf8mb4',
            '--single-transaction',
            '--quick',
            '--skip-lock-tables',
        ];

        if (!empty($password)) {
            $cmd[] = '--password=' . $password;
        }

        $cmd[] = $database;

        try {
            $process = new Process($cmd);
            $process->setTimeout(300);
            $process->run();

            if ($process->isSuccessful() && strlen($process->getOutput()) > 500) {
                File::put($outputPath, $process->getOutput());
                return;
            }
            
            Log::warning('mysqldump failed, falling back to PHP PDO dump: ' . $process->getErrorOutput());
        } catch (\Throwable $e) {
            Log::warning('mysqldump exception, falling back to PHP PDO dump: ' . $e->getMessage());
        }

        // Fallback PDO Dump
        $this->dumpDatabaseViaPhp($outputPath);
    }

    /**
     * Dump database menggunakan pure PHP PDO (anti-gagal tanpa dependensi CLI).
     */
    public function dumpDatabaseViaPhp(string $outputPath): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();
        $fp = fopen($outputPath, 'w');

        fwrite($fp, "-- ============================================================\n");
        fwrite($fp, "-- Kafinusa Database Backup (Driver: {$driver})\n");
        fwrite($fp, "-- Created At: " . now()->format('Y-m-d H:i:s') . "\n");
        fwrite($fp, "-- ============================================================\n\n");

        if ($driver === 'mysql') {
            fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($fp, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($fp, "SET NAMES utf8mb4;\n\n");

            $tablesStmt = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            $tables = [];
            while ($row = $tablesStmt->fetch(\PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }
        } else {
            // SQLite
            $tablesStmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $tables = [];
            while ($row = $tablesStmt->fetch(\PDO::FETCH_NUM)) {
                $tables[] = $row[0];
            }
        }

        foreach ($tables as $table) {
            fwrite($fp, "-- ------------------------------------------------------------\n");
            fwrite($fp, "-- Table structure for `{$table}`\n");
            fwrite($fp, "-- ------------------------------------------------------------\n");
            fwrite($fp, "DROP TABLE IF EXISTS `{$table}`;\n");

            if ($driver === 'mysql') {
                $createStmt = $pdo->query("SHOW CREATE TABLE `{$table}`");
                $createRow = $createStmt->fetch(\PDO::FETCH_NUM);
                fwrite($fp, $createRow[1] . ";\n\n");
            } else {
                $createStmt = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?");
                $createStmt->execute([$table]);
                $createRow = $createStmt->fetch(\PDO::FETCH_NUM);
                if ($createRow && !empty($createRow[0])) {
                    fwrite($fp, $createRow[0] . ";\n\n");
                }
            }

            // Dump data
            $rowsStmt = $pdo->query("SELECT * FROM `{$table}`");
            $buffer = [];
            while ($data = $rowsStmt->fetch(\PDO::FETCH_ASSOC)) {
                $escaped = array_map(function ($val) use ($pdo) {
                    return is_null($val) ? 'NULL' : $pdo->quote((string)$val);
                }, $data);

                $buffer[] = "(" . implode(', ', $escaped) . ")";

                if (count($buffer) >= 200) {
                    fwrite($fp, "INSERT INTO `{$table}` VALUES \n" . implode(",\n", $buffer) . ";\n");
                    $buffer = [];
                }
            }

            if (!empty($buffer)) {
                fwrite($fp, "INSERT INTO `{$table}` VALUES \n" . implode(",\n", $buffer) . ";\n");
            }

            fwrite($fp, "\n");
        }

        if ($driver === 'mysql') {
            fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
        fclose($fp);
    }

    /**
     * Buat backup baru.
     * 
     * @param string $type 'full' (Entire App: DB + Storage Media) atau 'database' (DB SQL saja)
     * @param string|null $userName
     * @return array Info file backup yang dibuat
     */
    public function createBackup(string $type = 'full', ?string $userName = null): array
    {
        $backupDir = $this->getBackupDirectory();
        $timestamp = now()->format('Y-m-d_H-i-s');
        $userName = $userName ?? (auth()->user()?->name ?? 'System');

        $tempSqlPath = $backupDir . "/temp_db_{$timestamp}.sql";
        $this->dumpDatabase($tempSqlPath);

        if ($type === 'database') {
            $finalFilename = "backup-db-{$timestamp}.sql";
            $finalPath = $backupDir . '/' . $finalFilename;
            File::move($tempSqlPath, $finalPath);

            $size = File::size($finalPath);

            return [
                'success' => true,
                'filename' => $finalFilename,
                'path' => $finalPath,
                'type' => 'database',
                'size' => $size,
                'size_formatted' => $this->formatBytes($size),
                'created_at' => now(),
                'creator' => $userName,
            ];
        }

        // Full App Backup (Database + Uploaded Media)
        $finalFilename = "backup-full-{$timestamp}.zip";
        $finalPath = $backupDir . '/' . $finalFilename;

        $zip = new ZipArchive();
        if ($zip->open($finalPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            File::delete($tempSqlPath);
            throw new \RuntimeException("Gagal membuat file arsip ZIP untuk backup.");
        }

        // Masukkan file database SQL
        $zip->addFile($tempSqlPath, 'database.sql');

        // Masukkan file manifest metadata
        $manifest = [
            'app_name' => config('app.name', 'Kafinusa'),
            'type' => 'full',
            'created_at' => now()->toIso8601String(),
            'created_by' => $userName,
            'database' => config('database.connections.mysql.database'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ];
        $zip->addFromString('backup_manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Masukkan folder storage/app/public (media uploaded items, photos, dll)
        $publicStoragePath = storage_path('app/public');
        if (File::exists($publicStoragePath)) {
            $files = File::allFiles($publicStoragePath);
            foreach ($files as $file) {
                $relativePath = 'storage/' . str_replace('\\', '/', $file->getRelativePathname());
                $zip->addFile($file->getRealPath(), $relativePath);
            }
        }

        $zip->close();
        File::delete($tempSqlPath);

        $size = File::size($finalPath);

        return [
            'success' => true,
            'filename' => $finalFilename,
            'path' => $finalPath,
            'type' => 'full',
            'size' => $size,
            'size_formatted' => $this->formatBytes($size),
            'created_at' => now(),
            'creator' => $userName,
        ];
    }

    /**
     * Dapatkan daftar semua backup yang tersimpan di storage/app/backups.
     */
    public function listBackups(): Collection
    {
        $backupDir = $this->getBackupDirectory();
        $files = File::files($backupDir);

        $backups = collect();

        foreach ($files as $file) {
            $filename = $file->getFilename();
            if ($filename === '.gitignore' || str_starts_with($filename, 'temp_')) {
                continue;
            }

            $extension = strtolower($file->getExtension());
            if (!in_array($extension, ['zip', 'sql'])) {
                continue;
            }

            $type = str_contains($filename, 'full') ? 'full' : 'database';
            $size = $file->getSize();
            $mtime = Carbon::createFromTimestamp($file->getMTime());

            $creator = 'System';

            // Jika file zip, coba baca creator dari backup_manifest.json
            if ($extension === 'zip') {
                $zip = new ZipArchive();
                if ($zip->open($file->getRealPath()) === true) {
                    $manifestContent = $zip->getFromName('backup_manifest.json');
                    if ($manifestContent) {
                        $manifest = json_decode($manifestContent, true);
                        $creator = $manifest['created_by'] ?? 'System';
                    }
                    $zip->close();
                }
            }

            $backups->push([
                'filename' => $filename,
                'path' => $file->getRealPath(),
                'type' => $type,
                'extension' => $extension,
                'size' => $size,
                'size_formatted' => $this->formatBytes($size),
                'created_at' => $mtime,
                'creator' => $creator,
            ]);
        }

        return $backups->sortByDesc('created_at')->values();
    }

    /**
     * Hapus file backup tertentu.
     */
    public function deleteBackup(string $filename): bool
    {
        $safeFilename = basename($filename);
        $filePath = $this->getBackupDirectory() . '/' . $safeFilename;

        if (File::exists($filePath)) {
            return File::delete($filePath);
        }

        return false;
    }

    /**
     * Restore database & media dari file backup (ZIP atau SQL).
     */
    public function restoreBackup(string $filePath, ?string $userName = null): array
    {
        if (!File::exists($filePath)) {
            throw new \InvalidArgumentException("File backup tidak ditemukan: {$filePath}");
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $userName = $userName ?? (auth()->user()?->name ?? 'System');

        $tempExtractDir = $this->getBackupDirectory() . '/tmp_restore_' . time();

        try {
            if ($extension === 'zip') {
                $zip = new ZipArchive();
                if ($zip->open($filePath) !== true) {
                    throw new \RuntimeException("Tidak dapat membuka file arsip ZIP backup.");
                }

                File::makeDirectory($tempExtractDir, 0755, true);
                $zip->extractTo($tempExtractDir);
                $zip->close();

                $sqlFile = $tempExtractDir . '/database.sql';
                if (!File::exists($sqlFile)) {
                    throw new \RuntimeException("File arsip ZIP tidak memiliki database.sql yang valid.");
                }

                // 1. Restore Database SQL
                $this->executeSqlFile($sqlFile);

                // 2. Restore Storage Uploaded Files jika ada
                $extractedStorageDir = $tempExtractDir . '/storage';
                if (File::isDirectory($extractedStorageDir)) {
                    $targetStorage = storage_path('app/public');
                    File::copyDirectory($extractedStorageDir, $targetStorage);
                }
            } elseif ($extension === 'sql') {
                // Restore SQL Langsung
                $this->executeSqlFile($filePath);
            } else {
                throw new \InvalidArgumentException("Format file backup tidak didukung (hanya .zip atau .sql).");
            }

            // Bersihkan Cache & Sinkronkan
            Cache::flush();
            \App\Traits\BustsDashboardCache::bust();

            Log::info("Backup restored successfully by {$userName}. Source: {$filePath}");

            return [
                'success' => true,
                'message' => 'Restorasi aplikasi dan database berhasil dipulihkan secara utuh.',
            ];
        } finally {
            if (File::isDirectory($tempExtractDir)) {
                File::deleteDirectory($tempExtractDir);
            }
        }
    }

    /**
     * Eksekusi file SQL ke database MySQL.
     * Menggunakan CLI mysql jika tersedia, fallback ke streaming PDO.
     */
    public function executeSqlFile(string $sqlFilePath): void
    {
        $host = config('database.connections.mysql.host', '127.0.0.1');
        $port = config('database.connections.mysql.port', '3306');
        $username = config('database.connections.mysql.username', 'root');
        $password = config('database.connections.mysql.password', '');
        $database = config('database.connections.mysql.database', 'erd');

        $mysqlBinary = $this->getMysqlBinary();

        $cmd = [
            $mysqlBinary,
            '--host=' . $host,
            '--port=' . $port,
            '--user=' . $username,
            '--default-character-set=utf8mb4',
        ];

        if (!empty($password)) {
            $cmd[] = '--password=' . $password;
        }

        $cmd[] = $database;

        try {
            $process = new Process($cmd);
            $process->setInput(File::get($sqlFilePath));
            $process->setTimeout(600);
            $process->run();

            if ($process->isSuccessful()) {
                return;
            }

            Log::warning('mysql CLI restore failed, falling back to PDO: ' . $process->getErrorOutput());
        } catch (\Throwable $e) {
            Log::warning('mysql CLI restore exception, falling back to PDO: ' . $e->getMessage());
        }

        // Fallback PDO Streaming Execution
        $this->executeSqlViaPhpPdo($sqlFilePath);
    }

    /**
     * Eksekusi file SQL melalui PDO (statement by statement).
     */
    protected function executeSqlViaPhpPdo(string $sqlFilePath): void
    {
        $pdo = DB::connection()->getPdo();
        $pdo->exec("SET FOREIGN_KEY_CHECKS=0;");

        $handle = fopen($sqlFilePath, 'r');
        if (!$handle) {
            throw new \RuntimeException("Gagal membuka file SQL untuk restorasi: {$sqlFilePath}");
        }

        $query = '';
        while (($line = fgets($handle)) !== false) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '/*')) {
                continue;
            }

            $query .= $line;
            if (str_ends_with(rtrim($query), ';')) {
                try {
                    $pdo->exec($query);
                } catch (\Throwable $e) {
                    Log::error("Error executing SQL during restore: " . $e->getMessage() . " Query: " . substr($query, 0, 200));
                }
                $query = '';
            }
        }

        fclose($handle);
        $pdo->exec("SET FOREIGN_KEY_CHECKS=1;");
    }

    /**
     * Format bytes ke ukuran yang mudah dibaca manusia.
     */
    public function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);

        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
