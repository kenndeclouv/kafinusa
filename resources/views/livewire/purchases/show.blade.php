<div class="space-y-4">
    <!-- Compact Header (persis Mutasi Stok) -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <flux:button variant="filled" icon="arrow-left" href="{{ route('purchases.index') }}" wire:navigate class="shrink-0" title="Kembali" />
            <div class="min-w-0">
                <flux:heading size="lg" class="!font-bold truncate">Pembelian: {{ $warehouse->name }}</flux:heading>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">Catat barang masuk pembelian (otomatis tambah stok buku)</p>
            </div>
        </div>
    </div>

    <!-- Filter Row -->
    <div class="grid grid-cols-2 lg:flex lg:items-center gap-2.5 bg-zinc-50 dark:bg-zinc-900/60 p-3 rounded-2xl border border-zinc-200 dark:border-white/10">
        <div class="lg:w-44 min-w-0">
            <x-date-picker wire:model.live="month" type="month" variant="ios" :clearable="false" />
        </div>
        <div class="lg:w-52 min-w-0">
            <x-searchable-select wire:model.live="selected_category_id" :options="$this->categories" variant="ios" size="sm" :searchable="false" placeholder="Pilih Kategori..." />
        </div>
    </div>

    @if (!$selected_category_id)
        <div class="py-16 text-center text-sm text-zinc-500 rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5">
            Pilih kategori barang di atas untuk mulai mengisi pembelian.
        </div>
    @else
        @php
            $items = $this->items;
            $days = $this->days;
            $colTotals = $this->colTotals;
        @endphp
        <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
            <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-5 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <flux:icon.table-cells class="w-4 h-4 text-zinc-400 shrink-0" />
                    <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">
                        {{ $this->categories[$selected_category_id] ?? '' }} — Pembelian (Masuk)
                    </span>
                </div>
                <div class="shrink-0">
                    <div wire:loading wire:target="matrix,month,selected_category_id" class="flex items-center gap-1.5 text-amber-600 dark:text-amber-400 text-xs font-medium">
                        <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                        <span>Menyimpan...</span>
                    </div>
                    <div wire:loading.remove wire:target="matrix,month,selected_category_id" class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 text-xs font-medium">
                        <flux:icon.check-circle class="w-4 h-4" />
                        <span class="hidden sm:inline">Tersimpan otomatis</span>
                    </div>
                </div>
            </div>

            <div class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
                <table class="w-full text-xs text-center border-collapse whitespace-nowrap">
                    <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20 shadow-xs">
                        <tr>
                            <th class="px-3 py-3 font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 w-12">TGL</th>
                            @foreach ($items as $item)
                                <th class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[84px]">
                                    <div>{{ $item->name }}</div>
                                    <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-white/5 font-mono text-[11px]">
                        @foreach ($days as $day)
                            <tr wire:key="pur-day-{{ $day }}" class="hover:bg-zinc-100/50 dark:hover:bg-white/5 transition-colors">
                                <td class="px-3 py-1.5 font-bold border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900">
                                    {{ $day }}
                                </td>
                                @foreach ($items as $item)
                                    @php $cellKey = "{$day}_{$item->id}"; @endphp
                                    <td class="px-1.5 py-1 border-r border-zinc-200 dark:border-white/10">
                                        @if ($this->canEdit)
                                            <input type="number" step="any" min="0" inputmode="decimal"
                                                wire:key="pur-cell-{{ $cellKey }}-{{ $month }}"
                                                wire:model.live.blur="matrix.{{ $cellKey }}"
                                                x-on:keydown.enter.prevent="$el.blur()"
                                                placeholder=""
                                                class="w-full text-center py-1 text-xs font-semibold rounded-lg border border-transparent hover:border-zinc-300 dark:hover:border-zinc-700 focus:border-zinc-400 focus:bg-white dark:focus:bg-zinc-800 bg-transparent text-zinc-900 dark:text-zinc-100" />
                                        @else
                                            <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                {{ ($matrix[$cellKey] ?? '') !== '' ? formatQuantity($matrix[$cellKey]) : '-' }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-zinc-100 dark:bg-zinc-800 font-bold text-[11px] border-t-2 border-zinc-300 dark:border-white/20 sticky bottom-0 z-20">
                        <tr>
                            <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-200 dark:bg-zinc-700">TOT IN</td>
                            @foreach ($items as $item)
                                <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10">
                                    <span class="text-emerald-700 dark:text-emerald-400">
                                        {{ ($colTotals[$item->id] ?? 0) > 0 ? formatQuantity($colTotals[$item->id]) : '' }}
                                    </span>
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
