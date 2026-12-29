@php
    $navUser = auth()->user();
    $canOrders = (bool) $navUser?->canAny(['order_books:read', 'order_books:read-self']);

    $navItems = [];

    $navItems[] = [
        'value' => 'dashboard',
        'kind' => 'link',
        'href' => route('dashboard'),
        'icon' => 'home',
        'label' => 'Beranda',
        'routes' => ['dashboard'],
    ];

    if ($canOrders) {
        $navItems[] = [
            'value' => 'orders',
            'kind' => 'link',
            'href' => route('order-books.index'),
            'icon' => 'book-open',
            'label' => 'Pesanan',
            'routes' => ['order-books.*'],
        ];
    } elseif ($navUser?->canAny(['stock_mutations:read', 'stock_mutations:read-self'])) {
        $navItems[] = [
            'value' => 'stock',
            'kind' => 'link',
            'href' => route('stock-mutations.index'),
            'icon' => 'clipboard-document-list',
            'label' => 'Stok',
            'routes' => ['stock-mutations.*'],
        ];
    }

    // Database popup menu groups (Pure RBAC)
    $dbItems = [];
    if ($navUser?->can('markets:read')) {
        $dbItems[] = ['label' => 'Pasar', 'href' => route('markets.index'), 'icon' => 'building-storefront'];
        $dbItems[] = ['label' => 'Target Pasar', 'href' => route('market-targets.index'), 'icon' => 'chart-bar'];
    }
    if ($navUser?->can('customers:read')) {
        $dbItems[] = ['label' => 'Pelanggan', 'href' => route('customers.index'), 'icon' => 'user-group'];
    }
    if ($navUser?->can('warehouses:read')) {
        $dbItems[] = ['label' => 'Gudang', 'href' => route('warehouses.index'), 'icon' => 'building-office'];
    }
    if ($navUser?->canAny(['warehouses:read', 'petis_cookers:read'])) {
        $dbItems[] = ['label' => 'Master Tim & Koki', 'href' => route('teams.index'), 'icon' => 'user-group'];
    }
    if ($navUser?->can('employees:read')) {
        $dbItems[] = ['label' => 'Pegawai', 'href' => route('employees.index'), 'icon' => 'identification'];
    }
    if ($navUser?->can('sales_schedules:read')) {
        $dbItems[] = ['label' => 'Jadwal Kunjungan', 'href' => route('sales-schedules.index'), 'icon' => 'calendar-days'];
    }
    if ($navUser?->can('items:read')) {
        $dbItems[] = ['label' => 'Barang', 'href' => route('items.index'), 'icon' => 'cube'];
    }
    if ($navUser?->can('customer_categories:read')) {
        $dbItems[] = ['label' => 'Kategori Pelanggan', 'href' => route('customer-categories.index'), 'icon' => 'users'];
    }
    if ($navUser?->can('item_categories:read')) {
        $dbItems[] = ['label' => 'Kategori Barang', 'href' => route('item-categories.index'), 'icon' => 'tag'];
    }

    $databaseGroups = !empty($dbItems) ? [['heading' => 'Database', 'items' => $dbItems]] : [];

    if (!empty($dbItems)) {
        $navItems[] = [
            'value' => 'database',
            'kind' => 'button',
            'icon' => 'circle-stack',
            'label' => 'Database',
            'routes' => ['markets.*', 'market-targets.*', 'customers.*', 'employees.*', 'items.*', 'customer-categories.*', 'item-categories.*', 'warehouses.*', 'teams.*'],
        ];
    }

    // Lainnya popup menu groups (Pure RBAC, identical grouping to desktop sidebar)
    $moreGroups = [];

    $absenItems = [];
    if ($navUser?->can('attendances:self')) {
        $absenItems[] = ['label' => 'Absen Saya', 'href' => route('attendances.me'), 'icon' => 'finger-print'];
    }
    if ($navUser?->can('attendances:read')) {
        $absenItems[] = ['label' => 'Absensi Karyawan', 'href' => route('attendances.index'), 'icon' => 'clock'];
    }
    if (!empty($absenItems)) {
        $moreGroups[] = ['heading' => 'Absensi', 'items' => $absenItems];
    }

    $gudangItems = [];
    if ($navUser?->canAny(['stock_mutations:read', 'stock_mutations:read-self'])) {
        $gudangItems[] = ['label' => 'Mutasi Stok', 'href' => route('stock-mutations.index'), 'icon' => 'clipboard-document-list'];
    }
    if ($navUser?->can('stock_mutations:read')) {
        $gudangItems[] = ['label' => 'Pembelian Harian', 'href' => route('purchases.index'), 'icon' => 'shopping-cart'];
    }
    if ($navUser?->can('productions:read')) {
        $gudangItems[] = ['label' => 'Produksi Harian', 'href' => route('productions.index'), 'icon' => 'wrench-screwdriver'];
    }
    if ($navUser?->can('daily_sales:read')) {
        $gudangItems[] = ['label' => 'Penjualan Harian', 'href' => route('daily-sales.index'), 'icon' => 'truck'];
    }
    if ($navUser?->can('stock_mutations:read')) {
        $gudangItems[] = ['label' => 'Stok Gudang', 'href' => route('stock-opnames.index'), 'icon' => 'clipboard-document-check'];
    }
    if (!empty($gudangItems)) {
        $moreGroups[] = ['heading' => 'Gudang', 'items' => $gudangItems];
    }

    $petisItems = [];
    if ($navUser?->canAny(['petis_raw_materials:read', 'petis_productions:read'])) {
        $petisItems[] = ['label' => 'Bahan Baku Petis', 'href' => route('petis.raw-materials.index'), 'icon' => 'cube'];
    }
    if ($navUser?->canAny(['petis_cookings:read', 'petis_productions:read'])) {
        $petisItems[] = ['label' => 'Proses Masakan', 'href' => route('petis.cookings.index'), 'icon' => 'fire'];
    }
    if (!empty($petisItems)) {
        $moreGroups[] = ['heading' => 'Produksi Petis', 'items' => $petisItems];
    }

    $laporanItems = [];
    if ($navUser?->can('competitor_prices:read')) {
        $laporanItems[] = ['label' => 'Harga Kompetitor', 'href' => route('competitor-prices.index'), 'icon' => 'scale'];
    }
    if ($navUser?->can('reports:daily-recap')) {
        $laporanItems[] = ['label' => 'Rekap Penjualan', 'href' => route('reports.daily-recap'), 'icon' => 'document-text'];
    }
    if ($navUser?->can('reports:stock-circulation')) {
        $laporanItems[] = ['label' => 'Sirkulasi Stok', 'href' => route('reports.stock-circulation'), 'icon' => 'clipboard-document-list'];
    }
    if ($navUser?->can('reports:daily-production')) {
        $laporanItems[] = ['label' => 'Rekap Produksi', 'href' => route('reports.daily-production'), 'icon' => 'clipboard-document-check'];
    }
    if ($navUser?->canAny(['reports:petis-recap', 'petis_productions:read'])) {
        $laporanItems[] = ['label' => 'Rekap Petis', 'href' => route('reports.petis-recap'), 'icon' => 'fire'];
    }
    if ($navUser?->can('sales_schedules:read')) {
        $laporanItems[] = ['label' => 'Jadwal Mingguan', 'href' => route('sales-schedules.index'), 'icon' => 'calendar-days'];
    }
    if (!empty($laporanItems)) {
        $moreGroups[] = ['heading' => 'Laporan', 'items' => $laporanItems];
    }

    $aksesItems = [];
    if ($navUser?->can('users:read')) {
        $aksesItems[] = ['label' => 'Pengguna', 'href' => route('users.index'), 'icon' => 'users'];
    }
    if ($navUser?->can('roles:read')) {
        $aksesItems[] = ['label' => 'Peran', 'href' => route('roles.index'), 'icon' => 'key'];
    }
    if (env('ONESIGNAL_APP_ID') && $navUser?->can('notifications:send')) {
        $aksesItems[] = ['label' => 'Kirim Notifikasi', 'href' => route('notifications.index'), 'icon' => 'paper-airplane'];
    }
    if (!empty($aksesItems)) {
        $moreGroups[] = ['heading' => 'Hak Akses', 'items' => $aksesItems];
    }

    $sysItems = [];
    if ($navUser?->can('backups:read')) {
        $sysItems[] = ['label' => 'Backup & Tutup Buku', 'href' => route('backups.index'), 'icon' => 'archive-box'];
    }
    if ($navUser?->can('logs.view')) {
        $sysItems[] = ['label' => 'Logs Viewer', 'href' => route('logs.index'), 'icon' => 'document-text'];
    }
    if ($navUser?->can('system_monitor.view')) {
        $sysItems[] = ['label' => 'System Monitor', 'href' => route('system-monitor.index'), 'icon' => 'cpu-chip'];
    }
    if ($navUser?->can('app_reset:execute')) {
        $sysItems[] = ['label' => 'Reset Aplikasi', 'href' => route('app-reset.index'), 'icon' => 'arrow-path-rounded-square', 'destructive' => true];
    }
    if (!empty($sysItems)) {
        $moreGroups[] = ['heading' => 'Sistem / Developer', 'items' => $sysItems];
    }

    $moreGroups[] = [
        'heading' => 'Akun',
        'items' => [
            ['label' => 'Ganti Akun', 'event' => 'open-account-switcher', 'icon' => 'arrows-right-left'],
            ['label' => 'Pengaturan', 'href' => route('profile.edit'), 'icon' => 'cog'],
            ['label' => 'Keluar', 'action' => 'logout', 'icon' => 'arrow-right-start-on-rectangle', 'destructive' => true],
        ],
    ];

    $navItems[] = [
        'value' => 'more',
        'kind' => 'button',
        'icon' => 'ellipsis-horizontal',
        'label' => 'Lainnya',
        'routes' => [],
    ];

    $navActive = 'more';
    foreach ($navItems as $it) {
        if (!empty($it['routes']) && request()->routeIs(...$it['routes'])) {
            $navActive = $it['value'];
            break;
        }
    }

    $jsItems = collect($navItems)->map(fn ($it) => [
        'value' => $it['value'],
        'kind' => $it['kind'],
        'href' => $it['href'] ?? null,
    ])->values()->all();
