<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\ItemCategory;
use App\Models\Item;
use App\Models\Team;
use App\Models\Production;
use Livewire\Livewire;
use App\Livewire\Productions\Show;
use Spatie\Permission\Models\Permission;

class ProductionRawItemTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_can_be_created_without_raw_item_id()
    {
        $user = User::factory()->create();
        $warehouse = Warehouse::create(['name' => 'Gudang Pusat']);
        $category = ItemCategory::create(['name' => 'TNE', 'code' => 'TNE']);

        // Direct model creation with null raw_item_id and 0 raw_quantity
        $production = Production::create([
            'warehouse_id' => $warehouse->id,
            'item_category_id' => $category->id,
            'team_name' => 'Tim E',
            'date' => '2026-10-31',
            'raw_item_id' => null,
            'raw_quantity' => 0,
            'user_id' => $user->id,
            'notes' => '',
        ]);

        $this->assertDatabaseHas('productions', [
            'id' => $production->id,
            'team_name' => 'Tim E',
            'raw_item_id' => null,
        ]);

        // Process mutations without error
        $production->processMutations();
        $this->assertTrue(true);
    }

    public function test_livewire_can_save_production_results_when_raw_item_not_selected()
    {
        Permission::firstOrCreate(['name' => 'productions:create']);
        Permission::firstOrCreate(['name' => 'productions:read']);

        $user = User::factory()->create();
        $user->givePermissionTo(['productions:create', 'productions:read']);
        $this->actingAs($user);

        $warehouse = Warehouse::create(['name' => 'Gudang Pusat']);
        $category = ItemCategory::create(['name' => 'TNE', 'code' => 'TNE']);
        $team = Team::create(['name' => 'Tim E', 'warehouse_id' => $warehouse->id]);
        $itemResult = Item::create([
            'code' => 'TNE-2KG',
            'name' => '2 Kg',
            'item_category_id' => $category->id,
            'unit' => 'pack',
            'weight' => 2000,
        ]);

        Livewire::test(Show::class, ['warehouse' => $warehouse])
            ->set('selected_category_id', $category->id)
            ->set("grid.{$team->id}.results.{$itemResult->id}", 15)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('productions', [
            'warehouse_id' => $warehouse->id,
            'team_name' => 'Tim E',
            'item_category_id' => $category->id,
        ]);

        $this->assertDatabaseHas('production_results', [
            'item_id' => $itemResult->id,
            'quantity' => 15,
        ]);
    }
}
