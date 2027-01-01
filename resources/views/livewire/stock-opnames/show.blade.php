<div class="space-y-4">
    <!-- Compact Header (persis Mutasi Stok) -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <flux:button variant="filled" icon="arrow-left" href="{{ route('stock-opnames.index') }}" wire:navigate class="shrink-0" title="Kembali" />
            <div class="min-w-0">
                <flux:heading size="lg" class="!font-bold truncate">Stok Gudang: {{ $warehouse->name }}</flux:heading>
                <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">Catat stok nyata/fisik bulanan (otomatis terhubung ke Selisih &amp; Mutasi Stok)</p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2 shrink-0 ml-auto">
            @if ($selected_category_id)
                @if (!$this->isCompleted)
                    @can('stock_mutations:create')
                        <flux:modal.trigger name="complete-opname-modal">
                            <flux:button variant="primary" size="sm" icon="check-circle" class="whitespace-nowrap">
                                Selesai Input
                            </flux:button>
                        </flux:modal.trigger>
                    @endcan
                @elseif ($this->isAdminUnlocked)
                    <flux:button wire:click="lockAgain" variant="outline" size="sm" icon="lock-closed" class="whitespace-nowrap">
                        Kunci Kembali
                    </flux:button>
                @endif
            @endif
            <flux:button href="{{ route('stock-mutations.show', $warehouse->id) }}" wire:navigate variant="outline" size="sm" icon="table-cells" class="shrink-0 whitespace-nowrap">
                Mutasi Stok
            </flux:button>
        </div>
    </div>

    @if ($selected_category_id && $this->isCompleted)
        @if ($this->isAdminUnlocked)
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex gap-3 items-start">
                    <flux:icon.lock-open class="w-5 h-5 text-amber-600 dark:text-amber-400 mt-0.5 shrink-0" />
                    <div>
                        <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-400">Mode Edit Admin Aktif</h3>
                        <p class="text-sm text-amber-700 dark:text-amber-500 mt-0.5">Kunci edit telah dibuka dengan password admin. Segera kunci kembali setelah selesai mengedit.</p>
                    </div>
                </div>
                <flux:button wire:click="lockAgain" variant="outline" size="sm" icon="lock-closed" class="shrink-0">
                    Kunci Kembali
                </flux:button>
            </div>
        @else
            <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex gap-3 items-start">
                    <flux:icon.lock-closed class="w-5 h-5 text-emerald-600 dark:text-emerald-400 mt-0.5 shrink-0" />
                    <div>
                        <h3 class="text-sm font-semibold text-emerald-800 dark:text-emerald-400">Input Stok Fisik Selesai &amp; Terkunci</h3>
                        <p class="text-sm text-emerald-700 dark:text-emerald-500 mt-0.5">
                            @can('stock_opnames:bypass-lock')
                                Data periode ini sudah dikunci. Klik Buka Kunci Edit dan masukkan password Anda untuk mengubah.
                            @else
                                Data periode ini sudah dikunci. Untuk mengedit, silakan hubungi admin.
                            @endcan
                        </p>
                    </div>
                </div>
                @can('stock_opnames:bypass-lock')
                    <flux:button wire:click="openUnlockModal" variant="outline" size="sm" icon="key" class="shrink-0">
                        Buka Kunci Edit
                    </flux:button>
                @endcan
            </div>
        @endif
    @endif

    <!-- Filter Row -->
    <div class="grid grid-cols-2 lg:flex lg:items-center gap-2.5 bg-zinc-50 dark:bg-zinc-900/60 p-3 rounded-2xl border border-zinc-200 dark:border-white/10">
        <div class="lg:w-44 min-w-0">
            <x-date-picker wire:model.live="month" type="month" variant="ios" :clearable="false" />
        </div>
        <div class="lg:w-52 min-w-0">
            <x-searchable-select wire:model.live="selected_category_id" :options="$this->categories" variant="ios" size="sm" :searchable="false" placeholder="Pilih Kategori..." />
        </div>
    </div>

    @if (!$selected_category_id)
        <div class="py-16 text-center text-sm text-zinc-500 rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5">
            Pilih kategori barang di atas untuk mulai mengisi stok gudang.
        </div>
    @else
        @php
            $items = $this->items;
            $days = $this->days;
            $lastActuals = $this->lastActuals;
        @endphp
        <div
            class="rounded-2xl bg-zinc-50 dark:bg-white/5 border border-zinc-200 dark:border-white/5 overflow-hidden"
            x-data="{
                activeDay: null,
                activeItemId: null,
                activeItemName: '',
                activeItemCode: '',
                activeCellValue: '',
                vpTop: 0,
                vpLeft: 0,
                vpWidth: null,
                keyboardHeight: 0,
                maxMatrixHeight: null,
                _vpHandler: null,
                _winScrollHandler: null,
                _timers: [],
                init() {
                    const updateVp = () => {
                        const vv = window.visualViewport;
                        if (vv) {
                            this.vpTop = Math.max(0, Math.round(vv.offsetTop || 0));
                            this.vpLeft = Math.max(0, Math.round(vv.offsetLeft || 0));
                            this.vpWidth = Math.round(vv.width || window.innerWidth);
                            const diff = window.innerHeight - vv.height;
                            this.keyboardHeight = diff > 100 ? diff : 0;
                            if (this.activeDay !== null && window.innerWidth < 1024 && this.keyboardHeight > 0) {
                                const available = Math.max(150, Math.floor(vv.height - 110));
                                this.maxMatrixHeight = available + 'px';
                            } else {
                                this.maxMatrixHeight = null;
                            }
                        } else {
                            this.vpTop = 0;
                            this.vpLeft = 0;
                            this.vpWidth = window.innerWidth;
                            this.maxMatrixHeight = null;
                        }
                    };
                    this._vpHandler = updateVp;
                    this._winScrollHandler = updateVp;
                    if (window.visualViewport) {
                        window.visualViewport.addEventListener('resize', updateVp);
                        window.visualViewport.addEventListener('scroll', updateVp);
                    }
                    window.addEventListener('scroll', this._winScrollHandler, { passive: true });
                    updateVp();
                },
                destroy() {
                    this._timers.forEach(t => clearTimeout(t));
                    this._timers = [];
                    if (window.visualViewport && this._vpHandler) {
                        window.visualViewport.removeEventListener('resize', this._vpHandler);
                        window.visualViewport.removeEventListener('scroll', this._vpHandler);
                    }
                    if (this._winScrollHandler) {
                        window.removeEventListener('scroll', this._winScrollHandler);
                    }
                },
                onCellFocus(day, itemId, itemName, itemCode, el) {
                    this._timers.forEach(t => clearTimeout(t));
                    this._timers = [];
                    this.activeDay = day;
                    this.activeItemId = itemId;
                    this.activeItemName = itemName;
                    this.activeItemCode = itemCode;
                    this.activeCellValue = el ? (el.value || '') : '';

                    const syncAll = () => {
                        if (this._vpHandler) this._vpHandler();
                        const scroller = this.$refs.matrixScroller;
                        if (scroller && el) {
                            const td = el.closest('td');
                            if (td) {
                                const headerH = scroller.querySelector('thead')?.offsetHeight || 48;
                                const stickyColW = scroller.querySelector('thead th:first-child')?.offsetWidth || 48;
                                const topTarget = td.offsetTop - headerH - 8;
                                const bottomTarget = td.offsetTop + td.offsetHeight - scroller.clientHeight + 48;
                                if (td.offsetTop - headerH < scroller.scrollTop) {
                                    scroller.scrollTop = Math.max(0, topTarget);
                                } else if (td.offsetTop + td.offsetHeight > scroller.scrollTop + scroller.clientHeight - 40) {
                                    scroller.scrollTop = Math.max(0, bottomTarget);
                                }
                                const leftTarget = td.offsetLeft - stickyColW - 8;
                                if (td.offsetLeft - stickyColW < scroller.scrollLeft) {
                                    scroller.scrollLeft = Math.max(0, leftTarget);
                                }
                            }
                        }
                    };

                    this.$nextTick(syncAll);
                    // Catch iOS Safari keyboard slide-up animation & scroll offset shifts
                    [80, 220, 420, 650].forEach(ms => {
                        this._timers.push(setTimeout(syncAll, ms));
                    });
                },
                onCellInput(el) {
                    this.activeCellValue = el ? (el.value || '') : '';
                },
                onCellBlur() {
                    this._timers.forEach(t => clearTimeout(t));
                    this._timers = [];
                    setTimeout(() => {
                        if (!this.$el.contains(document.activeElement)) {
                            this.activeDay = null;
                            this.activeItemId = null;
                            this.activeItemName = '';
                            this.activeItemCode = '';
                            this.activeCellValue = '';
                            this.maxMatrixHeight = null;
                        }
                    }, 150);
                }
            }"
        >
            <div class="bg-zinc-50 dark:bg-zinc-800/80 px-4 sm:px-5 py-3 border-b border-zinc-200 dark:border-white/10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <flux:icon.table-cells class="w-4 h-4 text-zinc-400 shrink-0" />
                    <span class="font-bold text-zinc-800 dark:text-zinc-200 tracking-wide text-sm truncate">
                        {{ $this->categories[$selected_category_id] ?? '' }} — Stok Gudang (Fisik)
                    </span>
                </div>
                <div class="shrink-0">
                    @if ($this->isLocked)
                        <div class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 text-xs font-medium">
                            <flux:icon.lock-closed class="w-3.5 h-3.5" />
                            <span>Terkunci</span>
                        </div>
                    @else
                        <div wire:loading wire:target="matrix,month,selected_category_id" class="flex items-center gap-1.5 text-amber-600 dark:text-amber-400 text-xs font-medium">
                            <flux:icon.arrow-path class="w-3.5 h-3.5 animate-spin" />
                            <span>Menyimpan...</span>
                        </div>
                        <div wire:loading.remove wire:target="matrix,month,selected_category_id" class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 text-xs font-medium">
                            <flux:icon.check-circle class="w-4 h-4" />
                            <span class="hidden sm:inline">Tersimpan otomatis</span>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Bar Info Sel Aktif (teleported ke body & mengikuti visualViewport.offsetTop agar 100% selalu terlihat di iPhone/Safari saat keyboard terbuka) -->
            <template x-teleport="body">
                <div
                    x-show="activeDay !== null"
                    x-cloak
                    :style="{
                        position: 'fixed',
                        top: (vpTop + 8) + 'px',
                        left: (vpLeft + 12) + 'px',
                        width: vpWidth ? (vpWidth - 24) + 'px' : 'calc(100% - 24px)',
                        zIndex: 9999
                    }"
                    class="lg:hidden px-3.5 py-2.5 rounded-2xl bg-zinc-900/95 dark:bg-zinc-800/95 text-white border border-emerald-500/40 shadow-2xl flex items-center justify-between gap-3 pointer-events-none"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="px-2.5 py-1 rounded-xl bg-emerald-500 text-white text-xs font-bold shrink-0 font-mono" x-text="'Tgl ' + activeDay"></span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold leading-tight truncate" x-text="activeItemName"></div>
                            <div class="text-[11px] text-zinc-300 leading-tight truncate" x-text="activeItemCode"></div>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-sm font-bold font-mono text-emerald-300" x-text="activeCellValue !== '' ? activeCellValue : '-'"></div>
                        <div class="text-[9px] uppercase tracking-wider text-zinc-400">Sedang diisi</div>
                    </div>
                </div>
            </template>

            <div
                x-ref="matrixScroller"
                :style="maxMatrixHeight ? { maxHeight: maxMatrixHeight } : {}"
                class="sticky-matrix overflow-auto max-h-[60dvh] lg:max-h-[68vh] overscroll-contain relative"
            >
                <table class="w-full text-xs text-center border-collapse whitespace-nowrap">
                    <thead class="text-[11px] uppercase bg-zinc-100 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300 sticky top-0 z-20 shadow-xs">
                        <tr>
                            <th class="px-3 py-3 font-bold border-b border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-100 dark:bg-zinc-800 w-12">TGL</th>
                            @foreach ($items as $item)
                                <th
                                    :class="activeItemId === {{ $item->id }} ? '!bg-emerald-100 dark:!bg-emerald-500/25 !text-emerald-800 dark:!text-emerald-300' : ''"
                                    class="px-3 py-2.5 font-bold border-b border-r border-zinc-200 dark:border-white/10 min-w-[84px]"
                                >
                                    <div>{{ $item->name }}</div>
                                    <div class="text-[9px] font-normal text-zinc-400 lowercase">({{ $item->code }})</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-200 dark:divide-white/5 font-mono text-[11px]">
                        @foreach ($days as $day)
                            <tr
                                wire:key="op-day-{{ $day }}"
                                :class="activeDay === {{ $day }} ? 'bg-emerald-50/70 dark:bg-emerald-500/[0.08]' : ''"
                                class="hover:bg-zinc-100/50 dark:hover:bg-white/5"
                            >
                                <td
                                    :class="activeDay === {{ $day }} ? '!bg-emerald-100 dark:!bg-emerald-500/25 !text-emerald-800 dark:!text-emerald-300' : ''"
                                    class="px-3 py-1.5 font-bold border-r border-zinc-200 dark:border-white/10 sticky left-0 z-10 bg-zinc-50 dark:bg-zinc-900"
                                >
                                    {{ $day }}
                                </td>
                                @foreach ($items as $item)
                                    @php $cellKey = "{$day}_{$item->id}"; @endphp
                                    <td class="px-1.5 py-1 border-r border-zinc-200 dark:border-white/10">
                                        @if ($this->canEdit)
                                            <input type="number" step="any" min="0" inputmode="decimal"
                                                wire:key="op-cell-{{ $cellKey }}-{{ $month }}"
                                                wire:model.live.blur="matrix.{{ $cellKey }}"
                                                x-on:focus="onCellFocus({{ $day }}, {{ $item->id }}, @js($item->name), @js($item->code), $el)"
                                                x-on:input="onCellInput($el)"
                                                x-on:blur="onCellBlur()"
                                                x-on:keydown.enter.prevent="$el.blur()"
                                                placeholder=""
                                                class="w-full text-center py-1 text-xs font-semibold rounded-lg border border-transparent hover:border-zinc-300 dark:hover:border-zinc-700 focus:border-emerald-500 focus:bg-white dark:focus:bg-zinc-800 bg-transparent text-zinc-900 dark:text-zinc-100" />
                                        @else
                                            <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                                {{ ($matrix[$cellKey] ?? '') !== '' ? formatQuantity($matrix[$cellKey]) : '-' }}
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-zinc-100 dark:bg-zinc-800 font-bold text-[11px] border-t-2 border-zinc-300 dark:border-white/20 sticky bottom-0 z-20">
                        <tr>
                            <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10 sticky left-0 z-30 bg-zinc-200 dark:bg-zinc-700">AKHIR</td>
                            @foreach ($items as $item)
                                <td class="px-2 py-2.5 border-r border-zinc-200 dark:border-white/10">
                                    <span class="text-teal-700 dark:text-teal-400">
                                        {{ ($lastActuals[$item->id] ?? null) !== null ? formatQuantity($lastActuals[$item->id]) : '-' }}
                                    </span>
                                </td>
                            @endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif

    <!-- Modal Konfirmasi Selesai Input Stok Fisik -->
    <flux:modal :closable="false" scroll="body" name="complete-opname-modal" class="md:w-96 !rounded-3xl">
        <div class="space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <flux:icon.lock-closed class="w-5 h-5" />
                </div>
                <div>
                    <flux:heading size="lg">Selesai Input Stok Fisik?</flux:heading>
                    <p class="text-sm text-zinc-500 dark:text-zinc-400 mt-1">
                        Setelah dikunci, data stok nyata/fisik periode <strong>{{ \Carbon\Carbon::parse($month . '-01')->translatedFormat('F Y') }}</strong> tidak bisa diedit lagi kecuali dibuka dengan password admin.
                    </p>
                </div>
            </div>
            <div class="flex flex-col gap-2 pt-2">
                <flux:button wire:click="completeInput" variant="primary" icon="check-circle" class="!rounded-full w-full">
                    Ya, Selesai &amp; Kunci
                </flux:button>
                <flux:modal.close>
                    <flux:button type="button" variant="outline" class="!rounded-full w-full">Batal</flux:button>
                </flux:modal.close>
            </div>
        </div>
    </flux:modal>

    @can('stock_opnames:bypass-lock')
        <flux:modal :closable="false" scroll="body" name="unlock-opname-modal" class="md:w-96 !rounded-3xl">
            <form wire:submit="unlockWithPassword" class="space-y-4">
                <div>
                    <flux:heading size="lg">Buka Kunci Edit</flux:heading>
                    <flux:description>
                        Masukkan password akun Anda untuk mengedit data stok fisik yang sudah dikunci.
                    </flux:description>
                </div>

                <div class="bg-white dark:bg-white/5 rounded-3xl border border-zinc-200 dark:border-white/10 shadow-xs overflow-hidden">
                    <label class="flex items-center px-4 py-1.5 cursor-text" x-data="{ showPw: false }">
                        <span class="text-[15px] font-medium text-zinc-900 dark:text-white w-2/5 shrink-0 py-2">Password</span>
                        <div class="flex-1 flex items-center gap-1.5">
                            <input :type="showPw ? 'text' : 'password'" wire:model="adminPassword" placeholder="Masukkan password..." autocomplete="current-password"
                                class="w-full bg-transparent border-none outline-none focus:ring-0 text-[15px] text-zinc-900 dark:text-white placeholder-zinc-400 px-0 py-2 text-right" />
                            <button type="button" @click.prevent="showPw = !showPw" tabindex="-1"
                                class="text-zinc-400 hover:text-zinc-600 dark:hover:text-zinc-200 p-1 shrink-0 cursor-pointer">
                                <flux:icon.eye x-show="!showPw" class="w-4 h-4" />
                                <flux:icon.eye-slash x-show="showPw" x-cloak class="w-4 h-4" />
                            </button>
                        </div>
                    </label>
                    <x-error-ios name="adminPassword" />
                </div>

                <div class="flex flex-col gap-2">
                    <flux:button type="submit" variant="primary" icon="lock-open" class="!rounded-full w-full">
                        Buka Kunci
                    </flux:button>
                    <flux:modal.close>
                        <flux:button type="button" variant="outline" class="!rounded-full w-full">Batal</flux:button>
                    </flux:modal.close>
                </div>
            </form>
        </flux:modal>
    @endcan
</div>
