<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\BackupService;
use Illuminate\Support\Facades\File;
use ZipArchive;

class BackupServiceTest extends TestCase
{
    protected BackupService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BackupService();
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
        $zip = new ZipArchive();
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
}

