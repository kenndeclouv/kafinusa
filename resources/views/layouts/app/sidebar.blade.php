<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800 overflow-x-clip">
    <flux:sidebar sticky collapsible class="bg-zinc-200 border-r border-zinc-300 dark:border-zinc-700 dark:bg-zinc-900 max-lg:hidden">
        <flux:sidebar.header>
            <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate.hover.hover />
            <flux:sidebar.collapse
                class="in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            <div @click="$dispatch('open-command-menu')" class="w-full">
                <flux:sidebar.search placeholder="⌘k" class="mb-2 !py-0 pointer" />
            </div>

            <div class="px-3 mb-1 text-xs font-medium text-zinc-500 dark:text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden"
                bis_skin_checked="1">
                Overview
            </div>

            <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')"
                wire:navigate.hover.hover>
                {{ __('Beranda') }}
            </flux:sidebar.item>

            {{-- <div class="border-t-1 border-zinc-200 dark:border-zinc-700 my-1"></div> --}}

            @canany(['order_books:read', 'order_books:read-self'])
                <flux:sidebar.item icon="book-open" :href="route('order-books.index')"
                    :current="request()->routeIs('order-books.*')" wire:navigate.hover.hover>
                    {{ __('Buku Order') }}
                </flux:sidebar.item>
            @endcanany

            @can('attendances:self')
                <flux:sidebar.item icon="finger-print" :href="route('attendances.me')"
                    :current="request()->routeIs('attendances.me')" wire:navigate.hover.hover>
                    {{ __('Absen Saya') }}
                </flux:sidebar.item>
            @endcan

            @can('attendances:read')
                <flux:sidebar.item icon="clock" :href="route('attendances.index')"
                    :current="request()->routeIs('attendances.index')" wire:navigate.hover.hover>
                    {{ __('Absensi Karyawan') }}
                </flux:sidebar.item>
            @endcan

            @can('sales_schedules:read')
                <flux:sidebar.item icon="calendar-days" :href="route('sales-schedules.index')"
                    :current="request()->routeIs('sales-schedules.*')" wire:navigate.hover.hover>
                    {{ __('Jadwal Mingguan') }}
                </flux:sidebar.item>
            @endcan

            @canany(['stock_mutations:read', 'stock_mutations:read-self', 'productions:read', 'daily_sales:read', 'petis_productions:read', 'petis_cookings:read', 'petis_raw_materials:read'])
                <div class="px-3 mt-2 mb-1 text-xs font-medium text-zinc-500 dark:text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden">
                    Gudang
                </div>
            @endcanany

            @canany(['stock_mutations:read', 'stock_mutations:read-self'])
                <flux:sidebar.item icon="clipboard-document-list" :href="route('stock-mutations.index')"
                    :current="request()->routeIs('stock-mutations.*')" wire:navigate.hover.hover>
                    {{ __('Mutasi Stok') }}
                </flux:sidebar.item>
            @endcanany

            @can('stock_mutations:read')
                <flux:sidebar.item icon="shopping-cart" :href="route('purchases.index')"
                    :current="request()->routeIs('purchases.*')" wire:navigate.hover.hover>
                    {{ __('Pembelian Harian') }}
                </flux:sidebar.item>
            @endcan

            @can('productions:read')
                <flux:sidebar.item icon="wrench-screwdriver" :href="route('productions.index')"
                    :current="request()->routeIs('productions.*')" wire:navigate.hover.hover>
                    {{ __('Produksi Harian') }}
                </flux:sidebar.item>
            @endcan

            @can('daily_sales:read')
                <flux:sidebar.item icon="truck" :href="route('daily-sales.index')"
                    :current="request()->routeIs('daily-sales.*')" wire:navigate.hover.hover>
                    {{ __('Penjualan Harian') }}
                </flux:sidebar.item>
            @endcan

            @can('stock_mutations:read')
                <flux:sidebar.item icon="clipboard-document-check" :href="route('stock-opnames.index')"
                    :current="request()->routeIs('stock-opnames.*')" wire:navigate.hover.hover>
                    {{ __('Stok Gudang') }}
                </flux:sidebar.item>
            @endcan

            @canany(['petis_productions:read', 'petis_cookings:read', 'petis_raw_materials:read'])
                <flux:sidebar.group expandable :expanded="request()->routeIs('petis.*')" icon="fire" :heading="__('Produksi Petis')">
                    @canany(['petis_raw_materials:read', 'petis_productions:read'])
                        <flux:sidebar.item icon="cube" :href="route('petis.raw-materials.index')"
                            :current="request()->routeIs('petis.raw-materials.*')" wire:navigate.hover.hover>
                            {{ __('Bahan Baku') }}
                        </flux:sidebar.item>
                    @endcanany
                    @canany(['petis_cookings:read', 'petis_productions:read'])
                        <flux:sidebar.item icon="fire" :href="route('petis.cookings.index')"
                            :current="request()->routeIs('petis.cookings.*')" wire:navigate.hover.hover>
                            {{ __('Proses Masakan') }}
                        </flux:sidebar.item>
                    @endcanany
                </flux:sidebar.group>
            @endcanany

            <div class="px-3 mt-2 mb-1 text-xs font-medium text-zinc-500 dark:text-zinc-400 in-data-flux-sidebar-collapsed-desktop:hidden"
                bis_skin_checked="1">
                Advanced
            </div>

            @canany(['markets:read', 'customers:read', 'warehouses:read', 'petis_cookers:read', 'employees:read', 'items:read', 'customer_categories:read',
                'item_categories:read'])
                <flux:sidebar.group expandable
                    :expanded="request()->routeIs('markets.*', 'market-targets.*', 'customers.*', 'employees.*', 'items.*', 'customer-categories.*', 'item-categories.*', 'warehouses.*', 'teams.*')"
                    icon="circle-stack" :heading="__('Database')">
                    @can('markets:read')
                        <flux:sidebar.item icon="building-storefront" :href="route('markets.index')"
                            :current="request()->routeIs('markets.*')" wire:navigate.hover.hover>
                            {{ __('Pasar') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="chart-bar" :href="route('market-targets.index')"
                            :current="request()->routeIs('market-targets.*')" wire:navigate.hover.hover>
                            {{ __('Target Pasar') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('customers:read')
                        <flux:sidebar.item icon="user-group" :href="route('customers.index')"
                            :current="request()->routeIs('customers.*')" wire:navigate.hover.hover>
                            {{ __('Pelanggan') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('warehouses:read')
                        <flux:sidebar.item icon="building-office" :href="route('warehouses.index')"
                            :current="request()->routeIs('warehouses.*')" wire:navigate.hover.hover>
                            {{ __('Gudang') }}
                        </flux:sidebar.item>
                    @endcan
                    @canany(['warehouses:read', 'petis_cookers:read'])
                        <flux:sidebar.item icon="user-group" :href="route('teams.index')"
                            :current="request()->routeIs('teams.*')" wire:navigate.hover.hover>
                            {{ __('Master Tim & Koki') }}
                        </flux:sidebar.item>
                    @endcanany
                    @can('employees:read')
                        <flux:sidebar.item icon="identification" :href="route('employees.index')"
                            :current="request()->routeIs('employees.*')" wire:navigate.hover.hover>
                            {{ __('Pegawai') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('items:read')
                        <flux:sidebar.item icon="cube" :href="route('items.index')"
                            :current="request()->routeIs('items.*')" wire:navigate.hover.hover>
                            {{ __('Barang') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('customer_categories:read')
                        <flux:sidebar.item icon="users" :href="route('customer-categories.index')"
                            :current="request()->routeIs('customer-categories.*')" wire:navigate.hover.hover>
                            {{ __('Kategori Pelanggan') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('item_categories:read')
                        <flux:sidebar.item icon="tag" :href="route('item-categories.index')"
                            :current="request()->routeIs('item-categories.*')" wire:navigate.hover.hover>
                            {{ __('Kategori Barang') }}
                        </flux:sidebar.item>
                    @endcan
                </flux:sidebar.group>
            @endcanany

            @canany(['users:read', 'roles:read', 'permissions:read', 'notifications:send'])
                <flux:sidebar.group expandable
                    :expanded="request()->routeIs('users.*', 'roles.*', 'permissions.*', 'notifications.*')"
                    icon="shield-check" :heading="__('Hak Akses')">
                    @can('users:read')
                        <flux:sidebar.item icon="users" :href="route('users.index')"
                            :current="request()->routeIs('users.index')" wire:navigate.hover>
                            {{ __('Pengguna') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('roles:read')
                        <flux:sidebar.item icon="key" :href="route('roles.index')"
                            :current="request()->routeIs('roles.index')" wire:navigate.hover>
                            {{ __('Peran') }}
                        </flux:sidebar.item>
                    @endcan
                    @if (env('ONESIGNAL_APP_ID'))
                        @can('notifications:send')
                            <flux:sidebar.item icon="paper-airplane" :href="route('notifications.index')"
                                :current="request()->routeIs('notifications.index')" wire:navigate.hover>
                                {{ __('Kirim Notifikasi') }}
                            </flux:sidebar.item>
                        @endcan
                    @endif
                </flux:sidebar.group>
            @endcanany

            @canany(['reports:daily-recap', 'reports:stock-circulation', 'reports:daily-production', 'reports:petis-recap', 'petis_productions:read', 'competitor_prices:read'])
                <flux:sidebar.group expandable :expanded="request()->routeIs('reports.*', 'competitor-prices.*')" icon="document-chart-bar"
                    :heading="__('Laporan')">
                    @can('competitor_prices:read')
                        <flux:sidebar.item icon="scale" :href="route('competitor-prices.index')"
                            :current="request()->routeIs('competitor-prices.*')" wire:navigate.hover.hover>
                            {{ __('Harga Kompetitor') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('reports:daily-recap')
                        <flux:sidebar.item icon="document-text" :href="route('reports.daily-recap')"
                            :current="request()->routeIs('reports.daily-recap')" wire:navigate.hover.hover>
                            {{ __('Rekap Penjualan') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('reports:stock-circulation')
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('reports.stock-circulation')"
                            :current="request()->routeIs('reports.stock-circulation')" wire:navigate.hover.hover>
                            {{ __('Sirkulasi Stok') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('reports:daily-production')
                        <flux:sidebar.item icon="clipboard-document-check" :href="route('reports.daily-production')"
                            :current="request()->routeIs('reports.daily-production')" wire:navigate.hover.hover>
                            {{ __('Daftar Produksi') }}
                        </flux:sidebar.item>
                    @endcan
                    @canany(['reports:petis-recap', 'petis_productions:read'])
                        <flux:sidebar.item icon="fire" :href="route('reports.petis-recap')"
                            :current="request()->routeIs('reports.petis-recap')" wire:navigate.hover.hover>
                            {{ __('Rekap Petis') }}
                        </flux:sidebar.item>
                    @endcanany
                </flux:sidebar.group>
            @endcanany

            @canany(['logs.view', 'system_monitor.view', 'backups:read', 'app_reset:execute'])
                <flux:sidebar.group expandable
                    :expanded="request()->routeIs('logs.*') || request()->routeIs('system-monitor.*') || request()->routeIs('backups.*') || request()->routeIs('app-reset.*')"
                    icon="cpu-chip" :heading="__('Sistem / Developer')">
                    @can('backups:read')
                        <flux:sidebar.item icon="archive-box" :href="route('backups.index')"
                            :current="request()->routeIs('backups.*')" wire:navigate.hover.hover>
                            {{ __('Backup & Tutup Buku') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('logs.view')
                        <flux:sidebar.item icon="document-text" :href="route('logs.index')"
                            :current="request()->routeIs('logs.*')" wire:navigate.hover.hover>
                            {{ __('Logs Viewer') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('system_monitor.view')
                        <flux:sidebar.item icon="cpu-chip" :href="route('system-monitor.index')"
                            :current="request()->routeIs('system-monitor.*')" wire:navigate.hover.hover>
                            {{ __('System Monitor') }}
                        </flux:sidebar.item>
                    @endcan
                    @can('app_reset:execute')
                        <flux:sidebar.item icon="arrow-path-rounded-square" :href="route('app-reset.index')"
                            :current="request()->routeIs('app-reset.*')" wire:navigate.hover.hover>
                            {{ __('Reset Aplikasi') }}
                        </flux:sidebar.item>
                    @endcan
                </flux:sidebar.group>
            @endcanany
        </flux:sidebar.nav>

        <flux:sidebar.spacer />

        <flux:dropdown position="top" align="start" class="max-lg:hidden">
            <flux:sidebar.profile :avatar="auth()->user()->avatarUrl()" :initials="auth()->user()->initials()"
                :name="auth()->user()->name" />

            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <flux:avatar :src="auth()->user()->avatarUrl()" :name="auth()->user()->name"
                                :initials="auth()->user()->initials()" />

                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.item x-data x-on:click="$dispatch('open-account-switcher')" icon="arrows-right-left" class="cursor-pointer">
                    {{ __('Ganti Akun') }}
                </flux:menu.item>

                <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate.hover>
                    {{ __('Pengaturan') }}
                </flux:menu.item>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" variant="danger" icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer">
                        {{ __('Keluar') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:sidebar>

    <!-- Mobile Top Header (Search & Profile) -->
    {{-- <div class="sticky top-0 z-40 lg:hidden px-4 pt-3 pb-2 flex items-center gap-3" style="padding-top: calc(0.75rem + env(safe-area-inset-top));">
        
        <!-- Search Bar (Liquid Glass) -->
        <x-liquid-glass blur="16" depth="15" tint="rgba(255, 255, 255, 0.7)" darkTint="rgba(24, 24, 27, 0.7)" class="flex-1 rounded-full shadow-sm dark:shadow-[0_4px_20px_rgb(0,0,0,0.5)] border border-zinc-200/50 dark:border-white/10">
            <button x-data x-on:click="$dispatch('open-command-menu')" class="w-full flex items-center gap-2.5 px-4 py-2.5 active:scale-[0.98] transition-all">
                <flux:icon.magnifying-glass class="w-5 h-5 text-zinc-500 dark:text-zinc-400" />
                <span class="text-sm text-zinc-500 dark:text-zinc-400 font-medium">Cari pesanan, pelanggan...</span>
            </button>
        </x-liquid-glass>
        
        <!-- User Avatar / Notification (Liquid Glass) -->
        <x-liquid-glass blur="16" depth="15" tint="rgba(255, 255, 255, 0.7)" darkTint="rgba(24, 24, 27, 0.7)" class="shrink-0 rounded-full shadow-sm border border-zinc-200/50 dark:border-white/10 p-1">
            <a href="{{ route('profile.edit') }}" wire:navigate.hover class="relative block active:scale-90 transition-transform">
                <flux:avatar :src="auth()->user()->avatarUrl()" :name="auth()->user()->name" :initials="auth()->user()->initials()" class="!w-9 !h-9 border border-zinc-200/50 dark:border-zinc-700/50" />
                <!-- Notification Dot -->
                <span class="absolute top-0 right-0 w-2.5 h-2.5 bg-red-500 border border-white dark:border-zinc-800 rounded-full"></span>
            </a>
        </x-liquid-glass>
        
    </div> --}}

    {{ $slot }}

    <x-mobile-bottom-nav />

    @persist('toast')
        <style>ui-toast-group { pointer-events: none !important; }</style>
        <div class="contents [&>ui-toast-group]:pointer-events-none">
            <flux:toast.group position="top center">
                <flux:toast class="pointer-events-auto" />
            </flux:toast.group>
        </div>
    @endpersist

    @persist('calculator')
        <livewire:calculator />
    @endpersist

    <x-context-menu />

    <livewire:command-menu />

    <livewire:account-switcher />

    @if(config('services.gemini.enabled') && auth()->user()?->can('ai_assistant:use'))
        @persist('ai-assistant')
            <livewire:ai-assistant />
        @endpersist
    @endif

    @fluxScripts

    {{-- Global Loading Overlay (Pure Vanilla JS + @persist — zero Alpine/dialog timing issues) --}}
    @persist('global-loading')
    <div id="global-loading-overlay"
        style="display: none;"
        class="fixed inset-0 z-[9999] flex-col items-center justify-center bg-white/40 dark:bg-black/40 backdrop-blur-[2px]">
        <svg class="animate-spin h-12 w-12 text-zinc-900 dark:text-white mb-4" xmlns="http://www.w3.org/2000/svg"
            fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
            </circle>
            <path class="opacity-75" fill="currentColor"
                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
            </path>
        </svg>
    </div>
    @endpersist

    <script>
        (function () {
            if (window.__globalLoadingBound) return;
            window.__globalLoadingBound = true;

            let requests = 0;
            let watchdog = null;

            const getEl = () => document.getElementById('global-loading-overlay');

            const show = () => {
                requests++;
                clearTimeout(watchdog);
                watchdog = setTimeout(reset, 15000);
                const el = getEl();
                if (el) el.style.display = 'flex';
            };

            const hide = () => {
                if (requests > 0) requests--;
                if (requests === 0) {
                    clearTimeout(watchdog);
                    const el = getEl();
                    if (el) el.style.display = 'none';
                }
            };

            const reset = () => {
                clearTimeout(watchdog);
                requests = 0;
                const el = getEl();
                if (el) el.style.display = 'none';
            };

            document.addEventListener('click', (e) => {
                const link = e.target.closest('a[wire\\:navigate], a[wire\\:navigate\\.hover]');
                if (link && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey && link.target !== '_blank' && link.href.split('#')[0] !== window.location.href.split('#')[0]) {
                    show();
                }
            }, true);

            window.addEventListener('app:loading-start', () => {
                if (requests === 0) show();
            });
            document.addEventListener('livewire:navigating', () => {
                if (requests === 0) show();
            });
            document.addEventListener('livewire:navigate.hoverd', reset);
            document.addEventListener('livewire:navigate.hover-failed', reset);
            window.addEventListener('pageshow', reset);

            const bindLivewireHook = () => {
                if (window.__globalLoadingLwBound || !window.Livewire?.hook) return;
                window.__globalLoadingLwBound = true;
                Livewire.hook('commit', ({ component, commit, succeed, fail }) => {
                    if (component?.name === 'ai-assistant') return;
                    const hasRealCall = commit.calls.some(c => c.method !== '$refresh' && c.method !== '__sync' && c.method !== 'applyVoiceItems' && c.method !== 'autoSaveAssignments');
                    if (hasRealCall) {
                        show();
                        succeed(() => hide());
                        fail(() => hide());
                    }
                });
            };

            if (window.Livewire?.hook) {
                bindLivewireHook();
            } else {
                document.addEventListener('livewire:init', bindLivewireHook);
            }
        })();
    </script>
</body>

</html>
