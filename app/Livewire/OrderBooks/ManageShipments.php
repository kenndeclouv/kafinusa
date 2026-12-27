<?php

namespace App\Livewire\OrderBooks;

use App\Models\OrderBook;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ShipmentPlan;
use App\Models\ShipmentPlanItem;
use App\Models\ShipmentBatch;
use App\Models\Item;
use App\Models\Warehouse;
use App\Models\StockMutation;
use App\Models\PetisSale;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Flux\Flux;

class ManageShipments extends Component
{
    public OrderBook $orderBook;

    public int $totalBatches = 1;

    // assignments[order_item_id][batch_number] = quantity
    public array $assignments = [];

    // Batch metadata
    public array $batchStatuses = [];
    public array $batchIds = [];
    public array $batchDates = [];

    // Modal state for shipping
    public ?int $selectedBatchForShipping = null;
    public ?string $shippingDate = null;
    public ?int $shippingWarehouseId = null;

    // Modal state for changing date
    public ?int $selectedBatchForDateChange = null;
    public ?string $newBatchDate = null;

    // Modal state for bulk shipping
    public ?string $bulkShippingDate = null;
    public ?int $bulkShippingWarehouseId = null;

    public function mount(OrderBook $orderBook)
    {
        abort_unless(
            auth()->user() && auth()->user()->can('order_books:manage-shipments'),
            403
        );

        if (auth()->user()->can('order_books:read-self') && !auth()->user()->can('order_books:read')) {
            abort_if(
                $orderBook->employee_id !== (auth()->user()->employee->id ?? 0),
                403,
                'Anda tidak memiliki akses ke buku order ini.'
            );
        }

        $this->orderBook = $orderBook;
        $this->loadExistingPlan();
    }

    protected function loadExistingPlan(): void
    {
        $this->assignments = [];
        $plan = $this->orderBook->shipmentPlan()->with(['items', 'batches'])->first();

        if ($plan) {
            // Hapus item muatan yang order/item aslinya sudah terhapus
            $plan->items()->whereDoesntHave('orderItem.order', function ($q) {
                $q->where('order_book_id', $this->orderBook->id);
            })->delete();
            $plan->load('items');

            $this->totalBatches = $plan->total_batches;
            $plannedItemIds = $plan->items->pluck('order_item_id')->toArray();

            // Tentukan batch default untuk item baru: pilih batch pending pertama,
            // atau buat batch baru jika semua batch yang ada sudah terkirim (shipped).
            $defaultBatchForNewItem = 1;
            $hasNewUnplannedItem = false;
            $orders = Order::where('order_book_id', $this->orderBook->id)->with('orderItems')->get();
            foreach ($orders as $order) {
                foreach ($order->orderItems as $orderItem) {
                    if (!in_array($orderItem->id, $plannedItemIds)) {
                        $hasNewUnplannedItem = true;
                        break 2;
                    }
                }
            }

            if ($hasNewUnplannedItem) {
                $pendingBatch = $plan->batches->where('status', '!=', 'shipped')->sortBy('batch_number')->first();
                if ($pendingBatch) {
                    $defaultBatchForNewItem = (int) $pendingBatch->batch_number;
                } elseif ($plan->batches->where('status', 'shipped')->isNotEmpty()) {
                    $this->totalBatches = max($this->totalBatches, (int) $plan->batches->max('batch_number')) + 1;
                    $defaultBatchForNewItem = $this->totalBatches;
                }
            }

            // Pre-initialize all items to 0 for all batches to ensure Alpine JS reactivity
            $validOrderItemIds = [];
            foreach ($orders as $order) {
                foreach ($order->orderItems as $orderItem) {
                    $validOrderItemIds[] = $orderItem->id;
                    if (!in_array($orderItem->id, $plannedItemIds)) {
                        // New item added after plan was created: assign to pending/new batch
                        for ($b = 1; $b <= max($this->totalBatches, 5); $b++) {
                            $this->assignments[$orderItem->id][$b] = 0;
                        }
                        $this->assignments[$orderItem->id][$defaultBatchForNewItem] = $orderItem->quantity;
                    } else {
                        // Item exists in plan: initialize all to 0 first
                        for ($b = 1; $b <= max($this->totalBatches, 5); $b++) {
                            $this->assignments[$orderItem->id][$b] = 0;
                        }
                    }
                }
            }

            foreach ($plan->items as $planItem) {
                if (in_array($planItem->order_item_id, $validOrderItemIds)) {
                    $this->assignments[$planItem->order_item_id][$planItem->batch_number] = $planItem->quantity;
                }
            }

            foreach ($plan->batches as $batch) {
                $this->batchStatuses[$batch->batch_number] = $batch->status;
                $this->batchIds[$batch->batch_number] = $batch->id;
                $this->batchDates[$batch->batch_number] = $batch->shipment_date ? $batch->shipment_date->format('Y-m-d') : $this->orderBook->book_date->format('Y-m-d');
            }

            $this->fillMissingBatchMetadata();
        } else {
            // Default: semua item masuk muatan 1 dengan full quantity
            $this->initializeDefaults();
        }
    }

