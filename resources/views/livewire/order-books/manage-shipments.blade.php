<div x-data="shipmentManager(@js($this->ordersWithItems->flatMap->orderItems->mapWithKeys(fn($i) => [$i->id => $i->item?->weight ?? 0])), @js($this->ordersWithItems->flatMap->orderItems->mapWithKeys(fn($i) => [$i->id => $i->order_id])), @entangle('assignments'), @entangle('totalBatches'))">
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 mb-6">
        <div>
            <flux:heading size="xl">Atur Pembagian Muatan</flux:heading>
            <flux:subheading>
                {{ $orderBook->market?->name }} &bull; {{ $orderBook->book_date->format('d M Y') }} &bull; Sales:
                {{ $orderBook->employee?->name }}
            </flux:subheading>
        </div>
        <div class="flex flex-col lg:flex-row gap-2 w-full lg:w-auto">
            <flux:button :href="route('order-books.show', $orderBook)" wire:navigate variant="filled" icon="arrow-left"
                class="w-full lg:w-auto">
                Kembali
            </flux:button>
            <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                @if ($orderBook->status === 'draft')
                    <flux:modal.trigger name="complete-order-modal">
                        <flux:button variant="primary" icon="check-circle"
                            class="bg-blue-600 hover:bg-blue-700 border-blue-600 flex-1 lg:flex-none">
                            Selesai Order
                        </flux:button>
                    </flux:modal.trigger>
                @elseif ($orderBook->status === 'locked_for_delivery')
                    <flux:badge color="blue" size="lg" icon="lock-closed">Selesai Order (Terkunci)</flux:badge>
                @else
                    <flux:badge color="green" size="lg" icon="lock-closed">Selesai</flux:badge>
                @endif
                @can('daily_sales:read')
                    <flux:button href="{{ route('daily-sales.index') }}" wire:navigate variant="outline" icon="truck" class="flex-1 lg:flex-none">
                        Penjualan Harian
                    </flux:button>
                @endcan
                <flux:button wire:click="addBatch" variant="primary" icon="plus" class="flex-1 lg:flex-none">
                    Tambah Muatan
                </flux:button>
            </div>
        </div>
    </div>

    @if($this->incomingBatches->isNotEmpty())
        <div class="mb-6">
            <flux:heading size="lg" class="mb-3">Muatan Titipan (Pindahan ke Hari Ini)</flux:heading>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($this->incomingBatches as $incBatch)
                    @php
                        $incTotalWeight = 0;
                        foreach($incBatch->shipmentPlan->items as $pi) {
                            if($pi->batch_number == $incBatch->batch_number && $pi->orderItem && $pi->orderItem->item) {
                                $incTotalWeight += $pi->quantity * $pi->orderItem->item->weight;
                            }
                        }
                    @endphp
                    <div class="p-4 bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 rounded-2xl relative overflow-hidden">
                        <div class="flex justify-between items-start mb-2 relative z-10">
                            <div>
                                <div class="font-bold text-amber-900 dark:text-amber-100">Buku: {{ $incBatch->shipmentPlan->orderBook->book_date->format('d M Y') }}</div>
                                <div class="text-xs text-amber-700 dark:text-amber-300">Sales: {{ $incBatch->shipmentPlan->orderBook->employee?->name ?? '-' }}</div>
                            </div>
                            <flux:badge color="warning" size="sm">Muatan {{ $incBatch->batch_number }}</flux:badge>
                        </div>
                        <div class="text-xl font-bold text-amber-900 dark:text-amber-100 relative z-10" x-text="formatWeight({{ $incTotalWeight }})"></div>
                        <div class="mt-2 text-xs font-semibold text-amber-700 dark:text-amber-300 relative z-10">
                            Status: {{ $incBatch->status === 'shipped' ? 'Terkirim' : 'Menunggu Dikirim' }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Batch Weight Summary Cards --}}
    <div class="flex overflow-x-auto gap-3 mb-6 pb-2 snap-x">
        {{-- Grand Total Card --}}
        <div
            class="min-w-[220px] flex-1 shrink-0 rounded-2xl bg-accent p-4 flex flex-col gap-1 snap-start relative overflow-hidden">
            <div class="flex items-center justify-between relative z-10">
                <span class="text-sm font-semibold ">Total Keseluruhan</span>
            </div>
            <div class="flex items-baseline gap-2 relative z-10">
                <span class="text-xl font-bold text-white"
                    x-text="formatWeight(Object.values(batchTotals).reduce((a, b) => a + b, 0))">
                    0 gr
                </span>
                <span class="text-xs text-white/90 font-medium bg-white/20 px-1.5 py-0.5 rounded-md">{{ $this->ordersWithItems->count() }} Pelanggan</span>
            </div>
            <div class="mt-auto relative z-10 pt-2">
                <span class="text-xs text-white/70">Semua muatan digabung</span>
            </div>
        </div>

        @for ($b = 1; $b <= $totalBatches; $b++)
            <div
                class="min-w-[280px] flex-1 shrink-0 rounded-2xl bg-zinc-50 dark:bg-white/5 border {{ ($batchStatuses[$b] ?? '') === 'shipped' ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-500/10' : 'border-zinc-200 dark:border-white/5' }} p-4 flex flex-col gap-1 snap-start relative">
                <div class="flex items-center justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">Muatan {{ $b }}</span>
                        @if (($batchStatuses[$b] ?? '') === 'shipped')
                            <flux:badge color="success" size="sm">Terkirim</flux:badge>
                        @endif
                        @if(isset($batchDates[$b]) && $batchDates[$b] !== $orderBook->book_date->format('Y-m-d'))
                            <flux:badge color="warning" size="sm">{{ \Carbon\Carbon::parse($batchDates[$b])->translatedFormat('d M') }}</flux:badge>
                        @endif
                    </div>
                    @if (($batchStatuses[$b] ?? '') !== 'shipped')
                        <flux:dropdown align="end">
                            <flux:button variant="ghost" size="sm" icon="ellipsis-vertical" class="text-zinc-500! -mr-2 -mt-2" />
                            <flux:menu>
                                <flux:menu.item wire:click="openChangeDateModal({{ $b }})" icon="calendar">Ganti Tanggal</flux:menu.item>
                                @if ($totalBatches > 1 && $b > 1)
                                    <flux:menu.item wire:click="removeBatch({{ $b }})" icon="trash" class="text-red-500!">Hapus Muatan</flux:menu.item>
                                @endif
                            </flux:menu>
                        </flux:dropdown>
                    @endif
                </div>
                <div class="flex items-baseline gap-2">
                    <span class="text-xl font-bold text-zinc-900 dark:text-white"
                        x-text="formatWeight(batchTotals[{{ $b }}] || 0)">
                        0 gr
                    </span>
                    <span class="text-xs text-zinc-500 font-medium bg-zinc-200/50 dark:bg-white/10 px-1.5 py-0.5 rounded-md" x-text="(batchCustomerCounts[{{ $b }}] || 0) + ' Pel.'"></span>
                </div>
                <div class="w-full h-1.5 rounded-full bg-zinc-200 dark:bg-white/10 mt-1">
                    <div class="h-1.5 rounded-full transition-all duration-300"
                        x-bind:class="{
                            'bg-red-500': ((batchTotals[{{ $b }}] || 0) / 7000000) * 100 > 100,
                            'bg-amber-500': ((batchTotals[{{ $b }}] || 0) / 7000000) * 100 > 85 && ((
                                batchTotals[{{ $b }}] || 0) / 7000000) * 100 <= 100,
                            'bg-emerald-500': ((batchTotals[{{ $b }}] || 0) / 7000000) * 100 <= 85
                        }"
                        x-bind:style="`width: ${Math.min(100, ((batchTotals[{{ $b }}] || 0) / 7000000) * 100)}%`">
                    </div>
                </div>
                <span class="text-xs text-zinc-500">Maks. 7 ton/truk</span>

                {{-- Info pemotongan stok pindah ke Penjualan Harian --}}
                <div class="mt-2 pt-3 border-t border-zinc-200 dark:border-white/10 text-[11px] text-zinc-500 flex items-center gap-1.5 relative z-20">
                    <flux:icon.information-circle class="w-3.5 h-3.5 shrink-0" />
                    <span>Potong stok via <strong>Penjualan Harian</strong></span>
                </div>
            </div>
        @endfor
    </div>

    {{-- Main Table --}}
    <div class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden">
        <div class="overflow-auto max-h-[65vh] relative">
            <table class="w-full text-sm">
                <thead class="sticky top-0 z-20 bg-zinc-100 dark:bg-zinc-900 shadow-xs">
                    <tr class="border-b border-zinc-200 dark:border-white/10">
                        <th class="text-left px-4 py-3 font-semibold text-zinc-700 dark:text-zinc-300 min-w-[140px]">
                            Pelanggan</th>
                        <th class="text-left px-4 py-3 font-semibold text-zinc-700 dark:text-zinc-300 min-w-[120px]">
                            Barang</th>
                        <th class="text-center px-4 py-3 font-semibold text-zinc-700 dark:text-zinc-300 min-w-[80px]">
                            Total Qty</th>
                        <th class="text-center px-4 py-3 font-semibold text-zinc-700 dark:text-zinc-300 min-w-[80px]">
                            Berat/Unit</th>
                        @for ($b = 1; $b <= $totalBatches; $b++)
                            @php
                                $colorIdx = ($b - 1) % 6;
                                $textColors = [
                                    'text-emerald-600 dark:text-emerald-400',
                                    'text-red-600 dark:text-red-400',
                                    'text-purple-600 dark:text-purple-400',
                                    'text-rose-600 dark:text-rose-400',
                                    'text-amber-600 dark:text-amber-400',
                                    'text-cyan-600 dark:text-cyan-400',
                                ];
                                $thClass = $textColors[$colorIdx];
                            @endphp
                            <th
                                class="text-center px-4 py-3 font-semibold min-w-[120px] {{ $thClass }}">
                                Muatan {{ $b }}
                            </th>
                        @endfor
                        <th class="text-center px-4 py-3 font-semibold text-zinc-700 dark:text-zinc-300 min-w-[80px]">
                            Sisa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->ordersWithItems as $order)
                        @foreach ($order->orderItems as $orderItemIndex => $orderItem)
                            @php
                                $totalAssigned = collect($assignments[$orderItem->id] ?? [])->sum();
                                $remaining = $orderItem->quantity - $totalAssigned;
                            @endphp
                            <tr wire:key="row-{{ $orderItem->id }}"
                                class="border-b border-zinc-100 dark:border-white/5 transition-colors"
                                x-bind:class="getRowColorClass({{ $orderItem->id }})">
                                {{-- Customer (only show on first item of each order) --}}
                                @if ($orderItemIndex === 0)
                                    <td class="px-4 py-2.5 " rowspan="{{ $order->orderItems->count() }}">
                                        <div class="flex items-start gap-2">
                                            <flux:dropdown align="start">
                                                <flux:button variant="ghost" size="sm" icon="ellipsis-vertical" class="px-2 -ml-2" />
                                                
                                                <flux:menu>
                                                    @for ($b = 1; $b <= $totalBatches; $b++)
                                                        @if (($batchStatuses[$b] ?? '') !== 'shipped')
                                                            <flux:menu.item wire:click="moveToBatch({{ $order->id }}, {{ $b }})">
                                                                Pindah semua ke Muatan {{ $b }}
                                                            </flux:menu.item>
                                                        @endif
                                                    @endfor
                                                </flux:menu>
                                            </flux:dropdown>
                                            <div>
                                                <span
                                                    class="font-medium text-zinc-900 dark:text-white">{{ $order->customer?->name ?? 'Customer Terhapus' }}</span>
                                                <div class="text-xs text-zinc-500 mt-0.5">
                                                    {{ $order->customer?->category?->name ?? '' }}</div>
                                            </div>
                                        </div>
                                    </td>
                                @endif

                                {{-- Item --}}
                                <td class="px-4 py-2.5 text-zinc-700 dark:text-zinc-300">{{ $orderItem->item?->name ?? 'Produk Terhapus' }}
                                </td>

                                {{-- Total Qty --}}
                                <td class="px-4 py-2.5 text-center font-medium text-zinc-900 dark:text-white">
                                    {{ $orderItem->quantity }}</td>

                                {{-- Weight per unit --}}
                                <td class="px-4 py-2.5 text-center text-zinc-500 dark:text-zinc-400 text-xs">
                                    {{ formatWeight($orderItem->item?->weight ?? 0) }}
                                </td>

                                {{-- Batch input columns --}}
                                @for ($b = 1; $b <= $totalBatches; $b++)
                                    <td class="px-2 py-1.5 text-center">
                                        <div class="w-28 mx-auto">
                                            <x-stepper variant="ios"
                                                x-model.number="assignments[{{ $orderItem->id }}][{{ $b }}]"
                                                x-on:input="updateAssignment({{ $orderItem->id }}, {{ $b }}, {{ $orderItem->quantity }})"
                                                min="0" x-bind:max="(parseInt(assignments[{{ $orderItem->id }}][{{ $b }}]) || 0) + remaining({{ $orderItem->id }}, {{ $orderItem->quantity }})"
                                                placeholder="0"
                                                :disabled="($batchStatuses[$b] ?? '') === 'shipped'" />
                                        </div>
                                    </td>
                                @endfor

                                {{-- Remaining --}}
                                <td class="px-4 py-2.5 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium"
                                        x-bind:class="{
                                            'bg-green-100 text-green-800 dark:bg-green-500/20 dark:text-green-300': remaining(
                                                {{ $orderItem->id }}, {{ $orderItem->quantity }}) === 0,
                                            'bg-red-100 text-red-800 dark:bg-red-500/20 dark:text-red-300': remaining(
                                                {{ $orderItem->id }}, {{ $orderItem->quantity }}) < 0,
                                            'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300': remaining(
                                                {{ $orderItem->id }}, {{ $orderItem->quantity }}) > 0
                                        }"
                                        x-text="remaining({{ $orderItem->id }}, {{ $orderItem->quantity }})">
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="{{ 4 + $totalBatches + 1 }}" class="py-12 text-center text-zinc-500">
                                Belum ada pesanan di buku order ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                {{-- Footer Total Row --}}
                @if ($this->ordersWithItems->isNotEmpty())
                    <tfoot class="sticky bottom-0 z-20 border-t-2 border-zinc-300 dark:border-white/15 bg-zinc-100 dark:bg-zinc-900 shadow-[0_-2px_8px_rgba(0,0,0,0.08)]">
                        <tr class="bg-zinc-100 dark:bg-zinc-900">
                            <td class="px-4 py-3 font-bold text-zinc-900 dark:text-white " colspan="4">
                                Total per Muatan
                            </td>
                            @for ($b = 1; $b <= $totalBatches; $b++)
                                <td class="px-4 py-3 text-center font-bold"
                                    x-bind:class="(batchTotals[{{ $b }}] || 0) > 7000000 ? 'text-red-500' :
                                        'text-zinc-900 dark:text-white'">
                                    <span x-text="formatWeight(batchTotals[{{ $b }}] || 0)"></span>
                                    <div x-show="(batchTotals[{{ $b }}] || 0) > 7000000"
                                        class="text-xs font-normal text-red-400" x-cloak>Melebihi 7 ton!</div>
                                </td>
                            @endfor
                            <td></td>
                        </tr>
                        <tr class="bg-zinc-200 dark:bg-zinc-800">
                            <td class="px-4 py-3 font-bold text-zinc-900 dark:text-white " colspan="4">
                                Total Keseluruhan (Semua Muatan)
                            </td>
                            <td class="px-4 py-3 text-center font-bold text-emerald-700 dark:text-emerald-400"
                                colspan="{{ $totalBatches }}">
                                <span
                                    x-text="formatWeight(Object.values(batchTotals).reduce((a, b) => a + b, 0))"></span>
                            </td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Quick actions help text & Save Buttons (sticky bottom bar di desktop, normal di mobile agar tidak tertutup bottom nav) --}}
    <div class="lg:sticky lg:bottom-0 z-30 mt-4 mb-20 lg:mb-0 -mx-2 px-4 py-3 rounded-2xl border border-zinc-200/80 dark:border-white/10 bg-white/90 dark:bg-zinc-900/90 backdrop-blur-md shadow-lg flex flex-col lg:flex-row items-center justify-between gap-3">
        <p class="text-xs text-zinc-500 dark:text-zinc-400 text-center lg:text-left">
            @if ($orderBook->status === 'draft')
                <span class="text-amber-600 dark:text-amber-400 font-medium">Status masih Draft:</span> klik <strong>Selesai Order</strong> di atas terlebih dahulu agar bisa mencetak.
            @else
                Isi kolom muatan sesuai jumlah yang ingin dikirim. Kolom "Sisa" harus 0 sebelum bisa disimpan.
            @endif
        </p>
        
        <div class="flex flex-col lg:flex-row gap-2 w-full lg:w-auto">
            @if ($orderBook->status === 'draft')
                <flux:button wire:click="save('silent')" variant="primary" icon="check" class="w-full lg:w-auto">Simpan Muatan</flux:button>
                <flux:button disabled variant="outline" icon="document-text" class="w-full lg:w-auto">Cetak Nota</flux:button>
                @can('order_books:print-deliveries')
                    <flux:button disabled variant="outline" icon="clipboard-document-list" class="w-full lg:w-auto">Cetak Pengiriman</flux:button>
                @endcan
                <flux:button disabled variant="outline" icon="truck" class="w-full lg:w-auto">Cetak Daftar</flux:button>
            @else
                <flux:button wire:click="save('nota')" variant="outline" icon="document-text" class="w-full lg:w-auto">Simpan & Cetak Nota</flux:button>
                @can('order_books:print-deliveries')
                    <flux:button wire:click="save('delivery')" variant="outline" icon="clipboard-document-list" class="w-full lg:w-auto">Simpan & Cetak Pengiriman</flux:button>
                @endcan
                <flux:button wire:click="save('summary')" variant="primary" icon="truck" class="w-full lg:w-auto">Simpan & Cetak Daftar</flux:button>
            @endif
        </div>
    </div>
    <flux:modal :closable="false" scroll="body" name="complete-order-modal" class="md:w-96 !rounded-3xl">
        <div class="space-y-4">
            <div>
                <flux:heading size="lg">Tandai Selesai Order?</flux:heading>
                <flux:subheading class="mt-1">
                    Buku order ini akan dikunci sehingga sales tidak dapat mengedit pesanan lagi, dan statusnya berubah menjadi <strong>Selesai Order</strong> agar admin bisa langsung mencetak.
                </flux:subheading>
            </div>
            <div class="flex flex-col gap-2 pt-2">
                <flux:button wire:click="markAsCompleted" variant="primary" class="!rounded-full w-full bg-blue-600 hover:bg-blue-700 border-blue-600">
                    Ya, Selesai Order
                </flux:button>
                <flux:modal.close>
                    <flux:button variant="outline" class="!rounded-full w-full">Batal</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    <flux:modal name="shipping-modal" class="md:w-96 !rounded-3xl" :closable="false" scroll="body">
        <form wire:submit="confirmShipping">
            <flux:heading size="lg">Konfirmasi Pengiriman</flux:heading>
            <flux:subheading>Muatan {{ $selectedBatchForShipping }} akan dinaikkan ke truk dan stok gudang dipotong penuh. Retur dapat diinput saat muatan kembali untuk mengembalikan sisa stok ke gudang.</flux:subheading>

            <!-- iOS Style Connected List -->
            <div class="mt-4 bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col relative overflow-hidden">
                <!-- Tanggal -->
                <label class="flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                        Tanggal
                    </span>
                    <div class="flex-1 w-full">
                        <x-date-picker variant="ios" wire:model="shippingDate" placeholder="Pilih Tanggal" />
                    </div>
                    <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                </label>
                <x-error-ios name="shippingDate" />

                <!-- Gudang -->
                <label class="flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                        Gudang
                    </span>
                    <div class="flex-1 w-full">
                        <x-searchable-select wire:model="shippingWarehouseId" :options="$this->warehouses->toArray()" :searchable="false" variant="ios" placeholder="Pilih gudang" />
                    </div>
                </label>
                <x-error-ios name="shippingWarehouseId" />
            </div>

            <div class="mt-6 flex flex-col gap-2">
                <flux:button class="!rounded-full" type="submit" variant="primary">Eksekusi Potong Stok</flux:button>
                <flux:button class="!rounded-full" x-on:click="$flux.modal('shipping-modal').close()" variant="outline">Batal</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="bulk-shipping-modal" class="md:w-96 !rounded-3xl" :closable="false" scroll="body">
        <form wire:submit="confirmBulkShipping">
            <flux:heading size="lg">Konfirmasi Kirim Semua</flux:heading>
            <flux:subheading>Semua muatan yang jadwalnya hari ini akan dikirim sekaligus.</flux:subheading>

            <div class="mt-4 bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col relative overflow-hidden">
                <!-- Tanggal -->
                <label class="flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                        Tanggal
                    </span>
                    <div class="flex-1 w-full">
                        <x-date-picker variant="ios" wire:model="bulkShippingDate" placeholder="Pilih Tanggal" />
                    </div>
                    <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                </label>
                <x-error-ios name="bulkShippingDate" />

                <!-- Gudang -->
                <label class="flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                        Gudang
                    </span>
                    <div class="flex-1 w-full">
                        <x-searchable-select wire:model="bulkShippingWarehouseId" :options="$this->warehouses->toArray()" :searchable="false" variant="ios" placeholder="Pilih gudang" />
                    </div>
                </label>
                <x-error-ios name="bulkShippingWarehouseId" />
            </div>

            <div class="mt-6 flex flex-col gap-2">
                <flux:button class="!rounded-full" type="submit" variant="primary">Kirim & Potong Stok</flux:button>
                <flux:button class="!rounded-full" x-on:click="$flux.modal('bulk-shipping-modal').close()" variant="outline">Batal</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="change-date-modal" class="md:w-96 !rounded-3xl" :closable="false" scroll="body">
        <form wire:submit="confirmChangeDate">
            <flux:heading size="lg">Ganti Tanggal Pengiriman</flux:heading>
            <flux:subheading>Pindah jadwal pengiriman muatan ke hari lain.</flux:subheading>

            <div class="mt-4 bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col relative overflow-hidden">
                <label class="flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-1/3 shrink-0 py-2 select-none">
                        Tanggal
                    </span>
                    <div class="flex-1 w-full">
                        <x-date-picker variant="ios" wire:model="newBatchDate" placeholder="Pilih Tanggal" />
                    </div>
                </label>
                <x-error-ios name="newBatchDate" />
            </div>

            <div class="mt-6 flex flex-col gap-2">
                <flux:button class="!rounded-full" type="submit" variant="primary">Simpan Tanggal</flux:button>
                <flux:button class="!rounded-full" x-on:click="$flux.modal('change-date-modal').close()" variant="outline">Batal</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
