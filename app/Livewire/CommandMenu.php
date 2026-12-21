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
                'label' => 'Buku Order',
                'icon' => 'book-open',
                'route' => 'order-books.index',
                'permission' => ['order_books:read', 'order_books:read-self'],
                'group' => 'Transaksi',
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
                'label' => 'Mutasi Stok',
                'icon' => 'clipboard-document-list',
                'route' => 'stock-mutations.index',
                'permission' => ['stock_mutations:read', 'stock_mutations:read-self'],
                'group' => 'Transaksi',
            ],
            [
                'label' => 'Penjualan Harian',
                'icon' => 'truck',
                'route' => 'daily-sales.index',
                'permission' => 'daily_sales:read',
                'group' => 'Transaksi',
            ],
            [
                'label' => 'Bahan Baku Petis',
                'icon' => 'cube',
                'route' => 'petis.raw-materials.index',
                'permission' => 'petis_raw_materials:read',
                'group' => 'Produksi Petis',
            ],
            [
                'label' => 'Proses Masakan Petis',
                'icon' => 'fire',
                'route' => 'petis.cookings.index',
                'permission' => 'petis_cookings:read',
                'group' => 'Produksi Petis',
            ],
            [
                'label' => 'Rekap Petis',
                'icon' => 'fire',
                'route' => 'reports.petis-recap',
                'permission' => 'reports:petis-recap',
                'group' => 'Laporan',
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
                'label' => 'Jadwal Kunjungan',
                'icon' => 'calendar-days',
                'route' => 'sales-schedules.index',
                'permission' => 'sales_schedules:read',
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
                if (!$user->hasAnyPermission($permissions)) {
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
