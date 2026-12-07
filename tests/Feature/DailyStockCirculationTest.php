<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\ItemCategory;
use App\Models\Item;
use App\Models\StockMutation;
use App\Models\StockOpname;
use App\Models\WarehouseStock;
use Livewire\Livewire;
use App\Livewire\StockMutations\Show;
use Spatie\Permission\Models\Permission;
use Carbon\Carbon;

class DailyStockCirculationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Warehouse $warehouse;
    protected ItemCategory $category;
    protected Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'stock_mutations:read']);
        Permission::firstOrCreate(['name' => 'stock_mutations:create']);
        Permission::firstOrCreate(['name' => 'stock_mutations:adjustment']);

        $this->user = User::factory()->create();
        $this->user->givePermissionTo(['stock_mutations:read', 'stock_mutations:create', 'stock_mutations:adjustment']);

        $this->warehouse = Warehouse::create(['name' => 'Gudang Pusat']);
        $this->category = ItemCategory::create(['name' => 'TNE', 'code' => 'TNE']);
        $this->item = Item::create([
            'item_category_id' => $this->category->id,
            'name' => '2 Kg',
            'code' => 'TNE-001',
            'weight' => 2000,
        ]);
    }

    public function test_can_render_stock_mutations_show_with_daily_and_monthly_tabs()
    {
        Livewire::actingAs($this->user)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->assertOk()
            ->assertSee('Input Harian')
            ->assertSee('Sirkulasi Bulanan (Excel)')
            ->assertSee('Buku Mutasi');
    }

    public function test_daily_opname_saving_and_discrepancy_calculation()
    {
        $today = Carbon::today()->format('Y-m-d');

        // Record incoming mutation: 100 pcs
        StockMutation::create([
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'type' => 'in',
            'quantity' => 100,
            'mutation_date' => $today,
            'user_id' => $this->user->id,
            'notes' => 'Penerimaan pabrik',
        ]);

        WarehouseStock::create([
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'current_stock' => 100,
            'physical_stock' => 100,
        ]);

        // Checker enters physical count = 95 (discrepancy: -5)
        Livewire::actingAs($this->user)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedDate', $today)
            ->set("dailyOpnames.{$this->item->id}", 95)
            ->set("dailyNotes.{$this->item->id}", 'Selisih 5 ball rusak')
            ->call('saveDailyOpname')
            ->assertHasNoErrors();

        // Verify saved to database stock_opnames
        $opname = StockOpname::where('warehouse_id', $this->warehouse->id)
            ->where('item_id', $this->item->id)
            ->whereDate('date', $today)
            ->first();

        $this->assertNotNull($opname);
        $this->assertEquals(100, (float) $opname->system_stock);
        $this->assertEquals(95, (float) $opname->actual_stock);
        $this->assertEquals(-5, (float) $opname->difference);
        $this->assertEquals('Selisih 5 ball rusak', $opname->notes);

        // Verify physical_stock in WarehouseStock updated
        $this->assertDatabaseHas('warehouse_stocks', [
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'physical_stock' => 95,
        ]);
    }

    public function test_fill_all_with_system_stock_convenience_action()
    {
        $today = Carbon::today()->format('Y-m-d');

        StockMutation::create([
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'type' => 'in',
            'quantity' => 50,
            'mutation_date' => $today,
            'user_id' => $this->user->id,
        ]);

        Livewire::actingAs($this->user)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedDate', $today)
            ->call('fillAllWithSystemStock')
            ->assertSet("dailyOpnames.{$this->item->id}", 50);
    }

    public function test_monthly_circulation_matrix_computation_and_batch_save()
    {
        $month = Carbon::today()->format('Y-m');
        $startOfMonth = Carbon::parse($month . '-01')->format('Y-m-d');

        // Create Day 1 mutation
        StockMutation::create([
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'type' => 'in',
            'quantity' => 200,
            'mutation_date' => $startOfMonth,
            'user_id' => $this->user->id,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->set('activeTab', 'monthly')
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedMonth', $month);

        $matrix = $component->get('monthlyCirculationData');
        $this->assertNotEmpty($matrix);
        $this->assertArrayHasKey('days', $matrix);
        $this->assertArrayHasKey('daily_book', $matrix);

        // Batch save day 1 opname via matrix
        $component->set("matrixOpnames.1_{$this->item->id}", 190)
            ->call('saveMatrixOpnames')
            ->assertHasNoErrors();

        $savedOp = StockOpname::where('warehouse_id', $this->warehouse->id)
            ->where('item_id', $this->item->id)
            ->whereDate('date', $startOfMonth)
            ->first();

        $this->assertNotNull($savedOp);
        $this->assertEquals(190, (float) $savedOp->actual_stock);
        $this->assertEquals(-10, (float) $savedOp->difference);
    }

    public function test_daily_in_and_out_inputs_save_mutations_and_sync_current_stock()
    {
        $today = Carbon::today()->format('Y-m-d');

        WarehouseStock::create([
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'current_stock' => 0,
            'physical_stock' => 0,
        ]);

        // Checker enters 50 in, 15 out, 35 physical opname
        Livewire::actingAs($this->user)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedDate', $today)
            ->set("dailyIn.{$this->item->id}", 50)
            ->set("dailyOut.{$this->item->id}", 15)
            ->set("dailyOpnames.{$this->item->id}", 35)
            ->call('saveDailyOpname')
            ->assertHasNoErrors();

        // Verify mutations created
        $inMutation = StockMutation::where('warehouse_id', $this->warehouse->id)
            ->where('item_id', $this->item->id)
            ->where('type', 'in')
            ->where('transaction_category', 'Input Masuk Harian')
            ->first();
        $this->assertNotNull($inMutation);
        $this->assertEquals(50, $inMutation->quantity);

        $outMutation = StockMutation::where('warehouse_id', $this->warehouse->id)
            ->where('item_id', $this->item->id)
            ->where('type', 'out')
            ->where('transaction_category', 'Input Keluar Harian')
            ->first();
        $this->assertNotNull($outMutation);
        $this->assertEquals(15, $outMutation->quantity);

        // Verify warehouse stock updated (50 - 15 = 35)
        $stock = WarehouseStock::where('warehouse_id', $this->warehouse->id)
            ->where('item_id', $this->item->id)
            ->first();
        $this->assertEquals(35, $stock->current_stock);
        $this->assertEquals(35, $stock->physical_stock);

        // Verify opname record
        $opname = StockOpname::where('warehouse_id', $this->warehouse->id)
            ->where('item_id', $this->item->id)
            ->whereDate('date', $today)
            ->first();
        $this->assertNotNull($opname);
        $this->assertEquals(35, (float) $opname->system_stock);
        $this->assertEquals(35, (float) $opname->actual_stock);
        $this->assertEquals(0, (float) $opname->difference);
    }

    public function test_matrix_in_and_out_inputs_batch_save()
    {
        $month = Carbon::today()->format('Y-m');
        $startOfMonth = Carbon::parse($month . '-01')->format('Y-m-d');

        WarehouseStock::create([
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'current_stock' => 0,
            'physical_stock' => 0,
        ]);

        $component = Livewire::actingAs($this->user)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->set('activeTab', 'monthly')
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedMonth', $month);

        // Batch save day 1 in
        $component->set("matrixInInputs.1_{$this->item->id}", 60)
            ->call('saveMatrixIn')
            ->assertHasNoErrors();

        $inMut = StockMutation::where('warehouse_id', $this->warehouse->id)
            ->where('item_id', $this->item->id)
            ->where('type', 'in')
            ->where('transaction_category', 'Input Masuk Matriks')
            ->first();
        $this->assertNotNull($inMut);
        $this->assertEquals(60, $inMut->quantity);

        // Batch save day 1 out
        $component->set("matrixOutInputs.1_{$this->item->id}", 25)
            ->call('saveMatrixOut')
            ->assertHasNoErrors();

        $outMut = StockMutation::where('warehouse_id', $this->warehouse->id)
            ->where('item_id', $this->item->id)
            ->where('type', 'out')
            ->where('transaction_category', 'Input Keluar Matriks')
            ->first();
        $this->assertNotNull($outMut);
        $this->assertEquals(25, $outMut->quantity);
    }

    public function test_daily_inputs_auto_save_immediately_without_clicking_save_button()
    {
        $today = Carbon::today()->format('Y-m-d');

        // User enters values in the daily table inputs
        $component = Livewire::actingAs($this->user)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedDate', $today);

        // 1. Enter Masuk -> Should auto-persist immediately via updatedDailyIn
        $component->set("dailyIn.{$this->item->id}", 100);

        $this->assertDatabaseHas('stock_mutations', [
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'mutation_date' => $today,
            'type' => 'in',
            'quantity' => 100,
            'transaction_category' => 'Input Masuk Harian',
        ]);

        // 2. Enter Keluar -> Should auto-persist immediately via updatedDailyOut
        $component->set("dailyOut.{$this->item->id}", 20);

        $this->assertDatabaseHas('stock_mutations', [
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'mutation_date' => $today,
            'type' => 'out',
            'quantity' => 20,
            'transaction_category' => 'Input Keluar Harian',
        ]);

        // 3. Enter Stok Nyata -> Should auto-persist immediately via updatedDailyOpnames
        $component->set("dailyOpnames.{$this->item->id}", 100);

        $this->assertDatabaseHas('stock_opnames', [
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'date' => $today,
            'system_stock' => 80,
            'actual_stock' => 100,
            'difference' => 20,
        ]);

        // 4. Simulate browser refresh (mount new component) -> values must remain loaded
        $reloaded = Livewire::actingAs($this->user)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedDate', $today);

        $this->assertEquals(100, $reloaded->get("dailyIn.{$this->item->id}"));
        $this->assertEquals(20, $reloaded->get("dailyOut.{$this->item->id}"));
        $this->assertEquals(100, $reloaded->get("dailyOpnames.{$this->item->id}"));
    }

    public function test_global_warehouse_is_restricted_for_regular_checker_and_accessible_for_kepala_checker()
    {
        Permission::firstOrCreate(['name' => 'stock_mutations:read-global']);
        Permission::firstOrCreate(['name' => 'reports:stock-circulation']);

        $checkerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'checker']);
        $checkerRole->syncPermissions(['stock_mutations:read', 'reports:stock-circulation']);

        $kepalaRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'kepala_checker']);
        $kepalaRole->syncPermissions(['stock_mutations:read', 'stock_mutations:read-global', 'reports:stock-circulation']);

        $regularChecker = User::factory()->create(['warehouse_id' => $this->warehouse->id]);
        $regularChecker->assignRole($checkerRole);

        $kepalaChecker = User::factory()->create();
        $kepalaChecker->assignRole($kepalaRole);

        // Regular checker does NOT see Global card on Index and gets 403 on Global Show
        Livewire::actingAs($regularChecker)
            ->test(\App\Livewire\StockMutations\Index::class)
            ->assertOk()
            ->assertDontSee('Global (Semua Gudang)');

        $this->actingAs($regularChecker)
            ->get(route('stock-mutations.global'))
            ->assertForbidden();

        Livewire::actingAs($regularChecker)
            ->test(Show::class)
            ->assertForbidden();

        // Kepala checker sees Global card and can view Global Show & StockCirculation
        Livewire::actingAs($kepalaChecker)
            ->test(\App\Livewire\StockMutations\Index::class)
            ->assertOk()
            ->assertSee('Global (Semua Gudang)');

        $wh2 = Warehouse::create(['name' => 'Gudang Cabang']);
        $today = Carbon::today()->format('Y-m-d');

        StockMutation::create([
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'type' => 'in',
            'quantity' => 100,
            'mutation_date' => $today,
            'user_id' => $kepalaChecker->id,
        ]);
        StockMutation::create([
            'warehouse_id' => $wh2->id,
            'item_id' => $this->item->id,
            'type' => 'in',
            'quantity' => 50,
            'mutation_date' => $today,
            'user_id' => $kepalaChecker->id,
        ]);
        StockMutation::create([
            'warehouse_id' => $wh2->id,
            'item_id' => $this->item->id,
            'type' => 'out',
            'quantity' => 20,
            'mutation_date' => $today,
            'user_id' => $kepalaChecker->id,
        ]);
        StockOpname::create([
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'date' => $today,
            'system_stock' => 100,
            'actual_stock' => 95,
            'difference' => 5,
            'recorded_by_id' => $kepalaChecker->id,
        ]);
        StockOpname::create([
            'warehouse_id' => $wh2->id,
            'item_id' => $this->item->id,
            'date' => $today,
            'system_stock' => 30,
            'actual_stock' => 30,
            'difference' => 0,
            'recorded_by_id' => $kepalaChecker->id,
        ]);

        $globalShow = Livewire::actingAs($kepalaChecker)
            ->test(Show::class)
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedDate', $today)
            ->assertOk()
            ->assertSee('Global (Semua Gudang)');

        $daily = $globalShow->get('dailyData');
        $row = collect($daily['rows'])->firstWhere('item.id', $this->item->id);
        $this->assertEquals(150, $row['masuk']);
        $this->assertEquals(20, $row['keluar']);
        $this->assertEquals(130, $row['stok_buku']);
        $this->assertEquals(125, $row['stok_nyata']);
        $this->assertEquals(-5, $row['selisih']);

        // Reports\StockCirculation: Global option visible and aggregates for kepala_checker, blocked for regular checker
        $reportComp = Livewire::actingAs($kepalaChecker)
            ->test(\App\Livewire\Reports\StockCirculation::class)
            ->set('item_category_id', $this->category->id)
            ->set('month', Carbon::today()->format('m'))
            ->set('year', Carbon::today()->format('Y'))
            ->set('unit', 'pcs')
            ->set('warehouse_id', 'global')
            ->assertOk()
            ->assertSee('Semua Gudang (Global)');

        $circData = $reportComp->get('circulationData');
        $day = (int) Carbon::today()->format('j');
        $this->assertEquals(150, $circData['daily'][$day]['in'][$this->item->id]['pembelian'] ?? $circData['daily'][$day]['in'][$this->item->id]);
        $this->assertEquals(130, $circData['daily'][$day]['bal'][$this->item->id]);
        $this->assertEquals(125, $circData['daily'][$day]['actual'][$this->item->id]);
        $this->assertEquals(-5, $circData['daily'][$day]['diff'][$this->item->id]);

        Livewire::actingAs($regularChecker)
            ->test(\App\Livewire\Reports\StockCirculation::class, ['warehouse_id' => 'global'])
            ->assertForbidden();
    }

    public function test_daily_opname_confirmation_locks_checker_and_shows_status_in_global()
    {
        Permission::firstOrCreate(['name' => 'stock_mutations:create']);
        Permission::firstOrCreate(['name' => 'stock_mutations:adjustment']);
        Permission::firstOrCreate(['name' => 'stock_mutations:read-global']);

        $checkerRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'checker']);
        $checkerRole->syncPermissions(['stock_mutations:read', 'stock_mutations:create']);

        $kepalaRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'kepala_checker']);
        $kepalaRole->syncPermissions(['stock_mutations:read', 'stock_mutations:read-global', 'stock_mutations:create', 'stock_mutations:adjustment']);

        $checker = User::factory()->create(['warehouse_id' => $this->warehouse->id, 'name' => 'Budi Checker']);
        $checker->assignRole($checkerRole);

        $kepala = User::factory()->create(['name' => 'Kepala Gudang']);
        $kepala->assignRole($kepalaRole);

        $wh2 = Warehouse::create(['name' => 'Gudang Cabang']);
        $today = Carbon::today()->format('Y-m-d');

        // Checker enters count and clicks Selesai Hitung
        $comp = Livewire::actingAs($checker)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedDate', $today)
            ->set("dailyIn.{$this->item->id}", 40)
            ->set("dailyOpnames.{$this->item->id}", 38)
            ->call('confirmDailyCount')
            ->assertHasNoErrors();

        $this->assertTrue($comp->get('isDailyLocked'));
        $this->assertTrue(
            \App\Models\StockOpnameConfirmation::where('warehouse_id', $this->warehouse->id)
                ->where('item_category_id', $this->category->id)
                ->whereDate('date', $today)
                ->where('confirmed_by_id', $checker->id)
                ->exists()
        );

        // Locked checker cannot overwrite dailyIn anymore
        $comp->set("dailyIn.{$this->item->id}", 999);
        $this->assertDatabaseHas('stock_mutations', [
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'mutation_date' => $today,
            'quantity' => 40,
        ]);

        // Global view shows Gudang Pusat as confirmed and Gudang Cabang as Belum Hitung
        $global = Livewire::actingAs($kepala)
            ->test(Show::class)
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedDate', $today)
            ->assertSee('1 / 2 Gudang Selesai')
            ->assertSee('Budi Checker')
            ->assertSee('Belum Hitung');

        $statuses = collect($global->get('globalDailyStatuses'));
        $this->assertTrue($statuses->firstWhere('warehouse.id', $this->warehouse->id)['confirmed']);
        $this->assertFalse($statuses->firstWhere('warehouse.id', $wh2->id)['confirmed']);

        // Kepala Checker can unlock
        Livewire::actingAs($kepala)
            ->test(Show::class, ['warehouse' => $this->warehouse])
            ->set('selectedCategoryId', $this->category->id)
            ->set('selectedDate', $today)
            ->call('unlockDailyCount')
            ->assertHasNoErrors();

        $this->assertFalse(
            \App\Models\StockOpnameConfirmation::where('warehouse_id', $this->warehouse->id)
                ->where('item_category_id', $this->category->id)
                ->whereDate('date', $today)
                ->exists()
        );
    }
}
