<div x-data="{ tab: @js($activeTab) }">
    <div class="flex flex-col gap-4 mb-6 no-print">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">Rekapitulasi Penjualan (Bulanan)</flux:heading>
                <flux:description>Perbandingan bulanan Penjualan Sales (OrderBook) vs Penjualan Gudang (Checker) per tanggal.</flux:description>
            </div>
            <flux:button
                x-bind:href="'{{ route('reports.print-daily-recap', ['month' => $month, 'categoryId' => $categoryId, 'marketId' => $marketId]) }}&tab=' + tab"
                target="_blank" variant="primary" icon="printer" class="w-full sm:w-auto">
                Cetak
            </flux:button>
        </div>

        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="grid grid-cols-3 gap-2 sm:flex sm:flex-wrap items-center">
                <div class="min-w-0 sm:w-40">
                    <x-searchable-select wire:model.live="month" :options="$this->availableMonths" variant="ios" :searchable="false" placeholder="Bulan" />
                </div>
                <div class="min-w-0 sm:w-36">
                    <x-searchable-select wire:model.live="categoryId" :options="$this->categoriesOptions" variant="ios" :searchable="false" placeholder="Kategori" />
                </div>
                <div class="min-w-0 sm:w-48">
                    <x-searchable-select wire:model.live="marketId" :options="$this->marketsOptions" variant="ios" placeholder="Pasar" />
                </div>
            </div>

            <div class="w-full xl:w-auto max-w-full overflow-x-auto">
                <x-tabs :active="$activeTab" :full="true" class="sm:!inline-flex sm:!w-auto" @tab-change="(() => { const t = $event.detail; requestAnimationFrame(() => requestAnimationFrame(() => tab = t)); })()">
                    <button type="button" class="x-tabs-btn" data-tab="sales" @click="select('sales', $el)">
                        Penjualan Sales
                    </button>
                    <button type="button" class="x-tabs-btn" data-tab="warehouse" @click="select('warehouse', $el)">
                        Penjualan Gudang
                    </button>
                    <button type="button" class="x-tabs-btn" data-tab="retur" @click="select('retur', $el)">
                        Retur Gudang
                    </button>
                    <button type="button" class="x-tabs-btn" data-tab="diff" @click="select('diff', $el)">
                        Selisih
                    </button>
                </x-tabs>
            </div>
        </div>
    </div>

    <div x-show="tab === 'diff'" class="mb-3 text-xs text-zinc-500 flex flex-wrap items-center gap-4 no-print">
        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> 0 = Cocok</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-amber-500"></span> + = Gudang &gt; Sales</span>
        <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span> - = Gudang &lt; Sales</span>
    </div>

    <div class="rounded-2xl bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 shadow-xs overflow-hidden">
        @if ($this->items->isEmpty())
            <div class="py-16 flex flex-col items-center justify-center text-center">
                <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-4 mb-4">
                    <flux:icon.document-text class="w-8 h-8 text-zinc-500 dark:text-zinc-400" />
                </div>
                <flux:heading size="lg">Tidak Ada Barang</flux:heading>
                <flux:text class="mt-2 max-w-sm text-zinc-500 dark:text-zinc-400">
                    Silakan pilih kategori barang yang memiliki data item.
                </flux:text>
            </div>
        @else
            @php
                $payload = $this->payload;
                $days = $payload['days'];
            @endphp

            @foreach (['sales', 'warehouse', 'retur', 'diff'] as $tabKey)
                @php
                    $matrix = $payload[$tabKey] ?? [];
                    $colTotals = [];
                    foreach ($this->items as $item) {
                        $colTotals[$item->id] = 0;
                    }
                @endphp
                <div x-show="tab === '{{ $tabKey }}'" @if($tabKey !== $activeTab) style="display: none;" @endif class="overflow-x-auto max-h-[650px] relative" style="contain: layout paint;">
                    <table class="w-full text-xs text-center border-collapse whitespace-nowrap">
                        <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20 shadow-xs">
                            <tr>
                                <th class="px-3 py-3 font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 w-12">
                                    TGL
                                </th>
                                @foreach ($this->items as $item)
                                    <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[85px]">
                                        <div>{{ $item->name }}</div>
                                        <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-white/5 font-mono text-[11px]">
                            @foreach ($days as $day)
                                <tr class="hover:bg-zinc-100/50 dark:hover:bg-white/5 transition-colors">
                                    <td class="px-3 py-1.5 font-bold border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                                        {{ $day }}
                                    </td>
                                    @foreach ($this->items as $item)
                                        @php
                                            $hasEntry = isset($matrix[$day][$item->id]);
                                            $val = (float) ($matrix[$day][$item->id] ?? 0);
                                            $colTotals[$item->id] += $val;
                                        @endphp
                                        <td class="px-2 py-1.5 border-r border-zinc-200 dark:border-white/10">
                                            @if ($tabKey === 'diff')
                                                @if (!$hasEntry)
                                                    {{-- Kosong jika tidak ada transaksi --}}
                                                @elseif ($val == 0)
                                                    <span class="inline-block px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">0</span>
                                                @elseif ($val > 0)
                                                    <span class="inline-block px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-amber-500/15 text-amber-600 dark:text-amber-400">+{{ formatQuantity($val) }}</span>
                                                @else
                                                    <span class="inline-block px-1.5 py-0.5 rounded-md text-[11px] font-bold bg-rose-500/15 text-rose-600 dark:text-rose-400">{{ formatQuantity($val) }}</span>
                                                @endif
                                            @else
                                                <span class="{{ $val > 0 ? 'font-semibold text-zinc-900 dark:text-zinc-100' : 'text-zinc-300 dark:text-zinc-600' }}">
                                                    {{ $val > 0 ? formatQuantity($val) : '' }}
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
                                    TOTAL
                                </td>
                                @foreach ($this->items as $item)
                                    @php $tot = $colTotals[$item->id] ?? 0; @endphp
                                    <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10 {{ $tabKey === 'diff' ? ($tot == 0 ? 'text-emerald-600 dark:text-emerald-400' : ($tot > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400')) : 'text-zinc-900 dark:text-white' }}">
                                        @if ($tabKey === 'diff')
                                            {{ $tot > 0 ? '+' . formatQuantity($tot) : formatQuantity($tot) }}
                                        @else
                                            {{ $tot > 0 ? formatQuantity($tot) : '-' }}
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