    protected function fillMissingBatchMetadata(): void
    {
        for ($b = 1; $b <= $this->totalBatches; $b++) {
            if (!isset($this->batchStatuses[$b])) {
                $this->batchStatuses[$b] = 'pending';
            }
            if (!isset($this->batchDates[$b])) {
                $this->batchDates[$b] = $this->orderBook->book_date->format('Y-m-d');
            }
        }
    }

    protected function initializeDefaults(): void
    {
        $orders = Order::where('order_book_id', $this->orderBook->id)
            ->with('orderItems')
            ->get();

        foreach ($orders as $order) {
            foreach ($order->orderItems as $orderItem) {
                // Initialize default quantities (Batch 1 = Full qty, Batch 2+ = 0)
                $this->assignments[$orderItem->id][1] = $orderItem->quantity;
                for ($b = 2; $b <= 5; $b++) { // Pre-initialize a few possible batches to ensure JS reactivity
                    $this->assignments[$orderItem->id][$b] = 0;
                }
            }
        }

        $this->totalBatches = 1;
        $this->fillMissingBatchMetadata();
    }

    #[Computed]
    public function warehouses()
    {
        return Warehouse::where('name', '!=', 'Gudang Petis')->pluck('name', 'id');
    }

    #[Computed]
    public function ordersWithItems()
    {
        return Order::where('order_book_id', $this->orderBook->id)
            ->with(['customer', 'orderItems.item'])
            ->get();
    }

    #[Computed]
    public function batchTotals()
    {
        $totals = [];
        for ($b = 1; $b <= $this->totalBatches; $b++) {
            $totals[$b] = 0;
        }

        $orders = Order::where('order_book_id', $this->orderBook->id)
            ->with('orderItems.item')
            ->get();

        foreach ($orders as $order) {
            foreach ($order->orderItems as $orderItem) {
                $weight = $orderItem->item?->weight ?? 0;
                for ($b = 1; $b <= $this->totalBatches; $b++) {
                    $qty = $this->assignments[$orderItem->id][$b] ?? 0;
                    $totals[$b] += $qty * $weight;
                }
            }
        }

        return $totals;
    }

    public function addBatch(): void
    {
        $this->totalBatches++;
        $this->autoSaveIfBalanced();
    }

    public function removeBatch(int $batchNumber): void
    {
        if ($this->totalBatches <= 1) return;

        // Cegah penghapusan / pergeseran nomor batch yang sudah terkirim (shipped)
        if (($this->batchStatuses[$batchNumber] ?? 'pending') === 'shipped') {
            Flux::toast(heading: 'Tidak Dapat Dihapus', text: "Muatan {$batchNumber} sudah terkirim dan memotong stok gudang.", variant: 'danger');
            return;
        }
        for ($b = $batchNumber + 1; $b <= $this->totalBatches; $b++) {
            if (($this->batchStatuses[$b] ?? 'pending') === 'shipped') {
                Flux::toast(heading: 'Tidak Dapat Dihapus', text: "Tidak dapat menghapus Muatan {$batchNumber} karena Muatan {$b} sudah terkirim.", variant: 'danger');
                return;
            }
        }

        // Pindah semua qty dari batch yang dihapus ke batch 1
        foreach ($this->assignments as $orderItemId => $batches) {
            $qty = $batches[$batchNumber] ?? 0;
            if ($qty > 0) {
                $this->assignments[$orderItemId][1] = ($this->assignments[$orderItemId][1] ?? 0) + $qty;
            }
            unset($this->assignments[$orderItemId][$batchNumber]);
        }

        // Re-number batches yang lebih tinggi dari yang dihapus
        if ($batchNumber < $this->totalBatches) {
            foreach ($this->assignments as $orderItemId => $batches) {
                for ($b = $batchNumber + 1; $b <= $this->totalBatches; $b++) {
                    $qty = $batches[$b] ?? 0;
                    $this->assignments[$orderItemId][$b - 1] = $qty;
                    unset($this->assignments[$orderItemId][$b]);
                }
            }
        }

        $this->totalBatches--;
        $this->fillMissingBatchMetadata();
        $this->autoSaveIfBalanced();
    }

