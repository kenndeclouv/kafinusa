<div x-data="{ open: false }" @toggle-mobile-more.window="open = !open" @close-mobile-more.window="open = false" x-show="open"
    class="fixed inset-0 z-[60] lg:hidden flex flex-col justify-end" style="display: none;">

    <!-- Backdrop -->
    <div x-show="open" x-transition:enter="transition-opacity ease-out duration-300" x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-in duration-300"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="open = false"
        class="absolute inset-0 bg-black/20 dark:bg-black/40 backdrop-blur-[2px]"></div>

    <!-- Floating Context Menu (iOS Style) -->
    <div x-show="open" x-transition:enter="transition-all ease-[cubic-bezier(0.2,0.8,0.2,1)] duration-[450ms] transform"
        x-transition:enter-start="translate-y-[120%] opacity-0"
        x-transition:enter-end="translate-y-0 scale-100 opacity-100"
        x-transition:leave="transition-all ease-[cubic-bezier(0.2,0.8,0.2,1)] duration-[320ms] transform"
        x-transition:leave-start="translate-y-0 scale-100 opacity-100"
        x-transition:leave-end="translate-y-[120%] opacity-0"
        class="relative w-[calc(100%-2rem)] mx-auto mb-24 flex flex-col"
        style="padding-bottom: env(safe-area-inset-bottom);">

        <x-liquid-glass tint="rgba(255, 255, 255, 0.7)" darkTint="rgba(28, 28, 30, 0.7)"
            class="w-full rounded-[1.5rem] shadow-2xl flex flex-col overflow-hidden border border-white/40 dark:border-white/10">

            <!-- Items Vertical List -->
            <div class="flex flex-col w-full max-h-[80vh] overflow-y-auto overscroll-contain">

                <!-- Absensi & Jadwal -->
                @canany(['attendances:self', 'attendances:read'])
                    <div class="px-5 py-2 bg-zinc-100/50 dark:bg-zinc-800/50 border-b border-black/5 dark:border-white/5">
                        <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Absensi</span>
                    </div>
                @endcanany

                @can('attendances:self')
                    <a href="{{ route('attendances.me') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.finger-print class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Absen Saya</span>
                    </a>
                @endcan

                @can('attendances:read')
                    <a href="{{ route('attendances.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.clock class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Absensi Karyawan</span>
                    </a>
                @endcan

                <!-- Gudang -->
                @canany(['stock_mutations:read', 'stock_mutations:read-self', 'productions:read', 'daily_sales:read'])
                    <div class="px-5 py-2 mt-2 bg-zinc-100/50 dark:bg-zinc-800/50 border-y border-black/5 dark:border-white/5">
                        <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Gudang</span>
                    </div>
                @endcanany

                @canany(['stock_mutations:read', 'stock_mutations:read-self'])
                    <a href="{{ route('stock-mutations.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.clipboard-document-list class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Mutasi Stok</span>
                    </a>
                @endcanany

                @can('stock_mutations:read')
                    <a href="{{ route('purchases.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.shopping-cart class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Pembelian Harian</span>
                    </a>
                @endcan

                @can('productions:read')
                    <a href="{{ route('productions.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.wrench-screwdriver class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Produksi Harian</span>
                    </a>
                @endcan

                @can('daily_sales:read')
                    <a href="{{ route('daily-sales.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.truck class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Penjualan Harian</span>
                    </a>
                @endcan

                @can('stock_mutations:read')
                    <a href="{{ route('stock-opnames.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.clipboard-document-check class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Stok Gudang</span>
                    </a>
                @endcan

                @canany(['petis_cookings:read', 'petis_raw_materials:read', 'petis_productions:read'])
                    <div class="px-5 py-2 mt-2 bg-zinc-100/50 dark:bg-zinc-800/50 border-y border-black/5 dark:border-white/5">
                        <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Produksi Petis</span>
                    </div>

                    @canany(['petis_raw_materials:read', 'petis_productions:read'])
                        <a href="{{ route('petis.raw-materials.index') }}" wire:navigate
                            class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                            <flux:icon.cube class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                            <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Bahan Baku Petis</span>
                        </a>
                    @endcanany

                    @canany(['petis_cookings:read', 'petis_productions:read'])
                        <a href="{{ route('petis.cookings.index') }}" wire:navigate
                            class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                            <flux:icon.fire class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                            <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Proses Masakan</span>
                        </a>
                    @endcanany
                @endcanany

                <!-- Laporan -->
                @canany(['reports:daily-recap', 'reports:stock-circulation', 'reports:daily-production', 'reports:petis-recap', 'competitor_prices:read'])
                    <div class="px-5 py-2 mt-2 bg-zinc-100/50 dark:bg-zinc-800/50 border-y border-black/5 dark:border-white/5">
                        <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Laporan</span>
                    </div>
                @endcanany

                @can('competitor_prices:read')
                    <a href="{{ route('competitor-prices.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.scale class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Harga Kompetitor</span>
                    </a>
                @endcan

                @can('reports:daily-recap')
                    <a href="{{ route('reports.daily-recap') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.document-text class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Rekap Penjualan</span>
                    </a>
                @endcan

                @can('reports:stock-circulation')
                    <a href="{{ route('reports.stock-circulation') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.clipboard-document-list class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Sirkulasi Stok</span>
                    </a>
                @endcan

                @can('reports:daily-production')
                    <a href="{{ route('reports.daily-production') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.clipboard-document-check class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Rekap Produksi</span>
                    </a>
                @endcan

                @canany(['reports:petis-recap', 'petis_productions:read'])
                    <a href="{{ route('reports.petis-recap') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.fire class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Rekap Petis</span>
                    </a>
                @endcanany

                @can('sales_schedules:read')
                    <a href="{{ route('sales-schedules.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.calendar-days class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Jadwal Mingguan</span>
                    </a>
                @endcan

                <!-- Hak Akses -->
                @canany(['users:read', 'roles:read', 'notifications:send'])
                    <div class="px-5 py-2 mt-2 bg-zinc-100/50 dark:bg-zinc-800/50 border-y border-black/5 dark:border-white/5">
                        <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Hak Akses</span>
                    </div>
                @endcanany

                @can('users:read')
                    <a href="{{ route('users.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.users class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Pengguna</span>
                    </a>
                @endcan

                @can('roles:read')
                    <a href="{{ route('roles.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.key class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Peran</span>
                    </a>
                @endcan

                @if (env('ONESIGNAL_APP_ID'))
                    @can('notifications:send')
                        <a href="{{ route('notifications.index') }}" wire:navigate
                            class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                            <flux:icon.paper-airplane class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                            <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Kirim Notifikasi</span>
                        </a>
                    @endcan
                @endif

                <!-- Sistem / Developer -->
                @canany(['backups:read', 'logs.view', 'system_monitor.view', 'app_reset:execute'])
                    <div class="px-5 py-2 mt-2 bg-zinc-100/50 dark:bg-zinc-800/50 border-y border-black/5 dark:border-white/5">
                        <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Sistem / Developer</span>
                    </div>
                @endcanany

                @can('backups:read')
                    <a href="{{ route('backups.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.archive-box class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Backup & Tutup Buku</span>
                    </a>
                @endcan

                @can('logs.view')
                    <a href="{{ route('logs.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.document-text class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Logs Viewer</span>
                    </a>
                @endcan

                @can('system_monitor.view')
                    <a href="{{ route('system-monitor.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.cpu-chip class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                        <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">System Monitor</span>
                    </a>
                @endcan

                @can('app_reset:execute')
                    <a href="{{ route('app-reset.index') }}" wire:navigate
                        class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                        <flux:icon.arrow-path-rounded-square class="w-5 h-5 text-red-600 dark:text-red-400 mr-4" />
                        <span class="text-[17px] font-normal text-red-600 dark:text-red-400 flex-1">Reset Aplikasi</span>
                    </a>
                @endcan

                <!-- Akun -->
                <div class="px-5 py-2 mt-2 bg-zinc-100/50 dark:bg-zinc-800/50 border-y border-black/5 dark:border-white/5">
                    <span class="text-xs font-semibold text-zinc-500 uppercase tracking-wider">Akun</span>
                </div>

                <button type="button" x-data x-on:click="open = false; $dispatch('open-account-switcher')"
                    class="w-full flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5 cursor-pointer">
                    <flux:icon.arrows-right-left class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                    <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1 text-left">Ganti Akun</span>
                </button>

                <!-- Profil & Logout -->
                <a href="{{ route('profile.edit') }}" wire:navigate
                    class="flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors border-b border-black/5 dark:border-white/5">
                    <flux:icon.cog class="w-5 h-5 text-zinc-700 dark:text-zinc-300 mr-4" />
                    <span class="text-[17px] font-normal text-zinc-900 dark:text-white flex-1">Pengaturan</span>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <button type="submit"
                        class="w-full flex items-center px-5 py-3.5 active:bg-black/5 dark:active:bg-white/5 transition-colors text-red-600 dark:text-red-400">
                        <flux:icon.arrow-right-start-on-rectangle class="w-5 h-5 mr-4" />
                        <span class="text-[17px] font-normal flex-1 text-left">Keluar</span>
                    </button>
                </form>

            </div>
        </x-liquid-glass>
    </div>
</div>