@endphp

{{-- State aktif terbaru (di luar @persist agar selalu update saat wire:navigate) --}}
<div id="mobile-nav-state" class="hidden" data-active="{{ $navActive }}"></div>

{{-- Persistent Pure Blade + Alpine.js Mobile Tab Bar & Upward Menus --}}
@persist('mobile-bottom-nav')
    <div
        x-data="mobileLiquidNav(@js($navActive), @js($jsItems))"
        x-on:focusin.window="if ($event.target && ['INPUT','TEXTAREA'].includes($event.target.tagName) && !['checkbox','radio','button','submit','reset','file'].includes(($event.target.type || '').toLowerCase())) { $el.classList.add('hidden'); }"
        x-on:focusout.window="setTimeout(() => { const a = document.activeElement; if (!a || !['INPUT','TEXTAREA'].includes(a.tagName) || ['checkbox','radio','button','submit','reset','file'].includes((a.type || '').toLowerCase())) { $el.classList.remove('hidden'); } }, 80);"
        class="fixed bottom-0 left-0 right-0 z-[100] lg:hidden px-3 pb-4 pointer-events-none print:hidden"
        style="padding-bottom: calc(1rem + env(safe-area-inset-bottom));"
    >
        {{-- Chromatic Liquid Glass SVG Displacement Filter (Clear center, bent edges + RGB dispersion) --}}
        <svg width="0" height="0" style="position: absolute" aria-hidden="true">
            <filter id="lg-filter" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
                <feImage x="0" y="0" :width="lensW" :height="lensH" :href="lensMapUri" result="displacementMap" />
                <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="12" xChannelSelector="R" yChannelSelector="G" />
                <feColorMatrix type="matrix" result="displacedR" values="1 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 1 0" />
                <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="11" xChannelSelector="R" yChannelSelector="G" />
                <feColorMatrix type="matrix" result="displacedG" values="0 0 0 0 0  0 1 0 0 0  0 0 0 0 0  0 0 0 1 0" />
                <feDisplacementMap in="SourceGraphic" in2="displacementMap" scale="10" xChannelSelector="R" yChannelSelector="G" />
                <feColorMatrix type="matrix" result="displacedB" values="0 0 0 0 0  0 0 0 0 0  0 0 1 0 0  0 0 0 1 0" />
                <feBlend in="displacedR" in2="displacedG" mode="screen" result="rg" />
                <feBlend in="rg" in2="displacedB" mode="screen" />
            </filter>
        </svg>

        {{-- Backdrop transparan untuk tap-outside tanpa meredupkan layar --}}
        <div
            x-show="openMenu !== null"
            x-cloak
            @click="openMenu = null"
            class="fixed inset-0 z-[90] bg-transparent pointer-events-auto"
        ></div>

        <div class="relative z-[101] w-full flex flex-col items-center">
            {{-- Shared Zero-Height Anchor above Tab Bar so Database & Lainnya never push each other --}}
            <div class="relative w-full h-0 mb-3 pointer-events-none">
                {{-- Upward Sheet Menu: Database --}}
                @if (!empty($databaseGroups))
                    <div class="absolute bottom-0 inset-x-0 flex justify-center pointer-events-none">
                        <div
                            x-show="openMenu === 'database'"
                            x-cloak
                            x-transition:enter="animate-sheet-in"
                            x-transition:leave="animate-sheet-out"
                            class="pointer-events-auto w-[min(340px,calc(100vw-24px))] overflow-hidden rounded-[28px] bg-white/55 dark:bg-zinc-900/55 backdrop-blur-md backdrop-saturate-150 border border-white/60 dark:border-white/[0.16] shadow-[0_20px_56px_rgba(0,0,0,0.18),inset_0_1.5px_0_rgba(255,255,255,0.75)] dark:shadow-[0_20px_56px_rgba(0,0,0,0.65),inset_0_1px_0_rgba(255,255,255,0.2)] select-none"
                        >
                        <div class="max-h-[68dvh] overflow-y-auto overscroll-contain p-2">
                            @foreach ($databaseGroups as $gIdx => $group)
                                @if ($gIdx > 0)
                                    <div class="my-1.5 mx-3 h-px bg-black/[0.08] dark:bg-white/[0.08]"></div>
                                @endif
                                <div class="px-3.5 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                                    {{ $group['heading'] }}
                                </div>
                                <div class="flex flex-col gap-0.5">
                                    @foreach ($group['items'] as $item)
                                        <a
                                            href="{{ $item['href'] }}"
                                            wire:navigate.hover
                                            @click="openMenu = null"
                                            class="w-full flex items-center gap-3.5 px-3.5 py-2.5 rounded-2xl text-left text-[15px] font-medium text-zinc-900 dark:text-white active:bg-black/[0.06] dark:active:bg-white/[0.08] active:scale-[0.96] transition-transform"
                                        >
                                            <span class="text-zinc-600 dark:text-zinc-300 shrink-0">
                                                <flux:icon :icon="$item['icon']" variant="outline" class="w-[19px] h-[19px]" />
                                            </span>
                                            <span class="truncate flex-1">{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            {{-- Upward Sheet Menu: Lainnya --}}
            <div class="absolute bottom-0 inset-x-0 flex justify-center pointer-events-none">
                <div
                    x-show="openMenu === 'more'"
                    x-cloak
                    x-transition:enter="animate-sheet-in"
                    x-transition:leave="animate-sheet-out"
                    class="pointer-events-auto w-[min(340px,calc(100vw-24px))] overflow-hidden rounded-[28px] bg-white/55 dark:bg-zinc-900/55 backdrop-blur-md backdrop-saturate-150 border border-white/60 dark:border-white/[0.16] shadow-[0_20px_56px_rgba(0,0,0,0.18),inset_0_1.5px_0_rgba(255,255,255,0.75)] dark:shadow-[0_20px_56px_rgba(0,0,0,0.65),inset_0_1px_0_rgba(255,255,255,0.2)] select-none"
                >
                    <div class="max-h-[68dvh] overflow-y-auto overscroll-contain p-2">
                        @foreach ($moreGroups as $gIdx => $group)
                            @if ($gIdx > 0)
                                <div class="my-1.5 mx-3 h-px bg-black/[0.08] dark:bg-white/[0.08]"></div>
                            @endif
                            <div class="px-3.5 pt-2 pb-1 text-[11px] font-semibold uppercase tracking-wider text-zinc-400 dark:text-zinc-500">
                                {{ $group['heading'] }}
                            </div>
                            <div class="flex flex-col gap-0.5">
                                @foreach ($group['items'] as $item)
                                    @php $isDestructive = !empty($item['destructive']); @endphp
                                    @if (($item['action'] ?? null) === 'logout')
                                        <form method="POST" action="{{ route('logout') }}" class="w-full">
                                            @csrf
                                            <button
                                                type="submit"
                                                @click="openMenu = null"
                                                class="w-full flex items-center gap-3.5 px-3.5 py-2.5 rounded-2xl text-left text-[15px] font-medium text-rose-600 dark:text-rose-400 active:bg-rose-500/10 active:scale-[0.96] transition-transform cursor-pointer"
                                            >
                                                <span class="text-rose-500 dark:text-rose-400 shrink-0">
                                                    <flux:icon :icon="$item['icon']" variant="outline" class="w-[19px] h-[19px]" />
                                                </span>
                                                <span class="truncate flex-1">{{ $item['label'] }}</span>
                                            </button>
                                        </form>
                                    @elseif (!empty($item['event']))
                                        <button
                                            type="button"
                                            @click="openMenu = null; window.dispatchEvent(new CustomEvent('{{ $item['event'] }}'))"
                                            class="w-full flex items-center gap-3.5 px-3.5 py-2.5 rounded-2xl text-left text-[15px] font-medium text-zinc-900 dark:text-white active:bg-black/[0.06] dark:active:bg-white/[0.08] active:scale-[0.96] transition-transform cursor-pointer"
                                        >
                                            <span class="text-zinc-600 dark:text-zinc-300 shrink-0">
                                                <flux:icon :icon="$item['icon']" variant="outline" class="w-[19px] h-[19px]" />
                                            </span>
                                            <span class="truncate flex-1">{{ $item['label'] }}</span>
                                        </button>
                                    @else
                                        <a
                                            href="{{ $item['href'] }}"
                                            wire:navigate.hover
                                            @click="openMenu = null"
                                            class="w-full flex items-center gap-3.5 px-3.5 py-2.5 rounded-2xl text-left text-[15px] font-medium active:scale-[0.96] transition-transform {{ $isDestructive ? 'text-rose-600 dark:text-rose-400 active:bg-rose-500/10' : 'text-zinc-900 dark:text-white active:bg-black/[0.06] dark:active:bg-white/[0.08]' }}"
                                        >
                                            <span class="shrink-0 {{ $isDestructive ? 'text-rose-500 dark:text-rose-400' : 'text-zinc-600 dark:text-zinc-300' }}">
                                                <flux:icon :icon="$item['icon']" variant="outline" class="w-[19px] h-[19px]" />
                                            </span>
                                            <span class="truncate flex-1">{{ $item['label'] }}</span>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            </div>

            {{-- Floating iOS 26 Tab Bar (Pure Blade + Alpine Spring Physics) --}}
            <div
                x-ref="track"
                @pointerdown="onPointerDown($event)"
                @pointermove="onPointerMove($event)"
                @pointerup="finishPointer($event, false)"
                @pointercancel="finishPointer($event, true)"
                style="width: min({{ count($navItems) * 84 + 8 }}px, calc(100vw - 24px)); height: 62px; touch-action: none; -webkit-tap-highlight-color: transparent; will-change: transform; transition: transform 300ms cubic-bezier(0.22, 1.32, 0.36, 1);"
                class="pointer-events-auto relative flex items-center p-1 rounded-full select-none"
            >
                {{-- Frosted Bar Background sebagai sibling (bukan parent) agar lens tidak kena Backdrop Root hitam --}}
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-0 z-0 rounded-full bg-white/45 dark:bg-zinc-900/45 backdrop-blur-md backdrop-saturate-150 border border-white/60 dark:border-white/[0.16] shadow-[0_8px_32px_rgba(0,0,0,0.12),inset_0_1.5px_0_rgba(255,255,255,0.75),inset_0_-1px_0_rgba(0,0,0,0.05)] dark:shadow-[0_12px_36px_rgba(0,0,0,0.55),inset_0_1px_0_rgba(255,255,255,0.2)]"
                ></div>

                {{-- Active Clear Liquid Glass Lens (0 blur, pure optical refraction + specular reflection) --}}
                <div
                    x-ref="lensWrap"
                    aria-hidden="true"
                    :class="pressed ? 'z-40' : 'z-10'"
                    style="width: calc((100% - 8px) / {{ count($navItems) }}); will-change: transform;"
                    class="pointer-events-none absolute top-1 bottom-1 left-1"
                >
                    <div x-ref="lensJelly" class="w-full h-full" style="will-change: transform;">
                        <div
                            :style="pressed
                                ? 'will-change: transform; transform: scale(1.16, 1.32); transition: transform 340ms cubic-bezier(0.22, 1.38, 0.36, 1); background: rgba(255, 255, 255, 0.08); backdrop-filter: url(#lg-filter) saturate(1.5) brightness(1.1); -webkit-backdrop-filter: saturate(1.8) brightness(1.15) contrast(1.05); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.2), inset 1.5px 1.5px 0 rgba(255, 255, 255, 0.55), inset 0 0 12px rgba(255, 255, 255, 0.2), 0 8px 32px rgba(0, 0, 0, 0.2);'
                                : 'will-change: transform; transform: scale(1, 1); transition: transform 360ms cubic-bezier(0.22, 1.32, 0.36, 1);'"
                            :class="pressed ? '' : 'bg-black/[0.065] dark:bg-white/[0.11] ring-1 ring-inset ring-white/55 dark:ring-white/15'"
                            class="w-full h-full rounded-full"
                        ></div>
                    </div>
                </div>

                {{-- Tab Items (ikon & label tetap stabil) --}}
                @foreach ($navItems as $i => $item)
                    <div
                        role="tab"
                        :aria-selected="litIndex === {{ $i }}"
                        :class="litIndex === {{ $i }} ? 'text-emerald-600 dark:text-emerald-400' : 'text-zinc-600 dark:text-zinc-300'"
                        class="relative z-20 flex-1 h-full flex flex-col items-center justify-center gap-0.5 rounded-full cursor-pointer"
                    >
                        <span class="flex items-center justify-center">
                            <flux:icon :icon="$item['icon']" variant="solid" class="w-[24px] h-[24px]" />
                        </span>
                        <span class="text-[10px] font-semibold leading-tight tracking-[0.01em]">
                            {{ $item['label'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endpersist
