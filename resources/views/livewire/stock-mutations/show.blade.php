<div class="space-y-6">
    <!-- Warehouse Info Card -->
    <flux:card class="p-6 relative overflow-hidden">
        <div class="absolute top-0 right-0 -mt-10 -mr-10 text-zinc-100 dark:text-zinc-800/50 pointer-events-none transition-all">
            <flux:icon.building-office class="w-64 h-64 opacity-40" />
        </div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <flux:button href="{{ route('stock-mutations.index') }}" wire:navigate variant="ghost" icon="arrow-left" class="hidden lg:flex" />
                <div class="rounded-2xl {{ $isGlobal ? 'bg-emerald-600 text-white' : 'bg-zinc-900 dark:bg-white text-white dark:text-zinc-900' }} p-3.5 shadow-md">
                    @if ($isGlobal)
                        <flux:icon.globe-alt class="w-6 h-6" />
                    @else
                        <flux:icon.building-office class="w-6 h-6" />
                    @endif
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        @if ($isGlobal)
                            <flux:badge color="emerald" size="sm">Rekap Global (Semua Gudang)</flux:badge>
                            <flux:heading size="xl" class="!font-bold">Global (Semua Gudang)</flux:heading>
                        @else
                            <flux:badge color="zinc" size="sm">Gudang Penyimpanan</flux:badge>
                            <flux:heading size="xl" class="!font-bold">{{ $warehouse->name }}</flux:heading>
                        @endif
                    </div>
                    <flux:text class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                        @if ($isGlobal)
                            Gabungan total stok, mutasi, dan selisih dari seluruh gudang (Mode Baca Saja)
                        @else
                            {{ $warehouse->description ?: 'Pusat operasional dan sirkulasi stok barang gudang' }}
                        @endif
                    </flux:text>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <flux:button href="{{ $isGlobal ? route('stock-mutations.global.circulation.print', ['month' => $selectedMonth, 'category' => $selectedCategoryId]) : route('stock-mutations.circulation.print', ['warehouse' => $warehouse->id, 'month' => $selectedMonth, 'category' => $selectedCategoryId]) }}"
                    target="_blank" variant="ghost" icon="printer">
                    Cetak Matriks
                </flux:button>

                @if (!$isGlobal)
                    @can('stock_mutations:create')
                        <flux:button wire:click="openCreateModal" variant="primary" icon="plus">
                            Mutasi Manual
                        </flux:button>
                    @endcan
                @endif
            </div>
        </div>
    </flux:card>

    <!-- Category & Navigation Tabs -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-zinc-50 dark:bg-zinc-900/60 p-3.5 rounded-2xl border border-zinc-200 dark:border-white/10">
        {{-- Kategori Selector menggunakan custom x-searchable-select --}}
        <div class="flex items-center gap-2">
            <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Kategori:</span>
            <div class="w-56">
                <x-searchable-select wire:model.live="selectedCategoryId" :options="$this->categoriesOptions" variant="ios" size="sm" :searchable="false" placeholder="Pilih Kategori..." />
            </div>
        </div>

        {{-- Main Mode Tabs --}}
        <div>
            <x-tabs :active="$activeTab" @tab-change="$wire.set('activeTab', $event.detail)">
                <button type="button" class="x-tabs-btn" data-tab="daily" @click="select('daily', $el)">
                    Input Harian
                </button>
                <button type="button" class="x-tabs-btn" data-tab="monthly" @click="select('monthly', $el)">
                    Sirkulasi Bulanan (Excel)
                </button>
                <button type="button" class="x-tabs-btn" data-tab="ledger" @click="select('ledger', $el)">
                    Buku Mutasi
                </button>
            </x-tabs>
        </div>
    </div>

    {{-- ========================================================== --}}
    {{-- TAB 1: INPUT & OPNAME HARIAN (CHECKER QUICK ENTRY)         --}}
    {{-- ========================================================== --}}
    @if ($activeTab === 'daily')
        @php
            $daily = $this->dailyData;
            $rows = $daily['rows'] ?? [];
            $summary = $daily['summary'] ?? [];
        @endphp

        <div class="space-y-4">
            {{-- Toolbar Harian --}}
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Tanggal:</span>
                    <div class="w-36">
                        <x-date-picker wire:model.live="selectedDate" type="date" variant="ios" :clearable="false" />
                    </div>
                    <flux:button wire:click="setQuickDate('today')" size="sm" variant="{{ $selectedDate === now()->format('Y-m-d') ? 'primary' : 'subtle' }}">
                        Hari Ini
                    </flux:button>
                    <flux:button wire:click="setQuickDate('yesterday')" size="sm" variant="{{ $selectedDate === now()->subDay()->format('Y-m-d') ? 'primary' : 'subtle' }}">
                        Kemarin
                    </flux:button>
                </div>

                <div class="flex flex-wrap items-center justify-between xl:justify-end gap-2">
                    @if (!$isGlobal)
                        {{-- Auto-save status indicator --}}
                        <div wire:loading wire:target="dailyIn,dailyOut,dailyOpnames,dailyNotes,saveDailyOpname" class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 text-xs font-medium">
                            <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                            <span>Menyimpan...</span>
                        </div>
                        <div wire:loading.remove wire:target="dailyIn,dailyOut,dailyOpnames,dailyNotes,saveDailyOpname" class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-xs font-medium">
                            <flux:icon.check class="w-3.5 h-3.5" />
                            <span>Auto-save</span>
                        </div>
                    @endif

                    <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari barang..." icon="magnifying-glass" size="sm" class="w-40 sm:w-52" />

                    @if (!$isGlobal)
                        @if ($this->dailyConfirmation)
                            <flux:badge color="blue" size="sm" icon="lock-closed" class="py-1 px-2.5">
                                Selesai Hitung ({{ $this->dailyConfirmation->confirmed_at?->format('H:i') }})
                            </flux:badge>
                            @can('stock_mutations:adjustment')
                                <flux:button wire:click="unlockDailyCount" size="sm" variant="outline" icon="lock-open">
                                    Buka Kunci
                                </flux:button>
                            @endcan
                        @endif

                        @if (!$this->isDailyLocked)
                            @can('stock_mutations:create')
                                <flux:dropdown align="end">
                                    <flux:button size="sm" variant="outline" icon="ellipsis-horizontal" title="Opsi Lainnya" />
                                    <flux:menu>
                                        <flux:menu.item wire:click="fillAllWithSystemStock" icon="document-duplicate">
                                            Samakan dgn Sistem
                                        </flux:menu.item>
                                        <flux:menu.item wire:click="saveDailyOpname" icon="check">
                                            Simpan Ulang Semua
                                        </flux:menu.item>
                                    </flux:menu>
                                </flux:dropdown>

                                @if (!$this->dailyConfirmation)
                                    <flux:modal.trigger name="confirm-daily-opname-modal">
                                        <flux:button size="sm" variant="primary" icon="check-circle"
                                            class="bg-blue-600 hover:bg-blue-700 border-blue-600">
                                            Selesai Hitung
                                        </flux:button>
                                    </flux:modal.trigger>
                                @endif
                            @endcan
                        @endif
                    @endif
                </div>
            </div>

            {{-- Status Penghitungan Gudang (Khusus Mode Global) --}}
            @if ($isGlobal && !empty($this->globalDailyStatuses))
                @php
                    $statuses = collect($this->globalDailyStatuses);
                    $doneCount = $statuses->where('confirmed', true)->count();
                    $totalWhCount = $statuses->count();
                @endphp
                <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/10 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-zinc-600 dark:text-zinc-300">
                                Status Selesai Hitung ({{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y') }})
                            </span>
                            <flux:badge size="sm" color="{{ $doneCount === $totalWhCount ? 'emerald' : 'amber' }}">
                                {{ $doneCount }} / {{ $totalWhCount }} Gudang Selesai
                            </flux:badge>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($statuses as $st)
                            @if ($st['confirmed'])
                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-xs">
                                    <flux:icon.check-circle class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                                    <span class="font-semibold text-emerald-900 dark:text-emerald-200">{{ $st['warehouse']->name }}</span>
                                    <span class="text-emerald-600 dark:text-emerald-400">
                                        Selesai {{ $st['confirmed_at']?->format('H:i') }}
                                        @if ($st['confirmed_by']) &bull; {{ $st['confirmed_by'] }} @endif
                                    </span>
                                </div>
                            @else
                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 text-xs">
                                    <flux:icon.clock class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" />
                                    <span class="font-semibold text-amber-900 dark:text-amber-200">{{ $st['warehouse']->name }}</span>
                                    <span class="text-amber-600 dark:text-amber-400">Belum Hitung</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Daily Table Standard Flux UI --}}
            <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
                <flux:table class="[&_th:first-child]:!ps-6 [&_td:first-child]:!ps-6 [&_th:last-child]:!pe-6 [&_td:last-child]:!pe-6">
                    <flux:table.columns>
                        <flux:table.column>Barang (Item)</flux:table.column>
                        <flux:table.column class="text-center">Stok Kemarin</flux:table.column>
                        <flux:table.column class="text-center text-emerald-600 dark:text-emerald-400 w-32">Masuk (In)</flux:table.column>
                        <flux:table.column class="text-center text-blue-600 dark:text-blue-400 w-32">Keluar (Out)</flux:table.column>
                        <flux:table.column class="text-center text-teal-700 dark:text-teal-400">Stok Buku</flux:table.column>
                        <flux:table.column class="text-center text-purple-700 dark:text-purple-400 w-36">Stok Nyata (Fisik)</flux:table.column>
                        <flux:table.column class="text-center">Selisih</flux:table.column>
                        <flux:table.column>Catatan</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($rows as $r)
                            @php
                                $item = $r['item'];
                                $book = $r['stok_buku'];
                                $actual = $r['stok_nyata'];
                                $diff = $r['selisih'];
                            @endphp
                            <flux:table.row wire:key="row-{{ $item->id }}-{{ $selectedDate }}">
                                <flux:table.cell>
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-zinc-900 dark:text-white">{{ $item->name }}</span>
                                        <span class="text-[11px] text-zinc-400 font-mono">({{ $item->code }})</span>
                                    </div>
                                </flux:table.cell>
                                <flux:table.cell class="text-center text-zinc-600 dark:text-zinc-400 font-medium">
                                    {{ number_format($r['stok_awal']) }}
                                </flux:table.cell>
                                <flux:table.cell class="text-center">
                                    @if ($isGlobal || $this->isDailyLocked)
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $r['masuk'] > 0 ? number_format($r['masuk']) : '' }}</span>
                                    @else
                                        <div class="w-28 mx-auto">
                                            <x-stepper
                                                wire:key="in-{{ $item->id }}-{{ $selectedDate }}"
                                                id="daily-in-{{ $item->id }}"
                                                wire:model.live.blur="dailyIn.{{ $item->id }}"
                                                min="0"
                                                variant="inside"
                                                placeholder=""
                                                input-class="text-center font-bold text-emerald-600 dark:text-emerald-400"
                                            />
                                        </div>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="text-center">
                                    @if ($isGlobal || $this->isDailyLocked)
                                        <span class="font-bold text-blue-600 dark:text-blue-400">{{ $r['keluar'] > 0 ? number_format($r['keluar']) : '' }}</span>
                                    @else
                                        <div class="w-28 mx-auto">
                                            <x-stepper
                                                wire:key="out-{{ $item->id }}-{{ $selectedDate }}"
                                                id="daily-out-{{ $item->id }}"
                                                wire:model.live.blur="dailyOut.{{ $item->id }}"
                                                min="0"
                                                variant="inside"
                                                placeholder=""
                                                input-class="text-center font-bold text-blue-600 dark:text-blue-400"
                                            />
                                        </div>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="text-center font-bold text-teal-700 dark:text-teal-400">
                                    {{ number_format($book) }}
                                </flux:table.cell>
                                <flux:table.cell class="text-center">
                                    @if ($isGlobal || $this->isDailyLocked)
                                        <span class="font-bold text-purple-700 dark:text-purple-400">{{ $actual !== null ? formatQuantity($actual) : '' }}</span>
                                    @else
                                        <div class="w-32 mx-auto">
                                            <x-stepper
                                                wire:key="actual-{{ $item->id }}-{{ $selectedDate }}"
                                                id="daily-actual-{{ $item->id }}"
                                                wire:model.live.blur="dailyOpnames.{{ $item->id }}"
                                                min="0"
                                                variant="inside"
                                                placeholder=""
                                                input-class="text-center font-bold text-purple-700 dark:text-purple-400"
                                            />
                                        </div>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="text-center">
                                    @if ($diff === null)
                                        {{-- Kosong jika belum di-opname --}}
                                    @elseif ($diff == 0)
                                        <flux:badge size="sm" color="emerald" class="rounded-full font-bold">0</flux:badge>
                                    @elseif ($diff < 0)
                                        <flux:badge size="sm" color="rose" class="rounded-full font-bold">
                                             {{ formatQuantity($diff) }}
                                        </flux:badge>
                                    @else
                                        <flux:badge size="sm" color="amber" class="rounded-full font-bold">
                                            +{{ formatQuantity($diff) }}
                                        </flux:badge>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell>
                                    @if ($isGlobal)
                                        <span class="text-xs text-zinc-500">Gabungan semua gudang</span>
                                    @elseif ($this->isDailyLocked)
                                        <span class="text-xs text-zinc-500">{{ $r['notes'] }}</span>
                                    @else
                                        <flux:input type="text"
                                            wire:key="notes-{{ $item->id }}-{{ $selectedDate }}"
                                            wire:model.blur="dailyNotes.{{ $item->id }}"
                                            placeholder=""
                                            size="sm"
                                            class="w-full !rounded-xl" />
                                    @endif
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="8" class="py-12">
                                    <div class="flex flex-col items-center justify-center text-center">
                                        <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-3 mb-4">
                                            <flux:icon.folder-open class="w-6 h-6 text-zinc-500 dark:text-zinc-400" />
                                        </div>
                                        <flux:heading size="lg">Belum ada barang</flux:heading>
                                        <flux:text class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                            Tidak ada data barang pada kategori ini.
                                        </flux:text>
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>

            {{-- Summary Cards --}}
            @if (!empty($rows))
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-3">
                    <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 p-4">
                        <span class="text-xs text-zinc-500 uppercase tracking-wider font-semibold">Total Stok Buku</span>
                        <div class="text-xl font-bold text-teal-700 dark:text-teal-400 mt-1">
                            {{ number_format($summary['total_system'] ?? 0) }}
                        </div>
                    </div>
                    <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 p-4">
                        <span class="text-xs text-zinc-500 uppercase tracking-wider font-semibold">Total Stok Nyata</span>
                        <div class="text-xl font-bold text-purple-700 dark:text-purple-400 mt-1">
                            {{ formatQuantity($summary['total_actual'] ?? 0) }}
                        </div>
                    </div>
                    <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 p-4">
                        <span class="text-xs text-zinc-500 uppercase tracking-wider font-semibold">Total Selisih</span>
                        @php $sDiff = $summary['total_diff'] ?? 0; @endphp
                        <div class="text-xl font-bold mt-1 {{ $sDiff < 0 ? 'text-rose-600' : ($sDiff > 0 ? 'text-amber-600' : 'text-emerald-600') }}">
                            {{ $sDiff > 0 ? '+' : '' }}{{ formatQuantity($sDiff) }}
                        </div>
                    </div>
                    <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 p-4">
                        <span class="text-xs text-zinc-500 uppercase tracking-wider font-semibold">Estimasi Tonase</span>
                        <div class="text-xl font-bold text-zinc-900 dark:text-white mt-1">
                            {{ number_format(($summary['total_weight_kg'] ?? 0) / 1000, 2) }} Ton
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- TAB 2: SIRKULASI BULANAN MATRIKS (SPREADSHEET MBAK YUL)    --}}
    {{-- ========================================================== --}}
    @if ($activeTab === 'monthly')
        @php
            $matrix = $this->monthlyCirculationData;
            $days = $matrix['days'] ?? [];
            $items = $matrix['items'] ?? [];
            $initialStocks = $matrix['initial_stocks'] ?? [];
            $dailyBook = $matrix['daily_book'] ?? [];
            $dailyActual = $matrix['daily_actual'] ?? [];
            $dailyDiff = $matrix['daily_diff'] ?? [];
            $dailyIn = $matrix['daily_in'] ?? [];
            $dailyOut = $matrix['daily_out'] ?? [];
            $totals = $matrix['totals'] ?? [];
        @endphp

        <div class="space-y-4">
            {{-- Toolbar Bulanan dengan x-date-picker dan x-tabs --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-4">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Bulan:</span>
                        <div class="w-44">
                            <x-date-picker wire:model.live="selectedMonth" type="month" variant="ios" :clearable="false" />
                        </div>
                    </div>

                    {{-- Mode Matriks Menggunakan Custom Component x-tabs --}}
                    <div>
                        <x-tabs :active="$monthlyMode" @tab-change="$wire.set('monthlyMode', $event.detail)">
                            <button type="button" class="x-tabs-btn" data-tab="matrix_in" @click="select('matrix_in', $el)">
                                Masuk (In)
                            </button>
                            <button type="button" class="x-tabs-btn" data-tab="matrix_out" @click="select('matrix_out', $el)">
                                Keluar (Out)
                            </button>
                            <button type="button" class="x-tabs-btn" data-tab="matrix_book" @click="select('matrix_book', $el)">
                                Stok Buku
                            </button>
                            <button type="button" class="x-tabs-btn" data-tab="matrix_opname" @click="select('matrix_opname', $el)">
                                Stok Gudang
                            </button>
                            <button type="button" class="x-tabs-btn" data-tab="matrix_diff" @click="select('matrix_diff', $el)">
                                Selisih
                            </button>
                        </x-tabs>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    @if ($isGlobal)
                        <flux:badge color="emerald" size="sm" icon="globe-alt">Mode Global (Gabungan Semua Gudang)</flux:badge>
                    @else
                        <div wire:loading wire:target="saveSingleMatrixOpname,saveSingleMatrixIn,saveSingleMatrixOut,saveSingleMatrixInitial,saveMatrixOpnames,saveMatrixIn,saveMatrixOut" class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 text-xs font-medium">
                            <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                            <span>Menyimpan...</span>
                        </div>
                        <div wire:loading.remove wire:target="saveSingleMatrixOpname,saveSingleMatrixIn,saveSingleMatrixOut,saveSingleMatrixInitial,saveMatrixOpnames,saveMatrixIn,saveMatrixOut" class="flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-xs font-medium">
                            <flux:icon.check class="w-3.5 h-3.5" />
                            <span>Tersimpan otomatis</span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Matriks Table Standar --}}
            <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
                <div class="overflow-x-auto max-h-[650px] relative">
                    <table class="w-full text-xs text-center border-collapse whitespace-nowrap">
                        <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20 shadow-xs">
                            <tr>
                                <th class="px-3 py-3 font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 w-12">
                                    TGL
                                </th>
                                @foreach ($items as $item)
                                    <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[85px]">
                                        <div>{{ $item->name }}</div>
                                        <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-white/5 font-mono text-[11px]">
                            @if ($monthlyMode === 'matrix_book')
                                {{-- Baris Stok Awal (tidak sticky agar ikut ter-scroll) --}}
                                <tr class="bg-amber-50/70 dark:bg-amber-950/20 text-[10px] text-amber-900 dark:text-amber-300 font-bold border-b border-zinc-200 dark:border-white/10">
                                    <td class="px-2 py-1.5 border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-amber-100/80 dark:bg-amber-900/40">
                                        AWAL
                                    </td>
                                    @foreach ($items as $item)
                                        <td class="px-1.5 py-1 border-r border-zinc-200 dark:border-white/10">
                                            @if (!$isGlobal && auth()->user()?->can('stock_mutations:create'))
                                                <input type="number" step="1"
                                                    wire:key="init-{{ $selectedMonth }}-{{ $item->id }}"
                                                    value="{{ (int) ($initialStocks[$item->id] ?? 0) }}"
                                                    x-on:change="$wire.saveSingleMatrixInitial({{ $item->id }}, $el.value)"
                                                    x-on:keydown.enter.prevent="$el.blur()"
                                                    class="w-full text-center py-0.5 text-[11px] font-bold rounded border border-transparent hover:border-amber-400/50 focus:border-amber-500 focus:bg-white dark:focus:bg-zinc-800 bg-transparent text-amber-900 dark:text-amber-300" />
                                            @else
                                                {{ number_format($initialStocks[$item->id] ?? 0) }}
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endif
                            @foreach ($days as $day)
                                <tr wire:key="matrix-row-{{ $monthlyMode }}-{{ $day }}" class="hover:bg-zinc-100/50 dark:hover:bg-white/5 transition-colors">
                                    {{-- Kolom Tanggal Sticky --}}
                                    <td class="px-3 py-1.5 font-bold border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                                        {{ $day }}
                                    </td>

                                    {{-- Kolom Setiap Item --}}
                                    @foreach ($items as $item)
                                        <td class="px-1.5 py-1 border-r border-zinc-200 dark:border-white/10">
                                            @if ($monthlyMode === 'matrix_opname')
                                                @php $act = $dailyActual[$day][$item->id] ?? null; @endphp
                                                @if ($isGlobal)
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                        {{ $act !== null ? formatQuantity($act) : '' }}
                                                    </span>
                                                @else
                                                    <input type="number" step="any"
                                                        wire:key="cell-opname-{{ $day }}-{{ $item->id }}"
                                                        value="{{ $matrixOpnames["{$day}_{$item->id}"] ?? '' }}"
                                                        x-on:change="$wire.saveSingleMatrixOpname('{{ $day }}_{{ $item->id }}', $el.value)"
                                                        x-on:keydown.enter.prevent="$el.blur()"
                                                        placeholder=""
                                                        class="w-full text-center py-1 text-xs font-semibold rounded-lg border border-transparent hover:border-zinc-300 dark:hover:border-zinc-700 focus:border-zinc-400 focus:bg-white dark:focus:bg-zinc-800 bg-transparent text-zinc-900 dark:text-zinc-100" />
                                                @endif
                                            @elseif ($monthlyMode === 'matrix_book')
                                                @php $b = $dailyBook[$day][$item->id] ?? 0; @endphp
                                                <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                    {{ number_format($b) }}
                                                </span>
                                            @elseif ($monthlyMode === 'matrix_diff')
                                                @php $d = $dailyDiff[$day][$item->id] ?? null; @endphp
                                                <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                    {{ $d === null ? '-' : ($d > 0 ? '+' . formatQuantity($d) : formatQuantity($d)) }}
                                                </span>
                                            @elseif ($monthlyMode === 'matrix_in')
                                                @if ($isGlobal)
                                                    @php $inVal = $dailyIn[$day][$item->id] ?? 0; @endphp
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                        {{ $inVal > 0 ? number_format($inVal) : '' }}
                                                    </span>
                                                @else
                                                    <input type="number" step="any"
                                                        wire:key="cell-in-{{ $day }}-{{ $item->id }}"
                                                        value="{{ $matrixInInputs["{$day}_{$item->id}"] ?? '' }}"
                                                        x-on:change="$wire.saveSingleMatrixIn('{{ $day }}_{{ $item->id }}', $el.value)"
                                                        x-on:keydown.enter.prevent="$el.blur()"
                                                        placeholder=""
                                                        class="w-full text-center py-1 text-xs font-semibold rounded-lg border border-transparent hover:border-zinc-300 dark:hover:border-zinc-700 focus:border-zinc-400 focus:bg-white dark:focus:bg-zinc-800 bg-transparent text-zinc-900 dark:text-zinc-100" />
                                                @endif
                                            @elseif ($monthlyMode === 'matrix_out')
                                                @if ($isGlobal)
                                                    @php $outVal = $dailyOut[$day][$item->id] ?? 0; @endphp
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                        {{ $outVal > 0 ? number_format($outVal) : '' }}
                                                    </span>
                                                @else
                                                    <input type="number" step="any"
                                                        wire:key="cell-out-{{ $day }}-{{ $item->id }}"
                                                        value="{{ $matrixOutInputs["{$day}_{$item->id}"] ?? '' }}"
                                                        x-on:change="$wire.saveSingleMatrixOut('{{ $day }}_{{ $item->id }}', $el.value)"
                                                        x-on:keydown.enter.prevent="$el.blur()"
                                                        placeholder=""
                                                        class="w-full text-center py-1 text-xs font-semibold rounded-lg border border-transparent hover:border-zinc-300 dark:hover:border-zinc-700 focus:border-zinc-400 focus:bg-white dark:focus:bg-zinc-800 bg-transparent text-zinc-900 dark:text-zinc-100" />
                                                @endif
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-zinc-100 dark:bg-zinc-800 font-bold text-[11px] border-t-2 border-zinc-300 dark:border-white/20 sticky bottom-0 z-20">
                            <tr>
                                <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-200 dark:bg-zinc-700">
                                    {{ $monthlyMode === 'matrix_in' ? 'TOT IN' : ($monthlyMode === 'matrix_out' ? 'TOT OUT' : 'AKHIR') }}
                                </td>
                                @foreach ($items as $item)
                                    <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10">
                                        @if ($monthlyMode === 'matrix_in')
                                            <span class="text-emerald-700 dark:text-emerald-400">
                                                {{ ($totals['in'][$item->id] ?? 0) > 0 ? number_format($totals['in'][$item->id]) : '' }}
                                            </span>
                                        @elseif ($monthlyMode === 'matrix_out')
                                            <span class="text-blue-700 dark:text-blue-400">
                                                {{ ($totals['out'][$item->id] ?? 0) > 0 ? number_format($totals['out'][$item->id]) : '' }}
                                            </span>
                                        @else
                                            <span class="text-teal-700 dark:text-teal-400">
                                                {{ number_format($totals['ending_book'][$item->id] ?? 0) }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- TAB 3: BUKU MUTASI (LEDGER AUDIT TRAIL)                    --}}
    {{-- ========================================================== --}}
    @if ($activeTab === 'ledger')
        <div class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <flux:heading size="lg">Riwayat Mutasi Gudang</flux:heading>
                    <flux:badge size="sm" color="zinc" class="rounded-full">
                        {{ $this->ledgerMutations->total() }} Transaksi
                    </flux:badge>
                </div>

                <div class="flex items-center gap-2">
                    <flux:input wire:model.live.debounce.300ms="search" placeholder="Cari barang / kode..." icon="magnifying-glass" size="sm" class="w-64" />
                    @if (!$isGlobal)
                        <flux:button href="{{ route('stock-mutations.ledger', $warehouse->id) }}" wire:navigate size="sm" variant="outline" icon="arrow-top-right-on-square">
                            Buka Halaman Penuh
                        </flux:button>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
                <flux:table class="[&_th:first-child]:!ps-6 [&_td:first-child]:!ps-6 [&_th:last-child]:!pe-6 [&_td:last-child]:!pe-6">
                    <flux:table.columns>
                        <flux:table.column>Tanggal</flux:table.column>
                        @if ($isGlobal)
                            <flux:table.column>Gudang</flux:table.column>
                        @endif
                        <flux:table.column>Barang</flux:table.column>
                        <flux:table.column>Tipe</flux:table.column>
                        <flux:table.column>Jumlah</flux:table.column>
                        <flux:table.column>Keterangan / Referensi</flux:table.column>
                        <flux:table.column>Petugas</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse ($this->ledgerMutations as $mut)
                            <flux:table.row :key="$mut->id">
                                <flux:table.cell class="whitespace-nowrap font-mono text-xs">
                                    {{ $mut->mutation_date ? \Carbon\Carbon::parse($mut->mutation_date)->format('d/m/Y') : $mut->created_at->format('d/m/Y') }}
                                </flux:table.cell>
                                @if ($isGlobal)
                                    <flux:table.cell>
                                        <flux:badge color="zinc" size="sm">{{ $mut->warehouse?->name ?? '-' }}</flux:badge>
                                    </flux:table.cell>
                                @endif
                                <flux:table.cell>
                                    <div class="font-medium text-zinc-900 dark:text-white">{{ $mut->item?->name }}</div>
                                    <div class="text-[11px] text-zinc-400 font-mono">{{ $mut->item?->code }}</div>
                                </flux:table.cell>
                                <flux:table.cell>
                                    @if ($mut->type === 'in')
                                        <flux:badge color="emerald" size="sm">Masuk</flux:badge>
                                    @elseif ($mut->type === 'out')
                                        <flux:badge color="blue" size="sm">Keluar</flux:badge>
                                    @else
                                        <flux:badge color="amber" size="sm">Penyesuaian</flux:badge>
                                    @endif
                                </flux:table.cell>
                                <flux:table.cell class="font-bold">
                                    <span class="{{ $mut->type === 'in' ? 'text-emerald-600' : ($mut->type === 'out' ? 'text-blue-600' : 'text-amber-600') }}">
                                        {{ $mut->type === 'in' ? '+' : ($mut->type === 'out' ? '-' : '') }}{{ number_format($mut->quantity) }}
                                    </span>
                                </flux:table.cell>
                                <flux:table.cell class="text-xs text-zinc-600 dark:text-zinc-400">
                                    <div>{{ $mut->notes ?: ($mut->sender_name ?: ($mut->transaction_category ?: '')) }}</div>
                                </flux:table.cell>
                                <flux:table.cell class="text-xs text-zinc-500">
                                    {{ $mut->user?->name ?? 'Sistem' }}
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="6" class="py-12">
                                    <div class="flex flex-col items-center justify-center text-center">
                                        <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-3 mb-4">
                                            <flux:icon.folder-open class="w-6 h-6 text-zinc-500 dark:text-zinc-400" />
                                        </div>
                                        <flux:heading size="lg">Belum ada mutasi</flux:heading>
                                        <flux:text class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">
                                            Belum ada catatan mutasi pada gudang ini.
                                        </flux:text>
                                    </div>
                                </flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
            </div>

            <div class="mt-4">
                {{ $this->ledgerMutations->links() }}
            </div>
        </div>
    @endif

    {{-- ========================================================== --}}
    {{-- MODAL MUTASI MANUAL (MENGGUNAKAN X-SEARCHABLE-SELECT)       --}}
    {{-- ========================================================== --}}
    <flux:modal :closable="false" scroll="body" name="create-mutation-modal" class="md:w-96 !rounded-3xl">
        <form wire:submit.prevent="saveMutation" class="space-y-4">
            <div>
                <flux:heading size="lg">Tambah Mutasi Manual</flux:heading>
                <flux:subheading size="sm">Catat mutasi masuk, keluar, atau koreksi gudang.</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Tanggal Mutasi</flux:label>
                <x-date-picker wire:model="mutation_date" type="date" variant="ios" :clearable="false" placeholder="Pilih Tanggal" />
                <flux:error name="mutation_date" />
            </flux:field>

            <flux:field>
                <flux:label>Pilih Barang</flux:label>
                <x-searchable-select wire:model="item_id" :options="$this->itemOptions" variant="ios" :searchable="true" placeholder="Pilih barang..." />
                <flux:error name="item_id" />
            </flux:field>

            <flux:field>
                <flux:label>Jenis Mutasi</flux:label>
                <x-searchable-select wire:model.live="type" :options="$this->mutationTypeOptions" variant="ios" :searchable="false" placeholder="Pilih jenis..." />
                <flux:error name="type" />
            </flux:field>

            @if ($type === 'in' || $type === 'out')
                <flux:field>
                    <flux:label>Jumlah (Satuan / Ball / Pcs)</flux:label>
                    <flux:input type="number" wire:model="quantity" min="1" required />
                    <flux:error name="quantity" />
                </flux:field>
            @endif

            @if ($type === 'adjustment')
                <flux:field>
                    <flux:label>Stok Fisik Sebenarnya</flux:label>
                    <flux:input type="number" wire:model="physical_quantity" min="0" required />
                    <flux:error name="physical_quantity" />
                </flux:field>
            @endif

            @if ($type === 'in')
                <flux:field>
                    <flux:label>Nama Pengirim / Sumber (Opsional)</flux:label>
                    <flux:input type="text" wire:model="sender_name" placeholder="Pabrik / Supplier / Retur" />
                </flux:field>
            @endif

            @if ($type === 'out')
                <flux:field>
                    <flux:label>Kategori Transaksi / Tujuan (Opsional)</flux:label>
                    <flux:input type="text" wire:model="transaction_category" placeholder="Pengiriman / Rusak / Pemakaian" />
                </flux:field>
            @endif

            <flux:field>
                <flux:label>Catatan / Alasan</flux:label>
                <flux:textarea wire:model="notes" rows="2" placeholder="Keterangan tambahan..." />
            </flux:field>

            <div class="flex items-center justify-end gap-2 pt-2">
                <flux:modal.close>
                    <flux:button variant="ghost">Batal</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan Mutasi</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal :closable="false" scroll="body" name="confirm-daily-opname-modal" class="md:w-96 !rounded-3xl">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">Konfirmasi Selesai Hitung?</flux:heading>
                <flux:subheading class="mt-1">
                    Penghitungan stok tanggal <strong>{{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d M Y') }}</strong> untuk kategori ini akan ditandai <strong>Selesai</strong> dan dikunci agar checker tidak mengubah data lagi, serta terlihat di rekap Global.
                </flux:subheading>
            </div>
            <div class="flex flex-col gap-2 pt-2">
                <flux:button wire:click="confirmDailyCount" variant="primary" class="!rounded-full w-full bg-blue-600 hover:bg-blue-700 border-blue-600">
                    Ya, Selesai Hitung
                </flux:button>
                <flux:modal.close>
                    <flux:button variant="outline" class="!rounded-full w-full">Batal</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
</div>
