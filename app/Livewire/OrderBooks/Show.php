<?php

namespace App\Livewire\OrderBooks;

use App\Models\OrderBook;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Customer;
use App\Models\Item;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

class Show extends Component
{
    use WithPagination;

    public OrderBook $orderBook;

    public $editingOrderId = null;
    public $customer_id;
    
    // Array to hold the dynamic order items: [['item_id' => '', 'quantity' => null]]
    public $orderItems = [];

    // Admin password unlock setelah status Selesai Order
    public string $adminPassword = '';

    public function mount(OrderBook $orderBook)
    {
        abort_unless(auth()->user() && auth()->user()->hasAnyPermission(['order_books:read', 'order_books:read-self']), 403, 'Unauthorized.');
        
        if (auth()->user()->can('order_books:read-self') && !auth()->user()->can('order_books:read')) {
            abort_if($orderBook->employee_id !== (auth()->user()->employee->id ?? 0), 403, 'Anda tidak memiliki akses ke buku order ini.');
        }

        $this->orderBook = $orderBook;
    }

    #[Computed]
    public function customers()
    {
        $existingCustomerIds = Order::where('order_book_id', $this->orderBook->id)
            ->when($this->editingOrderId, function ($query) {
                $query->where('id', '!=', $this->editingOrderId);
            })
            ->pluck('customer_id');

        return Customer::where('market_id', $this->orderBook->market_id)
            ->where('status', true)
            ->whereNotIn('id', $existingCustomerIds)
            ->get();
    }

    #[Computed]
    public function customerOptions()
    {
        return $this->customers->mapWithKeys(function ($c) {
            return [$c->id => $c->name . ($c->has_debt ? ' (ADA HUTANG)' : '')];
        })->toArray();
    }

    #[Computed]
    public function editingCustomerOptions()
    {
        if (!$this->editingOrderId || !$this->customer_id) return [];
        $c = Customer::find($this->customer_id);
        if (!$c) return [];
        return [$c->id => $c->name . ($c->has_debt ? ' (ADA HUTANG)' : '')];
    }

    #[Computed]
    public function items()
    {
        return Item::with('category')->saleable()->get();
    }

    #[Computed]
    public function orders()
    {
        return Order::where('order_book_id', $this->orderBook->id)
            ->with(['customer', 'orderItems.item'])
            ->latest()
            ->paginate(10);
    }

    #[Computed]
    public function summary()
    {
        $cacheKey = 'order_book_summary_' . $this->orderBook->id . '_' . $this->orderBook->updated_at->timestamp;

        return \Illuminate\Support\Facades\Cache::rememberForever($cacheKey, function () {
            $orders = Order::where('order_book_id', $this->orderBook->id)
                ->with('orderItems.item')
                ->get();
                
            $totalWeight = $orders->sum('total_calculated_weight');
            
            $itemSummary = [];
            $totalItemsCount = 0;
            $totalEstimatedPrice = 0;
            
            foreach ($orders as $order) {
                foreach ($order->orderItems as $orderItem) {
                    if (!$orderItem->item) continue;
                    $priceTypeKey = $orderItem->price_type ?? 'umum';
                    $itemPrice = ($orderItem->price > 0)
                        ? (float) $orderItem->price
                        : data_get($orderItem->item, "prices.{$priceTypeKey}", 0);
                    if ($itemPrice == 0) {
                        $itemPrice = data_get($orderItem->item, 'prices.umum', 0);
                    }
                    
                    $totalEstimatedPrice += $itemPrice * $orderItem->quantity;
                    $itemId = $orderItem->item_id;
                    if (!isset($itemSummary[$itemId])) {
                        $itemSummary[$itemId] = [
                            'name' => $orderItem->item->name,
                            'quantity' => 0,
                        ];
                    }
                    $itemSummary[$itemId]['quantity'] += $orderItem->quantity;
                    $totalItemsCount += $orderItem->quantity;
                }
            }
            
            usort($itemSummary, function($a, $b) {
                return strcmp($a['name'], $b['name']);
            });

            return [
                'totalWeight' => $totalWeight,
                'items' => $itemSummary,
                'totalItemsCount' => $totalItemsCount,
                'totalEstimatedPrice' => $totalEstimatedPrice,
            ];
        });
    }

    #[Computed]
    public function isAdminUnlocked(): bool
    {
        return (bool) session("unlocked_order_books.{$this->orderBook->id}", false);
    }

