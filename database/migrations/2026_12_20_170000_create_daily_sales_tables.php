<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('market_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'item_category_id', 'market_id', 'date'], 'daily_sales_wh_cat_mkt_date_unique');
        });

        Schema::create('daily_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['daily_sale_id', 'item_id'], 'daily_sale_items_sale_item_unique');
        });

        // Daftarkan permission granular untuk modul Penjualan Harian
        if (class_exists(Permission::class)) {
            $perms = [
                'daily_sales:read',
                'daily_sales:create',
                'daily_sales:update',
                'daily_sales:delete',
            ];
            foreach ($perms as $name) {
                Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            }

            if (class_exists(Role::class)) {
                $superadmin = Role::where('name', 'superadmin')->first();
                if ($superadmin) {
                    $superadmin->givePermissionTo($perms);
                }
            }

            if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
                app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_sale_items');
        Schema::dropIfExists('daily_sales');

        if (class_exists(Permission::class)) {
            Permission::whereIn('name', [
                'daily_sales:read',
                'daily_sales:create',
                'daily_sales:update',
                'daily_sales:delete',
            ])->delete();

            if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
                app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            }
        }
    }
};
