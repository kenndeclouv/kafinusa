@php
    $hasMissingRaw = $selected_category_id && collect($grid)->contains(function ($row) {
        $resTotal = collect($row['results'] ?? [])->sum(fn ($v) => (float) ($v ?: 0));
        $rawQty = (float) ($row['raw_quantity'] ?? 0);
        return $resTotal > 0 && $rawQty <= 0;
    });
@endphp

<div class="space-y-4"
     data-missing-raw="{{ $hasMissingRaw ? '1' : '0' }}"
     x-data="{
        isBlocked() {
            return this.$el.dataset.missingRaw === '1';
        },
        init() {
            this._onBeforeUnload = (e) => {
                if (this.isBlocked()) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            };
            this._onNavigate = (e) => {
                if (!this.isBlocked()) return;
                e.preventDefault();
                // Pastikan global loading spinner langsung mati saat navigasi dibatalkan
                document.dispatchEvent(new CustomEvent('livewire:navigated'));
                $flux.modal('missing-raw-modal').show();
            };
            window.addEventListener('beforeunload', this._onBeforeUnload);
            document.addEventListener('livewire:navigate', this._onNavigate);
            this.$cleanup?.(() => {
                window.removeEventListener('beforeunload', this._onBeforeUnload);
                document.removeEventListener('livewire:navigate', this._onNavigate);
            });
        }
     }">
    <!-- Compact Header (sama dengan Stok Gudang) -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <flux:button variant="filled" icon="arrow-left" href="{{ route('productions.index') }}" wire:navigate class="shrink-0" title="Kembali" />
            <div class="min-w-0">
                <flux:heading size="lg" class="!font-bold truncate">Produksi: {{ $warehouse->name }}</flux:heading>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">Input Spreadsheet Harian</p>
            </div>
        </div>
        @if($selected_category_id)
            <flux:button variant="outline" icon="printer" title="Cetak"
                href="{{ route('productions.print', ['warehouse' => $warehouse->id, 'date' => $date, 'category' => $selected_category_id]) }}" wire:navigate
                class="shrink-0" />
        @endif
    </div>

    <!-- Filter Row (1 row compact) -->
    <div class="grid grid-cols-2 lg:flex lg:items-center gap-2.5 bg-zinc-50 dark:bg-zinc-900/60 p-3 rounded-2xl border border-zinc-200 dark:border-white/10">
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
            <flux:heading size="lg">Pilih Kategori Produksi</flux:heading>
            <flux:text class="mt-2 text-sm text-zinc-500">Pilih Kategori Produksi di atas untuk mulai mengisi spreadsheet.</flux:text>
        </div>
    @elseif(empty($grid))
        <div class="py-16 flex flex-col items-center justify-center text-center rounded-3xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5">
            <div class="rounded-full bg-white dark:bg-zinc-800 p-4 mb-4 shadow-sm border border-zinc-200 dark:border-white/10">
                <flux:icon.users class="w-8 h-8 text-zinc-400" />
            </div>
            <flux:heading size="lg">Belum Ada Tim</flux:heading>
            <flux:text class="mt-2 text-sm text-zinc-500">Belum ada tim yang ditugaskan ke gudang ini.</flux:text>
            @can('warehouses:read')
                <flux:button href="{{ route('teams.index') }}" variant="primary" class="mt-6" wire:navigate>Ke Master Tim</flux:button>
            @endcan
        </div>
    @else
        <div>
            <div class="rounded-2xl border border-zinc-200 dark:border-white/10 overflow-hidden bg-white dark:bg-zinc-900 shadow-sm">
                <div class="bg-zinc-50 dark:bg-zinc-800/80 px-6 py-4 border-b border-zinc-200 dark:border-white/5 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <flux:icon.document-text class="w-5 h-5 text-zinc-400" />
                        <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm">{{ $this->spreadsheet_title }}</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-zinc-500">
                        <flux:icon.check-circle class="w-4 h-4 text-green-500" />
                        Tersimpan Otomatis
                    </div>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-zinc-700 dark:text-zinc-300 uppercase bg-zinc-100/50 dark:bg-zinc-800 border-b border-zinc-200 dark:border-zinc-700">
                            <tr>
                                <th class="px-4 py-3 font-semibold z-10 bg-zinc-100 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 w-32 shadow-[1px_0_0_0_rgba(0,0,0,0.05)] dark:shadow-none">NO / TIM</th>
                                @foreach($this->result_items as $item)
                                    <th class="px-2 py-3 font-semibold text-center min-w-[80px]">{{ $item->name }}</th>
                                @endforeach
                                <th class="px-3 py-3 font-semibold text-center border-l border-zinc-200 dark:border-zinc-700 min-w-[140px]">BAHAN BAKU</th>
                                <th class="px-3 py-3 font-semibold text-center border-l border-zinc-200 dark:border-zinc-700 min-w-[100px] bg-accent/5">TTL BAHAN</th>
                                <th class="px-4 py-3 font-semibold text-center min-w-[140px] z-10 bg-zinc-100 dark:bg-zinc-800 border-l border-zinc-200 dark:border-zinc-700 shadow-[-1px_0_0_0_rgba(0,0,0,0.05)] dark:shadow-none">KETERANGAN</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach($grid as $teamId => $row)
                                <tr class="hover:bg-zinc-50 dark:hover:bg-white/[0.02] transition-colors group">
                                    <td class="px-4 py-2 z-10 bg-white dark:bg-zinc-900 group-hover:bg-zinc-50 dark:group-hover:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 font-medium">
                                        <div class="flex items-center gap-2">
                                            <span class="text-zinc-400 text-xs w-4">{{ $loop->iteration }}</span>
                                            <span class="truncate">{{ $row['team_name'] }}</span>
                                        </div>
                                    </td>
                                    
                                    @foreach($this->result_items as $item)
                                        <td class="px-1 py-1.5">
                                            <input type="number" step="0.01" min="0" wire:key="res-{{ $teamId }}-{{ $item->id }}" wire:model.live.blur="grid.{{ $teamId }}.results.{{ $item->id }}"
                                                x-on:keydown.enter.prevent="$el.blur()"
                                                class="w-full text-center bg-transparent border-transparent hover:border-zinc-300 dark:hover:border-zinc-600 focus:bg-white dark:focus:bg-zinc-800 focus:border-accent focus:ring-1 focus:ring-accent rounded-md transition-all py-1.5 text-[15px]"
                                                placeholder="" />
                                        </td>
                                    @endforeach
                                    
                                    @php
                                        $rawRows = $row['raw_materials'] ?? [['raw_item_id' => $row['raw_item_id'] ?? null, 'raw_quantity' => $row['raw_quantity'] ?? '']];
                                        $rowRawSum = collect($rawRows)->sum(fn ($rm) => (float) ($rm['raw_quantity'] ?: 0));
                                        $rowResTotal = collect($row['results'] ?? [])->sum(fn ($v) => (float) ($v ?: 0));
                                        $rowMissingRaw = $rowResTotal > 0 && $rowRawSum <= 0;
                                    @endphp
                                    <td class="px-2 py-1.5 border-l border-zinc-200 dark:border-zinc-700 align-top">
                                        <div class="flex flex-col gap-1.5">
                                            @foreach ($rawRows as $rmIdx => $rm)
                                                <div class="flex items-center gap-1" wire:key="raw-item-{{ $teamId }}-{{ $rmIdx }}">
                                                    <div class="flex-1 min-w-[140px]">
                                                        <x-searchable-select wire:model.live="grid.{{ $teamId }}.raw_materials.{{ $rmIdx }}.raw_item_id"
                                                            :options="$this->raw_items->mapWithKeys(fn($i) => [$i->id => ($i->category?->name ?? '') . ' ' . $i->name])"
                                                            size="sm" placeholder="Pilih..." />
                                                    </div>
                                                    @if (count($rawRows) > 1)
                                                        <button type="button" wire:click="removeRawMaterialRow({{ $teamId }}, {{ $rmIdx }})"
                                                            title="Hapus merk ini"
                                                            class="w-6 h-6 rounded-lg text-zinc-400 hover:text-rose-500 hover:bg-rose-500/10 flex items-center justify-center shrink-0 cursor-pointer">
                                                            <flux:icon.x-mark class="w-3.5 h-3.5" />
                                                        </button>
                                                    @endif
                                                </div>
                                            @endforeach
                                            <button type="button" wire:click="addRawMaterialRow({{ $teamId }})"
                                                class="self-start inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/10 cursor-pointer">
                                                <flux:icon.plus class="w-3 h-3" />
                                                Tambah Merk
                                            </button>
                                        </div>
                                    </td>
                                    
                                    <td class="px-2 py-1.5 border-l border-zinc-200 dark:border-zinc-700 align-top {{ $rowMissingRaw ? 'bg-rose-500/10 ring-1 ring-inset ring-rose-500/50' : 'bg-accent/5' }}">
                                        <div class="flex flex-col gap-1.5">
                                            @foreach ($rawRows as $rmIdx => $rm)
                                                <div class="w-[100px] mx-auto" wire:key="raw-qty-{{ $teamId }}-{{ $rmIdx }}">
                                                    <x-stepper step="1" min="0" variant="inside" wire:model.live.blur="grid.{{ $teamId }}.raw_materials.{{ $rmIdx }}.raw_quantity" />
                                                </div>
                                            @endforeach
                                        </div>
                                        @if($rowMissingRaw)
                                            <div class="text-[10px] font-semibold text-rose-600 dark:text-rose-400 text-center mt-0.5">
                                                Wajib diisi
                                            </div>
                                        @endif
                                    </td>
                                    
                                    @if($loop->first)
                                        <td rowspan="{{ count($grid) }}" class="p-4 align-top border-l border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 min-w-[200px] w-[240px]">
                                            <div class="flex flex-col gap-1.5 font-medium text-[15px] tracking-tight text-zinc-700 dark:text-zinc-300 whitespace-nowrap">
                                                <div class="flex items-center" title="Bahan Jadi">
                                                    <span class="w-8 shrink-0">BJ</span>
                                                    <span class="w-4 text-center">=</span>
                                                    <span class="ml-2 flex-1">{{ $this->formatQty($this->summary['L']) }} kg</span>
                                                </div>
                                                
                                                <div class="flex items-center" title="Bahan Baku">
                                                    <span class="w-8 shrink-0">BB</span>
                                                    <span class="w-4 text-center">=</span>
                                                    <span class="ml-2 flex-1">{{ $this->formatQty($this->summary['P']) }} kg</span>
                                                </div>
                                                
                                                <div class="flex items-center pt-1 mt-1">
                                                    <span class="w-8 shrink-0"></span>
                                                    <span class="w-4 text-center"></span>
                                                    <span class="ml-2 flex-1 font-bold {{ $this->summary['selisih'] < 0 ? 'text-red-500' : 'text-zinc-700 dark:text-zinc-300' }}">
                                                        {{ $this->summary['selisih'] == 0 ? '-' : $this->formatQty($this->summary['selisih']) . ' kg' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-zinc-100/50 dark:bg-zinc-800 border-t border-zinc-200 dark:border-zinc-700 font-bold">
                            <tr>
                                <td class="px-4 py-3 z-10 bg-zinc-100/50 dark:bg-zinc-800 border-r border-zinc-200 dark:border-zinc-700 text-zinc-600 dark:text-zinc-400 text-right">TTL</td>
                                @foreach($this->result_items as $item)
                                    @php
                                        $colTotal = collect($grid)->sum(fn($row) => (float)($row['results'][$item->id] ?? 0));
                                    @endphp
                                    <td class="px-2 py-3 text-center text-accent">{{ $colTotal > 0 ? $colTotal : '' }}</td>
                                @endforeach
                                <td class="px-2 py-3 border-l border-zinc-200 dark:border-zinc-700"></td>
                                <td class="px-2 py-3 text-center bg-accent/10 border-l border-zinc-200 dark:border-zinc-700">
                                    @php
                                        $rawTotal = collect($grid)->sum(fn($row) => (float)($row['raw_quantity'] ?? 0));
                                    @endphp
                                    {{ $rawTotal > 0 ? $rawTotal : '' }}
                                </td>
                                <td class="px-4 py-3 border-l border-zinc-200 dark:border-zinc-700"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <flux:modal :closable="false" scroll="body" name="missing-raw-modal" class="md:w-96 !rounded-3xl">
        <div class="space-y-4 text-center">
            <div class="w-12 h-12 rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-400 flex items-center justify-center mx-auto">
                <flux:icon.exclamation-triangle class="w-6 h-6" />
            </div>
            <div>
                <flux:heading size="lg">TTL Bahan Belum Diisi!</flux:heading>
                <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1.5">
                    Ada baris produksi yang sudah diisi hasilnya (<strong>BJ</strong>), tetapi kolom <strong>TTL BAHAN (BB)</strong> masih kosong. Lengkapi terlebih dahulu sebelum keluar.
                </p>
            </div>
            <div class="pt-2">
                <flux:modal.close>
                    <flux:button variant="primary" class="w-full !rounded-full">Mengerti, Isi Sekarang</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>
</div>
