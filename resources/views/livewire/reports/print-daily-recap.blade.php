<div class="p-2 sm:p-4 print:p-0 max-w-[1400px] mx-auto">
    {{-- Print Action Bar (hidden on print) --}}
    <div
        class="no-print flex flex-col lg:flex-row items-center justify-between gap-4 mb-6 p-4 bg-zinc-50 dark:bg-white/5 rounded-2xl border border-zinc-200 dark:border-white/10">

        <div class="flex flex-col lg:flex-row gap-2 w-full lg:w-auto" x-data="{
            isDownloading: false,
            downloadImage() {
                this.isDownloading = true;
                if (typeof html2canvas === 'undefined') {
                    let script = document.createElement('script');
                    script.src = 'https://cdn.jsdelivr.net/npm/html2canvas-pro@2.3.9/dist/html2canvas-pro.min.js';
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
                    linkDl.download = 'rekap-penjualan-{{ $tab }}-{{ $month }}.png';
                    linkDl.href = canvas.toDataURL('image/png');
                    linkDl.click();
                    this.isDownloading = false;
                }).catch(err => {
                    console.error('Error generating image', err);
                    this.isDownloading = false;
                });
            }
        }">

            <flux:button href="{{ route('reports.daily-recap', ['month' => $month, 'categoryId' => $categoryId, 'marketId' => $marketId, 'activeTab' => $tab]) }}" wire:navigate variant="outline"
                icon="arrow-left" class="w-full lg:w-auto">
                Kembali
            </flux:button>
            <flux:button onclick="window.print()" variant="primary" icon="printer"
                class="w-full lg:w-auto hidden lg:flex">
                Cetak
            </flux:button>

            <flux:dropdown>
                <flux:button variant="outline" icon="ellipsis-vertical" class="w-full lg:w-auto px-4" />
                <flux:menu>
                    <flux:menu.item icon="photo" x-on:click="downloadImage()">
                        <span x-show="!isDownloading">Download Image (High-Res)</span>
                        <span x-show="isDownloading">Memproses...</span>
                    </flux:menu.item>
                    <flux:menu.item icon="document-arrow-down" onclick="window.print()">Download PDF</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
        </div>

        <span class="text-sm text-center lg:text-right text-zinc-500 dark:text-zinc-400 w-full lg:w-auto">
            Atau tekan <kbd class="bg-zinc-200 dark:bg-zinc-700 px-1.5 py-0.5 rounded text-xs">Ctrl+P</kbd> untuk cetak
            / simpan PDF.<br>
            Gunakan Layout: <strong class="text-zinc-900 dark:text-zinc-200">Landscape</strong> pada pengaturan printer.
        </span>
    </div>

    {{-- Report Content --}}
    <div id="print-container" class="w-full overflow-x-auto bg-white print:overflow-visible">
        <div class="min-w-[950px] pt-4 print:pt-0 text-black">
            @php
                $reportTitle = match ($tab) {
                    'sales' => 'REKAP PENJUALAN SALES (BULANAN)',
                    'warehouse' => 'REKAP PENJUALAN GUDANG (BULANAN)',
                    default => 'REKAP SELISIH PENJUALAN (GUDANG - SALES)',
                };
                $payload = $this->payload;
                $days = $payload['days'];
                $matrix = $payload[$tab] ?? [];
                $colTotals = [];
                foreach ($this->items as $item) {
                    $colTotals[$item->id] = 0;
                }
            @endphp

            <div class="mb-4 text-black">
                <div class="text-center font-bold leading-tight">
                    <h1 class="text-xl uppercase">{{ $reportTitle }}</h1>
                    <h2 class="text-lg uppercase">UD. CITRA MAJU BERSAMA</h2>
                </div>
                <div class="border-b-[2px] border-black mt-2 w-full flex justify-between pb-1 text-sm font-semibold">
                    <div>Kategori: {{ $this->categoryLabel }} &nbsp;|&nbsp; Pasar: {{ $this->marketLabel }}</div>
                    <div>Bulan: {{ $payload['month_label'] ?? $month }}</div>
                </div>
            </div>

            <table class="w-full border-collapse text-[10px]" style="border: 2px solid #000;">
                <thead>
                    <tr style="background: #e5e7eb;">
                        <th style="border: 1px solid #000; padding: 2px 4px; text-align: center; font-weight: bold; width: 32px;">TGL</th>
                        @foreach ($this->items as $item)
                            <th style="border: 1px solid #000; padding: 2px; text-align: center; font-weight: bold; font-size: 9px;">
                                {{ $item->name }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($days as $day)
                        <tr>
                            <td style="border: 1px solid #000; padding: 1px 4px; text-align: center; font-weight: bold;">{{ $day }}</td>
                            @foreach ($this->items as $item)
                                @php
                                    $hasEntry = isset($matrix[$day][$item->id]);
                                    $val = (float) ($matrix[$day][$item->id] ?? 0);
                                    $colTotals[$item->id] += $val;
                                @endphp
                                <td style="border: 1px solid #000; padding: 1px 2px; text-align: center; font-weight: bold; font-size: 10px; {{ $tab === 'diff' && $hasEntry && $val != 0 ? ($val > 0 ? 'background-color: #fef3c7 !important; color: #92400e;' : 'background-color: #fee2e2 !important; color: #991b1b;') : '' }}">
                                    @if ($tab === 'diff')
                                        {{ $hasEntry ? ($val > 0 ? '+' . formatQuantity($val) : formatQuantity($val)) : '' }}
                                    @else
                                        {{ $val > 0 ? formatQuantity($val) : '' }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="background: #e5e7eb;">
                        <td style="border: 1px solid #000; padding: 2px 4px; font-weight: bold; text-align: center;">TOT</td>
                        @foreach ($this->items as $item)
                            @php $tot = $colTotals[$item->id] ?? 0; @endphp
                            <td style="border: 1px solid #000; padding: 2px; text-align: center; font-weight: bold; font-size: 10px;">
                                @if ($tab === 'diff')
                                    {{ $tot > 0 ? '+' . formatQuantity($tot) : formatQuantity($tot) }}
                                @else
                                    {{ $tot > 0 ? formatQuantity($tot) : '' }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>

            <div class="mt-8 pt-4" style="border-top: 1px solid #d1d5db; font-size: 11px; color: #9ca3af;">
                Dicetak pada: {{ now()->translatedFormat('d F Y, H:i') }}
            </div>
        </div>
    </div>
</div>

<style>
    table {
        border: 2px solid #000 !important;
        border-collapse: collapse !important;
    }

    table th,
    table td {
        border: 1px solid #000 !important;
        border-color: #000 !important;
    }

    @media print {
        .no-print {
            display: none !important;
        }

        body {
            font-size: 11px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        @page {
            size: landscape;
            margin: 8mm;
        }

        table {
            page-break-inside: auto;
        }

        tr {
            page-break-inside: avoid;
        }
    }
</style>