@script
    <script>
        Alpine.data('shipmentManager', (itemsWeight, itemToOrder, assignments, totalBatches) => ({
            itemsWeight,
            itemToOrder,
            assignments,
            totalBatches,

            get batchCustomerCounts() {
                let counts = {};
                for (let b = 1; b <= this.totalBatches; b++) counts[b] = new Set();

                for (let itemId in this.assignments) {
                    let batches = this.assignments[itemId];
                    let orderId = this.itemToOrder[itemId];
                    if (!orderId) continue;
                    
                    for (let b = 1; b <= this.totalBatches; b++) {
                        if (parseInt(batches[b]) > 0) {
                            counts[b].add(orderId);
                        }
                    }
                }
                
                let result = {};
                for (let b = 1; b <= this.totalBatches; b++) {
                    result[b] = counts[b].size;
                }
                return result;
            },

            get batchTotals() {
                let totals = {};
                for (let b = 1; b <= this.totalBatches; b++) totals[b] = 0;

                for (let itemId in this.assignments) {
                    let weight = this.itemsWeight[itemId] || 0;
                    let batches = this.assignments[itemId];
                    for (let b = 1; b <= this.totalBatches; b++) {
                        totals[b] += (parseInt(batches[b]) || 0) * weight;
                    }
                }
                return totals;
            },

            formatWeight(grams) {
                let kg = grams / 1000;
                if (kg >= 1000) {
                    return (kg / 1000).toLocaleString('id-ID', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }) + ' Ton';
                } else if (kg >= 1) {
                    return kg.toLocaleString('id-ID', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }) + ' Kg';
                }
                return Math.floor(grams).toLocaleString('id-ID') + ' gr';
            },

            updateAssignment(itemId, changedBatch, maxQty) {
                this.$nextTick(() => {
                    let max = parseInt(maxQty);
                    let val = parseInt(this.assignments[itemId][changedBatch]) || 0;

                    if (val < 0) {
                        val = 0;
                        this.assignments[itemId][changedBatch] = 0;
                    }

                    let sumOther = 0;
                    for (let b = 1; b <= this.totalBatches; b++) {
                        if (b !== changedBatch) {
                            sumOther += parseInt(this.assignments[itemId]?.[b] || 0);
                        }
                    }

                    let allowedMax = max - sumOther;

                    if (val > allowedMax) {
                        this.assignments[itemId][changedBatch] = Math.max(0, allowedMax);
                    }
                });
            },

            remaining(itemId, maxQty) {
                let sum = 0;
                for (let b = 1; b <= this.totalBatches; b++) {
                    sum += parseInt(this.assignments[itemId]?.[b] || 0);
                }
                return maxQty - sum;
            },

            getRowColorClass(itemId) {
                let assignedBatch = null;
                for (let b = 1; b <= this.totalBatches; b++) {
                    if (parseInt(this.assignments[itemId]?.[b] || 0) > 0) {
                        assignedBatch = b;
                        break;
                    }
                }
                
                if (assignedBatch === null) return 'hover:bg-white dark:hover:bg-white/[0.03]';

                const bgColors = [
                    'bg-emerald-50/50 dark:bg-emerald-500/10 hover:bg-emerald-50 dark:hover:bg-emerald-500/20',
                    'bg-red-50/50 dark:bg-red-500/10 hover:bg-red-50 dark:hover:bg-red-500/20',
                    'bg-purple-50/50 dark:bg-purple-500/10 hover:bg-purple-50 dark:hover:bg-purple-500/20',
                    'bg-rose-50/50 dark:bg-rose-500/10 hover:bg-rose-50 dark:hover:bg-rose-500/20',
                    'bg-amber-50/50 dark:bg-amber-500/10 hover:bg-amber-50 dark:hover:bg-amber-500/20',
                    'bg-cyan-50/50 dark:bg-cyan-500/10 hover:bg-cyan-50 dark:hover:bg-cyan-500/20',
                ];
                
                return bgColors[(assignedBatch - 1) % 6];
            }
        }));
    </script>
@endscript
