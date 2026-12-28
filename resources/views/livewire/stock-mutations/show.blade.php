<div class="space-y-4">
    <!-- Compact Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <flux:button href="{{ route('stock-mutations.index') }}" wire:navigate variant="filled" icon="arrow-left" class="shrink-0" title="Kembali" />
            <div class="min-w-0">
                <flux:heading size="lg" class="!font-bold truncate">
                    {{ $isGlobal ? 'Stok Global (Semua Gudang)' : $warehouse->name }}
                </flux:heading>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">
                    {{ $isGlobal ? 'Gabungan seluruh gudang (Mode Baca Saja)' : ($warehouse->description ?: 'Operasional & sirkulasi stok gudang') }}
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            {{-- <flux:button href="{{ $isGlobal ? route('stock-mutations.global.circulation.print', ['month' => $selectedMonth, 'category' => $selectedCategoryId]) : route('stock-mutations.circulation.print', ['warehouse' => $warehouse->id, 'month' => $selectedMonth, 'category' => $selectedCategoryId]) }}"
                target="_blank" variant="outline" icon="printer" title="Cetak Matriks" /> --}}

            @if (!$isGlobal)
                @can('stock_mutations:create')
                    <flux:button wire:click="openCreateModal" variant="primary" icon="plus" class="whitespace-nowrap">
                        Mutasi Manual
                    </flux:button>
                @endcan
            @endif
        </div>
    </div>

    <!-- Main Filter & Mode Row (Compact) -->
    <div class="grid grid-cols-2 lg:flex lg:items-center lg:justify-between gap-2.5 bg-zinc-50 dark:bg-zinc-900/60 p-3 rounded-2xl border border-zinc-200 dark:border-white/10">
        <div class="lg:w-44 min-w-0">
            <x-date-picker wire:model.live="selectedMonth" type="month" variant="ios" :clearable="false" />
        </div>
        <div class="lg:w-48 min-w-0">
            <x-searchable-select wire:model.live="selectedCategoryId" :options="$this->categoriesOptions" variant="ios" size="sm" :searchable="false" placeholder="Kategori" />
        </div>

        {{-- Main Mode Tabs --}}
        <div class="col-span-2 lg:ml-auto max-w-full overflow-x-auto">
            <x-tabs :active="$activeTab" :full="true" @tab-change="$wire.set('activeTab', $event.detail)">
                @if (!$isGlobal)
                    <button type="button" class="x-tabs-btn" data-tab="daily" @click="select('daily', $el)">
                        Input Harian
                    </button>
                @endif
                <button type="button" class="x-tabs-btn" data-tab="monthly" @click="select('monthly', $el)">
                    Sirkulasi Bulanan
                </button>
                <button type="button" class="x-tabs-btn" data-tab="ledger" @click="select('ledger', $el)">
                    Buku Mutasi
                </button>
            </x-tabs>
        </div>
    </div>

    {{-- TAB: INPUT HARIAN CEPAT (STOK GUDANG / OPNAME) — NYAMAN DI HP --}}
    @if ($activeTab === 'daily' && !$isGlobal)
        @php
            $dMatrix = $this->monthlyCirculationData;
            $dItems = $dMatrix['items'] ?? [];
            $dDay = (int) \Carbon\Carbon::parse($selectedDate ?: now())->format('j');
            $dBookMap = $dMatrix['daily_book'][$dDay] ?? [];
        @endphp
        <div class="rounded-2xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-white/10 overflow-hidden shadow-sm">
            <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-40 shrink-0">
                        <x-date-picker wire:model.live="selectedDate" type="date" variant="ios" :clearable="false" />
                    </div>
                </div>
                <div class="shrink-0">
                    <div wire:loading wire:target="dailyOpnames,selectedDate" class="flex items-center gap-1.5 text-amber-600 dark:text-amber-400 text-xs font-medium">
                        <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                        <span>Menyimpan...</span>
                    </div>
                    <div wire:loading.remove wire:target="dailyOpnames,selectedDate" class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 text-xs font-medium">
                        <flux:icon.check-circle class="w-4 h-4" />
                        <span class="hidden sm:inline">Tersimpan otomatis</span>
                    </div>
                </div>
            </div>

            <div class="divide-y divide-zinc-200/70 dark:divide-white/5">
                @forelse ($dItems as $item)
                    @php
                        $bookVal = (float) ($dBookMap[$item->id] ?? 0);
                        $rawActual = $dailyOpnames[$item->id] ?? '';
                        $hasActual = $rawActual !== '' && $rawActual !== null;
                        $diffVal = $hasActual ? round((float) $rawActual - $bookVal, 2) : null;
                    @endphp
                    <div wire:key="daily-op-row-{{ $item->id }}-{{ $selectedDate }}" class="px-4 py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">{{ $item->name }}</div>
                            <div class="text-[11px] text-zinc-500 dark:text-zinc-400 flex items-center gap-2 mt-0.5">
                                <span class="lowercase">({{ $item->code }})</span>
                                <span>&bull;</span>
                                <span>Buku: <strong class="font-mono text-zinc-700 dark:text-zinc-200">{{ formatQuantity($bookVal) }}</strong></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if ($diffVal !== null)
                                <span class="px-2 py-1 rounded-full text-[11px] font-bold font-mono {{ $diffVal == 0 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : ($diffVal > 0 ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400' : 'bg-rose-500/15 text-rose-600 dark:text-rose-400') }}">
                                    {{ $diffVal > 0 ? '+' : '' }}{{ formatQuantity($diffVal) }}
                                </span>
                            @endif
                            <input
                                type="number"
                                step="any"
                                min="0"
                                inputmode="decimal"
                                wire:key="daily-op-in-{{ $item->id }}-{{ $selectedDate }}"
                                wire:model.live.blur="dailyOpnames.{{ $item->id }}"
                                x-on:keydown.enter.prevent="$el.blur()"
                                placeholder="Isi fisik"
                                class="w-24 text-center py-2 px-2.5 text-sm font-bold font-mono rounded-xl border border-zinc-200 dark:border-zinc-700 bg-zinc-50 dark:bg-zinc-800 text-zinc-900 dark:text-white focus:border-accent focus:ring-1 focus:ring-accent focus:bg-white dark:focus:bg-zinc-900 transition-colors"
                            />
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-sm text-zinc-500">
                        Pilih kategori barang di atas untuk mulai mengisi stok gudang.
                    </div>
                @endforelse
            </div>
        </div>
    @endif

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

        <div class="space-y-4" x-data="{ mode: @js($monthlyMode) }">
            {{-- Toolbar Mode Matriks (Instant client-side x-tabs) --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="w-full lg:w-auto max-w-full overflow-x-auto">
                    <x-tabs :active="$monthlyMode" @tab-change="(() => { const m = $event.detail; requestAnimationFrame(() => requestAnimationFrame(() => mode = m)); })()">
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

            {{-- Matriks Table Standar (5 mode instant client-side x-show) --}}
            <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
                {{-- Header Judul Tab Aktif + Status Auto-save --}}
                <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-5 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <flux:icon.table-cells class="w-4 h-4 text-zinc-400 shrink-0" />
                        <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate"
                            x-text="({ matrix_in: 'Masuk (In)', matrix_out: 'Keluar (Out)', matrix_book: 'Stok Buku', matrix_opname: 'Stok Gudang', matrix_diff: 'Selisih (Gudang - Buku)' }[mode] || mode)"></span>
                    </div>
                    @if (!$isGlobal)
                        <div class="shrink-0">
                            <div wire:loading wire:target="saveSingleMatrixOpname,saveSingleMatrixIn,saveSingleMatrixOut,saveSingleMatrixInitial,saveMatrixOpnames,saveMatrixIn,saveMatrixOut" class="flex items-center gap-1.5 text-amber-600 dark:text-amber-400 text-xs font-medium">
                                <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                                <span>Menyimpan...</span>
                            </div>
                            <div wire:loading.remove wire:target="saveSingleMatrixOpname,saveSingleMatrixIn,saveSingleMatrixOut,saveSingleMatrixInitial,saveMatrixOpnames,saveMatrixIn,saveMatrixOut" class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 text-xs font-medium">
                                <flux:icon.check-circle class="w-4 h-4" />
                                <span class="hidden sm:inline">Tersimpan otomatis</span>
                            </div>
                        </div>
                    @endif
                </div>
                @foreach (['matrix_in', 'matrix_out', 'matrix_book', 'matrix_opname', 'matrix_diff'] as $modeKey)
                    <div x-show="mode === '{{ $modeKey }}'" @if($modeKey !== $monthlyMode) style="display: none; contain: layout paint;" @else style="contain: layout paint;" @endif class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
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
                                @if ($modeKey === 'matrix_book')
                                    {{-- Baris Stok Awal (tidak sticky agar ikut ter-scroll) --}}
                                    <tr class="bg-amber-50/70 dark:bg-amber-950/20 text-[10px] text-amber-900 dark:text-amber-300 font-bold border-b border-zinc-200 dark:border-white/10">
                                        <td class="px-2 py-1.5 border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-amber-100/80 dark:bg-amber-900/40">
                                            AWAL
                                        </td>
                                        @foreach ($items as $item)
                                            <td class="px-1.5 py-1.5 border-r border-zinc-200 dark:border-white/10">
                                                {{ number_format($initialStocks[$item->id] ?? 0) }}
                                            </td>
                                        @endforeach
                                    </tr>
                                @endif
                                @foreach ($days as $day)
                                    <tr wire:key="matrix-row-{{ $modeKey }}-{{ $day }}" class="hover:bg-zinc-100/50 dark:hover:bg-white/5">
                                        {{-- Kolom Tanggal Sticky --}}
                                        <td class="px-3 py-1.5 font-bold border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                                            {{ $day }}
                                        </td>

                                        {{-- Kolom Setiap Item --}}
                                        @foreach ($items as $item)
                                            <td class="px-1.5 py-1 border-r border-zinc-200 dark:border-white/10">
                                                @if ($modeKey === 'matrix_opname')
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
                                                @elseif ($modeKey === 'matrix_book')
                                                    @php $b = $dailyBook[$day][$item->id] ?? 0; @endphp
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                        {{ number_format($b) }}
                                                    </span>
                                                @elseif ($modeKey === 'matrix_diff')
                                                    @php $d = $dailyDiff[$day][$item->id] ?? null; @endphp
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                        {{ $d === null ? '-' : ($d > 0 ? '+' . formatQuantity($d) : formatQuantity($d)) }}
                                                    </span>
                                                @elseif ($modeKey === 'matrix_in')
                                                    @php $inVal = $dailyIn[$day][$item->id] ?? 0; @endphp
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                        {{ $inVal > 0 ? number_format($inVal) : '' }}
                                                    </span>
                                                @elseif ($modeKey === 'matrix_out')
                                                    @php $outVal = $dailyOut[$day][$item->id] ?? 0; @endphp
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                        {{ $outVal > 0 ? number_format($outVal) : '' }}
                                                    </span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-zinc-100 dark:bg-zinc-800 font-bold text-[11px] border-t-2 border-zinc-300 dark:border-white/20 sticky bottom-0 z-20">
                                <tr>
                                    <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-200 dark:bg-zinc-700">
                                        {{ $modeKey === 'matrix_in' ? 'TOT IN' : ($modeKey === 'matrix_out' ? 'TOT OUT' : 'AKHIR') }}
                                    </td>
                                    @foreach ($items as $item)
                                        <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10">
                                            @if ($modeKey === 'matrix_in')
                                                <span class="text-emerald-700 dark:text-emerald-400">
                                                    {{ ($totals['in'][$item->id] ?? 0) > 0 ? number_format($totals['in'][$item->id]) : '' }}
                                                </span>
                                            @elseif ($modeKey === 'matrix_out')
                                                <span class="text-blue-700 dark:text-blue-400">
                                                    {{ ($totals['out'][$item->id] ?? 0) > 0 ? number_format($totals['out'][$item->id]) : '' }}
                                                </span>
                                            @elseif ($modeKey === 'matrix_opname')
                                                @php
                                                    $lastActual = null;
                                                    foreach ($days as $dy) {
                                                        $v = $dailyActual[$dy][$item->id] ?? null;
                                                        if ($v !== null) {
                                                            $lastActual = (float) $v;
                                                        }
                                                    }
                                                @endphp
                                                <span class="text-teal-700 dark:text-teal-400">
                                                    {{ $lastActual !== null ? number_format($lastActual) : '-' }}
                                                </span>
                                            @elseif ($modeKey === 'matrix_diff')
                                                @php
                                                    $lastDiffVal = null;
                                                    foreach ($days as $dy) {
                                                        $dv = $dailyDiff[$dy][$item->id] ?? null;
                                                        if ($dv !== null) {
                                                            $lastDiffVal = (float) $dv;
                                                        }
                                                    }
                                                @endphp
                                                @if ($lastDiffVal === null)
                                                    <span class="text-zinc-400">-</span>
                                                @elseif ($lastDiffVal > 0)
                                                    <span class="text-amber-600 dark:text-amber-400">+{{ number_format($lastDiffVal) }}</span>
                                                @elseif ($lastDiffVal < 0)
                                                    <span class="text-rose-600 dark:text-rose-400">{{ number_format($lastDiffVal) }}</span>
                                                @else
                                                    <span class="text-zinc-500 dark:text-zinc-400">0</span>
                                                @endif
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
                @endforeach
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
                        @if (!$isGlobal)
                            @canany(['stock_mutations:update', 'stock_mutations:delete'])
                                <flux:table.column class="text-right">Aksi</flux:table.column>
                            @endcanany
                        @endif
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
                                @if (!$isGlobal)
                                    @canany(['stock_mutations:update', 'stock_mutations:delete'])
                                        <flux:table.cell class="text-right whitespace-nowrap">
                                            @if (is_null($mut->reference_type))
                                                <div class="inline-flex items-center gap-1">
                                                    @can('stock_mutations:update')
                                                        <flux:button wire:click="openEditMutation({{ $mut->id }})" size="xs" variant="ghost" icon="pencil-square" title="Edit Mutasi" />
                                                    @endcan
                                                    @can('stock_mutations:delete')
                                                        <flux:button wire:click="deleteManualMutation({{ $mut->id }})" wire:confirm="Hapus mutasi manual ini dan balikkan stok gudang?" size="xs" variant="ghost" icon="trash" class="text-red-500 hover:text-red-600" title="Hapus Mutasi" />
                                                    @endcan
                                                </div>
                                            @else
                                                <span class="text-[10px] text-zinc-400">Otomatis</span>
                                            @endif
                                        </flux:table.cell>
                                    @endcanany
                                @endif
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

    {{-- Modal Edit Mutasi Manual --}}
    <flux:modal :closable="false" scroll="body" name="edit-mutation-modal" class="md:w-96 !rounded-3xl">
        <form wire:submit="updateManualMutation" class="space-y-4">
            <div>
                <flux:heading size="lg">Edit Mutasi Manual</flux:heading>
                <flux:subheading>Perubahan jumlah otomatis menyesuaikan stok gudang.</flux:subheading>
            </div>

            <flux:field>
                <flux:label>Tanggal</flux:label>
                <x-date-picker wire:model="editMutationDate" type="date" variant="ios" :clearable="false" />
                <flux:error name="editMutationDate" />
            </flux:field>

            <flux:field>
                <flux:label>Jumlah (Pcs)</flux:label>
                <flux:input type="number" min="1" step="1" wire:model="editQuantity" />
                <flux:error name="editQuantity" />
            </flux:field>

            <flux:field>
                <flux:label>Keterangan</flux:label>
                <flux:input wire:model="editNotes" placeholder="Catatan mutasi..." />
                <flux:error name="editNotes" />
            </flux:field>

            <div class="flex flex-col gap-2 pt-2">
                <flux:button type="submit" variant="primary" class="w-full !rounded-full">Simpan Perubahan</flux:button>
                <flux:modal.close>
                    <flux:button type="button" variant="outline" class="w-full !rounded-full">Batal</flux:button>
                </flux:modal.close>
            </div>
        </form>
    </flux:modal>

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