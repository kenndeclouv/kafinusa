<div>
    <div class="flex items-center justify-between mb-6">
        <div>
            <flux:heading size="xl">System Monitor</flux:heading>
            <flux:subheading>Real-time resource utilization</flux:subheading>
        </div>
        <flux:button wire:click="$refresh" icon="arrow-path" size="sm">Refresh</flux:button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6" wire:poll.3s>
        {{-- CPU --}}
        <flux:card class="flex flex-col gap-4">
            <div class="flex justify-between items-start">
                <div class="bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400 p-3 rounded-xl">
                    <flux:icon.cpu-chip class="w-6 h-6" />
                </div>
                <flux:badge color="{{ $this->metrics['cpu']['status'] }}" size="sm">
                    {{ $this->metrics['cpu']['percentage'] }}%
                </flux:badge>
            </div>
            <div>
                <flux:heading size="lg">CPU Usage</flux:heading>
                <flux:text class="mt-1 text-xs">{{ $this->metrics['cpu']['model'] }}</flux:text>
            </div>
            <div class="mt-2 h-2 w-full bg-zinc-100 dark:bg-zinc-800 rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500 ease-out {{ $this->metrics['cpu']['status'] === 'danger' ? 'bg-red-500' : ($this->metrics['cpu']['status'] === 'warning' ? 'bg-amber-500' : 'bg-blue-500') }}" style="width: {{ $this->metrics['cpu']['percentage'] }}%"></div>
            </div>
        </flux:card>

        {{-- Memory --}}
        <flux:card class="flex flex-col gap-4">
            <div class="flex justify-between items-start">
                <div class="bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 p-3 rounded-xl">
                    <flux:icon.server class="w-6 h-6" />
                </div>
                <flux:badge color="{{ $this->metrics['memory']['status'] }}" size="sm">
                    {{ $this->metrics['memory']['percentage'] }}%
                </flux:badge>
            </div>
            <div>
                <flux:heading size="lg">Memory (RAM)</flux:heading>
                <flux:text class="mt-1 text-xs truncate" title="{{ $this->metrics['memory']['model'] }}">{{ $this->metrics['memory']['model'] }} &middot; {{ $this->metrics['memory']['formatted_used'] }} / {{ $this->metrics['memory']['formatted_total'] }}</flux:text>
            </div>
            <div class="mt-2 h-2 w-full bg-zinc-100 dark:bg-zinc-800 rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500 ease-out {{ $this->metrics['memory']['status'] === 'danger' ? 'bg-red-500' : ($this->metrics['memory']['status'] === 'warning' ? 'bg-amber-500' : 'bg-indigo-500') }}" style="width: {{ $this->metrics['memory']['percentage'] }}%"></div>
            </div>
        </flux:card>

        {{-- Disk --}}
        <flux:card class="flex flex-col gap-4">
            <div class="flex justify-between items-start">
                <div class="bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 p-3 rounded-xl">
                    <flux:icon.hard-drive class="w-6 h-6" />
                </div>
                <flux:badge color="{{ $this->metrics['disk']['status'] }}" size="sm">
                    {{ $this->metrics['disk']['percentage'] }}%
                </flux:badge>
            </div>
            <div>
                <flux:heading size="lg">Disk Space</flux:heading>
                <flux:text class="mt-1 text-xs truncate" title="{{ $this->metrics['disk']['model'] }}">{{ $this->metrics['disk']['model'] }} &middot; {{ $this->metrics['disk']['formatted_used'] }} / {{ $this->metrics['disk']['formatted_total'] }}</flux:text>
            </div>
            <div class="mt-2 h-2 w-full bg-zinc-100 dark:bg-zinc-800 rounded-full overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500 ease-out {{ $this->metrics['disk']['status'] === 'danger' ? 'bg-red-500' : ($this->metrics['disk']['status'] === 'warning' ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $this->metrics['disk']['percentage'] }}%"></div>
            </div>
        </flux:card>
    </div>

    <div class="mt-6">
        <flux:card>
            <div class="flex flex-col lg:flex-row lg:items-center justify-between mb-6 pb-6 border-b border-zinc-200 dark:border-white/10 gap-4">
                <div>
                    <flux:heading size="lg">System Configuration & Status</flux:heading>
                    <flux:subheading>Detailed information about the application and database environment.</flux:subheading>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @can('logs.view')
                        <flux:button href="{{ route('logs.index') }}" wire:navigate size="sm" variant="filled" icon="document-text">
                            Logs Viewer
                        </flux:button>
                    @endcan
                    <flux:button wire:click="optimizeCache" wire:loading.attr="disabled" size="sm" variant="outline" icon="bolt">
                        Optimize Cache
                    </flux:button>
                    <flux:button wire:click="clearCache" wire:loading.attr="disabled" size="sm" variant="outline" icon="trash">
                        Bersihkan Cache
                    </flux:button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-x-12 gap-y-8">
                <!-- App Status List -->
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <div class="p-2 rounded-lg bg-violet-50 dark:bg-violet-500/10 text-violet-600 dark:text-violet-400">
                            <flux:icon.command-line class="w-4 h-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Application</h3>
                    </div>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Environment</span>
                            <flux:badge color="{{ $this->metrics['app_status']['debug_mode'] ? 'amber' : 'green' }}" size="sm">{{ $this->metrics['app_status']['environment'] }}</flux:badge>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">PHP Version</span>
                            <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $this->metrics['app_status']['php_version'] }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Laravel Version</span>
                            <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $this->metrics['app_status']['laravel_version'] }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Server Uptime</span>
                            <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $this->metrics['app_status']['uptime'] }}</span>
                        </div>
                    </div>
                </div>

                <!-- Database List -->
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <div class="p-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400">
                            <flux:icon.circle-stack class="w-4 h-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Database</h3>
                    </div>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Status</span>
                            <flux:badge color="{{ $this->metrics['database']['status'] === 'success' ? 'green' : 'red' }}" size="sm">{{ $this->metrics['database']['status'] === 'success' ? 'Connected' : 'Error' }}</flux:badge>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Driver</span>
                            <span class="font-medium text-zinc-900 dark:text-zinc-100 uppercase">{{ $this->metrics['database']['driver'] }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Database Name</span>
                            <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $this->metrics['database']['database'] }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Total Size</span>
                            <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $this->metrics['database']['size'] }}</span>
                        </div>
                    </div>
                </div>

                <!-- Cache & Session List -->
                <div>
                    <div class="flex items-center gap-2 mb-4">
                        <div class="p-2 rounded-lg bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400">
                            <flux:icon.bolt class="w-4 h-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Cache & Session</h3>
                    </div>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Cache Driver</span>
                            <flux:badge color="zinc" size="sm">{{ strtoupper($this->metrics['cache_session']['cache_driver']) }}</flux:badge>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Session Driver</span>
                            <span class="font-medium text-zinc-900 dark:text-zinc-100 uppercase">{{ $this->metrics['cache_session']['session_driver'] }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-zinc-500 dark:text-zinc-400">Active Sessions</span>
                            <span class="font-medium text-zinc-900 dark:text-zinc-100">{{ $this->metrics['cache_session']['active_sessions'] }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </flux:card>
    </div>

    @php $det = $this->details; @endphp
    <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Top Database Tables -->
        <flux:card>
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2">
                    <div class="p-2 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
                        <flux:icon.table-cells class="w-4 h-4" />
                    </div>
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Top Tabel Database Terbesar</h3>
                </div>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">Total: {{ $this->metrics['database']['size'] }}</span>
            </div>
            <div class="divide-y divide-zinc-200/70 dark:divide-white/5 text-sm">
                @forelse ($det['top_tables'] as $tbl)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-mono text-xs font-semibold text-zinc-900 dark:text-zinc-100 truncate">{{ $tbl['name'] }}</div>
                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400">~{{ number_format($tbl['rows'], 0, ',', '.') }} baris</div>
                        </div>
                        <flux:badge color="zinc" size="sm" class="font-mono shrink-0">{{ number_format($tbl['size_mb'], 2, ',', '.') }} MB</flux:badge>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-zinc-500">Tidak ada data tabel.</div>
                @endforelse
            </div>
        </flux:card>

        <div class="space-y-6">
            <!-- Storage & Folders -->
            <flux:card>
                <div class="flex items-center gap-2 mb-4">
                    <div class="p-2 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <flux:icon.folder class="w-4 h-4" />
                    </div>
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Ukuran Storage &amp; Folder</h3>
                </div>
                <div class="space-y-3 text-sm">
                    @foreach ($det['storage'] as $st)
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-zinc-700 dark:text-zinc-300 truncate">{{ $st['label'] }}</div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $st['count'] }} file</div>
                            </div>
                            <span class="font-mono font-semibold text-zinc-900 dark:text-white shrink-0">{{ $st['size'] }}</span>
                        </div>
                    @endforeach
                </div>
            </flux:card>

            <!-- Queue & Backup Status -->
            <flux:card>
                <div class="flex items-center gap-2 mb-4">
                    <div class="p-2 rounded-lg bg-sky-50 dark:bg-sky-500/10 text-sky-600 dark:text-sky-400">
                        <flux:icon.clock class="w-4 h-4" />
                    </div>
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Antrean &amp; Backup Terakhir</h3>
                </div>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between items-center">
                        <span class="text-zinc-500 dark:text-zinc-400">Pending Jobs</span>
                        <flux:badge color="zinc" size="sm">{{ $det['queue']['pending'] ?? '-' }}</flux:badge>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-zinc-500 dark:text-zinc-400">Failed Jobs</span>
                        <flux:badge color="{{ ($det['queue']['failed'] ?? 0) > 0 ? 'red' : 'green' }}" size="sm">{{ $det['queue']['failed'] ?? '-' }}</flux:badge>
                    </div>
                    <div class="flex justify-between items-start gap-3">
                        <span class="text-zinc-500 dark:text-zinc-400 shrink-0">Backup Lokal Terakhir</span>
                        @if ($det['queue']['last_backup'])
                            <div class="text-right min-w-0">
                                <div class="font-medium text-zinc-900 dark:text-zinc-100 text-xs truncate">{{ $det['queue']['last_backup']['time'] }}</div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">{{ $det['queue']['last_backup']['size'] }}</div>
                            </div>
                        @else
                            <span class="text-xs text-zinc-400">Belum ada file lokal</span>
                        @endif
                    </div>
                </div>
            </flux:card>

            <!-- PHP Limits (php.ini) -->
            <flux:card>
                <div class="flex items-center gap-2 mb-4">
                    <div class="p-2 rounded-lg bg-orange-50 dark:bg-orange-500/10 text-orange-600 dark:text-orange-400">
                        <flux:icon.adjustments-horizontal class="w-4 h-4" />
                    </div>
                    <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Limit PHP (php.ini)</h3>
                </div>
                <div class="grid grid-cols-2 gap-3 text-sm">
                    @foreach ($det['php_limits'] as $k => $v)
                        <div class="p-2.5 rounded-xl bg-zinc-50 dark:bg-white/5 border border-zinc-200/70 dark:border-white/5">
                            <div class="text-[10px] font-mono text-zinc-500 dark:text-zinc-400 truncate">{{ $k }}</div>
                            <div class="text-sm font-bold text-zinc-900 dark:text-white mt-0.5 font-mono">{{ $v }}</div>
                        </div>
                    @endforeach
                </div>
            </flux:card>
        </div>
    </div>
</div>