    public function updatedAssignments($value, $key = null): void
    {
        if (!$key) return;

        $parts = explode('.', (string) $key);
        if (count($parts) === 2) {
            $orderItemId = (int) $parts[0];
            $changedBatch = (int) $parts[1];

            $orderItem = OrderItem::find($orderItemId);
            if (!$orderItem) return;

            $maxQty = $orderItem->quantity;
            $newValue = (int) ($value ?: 0);

            // Force update the current value in case it was empty string
            $this->assignments[$orderItemId][$changedBatch] = $newValue;

            // Determine which batch to auto-adjust
            $targetBatchToAdjust = $changedBatch === 1 ? ($this->totalBatches > 1 ? 2 : null) : 1;
            
            if ($targetBatchToAdjust) {
                // Sum all batches EXCEPT the target batch we want to auto-adjust
                $sumOtherThanTarget = 0;
                for ($b = 1; $b <= $this->totalBatches; $b++) {
                    if ($b !== $targetBatchToAdjust) {
                        $sumOtherThanTarget += (int) ($this->assignments[$orderItemId][$b] ?? 0);
                    }
                }

                $newTargetValue = $maxQty - $sumOtherThanTarget;
                
                if ($newTargetValue < 0) {
                    $newTargetValue = 0;
                    // Clamp the changed batch so the total doesn't exceed maxQty
                    $otherBatchesSumWithoutChanged = $sumOtherThanTarget - $newValue;
                    $this->assignments[$orderItemId][$changedBatch] = max(0, $maxQty - $otherBatchesSumWithoutChanged);
                }
                
                $this->assignments[$orderItemId][$targetBatchToAdjust] = $newTargetValue;
            }
        }

        $this->autoSaveIfBalanced();
    }

    public function moveToBatch(int $orderId, int $batchNumber): void
    {
        $order = Order::with('orderItems')->find($orderId);
        if (!$order) return;

        foreach ($order->orderItems as $orderItem) {
            $maxQty = $orderItem->quantity;
            
            // Set all batches to 0 for this item
            for ($b = 1; $b <= $this->totalBatches; $b++) {
                $this->assignments[$orderItem->id][$b] = 0;
            }
            
            // Set the selected batch to the max quantity
            $this->assignments[$orderItem->id][$batchNumber] = $maxQty;
        }

        $this->autoSaveIfBalanced();
    }

    public function autoSaveAssignments(array $assignments, int $totalBatches): void
    {
        $this->assignments = $assignments;
        $this->totalBatches = max(1, $totalBatches);
        $this->autoSaveIfBalanced();
    }

    private function autoSaveIfBalanced(): void
    {
        // Hanya auto-save diam-diam jika semua item sudah pas (Sisa == 0)
        $orders = Order::where('order_book_id', $this->orderBook->id)
            ->with('orderItems')
            ->get();

        foreach ($orders as $order) {
            foreach ($order->orderItems as $oi) {
                $total = 0;
                for ($b = 1; $b <= $this->totalBatches; $b++) {
                    $total += (int) ($this->assignments[$oi->id][$b] ?? 0);
                }
                if ($total !== (int) $oi->quantity) {
                    return;
                }
            }
        }

        $this->save('silent');
    }

