<div>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <div>
            <flux:heading size="xl">Dashboard Mutasi Stok</flux:heading>
            <flux:subheading>Pilih gudang untuk melihat buku mutasi (ledger) dan mengatur stok manual.</flux:subheading>
        </div>
    </div>

    @can('stock_mutations:read-global')
        @php
            $confirmedIds = $this->todayConfirmedWarehouseIds;
            $totalWarehouses = $this->warehouses->count();
            $doneWarehouses = $this->warehouses->whereIn('id', $confirmedIds)->count();
        @endphp
        <a wire:key="warehouse-global" href="{{ route('stock-mutations.global') }}"
            wire:navigate class="block mb-6">
            <flux:card
                class="border-emerald-500/30 bg-emerald-50/40 dark:bg-emerald-500/[0.06] hover:border-emerald-500 hover:shadow-md relative overflow-hidden group cursor-pointer transition-all">
                <div
                    class="absolute right-0 top-1/2 -translate-y-1/2 -mr-6 text-emerald-500/10 pointer-events-none group-hover:scale-110 transition-transform duration-300">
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
                                Gabungan total stok, mutasi, &amp; selisih dari seluruh gudang operasional
                            </flux:text>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        @if ($totalWarehouses > 0)
                            <flux:badge size="sm" color="{{ $doneWarehouses === $totalWarehouses ? 'emerald' : 'amber' }}" icon="{{ $doneWarehouses === $totalWarehouses ? 'check-circle' : 'clock' }}">
                                Hari Ini: {{ $doneWarehouses }} / {{ $totalWarehouses }} Selesai
                            </flux:badge>
                        @endif
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold shadow-xs group-hover:bg-emerald-700 transition-colors">
                            <span>Buka Rekap</span>
                            <flux:icon.arrow-right class="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" />
                        </div>
                    </div>
                </div>
            </flux:card>
        </a>

        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                Gudang Operasional ({{ $totalWarehouses }})
            </span>
        </div>
    @endcan

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        @forelse($this->warehouses as $warehouse)
            @php
                $isDoneToday = in_array($warehouse->id, $this->todayConfirmedWarehouseIds);
            @endphp
            <a wire:key="warehouse-{{ $warehouse->id }}" href="{{ route('stock-mutations.show', $warehouse->id) }}"
                wire:navigate class="block">
                <flux:card
                    class="h-full hover:border-accent hover:shadow-md relative overflow-hidden group cursor-pointer transition-all">
                    <!-- Background Decoration -->
                    <div
                        class="absolute top-0 right-0 -mt-6 -mr-6 text-zinc-100 dark:text-zinc-800/50 pointer-events-none group-hover:scale-110 transition-transform duration-300">
                        <flux:icon.building-office class="w-28 h-28 opacity-50" />
                    </div>

                    <div class="relative z-10 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <div
                                class="rounded-xl bg-zinc-900 dark:bg-white text-white dark:text-zinc-900 p-3 shadow-sm shrink-0">
                                <flux:icon.building-office class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <flux:heading size="lg" class="!font-bold truncate">{{ $warehouse->name }}</flux:heading>
                                <flux:text class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5 line-clamp-1">
                                    {{ $warehouse->description ?: 'Gudang operasional' }}
                                </flux:text>
                            </div>
                        </div>

                        @can('stock_mutations:read-global')
                            <div class="shrink-0">
                                @if ($isDoneToday)
                                    <flux:badge size="sm" color="emerald" icon="check-circle">Selesai</flux:badge>
                                @else
                                    <flux:badge size="sm" color="zinc">Belum</flux:badge>
                                @endif
                            </div>
                        @endcan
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
