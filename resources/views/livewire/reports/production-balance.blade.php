<div class="space-y-4" x-data="{ activeTab: 'diff' }">
    <!-- Compact Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <flux:heading size="lg" class="!font-bold truncate">Rekap Min Plus Produksi</flux:heading>
            <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">Monitoring keseimbangan Bahan Jadi (BJ) vs Bahan Baku (BB) per bulan.</p>
        </div>
    </div>

    <!-- Filter Row -->
    <div class="grid grid-cols-2 lg:flex lg:items-center gap-2.5 bg-zinc-50 dark:bg-zinc-900/60 p-3 rounded-2xl border border-zinc-200 dark:border-white/10">
        <div class="lg:w-48 min-w-0">
            <x-searchable-select wire:model.live="month" :options="$this->availableMonths" :searchable="false" variant="ios" size="sm" />
        </div>
        <div class="lg:w-52 min-w-0">
            <x-searchable-select wire:model.live="warehouseId" :options="$this->warehouses" :searchable="false" variant="ios" size="sm" />
        </div>
    </div>

    <!-- Tabs (0ms Alpine) -->
    <div class="w-full sm:w-fit overflow-x-auto">
        <x-tabs active="diff" :full="true" class="sm:!inline-flex" @tab-change="activeTab = $event.detail">
            <button type="button" class="x-tabs-btn !py-1.5 !px-3.5 !text-xs whitespace-nowrap" data-tab="diff" @click="select('diff', $el)">
                Selisih (BJ - BB)
            </button>
            <button type="button" class="x-tabs-btn !py-1.5 !px-3.5 !text-xs whitespace-nowrap" data-tab="bj" @click="select('bj', $el)">
                Bahan Jadi (BJ)
            </button>
            <button type="button" class="x-tabs-btn !py-1.5 !px-3.5 !text-xs whitespace-nowrap" data-tab="bb" @click="select('bb', $el)">
                Bahan Baku (BB)
            </button>
        </x-tabs>
    </div>

    @php $m = $this->matrix; @endphp

    @if(empty($m['categories']))
        <div class="py-16 flex flex-col items-center justify-center text-center rounded-3xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5">
            <div class="rounded-full bg-white dark:bg-zinc-800 p-4 mb-4 shadow-sm border border-zinc-200 dark:border-white/10">
                <flux:icon.scale class="w-8 h-8 text-zinc-400" />
            </div>
            <flux:heading size="lg">Belum Ada Data Produksi</flux:heading>
            <flux:text class="mt-2 text-sm text-zinc-500">Tidak ada catatan produksi pada bulan dan gudang yang dipilih.</flux:text>
        </div>
    @else
        @foreach(['diff' => 'Selisih (BJ - BB)', 'bj' => 'Bahan Jadi (BJ)', 'bb' => 'Bahan Baku (BB)'] as $tabKey => $tabLabel)
            <div x-show="activeTab === '{{ $tabKey }}'" @if($tabKey !== 'diff') x-cloak @endif
                 class="rounded-2xl border border-zinc-200 dark:border-white/10 overflow-hidden bg-white dark:bg-zinc-900 shadow-sm"
                 style="contain: layout paint;">
                <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 py-2.5 border-b border-zinc-200 dark:border-white/5 flex items-center gap-2">
                    <flux:icon.table-cells class="w-4 h-4 text-zinc-400 shrink-0" />
                    <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm">{{ $tabLabel }} (Kg)</span>
                </div>

                <div class="overflow-x-auto max-h-[650px] relative">
                    <table class="w-full text-xs text-center border-collapse">
                        <thead class="text-[11px] text-zinc-700 dark:text-zinc-300 uppercase bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 sticky top-0 z-20">
                            <tr>
                                <th class="px-3 py-2.5 font-bold sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 w-12 min-w-12">TGL</th>
                                @foreach($m['categories'] as $catId => $catName)
                                    <th class="px-3 py-2.5 font-bold min-w-[96px] border-r border-zinc-200 dark:border-zinc-700/60">{{ $catName }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200/70 dark:divide-zinc-800">
                            @for($d = 1; $d <= $m['days']; $d++)
                                <tr class="hover:bg-zinc-50 dark:hover:bg-white/[0.02] transition-colors">
                                    <td class="px-3 py-2 font-bold sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700 text-zinc-700 dark:text-zinc-300">
                                        {{ $d }}
                                    </td>
                                    @foreach($m['categories'] as $catId => $catName)
                                        @php
                                            $val = (float) ($m[$tabKey][$d][$catId] ?? 0);
                                            $hasData = ((float) ($m['bj'][$d][$catId] ?? 0) > 0) || ((float) ($m['bb'][$d][$catId] ?? 0) > 0);
                                        @endphp
                                        <td class="px-3 py-2 font-mono border-r border-zinc-200/50 dark:border-zinc-800">
                                            @if(!$hasData)
                                                <span class="text-zinc-300 dark:text-zinc-700">-</span>
                                            @elseif($tabKey === 'diff')
                                                @if($val > 0.001)
                                                    <span class="font-bold text-emerald-600 dark:text-emerald-400">+{{ number_format($val, 0, ',', '.') }}</span>
                                                @elseif($val < -0.001)
                                                    <span class="font-bold text-rose-600 dark:text-rose-400">{{ number_format($val, 0, ',', '.') }}</span>
                                                @else
                                                    <span class="font-semibold text-zinc-500 dark:text-zinc-400">0</span>
                                                @endif
                                            @else
                                                <span class="font-semibold text-zinc-800 dark:text-zinc-200">{{ number_format($val, 0, ',', '.') }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endfor
                        </tbody>
                        <tfoot class="bg-zinc-100 dark:bg-zinc-800 border-t-2 border-zinc-200 dark:border-zinc-700 font-bold sticky bottom-0 z-20">
                            <tr>
                                <td class="px-2 py-2.5 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-300">TTL</td>
                                @foreach($m['categories'] as $catId => $catName)
                                    @php
                                        $tot = (float) ($m["totals_{$tabKey}"][$catId] ?? 0);
                                    @endphp
                                    <td class="px-3 py-2.5 font-mono border-r border-zinc-200 dark:border-zinc-700/60">
                                        @if($tabKey === 'diff')
                                            @if($tot > 0.001)
                                                <span class="text-emerald-600 dark:text-emerald-400">+{{ number_format($tot, 0, ',', '.') }}</span>
                                            @elseif($tot < -0.001)
                                                <span class="text-rose-600 dark:text-rose-400">{{ number_format($tot, 0, ',', '.') }}</span>
                                            @else
                                                <span class="text-zinc-500 dark:text-zinc-400">0</span>
                                            @endif
                                        @else
                                            <span class="text-accent">{{ number_format($tot, 0, ',', '.') }}</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @endforeach
    @endif
</div>
