<div>
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <div>
            <flux:heading size="xl">Penjualan Harian</flux:heading>
            <flux:subheading>Pilih gudang untuk mencatat barang muat, retur pasar, &amp; GT netto.</flux:subheading>
        </div>
        <div class="w-full sm:w-44 shrink-0">
            <x-date-picker wire:model.live="date" type="date" variant="ios" :clearable="false" />
        </div>
    </div>

    @php $stats = $this->warehouseStats; $g = $stats['global']; @endphp

    <a wire:key="ds-warehouse-global" href="{{ route('daily-sales.global', ['date' => $date]) }}" wire:navigate.hover class="block mb-5">
        <flux:card class="border-emerald-500/30 bg-emerald-50/40 dark:bg-emerald-500/[0.06] hover:border-emerald-500 hover:shadow-md relative overflow-hidden group cursor-pointer">
            <div class="absolute right-0 top-1/2 -translate-y-1/2 -mr-6 text-emerald-500/10 pointer-events-none group-hover:scale-110 transition-transform duration-300">
                <flux:icon.globe-alt class="w-40 h-40" />
            </div>
            <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="rounded-2xl bg-emerald-600 text-white p-3.5 shadow-md shrink-0">
                        <flux:icon.globe-alt class="w-6 h-6" />
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <flux:heading size="lg" class="!font-bold">Global (Semua Gudang)</flux:heading>
                            <flux:badge size="sm" color="emerald">Rekap Master</flux:badge>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 mt-1.5 text-xs">
                            <span class="px-2 py-0.5 rounded-full bg-zinc-200/80 dark:bg-white/10 text-zinc-700 dark:text-zinc-200 font-medium">
                                Muat: {{ formatQuantity($g['muat']) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-semibold">
                                Retur: {{ formatQuantity($g['retur']) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-accent/15 text-accent font-bold">
                                GT: {{ formatQuantity($g['gt']) }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold shadow-xs w-fit">
                    <span>Buka Rekap</span>
                    <flux:icon.arrow-right class="w-3.5 h-3.5" />
                </div>
            </div>
        </flux:card>
    </a>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
        @forelse($this->warehouses as $warehouse)
            @php $wStat = $stats['byWarehouse'][$warehouse->id] ?? ['muat' => 0, 'retur' => 0, 'gt' => 0]; @endphp
            <a wire:key="ds-warehouse-{{ $warehouse->id }}" href="{{ route('daily-sales.show', $warehouse->id) }}"
                wire:navigate.hover class="block">
                <flux:card
                    class="h-full hover:border-accent hover:shadow-md relative overflow-hidden group cursor-pointer">
                    <div
                        class="absolute top-0 right-0 -mt-6 -mr-6 text-zinc-100 dark:text-zinc-800/50 pointer-events-none group-hover:scale-110 transition-transform duration-300">
                        <flux:icon.building-office class="w-32 h-32 opacity-50" />
                    </div>

                    <div class="relative z-10 flex flex-col h-full justify-between gap-3">
                        <div class="flex items-center gap-4">
                            <div
                                class="rounded-xl bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 p-3 shadow-md">
                                <flux:icon.truck class="w-5 h-5" />
                            </div>
                            <div>
                                <flux:heading size="lg" class="!font-bold">{{ $warehouse->name }}</flux:heading>
                                <flux:text class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 line-clamp-1">
                                    {{ $warehouse->description ?: 'Gudang operasional' }}</flux:text>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] pt-2 border-t border-zinc-200/70 dark:border-white/10">
                            <span class="px-2 py-0.5 rounded-full bg-zinc-100 dark:bg-white/10 text-zinc-700 dark:text-zinc-300 font-medium">
                                Muat: {{ formatQuantity($wStat['muat']) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-semibold">
                                Retur: {{ formatQuantity($wStat['retur']) }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-accent/10 text-accent font-bold">
                                GT: {{ formatQuantity($wStat['gt']) }}
                            </span>
                        </div>
                    </div>
                </flux:card>
            </a>
        @empty
            <div class="col-span-full py-12 text-center">
                <div class="flex flex-col items-center justify-center">
                    <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-4 mb-4">
                        <flux:icon.building-office class="w-8 h-8 text-zinc-500 dark:text-zinc-400" />
                    </div>
                    <flux:heading size="lg">Tidak Ada Akses Gudang</flux:heading>
                    <flux:text class="mt-2 text-sm text-zinc-500 dark:text-zinc-400 max-w-md mx-auto">
                        Anda saat ini belum memiliki akses ke gudang mana pun, atau belum ada gudang yang terdaftar di
                        sistem.
                    </flux:text>
                </div>
            </div>
        @endforelse
    </div>
</div>
