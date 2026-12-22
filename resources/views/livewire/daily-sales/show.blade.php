<div x-data="{
        storageKey: @js($this->draftStorageKey()),
        restore() {
            try {
                const raw = localStorage.getItem(this.storageKey);
                const ids = raw ? JSON.parse(raw) : [];
                if (Array.isArray(ids) && ids.length > 0) {
                    $wire.restoreDraftMarkets(ids);
                }
            } catch (e) {}
        },
        addId(key, id) {
            try {
                const raw = localStorage.getItem(key);
                const ids = raw ? JSON.parse(raw) : [];
                if (!ids.includes(id)) {
                    ids.push(id);
                    localStorage.setItem(key, JSON.stringify(ids));
                }
            } catch (e) {}
        },
        removeId(key, id) {
            try {
                const raw = localStorage.getItem(key);
                if (!raw) return;
                const ids = JSON.parse(raw).filter(x => Number(x) !== Number(id));
                localStorage.setItem(key, JSON.stringify(ids));
            } catch (e) {}
        }
    }"
    x-init="restore()"
    @ds-market-added.window="addId($event.detail.key, $event.detail.marketId)"
    @ds-market-removed.window="removeId($event.detail.key, $event.detail.marketId)"
    x-effect="let k = @js($this->draftStorageKey()); if (k !== storageKey) { storageKey = k; restore(); }">
    <!-- Compact Header (sama dengan Stok Gudang) -->
    <div class="flex items-center justify-between gap-3 mb-4">
        <div class="flex items-center gap-3 min-w-0">
            <flux:button variant="filled" icon="arrow-left" href="{{ route('daily-sales.index') }}" wire:navigate class="shrink-0" title="Kembali" />
            <div class="min-w-0">
                <flux:heading size="lg" class="!font-bold truncate">Penjualan: {{ $warehouse->name }}</flux:heading>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">Input barang keluar per pasar (potong stok {{ $warehouse->name }})</p>
            </div>
        </div>
    </div>

    <!-- Filter Row (1 row compact) -->
    <div class="grid grid-cols-2 lg:flex lg:items-center gap-2.5 bg-zinc-50 dark:bg-zinc-900/60 p-3 rounded-2xl border border-zinc-200 dark:border-white/10 mb-4">
        <div class="lg:w-44 min-w-0">
            <x-date-picker wire:model.live="date" type="date" variant="ios" :clearable="false" />
        </div>
        <div class="lg:w-52 min-w-0">
            <x-searchable-select wire:model.live="selected_category_id" :options="$this->categories" variant="ios" size="sm" placeholder="Pilih Kategori..." />
        </div>
    </div>

    @if(!$selected_category_id)
        <div class="py-16 flex flex-col items-center justify-center text-center rounded-3xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5">
            <div class="rounded-full bg-white dark:bg-zinc-800 p-4 mb-4 shadow-sm border border-zinc-200 dark:border-white/10">
                <flux:icon.table-cells class="w-8 h-8 text-zinc-400" />
            </div>
            <flux:heading size="lg">Pilih Kategori Barang</flux:heading>
            <flux:text class="mt-2 text-sm text-zinc-500">Pilih kategori barang di atas untuk mulai mengisi penjualan harian.</flux:text>
        </div>
    @else
        <div class="rounded-2xl border border-zinc-200 dark:border-white/10 overflow-hidden bg-white dark:bg-zinc-900 shadow-sm">
            <div class="bg-zinc-50 dark:bg-zinc-800/80 px-6 py-4 border-b border-zinc-200 dark:border-white/5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <flux:icon.truck class="w-5 h-5 text-zinc-400" />
                    <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm">{{ $this->spreadsheet_title }} — {{ $warehouse->name }}</span>
                </div>
                <div class="flex items-center gap-2 text-xs text-zinc-500">
                    <flux:icon.check-circle class="w-4 h-4 text-green-500" />
                    Tersimpan Otomatis (Enter / Blur)
                </div>
            </div>

            <div class="overflow-x-auto max-h-[650px] relative">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs text-zinc-700 dark:text-zinc-300 uppercase bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 sticky top-0 z-20">
                        <tr>
                            <th class="px-4 py-3 font-semibold sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 min-w-[200px] shadow-[1px_0_0_0_rgba(0,0,0,0.05)] dark:shadow-none">PASAR</th>
                            @foreach($this->result_items as $item)
                                <th class="px-2 py-3 font-semibold text-center min-w-[90px]">
                                    <div>{{ $item->name }}</div>
                                    <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                                </th>
                            @endforeach
                            <th class="px-3 py-3 font-semibold text-center border-l border-zinc-200 dark:border-zinc-700 min-w-[90px] bg-accent/5">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @forelse($grid as $marketId => $row)
                            @php
                                $rowTotal = collect($row['items'])->sum(fn($q) => (float)($q ?: 0));
                            @endphp
                            <tr wire:key="ds-row-{{ $marketId }}-{{ $date }}-{{ $selected_category_id }}"
                                class="hover:bg-zinc-50 dark:hover:bg-white/[0.02] transition-colors group">
                                <td class="px-3 py-2 sticky left-0 z-10 bg-white dark:bg-zinc-900 group-hover:bg-zinc-50 dark:group-hover:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 font-medium">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate">{{ $row['market_name'] }}</span>
                                        @if($this->canEdit)
                                            <button type="button"
                                                wire:click="removeRow({{ $marketId }})"
                                                title="Hapus baris pasar"
                                                class="p-1 rounded-md text-zinc-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors shrink-0 cursor-pointer">
                                                <flux:icon.trash class="w-3.5 h-3.5" />
                                            </button>
                                        @endif
                                    </div>
                                </td>

                                @foreach($this->result_items as $item)
                                    <td class="px-1 py-1.5">
                                        @if($this->canEdit)
                                            <input type="number" step="1" min="0"
                                                wire:key="ds-cell-{{ $marketId }}-{{ $item->id }}"
                                                wire:model.live.blur="grid.{{ $marketId }}.items.{{ $item->id }}"
                                                x-on:keydown.enter.prevent="$el.blur()"
                                                class="w-full text-center bg-transparent border-transparent hover:border-zinc-300 dark:hover:border-zinc-600 focus:bg-white dark:focus:bg-zinc-800 focus:border-accent focus:ring-1 focus:ring-accent rounded-md transition-all py-1.5 text-[15px]"
                                                placeholder="" />
                                        @else
                                            <div class="text-center py-1.5 text-[15px] text-zinc-700 dark:text-zinc-300">
                                                {{ (float)($row['items'][$item->id] ?? 0) > 0 ? $row['items'][$item->id] : '' }}
                                            </div>
                                        @endif
                                    </td>
                                @endforeach

                                <td class="px-3 py-1.5 text-center font-bold border-l border-zinc-200 dark:border-zinc-700 bg-accent/5 text-zinc-800 dark:text-zinc-100">
                                    {{ $rowTotal > 0 ? $rowTotal : '' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $this->result_items->count() + 2 }}" class="px-4 py-8 text-center text-sm text-zinc-400">
                                    Belum ada pasar ditambahkan. Pilih pasar lewat dropdown di bawah untuk mulai mengisi.
                                </td>
                            </tr>
                        @endforelse

                        {{-- Baris tambah pasar baru (dropdown di kiri) --}}
                        @if($this->canEdit && count($this->availableMarkets) > 0)
                            <tr class="bg-zinc-50/70 dark:bg-white/[0.02]">
                                <td class="px-3 py-2 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700">
                                    <x-searchable-select
                                        wire:key="ds-add-market-{{ count($grid) }}-{{ $date }}-{{ $selected_category_id }}"
                                        wire:model.live="addMarketId"
                                        :options="$this->availableMarkets"
                                        size="sm"
                                        placeholder="+ Tambah Pasar..."
                                    />
                                </td>
                                <td colspan="{{ $this->result_items->count() + 1 }}" class="px-4 py-2 text-xs text-zinc-400">
                                    Pilih pasar di sebelah kiri untuk menambahkan baris baru
                                </td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot class="bg-zinc-100 dark:bg-zinc-800 border-t-2 border-zinc-200 dark:border-zinc-700 font-bold sticky bottom-0 z-20">
                        <tr>
                            <td class="px-4 py-3 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400 text-right">TTL</td>
                            @php $grandTotal = 0; @endphp
                            @foreach($this->result_items as $item)
                                @php
                                    $colTotal = collect($grid)->sum(fn($row) => (float)($row['items'][$item->id] ?? 0));
                                    $grandTotal += $colTotal;
                                @endphp
                                <td class="px-2 py-3 text-center text-accent">{{ $colTotal > 0 ? $colTotal : '' }}</td>
                            @endforeach
                            <td class="px-3 py-3 text-center bg-accent/10 border-l border-zinc-200 dark:border-zinc-700 text-accent">
                                {{ $grandTotal > 0 ? $grandTotal : '' }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
