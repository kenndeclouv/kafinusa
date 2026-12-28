<div class="space-y-4" x-data="{ tab: 'global' }">
    <!-- Compact Header (sama dengan Stok Gudang) -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <flux:button href="{{ route('productions.index') }}" wire:navigate variant="filled" icon="arrow-left" class="shrink-0" title="Kembali" />
            <div class="min-w-0">
                <flux:heading size="lg" class="!font-bold truncate">Produksi Global (Semua Gudang)</flux:heading>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">Gabungan hasil produksi &amp; selisih BJ vs BB (Mode Baca Saja)</p>
            </div>
        </div>
    </div>

    <!-- Filter Row (1 row compact) -->
    <div class="grid grid-cols-2 lg:flex lg:items-center gap-2.5 bg-zinc-50 dark:bg-zinc-900/60 p-3 rounded-2xl border border-zinc-200 dark:border-white/10">
        <div class="lg:w-44 min-w-0">
            <x-date-picker wire:model.live="date" type="date" variant="ios" :clearable="false" />
        </div>
        <div class="lg:w-52 min-w-0">
            <x-searchable-select wire:model.live="selected_category_id" :options="$this->categories" variant="ios" size="sm" :searchable="false" placeholder="Pilih Kategori..." />
        </div>
    </div>

    <!-- 2 Instant Tabs: Global Produksi | Selisih (Min Plus) -->
    <div class="w-full sm:w-fit">
        <x-tabs active="global" :full="true" class="sm:!inline-flex" @tab-change="tab = $event.detail">
            <button type="button" class="x-tabs-btn !py-1.5 !px-4 !text-xs whitespace-nowrap" data-tab="global" @click="select('global', $el)">
                Global Produksi
            </button>
            <button type="button" class="x-tabs-btn !py-1.5 !px-4 !text-xs whitespace-nowrap" data-tab="selisih" @click="select('selisih', $el)">
                Selisih (Min Plus)
            </button>
        </x-tabs>
    </div>

    @php
        $matrix = $this->matrix;
        $items = $this->items;
        $bm = $this->balanceMatrix;
        $catName = $this->categories[$selected_category_id] ?? '';
    @endphp

    <!-- TAB 1: Global Produksi (Harian per Item) -->
    <div x-show="tab === 'global'" class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden" style="contain: layout paint;">
        <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-5 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                <flux:icon.table-cells class="w-4 h-4 text-zinc-400 shrink-0" />
                <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">
                    {{ $catName ? "{$catName} — " : '' }}Rekap Semua Gudang
                </span>
            </div>
            <flux:badge color="emerald" size="sm">Global</flux:badge>
        </div>

        <div class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
            <table class="w-full text-xs text-center border-collapse whitespace-nowrap">
                <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20 shadow-xs">
                    <tr>
                        <th class="px-3 py-3 text-left font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 min-w-[160px]">
                            GUDANG / TIM
                        </th>
                        @foreach ($items as $item)
                            <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[85px]">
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
                        <tr class="hover:bg-zinc-100/50 dark:hover:bg-white/5 transition-colors">
                            <td class="px-3 py-2 text-left font-sans border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                                <div class="font-semibold text-zinc-900 dark:text-white">{{ $row['team_name'] }}</div>
                                <div class="text-[10px] text-zinc-400">{{ $row['warehouse_name'] }}</div>
                            </td>
                            @foreach ($items as $item)
                                @php $val = (float) ($row['items'][$item->id] ?? 0); @endphp
                                <td class="px-2 py-2 border-r border-zinc-200 dark:border-white/10 {{ $val > 0 ? 'font-semibold text-zinc-900 dark:text-zinc-100' : 'text-zinc-300 dark:text-zinc-600' }}">
                                    {{ $val > 0 ? formatQuantity($val) : '' }}
                                </td>
                            @endforeach
                            <td class="px-2 py-2 font-bold text-emerald-700 dark:text-emerald-400 bg-zinc-100/60 dark:bg-zinc-800/40">
                                {{ $row['row_total'] > 0 ? formatQuantity($row['row_total']) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $items->count() + 2 }}" class="py-12 text-center font-sans text-sm text-zinc-500">
                                Belum ada data produksi pada tanggal {{ \Carbon\Carbon::parse($date)->translatedFormat('d M Y') }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (!empty($matrix['rows']))
                    <tfoot class="bg-zinc-100 dark:bg-zinc-800 font-bold text-[11px] border-t-2 border-zinc-300 dark:border-white/20 sticky bottom-0 z-20">
                        <tr>
                            <td class="px-3 py-2.5 text-left border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-200 dark:bg-zinc-700">
                                TTL
                            </td>
                            @foreach ($items as $item)
                                @php $ct = (float) ($matrix['colTotals'][$item->id] ?? 0); @endphp
                                <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10 text-zinc-900 dark:text-white">
                                    {{ $ct > 0 ? formatQuantity($ct) : '' }}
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

    <!-- TAB 2: Selisih (Min Plus) — 3 kolom (BJ, BB, Selisih) jadi 1 Excel ringkas -->
    <div x-show="tab === 'selisih'" x-cloak class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden" style="contain: layout paint;">
        <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-5 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                <flux:icon.scale class="w-4 h-4 text-zinc-400 shrink-0" />
                <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">
                    {{ $catName ? "{$catName} — " : '' }}Rekap Min Plus ({{ $bm['month_label'] }})
                </span>
            </div>
            <span class="text-[11px] text-zinc-500 dark:text-zinc-400 shrink-0">Satuan: Kg</span>
        </div>

        <div class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
            <table class="w-full text-xs text-center border-collapse">
                <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20">
                    <tr>
                        <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 w-14">TGL</th>
                        <th class="px-3 py-2.5 text-left font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[120px]">Bahan Baku</th>
                        <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10">BJ (Bahan Jadi)</th>
                        <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10">BB (Bahan Baku)</th>
                        <th class="px-3 py-2.5 font-bold border-b border-zinc-200 dark:border-white/10 bg-zinc-200/60 dark:bg-zinc-700/60">Selisih (BJ - BB)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-white/5 font-mono text-[12px]">
                    @foreach ($bm['rows'] as $d => $r)
                        <tr class="hover:bg-zinc-100/50 dark:hover:bg-white/5 transition-colors">
                            <td class="px-3 py-2 font-bold font-sans border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900 text-zinc-700 dark:text-zinc-300">
                                {{ $d }}
                            </td>
                            <td class="px-3 py-2 text-left font-sans text-[11px] border-r border-zinc-200 dark:border-white/10 {{ $r['has_data'] ? 'text-zinc-700 dark:text-zinc-300 font-medium' : 'text-zinc-300 dark:text-zinc-700' }}">
                                @if ($r['has_data'] && !empty($r['raw_list']))
                                    <div class="space-y-1">
                                        @foreach ($r['raw_list'] as $ri)
                                            <div class="whitespace-nowrap flex items-center gap-1.5">
                                                <span>{{ $ri['name'] }}</span>
                                                <span class="text-zinc-400 font-mono">({{ number_format($ri['kg'], 0, ',', '.') }} kg)</span>
                                                @if (!empty($ri['warehouse']) && $ri['warehouse'] !== '-')
                                                    <span class="px-1.5 py-0.5 rounded bg-zinc-200/80 dark:bg-white/10 text-[9px] font-semibold text-zinc-600 dark:text-zinc-300">
                                                        {{ $ri['warehouse'] }}
                                                    </span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif ($r['has_data'] && !empty($r['warehouses']))
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($r['warehouses'] as $wh)
                                            <span class="px-1.5 py-0.5 rounded bg-zinc-200/80 dark:bg-white/10 text-[9px] font-semibold text-zinc-600 dark:text-zinc-300">
                                                {{ $wh }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-3 py-2 border-r border-zinc-200 dark:border-white/10 {{ $r['has_data'] ? 'text-zinc-900 dark:text-zinc-100 font-medium' : 'text-zinc-300 dark:text-zinc-700' }}">
                                {{ $r['has_data'] ? number_format($r['bj'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-3 py-2 border-r border-zinc-200 dark:border-white/10 {{ $r['has_data'] ? 'text-zinc-900 dark:text-zinc-100 font-medium' : 'text-zinc-300 dark:text-zinc-700' }}">
                                {{ $r['has_data'] ? number_format($r['bb'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="px-3 py-2 font-bold bg-zinc-100/40 dark:bg-zinc-800/30">
                                @if (!$r['has_data'])
                                    <span class="text-zinc-300 dark:text-zinc-700 font-normal">-</span>
                                @elseif ($r['diff'] > 0.001)
                                    <span class="text-emerald-600 dark:text-emerald-400">+{{ number_format($r['diff'], 0, ',', '.') }}</span>
                                @elseif ($r['diff'] < -0.001)
                                    <span class="text-rose-600 dark:text-rose-400">{{ number_format($r['diff'], 0, ',', '.') }}</span>
                                @else
                                    <span class="text-zinc-500 dark:text-zinc-400">0</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-zinc-100 dark:bg-zinc-800 font-bold text-[12px] border-t-2 border-zinc-300 dark:border-white/20 sticky bottom-0 z-20">
                    <tr>
                        <td class="px-3 py-2.5 font-sans border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-200 dark:bg-zinc-700">TTL</td>
                        <td class="px-3 py-2.5 border-r border-zinc-200 dark:border-white/10"></td>
                        <td class="px-3 py-2.5 font-mono border-r border-zinc-200 dark:border-white/10 text-zinc-900 dark:text-white">
                            {{ number_format($bm['total_bj'], 0, ',', '.') }}
                        </td>
                        <td class="px-3 py-2.5 font-mono border-r border-zinc-200 dark:border-white/10 text-zinc-900 dark:text-white">
                            {{ number_format($bm['total_bb'], 0, ',', '.') }}
                        </td>
                        <td class="px-3 py-2.5 font-mono bg-zinc-200 dark:bg-zinc-700">
                            @if ($bm['total_diff'] > 0.001)
                                <span class="text-emerald-600 dark:text-emerald-400">+{{ number_format($bm['total_diff'], 0, ',', '.') }}</span>
                            @elseif ($bm['total_diff'] < -0.001)
                                <span class="text-rose-600 dark:text-rose-400">{{ number_format($bm['total_diff'], 0, ',', '.') }}</span>
                            @else
                                <span class="text-zinc-500 dark:text-zinc-400">0</span>
                            @endif
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