    public function save($type = 'summary'): bool
    {
        // Validasi: total qty per order item harus sama dengan quantity aslinya
        $orders = Order::where('order_book_id', $this->orderBook->id)
            ->with('orderItems')
            ->get();

        foreach ($orders as $order) {
            foreach ($order->orderItems as $orderItem) {
                $totalAssigned = collect($this->assignments[$orderItem->id] ?? [])->sum();
                if ($totalAssigned != $orderItem->quantity) {
                    $itemName = $orderItem->item?->name ?? 'Produk Terhapus';
                    $customerName = $order->customer?->name ?? 'Customer Terhapus';
                    Flux::toast(
                        heading: 'Validasi Gagal',
                        text: "Total muatan untuk item {$itemName} (customer: {$customerName}) tidak sama dengan jumlah pesanan ({$orderItem->quantity}). Total saat ini: {$totalAssigned}.",
                        variant: 'danger'
                    );
                    return false;
                }
            }
        }

        DB::transaction(function () use ($orders) {
            $plan = $this->orderBook->shipmentPlan;
            
            if (!$plan) {
                // Buat plan baru
                $plan = ShipmentPlan::create([
                    'order_book_id' => $this->orderBook->id,
                    'created_by'    => auth()->id(),
                    'total_batches' => $this->totalBatches,
                ]);
            } else {
                $plan->update(['total_batches' => $this->totalBatches]);
            }

            $existingOrderItemIds = $orders->flatMap->orderItems->pluck('id')->all();

            // Simpan semua assignments hanya untuk orderItem yang masih valid
            $validItemIds = [];
            foreach ($this->assignments as $orderItemId => $batches) {
                if (!in_array((int) $orderItemId, $existingOrderItemIds)) {
                    continue;
                }
                foreach ($batches as $batchNumber => $qty) {
                    if ($qty > 0) {
                        $planItem = ShipmentPlanItem::updateOrCreate([
                            'shipment_plan_id' => $plan->id,
                            'order_item_id'    => $orderItemId,
                            'batch_number'     => $batchNumber,
                        ], [
                            'quantity'         => $qty,
                        ]);
                        $validItemIds[] = $planItem->id;
                    }
                }
            }
            
            // Hapus assignment yang qty nya di set jadi 0
            if ($plan) {
                $plan->items()->whereNotIn('id', $validItemIds)->delete();
            }

            // Simpan metadata batch (hanya yang pending, yang shipped jangan di-overwrite datenya)
            $validBatchNumbers = [];
            for ($b = 1; $b <= $this->totalBatches; $b++) {
                $validBatchNumbers[] = $b;
                $existingBatch = $plan->batches()->where('batch_number', $b)->first();
                $targetDate = $this->batchDates[$b] ?? $this->orderBook->book_date->format('Y-m-d');
                if (!$existingBatch) {
                    ShipmentBatch::create([
                        'shipment_plan_id' => $plan->id,
                        'batch_number'     => $b,
                        'shipment_date'    => $targetDate,
                        'status'           => $this->batchStatuses[$b] ?? 'pending',
                    ]);
                } else {
                    if ($existingBatch->status !== 'shipped') {
                        $existingBatch->update(['shipment_date' => $targetDate]);
                    }
                }
            }
            
            // Hapus batch yang sudah tidak ada (kecuali yang sudah shipped!)
            if ($plan) {
                $plan->batches()
                    ->whereNotIn('batch_number', $validBatchNumbers)
                    ->where('status', '!=', 'shipped')
                    ->delete();
            }
        });

        if ($type === 'silent') {
            return true;
        }

        if ($type === 'nota') {
            $this->redirect(route('order-books.shipments.notas', $this->orderBook), navigate: true);
        } elseif ($type === 'delivery') {
            $this->redirect(route('order-books.shipments.deliveries', $this->orderBook), navigate: true);
        } else {
            $this->redirect(route('order-books.shipments.print', $this->orderBook), navigate: true);
        }

        return true;
    }

    public function openShippingModal(int $batchNumber): void
    {
        $this->selectedBatchForShipping = $batchNumber;
        $this->shippingDate = $this->orderBook->book_date->format('Y-m-d');
        
        // Coba auto-select gudang pertama jika ada
        $warehouses = $this->warehouses();
        if ($warehouses->isNotEmpty()) {
            $this->shippingWarehouseId = $warehouses->keys()->first();
        } else {
            $this->shippingWarehouseId = null;
        }

        $this->modal('shipping-modal')->show();
    }

