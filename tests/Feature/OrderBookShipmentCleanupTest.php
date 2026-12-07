<?php

namespace Tests\Feature;

use App\Livewire\OrderBooks\ManageShipments;
use App\Livewire\OrderBooks\PrintDeliveries;
use App\Livewire\OrderBooks\PrintShipments;
use App\Livewire\OrderBooks\Show as OrderBookShow;
use App\Models\Customer;
use App\Models\CustomerCategory;
use App\Models\Employee;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Market;
use App\Models\Order;
use App\Models\OrderBook;
use App\Models\OrderItem;
use App\Models\ShipmentPlan;
use App\Models\ShipmentPlanItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class OrderBookShipmentCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected OrderBook $orderBook;
    protected Customer $customer1;
    protected Customer $customer2;
    protected Item $itemA;
    protected Item $itemB;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'order_books:read',
            'order_books:manage-shipments',
            'order_books:print-deliveries',
            'orders:create',
            'orders:update',
            'orders:delete',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $this->user = User::factory()->create();
        $this->user->givePermissionTo([
            'order_books:read',
            'order_books:manage-shipments',
            'order_books:print-deliveries',
            'orders:create',
            'orders:update',
            'orders:delete',
        ]);

        $market = Market::create(['name' => 'MKS', 'code' => 'MKS']);
        $employee = Employee::create(['name' => 'Soleh', 'employee_id_number' => 'EMP-001', 'phone_number' => '08123456789', 'position' => 'sales', 'user_id' => $this->user->id]);
        $custCat = CustomerCategory::create(['name' => 'Umum', 'code' => 'UMUM']);
        $this->customer1 = Customer::create(['name' => 'Toko Batal', 'customer_category_id' => $custCat->id, 'market_id' => $market->id]);
        $this->customer2 = Customer::create(['name' => 'Toko Jadi', 'customer_category_id' => $custCat->id, 'market_id' => $market->id]);

        $itemCat = ItemCategory::create(['name' => 'GARAM', 'code' => 'GRM']);
        $this->itemA = Item::create([
            'item_category_id' => $itemCat->id,
            'name' => 'K-20',
            'code' => 'GRM-001',
            'weight' => 800,
            'prices' => ['umum' => 10000],
        ]);
        $this->itemB = Item::create([
            'item_category_id' => $itemCat->id,
            'name' => 'B-32',
            'code' => 'GRM-002',
            'weight' => 1000,
            'prices' => ['umum' => 12000],
        ]);

        $this->orderBook = OrderBook::create([
            'market_id' => $market->id,
            'employee_id' => $employee->id,
            'book_date' => Carbon::today(),
            'status' => 'draft',
        ]);
    }

    public function test_deleting_cancelled_order_removes_its_items_from_pengambilan_barang()
    {
        $order1 = Order::create([
            'order_book_id' => $this->orderBook->id,
            'customer_id' => $this->customer1->id,
            'total_calculated_weight' => 3200,
        ]);
        $oi1 = OrderItem::create([
            'order_id' => $order1->id,
            'item_id' => $this->itemA->id,
            'quantity' => 4,
            'price' => 10000,
            'price_type' => 'umum',
        ]);

        $order2 = Order::create([
            'order_book_id' => $this->orderBook->id,
            'customer_id' => $this->customer2->id,
            'total_calculated_weight' => 2000,
        ]);
        $oi2 = OrderItem::create([
            'order_id' => $order2->id,
            'item_id' => $this->itemB->id,
            'quantity' => 2,
            'price' => 12000,
            'price_type' => 'umum',
        ]);

        // Save ShipmentPlan first (both K-20 and B-32 appear in Daftar Pengambilan Barang)
        Livewire::actingAs($this->user)
            ->test(ManageShipments::class, ['orderBook' => $this->orderBook])
            ->call('save', 'summary');

        Livewire::actingAs($this->user)
            ->test(PrintShipments::class, ['orderBook' => $this->orderBook])
            ->assertSee('K-20')
            ->assertSee('B-32');

        // Customer 1 cancels -> deleteOrder
        Livewire::actingAs($this->user)
            ->test(OrderBookShow::class, ['orderBook' => $this->orderBook])
            ->call('deleteOrder', $order1->id)
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('orders', ['id' => $order1->id]);
        $this->assertDatabaseMissing('order_items', ['id' => $oi1->id]);
        $this->assertDatabaseMissing('shipment_plan_items', ['order_item_id' => $oi1->id]);

        // Pengambilan Barang (PrintShipments) and PrintDeliveries must no longer show K-20
        Livewire::actingAs($this->user)
            ->test(PrintShipments::class, ['orderBook' => $this->orderBook])
            ->assertDontSee('K-20')
            ->assertSee('B-32');

        Livewire::actingAs($this->user)
            ->test(PrintDeliveries::class, ['orderBook' => $this->orderBook])
            ->assertDontSee('K-20')
            ->assertSee('B-32');

        // ManageShipments must prune deleted item and save cleanly
        $manage = Livewire::actingAs($this->user)
            ->test(ManageShipments::class, ['orderBook' => $this->orderBook])
            ->assertDontSee('Toko Batal')
            ->assertSee('Toko Jadi')
            ->call('save', 'summary');

        $this->assertArrayNotHasKey($oi1->id, $manage->get('assignments'));
        $this->assertDatabaseHas('shipment_plan_items', ['order_item_id' => $oi2->id, 'quantity' => 2]);
    }

    public function test_editing_order_to_remove_item_cleans_up_pengambilan_barang()
    {
        $order = Order::create([
            'order_book_id' => $this->orderBook->id,
            'customer_id' => $this->customer1->id,
            'total_calculated_weight' => 4200,
        ]);
        $oiA = OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $this->itemA->id,
            'quantity' => 4,
            'price' => 10000,
            'price_type' => 'umum',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'item_id' => $this->itemB->id,
            'quantity' => 1,
            'price' => 12000,
            'price_type' => 'umum',
        ]);

        Livewire::actingAs($this->user)
            ->test(ManageShipments::class, ['orderBook' => $this->orderBook])
            ->call('save', 'summary');

        // Edit order and remove K-20 (leave only B-32)
        Livewire::actingAs($this->user)
            ->test(OrderBookShow::class, ['orderBook' => $this->orderBook])
            ->call('editOrder', $order->id)
            ->call('removeOrderItem', 0)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('shipment_plan_items', ['order_item_id' => $oiA->id]);

        // Re-save shipment plan & check PrintShipments
        Livewire::actingAs($this->user)
            ->test(ManageShipments::class, ['orderBook' => $this->orderBook])
            ->call('save', 'summary');

        Livewire::actingAs($this->user)
            ->test(PrintShipments::class, ['orderBook' => $this->orderBook])
            ->assertDontSee('K-20')
            ->assertSee('B-32');
    }
}
