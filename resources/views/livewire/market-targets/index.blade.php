<div>
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
        <div>
            <flux:heading size="xl">Target Pasar</flux:heading>
            <flux:subheading>Atur target tonase harian per pasar (dalam Kg). Perubahan otomatis tersimpan (Enter / Blur).</flux:subheading>
        </div>
        <div class="w-full lg:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari pasar..." clearable />
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <flux:table class="[&_th:first-child]:!ps-6 [&_td:first-child]:!ps-6 [&_th:last-child]:!pe-6 [&_td:last-child]:!pe-6">
                <flux:table.columns>
                    <flux:table.column sortable :sorted="$sortBy === 'name'" :direction="$sortDirection" wire:click="sort('name')">Pasar</flux:table.column>
                    <flux:table.column sortable :sorted="$sortBy === 'daily_target_kg'" :direction="$sortDirection" wire:click="sort('daily_target_kg')" class="text-right">Target Harian (Kg)</flux:table.column>
                    <flux:table.column class="text-right">Setara (Ton)</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($this->markets as $market)
                        @php
                            $kgVal = (float) ($targets[$market->id] ?? $market->daily_target_kg ?? 0);
                        @endphp
                        <flux:table.row wire:key="mt-row-{{ $market->id }}">
                            <flux:table.cell>
                                <div class="font-semibold text-zinc-900 dark:text-white">{{ $market->name }}</div>
                                <div class="text-xs text-zinc-400">{{ $market->code }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="text-right">
                                @can('markets:update')
                                    <div class="w-40 ms-auto">
                                        <flux:input
                                            type="number"
                                            min="0"
                                            step="100"
                                            wire:key="mt-input-{{ $market->id }}"
                                            wire:model.live.blur="targets.{{ $market->id }}"
                                            x-on:keydown.enter.prevent="$el.blur()"
                                            class="text-right font-mono font-semibold"
                                        />
                                    </div>
                                @else
                                    <span class="font-mono font-semibold">{{ number_format($kgVal, 0, ',', '.') }} Kg</span>
                                @endcan
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-mono text-zinc-600 dark:text-zinc-300">
                                {{ number_format($kgVal / 1000, 2, ',', '.') }} Ton
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="3" class="text-center py-8 text-zinc-500">
                                Tidak ada data.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </div>

        @if ($this->markets->total() > 0)
            <flux:pagination :paginator="$this->markets" class="p-4" />
        @endif
    </div>
</div>
