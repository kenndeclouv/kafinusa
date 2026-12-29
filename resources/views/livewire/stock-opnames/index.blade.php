<div>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <div>
            <flux:heading size="xl">Stok Gudang</flux:heading>
            <flux:subheading>Pilih gudang untuk input cepat stok nyata/fisik</flux:subheading>
        </div>
    </div>

    <a wire:key="opname-warehouse-global" href="{{ route('stock-opnames.global') }}" wire:navigate class="block mb-5">
        <flux:card class="border-emerald-500/30 bg-emerald-50/40 dark:bg-emerald-500/[0.06] hover:border-emerald-500 hover:shadow-md relative overflow-hidden group cursor-pointer transition-[box-shadow]">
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
                        <flux:text class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                            Gabungan stok nyata/fisik dari seluruh gudang per item
                        </flux:text>
                    </div>
                </div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold shadow-xs w-fit">
                    <span>Buka Rekap</span>
                    <flux:icon.arrow-right class="w-3.5 h-3.5" />
                </div>
            </div>
        </flux:card>
    </a>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        @forelse($this->warehouses as $warehouse)
            <a wire:key="opname-wh-{{ $warehouse->id }}" href="{{ route('stock-opnames.show', $warehouse->id) }}"
                wire:navigate class="block">
                <flux:card class="h-full hover:border-accent hover:shadow-md relative overflow-hidden group cursor-pointer">
                    <div class="relative z-10 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="rounded-xl bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 p-3 shadow-sm shrink-0">
                                <flux:icon.clipboard-document-check class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <flux:heading size="lg" class="!font-bold truncate">{{ $warehouse->name }}</flux:heading>
                                <flux:text class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 line-clamp-1">
                                    {{ $warehouse->description ?: 'Gudang operasional' }}
                                </flux:text>
                            </div>
                        </div>
                    </div>
                </flux:card>
            </a>
        @empty
            <div class="col-span-full py-12 text-center text-sm text-zinc-500">
                Belum ada gudang tersedia.
            </div>
        @endforelse
    </div>
</div>
