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
            'open' => 'toggle-mobile-master-data',
            'close' => 'close-mobile-more',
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
            ['label' => 'Keluar', 'action' => 'logout', 'icon' => 'logout', 'destructive' => true],
        ],
    ];

    $navItems[] = [
        'value' => 'more',
        'kind' => 'button',
        'icon' => 'ellipsis-horizontal',
        'label' => 'Lainnya',
        'open' => 'toggle-mobile-more',
        'close' => 'close-mobile-master-data',
        'routes' => [],
    ];

    $navActive = 'more';
    foreach ($navItems as $it) {
        if (!empty($it['routes']) && request()->routeIs(...$it['routes'])) {
            $navActive = $it['value'];
            break;
        }
    }

    $navPayload = [
        'active' => $navActive,
        'logoutUrl' => route('logout'),
        'csrfToken' => csrf_token(),
        'items' => collect($navItems)->map(fn ($it) => collect($it)->except('routes')->all())->values()->all(),
        'databaseGroups' => $databaseGroups,
        'moreGroups' => $moreGroups,
    ];
@endphp

{{-- State terkini --}}
<div id="mobile-nav-state" class="hidden" data-nav-props='@json($navPayload)'></div>

{{-- Official Lightswind Liquid Glass Tab Bar + Upward Liquid Glass Menus --}}
<div class="fixed bottom-0 left-0 right-0 z-[100] lg:hidden px-3 pb-4 pointer-events-none print:hidden"
    style="padding-bottom: calc(1rem + env(safe-area-inset-bottom));">
    <div id="liquid-glass-mobile-nav-root" wire:ignore class="pointer-events-auto w-full flex justify-center relative"></div>
</div>
