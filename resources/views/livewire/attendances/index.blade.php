<div class="space-y-5">
    <!-- Header (hidden on print) -->
    <div class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Absensi Karyawan</flux:heading>
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Pantau kehadiran harian (GPS + jam presisi detik), absenkan manual, dan rekap bulanan.
            </flux:text>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            @if ($activeTab === 'recap')
                @can('attendances:recap')
                    <flux:button href="{{ route('attendances.export-xlsx', ['month' => $selectedMonth]) }}" variant="primary" icon="arrow-down-tray">
                        Export Excel (.xlsx)
                    </flux:button>
                    <flux:button onclick="window.print()" variant="outline" icon="printer">
                        Cetak
                    </flux:button>
                @endcan
            @endif
            @can('attendances:self')
                <flux:button href="{{ route('attendances.me') }}" wire:navigate variant="{{ $activeTab === 'recap' ? 'outline' : 'primary' }}" icon="finger-print">
                    Absen Saya
                </flux:button>
            @endcan
        </div>
    </div>

    <!-- Tabs: Harian vs Rekap Bulanan -->
    @can('attendances:recap')
        <div class="no-print">
            <x-tabs :active="$activeTab" full @tab-change="$wire.set('activeTab', $event.detail)">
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
                <span class="text-[14px] font-medium text-zinc-500 dark:text-zinc-400 w-16 lg:w-auto shrink-0 mr-2 select-none">Tanggal</span>
                <div class="flex-1 min-w-0">
                    <x-date-picker type="date" wire:model.live="selectedDate" variant="ios" :clearable="false" />
                </div>
                <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10 lg:hidden"></div>
                <div class="hidden lg:block absolute right-0 top-3 bottom-3 w-px bg-zinc-200 dark:bg-white/10"></div>
            </label>

            <label class="w-full lg:w-48 shrink-0 flex flex-row items-center px-4 py-1.5 relative">
                <span class="text-[14px] font-medium text-zinc-500 dark:text-zinc-400 w-16 lg:w-auto shrink-0 mr-2 select-none">Status</span>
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

        <!-- Filter Bar Bulanan (iOS Style Connected List — sama seperti tab Harian) -->
        <div class="no-print bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col lg:flex-row relative overflow-hidden">
            <label class="flex-1 flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                <flux:icon.magnifying-glass class="w-4 h-4 text-zinc-400 mr-2.5 shrink-0" />
                <input wire:model.live.debounce.300ms="search" type="text"
                    placeholder="Cari nama karyawan atau posisi..."
                    class="w-full bg-transparent border-none outline-none focus:ring-0 text-[15px] text-zinc-900 dark:text-white placeholder-zinc-400 px-0 py-2" />
                <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10 lg:hidden"></div>
                <div class="hidden lg:block absolute right-0 top-3 bottom-3 w-px bg-zinc-200 dark:bg-white/10"></div>
            </label>

            <label class="w-full lg:w-64 shrink-0 flex flex-row items-center px-4 py-1.5 relative">
                <span class="text-[14px] font-medium text-zinc-500 dark:text-zinc-400 w-16 lg:w-auto shrink-0 mr-2 select-none">Bulan</span>
                <div class="flex-1 min-w-0">
                    <x-date-picker type="month" wire:model.live="selectedMonth" variant="ios" :clearable="false" />
                </div>
            </label>
        </div>

        <!-- Print Title -->
        <div class="hidden print:block mb-3 text-center">
            <h1 class="text-lg font-bold text-black">REKAP ABSENSI KARYAWAN — {{ strtoupper($recap['month_label']) }}</h1>
            <p class="text-xs text-zinc-600">H = Hadir • T = Telat • I = Izin • S = Sakit • A = Alpa • L = Libur</p>
        </div>

        <!-- Legend -->
        <div class="no-print flex flex-wrap items-center justify-between gap-2 text-xs text-zinc-500 dark:text-zinc-400 px-1">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-md inline-flex items-center justify-center bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 font-bold text-[10px]">H</span> Hadir</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-md inline-flex items-center justify-center bg-amber-500/15 text-amber-600 dark:text-amber-400 font-bold text-[10px]">T</span> Telat</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-md inline-flex items-center justify-center bg-sky-500/15 text-sky-600 dark:text-sky-400 font-bold text-[10px]">I</span> Izin</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-md inline-flex items-center justify-center bg-purple-500/15 text-purple-600 dark:text-purple-400 font-bold text-[10px]">S</span> Sakit</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-md inline-flex items-center justify-center bg-rose-500/15 text-rose-600 dark:text-rose-400 font-bold text-[10px]">A</span> Alpa</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-5 h-5 rounded-md inline-flex items-center justify-center bg-zinc-200 dark:bg-white/10 text-zinc-600 dark:text-zinc-300 font-bold text-[10px]">L</span> Libur</span>
            </div>
            <span class="opacity-75">Klik sel tanggal untuk isi / edit absensi.</span>
        </div>

        <!-- Matrix Table (Matches Harian Glass Table Style) -->
        @php
            $dayNamesShort = ['M', 'S', 'S', 'R', 'K', 'J', 'S'];
            $todayStr = now()->toDateString();
        @endphp
        <div class="print-matrix-wrap rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden shadow-xs">
            <div class="print-matrix-scroll sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
                <table class="print-matrix-table w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-zinc-100/90 dark:bg-white/[0.04] border-b border-zinc-200 dark:border-white/10 text-zinc-600 dark:text-zinc-300">
                            <th class="print-name-col sticky left-0 z-20 bg-zinc-100 dark:bg-zinc-800 text-left ps-5 pe-4 py-3 font-semibold text-zinc-900 dark:text-white border-r border-zinc-200/80 dark:border-white/10 min-w-[180px] whitespace-nowrap">
                                Karyawan
                            </th>
                            @for ($d = 1; $d <= $recap['days_in_month']; $d++)
                                @php
                                    $colDate = $recap['month_start']->copy()->day($d);
                                    $isSun = $colDate->isSunday();
                                    $isToday = $colDate->toDateString() === $todayStr;
                                @endphp
                                <th class="print-day-col text-center px-0.5 py-2 font-semibold min-w-[30px] border-r border-zinc-200/40 dark:border-white/[0.04] {{ $isSun ? 'bg-rose-500/[0.06] text-rose-500 dark:text-rose-400 print-sun' : '' }}">
                                    <div class="flex flex-col items-center leading-tight gap-0.5">
                                        <span class="text-[9px] font-medium opacity-60">{{ $dayNamesShort[$colDate->dayOfWeek] }}</span>
                                        <span class="w-5 h-5 rounded-full inline-flex items-center justify-center text-[11px] tabular-nums {{ $isToday ? 'bg-emerald-500 text-white font-bold shadow-xs print-today' : '' }}">
                                            {{ $d }}
                                        </span>
                                    </div>
                                </th>
                            @endfor
                            <th class="print-sum-col text-center px-2 py-2.5 font-bold border-l border-zinc-200 dark:border-white/10 text-emerald-600 dark:text-emerald-400 bg-emerald-500/[0.06] min-w-[32px]" title="Hadir">H</th>
                            <th class="print-sum-col text-center px-2 py-2.5 font-bold text-amber-600 dark:text-amber-400 bg-amber-500/[0.06] min-w-[32px]" title="Telat">T</th>
                            <th class="print-sum-col text-center px-2 py-2.5 font-bold text-sky-600 dark:text-sky-400 bg-sky-500/[0.06] min-w-[32px]" title="Izin">I</th>
                            <th class="print-sum-col text-center px-2 py-2.5 font-bold text-purple-600 dark:text-purple-400 bg-purple-500/[0.06] min-w-[32px]" title="Sakit">S</th>
                            <th class="print-sum-col text-center px-2 py-2.5 font-bold text-rose-600 dark:text-rose-400 bg-rose-500/[0.06] min-w-[32px]" title="Alpa">A</th>
                            <th class="print-sum-col text-center px-2 py-2.5 font-bold text-zinc-500 dark:text-zinc-400 bg-zinc-500/[0.06] min-w-[32px]" title="Libur">L</th>
                            <th class="print-pct-col text-center pe-5 ps-2.5 py-2.5 font-semibold text-zinc-700 dark:text-zinc-200 border-l border-zinc-200/70 dark:border-white/10 min-w-[52px]">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200/60 dark:divide-white/[0.06]">
                        @forelse ($recap['rows'] as $row)
                            @php
                                $emp = $row['employee'];
                                $canModify = auth()->user()?->hasAnyPermission(['attendances:create', 'attendances:update']);
                                $pctColor = $row['pct'] >= 90
                                    ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                                    : ($row['pct'] >= 70
                                        ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400'
                                        : 'bg-zinc-200/70 dark:bg-white/10 text-zinc-500 dark:text-zinc-400');
                            @endphp
                            <tr class="group transition-colors hover:bg-zinc-100/80 dark:hover:bg-white/[0.04]" wire:key="recap-emp-{{ $emp->id }}">
                                <td class="print-name-col sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-800/95 group-hover:bg-zinc-100 dark:group-hover:bg-zinc-800 backdrop-blur-sm ps-5 pe-4 py-2.5 border-r border-zinc-200/80 dark:border-white/10 whitespace-nowrap transition-colors">
                                    <div class="font-semibold text-[13px] text-zinc-900 dark:text-white leading-tight">{{ $emp->name }}</div>
                                    @if ($emp->position)
                                        <div class="text-[10px] text-zinc-500 dark:text-zinc-400 mt-0.5 print:hidden">{{ $emp->position }}</div>
                                    @endif
                                </td>
                                @for ($d = 1; $d <= $recap['days_in_month']; $d++)
                                    @php
                                        $rec = $row['days'][$d] ?? null;
                                        $colDate = $recap['month_start']->copy()->day($d);
                                        $dateStr = $colDate->toDateString();
                                        $isSun = $colDate->isSunday();
                                        $badgeStyle = match ($rec?->status) {
                                            'hadir' => 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400',
                                            'telat' => 'bg-amber-500/15 text-amber-600 dark:text-amber-400',
                                            'izin'  => 'bg-sky-500/15 text-sky-600 dark:text-sky-400',
                                            'sakit' => 'bg-purple-500/15 text-purple-600 dark:text-purple-400',
                                            'alpa'  => 'bg-rose-500/15 text-rose-600 dark:text-rose-400',
                                            'libur' => 'bg-zinc-200/80 dark:bg-white/10 text-zinc-600 dark:text-zinc-300',
                                            default => '',
                                        };
                                    @endphp
                                    <td @if($canModify) wire:click="openEditModal({{ $emp->id }}, '{{ $dateStr }}')" @endif
                                        title="{{ $emp->name }} ({{ $dateStr }}){{ $rec?->check_in_at ? ' — Masuk ' . $rec->check_in_at->format('H:i:s') : '' }}"
                                        class="print-day-col text-center px-0.5 py-2 border-r border-zinc-200/40 dark:border-white/[0.04] transition-colors {{ $isSun ? 'bg-rose-500/[0.04] print-sun' : '' }} {{ $canModify ? 'cursor-pointer hover:bg-emerald-500/10' : '' }}">
                                        @if ($rec)
                                            <span class="print-badge w-6 h-6 rounded-lg inline-flex items-center justify-center text-[10px] font-bold {{ $badgeStyle }}">
                                                {{ \App\Models\Attendance::statusCode($rec->status) }}
                                            </span>
                                        @else
                                            <span class="inline-block w-1 h-1 rounded-full bg-zinc-300/60 dark:bg-white/10 print:hidden"></span>
                                        @endif
                                    </td>
                                @endfor
                                <td class="print-sum-col text-center px-2 py-2.5 font-mono text-xs tabular-nums border-l border-zinc-200 dark:border-white/10 {{ $row['counts']['hadir'] > 0 ? 'font-bold text-emerald-600 dark:text-emerald-400' : 'text-zinc-400 dark:text-zinc-600' }}">{{ $row['counts']['hadir'] }}</td>
                                <td class="print-sum-col text-center px-2 py-2.5 font-mono text-xs tabular-nums {{ $row['counts']['telat'] > 0 ? 'font-bold text-amber-600 dark:text-amber-400' : 'text-zinc-400 dark:text-zinc-600' }}">{{ $row['counts']['telat'] }}</td>
                                <td class="print-sum-col text-center px-2 py-2.5 font-mono text-xs tabular-nums {{ $row['counts']['izin'] > 0 ? 'font-bold text-sky-600 dark:text-sky-400' : 'text-zinc-400 dark:text-zinc-600' }}">{{ $row['counts']['izin'] }}</td>
                                <td class="print-sum-col text-center px-2 py-2.5 font-mono text-xs tabular-nums {{ $row['counts']['sakit'] > 0 ? 'font-bold text-purple-600 dark:text-purple-400' : 'text-zinc-400 dark:text-zinc-600' }}">{{ $row['counts']['sakit'] }}</td>
                                <td class="print-sum-col text-center px-2 py-2.5 font-mono text-xs tabular-nums {{ $row['counts']['alpa'] > 0 ? 'font-bold text-rose-600 dark:text-rose-400' : 'text-zinc-400 dark:text-zinc-600' }}">{{ $row['counts']['alpa'] }}</td>
                                <td class="print-sum-col text-center px-2 py-2.5 font-mono text-xs tabular-nums {{ $row['counts']['libur'] > 0 ? 'font-bold text-zinc-600 dark:text-zinc-300' : 'text-zinc-400 dark:text-zinc-600' }}">{{ $row['counts']['libur'] }}</td>
                                <td class="print-pct-col text-center pe-5 ps-2.5 py-2.5 border-l border-zinc-200/70 dark:border-white/10 whitespace-nowrap">
                                    <span class="print-pct-badge inline-flex items-center px-2 py-0.5 rounded-full font-mono text-[11px] font-bold tabular-nums {{ $pctColor }}">
                                        {{ $row['pct'] }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $recap['days_in_month'] + 8 }}" class="py-12 text-center text-sm text-zinc-500 dark:text-zinc-400">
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
            @page {
                size: A4 landscape;
                margin: 8mm;
            }
            html, body {
                background: #ffffff !important;
                color: #111827 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print,
            [data-flux-sidebar],
            [data-flux-toast],
            header,
            nav,
            .fixed {
                display: none !important;
            }
            main,
            [data-flux-main] {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
            }
            .print-matrix-wrap {
                background: #ffffff !important;
                border: 1px solid #3f3f46 !important;
                border-radius: 0 !important;
                box-shadow: none !important;
                overflow: visible !important;
                width: 100% !important;
            }
            .print-matrix-scroll {
                overflow: visible !important;
                width: 100% !important;
            }
            .print-matrix-table {
                width: 100% !important;
                table-layout: fixed !important;
                border-collapse: collapse !important;
                font-size: 7pt !important;
                color: #111827 !important;
            }
            .print-matrix-table th,
            .print-matrix-table td {
                border: 0.5pt solid #a1a1aa !important;
                padding: 2.5px 1px !important;
                min-width: 0 !important;
                color: #111827 !important;
                background: #ffffff !important;
            }
            .print-matrix-table thead th {
                background: #f4f4f5 !important;
                font-weight: 700 !important;
                padding: 3px 1px !important;
            }
            .print-matrix-table .print-name-col {
                position: static !important;
                width: 15% !important;
                text-align: left !important;
                padding: 3px 5px !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                background: #ffffff !important;
                color: #111827 !important;
            }
            .print-matrix-table thead .print-name-col {
                background: #f4f4f5 !important;
            }
            .print-matrix-table .print-name-col > div {
                color: #111827 !important;
                font-size: 7.5pt !important;
            }
            .print-matrix-table .print-day-col {
                width: auto !important;
            }
            .print-matrix-table .print-sum-col {
                width: 2.3% !important;
                font-size: 7pt !important;
                font-weight: 700 !important;
                background: #fafafa !important;
            }
            .print-matrix-table .print-pct-col {
                width: 4.2% !important;
                padding: 2px 2px !important;
                background: #fafafa !important;
            }
            .print-matrix-table .print-sun {
                background: #fff1f2 !important;
                color: #be123c !important;
            }
            .print-matrix-table .print-today {
                background: transparent !important;
                color: #111827 !important;
                box-shadow: none !important;
                width: auto !important;
                height: auto !important;
            }
            .print-matrix-table .print-badge {
                width: 14px !important;
                height: 14px !important;
                border-radius: 3px !important;
                font-size: 6.5pt !important;
                line-height: 14px !important;
            }
            .print-matrix-table .print-pct-badge {
                padding: 0 !important;
                background: transparent !important;
                color: #111827 !important;
                font-size: 6.5pt !important;
            }
        }
    </style>
</div>
