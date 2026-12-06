<div>
    <div class="flex flex-col gap-4 mb-6 no-print">
        <div>
            <flux:heading size="xl" level="1">Sirkulasi Stok Bulanan</flux:heading>
            <flux:description>Rangkuman mutasi barang masuk, keluar, dan sisa saldo harian.</flux:description>
        </div>
        
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5">
                <div class="col-span-1 sm:w-44" wire:key="filter-warehouse">
                    <x-searchable-select wire:model.live="warehouse_id" :options="$this->warehouses" variant="ios" placeholder="Pilih Gudang" />
                </div>

                <div class="col-span-1 sm:w-44" wire:key="filter-category">
                    <x-searchable-select wire:model.live="item_category_id" :options="$this->categories" variant="ios" placeholder="Pilih Kategori" />
                </div>

                <div class="col-span-1 sm:w-36" wire:key="filter-month">
                    <x-searchable-select wire:model.live="month" :options="$this->months" variant="ios" :searchable="false" />
                </div>

                <div class="col-span-1 sm:w-28" wire:key="filter-year">
                    <x-searchable-select wire:model.live="year" :options="$this->years" variant="ios" :searchable="false" />
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2.5 shrink-0">
                {{-- Segmented control pemilihan satuan: Tonase (Kg) atau Item (Pcs) --}}
                <div>
                    <x-tabs :active="$unit" class="h-10">
                        <button type="button" class="x-tabs-btn" data-tab="kg" wire:click="$set('unit', 'kg')">
                            Tonase (Kg)
                        </button>
                        <button type="button" class="x-tabs-btn" data-tab="pcs" wire:click="$set('unit', 'pcs')">
                            Item (Pcs)
                        </button>
                    </x-tabs>
                </div>

                <flux:button href="{{ route('reports.print-stock-circulation', ['month' => $month, 'year' => $year, 'warehouse_id' => $warehouse_id, 'item_category_id' => $item_category_id, 'unit' => $unit]) }}" target="_blank" variant="primary" icon="printer" class="flex-1 sm:flex-none">
                    Cetak
                </flux:button>
            </div>
        </div>
    </div>

    <!-- Print Header (Only visible when printing) -->
    <div class="hidden print:block mb-6 text-center">
        <h1 class="text-2xl font-bold text-black uppercase">SIRKULASI {{ $this->item_category_id ? strtoupper($this->categories[$this->item_category_id] ?? 'STOK') : 'STOK' }} HARIAN ({{ $unit === 'kg' ? 'KG' : 'ITEM / PCS' }})</h1>
        <h2 class="text-lg font-bold text-black uppercase mt-1">UD. CITRA MAJU BERSAMA</h2>
        <div class="mt-4 text-right text-black font-medium">
            BULAN : {{ \Carbon\Carbon::create()->month((int)$month)->translatedFormat('F') }} {{ $year }}
        </div>
    </div>

    <div class="rounded-2xl bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/5 shadow-xs print:shadow-none print:border-none overflow-hidden print:overflow-visible">
        <!-- Info Satuan Aktif & Mode Tampilan -->
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 bg-zinc-50 dark:bg-zinc-800/40 border-b border-zinc-200 dark:border-white/10 text-xs no-print">
            <div class="flex flex-wrap items-center gap-3">
                <x-tabs :active="$viewMode" @tab-change="$wire.set('viewMode', $event.detail)">
                    <button type="button" class="x-tabs-btn" data-tab="circulation" @click="select('circulation', $el)">
                        Sirkulasi Bulanan
                    </button>
                    <button type="button" class="x-tabs-btn" data-tab="diff" @click="select('diff', $el)">
                        Rekap Selisih (Nyata vs Buku)
                    </button>
                </x-tabs>

                <div class="flex items-center gap-2">
                    <span class="text-zinc-500 font-medium">Satuan:</span>
                    <flux:badge size="sm" color="{{ $unit === 'kg' ? 'emerald' : 'blue' }}" class="font-bold">
                        {{ $unit === 'kg' ? 'Tonase / Kilogram (Kg)' : 'Kuantitas Item (Pcs / Bal / Sak)' }}
                    </flux:badge>
                </div>
            </div>
            <div class="text-[11px] text-zinc-400">
                @if ($viewMode === 'diff')
                    Menampilkan selisih (Stok Gudang - Stok Buku) per hari. Arahkan kursor ke angka untuk detail.
                @else
                    {{ $unit === 'kg' 
                        ? 'Seluruh angka dikonversi otomatis ke Kg berdasarkan berat kemasan barang.' 
                        : 'Menampilkan jumlah fisik barang (bal / sak / pack / pcs).' }}
                @endif
            </div>
        </div>

        @if(!$this->circulationData)
            <div class="py-16 flex flex-col items-center justify-center text-center">
                <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-4 mb-4">
                    <flux:icon.clipboard-document-list class="w-8 h-8 text-zinc-500 dark:text-zinc-400" />
                </div>
                <flux:heading size="lg">Tidak Ada Data</flux:heading>
                <flux:text class="mt-2 max-w-sm text-zinc-500 dark:text-zinc-400">
                    Silakan pilih Gudang dan Kategori Barang yang memiliki data item.
                </flux:text>
            </div>
        @elseif($viewMode === 'diff')
            @include('livewire.reports.partials.diff-circulation-table')
        @elseif($this->isProductionCategory)
            @include('livewire.reports.partials.production-circulation-table')
        @else
            @include('livewire.reports.partials.standard-circulation-table')
        @endif
    </div>
</div>
