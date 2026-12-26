<div class="space-y-5">
    <!-- Header (hidden on print) -->
    <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Absensi Karyawan</flux:heading>
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Pantau kehadiran harian (GPS + jam presisi detik), absenkan manual, dan rekap bulanan.
            </flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @can('attendances:self')
                <flux:button href="{{ route('attendances.me') }}" wire:navigate variant="primary" icon="finger-print">
                    Absen Saya
                </flux:button>
            @endcan
        </div>
    </div>

    <!-- Tabs: Harian vs Rekap Bulanan -->
    @can('attendances:recap')
        <div class="no-print">
            <x-tabs :active="$activeTab" @tab-change="$wire.set('activeTab', $event.detail)">
                <button type="button" class="x-tabs-btn" data-tab="daily" @click="select('daily', $el)">
                    Harian
                </button>
                <button type="button" class="x-tabs-btn" data-tab="recap" @click="select('recap', $el)">
                    Rekap Bulanan (Excel)
                </button>
            </x-tabs>
        </div>
    @endcan

    @if ($activeTab === 'daily')
        <!-- Filter Bar Harian (iOS Style Connected List) -->
        <div class="no-print bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col lg:flex-row relative overflow-hidden">
            <label class="flex-1 flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                <flux:icon.magnifying-glass class="w-4 h-4 text-zinc-400 mr-2.5 shrink-0" />
                <input wire:model.live.debounce.300ms="search" type="text"
                    placeholder="Cari nama karyawan atau posisi..."
                    class="w-full bg-transparent border-none outline-none focus:ring-0 text-[15px] text-zinc-900 dark:text-white placeholder-zinc-400 px-0 py-2" />
                <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10 lg:hidden"></div>
                <div class="hidden lg:block absolute right-0 top-3 bottom-3 w-px bg-zinc-200 dark:bg-white/10"></div>
            </label>

            <label class="w-full lg:w-56 shrink-0 flex flex-row items-center px-4 py-1.5 relative">
                <span class="text-[14px] font-medium text-zinc-500 dark:text-zinc-400 shrink-0 mr-2 select-none">Tanggal</span>
                <div class="flex-1 min-w-0">
                    <x-date-picker type="date" wire:model.live="selectedDate" variant="ios" :clearable="false" />
                </div>
                <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10 lg:hidden"></div>
                <div class="hidden lg:block absolute right-0 top-3 bottom-3 w-px bg-zinc-200 dark:bg-white/10"></div>
            </label>

            <label class="w-full lg:w-48 shrink-0 flex flex-row items-center px-4 py-1.5 relative">
                <span class="text-[14px] font-medium text-zinc-500 dark:text-zinc-400 shrink-0 mr-2 select-none">Status</span>
                <div class="flex-1 min-w-0">
                    <x-searchable-select wire:model.live="statusFilter"
                        :options="['all' => 'Semua', 'hadir' => 'Hadir', 'telat' => 'Telat', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa', 'libur' => 'Libur', 'belum' => 'Belum Absen']"
                        variant="ios" />
                </div>
            </label>
        </div>

        <!-- Ringkasan Harian -->
        @php $sum = $this->dailySummary; @endphp
        <div class="no-print grid grid-cols-3 sm:grid-cols-7 gap-2.5">
            @foreach ([
                ['label' => 'Hadir', 'val' => $sum['hadir'], 'color' => 'text-emerald-600 dark:text-emerald-400'],
                ['label' => 'Telat', 'val' => $sum['telat'], 'color' => 'text-amber-600 dark:text-amber-400'],
                ['label' => 'Izin', 'val' => $sum['izin'], 'color' => 'text-sky-600 dark:text-sky-400'],
                ['label' => 'Sakit', 'val' => $sum['sakit'], 'color' => 'text-purple-600 dark:text-purple-400'],
                ['label' => 'Alpa', 'val' => $sum['alpa'], 'color' => 'text-rose-600 dark:text-rose-400'],
                ['label' => 'Libur', 'val' => $sum['libur'], 'color' => 'text-zinc-500 dark:text-zinc-400'],
                ['label' => 'Belum', 'val' => $sum['belum'], 'color' => 'text-zinc-900 dark:text-white'],
            ] as $kpi)
                <div class="rounded-2xl bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 px-3 py-2.5 text-center shadow-xs">
                    <div class="text-lg font-bold tabular-nums {{ $kpi['color'] }}">{{ $kpi['val'] }}</div>
                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $kpi['label'] }}</div>
                </div>
            @endforeach
        </div>

        <!-- Tabel Harian -->
        <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
            <div class="overflow-x-auto">
                <flux:table class="[&_th:first-child]:!ps-5 [&_td:first-child]:!ps-5 [&_th:last-child]:!pe-5 [&_td:last-child]:!pe-5">
                    <flux:table.columns>
                        <flux:table.column>Karyawan</flux:table.column>
                        <flux:table.column>Status</flux:table.column>
                        <flux:table.column>Masuk</flux:table.column>
                        <flux:table.column>Pulang</flux:table.column>
                        <flux:table.column>Catatan</flux:table.column>
                        @canany(['attendances:create', 'attendances:update', 'attendances:delete'])
                            <flux:table.column class="text-right">Aksi</flux:table.column>
                        @endcanany
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($this->dailyRows as $row)
                            @php
                                $emp = $row['employee'];
                                $att = $row['attendance'];
                            @endphp
                            <flux:table.row :key="'daily-' . $emp->id">
                                <flux:table.cell>
                                    <div class="font-semibold text-zinc-900 dark:text-white">{{ $emp->name }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $emp->position ?: '-' }}</div>
                                </flux:table.cell>
                                <flux:table.cell>
                                    @if ($att)
                                        <div class="flex items-center gap-1.5">
                                            <flux:badge size="sm" color="{{ \App\Models\Attendance::statusColor($att->status) }}">
                                                {{ \App\Models\Attendance::statusLabels()[$att->status] ?? ucfirst($att->status) }}
                                            </flux:badge>
                                            @if ($att->check_in_source === 'self')
                                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 font-medium">Mandiri</span>
                                            @elseif ($att->check_in_source === 'admin')
                                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-zinc-200/70 dark:bg-white/10 text-zinc-600 dark:text-zinc-300 font-medium">Admin</span>
                                            @endif
                                        </div>
                                    @else
                                        <flux:badge size="sm" color="zinc">Belum Absen</flux:badge>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>
                                    @if ($att?->check_in_at)
                                        <div class="font-mono text-xs font-semibold text-zinc-900 dark:text-white tabular-nums">
                                            {{ $att->check_in_at->format('H:i:s') }}
                                        </div>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            @if ($att->checkInMapsUrl())
                                                <a href="{{ $att->checkInMapsUrl() }}" target="_blank" class="inline-flex items-center gap-0.5 text-[11px] text-sky-600 dark:text-sky-400 hover:underline">
                                                    <flux:icon.map-pin class="w-3 h-3" /> Maps
                                                </a>
                                            @endif
                                            @if ($att->check_in_photo)
                                                <button type="button"
                                                    wire:click="openPhotoPreview('{{ Storage::url($att->check_in_photo) }}', 'Foto Masuk — {{ addslashes($emp->name) }}')"
                                                    class="inline-flex items-center gap-0.5 text-[11px] text-emerald-600 dark:text-emerald-400 hover:underline cursor-pointer">
                                                    <flux:icon.photo class="w-3 h-3" /> Foto
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-zinc-400 text-xs">—</span>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>
                                    @if ($att?->check_out_at)
                                        <div class="font-mono text-xs font-semibold text-zinc-900 dark:text-white tabular-nums">
                                            {{ $att->check_out_at->format('H:i:s') }}
                                        </div>
                                        <div class="flex items-center gap-2 mt-0.5">
                                            @if ($att->checkOutMapsUrl())
                                                <a href="{{ $att->checkOutMapsUrl() }}" target="_blank" class="inline-flex items-center gap-0.5 text-[11px] text-sky-600 dark:text-sky-400 hover:underline">
                                                    <flux:icon.map-pin class="w-3 h-3" /> Maps
                                                </a>
                                            @endif
                                            @if ($att->check_out_photo)
                                                <button type="button"
                                                    wire:click="openPhotoPreview('{{ Storage::url($att->check_out_photo) }}', 'Foto Pulang — {{ addslashes($emp->name) }}')"
                                                    class="inline-flex items-center gap-0.5 text-[11px] text-emerald-600 dark:text-emerald-400 hover:underline cursor-pointer">
                                                    <flux:icon.photo class="w-3 h-3" /> Foto
                                                </button>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-zinc-400 text-xs">—</span>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>
                                    <span class="text-xs text-zinc-600 dark:text-zinc-300">{{ $att?->notes ?: '-' }}</span>
                                </flux:table.cell>
                                @canany(['attendances:create', 'attendances:update', 'attendances:delete'])
                                    <flux:table.cell class="text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            @if ($att)
                                                @can('attendances:update')
                                                    <flux:button wire:click="openEditModal({{ $emp->id }})" size="xs" variant="outline" icon="pencil-square">
                                                        Edit
                                                    </flux:button>
                                                @endcan
                                                @can('attendances:delete')
                                                    <x-delete-modal id="delete-att-{{ $att->id }}"
                                                        action="deleteAttendance({{ $att->id }})" requireSlide="true"
                                                        title="Hapus absensi?"
                                                        description="Anda akan menghapus data absensi {{ $emp->name }} pada tanggal ini.">
                                                        <flux:button size="xs" variant="ghost" icon="trash" class="text-rose-500 hover:text-rose-600" />
                                                    </x-delete-modal>
                                                @endcan
                                            @else
                                                @can('attendances:create')
                                                    <flux:button wire:click="openEditModal({{ $emp->id }})" size="xs" variant="primary" icon="plus">
                                                        Absenkan
                                                    </flux:button>
                                                @endcan
                                            @endif
                                        </div>
                                    </flux:table.cell>
                                @endcanany
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="6" class="text-center py-10 text-zinc-500 dark:text-zinc-400">
                                    Tidak ada data karyawan.
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>
        </div>
    @else
        <!-- TAB REKAP BULANAN (EXCEL MATRIX) -->
        @php $recap = $this->monthlyRecap; @endphp

        <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col sm:flex-row overflow-hidden flex-1">
                <label class="flex-1 flex items-center px-4 py-1.5 relative">
                    <flux:icon.magnifying-glass class="w-4 h-4 text-zinc-400 mr-2 shrink-0" />
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari karyawan..."
                        class="w-full bg-transparent border-none outline-none focus:ring-0 text-sm text-zinc-900 dark:text-white placeholder-zinc-400 py-2" />
                    <div class="hidden sm:block absolute right-0 top-3 bottom-3 w-px bg-zinc-200 dark:bg-white/10"></div>
                </label>
                <label class="sm:w-56 flex items-center px-4 py-1.5">
                    <span class="text-xs font-medium text-zinc-500 dark:text-zinc-400 mr-2 shrink-0">Bulan</span>
                    <div class="flex-1 min-w-0">
                        <x-date-picker type="month" wire:model.live="selectedMonth" variant="ios" :clearable="false" />
                    </div>
                </label>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <flux:button href="{{ route('attendances.export-xlsx', ['month' => $selectedMonth]) }}" variant="primary" icon="arrow-down-tray">
                    Export Excel (.xlsx)
                </flux:button>
                <flux:button onclick="window.print()" variant="outline" icon="printer">
                    Cetak
                </flux:button>
            </div>
        </div>

        <!-- Print Title -->
        <div class="hidden print:block mb-3 text-center">
            <h1 class="text-lg font-bold text-black">REKAP ABSENSI KARYAWAN — {{ strtoupper($recap['month_label']) }}</h1>
            <p class="text-xs text-zinc-600">H = Hadir • T = Telat • I = Izin • S = Sakit • A = Alpa • L = Libur</p>
        </div>

        <!-- Legend -->
        <div class="no-print flex flex-wrap items-center gap-3 text-xs text-zinc-500 dark:text-zinc-400 px-1">
            <span class="inline-flex items-center gap-1"><span class="px-1.5 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-bold text-[10px]">H</span> Hadir</span>
            <span class="inline-flex items-center gap-1"><span class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-600 dark:text-amber-400 font-bold text-[10px]">T</span> Telat</span>
            <span class="inline-flex items-center gap-1"><span class="px-1.5 py-0.5 rounded bg-sky-500/15 text-sky-600 dark:text-sky-400 font-bold text-[10px]">I</span> Izin</span>
            <span class="inline-flex items-center gap-1"><span class="px-1.5 py-0.5 rounded bg-purple-500/15 text-purple-600 dark:text-purple-400 font-bold text-[10px]">S</span> Sakit</span>
            <span class="inline-flex items-center gap-1"><span class="px-1.5 py-0.5 rounded bg-rose-500/15 text-rose-600 dark:text-rose-400 font-bold text-[10px]">A</span> Alpa</span>
            <span class="inline-flex items-center gap-1"><span class="px-1.5 py-0.5 rounded bg-zinc-200 dark:bg-zinc-700 text-zinc-600 dark:text-zinc-300 font-bold text-[10px]">L</span> Libur</span>
            <span class="opacity-75">&bull; Klik sel tanggal untuk isi / edit absensi.</span>
        </div>

        <!-- Matrix Table -->
        <div class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 overflow-hidden shadow-xs print:border-black print:rounded-none">
            <div class="overflow-x-auto print:overflow-visible">
                <table class="w-full text-[11px] border-collapse">
                    <thead>
                        <tr class="bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 print:bg-zinc-200 print:text-black">
                            <th class="sticky left-0 z-20 bg-zinc-100 dark:bg-zinc-800 print:static text-left px-3 py-2 font-bold border border-zinc-200 dark:border-zinc-700/80 min-w-[160px] whitespace-nowrap">
                                Karyawan
                            </th>
                            @for ($d = 1; $d <= $recap['days_in_month']; $d++)
                                @php $isSun = $recap['month_start']->copy()->day($d)->isSunday(); @endphp
                                <th class="text-center px-1 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80 min-w-[28px] {{ $isSun ? 'text-rose-500 bg-rose-500/5' : '' }}">
                                    {{ $d }}
                                </th>
                            @endfor
                            <th class="text-center px-1.5 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400">H</th>
                            <th class="text-center px-1.5 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80 bg-amber-500/10 text-amber-700 dark:text-amber-400">T</th>
                            <th class="text-center px-1.5 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80 bg-sky-500/10 text-sky-700 dark:text-sky-400">I</th>
                            <th class="text-center px-1.5 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80 bg-purple-500/10 text-purple-700 dark:text-purple-400">S</th>
                            <th class="text-center px-1.5 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80 bg-rose-500/10 text-rose-700 dark:text-rose-400">A</th>
                            <th class="text-center px-1.5 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80">L</th>
                            <th class="text-center px-2 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recap['rows'] as $row)
                            @php
                                $emp = $row['employee'];
                                $canModify = auth()->user()?->hasAnyPermission(['attendances:create', 'attendances:update']);
                            @endphp
                            <tr class="hover:bg-zinc-50 dark:hover:bg-white/[0.03]" wire:key="recap-emp-{{ $emp->id }}">
                                <td class="sticky left-0 z-10 bg-white dark:bg-zinc-900 print:static px-3 py-1.5 border border-zinc-200 dark:border-zinc-800 whitespace-nowrap font-semibold text-zinc-900 dark:text-white print:text-black">
                                    {{ $emp->name }}
                                </td>
                                @for ($d = 1; $d <= $recap['days_in_month']; $d++)
                                    @php
                                        $rec = $row['days'][$d] ?? null;
                                        $dateStr = $recap['month_start']->copy()->day($d)->toDateString();
                                        $isSun = $recap['month_start']->copy()->day($d)->isSunday();
                                        $cellStyle = match ($rec?->status) {
                                            'hadir' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 font-bold',
                                            'telat' => 'bg-amber-500/15 text-amber-700 dark:text-amber-400 font-bold',
                                            'izin'  => 'bg-sky-500/15 text-sky-700 dark:text-sky-400 font-bold',
                                            'sakit' => 'bg-purple-500/15 text-purple-700 dark:text-purple-400 font-bold',
                                            'alpa'  => 'bg-rose-500/15 text-rose-700 dark:text-rose-400 font-bold',
                                            'libur' => 'bg-zinc-200/70 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-400 font-bold',
                                            default => $isSun ? 'bg-rose-500/[0.03] text-zinc-400' : 'text-zinc-400',
                                        };
                                    @endphp
                                    <td @if($canModify) wire:click="openEditModal({{ $emp->id }}, '{{ $dateStr }}')" @endif
                                        title="{{ $emp->name }} ({{ $dateStr }}){{ $rec?->check_in_at ? ' — Masuk ' . $rec->check_in_at->format('H:i:s') : '' }}"
                                        class="text-center px-1 py-1.5 border border-zinc-200 dark:border-zinc-800 {{ $cellStyle }} {{ $canModify ? 'cursor-pointer hover:ring-1 hover:ring-inset hover:ring-emerald-500' : '' }}">
                                        {{ $rec ? \App\Models\Attendance::statusCode($rec->status) : '' }}
                                    </td>
                                @endfor
                                <td class="text-center px-1.5 py-1.5 font-mono font-bold border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-white/[0.02]">{{ $row['counts']['hadir'] }}</td>
                                <td class="text-center px-1.5 py-1.5 font-mono font-bold border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-white/[0.02]">{{ $row['counts']['telat'] }}</td>
                                <td class="text-center px-1.5 py-1.5 font-mono font-bold border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-white/[0.02]">{{ $row['counts']['izin'] }}</td>
                                <td class="text-center px-1.5 py-1.5 font-mono font-bold border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-white/[0.02]">{{ $row['counts']['sakit'] }}</td>
                                <td class="text-center px-1.5 py-1.5 font-mono font-bold border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-white/[0.02]">{{ $row['counts']['alpa'] }}</td>
                                <td class="text-center px-1.5 py-1.5 font-mono font-bold border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-white/[0.02]">{{ $row['counts']['libur'] }}</td>
                                <td class="text-center px-2 py-1.5 font-mono font-bold border border-zinc-200 dark:border-zinc-800 bg-zinc-50 dark:bg-white/[0.02] whitespace-nowrap">{{ $row['pct'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $recap['days_in_month'] + 8 }}" class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                    Tidak ada data karyawan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Modal Input / Edit Absensi (iOS Connected List) -->
    <flux:modal :closable="false" scroll="body" name="attendance-form-modal" class="md:w-96 !rounded-3xl">
        <form wire:submit="saveAttendance" class="space-y-4">
            <div>
                <flux:heading size="lg">Absensi Karyawan</flux:heading>
                <flux:description>{{ $formEmployeeName }} &bull; {{ $formDate ? \Carbon\Carbon::parse($formDate)->translatedFormat('d F Y') : '' }}</flux:description>
            </div>

            <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs overflow-hidden">
                <label class="flex items-center px-4 py-1.5 relative">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2">Status</span>
                    <div class="flex-1">
                        <x-searchable-select wire:model.live="formStatus"
                            :options="\App\Models\Attendance::statusLabels()"
                            variant="ios" />
                    </div>
                    <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                </label>

                @if (in_array($formStatus, ['hadir', 'telat']))
                    <label class="flex items-center px-4 py-1.5 relative">
                        <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2">Jam Masuk</span>
                        <div class="flex-1 min-w-0">
                            <x-date-picker type="time" :step="1" wire:model="formCheckInTime" variant="ios" placeholder="Pilih jam..." />
                        </div>
                        <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                    </label>

                    <label class="flex items-center px-4 py-1.5 relative">
                        <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2">Jam Pulang</span>
                        <div class="flex-1 min-w-0">
                            <x-date-picker type="time" :step="1" wire:model="formCheckOutTime" variant="ios" placeholder="Pilih jam..." />
                        </div>
                        <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                    </label>
                @endif

                <label class="flex items-center px-4 py-1.5">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2">Catatan</span>
                    <input type="text" wire:model="formNotes" placeholder="Opsional..."
                        class="w-full bg-transparent border-none outline-none focus:ring-0 text-[15px] text-zinc-700 dark:text-zinc-200 placeholder-zinc-400 px-0 py-2 text-right" />
                </label>
            </div>

            <div class="flex flex-col gap-2">
                <flux:button type="submit" variant="primary" class="!rounded-full w-full">Simpan Absensi</flux:button>
                <flux:modal.close>
                    <flux:button type="button" variant="outline" class="!rounded-full w-full">Batal</flux:button>
                </flux:modal.close>
            </div>
        </form>
    </flux:modal>

    <!-- Modal Preview Foto Selfie -->
    <flux:modal :closable="false" scroll="body" name="attendance-photo-modal" class="md:max-w-md !rounded-3xl">
        <div class="space-y-4">
            <flux:heading size="lg">{{ $previewPhotoTitle }}</flux:heading>
            @if ($previewPhotoUrl)
                <img src="{{ $previewPhotoUrl }}" alt="Foto Absensi" class="w-full max-h-[65vh] object-contain rounded-2xl border border-zinc-200 dark:border-white/10" />
            @endif
            <flux:modal.close>
                <flux:button variant="outline" class="!rounded-full w-full">Tutup</flux:button>
            </flux:modal.close>
        </div>
    </flux:modal>

    <style>
        @media print {
            @page { size: landscape; margin: 10mm; }
            .no-print { display: none !important; }
            [data-flux-sidebar], header, nav { display: none !important; }
        }
    </style>
</div>
