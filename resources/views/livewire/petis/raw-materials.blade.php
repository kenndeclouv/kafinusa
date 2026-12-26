<div class="space-y-6 pb-28 sm:pb-8">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                {{-- <flux:badge color="amber" size="sm" icon="fire">Produksi Petis</flux:badge> --}}
                <flux:heading size="xl" class="font-bold">Sirkulasi Bahan Baku Petis</flux:heading>
            </div>
            <flux:subheading size="sm" class="mt-1">
                Catat pemakaian produksi harian, pembelian masuk, penjualan, dan opname stok 9 bahan baku petis.
            </flux:subheading>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            {{-- Auto-save status indicator --}}
            {{-- <div class="flex items-center px-3 py-1.5 rounded-full bg-zinc-100 dark:bg-zinc-800 border border-zinc-200 dark:border-white/10 shadow-2xs">
                <div wire:loading class="flex items-center gap-1.5 text-xs text-amber-600 dark:text-amber-400 font-medium">
                    <flux:icon name="arrow-path" class="w-3.5 h-3.5 animate-spin" />
                    <span>Menyimpan otomatis...</span>
                </div>
                <div wire:loading.remove class="flex items-center gap-1.5 text-xs text-emerald-600 dark:text-emerald-400 font-medium">
                    <flux:icon name="check-circle" class="w-3.5 h-3.5" />
                    <span>Tersimpan otomatis</span>
                </div>
            </div> --}}

            {{-- <flux:button variant="ghost" icon="printer"
                :href="route('petis.raw-materials.print', ['warehouse' => $warehouse_id, 'month' => $month])"
                target="_blank">
                Cetak Laporan
            </flux:button> --}}
        </div>
    </div>

    {{-- Mode Selector Tabs: Input Harian vs Tabel 1 Bulan (dikomentari, langsung tampil Excel) --}}
    {{-- <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <x-tabs :active="$viewMode" @tab-change="$wire.set('viewMode', $event.detail)">
            <button type="button" class="x-tabs-btn" data-tab="daily" @click="select('daily', $el)">
                <span class="font-semibold">Input Harian</span>
            </button>
            <button type="button" class="x-tabs-btn" data-tab="monthly" @click="select('monthly', $el)">
                <span class="font-semibold">Tabel 1 Bulan (Excel)</span>
            </button>
        </x-tabs>
    </div> --}}

    @php
        $m = $monthlyData;
        $items = $rawItems;
        $days = $m['days'] ?? [];
        $initialStocks = $m['initial_stocks'] ?? [];
        $finalStocks = $m['final_stocks'] ?? [];
        $totals = $m['totals'] ?? [];
    @endphp

    {{-- ============================================================== --}}
    {{-- MODE 1: WORKSTATION INPUT HARIAN                               --}}
    {{-- ============================================================== --}}
    @if ($viewMode === 'daily')
        @php
            $isToday = $selectedDate === \Carbon\Carbon::today()->format('Y-m-d');
            $isFriday = \Carbon\Carbon::parse($selectedDate)->isFriday();
            $dayData = $days[$selectedDay] ?? null;
        @endphp

        {{-- Date Navigator Bar --}}
        <div class="bg-white dark:bg-zinc-900 rounded-3xl border border-zinc-200 dark:border-white/10 p-3.5 sm:p-4 shadow-xs space-y-3 sm:space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <button type="button" wire:click="prevDay" title="Hari Sebelumnya"
                        class="p-2.5 rounded-xl border border-zinc-200 dark:border-white/10 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-600 dark:text-zinc-300 active:scale-95 shadow-2xs cursor-pointer shrink-0">
                        <flux:icon.chevron-left class="w-4 h-4" />
                    </button>

                    <div class="flex-1 sm:w-60 sm:flex-initial min-w-0">
                        <x-date-picker wire:model.live="selectedDate" type="date" variant="ios" :clearable="false" />
                    </div>

                    <button type="button" wire:click="nextDay" title="Hari Berikutnya"
                        class="p-2.5 rounded-xl border border-zinc-200 dark:border-white/10 hover:bg-zinc-100 dark:hover:bg-zinc-800 text-zinc-600 dark:text-zinc-300 active:scale-95 shadow-2xs cursor-pointer shrink-0">
                        <flux:icon.chevron-right class="w-4 h-4" />
                    </button>
                </div>

                <div class="flex items-center justify-between sm:justify-end gap-2 text-xs text-zinc-500 pt-2 border-t border-zinc-100 dark:border-white/5 sm:border-t-0 sm:pt-0">
                    <div class="flex items-center gap-1.5">
                        @if ($isFriday)
                            <flux:badge color="zinc" size="sm">Jumat (Libur)</flux:badge>
                        @endif
                        @if ($isToday)
                            <flux:badge color="zinc" size="sm">Hari Ini</flux:badge>
                        @else
                            <flux:button size="sm" variant="subtle" wire:click="setToday" class="text-xs">
                                Ke Hari Ini
                            </flux:button>
                        @endif
                    </div>

                    <div class="text-zinc-700 dark:text-zinc-300 font-medium">
                        <span>{{ $selectedDateFormatted }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Banner Sesi Masak Hari Ini (Koneksi Dapur & Bahan Baku) --}}
        @if ($todayCookingSessions > 0)
            <div class="p-3.5 rounded-2xl bg-zinc-50 dark:bg-zinc-900 border border-zinc-200 dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 text-xs">
                <div>
                    <span class="font-bold text-zinc-900 dark:text-white">Aktivitas Dapur Masak Hari Ini:</span>
                    <span class="text-zinc-600 dark:text-zinc-300 ml-1">Tercatat <strong>{{ formatQuantity($todayCookingSessions) }} Sesi Masakan</strong> petis pada tanggal ini.</span>
                </div>
                @can('petis_cookings:read')
                    <a href="{{ route('petis.cookings.index') }}" wire:navigate class="text-xs font-semibold text-zinc-700 dark:text-zinc-300 hover:underline shrink-0 self-end sm:self-auto">
                        Lihat Masakan &rarr;
                    </a>
                @endcan
            </div>
        @endif

        {{-- Sub-Tab Aksi Harian (Segmented Control Swipeable) --}}
        <div class="overflow-x-auto max-w-full pb-1 -mx-1 px-1 no-scrollbar">
            <x-tabs :active="$dailyTab" @tab-change="$wire.set('dailyTab', $event.detail)" class="min-w-max">
                <button type="button" class="x-tabs-btn" data-tab="usage" @click="select('usage', $el)">
                    <span class="text-xs sm:text-sm sm:hidden">Pemakaian</span>
                    <span class="text-xs sm:text-sm hidden sm:inline">Pemakaian Masak</span>
                </button>
                <button type="button" class="x-tabs-btn" data-tab="purchase" @click="select('purchase', $el)">
                    <span class="text-xs sm:text-sm sm:hidden">Pembelian</span>
                    <span class="text-xs sm:text-sm hidden sm:inline">Pembelian Masuk</span>
                </button>
                <button type="button" class="x-tabs-btn" data-tab="sale" @click="select('sale', $el)">
                    <span class="text-xs sm:text-sm sm:hidden">Penjualan</span>
                    <span class="text-xs sm:text-sm hidden sm:inline">Penjualan Keluar</span>
                </button>
                <button type="button" class="x-tabs-btn" data-tab="opname" @click="select('opname', $el)">
                    <span class="text-xs sm:text-sm sm:hidden">Opname & Selisih</span>
                    <span class="text-xs sm:text-sm hidden sm:inline">Opname Fisik & Selisih</span>
                </button>
            </x-tabs>
        </div>

        {{-- Grid Kartu 9 Bahan Baku --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($items as $item)
                @php
                    $itemId = $item->id;
                    $currentStock = (float)($currentWarehouseStocks[$itemId] ?? 0);
                    $bookStock = (float)($dayData['book_stock'][$itemId] ?? 0);
                    $opVal = $grid['opname'][$selectedDay][$itemId] ?? '';
                    $diff = ($opVal !== '' && $opVal !== null) ? ($bookStock - (float)$opVal) : null;
                @endphp
                <div class="bg-white dark:bg-zinc-900 rounded-3xl border border-zinc-200 dark:border-white/10 p-4 shadow-xs space-y-3border-color,box-shadow] hover:border-zinc-300 dark:hover:border-zinc-700">
                    {{-- Header Bahan --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-bold text-sm text-zinc-900 dark:text-white block leading-tight truncate">{{ $item->name }}</span>
                            <span class="text-[11px] text-zinc-400 font-mono truncate block">Kode: {{ $item->code ?? '-' }} &bull; Satuan: {{ $item->unit }}</span>
                        </div>

                        {{-- Badge Stok --}}
                        <div class="text-right shrink-0">
                            <span class="text-[10px] text-zinc-400 uppercase tracking-wider block">S. Awal: {{ formatQuantity($initialStocks[$itemId] ?? 0) }} {{ $item->unit }}</span>
                            <span class="text-xs font-mono font-bold text-zinc-800 dark:text-zinc-200">
                                Gudang: {{ formatQuantity($currentStock) }} {{ $item->unit }}
                            </span>
                        </div>
                    </div>

                    {{-- Input Sesuai Tab Aksi Harian --}}
                    @if ($dailyTab === 'usage')
                        <div class="p-3 rounded-2xl bg-zinc-50 dark:bg-zinc-800/40 border border-zinc-200 dark:border-white/10 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-zinc-800 dark:text-zinc-200">Pemakaian Masak</span>
                                <span class="text-[11px] text-zinc-400">Satuan: {{ $item->unit }}</span>
                            </div>
                            <div class="bg-white dark:bg-zinc-800/90 rounded-xl px-2 py-0.5 border border-zinc-200 dark:border-white/10 shadow-2xs">
                                <x-stepper
                                    step="1"
                                    min="0"
                                    placeholder="0"
                                    variant="ios"
                                    wire:key="daily-raw-use-{{ $selectedDay }}-{{ $itemId }}"
                                    wire:model.live.blur="grid.usage.{{ $selectedDay }}.{{ $itemId }}" x-on:keydown.enter.prevent="$el.blur()"
                                />
                            </div>
                        </div>

                    @elseif ($dailyTab === 'purchase')
                        <div class="p-3 rounded-2xl bg-zinc-50 dark:bg-zinc-800/40 border border-zinc-200 dark:border-white/10 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-zinc-800 dark:text-zinc-200">Pembelian / Kiriman Masuk</span>
                                <span class="text-[11px] text-zinc-400">Satuan: {{ $item->unit }}</span>
                            </div>
                            <div class="bg-white dark:bg-zinc-800/90 rounded-xl px-2 py-0.5 border border-zinc-200 dark:border-white/10 shadow-2xs">
                                <x-stepper
                                    step="1"
                                    min="0"
                                    placeholder="0"
                                    variant="ios"
                                    wire:key="daily-raw-pur-{{ $selectedDay }}-{{ $itemId }}"
                                    wire:model.live.blur="grid.purchase.{{ $selectedDay }}.{{ $itemId }}" x-on:keydown.enter.prevent="$el.blur()"
                                />
                            </div>
                        </div>

                    @elseif ($dailyTab === 'sale')
                        <div class="p-3 rounded-2xl bg-zinc-50 dark:bg-zinc-800/40 border border-zinc-200 dark:border-white/10 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-zinc-800 dark:text-zinc-200">Penjualan Bahan Keluar</span>
                                <span class="text-[11px] text-zinc-400">Satuan: {{ $item->unit }}</span>
                            </div>
                            <div class="bg-white dark:bg-zinc-800/90 rounded-xl px-2 py-0.5 border border-zinc-200 dark:border-white/10 shadow-2xs">
                                <x-stepper
                                    step="1"
                                    min="0"
                                    placeholder="0"
                                    variant="ios"
                                    wire:key="daily-raw-sal-{{ $selectedDay }}-{{ $itemId }}"
                                    wire:model.live.blur="grid.sale.{{ $selectedDay }}.{{ $itemId }}" x-on:keydown.enter.prevent="$el.blur()"
                                />
                            </div>
                        </div>

                    @elseif ($dailyTab === 'opname')
                        <div class="p-3 rounded-2xl bg-zinc-50 dark:bg-zinc-800/40 border border-zinc-200 dark:border-white/10 space-y-2">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-zinc-800 dark:text-zinc-200">Stok Opname (Fisik)</span>
                                <span class="text-[11px] text-zinc-500 font-mono">
                                    Stok Buku: <strong>{{ formatQuantity($bookStock) }}</strong>
                                </span>
                            </div>
                            <div class="bg-white dark:bg-zinc-800/90 rounded-xl px-2 py-0.5 border border-zinc-200 dark:border-white/10 shadow-2xs">
                                <x-stepper
                                    step="1"
                                    min="0"
                                    placeholder="Belum opname"
                                    variant="ios"
                                    wire:key="daily-raw-op-{{ $selectedDay }}-{{ $itemId }}"
                                    wire:model.live.blur="grid.opname.{{ $selectedDay }}.{{ $itemId }}" x-on:keydown.enter.prevent="$el.blur()"
                                />
                            </div>
                            @if ($diff !== null)
                                <div class="flex items-center justify-between text-xs pt-1 border-t border-zinc-200 dark:border-white/10">
                                    <span class="text-zinc-500 text-[11px]">Selisih (Buku - Fisik):</span>
                                    <span class="font-mono font-bold text-xs text-zinc-800 dark:text-zinc-200">
                                        {{ $diff > 0 ? 'Kurang ' . formatQuantity($diff) : ($diff < 0 ? 'Surplus +' . formatQuantity(abs($diff)) : '0') }} {{ $item->unit }}
                                        ({{ $diff == 0 ? 'Sesuai' : ($diff > 0 ? 'Fisik Kurang' : 'Surplus Fisik') }})
                                    </span>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

    {{-- ============================================================== --}}
    {{-- MODE 2: TABEL 1 BULAN PENUH (MATRIKS SPREADSHEET EXCEL)        --}}
    {{-- ============================================================== --}}
    @else
        <div class="space-y-4" x-data="{ tab: @js(in_array($activeTab, ['purchase','usage','sale','stock','opname','selisih']) ? $activeTab : 'purchase') }">
            {{-- Toolbar Bulan & Tabs (Persis Stok Gudang, Instant 0 ms Alpine x-show) --}}
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider shrink-0">Bulan:</span>
                    <div class="w-44">
                        <x-date-picker wire:model.live="month" type="month" variant="ios" :clearable="false" />
                    </div>
                </div>

                <div class="w-full lg:w-auto max-w-full overflow-x-auto pb-0.5">
                    <x-tabs :active="in_array($activeTab, ['purchase','usage','sale','stock','opname','selisih']) ? $activeTab : 'purchase'" @tab-change="(() => { const t = $event.detail; requestAnimationFrame(() => requestAnimationFrame(() => tab = t)); })()" class="min-w-max">
                        <button type="button" class="x-tabs-btn" data-tab="purchase" @click="select('purchase', $el)">Pembelian</button>
                        <button type="button" class="x-tabs-btn" data-tab="usage" @click="select('usage', $el)">Pemakaian</button>
                        <button type="button" class="x-tabs-btn" data-tab="sale" @click="select('sale', $el)">Penjualan</button>
                        <button type="button" class="x-tabs-btn" data-tab="stock" @click="select('stock', $el)">Stok Buku</button>
                        <button type="button" class="x-tabs-btn" data-tab="opname" @click="select('opname', $el)">Stok Gudang</button>
                        <button type="button" class="x-tabs-btn" data-tab="selisih" @click="select('selisih', $el)">Selisih</button>
                    </x-tabs>
                </div>
            </div>

            {{-- Matriks Table Standar (Persis Stok Gudang — 6 tab instant client-side x-show) --}}
            <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
                {{-- Header Judul Tab Aktif + Status Auto-save --}}
                <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-5 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <flux:icon.table-cells class="w-4 h-4 text-zinc-400 shrink-0" />
                        <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate"
                            x-text="({ purchase: 'Pembelian (Masuk)', usage: 'Pemakaian Masak', sale: 'Penjualan Keluar', stock: 'Stok Buku', opname: 'Stok Gudang', selisih: 'Selisih (Gudang - Buku)' }[tab] || tab)"></span>
                    </div>
                    <div class="shrink-0">
                        <div wire:loading wire:target="grid,initial_stocks" class="flex items-center gap-1.5 text-amber-600 dark:text-amber-400 text-xs font-medium">
                            <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                            <span>Menyimpan...</span>
                        </div>
                        <div wire:loading.remove wire:target="grid,initial_stocks" class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 text-xs font-medium">
                            <flux:icon.check-circle class="w-4 h-4" />
                            <span class="hidden sm:inline">Tersimpan otomatis</span>
                        </div>
                    </div>
                </div>
                @foreach (['purchase', 'usage', 'sale', 'stock', 'opname', 'selisih'] as $tabKey)
                    <div x-show="tab === '{{ $tabKey }}'" @if($tabKey !== (in_array($activeTab, ['purchase','usage','sale','stock','opname','selisih']) ? $activeTab : 'purchase')) style="display: none; contain: layout paint;" @else style="contain: layout paint;" @endif class="overflow-x-auto max-h-[650px] relative">
                        <table class="w-full text-xs text-center border-collapse whitespace-nowrap">
                            <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20 shadow-xs">
                                <tr>
                                    <th class="px-3 py-3 font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 w-12">
                                        TGL
                                    </th>
                                    @foreach ($items as $item)
                                        <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[88px]">
                                            <div>{{ $item->name }}</div>
                                            <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->unit ?: ($item->code ?? '-') }})</div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-200 dark:divide-white/5 font-mono text-[11px]">
                                {{-- Baris AWAL hanya di tab Stok Buku (persis Stok Gudang, bisa langsung diedit) --}}
                                @if ($tabKey === 'stock')
                                    <tr class="bg-amber-50/70 dark:bg-amber-950/20 text-[10px] text-amber-900 dark:text-amber-300 font-bold border-b border-zinc-200 dark:border-white/10">
                                        <td class="px-2 py-1.5 border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-amber-100/80 dark:bg-amber-900/40">
                                            AWAL
                                        </td>
                                        @foreach ($items as $item)
                                            <td class="px-1 py-0.5 border-r border-zinc-200 dark:border-white/10">
                                                <input type="number" step="any" min="0"
                                                    wire:key="petis-awal-{{ $item->id }}"
                                                    wire:model.live.blur="initial_stocks.{{ $item->id }}"
                                                    x-on:keydown.enter.prevent="$el.blur()"
                                                    placeholder="0"
                                                    class="w-full text-center py-1 text-[11px] font-bold rounded-lg border border-transparent hover:border-amber-400/60 focus:border-amber-500 focus:bg-white dark:focus:bg-zinc-800 bg-transparent text-amber-900 dark:text-amber-200" />
                                            </td>
                                        @endforeach
                                    </tr>
                                @endif

                                @foreach ($days as $day => $dData)
                                    <tr wire:key="petis-row-{{ $tabKey }}-{{ $day }}" class="hover:bg-zinc-100/50 dark:hover:bg-white/5 transition-colors">
                                        <td class="px-3 py-1.5 font-bold border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900 {{ $dData['is_friday'] ? 'text-rose-500' : '' }}">
                                            {{ $day }}
                                        </td>

                                        @foreach ($items as $item)
                                            <td class="px-1.5 py-1 border-r border-zinc-200 dark:border-white/10">
                                                @if (in_array($tabKey, ['purchase', 'usage', 'sale', 'opname'], true))
                                                    <input type="number" step="any" min="0"
                                                        wire:key="petis-cell-{{ $tabKey }}-{{ $day }}-{{ $item->id }}"
                                                        wire:model.live.blur="grid.{{ $tabKey }}.{{ $day }}.{{ $item->id }}"
                                                        x-on:keydown.enter.prevent="$el.blur()"
                                                        placeholder=""
                                                        class="w-full text-center py-1 text-xs font-semibold rounded-lg border border-transparent hover:border-zinc-300 dark:hover:border-zinc-700 focus:border-zinc-400 focus:bg-white dark:focus:bg-zinc-800 bg-transparent text-zinc-900 dark:text-zinc-100" />
                                                @elseif ($tabKey === 'stock')
                                                    @php $b = $dData['book_stock'][$item->id] ?? 0; @endphp
                                                    <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                        {{ formatQuantity($b) }}
                                                    </span>
                                                @elseif ($tabKey === 'selisih')
                                                    @php $diff = $dData['diff'][$item->id] ?? null; @endphp
                                                    <span class="font-semibold {{ $diff === null ? 'text-zinc-400' : ($diff == 0 ? 'text-emerald-600 dark:text-emerald-400' : ($diff > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400')) }}">
                                                        {{ $diff === null ? '-' : ($diff > 0 ? '+' . formatQuantity($diff) : formatQuantity($diff)) }}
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
                                        {{ in_array($tabKey, ['stock', 'opname', 'selisih'], true) ? 'AKHIR' : 'TOTAL' }}
                                    </td>
                                    @foreach ($items as $item)
                                        <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10">
                                            @if ($tabKey === 'purchase')
                                                <span class="text-zinc-900 dark:text-white">{{ ($totals['purchase'][$item->id] ?? 0) > 0 ? formatQuantity($totals['purchase'][$item->id]) : '' }}</span>
                                            @elseif ($tabKey === 'usage')
                                                <span class="text-zinc-900 dark:text-white">{{ ($totals['usage'][$item->id] ?? 0) > 0 ? formatQuantity($totals['usage'][$item->id]) : '' }}</span>
                                            @elseif ($tabKey === 'sale')
                                                <span class="text-zinc-900 dark:text-white">{{ ($totals['sale'][$item->id] ?? 0) > 0 ? formatQuantity($totals['sale'][$item->id]) : '' }}</span>
                                            @elseif ($tabKey === 'stock')
                                                <span class="text-teal-700 dark:text-teal-400">{{ formatQuantity($finalStocks[$item->id] ?? 0) }}</span>
                                            @elseif ($tabKey === 'opname')
                                                @php
                                                    $lastOp = null;
                                                    foreach ($days as $dd) {
                                                        $ov = $dd['opname'][$item->id] ?? null;
                                                        if ($ov !== null) {
                                                            $lastOp = (float) $ov;
                                                        }
                                                    }
                                                @endphp
                                                <span class="text-teal-700 dark:text-teal-400">{{ $lastOp !== null ? formatQuantity($lastOp) : '-' }}</span>
                                            @elseif ($tabKey === 'selisih')
                                                @php
                                                    $lastDf = null;
                                                    foreach ($days as $dd) {
                                                        $dv = $dd['diff'][$item->id] ?? null;
                                                        if ($dv !== null) {
                                                            $lastDf = (float) $dv;
                                                        }
                                                    }
                                                @endphp
                                                @if ($lastDf === null)
                                                    <span class="text-zinc-400">-</span>
                                                @elseif ($lastDf > 0)
                                                    <span class="text-amber-600 dark:text-amber-400">+{{ formatQuantity($lastDf) }}</span>
                                                @elseif ($lastDf < 0)
                                                    <span class="text-rose-600 dark:text-rose-400">{{ formatQuantity($lastDf) }}</span>
                                                @else
                                                    <span class="text-emerald-600 dark:text-emerald-400">0</span>
                                                @endif
                                            @else
                                                <span class="text-zinc-400">-</span>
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
</div>