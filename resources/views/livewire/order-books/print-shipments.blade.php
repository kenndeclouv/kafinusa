<div class="p-2 sm:p-4 print:p-0 max-w-[1400px] mx-auto">
    @include('livewire.order-books.partials.draft-print-guard')
    {{-- Print Action Bar (hidden on print) --}}
    <div
        class="no-print flex flex-col lg:flex-row lg:items-end lg:justify-between gap-3 mb-6 p-3 sm:p-4 bg-zinc-100 dark:bg-zinc-900 rounded-2xl border border-zinc-200 dark:border-zinc-700 shadow-sm">

        {{-- Row 1: Kembali (icon) + Cetak + More (1 row compact) --}}
        <div class="flex items-center gap-2" x-data="{
            isDownloading: false,
            downloadImage() {
                this.isDownloading = true;
                if (typeof html2canvas === 'undefined') {
                    let script = document.createElement('script');
                    script.src = '{{ asset("js/html2canvas-pro.min.js") }}';
                    script.onload = () => this.capture();
                    document.head.appendChild(script);
                } else {
                    this.capture();
                }
            },
            capture() {
                const el = document.getElementById('print-container');
                const originalOverflow = el.style.overflow;
                el.style.overflow = 'visible';
        
                html2canvas(el, {
                    scale: 3,
                    backgroundColor: '#ffffff',
                    useCORS: true
                }).then(canvas => {
                    el.style.overflow = originalOverflow;
                    let linkDl = document.createElement('a');
                    linkDl.download = 'pengambilan-barang-{{ Str::slug($orderBook->market?->name) }}-{{ $orderBook->book_date->format('dmY') }}.png';
                    linkDl.href = canvas.toDataURL('image/png');
                    linkDl.click();
                    this.isDownloading = false;
                }).catch(err => {
                    console.error('Error generating image', err);
                    this.isDownloading = false;
                });
            }
        }">
            <flux:button href="{{ route('order-books.shipments', $orderBook) }}" wire:navigate variant="outline"
                icon="arrow-left" class="shrink-0" title="Kembali & Edit" />
            @if ($orderBook->status === 'draft')
                <flux:button disabled variant="outline" icon="lock-closed"
                    class="flex-1 sm:flex-none sm:min-w-[140px]" title="Tandai Selesai Order untuk mencetak">
                    Cetak
                </flux:button>
            @else
                <flux:button onclick="window.print()" variant="primary" icon="printer"
                    class="flex-1 sm:flex-none sm:min-w-[140px]">
                    Cetak
                </flux:button>
            @endif
            <flux:dropdown>
                <flux:button variant="outline" icon="ellipsis-vertical" class="shrink-0" />
                <flux:menu>
                    <flux:menu.item icon="photo" x-on:click="downloadImage()">
                        <span x-show="!isDownloading">Download Image (High-Res)</span>
                        <span x-show="isDownloading">Memproses...</span>
                    </flux:menu.item>
                    @if ($orderBook->status !== 'draft')
                        <flux:menu.item icon="document-arrow-down" onclick="window.print()">Download PDF</flux:menu.item>
                    @else
                        <flux:menu.item icon="lock-closed" disabled>Download PDF (Draft)</flux:menu.item>
                    @endif
                </flux:menu>
            </flux:dropdown>

            <div wire:loading wire:target="returns, petisReturns, returnDate, returnWarehouseId" class="ml-auto hidden sm:flex text-xs text-amber-600 dark:text-amber-400 font-medium items-center gap-1.5">
                <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                <span>Menyimpan retur...</span>
            </div>
        </div>

        {{-- Row 2: Gudang Retur & Tgl Retur Masuk (1 row rapi, kontras jelas pakai variant="default") --}}
        <div class="grid grid-cols-2 lg:flex lg:items-end gap-2.5 pt-2 lg:pt-0 border-t lg:border-t-0 border-zinc-200/70 dark:border-white/10">
            <div class="lg:w-56">
                <label class="block text-[11px] font-semibold uppercase tracking-wide text-zinc-600 dark:text-zinc-300 mb-1">
                    Gudang Retur
                </label>
                <x-searchable-select wire:model.live="returnWarehouseId" :options="$this->availableWarehouses" variant="default" :searchable="false" placeholder="Pilih Gudang" />
            </div>

            <div class="lg:w-48">
                <label class="block text-[11px] font-semibold uppercase tracking-wide text-zinc-600 dark:text-zinc-300 mb-1">
                    Tgl Retur Masuk
                </label>
                <x-date-picker wire:model.live="returnDate" type="date" variant="default" :clearable="false" />
            </div>

            {{-- <div class="col-span-2 lg:ml-auto lg:pb-1.5 flex items-center justify-between gap-2">
                <span class="text-[11px] text-zinc-500 dark:text-zinc-400">
                    Retur otomatis tersimpan & menambah stok gudang.
                </span>
                <div wire:loading wire:target="returns, petisReturns, returnDate, returnWarehouseId" class="sm:hidden text-xs text-amber-600 dark:text-amber-400 font-medium flex items-center gap-1 shrink-0">
                    <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                    <span>Menyimpan...</span>
                </div>
            </div> --}}
        </div>
    </div>

    {{-- The "Paper" Container for printing & mobile scrolling --}}
    <div id="print-container"
        class="w-full overflow-x-auto bg-white print:overflow-visible flex flex-col gap-8 print:block print:gap-0">
        @if ($plan)
            @php
                $items = $this->itemRows;
            @endphp

            @for ($currentBatch = 1; $currentBatch <= $this->totalBatches; $currentBatch++)
                @php
                    $batchTonase = 0;
                    foreach ($this->plan->items as $planItem) {
                        if (!$planItem->orderItem || !$planItem->orderItem->item) continue;
                        if ($planItem->batch_number == $currentBatch && $planItem->quantity > 0) {
                            $batchTonase += ($planItem->quantity * ($planItem->orderItem->item->weight ?? 0));
                        }
                    }
                    $batchRecord = $this->plan->batches->where('batch_number', $currentBatch)->first();
                    $isBatchShipped = $batchRecord && $batchRecord->status === 'shipped';
                @endphp
                <div class="w-full pt-4 print:pt-0 text-black print-half-width @if ($currentBatch > 1) mt-8 print:mt-12 @endif"
                    style="page-break-inside: avoid; padding-right: 15px;">
                    {{-- Document Header --}}
                    <div class="mb-2 border-b-2 border-black pb-2 bg-white text-black print:mb-2 print:pb-1">
                        <div class="text-center mb-2">
                            <h1 class="text-base font-bold uppercase tracking-widest italic inline-block">
                                Daftar Pengambilan Barang Pasar
                                {{ $this->totalBatches > 1 ? "(Muatan $currentBatch)" : '' }}
                            </h1>
                            @if($isBatchShipped)
                                <span class="no-print ml-2 inline-flex items-center gap-1 text-[10px] font-sans not-italic font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    ✓ Terpotong Stok (Gudang: {{ $batchRecord->warehouse?->name ?? 'Pusat' }})
                                </span>
                            @else
                                <span class="no-print ml-2 inline-flex items-center gap-1 text-[10px] font-sans not-italic font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 border border-amber-300">
                                    Belum Dikirim (Draft)
                                </span>
                            @endif
                        </div>
                        <div class="flex items-start justify-between">
                            <div class="text-xs font-semibold tracking-widest uppercase">
                                PASAR : {{ $orderBook->market?->name }}
                            </div>
                            <div class="text-xs font-semibold text-right">
                                Hari / Tgl : {{ $orderBook->book_date->translatedFormat('l / d-m-Y') }}
                            </div>
                        </div>
                    </div>

                    {{-- Main Layout --}}
                    <div class="w-full text-black bg-white">
                        <table class="w-full border-collapse text-[10px]" style="border: 2px solid #000;">
                            <thead>
                                <tr style="background: #e5e7eb;">
                                    <th colspan="2"
                                        style="border: 1px solid #000; padding: 1px 2px; font-weight: bold;">CEK</th>
                                    <th rowspan="2"
                                        style="border: 1px solid #000; padding: 1px 4px; font-weight: bold; font-style: italic;">
                                        NAMA ITEM</th>
                                    <th rowspan="2"
                                        style="border: 1px solid #000; padding: 1px 2px; text-align: center; font-weight: bold; width: 60px;">
                                        MUATAN</th>
                                    <th rowspan="2"
                                        style="border: 1px solid #000; padding: 1px 2px; text-align: center; font-weight: bold; width: 60px;">
                                        RETUR</th>
                                    <th rowspan="2"
                                        style="border: 1px solid #000; padding: 1px 2px; width: 75px; text-align: center; font-weight: bold;">
                                        G.T</th>
                                </tr>
                                <tr style="background: #e5e7eb;">
                                    <th
                                        style="border: 1px solid #000; padding: 1px; text-align: center; width: 28px; font-size: 9px;">
                                        G</th>
                                    <th
                                        style="border: 1px solid #000; padding: 1px; text-align: center; width: 28px; font-size: 9px;">
                                        S</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $id => $item)
                                    @php
                                        $muatan = !empty($item['batches'][$currentBatch]) ? $item['batches'][$currentBatch] : 0;
                                        $ret = (int)($this->returns[$id][$currentBatch] ?? 0);
                                        $gt = $muatan - $ret;
                                    @endphp
                                    <tr>
                                        <td wire:click="toggleCheck({{ $id }}, {{ $currentBatch }}, 'G')" style="border: 1px solid #000; padding: 1px 2px; text-align: center; cursor: pointer; font-size: 13px; font-weight: 800; user-select: none;" class="hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors">
                                            {!! !empty($this->checkG[$id][$currentBatch]) ? 'X' : '&nbsp;' !!}
                                        </td>
                                        <td wire:click="toggleCheck({{ $id }}, {{ $currentBatch }}, 'S')" style="border: 1px solid #000; padding: 1px 2px; text-align: center; cursor: pointer; font-size: 13px; font-weight: 800; user-select: none;" class="hover:bg-zinc-100 dark:hover:bg-zinc-800 transition-colors">
                                            {!! !empty($this->checkS[$id][$currentBatch]) ? 'X' : '&nbsp;' !!}
                                        </td>
                                        <td style="border: 1px solid #000; padding: 1px 4px; font-weight: 500;">
                                            {{ $item['category_name'] }} {{ $item['name'] }}</td>
                                        <td
                                            style="border: 1px solid #000; padding: 1px 2px; text-align: center; font-weight: bold; font-size: 11px;">
                                            {{ $muatan > 0 ? $muatan : '' }}
                                        </td>
                                        <td style="border: 1px solid #000; padding: 0; text-align: center;">
                                            @if($muatan > 0)
                                                <input type="number" wire:model.live.blur="returns.{{ $id }}.{{ $currentBatch }}" x-on:keydown.enter.prevent="$el.blur()" class="w-full text-center border-none p-0 m-0 text-[11px] h-full focus:ring-0 bg-transparent print:bg-transparent print:appearance-auto" min="0" max="{{ $muatan }}" />
                                            @endif
                                        </td>
                                        <td style="border: 1px solid #000; padding: 1px 2px; text-align: center; font-weight: bold; font-size: 11px;">
                                            {{-- G.T dikosongkan sementara (diisi manual) --}}
                                            {{-- {{ (($isBatchShipped || $orderBook->status !== 'draft' || $ret > 0) && $muatan > 0) ? $gt : '' }} --}}
                                        </td>
                                    </tr>
                                @endforeach

                                {{-- Baris tetap paling bawah: Kaleng & Tutup (Retur untuk Produksi Petis) --}}
                                @foreach ($this->petisReturnItems as $petisItem)
                                    <tr wire:key="petis-ret-{{ $petisItem->id }}-{{ $currentBatch }}">
                                        <td style="border: 1px solid #000; padding: 2px;">&nbsp;</td>
                                        <td style="border: 1px solid #000; padding: 2px;">&nbsp;</td>
                                        <td style="border: 1px solid #000; padding: 2px 4px; background: #000; color: #fff; font-weight: 700; text-transform: uppercase; font-style: italic; print-color-adjust: exact; -webkit-print-color-adjust: exact;">
                                            {{ $petisItem->name }}
                                        </td>
                                        <td style="border: 1px solid #000; padding: 2px;">&nbsp;</td>
                                        <td style="border: 1px solid #000; padding: 0; text-align: center;">
                                            <input type="number" wire:model.live.blur="petisReturns.{{ $petisItem->id }}.{{ $currentBatch }}"
                                                x-on:keydown.enter.prevent="$el.blur()"
                                                class="w-full text-center border-none p-0 m-0 text-[11px] h-full focus:ring-0 bg-transparent text-black print:bg-transparent print:appearance-auto font-bold"
                                                min="0" />
                                        </td>
                                        <td style="border: 1px solid #000; padding: 2px;">&nbsp;</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Footer Signatures --}}
                    <div class="mt-4 flex flex-col text-xs bg-white text-black" style="border: 1px solid #000;">
                        <div class="flex" style="border-bottom: 1px solid #000;">
                            <div class="w-[120px] p-1 font-bold italic text-center uppercase"
                                style="border-right: 1px solid #000;">Checker Utama</div>
                            <div class="flex-1 p-1"></div>
                        </div>
                        <div class="flex" style="border-bottom: 1px solid #000;">
                            <div class="w-[120px] p-1 font-bold italic text-center uppercase"
                                style="border-right: 1px solid #000;">Checker Cabang</div>
                            <div class="flex-1 p-1"></div>
                        </div>
                        <div class="flex" style="border-bottom: 1px solid #000;">
                            <div class="w-[120px] p-1 font-bold italic text-center uppercase"
                                style="border-right: 1px solid #000;">Admin </div>
                            <div class="flex-1 p-1"></div>
                        </div>
                        <div class="flex" style="border-bottom: 1px solid #000;">
                            <div class="w-[120px] p-1 font-bold italic text-center uppercase"
                                style="border-right: 1px solid #000;">SALES</div>
                            <div class="flex-1 p-1 font-semibold text-center uppercase">
                                {{ $orderBook->employee?->name }}</div>
                        </div>
                        <div class="flex" style="border-bottom: 1px solid #000;">
                            <div class="w-[120px] p-1 font-bold italic text-center uppercase"
                                style="border-right: 1px solid #000;">TONASE</div>
                            <div class="flex-1 p-1 text-black font-semibold text-center">
                                {{ formatWeight($batchTonase) }}</div>
                        </div>
                        <div class="flex">
                            <div class="w-[120px] p-1 font-bold italic text-center uppercase"
                                style="border-right: 1px solid #000;">DRIVER</div>
                            <div class="flex-1 p-1 font-semibold text-center uppercase"></div>
                        </div>
                    </div>

                    {{-- Print Footer --}}
                    {{-- <div class="mt-4 pt-2" style="border-top: 1px solid #d1d5db; font-size: 11px; color: #9ca3af;">
                        Dicetak pada: {{ now()->translatedFormat('d F Y, H:i') }}
                    </div> --}}
                </div>
            @endfor
        @else
            <div class="text-center py-12 text-zinc-500 w-full min-w-[950px]">
                Belum ada rencana muatan. <a href="{{ route('order-books.shipments', $orderBook) }}"
                    class="text-emerald-600 underline">Buat sekarang</a>.
            </div>
        @endif
    </div>
</div>

<style>
    #print-container table {
        border: 2px solid #000 !important;
        border-collapse: collapse !important;
    }

    #print-container table th,
    #print-container table td {
        border: 1.5px solid #000 !important;
        border-color: #000 !important;
    }

    @media print {
        .no-print {
            display: none !important;
        }

        body {
            font-size: 11px;
        }

        @page {
            size: portrait;
            margin: 8mm;
        }

        table {
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
        }

        .print-half-width {
            width: 50% !important;
        }
    }
</style>
