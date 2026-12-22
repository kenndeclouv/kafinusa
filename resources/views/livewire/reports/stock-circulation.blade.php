<div x-data="{ tab: @js($viewMode) }">
    <div class="flex flex-col gap-4 mb-6 no-print">
        <div>
            <flux:heading size="xl" level="1">Sirkulasi Stok Bulanan</flux:heading>
            <flux:description>Rangkuman mutasi barang masuk, keluar, dan sisa saldo harian.</flux:description>
        </div>
        
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5">
                <div class="col-span-1 sm:w-44" wire:key="filter-warehouse">
                    <x-searchable-select wire:model.live="warehouse_id" :options="$this->warehouses" variant="ios" placeholder="Pilih Gudang" />
                </div>

                <div class="col-span-1 sm:w-44" wire:key="filter-category">
                    <x-searchable-select wire:model.live="item_category_id" :options="$this->categories" variant="ios" placeholder="Pilih Kategori" />
                </div>

                <div class="col-span-1 sm:w-36" wire:key="filter-month">
                    <x-searchable-select wire:model.live="month" :options="$this->months" variant="ios" :searchable="false" />
                </div>

                <div class="col-span-1 sm:w-28" wire:key="filter-year">
                    <x-searchable-select wire:model.live="year" :options="$this->years" variant="ios" :searchable="false" />
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2.5 shrink-0">
                {{-- Segmented control pemilihan satuan: Tonase (Kg) atau Item (Pcs) --}}
                <div>
                    <x-tabs :active="$unit" class="h-10">
                        <button type="button" class="x-tabs-btn" data-tab="kg" wire:click="$set('unit', 'kg')">
                            Tonase (Kg)
                        </button>
                        <button type="button" class="x-tabs-btn" data-tab="pcs" wire:click="$set('unit', 'pcs')">
                            Item (Pcs)
                        </button>
                    </x-tabs>
                </div>

                <flux:button href="{{ route('reports.print-stock-circulation', ['month' => $month, 'year' => $year, 'warehouse_id' => $warehouse_id, 'item_category_id' => $item_category_id, 'unit' => $unit]) }}" target="_blank" variant="primary" icon="printer" class="flex-1 sm:flex-none">
                    Cetak
                </flux:button>
            </div>
        </div>
    </div>

    <!-- Print Header (Only visible when printing) -->
    <div class="hidden print:block mb-6 text-center">
        <h1 class="text-2xl font-bold text-black uppercase">SIRKULASI {{ $this->item_category_id ? strtoupper($this->categories[$this->item_category_id] ?? 'STOK') : 'STOK' }} HARIAN ({{ $unit === 'kg' ? 'KG' : 'ITEM / PCS' }})</h1>
        <h2 class="text-lg font-bold text-black uppercase mt-1">UD. CITRA MAJU BERSAMA</h2>
        <div class="mt-4 text-right text-black font-medium">
            BULAN : {{ \Carbon\Carbon::create()->month((int)$month)->translatedFormat('F') }} {{ $year }}
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/5 shadow-xs print:shadow-none print:border-none overflow-hidden print:overflow-visible">
        <!-- Info Satuan Aktif & Mode Tampilan (Excel Matrix) -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 px-3 sm:px-4 py-2.5 bg-zinc-50 dark:bg-zinc-800/40 border-b border-zinc-200 dark:border-white/10 text-xs no-print">
            <div class="flex items-center gap-3 min-w-0 max-w-full">
                <div class="w-full sm:w-auto max-w-full overflow-x-auto pb-0.5">
                    <x-tabs :active="$viewMode" @tab-change="(() => { const t = $event.detail; requestAnimationFrame(() => requestAnimationFrame(() => tab = t)); })()">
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

                <div class="hidden sm:flex items-center gap-2 shrink-0">
                    <span class="text-zinc-500 font-medium">Satuan:</span>
                    <flux:badge size="sm" color="{{ $unit === 'kg' ? 'emerald' : 'blue' }}" class="font-bold">
                        {{ $unit === 'kg' ? 'Kg' : 'Pcs' }}
                    </flux:badge>
                </div>
            </div>
            <div class="text-[11px] text-zinc-400">
                {{ $unit === 'kg'
                    ? 'Seluruh angka dikonversi ke Kg berdasarkan berat kemasan barang.'
                    : 'Menampilkan jumlah fisik barang (pcs / bal / sak).' }}
            </div>
        </div>

        @if(!$this->circulationData)
            <div class="py-16 flex flex-col items-center justify-center text-center">
                <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-4 mb-4">
                    <flux:icon.clipboard-document-list class="w-8 h-8 text-zinc-500 dark:text-zinc-400" />
                </div>
                <flux:heading size="lg">Tidak Ada Data</flux:heading>
                <flux:text class="mt-2 max-w-sm text-zinc-500 dark:text-zinc-400">
                    Silakan pilih Gudang dan Kategori Barang yang memiliki data item.
                </flux:text>
            </div>
        @else
            @php
                $circ = $this->circulationData;
                $items = $this->items;
                $initial = $circ['initial'] ?? [];
                $daily = $circ['daily'] ?? [];
                $isProdCat = $this->isProductionCategory;
            @endphp

            @foreach (['matrix_in', 'matrix_out', 'matrix_book', 'matrix_opname', 'matrix_diff'] as $tabKey)
                <div x-show="tab === '{{ $tabKey }}'" @if($tabKey !== $viewMode) style="display: none; contain: layout paint;" @else style="contain: layout paint;" @endif class="overflow-x-auto max-h-[650px] relative">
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
                            @if ($tabKey === 'matrix_book')
                                <tr class="bg-amber-50/70 dark:bg-amber-950/20 text-[10px] text-amber-900 dark:text-amber-300 font-bold border-b border-zinc-200 dark:border-white/10">
                                    <td class="px-2 py-1.5 border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-amber-100/80 dark:bg-amber-900/40">
                                        AWAL
                                    </td>
                                    @foreach ($items as $item)
                                        <td class="px-1.5 py-1.5 border-r border-zinc-200 dark:border-white/10">
                                            {{ formatQuantity($initial[$item->id] ?? 0) }}
                                        </td>
                                    @endforeach
                                </tr>
                            @endif

                            @foreach ($daily as $day => $row)
                                <tr class="hover:bg-zinc-100/50 dark:hover:bg-white/5 transition-colors">
                                    <td class="px-3 py-1.5 font-bold border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                                        {{ $day }}
                                    </td>

                                    @foreach ($items as $item)
                                        <td class="px-2 py-1.5 border-r border-zinc-200 dark:border-white/10">
                                            @if ($tabKey === 'matrix_in')
                                                @php
                                                    $rawIn = $row['in'][$item->id] ?? 0;
                                                    $valIn = is_array($rawIn) ? (($rawIn['pembelian'] ?? 0) + ($rawIn['hasil_produksi'] ?? 0)) : $rawIn;
                                                @endphp
                                                <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                    {{ $valIn > 0 ? formatQuantity($valIn) : '' }}
                                                </span>
                                            @elseif ($tabKey === 'matrix_out')
                                                @php
                                                    $rawOut = $row['out'][$item->id] ?? 0;
                                                    $valOut = is_array($rawOut) ? (($rawOut['penjualan'] ?? 0) + ($rawOut['pemakaian'] ?? 0)) : $rawOut;
                                                @endphp
                                                <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                    {{ $valOut > 0 ? formatQuantity($valOut) : '' }}
                                                </span>
                                            @elseif ($tabKey === 'matrix_book')
                                                @php $b = $row['bal'][$item->id] ?? 0; @endphp
                                                <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                    {{ formatQuantity($b) }}
                                                </span>
                                            @elseif ($tabKey === 'matrix_opname')
                                                @php $act = $row['actual'][$item->id] ?? null; @endphp
                                                <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                    {{ $act !== null ? formatQuantity($act) : '' }}
                                                </span>
                                            @elseif ($tabKey === 'matrix_diff')
                                                @php $d = $row['diff'][$item->id] ?? null; @endphp
                                                <span class="font-medium {{ $d === null ? 'text-zinc-400' : ($d < 0 ? 'text-rose-600 dark:text-rose-400' : ($d > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400')) }}">
                                                    {{ $d === null ? '-' : ($d > 0 ? '+' . formatQuantity($d) : formatQuantity($d)) }}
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
                                    {{ $tabKey === 'matrix_in' ? 'TOT IN' : ($tabKey === 'matrix_out' ? 'TOT OUT' : 'AKHIR') }}
                                </td>
                                @foreach ($items as $item)
                                    @php
                                        $tot = 0;
                                        if ($tabKey === 'matrix_in') {
                                            foreach ($daily as $r) {
                                                $v = $r['in'][$item->id] ?? 0;
                                                $tot += is_array($v) ? (($v['pembelian'] ?? 0) + ($v['hasil_produksi'] ?? 0)) : $v;
                                            }
                                        } elseif ($tabKey === 'matrix_out') {
                                            foreach ($daily as $r) {
                                                $v = $r['out'][$item->id] ?? 0;
                                                $tot += is_array($v) ? (($v['penjualan'] ?? 0) + ($v['pemakaian'] ?? 0)) : $v;
                                            }
                                        } elseif ($tabKey === 'matrix_book') {
                                            $last = end($daily);
                                            $tot = $last ? ($last['bal'][$item->id] ?? 0) : ($initial[$item->id] ?? 0);
                                        }
                                    @endphp
                                    <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10">
                                        @if (in_array($tabKey, ['matrix_in', 'matrix_out', 'matrix_book'], true))
                                            {{ formatQuantity($tot) }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endforeach
        @endif
    </div>
</div>