    public function confirmShipping(): void
    {
        $batchNumber = $this->selectedBatchForShipping;
        $warehouseId = $this->shippingWarehouseId;
        $date = $this->shippingDate;

        if (!$batchNumber) return;

        if (!$warehouseId || !$date) {
            Flux::toast(
                heading: 'Data Tidak Lengkap',
                text: 'Silakan pilih tanggal dan gudang asal terlebih dahulu.',
                variant: 'danger'
            );
            return;
        }

        // 1. Simpan dulu tanpa redirect; hentikan jika validasi gagal
        if (!$this->save('silent')) {
            return;
        }

        // Reload the plan
        $plan = $this->orderBook->shipmentPlan()->with(['items', 'batches'])->first();
        if (!$plan) {
            return;
        }

        $batch = $plan->batches->where('batch_number', $batchNumber)->first();
        if (!$batch) {
            return;
        }

        // Lakukan pemotongan stok (dengan lockForUpdate di dalam transaksi)
        try {
            $processed = DB::transaction(function () use ($plan, $batch, $warehouseId, $date) {
                $lockedBatch = ShipmentBatch::where('id', $batch->id)->lockForUpdate()->first();
                if (!$lockedBatch || $lockedBatch->status === 'shipped') {
                    return false;
                }
                $this->processShipmentBatch($plan, $lockedBatch, $warehouseId, $date);
                return true;
            });

            if (!$processed) {
                Flux::toast(
                    heading: 'Sudah Terkirim',
                    text: "Muatan {$batchNumber} sudah pernah dikirim dan dipotong stok.",
                    variant: 'warning'
                );
                return;
            }
            
            Flux::modal('shipping-modal')->close();

            Flux::toast(
                heading: 'Muatan Terkirim',
                text: "Stok telah dipotong dari Gudang. Muatan {$batchNumber} terkunci.",
                variant: 'success'
            );
        } catch (\Throwable $e) {
            \Log::error("Gagal mengirim muatan {$batchNumber}: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            Flux::toast(
                heading: 'Gagal Kirim Muatan',
                text: 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                variant: 'danger'
            );
        }
    }

    protected function isPetisItem(?Item $item): bool
    {
        if (!$item) {
            return false;
        }

        return strtolower($item->category?->name ?? '') === 'petis';
    }

