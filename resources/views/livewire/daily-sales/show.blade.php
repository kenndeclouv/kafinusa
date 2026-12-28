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
        <div x-data="{ layout: localStorage.getItem('ds_layout_mode') || 'item_rows' }"
             x-init="$watch('layout', v => localStorage.setItem('ds_layout_mode', v))"
             class="space-y-4">
        <div class="rounded-2xl border border-zinc-200 dark:border-white/10 overflow-hidden bg-white dark:bg-zinc-900 shadow-sm">
            <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-6 py-3 border-b border-zinc-200 dark:border-white/5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <flux:icon.truck class="w-4 h-4 text-zinc-400 shrink-0" />
                    <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">{{ $this->spreadsheet_title }} — {{ $warehouse->name }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="shrink-0">
                        <x-tabs active="item_rows" @tab-change="layout = $event.detail" x-init="$nextTick(() => { active = layout; sync(); })">
                            <button type="button" class="x-tabs-btn !py-1 !px-2.5 !text-xs" data-tab="item_rows" @click="select('item_rows', $el)">
                                Item ↓ Pasar →
                            </button>
                            <button type="button" class="x-tabs-btn !py-1 !px-2.5 !text-xs" data-tab="market_rows" @click="select('market_rows', $el)">
                                Pasar ↓ Item →
                            </button>
                        </x-tabs>
                    </div>
                    <div class="hidden sm:flex items-center gap-1.5 text-xs text-zinc-500 shrink-0">
                        <flux:icon.check-circle class="w-4 h-4 text-green-500" />
                        <span>Auto-save</span>
                    </div>
                </div>
            </div>

            {{-- MODE 1 (DEFAULT): Item atas ke bawah (rows), Pasar kiri ke kanan (columns) --}}
            <div x-show="layout === 'item_rows'" class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative" style="contain: layout paint;">
                <table class="w-auto text-xs text-left border-r border-zinc-200 dark:border-zinc-700/60">
                    <thead class="text-[11px] text-zinc-700 dark:text-zinc-300 uppercase bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 sticky top-0 z-20">
                        <tr>
                            <th class="px-2.5 py-2.5 font-semibold sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 w-[112px] min-w-[104px] shadow-[1px_0_0_0_rgba(0,0,0,0.05)] dark:shadow-none">ITEM</th>
                            @foreach($grid as $marketId => $row)
                                <th wire:key="ds-th-m-{{ $marketId }}" class="px-1.5 py-2 font-semibold text-center w-[92px] min-w-[84px] max-w-[110px] border-r border-zinc-200 dark:border-zinc-700/60">
                                    <div class="flex items-center justify-center gap-0.5">
                                        <span class="truncate">{{ $row['market_name'] }}</span>
                                        @if($this->canEdit)
                                            <button type="button"
                                                wire:click="removeRow({{ $marketId }})"
                                                title="Hapus pasar {{ $row['market_name'] }}"
                                                class="p-0.5 rounded text-zinc-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors shrink-0 cursor-pointer">
                                                <flux:icon.trash class="w-3 h-3" />
                                            </button>
                                        @endif
                                    </div>
                                </th>
                            @endforeach
                            @if($this->canEdit && count($this->availableMarkets) > 0)
                                <th class="px-1.5 py-1.5 w-[140px] min-w-[135px] bg-zinc-50 dark:bg-zinc-800/60">
                                    <x-searchable-select
                                        wire:key="ds-add-market-tr-{{ count($grid) }}-{{ $date }}-{{ $selected_category_id }}"
                                        wire:model.live="addMarketId"
                                        :options="$this->availableMarkets"
                                        size="sm"
                                        placeholder="+ Pasar..."
                                    />
                                </th>
                            @endif
                            <th class="px-2 py-2.5 font-semibold text-center border-l border-zinc-200 dark:border-zinc-700 w-[68px] min-w-[64px] bg-accent/5">TOTAL</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach($this->result_items as $item)
                            @php
                                $itemRowTotal = collect($grid)->sum(fn($r) => (float)($r['items'][$item->id] ?? 0));
                            @endphp
                            <tr wire:key="ds-item-row-{{ $item->id }}-{{ $date }}-{{ $selected_category_id }}"
                                class="hover:bg-zinc-50 dark:hover:bg-white/[0.02] transition-colors">
                                <td class="px-2.5 py-1.5 sticky left-0 z-10 bg-white dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700 font-medium whitespace-nowrap">
                                    <div>{{ $item->name }}</div>
                                    <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                                </td>
                                @foreach($grid as $marketId => $row)
                                    <td class="px-1 py-1 border-r border-zinc-200/60 dark:border-zinc-800">
                                        @if($this->canEdit)
                                            <input type="number" step="1" min="0"
                                                wire:key="ds-cell-tr-{{ $marketId }}-{{ $item->id }}"
                                                wire:model.live.blur="grid.{{ $marketId }}.items.{{ $item->id }}"
                                                x-on:keydown.enter.prevent="$el.blur()"
                                                class="w-full text-center bg-transparent border-transparent hover:border-zinc-300 dark:hover:border-zinc-600 focus:bg-white dark:focus:bg-zinc-800 focus:border-accent focus:ring-1 focus:ring-accent rounded-md transition-all py-1 text-sm"
                                                placeholder="" />
                                        @else
                                            <div class="text-center py-1 text-sm text-zinc-700 dark:text-zinc-300">
                                                {{ (float)($row['items'][$item->id] ?? 0) > 0 ? $row['items'][$item->id] : '' }}
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                                @if($this->canEdit && count($this->availableMarkets) > 0)
                                    <td class="px-1 py-1 text-center text-xs text-zinc-300 dark:text-zinc-700"></td>
                                @endif
                                <td class="px-2 py-1 text-center font-bold border-l border-zinc-200 dark:border-zinc-700 bg-accent/5 text-zinc-800 dark:text-zinc-100">
                                    {{ $itemRowTotal > 0 ? $itemRowTotal : '' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-zinc-100 dark:bg-zinc-800 border-t-2 border-zinc-200 dark:border-zinc-700 font-bold sticky bottom-0 z-20">
                        <tr>
                            <td class="px-4 py-3 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400 text-right">TTL</td>
                            @php $grandTotalTr = 0; @endphp
                            @foreach($grid as $marketId => $row)
                                @php
                                    $mColTotal = collect($row['items'])->sum(fn($q) => (float)($q ?: 0));
                                    $grandTotalTr += $mColTotal;
                                @endphp
                                <td class="px-2 py-3 text-center text-accent border-r border-zinc-200 dark:border-zinc-700/60">{{ $mColTotal > 0 ? $mColTotal : '' }}</td>
                            @endforeach
                            @if($this->canEdit && count($this->availableMarkets) > 0)
                                <td></td>
                            @endif
                            <td class="px-3 py-3 text-center bg-accent/10 border-l border-zinc-200 dark:border-zinc-700 text-accent">
                                {{ $grandTotalTr > 0 ? $grandTotalTr : '' }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- MODE 2: Pasar atas ke bawah (rows), Item kiri ke kanan (columns) --}}
            <div x-show="layout === 'market_rows'" style="display: none; contain: layout paint;" class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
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

        {{-- Retur dari Pasar (Otomatis dari Buku Order / PrintShipments) --}}
        @php $ret = $this->marketReturns; @endphp
        <div class="rounded-2xl border border-zinc-200 dark:border-white/10 overflow-hidden bg-white dark:bg-zinc-900 shadow-sm">
            <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-6 py-3 border-b border-zinc-200 dark:border-white/5 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <flux:icon.arrow-uturn-left class="w-4 h-4 text-emerald-500 shrink-0" />
                    <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">Retur dari Pasar</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 shrink-0">
                        Otomatis Buku Order
                    </span>
                </div>
                @if($ret['grandTotal'] > 0)
                    <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 shrink-0">
                        Total: {{ $ret['grandTotal'] }}
                    </span>
                @endif
            </div>

            @if(empty($ret['markets']))
                <div class="px-4 py-8 text-center text-xs sm:text-sm text-zinc-400 dark:text-zinc-500">
                    Belum ada retur dari pasar untuk {{ $this->spreadsheet_title }} di {{ $warehouse->name }} pada tanggal ini.
                </div>
            @else
                {{-- MODE 1: Item ↓ Pasar → --}}
                <div x-show="layout === 'item_rows'" class="sticky-matrix overflow-auto max-h-[50dvh] lg:max-h-[58vh] overscroll-contain relative" style="contain: layout paint;">
                    <table class="w-auto text-xs text-left border-r border-zinc-200 dark:border-zinc-700/60">
                        <thead class="text-[11px] text-zinc-700 dark:text-zinc-300 uppercase bg-zinc-100 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700 sticky top-0 z-20">
                            <tr>
                                <th class="px-2.5 py-2.5 font-semibold sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 w-[112px] min-w-[104px] shadow-[1px_0_0_0_rgba(0,0,0,0.05)] dark:shadow-none">ITEM</th>
                                @foreach($ret['markets'] as $mKey => $mName)
                                    <th class="px-2 py-2 font-semibold text-center w-[92px] min-w-[84px] max-w-[110px] border-r border-zinc-200 dark:border-zinc-700/60 truncate">
                                        {{ $mName }}
                                    </th>
                                @endforeach
                                <th class="px-2 py-2.5 font-semibold text-center border-l border-zinc-200 dark:border-zinc-700 w-[68px] min-w-[64px] bg-emerald-500/5 text-emerald-700 dark:text-emerald-400">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach($this->result_items as $item)
                                @php $rowTot = $ret['itemTotals'][$item->id] ?? 0; @endphp
                                <tr>
                                    <td class="px-2.5 py-1.5 sticky left-0 z-10 bg-white dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700 font-medium whitespace-nowrap">
                                        <div>{{ $item->name }}</div>
                                        <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                                    </td>
                                    @foreach($ret['markets'] as $mKey => $mName)
                                        @php $qty = $ret['matrix'][$mKey][$item->id] ?? 0; @endphp
                                        <td class="px-2 py-1.5 text-center text-sm border-r border-zinc-200/60 dark:border-zinc-800 {{ $qty > 0 ? 'font-semibold text-emerald-600 dark:text-emerald-400' : 'text-zinc-300 dark:text-zinc-700' }}">
                                            {{ $qty > 0 ? $qty : '' }}
                                        </td>
                                    @endforeach
                                    <td class="px-2 py-1.5 text-center font-bold border-l border-zinc-200 dark:border-zinc-700 bg-emerald-500/5 text-emerald-700 dark:text-emerald-400">
                                        {{ $rowTot > 0 ? $rowTot : '' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-zinc-100 dark:bg-zinc-800 border-t-2 border-zinc-200 dark:border-zinc-700 font-bold sticky bottom-0 z-20">
                            <tr>
                                <td class="px-4 py-3 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400 text-right">TTL</td>
                                @foreach($ret['markets'] as $mKey => $mName)
                                    <td class="px-2 py-3 text-center text-emerald-600 dark:text-emerald-400 border-r border-zinc-200 dark:border-zinc-700/60">
                                        {{ ($ret['marketTotals'][$mKey] ?? 0) > 0 ? $ret['marketTotals'][$mKey] : '' }}
                                    </td>
                                @endforeach
                                <td class="px-3 py-3 text-center bg-emerald-500/10 border-l border-zinc-200 dark:border-zinc-700 text-emerald-600 dark:text-emerald-400">
                                    {{ $ret['grandTotal'] > 0 ? $ret['grandTotal'] : '' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- MODE 2: Pasar ↓ Item → --}}
                <div x-show="layout === 'market_rows'" style="display: none; contain: layout paint;" class="sticky-matrix overflow-auto max-h-[50dvh] lg:max-h-[58vh] overscroll-contain relative">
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
                                <th class="px-3 py-3 font-semibold text-center border-l border-zinc-200 dark:border-zinc-700 min-w-[90px] bg-emerald-500/5 text-emerald-700 dark:text-emerald-400">TOTAL</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach($ret['markets'] as $mKey => $mName)
                                <tr>
                                    <td class="px-3 py-2 sticky left-0 z-10 bg-white dark:bg-zinc-900 border-r border-zinc-200 dark:border-zinc-700 font-medium truncate">
                                        {{ $mName }}
                                    </td>
                                    @foreach($this->result_items as $item)
                                        @php $qty = $ret['matrix'][$mKey][$item->id] ?? 0; @endphp
                                        <td class="px-2 py-2 text-center text-[15px] {{ $qty > 0 ? 'font-semibold text-emerald-600 dark:text-emerald-400' : 'text-zinc-300 dark:text-zinc-700' }}">
                                            {{ $qty > 0 ? $qty : '' }}
                                        </td>
                                    @endforeach
                                    <td class="px-3 py-2 text-center font-bold border-l border-zinc-200 dark:border-zinc-700 bg-emerald-500/5 text-emerald-700 dark:text-emerald-400">
                                        {{ ($ret['marketTotals'][$mKey] ?? 0) > 0 ? $ret['marketTotals'][$mKey] : '' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-zinc-100 dark:bg-zinc-800 border-t-2 border-zinc-200 dark:border-zinc-700 font-bold sticky bottom-0 z-20">
                            <tr>
                                <td class="px-4 py-3 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400 text-right">TTL</td>
                                @foreach($this->result_items as $item)
                                    @php $cTot = $ret['itemTotals'][$item->id] ?? 0; @endphp
                                    <td class="px-2 py-3 text-center text-emerald-600 dark:text-emerald-400">{{ $cTot > 0 ? $cTot : '' }}</td>
                                @endforeach
                                <td class="px-3 py-3 text-center bg-emerald-500/10 border-l border-zinc-200 dark:border-zinc-700 text-emerald-600 dark:text-emerald-400">
                                    {{ $ret['grandTotal'] > 0 ? $ret['grandTotal'] : '' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </div>
        </div>
    @endif
</div>
