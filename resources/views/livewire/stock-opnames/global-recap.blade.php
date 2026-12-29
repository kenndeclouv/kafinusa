<div class="space-y-4" x-data="{ tab: 'terakhir' }">
    <!-- Compact Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <flux:button href="{{ route('stock-opnames.index') }}" wire:navigate variant="filled" icon="arrow-left" class="shrink-0" title="Kembali" />
            <div class="min-w-0">
                <flux:heading size="lg" class="!font-bold truncate">Rekap Stok Gudang (Semua Gudang)</flux:heading>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">Gabungan stok nyata/fisik dari seluruh gudang (Mode Baca Saja)</p>
            </div>
        </div>
    </div>

    <!-- Filter Row -->
    <div class="grid grid-cols-2 lg:flex lg:items-center gap-2.5 bg-zinc-50 dark:bg-zinc-900/60 p-3 rounded-2xl border border-zinc-200 dark:border-white/10">
        <div class="lg:w-44 min-w-0">
            <x-date-picker wire:model.live="date" type="date" variant="ios" :clearable="false" />
        </div>
        <div class="lg:w-52 min-w-0">
            <x-searchable-select wire:model.live="selected_category_id" :options="$this->categories" variant="ios" size="sm" :searchable="false" placeholder="Pilih Kategori..." />
        </div>
    </div>

    <!-- 2 Instant Tabs: Stok Terakhir | Harian (Tanggal Ini) -->
    <div class="w-full sm:w-fit">
        <x-tabs active="terakhir" :full="true" class="sm:!inline-flex" @tab-change="tab = $event.detail">
            <button type="button" class="x-tabs-btn !py-1.5 !px-4 !text-xs whitespace-nowrap" data-tab="terakhir" @click="select('terakhir', $el)">
                Stok Terakhir (s/d Tgl)
            </button>
            <button type="button" class="x-tabs-btn !py-1.5 !px-4 !text-xs whitespace-nowrap" data-tab="harian" @click="select('harian', $el)">
                Input Tanggal Ini
            </button>
        </x-tabs>
    </div>

    @php
        $matrix = $this->matrix;
        $latest = $this->latestMatrix;
        $items = $this->items;
        $catName = $this->categories[$selected_category_id] ?? '';
        $dateLabel = \Carbon\Carbon::parse($date)->translatedFormat('d M Y');
    @endphp

    <!-- TAB 1: Stok Terakhir per Gudang s/d Tanggal Dipilih -->
    <div x-show="tab === 'terakhir'" class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden" style="contain: layout paint;">
        <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-5 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                <flux:icon.clipboard-document-check class="w-4 h-4 text-zinc-400 shrink-0" />
                <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">
                    {{ $catName ? "{$catName} — " : '' }}Rekap Stok Fisik Akhir ({{ $latest['month_label'] }})
                </span>
            </div>
            <flux:badge color="emerald" size="sm">s/d {{ $dateLabel }}</flux:badge>
        </div>

        <div class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
            <table class="w-full text-xs text-center border-collapse whitespace-nowrap">
                <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20 shadow-xs">
                    <tr>
                        <th class="px-3 py-3 text-left font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 min-w-[140px]">
                            GUDANG
                        </th>
                        @foreach ($items as $item)
                            <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[82px]">
                                <div>{{ $item->name }}</div>
                                <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                            </th>
                        @endforeach
                        <th class="px-3 py-2.5 font-bold border-b border-zinc-200 dark:border-white/10 bg-zinc-200/70 dark:bg-zinc-700/70 min-w-[80px]">
                            TOTAL
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-white/5 font-mono text-[11px]">
                    @forelse ($latest['rows'] as $row)
                        <tr class="hover:bg-zinc-100/50 dark:hover:bg-white/5">
                            <td class="px-3 py-2 text-left font-sans border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                                <a href="{{ route('stock-opnames.show', ['warehouse' => $row['warehouse_id'], 'month' => \Carbon\Carbon::parse($date)->format('Y-m'), 'selected_category_id' => $selected_category_id]) }}" wire:navigate class="block">
                                    <div class="font-semibold text-zinc-900 dark:text-white">{{ $row['warehouse_name'] }}</div>
                                    <div class="text-[10px] text-zinc-400">
                                        {{ $row['last_date_label'] ? "Update {$row['last_date_label']}" : 'Belum ada input' }}
                                    </div>
                                </a>
                            </td>
                            @foreach ($items as $item)
                                @php $entry = $row['items'][$item->id] ?? null; @endphp
                                <td class="px-2 py-2 border-r border-zinc-200 dark:border-white/10 {{ $entry !== null ? 'font-semibold text-zinc-900 dark:text-zinc-100' : 'text-zinc-300 dark:text-zinc-600' }}">
                                    @if ($entry !== null)
                                        <div>{{ formatQuantity($entry['actual']) }}</div>
                                        @if ($entry['date'] !== $date)
                                            <div class="text-[9px] font-sans font-normal text-zinc-400">tgl {{ $entry['day'] }}</div>
                                        @endif
                                    @else
                                        -
                                    @endif
                                </td>
                            @endforeach
                            <td class="px-2 py-2 font-bold text-emerald-700 dark:text-emerald-400 bg-zinc-100/60 dark:bg-zinc-800/40">
                                {{ $row['has_data'] ? formatQuantity($row['row_total']) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $items->count() + 2 }}" class="py-12 text-center font-sans text-sm text-zinc-500">
                                Belum ada data gudang.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (!empty($latest['rows']))
                    <tfoot class="bg-zinc-100 dark:bg-zinc-800 font-bold text-[11px] border-t-2 border-zinc-300 dark:border-white/20 sticky bottom-0 z-20">
                        <tr>
                            <td class="px-3 py-2.5 text-left font-sans border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-200 dark:bg-zinc-700">
                                TOTAL
                            </td>
                            @foreach ($items as $item)
                                @php $ct = (float) ($latest['colTotals'][$item->id] ?? 0); @endphp
                                <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10 text-zinc-900 dark:text-white">
                                    {{ isset($latest['colTotals'][$item->id]) ? formatQuantity($ct) : '-' }}
                                </td>
                            @endforeach
                            <td class="px-2 py-2.5 text-emerald-700 dark:text-emerald-400 bg-zinc-200 dark:bg-zinc-700">
                                {{ formatQuantity($latest['grandTotal']) }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- TAB 2: Input Khusus Tanggal Dipilih -->
    <div x-show="tab === 'harian'" x-cloak class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden" style="contain: layout paint;">
        <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-5 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                <flux:icon.table-cells class="w-4 h-4 text-zinc-400 shrink-0" />
                <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">
                    {{ $catName ? "{$catName} — " : '' }}Input Stok {{ $dateLabel }}
                </span>
            </div>
            <flux:badge color="zinc" size="sm">{{ $matrix['reportedCount'] }}/{{ count($matrix['rows']) }} gudang</flux:badge>
        </div>

        <div class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
            <table class="w-full text-xs text-center border-collapse whitespace-nowrap">
                <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20 shadow-xs">
                    <tr>
                        <th class="px-3 py-3 text-left font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 min-w-[140px]">
                            GUDANG
                        </th>
                        @foreach ($items as $item)
                            <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[82px]">
                                <div>{{ $item->name }}</div>
                                <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                            </th>
                        @endforeach
                        <th class="px-3 py-2.5 font-bold border-b border-zinc-200 dark:border-white/10 bg-zinc-200/70 dark:bg-zinc-700/70 min-w-[80px]">
                            TOTAL
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-white/5 font-mono text-[11px]">
                    @forelse ($matrix['rows'] as $row)
                        <tr class="hover:bg-zinc-100/50 dark:hover:bg-white/5">
                            <td class="px-3 py-2 text-left font-sans border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                                <a href="{{ route('stock-opnames.show', ['warehouse' => $row['warehouse_id'], 'month' => \Carbon\Carbon::parse($date)->format('Y-m'), 'selected_category_id' => $selected_category_id]) }}" wire:navigate class="block">
                                    <div class="font-semibold text-zinc-900 dark:text-white">{{ $row['warehouse_name'] }}</div>
                                    <div class="text-[10px] {{ $row['has_data'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-400' }}">
                                        {{ $row['has_data'] ? 'Sudah input' : 'Belum input' }}
                                    </div>
                                </a>
                            </td>
                            @foreach ($items as $item)
                                @php $entry = $row['items'][$item->id] ?? null; @endphp
                                <td class="px-2 py-2 border-r border-zinc-200 dark:border-white/10 {{ $entry !== null ? 'font-semibold text-zinc-900 dark:text-zinc-100' : 'text-zinc-300 dark:text-zinc-600' }}">
                                    {{ $entry !== null ? formatQuantity($entry['actual']) : '-' }}
                                </td>
                            @endforeach
                            <td class="px-2 py-2 font-bold text-emerald-700 dark:text-emerald-400 bg-zinc-100/60 dark:bg-zinc-800/40">
                                {{ $row['has_data'] ? formatQuantity($row['row_total']) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $items->count() + 2 }}" class="py-12 text-center font-sans text-sm text-zinc-500">
                                Belum ada data stok gudang pada tanggal {{ $dateLabel }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (!empty($matrix['rows']))
                    <tfoot class="bg-zinc-100 dark:bg-zinc-800 font-bold text-[11px] border-t-2 border-zinc-300 dark:border-white/20 sticky bottom-0 z-20">
                        <tr>
                            <td class="px-3 py-2.5 text-left font-sans border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-200 dark:bg-zinc-700">
                                TOTAL
                            </td>
                            @foreach ($items as $item)
                                @php $ct = (float) ($matrix['colTotals'][$item->id] ?? 0); @endphp
                                <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10 text-zinc-900 dark:text-white">
                                    {{ isset($matrix['colTotals'][$item->id]) ? formatQuantity($ct) : '-' }}
                                </td>
                            @endforeach
                            <td class="px-2 py-2.5 text-emerald-700 dark:text-emerald-400 bg-zinc-200 dark:bg-zinc-700">
                                {{ formatQuantity($matrix['grandTotal']) }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
