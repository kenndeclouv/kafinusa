<?php

namespace Tests\Unit;

use App\Services\BackupService;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class BackupServiceTest extends TestCase
{
    protected BackupService $service;

    protected string $tempBackupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempBackupDir = storage_path('framework/testing/backups_'.uniqid('', true));
        File::makeDirectory($this->tempBackupDir, 0755, true);

        $tempDir = $this->tempBackupDir;
        $this->service = new class($tempDir) extends BackupService
        {
            public function __construct(private string $dir) {}

            public function getBackupDirectory(): string
            {
                if (! File::exists($this->dir)) {
                    File::makeDirectory($this->dir, 0755, true);
                }

                return $this->dir;
            }
        };
    }

    protected function tearDown(): void
    {
        if (File::exists($this->tempBackupDir)) {
            File::deleteDirectory($this->tempBackupDir);
        }

        parent::tearDown();
    }

    public function test_can_create_and_list_and_delete_backups()
    {
        // 1. Create database backup
        $dbBackup = $this->service->createBackup('database', 'Test Tester');
        $this->assertTrue($dbBackup['success']);
        $this->assertFileExists($dbBackup['path']);
        $this->assertEquals('database', $dbBackup['type']);

        // 2. Create full backup
        $fullBackup = $this->service->createBackup('full', 'Test Tester');
        $this->assertTrue($fullBackup['success']);
        $this->assertFileExists($fullBackup['path']);
        $this->assertEquals('full', $fullBackup['type']);

        // Verify ZIP contents
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($fullBackup['path']));
        $this->assertNotFalse($zip->locateName('database.sql'));
        $this->assertNotFalse($zip->locateName('backup_manifest.json'));
        $zip->close();

        // 3. List backups
        $list = $this->service->listBackups();
        $this->assertNotEmpty($list);
        $filenames = $list->pluck('filename')->toArray();
        $this->assertContains($dbBackup['filename'], $filenames);
        $this->assertContains($fullBackup['filename'], $filenames);

        // 4. Delete backups
        $this->assertTrue($this->service->deleteBackup($dbBackup['filename']));
        $this->assertTrue($this->service->deleteBackup($fullBackup['filename']));
        $this->assertFileDoesNotExist($dbBackup['path']);
        $this->assertFileDoesNotExist($fullBackup['path']);
    }

    public function test_can_upload_to_google_drive_and_prune_old_backups_while_respecting_min_keep()
    {
        Storage::fake('google');
        config()->set('backup.google_drive.enabled', true);
        config()->set('filesystems.disks.google.clientId', 'test-client-id');
        config()->set('filesystems.disks.google.clientSecret', 'test-client-secret');
        config()->set('filesystems.disks.google.refreshToken', 'test-refresh-token');

        $this->assertTrue($this->service->isGoogleDriveConfigured());

        // Buat 1 file baru dan 3 file lama (> 14 hari) secara lokal & di Google Drive
        $freshName = 'backup-db-'.Carbon::now()->subDays(2)->format('Y-m-d_H-i-s').'.sql';
        $oldKeepName = 'backup-db-'.Carbon::now()->subDays(16)->format('Y-m-d_H-i-s').'.sql';
        $oldDelete1 = 'backup-db-'.Carbon::now()->subDays(20)->format('Y-m-d_H-i-s').'.sql';
        $oldDelete2 = 'backup-full-'.Carbon::now()->subDays(25)->format('Y-m-d_H-i-s').'.zip';

        foreach ([$freshName, $oldKeepName, $oldDelete1, $oldDelete2] as $filename) {
            $path = $this->tempBackupDir.'/'.$filename;
            File::put($path, 'backup-content-'.$filename);
            $this->service->uploadToGoogleDrive($path, $filename);
        }

        // Dengan retention=14 dan minKeep=2: freshName & oldKeepName tetap dipertahankan,
        // sedangkan 2 file paling lama (>14 hari di luar top-2 terbaru) terhapus di lokal & Google Drive.
        $result = $this->service->pruneOldBackups(retentionDays: 14, minKeep: 2, includeGoogleDrive: true);

        $this->assertNull($result['remote_error']);
        $this->assertEqualsCanonicalizing([$oldDelete1, $oldDelete2], $result['local_deleted']);
        $this->assertEqualsCanonicalizing([$oldDelete1, $oldDelete2], $result['remote_deleted']);

        $this->assertFileExists($this->tempBackupDir.'/'.$freshName);
        $this->assertFileExists($this->tempBackupDir.'/'.$oldKeepName);
        $this->assertFileDoesNotExist($this->tempBackupDir.'/'.$oldDelete1);
        $this->assertFileDoesNotExist($this->tempBackupDir.'/'.$oldDelete2);

        Storage::disk('google')->assertExists($freshName);
        Storage::disk('google')->assertExists($oldKeepName);
        Storage::disk('google')->assertMissing($oldDelete1);
        Storage::disk('google')->assertMissing($oldDelete2);
    }
}
