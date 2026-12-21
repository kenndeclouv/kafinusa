<div class="p-2 sm:p-4 print:p-0 max-w-[1500px] mx-auto">
    {{-- Print Action Bar (hidden on print) --}}
    <div class="no-print flex flex-col sm:flex-row items-center justify-between gap-4 mb-6 p-4 bg-zinc-50 dark:bg-white/5 rounded-2xl border border-zinc-200 dark:border-white/10">
        <div class="flex items-center gap-2">
            <flux:button href="{{ $isGlobal ? route('stock-mutations.global') : route('stock-mutations.show', $warehouse->id) }}" wire:navigate variant="outline" icon="arrow-left">
                Kembali
            </flux:button>
            <flux:button onclick="window.print()" variant="primary" icon="printer">
                Cetak Halaman
            </flux:button>
        </div>

        <span class="text-sm text-zinc-500">
            Tekan <kbd class="bg-zinc-200 dark:bg-zinc-700 px-1.5 py-0.5 rounded text-xs">Ctrl+P</kbd> untuk mencetak atau menyimpan sebagai PDF.
        </span>
    </div>

    {{-- Printable Container --}}
    <div id="print-container" class="bg-white text-zinc-900 p-6 rounded-2xl border border-zinc-200 print:border-none print:p-0 text-xs">
        {{-- Report Header --}}
        <div class="text-center mb-6 pb-4 border-b border-zinc-300">
            <h1 class="text-lg font-bold uppercase tracking-wider">Laporan Sirkulasi & Opname Stok Barang ({{ $unit === 'kg' ? 'KG' : 'ITEM / PCS' }})</h1>
            <p class="text-sm font-medium text-zinc-700 mt-1">
                Gudang: <span class="font-bold">{{ $isGlobal ? 'Global (Semua Gudang)' : $warehouse->name }}</span> | Kategori: <span class="font-bold">{{ $category?->name ?? 'Semua' }}</span> | Periode: <span class="font-bold">{{ $monthLabel }}</span>
            </p>
        </div>

        {{-- Table Replica of MBAK YUL Spreadsheet --}}
        <div class="overflow-x-auto">
            <table class="w-full text-[10px] text-center border-collapse border border-zinc-400">
                <thead>
                    <tr class="bg-zinc-100 font-bold text-zinc-800">
                        <th rowspan="2" class="border border-zinc-400 px-2 py-1.5 w-10">TGL</th>
                        @foreach ($items as $item)
                            <th colspan="4" class="border border-zinc-400 px-2 py-1 bg-zinc-200/70">
                                {{ $item->name }}
                            </th>
                        @endforeach
                    </tr>
                    <tr class="bg-zinc-50 text-[9px] font-semibold text-zinc-600">
                        @foreach ($items as $item)
                            <th class="border border-zinc-400 px-1 py-0.5 bg-emerald-50 text-emerald-800">IN</th>
                            <th class="border border-zinc-400 px-1 py-0.5 bg-blue-50 text-blue-800">OUT</th>
                            <th class="border border-zinc-400 px-1 py-0.5 bg-teal-50 text-teal-800">BUKU</th>
                            <th class="border border-zinc-400 px-1 py-0.5 bg-purple-50 text-purple-800">NYATA</th>
                        @endforeach
                    </tr>
                    {{-- Row Stok Awal --}}
                    <tr class="bg-amber-50/60 font-semibold text-[9px]">
                        <td class="border border-zinc-400 px-1 py-1 font-bold text-amber-900">AWAL</td>
                        @foreach ($items as $item)
                            <td class="border border-zinc-400 px-1 py-1 text-zinc-400"></td>
                            <td class="border border-zinc-400 px-1 py-1 text-zinc-400"></td>
                            <td class="border border-zinc-400 px-1 py-1 font-bold text-amber-900">
                                {{ formatQuantity($initialStocks[$item->id] ?? 0) }}
                            </td>
                            <td class="border border-zinc-400 px-1 py-1 text-zinc-400"></td>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($days as $day)
                        <tr class="hover:bg-zinc-50 {{ $day % 2 === 0 ? 'bg-zinc-50/40' : '' }}">
                            <td class="border border-zinc-400 px-1 py-1 font-bold bg-zinc-100">{{ $day }}</td>
                            @foreach ($items as $item)
                                @php
                                    $in = $matrixIn[$day][$item->id] ?? 0;
                                    $out = $matrixOut[$day][$item->id] ?? 0;
                                    $book = $dailyBook[$day][$item->id] ?? 0;
                                    $actual = $dailyActual[$day][$item->id] ?? null;
                                    $diff = $dailyDiff[$day][$item->id] ?? null;
                                @endphp
                                <td class="border border-zinc-400 px-1 py-1 text-emerald-700">
                                    {{ $in > 0 ? formatQuantity($in) : '' }}
                                </td>
                                <td class="border border-zinc-400 px-1 py-1 text-blue-700">
                                    {{ $out > 0 ? formatQuantity($out) : '' }}
                                </td>
                                <td class="border border-zinc-400 px-1 py-1 font-medium text-zinc-900">
                                    {{ formatQuantity($book) }}
                                </td>
                                <td class="border border-zinc-400 px-1 py-1 font-bold {{ $diff !== null && $diff != 0 ? 'bg-rose-100 text-rose-800' : 'text-purple-800' }}">
                                    {{ $actual !== null ? formatQuantity($actual) : '' }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-zinc-200 font-bold text-zinc-900">
                        <td class="border border-zinc-400 px-1 py-1.5">TOT IN/OUT</td>
                        @foreach ($items as $item)
                            <td class="border border-zinc-400 px-1 py-1.5 text-emerald-800">
                                {{ ($totals['in'][$item->id] ?? 0) > 0 ? formatQuantity($totals['in'][$item->id]) : '' }}
                            </td>
                            <td class="border border-zinc-400 px-1 py-1.5 text-blue-800">
                                {{ ($totals['out'][$item->id] ?? 0) > 0 ? formatQuantity($totals['out'][$item->id]) : '' }}
                            </td>
                            <td class="border border-zinc-400 px-1 py-1.5 font-bold" colspan="2">
                                Akhir: {{ formatQuantity($totals['ending_book'][$item->id] ?? 0) }}
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Signatures --}}
        <div class="mt-12 grid grid-cols-3 gap-6 text-center text-xs print:mt-16">
            <div>
                <p class="font-medium text-zinc-600">Dibuat Oleh (Checker),</p>
                <div class="h-16"></div>
                <p class="font-bold underline">{{ auth()->user()->name }}</p>
            </div>
            <div>
                <p class="font-medium text-zinc-600">Kepala Gudang,</p>
                <div class="h-16"></div>
                <p class="font-bold underline">( ........................................ )</p>
            </div>
            <div>
                <p class="font-medium text-zinc-600">Mengetahui (Pimpinan),</p>
                <div class="h-16"></div>
                <p class="font-bold underline">( ........................................ )</p>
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
        border: 1.5px solid #000 !important;
        border-color: #000 !important;
    }
</style>