    protected function processShipmentBatch($plan, $batch, $warehouseId, $date)
    {
        $petisWarehouse = Warehouse::where('name', 'Gudang Petis')->first();
        $petisWarehouseId = $petisWarehouse?->id;

        $petisCategory = \App\Models\ItemCategory::where('name', 'PETIS')
            ->orWhereRaw('LOWER(name) = ?', ['petis'])
            ->first();

        $petisKalengItem = $petisCategory
            ? Item::where('item_category_id', $petisCategory->id)->where('name', 'KI')->first()
            : null;
        $petisKalengItem ??= Item::where('code', 'like', '%032%')->first();

        $petisRefillItem = $petisCategory
            ? Item::where('item_category_id', $petisCategory->id)->where('name', 'Rf')->first()
            : null;
        $petisRefillItem ??= Item::where('code', 'like', '%033%')->first();

        $itemsInBatch = $plan->items()->where('batch_number', $batch->batch_number)->get();
        $groupedItems = [];
        $groupedReturns = [];

        $kalengMuatan = 0;
        $kalengRetur = 0;
        $refillMuatan = 0;
        $refillRetur = 0;

        foreach ($itemsInBatch as $pi) {
            $orderItem = OrderItem::find($pi->order_item_id);
            if ($orderItem) {
                $itemId = $orderItem->item_id;
                if (!isset($groupedItems[$itemId])) $groupedItems[$itemId] = 0;
                if (!isset($groupedReturns[$itemId])) $groupedReturns[$itemId] = 0;

                // Muatan penuh yang dinaikkan ke truk saat load-up
                $groupedItems[$itemId] += (int) $pi->quantity;

                // Retur yang mungkin sudah terisi sebelumnya
                $groupedReturns[$itemId] += (int) $pi->return_quantity;

                // Hitung muatan dan retur untuk pencatatan PetisSale
                if ($petisKalengItem && $itemId == $petisKalengItem->id) {
                    $kalengMuatan += (int) $pi->quantity;
                    $kalengRetur += (int) $pi->return_quantity;
                } elseif ($petisRefillItem && $itemId == $petisRefillItem->id) {
                    $refillMuatan += (int) $pi->quantity;
                    $refillRetur += (int) $pi->return_quantity;
                }
            }
        }

        foreach ($groupedItems as $itemId => $fullQty) {
            if ($fullQty <= 0) continue;

            $item = Item::with('category')->find($itemId);
            $isPetis = $this->isPetisItem($item);

            // Jika petis, otomatis potong dari Gudang Petis secara independen
            $effectiveWarehouseId = ($isPetis && $petisWarehouseId) ? $petisWarehouseId : $warehouseId;

            $stock = \App\Models\WarehouseStock::firstOrCreate(
                ['warehouse_id' => $effectiveWarehouseId, 'item_id' => $itemId],
                ['current_stock' => 0, 'physical_stock' => 0]
            );
            $stock = \App\Models\WarehouseStock::where('id', $stock->id)->lockForUpdate()->first();
            
            // Catatan 1: Potong stok penuh saat muatan dinaikkan ke truk
            $stock->update([
                'current_stock' => $stock->current_stock - $fullQty,
                'physical_stock' => $stock->physical_stock - $fullQty,
            ]);

            // Create stock mutation OUT
            $mutation = new StockMutation([
                'item_id' => $itemId,
                'warehouse_id' => $effectiveWarehouseId,
                'user_id' => auth()->id() ?? 1,
                'type' => 'out',
                'quantity' => $fullQty,
                'mutation_date' => $date,
                'reference_type' => ShipmentBatch::class,
                'reference_id' => $batch->id,
                'sender_name' => $isPetis ? 'Gudang Petis' : null,
                'transaction_category' => 'Pengiriman',
                'notes' => "Pengiriman Muatan {$batch->batch_number} (Pasar {$this->orderBook->market->name})"
            ]);
            $mutation->created_at = $date . ' ' . now()->format('H:i:s');
            $mutation->save();

            // Catatan 2: Jika sudah ada retur yang terinput sebelum kirim, langsung catat mutasi masuknya agar ada 2 catatan
            $retQty = $groupedReturns[$itemId] ?? 0;
            if ($retQty > 0) {
                $stock->update([
                    'current_stock' => $stock->current_stock + $retQty,
                    'physical_stock' => $stock->physical_stock + $retQty,
                ]);

                $retMutation = new StockMutation([
                    'item_id' => $itemId,
                    'warehouse_id' => $effectiveWarehouseId,
                    'user_id' => auth()->id() ?? 1,
                    'type' => 'in',
                    'quantity' => $retQty,
                    'mutation_date' => $date,
                    'reference_type' => ShipmentBatch::class,
                    'reference_id' => $batch->id,
                    'sender_name' => "Sales: " . ($this->orderBook->employee?->name ?? 'Sales'),
                    'transaction_category' => 'Retur',
                    'notes' => "Retur Pengiriman Muatan {$batch->batch_number} (Pasar {$this->orderBook->market->name})"
                ]);
                $retMutation->created_at = $date . ' ' . now()->format('H:i:s');
                $retMutation->save();
            }
        }

        // Catat penjualan petis harian per salesman jika ada petis di muatan ini
        if ($petisWarehouseId && ($kalengMuatan > 0 || $refillMuatan > 0 || $kalengRetur > 0 || $refillRetur > 0)) {
            $salesmanName = $this->orderBook->employee?->name ?? 'Sales';
            $petisSale = PetisSale::firstOrNew([
                'warehouse_id' => $petisWarehouseId,
                'date' => $date,
                'salesman_name' => $salesmanName,
            ]);
            $petisSale->muatan_kaleng = ($petisSale->muatan_kaleng ?? 0) + $kalengMuatan;
            $petisSale->retur_kaleng = ($petisSale->retur_kaleng ?? 0) + $kalengRetur;
            $petisSale->muatan_refill = ($petisSale->muatan_refill ?? 0) + $refillMuatan;
            $petisSale->retur_refill = ($petisSale->retur_refill ?? 0) + $refillRetur;
            $petisSale->notes = $petisSale->notes 
                ? ($petisSale->notes . ', Muatan ' . $batch->batch_number)
                : "Muatan {$batch->batch_number} (Pasar {$this->orderBook->market->name})";
            $petisSale->user_id = auth()->id() ?? 1;
            $petisSale->save();
        }

        $batch->update([
            'status' => 'shipped',
            'shipment_date' => $date,
            'warehouse_id' => $warehouseId,
        ]);
        
        $this->batchStatuses[$batch->batch_number] = 'shipped';
    }

