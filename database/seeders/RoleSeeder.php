<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $superadmin = Role::firstOrCreate(['name' => 'superadmin']);
        $superadmin->syncPermissions(Permission::all());

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions([
            'markets:create',
            'markets:read',
            'markets:update',
            'markets:delete',
            'customers:create',
            'customers:read',
            'customers:update',
            'customers:delete',
            'customer_categories:create',
            'customer_categories:read',
            'customer_categories:update',
            'customer_categories:delete',
            'items:create',
            'items:read',
            'items:update',
            'items:delete',
            'item_categories:create',
            'item_categories:read',
            'item_categories:update',
            'item_categories:delete',
            'employees:create',
            'employees:read',
            'employees:update',
            'employees:delete',
            'order_books:create',
            'order_books:read',
            'order_books:update',
            'order_books:delete',
            'sales_schedules:create',
            'sales_schedules:read',
            'sales_schedules:update',
            'sales_schedules:delete',
            'orders:create',
            'orders:read',
            'orders:update',
            'orders:delete',
            'order_items:create',
            'order_items:read',
            'order_items:update',
            'order_items:delete',
            'users:read',
            'users:create',
            'users:update',
            'users:delete',
            'warehouses:read',
            // Petis
            'petis_productions:create',
            'petis_productions:read',
            'petis_productions:update',
            'petis_productions:delete',
            'petis_cookings:create',
            'petis_cookings:read',
            'petis_cookings:update',
            'petis_cookings:delete',
            'petis_raw_materials:create',
            'petis_raw_materials:read',
            'petis_raw_materials:update',
            'petis_raw_materials:delete',
            'petis_cookers:create',
            'petis_cookers:read',
            'petis_cookers:update',
            'petis_cookers:delete',
            'reports:petis-recap',
            'ai_assistant:use',
            // Kompetitor & Harga Kompetitor
            'competitors:create',
            'competitors:read',
            'competitors:update',
            'competitors:delete',
            'competitor_prices:create',
            'competitor_prices:read',
            'competitor_prices:update',
            'competitor_prices:delete',
            // Absensi Karyawan
            'attendances:self',
            'attendances:read',
            'attendances:create',
            'attendances:update',
            'attendances:delete',
            'attendances:recap',
            // Bypass lock & generate (Buku Order, Produksi Harian, Pembelian, Stok Gudang)
            'order_books:generate',
            'order_books:bypass-lock',
            'productions:bypass-lock',
            'purchases:bypass-lock',
            'stock_opnames:bypass-lock',
        ]);

        // Kepala Admin: akses operasional penuh + bypass lock + kelola pengguna + lihat backup,
        // TANPA akses teknis/berbahaya (Reset Aplikasi, Restore/Hapus Backup, Logs, System Monitor, ubah Role/Permission)
        $kepalaAdmin = Role::firstOrCreate(['name' => 'kepala_admin']);
        $devOnlyPermissions = [
            'app_reset:execute',
            'backups:restore',
            'backups:delete',
            'logs.view',
            'system_monitor.view',
            'permissions:create',
            'permissions:update',
            'permissions:delete',
            'roles:create',
            'roles:update',
            'roles:delete',
        ];
        $kepalaAdmin->syncPermissions(
            Permission::whereNotIn('name', $devOnlyPermissions)->get()
        );

        $sales = Role::firstOrCreate(['name' => 'sales']);
        $sales->syncPermissions([
            'markets:read',
            'customers:read',
            'items:read',
            'order_books:read-self',
            'order_books:create',
            'order_books:update',
            'orders:read-self',
            'orders:create',
            'orders:update',
            'orders:delete',
            'order_items:read-self',
            'order_items:create',
            'order_items:update',
            'order_items:delete',
            'attendances:self',
        ]);

        // Checker biasa: hanya bisa akses gudang sendiri (filtering by warehouse_id dilakukan lewat isWarehouseRestricted())
        // Tetap bisa lihat buku order (read-only) tapi tidak bisa membuat/menghapus buku order
        $checker = Role::firstOrCreate(['name' => 'checker']);
        $checker->syncPermissions([
            'order_books:read',
            'orders:read',
            'order_items:read',
            'order_books:manage-shipments',
            'stock_mutations:read',
            'stock_mutations:create',
            'stock_mutations:update',
            'productions:read',
            'productions:create',
            'daily_sales:read',
            'daily_sales:create',
            'reports:daily-recap',
            'reports:stock-circulation',
            'reports:daily-production',
            'warehouses:read',
            'items:read',
            'attendances:self',
        ]);

        // Kepala Checker: hak sama seperti checker + akses GLOBAL semua gudang (stock_mutations:read-global)
        $kepalaChecker = Role::firstOrCreate(['name' => 'kepala_checker']);
        $kepalaChecker->syncPermissions([
            'order_books:read',
            'orders:read',
            'order_items:read',
            'order_books:manage-shipments',
            'order_books:print-deliveries',
            'stock_mutations:read',
            'stock_mutations:read-global',
            'stock_mutations:create',
            'stock_mutations:update',
            'stock_mutations:adjustment',
            'productions:read',
            'productions:create',
            'daily_sales:read',
            'daily_sales:create',
            'reports:daily-recap',
            'reports:stock-circulation',
            'reports:daily-production',
            'reports:petis-recap',
            'warehouses:read',
            'items:read',
            'petis_productions:read',
            'petis_cookings:read',
            'petis_raw_materials:read',
            'attendances:self',
        ]);

        // Role Khusus: Checker Petis (Hanya mengurus modul petis: bahan baku, proses masakan, koki, dan laporannya)
        $checkerPetis = Role::firstOrCreate(['name' => 'checker_petis']);
        $checkerPetis->syncPermissions([
            'petis_productions:read',
            'petis_productions:create',
            'petis_productions:update',
            'petis_productions:delete',
            'petis_cookings:read',
            'petis_cookings:create',
            'petis_cookings:update',
            'petis_cookings:delete',
            'petis_raw_materials:read',
            'petis_raw_materials:create',
            'petis_raw_materials:update',
            'petis_raw_materials:delete',
            'petis_cookers:read',
            'petis_cookers:create',
            'petis_cookers:update',
            'reports:petis-recap',
            'warehouses:read',
            'items:read',
            'attendances:self',
        ]);
    }
}
