<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Services\BackupService;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Livewire\Livewire;
use App\Livewire\Backups\Index;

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
            ->assertSee('Cadangkan seluruh sistem aplikasi')
            ->assertSee('Total File Backup Tersimpan');
    }

    public function test_can_switch_tabs()
    {
        $this->actingAs($this->superAdmin);

        Livewire::test(Index::class)
            ->assertSet('activeTab', 'system')
            ->call('switchTab', 'monthly')
            ->assertSet('activeTab', 'monthly')
            ->assertSee('Tutup Buku Bulanan (Arsip)');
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
}
