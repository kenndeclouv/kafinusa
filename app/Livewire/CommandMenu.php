<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Computed;

class CommandMenu extends Component
{
    public $search = '';

    #[Computed]
    public function navigationItems()
    {
        $user = auth()->user();
        
        $items = [
            [
                'label' => 'Beranda',
                'icon' => 'home',
                'route' => 'dashboard',
                'permission' => null,
                'group' => 'Navigasi Utama',
            ],
            [
                'label' => 'Absen Saya',
                'icon' => 'finger-print',
                'route' => 'attendances.me',
                'permission' => 'attendances:self',
                'keywords' => 'absen hadir masuk pulang gps selfie',
                'group' => 'Navigasi Utama',
            ],
            [
                'label' => 'Absensi Karyawan',
                'icon' => 'clock',
                'route' => 'attendances.index',
                'permission' => 'attendances:read',
                'keywords' => 'absensi karyawan rekap harian bulanan excel',
                'group' => 'Navigasi Utama',
            ],
            [
                'label' => 'Harga Kompetitor',
                'icon' => 'scale',
                'route' => 'competitor-prices.index',
                'permission' => 'competitor_prices:read',
                'keywords' => 'kompetitor harga banding selisih pasar',
                'group' => 'Laporan',
            ],
            [
                'label' => 'Buku Order',
                'icon' => 'book-open',
                'route' => 'order-books.index',
                'permission' => ['order_books:read', 'order_books:read-self'],
                'keywords' => 'order pesanan buku',
                'group' => 'Transaksi',
            ],
            [
                'label' => 'Jadwal Mingguan',
                'icon' => 'calendar-days',
                'route' => 'sales-schedules.index',
                'permission' => 'sales_schedules:read',
                'keywords' => 'jadwal kunjungan sales mingguan',
                'group' => 'Transaksi',
            ],
            [
                'label' => 'Mutasi Stok',
                'icon' => 'clipboard-document-list',
                'route' => 'stock-mutations.index',
                'permission' => ['stock_mutations:read', 'stock_mutations:read-self'],
                'keywords' => 'mutasi stok sirkulasi bulanan gudang',
                'group' => 'Gudang',
            ],
            [
                'label' => 'Pembelian Harian',
                'icon' => 'shopping-cart',
                'route' => 'purchases.index',
                'permission' => 'stock_mutations:read',
                'keywords' => 'pembelian barang masuk stok in',
                'group' => 'Gudang',
            ],
            [
                'label' => 'Stok Gudang',
                'icon' => 'clipboard-document-check',
                'route' => 'stock-opnames.index',
                'permission' => 'stock_mutations:read',
                'keywords' => 'opname fisik nyata stok gudang selisih',
                'group' => 'Gudang',
            ],
            [
                'label' => 'Produksi Harian',
                'icon' => 'wrench-screwdriver',
                'route' => 'productions.index',
                'permission' => 'productions:read',
                'keywords' => 'produksi harian hasil',
                'group' => 'Transaksi',
            ],
            [
                'label' => 'Penjualan Harian',
                'icon' => 'truck',
                'route' => 'daily-sales.index',
                'permission' => 'daily_sales:read',
                'keywords' => 'penjualan harian sales',
                'group' => 'Transaksi',
            ],
            [
                'label' => 'Bahan Baku Petis',
                'icon' => 'cube',
                'route' => 'petis.raw-materials.index',
                'permission' => ['petis_raw_materials:read', 'petis_productions:read'],
                'keywords' => 'bahan baku petis stok',
                'group' => 'Produksi Petis',
            ],
            [
                'label' => 'Proses Masakan Petis',
                'icon' => 'fire',
                'route' => 'petis.cookings.index',
                'permission' => ['petis_cookings:read', 'petis_productions:read'],
                'keywords' => 'proses masakan petis koki',
                'group' => 'Produksi Petis',
            ],
            [
                'label' => 'Rekap Penjualan',
                'icon' => 'document-text',
                'route' => 'reports.daily-recap',
                'permission' => 'reports:daily-recap',
                'keywords' => 'laporan rekap penjualan harian bulanan',
                'group' => 'Laporan',
            ],
            [
                'label' => 'Sirkulasi Stok',
                'icon' => 'clipboard-document-list',
                'route' => 'reports.stock-circulation',
                'permission' => 'reports:stock-circulation',
                'keywords' => 'laporan sirkulasi stok bulanan',
                'group' => 'Laporan',
            ],
            [
                'label' => 'Daftar Produksi',
                'icon' => 'clipboard-document-check',
                'route' => 'reports.daily-production',
                'permission' => 'reports:daily-production',
                'keywords' => 'laporan daftar produksi harian',
                'group' => 'Laporan',
            ],
            [
                'label' => 'Min Plus Produksi',
                'icon' => 'scale',
                'route' => 'reports.production-balance',
                'permission' => 'reports:daily-production',
                'keywords' => 'rekap min plus produksi bj bb bahan jadi baku selisih',
                'group' => 'Laporan',
            ],
            [
                'label' => 'Rekap Petis',
                'icon' => 'fire',
                'route' => 'reports.petis-recap',
                'permission' => ['reports:petis-recap', 'petis_productions:read'],
                'keywords' => 'laporan rekap petis',
                'group' => 'Laporan',
            ],
            [
                'label' => 'Pasar',
                'icon' => 'building-storefront',
                'route' => 'markets.index',
                'permission' => 'markets:read',
                'group' => 'Data Master',
            ],
            [
                'label' => 'Target Pasar',
                'icon' => 'chart-bar',
                'route' => 'market-targets.index',
                'permission' => 'markets:read',
                'group' => 'Data Master',
            ],
            [
                'label' => 'Pelanggan',
                'icon' => 'user-group',
                'route' => 'customers.index',
                'permission' => 'customers:read',
                'group' => 'Data Master',
            ],
            [
                'label' => 'Gudang',
                'icon' => 'building-office',
                'route' => 'warehouses.index',
                'permission' => 'warehouses:read',
                'group' => 'Data Master',
            ],
            [
                'label' => 'Master Tim & Koki',
                'icon' => 'users',
                'route' => 'teams.index',
                'permission' => ['warehouses:read', 'petis_cookers:read'],
                'group' => 'Data Master',
            ],
            [
                'label' => 'Pegawai',
                'icon' => 'identification',
                'route' => 'employees.index',
                'permission' => 'employees:read',
                'group' => 'Data Master',
            ],
            [
                'label' => 'Barang',
                'icon' => 'cube',
                'route' => 'items.index',
                'permission' => 'items:read',
                'group' => 'Data Master',
            ],
            [
                'label' => 'Kategori Pelanggan',
                'icon' => 'users',
                'route' => 'customer-categories.index',
                'permission' => 'customer_categories:read',
                'group' => 'Data Master',
            ],
            [
                'label' => 'Kategori Barang',
                'icon' => 'tag',
                'route' => 'item-categories.index',
                'permission' => 'item_categories:read',
                'group' => 'Data Master',
            ],
            [
                'label' => 'Pengguna Sistem',
                'icon' => 'users',
                'route' => 'users.index',
                'permission' => 'users:read',
                'group' => 'Hak Akses',
            ],
            [
                'label' => 'Peran (Role)',
                'icon' => 'key',
                'route' => 'roles.index',
                'permission' => 'roles:read',
                'group' => 'Hak Akses',
            ],
            [
                'label' => 'Kirim Notifikasi',
                'icon' => 'paper-airplane',
                'route' => 'notifications.index',
                'permission' => 'notifications:send',
                'group' => 'Hak Akses',
            ],
            [
                'label' => 'Kalkulator',
                'icon' => 'calculator',
                'route' => null,
                'permission' => null,
                'group' => 'Alat',
            ],
            [
                'label' => 'Pengaturan Profil',
                'icon' => 'cog',
                'route' => 'profile.edit',
                'permission' => null,
                'group' => 'Sistem',
            ],
            [
                'label' => 'Logs Viewer',
                'icon' => 'document-text',
                'route' => 'logs.index',
                'permission' => 'logs.view',
                'group' => 'Sistem / Developer',
            ],
            [
                'label' => 'Backup & Tutup Buku',
                'icon' => 'archive-box',
                'route' => 'backups.index',
                'permission' => 'backups:read',
                'keywords' => 'backup cadangan restore entire app database dump zip sql',
                'group' => 'Sistem / Developer',
            ],
            [
                'label' => 'System Monitor',
                'icon' => 'cpu-chip',
                'route' => 'system-monitor.index',
                'permission' => 'system_monitor.view',
                'group' => 'Sistem / Developer',
            ],
            [
                'label' => 'Reset Aplikasi',
                'icon' => 'arrow-path-rounded-square',
                'route' => 'app-reset.index',
                'role' => 'superadmin',
                'permission' => null,
                'group' => 'Sistem / Developer',
            ],
        ];

        $searchTerm = strtolower($this->search);
        
        return collect($items)->filter(function ($item) use ($user, $searchTerm) {
            if (!empty($item['role'])) {
                if (!$user->hasRole($item['role'])) {
                    return false;
                }
            }

            if (!empty($item['permission'])) {
                $permissions = is_array($item['permission']) ? $item['permission'] : [$item['permission']];
                $allowed = collect($permissions)->contains(fn ($perm) => $user->can($perm));
                if (!$allowed) {
                    return false;
                }
            }

            if (!empty($searchTerm)) {
                $matchLabel = str_contains(strtolower($item['label']), $searchTerm);
                $matchGroup = str_contains(strtolower($item['group']), $searchTerm);
                $matchKeywords = !empty($item['keywords']) && str_contains(strtolower($item['keywords']), $searchTerm);
                return $matchLabel || $matchGroup || $matchKeywords;
            }

            return true;
        })->groupBy('group');
    }

    public function render()
    {
        return view('components.command-menu');
    }
}