    public function openBulkShippingModal(): void
    {
        $this->bulkShippingDate = $this->orderBook->book_date->format('Y-m-d');
        $warehouses = $this->warehouses();
        $this->bulkShippingWarehouseId = $warehouses->isNotEmpty() ? $warehouses->keys()->first() : null;
        $this->modal('bulk-shipping-modal')->show();
    }

    public function confirmBulkShipping(): void
    {
        $warehouseId = $this->bulkShippingWarehouseId;
        $date = $this->bulkShippingDate;

        if (!$warehouseId || !$date) {
            Flux::toast(
                heading: 'Data Tidak Lengkap',
                text: 'Silakan pilih tanggal dan gudang asal terlebih dahulu.',
                variant: 'danger'
            );
            return;
        }

        if (!$this->save('silent')) {
            return;
        }
        $plan = $this->orderBook->shipmentPlan()->with(['items', 'batches'])->first();
        if (!$plan) return;

        $shippedCount = 0;
        
        try {
            DB::transaction(function () use ($plan, $warehouseId, $date, &$shippedCount) {
                $batches = ShipmentBatch::where('shipment_plan_id', $plan->id)
                    ->orderBy('batch_number')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    $batchDate = $batch->shipment_date ? $batch->shipment_date->format('Y-m-d') : $this->orderBook->book_date->format('Y-m-d');
                    if ($batch->status !== 'shipped' && $batchDate === $this->orderBook->book_date->format('Y-m-d')) {
                        $this->processShipmentBatch($plan, $batch, $warehouseId, $date);
                        $shippedCount++;
                    }
                }
            });

            Flux::modal('bulk-shipping-modal')->close();
            
            if ($shippedCount > 0) {
                Flux::toast(
                    heading: 'Kirim Selesai',
                    text: "{$shippedCount} muatan telah terkirim dan stok dipotong.",
                    variant: 'success'
                );
            } else {
                Flux::toast(
                    heading: 'Info',
                    text: 'Tidak ada muatan hari ini yang siap dikirim.',
                    variant: 'warning'
                );
            }
        } catch (\Throwable $e) {
            \Log::error("Gagal kirim semua muatan: " . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            Flux::toast(
                heading: 'Gagal Kirim Semua',
                text: 'Terjadi kesalahan sistem: ' . $e->getMessage(),
                variant: 'danger'
            );
        }
    }

    public function openChangeDateModal(int $batchNumber): void
    {
        $this->selectedBatchForDateChange = $batchNumber;
        $this->newBatchDate = $this->batchDates[$batchNumber] ?? $this->orderBook->book_date->format('Y-m-d');
        $this->modal('change-date-modal')->show();
    }

    public function confirmChangeDate(): void
    {
        if (!$this->selectedBatchForDateChange || !$this->newBatchDate) return;
        
        $this->batchDates[$this->selectedBatchForDateChange] = $this->newBatchDate;
        
        $this->save('silent');
        
        Flux::modal('change-date-modal')->close();
        Flux::toast(
            heading: 'Berhasil',
            text: "Tanggal pengiriman muatan {$this->selectedBatchForDateChange} diubah.",
            variant: 'success'
        );
    }

    public function markAsCompleted(): void
    {
        \Illuminate\Support\Facades\Gate::authorize('order_books:manage-shipments');

        $this->orderBook->update(['status' => 'locked_for_delivery']);

        Flux::modal('complete-order-modal')->close();
        Flux::toast(
            heading: 'Selesai Order',
            text: 'Buku order telah ditandai Selesai Order dan dikunci agar tidak diubah lagi oleh sales.',
            variant: 'success'
        );
    }

    #[Computed]
    public function incomingBatches()
    {
        return ShipmentBatch::whereDate('shipment_date', $this->orderBook->book_date->format('Y-m-d'))
            ->whereHas('shipmentPlan.orderBook', function ($q) {
                $q->where('market_id', $this->orderBook->market_id)
                  ->where('id', '!=', $this->orderBook->id);
            })
            ->with(['shipmentPlan.orderBook.employee', 'shipmentPlan.items.orderItem.item'])
            ->get();
    }

    public function render()
    {
        return view('livewire.order-books.manage-shipments')
            ->title("Atur Muatan — {$this->orderBook->market->name}");
    }
}
