<div>
    <!-- Custom Push Notification Prompt -->
    <div x-data="{ open: false }" x-on:show-push-modal.window="open = true" x-init="if (window.Notification && Notification.permission !== 'denied') {
        window.OneSignalDeferred = window.OneSignalDeferred || [];
        OneSignalDeferred.push(async function(OneSignal) {
            setTimeout(() => {
                if (OneSignal.User && OneSignal.User.PushSubscription) {
                    if (!OneSignal.User.PushSubscription.optedIn && Notification.permission !== 'denied') {
                        window.dispatchEvent(new CustomEvent('show-push-modal'));
                    }
                }
            }, 2000);
        });
    }">
        <flux:modal :closable="false" scroll="body" name="push-subscribe-modal" x-model="open"
            class="md:w-96 !rounded-3xl">
            <div class="space-y-6">
                <div>
                    <div class="w-12 h-12 bg-accent/10 text-accent rounded-xl flex items-center justify-center mb-4">
                        <flux:icon.bell class="w-6 h-6" />
                    </div>
                    <flux:heading size="lg">Nyalakan Notifikasi?</flux:heading>
                    <flux:subheading class="mt-1">
                        Dapatkan pemberitahuan terbaru terkait tugas, pesanan, dan pembaruan penting lainnya secara
                        instan.
                    </flux:subheading>
                </div>

                <div class="flex flex-col-reverse lg:flex-row justify-end gap-2">
                    <flux:button class="!rounded-full" variant="filled" x-on:click="open = false">Nanti Saja
                    </flux:button>
                    <flux:button class="!rounded-full" variant="primary"
                        x-on:click="
                        open = false;
                        OneSignalDeferred.push(async function(OneSignal) {
                            await OneSignal.Notifications.requestPermission();
                        });
                    ">
                        Aktifkan Sekarang</flux:button>
                </div>
            </div>
        </flux:modal>
    </div>
    <!-- ==========================================
         DESKTOP VIEW
         ========================================== -->
    <div class="hidden md:block">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6 md:mb-8">
            <div>
                <flux:heading size="xl" class="">Halo, {{ auth()->user()->name }}!</flux:heading>
                <flux:subheading>Berikut adalah ringkasan pekerjaan Anda hari ini.</flux:subheading>
            </div>
        </div>

        @canany(['markets:read', 'customers:read', 'orders:read', 'order_books:read'])
            @php $mtTop = $this->marketTargets; @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-4 lg:gap-5">
                @canany(['order_books:read', 'markets:read'])
                    <!-- Stat 1: Pencapaian Target -->
                    <div class="lg:col-span-3 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="{{ ($mtTop['diff_pct'] !== null && $mtTop['diff'] >= 0) ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400' }} p-3 rounded-xl">
                                <flux:icon.chart-bar class="w-6 h-6" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Pencapaian Target</p>
                                <h3 class="text-2xl font-bold {{ $mtTop['diff_pct'] === null ? 'text-zinc-400' : ($mtTop['diff'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400') }}">
                                    @if($mtTop['diff_pct'] !== null)
                                        {{ $mtTop['diff'] >= 0 ? '+' : '' }}{{ number_format($mtTop['diff_pct'], 1, ',', '.') }}%
                                    @else
                                        -
                                    @endif
                                </h3>
                            </div>
                        </div>
                    </div>
                @endcanany

                @canany(['productions:read', 'order_books:read'])
                    <!-- Stat 2: Produksi Hari Ini -->
                    <div
                        x-on:click="$flux.modal('production-balance-modal').show()"
                        role="button"
                        tabindex="0"
                        x-on:keydown.enter="$flux.modal('production-balance-modal').show()"
                        class="lg:col-span-3 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm cursor-pointer hover:border-emerald-500/50 dark:hover:border-emerald-400/50 group">
                        <div class="flex items-center gap-4">
                            <div class="bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 p-3 rounded-xl">
                                <flux:icon.cube class="w-6 h-6" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Produksi</p>
                                    <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 opacity-80 group-hover:opacity-100 whitespace-nowrap">Detail ›</span>
                                </div>
                                <div class="flex items-baseline gap-2">
                                    <h3 class="text-2xl font-bold text-zinc-900 dark:text-white">
                                        {{ number_format((float) ($this->stats['production_today_kg'] ?? 0), 0, ',', '.') }} Kg</h3>
                                    @php $pDiff = (float) ($this->stats['production_diff_kg'] ?? 0); @endphp
                                    <span class="px-2 py-0.5 rounded-full text-xs font-bold font-mono {{ $pDiff > 0 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : ($pDiff < 0 ? 'bg-rose-500/15 text-rose-600 dark:text-rose-400' : 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400') }}">
                                        {{ $pDiff > 0 ? '+' : '' }}{{ number_format($pDiff, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endcanany

                @canany(['orders:read', 'order_books:read'])
                    <!-- Stat 3 -->
                    <div class="lg:col-span-3 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                        <div class="flex items-center gap-4">
                            <div class="bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400 p-3 rounded-xl">
                                <flux:icon.shopping-bag class="w-6 h-6" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Pesanan</p>
                                <h3 class="text-2xl font-bold text-zinc-900 dark:text-white">{{ $this->stats['orders_today'] }}
                                </h3>
                            </div>
                        </div>
                    </div>

                    <!-- Stat 4 -->
                    <div
                        @can('order_books:read')
                            x-on:click="$flux.modal('tonase-breakdown-modal').show()"
                            role="button"
                            tabindex="0"
                            x-on:keydown.enter="$flux.modal('tonase-breakdown-modal').show()"
                        @endcan
                        class="lg:col-span-3 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm @can('order_books:read') cursor-pointer hover:border-emerald-500/50 dark:hover:border-emerald-400/50 group @endcan">
                        <div class="flex items-center gap-4">
                            <div
                                class="bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 p-3 rounded-xl">
                                <flux:icon.scale class="w-6 h-6" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Tonase Order</p>
                                    @can('order_books:read')
                                        <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 opacity-80 group-hover:opacity-100 whitespace-nowrap">Detail ›</span>
                                    @endcan
                                </div>
                                <h3 class="text-2xl font-bold text-zinc-900 dark:text-white">
                                    {{ formatWeight($this->stats['weight_today']) }}</h3>
                            </div>
                        </div>
                    </div>
                @endcanany

                @canany(['stock_mutations:read', 'order_books:read'])
                    <!-- Stat: Pembelian (Gudang) -->
                    <div
                        x-on:click="$flux.modal('purchase-breakdown-modal').show()"
                        role="button"
                        tabindex="0"
                        x-on:keydown.enter="$flux.modal('purchase-breakdown-modal').show()"
                        class="lg:col-span-3 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm cursor-pointer hover:border-emerald-500/50 dark:hover:border-emerald-400/50 group">
                        <div class="flex items-center gap-4">
                            <div class="bg-teal-50 dark:bg-teal-500/10 text-teal-600 dark:text-teal-400 p-3 rounded-xl">
                                <flux:icon.shopping-cart class="w-6 h-6" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Pembelian</p>
                                    <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 opacity-80 group-hover:opacity-100 whitespace-nowrap">Detail ›</span>
                                </div>
                                <h3 class="text-2xl font-bold text-zinc-900 dark:text-white">
                                    {{ number_format((float) ($this->stats['purchase_today_kg'] ?? 0), 0, ',', '.') }} Kg</h3>
                            </div>
                        </div>
                    </div>
                @endcanany

                @canany(['daily_sales:read', 'order_books:read'])
                    <!-- Stat 5: Penjualan Hari Ini (Gudang) -->
                    <div
                        x-on:click="$flux.modal('sales-breakdown-modal').show()"
                        role="button"
                        tabindex="0"
                        x-on:keydown.enter="$flux.modal('sales-breakdown-modal').show()"
                        class="lg:col-span-3 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm cursor-pointer hover:border-emerald-500/50 dark:hover:border-emerald-400/50 group">
                        <div class="flex items-center gap-4">
                            <div class="bg-sky-50 dark:bg-sky-500/10 text-sky-600 dark:text-sky-400 p-3 rounded-xl">
                                <flux:icon.truck class="w-6 h-6" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Penjualan (Gudang)</p>
                                    <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 opacity-80 group-hover:opacity-100 whitespace-nowrap">Detail ›</span>
                                </div>
                                <div class="flex items-baseline gap-2 flex-wrap">
                                    <h3 class="text-2xl font-bold text-zinc-900 dark:text-white">
                                        {{ number_format((float) ($this->stats['sales_today_kg'] ?? 0), 0, ',', '.') }} Kg</h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Stat 5b: Total Retur (Semua Gudang) -->
                    <div
                        x-on:click="$flux.modal('retur-breakdown-modal').show()"
                        role="button"
                        tabindex="0"
                        x-on:keydown.enter="$flux.modal('retur-breakdown-modal').show()"
                        class="lg:col-span-3 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm cursor-pointer hover:border-emerald-500/50 dark:hover:border-emerald-400/50 group">
                        <div class="flex items-center gap-4">
                            <div class="bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 p-3 rounded-xl">
                                <flux:icon.arrow-uturn-left class="w-6 h-6" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400">Total Retur</p>
                                    <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 opacity-80 group-hover:opacity-100 whitespace-nowrap">Detail ›</span>
                                </div>
                                <div class="flex items-baseline gap-2 flex-wrap">
                                    <h3 class="text-2xl font-bold text-zinc-900 dark:text-white">
                                        {{ number_format((float) ($this->stats['sales_retur_kg'] ?? 0), 0, ',', '.') }} Kg</h3>
                                    <span class="text-xs font-mono text-zinc-500 dark:text-zinc-400">
                                        ({{ formatQuantity((float) ($this->stats['sales_retur_pcs'] ?? 0)) }} pcs)
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endcanany

                @canany(['stock_mutations:read', 'stock_mutations:read-global', 'order_books:read'])
                    <!-- Stat 6: Selisih Stok (Gudang - Buku) -->
                    @php $sDiff = (float) ($this->stats['stock_diff_pcs'] ?? 0); @endphp
                    <div
                        x-on:click="$flux.modal('stock-diff-modal').show()"
                        role="button"
                        tabindex="0"
                        x-on:keydown.enter="$flux.modal('stock-diff-modal').show()"
                        class="lg:col-span-3 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm cursor-pointer hover:border-emerald-500/50 dark:hover:border-emerald-400/50 group">
                        <div class="flex items-center gap-4">
                            <div class="{{ $sDiff == 0 ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400' }} p-3 rounded-xl">
                                <flux:icon.arrows-right-left class="w-6 h-6" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400 truncate">Selisih Stok</p>
                                    <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 opacity-80 group-hover:opacity-100 whitespace-nowrap">Detail ›</span>
                                </div>
                                <h3 class="text-2xl font-bold {{ $sDiff == 0 ? 'text-emerald-600 dark:text-emerald-400' : ($sDiff > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                    {{ $sDiff > 0 ? '+' : '' }}{{ formatQuantity($sDiff) }}
                                </h3>
                            </div>
                        </div>
                    </div>
                @endcanany

                @canany(['order_books:read', 'order_books:read-self'])
                    <!-- Stat 7: Pelanggan Tidak Beli -->
                    @php $ucTop = $this->unorderedCustomersBreakdown; @endphp
                    <div
                        x-on:click="$flux.modal('unordered-customers-modal').show()"
                        role="button"
                        tabindex="0"
                        x-on:keydown.enter="$flux.modal('unordered-customers-modal').show()"
                        class="lg:col-span-3 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm cursor-pointer hover:border-emerald-500/50 dark:hover:border-emerald-400/50 group">
                        <div class="flex items-center gap-4">
                            <div class="{{ $ucTop['total'] == 0 ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400' }} p-3 rounded-xl">
                                <flux:icon.user-minus class="w-6 h-6" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-sm font-medium text-zinc-500 dark:text-zinc-400 truncate">Tidak Beli</p>
                                    <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400 opacity-80 group-hover:opacity-100 whitespace-nowrap">Detail ›</span>
                                </div>
                                <h3 class="text-2xl font-bold {{ $ucTop['total'] == 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ number_format($ucTop['total'], 0, ',', '.') }}
                                </h3>
                            </div>
                        </div>
                    </div>
                @endcanany
            </div>
        @endcanany

        {{-- Full-Width Card: Pencapaian Target Pasar Harian --}}
        @canany(['order_books:read', 'markets:read'])
            @php $mt = $this->marketTargets; @endphp
            <div class="mt-6 bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-5">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <flux:heading size="lg">Pencapaian Target Pasar</flux:heading>
                            @if($mt['diff_pct'] !== null)
                                <flux:badge size="sm" color="{{ $mt['diff'] >= 0 ? 'emerald' : 'rose' }}" class="font-bold">
                                    {{ $mt['diff'] >= 0 ? '+' : '' }}{{ number_format($mt['diff_pct'], 1, ',', '.') }}%
                                    ({{ $mt['diff'] >= 0 ? '+' : '' }}{{ number_format($mt['diff'], 0, ',', '.') }} kg)
                                </flux:badge>
                            @endif
                        </div>
                        <p class="text-sm text-zinc-500 mt-0.5">
                            Realisasi orderbook sales vs target harian per pasar —
                            <span class="font-semibold text-zinc-700 dark:text-zinc-300">
                                {{ number_format($mt['total_actual'], 0, ',', '.') }} kg
                            </span>
                            / {{ number_format($mt['total_target'], 0, ',', '.') }} kg
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <div class="w-56 sm:w-64">
                            <x-date-picker wire:model.live="targetDate" type="range" variant="ios" :clearable="false" />
                        </div>
                        {{-- @can('markets:read')
                            <flux:button href="{{ route('market-targets.index') }}" wire:navigate size="sm" variant="outline" icon="cog-6-tooth">
                                Atur Target
                            </flux:button>
                        @endcan --}}
                    </div>
                </div>

                @if(empty($mt['rows']))
                    <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400 border border-dashed border-zinc-200 dark:border-white/10 rounded-xl">
                        Belum ada data pesanan pada {{ $mt['range_label'] ?: now()->translatedFormat('d M Y') }}.
                    </div>
                @else
                    {{-- Trading-style Diverging Bar Chart (Hijau ke atas = +, Merah ke bawah = -) --}}
                    @php
                        $chartRows = collect($mt['rows'])->filter(fn($r) => ($r['target_kg'] ?? 0) > 0 || ($r['actual_kg'] ?? 0) > 0)->values()->all();
                    @endphp
                    <div class="mb-6 rounded-xl bg-zinc-50/70 dark:bg-white/[0.02] border border-zinc-200/70 dark:border-white/5 p-4"
                        wire:key="trading-chart-{{ $targetDate }}-{{ count($chartRows) }}"
                        x-data='{
                            rows: @json($chartRows),
                            hoverIdx: -1,
                            get maxAbs() {
                                const m = Math.max(10, ...this.rows.map(r => Math.abs(Number(r.diff_pct) || 0)));
                                return m * 1.15;
                            },
                            barHeightPct(val) {
                                return Math.min(100, Math.max(3, (Math.abs(Number(val) || 0) / this.maxAbs) * 100));
                            },
                            fmtPct(v) {
                                const n = Number(v) || 0;
                                const s = Math.abs(n).toFixed(1).replace(/\.0$/, "");
                                return (n > 0 ? "+" : (n < 0 ? "-" : "")) + s + "%";
                            },
                            fmtNum(v) {
                                return new Intl.NumberFormat("id-ID").format(Math.round(Number(v) || 0));
                            }
                        }'>
                        <div class="flex items-center justify-between mb-3 text-xs text-zinc-500">
                            <span class="font-medium">Grafik Selisih vs Target (%)</span>
                            <div class="flex items-center gap-4">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span> Plus (&ge; Target)</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500"></span> Minus (&lt; Target)</span>
                            </div>
                        </div>

                        <div class="relative flex w-full">
                            {{-- Y-Axis Labels (fixed outside scroll container, transparent bg) --}}
                            <div class="shrink-0 h-[220px] w-12 pr-2 flex flex-col justify-between text-right text-[10px] font-mono text-zinc-400 pointer-events-none select-none">
                                <span x-text="fmtPct(maxAbs * 0.8)"></span>
                                <span x-text="fmtPct(maxAbs * 0.4)"></span>
                                <span class="font-bold text-zinc-600 dark:text-zinc-300">0%</span>
                                <span x-text="fmtPct(-maxAbs * 0.4)"></span>
                                <span x-text="fmtPct(-maxAbs * 0.8)"></span>
                            </div>

                            <div class="relative flex-1 min-w-0 overflow-x-auto pb-1">
                                <div class="relative min-w-full w-max pr-2" @mouseleave="hoverIdx = -1">
                                    {{-- Plot Area --}}
                                    <div class="relative h-[220px] min-w-full w-max">
                                    {{-- Horizontal Gridlines --}}
                                    <div class="absolute inset-0 flex flex-col justify-between pointer-events-none">
                                        <div class="border-t border-dashed border-zinc-300/60 dark:border-white/10"></div>
                                        <div class="border-t border-dashed border-zinc-300/40 dark:border-white/[0.06]"></div>
                                        <div class="border-t-[1.5px] border-zinc-400/80 dark:border-white/35"></div>
                                        <div class="border-t border-dashed border-zinc-300/40 dark:border-white/[0.06]"></div>
                                        <div class="border-t border-dashed border-zinc-300/60 dark:border-white/10"></div>
                                    </div>

                                    {{-- Bars Columns (Pure HTML Flexbox) --}}
                                    <div class="relative h-full flex items-stretch gap-2 min-w-full w-max">
                                        <template x-for="(row, i) in rows" :key="row.market_id">
                                            <div class="flex-1 min-w-[46px] flex flex-col h-full cursor-pointer group relative"
                                                @mouseenter="hoverIdx = i">
                                                {{-- Upper Half (>= 0%) --}}
                                                <div class="flex-1 flex flex-col justify-end items-center pb-0.5">
                                                    <template x-if="(Number(row.diff_pct) || 0) >= 0">
                                                        <div class="w-full flex flex-col items-center justify-end h-full">
                                                            <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 mb-1 leading-none whitespace-nowrap"
                                                                x-text="row.diff_pct !== null ? fmtPct(row.diff_pct) : '-'"></span>
                                                            <div class="w-full max-w-[52px] rounded-t-md bg-emerald-500"
                                                                :class="hoverIdx >= 0 && hoverIdx !== i ? 'opacity-30' : 'opacity-95'"
                                                                :style="`height: ${barHeightPct(row.diff_pct)}%`"></div>
                                                        </div>
                                                    </template>
                                                </div>

                                                {{-- Lower Half (< 0%) --}}
                                                <div class="flex-1 flex flex-col justify-start items-center pt-0.5">
                                                    <template x-if="(Number(row.diff_pct) || 0) < 0">
                                                        <div class="w-full flex flex-col items-center justify-start h-full">
                                                            <div class="w-full max-w-[52px] rounded-b-md bg-rose-500"
                                                                :class="hoverIdx >= 0 && hoverIdx !== i ? 'opacity-30' : 'opacity-95'"
                                                                :style="`height: ${barHeightPct(row.diff_pct)}%`"></div>
                                                            <span class="text-[10px] font-bold text-rose-600 dark:text-rose-400 mt-1 leading-none whitespace-nowrap"
                                                                x-text="row.diff_pct !== null ? fmtPct(row.diff_pct) : '-'"></span>
                                                        </div>
                                                    </template>
                                                </div>

                                                {{-- Hover Tooltip --}}
                                                <template x-if="hoverIdx === i">
                                                    <div class="absolute z-30 pointer-events-none top-2 left-1/2 -translate-x-1/2 rounded-xl border border-zinc-200 dark:border-white/10 bg-white/95 dark:bg-zinc-900/95 backdrop-blur-sm shadow-xl px-3.5 py-2.5 text-xs min-w-[190px]">
                                                        <div class="font-bold text-zinc-900 dark:text-white" x-text="row.market_name"></div>
                                                        <div class="text-[11px] text-zinc-400 mb-2" x-text="'Sales: ' + row.sales + ' • ' + row.order_count + ' pel.'"></div>
                                                        <div class="space-y-1 font-mono">
                                                            <div class="flex justify-between gap-4">
                                                                <span class="text-zinc-500 font-sans">Realisasi</span>
                                                                <span class="font-bold text-zinc-900 dark:text-white" x-text="fmtNum(row.actual_kg) + ' kg'"></span>
                                                            </div>
                                                            <div class="flex justify-between gap-4">
                                                                <span class="text-zinc-500 font-sans">Target</span>
                                                                <span class="text-zinc-600 dark:text-zinc-300" x-text="fmtNum(row.target_kg) + ' kg'"></span>
                                                            </div>
                                                            <div class="flex justify-between gap-4 pt-1 border-t border-zinc-200 dark:border-white/10">
                                                                <span class="text-zinc-500 font-sans">Selisih</span>
                                                                <span class="font-bold"
                                                                    :class="row.diff_kg >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
                                                                    x-text="(row.diff_kg >= 0 ? '+' : '') + fmtNum(row.diff_kg) + ' kg' + (row.diff_pct !== null ? ' (' + (row.diff_kg >= 0 ? '+' : '') + Number(row.diff_pct).toFixed(1) + '%)' : '')"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- X-Axis Market Names --}}
                                <div class="flex items-center gap-2 mt-2 h-5 min-w-full w-max">
                                    <template x-for="row in rows" :key="'lbl-' + row.market_id">
                                        <div class="flex-1 min-w-[46px] text-center text-[10px] font-semibold text-zinc-500 dark:text-zinc-400 truncate"
                                            :title="row.market_name"
                                            x-text="row.market_name"></div>
                                    </template>
                                </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <flux:table class="[&_th:first-child]:!ps-3 [&_td:first-child]:!ps-3 [&_th:last-child]:!pe-3 [&_td:last-child]:!pe-3">
                            <flux:table.columns>
                                <flux:table.column>Pasar</flux:table.column>
                                <flux:table.column>Sales</flux:table.column>
                                <flux:table.column class="text-right">Realisasi</flux:table.column>
                                <flux:table.column class="text-right">Target</flux:table.column>
                                <flux:table.column class="text-right">Selisih (+/-)</flux:table.column>
                                <flux:table.column class="w-44">Progress</flux:table.column>
                            </flux:table.columns>
                            <flux:table.rows>
                                @foreach($mt['rows'] as $row)
                                    @php
                                        $isOver = $row['diff_kg'] >= 0;
                                    @endphp
                                    <flux:table.row wire:key="dash-mt-{{ $row['market_id'] }}"
                                        wire:click="openMarketBreakdown({{ (int) $row['market_id'] }}, {{ json_encode($row['market_name']) }})"
                                        class="cursor-pointer hover:bg-zinc-50 dark:hover:bg-white/[0.04]">
                                        <flux:table.cell>
                                            <div class="flex items-center gap-2">
                                                <span class="font-semibold text-zinc-900 dark:text-white">{{ $row['market_name'] }}</span>
                                                <span class="text-[10px] font-medium text-emerald-600 dark:text-emerald-400">Detail ›</span>
                                            </div>
                                            <div class="text-[11px] text-zinc-400">{{ $row['order_count'] }} pelanggan</div>
                                        </flux:table.cell>
                                        <flux:table.cell class="text-sm text-zinc-600 dark:text-zinc-300">
                                            {{ $row['sales'] }}
                                        </flux:table.cell>
                                        <flux:table.cell class="text-right font-mono font-bold text-zinc-900 dark:text-white">
                                            {{ number_format($row['actual_kg'], 0, ',', '.') }} kg
                                        </flux:table.cell>
                                        <flux:table.cell class="text-right font-mono text-zinc-500 dark:text-zinc-400">
                                            {{ $row['target_kg'] > 0 ? number_format($row['target_kg'], 0, ',', '.') . ' kg' : '-' }}
                                        </flux:table.cell>
                                        <flux:table.cell class="text-right font-mono">
                                            @if($row['target_kg'] > 0)
                                                <flux:badge size="sm" color="{{ $isOver ? 'emerald' : 'rose' }}" class="font-bold">
                                                    {{ $isOver ? '+' : '' }}{{ number_format($row['diff_pct'], 1, ',', '.') }}%
                                                    ({{ $isOver ? '+' : '' }}{{ number_format($row['diff_kg'], 0, ',', '.') }} kg)
                                                </flux:badge>
                                            @else
                                                <span class="text-xs text-zinc-400">Belum diset</span>
                                            @endif
                                        </flux:table.cell>
                                        <flux:table.cell>
                                            @if($row['target_kg'] > 0)
                                                <div class="w-full h-2 rounded-full bg-zinc-100 dark:bg-zinc-800 overflow-hidden">
                                                    <div class="h-full rounded-full {{ $isOver ? 'bg-emerald-500' : 'bg-rose-500' }}"
                                                        style="width: {{ number_format($row['achieve_pct'], 1, '.', '') }}%"></div>
                                                </div>
                                            @endif
                                        </flux:table.cell>
                                    </flux:table.row>
                                @endforeach
                            </flux:table.rows>
                        </flux:table>
                    </div>
                @endif
            </div>
        @endcanany

        @can('order_books:read')
            <div class="mt-8 mb-6 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <div>
                    <flux:heading size="lg">Strategi & Kinerja Bisnis</flux:heading>
                    <p class="text-sm text-zinc-500">Pantau performa distribusi dan penjualan sesuai rentang tanggal di atas.</p>
                </div>
                <flux:badge size="sm" color="zinc" class="font-medium">
                    {{ $this->marketTargets['range_label'] ?? '' }}
                </flux:badge>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Trend Line Chart -->
                <div class="bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                    <div class="mb-6">
                        <flux:heading size="md">Tren Transaksi (Tonase vs Pesanan)</flux:heading>
                    </div>
                    <x-chart wire:key="desk-trend-{{ $targetDate }}" :series="$this->trendData" type="area" height="260" />
                </div>

                <!-- Top 5 Markets -->
                <div class="bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                    <div class="mb-6">
                        <flux:heading size="md">Top 5 Pasar Teraktif (Jml. Pesanan)</flux:heading>
                    </div>
                    <x-chart wire:key="desk-markets-{{ $targetDate }}" :data="$this->topMarketsData" type="bar" color="#f59e0b" label="Pesanan" height="260" />
                </div>

                <!-- Top 5 Sales -->
                <div class="bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                    <div class="mb-6">
                        <flux:heading size="md">Top 5 Sales Teratas (Jml. Pesanan)</flux:heading>
                    </div>
                    <x-chart wire:key="desk-sales-{{ $targetDate }}" :data="$this->topSalesData" type="bar" color="#8b5cf6" label="Pesanan" height="260" />
                </div>

                <!-- Top 5 Items -->
                <div class="bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 rounded-2xl p-6 shadow-sm">
                    <div class="mb-6">
                        <flux:heading size="md">Top 5 Barang Terlaris (Qty)</flux:heading>
                    </div>
                    <x-chart wire:key="desk-items-{{ $targetDate }}" :data="$this->topItemsData" type="bar" color="#ec4899" label="Qty" height="260" />
                </div>
            </div>
        @endcan

        <div class="mt-8">
            <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between mb-4">
                <div>
                    <flux:heading size="lg">Tugas & Jadwal Anda</flux:heading>
                    <p class="text-sm text-zinc-500 mt-1">Order book yang ditugaskan kepada Anda untuk hari ini dan
                        besok.</p>
                </div>
                @canany(['order_books:read', 'order_books:read-self'])
                    <a class="mt-4 lg:mt-0 text-sm font-semibold text-accent hover:text-accent/80"
                        href="{{ route('order-books.index') }}" wire:navigate>Lihat Semua Riwayat</a>
                @endcanany
            </div>

            <div
                class="rounded-2xl bg-white dark:bg-white/5 border border-zinc-200 dark:border-white/10 overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <flux:table
                        class="[&_th:first-child]:!ps-6 [&_td:first-child]:!ps-6 [&_th:last-child]:!pe-6 [&_td:last-child]:!pe-6">
                        <flux:table.columns>
                            <flux:table.column>Pasar Tujuan</flux:table.column>
                            <flux:table.column>Jadwal</flux:table.column>
                            <flux:table.column>Jumlah Pesanan</flux:table.column>
                            <flux:table.column>Status</flux:table.column>
                            <flux:table.column>Aksi</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @forelse ($this->myTasks as $book)
                                <flux:table.row :key="$book->id">
                                    <flux:table.cell>
                                        <div class="flex items-center gap-3">
                                            <div class="bg-zinc-100 dark:bg-zinc-800 p-2 rounded-lg">
                                                <flux:icon.building-storefront class="w-5 h-5 text-zinc-500" />
                                            </div>
                                            <div>
                                                <span
                                                    class="font-medium text-zinc-900 dark:text-white">{{ $book->market?->name }}</span>
                                                <div class="text-xs text-zinc-500">{{ $book->market->code }}</div>
                                            </div>
                                        </div>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <span
                                            class="font-medium {{ $book->book_date?->isToday() ? 'text-rose-600 dark:text-rose-400' : 'text-zinc-900 dark:text-white' }}">
                                            {{ $book->book_date?->isToday() ? 'Hari Ini' : 'Besok' }}
                                        </span>
                                        <div class="text-xs text-zinc-500">
                                            {{ \Carbon\Carbon::parse($book->book_date)->format('d M Y') }}</div>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <flux:badge color="sky" size="sm">{{ $book->orders_count }} Pesanan
                                        </flux:badge>
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        @if ($book->status === 'draft')
                                            <flux:badge color="zinc" size="sm">Draft</flux:badge>
                                        @elseif($book->status === 'locked_for_delivery')
                                            <flux:badge color="amber" size="sm">Dikunci & Kirim</flux:badge>
                                        @else
                                            <flux:badge color="emerald" size="sm">Selesai</flux:badge>
                                        @endif
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        @canany(['order_books:read', 'order_books:read-self'])
                                            <flux:button href="{{ route('order-books.show', $book->id) }}" wire:navigate
                                                size="sm" variant="primary" icon="arrow-right">Buka & Kelola
                                            </flux:button>
                                        @endcanany
                                    </flux:table.cell>
                                </flux:table.row>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12">
                                        <div class="flex flex-col items-center justify-center text-center">
                                            <div class="rounded-full bg-zinc-100 dark:bg-zinc-800 p-3 mb-4">
                                                <flux:icon.check-circle class="w-6 h-6 text-emerald-500" />
                                            </div>
                                            <flux:heading size="md">Tidak Ada Tugas</flux:heading>
                                            <flux:text class="mt-1 text-sm text-zinc-500">Belum ada buku order yang
                                                ditugaskan kepada Anda untuk hari ini dan besok.</flux:text>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                </div>
            </div>
        </div>
    </div>

    <!-- ==========================================
         MOBILE VIEW
         ========================================== -->
    <div class="md:hidden block mt-2 pb-12 relative">

        <!-- Background Circle Decoration -->
        <div
            class="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-[50%] w-[200vw] h-[200vw] bg-accent rounded-full -z-10 shadow-sm">
        </div>

        <!-- Header: Profile & Bell -->
        {{-- <div class="flex items-center justify-between mb-6 pt-2">
            <div class="w-12 h-12 rounded-full overflow-hidden bg-accent/20 ring-2 ring-accent dark:ring-accent/80 shadow-sm flex items-center justify-center">
                @if (auth()->user()->avatar)
                    <img src="{{ auth()->user()->avatar }}" alt="Profile" class="w-full h-full object-cover">
                @else
                    <span class="text-accent-content font-bold text-lg">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                @endif
            </div>
            <div class="w-12 h-12 rounded-full bg-white/20 dark:bg-black/20 backdrop-blur-sm shadow-sm border border-white/20 flex items-center justify-center relative cursor-pointer active:scale-95 transition-transform">
                <flux:icon.bell class="w-6 h-6 text-white" />
                <span class="absolute top-3 right-3.5 w-2 h-2 bg-red-500 rounded-full border border-white dark:border-accent"></span>
            </div>
        </div> --}}

        <!-- Greeting -->
        <div class="mb-6 mt-8 text-center">
            <h1 class="text-[32px] font-medium text-white tracking-tight leading-[1.1]">
                {{ match (true) {
                    now()->format('H') < 11 => 'Selamat Pagi,',
                    now()->format('H') < 15 => 'Selamat Siang,',
                    now()->format('H') < 18 => 'Selamat Sore,',
                    default => 'Selamat Malam,',
                } }}<br>
                <span class="text-white/80">{{ auth()->user()->name }}</span>
            </h1>
        </div>

        <!-- Search Bar -->
        {{-- <div class="relative mb-6">
            <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none">
                <flux:icon.magnifying-glass class="w-5 h-5 text-zinc-400 dark:text-zinc-500" />
            </div>
            <input type="text" class="block w-full pl-12 pr-14 py-4 bg-white dark:bg-zinc-900 border-0 rounded-[32px] shadow-lg shadow-black/10 text-zinc-900 dark:text-white placeholder-zinc-400 dark:placeholder-zinc-500 focus:outline-none focus:ring-2 focus:ring-accent font-medium text-[15px]" placeholder="Search">
            <div class="absolute inset-y-0 right-3 flex items-center">
                <div class="p-2 bg-transparent text-zinc-500 dark:text-zinc-400">
                    <flux:icon.adjustments-horizontal class="w-5 h-5" />
                </div>
            </div>
        </div> --}}
        <!-- Unified Quick Action Card (Crisp white/dark surface over emerald hero) -->
        @php
            $showQuickAtt = auth()->user()?->can('attendances:self') && auth()->user()?->employee;
            $showQuickTasks = $this->myTasks->count() > 0 && auth()->user()?->canAny(['order_books:read', 'order_books:read-self']);
        @endphp
        @if ($showQuickAtt || $showQuickTasks)
            <div class="mb-5 rounded-3xl bg-white dark:bg-zinc-900 border border-zinc-200/80 dark:border-zinc-800 shadow-lg overflow-hidden divide-y divide-zinc-200/70 dark:divide-zinc-800">
                @if ($showQuickAtt)
                    @php $myAtt = $this->myAttendanceToday; @endphp
                    <a href="{{ route('attendances.me') }}" wire:navigate
                        class="px-4 py-3.5 flex items-center justify-between gap-3 active:bg-zinc-50 dark:active:bg-white/[0.04]">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <flux:icon.finger-print class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                @if (!$myAtt?->check_in_at)
                                    <div class="text-sm font-bold text-zinc-900 dark:text-white leading-tight">Belum Absen Hari Ini</div>
                                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">Tap untuk absen masuk (GPS &amp; selfie)</div>
                                @elseif (!$myAtt?->check_out_at)
                                    <div class="text-sm font-bold text-zinc-900 dark:text-white leading-tight">Masuk {{ $myAtt->check_in_at->format('H:i') }}</div>
                                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">Tap saat selesai kerja untuk absen pulang</div>
                                @else
                                    <div class="text-sm font-bold text-zinc-900 dark:text-white leading-tight">Absen Hari Ini Selesai</div>
                                    <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">{{ $myAtt->check_in_at->format('H:i') }} &ndash; {{ $myAtt->check_out_at->format('H:i') }}</div>
                                @endif
                            </div>
                        </div>
                        <span class="shrink-0 px-3.5 py-1.5 rounded-full text-[11px] font-bold {{ !$myAtt?->check_out_at ? 'bg-emerald-600 text-white' : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' }}">
                            @if (!$myAtt?->check_in_at)
                                Masuk
                            @elseif (!$myAtt?->check_out_at)
                                Pulang
                            @else
                                Selesai
                            @endif
                        </span>
                    </a>
                @endif

                @if ($showQuickTasks)
                    <a href="{{ route('order-books.index') }}" wire:navigate
                        class="px-4 py-3.5 flex items-center justify-between gap-3 active:bg-zinc-50 dark:active:bg-white/[0.04]">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-2xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 flex items-center justify-center shrink-0">
                                <flux:icon.document-text class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white leading-tight">{{ $this->myTasks->count() }} Buku Order Aktif</div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">Tap untuk lihat semua buku order</div>
                            </div>
                        </div>
                        <flux:icon.chevron-right class="w-4 h-4 text-zinc-400 shrink-0" />
                    </a>
                @endif
            </div>
        @endif

        <!-- Checker / Warehouse Quick Panel (direct jump to own warehouse) -->
        @php $whPanel = $this->myWarehousePanel; @endphp
        @if ($whPanel)
            @php
                $wh = $whPanel['warehouse'];
                $isGlobalWh = $whPanel['is_global'];
            @endphp
            <div class="mb-5 rounded-[24px] bg-white dark:bg-zinc-900 p-4 border border-zinc-200 dark:border-zinc-800 shadow-sm space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">
                            {{ $isGlobalWh ? 'Akses Semua Gudang' : 'Gudang Anda' }}
                        </div>
                        <div class="text-[17px] font-bold text-zinc-900 dark:text-white truncate">
                            {{ $wh?->name ?? 'Semua Gudang' }}
                        </div>
                    </div>
                    @if ($whPanel['pending_batches'] > 0)
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400 shrink-0">
                            {{ $whPanel['pending_batches'] }} Muatan Pending
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    @can('productions:read')
                        <a href="{{ $wh && !$isGlobalWh ? route('productions.show', $wh->id) : route('productions.index') }}" wire:navigate
                            class="flex flex-col items-center justify-center gap-2 p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200/70 dark:border-emerald-500/20 active:scale-[0.97] transition-transform">
                            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shadow-xs">
                                <flux:icon.wrench-screwdriver class="w-5 h-5" />
                            </div>
                            <div class="text-center">
                                <div class="text-[13px] font-bold text-zinc-900 dark:text-white">Produksi</div>
                                @if ($wh && !$isGlobalWh)
                                    <div class="text-[10px] font-medium {{ $whPanel['prod_locked_count'] > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-500 dark:text-zinc-400' }}">
                                        {{ $whPanel['prod_locked_count'] > 0 ? $whPanel['prod_locked_count'] . ' kategori selesai' : 'Input harian' }}
                                    </div>
                                @endif
                            </div>
                        </a>
                    @endcan

                    @can('daily_sales:read')
                        <a href="{{ $wh && !$isGlobalWh ? route('daily-sales.show', $wh->id) : route('daily-sales.index') }}" wire:navigate
                            class="flex flex-col items-center justify-center gap-2 p-3.5 rounded-2xl bg-sky-50 dark:bg-sky-500/10 border border-sky-200/70 dark:border-sky-500/20 active:scale-[0.97] transition-transform">
                            <div class="w-10 h-10 rounded-xl bg-sky-600 text-white flex items-center justify-center shadow-xs">
                                <flux:icon.truck class="w-5 h-5" />
                            </div>
                            <div class="text-[13px] font-bold text-zinc-900 dark:text-white">Penjualan</div>
                        </a>
                    @endcan

                    @canany(['stock_mutations:read', 'stock_mutations:read-self'])
                        <a href="{{ $wh && !$isGlobalWh ? route('stock-mutations.show', $wh->id) : route('stock-mutations.index') }}" wire:navigate
                            class="flex flex-col items-center justify-center gap-2 p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/70 dark:border-amber-500/20 active:scale-[0.97] transition-transform">
                            <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shadow-xs">
                                <flux:icon.clipboard-document-list class="w-5 h-5" />
                            </div>
                            <div class="text-[13px] font-bold text-zinc-900 dark:text-white">Mutasi Stok</div>
                        </a>
                    @endcanany

                    @can('stock_mutations:read')
                        <a href="{{ $wh && !$isGlobalWh ? route('stock-opnames.show', $wh->id) : route('stock-opnames.index') }}" wire:navigate
                            class="flex flex-col items-center justify-center gap-2 p-3.5 rounded-2xl bg-purple-50 dark:bg-purple-500/10 border border-purple-200/70 dark:border-purple-500/20 active:scale-[0.97] transition-transform">
                            <div class="w-10 h-10 rounded-xl bg-purple-600 text-white flex items-center justify-center shadow-xs">
                                <flux:icon.clipboard-document-check class="w-5 h-5" />
                            </div>
                            <div class="text-[13px] font-bold text-zinc-900 dark:text-white">Stok Gudang</div>
                        </a>
                    @endcan
                </div>
            </div>
        @endif


        <!-- Tasks List Section -->
        @if ($this->myTasks->count() > 0)
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-[16px] font-semibold text-zinc-900 dark:text-white tracking-tight">Tugas Buku Order
                </h3>
            </div>

            <div class="flex flex-col gap-3 mb-5">
                @forelse ($this->myTasks as $book)
                    @php
                        $totalCust = (int) ($book->market?->customers_count ?? 0);
                        $orderCust = (int) $book->orders_count;
                        $custPct = $totalCust > 0 ? min(100, (int) round(($orderCust / $totalCust) * 100)) : 0;
                    @endphp
                    <div
                        class="bg-white dark:bg-zinc-900 rounded-[24px] p-4 border border-zinc-200 dark:border-zinc-800 shadow-sm relative overflow-hidden flex flex-col gap-3">

                        <!-- Header -->
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                <div
                                    class="w-10 h-10 bg-zinc-100 dark:bg-zinc-800 rounded-2xl flex items-center justify-center text-zinc-600 dark:text-zinc-300 shrink-0">
                                    <flux:icon.building-storefront class="w-5 h-5" />
                                </div>
                                <div class="min-w-0">
                                    <h4 class="font-bold text-[16px] text-zinc-900 dark:text-white leading-tight truncate">
                                        {{ $book->market?->name }}</h4>
                                    <p class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400">
                                        {{ $book->book_date?->translatedFormat('d M Y') }}</p>
                                </div>
                            </div>

                            <!-- Status Badge -->
                            <div class="shrink-0">
                                @if ($book->status === 'draft')
                                    <span
                                        class="px-3 py-1 rounded-full text-[10px] font-bold bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400 uppercase tracking-wider">Draft</span>
                                @elseif($book->status === 'locked_for_delivery')
                                    <span
                                        class="px-3 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400 uppercase tracking-wider">Dikirim</span>
                                @else
                                    <span
                                        class="px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-400 uppercase tracking-wider">Selesai</span>
                                @endif
                            </div>
                        </div>

                        <!-- Details + Progress -->
                        <div class="bg-zinc-50 dark:bg-zinc-800/50 rounded-2xl p-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-[10px] font-semibold text-zinc-500 uppercase tracking-wider mb-0.5">
                                        Sudah Order
                                    </p>
                                    <p class="text-sm font-bold text-zinc-900 dark:text-white tabular-nums">
                                        {{ $orderCust }}@if($totalCust > 0) / {{ $totalCust }}@endif Pelanggan
                                    </p>
                                </div>
                                <div class="w-px h-8 bg-zinc-200 dark:bg-zinc-700"></div>
                                <div class="text-right">
                                    <p class="text-[10px] font-semibold text-zinc-500 uppercase tracking-wider mb-0.5">
                                        Jadwal
                                    </p>
                                    <p
                                        class="text-sm font-bold {{ $book->book_date?->isToday() ? 'text-accent' : 'text-zinc-900 dark:text-white' }}">
                                        {{ $book->book_date?->isToday() ? 'Hari Ini' : 'Besok' }}</p>
                                </div>
                            </div>
                            @if ($totalCust > 0)
                                <div class="h-1.5 w-full rounded-full bg-zinc-200 dark:bg-zinc-700 overflow-hidden">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ $custPct }}%"></div>
                                </div>
                            @endif
                        </div>

                        <!-- Action Button -->
                        @canany(['order_books:read', 'order_books:read-self'])
                            <a href="{{ route('order-books.show', $book->id) }}" wire:navigate
                                class="w-full py-3 bg-accent hover:brightness-110 text-white rounded-full font-semibold text-[15px] flex items-center justify-center gap-2 active:scale-[0.98] shadow-sm">
                                {{ $book->status === 'draft' ? 'Catat Pesanan' : 'Lihat Order' }}
                            </a>
                        @endcanany
                    </div>
                @empty
                    <div
                        class="bg-white dark:bg-zinc-900 rounded-[32px] p-8 border border-zinc-200 dark:border-zinc-800 flex flex-col items-center justify-center text-center mt-4">
                        <div
                            class="w-16 h-16 bg-accent/10 rounded-full flex items-center justify-center text-accent mb-4">
                            <flux:icon.check-circle class="w-8 h-8" />
                        </div>
                        <h3 class="text-lg font-bold text-zinc-900 dark:text-white mb-1">Semua Beres!</h3>
                        <p class="text-sm text-zinc-500">Tidak ada tugas hari ini.</p>
                    </div>
                @endforelse
            </div>
        @endif

        @canany(['markets:read', 'customers:read', 'orders:read', 'order_books:read'])
            @php $mtMobTop = $this->marketTargets; @endphp

            {{-- Hero Summary Card (Putih/Gelap bersih, kontras tajam di atas header hijau) --}}
            <div class="mt-2 mb-4 rounded-3xl bg-white dark:bg-zinc-900 shadow-xl overflow-hidden">
                <div
                    @can('order_books:read')
                        x-on:click="$flux.modal('tonase-breakdown-modal').show()"
                        role="button"
                        tabindex="0"
                    @endcan
                    class="p-5 @can('order_books:read') cursor-pointer active:opacity-80 transition-opacity @endcan">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400 truncate">Tonase Order ({{ $mtMobTop['range_label'] ?? 'Hari Ini' }})</p>
                            <div class="flex items-baseline gap-2 mt-0.5">
                                <h3 class="text-[30px] font-bold tracking-tight leading-tight text-zinc-900 dark:text-white">
                                    {{ formatWeight($this->stats['weight_today'] ?? 0) }}
                                </h3>
                                @can('order_books:read')
                                    <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 whitespace-nowrap">Detail ›</span>
                                @endcan
                            </div>
                        </div>
                        @if($mtMobTop['diff_pct'] !== null)
                            <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-bold {{ $mtMobTop['diff'] >= 0 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/15 text-rose-600 dark:text-rose-400' }}">
                                {{ $mtMobTop['diff'] >= 0 ? '+' : '' }}{{ number_format($mtMobTop['diff_pct'], 1, ',', '.') }}%
                            </span>
                        @endif
                    </div>
                </div>
                <div class="grid grid-cols-2 divide-x divide-y divide-zinc-200 dark:divide-zinc-800 border-t border-zinc-100 dark:border-zinc-800">
                    @can('order_books:read')
                        <a href="{{ route('order-books.index') }}" wire:navigate class="px-4 py-3 flex items-center gap-3 active:bg-zinc-50 dark:active:bg-white/5 active:scale-[0.98]">
                            <div class="w-8 h-8 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 flex items-center justify-center shrink-0">
                                <flux:icon.shopping-bag class="w-4 h-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white leading-tight">{{ $this->stats['orders_today'] ?? 0 }}</div>
                                <div class="text-[10px] text-zinc-500 dark:text-zinc-400 truncate">Pesanan</div>
                            </div>
                            <flux:icon.chevron-right class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                        </a>
                    @endcan
                    @can('productions:read')
                        <button type="button" x-on:click="$flux.modal('production-balance-modal').show()" class="w-full text-left px-4 py-3 flex items-center gap-3 active:bg-zinc-50 dark:active:bg-white/5 active:scale-[0.98] cursor-pointer">
                            <div class="w-8 h-8 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 flex items-center justify-center shrink-0">
                                <flux:icon.cube class="w-4 h-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 whitespace-nowrap">
                                    <div class="text-sm font-bold text-zinc-900 dark:text-white leading-tight whitespace-nowrap">{{ number_format((float) ($this->stats['production_today_kg'] ?? 0), 0, ',', '.') }} Kg</div>
                                    @php $mobPDiff = (float) ($this->stats['production_diff_kg'] ?? 0); @endphp
                                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold font-mono shrink-0 {{ $mobPDiff > 0 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : ($mobPDiff < 0 ? 'bg-rose-500/15 text-rose-600 dark:text-rose-400' : 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-500 dark:text-zinc-400') }}">
                                        {{ $mobPDiff > 0 ? '+' : '' }}{{ number_format($mobPDiff, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="text-[10px] text-zinc-500 dark:text-zinc-400 truncate">Produksi</div>
                            </div>
                            <flux:icon.chevron-right class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                        </button>
                    @endcan
                    @can('daily_sales:read')
                        <button type="button" x-on:click="$flux.modal('sales-breakdown-modal').show()" class="w-full text-left px-4 py-3 flex items-center gap-3 active:bg-zinc-50 dark:active:bg-white/5 active:scale-[0.98] cursor-pointer">
                            <div class="w-8 h-8 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 flex items-center justify-center shrink-0">
                                <flux:icon.truck class="w-4 h-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white leading-tight whitespace-nowrap">{{ number_format((float) ($this->stats['sales_today_kg'] ?? 0), 0, ',', '.') }} Kg</div>
                                <div class="text-[10px] text-zinc-500 dark:text-zinc-400 truncate">Penjualan</div>
                            </div>
                            <flux:icon.chevron-right class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                        </button>
                        <button type="button" x-on:click="$flux.modal('retur-breakdown-modal').show()" class="w-full text-left px-4 py-3 flex items-center gap-3 active:bg-zinc-50 dark:active:bg-white/5 active:scale-[0.98] cursor-pointer">
                            <div class="w-8 h-8 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <flux:icon.arrow-uturn-left class="w-4 h-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400 leading-tight whitespace-nowrap">{{ number_format((float) ($this->stats['sales_retur_kg'] ?? 0), 0, ',', '.') }} Kg</div>
                                <div class="text-[10px] text-zinc-500 dark:text-zinc-400 truncate">Total Retur</div>
                            </div>
                            <flux:icon.chevron-right class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                        </button>
                    @endcan
                    @can('stock_mutations:read')
                        <button type="button" x-on:click="$flux.modal('purchase-breakdown-modal').show()" class="w-full text-left px-4 py-3 flex items-center gap-3 active:bg-zinc-50 dark:active:bg-white/5 active:scale-[0.98] cursor-pointer">
                            <div class="w-8 h-8 rounded-xl bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-200 flex items-center justify-center shrink-0">
                                <flux:icon.shopping-cart class="w-4 h-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white leading-tight whitespace-nowrap">{{ number_format((float) ($this->stats['purchase_today_kg'] ?? 0), 0, ',', '.') }} Kg</div>
                                <div class="text-[10px] text-zinc-500 dark:text-zinc-400 truncate">Pembelian</div>
                            </div>
                            <flux:icon.chevron-right class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                        </button>
                    @endcan
                    @canany(['stock_mutations:read', 'stock_mutations:read-global'])
                        @php $mobSDiff = (float) ($this->stats['stock_diff_pcs'] ?? 0); @endphp
                        <button type="button" x-on:click="$flux.modal('stock-diff-modal').show()" class="w-full text-left px-4 py-3 flex items-center gap-3 active:bg-zinc-50 dark:active:bg-white/5 active:scale-[0.98] cursor-pointer">
                            <div class="w-8 h-8 rounded-xl bg-zinc-100 dark:bg-zinc-800 {{ $mobSDiff == 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} flex items-center justify-center shrink-0">
                                <flux:icon.arrows-right-left class="w-4 h-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold leading-tight {{ $mobSDiff == 0 ? 'text-emerald-600 dark:text-emerald-400' : ($mobSDiff > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400') }}">
                                    {{ $mobSDiff > 0 ? '+' : '' }}{{ formatQuantity($mobSDiff) }}
                                </div>
                                <div class="text-[10px] text-zinc-500 dark:text-zinc-400 truncate">Selisih Stok</div>
                            </div>
                            <flux:icon.chevron-right class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                        </button>
                    @endcanany
                    @canany(['order_books:read', 'order_books:read-self'])
                        @php $mobUc = $this->unorderedCustomersBreakdown; @endphp
                        <button type="button" x-on:click="$flux.modal('unordered-customers-modal').show()" class="w-full text-left px-4 py-3 flex items-center gap-3 active:bg-zinc-50 dark:active:bg-white/5 active:scale-[0.98] cursor-pointer">
                            <div class="w-8 h-8 rounded-xl bg-zinc-100 dark:bg-zinc-800 {{ $mobUc['total'] == 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }} flex items-center justify-center shrink-0">
                                <flux:icon.user-minus class="w-4 h-4" />
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold leading-tight whitespace-nowrap {{ $mobUc['total'] == 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ number_format($mobUc['total'], 0, ',', '.') }}
                                </div>
                                <div class="text-[10px] text-zinc-500 dark:text-zinc-400 truncate">Tidak Beli</div>
                            </div>
                            <flux:icon.chevron-right class="w-3.5 h-3.5 text-zinc-400 shrink-0" />
                        </button>
                    @endcanany
                </div>
            </div>

            {{-- Menu Utama: Card bersih dengan warna seragam (tidak warna-warni, tidak nabrak bg hijau) --}}
            @canany(['stock_mutations:read', 'productions:read', 'daily_sales:read', 'order_books:read', 'reports:daily-recap', 'sales_schedules:read'])
            <div class="mb-6 rounded-3xl bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 shadow-sm p-4">
                <div class="grid grid-cols-4 gap-y-4 gap-x-2">
                    @can('stock_mutations:read')
                        <a href="{{ route('purchases.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <flux:icon.shopping-cart class="w-5 h-5" />
                            </div>
                            <span class="text-[11px] font-medium text-zinc-700 dark:text-zinc-300 text-center leading-tight">Pembelian</span>
                        </a>
                    @endcan
                    @can('productions:read')
                        <a href="{{ route('productions.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <flux:icon.wrench-screwdriver class="w-5 h-5" />
                            </div>
                            <span class="text-[11px] font-medium text-zinc-700 dark:text-zinc-300 text-center leading-tight">Produksi</span>
                        </a>
                    @endcan
                    @can('daily_sales:read')
                        <a href="{{ route('daily-sales.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <flux:icon.truck class="w-5 h-5" />
                            </div>
                            <span class="text-[11px] font-medium text-zinc-700 dark:text-zinc-300 text-center leading-tight">Penjualan</span>
                        </a>
                    @endcan
                    @can('stock_mutations:read')
                        <a href="{{ route('stock-opnames.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-500/12 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <flux:icon.clipboard-document-check class="w-5 h-5" />
                            </div>
                            <span class="text-[11px] font-medium text-zinc-700 dark:text-zinc-300 text-center leading-tight">Stok Gudang</span>
                        </a>
                    @endcan
                    @can('order_books:read')
                        <a href="{{ route('order-books.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <div class="w-11 h-11 rounded-2xl bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 flex items-center justify-center">
                                <flux:icon.book-open class="w-5 h-5" />
                            </div>
                            <span class="text-[11px] font-medium text-zinc-700 dark:text-zinc-300 text-center leading-tight">Buku Order</span>
                        </a>
                    @endcan
                    @can('stock_mutations:read')
                        <a href="{{ route('stock-mutations.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <div class="w-11 h-11 rounded-2xl bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 flex items-center justify-center">
                                <flux:icon.clipboard-document-list class="w-5 h-5" />
                            </div>
                            <span class="text-[11px] font-medium text-zinc-700 dark:text-zinc-300 text-center leading-tight">Mutasi Stok</span>
                        </a>
                    @endcan
                    @can('reports:daily-recap')
                        <a href="{{ route('reports.daily-recap') }}" wire:navigate class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <div class="w-11 h-11 rounded-2xl bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 flex items-center justify-center">
                                <flux:icon.chart-bar-square class="w-5 h-5" />
                            </div>
                            <span class="text-[11px] font-medium text-zinc-700 dark:text-zinc-300 text-center leading-tight">Rekap</span>
                        </a>
                    @endcan
                    @can('sales_schedules:read')
                        <a href="{{ route('sales-schedules.index') }}" wire:navigate class="flex flex-col items-center gap-1.5 active:scale-95 transition-transform">
                            <div class="w-11 h-11 rounded-2xl bg-zinc-100 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300 flex items-center justify-center">
                                <flux:icon.calendar-days class="w-5 h-5" />
                            </div>
                            <span class="text-[11px] font-medium text-zinc-700 dark:text-zinc-300 text-center leading-tight">Jadwal</span>
                        </a>
                    @endcan
                </div>
            </div>
            @endcanany

            {{-- Mobile Card: Pencapaian Target Pasar --}}
            @canany(['order_books:read', 'markets:read'])
                @php $mt = $this->marketTargets; @endphp
                <div class="mt-6 bg-white dark:bg-zinc-900 rounded-3xl p-5 border border-zinc-200 dark:border-zinc-800 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-[16px] font-bold text-zinc-900 dark:text-white">Target Pasar</h3>
                            <p class="text-xs text-zinc-500">
                                {{ number_format($mt['total_actual'], 0, ',', '.') }} / {{ number_format($mt['total_target'], 0, ',', '.') }} kg
                            </p>
                        </div>
                        <div class="w-36">
                            <x-date-picker wire:model.live="targetDate" type="range" variant="ios" :clearable="false" />
                        </div>
                    </div>

                    @php
                        $mobChartRows = collect($mt['rows'])->filter(fn($r) => ($r['target_kg'] ?? 0) > 0 || ($r['actual_kg'] ?? 0) > 0)->values()->all();
                    @endphp
                    @if(!empty($mobChartRows))
                        <div class="rounded-2xl bg-zinc-50 dark:bg-zinc-800/40 p-3 overflow-x-auto"
                            wire:key="mob-trading-chart-{{ $targetDate }}-{{ count($mobChartRows) }}"
                            x-data='{
                                rows: @json($mobChartRows),
                                get maxAbs() {
                                    const m = Math.max(10, ...this.rows.map(r => Math.abs(Number(r.diff_pct) || 0)));
                                    return m * 1.15;
                                },
                                barH(val) {
                                    return Math.min(100, Math.max(6, (Math.abs(Number(val) || 0) / this.maxAbs) * 100));
                                },
                                fmtPct(v) {
                                    const n = Number(v) || 0;
                                    const s = Math.abs(n).toFixed(1).replace(/\.0$/, "");
                                    return (n > 0 ? "+" : (n < 0 ? "-" : "")) + s + "%";
                                }
                            }'>
                            <div class="min-w-[300px]">
                                <div class="relative h-[130px]">
                                    <div class="absolute inset-x-0 top-1/2 border-t border-zinc-400/70 dark:border-white/30"></div>
                                    <div class="relative h-full flex items-stretch gap-2">
                                        <template x-for="row in rows" :key="'mc-' + row.market_id">
                                            <div class="flex-1 min-w-[42px] flex flex-col h-full">
                                                <div class="flex-1 flex flex-col justify-end items-center pb-0.5">
                                                    <template x-if="(Number(row.diff_pct) || 0) >= 0">
                                                        <div class="w-full flex flex-col items-center justify-end h-full">
                                                            <span class="text-[9px] font-bold text-emerald-600 dark:text-emerald-400 mb-0.5 leading-none whitespace-nowrap" x-text="fmtPct(row.diff_pct)"></span>
                                                            <div class="w-7 rounded-t-md bg-emerald-500" :style="`height: ${barH(row.diff_pct)}%`"></div>
                                                        </div>
                                                    </template>
                                                </div>
                                                <div class="flex-1 flex flex-col justify-start items-center pt-0.5">
                                                    <template x-if="(Number(row.diff_pct) || 0) < 0">
                                                        <div class="w-full flex flex-col items-center justify-start h-full">
                                                            <div class="w-7 rounded-b-md bg-rose-500" :style="`height: ${barH(row.diff_pct)}%`"></div>
                                                            <span class="text-[9px] font-bold text-rose-600 dark:text-rose-400 mt-0.5 leading-none whitespace-nowrap" x-text="fmtPct(row.diff_pct)"></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 mt-1.5">
                                    <template x-for="row in rows" :key="'mcl-' + row.market_id">
                                        <div class="flex-1 min-w-[42px] text-center text-[9px] font-semibold text-zinc-500 dark:text-zinc-400 truncate" x-text="row.market_name"></div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    @endif

                    @forelse($mt['rows'] as $row)
                        @php $isOver = $row['diff_kg'] >= 0; @endphp
                        <button type="button"
                            wire:click="openMarketBreakdown({{ (int) $row['market_id'] }}, {{ json_encode($row['market_name']) }})"
                            class="w-full text-left p-3 rounded-2xl bg-zinc-50 dark:bg-zinc-800/50 space-y-2 cursor-pointer active:scale-[0.98] transition-transform hover:bg-zinc-100/80 dark:hover:bg-zinc-800">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-sm text-zinc-900 dark:text-white truncate">{{ $row['market_name'] }}</span>
                                        <span class="text-[10px] font-medium text-emerald-600 dark:text-emerald-400 shrink-0">Detail ›</span>
                                    </div>
                                    <div class="text-[11px] text-zinc-400">{{ $row['sales'] }} • {{ $row['order_count'] }} pel.</div>
                                </div>
                                @if($row['target_kg'] > 0)
                                    <flux:badge size="sm" color="{{ $isOver ? 'emerald' : 'rose' }}" class="font-bold shrink-0">
                                        {{ $isOver ? '+' : '' }}{{ number_format($row['diff_pct'], 1, ',', '.') }}%
                                    </flux:badge>
                                @endif
                            </div>
                            <div class="flex items-center justify-between text-xs font-mono">
                                <span class="font-bold text-zinc-800 dark:text-zinc-200">{{ number_format($row['actual_kg'], 0, ',', '.') }} kg</span>
                                <span class="{{ $isOver ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} font-semibold">
                                    {{ $row['target_kg'] > 0 ? (($isOver ? '+' : '') . number_format($row['diff_kg'], 0, ',', '.') . ' kg vs ' . number_format($row['target_kg'], 0, ',', '.') . ' kg') : 'Target belum diset' }}
                                </span>
                            </div>
                        </button>
                    @empty
                        <p class="text-xs text-center text-zinc-500 py-4">Belum ada buku order pada tanggal ini.</p>
                    @endforelse
                </div>
            @endcanany

            @can('order_books:read')
                <div class="mb-4 mt-8 flex items-center justify-between gap-2">
                    <h3 class="text-[17px] font-semibold text-zinc-900 dark:text-white tracking-tight">Strategi Bisnis</h3>
                    <flux:badge size="sm" color="zinc" class="font-medium">
                        {{ $this->marketTargets['range_label'] ?? '' }}
                    </flux:badge>
                </div>

                <div class="flex flex-col gap-4 mb-8">
                    <!-- Trend -->
                    <div
                        class="bg-white dark:bg-zinc-900 rounded-3xl p-5 border border-zinc-200 dark:border-zinc-800 shadow-sm">
                        <div class="mb-4">
                            <h3 class="text-[15px] font-bold text-zinc-900 dark:text-white">Tren Transaksi</h3>
                        </div>
                        <x-chart wire:key="mob-trend-{{ $targetDate }}" :series="$this->trendData" type="area" height="220" />
                    </div>

                    <!-- Top 5 Markets -->
                    <div
                        class="bg-white dark:bg-zinc-900 rounded-3xl p-5 border border-zinc-200 dark:border-zinc-800 shadow-sm">
                        <div class="mb-4">
                            <h3 class="text-[15px] font-bold text-zinc-900 dark:text-white">Top 5 Pasar Teraktif</h3>
                        </div>
                        <x-chart wire:key="mob-markets-{{ $targetDate }}" :data="$this->topMarketsData" type="bar" color="#f59e0b" label="Pesanan" height="220" />
                    </div>

                    <!-- Top 5 Sales -->
                    <div
                        class="bg-white dark:bg-zinc-900 rounded-3xl p-5 border border-zinc-200 dark:border-zinc-800 shadow-sm">
                        <div class="mb-4">
                            <h3 class="text-[15px] font-bold text-zinc-900 dark:text-white">Top 5 Sales Teratas</h3>
                        </div>
                        <x-chart wire:key="mob-sales-{{ $targetDate }}" :data="$this->topSalesData" type="bar" color="#8b5cf6" label="Pesanan" height="220" />
                    </div>

                    <!-- Top 5 Items -->
                    <div
                        class="bg-white dark:bg-zinc-900 rounded-3xl p-5 border border-zinc-200 dark:border-zinc-800 shadow-sm">
                        <div class="mb-4">
                            <h3 class="text-[15px] font-bold text-zinc-900 dark:text-white">Top 5 Barang Terlaris</h3>
                        </div>
                        <x-chart wire:key="mob-items-{{ $targetDate }}" :data="$this->topItemsData" type="bar" color="#ec4899" label="Qty" height="220" />
                    </div>
                </div>
            @endcan
        @endcanany
    </div>

    @can('order_books:read')
        @php
            $tb = $this->tonnageBreakdown;
            $tbRangeLabel = $this->marketTargets['range_label'] ?? '';
        @endphp
        <flux:modal :closable="false" scroll="body" name="tonase-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Tonase per Kategori</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $tbRangeLabel }} &bull; Diurutkan ter-ramai → ter-sepi
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-zinc-900 dark:text-white font-mono">
                            {{ number_format((float) $tb['total_kg'], 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) $tb['total_qty']) }} pcs
                        </div>
                    </div>
                </div>

                <div class="space-y-2.5 max-h-[60vh] overflow-y-auto pr-0.5">
                    @forelse($tb['categories'] as $idx => $cat)
                        <x-accordion :open="$idx === 0">
                            <x-slot:header>
                                <div class="w-full p-3.5 flex flex-col gap-2">
                                    <div class="flex items-center justify-between gap-3 w-full">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-6 h-6 rounded-lg text-[11px] font-bold flex items-center justify-center shrink-0 {{ $idx === 0 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300' }}">
                                                {{ $idx + 1 }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                                    {{ $cat['name'] }}
                                                </div>
                                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400">
                                                    {{ count($cat['items']) }} item &bull; {{ formatQuantity((float) $cat['total_qty']) }} pcs
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <div class="text-right">
                                                <div class="text-sm font-bold text-zinc-900 dark:text-white font-mono">
                                                    {{ number_format((float) $cat['total_kg'], 0, ',', '.') }} Kg
                                                </div>
                                                <div class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400 font-mono">
                                                    {{ number_format((float) $cat['pct'], 1, ',', '.') }}%
                                                </div>
                                            </div>
                                            <flux:icon.chevron-down class="w-4 h-4 text-zinc-400 transition-transform duration-[450ms] ease-[cubic-bezier(0.2,0.8,0.2,1)]" x-bind:class="open ? 'rotate-180' : ''" />
                                        </div>
                                    </div>
                                    <div class="w-full h-1.5 rounded-full bg-zinc-200/80 dark:bg-zinc-800 overflow-hidden">
                                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ max(2, min(100, (float) $cat['pct'])) }}%"></div>
                                    </div>
                                </div>
                            </x-slot:header>

                            <div class="border-t border-zinc-200/80 dark:border-zinc-800 bg-white dark:bg-zinc-950/40 divide-y divide-zinc-100 dark:divide-zinc-800/70">
                                @foreach($cat['items'] as $iIdx => $item)
                                    <div class="px-3.5 py-2 flex items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="text-[10px] font-mono text-zinc-400 w-4 text-right shrink-0">{{ $iIdx + 1 }}.</span>
                                            <span class="font-medium text-zinc-800 dark:text-zinc-200 truncate">{{ $item['name'] }}</span>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0 font-mono">
                                            <span class="text-zinc-500 dark:text-zinc-400">{{ formatQuantity((float) $item['qty']) }} pcs</span>
                                            <span class="font-bold text-zinc-900 dark:text-white w-16 text-right">{{ number_format((float) $item['kg'], 1, ',', '.') }} Kg</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </x-accordion>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data pesanan pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex justify-end">
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>

        <!-- Detail Total Retur (Semua Gudang) Modal -->
        @php $returItems = array_values(array_filter($sl['items'], fn ($r) => (float) ($r['retur_qty'] ?? 0) > 0)); @endphp
        <flux:modal :closable="false" scroll="body" name="retur-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Total Retur</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $slRangeLabel }} &bull; Barang tidak terkirim / kembali ke gudang
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                            {{ number_format((float) ($sl['total_retur_kg'] ?? 0), 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) ($sl['total_retur_qty'] ?? 0)) }} pcs
                        </div>
                    </div>
                </div>

                @if (!empty($sl['by_warehouse_retur']))
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($sl['by_warehouse_retur'] as $whRet)
                            <div class="px-3 py-2 rounded-2xl border border-emerald-500/20 bg-emerald-500/[0.06]">
                                <div class="text-[11px] font-medium text-zinc-600 dark:text-zinc-300 truncate">{{ $whRet['warehouse_name'] }}</div>
                                <div class="text-sm font-bold text-emerald-700 dark:text-emerald-400 font-mono">
                                    {{ number_format((float) $whRet['kg'], 0, ',', '.') }} Kg
                                    <span class="text-[11px] font-normal text-zinc-500">({{ formatQuantity((float) $whRet['qty']) }} pcs)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-2 max-h-[48vh] overflow-y-auto pr-0.5">
                    @forelse($returItems as $row)
                        <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                    {{ $row['category_name'] }} &bull; {{ $row['item_name'] }}
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; {{ $row['market_name'] }} &bull; {{ formatQuantity((float) $row['retur_qty']) }} pcs
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                {{ number_format((float) ($row['retur_kg'] ?? 0), 0, ',', '.') }} Kg
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data retur pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('daily-sales.global') }}" wire:navigate variant="outline" size="sm">
                        Buka Rekap Retur
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    @endcan

    @canany(['stock_mutations:read', 'stock_mutations:read-global', 'order_books:read'])
        @php
            $sd = $this->stockDiffBreakdown;
            $sdPlus = array_values(array_filter($sd['items'], fn ($r) => $r['diff'] > 0));
            $sdMinus = array_values(array_filter($sd['items'], fn ($r) => $r['diff'] < 0));
        @endphp
        <flux:modal :closable="false" scroll="body" name="stock-diff-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4" x-data="{ sdTab: 'all' }">
                <div>
                    <flux:heading size="lg">Detail Selisih Stok</flux:heading>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                        {{ count($sd['items']) }} item berselisih (Gudang &minus; Buku)
                    </p>
                </div>

                @if(count($sd['items']) > 0)
                    <x-tabs active="all" :full="true" @tab-change="sdTab = $event.detail">
                        <button type="button" class="x-tabs-btn !py-1.5 !text-xs" data-tab="all" @click="select('all', $el)">
                            Semua ({{ count($sd['items']) }})
                        </button>
                        <button type="button" class="x-tabs-btn !py-1.5 !text-xs" data-tab="plus" @click="select('plus', $el)">
                            Plus ({{ count($sdPlus) }})
                        </button>
                        <button type="button" class="x-tabs-btn !py-1.5 !text-xs" data-tab="minus" @click="select('minus', $el)">
                            Minus ({{ count($sdMinus) }})
                        </button>
                    </x-tabs>
                @endif

                <div class="space-y-2 max-h-[55vh] overflow-y-auto pr-0.5">
                    @foreach(['all' => $sd['items'], 'plus' => $sdPlus, 'minus' => $sdMinus] as $tabKey => $tabItems)
                        <div x-show="sdTab === '{{ $tabKey }}'" x-cloak class="space-y-2">
                            @forelse($tabItems as $row)
                                <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                            {{ $row['item_name'] }}
                                        </div>
                                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                            {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; Buku {{ formatQuantity($row['book_stock']) }} &rarr; Gudang {{ formatQuantity($row['physical_stock']) }}
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 {{ $row['diff'] > 0 ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400' : 'bg-rose-500/15 text-rose-600 dark:text-rose-400' }}">
                                        {{ $row['diff_formatted'] }}
                                    </span>
                                </div>
                            @empty
                                <div class="py-10 text-center text-sm {{ $tabKey === 'all' ? 'text-emerald-600 dark:text-emerald-400 font-medium' : 'text-zinc-500 dark:text-zinc-400' }}">
                                    {{ $tabKey === 'all' ? 'Semua stok sesuai — tidak ada selisih!' : 'Tidak ada item selisih pada kategori ini.' }}
                                </div>
                            @endforelse
                        </div>
                    @endforeach
                </div>

                <div class="pt-1 flex justify-end">
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>

        <!-- Detail Total Retur (Semua Gudang) Modal -->
        @php $returItems = array_values(array_filter($sl['items'], fn ($r) => (float) ($r['retur_qty'] ?? 0) > 0)); @endphp
        <flux:modal :closable="false" scroll="body" name="retur-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Total Retur</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $slRangeLabel }} &bull; Barang tidak terkirim / kembali ke gudang
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                            {{ number_format((float) ($sl['total_retur_kg'] ?? 0), 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) ($sl['total_retur_qty'] ?? 0)) }} pcs
                        </div>
                    </div>
                </div>

                @if (!empty($sl['by_warehouse_retur']))
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($sl['by_warehouse_retur'] as $whRet)
                            <div class="px-3 py-2 rounded-2xl border border-emerald-500/20 bg-emerald-500/[0.06]">
                                <div class="text-[11px] font-medium text-zinc-600 dark:text-zinc-300 truncate">{{ $whRet['warehouse_name'] }}</div>
                                <div class="text-sm font-bold text-emerald-700 dark:text-emerald-400 font-mono">
                                    {{ number_format((float) $whRet['kg'], 0, ',', '.') }} Kg
                                    <span class="text-[11px] font-normal text-zinc-500">({{ formatQuantity((float) $whRet['qty']) }} pcs)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-2 max-h-[48vh] overflow-y-auto pr-0.5">
                    @forelse($returItems as $row)
                        <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                    {{ $row['category_name'] }} &bull; {{ $row['item_name'] }}
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; {{ $row['market_name'] }} &bull; {{ formatQuantity((float) $row['retur_qty']) }} pcs
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                {{ number_format((float) ($row['retur_kg'] ?? 0), 0, ',', '.') }} Kg
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data retur pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('daily-sales.global') }}" wire:navigate variant="outline" size="sm">
                        Buka Rekap Retur
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    @endcanany

    @canany(['productions:read', 'order_books:read'])
        @php
            $pb = $this->productionBalanceBreakdown;
            $pbRangeLabel = $this->marketTargets['range_label'] ?? '';
        @endphp
        <flux:modal :closable="false" scroll="body" name="production-balance-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4" x-data="{ pbTab: 'lebih' }">
                <div>
                    <flux:heading size="lg">Rekap BJ vs BB Produksi</flux:heading>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                        {{ $pbRangeLabel }} &bull; Perbandingan Bahan Jadi (BJ) terhadap Bahan Baku (BB)
                    </p>
                </div>

                <x-tabs active="lebih" :full="true" @tab-change="pbTab = $event.detail">
                    <button type="button" class="x-tabs-btn !py-1.5 !text-xs" data-tab="lebih" @click="select('lebih', $el)">
                        Lebih ({{ count($pb['lebih']) }})
                    </button>
                    <button type="button" class="x-tabs-btn !py-1.5 !text-xs" data-tab="kurang" @click="select('kurang', $el)">
                        Kurang ({{ count($pb['kurang']) }})
                    </button>
                    <button type="button" class="x-tabs-btn !py-1.5 !text-xs" data-tab="seimbang" @click="select('seimbang', $el)">
                        Seimbang ({{ count($pb['seimbang']) }})
                    </button>
                </x-tabs>

                <div class="space-y-2 max-h-[55vh] overflow-y-auto pr-0.5">
                    @foreach(['lebih', 'kurang', 'seimbang'] as $tabKey)
                        <div x-show="pbTab === '{{ $tabKey }}'" x-cloak class="space-y-2">
                            @forelse($pb[$tabKey] as $row)
                                <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                            {{ $row['category_name'] }} &bull; {{ $row['warehouse_name'] }}
                                        </div>
                                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                            {{ $row['date_label'] }} &bull; BJ {{ number_format($row['bj_kg'], 0, ',', '.') }} kg &bull; BB {{ number_format($row['bb_kg'], 0, ',', '.') }} kg
                                        </div>
                                    </div>
                                    @if($tabKey === 'lebih')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                            +{{ number_format($row['diff_kg'], 0, ',', '.') }} kg
                                        </span>
                                    @elseif($tabKey === 'kurang')
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-rose-500/15 text-rose-600 dark:text-rose-400">
                                            {{ number_format($row['diff_kg'], 0, ',', '.') }} kg
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold shrink-0 bg-zinc-200/80 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300">
                                            Seimbang
                                        </span>
                                    @endif
                                </div>
                            @empty
                                <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                                    Tidak ada data produksi kategori ini pada periode terpilih.
                                </div>
                            @endforelse
                        </div>
                    @endforeach
                </div>

                <div class="pt-1 flex justify-end">
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>

        <!-- Detail Total Retur (Semua Gudang) Modal -->
        @php $returItems = array_values(array_filter($sl['items'], fn ($r) => (float) ($r['retur_qty'] ?? 0) > 0)); @endphp
        <flux:modal :closable="false" scroll="body" name="retur-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Total Retur</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $slRangeLabel }} &bull; Barang tidak terkirim / kembali ke gudang
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                            {{ number_format((float) ($sl['total_retur_kg'] ?? 0), 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) ($sl['total_retur_qty'] ?? 0)) }} pcs
                        </div>
                    </div>
                </div>

                @if (!empty($sl['by_warehouse_retur']))
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($sl['by_warehouse_retur'] as $whRet)
                            <div class="px-3 py-2 rounded-2xl border border-emerald-500/20 bg-emerald-500/[0.06]">
                                <div class="text-[11px] font-medium text-zinc-600 dark:text-zinc-300 truncate">{{ $whRet['warehouse_name'] }}</div>
                                <div class="text-sm font-bold text-emerald-700 dark:text-emerald-400 font-mono">
                                    {{ number_format((float) $whRet['kg'], 0, ',', '.') }} Kg
                                    <span class="text-[11px] font-normal text-zinc-500">({{ formatQuantity((float) $whRet['qty']) }} pcs)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-2 max-h-[48vh] overflow-y-auto pr-0.5">
                    @forelse($returItems as $row)
                        <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                    {{ $row['category_name'] }} &bull; {{ $row['item_name'] }}
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; {{ $row['market_name'] }} &bull; {{ formatQuantity((float) $row['retur_qty']) }} pcs
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                {{ number_format((float) ($row['retur_kg'] ?? 0), 0, ',', '.') }} Kg
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data retur pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('daily-sales.global') }}" wire:navigate variant="outline" size="sm">
                        Buka Rekap Retur
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    @endcanany

    @canany(['stock_mutations:read', 'order_books:read'])
        @php
            $pr = $this->purchaseBreakdown;
            $prRangeLabel = $this->marketTargets['range_label'] ?? '';
        @endphp
        <flux:modal :closable="false" scroll="body" name="purchase-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Pembelian</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $prRangeLabel }} &bull; {{ count($pr['items']) }} catatan pembelian
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-zinc-900 dark:text-white font-mono">
                            {{ number_format((float) $pr['total_kg'], 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) $pr['total_qty']) }} pcs
                        </div>
                    </div>
                </div>

                <div class="space-y-2 max-h-[55vh] overflow-y-auto pr-0.5">
                    @forelse($pr['items'] as $row)
                        <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                    {{ $row['category_name'] }} &bull; {{ $row['item_name'] }}
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; {{ formatQuantity((float) $row['qty']) }} pcs
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-teal-500/15 text-teal-600 dark:text-teal-400">
                                {{ number_format((float) $row['kg'], 0, ',', '.') }} Kg
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data pembelian pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('purchases.index') }}" wire:navigate variant="outline" size="sm">
                        Buka Pembelian
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>

        <!-- Detail Total Retur (Semua Gudang) Modal -->
        @php $returItems = array_values(array_filter($sl['items'], fn ($r) => (float) ($r['retur_qty'] ?? 0) > 0)); @endphp
        <flux:modal :closable="false" scroll="body" name="retur-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Total Retur</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $slRangeLabel }} &bull; Barang tidak terkirim / kembali ke gudang
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                            {{ number_format((float) ($sl['total_retur_kg'] ?? 0), 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) ($sl['total_retur_qty'] ?? 0)) }} pcs
                        </div>
                    </div>
                </div>

                @if (!empty($sl['by_warehouse_retur']))
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($sl['by_warehouse_retur'] as $whRet)
                            <div class="px-3 py-2 rounded-2xl border border-emerald-500/20 bg-emerald-500/[0.06]">
                                <div class="text-[11px] font-medium text-zinc-600 dark:text-zinc-300 truncate">{{ $whRet['warehouse_name'] }}</div>
                                <div class="text-sm font-bold text-emerald-700 dark:text-emerald-400 font-mono">
                                    {{ number_format((float) $whRet['kg'], 0, ',', '.') }} Kg
                                    <span class="text-[11px] font-normal text-zinc-500">({{ formatQuantity((float) $whRet['qty']) }} pcs)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-2 max-h-[48vh] overflow-y-auto pr-0.5">
                    @forelse($returItems as $row)
                        <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                    {{ $row['category_name'] }} &bull; {{ $row['item_name'] }}
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; {{ $row['market_name'] }} &bull; {{ formatQuantity((float) $row['retur_qty']) }} pcs
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                {{ number_format((float) ($row['retur_kg'] ?? 0), 0, ',', '.') }} Kg
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data retur pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('daily-sales.global') }}" wire:navigate variant="outline" size="sm">
                        Buka Rekap Retur
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    @endcanany

    @canany(['daily_sales:read', 'order_books:read'])
        @php
            $sl = $this->salesBreakdown;
            $slRangeLabel = $this->marketTargets['range_label'] ?? '';
        @endphp
        <flux:modal :closable="false" scroll="body" name="sales-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Penjualan (Gudang)</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $slRangeLabel }} &bull; {{ count($sl['items']) }} catatan penjualan
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-zinc-900 dark:text-white font-mono">
                            {{ number_format((float) $sl['total_kg'], 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) $sl['total_qty']) }} pcs
                            @if ((float) ($sl['total_retur_qty'] ?? 0) > 0)
                                &bull; <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Retur {{ number_format((float) $sl['total_retur_kg'], 0, ',', '.') }} Kg ({{ formatQuantity((float) $sl['total_retur_qty']) }} pcs)</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="space-y-2 max-h-[55vh] overflow-y-auto pr-0.5">
                    @forelse($sl['items'] as $row)
                        <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                    {{ $row['category_name'] }} &bull; {{ $row['item_name'] }}
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; {{ $row['market_name'] }} &bull; {{ formatQuantity((float) $row['qty']) }} pcs
                                    @if ((float) ($row['retur_qty'] ?? 0) > 0)
                                        &bull; <span class="text-emerald-600 dark:text-emerald-400 font-medium">Retur {{ formatQuantity((float) $row['retur_qty']) }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-sky-500/15 text-sky-600 dark:text-sky-400">
                                {{ number_format((float) $row['kg'], 0, ',', '.') }} Kg
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data penjualan pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('daily-sales.global') }}" wire:navigate variant="outline" size="sm">
                        Buka Penjualan
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>

        <!-- Detail Total Retur (Semua Gudang) Modal -->
        @php $returItems = array_values(array_filter($sl['items'], fn ($r) => (float) ($r['retur_qty'] ?? 0) > 0)); @endphp
        <flux:modal :closable="false" scroll="body" name="retur-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Total Retur</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $slRangeLabel }} &bull; Barang tidak terkirim / kembali ke gudang
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                            {{ number_format((float) ($sl['total_retur_kg'] ?? 0), 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) ($sl['total_retur_qty'] ?? 0)) }} pcs
                        </div>
                    </div>
                </div>

                @if (!empty($sl['by_warehouse_retur']))
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($sl['by_warehouse_retur'] as $whRet)
                            <div class="px-3 py-2 rounded-2xl border border-emerald-500/20 bg-emerald-500/[0.06]">
                                <div class="text-[11px] font-medium text-zinc-600 dark:text-zinc-300 truncate">{{ $whRet['warehouse_name'] }}</div>
                                <div class="text-sm font-bold text-emerald-700 dark:text-emerald-400 font-mono">
                                    {{ number_format((float) $whRet['kg'], 0, ',', '.') }} Kg
                                    <span class="text-[11px] font-normal text-zinc-500">({{ formatQuantity((float) $whRet['qty']) }} pcs)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-2 max-h-[48vh] overflow-y-auto pr-0.5">
                    @forelse($returItems as $row)
                        <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                    {{ $row['category_name'] }} &bull; {{ $row['item_name'] }}
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; {{ $row['market_name'] }} &bull; {{ formatQuantity((float) $row['retur_qty']) }} pcs
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                {{ number_format((float) ($row['retur_kg'] ?? 0), 0, ',', '.') }} Kg
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data retur pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('daily-sales.global') }}" wire:navigate variant="outline" size="sm">
                        Buka Rekap Retur
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    @endcanany

    @canany(['order_books:read', 'order_books:read-self'])
        @php $uc = $this->unorderedCustomersBreakdown; @endphp
        <flux:modal :closable="false" scroll="body" name="unordered-customers-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4" x-data="{ ucSearch: '' }">
                <div>
                    <flux:heading size="lg">Pelanggan Tidak Beli</flux:heading>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                        {{ $this->marketTargets['range_label'] ?? now()->translatedFormat('d M Y') }}
                        &bull; {{ $uc['total_books'] }} buku order aktif
                    </p>
                </div>

                <!-- Summary Banner -->
                <div class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 p-3.5 flex items-center justify-between gap-3">
                    <div>
                        <div class="text-[11px] font-medium text-zinc-500 dark:text-zinc-400">Total Tidak Beli</div>
                        <div class="text-xl font-bold {{ $uc['total'] == 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                            {{ number_format($uc['total'], 0, ',', '.') }} Pelanggan
                        </div>
                    </div>
                    <flux:badge size="sm" color="{{ $uc['total'] == 0 ? 'emerald' : 'amber' }}">
                        {{ count($uc['groups']) }} pasar
                    </flux:badge>
                </div>

                @if(count($uc['groups']) > 0)
                    <flux:input x-model="ucSearch" icon="magnifying-glass" placeholder="Cari pasar atau pelanggan..." clearable />
                @endif

                <div class="space-y-2 max-h-[52vh] overflow-y-auto pr-0.5">
                    @forelse($uc['groups'] as $idx => $g)
                        @php
                            $searchBlob = strtolower($g['market_name'] . ' ' . $g['sales_name'] . ' ' . implode(' ', array_column($g['customers'], 'name')));
                        @endphp
                        <x-accordion
                            :open="$idx === 0"
                            x-show="!ucSearch.trim() || {{ json_encode($searchBlob) }}.includes(ucSearch.trim().toLowerCase())">
                            <x-slot:header>
                                <div class="w-full px-4 py-3 flex items-center justify-between gap-3">
                                    <div class="min-w-0 text-left">
                                        <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">{{ $g['market_name'] }}</div>
                                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                            {{ $g['date_label'] }} &bull; {{ $g['sales_name'] }}
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <flux:badge size="sm" color="amber" class="font-bold">
                                            {{ $g['count'] }}
                                        </flux:badge>
                                        <flux:icon.chevron-down
                                            class="w-4 h-4 text-zinc-400 transition-transform duration-[450ms] ease-[cubic-bezier(0.2,0.8,0.2,1)]"
                                            x-bind:class="open ? 'rotate-180' : ''"
                                        />
                                    </div>
                                </div>
                            </x-slot:header>

                            <div class="px-3.5 pb-3.5 pt-2 space-y-1.5 border-t border-zinc-200/70 dark:border-zinc-800">
                                @foreach($g['customers'] as $c)
                                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white dark:bg-zinc-800/70 text-xs">
                                        <div class="min-w-0 flex items-center gap-1.5">
                                            <span class="font-medium text-zinc-900 dark:text-white truncate">{{ $c['name'] }}</span>
                                            @if($c['has_debt'])
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-500/15 text-rose-500 shrink-0">HUTANG</span>
                                            @endif
                                        </div>
                                        <span class="text-[10px] text-zinc-500 dark:text-zinc-400 shrink-0">{{ $c['category_name'] }}</span>
                                    </div>
                                @endforeach
                                @can('order_books:read')
                                    <div class="pt-1.5 flex justify-end">
                                        <flux:button href="{{ route('order-books.unordered-customers', $g['book_id']) }}" wire:navigate size="xs" variant="outline" icon="arrow-top-right-on-square">
                                            Buka Halaman Pasar
                                        </flux:button>
                                    </div>
                                @endcan
                            </div>
                        </x-accordion>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Semua pelanggan sudah melakukan pembelian pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('order-books.index') }}" wire:navigate variant="outline" size="sm">
                        Buka Buku Order
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>

        <!-- Detail Total Retur (Semua Gudang) Modal -->
        @php $returItems = array_values(array_filter($sl['items'], fn ($r) => (float) ($r['retur_qty'] ?? 0) > 0)); @endphp
        <flux:modal :closable="false" scroll="body" name="retur-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Total Retur</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $slRangeLabel }} &bull; Barang tidak terkirim / kembali ke gudang
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                            {{ number_format((float) ($sl['total_retur_kg'] ?? 0), 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) ($sl['total_retur_qty'] ?? 0)) }} pcs
                        </div>
                    </div>
                </div>

                @if (!empty($sl['by_warehouse_retur']))
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($sl['by_warehouse_retur'] as $whRet)
                            <div class="px-3 py-2 rounded-2xl border border-emerald-500/20 bg-emerald-500/[0.06]">
                                <div class="text-[11px] font-medium text-zinc-600 dark:text-zinc-300 truncate">{{ $whRet['warehouse_name'] }}</div>
                                <div class="text-sm font-bold text-emerald-700 dark:text-emerald-400 font-mono">
                                    {{ number_format((float) $whRet['kg'], 0, ',', '.') }} Kg
                                    <span class="text-[11px] font-normal text-zinc-500">({{ formatQuantity((float) $whRet['qty']) }} pcs)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-2 max-h-[48vh] overflow-y-auto pr-0.5">
                    @forelse($returItems as $row)
                        <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                    {{ $row['category_name'] }} &bull; {{ $row['item_name'] }}
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; {{ $row['market_name'] }} &bull; {{ formatQuantity((float) $row['retur_qty']) }} pcs
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                {{ number_format((float) ($row['retur_kg'] ?? 0), 0, ',', '.') }} Kg
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data retur pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('daily-sales.global') }}" wire:navigate variant="outline" size="sm">
                        Buka Rekap Retur
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    @endcanany

    {{-- Modal Preview Item per Pasar (dari Target Pasar) --}}
    @canany(['order_books:read', 'order_books:read-self'])
        @php
            $mtb = $this->marketTonnageBreakdown;
            $mtbRangeLabel = $this->marketTargets['range_label'] ?? '';
        @endphp
        <flux:modal :closable="false" scroll="body" name="market-tonase-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <flux:heading size="lg" class="truncate">Detail Item: {{ $selectedMarketBreakdownName ?: '-' }}</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $mtbRangeLabel }} &bull; Diurutkan ter-ramai &rarr; ter-sepi
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-base font-bold font-mono text-zinc-900 dark:text-white whitespace-nowrap">
                            {{ number_format((float) $mtb['total_kg'], 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono whitespace-nowrap">
                            {{ number_format((float) $mtb['total_qty'], 0, ',', '.') }} pcs
                        </div>
                    </div>
                </div>

                <div class="space-y-2.5 max-h-[60vh] overflow-y-auto pr-0.5">
                    @forelse($mtb['categories'] as $idx => $cat)
                        <x-accordion :open="$idx === 0" wire:key="mtb-{{ $selectedMarketBreakdownId }}-cat-{{ $cat['id'] }}">
                            <x-slot:header>
                                <div class="w-full p-3.5 flex flex-col gap-2">
                                    <div class="flex items-center justify-between gap-3 w-full">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-6 h-6 rounded-lg text-[11px] font-bold flex items-center justify-center shrink-0 {{ $idx === 0 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400' : 'bg-zinc-200/80 dark:bg-zinc-800 text-zinc-600 dark:text-zinc-300' }}">
                                                {{ $idx + 1 }}
                                            </span>
                                            <div class="min-w-0 text-left">
                                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">{{ $cat['name'] }}</div>
                                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400">
                                                    {{ count($cat['items']) }} item &bull; {{ number_format((float) $cat['total_qty'], 0, ',', '.') }} pcs
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <div class="text-right">
                                                <div class="text-sm font-bold font-mono text-zinc-900 dark:text-white whitespace-nowrap">
                                                    {{ number_format((float) $cat['total_kg'], 0, ',', '.') }} Kg
                                                </div>
                                                <div class="text-[11px] font-semibold font-mono text-emerald-600 dark:text-emerald-400">
                                                    {{ number_format((float) $cat['pct'], 1, ',', '.') }}%
                                                </div>
                                            </div>
                                            <flux:icon.chevron-down
                                                class="w-4 h-4 text-zinc-400 transition-transform duration-[450ms] ease-[cubic-bezier(0.2,0.8,0.2,1)]"
                                                x-bind:class="open ? 'rotate-180' : ''"
                                            />
                                        </div>
                                    </div>
                                    <div class="w-full h-1.5 rounded-full bg-zinc-200/80 dark:bg-zinc-800 overflow-hidden">
                                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, (float) $cat['pct']) }}%"></div>
                                    </div>
                                </div>
                            </x-slot:header>

                            <div class="divide-y divide-zinc-200/60 dark:divide-zinc-800 border-t border-zinc-200/60 dark:border-zinc-800 px-3.5">
                                @foreach($cat['items'] as $itemIdx => $it)
                                    <div class="py-2 flex items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="text-zinc-400 font-mono w-5 shrink-0">{{ $itemIdx + 1 }}.</span>
                                            <span class="font-medium text-zinc-800 dark:text-zinc-200 truncate">{{ $it['name'] }}</span>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0 font-mono whitespace-nowrap">
                                            <span class="text-zinc-500 dark:text-zinc-400">{{ number_format((float) $it['qty'], 0, ',', '.') }} pcs</span>
                                            <span class="font-bold text-zinc-900 dark:text-white">{{ number_format((float) $it['kg'], 1, ',', '.') }} Kg</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </x-accordion>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data pesanan untuk pasar ini pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex justify-end">
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>

        <!-- Detail Total Retur (Semua Gudang) Modal -->
        @php $returItems = array_values(array_filter($sl['items'], fn ($r) => (float) ($r['retur_qty'] ?? 0) > 0)); @endphp
        <flux:modal :closable="false" scroll="body" name="retur-breakdown-modal" class="md:max-w-lg !rounded-3xl">
            <div class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">Detail Total Retur</flux:heading>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-0.5">
                            {{ $slRangeLabel }} &bull; Barang tidak terkirim / kembali ke gudang
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                            {{ number_format((float) ($sl['total_retur_kg'] ?? 0), 0, ',', '.') }} Kg
                        </div>
                        <div class="text-[11px] text-zinc-500 dark:text-zinc-400 font-mono">
                            {{ formatQuantity((float) ($sl['total_retur_qty'] ?? 0)) }} pcs
                        </div>
                    </div>
                </div>

                @if (!empty($sl['by_warehouse_retur']))
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($sl['by_warehouse_retur'] as $whRet)
                            <div class="px-3 py-2 rounded-2xl border border-emerald-500/20 bg-emerald-500/[0.06]">
                                <div class="text-[11px] font-medium text-zinc-600 dark:text-zinc-300 truncate">{{ $whRet['warehouse_name'] }}</div>
                                <div class="text-sm font-bold text-emerald-700 dark:text-emerald-400 font-mono">
                                    {{ number_format((float) $whRet['kg'], 0, ',', '.') }} Kg
                                    <span class="text-[11px] font-normal text-zinc-500">({{ formatQuantity((float) $whRet['qty']) }} pcs)</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-2 max-h-[48vh] overflow-y-auto pr-0.5">
                    @forelse($returItems as $row)
                        <div class="px-3.5 py-2.5 rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-900/60 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-zinc-900 dark:text-white truncate">
                                    {{ $row['category_name'] }} &bull; {{ $row['item_name'] }}
                                </div>
                                <div class="text-[11px] text-zinc-500 dark:text-zinc-400 truncate">
                                    {{ $row['date_label'] }} &bull; {{ $row['warehouse_name'] }} &bull; {{ $row['market_name'] }} &bull; {{ formatQuantity((float) $row['retur_qty']) }} pcs
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-mono shrink-0 bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                {{ number_format((float) ($row['retur_kg'] ?? 0), 0, ',', '.') }} Kg
                            </span>
                        </div>
                    @empty
                        <div class="py-10 text-center text-sm text-zinc-500 dark:text-zinc-400">
                            Belum ada data retur pada periode ini.
                        </div>
                    @endforelse
                </div>

                <div class="pt-1 flex items-center justify-between gap-2">
                    <flux:button href="{{ route('daily-sales.global') }}" wire:navigate variant="outline" size="sm">
                        Buka Rekap Retur
                    </flux:button>
                    <flux:modal.close>
                        <flux:button variant="filled" class="w-full sm:w-auto">Tutup</flux:button>
                    </flux:modal.close>
                </div>
            </div>
        </flux:modal>
    @endcanany
</div>