    #[Computed]
    public function isLocked(): bool
    {
        // Bulan yang sudah ditutup / backup
        if (\App\Models\MonthlyBackup::isLocked($this->orderBook->book_date)) {
            return !auth()->user()?->can('order_books:bypass-lock');
        }

        // Sesudah klik Selesai Order: wajib buka kunci dengan password admin (order_books:bypass-lock)
        if ($this->orderBook->status !== 'draft') {
            return !$this->isAdminUnlocked;
        }

        return false;
    }

    public function openUnlockModal(): void
    {
        Gate::authorize('order_books:bypass-lock');

        $this->adminPassword = '';
        $this->resetValidation('adminPassword');
        $this->modal('unlock-order-book-modal')->show();
    }

    public function unlockWithPassword(): void
    {
        Gate::authorize('order_books:bypass-lock');

        $this->validate([
            'adminPassword' => 'required|string',
        ], [
            'adminPassword.required' => 'Password wajib diisi.',
        ]);

        $currentUser = auth()->user();
        if (!$currentUser || !Hash::check($this->adminPassword, $currentUser->password)) {
            $this->addError('adminPassword', 'Password salah.');
            return;
        }

        session(["unlocked_order_books.{$this->orderBook->id}" => true]);
        $this->adminPassword = '';
        $this->modal('unlock-order-book-modal')->close();
        unset($this->isAdminUnlocked, $this->isLocked);

        Flux::toast(
            heading: 'Kunci Edit Dibuka',
            text: 'Mode edit admin aktif untuk buku order ini. Jangan lupa kunci kembali setelah selesai.',
            variant: 'success'
        );
    }

    public function lockAgain(): void
    {
        Gate::authorize('order_books:bypass-lock');

        session()->forget("unlocked_order_books.{$this->orderBook->id}");
        unset($this->isAdminUnlocked, $this->isLocked);

        Flux::toast(
            heading: 'Dikunci Kembali',
            text: 'Buku order kembali dikunci (mode lihat & cetak).',
            variant: 'success'
        );
    }

    public function openCreateModal()
    {
        if ($this->isLocked) {
            $msg = $this->orderBook->status !== 'draft'
                ? 'Buku Order sudah selesai/dikunci dan tidak dapat diubah lagi.'
                : 'Buku Order bulan ini sudah ditutup.';
            Flux::toast(heading: 'Terkunci', text: $msg, variant: 'danger');
            return;
        }

        $this->resetValidation();
        $this->editingOrderId = null;
        $this->customer_id = null;
        $this->orderItems = [
            ['item_id' => '', 'quantity' => null, 'price_type' => 'umum']
        ];
        $this->modal('create-order-modal')->show();
    }

    public function editOrder($id)
    {
        if ($this->isLocked) {
            $msg = $this->orderBook->status !== 'draft'
                ? 'Buku Order sudah selesai/dikunci dan tidak dapat diubah lagi.'
                : 'Buku Order bulan ini sudah ditutup.';
            Flux::toast(heading: 'Terkunci', text: $msg, variant: 'danger');
            return;
        }

        $this->resetValidation();
        $order = Order::with('orderItems')->findOrFail($id);
        
        $this->editingOrderId = $order->id;
        $this->customer_id = $order->customer_id;
        
        $this->orderItems = $order->orderItems->map(function ($orderItem) {
            return [
                'item_id' => $orderItem->item_id,
                'quantity' => $orderItem->quantity,
                'price_type' => $orderItem->price_type ?? 'umum',
            ];
        })->toArray();
        
        $this->modal('create-order-modal')->show();
    }

    public function addOrderItem()
    {
        $this->orderItems[] = ['item_id' => '', 'quantity' => null, 'price_type' => 'umum'];
    }

    public function removeOrderItem($index)
    {
        unset($this->orderItems[$index]);
        $this->orderItems = array_values($this->orderItems); // Re-index array
    }

