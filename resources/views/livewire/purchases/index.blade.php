<div>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <div>
            <flux:heading size="xl">Pembelian Harian</flux:heading>
            <flux:subheading>Pilih gudang untuk mencatat barang masuk dari pembelian.</flux:subheading>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        @forelse($this->warehouses as $warehouse)
            <a wire:key="purchase-wh-{{ $warehouse->id }}" href="{{ route('purchases.show', $warehouse->id) }}"
                wire:navigate class="block">
                <flux:card class="h-full hover:border-accent hover:shadow-md relative overflow-hidden group cursor-pointer">
                    <div class="relative z-10 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div class="rounded-xl bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 p-3 shadow-sm shrink-0">
                                <flux:icon.shopping-cart class="w-5 h-5" />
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
