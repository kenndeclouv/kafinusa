<?php

namespace Tests\Feature;

use App\Livewire\Backups\Index;
use App\Models\User;
use App\Services\BackupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BackupsIndexTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        $roleSuper = Role::firstOrCreate(['name' => 'superadmin']);
        Permission::firstOrCreate(['name' => 'backups:read']);
        Permission::firstOrCreate(['name' => 'backups:create']);
        Permission::firstOrCreate(['name' => 'backups:delete']);

        $roleSuper->givePermissionTo(['backups:read', 'backups:create', 'backups:delete']);

        $this->superAdmin = User::factory()->create([
            'email' => 'super@example.com',
            'password' => bcrypt('secret123'),
        ]);
        $this->superAdmin->assignRole('superadmin');

        $this->regularUser = User::factory()->create([
            'email' => 'user@example.com',
            'password' => bcrypt('secret123'),
        ]);
        $this->regularUser->givePermissionTo('backups:read');
    }

    public function test_page_renders_and_shows_backups_for_authorized_users()
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(Index::class)
            ->assertOk()
            ->assertSet('activeTab', 'monthly')
            ->assertSee('Backup & Tutup Buku', false)
            ->assertSee('Tutup Buku Bulanan (Arsip)')
            ->assertDontSee('Banking-Grade Backup');
    }

    public function test_can_switch_tabs()
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(Index::class)
            ->assertSet('activeTab', 'monthly')
            ->call('switchTab', 'system')
            ->assertSet('activeTab', 'system')
            ->assertSee('Total File Backup Tersimpan');
    }

    public function test_can_create_system_backup_and_delete_it()
    {
        $this->actingAs($this->superAdmin);

        $component = Livewire::test(Index::class)
            ->set('backupType', 'full')
            ->call('createSystemBackup');

        $service = app(BackupService::class);
        $backups = $service->listBackups();
        $this->assertNotEmpty($backups);

        $latestFile = $backups->first()['filename'];

        // Test delete
        $component->call('openDeleteModal', $latestFile)
            ->assertSet('selectedDeleteFile', $latestFile)
            ->call('executeDeleteBackup');

        $afterDelete = $service->listBackups();
        $this->assertFalse($afterDelete->contains('filename', $latestFile));
    }

    public function test_restore_requires_correct_superadmin_password()
    {
        $this->actingAs($this->superAdmin);

        $service = app(BackupService::class);
        $backup = $service->createBackup('database', 'Test User');

        // Wrong password fails
        Livewire::test(Index::class)
            ->call('openRestoreModal', $backup['filename'])
            ->set('restorePassword', 'wrong-pass')
            ->call('executeRestore')
            ->assertHasErrors(['restorePassword']);

        // Correct password succeeds
        Livewire::test(Index::class)
            ->call('openRestoreModal', $backup['filename'])
            ->set('restorePassword', 'secret123')
            ->call('executeRestore')
            ->assertHasNoErrors();

        // Cleanup
        $service->deleteBackup($backup['filename']);
    }

    public function test_can_download_existing_backup_file()
    {
        $this->actingAs($this->superAdmin);

        $service = app(BackupService::class);
        $backup = $service->createBackup('database', 'Download Tester');

        $response = $this->get(route('backups.download', $backup['filename']));
        $response->assertOk();
        $response->assertDownload($backup['filename']);

        // Cleanup
        $service->deleteBackup($backup['filename']);
    }

    public function test_download_prevents_directory_traversal()
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get('/backups/download/../../.env');
        $this->assertTrue(in_array($response->status(), [404, 403]));
    }

    public function test_non_superadmin_cannot_execute_restore()
    {
        $this->actingAs($this->regularUser);

        Livewire::test(Index::class)
            ->call('openRestoreModal', 'some-file.zip')
            ->assertForbidden();
    }

    public function test_artisan_auto_backup_command_uploads_to_google_drive_and_prunes_old_files()
    {
        Storage::fake('google');
        config()->set('backup.google_drive.enabled', true);
        config()->set('backup.retention.days', 14);
        config()->set('backup.retention.min_keep', 1);
        config()->set('filesystems.disks.google.clientId', 'test-id');
        config()->set('filesystems.disks.google.clientSecret', 'test-secret');
        config()->set('filesystems.disks.google.refreshToken', 'test-refresh');

        $tempDir = storage_path('framework/testing/cmd_backups_'.uniqid('', true));
        File::makeDirectory($tempDir, 0755, true);

        try {
            $isolatedService = new class($tempDir) extends BackupService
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
            $this->app->instance(BackupService::class, $isolatedService);

            $expiredFilename = 'backup-db-'.now()->subDays(18)->format('Y-m-d_H-i-s').'.sql';
            File::put($tempDir.'/'.$expiredFilename, '-- old backup');
            Storage::disk('google')->put($expiredFilename, '-- old backup');

            $this->artisan('app:backup --type=database --upload --prune --user="Auto Test"')
                ->assertSuccessful();

            $remainingLocal = $isolatedService->listBackups();
            $this->assertCount(1, $remainingLocal);
            $newFilename = $remainingLocal->first()['filename'];

            Storage::disk('google')->assertExists($newFilename);
            Storage::disk('google')->assertMissing($expiredFilename);
        } finally {
            File::deleteDirectory($tempDir);
        }
    }

    public function test_daily_midnight_backup_schedule_is_registered()
    {
        $events = collect(Schedule::events());
        $backupEvent = $events->first(fn ($event) => str_contains((string) $event->command, 'app:backup'));

        $this->assertNotNull($backupEvent);
        $this->assertSame('0 0 * * *', $backupEvent->expression);
        $this->assertSame('Asia/Jakarta', $backupEvent->timezone);
    }
}
