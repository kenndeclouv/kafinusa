<div x-data="{ tab: @js($activeTab) }">
    {{-- Header Section --}}
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <div>
            <flux:heading size="xl">Backup & Tutup Buku</flux:heading>
            <flux:subheading>Kelola arsip tutup buku bulanan serta cadangan sistem aplikasi (database & media storage).</flux:subheading>
        </div>
        
        <div class="flex flex-wrap items-center gap-2">
            <div x-show="tab === 'system'" @if($activeTab !== 'system') style="display: none;" @endif class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                @if (auth()->user()?->hasRole('superadmin'))
                    <flux:button wire:click="openUploadModal" variant="filled" icon="arrow-up-tray" class="w-full sm:w-auto !rounded-xl">
                        Upload & Restore
                    </flux:button>
                @endif
                @can('backups:create')
                    <flux:button x-on:click="$flux.modal('create-system-backup-modal').show()" variant="primary" icon="plus" class="w-full sm:w-auto !rounded-xl">
                        Buat Backup Baru
                    </flux:button>
                @endcan
            </div>
            <div x-show="tab === 'monthly'" @if($activeTab !== 'monthly') style="display: none;" @endif class="w-full sm:w-auto">
                @can('backups:create')
                    <flux:button x-on:click="$flux.modal('create-backup-modal').show()" variant="primary" icon="lock-closed" class="w-full sm:w-auto !rounded-xl">
                        Tutup Buku Manual
                    </flux:button>
                @endcan
            </div>
        </div>
    </div>

    {{-- Tabs Navigation (instant client-side x-show) --}}
    <div class="mb-6">
        <x-tabs :active="$activeTab" :full="true" class="sm:!inline-flex sm:!w-auto" @tab-change="tab = $event.detail">
            <button type="button" data-tab="monthly" class="x-tabs-btn" @click="select('monthly', $el)">
                <span class="inline-flex items-center justify-center gap-1.5">
                    <flux:icon.archive-box class="w-4 h-4 shrink-0" />
                    <span>Tutup Buku</span>
                </span>
            </button>
            <button type="button" data-tab="system" class="x-tabs-btn" @click="select('system', $el)">
                <span class="inline-flex items-center justify-center gap-1.5">
                    <flux:icon.server-stack class="w-4 h-4 shrink-0" />
                    <span>Backup Sistem</span>
                    <span class="px-1.5 text-[11px] font-semibold rounded-full bg-zinc-200 dark:bg-zinc-700 text-zinc-700 dark:text-zinc-300">
                        {{ count($this->systemBackups) }}
                    </span>
                </span>
            </button>
        </x-tabs>
    </div>

    {{-- TAB 1: BACKUP SISTEM & DATABASE --}}
    <div x-show="tab === 'system'" @if($activeTab !== 'system') style="display: none;" @endif>
        {{-- Stats Overview --}}
        @php($scheduleInfo = $this->backupScheduleSummary)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-4">
                <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total File Backup Tersimpan</div>
                <div class="mt-2 text-2xl font-bold text-zinc-900 dark:text-white flex items-baseline gap-2">
                    {{ count($this->systemBackups) }}
                    <span class="text-xs font-normal text-zinc-500">arsip lokal</span>
                </div>
            </div>
            <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-4">
                <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Cadangan Terakhir</div>
                <div class="mt-2 text-lg font-bold text-zinc-900 dark:text-white truncate">
                    @if (count($this->systemBackups) > 0)
                        {{ $this->systemBackups->first()['created_at']->diffForHumans() }}
                    @else
                        <span class="text-zinc-400 font-normal">Belum pernah dibuat</span>
                    @endif
                </div>
            </div>
            <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-4">
                <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Jadwal Auto Backup</div>
                <div class="mt-2 text-sm font-semibold {{ $scheduleInfo['enabled'] ? 'text-indigo-600 dark:text-indigo-400' : 'text-zinc-500' }} flex items-center gap-1.5">
                    <flux:icon.clock class="w-4 h-4 shrink-0" />
                    <span>
                        {{ $scheduleInfo['enabled'] ? "{$scheduleInfo['time']} • Hapus > {$scheduleInfo['retention_days']} hari" : 'Jadwal Nonaktif' }}
                    </span>
                </div>
            </div>
            <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-4">
                <div class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Sinkronisasi Google Drive</div>
                <div class="mt-2 text-sm font-semibold {{ $this->googleDriveConfigured ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }} flex items-center gap-1.5">
                    <flux:icon.cloud-arrow-up class="w-4 h-4 shrink-0" />
                    <span>
                        {{ $this->googleDriveConfigured ? "Aktif (Folder: {$scheduleInfo['folder']})" : 'Belum Dikonfigurasi (.env)' }}
                    </span>
                </div>
            </div>
        </div>

        {{-- Table Backup List --}}
        <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
            <div class="overflow-x-auto">
                <flux:table class="[&_th:first-child]:!ps-6 [&_td:first-child]:!ps-6 [&_th:last-child]:!pe-6 [&_td:last-child]:!pe-6">
                    <flux:table.columns>
                        <flux:table.column>File Backup</flux:table.column>
                        <flux:table.column>Tipe</flux:table.column>
                        <flux:table.column>Ukuran</flux:table.column>
                        <flux:table.column>Waktu Dibuat</flux:table.column>
                        <flux:table.column>Oleh</flux:table.column>
                        <flux:table.column class="text-right">Aksi</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($this->systemBackups as $backup)
                            <flux:table.row :key="$backup['filename']">
                                <flux:table.cell>
                                    <div class="flex items-center gap-3">
                                        <div class="p-2 rounded-xl {{ $backup['type'] === 'full' ? 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' }}">
                                            @if ($backup['type'] === 'full')
                                                <flux:icon.archive-box-arrow-down class="w-5 h-5" />
                                            @else
                                                <flux:icon.server-stack class="w-5 h-5" />
                                            @endif
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="font-medium text-zinc-900 dark:text-white">{{ $backup['filename'] }}</span>
                                            <span class="text-xs text-zinc-500">
                                                {{ $backup['type'] === 'full' ? 'Database SQL + Media File Storage' : 'Database SQL Dump Sahaja' }}
                                            </span>
                                        </div>
                                    </div>
                                </flux:table.cell>

                                <flux:table.cell>
                                    @if ($backup['type'] === 'full')
                                        <flux:badge size="sm" color="indigo">Entire App (.zip)</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="emerald">Database (.sql)</flux:badge>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="font-mono text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                                        {{ $backup['size_formatted'] }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <div class="flex flex-col">
                                        <span class="text-sm font-medium text-zinc-900 dark:text-white">
                                            {{ $backup['created_at']->format('d M Y H:i:s') }}
                                        </span>
                                        <span class="text-xs text-zinc-500">
                                            {{ $backup['created_at']->diffForHumans() }}
                                        </span>
                                    </div>
                                </flux:table.cell>

                                <flux:table.cell>
                                    <span class="text-xs text-zinc-600 dark:text-zinc-400 font-medium">
                                        {{ $backup['creator'] }}
                                    </span>
                                </flux:table.cell>

                                <flux:table.cell class="text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if ($this->googleDriveConfigured)
                                            @can('backups:create')
                                                <flux:button wire:click="uploadBackupToDrive('{{ $backup['filename'] }}')" wire:loading.attr="disabled" size="sm" variant="ghost" icon="cloud-arrow-up" title="Upload ke Google Drive" />
                                            @endcan
                                        @endif

                                        <flux:button href="{{ route('backups.download', $backup['filename']) }}" size="sm" variant="filled" icon="arrow-down-tray">
                                            Unduh
                                        </flux:button>

                                        @if (auth()->user()?->hasRole('superadmin'))
                                            <flux:button wire:click="openRestoreModal('{{ $backup['filename'] }}')" size="sm" variant="danger" icon="arrow-path">
                                                Restore
                                            </flux:button>
                                        @endif

                                        @can('backups:delete')
                                            <flux:button wire:click="openDeleteModal('{{ $backup['filename'] }}')" size="sm" variant="ghost" icon="trash" class="text-zinc-400 hover:text-red-500" />
                                        @endcan
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="6" class="py-12">
                                    <div class="flex flex-col items-center justify-center text-center">
                                        <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-3 mb-4">
                                            <flux:icon.server-stack class="w-6 h-6 text-zinc-400" />
                                        </div>
                                        <flux:heading size="lg">Belum Ada Cadangan Tersimpan</flux:heading>
                                        <flux:text class="mt-1 text-sm text-zinc-500 max-w-md">
                                            Buat cadangan pertama untuk memproteksi database dan seluruh berkas file aplikasi Anda.
                                        </flux:text>
                                        @can('backups:create')
                                            <flux:button x-on:click="$flux.modal('create-system-backup-modal').show()" variant="primary" icon="plus" class="mt-4 !rounded-xl">
                                                Buat Cadangan Sekarang
                                            </flux:button>
                                        @endcan
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>
        </div>
    </div>

    {{-- TAB 2: TUTUP BUKU BULANAN (ARSIP) --}}
    <div x-show="tab === 'monthly'" @if($activeTab !== 'monthly') style="display: none;" @endif>
        <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
            <div class="overflow-x-auto">
                <flux:table class="[&_th:first-child]:!ps-6 [&_td:first-child]:!ps-6 [&_th:last-child]:!pe-6 [&_td:last-child]:!pe-6">
                    <flux:table.columns>
                        <flux:table.column>Bulan</flux:table.column>
                        <flux:table.column>Tanggal Ditutup</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column class="text-right">Aksi</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($this->backups as $backup)
                            <flux:table.row :key="$backup->id">
                                <flux:table.cell>
                                    <span class="font-medium text-zinc-900 dark:text-white">
                                        {{ \Carbon\Carbon::parse($backup->month . '-01')->translatedFormat('F Y') }}
                                    </span>
                                </flux:table.cell>
                                <flux:table.cell>
                                    {{ $backup->locked_at ? $backup->locked_at->format('d M Y H:i') : '-' }}
                                </flux:table.cell>
                                <flux:table.cell>
                                    @if ($backup->locked_at)
                                        <flux:badge size="sm" color="amber">Terkunci</flux:badge>
                                    @else
                                        <flux:badge size="sm" color="zinc">Draft</flux:badge>
                                    @endif
                                </flux:table.cell>

                                <flux:table.cell class="text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button href="{{ route('backups.show', $backup->month) }}" wire:navigate size="sm" variant="filled" icon="archive-box">
                                            Lihat Arsip
                                        </flux:button>
                                        
                                        @can('backups:delete')
                                            <x-delete-modal id="delete-backup-{{ $backup->id }}"
                                                action="deleteBackup({{ $backup->id }})" requireSlide="true"
                                                title="Buka Kunci Bulan Ini?"
                                                description="Membuka kunci ini akan mengizinkan modifikasi data Buku Order pada bulan tersebut.">
                                                <flux:button variant="danger" size="sm" icon="lock-open">Buka Kunci</flux:button>
                                            </x-delete-modal>
                                        @endcan
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="4" class="py-12">
                                    <div class="flex flex-col items-center justify-center text-center">
                                        <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-3 mb-4">
                                            <flux:icon.lock-open class="w-6 h-6 text-zinc-500 dark:text-zinc-400" />
                                        </div>
                                        <flux:heading size="lg">Belum Ada Bulan yang Ditutup</flux:heading>
                                        <flux:text class="mt-2 text-sm text-zinc-500 dark:text-zinc-400">
                                            Sistem otomatis menutup bulan lalu pada tanggal 3 setiap bulannya.
                                        </flux:text>
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>

            @if ($this->backups->total() > 0)
                <flux:pagination :paginator="$this->backups" class="p-4" />
            @endif
        </div>
    </div>

    {{-- MODAL 1: BUAT BACKUP SISTEM BARU --}}
    <flux:modal :closable="false" scroll="body" name="create-system-backup-modal" class="md:max-w-lg !rounded-3xl">
        <form wire:submit="createSystemBackup">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                    <flux:icon.archive-box-arrow-down class="w-5 h-5" />
                </div>
                <div>
                    <flux:heading size="lg">Buat Cadangan Sistem</flux:heading>
                    <flux:subheading>Pilih jenis cadangan yang ingin Anda buat.</flux:subheading>
                </div>
            </div>

            <div class="space-y-3 my-6">
                {{-- Option 1: Full App Backup --}}
                <label class="flex items-start gap-3 p-4 rounded-2xl border transition-all cursor-pointer {{ $backupType === 'full' ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/20 ring-1 ring-indigo-500' : 'border-zinc-200 dark:border-white/10 hover:bg-zinc-50 dark:hover:bg-white/5' }}">
                    <input type="radio" wire:model.live="backupType" value="full" class="mt-1 text-indigo-600 focus:ring-indigo-500" />
                    <div class="flex-1">
                        <div class="flex items-center gap-2 font-semibold text-zinc-900 dark:text-white">
                            <span>Seluruh Aplikasi (Entire App .zip)</span>
                            <flux:badge size="sm" color="indigo">Direkomendasikan</flux:badge>
                        </div>
                        <p class="text-xs text-zinc-500 mt-1 leading-relaxed">
                            Mencakup seluruh struktur & isi database MySQL beserta seluruh file yang di-upload (gambar barang, foto profil, dan dokumen) yang dibungkus rapi dalam 1 file .zip.
                        </p>
                    </div>
                </label>

                {{-- Option 2: Database Only --}}
                <label class="flex items-start gap-3 p-4 rounded-2xl border transition-all cursor-pointer {{ $backupType === 'database' ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/20 ring-1 ring-emerald-500' : 'border-zinc-200 dark:border-white/10 hover:bg-zinc-50 dark:hover:bg-white/5' }}">
                    <input type="radio" wire:model.live="backupType" value="database" class="mt-1 text-emerald-600 focus:ring-emerald-500" />
                    <div class="flex-1">
                        <div class="font-semibold text-zinc-900 dark:text-white">
                            Database Saja (.sql)
                        </div>
                        <p class="text-xs text-zinc-500 mt-1 leading-relaxed">
                            Hanya mengekspor seluruh tabel dan data MySQL ke file .sql murni. Proses lebih cepat dan ukuran file lebih ringkas.
                        </p>
                    </div>
                </label>

                @if ($this->googleDriveConfigured)
                    <div class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-zinc-200 dark:border-white/10 bg-zinc-50/70 dark:bg-white/[0.03]">
                        <div>
                            <div class="text-sm font-semibold text-zinc-900 dark:text-white">Upload otomatis ke Google Drive</div>
                            <div class="text-xs text-zinc-500">Langsung kirim salinan ke folder Google Drive setelah selesai.</div>
                        </div>
                        <x-switch wire:model="uploadToGoogleDrive" />
                    </div>
                @endif
            </div>

            <div class="mt-6 flex flex-col gap-2">
                <flux:button type="submit" variant="primary" class="!rounded-full w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="createSystemBackup">Mulai Buat Backup</span>
                    <span wire:loading wire:target="createSystemBackup" class="inline-flex items-center gap-2">
                        <flux:icon.arrow-path class="w-4 h-4 animate-spin" />
                        <span>Sedang Memproses Backup...</span>
                    </span>
                </flux:button>
                <flux:button x-on:click="$flux.modal('create-system-backup-modal').close()" variant="outline" class="!rounded-full w-full">
                    Batal
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL 2: KONFIRMASI RESTORE BACKUP DARI SERVER --}}
    <flux:modal :closable="false" scroll="body" name="confirm-restore-modal" class="md:max-w-lg !rounded-3xl">
        <form wire:submit="executeRestore">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-2xl bg-red-500/10 text-red-600 dark:text-red-400 flex items-center justify-center">
                    <flux:icon.exclamation-triangle class="w-5 h-5" />
                </div>
                <div>
                    <flux:heading size="lg" class="text-red-600 dark:text-red-400">Konfirmasi Pemulihan (Restore)</flux:heading>
                    <flux:subheading>Tindakan ini akan menimpa data yang sedang berjalan.</flux:subheading>
                </div>
            </div>

            <div class="rounded-2xl bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-900/40 p-4 mb-4">
                <p class="text-xs text-red-800 dark:text-red-200 leading-relaxed font-medium">
                    ⚠️ <strong>PERHATIAN:</strong> Memulihkan backup akan menggantikan data database dan file saat ini dengan data yang ada pada cadangan terpilih.
                </p>
                <div class="mt-2 text-xs text-red-700 dark:text-red-300 font-mono">
                    File: {{ $selectedRestoreFile }}
                </div>
            </div>

            <div class="space-y-4">
                <div>
                    <flux:field>
                        <flux:label>Password Super Admin</flux:label>
                        <flux:input wire:model="restorePassword" type="password" viewable placeholder="Masukkan password akun Anda" />
                        <flux:error name="restorePassword" />
                    </flux:field>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-2">
                <flux:button type="submit" variant="danger" class="!rounded-full w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="executeRestore">Ya, Pulihkan Sekarang</span>
                    <span wire:loading wire:target="executeRestore" class="inline-flex items-center gap-2">
                        <flux:icon.arrow-path class="w-4 h-4 animate-spin" />
                        <span>Sedang Memulihkan Sistem...</span>
                    </span>
                </flux:button>
                <flux:button x-on:click="$flux.modal('confirm-restore-modal').close()" variant="outline" class="!rounded-full w-full">
                    Batal
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL 3: UPLOAD & RESTORE DARI PC --}}
    <flux:modal :closable="false" scroll="body" name="upload-restore-modal" class="md:max-w-lg !rounded-3xl">
        <form wire:submit="executeUploadRestore">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <flux:icon.arrow-up-tray class="w-5 h-5" />
                </div>
                <div>
                    <flux:heading size="lg">Upload File & Pulihkan</flux:heading>
                    <flux:subheading>Unggah file cadangan (.zip atau .sql) dari komputer Anda.</flux:subheading>
                </div>
            </div>

            <div class="space-y-4 my-4">
                <div>
                    <flux:field>
                        <flux:label>File Cadangan (.zip atau .sql, Maks. 500MB)</flux:label>
                        <input type="file" wire:model="uploadedBackup" accept=".zip,.sql" class="w-full text-sm text-zinc-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-zinc-100 dark:file:bg-zinc-800 file:text-zinc-700 dark:file:text-zinc-200 hover:file:bg-zinc-200 cursor-pointer" />
                        <flux:error name="uploadedBackup" />
                    </flux:field>
                </div>

                <div>
                    <flux:field>
                        <flux:label>Password Super Admin</flux:label>
                        <flux:input wire:model="uploadRestorePassword" type="password" viewable placeholder="Masukkan password Anda" />
                        <flux:error name="uploadRestorePassword" />
                    </flux:field>
                </div>
            </div>

            <div class="mt-6 flex flex-col gap-2">
                <flux:button type="submit" variant="danger" class="!rounded-full w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="executeUploadRestore">Unggah & Pulihkan Sistem</span>
                    <span wire:loading wire:target="executeUploadRestore" class="inline-flex items-center gap-2">
                        <flux:icon.arrow-path class="w-4 h-4 animate-spin" />
                        <span>Mengunggah & Memulihkan...</span>
                    </span>
                </flux:button>
                <flux:button x-on:click="$flux.modal('upload-restore-modal').close()" variant="outline" class="!rounded-full w-full">
                    Batal
                </flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- MODAL 4: KONFIRMASI HAPUS BACKUP --}}
    <flux:modal :closable="false" scroll="body" name="confirm-delete-backup-modal" class="md:max-w-md !rounded-3xl">
        <div class="text-center">
            <div class="mx-auto w-12 h-12 rounded-full bg-red-100 dark:bg-red-950/30 text-red-600 flex items-center justify-center mb-4">
                <flux:icon.trash class="w-6 h-6" />
            </div>
            <flux:heading size="lg">Hapus File Cadangan?</flux:heading>
            <flux:subheading class="mt-2">
                File <span class="font-mono font-medium text-zinc-900 dark:text-white">{{ $selectedDeleteFile }}</span> akan dihapus dari server secara permanen.
            </flux:subheading>
        </div>

        <div class="mt-6 flex flex-col gap-2">
            <flux:button wire:click="executeDeleteBackup" variant="danger" class="!rounded-full w-full">
                Hapus Sekarang
            </flux:button>
            <flux:button x-on:click="$flux.modal('confirm-delete-backup-modal').close()" variant="outline" class="!rounded-full w-full">
                Batal
            </flux:button>
        </div>
    </flux:modal>

    {{-- MODAL 5: TUTUP BUKU MANUAL (LEGACY MONTHLY LOCK) --}}
    <flux:modal :closable="false" scroll="body" name="create-backup-modal" class="md:max-w-xl !rounded-3xl">
        <form wire:submit="lockMonth">
            <flux:heading>Tutup Buku Manual</flux:heading>
            <flux:description>
                Sistem mengunci bulan lalu secara otomatis pada tanggal 3 (setelah proses muat & retur tanggal 1-2 selesai), namun Anda bisa mengunci bulan secara manual di sini.
            </flux:description>

            <div class="mt-6 space-y-6">
                <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col relative overflow-hidden">
                    <label class="flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                        <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                            Bulan (YYYY-MM)
                        </span>
                        <div class="flex-1">
                            <x-date-picker wire:model="monthToLock" type="month" variant="ios" :clearable="false" class="w-full" />
                        </div>
                    </label>
                </div>
                @error('monthToLock')
                    <div class="px-4 py-1 text-sm text-red-500">{{ $message }}</div>
                @enderror
            </div>

            <div class="mt-8 flex flex-col gap-2">
                <flux:button type="submit" variant="primary" class="!rounded-full">Kunci Sekarang</flux:button>
                <flux:button x-on:click="$flux.modal('create-backup-modal').close()" variant="outline" class="!rounded-full">Batal</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
