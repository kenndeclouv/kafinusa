<?php

use Illuminate\Support\Facades\Route;

use App\Livewire\CustomerCategories\Index as CustomerCategoryIndex;
use App\Livewire\ItemCategories\Index as ItemCategoryIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Permissions\Index as PermissionsIndex;

// Route::view('/', 'welcome')->name('home');
Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

Route::get('/error/{code}', function ($code) {
    return abort($code);
});

Route::view('/offline', 'offline')->name('offline');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', \App\Livewire\Dashboard\Index::class)->name('dashboard');
    
    // Categories
    Route::get('customer-categories', CustomerCategoryIndex::class)->middleware('can:customer_categories:read')->name('customer-categories.index');
    Route::get('item-categories', ItemCategoryIndex::class)->middleware('can:item_categories:read')->name('item-categories.index');
    
    // Markets
    Route::prefix('markets')->name('markets.')->group(function () {
        Route::get('/', \App\Livewire\Markets\Index::class)->middleware('can:markets:read')->name('index');
        Route::get('/{market}', \App\Livewire\Markets\Show::class)->middleware('can:markets:read')->name('show');
    });

    Route::get('/market-targets', \App\Livewire\MarketTargets\Index::class)->middleware('can:markets:read')->name('market-targets.index');

    // Warehouses
    Route::prefix('warehouses')->name('warehouses.')->group(function () {
        Route::get('/', \App\Livewire\Warehouses\Index::class)->middleware('can:warehouses:read')->name('index');
    });

    // Teams
    Route::prefix('teams')->name('teams.')->group(function () {
        Route::get('/', \App\Livewire\Teams\Index::class)->middleware('can:warehouses:read')->name('index');
    });

    // Stock Mutations
    Route::prefix('stock-mutations')->name('stock-mutations.')->group(function () {
        Route::get('/', \App\Livewire\StockMutations\Index::class)->middleware('can:stock_mutations:read')->name('index');
        Route::get('/global', \App\Livewire\StockMutations\Show::class)->middleware('can:stock_mutations:read-global')->name('global');
        Route::get('/global/circulation/print', \App\Livewire\StockMutations\PrintCirculation::class)->middleware('can:stock_mutations:read-global')->name('global.circulation.print');
        Route::get('/{warehouse}', \App\Livewire\StockMutations\Show::class)->middleware('can:stock_mutations:read')->name('show');
        Route::get('/{warehouse}/ledger', \App\Livewire\StockMutations\Ledger::class)->middleware('can:stock_mutations:read')->name('ledger');
        Route::get('/{warehouse}/circulation/print', \App\Livewire\StockMutations\PrintCirculation::class)->middleware('can:stock_mutations:read')->name('circulation.print');
    });

    // Productions
    Route::prefix('productions')->name('productions.')->group(function () {
        Route::get('/', \App\Livewire\Productions\Index::class)->middleware('can:productions:read')->name('index');
        Route::get('/global', \App\Livewire\Productions\GlobalRecap::class)->middleware('can:productions:read')->name('global');
        Route::get('/{warehouse}', \App\Livewire\Productions\Show::class)->middleware('can:productions:read')->name('show');
        Route::get('/{warehouse}/print/{date}/{category}', \App\Livewire\Productions\PrintProduction::class)->middleware('can:productions:read')->name('print');
    });

    // Purchases (Pembelian Harian)
    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::get('/', \App\Livewire\Purchases\Index::class)->middleware('can:stock_mutations:read')->name('index');
        Route::get('/{warehouse}', \App\Livewire\Purchases\Show::class)->middleware('can:stock_mutations:read')->name('show');
    });

    // Stock Opnames (Stok Fisik Harian)
    Route::prefix('stock-opnames')->name('stock-opnames.')->group(function () {
        Route::get('/', \App\Livewire\StockOpnames\Index::class)->middleware('can:stock_mutations:read')->name('index');
        Route::get('/global', \App\Livewire\StockOpnames\GlobalRecap::class)->middleware('can:stock_mutations:read')->name('global');
        Route::get('/{warehouse}', \App\Livewire\StockOpnames\Show::class)->middleware('can:stock_mutations:read')->name('show');
    });

    // Daily Sales (Split gudang barang keluar per pasar)
    Route::prefix('daily-sales')->name('daily-sales.')->group(function () {
        Route::get('/', \App\Livewire\DailySales\Index::class)->middleware('can:daily_sales:read')->name('index');
        Route::get('/global', \App\Livewire\DailySales\GlobalRecap::class)->middleware('can:daily_sales:read')->name('global');
        Route::get('/{warehouse}', \App\Livewire\DailySales\Show::class)->middleware('can:daily_sales:read')->name('show');
    });

    // Produksi Petis
    Route::prefix('petis')->name('petis.')->group(function () {
        Route::get('raw-materials', \App\Livewire\Petis\RawMaterials::class)
            ->middleware('can:petis_raw_materials:read')
            ->name('raw-materials.index');
        Route::get('raw-materials/print', \App\Livewire\Petis\PrintRawMaterials::class)
            ->middleware('can:petis_raw_materials:read')
            ->name('raw-materials.print');

        Route::get('cookings', \App\Livewire\Petis\Cookings::class)
            ->middleware('can:petis_cookings:read')
            ->name('cookings.index');
        Route::get('cookings/print', \App\Livewire\Petis\PrintCookings::class)
            ->middleware('can:petis_cookings:read')
            ->name('cookings.print');
    });

    // Employees & Sales Schedules
    Route::prefix('employees')->name('employees.')->group(function () {
        Route::get('/', \App\Livewire\Employees\Index::class)->middleware('can:employees:read')->name('index');
    });
    
    Route::prefix('sales-schedules')->name('sales-schedules.')->group(function () {
        Route::get('/', \App\Livewire\SalesSchedules\Index::class)->middleware('can:sales_schedules:read')->name('index');
    });

    // Items
    Route::prefix('items')->name('items.')->group(function () {
        Route::get('/', \App\Livewire\Items\Index::class)->middleware('can:items:read')->name('index');
    });

    // Daftar Harga Kompetitor
    Route::prefix('competitor-prices')->name('competitor-prices.')->group(function () {
        Route::get('/', \App\Livewire\CompetitorPrices\Index::class)->middleware('can:competitor_prices:read')->name('index');
    });

    // Absensi Karyawan
    Route::prefix('attendances')->name('attendances.')->group(function () {
        Route::get('/me', \App\Livewire\Attendances\CheckIn::class)->middleware('can:attendances:self')->name('me');
        Route::get('/export-xlsx', [\App\Http\Controllers\AttendanceExportController::class, 'exportXlsx'])->middleware('can:attendances:recap')->name('export-xlsx');
        Route::get('/', \App\Livewire\Attendances\Index::class)->middleware('can:attendances:read')->name('index');
    });

    // Customers
    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', \App\Livewire\Customers\Index::class)->middleware('can:customers:read')->name('index');
    });

    // Transaksi / Order Books
    Route::prefix('order-books')->name('order-books.')->group(function () {
        Route::get('/', \App\Livewire\OrderBooks\Index::class)->middleware('permission:order_books:read|order_books:read-self')->name('index');
        Route::get('{orderBook}', \App\Livewire\OrderBooks\Show::class)->middleware('permission:order_books:read|order_books:read-self')->name('show');
        Route::get('{orderBook}/shipments', \App\Livewire\OrderBooks\ManageShipments::class)->middleware('can:order_books:manage-shipments')->name('shipments');
        Route::get('{orderBook}/shipments/print', \App\Livewire\OrderBooks\PrintShipments::class)->middleware('can:order_books:manage-shipments')->name('shipments.print');
        Route::get('{orderBook}/shipments/notas', \App\Livewire\OrderBooks\PrintNotas::class)->middleware('can:order_books:manage-shipments')->name('shipments.notas');
        Route::get('{orderBook}/shipments/deliveries', \App\Livewire\OrderBooks\PrintDeliveries::class)->middleware('can:order_books:print-deliveries')->name('shipments.deliveries');
        Route::get('{orderBook}/unordered-customers', \App\Livewire\OrderBooks\UnorderedCustomers::class)->middleware('permission:order_books:read|order_books:read-self')->name('unordered-customers');
    });

    // Backups
    Route::prefix('backups')->name('backups.')->group(function () {
        Route::get('/', \App\Livewire\Backups\Index::class)->middleware('can:backups:read')->name('index');
        Route::get('/download/{filename}', [\App\Http\Controllers\BackupController::class, 'download'])->middleware('can:backups:read')->name('download');
        Route::get('/{month}', \App\Livewire\Backups\Show::class)->middleware('can:backups:read')->name('show');
    });

    // Access Control
    Route::prefix('access')->group(function () {
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', UsersIndex::class)->middleware('can:users:read')->name('index');
        });

        Route::prefix('roles')->name('roles.')->group(function () {
            Route::get('/', RolesIndex::class)->middleware('can:roles:read')->name('index');
        });

        Route::get('permissions', PermissionsIndex::class)->middleware('can:permissions:read')->name('permissions.index');

        Route::get('notifications/send', \App\Livewire\Notifications\Index::class)
            ->middleware('can:notifications:send')
            ->name('notifications.index');
    });

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('production-balance', \App\Livewire\Reports\ProductionBalance::class)->middleware('can:reports:daily-production')->name('production-balance');
        Route::get('daily-recap', \App\Livewire\Reports\DailyRecap::class)->middleware('can:reports:daily-recap')->name('daily-recap');
        Route::get('print-daily-recap', \App\Livewire\Reports\PrintDailyRecap::class)->middleware('can:reports:daily-recap')->name('print-daily-recap');
        Route::get('stock-circulation', \App\Livewire\Reports\StockCirculation::class)->middleware('can:reports:stock-circulation')->name('stock-circulation');
        Route::get('print-stock-circulation', \App\Livewire\Reports\PrintStockCirculation::class)->middleware('can:reports:stock-circulation')->name('print-stock-circulation');
        Route::get('daily-production', \App\Livewire\Reports\DailyProduction::class)->middleware('can:reports:daily-production')->name('daily-production');
        Route::get('print-daily-production', \App\Livewire\Reports\PrintDailyProduction::class)->middleware('can:reports:daily-production')->name('print-daily-production');
        Route::get('petis-recap', \App\Livewire\Reports\PetisRecap::class)->middleware('can:reports:petis-recap')->name('petis-recap');
        Route::get('print-petis-recap', \App\Livewire\Petis\PrintCirculation::class)->middleware('can:reports:petis-recap')->name('print-petis-recap');
    });

    // Logs & System Monitor
    Route::prefix('logs')->name('logs.')->group(function () {
        Route::get('/', \App\Livewire\Logs\Index::class)->middleware('can:logs.view')->name('index');
        Route::get('{log}', \App\Livewire\Logs\Show::class)->middleware('can:logs.view')->name('show');
    });

    Route::get('system-monitor', \App\Livewire\SystemMonitor\Index::class)
        ->middleware('can:system_monitor.view')
        ->name('system-monitor.index');
    Route::get('app-reset', \App\Livewire\System\AppReset::class)
        ->middleware('can:app_reset:execute')
        ->name('app-reset.index');
});

require __DIR__.'/settings.php';
