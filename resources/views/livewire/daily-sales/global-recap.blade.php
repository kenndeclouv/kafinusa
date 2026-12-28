<div class="space-y-4"
     x-data="{ sheet: localStorage.getItem('ds_global_tab') || 'gt' }"
     x-init="$watch('sheet', v => localStorage.setItem('ds_global_tab', v))">
    <!-- Compact Header (sama dengan Stok Gudang) -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <flux:button href="{{ route('daily-sales.index') }}" wire:navigate variant="filled" icon="arrow-left" class="shrink-0" title="Kembali" />
            <div class="min-w-0">
                <flux:heading size="lg" class="!font-bold truncate">Penjualan Global (Semua Gudang)</flux:heading>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">Rekap barang muat, retur pasar, &amp; GT netto seluruh gudang</p>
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

    @php
        $allMatrices = $this->matrix;
        $items = $this->items;
        $catName = $this->categories[$selected_category_id] ?? '';
        $tabDefs = [
            'muat' => ['label' => 'Rekap Barang Muatan', 'badge' => 'Muat (Bruto)', 'color' => 'zinc'],
            'retur' => ['label' => 'Rekap Retur', 'badge' => 'Retur Pasar', 'color' => 'emerald'],
            'gt' => ['label' => 'Rekap GT', 'badge' => 'GT (Netto)', 'color' => 'emerald'],
        ];
    @endphp

    {{-- Tabs di luar card table --}}
    <div class="w-full sm:w-auto">
        <x-tabs active="gt" :full="true" class="sm:!w-auto" @tab-change="sheet = $event.detail" x-init="$nextTick(() => { active = sheet; sync(); })">
            <button type="button" class="x-tabs-btn !py-1.5 !px-3.5 !text-xs font-semibold" data-tab="muat" @click="select('muat', $el)">
                Rekap Barang Muatan
            </button>
            <button type="button" class="x-tabs-btn !py-1.5 !px-3.5 !text-xs font-semibold" data-tab="retur" @click="select('retur', $el)">
                Rekap Retur
            </button>
            <button type="button" class="x-tabs-btn !py-1.5 !px-3.5 !text-xs font-semibold" data-tab="gt" @click="select('gt', $el)">
                Rekap GT
            </button>
        </x-tabs>
    </div>

    @foreach ($tabDefs as $tabKey => $meta)
        @php $matrix = $allMatrices[$tabKey]; @endphp
        <div x-show="sheet === '{{ $tabKey }}'" @if($tabKey !== 'gt') style="display: none;" @endif
            class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
            <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-5 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <flux:icon.table-cells class="w-4 h-4 text-zinc-400 shrink-0" />
                    <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">
                        {{ $catName ? "{$catName} — " : '' }}{{ $meta['label'] }}
                    </span>
                </div>
                <flux:badge :color="$meta['color']" size="sm">{{ $meta['badge'] }}</flux:badge>
            </div>

            <div class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative" style="contain: layout paint;">
                <table class="w-full text-xs text-center whitespace-nowrap">
                    <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20 shadow-xs">
                        <tr>
                            <th class="px-3 py-3 text-left font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 min-w-[140px]">
                                PASAR
                            </th>
                            @foreach ($items as $item)
                                <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[85px]">
                                    <div>{{ $item->name }}</div>
                                    <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                                </th>
                            @endforeach
                            <th class="px-3 py-2.5 font-bold border-b border-zinc-200 dark:border-white/10 bg-zinc-200/70 dark:bg-zinc-700/70 min-w-[80px]">
                                {{ $tabKey === 'gt' ? 'GT' : 'TOTAL' }}
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-white/5 font-mono text-[11px]">
                        @forelse ($matrix['rows'] as $row)
                            <tr class="hover:bg-zinc-100/50 dark:hover:bg-white/5">
                                <td class="px-3 py-2 text-left font-sans font-semibold border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                                    {{ $row['market_name'] }}
                                </td>
                                @foreach ($items as $item)
                                    @php $val = (float) ($row['items'][$item->id] ?? 0); @endphp
                                    <td class="px-2 py-2 border-r border-zinc-200 dark:border-white/10 {{ $val < 0 ? 'font-semibold text-rose-600 dark:text-rose-400' : ($val > 0 ? ($tabKey === 'retur' ? 'font-semibold text-emerald-600 dark:text-emerald-400' : 'font-semibold text-zinc-900 dark:text-zinc-100') : 'text-zinc-300 dark:text-zinc-600') }}">
                                        {{ $val != 0 ? formatQuantity($val) : '' }}
                                    </td>
                                @endforeach
                                <td class="px-2 py-2 font-bold bg-zinc-100/60 dark:bg-zinc-800/40 {{ $row['row_total'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                                    {{ $row['row_total'] != 0 ? formatQuantity($row['row_total']) : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $items->count() + 2 }}" class="py-12 text-center font-sans text-sm text-zinc-500">
                                    Belum ada data penjualan pada tanggal {{ \Carbon\Carbon::parse($date)->translatedFormat('d M Y') }}.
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
                                    <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10 {{ $ct < 0 ? 'text-rose-600 dark:text-rose-400' : ($tabKey === 'retur' && $ct > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-900 dark:text-white') }}">
                                        {{ $ct != 0 ? formatQuantity($ct) : '' }}
                                    </td>
                                @endforeach
                                <td class="px-2 py-2.5 bg-zinc-200 dark:bg-zinc-700 {{ $matrix['grandTotal'] < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400' }}">
                                    {{ formatQuantity($matrix['grandTotal']) }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endforeach
</div>
