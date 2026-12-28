<div class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">Daftar Harga Kompetitor</flux:heading>
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400 mt-0.5">
                Bandingkan harga kita dengan harga kompetitor (per pasar maupun default/global).
            </flux:text>
        </div>

        @canany(['competitors:read', 'competitors:create', 'competitor_prices:update'])
            <div class="flex flex-wrap items-center gap-2">
                @can('competitor_prices:update')
                    <flux:button wire:click="saveSnapshot" variant="outline" icon="camera">
                        Simpan Snapshot Hari Ini
                    </flux:button>
                @endcan
                @canany(['competitors:read', 'competitors:create'])
                    <flux:button wire:click="openCompetitorsModal" variant="primary" icon="building-storefront">
                        Kelola Kompetitor ({{ $this->competitors->count() }})
                    </flux:button>
                @endcanany
            </div>
        @endcanany
    </div>

    <!-- Filter Bar (iOS Style Connected List) -->
    <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col lg:flex-row relative overflow-hidden">
        <label class="flex-1 flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
            <flux:icon.magnifying-glass class="w-4 h-4 text-zinc-400 mr-2.5 shrink-0" />
            <input wire:model.live.debounce.300ms="search" type="text"
                placeholder="Cari barang, kode, atau kategori..."
                class="w-full bg-transparent border-none outline-none focus:ring-0 text-[15px] text-zinc-900 dark:text-white placeholder-zinc-400 px-0 py-2" />
            <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10 lg:hidden"></div>
            <div class="hidden lg:block absolute right-0 top-3 bottom-3 w-px bg-zinc-200 dark:bg-white/10"></div>
        </label>

        <label class="w-full lg:w-52 shrink-0 flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
            <span class="text-[14px] font-medium text-zinc-500 dark:text-zinc-400 shrink-0 mr-2 select-none">Kategori</span>
            <div class="flex-1 min-w-0">
                <x-searchable-select wire:model.live="categoryId"
                    :options="$this->categories->pluck('name', 'id')->toArray() + ['all' => 'Semua']"
                    :searchable="true" variant="ios" placeholder="Pilih kategori..." />
            </div>
            <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10 lg:hidden"></div>
            <div class="hidden lg:block absolute right-0 top-3 bottom-3 w-px bg-zinc-200 dark:bg-white/10"></div>
        </label>

        <label class="w-full lg:w-60 shrink-0 flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
            <span class="text-[14px] font-medium text-zinc-500 dark:text-zinc-400 shrink-0 mr-2 select-none">Pasar</span>
            <div class="flex-1 min-w-0">
                <x-searchable-select wire:model.live="marketId"
                    :options="['' => 'Default / Global'] + $this->markets->pluck('name', 'id')->toArray()"
                    :searchable="true" variant="ios" placeholder="Default / Global" />
            </div>
            <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10 lg:hidden"></div>
            <div class="hidden lg:block absolute right-0 top-3 bottom-3 w-px bg-zinc-200 dark:bg-white/10"></div>
        </label>

        <label class="w-full lg:w-52 shrink-0 flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
            <span class="text-[14px] font-medium text-zinc-500 dark:text-zinc-400 shrink-0 mr-2 select-none">Harga</span>
            <div class="flex-1 min-w-0">
                <x-searchable-select wire:model.live="ourPriceType"
                    :options="$this->availablePriceTypes"
                    variant="ios" placeholder="Pilih tipe..." />
            </div>
        </label>
    </div>

    <!-- Info Banner -->
    <div class="flex flex-wrap items-center gap-3 text-xs text-zinc-500 dark:text-zinc-400 px-1">
        <span class="inline-flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            Kita lebih murah (Selisih &minus;)
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
            Kita lebih mahal (Selisih +)
        </span>
        <span class="inline-flex items-center gap-1.5">
            <span class="w-2.5 h-2.5 rounded-full bg-zinc-400"></span>
            Harga sama
        </span>
        @if ($marketId !== '')
            <span class="inline-flex items-center gap-1.5 text-amber-600 dark:text-amber-400 font-medium">
                &bull; Nilai berlabel &ldquo;Default&rdquo; mewarisi harga global; ketik angka baru untuk membuat harga khusus pasar ini.
            </span>
        @endif
    </div>

    <!-- Tabs: Harga Saat Ini vs Riwayat Harga (Bulanan) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="w-full sm:w-auto">
            <x-tabs :active="$viewMode" :full="true" class="sm:!w-auto" @tab-change="$wire.set('viewMode', $event.detail)">
                <button type="button" class="x-tabs-btn !py-1.5 !px-4 !text-xs font-semibold" data-tab="current" @click="select('current', $el)">
                    Harga Saat Ini
                </button>
                <button type="button" class="x-tabs-btn !py-1.5 !px-4 !text-xs font-semibold" data-tab="history" @click="select('history', $el)">
                    Riwayat Harga (Per Bulan)
                </button>
            </x-tabs>
        </div>

        @if ($viewMode === 'history')
            <div class="w-full sm:w-52">
                <x-searchable-select wire:model.live="historyMonth" :options="$this->availableHistoryMonths" variant="ios" :searchable="false" placeholder="Pilih Bulan..." />
            </div>
        @endif
    </div>

    <!-- Excel-style Comparison Matrix -->
    @if ($this->competitors->isEmpty())
        <div class="rounded-3xl border border-dashed border-zinc-300 dark:border-white/15 bg-zinc-50 dark:bg-white/[0.02] py-16 px-6 text-center">
            <div class="w-12 h-12 rounded-2xl bg-zinc-200/70 dark:bg-white/10 text-zinc-500 dark:text-zinc-300 flex items-center justify-center mx-auto mb-3">
                <flux:icon.building-storefront class="w-6 h-6" />
            </div>
            <flux:heading size="lg">Belum ada kompetitor</flux:heading>
            <flux:text class="text-sm text-zinc-500 dark:text-zinc-400 mt-1 mb-4">
                Tambahkan minimal 1 nama kompetitor untuk mulai membandingkan harga.
            </flux:text>
            @can('competitors:create')
                <flux:button wire:click="openCompetitorsModal" variant="primary" icon="plus">
                    Tambah Kompetitor
                </flux:button>
            @endcan
        </div>
    @elseif ($viewMode === 'history')
        @php
            $hMatrix = $this->historyMatrix;
            $hCells = $hMatrix['cells'];
            $hOur = $hMatrix['ourPrices'];
        @endphp
        <div class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 overflow-hidden shadow-xs w-full">
            <div class="px-4 py-2.5 bg-zinc-50 dark:bg-zinc-800/70 border-b border-zinc-200 dark:border-zinc-800 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-semibold text-zinc-700 dark:text-zinc-200">
                    Riwayat Perbandingan: {{ $this->availableHistoryMonths[$historyMonth] ?? $historyMonth }}
                </span>
                <span class="text-zinc-500 dark:text-zinc-400">
                    Menampilkan snapshot terakhir di bulan tersebut. Klik &ldquo;Simpan Snapshot Hari Ini&rdquo; untuk merekam semua harga saat ini.
                </span>
            </div>
            <div class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200">
                            <th rowspan="2" class="sticky left-0 z-20 bg-zinc-100 dark:bg-zinc-800 text-left px-3.5 py-2 font-bold border border-zinc-200 dark:border-zinc-700/80 min-w-[200px] whitespace-nowrap">
                                Barang
                            </th>
                            <th rowspan="2" class="text-right px-3.5 py-2 font-bold border border-zinc-200 dark:border-zinc-700/80 min-w-[115px] whitespace-nowrap">
                                Harga Kita<br>
                                <span class="text-[10px] font-normal text-zinc-500 dark:text-zinc-400">({{ $this->availablePriceTypes[$ourPriceType] ?? ucfirst($ourPriceType) }})</span>
                            </th>
                            @foreach ($this->competitors as $comp)
                                <th colspan="2" class="text-center px-3 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80 whitespace-nowrap bg-zinc-100/80 dark:bg-zinc-800">
                                    {{ $comp->name }}
                                </th>
                            @endforeach
                        </tr>
                        <tr class="bg-zinc-50 dark:bg-zinc-800/70 text-zinc-500 dark:text-zinc-400 text-[10px] uppercase tracking-wider">
                            @foreach ($this->competitors as $comp)
                                <th class="text-right px-2.5 py-1.5 font-semibold border border-zinc-200 dark:border-zinc-700/80 w-[135px] whitespace-nowrap">Harga</th>
                                <th class="text-right px-2.5 py-1.5 font-semibold border border-zinc-200 dark:border-zinc-700/80 min-w-[140px] whitespace-nowrap">Selisih</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->items as $item)
                            @php
                                $ourHistPrice = (int) ($hOur[$item->id] ?? 0);
                            @endphp
                            <tr class="hover:bg-zinc-50 dark:hover:bg-white/[0.03]" wire:key="cph-item-{{ $item->id }}">
                                <td class="sticky left-0 z-10 bg-white dark:bg-zinc-900 px-3.5 py-2 border border-zinc-200 dark:border-zinc-800 whitespace-nowrap font-semibold text-zinc-900 dark:text-white">
                                    {{ ($item->category?->name ?? 'Lain-lain') . ' ' . $item->name }}
                                </td>
                                <td class="px-3.5 py-2 text-right font-mono font-semibold text-zinc-900 dark:text-white border border-zinc-200 dark:border-zinc-800 whitespace-nowrap tabular-nums bg-zinc-50/50 dark:bg-white/[0.02]">
                                    {{ $ourHistPrice > 0 ? number_format($ourHistPrice, 0, ',', '.') : '—' }}
                                </td>

                                @foreach ($this->competitors as $comp)
                                    @php
                                        $hCell = $hCells[$item->id][$comp->id] ?? null;
                                        $cPrice = $hCell ? $hCell['price'] : null;
                                        $rowOur = $hCell && $hCell['our_price'] > 0 ? $hCell['our_price'] : $ourHistPrice;
                                        $hDiff = ($cPrice !== null && $cPrice > 0 && $rowOur > 0) ? ($rowOur - $cPrice) : null;
                                    @endphp
                                    <td class="px-2.5 py-2 text-right border border-zinc-200 dark:border-zinc-800 align-middle">
                                        @if ($hCell && $cPrice > 0)
                                            <div class="font-mono font-medium text-zinc-800 dark:text-zinc-200 tabular-nums">
                                                {{ number_format($cPrice, 0, ',', '.') }}
                                            </div>
                                            <div class="text-[9px] text-zinc-400">
                                                {{ $hCell['date'] }}
                                            </div>
                                        @else
                                            <span class="text-zinc-400">—</span>
                                        @endif
                                    </td>
                                    <td class="px-2.5 py-2 text-right border border-zinc-200 dark:border-zinc-800 align-middle whitespace-nowrap">
                                        @if ($hDiff === null)
                                            <span class="text-zinc-400">—</span>
                                        @elseif ($hDiff < 0)
                                            <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">-{{ number_format(abs($hDiff), 0, ',', '.') }}</span>
                                            <span class="ml-1 text-[9px] font-medium text-emerald-600/80 dark:text-emerald-400/80">murah</span>
                                        @elseif ($hDiff > 0)
                                            <span class="font-mono font-bold text-rose-600 dark:text-rose-400 tabular-nums">+{{ number_format($hDiff, 0, ',', '.') }}</span>
                                            <span class="ml-1 text-[9px] font-medium text-rose-600/80 dark:text-rose-400/80">mahal</span>
                                        @else
                                            <span class="font-mono font-semibold text-zinc-500 dark:text-zinc-400 tabular-nums">0</span>
                                            <span class="ml-1 text-[9px] text-zinc-400">sama</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 2 + ($this->competitors->count() * 2) }}" class="py-12 text-center text-sm text-zinc-500 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-800">
                                    Belum ada riwayat harga pada bulan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        @php
            $matrix = $this->priceMatrix;
            $canEditPrice = auth()->user()?->can('competitor_prices:update');
        @endphp
        <div class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 overflow-hidden shadow-xs w-full">
            <div class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative">
                <table class="w-full text-xs border-collapse">
                    <thead>
                        <tr class="bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200">
                            <th rowspan="2" class="sticky left-0 z-20 bg-zinc-100 dark:bg-zinc-800 text-left px-3.5 py-2 font-bold border border-zinc-200 dark:border-zinc-700/80 min-w-[200px] whitespace-nowrap">
                                Barang
                            </th>
                            <th rowspan="2" class="text-right px-3.5 py-2 font-bold border border-zinc-200 dark:border-zinc-700/80 min-w-[115px] whitespace-nowrap">
                                Harga Kita<br>
                                <span class="text-[10px] font-normal text-zinc-500 dark:text-zinc-400">{{ $this->availablePriceTypes[$ourPriceType] ?? ucfirst($ourPriceType) }}</span>
                            </th>
                            @foreach ($this->competitors as $comp)
                                <th colspan="2" class="text-center px-3 py-1.5 font-bold border border-zinc-200 dark:border-zinc-700/80 whitespace-nowrap bg-zinc-100/80 dark:bg-zinc-800">
                                    {{ $comp->name }}
                                </th>
                            @endforeach
                        </tr>
                        <tr class="bg-zinc-50 dark:bg-zinc-800/70 text-zinc-500 dark:text-zinc-400 text-[10px] uppercase tracking-wider">
                            @foreach ($this->competitors as $comp)
                                <th class="text-right px-2.5 py-1.5 font-semibold border border-zinc-200 dark:border-zinc-700/80 w-[135px] whitespace-nowrap">Harga</th>
                                <th class="text-right px-2.5 py-1.5 font-semibold border border-zinc-200 dark:border-zinc-700/80 min-w-[140px] whitespace-nowrap">Selisih</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->items as $item)
                            @php
                                $ourPrice = (int) data_get($item->prices, $ourPriceType, 0);
                            @endphp
                            <tr class="hover:bg-zinc-50 dark:hover:bg-white/[0.03] transition-colors" wire:key="cp-item-{{ $item->id }}">
                                <td class="sticky left-0 z-10 bg-white dark:bg-zinc-900 px-3.5 py-2 border border-zinc-200 dark:border-zinc-800 whitespace-nowrap font-semibold text-zinc-900 dark:text-white">
                                    {{ ($item->category?->name ?? 'Lain-lain') . ' ' . $item->name }}
                                </td>
                                <td class="px-3.5 py-2 text-right font-mono font-semibold text-zinc-900 dark:text-white border border-zinc-200 dark:border-zinc-800 whitespace-nowrap tabular-nums bg-zinc-50/50 dark:bg-white/[0.02] align-middle">
                                    {{ $ourPrice > 0 ? number_format($ourPrice, 0, ',', '.') : '-' }}
                                </td>

                                @foreach ($this->competitors as $comp)
                                    @php
                                        $cell = $matrix[$item->id][$comp->id] ?? ['price' => null, 'is_override' => false, 'is_fallback' => false, 'overrides' => []];
                                        $compPrice = $cell['price'];
                                        $diff = ($compPrice !== null && $ourPrice > 0) ? ($ourPrice - $compPrice) : null;
                                        $overrides = $cell['overrides'] ?? [];
                                    @endphp
                                    <td class="p-0 border border-zinc-200 dark:border-zinc-800 align-middle {{ $cell['is_override'] ? 'bg-sky-500/[0.06]' : '' }}"
                                        wire:key="cp-{{ $item->id }}-{{ $comp->id }}-{{ $marketId ?: 'global' }}">
                                        @if ($canEditPrice)
                                            <input type="text"
                                                inputmode="numeric"
                                                value="{{ $compPrice !== null ? number_format($compPrice, 0, ',', '.') : '' }}"
                                                placeholder="—"
                                                x-on:change="$wire.savePrice({{ $item->id }}, {{ $comp->id }}, $event.target.value)"
                                                x-on:keydown.enter="$event.target.blur()"
                                                class="w-[135px] bg-transparent text-right font-mono text-xs px-2.5 py-2 text-zinc-900 dark:text-white placeholder-zinc-400/60 focus:outline-none focus:bg-emerald-500/10 focus:ring-1 focus:ring-inset focus:ring-emerald-500 tabular-nums" />
                                        @else
                                            <div class="px-2.5 py-2 text-right font-mono text-zinc-800 dark:text-zinc-200 tabular-nums">
                                                {{ $compPrice !== null ? number_format($compPrice, 0, ',', '.') : '—' }}
                                            </div>
                                        @endif

                                        @if ($cell['is_fallback'])
                                            <div class="px-2.5 pb-1 text-right text-[9px] font-medium text-amber-600 dark:text-amber-400">Default</div>
                                        @elseif ($cell['is_override'])
                                            <div class="px-2.5 pb-1 text-right text-[9px] font-medium text-sky-600 dark:text-sky-400">Khusus Pasar</div>
                                        @endif
                                    </td>
                                    <td class="px-2.5 py-1.5 text-right border border-zinc-200 dark:border-zinc-800 align-middle whitespace-nowrap">
                                        @if ($diff === null)
                                            <span class="text-zinc-400">—</span>
                                        @elseif ($diff < 0)
                                            <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">-{{ number_format(abs($diff), 0, ',', '.') }}</span>
                                            <span class="ml-1 text-[9px] font-medium text-emerald-600/80 dark:text-emerald-400/80">murah</span>
                                        @elseif ($diff > 0)
                                            <span class="font-mono font-bold text-rose-600 dark:text-rose-400 tabular-nums">+{{ number_format($diff, 0, ',', '.') }}</span>
                                            <span class="ml-1 text-[9px] font-medium text-rose-600/80 dark:text-rose-400/80">mahal</span>
                                        @else
                                            <span class="font-mono font-semibold text-zinc-500 dark:text-zinc-400 tabular-nums">0</span>
                                            <span class="ml-1 text-[9px] text-zinc-400">sama</span>
                                        @endif

                                        @if ($marketId === '' && !empty($overrides))
                                            <div class="mt-1 flex flex-wrap justify-end gap-1 max-w-[200px] ml-auto">
                                                @foreach ($overrides as $ov)
                                                    @php
                                                        $ovDiff = $ourPrice > 0 ? ($ourPrice - $ov['price']) : null;
                                                        $ovColor = $ovDiff === null ? 'text-zinc-500 bg-zinc-100 dark:bg-zinc-800'
                                                            : ($ovDiff < 0 ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-500/10'
                                                            : ($ovDiff > 0 ? 'text-rose-600 dark:text-rose-400 bg-rose-500/10'
                                                            : 'text-zinc-500 bg-zinc-100 dark:bg-zinc-800'));
                                                    @endphp
                                                    <button type="button"
                                                        wire:click="$set('marketId', '{{ $ov['market_id'] }}')"
                                                        title="Klik untuk buka harga pasar {{ $ov['market_name'] }}"
                                                        class="px-1.5 py-0.5 rounded text-[9px] font-mono font-semibold cursor-pointer hover:opacity-80 transition-opacity {{ $ovColor }}">
                                                        {{ $ov['market_name'] }}: {{ number_format($ov['price'], 0, ',', '.') }}
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 2 + ($this->competitors->count() * 2) }}" class="py-12 text-center text-sm text-zinc-500 dark:text-zinc-400 border border-zinc-200 dark:border-zinc-800">
                                    Tidak ada barang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Modal Kelola Kompetitor -->
    <flux:modal :closable="false" scroll="body" name="competitors-modal" class="md:max-w-lg !rounded-3xl">
        <div class="space-y-5">
            <div>
                <flux:heading size="lg">Kelola Kompetitor</flux:heading>
                <flux:description>Tambah, ubah, atau nonaktifkan nama kompetitor untuk perbandingan harga.</flux:description>
            </div>

            @canany(['competitors:create', 'competitors:update'])
                <form wire:submit="saveCompetitor" class="space-y-3">
                    <!-- iOS Style Connected List -->
                    <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col relative overflow-hidden">
                        <!-- Nama Kompetitor -->
                        <label class="flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                            <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2 select-none">
                                Nama
                            </span>
                            <input wire:model="competitorName" type="text" placeholder="e.g. CV Sumber Makmur"
                                class="w-full bg-transparent border-none outline-none focus:ring-0 text-[15px] text-zinc-700 dark:text-zinc-300 placeholder-zinc-400 px-0 py-2 text-right" />
                            <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                        </label>
                        <x-error-ios name="competitorName" />

                        <!-- Catatan -->
                        <label class="flex flex-row items-center px-4 py-1.5 relative group transition-colors focus-within:bg-zinc-50 dark:focus-within:bg-white/[0.07] cursor-text">
                            <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2 select-none">
                                Catatan
                            </span>
                            <input wire:model="competitorNotes" type="text" placeholder="Opsional"
                                class="w-full bg-transparent border-none outline-none focus:ring-0 text-[15px] text-zinc-700 dark:text-zinc-300 placeholder-zinc-400 px-0 py-2 text-right" />
                            <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                        </label>
                        <x-error-ios name="competitorNotes" />

                        <!-- Status Aktif -->
                        <div class="flex flex-row items-center justify-between px-4 py-3 relative">
                            <span class="text-[15px] font-medium text-zinc-900 dark:text-white select-none">
                                Status Aktif
                            </span>
                            <x-switch wire:model="competitorIsActive" />
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <flux:button type="submit" variant="primary" class="!rounded-full w-full">
                            {{ $editingCompetitorId ? 'Simpan Perubahan' : 'Tambah Kompetitor' }}
                        </flux:button>
                        @if ($editingCompetitorId)
                            <flux:button type="button" wire:click="resetCompetitorForm" variant="outline" class="!rounded-full w-full">
                                Batal Edit
                            </flux:button>
                        @endif
                    </div>
                </form>
            @endcanany

            <!-- Daftar Kompetitor (iOS Connected List) -->
            <div>
                <flux:heading size="sm" class="mb-2 px-1">Daftar Kompetitor</flux:heading>
                <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs flex flex-col max-h-64 overflow-y-auto overflow-x-hidden">
                    @forelse ($this->allCompetitors as $comp)
                        <div class="flex items-center justify-between gap-3 px-4 py-3 relative hover:bg-zinc-50 dark:hover:bg-white/[0.04] transition-colors">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-[15px] font-medium text-zinc-900 dark:text-white truncate">{{ $comp->name }}</span>
                                    @if (!$comp->is_active)
                                        <flux:badge size="sm" color="zinc">Nonaktif</flux:badge>
                                    @endif
                                </div>
                                @if ($comp->notes)
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ $comp->notes }}</div>
                                @endif
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                @can('competitors:update')
                                    <flux:button wire:click="editCompetitor({{ $comp->id }})" variant="ghost" size="sm" icon="pencil-square" />
                                @endcan
                                @can('competitors:delete')
                                    <x-delete-modal id="delete-competitor-{{ $comp->id }}"
                                        action="deleteCompetitor({{ $comp->id }})" requireSlide="true"
                                        title="Hapus kompetitor?"
                                        description="Anda akan menghapus kompetitor {{ $comp->name }} beserta data harganya.">
                                        <flux:button variant="ghost" size="sm" icon="trash" class="text-rose-500 hover:text-rose-600" />
                                    </x-delete-modal>
                                @endcan
                            </div>
                            @if (!$loop->last)
                                <div class="absolute bottom-0 right-4 left-4 h-px bg-zinc-200 dark:bg-white/10"></div>
                            @endif
                        </div>
                    @empty
                        <div class="py-8 text-center text-xs text-zinc-500 dark:text-zinc-400">
                            Belum ada data kompetitor.
                        </div>
                    @endforelse
                </div>
            </div>

            <flux:modal.close>
                <flux:button variant="outline" class="!rounded-full w-full">Tutup</flux:button>
            </flux:modal.close>
        </div>
    </flux:modal>
</div>