    #[Computed]
    public function voiceCatalog(): array
    {
        $items = $this->items->map(function ($i) {
            $aliases = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) ($i->voice_aliases ?? ''))
            )));
            $categoryAliases = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) ($i->category?->voice_aliases ?? ''))
            )));

            return [
                'id' => (int) $i->id,
                'label' => ($i->category?->name ?? 'Lain-lain') . ' ' . $i->name,
                'name' => (string) $i->name,
                'category' => (string) ($i->category?->name ?? ''),
                'code' => (string) ($i->code ?? ''),
                'aliases' => $aliases,
                'category_aliases' => $categoryAliases,
            ];
        })->values()->all();

        $customers = $this->customers->map(fn ($c) => [
            'id' => (int) $c->id,
            'name' => (string) $c->name,
        ])->values()->all();

        return [
            'items' => $items,
            'customers' => $customers,
        ];
    }

    public function applyVoiceItems(array $matched, ?int $customerId = null, bool $replaceQty = false): void
    {
        if (!config('services.voice_order.enabled')) {
            return;
        }

        if ($this->isLocked) {
            return;
        }

        $validItemIds = $this->items->pluck('id')->map(fn ($id) => (int) $id)->flip();

        if (!$this->editingOrderId && $customerId) {
            $validCustomer = $this->customers->firstWhere('id', $customerId);
            if ($validCustomer) {
                $this->customer_id = (int) $validCustomer->id;
            }
        }

        // Buang baris kosong bawaan sebelum menempel hasil suara
        $current = array_values(array_filter(
            $this->orderItems,
            fn ($row) => !empty($row['item_id'])
        ));

        foreach ($matched as $entry) {
            $itemId = (int) ($entry['item_id'] ?? 0);
            $qty = max(1, (int) ($entry['quantity'] ?? 1));
            if (!$itemId || !$validItemIds->has($itemId)) {
                continue;
            }

            $existingIdx = null;
            foreach ($current as $idx => $row) {
                if ((int) ($row['item_id'] ?? 0) === $itemId) {
                    $existingIdx = $idx;
                    break;
                }
            }

            if ($existingIdx !== null) {
                $current[$existingIdx]['quantity'] = $replaceQty
                    ? $qty
                    : (((int) ($current[$existingIdx]['quantity'] ?? 0)) + $qty);
            } else {
                $current[] = [
                    'item_id' => $itemId,
                    'quantity' => $qty,
                    'price_type' => 'umum',
                ];
            }
        }

        $this->orderItems = !empty($current)
            ? $current
            : [['item_id' => '', 'quantity' => null, 'price_type' => 'umum']];
    }

    public function rules()
    {
        return [
            'customer_id' => 'required|exists:customers,id',
            'orderItems' => 'required|array|min:1',
            'orderItems.*.item_id' => 'required|exists:items,id',
            'orderItems.*.quantity' => 'required|integer|min:1',
            'orderItems.*.price_type' => 'required|string',
        ];
    }

    public function messages()
    {
        return [
            'orderItems.*.item_id.required' => 'Barang harus dipilih.',
            'orderItems.*.quantity.required' => 'Jumlah harus diisi.',
            'orderItems.*.quantity.min' => 'Jumlah minimal 1.',
            'orderItems.*.price_type.required' => 'Tipe harga harus dipilih.',
            'orderItems.*.price_type.in' => 'Tipe harga tidak valid.',
        ];
    }

    public function save()
    {
        if ($this->isLocked) {
            $msg = $this->orderBook->status !== 'draft'
                ? 'Buku Order sudah selesai/dikunci dan tidak dapat diubah lagi.'
                : 'Buku Order bulan ini sudah ditutup.';
            Flux::toast(heading: 'Terkunci', text: $msg, variant: 'danger');
            return;
        }

        $this->validate();

        $blockedReason = null;

        DB::transaction(function () use (&$blockedReason) {
            // Retrieve all selected items to calculate weight
            $itemIds = collect($this->orderItems)->pluck('item_id')->toArray();
            $itemsFromDb = Item::whereIn('id', $itemIds)->get()->keyBy('id');

            $totalWeight = 0;
            foreach ($this->orderItems as $itemData) {
                $dbItem = $itemsFromDb->get($itemData['item_id']);
                if ($dbItem) {
                    $totalWeight += $dbItem->weight * $itemData['quantity'];
                }
            }

            if ($this->editingOrderId) {
                $order = Order::where('order_book_id', $this->orderBook->id)->findOrFail($this->editingOrderId);
                $oldItems = $order->orderItems()->get();
                $oldItemIds = $oldItems->pluck('id');

                if ($oldItemIds->isNotEmpty()) {
                    $hasShippedBatch = \App\Models\ShipmentPlanItem::whereIn('order_item_id', $oldItemIds)
                        ->whereHas('shipmentPlan.batches', function ($q) {
                            $q->where('status', 'shipped')
                              ->whereColumn('shipment_batches.batch_number', 'shipment_plan_items.batch_number');
                        })
                        ->exists();

                    if ($hasShippedBatch) {
                        $blockedReason = 'Pesanan ini memiliki muatan yang sudah terkirim dan memotong stok gudang, sehingga tidak dapat diubah.';
                        return;
                    }
                }

                $order->update([
                    'customer_id' => $this->customer_id,
                    'total_calculated_weight' => $totalWeight,
                ]);

                // Update/pertahankan OrderItem yang sama berdasarkan item_id agar rencana muatan & cek G/S tidak hilang
                $oldItemsByItemId = $oldItems->groupBy('item_id');
                $keptOrderItemIds = [];

                foreach ($this->orderItems as $itemData) {
                    $dbItem = $itemsFromDb->get($itemData['item_id']);
                    $price = 0;

                    if ($dbItem && $dbItem->prices) {
                        $priceTypeKey = $itemData['price_type'] ?? 'umum';
                        $price = $dbItem->prices[$priceTypeKey] ?? 0;
                        if ($price == 0) {
                            $price = $dbItem->prices['umum'] ?? 0;
                        }
                    }

                    $existingOrderItem = $oldItemsByItemId->get($itemData['item_id'])?->shift();
                    if ($existingOrderItem) {
                        $existingOrderItem->update([
                            'quantity' => $itemData['quantity'],
                            'price' => $price,
                            'price_type' => $itemData['price_type'] ?? 'umum',
                        ]);
                        $keptOrderItemIds[] = $existingOrderItem->id;
                    } else {
                        $created = OrderItem::create([
                            'order_id' => $order->id,
                            'item_id' => $itemData['item_id'],
                            'quantity' => $itemData['quantity'],
                            'price' => $price,
                            'price_type' => $itemData['price_type'] ?? 'umum',
                        ]);
                        $keptOrderItemIds[] = $created->id;
                    }
                }

                $removedIds = $oldItemIds->diff($keptOrderItemIds);
                if ($removedIds->isNotEmpty()) {
                    \App\Models\ShipmentPlanItem::whereIn('order_item_id', $removedIds)->delete();
                    OrderItem::whereIn('id', $removedIds)->delete();
                }

                $this->orderBook->touch();
                return;
            }

            $order = Order::create([
                'order_book_id' => $this->orderBook->id,
                'customer_id' => $this->customer_id,
                'total_calculated_weight' => $totalWeight,
            ]);

            foreach ($this->orderItems as $itemData) {
                $dbItem = $itemsFromDb->get($itemData['item_id']);
                $price = 0;
                
                if ($dbItem && $dbItem->prices) {
                    $priceTypeKey = $itemData['price_type'] ?? 'umum';
                    $price = $dbItem->prices[$priceTypeKey] ?? 0;
                    if ($price == 0) {
                        $price = $dbItem->prices['umum'] ?? 0;
                    }
                }
                
                OrderItem::create([
                    'order_id' => $order->id,
                    'item_id' => $itemData['item_id'],
                    'quantity' => $itemData['quantity'],
                    'price' => $price,
                    'price_type' => $itemData['price_type'] ?? 'umum',
                ]);
            }

            $this->orderBook->touch();
        });

        if ($blockedReason) {
            Flux::toast(heading: 'Tidak Dapat Diubah', text: $blockedReason, variant: 'danger');
            return;
        }

        $this->modal('create-order-modal')->close();
        Flux::toast(heading: 'Success', text: $this->editingOrderId ? 'Pesanan berhasil diperbarui.' : 'Pesanan berhasil ditambahkan.', variant: 'success');
    }

    public function deleteOrder($id)
    {
        if ($this->isLocked) {
            $msg = $this->orderBook->status !== 'draft'
                ? 'Buku Order sudah selesai/dikunci dan tidak dapat diubah lagi.'
                : 'Buku Order bulan ini sudah ditutup.';
            Flux::toast(heading: 'Terkunci', text: $msg, variant: 'danger');
            return;
        }

        $blocked = false;

        DB::transaction(function () use ($id, &$blocked) {
            $order = Order::where('order_book_id', $this->orderBook->id)->findOrFail($id);
            $orderItemIds = $order->orderItems()->pluck('id');
            if ($orderItemIds->isNotEmpty()) {
                $hasShippedBatch = \App\Models\ShipmentPlanItem::whereIn('order_item_id', $orderItemIds)
                    ->whereHas('shipmentPlan.batches', function ($q) {
                        $q->where('status', 'shipped')
                          ->whereColumn('shipment_batches.batch_number', 'shipment_plan_items.batch_number');
                    })
                    ->exists();

                if ($hasShippedBatch) {
                    $blocked = true;
                    return;
                }

                \App\Models\ShipmentPlanItem::whereIn('order_item_id', $orderItemIds)->delete();
                $order->orderItems()->delete();
            }
            $order->delete();
            $this->orderBook->touch();
        });

        if ($blocked) {
            Flux::toast(heading: 'Tidak Dapat Dihapus', text: 'Pesanan ini memiliki muatan yang sudah terkirim dan memotong stok gudang.', variant: 'danger');
            return;
        }

        Flux::toast(heading: 'Success', text: 'Pesanan berhasil dihapus.', variant: 'success');
    }

    public function render()
    {
        return view('livewire.order-books.show');
    }
}
