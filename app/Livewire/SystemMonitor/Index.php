<?php

namespace App\Livewire\SystemMonitor;

use App\Services\SystemMonitorService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public function mount()
    {
        \Illuminate\Support\Facades\Gate::authorize('system_monitor.view');
    }

    #[Computed]
    public function metrics()
    {
        $service = new SystemMonitorService();
        return $service->getSystemMetrics();
    }

    #[Computed]
    public function details(): array
    {
        // 1. Top 8 Database Tables
        $topTables = [];
        try {
            $dbName = DB::getDatabaseName();
            if (DB::getDriverName() === 'mysql' && $dbName) {
                $topTables = DB::table('information_schema.TABLES')
                    ->where('TABLE_SCHEMA', $dbName)
                    ->selectRaw('TABLE_NAME as name, TABLE_ROWS as rows_count, ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) as size_mb')
                    ->orderByRaw('(DATA_LENGTH + INDEX_LENGTH) DESC')
                    ->limit(8)
                    ->get()
                    ->map(fn ($r) => [
                        'name' => $r->name,
                        'rows' => (int) ($r->rows_count ?? 0),
                        'size_mb' => (float) ($r->size_mb ?? 0),
                    ])
                    ->all();
            }
        } catch (\Throwable $e) {
            $topTables = [];
        }

        // 2. Folder Sizes & File Counts
        $folders = [
            'Logs (storage/logs)' => storage_path('logs'),
            'Backups (storage/app/backups)' => storage_path('app/backups'),
            'Uploads (storage/app/public)' => storage_path('app/public'),
        ];
        $storageStats = [];
        foreach ($folders as $label => $path) {
            $bytes = 0;
            $count = 0;
            if (File::isDirectory($path)) {
                try {
                    foreach (File::allFiles($path) as $file) {
                        $bytes += $file->getSize();
                        $count++;
                    }
                } catch (\Throwable $e) {
                    // ignore unreadable files
                }
            }
            $storageStats[] = [
                'label' => $label,
                'count' => $count,
                'size' => $this->formatBytes($bytes),
            ];
        }

        // 3. Queue & Latest Backup
        $pendingJobs = Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : null;
        $failedJobs = Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : null;

        $lastBackup = null;
        $backupPaths = [storage_path('app/backups'), storage_path('app/private/Laravel')];
        $latestTs = 0;
        foreach ($backupPaths as $bp) {
            if (!File::isDirectory($bp)) {
                continue;
            }
            try {
                foreach (File::allFiles($bp) as $f) {
                    if ($f->getMTime() > $latestTs) {
                        $latestTs = $f->getMTime();
                        $lastBackup = [
                            'name' => $f->getFilename(),
                            'size' => $this->formatBytes($f->getSize()),
                            'time' => \Carbon\Carbon::createFromTimestamp($latestTs)->diffForHumans(),
                        ];
                    }
                }
            } catch (\Throwable $e) {
                // ignore
            }
        }

        // 4. PHP Limits (php.ini)
        $phpLimits = [
            'upload_max_filesize' => ini_get('upload_max_filesize') ?: '-',
            'post_max_size' => ini_get('post_max_size') ?: '-',
            'memory_limit' => ini_get('memory_limit') ?: '-',
            'max_execution_time' => (ini_get('max_execution_time') ?: '-') . 's',
        ];

        return [
            'top_tables' => $topTables,
            'storage' => $storageStats,
            'queue' => [
                'pending' => $pendingJobs,
                'failed' => $failedJobs,
                'last_backup' => $lastBackup,
            ],
            'php_limits' => $phpLimits,
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
        if ($bytes < 1073741824) return round($bytes / 1048576, 2) . ' MB';
        return round($bytes / 1073741824, 2) . ' GB';
    }

    public function clearCache()
    {
        \Illuminate\Support\Facades\Gate::authorize('system_monitor.view');
        try {
            Artisan::call('optimize:clear');
            \Flux::toast(heading: 'Berhasil', text: 'Semua cache (application, route, config, view) telah dibersihkan.', variant: 'success');
        } catch (\Throwable $e) {
            \Flux::toast(heading: 'Error', text: 'Gagal membersihkan cache: ' . $e->getMessage(), variant: 'danger');
        }
    }

    public function optimizeCache()
    {
        \Illuminate\Support\Facades\Gate::authorize('system_monitor.view');
        try {
            Artisan::call('optimize');
            \Flux::toast(heading: 'Berhasil', text: 'Cache production (config, route, view, event) telah dioptimalkan.', variant: 'success');
        } catch (\Throwable $e) {
            \Flux::toast(heading: 'Error', text: 'Gagal mengoptimalkan cache: ' . $e->getMessage(), variant: 'danger');
        }
    }

    public function render()
    {
        return view('livewire.system-monitor.index')
            ->title('System Monitor');
    }
}
